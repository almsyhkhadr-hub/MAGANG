<?php

namespace App\Providers\Filament;

use App\Models\Concerns\CekPemakaian;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Schemas\Schema;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\Tables\Table;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Konfigurasi panel Filament: alamat, login, warna, menu, dan halaman yang ditemukan otomatis.
 * Panel dipasang di "/" (bukan "/admin") karena seluruh aplikasi adalah panel ini.
 * Tidak ada ->registration(): akun hanya dibuat Admin.
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('')
            ->login()
            ->profile(isSimple: false)
            ->brandName('SI-MBULAN')
            ->colors([
                'primary' => Color::Blue,
                'gray' => Color::Slate,
                // warna tambahan untuk status dokumen
                'purple' => Color::Purple,
                'orange' => Color::Orange,
            ])
            ->maxContentWidth(Width::Full)
            ->sidebarCollapsibleOnDesktop()
            ->unsavedChangesAlerts()
            // Setiap resource WAJIB punya Policy; kalau lupa dibuat, Filament menolak akses.
            ->strictAuthorization()
            ->navigationGroups([
                'Permohonan',
                'Antrian Kerja',
                'Modul',
                'Rekap',
                'Master Data',
                'Pengaturan',
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    public function boot(): void
    {
        // Format tanggal Indonesia di semua tabel, detail, dan input tanggal.
        Table::configureUsing(fn (Table $table) => $table
            ->defaultDateDisplayFormat('d/m/Y')
            ->defaultDateTimeDisplayFormat('d/m/Y H:i'));
        Schema::configureUsing(fn (Schema $schema) => $schema
            ->defaultDateDisplayFormat('d/m/Y')
            ->defaultDateTimeDisplayFormat('d/m/Y H:i'));
        DatePicker::configureUsing(fn (DatePicker $c) => $c->native(false)->displayFormat('d/m/Y'));
        DateTimePicker::configureUsing(fn (DateTimePicker $c) => $c->native(false)->displayFormat('d/m/Y H:i'));

        // Master data yang sudah dipakai tidak bisa dihapus: tampilkan pesan, bukan error database.
        DeleteAction::configureUsing(fn (DeleteAction $action) => $action->before(function (DeleteAction $action, Model $record): void {
            if (in_array(CekPemakaian::class, class_uses_recursive($record), true) && ($tempat = $record->dipakaiDi())) {
                Notification::make()
                    ->danger()
                    ->title('Tidak bisa dihapus')
                    ->body("Data ini masih dipakai di {$tempat}. Nonaktifkan saja (matikan \"Aktif\") agar tidak muncul lagi di pilihan.")
                    ->persistent()
                    ->send();
                $action->cancel();
            }
        }));
    }
}
