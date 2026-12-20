# Proyek Rancangan Kontrak REST API dan API Gateway untuk 3 Service

Sistem e-commerce sederhana berbasis **Microservices Architecture** yang dibangun menggunakan **PHP Native** tanpa framework. Proyek ini dirancang sebagai tugas akademik untuk menerapkan konsep **REST API**, **API Gateway**, **JWT Authentication (HS256)**, **OpenAPI 3.0**, **Integration Testing (Postman)**, dan **Observability (Prometheus, Grafana, dan Distributed Tracing)**.

---

## 1. Deskripsi Proyek

Aplikasi ini memisahkan domain e-commerce menjadi tiga microservice independen dengan database masing-masing dan satu **API Gateway** sebagai satu-satunya pintu masuk permintaan client:

1. **API Gateway (`http://localhost:8000`)**: Menerima seluruh request client, meneruskan method/header/query/body ke service tujuan, menangani service yang tidak tersedia (`503 Service Unavailable`), menambahkan `X-Request-Id` dan `X-Trace-Id`, serta menyediakan Dashboard & Swagger UI.
2. **Service Katalog Produk (`http://localhost:8001`)**: Mengelola data produk pada database `db_katalog` (5 endpoint).
3. **Service Pesanan (`http://localhost:8002`)**: Mengelola pesanan dan detail pesanan pada database `db_pesanan` (5 endpoint). Memverifikasi informasi produk ke Service Katalog melalui HTTP REST API dan menerapkan JWT Authentication.
4. **Service Pembayaran (`http://localhost:8003`)**: Mengelola pembayaran pada database `db_pembayaran` (5 endpoint). Memverifikasi informasi pesanan ke Service Pesanan melalui HTTP REST API dan menerapkan JWT Authentication pada seluruh endpoint.

---

## 2. Teknologi yang Digunakan

- **Bahasa Backend**: PHP 8.1+ Native (tanpa framework) dengan ekstensi `pdo_mysql`, `curl`, `json`, `openssl`
- **Server Pengembangan**: PHP Built-in Development Server
- **Database**: MySQL 8.0+ (via Laragon) dengan PDO & Prepared Statements
- **Autentikasi**: JSON Web Token (JWT) HS256 menggunakan `hash_hmac` & `hash_equals`
- **Dokumentasi API**: OpenAPI 3.0.3 (`documentation/openapi.yaml`) & Swagger UI
- **Pengujian Integrasi**: Postman Collection v2.1 (8 skenario wajib)
- **Observability**: Prometheus (`/metrics`), Grafana Dashboard, dan W3C `traceparent` Distributed Tracing
- **Frontend Dashboard**: HTML5, CSS3, Bootstrap 5, dan JavaScript Native

---

## 3. Arsitektur Sistem

```text
                       +-----------------------+
                       |   Client / Postman /  |
                       |   Dashboard / Swagger |
                       +-----------+-----------+
                                   |
                                   v  HTTP (:8000)
                       +-----------------------+
                       |      API Gateway      |
                       | http://localhost:8000 |
                       +--+--------+--------+--+
                          |        |        |
         +----------------+        |        +----------------+
         | HTTP (:8001)            | HTTP (:8002)            | HTTP (:8003)
         v                         v                         v
+-----------------+       +-----------------+       +--------------------+
| Service Katalog |<------+ Service Pesanan |<------+ Service Pembayaran |
|    (:8001)      | HTTP  |    (:8002)      | HTTP  |      (:8003)       |
+--------+--------+       +--------+--------+       +---------+----------+
         |                         |                          |
         v                         v                          v
  [(db_katalog)]            [(db_pesanan)]            [(db_pembayaran)]
```

**Aturan Isolasi Data:**
- Setiap service hanya mengakses databasenya sendiri.
- Tidak ada tabel `produk` di `db_pesanan` dan tidak ada tabel `pesanan` di `db_pembayaran`.
- Seluruh komunikasi antar-service wajib melalui HTTP REST API dengan propagasi `traceparent` / `X-Trace-Id`.

---

## 4. Struktur Folder

```text
ecommerce-microservices/
├── api-gateway/
│   ├── index.php
│   ├── routes.php
│   ├── config/
│   │   ├── env.php
│   │   └── services.php
│   └── helpers/
│       ├── GatewayProxy.php
│       ├── JwtHelper.php
│       └── Observability.php
├── service-katalog/
│   ├── index.php
│   ├── routes.php
│   ├── config/
│   ├── controllers/
│   ├── models/
│   └── helpers/
├── service-pesanan/
│   ├── index.php
│   ├── routes.php
│   ├── config/
│   ├── controllers/
│   ├── models/
│   └── helpers/
├── service-pembayaran/
│   ├── index.php
│   ├── routes.php
│   ├── config/
│   ├── controllers/
│   ├── models/
│   └── helpers/
├── dashboard/
│   ├── index.html
│   └── app.js
├── documentation/
│   ├── openapi.yaml
│   └── index.html
├── database/
│   ├── db_katalog.sql
│   ├── db_pesanan.sql
│   └── db_pembayaran.sql
├── postman/
│   └── ecommerce-microservices.json
├── monitoring/
│   ├── prometheus.yml
│   ├── prometheus.docker.yml
│   ├── docker-compose.yml
│   └── grafana/
├── scripts/
│   ├── generate-jwt.php
│   ├── start-all.ps1
│   └── stop-all.ps1
├── .env.example
├── .gitignore
└── README.md
```

