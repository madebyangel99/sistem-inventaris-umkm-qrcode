# Kontribusi Anggota 3 (QA & Pengembangan) — StokKita UMKM

| Atribut | Keterangan |
| :--- | :--- |
| Peran | Anggota 3 — QA & Pengembangan |
| Branch kerja | `anggota-3-qa` (dibuat dari `main`) |
| Status Git | Perubahan masih di working tree; **belum ada commit, push, merge, atau perpindahan branch** |
| Database produksi | Tidak disentuh |
| Tanggal | 18 Desember 2026 |

---

## 1. Ringkasan Kontribusi

1. Menyusun rencana pengujian QA dan menjalankan baseline test sebelum perubahan (**12 passed, 107 assertions**).
2. Menulis regression test keamanan & integritas data (**14 test**) serta test QR Code asli (**4 test**).
3. Memperbaiki bug kritis/tinggi pada integritas barang, ledger stok, rollback, QR Code, cetak label, rate limit login, sesi/password, token API akun nonaktif, duplikasi email/username case-insensitive, validasi tanggal transaksi, CSV injection, dan seeder idempoten.
4. Mengimplementasikan QR Code asli berbasis `bacon/bacon-qr-code:^3.1` (SVG lokal) dengan payload URL detail barang terproteksi, halaman detail, endpoint QR Admin, halaman cetak label mandiri, unduh SVG, dan parser payload QR di halaman catat stok.
5. Menjalankan verifikasi akhir:
   - `php artisan test`: **30 passed, 295 assertions, 0 failed** (6 kelas test).
   - `php -l` pada 21 file PHP/Blade modified/untracked (16 file `.php` + 5 file `.blade.php`): semua valid.
   - `php artisan route:list --except-vendor`: **27 route**.
   - `php artisan view:cache` + `view:clear`: berhasil.
   - `composer validate --no-check-publish`: valid.
   - `php artisan migrate --seed`: **7 migration asli** berhasil pada SQLite sementara.
6. Menjalankan **Manual QA pengembang Admin/Staf di browser** pada SQLite sementara (bukan database proyek/produksi) dan mencatat hasil aktualnya di `docs/HASIL_PENGUJIAN.md`. UAT pengguna nyata **belum dilakukan**; tabel penguji di `docs/UJI_PENGGUNA.md` tetap kosong.
7. Menghapus fitur yang dibatalkan dari lingkup beserta menu, route, controller, model, service, view, test, migration, dan dokumentasi terkait; tidak ada database yang diubah, di-rollback, atau di-drop.

---

## 2. File Baru (Untracked)

| File | Keterangan |
| :--- | :--- |
| `app/Http/Controllers/Admin/BarangQrController.php` | Endpoint QR SVG Admin (`/admin/barang/{barang}/qr`, unduh `?download=1`) dan halaman label cetak mandiri (`/admin/barang/{barang}/label`) |
| `app/Http/Controllers/BarangDetailController.php` | Halaman detail barang `/barang/{id}` untuk payload QR (auth + role staf/admin) |
| `app/Services/QrCodeService.php` | Pembuatan SVG QR asli via `bacon/bacon-qr-code` dengan payload URL detail barang |
| `resources/views/admin/qr-label.blade.php` | Halaman cetak label QR mandiri |
| `resources/views/barang/show.blade.php` | Halaman detail barang yang dituju dari QR |
| `tests/Feature/QrCodeTest.php` | 4 test QR asli, payload, proteksi akses, parser payload |
| `tests/Feature/RegressionSecurityTest.php` | 14 test regresi keamanan & integritas data |
| `docs/BUG_REPORT.md` | Laporan 12 bug yang ditemukan dan diperbaiki + status verifikasi |
| `docs/HASIL_PENGUJIAN.md` | Hasil final test otomatis, verifikasi statis, Manual QA pengembang, batasan |
| `docs/KONTRIBUSI_ANGGOTA3.md` | Dokumen ini |
| `docs/QA_TEST_PLAN.md` | Rencana QA, ruang lingkup, strategi, matriks traceability |
| `docs/UJI_PENGGUNA.md` | 8 skenario UAT dengan tabel penguji kosong |

---

## 3. File Tracked yang Diubah

