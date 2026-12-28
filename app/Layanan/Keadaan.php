<?php

namespace App\Layanan;

use App\Models\Obrolan;
use App\Models\Perangkat;
use Illuminate\Support\Facades\DB;

/** Keadaan layanan secara keseluruhan: online, tutup darurat, penuh, dan pemakaian. */
class Keadaan
{
    public static function online(): int
    {
        return Perangkat::where('hidup_pada', '>=', now()->subSeconds(45))->count();
    }

    public static function tutup(): bool
    {
        return DB::table('pengaturan')->where('kunci', 'tutup')->value('nilai') === '1';
    }

    public static function aturTutup(bool $tutup): void
    {
        DB::table('pengaturan')->updateOrInsert(['kunci' => 'tutup'], ['nilai' => $tutup ? '1' : '0']);
    }

    public static function teleponBerjalan(): int
    {
        return Obrolan::berjalan()->where('mode', 'telepon')->count();
    }

    public static function penuh(): bool
    {
        return self::teleponBerjalan() >= config('takkenal.maks_telepon')
            || self::gbBulanIni() >= config('takkenal.kuota_gb') * config('takkenal.berhenti_persen') / 100;
    }

    public static function catatDetik(int $detik): void
    {
        $tanggal = now()->toDateString();
        DB::table('pemakaian_harian')->insertOrIgnore(['tanggal' => $tanggal, 'detik' => 0]);
        DB::table('pemakaian_harian')->where('tanggal', $tanggal)->increment('detik', $detik);
    }

    /** Perkiraan dari lama telepon, bukan hasil ukur jaringan. */
    public static function gb(int $detik): float
    {
        return round($detik / 3600 * config('takkenal.mb_per_jam') / 1000, 1);
    }

    public static function gbBulanIni(): float
    {
        return self::gb((int) DB::table('pemakaian_harian')->where('tanggal', '>=', now()->startOfMonth()->toDateString())->sum('detik'));
    }

    public static function gbHariIni(): float
    {
        return self::gb((int) DB::table('pemakaian_harian')->where('tanggal', now()->toDateString())->value('detik'));
    }
}
