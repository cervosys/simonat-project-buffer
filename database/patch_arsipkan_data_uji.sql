-- Patch untuk database `simonat` yang SUDAH berjalan (jangan import ulang dump penuh: itu menimpa data terbaru).
-- Jalankan di phpMyAdmin, tab SQL. Tidak ada data yang hilang: baris dipindah ke tabel arsip dulu.
--
-- Latar belakang (dump 17 Des 2026): monitorings id 3-399 adalah data uji alat, bukan data kolam:
--   id 3-20, 341-399 : TDS 4.82 konstan (probe TDS kering/tidak terendam), pH berubah acak
--   id 21-340        : TDS +-1000-1150 konstan, pH meluruh 9.5 -> 2.2, suhu 29-36 (uji larutan/probe)
-- Baris ini tidak boleh ikut melatih model ML. Hanya id 1-2 yang berupa pembacaan wajar.
-- >>> Sesuaikan rentang id di bawah bila Anda menganggap sebagian baris itu valid. <<<

CREATE TABLE IF NOT EXISTS `monitorings_uji_arsip` LIKE `monitorings`;

START TRANSACTION;

INSERT IGNORE INTO `monitorings_uji_arsip`
SELECT * FROM `monitorings` WHERE `id` BETWEEN 3 AND 399;

DELETE FROM `monitorings` WHERE `id` BETWEEN 3 AND 399;

COMMIT;

-- Cek hasil: monitorings tinggal 2 baris, arsip berisi 397 baris
SELECT (SELECT COUNT(*) FROM `monitorings`)            AS sisa_monitorings,
       (SELECT COUNT(*) FROM `monitorings_uji_arsip`)  AS baris_diarsipkan;
