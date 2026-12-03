<?php

namespace App\Filament\Pages\Modul;

use App\Enums\Izin;
use App\Enums\JenisJadwal;
use App\Models\JadwalHarian;
use App\Models\Pegawai;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Jadwal Verifikator (slot 1–10) dan PPHC (slot 1–5) per tanggal — pengganti sheet
 * "Jadwal Verifikator dan PPHC harian". Semua bisa melihat; hanya Admin yang mengubah.
 * Nama yang terjadwal hari ini muncul paling atas di pilihan verifikator (Input 1) dan PPHC (Cetak).
 */
class HalamanJadwalHarian extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Modul';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Jadwal Harian';

    protected static ?string $title = 'Jadwal Verifikator & PPHC Harian';

    protected static ?string $slug = 'jadwal-harian';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function mount(): void
    {
        $this->muat(today());
    }

    public static function bolehUbah(): bool
    {
        return (bool) auth()->user()?->can(Izin::JadwalKelola->value);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                // Tanggal selalu bisa diganti (juga oleh yang hanya boleh melihat) untuk melihat jadwal hari lain.
                DatePicker::make('tanggal')->label('Tanggal')->required()->live()
                    ->afterStateUpdated(fn ($state) => filled($state) ? $this->muat(Carbon::parse($state)) : null),
                Grid::make(['lg' => 2])->schema([
                    $this->bagian(JenisJadwal::Verifikator),
                    $this->bagian(JenisJadwal::Pphc),
                ]),
            ]);
    }

    private function bagian(JenisJadwal $jenis): Section
    {
        $opsi = fn (): array => Pegawai::query()->aktif()
            ->when($jenis === JenisJadwal::Verifikator, fn ($q) => $q->verifikator(), fn ($q) => $q->pphc())
            ->orderBy('nama')->pluck('nama', 'id')->all();

        $slot = [];
        foreach (range(1, $jenis->jumlahSlot()) as $i) {
            $slot[] = Select::make("{$jenis->value}.{$i}")->label("{$jenis->getLabel()} {$i}")
                ->options($opsi)->searchable()
                ->disabled(fn (): bool => ! self::bolehUbah())
                ->getOptionLabelUsing(fn ($value): ?string => Pegawai::query()->find($value)?->nama);
        }

        return Section::make($jenis->getLabel())->compact()->schema($slot);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Simpan jadwal')->submit('save'),
                        Action::make('salin')->label('Salin dari jadwal terakhir')->color('gray')
                            ->icon(Heroicon::OutlinedDocumentDuplicate)
                            ->action(fn () => $this->salinTerakhir()),
                    ])->visible(fn (): bool => self::bolehUbah()),
                ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(self::bolehUbah(), 403);

        $data = $this->form->getState();
        $isi = [];
        foreach (JenisJadwal::cases() as $jenis) {
            $ids = array_filter($data[$jenis->value] ?? []);
            $kembar = array_keys(array_diff_key($ids, array_unique($ids)));
            if ($kembar) {
                throw ValidationException::withMessages([
                    "data.{$jenis->value}.{$kembar[0]}" => 'Nama ini sudah dipilih di slot lain.',
                ]);
            }
            $isi[$jenis->value] = array_values($ids);
        }

        JadwalHarian::simpanTanggal($data['tanggal'], $isi);
        $this->muat(Carbon::parse($data['tanggal']));

        Notification::make()->success()->title('Jadwal '.Carbon::parse($data['tanggal'])->translatedFormat('l, j F Y').' disimpan.')->send();
    }

    /** Isi form dengan jadwal tanggal terakhir sebelum tanggal terpilih (belum disimpan). */
    public function salinTerakhir(): void
    {
        $tanggal = Carbon::parse($this->data['tanggal'] ?? today());
        $sumber = JadwalHarian::query()->whereDate('tanggal', '<', $tanggal)->max('tanggal');

        if (! $sumber) {
            Notification::make()->warning()->title('Belum ada jadwal sebelumnya untuk disalin.')->send();

            return;
        }

        $this->muat($tanggal, Carbon::parse($sumber));
        Notification::make()->info()->title('Disalin dari '.Carbon::parse($sumber)->translatedFormat('j F Y').'. Tekan "Simpan jadwal".')->send();
    }

    private function muat(Carbon $tanggal, ?Carbon $sumber = null): void
    {
        $isi = ['tanggal' => $tanggal->toDateString()];
        foreach (JenisJadwal::cases() as $jenis) {
            $ids = JadwalHarian::pegawaiPada($sumber ?? $tanggal, $jenis);
            foreach (range(1, $jenis->jumlahSlot()) as $i) {
                $isi[$jenis->value][$i] = $ids[$i - 1] ?? null;
            }
        }

        $this->form->fill($isi);
    }
}
