# Arsitektur Sistem, Perbandingan Alternatif Desain, & ERD — StokKita UMKM

Dokumen ini merupakan artefak teknis utama **Anggota 1 (Backend & Data)** untuk Project Akhir **Pemrograman Berbasis Kerangka Kerja (PBKK)**.

---

## 1. Pemilihan Framework & Pola Arsitektur (MVC + Service Layer)

Aplikasi **StokKita UMKM** dibangun di atas **Laravel 10** dengan pola **Model–View–Controller (MVC) + Service Layer (`StockService`)**:

1. **Alasan Pemilihan Laravel 10**:
   - Menyediakan **Eloquent ORM & Schema Migration** yang menjamin konsistensi struktur tabel lintas mesin pengembangan (SQLite maupun MySQL).
   - Memiliki mekanisme keamanan bawaan: **CSRF Protection**, **Session Regeneration**, **Password Hashing (Bcrypt)**, **Server-Side Validation**, serta **Middleware Pipeline** untuk otorisasi berbasis peran.
   - Mendukung **Blade Component** sehingga antarmuka *Slate Emerald* terintegrasi langsung tanpa latensi kompilasi SPA yang rumit bagi perangkat UMKM berspesifikasi rendah.
2. **Pemisahan Tanggung Jawab (MVC + Service Layer)**:
   - **Model (`App\Models\*`)**: Merepresentasikan 4 entitas berelasi (`User`, `Category`, `Barang`, `StockTransaction`) beserta atribut terhitung (`status`, `rekomendasi_beli`).
   - **Service Layer (`App\Services\StockService`)**: Mengenkapsulasi aturan bisnis kritis dalam transaksi basis data atomik (`DB::transaction` + `lockForUpdate()`), pencegahan stok negatif, estimasi hari habis (`estimateDaysUntilEmpty`), serta pembatalan/koreksi transaksi (`rollbackTransaction`).
   - **Middleware (`App\Http\Middleware\EnsureUserRole`)**: Penjaga kontrol akses sisi server yang memverifikasi keaktifan akun (`is_active`) dan peran (`admin` vs `staf`), mengembalikan **HTTP 403 Forbidden** atas akses ilegal.
   - **Controller (`App\Http\Controllers\*`)**: Memvalidasi input HTTP, memanggil model/service, dan meneruskan data ke tampilan Blade atau mengekspor CSV (`StreamedResponse`).
   - **View (`resources/views/**/*.blade.php`)**: Antarmuka responsif dengan pemindai kamera QR (`html5-qrcode`) dan generator label QR SVG.

---

## 2. Perbandingan Dua Alternatif Desain & Kontribusi Orisinal (C6)

| Aspek Perbandingan | Alternatif A: Direct Stock Edit & Single-Role CRUD | Alternatif B (Dipilih): Event-Logged Transactional Stock + Dual-Role RBAC + QR Scan |
| :--- | :--- | :--- |
| **Mekanisme Perubahan Stok** | Staf langsung mengetik ulang angka stok akhir pada form edit barang (*overwrite*). | Perubahan stok harian wajib melalui transaksi `masuk`/`keluar` atomik (`StockService::recordTransaction`) yang mencatat `stok_sebelum`, `stok_sesudah`, pelaku, dan waktu. |
| **Keamanan & Jejak Audit** | Rawan manipulasi/salah ketik tanpa jejak siapa yang mengubah stok; staf dapat menghapus master barang. | Otorisasi dua peran (`EnsureUserRole`): Staf hanya bisa mencatat keluar/masuk & lihat stok *read-only*, sedangkan Admin memegang CRUD master, audit log, dan rollback koreksi. |
| **Kecepatan & Akurasi Input** | Pencarian manual penuh pada tabel panjang. | **Pemindaian QR Code** (`html5-qrcode`) + cetak label QR `.svg` per barang + penguncian otomatis jika jumlah keluar melebihi stok. |
| **Dukungan Keputusan Pemilik** | Sekadar menampilkan angka stok saat ini. | **Kontribusi Orisinal**: Prediksi **Estimasi Hari Habis** berbasis rata-rata laju keluar 7 hari terakhir (`estimateDaysUntilEmpty`) & **Rekomendasi Jumlah Beli Restock** siap salin ke supplier. |

