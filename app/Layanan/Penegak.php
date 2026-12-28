<?php

namespace App\Layanan;

use App\Events\KePerangkat;
use App\Models\Blokir;
use App\Models\Laporan;
use App\Models\Obrolan;
use App\Models\Perangkat;
use App\Models\Sanksi;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Blokir, laporan, dan sanksi. */
class Penegak
{
    public function __construct(private Pemasang $pemasang) {}

    public function blokir(Perangkat $pemblokir, Obrolan $o): Blokir
    {
        $this->pemasang->akhiri($o, 'tutup', $pemblokir);

        return Blokir::firstOrCreate(
            ['pemblokir_id' => $pemblokir->id, 'diblokir_id' => $o->lawan($pemblokir)->id],
            ['samaran' => $o->samaranLawan($pemblokir)],
        );
    }

    /**
     * @param  array<int, array{0:string,1:string}>  $chat
     * @param  UploadedFile[]  $klip
     */
    public function lapor(Perangkat $pelapor, Obrolan $o, string $alasan, array $chat = [], array $klip = []): Laporan
    {
        $this->blokir($pelapor, $o);
        $terlapor = $o->lawan($pelapor);

        $ada = Laporan::where('obrolan_id', $o->id)->where('pelapor_id', $pelapor->id)->first();
        if ($ada) {
            return $ada;
        }

        $laporan = Laporan::create([
            'obrolan_id' => $o->id,
            'pelapor_id' => $pelapor->id,
            'terlapor_id' => $terlapor->id,
            'alasan' => $alasan,
            'mode' => $o->mode,
            'prioritas' => Laporan::ALASAN[$alasan],
            'isi_chat' => $chat ?: null,
            'klip' => $this->simpanKlip($klip) ?: null,
        ]);

        if ($alasan === 'Terdengar di bawah umur'
            || $this->jumlahPelapor($terlapor) >= config('takkenal.tahan_jumlah_pelapor')) {
            $this->tahan($terlapor, $alasan === 'Terdengar di bawah umur' ? $alasan : 'Beberapa laporan', $laporan);
        }

        return $laporan;
    }

    public function tahan(Perangkat $p, string $alasan, ?Laporan $laporan = null): void
    {
        if ($p->sanksiAktif()) {
            return;
        }
        $this->kenai($p, 'tahan', $alasan, null, $laporan);
    }

    public function putuskan(Laporan $laporan, string $putusan): void
    {
        DB::transaction(function () use ($laporan, $putusan) {
            $laporan->update(['putusan' => $putusan, 'diputus_pada' => now()]);
            $p = $laporan->terlapor;

            if ($putusan === 'Tolak laporan' || $putusan === 'Peringatan') {
                // Tahanan dilepas kalau tidak ada lagi laporan berat yang menunggu.
                if ($p->status === 'ditahan' && ! $p->laporanMasuk()->whereNull('putusan')->where('prioritas', 1)->exists()) {
                    $this->cabut($p);
                }
                if ($putusan === 'Peringatan') {
                    $p->sanksi()->create(['jenis' => 'peringatan', 'alasan' => $laporan->alasan, 'laporan_id' => $laporan->id]);
                }

                return;
            }

            $hari = $putusan === 'Keluarkan' ? null : (int) preg_replace('/\D/', '', $putusan);
            $this->kenai($p, $hari ? 'tangguhkan' : 'keluarkan', $laporan->alasan, $hari, $laporan);
        });
    }

    public function cabut(Perangkat $p): void
    {
        $p->sanksi()->whereNull('dicabut_pada')->where('jenis', '!=', 'peringatan')->update(['dicabut_pada' => now()]);
        $p->update(['status' => 'aktif', 'sampai' => null]);
    }

    private function kenai(Perangkat $p, string $jenis, string $alasan, ?int $hari, ?Laporan $laporan): void
    {
        // Sanksi baru menggantikan yang lama.
        $p->sanksi()->whereNull('dicabut_pada')->where('jenis', '!=', 'peringatan')->update(['dicabut_pada' => now()]);

        $sampai = $hari ? now()->addDays($hari) : null;
        Sanksi::create([
            'perangkat_id' => $p->id,
            'laporan_id' => $laporan?->id,
            'jenis' => $jenis,
            'sampai' => $sampai,
            'alasan' => $alasan,
        ]);
        $p->update([
            'status' => ['tahan' => 'ditahan', 'tangguhkan' => 'ditangguhkan', 'keluarkan' => 'dikeluarkan'][$jenis],
            'sampai' => $sampai,
        ]);

        $this->pemasang->keluar($p, 'sanksi');
        KePerangkat::kirim($p, 'sanksi');
    }

    /** Pelapor berbeda dalam 24 jam. Pelapor yang laporannya lebih sering ditolak tidak dihitung. */
    private function jumlahPelapor(Perangkat $terlapor): int
    {
        return $terlapor->laporanMasuk()
            ->where('created_at', '>=', now()->subDay())
            ->distinct()->pluck('pelapor_id')
            ->reject(function ($id) {
                $putus = Laporan::where('pelapor_id', $id)->whereNotNull('putusan')->pluck('putusan');
                $ditolak = $putus->filter(fn ($x) => $x === 'Tolak laporan')->count();

                return $ditolak >= 3 && $ditolak > $putus->count() - $ditolak;
            })
            ->count();
    }

    /** Klip disimpan terenkripsi, hanya bisa dibuka lewat halaman admin. */
    private function simpanKlip(array $klip): array
    {
        $jalur = [];
        foreach ($klip as $berkas) {
            $nama = 'klip/'.Str::uuid().'.'.($berkas->getMimeType() && str_contains($berkas->getMimeType(), 'mp4') ? 'mp4' : 'webm');
            Storage::disk('local')->put($nama, Crypt::encryptString(base64_encode($berkas->get())));
            $jalur[] = $nama;
        }

        return $jalur;
    }
}
