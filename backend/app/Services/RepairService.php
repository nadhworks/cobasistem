<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use App\Models\Asset;
use App\Models\KartuKendali;
use App\Models\KartuKendaliEntry;
use App\Models\SparePartRequest;
use App\Models\VendorRequest;

/**
 * RepairService
 * 
 * Business logic untuk alur perbaikan barang:
 * 1. Create tiket perbaikan
 * 2. Assign ke teknisi (auto assign ke teknisi dengan tiket paling sedikit)
 * 3. Diagnosa masalah
 * 4. Request sparepart / vendor
 * 5. Update perbaikan
 * 6. Close tiket & buat kartu kendali entry
 */
class RepairService
{
    /**
     * Generate nomor tiket perbaikan.
     * Format: PR-2025-001
     */
    public function generateTicketNumber(): string
    {
        $year = now()->year;
        $lastTicket = Ticket::where('type', 'perbaikan')
            ->where('ticket_number', 'like', 'PR-' . $year . '-%')
            ->latest('created_at')
            ->first();

        $nextNumber = ($lastTicket)
            ? intval(substr($lastTicket->ticket_number, -3)) + 1
            : 1;

        return 'PR-' . $year . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Buat tiket perbaikan dari pegawai.
     */
    public function createRepairTicket(
        User $user,
        string $title,
        string $description,
        Asset $asset,
        string $problemCategory,
        string $severity = 'normal',
        string $location = '',
        array $additionalData = []
    ): Ticket {
        $ticket = Ticket::create([
            'ticket_number' => $this->generateTicketNumber(),
            'title' => $title,
            'description' => $description,
            'type' => 'perbaikan',
            'status' => 'submitted',
            'user_id' => $user->id,
            'asset_id' => $asset->id,
            'problem_category' => $problemCategory,
            'severity' => $severity,
            'location' => $location,
            'user_name_snapshot' => $user->name,
            'user_email_snapshot' => $user->email,
            'unit_kerja_snapshot' => $user->unit_kerja,
        ]);

        // Create kartu kendali jika belum ada
        if (!$asset->kartuKendali) {
            KartuKendali::create([
                'asset_id' => $asset->id,
                'asset_code_snapshot' => $asset->kode_barang,
                'asset_name_snapshot' => $asset->nama_barang,
                'asset_type_snapshot' => $asset->tipe_barang ?? null,
                'merk_snapshot' => $asset->merk,
            ]);
        }

        return $ticket;
    }

    /**
     * Auto assign tiket ke teknisi dengan workload paling ringan.
     */
    public function assignToTechnician(Ticket $ticket): Ticket
    {
        // Cari teknisi dengan tiket perbaikan active paling sedikit
        $technician = User::whereJsonContains('roles', 'teknisi')
            ->withCount(['assignedTickets' => function ($query) {
                $query->where('type', 'perbaikan')
                      ->whereIn('status', ['submitted', 'assigned', 'in_progress']);
            }])
            ->orderBy('assigned_tickets_count')
            ->first();

        if (!$technician) {
            throw new \RuntimeException('Tidak ada teknisi yang tersedia');
        }

        $ticket->update([
            'status' => 'assigned',
            'assigned_to' => $technician->id,
        ]);

        return $ticket;
    }

    /**
     * Teknisi update diagnosa masalah.
     */
    public function updateDiagnosis(
        Ticket $ticket,
        string $diagnosisDescription,
        string $problemCategory,
        string $repairMethod
    ): Ticket {
        if ($ticket->type !== 'perbaikan') {
            throw new \InvalidArgumentException('Ticket must be repair type');
        }

        $ticket->update([
            'diagnosis_description' => $diagnosisDescription,
            'problem_category' => $problemCategory, // Teknisi bisa update kategori
            'repair_method' => $repairMethod, // direct, sparepart, vendor, unrepairable
            'status' => 'in_progress',
        ]);

        return $ticket;
    }

    /**
     * Teknisi langsung selesaikan perbaikan (perbaikan direct).
     */
    public function completeDirectRepair(
        Ticket $ticket,
        string $resultDescription
    ): Ticket {
        if ($ticket->repair_method !== 'direct') {
            throw new \InvalidArgumentException('Repair method must be direct');
        }

        $ticket->update(['status' => 'resolved']);

        // Buat kartu kendali entry
        $this->createKartuKendaliEntry($ticket, 'repair_direct', $resultDescription);

        return $ticket;
    }

    /**
     * Teknisi request sparepart.
     */
    public function requestSparepart(
        Ticket $ticket,
        array $items, // [{name, qty, unit, estimated_price}]
        string $notes = ''
    ): SparePartRequest {
        if ($ticket->type !== 'perbaikan') {
            throw new \InvalidArgumentException('Ticket must be repair type');
        }

        $request = SparePartRequest::create([
            'request_number' => $this->generateSparePartRequestNumber(),
            'ticket_id' => $ticket->id,
            'requested_by' => auth()->id(),
            'items' => $items,
            'status' => 'pending',
            'request_date' => now(),
            'notes' => $notes,
        ]);

        // Update tiket ke status waiting_sparepart
        $ticket->update(['status' => 'in_progress']);

        return $request;
    }

    /**
     * Admin penyedia approve sparepart request.
     */
    public function approveSparePartRequest(SparePartRequest $request, User $admin): SparePartRequest
    {
        $request->update([
            'status' => 'approved',
            'approved_by' => $admin->id,
            'approval_date' => now(),
        ]);

        return $request;
    }

    /**
     * Teknisi receive sparepart.
     */
    public function receiveSparepart(SparePartRequest $request, User $technician, array $actualItems = []): SparePartRequest
    {
        // Update actual prices jika ada
        if ($actualItems) {
            $items = $request->items;
            foreach ($actualItems as $idx => $actualPrice) {
                $items[$idx]['actual_price'] = $actualPrice;
            }
            $request->items = $items;
        }

        $request->update([
            'status' => 'received',
            'received_by' => $technician->id,
            'received_date' => now(),
        ]);

        // Update tiket ke in_progress
        $request->ticket->update(['status' => 'in_progress']);

        return $request;
    }

    /**
     * Teknisi request vendor.
     */
    public function requestVendor(
        Ticket $ticket,
        string $vendorId,
        string $problemDescription,
        ?string $scopeOfWork = null,
        ?int $estimatedDays = null,
        ?float $estimatedCost = null
    ): VendorRequest {
        if ($ticket->type !== 'perbaikan') {
            throw new \InvalidArgumentException('Ticket must be repair type');
        }

        $request = VendorRequest::create([
            'request_number' => $this->generateVendorRequestNumber(),
            'ticket_id' => $ticket->id,
            'vendor_id' => $vendorId,
            'requested_by' => auth()->id(),
            'problem_description' => $problemDescription,
            'scope_of_work' => $scopeOfWork,
            'estimated_days' => $estimatedDays,
            'estimated_cost' => $estimatedCost,
            'status' => 'pending',
            'request_date' => now(),
        ]);

        // Update tiket ke status waiting_vendor
        $ticket->update(['status' => 'in_progress']);

        return $request;
    }

    /**
     * Admin penyedia schedule vendor.
     */
    public function scheduleVendor(
        VendorRequest $request,
        User $admin,
        string $scheduledDate,
        string $timeStart,
        string $timeEnd
    ): VendorRequest {
        $request->update([
            'status' => 'scheduled',
            'scheduled_by' => $admin->id,
            'scheduled_date' => $scheduledDate,
            'scheduled_time_start' => $timeStart,
            'scheduled_time_end' => $timeEnd,
        ]);

        return $request;
    }

    /**
     * Admin penyedia verify hasil perbaikan vendor.
     */
    public function verifyVendorWork(
        VendorRequest $request,
        User $admin,
        string $result,
        ?float $actualCost = null,
        ?int $rating = null,
        string $notes = ''
    ): VendorRequest {
        $request->update([
            'status' => 'completed',
            'verified_by' => $admin->id,
            'verification_date' => now(),
            'actual_result' => $result,
            'actual_cost' => $actualCost,
            'rating' => $rating,
            'verification_notes' => $notes,
        ]);

        // Update tiket berdasarkan hasil verifikasi
        $ticket = $request->ticket;
        if ($result === 'repaired') {
            $ticket->update(['status' => 'resolved']);
            $this->createKartuKendaliEntry($ticket, 'repair_vendor', $result);
        } else {
            // Jika tidak bisa diperbaiki, update status
            $ticket->update(['status' => 'resolved']);
        }

        return $request;
    }

    /**
     * Teknisi isi alasan tidak bisa diperbaiki.
     */
    public function markAsUnrepairable(
        Ticket $ticket,
        string $reason
    ): Ticket {
        $ticket->update([
            'repair_method' => 'unrepairable',
            'unrepairable_reason' => $reason,
            'status' => 'resolved',
        ]);

        // Update kondisi aset ke Rusak Berat
        $ticket->asset->update(['kondisi' => 'Rusak Berat']);

        // Buat kartu kendali entry dengan kondisi rusak berat
        $this->createKartuKendaliEntry($ticket, 'repair_direct', $reason, 'Rusak Berat');

        return $ticket;
    }

    /**
     * Buat kartu kendali entry saat tiket selesai.
     */
    public function createKartuKendaliEntry(
        Ticket $ticket,
        string $tipePerbaikan,
        string $hasil,
        string $kondisiAkhir = 'Baik',
        array $spareparts = [],
        float $biayaSparepart = 0,
        float $biayaVendor = 0
    ): KartuKendaliEntry {
        $kartuKendali = $ticket->asset->kartuKendali;

        $entry = KartuKendaliEntry::create([
            'kartu_kendali_id' => $kartuKendali->id,
            'ticket_id' => $ticket->id,
            'created_by' => $ticket->assigned_to,
            'tanggal_perbaikan' => now()->toDateString(),
            'tanggal_selesai' => now()->toDateString(),
            'tipe_perbaikan' => $tipePerbaikan,
            'deskripsi_kerusakan' => $ticket->problem_description,
            'deskripsi_perbaikan' => $ticket->diagnosis_description,
            'hasil_akhir' => $hasil,
            'kondisi_awal' => $ticket->asset->kondisi,
            'kondisi_akhir' => $kondisiAkhir,
            'items_snapshot' => $spareparts,
            'biaya_sparepart' => $biayaSparepart,
            'biaya_vendor' => $biayaVendor,
            'total_biaya' => $biayaSparepart + $biayaVendor,
        ]);

        // Update kondisi aset
        $ticket->asset->update(['kondisi' => $kondisiAkhir]);

        return $entry;
    }

    /**
     * User confirm penutupan tiket.
     */
    public function closeTicket(Ticket $ticket, User $user): Ticket
    {
        if ($ticket->user_id !== $user->id) {
            throw new \InvalidArgumentException('Hanya user yang membuat tiket yang bisa close');
        }

        if ($ticket->status !== 'resolved') {
            throw new \InvalidArgumentException('Tiket harus dalam status resolved');
        }

        $ticket->update(['status' => 'closed']);

        return $ticket;
    }

    // --- HELPER METHODS ---

    private function generateSparePartRequestNumber(): string
    {
        $year = now()->year;
        $lastRequest = SparePartRequest::where('request_number', 'like', 'SP-' . $year . '-%')
            ->latest('created_at')
            ->first();

        $nextNumber = ($lastRequest)
            ? intval(substr($lastRequest->request_number, -3)) + 1
            : 1;

        return 'SP-' . $year . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }

    private function generateVendorRequestNumber(): string
    {
        $year = now()->year;
        $lastRequest = VendorRequest::where('request_number', 'like', 'VR-' . $year . '-%')
            ->latest('created_at')
            ->first();

        $nextNumber = ($lastRequest)
            ? intval(substr($lastRequest->request_number, -3)) + 1
            : 1;

        return 'VR-' . $year . '-' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    }
}
