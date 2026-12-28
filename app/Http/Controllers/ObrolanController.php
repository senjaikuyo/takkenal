<?php

namespace App\Http\Controllers;

use App\Events\KePerangkat;
use App\Layanan\Ice;
use App\Layanan\Pemasang;
use App\Models\Obrolan;
use App\Models\Penilaian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Selama tersambung: sinyal suara, pesan chat (tidak disimpan), dan penutupan. */
class ObrolanController extends Controller
{
    public function __construct(private Pemasang $pemasang) {}

    public function sinyal(Request $request): JsonResponse
    {
        $data = $request->validate([
            'jenis' => 'required|in:offer,answer,candidate',
            'data' => 'required|string|max:20000',
        ]);
        $o = $this->obrolan($request);
        abort_unless($o->mode === 'telepon', 422);

        $bersih = Ice::saring($data['jenis'], $data['data']);
        if ($bersih !== null) {
            $this->teruskan($request, $o, 'sinyal', ['jenis' => $data['jenis'], 'data' => $bersih]);
        }

        return response()->json(['ok' => true]);
    }

    public function keadaan(Request $request): JsonResponse
    {
        $data = $request->validate(['bisu' => 'required|boolean', 'jeda' => 'required|boolean']);
        $this->teruskan($request, $this->obrolan($request), 'keadaan', [
            'bisu' => (bool) $data['bisu'],
            'jeda' => (bool) $data['jeda'],
        ]);

        return response()->json(['ok' => true]);
    }

    public function pesan(Request $request): JsonResponse
    {
        $data = $request->validate(['teks' => 'required|string|max:500']);
        $this->teruskan($request, $this->obrolan($request), 'pesan', ['teks' => $data['teks']]);

        return response()->json(['ok' => true]);
    }

    public function ketik(Request $request): JsonResponse
    {
        $data = $request->validate(['aktif' => 'required|boolean']);
        $this->teruskan($request, $this->obrolan($request), 'ketik', ['aktif' => (bool) $data['aktif']]);

        return response()->json(['ok' => true]);
    }

    /** Suara sudah mengalir di salah satu pihak. */
    public function tersambung(Request $request): JsonResponse
    {
        $o = $this->obrolan($request);
        if (! $o->tersambung_pada) {
            $o->update(['tersambung_pada' => now()]);
        }

        return response()->json(['ok' => true]);
    }

    public function akhiri(Request $request): JsonResponse
    {
        $data = $request->validate(['alasan' => 'required|in:tutup,berikutnya,gagal,batal,putus']);
        $o = $this->obrolan($request, harusBerjalan: false);
        $this->pemasang->akhiri($o, $data['alasan'], $this->aku($request));

        return response()->json(['ok' => true]);
    }

    public function nilai(Request $request): JsonResponse
    {
        $data = $request->validate(['nilai' => 'required|in:Enak,Biasa,Tidak nyaman']);
        $o = $this->obrolan($request, harusBerjalan: false);
        Penilaian::updateOrCreate(
            ['obrolan_id' => $o->id, 'perangkat_id' => $this->aku($request)->id],
            ['nilai' => $data['nilai']],
        );

        return response()->json(['ok' => true]);
    }

    /** Obrolan milik perangkat ini saja. */
    private function obrolan(Request $request, bool $harusBerjalan = true): Obrolan
    {
        $request->validate(['id' => 'required|uuid']);
        $o = Obrolan::with(['a', 'b'])->milik($this->aku($request))->where('uuid', $request->input('id'))->firstOrFail();
        abort_if($harusBerjalan && $o->selesai_pada, 410, 'Sudah berakhir.');

        return $o;
    }

    private function teruskan(Request $request, Obrolan $o, string $nama, array $data): void
    {
        KePerangkat::kirim($o->lawan($this->aku($request)), $nama, ['id' => $o->uuid] + $data);
    }
}
