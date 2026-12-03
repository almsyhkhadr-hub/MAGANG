<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Register LHU/Suket Cesium-137. Tabel dibuat di Fase 2 karena permohonan udang USA
 * memilih LHU dari register ini; halaman pengelolaannya dibuat di Fase 3.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lhu', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_lhu', 60)->nullable()->unique(); // boleh kosong: sampel dicatat sebelum LHU terbit
            $table->foreignId('lab_lhu_id')->constrained('lab_lhu');
            $table->foreignId('upi_id')->constrained('upi');
            $table->date('tanggal_pengantar')->nullable();
            $table->date('tanggal_terbit')->nullable();
            $table->text('keterangan')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('lhu_sampel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lhu_id')->constrained('lhu')->cascadeOnDelete();
            $table->string('kode_sampel', 60);
            $table->timestamps();
            $table->unique(['lhu_id', 'kode_sampel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lhu_sampel');
        Schema::dropIfExists('lhu');
    }
};
