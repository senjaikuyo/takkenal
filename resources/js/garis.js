// Satu garis suara: lurus kalau hening, bergelombang dari sisi yang bicara.
// sumber() -> { layar, a, b, ma, mb, levelAku, levelDia }
export function mulaiGaris(app, cv, sumber) {
    const c = cv.getContext('2d');
    const tenang = matchMedia('(prefers-reduced-motion:reduce)');
    const gaya = getComputedStyle(document.documentElement);
    const warna = { aku: gaya.getPropertyValue('--utama'), dia: gaya.getPropertyValue('--navy'), mati: '#B4C4CE' };
    let W;
    const H = 160;
    const ukur = () => {
        const d = Math.min(2, devicePixelRatio || 1);
        W = app.clientWidth;
        cv.width = W * d;
        cv.height = H * d;
        c.setTransform(d, 0, 0, d, 0, 0);
    };
    new ResizeObserver(ukur).observe(app);
    ukur();

    // a: ujung garisku, b: ujung garis dia (0 kiri, 1 kanan); ma dan mb: 1 kalau mikrofonnya mati
    const K = { a: 1.1, b: 1.2, ma: 0, mb: 0, y: app.clientHeight / 2, p: -200 };
    const LAJU = {};
    const N = 300;
    const LANGKAH = 16;
    const CEPAT = 0.38;
    const rA = new Float32Array(N);
    const rB = new Float32Array(N);
    const suara = { a: 0, b: 0, a1: 0, b1: 0 };
    let lalu = 0;
    let sisa = 0;
    let fase = 0;

    // pegas tanpa pantulan: mulai dan berhenti pelan
    const pegas = (k, tuju, dt, w = 0.0095) => {
        const d = K[k] - tuju;
        const v = LAJU[k] || 0;
        const q = (v + w * d) * dt;
        const x = Math.exp(-w * dt);
        LAJU[k] = (v - w * q) * x;
        K[k] = tuju + (d + q) * x;
    };

    // satu langkah tetap 16 ms; dihaluskan dua kali supaya tidak ada sudut tajam
    const langkah = (A, B) => {
        const e = 1 - Math.exp(-LANGKAH / 105);
        suara.a1 += (A - suara.a1) * e;
        suara.b1 += (B - suara.b1) * e;
        suara.a += (suara.a1 - suara.a) * e;
        suara.b += (suara.b1 - suara.b) * e;
        rA.copyWithin(1, 0, N - 1);
        rB.copyWithin(1, 0, N - 1);
        rA[0] = suara.a;
        rB[0] = suara.b;
    };

    // besar suara di jarak x dari tepinya: merambat ke lawan bicara dan mengecil di jalan
    const halus = (d, x) => {
        x = Math.max(0, x);
        const i = tenang.matches ? 0 : Math.min(N - 2, (x / CEPAT + LANGKAH - sisa) / LANGKAH);
        const n = i | 0;
        return (d[n] + (d[n + 1] - d[n]) * (i - n)) * (1 - 0.6 * Math.min(1, x / W));
    };
    const ombak = (x) => 0.8 * Math.sin(x / 27 - fase) + 0.3 * Math.sin(x / 15.5 - fase * 1.35);

    let layar = '';
    const tinggi = (x) => {
        const A = halus(rA, x);
        const B = halus(rB, W - x);
        let y = 0;
        if (A > 0.02) y += A * ombak(x);
        if (B > 0.02) y += B * ombak(W - x);
        if (layar === 'cari' && !tenang.matches) {
            const q = (x - K.p) / 90;
            y += 18 * Math.exp(-q * q) * ombak(x);
        }
        return 80 + y;
    };

    const garis = (x0, x1, warnaGaris, mati) => {
        if (x1 - x0 < 2) return;
        c.lineWidth = 3.5;
        c.lineCap = c.lineJoin = 'round';
        c.beginPath();
        c.moveTo(x0, tinggi(x0));
        for (let x = x0 + 3; x < x1; x += 3) c.lineTo(x, tinggi(x));
        c.lineTo(x1, tinggi(x1));
        if (mati > 0.01) {
            c.globalAlpha = 1;
            c.strokeStyle = warna.mati;
            c.stroke();
        }
        if (mati < 0.99) {
            c.globalAlpha = 1 - mati;
            c.strokeStyle = warnaGaris;
            c.stroke();
        }
        c.globalAlpha = 1;
    };

    const lukis = (t) => {
        const dt = Math.min(50, t - lalu || LANGKAH);
        lalu = t;
        const s = sumber();
        layar = s.layar;
        for (const k of ['a', 'b', 'ma', 'mb']) pegas(k, s[k], dt);
        const ruang = document.querySelector(`#${layar} .ruang`);
        if (ruang) {
            const r = ruang.getBoundingClientRect();
            pegas('y', r.top - app.getBoundingClientRect().top + r.height / 2, dt);
        }
        K.p += dt * 0.28;
        if (K.p > W + 220) K.p = -220;
        if (!tenang.matches) fase += dt * 0.0095;
        const A = s.levelAku;
        const B = s.levelDia;
        for (sisa += dt; sisa >= LANGKAH; sisa -= LANGKAH) langkah(A, B);
        cv.style.transform = `translateY(${(K.y - 80).toFixed(2)}px)`;
        c.clearRect(0, 0, W, H);
        if (layar !== 'telinga' && ruang) {
            garis(-6, Math.min(W + 6, K.a * W), warna.aku, K.ma);
            if (K.b * W < W) garis(K.b * W, W + 6, warna.dia, K.mb);
        }
        requestAnimationFrame(lukis);
    };
    requestAnimationFrame(lukis);
}
