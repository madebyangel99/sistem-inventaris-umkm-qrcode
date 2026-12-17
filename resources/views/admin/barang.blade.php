@extends('layouts.app')

@section('title', 'Kelola Data Barang — StokKita UMKM')
@section('page_title', 'Kelola Data Barang (+ QR Code)')
@section('page_subtitle', 'CRUD Master Barang, pengaturan batas minimum, serta cetak label QR unik')

@section('topbar_actions')
    <button type="button" class="btn btn-accent" onclick="openAddBarangModal()">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        + Tambah Barang
    </button>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <div class="flex items-center gap-2 flex-wrap" style="flex:1;">
            <input id="barang-search" type="text" class="form-control" style="max-width:290px;" placeholder="Cari kode atau nama barang..." oninput="filterBarangTable()">
            <select id="barang-status-filter" class="form-control" style="max-width:170px;" onchange="filterBarangTable()">
                <option value="">Semua Status</option>
                <option value="aman">Aman</option>
                <option value="menipis">Menipis</option>
                <option value="habis">Habis</option>
            </select>
        </div>
        <span class="text-xs text-muted" id="barang-count-label">Menampilkan 6 barang</span>
    </div>

    <div class="table-wrap">
        <table class="table" id="master-barang-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Stok</th>
                    <th>Batas Min</th>
                    <th>Harga Beli</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody id="master-barang-tbody"></tbody>
        </table>
    </div>
</div>

{{-- Modal Tambah / Edit Barang --}}
<x-modal id="modal-barang-form" title="Tambah Barang Baru">
    <form id="form-barang" onsubmit="saveBarang(event)">
        <input type="hidden" id="edit-barang-index" value="-1">
        <div class="grid grid-cols-2 gap-3">
            <div class="form-group">
                <label for="brg-kode" class="form-label">Kode Barang (Unik)</label>
                <input id="brg-kode" type="text" class="form-control font-mono" placeholder="BRG-008" required>
            </div>
            <div class="form-group">
                <label for="brg-kategori" class="form-label">Kategori</label>
                <select id="brg-kategori" class="form-control" required>
                    <option value="Bahan Minuman">Bahan Minuman</option>
                    <option value="Susu & Dairy">Susu &amp; Dairy</option>
                    <option value="Pemanis">Pemanis</option>
                    <option value="Kemasan">Kemasan</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="brg-nama" class="form-label">Nama Barang</label>
            <input id="brg-nama" type="text" class="form-control" placeholder="Contoh: Kopi Arabika 250g" required>
        </div>

        <div class="grid grid-cols-3 gap-3">
            <div class="form-group">
                <label for="brg-satuan" class="form-label">Satuan</label>
                <select id="brg-satuan" class="form-control">
                    <option value="pcs">pcs</option>
                    <option value="dus">dus</option>
                    <option value="kg">kg</option>
                    <option value="botol">botol</option>
                    <option value="pack">pack</option>
                </select>
            </div>
            <div class="form-group">
                <label for="brg-stok" class="form-label">Stok Saat Ini</label>
                <input id="brg-stok" type="number" min="0" class="form-control num" value="10" required>
            </div>
            <div class="form-group">
                <label for="brg-min" class="form-label">Batas Minimum</label>
                <input id="brg-min" type="number" min="0" class="form-control num" value="5" required>
            </div>
        </div>

        <div class="form-group" style="margin-bottom:0;">
            <label for="brg-harga" class="form-label">Harga Beli / Satuan (Opsional)</label>
            <input id="brg-harga" type="number" min="0" class="form-control num" placeholder="Contoh: 45000">
        </div>
    </form>
    <x-slot:footer>
        <button type="button" class="btn btn-outline" onclick="InventoryUI.closeModal('modal-barang-form')">Batal</button>
        <button type="submit" form="form-barang" class="btn btn-accent">Simpan Barang</button>
    </x-slot:footer>
</x-modal>

{{-- Modal Lihat / Cetak QR Code --}}
<x-modal id="modal-qr-view" title="Label QR Code Barang" size="sm">
    <div style="text-align:center;">
        <div id="qr-preview-box" style="display:flex;justify-content:center;margin-bottom:0.85rem;"></div>
        <div id="qr-kode-label" class="font-mono font-bold" style="font-size:1.05rem;color:var(--primary);"></div>
        <div id="qr-nama-label" class="text-sm text-muted mt-1"></div>
    </div>
    <x-slot:footer>
        <button type="button" class="btn btn-outline" onclick="InventoryUI.closeModal('modal-qr-view')">Tutup</button>
        <button type="button" class="btn btn-primary" onclick="downloadQrSvg()">Unduh QR</button>
        <button type="button" class="btn btn-accent" onclick="window.print()">Cetak Label</button>
    </x-slot:footer>
