<?php

namespace App\Events;

use App\Models\Perangkat;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

/** Satu pesan dari server ke satu perangkat lewat kanal pribadinya. */
class KePerangkat implements ShouldBroadcastNow
{
    public function __construct(public string $kode, public string $nama, public array $data = []) {}

    public static function kirim(Perangkat $p, string $nama, array $data = []): void
    {
        // Kalau server WebSocket sedang mati, permintaan tetap jalan; denyut akan menyusulkan keadaannya.
        rescue(fn () => event(new self($p->kode, $nama, $data)));
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel('perangkat.'.$this->kode)];
    }

    public function broadcastAs(): string
    {
        return $this->nama;
    }

    public function broadcastWith(): array
    {
        return $this->data;
    }
}
