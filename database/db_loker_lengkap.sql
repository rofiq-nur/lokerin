-- =========================================================
-- db_loker lengkap: database + tabel + data
-- Cara pakai: phpMyAdmin > klik tab "SQL" atau "Import" dari halaman utama
-- (tidak perlu memilih database dulu, file ini membuatnya sendiri)
-- =========================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

DROP DATABASE IF EXISTS `db_loker`;
CREATE DATABASE `db_loker` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `db_loker`;

-- ---------------------------------------------------------
-- STRUKTUR TABEL
-- ---------------------------------------------------------

CREATE TABLE `admin` (
  `id_admin` int(11) NOT NULL AUTO_INCREMENT,
  `Nama_admin` varchar(100) NOT NULL,
  `No_tlpn` varchar(20) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `Password` varchar(255) NOT NULL,
  PRIMARY KEY (`id_admin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `loker` (
  `Id_loker` int(11) NOT NULL AUTO_INCREMENT,
  `Status_loker` varchar(20) NOT NULL,
  `Nomer_loker` varchar(10) NOT NULL,
  PRIMARY KEY (`Id_loker`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `peminjam` (
  `Id_Peminjam` int(11) NOT NULL AUTO_INCREMENT,
  `Nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `Password` varchar(255) NOT NULL,
  `No_tlpn` varchar(20) NOT NULL,
  PRIMARY KEY (`Id_Peminjam`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `peminjaman` (
  `id_peminjaman` int(11) NOT NULL AUTO_INCREMENT,
  `tanggal_pengembalian` date DEFAULT NULL,
  `tanggal_peminjaman` date NOT NULL,
  `Status_Peminjaman` varchar(20) NOT NULL,
  `id_admin` int(11) NOT NULL,
  `Id_loker` int(11) NOT NULL,
  `Id_Peminjam` int(11) NOT NULL,
  PRIMARY KEY (`id_peminjaman`),
  KEY `id_admin` (`id_admin`),
  KEY `Id_loker` (`Id_loker`),
  KEY `Id_Peminjam` (`Id_Peminjam`),
  CONSTRAINT `peminjaman_ibfk_1` FOREIGN KEY (`id_admin`) REFERENCES `admin` (`id_admin`),
  CONSTRAINT `peminjaman_ibfk_2` FOREIGN KEY (`Id_loker`) REFERENCES `loker` (`Id_loker`),
  CONSTRAINT `peminjaman_ibfk_3` FOREIGN KEY (`Id_Peminjam`) REFERENCES `peminjam` (`Id_Peminjam`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ---------------------------------------------------------
-- DATA
-- Password semua akun: admin123 (admin) dan peminjam123 (peminjam),
-- disimpan sebagai SHA-256
-- ---------------------------------------------------------

INSERT INTO `admin` (`id_admin`, `Nama_admin`, `No_tlpn`, `Email`, `Password`) VALUES
(1, 'Budi Santoso',   '081234567801', 'budi.santoso@loker.com',   SHA2('admin123', 256)),
(2, 'Siti Rahmawati', '081234567802', 'siti.rahmawati@loker.com', SHA2('admin123', 256)),
(3, 'Andi Prasetyo',  '081234567803', 'andi.prasetyo@loker.com',  SHA2('admin123', 256));

INSERT INTO `loker` (`Id_loker`, `Status_loker`, `Nomer_loker`) VALUES
(1,  'Tersedia', 'A01'),
(2,  'Tersedia', 'A02'),
(3,  'Tersedia', 'A03'),
(4,  'Dipinjam', 'A04'),
(5,  'Dipinjam', 'A05'),
(6,  'Dipinjam', 'B01'),
(7,  'Diperbaiki', 'B02'),
(8,  'Tersedia', 'B03'),
(9,  'Tersedia', 'B04'),
(10, 'Tersedia', 'B05');

INSERT INTO `peminjam` (`Id_Peminjam`, `Nama`, `email`, `Password`, `No_tlpn`) VALUES
(1, 'Rina Wulandari', 'rina.wulandari@gmail.com', SHA2('peminjam123', 256), '085712345601'),
(2, 'Dimas Saputra',  'dimas.saputra@gmail.com',  SHA2('peminjam123', 256), '085712345602'),
(3, 'Nur Aisyah',     'nur.aisyah@gmail.com',     SHA2('peminjam123', 256), '085712345603'),
(4, 'Fajar Nugroho',  'fajar.nugroho@gmail.com',  SHA2('peminjam123', 256), '085712345604'),
(5, 'Lestari Dewi',   'lestari.dewi@gmail.com',   SHA2('peminjam123', 256), '085712345605');

INSERT INTO `peminjaman` (`id_peminjaman`, `tanggal_pengembalian`, `tanggal_peminjaman`, `Status_Peminjaman`, `id_admin`, `Id_loker`, `Id_Peminjam`) VALUES
(1, '2026-11-10', '2026-11-03', 'Dikembalikan', 1, 1, 1),
(2, '2026-11-12', '2026-11-05', 'Dikembalikan', 2, 2, 2),
(3, '2026-11-17', '2026-11-10', 'Dikembalikan', 1, 3, 3),
(4, NULL,         '2026-11-18', 'Dipinjam',     2, 4, 4),
(5, NULL,         '2026-11-20', 'Dipinjam',     1, 5, 5),
(6, NULL,         '2026-11-21', 'Dipinjam',     3, 6, 1);
