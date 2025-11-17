<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Ticket extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    /**
     * Field yang bisa diisi manual.
     * Pastikan kolom 'host_key' sudah ditambahkan ke database jika belum ada.
     */
    protected $fillable = [
        'ticket_number',
        'title',            // Judul Tiket
        'description',      // Deskripsi Masalah
        'type',             // 'zoom_meeting' | 'perbaikan'
        'status',
        'user_id',
        'assigned_to',      // Admin Layanan / Teknisi ID
        'category_id',
        
        // --- FIELD ZOOM ---
        'zoom_date',
        'zoom_start_time',
        'zoom_end_time',
        'zoom_duration',
        'participants_count',
        'co_hosts',
        'meeting_link',
        'meeting_id',
        'passcode',
        'host_key',
        
        // --- FIELD PERBAIKAN BARANG ---
        'asset_id',                 // FK: assets.id
        'problem_category',         // hardware | software | lainnya
        'problem_description',      // Deskripsi masalah dari pegawai
        'diagnosis_description',    // Deskripsi diagnosa dari teknisi
        'severity',                 // low | normal | high | critical
        'location',                 // Lokasi barang rusak
        'repair_method',            // Metode perbaikan: direct | sparepart | vendor | unrepairable
        'unrepairable_reason',      // Alasan tidak bisa diperbaiki
        
        // --- SNAPSHOT ---
        'rejection_reason',
        'user_name_snapshot',
        'user_email_snapshot',
        'unit_kerja_snapshot',
    ];

    protected $casts = [
        'dynamic_data' => 'array',
        'co_hosts' => 'array',
        'zoom_date' => 'date:Y-m-d',
        'zoom_start_time' => 'datetime:H:i', 
        'zoom_end_time' => 'datetime:H:i',
    ];

    // =================================================================
    // RELASI
    // =================================================================

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function assignedTo()
    {
        // Di skenario Zoom, ini adalah Admin Layanan
        // Di skenario Perbaikan, ini adalah Teknisi
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function timeline()
    {
        return $this->hasMany(TicketTimeline::class)->latest();
    }

    /**
     * Tiket zoom bisa memiliki satu meeting zoom yang dibuat.
     */
    public function zoomMeeting()
    {
        return $this->hasOne(ZoomMeeting::class);
    }

    /**
     * Tiket perbaikan terkait satu aset barang.
     */
    public function asset()
    {
        return $this->belongsTo(Asset::class)->nullable();
    }

    /**
     * Tiket perbaikan bisa memiliki request sparepart.
     */
    public function sparePartRequests()
    {
        return $this->hasMany(SparePartRequest::class);
    }

    /**
     * Tiket perbaikan bisa memiliki request vendor.
     */
    public function vendorRequests()
    {
        return $this->hasMany(VendorRequest::class);
    }

    /**
     * Tiket perbaikan yang selesai akan dicatat dalam kartu kendali.
     */
    public function kartuKendaliEntry()
    {
        return $this->hasOne(KartuKendaliEntry::class);
    }

    // =================================================================
    // SCOPES (Filter & Logic)
    // =================================================================

    // --- ZOOM SCOPES ---

    /**
     * Scope untuk mengambil tiket Zoom yang aktif (tidak ditolak/batal).
     * Berguna untuk tampilan Kalender.
     */
    public function scopeActiveZoom(Builder $query)
    {
        return $query->where('type', 'zoom_meeting')
                     ->whereNotIn('status', ['rejected', 'cancelled']);
    }

    /**
     * Scope untuk tiket zoom yang sudah di-approve.
     */
    public function scopeApprovedZoom(Builder $query)
    {
        return $query->where('type', 'zoom_meeting')
                     ->where('status', 'approved');
    }

    /**
     * Scope untuk tiket zoom yang sudah resolved.
     */
    public function scopeResolvedZoom(Builder $query)
    {
        return $query->where('type', 'zoom_meeting')
                     ->where('status', 'resolved');
    }

    /**
     * Cek apakah ada jadwal yang bentrok.
     */
    public function scopeCheckAvailability(Builder $query, $date, $startTime, $endTime)
    {
        return $query->activeZoom()
                     ->where('zoom_date', $date)
                     ->where(function ($q) use ($startTime, $endTime) {
                         $q->where('zoom_start_time', '<', $endTime)
                           ->where('zoom_end_time', '>', $startTime);
                     });
    }

    /**
     * Filter tiket zoom untuk user tertentu.
     */
    public function scopeZoomByUser(Builder $query, $userId)
    {
        return $query->where('type', 'zoom_meeting')
                     ->where('user_id', $userId);
    }

    /**
     * Filter tiket zoom yang perlu di-handle admin.
     */
    public function scopeZoomPending(Builder $query)
    {
        return $query->where('type', 'zoom_meeting')
                     ->whereIn('status', ['submitted', 'assigned']);
    }

    // --- PERBAIKAN BARANG SCOPES ---

    /**
     * Filter tiket perbaikan barang.
     */
    public function scopeRepairTickets(Builder $query)
    {
        return $query->where('type', 'perbaikan');
    }

    /**
     * Tiket perbaikan yang masih pending (belum selesai).
     */
    public function scopePendingRepair(Builder $query)
    {
        return $query->where('type', 'perbaikan')
                     ->whereIn('status', ['submitted', 'assigned', 'in_progress']);
    }

    /**
     * Tiket perbaikan yang sudah resolved.
     */
    public function scopeCompletedRepair(Builder $query)
    {
        return $query->where('type', 'perbaikan')
                     ->whereIn('status', ['resolved', 'closed']);
    }

    /**
     * Tiket perbaikan milik teknisi tertentu.
     */
    public function scopeAssignedToTechnician(Builder $query, $technicianId)
    {
        return $query->where('type', 'perbaikan')
                     ->where('assigned_to', $technicianId);
    }

    /**
     * Tiket perbaikan untuk aset tertentu.
     */
    public function scopeForAsset(Builder $query, $assetId)
    {
        return $query->where('asset_id', $assetId);
    }

    /**
     * Tiket perbaikan yang membutuhkan sparepart.
     */
    public function scopeNeedingSparepart(Builder $query)
    {
        return $query->where('type', 'perbaikan')
                     ->where('repair_method', 'sparepart')
                     ->where('status', 'assigned');
    }

    /**
     * Tiket perbaikan yang membutuhkan vendor.
     */
    public function scopeNeedingVendor(Builder $query)
    {
        return $query->where('type', 'perbaikan')
                     ->where('repair_method', 'vendor')
                     ->where('status', 'assigned');
    }
}