<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu sambungan antara dua perangkat, telepon atau chat. Isi pesannya tidak disimpan. */
class Obrolan extends Model
{
    protected $table = 'obrolan';

    protected $guarded = [];

    protected $casts = ['tersambung_pada' => 'datetime', 'selesai_pada' => 'datetime'];

    public function a(): BelongsTo
    {
        return $this->belongsTo(Perangkat::class, 'a_id');
    }

    public function b(): BelongsTo
    {
        return $this->belongsTo(Perangkat::class, 'b_id');
    }

    public function scopeBerjalan(Builder $q): void
    {
        $q->whereNull('selesai_pada');
    }

    public function scopeMilik(Builder $q, Perangkat $p): void
    {
        $q->where(fn (Builder $w) => $w->where('a_id', $p->id)->orWhere('b_id', $p->id));
    }

    public function berisi(Perangkat $p): bool
    {
        return $p->id === $this->a_id || $p->id === $this->b_id;
    }

    public function lawan(Perangkat $p): Perangkat
    {
        return $p->id === $this->a_id ? $this->b : $this->a;
    }

    public function samaranLawan(Perangkat $p): string
    {
        return $p->id === $this->a_id ? $this->samaran_b : $this->samaran_a;
    }
}
