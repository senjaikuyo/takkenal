// Pintu https untuk mencoba takkenal di HP lewat WiFi yang sama. Hanya untuk uji, bukan untuk server.
//   node tools/uji-hp.mjs              pakai alamat WiFi komputer ini
//   node tools/uji-hp.mjs 192.168.1.6  pakai alamat tertentu
import { execFileSync, spawn } from 'node:child_process';
import { existsSync, mkdirSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import http from 'node:http';
import https from 'node:https';
import net from 'node:net';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const PINTU = 8443;
const APLIKASI = 8000;
const REVERB = 6001;
const AKAR = path.dirname(path.dirname(fileURLToPath(import.meta.url)));
const DIR = path.join(AKAR, 'storage/app/uji-https'); // diabaikan git
const berkas = (n) => path.join(DIR, n);

function alamatWifi() {
    const pribadi = /^(10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)/;
    const semua = Object.entries(os.networkInterfaces())
        .flatMap(([nama, daftar]) => daftar.map((a) => ({ nama, ...a })))
        .filter((a) => a.family === 'IPv4' && !a.internal && pribadi.test(a.address));
    const minta = process.argv[2];
    const pilih = minta ? semua.find((a) => a.address === minta)
        : semua.find((a) => /wi-?fi|wlan/i.test(a.nama)) || semua[0];
    if (!pilih) throw new Error('Tidak menemukan alamat WiFi/LAN. Sambungkan WiFi dulu.');

    return { ip: pilih.address, prefiks: Number(pilih.cidr.split('/')[1]) };
}

/** Sertifikat 30 hari khusus satu alamat. Kunci CA langsung dibuang supaya tidak bisa dipakai menerbitkan yang lain. */
function sertifikat(ip) {
    if (existsSync(berkas('ip.txt')) && readFileSync(berkas('ip.txt'), 'utf8') === ip) return;

    const openssl = ['openssl', 'C:/laragon/bin/git/mingw64/bin/openssl.exe', 'C:/Program Files/Git/mingw64/bin/openssl.exe']
        .find((o) => { try { execFileSync(o, ['version'], { stdio: 'ignore' }); return true; } catch { return false; } });
    if (!openssl) throw new Error('openssl tidak ditemukan.');
    const jalankan = (...a) => execFileSync(openssl, a, { cwd: DIR, stdio: 'pipe' });

    mkdirSync(DIR, { recursive: true });
    jalankan('req', '-x509', '-newkey', 'rsa:2048', '-nodes', '-days', '30', '-keyout', 'ca.key', '-out', 'ca.crt',
        '-subj', `/CN=takkenal uji ${ip}`, '-addext', 'basicConstraints=critical,CA:TRUE,pathlen:0', '-addext', 'keyUsage=critical,keyCertSign');
    jalankan('req', '-newkey', 'rsa:2048', '-nodes', '-keyout', 'server.key', '-out', 'server.csr', '-subj', `/CN=${ip}`);
    writeFileSync(berkas('server.ext'), [
        `subjectAltName=IP:${ip},IP:127.0.0.1,DNS:localhost`,
        'basicConstraints=CA:FALSE',
        'keyUsage=critical,digitalSignature,keyEncipherment',
        'extendedKeyUsage=serverAuth',
        'authorityKeyIdentifier=keyid',
    ].join('\n'));
    jalankan('x509', '-req', '-in', 'server.csr', '-CA', 'ca.crt', '-CAkey', 'ca.key', '-CAcreateserial',
        '-days', '30', '-extfile', 'server.ext', '-out', 'server.crt');
    for (const n of ['ca.key', 'ca.srl', 'server.csr', 'server.ext']) rmSync(berkas(n), { force: true });
    writeFileSync(berkas('ip.txt'), ip);
    console.log('Sertifikat baru dibuat. Kalau HP pernah memasang yang lama, pasang ulang.');
}

const terpakai = (port) => new Promise((beres) => {
    const s = net.connect(port, '127.0.0.1');
    s.once('connect', () => { s.destroy(); beres(true); });
    s.once('error', () => beres(false));
});

/** Aplikasi dan Reverb hanya mendengar di 127.0.0.1; dari WiFi hanya bisa lewat pintu ini. */
async function nyalakan() {
    const anak = [];
    const php = (...a) => anak.push(spawn('php', ['artisan', ...a], {
        cwd: AKAR,
        stdio: 'inherit',
        env: { ...process.env, APP_DEBUG: 'false' }, // halaman galat tidak boleh membocorkan isi kode ke jaringan
    }));
    if (await terpakai(APLIKASI)) console.log(`Port ${APLIKASI} sudah dipakai, server itu yang diteruskan.`);
    else php('serve', '--host=127.0.0.1', `--port=${APLIKASI}`, '--no-reload');
    if (await terpakai(REVERB)) console.log(`Port ${REVERB} sudah dipakai, Reverb itu yang diteruskan.`);
    else php('reverb:start', '--host=127.0.0.1', `--port=${REVERB}`);

    const tutup = () => { anak.forEach((p) => p.kill()); process.exit(); };
    process.on('SIGINT', tutup);
    process.on('SIGTERM', tutup);
}

const { ip, prefiks } = alamatWifi();
sertifikat(ip);
await nyalakan();

const izin = new net.BlockList();
izin.addSubnet(ip, prefiks);
izin.addAddress('127.0.0.1');
const dari = (soket) => (soket.remoteAddress || '').replace(/^::ffff:/, '');
const boleh = (soket) => izin.check(dari(soket));

function tajuk(req) {
    const h = Object.fromEntries(Object.entries(req.headers).filter(([k]) => !k.startsWith('x-forwarded') && k !== 'forwarded'));

    return { ...h, 'x-forwarded-proto': 'https', 'x-forwarded-for': dari(req.socket) };
}

function layani(req, res) {
    if (!boleh(req.socket)) return res.writeHead(403).end();
    if (req.url === '/uji-ca.crt') {
        res.writeHead(200, { 'content-type': 'application/x-x509-ca-cert' });

        return res.end(readFileSync(berkas('ca.crt')));
    }
    const terus = http.request({ host: '127.0.0.1', port: APLIKASI, method: req.method, path: req.url, headers: tajuk(req), agent: false }, (balas) => {
        res.writeHead(balas.statusCode, balas.headers);
        balas.pipe(res);
    });
    terus.on('error', () => res.headersSent ? res.destroy() : res.writeHead(502).end('Aplikasi belum jalan.'));
    req.pipe(terus);
}

/** Hanya WebSocket Reverb (/app/...) yang diteruskan. API penerbitan (/apps/...) tidak dibuka. */
function sambung(req, soket, awal) {
    soket.on('error', () => {});
    if (!boleh(soket) || !req.url.startsWith('/app/')) return soket.destroy();

    const hulu = net.connect(REVERB, '127.0.0.1', () => {
        const baris = [`${req.method} ${req.url} HTTP/1.1`];
        for (const [k, v] of Object.entries(tajuk(req))) baris.push(`${k}: ${v}`);
        hulu.write(`${baris.join('\r\n')}\r\n\r\n`);
        hulu.write(awal);
        soket.pipe(hulu).pipe(soket);
    });
    hulu.on('error', () => soket.destroy());
    soket.on('close', () => hulu.destroy());
    hulu.on('close', () => soket.destroy());
}

const kunci = { key: readFileSync(berkas('server.key')), cert: readFileSync(berkas('server.crt')) };
for (const alamat of [ip, '127.0.0.1']) {
    https.createServer(kunci, layani).on('upgrade', sambung).on('error', (e) => {
        console.error(e.code === 'EADDRINUSE' ? `Port ${PINTU} sudah dipakai: pintu uji HP sepertinya sudah jalan.` : e.message);
        process.exit(1);
    }).listen(PINTU, alamat);
}

console.log(`
Di HP (WiFi yang sama): https://${ip}:${PINTU}
Sertifikat untuk dipasang (kalau perlu): https://${ip}:${PINTU}/uji-ca.crt
Berhenti: Ctrl+C
`);
