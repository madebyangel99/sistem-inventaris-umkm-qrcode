<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\Category;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BarangController extends Controller
{
    public function __construct(
        private readonly StockService $stockService
    ) {
    }

    public function index(): View
    {
        $categories = Category::orderBy('nama')->pluck('nama')->all();
        if (empty($categories)) {
            $categories = ['Bahan Minuman', 'Susu & Dairy', 'Pemanis', 'Kemasan'];
        }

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
                'ideal' => $b->target_ideal,
                'satuan' => $b->satuan,
                'harga' => $b->harga_beli ?? 0,
                'status' => $b->status,
            ])
            ->values()
            ->all();

        return view('admin.barang', [
            'categories' => $categories,
            'barangPayload' => $barangList,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'kode' => strtoupper(trim((string) $request->input('kode', ''))),
        ]);

        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9\-_]+$/', 'unique:barangs,kode'],
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'string', 'max:100'],
            'satuan' => ['required', 'string', 'max:30'],
            'stok' => ['required', 'integer', 'min:0', 'max:1000000'],
            'stok_minimum' => ['required', 'integer', 'min:0', 'max:1000000'],
            'stok_ideal' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'harga_beli' => ['nullable', 'integer', 'min:0'],
        ], [
            'kode.required' => 'Kode barang wajib diisi.',
            'kode.regex' => 'Kode barang hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'kode.unique' => 'Kode barang tersebut sudah terdaftar. Gunakan kode unik lain.',
            'nama.required' => 'Nama barang wajib diisi.',
            'stok.min' => 'Stok awal tidak boleh bernilai negatif.',
            'stok_minimum.min' => 'Batas minimum tidak boleh bernilai negatif.',
        ]);

        $category = Category::firstOrCreate(['nama' => trim($validated['kategori'])]);

        $stokMin = (int) $validated['stok_minimum'];
        $stokIdeal = isset($validated['stok_ideal']) && (int) $validated['stok_ideal'] > $stokMin
            ? (int) $validated['stok_ideal']
            : max($stokMin * 2, $stokMin + 5, 10);

        $barang = Barang::create([
            'category_id' => $category->id,
            'kode' => $validated['kode'],
            'nama' => trim($validated['nama']),
            'satuan' => trim($validated['satuan']),
            'stok' => (int) $validated['stok'],
            'stok_minimum' => $stokMin,
            'stok_ideal' => $stokIdeal,
            'harga_beli' => $validated['harga_beli'] ?? null,
        ]);

        return redirect()
            ->route('admin.barang')
            ->with('success', "Barang baru \"{$barang->nama}\" ({$barang->kode}) berhasil ditambahkan.");
    }

    public function update(Request $request, Barang $barang): RedirectResponse
    {
        $request->merge([
            'kode' => strtoupper(trim((string) $request->input('kode', ''))),
        ]);

        $validated = $request->validate([
            'kode' => [
                'required',
                'string',
                'max:40',
                'regex:/^[A-Z0-9\-_]+$/',
                Rule::unique('barangs', 'kode')->ignore($barang->id),
            ],
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'string', 'max:100'],
            'satuan' => ['required', 'string', 'max:30'],
            'stok' => ['required', 'integer', 'min:0', 'max:1000000'],
            'stok_minimum' => ['required', 'integer', 'min:0', 'max:1000000'],
            'stok_ideal' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'harga_beli' => ['nullable', 'integer', 'min:0'],
        ], [
            'kode.unique' => 'Kode barang tersebut sudah dipakai barang lain.',
            'kode.regex' => 'Kode barang hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).',
        ]);

        $category = Category::firstOrCreate(['nama' => trim($validated['kategori'])]);

        $stokMin = (int) $validated['stok_minimum'];
        $stokIdeal = isset($validated['stok_ideal']) && (int) $validated['stok_ideal'] > $stokMin
            ? (int) $validated['stok_ideal']
            : max($stokMin * 2, $stokMin + 5, 10);

        $targetStok = (int) $validated['stok'];
        $stockAdjusted = false;

        DB::transaction(function () use ($request, $barang, $category, $validated, $stokMin, $stokIdeal, $targetStok, &$stockAdjusted) {
            /** @var Barang $lockedBarang */
            $lockedBarang = Barang::whereKey($barang->id)->lockForUpdate()->firstOrFail();

            $lockedBarang->update([
                'category_id' => $category->id,
                'kode' => $validated['kode'],
                'nama' => trim($validated['nama']),
                'satuan' => trim($validated['satuan']),
                'stok_minimum' => $stokMin,
                'stok_ideal' => $stokIdeal,
                'harga_beli' => $validated['harga_beli'] ?? null,
            ]);

            if ($targetStok !== (int) $lockedBarang->stok) {
                $this->stockService->adjustStock(
                    $lockedBarang,
                    $request->user(),
                    $targetStok,
                    'Penyesuaian stok melalui edit data barang'
                );
                $stockAdjusted = true;
            }
        });

        $barang->refresh();
        $message = "Data barang \"{$barang->nama}\" ({$barang->kode}) berhasil diperbarui.";
        if ($stockAdjusted) {
            $message .= ' Perubahan stok dicatat sebagai transaksi penyesuaian.';
        }

        return redirect()
            ->route('admin.barang')
            ->with('success', $message);
    }

    public function destroy(Barang $barang): RedirectResponse
    {
        $nama = $barang->nama;
        $kode = $barang->kode;

        if ($barang->stockTransactions()->exists()) {
            return redirect()
                ->route('admin.barang')
                ->with('error', "Barang \"{$nama}\" ({$kode}) tidak dapat dihapus karena sudah memiliki riwayat transaksi stok. Riwayat transaksi harus tetap utuh.");
        }

        if ((int) $barang->stok > 0) {
            return redirect()
                ->route('admin.barang')
                ->with('error', "Barang \"{$nama}\" ({$kode}) tidak dapat dihapus karena masih memiliki stok {$barang->stok} {$barang->satuan}. Kosongkan stok terlebih dahulu melalui transaksi resmi.");
        }

        $barang->delete();

        return redirect()
            ->route('admin.barang')
            ->with('success', "Barang \"{$nama}\" ({$kode}) berhasil dihapus.");
    }
}
