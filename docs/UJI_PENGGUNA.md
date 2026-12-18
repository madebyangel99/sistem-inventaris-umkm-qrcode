# Rencana dan Lembar Uji Pengguna (User Acceptance Testing / UAT) — StokKita UMKM

| Atribut | Keterangan |
| :--- | :--- |
| Versi | 1.1 (8 skenario siap; hasil UAT belum diisi) |
| Tanggal disusun | 18 Desember 2026 |
| Penyusun | Anggota 3 — QA & Pengembangan |
| Status pelaksanaan | **Belum dilaksanakan — menunggu penguji pengguna nyata** |

> **Penting:** Dokumen ini tidak memuat data penguji atau hasil fiktif. Tabel hasil pengujian di bagian akhir sengaja dikosongkan untuk minimal 2 penguji nyata. Pengujian otomatis (`php artisan test`, **30 test PASS, 295 assertions**) dan Manual QA pengembang di browser **tidak menggantikan UAT**. Hasil Manual QA pengembang dicatat terpisah pada `docs/HASIL_PENGUJIAN.md`.

---

## 1. Tujuan UAT

Memastikan pengguna nyata (**Admin/Pemilik UMKM** dan **Staf Gudang/Kasir**) dapat menyelesaikan tugas utama inventaris menggunakan aplikasi, serta memverifikasi secara manual hal yang tidak dapat dibuktikan sepenuhnya oleh test otomatis—terutama pemindaian QR dengan kamera ponsel dan hasil cetak label pada kertas.

---

## 2. Lingkungan dan Persiapan

- Aplikasi dijalankan dari branch `anggota-3-qa` di lingkungan lokal/staging **bukan produksi**.
- Database terisi hasil migration skema (7 migration asli) + seeder sintetis: `php artisan migrate --seed` pada database UAT terpisah (SQLite/MySQL staging), **bukan** database proyek/produksi bersama.
- Pastikan `composer install` sudah dijalankan sehingga dependensi QR (`bacon/bacon-qr-code`) tersedia.
- Untuk uji kamera ponsel: akses aplikasi melalui `http://localhost`/HTTPS atau tunnel aman yang diizinkan browser; siapkan ponsel dengan kamera dan koneksi ke server UAT.
- Siapkan printer (atau cetak ke PDF lalu cetak fisik) untuk menguji label QR.
- Jangan menjalankan rollback/drop tabel atau perintah destruktif pada database produksi.

### Akun Demo

| Peran | Email | Username | Kata Sandi | Status |
| :--- | :--- | :--- | :--- | :---: |
| Admin / Pemilik | `admin@umkm.id` | `admin` | `admin123` | Aktif |
| Staf Gudang 1 | `staf@umkm.id` | `staf` | `staf123` | Aktif |
| Staf Gudang 2 | `dedi@umkm.id` | `dedi` | `staf123` | Aktif |
| Staf Nonaktif | `siti@umkm.id` | `siti` | `staf123` | Nonaktif |

---

## 3. Peran Penguji

| Peran | Fokus Skenario |
| :--- | :--- |
| Admin / Pemilik UMKM (penguji nyata) | Dashboard/restock, CRUD barang, QR/label, riwayat/rollback/CSV, manajemen pengguna |
| Staf Gudang / Kasir (penguji nyata) | Login/RBAC, daftar stok, catat stok scan QR/manual, detail barang |

Minimal **2 penguji nyata** disarankan (1 Admin/Pemilik dan 1 Staf), dengan nama dan tanggal diisi sesuai pelaksanaan sebenarnya.

---

## 4. Skenario UAT (8 Skenario)

### UAT-01 — Login, Logout, Peran, dan Menu

- **Peran:** Staf dan Admin
- **Langkah:**
  1. Login sebagai Staf (`staf@umkm.id`); periksa menu dan halaman dashboard.
  2. Coba akses URL halaman Admin secara langsung.
  3. Logout, lalu login sebagai Admin (`admin@umkm.id`); periksa menu dan dashboard.
  4. Login dengan password salah.
- **Hasil yang diharapkan:** Staf hanya melihat menu operasional (Dashboard Staf, Catat Stok, Daftar Stok) dan mendapat 403 di halaman Admin; Admin melihat menu lengkap; password salah ditolak dengan pesan jelas; logout mengakhiri sesi.

### UAT-02 — Penolakan Akun Nonaktif & Manajemen Akun Staf

