<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Model KartuKendali (Maintenance Record Header)
 * 
 * Menyimpan header kartu kendali untuk satu aset.
 * Satu aset memiliki satu kartu kendali yang berisi multiple entries (riwayat perbaikan).
 * 
 * Format dokumen: KK-[KODE_BARANG]-[TAHUN]
 * Contoh: KK-3100101007-2024
 */
class KartuKendali extends Model
{
    use HasUuids;

    protected $table = 'kartu_kendali';

    protected $guarded = ['id'];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // =================================================================
    // RELASI
    // =================================================================

    /**
     * Kartu kendali milik satu aset.
     */
    public function asset()
    {
        return $this->belongsTo(Asset::class);
    }

    /**
     * Kartu kendali memiliki banyak entries (riwayat perbaikan).
     */
    public function entries()
    {
        return $this->hasMany(KartuKendaliEntry::class)->orderByDesc('created_at');
    }

    // =================================================================
    // HELPER METHODS
    // =================================================================

    /**
     * Generate nomor kartu kendali.
     * Format: KK-[KODE_BARANG]-[TAHUN]
     */
    public function getNomorKartuAttribute(): string
    {
        $kodeBarang = $this->asset->kode_barang;
        $tahun = $this->created_at->year;
        return "KK-{$kodeBarang}-{$tahun}";
    }

    /**
     * Hitung total kali barang diperbaiki.
     */
    public function getTotalPerbaikanAttribute(): int
    {
        return $this->entries()
            ->where('tipe_perbaikan', '!=', 'konsultasi')
            ->count();
    }

    /**
     * Dapatkan entry perbaikan terakhir.
     */
    public function getLastEntryAttribute(): ?KartuKendaliEntry
    {
        return $this->entries()->first();
    }

    /**
     * Status barang berdasarkan entry terakhir.
     */
    public function getCurrentConditionAttribute(): string
    {
        $lastEntry = $this->getLastEntryAttribute();
        return $lastEntry?->kondisi_akhir ?? $this->asset->kondisi;
    }
}
