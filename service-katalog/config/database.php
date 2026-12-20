<?php
/**
 * Konfigurasi Koneksi Database MySQL (PDO) untuk Service Katalog Produk.
 * Menggunakan prepared statements dan mode error exception.
 */

require_once __DIR__ . '/env.php';

class Database
{
    private static ?PDO $connection = null;

    /**
     * Mengembalikan instance PDO tunggal untuk koneksi ke db_katalog.
     *
     * @throws PDOException jika koneksi gagal
     */
    public static function getConnection(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        $host = envValue('DB_HOST', '127.0.0.1');
        $port = envValue('DB_PORT', '3306');
        $dbName = envValue('DB_KATALOG_NAME', 'db_katalog');
        $username = envValue('DB_USERNAME', 'root');
        $password = envValue('DB_PASSWORD', '');

        $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4";

        self::$connection = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        return self::$connection;
    }
}
