<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $usersPayload = User::query()
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'username' => $u->username,
                'email' => $u->email,
                'role' => $u->isAdmin() ? 'Admin' : 'Staf',
                'active' => (bool) $u->is_active,
            ])
            ->values()
            ->all();

        return view('admin.users', [
            'usersPayload' => $usersPayload,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $email = mb_strtolower(trim((string) $request->input('email', '')));
        $usernameInput = trim((string) $request->input('username', ''));

        $request->merge([
            'name' => trim((string) $request->input('name', '')),
            'email' => $email,
            'username' => $usernameInput !== '' ? mb_strtolower($usernameInput) : null,
            'role' => strtolower(trim((string) $request->input('role', 'staf'))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'email',
                'max:150',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (User::whereRaw('LOWER(email) = ?', [mb_strtolower(trim((string) $value))])->exists()) {
                        $fail('Email tersebut sudah terdaftar.');
                    }
                },
            ],
            'username' => [
                'nullable',
                'string',
                'max:50',
                'alpha_dash',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value !== null && $value !== ''
                        && User::whereRaw('LOWER(username) = ?', [mb_strtolower(trim((string) $value))])->exists()) {
                        $fail('Username tersebut sudah digunakan.');
                    }
                },
            ],
            'role' => ['required', 'string', 'in:admin,staf'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung, atau garis bawah.',
            'username.unique' => 'Username tersebut sudah digunakan.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        $username = ! empty($validated['username'])
            ? strtolower($validated['username'])
            : $this->generateUniqueUsername($validated['email']);

        $user = User::create([
            'name' => trim($validated['name']),
            'username' => $username,
            'email' => strtolower(trim($validated['email'])),
            'role' => $validated['role'],
            'is_active' => true,
            'password' => Hash::make($validated['password']),
        ]);

        $roleLabel = $user->isAdmin() ? 'Admin' : 'Staf';

        return redirect()
            ->route('admin.users')
            ->with('success', "Akun {$roleLabel} atas nama {$user->name} berhasil dibuat.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 6 karakter.',
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('admin.users')
            ->with('success', "Kata sandi akun {$user->name} berhasil direset.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return redirect()
                ->route('admin.users')
                ->with('error', 'Anda tidak dapat menonaktifkan akun yang sedang Anda gunakan.');
        }

        $user->update([
            'is_active' => ! $user->is_active,
        ]);

        $statusLabel = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';
        $flashKey = $user->is_active ? 'success' : 'warning';

        return redirect()
            ->route('admin.users')
            ->with($flashKey, "Akun {$user->name} berhasil {$statusLabel}.");
    }

    private function generateUniqueUsername(string $email): string
    {
        $base = Str::slug(Str::before($email, '@'), '_') ?: 'user';
        $candidate = strtolower($base);
        $counter = 1;

        while (User::whereRaw('LOWER(username) = ?', [mb_strtolower($candidate)])->exists()) {
            $candidate = strtolower($base) . $counter;
            $counter++;
        }

        return $candidate;
    }
}
