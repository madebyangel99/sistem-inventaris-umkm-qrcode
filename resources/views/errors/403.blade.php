@extends('layouts.guest')

@section('title', '403 Akses Ditolak — StokKita UMKM')

@section('content')
<div class="card" style="text-align:center;padding:2rem 1.5rem;box-shadow:var(--shadow-lg);">
    <div style="width:64px;height:64px;border-radius:999px;background:var(--danger-bg);color:var(--danger-text);display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;">
        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
        </svg>
    </div>
    <span class="badge badge-habis mb-2">403 Forbidden</span>
    <h1 style="margin:0.4rem 0 0.5rem;font-size:1.35rem;font-weight:800;color:var(--primary);">Akses Halaman Ditolak</h1>
    <p class="text-muted text-sm" style="margin:0 0 1.5rem;">
        Maaf, halaman ini hanya dapat diakses oleh <strong>Admin / Pemilik UMKM</strong>. Akun Staf Gudang / Kasir dibatasi di sisi server (<code>EnsureUserRole</code>) untuk operasional catat stok dan lihat daftar barang.
    </p>
    <div class="flex justify-center gap-2 flex-wrap">
        <a href="/staf/dashboard" class="btn btn-accent">Kembali ke Dashboard Staf</a>
        @auth
            <form action="/logout" method="POST" style="margin:0;display:inline;">
                @csrf
                <button type="submit" class="btn btn-outline">Ganti Akun (Logout)</button>
            </form>
        @else
            <a href="/login" class="btn btn-outline">Ganti Akun</a>
        @endauth
    </div>
</div>
@endsection
