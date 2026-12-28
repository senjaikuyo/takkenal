// takkenal di browser: layar, antrean, telepon, chat, dan lapor.
import { api, pamit } from './api';
import { mulaiGaris } from './garis';
import * as halaman from './halaman';
import { sambungkan } from './kanal';
import { ambilAliran, bunyiKetemu, panggilan, pengukur, perekam, siapkanKonteks } from './suara';
import { $, $$, aman, besar, chev, ik, jagaFokus, lamaKata, lembar, mmss, pasangIkon, pesan, segmen, tutupLembar } from './ui';

const ALASAN = ['Terdengar di bawah umur', 'Mengancam atau memeras', 'Melecehkan', 'Kasar atau menghina', 'Jualan atau penipuan', 'Lainnya'];

const acakId = () => Math.random().toString(36).slice(2, 10) + Date.now().toString(36);
const simpan = (k, v) => { try { localStorage.setItem(`tk.${k}`, JSON.stringify(v)); } catch { /* mode privat */ } };
const baca = (k, awal) => { try { return JSON.parse(localStorage.getItem(`tk.${k}`)) ?? awal; } catch { return awal; } };

const S = {
    layar: 'depan',
    mode: 'telepon',
    minat: baca('minat', []),
    tab: acakId(),
    mik: null,
    ukurMik: null,
    modeMik: '',
    obr: null, // sambungan yang berjalan
    lalu: null, // sambungan terakhir, untuk layar Selesai
    cariSejak: 0,
    kosong: false,
    mengantre: false,
    gagalBeruntun: 0,
    sanksi: null,
    sinyalTunda: {},
};

let kanalSiap = null;

/* ---------- pindah layar ---------- */
const PAKAI_MIK = ['mik', 'cari', 'ketemu', 'bicara', 'telinga'];
const TUMPUK = [];

function ke(layar) {
    tutupLembar();
    const dari = S.layar;
    S.layar = layar;
    $$('.layar').forEach((e) => {
        e.hidden = e.id !== layar;
        e.classList.toggle('masuk', e.id === layar && dari !== layar);
    });
    $(`#${layar}`).scrollTop = 0;
    if (!PAKAI_MIK.includes(layar)) matikanMik();
    if (layar === 'depan') TUMPUK.length = 0;
    if (layar === 'bicara' || layar === 'telinga') jagaLayar(); else lepasLayar();
}

function buka(layar) {
    if (S.layar !== layar) TUMPUK.push(S.layar);
    tampilkan(layar);
}

function kembali() {
    let l;
    do l = TUMPUK.pop(); while (l && l === S.layar);
    const tujuan = l && ['depan', 'mik', 'riwayat', 'bantuan', 'aturan', 'privasi', 'tangguh', 'daftarblokir'].includes(l) ? l : 'depan';
    tampilkan(tujuan);
}

function tampilkan(l) {
    if (l === 'mik') return bukaCekMik();
    if (l === 'riwayat') halaman.riwayat(riwayat());
    if (l === 'aturan') halaman.aturan();
    if (l === 'privasi') halaman.privasi();
    if (l === 'bantuan') halaman.bantuan();
    if (l === 'tangguh' && S.sanksi) halaman.tangguh(S.sanksi);
    if (l === 'daftarblokir') muatBlokir();
    ke(l);
}

function tampilTangguh(s) {
    S.sanksi = s;
    selesaiLokal();
    halaman.tangguh(s);
    ke('tangguh');
}

function tampilPenuh(mode) {
    selesaiLokal();
    halaman.penuh(mode);
    ke('penuh');
}

/* ---------- riwayat (hanya di perangkat ini, 24 jam) ---------- */
const riwayat = () => baca('riwayat', []).filter((r) => Date.now() - r.w < 86400000);

function catatRiwayat(o) {
    simpan('riwayat', [{ id: o.id, n: o.nama, t: o.mode === 'chat' ? 'Chat' : 'Telepon', l: o.lama, w: Date.now(), s: '' }, ...riwayat()].slice(0, 100));
}

function tandaiRiwayat(id, tanda) {
    simpan('riwayat', riwayat().map((r) => (r.id === id && r.s !== 'Dilaporkan' ? { ...r, s: tanda } : r)));
}

/* ---------- mikrofon ---------- */
function matikanMik() {
    S.ukurMik?.lepas();
    S.mik?.getTracks().forEach((t) => t.stop());
    S.mik = S.ukurMik = null;
}

async function ambilMik() {
    if (S.mik?.getAudioTracks().some((t) => t.readyState === 'live')) return true;
    try {
        siapkanKonteks();
        S.mik = await ambilAliran();
        S.ukurMik = pengukur(S.mik);
        const t = S.mik.getAudioTracks()[0];
        t.onmute = () => kirimKeadaan(true);
        t.onunmute = () => kirimKeadaan(false);
        simpan('izin', true);
        return true;
    } catch (e) {
        simpan('izin', false);
        S.modeMik = e.name === 'NotAllowedError' || e.name === 'SecurityError' ? 'tolak' : 'hilang';
        halaman.mik(S.modeMik);
        ke('mik');
        return false;
    }
}

