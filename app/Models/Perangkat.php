<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** Pengguna tanpa akun: hanya ID acak yang disimpan di cookie perangkat. */
class Perangkat extends Authenticatable
{
    protected $table = 'perangkat';

    protected $guarded = [];

    protected $casts = [
        'sampai' => 'datetime',
        'setuju_pada' => 'datetime',
        'hidup_pada' => 'datetime',
    ];

    public function getRouteKeyName(): string
    {
        return 'kode';
    }

    public static function kodeBaru(): string
    {
        do {
            $kode = strtoupper(bin2hex(random_bytes(2)));
            if (static::where('kode', $kode)->exists()) {
                $kode = strtoupper(bin2hex(random_bytes(3)));
            }
        } while (static::where('kode', $kode)->exists());

        return $kode;
    }

    public function sanksi(): HasMany
    {
        return $this->hasMany(Sanksi::class);
    }

    public function laporanMasuk(): HasMany
    {
        return $this->hasMany(Laporan::class, 'terlapor_id');
    }

    public function laporanDibuat(): HasMany
    {
        return $this->hasMany(Laporan::class, 'pelapor_id');
    }

    /** Null kalau boleh memakai. Masa tangguhan yang sudah habis dicabut di sini. */
    public function sanksiAktif(): ?Sanksi
    {
        if ($this->status === 'aktif') {
            return null;
        }
        if ($this->status === 'ditangguhkan' && $this->sampai?->isPast()) {
            $this->update(['status' => 'aktif', 'sampai' => null]);

            return null;
        }

        return $this->sanksi()->whereNull('dicabut_pada')->where('jenis', '!=', 'peringatan')->latest('id')->first();
    }
}
