<?php
/**
 * Model Pesanan untuk berinteraksi dengan tabel `pesanan` dan `detail_pesanan` di `db_pesanan`.
 */

require_once __DIR__ . '/../config/database.php';

class PesananModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findAll(): array
    {
        $stmt = $this->db->query(
            'SELECT id, kode_pesanan, nama_pelanggan, total_harga, status_pesanan, created_at FROM pesanan ORDER BY id DESC'
        );
        $orders = $stmt->fetchAll();

        foreach ($orders as &$order) {
            $order = $this->castOrderTypes($order);
            $order['items'] = $this->findItemsByOrderId($order['id']);
        }

        return $orders;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, kode_pesanan, nama_pelanggan, total_harga, status_pesanan, created_at FROM pesanan WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $order = $stmt->fetch();

        if (!$order) {
            return null;
        }

        $order = $this->castOrderTypes($order);
        $order['items'] = $this->findItemsByOrderId($order['id']);
        return $order;
    }

    public function create(string $namaPelanggan, array $resolvedItems, float $totalHarga): array
    {
        $this->db->beginTransaction();

        try {
            $kodePesanan = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $stmt = $this->db->prepare(
                'INSERT INTO pesanan (kode_pesanan, nama_pelanggan, total_harga, status_pesanan)
                 VALUES (:kode_pesanan, :nama_pelanggan, :total_harga, :status_pesanan)'
            );
            $stmt->execute([
                ':kode_pesanan' => $kodePesanan,
                ':nama_pelanggan' => $namaPelanggan,
                ':total_harga' => $totalHarga,
                ':status_pesanan' => 'pending',
            ]);

            $pesananId = (int)$this->db->lastInsertId();

            $itemStmt = $this->db->prepare(
                'INSERT INTO detail_pesanan (pesanan_id, produk_id, nama_produk, harga, jumlah, subtotal)
                 VALUES (:pesanan_id, :produk_id, :nama_produk, :harga, :jumlah, :subtotal)'
            );

            foreach ($resolvedItems as $item) {
                $itemStmt->execute([
                    ':pesanan_id' => $pesananId,
                    ':produk_id' => $item['produk_id'],
                    ':nama_produk' => $item['nama_produk'],
                    ':harga' => $item['harga'],
                    ':jumlah' => $item['jumlah'],
                    ':subtotal' => $item['subtotal'],
                ]);
            }

            $this->db->commit();
            return $this->findById($pesananId);
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function update(int $id, array $data): ?array
    {
        $existing = $this->findById($id);
        if ($existing === null) {
            return null;
        }

        $stmt = $this->db->prepare(
            'UPDATE pesanan
             SET nama_pelanggan = :nama_pelanggan,
                 status_pesanan = :status_pesanan
             WHERE id = :id'
        );
        $stmt->execute([
            ':nama_pelanggan' => $data['nama_pelanggan'] ?? $existing['nama_pelanggan'],
            ':status_pesanan' => $data['status_pesanan'] ?? $existing['status_pesanan'],
            ':id' => $id,
        ]);

        return $this->findById($id);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM pesanan WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    private function findItemsByOrderId(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, pesanan_id, produk_id, nama_produk, harga, jumlah, subtotal
             FROM detail_pesanan
             WHERE pesanan_id = :pesanan_id
             ORDER BY id ASC'
        );
        $stmt->execute([':pesanan_id' => $orderId]);
        $rows = $stmt->fetchAll();

        return array_map(function ($row) {
            $row['id'] = (int)$row['id'];
            $row['pesanan_id'] = (int)$row['pesanan_id'];
            $row['produk_id'] = (int)$row['produk_id'];
            $row['harga'] = (float)$row['harga'];
            $row['jumlah'] = (int)$row['jumlah'];
            $row['subtotal'] = (float)$row['subtotal'];
            return $row;
        }, $rows);
    }

    private function castOrderTypes(array $row): array
    {
        $row['id'] = (int)$row['id'];
        $row['total_harga'] = (float)$row['total_harga'];
        return $row;
    }
}
