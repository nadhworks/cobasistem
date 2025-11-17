# Alur Peminjaman Zoom - Backend Setup

## 📋 Ringkasan Alur

```
PEGAWAI (User)
    ↓
1. Login & Lihat Kalender Zoom (cek ketersediaan)
    ↓
2. Buat Tiket Peminjaman Zoom
    - Isi: Judul Rapat, Topik Kegiatan, Tanggal, Jam Mulai, Jam Selesai
    ↓
3. Submit Tiket (Status: submitted)
    ↓

ADMIN LAYANAN / TEKNISI ZOOM
    ↓
1. Terima Tiket (Status: assigned)
    ↓
2. Login ke Portal Zoom (akun Zoom Pro BPS)
    ↓
3. Buat Meeting di Zoom
    ↓
4. Kembali ke Sistem → Approve & Reply Tiket
    - Lampirkan: Link Rapat, Meeting ID, Passcode, Host Key
    ↓
5. Update Tiket (Status: resolved)
    ↓

PEGAWAI (User)
    ↓
1. Terima Balasan Admin
    ↓
2. Klik Link Rapat
    ↓
3. Claim Host menggunakan Host Key
    ↓
4. Mulai Meeting
```

---

## 🗂️ Struktur Database

### User Model
```
users
├── id (UUID)
├── name
├── email
├── nip
├── jabatan
├── unit_kerja
├── roles (JSON) → ['user', 'admin_layanan']
├── zoom_account_email → Email akun Zoom Pro BPS (hanya untuk admin_layanan)
└── is_active
```

**Role Definition:**
- `user` → Pegawai biasa (bisa buat tiket zoom)
- `admin_layanan` → Admin layanan (bisa assign/approve tiket dan mengelola zoom)

**Catatan:** Admin layanan yang mengelola zoom harus sudah dikonfigurasi dengan email akun Zoom Pro BPS di field `zoom_account_email`.

### Ticket Model
```
tickets
├── id (UUID)
├── ticket_number
├── title (Judul Rapat)
├── description (Topik Kegiatan)
├── type (enum: 'perbaikan', 'zoom_meeting')
├── status (submitted → assigned → approved → resolved → closed)
├── user_id (FK: users.id)
├── assigned_to (FK: users.id) → Admin yang handle
├── category_id (FK: categories.id)
│
├─── ZOOM-SPECIFIC FIELDS ───
├── zoom_date
├── zoom_start_time
├── zoom_end_time
├── zoom_duration (menit)
├── participants_count
├── co_hosts (JSON)
├── meeting_link
├── meeting_id
├── passcode
├── host_key ⭐ PENTING
├── rejection_reason
│
├─── SNAPSHOT FIELDS ───
├── user_name_snapshot
├── user_email_snapshot
├── unit_kerja_snapshot
└── timestamps
```

### ZoomMeeting Model (NEW)
```
zoom_meetings
├── id (UUID)
├── ticket_id (FK: tickets.id)
├── user_id (FK: users.id) → Pegawai peminjam
├── created_by (FK: users.id) → Teknisi zoom
├── meeting_title (Judul Rapat)
├── meeting_topic (Topik Kegiatan)
├── meeting_date
├── start_time
├── end_time
├── meeting_id (Zoom Meeting ID)
├── meeting_link (URL Zoom)
├── passcode
├── host_key ⭐ Untuk claim host
├── max_participants
├── co_hosts (JSON)
├── status (scheduled → in_progress → completed / cancelled)
├── cancellation_reason
├── requester_name (Snapshot)
├── requester_email (Snapshot)
├── requester_unit (Snapshot)
└── timestamps
```

### Relasi Antar Model

```
User (1) ──── (Many) Ticket
User (1) ──── (Many) ZoomMeeting (created_by)
User (1) ──── (Many) ZoomMeeting (user_id)

Ticket (1) ──── (0-1) ZoomMeeting
Ticket (Many) ──── (1) User
Ticket (Many) ──── (1) Category

Category (1) ──── (Many) Ticket
```

---

## 🔌 Endpoints Yang Diperlukan

### 1. PEGAWAI - Lihat Kalender Zoom

**GET** `/api/zoom/calendar`

Query Parameters:
- `month` (optional, default: current month)
- `year` (optional, default: current year)

Response:
```json
{
  "success": true,
  "month": 11,
  "year": 2025,
  "meetings": [
    {
      "id": "uuid",
      "title": "Rapat Direksi",
      "topic": "Evaluasi Q4",
      "date": "2025-11-20",
      "start_time": "10:00",
      "end_time": "11:00",
      "requester": "John Doe",
      "meeting_id": "123456789"
    }
  ]
}
```

---

### 2. PEGAWAI - Cek Ketersediaan Sebelum Booking

**GET** `/api/zoom/check-availability`

Query Parameters:
- `meeting_date` (format: Y-m-d)
- `start_time` (format: H:i)
- `end_time` (format: H:i)

