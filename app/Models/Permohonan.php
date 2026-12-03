<?php

namespace App\Models;

use App\Enums\StatusCesium;
use App\Enums\StatusCetak;
use App\Enums\StatusDokumen;
use App\Enums\StatusHcDicetak;
use App\Enums\StatusPnbp;
use App\Enums\StatusSeriUk;
use App\Enums\StatusVerifikasi;
use App\Enums\Tahap;
use App\Models\Concerns\CatatRiwayat;
use App\Support\Teks;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Models\Activity;

/**
 * Satu permohonan SMKHP/HC (satu baris di sheet bulanan).
 *
 * Kolom turunan (status dokumen, status cetak "Belum", batas submit, dst.) TIDAK diisi
 * dari form: dihitung ulang setiap kali disimpan di event `saving`, meniru rumus Excel.
 */
class Permohonan extends Model
{
    use CatatRiwayat, HasFactory, SoftDeletes;

    protected $table = 'permohonan';

    protected $fillable = [
        'periode',
        // Input 1
        'tanggal_permohonan', 'nomor_aju', 'upi_id', 'negara_id', 'tanggal_keberangkatan', 'verifikator_id',
        // Verifikasi + udang USA
        'tanggal_verifikasi', 'status_verifikasi', 'terkait_udang_usa', 'lhu_id', 'nomor_po', 'nomor_kontainer', 'catatan_draft',
        // Scanning
        'status_cek_cesium', 'keterangan_scanning',
        // Input 2
        'pelabuhan_id', 'produk', 'volume_netto_kg', 'nilai_rp',
        // Input 3
        'status_cetak', 'nomor_referensi_hc', 'tahun_referensi',
        // Input 5
        'kode_blanko_id', 'nomor_seri_hc', 'tanggal_ambil_blanko',
        // Cetak
        'tanggal_terbit_smkhp', 'tanggal_cetak_smkhp', 'pphc_id', 'status_hc_dicetak',
        // PNBP
        'status_pnbp',
        // Penyerahan
        'tanggal_coa', 'penandatangan_coa_id', 'tanggal_ambil_hc',
        // Arsip
        'tanggal_arsip', 'kode_arsip_id', 'box_arsip_id', 'keterangan_arsip',
    ];

    /** Tahap yang sedang disimpan; dipakai sebagai keterangan di riwayat. Bukan kolom database. */
    public ?Tahap $tahapDisimpan = null;

    protected function casts(): array
    {
        $casts = [
            'periode' => 'date',
            'status_dokumen' => StatusDokumen::class,
            'status_verifikasi' => StatusVerifikasi::class,
            'status_cek_cesium' => StatusCesium::class,
            'status_cetak' => StatusCetak::class,
            'status_hc_dicetak' => StatusHcDicetak::class,
            'status_pnbp' => StatusPnbp::class,
            'terkait_udang_usa' => 'boolean',
            'volume_netto_kg' => 'decimal:2',
            'nilai_rp' => 'decimal:2',
            'tahun_aju' => 'integer',
            'tahun_referensi' => 'integer',
        ];
        foreach (['tanggal_permohonan', 'tanggal_keberangkatan', 'tanggal_verifikasi', 'batas_submit', 'tanggal_ambil_blanko',
            'tanggal_terbit_smkhp', 'tanggal_cetak_smkhp', 'tanggal_coa', 'tanggal_ambil_hc', 'tanggal_arsip'] as $kolom) {
            $casts[$kolom] = 'date';
        }
        foreach (Tahap::cases() as $tahap) {
            $casts[$tahap->kolomPada()] = 'datetime';
        }

        return $casts;
    }

    protected static function booted(): void
    {
        static::saving(function (Permohonan $p): void {
            $p->rapikanIsian();
            $p->hitungTurunan();
        });
    }

    // ------------------------------------------------------------------ aturan otomatis

    private function rapikanIsian(): void
    {
        $angkaSaja = fn (?string $v, int $panjang) => blank($v) ? null
            : str_pad(preg_replace('/\D/', '', $v), $panjang, '0', STR_PAD_LEFT);

        $this->nomor_aju = $angkaSaja($this->nomor_aju, 5);            // "9801" → "09801"
        $this->nomor_referensi_hc = $angkaSaja($this->nomor_referensi_hc, 5);
        $this->nomor_seri_hc = blank($this->nomor_seri_hc) ? null : preg_replace('/\D/', '', $this->nomor_seri_hc);
        $this->nomor_po = ($po = Teks::rapikan($this->nomor_po)) ? mb_strtoupper($po) : null;
        $this->nomor_kontainer = ($k = Teks::rapikan($this->nomor_kontainer)) ? mb_strtoupper($k) : null;
        $this->produk = Teks::rapikan($this->produk);

        if ($this->tanggal_permohonan) {
            $this->tahun_aju = $this->tanggal_permohonan->year;
        }
        if ($this->nomor_referensi_hc === null) {
            $this->tahun_referensi = null;
        }
    }

