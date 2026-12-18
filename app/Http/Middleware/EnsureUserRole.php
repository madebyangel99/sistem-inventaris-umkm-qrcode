<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserRole
{
    /**
     * Verifikasi akun aktif, kecocokan password sesi, dan peran pengguna di
     * sisi server. Menolak akses tidak sah dengan redirect login atau 403.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $guard = Auth::guard('web');

        if (! $guard->check()) {
            return redirect()->route('login');
        }

        $sessionUser = $guard->user();

        // Muat ulang data pengguna dari database agar perubahan status aktif,
        // peran, atau password oleh Admin langsung berlaku pada sesi berjalan.
        /** @var User|null $user */
        $user = User::query()->find($sessionUser->getAuthIdentifier());

        if (! $user || ! $user->is_active) {
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->with('error', 'Akun Anda telah dinonaktifkan oleh Admin.');
        }

        $session = $request->session();
        $passwordSessionKey = 'auth_password_hash_' . $user->getAuthIdentifier();
        $currentPasswordHash = (string) $user->getAuthPassword();

        // Jika objek user yang tertanam di guard sudah tidak cocok dengan hash
        // password di database, berarti sesi tersebut menggunakan kredensial lama.
        if (! hash_equals((string) $sessionUser->getAuthPassword(), $currentPasswordHash)) {
            $guard->logout();
            $session->invalidate();
            $session->regenerateToken();

            return redirect()
                ->route('login')
                ->with('error', 'Kata sandi akun Anda telah diubah oleh Admin. Silakan masuk kembali.');
        }

        if (! $session->has($passwordSessionKey)) {
            $session->put($passwordSessionKey, $currentPasswordHash);
        } elseif (! hash_equals((string) $session->get($passwordSessionKey), $currentPasswordHash)) {
            $guard->logout();
            $session->invalidate();
            $session->regenerateToken();

            return redirect()
                ->route('login')
                ->with('error', 'Kata sandi akun Anda telah diubah oleh Admin. Silakan masuk kembali.');
        }

        $allowedRoles = [];
        foreach ($roles as $roleGroup) {
            foreach (explode(',', $roleGroup) as $r) {
                $trimmed = strtolower(trim($r));
                if ($trimmed !== '') {
                    $allowedRoles[] = $trimmed;
                }
            }
        }

        if (! empty($allowedRoles) && ! in_array(strtolower((string) $user->role), $allowedRoles, true)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Akses ditolak. Anda tidak memiliki izin untuk halaman ini.',
                ], 403);
            }

            abort(403, 'Halaman ini hanya dapat diakses oleh Admin / Pemilik UMKM.');
        }

        return $next($request);
    }
}