async function pastikanMik() {
    if (!navigator.mediaDevices?.getUserMedia || !window.RTCPeerConnection) {
        halaman.browser('lama');
        ke('browser');
        return false;
    }
    if (S.mik) return ambilMik();
    const izin = baca('izin', false) || await navigator.permissions?.query({ name: 'microphone' })
        .then((p) => p.state === 'granted').catch(() => false);
    if (!izin) {
        S.modeMik = 'minta';
        halaman.mik('minta');
        ke('mik');
        return false;
    }
    return ambilMik();
}

async function bukaCekMik() {
    siapkanKonteks();
    S.modeMik = 'cek';
    halaman.mik('cek');
    ke('mik');
    await ambilMik();
}

/* ---------- antrean ---------- */
async function cari({ dari } = {}) {
    if (!$('#umur').checked) return ke('depan');
    if (S.mode === 'telepon' && !(await pastikanMik())) return;
    selesaiLokal();
    S.cariSejak = Date.now();
    S.kosong = false;
    S.mengantre = true;
    gambarCari();
    ke('cari');
    try {
        if (!kanalSiap) await muatStatus(); // server sempat tidak terjangkau saat halaman dibuka
        await kanalSiap;
        if (S.layar !== 'cari') return;
        const r = await api('mulai', { mode: S.mode, minat: S.minat, setuju: true, tab: S.tab, dari });
        if (r.obrolan) terimaKetemu(r.obrolan);
        else if (S.layar !== 'cari' && !S.obr) api('batal', {}).catch(() => {});
    } catch (e) {
        tanganiGagal(e);
    } finally {
        S.mengantre = false;
    }
}

function tanganiGagal(e) {
    if (e.status === 423) return tampilTangguh(e.data.sanksi);
    if (e.status === 503) return tampilPenuh(e.data.halaman);
    ke('depan');
    pesan(e.status === 429 ? 'Terlalu cepat. Tunggu sebentar.' : 'Tidak tersambung ke server. Coba lagi.');
}

function batalCari() {
    api('batal', {}).catch(() => {});
}

function gambarCari() {
    $('#cari-judul').textContent = S.kosong ? 'Belum ada orang lain' : 'Mencari orang';
    $('#cari-aksi').innerHTML = S.kosong
        ? '<button class="tombol kedua" data-ke="depan">Berhenti</button><button class="tombol" id="tetap">Tetap menunggu</button>'
        : '<button class="tombol kedua" data-ke="depan">Batal</button>';
    subCari();
}

function subCari() {
    const d = Math.floor((Date.now() - S.cariSejak) / 1000);
    $('#cari-sub').textContent = `${mmss(d)}, ${S.mode === 'chat' ? 'chat' : 'telepon'}${S.minat.length ? `, minat ${S.minat.join(', ')}` : ''}`;
}

/* ---------- tersambung ---------- */
const topik = (o) => (o.minat ? `sama-sama suka ${o.minat}` : 'orang acak');

function isiNama(o) {
    $$('.nama').forEach((e) => (e.textContent = o.nama));
    $$('.topik').forEach((e) => (e.textContent = e.classList.contains('kecil') ? topik(o) : besar(topik(o))));
    $('#lama-selesai').textContent = lamaKata(o.lama || 0);
}

function terimaKetemu(k) {
    if (k.tab !== S.tab || S.obr?.id === k.id || S.lalu?.id === k.id) return;
    if (S.layar !== 'cari') {
        api('akhiri', { id: k.id, alasan: 'batal' }).catch(() => {});
        return;
    }
    const o = (S.obr = { id: k.id, mode: k.mode, nama: k.samaran, peran: k.peran, minat: k.minat, ice: k.ice, chat: [], belum: 0 });
    isiNama(o);
    bunyiKetemu();
    if (k.mode === 'chat') {
        o.mulai = Date.now();
        o.tersambung = true;
        mulaiChat();
        ke('obrolan');
    } else {
        mulaiTelepon(o);
    }
}

