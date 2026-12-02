<?php

final class LoginCaptcha
{
    private const SESSION_KEY = 'login_captcha';
    private const LIFETIME_SECONDS = 300;

    public static function question(): string
    {
        $first = random_int(2, 9);
        $second = random_int(2, 9);
        $_SESSION[self::SESSION_KEY] = [
            'answer' => $first + $second,
            'created_at' => time(),
        ];

        return "¿Cuánto es $first + $second?";
    }

    public static function verify($answer): bool
    {
        $challenge = $_SESSION[self::SESSION_KEY] ?? null;
        unset($_SESSION[self::SESSION_KEY]);

        return is_array($challenge)
            && isset($challenge['answer'], $challenge['created_at'])
            && is_int($challenge['answer'])
            && is_int($challenge['created_at'])
            && $challenge['created_at'] <= time()
            && time() - $challenge['created_at'] <= self::LIFETIME_SECONDS
            && is_string($answer)
            && preg_match('/^\s*\d{1,2}\s*$/D', $answer) === 1
            && (int)$answer === $challenge['answer'];
    }
}
