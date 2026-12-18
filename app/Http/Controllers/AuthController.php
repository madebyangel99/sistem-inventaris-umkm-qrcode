<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOGIN_DECAY_SECONDS = 60;
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $identityInput = trim((string) $request->input('identity', ''));
        $throttleKey = 'login:' . hash('sha256', mb_strtolower($identityInput) . '|' . (string) $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withInput($request->only('identity'))
                ->with('error', "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.");
        }

        $rules = [
            'identity' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ];

        if (str_contains($identityInput, '@')) {
            $rules['identity'][] = 'email';
        }

        $validated = $request->validate($rules, [
            'identity.required' => 'Email atau username wajib diisi.',
            'identity.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $normalized = mb_strtolower(trim($validated['identity']));

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$normalized])
            ->orWhereRaw('LOWER(username) = ?', [$normalized])
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($throttleKey, self::LOGIN_DECAY_SECONDS);

            return back()
                ->withInput($request->only('identity'))
                ->with('error', 'Email/username atau kata sandi tidak sesuai.');
        }

        if (! $user->is_active) {
            RateLimiter::hit($throttleKey, self::LOGIN_DECAY_SECONDS);

            return back()
                ->withInput($request->only('identity'))
                ->with('error', 'Akun Anda sedang dinonaktifkan. Hubungi Admin / Pemilik UMKM.');
        }

        RateLimiter::clear($throttleKey);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put(
            'auth_password_hash_' . $user->getAuthIdentifier(),
            (string) $user->getAuthPassword()
        );

        $fallback = route($user->isAdmin() ? 'admin.dashboard' : 'staf.dashboard');

        return redirect()
            ->intended($fallback)
            ->with('success', "Selamat datang, {$user->name}!");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
