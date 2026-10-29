<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#f48c06">
    <title>Iniciar sesión · MYN SYSTEMS</title>
    <script src="<?= BASE_URL ?>/assets/js/theme.js?v=<?= filemtime(PUBLIC_PATH . '/assets/js/theme.js') ?>"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/myn.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/theme.css?v=<?= filemtime(PUBLIC_PATH . '/assets/css/theme.css') ?>">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/login.css?v=<?= filemtime(PUBLIC_PATH . '/assets/css/login.css') ?>">
</head>
<body class="login-page">
    <main class="login-shell">
        <section class="login-intro" aria-labelledby="intro-title">
            <div class="login-intro-inner">
                <div class="login-logo login-logo-intro">
                    <img class="login-logo-dark" src="<?= BASE_URL ?>/assets/img/logos/myn_logo_white_text.png" alt="MYN SYSTEMS">
                    <img class="login-logo-light" src="<?= BASE_URL ?>/assets/img/logos/MYN_SYSTEMS_logo_transparente.png" alt="" aria-hidden="true">
                </div>
                <div class="login-intro-copy">
                    <p class="login-eyebrow">Soluciones para tu negocio</p>
                    <h1 id="intro-title">Tu pastelería<br><span>más organizada</span></h1>
                    <p>Control de ventas, productos, stock y más, en un solo sistema.</p>
                    <div class="login-capabilities" aria-label="Funciones del sistema">
                        <div><span><i class="bi bi-cart3" aria-hidden="true"></i></span><small>Ventas<br>rápidas</small></div>
                        <div><span><i class="bi bi-box-seam" aria-hidden="true"></i></span><small>Control<br>de stock</small></div>
                        <div><span><i class="bi bi-bar-chart" aria-hidden="true"></i></span><small>Reportes<br>en tiempo real</small></div>
                        <div><span><i class="bi bi-people" aria-hidden="true"></i></span><small>Multiusuario</small></div>
                    </div>
                </div>
                <div class="login-float login-float-sunat"><img src="<?= BASE_URL ?>/assets/images/sunat.png" alt="SUNAT Tributos y Aduanas"></div>
                <div class="login-float login-float-receipt" aria-hidden="true"><i class="bi bi-receipt"></i><span>Boletas y facturas</span></div>
            </div>
        </section>
        <section class="login-access" aria-labelledby="login-title">
            <button class="login-theme-toggle" type="button" data-theme-toggle aria-label="Cambiar tema de color" title="Cambiar tema"><i class="bi bi-sun" aria-hidden="true"></i></button>
            <div class="login-form-wrap">
                <div class="login-form-header">
                    <div class="login-logo login-logo-card">
                        <img class="login-logo-dark" src="<?= BASE_URL ?>/assets/img/logos/myn_logo_white_text.png" alt="MYN SYSTEMS">
                        <img class="login-logo-light" src="<?= BASE_URL ?>/assets/img/logos/MYN_SYSTEMS_logo_transparente.png" alt="" aria-hidden="true">
                    </div>
                    <h2 id="login-title">Bienvenido</h2>
                    <p>Inicia sesión para acceder a tu sistema de pastelería</p>
                </div>
                <?php if (isset($error)): ?>
                <div class="login-error" role="alert">
                    <i class="bi bi-exclamation-circle" aria-hidden="true"></i>
                    <span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <?php endif; ?>
                <form action="<?= BASE_URL ?>/auth/authenticate" method="POST" id="loginForm" autocomplete="on">
                    <?= Csrf::input() ?>
                    <div class="login-field">
                        <label for="usuario">Usuario</label>
                        <div class="login-input-wrap">
                            <i class="bi bi-person" aria-hidden="true"></i>
                            <input type="text" id="usuario" name="usuario" required autofocus autocomplete="username" spellcheck="false">
                        </div>
                    </div>
                    <div class="login-field">
                        <label for="password">Contraseña</label>
                        <div class="login-input-wrap">
                            <i class="bi bi-lock" aria-hidden="true"></i>
                            <input type="password" id="password" name="password" required autocomplete="current-password">
                            <button type="button" class="login-password-toggle" id="togglePasswordBtn" aria-label="Mostrar contraseña" aria-pressed="false" title="Mostrar contraseña">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                    <div class="login-options">
                        <button type="button" class="login-help" id="loginHelpBtn" aria-expanded="false" aria-controls="loginHelpText">¿Olvidaste tu contraseña?</button>
                    </div>
                    <p class="login-help-text" id="loginHelpText" hidden>Solicita el restablecimiento de tu contraseña al administrador del sistema.</p>
                    <button type="submit" class="login-submit" id="btnSubmit"><i class="bi bi-arrow-right" aria-hidden="true"></i><span>Iniciar sesión</span></button>
                </form>
                <div class="login-security"><i class="bi bi-shield-check" aria-hidden="true"></i><span>Acceso seguro a MYN SYSTEMS</span></div>
            </div>
        </section>
    </main>
    <script>
        const passwordInput = document.getElementById('password');
        const passwordToggle = document.getElementById('togglePasswordBtn');
        passwordToggle.addEventListener('click', () => {
            const visible = passwordInput.type === 'password';
            passwordInput.type = visible ? 'text' : 'password';
            passwordToggle.setAttribute('aria-label', visible ? 'Ocultar contraseña' : 'Mostrar contraseña');
            passwordToggle.setAttribute('title', visible ? 'Ocultar contraseña' : 'Mostrar contraseña');
            passwordToggle.setAttribute('aria-pressed', String(visible));
            passwordToggle.querySelector('i').className = visible ? 'bi bi-eye-slash' : 'bi bi-eye';
            passwordInput.focus();
        });
        const helpButton = document.getElementById('loginHelpBtn');
        const helpText = document.getElementById('loginHelpText');
        helpButton.addEventListener('click', () => {
            helpText.hidden = !helpText.hidden;
            helpButton.setAttribute('aria-expanded', String(!helpText.hidden));
        });
        document.getElementById('loginForm').addEventListener('submit', () => {
            const submit = document.getElementById('btnSubmit');
            submit.disabled = true;
            submit.innerHTML = '<span>Iniciando sesión...</span><span class="login-spinner" aria-hidden="true"></span>';
        });
    </script>
</body>
</html>
