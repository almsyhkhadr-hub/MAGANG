<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel utama: 1 baris = 1 permohonan, semua bulan dalam satu tabel (pengganti sheet bulanan).
 * Kolom dikelompokkan per tahap, sama seperti blok kolom di Excel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permohonan', function (Blueprint $table) {
            $table->id();

            // Umum
            $table->date('periode')->index()->comment('tanggal 1 bulan laporan');
            $table->string('status_dokumen', 30)->index();

            // 1. Input 1 / Front
            $table->date('tanggal_permohonan');
            $table->char('nomor_aju', 5);
            $table->unsignedSmallInteger('tahun_aju');
            $table->foreignId('upi_id')->constrained('upi');
            $table->foreignId('negara_id')->constrained('negara');
            $table->date('tanggal_keberangkatan')->nullable();
            $table->foreignId('verifikator_id')->nullable()->constrained('pegawai');

            // 2–3. Verifikator + data udang ke USA
            $table->date('tanggal_verifikasi')->nullable()->index();
            $table->string('status_verifikasi', 20)->nullable()->index();
            $table->boolean('terkait_udang_usa')->default(false);
            $table->foreignId('lhu_id')->nullable()->constrained('lhu');
            $table->string('nomor_po', 60)->nullable()->index();
            $table->string('nomor_kontainer', 60)->nullable();
            $table->text('catatan_draft')->nullable();
            $table->date('batas_submit')->nullable();

            // 4. Scanning Cesium-137 (petugas → tabel permohonan_petugas_scanning)
            $table->string('status_cek_cesium', 20)->nullable();
            $table->text('keterangan_scanning')->nullable();

            // 6. Input 2
            $table->foreignId('pelabuhan_id')->nullable()->constrained('pelabuhan');
            $table->string('produk')->nullable();
            $table->decimal('volume_netto_kg', 15, 2)->nullable();
            $table->decimal('nilai_rp', 18, 2)->nullable();

            // 7. Input 3 / Verifikator final
            $table->string('status_cetak', 20)->nullable();
            $table->char('nomor_referensi_hc', 5)->nullable();
            $table->unsignedSmallInteger('tahun_referensi')->nullable();

            // 8. Input 5 / Blanko
            $table->foreignId('kode_blanko_id')->nullable()->constrained('kode_blanko');
            $table->char('nomor_seri_hc', 9)->nullable()->unique();
            $table->date('tanggal_ambil_blanko')->nullable();

            // 9. Petugas cetak
            $table->date('tanggal_terbit_smkhp')->nullable();
            $table->date('tanggal_cetak_smkhp')->nullable()->index();
            $table->foreignId('pphc_id')->nullable()->constrained('pegawai');
            $table->string('status_hc_dicetak', 20)->nullable();

            // 10. Bendahara PNBP
            $table->string('status_pnbp', 20)->nullable();

            // 11. Front (penyerahan)
            $table->date('tanggal_coa')->nullable();
            $table->foreignId('penandatangan_coa_id')->nullable()->constrained('pegawai');
            $table->date('tanggal_ambil_hc')->nullable();

            // 12. Arsip
            $table->date('tanggal_arsip')->nullable();
            $table->foreignId('kode_arsip_id')->nullable()->constrained('kode_blanko');
            $table->foreignId('box_arsip_id')->nullable()->constrained('box_arsip');
            $table->text('keterangan_arsip')->nullable();

            // Petugas & waktu pengisian tiap tahap (diisi otomatis dari user yang login)
            foreach (['input1', 'verifikasi', 'scanning', 'input2', 'input3', 'input5', 'cetak', 'pnbp', 'penyerahan', 'arsip'] as $tahap) {
                $table->foreignId("{$tahap}_oleh")->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp("{$tahap}_pada")->nullable();
            }

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tahun_aju', 'nomor_aju']);
            $table->unique(['tahun_referensi', 'nomor_referensi_hc']);
            $table->index('tanggal_permohonan');
        });

        Schema::create('permohonan_petugas_scanning', function (Blueprint $table) {
            $table->foreignId('permohonan_id')->constrained('permohonan')->cascadeOnDelete();
            $table->foreignId('pegawai_id')->constrained('pegawai');
            $table->primary(['permohonan_id', 'pegawai_id']);
        });

        Schema::create('cetak_ulang', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->constrained('permohonan')->cascadeOnDelete();
            $table->foreignId('kode_blanko_id')->constrained('kode_blanko');
            $table->char('nomor_seri_hc', 9)->unique();
            $table->date('tanggal_ambil_blanko');
            $table->text('keterangan')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cetak_ulang');
        Schema::dropIfExists('permohonan_petugas_scanning');
        Schema::dropIfExists('permohonan');
    }
};
