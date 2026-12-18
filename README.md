# StokKita UMKM — Sistem Inventaris & Peringatan Stok Minimum Berbasis QR Code

Aplikasi web berbasis **Laravel 10** (pola **MVC + Service Layer**) untuk mentransformasi pencatatan stok buku manual UMKM menjadi sistem inventaris digital yang cepat, bebas selisih stok, dilengkapi pemindaian & cetak label **QR Code**, **estimasi hari habis**, serta **rekomendasi belanja ulang (restock) otomatis**.

Dokumentasi lengkap arsitektur, perbandingan alternatif desain, matriks RBAC, dan diagram ERD dapat dibaca pada **[docs/ARSITEKTUR_DAN_ERD.md](docs/ARSITEKTUR_DAN_ERD.md)**.

---

## Fitur Utama

1. **Autentikasi & Otorisasi 2 Peran Sisi Server (`EnsureUserRole`)**:
   - Tanpa pendaftaran publik demi keamanan gudang (akun dibuat & dikelola Admin).
   - Mendukung login dengan **Email** maupun **Username**, pengecekan status akun aktif/nonaktif, serta proteksi **HTTP 403 Forbidden** pada seluruh rute `/admin/*`.
2. **Pencatatan Stok Masuk/Keluar + Scan QR Code (`/catat-stok`)**:
   - Pindai label QR barang via kamera (`html5-qrcode`) atau pencarian *autocomplete*.
   - Transaksi database atomik (`StockService::recordTransaction` dengan *row-level lock*) yang menolak jumlah `<= 0` maupun pengeluaran melebihi sisa stok, serta menyimpan jejak audit `stok_sebelum` & `stok_sesudah`.
3. **Pusat Peringatan Stok Minimum & Estimasi Hari Habis (`/admin/dashboard` & `/admin/restock`)**:
   - Menghitung prediksi kapan barang habis (`StockService::estimateDaysUntilEmpty`) dari rata-rata pemakaian keluar harian dan merekomendasikan kuantitas belanja ulang (`target_ideal - stok_saat_ini`) siap salin ke WhatsApp supplier atau cetak.
4. **CRUD Master Barang + Label QR SVG (`/admin/barang`)**:
   - Tambah, ubah, hapus barang dengan validasi kode unik, serta pratinjau, unduh `.svg`, dan cetak label QR Code tiap SKU.
5. **Audit, Ekspor CSV, & Koreksi Rollback Transaksi (`/admin/transaksi`)**:
   - Filter riwayat lintas staf, ubah keterangan catatan, ekspor laporan UTF-8 `.csv`, dan batalkan transaksi salah input dengan pengembalian stok otomatis (`StockService::rollbackTransaction`).
   - Filter tanggal dan jenis tervalidasi (termasuk jenis `penyesuaian`); rollback hanya untuk transaksi `masuk`/`keluar` terbaru yang konsisten dengan stok berjalan, bukan transaksi `penyesuaian`; ekspor CSV menetralkan formula injection.
6. **QR Code Asli, Halaman Detail, & Cetak Label**:
   - QR Code dibuat sebagai SVG standar menggunakan `bacon/bacon-qr-code:^3.1` secara lokal (tanpa layanan QR online). Payload QR adalah URL absolut halaman detail barang `/barang/{id}` sehingga unik dan stabil per barang.
   - Halaman detail barang dilindungi `auth` + `role:staf,admin`; guest diarahkan login lalu dikembalikan ke halaman detail (intended redirect). Modal Admin memuat QR asli dari `/admin/barang/{barang}/qr`; label dicetak dari halaman mandiri `/admin/barang/{barang}/label`; scanner mem-parse payload URL `/barang/{id}` atau `?kode=` (tetap mendukung input kode manual).
7. **Keamanan & Integritas Data**:
   - Barang yang masih berstok atau memiliki riwayat transaksi tidak dapat dihapus; barang kosong tanpa riwayat tetap dapat dihapus.
   - Edit stok melalui form barang tercatat sebagai transaksi `penyesuaian` (tanpa transaksi jika nilai stok tidak berubah).
   - Rate limit login 5 percobaan gagal/60 detik per identitas+IP; sesi lama dihentikan jika akun dinonaktifkan atau password direset Admin; token API akun nonaktif ditolak; email/username unik dan login tidak peka huruf besar-kecil; seeder idempoten (tidak menimpa stok/password/status yang sudah diubah).

---

## Cara Instalasi & Menjalankan Aplikasi (Laravel Fullstack)

Pastikan **PHP >= 8.1** (dengan ekstensi `pdo_sqlite` atau `pdo_mysql`) dan **Composer** telah terpasang (misalnya melalui Laragon atau XAMPP).

```bash
# 1. Masuk ke direktori proyek
cd sistem-inventaris-umkm-qrcode

# 2. Instal dependensi PHP
composer install

# 3. Salin konfigurasi environment & buat file database SQLite lokal
cp .env.example .env
# Pada Windows PowerShell:
# Copy-Item .env.example .env; New-Item -ItemType File database/database.sqlite -Force

# 4. Generate application key
php artisan key:generate

# 5. Jalankan seluruh migration skema aplikasi (7 migration) beserta seeder data sintetis UMKM
php artisan migrate --seed

# 6. Jalankan server lokal Laravel
php artisan serve
```

