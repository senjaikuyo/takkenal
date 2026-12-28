@extends('admin.layout')

@section('daftar')
  <h1 class="lt">Pengaturan</h1>
  <div class="grup">
    @foreach ([['daya', $tutup ? 'Layanan ditutup' : 'Tutup semua', 'tutup'], ['clock', 'Catatan tindakan', 'catatan']] as [$ikon, $teks, $k])
      <a class="baris" href="{{ route('admin.pengaturan', $k) }}" aria-current="{{ $halaman === $k ? 'true' : 'false' }}">
        <svg class="i" aria-hidden="true"><use href="#i-{{ $ikon }}"/></svg><span>{{ $teks }}</span><svg class="i chev" aria-hidden="true"><use href="#i-chev"/></svg>
      </a>
    @endforeach
  </div>
  <form class="grup" method="post" action="{{ route('admin.keluar') }}">
    @csrf<button class="baris"><svg class="i" aria-hidden="true"><use href="#i-keluar"/></svg><span>Keluar</span></button>
  </form>
@endsection

@section('rinci')
  <div class="atas lekat"><a class="bulat kaca" href="{{ route('admin.pengaturan') }}" aria-label="Kembali"><svg class="i" aria-hidden="true"><use href="#i-kiri"/></svg></a></div>
  @if ($halaman === 'tutup')
    <h1 class="lt">{{ $tutup ? 'Layanan ditutup' : 'Tutup semua' }}</h1>
    <p class="sub" style="margin-top:6px">{{ $tutup ? 'Pengunjung melihat halaman Sedang diperbaiki.' : $berjalan.' telepon diputus dan antrean dikosongkan. Pengunjung melihat halaman Sedang diperbaiki.' }}</p>
    @if ($tutup)
      <form method="post" action="{{ route('admin.buka') }}">@csrf<button class="tombol">Buka lagi</button></form>
    @else
      <form method="post" action="{{ route('admin.tutup') }}" data-yakin="Tutup semua?" data-pesan="{{ $berjalan }} telepon yang sedang berjalan langsung diputus.">
        @csrf<button class="tombol tutup">Tutup semua</button>
      </form>
    @endif
  @else
    <h1 class="lt">Catatan tindakan</h1>
    @if ($catatan->isEmpty())
      <div class="kosong"><svg class="i" aria-hidden="true"><use href="#i-clock"/></svg><p class="hl">Belum ada tindakan</p></div>
    @else
      <div class="grup">
        @foreach ($catatan as $c)
          <div class="baris diam tinggi angka"><span>{{ $c->tindakan }}<small>{{ $c->created_at->translatedFormat('j M, H.i') }}</small></span></div>
        @endforeach
      </div>
    @endif
  @endif
@endsection
