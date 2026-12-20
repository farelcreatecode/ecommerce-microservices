<?php
/**
 * Controller Service Pembayaran.
 * Seluruh 5 endpoint terproteksi JWT Authentication.
 * Endpoint POST /pembayaran memverifikasi data pesanan ke Service Pesanan melalui HTTP REST API.
 */

require_once __DIR__ . '/../models/PembayaranModel.php';
require_once __DIR__ . '/../helpers/Response.php';
require_once __DIR__ . '/../helpers/HttpClient.php';
require_once __DIR__ . '/../helpers/JwtHelper.php';

class PembayaranController
{
    private PembayaranModel $model;
    private Observability $obs;
    private const ALLOWED_STATUS = ['pending', 'lunas', 'gagal', 'dibatalkan'];

    public function __construct(Observability $obs)
    {
        $this->model = new PembayaranModel();
        $this->obs = $obs;
    }

    /**
     * 1. GET /pembayaran (Memerlukan JWT valid)
     */
    public function index(): void
    {
        $claims = JwtHelper::requireAuth();
        if ($claims === null) {
            return;
        }

        $payments = $this->model->findAll();
        Response::success(200, 'Daftar pembayaran berhasil diambil.', $payments);
    }

    /**
     * 2. POST /pembayaran (Memerlukan JWT valid & memeriksa pesanan ke Service Pesanan)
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

        $errors = [];
        $pesananId = isset($input['pesanan_id']) ? filter_var($input['pesanan_id'], FILTER_VALIDATE_INT) : false;
        if ($pesananId === false || $pesananId <= 0) {
            $errors['pesanan_id'] = 'pesanan_id wajib berupa bilangan bulat > 0.';
        }

        if (empty($input['metode_pembayaran']) || trim((string)$input['metode_pembayaran']) === '') {
            $errors['metode_pembayaran'] = 'metode_pembayaran wajib diisi.';
        }

        if (isset($input['jumlah_pembayaran']) && (!is_numeric($input['jumlah_pembayaran']) || (float)$input['jumlah_pembayaran'] <= 0)) {
            $errors['jumlah_pembayaran'] = 'jumlah_pembayaran harus berupa angka lebih dari 0.';
        }

        if (!empty($errors)) {
            Response::error(400, 'Validasi data pembayaran gagal.', $errors);
            return;
        }

        // Memeriksa pesanan melalui Service Pesanan via HTTP REST API
        $pesananUrl = rtrim((string)envValue('SERVICE_PESANAN_URL', 'http://localhost:8002'), '/');
        $timeout = (int)envValue('HTTP_TIMEOUT', '5');
        $bearerToken = JwtHelper::extractBearerToken();

        $res = HttpClient::request(
            'GET',
            "{$pesananUrl}/pesanan/{$pesananId}",
            null,
            ['Authorization: Bearer ' . $bearerToken],
            $this->obs,
            $timeout
        );

        if ($res['status_code'] === 503) {
            Response::error(503, 'Service Pesanan tidak tersedia saat memverifikasi pesanan.', $res['error']);
            return;
        }

        if ($res['status_code'] === 404 || empty($res['json']['data'])) {
            Response::error(404, "Pesanan dengan ID {$pesananId} tidak ditemukan di Service Pesanan.");
            return;
        }

        if ($res['status_code'] === 401) {
            Response::error(401, 'Token JWT ditolak oleh Service Pesanan.');
            return;
        }

        if (!$res['ok']) {
            Response::error(502, 'Gagal mengambil data pesanan dari Service Pesanan.');
            return;
        }

        $pesanan = $res['json']['data'];
        $jumlahPembayaran = isset($input['jumlah_pembayaran'])
            ? (float)$input['jumlah_pembayaran']
            : (float)$pesanan['total_harga'];

        $statusPembayaran = 'pending';
        if (isset($input['status_pembayaran'])) {
            $candidate = strtolower(trim((string)$input['status_pembayaran']));
            if (!in_array($candidate, self::ALLOWED_STATUS, true)) {
                Response::error(400, 'status_pembayaran tidak valid.', [
                    'status_pembayaran' => 'Harus salah satu dari: ' . implode(', ', self::ALLOWED_STATUS)
                ]);
                return;
            }
            $statusPembayaran = $candidate;
        }

        $created = $this->model->create([
            'pesanan_id' => $pesananId,
            'jumlah_pembayaran' => $jumlahPembayaran,
            'metode_pembayaran' => trim((string)$input['metode_pembayaran']),
            'status_pembayaran' => $statusPembayaran,
        ]);

        Response::success(201, 'Pembayaran berhasil dibuat.', $created);
    }

    /**
     * 3. GET /pembayaran/{id} (Memerlukan JWT valid)
     */
    public function show(int $id): void
    {
        $claims = JwtHelper::requireAuth();
        if ($claims === null) {
            return;
        }

        $payment = $this->model->findById($id);
        if ($payment === null) {
            Response::error(404, "Pembayaran dengan ID {$id} tidak ditemukan.");
            return;
        }

        Response::success(200, 'Detail pembayaran berhasil diambil.', $payment);
    }

    /**
     * 4. PUT /pembayaran/{id}/status (Memerlukan JWT valid)
     */
    public function updateStatus(int $id): void
    {
        $claims = JwtHelper::requireAuth();
        if ($claims === null) {
            return;
        }

        $existing = $this->model->findById($id);
        if ($existing === null) {
            Response::error(404, "Pembayaran dengan ID {$id} tidak ditemukan.");
            return;
        }

        $input = Response::getJsonInput();
        if ($input === null || empty($input['status_pembayaran'])) {
            Response::error(400, 'Field status_pembayaran wajib dikirim dalam JSON.');
            return;
        }

        $status = strtolower(trim((string)$input['status_pembayaran']));
        if (!in_array($status, self::ALLOWED_STATUS, true)) {
            Response::error(400, 'Nilai status_pembayaran tidak valid.', [
                'status_pembayaran' => 'Harus salah satu dari: ' . implode(', ', self::ALLOWED_STATUS)
            ]);
            return;
        }

        $updated = $this->model->updateStatus($id, $status);
        Response::success(200, 'Status pembayaran berhasil diperbarui.', $updated);
    }

    /**
     * 5. DELETE /pembayaran/{id} (Memerlukan JWT valid)
     */
    public function destroy(int $id): void
    {
        $claims = JwtHelper::requireAuth();
        if ($claims === null) {
            return;
        }

        $existing = $this->model->findById($id);
        if ($existing === null) {
            Response::error(404, "Pembayaran dengan ID {$id} tidak ditemukan.");
            return;
        }

        $this->model->delete($id);
        Response::success(200, 'Pembayaran berhasil dihapus.', ['id' => $id]);
    }
}
