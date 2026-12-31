-- PULIH v2.1 — struktur dan data awal (MySQL/MariaDB, XAMPP).
--
-- Impor lewat phpMyAdmin: buka tab "Import" di halaman utama, pilih file ini, klik "Go".
-- Database `pulih_v2` dibuat otomatis. Database itu harus kosong atau belum ada;
-- file ini tidak menghapus tabel yang sudah ada.
--
-- Semua data di sini fiktif. Tanggal jadwal tetap (dibuat 16 Desember 2026). Agar jadwal
-- kembali "mendatang", gunakan: php artisan migrate:fresh --seed  (menghapus isi database).
--
-- File ini dihasilkan dari migrasi dan seeder. Buat ulang bila salah satunya berubah.

CREATE DATABASE IF NOT EXISTS `pulih_v2` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `pulih_v2`;

-- ============================================================
-- A. Lima tabel inti PULIH (PRD Bagian 9) beserta data awal
-- ============================================================

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admins` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `google_id` varchar(255) NOT NULL,
  `nama` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `avatar` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `admins_google_id_unique` (`google_id`),
  UNIQUE KEY `admins_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `admins` (`id`, `google_id`, `nama`, `email`, `avatar`, `created_at`, `updated_at`) VALUES (1,'100000000000000000001','Ratna Wulandari','ratna.wulandari@puskesmaspulih.go.id',NULL,'2026-12-16 21:57:47','2026-12-16 21:57:47'),(2,'100000000000000000002','Agus Prasetyo','agus.prasetyo@puskesmaspulih.go.id',NULL,'2026-12-16 21:57:47','2026-12-16 21:57:47');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `patients` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_admin` bigint(20) unsigned NOT NULL,
  `nik` char(16) NOT NULL,
  `nama_lengkap` varchar(255) NOT NULL,
  `tanggal_lahir` date NOT NULL,
  `email` varchar(255) NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `alamat` text NOT NULL,
  `catatan_admin` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `patients_nik_unique` (`nik`),
  UNIQUE KEY `patients_email_unique` (`email`),
  KEY `patients_id_admin_foreign` (`id_admin`),
  KEY `patients_tanggal_lahir_nama_lengkap_index` (`tanggal_lahir`,`nama_lengkap`),
  CONSTRAINT `patients_id_admin_foreign` FOREIGN KEY (`id_admin`) REFERENCES `admins` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `patients` (`id`, `id_admin`, `nik`, `nama_lengkap`, `tanggal_lahir`, `email`, `no_hp`, `alamat`, `catatan_admin`, `created_at`, `updated_at`) VALUES (1,1,'3404995203580001','Siti Aminah','1958-03-12','siti.aminah@example.com','081200000001','Jl. Kaliurang KM 9 No. 12, Ngaglik, Sleman','Pasien PTM hipertensi. Biasanya didampingi anak.','2026-04-16 21:57:47','2026-04-16 21:57:47'),(2,2,'3404990507550002','Bambang Sutrisno','1955-07-05','bambang.sutrisno@example.com','081200000002','Jl. Magelang KM 6 No. 45, Mlati, Sleman','Pasien PTM diabetes melitus tipe 2. Pendengaran berkurang, mohon bicara perlahan.','2026-04-17 21:57:47','2026-04-17 21:57:47'),(3,1,'3404996111620003','Sri Wahyuni','1962-11-21','sri.wahyuni@example.com','081200000003','Jl. Godean KM 5 No. 8, Gamping, Sleman','Pasien PTM hipertensi dan kolesterol tinggi.','2026-04-18 21:57:47','2026-04-18 21:57:47'),(4,2,'3404991708600004','Slamet Riyadi','1960-08-17','slamet.riyadi@example.com','081200000004','Jl. Palagan Tentara Pelajar No. 30, Ngaglik, Sleman','Pasien PTM penyakit jantung koroner. Menggunakan kursi roda.','2026-04-19 21:57:47','2026-04-19 21:57:47'),(5,1,'3404996802670005','Endang Lestari','1967-02-28','endang.lestari@example.com','081200000005','Jl. Wates KM 4 No. 17, Gamping, Sleman','Pasien PTM asma.','2026-04-20 21:57:47','2026-04-20 21:57:47'),(6,2,'3404990309700006','Joko Widianto','1970-09-03','joko.widianto@example.com','081200000006','Jl. Solo KM 10 No. 21, Kalasan, Sleman',NULL,'2026-04-21 21:57:47','2026-04-21 21:57:47'),(7,1,'3404995504740007','Nur Hidayati','1974-04-15','nur.hidayati@example.com','081200000007','Jl. Parangtritis KM 7 No. 5, Sewon, Bantul','Pasien PTM diabetes melitus tipe 2.','2026-04-22 21:57:47','2026-04-22 21:57:47'),(8,2,'3404992812520008','Suparman','1952-12-28','suparman@example.com','081200000008','Jl. Imogiri Timur KM 8 No. 3, Banguntapan, Bantul','Akun dinonaktifkan karena pasien pindah domisili.','2026-04-23 21:57:47','2026-04-23 21:57:47');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `patient_accounts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_pasien` bigint(20) unsigned NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `dibuat_otomatis_pada` timestamp NOT NULL DEFAULT current_timestamp(),
  `terakhir_login_pada` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `patient_accounts_id_pasien_unique` (`id_pasien`),
  CONSTRAINT `patient_accounts_id_pasien_foreign` FOREIGN KEY (`id_pasien`) REFERENCES `patients` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `patient_accounts` (`id`, `id_pasien`, `status`, `dibuat_otomatis_pada`, `terakhir_login_pada`) VALUES (1,1,'active','2026-04-16 21:57:47',NULL),(2,2,'active','2026-04-17 21:57:47',NULL),(3,3,'active','2026-04-18 21:57:47',NULL),(4,4,'active','2026-04-19 21:57:47',NULL),(5,5,'active','2026-04-20 21:57:47',NULL),(6,6,'active','2026-04-21 21:57:47',NULL),(7,7,'active','2026-04-22 21:57:47',NULL),(8,8,'inactive','2026-04-23 21:57:47',NULL);
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `control_schedules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_pasien` bigint(20) unsigned NOT NULL,
  `id_admin` bigint(20) unsigned NOT NULL,
  `tanggal_kontrol` date NOT NULL,
  `waktu_kontrol` time NOT NULL,
  `poli_layanan` varchar(100) NOT NULL,
  `catatan` text DEFAULT NULL,
  `status` enum('scheduled','completed','cancelled') NOT NULL DEFAULT 'scheduled',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `control_schedules_id_admin_foreign` (`id_admin`),
  KEY `control_schedules_id_pasien_status_tanggal_kontrol_index` (`id_pasien`,`status`,`tanggal_kontrol`),
  CONSTRAINT `control_schedules_id_admin_foreign` FOREIGN KEY (`id_admin`) REFERENCES `admins` (`id`),
  CONSTRAINT `control_schedules_id_pasien_foreign` FOREIGN KEY (`id_pasien`) REFERENCES `patients` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `control_schedules` (`id`, `id_pasien`, `id_admin`, `tanggal_kontrol`, `waktu_kontrol`, `poli_layanan`, `catatan`, `status`, `created_at`, `updated_at`) VALUES (1,1,1,'2026-12-18','08:30:00','Poli Penyakit Dalam','Harap datang 15 menit lebih awal dan membawa buku kontrol.','scheduled','2026-12-16 21:57:47','2026-12-16 21:57:47'),(2,1,1,'2027-01-15','08:30:00','Kontrol PTM','Mohon membawa sisa obat dan buku kontrol.','scheduled','2026-12-16 21:57:47','2026-12-16 21:57:47'),(3,1,1,'2026-11-18','09:00:00','Poli Penyakit Dalam','Kontrol selesai. Lanjutkan kontrol rutin sesuai jadwal.','completed','2026-12-16 21:57:47','2026-12-16 21:57:47'),(4,1,1,'2026-10-19','08:30:00','Kontrol PTM','Kontrol selesai. Lanjutkan kontrol rutin sesuai jadwal.','completed','2026-12-16 21:57:47','2026-12-16 21:57:47'),(5,1,1,'2026-09-17','10:00:00','Cek Tensi','Kontrol selesai. Pasien hadir tepat waktu.','completed','2026-12-16 21:57:47','2026-12-16 21:57:47'),(6,2,2,'2026-12-21','09:00:00','Poli Penyakit Dalam','Mohon membawa sisa obat dan buku kontrol.','scheduled','2026-12-16 21:57:47','2026-12-16 21:57:47'),(7,2,2,'2026-11-19','09:30:00','Poli Penyakit Dalam','Kontrol selesai. Lanjutkan kontrol rutin sesuai jadwal.','completed','2026-12-16 21:57:47','2026-12-16 21:57:47'),(8,2,2,'2026-10-20','09:00:00','Kontrol PTM','Kontrol selesai. Lanjutkan kontrol rutin sesuai jadwal.','completed','2026-12-16 21:57:47','2026-12-16 21:57:47'),(9,3,1,'2026-12-23','10:00:00','Cek Tensi','Harap datang 15 menit lebih awal dan membawa buku kontrol.','scheduled','2026-12-16 21:57:47','2026-12-16 21:57:47'),(10,3,1,'2026-11-23','10:00:00','Poli Penyakit Dalam','Kontrol selesai. Lanjutkan kontrol rutin sesuai jadwal.','completed','2026-12-16 21:57:47','2026-12-16 21:57:47'),(11,4,2,'2026-12-17','08:00:00','Poli Jantung','Harap datang bersama pendamping. Kursi roda tersedia di lobi.','scheduled','2026-12-16 21:57:47','2026-12-16 21:57:47'),(12,4,2,'2026-11-17','08:00:00','Poli Jantung','Kontrol selesai. Lanjutkan kontrol rutin sesuai jadwal.','completed','2026-12-16 21:57:47','2026-12-16 21:57:47'),(13,4,2,'2026-10-16','08:30:00','Poli Jantung','Kontrol selesai. Lanjutkan kontrol rutin sesuai jadwal.','completed','2026-12-16 21:57:47','2026-12-16 21:57:47'),(14,5,1,'2026-12-28','13:00:00','Kontrol PTM','Harap datang 15 menit lebih awal dan membawa buku kontrol.','scheduled','2026-12-16 21:57:47','2026-12-16 21:57:47'),(15,5,1,'2026-12-22','13:00:00','Kontrol PTM','Dibatalkan atas permintaan pasien dan dijadwalkan ulang.','cancelled','2026-12-16 21:57:47','2026-12-16 21:57:47'),(16,5,1,'2026-11-11','13:30:00','Kontrol PTM','Kontrol selesai. Lanjutkan kontrol rutin sesuai jadwal.','completed','2026-12-16 21:57:47','2026-12-16 21:57:47'),(17,6,2,'2026-12-30','09:30:00','Poli Umum',NULL,'scheduled','2026-12-16 21:57:47','2026-12-16 21:57:47'),(18,7,1,'2026-12-24','10:30:00','Poli Penyakit Dalam','Mohon membawa sisa obat dan buku kontrol.','scheduled','2026-12-16 21:57:47','2026-12-16 21:57:47'),(19,7,1,'2026-11-24','10:30:00','Poli Penyakit Dalam','Kontrol selesai. Lanjutkan kontrol rutin sesuai jadwal.','completed','2026-12-16 21:57:47','2026-12-16 21:57:47'),(20,8,2,'2026-08-12','08:00:00','Kontrol PTM','Kontrol terakhir sebelum pasien pindah domisili.','completed','2026-12-16 21:57:47','2026-12-16 21:57:47');
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `email_reminders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_admin` bigint(20) unsigned NOT NULL,
  `id_pasien` bigint(20) unsigned NOT NULL,
  `id_jadwal` bigint(20) unsigned DEFAULT NULL,
  `subjek` varchar(255) NOT NULL,
  `isi_pesan` text NOT NULL,
  `email_tujuan` varchar(255) NOT NULL,
  `status_kirim` enum('queued','sent','failed') NOT NULL DEFAULT 'queued',
  `dikirim_pada` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `email_reminders_id_admin_foreign` (`id_admin`),
  KEY `email_reminders_id_pasien_foreign` (`id_pasien`),
  KEY `email_reminders_id_jadwal_foreign` (`id_jadwal`),
  CONSTRAINT `email_reminders_id_admin_foreign` FOREIGN KEY (`id_admin`) REFERENCES `admins` (`id`),
  CONSTRAINT `email_reminders_id_jadwal_foreign` FOREIGN KEY (`id_jadwal`) REFERENCES `control_schedules` (`id`) ON DELETE SET NULL,
  CONSTRAINT `email_reminders_id_pasien_foreign` FOREIGN KEY (`id_pasien`) REFERENCES `patients` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `email_reminders` (`id`, `id_admin`, `id_pasien`, `id_jadwal`, `subjek`, `isi_pesan`, `email_tujuan`, `status_kirim`, `dikirim_pada`, `created_at`) VALUES (1,1,1,3,'Pengingat Jadwal Kontrol - Rabu, 18 November 2026','Yth. Bapak/Ibu Siti Aminah,\n\nKami mengingatkan jadwal kontrol Anda pada Rabu, 18 November 2026 pukul 09:00 WIB di Puskesmas PULIH. Mohon datang 15 menit lebih awal dan membawa buku kontrol.\n\nTerima kasih dan semoga sehat selalu.','siti.aminah@example.com','sent','2026-11-16 09:01:00','2026-11-16 09:00:00'),(2,1,1,4,'Pengingat Jadwal Kontrol - Senin, 19 Oktober 2026','Yth. Bapak/Ibu Siti Aminah,\n\nKami mengingatkan jadwal kontrol Anda pada Senin, 19 Oktober 2026 pukul 08:30 WIB di Puskesmas PULIH. Mohon datang 15 menit lebih awal dan membawa buku kontrol.\n\nTerima kasih dan semoga sehat selalu.','siti.aminah@example.com','sent','2026-10-17 09:01:00','2026-10-17 09:00:00'),(3,1,1,5,'Pengingat Jadwal Kontrol - Kamis, 17 September 2026','Yth. Bapak/Ibu Siti Aminah,\n\nKami mengingatkan jadwal kontrol Anda pada Kamis, 17 September 2026 pukul 10:00 WIB di Puskesmas PULIH. Mohon datang 15 menit lebih awal dan membawa buku kontrol.\n\nTerima kasih dan semoga sehat selalu.','siti.aminah@example.com','sent','2026-09-15 09:01:00','2026-09-15 09:00:00'),(4,2,2,7,'Pengingat Jadwal Kontrol - Kamis, 19 November 2026','Yth. Bapak/Ibu Bambang Sutrisno,\n\nKami mengingatkan jadwal kontrol Anda pada Kamis, 19 November 2026 pukul 09:30 WIB di Puskesmas PULIH. Mohon datang 15 menit lebih awal dan membawa buku kontrol.\n\nTerima kasih dan semoga sehat selalu.','bambang.sutrisno@example.com','sent','2026-11-17 09:01:00','2026-11-17 09:00:00'),(5,2,2,8,'Pengingat Jadwal Kontrol - Selasa, 20 Oktober 2026','Yth. Bapak/Ibu Bambang Sutrisno,\n\nKami mengingatkan jadwal kontrol Anda pada Selasa, 20 Oktober 2026 pukul 09:00 WIB di Puskesmas PULIH. Mohon datang 15 menit lebih awal dan membawa buku kontrol.\n\nTerima kasih dan semoga sehat selalu.','bambang.sutrisno@example.com','sent','2026-10-18 09:01:00','2026-10-18 09:00:00'),(6,1,3,10,'Pengingat Jadwal Kontrol - Senin, 23 November 2026','Yth. Bapak/Ibu Sri Wahyuni,\n\nKami mengingatkan jadwal kontrol Anda pada Senin, 23 November 2026 pukul 10:00 WIB di Puskesmas PULIH. Mohon datang 15 menit lebih awal dan membawa buku kontrol.\n\nTerima kasih dan semoga sehat selalu.','sri.wahyuni@example.com','sent','2026-11-21 09:01:00','2026-11-21 09:00:00'),(7,2,4,12,'Pengingat Jadwal Kontrol - Selasa, 17 November 2026','Yth. Bapak/Ibu Slamet Riyadi,\n\nKami mengingatkan jadwal kontrol Anda pada Selasa, 17 November 2026 pukul 08:00 WIB di Puskesmas PULIH. Mohon datang 15 menit lebih awal dan membawa buku kontrol.\n\nTerima kasih dan semoga sehat selalu.','slamet.riyadi@example.com','sent','2026-11-15 09:01:00','2026-11-15 09:00:00'),(8,2,4,13,'Pengingat Jadwal Kontrol - Jumat, 16 Oktober 2026','Yth. Bapak/Ibu Slamet Riyadi,\n\nKami mengingatkan jadwal kontrol Anda pada Jumat, 16 Oktober 2026 pukul 08:30 WIB di Puskesmas PULIH. Mohon datang 15 menit lebih awal dan membawa buku kontrol.\n\nTerima kasih dan semoga sehat selalu.','slamet.riyadi@example.com','sent','2026-10-14 09:01:00','2026-10-14 09:00:00'),(9,1,5,16,'Pengingat Jadwal Kontrol - Rabu, 11 November 2026','Yth. Bapak/Ibu Endang Lestari,\n\nKami mengingatkan jadwal kontrol Anda pada Rabu, 11 November 2026 pukul 13:30 WIB di Puskesmas PULIH. Mohon datang 15 menit lebih awal dan membawa buku kontrol.\n\nTerima kasih dan semoga sehat selalu.','endang.lestari@example.com','sent','2026-11-09 09:01:00','2026-11-09 09:00:00'),(10,1,7,19,'Pengingat Jadwal Kontrol - Selasa, 24 November 2026','Yth. Bapak/Ibu Nur Hidayati,\n\nKami mengingatkan jadwal kontrol Anda pada Selasa, 24 November 2026 pukul 10:30 WIB di Puskesmas PULIH. Mohon datang 15 menit lebih awal dan membawa buku kontrol.\n\nTerima kasih dan semoga sehat selalu.','nur.hidayati@example.com','sent','2026-11-22 09:01:00','2026-11-22 09:00:00'),(11,2,8,20,'Pengingat Jadwal Kontrol - Rabu, 12 Agustus 2026','Yth. Bapak/Ibu Suparman,\n\nKami mengingatkan jadwal kontrol Anda pada Rabu, 12 Agustus 2026 pukul 08:00 WIB di Puskesmas PULIH. Mohon datang 15 menit lebih awal dan membawa buku kontrol.\n\nTerima kasih dan semoga sehat selalu.','suparman@example.com','sent','2026-08-10 09:01:00','2026-08-10 09:00:00'),(12,2,4,11,'Pengingat Jadwal Kontrol - Kamis, 17 Desember 2026','Yth. Bapak/Ibu Slamet Riyadi,\n\nKami mengingatkan jadwal kontrol Anda pada Kamis, 17 Desember 2026 pukul 08:00 WIB di Puskesmas PULIH. Mohon datang 15 menit lebih awal dan membawa buku kontrol.\n\nTerima kasih dan semoga sehat selalu.','slamet.riyadi@example.com','sent','2026-12-16 20:58:47','2026-12-16 20:57:47'),(13,1,1,1,'Pengingat Jadwal Kontrol - Jumat, 18 Desember 2026','Yth. Bapak/Ibu Siti Aminah,\n\nKami mengingatkan jadwal kontrol Anda pada Jumat, 18 Desember 2026 pukul 08:30 WIB di Puskesmas PULIH. Mohon datang 15 menit lebih awal dan membawa buku kontrol.\n\nTerima kasih dan semoga sehat selalu.','siti.aminah@example.com','sent','2026-12-16 20:58:47','2026-12-16 20:57:47'),(14,2,2,6,'Pengingat Jadwal Kontrol - Senin, 21 Desember 2026','Yth. Bapak/Ibu Bambang Sutrisno,\n\nKami mengingatkan jadwal kontrol Anda pada Senin, 21 Desember 2026 pukul 09:00 WIB di Puskesmas PULIH. Mohon datang 15 menit lebih awal dan membawa buku kontrol.\n\nTerima kasih dan semoga sehat selalu.','bambang.sutrisno@example.com','failed',NULL,'2026-12-16 20:57:47'),(15,1,3,9,'Pengingat Jadwal Kontrol - Rabu, 23 Desember 2026','Yth. Bapak/Ibu Sri Wahyuni,\n\nKami mengingatkan jadwal kontrol Anda pada Rabu, 23 Desember 2026 pukul 10:00 WIB di Puskesmas PULIH. Mohon datang 15 menit lebih awal dan membawa buku kontrol.\n\nTerima kasih dan semoga sehat selalu.','sri.wahyuni@example.com','queued',NULL,'2026-12-16 20:57:47');

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


-- ============================================================
-- B. Tabel pendukung bawaan Laravel (sesi, cache, antrean).
--    Dibutuhkan agar aplikasi bisa berjalan; kosong kecuali `migrations`.
-- ============================================================

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint(5) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `schedule_change_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_jadwal` bigint(20) unsigned NOT NULL,
  `jenis` enum('reschedule','cancel') NOT NULL,
  `tanggal_lama` date NOT NULL,
  `waktu_lama` time NOT NULL,
  `tanggal_baru` date DEFAULT NULL,
  `waktu_baru` time DEFAULT NULL,
  `alasan` varchar(500) NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `catatan_admin` varchar(500) DEFAULT NULL,
  `id_admin` bigint(20) unsigned DEFAULT NULL,
  `diputuskan_pada` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `schedule_change_requests_id_jadwal_foreign` (`id_jadwal`),
  KEY `schedule_change_requests_id_admin_foreign` (`id_admin`),
  KEY `schedule_change_requests_status_created_at_index` (`status`,`created_at`),
  CONSTRAINT `schedule_change_requests_id_admin_foreign` FOREIGN KEY (`id_admin`) REFERENCES `admins` (`id`) ON DELETE SET NULL,
  CONSTRAINT `schedule_change_requests_id_jadwal_foreign` FOREIGN KEY (`id_jadwal`) REFERENCES `control_schedules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_12_16_000001_create_admins_table',1),(5,'2026_12_16_000002_create_patients_table',1),(6,'2026_12_16_000003_create_patient_accounts_table',1),(7,'2026_12_16_000004_create_control_schedules_table',1),(8,'2026_12_16_000005_create_email_reminders_table',1),(9,'2026_12_31_000001_create_schedule_change_requests_table',1);

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

