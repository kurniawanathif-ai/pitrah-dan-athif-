-- Inisialisasi Database SIAKAD
CREATE DATABASE IF NOT EXISTS `siakad` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `siakad`;

-- 1. Tabel Users
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'student', 'lecturer') NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Tabel Dosen
CREATE TABLE IF NOT EXISTS `dosen` (
    `nidn` VARCHAR(20) PRIMARY KEY,
    `user_id` INT NOT NULL,
    `nama` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `bidang_keahlian` VARCHAR(100) NOT NULL,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. Tabel Mahasiswa
CREATE TABLE IF NOT EXISTS `mahasiswa` (
    `nim` VARCHAR(20) PRIMARY KEY,
    `user_id` INT NOT NULL,
    `nama` VARCHAR(100) NOT NULL,
    `prodi` VARCHAR(100) NOT NULL,
    `angkatan` VARCHAR(4) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Tabel Mata Kuliah
CREATE TABLE IF NOT EXISTS `mata_kuliah` (
    `kode_mk` VARCHAR(10) PRIMARY KEY,
    `nama_mk` VARCHAR(100) NOT NULL,
    `sks` INT NOT NULL,
    `nidn_dosen` VARCHAR(20),
    `hari` VARCHAR(10) NOT NULL,
    `jam` TIME NOT NULL,
    `ruang` VARCHAR(20) NOT NULL,
    FOREIGN KEY (`nidn_dosen`) REFERENCES `dosen`(`nidn`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 5. Tabel KRS (Kartu Rencana Studi)
CREATE TABLE IF NOT EXISTS `krs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nim` VARCHAR(20) NOT NULL,
    `kode_mk` VARCHAR(10) NOT NULL,
    `semester` VARCHAR(20) NOT NULL DEFAULT '2026/Ganjil',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_nim_mk` (`nim`, `kode_mk`),
    FOREIGN KEY (`nim`) REFERENCES `mahasiswa`(`nim`) ON DELETE CASCADE,
    FOREIGN KEY (`kode_mk`) REFERENCES `mata_kuliah`(`kode_mk`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 6. Tabel Nilai
CREATE TABLE IF NOT EXISTS `nilai` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `krs_id` INT NOT NULL UNIQUE,
    `nilai_tugas` DECIMAL(5,2) DEFAULT 0.00,
    `nilai_uts` DECIMAL(5,2) DEFAULT 0.00,
    `nilai_uas` DECIMAL(5,2) DEFAULT 0.00,
    `nilai_akhir` DECIMAL(5,2) DEFAULT 0.00,
    `grade` VARCHAR(2) DEFAULT 'E',
    FOREIGN KEY (`krs_id`) REFERENCES `krs`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 7. Tabel Absensi
CREATE TABLE IF NOT EXISTS `absensi` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `krs_id` INT NOT NULL,
    `tanggal` DATE NOT NULL,
    `status` ENUM('Hadir', 'Sakit', 'Izin', 'Alpa') NOT NULL DEFAULT 'Hadir',
    FOREIGN KEY (`krs_id`) REFERENCES `krs`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 8. Tabel Pengumuman
CREATE TABLE IF NOT EXISTS `pengumuman` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `judul` VARCHAR(200) NOT NULL,
    `konten` TEXT NOT NULL,
    `tanggal` DATE NOT NULL,
    `kategori` VARCHAR(50) NOT NULL DEFAULT 'Umum'
) ENGINE=InnoDB;

-- 9. Tabel Berita
CREATE TABLE IF NOT EXISTS `berita` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `judul` VARCHAR(200) NOT NULL,
    `ringkasan` TEXT NOT NULL,
    `konten` TEXT NOT NULL,
    `gambar` VARCHAR(100) DEFAULT NULL,
    `tanggal` DATE NOT NULL
) ENGINE=InnoDB;

-- 10. Tabel Pesan Kritik & Saran
CREATE TABLE IF NOT EXISTS `pesan_kritik` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nama` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL,
    `subjek` VARCHAR(150) NOT NULL,
    `pesan` TEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- ==========================================
-- SEED DATA (DATA AWAL CONTOH)
-- ==========================================

-- Data Users (Password di-hash dengan PASSWORD_DEFAULT untuk 'password123')
-- Hash: $2y$10$Q7wA4P2Nn4Jg.U23Xv13y.6N/YwZ7R6kX6s.E0mK6x.U6.6v8v8v6 (Kita gunakan hash statis ini)
-- admin: $2y$10$vO.m1JdK.DdQx7P4R1UKeO9LqAswsZ8n6d8h7tW7j5iZ8QW9yGv4y (admin123)
-- student: $2y$10$vO.m1JdK.DdQx7P4R1UKeO9LqAswsZ8n6d8h7tW7j5iZ8QW9yGv4y (student123)
-- lecturer: $2y$10$vO.m1JdK.DdQx7P4R1UKeO9LqAswsZ8n6d8h7tW7j5iZ8QW9yGv4y (lecturer123)

INSERT INTO `users` (`id`, `username`, `password`, `role`) VALUES
(1, 'admin', '$2y$10$vO.m1JdK.DdQx7P4R1UKeO9LqAswsZ8n6d8h7tW7j5iZ8QW9yGv4y', 'admin'),
(2, 'dosen1', '$2y$10$vO.m1JdK.DdQx7P4R1UKeO9LqAswsZ8n6d8h7tW7j5iZ8QW9yGv4y', 'lecturer'),
(3, 'dosen2', '$2y$10$vO.m1JdK.DdQx7P4R1UKeO9LqAswsZ8n6d8h7tW7j5iZ8QW9yGv4y', 'lecturer'),
(4, 'mhs1', '$2y$10$vO.m1JdK.DdQx7P4R1UKeO9LqAswsZ8n6d8h7tW7j5iZ8QW9yGv4y', 'student'),
(5, 'mhs2', '$2y$10$vO.m1JdK.DdQx7P4R1UKeO9LqAswsZ8n6d8h7tW7j5iZ8QW9yGv4y', 'student'),
(6, 'mhs3', '$2y$10$vO.m1JdK.DdQx7P4R1UKeO9LqAswsZ8n6d8h7tW7j5iZ8QW9yGv4y', 'student');

-- Data Dosen
INSERT INTO `dosen` (`nidn`, `user_id`, `nama`, `email`, `bidang_keahlian`) VALUES
('0412088501', 2, 'Dr. Budi Santoso, M.T.', 'budi.santoso@siakad.ac.id', 'Teknologi Rekayasa Perangkat Lunak'),
('0425029002', 3, 'Siti Aminah, M.Kom.', 'siti.aminah@siakad.ac.id', 'Kecerdasan Buatan & Basis Data');

-- Data Mahasiswa
INSERT INTO `mahasiswa` (`nim`, `user_id`, `nama`, `prodi`, `angkatan`, `email`) VALUES
('2205551001', 4, 'Andi Wijaya', 'Informatika', '2022', 'andi.wijaya@student.siakad.ac.id'),
('2205551002', 5, 'Rina Lestari', 'Informatika', '2022', 'rina.lestari@student.siakad.ac.id'),
('2305552001', 6, 'Denny Saputra', 'Sistem Informasi', '2023', 'denny.saputra@student.siakad.ac.id');

-- Data Mata Kuliah
INSERT INTO `mata_kuliah` (`kode_mk`, `nama_mk`, `sks`, `nidn_dosen`, `hari`, `jam`, `ruang`) VALUES
('INF101', 'Pemrograman Web Dasar', 3, '0412088501', 'Senin', '08:00:00', 'Lab Komputer 1'),
('INF102', 'Struktur Data & Algoritma', 4, '0412088501', 'Selasa', '10:00:00', 'Gedung B.3.1'),
('INF201', 'Sistem Manajemen Basis Data', 3, '0425029002', 'Rabu', '08:00:00', 'Gedung A.2.2'),
('INF202', 'Kecerdasan Buatan', 3, '0425029002', 'Kamis', '13:00:00', 'Lab Komputer 3'),
('INF301', 'Kriptografi & Keamanan Informasi', 3, '0412088501', 'Jumat', '14:00:00', 'Gedung C.1.1');

-- Data KRS Awal (Kombinasi Mahasiswa mengambil MK)
INSERT INTO `krs` (`id`, `nim`, `kode_mk`, `semester`) VALUES
(1, '2205551001', 'INF101', '2026/Ganjil'),
(2, '2205551001', 'INF102', '2026/Ganjil'),
(3, '2205551001', 'INF201', '2026/Ganjil'),
(4, '2205551002', 'INF101', '2026/Ganjil'),
(5, '2205551002', 'INF202', '2026/Ganjil'),
(6, '2305552001', 'INF201', '2026/Ganjil');

-- Data Nilai Awal
INSERT INTO `nilai` (`krs_id`, `nilai_tugas`, `nilai_uts`, `nilai_uas`, `nilai_akhir`, `grade`) VALUES
(1, 85.00, 80.00, 90.00, 86.00, 'A'),
(2, 75.00, 70.00, 68.00, 70.40, 'B'),
(3, 90.00, 85.00, 88.00, 87.50, 'A'),
(4, 80.00, 78.00, 82.00, 80.40, 'A'),
(5, 60.00, 55.00, 70.00, 63.50, 'C'),
(6, 40.00, 50.00, 45.00, 45.50, 'D');

-- Data Absensi Awal
INSERT INTO `absensi` (`krs_id`, `tanggal`, `status`) VALUES
(1, '2026-05-04', 'Hadir'),
(1, '2026-05-11', 'Hadir'),
(1, '2026-05-18', 'Hadir'),
(2, '2026-05-05', 'Hadir'),
(2, '2026-05-12', 'Sakit'),
(2, '2026-05-19', 'Hadir'),
(3, '2026-05-06', 'Hadir'),
(3, '2026-05-13', 'Hadir'),
(4, '2026-05-04', 'Hadir'),
(4, '2026-05-11', 'Alpa'),
(5, '2026-05-07', 'Hadir'),
(6, '2026-05-06', 'Hadir');

-- Data Pengumuman Awal
INSERT INTO `pengumuman` (`judul`, `konten`, `tanggal`, `kategori`) VALUES
('Pengisian KRS Semester Ganjil 2026', 'Diberitahukan kepada seluruh mahasiswa agar segera melakukan pengisian Kartu Rencana Studi (KRS) Semester Ganjil 2026 mulai tanggal 5 s.d 15 Juni 2026 melalui sistem informasi akademik.', '2026-06-01', 'Akademik'),
('Pendaftaran Beasiswa Unggul Semester Ganjil', 'Telah dibuka pendaftaran beasiswa unggulan prestasi untuk mahasiswa angkatan 2022 dan 2023. Berkas dikumpul paling lambat akhir bulan Juni 2026 di Bagian Kemahasiswaan.', '2026-06-02', 'Kemahasiswaan'),
('Libur Hari Raya Idul Adha 2026', 'Sehubungan dengan Hari Raya Idul Adha 1447 H, aktivitas akademik diliburkan pada tanggal 16 s.d 17 Juni 2026 dan akan aktif kembali pada tanggal 18 Juni 2026.', '2026-06-03', 'Umum');

-- Data Berita Awal
INSERT INTO `berita` (`judul`, `ringkasan`, `konten`, `tanggal`) VALUES
('Tim Robotika Kampus Meraih Juara 1 Tingkat Nasional', 'Tim Robotika Universitas berhasil menyabet medali emas di ajang Kontes Robot Indonesia (KRI) 2026 cabang Robot Beroda.', 'Perjuangan keras tim robotika membuahkan hasil membanggakan. Dengan inovasi sensor navigasi berbasis neural network, robot buatan mahasiswa TRPL berhasil mencatat waktu tercepat dan menyabet juara pertama di tingkat nasional.', '2026-05-28'),
('Workshop Peningkatan Kapasitas Coding Mahasiswa', 'Himpunan Mahasiswa Informatika menggelar workshop intensif Laravel & React untuk mempersiapkan mahasiswa menghadapi magang industri.', 'Workshop yang diselenggarakan selama 3 hari ini dihadiri lebih dari 150 peserta dan dipandu oleh alumni praktisi software engineer dari berbagai tech startup ternama di Indonesia.', '2026-05-30');
