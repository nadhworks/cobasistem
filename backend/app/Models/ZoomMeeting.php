<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Model ZoomMeeting
 * 
 * Menyimpan data meeting zoom yang sudah dibuat di akun Zoom Pro BPS Admin.
 * Berfungsi untuk tracking ketersediaan zoom dan history meeting.
 * Setiap tiket zoom_meeting yang di-approve akan membuat record di sini.
 */
class ZoomMeeting extends Model
{
    use HasUuids;

    protected $table = 'zoom_meetings';

    protected $guarded = ['id'];

    protected $casts = [
        'meeting_date' => 'date:Y-m-d',
        'start_time' => 'datetime:H:i',
        'end_time' => 'datetime:H:i',
        'co_hosts' => 'array', // Array of {name, email, host_id}
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // =================================================================
    // RELASI
    // =================================================================

    /**
     * Meeting zoom berasal dari satu tiket zoom_meeting.
     */
    public function ticket()
    {
        return $this->belongsTo(Ticket::class);
    }

    /**
     * Meeting dibuat oleh Admin Layanan (Teknisi Zoom).
     */
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Peminta (Pegawai) yang meminjam zoom.
     */
    public function requestedBy()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // =================================================================
    // HELPER METHODS
    // =================================================================

    /**
     * Hitung durasi meeting dalam menit.
     */
    public function getDurationInMinutesAttribute()
    {
        $start = \Carbon\Carbon::parse($this->start_time);
        $end = \Carbon\Carbon::parse($this->end_time);
        return $end->diffInMinutes($start);
    }

    /**
     * Format tampilan meeting untuk kalender.
     */
    public function getCalendarDisplayAttribute()
    {
        return [
            'id' => $this->id,
            'title' => $this->meeting_title,
            'topic' => $this->meeting_topic,
            'date' => $this->meeting_date,
            'start_time' => $this->start_time->format('H:i'),
            'end_time' => $this->end_time->format('H:i'),
            'requester' => $this->requestedBy?->name,
            'meeting_id' => $this->meeting_id,
        ];
    }
}
