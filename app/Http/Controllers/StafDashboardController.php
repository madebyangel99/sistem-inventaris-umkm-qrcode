<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\StockTransaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StafDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $keluarTodayQuery = StockTransaction::query()
            ->where('jenis', StockTransaction::JENIS_KELUAR)
            ->whereDate('created_at', today());

        $masukTodayQuery = StockTransaction::query()
            ->where('jenis', StockTransaction::JENIS_MASUK)
            ->whereDate('created_at', today());

        $keluarCountToday = (clone $keluarTodayQuery)->count();
        $keluarUnitsToday = (int) (clone $keluarTodayQuery)->sum('jumlah');

        $masukCountToday = (clone $masukTodayQuery)->count();
        $masukUnitsToday = (int) (clone $masukTodayQuery)->sum('jumlah');

        $lowStockCount = Barang::needRestock()->count();

        $stafRecentTransactions = StockTransaction::with('barang')
            ->where('user_id', $user->id)
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (StockTransaction $trx) => [
                'waktu' => $trx->created_at?->format('H:i') ?? '-',
                'tanggal' => $trx->created_at?->format('d M Y') ?? '-',
                'kode' => $trx->barang?->kode ?? '-',
                'nama' => $trx->barang?->nama ?? 'Barang Terhapus',
                'jenis' => $trx->jenis_label,
                'jumlah' => $trx->jumlah,
                'satuan' => $trx->barang?->satuan ?? 'pcs',
                'catatan' => $trx->catatan ?: '-',
            ])
            ->all();

        return view('staf.dashboard', [
            'keluarCountToday' => $keluarCountToday,
            'keluarUnitsToday' => $keluarUnitsToday,
            'masukCountToday' => $masukCountToday,
            'masukUnitsToday' => $masukUnitsToday,
            'lowStockCount' => $lowStockCount,
            'stafRecentTransactions' => $stafRecentTransactions,
        ]);
    }
}
