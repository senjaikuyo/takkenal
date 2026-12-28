<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="color-scheme" content="only light">
<meta name="robots" content="noindex">
<title>Admin takkenal</title>
@vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body>
@include('admin.ikon')
<main class="app {{ ($buka ?? false) ? 'buka' : '' }}">
  <section class="kol daftar">@yield('daftar')</section>
  <section class="kol rinci" aria-label="Rincian">@yield('rinci')</section>
  @php($menunggu = \App\Models\Laporan::whereNull('putusan')->count() + \App\Models\Banding::whereNull('putusan')->count())
  <nav class="tabbar kaca" aria-label="Tab admin">
    @foreach ([['laporan', 'bendera', 'Laporan'], ['perangkat', 'hp', 'Perangkat'], ['pemakaian', 'ukur', 'Pemakaian'], ['pengaturan', 'gear', 'Pengaturan']] as [$kunci, $ikon, $teks])
      <a href="{{ route('admin.'.$kunci) }}" @if (request()->routeIs('admin.'.$kunci, 'admin.'.$kunci.'.*') || ($kunci === 'laporan' && request()->routeIs('admin.banding'))) aria-current="page" @endif>
        <svg class="i" aria-hidden="true"><use href="#i-{{ $ikon }}"/></svg>{{ $teks }}
        @if ($kunci === 'laporan' && $menunggu)<span class="angka2" aria-label="{{ $menunggu }} menunggu">{{ $menunggu }}</span>@endif
      </a>
    @endforeach
  </nav>
  @if (session('pesan'))<div class="pesan" role="status">{{ session('pesan') }}</div>@endif
  <div id="tempat-lembar"></div>
</main>
</body>
</html>
