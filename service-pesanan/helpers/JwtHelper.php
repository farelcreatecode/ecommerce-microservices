<?php
/**
 * Implementasi JWT HS256 (JSON Web Token) menggunakan fungsi kriptografi bawaan PHP.
 * Menggunakan hash_hmac('sha256', ...) dan hash_equals() untuk verifikasi signature.
 */

class JwtHelper
{
    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $data): string|false
    {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($data, '-_', '+/'), true);
    }

    /**
     * Membuat token JWT HS256 dengan claim standar sub, iat, exp.
     */
    public static function encode(array $payload, string $secret, int $expiresIn = 3600): string
    {
        $now = time();
        $header = [
            'alg' => 'HS256',
            'typ' => 'JWT',
        ];

        $claims = array_merge([
            'sub' => 'mahasiswa-ecommerce',
            'iat' => $now,
            'exp' => $now + $expiresIn,
        ], $payload);

        $headerEncoded = self::base64UrlEncode(json_encode($header));
        $payloadEncoded = self::base64UrlEncode(json_encode($claims));
        $signature = hash_hmac('sha256', "{$headerEncoded}.{$payloadEncoded}", $secret, true);
        $signatureEncoded = self::base64UrlEncode($signature);

        return "{$headerEncoded}.{$payloadEncoded}.{$signatureEncoded}";
    }

    /**
     * Memverifikasi signature dan waktu kedaluwarsa (claim exp) token JWT.
     *
     * @throws RuntimeException jika token tidak valid atau kedaluwarsa
     */
    public static function decode(string $token, string $secret): array
    {
        $parts = explode('.', trim($token));
        if (count($parts) !== 3) {
            throw new RuntimeException('Format token JWT tidak valid.');
        }

        [$headerEncoded, $payloadEncoded, $signatureEncoded] = $parts;

        $headerJson = self::base64UrlDecode($headerEncoded);
        $payloadJson = self::base64UrlDecode($payloadEncoded);
        $providedSignature = self::base64UrlDecode($signatureEncoded);

        if ($headerJson === false || $payloadJson === false || $providedSignature === false) {
            throw new RuntimeException('Encoding token JWT tidak valid.');
        }

        $header = json_decode($headerJson, true);
        $payload = json_decode($payloadJson, true);

        if (!is_array($header) || !is_array($payload)) {
            throw new RuntimeException('Struktur header atau payload JWT tidak valid.');
        }

        if (($header['alg'] ?? '') !== 'HS256') {
            throw new RuntimeException('Algoritma JWT harus HS256.');
        }

        // Verifikasi signature menggunakan hash_hmac dan hash_equals (timing-attack safe)
        $expectedSignature = hash_hmac('sha256', "{$headerEncoded}.{$payloadEncoded}", $secret, true);
        if (!hash_equals($expectedSignature, $providedSignature)) {
            throw new RuntimeException('Signature token JWT tidak valid.');
        }

        // Verifikasi claim wajib sub, iat, dan exp
        if (empty($payload['sub'])) {
            throw new RuntimeException('Claim sub tidak ditemukan pada token JWT.');
        }

        if (!isset($payload['exp']) || !is_numeric($payload['exp'])) {
            throw new RuntimeException('Claim exp tidak ditemukan pada token JWT.');
        }

        if ((int)$payload['exp'] < time()) {
            throw new RuntimeException('Token JWT sudah kedaluwarsa.');
        }

        return $payload;
    }

    /**
     * Mengambil Bearer token dari header Authorization.
     */
    public static function extractBearerToken(): ?string
    {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null;

        if ($authHeader === null && function_exists('getallheaders')) {
            foreach (getallheaders() as $key => $value) {
                if (strtolower($key) === 'authorization') {
                    $authHeader = $value;
                    break;
                }
            }
        }

        if (!$authHeader || !preg_match('/^\s*Bearer\s+(.+)\s*$/i', $authHeader, $matches)) {
            return null;
        }

        return trim($matches[1]);
    }

    /**
     * Middleware helper: wajibkan JWT valid atau hentikan dengan 401 Unauthorized.
     */
    public static function requireAuth(): ?array
    {
        $token = self::extractBearerToken();
        if ($token === null || $token === '') {
            Response::error(401, 'Token JWT tidak ditemukan. Sertakan header Authorization: Bearer <token>.');
            return null;
        }

        $secret = envValue('JWT_SECRET', '');
        if ($secret === '') {
            Response::error(500, 'Konfigurasi JWT_SECRET belum diatur.');
            return null;
        }

        try {
            return self::decode($token, $secret);
        } catch (RuntimeException $e) {
            Response::error(401, 'Autentikasi JWT gagal: ' . $e->getMessage());
            return null;
        }
    }
}
