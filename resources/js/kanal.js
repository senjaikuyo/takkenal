// Kanal pribadi perangkat lewat Laravel Reverb.
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import { tokenXsrf } from './api';

const KEJADIAN = ['ketemu', 'sinyal', 'pesan', 'ketik', 'keadaan', 'berakhir', 'sanksi', 'tutup_layanan', 'tab_baru'];

/** Selesai setelah langganan berhasil, atau setelah 4 detik (denyut akan menyusulkan yang terlewat). */
export function sambungkan(kode, terima) {
    const cfg = JSON.parse(document.querySelector('meta[name=reverb]').content);
    // Lewat https, WebSocket menumpang di alamat yang sama (proxy meneruskan /app ke Reverb).
    const aman = location.protocol === 'https:';
    const port = aman ? Number(location.port) || 443 : cfg.port;
    const echo = new Echo({
        broadcaster: 'reverb',
        Pusher,
        key: cfg.key,
        wsHost: location.hostname,
        wsPort: port,
        wssPort: port,
        forceTLS: aman || cfg.tls,
        enabledTransports: ['ws', 'wss'],
        channelAuthorization: {
            endpoint: '/broadcasting/auth',
            transport: 'ajax',
            headersProvider: () => ({ 'X-XSRF-TOKEN': tokenXsrf() }),
        },
    });

    return new Promise((siap) => {
        const kanal = echo.private(`perangkat.${kode}`);
        KEJADIAN.forEach((nama) => kanal.listen(`.${nama}`, (data) => terima(nama, data)));
        kanal.subscribed(() => siap());
        setTimeout(siap, 4000);
    });
}
