<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() ?? '' }}">
    <title>@yield('title', 'StokKita UMKM — Inventaris & Scan QR')</title>
    <link rel="stylesheet" href="/css/app.css">
    @stack('styles')
</head>
<body>
@php
    $currentUser = $authUser ?? auth()->user();
    $activeRole = $currentUser?->role ?? ($userRole ?? (request()->is('staf/*') ? 'staf' : request('role', 'admin')));
    $isAdmin = $activeRole === 'admin';
    $restockCount = $restockAlertCount ?? 0;
    $roleSuffix = $isAdmin ? 'Pemilik' : 'Staf Gudang';
    $userName = $currentUser ? ($currentUser->name . ' (' . $roleSuffix . ')') : ($isAdmin ? 'Budi Santoso (Pemilik)' : 'Rina Sari (Staf Gudang)');
    $userInitial = $currentUser ? $currentUser->initials() : ($isAdmin ? 'BS' : 'RS');
@endphp

<div class="app-shell">
    <div id="sidebar-backdrop" class="sidebar-backdrop" onclick="InventoryUI.toggleSidebar(false)"></div>

    {{-- Sidebar Navigasi Slate Primary (#0F172A) --}}
    <aside id="app-sidebar" class="sidebar">
        <div class="sidebar-header">
            <div class="brand-box">
                <div class="brand-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                        <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
                        <line x1="12" y1="22.08" x2="12" y2="12"/>
                    </svg>
                </div>
                <div>
                    <p class="brand-title">StokKita</p>
                    <p class="brand-sub">Inventaris UMKM &amp; QR</p>
                </div>
            </div>
        </div>

        <nav class="sidebar-nav" aria-label="Navigasi Utama">
            @if(!$isAdmin)
                <div class="nav-section-label">Staf Gudang / Kasir</div>
                <a href="/staf/dashboard" class="nav-link {{ request()->is('staf/dashboard') ? 'active' : '' }}">
                    <span class="nav-link-left">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                        <span>Dashboard Staf</span>
                    </span>
                </a>
                <a href="/catat-stok" class="nav-link highlight-scan {{ request()->is('catat-stok') ? 'active' : '' }}">
                    <span class="nav-link-left">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><rect x="7" y="7" width="4" height="4"/><rect x="13" y="7" width="4" height="4"/><rect x="7" y="13" width="4" height="4"/><path d="M13 13h4v4h-4z"/></svg>
                        <span>Catat Stok (Scan QR)</span>
                    </span>
                </a>
                <a href="/daftar-stok" class="nav-link {{ request()->is('daftar-stok') ? 'active' : '' }}">
                    <span class="nav-link-left">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                        <span>Lihat Daftar Stok</span>
                    </span>
                </a>
            @else
                <div class="nav-section-label">Admin / Pemilik UMKM</div>
                <a href="/admin/dashboard" class="nav-link {{ request()->is('admin/dashboard') ? 'active' : '' }}">
                    <span class="nav-link-left">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                        <span>Dashboard &amp; Peringatan</span>
                    </span>
                </a>
                <a href="/catat-stok" class="nav-link {{ request()->is('catat-stok') ? 'active' : '' }}">
                    <span class="nav-link-left">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><rect x="7" y="7" width="4" height="4"/><rect x="13" y="7" width="4" height="4"/><rect x="7" y="13" width="4" height="4"/><path d="M13 13h4v4h-4z"/></svg>
                        <span>Catat Stok (Scan QR)</span>
                    </span>
                </a>
                <a href="/daftar-stok" class="nav-link {{ request()->is('daftar-stok') ? 'active' : '' }}">
                    <span class="nav-link-left">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                        <span>Lihat Daftar Stok</span>
                    </span>
                </a>
                <a href="/admin/restock" class="nav-link {{ request()->is('admin/restock') ? 'active' : '' }}">
                    <span class="nav-link-left">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                        <span>Daftar Restock</span>
                    </span>
                    <span class="nav-badge-danger">{{ $restockCount }}</span>
                </a>
                <a href="/admin/barang" class="nav-link {{ request()->is('admin/barang') ? 'active' : '' }}">
                    <span class="nav-link-left">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>
                        <span>Kelola Data Barang (+ QR)</span>
                    </span>
                </a>
                <a href="/admin/transaksi" class="nav-link {{ request()->is('admin/transaksi') ? 'active' : '' }}">
                    <span class="nav-link-left">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                        <span>Riwayat Transaksi</span>
                    </span>
                </a>
                <a href="/admin/users" class="nav-link {{ request()->is('admin/users') ? 'active' : '' }}">
                    <span class="nav-link-left">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span>Kelola Akun Staf</span>
                    </span>
                </a>
            @endif
        </nav>

        <div class="sidebar-footer">
            <div class="user-pill">
                <div class="user-avatar">{{ $userInitial }}</div>
                <div style="min-width:0;">
                    <div style="font-size:0.82rem;font-weight:600;color:#FFFFFF;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $userName }}</div>
                    <div style="font-size:0.72rem;color:#94A3B8;">{{ $isAdmin ? 'Role: Admin' : 'Role: Staf' }}</div>
                </div>
            </div>

            <form action="/logout" method="POST" style="margin:0;" onsubmit="if(window.__PREVIEW_MODE__){event.preventDefault();window.location.href='/login';}">
                @csrf
                <button type="submit" class="nav-link" style="width:100%;border:none;cursor:pointer;text-align:left;color:#FCA5A5;background:rgba(220,38,38,0.12);">
                    <span class="nav-link-left">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        <span>Keluar (Logout)</span>
                    </span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Konten Utama --}}
    <div class="main-area">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="mobile-menu-btn" onclick="InventoryUI.toggleSidebar()" aria-label="Buka menu navigasi">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <div>
                    <h1 class="page-title">@yield('page_title', 'Dashboard')</h1>
                    <p class="page-subtitle">@yield('page_subtitle', 'Pantau dan kelola stok barang secara real-time')</p>
                </div>
            </div>

            <div class="flex items-center gap-2 no-print">
                @yield('topbar_actions')
            </div>
        </header>

        <main class="page-content">
            @yield('content')
        </main>
    </div>
</div>

<div id="toast-container" class="toast-container" aria-live="polite"></div>

<script src="/js/app.js"></script>
@if(session('success') || session('warning') || session('error') || (isset($errors) && $errors->any()))
<script>
document.addEventListener('DOMContentLoaded', function () {
    @if(session('success'))
        InventoryUI.showToast(@json(session('success')), 'success');
    @endif
    @if(session('warning'))
        setTimeout(function () {
            InventoryUI.showToast(@json(session('warning')), 'warn');
        }, 280);
    @endif
    @if(session('error'))
        InventoryUI.showToast(@json(session('error')), 'danger');
    @endif
    @if(isset($errors) && $errors->any())
        InventoryUI.showToast(@json($errors->first()), 'danger');
    @endif
});
</script>
@endif
@stack('scripts')
</body>
</html>
