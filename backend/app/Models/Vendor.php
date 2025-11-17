<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Model Vendor
 * 
 * Data vendor/penyedia jasa untuk perbaikan barang.
 * Teknisi/admin bisa request vendor untuk perbaikan tertentu.
 */
class Vendor extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // =================================================================
    // RELASI
    // =================================================================

    /**
     * Vendor memiliki banyak request.
     */
    public function vendorRequests()
    {
        return $this->hasMany(VendorRequest::class);
    }

    // =================================================================
    // HELPER METHODS
    // =================================================================

    /**
     * Cek apakah vendor active.
     */
    public function isActive(): bool
    {
        return $this->is_active;
    }

    /**
     * Hitung total job yang sudah dikerjakan.
     */
    public function getCompletedJobsCountAttribute(): int
    {
        return $this->vendorRequests()
            ->where('status', 'completed')
            ->count();
    }

    /**
     * Hitung rating dari job yang sudah selesai.
     */
    public function getAverageRatingAttribute(): float
    {
        $rating = $this->vendorRequests()
            ->where('status', 'completed')
            ->whereNotNull('rating')
            ->avg('rating');

        return $rating ?? 0;
    }
}
