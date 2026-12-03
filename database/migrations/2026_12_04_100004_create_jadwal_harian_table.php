<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Jadwal harian: slot Verifikator 1–10 dan PPHC 1–5 per tanggal. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_harian', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->string('jenis', 15); // verifikator / pphc
            $table->unsignedTinyInteger('urutan');
            $table->foreignId('pegawai_id')->constrained('pegawai');
            $table->timestamps();
            $table->unique(['tanggal', 'jenis', 'urutan']);
            $table->unique(['tanggal', 'jenis', 'pegawai_id']); // satu orang tidak dua kali di daftar yang sama
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_harian');
    }
};
