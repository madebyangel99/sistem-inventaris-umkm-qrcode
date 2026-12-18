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

# 5. Jalankan migrasi skema (4 tabel berelasi) beserta seeder data sintetis UMKM
php artisan migrate --seed

# 6. Jalankan server lokal Laravel
php artisan serve
```

Buka **`http://127.0.0.1:8000`** di browser.

> **Catatan MySQL**: Jika ingin menggunakan MySQL pada Laragon/XAMPP, ubah `DB_CONNECTION=mysql` dan sesuaikan `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` pada file `.env` (file `.env` diabaikan oleh Git sehingga kredensial aman).

---

## Akun Demo Sintetis (Hasil Seeder)

| Peran | Email | Username | Kata Sandi | Status | Hak Akses Utama |
| :--- | :--- | :--- | :--- | :---: | :--- |
| **Admin / Pemilik** | `admin@umkm.id` | `admin` | `admin123` | Aktif | Akses penuh, Dashboard Analitik, Restock, CRUD Barang + QR, Audit/Rollback Transaksi, Kelola User |
| **Staf Gudang 1** | `staf@umkm.id` | `staf` | `staf123` | Aktif | Dashboard Staf, Catat Stok Masuk/Keluar (Scan QR), Lihat Daftar Stok Read-Only |
| **Staf Gudang 2** | `dedi@umkm.id` | `dedi` | `staf123` | Aktif | Operasional Staf Gudang |
| **Staf Nonaktif** | `siti@umkm.id` | `siti` | `staf123` | Nonaktif | Ditolak saat login (skenario uji batas akun nonaktif) |

---

## Menjalankan Pengujian Otomatis (PHPUnit)

Proyek ini dilengkapi pengujian otomatis (Unit & Feature Test) menggunakan database SQLite `:memory:` terisolasi yang mencakup skenario normal, input tidak valid, akses tanpa izin (`403 Forbidden`), dan kasus batas (*boundary cases*):

```bash
php artisan test
```

## Mode Preview UI Statis (Opsional Tanpa PHP)

Jika hanya ingin meninjau antarmuka statis dengan Node.js tanpa server PHP:

```bash
npm run preview
```