**Alasan Pemilihan Alternatif B**: Mengatasi akar masalah pencatatan buku manual UMKM (stok selisih tanpa jejak, keterlambatan belanja ulang karena tidak tahu laju habis barang, dan kesalahan input kasir/staf gudang).

---

## 3. Diagram Arsitektur Aplikasi

```mermaid
flowchart LR
    subgraph Client["Browser (Staf Gudang / Admin UMKM)"]
        UI["Blade Views + Slate Emerald UI"]
        QR["QR Scanner (html5-qrcode) & SVG QR Label"]
    end

    subgraph Security["HTTP & Security Layer (Laravel 10)"]
        CSRF["VerifyCsrfToken & Session Auth"]
        RBAC["EnsureUserRole Middleware (role:admin / role:staf,admin)"]
    end

    subgraph AppLayer["Controller & Business Logic Layer"]
        CTRL["Controllers (Auth, Stok, StafDashboard, Admin/*)"]
        SVC["StockService (Atomic DB Transaction, Rollback, Forecast)"]
    end

    subgraph DataLayer["Persistence Layer (Eloquent ORM)"]
        MDL["Models: User, Category, Barang, StockTransaction"]
        DB[("Database SQLite / MySQL")]
    end

    UI --> CSRF --> RBAC --> CTRL
    QR --> UI
    CTRL --> SVC --> MDL --> DB
    CTRL --> MDL
```

---

## 4. Entity-Relationship Diagram (ERD — 4 Entitas Berelasi)

```mermaid
erDiagram
    USERS ||--o{ STOCK_TRANSACTIONS : "mencatat (user_id)"
    CATEGORIES ||--o{ BARANGS : "mengelompokkan (category_id)"
    BARANGS ||--o{ STOCK_TRANSACTIONS : "mengalami mutasi (barang_id)"

    USERS {
        bigint id PK
        string name
        string username UK
        string email UK
        string role "admin | staf"
        boolean is_active
        string password
        timestamp created_at
        timestamp updated_at
    }

    CATEGORIES {
        bigint id PK
        string nama UK
        string deskripsi
        timestamp created_at
        timestamp updated_at
    }

    BARANGS {
        bigint id PK
        bigint category_id FK
        string kode UK "Payload QR Code"
        string nama
        string satuan
        int unsigned_stok
        int unsigned_stok_minimum
        int unsigned_stok_ideal
        bigint unsigned_harga_beli
        timestamp created_at
        timestamp updated_at
    }

    STOCK_TRANSACTIONS {
        bigint id PK
        bigint barang_id FK
        bigint user_id FK
        string jenis "masuk | keluar"
        int unsigned_jumlah
        int unsigned_stok_sebelum
        int unsigned_stok_sesudah
        string catatan
        timestamp created_at
        timestamp updated_at
    }
```

---

## 5. Matriks Hak Akses Server-Side (`EnsureUserRole`)

| Endpoint / Fitur | Publik (Guest) | Staf Gudang (`role: staf`) | Admin / Pemilik (`role: admin`) |
| :--- | :---: | :---: | :---: |
| `GET/POST /login` | Izinkan | Redirect ke Dashboard | Redirect ke Dashboard |
| `POST /logout` | Redirect `/login` | Izinkan | Izinkan |
| `GET /staf/dashboard` | Redirect `/login` | Izinkan | Izinkan |
| `GET/POST /catat-stok` (Scan QR & Validasi Stok) | Redirect `/login` | Izinkan | Izinkan |
| `GET /daftar-stok` (Read-Only) | Redirect `/login` | Izinkan | Izinkan |
| `GET /admin/dashboard` (KPI & Estimasi Hari Habis) | Redirect `/login` | **403 Forbidden** | Izinkan |
| `GET /admin/restock` (Rekomendasi Belanja Ulang) | Redirect `/login` | **403 Forbidden** | Izinkan |
| `GET/POST/PUT/DELETE /admin/barang` (CRUD + QR) | Redirect `/login` | **403 Forbidden** | Izinkan |
| `GET/PATCH/DELETE /admin/transaksi` (+ Rollback & CSV) | Redirect `/login` | **403 Forbidden** | Izinkan |
| `GET/POST/PATCH /admin/users` (Kelola Akun Staf) | Redirect `/login` | **403 Forbidden** | Izinkan |

