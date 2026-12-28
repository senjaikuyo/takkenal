<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="color-scheme" content="only light">
<meta name="robots" content="noindex">
<title>Masuk admin takkenal</title>
@vite(['resources/css/admin.css'])
</head>
<body>
<main class="app">
  <form class="masuk-admin" method="post" action="{{ url('/admin/masuk') }}">
    @csrf
    <h1 class="lt">Masuk admin</h1>
    <label>Nama pengguna<input class="medan" name="nama" value="{{ old('nama') }}" autocomplete="username" required></label>
    <label>Kata sandi<input class="medan" type="password" name="sandi" autocomplete="current-password" required></label>
    @error('nama')<p class="galat" role="alert">{{ $message }}</p>@enderror
    <button class="tombol" style="margin-top:22px">Masuk</button>
  </form>
</main>
</body>
</html>
