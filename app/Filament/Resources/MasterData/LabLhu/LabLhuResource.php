<?php

namespace App\Filament\Resources\MasterData\LabLhu;

use App\Filament\Resources\MasterData\LabLhu\Pages\KelolaLabLhu;
use App\Models\LabLhu;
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
use Filament\Tables\Table;
use UnitEnum;

class LabLhuResource extends Resource
{
    protected static ?string $model = LabLhu::class;

    protected static ?string $slug = 'master/lab-lhu';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 7;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static ?string $modelLabel = 'lab LHU';

    protected static ?string $pluralModelLabel = 'Lab LHU';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('nama')
                ->label('Nama lembaga penerbit LHU')
                ->placeholder('BRIN')
                ->required()->maxLength(60)
                ->unique(ignoreRecord: true),
            Toggle::make('aktif')->default(true),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')->searchable()->sortable(),
                IconColumn::make('aktif')->boolean(),
            ])
            ->defaultSort('nama')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => KelolaLabLhu::route('/'),
        ];
    }
}
