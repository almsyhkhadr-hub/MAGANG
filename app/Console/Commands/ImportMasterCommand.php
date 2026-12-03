<?php

namespace App\Console\Commands;

use App\Services\ImportMaster\ImportMaster;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Contoh: php artisan simbulan:import-master referensi/SI-MBULAN_2026.xlsx
 *
 * Perintah artisan = "program kecil" di dalam aplikasi yang dijalankan dari terminal.
 * Logikanya ada di App\Services\ImportMaster\ImportMaster supaya bisa dites tanpa terminal.
 */
#[Signature('simbulan:import-master
    {file : Path file Excel SI-MBULAN (.xlsx)}
    {--tanpa-pelabuhan : Jangan ambil daftar pelabuhan dari sheet bulanan}')]
#[Description('Isi master data (UPI, pegawai, kode blanko, box arsip, lab LHU, pelabuhan) dari file SI-MBULAN')]
class ImportMasterCommand extends Command
{
    public function handle(ImportMaster $import): int
    {
        $path = $this->argument('file');
        $path = is_file($path) ? $path : base_path($path);

        $this->info("Membaca {$path} …");
        $mulai = microtime(true);

        try {
            $laporan = $import->jalankan($path, ! $this->option('tanpa-pelabuhan'));
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->table(
            ['Data', 'Baru', 'Diperbarui', 'Sudah ada', 'Duplikat di Excel', 'Tidak bisa dibaca'],
            collect($laporan->jumlah)->map(fn ($j, $jenis) => [$jenis, ...array_values($j)])->values()->all(),
        );

        foreach ($laporan->contohTidakSah as $jenis => $contoh) {
            $this->warn("Contoh {$jenis} yang tidak bisa dibaca (dilewati):");
            foreach ($contoh as $c) {
                $this->line("  - {$c}");
            }
        }

        if ($laporan->konflik !== []) {
            $this->warn(count($laporan->konflik).' pegawai dengan data NIP/jabatan bentrok (dikosongkan, lengkapi di menu Pegawai):');
            foreach ($laporan->konflik as $k) {
                $this->line("  - {$k}");
            }
        }

        if ($laporan->mungkinSama !== []) {
            $this->warn('Nama yang mungkin orang yang sama (cek dan gabungkan manual bila perlu):');
            foreach ($laporan->mungkinSama as $m) {
                $this->line("  - {$m}");
            }
        }

        foreach ($laporan->catatan as $c) {
            $this->line("Catatan: {$c}");
        }

        $this->newLine();
        $this->info(sprintf('Selesai dalam %.1f detik. Perintah ini aman dijalankan ulang.', microtime(true) - $mulai));

        return self::SUCCESS;
    }
}
