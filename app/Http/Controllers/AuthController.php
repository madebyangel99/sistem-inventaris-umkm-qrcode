<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $rules = [
            'identity' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string'],
        ];

        $identityInput = trim((string) $request->input('identity', ''));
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
            return back()
                ->withInput($request->only('identity'))
                ->with('error', 'Email/username atau kata sandi tidak sesuai.');
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->only('identity'))
                ->with('error', 'Akun Anda sedang dinonaktifkan. Hubungi Admin / Pemilik UMKM.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route($user->isAdmin() ? 'admin.dashboard' : 'staf.dashboard')
            ->with('success', "Selamat datang, {$user->name}!");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
