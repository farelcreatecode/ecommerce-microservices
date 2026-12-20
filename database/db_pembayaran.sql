-- ==============================================================
-- Database: db_pembayaran
-- Service: Service Pembayaran (http://localhost:8003)
-- Catatan: Tidak boleh ada tabel pesanan di database ini.
--          Data pesanan diverifikasi melalui REST API Service Pesanan.
-- ==============================================================

CREATE DATABASE IF NOT EXISTS `db_pembayaran`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `db_pembayaran`;

CREATE TABLE IF NOT EXISTS `pembayaran` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_pembayaran` VARCHAR(50) NOT NULL,
  `pesanan_id` INT UNSIGNED NOT NULL,
  `jumlah_pembayaran` DECIMAL(12, 2) NOT NULL,
  `metode_pembayaran` VARCHAR(50) NOT NULL,
  `status_pembayaran` ENUM('pending', 'lunas', 'gagal', 'dibatalkan') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_kode_pembayaran` (`kode_pembayaran`),
  INDEX `idx_pembayaran_pesanan_id` (`pesanan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data awal (seed) untuk demonstrasi dan uji integrasi PUT /pembayaran/{id}/status
INSERT INTO `pembayaran` (`kode_pembayaran`, `pesanan_id`, `jumlah_pembayaran`, `metode_pembayaran`, `status_pembayaran`) VALUES
('PAY-2026-0001', 2, 18500000.00, 'Transfer Bank BCA', 'lunas');
