// Lembar bawah ditarik turun untuk ditutup, dengan jari atau mouse.
// pegang: bagian yang bisa dipakai menarik (bawaannya seluruh lembar).
export function bisaDitarik(lembar, tutup, pegang = lembar) {
    let awal = null;
    let jarak = 0;
    let mulaiPada = 0;
    let ditarik = false;

    const mulai = (y, sasaran) => {
        ditarik = false;
        // Kalau isinya sedang digulir atau yang disentuh kolom ketik, biarkan seperti biasa.
        if (lembar.scrollTop > 0 || sasaran.closest('textarea,input')) return;
        awal = y;
        jarak = 0;
        mulaiPada = performance.now();
    };

    const gerak = (y) => {
        jarak = Math.max(0, y - awal);
        if (jarak > 6) ditarik = true;
        lembar.style.transition = 'none';
        lembar.style.userSelect = 'none';
        lembar.style.transform = `translateY(${jarak}px)`;
    };

    const lepas = () => {
        if (awal === null) return;
        awal = null;
        const kibas = jarak > 30 && jarak / (performance.now() - mulaiPada) > 0.5;
        lembar.style.userSelect = '';
        lembar.style.transition = 'transform .18s ease-out';
        setTimeout(() => (ditarik = false), 0); // setelah "click" bawaan mouse lewat
        if (jarak <= 80 && !kibas) {
            lembar.style.transform = '';
            return;
        }
        lembar.style.transform = 'translateY(110%)';
        setTimeout(() => {
            if (lembar.isConnected) tutup();
            lembar.style.transform = lembar.style.transition = '';
        }, 180);
    };

    pegang.addEventListener('touchstart', (e) => e.touches.length === 1 && mulai(e.touches[0].clientY, e.target), { passive: true });
    pegang.addEventListener('touchmove', (e) => {
        if (awal === null) return;
        const y = e.touches[0].clientY;
        if (y < awal && !ditarik) { // gerakan ke atas: itu menggulir
            awal = null;
            return;
        }
        e.preventDefault();
        gerak(y);
    }, { passive: false });
    pegang.addEventListener('touchend', lepas);
    pegang.addEventListener('touchcancel', lepas);

    pegang.addEventListener('pointerdown', (e) => {
        if (e.pointerType !== 'mouse' || e.button !== 0) return;
        mulai(e.clientY, e.target);
        if (awal === null) return;
        const ikut = (ev) => gerak(ev.clientY);
        const selesai = () => {
            removeEventListener('pointermove', ikut);
            removeEventListener('pointerup', selesai);
            removeEventListener('pointercancel', selesai);
            lepas();
        };
        addEventListener('pointermove', ikut);
        addEventListener('pointerup', selesai);
        addEventListener('pointercancel', selesai);
    });

    // Menarik yang dimulai di atas tombol tidak boleh dihitung sebagai menekan tombol itu.
    lembar.addEventListener('click', (e) => {
        if (!ditarik) return;
        e.preventDefault();
        e.stopPropagation();
    }, true);
}
