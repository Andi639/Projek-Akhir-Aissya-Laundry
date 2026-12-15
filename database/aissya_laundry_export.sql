-- Aissya Laundry SQL Export (Ordered for InfinityFree phpMyAdmin Import)
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `pesanan`;
DROP TABLE IF EXISTS `layanan`;
DROP TABLE IF EXISTS `users`;

--
-- Table structure for table `users`
--
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('admin','pelanggan') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pelanggan',
  `no_hp` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alamat` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `username` (`username`),
  KEY `idx_user_role` (`role`),
  KEY `idx_user_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` VALUES
(1,'Admin Utama Aissya','admin@aissyalaundry.com','admin','$2y$12$qgsspFsOe.32h6/qSwMfEem93FnE5wSjr2ma3.GqL/PJFDjPPIVpu','admin','081234567890','Jl. Kusuma Bangsa No. 12, Nunukan','2026-11-04 01:01:31','2026-11-04 01:01:31'),
(2,'Andi','luna@gmail.com','luna','$2y$12$T.mcUNNGrFOlEpT.FsgnXO9.Z6zKWweO0/RVaig.Ro5AAitMihwcK','pelanggan','082198765432','Jl. Sebengkok Waru RT 04, Nunukan','2026-11-04 01:01:31','2026-11-10 08:12:12'),
(3,'Andi Muhammad Arsa','AndiMuhammadArsa@gmail.com','andi','$2y$12$1/.UJeLtU3wFcWNBtBPQMebWe9qSEbsnLdixc7oNA6vOrQ6BUFo9W','pelanggan','082287115221','Kabupaten Nunukan, Kaltara','2026-11-04 01:01:31','2026-11-04 01:01:31');

--
-- Table structure for table `layanan`
--
CREATE TABLE `layanan` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nama_layanan` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kategori` enum('Kiloan','Satuan','Express') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Kiloan',
  `harga` int(10) unsigned NOT NULL DEFAULT '0',
  `satuan` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'kg',
  `estimasi_hari` int(10) unsigned NOT NULL DEFAULT '2',
  `deskripsi` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_layanan_kategori` (`kategori`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `layanan` VALUES
(1,'Cuci Komplit (Cuci + Setrika Uap)','Kiloan',8000,'kg',2,'Pakaian dicuci bersih, diberi pewangi tahan lama, disetrika uap rapi, dan dikemas plastik kedap udara.','2026-11-04 01:01:31','2026-11-04 01:01:31'),
(2,'Cuci Kering Lipat','Kiloan',6000,'kg',2,'Pakaian dicuci bersih higienis, dikeringkan mesin hingga 100%, dan dilipat rapi.','2026-11-04 01:01:31','2026-11-04 01:01:31'),
(3,'Setrika Uap Kiloan','Kiloan',5000,'kg',1,'Layanan khusus setrika uap halus untuk pakaian yang sudah dicuci sendiri di rumah.','2026-11-04 01:01:31','2026-11-04 01:01:31'),
(4,'Cuci Bed Cover & Selimut','Satuan',25000,'pcs',3,'Pembersihan mendalam untuk bed cover besar dan selimut tebal bebas tungau dan debu.','2026-11-04 01:01:31','2026-11-04 01:01:31'),
(5,'Cuci Sepatu Premium','Satuan',35000,'pasang',2,'Deep cleaning khusus material sneakers, kanvas, suede dengan sabun premium anti-rusak.','2026-11-04 01:01:31','2026-11-04 01:01:31'),
(6,'Express Kilat 6 Jam Selesai','Express',15000,'kg',1,'Layanan prioritas selesai hari ini, siap antar kembali ke lokasi pelanggan dalam hitungan jam.','2026-11-04 01:01:31','2026-11-04 01:01:31');

--
-- Table structure for table `pesanan`
--
CREATE TABLE `pesanan` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `kode_pesanan` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `layanan_id` bigint(20) unsigned NOT NULL,
  `berat_jumlah` decimal(6,2) NOT NULL DEFAULT '1.00',
  `total_biaya` int(10) unsigned NOT NULL DEFAULT '0',
  `metode_pembayaran` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Cash',
  `status_pembayaran` enum('Belum Dibayar','Sudah Dibayar') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Belum Dibayar',
  `tanggal_pesan` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `tanggal_jemput` date NOT NULL,
  `status` enum('Menunggu','Diproses','Siap Diantar','Selesai','Batal') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Menunggu',
  `catatan` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode_pesanan` (`kode_pesanan`),
  KEY `fk_pesanan_layanan` (`layanan_id`),
  KEY `idx_pesanan_status` (`status`),
  KEY `idx_pesanan_user` (`user_id`),
  KEY `idx_pesanan_tanggal` (`tanggal_jemput`),
  CONSTRAINT `fk_pesanan_layanan` FOREIGN KEY (`layanan_id`) REFERENCES `layanan` (`id`),
  CONSTRAINT `fk_pesanan_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `pesanan` VALUES
(18,'AL-20261126-158',2,5,2.00,70000,'QRIS','Sudah Dibayar','2026-11-26 18:01:02','2026-11-26','Diproses','','2026-11-26 18:01:02','2026-11-26 18:02:40');

SET FOREIGN_KEY_CHECKS = 1;
