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
        // 1. Tabel Attachments (File Upload)
        // Menggunakan Polymorphic Relation agar bisa dipakai di Ticket, WorkOrder, atau Timeline
        Schema::create('attachments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('attachable_id'); 
            $table->string('attachable_type'); // App\Models\Ticket, App\Models\WorkOrder, dll
            
            $table->string('name'); // Nama file asli
            $table->string('url');  // Path penyimpanan
            $table->string('mime_type');
            $table->timestamp('uploaded_at')->useCurrent();
        });

        // 2. Tabel Timeline (History Log Tiket)
        Schema::create('ticket_timelines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('ticket_id')
                  ->constrained('tickets')
                  ->onDelete('cascade');
            
            $table->string('action'); // e.g., 'status_changed', 'comment_added'
            $table->string('actor'); // Nama user atau ID user
            $table->text('details'); // Deskripsi aktivitas
            
            $table->timestamp('created_at')->useCurrent();
        });

        // 3. Tabel Kartu Kendali (Header) - History Maintenance Aset
        Schema::create('kartu_kendali', function (Blueprint $table) {
            $table->uuid('id')->primary();
            
            // Relasi ke Assets
            $table->foreignUuid('asset_id')->constrained('assets')->onDelete('cascade');
            
            // Snapshot info aset (untuk arsip jika aset dihapus/diubah)
            $table->string('asset_code_snapshot');
            $table->string('asset_name_snapshot');
            $table->string('asset_type_snapshot')->nullable();
            $table->string('merk_snapshot')->nullable();
            
            $table->timestamps();
            $table->index('asset_id');
        });

        // 4. Tabel Kartu Kendali Entries (Detail Perawatan)
        Schema::create('kartu_kendali_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('kartu_kendali_id')
                  ->constrained('kartu_kendali')
                  ->onDelete('cascade');
            
            // Link ke Tiket atau Work Order
            $table->foreignUuid('ticket_id')->nullable()->constrained('tickets')->onDelete('set null');
            $table->foreignUuid('work_order_id')->nullable()->constrained('work_orders')->onDelete('set null');
            
            // Teknisi & Verifikasi
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('verified_by')->nullable()->constrained('users');
            
            // Tanggal perbaikan
            $table->date('tanggal_perbaikan');
            $table->date('tanggal_selesai')->nullable();
            
            // Tipe perbaikan
            $table->enum('tipe_perbaikan', ['maintenance', 'repair_direct', 'repair_sparepart', 'repair_vendor', 'konsultasi'])->default('maintenance');
            
            // Deskripsi
            $table->text('deskripsi_kerusakan')->nullable();
            $table->text('deskripsi_perbaikan')->nullable();
            $table->text('hasil_akhir')->nullable();
            
            // Kondisi aset
            $table->string('kondisi_awal')->nullable(); // Baik, Rusak Ringan, Rusak Berat
            $table->string('kondisi_akhir')->nullable(); // Baik, Rusak Ringan, Rusak Berat
            
            // Sparepart yang digunakan (snapshot)
            $table->json('items_snapshot')->nullable(); // [{name, qty, price}]
            
            // Biaya
            $table->decimal('biaya_sparepart', 15, 2)->default(0);
            $table->decimal('biaya_vendor', 15, 2)->default(0);
            $table->decimal('total_biaya', 15, 2)->default(0);
            
            // Catatan
            $table->text('catatan')->nullable();
            
            $table->timestamps();
            $table->index('kartu_kendali_id');
            $table->index('ticket_id');
            $table->index('tanggal_perbaikan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kartu_kendali_entries');
        Schema::dropIfExists('kartu_kendali');
        Schema::dropIfExists('ticket_timelines');
        Schema::dropIfExists('attachments');
    }
};