| File | Ringkasan Perubahan |
| :--- | :--- |
| `app/Http/Controllers/Admin/BarangController.php` | Guard hapus barang berdasarkan riwayat transaksi/stok; edit stok via `StockService::adjustStock()` dengan transaksi `penyesuaian`; validasi kode unik |
| `app/Http/Controllers/Admin/TransaksiController.php` | Validasi filter tanggal/jenis; dukungan `penyesuaian`; sanitasi CSV formula injection |
| `app/Http/Controllers/Admin/UserController.php` | Normalisasi case-insensitive email/username, validasi unik, proteksi nonaktifkan akun sendiri |
| `app/Http/Controllers/AuthController.php` | Rate limit login, pengecekan akun nonaktif, intended redirect, logout aman |
| `app/Http/Middleware/EnsureUserRole.php` | Guard `web` eksplisit, reload user dari database, invalidasi sesi saat akun nonaktif/password berubah |
| `app/Models/StockTransaction.php` | Konstanta jenis transaksi termasuk `penyesuaian` |
| `app/Services/StockService.php` | `adjustStock()`, rollback hanya transaksi terbaru yang konsisten, penolakan rollback `penyesuaian`, estimasi habis/restock |
| `routes/web.php` | Route QR/label/detail, penghapusan fitur yang dibatalkan; total 27 route |
| `routes/api.php` | Penolakan token API akun nonaktif |
| `database/seeders/DatabaseSeeder.php` | Seeder idempoten (tidak menimpa perubahan user/stok) |
| `resources/views/admin/barang.blade.php` | Modal QR asli SVG, hapus pseudo-QR, tombol QR/Edit/Hapus |
| `resources/views/admin/transaksi.blade.php` | Filter jenis `penyesuaian`, teks modal rollback disesuaikan |
| `resources/views/stok/catat.blade.php` | Parser payload QR URL `/barang/{id}` serta validasi jumlah/stok |
| `public/js/app.js` | Integrasi modal QR/label, validasi UI, penghapusan kode pseudo-QR |
| `public/css/app.css` | Penyesuaian gaya modal/QR/print label |
| `composer.json` & `composer.lock` | Penambahan `bacon/bacon-qr-code:^3.1` |
| `tests/Feature/InventoryBackendTest.php` | Penyesuaian langkah akhir delete CRUD agar mengikuti aturan integritas tanpa melemahkan assertion utama |
| `README.md` | Pembaruan fitur, cara menjalankan, statistik final, status QA/UAT |
| `docs/ARSITEKTUR_DAN_ERD.md` | Pembaruan skema/aturan bisnis tanpa fitur yang dibatalkan, referensi pengujian terbaru |

Catatan: perubahan pada file yang dibatalkan lingkupnya sudah dibersihkan dari kode, test, migration, view, dan dokumentasi. Tidak ada file tracked berstatus deleted; file fitur yang dihapus sebelumnya berstatus untracked sehingga tidak tampil sebagai `D` di Git.

---

## 4. Hasil Verifikasi Final

| Pemeriksaan | Hasil |
| :--- | :--- |
| Test otomatis | **30 passed / 295 assertions / 0 failed** |
| Kelas test | 6 (`ExampleTest` Unit, `StockServiceTest`, `ExampleTest` Feature, `InventoryBackendTest`, `QrCodeTest`, `RegressionSecurityTest`) |
| Sintaks PHP | 21 file PHP/Blade modified/untracked valid (16 `.php` + 5 `.blade.php`) |
| Route | 27 route tanpa fitur yang dibatalkan |
| Blade | `view:cache` & `view:clear` sukses |
| Composer | `composer validate --no-check-publish` valid |
| Migration sementara | 7 migration asli + seeder pada SQLite sementara |
| Manual QA pengembang | Selesai nyata di browser Admin & Staf; 0 baris error baru di `laravel.log`; `server.err.log` kosong; console bersih dari runtime JS error (hanya HTTP 404/403 negatif yang diharapkan) |
| UAT pengguna nyata | **Belum dilaksanakan** — 8 skenario siap, tabel kosong, tidak ada data fiktif |

---

## 5. Potensi Konflik dengan Pekerjaan Anggota 1/2

Semua perubahan belum di-commit sehingga belum ada merge. File yang perlu ditinjau hati-hati saat integrasi ke `main`:

1. **Backend inti:** `app/Services/StockService.php`, `app/Http/Controllers/Admin/BarangController.php`, `TransaksiController.php`, `UserController.php`, `AuthController.php`, `EnsureUserRole.php`, `StockTransaction.php`, `DatabaseSeeder.php`.
2. **Routing & API:** `routes/web.php`, `routes/api.php` (penambahan route QR/detail/label dan penghapusan fitur yang dibatalkan).
3. **Dependency:** `composer.json` dan `composer.lock` (penambahan `bacon/bacon-qr-code`).
4. **UI/shared assets:** `public/js/app.js`, `public/css/app.css`, `resources/views/admin/barang.blade.php`, `admin/transaksi.blade.php`, `stok/catat.blade.php`.
5. **Test & dokumentasi:** `tests/Feature/InventoryBackendTest.php`, `README.md`, `docs/*.md`.

Rekomendasi integrasi: tinjau diff di branch kerja → pastikan test berjalan di branch target → cek migration di environment staging → jika environment staging/produksi pernah menjalankan migration fitur yang dibatalkan, rencanakan pembersihan tabel secara terpisah (tidak dijalankan di tugas ini). Jangan menjalankan rollback/drop pada database bersama.

---

## 6. Status Git Terakhir

- Branch aktif: `anggota-3-qa`; `main`, `origin/main`, dan `anggota-3-qa` masih di commit `919df55`.
- Belum ada commit, push, merge, pull, atau perpindahan branch.
- Tidak ada perubahan staged (`git diff --cached` kosong).
- 20 file tracked modified + 12 file untracked (lihat daftar di atas); tidak ada file sensitif/sementara yang ikut.
- `storage/logs/laravel.log`, `.env`, `vendor/`, dan `database/database.sqlite` tidak dimasukkan ke Git.