function mulaiTelepon(o) {
    ke('ketemu');
    S.mik.getAudioTracks().forEach((t) => (t.enabled = false));
    let antre = Promise.resolve(); // sinyal dikirim berurutan
    o.panggilan = panggilan({
        ice: o.ice,
        mik: S.mik,
        kirim: (jenis, data) => (antre = antre.then(() => api('sinyal', { id: o.id, jenis, data })).catch(() => {})),
        dengar: (aliran) => {
            const el = $('#suara-lawan');
            el.srcObject = aliran;
            el.play().catch(() => {});
            o.aliranLawan = aliran;
            o.ukurLawan?.lepas();
            o.ukurLawan = pengukur(aliran);
        },
        keadaan: (k) => keadaanSambungan(o, k),
    });
    (S.sinyalTunda[o.id] || []).forEach((s) => o.panggilan.terima(s.jenis, s.data));
    S.sinyalTunda = {};
    if (o.peran === 'penawar') o.panggilan.tawar();

    let n = 3;
    $('#hitung').textContent = n;
    o.hitung = setInterval(() => {
        if (--n > 0) {
            $('#hitung').textContent = n;
        } else {
            clearInterval(o.hitung);
            if (S.obr === o) masukBicara(o);
        }
    }, 1000);
    o.batasSambung = setTimeout(() => {
        if (S.obr === o && !o.tersambung) gagalSambung(o);
    }, 12000);
}

function masukBicara(o) {
    o.mulai = Date.now();
    o.suaraLawan = Date.now();
    S.mik.getAudioTracks().forEach((t) => (t.enabled = true));
    chatBaru();
    gambarBicara();
    ke('bicara');
    detik();
    rekamKalauSiap(o);
}

function rekamKalauSiap(o) {
    if (!o.rekaman && o.tersambung && o.mulai && o.aliranLawan && S.mik) o.rekaman = perekam([S.mik, o.aliranLawan]);
}

function keadaanSambungan(o, keadaan) {
    if (S.obr !== o) return;
    if (keadaan === 'connected') {
        clearTimeout(o.batasSambung);
        clearTimeout(o.batasPutus);
        S.gagalBeruntun = 0;
        if (!o.tersambung) api('tersambung', { id: o.id }).catch(() => {});
        o.tersambung = true;
        o.sambung = false;
        rekamKalauSiap(o);
    } else if (keadaan === 'disconnected') {
        o.sambung = true;
        o.batasPutus = setTimeout(() => S.obr === o && akhiriKeSelesai('putus'), 15000);
    } else if (keadaan === 'failed') {
        if (o.tersambung) akhiriKeSelesai('putus');
        else gagalSambung(o);
    }
    gambarBicara();
}

function gagalSambung(o) {
    akhiriSesi('gagal');
    if (++S.gagalBeruntun >= 3) {
        S.gagalBeruntun = 0;
        ke('depan');
        return pesan('Suara tidak bisa tersambung. Coba jaringan lain.');
    }
    pesan('Suara gagal tersambung, mencari lagi');
    cari({ dari: o.id });
}

/* ---------- menutup ---------- */
/** Menghentikan media sambungan yang berjalan, tanpa memberi tahu server. */
function selesaiLokal() {
    const o = S.obr;
    if (!o) return null;
    S.obr = null;
    S.lalu = o;
    clearInterval(o.hitung);
    clearTimeout(o.batasSambung);
    clearTimeout(o.batasPutus);
    o.lama = o.mulai ? Math.max(1, Math.round((Date.now() - o.mulai) / 1000)) : 0;
    o.klip = o.rekaman ? o.rekaman.selesai() : Promise.resolve([]);
    o.panggilan?.tutup();
    o.ukurLawan?.lepas();
    $('#suara-lawan').srcObject = null;
    if (o.mulai) catatRiwayat(o);
    return o;
}

function akhiriSesi(alasan) {
    const o = selesaiLokal();
    if (o) api('akhiri', { id: o.id, alasan }).catch(() => {});
    return o;
}

function akhiriKeSelesai(alasan) {
    const o = akhiriSesi(alasan);
    if (o) layarSelesai(o);
}

function layarSelesai(o) {
    if (!o.mulai) return ke('depan');
    isiNama(o);
    $('#selesai .judul').textContent = o.mode === 'chat' ? 'Chat berakhir' : 'Telepon berakhir';
    $('#blokir-teks').textContent = `Blokir ${o.nama}`;
    $('#lapor-teks').textContent = `Laporkan ${o.nama}`;
    $('#blokir').disabled = false;
    $('#selesai [data-buka=lapor]').disabled = false;
    segmen($('#nilai'), ['Enak', 'Biasa', 'Tidak nyaman'], '', (nilai) => api('nilai', { id: o.id, nilai }).catch(() => {}));
    ke('selesai');
}

function lawanMengakhiri() {
    const o = selesaiLokal();
    if (!o) return;
    if (!o.mulai) {
        pesan('Tidak jadi tersambung, mencari lagi');
        return cari({ dari: o.id });
    }
    layarSelesai(o);
}

