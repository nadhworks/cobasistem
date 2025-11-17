<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class WorkOrder extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    protected $casts = [
        // Menyimpan detail barang yang diminta (name, qty, unit)
        'items' => 'array', 
        
        // Menyimpan info vendor (nama, kontak, dll)
        'vendor_info' => 'array',
        
        'completed_at' => 'datetime',
    ];

    // =================================================================
    // RELASI
    // =================================================================

    /**
     * Work Order milik satu Tiket.
     */
    public function ticket()
    {
        return $this->belongsTo(Ticket::class);
    }

    /**
     * Work Order dibuat oleh Teknisi (User).
     */
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Work Order bisa memiliki lampiran (Bukti pembelian, surat jalan, dll).
     */
    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }
}