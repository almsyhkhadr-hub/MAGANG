<?php

namespace App\Filament\Resources\MasterData\Negara;

use App\Filament\Resources\MasterData\Negara\Pages\KelolaNegara;
use App\Models\Negara;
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

class NegaraResource extends Resource
{
    protected static ?string $model = Negara::class;

    protected static ?string $slug = 'master/negara';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAsiaAustralia;

    protected static ?string $modelLabel = 'negara';

    protected static ?string $pluralModelLabel = 'Negara';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('kode_iso2')
                ->label('Kode ISO (2 huruf)')
                ->required()->length(2)->alpha()
                ->unique(ignoreRecord: true),
            TextInput::make('nama')
                ->label('Nama (gaya SMKHP)')
                ->helperText('Contoh: United States, Korea (South), United Kingdom (GB).')
                ->required()->maxLength(255)
                ->unique(ignoreRecord: true),
            Toggle::make('aktif')->default(true),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('kode_iso2')->label('Kode')->searchable()->sortable(),
                TextColumn::make('nama')->searchable()->sortable(),
                TextColumn::make('pelabuhan_count')->label('Pelabuhan')->counts('pelabuhan')->sortable(),
                IconColumn::make('aktif')->boolean(),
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
            'index' => KelolaNegara::route('/'),
        ];
    }
}
