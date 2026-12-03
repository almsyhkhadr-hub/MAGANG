<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Master data yang sudah dipakai permohonan tidak boleh dihapus (database juga menolaknya
 * lewat foreign key). Daripada error, Admin diberi pesan dan disarankan menonaktifkan.
 */
trait CekPemakaian
{
    /** @return array<string, callable(): Builder|Relation> */
    abstract protected function pemakaian(): array;

    /** Nama tempat data ini dipakai, atau null jika belum dipakai di mana pun. */
    public function dipakaiDi(): ?string
    {
        foreach ($this->pemakaian() as $tempat => $query) {
            if ($query()->exists()) {
                return $tempat;
            }
        }

        return null;
    }
}
