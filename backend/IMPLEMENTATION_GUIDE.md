# Sistem Peminjaman Zoom - Dokumentasi Teknis Backend

## 📌 Overview

Sistem ini mengimplementasikan alur peminjaman ruang rapat zoom dengan fitur:
- ✅ Kalender zoom untuk cek ketersediaan
- ✅ Tiket booking zoom dari pegawai
- ✅ Approval & management tiket oleh admin layanan
- ✅ Tracking meeting zoom yang sudah dibuat
- ✅ Multi-role user system (pegawai, admin layanan, teknisi zoom)

---

## 🗂️ Project Structure

```
backend/
├── app/
│   ├── Http/
│   │   └── Controllers/
│   │       └── ZoomMeetingController.php       ✅ NEW
│   ├── Models/
│   │   ├── User.php                            ✅ UPDATED
│   │   ├── Ticket.php                          ✅ UPDATED
│   │   ├── TicketTimeline.php
│   │   ├── Category.php
│   │   ├── CategoryField.php
│   │   ├── ZoomMeeting.php                     ✅ NEW
│   │   └── Asset.php
│   └── Services/
│       └── ZoomMeetingService.php              ✅ NEW
├── database/
│   ├── migrations/
│   │   ├── 2024_01_01_000001_update_users_table.php        ✅ UPDATED
│   │   ├── 2024_01_01_000004_create_tickets_table.php      ✅ UPDATED
│   │   └── 2024_01_01_000007_create_zoom_meetings_table.php ✅ NEW
│   └── seeders/
│       ├── DatabaseSeeder.php
│       └── ZoomCategorySeeder.php              ✅ NEW
├── routes/
│   └── api.php                                 (perlu ditambah routes)
└── ZOOM_WORKFLOW.md                            ✅ NEW
```

---

## 🚀 Installation & Setup

### 1. Migrate Database

```bash
php artisan migrate
```

**File yang di-migrate:**
- `2024_01_01_000001_update_users_table.php`
  - Tambah: `zoom_credentials` (JSON)
- `2024_01_01_000004_create_tickets_table.php`
  - Tambah: `host_key` field
- `2024_01_01_000007_create_zoom_meetings_table.php` (NEW)
  - Tabel baru untuk tracking meetings

### 2. Seed Database

```bash
php artisan db:seed --class=ZoomCategorySeeder
```

Ini akan membuat Category "Peminjaman Ruang Rapat Zoom" dengan fields:
- Judul Rapat
- Topik Kegiatan
- Tanggal Rapat
- Jam Mulai
- Jam Selesai
- Jumlah Peserta
- Co-Hosts / Moderator

### 3. Setup Routes

Tambahkan ke `routes/api.php`:

```php
use App\Http\Controllers\ZoomMeetingController;

Route::middleware('auth:sanctum')->group(function () {
    // Zoom Calendar & Check Availability
    Route::get('/zoom/calendar', [ZoomMeetingController::class, 'calendar']);
    Route::get('/zoom/check-availability', [ZoomMeetingController::class, 'checkAvailability']);
    Route::get('/zoom/meetings/{id}', [ZoomMeetingController::class, 'show']);
    
    // Create & Update Meetings (teknisi_zoom only)
    Route::post('/zoom/create-meeting', [ZoomMeetingController::class, 'createZoomMeeting']);
    Route::patch('/zoom/meetings/{id}/status', [ZoomMeetingController::class, 'updateStatus']);
});
```

---

## 👥 User Roles

### 1. **Pegawai** (`user`)
- ✅ Lihat kalender zoom
- ✅ Cek ketersediaan zoom
- ✅ Buat tiket peminjaman zoom
- ✅ Lihat tiket sendiri
- ✅ Lihat detail meeting yang dipinjam
- ❌ Approve/manage tiket
- ❌ Create meeting di Zoom

### 2. **Admin Layanan** (`admin_layanan`)
- ✅ Lihat kalender zoom
- ✅ Cek ketersediaan zoom
- ✅ Lihat semua tiket
- ✅ Assign & approve tiket
- ✅ Update status meeting
- ✅ **Create meeting di Zoom API** (jika sudah configure zoom_account_email)

