<?php

namespace App\Filament\Resources\MasterData\KodeBlanko;

use App\Filament\Resources\MasterData\KodeBlanko\Pages\KelolaKodeBlanko;
use App\Models\KodeBlanko;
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
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

class KodeBlankoResource extends Resource
{
    protected static ?string $model = KodeBlanko::class;

    protected static ?string $slug = 'master/kode-blanko';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static ?string $modelLabel = 'kode blanko';

    protected static ?string $pluralModelLabel = 'Kode Blanko';

    protected static ?string $recordTitleAttribute = 'label';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('kode')
                ->placeholder('F')
                ->required()->maxLength(20),
            TextInput::make('keterangan')
                ->label('Negara / keterangan')
                ->placeholder('USA')
                ->required()->maxLength(60)
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get) => $rule->where('kode', $get('kode')))
                ->validationMessages(['unique' => 'Kombinasi kode dan keterangan ini sudah ada.']),
            Toggle::make('aktif')->default(true),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')->label('Kode blanko')->searchable(['kode', 'keterangan']),
                IconColumn::make('aktif')->boolean(),
            ])
            ->defaultSort('urutan')
            ->reorderable('urutan')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => KelolaKodeBlanko::route('/'),
        ];
    }
}