Response:
```json
{
  "success": true,
  "available": true,
  "conflicting_meeting": null
}
```

Jika ada yang bentrok:
```json
{
  "success": true,
  "available": false,
  "conflicting_meeting": {
    "title": "Rapat Tim",
    "start_time": "10:00",
    "end_time": "11:00",
    "requester": "Jane Smith"
  }
}
```

---

### 3. PEGAWAI - Buat Tiket Peminjaman Zoom

**POST** `/api/tickets`

Request Body:
```json
{
  "title": "Rapat Rutin Divisi",
  "description": "Diskusi target penjualan Q1 2025",
  "type": "zoom_meeting",
  "category_id": "uuid-category",
  "zoom_date": "2025-11-25",
  "zoom_start_time": "14:00",
  "zoom_end_time": "15:30",
  "participants_count": 15,
  "co_hosts": [
    {
      "name": "Ahmad Fadli",
      "email": "ahmad@bps.go.id"
    }
  ]
}
```

Response:
```json
{
  "success": true,
  "ticket": {
    "id": "uuid",
    "ticket_number": "T-2025-001",
    "title": "Rapat Rutin Divisi",
    "status": "submitted",
    "created_at": "2025-11-17T10:30:00Z"
  }
}
```

---

### 4. ADMIN - Lihat Tiket Zoom Yang Perlu Dihandle

**GET** `/api/tickets?type=zoom_meeting&status=submitted,assigned`

Response:
```json
{
  "success": true,
  "tickets": [
    {
      "id": "uuid",
      "ticket_number": "T-2025-001",
      "title": "Rapat Rutin Divisi",
      "requester": "Budi Santoso",
      "unit_kerja": "Divisi Analisis",
      "zoom_date": "2025-11-25",
      "zoom_start_time": "14:00",
      "zoom_end_time": "15:30",
      "status": "submitted"
    }
  ]
}
```

---

### 5. ADMIN - Approve Tiket & Update Status

**PATCH** `/api/tickets/{id}`

Request Body:
```json
{
  "status": "approved",
  "assigned_to": "uuid-admin"
}
```

Response:
```json
{
  "success": true,
  "ticket": {
    "id": "uuid",
    "status": "approved"
  }
}
```

---

### 6. TEKNISI ZOOM - Buat Meeting di Zoom

**POST** `/api/zoom/create-meeting`

Request Body:
```json
{
  "ticket_id": "uuid",
  "meeting_topic": "Diskusi target penjualan Q1 2025",
  "max_participants": 20,
  "co_hosts": [
    {
      "name": "Ahmad Fadli",
      "email": "ahmad@bps.go.id"
    }
  ]
}
```

Response:
```json
{
  "success": true,
  "message": "Meeting zoom berhasil dibuat",
  "meeting": {
    "id": "uuid",
    "meeting_id": "123456789",
    "meeting_link": "https://us02web.zoom.us/j/123456789",
    "passcode": "123456",
    "host_key": "abc123",
    "status": "scheduled"
  }
}
```

---

### 7. ADMIN - Reply Tiket dengan Data Meeting

**POST** `/api/tickets/{id}/reply`

Request Body:
```json
{
  "status": "resolved",
  "message": "Meeting zoom sudah dibuat. Berikut data meeting:",
  "attachments": [
    {
      "type": "zoom_credentials",
      "meeting_link": "https://us02web.zoom.us/j/123456789",
      "meeting_id": "123456789",
      "passcode": "123456",
      "host_key": "abc123"
    }
  ]
}
```

---

### 8. PEGAWAI - Lihat Detail Meeting Zoom

**GET** `/api/zoom/meetings/{id}`

Response:
```json
{
  "success": true,
  "meeting": {
    "id": "uuid",
    "title": "Rapat Rutin Divisi",
    "topic": "Diskusi target penjualan Q1 2025",
    "date": "2025-11-25",
    "start_time": "14:00",
    "end_time": "15:30",
    "meeting_link": "https://us02web.zoom.us/j/123456789",
    "passcode": "123456",
    "host_key": "abc123",
    "status": "scheduled"
  }
}
```

---

## 🔐 Authorization Rules

| Action | Pegawai (user) | Admin Layanan | Admin Zoom* |
|--------|---|---|---|
| Lihat Kalender Zoom | ✅ | ✅ | ✅ |
| Cek Ketersediaan | ✅ | ✅ | ✅ |
| Buat Tiket Zoom | ✅ | - | - |
| Lihat Tiket Sendiri | ✅ | ✅ | ✅ |
| Assign/Approve Tiket | - | ✅ | ✅ |
| Buat Meeting di Zoom | - | - | ✅ |
| Update Status Meeting | - | ✅ | ✅ |
| Lihat Meeting Details | ✅ (milik sendiri) | ✅ | ✅ |

