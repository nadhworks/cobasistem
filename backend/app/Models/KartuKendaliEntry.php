<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Model KartuKendaliEntry (Maintenance Record Entry)
 * 
 * Setiap entry merepresentasikan satu kali perbaikan/perawatan barang.
 * Satu kartu kendali memiliki banyak entries (riwayat).
 * 
 * Entry bisa berasal dari:
 * 1. Tiket perbaikan yang selesai (resolved)
 * 2. Verifikasi vendor oleh admin penyedia
 * 3. Pencatatan maintenance rutin
 */
class KartuKendaliEntry extends Model
{
    use HasUuids;

    protected $table = 'kartu_kendali_entries';

    protected $guarded = ['id'];

    protected $casts = [
        'tanggal_perbaikan' => 'date:Y-m-d',
        'items_snapshot' => 'array', // Sparepart yang digunakan
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // =================================================================
    // RELASI
    // =================================================================

    /**
     * Entry milik satu Kartu Kendali.
     */
    public function kartuKendali()
    {
        return $this->belongsTo(KartuKendali::class);
    }

    /**
     * Entry bisa berasal dari satu Tiket perbaikan (optional).
     */
    public function ticket()
    {
        return $this->belongsTo(Ticket::class)->nullable();
    }

    /**
     * Entry bisa berasal dari satu WorkOrder (untuk vendor).
     */
    public function workOrder()
    {
        return $this->belongsTo(WorkOrder::class)->nullable();
    }

    /**
     * Teknisi yang menangani perbaikan.
     */
    public function technician()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Admin penyedia yang memverifikasi (untuk vendor).
     */
    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by')->nullable();
    }

    // =================================================================
    // HELPER METHODS
    // =================================================================

    /**
     * Hitung durasi perbaikan dalam hari.
     */
    public function getDurationInDaysAttribute(): int
    {
        if (!$this->tanggal_selesai) {
            return 0;
        }
        return \Carbon\Carbon::parse($this->tanggal_perbaikan)
            ->diffInDays(\Carbon\Carbon::parse($this->tanggal_selesai));
    }

    /**
     * Hitung total biaya yang digunakan (sparepart + vendor).
     */
    public function getTotalCostAttribute(): float
    {
        $sparepartCost = 0;
        if ($this->items_snapshot) {
            $sparepartCost = collect($this->items_snapshot)
                ->sum(fn($item) => ($item['price'] ?? 0) * ($item['qty'] ?? 0));
        }

        return $sparepartCost + ($this->biaya_vendor ?? 0);
    }
}
