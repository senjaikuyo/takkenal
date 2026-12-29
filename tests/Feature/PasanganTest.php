<?php

namespace Tests\Feature;

use App\Models\Antrean;
use App\Models\Blokir;
use App\Models\Obrolan;
use App\Models\Perangkat;
use Tests\TestCaseTakkenal;

class PasanganTest extends TestCaseTakkenal
{
    public function test_dua_orang_dipasangkan_dan_diberi_tahu(): void
    {
        $a = $this->orang();
        $b = $this->orang();

        $this->mulai($a)->assertOk()->assertJson(['obrolan' => null]);
        $this->mulai($b)->assertOk()->assertJsonPath('obrolan.peran', 'penjawab');

        $this->assertTrue($this->terkirim($a[0], 'ketemu'));
        $this->assertTrue($this->terkirim($b[0], 'ketemu'));
        $this->assertSame(0, Antrean::count());
        $this->assertSame(1, Obrolan::count());
    }

    public function test_perangkat_baru_dibuat_dan_cookie_dipasang(): void
    {
        $this->getJson('/api/status')->assertOk()->assertCookie('tk')->assertJsonPath('sanksi', null);
        $this->assertSame(1, Perangkat::count());
    }

    public function test_wajib_setuju_18_tahun(): void
    {
        $this->mulai($this->orang(), ['setuju' => false])->assertStatus(422);
    }

    public function test_telepon_dan_chat_tidak_dicampur(): void
    {
        $this->mulai($this->orang(), ['mode' => 'chat']);
        $this->mulai($this->orang())->assertJson(['obrolan' => null]);
    }

    public function test_minat_sama_didahulukan_lalu_dilonggarkan(): void
    {
        $lain = $this->orang();
        $game = $this->orang();
        $this->mulai($lain, ['minat' => ['film']]);
        $this->mulai($game, ['minat' => ['game']]);

        $saya = $this->orang();
        $this->mulai($saya, ['minat' => ['Game']])->assertJsonPath('obrolan.minat', 'game');
        $this->assertSame([$lain[0]->id], Antrean::pluck('perangkat_id')->all());

        // Minat beda: belum dipasangkan sampai 10 detik lewat.
        $musik = $this->orang();
        $this->mulai($musik, ['minat' => ['musik']])->assertJson(['obrolan' => null]);

        $this->travel(11)->seconds();
        Perangkat::query()->update(['hidup_pada' => now()]);
        $this->sebagai($musik)->postJson('/api/denyut')->assertJsonPath('obrolan.minat', null);
    }

    public function test_yang_diblokir_tidak_pernah_dipasangkan(): void
    {
        $a = $this->orang();
        $b = $this->orang();
        Blokir::create(['pemblokir_id' => $b[0]->id, 'diblokir_id' => $a[0]->id, 'samaran' => 'Kopi Sore']);

        $this->mulai($a);
        $this->mulai($b)->assertJson(['obrolan' => null]);
    }

    public function test_tidak_bertemu_lagi_dalam_24_jam(): void
    {
        [$a, $b] = $this->pasangan('chat');
        $this->travel(2)->minutes();
        Perangkat::query()->update(['hidup_pada' => now()]);

        $this->mulai($a, ['mode' => 'chat']);
        $this->mulai($b, ['mode' => 'chat'])->assertJson(['obrolan' => null]);
    }

    public function test_saat_sepi_boleh_bertemu_lagi_setelah_menunggu(): void
    {
        [$a, $b] = $this->pasangan('chat');
        $this->travel(2)->minutes();
        Perangkat::query()->update(['hidup_pada' => now()]);
        $this->mulai($a, ['mode' => 'chat', 'minat' => ['anime']]);
        $this->mulai($b, ['mode' => 'chat'])->assertJson(['obrolan' => null]);

        $this->travel(11)->seconds();
        Perangkat::query()->update(['hidup_pada' => now()]);
        $this->sebagai($b)->postJson('/api/denyut')->assertOk();
        $this->assertSame(2, Obrolan::count());
    }