---

## 5. Persyaratan Instalasi (Windows + VS Code + Laragon)

1. **Laragon** (sudah mencakup PHP 8.1+ dan MySQL 8.0+).
2. Pastikan `php` dan `mysql` sudah terdaftar pada PATH Windows (di Laragon: *Menu -> Tools -> Path -> Add Laragon to Path*, atau jalankan melalui **Laragon Terminal** / **VS Code Integrated Terminal**).
3. Pastikan ekstensi PHP `pdo_mysql`, `curl`, `openssl`, dan `json` aktif di `php.ini`.
4. **Postman** (untuk menjalankan 8 skenario integration test).
5. *(Opsional untuk visualisasi grafik)* **Prometheus** & **Grafana** (dapat dijalankan via Docker Desktop atau binary Windows).

Verifikasi PHP dan MySQL di terminal PowerShell VS Code:
```powershell
php -v
mysql --version
```

---

## 6. Cara Membuat Database

Jalankan layanan **MySQL** dari Laragon (*Start All*), lalu impor ketiga file SQL berikut melalui terminal PowerShell di dalam folder `ecommerce-microservices`:

```powershell
Get-Content .\database\db_katalog.sql | mysql -u root
Get-Content .\database\db_pesanan.sql | mysql -u root
Get-Content .\database\db_pembayaran.sql | mysql -u root
```

Verifikasi bahwa ketiga database berhasil dibuat:
```powershell
mysql -u root -e "SHOW DATABASES LIKE 'db_%';"
```

---

## 7. Konfigurasi Environment

Salin `.env.example` menjadi `.env`:
```powershell
Copy-Item .env.example .env
```

Isi utama `.env`:
- `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD` (default Laragon: `127.0.0.1`, `3306`, `root`, password kosong)
- `DB_KATALOG_NAME=db_katalog`
- `DB_PESANAN_NAME=db_pesanan`
- `DB_PEMBAYARAN_NAME=db_pembayaran`
- `JWT_SECRET` (secret key HS256 untuk penandatanganan & verifikasi JWT di setiap service terproteksi)

> **Penting:** File `.env` sudah masuk dalam `.gitignore` sehingga secret key tidak ikut tersimpan ke repository Git.

---

## 8. Cara Menjalankan Keempat Server PHP

### Opsi A: Membuka 4 Terminal Terpisah di VS Code (Direkomendasikan saat demo/pengujian)

Buka 4 tab terminal PowerShell di VS Code pada folder `ecommerce-microservices`, lalu jalankan masing-masing perintah:

**Terminal 1 — Service Katalog Produk (port 8001):**
```powershell
php -S localhost:8001 -t .\service-katalog .\service-katalog\index.php
```

**Terminal 2 — Service Pesanan (port 8002):**
```powershell
php -S localhost:8002 -t .\service-pesanan .\service-pesanan\index.php
```

**Terminal 3 — Service Pembayaran (port 8003):**
```powershell
php -S localhost:8003 -t .\service-pembayaran .\service-pembayaran\index.php
```

**Terminal 4 — API Gateway (port 8000):**
```powershell
php -S localhost:8000 -t .\api-gateway .\api-gateway\index.php
```

### Opsi B: Menjalankan Semua Sekaligus dengan Script PowerShell

```powershell
.\scripts\start-all.ps1
```
Untuk menghentikan semua server:
```powershell
.\scripts\stop-all.ps1
```

Setelah keempat server berjalan, buka Dashboard di browser:
- **Dashboard E-Commerce**: `http://localhost:8000`

---

## 9. Cara Menguji Endpoint Melalui Postman

1. Buka aplikasi **Postman**.
2. Klik **Import** -> pilih file `postman/ecommerce-microservices.json`.
3. Pastikan keempat server PHP sudah berjalan pada port `8000`, `8001`, `8002`, dan `8003`.
4. Klik kanan pada koleksi **E-Commerce Microservices - 8 Integration Tests** -> pilih **Run collection**.
5. Jalankan seluruh **8 skenario wajib** secara berurutan:
   1. `GET /produk` melalui gateway -> **200 OK**
   2. `POST /produk` dengan data valid -> **201 Created**
   3. `GET /produk/{id}` dengan ID yang tidak ada -> **404 Not Found**
   4. `POST /pesanan` dengan token JWT valid -> **201 Created**
   5. `GET /pesanan/{id}` dengan ID yang tidak ada -> **404 Not Found**
   6. `POST /pembayaran` dengan token JWT valid -> **201 Created**
   7. `PUT /pembayaran/{id}/status` dengan token JWT kedaluwarsa -> **401 Unauthorized**
   8. `GET /pesanan/{id}` tanpa token JWT -> **401 Unauthorized**

