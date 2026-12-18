<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StockTransaction;
use App\Services\StockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransaksiController extends Controller
{
    public function __construct(
        private readonly StockService $stockService
    ) {
    }

    public function index(Request $request): View
    {
        $logs = $this->filteredQuery($request)
            ->latest()
            ->get()
            ->map(fn (StockTransaction $t) => [
                'id' => $t->id,
                'tanggal' => $t->created_at?->format('Y-m-d') ?? '',
                'jam' => $t->created_at?->format('H:i') ?? '',
                'kode' => $t->barang?->kode ?? '-',
                'barang' => $t->barang?->nama ?? 'Barang Terhapus',
                'jenis' => $t->jenis_label,
                'jumlah' => $t->jumlah,
                'satuan' => $t->barang?->satuan ?? 'pcs',
                'stok_sebelum' => $t->stok_sebelum,
                'stok_sesudah' => $t->stok_sesudah,
                'staf' => $t->user?->name ?? '-',
                'catatan' => $t->catatan ?? '-',
            ])
            ->values()
            ->all();

        return view('admin.transaksi', [
            'logsPayload' => $logs,
        ]);
    }

    public function update(Request $request, StockTransaction $transaksi): RedirectResponse
    {
        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $transaksi->update([
            'catatan' => isset($validated['catatan']) && trim($validated['catatan']) !== ''
                ? trim($validated['catatan'])
                : null,
        ]);

        return redirect()
            ->route('admin.transaksi')
            ->with('success', 'Catatan transaksi berhasil diperbarui.');
    }

    public function destroy(StockTransaction $transaksi): RedirectResponse
    {
        $jenisLabel = $transaksi->jenis_label;
        $jumlah = $transaksi->jumlah;
        $barang = $this->stockService->rollbackTransaction($transaksi);

        return redirect()
            ->route('admin.transaksi')
            ->with(
                'success',
                "Transaksi {$jenisLabel} ({$jumlah} {$barang->satuan}) dibatalkan. Stok \"{$barang->nama}\" dikembalikan menjadi {$barang->stok} {$barang->satuan}."
            );
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $rows = $this->filteredQuery($request)->latest()->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar terbaca rapi di Microsoft Excel
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Tanggal',
                'Jam',
                'Kode',
                'Nama Barang',
                'Jenis',
                'Jumlah',
                'Satuan',
                'Stok Sebelum',
                'Stok Sesudah',
                'Oleh Staf',
                'Catatan',
            ]);

            foreach ($rows as $t) {
                fputcsv($out, [
                    $t->created_at?->format('Y-m-d') ?? '',
                    $t->created_at?->format('H:i') ?? '',
                    $t->barang?->kode ?? '-',
                    $t->barang?->nama ?? 'Barang Terhapus',
                    $t->jenis_label,
                    $t->jumlah,
                    $t->barang?->satuan ?? 'pcs',
                    $t->stok_sebelum,
                    $t->stok_sesudah,
                    $t->user?->name ?? '-',
                    $t->catatan ?? '',
                ]);
            }

            fclose($out);
        }, 'riwayat-transaksi-stok.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function filteredQuery(Request $request): Builder
    {
        $query = StockTransaction::with(['barang', 'user']);

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', (string) $request->query('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', (string) $request->query('to'));
        }

        if ($request->filled('jenis')) {
            $jenis = strtolower(trim((string) $request->query('jenis')));
            if (in_array($jenis, ['masuk', 'keluar'], true)) {
                $query->where('jenis', $jenis);
            }
        }

        if ($request->filled('q')) {
            $needle = '%' . mb_strtolower(trim((string) $request->query('q'))) . '%';
            $query->where(function (Builder $sub) use ($needle) {
                $sub->whereHas('barang', function (Builder $b) use ($needle) {
                    $b->whereRaw('LOWER(nama) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(kode) LIKE ?', [$needle]);
                })->orWhereHas('user', function (Builder $u) use ($needle) {
                    $u->whereRaw('LOWER(name) LIKE ?', [$needle]);
                });
            });
        }

        return $query;
    }
}
