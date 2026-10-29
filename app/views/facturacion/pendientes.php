<?php require APP_PATH . '/views/layouts/header.php'; ?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/facturacion.css?v=<?= filemtime(PUBLIC_PATH . '/assets/css/facturacion.css') ?>">
<div class="fe-shell">
  <header class="fe-head"><div><h1>Emisiones por revisar</h1><p>Estas ventas se registraron fuera de caja, pero aún no tienen un documento vinculado en la API. Revisa la API antes de intentar otra emisión.</p></div><a href="<?= BASE_URL ?>/facturacion" class="btn btn-outline-secondary">Volver a comprobantes</a></header>
  <?php $errores = ['datos' => 'La operación ya cambió o los datos no son válidos.', 'api' => 'No se pudo consultar el documento en la API.', 'no_coincide' => 'El documento no coincide en tipo, serie, fecha, cliente, importe y productos.', 'duplicado' => 'Ese documento ya está vinculado a otra venta.', 'confirmacion' => 'Confirma que buscaste el documento en la API antes de descartar la venta.']; ?>
  <?php if (isset($errores[$_GET['error'] ?? ''])): ?><p class="alert alert-danger" role="alert"><?= htmlspecialchars($errores[$_GET['error']]) ?></p><?php endif; ?>
  <?php if (isset($_GET['success'])): ?><p class="alert alert-success" role="status">La operación se actualizó. Revisa su estado antes de continuar.</p><?php endif; ?>
  <?php if (!$ventas): ?><div class="fe-panel"><p class="mb-0">No hay emisiones pendientes de revisión.</p></div><?php endif; ?>
  <div class="fe-rows">
  <?php foreach ($ventas as $venta): ?>
    <article class="fe-panel">
      <div class="fe-section-head"><h2>Venta local #<?= (int)$venta->id ?> · <?= htmlspecialchars((string)$venta->tipo_comprobante) ?></h2><span class="badge <?= $venta->sunat_estado === 'ERROR' ? 'bg-danger' : 'bg-warning text-dark' ?>"><?= htmlspecialchars((string)$venta->sunat_estado) ?></span></div>
      <p class="mb-2"><?= htmlspecialchars((string)$venta->cliente_nombre) ?> · <?= htmlspecialchars((string)$venta->cliente_documento) ?> · S/ <?= number_format((float)$venta->total, 2) ?> · <?= htmlspecialchars((string)$venta->fecha_emision) ?></p>
      <p class="text-muted small"><?= htmlspecialchars((string)($venta->sunat_mensaje ?: 'Sin respuesta confirmada de la API.')) ?></p>
      <div class="d-flex flex-wrap gap-2 align-items-end">
        <a href="<?= BASE_URL ?>/facturacion?buscar=<?= rawurlencode((string)$venta->cliente_documento) ?>" class="btn btn-outline-primary">Buscar en la API</a>
        <form action="<?= BASE_URL ?>/facturacion/conciliar" method="post" class="d-flex flex-wrap gap-2 align-items-end">
          <?= Csrf::input() ?><input type="hidden" name="venta_id" value="<?= (int)$venta->id ?>">
          <div><label class="form-label" for="apiId<?= (int)$venta->id ?>">ID del documento en la API</label><input class="form-control" type="number" min="1" name="documento_id" id="apiId<?= (int)$venta->id ?>" required></div>
          <button class="btn btn-primary" type="submit">Verificar y vincular</button>
        </form>
        <?php if ($venta->sunat_estado === 'ERROR'): ?>
        <form action="<?= BASE_URL ?>/facturacion/descartar_fallida" method="post" onsubmit="return confirm('La API rechazó esta emisión. ¿Descartar la venta local y devolver el stock?')">
          <?= Csrf::input() ?><input type="hidden" name="venta_id" value="<?= (int)$venta->id ?>"><label class="form-check-label me-2"><input type="checkbox" name="verificado_en_api" value="1" required> Confirmé que no existe en la API</label><button class="btn btn-outline-danger" type="submit">Descartar venta fallida</button>
        </form>
        <?php endif; ?>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
</div>
<?php require APP_PATH . '/views/layouts/footer.php'; ?>
