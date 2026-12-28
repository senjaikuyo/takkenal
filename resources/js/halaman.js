// Isi halaman di luar alur telepon dan chat.
import { $, aman, chev, ik, lamaKata, segmen } from './ui';

const kepala = (judul) => `<div class="atas lekat"><button class="bulat kaca" data-kembali aria-label="Kembali">${ik('kiri')}</button></div><h1 class="lt judul">${judul}</h1>`;
const info = (ikon, teks) => `<div class="baris diam">${ik(ikon)}<span>${teks}</span></div>`;
const nilai = (a, b) => `<div class="baris diam angka"><span>${a}</span><b class="kanan">${b}</b></div>`;
const kosong = (ikon, teks) => `<div class="kosong">${ik(ikon)}<p class="hl">${teks}</p></div>`;

const LANGKAH = {
    Chrome: ['Ketuk ikon di kiri alamat web', 'Buka Izin, lalu Mikrofon', 'Pilih Izinkan'],
    Safari: ['Buka menu halaman di kolom alamat', 'Buka setelan situs web ini', 'Mikrofon, pilih Izinkan'],
};

export function mik(mode) {
    const [judul, sub] = {
        minta: ['Izinkan mikrofon', 'Browser akan bertanya sekali.'],
        siap: ['Coba bicara', 'Garisnya bergelombang kalau suaramu masuk.'],
        cek: ['Coba bicara', 'Garisnya bergelombang kalau suaramu masuk.'],
        tolak: ['Mikrofon belum diizinkan', ''],
        hilang: ['Mikrofon tidak ditemukan', 'Pasang mikrofon, atau tutup aplikasi lain yang sedang memakainya.'],
    }[mode];
    $('#mik-judul').textContent = judul;
    $('#mik-sub').textContent = sub;
    $('#mik-isi').innerHTML = mode === 'tolak'
        ? '<div class="segmen" role="radiogroup" aria-label="Browser" id="mik-br"></div><ol class="grup langkah" id="mik-lk"></ol>'
        : mode === 'cek' || mode === 'siap' ? `<div class="grup">${nilai('Mikrofon', 'Bawaan perangkat')}</div>` : '';
    if (mode === 'tolak') {
        const g = (b) => ($('#mik-lk').innerHTML = LANGKAH[b].map((x, i) => `<li class="baris diam"><b class="no">${i + 1}</b><span>${x}</span></li>`).join(''));
        segmen($('#mik-br'), ['Chrome', 'Safari'], 'Chrome', g);
        g('Chrome');
    }
    $('#mik-aksi').innerHTML = {
        minta: '<button class="tombol" data-mik="siap">Izinkan mikrofon</button>',
        siap: '<button class="tombol" data-mik="cari">Cari orang</button>',
        cek: '<button class="tombol" data-kembali>Selesai</button>',
    }[mode] || '<button class="tombol" data-mik="siap">Coba lagi</button>';
}

export function riwayat(daftar) {
    $('#riwayat').innerHTML = kepala('Riwayat') + (daftar.length
        ? `<p class="sub">Terhapus sendiri setelah 24 jam.</p><div class="grup">${daftar.map((r, i) => `<button class="baris tinggi angka" data-rw="${i}"><span><b class="hl">${aman(r.n)}</b><small>${r.t}, ${lamaKata(r.l)}${r.s ? `, ${r.s.toLowerCase()}` : ''}</small></span><span class="sub">${jam(r.w)}</span>${chev()}</button>`).join('')}</div>`
        : `${kosong('clock', 'Belum ada obrolan hari ini')}<div class="isi"></div><button class="tombol" data-ke="depan">Ke depan</button>`);
}

export const jam = (w) => new Date(w).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });

export function daftarBlokir(daftar) {
    $('#daftarblokir').innerHTML = kepala('Daftar blokir') + (daftar === null
        ? '<p class="sub">Memuat...</p>'
        : daftar.length
            ? `<div class="grup">${daftar.map((b) => `<div class="baris diam tinggi angka"><span><b class="hl">${aman(b.nama)}</b><small>${aman(b.waktu)}</small></span><button class="pil" data-lepas="${b.id}" aria-label="Buka blokir ${aman(b.nama)}">Buka blokir</button></div>`).join('')}</div>`
            : kosong('larang', 'Tidak ada yang diblokir'));
}

