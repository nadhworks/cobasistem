<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Asset extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    /**
     * Konversi tipe data otomatis.
     * Decimal:2 digunakan agar output JSON konsisten 2 angka di belakang koma.
     */
    protected $casts = [
        'tgl_perolehan' => 'date:Y-m-d',
        'tgl_awal_pakai' => 'date:Y-m-d',
        'nilai_perolehan' => 'decimal:2',
        'nilai_mutasi' => 'decimal:2',
        'nilai_perolehan_awal' => 'decimal:2',
        'nilai_penyusutan' => 'decimal:2',
        'nilai_buku' => 'decimal:2',
        'jumlah_foto' => 'integer',
    ];

    // =================================================================
    // RELASI
    // =================================================================

    /**
     * Aset memiliki satu Kartu Kendali (Header History).
     */
    public function kartuKendali()
    {
        return $this->hasOne(KartuKendali::class);
    }

    /**
     * Aset bisa memiliki banyak tiket perbaikan.
     */
    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }
}