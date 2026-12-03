<?php

namespace App\Rules;

use App\Support\Teks;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;

/**
 * Menolak nama yang sudah ada walaupun beda huruf besar/kecil atau beda spasi,
 * mis. "PT.  Java Fish" dianggap sama dengan "pt. java fish".
 * Model harus punya kolom `nama_kunci` (lihat Upi, Pegawai).
 */
class NamaUnik implements ValidationRule
{
    /** @param  class-string<Model>  $model */
    public function __construct(
        private string $model,
        private mixed $abaikanId = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $ada = $this->model::query()
            ->where('nama_kunci', Teks::kunci((string) $value))
            ->when($this->abaikanId, fn ($q) => $q->whereKeyNot($this->abaikanId))
            ->value('nama');

        if ($ada !== null) {
            $fail("Sudah ada data dengan nama yang sama: \"{$ada}\".");
        }
    }
}
