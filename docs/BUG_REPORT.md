# Laporan Bug (Bug Report) — StokKita UMKM

| Atribut | Keterangan |
| :--- | :--- |
| Tanggal | 18 Desember 2026 |
| Penyusun | Anggota 3 — QA & Pengembangan |
| Branch | `anggota-3-qa` |
| Status umum | Semua bug dalam cakupan telah diperbaiki dan diverifikasi test otomatis serta Manual QA pengembang; UAT pengguna nyata masih menunggu pelaksanaan |

---

## 1. Ringkasan Bug Ditemukan dan Diperbaiki

| ID | Prioritas | Komponen | Ringkasan Bug / Kesenjangan | Perbaikan | Status |
| :--- | :---: | :--- | :--- | :--- | :---: |
| BUG-001 | Tinggi | `Admin\BarangController::destroy` | Barang dengan stok tersisa atau riwayat transaksi dapat dihapus; berpotensi menghilangkan jejak audit dan merusak kalkulasi stok. | Tolak hapus bila punya `stock_transactions` atau `stok > 0`; barang kosong tanpa riwayat tetap dapat dihapus. | Closed — test PASS |
| BUG-002 | Tinggi | `Admin\BarangController::update`, `StockService` | Edit stok langsung melalui form barang mengubah angka stok tanpa jejak transaksi. | Stok diubah di dalam transaksi database melalui `StockService::adjustStock()` dan dicatat sebagai transaksi `penyesuaian`; bila nilai stok sama tidak membuat transaksi palsu. | Closed — test PASS |
| BUG-003 | Tinggi | `StockService::rollbackTransaction` | Rollback tidak membatasi transaksi terbaru, tidak memeriksa kecocokan stok saat ini dengan `stok_sesudah`, dan belum menolak jenis `penyesuaian`; rollback transaksi lama dapat merusak konsistensi ledger. | Hanya transaksi `masuk`/`keluar` terbaru dengan stok konsisten yang dapat di-rollback; transaksi `penyesuaian` ditolak; nilai stok dikembalikan ke `stok_sebelum` dalam transaksi atomik. | Closed — test PASS |
| BUG-004 | Tinggi | QR Code (`public/js/app.js`, `admin/barang.blade.php`) | QR yang ditampilkan hanyalah pseudo-QR dari hash FNV di JavaScript, tidak dapat dipindai, dan tidak mengarah ke halaman barang yang valid. | Ganti total dengan QR SVG asli dari `bacon/bacon-qr-code` v3.1.1 melalui `QrCodeService`; endpoint `/admin/barang/{barang}/qr`; modal memuat gambar SVG asli. | Closed — test PASS; browser QA PASS; scan kamera fisik menunggu UAT |
| BUG-005 | Tinggi | Cetak label QR & scanner (`admin/barang.blade.php`, `stok/catat.blade.php`, CSS) | Tombol cetak memanggil `window.print()` halaman admin sehingga seluruh UI ikut tercetak; scanner hanya mencocokkan teks kode, belum mendukung payload QR berupa URL. | Buat halaman cetak mandiri `/admin/barang/{barang}/label` + CSS print; scanner mem-parse URL `/barang/{id}` dan mencocokkan ke item lokal sambil tetap mendukung input kode manual. | Closed — test PASS; browser QA PASS; cetak fisik & kamera menunggu UAT |
| BUG-006 | Tinggi | `AuthController::login` | Tidak ada pembatasan percobaan login; rentan brute force kredensial. | Rate limit 5 percobaan gagal per 60 detik per kombinasi identitas (lowercase) + IP menggunakan `RateLimiter`; login sukses membersihkan penghitung. | Closed — test PASS |
| BUG-007 | Tinggi | `routes/api.php`, `EnsureUserRole` | `/api/user` tetap mengembalikan data pengguna yang sudah dinonaktifkan; verifikasi web juga belum memuat ulang status akun dari database. | `/api/user` mengembalikan 403 untuk akun nonaktif; middleware web eksplisit memakai guard `web` dan memuat ulang user dari database sehingga status nonaktif/perubahan peran langsung berlaku. | Closed — test PASS |
| BUG-008 | Tinggi | `EnsureUserRole`, `AuthController::login` | Setelah Admin mereset password pengguna, sesi lama pengguna tersebut tetap dapat mengakses halaman. | Simpan hash password terautentikasi di sesi per-ID pengguna saat login; middleware membandingkannya dengan hash user dari database (dan mendeteksi objek guard yang stale). Jika berbeda, logout, invalidasi sesi, regenerate token, dan arahkan ke login. | Closed — test PASS |
| BUG-009 | Sedang | `Admin\UserController::store` | Validasi unique email/username case-sensitive dan input disimpan/divalidasi sebelum normalisasi; email/username berbeda kapitalisasi dapat lolos validasi lalu memicu duplikasi/error database. Login juga perlu konsistensi case-insensitive. | Normalisasi lowercase sebelum validasi, cek duplikat dengan `LOWER(...)`, penyimpanan lowercase, generator username memakai perbandingan case-insensitive; ditambah regression login/duplikasi. | Closed — test PASS |
| BUG-010 | Sedang | `Admin\TransaksiController` | Parameter filter tanggal/jenis tidak divalidasi; tanggal tidak valid atau rentang terbalik dapat menghasilkan query tidak benar; `jenis=penyesuaian` belum dikenali di filter/UI. | Validasi `from`/`to` format `Y-m-d`, rentang `from <= to`, dan jenis `masuk/keluar/penyesuaian`; filter penyesuaian ditambahkan ke UI dan query. | Closed — test PASS |
| BUG-011 | Sedang | `Admin\TransaksiController::exportCsv` | Nilai sel dari input pengguna (nama barang, catatan, nama user) dapat diawali `=`, `+`, `-`, `@`, tab/CR; berisiko formula injection saat CSV dibuka di spreadsheet. | Semua sel teks dilewatkan sanitizer `csvSafe()` yang memberi prefix apostrof pada sel berpotensi formula; angka tetap numerik. | Closed — test PASS |
| BUG-012 | Sedang | `DatabaseSeeder` | `updateOrCreate` menimpa password, status aktif, nama, stok/atribut barang setiap seeder dijalankan ulang; log sintetis juga berisiko dibuat tidak konsisten pada data yang sudah berjalan. | Gunakan `firstOrCreate` untuk user/kategori/barang; log sintetis hanya dibuat pada kondisi awal yang seluruh barangnya baru dan tabel transaksi kosong; jalankan ulang tidak menimpa perubahan pengguna/stok. | Closed — test PASS |

