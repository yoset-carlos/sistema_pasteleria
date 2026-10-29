<?php require APP_PATH . '/views/layouts/header.php'; ?>
<div class="container mt-4 mb-5" style="max-width:680px">
  <h1 class="h3">Vincular aplicación autenticadora</h1>
  <p>En tu aplicación, agrega una cuenta manualmente. Usa <strong>MYN</strong> como nombre y copia esta clave:</p>
  <p class="p-3 border rounded bg-body-secondary fs-5 fw-semibold text-break" style="letter-spacing:.08em" aria-label="Clave de configuración"><?= htmlspecialchars($secret) ?></p>
  <p class="text-muted">Elige código basado en tiempo (TOTP), de 6 dígitos y periodo de 30 segundos. Guarda el acceso a tu aplicación; si lo pierdes, un administrador podrá restablecerlo.</p>
  <?php if ($error): ?><p class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
  <form action="<?= BASE_URL ?>/perfil/activar_totp" method="post" class="card border-0 shadow-sm"><div class="card-body p-4">
    <?= Csrf::input() ?>
    <label for="codigo" class="form-label">Código que muestra la aplicación</label>
    <input id="codigo" name="codigo" class="form-control mb-3" style="max-width:220px" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus>
    <div class="d-flex gap-2"><button type="submit" class="btn btn-primary">Activar verificación</button><a href="<?= BASE_URL ?>/perfil" class="btn btn-outline-secondary">Cancelar</a></div>
  </div></form>
</div>
<?php require APP_PATH . '/views/layouts/footer.php'; ?>
