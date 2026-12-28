<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="color-scheme" content="only light">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="reverb" content="{{ json_encode(['key' => config('broadcasting.connections.reverb.key'), 'port' => (int) config('broadcasting.connections.reverb.options.port'), 'tls' => config('broadcasting.connections.reverb.options.scheme') === 'https']) }}">
<title>takkenal</title>
@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<main class="app" id="app">
  <canvas id="kabel" aria-hidden="true"></canvas>

  <section class="layar" id="depan" aria-label="Depan">
    <div class="atas"><span class="merek">tak<b>kenal</b></span>
      <button class="bulat kaca" data-buka="menu" aria-label="Menu"><svg viewBox="0 0 24 24" class="i" data-i="gear"></svg></button></div>
    <h1 class="lt judul">Ngobrol sama orang yang belum kamu kenal</h1>
    <p class="online angka" id="online">Menghubungkan...</p>
    <div class="ruang"></div>
    <div class="minat"><svg viewBox="0 0 24 24" class="i" data-i="tag"></svg><span id="tag"></span><input id="minat" maxlength="20" autocomplete="off" enterkeyhint="done" placeholder="Minat (boleh kosong)" aria-label="Minat, boleh kosong"></div>
    <label class="setuju"><input type="checkbox" id="umur"><span class="kotak"><svg viewBox="0 0 24 24" class="i" data-i="check"></svg></span>
      <span>Saya 18+ dan setuju <button type="button" class="taut" data-h="aturan">aturannya</button></span></label>
    <div class="dua" id="aksi-dua">
      <button class="tombol kedua mulai" id="mulai-chat" disabled><svg viewBox="0 0 24 24" class="i" data-i="chat"></svg>Chat</button>
      <button class="tombol mulai" id="mulai" disabled><svg viewBox="0 0 24 24" class="i" data-i="telepon"></svg>Telepon</button>
    </div>
  </section>

  <section class="layar" id="cari" aria-label="Mencari" hidden>
    <h1 class="lt judul" id="cari-judul">Mencari orang</h1>
    <p class="sub angka" id="cari-sub"></p>
    <div class="ruang"></div>
    <div class="dua" id="cari-aksi"></div>
  </section>

  <section class="layar" id="ketemu" aria-label="Tersambung" hidden>
    <h1 class="lt judul nama"></h1>
    <p class="sub"><span class="topik"></span></p>
    <div class="ruang"></div>
    <p class="hl">Mikrofon menyala dalam</p>
    <div class="hitung angka" id="hitung" aria-live="assertive">3</div>
    <button class="tombol kedua" data-ke="depan">Batal</button>
  </section>

  <section class="layar" id="bicara" aria-label="Dalam telepon" hidden>
    <div class="kepala-tel"><div class="siapa"><h1 class="lt judul nama"></h1>
      <p class="sub angka"><span class="durasi"></span>, <span class="topik kecil"></span></p></div>
      <button class="bulat saat-chat" id="lapor-tel" aria-label="Laporkan"><svg viewBox="0 0 24 24" class="i" data-i="bendera"></svg></button></div>
    <div class="ruang"><div class="ujung"><span class="aku">Kamu</span><span class="dia nama"></span></div></div>
    <div class="kabar" id="kabar" role="status" hidden></div>
    <div class="lembar-chat saat-chat" id="lembar-chat">
      <div class="gagang" id="gagang"><div class="pegangan"></div>
        <div class="kepala"><h2 class="t2">Chat</h2><button class="pilku" id="tutup-chat"><svg viewBox="0 0 24 24" class="i" data-i="bawah"></svg>Tutup chat</button></div></div>
      <div class="isi-chat" id="isi-tel" role="log" aria-label="Pesan"></div>
      <form class="tulis" id="tulis-tel">
        <input id="teks-tel" maxlength="500" autocomplete="off" enterkeyhint="send" placeholder="Tulis pesan" aria-label="Tulis pesan">
        <button class="kirim" aria-label="Kirim"><svg viewBox="0 0 24 24" class="i" data-i="kirim"></svg></button>
      </form>
    </div>
    <div class="dok kaca">
      <div class="alat">
        <button id="bisu" aria-pressed="false"><i><svg viewBox="0 0 24 24" class="i" data-i="micoff"></svg></i>Bisu</button>
        <button id="buka-chat"><i><svg viewBox="0 0 24 24" class="i" data-i="chat"></svg><b class="lencana angka" id="lencana" hidden></b></i>Chat</button>
        <button data-ke="telinga"><i><svg viewBox="0 0 24 24" class="i" data-i="telinga"></svg></i>Telinga</button>
        <button id="lapor-cepat"><i><svg viewBox="0 0 24 24" class="i" data-i="bendera"></svg></i>Laporkan</button>
      </div>
      <div class="dua"><button class="tombol tutup" data-ke="selesai"><svg viewBox="0 0 24 24" class="i" data-i="tutup"></svg>Tutup</button>
        <button class="tombol" data-ke="cari">Berikutnya</button></div>
    </div>
  </section>

  <section class="layar" id="telinga" aria-label="Mode telinga" hidden>
    <p class="hl judul nama"></p>
    <p class="angka durasi" style="margin-top:4px"></p>
    <div class="ruang"></div>
    <div class="geser">Geser untuk membuka<b><svg viewBox="0 0 24 24" class="i" data-i="chev"></svg></b>
      <input type="range" min="0" max="100" value="0" aria-label="Geser untuk membuka layar" id="geser"></div>
  </section>

  <section class="layar" id="obrolan" aria-label="Chat" hidden>
    <div class="atas"><div class="siapa"><h1 class="t2 nama"></h1><p class="sub" id="ob-sub"></p></div>
      <button class="bulat" id="lapor-chat" aria-label="Laporkan"><svg viewBox="0 0 24 24" class="i" data-i="bendera"></svg></button>
      <button class="bulat" data-ke="selesai" aria-label="Tutup chat"><svg viewBox="0 0 24 24" class="i" data-i="close"></svg></button></div>
    <div class="ruang"></div>
    <div class="isi-chat" id="isi-chat" role="log" aria-label="Pesan"></div>
    <form class="tulis kaca" id="tulis">
      <button type="button" class="lompat" data-ke="cari">Berikutnya</button>
      <input id="teks" maxlength="500" autocomplete="off" enterkeyhint="send" placeholder="Tulis pesan" aria-label="Tulis pesan">
      <button class="kirim" aria-label="Kirim"><svg viewBox="0 0 24 24" class="i" data-i="kirim"></svg></button>
    </form>
  </section>

  <section class="layar" id="selesai" aria-label="Selesai" hidden>
    <h1 class="lt judul">Telepon berakhir</h1>
    <p class="sub angka"><span class="nama"></span>, <span id="lama-selesai"></span></p>
    <div class="ruang"></div>
    <h2 class="t2" id="ln">Bagaimana obrolannya?</h2>
    <div class="segmen" role="radiogroup" aria-labelledby="ln" id="nilai"></div>
    <div class="grup">
      <button class="baris" id="blokir"><svg viewBox="0 0 24 24" class="i" data-i="larang"></svg><span id="blokir-teks"></span></button>
      <button class="baris" data-buka="lapor"><svg viewBox="0 0 24 24" class="i" data-i="bendera"></svg><span id="lapor-teks"></span><svg viewBox="0 0 24 24" class="i chev" data-i="chev"></svg></button>
    </div>
    <div class="dua" style="margin-top:16px"><button class="tombol kedua" data-ke="depan">Ke depan</button><button class="tombol" data-ke="cari">Berikutnya</button></div>
  </section>

  <section class="layar" id="mik" aria-label="Mikrofon" hidden>
    <div class="atas lekat"><button class="bulat kaca" data-kembali aria-label="Kembali"><svg viewBox="0 0 24 24" class="i" data-i="kiri"></svg></button></div>
    <h1 class="lt judul" id="mik-judul"></h1><p class="sub" id="mik-sub"></p>
    <div id="mik-isi"></div><div class="ruang"></div><div id="mik-aksi"></div>
  </section>
  <section class="layar" id="riwayat" aria-label="Riwayat" hidden></section>
  <section class="layar" id="daftarblokir" aria-label="Daftar blokir" hidden></section>
  <section class="layar" id="aturan" aria-label="Aturan" hidden></section>
  <section class="layar" id="privasi" aria-label="Privasi dan hapus data" hidden></section>
  <section class="layar" id="bantuan" aria-label="Bantuan" hidden></section>
  <section class="layar" id="tangguh" aria-label="Ditangguhkan" hidden>
    <h1 class="lt judul" id="tg-judul"></h1><p class="sub angka" id="tg-sub"></p>
    <div class="ruang"></div><div class="grup" id="tg-isi"></div><div id="tg-aksi" style="margin-top:16px"></div>
  </section>
  <section class="layar" id="browser" aria-label="Browser tidak didukung" hidden>
    <h1 class="lt judul" id="br-judul"></h1><p class="sub" id="br-sub"></p>
    <div class="ruang"></div><button class="tombol" id="salin"><svg viewBox="0 0 24 24" class="i" data-i="salin"></svg><span>Salin tautan</span></button>
  </section>
  <section class="layar" id="penuh" aria-label="Sedang penuh" hidden>
    <h1 class="lt judul" id="pn-judul"></h1><p class="sub angka" id="pn-sub"></p>
    <div class="ruang"></div><div class="dua"><button class="tombol kedua" data-ke="depan">Ke depan</button><button class="tombol" data-ke="cari">Coba lagi</button></div>
  </section>
  <div id="tempat-lembar"></div>
  <div id="tempat-pesan" role="status"></div>
  <audio id="suara-lawan" autoplay playsinline></audio>
</main>
<noscript>takkenal butuh JavaScript.</noscript>
</body>
</html>
