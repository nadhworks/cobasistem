# Setup Backend & Connect dengan Frontend

## 🔧 Step 1: Setup Database & Migrations

### 1.1 Konfigurasi Database (`.env`)

```bash
# Edit file .env di root backend
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sistem_layanan_internal
DB_USERNAME=root
DB_PASSWORD=
```

### 1.2 Jalankan Migrations

```bash
# Di folder backend, jalankan:
php artisan migrate

# Jika perlu fresh (reset semua data):
php artisan migrate:fresh

# Jika perlu fresh dengan seeding:
php artisan migrate:fresh --seed
```

**Output yang diharapkan:**
```
Migration table created successfully.
Migrating: 0001_01_01_000000_create_users_table
Migrated:  0001_01_01_000000_create_users_table (...)
...
[OK] All migrations executed successfully.
```

---

## 🌱 Step 2: Seed Database (Optional tapi Recommended)

### 2.1 Buat Seeder untuk Test Data

```bash
# Generate seeder baru
php artisan make:seeder UserSeeder
php artisan make:seeder VendorSeeder
```

### 2.2 Edit `database/seeders/UserSeeder.php`

```php
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Pegawai
        User::create([
            'name' => 'Ahmad Fadli',
            'email' => 'pegawai@bps.go.id',
            'password' => bcrypt('password'),
            'nip' => '123456789',
            'jabatan' => 'Analis Data',
            'unit_kerja' => 'Divisi Analisis',
            'phone' => '081234567890',
            'roles' => ['user'],
            'is_active' => true,
        ]);

        // Admin Layanan (tanpa zoom)
        User::create([
            'name' => 'Budi Santoso',
            'email' => 'admin@bps.go.id',
            'password' => bcrypt('password'),
            'nip' => '987654321',
            'jabatan' => 'Admin Layanan',
            'unit_kerja' => 'Divisi Layanan',
            'phone' => '082234567890',
            'roles' => ['admin_layanan'],
            'is_active' => true,
        ]);

        // Admin Layanan (dengan tugas zoom)
        User::create([
            'name' => 'Citra Dewi',
            'email' => 'admin.zoom@bps.go.id',
            'password' => bcrypt('password'),
            'nip' => '555666777',
            'jabatan' => 'Admin Layanan',
            'unit_kerja' => 'Divisi Layanan',
            'phone' => '083234567890',
            'roles' => ['admin_layanan'],
            'zoom_account_email' => 'bps-zoom@bps.go.id',
            'is_active' => true,
        ]);

        // Teknisi
        User::create([
            'name' => 'Doni Hartawan',
            'email' => 'teknisi@bps.go.id',
            'password' => bcrypt('password'),
            'nip' => '444555666',
            'jabatan' => 'Teknisi',
            'unit_kerja' => 'Divisi Teknis',
            'phone' => '084234567890',
            'roles' => ['teknisi'],
            'is_active' => true,
        ]);
    }
}
```

### 2.3 Edit `database/seeders/VendorSeeder.php`

```php
<?php

namespace Database\Seeders;

use App\Models\Vendor;
use Illuminate\Database\Seeder;

class VendorSeeder extends Seeder
{
    public function run(): void
    {
        Vendor::create([
            'nama_vendor' => 'Toko AC Sejahtera',
            'tipe_layanan' => 'AC Service',
            'pic_name' => 'Andi Wijaya',
            'pic_phone' => '081234567890',
            'pic_email' => 'andi@tokoac.com',
            'alamat' => 'Jl. Merdeka No. 123',
            'kota' => 'Jakarta',
            'is_active' => true,
        ]);

        Vendor::create([
            'nama_vendor' => 'Komputer Profesional',
            'tipe_layanan' => 'Repair Komputer',
            'pic_name' => 'Budi Komputer',
            'pic_phone' => '082234567890',
            'pic_email' => 'budi@komputerpro.com',
            'alamat' => 'Jl. Sudirman No. 456',
            'kota' => 'Jakarta',
            'is_active' => true,
        ]);

        Vendor::create([
            'nama_vendor' => 'Printer Service Center',
            'tipe_layanan' => 'Printer Maintenance',
            'pic_name' => 'Citra Print',
            'pic_phone' => '083234567890',
            'pic_email' => 'citra@printcenter.com',
            'alamat' => 'Jl. Gatot Subroto No. 789',
            'kota' => 'Jakarta',
            'is_active' => true,
        ]);
    }
}
```

### 2.4 Edit `database/seeders/DatabaseSeeder.php`

```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            ZoomCategorySeeder::class,
            VendorSeeder::class,
        ]);
    }
}
```

### 2.5 Jalankan Seeder

```bash
php artisan db:seed

# Atau fresh + seed sekaligus
php artisan migrate:fresh --seed
```

---

## 🚀 Step 3: Setup Laravel Sanctum (Authentication)

### 3.1 Install Sanctum

```bash
# Sanctum biasanya sudah terinstall
# Jika belum:
composer require laravel/sanctum

# Publish config
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"

# Migrate
php artisan migrate
```

### 3.2 Edit `config/sanctum.php` (jika perlu)

