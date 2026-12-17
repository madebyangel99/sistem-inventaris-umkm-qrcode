@extends('layouts.app')

@section('title', 'Daftar Stok Barang — StokKita UMKM')
@section('page_title', 'Daftar Stok Barang')
@section('page_subtitle', 'Mode baca saja (Read-Only) — cek ketersediaan & status stok terkini')

@section('content')
<div class="card">
    <div class="card-header">
        <div class="flex items-center gap-2 flex-wrap" style="flex:1;">
            <input
                id="search-stok"
                type="text"
                class="form-control"
                style="max-width:290px;"
                placeholder="Cari kode atau nama barang..."
                oninput="applyStokFilter()"
            >
            <select id="filter-kategori" class="form-control" style="max-width:190px;" onchange="applyStokFilter()">
                <option value="">Semua Kategori</option>
                <option value="Bahan Minuman">Bahan Minuman</option>
                <option value="Susu & Dairy">Susu &amp; Dairy</option>
                <option value="Pemanis">Pemanis</option>
                <option value="Kemasan">Kemasan</option>
            </select>
            <select id="filter-status" class="form-control" style="max-width:170px;" onchange="applyStokFilter()">
                <option value="">Semua Status</option>
                <option value="aman">Aman</option>
                <option value="menipis">Menipis</option>
                <option value="habis">Habis</option>
            </select>
        </div>
        <span class="badge badge-neutral">Read-Only (Tanpa Edit/Hapus)</span>
    </div>

    <div class="table-wrap">
        <table class="table" id="daftar-stok-table">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Stok Saat Ini</th>
                    <th>Satuan</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @php
                    $items = $barangList ?? [
                        ['kode' => 'BRG-001', 'nama' => 'Kopi Arabika 250g', 'kategori' => 'Bahan Minuman', 'stok' => 18, 'min' => 10, 'satuan' => 'pcs'],
                        ['kode' => 'BRG-002', 'nama' => 'Susu UHT Full Cream 1L', 'kategori' => 'Susu & Dairy', 'stok' => 6, 'min' => 8, 'satuan' => 'dus'],
                        ['kode' => 'BRG-003', 'nama' => 'Teh Matcha Bubuk 500g', 'kategori' => 'Bahan Minuman', 'stok' => 14, 'min' => 5, 'satuan' => 'pcs'],
                        ['kode' => 'BRG-004', 'nama' => 'Gula Aren Cair 1L', 'kategori' => 'Pemanis', 'stok' => 3, 'min' => 6, 'satuan' => 'botol'],
                        ['kode' => 'BRG-005', 'nama' => 'Sirup Vanilla 750ml', 'kategori' => 'Pemanis', 'stok' => 0, 'min' => 4, 'satuan' => 'botol'],
                        ['kode' => 'BRG-006', 'nama' => 'Cup Plastik 16oz (50pcs)', 'kategori' => 'Kemasan', 'stok' => 25, 'min' => 10, 'satuan' => 'pack'],
                        ['kode' => 'BRG-007', 'nama' => 'Sedotan Kertas Steril', 'kategori' => 'Kemasan', 'stok' => 5, 'min' => 5, 'satuan' => 'pack'],
                    ];
                @endphp
                @foreach($items as $item)
                    @php
                        $status = $item['stok'] <= 0 ? 'habis' : ($item['stok'] <= $item['min'] ? 'menipis' : 'aman');
                    @endphp
                    <tr data-search="{{ strtolower($item['kode'].' '.$item['nama']) }}" data-kategori="{{ $item['kategori'] }}" data-status="{{ $status }}">
                        <td class="font-mono text-xs">{{ $item['kode'] }}</td>
                        <td class="font-semibold">{{ $item['nama'] }}</td>
                        <td class="text-muted">{{ $item['kategori'] }}</td>
                        <td class="num font-bold">{{ $item['stok'] }}</td>
                        <td class="text-muted">{{ $item['satuan'] }}</td>
                        <td><x-status-badge :status="$status" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
function applyStokFilter() {
    const q = document.getElementById('search-stok').value.trim().toLowerCase();
    const kat = document.getElementById('filter-kategori').value;
    const st = document.getElementById('filter-status').value;
    const rows = document.querySelectorAll('#daftar-stok-table tbody tr');

    rows.forEach(row => {
        const matchQ = !q || row.dataset.search.includes(q);
        const matchKat = !kat || row.dataset.kategori === kat;
        const matchSt = !st || row.dataset.status === st;
        row.style.display = (matchQ && matchKat && matchSt) ? '' : 'none';
    });
}
</script>
@endpush
