<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Banding extends Model
{
    protected $table = 'banding';

    protected $guarded = [];

    protected $casts = ['diputus_pada' => 'datetime'];

    public function sanksi(): BelongsTo
    {
        return $this->belongsTo(Sanksi::class);
    }
}
