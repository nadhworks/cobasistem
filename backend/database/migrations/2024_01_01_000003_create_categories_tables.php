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
        // 1. Tabel Kategori Utama
        Schema::create('categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->enum('type', ['perbaikan', 'zoom_meeting']); // Sesuai TicketType
            $table->json('assigned_roles'); // UserRole[] yang menangani kategori ini
            $table->timestamps();
        });

        // 2. Tabel Field Dinamis untuk setiap Kategori
        Schema::create('category_fields', function (Blueprint $table) {
            $table->uuid('id')->primary();
            
            // Relasi ke categories
            $table->foreignUuid('category_id')
                  ->constrained('categories')
                  ->onDelete('cascade');
            
            $table->string('label');
            $table->string('field_type'); // e.g., 'text', 'textarea', 'number', 'select'
            $table->boolean('required')->default(false);
            $table->json('options')->nullable(); // Array string untuk tipe 'select'
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Hapus tabel anak (fields) dulu untuk menghindari error Foreign Key
        Schema::dropIfExists('category_fields');
        Schema::dropIfExists('categories');
    }
};