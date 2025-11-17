<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('ticket_number')->unique(); // Format: T-2024-001
            $table->string('title');
            $table->text('description');
            
            // Discriminator untuk membedakan jenis tiket
            $table->enum('type', ['perbaikan', 'zoom_meeting']);
            
            // Status gabungan dari PerbaikanStatus & ZoomStatus
            // submitted, assigned, in_progress, resolved, closed, 
            // pending_review, approved, rejected, etc.
            $table->string('status')->default('submitted');
            
            // --- Relasi Utama ---
            $table->foreignId('user_id')->constrained('users'); // Pelapor
            $table->foreignUuid('category_id')->nullable()->constrained('categories');
            $table->foreignId('assigned_to')->nullable()->constrained('users'); // Teknisi/Admin
            
            // --- Field Khusus Tiket PERBAIKAN ---
            $table->foreignUuid('asset_id')->nullable()->constrained('assets')->onDelete('set null'); // Jika aset terdaftar
            $table->string('problem_category')->nullable(); // hardware, software, lainnya
            $table->text('problem_description')->nullable(); // Deskripsi masalah dari pegawai
            $table->text('diagnosis_description')->nullable(); // Diagnosa dari teknisi
            $table->string('severity')->nullable(); // low, normal, high, critical
            $table->string('location')->nullable(); // Lokasi barang rusak
            $table->string('repair_method')->nullable(); // direct, sparepart, vendor, unrepairable
            $table->text('unrepairable_reason')->nullable();
            
            // --- Field Khusus Tiket ZOOM ---
            $table->date('zoom_date')->nullable();
            $table->time('zoom_start_time')->nullable();
            $table->time('zoom_end_time')->nullable();
            $table->integer('zoom_duration')->nullable(); // dalam menit
            $table->integer('participants_count')->nullable();
            $table->json('co_hosts')->nullable(); // Array objek {name, email}
            $table->string('meeting_link')->nullable();
            $table->string('meeting_id')->nullable();
            $table->string('passcode')->nullable();
            $table->string('host_key')->nullable(); // Host key untuk claim host
            $table->text('rejection_reason')->nullable();

            // --- Snapshot Data User (Denormalisasi) ---
            // Agar jika user pindah divisi, history tiket tetap sesuai saat dibuat
            $table->string('user_name_snapshot')->nullable();
            $table->string('user_email_snapshot')->nullable();
            $table->string('unit_kerja_snapshot')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};