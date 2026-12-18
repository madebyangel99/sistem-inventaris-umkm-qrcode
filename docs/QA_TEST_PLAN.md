# Rencana Pengujian QA (QA Test Plan) — StokKita UMKM

| Atribut | Keterangan |
| :--- | :--- |
| Versi dokumen | 1.1 (final lingkup tanpa fitur yang dibatalkan) |
| Tanggal | 18 Desember 2026 |
| Penyusun | Anggota 3 — QA & Pengembangan |
| Aplikasi | StokKita UMKM (Laravel 10, PHP >= 8.1) |
| Branch kerja | `anggota-3-qa` (belum di-commit/push/merge) |

---

## 1. Tujuan Pengujian

1. Memastikan fitur utama tetap berfungsi: autentikasi & RBAC 2 peran, CRUD barang, pencatatan stok masuk/keluar via QR/manual, daftar stok, peringatan stok minimum, estimasi hari habis, restock, riwayat transaksi, rollback, ekspor CSV, dan manajemen akun staf.
2. Memverifikasi perbaikan bug keamanan dan integritas data:
   - penghapusan barang ditolak bila masih berstok atau memiliki riwayat transaksi;
   - perubahan stok lewat form edit barang wajib melalui `StockService::adjustStock()` dan tercatat sebagai transaksi `penyesuaian`;
   - rollback hanya untuk transaksi `masuk`/`keluar` terbaru yang konsisten dan menolak transaksi `penyesuaian`;
   - rate limit login, invalidasi sesi saat akun nonaktif/password direset, dan penolakan token API akun nonaktif;
   - validasi email/username case-insensitive, validasi filter tanggal/jenis transaksi, sanitasi CSV formula injection, dan seeder idempoten.
3. Memverifikasi fitur QR Code asli: SVG dari `bacon/bacon-qr-code`, payload URL detail `/barang/{id}`, halaman detail terproteksi, endpoint QR Admin (`/admin/barang/{barang}/qr`), unduh SVG, halaman label cetak mandiri (`/admin/barang/{barang}/label`), dan parser payload di halaman catat stok.
4. Memastikan fitur yang dibatalkan dari lingkup sudah tidak tersedia di menu, route, controller, model, service, view, test, migration, maupun dokumentasi, tanpa menyentuh database bersama/produksi.
5. Memisahkan dengan jelas hasil **test otomatis**, **verifikasi statis**, **Manual QA pengembang**, dan **UAT pengguna nyata** (belum dilaksanakan).

---

## 2. Ruang Lingkup

### 2.1 Termasuk Pengujian

| Area | Cakupan |
| :--- | :--- |
| Autentikasi & Otorisasi | Login email/username, case-insensitive, akun nonaktif, password salah, logout, rate limit, proteksi `/admin/*` (403), intended redirect halaman detail |
| CRUD Barang | Tambah/edit/hapus, kode unik, validasi field, perubahan stok tercatat sebagai `penyesuaian`, guard hapus berdasarkan stok/riwayat transaksi |
| Pencatatan Stok | Mode masuk/keluar, validasi jumlah > 0, stok tidak cukup, stok minimum nol, atomisitas transaksi dan stok sebelum/sesudah |
| QR Code & Label | Pembuatan QR SVG asli, payload URL detail, modal QR Admin, unduh SVG, halaman detail terproteksi, halaman label mandiri, parser payload URL di halaman catat stok |
| Daftar Stok & Dashboard | Daftar stok read-only, pencarian/filter, dashboard peringatan, estimasi hari habis, rekomendasi restock |
| Riwayat & Laporan | Filter tanggal/jenis/kata kunci, validasi input filter, edit catatan, rollback aman, ekspor CSV UTF-8 dan sanitasi formula |
| Manajemen Pengguna | Tambah akun staf, validasi unik case-insensitive, reset password, aktif/nonaktif, proteksi menonaktifkan akun sendiri, invalidasi sesi |
| Kesiapan aplikasi | Sintaks PHP, daftar route, kompilasi Blade, validasi Composer, migration + seeder idempoten pada SQLite sementara |

