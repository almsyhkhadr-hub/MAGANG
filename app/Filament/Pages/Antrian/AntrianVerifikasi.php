<?php

namespace App\Filament\Pages\Antrian;

use App\Enums\Tahap;

class AntrianVerifikasi extends HalamanAntrian
{
    protected static ?string $slug = 'antrian/verifikasi';

    public static function tahap(): Tahap
    {
        return Tahap::Verifikasi;
    }

    /** Verifikator: bawaannya hanya yang ditunjuk ke dia; Admin/lainnya melihat semua. */
    protected static function bawaanHanyaMilikSaya(): bool
    {
        return (bool) auth()->user()?->pegawai?->is_verifikator;
    }

    protected function kolomTahap(): array
    {
        return ['verifikator.nama', 'tanggal_keberangkatan'];
    }

    protected function filterTambahan(): array
    {
        return [$this->filterMilikSaya('verifikator_id', 'Hanya yang ditunjuk ke saya')];
    }
}
