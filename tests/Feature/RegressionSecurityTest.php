<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Category;
use App\Models\StockTransaction;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegressionSecurityTest extends TestCase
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

    public function test_barang_with_transaction_history_cannot_be_deleted_and_history_remains(): void
    {
        $admin = User::factory()->admin()->create();
        $staf = User::factory()->staf()->create();
        $barang = $this->makeBarang($this->makeCategory(), ['stok' => 10]);

        $trx = app(StockService::class)->recordTransaction($barang, $staf, 'keluar', 2, 'Pemakaian');

        $response = $this->actingAs($admin)->delete("/admin/barang/{$barang->id}");

        $response->assertRedirect('/admin/barang')
            ->assertSessionHas('error');
        $this->assertStringContainsString('riwayat transaksi', (string) session('error'));
        $this->assertDatabaseHas('barangs', ['id' => $barang->id, 'stok' => 8]);
        $this->assertDatabaseHas('stock_transactions', ['id' => $trx->id]);
    }

    public function test_barang_with_remaining_stock_cannot_be_deleted_without_transactions(): void
    {
        $admin = User::factory()->admin()->create();
        $barang = $this->makeBarang($this->makeCategory(), ['stok' => 4]);

        $this->actingAs($admin)
            ->delete("/admin/barang/{$barang->id}")
            ->assertRedirect('/admin/barang')
            ->assertSessionHas('error');

        $this->assertStringContainsString('masih memiliki stok', (string) session('error'));
        $this->assertDatabaseHas('barangs', ['id' => $barang->id, 'stok' => 4]);
        $this->assertDatabaseCount('stock_transactions', 0);
    }

    public function test_editing_stock_via_barang_form_creates_adjustment_transaction_and_cannot_be_rolled_back_directly(): void
    {
        $admin = User::factory()->admin()->create();
        $barang = $this->makeBarang($this->makeCategory(), ['stok' => 10]);

        $this->actingAs($admin)->put("/admin/barang/{$barang->id}", [
            'kode' => $barang->kode,
            'nama' => 'Kopi Arabika Premium 250g',
            'kategori' => 'Bahan Minuman',
            'satuan' => 'pcs',
            'stok' => 7,
            'stok_minimum' => 5,
            'stok_ideal' => 20,
            'harga_beli' => 70000,
        ])->assertRedirect('/admin/barang')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('barangs', [
            'id' => $barang->id,
            'nama' => 'Kopi Arabika Premium 250g',
            'stok' => 7,
        ]);

        $adjustment = StockTransaction::where('barang_id', $barang->id)
            ->where('jenis', 'penyesuaian')
            ->firstOrFail();

        $this->assertSame(3, $adjustment->jumlah);
        $this->assertSame(10, $adjustment->stok_sebelum);
        $this->assertSame(7, $adjustment->stok_sesudah);
        $this->assertSame($admin->id, $adjustment->user_id);

        // Simpan ulang tanpa perubahan stok tidak boleh menambah ledger palsu.
        $this->actingAs($admin)->put("/admin/barang/{$barang->id}", [
            'kode' => $barang->kode,
            'nama' => 'Kopi Arabika Premium 250g',
            'kategori' => 'Bahan Minuman',
            'satuan' => 'pcs',
            'stok' => 7,
            'stok_minimum' => 5,
            'stok_ideal' => 20,
            'harga_beli' => 70000,
        ])->assertRedirect('/admin/barang');

        $this->assertSame(1, StockTransaction::where('barang_id', $barang->id)->count());

        // Transaksi penyesuaian tidak dapat dihapus langsung dari riwayat.
        $this->actingAs($admin)->from('/admin/transaksi')
            ->delete("/admin/transaksi/{$adjustment->id}")
            ->assertRedirect('/admin/transaksi')
            ->assertSessionHasErrors('transaksi');
        $this->assertDatabaseHas('stock_transactions', ['id' => $adjustment->id]);
        $this->assertSame(7, $barang->fresh()->stok);
    }

    public function test_rollback_of_non_latest_transaction_is_rejected_to_preserve_ledger_consistency(): void
    {
        $admin = User::factory()->admin()->create();
        $staf = User::factory()->staf()->create();
        $barang = $this->makeBarang($this->makeCategory(), ['stok' => 5]);
        $service = app(StockService::class);

        $first = $service->recordTransaction($barang, $staf, 'masuk', 5, 'Masuk pertama');
        $second = $service->recordTransaction($barang, $staf, 'keluar', 3, 'Keluar kedua');
        $this->assertSame(7, $barang->fresh()->stok);

        $this->actingAs($admin)
            ->from('/admin/transaksi')
            ->delete("/admin/transaksi/{$first->id}")
            ->assertRedirect('/admin/transaksi')
            ->assertSessionHasErrors('transaksi');

        $this->assertSame(7, $barang->fresh()->stok);
        $this->assertDatabaseHas('stock_transactions', ['id' => $first->id]);
        $this->assertDatabaseHas('stock_transactions', ['id' => $second->id]);
    }

    public function test_inactive_account_logged_in_session_is_terminated(): void
    {
        $user = User::factory()->staf()->create(['password' => Hash::make('rahasia123')]);

        $this->actingAs($user)->get('/staf/dashboard')->assertOk();

        // Ubah langsung di database agar middleware wajib membaca status terbaru.
        User::whereKey($user->id)->update(['is_active' => false]);

        $response = $this->actingAs($user)->get('/staf/dashboard');
        $response->assertRedirect('/login')->assertSessionHas('error');
        $this->assertStringContainsString('dinonaktifkan', (string) session('error'));
        $this->assertGuest('web');
    }

    public function test_api_token_is_rejected_when_account_is_inactive(): void
    {
        $user = User::factory()->staf()->create(['password' => Hash::make('rahasia123')]);
        $token = $user->createToken('test-token')->plainTextToken;

        $this->withToken($token)->getJson('/api/user')->assertOk();

        $user->update(['is_active' => false]);
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/user')->assertForbidden();
    }

    public function test_session_is_terminated_after_password_is_reset_by_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->staf()->create(['password' => Hash::make('lama123')]);
        $oldPasswordHash = $user->password;

        $this->actingAs($user)->get('/staf/dashboard')->assertOk();

        $this->actingAs($admin)->patch("/admin/users/{$user->id}/reset-password", [
            'password' => 'baru12345',
        ])->assertRedirect('/admin/users')
            ->assertSessionHas('success');

        // Simulasikan sesi browser lama yang masih menyimpan hash password lama
        // sementara data pengguna di database sudah memakai password baru.
        $response = $this->actingAs($user->fresh())
            ->withSession(['auth_password_hash_' . $user->id => $oldPasswordHash])
            ->get('/staf/dashboard');

        $response->assertRedirect('/login')->assertSessionHas('error');
        $this->assertStringContainsString('Kata sandi', (string) session('error'));
        $this->assertGuest('web');

        // Sesi dengan objek pengguna lama (hash lama) juga harus ditolak.
        $staleResponse = $this->actingAs($user)->get('/staf/dashboard');
        $staleResponse->assertRedirect('/login')->assertSessionHas('error');
        $this->assertGuest('web');
    }

    public function test_login_is_rate_limited_after_repeated_failed_attempts(): void
    {
        $user = User::factory()->staf()->create([
            'email' => 'target@umkm.id',
            'username' => 'target',
            'password' => Hash::make('benar123'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'identity' => 'target@umkm.id',
                'password' => 'salah123',
            ])->assertSessionHas('error');
        }

        $this->post('/login', [
            'identity' => 'target@umkm.id',
            'password' => 'benar123',
        ])->assertRedirect()
            ->assertSessionHas('error');

        $this->assertStringContainsString('Terlalu banyak percobaan login', (string) session('error'));
        $this->assertGuest();
    }

    public function test_login_accepts_case_insensitive_email_and_username(): void
    {
        $user = User::factory()->staf()->create([
            'email' => 'kasir@umkm.id',
            'username' => 'kasir',
            'password' => Hash::make('sandi123'),
        ]);

        $this->post('/login', [
            'identity' => 'KASIR@UMKM.ID',
            'password' => 'sandi123',
        ])->assertRedirect('/staf/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');

        $this->post('/login', [
            'identity' => 'Kasir',
            'password' => 'sandi123',
        ])->assertRedirect('/staf/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_duplicate_email_and_username_are_rejected_case_insensitively(): void
    {
        $admin = User::factory()->admin()->create();

        User::create([
            'name' => 'Akun Lama',
            'username' => 'budi',
            'email' => 'budi@umkm.id',
            'role' => User::ROLE_STAF,
            'is_active' => true,
            'password' => Hash::make('sandi123'),
        ]);

        // Data legacy dengan kapitalisasi berbeda tetap harus terdeteksi.
        User::create([
            'name' => 'Akun Legacy',
            'username' => 'LEGACYUSER',
            'email' => 'Legacy@UMKM.id',
            'role' => User::ROLE_STAF,
            'is_active' => true,
            'password' => Hash::make('sandi123'),
        ]);

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Duplikat',
            'email' => 'BUDI@UMKM.ID',
            'username' => 'Budi',
            'role' => 'staf',
            'password' => 'sandi123',
        ])->assertSessionHasErrors(['email', 'username']);

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Duplikat Legacy',
            'email' => 'LEGACY@umkm.id',
            'username' => 'legacyuser',
            'role' => 'staf',
            'password' => 'sandi123',
        ])->assertSessionHasErrors(['email', 'username']);

        $this->assertDatabaseCount('users', 3);

        // Email/username baru dengan huruf kapital disimpan lowercase dan unik.
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Pengguna Baru',
            'email' => 'BARU@UMKM.ID',
            'username' => 'BaruUser',
            'role' => 'staf',
            'password' => 'sandi123',
        ])->assertRedirect('/admin/users')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'email' => 'baru@umkm.id',
            'username' => 'baruuser',
        ]);
    }

    public function test_stock_validation_handles_exact_zero_negative_quantity_and_insufficient_stock(): void
    {
        $staf = User::factory()->staf()->create();
        $barang = $this->makeBarang($this->makeCategory(), ['stok' => 0]);

        // Stok tepat nol: keluar 1 harus ditolak, masuk dengan jumlah 0/negatif ditolak.
        $this->actingAs($staf)->from('/catat-stok')->post('/catat-stok', [
            'jenis' => 'keluar',
            'barang_id' => $barang->id,
            'jumlah' => 1,
        ])->assertSessionHasErrors('jumlah');

        $this->actingAs($staf)->from('/catat-stok')->post('/catat-stok', [
            'jenis' => 'masuk',
            'barang_id' => $barang->id,
            'jumlah' => 0,
        ])->assertSessionHasErrors('jumlah');

        $this->actingAs($staf)->from('/catat-stok')->post('/catat-stok', [
            'jenis' => 'masuk',
            'barang_id' => $barang->id,
            'jumlah' => -5,
        ])->assertSessionHasErrors('jumlah');

        $this->actingAs($staf)->from('/catat-stok')->post('/catat-stok', [
            'jenis' => 'rusak',
            'barang_id' => $barang->id,
            'jumlah' => 1,
        ])->assertSessionHasErrors('jenis');

        $this->assertSame(0, $barang->fresh()->stok);
        $this->assertDatabaseCount('stock_transactions', 0);

        // Masuk 3 saat stok 0 berhasil; keluar tepat sebesar stok (3) boleh hingga nol.
        $this->actingAs($staf)->post('/catat-stok', [
            'jenis' => 'masuk',
            'barang_id' => $barang->id,
            'jumlah' => 3,
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertSame(3, $barang->fresh()->stok);

        $this->actingAs($staf)->post('/catat-stok', [
            'jenis' => 'keluar',
            'barang_id' => $barang->id,
            'jumlah' => 3,
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertSame(0, $barang->fresh()->stok);
        $this->assertDatabaseCount('stock_transactions', 2);
    }

    public function test_csv_export_neutralizes_formula_injection_cells(): void
    {
        $admin = User::factory()->admin()->create();
        $staf = User::factory()->staf()->create();
        $barang = $this->makeBarang($this->makeCategory(), [
            'kode' => 'BRG-XSS',
            'nama' => '=2+2',
            'stok' => 10,
        ]);

        app(StockService::class)->recordTransaction($barang, $staf, 'keluar', 1, '+SUM(1,2)');

        $response = $this->actingAs($admin)->get('/admin/transaksi/export-csv');
        $response->assertOk();
        $csv = $response->streamedContent();

        $this->assertStringContainsString("'=2+2", $csv);
        $this->assertStringContainsString("'+SUM(1,2)", $csv);
        $this->assertStringNotContainsString(',=2+2', $csv);
        $this->assertStringNotContainsString(',+SUM(1,2)', $csv);
        $this->assertStringContainsString('Tanggal', $csv);
    }

    public function test_transaction_date_filters_reject_invalid_dates_and_reversed_range(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin/transaksi?from=2026-02-30')
            ->assertRedirect()
            ->assertSessionHasErrors('from');

        $this->actingAs($admin)
            ->get('/admin/transaksi?from=2026-12-10&to=2026-12-01')
            ->assertRedirect()
            ->assertSessionHasErrors('to');

        $this->actingAs($admin)
            ->get('/admin/transaksi/export-csv?to=bukan-tanggal')
            ->assertRedirect()
            ->assertSessionHasErrors('to');

        $this->actingAs($admin)
            ->get('/admin/transaksi?from=2026-01-01&to=2026-12-31')
            ->assertOk();
    }

    public function test_seeder_rerun_is_idempotent_and_preserves_changed_users_and_stock(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@umkm.id')->firstOrFail();
        $barang = Barang::where('kode', 'BRG-001')->firstOrFail();

        $counts = [
            'users' => User::count(),
            'categories' => Category::count(),
            'barangs' => Barang::count(),
            'transactions' => StockTransaction::count(),
        ];

        $admin->update([
            'name' => 'Nama Admin Dipertahankan',
            'password' => Hash::make('passwordBaru123'),
            'is_active' => false,
        ]);
        $barang->update(['stok' => 77]);

        $passwordHash = $admin->fresh()->password;

        $this->seed();
        $this->seed();

        $admin->refresh();
        $barang->refresh();

        $this->assertSame($passwordHash, $admin->password);
        $this->assertTrue(Hash::check('passwordBaru123', $admin->password));
        $this->assertSame('Nama Admin Dipertahankan', $admin->name);
        $this->assertFalse($admin->is_active);
        $this->assertSame(77, $barang->stok);

        $this->assertSame($counts['users'], User::count());
        $this->assertSame($counts['categories'], Category::count());
        $this->assertSame($counts['barangs'], Barang::count());
        $this->assertSame($counts['transactions'], StockTransaction::count());
    }
}
