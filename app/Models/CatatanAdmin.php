<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatatanAdmin extends Model
{
    protected $table = 'catatan_admin';

    protected $guarded = [];

    public static function catat(string $tindakan): void
    {
        static::create(['user_id' => auth('web')->id(), 'tindakan' => $tindakan]);
    }
}
