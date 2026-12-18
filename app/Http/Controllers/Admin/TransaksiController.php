<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StockTransaction;
use App\Services\StockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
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
                    $this->csvSafe($t->created_at?->format('Y-m-d') ?? ''),
                    $this->csvSafe($t->created_at?->format('H:i') ?? ''),
                    $this->csvSafe($t->barang?->kode ?? '-'),
                    $this->csvSafe($t->barang?->nama ?? 'Barang Terhapus'),
                    $this->csvSafe($t->jenis_label),
                    (int) $t->jumlah,
                    $this->csvSafe($t->barang?->satuan ?? 'pcs'),
                    (int) $t->stok_sebelum,
                    (int) $t->stok_sesudah,
                    $this->csvSafe($t->user?->name ?? '-'),
                    $this->csvSafe($t->catatan ?? ''),
                ]);
            }

            fclose($out);
        }, 'riwayat-transaksi-stok.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Cegah CSV formula injection: sel teks yang diawali karakter pemicu formula
     * diberi prefix apostrof agar dibaca sebagai teks oleh aplikasi spreadsheet.
     */
    private function csvSafe(string $value): string
    {
        if ($value === '') {
            return '';
        }

        $firstChar = $value[0];
        $isTrigger = in_array($firstChar, ['=', '+', '-', '@', "\t", "\r"], true)
            || preg_match('/^[\s\x00-\x08\x0B\x0C\x0E-\x1F]+[=+\-@]/u', $value) === 1;

        return $isTrigger ? "'" . $value : $value;
    }

    private function filteredQuery(Request $request): Builder
    {
        $validator = Validator::make($request->query(), [
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'jenis' => ['nullable', 'string', 'max:20'],
            'q' => ['nullable', 'string', 'max:150'],
        ], [
            'from.date_format' => 'Format tanggal "Dari Tanggal" harus YYYY-MM-DD.',
            'to.date_format' => 'Format tanggal "Sampai Tanggal" harus YYYY-MM-DD.',
            'q.max' => 'Kata kunci pencarian maksimal 150 karakter.',
            'jenis.max' => 'Jenis transaksi tidak valid.',
        ]);

        $validator->after(function ($validator) use ($request) {
            $from = $request->query('from');
            $to = $request->query('to');

            if (is_string($from) && is_string($to) && $from !== '' && $to !== ''
                && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) === 1
                && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) === 1
                && $from > $to) {
                $validator->errors()->add('to', 'Tanggal "Sampai Tanggal" tidak boleh lebih awal dari "Dari Tanggal".');
            }

            $jenis = $request->query('jenis');
            if ($jenis !== null && $jenis !== '' && ! in_array(strtolower(trim((string) $jenis)), ['masuk', 'keluar', 'penyesuaian'], true)) {
                $validator->errors()->add('jenis', 'Jenis transaksi harus masuk, keluar, atau penyesuaian.');
            }
        });

        $validated = $validator->validate();

        $query = StockTransaction::with(['barang', 'user']);

        if (! empty($validated['from'])) {
            $query->whereDate('created_at', '>=', $validated['from']);
        }

        if (! empty($validated['to'])) {
            $query->whereDate('created_at', '<=', $validated['to']);
        }

        if (! empty($validated['jenis'])) {
            $query->where('jenis', strtolower(trim($validated['jenis'])));
        }

        if (! empty($validated['q'])) {
            $needle = '%' . mb_strtolower(trim($validated['q'])) . '%';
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
