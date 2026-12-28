<?php

namespace App\Http\Middleware;

use App\Models\Perangkat;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class KenaliPerangkat
{
    private const UMUR_MENIT = 60 * 24 * 90;

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->cookie('tk');
        $perangkat = is_string($token) && $token !== ''
            ? Perangkat::firstWhere('token_hash', hash('sha256', $token))
            : null;

        if (! $perangkat) {
            $kunci = 'perangkat-baru:'.$request->ip();
            abort_if(RateLimiter::tooManyAttempts($kunci, 30), 429, 'Terlalu banyak perangkat baru dari jaringan ini.');
            RateLimiter::hit($kunci, 3600);

            $token = Str::random(48);
            $perangkat = Perangkat::create([
                'kode' => Perangkat::kodeBaru(),
                'token_hash' => hash('sha256', $token),
                'status' => 'aktif',
                'hidup_pada' => now(),
            ]);
        } elseif (! $perangkat->hidup_pada || $perangkat->hidup_pada->lt(now()->subSeconds(5))) {
            $perangkat->forceFill(['hidup_pada' => now()])->save();
        }

        Cookie::queue(cookie('tk', $token, self::UMUR_MENIT));
        $request->attributes->set('perangkat', $perangkat);

        return $next($request);
    }
}
