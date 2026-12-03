<?php

namespace App\Filament\Pages\Antrian;

use App\Enums\Tahap;
use App\Filament\Resources\Permohonan\PermohonanResource;
use App\Filament\Resources\Permohonan\Schemas\FormTahap;
use App\Filament\Resources\Permohonan\Tables\TabelPermohonan;
use App\Filament\Support\AksiEkspor;
use App\Models\Permohonan;
use App\Support\Ekspor\EksporPermohonan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Halaman antrian "menunggu saya" untuk satu tahap. Setiap subclass cukup menyebut tahapnya;
 * isi antrian didefinisikan di Tahap::antrian(). Klik baris → form tahap terbuka di modal.
 */
abstract class HalamanAntrian extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|UnitEnum|null $navigationGroup = 'Antrian Kerja';

    abstract public static function tahap(): Tahap;

    public static function getNavigationLabel(): string
    {
        return static::tahap()->label();
    }

    public static function getNavigationIcon(): string|BackedEnum|null
    {
        return FormTahap::ikon(static::tahap());
    }

    public static function getNavigationSort(): ?int
    {
        return array_search(static::tahap(), Tahap::cases(), true);
    }

    public function getTitle(): string
    {
        return 'Antrian '.static::tahap()->label();
    }

    protected function getHeaderActions(): array
    {
        return [
            AksiEkspor::make($this->getTitle(), EksporPermohonan::kolom(...), EksporPermohonan::relasi()),
        ];
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can(static::tahap()->izin()->value);
    }

    /** Angka di menu = jumlah yang menunggu. */
    public static function getNavigationBadge(): ?string
    {
        $jumlah = static::queryAntrian(static::bawaanHanyaMilikSaya())->count();

        return $jumlah > 0 ? (string) $jumlah : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    protected static function queryAntrian(bool $hanyaMilikSaya = true): Builder
    {
        return Permohonan::query()->antrian(static::tahap(), auth()->user(), $hanyaMilikSaya);
    }

    protected static function bawaanHanyaMilikSaya(): bool
    {
        return true;
    }

    /** Kolom khusus tahap ini, ditampilkan setelah kolom ringkasan. */
    protected function kolomTahap(): array
    {
        return [];
    }

    protected function filterTambahan(): array
    {
        return [];
    }

    public function table(Table $table): Table
    {
        $tahap = static::tahap();

        return $table
            ->query(static::queryAntrian(false))
            ->modifyQueryUsing(fn (Builder $query) => $query->with([...TabelPermohonan::RELASI, $tahap->relasiOleh().'.pegawai']))
            ->columns([
                ...TabelPermohonan::pilih(['status_dokumen', 'tanggal_permohonan', 'nomor_aju', 'upi.nama', 'negara.nama']),
                ...TabelPermohonan::pilih($this->kolomTahap()),
            ])
            ->filters($this->filterTambahan())
            ->defaultSort(fn (Builder $query) => $query->orderBy('tanggal_permohonan')->orderBy('nomor_aju'))
            ->recordActions([
                FormTahap::aksi($tahap)->button(),
                Action::make('lihat')->label('Detail')->icon(Heroicon::OutlinedEye)->color('gray')
                    ->url(fn (Permohonan $record): string => PermohonanResource::getUrl('view', ['record' => $record])),
            ])
            ->recordAction('tahap_'.$tahap->value)
            ->paginated([25, 50, 100])
            ->emptyStateHeading('Tidak ada yang menunggu')
            ->emptyStateDescription('Semua permohonan di tahap ini sudah ditangani.')
            ->emptyStateIcon(Heroicon::OutlinedCheckCircle);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    /** Filter "hanya milik saya" untuk antrian yang bisa dibatasi per orang. */
    protected function filterMilikSaya(string $kolom, string $label): Filter
    {
        return Filter::make('milik_saya')->label($label)->toggle()
            ->default(static::bawaanHanyaMilikSaya())
            ->query(fn (Builder $query) => $query->where($kolom, auth()->user()?->pegawai_id ?? 0));
    }
}
