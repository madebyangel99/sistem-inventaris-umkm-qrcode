@extends('layouts.app')

@section('title', 'Daftar Restock Otomatis — StokKita UMKM')
@section('page_title', 'Daftar Belanja Ulang (Rekomendasi Restock)')
@section('page_subtitle', 'Terisi otomatis dari barang berstatus Menipis atau Habis • Siap kirim ke supplier')

@php
    $restockItems = $restockList ?? [];
@endphp

@section('topbar_actions')
    <button type="button" class="btn btn-outline btn-sm" onclick="copyRestockList()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
        Salin Daftar Belanja
    </button>
    <button type="button" class="btn btn-accent btn-sm" onclick="window.print()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
        Cetak Daftar
    </button>
@endsection

@section('content')
<div class="alert alert-warn mb-4 no-print">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;margin-top:1px;"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
    <div>
        <strong>Rekomendasi Restock Otomatis:</strong> Sistem menghitung jumlah beli ideal menggunakan rumus <code>target_stok_ideal - stok_saat_ini</code> serta estimasi hari habis berdasarkan rata-rata pemakaian harian 7 hari terakhir (<code>StockService::estimateDaysUntilEmpty</code>).
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Daftar Barang Perlu Belanja Ulang</h2>
            <p class="text-xs text-muted" style="margin:0.15rem 0 0;">Total {{ count($restockItems) }} item perlu segera dipesan ke supplier</p>
        </div>
        <span class="badge {{ count($restockItems) > 0 ? 'badge-habis' : 'badge-aman' }}">
            {{ count($restockItems) > 0 ? 'Prioritas Restock' : 'Stok Aman' }}
        </span>
    </div>
    <div class="table-wrap">
        <table class="table" id="restock-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Stok Saat Ini</th>
                    <th>Batas Minimum</th>
                    <th>Stok Ideal</th>
                    <th>Rekomendasi Beli</th>
                    <th>Estimasi Hari Habis</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($restockItems as $r)
                    @php $beli = $r['rekomendasi_beli'] ?? max(1, ($r['ideal'] ?? 10) - $r['stok']); @endphp
                    <tr data-restock-row="1">
                        <td class="font-mono text-xs">{{ $r['kode'] }}</td>
                        <td class="font-semibold">{{ $r['nama'] }}</td>
                        <td class="num font-bold {{ $r['stok'] === 0 ? 'text-danger' : '' }}">{{ $r['stok'] }} {{ $r['satuan'] }}</td>
                        <td class="num text-muted">{{ $r['min'] }} {{ $r['satuan'] }}</td>
                        <td class="num text-muted">{{ $r['ideal'] }} {{ $r['satuan'] }}</td>
                        <td class="num font-bold text-accent">+{{ $beli }} {{ $r['satuan'] }}</td>
                        <td class="text-xs font-semibold {{ $r['stok'] === 0 ? 'text-danger' : 'text-warn' }}">{{ $r['estimasi'] }}</td>
                        <td><x-status-badge :status="$r['status']" /></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center;color:var(--text-muted);padding:1.5rem;">
                            Semua stok barang saat ini berada di atas batas minimum. Tidak ada barang yang perlu dibeli ulang.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
function copyRestockList() {
    const rows = document.querySelectorAll('#restock-table tbody tr[data-restock-row]');
    if (!rows.length) {
        InventoryUI.showToast('Tidak ada item yang perlu direstock saat ini.', 'warn');
        return;
    }

    const lines = ['*DAFTAR BELANJA ULANG (RESTOCK)*', '--------------------------------'];
    rows.forEach((tr, idx) => {
        const cols = tr.querySelectorAll('td');
        const nama = cols[1].textContent.trim();
        const rek = cols[5].textContent.trim().replace('+', '');
        const sisa = cols[2].textContent.trim();
        lines.push(`${idx + 1}. ${nama} — Beli: ${rek} (Sisa: ${sisa})`);
    });
    const text = lines.join('\n');

    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(() => {
            InventoryUI.showToast('Daftar belanja berhasil disalin ke clipboard!', 'success');
        }).catch(() => {
            InventoryUI.showToast('Daftar belanja siap disalin.', 'success');
        });
    } else {
        InventoryUI.showToast('Daftar belanja siap disalin.', 'success');
    }
}
</script>
@endpush
