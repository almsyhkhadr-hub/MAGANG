<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Pengembalian draft SMKHP. UPI & nomor aju diambil dari permohonan, tidak diketik ulang. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengembalian_draft', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->constrained('permohonan')->cascadeOnDelete();
            $table->date('tanggal_pengembalian')->index();
            $table->string('nomor_seri_blanko', 20)->nullable(); // 9 angka, atau "Traces"
            $table->string('perubahan_data', 255);
            $table->text('keterangan')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengembalian_draft');
    }
};
