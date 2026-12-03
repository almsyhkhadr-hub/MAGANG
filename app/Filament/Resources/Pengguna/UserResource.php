<?php

namespace App\Filament\Resources\Pengguna;

use App\Enums\Peran;
use App\Filament\Resources\Pengguna\Pages\BuatPengguna;
use App\Filament\Resources\Pengguna\Pages\DaftarPengguna;
use App\Filament\Resources\Pengguna\Pages\UbahPengguna;
use App\Models\Pegawai;
use App\Models\User;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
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
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;
use UnitEnum;

/**
 * Akun login. Tidak ada registrasi publik: hanya Admin yang membuat akun di sini.
 */
class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'pengaturan/pengguna';

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $modelLabel = 'pengguna';

    protected static ?string $pluralModelLabel = 'Pengguna';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Akun')
                ->columnSpanFull()
                ->columns(['md' => 2])
                ->schema([
                    TextInput::make('name')->label('Nama tampilan')->required()->maxLength(255),
                    TextInput::make('email')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
                    TextInput::make('password')
                        ->label(fn (string $operation) => $operation === 'create' ? 'Password' : 'Password baru')
                        ->helperText(fn (string $operation) => $operation === 'create'
                            ? 'Minimal 10 karakter, ada huruf besar, huruf kecil, dan angka.'
                            : 'Kosongkan jika tidak ingin mengganti password.')
                        ->password()->revealable()
                        ->rule(Password::defaults())
                        ->required(fn (string $operation) => $operation === 'create')
                        // Hanya ikut disimpan kalau diisi; di-hash otomatis oleh cast 'hashed' di model.
                        ->dehydrated(fn (?string $state) => filled($state)),
                    Select::make('pegawai_id')
                        ->label('Data pegawai')
                        ->helperText('Nama pegawai inilah yang tercatat sebagai "petugas" di setiap tahap.')
                        ->relationship(
                            'pegawai',
                            'nama',
                            // Hanya pegawai yang belum punya akun (atau pegawai milik akun ini).
                            modifyQueryUsing: fn (Builder $query, ?User $record) => $query
                                ->where(fn (Builder $q) => $q
                                    ->whereDoesntHave('user')
                                    ->when($record?->pegawai_id, fn (Builder $q, $id) => $q->orWhere('pegawai.id', $id))),
                        )
                        ->getOptionLabelFromRecordUsing(fn (Pegawai $p) => $p->nama.($p->fungsi ? " ({$p->fungsi})" : ''))
                        ->searchable()->preload()
                        ->unique(ignoreRecord: true),
                    Toggle::make('aktif')
                        ->helperText('Akun nonaktif tidak bisa login.')
                        ->default(true)
                        ->disabled(fn (?User $record) => $record?->is(auth()->user())),
                ]),
            Section::make('Peran')
                ->columnSpanFull()
                ->description('Satu pengguna boleh punya beberapa peran.')
                ->schema([
                    CheckboxList::make('roles')
                        ->hiddenLabel()
                        ->relationship('roles', 'name')
                        ->getOptionLabelFromRecordUsing(fn (Role $role) => Peran::tryFrom($role->name)?->label() ?? $role->name)
                        ->columns(['sm' => 2, 'lg' => 3])
                        ->required()
                        ->validationMessages(['required' => 'Pilih minimal satu peran.'])
                        ->rules([
                            fn (?User $record): Closure => function (string $attribute, $value, Closure $fail) use ($record): void {
                                $adminId = Role::findByName(Peran::Admin->value)->getKey();
                                if ($record?->is(auth()->user()) && ! in_array($adminId, array_map('intval', (array) $value), true)) {
                                    $fail('Anda tidak bisa mencabut peran Admin dari akun sendiri.');
                                }
                            },
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('pegawai.nama')->label('Pegawai')->placeholder('— belum ditautkan —')->toggleable(),
                TextColumn::make('roles.name')
                    ->label('Peran')->badge()
                    ->formatStateUsing(fn (string $state) => Peran::tryFrom($state)?->label() ?? $state),
                IconColumn::make('aktif')->boolean(),
                TextColumn::make('last_login_at')->label('Login terakhir')->since()->placeholder('belum pernah')->sortable(),
            ])
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('roles')
                    ->label('Peran')
                    ->relationship('roles', 'name')
                    ->getOptionLabelFromRecordUsing(fn (Role $role) => Peran::tryFrom($role->name)?->label() ?? $role->name),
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
            'index' => DaftarPengguna::route('/'),
            'create' => BuatPengguna::route('/buat'),
            'edit' => UbahPengguna::route('/{record}/ubah'),
        ];
    }
}
