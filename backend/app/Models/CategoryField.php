<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class CategoryField extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    protected $casts = [
        'required' => 'boolean',
        // Menyimpan opsi dropdown sebagai Array
        'options' => 'array', 
    ];

    // =================================================================
    // RELASI
    // =================================================================

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}