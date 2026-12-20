<?php
/**
 * Helper JWT Generator untuk API Gateway (Endpoint /auth/token untuk pengujian & dashboard).
 */

class JwtHelper
{
    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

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
}
