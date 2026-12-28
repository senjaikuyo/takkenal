<?php

namespace App\Http\Controllers;

use App\Events\KePerangkat;
use App\Layanan\Keadaan;
use App\Layanan\Pemasang;
use App\Models\Antrean;
use App\Models\Obrolan;
use App\Models\Perangkat;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/** Depan, antrean, dan tanda hidup. */
class PublikController extends Controller
{
    public function __construct(private Pemasang $pemasang) {}

    public function status(Request $request): JsonResponse
    {
        $p = $this->aku($request);

        return response()->json([
            'kanal' => $p->kode,
            'online' => Keadaan::online(),
            'tutup' => Keadaan::tutup(),
            'sanksi' => $this->sanksi($p),
        ]);
    }

    public function mulai(Request $request): JsonResponse
    {
        $data = $request->validate([
            'mode' => 'required|in:telepon,chat',
            'minat' => 'present|array|max:3',
            'minat.*' => 'string|max:20',
            'setuju' => 'accepted',
            'tab' => 'required|string|max:40',
            'dari' => 'nullable|uuid',
        ]);
        $p = $this->aku($request);

        if ($sanksi = $this->sanksi($p)) {
            return response()->json(['sanksi' => $sanksi], 423);
        }
        if (Keadaan::tutup()) {
            return response()->json(['halaman' => 'rawat'], 503);
        }
        if ($data['mode'] === 'telepon' && Keadaan::penuh()) {
            return response()->json(['halaman' => 'penuh'], 503);
        }

        $kunci = 'mulai:'.$p->id;
        if (RateLimiter::tooManyAttempts($kunci, config('takkenal.mulai_per_menit'))) {
            return response()->json(['tunggu' => RateLimiter::availableIn($kunci)], 429);
        }
        RateLimiter::hit($kunci, 60);

        if (! $p->setuju_pada) {
            $p->forceFill(['setuju_pada' => now()])->save();
        }

        // Didahulukan hanya kalau sambungan sebelumnya benar-benar gagal sebelum tersambung.
        $dariGagal = isset($data['dari']) && Obrolan::milik($p)->where('uuid', $data['dari'])
            ->whereNull('tersambung_pada')->whereNotNull('selesai_pada')->exists();

        $minat = collect($data['minat'])->map(fn ($m) => mb_strtolower(trim($m)))->filter()->unique()->values()->all();
        // Tab lain milik perangkat ini diberi tahu supaya berhenti.
        KePerangkat::kirim($p, 'tab_baru', ['tab' => $data['tab']]);
        $o = $this->pemasang->masuk($p, $data['mode'], $minat, $data['tab'], $dariGagal);

        return response()->json(['obrolan' => $o ? $this->pemasang->kabar($o, $p) : null]);
    }

    public function batal(Request $request): JsonResponse
    {
        Antrean::where('perangkat_id', $this->aku($request)->id)->delete();

        return response()->json(['ok' => true]);
    }

    /** Tanda hidup. Sekaligus mencoba memasangkan, dan menyusulkan keadaan kalau pesan WebSocket terlewat. */
    public function denyut(Request $request): JsonResponse
    {
        $p = $this->aku($request);
        $antre = Antrean::where('perangkat_id', $p->id)->exists();
        if ($antre) {
            $this->pemasang->coba($p);
        }
        $o = Obrolan::berjalan()->milik($p)->with(['a', 'b'])->latest('id')->first();

        return response()->json([
            'online' => Keadaan::online(),
            'tutup' => Keadaan::tutup(),
            'sanksi' => $this->sanksi($p),
            'antre' => ! $o && Antrean::where('perangkat_id', $p->id)->exists(),
            'obrolan' => $o ? $this->pemasang->kabar($o, $p) : null,
        ]);
    }

    /** Dikirim saat tab ditutup. */
    public function keluar(Request $request): JsonResponse
    {
        $this->pemasang->keluar($this->aku($request), 'putus');

        return response()->json(['ok' => true]);
    }

    private function sanksi(Perangkat $p): ?array
    {
        $s = $p->sanksiAktif();
        if (! $s) {
            return null;
        }

        return [
            'judul' => $s->judul(),
            'jenis' => $s->jenis,
            'sampai' => $s->sampai?->translatedFormat('j M Y, H.i'),
            'alasan' => $s->alasan,
            'banding' => $s->banding ? ($s->banding->putusan ?? 'ditinjau') : null,
        ];
    }
}
