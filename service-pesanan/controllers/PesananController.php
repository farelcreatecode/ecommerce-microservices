<?php
/**
 * Controller Service Pesanan.
 * Melakukan verifikasi produk ke Service Katalog melalui HTTP REST API
 * dan menerapkan JWT Authentication pada endpoint terproteksi.
 */

require_once __DIR__ . '/../models/PesananModel.php';
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/HttpClient.php';
require_once __DIR__ . '/../helpers/JwtHelper.php';

class PesananController
{
    private PesananModel $model;
    private Observability $obs;
    private const ALLOWED_STATUS = ['pending', 'diproses', 'selesai', 'dibatalkan'];

    public function __construct(Observability $obs)
    {
        $this->model = new PesananModel();
        $this->obs = $obs;
    }

    /**
     * 1. GET /pesanan
     */
    public function index(): void
    {
        $orders = $this->model->findAll();
        Response::success(200, 'Daftar pesanan berhasil diambil.', $orders);
    }

    /**
     * 2. POST /pesanan (Memerlukan JWT valid & memeriksa produk ke Service Katalog)
     */
    public function store(): void
    {
        $claims = JwtHelper::requireAuth();
        if ($claims === null) {
            return;
        }

        $input = Response::getJsonInput();
        if ($input === null) {
            Response::error(400, 'Request body harus berupa JSON yang valid.');
            return;
        }

        if (empty($input['nama_pelanggan']) || trim((string)$input['nama_pelanggan']) === '') {
            Response::error(400, 'Validasi pesanan gagal.', ['nama_pelanggan' => 'Nama pelanggan wajib diisi.']);
            return;
        }

        // Normalisasi format items (mendukung array items atau produk_id tunggal)
        $rawItems = $input['items'] ?? null;
        if ($rawItems === null && isset($input['produk_id'], $input['jumlah'])) {
            $rawItems = [['produk_id' => $input['produk_id'], 'jumlah' => $input['jumlah']]];
        }

        if (!is_array($rawItems) || count($rawItems) === 0) {
            Response::error(400, 'Validasi pesanan gagal.', ['items' => 'Daftar item produk wajib diisi minimal 1 item.']);
            return;
        }

        $katalogUrl = rtrim((string)envValue('SERVICE_KATALOG_URL', 'http://localhost:8001'), '/');
        $timeout = (int)envValue('HTTP_TIMEOUT', '5');

        $resolvedItems = [];
        $totalHarga = 0.0;

        foreach ($rawItems as $idx => $item) {
            $produkId = isset($item['produk_id']) ? filter_var($item['produk_id'], FILTER_VALIDATE_INT) : false;
            $jumlah = isset($item['jumlah']) ? filter_var($item['jumlah'], FILTER_VALIDATE_INT) : false;

            if ($produkId === false || $produkId <= 0 || $jumlah === false || $jumlah <= 0) {
                Response::error(400, 'Validasi item pesanan gagal.', [
                    "items.{$idx}" => 'Setiap item wajib memiliki produk_id (> 0) dan jumlah (> 0).'
                ]);
                return;
            }

            // Komunikasi antar-service melalui HTTP API ke Service Katalog Produk
            $res = HttpClient::request(
                'GET',
                "{$katalogUrl}/produk/{$produkId}",
                null,
                [],
                $this->obs,
                $timeout
            );

            if ($res['status_code'] === 503) {
                Response::error(503, 'Service Katalog Produk tidak tersedia saat memverifikasi produk.', $res['error']);
                return;
            }

            if ($res['status_code'] === 404 || empty($res['json']['data'])) {
                Response::error(404, "Produk dengan ID {$produkId} tidak ditemukan di Service Katalog.");
                return;
            }

            if (!$res['ok']) {
                Response::error(502, 'Gagal mengambil data produk dari Service Katalog.');
                return;
            }

            $produk = $res['json']['data'];
            if ((int)$produk['stok'] < $jumlah) {
                Response::error(400, "Stok produk '{$produk['nama_produk']}' tidak mencukupi (tersedia: {$produk['stok']}).");
                return;
            }

            $harga = (float)$produk['harga'];
            $subtotal = $harga * $jumlah;
            $totalHarga += $subtotal;

            $resolvedItems[] = [
                'produk_id' => (int)$produk['id'],
                'nama_produk' => (string)$produk['nama_produk'],
                'harga' => $harga,
                'jumlah' => (int)$jumlah,
                'subtotal' => $subtotal,
            ];
        }

        $created = $this->model->create(
            trim((string)$input['nama_pelanggan']),
            $resolvedItems,
            $totalHarga
        );

        Response::success(201, 'Pesanan berhasil dibuat.', $created);
    }

    /**
     * 3. GET /pesanan/{id} (Memerlukan JWT valid)
     */
    public function show(int $id): void
    {
        $claims = JwtHelper::requireAuth();
        if ($claims === null) {
            return;
        }

        $order = $this->model->findById($id);
        if ($order === null) {
            Response::error(404, "Pesanan dengan ID {$id} tidak ditemukan.");
            return;
        }

        Response::success(200, 'Detail pesanan berhasil diambil.', $order);
    }

    /**
     * 4. PUT /pesanan/{id} (Memerlukan JWT valid)
     */
    public function update(int $id): void
    {
        $claims = JwtHelper::requireAuth();
        if ($claims === null) {
            return;
        }

        $existing = $this->model->findById($id);
        if ($existing === null) {
            Response::error(404, "Pesanan dengan ID {$id} tidak ditemukan.");
            return;
        }

        $input = Response::getJsonInput();
        if ($input === null || empty($input)) {
            Response::error(400, 'Request body harus berupa JSON yang valid.');
            return;
        }

        $errors = [];
        $payload = [];

        if (isset($input['nama_pelanggan'])) {
            $nama = trim((string)$input['nama_pelanggan']);
            if ($nama === '') {
                $errors['nama_pelanggan'] = 'Nama pelanggan tidak boleh kosong.';
            } else {
                $payload['nama_pelanggan'] = $nama;
            }
        }

        if (isset($input['status_pesanan'])) {
            $status = strtolower(trim((string)$input['status_pesanan']));
            if (!in_array($status, self::ALLOWED_STATUS, true)) {
                $errors['status_pesanan'] = 'Status pesanan harus salah satu dari: ' . implode(', ', self::ALLOWED_STATUS);
            } else {
                $payload['status_pesanan'] = $status;
            }
        }

        if (!empty($errors)) {
            Response::error(400, 'Validasi pembaruan pesanan gagal.', $errors);
            return;
        }

        if (empty($payload)) {
            Response::error(400, 'Minimal field nama_pelanggan atau status_pesanan harus dikirim.');
            return;
        }

        $updated = $this->model->update($id, $payload);
        Response::success(200, 'Pesanan berhasil diperbarui.', $updated);
    }

    /**
     * 5. DELETE /pesanan/{id} (Memerlukan JWT valid)
     */
    public function destroy(int $id): void
    {
        $claims = JwtHelper::requireAuth();
        if ($claims === null) {
            return;
        }

        $existing = $this->model->findById($id);
        if ($existing === null) {
            Response::error(404, "Pesanan dengan ID {$id} tidak ditemukan.");
            return;
        }

        $this->model->delete($id);
        Response::success(200, 'Pesanan berhasil dihapus.', ['id' => $id]);
    }
}
