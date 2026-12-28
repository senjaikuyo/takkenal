<?php

namespace Tests\Feature;

use App\Models\Banding;
use App\Models\Blokir;
use App\Models\Laporan;
use App\Models\Obrolan;
use App\Models\Perangkat;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCaseTakkenal;

class KeamananTest extends TestCaseTakkenal
{
    private function lapor(array $pelapor, string $id, string $alasan, array $tambahan = [])
    {
        return $this->sebagai($pelapor)->post('/api/lapor', ['id' => $id, 'alasan' => $alasan] + $tambahan, ['Accept' => 'application/json']);
    }

    private function admin(): static
    {
        return $this->actingAs(User::factory()->create(['name' => 'penguji']), 'web');
    }

    public function test_lapor_memutus_memblokir_dan_menyimpan_klip_terenkripsi(): void
    {
        Storage::fake('local');
        [$a, $b, $id] = $this->pasangan();

        $this->lapor($a, $id, 'Melecehkan', [
            'klip' => [UploadedFile::fake()->createWithContent('klip.webm', "\x1A\x45\xDF\xA3".str_repeat('suara-asli', 50))->mimeType('audio/webm')],
        ])->assertOk();

        $l = Laporan::firstOrFail();
        $this->assertSame([2, $b[0]->id], [$l->prioritas, $l->terlapor_id]);
        $this->assertNotNull(Obrolan::first()->selesai_pada);
        $this->assertTrue(Blokir::where('pemblokir_id', $a[0]->id)->where('diblokir_id', $b[0]->id)->exists());
        $this->assertStringNotContainsString('suara-asli', Storage::disk('local')->get($l->klip[0]));
        $this->admin()->get(route('admin.klip', [$l, 0]))->assertOk()->assertHeader('Content-Type', 'audio/webm');
    }

    public function test_di_bawah_umur_langsung_ditahan_dan_tidak_bisa_mulai(): void
    {
        [$a, $b, $id] = $this->pasangan();
        $this->lapor($a, $id, 'Terdengar di bawah umur')->assertOk();

        $this->assertSame('ditahan', $b[0]->fresh()->status);
        $this->mulai($b)->assertStatus(423)->assertJsonPath('sanksi.jenis', 'tahan');

        // Laporan ditolak: tahanan dilepas.
        $this->admin()->post(route('admin.laporan.putuskan', Laporan::first()), ['putusan' => 'Tolak laporan'])->assertRedirect();
        $this->assertSame('aktif', $b[0]->fresh()->status);
    }

    public function test_tiga_pelapor_berbeda_menahan_otomatis(): void
    {
        $sasaran = $this->orang();
        foreach (range(1, 3) as $i) {
            $p = $this->orang();
            $this->mulai($p, ['mode' => 'chat']);
            $id = $this->mulai($sasaran, ['mode' => 'chat'])->json('obrolan.id');
            $this->lapor($p, $id, 'Jualan atau penipuan', ['chat' => json_encode([['dia', 'beli ini']])])->assertOk();
            $this->assertSame($i < 3 ? 'aktif' : 'ditahan', $sasaran[0]->fresh()->status);
        }
        $this->assertSame([['dia', 'beli ini']], Laporan::first()->isi_chat);
    }

    public function test_ditangguhkan_lalu_banding_diterima(): void
    {
        [$a, $b, $id] = $this->pasangan();
        $this->lapor($a, $id, 'Kasar atau menghina')->assertOk();
        $this->admin()->post(route('admin.laporan.putuskan', Laporan::first()), ['putusan' => 'Tangguhkan 7 hari'])->assertRedirect();

        $this->sebagai($b)->getJson('/api/status')->assertJsonPath('sanksi.judul', 'Ditangguhkan 7 hari');
        $this->sebagai($b)->postJson('/api/banding', ['teks' => 'Aku cuma bercanda, maaf ya.'])->assertOk();
        $this->sebagai($b)->postJson('/api/banding', ['teks' => 'Sekali lagi banding.'])->assertStatus(422);

        $this->admin()->post(route('admin.banding.putuskan', Banding::first()), ['putusan' => 'diterima'])->assertRedirect();
        $this->assertSame('aktif', $b[0]->fresh()->status);
    }

    public function test_hapus_data_tidak_menghapus_sanksi(): void
    {
        [$a, $b, $id] = $this->pasangan();
        $this->lapor($a, $id, 'Terdengar di bawah umur');

        $this->sebagai($b)->postJson('/api/hapus-data')->assertOk();
        $this->assertNotNull(Perangkat::find($b[0]->id));

        $bersih = $this->orang();
        $this->sebagai($bersih)->postJson('/api/hapus-data')->assertOk()->assertCookieExpired('tk');
        $this->assertNull(Perangkat::find($bersih[0]->id));
    }

    public function test_admin_wajib_masuk_dan_tutup_semua_memutus(): void
    {
        $this->get('/admin/laporan')->assertRedirect('/admin/masuk');

        [$a] = $this->pasangan();
        $this->admin()->post(route('admin.tutup'))->assertRedirect();

        $this->assertNotNull(Obrolan::first()->selesai_pada);
        $this->assertTrue($this->terkirim($a[0], 'tutup_layanan'));
        $this->mulai($this->orang())->assertStatus(503)->assertJsonPath('halaman', 'rawat');
    }

    public function test_perangkat_hanya_boleh_mendengar_kanalnya_sendiri(): void
    {
        config(['broadcasting.default' => 'reverb']);
        // Kanal didaftarkan ulang untuk penyiar Reverb (tes berjalan dengan penyiar kosong).
        require base_path('routes/channels.php');
        [$p, $token] = $this->orang();
        [$lain] = $this->orang();
        $minta = fn (string $kode) => $this->withCredentials()->withCookie('tk', $token)
            ->postJson('/broadcasting/auth', ['socket_id' => '1.2', 'channel_name' => "private-perangkat.$kode"]);

        $minta($p->kode)->assertOk();
        $minta($lain->kode)->assertForbidden();
    }
}
