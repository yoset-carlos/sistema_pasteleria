<?php

class TotpService
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function isAvailable(): bool
    {
        $value = Database::getInstance()->query('SELECT totp_disponible FROM configuracion LIMIT 1')->fetchColumn();
        return (int)$value === 1;
    }

    public static function ensureKey(): void
    {
        $path = APP_PATH . '/config/.totp.key';
        if (is_file($path)) return;
        $handle = @fopen($path, 'x');
        if ($handle === false) {
            if (is_file($path)) return;
            throw new RuntimeException('No se pudo crear la clave privada de 2FA.');
        }
        try {
            $key = random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
            if (fwrite($handle, $key) !== strlen($key)) throw new RuntimeException('No se pudo guardar la clave privada de 2FA.');
        } finally {
            fclose($handle);
        }
    }

    private static function key(): string
    {
        $key = @file_get_contents(APP_PATH . '/config/.totp.key');
        if (!is_string($key) || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new RuntimeException('La clave privada de 2FA no está disponible.');
        }
        return $key;
    }

    public static function newSecret(): string
    {
        return self::encodeBase32(random_bytes(20));
    }

    public static function encrypt(string $secret): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return base64_encode($nonce . sodium_crypto_secretbox($secret, $nonce, self::key()));
    }

    public static function decrypt(string $stored): string
    {
        $bytes = base64_decode($stored, true);
        if ($bytes === false || strlen($bytes) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            throw new RuntimeException('El secreto de 2FA no se pudo leer.');
        }
        $nonce = substr($bytes, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plain = sodium_crypto_secretbox_open(substr($bytes, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, self::key());
        if ($plain === false) throw new RuntimeException('El secreto de 2FA no se pudo descifrar.');
        return $plain;
    }

    public static function verify(string $secret, string $code): bool
    {
        if (!preg_match('/^\d{6}$/D', $code)) return false;
        $step = intdiv(time(), 30);
        for ($offset = -1; $offset <= 1; $offset++) {
            if (hash_equals(self::codeAt($secret, ($step + $offset) * 30), $code)) return true;
        }
        return false;
    }

    public static function codeAt(string $secret, int $timestamp): string
    {
        $counter = intdiv($timestamp, 30);
        $digest = hash_hmac('sha1', pack('N2', 0, $counter), self::decodeBase32($secret), true);
        $position = ord($digest[19]) & 15;
        $value = unpack('N', substr($digest, $position, 4))[1] & 0x7fffffff;
        return sprintf('%06d', $value % 1000000);
    }

    public static function provisioningUri(string $username, string $secret): string
    {
        return 'otpauth://totp/' . rawurlencode('MYN:' . $username)
            . '?secret=' . rawurlencode($secret) . '&issuer=MYN&algorithm=SHA1&digits=6&period=30';
    }

    private static function encodeBase32(string $bytes): string
    {
        $bits = '';
        foreach (str_split($bytes) as $byte) $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        $result = '';
        foreach (str_split($bits, 5) as $chunk) $result .= self::ALPHABET[bindec(str_pad($chunk, 5, '0'))];
        return $result;
    }

    private static function decodeBase32(string $text): string
    {
        $bits = '';
        foreach (str_split(strtoupper($text)) as $letter) {
            $index = strpos(self::ALPHABET, $letter);
            if ($index === false) throw new InvalidArgumentException('Secreto TOTP inválido.');
            $bits .= str_pad(decbin($index), 5, '0', STR_PAD_LEFT);
        }
        $bytes = '';
        foreach (str_split($bits, 8) as $chunk) if (strlen($chunk) === 8) $bytes .= chr(bindec($chunk));
        return $bytes;
    }
}
