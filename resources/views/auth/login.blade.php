@extends('layouts.guest')

@section('title', 'Login — StokKita UMKM')

@section('content')
<div class="card" style="box-shadow:var(--shadow-lg);overflow:hidden;">
    <div style="background:var(--primary);color:#FFFFFF;padding:1.5rem 1.5rem 1.35rem;">
        <div class="flex items-center gap-3">
            <div class="brand-icon" style="width:44px;height:44px;">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                    <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
                    <line x1="12" y1="22.08" x2="12" y2="12"/>
                </svg>
            </div>
            <div>
                <h1 style="margin:0;font-size:1.25rem;font-weight:800;letter-spacing:-0.01em;">StokKita UMKM</h1>
                <p style="margin:0.15rem 0 0;font-size:0.82rem;color:#94A3B8;">Sistem Inventaris &amp; Peringatan Stok Minimum</p>
            </div>
        </div>
    </div>

    <div class="card-body" style="padding:1.5rem;">
        <h2 style="margin:0 0 0.25rem;font-size:1.05rem;font-weight:700;color:var(--primary);">Masuk ke Akun Anda</h2>
        <p class="text-muted text-sm" style="margin:0 0 1.25rem;">Gunakan akun Staf Gudang atau Admin yang didaftarkan oleh Pemilik.</p>

        {{-- Alert error dari server Laravel atau validasi client --}}
        <div id="login-error-box" class="alert alert-danger mb-4 {{ session('error') ? '' : 'hidden' }}" role="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;margin-top:1px;">
                <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <span id="login-error-text">{{ session('error') ?? 'Email/username atau kata sandi tidak sesuai.' }}</span>
        </div>

        <form id="login-form" action="/login" method="POST" novalidate>
            @csrf
            <div class="form-group">
                <label for="identity" class="form-label">Email atau Username</label>
                <input
                    id="identity"
                    name="identity"
                    type="text"
                    class="form-control @error('identity') is-invalid @enderror"
                    value="{{ old('identity') }}"
                    placeholder="contoh: staf@umkm.id atau admin"
                    autocomplete="username"
                    required
                >
                <span id="identity-error" class="form-error hidden"></span>
                @error('identity')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Kata Sandi</label>
                <div class="input-with-icon">
                    <input
                        id="password"
                        name="password"
                        type="password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="Masukkan kata sandi"
                        autocomplete="current-password"
                        required
                    >
                    <button
                        type="button"
                        id="toggle-password-btn"
                        class="input-icon-btn"
                        aria-label="Tampilkan atau sembunyikan kata sandi"
                        title="Tampilkan / sembunyikan kata sandi"
                    >
                        <svg id="eye-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </button>
                </div>
                <span id="password-error" class="form-error hidden"></span>
                @error('password')
                    <span class="form-error">{{ $message }}</span>
                @enderror
            </div>

            <button type="submit" class="btn btn-accent w-full" style="padding:0.75rem 1rem;margin-top:0.35rem;">
                Masuk Sekarang
            </button>
        </form>

        {{-- Akses Cepat Akun Demo (Seeder Database) --}}
        <div style="margin-top:1.35rem;padding-top:1rem;border-top:1px dashed var(--border-subtle);">
            <p class="text-xs text-muted" style="margin:0 0 0.6rem;">
                <strong>Akses Cepat Akun Demo:</strong> (Akun staf dibuatkan oleh Admin, tanpa registrasi publik)
            </p>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" class="btn btn-outline btn-sm" onclick="demoFill('staf@umkm.id', 'staf123', '/staf/dashboard')">
                    Demo Staf Gudang
                </button>
                <button type="button" class="btn btn-primary btn-sm" onclick="demoFill('admin@umkm.id', 'admin123', '/admin/dashboard')">
                    Demo Admin / Pemilik
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('login-form');
    const identityInput = document.getElementById('identity');
    const passwordInput = document.getElementById('password');
    const toggleBtn = document.getElementById('toggle-password-btn');
    const eyeIcon = document.getElementById('eye-icon');
    const errorBox = document.getElementById('login-error-box');
    const errorText = document.getElementById('login-error-text');
    const identityErr = document.getElementById('identity-error');
    const passwordErr = document.getElementById('password-error');

    toggleBtn.addEventListener('click', function () {
        const isHidden = passwordInput.type === 'password';
        passwordInput.type = isHidden ? 'text' : 'password';
        eyeIcon.innerHTML = isHidden
            ? '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><line x1="1" y1="1" x2="23" y2="23"/>'
            : '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>';
    });

    function clearErrors() {
        errorBox.classList.add('hidden');
        identityErr.classList.add('hidden');
        passwordErr.classList.add('hidden');
        identityInput.classList.remove('is-invalid');
        passwordInput.classList.remove('is-invalid');
    }

    form.addEventListener('submit', function (e) {
        clearErrors();
        const idVal = identityInput.value.trim();
        const passVal = passwordInput.value;
        let hasError = false;

        if (!idVal) {
            identityErr.textContent = 'Email atau username wajib diisi.';
            identityErr.classList.remove('hidden');
            identityInput.classList.add('is-invalid');
            hasError = true;
        } else if (idVal.includes('@') && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(idVal)) {
            identityErr.textContent = 'Format email tidak valid.';
            identityErr.classList.remove('hidden');
            identityInput.classList.add('is-invalid');
            hasError = true;
        }

        if (!passVal) {
            passwordErr.textContent = 'Kata sandi wajib diisi.';
            passwordErr.classList.remove('hidden');
            passwordInput.classList.add('is-invalid');
            hasError = true;
        }

        if (hasError) {
            e.preventDefault();
            errorText.textContent = 'Periksa kembali kolom yang masih kosong atau tidak valid.';
            errorBox.classList.remove('hidden');
            return;
        }

        if (window.__PREVIEW_MODE__) {
            e.preventDefault();
            const lower = idVal.toLowerCase();
            if ((lower === 'staf@umkm.id' || lower === 'staf') && passVal === 'staf123') {
                window.location.href = '/staf/dashboard';
            } else if ((lower === 'admin@umkm.id' || lower === 'admin') && passVal === 'admin123') {
                window.location.href = '/admin/dashboard';
            } else {
                errorText.textContent = 'Kredensial salah. Coba akun demo Staf (staf@umkm.id / staf123) atau Admin (admin@umkm.id / admin123).';
                errorBox.classList.remove('hidden');
            }
        }
    });

    window.demoFill = function (email, pass, targetUrl) {
        clearErrors();
        identityInput.value = email;
        passwordInput.value = pass;
        if (window.__PREVIEW_MODE__) {
            window.location.href = targetUrl;
        } else if (form.requestSubmit) {
            form.requestSubmit();
        } else {
            form.submit();
        }
    };
})();
</script>
@endpush
