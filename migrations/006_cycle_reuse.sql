-- =========================================================
-- Fase 2: siklus pemilihan berulang
-- Arsip data pemilih sebelum memulai siklus baru.
-- Aman dijalankan berulang (idempoten) pada MariaDB 10.x.
-- =========================================================

CREATE TABLE IF NOT EXISTS `pendaftar_archive` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `batch_id` varchar(32) NOT NULL,
  `pendaftar_id` int(11) DEFAULT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `generasi` varchar(20) NOT NULL,
  `token` varchar(10) DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT NULL,
  `tanggal_daftar` timestamp NULL DEFAULT NULL,
  `reason` varchar(100) NOT NULL DEFAULT 'new_cycle',
  `archived_by` varchar(50) DEFAULT NULL,
  `archived_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pendaftar_archive_batch` (`batch_id`),
  KEY `idx_pendaftar_archive_at` (`archived_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SELECT COUNT(*) AS `pendaftar_archive_ready` FROM `pendaftar_archive`;
