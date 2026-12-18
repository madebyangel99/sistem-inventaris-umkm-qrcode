<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Category;
use App\Models\User;
use App\Services\QrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class QrCodeTest extends TestCase
{
    use RefreshDatabase;

    private function makeBarang(string $kode = 'BRG-QR1', string $nama = 'Kopi QR'): Barang
    {
        $category = Category::firstOrCreate(
            ['nama' => 'Bahan Minuman'],
            ['deskripsi' => 'Kategori pengujian QR']
        );

        return Barang::create([
            'category_id' => $category->id,
            'kode' => $kode,
            'nama' => $nama,
            'satuan' => 'pcs',
            'stok' => 10,
            'stok_minimum' => 5,
            'stok_ideal' => 20,
            'harga_beli' => 50000,
        ]);
    }

    public function test_qr_payload_is_unique_protected_detail_url_and_svg_is_real_qr(): void
    {
        $service = app(QrCodeService::class);
        $barangA = $this->makeBarang('BRG-QR1', 'Kopi QR Satu');
        $barangB = $this->makeBarang('BRG-QR2', 'Kopi QR Dua');

        $payloadA = $service->payloadFor($barangA);
        $payloadB = $service->payloadFor($barangB);

        $this->assertSame(route('barang.show', ['barang' => $barangA]), $payloadA);
        $this->assertStringContainsString('/barang/' . $barangA->id, $payloadA);
        $this->assertNotSame($payloadA, $payloadB);

        $svgA = $service->svgFor($barangA);
        $svgB = $service->svgFor($barangB);

        $this->assertStringStartsWith('<?xml', $svgA);
        $this->assertStringContainsString('<svg', $svgA);
        $this->assertStringContainsString('xmlns="http://www.w3.org/2000/svg"', $svgA);
        $this->assertGreaterThan(1000, strlen($svgA));
        $this->assertNotSame($svgA, $svgB);
        $this->assertSame($svgA, $service->svgFor($barangA));

        $xml = simplexml_load_string($svgA);
        $this->assertNotFalse($xml);
        $this->assertSame('svg', $xml->getName());
    }

    public function test_qr_svg_endpoint_and_print_label_are_admin_only_and_isolated(): void
    {
        $barang = $this->makeBarang();
        $admin = User::factory()->admin()->create();
        $staf = User::factory()->staf()->create();
        $service = app(QrCodeService::class);

        $this->get("/admin/barang/{$barang->id}/qr")->assertRedirect('/login');
        $this->get("/admin/barang/{$barang->id}/label")->assertRedirect('/login');

        $this->actingAs($staf)->get("/admin/barang/{$barang->id}/qr")->assertForbidden();
        $this->actingAs($staf)->get("/admin/barang/{$barang->id}/label")->assertForbidden();

        $svgResponse = $this->actingAs($admin)->get("/admin/barang/{$barang->id}/qr");
        $svgResponse->assertOk();
        $this->assertStringContainsString('image/svg+xml', (string) $svgResponse->headers->get('Content-Type'));
        $this->assertSame($service->svgFor($barang, 300), $svgResponse->getContent());
        $this->assertStringContainsString('<svg', (string) $svgResponse->getContent());

        $downloadResponse = $this->actingAs($admin)->get("/admin/barang/{$barang->id}/qr?download=1");
        $downloadResponse->assertOk();
        $this->assertStringContainsString('attachment', (string) $downloadResponse->headers->get('Content-Disposition'));
        $this->assertStringContainsString('QR-' . $barang->kode . '.svg', (string) $downloadResponse->headers->get('Content-Disposition'));

        $labelResponse = $this->actingAs($admin)->get("/admin/barang/{$barang->id}/label");
        $labelResponse->assertOk()
            ->assertSee($barang->kode)
            ->assertSee($barang->nama)
            ->assertSee('qr-label-print', false)
            ->assertSee('<svg', false)
            ->assertDontSee('sidebar-nav', false)
            ->assertDontSee('renderQrPreview', false);
    }

    public function test_qr_detail_page_requires_authentication_follows_login_redirect_and_works_on_reload(): void
    {
        $barang = $this->makeBarang('BRG-DETAIL', 'Teh Matcha Detail');
        $staf = User::factory()->staf()->create([
            'email' => 'pemindai@umkm.id',
            'username' => 'pemindai',
            'password' => Hash::make('pindai123'),
        ]);
        $admin = User::factory()->admin()->create();

        $this->get("/barang/{$barang->id}")->assertRedirect('/login');

        // Setelah login dari tautan QR, pengguna dikembalikan ke halaman detail.
        $this->post('/login', [
            'identity' => 'pemindai@umkm.id',
            'password' => 'pindai123',
        ])->assertRedirect("/barang/{$barang->id}");
        $this->assertAuthenticatedAs($staf);

        $this->get("/barang/{$barang->id}")->assertOk()
            ->assertSee($barang->kode)
            ->assertSee($barang->nama);
        // Muat ulang halaman (request kedua) tetap berfungsi.
        $this->get("/barang/{$barang->id}")->assertOk();

        // Admin juga dapat mengakses halaman detail yang sama.
        $this->actingAs($admin)->get("/barang/{$barang->id}")->assertOk()
            ->assertSee($barang->nama);
    }

    public function test_barang_page_and_scanner_use_real_qr_endpoint_and_url_payload_parser(): void
    {
        $admin = User::factory()->admin()->create();
        $staf = User::factory()->staf()->create();
        $barang = $this->makeBarang();

        $barangPage = $this->actingAs($admin)->get('/admin/barang');
        $barangPage->assertOk()
            ->assertSee('qr-download-link', false)
            ->assertSee('qr-print-link', false)
            ->assertDontSee('renderQrPreview', false);

        $scannerPage = $this->actingAs($staf)->get('/catat-stok');
        $scannerPage->assertOk()
            ->assertSee('selectScannedPayload', false)
            ->assertSee('new URL(raw', false);

        $publicJs = (string) file_get_contents(public_path('js/app.js'));
        $this->assertStringNotContainsString('renderQrPreview', $publicJs);
        $this->assertStringNotContainsString('2166136261', $publicJs);
    }
}
