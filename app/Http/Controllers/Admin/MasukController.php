<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MasukController extends Controller
{
    public function form(): View
    {
        return view('admin.masuk');
    }

    public function masuk(Request $request): RedirectResponse
    {
        $data = $request->validate(['nama' => 'required|string', 'sandi' => 'required|string']);
        $kunci = 'masuk-admin:'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            throw ValidationException::withMessages(['nama' => 'Terlalu banyak percobaan. Coba lagi sebentar.']);
        }
        if (! Auth::guard('web')->attempt(['name' => $data['nama'], 'password' => $data['sandi']])) {
            RateLimiter::hit($kunci, 60);
            throw ValidationException::withMessages(['nama' => 'Nama atau kata sandi salah.']);
        }

        RateLimiter::clear($kunci);
        $request->session()->regenerate();

        return redirect()->route('admin.laporan');
    }

    public function keluar(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