</x-modal>

{{-- Modal Konfirmasi Hapus --}}
<x-modal id="modal-hapus-barang" title="Konfirmasi Hapus Barang" size="sm">
    <p style="margin:0;">Yakin ingin menghapus barang <strong id="hapus-barang-nama"></strong>? Data master yang dihapus tidak dapat dikembalikan.</p>
    <x-slot:footer>
        <button type="button" class="btn btn-outline" onclick="InventoryUI.closeModal('modal-hapus-barang')">Batal</button>
        <button type="button" class="btn btn-danger" onclick="confirmDeleteBarang()">Ya, Hapus</button>
    </x-slot:footer>
</x-modal>
@endsection

@push('scripts')
<script>
(function () {
    let barangData = [
        { kode: 'BRG-001', nama: 'Kopi Arabika 250g', kategori: 'Bahan Minuman', stok: 18, min: 10, satuan: 'pcs', harga: 65000 },
        { kode: 'BRG-002', nama: 'Susu UHT Full Cream 1L', kategori: 'Susu & Dairy', stok: 6, min: 8, satuan: 'dus', harga: 195000 },
        { kode: 'BRG-003', nama: 'Teh Matcha Bubuk 500g', kategori: 'Bahan Minuman', stok: 14, min: 5, satuan: 'pcs', harga: 110000 },
        { kode: 'BRG-004', nama: 'Gula Aren Cair 1L', kategori: 'Pemanis', stok: 3, min: 6, satuan: 'botol', harga: 38000 },
        { kode: 'BRG-005', nama: 'Sirup Vanilla 750ml', kategori: 'Pemanis', stok: 0, min: 4, satuan: 'botol', harga: 85000 },
        { kode: 'BRG-006', nama: 'Cup Plastik 16oz (50pcs)', kategori: 'Kemasan', stok: 25, min: 10, satuan: 'pack', harga: 22000 },
    ];

    let deleteTargetIndex = -1;
    let activeQrCode = '';

    function getStatus(item) {
        if (item.stok <= 0) return { key: 'habis', cls: 'badge-habis', label: 'Habis' };
        if (item.stok <= item.min) return { key: 'menipis', cls: 'badge-menipis', label: 'Menipis' };
        return { key: 'aman', cls: 'badge-aman', label: 'Aman' };
    }

    function formatRupiah(n) {
        return n ? 'Rp ' + Number(n).toLocaleString('id-ID') : '-';
    }

    window.renderBarangTable = function () {
        const q = (document.getElementById('barang-search').value || '').trim().toLowerCase();
        const stFilter = document.getElementById('barang-status-filter').value;
        const tbody = document.getElementById('master-barang-tbody');

        const rows = [];
        barangData.forEach((item, idx) => {
            const st = getStatus(item);
            const matchQ = !q || item.kode.toLowerCase().includes(q) || item.nama.toLowerCase().includes(q);
            const matchSt = !stFilter || st.key === stFilter;
            if (!matchQ || !matchSt) return;

            rows.push(`
                <tr>
                    <td class="font-mono text-xs">${InventoryUI.escapeHtml(item.kode)}</td>
                    <td class="font-semibold">${InventoryUI.escapeHtml(item.nama)}</td>
                    <td class="text-muted">${InventoryUI.escapeHtml(item.kategori)}</td>
                    <td class="num font-bold">${item.stok} ${InventoryUI.escapeHtml(item.satuan)}</td>
                    <td class="num text-muted">${item.min} ${InventoryUI.escapeHtml(item.satuan)}</td>
                    <td class="num text-muted">${formatRupiah(item.harga)}</td>
                    <td><span class="badge ${st.cls}">${st.label}</span></td>
                    <td>
                        <div class="flex gap-1">
                            <button type="button" class="btn btn-outline btn-sm" onclick="openQrModal(${idx})">QR</button>
                            <button type="button" class="btn btn-outline btn-sm" onclick="openEditBarangModal(${idx})">Edit</button>
                            <button type="button" class="btn btn-danger-soft btn-sm" onclick="askDeleteBarang(${idx})">Hapus</button>
                        </div>
                    </td>
                </tr>
            `);
        });

        tbody.innerHTML = rows.length ? rows.join('') : '<tr><td colspan="8" style="text-align:center;color:var(--text-muted);padding:1.5rem;">Tidak ada barang sesuai filter.</td></tr>';
        document.getElementById('barang-count-label').textContent = `Menampilkan ${rows.length} barang`;
    };

    window.filterBarangTable = renderBarangTable;

    window.openAddBarangModal = function () {
        document.getElementById('modal-barang-form-title').textContent = 'Tambah Barang Baru';
        document.getElementById('edit-barang-index').value = '-1';
        document.getElementById('form-barang').reset();
        document.getElementById('brg-kode').readOnly = false;
        InventoryUI.openModal('modal-barang-form');
    };

    window.openEditBarangModal = function (idx) {
        const it = barangData[idx];
        document.getElementById('modal-barang-form-title').textContent = 'Edit Data Barang';
        document.getElementById('edit-barang-index').value = String(idx);
        document.getElementById('brg-kode').value = it.kode;
        document.getElementById('brg-kode').readOnly = false;
        document.getElementById('brg-nama').value = it.nama;
        document.getElementById('brg-kategori').value = it.kategori;
        document.getElementById('brg-satuan').value = it.satuan;
        document.getElementById('brg-stok').value = it.stok;
        document.getElementById('brg-min').value = it.min;
        document.getElementById('brg-harga').value = it.harga || '';
        InventoryUI.openModal('modal-barang-form');
    };

    window.saveBarang = function (e) {
        e.preventDefault();
        const idx = parseInt(document.getElementById('edit-barang-index').value, 10);
        const kode = document.getElementById('brg-kode').value.trim().toUpperCase();
        const nama = document.getElementById('brg-nama').value.trim();

        const duplicate = barangData.some((b, i) => i !== idx && b.kode.toUpperCase() === kode);
        if (duplicate) {
            InventoryUI.showToast(`Kode barang "${kode}" sudah terdaftar! Gunakan kode unik.`, 'danger');
            return;
        }

        const payload = {
            kode,
            nama,
            kategori: document.getElementById('brg-kategori').value,
            satuan: document.getElementById('brg-satuan').value,
            stok: parseInt(document.getElementById('brg-stok').value || '0', 10),
            min: parseInt(document.getElementById('brg-min').value || '0', 10),
            harga: parseInt(document.getElementById('brg-harga').value || '0', 10),
        };

        if (idx >= 0) {
            barangData[idx] = payload;
            InventoryUI.showToast('Data barang berhasil diperbarui.', 'success');
        } else {
            barangData.unshift(payload);
            InventoryUI.showToast('Barang baru berhasil ditambahkan.', 'success');
        }

        InventoryUI.closeModal('modal-barang-form');
        renderBarangTable();
    };

    window.openQrModal = function (idx) {
        const it = barangData[idx];
        activeQrCode = it.kode;
        document.getElementById('qr-kode-label').textContent = it.kode;
        document.getElementById('qr-nama-label').textContent = it.nama;
        InventoryUI.renderQrPreview(document.getElementById('qr-preview-box'), it.kode);
        InventoryUI.openModal('modal-qr-view');
    };

    window.downloadQrSvg = function () {
        const svg = document.querySelector('#qr-preview-box svg');
        if (!svg) return;
        const blob = new Blob([svg.outerHTML], { type: 'image/svg+xml' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `QR-${activeQrCode}.svg`;
        a.click();
        URL.revokeObjectURL(url);
        InventoryUI.showToast(`Label QR ${activeQrCode} diunduh.`, 'success');
    };

    window.askDeleteBarang = function (idx) {
        deleteTargetIndex = idx;
        document.getElementById('hapus-barang-nama').textContent = `${barangData[idx].kode} (${barangData[idx].nama})`;
        InventoryUI.openModal('modal-hapus-barang');
    };

    window.confirmDeleteBarang = function () {
        if (deleteTargetIndex >= 0) {
            const removed = barangData.splice(deleteTargetIndex, 1)[0];
            InventoryUI.showToast(`Barang "${removed.nama}" dihapus.`, 'success');
            renderBarangTable();
        }
        deleteTargetIndex = -1;
        InventoryUI.closeModal('modal-hapus-barang');
    };

    renderBarangTable();
})();
</script>
@endpush
