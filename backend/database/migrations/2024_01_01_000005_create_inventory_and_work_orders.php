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
        // 1. Tabel Stok Barang / Sparepart Gudang
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('category')->nullable();
            $table->integer('stock')->default(0);
            $table->string('location')->nullable();
            $table->string('condition')->default('baru'); // baru, bekas_baik
            $table->integer('minimum_stock')->default(0);
            $table->decimal('unit_price', 15, 2)->nullable();
            $table->timestamps();
        });

        // 2. Tabel Work Order (SPK untuk Vendor / Permintaan Sparepart)
        Schema::create('work_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            
            // Relasi ke Tiket
            $table->foreignUuid('ticket_id')
                  ->constrained('tickets')
                  ->onDelete('cascade');
            
            $table->enum('type', ['sparepart', 'vendor']);
            $table->string('status')->default('requested'); // requested, in_procurement, completed, etc
            
            $table->foreignId('created_by')->constrained('users'); // Teknisi yang membuat WO
            
            // JSON Column untuk menyimpan daftar barang yang diminta
            // Format array dari object: { name, quantity, unit, remarks, estimatedPrice }
            $table->json('items')->nullable(); 
            
            // Info Vendor (Jika type = vendor)
            // Format object: { name, contact, description, completionNotes }
            $table->json('vendor_info')->nullable(); 
            
            // Info Penyelesaian
            $table->timestamp('completed_at')->nullable();
            $table->text('failure_reason')->nullable();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('work_orders');
        Schema::dropIfExists('inventory_items');
    }
};