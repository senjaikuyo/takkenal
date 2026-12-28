// Admin dirender server. Di sini hanya konfirmasi tindakan berat dan pesan singkat.
const pesan = document.querySelector('.pesan');
if (pesan) setTimeout(() => pesan.remove(), 2600);

import { bisaDitarik } from './tarik';

const tempat = document.querySelector('#tempat-lembar');

function yakin(judul, isi, tombol, lanjut) {
    tempat.innerHTML = '<div class="tirai"></div><div class="lembar kaca" role="dialog" aria-modal="true"><div class="pegangan"></div>'
        + '<h2 class="t2" style="margin-top:14px"></h2><p class="sub" style="margin-top:6px"></p>'
        + '<button class="tombol tutup" data-ya></button><button class="tombol kedua" data-batal>Batal</button></div>';
    tempat.querySelector('h2').textContent = judul;
    tempat.querySelector('p').textContent = isi;
    bisaDitarik(tempat.querySelector('.lembar'), () => { tempat.innerHTML = ''; });
    const ya = tempat.querySelector('[data-ya]');
    ya.textContent = tombol;
    ya.onclick = lanjut;
    tempat.querySelector('[data-batal]').onclick = tempat.querySelector('.tirai').onclick = () => { tempat.innerHTML = ''; };
    tempat.querySelector('[data-batal]').focus();
}

document.addEventListener('submit', (e) => {
    const f = e.target;
    let judul = f.dataset.yakin;
    let isi = f.dataset.pesan;
    let tombol = f.querySelector('button')?.textContent.trim();

    if (f.dataset.putusan && f.querySelector('input[value="Keluarkan"]:checked')) {
        judul = `Keluarkan ${f.dataset.putusan}?`;
        isi = 'Perangkat ini tidak bisa memakai takkenal sampai sanksinya dicabut.';
        tombol = 'Keluarkan';
    }
    if (!judul) return;

    e.preventDefault();
    // submit() tidak memicu kejadian "submit" lagi.
    yakin(judul, isi, tombol, () => f.submit());
});

document.addEventListener('keydown', (e) => { if (e.key === 'Escape') tempat.innerHTML = ''; });

// Rekaman webm dari browser tidak menyimpan panjangnya, jadi garis waktunya kacau.
// Saat pertama diputar: ambil utuh, lalu paksa browser menghitung panjangnya.
// Sengaja baru diambil saat ditekan, supaya "Membuka klip" hanya tercatat kalau memang dibuka.
document.querySelectorAll('audio').forEach((a) => {
    a.addEventListener('play', async () => {
        a.pause();
        const r = await fetch(a.src);
        if (!r.ok) return;
        a.src = URL.createObjectURL(await r.blob());
        a.addEventListener('loadedmetadata', () => {
            if (Number.isFinite(a.duration)) return a.play();
            const jadi = () => {
                if (!Number.isFinite(a.duration)) return;
                a.removeEventListener('durationchange', jadi);
                a.currentTime = 0;
                a.play();
            };
            a.addEventListener('durationchange', jadi);
            a.currentTime = 1e101; // lompat ke ujung memaksa panjangnya dihitung
        }, { once: true });
    }, { once: true });
});
