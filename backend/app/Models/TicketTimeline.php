<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class TicketTimeline extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    // Timeline biasanya hanya log insert, tidak butuh 'updated_at'
    public $timestamps = false; 

    protected $casts = [
        'created_at' => 'datetime',
    ];

    // =================================================================
    // LOGIC
    // =================================================================

    /**
     * Otomatis isi created_at saat dibuat.
     */
    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->created_at)) {
                $model->created_at = now();
            }
        });
    }

    // =================================================================
    // RELASI
    // =================================================================

    public function ticket()
    {
        return $this->belongsTo(Ticket::class);
    }
}