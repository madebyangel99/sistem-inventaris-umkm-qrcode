@extends('layouts.app')

@section('title', 'Detail Barang ' . $barang->kode)
@section('page_title', 'Detail Barang')
@section('page_subtitle', 'Informasi detail dan status stok barang.')

@section('topbar_actions')
    <a href="{{ route('stok.catat', ['selected' => $barang->kode]) }}" class="btn btn-accent btn-sm">Catat Stok Barang Ini</a>
@endsection

@section('content')
<div class="grid grid-cols-2 gap-4">
    <div class="card">
        <div class="card-header">
            <div>
                <div class="font-mono text-xs text-muted">{{ $barang->kode }}</div>
                <h2 class="card-title">{{ $barang->nama }}</h2>
            </div>
            <x-status-badge :status="$barang->status" />
        </div>
        <div class="card-body">
            <div class="table-wrap">
                <table class="table">
                    <tbody>
                        <tr>
                            <th>Kategori</th>
                            <td>{{ $barang->kategori_nama }}</td>
                        </tr>
                        <tr>
                            <th>Stok Saat Ini</th>
                            <td class="num font-bold">{{ $barang->stok }} {{ $barang->satuan }}</td>
                        </tr>
                        <tr>
                            <th>Batas Minimum</th>
                            <td class="num">{{ $barang->stok_minimum }} {{ $barang->satuan }}</td>
                        </tr>
                        <tr>
                            <th>Target Stok Ideal</th>
                            <td class="num">{{ $barang->stok_ideal }} {{ $barang->satuan }}</td>
                        </tr>
                        <tr>
                            <th>Harga Beli / Satuan</th>
                            <td class="num">{{ $barang->harga_beli ? 'Rp ' . number_format($barang->harga_beli, 0, ',', '.') : '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Akses Cepat</h2>
        </div>
        <div class="card-body">
            <p class="text-sm text-muted">Pilih tindakan untuk barang ini:</p>
            <div class="flex gap-2 flex-wrap mt-3">
                <a href="{{ route('stok.catat', ['selected' => $barang->kode]) }}" class="btn btn-accent">Catat Stok Masuk / Keluar</a>
                <a href="{{ route('stok.daftar') }}" class="btn btn-outline">Daftar Stok</a>
                @if(auth()->user()?->isAdmin())
                    <a href="{{ route('admin.barang') }}" class="btn btn-outline">Kelola Barang</a>
                    <a href="{{ route('admin.barang.label', ['barang' => $barang]) }}" target="_blank" rel="noopener" class="btn btn-primary">Cetak Label QR</a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
