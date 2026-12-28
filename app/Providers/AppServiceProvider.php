<?php

namespace App\Providers;

use App\Models\Perangkat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Pengguna tanpa akun dikenali dari cookie perangkat (dipakai untuk kanal WebSocket).
        Auth::viaRequest('perangkat', function (Request $request) {
            $token = $request->cookie('tk');

            return is_string($token) && $token !== ''
                ? Perangkat::firstWhere('token_hash', hash('sha256', $token))
                : null;
        });
    }
}
