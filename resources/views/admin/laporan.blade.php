@extends('admin.layout')

@php($warna = ['aktif' => 'hijau', 'ditahan' => 'kuning', 'ditangguhkan' => 'kuning', 'dikeluarkan' => 'merah'])

@section('daftar')
  <h1 class="lt">Laporan</h1>
  <div class="segmen">
    @foreach (['menunggu' => 'Menunggu', 'banding' => 'Banding', 'selesai' => 'Selesai'] as $k => $t)
      <a href="{{ route('admin.laporan', $k === 'menunggu' ? [] : ['tab' => $k]) }}" aria-current="{{ $tab === $k ? 'true' : 'false' }}">{{ $t }}</a>
    @endforeach
  </div>
  @if ($daftar->isEmpty())
    <div class="kosong"><svg class="i" aria-hidden="true"><use href="#i-check"/></svg><p class="hl">Semua sudah ditinjau</p></div>
  @else
    <div class="grup">
      @foreach ($daftar as $x)
        @if ($tab === 'banding')
          <a class="baris tinggi angka" href="{{ route('admin.banding', $x) }}" aria-current="{{ $banding?->id === $x->id ? 'true' : 'false' }}">
            <span><b class="hl">{{ $x->sanksi->perangkat->kode }}</b><small>{{ $x->sanksi->judul() }}, {{ $x->created_at->translatedFormat('j M, H.i') }}</small></span>
            <svg class="i chev" aria-hidden="true"><use href="#i-chev"/></svg>
          </a>
        @else
          <a class="baris tinggi angka" href="{{ route('admin.laporan.detail', $x) }}" aria-current="{{ $laporan?->id === $x->id ? 'true' : 'false' }}">
            <span><b class="hl">{{ $x->alasan }}</b><small>{{ $x->terlapor->kode }}, {{ $x->created_at->translatedFormat('j M, H.i') }}</small></span>
            @if ($x->putusan)<span class="label">{{ $x->putusan }}</span>@elseif ($x->prioritas === 1)<span class="label merah">Utama</span>@endif
            <svg class="i chev" aria-hidden="true"><use href="#i-chev"/></svg>
          </a>
        @endif
      @endforeach
    </div>
  @endif
@endsection