**Untuk mengaktifkan tugas zoom:**
Konfigurasi user dengan `zoom_account_email` yang merupakan email akun Zoom Pro BPS.
```php
$user->update([
    'zoom_account_email' => 'bps-zoom@bps.go.id',
]);
```

Setelah itu, admin layanan bisa:
- Membuat meeting di akun Zoom Pro BPS
- Mengelola kalender zoom
- Update status meeting

---

## 🔄 Workflow

### Phase 1: Pegawai Membuat Tiket

```
1. Pegawai lihat kalender zoom: GET /api/zoom/calendar
2. Pegawai cek ketersediaan: GET /api/zoom/check-availability
3. Pegawai buat tiket: POST /api/tickets
   - Type: zoom_meeting
   - Status: submitted
4. System generate ticket_number (Z-2025-001)
```

### Phase 2: Admin Review & Approve

```
1. Admin lihat tiket: GET /api/tickets?type=zoom_meeting
2. Admin assign ke teknisi: PATCH /api/tickets/{id}
   - Status: assigned
   - assigned_to: teknisi_id
3. Admin approve tiket: PATCH /api/tickets/{id}
   - Status: approved
```

### Phase 3: Teknisi Zoom Buat Meeting

```
1. Teknisi login ke portal Zoom (manual)
2. Buat meeting sesuai detail tiket
3. Teknisi buat meeting via API: POST /api/zoom/create-meeting
   - ticket_id: uuid
   - meeting_topic: string
   - co_hosts: array
4. System:
   - Call Zoom API untuk create meeting
   - Simpan meeting data ke zoom_meetings table
   - Update ticket: status=resolved, isikan meeting credentials
```

### Phase 4: Pegawai Join Meeting

```
1. Pegawai lihat detail meeting: GET /api/zoom/meetings/{id}
   - Dapat: meeting_link, passcode, host_key
2. Pegawai klik meeting_link
3. Pegawai claim host dengan host_key
4. Mulai meeting
```

---

## 🗃️ Database Schema

### Users Table (Updated)

