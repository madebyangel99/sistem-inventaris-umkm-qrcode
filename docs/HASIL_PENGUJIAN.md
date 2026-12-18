# Hasil Pengujian (Test Results) — StokKita UMKM

| Atribut | Keterangan |
| :--- | :--- |
| Tanggal eksekusi final | 18 Desember 2026 |
| Environment | Windows, PHP 8.3.33 (`C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe`), Laravel 10, PHPUnit 10, SQLite `:memory:` untuk test otomatis |
| Branch | `anggota-3-qa` (working tree, belum commit/push/merge) |
| Perintah utama | `php artisan test` |
| Status keseluruhan | **30 test PASS, 295 assertions, 0 FAIL**; verifikasi statis lulus; Manual QA pengembang Admin/Staf selesai di browser pada SQLite sementara |

---

## 1. Ringkasan Eksekusi Test Otomatis

| Tahap | Jumlah Test | Assertions | Passed | Failed | Status |
| :--- | ---: | ---: | ---: | ---: | :---: |
| Baseline sebelum perubahan | 12 | 107 | 12 | 0 | PASS |
| Setelah perbaikan inti pertama (sebelum test lama disesuaikan) | 12 | 107 | 11 | 1 | FAIL (terduga: test lama menghapus barang berstok setelah aturan integritas diberlakukan) |
| Final setelah penyesuaian test lama + regression/QR test | **30** | **295** | **30** | **0** | **PASS** |

Catatan transparansi kegagalan antara:

- Test lama `InventoryBackendTest::test_admin_can_perform_barang_crud_and_duplicate_code_is_rejected` sebelumnya berakhir dengan menghapus barang yang baru saja diubah stoknya menjadi 1. Setelah guard integritas berlaku, penghapusan itu memang harus ditolak. Ekspektasi CRUD/duplikat dipertahankan, sedangkan langkah akhir test disesuaikan agar menguji penghapusan barang kosong tanpa riwayat (sesuai aturan final) tanpa melemahkan assertion utama.
- Tidak ada test yang dilewati/skip atau dihapus ekspektasinya untuk membuat hasil PASS. Fitur yang dibatalkan lingkupnya memang dihapus beserta test-nya, bukan dibuat lulus palsu.

---

## 2. Rincian Test per Kelas (Final)

| Kelas Test | File | Fokus | Jumlah Test | Status |
| :--- | :--- | :--- | ---: | :---: |
| `ExampleTest` (Unit) | `tests/Unit/ExampleTest.php` | Sanity test unit bawaan | 1 | PASS |
| `StockServiceTest` (Unit) | `tests/Unit/StockServiceTest.php` | Logika service stok | 1 | PASS |
| `ExampleTest` (Feature) | `tests/Feature/ExampleTest.php` | Sanity test feature bawaan | 1 | PASS |
| `InventoryBackendTest` | `tests/Feature/InventoryBackendTest.php` | Login, RBAC, CRUD barang + duplikat, transaksi masuk/keluar, detail, estimasi habis, restock, riwayat + rollback, CSV | 9 | PASS |
| `QrCodeTest` | `tests/Feature/QrCodeTest.php` | QR SVG asli, payload URL detail, proteksi akses QR/label/detail, parser payload | 4 | PASS |
| `RegressionSecurityTest` | `tests/Feature/RegressionSecurityTest.php` | Integritas hapus/edit stok, rollback aman, rate limit, sesi nonaktif/reset password, token API, case-insensitive user, validasi filter, CSV injection, seeder idempoten | 14 | PASS |
| **Total** | **6 kelas test** | | **30** | **PASS** |

Total assertions lintas kelas: **295**.

---

## 3. Verifikasi Statis dan Non-PHPUnit

