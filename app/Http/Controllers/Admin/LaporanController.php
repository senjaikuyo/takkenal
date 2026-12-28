<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Layanan\Penegak;
use App\Models\Banding;
use App\Models\CatatanAdmin;
use App\Models\Laporan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function __construct(private Penegak $penegak) {}

    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), ['banding', 'selesai'], true) ? $request->query('tab') : 'menunggu';

        return $this->tampil($tab);
    }

    public function detail(Laporan $laporan): View
    {
        return $this->tampil($laporan->putusan ? 'selesai' : 'menunggu', laporan: $laporan);
    }

    public function banding(Banding $banding): View
    {
        return $this->tampil('banding', banding: $banding);
    }

    public function putuskan(Request $request, Laporan $laporan): RedirectResponse
    {
        $data = $request->validate(['putusan' => ['required', Rule::in(Laporan::PUTUSAN)]]);
        abort_if($laporan->putusan, 409, 'Laporan ini sudah diputus.');

        $this->penegak->putuskan($laporan, $data['putusan']);
        CatatanAdmin::catat($data['putusan'].' untuk '.$laporan->terlapor->kode);

        return redirect()->route('admin.laporan')->with('pesan', 'Putusan disimpan');
    }

    public function putuskanBanding(Request $request, Banding $banding): RedirectResponse
    {
        $data = $request->validate(['putusan' => 'required|in:diterima,ditolak']);
        abort_if($banding->putusan, 409, 'Banding ini sudah diputus.');

        $banding->update(['putusan' => $data['putusan'], 'diputus_pada' => now()]);
        $p = $banding->sanksi->perangkat;
        if ($data['putusan'] === 'diterima') {
            $this->penegak->cabut($p);
        }
        CatatanAdmin::catat('Banding '.$p->kode.' '.$data['putusan']);

        return redirect()->route('admin.laporan', ['tab' => 'banding'])->with('pesan', 'Banding '.$data['putusan']);
    }

    public function klip(Laporan $laporan, int $n): Response
    {
        $jalur = $laporan->klip[$n] ?? null;
        abort_unless($jalur && Storage::disk('local')->exists($jalur), 404);

        $catatan = 'Membuka klip laporan #'.$laporan->id;
        if (! CatatanAdmin::where('tindakan', $catatan)->where('user_id', auth()->id())->where('created_at', '>=', now()->subMinutes(5))->exists()) {
            CatatanAdmin::catat($catatan);
        }

        return response(base64_decode(Crypt::decryptString(Storage::disk('local')->get($jalur))), 200, [
            'Content-Type' => str_ends_with($jalur, '.mp4') ? 'audio/mp4' : 'audio/webm',
            'Cache-Control' => 'no-store',
        ]);
    }

    private function tampil(string $tab, ?Laporan $laporan = null, ?Banding $banding = null): View
    {
        $buka = $laporan !== null || $banding !== null;

        if ($tab === 'banding') {
            $daftar = Banding::whereNull('putusan')->with('sanksi.perangkat')->oldest('id')->get();
            $banding ??= $daftar->first();
        } else {
            $daftar = $tab === 'selesai'
                ? Laporan::whereNotNull('putusan')->with('terlapor')->latest('diputus_pada')->limit(100)->get()
                : Laporan::menunggu()->with('terlapor')->get();
            $laporan ??= $daftar->first();
        }

        return view('admin.laporan', compact('tab', 'daftar', 'laporan', 'banding', 'buka'));
    }
}
