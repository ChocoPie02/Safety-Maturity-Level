<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MasukController extends Controller
{
    /** Batas salah per menit: untuk satu akun, dan untuk satu alamat jaringan. */
    private const BATAS_AKUN = 5;

    private const BATAS_ALAMAT = 30;

    public function buka(): View
    {
        return view('masuk');
    }

    public function masuk(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'email'], 'password' => ['required', 'string']]);
        $batas = [
            'masuk:'.Str::lower($data['email']).'|'.$request->ip() => self::BATAS_AKUN,
            'masuk:'.$request->ip() => self::BATAS_ALAMAT,
        ];

        foreach ($batas as $kunci => $maks) {
            if (RateLimiter::tooManyAttempts($kunci, $maks)) {
                throw ValidationException::withMessages(['email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($kunci)])]);
            }
        }

        if (! Auth::attempt([...$data, 'is_active' => true], $request->boolean('ingat'))) {
            foreach (array_keys($batas) as $kunci) {
                RateLimiter::hit($kunci);
            }
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear(array_key_first($batas));
        $request->session()->regenerate();

        /** @var User $pengguna */
        $pengguna = Auth::user();
        $tujuan = $request->session()->pull('url.intended');
        $keAdmin = $tujuan && Str::startsWith((string) parse_url($tujuan, PHP_URL_PATH), '/admin');

        return redirect()->to($tujuan && (! $keAdmin || $pengguna->admin()) ? $tujuan : $pengguna->beranda());
    }

    public function keluar(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
