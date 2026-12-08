-- ============================================================
-- NGAPAIN - Dummy Data Seeder (Idempotent)
-- Password seluruh akun demo: password123
-- Catatan: Jalankan database/ngapain_db.sql terlebih dahulu.
-- ============================================================

USE `ngapain_db`;

SET NAMES utf8mb4;
SET time_zone = '+07:00';

-- Hash bcrypt terverifikasi untuk 'password123' (dihasilkan via password_hash)
SET @demo_password_hash = '$2y$10$gNHynn08GepMLnrVPnCbduJxlwjEx3hTw/0RMTasko70kEvjenKcq';

-- ------------------------------------------------------------
-- 1. Seed Users (3 akun dummy)
-- ------------------------------------------------------------
INSERT INTO `users` (`name`, `email`, `password`)
SELECT 'Budi Santoso', 'budi@ngapain.test', @demo_password_hash
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `email` = 'budi@ngapain.test');

INSERT INTO `users` (`name`, `email`, `password`)
SELECT 'Siti Rahmawati', 'siti@ngapain.test', @demo_password_hash
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `email` = 'siti@ngapain.test');

INSERT INTO `users` (`name`, `email`, `password`)
SELECT 'Andi Pratama', 'andi@ngapain.test', @demo_password_hash
WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `email` = 'andi@ngapain.test');

SET @budi_id = (SELECT `id` FROM `users` WHERE `email` = 'budi@ngapain.test' LIMIT 1);
SET @siti_id = (SELECT `id` FROM `users` WHERE `email` = 'siti@ngapain.test' LIMIT 1);
SET @andi_id = (SELECT `id` FROM `users` WHERE `email` = 'andi@ngapain.test' LIMIT 1);

-- ------------------------------------------------------------
-- 2. Seed Categories per User
-- ------------------------------------------------------------
-- Budi
INSERT INTO `categories` (`user_id`, `category_name`)
SELECT @budi_id, 'Kuliah'
WHERE NOT EXISTS (SELECT 1 FROM `categories` WHERE `user_id` = @budi_id AND `category_name` = 'Kuliah');

INSERT INTO `categories` (`user_id`, `category_name`)
SELECT @budi_id, 'Pekerjaan'
WHERE NOT EXISTS (SELECT 1 FROM `categories` WHERE `user_id` = @budi_id AND `category_name` = 'Pekerjaan');

INSERT INTO `categories` (`user_id`, `category_name`)
SELECT @budi_id, 'Pribadi'
WHERE NOT EXISTS (SELECT 1 FROM `categories` WHERE `user_id` = @budi_id AND `category_name` = 'Pribadi');

INSERT INTO `categories` (`user_id`, `category_name`)
SELECT @budi_id, 'Proyek'
WHERE NOT EXISTS (SELECT 1 FROM `categories` WHERE `user_id` = @budi_id AND `category_name` = 'Proyek');

-- Siti
INSERT INTO `categories` (`user_id`, `category_name`)
SELECT @siti_id, 'Kuliah'
WHERE NOT EXISTS (SELECT 1 FROM `categories` WHERE `user_id` = @siti_id AND `category_name` = 'Kuliah');

INSERT INTO `categories` (`user_id`, `category_name`)
SELECT @siti_id, 'Pekerjaan'
WHERE NOT EXISTS (SELECT 1 FROM `categories` WHERE `user_id` = @siti_id AND `category_name` = 'Pekerjaan');

INSERT INTO `categories` (`user_id`, `category_name`)
SELECT @siti_id, 'Pribadi'
WHERE NOT EXISTS (SELECT 1 FROM `categories` WHERE `user_id` = @siti_id AND `category_name` = 'Pribadi');

INSERT INTO `categories` (`user_id`, `category_name`)
SELECT @siti_id, 'Proyek'
WHERE NOT EXISTS (SELECT 1 FROM `categories` WHERE `user_id` = @siti_id AND `category_name` = 'Proyek');

-- Andi
INSERT INTO `categories` (`user_id`, `category_name`)
SELECT @andi_id, 'Pekerjaan'
WHERE NOT EXISTS (SELECT 1 FROM `categories` WHERE `user_id` = @andi_id AND `category_name` = 'Pekerjaan');

INSERT INTO `categories` (`user_id`, `category_name`)
SELECT @andi_id, 'Proyek'
WHERE NOT EXISTS (SELECT 1 FROM `categories` WHERE `user_id` = @andi_id AND `category_name` = 'Proyek');

