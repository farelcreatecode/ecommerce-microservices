<?php
/**
 * Controller Service Katalog Produk.
 * Menangani validasi input dan 5 endpoint CRUD produk.
 */

require_once __DIR__ . '/../models/ProdukModel.php';
require_once __DIR__ . '/../helpers/Response.php';

class ProdukController
{
    private ProdukModel $model;

    public function __construct()
    {
        $this->model = new ProdukModel();
    }

    /**
     * 1. GET /produk
     */
    public function index(): void
    {
        $kategori = isset($_GET['kategori']) ? trim((string)$_GET['kategori']) : null;
        $search = isset($_GET['search']) ? trim((string)$_GET['search']) : null;

        $products = $this->model->findAll($kategori, $search);
        Response::success(200, 'Daftar produk berhasil diambil.', $products);
    }

    /**
     * 2. POST /produk
     */
    public function store(): void
    {
        $input = Response::getJsonInput();
        if ($input === null) {
            Response::error(400, 'Request body harus berupa JSON yang valid.');
            return;
        }

        $errors = $this->validateCreate($input);
        if (!empty($errors)) {
            Response::error(400, 'Validasi data produk gagal.', $errors);
            return;
        }

        $created = $this->model->create([
            'nama_produk' => trim((string)$input['nama_produk']),
            'deskripsi' => isset($input['deskripsi']) ? trim((string)$input['deskripsi']) : null,
            'harga' => (float)$input['harga'],
            'stok' => (int)$input['stok'],
            'kategori' => trim((string)$input['kategori']),
        ]);

        Response::success(201, 'Produk berhasil ditambahkan.', $created);
    }

    /**
     * 3. GET /produk/{id}
     */
    public function show(int $id): void
    {
        $product = $this->model->findById($id);
        if ($product === null) {
            Response::error(404, "Produk dengan ID {$id} tidak ditemukan.");
            return;
        }

        Response::success(200, 'Detail produk berhasil diambil.', $product);
    }

    /**
     * 4. PUT /produk/{id}
     */
    public function update(int $id): void
    {
        $existing = $this->model->findById($id);
        if ($existing === null) {
            Response::error(404, "Produk dengan ID {$id} tidak ditemukan.");
            return;
        }

        $input = Response::getJsonInput();
        if ($input === null) {
            Response::error(400, 'Request body harus berupa JSON yang valid.');
            return;
        }

        $errors = $this->validateUpdate($input);
        if (!empty($errors)) {
            Response::error(400, 'Validasi pembaruan produk gagal.', $errors);
            return;
        }

        $payload = [];
        if (isset($input['nama_produk'])) {
            $payload['nama_produk'] = trim((string)$input['nama_produk']);
        }
        if (array_key_exists('deskripsi', $input)) {
            $payload['deskripsi'] = $input['deskripsi'] !== null ? trim((string)$input['deskripsi']) : null;
        }
        if (isset($input['harga'])) {
            $payload['harga'] = (float)$input['harga'];
        }
        if (isset($input['stok'])) {
            $payload['stok'] = (int)$input['stok'];
        }
        if (isset($input['kategori'])) {
            $payload['kategori'] = trim((string)$input['kategori']);
        }

        $updated = $this->model->update($id, $payload);
        Response::success(200, 'Produk berhasil diperbarui.', $updated);
    }

    /**
     * 5. DELETE /produk/{id}
     */
    public function destroy(int $id): void
    {
        $existing = $this->model->findById($id);
        if ($existing === null) {
            Response::error(404, "Produk dengan ID {$id} tidak ditemukan.");
            return;
        }

        $this->model->delete($id);
        Response::success(200, 'Produk berhasil dihapus.', ['id' => $id]);
    }

    private function validateCreate(array $input): array
    {
        $errors = [];

        if (!isset($input['nama_produk']) || trim((string)$input['nama_produk']) === '') {
            $errors['nama_produk'] = 'Nama produk wajib diisi.';
        }

        if (!isset($input['harga']) || !is_numeric($input['harga']) || (float)$input['harga'] <= 0) {
            $errors['harga'] = 'Harga wajib berupa angka lebih dari 0.';
        }

        if (!isset($input['stok']) || filter_var($input['stok'], FILTER_VALIDATE_INT) === false || (int)$input['stok'] < 0) {
            $errors['stok'] = 'Stok wajib berupa bilangan bulat >= 0.';
        }

        if (!isset($input['kategori']) || trim((string)$input['kategori']) === '') {
            $errors['kategori'] = 'Kategori wajib diisi.';
        }

        return $errors;
    }

    private function validateUpdate(array $input): array
    {
        $errors = [];

        if (isset($input['nama_produk']) && trim((string)$input['nama_produk']) === '') {
            $errors['nama_produk'] = 'Nama produk tidak boleh kosong.';
        }

        if (isset($input['harga']) && (!is_numeric($input['harga']) || (float)$input['harga'] <= 0)) {
            $errors['harga'] = 'Harga harus berupa angka lebih dari 0.';
        }

        if (isset($input['stok']) && (filter_var($input['stok'], FILTER_VALIDATE_INT) === false || (int)$input['stok'] < 0)) {
            $errors['stok'] = 'Stok harus berupa bilangan bulat >= 0.';
        }

        if (isset($input['kategori']) && trim((string)$input['kategori']) === '') {
            $errors['kategori'] = 'Kategori tidak boleh kosong.';
        }

        if (empty($input)) {
            $errors['body'] = 'Minimal satu field harus dikirim untuk pembaruan.';
        }

        return $errors;
    }
}
