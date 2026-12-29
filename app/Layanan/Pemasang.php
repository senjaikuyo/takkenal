<?php

namespace App\Layanan;

use App\Events\KePerangkat;
use App\Models\Antrean;
use App\Models\Blokir;
use App\Models\Obrolan;
use App\Models\Perangkat;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Antrean dan pemasangan. Semua perubahan keadaan lewat satu kunci,
 * supaya satu orang tidak pernah mendapat dua pasangan.
 */
class Pemasang
{
    private const DEPAN = ['Payung', 'Kopi', 'Sepeda', 'Bintang', 'Roti', 'Hujan', 'Lampu', 'Awan', 'Jendela', 'Perahu', 'Angin', 'Daun', 'Kursi', 'Ombak'];

    private const BELAKANG = ['Biru', 'Sore', 'Tua', 'Laut', 'Bakar', 'Pagi', 'Jalan', 'Kecil', 'Hangat', 'Teduh', 'Hijau', 'Malam'];

    public function masuk(Perangkat $p, string $mode, array $minat, string $tab, bool $dariGagal = false): ?Obrolan
    {
        return $this->terkunci(function () use ($p, $mode, $minat, $tab, $dariGagal) {
            $this->akhiriMilik($p, 'berikutnya');
            Antrean::where('perangkat_id', $p->id)->delete();
            Antrean::create([
                'perangkat_id' => $p->id,
                'mode' => $mode,
                'minat' => $minat,
                'tab' => $tab,
                'prioritas' => $dariGagal,
                'masuk_pada' => now(),
            ]);

            return $this->cocokkan($p);
        });
    }

    public function coba(Perangkat $p): ?Obrolan
    {
        return $this->terkunci(fn () => $this->cocokkan($p));
    }

    /** Keluar dari antrean dan akhiri sambungan yang sedang berjalan. */
    public function keluar(Perangkat $p, string $alasan = 'tutup'): void
    {
        $this->terkunci(function () use ($p, $alasan) {
            Antrean::where('perangkat_id', $p->id)->delete();
            $this->akhiriMilik($p, $alasan);
        });
    }

    public function akhiri(Obrolan $o, string $alasan, ?Perangkat $oleh = null): void
    {
        $berubah = Obrolan::whereKey($o->id)->whereNull('selesai_pada')
            ->update(['selesai_pada' => now(), 'alasan' => $alasan]);
        if (! $berubah) {
            return;
        }

        if ($o->tersambung_pada) {
            Perangkat::whereIn('id', [$o->a_id, $o->b_id])->increment('jumlah_obrolan');
            if ($o->mode === 'telepon') {
                Keadaan::catatDetik((int) abs($o->tersambung_pada->diffInSeconds(now())));
            }
        }

        foreach ([$o->a, $o->b] as $x) {
            if (! $oleh || $x->id !== $oleh->id) {
                // Sengaja tidak menyebut siapa yang menutup.
                KePerangkat::kirim($x, 'berakhir', ['id' => $o->uuid, 'tersambung' => (bool) $o->tersambung_pada]);
            }
        }
    }

    /** Tutup darurat: semua antrean dikosongkan dan semua sambungan diputus. */
    public function tutupSemua(): void
    {
        $this->terkunci(function () {
            $menunggu = Antrean::with('perangkat')->get();
            Antrean::query()->delete();
            foreach ($menunggu as $q) {
                KePerangkat::kirim($q->perangkat, 'tutup_layanan');
            }
            foreach (Obrolan::berjalan()->with(['a', 'b'])->get() as $o) {
                $this->akhiri($o, 'tutup_layanan');
                KePerangkat::kirim($o->a, 'tutup_layanan');
                KePerangkat::kirim($o->b, 'tutup_layanan');
            }
        });
    }

    /** Isi pesan "ketemu" untuk salah satu pihak. */
    public function kabar(Obrolan $o, Perangkat $p): array
    {
        return [
            'id' => $o->uuid,
            'mode' => $o->mode,
            'samaran' => $o->samaranLawan($p),
            'peran' => $p->id === $o->a_id ? 'penawar' : 'penjawab',
            'minat' => $o->minat,
            'tab' => $p->id === $o->a_id ? $o->tab_a : $o->tab_b,
            'tersambung' => (bool) $o->tersambung_pada,
            'ice' => $o->mode === 'telepon' ? Ice::setelan() : null,
        ];
    }

    private function terkunci(Closure $kerja): mixed
    {
        return Cache::lock('takkenal:pasang', 10)->block(5, $kerja);
    }