/* ---------- di dalam telepon ---------- */
function gambarBicara() {
    const o = S.obr;
    if (!o || o.mode !== 'telepon') return;
    $('#bisu').setAttribute('aria-pressed', !!o.bisu);
    const t = o.sambung ? ['clock', 'Menyambung ulang']
        : !o.tersambung ? ['clock', 'Menyambungkan suara']
            : o.lawanJeda ? ['clock', `${o.nama} sedang dijeda`]
                : o.lawanBisu || o.sunyi ? ['micoff', `Mikrofon ${o.nama} mungkin mati`]
                    : o.bisu ? ['micoff', 'Mikrofonmu mati'] : null;
    const kabar = $('#kabar');
    kabar.hidden = !t;
    if (t && kabar.dataset.isi !== t[1]) {
        kabar.dataset.isi = t[1];
        kabar.innerHTML = `${ik(t[0])}<span>${aman(t[1])}</span>`;
    }
}

function kirimKeadaan(jeda) {
    const o = S.obr;
    if (o?.mode === 'telepon') api('keadaan', { id: o.id, bisu: !!o.bisu, jeda }).catch(() => {});
}

let kunciLayar = null;

async function jagaLayar() {
    if (kunciLayar || !navigator.wakeLock) return;
    try {
        kunciLayar = await navigator.wakeLock.request('screen');
        kunciLayar.addEventListener('release', () => (kunciLayar = null));
    } catch { /* ditolak browser, tidak apa-apa */ }
}

function lepasLayar() {
    kunciLayar?.release().catch(() => {});
    kunciLayar = null;
}

/* ---------- chat ---------- */
function gelembung(siapa, teks) {
    const d = document.createElement('div');
    d.className = `gel ${siapa}`;
    d.textContent = teks;
    const w = $(S.obr?.mode === 'telepon' ? '#isi-tel' : '#isi-chat');
    w.append(d);
    w.scrollTop = w.scrollHeight;
    if (siapa !== 'info' && S.obr) S.obr.chat = [...S.obr.chat, [siapa, teks]].slice(-30);
}

function lencana() {
    const b = $('#lencana');
    b.hidden = !S.obr?.belum;
    b.textContent = S.obr?.belum || '';
}

function bukaChat(v) {
    if (!S.obr) return;
    S.obr.chatBuka = v;
    $('#bicara').classList.toggle('dengan-chat', v);
    if (v) {
        S.obr.belum = 0;
        lencana();
        const w = $('#isi-tel');
        w.scrollTop = w.scrollHeight;
    }
}

function chatBaru() {
    // Pesan yang datang saat hitung mundur tetap dipertahankan.
    const awal = S.obr.chat;
    $('#isi-tel').textContent = '';
    $('#teks-tel').value = '';
    S.obr.chat = [];
    bukaChat(false);
    gelembung('info', 'Telepon tetap jalan. Pesan tidak disimpan di server.');
    awal.forEach(([s, t]) => gelembung(s, t));
    lencana();
}

function mulaiChat() {
    $('#isi-chat').textContent = '';
    $('#teks').value = '';
    ketikLawan(false);
    gelembung('info', 'Kalian tersambung. Pesan tidak disimpan di server.');
}

function ketikLawan(v) {
    if (S.obr) S.obr.mengetik = v;
    $('#ob-sub').textContent = v ? 'sedang mengetik...' : S.obr ? besar(topik(S.obr)) : '';
}

async function kirimPesan(input) {
    const o = S.obr;
    const teks = input.value.trim();
    if (!o || !teks) return;
    input.value = '';
    sedangKetik(false);
    try {
        await api('pesan', { id: o.id, teks });
        if (S.obr === o) gelembung('aku', teks);
    } catch (e) {
        input.value = teks;
        pesan(e.status === 429 ? 'Terlalu cepat. Tunggu sebentar.' : 'Pesan tidak terkirim');
    }
}

let ketikAktif = false;
let ketikBerhenti;

function sedangKetik(v) {
    clearTimeout(ketikBerhenti);
    if (v) ketikBerhenti = setTimeout(() => sedangKetik(false), 2000);
    if (v === ketikAktif || !S.obr) return;
    ketikAktif = v;
    api('ketik', { id: S.obr.id, aktif: v }).catch(() => {});
}

/* ---------- blokir dan lapor ---------- */
function blokir(o) {
    tandaiRiwayat(o.id, 'Diblokir');
    return api('blokir', { id: o.id }).catch(() => pesan('Gagal memblokir'));
}

