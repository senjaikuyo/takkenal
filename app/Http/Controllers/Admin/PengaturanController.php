<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Layanan\Keadaan;
use App\Layanan\Pemasang;
use App\Models\Antrean;
use App\Models\CatatanAdmin;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function __construct(private Pemasang $pemasang) {}

    public function pemakaian(): View
    {
        $kuota = config('takkenal.kuota_gb');

        return view('admin.pemakaian', [
            'online' => Keadaan::online(),
            'berjalan' => Keadaan::teleponBerjalan(),
            'mencari' => Antrean::count(),
            'tutup' => Keadaan::tutup(),
            'gb' => Keadaan::gbBulanIni(),
            'gbHariIni' => Keadaan::gbHariIni(),
            'kuota' => $kuota,
            'berhenti' => (int) round($kuota * config('takkenal.berhenti_persen') / 100),
        ]);
    }

    public function index(?string $halaman = null): View
    {
        return view('admin.pengaturan', [
            'halaman' => $halaman ?? 'catatan',
            'buka' => $halaman !== null,
            'tutup' => Keadaan::tutup(),
            'berjalan' => Keadaan::teleponBerjalan(),
            'catatan' => CatatanAdmin::latest('id')->limit(100)->get(),
        ]);
    }

    public function tutup(): RedirectResponse
    {
        Keadaan::aturTutup(true);
        $this->pemasang->tutupSemua();
        CatatanAdmin::catat('Tutup semua');

        return redirect()->route('admin.pengaturan', 'tutup')->with('pesan', 'Layanan ditutup');
    }

    public function bukaLagi(): RedirectResponse
    {
        Keadaan::aturTutup(false);
        CatatanAdmin::catat('Buka lagi layanan');

        return redirect()->route('admin.pengaturan', 'tutup')->with('pesan', 'Layanan dibuka lagi');
    }
}
