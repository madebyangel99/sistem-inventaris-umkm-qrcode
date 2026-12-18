-- ============================================================================
-- StokKita UMKM — Skema PostgreSQL & Data Demo Sintetis untuk Supabase
-- Jalankan skrip ini pada Supabase Dashboard -> SQL Editor -> New Query -> Run
-- ============================================================================

BEGIN;

-- 1. Tabel Metadata Migrasi Laravel
CREATE TABLE IF NOT EXISTS migrations (
    id SERIAL PRIMARY KEY,
    migration VARCHAR(255) NOT NULL,
    batch INTEGER NOT NULL
);

INSERT INTO migrations (migration, batch)
SELECT v.migration, 1
FROM (VALUES
    ('2014_10_12_000000_create_users_table'),
    ('2014_10_12_100000_create_password_reset_tokens_table'),
    ('2019_08_19_000000_create_failed_jobs_table'),
    ('2019_12_14_000001_create_personal_access_tokens_table'),
    ('2026_12_17_000001_create_categories_table'),
    ('2026_12_17_000002_create_barangs_table'),
    ('2026_12_17_000003_create_stock_transactions_table')
) AS v(migration)
WHERE NOT EXISTS (
    SELECT 1 FROM migrations m WHERE m.migration = v.migration
);

-- 2. Tabel Standar Auth Laravel & Users (2 Peran: admin / staf)
CREATE TABLE IF NOT EXISTS users (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    username VARCHAR(255) NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    role VARCHAR(20) NOT NULL DEFAULT 'staf',
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    email_verified_at TIMESTAMP(0) WITHOUT TIME ZONE NULL,
    password VARCHAR(255) NOT NULL,
    remember_token VARCHAR(100) NULL,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE NULL DEFAULT NOW(),
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS users_role_index ON users (role);
CREATE INDEX IF NOT EXISTS users_is_active_index ON users (is_active);

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    email VARCHAR(255) PRIMARY KEY,
    token VARCHAR(255) NOT NULL,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE NULL
);

