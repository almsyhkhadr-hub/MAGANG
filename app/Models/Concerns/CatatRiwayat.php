<?php

namespace App\Models\Concerns;

use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Pasang di model yang perubahannya perlu dicatat (siapa mengubah apa, kapan).
 * Hanya kolom $fillable yang berubah yang dicatat; penyimpanan tanpa perubahan diabaikan.
 */
trait CatatRiwayat
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName($this->getTable())
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }
}
