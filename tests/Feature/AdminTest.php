<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\User;
use Tests\TestCaseTakkenal;

class AdminTest extends TestCaseTakkenal
{
    public function test_halaman_admin_hanya_untuk_yang_sudah_masuk(): void
    {
        foreach (['laporan', 'perangkat', 'pemakaian', 'pengaturan'] as $halaman) {
            $this->get(route('admin.'.$halaman))->assertRedirect(route('login'));
        }
        $this->get(route('login'))->assertOk();
    }

    public function test_semua_halaman_admin_tampil_dengan_data(): void
    {
        $this->withoutVite();
        [$a, $b, $id] = $this->pasangan('chat');
        $this->sebagai($a)->postJson('/api/lapor', ['id' => $id, 'alasan' => 'Terdengar di bawah umur', 'chat' => json_encode([['dia', '<script>x</script>']])])->assertOk();
        $this->sebagai($b)->postJson('/api/banding', ['teks' => 'bukan saya yang begitu'])->assertStatus(422); // tahanan belum bisa dibanding

        $this->actingAs(User::factory()->create(), 'web');
        $laporan = Laporan::firstOrFail();

        $this->get(route('admin.laporan.detail', $laporan))->assertOk()
            ->assertSee($b[0]->kode)->assertSee('&lt;script&gt;', false)->assertDontSee('<script>x', false);
        $this->get(route('admin.perangkat.detail', $b[0]))->assertOk()->assertSee('Lepas tahanan');
        $this->get(route('admin.pemakaian'))->assertOk()->assertSee('Kuota bulan ini');
        $this->get(route('admin.pengaturan', 'tutup'))->assertOk()->assertSee('Tutup semua');
        $this->get(route('admin.laporan', ['tab' => 'banding']))->assertOk()->assertSee('Semua sudah ditinjau');
    }

    public function test_seeder_tidak_membuat_akun_admin(): void
    {
        $this->seed();
        $this->assertSame(0, User::count());
    }
}
