-- ==============================================================
-- Database: db_pesanan
-- Service: Service Pesanan (http://localhost:8002)
-- Catatan: Tidak boleh ada tabel produk di database ini.
--          Data produk diambil melalui REST API Service Katalog.
-- ==============================================================

CREATE DATABASE IF NOT EXISTS `db_pesanan`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `db_pesanan`;

CREATE TABLE IF NOT EXISTS `pesanan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_pesanan` VARCHAR(50) NOT NULL,
  `nama_pelanggan` VARCHAR(150) NOT NULL,
  `total_harga` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
  `status_pesanan` ENUM('pending', 'diproses', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_kode_pesanan` (`kode_pesanan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `detail_pesanan` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pesanan_id` INT UNSIGNED NOT NULL,
  `produk_id` INT UNSIGNED NOT NULL,
  `nama_produk` VARCHAR(150) NOT NULL,
  `harga` DECIMAL(12, 2) NOT NULL,
  `jumlah` INT NOT NULL,
  `subtotal` DECIMAL(12, 2) NOT NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_detail_pesanan_id` (`pesanan_id`),
  CONSTRAINT `fk_detail_pesanan`
    FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data awal (seed) agar pengujian GET/POST pembayaran langsung konsisten
INSERT INTO `pesanan` (`kode_pesanan`, `nama_pelanggan`, `total_harga`, `status_pesanan`) VALUES
('ORD-2026-0001', 'Budi Santoso', 3300000.00, 'pending'),
('ORD-2026-0002', 'Siti Aminah', 18500000.00, 'diproses');

INSERT INTO `detail_pesanan` (`pesanan_id`, `produk_id`, `nama_produk`, `harga`, `jumlah`, `subtotal`) VALUES
(1, 2, 'Mouse Wireless Logitech MX Master 3S', 1650000.00, 2, 3300000.00),
(2, 1, 'Laptop ThinkPad X1 Carbon', 18500000.00, 1, 18500000.00);