---

## 2. Detail Bug Kritis

### BUG-001 — Penghapusan Barang Merusak Integritas Data

- **Dampak:** Riwayat `stock_transactions` ikut terhapus (foreign key cascade) atau stok hilang tanpa audit; laporan estimasi/restock bisa salah.
- **Langkah reproduksi (sebelum perbaikan):** buat barang berstok 10, catat transaksi keluar 2, lalu Admin memanggil `DELETE /admin/barang/{id}` → barang dan riwayat terhapus.
- **Perbaikan:** pengecekan riwayat transaksi dan sisa stok di controller sebelum `delete()`; respons redirect dengan pesan kesalahan, data tetap ada.
- **Verifikasi:** `RegressionSecurityTest::test_barang_with_transaction_history_cannot_be_deleted_and_history_remains`, `test_barang_with_remaining_stock_cannot_be_deleted_without_transactions`, dan test lama `InventoryBackendTest` memastikan penghapusan barang kosong tanpa riwayat tetap berhasil. Manual QA browser juga memverifikasi barang berstok/berriwayat ditolak dan barang kosong tanpa riwayat berhasil dihapus.

### BUG-002 — Edit Stok Langsung Tidak Tercatat di Ledger

- **Dampak:** Perubahan stok melalui form edit master tidak memiliki pelaku, waktu, dan nilai sebelum/sesudah; ledger tidak sinkron dengan stok master.
- **Perbaikan:** `StockService::adjustStock()` melakukan locking baris, update stok, dan membuat `StockTransaction` jenis `penyesuaian` dalam satu `DB::transaction`; `BarangController::update()` membungkus perubahan metadata + adjustment dalam transaksi database; jika stok tidak berubah tidak ada transaksi baru.
- **Verifikasi:** `RegressionSecurityTest::test_editing_stock_via_barang_form_creates_adjustment_transaction_and_cannot_be_rolled_back_directly`. Manual QA browser memverifikasi edit stok membuat transaksi `penyesuaian` dan stok berubah.

### BUG-003 — Rollback Transaksi Tidak Aman

