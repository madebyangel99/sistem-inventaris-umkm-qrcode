@extends('layouts.app')

@section('title', 'Daftar Restock Otomatis — StokKita UMKM')
@section('page_title', 'Daftar Belanja Ulang (Rekomendasi Restock)')
@section('page_subtitle', 'Terisi otomatis dari barang berstatus Menipis atau Habis • Siap kirim ke supplier')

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
        <strong>Rekomendasi Restock Otomatis:</strong> Sistem menghitung jumlah beli ideal menggunakan rumus <code>target_stok_ideal - stok_saat_ini</code> dan rata-rata pemakaian harian 7 hari terakhir.
    </div>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Daftar Barang Perlu Belanja Ulang</h2>
            <p class="text-xs text-muted" style="margin:0.15rem 0 0;">Total 4 item perlu segera dipesan ke supplier</p>
        </div>
        <span class="badge badge-habis">Prioritas Restock</span>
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
                @php
                    $restockItems = $restockList ?? [
                        ['kode' => 'BRG-005', 'nama' => 'Sirup Vanilla 750ml', 'stok' => 0, 'min' => 4, 'ideal' => 12, 'satuan' => 'botol', 'estimasi' => 'Sudah Habis (0 hari)', 'status' => 'habis'],
                        ['kode' => 'BRG-004', 'nama' => 'Gula Aren Cair 1L', 'stok' => 3, 'min' => 6, 'ideal' => 15, 'satuan' => 'botol', 'estimasi' => 'Habis ± 2 hari lagi', 'status' => 'menipis'],
                        ['kode' => 'BRG-007', 'nama' => 'Sedotan Kertas Steril', 'stok' => 5, 'min' => 5, 'ideal' => 20, 'satuan' => 'pack', 'estimasi' => 'Habis ± 3 hari lagi', 'status' => 'menipis'],
                        ['kode' => 'BRG-002', 'nama' => 'Susu UHT Full Cream 1L', 'stok' => 6, 'min' => 8, 'ideal' => 24, 'satuan' => 'dus', 'estimasi' => 'Habis ± 4 hari lagi', 'status' => 'menipis'],
                    ];
                @endphp
                @foreach($restockItems as $r)
                    @php $beli = max(1, $r['ideal'] - $r['stok']); @endphp
                    <tr>
                        <td class="font-mono text-xs">{{ $r['kode'] }}</td>
                        <td class="font-semibold">{{ $r['nama'] }}</td>
                        <td class="num font-bold {{ $r['stok'] === 0 ? 'text-danger' : '' }}">{{ $r['stok'] }} {{ $r['satuan'] }}</td>
                        <td class="num text-muted">{{ $r['min'] }} {{ $r['satuan'] }}</td>
                        <td class="num text-muted">{{ $r['ideal'] }} {{ $r['satuan'] }}</td>
                        <td class="num font-bold text-accent">+{{ $beli }} {{ $r['satuan'] }}</td>
                        <td class="text-xs font-semibold {{ $r['stok'] === 0 ? 'text-danger' : 'text-warn' }}">{{ $r['estimasi'] }}</td>
                        <td><x-status-badge :status="$r['status']" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
function copyRestockList() {
    const rows = document.querySelectorAll('#restock-table tbody tr');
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
