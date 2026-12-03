<?php

namespace App\Filament\Resources\Permohonan\RelationManagers;

use App\Enums\Tahap;
use App\Models\CetakUlang;
use App\Models\Permohonan;
use App\Services\Permohonan\AturanTahap;
use Closure;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** HC cetak ulang (bagian dari tahap Input 5). Bisa lebih dari sekali per permohonan. */
class CetakUlangRelationManager extends RelationManager
{
    protected static string $relationship = 'cetakUlang';

    protected static ?string $title = 'HC Cetak Ulang';

    protected static ?string $modelLabel = 'cetak ulang';

    /** Relation manager di halaman "lihat" bawaannya hanya-baca; di sini boleh diubah (dijaga policy). */
    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('kode_blanko_id')->label('Kode blanko')
                ->relationship('kodeBlanko', 'label', fn (Builder $q) => $q->where('aktif', true)->orderBy('urutan'))
                ->preload()->required(),
            TextInput::make('nomor_seri_hc')->label('Nomor seri HC')
                ->required()->regex('/^\d{9}$/')
                ->validationMessages(['regex' => 'Nomor seri HC harus 9 angka.'])
                ->rules([fn (?Model $record): Closure => function (string $attribute, $value, Closure $fail) use ($record): void {
                    $kecuali = $record instanceof CetakUlang ? $record->getKey() : null;
                    if ($pesan = AturanTahap::cekNomorSeri($value, null, $kecuali)) {
                        $fail($pesan);
                    }
                }]),
            DatePicker::make('tanggal_ambil_blanko')->label('Tanggal ambil blanko')->required()->default(now()),
            Textarea::make('keterangan')->label('Keterangan cetak ulang')->rows(2)->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        $bolehIsi = fn (): bool => AturanTahap::boleh(auth()->user(), $this->getOwnerRecord(), Tahap::Input5);

        return $table
            ->columns([
                TextColumn::make('kodeBlanko.label')->label('Kode'),
                TextColumn::make('nomor_seri_hc')->label('Nomor seri'),
                TextColumn::make('tanggal_ambil_blanko')->label('Tgl ambil blanko')->date(),
                TextColumn::make('dibuatOleh.name')->label('Petugas')
                    ->formatStateUsing(fn ($state, CetakUlang $record) => $record->dibuatOleh?->pegawai?->nama ?? $state),
                TextColumn::make('keterangan')->label('Keterangan')->wrap()->placeholder('—'),
            ])
            ->defaultSort('id')
            ->headerActions([
                CreateAction::make()->label('Tambah cetak ulang')
                    ->visible($bolehIsi)
                    ->mutateDataUsing(fn (array $data): array => $data + ['dibuat_oleh' => auth()->id()]),
            ])
            ->recordActions([
                EditAction::make()->visible($bolehIsi),
                DeleteAction::make()->visible($bolehIsi),
            ]);
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        /** @var Permohonan $ownerRecord */
        return $ownerRecord->cetakUlang()->exists()
            || AturanTahap::boleh(auth()->user(), $ownerRecord, Tahap::Input5);
    }
}
