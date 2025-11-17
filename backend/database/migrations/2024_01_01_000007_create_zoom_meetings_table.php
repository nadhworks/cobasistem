<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Tabel ini menyimpan data meeting zoom yang sudah dibuat di portal Zoom.
     * Berfungsi untuk:
     * 1. Tracking ketersediaan zoom (kalender)
     * 2. History meeting untuk audit
     * 3. Reference data untuk user yang ingin join meeting
     */
    public function up(): void
    {
        Schema::create('zoom_meetings', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // --- Relasi ---
            $table->foreignUuid('ticket_id')->constrained('tickets')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users'); // Pegawai peminjam
            $table->foreignId('created_by')->nullable()->constrained('users'); // Admin Layanan yang membuat

            // --- Informasi Meeting ---
            $table->string('meeting_title'); // Judul rapat
            $table->text('meeting_topic'); // Topik kegiatan
            $table->date('meeting_date'); // Tanggal rapat
            $table->time('start_time'); // Jam mulai
            $table->time('end_time'); // Jam selesai

            // --- Data Zoom Credentials ---
            $table->string('meeting_id')->unique(); // Zoom Meeting ID
            $table->string('meeting_link'); // URL meeting zoom
            $table->string('passcode'); // Passcode meeting
            $table->string('host_key'); // Host key untuk claim host
            $table->integer('max_participants')->nullable(); // Kapasitas maksimal

            // --- Co-Hosts (Teknisi/Moderator) ---
            $table->json('co_hosts')->nullable(); // Array: {name, email, host_id}

            // --- Status Meeting ---
            $table->enum('status', ['scheduled', 'in_progress', 'completed', 'cancelled'])->default('scheduled');
            $table->text('cancellation_reason')->nullable();

            // --- Snapshot Data Pegawai (Denormalisasi) ---
            $table->string('requester_name')->nullable();
            $table->string('requester_email')->nullable();
            $table->string('requester_unit')->nullable();

            $table->timestamps();

            // --- Index untuk query yang sering dipakai ---
            $table->index('meeting_date'); // Untuk kalender
            $table->index(['meeting_date', 'start_time', 'end_time']); // Untuk cek ketersediaan
            $table->index('user_id'); // Untuk melihat meeting milik user
            $table->index('status'); // Filter berdasarkan status
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('zoom_meetings');
    }
};
