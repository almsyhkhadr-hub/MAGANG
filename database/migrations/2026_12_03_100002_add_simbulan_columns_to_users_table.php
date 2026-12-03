<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Akun login ditautkan ke data pegawai, supaya kolom "petugas" di tiap tahap
 * bisa terisi otomatis dari user yang sedang login.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('pegawai_id')->nullable()->unique()->after('id')
                ->constrained('pegawai')->nullOnDelete();
            $table->boolean('aktif')->default(true)->after('password');
            $table->timestamp('last_login_at')->nullable()->after('aktif');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pegawai_id');
            $table->dropColumn(['aktif', 'last_login_at']);
        });
    }
};
