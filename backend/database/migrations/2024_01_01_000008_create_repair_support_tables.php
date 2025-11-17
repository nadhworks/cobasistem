<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * 
     * Tabel untuk support perbaikan barang:
     * 1. vendors - Data vendor/penyedia jasa
     * 2. sparepart_requests - Permintaan sparepart dari teknisi
     * 3. vendor_requests - Permintaan vendor dari teknisi
     */
    public function up(): void
    {
        // 1. Tabel Vendor/Penyedia Jasa
        Schema::create('vendors', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nama_vendor');
            $table->string('tipe_layanan'); // e.g., "Repair Komputer", "Service AC", "Perbaikan Printer"
            $table->string('pic_name'); // Person in Charge
            $table->string('pic_phone');
            $table->string('pic_email');
            $table->text('alamat')->nullable();
            $table->string('kota')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Tabel Permintaan Sparepart
        Schema::create('sparepart_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ticket_id')->constrained('tickets')->onDelete('cascade');
            $table->foreignId('requested_by')->constrained('users'); // Teknisi
            $table->foreignId('approved_by')->nullable()->constrained('users'); // Admin Penyedia
            $table->foreignId('received_by')->nullable()->constrained('users'); // Teknisi yg terima
            
            $table->string('request_number')->unique(); // SP-2025-001
            $table->json('items'); // [{name, qty, unit, estimated_price, actual_price}]
            $table->enum('status', ['pending', 'approved', 'received', 'cancelled'])->default('pending');
            
            $table->dateTime('request_date')->useCurrent();
            $table->dateTime('approval_date')->nullable();
            $table->dateTime('received_date')->nullable();
            $table->text('notes')->nullable();
            
            $table->timestamps();
            $table->index('status');
            $table->index('ticket_id');
        });

        // 3. Tabel Permintaan Vendor
        Schema::create('vendor_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ticket_id')->constrained('tickets')->onDelete('cascade');
            $table->foreignUuid('vendor_id')->constrained('vendors')->onDelete('restrict');
            $table->foreignId('requested_by')->constrained('users'); // Teknisi
            $table->foreignId('scheduled_by')->nullable()->constrained('users'); // Admin Penyedia
            $table->foreignId('verified_by')->nullable()->constrained('users'); // Admin Penyedia verifikasi
            
            $table->string('request_number')->unique(); // VR-2025-001
            $table->text('problem_description');
            $table->text('scope_of_work')->nullable(); // Ruang lingkup pekerjaan
            $table->integer('estimated_days')->nullable();
            $table->decimal('estimated_cost', 15, 2)->nullable();
            
            // Schedule
            $table->dateTime('request_date')->useCurrent();
            $table->date('scheduled_date')->nullable();
            $table->time('scheduled_time_start')->nullable();
            $table->time('scheduled_time_end')->nullable();
            
            // Actual Progress
            $table->dateTime('actual_start_date')->nullable();
            $table->dateTime('actual_end_date')->nullable();
            $table->text('actual_result')->nullable(); // Hasil perbaikan dari vendor
            
            // Verification
            $table->dateTime('verification_date')->nullable();
            $table->decimal('actual_cost', 15, 2)->nullable();
            $table->integer('rating')->nullable(); // 1-5 rating untuk vendor
            $table->text('verification_notes')->nullable();
            
            $table->enum('status', ['pending', 'scheduled', 'in_progress', 'completed', 'cancelled'])->default('pending');
            $table->text('cancellation_reason')->nullable();
            
            $table->timestamps();
            $table->index('status');
            $table->index('vendor_id');
            $table->index('ticket_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vendor_requests');
        Schema::dropIfExists('sparepart_requests');
        Schema::dropIfExists('vendors');
    }
};
