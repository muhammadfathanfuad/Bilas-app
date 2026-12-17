CREATE DATABASE IF NOT EXISTS bilas_laundry
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE bilas_laundry;

-- 1. Tabel pengguna sistem (Admin, Petugas, Pelanggan)
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'petugas', 'pelanggan') NOT NULL DEFAULT 'pelanggan',
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Tabel pelanggan (bisa terhubung ke akun user atau walk-in tanpa akun)
CREATE TABLE pelanggan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    no_telepon VARCHAR(25) NOT NULL,
    alamat TEXT NULL,
    catatan VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_pelanggan_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 3. Katalog layanan (mendukung Polymorphism Kiloan vs Satuan)
CREATE TABLE layanan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    tipe ENUM('kiloan', 'satuan') NOT NULL,
    satuan_label VARCHAR(20) NOT NULL, -- 'kg' atau 'pcs'
    harga_satuan DECIMAL(12, 2) NOT NULL,
    estimasi_jam INT UNSIGNED NOT NULL DEFAULT 48,
    deskripsi VARCHAR(255) NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_layanan_harga CHECK (harga_satuan > 0),
    CONSTRAINT chk_layanan_estimasi CHECK (estimasi_jam > 0)
) ENGINE=InnoDB;

-- 4. Opsi tambahan (add-on) pada pesanan
CREATE TABLE opsi_tambahan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(80) NOT NULL,
    tipe_biaya ENUM('tetap', 'persentase') NOT NULL DEFAULT 'tetap',
    nilai DECIMAL(12, 2) NOT NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT chk_opsi_nilai CHECK (nilai >= 0)
) ENGINE=InnoDB;

-- 5. Transaksi pesanan utama
CREATE TABLE pesanan (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_nota VARCHAR(30) NOT NULL UNIQUE,
    pelanggan_id INT UNSIGNED NOT NULL,
    layanan_id INT UNSIGNED NOT NULL,
    petugas_id INT UNSIGNED NULL,
    kuantitas DECIMAL(10, 2) NOT NULL, -- berat (kg) atau jumlah (pcs)
    harga_dasar DECIMAL(12, 2) NOT NULL,
    biaya_tambahan DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    total_biaya DECIMAL(12, 2) NOT NULL,
    status ENUM('diterima', 'dicuci', 'disetrika', 'siap_diambil', 'selesai') NOT NULL DEFAULT 'diterima',
    status_bayar ENUM('belum_lunas', 'lunas') NOT NULL DEFAULT 'belum_lunas',
    estimasi_selesai DATETIME NULL,
    catatan VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_pesanan_status (status),
    INDEX idx_pesanan_pelanggan (pelanggan_id),
    CONSTRAINT chk_pesanan_kuantitas CHECK (kuantitas > 0),
    CONSTRAINT fk_pesanan_pelanggan
        FOREIGN KEY (pelanggan_id) REFERENCES pelanggan(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_pesanan_layanan
        FOREIGN KEY (layanan_id) REFERENCES layanan(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_pesanan_petugas
        FOREIGN KEY (petugas_id) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 6. Pivot opsi tambahan yang dipilih per pesanan
CREATE TABLE pesanan_opsi (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pesanan_id INT UNSIGNED NOT NULL,
    opsi_id INT UNSIGNED NOT NULL,
    nominal_terhitung DECIMAL(12, 2) NOT NULL,
    CONSTRAINT fk_pesanan_opsi_pesanan
        FOREIGN KEY (pesanan_id) REFERENCES pesanan(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_pesanan_opsi_opsi
        FOREIGN KEY (opsi_id) REFERENCES opsi_tambahan(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 7. Riwayat perubahan status (untuk halaman tracking & audit)
CREATE TABLE riwayat_status (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pesanan_id INT UNSIGNED NOT NULL,
    status ENUM('diterima', 'dicuci', 'disetrika', 'siap_diambil', 'selesai') NOT NULL,
    diubah_oleh INT UNSIGNED NULL,
    keterangan VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_riwayat_pesanan (pesanan_id),
    CONSTRAINT fk_riwayat_pesanan
        FOREIGN KEY (pesanan_id) REFERENCES pesanan(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_riwayat_user
        FOREIGN KEY (diubah_oleh) REFERENCES users(id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;