CREATE TABLE IF NOT EXISTS failed_jobs (
    id BIGSERIAL PRIMARY KEY,
    uuid VARCHAR(255) NOT NULL UNIQUE,
    connection TEXT NOT NULL,
    queue TEXT NOT NULL,
    payload TEXT NOT NULL,
    exception TEXT NOT NULL,
    failed_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS personal_access_tokens (
    id BIGSERIAL PRIMARY KEY,
    tokenable_type VARCHAR(255) NOT NULL,
    tokenable_id BIGINT NOT NULL,
    name VARCHAR(255) NOT NULL,
    token VARCHAR(64) NOT NULL UNIQUE,
    abilities TEXT NULL,
    last_used_at TIMESTAMP(0) WITHOUT TIME ZONE NULL,
    expires_at TIMESTAMP(0) WITHOUT TIME ZONE NULL,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE NULL,
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE NULL
);

CREATE INDEX IF NOT EXISTS personal_access_tokens_tokenable_index
    ON personal_access_tokens (tokenable_type, tokenable_id);

-- 3. Tabel Master Kategori
CREATE TABLE IF NOT EXISTS categories (
    id BIGSERIAL PRIMARY KEY,
    nama VARCHAR(255) NOT NULL UNIQUE,
    deskripsi VARCHAR(255) NULL,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE NULL DEFAULT NOW(),
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE NULL DEFAULT NOW()
);

-- 4. Tabel Master Barang
CREATE TABLE IF NOT EXISTS barangs (
    id BIGSERIAL PRIMARY KEY,
    category_id BIGINT NOT NULL REFERENCES categories(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    kode VARCHAR(40) NOT NULL UNIQUE,
    nama VARCHAR(255) NOT NULL,
    satuan VARCHAR(30) NOT NULL DEFAULT 'pcs',
    stok INTEGER NOT NULL DEFAULT 0,
    stok_minimum INTEGER NOT NULL DEFAULT 5,
    stok_ideal INTEGER NOT NULL DEFAULT 15,
    harga_beli BIGINT NULL,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE NULL DEFAULT NOW(),
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS barangs_category_id_index ON barangs (category_id);
CREATE INDEX IF NOT EXISTS barangs_stok_stok_minimum_index ON barangs (stok, stok_minimum);

-- 5. Tabel Riwayat Transaksi Stok
CREATE TABLE IF NOT EXISTS stock_transactions (
    id BIGSERIAL PRIMARY KEY,
    barang_id BIGINT NOT NULL REFERENCES barangs(id) ON UPDATE CASCADE ON DELETE CASCADE,
    user_id BIGINT NOT NULL REFERENCES users(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    jenis VARCHAR(20) NOT NULL,
    jumlah INTEGER NOT NULL,
    stok_sebelum INTEGER NOT NULL DEFAULT 0,
    stok_sesudah INTEGER NOT NULL DEFAULT 0,
    catatan VARCHAR(255) NULL,
    created_at TIMESTAMP(0) WITHOUT TIME ZONE NULL DEFAULT NOW(),
    updated_at TIMESTAMP(0) WITHOUT TIME ZONE NULL DEFAULT NOW()
);

CREATE INDEX IF NOT EXISTS stock_transactions_barang_id_index ON stock_transactions (barang_id);
CREATE INDEX IF NOT EXISTS stock_transactions_user_id_index ON stock_transactions (user_id);
CREATE INDEX IF NOT EXISTS stock_transactions_jenis_index ON stock_transactions (jenis);
CREATE INDEX IF NOT EXISTS stock_transactions_jenis_created_at_index ON stock_transactions (jenis, created_at);

-- 6. Keamanan Supabase: Aktifkan Row Level Security (RLS) pada seluruh tabel public
--    agar Data API publik (anon) tertutup, sementara backend Laravel (role postgres) tetap berjalan penuh.
ALTER TABLE migrations ENABLE ROW LEVEL SECURITY;
ALTER TABLE users ENABLE ROW LEVEL SECURITY;
ALTER TABLE password_reset_tokens ENABLE ROW LEVEL SECURITY;
ALTER TABLE failed_jobs ENABLE ROW LEVEL SECURITY;
ALTER TABLE personal_access_tokens ENABLE ROW LEVEL SECURITY;
ALTER TABLE categories ENABLE ROW LEVEL SECURITY;
ALTER TABLE barangs ENABLE ROW LEVEL SECURITY;
ALTER TABLE stock_transactions ENABLE ROW LEVEL SECURITY;

-- ============================================================================
-- DATA SEEDER SINTETIS UMKM (Idempotent)
-- Password Admin: admin123 | Password Staf: staf123
-- ============================================================================

INSERT INTO users (name, username, email, role, is_active, password, created_at, updated_at)
VALUES
    ('Budi Santoso', 'admin', 'admin@umkm.id', 'admin', TRUE, '$2y$10$4CkVH8RlCeWfG5o8yBqPh.7l9uILJ0tiOc8cZOIPTiHp6L75/QSme', NOW(), NOW()),
    ('Rina Sari', 'staf', 'staf@umkm.id', 'staf', TRUE, '$2y$10$aj8yP.6US5.4I2Gf4zk8neLm6OqfXiGyE3WTvL.gfOmNQcnyIl61W', NOW(), NOW()),
    ('Dedi Pratama', 'dedi', 'dedi@umkm.id', 'staf', TRUE, '$2y$10$aj8yP.6US5.4I2Gf4zk8neLm6OqfXiGyE3WTvL.gfOmNQcnyIl61W', NOW(), NOW()),
    ('Siti Aminah', 'siti', 'siti@umkm.id', 'staf', FALSE, '$2y$10$aj8yP.6US5.4I2Gf4zk8neLm6OqfXiGyE3WTvL.gfOmNQcnyIl61W', NOW(), NOW())
ON CONFLICT (email) DO NOTHING;

INSERT INTO categories (nama, deskripsi, created_at, updated_at)
VALUES
    ('Bahan Minuman', 'Bahan baku utama minuman kopi, teh, dan bubuk rasa', NOW(), NOW()),
    ('Susu & Dairy', 'Produk susu UHT, krimer, dan olahan susu', NOW(), NOW()),
    ('Pemanis', 'Gula aren, sirup perisa, dan pemanis cair', NOW(), NOW()),
    ('Kemasan', 'Gelas cup, tutup, sedotan, dan kantong takeaway', NOW(), NOW())
ON CONFLICT (nama) DO NOTHING;

INSERT INTO barangs (category_id, kode, nama, satuan, stok, stok_minimum, stok_ideal, harga_beli, created_at, updated_at)
VALUES
    ((SELECT id FROM categories WHERE nama = 'Bahan Minuman'), 'BRG-001', 'Kopi Arabika 250g', 'pcs', 18, 10, 30, 65000, NOW(), NOW()),
    ((SELECT id FROM categories WHERE nama = 'Susu & Dairy'), 'BRG-002', 'Susu UHT Full Cream 1L', 'dus', 6, 8, 24, 195000, NOW(), NOW()),
    ((SELECT id FROM categories WHERE nama = 'Bahan Minuman'), 'BRG-003', 'Teh Matcha Bubuk 500g', 'pcs', 14, 5, 18, 110000, NOW(), NOW()),
    ((SELECT id FROM categories WHERE nama = 'Pemanis'), 'BRG-004', 'Gula Aren Cair 1L', 'botol', 3, 6, 15, 38000, NOW(), NOW()),
    ((SELECT id FROM categories WHERE nama = 'Pemanis'), 'BRG-005', 'Sirup Vanilla 750ml', 'botol', 0, 4, 12, 85000, NOW(), NOW()),
    ((SELECT id FROM categories WHERE nama = 'Kemasan'), 'BRG-006', 'Cup Plastik 16oz (50pcs)', 'pack', 25, 10, 40, 22000, NOW(), NOW()),
    ((SELECT id FROM categories WHERE nama = 'Kemasan'), 'BRG-007', 'Sedotan Kertas Steril', 'pack', 5, 5, 20, 15000, NOW(), NOW()),
    ((SELECT id FROM categories WHERE nama = 'Bahan Minuman'), 'BRG-008', 'Bubuk Cokelat Premium 1kg', 'pcs', 12, 5, 16, 92000, NOW(), NOW())
ON CONFLICT (kode) DO NOTHING;

INSERT INTO stock_transactions (barang_id, user_id, jenis, jumlah, stok_sebelum, stok_sesudah, catatan, created_at, updated_at)
SELECT
    (SELECT id FROM barangs WHERE kode = v.kode),
    (SELECT id FROM users WHERE email = v.user_email),
    v.jenis,
    v.jumlah,
    v.awal,
    v.akhir,
    v.catatan,
    v.ts,
    v.ts
FROM (VALUES
    ('BRG-001', 'staf@umkm.id',  'keluar', 12, 34, 22, 'Pemakaian bar kopi mingguan',       NOW() - INTERVAL '6 days'),
    ('BRG-002', 'dedi@umkm.id',  'keluar',  6, 18, 12, 'Produksi minuman susu',             NOW() - INTERVAL '5 days'),
    ('BRG-004', 'staf@umkm.id',  'keluar',  8, 13,  5, 'Pemakaian es kopi susu',            NOW() - INTERVAL '4 days'),
    ('BRG-007', 'dedi@umkm.id',  'keluar', 11, 16,  5, 'Stok counter depan',                NOW() - INTERVAL '3 days'),
    ('BRG-006', 'dedi@umkm.id',  'keluar',  9, 37, 28, 'Penjualan pesanan komunitas',       NOW() - INTERVAL '2 days'),
    ('BRG-005', 'staf@umkm.id',  'keluar',  4,  4,  0, 'Pesanan katering kantor',           NOW() - INTERVAL '1 day'),
    ('BRG-002', 'dedi@umkm.id',  'keluar',  5, 12,  7, 'Pemakaian shift sore',              NOW() - INTERVAL '1 day'),
    ('BRG-003', 'admin@umkm.id', 'masuk',  10,  5, 15, 'Restock supplier Kyoto Matcha',     NOW() - INTERVAL '1 day'),
    ('BRG-003', 'staf@umkm.id',  'keluar',  1, 15, 14, 'Kemasan penyok/rusak',              NOW() - INTERVAL '5 hours'),
    ('BRG-006', 'staf@umkm.id',  'keluar',  3, 28, 25, 'Penjualan takeaway pagi',           NOW() - INTERVAL '4 hours'),
    ('BRG-002', 'staf@umkm.id',  'masuk',   3,  3,  6, 'Kulakan darurat Supplier Jaya',     NOW() - INTERVAL '3 hours'),
    ('BRG-004', 'staf@umkm.id',  'keluar',  2,  5,  3, 'Pemakaian bar minuman',             NOW() - INTERVAL '2 hours'),
    ('BRG-001', 'staf@umkm.id',  'keluar',  4, 22, 18, 'Penjualan tunai',                   NOW() - INTERVAL '1 hour')
) AS v(kode, user_email, jenis, jumlah, awal, akhir, catatan, ts)
WHERE NOT EXISTS (SELECT 1 FROM stock_transactions LIMIT 1);

COMMIT;