### 2.2 Tidak Termasuk Pengujian Otomatis/Manual Pengembang

- Pelaksanaan UAT oleh pengguna nyata (diatur terpisah di `docs/UJI_PENGGUNA.md`; belum dilaksanakan).
- Pemindaian QR menggunakan kamera ponsel fisik dan verifikasi hasil cetak kertas (menunggu UAT/perangkat nyata).
- Uji beban/performance, penetration test eksternal, dan audit menyeluruh dependency lama.
- Rollback/drop tabel pada database bersama/produksi dalam kondisi apa pun.

---

## 3. Lingkungan Pengujian

| Komponen | Keterangan |
| :--- | :--- |
| OS | Windows |
| PHP | 8.3.33 (`C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe`) |
| Framework | Laravel 10 |
| Test runner | PHPUnit 10 |
| Database test otomatis | SQLite `:memory:` (terisolasi per proses test) |
| Database Manual QA | SQLite sementara di direktori temp (`stokkita-qa-manual/qa.sqlite`), 7 migration + seeder; bukan database proyek/produksi; dihapus setelah QA |
| Browser Manual QA | Browser desktop pada server lokal `http://127.0.0.1:8765` |

---

## 4. Peran dan Tanggung Jawab

| Peran | Tanggung Jawab |
| :--- | :--- |
| Anggota 3 — QA & Pengembangan | Menyusun rencana & test, memperbaiki bug, menjalankan test otomatis/static checks, menjalankan Manual QA pengembang, memperbarui dokumentasi |
| Anggota 1/2 — Pengembang backend/frontend | Meninjau diff file bersama, integrasi branch, memastikan perubahan tidak merusak modul masing-masing |
| Penguji UAT nyata (minimal 2 orang) | Menjalankan 8 skenario UAT dan mengisi tabel hasil di `docs/UJI_PENGGUNA.md` secara faktual; belum dilaksanakan |

---

## 5. Strategi Pengujian

1. **Automated Unit & Feature Test:** PHPUnit dengan SQLite `:memory:`; mencakup happy path, input invalid, boundary, dan akses tidak sah.
2. **Regression Test:** setiap bug yang diperbaiki diberi test regresi; ekspektasi test lama tidak dilemahkan agar lulus.
3. **Verifikasi Statis:** `php -l`, `route:list`, `view:cache`/`view:clear`, `composer validate`, pencarian global referensi fitur yang dihapus.
4. **Manual QA Pengembang:** alur nyata Admin dan Staf di browser pada database sementara; mengecek UI, respons server, status HTTP, flash/toast, console browser, dan log Laravel.
5. **UAT Pengguna:** rencana 8 skenario disediakan untuk pengguna nyata; hasil wajib berasal dari penguji nyata (tidak boleh diisi fiktif).

---

## 6. Kriteria Masuk dan Keluar

### 6.1 Entry Criteria

- Seluruh migration skema aplikasi tersedia (7 migration asli) dan dapat dijalankan bersih di SQLite sementara/`:memory:`.
- Dependency terpasang (`composer install`) dan konfigurasi test siap.
- Route/menu/view fitur yang dibatalkan sudah dihapus dari kode.
- Daftar skenario test dan data seeder sintetis tersedia.

### 6.2 Exit Criteria

