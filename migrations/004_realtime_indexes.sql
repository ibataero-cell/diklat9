-- Tahap 4: indeks pendukung polling statistik admin.
-- Aman dijalankan ulang pada MariaDB 10.x (IF NOT EXISTS).
ALTER TABLE votes ADD INDEX IF NOT EXISTS idx_votes_generasi (generasi);
ALTER TABLE pendaftar ADD INDEX IF NOT EXISTS idx_pendaftar_status (status);