| Pemeriksaan | Perintah | Hasil |
| :--- | :--- | :--- |
| Regression test | `php artisan test` | **30 passed, 295 assertions, 0 failed** |
| Sintaks PHP | `php -l` pada seluruh file PHP/Blade modified/untracked (21 file: 16 `.php` + 5 `.blade.php`) | Semua **No syntax errors detected** |
| Daftar route | `php artisan route:list --except-vendor` | **27 route**; route fitur yang dibatalkan sudah tidak terdaftar |
| Kompilasi Blade | `php artisan view:cache` lalu `php artisan view:clear` | Sukses, cache view berhasil dibuat dan dibersihkan |
| Validasi Composer | `composer validate --no-check-publish` | Valid; `composer.lock` sinkron |
| Migration + seeder | `php artisan migrate --seed` pada **SQLite sementara** di direktori temp | **7 migration asli** berhasil + seeder idempoten; dipakai untuk Manual QA, lalu server dihentikan dan file sementara dihapus |
| Pemeriksaan referensi fitur yang dihapus | Pencarian global kode/dokumentasi | Tidak ada referensi tersisa pada kode, route, view, test, migration, dan dokumentasi |

Catatan: `php artisan view:cache` dijalankan setelah perubahan Blade dan dibersihkan kembali agar tidak meninggalkan artefak cache; tidak ada database proyek/produksi yang disentuh.

---

## 4. Manual QA Pengembang di Browser (Bukan UAT Pengguna)

Seluruh skenario berikut dijalankan nyata pada aplikasi Laravel berjalan (`http://127.0.0.1:8765`) dengan database **SQLite sementara** (`C:\Users\M. NURDIN\AppData\Local\Temp\opencode\stokkita-qa-manual\qa.sqlite`, 7 migration + seeder), bukan database proyek/produksi. Server dan file sementara sudah dihentikan/dihapus setelah pengujian.

> **Penting:** Ini adalah **Manual QA pengembang** untuk memverifikasi alur UI/backend. Ini **bukan UAT pengguna nyata**; tabel penguji UAT di `docs/UJI_PENGGUNA.md` tetap kosong dan tidak diisi data fiktif.

### 4.1 Manual QA Peran Staf

| No | Skenario / Aksi | Hasil Aktual |
| ---: | :--- | :--- |
| 1 | Login Staf (`staf@umkm.id`), buka dashboard | Dashboard Staf tampil; menu hanya Dashboard Staf, Catat Stok (Scan QR), Lihat Daftar Stok; tidak ada menu fitur yang dibatalkan |
| 2 | `/daftar-stok`: data awal, pencarian `susu`, filter kategori/status | 8 baris tampil; cari `susu` memfilter ke BRG-002; filter kategori `Pemanis` = 2 baris; status `menipis` = 3, `habis` = 1, `aman` = 4; pencarian tanpa hasil = 0 baris |
| 3 | `/catat-stok`: payload QR `/barang/1` dan payload tidak valid | Payload valid memilih BRG-001 (stok 18 pcs); payload tidak valid ditolak dengan pesan tidak dikenali; validasi UI stok tidak cukup (999 pcs) menonaktifkan tombol simpan dan menampilkan pesan tersedia 18 pcs |
| 4 | Catat transaksi **masuk** 5 pcs BRG-001 | Sukses; stok 18 → 23 pcs dan transaksi tercatat atas Staf |
| 5 | Catat transaksi **keluar** 2 pcs BRG-001 | Sukses; flash `Berhasil mencatat barang keluar: 2 pcs Kopi Arabika 250g (sisa stok: 21 pcs).`; stok 23 → 21 pcs |
| 6 | Kirim POST overstock 999 pcs langsung ke server (lewat fetch terautentikasi) | Ditolak server **HTTP 422** dengan pesan `Stok tidak mencukupi (tersedia: 21 pcs).`; stok tidak berubah |
| 7 | Buka detail `/barang/1` | Halaman Detail Barang tampil (stok 21 pcs, kategori, batas minimum, target ideal, harga), badge terverifikasi QR, tombol Catat Stok/Daftar Stok berfungsi |
| 8 | Akses URL fitur yang sudah dihapus | **HTTP 404** (halaman Not Found), tanpa menu/route tersisa |
| 9 | Akses endpoint Admin sebagai Staf: `/admin/barang`, `/admin/users`, `/admin/transaksi`, `/admin/restock`, `/admin/dashboard` | Semua **HTTP 403** (halaman Akses Ditolak); tidak ada kebocoran halaman Admin |
| 10 | Logout Staf | Sesi berakhir, diarahkan ke `/login` |

### 4.2 Manual QA Peran Admin

