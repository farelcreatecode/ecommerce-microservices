<?php
/**
 * Model Produk untuk berinteraksi dengan tabel `produk` di `db_katalog`.
 * Seluruh query menggunakan PDO Prepared Statements.
 */

require_once __DIR__ . '/../config/database.php';

class ProdukModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findAll(?string $kategori = null, ?string $search = null): array
    {
        $sql = 'SELECT id, nama_produk, deskripsi, harga, stok, kategori, created_at, updated_at FROM produk WHERE 1=1';
        $params = [];

        if ($kategori !== null && $kategori !== '') {
            $sql .= ' AND kategori = :kategori';
            $params[':kategori'] = $kategori;
        }

        if ($search !== null && $search !== '') {
            $sql .= ' AND (nama_produk LIKE :search OR deskripsi LIKE :search2)';
            $params[':search'] = '%' . $search . '%';
            $params[':search2'] = '%' . $search . '%';
        }

        $sql .= ' ORDER BY id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return array_map([$this, 'castTypes'], $rows);
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nama_produk, deskripsi, harga, stok, kategori, created_at, updated_at FROM produk WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->castTypes($row) : null;
    }

    public function create(array $data): array
    {
        $stmt = $this->db->prepare(
            'INSERT INTO produk (nama_produk, deskripsi, harga, stok, kategori)
             VALUES (:nama_produk, :deskripsi, :harga, :stok, :kategori)'
        );
        $stmt->execute([
            ':nama_produk' => $data['nama_produk'],
            ':deskripsi' => $data['deskripsi'],
            ':harga' => $data['harga'],
            ':stok' => $data['stok'],
            ':kategori' => $data['kategori'],
        ]);

        $newId = (int)$this->db->lastInsertId();
        return $this->findById($newId);
    }

    public function update(int $id, array $data): ?array
    {
        $existing = $this->findById($id);
        if ($existing === null) {
            return null;
        }

        $stmt = $this->db->prepare(
            'UPDATE produk
             SET nama_produk = :nama_produk,
                 deskripsi = :deskripsi,
                 harga = :harga,
                 stok = :stok,
                 kategori = :kategori
             WHERE id = :id'
        );
        $stmt->execute([
            ':nama_produk' => $data['nama_produk'] ?? $existing['nama_produk'],
            ':deskripsi' => array_key_exists('deskripsi', $data) ? $data['deskripsi'] : $existing['deskripsi'],
            ':harga' => $data['harga'] ?? $existing['harga'],
            ':stok' => $data['stok'] ?? $existing['stok'],
            ':kategori' => $data['kategori'] ?? $existing['kategori'],
            ':id' => $id,
        ]);

        return $this->findById($id);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM produk WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    private function castTypes(array $row): array
    {
        $row['id'] = (int)$row['id'];
        $row['harga'] = (float)$row['harga'];
        $row['stok'] = (int)$row['stok'];
        return $row;
    }
}
