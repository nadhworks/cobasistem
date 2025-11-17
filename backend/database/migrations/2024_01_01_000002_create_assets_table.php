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
        Schema::create('assets', function (Blueprint $table) {
            $table->uuid('id')->primary(); // Menggunakan UUID sesuai 'string' di TS
            $table->string('kode_barang')->index(); // "3100101007"
            $table->string('nama_barang');
            $table->string('nup')->nullable();
            $table->string('merk')->nullable();
            
            // Enum: 'Baik' | 'Rusak Ringan' | 'Rusak Berat' 
            $table->string('kondisi')->default('Baik');
            
            $table->date('tgl_perolehan')->nullable();
            $table->date('tgl_awal_pakai')->nullable();
            
            // Nilai keuangan (Decimal presisi tinggi untuk mata uang)
            $table->decimal('nilai_perolehan', 15, 2)->default(0);
            $table->decimal('nilai_mutasi', 15, 2)->default(0);
            $table->decimal('nilai_perolehan_awal', 15, 2)->default(0);
            $table->decimal('nilai_penyusutan', 15, 2)->default(0);
            $table->decimal('nilai_buku', 15, 2)->default(0);
            
            $table->string('serial_aset')->nullable();
            $table->string('ruangan')->nullable(); // Bisa jadi FK jika ada tabel ruangan
            $table->string('pengguna')->nullable(); // Referensi nama pengguna
            
            $table->integer('jumlah_foto')->default(0);
            $table->string('status_penggunaan')->nullable();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};