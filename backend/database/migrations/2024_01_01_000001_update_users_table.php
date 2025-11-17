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
        Schema::table('users', function (Blueprint $table) {
            // Field tambahan sesuai Interface User di frontend
            $table->string('nip')->unique()->nullable()->after('name');
            $table->string('jabatan')->nullable()->after('nip');
            $table->string('unit_kerja')->nullable()->after('jabatan');
            $table->string('phone')->nullable()->after('unit_kerja');
            $table->string('avatar')->nullable()->after('phone');
            
            // Handling roles: UserRole[] (array)
            // Disimpan sebagai JSON untuk mendukung multi-role
            $table->json('roles')->nullable()->after('email'); 
            
            // Email akun Zoom Pro BPS (hanya untuk admin_layanan yang handle zoom)
            $table->string('zoom_account_email')->nullable()->after('roles');
            
            // Fitur keamanan login
            $table->boolean('is_active')->default(true);
            $table->integer('failed_login_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Hapus kolom jika rollback
            $table->dropColumn([
                'nip',
                'jabatan',
                'unit_kerja',
                'phone',
                'avatar',
                'roles',
                'zoom_account_email',
                'is_active',
                'failed_login_attempts',
                'locked_until'
            ]);
        });
    }
};