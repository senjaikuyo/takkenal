// Mikrofon, pengukur suara untuk garis, sambungan WebRTC, dan rekaman 60 detik terakhir.
let konteks = null;

/** Harus dipanggil dari ketukan pengguna supaya browser mengizinkan audio. */
export function siapkanKonteks() {
    konteks ||= new (window.AudioContext || window.webkitAudioContext)();
    if (konteks.state === 'suspended') konteks.resume();
    return konteks;
}

export function bunyiKetemu() {
    if (!konteks) return;
    const t = konteks.currentTime;
    const o = konteks.createOscillator();
    const g = konteks.createGain();
    o.frequency.setValueAtTime(660, t);
    o.frequency.setValueAtTime(880, t + 0.12);
    g.gain.setValueAtTime(0.0001, t);
    g.gain.exponentialRampToValueAtTime(0.12, t + 0.02);
    g.gain.exponentialRampToValueAtTime(0.0001, t + 0.35);
    o.connect(g).connect(konteks.destination);
    o.start(t);
    o.stop(t + 0.4);
}

export const ambilAliran = () => navigator.mediaDevices.getUserMedia({
    audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true },
});

/** level() memberi 0 (hening) sampai 38 (keras), skala yang dipakai garis. */
export function pengukur(aliran) {
    const k = siapkanKonteks();
    const sumber = k.createMediaStreamSource(aliran);
    const an = k.createAnalyser();
    an.fftSize = 1024;
    sumber.connect(an);
    const data = new Float32Array(an.fftSize);
    return {
        level() {
            an.getFloatTimeDomainData(data);
            let jumlah = 0;
            for (let i = 0; i < data.length; i++) jumlah += data[i] * data[i];
            const rms = Math.sqrt(jumlah / data.length);
            return rms < 0.012 ? 0 : Math.min(38, 10 + (rms - 0.012) * 260);
        },
        lepas: () => sumber.disconnect(),
    };
}

/**
 * Merekam campuran dua suara di perangkat ini saja, dalam potongan 30 detik.
 * Yang disimpan hanya potongan sebelumnya dan yang sedang berjalan.
 */
export function perekam(aliran) {
    if (!window.MediaRecorder) return null;
    const k = siapkanKonteks();
    const campur = k.createMediaStreamDestination();
    const sumber = aliran.map((a) => {
        const s = k.createMediaStreamSource(a);
        s.connect(campur);
        return s;
    });
    const tipe = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4'].find((t) => MediaRecorder.isTypeSupported(t));
    let alat;
    let potongan = [];
    let sebelumnya = null;

    const mulai = () => {
        potongan = [];
        alat = new MediaRecorder(campur.stream, { mimeType: tipe, audioBitsPerSecond: 48000 });
        alat.ondataavailable = (e) => e.data.size && potongan.push(e.data);
        alat.start(1000);
    };
    const berhenti = () => new Promise((beres) => {
        if (!alat || alat.state === 'inactive') return beres(null);
        alat.onstop = () => beres(potongan.length ? new Blob(potongan, { type: tipe.split(';')[0] }) : null);
        alat.stop();
    });

    mulai();
    let ganti = setInterval(async () => {
        sebelumnya = await berhenti();
        if (ganti) mulai();
    }, 30000);

    return {
        async selesai() {
            clearInterval(ganti);
            ganti = null;
            const terakhir = await berhenti();
            sumber.forEach((s) => s.disconnect());
            return [sebelumnya, terakhir].filter(Boolean);
        },
    };
}

/**
 * Satu sambungan WebRTC. Sinyal diproses berurutan; kandidat yang datang
 * sebelum deskripsi lawan ditahan dulu.
 */
export function panggilan({ ice, mik, kirim, dengar, keadaan }) {
    const pc = new RTCPeerConnection(ice);
    mik.getAudioTracks().forEach((t) => pc.addTrack(t, mik));
    pc.onicecandidate = (e) => e.candidate && kirim('candidate', JSON.stringify(e.candidate.toJSON()));
    pc.ontrack = (e) => dengar(e.streams[0] || new MediaStream([e.track]));
    pc.onconnectionstatechange = () => keadaan(pc.connectionState);

    const tunda = [];
    let antrean = Promise.resolve();
    const berurutan = (kerja) => (antrean = antrean.then(kerja).catch((e) => console.warn('sinyal', e)));

    return {
        tawar: () => berurutan(async () => {
            await pc.setLocalDescription(await pc.createOffer());
            kirim('offer', pc.localDescription.sdp);
        }),
        terima: (jenis, data) => berurutan(async () => {
            if (jenis === 'candidate') {
                const k = JSON.parse(data);
                if (pc.remoteDescription) await pc.addIceCandidate(k).catch(() => {});
                else tunda.push(k);
                return;
            }
            await pc.setRemoteDescription({ type: jenis, sdp: data.endsWith('\n') ? data : `${data}\r\n` });
            for (const k of tunda.splice(0)) await pc.addIceCandidate(k).catch(() => {});
            if (jenis === 'offer') {
                await pc.setLocalDescription(await pc.createAnswer());
                kirim('answer', pc.localDescription.sdp);
            }
        }),
        tutup() {
            pc.onconnectionstatechange = null;
            pc.close();
        },
    };
}
