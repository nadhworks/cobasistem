<?php

namespace App\Events;

use App\Models\ZoomMeeting;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event: Meeting Zoom Dibuat
 * 
 * Dipanggil ketika teknisi zoom berhasil buat meeting.
 * Listener bisa mengirim notifikasi ke pegawai dengan detail meeting.
 */
class ZoomMeetingCreated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public ZoomMeeting $meeting)
    {
    }
}
