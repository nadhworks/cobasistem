<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Model VendorRequest
 * 
 * Permintaan jasa vendor untuk perbaikan barang yang kompleks.
 * Admin penyedia akan menerima request ini dan melakukan penjadwalan.
 * 
 * Alur:
 * 1. Teknisi isi form permintaan vendor (via tiket perbaikan)
 * 2. Status: pending → scheduled → in_progress → completed
 * 3. Admin penyedia verifikasi hasil perbaikan vendor
 * 4. Teknisi melanjutkan jika ada pekerjaan lanjutan
 */
class VendorRequest extends Model
{
    use HasUuids;

    protected $table = 'vendor_requests';

    protected $guarded = ['id'];

    protected $casts = [
        'request_date' => 'datetime',
        'scheduled_date' => 'datetime',
        'scheduled_time_start' => 'datetime',
        'scheduled_time_end' => 'datetime',
        'actual_start_date' => 'datetime',
        'actual_end_date' => 'datetime',
        'verification_date' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // =================================================================
    // RELASI
    // =================================================================

    /**
     * Request dari satu tiket perbaikan.
     */
    public function ticket()
    {
        return $this->belongsTo(Ticket::class);
    }

    /**
     * Request dibuat oleh teknisi.
     */
    public function requestedBy()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * Request di-assign ke vendor oleh admin penyedia.
     */
    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    /**
     * Request di-schedule oleh admin penyedia.
     */
    public function scheduledBy()
    {
        return $this->belongsTo(User::class, 'scheduled_by')->nullable();
    }

    /**
     * Hasil perbaikan vendor di-verifikasi oleh admin penyedia.
     */
    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by')->nullable();
    }

    // =================================================================
    // HELPER METHODS
    // =================================================================

    /**
     * Cek apakah sudah di-schedule.
     */
    public function isScheduled(): bool
    {
        return $this->status === 'scheduled';
    }

    /**
     * Cek apakah sudah completed/verified.
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Hitung durasi pengerjaan vendor (dalam hari).
     */
    public function getDurationAttribute(): ?int
    {
        if (!$this->actual_start_date || !$this->actual_end_date) {
            return null;
        }

        return \Carbon\Carbon::parse($this->actual_start_date)
            ->diffInDays(\Carbon\Carbon::parse($this->actual_end_date));
    }
}
