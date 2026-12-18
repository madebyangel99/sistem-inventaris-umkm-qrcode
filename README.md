# StokKita UMKM — Sistem Inventaris dan QR Code

Aplikasi web berbasis **Laravel 10** untuk membantu usaha mikro, kecil, dan menengah (UMKM) mengelola stok barang secara digital, memantau batas stok minimum, serta mempercepat pencatatan barang masuk dan keluar menggunakan **QR Code**.

---

## Tentang Aplikasi

**StokKita UMKM** dirancang untuk menggantikan pencatatan stok manual yang rawan selisih dan keterlambatan pengadaan ulang. Aplikasi ini memisahkan hak akses antara **Admin (Pemilik)** dan **Staf (Gudang/Kasir)** sehingga operasional harian di gudang tetap cepat, sementara kontrol master data, audit transaksi, dan pengelolaan akun tetap terpusat.

Dokumentasi arsitektur, perbandingan desain, matriks hak akses, dan diagram ERD tersedia pada [docs/ARSITEKTUR_DAN_ERD.md](docs/ARSITEKTUR_DAN_ERD.md).

---

## Fitur Utama

- **Autentikasi & Hak Akses (Admin dan Staf)**: Login menggunakan email atau username tanpa pendaftaran publik. Akun dibuat oleh Admin, mendukung status aktif/nonaktif, serta pembatasan rute `/admin/*` dengan respons `403` bagi Staf.
- **Dashboard & Ringkasan Inventaris**: Dashboard Admin menampilkan ringkasan jumlah jenis barang, status stok, peringatan stok minimum, dan barang yang paling sering keluar; Dashboard Staf menampilkan ringkasan transaksi harian dan akses cepat pencatatan stok.
- **Pengelolaan Data Barang (CRUD)**: Tambah, ubah, dan hapus data barang dengan validasi kode unik, batas minimum, target stok ideal, dan harga beli. Barang yang masih memiliki stok atau riwayat transaksi dilindungi agar tidak terhapus.
- **Pencatatan Barang Masuk & Keluar**: Pencatatan transaksi melalui pemindaian kamera QR atau pencarian manual, dilengkapi validasi jumlah agar tidak bernilai nol/negatif dan tidak melebihi stok tersedia saat barang keluar.
- **Riwayat Transaksi & Koreksi Stok**: Filter transaksi berdasarkan tanggal, jenis transaksi (`Masuk`, `Keluar`, `Penyesuaian`), dan pencarian nama/kode/staf; edit catatan; pembatalan transaksi terbaru dengan penyesuaian stok otomatis; serta ekspor ke file `.csv`.
- **Pencarian & Filter Daftar Stok**: Halaman daftar stok untuk melihat ketersediaan barang berdasarkan pencarian kode/nama, kategori, dan status (`Aman`, `Menipis`, `Habis`).
- **QR Code, Detail Barang, & Cetak Label**: Setiap barang memiliki QR Code SVG unik yang mengarah ke halaman detail `/barang/{id}` (terlindungi autentikasi), dapat diunduh sebagai `.svg`, atau dicetak melalui halaman label khusus.
- **Rekomendasi Restock**: Daftar barang berstatus `Menipis` atau `Habis` lengkap dengan perhitungan jumlah pembelian yang disarankan dan estimasi hari habis berdasarkan rata-rata pemakaian harian, siap disalin atau dicetak.
- **Pengelolaan Akun Pengguna**: Admin dapat membuat akun Admin/Staf baru, mengatur ulang kata sandi, serta mengaktifkan atau menonaktifkan akun pengguna.

---

## Teknologi yang Digunakan

- **Backend**: PHP (`^8.1`), Laravel Framework (`^10.10`), Laravel Sanctum (`^3.3`)
- **Frontend**: Blade Template, HTML, CSS, JavaScript
- **QR Code**:
  - `bacon/bacon-qr-code` (`^3.1`) untuk menghasilkan QR Code SVG di sisi server
  - `html5-qrcode` (`2.3.8`) untuk pemindaian QR Code melalui kamera browser
- **Database**: SQLite (default lokal), MySQL, atau PostgreSQL melalui PDO Laravel

---

## Persyaratan Sistem

- **PHP >= 8.1** dengan ekstensi `pdo_sqlite` (atau `pdo_mysql` jika menggunakan MySQL)
- **Composer**
- **Browser modern** (disarankan mendukung akses kamera jika menggunakan fitur scan QR langsung)
- **Node.js** *(opsional, hanya jika ingin menjalankan mode preview UI statis)*

---

## Cara Instalasi dan Menjalankan Aplikasi

