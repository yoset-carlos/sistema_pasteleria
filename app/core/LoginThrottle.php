<?php

final class LoginThrottle
{
    private const WINDOW_SECONDS = 900;

    public static function isBlocked(string $username, string $ip): bool
    {
        return count(self::update(self::key('account', mb_strtolower($username) . '|' . $ip))) >= 5
            || count(self::update(self::key('ip', $ip))) >= 30;
    }

    public static function recordFailure(string $username, string $ip): void
    {
        $now = time();
        self::update(self::key('account', mb_strtolower($username) . '|' . $ip), $now);
        self::update(self::key('ip', $ip), $now);
    }

    public static function clear(string $username, string $ip): void
    {
        self::update(self::key('account', mb_strtolower($username) . '|' . $ip), null, true);
    }

    private static function key(string $scope, string $value): string
    {
        $directory = APP_PATH . '/runtime/login-throttle';
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('No se pudo preparar el control de intentos de acceso.');
        }
        return $directory . DIRECTORY_SEPARATOR . $scope . '_' . hash('sha256', $value);
    }

    private static function update(string $path, ?int $failure = null, bool $clear = false): array
    {
        $handle = @fopen($path, 'c+');
        if ($handle === false) {
            throw new RuntimeException('No se pudo abrir el control de intentos de acceso.');
        }
        @chmod($path, 0600);
        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('No se pudo bloquear el control de intentos de acceso.');
            }
            $stored = json_decode(stream_get_contents($handle), true);
            $attempts = is_array($stored) ? array_values(array_filter($stored,
                static fn($time): bool => is_int($time) && $time > time() - self::WINDOW_SECONDS)) : [];
            if ($clear) $attempts = [];
            if ($failure !== null) $attempts[] = $failure;
            rewind($handle);
            if (!ftruncate($handle, 0)) {
                throw new RuntimeException('No se pudo actualizar el control de intentos de acceso.');
            }
            $json = json_encode($attempts);
            if ($json === false || fwrite($handle, $json) !== strlen($json) || !fflush($handle)) {
                throw new RuntimeException('No se pudo guardar el control de intentos de acceso.');
            }
            flock($handle, LOCK_UN);
            return $attempts;
        } finally {
            fclose($handle);
        }
    }
}
