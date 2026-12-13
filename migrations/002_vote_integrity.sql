-- =========================================================
-- Fase 2: integritas data pemilih dan suara
-- Aman dijalankan berulang (idempoten).
-- =========================================================

-- 1) Satu nomor WhatsApp hanya boleh terdaftar sekali.
SET @idx_exists := (
  SELECT COUNT(*)
  FROM information_schema.statistics
  WHERE table_schema = DATABASE()
    AND table_name = 'pendaftar'
    AND index_name = 'uq_pendaftar_no_hp'
);
SET @sql := IF(
  @idx_exists = 0,
  'ALTER TABLE `pendaftar` ADD UNIQUE KEY `uq_pendaftar_no_hp` (`no_hp`)',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 2) Token pemilih harus unik (NULL tetap boleh lebih dari satu).
SET @idx_exists := (
  SELECT COUNT(*)
  FROM information_schema.statistics
  WHERE table_schema = DATABASE()
    AND table_name = 'pendaftar'
    AND index_name = 'uq_pendaftar_token'
);
SET @sql := IF(
  @idx_exists = 0,
  'ALTER TABLE `pendaftar` ADD UNIQUE KEY `uq_pendaftar_token` (`token`)',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 3) Satu token hanya boleh dipakai untuk satu suara.
SET @idx_exists := (
  SELECT COUNT(*)
  FROM information_schema.statistics
  WHERE table_schema = DATABASE()
    AND table_name = 'votes'
    AND index_name = 'uq_votes_token_used'
);
SET @sql := IF(
  @idx_exists = 0,
  'ALTER TABLE `votes` ADD UNIQUE KEY `uq_votes_token_used` (`token_used`)',
  'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Verifikasi
SHOW INDEX FROM `pendaftar` WHERE Key_name IN ('uq_pendaftar_no_hp', 'uq_pendaftar_token');
SHOW INDEX FROM `votes` WHERE Key_name = 'uq_votes_token_used';
