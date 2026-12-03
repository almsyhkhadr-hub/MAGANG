<?php

namespace App\Filament\Resources\SeriUk;

use App\Enums\StatusSeriUk;
use App\Enums\StatusVerifikasi;
use App\Filament\Support\PilihPermohonan;
use App\Models\Permohonan;
use App\Models\SeriUk;
use App\Services\SeriUk\PenomoranSeriUk;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * Tombol-tombol seri UK, dipakai di halaman "Penomoran Seri UK" dan di detail permohonan.
 * Semua perubahan lewat PenomoranSeriUk (aturan di satu tempat).
 */
class AksiSeriUk
{
    /**
     * @param  (Closure(): Permohonan)|null  $permohonanTetap  diisi bila tombol berada di detail permohonan
     */
    public static function ambil(?Closure $permohonanTetap = null): Action
    {
        $action = Action::make('ambil_seri_uk')
            ->label('Ambil nomor seri UK')
            ->icon(Heroicon::OutlinedHashtag)
            ->visible(fn (): bool => (bool) auth()->user()?->can('create', SeriUk::class))
            ->modalHeading('Ambil nomor seri UK')
            ->modalSubmitActionLabel('Ambil nomor')
            ->action(function (array $data, Action $action) use ($permohonanTetap): void {
                $permohonan = $permohonanTetap ? $permohonanTetap() : Permohonan::query()->findOrFail($data['permohonan_id']);
                self::jalankan($action, function () use ($permohonan): void {
                    $seri = app(PenomoranSeriUk::class)->ambil($permohonan, auth()->user());
                    Notification::make()->success()->title("Nomor {$seri->nomor_seri} dibuat (draft).")->send();
                });
            });

        if ($permohonanTetap) {
            return $action
                ->requiresConfirmation()
                ->modalDescription('Nomor berikutnya akan dibuat dengan status draft untuk permohonan ini.')
                ->disabled(fn (): bool => PenomoranSeriUk::alasanTidakBisaAmbil($permohonanTetap()) !== null)
                ->tooltip(fn (): ?string => PenomoranSeriUk::alasanTidakBisaAmbil($permohonanTetap()));
        }

        return $action->schema([
            PilihPermohonan::make('permohonan_id', fn (Builder $q) => $q
                ->whereHas('negara', fn (Builder $n) => $n->where('kode_iso2', 'GB'))
                ->where('status_verifikasi', StatusVerifikasi::Ok)
                ->whereDoesntHave('seriUk', fn (Builder $s) => $s->where('status', '!=', StatusSeriUk::Batal)))
                ->helperText('Hanya permohonan tujuan United Kingdom, sudah verifikasi OK, dan belum punya nomor.')
                ->required(),
        ]);
    }

    public static function finalkan(): Action
    {
        return Action::make('finalkan')->label('Finalkan')
            ->icon(Heroicon::OutlinedCheckBadge)->color('success')
            ->visible(fn (SeriUk $record): bool => (bool) auth()->user()?->can('update', $record))
            ->requiresConfirmation()
            ->modalHeading(fn (SeriUk $record): string => "Finalkan {$record->nomor_seri}?")
            ->modalDescription('Nomor final tidak bisa dibatalkan lagi.')
            ->action(fn (SeriUk $record, Action $action) => self::jalankan($action, function () use ($record): void {
                app(PenomoranSeriUk::class)->finalkan($record, auth()->user());
                Notification::make()->success()->title("{$record->nomor_seri} final.")->send();
            }));
    }

    public static function batalkan(): Action
    {
        return Action::make('batalkan')->label('Batalkan')
            ->icon(Heroicon::OutlinedXCircle)->color('danger')
            ->visible(fn (SeriUk $record): bool => (bool) auth()->user()?->can('update', $record))
            ->modalHeading(fn (SeriUk $record): string => "Batalkan {$record->nomor_seri}?")
            ->modalDescription('Nomor akan hangus: tetap tercatat dengan status Batal dan tidak akan dipakai lagi. Permohonan boleh mengambil nomor baru.')
            ->modalSubmitActionLabel('Batalkan nomor')
            ->schema([
                Textarea::make('alasan')->label('Alasan pembatalan')->required()->maxLength(500)->rows(2),
            ])
            ->action(fn (array $data, SeriUk $record, Action $action) => self::jalankan($action, function () use ($data, $record): void {
                app(PenomoranSeriUk::class)->batalkan($record, auth()->user(), $data['alasan']);
                Notification::make()->success()->title("{$record->nomor_seri} dibatalkan (hangus).")->send();
            }));
    }

    /** Jalankan perintah; bila ditolak aturan, tampilkan alasannya dan biarkan modal tetap terbuka. */
    private static function jalankan(Action $action, Closure $perintah): void
    {
        try {
            $perintah();
        } catch (ValidationException|AuthorizationException $e) {
            Notification::make()->danger()->title('Tidak bisa diproses')
                ->body($e instanceof ValidationException ? collect($e->errors())->flatten()->implode(' ') : $e->getMessage())
                ->send();
            $action->halt();
        }
    }
}
