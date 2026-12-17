@extends('layouts.app')

@section('title', 'Riwayat Transaksi Stok — StokKita UMKM')
@section('page_title', 'Riwayat Transaksi Stok')
@section('page_subtitle', 'Log pergerakan barang masuk & keluar dari seluruh staf dengan fitur koreksi Admin')

@section('topbar_actions')
    <button type="button" class="btn btn-outline btn-sm" onclick="exportTransaksiCsv()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        Ekspor CSV
    </button>
@endsection

@section('content')
<div class="card mb-4">
    <div class="card-body">
        <div class="grid grid-cols-4 gap-3">
            <div class="form-group" style="margin-bottom:0;">
                <label for="trx-date-from" class="form-label">Dari Tanggal</label>
                <input id="trx-date-from" type="date" class="form-control" onchange="filterTransaksi()">
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label for="trx-date-to" class="form-label">Sampai Tanggal</label>
                <input id="trx-date-to" type="date" class="form-control" onchange="filterTransaksi()">
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label for="trx-jenis" class="form-label">Jenis Transaksi</label>
                <select id="trx-jenis" class="form-control" onchange="filterTransaksi()">
                    <option value="">Semua Jenis</option>
                    <option value="Masuk">Masuk (+)</option>
                    <option value="Keluar">Keluar (-)</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label for="trx-search" class="form-label">Cari Barang / Staf</label>
                <input id="trx-search" type="text" class="form-control" placeholder="Nama barang atau staf..." oninput="filterTransaksi()">
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Log Pergerakan Stok</h2>
        <span class="text-xs text-muted">Koreksi / hapus transaksi otomatis mengembalikan stok barang</span>
    </div>
    <div class="table-wrap">
        <table class="table" id="transaksi-table">
            <thead>
                <tr>
                    <th>Tanggal &amp; Jam</th>
                    <th>Barang</th>
                    <th>Jenis</th>
                    <th>Jumlah</th>
                    <th>Oleh Staf</th>
                    <th>Catatan</th>
                    <th>Aksi Admin</th>
                </tr>
            </thead>
            <tbody id="transaksi-tbody"></tbody>
        </table>
    </div>
</div>

<x-modal id="modal-koreksi-trx" title="Koreksi / Batalkan Transaksi" size="sm">
    <p style="margin:0;">
        Batalkan transaksi <strong id="trx-cancel-info"></strong>? Stok barang akan <strong>otomatis dikembalikan</strong> seperti semula oleh sistem.
    </p>
    <x-slot:footer>
        <button type="button" class="btn btn-outline" onclick="InventoryUI.closeModal('modal-koreksi-trx')">Batal</button>
        <button type="button" class="btn btn-danger" onclick="confirmCancelTrx()">Ya, Batalkan &amp; Kembalikan Stok</button>
    </x-slot:footer>
</x-modal>
@endsection