    /** Meniru rumus Excel (lihat RENCANA.md §5). */
    private function hitungTurunan(): void
    {
        $this->hitungPeriode();

        $ok = $this->status_verifikasi === StatusVerifikasi::Ok;

        // Data udang USA hanya berlaku jika dicentang.
        if (! $this->terkait_udang_usa) {
            $this->lhu_id = $this->nomor_po = $this->nomor_kontainer = $this->catatan_draft = null;
        }
        $lhuTerisi = $this->terkait_udang_usa && $this->lhu_id !== null;

        // Kolom S: batas submit = tgl verifikasi + N hari, jika OK dan LHU terisi.
        // Disimpan (bukan dihitung saat tampil) supaya perubahan pengaturan tidak mengubah data lama.
        if ($ok && $lhuTerisi && $this->tanggal_verifikasi) {
            if ($this->batas_submit === null || $this->isDirty(['tanggal_verifikasi', 'lhu_id', 'status_verifikasi', 'terkait_udang_usa'])) {
                $this->batas_submit = $this->tanggal_verifikasi->copy()->addDays(Pengaturan::angka('batas_submit_hari'));
            }
        } else {
            $this->batas_submit = null;
        }

        // Kolom Q: cek Cesium "Belum Dicek" jika OK dan LHU terisi.
        if ($ok && $lhuTerisi) {
            $this->status_cek_cesium ??= StatusCesium::BelumDicek;
        } elseif ($this->status_cek_cesium === StatusCesium::BelumDicek) {
            $this->status_cek_cesium = null;
        }

        // Kolom Y: status cetak "Belum" begitu status verifikasi OK.
        if ($ok) {
            $this->status_cetak ??= StatusCetak::Belum;
        } elseif ($this->status_cetak === StatusCetak::Belum) {
            $this->status_cetak = null;
        }

        // Kolom AN: status HC dicetak "Belum" begitu Siap Cetak.
        if ($this->status_cetak === StatusCetak::SiapCetak) {
            $this->status_hc_dicetak ??= StatusHcDicetak::Belum;
        } elseif ($this->status_hc_dicetak === StatusHcDicetak::Belum) {
            $this->status_hc_dicetak = null;
        }

        // Kolom AP: PNBP "Belum Terbayar" begitu HC Sudah Tercetak.
        if ($this->status_hc_dicetak === StatusHcDicetak::SudahTercetak) {
            $this->status_pnbp ??= StatusPnbp::BelumTerbayar;
        } elseif ($this->status_pnbp === StatusPnbp::BelumTerbayar) {
            $this->status_pnbp = null;
        }

        // Kolom A: status dokumen.
        $this->status_dokumen = StatusDokumen::hitung($this);
    }

    /**
     * Periode = bulan laporan. Default ikut bulan tanggal permohonan; jika sudah diubah manual
     * (berbeda dari bulan tanggal permohonan), mengubah tanggal tidak menggeser periode.
     */
    private function hitungPeriode(): void
    {
        if (! $this->tanggal_permohonan) {
            return;
        }
        $bulanTanggal = $this->tanggal_permohonan->copy()->startOfMonth();

        $ikutTanggal = $this->periode === null;
        if (! $ikutTanggal && $this->isDirty('tanggal_permohonan') && ! $this->isDirty('periode')) {
            $tanggalLama = $this->getOriginal('tanggal_permohonan');
            $ikutTanggal = $tanggalLama === null || $this->periode->equalTo(Carbon::parse($tanggalLama)->startOfMonth());
        }

        $this->periode = $ikutTanggal ? $bulanTanggal : $this->periode->copy()->startOfMonth();
    }