> **Catatan dependency QR:** `composer install` otomatis memasang `bacon/bacon-qr-code:^3.1` (beserta `dasprid/enum`) untuk membuat QR Code SVG asli secara lokal. Tidak diperlukan API/layanan QR online.

Buka **`http://127.0.0.1:8000`** di browser.

> **Catatan MySQL**: Jika ingin menggunakan MySQL pada Laragon/XAMPP, ubah `DB_CONNECTION=mysql` dan sesuaikan `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` pada file `.env` (file `.env` diabaikan oleh Git sehingga kredensial aman).

---

## Akun Demo Sintetis (Hasil Seeder)

| Peran | Email | Username | Kata Sandi | Status | Hak Akses Utama |
| :--- | :--- | :--- | :--- | :---: | :--- |
| **Admin / Pemilik** | `admin@umkm.id` | `admin` | `admin123` | Aktif | Akses penuh, Dashboard Analitik, Restock, CRUD Barang + QR asli & cetak label, Audit/Rollback Transaksi, Kelola User |
| **Staf Gudang 1** | `staf@umkm.id` | `staf` | `staf123` | Aktif | Dashboard Staf, Catat Stok Masuk/Keluar (Scan QR), Lihat Daftar Stok Read-Only |
| **Staf Gudang 2** | `dedi@umkm.id` | `dedi` | `staf123` | Aktif | Operasional Staf Gudang |
| **Staf Nonaktif** | `siti@umkm.id` | `siti` | `staf123` | Nonaktif | Ditolak saat login (skenario uji batas akun nonaktif) |

> Seeder bersifat idempoten: menjalankannya ulang tidak menimpa stok, password, status aktif, atau nama yang sudah diubah, dan tidak menduplikasi data/log sintetis.

---

## Menjalankan Pengujian Otomatis (PHPUnit)

Proyek ini dilengkapi pengujian otomatis (Unit & Feature Test) menggunakan database SQLite `:memory:` terisolasi yang mencakup skenario normal, input tidak valid, akses tanpa izin (`403 Forbidden`), dan kasus batas (*boundary cases*):

```bash
php artisan test
```

Hasil eksekusi terakhir: **30 test PASS, 295 assertions, 0 FAIL** (Unit + Feature Test pada SQLite `:memory:`), ditambah verifikasi sintaks PHP, kompilasi Blade, daftar route (27 route), `composer validate`, migration+seeder pada SQLite sementara, dan Manual QA Admin/Staf di browser pada SQLite sementara. Rincian per test dan hasil Manual QA ada di **[docs/HASIL_PENGUJIAN.md](docs/HASIL_PENGUJIAN.md)**.

## Dokumentasi QA & UAT

| Dokumen | Isi |
| :--- | :--- |
| [docs/QA_TEST_PLAN.md](docs/QA_TEST_PLAN.md) | Rencana pengujian, ruang lingkup, strategi, dan matriks traceability kebutuhan ke test. |
| [docs/HASIL_PENGUJIAN.md](docs/HASIL_PENGUJIAN.md) | Hasil aktual test otomatis, verifikasi non-PHPUnit, hasil Manual QA pengembang Admin/Staf, status QR & integritas, serta batasan pengujian. |
| [docs/BUG_REPORT.md](docs/BUG_REPORT.md) | Bug yang ditemukan dan diperbaiki beserta verifikasinya, serta kesenjangan fitur yang ditambahkan. |
| [docs/UJI_PENGGUNA.md](docs/UJI_PENGGUNA.md) | 8 skenario UAT dan tabel penguji kosong untuk minimal 2 penguji nyata. |
| [docs/KONTRIBUSI_ANGGOTA3.md](docs/KONTRIBUSI_ANGGOTA3.md) | Kontribusi Anggota 3, daftar file baru/diubah, risiko bersinggungan, dan status Git. |

> **Status UAT:** skenario UAT sudah disusun, tetapi **belum dilaksanakan** oleh pengguna nyata; tabel nama/tanggal/hasil penguji sengaja dikosongkan dan tidak diisi data fiktif. Manual QA pengembang di browser sudah dilakukan pada SQLite sementara dan dicatat terpisah di `docs/HASIL_PENGUJIAN.md`; pemindaian QR dengan kamera ponsel fisik dan hasil cetak kertas tetap menunggu pelaksanaan UAT.

## Mode Preview UI Statis (Opsional Tanpa PHP)

Jika hanya ingin meninjau antarmuka statis dengan Node.js tanpa server PHP:

```bash
npm run preview
```

> **Catatan:** mode preview statis hanya untuk meninjau tampilan dan tidak menjalankan backend Laravel. QR Code asli, halaman detail barang, autentikasi/RBAC, dan pencatatan transaksi memerlukan aplikasi Laravel yang berjalan (PHP + database).