- **Peran:** Admin dan Staf
- **Langkah:**
  1. Login sebagai Admin, buka menu kelola akun staf.
  2. Tambah akun Staf baru, lalu coba login dengan akun tersebut.
  3. Reset password akun tersebut, lalu nonaktifkan.
  4. Coba login kembali dengan password baru saat akun nonaktif.
  5. Aktifkan kembali akun, lalu login dengan password baru.
  6. Periksa bahwa Admin tidak dapat menonaktifkan akunnya sendiri.
- **Hasil yang diharapkan:** Akun baru dapat dibuat; akun nonaktif ditolak dengan pesan `Akun Anda sedang dinonaktifkan...`; setelah diaktifkan, login dengan password hasil reset berhasil; tombol nonaktifkan untuk akun sendiri tidak tersedia dan permintaan langsung ditolak.

### UAT-03 — CRUD Barang & Integritas Penghapusan

- **Peran:** Admin
- **Langkah:**
  1. Buka menu kelola data barang; tambah barang baru dengan kode unik.
  2. Coba tambah barang dengan kode yang sama.
  3. Edit nama/stok barang baru tersebut dan amati riwayat transaksi.
  4. Coba hapus barang yang masih berstok/berriwayat.
  5. Buat barang baru dengan stok 0 tanpa riwayat lalu hapus.
- **Hasil yang diharapkan:** Barang baru tersimpan; kode duplikat ditolak; perubahan stok melalui edit tercatat sebagai transaksi `penyesuaian`; penghapusan barang berstok/berriwayat ditolak dengan pesan; barang kosong tanpa riwayat berhasil dihapus.

### UAT-04 — QR Code Asli, Unduh SVG, dan Cetak Label

- **Peran:** Admin
- **Langkah:**
  1. Pada daftar barang, buka modal QR salah satu barang.
  2. Pastikan pratinjau QR tampil dan coba unduh SVG.
  3. Buka halaman label cetak barang, lalu cetak label (kertas atau PDF lalu kertas).
  4. Pindai QR pada label yang tercetak menggunakan kamera ponsel.
- **Hasil yang diharapkan:** QR tampil sebagai gambar asli (bukan pola pseudo), unduhan SVG berhasil, halaman label hanya memuat label barang, QR pada kertas dapat dipindai dan mengarah ke URL detail barang `/barang/{id}`.
- **Catatan:** Jika kamera/printer fisik tidak tersedia saat UAT, catat sebagai **BLOCKED/tidak terverifikasi** dan jangan ditandai Lulus.

### UAT-05 — Catat Stok Masuk/Keluar via Scan QR & Validasi

- **Peran:** Staf
- **Langkah:**
  1. Buka menu Catat Stok, pilih mode Barang Masuk.
  2. Pindai label QR barang dengan kamera (atau gunakan input manual bila kamera tidak memungkinkan); periksa barang terpilih dan stok saat ini.
  3. Masukkan jumlah masuk dan simpan.
  4. Pilih mode Barang Keluar, catat pengeluaran yang melebihi stok; amati validasi UI.
  5. Catat pengeluaran dengan jumlah valid lalu simpan.
  6. Buka halaman detail barang dari QR.
- **Hasil yang diharapkan:** Hasil pindai mengisi barang yang benar; jumlah tidak valid/melebihi stok ditolak dengan pesan yang jelas; transaksi masuk/keluar berhasil dan stok berkurang/bertambah sesuai; halaman detail barang tampil dan terproteksi.

### UAT-06 — Daftar Stok, Riwayat Transaksi, Filter, Edit Catatan, Rollback, dan CSV

- **Peran:** Staf dan Admin
- **Langkah:**
  1. Sebagai Staf, buka Daftar Stok; gunakan pencarian dan filter kategori/status.
  2. Sebagai Admin, buka Riwayat Transaksi; coba filter jenis, tanggal, dan pencarian.
  3. Ubah catatan salah satu transaksi.
  4. Coba batalkan (rollback) transaksi `penyesuaian` dan transaksi lama; lalu buat transaksi `masuk`/`keluar` baru dan batalkan transaksi terbaru tersebut.
  5. Ekspor CSV dan buka file hasilnya.
- **Hasil yang diharapkan:** Pencarian/filter daftar stok bekerja; riwayat menampilkan data yang akurat dan menolak tanggal tidak valid; edit catatan tersimpan; rollback transaksi `penyesuaian`/lama ditolak, rollback transaksi terbaru mengembalikan stok dan menghapus transaksi; CSV terunduh UTF-8 dan isinya sesuai filter.

### UAT-07 — Penghentian Sesi Saat Password Direset / Akun Dinonaktifkan