/** target: sambungan yang baru selesai, atau satu baris riwayat. */
async function bukaLapor(target, dariRiwayat = false) {
    const n = target.nama;
    await blokir(target); // langsung diblokir, baru pilih alasan
    const klip = target.klip ? await target.klip : [];
    const chat = target.chat || [];
    const bukti = chat.length ? (klip.length ? 'Sertakan 60 detik dan chat' : 'Sertakan isi chat') : klip.length ? 'Sertakan 60 detik terakhir' : '';
    lembar(`Laporkan ${n}`, `<p class="sub">${dariRiwayat ? `${aman(n)} langsung diblokir.` : `${target.mode === 'chat' ? 'Chat sudah ditutup' : 'Telepon sudah diputus'} dan ${aman(n)} diblokir.`}</p>
      <div class="grup" role="radiogroup" aria-label="Alasan" id="alasan">${ALASAN.map((a) => `<button class="baris" role="radio" aria-checked="false" data-alasan="${a}"><span>${a}</span><span class="radio">${ik('check')}</span></button>`).join('')}</div>
      ${bukti ? `<div class="grup"><button class="baris" role="switch" aria-checked="true" id="bukti"><span>${bukti}</span><span class="sakelar"></span></button></div>` : ''}
      <button class="tombol" id="kirim-lapor" disabled>Kirim laporan</button>`);
    if (!dariRiwayat) {
        $('#blokir').disabled = true;
        $('#blokir-teks').textContent = `${n} diblokir`;
    }

    $('#kirim-lapor').onclick = async (e) => {
        e.stopPropagation();
        const alasan = $('#alasan [aria-checked=true]')?.dataset.alasan;
        if (!alasan) return;
        const tombol = $('#kirim-lapor');
        tombol.disabled = true;
        const f = new FormData();
        f.append('id', target.id);
        f.append('alasan', alasan);
        if ($('#bukti')?.getAttribute('aria-checked') === 'true') {
            if (chat.length) f.append('chat', JSON.stringify(chat));
            klip.forEach((b, i) => f.append('klip[]', b, `klip${i}.${b.type.includes('mp4') ? 'mp4' : 'webm'}`));
        }
        try {
            await api('lapor', f);
        } catch {
            tombol.disabled = false;
            return pesan('Laporan gagal terkirim. Coba lagi.');
        }
        tandaiRiwayat(target.id, 'Dilaporkan');
        if (dariRiwayat) {
            tampilkan('riwayat');
            return pesan('Laporan terkirim');
        }
        $('#selesai [data-buka=lapor]').disabled = true;
        lembar('Laporan terkirim', `<p class="sub">Kamu dan ${aman(n)} tidak akan dipasangkan lagi.</p><div class="dua"><button class="tombol kedua" data-ke="depan">Ke depan</button><button class="tombol" data-ke="cari">Berikutnya</button></div>`);
    };
}

function bukaBaris(i) {
    const r = riwayat()[i];
    if (!r) return;
    lembar(r.n, `<p class="sub angka">${r.t}, ${lamaKata(r.l)}, pukul ${halaman.jam(r.w)}</p><div class="grup">
      <button class="baris" id="rw-blokir" ${r.s ? 'disabled' : ''}>${ik('larang')}<span>${r.s ? `${aman(r.n)} sudah diblokir` : `Blokir ${aman(r.n)}`}</span></button>
      <button class="baris" id="rw-lapor" ${r.s === 'Dilaporkan' ? 'disabled' : ''}>${ik('bendera')}<span>${r.s === 'Dilaporkan' ? 'Sudah dilaporkan' : `Laporkan ${aman(r.n)}`}</span></button></div>`);
    const target = { id: r.id, nama: r.n, mode: r.t === 'Chat' ? 'chat' : 'telepon' };
    $('#rw-blokir').onclick = async () => {
        await blokir(target);
        tampilkan('riwayat');
        pesan(`${r.n} diblokir`);
    };
    $('#rw-lapor').onclick = () => bukaLapor(target, true);
}

async function muatBlokir() {
    halaman.daftarBlokir(null);
    try {
        halaman.daftarBlokir(await api('blokir'));
    } catch {
        halaman.daftarBlokir([]);
        pesan('Daftar tidak bisa dimuat');
    }
}

function bukaMenu() {
    lembar('Menu', `<div class="grup">${[['clock', 'Riwayat', 'riwayat'], ['larang', 'Daftar blokir', 'daftarblokir'], ['mic', 'Cek mikrofon', 'mik'], ['bantu', 'Bantuan', 'bantuan'], ['doc', 'Aturan', 'aturan'], ['lock', 'Privasi dan hapus data', 'privasi']]
        .map(([i, t, h]) => `<button class="baris" data-h="${h}">${ik(i)}<span>${t}</span>${chev()}</button>`).join('')}</div>`);
}

