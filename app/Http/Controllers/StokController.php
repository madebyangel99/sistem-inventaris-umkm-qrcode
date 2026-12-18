<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Category;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StokController extends Controller
{
    public function __construct(
        private readonly StockService $stockService
    ) {
    }

    public function create(): View
    {
        $itemsPayload = Barang::with('category')
            ->orderBy('kode')
            ->get()
            ->map(fn (Barang $b) => [
                'id' => $b->id,
                'kode' => $b->kode,
                'nama' => $b->nama,
                'kategori' => $b->kategori_nama,
                'satuan' => $b->satuan,
                'stok' => $b->stok,
                'min' => $b->stok_minimum,
            ])
            ->values()
            ->all();

        return view('stok.catat', [
            'itemsPayload' => $itemsPayload,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jenis' => ['required', 'string', 'in:masuk,keluar'],
            'barang_id' => ['required', 'integer', 'exists:barangs,id'],
            'jumlah' => ['required', 'integer', 'min:1', 'max:100000'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'jenis.required' => 'Mode transaksi (masuk/keluar) wajib dipilih.',
            'jenis.in' => 'Mode transaksi tidak valid.',
            'barang_id.required' => 'Silakan pilih barang terlebih dahulu.',
            'barang_id.exists' => 'Barang yang dipilih tidak terdaftar di sistem.',
            'jumlah.required' => 'Jumlah barang wajib diisi.',
            'jumlah.integer' => 'Jumlah barang harus berupa angka bulat.',
            'jumlah.min' => 'Jumlah barang harus minimal 1.',
        ]);

        $trx = $this->stockService->recordTransaction(
            (int) $validated['barang_id'],
            $request->user(),
            $validated['jenis'],
            (int) $validated['jumlah'],
            $validated['catatan'] ?? null
        );

        $barang = $trx->barang;
        $jenisText = $trx->jenis === 'keluar' ? 'barang keluar' : 'barang masuk';

        $redirect = redirect()
            ->route('stok.catat', [
                'mode' => $trx->jenis,
                'selected' => $barang->kode,
            ])
            ->with(
                'success',
                "Berhasil mencatat {$jenisText}: {$trx->jumlah} {$barang->satuan} {$barang->nama} (sisa stok: {$barang->stok} {$barang->satuan})."
            );

        if ($barang->stok <= 0) {
            $redirect->with(
                'warning',
                "Peringatan Kritis: Stok barang \"{$barang->nama}\" sekarang HABIS (0 {$barang->satuan})!"
            );
        } elseif ($barang->stok <= $barang->stok_minimum) {
            $redirect->with(
                'warning',
                "Perhatian: Stok barang \"{$barang->nama}\" sekarang menipis (sisa {$barang->stok} {$barang->satuan}, batas minimum {$barang->stok_minimum} {$barang->satuan})!"
            );
        }

        return $redirect;
    }

    public function index(): View
    {
        $categories = Category::orderBy('nama')->pluck('nama')->all();

        $barangList = Barang::with('category')
            ->orderBy('kode')
            ->get()
            ->map(fn (Barang $b) => [
                'id' => $b->id,
                'kode' => $b->kode,
                'nama' => $b->nama,
                'kategori' => $b->kategori_nama,
                'stok' => $b->stok,
                'min' => $b->stok_minimum,
                'satuan' => $b->satuan,
            ])
            ->all();

        return view('stok.daftar', [
            'categories' => $categories,
            'barangList' => $barangList,
        ]);
    }
}