```php
// Tambahkan domain frontend di stateful

'stateful' => explode(',', env('SANCTUM_STATEFUL_DOMAINS', sprintf(
    '%s%s',
    'localhost,localhost:3000,127.0.0.1,127.0.0.1:3000',
    env('APP_URL') ? ','.parse_url(env('APP_URL'), PHP_URL_HOST) : ''
))),
```

### 3.3 Update `.env`

```bash
SANCTUM_STATEFUL_DOMAINS=localhost:3000,localhost:3001,127.0.0.1:3000,127.0.0.1:3001
SESSION_DOMAIN=localhost
```

---

## 🔌 Step 4: Setup API Routes

### 4.1 Edit `routes/api.php`

```php
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ZoomMeetingController;
use App\Http\Controllers\RepairTicketController;
use App\Http\Controllers\TicketController;

// ============================================================
// PUBLIC ROUTES (Tanpa Auth)
// ============================================================

// Auth
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
Route::get('/user', fn(Request $request) => $request->user())->middleware('auth:sanctum');

// ============================================================
// PROTECTED ROUTES (Butuh Auth)
// ============================================================

Route::middleware('auth:sanctum')->group(function () {
    // ===== ZOOM BOOKING =====
    Route::prefix('zoom')->group(function () {
        Route::get('/calendar', [ZoomMeetingController::class, 'calendar']);
        Route::get('/check-availability', [ZoomMeetingController::class, 'checkAvailability']);
        Route::get('/meetings/{id}', [ZoomMeetingController::class, 'show']);
        Route::post('/create-meeting', [ZoomMeetingController::class, 'createZoomMeeting']);
        Route::patch('/meetings/{id}/status', [ZoomMeetingController::class, 'updateStatus']);
    });

    // ===== REPAIR TICKETS =====
    Route::prefix('repair-tickets')->group(function () {
        Route::get('/', [RepairTicketController::class, 'index']);
        Route::post('/', [RepairTicketController::class, 'store']);
        Route::get('/{id}', [RepairTicketController::class, 'show']);
        Route::patch('/{id}/diagnose', [RepairTicketController::class, 'updateDiagnosis']);
        Route::post('/{id}/complete-direct', [RepairTicketController::class, 'completeDirectRepair']);
        Route::post('/{id}/request-sparepart', [RepairTicketController::class, 'requestSparepart']);
        Route::post('/{id}/request-vendor', [RepairTicketController::class, 'requestVendor']);
        Route::post('/{id}/mark-unrepairable', [RepairTicketController::class, 'markUnrepairable']);
        Route::patch('/{id}/close', [RepairTicketController::class, 'closeTicket']);
    });

    // ===== SPAREPART REQUESTS =====
    Route::prefix('sparepart-requests')->group(function () {
        Route::patch('/{id}/approve', [RepairTicketController::class, 'approveSparepart']);
        Route::patch('/{id}/receive', [RepairTicketController::class, 'receiveSparepart']);
    });

    // ===== VENDOR REQUESTS =====
    Route::prefix('vendor-requests')->group(function () {
        Route::patch('/{id}/schedule', [RepairTicketController::class, 'scheduleVendor']);
        Route::patch('/{id}/verify', [RepairTicketController::class, 'verifyVendorWork']);
    });

    // ===== GENERAL TICKETS =====
    Route::apiResource('tickets', TicketController::class);

    // ===== VENDORS =====
    Route::get('/vendors', [RepairTicketController::class, 'listVendors']);
});
```

---

## 🔐 Step 5: Buat Auth Controller

```bash
php artisan make:controller AuthController
```

Edit `app/Http/Controllers/AuthController.php`:

```php
<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'error' => 'Invalid credentials'
            ], 401);
        }

        if (!$user->is_active) {
            return response()->json([
                'error' => 'User account is inactive'
            ], 403);
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'user' => $user,
            'token' => $token,
        ]);
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6',
            'nip' => 'required|unique:users',
            'jabatan' => 'required',
            'unit_kerja' => 'required',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'nip' => $request->nip,
            'jabatan' => $request->jabatan,
            'unit_kerja' => $request->unit_kerja,
            'roles' => ['user'],
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'user' => $user,
            'token' => $token,
        ], 201);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully'
        ]);
    }
}
```

---

## ⚙️ Step 6: Enable CORS (untuk frontend)

### 6.1 Edit `.env`

```bash
FRONTEND_URL=http://localhost:3000
```

### 6.2 Edit `config/cors.php`

```php
'allowed_origins' => [
    env('FRONTEND_URL', 'http://localhost:3000'),
    'http://localhost:3000',
    'http://127.0.0.1:3000',
],

'allowed_methods' => ['*'],

'allowed_headers' => ['*'],

'exposed_headers' => ['Authorization'],

'max_age' => 0,

'supports_credentials' => true,
```

---

## 🎯 Step 7: Start Backend Server

```bash
# Di folder backend, jalankan:
php artisan serve

# Default akan jalan di http://127.0.0.1:8000

# Jika ingin port berbeda:
php artisan serve --port=8080
```