/* ---------- pesan dari server ---------- */
function terima(nama, d) {
    const o = S.obr;
    const milik = o && d.id === o.id;
    if (nama === 'ketemu') return terimaKetemu(d);
    if (nama === 'sinyal') {
        if (milik && o.panggilan) o.panggilan.terima(d.jenis, d.data);
        else (S.sinyalTunda[d.id] ||= []).push(d);
        return;
    }
    if (nama === 'tab_baru') {
        if (d.tab !== S.tab && (S.obr || S.layar === 'cari')) {
            selesaiLokal();
            ke('depan');
            pesan('takkenal dibuka di tab lain');
        }
        return;
    }
    if (nama === 'sanksi') return muatStatus();
    if (nama === 'tutup_layanan') return tampilPenuh('rawat');
    if (!milik) return;
    if (nama === 'berakhir') return lawanMengakhiri();
    if (nama === 'pesan') {
        gelembung('dia', d.teks);
        if (o.mode === 'telepon' && !o.chatBuka) {
            o.belum++;
            lencana();
        }
        if (o.mode === 'chat') ketikLawan(false);
        return;
    }
    if (nama === 'ketik' && o.mode === 'chat') return ketikLawan(d.aktif);
    if (nama === 'keadaan') {
        o.lawanBisu = d.bisu;
        o.lawanJeda = d.jeda;
        gambarBicara();
    }
}

/* ---------- status dan denyut ---------- */
async function muatStatus() {
    const r = await api('status').catch(() => null);
    if (!r) {
        $('#online').textContent = 'Tidak tersambung';
        return null;
    }
    kanalSiap ||= sambungkan(r.kanal, terima);
    $('#online').textContent = `${r.online} orang online`;
    if (r.sanksi) {
        if (['depan', 'penuh'].includes(S.layar) || S.obr || S.layar === 'cari') tampilTangguh(r.sanksi);
        else if (S.layar === 'tangguh') { S.sanksi = r.sanksi; halaman.tangguh(r.sanksi); }
        S.sanksi = r.sanksi;
    } else if (S.layar === 'tangguh') {
        S.sanksi = null;
        ke('depan');
    }
    if (r.tutup && S.layar === 'depan') tampilPenuh('rawat');
    return r;
}

async function denyut() {
    const idObr = S.obr?.id;
    const r = await api('denyut', {}).catch(() => null);
    if (!r) return;
    if (r.sanksi) return tampilTangguh(r.sanksi);
    if (r.tutup) return tampilPenuh('rawat');
    if (S.layar === 'cari' && !S.obr) {
        if (r.obrolan) terimaKetemu(r.obrolan);
        else if (!r.antre && !S.mengantre) cari(); // antrean terbuang (misalnya laptop sempat tidur)
    } else if (idObr && S.obr?.id === idObr && r.obrolan?.id !== idObr) {
        lawanMengakhiri(); // pesan "berakhir" terlewat
    }
}

function detik() {
    const o = S.obr;
    if (o?.mulai) {
        const d = Math.floor((Date.now() - o.mulai) / 1000);
        $$('.durasi').forEach((e) => (e.textContent = mmss(d)));
    }
}

let hitungDetik = 0;

setInterval(() => {
    hitungDetik++;
    detik();
    const o = S.obr;
    if (S.layar === 'cari') {
        subCari();
        if (!S.kosong && Date.now() - S.cariSejak >= 60000) {
            S.kosong = true;
            gambarCari();
        }
        if (hitungDetik % 3 === 0) denyut();
    } else if (o) {
        if (o.mode === 'telepon' && o.tersambung && o.mulai) {
            if (o.ukurLawan?.level() > 0) o.suaraLawan = Date.now();
            o.sunyi = Date.now() - o.suaraLawan > 20000;
            gambarBicara();
        }
        if (hitungDetik % 10 === 0) denyut();
    } else if (hitungDetik % 20 === 0 && ['depan', 'tangguh', 'penuh', 'selesai'].includes(S.layar)) {
        muatStatus();
    }
}, 1000);

/* ---------- minat ---------- */
function gambarMinat() {
    const t = $('#tag');
    t.textContent = '';
    S.minat.forEach((m, i) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'tag';
        b.textContent = `${m} \u00d7`;
        b.setAttribute('aria-label', `Hapus minat ${m}`);
        b.onclick = (e) => {
            e.stopPropagation();
            S.minat.splice(i, 1);
            gambarMinat();
        };
        t.append(b);
    });
    $('#minat').hidden = S.minat.length >= 3;
    simpan('minat', S.minat);
}

function tambahMinat() {
    const e = $('#minat');
    const m = e.value.replace(/,/g, '').trim().toLowerCase();
    e.value = '';
    if (m && S.minat.length < 3 && !S.minat.includes(m)) {
        S.minat.push(m);
        gambarMinat();
    }
}

/* ---------- ketukan ---------- */
function mulai(mode) {
    tambahMinat();
    siapkanKonteks();
    S.mode = mode;
    S.gagalBeruntun = 0;
    cari();
}

const aturTombolMulai = () => {
    $$('.mulai').forEach((b) => (b.disabled = !$('#umur').checked));
    simpan('umur', $('#umur').checked);
};

