<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login', [
            'hasAccounts' => $this->hasAccounts(),
        ]);
    }

    /**
     * Cek apakah sudah ada akun. Bila database belum dimigrasi/seeding,
     * halaman login tetap tampil (tidak error) dan menampilkan panduan.
     */
    private function hasAccounts(): bool
    {
        try {
            return User::query()->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            // Berikan pesan yang lebih spesifik agar mudah didiagnosis.
            $user = User::query()->where('email', $credentials['email'])->first();

            if ($user && Hash::check($credentials['password'], $user->password)) {
                throw ValidationException::withMessages([
                    'email' => 'Akun Anda sedang dinonaktifkan. Hubungi admin untuk mengaktifkannya kembali.',
                ]);
            }

            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi salah.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Selamat datang kembali, '.Auth::user()->name.'!');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari sistem.');
    }
}
