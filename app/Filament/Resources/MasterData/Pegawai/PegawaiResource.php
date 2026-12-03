<?php

namespace App\Filament\Resources\MasterData\Pegawai;

use App\Filament\Resources\MasterData\Pegawai\Pages\KelolaPegawai;
use App\Models\Pegawai;
use App\Rules\NamaUnik;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class PegawaiResource extends Resource
{
    protected static ?string $model = Pegawai::class;

    protected static ?string $slug = 'master/pegawai';

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?string $modelLabel = 'pegawai';

    protected static ?string $pluralModelLabel = 'Pegawai';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identitas')
                ->columns(2)
                ->schema([
                    TextInput::make('nama')
                        ->label('Nama lengkap + gelar')
                        ->required()->maxLength(255)->columnSpanFull()
                        ->rules([fn (?Pegawai $record) => new NamaUnik(Pegawai::class, $record?->getKey())]),
                    TextInput::make('nip')
                        ->label('NIP')
                        ->placeholder('19900101 201503 1 001')
                        ->regex('/^[0-9 ]{18,21}$/')
                        ->validationMessages(['regex' => 'NIP berisi 18 angka (boleh dengan spasi).'])
                        ->unique(ignoreRecord: true),
                    TextInput::make('golongan')->placeholder('III/d')->maxLength(20),
                    TextInput::make('pangkat')->placeholder('Penata Tk.I')->maxLength(60),
                    TextInput::make('jabatan')->placeholder('Inspektur Mutu Muda')->maxLength(120),
                ]),
            Section::make('Fungsi')
                ->description('Menentukan di pilihan mana nama ini muncul.')
                ->columns(4)
                ->schema([
                    Toggle::make('is_verifikator')->label('Verifikator'),
                    Toggle::make('is_pphc')->label('PPHC'),
                    Toggle::make('is_petugas')->label('Petugas'),
                    Toggle::make('aktif')->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nama')->searchable()->sortable(),
                TextColumn::make('nip')->label('NIP')->searchable()->placeholder('—'),
                TextColumn::make('golongan')->placeholder('—')->toggleable(),
                TextColumn::make('jabatan')->placeholder('—')->toggleable(),
                TextColumn::make('fungsi')->badge()->separator(', '),
                TextColumn::make('user.email')->label('Akun login')->placeholder('—')->toggleable(),
                IconColumn::make('aktif')->boolean(),
            ])
            ->defaultSort('nama')
            ->filters([
                SelectFilter::make('fungsi')
                    ->options(['is_verifikator' => 'Verifikator', 'is_pphc' => 'PPHC', 'is_petugas' => 'Petugas'])
                    ->query(fn (Builder $query, array $data) => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $q, string $kolom) => $q->where($kolom, true),
                    )),
                TernaryFilter::make('nip')
                    ->label('NIP')
                    ->placeholder('Semua')
                    ->trueLabel('Sudah diisi')
                    ->falseLabel('Masih kosong')
                    ->nullable(),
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
            'index' => KelolaPegawai::route('/'),
        ];
    }
}
