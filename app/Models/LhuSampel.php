<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LhuSampel extends Model
{
    protected $table = 'lhu_sampel';

    protected $fillable = ['lhu_id', 'kode_sampel'];

    public function lhu(): BelongsTo
    {
        return $this->belongsTo(Lhu::class);
    }
}
