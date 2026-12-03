<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pegawai = orang yang namanya muncul di SI-MBULAN: verifikator, PPHC, dan petugas.
 * Satu orang bisa punya beberapa fungsi sekaligus, jadi cukup satu tabel dengan flag.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pegawai', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            // Kunci pencocokan untuk import ulang: nama huruf kecil, spasi dirapikan.
            $table->string('nama_kunci')->unique();
            $table->string('nip', 30)->nullable()->unique();
            $table->string('golongan', 20)->nullable();
            $table->string('pangkat', 60)->nullable();
            $table->string('jabatan', 120)->nullable();
            $table->boolean('is_verifikator')->default(false);
            $table->boolean('is_pphc')->default(false);
            $table->boolean('is_petugas')->default(false);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pegawai');
    }
};
