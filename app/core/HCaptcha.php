<?php

final class HCaptcha
{
    private const VERIFY_URL = 'https://api.hcaptcha.com/siteverify';

    public static function isConfigured(): bool
    {
        return HCAPTCHA_SITE_KEY !== '' && HCAPTCHA_SECRET_KEY !== '';
    }

    public static function verify($token, string $ip): bool
    {
        if (!self::isConfigured() || !is_string($token) || $token === '' || strlen($token) > 4096) {
            return false;
        }

        $curl = curl_init(self::VERIFY_URL);
        if ($curl === false) {
            throw new RuntimeException('No se pudo iniciar la verificación de hCaptcha.');
        }

        $fields = [
            'secret' => HCAPTCHA_SECRET_KEY,
            'response' => $token,
            'sitekey' => HCAPTCHA_SITE_KEY,
        ];
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            $fields['remoteip'] = $ip;
        }

        try {
            curl_setopt_array($curl, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query($fields),
                CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_TIMEOUT => 6,
            ]);
            $response = curl_exec($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        } finally {
            curl_close($curl);
        }

        if ($response === false || $httpCode !== 200) {
            throw new RuntimeException('No se pudo consultar la verificación de hCaptcha.');
        }

        $result = json_decode($response, true);
        if (!is_array($result) || !array_key_exists('success', $result)) {
            throw new RuntimeException('hCaptcha devolvió una respuesta inválida.');
        }

        return $result['success'] === true;
    }
}
