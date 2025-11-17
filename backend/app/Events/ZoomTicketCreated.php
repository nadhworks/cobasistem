<?php

namespace App\Events;

use App\Models\Ticket;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event: Tiket Zoom Dibuat
 * 
 * Dipanggil ketika user buat tiket zoom baru.
 * Listener bisa mengirim notifikasi ke admin layanan.
 */
class ZoomTicketCreated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Ticket $ticket)
    {
    }
}
