<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 
        'nip', 'jabatan', 'unit_kerja', 'phone', 
        'roles', // array ['user', 'admin_layanan', dll]
        'zoom_account_email', // Email akun Zoom Pro BPS (hanya untuk admin_layanan)
        'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'password' => 'hashed',
        'roles' => 'array', // Wajib array
    ];

    // --- Helper Roles ---
    
    public function hasRole(string $role): bool
    {
        return in_array($role, $this->roles ?? []);
    }

    // Cek apakah user adalah Admin Layanan (yang pegang akun Zoom Pro)
    public function isAdminLayanan(): bool
    {
        return $this->hasRole('admin_layanan');
    }

    /**
     * Cek apakah user adalah Admin Layanan dengan tugas mengelola Zoom.
     * Admin layanan bisa menangani request zoom jika sudah dikonfigurasi
     * dengan email akun Zoom Pro BPS.
     */
    public function isZoomAdministrator(): bool
    {
        return $this->isAdminLayanan() && !empty($this->zoom_account_email);
    }

    /**
     * Cek apakah user adalah Pegawai biasa.
     */
    public function isUser(): bool
    {
        return $this->hasRole('user');
    }

    // =================================================================
    // RELASI
    // =================================================================

    /**
     * Pegawai memiliki banyak tiket.
     */
    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    /**
     * Tiket yang di-assign ke user (untuk admin/teknisi).
     */
    public function assignedTickets()
    {
        return $this->hasMany(Ticket::class, 'assigned_to');
    }

    /**
     * Meeting zoom yang dibuat/dikelola oleh admin layanan.
     */
    public function zoomMeetingsCreated()
    {
        return $this->hasMany(ZoomMeeting::class, 'created_by');
    }

    /**
     * Meeting zoom yang dipinjam oleh pegawai.
     */
    public function zoomMeetingsRequested()
    {
        return $this->hasMany(ZoomMeeting::class, 'user_id');
    }
}