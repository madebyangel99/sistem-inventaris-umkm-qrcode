<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\Category;
use App\Models\StockTransaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with synthetic UMKM inventory data.
     */
    public function run(): void
    {
        // 1. Akun Pengguna (2 Peran: Admin & Staf, termasuk 1 Staf Nonaktif untuk uji kasus batas)
        // Gunakan firstOrCreate agar seeder idempoten: password, status aktif, dan profil
        // akun yang sudah diubah pengguna tidak ditimpa saat seeder dijalankan ulang.
        $admin = User::firstOrCreate(
            ['email' => 'admin@umkm.id'],
            [
                'name' => 'Budi Santoso',
                'username' => 'admin',
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
                'password' => Hash::make('admin123'),
            ]
        );

        $rina = User::firstOrCreate(
            ['email' => 'staf@umkm.id'],
            [
                'name' => 'Rina Sari',
                'username' => 'staf',
                'role' => User::ROLE_STAF,
                'is_active' => true,
                'password' => Hash::make('staf123'),
            ]
        );

        $dedi = User::firstOrCreate(
            ['email' => 'dedi@umkm.id'],
            [
                'name' => 'Dedi Pratama',
                'username' => 'dedi',
                'role' => User::ROLE_STAF,
                'is_active' => true,
                'password' => Hash::make('staf123'),
            ]
        );

        User::firstOrCreate(
            ['email' => 'siti@umkm.id'],
            [
                'name' => 'Siti Aminah',
                'username' => 'siti',
                'role' => User::ROLE_STAF,
                'is_active' => false,
                'password' => Hash::make('staf123'),
            ]
        );

        // 2. Kategori Barang
        $categoriesData = [
            'Bahan Minuman' => 'Bahan baku utama minuman kopi, teh, dan bubuk rasa',
            'Susu & Dairy' => 'Produk susu UHT, krimer, dan olahan susu',
            'Pemanis' => 'Gula aren, sirup perisa, dan pemanis cair',
            'Kemasan' => 'Gelas cup, tutup, sedotan, dan kantong takeaway',
        ];

        $categories = [];
        foreach ($categoriesData as $nama => $deskripsi) {
            $categories[$nama] = Category::firstOrCreate(
                ['nama' => $nama],
                ['deskripsi' => $deskripsi]
            );
        }

        // 3. Data Master Barang (Mencakup status Aman, Menipis, dan Habis)
        $barangsData = [
            [
                'kode' => 'BRG-001',
                'nama' => 'Kopi Arabika 250g',
                'kategori' => 'Bahan Minuman',
                'satuan' => 'pcs',
                'stok' => 18,
                'stok_minimum' => 10,
                'stok_ideal' => 30,
                'harga_beli' => 65000,
            ],
            [
                'kode' => 'BRG-002',
                'nama' => 'Susu UHT Full Cream 1L',
                'kategori' => 'Susu & Dairy',
                'satuan' => 'dus',
                'stok' => 6,
                'stok_minimum' => 8,
                'stok_ideal' => 24,
                'harga_beli' => 195000,
            ],
            [
                'kode' => 'BRG-003',
                'nama' => 'Teh Matcha Bubuk 500g',
                'kategori' => 'Bahan Minuman',
                'satuan' => 'pcs',
                'stok' => 14,
                'stok_minimum' => 5,
                'stok_ideal' => 18,
                'harga_beli' => 110000,
            ],
            [
                'kode' => 'BRG-004',
                'nama' => 'Gula Aren Cair 1L',
                'kategori' => 'Pemanis',
                'satuan' => 'botol',
                'stok' => 3,
                'stok_minimum' => 6,
                'stok_ideal' => 15,
                'harga_beli' => 38000,
            ],
            [
                'kode' => 'BRG-005',
                'nama' => 'Sirup Vanilla 750ml',
                'kategori' => 'Pemanis',
                'satuan' => 'botol',
                'stok' => 0,
                'stok_minimum' => 4,
                'stok_ideal' => 12,
                'harga_beli' => 85000,
            ],
            [
                'kode' => 'BRG-006',
                'nama' => 'Cup Plastik 16oz (50pcs)',
                'kategori' => 'Kemasan',
                'satuan' => 'pack',
                'stok' => 25,
                'stok_minimum' => 10,
                'stok_ideal' => 40,
                'harga_beli' => 22000,
            ],
            [
                'kode' => 'BRG-007',
                'nama' => 'Sedotan Kertas Steril',
                'kategori' => 'Kemasan',
                'satuan' => 'pack',
                'stok' => 5,
                'stok_minimum' => 5,
                'stok_ideal' => 20,
                'harga_beli' => 15000,
            ],
            [
                'kode' => 'BRG-008',
                'nama' => 'Bubuk Cokelat Premium 1kg',
                'kategori' => 'Bahan Minuman',
                'satuan' => 'pcs',
                'stok' => 12,
                'stok_minimum' => 5,
                'stok_ideal' => 16,
                'harga_beli' => 92000,
            ],
        ];

        $barangs = [];
        $semuaBarangBaru = true;
        foreach ($barangsData as $item) {
            $kategoriNama = $item['kategori'];
            unset($item['kategori']);
            $item['category_id'] = $categories[$kategoriNama]->id;

            $barang = Barang::firstOrCreate(
                ['kode' => $item['kode']],
                $item
            );

            if (! $barang->wasRecentlyCreated) {
                $semuaBarangBaru = false;
            }

            $barangs[$item['kode']] = $barang;
        }

        // 4. Riwayat Transaksi Sintetis: hanya dibuat pada pendataan awal yang bersih
        // agar seeder berulang tidak menduplikasi log atau mengubah stok yang sudah berjalan.
        if (StockTransaction::count() > 0 || ! $semuaBarangBaru) {
            return;
        }

        $now = Carbon::now();
        $logs = [
            // Histori beberapa hari sebelumnya (untuk analitik rata-rata pemakaian harian & top 5 barang keluar)
            ['kode' => 'BRG-001', 'user' => $rina, 'jenis' => 'keluar', 'jumlah' => 12, 'awal' => 34, 'akhir' => 22, 'catatan' => 'Pemakaian bar kopi mingguan', 'at' => $now->copy()->subDays(6)->setTime(14, 15)],
            ['kode' => 'BRG-002', 'user' => $dedi, 'jenis' => 'keluar', 'jumlah' => 6, 'awal' => 18, 'akhir' => 12, 'catatan' => 'Produksi minuman susu', 'at' => $now->copy()->subDays(5)->setTime(11, 20)],
            ['kode' => 'BRG-004', 'user' => $rina, 'jenis' => 'keluar', 'jumlah' => 8, 'awal' => 13, 'akhir' => 5, 'catatan' => 'Pemakaian es kopi susu', 'at' => $now->copy()->subDays(4)->setTime(16, 10)],
            ['kode' => 'BRG-007', 'user' => $dedi, 'jenis' => 'keluar', 'jumlah' => 11, 'awal' => 16, 'akhir' => 5, 'catatan' => 'Stok counter depan', 'at' => $now->copy()->subDays(3)->setTime(10, 40)],
            ['kode' => 'BRG-006', 'user' => $dedi, 'jenis' => 'keluar', 'jumlah' => 9, 'awal' => 37, 'akhir' => 28, 'catatan' => 'Penjualan pesanan komunitas', 'at' => $now->copy()->subDays(2)->setTime(17, 30)],
            ['kode' => 'BRG-005', 'user' => $rina, 'jenis' => 'keluar', 'jumlah' => 4, 'awal' => 4, 'akhir' => 0, 'catatan' => 'Pesanan katering kantor', 'at' => $now->copy()->subDay()->setTime(15, 05)],
            ['kode' => 'BRG-002', 'user' => $dedi, 'jenis' => 'keluar', 'jumlah' => 5, 'awal' => 12, 'akhir' => 7, 'catatan' => 'Pemakaian shift sore', 'at' => $now->copy()->subDay()->setTime(18, 10)],
            ['kode' => 'BRG-003', 'user' => $admin, 'jenis' => 'masuk', 'jumlah' => 10, 'awal' => 5, 'akhir' => 15, 'catatan' => 'Restock supplier Kyoto Matcha', 'at' => $now->copy()->subDay()->setTime(9, 15)],

            // Transaksi hari ini
            ['kode' => 'BRG-003', 'user' => $rina, 'jenis' => 'keluar', 'jumlah' => 1, 'awal' => 15, 'akhir' => 14, 'catatan' => 'Kemasan penyok/rusak', 'at' => $now->copy()->setTime(9, 30)],
            ['kode' => 'BRG-006', 'user' => $rina, 'jenis' => 'keluar', 'jumlah' => 3, 'awal' => 28, 'akhir' => 25, 'catatan' => 'Penjualan takeaway pagi', 'at' => $now->copy()->setTime(11, 05)],
            ['kode' => 'BRG-002', 'user' => $rina, 'jenis' => 'masuk', 'jumlah' => 3, 'awal' => 3, 'akhir' => 6, 'catatan' => 'Kulakan darurat Supplier Jaya', 'at' => $now->copy()->setTime(13, 10)],
            ['kode' => 'BRG-004', 'user' => $rina, 'jenis' => 'keluar', 'jumlah' => 2, 'awal' => 5, 'akhir' => 3, 'catatan' => 'Pemakaian bar minuman', 'at' => $now->copy()->setTime(15, 20)],
            ['kode' => 'BRG-001', 'user' => $rina, 'jenis' => 'keluar', 'jumlah' => 4, 'awal' => 22, 'akhir' => 18, 'catatan' => 'Penjualan tunai', 'at' => $now->copy()->setTime(16, 45)],
        ];

        foreach ($logs as $row) {
            $trx = new StockTransaction([
                'barang_id' => $barangs[$row['kode']]->id,
                'user_id' => $row['user']->id,
                'jenis' => $row['jenis'],
                'jumlah' => $row['jumlah'],
                'stok_sebelum' => $row['awal'],
                'stok_sesudah' => $row['akhir'],
                'catatan' => $row['catatan'],
            ]);
            $trx->created_at = $row['at'];
            $trx->updated_at = $row['at'];
            $trx->save();
        }
    }
}