export function aturan() {
    $('#aturan').innerHTML = `${kepala('Aturan')}<div class="grup">${info('check', 'Umurmu 18 tahun ke atas')}${info('check', 'Hormati orang yang kamu ajak bicara')}${info('check', 'Laporkan yang terdengar di bawah umur')}</div>
      <h2 class="t2 bagian">Dilarang</h2><div class="grup">${['Melecehkan, mengancam, atau memeras', 'Menghina atau berkata kasar', 'Berjualan atau menipu', 'Merekam lawan bicara', 'Memaksa orang membuka identitasnya'].map((x) => info('larang', x)).join('')}</div>
      <h2 class="t2 bagian">Kalau dilanggar</h2><div class="grup">${nilai('Ringan', 'Peringatan')}${nilai('Berulang', 'Ditangguhkan 1, 7, atau 30 hari')}${nilai('Berat', 'Dikeluarkan')}</div>`;
}

export function privasi() {
    $('#privasi').innerHTML = `${kepala('Privasi')}<div class="grup">${info('mic', 'Server tidak merekam telepon')}${info('chat', 'Server tidak menyimpan isi chat')}${info('bendera', '60 detik terakhir telepon atau isi chat hanya ada di perangkatmu, dan baru terkirim kalau kamu melapor')}${info('lock', 'Lawan bicara tidak melihat alamat IP-mu')}${info('telinga', 'Suaramu tidak disamarkan, teman bisa mengenalinya')}</div>
      <h2 class="t2 bagian">Lama disimpan</h2><div class="grup">${nilai('Riwayat di perangkat', '24 jam')}${nilai('Catatan obrolan', '7 hari')}${nilai('Klip laporan', '30 hari setelah diputuskan')}${nilai('ID acak perangkat', '90 hari')}</div>
      <button class="tombol kedua bahaya" id="hapus">Hapus data di perangkat ini</button>`;
}

export function bantuan() {
    const tanya = [
        ['Suaranya tidak terdengar', 'Naikkan volume, lalu lepas dan pasang lagi earphone. Kalau hanya satu orang yang tidak terdengar, mikrofonnya mungkin mati.'],
        ['Mikrofonku tidak jalan', 'Coba dulu di cek mikrofon.<button class="pil" data-h="mik">Cek mikrofon</button>'],
        ['Telepon sering putus', 'Pindah ke jaringan yang lebih stabil. Aplikasi mencoba menyambung lagi selama 15 detik.'],
        ['Lama tidak ketemu orang', 'Kalau minatmu tidak ada yang sama, setelah 10 detik pencarian meluas ke semua orang. Paling ramai pukul 20.00 sampai 22.00.'],
        ['Mau melaporkan yang tadi', 'Pilih obrolannya di Riwayat, paling lama 24 jam.<button class="pil" data-h="riwayat">Buka Riwayat</button>'],
    ];
    $('#bantuan').innerHTML = `${kepala('Bantuan')}<div class="grup">${tanya.map(([a, b]) => `<details><summary class="baris"><span>${a}</span>${chev()}</summary><p>${b}</p></details>`).join('')}</div>
      <h2 class="t2 bagian">Butuh didengarkan sekarang?</h2><div class="grup">${info('telepon', '<b class="hl">Healing119, Kemenkes</b><small>Telepon 119, lalu tekan 8. Buka 24 jam.</small>')}</div>`;
}

export function tangguh(s) {
    const tahan = s.jenis === 'tahan';
    $('#tg-judul').textContent = s.judul;
    $('#tg-sub').textContent = tahan ? 'Laporan tentangmu sedang ditinjau.' : s.sampai ? `Sampai ${s.sampai}` : 'Berlaku sampai dicabut.';
    const banding = { ditinjau: 'Sedang ditinjau', ditolak: 'Ditolak' }[s.banding] || (tahan ? 'Setelah ada keputusan' : 'Belum diajukan');
    $('#tg-isi').innerHTML = nilai('Alasan', aman(s.alasan)) + nilai('Banding', banding);
    $('#tg-aksi').innerHTML = tahan || s.banding
        ? '<button class="tombol kedua" data-h="aturan" style="width:100%">Baca aturan</button>'
        : '<div class="dua"><button class="tombol kedua" data-h="aturan">Baca aturan</button><button class="tombol" id="banding">Ajukan banding</button></div>';
}

export function browser(mode) {
    const lama = mode === 'lama';
    $('#br-judul').textContent = lama ? 'Browser ini belum didukung' : 'Buka di Chrome atau Safari';
    $('#br-sub').textContent = lama
        ? 'Pakai Chrome, Edge, Safari, atau Firefox versi terbaru, lewat alamat https.'
        : 'Browser di dalam aplikasi sering memblokir mikrofon.';
    $('#salin span').textContent = 'Salin tautan';
}

export function penuh(mode) {
    const rawat = mode === 'rawat';
    $('#pn-judul').textContent = rawat ? 'Sedang diperbaiki' : 'Sedang penuh';
    $('#pn-sub').textContent = rawat ? 'Coba lagi beberapa saat lagi.' : 'Telepon baru belum bisa dimulai. Chat masih bisa dicoba.';
}
