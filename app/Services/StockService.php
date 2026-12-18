<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    /**
     * Catat transaksi barang masuk atau keluar secara atomik (row-level lock)
     * dan cegah stok menjadi negatif di sisi server.
     *
     * @throws ValidationException
     */
    public function recordTransaction(
        Barang|int $barang,
        User $actor,
        string $jenis,
        int $jumlah,
        ?string $catatan = null
    ): StockTransaction {
        $normalizedJenis = strtolower(trim($jenis));
        if (! in_array($normalizedJenis, [StockTransaction::JENIS_MASUK, StockTransaction::JENIS_KELUAR], true)) {
            throw ValidationException::withMessages([
                'jenis' => 'Jenis transaksi harus berupa "masuk" atau "keluar".',
            ]);
        }

        if ($jumlah <= 0) {
            throw ValidationException::withMessages([
                'jumlah' => 'Jumlah barang harus minimal 1.',
            ]);
        }

        $barangId = $barang instanceof Barang ? $barang->id : $barang;

        return DB::transaction(function () use ($barangId, $actor, $normalizedJenis, $jumlah, $catatan) {
            /** @var Barang $lockedBarang */
            $lockedBarang = Barang::whereKey($barangId)->lockForUpdate()->firstOrFail();

            $stokSebelum = (int) $lockedBarang->stok;

            if ($normalizedJenis === StockTransaction::JENIS_KELUAR) {
                if ($jumlah > $stokSebelum) {
                    throw ValidationException::withMessages([
                        'jumlah' => "Stok tidak mencukupi (tersedia: {$stokSebelum} {$lockedBarang->satuan}).",
                    ]);
                }
                $stokSesudah = $stokSebelum - $jumlah;
            } else {
                $stokSesudah = $stokSebelum + $jumlah;
            }

            $lockedBarang->update([
                'stok' => $stokSesudah,
            ]);

            $trx = StockTransaction::create([
                'barang_id' => $lockedBarang->id,
                'user_id' => $actor->id,
                'jenis' => $normalizedJenis,
                'jumlah' => $jumlah,
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => $stokSesudah,
                'catatan' => $catatan !== null && trim($catatan) !== '' ? trim($catatan) : null,
            ]);

            return $trx->load(['barang.category', 'user']);
        });
    }

    /**
     * Sesuaikan stok barang ke nilai target melalui jalur ledger terpusat.
     *
     * Dipakai oleh edit stok master barang agar setiap perubahan stok tercatat
     * sebagai transaksi penyesuaian. Mengembalikan null bila stok target sama
     * dengan stok saat ini (tidak ada perubahan).
     *
     * @throws ValidationException
     */
    public function adjustStock(
        Barang|int $barang,
        User $actor,
        int $targetStok,
        ?string $catatan = null
    ): ?StockTransaction {
        if ($targetStok < 0) {
            throw ValidationException::withMessages([
                'stok' => 'Stok tidak boleh bernilai negatif.',
            ]);
        }

        $barangId = $barang instanceof Barang ? $barang->id : $barang;

        return DB::transaction(function () use ($barangId, $actor, $targetStok, $catatan) {
            /** @var Barang $lockedBarang */
            $lockedBarang = Barang::whereKey($barangId)->lockForUpdate()->firstOrFail();

            $stokSebelum = (int) $lockedBarang->stok;
            if ($stokSebelum === $targetStok) {
                return null;
            }

            $lockedBarang->update([
                'stok' => $targetStok,
            ]);

            $trx = StockTransaction::create([
                'barang_id' => $lockedBarang->id,
                'user_id' => $actor->id,
                'jenis' => StockTransaction::JENIS_PENYESUAIAN,
                'jumlah' => abs($targetStok - $stokSebelum),
                'stok_sebelum' => $stokSebelum,
                'stok_sesudah' => $targetStok,
                'catatan' => $catatan !== null && trim($catatan) !== '' ? trim($catatan) : null,
            ]);

            return $trx->load(['barang.category', 'user']);
        });
    }

    /**
     * Batalkan / koreksi transaksi masuk atau keluar terbaru dan kembalikan stok
     * secara atomik. Transaksi penyesuaian tidak dapat dihapus langsung;
     * transaksi yang lebih lama juga ditolak agar ledger konsisten.
     *
     * @throws ValidationException
     */
    public function rollbackTransaction(StockTransaction $transaction): Barang
    {
        return DB::transaction(function () use ($transaction) {
            /** @var StockTransaction $lockedTrx */
            $lockedTrx = StockTransaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            /** @var Barang $lockedBarang */
            $lockedBarang = Barang::whereKey($lockedTrx->barang_id)->lockForUpdate()->firstOrFail();

            if ($lockedTrx->jenis === StockTransaction::JENIS_PENYESUAIAN) {
                throw ValidationException::withMessages([
                    'transaksi' => 'Transaksi penyesuaian stok tidak dapat dibatalkan langsung. Lakukan penyesuaian stok melalui edit data barang bila diperlukan.',
                ]);
            }

            if (! in_array($lockedTrx->jenis, [StockTransaction::JENIS_MASUK, StockTransaction::JENIS_KELUAR], true)) {
                throw ValidationException::withMessages([
                    'transaksi' => 'Jenis transaksi tidak dikenali sehingga tidak dapat dibatalkan.',
                ]);
            }

            $hasNewerTransaction = StockTransaction::where('barang_id', $lockedTrx->barang_id)
                ->where('id', '>', $lockedTrx->id)
                ->exists();

            if ($hasNewerTransaction) {
                throw ValidationException::withMessages([
                    'transaksi' => 'Hanya transaksi terbaru untuk barang ini yang dapat dibatalkan agar riwayat stok tetap konsisten.',
                ]);
            }

            $currentStok = (int) $lockedBarang->stok;
            if ($currentStok !== (int) $lockedTrx->stok_sesudah) {
                throw ValidationException::withMessages([
                    'transaksi' => 'Stok barang saat ini tidak cocok dengan catatan transaksi terakhir. Periksa kembali riwayat stok sebelum melakukan koreksi.',
                ]);
            }

            $restoredStok = (int) $lockedTrx->stok_sebelum;
            if ($restoredStok < 0) {
                throw ValidationException::withMessages([
                    'transaksi' => 'Pembatalan akan menghasilkan stok negatif sehingga ditolak.',
                ]);
            }

            if ($lockedTrx->jenis === StockTransaction::JENIS_MASUK && $currentStok < (int) $lockedTrx->jumlah) {
                throw ValidationException::withMessages([
                    'transaksi' => "Transaksi masuk tidak dapat dibatalkan karena sebagian stok sudah terpakai (sisa stok saat ini: {$lockedBarang->stok} {$lockedBarang->satuan}).",
                ]);
            }

            $lockedBarang->update([
                'stok' => $restoredStok,
            ]);

            $lockedTrx->delete();

            return $lockedBarang->fresh(['category']);
        });
    }

    /**
     * Estimasi berapa hari lagi stok suatu barang akan habis berdasarkan rata-rata
     * pemakaian keluar harian (7 hari terakhir, fallback ke 30 hari terakhir).
     */
    public function estimateDaysUntilEmpty(
        Barang $barang,
        ?int $outgoing7Days = null,
        bool $verboseZero = false
    ): string {
        if ($barang->stok <= 0) {
            return $verboseZero ? 'Sudah Habis (0 hari)' : 'Sudah Habis';
        }

        $sum7 = $outgoing7Days ?? (int) StockTransaction::where('barang_id', $barang->id)
            ->where('jenis', StockTransaction::JENIS_KELUAR)
            ->where('created_at', '>=', now()->subDays(7))
            ->sum('jumlah');

        $avgDaily = $sum7 / 7.0;

        if ($avgDaily <= 0) {
            $sum30 = (int) StockTransaction::where('barang_id', $barang->id)
                ->where('jenis', StockTransaction::JENIS_KELUAR)
                ->where('created_at', '>=', now()->subDays(30))
                ->sum('jumlah');
            $avgDaily = $sum30 / 30.0;
        }

        if ($avgDaily <= 0) {
            return 'Belum ada pemakaian';
        }

        $days = max(1, (int) round($barang->stok / $avgDaily));

        return "Habis ± {$days} hari lagi";
    }

    /**
     * Ambil daftar peringatan stok minimum & daftar rekomendasi restock (diurutkan dari stok 0 paling atas).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getLowStockAlerts(bool $verboseZero = false): Collection
    {
        $items = Barang::with('category')
            ->needRestock()
            ->orderBy('stok')
            ->orderByRaw('(stok_minimum - stok) DESC')
            ->orderBy('nama')
            ->get();

        if ($items->isEmpty()) {
            return collect();
        }

        $outgoing7Map = StockTransaction::where('jenis', StockTransaction::JENIS_KELUAR)
            ->where('created_at', '>=', now()->subDays(7))
            ->whereIn('barang_id', $items->pluck('id'))
            ->groupBy('barang_id')
            ->selectRaw('barang_id, SUM(jumlah) as total_keluar')
            ->pluck('total_keluar', 'barang_id');

        return $items->map(function (Barang $barang) use ($outgoing7Map, $verboseZero) {
            $sum7 = (int) ($outgoing7Map[$barang->id] ?? 0);

            return [
                'id' => $barang->id,
                'kode' => $barang->kode,
                'nama' => $barang->nama,
                'kategori' => $barang->kategori_nama,
                'stok' => $barang->stok,
                'min' => $barang->stok_minimum,
                'ideal' => $barang->target_ideal,
                'rekomendasi_beli' => $barang->rekomendasi_beli,
                'satuan' => $barang->satuan,
                'estimasi' => $this->estimateDaysUntilEmpty($barang, $sum7, $verboseZero),
                'status' => $barang->status,
            ];
        });
    }

    /**
     * Ambil 5 barang paling sering keluar dalam rentang hari terakhir.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getTopOutgoingItems(int $days = 30, int $limit = 5): Collection
    {
        $rows = StockTransaction::query()
            ->join('barangs', 'barangs.id', '=', 'stock_transactions.barang_id')
            ->where('stock_transactions.jenis', StockTransaction::JENIS_KELUAR)
            ->where('stock_transactions.created_at', '>=', now()->subDays($days))
            ->groupBy('barangs.id', 'barangs.nama', 'barangs.satuan')
            ->selectRaw('barangs.id, barangs.nama, barangs.satuan, SUM(stock_transactions.jumlah) as total_keluar')
            ->orderByDesc('total_keluar')
            ->limit($limit)
            ->get();

        if ($rows->isEmpty()) {
            return collect();
        }

        $maxTotal = max(1, (int) $rows->first()->total_keluar);

        return $rows->map(fn ($row) => [
            'id' => $row->id,
            'nama' => $row->nama,
            'total' => (int) $row->total_keluar,
            'satuan' => $row->satuan,
            'pct' => max(8, (int) round(((int) $row->total_keluar / $maxTotal) * 100)),
        ]);
    }
}