function pindahKe(tujuan) {
    const dari = S.layar;
    if (tujuan === 'telinga') {
        ke('telinga');
        $('#geser').value = 0;
        return posGeser();
    }
    if (tujuan === 'cari') {
        if (S.lalu && !S.obr) S.mode = S.lalu.mode;
        akhiriSesi('berikutnya');
        siapkanKonteks();
        return cari();
    }
    if (tujuan === 'selesai') return akhiriKeSelesai('tutup');
    if (tujuan === 'depan') {
        if (dari === 'cari') batalCari();
        akhiriSesi('batal');
        ke('depan');
        return muatStatus();
    }
}

async function klik(e) {
    const q = (s) => e.target.closest(s);
    let b;
    if (q('.taut')) e.preventDefault();
    if (q('[data-kembali]')) return kembali();
    if ((b = q('[data-h]'))) return buka(b.dataset.h);
    if ((b = q('[data-mik]'))) {
        if (b.dataset.mik === 'cari') { TUMPUK.length = 0; return cari(); }
        b.disabled = true;
        if (await ambilMik()) {
            S.modeMik = 'siap';
            halaman.mik('siap');
        }
        b.disabled = false;
        return;
    }
    if ((b = q('[data-rw]'))) return bukaBaris(Number(b.dataset.rw));
    if ((b = q('[data-lepas]'))) {
        await api(`blokir/${b.dataset.lepas}`, {}, 'DELETE').catch(() => {});
        muatBlokir();
        return pesan('Blokir dibuka');
    }
    if ((b = q('[data-ke]'))) return pindahKe(b.dataset.ke);
    if (q('[data-tutup]')) return tutupLembar();
    if ((b = q('[data-buka]'))) return b.dataset.buka === 'menu' ? bukaMenu() : bukaLapor(S.lalu);
    if (q('#tetap')) { S.kosong = false; S.cariSejak = Date.now(); return gambarCari(); }
    if (q('#buka-chat')) return bukaChat(true);
    if (q('#tutup-chat')) return bukaChat(false);
    if (q('#bisu')) {
        const o = S.obr;
        if (!o) return;
        o.bisu = !o.bisu;
        S.mik.getAudioTracks().forEach((t) => (t.enabled = !o.bisu));
        kirimKeadaan(false);
        return gambarBicara();
    }
    if (q('#lapor-cepat') || q('#lapor-chat') || q('#lapor-tel')) {
        const o = selesaiLokal(); // blokir di server sekaligus mengakhiri sambungan
        if (!o) return;
        if (!o.mulai) o.mulai = Date.now();
        layarSelesai(o);
        return bukaLapor(o);
    }
    if (q('#blokir')) {
        $('#blokir').disabled = true;
        $('#blokir-teks').textContent = `${S.lalu.nama} diblokir`;
        return blokir(S.lalu);
    }
    if ((b = q('#alasan .baris'))) {
        [...$('#alasan').children].forEach((c) => c.setAttribute('aria-checked', c === b));
        return ($('#kirim-lapor').disabled = false);
    }
    if ((b = q('#bukti'))) return b.setAttribute('aria-checked', b.getAttribute('aria-checked') !== 'true');
    if (q('#hapus')) {
        return lembar('Hapus data?', '<p class="sub">Riwayat, daftar blokir, dan pilihanmu hilang dari perangkat ini. Sanksi tetap berlaku.</p><button class="tombol tutup" id="hapus-ya">Hapus data</button><button class="tombol kedua" data-tutup style="margin-top:10px">Batal</button>');
    }
    if (q('#hapus-ya')) {
        const beres = await api('hapus-data', {}).then(() => true).catch(() => false);
        if (!beres) return pesan('Gagal menghapus. Coba lagi.');
        Object.keys(localStorage).filter((k) => k.startsWith('tk.')).forEach((k) => localStorage.removeItem(k));
        sessionStorage.setItem('tk.pesan', 'Data di perangkat ini dihapus');
        return location.reload();
    }
    if (q('#banding')) {
        lembar('Ajukan banding', '<label class="sub" for="alasan-b">Ceritakan yang terjadi. Banding hanya bisa sekali.</label><textarea id="alasan-b" maxlength="500" rows="5"></textarea><button class="tombol" id="kirim-b" disabled>Kirim banding</button>');
        $('#alasan-b').oninput = (v) => ($('#kirim-b').disabled = v.target.value.trim().length < 10);
        return;
    }
    if (q('#kirim-b')) {
        const ok = await api('banding', { teks: $('#alasan-b').value.trim() }).then(() => true).catch(() => false);
        if (!ok) return pesan('Banding gagal terkirim');
        tutupLembar();
        await muatStatus();
        return pesan('Banding terkirim');
    }
    if (q('#salin')) {
        navigator.clipboard?.writeText(location.href).then(() => ($('#salin span').textContent = 'Tautan tersalin'))
            .catch(() => pesan(location.href));
    }
}

function posGeser() {
    const g = $('#geser');
    const lebar = $('.geser').clientWidth - 64;
    $('.geser b').style.transform = `translateX(${(Math.max(0, lebar) * g.value) / 100}px)`;
}