*Admin Zoom = Admin Layanan yang sudah dikonfigurasi dengan email akun Zoom Pro BPS

---

## 📝 Status Workflow

### Tiket Zoom

```
submitted (user buat)
    ↓
assigned (admin assign ke teknisi)
    ↓
approved (admin atau teknisi approve)
    ↓
resolved (meeting sudah dibuat di zoom)
    ↓
closed (user confirm selesai meeting)

ATAU:

submitted → rejected (ditolak admin)
```

### Meeting Zoom

```
scheduled (baru dibuat di zoom)
    ↓
in_progress (meeting sedang berlangsung)
    ↓
completed (meeting selesai)

ATAU:

scheduled → cancelled (dibatalkan)
```

---

## 🛠️ Teknisi Zoom Setup

Untuk mengaktifkan admin layanan mengelola zoom, admin perlu:

1. **Update User dengan zoom_account_email**
   ```
   PATCH /api/users/{id}
   {
     "zoom_account_email": "bps-zoom@bps.go.id"
   }
   ```

2. **Generate Zoom API Key (untuk integrasi API)**
   - Login ke https://marketplace.zoom.us
   - Masuk ke Account Settings
   - Generate JWT Token atau OAuth Token
   - Simpan di environment variable `.env`
   - Contoh: `ZOOM_API_KEY=YOUR_ZOOM_API_KEY`

3. **Setup OAuth Redirect URI (jika pakai OAuth)**
   - URI: `{YOUR_DOMAIN}/api/zoom/oauth-callback`

**Catatan:** Admin layanan yang mengelola zoom akan mendapat akses tambahan untuk:
- Membuat meeting di akun Zoom Pro BPS
- Mengelola tiket booking zoom
- Lihat kalender zoom
- Update status meeting

---

## 🔄 Integrasi Zoom API

Fitur yang perlu diintegrasikan (TODO):

1. **Create Meeting**
   - Endpoint: `POST /v2/users/me/meetings`
   - Docs: https://marketplace.zoom.us/docs/api-reference/zoom-api/meetings/meetingcreate

2. **Get Meeting Details**
   - Endpoint: `GET /v2/meetings/{meetingId}`

3. **Update Meeting**
   - Endpoint: `PATCH /v2/meetings/{meetingId}`

4. **Delete Meeting**
   - Endpoint: `DELETE /v2/meetings/{meetingId}`

5. **Get User Schedule**
   - Endpoint: `GET /v2/users/me/meetings`

---

## 📦 File Yang Sudah Dibuat/Update

✅ **Models:**
- `app/Models/Ticket.php` - Added `host_key` field & `zoomMeeting()` relation
- `app/Models/User.php` - Added `zoom_credentials` field & helper methods
- `app/Models/ZoomMeeting.php` - NEW Model untuk tracking meetings

✅ **Migrations:**
- `2024_01_01_000001_update_users_table.php` - Added `zoom_credentials`
- `2024_01_01_000004_create_tickets_table.php` - Added `host_key`
- `2024_01_01_000007_create_zoom_meetings_table.php` - NEW Migration

✅ **Controllers:**
- `app/Http/Controllers/ZoomMeetingController.php` - NEW Controller
  - `calendar()` - Tampilkan kalender
  - `checkAvailability()` - Cek ketersediaan
  - `show()` - Detail meeting
  - `createZoomMeeting()` - Buat meeting
  - `updateStatus()` - Update status

---

## 🚀 Next Steps

1. **Jalankan Migrations**
   ```bash
   php artisan migrate
   ```

2. **Buat Routes** (di `routes/web.php` atau `routes/api.php`)
   ```php
   Route::middleware('auth:sanctum')->group(function () {
       // Zoom Calendar & Check Availability
       Route::get('/zoom/calendar', [ZoomMeetingController::class, 'calendar']);
       Route::get('/zoom/check-availability', [ZoomMeetingController::class, 'checkAvailability']);
       Route::get('/zoom/meetings/{id}', [ZoomMeetingController::class, 'show']);
       
       // Create & Update Meetings (admin/teknisi only)
       Route::post('/zoom/create-meeting', [ZoomMeetingController::class, 'createZoomMeeting']);
       Route::patch('/zoom/meetings/{id}/status', [ZoomMeetingController::class, 'updateStatus']);
   });
   ```

3. **Integrasikan Zoom API** di `ZoomMeetingController@createZoomMeetingViaAPI()`

4. **Setup Seeder** untuk test data

5. **Buat Tests**

---

## 📌 Catatan Penting

- **Host Key** adalah field yang CRITICAL untuk user claim host
- Pastikan host key disimpan & ditampilkan dengan aman
- Rekomendasi: Encrypt host_key di database sebelum production
- Kalender zoom hanya menampilkan meeting yang `status != 'cancelled'`
- Logic cek ketersediaan: `(Start A < End B) AND (End A > Start B)`
