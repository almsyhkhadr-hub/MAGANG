<?php

namespace App\Models;

use App\Enums\JenisJadwal;
use App\Models\Concerns\CatatRiwayat;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Satu slot jadwal: tanggal + jenis (verifikator/PPHC) + urutan + pegawai. */
class JadwalHarian extends Model
{
    use CatatRiwayat;

    protected $table = 'jadwal_harian';

    protected $fillable = ['tanggal', 'jenis', 'urutan', 'pegawai_id'];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'jenis' => JenisJadwal::class, 'urutan' => 'integer'];
    }

    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class);
    }

    /**
     * ID pegawai terjadwal pada tanggal tertentu, urut sesuai slot.
     *
     * @return list<int>
     */
    public static function pegawaiPada(Carbon|string $tanggal, JenisJadwal $jenis): array
    {
        return self::query()
            ->whereDate('tanggal', $tanggal)
            ->where('jenis', $jenis)
            ->orderBy('urutan')
            ->pluck('pegawai_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /** @return list<int> */
    public static function hariIni(JenisJadwal $jenis): array
    {
        return self::pegawaiPada(today(), $jenis);
    }

    /**
     * Ganti seluruh jadwal satu tanggal. Slot kosong dilewati; urutan dirapatkan (1, 2, 3, …).
     *
     * @param  array<string, list<int|string|null>>  $isi  ['verifikator' => [id, id, …], 'pphc' => [...]]
     */
    public static function simpanTanggal(Carbon|string $tanggal, array $isi): void
    {
        $tanggal = Carbon::parse($tanggal)->toDateString();

        DB::transaction(function () use ($tanggal, $isi): void {
            foreach (JenisJadwal::cases() as $jenis) {
                // Hapus satu per satu (bukan query massal) agar tercatat di log aktivitas.
                self::query()->whereDate('tanggal', $tanggal)->where('jenis', $jenis)->get()->each->delete();

                $ids = collect($isi[$jenis->value] ?? [])->filter()->map(fn ($id) => (int) $id)->unique()->values();
                foreach ($ids as $i => $pegawaiId) {
                    self::query()->create([
                        'tanggal' => $tanggal, 'jenis' => $jenis, 'urutan' => $i + 1, 'pegawai_id' => $pegawaiId,
                    ]);
                }
            }
        });
    }
}
