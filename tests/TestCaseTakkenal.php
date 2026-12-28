<?php

namespace Tests;

use App\Events\KePerangkat;
use App\Models\Perangkat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

abstract class TestCaseTakkenal extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['takkenal.jeda_bertemu_jam' => 24, 'takkenal.relay_saja' => false]);
        Event::fake([KePerangkat::class]);
    }

    /** @return array{0: Perangkat, 1: string} */
    protected function orang(array $isi = []): array
    {
        $token = Str::random(48);
        $p = Perangkat::create($isi + [
            'kode' => Perangkat::kodeBaru(),
            'token_hash' => hash('sha256', $token),
            'status' => 'aktif',
            'hidup_pada' => now(),
        ]);

        return [$p, $token];
    }

    protected function sebagai(array $orang): static
    {
        return $this->withCredentials()->withCookie('tk', $orang[1]);
    }

    protected function mulai(array $orang, array $isi = []): TestResponse
    {
        return $this->sebagai($orang)->postJson('/api/mulai', $isi + [
            'mode' => 'telepon', 'minat' => [], 'setuju' => true, 'tab' => 'tab-'.$orang[0]->kode,
        ]);
    }

    /** Dua orang yang sudah dipasangkan. */
    protected function pasangan(string $mode = 'telepon'): array
    {
        $a = $this->orang();
        $b = $this->orang();
        $this->mulai($a, ['mode' => $mode])->assertOk();
        $id = $this->mulai($b, ['mode' => $mode])->assertOk()->json('obrolan.id');

        return [$a, $b, $id];
    }

    protected function terkirim(Perangkat $ke, string $nama): bool
    {
        return Event::dispatched(KePerangkat::class, fn ($e) => $e->kode === $ke->kode && $e->nama === $nama)->isNotEmpty();
    }
}
