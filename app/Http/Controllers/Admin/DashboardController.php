<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barang;
use App\Models\Category;
use App\Models\StockTransaction;
use App\Services\StockService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly StockService $stockService
    ) {
    }

    public function index(): View
    {
        $totalSku = Barang::count();
        $activeCategoriesCount = Category::has('barangs')->count();
        $restockCount = Barang::needRestock()->count();
        $amanCount = max(0, $totalSku - $restockCount);

        $monthQuery = StockTransaction::query()
            ->where('created_at', '>=', now()->startOfMonth());

        $totalMonthTrx = (clone $monthQuery)->count();
        $monthKeluarCount = (clone $monthQuery)->where('jenis', StockTransaction::JENIS_KELUAR)->count();
        $monthMasukCount = (clone $monthQuery)->where('jenis', StockTransaction::JENIS_MASUK)->count();

        $lowStockAlerts = $this->stockService->getLowStockAlerts(false)->all();
        $topOutgoing = $this->stockService->getTopOutgoingItems(30, 5)->all();

        return view('admin.dashboard', [
            'totalSku' => $totalSku,
            'activeCategoriesCount' => $activeCategoriesCount,
            'amanCount' => $amanCount,
            'restockCount' => $restockCount,
            'totalMonthTrx' => $totalMonthTrx,
            'monthKeluarCount' => $monthKeluarCount,
            'monthMasukCount' => $monthMasukCount,
            'lowStockAlerts' => $lowStockAlerts,
            'topOutgoing' => $topOutgoing,
        ]);
    }

    public function restock(): View
    {
        $restockList = $this->stockService->getLowStockAlerts(true)->all();

        return view('admin.restock', [
            'restockList' => $restockList,
        ]);
    }
}