| Kriteria | Target | Hasil Aktual |
| :--- | :--- | :--- |
| Test otomatis | 0 failed, seluruh test PASS | **30 passed, 295 assertions, 0 failed** |
| Sintaks PHP | 0 syntax error pada file PHP/Blade modified/untracked | **21 file valid** (16 `.php` + 5 `.blade.php`) |
| Route | Tidak ada route fitur yang dibatalkan; route aktif terdaftar | **27 route** |
| Blade | Berhasil dikompilasi dan cache dibersihkan | `view:cache` + `view:clear` sukses |
| Composer | `composer validate` valid | Valid |
| Migration + seeder | Berhasil pada SQLite sementara / `:memory:` | **7 migration** + seeder sukses |
| Manual QA pengembang | Alur kritis Admin/Staf lulus tanpa blocker | Selesai; rincian di `docs/HASIL_PENGUJIAN.md` |
| Log/console | Tidak ada error baru Laravel; tidak ada runtime JS error | `laravel.log` 0 baris baru; `server.err.log` kosong; console hanya HTTP 404/403 negatif yang diharapkan |
| Dokumentasi | Diperbarui dan bebas referensi fitur yang dihapus | Diperbarui |
| UAT pengguna nyata | Dilaksanakan penguji nyata | **Belum dilaksanakan** (di luar exit otomatis; status dicatat jujur) |

---

## 7. Matriks Traceability Kebutuhan ke Pengujian

| ID | Kebutuhan / Aturan | Test Otomatis Utama | Verifikasi Lain |
| :--- | :--- | :--- | :--- |
| REQ-01 | Login email/username, role Admin/Staf, proteksi `/admin/*` 403 | `InventoryBackendTest`, `RegressionSecurityTest` | Manual QA Staf/Admin |
| REQ-02 | Akun nonaktif ditolak; sesi lama berhenti saat nonaktif/password berubah; token API nonaktif ditolak | `RegressionSecurityTest` | Manual QA login akun nonaktif/reset password |
| REQ-03 | Rate limit login 5 gagal/60 detik | `RegressionSecurityTest` | — (teruji otomatis) |
| REQ-04 | CRUD barang, kode unik, validasi field | `InventoryBackendTest` | Manual QA tambah/edit/duplikat |
| REQ-05 | Guard hapus barang: tolak jika stok > 0 atau ada riwayat; barang kosong tanpa riwayat boleh dihapus | `RegressionSecurityTest`, `InventoryBackendTest` | Manual QA tiga kasus guard |
| REQ-06 | Edit stok lewat form tercatat `penyesuaian`; tidak membuat transaksi bila stok sama | `RegressionSecurityTest` | Manual QA edit stok QA-001 |
| REQ-07 | Stok masuk/keluar: jumlah > 0, tolak stok tidak cukup, jaga stok tidak negatif | `InventoryBackendTest`, `RegressionSecurityTest` | Manual QA masuk 5, keluar 2, overstock 422 |
| REQ-08 | Peringatan stok minimum, estimasi hari habis, rekomendasi restock | `InventoryBackendTest`, `StockServiceTest` | Manual QA dashboard & `/admin/restock` |
| REQ-09 | Riwayat transaksi, validasi filter tanggal/jenis, edit catatan | `RegressionSecurityTest`, `InventoryBackendTest` | Manual QA filter client/server & tanggal invalid |
| REQ-10 | Rollback hanya transaksi terbaru `masuk`/`keluar` yang konsisten; tolak transaksi lama & `penyesuaian` | `RegressionSecurityTest`, `InventoryBackendTest` | Manual QA tiga skenario rollback |
| REQ-11 | Ekspor CSV UTF-8, header/baris benar, sanitasi formula injection | `InventoryBackendTest`, `RegressionSecurityTest` | Manual QA status/header/BOM/baris CSV |
| REQ-12 | Manajemen pengguna: unik email/username case-insensitive, reset password, aktif/nonaktif, tidak bisa nonaktifkan diri sendiri | `RegressionSecurityTest` | Manual QA kelola `QA Staf` & proteksi diri |
| REQ-13 | QR Code asli SVG, payload URL detail, proteksi detail/QR/label, parser payload | `QrCodeTest` | Manual QA SVG 300×300, label, parser payload |
| REQ-14 | Seeder idempoten tidak menimpa data yang sudah diubah | `RegressionSecurityTest` | Migration + seeder SQLite sementara |
| REQ-15 | Fitur yang dibatalkan bersih dari menu/route/kode/test/migration/dokumentasi | Pencarian global + `route:list` (27 route) | Manual QA URL lama 404, menu tidak tampil |

