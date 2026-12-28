<?php

namespace App\Http\Controllers;

use App\Layanan\Penegak;
use App\Models\Antrean;
use App\Models\Blokir;
use App\Models\Laporan;
use App\Models\Obrolan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\Rule;

/** Blokir, laporan, banding, dan hapus data. */
class KeamananController extends Controller
{
    public function __construct(private Penegak $penegak) {}

    public function daftarBlokir(Request $request): JsonResponse
    {
        return response()->json(
            Blokir::where('pemblokir_id', $this->aku($request)->id)->latest('id')->get()
                ->map(fn ($b) => ['id' => $b->id, 'nama' => $b->samaran, 'waktu' => $b->created_at->translatedFormat('j M, H.i')])
        );
    }

    public function blokir(Request $request): JsonResponse
    {
        $this->penegak->blokir($this->aku($request), $this->obrolan($request));

        return response()->json(['ok' => true]);
    }

    public function bukaBlokir(Request $request, int $id): JsonResponse
    {
        Blokir::where('pemblokir_id', $this->aku($request)->id)->whereKey($id)->delete();

        return response()->json(['ok' => true]);
    }

    public function lapor(Request $request): JsonResponse
    {
        $data = $request->validate([
            'alasan' => ['required', Rule::in(array_keys(Laporan::ALASAN))],
            'chat' => 'nullable|json|max:20000',
            'klip' => 'nullable|array|max:2',
            'klip.*' => 'file|max:2048|mimetypes:audio/webm,video/webm,audio/mp4,video/mp4,audio/ogg',
        ]);

        $chat = collect(json_decode($data['chat'] ?? '[]', true))
            ->filter(fn ($x) => is_array($x) && in_array($x[0] ?? null, ['aku', 'dia'], true) && is_string($x[1] ?? null))
            ->map(fn ($x) => [$x[0], mb_substr($x[1], 0, 500)])
            ->take(-30)->values()->all();

        $this->penegak->lapor(
            $this->aku($request),
            $this->obrolan($request),
            $data['alasan'],
            $chat,
            $request->file('klip', []),
        );

        return response()->json(['ok' => true]);
    }

    public function banding(Request $request): JsonResponse
    {
        $data = $request->validate(['teks' => 'required|string|min:10|max:500']);
        $sanksi = $this->aku($request)->sanksiAktif();
        abort_unless($sanksi && $sanksi->jenis !== 'tahan', 422, 'Tidak ada sanksi yang bisa dibanding.');
        abort_if($sanksi->banding, 422, 'Banding hanya bisa sekali.');
        $sanksi->banding()->create(['teks' => $data['teks']]);

        return response()->json(['ok' => true]);
    }

    /** Sanksi dan laporan tidak ikut terhapus, supaya "hapus data" tidak jadi jalan menghindar. */
    public function hapus(Request $request): JsonResponse
    {
        $p = $this->aku($request);
        Antrean::where('perangkat_id', $p->id)->delete();
        Blokir::where('pemblokir_id', $p->id)->delete();

        if (! $p->sanksi()->exists() && ! $p->laporanMasuk()->exists() && ! $p->laporanDibuat()->exists()
            && ! Obrolan::berjalan()->milik($p)->exists()) {
            $p->delete();
            Cookie::queue(Cookie::forget('tk'));
        }

        return response()->json(['ok' => true]);
    }

    private function obrolan(Request $request): Obrolan
    {
        $request->validate(['id' => 'required|uuid']);

        return Obrolan::with(['a', 'b'])->milik($this->aku($request))->where('uuid', $request->input('id'))->firstOrFail();
    }
}
