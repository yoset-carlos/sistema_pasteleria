<?php require APP_PATH . '/views/layouts/header.php'; ?>
<div class="container mt-4 mb-5" style="max-width:760px">
  <header class="mb-4"><h1 class="h3">Seguridad de mi cuenta</h1><p class="text-muted mb-0"><?= htmlspecialchars((string)$usuario->nombre_completo) ?></p></header>
  <?php if (($_GET['success'] ?? '') === 'totp'): ?><p class="alert alert-success" role="status">La verificación en dos pasos está activa.</p><?php endif; ?>
  <?php if (($_GET['success'] ?? '') === 'desactivado'): ?><p class="alert alert-success" role="status">La verificación en dos pasos se desactivó.</p><?php endif; ?>
  <?php if (($_GET['error'] ?? '') === 'codigo'): ?><p class="alert alert-danger" role="alert">El código no coincide. Inténtalo de nuevo.</p><?php endif; ?>
  <section class="card shadow-sm border-0"><div class="card-body p-4">
    <h2 class="h5">Aplicación autenticadora</h2>
    <?php if (!$disponible): ?>
      <p class="text-muted mb-0">Esta opción está desactivada en la configuración del negocio.</p>
    <?php elseif (!$usuario->totp_habilitado): ?>
      <p>Al activarla, necesitarás un código de tu aplicación autenticadora cada vez que ingreses.</p>
      <a href="<?= BASE_URL ?>/perfil/activar_totp" class="btn btn-primary">Vincular aplicación</a>
    <?php else: ?>
      <p class="text-success fw-semibold">Activa desde <?= htmlspecialchars((string)$usuario->totp_confirmado_en) ?></p>
      <form method="post" action="<?= BASE_URL ?>/perfil/desactivar_totp">
        <?= Csrf::input() ?>
        <label class="form-label" for="codigoDesactivar">Código actual para desactivar</label>
        <input class="form-control mb-3" style="max-width:220px" id="codigoDesactivar" name="codigo" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required>
        <button class="btn btn-outline-danger" type="submit">Desactivar verificación</button>
      </form>
    <?php endif; ?>
  </div></section>
</div>
<?php require APP_PATH . '/views/layouts/footer.php'; ?>
