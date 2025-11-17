# Alur Perbaikan Barang - Backend Setup

## 📋 Ringkasan Alur

```
PEGAWAI (User)
    ↓
1. Buat Tiket Perbaikan Barang
    - Isi: Judul, Deskripsi Masalah, Kode Barang, Kategori Masalah, Severity, Lokasi
    ↓
2. Submit Tiket (Status: submitted)
    ↓
AUTO: Sistem assign ke TEKNISI dengan workload paling ringan
    ↓

TEKNISI
    ↓
1. Terima Tiket (Status: assigned)
    ↓
2. Lakukan Diagnosa Masalah
    - Update kategori masalah (jika berbeda dari pegawai)
    - Pilih metode perbaikan: direct | sparepart | vendor | unrepairable
    ↓

BRANCHING BASED ON REPAIR METHOD:

    ┌─────────────────────────────────────────────────────────────┐
    │                                                             │
    ▼ (direct)                 ▼ (sparepart)      ▼ (vendor)     ▼ (unrepairable)
    
DIRECT REPAIR          SPAREPART FLOW        VENDOR FLOW        NOT REPAIRABLE
─────────────────      ──────────────        ──────────────     ────────────────
1. Do repair           1. Request            1. Request         1. Fill reason
2. Update status          sparepart              vendor          2. Mark unrepairable
3. Complete              (pending)             (pending)        3. Update asset
4. Close                                                            condition to
                       2. ADMIN APPROVE         2. ADMIN            "Rusak Berat"
                          (approved)              SCHEDULE        4. Close
                                                 (scheduled)
                       3. TECHNISI
                          RECEIVE              3. VENDOR
                          (received)              WORK IN
                                                 PROGRESS
                       4. CONTINUE
                          REPAIR               4. ADMIN
                                                  VERIFY
                       5. COMPLETE               (completed)

                       6. CREATE
                          KARTU KENDALI       5. CREATE
                                                 KARTU KENDALI
    ↓
Semua alur → Tiket status: resolved
    ↓
ADMIN PENYEDIA
    ↓
1. Verify semua pekerjaan
2. Buat/Update Kartu Kendali (riwayat maintenance)

    ↓
PEGAWAI
    ↓
1. Lihat status tiket resolved
2. Confirm & close tiket (Status: closed)
    ↓
SELESAI - Kartu kendali tercatat untuk audit trail
```

---

## 🗂️ Database Schema

### Assets Table (Existing)
```
assets
├── id (UUID)
├── kode_barang
├── nama_barang
├── nup
├── merk
├── kondisi (enum: Baik, Rusak Ringan, Rusak Berat)
├── serial_aset
├── ruangan
└── pengguna
```

### Tickets Table (Updated)
```
tickets
├── id (UUID)
├── ticket_number (PR-2025-001 for repairs)
├── title
├── description
├── type (enum: perbaikan, zoom_meeting)
├── status (submitted → assigned → in_progress → resolved → closed)
├── user_id (FK: users.id) - Pegawai
├── assigned_to (FK: users.id) - Teknisi
├── category_id
│
├─── REPAIR SPECIFIC ───
├── asset_id (FK: assets.id)
├── problem_category (hardware, software, lainnya)
├── problem_description
├── diagnosis_description (filled by technician)
├── severity (low, normal, high, critical)
├── location
├── repair_method (direct, sparepart, vendor, unrepairable)
├── unrepairable_reason
│
└── timestamps
```

### KartuKendali Table (Maintenance Records Header)
```
kartu_kendali
├── id (UUID)
├── asset_id (FK: assets.id)
├── asset_code_snapshot
├── asset_name_snapshot
├── asset_type_snapshot
├── merk_snapshot
└── timestamps
```

### KartuKendaliEntry Table (Maintenance Records Detail)
```
kartu_kendali_entries
├── id (UUID)
├── kartu_kendali_id (FK)
├── ticket_id (FK: tickets.id)
├── work_order_id (FK: work_orders.id)
├── created_by (FK: users.id) - Teknisi
├── verified_by (FK: users.id) - Admin
├── tanggal_perbaikan
├── tanggal_selesai
├── tipe_perbaikan (maintenance, repair_direct, repair_sparepart, repair_vendor)
├── deskripsi_kerusakan
├── deskripsi_perbaikan
├── hasil_akhir
├── kondisi_awal
├── kondisi_akhir
├── items_snapshot (spareparts used)
├── biaya_sparepart
├── biaya_vendor
├── total_biaya
└── timestamps
```

