<?php

use App\Models\Perangkat;
use Illuminate\Support\Facades\Broadcast;

// Setiap perangkat hanya boleh mendengarkan kanalnya sendiri.
Broadcast::channel('perangkat.{kode}', fn (Perangkat $p, string $kode) => hash_equals($p->kode, $kode), ['guards' => ['perangkat']]);