| No | Skenario / Aksi | Hasil Aktual |
| ---: | :--- | :--- |
| 11 | Login Admin dengan password salah lalu benar | Password salah ditolak dengan pesan `Email/username atau kata sandi tidak sesuai.`; login benar masuk `/admin/dashboard`; menu Admin lengkap tanpa menu fitur yang dibatalkan |
| 12 | Dashboard & `/admin/restock` | Dashboard menampilkan 8 SKU, 4 barang perlu restock, 15 transaksi saat itu; `/admin/restock` menampilkan 4 baris rekomendasi belanja ulang |
| 13 | `/admin/barang`: tambah `QA-001` (`QA Barang Uji`, stok 5, min 2, ideal 10, harga 10.000) | Berhasil; daftar menjadi 9 baris dengan baris `QA-001`; kode duplikat `QA-001` ditolak toast `Kode barang "QA-001" sudah terdaftar! Gunakan kode unik.` |
| 14 | Edit `QA-001` menjadi `QA Barang Uji Edit`, stok 8, min 3, ideal 12, harga 12.000 | Berhasil; stok berubah 5 → 8 dan tercatat transaksi `penyesuaian` (id 16, 3 pcs, stok 5 → 8) |
| 15 | Modal QR `QA-001`: pratinjau, unduh SVG, halaman label | Modal memuat gambar SVG 300×300 dari `/admin/barang/9/qr` (HTTP 200, `image/svg+xml`, 2212 bytes); unduhan `?download=1` 200; halaman label `/admin/barang/9/label` 200 HTML 5653 bytes memuat payload `/barang/9` |
| 16 | Guard hapus barang | Hapus BRG-001 ditolak karena memiliki riwayat transaksi; tambah `QA-GUARD` stok 3 lalu hapus ditolak dengan pesan stok masih 3 pcs; tambah `QA-DEL` stok 0 tanpa riwayat lalu hapus berhasil dengan toast `Barang "QA Hapus Kosong" (QA-DEL) berhasil dihapus.` |
| 17 | Filter riwayat transaksi (client-side) dan query server | 16 baris awal; filter `Keluar` = 12, `Masuk` = 3, `Penyesuaian` = 1, pencarian `QA-001` = 1, `Rina` = 10, tanggal hari ini = 8, tanggal masa depan = kosong; query server `?jenis=penyesuaian` = 1 baris |
| 18 | Filter tanggal tidak valid `?from=bukan-tanggal` | Ditolak dengan alert `Koreksi Transaksi Ditolak: Format tanggal "Dari Tanggal" harus YYYY-MM-DD.`; halaman kembali ke daftar; fetch JSON untuk `from`/`to` invalid juga **HTTP 422** |
| 19 | Ubah catatan transaksi id 14 | Modal edit catatan berhasil; catatan berubah menjadi `QA manual masuk diedit` dan tampil di riwayat |
| 20 | Rollback transaksi tidak diizinkan | Rollback transaksi `penyesuaian` id 16 ditolak (`Transaksi penyesuaian stok tidak dapat dibatalkan langsung...`); rollback transaksi lama id 14 ditolak (`Hanya transaksi terbaru untuk barang ini yang dapat dibatalkan...`); keduanya tetap ada di riwayat |
| 21 | Rollback transaksi terbaru yang sah | Admin mencatat transaksi baru id 17 (`QA rollback test`, masuk 2 pcs untuk `QA-GUARD`, stok 3 → 5) via `/catat-stok`; rollback id 17 sukses dengan toast `Transaksi Masuk (2 pcs) dibatalkan. Stok "QA Guard Stok" dikembalikan menjadi 3 pcs.`; baris id 17 hilang dan total riwayat kembali 16 |
| 22 | Ekspor CSV | `/admin/transaksi/export-csv` → **HTTP 200**, `text/csv; charset=UTF-8`, BOM UTF-8, `Content-Disposition: attachment; filename=riwayat-transaksi-stok.csv`, 17 baris (header + 16 data); filter `?jenis=penyesuaian` → 2 baris (header + 1 data); filter invalid via JSON → **HTTP 422** |
| 23 | Manajemen pengguna: tambah/reset/nonaktifkan/aktifkan `QA Staf` | Tambah `QA Staf` (`qa.staf@umkm.id`, username `qastaf`, role Staf) sukses; reset password ke `qastaf456` sukses; nonaktifkan sukses; login akun nonaktif dengan password baru ditolak `Akun Anda sedang dinonaktifkan. Hubungi Admin / Pemilik UMKM.`; aktifkan kembali sukses; login aktif dengan password baru sukses dan hanya mendapat menu Staf |
| 24 | Proteksi Admin menonaktifkan akun sendiri | Tombol nonaktifkan tidak tampil untuk baris akun sendiri; POST langsung `/admin/users/1/toggle-active` ditolak dengan pesan `Anda tidak dapat menonaktifkan akun yang sedang Anda gunakan.` |

