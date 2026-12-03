<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel master data pengganti daftar dropdown di sheet "Database".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('upi', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('nama_kunci')->unique();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('negara', function (Blueprint $table) {
            $table->id();
            $table->char('kode_iso2', 2)->unique();
            $table->string('nama')->unique();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('pelabuhan', function (Blueprint $table) {
            $table->id();
            // Kode UN/LOCODE 5 karakter, mis. USSAV. 2 huruf pertama = kode negara.
            $table->char('kode', 5)->unique();
            $table->string('nama');
            // Teks seperti di Excel/SMKHP, mis. "USSAV-SAVANNAH,US".
            $table->string('label')->unique();
            $table->foreignId('negara_id')->nullable()->constrained('negara')->nullOnDelete();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('kode_blanko', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20);
            $table->string('keterangan', 60);
            // Teks tampilan, mis. "F (USA)".
            $table->string('label', 90)->unique();
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->unique(['kode', 'keterangan']);
        });

        Schema::create('box_arsip', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedSmallInteger('nomor');
            // Teks tampilan, mis. "2026.1".
            $table->string('label', 20)->unique();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->unique(['tahun', 'nomor']);
        });

        Schema::create('lab_lhu', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 60)->unique();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 60)->unique();
            $table->string('nilai')->nullable();
            $table->string('keterangan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaturan');
        Schema::dropIfExists('lab_lhu');
        Schema::dropIfExists('box_arsip');
        Schema::dropIfExists('kode_blanko');
        Schema::dropIfExists('pelabuhan');
        Schema::dropIfExists('negara');
        Schema::dropIfExists('upi');
    }
};
