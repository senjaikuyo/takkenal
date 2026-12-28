<?php

return [
    // Tanpa tanda hidup selama ini, perangkat dianggap putus.
    'batas_hidup' => 25,
    // Lama mencari yang minatnya sama, sesudahnya siapa saja.
    'tunggu_minat' => 10,
    // Orang yang sama tidak dipasangkan lagi selama sekian jam. 0 = boleh (uji lokal).
    'jeda_bertemu_jam' => (int) env('TAKKENAL_JEDA_BERTEMU_JAM', 24),
    'mulai_per_menit' => 20,

    // Pengaman server. Di atas ini telepon baru ditolak dengan "Sedang penuh".
    'maks_telepon' => (int) env('TAKKENAL_MAKS_TELEPON', 100),
    'kuota_gb' => (int) env('TAKKENAL_KUOTA_GB', 500),
    'berhenti_persen' => 90,
    'mb_per_jam' => 50,

    // true: suara hanya lewat TURN, alamat IP tidak sampai ke lawan bicara.
    // false hanya untuk uji di komputer sendiri yang belum punya coturn.
    'relay_saja' => (bool) env('TAKKENAL_RELAY_SAJA', true),
    'turn' => [
        'urls' => array_values(array_filter(explode(',', (string) env('TAKKENAL_TURN_URLS', '')))),
        'rahasia' => env('TAKKENAL_TURN_SECRET'),
        'umur' => 600,
    ],

    'tahan_jumlah_pelapor' => 3,
    'klip_simpan_hari' => 30,
];