---

## 8. Ringkasan Suite Test (30 Test)

| Suite | Jumlah Test | Cakupan Kunci |
| :--- | ---: | :--- |
| Unit `ExampleTest` | 1 | Sanity test unit |
| Unit `StockServiceTest` | 1 | Logika service stok |
| Feature `ExampleTest` | 1 | Sanity test feature |
| Feature `InventoryBackendTest` | 9 | Login/RBAC, CRUD/duplikat, transaksi, detail, estimasi habis, restock, riwayat/rollback, CSV |
| Feature `QrCodeTest` | 4 | SVG QR asli, payload URL, proteksi akses, parser payload |
| Feature `RegressionSecurityTest` | 14 | Integritas hapus/edit, rollback, rate limit, sesi/API, user case-insensitive, filter tanggal, CSV injection, seeder idempoten |
| **Total** | **30** | **295 assertions, 0 failed** |

---

## 9. Skenario Manual QA Pengembang (Ringkas)

Manual QA pengembang dijalankan pada SQLite sementara dan hasil lengkapnya ada di `docs/HASIL_PENGUJIAN.md`. Cakupan utama:

1. Staf: dashboard/menu, daftar stok + pencarian/filter, catat stok via payload QR/invalid/overstock, transaksi masuk/keluar, detail barang, URL fitur dibatalkan 404, akses endpoint Admin 403, logout.
2. Admin: login salah/benar, dashboard/restock, tambah/edit barang + duplikat, modal QR + unduh SVG + label, guard hapus stok/riwayat & hapus barang kosong, filter riwayat + validasi tanggal invalid, edit catatan, rollback ditolak (penyesuaian/transaksi lama) dan rollback terbaru sukses, ekspor CSV, kelola pengguna (tambah/reset/nonaktif/aktif/proteksi diri), login staf aktif dengan password baru.
3. Log & console: `storage/logs/laravel.log` tidak bertambah, `server.err.log` kosong, browser console tanpa runtime JS error (hanya HTTP 404/403 negatif yang diharapkan).

---

## 10. Perintah Eksekusi

```powershell
$php = 'C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe'

# Test otomatis
& $php artisan test

# Sintaks PHP (jalankan pada file PHP modified/untracked)
& $php -l app/Services/StockService.php

# Route, view, composer
& $php artisan route:list --except-vendor
& $php artisan view:cache
& $php artisan view:clear

# Composer (via phar Laragon)
& $php 'C:\laragon\bin\composer\composer.phar' validate --no-check-publish

# Pemeriksaan referensi fitur yang dihapus (gunakan pola nama fitur yang didefinisikan tim; hasil akhir harus bersih)
```

---

## 11. Manajemen Bug & Pelaporan

- Setiap bug dicatat di `docs/BUG_REPORT.md` dengan ID, prioritas, komponen, dampak, perbaikan, dan status verifikasi.
- Perbaikan bug yang menyentuh logika bisnis wajib disertai test regresi.
- Ekspektasi test lama tidak boleh dilemahkan; penyesuaian hanya dilakukan bila perilaku bisnis memang berubah dan dijelaskan transparan.
- Status akhir tidak boleh mengklaim UAT selesai sebelum penguji nyata mengisi tabel UAT.

---

## 12. Catatan Penutup

- **Database:** tidak ada rollback/drop tabel pada database proyek/produksi. Dua file migration fitur yang dibatalkan sudah dihapus dari kode; environment lain yang mungkin pernah menjalankannya harus merencanakan pembersihan tabel secara terpisah.
- **Git:** seluruh perubahan masih di working tree branch `anggota-3-qa`; belum ada commit, push, merge, atau perpindahan branch.
- **UAT:** 8 skenario tersedia di `docs/UJI_PENGGUNA.md`, tetapi belum dilaksanakan dan tabel penguji sengaja kosong.
