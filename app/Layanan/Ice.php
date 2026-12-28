<?php

namespace App\Layanan;

use Illuminate\Support\Str;

/** Setelan WebRTC dan penyaring sinyal supaya alamat IP tidak sampai ke lawan bicara. */
class Ice
{
    public static function setelan(): array
    {
        $server = [];
        $urls = config('takkenal.turn.urls');
        $rahasia = config('takkenal.turn.rahasia');

        if ($urls && $rahasia) {
            // Kredensial TURN berumur pendek (coturn: use-auth-secret).
            $nama = (time() + config('takkenal.turn.umur')).':'.Str::random(8);
            $server[] = [
                'urls' => $urls,
                'username' => $nama,
                'credential' => base64_encode(hash_hmac('sha1', $nama, $rahasia, true)),
            ];
        }

        return ['iceServers' => $server, 'iceTransportPolicy' => config('takkenal.relay_saja') ? 'relay' : 'all'];
    }

    /** Null berarti sinyal ini tidak boleh diteruskan. */
    public static function saring(string $jenis, string $data): ?string
    {
        if (! config('takkenal.relay_saja')) {
            return $data;
        }

        if ($jenis === 'candidate') {
            $k = json_decode($data, true);
            if (! is_array($k) || ! is_string($k['candidate'] ?? null)) {
                return null;
            }
            $baris = self::kandidat($k['candidate']);

            return $baris === null ? null : json_encode([
                'candidate' => $baris,
                'sdpMid' => $k['sdpMid'] ?? null,
                'sdpMLineIndex' => $k['sdpMLineIndex'] ?? null,
            ]);
        }

        $hasil = [];
        foreach (preg_split('/\r\n|\n|\r/', $data) as $baris) {
            if (preg_match('/^\s*a=candidate:/i', $baris)) {
                $bersih = self::kandidat(substr(ltrim($baris), 2));
                if ($bersih !== null) {
                    $hasil[] = 'a='.$bersih;
                }

                continue;
            }
            $hasil[] = preg_replace(
                ['/^(c=IN) IP[46] \S+/i', '/^(a=rtcp:\d+ IN) IP[46] \S+/i', '/^(o=\S+ \S+ \S+ IN) IP[46] \S+/i'],
                '$1 IP4 0.0.0.0',
                $baris
            );
        }

        return implode("\r\n", $hasil);
    }

    private static function kandidat(string $c): ?string
    {
        if ($c === '') {
            return ''; // tanda akhir pengumpulan kandidat
        }
        if (! preg_match('/ typ relay( |$)/', $c)) {
            return null;
        }

        return preg_replace('/ raddr \S+ rport \d+/', ' raddr 0.0.0.0 rport 0', $c);
    }
}