@push('scripts')
<script>
(function () {
    let logs = [
        { id: 105, tanggal: '2026-12-17', jam: '16:45', kode: 'BRG-001', barang: 'Kopi Arabika 250g', jenis: 'Keluar', jumlah: 4, satuan: 'pcs', staf: 'Rina Sari', catatan: 'Penjualan tunai' },
        { id: 104, tanggal: '2026-12-17', jam: '15:20', kode: 'BRG-004', barang: 'Gula Aren Cair 1L', jenis: 'Keluar', jumlah: 2, satuan: 'botol', staf: 'Rina Sari', catatan: 'Pemakaian bar minuman' },
        { id: 103, tanggal: '2026-12-17', jam: '13:10', kode: 'BRG-002', barang: 'Susu UHT Full Cream 1L', jenis: 'Masuk', jumlah: 24, satuan: 'dus', staf: 'Dedi Pratama', catatan: 'Kulakan Supplier Jaya' },
        { id: 102, tanggal: '2026-12-16', jam: '18:05', kode: 'BRG-006', barang: 'Cup Plastik 16oz (50pcs)', jenis: 'Keluar', jumlah: 5, satuan: 'pack', staf: 'Dedi Pratama', catatan: 'Penjualan sore' },
        { id: 101, tanggal: '2026-12-15', jam: '10:15', kode: 'BRG-005', barang: 'Sirup Vanilla 750ml', jenis: 'Keluar', jumlah: 3, satuan: 'botol', staf: 'Rina Sari', catatan: 'Pesanan catering' },
    ];

    let targetId = null;

    function getFilteredLogs() {
        const from = document.getElementById('trx-date-from').value;
        const to = document.getElementById('trx-date-to').value;
        const jenis = document.getElementById('trx-jenis').value;
        const q = (document.getElementById('trx-search').value || '').trim().toLowerCase();

        return logs.filter(l => {
            if (from && l.tanggal < from) return false;
            if (to && l.tanggal > to) return false;
            if (jenis && l.jenis !== jenis) return false;
            if (q && !(l.barang.toLowerCase().includes(q) || l.staf.toLowerCase().includes(q) || l.kode.toLowerCase().includes(q))) return false;
            return true;
        });
    }

    window.filterTransaksi = function () {
        const list = getFilteredLogs();
        const tbody = document.getElementById('transaksi-tbody');
        tbody.innerHTML = list.length ? list.map(l => `
            <tr>
                <td class="num text-muted">${l.tanggal} <span class="text-xs">${l.jam}</span></td>
                <td>
                    <div class="font-semibold">${InventoryUI.escapeHtml(l.barang)}</div>
                    <div class="font-mono text-xs text-muted">${InventoryUI.escapeHtml(l.kode)}</div>
                </td>
                <td><span class="badge ${l.jenis === 'Keluar' ? 'badge-habis' : 'badge-aman'}">${l.jenis} (${l.jenis === 'Keluar' ? '-' : '+'})</span></td>
                <td class="num font-bold">${l.jumlah} ${l.satuan}</td>
                <td>${InventoryUI.escapeHtml(l.staf)}</td>
                <td class="text-muted">${InventoryUI.escapeHtml(l.catatan)}</td>
                <td>
                    <button type="button" class="btn btn-danger-soft btn-sm" onclick="askCancelTrx(${l.id})">Koreksi / Hapus</button>
                </td>
            </tr>
        `).join('') : '<tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:1.5rem;">Tidak ada log transaksi ditemukan.</td></tr>';
    };

    window.askCancelTrx = function (id) {
        targetId = id;
        const row = logs.find(l => l.id === id);
        document.getElementById('trx-cancel-info').textContent = `${row.jenis} ${row.jumlah} ${row.satuan} ${row.barang}`;
        InventoryUI.openModal('modal-koreksi-trx');
    };

    window.confirmCancelTrx = function () {
        if (targetId !== null) {
            const row = logs.find(l => l.id === targetId);
            logs = logs.filter(l => l.id !== targetId);
            InventoryUI.showToast(`Transaksi dibatalkan. Stok "${row.barang}" dikembalikan (${row.jenis === 'Keluar' ? '+' : '-'}${row.jumlah} ${row.satuan}).`, 'success');
            filterTransaksi();
        }
        targetId = null;
        InventoryUI.closeModal('modal-koreksi-trx');
    };

    window.exportTransaksiCsv = function () {
        const list = getFilteredLogs();
        const header = ['Tanggal', 'Jam', 'Kode', 'Nama Barang', 'Jenis', 'Jumlah', 'Satuan', 'Staf', 'Catatan'];
        const csvRows = [header.join(',')].concat(
            list.map(l => [l.tanggal, l.jam, l.kode, `"${l.barang}"`, l.jenis, l.jumlah, l.satuan, `"${l.staf}"`, `"${l.catatan}"`].join(','))
        );
        const blob = new Blob([csvRows.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'riwayat-transaksi-stok.csv';
        a.click();
        URL.revokeObjectURL(url);
        InventoryUI.showToast('File CSV riwayat transaksi berhasil diekspor.', 'success');
    };

    filterTransaksi();
})();
</script>
@endpush
