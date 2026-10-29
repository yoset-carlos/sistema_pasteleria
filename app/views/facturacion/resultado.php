<?php require APP_PATH . '/views/layouts/header.php'; ?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/facturacion.css?v=<?= filemtime(PUBLIC_PATH . '/assets/css/facturacion.css') ?>">
<div class="fe-shell fe-result">
  <h1>Operación registrada</h1>
  <p>La venta local #<?= (int)$venta->id ?> se registró fuera de la caja del cajero con la serie <?= htmlspecialchars((string)$venta->serie) ?>. La API asigna el correlativo oficial, que puedes consultar en Facturación.</p>
  <dl><div><dt>Cliente</dt><dd><?= htmlspecialchars((string)$venta->cliente_nombre) ?></dd></div><div><dt>Total</dt><dd>S/ <?= number_format((float)$venta->total, 2) ?></dd></div><div><dt>Estado SUNAT</dt><dd><?= htmlspecialchars((string)($venta->sunat_estado ?: 'Pendiente de revisión')) ?></dd></div></dl>
  <?php if (!empty($venta->sunat_mensaje)): ?><p class="alert alert-info"><?= htmlspecialchars((string)$venta->sunat_mensaje) ?></p><?php endif; ?>
  <?php if (in_array(strtoupper((string)$venta->sunat_estado), ['ERROR', 'REQUIERE_REVISION'], true)): ?><p class="alert alert-warning" role="alert">La venta ya está registrada. No la ingreses otra vez para resolver este comprobante. Revisa su estado en Facturación antes de tomar otra acción.</p><?php endif; ?>
  <?php if (Session::get('user_role') === 'ADMIN' && in_array(strtoupper((string)$venta->sunat_estado), ['ERROR', 'REQUIERE_REVISION'], true)): ?><a href="<?= BASE_URL ?>/facturacion/pendientes" class="btn btn-outline-warning mb-3">Revisar esta emisión</a><?php endif; ?>
  <div class="d-flex flex-wrap gap-2"><?php if ($pdfUrl): ?><button type="button" class="btn btn-primary" id="feAbrirComprobante">Ver e imprimir <?= $venta->tipo_comprobante === 'FACTURA' ? 'factura' : 'boleta' ?></button><?php endif; ?><a href="<?= BASE_URL ?>/facturacion" class="btn btn-outline-secondary">Ver comprobantes</a><a href="<?= BASE_URL ?>/facturacion/emitir" class="btn btn-outline-secondary">Emitir otra venta</a></div>
</div>
<?php if ($pdfUrl): ?>
<div class="modal fade" id="feModalComprobante" tabindex="-1" aria-labelledby="feModalTitulo" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered fe-preview-dialog">
    <div class="modal-content fe-preview-modal">
      <header class="fe-preview-header">
        <div><h2 id="feModalTitulo"><?= $venta->tipo_comprobante === 'FACTURA' ? 'Factura electrónica' : 'Boleta electrónica' ?></h2><p id="feModalEstado" role="status">Cargando comprobante…</p></div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </header>
      <div class="fe-preview-stage">
        <div class="fe-preview-loading" id="fePdfCargando" role="status"><span class="spinner-border spinner-border-sm" aria-hidden="true"></span><span>Preparando vista del comprobante…</span></div>
        <iframe class="fe-preview-frame d-none" id="fePdfVisor" title="Vista previa del comprobante electrónico"></iframe>
        <div class="fe-preview-error d-none" id="fePdfError" role="alert"><i class="bi bi-file-earmark-x" aria-hidden="true"></i><strong>El PDF todavía no está disponible</strong><p>La venta ya quedó registrada. Reintenta la carga del comprobante sin volver a emitir.</p><button type="button" class="btn btn-outline-light" id="feReintentarPdf">Reintentar</button></div>
      </div>
      <footer class="fe-preview-actions"><button type="button" class="btn btn-primary" id="feImprimirPdf" disabled><i class="bi bi-printer" aria-hidden="true"></i> Imprimir</button><a class="btn btn-outline-secondary" href="<?= htmlspecialchars($pdfUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">Abrir PDF</a></footer>
    </div>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const modalElement = document.getElementById('feModalComprobante');
  const modal = bootstrap.Modal.getOrCreateInstance(modalElement, { backdrop: 'static' });
  const visor = document.getElementById('fePdfVisor');
  const cargando = document.getElementById('fePdfCargando');
  const error = document.getElementById('fePdfError');
  const imprimir = document.getElementById('feImprimirPdf');
  const estado = document.getElementById('feModalEstado');
  const url = <?= json_encode($pdfUrl, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  let objectUrl = null;
  let solicitud = null;
  let cargaActual = 0;
  async function cargarPdf() {
    solicitud?.abort();
    solicitud = new AbortController();
    const estaCarga = ++cargaActual;
    if (objectUrl) { URL.revokeObjectURL(objectUrl); objectUrl = null; }
    visor.removeAttribute('src');
    visor.classList.add('d-none');
    error.classList.add('d-none');
    cargando.classList.remove('d-none');
    imprimir.disabled = true;
    estado.textContent = 'Cargando comprobante…';
    try {
      const respuesta = await fetch(url, { credentials: 'same-origin', signal: solicitud.signal, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
      if (!respuesta.ok || !(respuesta.headers.get('Content-Type') || '').toLowerCase().includes('application/pdf')) throw new Error('PDF no disponible');
      const archivo = await respuesta.blob();
      if (estaCarga !== cargaActual) return;
      objectUrl = URL.createObjectURL(archivo);
      visor.onload = () => {
        if (estaCarga !== cargaActual) return;
        cargando.classList.add('d-none');
        visor.classList.remove('d-none');
        imprimir.disabled = false;
        estado.textContent = 'Comprobante listo para revisar e imprimir.';
      };
      visor.src = objectUrl + '#toolbar=1&navpanes=0&view=FitH';
    } catch (fallo) {
      if (fallo.name === 'AbortError' || estaCarga !== cargaActual) return;
      cargando.classList.add('d-none');
      error.classList.remove('d-none');
      estado.textContent = 'El PDF aún no está listo. Puedes reintentar.';
    }
  }
  document.getElementById('feAbrirComprobante').addEventListener('click', () => { modal.show(); cargarPdf(); });
  document.getElementById('feReintentarPdf').addEventListener('click', cargarPdf);
  imprimir.addEventListener('click', () => { if (!imprimir.disabled) { visor.contentWindow?.focus(); visor.contentWindow?.print(); } });
  modalElement.addEventListener('hidden.bs.modal', () => {
    cargaActual++;
    solicitud?.abort();
    solicitud = null;
    visor.removeAttribute('src');
    if (objectUrl) { URL.revokeObjectURL(objectUrl); objectUrl = null; }
    imprimir.disabled = true;
  });
  <?php if ($abrirComprobante): ?>modal.show(); cargarPdf();<?php endif; ?>
});
</script>
<?php endif; ?>
<?php require APP_PATH . '/views/layouts/footer.php'; ?>