### SparePartRequest Table
```
sparepart_requests
├── id (UUID)
├── request_number (SP-2025-001)
├── ticket_id (FK: tickets.id)
├── requested_by (FK: users.id) - Teknisi
├── approved_by (FK: users.id) - Admin
├── received_by (FK: users.id) - Teknisi
├── items (JSON) - [{name, qty, unit, estimated_price, actual_price}]
├── status (pending → approved → received)
├── request_date
├── approval_date
├── received_date
└── timestamps
```

### VendorRequest Table
```
vendor_requests
├── id (UUID)
├── request_number (VR-2025-001)
├── ticket_id (FK: tickets.id)
├── vendor_id (FK: vendors.id)
├── requested_by (FK: users.id) - Teknisi
├── scheduled_by (FK: users.id) - Admin
├── verified_by (FK: users.id) - Admin
├── problem_description
├── scope_of_work
├── estimated_days
├── estimated_cost
├── scheduled_date
├── scheduled_time_start
├── scheduled_time_end
├── actual_start_date
├── actual_end_date
├── actual_result
├── actual_cost
├── rating (1-5)
├── verification_date
├── status (pending → scheduled → in_progress → completed)
└── timestamps
```

### Vendor Table
```
vendors
├── id (UUID)
├── nama_vendor
├── tipe_layanan
├── pic_name
├── pic_phone
├── pic_email
├── alamat
├── kota
├── is_active
└── timestamps
```

---

## 🔌 API Endpoints

### 1. Pegawai: Buat Tiket Perbaikan

**POST** `/api/repair-tickets`

Request:
```json
{
  "title": "Komputer Kantor Rusak",
  "description": "Layar hitam, tidak bisa dinyalakan",
  "asset_id": "uuid-asset",
  "problem_category": "hardware",
  "severity": "high",
  "location": "Ruang Meeting A"
}
```

Response:
```json
{
  "success": true,
  "message": "Tiket perbaikan berhasil dibuat",
  "ticket": {
    "id": "uuid",
    "ticket_number": "PR-2025-001",
    "title": "Komputer Kantor Rusak",
    "status": "assigned",
    "assigned_to": {
      "id": 5,
      "name": "Budi Santoso (Teknisi)"
    }
  }
}
```

---

### 2. Teknisi: View Tiket Perbaikan

**GET** `/api/repair-tickets/{id}`

Response:
```json
{
  "success": true,
  "ticket": {
    "id": "uuid",
    "ticket_number": "PR-2025-001",
    "title": "Komputer Kantor Rusak",
    "description": "Layar hitam, tidak bisa dinyalakan",
    "asset": {
      "id": "uuid",
      "kode_barang": "3100101007",
      "nama_barang": "Komputer Desktop",
      "merk": "Dell",
      "kondisi": "Baik"
    },
    "user": {
      "name": "Ahmad Fadli",
      "unit_kerja": "Divisi Analisis"
    },
    "status": "assigned",
    "assigned_to": {
      "name": "Budi Santoso"
    }
  }
}
```

---

### 3. Teknisi: Update Diagnosa

**PATCH** `/api/repair-tickets/{id}/diagnose`

Request:
```json
{
  "diagnosis_description": "Motherboard short circuit, power supply dead",
  "problem_category": "hardware",
  "repair_method": "vendor"
}
```

Response:
```json
{
  "success": true,
  "message": "Diagnosa berhasil diperbarui",
  "ticket": {
    "id": "uuid",
    "status": "in_progress",
    "diagnosis_description": "Motherboard short circuit...",
    "repair_method": "vendor"
  }
}
```

---

### 4. Teknisi: Selesaikan Perbaikan Direct

**POST** `/api/repair-tickets/{id}/complete-direct`

Request:
```json
{
  "result_description": "Cleaned dust, replaced thermal paste, working fine now"
}
```

