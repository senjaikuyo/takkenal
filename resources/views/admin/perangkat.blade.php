@extends('admin.layout')

@php($warna = ['aktif' => 'hijau', 'ditahan' => 'kuning', 'ditangguhkan' => 'kuning', 'dikeluarkan' => 'merah'])

@section('daftar')
  <h1 class="lt">Perangkat</h1>
  <form class="cari" method="get" action="{{ route('admin.perangkat') }}" role="search">
    <svg class="i" aria-hidden="true"><use href="#i-cari"/></svg>
    <input name="cari" value="{{ $cari }}" placeholder="Cari ID" aria-label="Cari ID" autocomplete="off">
    @if ($saring !== 'semua')<input type="hidden" name="saring" value="{{ $saring }}">@endif
  </form>
  <div class="segmen">
    @foreach (['semua' => 'Semua', 'ditahan' => 'Ditahan', 'disanksi' => 'Disanksi'] as $k => $t)
      <a href="{{ route('admin.perangkat', array_filter(['saring' => $k === 'semua' ? null : $k, 'cari' => $cari])) }}" aria-current="{{ $saring === $k ? 'true' : 'false' }}">{{ $t }}</a>
    @endforeach
  </div>
  @if ($daftar->isEmpty())
    <div class="kosong"><svg class="i" aria-hidden="true"><use href="#i-cari"/></svg><p class="hl">Tidak ada perangkat yang cocok</p></div>
  @else
    <div class="grup">
      @foreach ($daftar as $p)
        <a class="baris tinggi angka" href="{{ route('admin.perangkat.detail', $p) }}" aria-current="{{ $perangkat?->id === $p->id ? 'true' : 'false' }}">
          <span><b class="hl">{{ $p->kode }}</b><small>{{ $p->jumlah_obrolan }} obrolan, {{ $p->laporan_masuk_count }} laporan</small></span>
          <span class="label {{ $warna[$p->status] }}">{{ ucfirst($p->status) }}</span>
          <svg class="i chev" aria-hidden="true"><use href="#i-chev"/></svg>
        </a>
      @endforeach
    </div>
  @endif
@endsection

@section('rinci')
  <div class="atas lekat"><a class="bulat kaca" href="{{ route('admin.perangkat') }}" aria-label="Kembali"><svg class="i" aria-hidden="true"><use href="#i-kiri"/></svg></a></div>
  @if ($perangkat)
    <h1 class="lt">{{ $perangkat->kode }}</h1>
    <div style="margin-top:8px"><span class="label {{ $warna[$perangkat->status] }}">{{ ucfirst($perangkat->status) }}</span></div>
    <div class="grup">
      @foreach (['Pertama terlihat' => $perangkat->created_at->translatedFormat('j M Y'), 'Terakhir aktif' => $perangkat->hidup_pada?->translatedFormat('j M, H.i') ?? 'Belum', 'Obrolan' => $perangkat->jumlah_obrolan, 'Laporan masuk' => $perangkat->laporanMasuk()->count(), 'Laporan dibuat' => $perangkat->laporanDibuat()->count()] as $nama => $nilai)
        <div class="baris diam angka"><span>{{ $nama }}</span><b class="kanan">{{ $nilai }}</b></div>
      @endforeach
    </div>

    @php($masuk = $perangkat->laporanMasuk()->latest('id')->limit(20)->get())
    @if ($masuk->isNotEmpty())
      <h2 class="t2 bagian">Laporan masuk</h2>
      <div class="grup">
        @foreach ($masuk as $l)
          <a class="baris tinggi angka" href="{{ route('admin.laporan.detail', $l) }}"><span><b class="hl">{{ $l->alasan }}</b><small>{{ $l->created_at->translatedFormat('j M, H.i') }}</small></span>@if ($l->putusan)<span class="label">{{ $l->putusan }}</span>@endif<svg class="i chev" aria-hidden="true"><use href="#i-chev"/></svg></a>
        @endforeach
      </div>
    @endif

    @php($riwayat = $perangkat->sanksi()->latest('id')->get())
    @if ($riwayat->isNotEmpty())
      <h2 class="t2 bagian">Sanksi</h2>
      <div class="grup">
        @foreach ($riwayat as $s)
          <div class="baris diam tinggi angka"><span>{{ $s->judul() }}<small>{{ $s->created_at->translatedFormat('j M, H.i') }}, {{ $s->alasan }}{{ $s->dicabut_pada ? ', sudah dicabut' : '' }}</small></span></div>
        @endforeach
      </div>
    @endif

    @if ($perangkat->status === 'aktif')
      <form method="post" action="{{ route('admin.perangkat.tahan', $perangkat) }}" data-yakin="Tahan {{ $perangkat->kode }}?" data-pesan="Perangkat ini tidak bisa memakai takkenal sampai tahanannya dilepas.">
        @csrf<button class="tombol kedua bahaya">Tahan perangkat ini</button>
      </form>
    @else
      <form method="post" action="{{ route('admin.perangkat.cabut', $perangkat) }}">
        @csrf<button class="tombol kedua">{{ $perangkat->status === 'ditahan' ? 'Lepas tahanan' : 'Cabut sanksi' }}</button>
      </form>
    @endif
  @endif
@endsection