function pasang() {
    const app = $('#app');
    pasangIkon();
    app.addEventListener('click', klik);
    $('#minat').onkeydown = (e) => {
        if (e.key === 'Enter' || e.key === ',') {
            e.preventDefault();
            tambahMinat();
        }
    };
    $('#minat').onchange = tambahMinat;
    $('#umur').onchange = aturTombolMulai;
    $('#mulai').onclick = () => mulai('telepon');
    $('#mulai-chat').onclick = () => mulai('chat');
    $('#tulis').onsubmit = (e) => { e.preventDefault(); kirimPesan($('#teks')); };
    $('#tulis-tel').onsubmit = (e) => { e.preventDefault(); kirimPesan($('#teks-tel')); };
    $('#teks').oninput = (e) => sedangKetik(e.target.value !== '');

    // lembar chat bisa ditarik ke bawah untuk kembali ke telepon
    const h = $('#gagang');
    const l = $('#lembar-chat');
    let awal = null;
    h.onpointerdown = (e) => {
        if (e.target.closest('button')) return;
        awal = e.clientY;
        h.setPointerCapture(e.pointerId);
    };
    h.onpointermove = (e) => awal !== null && (l.style.transform = `translateY(${Math.max(0, e.clientY - awal)}px)`);
    h.onpointerup = h.onpointercancel = (e) => {
        if (awal === null) return;
        const d = e.clientY - awal;
        awal = null;
        l.style.transform = '';
        if (d > 60) bukaChat(false);
    };

    $('#geser').oninput = () => { posGeser(); if (+$('#geser').value >= 95) ke('bicara'); };
    $('#geser').onchange = () => { if (+$('#geser').value < 95) { $('#geser').value = 0; posGeser(); } };

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !tutupLembar() && S.obr?.chatBuka) bukaChat(false);
        jagaFokus(e);
    });

    let sembunyi;
    document.addEventListener('visibilitychange', () => {
        clearTimeout(sembunyi);
        if (document.hidden) {
            // Di HP, pindah aplikasi saat mencari: keluar dari antrean supaya pasangannya tidak dapat orang kosong.
            if (S.layar === 'cari' && matchMedia('(pointer:coarse)').matches) {
                sembunyi = setTimeout(() => {
                    if (S.layar !== 'cari') return;
                    batalCari();
                    ke('depan');
                    pesan('Pencarian dihentikan karena kamu pindah aplikasi');
                }, 15000);
            }
        } else {
            siapkanKonteks();
            if (S.layar === 'bicara' || S.layar === 'telinga') jagaLayar();
        }
    });
    addEventListener('pagehide', () => (S.obr || S.layar === 'cari') && pamit());

    mulaiGaris(app, $('#kabel'), () => {
        const o = S.obr;
        const l2 = S.layar;
        const s = { layar: l2, a: 1.1, b: 1.2, ma: 0, mb: 0, levelAku: 0, levelDia: 0 };
        if (l2 === 'ketemu' || l2 === 'obrolan') s.a = s.b = 0.5;
        if (l2 === 'bicara' && o) {
            s.a = s.b = 0.5;
            if (o.bisu) s.ma = 1;
            if (o.lawanBisu || o.lawanJeda) s.mb = 1;
            if (o.sambung || !o.tersambung) { s.a = 0.38; s.b = 0.62; s.mb = 1; }
            if (!o.bisu) s.levelAku = S.ukurMik?.level() || 0;
            if (!o.lawanBisu && !o.lawanJeda) s.levelDia = o.ukurLawan?.level() || 0;
        }
        if (l2 === 'obrolan' && o) {
            s.levelAku = $('#teks').value ? 11 : 0;
            s.levelDia = o.mengetik ? 11 : 0;
        }
        if (l2 === 'selesai') { s.a = 0.3; s.b = 0.7; }
        if (l2 === 'mik' && (S.modeMik === 'siap' || S.modeMik === 'cek')) s.levelAku = S.ukurMik?.level() || 0;
        if (l2 === 'tangguh' || (l2 === 'mik' && (S.modeMik === 'tolak' || S.modeMik === 'hilang'))) { s.a = 0.4; s.ma = 1; }
        return s;
    });
}

async function awali() {
    pasang();
    gambarMinat();
    $('#umur').checked = baca('umur', false);
    aturTombolMulai();
    const tunda = sessionStorage.getItem('tk.pesan');
    if (tunda) {
        sessionStorage.removeItem('tk.pesan');
        pesan(tunda);
    }
    if (/Instagram|FBAN|FBAV|FB_IAB|TikTok|musical_ly|Line\/|WhatsApp/i.test(navigator.userAgent)) {
        halaman.browser('aplikasi');
        ke('browser');
    }
    muatStatus();
}

awali();