---

## 6. Pembaruan Implementasi Anggota 3 (QA & Pengembangan)

> Bagian ini merupakan **tambahan** setelah implementasi QA/pengembangan Anggota 3 pada branch `anggota-3-qa`. Isi dokumen asli di atas tidak dihapus; bila terdapat perbedaan, pembaruan berikut yang berlaku.

### 6.1 QR Code Asli & Halaman Detail Barang

- QR Code tidak lagi berupa pseudo-QR/hash JavaScript, melainkan SVG QR standar yang dibuat lokal oleh `App\Services\QrCodeService` dengan library `bacon/bacon-qr-code:^3.1` (`BaconQrCode\Writer` + `SvgImageBackEnd`), tanpa layanan QR online.
- Payload QR adalah URL absolut `route('barang.show', ['barang' => $barang->id])`, yaitu `/barang/{id}`. Karena memakai ID barang, payload unik dan stabil per barang meskipun nama/kode berubah.
- Halaman detail `/barang/{barang}` (`BarangDetailController@show`) dilindungi middleware `auth` dan `role:staf,admin`; guest diarahkan ke login lalu dikembalikan ke halaman detail melalui intended URL.
- Endpoint QR Admin: `GET /admin/barang/{barang}/qr` (`admin.barang.qr`) mengembalikan SVG dengan header attachment/inline; halaman cetak label mandiri: `GET /admin/barang/{barang}/label` (`admin.barang.label`) berisi hanya label QR dan disembunyikan tombolnya saat print.
- Scanner di `/catat-stok` mem-parse payload URL `/barang/{id}` (atau query `?kode=`) dan mencocokkannya ke data barang lokal; input kode manual tetap didukung.

### 6.2 Pembaruan Aturan Bisnis Transaksi & Integritas

- `stock_transactions.jenis` mendukung `masuk`, `keluar`, dan `penyesuaian`; transaksi `penyesuaian` dipakai untuk mencatat perubahan stok melalui edit data master barang.
- Edit stok melalui form master barang memanggil `StockService::adjustStock()` di dalam transaksi database dan menghasilkan transaksi `penyesuaian`; jika nilai stok sama tidak dibuat transaksi.
- `StockService::rollbackTransaction()` hanya mengizinkan rollback transaksi `masuk`/`keluar` yang **terbaru** untuk barang tersebut dan konsisten (`stok barang saat ini === stok_sesudah`). Transaksi `penyesuaian` tidak dapat di-rollback langsung.
- Admin tidak dapat menghapus barang yang masih berstok > 0 atau memiliki riwayat transaksi stok; barang kosong tanpa riwayat tetap dapat dihapus.
- Autentikasi: rate limit login (5 gagal/60 detik per identitas+IP), validasi email/username case-insensitive, reload user dari database pada middleware `EnsureUserRole` (guard `web`), penghentian sesi saat akun nonaktif atau password direset, penolakan token API akun nonaktif, validasi tanggal transaksi, dan sanitasi CSV formula injection.

### 6.3 Referensi Pengujian

Bukti pengujian, bug report, skenario UAT, dan daftar perubahan file tersedia pada:

- [`docs/QA_TEST_PLAN.md`](QA_TEST_PLAN.md)
- [`docs/HASIL_PENGUJIAN.md`](HASIL_PENGUJIAN.md)
- [`docs/BUG_REPORT.md`](BUG_REPORT.md)
- [`docs/UJI_PENGGUNA.md`](UJI_PENGGUNA.md) (UAT belum dilaksanakan; tabel penguji kosong)
- [`docs/KONTRIBUSI_ANGGOTA3.md`](KONTRIBUSI_ANGGOTA3.md)