INSERT INTO `categories` (`user_id`, `category_name`)
SELECT @andi_id, 'Pribadi'
WHERE NOT EXISTS (SELECT 1 FROM `categories` WHERE `user_id` = @andi_id AND `category_name` = 'Pribadi');

INSERT INTO `categories` (`user_id`, `category_name`)
SELECT @andi_id, 'Lainnya'
WHERE NOT EXISTS (SELECT 1 FROM `categories` WHERE `user_id` = @andi_id AND `category_name` = 'Lainnya');

-- Category ID lookups
SET @budi_kuliah    = (SELECT `id` FROM `categories` WHERE `user_id` = @budi_id AND `category_name` = 'Kuliah' LIMIT 1);
SET @budi_pekerjaan = (SELECT `id` FROM `categories` WHERE `user_id` = @budi_id AND `category_name` = 'Pekerjaan' LIMIT 1);
SET @budi_pribadi   = (SELECT `id` FROM `categories` WHERE `user_id` = @budi_id AND `category_name` = 'Pribadi' LIMIT 1);
SET @budi_proyek    = (SELECT `id` FROM `categories` WHERE `user_id` = @budi_id AND `category_name` = 'Proyek' LIMIT 1);

SET @siti_kuliah    = (SELECT `id` FROM `categories` WHERE `user_id` = @siti_id AND `category_name` = 'Kuliah' LIMIT 1);
SET @siti_pekerjaan = (SELECT `id` FROM `categories` WHERE `user_id` = @siti_id AND `category_name` = 'Pekerjaan' LIMIT 1);
SET @siti_pribadi   = (SELECT `id` FROM `categories` WHERE `user_id` = @siti_id AND `category_name` = 'Pribadi' LIMIT 1);
SET @siti_proyek    = (SELECT `id` FROM `categories` WHERE `user_id` = @siti_id AND `category_name` = 'Proyek' LIMIT 1);

SET @andi_pekerjaan = (SELECT `id` FROM `categories` WHERE `user_id` = @andi_id AND `category_name` = 'Pekerjaan' LIMIT 1);
SET @andi_proyek    = (SELECT `id` FROM `categories` WHERE `user_id` = @andi_id AND `category_name` = 'Proyek' LIMIT 1);
SET @andi_pribadi   = (SELECT `id` FROM `categories` WHERE `user_id` = @andi_id AND `category_name` = 'Pribadi' LIMIT 1);
SET @andi_lainnya   = (SELECT `id` FROM `categories` WHERE `user_id` = @andi_id AND `category_name` = 'Lainnya' LIMIT 1);

-- ------------------------------------------------------------
-- 3. Seed Tasks untuk Budi (7 tugas)
-- ------------------------------------------------------------
INSERT INTO `tasks` (`user_id`, `category_id`, `title`, `description`, `priority`, `status`, `deadline`)
SELECT @budi_id, @budi_kuliah, 'Revisi Bab 3 Metodologi Skripsi', 'Melengkapi diagram alur penelitian dan tabel pengujian Black Box.', 'High', 'In Progress', DATE_SUB(CURDATE(), INTERVAL 2 DAY)
WHERE NOT EXISTS (SELECT 1 FROM `tasks` WHERE `user_id` = @budi_id AND `title` = 'Revisi Bab 3 Metodologi Skripsi');

INSERT INTO `tasks` (`user_id`, `category_id`, `title`, `description`, `priority`, `status`, `deadline`)
SELECT @budi_id, @budi_pekerjaan, 'Kirim Laporan Progres Mingguan', 'Rekap hasil sprint minggu ini untuk dikirim ke koordinator.', 'High', 'Pending', CURDATE()
WHERE NOT EXISTS (SELECT 1 FROM `tasks` WHERE `user_id` = @budi_id AND `title` = 'Kirim Laporan Progres Mingguan');

INSERT INTO `tasks` (`user_id`, `category_id`, `title`, `description`, `priority`, `status`, `deadline`)
SELECT @budi_id, @budi_proyek, 'Implementasi Fitur Ekspor PDF', 'Menyiapkan template laporan tugas untuk halaman ringkasan.', 'Medium', 'In Progress', DATE_ADD(CURDATE(), INTERVAL 1 DAY)
WHERE NOT EXISTS (SELECT 1 FROM `tasks` WHERE `user_id` = @budi_id AND `title` = 'Implementasi Fitur Ekspor PDF');

