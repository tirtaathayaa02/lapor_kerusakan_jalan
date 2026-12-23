CREATE DATABASE IF NOT EXISTS `laporjalan_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `laporjalan_db`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `report_status_history`;
DROP TABLE IF EXISTS `reports`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('masyarakat', 'admin') NOT NULL DEFAULT 'masyarakat',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reports` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `category` ENUM(
    'Jalan berlubang',
    'Jalan retak',
    'Aspal rusak',
    'Jalan amblas',
    'Jalan rusak berat',
    'Kerusakan lainnya'
  ) NOT NULL,
  `description` TEXT NOT NULL,
  `photo_path` VARCHAR(255) NOT NULL,
  `latitude` DECIMAL(10, 8) NOT NULL,
  `longitude` DECIMAL(11, 8) NOT NULL,
  `address_text` VARCHAR(255) NOT NULL,
  `status` ENUM(
    'Menunggu Verifikasi',
    'Diverifikasi',
    'Sedang Diproses',
    'Selesai',
    'Ditolak'
  ) NOT NULL DEFAULT 'Menunggu Verifikasi',
  `admin_note` TEXT NULL,
  `verified_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reports_user_id` (`user_id`),
  KEY `idx_reports_status` (`status`),
  KEY `idx_reports_category` (`category`),
  KEY `idx_reports_created_at` (`created_at`),
  CONSTRAINT `fk_reports_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reports_verified_by`
    FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `report_status_history` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `report_id` INT UNSIGNED NOT NULL,
  `changed_by` INT UNSIGNED NULL,
  `old_status` VARCHAR(50) NULL,
  `new_status` VARCHAR(50) NOT NULL,
  `note` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_history_report_id` (`report_id`),
  CONSTRAINT `fk_history_report`
    FOREIGN KEY (`report_id`) REFERENCES `reports` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_history_user`
    FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `is_active`, `created_at`) VALUES
(1, 'Administrator Dinas PU', 'admin@laporjalan.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1, '2026-10-01 08:00:00'),
(2, 'Rizky Pratama', 'rizky@warga.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'masyarakat', 1, '2026-10-05 09:15:00'),
(3, 'Siti Aminah', 'siti@warga.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'masyarakat', 1, '2026-10-12 14:20:00');

INSERT INTO `reports` (`id`, `user_id`, `title`, `category`, `description`, `photo_path`, `latitude`, `longitude`, `address_text`, `status`, `admin_note`, `verified_by`, `created_at`) VALUES
(1, 2, 'Lubang Besar di Depan Simpang Lima', 'Jalan berlubang', 'Terdapat lubang berdiameter sekitar 80 cm dengan kedalaman 15 cm di lajur kiri arah pusat kota.', 'assets/images/default-marker.svg', 5.55463000, 95.31715000, 'Jl. Teuku Umar, Simpang Lima, Banda Aceh', 'Sedang Diproses', 'Tim survei sudah turun ke lokasi dan penambalan aspal dijadwalkan minggu ini.', 1, '2026-11-10 08:30:00'),
(2, 2, 'Aspal Mengelupas Sepanjang 20 Meter', 'Aspal rusak', 'Permukaan aspal terkelupas dan kerikil berserakan sehingga jalan menjadi licin.', 'assets/images/default-marker.svg', 5.54829000, 95.32375000, 'Jl. Tgk. Daud Beureueh, Kuta Alam, Banda Aceh', 'Diverifikasi', 'Laporan valid, masuk dalam antrean perbaikan rutin.', 1, '2026-11-18 10:15:00'),
(3, 3, 'Badan Jalan Amblas Dekat Saluran Drainase', 'Jalan amblas', 'Sebagian bahu jalan turun sekitar 20 cm tepat di atas gorong-gorong yang retak.', 'assets/images/default-marker.svg', 5.56120000, 95.33140000, 'Jl. Syiah Kuala, Peunayong, Banda Aceh', 'Menunggu Verifikasi', NULL, NULL, '2026-12-01 07:45:00'),
(4, 3, 'Retakan Memanjang di Tengah Jalur Utama', 'Jalan retak', 'Retakan cukup lebar di sepanjang jalur utama akibat beban kendaraan berat.', 'assets/images/default-marker.svg', 5.53980000, 95.31050000, 'Jl. Sultan Iskandar Muda, Baiturrahman, Banda Aceh', 'Selesai', 'Perbaikan dan pelapisan ulang aspal telah selesai dikerjakan.', 1, '2026-10-22 13:00:00');

INSERT INTO `report_status_history` (`report_id`, `changed_by`, `old_status`, `new_status`, `note`, `created_at`) VALUES
(1, 2, NULL, 'Menunggu Verifikasi', 'Laporan dibuat oleh masyarakat.', '2026-11-10 08:30:00'),
(1, 1, 'Menunggu Verifikasi', 'Diverifikasi', 'Foto dan titik koordinat sesuai kondisi lapangan.', '2026-11-11 09:00:00'),
(1, 1, 'Diverifikasi', 'Sedang Diproses', 'Tim survei sudah turun ke lokasi dan penambalan aspal dijadwalkan minggu ini.', '2026-11-12 11:20:00'),
(2, 2, NULL, 'Menunggu Verifikasi', 'Laporan dibuat oleh masyarakat.', '2026-11-18 10:15:00'),
(2, 1, 'Menunggu Verifikasi', 'Diverifikasi', 'Laporan valid, masuk dalam antrean perbaikan rutin.', '2026-11-19 08:40:00'),
(3, 3, NULL, 'Menunggu Verifikasi', 'Laporan dibuat oleh masyarakat.', '2026-12-01 07:45:00'),
(4, 3, NULL, 'Menunggu Verifikasi', 'Laporan dibuat oleh masyarakat.', '2026-10-22 13:00:00'),
(4, 1, 'Menunggu Verifikasi', 'Selesai', 'Perbaikan dan pelapisan ulang aspal telah selesai dikerjakan.', '2026-10-28 16:00:00');