- **Peran:** Admin dan Staf
- **Langkah:**
  1. Login sebagai Staf di satu browser/perangkat dan biarkan sesi terbuka.
  2. Sebagai Admin di browser lain, reset password Staf tersebut (atau nonaktifkan akunnya).
  3. Kembali ke sesi Staf yang masih terbuka, lalu coba buka menu catat stok/daftar stok.
- **Hasil yang diharapkan:** Sesi lama Staf dihentikan dan diarahkan ke halaman login; tidak dapat melanjutkan akses dengan sesi lama setelah password berubah/akun dinonaktifkan.

### UAT-08 — Penolakan Percobaan Login Berulang (Rate Limit)

- **Peran:** Staf/Admin
- **Langkah:**
  1. Di halaman login, masukkan kredensial dengan password salah berulang kali (minimal 5–6 percobaan) untuk akun yang sama.
  2. Amati pesan yang muncul.
  3. Tunggu sesuai jendela pembatasan (60 detik), lalu coba login kembali dengan kredensial benar.
- **Hasil yang diharapkan:** Setelah batas percobaan gagal, permintaan berikutnya dibatasi dengan pesan jumlah detik tunggu; setelah periode berakhir, login dengan kredensial benar dapat dilakukan kembali.

---

## 5. Lembar Hasil UAT (Diisi Penguji Nyata — Sengaja Kosong)

> Isi hanya berdasarkan pengujian nyata. Jangan mengisi nama, tanggal, atau hasil fiktif. Hasil per skenario: **LULUS / TIDAK LULUS / BLOCKED** beserta catatan dan bukti.

| No | Skenario | Nama Penguji & Jabatan | Tanggal | Hasil (Lulus/Tidak Lulus/Catatan) | Bukti (Screenshot/File) |
| :--- | :--- | :--- | :--- | :--- | :--- |
| UAT-01 | Login, Logout, Peran, dan Menu | | | | |
| UAT-02 | Akun Nonaktif & Manajemen Akun Staf | | | | |
| UAT-03 | CRUD Barang & Integritas Penghapusan | | | | |
| UAT-04 | QR Code Asli, Unduh SVG, Cetak Label & Pindai Kertas | | | | |
| UAT-05 | Catat Stok Masuk/Keluar via Scan QR & Validasi | | | | |
| UAT-06 | Daftar Stok, Riwayat, Filter, Edit Catatan, Rollback, CSV | | | | |
| UAT-07 | Penghentian Sesi Saat Password Direset/Akun Dinonaktifkan | | | | |
| UAT-08 | Penolakan Percobaan Login Berulang (Rate Limit) | | | | |

### Ringkasan Pelaksanaan UAT

| Atribut | Isi (diisi setelah UAT nyata) |
| :--- | :--- |
| Jumlah penguji nyata | |
| Tanggal pelaksanaan | |
| Jumlah skenario LULUS | |
| Jumlah skenario TIDAK LULUS | |
| Jumlah skenario BLOCKED | |
| Catatan/defect terbuka | |
| Kesimpulan UAT | |

---

## 6. Kriteria Lulus UAT

1. Minimal **2 penguji nyata** (Admin/Pemilik dan Staf Gudang/Kasir) melaksanakan **UAT-01 s.d. UAT-08**.
2. Seluruh 8 skenario berstatus **LULUS** berdasarkan hasil nyata, termasuk verifikasi pemindaian QR dengan kamera ponsel dan cetak label pada kertas (atau dicatat jujur sebagai BLOCKED bila perangkat tidak tersedia).
3. Tidak ada defect kritis/tinggi yang terbuka yang menghalangi tugas utama Admin/Staf.
4. Tabel hasil UAT dan ringkasan pelaksanaan terisi lengkap dengan nama, tanggal, hasil, dan bukti nyata.
5. Sampai kriteria di atas terpenuhi, status UAT tetap **BELUM DILAKSANAKAN / BELUM LULUS** dan tidak boleh diklaim selesai berdasarkan test otomatis atau Manual QA pengembang saja.

---

## 7. Status Saat Ini

- **UAT pengguna nyata:** Belum dilaksanakan; tabel hasil di atas kosong.
- **Manual QA pengembang (terpisah):** Sudah dilakukan di browser pada SQLite sementara untuk alur Admin/Staf; rincian aktual ada di `docs/HASIL_PENGUJIAN.md`. Ini bukan pengganti UAT.
- **Test otomatis:** 30 passed, 295 assertions, 0 failed.
