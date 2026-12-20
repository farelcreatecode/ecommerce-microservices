<?php
/**
 * Model Pembayaran untuk berinteraksi dengan tabel `pembayaran` di `db_pembayaran`.
 */

require_once __DIR__ . '/../config/database.php';

class PembayaranModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findAll(): array
    {
        $stmt = $this->db->query(
            'SELECT id, kode_pembayaran, pesanan_id, jumlah_pembayaran, metode_pembayaran, status_pembayaran, created_at, updated_at
             FROM pembayaran
             ORDER BY id DESC'
        );
        return array_map([$this, 'castTypes'], $stmt->fetchAll());
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, kode_pembayaran, pesanan_id, jumlah_pembayaran, metode_pembayaran, status_pembayaran, created_at, updated_at
             FROM pembayaran
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->castTypes($row) : null;
    }

    public function create(array $data): array
    {
        $kodePembayaran = 'PAY-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        $stmt = $this->db->prepare(
            'INSERT INTO pembayaran (kode_pembayaran, pesanan_id, jumlah_pembayaran, metode_pembayaran, status_pembayaran)
             VALUES (:kode_pembayaran, :pesanan_id, :jumlah_pembayaran, :metode_pembayaran, :status_pembayaran)'
        );
        $stmt->execute([
            ':kode_pembayaran' => $kodePembayaran,
            ':pesanan_id' => $data['pesanan_id'],
            ':jumlah_pembayaran' => $data['jumlah_pembayaran'],
            ':metode_pembayaran' => $data['metode_pembayaran'],
            ':status_pembayaran' => $data['status_pembayaran'] ?? 'pending',
        ]);

        $newId = (int)$this->db->lastInsertId();
        return $this->findById($newId);
    }

    public function updateStatus(int $id, string $status): ?array
    {
        $stmt = $this->db->prepare(
            'UPDATE pembayaran SET status_pembayaran = :status_pembayaran WHERE id = :id'
        );
        $stmt->execute([
            ':status_pembayaran' => $status,
            ':id' => $id,
        ]);

        return $this->findById($id);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM pembayaran WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    private function castTypes(array $row): array
    {
        $row['id'] = (int)$row['id'];
        $row['pesanan_id'] = (int)$row['pesanan_id'];
        $row['jumlah_pembayaran'] = (float)$row['jumlah_pembayaran'];
        return $row;
    }
}
