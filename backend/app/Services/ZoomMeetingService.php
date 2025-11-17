<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\ZoomMeeting;
use App\Models\User;
use Carbon\Carbon;

/**
 * ZoomMeetingService
 * 
 * Business logic untuk peminjaman zoom:
 * - Cek ketersediaan zoom
 * - Generate tiket zoom
 * - Create meeting di zoom API
 * - Update status meeting
 */
class ZoomMeetingService
{
    /**
     * Cek apakah jam tertentu di tanggal tertentu tersedia.
     * 
     * @param string $date (format: Y-m-d)
     * @param string $startTime (format: H:i)
     * @param string $endTime (format: H:i)
     * @return bool
     */
    public function isAvailable(string $date, string $startTime, string $endTime): bool
    {
        $conflict = ZoomMeeting::where('meeting_date', $date)
            ->where('status', '!=', 'cancelled')
            ->where(function ($query) use ($startTime, $endTime) {
                // Logic: (Start A < End B) AND (End A > Start B)
                $query->where('start_time', '<', $endTime)
                      ->where('end_time', '>', $startTime);
            })
            ->first();

        return is_null($conflict);
    }

    /**
     * Dapatkan meeting yang bentrok (jika ada).
     */
    public function getConflictingMeeting(string $date, string $startTime, string $endTime): ?ZoomMeeting
    {
        return ZoomMeeting::where('meeting_date', $date)
            ->where('status', '!=', 'cancelled')
            ->where(function ($query) use ($startTime, $endTime) {
                $query->where('start_time', '<', $endTime)
                      ->where('end_time', '>', $startTime);
            })
            ->first();
    }

    /**
     * Generate meeting dari tiket zoom yang di-approve.
     * 
     * @param Ticket $ticket
     * @param User $adminLayanan
     * @param array $meetingData (from Zoom API)
     * @return ZoomMeeting
     */
    public function createMeetingFromTicket(
        Ticket $ticket,
        User $adminLayanan,
        array $meetingData,
        array $coHosts = [],
        ?int $maxParticipants = null
    ): ZoomMeeting {
        // Validasi tiket
        if ($ticket->type !== 'zoom_meeting') {
            throw new \InvalidArgumentException('Ticket must be type zoom_meeting');
        }

        if ($ticket->status !== 'approved') {
            throw new \InvalidArgumentException('Ticket must be in approved status');
        }

        if (!$adminLayanan->isZoomAdministrator()) {
            throw new \InvalidArgumentException('User must be admin_layanan and configured for zoom');
        }

        // Cek ketersediaan
        $conflict = $this->getConflictingMeeting(
            $ticket->zoom_date->format('Y-m-d'),
            $ticket->zoom_start_time->format('H:i'),
            $ticket->zoom_end_time->format('H:i')
        );

        if ($conflict) {
            throw new \RuntimeException('Jadwal bentrok dengan meeting yang sudah ada');
        }

        // Buat meeting zoom
        $meeting = ZoomMeeting::create([
            'ticket_id' => $ticket->id,
            'user_id' => $ticket->user_id,
            'created_by' => $adminLayanan->id,
            'meeting_title' => $ticket->title,
            'meeting_topic' => $ticket->description,
            'meeting_date' => $ticket->zoom_date,
            'start_time' => $ticket->zoom_start_time,
            'end_time' => $ticket->zoom_end_time,
            'meeting_id' => $meetingData['meeting_id'],
            'meeting_link' => $meetingData['meeting_link'],
            'passcode' => $meetingData['passcode'],
            'host_key' => $meetingData['host_key'],
            'max_participants' => $maxParticipants,
            'co_hosts' => $coHosts,
            'requester_name' => $ticket->user_name_snapshot,
            'requester_email' => $ticket->user_email_snapshot,
            'requester_unit' => $ticket->unit_kerja_snapshot,
            'status' => 'scheduled',
        ]);

        // Update tiket dengan data meeting
        $ticket->update([
            'status' => 'resolved',
            'meeting_link' => $meetingData['meeting_link'],
            'meeting_id' => $meetingData['meeting_id'],
            'passcode' => $meetingData['passcode'],
            'host_key' => $meetingData['host_key'],
        ]);

        return $meeting;
    }

    /**
     * Hitung durasi meeting dalam menit.
     */
    public function calculateDuration(string $startTime, string $endTime): int
    {
        $start = Carbon::createFromFormat('H:i', $startTime);
        $end = Carbon::createFromFormat('H:i', $endTime);
        return $end->diffInMinutes($start);
    }

    /**
     * Generate ticket number untuk zoom meeting.
     * Format: Z-2025-001, Z-2025-002, dst
     */
    public function generateTicketNumber(): string
    {
        $year = now()->year;
        $lastTicket = Ticket::where('type', 'zoom_meeting')
            ->where('ticket_number', 'like', 'Z-' . $year . '-%')
            ->latest('created_at')
            ->first();

        $nextNumber = ($lastTicket) 
            ? intval(substr($lastTicket->ticket_number, -3)) + 1 
            : 1;

        return 'Z-' . $year . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Get kalender zoom untuk bulan/tahun tertentu.
     */
    public function getCalendar(int $month, int $year): array
    {
        return ZoomMeeting::whereYear('meeting_date', $year)
            ->whereMonth('meeting_date', $month)
            ->where('status', '!=', 'cancelled')
            ->orderBy('meeting_date')
            ->orderBy('start_time')
            ->get()
            ->map(function ($meeting) {
                return $meeting->getCalendarDisplayAttribute();
            })
            ->toArray();
    }

    /**
     * Get meetings untuk user tertentu.
     */
    public function getUserMeetings(User $user, ?string $status = null): array
    {
        $query = ZoomMeeting::where('user_id', $user->id);

        if ($status) {
            $query->where('status', $status);
        }

        return $query->orderBy('meeting_date', 'desc')
            ->orderBy('start_time', 'desc')
            ->get()
            ->toArray();
    }

    /**
     * Cancel meeting dan update status.
     */
    public function cancelMeeting(ZoomMeeting $meeting, string $reason): ZoomMeeting
    {
        $meeting->update([
            'status' => 'cancelled',
            'cancellation_reason' => $reason,
        ]);

        // Update tiket ke rejected
        if ($meeting->ticket) {
            $meeting->ticket->update([
                'status' => 'rejected',
                'rejection_reason' => 'Meeting dibatalkan: ' . $reason,
            ]);
        }

        return $meeting;
    }
}
