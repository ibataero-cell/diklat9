-- =========================================================
-- Fase 1A: status pemilihan, arsip suara, normalisasi pemilih
-- Aman dijalankan berulang (idempoten) pada MariaDB 10.x.
-- Jalankan saat aplikasi tidak sedang melayani voting.
-- =========================================================

-- 1) Pengaturan status pemilihan (satu baris, id = 1).
CREATE TABLE IF NOT EXISTS `election_settings` (
  `id` tinyint(4) NOT NULL,
  `status` enum('draft','open','closed','locked') NOT NULL DEFAULT 'draft',
  `opens_at` datetime DEFAULT NULL,
  `closes_at` datetime DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `updated_by` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `election_settings` (`id`, `status`) VALUES (1, 'draft')
ON DUPLICATE KEY UPDATE `id` = `id`;

-- 2) Arsip suara sebelum data suara dihapus atau direset.
CREATE TABLE IF NOT EXISTS `votes_archive` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `batch_id` varchar(32) NOT NULL,
  `vote_id` int(11) DEFAULT NULL,
  `nama` varchar(100) NOT NULL,
  `generasi` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `candidate_id` int(11) DEFAULT NULL,
  `candidate_nama` varchar(100) DEFAULT NULL,
  `candidate_wakil` varchar(100) DEFAULT NULL,
  `waktu` datetime DEFAULT NULL,
  `token_used` varchar(10) DEFAULT NULL,
  `ip_address` varchar(50) DEFAULT NULL,
  `device_id` varchar(255) DEFAULT NULL,
  `reason` varchar(100) NOT NULL DEFAULT 'reset',
  `archived_by` varchar(50) DEFAULT NULL,
  `archived_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_archive_batch` (`batch_id`),
  KEY `idx_archive_candidate` (`candidate_id`),
  KEY `idx_archive_waktu` (`archived_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 3) Normalisasi nomor WhatsApp lama ke format 62xxxxxxxxxx.
--    Baris yang akan bentrok (dua nomor sama setelah normalisasi)
--    sengaja dilewati agar data tidak tertimpa; admin harus merapikannya.
DROP TEMPORARY TABLE IF EXISTS `tmp_phone_norm`;
CREATE TEMPORARY TABLE `tmp_phone_norm` AS
SELECT
  `id`,
  CASE
    WHEN `cleaned` = '' THEN `no_hp`
    WHEN `cleaned` NOT REGEXP '^[+]?[0-9]+$' THEN `no_hp`
    WHEN `cleaned` LIKE '+62%' THEN SUBSTRING(`cleaned`, 2)
    WHEN `cleaned` LIKE '62%' THEN `cleaned`
    WHEN `cleaned` LIKE '0%' THEN CONCAT('62', SUBSTRING(`cleaned`, 2))
    WHEN `cleaned` LIKE '8%' THEN CONCAT('62', `cleaned`)
    ELSE `cleaned`
  END AS `normalized`
FROM (
  SELECT
    `id`,
    `no_hp`,
    REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(TRIM(`no_hp`), ' ', ''), '-', ''), '(', ''), ')', ''), '.', '') AS `cleaned`
  FROM `pendaftar`
) AS `raw_phone`;

DROP TEMPORARY TABLE IF EXISTS `tmp_phone_conflicts`;
CREATE TEMPORARY TABLE `tmp_phone_conflicts` AS
SELECT `normalized`
FROM `tmp_phone_norm`
GROUP BY `normalized`
HAVING COUNT(*) > 1;

UPDATE `pendaftar` AS `p`
JOIN `tmp_phone_norm` AS `n` ON `n`.`id` = `p`.`id`
LEFT JOIN `tmp_phone_conflicts` AS `c` ON `c`.`normalized` = `n`.`normalized`
SET `p`.`no_hp` = `n`.`normalized`
WHERE `c`.`normalized` IS NULL
  AND `p`.`no_hp` <> `n`.`normalized`;

-- Nomor pada tabel suara adalah salinan saat memilih; rapikan juga.
UPDATE `votes`
SET `no_hp` = TRIM(LEADING '+' FROM `no_hp`)
WHERE `no_hp` LIKE '+%';

UPDATE `votes`
SET `no_hp` = CONCAT('62', SUBSTRING(`no_hp`, 2))
WHERE `no_hp` LIKE '0%';

UPDATE `votes`
SET `no_hp` = CONCAT('62', `no_hp`)
WHERE `no_hp` LIKE '8%';

DROP TEMPORARY TABLE IF EXISTS `tmp_phone_norm`;
DROP TEMPORARY TABLE IF EXISTS `tmp_phone_conflicts`;

-- 4) Email disimpan lowercase dan harus unik.
UPDATE `pendaftar` SET `email` = LOWER(TRIM(`email`));
UPDATE `votes` SET `email` = LOWER(TRIM(`email`));

SET @dup_email := (
  SELECT COUNT(*) FROM (
    SELECT LOWER(TRIM(`email`)) AS `email`
    FROM `pendaftar`
    GROUP BY LOWER(TRIM(`email`))
    HAVING COUNT(*) > 1
  ) AS `dup`
);
SET @sql := IF(
  @dup_email = 0,
  'ALTER TABLE `pendaftar` ADD UNIQUE KEY `uq_pendaftar_email` (`email`)',
  'SELECT ''Lewati unique email: masih ada email duplikat'''
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 5) Indeks laporan.
ALTER TABLE `votes` ADD INDEX IF NOT EXISTS `idx_votes_waktu` (`waktu`);
ALTER TABLE `votes` ADD INDEX IF NOT EXISTS `idx_votes_candidate` (`candidate_id`);

-- 6) Cegah penghapusan kandidat menghapus suara lewat cascade.
SET @fk_name := (
  SELECT `CONSTRAINT_NAME`
  FROM `information_schema`.`KEY_COLUMN_USAGE`
  WHERE `TABLE_SCHEMA` = DATABASE()
    AND `TABLE_NAME` = 'votes'
    AND `COLUMN_NAME` = 'candidate_id'
    AND `REFERENCED_TABLE_NAME` = 'candidates'
  LIMIT 1
);
SET @fk_rule := (
  SELECT `DELETE_RULE`
  FROM `information_schema`.`REFERENTIAL_CONSTRAINTS`
  WHERE `CONSTRAINT_SCHEMA` = DATABASE()
    AND `TABLE_NAME` = 'votes'
    AND `CONSTRAINT_NAME` = @fk_name
  LIMIT 1
);
SET @sql := IF(
  @fk_name IS NOT NULL AND @fk_rule <> 'RESTRICT',
  CONCAT('ALTER TABLE `votes` DROP FOREIGN KEY `', @fk_name, '`'),
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_fk := (
  SELECT COUNT(*)
  FROM `information_schema`.`KEY_COLUMN_USAGE`
  WHERE `TABLE_SCHEMA` = DATABASE()
    AND `TABLE_NAME` = 'votes'
    AND `COLUMN_NAME` = 'candidate_id'
    AND `REFERENCED_TABLE_NAME` = 'candidates'
);
SET @sql := IF(
  @has_fk = 0,
  'ALTER TABLE `votes` ADD CONSTRAINT `fk_votes_candidate` FOREIGN KEY (`candidate_id`) REFERENCES `candidates` (`id`) ON DELETE RESTRICT',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Verifikasi.
SELECT `status`, `opens_at`, `closes_at` FROM `election_settings` WHERE `id` = 1;
SHOW INDEX FROM `pendaftar` WHERE `Key_name` IN ('uq_pendaftar_no_hp', 'uq_pendaftar_email');
