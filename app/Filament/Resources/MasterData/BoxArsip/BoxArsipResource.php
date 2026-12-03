<?php

namespace App\Filament\Resources\MasterData\BoxArsip;

use App\Filament\Resources\MasterData\BoxArsip\Pages\KelolaBoxArsip;
use App\Models\BoxArsip;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

class BoxArsipResource extends Resource
{
    protected static ?string $model = BoxArsip::class;

    protected static ?string $slug = 'master/box-arsip';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?string $modelLabel = 'box arsip';

    protected static ?string $pluralModelLabel = 'Box Arsip';

    protected static ?string $recordTitleAttribute = 'label';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('tahun')
                ->integer()->minValue(2020)->maxValue(2100)
                ->default(fn () => (int) now()->format('Y'))
                ->required(),
            TextInput::make('nomor')
                ->label('Nomor box')
                ->integer()->minValue(1)->maxValue(9999)
                ->required()
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('tahun', $get('tahun')))
                ->validationMessages(['unique' => 'Nomor box ini sudah ada untuk tahun tersebut.']),
            Toggle::make('aktif')->default(true),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')->label('Box')->searchable(),
                TextColumn::make('tahun')->sortable(),
                IconColumn::make('aktif')->boolean(),
            ])
            ->defaultSort(fn ($query) => $query->orderByDesc('tahun')->orderBy('nomor'))
            ->filters([
                SelectFilter::make('tahun')
                    ->options(fn () => BoxArsip::query()->distinct()->orderByDesc('tahun')->pluck('tahun', 'tahun')->all()),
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
            'index' => KelolaBoxArsip::route('/'),
        ];
    }
}
