-- ==============================================================
-- Database: db_katalog
-- Service: Service Katalog Produk (http://localhost:8001)
-- ==============================================================

CREATE DATABASE IF NOT EXISTS `db_katalog`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `db_katalog`;

CREATE TABLE IF NOT EXISTS `produk` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_produk` VARCHAR(150) NOT NULL,
  `deskripsi` TEXT NULL,
  `harga` DECIMAL(12, 2) NOT NULL,
  `stok` INT NOT NULL DEFAULT 0,
  `kategori` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_produk_kategori` (`kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data awal (seed) untuk pengujian dan demonstrasi
INSERT INTO `produk` (`nama_produk`, `deskripsi`, `harga`, `stok`, `kategori`) VALUES
('Laptop ThinkPad X1 Carbon', 'Laptop bisnis ringan layar 14 inci RAM 16GB SSD 512GB', 18500000.00, 15, 'Elektronik'),
('Mouse Wireless Logitech MX Master 3S', 'Mouse ergonomis wireless multi-device USB-C', 1650000.00, 40, 'Aksesoris'),
('Keyboard Mechanical Keychron K2', 'Keyboard mechanical wireless Bluetooth 75% RGB', 1350000.00, 25, 'Aksesoris'),
('Monitor LG UltraWide 29 Inch', 'Monitor IPS 29 inci resolusi Full HD 2560x1080', 3450000.00, 12, 'Elektronik'),
('Headset Sony WH-1000XM5', 'Headphone wireless dengan Active Noise Cancelling', 4999000.00, 20, 'Audio');
