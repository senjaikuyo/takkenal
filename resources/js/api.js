// Panggilan ke server. Token CSRF dibaca dari cookie supaya tetap segar di halaman yang lama terbuka.
export class GagalApi extends Error {
    constructor(status, data) {
        super(`api ${status}`);
        this.status = status;
        this.data = data;
    }
}

export function tokenXsrf() {
    const c = document.cookie.split('; ').find((x) => x.startsWith('XSRF-TOKEN='));
    return c ? decodeURIComponent(c.slice(11)) : '';
}

export async function api(jalur, isi, metode) {
    const opsi = {
        method: metode || (isi === undefined ? 'GET' : 'POST'),
        headers: { Accept: 'application/json', 'X-XSRF-TOKEN': tokenXsrf() },
        credentials: 'same-origin',
    };
    if (isi instanceof FormData) {
        opsi.body = isi;
    } else if (isi !== undefined) {
        opsi.headers['Content-Type'] = 'application/json';
        opsi.body = JSON.stringify(isi);
    }

    const r = await fetch(`/api/${jalur}`, opsi);
    const data = await r.json().catch(() => ({}));
    if (!r.ok) {
        if (r.status === 419) location.reload();
        throw new GagalApi(r.status, data);
    }
    return data;
}

/** Saat tab ditutup, permintaan biasa sering batal. Beacon tetap terkirim. */
export function pamit() {
    const f = new FormData();
    f.append('_token', document.querySelector('meta[name=csrf-token]').content);
    navigator.sendBeacon('/api/keluar', f);
}