- **Dampak:** Transaksi lama dapat di-rollback setelah transaksi lebih baru, menghasilkan stok tidak sesuai urutan ledger; transaksi penyesuaian dapat dihapus langsung dan merusak audit.
- **Perbaikan:** `StockService::rollbackTransaction()` menolak jenis `penyesuaian`, menolak jika ada transaksi dengan `id` lebih besar untuk barang yang sama, memeriksa `stok_barang === stok_sesudah`, lalu mengembalikan `stok_sebelum` dan menghapus transaksi dalam satu transaksi atomik.
- **Verifikasi:** `InventoryBackendTest::test_admin_can_update_and_rollback_transaction_with_negative_stock_protection`, `RegressionSecurityTest::test_rollback_of_non_latest_transaction_is_rejected_to_preserve_ledger_consistency`. Manual QA browser memverifikasi rollback transaksi terbaru berhasil (stok kembali) sedangkan transaksi lebih lama dan transaksi penyesuaian ditolak.

### BUG-004 & BUG-005 — QR Pseudo dan Cetak Tidak Layak

- **Dampak:** Label QR tidak dapat dipindai; fitur inovasi utama tidak berfungsi; mencetak label mencetak seluruh halaman admin.
- **Perbaikan:** `QrCodeService` menghasilkan SVG QR asli dari `bacon/bacon-qr-code`; payload URL detail `route('barang.show', $barang->id)`; endpoint SVG Admin + halaman label mandiri; modal memakai `<img>` endpoint asli; scanner mem-parse URL; pseudo-QR dihapus.
- **Verifikasi:** seluruh 4 test `QrCodeTest` PASS; kompilasi Blade; Manual QA browser memverifikasi modal memuat SVG QR 200 (300×300), unduh SVG dan halaman label 200, parser payload URL `/barang/{id}` di halaman catat stok, dan halaman detail `/barang/{id}`. Verifikasi kamera ponsel fisik dan cetak kertas masih menunggu UAT.

### BUG-006, BUG-007, BUG-008 — Keamanan Autentikasi dan Sesi

- **Perbaikan:** rate limit login; guard `web` eksplisit + reload user dari database; `/api/user` menolak akun nonaktif; penyimpanan hash password sesi per pengguna dan invalidasi sesi saat password berubah/reset.
- **Verifikasi:** 4 test terkait pada `RegressionSecurityTest` (`rate_limit`, `inactive session`, `api token inactive`, `session password reset`).

---

## 3. Temuan yang Tidak Menjadi Bug Baru (Terverifikasi Tetap Aman)

- Validasi transaksi stok masuk/keluar yang sudah ada (`jumlah <= 0`, stok tidak cukup, stok tepat nol) tetap berfungsi dan diperkuat cakupan batasnya pada `RegressionSecurityTest::test_stock_validation_handles_exact_zero_negative_quantity_and_insufficient_stock`. Manual QA browser juga memverifikasi penolakan stok tidak cukup (HTTP 422).
- Pencegahan stok negatif saat rollback sudah diuji test lama dan tetap PASS setelah aturan baru.
- Otorisasi dasar Staf terhadap endpoint Admin tetap berfungsi dan mencakup route QR/label serta halaman detail barang.

---

## 4. Kesenjangan Fitur yang Ditambahkan (Bukan Regresi)

| ID | Fitur | Keterangan | Verifikasi |
| :--- | :--- | :--- | :--- |
| FIT-001 | QR Code asli + halaman detail + label cetak | Sebelumnya hanya pseudo-QR; sekarang QR standar dapat dipindai dan mengarah ke `/barang/{id}` terproteksi. | `QrCodeTest` (4 PASS) + Manual QA browser |

---

## 5. Catatan Terbuka

1. **UAT pengguna nyata belum dilakukan:** hasil UAT pengguna nyata belum ada; tabel pada `docs/UJI_PENGGUNA.md` masih kosong dan tidak diisi data fiktif. Manual QA pengembang di browser dicatat terpisah pada `docs/HASIL_PENGUJIAN.md`.
2. **Scan kamera ponsel fisik dan cetak kertas** perlu verifikasi manual pada perangkat nyata (kamera memerlukan konteks aman HTTPS/localhost).
3. **Advisory dependency lama:** Composer melaporkan advisory pada dependency lama; tidak dilakukan upgrade massal dalam tugas ini karena di luar lingkup dan berisiko bersinggungan dengan pekerjaan Anggota 1/2.
4. **Penyesuaian test lama:** `tests/Feature/InventoryBackendTest.php` diubah minimal pada skenario delete CRUD untuk mengikuti aturan integritas baru; seluruh assertion CRUD/duplikat tetap dipertahankan dan aturan baru diuji tersendiri.