Collection Postman ini sudah dilengkapi **Pre-request Script** berbasis `CryptoJS` untuk menghasilkan token JWT valid maupun kedaluwarsa secara otomatis sebelum setiap request dijalankan.

---

## 10. Cara Menguji JWT Authentication

Setiap service terproteksi (`service-pesanan` dan `service-pembayaran`) memverifikasi sendiri token JWT HS256 menggunakan `hash_hmac` dan `hash_equals` dengan `JWT_SECRET` dari `.env`.

### Membuat Token JWT via CLI:
```powershell
# Token valid (berlaku 1 jam)
php .\scripts\generate-jwt.php

# Token kedaluwarsa (untuk uji skenario 401)
php .\scripts\generate-jwt.php --expired
```

### Membuat Token JWT via Endpoint Gateway:
```powershell
# Token valid
Invoke-RestMethod -Uri "http://localhost:8000/auth/token" -Method POST

# Token kedaluwarsa
Invoke-RestMethod -Uri "http://localhost:8000/auth/token?expired=1" -Method POST
```

### Menguji dengan PowerShell (`Invoke-WebRequest`):
```powershell
$token = (Invoke-RestMethod -Uri "http://localhost:8000/auth/token" -Method POST).data.access_token
Invoke-RestMethod -Uri "http://localhost:8000/pesanan/1" -Headers @{ Authorization = "Bearer $token" }
```

---

## 11. Cara Membuka Swagger UI (OpenAPI 3.0)

Dokumentasi lengkap 15 endpoint REST API tersimpan di `documentation/openapi.yaml`.

1. Pastikan server API Gateway berjalan pada port `8000`.
2. Buka browser dan akses:
   `http://localhost:8000/docs`
3. Untuk menguji endpoint yang diproteksi JWT langsung dari Swagger UI:
   - Klik tombol **Generate JWT Demo** di bilah atas halaman Swagger UI (token valid akan langsung otomatis dimasukkan ke **Authorize**), atau klik tombol **Authorize** dan tempel token JWT Anda.

---

## 12. Cara Menjalankan Prometheus dan Grafana

Setiap server mengekspos endpoint `/metrics` dalam format Prometheus yang menyediakan 5 metrik utama:
1. `http_requests_total` — Total HTTP Requests
2. `http_requests_by_status_total` — HTTP Requests berdasarkan Status Code
3. `http_request_duration_seconds` — HTTP Request Duration (histogram bucket, sum, count)
4. `http_errors_total` — Jumlah HTTP Error (status >= 400)
5. `http_requests_by_service_total` — Jumlah Request berdasarkan Service dan Method

### Cek Output Mentah `/metrics`:
- Gateway: `http://localhost:8000/metrics`
- Service Katalog: `http://localhost:8001/metrics`
- Service Pesanan: `http://localhost:8002/metrics`
- Service Pembayaran: `http://localhost:8003/metrics`

### Opsi A: Menjalankan dengan Docker Desktop (Paling Praktis)
```powershell
cd .\monitoring
docker compose up -d
```
- **Prometheus UI**: `http://localhost:9090` (cek *Status -> Targets* untuk memastikan 4 target `UP`)
- **Grafana UI**: `http://localhost:3000` (login: `admin` / `admin`, dashboard **E-Commerce Microservices Observability** otomatis ter-load)

### Opsi B: Menjalankan Binary Windows Native
1. Download binary Windows untuk **Prometheus** (`prometheus.exe`) dan **Grafana** (`grafana-server.exe`).
2. Jalankan Prometheus dengan konfigurasi proyek:
   ```powershell
   prometheus.exe --config.file=".\monitoring\prometheus.yml"
   ```
3. Jalankan Grafana, tambahkan Data Source **Prometheus** (`http://localhost:9090`), lalu impor file dashboard:
   `monitoring/grafana/dashboards/ecommerce-microservices-dashboard.json`

---

## 13. Cara Melihat Distributed Tracing

Sistem menerapkan propagasi konteks tracing standar W3C (`traceparent`, `X-Trace-Id`, `X-Parent-Span-Id`, dan `X-Request-Id`) di seluruh hop HTTP:

`Client -> API Gateway (:8000) -> Service Pesanan (:8002) -> Service Katalog Produk (:8001)`

### Langkah Mengamati Trace:
1. Jalankan request `POST /pesanan` melalui Dashboard (`http://localhost:8000`), Swagger UI, atau Postman.
2. Catat nilai `X-Trace-Id` pada response header atau field `meta.trace_id` pada response JSON.
3. Buka tab **Observability & Tracing** pada Dashboard (`http://localhost:8000`), atau akses endpoint:
   `http://localhost:8000/traces`
4. Anda akan melihat ketiga span (`api-gateway`, `service-pesanan`, dan `service-katalog`) memiliki **Trace ID yang sama** dengan relasi `parent_span_id` yang terhubung berurutan beserta durasi eksekusi masing-masing service (dalam ms).