```sql
CREATE TABLE users (
    id UUID PRIMARY KEY,
    name VARCHAR(255),
    email VARCHAR(255) UNIQUE,
    password VARCHAR(255),
    
    -- Profil
    nip VARCHAR(255) UNIQUE,
    jabatan VARCHAR(255),
    unit_kerja VARCHAR(255),
    phone VARCHAR(20),
    avatar VARCHAR(255),
    
    -- Roles & Permissions
    roles JSON, -- ["user", "admin_layanan"]
    zoom_account_email VARCHAR(255), -- Email akun Zoom Pro BPS (hanya untuk admin_layanan)
    
    -- Security
    is_active BOOLEAN DEFAULT true,
    failed_login_attempts INT DEFAULT 0,
    locked_until TIMESTAMP NULL,
    
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

### Zoom Meetings Table (New)

```sql
CREATE TABLE zoom_meetings (
    id UUID PRIMARY KEY,
    ticket_id UUID FOREIGN KEY,
    user_id BIGINT FOREIGN KEY, -- Pegawai peminjam
    created_by BIGINT FOREIGN KEY, -- Teknisi yang buat
    
    -- Meeting Info
    meeting_title VARCHAR(255),
    meeting_topic TEXT,
    meeting_date DATE,
    start_time TIME,
    end_time TIME,
    
    -- Zoom Credentials
    meeting_id VARCHAR(255) UNIQUE,
    meeting_link VARCHAR(255),
    passcode VARCHAR(20),
    host_key VARCHAR(20),
    max_participants INT,
    co_hosts JSON,
    
    -- Status
    status ENUM('scheduled', 'in_progress', 'completed', 'cancelled'),
    cancellation_reason TEXT,
    
    -- Snapshot
    requester_name VARCHAR(255),
    requester_email VARCHAR(255),
    requester_unit VARCHAR(255),
    
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

### Tickets Table (Updated)

```sql
ALTER TABLE tickets ADD COLUMN host_key VARCHAR(20) AFTER passcode;
```

---

## 🔌 API Endpoints

### 1. Kalender Zoom
**GET** `/api/zoom/calendar?month=11&year=2025`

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

### 2. Cek Ketersediaan
**GET** `/api/zoom/check-availability?meeting_date=2025-11-25&start_time=14:00&end_time=15:30`

```json
{
  "success": true,
  "available": true,
  "conflicting_meeting": null
}
```

Jika ada konflik:
```json
{
  "success": true,
  "available": false,
  "conflicting_meeting": {
    "title": "Rapat Tim",
    "start_time": "14:00",
    "end_time": "15:00",
    "requester": "Jane Smith"
  }
}
```

### 3. Detail Meeting Zoom
**GET** `/api/zoom/meetings/{id}`

```json
{
  "success": true,
  "meeting": {
    "id": "uuid",
    "title": "Rapat Rutin",
    "topic": "Diskusi Q4",
    "date": "2025-11-25",
    "start_time": "14:00",
    "end_time": "15:30",
    "meeting_link": "https://us02web.zoom.us/j/...",
    "passcode": "123456",
    "host_key": "abc123",
    "status": "scheduled"
  }
}
```

### 4. Buat Meeting Zoom
**POST** `/api/zoom/create-meeting`

Request:
```json
{
  "ticket_id": "uuid",
  "meeting_topic": "Diskusi target Q1 2025",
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
    "meeting_link": "https://us02web.zoom.us/j/...",
    "passcode": "123456",
    "host_key": "abc123",
    "status": "scheduled"
  }
}
```

### 5. Update Status Meeting
**PATCH** `/api/zoom/meetings/{id}/status`

Request:
```json
{
  "status": "completed",
  "cancellation_reason": null
}
```

---

## 📦 Classes & Methods

### ZoomMeetingService

```php
// Cek ketersediaan
isAvailable(string $date, string $startTime, string $endTime): bool

// Dapatkan meeting yang bentrok
getConflictingMeeting(string $date, string $startTime, string $endTime): ?ZoomMeeting

// Buat meeting dari tiket
createMeetingFromTicket(
    Ticket $ticket,
    User $teknisiZoom,
    array $meetingData,
    array $coHosts = [],
    ?int $maxParticipants = null
): ZoomMeeting

// Hitung durasi
calculateDuration(string $startTime, string $endTime): int

// Generate ticket number
generateTicketNumber(): string

// Get kalender
getCalendar(int $month, int $year): array

// Get user meetings
getUserMeetings(User $user, ?string $status = null): array

// Cancel meeting
cancelMeeting(ZoomMeeting $meeting, string $reason): ZoomMeeting
```

### ZoomMeetingController

```php
calendar(Request $request)           // GET /zoom/calendar
checkAvailability(Request $request)  // GET /zoom/check-availability
show($id)                            // GET /zoom/meetings/{id}
createZoomMeeting(Request $request)  // POST /zoom/create-meeting
updateStatus(Request $request, $id)  // PATCH /zoom/meetings/{id}/status
```

### Model Relations

```php
// User Model
User::with('tickets')
User::with('assignedTickets')
User::with('zoomMeetingsCreated')
User::with('zoomMeetingsRequested')

// Ticket Model
Ticket::with('zoomMeeting')

// ZoomMeeting Model
ZoomMeeting::with('ticket')
ZoomMeeting::with('createdBy')
ZoomMeeting::with('requestedBy')
```

---

## 🔗 Zoom API Integration

### TODO: Implement Zoom API Calls

Di `ZoomMeetingController::createZoomMeetingViaAPI()`, implementasikan:

```php
private function createZoomMeetingViaAPI($user, $ticket, $topic, $coHosts = [], $maxParticipants = null)
{
    // Get credentials dari user
    $credentials = $user->zoom_credentials;
    
    // Generate JWT token atau OAuth token
    $token = $this->generateZoomToken($credentials);
    
    // Call Zoom API
    $client = new \GuzzleHttp\Client();
    $response = $client->post('https://api.zoom.us/v2/users/me/meetings', [
        'headers' => [
            'Authorization' => 'Bearer ' . $token,
            'Content-Type' => 'application/json',
        ],
        'json' => [
            'topic' => $topic,
            'type' => 2, // 2 = Scheduled Meeting
            'start_time' => $ticket->zoom_date . 'T' . $ticket->zoom_start_time,
            'duration' => $ticket->zoom_duration,
            'timezone' => 'Asia/Jakarta',
            'settings' => [
                'host_video' => true,
                'participant_video' => true,
                'join_before_host' => false,
                'mute_upon_entry' => false,
                'auto_recording' => 'cloud',
            ],
        ],
    ]);
    
    $meetingData = json_decode($response->getBody(), true);
    
    return [
        'meeting_id' => $meetingData['id'],
        'meeting_link' => $meetingData['join_url'],
        'passcode' => $meetingData['password'],
        'host_key' => $meetingData['h323_password'],
    ];
}
```

**Resources:**
- https://marketplace.zoom.us/docs/api-reference/zoom-api/meetings/meetingcreate
- https://marketplace.zoom.us/docs/api-reference/zoom-api/meetings/meetingget

---

## 🧪 Testing

### Manual Test Cases

```bash
# 1. Login sebagai pegawai
POST /api/login
{
  "email": "pegawai@bps.go.id",
  "password": "password"
}

# 2. Lihat kalender
GET /api/zoom/calendar?month=11&year=2025

# 3. Cek ketersediaan
GET /api/zoom/check-availability?meeting_date=2025-11-25&start_time=14:00&end_time=15:30

# 4. Buat tiket zoom
POST /api/tickets
{
  "title": "Rapat Rutin",
  "description": "Diskusi Q4",
  "type": "zoom_meeting",
  "category_id": "uuid-zoom-category",
  "zoom_date": "2025-11-25",
  "zoom_start_time": "14:00",
  "zoom_end_time": "15:30",
  "participants_count": 15,
  "co_hosts": []
}

# 5. Login sebagai admin
POST /api/login (sebagai admin)

# 6. Lihat tiket zoom
GET /api/tickets?type=zoom_meeting

# 7. Approve tiket
PATCH /api/tickets/{id}
{
  "status": "approved",
  "assigned_to": "uuid-teknisi"
}

# 8. Login sebagai teknisi zoom
POST /api/login (sebagai teknisi)

# 9. Create meeting
POST /api/zoom/create-meeting
{
  "ticket_id": "uuid",
  "meeting_topic": "Diskusi Q4",
  "max_participants": 20
}

# 10. Check kalender (seharusnya ada meeting baru)
GET /api/zoom/calendar?month=11&year=2025

# 11. Detail meeting
GET /api/zoom/meetings/{id}
```

---

## 🔐 Security Considerations

1. **Host Key Encryption**
   ```php
   // Before production, encrypt host_key
   protected $hidden = ['host_key'];
   
   // Or use encryption
   'host_key' => 'encrypted:' . encrypt($hostKey),
   ```

2. **Zoom Credentials Storage**
   - Simpan API key di `.env`, bukan di database
   - Atau encrypt sebelum simpan
   ```php
   'zoom_credentials' => [
       'api_key' => encrypt($apiKey),
       'account_id' => $accountId,
   ]
   ```

3. **Authorization Checks**
   - User hanya bisa lihat meeting mereka sendiri (kecuali admin)
   - Teknisi zoom hanya yang bisa call Zoom API

4. **Rate Limiting**
   - Tambahkan rate limiting untuk API endpoints
   - Terutama untuk create-meeting (Zoom API mempunyai limit)

---

## 📝 Checklist Implementation

- [x] Create ZoomMeeting Model
- [x] Create zoom_meetings Migration
- [x] Update User Model (zoom_credentials)
- [x] Update Ticket Model (host_key)
- [x] Create ZoomMeetingService
- [x] Create ZoomMeetingController
- [x] Create ZoomCategorySeeder
- [ ] Add Routes to routes/api.php
- [ ] Implement Zoom API integration
- [ ] Add Tests (Unit & Feature)
- [ ] Setup Zoom OAuth (optional)
- [ ] Implement Encryption for sensitive data
- [ ] Setup Queue jobs untuk async operations
- [ ] Add Notifications (email, dalam-app)
- [ ] Add Audit Logging

---

## 📞 Support

Untuk implementasi lebih lanjut atau pertanyaan:
1. Lihat `ZOOM_WORKFLOW.md` untuk detail alur
2. Check controller & service methods
3. Review database migrations untuk schema

---

**Last Updated:** 17 Nov 2025  
**Status:** Ready for Implementation
