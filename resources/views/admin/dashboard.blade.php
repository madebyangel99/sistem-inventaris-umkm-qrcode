@extends('layouts.app')

@section('title', 'Dashboard Pemilik — StokKita UMKM')
@section('page_title', 'Dashboard Pemilik & Pusat Peringatan')
@section('page_subtitle', 'Kontrol menyeluruh stok minimum, estimasi hari habis, dan pergerakan barang')

@section('topbar_actions')
    <a href="/admin/restock" class="btn btn-danger-soft btn-sm">Lihat Daftar Belanja (4)</a>
    <a href="/admin/barang" class="btn btn-accent btn-sm">+ Kelola Barang</a>
@endsection

@section('content')
{{-- 4 Kartu Statistik Utama --}}
<div class="grid grid-cols-4 gap-4 mb-4">
    <x-stat-card label="Total Jenis Barang (SKU)" value="24" meta="4 kategori aktif" tone="primary">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
    </x-stat-card>

    <x-stat-card label="Barang Status Aman" value="20" meta="Stok di atas batas minimum" tone="accent">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
    </x-stat-card>

    <x-stat-card label="Perlu Restock / Menipis" value="4" meta="Klik untuk buka Daftar Belanja" tone="danger" href="/admin/restock">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
    </x-stat-card>

    <x-stat-card label="Total Transaksi Bulan Ini" value="312" meta="248 keluar • 64 masuk" tone="primary">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
    </x-stat-card>
</div>

<div class="grid grid-cols-2 gap-4">
    {{-- Panel Peringatan Stok Minimum (Low-Stock Alert Box) --}}
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Peringatan Stok Minimum (Low-Stock Alert)</h2>
                <p class="text-xs text-muted" style="margin:0.15rem 0 0;">Diurutkan dari yang paling kritis (stok 0 di paling atas)</p>
            </div>
            <a href="/admin/restock" class="btn btn-outline btn-sm">Buka Restock</a>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Barang</th>
                        <th>Sisa / Min</th>
                        <th>Estimasi Habis</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $alerts = $lowStockAlerts ?? [
                            ['kode' => 'BRG-005', 'nama' => 'Sirup Vanilla 750ml', 'stok' => 0, 'min' => 4, 'satuan' => 'botol', 'estimasi' => 'Sudah Habis', 'status' => 'habis'],
                            ['kode' => 'BRG-004', 'nama' => 'Gula Aren Cair 1L', 'stok' => 3, 'min' => 6, 'satuan' => 'botol', 'estimasi' => 'Habis ± 2 hari lagi', 'status' => 'menipis'],
                            ['kode' => 'BRG-007', 'nama' => 'Sedotan Kertas Steril', 'stok' => 5, 'min' => 5, 'satuan' => 'pack', 'estimasi' => 'Habis ± 3 hari lagi', 'status' => 'menipis'],
                            ['kode' => 'BRG-002', 'nama' => 'Susu UHT Full Cream 1L', 'stok' => 6, 'min' => 8, 'satuan' => 'dus', 'estimasi' => 'Habis ± 4 hari lagi', 'status' => 'menipis'],
                        ];
                    @endphp
                    @foreach($alerts as $item)
                    <tr>
                        <td>
                            <div class="font-semibold">{{ $item['nama'] }}</div>
                            <div class="font-mono text-xs text-muted">{{ $item['kode'] }}</div>
                        </td>
                        <td class="num">
                            <span class="font-bold {{ $item['stok'] === 0 ? 'text-danger' : '' }}">{{ $item['stok'] }}</span>
                            <span class="text-muted">/ {{ $item['min'] }} {{ $item['satuan'] }}</span>
                        </td>
                        <td class="text-xs font-semibold {{ $item['stok'] === 0 ? 'text-danger' : 'text-warn' }}">
                            {{ $item['estimasi'] }}
                        </td>
                        <td><x-status-badge :status="$item['status']" /></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Grafik Ringkas 5 Barang Paling Sering Keluar Bulan Ini --}}
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">5 Barang Paling Laris / Sering Keluar</h2>
                <p class="text-xs text-muted" style="margin:0.15rem 0 0;">Berdasarkan akumulasi transaksi keluar 30 hari terakhir</p>
            </div>
            <span class="badge badge-neutral">Bulan Ini</span>
        </div>
        <div class="card-body">
            @php
                $topItems = $topOutgoing ?? [
                    ['nama' => 'Kopi Arabika 250g', 'total' => 94, 'satuan' => 'pcs', 'pct' => 100],
                    ['nama' => 'Susu UHT Full Cream 1L', 'total' => 78, 'satuan' => 'dus', 'pct' => 83],
                    ['nama' => 'Cup Plastik 16oz (50pcs)', 'total' => 65, 'satuan' => 'pack', 'pct' => 69],
                    ['nama' => 'Gula Aren Cair 1L', 'total' => 48, 'satuan' => 'botol', 'pct' => 51],
                    ['nama' => 'Teh Matcha Bubuk 500g', 'total' => 31, 'satuan' => 'pcs', 'pct' => 33],
                ];
            @endphp
            <div class="flex flex-col gap-4">
                @foreach($topItems as $bar)
                <div>
                    <div class="flex justify-between items-center mb-1">
                        <span class="font-semibold text-sm">{{ $bar['nama'] }}</span>
                        <span class="num text-xs font-bold text-primary">{{ $bar['total'] }} {{ $bar['satuan'] }}</span>
                    </div>
                    <div style="height:10px;background:#F1F5F9;border-radius:999px;overflow:hidden;">
                        <div style="height:100%;width:{{ $bar['pct'] }}%;background:linear-gradient(90deg,#059669,#10B981);border-radius:999px;"></div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
