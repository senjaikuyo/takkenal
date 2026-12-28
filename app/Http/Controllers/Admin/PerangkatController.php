<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Layanan\Penegak;
use App\Models\CatatanAdmin;
use App\Models\Perangkat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PerangkatController extends Controller
{
    public function __construct(private Penegak $penegak) {}

    public function index(Request $request): View
    {
        return $this->tampil($request);
    }

    public function detail(Request $request, Perangkat $perangkat): View
    {
        return $this->tampil($request, $perangkat);
    }

    public function tahan(Perangkat $perangkat): RedirectResponse
    {
        $this->penegak->tahan($perangkat, 'Ditahan admin');
        CatatanAdmin::catat('Tahan '.$perangkat->kode);

        return back()->with('pesan', $perangkat->kode.' ditahan');
    }

    public function cabut(Perangkat $perangkat): RedirectResponse
    {
        CatatanAdmin::catat(($perangkat->status === 'ditahan' ? 'Lepas tahanan ' : 'Cabut sanksi ').$perangkat->kode);
        $this->penegak->cabut($perangkat);

        return back()->with('pesan', $perangkat->kode.' aktif lagi');
    }

    private function tampil(Request $request, ?Perangkat $perangkat = null): View
    {
        $cari = strtoupper(trim((string) $request->query('cari')));
        $saring = in_array($request->query('saring'), ['ditahan', 'disanksi'], true) ? $request->query('saring') : 'semua';

        $daftar = Perangkat::query()
            ->when($cari !== '', fn ($q) => $q->where('kode', 'like', '%'.addcslashes($cari, '%_\\').'%'))
            ->when($saring === 'ditahan', fn ($q) => $q->where('status', 'ditahan'))
            ->when($saring === 'disanksi', fn ($q) => $q->whereIn('status', ['ditangguhkan', 'dikeluarkan']))
            ->withCount('laporanMasuk')
            ->latest('hidup_pada')->limit(100)->get();

        $buka = $perangkat !== null;
        $perangkat ??= $daftar->first();

        return view('admin.perangkat', compact('daftar', 'perangkat', 'buka', 'cari', 'saring'));
    }
}