### 4.3 Pemeriksaan Log dan Console

| Pemeriksaan | Hasil Aktual |
| :--- | :--- |
| `storage/logs/laravel.log` | Baseline 564 baris; setelah seluruh Manual QA **0 baris baru** (tidak ada exception/error Laravel baru) |
| `server.err.log` server sementara | Kosong |
| Browser console | Tidak ada runtime JS error; hanya network error yang memang diharapkan dari pengujian negatif HTTP 404 (URL fitur dihapus) dan HTTP 403 (akses endpoint Admin oleh Staf/direct fetch) |
| Kebersihan lingkungan QA | Server QA sementara (PID 4968 & child 18084) dihentikan; direktori SQLite sementara dihapus; `http://127.0.0.1:8765` tidak merespons lagi |

---

## 5. Status Fitur Setelah Pembersihan Lingkup

| Area | Status | Bukti |
| :--- | :--- | :--- |
| Login/Logout, role Admin/Staf, 403, akun nonaktif, proteksi sesi & rate limit | Berfungsi | Test + Manual QA browser |
| CRUD Barang, kode unik, guard hapus (stok/riwayat), edit stok via ledger `penyesuaian` | Berfungsi | Test + Manual QA browser |
| Catat stok masuk/keluar via input/QR payload, validasi jumlah & stok tidak cukup | Berfungsi | Test + Manual QA browser |
| Daftar Stok, pencarian & filter kategori/status | Berfungsi | Manual QA browser |
| Dashboard peringatan, estimasi hari habis, Daftar Restock | Berfungsi | Test + Manual QA browser |
| Riwayat transaksi, filter validasi, edit catatan, rollback aman, CSV export | Berfungsi | Test + Manual QA browser |
| QR Code asli SVG, modal QR, unduh SVG, halaman detail, halaman label mandiri | Berfungsi (pemindaian kamera ponsel fisik & cetak kertas belum diuji) | Test + Manual QA browser |
| Manajemen akun staf (tambah, reset password, aktif/nonaktif, proteksi akun sendiri) | Berfungsi | Test + Manual QA browser |
| Menu, route, controller, model, service, view, test, migration, dan dokumentasi fitur yang dibatalkan | Sudah dihapus | Pencarian global bersih; 27 route final; 6 kelas test final |

---

## 6. Batasan Pengujian & Catatan Database

1. **UAT pengguna nyata belum dilaksanakan:** dokumen `docs/UJI_PENGGUNA.md` masih berupa rencana dengan tabel penguji kosong; tidak ada nama, tanggal, atau hasil fiktif.
2. **Perangkat fisik belum diuji:** pemindaian QR menggunakan kamera ponsel nyata (butuh HTTPS/localhost) dan hasil cetak label di kertas masih menjadi item verifikasi UAT. Yang sudah diverifikasi pengembang: SVG QR valid 300×300, payload URL detail, parser payload di browser, halaman label 200, dan tombol unduh SVG.
3. **Tidak ada rollback/drop database:** database proyek/produksi tidak diubah sama sekali. Dua file migration fitur yang dibatalkan sudah dihapus dari kode tanpa menjalankan `migrate:rollback`/drop tabel. Jika ada environment lain yang sempat menjalankan migration tersebut sebelumnya, pembersihan tabelnya harus direncanakan dan dijalankan terpisah di environment itu (tidak dilakukan dalam pekerjaan ini).
4. **Tidak ada commit/push/merge/switch branch:** seluruh perubahan masih berada di working tree branch `anggota-3-qa` untuk ditinjau lebih lanjut sebelum digabung ke `main`.
