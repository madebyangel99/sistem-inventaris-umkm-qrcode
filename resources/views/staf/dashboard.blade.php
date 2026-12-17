@extends('layouts.app')

@section('title', 'Dashboard Staf — StokKita UMKM')
@section('page_title', 'Dashboard Staf Gudang')
@section('page_subtitle', 'Ringkasan kerja hari ini • Fokus cepat & anti-salah input')

@section('topbar_actions')
    <a href="/403" class="btn btn-outline btn-sm" title="Simulasi guard 403 jika Staf mengakses halaman Admin">
        Uji Akses Terbatas (403)
    </a>
@endsection

@section('content')
{{-- 2 Tombol Aksi Besar (Quick Action) --}}
<div class="grid grid-cols-2 gap-4 mb-4">
    <a href="/catat-stok?mode=keluar&role=staf" class="quick-action-btn keluar">
        <div>
            <span style="display:inline-block;font-size:0.74rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;opacity:0.9;margin-bottom:0.25rem;">Mode Kasir / Scan</span>
            <div style="font-size:1.2rem;font-weight:800;line-height:1.25;">Catat Barang Keluar (-)</div>
            <div style="font-size:0.82rem;opacity:0.92;margin-top:0.35rem;">Scan QR atau cari barang keluar dengan validasi stok otomatis</div>
        </div>
        <div style="width:50px;height:50px;border-radius:12px;background:rgba(255,255,255,0.18);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 7V5a2 2 0 0 1 2-2h2"/><path d="M17 3h2a2 2 0 0 1 2 2v2"/><path d="M21 17v2a2 2 0 0 1-2 2h-2"/><path d="M7 21H5a2 2 0 0 1-2-2v-2"/><rect x="7" y="7" width="4" height="4"/><rect x="13" y="7" width="4" height="4"/><rect x="7" y="13" width="4" height="4"/><path d="M13 13h4v4h-4z"/></svg>
        </div>
    </a>

    <a href="/catat-stok?mode=masuk&role=staf" class="quick-action-btn masuk">
        <div>
            <span style="display:inline-block;font-size:0.74rem;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#94A3B8;margin-bottom:0.25rem;">Restock Gudang</span>
            <div style="font-size:1.2rem;font-weight:800;line-height:1.25;">Catat Barang Masuk (+)</div>
            <div style="font-size:0.82rem;color:#CBD5E1;margin-top:0.35rem;">Catat barang datang dari supplier dengan cepat ke sistem</div>
        </div>
        <div style="width:50px;height:50px;border-radius:12px;background:rgba(255,255,255,0.12);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
        </div>
    </a>
</div>

{{-- Kartu Ringkasan Hari Ini --}}
<div class="grid grid-cols-3 gap-4 mb-4">
    <x-stat-card label="Transaksi Keluar Hari Ini" value="18" meta="Total 64 unit keluar" tone="accent">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="17 11 12 6 7 11"/><line x1="12" y1="18" x2="12" y2="6"/></svg>
    </x-stat-card>

    <x-stat-card label="Transaksi Masuk Hari Ini" value="5" meta="Total 120 unit restock" tone="primary">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="7 13 12 18 17 13"/><line x1="12" y1="6" x2="12" y2="18"/></svg>
    </x-stat-card>

    <x-stat-card label="Barang Status Menipis / Habis" value="4" meta="Segera laporkan ke Admin" tone="warn" href="/daftar-stok?role=staf">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
    </x-stat-card>
</div>

{{-- Daftar 5 Transaksi Terakhir Saya --}}
<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Daftar Transaksi Terakhir Saya</h2>
            <p class="text-xs text-muted" style="margin:0.15rem 0 0;">5 aktivitas input terbaru oleh akun Staf Anda hari ini</p>
        </div>
        <a href="/daftar-stok?role=staf" class="btn btn-outline btn-sm">Lihat Semua Stok</a>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Jenis</th>
                    <th>Jumlah</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $recent = $stafRecentTransactions ?? [
                        ['waktu' => '16:45', 'kode' => 'BRG-001', 'nama' => 'Kopi Arabika 250g', 'jenis' => 'Keluar', 'jumlah' => 4, 'satuan' => 'pcs', 'catatan' => 'Penjualan tunai'],
                        ['waktu' => '15:20', 'kode' => 'BRG-004', 'nama' => 'Gula Aren Cair 1L', 'jenis' => 'Keluar', 'jumlah' => 2, 'satuan' => 'botol', 'catatan' => 'Pemakaian bar minuman'],
                        ['waktu' => '13:10', 'kode' => 'BRG-002', 'nama' => 'Susu UHT Full Cream 1L', 'jenis' => 'Masuk', 'jumlah' => 24, 'satuan' => 'dus', 'catatan' => 'Kulakan Supplier Jaya'],
                        ['waktu' => '11:05', 'kode' => 'BRG-006', 'nama' => 'Cup Plastik 16oz (50pcs)', 'jenis' => 'Keluar', 'jumlah' => 3, 'satuan' => 'pack', 'catatan' => 'Penjualan takeaway'],
                        ['waktu' => '09:30', 'kode' => 'BRG-003', 'nama' => 'Teh Matcha Bubuk 500g', 'jenis' => 'Keluar', 'jumlah' => 1, 'satuan' => 'pcs', 'catatan' => 'Kemasan penyok/rusak'],
                    ];
                @endphp
                @foreach($recent as $row)
                <tr>
                    <td class="num text-muted">{{ $row['waktu'] }}</td>
                    <td class="font-mono text-xs">{{ $row['kode'] }}</td>
                    <td class="font-semibold">{{ $row['nama'] }}</td>
                    <td>
                        @if($row['jenis'] === 'Keluar')
                            <span class="badge badge-habis">Keluar (-)</span>
                        @else
                            <span class="badge badge-aman">Masuk (+)</span>
                        @endif
                    </td>
                    <td class="num font-bold">{{ $row['jumlah'] }} {{ $row['satuan'] }}</td>
                    <td class="text-muted">{{ $row['catatan'] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
