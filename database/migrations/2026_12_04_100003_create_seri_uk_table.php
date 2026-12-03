<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penomoran seri UK: UK + 2 digit tahun + kode UPT + 4 digit urut (UK26040001).
 * Urut mulai 0001 tiap tahun (keputusan 15). Nomor batal tetap disimpan dan tidak
 * dipakai ulang (keputusan 16), karena itu satu permohonan bisa punya lebih dari satu baris.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seri_uk', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->constrained('permohonan')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedInteger('nomor_urut');
            $table->string('nomor_seri', 20)->unique();
            $table->string('status', 10)->index(); // draft / final / batal
            $table->text('keterangan')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            // Penjaga terakhir agar dua petugas yang menekan tombol bersamaan tidak dapat nomor sama.
            $table->unique(['tahun', 'nomor_urut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seri_uk');
    }
};
