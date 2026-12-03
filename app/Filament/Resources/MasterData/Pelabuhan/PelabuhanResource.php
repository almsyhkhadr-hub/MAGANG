<?php

namespace App\Filament\Resources\MasterData\Pelabuhan;

use App\Filament\Resources\MasterData\Pelabuhan\Pages\KelolaPelabuhan;
use App\Models\Negara;
use App\Models\Pelabuhan;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class PelabuhanResource extends Resource
{
    protected static ?string $model = Pelabuhan::class;

    protected static ?string $slug = 'master/pelabuhan';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLifebuoy;

    protected static ?string $modelLabel = 'pelabuhan';

    protected static ?string $pluralModelLabel = 'Pelabuhan';

    protected static ?string $recordTitleAttribute = 'label';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            self::fieldLabel(),
            Toggle::make('aktif')->default(true),
        ])->columns(1);
    }

    /** Field label pelabuhan; dipakai juga di tahap Input 2 untuk menambah pelabuhan baru. */
    public static function fieldLabel(): TextInput
    {
        return TextInput::make('label')
            ->label('Pelabuhan')
            ->placeholder('USSAV-SAVANNAH,US')
            ->helperText('Format: kode UN/LOCODE 5 karakter, tanda "-", lalu nama. Negara ditentukan otomatis dari 2 huruf pertama kode.')
            ->required()->maxLength(255)
            ->regex(Pelabuhan::POLA_LABEL)
            ->validationMessages(['regex' => 'Format harus KODE-NAMA, mis. USSAV-SAVANNAH,US.'])
            ->rules([
                // $record bisa berupa model lain (mis. permohonan) jika field ini dipakai di form "tambah pelabuhan" milik tahap Input 2.
                fn (?Model $record): Closure => function (string $attribute, $value, Closure $fail) use ($record): void {
                    $record = $record instanceof Pelabuhan ? $record : null;
                    $urai = Pelabuhan::uraiLabel($value);
                    if ($urai === null) {
                        return;
                    }
                    if (! Negara::query()->where('kode_iso2', substr($urai['kode'], 0, 2))->exists()) {
                        $fail('Kode negara "'.substr($urai['kode'], 0, 2).'" tidak dikenal.');
                    }
                    $ada = Pelabuhan::query()->where('kode', $urai['kode'])
                        ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))
                        ->value('label');
                    if ($ada !== null) {
                        $fail("Kode {$urai['kode']} sudah terdaftar sebagai \"{$ada}\".");
                    }
                },
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')->label('Pelabuhan')->searchable(['label'])->sortable(),
                TextColumn::make('negara.nama')->label('Negara')->searchable()->sortable(),
                IconColumn::make('aktif')->boolean(),
            ])
            ->defaultSort('label')
            ->filters([
                SelectFilter::make('negara')->relationship('negara', 'nama')->searchable()->preload(),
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
            'index' => KelolaPelabuhan::route('/'),
        ];
    }
}