    private function akhiriMilik(Perangkat $p, string $alasan): void
    {
        foreach (Obrolan::berjalan()->milik($p)->with(['a', 'b'])->get() as $o) {
            $this->akhiri($o, $alasan, $p);
        }
    }

    private function cocokkan(Perangkat $p): ?Obrolan
    {
        $this->buangBasi();

        $aku = Antrean::where('perangkat_id', $p->id)->first();
        if (! $aku || ($aku->mode === 'telepon' && Keadaan::penuh())) {
            return null;
        }

        $sama = fn (Antrean $c) => array_values(array_intersect($aku->minat, $c->minat));
        $lama = fn (Antrean $q) => $q->masuk_pada->lte(now()->subSeconds(config('takkenal.tunggu_minat')));
        $longgar = fn (Antrean $q) => $q->minat === [] || $lama($q);

        $calon = $this->calon($aku->mode, $this->dilewati($p));
        $lawan = $calon->first(fn ($c) => $sama($c) !== [])
            ?? ($longgar($aku) ? $calon->first($longgar) : null);

        // Sedang sepi, tidak ada orang baru sama sekali: lebih baik bertemu lagi daripada menunggu terus.
        if (! $lawan && $calon->isEmpty() && $lama($aku)) {
            $lawan = $this->calon($aku->mode, $this->dilewati($p, bolehUlang: true))->first($lama);
        }
        if (! $lawan) {
            return null;
        }

        [$samaranA, $samaranB] = $this->duaSamaran();
        // Yang menunggu lebih dulu jadi penawar.
        $o = Obrolan::create([
            'uuid' => (string) Str::uuid(),
            'mode' => $aku->mode,
            'a_id' => $lawan->perangkat_id,
            'b_id' => $p->id,
            'samaran_a' => $samaranA,
            'samaran_b' => $samaranB,
            'tab_a' => $lawan->tab,
            'tab_b' => $aku->tab,
            'minat' => $sama($lawan)[0] ?? null,
            'tersambung_pada' => $aku->mode === 'chat' ? now() : null,
        ]);
        Antrean::whereIn('perangkat_id', [$p->id, $lawan->perangkat_id])->delete();

        $o->load(['a', 'b']);
        KePerangkat::kirim($o->a, 'ketemu', $this->kabar($o, $o->a));
        KePerangkat::kirim($o->b, 'ketemu', $this->kabar($o, $o->b));

        return $o;
    }

    private function calon(string $mode, array $lewati): Collection
    {
        return Antrean::with('perangkat')
            ->where('mode', $mode)
            ->whereNotIn('perangkat_id', $lewati)
            ->whereHas('perangkat', fn ($q) => $q->where('status', 'aktif'))
            ->orderByDesc('prioritas')->orderBy('masuk_pada')->orderBy('id')
            ->limit(100)->get();
    }

    /** Yang diblokir selalu dilewati. $bolehUlang hanya melepas jeda 24 jam, bukan jeda semenit. */
    private function dilewati(Perangkat $p, bool $bolehUlang = false): array
    {
        $lewati = collect([$p->id])
            ->merge(Blokir::where('pemblokir_id', $p->id)->pluck('diblokir_id'))
            ->merge(Blokir::where('diblokir_id', $p->id)->pluck('pemblokir_id'));

        $jam = config('takkenal.jeda_bertemu_jam');
        if ($jam > 0) {
            Obrolan::milik($p)
                ->where(fn ($q) => $q
                    ->where('created_at', '>=', now()->subMinute())
                    ->when(! $bolehUlang, fn ($q) => $q->orWhere(
                        fn ($w) => $w->whereNotNull('tersambung_pada')->where('created_at', '>=', now()->subHours($jam)))))
                ->get(['a_id', 'b_id'])
                ->each(function ($o) use ($lewati) {
                    $lewati->push($o->a_id, $o->b_id);
                });
        }

        return $lewati->unique()->values()->all();
    }

    private function buangBasi(): void
    {
        $basi = fn ($q) => $q->where('hidup_pada', '<', now()->subSeconds(config('takkenal.batas_hidup')));

        Antrean::whereHas('perangkat', $basi)->delete();
        Obrolan::berjalan()
            ->where(fn ($w) => $w->whereHas('a', $basi)->orWhereHas('b', $basi))
            ->with(['a', 'b'])->get()
            ->each(fn (Obrolan $o) => $this->akhiri($o, 'putus'));
    }

    private function duaSamaran(): array
    {
        $acak = fn () => self::DEPAN[array_rand(self::DEPAN)].' '.self::BELAKANG[array_rand(self::BELAKANG)];
        $a = $acak();
        do {
            $b = $acak();
        } while ($b === $a);

        return [$a, $b];
    }
}