INSERT INTO `tasks` (`user_id`, `category_id`, `title`, `description`, `priority`, `status`, `deadline`)
SELECT @budi_id, @budi_kuliah, 'Presentasi Pemrograman Web', 'Siapkan slide demonstrasi aplikasi PHP Native dan skema database.', 'Medium', 'Pending', DATE_ADD(CURDATE(), INTERVAL 3 DAY)
WHERE NOT EXISTS (SELECT 1 FROM `tasks` WHERE `user_id` = @budi_id AND `title` = 'Presentasi Pemrograman Web');

INSERT INTO `tasks` (`user_id`, `category_id`, `title`, `description`, `priority`, `status`, `deadline`)
SELECT @budi_id, @budi_proyek, 'Optimasi Query Dashboard MySQL', 'Cek indeks tabel tasks dan categories agar query statistik tetap cepat.', 'Low', 'Pending', DATE_ADD(CURDATE(), INTERVAL 7 DAY)
WHERE NOT EXISTS (SELECT 1 FROM `tasks` WHERE `user_id` = @budi_id AND `title` = 'Optimasi Query Dashboard MySQL');

INSERT INTO `tasks` (`user_id`, `category_id`, `title`, `description`, `priority`, `status`, `deadline`)
SELECT @budi_id, @budi_pribadi, 'Rapikan Folder Dokumen Kampus', 'Arsipkan file tugas semester lalu ke folder cadangan.', 'Low', 'Pending', NULL
WHERE NOT EXISTS (SELECT 1 FROM `tasks` WHERE `user_id` = @budi_id AND `title` = 'Rapikan Folder Dokumen Kampus');

INSERT INTO `tasks` (`user_id`, `category_id`, `title`, `description`, `priority`, `status`, `deadline`)
SELECT @budi_id, @budi_kuliah, 'Instalasi XAMPP dan Konfigurasi PHP', 'Menyiapkan environment lokal untuk pengembangan aplikasi Ngapain.', 'Medium', 'Completed', DATE_SUB(CURDATE(), INTERVAL 4 DAY)
WHERE NOT EXISTS (SELECT 1 FROM `tasks` WHERE `user_id` = @budi_id AND `title` = 'Instalasi XAMPP dan Konfigurasi PHP');

-- ------------------------------------------------------------
-- 4. Seed Tasks untuk Siti (6 tugas)
-- ------------------------------------------------------------
INSERT INTO `tasks` (`user_id`, `category_id`, `title`, `description`, `priority`, `status`, `deadline`)
SELECT @siti_id, @siti_pekerjaan, 'Review Desain UI Glassmorphism', 'Evaluasi kontras warna dan keterbacaan teks di layar mobile.', 'High', 'In Progress', DATE_SUB(CURDATE(), INTERVAL 1 DAY)
WHERE NOT EXISTS (SELECT 1 FROM `tasks` WHERE `user_id` = @siti_id AND `title` = 'Review Desain UI Glassmorphism');

INSERT INTO `tasks` (`user_id`, `category_id`, `title`, `description`, `priority`, `status`, `deadline`)
SELECT @siti_id, @siti_kuliah, 'Kumpulkan Resume Jurnal Sistem Informasi', 'Ringkas 3 artikel referensi untuk tinjauan pustaka.', 'High', 'Pending', CURDATE()
WHERE NOT EXISTS (SELECT 1 FROM `tasks` WHERE `user_id` = @siti_id AND `title` = 'Kumpulkan Resume Jurnal Sistem Informasi');

INSERT INTO `tasks` (`user_id`, `category_id`, `title`, `description`, `priority`, `status`, `deadline`)
SELECT @siti_id, @siti_proyek, 'Susun Skenario Uji Black Box', 'Uji seluruh modul autentikasi, tugas, dan kategori.', 'Medium', 'Pending', DATE_ADD(CURDATE(), INTERVAL 1 DAY)
WHERE NOT EXISTS (SELECT 1 FROM `tasks` WHERE `user_id` = @siti_id AND `title` = 'Susun Skenario Uji Black Box');

INSERT INTO `tasks` (`user_id`, `category_id`, `title`, `description`, `priority`, `status`, `deadline`)
SELECT @siti_id, @siti_pribadi, 'Belanja Kebutuhan Mingguan', 'Catat kebutuhan pokok dan perlengkapan kerja di rumah.', 'Low', 'Pending', DATE_ADD(CURDATE(), INTERVAL 3 DAY)
WHERE NOT EXISTS (SELECT 1 FROM `tasks` WHERE `user_id` = @siti_id AND `title` = 'Belanja Kebutuhan Mingguan');

