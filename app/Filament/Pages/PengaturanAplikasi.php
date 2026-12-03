<?php

namespace App\Filament\Pages;

use App\Enums\Izin;
use App\Models\Pengaturan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Halaman pengaturan aplikasi (nilai yang dulu tertulis mati di rumus Excel).
 * Pola Filament: form() mendefinisikan isian, content() menaruh form + tombol di halaman,
 * $data menampung isian (statePath), save() menyimpan.
 */
class PengaturanAplikasi extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Pengaturan Aplikasi';

    protected static ?string $title = 'Pengaturan Aplikasi';

    protected static ?string $slug = 'pengaturan/aplikasi';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can(Izin::PengaturanKelola->value) ?? false;
    }

    public function mount(): void
    {
        $this->form->fill(collect(array_keys(Pengaturan::BAWAAN))
            ->mapWithKeys(fn (string $kunci) => [$kunci => Pengaturan::nilai($kunci)])
            ->all());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Permohonan')
                    ->columns(2)
                    ->schema([
                        TextInput::make('batas_submit_hari')
                            ->label('Batas submit (hari setelah verifikasi)')
                            ->helperText(Pengaturan::BAWAAN['batas_submit_hari'][1])
                            ->integer()->minValue(1)->maxValue(60)->required(),
                        TextInput::make('ambang_volume_kg')
                            ->label('Ambang peringatan volume (kg)')
                            ->helperText(Pengaturan::BAWAAN['ambang_volume_kg'][1])
                            ->integer()->minValue(1)->required(),
                    ]),
                Section::make('Penomoran')
                    ->columns(2)
                    ->schema([
                        TextInput::make('prefix_noref')
                            ->label('Awalan nomor referensi HC')
                            ->helperText(Pengaturan::BAWAAN['prefix_noref'][1])
                            ->regex('/^[0-9A-Za-z.\-]+$/')->maxLength(20)->required(),
                        TextInput::make('kode_seri_uk')
                            ->label('Kode UPT pada seri UK')
                            ->helperText(Pengaturan::BAWAAN['kode_seri_uk'][1])
                            ->regex('/^\d{2}$/')->required(),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Simpan')->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        foreach ($this->form->getState() as $kunci => $nilai) {
            Pengaturan::simpan($kunci, (string) $nilai);
        }

        Notification::make()->title('Pengaturan disimpan')->success()->send();
    }
}
