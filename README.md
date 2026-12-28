# takkenal

Telepon dan chat acak anonim di web. Tanpa akun. Laravel 13, Reverb, WebRTC.

## Jalankan di komputer sendiri

    composer install
    npm install
    copy .env.example .env      (lalu isi REVERB_APP_ID, REVERB_APP_KEY, REVERB_APP_SECRET)
    php artisan key:generate
    php artisan migrate
    npm run build

Dua proses, masing-masing di terminal sendiri:

    php artisan serve
    php artisan reverb:start --port=6001

Buka http://localhost:8000. Untuk mencoba berdua di satu komputer, buka juga http://127.0.0.1:8000
(dua alamat itu punya cookie terpisah, jadi dianggap dua perangkat).

## Admin

    php artisan takkenal:admin

Lalu masuk di /admin. Setiap baris di tabel users adalah admin.

## Tes

    php artisan test

## Sebelum dipakai orang lain

- Mikrofon hanya jalan di https (localhost dikecualikan). Membuka lewat alamat IP di HP tidak akan bisa.
- Pasang coturn, isi TAKKENAL_TURN_URLS dan TAKKENAL_TURN_SECRET, set TAKKENAL_RELAY_SAJA=true.
  Tanpa itu lawan bicara bisa melihat alamat IP.
- Set TAKKENAL_JEDA_BERTEMU_JAM=24 (lokal 0 supaya bisa diuji berulang).
- Jalankan reverb:start dan scheduler (php artisan schedule:work atau cron) sebagai layanan.
- Set APP_ENV=production, APP_DEBUG=false, SESSION_SECURE_COOKIE=true.
- Belum diuji di MySQL (lokal pakai SQLite).
