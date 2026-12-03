<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 3: kolom H & I sheet LHU (keputusan 13–14).
 * Migrasi lama tidak diubah — perubahan skema selalu lewat migrasi baru, agar database
 * yang sudah berjalan (laptop lain, hosting) ikut berubah dengan `php artisan migrate`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lhu', function (Blueprint $table) {
            $table->string('asal_bahan_baku', 60)->nullable()->after('upi_id');
            $table->unsignedSmallInteger('jumlah_po')->nullable()->after('asal_bahan_baku');
        });

        // Kode sampel di Excel ada yang sampai 97 karakter.
        Schema::table('lhu_sampel', function (Blueprint $table) {
            $table->string('kode_sampel', 150)->change();
        });
    }

    public function down(): void
    {
        Schema::table('lhu_sampel', function (Blueprint $table) {
            $table->string('kode_sampel', 60)->change();
        });

        Schema::table('lhu', function (Blueprint $table) {
            $table->dropColumn(['asal_bahan_baku', 'jumlah_po']);
        });
    }
};
