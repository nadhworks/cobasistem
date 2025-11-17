<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Model SparePartRequest
 * 
 * Permintaan sparepart dari teknisi untuk perbaikan barang.
 * Admin penyedia akan menerima request ini dan melakukan pengadaan.
 * 
 * Alur:
 * 1. Teknisi isi form permintaan sparepart (via tiket perbaikan)
 * 2. Status: pending → approved → received
 * 3. Teknisi melanjutkan perbaikan setelah sparepart tersedia
 */
class SparePartRequest extends Model
{
    use HasUuids;

    protected $table = 'sparepart_requests';

    protected $guarded = ['id'];

    protected $casts = [
        'items' => 'array', // [{name, qty, unit, estimated_price}]
        'request_date' => 'datetime',
        'approval_date' => 'datetime',
        'received_date' => 'datetime',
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
     * Request di-approve oleh admin penyedia.
     */
    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by')->nullable();
    }

    /**
     * Sparepart diterima oleh teknisi.
     */
    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by')->nullable();
    }

    // =================================================================
    // HELPER METHODS
    // =================================================================

    /**
     * Hitung total estimated cost.
     */
    public function getEstimatedTotalAttribute(): float
    {
        return collect($this->items)->sum(fn($item) => 
            ($item['estimated_price'] ?? 0) * ($item['qty'] ?? 0)
        );
    }

    /**
     * Hitung total actual cost (setelah diterima).
     */
    public function getActualTotalAttribute(): float
    {
        return collect($this->items)->sum(fn($item) => 
            ($item['actual_price'] ?? 0) * ($item['qty'] ?? 0)
        );
    }

    /**
     * Cek apakah sudah diterima.
     */
    public function isReceived(): bool
    {
        return $this->status === 'received';
    }
}
