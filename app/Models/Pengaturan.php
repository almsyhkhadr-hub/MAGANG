<?php

namespace App\Models;

use App\Models\Concerns\CatatRiwayat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Pengaturan aplikasi yang bisa diubah Admin tanpa mengubah kode,
 * mis. batas submit 7 hari. Nilai disimpan di cache agar tidak query tiap kali dibaca.
 */
class Pengaturan extends Model
{
    use CatatRiwayat;

    protected $table = 'pengaturan';

    protected $fillable = ['kunci', 'nilai', 'keterangan'];

    private const CACHE_KEY = 'simbulan.pengaturan';

    /** Nilai bawaan + keterangan. Kunci baru cukup ditambahkan di sini. */
    public const BAWAAN = [
        'batas_submit_hari' => ['7', 'Batas submit = tanggal verifikasi + N hari (udang USA dengan LHU).'],
        'ambang_volume_kg' => ['500000', 'Volume di atas angka ini (kg) memunculkan peringatan.'],
        'prefix_noref' => ['04.0-S', 'Awalan nomor referensi HC, mis. 04.0-S-12345-2026.'],
        'kode_seri_uk' => ['04', 'Kode UPT pada nomor seri UK, mis. UK + 26 + 04 + 0001.'],
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE_KEY));
        static::deleted(fn () => Cache::forget(self::CACHE_KEY));
    }

    /** Baca nilai: Pengaturan::nilai('batas_submit_hari'). */
    public static function nilai(string $kunci): ?string
    {
        $semua = Cache::rememberForever(self::CACHE_KEY, fn () => self::query()->pluck('nilai', 'kunci')->all());

        return $semua[$kunci] ?? (self::BAWAAN[$kunci][0] ?? null);
    }

    public static function angka(string $kunci): int
    {
        return (int) self::nilai($kunci);
    }

    public static function simpan(string $kunci, ?string $nilai): void
    {
        self::query()->updateOrCreate(
            ['kunci' => $kunci],
            ['nilai' => $nilai, 'keterangan' => self::BAWAAN[$kunci][1] ?? null],
        );
    }

    /** Isi kunci yang belum ada dengan nilai bawaan (dipakai seeder). */
    public static function isiBawaan(): void
    {
        foreach (self::BAWAAN as $kunci => [$nilai, $keterangan]) {
            self::query()->firstOrCreate(['kunci' => $kunci], ['nilai' => $nilai, 'keterangan' => $keterangan]);
        }
    }
}
