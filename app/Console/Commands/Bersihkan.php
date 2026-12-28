<?php

namespace App\Console\Commands;

use App\Models\CatatanAdmin;
use App\Models\Laporan;
use App\Models\Obrolan;
use App\Models\Perangkat;
use App\Models\Sanksi;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/** Menghapus data yang sudah lewat lama simpannya. */
class Bersihkan extends Command
{
    protected $signature = 'takkenal:bersihkan';

    protected $description = 'Hapus data lama: catatan obrolan, klip, perangkat tidak aktif';

    public function handle(): int
    {
        // Klip dihapus 30 hari setelah diputus. Ancaman dan pemerasan disimpan.
        Laporan::whereNotNull('klip')
            ->where('diputus_pada', '<', now()->subDays(config('takkenal.klip_simpan_hari')))
            ->where('alasan', '!=', 'Mengancam atau memeras')
            ->each(function (Laporan $l) {
                Storage::disk('local')->delete($l->klip);
                $l->update(['klip' => null, 'isi_chat' => null]);
            });

        // Catatan obrolan 7 hari, kecuali yang terkait laporan.
        Obrolan::whereNotNull('selesai_pada')->where('selesai_pada', '<', now()->subDays(7))
            ->whereNotIn('id', Laporan::whereNotNull('obrolan_id')->select('obrolan_id'))
            ->delete();

        Perangkat::where('hidup_pada', '<', now()->subDays(90))
            ->whereDoesntHave('sanksi')->whereDoesntHave('laporanMasuk')->whereDoesntHave('laporanDibuat')
            ->delete();

        Sanksi::where('created_at', '<', now()->subYear())->whereNotNull('dicabut_pada')->delete();
        CatatanAdmin::where('created_at', '<', now()->subYear())->delete();

        $this->info('Selesai.');

        return self::SUCCESS;
    }
}
