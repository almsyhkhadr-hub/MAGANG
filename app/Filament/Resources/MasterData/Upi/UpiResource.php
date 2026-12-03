<?php

namespace App\Filament\Resources\MasterData\Upi;

use App\Filament\Resources\MasterData\Upi\Pages\KelolaUpi;
use App\Models\Upi;
use App\Rules\NamaUnik;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Resource = satu "halaman CRUD" Filament untuk satu model: definisi form + tabel.
 * Ini resource "simple": tambah/ubah lewat jendela modal di halaman daftar.
 */
class UpiResource extends Resource
{
    protected static ?string $model = Upi::class;

    protected static ?string $slug = 'master/upi';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $modelLabel = 'UPI';

    protected static ?string $pluralModelLabel = 'UPI';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama')
                ->label('Nama UPI')
                ->required()
                ->maxLength(255)
                ->rules([fn (?Upi $record) => new NamaUnik(Upi::class, $record?->getKey())]),
            Toggle::make('aktif')
                ->helperText('UPI nonaktif tidak muncul di pilihan permohonan baru.')
                ->default(true),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')->label('Nama UPI')->searchable()->sortable(),
                IconColumn::make('aktif')->boolean(),
                TextColumn::make('updated_at')->label('Diubah')->dateTime()->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('nama')
            ->filters([
                TernaryFilter::make('aktif'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => KelolaUpi::route('/'),
        ];
    }
}
