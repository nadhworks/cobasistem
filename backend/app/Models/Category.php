<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    protected $casts = [
        // Mengubah JSON di database menjadi Array PHP
        'assigned_roles' => 'array', 
    ];

    // =================================================================
    // RELASI
    // =================================================================

    /**
     * Kategori memiliki banyak field inputan dinamis.
     */
    public function fields()
    {
        return $this->hasMany(CategoryField::class);
    }

    /**
     * Kategori digunakan oleh banyak tiket.
     */
    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }
}