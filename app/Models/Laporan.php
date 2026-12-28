<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Laporan extends Model
{
    /** Alasan => prioritas tinjauan (1 paling dulu). */
    public const ALASAN = [
        'Terdengar di bawah umur' => 1,
        'Mengancam atau memeras' => 1,
        'Melecehkan' => 2,
        'Kasar atau menghina' => 3,
        'Jualan atau penipuan' => 3,
        'Lainnya' => 3,
    ];

    public const PUTUSAN = [
        'Tolak laporan',
        'Peringatan',
        'Tangguhkan 1 hari',
        'Tangguhkan 7 hari',
        'Tangguhkan 30 hari',
        'Keluarkan',
    ];

    protected $table = 'laporan';

    protected $guarded = [];

    protected $casts = ['isi_chat' => 'encrypted:array', 'klip' => 'array', 'diputus_pada' => 'datetime'];

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(Perangkat::class, 'pelapor_id');
    }

    public function terlapor(): BelongsTo
    {
        return $this->belongsTo(Perangkat::class, 'terlapor_id');
    }

    public function scopeMenunggu(Builder $q): void
    {
        $q->whereNull('putusan')->orderBy('prioritas')->orderBy('id');
    }
}