**Output yang diharapkan:**
```
   INFO  Server running on [http://127.0.0.1:8000].

  Press Ctrl+C to stop the server
```

---

## 🌐 Step 8: Connect Frontend dengan Backend

### 8.1 Setup Environment Frontend

Di folder frontend, buat file `.env` atau `.env.local`:

```bash
VITE_API_URL=http://127.0.0.1:8000/api
VITE_APP_URL=http://127.0.0.1:8000
```

### 8.2 Setup Axios/Fetch Interceptor

**Frontend (Contoh React + Axios):**

```javascript
// services/api.js
import axios from 'axios';

const API = axios.create({
    baseURL: import.meta.env.VITE_API_URL,
    headers: {
        'Content-Type': 'application/json',
    },
    withCredentials: true, // Important for cookies
});

// Interceptor untuk menambah token
API.interceptors.request.use((config) => {
    const token = localStorage.getItem('token');
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

// Interceptor untuk handle error
API.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401) {
            // Token expired, redirect to login
            localStorage.removeItem('token');
            window.location.href = '/login';
        }
        return Promise.reject(error);
    }
);

export default API;
```

### 8.3 Login Flow

```javascript
// services/auth.js
import API from './api';

export const login = async (email, password) => {
    const response = await API.post('/login', { email, password });
    localStorage.setItem('token', response.data.token);
    return response.data;
};

export const logout = async () => {
    await API.post('/logout');
    localStorage.removeItem('token');
};

export const getCurrentUser = async () => {
    const response = await API.get('/user');
    return response.data;
};
```

### 8.4 Contoh API Call untuk Zoom

```javascript
// services/zoom.js
import API from './api';

export const getZoomCalendar = async (month, year) => {
    const response = await API.get('/zoom/calendar', {
        params: { month, year }
    });
    return response.data;
};

export const createZoomTicket = async (ticketData) => {
    const response = await API.post('/tickets', ticketData);
    return response.data;
};

export const createZoomMeeting = async (ticketId, topicData) => {
    const response = await API.post('/zoom/create-meeting', {
        ticket_id: ticketId,
        ...topicData
    });
    return response.data;
};
```

---

## 🧪 Step 9: Test API dengan Postman/Insomnia

### 9.1 Import Collection

```json
{
  "info": {
    "name": "Sistem Layanan Internal API"
  },
  "item": [
    {
      "name": "Login",
      "request": {
        "method": "POST",
        "url": "http://127.0.0.1:8000/api/login",
        "body": {
          "raw": {
            "email": "pegawai@bps.go.id",
            "password": "password"
          }
        }
      }
    },
    {
      "name": "Get User",
      "request": {
        "method": "GET",
        "url": "http://127.0.0.1:8000/api/user",
        "header": {
          "Authorization": "Bearer YOUR_TOKEN_HERE"
        }
      }
    },
    {
      "name": "Get Zoom Calendar",
      "request": {
        "method": "GET",
        "url": "http://127.0.0.1:8000/api/zoom/calendar?month=11&year=2025",
        "header": {
          "Authorization": "Bearer YOUR_TOKEN_HERE"
        }
      }
    }
  ]
}
```

---

## 📋 Checklist Setup Lengkap

- [ ] Database sudah create dan configured di `.env`
- [ ] `php artisan migrate` sudah dijalankan
- [ ] `php artisan db:seed` sudah dijalankan (optional)
- [ ] Sanctum sudah konfigurasi
- [ ] Routes di `routes/api.php` sudah ditambah
- [ ] AuthController sudah dibuat
- [ ] CORS sudah dikonfigurasi
- [ ] `php artisan serve` berjalan
- [ ] Frontend `.env` sudah dikonfigurasi dengan `VITE_API_URL`
- [ ] Axios interceptor sudah setup
- [ ] Login berhasil dan mendapat token
- [ ] API endpoint bisa diakses dengan token

---

## 🚨 Troubleshooting

### Error: "CORS policy: No 'Access-Control-Allow-Origin' header"
**Solusi:** Pastikan CORS sudah dikonfigurasi di `config/cors.php`

### Error: "Unauthenticated" saat call API
**Solusi:** 
- Pastikan token sudah disimpan di localStorage
- Pastikan header `Authorization: Bearer TOKEN` sudah ditambah di request
- Pastikan token masih valid (belum expired)

### Error: "419 Expired Token"
**Solusi:** Pastikan `withCredentials: true` di Axios config untuk CSRF protection

### Error: "Target class does not exist"
**Solusi:** Jalankan `php artisan clear-cache` atau `composer dump-autoload`

### Database error
**Solusi:** 
- Pastikan MySQL running
- Pastikan `.env` DB configuration benar
- Jalankan `php artisan migrate`

---

## 📚 Dokumentasi Lengkap

- **Zoom Workflow:** `/backend/ZOOM_WORKFLOW.md`
- **Repair Workflow:** `/backend/REPAIR_WORKFLOW.md`
- **Implementation Guide:** `/backend/IMPLEMENTATION_GUIDE.md`

---

**Last Updated:** 17 Nov 2025
