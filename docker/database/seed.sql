USE bilas_laundry;

-- 1. Akun Demo (password semua akun: password)
INSERT INTO users (id, nama, email, password_hash, role, aktif) VALUES
(1, 'Rama Pratama', 'admin@bilas.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1),
(2, 'Siti Rahma', 'petugas@bilas.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'petugas', 1),
(3, 'Budi Santoso', 'budi@pelanggan.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pelanggan', 1);

-- 2. Data Pelanggan
INSERT INTO pelanggan (id, user_id, nama, no_telepon, alamat, catatan) VALUES
(1, 3, 'Budi Santoso', '081245678901', 'Jl. MT Haryono No. 14', 'Alergi pewangi terlalu tajam'),
(2, NULL, 'Nadia Kusuma', '082198765432', 'Jl. Ahmad Yani No. 28', 'Pisahkan pakaian putih'),
(3, NULL, 'Fajar Hidayat', '085234561290', 'Jl. Malik Raya No. 7', NULL),
(4, NULL, 'Dewi Lestari', '081344556677', 'Jl. Sao-Sao No. 102', 'Hubungi sebelum diantar');

-- 3. Katalog Layanan
INSERT INTO layanan (id, kode, nama, tipe, satuan_label, harga_satuan, estimasi_jam, deskripsi, aktif) VALUES
(1, 'KLN-CKS', 'Cuci Kering Setrika', 'kiloan', 'kg', 7000.00, 48, 'Cuci, pengeringan penuh, setrika uap, dan lipat rapi.', 1),
(2, 'KLN-CKL', 'Cuci Kering Lipat', 'kiloan', 'kg', 5500.00, 36, 'Cuci, pengeringan penuh, dan lipat tanpa setrika.', 1),
(3, 'KLN-STR', 'Setrika Saja', 'kiloan', 'kg', 4500.00, 24, 'Setrika uap untuk pakaian yang sudah bersih.', 1),
(4, 'STN-BED', 'Bed Cover Besar', 'satuan', 'pcs', 25000.00, 72, 'Cuci bersih bed cover ukuran king/queen.', 1),
(5, 'STN-JAS', 'Jas / Blazer', 'satuan', 'pcs', 20000.00, 48, 'Perawatan khusus agar struktur bahu tetap rapi.', 1),
(6, 'STN-SPT', 'Cuci Sepatu', 'satuan', 'pcs', 30000.00, 72, 'Pembersihan mendalam untuk sepatu kanvas/sneakers.', 1);

-- 4. Opsi Tambahan (Add-on)
INSERT INTO opsi_tambahan (id, nama, tipe_biaya, nilai, aktif) VALUES
(1, 'Layanan Express (24 Jam)', 'persentase', 25.00, 1),
(2, 'Pewangi Premium', 'tetap', 5000.00, 1),
(3, 'Antar-Jemput Lokal', 'tetap', 10000.00, 1),
(4, 'Plastik Vakum Anti Lembap', 'tetap', 4000.00, 1);

-- 5. Pesanan Demo (berbagai status operasional)
INSERT INTO pesanan (id, kode_nota, pelanggan_id, layanan_id, petugas_id, kuantitas, harga_dasar, biaya_tambahan, total_biaya, status, status_bayar, estimasi_selesai, catatan) VALUES
(1, 'BLS-20261217-001', 1, 1, 2, 4.50, 31500.00, 7875.00, 39375.00, 'dicuci', 'lunas', '2026-12-18 19:00:00', 'Gunakan deterjen lembut'),
(2, 'BLS-20261217-002', 2, 4, 2, 1.00, 25000.00, 5000.00, 30000.00, 'diterima', 'belum_lunas', '2026-12-20 15:00:00', 'Ada noda kopi di sudut'),
(3, 'BLS-20261216-003', 3, 2, 2, 6.00, 33000.00, 10000.00, 43000.00, 'siap_diambil', 'lunas', '2026-12-18 10:00:00', 'Kirim sore jika diminta'),
(4, 'BLS-20261215-004', 4, 5, 2, 2.00, 40000.00, 0.00, 40000.00, 'selesai', 'lunas', '2026-12-17 12:00:00', NULL),
(5, 'BLS-20261217-005', 1, 6, 2, 1.00, 30000.00, 4000.00, 34000.00, 'disetrika', 'belum_lunas', '2026-12-20 16:00:00', 'Sneakers putih');

-- 6. Relasi Opsi Tambahan pada Pesanan Demo
INSERT INTO pesanan_opsi (pesanan_id, opsi_id, nominal_terhitung) VALUES
(1, 1, 7875.00),
(2, 2, 5000.00),
(3, 3, 10000.00),
(5, 4, 4000.00);

-- 7. Riwayat Status Pesanan
INSERT INTO riwayat_status (pesanan_id, status, diubah_oleh, keterangan) VALUES
(1, 'diterima', 2, 'Pesanan diterima di meja kasir.'),
(1, 'dicuci', 2, 'Masuk proses pencucian mesin 2.'),
(2, 'diterima', 2, 'Bed cover diperiksa dan diterima.'),
(3, 'diterima', 2, 'Pesanan diterima di meja kasir.'),
(3, 'dicuci', 2, 'Selesai pencucian.'),
(3, 'disetrika', 2, 'Melewati tahap pelipatan rapi.'),
(3, 'siap_diambil', 2, 'Sudah dikemas dan siap diambil pelanggan.'),
(4, 'diterima', 2, 'Dua jas diterima.'),
(4, 'dicuci', 2, 'Perawatan khusus selesai.'),
(4, 'disetrika', 2, 'Disetrika uap dan digantung.'),
(4, 'siap_diambil', 2, 'Siap diambil.'),
(4, 'selesai', 2, 'Sudah diambil pelanggan.'),
(5, 'diterima', 2, 'Sepatu diterima untuk perawatan.'),
(5, 'dicuci', 2, 'Pembersihan selesai.'),
(5, 'disetrika', 2, 'Tahap pengeringan dan perapian akhir.');