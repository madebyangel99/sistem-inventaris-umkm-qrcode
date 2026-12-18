@extends('layouts.app')

@section('title', 'Riwayat Transaksi')
@section('page_title', 'Riwayat Transaksi Stok')
@section('page_subtitle', 'Catatan keluar masuk barang dan penyesuaian stok.')

@section('topbar_actions')
    <button type="button" class="btn btn-outline btn-sm" onclick="exportTransaksiCsv()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        Ekspor CSV
    </button>
@endsection

@section('content')
@if(isset($errors) && $errors->any())
    <div class="alert alert-danger mb-4" role="alert">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex-shrink:0;margin-top:1px;">
            <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
        <div>
            <strong>Gagal membatalkan transaksi:</strong> {{ $errors->first() }}
        </div>
    </div>
@endif

<div class="card mb-4">
    <div class="card-body">
        <div class="grid grid-cols-4 gap-3">
            <div class="form-group" style="margin-bottom:0;">
                <label for="trx-date-from" class="form-label">Dari Tanggal</label>
                <input id="trx-date-from" type="date" class="form-control" value="{{ request('from') }}" onchange="filterTransaksi()">
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label for="trx-date-to" class="form-label">Sampai Tanggal</label>
                <input id="trx-date-to" type="date" class="form-control" value="{{ request('to') }}" onchange="filterTransaksi()">
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label for="trx-jenis" class="form-label">Jenis Transaksi</label>
                <select id="trx-jenis" class="form-control" onchange="filterTransaksi()">
                    <option value="">Semua Jenis</option>
                    <option value="Masuk">Masuk (+)</option>
                    <option value="Keluar">Keluar (-)</option>
                    <option value="Penyesuaian">Penyesuaian (+/-)</option>
                </select>
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label for="trx-search" class="form-label">Cari Barang / Staf</label>
                <input id="trx-search" type="text" class="form-control" value="{{ request('q') }}" placeholder="Nama barang atau staf..." oninput="filterTransaksi()">
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Daftar Transaksi</h2>
        <span class="text-xs text-muted">Perubahan transaksi akan otomatis menyesuaikan stok barang.</span>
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
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody id="transaksi-tbody"></tbody>
        </table>
    </div>
</div>

{{-- Modal Edit Catatan Transaksi --}}
<x-modal id="modal-edit-trx" title="Edit Catatan Transaksi" size="sm">
    <form id="form-edit-trx" action="/admin/transaksi/0" method="POST">
        @csrf
        @method('PATCH')
        <div class="form-group" style="margin-bottom:0;">
            <label for="edit-trx-catatan" class="form-label">Catatan / Keterangan</label>
            <input id="edit-trx-catatan" name="catatan" type="text" class="form-control" maxlength="255" placeholder="Contoh: Koreksi keterangan penjualan">
        </div>
    </form>
    <x-slot:footer>
        <button type="button" class="btn btn-outline" onclick="InventoryUI.closeModal('modal-edit-trx')">Batal</button>
        <button type="submit" form="form-edit-trx" class="btn btn-primary">Simpan Catatan</button>
    </x-slot:footer>
</x-modal>

{{-- Modal Batalkan Transaksi --}}
<x-modal id="modal-koreksi-trx" title="Batalkan Transaksi" size="sm">
    <p style="margin:0;">
        Batalkan transaksi <strong id="trx-cancel-info"></strong>? Stok barang akan otomatis disesuaikan kembali.
        Hanya transaksi terbaru yang dapat dibatalkan; transaksi penyesuaian tidak dapat dihapus langsung.
    </p>
    <x-slot:footer>
        <button type="button" class="btn btn-outline" onclick="InventoryUI.closeModal('modal-koreksi-trx')">Batal</button>
        <form id="form-koreksi-trx" action="/admin/transaksi/0" method="POST" style="margin:0;" onsubmit="confirmCancelTrx(event)">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">Ya, Batalkan</button>
        </form>
    </x-slot:footer>
</x-modal>
@endsection

@push('scripts')
<script>
(function () {
    let logs = @json($logsPayload ?? []);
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
                <td class="num text-muted">${InventoryUI.escapeHtml(l.tanggal)} <span class="text-xs">${InventoryUI.escapeHtml(l.jam)}</span></td>
                <td>
                    <div class="font-semibold">${InventoryUI.escapeHtml(l.barang)}</div>
                    <div class="font-mono text-xs text-muted">${InventoryUI.escapeHtml(l.kode)}</div>
                </td>
                <td><span class="badge ${l.jenis === 'Keluar' ? 'badge-habis' : (l.jenis === 'Penyesuaian' ? 'badge-neutral' : 'badge-aman')}">${InventoryUI.escapeHtml(l.jenis)} (${l.jenis === 'Keluar' ? '-' : (l.jenis === 'Penyesuaian' ? '+/-' : '+')})</span></td>
                <td class="num font-bold">${l.jumlah} ${InventoryUI.escapeHtml(l.satuan)}</td>
                <td>${InventoryUI.escapeHtml(l.staf)}</td>
                <td class="text-muted">${InventoryUI.escapeHtml(l.catatan)}</td>
                <td>
                    <div class="flex gap-1">
                        <button type="button" class="btn btn-outline btn-sm" onclick="openEditTrxModal(${l.id})">Edit Catatan</button>
                        <button type="button" class="btn btn-danger-soft btn-sm" onclick="askCancelTrx(${l.id})">Batalkan</button>
                    </div>
                </td>
            </tr>
        `).join('') : '<tr><td colspan="7" style="text-align:center;color:var(--text-muted);padding:1.5rem;">Tidak ada log transaksi ditemukan.</td></tr>';
    };

    window.openEditTrxModal = function (id) {
        const row = logs.find(l => l.id === id);
        if (!row) return;
        document.getElementById('form-edit-trx').action = `/admin/transaksi/${row.id}`;
        document.getElementById('edit-trx-catatan').value = row.catatan === '-' ? '' : row.catatan;
        InventoryUI.openModal('modal-edit-trx');
    };

    window.askCancelTrx = function (id) {
        targetId = id;
        const row = logs.find(l => l.id === id);
        if (!row) return;
        document.getElementById('trx-cancel-info').textContent = `${row.jenis} ${row.jumlah} ${row.satuan} ${row.barang}`;
        document.getElementById('form-koreksi-trx').action = `/admin/transaksi/${row.id}`;
        InventoryUI.openModal('modal-koreksi-trx');
    };

    window.confirmCancelTrx = function (e) {
        if (window.__PREVIEW_MODE__) {
            e.preventDefault();
            if (targetId !== null) {
                const row = logs.find(l => l.id === targetId);
                logs = logs.filter(l => l.id !== targetId);
                InventoryUI.showToast(`Transaksi dibatalkan. Stok "${row.barang}" dikembalikan.`, 'success');
                filterTransaksi();
            }
            targetId = null;
            InventoryUI.closeModal('modal-koreksi-trx');
        }
    };

    window.exportTransaksiCsv = function () {
        if (!window.__PREVIEW_MODE__) {
            const params = new URLSearchParams();
            const from = document.getElementById('trx-date-from').value;
            const to = document.getElementById('trx-date-to').value;
            const jenis = document.getElementById('trx-jenis').value;
            const q = (document.getElementById('trx-search').value || '').trim();
            if (from) params.set('from', from);
            if (to) params.set('to', to);
            if (jenis) params.set('jenis', jenis.toLowerCase());
            if (q) params.set('q', q);

            const qs = params.toString();
            window.location.href = '/admin/transaksi/export-csv' + (qs ? '?' + qs : '');
            return;
        }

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
