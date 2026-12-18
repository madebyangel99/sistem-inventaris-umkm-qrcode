<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Category;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InventoryBackendTest extends TestCase
{
    use RefreshDatabase;

    private function makeCategory(string $nama = 'Bahan Minuman'): Category
    {
        return Category::create([
            'nama' => $nama,
            'deskripsi' => 'Kategori pengujian',
        ]);
    }

    private function makeBarang(Category $category, array $overrides = []): Barang
    {
        return Barang::create(array_merge([
            'category_id' => $category->id,
            'kode' => 'BRG-101',
            'nama' => 'Kopi Arabika 250g',
            'satuan' => 'pcs',
            'stok' => 10,
            'stok_minimum' => 5,
            'stok_ideal' => 20,
            'harga_beli' => 65000,
        ], $overrides));
    }

    /**
     * Skenario 1 (Normal): Login dengan email atau username mengarahkan pengguna
     * sesuai peran (Admin -> /admin/dashboard, Staf -> /staf/dashboard).
     */
    public function test_login_redirects_user_according_to_role(): void
    {
        $admin = User::factory()->admin()->create([
            'username' => 'admin',
            'email' => 'admin@umkm.id',
            'password' => Hash::make('admin123'),
        ]);

        $staf = User::factory()->staf()->create([
            'username' => 'rina',
            'email' => 'staf@umkm.id',
            'password' => Hash::make('staf123'),
        ]);

        $this->post('/login', [
            'identity' => 'admin',
            'password' => 'admin123',
        ])->assertRedirect('/admin/dashboard');

        $this->assertAuthenticatedAs($admin);
        $this->post('/logout')->assertRedirect('/login');

        $this->post('/login', [
            'identity' => 'staf@umkm.id',
            'password' => 'staf123',
        ])->assertRedirect('/staf/dashboard');

        $this->assertAuthenticatedAs($staf);
    }

    /**
     * Skenario 2 (Input Tidak Valid & Kasus Batas Akun Nonaktif):
     * Kredensial salah maupun akun staf yang dinonaktifkan ditolak masuk.
     */
    public function test_login_rejects_invalid_credentials_and_inactive_accounts(): void
    {
        User::factory()->staf()->inactive()->create([
            'username' => 'siti',
            'email' => 'siti@umkm.id',
            'password' => Hash::make('staf123'),
        ]);

        $this->post('/login', [
            'identity' => 'tidakada@umkm.id',
            'password' => 'salah123',
        ])->assertSessionHas('error');
        $this->assertGuest();

        $this->post('/login', [
            'identity' => 'siti@umkm.id',
            'password' => 'staf123',
        ])->assertSessionHas('error');
        $this->assertGuest();
    }

    /**
     * Skenario 3 (Akses Tanpa Izin):
     * Guest diarahkan ke /login, sedangkan Staf yang mengakses rute /admin/* ditolak 403 Forbidden.
     */
    public function test_staf_is_forbidden_from_accessing_admin_endpoints(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');

        $staf = User::factory()->staf()->create();

        $this->actingAs($staf)->get('/staf/dashboard')->assertOk();
        $this->actingAs($staf)->get('/catat-stok')->assertOk();
        $this->actingAs($staf)->get('/daftar-stok')->assertOk();

        $this->actingAs($staf)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($staf)->get('/admin/restock')->assertForbidden();
        $this->actingAs($staf)->get('/admin/barang')->assertForbidden();
        $this->actingAs($staf)->get('/admin/transaksi')->assertForbidden();
        $this->actingAs($staf)->get('/admin/users')->assertForbidden();
        $this->actingAs($staf)->post('/admin/barang', [])->assertForbidden();
    }

    /**
     * Skenario 4 (CRUD Entitas 1 & Input Tidak Valid):
     * Admin dapat menambah, mengubah, menghapus barang, dan kode duplikat ditolak.
     */
    public function test_admin_can_perform_barang_crud_and_duplicate_code_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        // Create
        $this->actingAs($admin)->post('/admin/barang', [
            'kode' => 'brg-900',
            'nama' => 'Sirup Karamel 750ml',
            'kategori' => 'Pemanis',
            'satuan' => 'botol',
            'stok' => 12,
            'stok_minimum' => 4,
            'stok_ideal' => 16,
            'harga_beli' => 82000,
        ])->assertRedirect('/admin/barang');

        $barang = Barang::where('kode', 'BRG-900')->firstOrFail();
        $this->assertSame(12, $barang->stok);

        // Duplicate kode rejected
        $this->actingAs($admin)->post('/admin/barang', [
            'kode' => 'BRG-900',
            'nama' => 'Duplikat Barang',
            'kategori' => 'Pemanis',
            'satuan' => 'botol',
            'stok' => 5,
            'stok_minimum' => 2,
        ])->assertSessionHasErrors('kode');

        // Update
        $this->actingAs($admin)->put("/admin/barang/{$barang->id}", [
            'kode' => 'BRG-900',
            'nama' => 'Sirup Karamel Premium 750ml',
            'kategori' => 'Pemanis',
            'satuan' => 'botol',
            'stok' => 15,
            'stok_minimum' => 5,
            'stok_ideal' => 20,
            'harga_beli' => 85000,
        ])->assertRedirect('/admin/barang');

        $this->assertDatabaseHas('barangs', [
            'id' => $barang->id,
            'nama' => 'Sirup Karamel Premium 750ml',
            'stok' => 15,
        ]);

        // Edit stok langsung kini tercatat sebagai transaksi penyesuaian
        $this->assertDatabaseHas('stock_transactions', [
            'barang_id' => $barang->id,
            'jenis' => 'penyesuaian',
            'jumlah' => 3,
            'stok_sebelum' => 12,
            'stok_sesudah' => 15,
        ]);

        // Barang dengan riwayat/stok tidak boleh dihapus; buat barang kosong tanpa riwayat
        // sebagai target sah untuk memverifikasi endpoint hapus tetap berfungsi.
        $this->actingAs($admin)->post('/admin/barang', [
            'kode' => 'BRG-901',
            'nama' => 'Barang Kosong Untuk Dihapus',
            'kategori' => 'Pemanis',
            'satuan' => 'pcs',
            'stok' => 0,
            'stok_minimum' => 1,
            'stok_ideal' => 5,
        ])->assertRedirect('/admin/barang');

        $barangKosong = Barang::where('kode', 'BRG-901')->firstOrFail();

        // Delete
        $this->actingAs($admin)
            ->delete("/admin/barang/{$barangKosong->id}")
            ->assertRedirect('/admin/barang')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('barangs', ['id' => $barangKosong->id]);
        $this->assertDatabaseHas('barangs', ['id' => $barang->id, 'stok' => 15]);
    }

    /**
     * Skenario 5 (Alur Bisnis Utama):
     * Staf mencatat barang keluar & masuk, stok terbarui atomik, dan peringatan menipis aktif.
     */
    public function test_staf_can_record_stock_in_and_out_with_low_stock_warning(): void
    {
        $staf = User::factory()->staf()->create();
        $cat = $this->makeCategory();
        $barang = $this->makeBarang($cat, ['stok' => 8, 'stok_minimum' => 5]);

        // Barang keluar 4 -> sisa 4 (<= batas minimum 5 -> memicu warning)
        $this->actingAs($staf)->post('/catat-stok', [
            'jenis' => 'keluar',
            'barang_id' => $barang->id,
            'jumlah' => 4,
            'catatan' => 'Penjualan sore',
        ])->assertRedirect()
            ->assertSessionHas('success')
            ->assertSessionHas('warning');

        $this->assertSame(4, $barang->fresh()->stok);
        $this->assertDatabaseHas('stock_transactions', [
            'barang_id' => $barang->id,
            'user_id' => $staf->id,
            'jenis' => 'keluar',
            'jumlah' => 4,
            'stok_sebelum' => 8,
            'stok_sesudah' => 4,
        ]);

        // Barang masuk 6 -> sisa 10 (kembali aman)
        $this->actingAs($staf)->post('/catat-stok', [
            'jenis' => 'masuk',
            'barang_id' => $barang->id,
            'jumlah' => 6,
            'catatan' => 'Restock supplier',
        ])->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(10, $barang->fresh()->stok);
    }

    /**
     * Skenario 6 (Kasus Batas & Input Tidak Valid):
     * Jumlah keluar melebihi stok atau jumlah <= 0 ditolak server dan stok tidak berubah.
     */
    public function test_stock_out_exceeding_available_stock_or_non_positive_qty_is_rejected(): void
    {
        $staf = User::factory()->staf()->create();
        $cat = $this->makeCategory();
        $barang = $this->makeBarang($cat, ['stok' => 3]);

        // Melebihi stok tersedia
        $this->actingAs($staf)->from('/catat-stok')->post('/catat-stok', [
            'jenis' => 'keluar',
            'barang_id' => $barang->id,
            'jumlah' => 5,
        ])->assertRedirect('/catat-stok')
            ->assertSessionHasErrors('jumlah');

        // Jumlah 0 / negatif
        $this->actingAs($staf)->from('/catat-stok')->post('/catat-stok', [
            'jenis' => 'masuk',
            'barang_id' => $barang->id,
            'jumlah' => 0,
        ])->assertRedirect('/catat-stok')
            ->assertSessionHasErrors('jumlah');

        $this->assertSame(3, $barang->fresh()->stok);
        $this->assertSame(0, StockTransaction::count());
    }

    /**
     * Skenario 7 (CRUD/Audit Entitas 2 & Kasus Batas Rollback):
     * Admin dapat mengedit catatan, membatalkan transaksi (stok kembali semula),
     * serta sistem menolak pembatalan transaksi masuk yang stoknya sudah terpakai.
     */
    public function test_admin_can_update_and_rollback_transaction_with_negative_stock_protection(): void
    {
        $admin = User::factory()->admin()->create();
        $staf = User::factory()->staf()->create();
        $cat = $this->makeCategory();
        $barang = $this->makeBarang($cat, ['stok' => 5]);

        // Staf mencatat masuk 10 -> stok jadi 15
        $this->actingAs($staf)->post('/catat-stok', [
            'jenis' => 'masuk',
            'barang_id' => $barang->id,
            'jumlah' => 10,
            'catatan' => 'Kulakan awal',
        ]);
        $trxMasuk = StockTransaction::where('jenis', 'masuk')->firstOrFail();

        // Staf mencatat keluar 12 -> stok jadi 3
        $this->actingAs($staf)->post('/catat-stok', [
            'jenis' => 'keluar',
            'barang_id' => $barang->id,
            'jumlah' => 12,
            'catatan' => 'Pesanan besar',
        ]);
        $trxKeluar = StockTransaction::where('jenis', 'keluar')->firstOrFail();
        $this->assertSame(3, $barang->fresh()->stok);

        // Update catatan transaksi
        $this->actingAs($admin)->patch("/admin/transaksi/{$trxKeluar->id}", [
            'catatan' => 'Pesanan besar terverifikasi',
        ])->assertRedirect('/admin/transaksi');
        $this->assertSame('Pesanan besar terverifikasi', $trxKeluar->fresh()->catatan);

        // Kasus batas: coba batalkan trxMasuk (+10) saat sisa stok tinggal 3 -> wajib ditolak agar tidak -7!
        $this->actingAs($admin)->from('/admin/transaksi')
            ->delete("/admin/transaksi/{$trxMasuk->id}")
            ->assertRedirect('/admin/transaksi')
            ->assertSessionHasErrors('transaksi');
        $this->assertSame(3, $barang->fresh()->stok);

        // Batalkan trxKeluar (-12) -> stok kembali ke 15!
        $this->actingAs($admin)
            ->delete("/admin/transaksi/{$trxKeluar->id}")
            ->assertRedirect('/admin/transaksi')
            ->assertSessionHas('success');
        $this->assertSame(15, $barang->fresh()->stok);
        $this->assertDatabaseMissing('stock_transactions', ['id' => $trxKeluar->id]);
    }

    /**
     * Skenario 8: Ekspor CSV riwayat transaksi dan proteksi manajemen akun pengguna.
     */
    public function test_admin_can_export_csv_and_manage_staff_accounts_safely(): void
    {
        $admin = User::factory()->admin()->create();
        $cat = $this->makeCategory();
        $barang = $this->makeBarang($cat, ['stok' => 10]);

        $this->actingAs($admin)->post('/catat-stok', [
            'jenis' => 'keluar',
            'barang_id' => $barang->id,
            'jumlah' => 2,
            'catatan' => 'Uji CSV',
        ]);

        $csvResponse = $this->actingAs($admin)->get('/admin/transaksi/export-csv');
        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('Content-Type'));
        $this->assertStringContainsString('Kopi Arabika 250g', $csvResponse->streamedContent());

        // Buat akun staf baru
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Andi Gudang',
            'email' => 'andi@umkm.id',
            'role' => 'staf',
            'password' => 'rahasia123',
        ])->assertRedirect('/admin/users');

        $andi = User::where('email', 'andi@umkm.id')->firstOrFail();
        $this->assertTrue($andi->is_active);

        // Nonaktifkan staf berhasil, namun menonaktifkan diri sendiri ditolak
        $this->actingAs($admin)->patch("/admin/users/{$andi->id}/toggle-active")->assertRedirect('/admin/users');
        $this->assertFalse($andi->fresh()->is_active);

        $this->actingAs($admin)->patch("/admin/users/{$admin->id}/toggle-active")
            ->assertRedirect('/admin/users')
            ->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->is_active);
    }

    /**
     * Skenario 9: Seluruh halaman Admin & Staf berhasil dirender dengan data Seeder UMKM tanpa error.
     */
    public function test_seeded_database_renders_all_admin_and_staf_pages_successfully(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@umkm.id')->firstOrFail();
        $staf = User::where('email', 'staf@umkm.id')->firstOrFail();

        foreach ([
            '/admin/dashboard',
            '/admin/restock',
            '/admin/barang',
            '/admin/transaksi',
            '/admin/users',
            '/catat-stok',
            '/daftar-stok',
            '/staf/dashboard',
        ] as $uri) {
            $this->actingAs($admin)->get($uri)->assertOk();
        }

        foreach (['/staf/dashboard', '/catat-stok', '/daftar-stok'] as $uri) {
            $this->actingAs($staf)->get($uri)->assertOk();
        }

        $this->get('/403')->assertForbidden();
    }
}
