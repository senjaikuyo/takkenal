// Pembantu tampilan: pencarian elemen, ikon, lembar bawah, pesan singkat.
import { IKON } from './ikon';
import { bisaDitarik } from './tarik';

export const $ = (s) => document.querySelector(s);
export const $$ = (s) => [...document.querySelectorAll(s)];
export const ik = (n, kelas = 'i') => `<svg viewBox="0 0 24 24" class="${kelas}" aria-hidden="true">${IKON[n]}</svg>`;
export const chev = () => ik('chev', 'i chev');
export const aman = (t) => String(t).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
export const mmss = (d) => `${String(Math.floor(d / 60)).padStart(2, '0')}.${String(d % 60).padStart(2, '0')}`;
export const lamaKata = (d) => (d >= 60 ? `${Math.floor(d / 60)} menit ` : '') + `${d % 60} detik`;
export const besar = (t) => t.charAt(0).toUpperCase() + t.slice(1);

export function pasangIkon() {
    $$('svg[data-i]').forEach((e) => {
        e.innerHTML = IKON[e.dataset.i];
        e.setAttribute('aria-hidden', 'true');
    });
}

export function pesan(t) {
    const p = $('#tempat-pesan');
    p.innerHTML = `<div class="pesan">${aman(t)}</div>`;
    clearTimeout(pesan.t);
    pesan.t = setTimeout(() => (p.innerHTML = ''), 2600);
}

export function segmen(el, isi, kini, pilih) {
    el.innerHTML = isi.map((x) => `<button type="button" role="radio" aria-checked="${x === kini}">${x}</button>`).join('');
    el.onclick = (v) => {
        const b = v.target.closest('button');
        if (!b) return;
        [...el.children].forEach((c) => c.setAttribute('aria-checked', c === b));
        pilih?.(b.textContent);
    };
}

let fokusLama;

export function tutupLembar() {
    if (!$('#tempat-lembar').innerHTML) return false;
    $('#tempat-lembar').innerHTML = '';
    if (fokusLama?.isConnected) fokusLama.focus({ preventScroll: true });
    return true;
}

export function lembar(judul, isi) {
    fokusLama = document.activeElement;
    $('#tempat-lembar').innerHTML = `<div class="tirai" data-tutup></div><div class="lembar kaca" role="dialog" aria-modal="true" aria-label="${aman(judul)}">
      <div class="pegangan"></div><div class="kepala"><h2 class="t2">${aman(judul)}</h2><button class="bulat" data-tutup aria-label="Tutup">${ik('close')}</button></div>${isi}</div>`;
    bisaDitarik($('#tempat-lembar .lembar'), tutupLembar);
    $('.lembar [data-tutup]').focus({ preventScroll: true });
}

/** Tab tidak keluar dari lembar yang sedang terbuka. */
export function jagaFokus(e) {
    const l = $('.lembar');
    if (e.key !== 'Tab' || !l) return;
    const f = [...l.querySelectorAll('button:not(:disabled),textarea')];
    const [awal, akhir] = [f[0], f[f.length - 1]];
    if (e.shiftKey && document.activeElement === awal) {
        e.preventDefault();
        akhir.focus();
    } else if (!e.shiftKey && document.activeElement === akhir) {
        e.preventDefault();
        awal.focus();
    }
}