Response:
```json
{
  "success": true,
  "message": "Perbaikan berhasil diselesaikan",
  "ticket": {
    "id": "uuid",
    "status": "resolved"
  }
}
```

---

### 5. Teknisi: Request Sparepart

**POST** `/api/repair-tickets/{id}/request-sparepart`

Request:
```json
{
  "items": [
    {
      "name": "RAM 8GB DDR4",
      "qty": 1,
      "unit": "pcs",
      "estimated_price": 800000
    },
    {
      "name": "Thermal Paste",
      "qty": 1,
      "unit": "tube",
      "estimated_price": 50000
    }
  ],
  "notes": "ASAP dibutuhkan, sudah janjian dengan user"
}
```

Response:
```json
{
  "success": true,
  "message": "Permintaan sparepart berhasil dibuat",
  "request": {
    "id": "uuid",
    "request_number": "SP-2025-001",
    "status": "pending",
    "items": [...]
  }
}
```

---

### 6. Admin: Approve Sparepart

**PATCH** `/api/sparepart-requests/{id}/approve`

Response:
```json
{
  "success": true,
  "message": "Permintaan sparepart berhasil di-approve",
  "request": {
    "id": "uuid",
    "status": "approved",
    "approval_date": "2025-11-17T10:30:00Z"
  }
}
```

---

### 7. Teknisi: Receive Sparepart

**PATCH** `/api/sparepart-requests/{id}/receive`

Request:
```json
{
  "actual_prices": [850000, 55000]
}
```

Response:
```json
{
  "success": true,
  "message": "Sparepart berhasil diterima",
  "request": {
    "id": "uuid",
    "status": "received",
    "received_date": "2025-11-17T11:00:00Z"
  }
}
```

---

### 8. Teknisi: Request Vendor

**POST** `/api/repair-tickets/{id}/request-vendor`

Request:
```json
{
  "vendor_id": "uuid-vendor",
  "problem_description": "Air conditioner tidak mengeluarkan dingin, mungkin freon habis",
  "scope_of_work": "Check freon level, refill if needed",
  "estimated_days": 2,
  "estimated_cost": 500000
}
```

Response:
```json
{
  "success": true,
  "message": "Permintaan vendor berhasil dibuat",
  "request": {
    "id": "uuid",
    "request_number": "VR-2025-001",
    "status": "pending",
    "vendor": {
      "nama_vendor": "Toko AC Sejahtera",
      "tipe_layanan": "AC Service"
    }
  }
}
```

---

### 9. Admin: Schedule Vendor

**PATCH** `/api/vendor-requests/{id}/schedule`

Request:
```json
{
  "scheduled_date": "2025-11-20",
  "time_start": "09:00",
  "time_end": "12:00"
}
```

Response:
```json
{
  "success": true,
  "message": "Vendor berhasil di-schedule",
  "request": {
    "id": "uuid",
    "status": "scheduled",
    "scheduled_date": "2025-11-20",
    "scheduled_time_start": "09:00"
  }
}
```

---

### 10. Admin: Verify Vendor Work

**PATCH** `/api/vendor-requests/{id}/verify`

Request:
```json
{
  "result": "repaired",
  "actual_cost": 450000,
  "rating": 5,
  "notes": "Vendor cepat dan profesional, perbaikan sempurna"
}
```

Response:
```json
{
  "success": true,
  "message": "Hasil vendor berhasil diverifikasi",
  "request": {
    "id": "uuid",
    "status": "completed",
    "actual_result": "repaired",
    "verification_date": "2025-11-20T12:30:00Z"
  }
}
```

---

### 11. Teknisi: Mark as Unrepairable

**POST** `/api/repair-tickets/{id}/mark-unrepairable`

Request:
```json
{
  "reason": "Motherboard rusak berat, komponen kritis tidak tersedia di pasaran"
}
```

Response:
```json
{
  "success": true,
  "message": "Barang ditandai tidak bisa diperbaiki",
  "ticket": {
    "id": "uuid",
    "status": "resolved",
    "repair_method": "unrepairable",
    "unrepairable_reason": "..."
  }
}
```

---