    public function test_saat_sepi_pun_yang_diblokir_tidak_bertemu_lagi(): void
    {
        [$a, $b, $id] = $this->pasangan('chat');
        $this->sebagai($a)->postJson('/api/blokir', ['id' => $id])->assertOk();
        $this->travel(2)->minutes();
        Perangkat::query()->update(['hidup_pada' => now()]);
        $this->mulai($a, ['mode' => 'chat']);
        $this->mulai($b, ['mode' => 'chat']);

        $this->travel(11)->seconds();
        Perangkat::query()->update(['hidup_pada' => now()]);
        $this->sebagai($b)->postJson('/api/denyut')->assertOk();
        $this->assertSame(1, Obrolan::count());
    }

    public function test_antrean_yang_putus_dibuang(): void
    {
        $a = $this->orang();
        $this->mulai($a);
        $this->travel(30)->seconds();

        $this->mulai($this->orang())->assertJson(['obrolan' => null]);
        $this->assertSame(1, Antrean::count());
    }

    public function test_mengakhiri_memberi_tahu_lawan_saja(): void
    {
        [$a, $b, $id] = $this->pasangan();

        $this->sebagai($a)->postJson('/api/akhiri', ['id' => $id, 'alasan' => 'tutup'])->assertOk();

        $this->assertTrue($this->terkirim($b[0], 'berakhir'));
        $this->assertFalse($this->terkirim($a[0], 'berakhir'));
        $this->assertNotNull(Obrolan::first()->selesai_pada);
    }

    public function test_orang_luar_tidak_bisa_menyentuh_obrolan_orang_lain(): void
    {
        [, , $id] = $this->pasangan();
        $orangLuar = $this->orang();

        $this->sebagai($orangLuar)->postJson('/api/pesan', ['id' => $id, 'teks' => 'halo'])->assertNotFound();
        $this->sebagai($orangLuar)->postJson('/api/akhiri', ['id' => $id, 'alasan' => 'tutup'])->assertNotFound();
    }

    public function test_lebih_dari_20_kali_semenit_ditahan(): void
    {
        $a = $this->orang();
        for ($i = 0; $i < 20; $i++) {
            $this->mulai($a)->assertOk();
        }
        $this->mulai($a)->assertStatus(429);
    }

    public function test_sinyal_hanya_meneruskan_kandidat_relay_tanpa_alamat_asli(): void
    {
        [$a, $b, $id] = $this->pasangan();
        config(['takkenal.relay_saja' => true]);
        $sdp = "v=0\r\no=- 1 2 IN IP4 127.0.0.1\r\nc=IN IP4 36.68.1.2\r\n"
            ."a=candidate:1 1 udp 2122260223 192.168.1.5 50000 typ host\r\n"
            ."a=candidate:2 1 udp 41885695 10.0.0.9 60000 typ relay raddr 36.68.1.2 rport 50000\r\n";

        $this->sebagai($a)->postJson('/api/sinyal', ['id' => $id, 'jenis' => 'offer', 'data' => $sdp])->assertOk();
        $this->sebagai($a)->postJson('/api/sinyal', ['id' => $id, 'jenis' => 'candidate', 'data' => json_encode([
            'candidate' => 'candidate:1 1 udp 1 36.68.1.2 50000 typ srflx raddr 192.168.1.5 rport 50000', 'sdpMid' => '0',
        ])])->assertOk();

        $kirim = \Illuminate\Support\Facades\Event::dispatched(\App\Events\KePerangkat::class, fn ($e) => $e->nama === 'sinyal');
        $this->assertCount(1, $kirim, 'kandidat srflx tidak boleh diteruskan');
        $teks = $kirim->first()[0]->data['data'];
        $this->assertStringNotContainsString('36.68.1.2', $teks);
        $this->assertStringNotContainsString('192.168.1.5', $teks);
        $this->assertStringContainsString('typ relay raddr 0.0.0.0 rport 0', $teks);
    }
}
