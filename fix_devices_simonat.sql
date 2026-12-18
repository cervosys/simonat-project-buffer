-- Kolom untuk perintah "Beri Pakan Sekarang" dari web ke ESP32
ALTER TABLE `devices`
  ADD COLUMN `trigger_feed` TINYINT(1) NOT NULL DEFAULT 0 AFTER `auto_feeder`,
  ADD COLUMN `target_porsi_gram` DOUBLE NOT NULL DEFAULT 50 AFTER `trigger_feed`;

-- Aktifkan auto feeder untuk alat utama supaya jadwal pakan dijalankan ESP32
UPDATE `devices` SET `auto_feeder` = 1 WHERE `device_code` = 'SIMONAT-001';
