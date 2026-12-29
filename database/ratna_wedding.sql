-- =====================================================================
-- Database: ratna_wedding
-- Sistem Informasi Reservasi dan Manajemen Jadwal Salon Rias Pengantin
-- dengan Notifikasi Otomatis Terintegrasi Google Calendar API dan
-- WhatsApp Gateway pada Ratna Wedding
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `ratna_wedding`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `ratna_wedding`;

-- 1. Tabel user
CREATE TABLE IF NOT EXISTS `user` (
  `id_user` INT(11) NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `no_telepon` VARCHAR(15) NOT NULL,
  `alamat` TEXT NULL,
  `role` ENUM('admin','owner','kapster','pelanggan') NOT NULL DEFAULT 'pelanggan',
  `status` ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `uniq_user_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel pelanggan
CREATE TABLE IF NOT EXISTS `pelanggan` (
  `id_pelanggan` INT(11) NOT NULL AUTO_INCREMENT,
  `id_user` INT(11) NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `no_telepon` VARCHAR(15) NOT NULL,
  `alamat` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pelanggan`),
  KEY `fk_pelanggan_user` (`id_user`),
  CONSTRAINT `fk_pelanggan_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel kapster
CREATE TABLE IF NOT EXISTS `kapster` (
  `id_kapster` INT(11) NOT NULL AUTO_INCREMENT,
  `id_user` INT(11) NOT NULL,
  `nama` VARCHAR(100) NOT NULL,
  `no_telepon` VARCHAR(15) NOT NULL,
  `alamat` TEXT NULL,
  `spesialisasi` VARCHAR(100) NOT NULL,
  `status` ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_kapster`),
  KEY `fk_kapster_user` (`id_user`),
  CONSTRAINT `fk_kapster_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel layanan (ditambah kolom durasi sesuai skenario use case hal. 55)
CREATE TABLE IF NOT EXISTS `layanan` (
  `id_layanan` INT(11) NOT NULL AUTO_INCREMENT,
  `nama_layanan` VARCHAR(100) NOT NULL,
  `kategori` VARCHAR(50) NOT NULL DEFAULT 'Rias Pengantin',
  `deskripsi` TEXT NULL,
  `durasi` VARCHAR(50) NOT NULL DEFAULT '120 Menit',
  `harga` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_layanan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel jadwal_kapster
CREATE TABLE IF NOT EXISTS `jadwal_kapster` (
  `id_jadwal` INT(11) NOT NULL AUTO_INCREMENT,
  `id_kapster` INT(11) NOT NULL,
  `tanggal` DATE NOT NULL,
  `jam_mulai` TIME NOT NULL,
  `jam_selesai` TIME NOT NULL,
  `status` ENUM('tersedia','terpesan') NOT NULL DEFAULT 'tersedia',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_jadwal`),
  KEY `fk_jadwal_kapster` (`id_kapster`),
  CONSTRAINT `fk_jadwal_kapster` FOREIGN KEY (`id_kapster`) REFERENCES `kapster` (`id_kapster`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel skema_diskon
CREATE TABLE IF NOT EXISTS `skema_diskon` (
  `id_skema_diskon` INT(11) NOT NULL AUTO_INCREMENT,
  `nama_skema` VARCHAR(100) NOT NULL,
  `minimal_reservasi` INT(11) NOT NULL DEFAULT 1,
  `presentase_diskon` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_skema_diskon`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabel membership
CREATE TABLE IF NOT EXISTS `membership` (
  `id_membership` INT(11) NOT NULL AUTO_INCREMENT,
  `id_pelanggan` INT(11) NOT NULL,
  `id_skema_diskon` INT(11) NOT NULL,
  `tanggal_daftar` DATE NOT NULL,
  `status` ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_membership`),
  KEY `fk_membership_pelanggan` (`id_pelanggan`),
  KEY `fk_membership_skema` (`id_skema_diskon`),
  CONSTRAINT `fk_membership_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON DELETE CASCADE,
  CONSTRAINT `fk_membership_skema` FOREIGN KEY (`id_skema_diskon`) REFERENCES `skema_diskon` (`id_skema_diskon`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabel reservasi (ditambah id_jadwal & google_event_id untuk sinkronisasi penuh)
CREATE TABLE IF NOT EXISTS `reservasi` (
  `id_reservasi` INT(11) NOT NULL AUTO_INCREMENT,
  `id_pelanggan` INT(11) NOT NULL,
  `id_kapster` INT(11) NOT NULL,
  `id_layanan` INT(11) NOT NULL,
  `id_jadwal` INT(11) NULL,
  `tanggal_acara` DATE NOT NULL,
  `jam_acara` TIME NOT NULL,
  `status_reservasi` ENUM('menunggu','terkonfirmasi','diproses','selesai','dibatalkan') NOT NULL DEFAULT 'menunggu',
  `status_kehadiran` ENUM('belum hadir','hadir') NOT NULL DEFAULT 'belum hadir',
  `catatan` TEXT NULL,
  `google_event_id` VARCHAR(120) NULL,
  `google_synced_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_reservasi`),
  KEY `fk_reservasi_pelanggan` (`id_pelanggan`),
  KEY `fk_reservasi_kapster` (`id_kapster`),
  KEY `fk_reservasi_layanan` (`id_layanan`),
  KEY `fk_reservasi_jadwal` (`id_jadwal`),
  CONSTRAINT `fk_reservasi_pelanggan` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON DELETE CASCADE,
  CONSTRAINT `fk_reservasi_kapster` FOREIGN KEY (`id_kapster`) REFERENCES `kapster` (`id_kapster`) ON DELETE RESTRICT,
  CONSTRAINT `fk_reservasi_layanan` FOREIGN KEY (`id_layanan`) REFERENCES `layanan` (`id_layanan`) ON DELETE RESTRICT,
  CONSTRAINT `fk_reservasi_jadwal` FOREIGN KEY (`id_jadwal`) REFERENCES `jadwal_kapster` (`id_jadwal`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Tabel transaksi (ditambah bukti_pembayaran & status ditolak sesuai skenario hal. 64-65)
CREATE TABLE IF NOT EXISTS `transaksi` (
  `id_transaksi` INT(11) NOT NULL AUTO_INCREMENT,
  `id_reservasi` INT(11) NOT NULL,
  `tanggal_transaksi` DATE NOT NULL,
  `total_harga` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `diskon` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_bayar` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `nominal_dp` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `metode_pembayaran` VARCHAR(30) NOT NULL DEFAULT 'Transfer Bank',
  `bukti_pembayaran` VARCHAR(255) NULL,
  `status_pembayaran` ENUM('belum dibayar','DP terverifikasi','lunas','ditolak') NOT NULL DEFAULT 'belum dibayar',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_transaksi`),
  KEY `fk_transaksi_reservasi` (`id_reservasi`),
  CONSTRAINT `fk_transaksi_reservasi` FOREIGN KEY (`id_reservasi`) REFERENCES `reservasi` (`id_reservasi`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Tabel detail_transaksi
CREATE TABLE IF NOT EXISTS `detail_transaksi` (
  `id_detail_transaksi` INT(11) NOT NULL AUTO_INCREMENT,
  `id_transaksi` INT(11) NOT NULL,
  `id_layanan` INT(11) NOT NULL,
  `jumlah` INT(11) NOT NULL DEFAULT 1,
  `harga_satuan` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id_detail_transaksi`),
  KEY `fk_detail_transaksi` (`id_transaksi`),
  KEY `fk_detail_layanan` (`id_layanan`),
  CONSTRAINT `fk_detail_transaksi` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON DELETE CASCADE,
  CONSTRAINT `fk_detail_layanan` FOREIGN KEY (`id_layanan`) REFERENCES `layanan` (`id_layanan`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Tabel notifikasi
CREATE TABLE IF NOT EXISTS `notifikasi` (
  `id_notifikasi` INT(11) NOT NULL AUTO_INCREMENT,
  `id_user` INT(11) NOT NULL,
  `id_reservasi` INT(11) NULL,
  `jenis_notifikasi` VARCHAR(50) NOT NULL,
  `pesan` TEXT NOT NULL,
  `waktu_kirim` DATETIME NOT NULL,
  `status_kirim` ENUM('terkirim','gagal') NOT NULL DEFAULT 'terkirim',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_notifikasi`),
  KEY `fk_notifikasi_user` (`id_user`),
  CONSTRAINT `fk_notifikasi_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- DATA AWAL (SEED DATA)
-- Semua akun demo menggunakan password: "password123"
-- =====================================================================
-- Hash bcrypt untuk "password123":
-- Hash bcrypt yang valid untuk password demo "password123" (ganti saat produksi):
-- $2y$12$S5LULTFFszHy45CHaVg9DOKLQSRUDdgTQCyHx4gt1YIfxq2bOZ5xK
-- Catatan: Demo mode di PHP membuat hash otomatis menggunakan password_hash('password123', PASSWORD_DEFAULT).

INSERT IGNORE INTO `user` (`id_user`, `nama`, `email`, `password`, `no_telepon`, `alamat`, `role`, `status`) VALUES
(1, 'Siti Maida (Admin)', 'admin@ratnawedding.id', '$2y$12$S5LULTFFszHy45CHaVg9DOKLQSRUDdgTQCyHx4gt1YIfxq2bOZ5xK', '081250001001', 'Desa Kandangan Baru, Panyipatan, Tanah Laut', 'admin', 'aktif'),
(2, 'Hj. Ratna Dewi (Owner)', 'owner@ratnawedding.id', '$2y$12$S5LULTFFszHy45CHaVg9DOKLQSRUDdgTQCyHx4gt1YIfxq2bOZ5xK', '081250001002', 'Desa Kandangan Baru, Panyipatan, Tanah Laut', 'owner', 'aktif'),
(3, 'Alya Rahma', 'alya@ratnawedding.id', '$2y$12$S5LULTFFszHy45CHaVg9DOKLQSRUDdgTQCyHx4gt1YIfxq2bOZ5xK', '081250001003', 'Jl. Ahmad Yani, Pelaihari, Tanah Laut', 'kapster', 'aktif'),
(4, 'Nisa Kartika', 'nisa@ratnawedding.id', '$2y$12$S5LULTFFszHy45CHaVg9DOKLQSRUDdgTQCyHx4gt1YIfxq2bOZ5xK', '081250001004', 'Kec. Panyipatan, Tanah Laut', 'kapster', 'aktif'),
(5, 'Dinda Permata', 'dinda@mail.com', '$2y$12$S5LULTFFszHy45CHaVg9DOKLQSRUDdgTQCyHx4gt1YIfxq2bOZ5xK', '085248002001', 'Desa Batu Tungku, Panyipatan', 'pelanggan', 'aktif'),
(6, 'Putri Amelia', 'putri@mail.com', '$2y$12$S5LULTFFszHy45CHaVg9DOKLQSRUDdgTQCyHx4gt1YIfxq2bOZ5xK', '085248002002', 'Desa Tanjung Dewa, Panyipatan', 'pelanggan', 'aktif'),
(7, 'Rina Wulandari', 'rina@mail.com', '$2y$12$S5LULTFFszHy45CHaVg9DOKLQSRUDdgTQCyHx4gt1YIfxq2bOZ5xK', '085248002003', 'Pelaihari, Tanah Laut', 'pelanggan', 'aktif');

INSERT IGNORE INTO `pelanggan` (`id_pelanggan`, `id_user`, `nama`, `no_telepon`, `alamat`) VALUES
(1, 5, 'Dinda Permata', '085248002001', 'Desa Batu Tungku, Panyipatan'),
(2, 6, 'Putri Amelia', '085248002002', 'Desa Tanjung Dewa, Panyipatan'),
(3, 7, 'Rina Wulandari', '085248002003', 'Pelaihari, Tanah Laut');

INSERT IGNORE INTO `kapster` (`id_kapster`, `id_user`, `nama`, `no_telepon`, `alamat`, `spesialisasi`, `status`) VALUES
(1, 3, 'Alya Rahma', '081250001003', 'Jl. Ahmad Yani, Pelaihari, Tanah Laut', 'Rias Pengantin Adat & Modern', 'aktif'),
(2, 4, 'Nisa Kartika', '081250001004', 'Kec. Panyipatan, Tanah Laut', 'Makeup Flawless, Hijab Styling & Wisuda', 'aktif');

INSERT IGNORE INTO `jadwal_kapster` (`id_jadwal`, `id_kapster`, `tanggal`, `jam_mulai`, `jam_selesai`, `status`) VALUES
(7, 1, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '08:00:00', '14:00:00', 'tersedia'),
(1, 1, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '08:00:00', '14:00:00', 'tersedia'),
(2, 2, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '09:00:00', '15:00:00', 'tersedia'),
(3, 1, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '08:00:00', '14:00:00', 'tersedia'),
(4, 2, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '08:00:00', '14:00:00', 'tersedia'),
(5, 1, DATE_ADD(CURDATE(), INTERVAL 5 DAY), '08:00:00', '14:00:00', 'tersedia'),
(6, 2, DATE_ADD(CURDATE(), INTERVAL 5 DAY), '08:00:00', '14:00:00', 'tersedia');

INSERT IGNORE INTO `layanan` (`id_layanan`, `nama_layanan`, `kategori`, `deskripsi`, `durasi`, `harga`, `status`) VALUES
(1, 'Paket Rias Pengantin Akad', 'Rias Pengantin', 'Rias pengantin flawless untuk akad nikah lengkap dengan hijab styling/sanggul modern, softlens, dan touch-up.', '150 Menit', 1800000.00, 'aktif'),
(2, 'Paket Rias Pengantin Resepsi VIP', 'Rias Pengantin', 'Rias pengantin lengkap akad & resepsi, 2 pasang busana pengantin premium, melati segar, serta pendampingan penuh.', '300 Menit', 4500000.00, 'aktif'),
(3, 'Rias Pengantin Adat Banjar', 'Adat', 'Tata rias dan busana pengantin khas adat Banjar (Bagajah Gamuling / Baamar Galung Pancar Matahari) autentik & elegan.', '240 Menit', 3800000.00, 'aktif'),
(4, 'Makeup Prewedding Outdoor', 'Prewedding', 'Makeup tahan lama dengan nuansa natural glowing untuk sesi foto prewedding indoor maupun outdoor.', '120 Menit', 950000.00, 'aktif'),
(5, 'Makeup Ibu & Keluarga Pengantin', 'Keluarga', 'Rias wajah elegan dan penataan hijab/sanggul rapi untuk ibu pengantin, besan, atau keluarga inti.', '90 Menit', 450000.00, 'aktif'),
(6, 'Makeup Wisuda & Pesta', 'Event', 'Rias wajah segar dan tahan seharian untuk momen wisuda, lamaran, maupun acara formal lainnya.', '75 Menit', 350000.00, 'aktif');

INSERT IGNORE INTO `skema_diskon` (`id_skema_diskon`, `nama_skema`, `minimal_reservasi`, `presentase_diskon`, `status`) VALUES
(1, 'Silver Member', 2, 5.00, 'aktif'),
(2, 'Gold Member', 4, 10.00, 'aktif'),
(3, 'Platinum Bridal', 6, 15.00, 'aktif');

INSERT IGNORE INTO `membership` (`id_membership`, `id_pelanggan`, `id_skema_diskon`, `tanggal_daftar`, `status`) VALUES
(1, 1, 1, '2026-10-12', 'aktif'),
(2, 2, 2, '2026-09-03', 'aktif');