    // ------------------------------------------------------------------ riwayat

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('permohonan')
            ->logOnly([...$this->fillable, 'status_dokumen', 'batas_submit'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function tapActivity(Activity $activity, string $eventName): void
    {
        if ($this->tahapDisimpan !== null) {
            $activity->description = $this->tahapDisimpan->label();
        }
    }

    // ------------------------------------------------------------------ tampilan

    /** No. referensi HC lengkap, mis. "04.0-S-12431-2026". */
    public function getNorefLengkapAttribute(): ?string
    {
        if ($this->nomor_referensi_hc === null) {
            return null;
        }

        return Pengaturan::nilai('prefix_noref').'-'.$this->nomor_referensi_hc.'-'.$this->tahun_referensi;
    }

    /** Lewat batas submit dan belum Siap Cetak → ditandai merah di tabel. */
    public function getLewatBatasSubmitAttribute(): bool
    {
        return $this->batas_submit !== null
            && $this->status_cetak !== StatusCetak::SiapCetak
            && $this->batas_submit->lt(today());
    }

    public function input2Lengkap(): bool
    {
        return $this->pelabuhan_id && filled($this->produk) && $this->volume_netto_kg !== null && $this->nilai_rp !== null;
    }

    /** Nama petugas yang terakhir mengisi tahap: nama pegawai, atau nama akun jika belum ditautkan. */
    public function namaPetugas(Tahap $tahap): ?string
    {
        $user = $this->{$tahap->relasiOleh()};

        return $user ? ($user->pegawai?->nama ?? $user->name) : null;
    }

    // ------------------------------------------------------------------ scope

    public function scopeAntrian(Builder $query, Tahap $tahap, User $user, bool $hanyaMilikSaya = true): void
    {
        $tahap->antrian($query, $user, $hanyaMilikSaya);
    }

    // ------------------------------------------------------------------ relasi

    public function upi(): BelongsTo
    {
        return $this->belongsTo(Upi::class);
    }

    public function negara(): BelongsTo
    {
        return $this->belongsTo(Negara::class);
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'verifikator_id');
    }

    public function lhu(): BelongsTo
    {
        return $this->belongsTo(Lhu::class);
    }

    public function petugasScanning(): BelongsToMany
    {
        return $this->belongsToMany(Pegawai::class, 'permohonan_petugas_scanning');
    }

    public function pelabuhan(): BelongsTo
    {
        return $this->belongsTo(Pelabuhan::class);
    }

    public function kodeBlanko(): BelongsTo
    {
        return $this->belongsTo(KodeBlanko::class);
    }

    public function pphc(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pphc_id');
    }

    public function penandatanganCoa(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'penandatangan_coa_id');
    }

    public function kodeArsip(): BelongsTo
    {
        return $this->belongsTo(KodeBlanko::class, 'kode_arsip_id');
    }

    public function boxArsip(): BelongsTo
    {
        return $this->belongsTo(BoxArsip::class);
    }

    public function cetakUlang(): HasMany
    {
        return $this->hasMany(CetakUlang::class);
    }

    public function pengembalianDraft(): HasMany
    {
        return $this->hasMany(PengembalianDraft::class);
    }

    public function seriUk(): HasMany
    {
        return $this->hasMany(SeriUk::class);
    }

    /** Nomor seri UK yang masih berlaku (draft/final); yang batal diabaikan. */
    public function seriUkAktif(): ?SeriUk
    {
        return $this->seriUk()->where('status', '!=', StatusSeriUk::Batal)->first();
    }

    /** Seri UK hanya untuk tujuan United Kingdom. */
    public function keInggris(): bool
    {
        return $this->negara?->kode_iso2 === 'GB';
    }

    /**
     * Permohonan yang dihitung sebagai pemakaian LHU (keputusan 8c):
     * yang ditolak/batal/jangan proses tidak dihitung; yang belum diverifikasi tetap dihitung.
     */
    public function scopeTerhitungPemakaianLhu(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('status_verifikasi')
            ->orWhereNotIn('status_verifikasi', array_map(fn (StatusVerifikasi $s) => $s->value, StatusVerifikasi::berhenti())));
    }

    public function input1Oleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'input1_oleh');
    }

    public function verifikasiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verifikasi_oleh');
    }

    public function scanningOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scanning_oleh');
    }

    public function input2Oleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'input2_oleh');
    }

    public function input3Oleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'input3_oleh');
    }

    public function input5Oleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'input5_oleh');
    }

    public function cetakOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cetak_oleh');
    }

    public function pnbpOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pnbp_oleh');
    }

    public function penyerahanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penyerahan_oleh');
    }

    public function arsipOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'arsip_oleh');
    }
}