INSERT INTO `tasks` (`user_id`, `category_id`, `title`, `description`, `priority`, `status`, `deadline`)
SELECT @siti_id, NULL, 'Pelajari Dokumentasi PDO Prepared Statement', 'Baca ulang praktik terbaik keamanan query PHP Native.', 'Medium', 'Pending', NULL
WHERE NOT EXISTS (SELECT 1 FROM `tasks` WHERE `user_id` = @siti_id AND `title` = 'Pelajari Dokumentasi PDO Prepared Statement');

INSERT INTO `tasks` (`user_id`, `category_id`, `title`, `description`, `priority`, `status`, `deadline`)
SELECT @siti_id, @siti_pekerjaan, 'Perbarui Jadwal Rapat Tim', 'Sinkronkan jadwal mingguan bersama tim desain dan backend.', 'Low', 'Completed', DATE_SUB(CURDATE(), INTERVAL 3 DAY)
WHERE NOT EXISTS (SELECT 1 FROM `tasks` WHERE `user_id` = @siti_id AND `title` = 'Perbarui Jadwal Rapat Tim');

-- ------------------------------------------------------------
-- 5. Seed Tasks untuk Andi (6 tugas)
-- ------------------------------------------------------------
INSERT INTO `tasks` (`user_id`, `category_id`, `title`, `description`, `priority`, `status`, `deadline`)
SELECT @andi_id, @andi_pekerjaan, 'Audit Keamanan Form Input', 'Pastikan seluruh form POST memiliki validasi dan token CSRF.', 'High', 'In Progress', CURDATE()
WHERE NOT EXISTS (SELECT 1 FROM `tasks` WHERE `user_id` = @andi_id AND `title` = 'Audit Keamanan Form Input');

INSERT INTO `tasks` (`user_id`, `category_id`, `title`, `description`, `priority`, `status`, `deadline`)
SELECT @andi_id, @andi_proyek, 'Finalisasi ERD dan Relasi Tabel', 'Ekspor diagram ERD untuk lampiran artikel ilmiah.', 'Medium', 'Pending', DATE_ADD(CURDATE(), INTERVAL 1 DAY)
WHERE NOT EXISTS (SELECT 1 FROM `tasks` WHERE `user_id` = @andi_id AND `title` = 'Finalisasi ERD dan Relasi Tabel');

INSERT INTO `tasks` (`user_id`, `category_id`, `title`, `description`, `priority`, `status`, `deadline`)
SELECT @andi_id, @andi_proyek, 'Siapkan Screenshot Aplikasi', 'Ambil tangkapan layar tampilan desktop 1440px dan mobile 390px.', 'Medium', 'Pending', DATE_ADD(CURDATE(), INTERVAL 5 DAY)
WHERE NOT EXISTS (SELECT 1 FROM `tasks` WHERE `user_id` = @andi_id AND `title` = 'Siapkan Screenshot Aplikasi');

INSERT INTO `tasks` (`user_id`, `category_id`, `title`, `description`, `priority`, `status`, `deadline`)
SELECT @andi_id, @andi_pribadi, 'Olahraga Sore Rutin', 'Lari ringan 30 menit untuk menjaga kebugaran.', 'Low', 'Pending', NULL
WHERE NOT EXISTS (SELECT 1 FROM `tasks` WHERE `user_id` = @andi_id AND `title` = 'Olahraga Sore Rutin');

INSERT INTO `tasks` (`user_id`, `category_id`, `title`, `description`, `priority`, `status`, `deadline`)
SELECT @andi_id, @andi_lainnya, 'Backup Database ngapain_db', 'Simpan salinan berkas SQL sebelum demonstrasi aplikasi.', 'High', 'Pending', DATE_SUB(CURDATE(), INTERVAL 1 DAY)
WHERE NOT EXISTS (SELECT 1 FROM `tasks` WHERE `user_id` = @andi_id AND `title` = 'Backup Database ngapain_db');

INSERT INTO `tasks` (`user_id`, `category_id`, `title`, `description`, `priority`, `status`, `deadline`)
SELECT @andi_id, @andi_pekerjaan, 'Setup Virtual Host XAMPP', 'Konfigurasi akses lokal agar URL lebih rapi saat demo.', 'Low', 'Completed', DATE_SUB(CURDATE(), INTERVAL 5 DAY)
WHERE NOT EXISTS (SELECT 1 FROM `tasks` WHERE `user_id` = @andi_id AND `title` = 'Setup Virtual Host XAMPP');