### 12. Pegawai: Close Tiket

**PATCH** `/api/repair-tickets/{id}/close`

Response:
```json
{
  "success": true,
  "message": "Tiket berhasil ditutup",
  "ticket": {
    "id": "uuid",
    "status": "closed"
  }
}
```

---

### 13. List Vendor (for dropdown)

**GET** `/api/vendors`

Response:
```json
{
  "success": true,
  "vendors": [
    {
      "id": "uuid",
      "nama_vendor": "Toko AC Sejahtera",
      "tipe_layanan": "AC Service",
      "pic_name": "Andi Wijaya",
      "pic_phone": "081234567890"
    }
  ]
}
```

---

## 👥 Role Permissions

| Action | Pegawai | Teknisi | Admin Layanan |
|--------|---------|---------|---------------|
| Buat tiket | ✅ | - | - |
| View tiket | ✅ (milik sendiri) | ✅ (assigned) | ✅ |
| Update diagnosa | - | ✅ | - |
| Complete direct repair | - | ✅ | - |
| Request sparepart | - | ✅ | - |
| Request vendor | - | ✅ | - |
| Approve sparepart | - | - | ✅ |
| Receive sparepart | - | ✅ | - |
| Schedule vendor | - | - | ✅ |
| Verify vendor work | - | - | ✅ |
| Mark unrepairable | - | ✅ | - |
| Close tiket | ✅ (milik sendiri) | - | - |

---

## 🔄 Status Workflow

### Ticket Status

```
submitted
    ↓
assigned (auto-assign to technician)
    ↓
in_progress (when technician diagnoses)
    │
    ├─→ resolved (when repair done or unrepairable)
    │       ↓
    │    closed (user confirms)
    │
    └─→ rejected (if can't be repaired)
```

### SparePartRequest Status

```
pending (user request)
    ↓
approved (admin approve)
    ↓
received (technician receive)
    ↓
(technician continue repair)
```

### VendorRequest Status

```
pending (user request)
    ↓
scheduled (admin schedule)
    ↓
in_progress (vendor working)
    ↓
completed (admin verify)
    ↓
(ticket resolved)
```

---

## 📦 Service Methods

### RepairService

```php
// Create & manage tickets
generateTicketNumber(): string
createRepairTicket(...): Ticket
assignToTechnician(Ticket): Ticket
updateDiagnosis(...): Ticket

// Direct repair
completeDirectRepair(...): Ticket

// Sparepart flow
requestSparepart(...): SparePartRequest
approveSparePartRequest(...): SparePartRequest
receiveSparepart(...): SparePartRequest

// Vendor flow
requestVendor(...): VendorRequest
scheduleVendor(...): VendorRequest
verifyVendorWork(...): VendorRequest

// Final steps
markAsUnrepairable(...): Ticket
createKartuKendaliEntry(...): KartuKendaliEntry
closeTicket(...): Ticket
```

---

## 🛠️ Implementation Checklist

- [x] Create KartuKendali Model
- [x] Create KartuKendaliEntry Model
- [x] Create SparePartRequest Model
- [x] Create VendorRequest Model
- [x] Create Vendor Model
- [x] Update Ticket Model
- [x] Update migrations
- [x] Create RepairService
- [x] Create RepairTicketController
- [ ] Add routes to routes/api.php
- [ ] Create tests
- [ ] Add notifications (email/in-app)
- [ ] Add audit logging
- [ ] Add report generation (Kartu Kendali PDF)

---

## 📝 Catatan Penting

1. **Auto Assignment**: Sistem otomatis assign tiket ke teknisi dengan tiket active paling sedikit
2. **Kategori Update**: Teknisi bisa update kategori masalah yang diisi pegawai saat diagnosa
3. **Kartu Kendali**: Satu aset = satu kartu kendali, tetapi banyak entries (riwayat perbaikan)
4. **Kondisi Aset**: Otomatis diupdate berdasarkan hasil perbaikan di kartu kendali entry
5. **Snapshot Data**: Data user/aset di-snapshot agar history tetap akurat meski user/aset berubah

---

**Last Updated:** 17 Nov 2025  
**Status:** Ready for Route Setup & Testing
