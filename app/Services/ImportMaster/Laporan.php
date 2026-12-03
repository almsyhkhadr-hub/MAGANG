<?php

namespace App\Services\ImportMaster;

/** Ringkasan hasil import: jumlah per jenis data + daftar hal yang perlu dicek manual. */
class Laporan
{
    /** @var array<string, array{baru: int, diperbarui: int, sudah_ada: int, duplikat: int, tidak_sah: int}> */
    public array $jumlah = [];

    /** @var list<string> */
    public array $konflik = [];

    /** @var list<string> */
    public array $mungkinSama = [];

    /** @var array<string, list<string>> contoh nilai yang tidak bisa dibaca, per jenis */
    public array $contohTidakSah = [];

    /** @var list<string> */
    public array $catatan = [];

    private function baris(string $jenis): void
    {
        $this->jumlah[$jenis] ??= ['baru' => 0, 'diperbarui' => 0, 'sudah_ada' => 0, 'duplikat' => 0, 'tidak_sah' => 0];
    }

    public function hitung(string $jenis, bool $baru, bool $berubah = false): void
    {
        $this->baris($jenis);
        $this->jumlah[$jenis][$baru ? 'baru' : ($berubah ? 'diperbarui' : 'sudah_ada')]++;
    }

    public function duplikat(string $jenis): void
    {
        $this->baris($jenis);
        $this->jumlah[$jenis]['duplikat']++;
    }

    public function tidakSah(string $jenis, ?string $contoh): void
    {
        $this->baris($jenis);
        $this->jumlah[$jenis]['tidak_sah']++;
        if ($contoh !== null && count($this->contohTidakSah[$jenis] ?? []) < 10) {
            $this->contohTidakSah[$jenis][] = $contoh;
        }
    }

    public function konflik(string $pesan): void
    {
        $this->konflik[] = $pesan;
    }

    /** @param  list<string>  $daftar */
    public function mungkinSama(array $daftar): void
    {
        $this->mungkinSama = $daftar;
    }

    public function catatan(string $pesan): void
    {
        $this->catatan[] = $pesan;
    }
}