```bash
# 1. Clone repository
git clone https://github.com/madebyangel99/sistem-inventaris-umkm-qrcode.git

# 2. Masuk ke direktori proyek
cd sistem-inventaris-umkm-qrcode

# 3. Instal dependensi Composer
composer install

# 4. Salin file konfigurasi environment
cp .env.example .env

# Untuk Windows PowerShell (sekaligus membuat file SQLite lokal):
# Copy-Item .env.example .env; New-Item -ItemType File database/database.sqlite -Force

# 5. Pastikan file database/database.sqlite tersedia (jika memakai SQLite)
touch database/database.sqlite

# 6. Generate application key
php artisan key:generate

# 7. Jalankan migration dan seeder data awal
php artisan migrate --seed

# 8. Jalankan server lokal Laravel
php artisan serve
```

9. Buka **`http://127.0.0.1:8000`** di browser.

> **Catatan Database MySQL**: Jika menggunakan MySQL (Laragon/XAMPP), ubah `DB_CONNECTION=mysql` serta sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` pada file `.env`. File `.env` diabaikan oleh Git (`.gitignore`) sehingga konfigurasi lokal tetap aman.

---

## Akun Demo

Seeder menyediakan akun demo berikut untuk pengujian lokal (tidak ditujukan untuk lingkungan produksi):

| Peran | Email | Username | Kata Sandi | Status | Hak Akses Utama |
| :--- | :--- | :--- | :--- | :---: | :--- |
| **Admin / Pemilik** | `admin@umkm.id` | `admin` | `admin123` | Aktif | Akses penuh, Dashboard Admin, Restock, CRUD Barang + QR & cetak label, Riwayat Transaksi, Kelola Akun |
| **Staf Gudang 1** | `staf@umkm.id` | `staf` | `staf123` | Aktif | Dashboard Staf, Catat Stok Masuk/Keluar (Scan QR), Daftar Stok |
| **Staf Gudang 2** | `dedi@umkm.id` | `dedi` | `staf123` | Aktif | Operasional Staf Gudang |
| **Staf Nonaktif** | `siti@umkm.id` | `siti` | `staf123` | Nonaktif | Ditolak saat login (skenario uji akun nonaktif) |

> Seeder bersifat idempoten: menjalankan ulang seeder tidak menimpa stok, kata sandi, status aktif, atau nama akun yang sudah diubah.

---

## Struktur Folder

```text
sistem-inventaris-umkm-qrcode/
├── api/            # Entry point serverless (Vercel)
├── app/            # Controller, Middleware, Model, dan Service (StockService, QrCodeService)
├── bootstrap/      # Bootstrap aplikasi Laravel
├── config/         # Konfigurasi aplikasi, auth, database, session, dll.
├── database/       # Migration, factory, dan seeder
├── docs/           # Dokumentasi arsitektur, QA, bug report, UAT, dan kontribusi
├── public/         # Aset publik (CSS, JS, entry point index.php)
├── resources/      # Template Blade (layouts, components, halaman admin/staf/stok/auth)
├── routes/         # Definisi rute web dan API
├── scripts/        # Skrip bantu proyek (mode preview UI statis)
└── tests/          # Unit test dan Feature test PHPUnit
```

---

## Dokumentasi dan Pengujian

Jalankan seluruh pengujian otomatis menggunakan PHPUnit:

```bash
php artisan test
```

Hasil verifikasi terakhir pada repositori ini: **30 passed (295 assertions)** mencakup Unit Test dan Feature Test pada database SQLite `:memory:`.

Daftar dokumentasi yang tersedia pada folder `docs/`:

| Dokumen | Keterangan |
| :--- | :--- |
| [docs/ARSITEKTUR_DAN_ERD.md](docs/ARSITEKTUR_DAN_ERD.md) | Arsitektur sistem, matriks RBAC, dan diagram ERD. |
| [docs/QA_TEST_PLAN.md](docs/QA_TEST_PLAN.md) | Rencana pengujian, ruang lingkup, dan traceability kebutuhan ke test. |
| [docs/HASIL_PENGUJIAN.md](docs/HASIL_PENGUJIAN.md) | Rincian hasil pengujian otomatis dan catatan verifikasi. |
| [docs/BUG_REPORT.md](docs/BUG_REPORT.md) | Catatan bug yang ditemukan, perbaikan, dan verifikasinya. |
| [docs/UJI_PENGGUNA.md](docs/UJI_PENGGUNA.md) | Skenario UAT dan formulir penguji untuk pengujian pengguna nyata. |
| [docs/KONTRIBUSI_ANGGOTA3.md](docs/KONTRIBUSI_ANGGOTA3.md) | Ringkasan kontribusi Anggota 3 dan daftar file terkait. |

> **Status UAT:** Skenario UAT telah disiapkan pada `docs/UJI_PENGGUNA.md` dan menunggu pelaksanaan oleh pengguna nyata (tabel penguji sengaja dikosongkan).

---

## Mode Preview UI Statis (Opsional)

Untuk meninjau tampilan statis tanpa menjalankan server PHP/Laravel:

```bash
npm run preview
```

> Mode preview hanya menampilkan antarmuka statis tanpa autentikasi, QR Code SVG dari server, maupun penyimpanan ke database.
