<?php

namespace Tests\Unit;

use App\Models\Barang;
use App\Services\StockService;
use PHPUnit\Framework\TestCase;

class StockServiceTest extends TestCase
{
    public function test_estimate_days_until_empty_calculates_accurately(): void
    {
        $service = new StockService();

        $habis = new Barang(['stok' => 0, 'stok_minimum' => 4, 'stok_ideal' => 12]);
        $this->assertSame('Sudah Habis', $service->estimateDaysUntilEmpty($habis, 14, false));
        $this->assertSame('Sudah Habis (0 hari)', $service->estimateDaysUntilEmpty($habis, 14, true));
        $this->assertSame('habis', $habis->status);
        $this->assertSame(12, $habis->rekomendasi_beli);

        // Sisa stok 6, total keluar 7 hari terakhir = 14 (rata-rata 2/hari) -> habis +- 3 hari lagi
        $menipis = new Barang(['stok' => 6, 'stok_minimum' => 8, 'stok_ideal' => 24]);
        $this->assertSame('Habis ± 3 hari lagi', $service->estimateDaysUntilEmpty($menipis, 14, false));
        $this->assertSame('menipis', $menipis->status);
        $this->assertSame(18, $menipis->rekomendasi_beli);
    }
}
