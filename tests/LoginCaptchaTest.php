<?php

require_once dirname(__DIR__) . '/app/core/LoginCaptcha.php';

$_SESSION = [];

$question = LoginCaptcha::question();
if (!preg_match('/(\d+) \+ (\d+)/', $question, $matches)) {
    throw new RuntimeException('No se generó la pregunta del CAPTCHA.');
}
$answer = (string)((int)$matches[1] + (int)$matches[2]);
if (!LoginCaptcha::verify($answer)) {
    throw new RuntimeException('Se rechazó la respuesta correcta.');
}
if (LoginCaptcha::verify($answer)) {
    throw new RuntimeException('Se reutilizó una respuesta ya verificada.');
}

LoginCaptcha::question();
if (LoginCaptcha::verify('99')) {
    throw new RuntimeException('Se aceptó una respuesta incorrecta.');
}

LoginCaptcha::question();
$_SESSION['login_captcha']['created_at'] -= 301;
if (LoginCaptcha::verify((string)$_SESSION['login_captcha']['answer'])) {
    throw new RuntimeException('Se aceptó un CAPTCHA vencido.');
}

echo "LoginCaptcha: OK\n";
