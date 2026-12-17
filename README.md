# StokKita UMKM — Kerangka UI Frontend (Laravel Blade + Tailwind / Slate Emerald)

Kerangka antarmuka lengkap untuk **Sistem Inventaris & Peringatan Stok Minimum (dengan Scan QR Code)** berbasis spesifikasi *Slate Emerald*.

## Cara Menjalankan Preview UI Lokal (Tanpa PHP/Composer)

```bash
npm run preview
```

Lalu buka di browser:
- `http://127.0.0.1:8080/login` (Gunakan tombol **Demo Staf Gudang** atau **Demo Admin / Pemilik**)
- `http://127.0.0.1:8080/staf/dashboard`
- `http://127.0.0.1:8080/catat-stok?role=staf`
- `http://127.0.0.1:8080/daftar-stok?role=staf`
- `http://127.0.0.1:8080/admin/dashboard`
- `http://127.0.0.1:8080/admin/restock`
- `http://127.0.0.1:8080/admin/barang`
- `http://127.0.0.1:8080/admin/transaksi`
- `http://127.0.0.1:8080/admin/users`
- `http://127.0.0.1:8080/403`

## Integrasi ke Proyek Laravel Backend

1. Salin folder `resources/views/`, `public/css/app.css`, `public/js/app.js`, dan definisi rute di `routes/web.php` ke proyek Laravel.
2. Terapkan middleware otorisasi (`auth`, `role:admin`, `role:staf,admin`) pada grup rute `/admin/*` dan `/staf/*`.
3. Ganti data contoh pada Blade & script preview dengan data dinamis dari Controller/Eloquent.
