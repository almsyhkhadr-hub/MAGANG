<?php

namespace App\Filament\Widgets;

use App\Filament\Widgets\Concerns\MemakaiRentangDasbor;
use App\Models\Permohonan;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * 10 teratas menurut jumlah permohonan dalam rentang dasbor (tanggal permohonan).
 * Berupa tabel, bukan grafik: nama UPI panjang-panjang dan angka pastinya yang dicari.
 * Abstract → tidak ikut ditemukan otomatis sebagai widget.
 */
abstract class TabelPeringkat extends TableWidget
{
    use MemakaiRentangDasbor;

    /** Kolom kunci asing di tabel permohonan, mis. "negara_id". */
    abstract protected function kolom(): string;

    /** Nama relasi di model Permohonan, mis. "negara". */
    abstract protected function relasi(): string;

    abstract protected function judul(): string;

    abstract protected function labelNama(): string;

    public function table(Table $table): Table
    {
        return $table
            ->heading($this->judul())
            ->description(fn (): string => 'Permohonan bertanggal '.$this->labelRentang().'.')
            ->records(fn (): array => $this->peringkat())
            ->columns([
                TextColumn::make('peringkat')->label('#')->width('3rem'),
                TextColumn::make('nama')->label($this->labelNama())->wrap(),
                TextColumn::make('jumlah')->label('Permohonan')->numeric()->alignEnd(),
                TextColumn::make('porsi')->label('Porsi')->alignEnd()
                    ->formatStateUsing(fn (float $state): string => number_format($state, 1, ',', '.').'%'),
            ])
            ->paginated(false)
            ->emptyStateHeading('Belum ada permohonan')
            ->emptyStateDescription('Tidak ada permohonan pada rentang tanggal ini.');
    }

    /** @return array<string, array<string, mixed>> */
    protected function peringkat(): array
    {
        [$dari, $sampai] = $this->rentang();
        $dalamRentang = fn () => Permohonan::query()
            ->whereBetween('tanggal_permohonan', [$dari->toDateString(), $sampai->toDateString()]);

        $total = $dalamRentang()->count();
        $teratas = $dalamRentang()
            ->selectRaw($this->kolom().', COUNT(*) AS jumlah')
            ->groupBy($this->kolom())
            ->orderByDesc('jumlah')->orderBy($this->kolom())
            ->limit(10)
            ->with($this->relasi())
            ->get();

        $hasil = [];
        foreach ($teratas as $i => $baris) {
            $hasil[(string) $baris->{$this->kolom()}] = [
                'peringkat' => $i + 1,
                'nama' => $baris->{$this->relasi()}?->nama,
                'jumlah' => (int) $baris->jumlah,
                'porsi' => $total > 0 ? $baris->jumlah * 100 / $total : 0.0,
            ];
        }

        return $hasil;
    }
}
