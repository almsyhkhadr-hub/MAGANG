<?php

namespace App\Providers;

use App\Models\User;
use App\Policies\ActivityPolicy;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Activitylog\Models\Activity;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Aturan password kuat dipakai di semua form (buat user, ganti password, seeder admin).
        Password::defaults(fn () => Password::min(10)->letters()->mixedCase()->numbers());

        // Di produksi semua URL dipaksa https.
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Model milik paket (bukan di app/Models) tidak ditemukan otomatis, jadi policy didaftarkan manual.
        Gate::policy(Activity::class, ActivityPolicy::class);

        // Catat waktu login terakhir (saveQuietly: tidak memicu event/riwayat).
        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
            }
        });
    }
}
