<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Antrean extends Model
{
    protected $table = 'antrean';

    protected $guarded = [];

    public $timestamps = false;

    protected $casts = ['minat' => 'array', 'prioritas' => 'boolean', 'masuk_pada' => 'datetime'];

    public function perangkat(): BelongsTo
    {
        return $this->belongsTo(Perangkat::class);
    }
}