@section('rinci')
  <div class="atas lekat"><a class="bulat kaca" href="{{ route('admin.laporan', $tab === 'menunggu' ? [] : ['tab' => $tab]) }}" aria-label="Kembali"><svg class="i" aria-hidden="true"><use href="#i-kiri"/></svg></a></div>

  @if ($tab === 'banding' && $banding)
    @php($s = $banding->sanksi)
    <h1 class="lt">Banding {{ $s->perangkat->kode }}</h1>
    <p class="sub angka" style="margin-top:6px">Dikirim {{ $banding->created_at->translatedFormat('j M, H.i') }}</p>
    <div class="grup kutip">{{ $banding->teks }}</div>
    <div class="grup">
      <div class="baris diam angka"><span>Sanksi</span><b class="kanan">{{ $s->judul() }}</b></div>
      <div class="baris diam angka"><span>Alasan</span><b class="kanan">{{ $s->alasan }}</b></div>
    </div>
    <div class="grup"><a class="baris" href="{{ route('admin.perangkat.detail', $s->perangkat) }}"><svg class="i" aria-hidden="true"><use href="#i-hp"/></svg><span>Perangkat {{ $s->perangkat->kode }}</span><svg class="i chev" aria-hidden="true"><use href="#i-chev"/></svg></a></div>
    @if ($banding->putusan)
      <div class="grup"><div class="baris diam"><span>Putusan</span><b class="kanan">{{ ucfirst($banding->putusan) }}</b></div></div>
    @else
      <form method="post" action="{{ route('admin.banding.putuskan', $banding) }}" class="dua" style="margin-top:16px">
        @csrf
        <button class="tombol kedua" name="putusan" value="ditolak">Tolak banding</button>
        <button class="tombol" name="putusan" value="diterima">Cabut sanksi</button>
      </form>
    @endif

  @elseif ($laporan)
    @php($t = $laporan->terlapor)
    <h1 class="lt">{{ $laporan->alasan }}</h1>
    <p class="sub angka" style="margin-top:6px">{{ $laporan->created_at->translatedFormat('j M, H.i') }}, {{ $laporan->mode }}</p>

    @if ($laporan->isi_chat)
      <div class="grup isi-chat kutipan-chat">
        @foreach ($laporan->isi_chat as [$siapa, $teks])<div class="gel {{ $siapa }}">{{ $teks }}</div>@endforeach
        <div class="kunci2"><span><i style="background:var(--utama)"></i>Pelapor</span><span><i style="background:var(--navy)"></i>Terlapor</span></div>
      </div>
    @endif
    @if ($laporan->klip)
      <div class="grup isi2">
        @foreach ($laporan->klip as $n => $jalur)
          <p class="sub" @if ($n) style="margin-top:12px" @endif>{{ count($laporan->klip) > 1 && $n === 0 ? 'Bagian sebelumnya' : 'Bagian terakhir' }}</p>
          <audio controls preload="none" src="{{ route('admin.klip', [$laporan, $n]) }}"></audio>
        @endforeach
      </div>
    @endif
    @if ($laporan->isi_chat || $laporan->klip)
      <p class="sub" style="margin-top:10px">Dikirim dari perangkat pelapor, jadi bisa saja direkayasa.</p>
    @else
      <div class="grup"><div class="baris diam"><span>Bukti</span><b class="kanan">Tidak disertakan</b></div></div>
    @endif

    <h2 class="t2 bagian">Terlapor</h2>
    <div class="grup">
      <a class="baris angka" href="{{ route('admin.perangkat.detail', $t) }}"><span>{{ $t->kode }}</span><span class="label {{ $warna[$t->status] }}">{{ ucfirst($t->status) }}</span><svg class="i chev" aria-hidden="true"><use href="#i-chev"/></svg></a>
      <div class="baris diam angka"><span>Laporan masuk</span><b class="kanan">{{ $t->laporanMasuk()->count() }}</b></div>
      @php($terakhir = $t->sanksi()->latest('id')->first())
      <div class="baris diam angka"><span>Sanksi terakhir</span><b class="kanan">{{ $terakhir ? $terakhir->judul().', '.$terakhir->created_at->translatedFormat('j M') : 'Belum ada' }}</b></div>
    </div>
    <h2 class="t2 bagian">Pelapor</h2>
    <div class="grup">
      <a class="baris angka" href="{{ route('admin.perangkat.detail', $laporan->pelapor) }}"><span>{{ $laporan->pelapor->kode }}</span><svg class="i chev" aria-hidden="true"><use href="#i-chev"/></svg></a>
      <div class="baris diam angka"><span>Laporan dibuat</span><b class="kanan">{{ $laporan->pelapor->laporanDibuat()->count() }}</b></div>
    </div>

    <h2 class="t2 bagian">Putusan</h2>
    @if ($laporan->putusan)
      <div class="grup"><div class="baris diam"><span>Hasil</span><b class="kanan">{{ $laporan->putusan }}</b></div></div>
    @else
      <form method="post" action="{{ route('admin.laporan.putuskan', $laporan) }}" data-putusan="{{ $t->kode }}">
        @csrf
        <div class="grup" role="radiogroup" aria-label="Putusan">
          @foreach (\App\Models\Laporan::PUTUSAN as $x)
            <label class="baris"><span>{{ $x }}</span><input type="radio" name="putusan" value="{{ $x }}" required><span class="radio"><svg class="i" aria-hidden="true"><use href="#i-check"/></svg></span></label>
          @endforeach
        </div>
        <button class="tombol">Simpan putusan</button>
      </form>
    @endif
  @endif
@endsection
