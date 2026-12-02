<?php require APP_PATH . '/views/layouts/header.php'; ?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/facturacion.css?v=<?= filemtime(PUBLIC_PATH . '/assets/css/facturacion.css') ?>">
<div class="fe-shell">
  <header class="fe-head">
    <div>
      <h1>Emitir fuera de caja</h1>
      <p>Registra una venta real cobrada fuera del turno del cajero. Esta operación no se suma a su arqueo.</p>
    </div>
    <a href="<?= BASE_URL ?>/facturacion" class="btn btn-outline-secondary">Ver comprobantes</a>
  </header>
  <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <form method="post" action="<?= BASE_URL ?>/facturacion/emitir" id="feForm" class="fe-form">
    <?= Csrf::input() ?>
    <input type="hidden" name="form_nonce" value="<?= htmlspecialchars($_SESSION['facturacion_form_nonce']) ?>">
    <section class="fe-panel" aria-labelledby="feCliente">
      <h2 id="feCliente">Comprobante y cliente</h2>
      <div class="fe-grid">
        <div><label for="feTipo" class="form-label">Comprobante</label><select name="tipo_comprobante" id="feTipo" class="form-select" required><option value="BOLETA">Boleta</option><option value="FACTURA">Factura</option></select></div>
        <div><label for="feSerie" class="form-label">Serie</label><input name="serie" id="feSerie" class="form-control" maxlength="4" pattern="B[A-Z0-9]{3}" value="<?= htmlspecialchars($seriesIniciales['BOLETA']) ?>" autocomplete="off" required></div>
        <div><label for="feDocumento" id="feDocumentoLabel" class="form-label">DNI del cliente</label><div class="fe-documento-control"><input name="cliente_documento" id="feDocumento" class="form-control" inputmode="numeric" autocomplete="off" maxlength="8" pattern="[0-9]{8}" aria-describedby="feConsultaEstado" required><button type="button" id="feBuscarDocumento" class="btn btn-outline-primary">Buscar</button></div><p id="feConsultaEstado" class="fe-lookup-status" role="status" aria-live="polite">Ingresa 8 dígitos para consultar el DNI.</p></div>
        <div><label for="feNombre" class="form-label">Nombre o razón social</label><input name="cliente_nombre" id="feNombre" class="form-control" maxlength="100" required></div>
        <div><label for="feDireccion" class="form-label">Dirección <span class="text-muted">(opcional)</span></label><input name="cliente_direccion" id="feDireccion" class="form-control" maxlength="255"></div>
      </div>
      <p class="fe-reference-note">La serie se envía a la API. La API asigna automáticamente el correlativo oficial del comprobante.</p>
    </section>
    <section class="fe-panel" aria-labelledby="feProductos">
      <div class="fe-section-head"><h2 id="feProductos">Productos vendidos</h2><button type="button" id="feAgregar" class="btn btn-outline-primary btn-sm">Agregar producto</button></div>
      <p class="text-muted small">Los precios se toman del catálogo. Los productos con control de stock se descuentan al registrar la venta.</p>
      <div id="feFilas" class="fe-rows"></div>
      <p class="fe-total">Total <strong id="feTotal">S/ 0.00</strong></p>
    </section>
    <section class="fe-panel" aria-labelledby="feCobro">
      <h2 id="feCobro">Cobro fuera de caja</h2>
      <div class="fe-grid">
        <div><label for="feMetodo" class="form-label">Medio de cobro</label><select name="metodo_pago" id="feMetodo" class="form-select" required><option value="EFECTIVO">Efectivo</option></select></div>
        <div><label for="feReferencia" class="form-label">Referencia <span class="text-muted">(opcional)</span></label><input name="referencia_pago" id="feReferencia" class="form-control" maxlength="50"></div>
      </div>
    </section>
    <div class="fe-submit"><p>Al confirmar, se registra la venta y se solicita la emisión electrónica. Si la API falla, la operación queda registrada para revisión.</p><button type="submit" class="btn btn-primary btn-lg" id="feEnviar">Registrar y emitir</button></div>
  </form>
</div>
<template id="feFila"><div class="fe-row"><div><span class="form-label d-block">Producto</span><select name="producto_id[]" class="fe-producto-input" tabindex="-1" aria-hidden="true"><option value="">Seleccionar producto</option><?php foreach ($productos as $producto): ?><option value="<?= (int)$producto->id ?>" data-precio="<?= htmlspecialchars((string)$producto->precio_venta) ?>"><?= htmlspecialchars($producto->nombre) ?> — S/ <?= number_format((float)$producto->precio_venta, 2) ?></option><?php endforeach; ?></select><button type="button" class="btn btn-outline-primary fe-elegir" aria-label="Elegir producto" aria-haspopup="dialog">Elegir producto</button></div><div><label class="form-label">Cantidad</label><input name="cantidad[]" type="number" min="1" max="999" value="1" class="form-control fe-cantidad" required></div><button type="button" class="btn btn-outline-danger fe-quitar" aria-label="Quitar producto">Quitar</button></div></template>
<dialog class="fe-catalogo" id="feCatalogo" aria-labelledby="feCatalogoTitulo" aria-describedby="feCatalogoAyuda">
  <div class="fe-catalogo__panel">
    <header class="fe-catalogo__head"><div><h2 id="feCatalogoTitulo">Elegir productos</h2><p id="feCatalogoAyuda">Busca en el catálogo y marca los productos que quieres agregar.</p></div><button type="button" class="btn-close" id="feCerrarCatalogo" aria-label="Cerrar catálogo"></button></header>
    <div class="fe-catalogo__filtros"><div><label for="feBuscarProducto" class="form-label">Buscar</label><input id="feBuscarProducto" class="form-control" type="search" placeholder="Nombre o código" autocomplete="off"></div><div><label for="feCategoria" class="form-label">Categoría</label><select id="feCategoria" class="form-select"><option value="">Todas las categorías</option><?php $categoriasCatalogo = []; foreach ($productos as $producto) { $categoriasCatalogo[$producto->categoria_nombre] = true; } foreach (array_keys($categoriasCatalogo) as $categoria): ?><option value="<?= htmlspecialchars(mb_strtolower($categoria), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($categoria) ?></option><?php endforeach; ?></select></div></div>
    <p class="fe-catalogo__estado" id="feCatalogoEstado" role="status" aria-live="polite"></p>
    <div class="fe-catalogo__lista" id="feCatalogoLista">
      <?php foreach ($productos as $producto): ?>
        <div class="fe-catalogo__item" data-nombre="<?= htmlspecialchars(mb_strtolower($producto->nombre), ENT_QUOTES, 'UTF-8') ?>" data-codigo="<?= htmlspecialchars(mb_strtolower((string)($producto->codigo ?? '')), ENT_QUOTES, 'UTF-8') ?>" data-categoria="<?= htmlspecialchars(mb_strtolower($producto->categoria_nombre), ENT_QUOTES, 'UTF-8') ?>">
          <label class="fe-catalogo__seleccion"><input type="checkbox" class="form-check-input fe-catalogo-check" value="<?= (int)$producto->id ?>"><span><strong><?= htmlspecialchars($producto->nombre) ?></strong><small><?= htmlspecialchars($producto->codigo ?: 'Sin código') ?> · S/ <?= number_format((float)$producto->precio_venta, 2) ?></small></span></label>
          <label class="fe-catalogo__cantidad"><span class="visually-hidden">Cantidad de <?= htmlspecialchars($producto->nombre) ?></span><input class="form-control fe-catalogo-cantidad" type="number" min="1" max="999" value="1" disabled inputmode="numeric"></label>
        </div>
      <?php endforeach; ?>
      <p class="fe-catalogo__vacio" id="feCatalogoVacio" hidden>No hay productos que coincidan con la búsqueda.</p>
    </div>
    <footer class="fe-catalogo__footer"><span id="feSeleccionResumen" aria-live="polite">Ningún producto seleccionado</span><div><button type="button" class="btn btn-outline-secondary" id="feCancelarCatalogo">Cancelar</button><button type="button" class="btn btn-primary" id="feAplicarCatalogo" disabled>Agregar seleccionados</button></div></footer>
  </div>
</dialog>
<script>
(() => {
  const filas = document.getElementById('feFilas');
  const agregar = document.getElementById('feAgregar');
  const plantilla = document.getElementById('feFila');
  const total = document.getElementById('feTotal');
  const catalogo = document.getElementById('feCatalogo');
  const buscarProducto = document.getElementById('feBuscarProducto');
  const categoriaProducto = document.getElementById('feCategoria');
  const listaCatalogo = document.getElementById('feCatalogoLista');
  const estadoCatalogo = document.getElementById('feCatalogoEstado');
  const resumenSeleccion = document.getElementById('feSeleccionResumen');
  const aplicarCatalogo = document.getElementById('feAplicarCatalogo');
  let filaObjetivo = null;
  const tipo = document.getElementById('feTipo');
  const serie = document.getElementById('feSerie');
  const seriesIniciales = <?= json_encode($seriesIniciales, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  const claveSerie = 'myn.facturacion.serie.<?= (int)Session::get('user_id') ?>.';
  function guardarSerie() {
    try { localStorage.setItem(claveSerie + tipo.value, serie.value); } catch (_) {}
  }
  function cargarSerie() {
    let guardada = '';
    try { guardada = localStorage.getItem(claveSerie + tipo.value) || ''; } catch (_) {}
    const prefijo = tipo.value === 'FACTURA' ? 'F' : 'B';
    serie.value = new RegExp('^' + prefijo + '[A-Z0-9]{3}$').test(guardada) ? guardada : seriesIniciales[tipo.value];
    serie.pattern = prefijo + '[A-Z0-9]{3}';
  }
  const documento = document.getElementById('feDocumento');
  const documentoLabel = document.getElementById('feDocumentoLabel');
  const buscarDocumento = document.getElementById('feBuscarDocumento');
  const consultaEstado = document.getElementById('feConsultaEstado');
  const nombre = document.getElementById('feNombre');
  const direccion = document.getElementById('feDireccion');
  let consultaTimer;
  let consultaActual;
  let consultaSecuencia = 0;
  function longitudDocumento() { return tipo.value === 'FACTURA' ? 11 : 8; }
  function cancelarConsulta() {
    clearTimeout(consultaTimer);
    consultaActual?.abort();
    consultaActual = null;
    consultaSecuencia++;
    buscarDocumento.disabled = false;
  }
  function mensajeConsulta(texto, estado = '') {
    consultaEstado.textContent = texto;
    consultaEstado.dataset.estado = estado;
  }
  async function consultarDocumento() {
    const doc = documento.value;
    if (!new RegExp('^[0-9]{' + longitudDocumento() + '}$').test(doc)) {
      mensajeConsulta('Completa el ' + (tipo.value === 'FACTURA' ? 'RUC de 11' : 'DNI de 8') + ' dígitos para consultar.', 'error');
      return;
    }
    cancelarConsulta();
    const secuencia = consultaSecuencia;
    consultaActual = new AbortController();
    const nombreInicial = nombre.value;
    const direccionInicial = direccion.value;
    buscarDocumento.disabled = true;
    mensajeConsulta('Consultando datos del cliente…', 'loading');
    try {
      const respuesta = await fetch('<?= BASE_URL ?>/pos/consultar_documento?doc=' + encodeURIComponent(doc), {
        signal: consultaActual.signal,
        headers: { Accept: 'application/json' }
      });
      if (!respuesta.ok) throw new Error('No se pudo conectar con la consulta.');
      const resultado = await respuesta.json();
      if (secuencia !== consultaSecuencia || documento.value !== doc) return;
      if (!resultado.success || !resultado.data) {
        mensajeConsulta(resultado.message || 'No se encontraron datos. Ingresa el nombre manualmente.', 'error');
        return;
      }
      const datos = resultado.data;
      const nombreEncontrado = tipo.value === 'FACTURA'
        ? (datos.nombre_o_razon_social || datos.razon_social || '')
        : (datos.nombre_completo || [datos.nombres || datos.nombre || '', datos.apellido_paterno || datos.paterno || '', datos.apellido_materno || datos.materno || ''].filter(Boolean).join(' '));
      if (!nombreEncontrado.trim()) {
        mensajeConsulta('La consulta no devolvió un nombre. Ingrésalo manualmente.', 'error');
        return;
      }
      if (nombre.value === nombreInicial) nombre.value = nombreEncontrado.trim();
      if (direccion.value === direccionInicial) direccion.value = datos.direccion_completa || datos.direccion || '';
      mensajeConsulta('Datos del cliente encontrados. Revisa que sean correctos.', 'success');
    } catch (error) {
      if (error.name !== 'AbortError' && secuencia === consultaSecuencia) {
        mensajeConsulta('No se pudo consultar el documento. Ingresa los datos manualmente o vuelve a buscar.', 'error');
      }
    } finally {
      if (secuencia === consultaSecuencia) {
        consultaActual = null;
        buscarDocumento.disabled = false;
      }
    }
  }
  function calcular() {
    let centimos = 0;
    filas.querySelectorAll('.fe-row').forEach(fila => {
      const precio = Number(fila.querySelector('.fe-producto-input').selectedOptions[0]?.dataset.precio || 0);
      const cantidad = Number(fila.querySelector('.fe-cantidad').value || 0);
      centimos += Math.round(precio * 100) * cantidad;
    });
    total.textContent = 'S/ ' + (centimos / 100).toFixed(2);
  }
  function crearFila() {
    if (filas.children.length >= 20) return null;
    filas.append(plantilla.content.cloneNode(true));
    agregar.disabled = filas.children.length >= 20;
    return filas.lastElementChild;
  }
  function agregarFila() {
    if (filas.children.length < 20) abrirCatalogo(null);
  }
  function actualizarResumen() {
    const seleccionados = listaCatalogo.querySelectorAll('.fe-catalogo-check:checked').length;
    resumenSeleccion.textContent = seleccionados === 0 ? 'Ningún producto seleccionado' : `${seleccionados} producto${seleccionados === 1 ? '' : 's'} seleccionado${seleccionados === 1 ? '' : 's'}`;
    aplicarCatalogo.disabled = seleccionados === 0;
  }
  function filtrarCatalogo() {
    const consulta = buscarProducto.value.trim().toLocaleLowerCase();
    const categoria = categoriaProducto.value;
    let visibles = 0;
    listaCatalogo.querySelectorAll('.fe-catalogo__item').forEach(item => {
      const coincideTexto = !consulta || item.dataset.nombre.includes(consulta) || item.dataset.codigo.includes(consulta);
      const coincideCategoria = !categoria || item.dataset.categoria === categoria;
      item.hidden = !(coincideTexto && coincideCategoria);
      if (!item.hidden) visibles++;
    });
    document.getElementById('feCatalogoVacio').hidden = visibles > 0;
    estadoCatalogo.textContent = `${visibles} producto${visibles === 1 ? '' : 's'} en el catálogo`;
  }
  function abrirCatalogo(boton) {
    filaObjetivo = boton ? boton.closest('.fe-row') : null;
    listaCatalogo.querySelectorAll('.fe-catalogo-check').forEach(check => {
      check.checked = false;
      check.closest('.fe-catalogo__item').querySelector('.fe-catalogo-cantidad').value = '1';
      check.closest('.fe-catalogo__item').querySelector('.fe-catalogo-cantidad').disabled = true;
    });
    buscarProducto.value = '';
    categoriaProducto.value = '';
    filtrarCatalogo();
    actualizarResumen();
    catalogo.showModal();
    requestAnimationFrame(() => buscarProducto.focus());
  }
  function aplicarSeleccion() {
    const seleccionados = Array.from(listaCatalogo.querySelectorAll('.fe-catalogo-check:checked'));
    if (!seleccionados.length || !filaObjetivo) return;
    const cantidadInvalida = seleccionados.map(check => check.closest('.fe-catalogo__item').querySelector('.fe-catalogo-cantidad')).find(input => !Number.isInteger(Number(input.value)) || Number(input.value) < 1 || Number(input.value) > 999);
    if (cantidadInvalida) {
      estadoCatalogo.textContent = 'Ingresa una cantidad entera entre 1 y 999.';
      cantidadInvalida.focus();
      return;
    }
    const espacios = 20 - filas.children.length + (filaObjetivo ? 1 : 0);
    const elegidos = seleccionados.slice(0, espacios);
    elegidos.forEach((check, index) => {
      const item = check.closest('.fe-catalogo__item');
      const cantidad = item.querySelector('.fe-catalogo-cantidad').value;
      const fila = index === 0 && filaObjetivo ? filaObjetivo : crearFila();
      if (!fila) return;
      fila.querySelector('.fe-producto-input').value = check.value;
      fila.querySelector('.fe-cantidad').value = cantidad;
      const producto = fila.querySelector('.fe-producto-input').selectedOptions[0];
      fila.querySelector('.fe-elegir').textContent = producto.textContent;
      fila.querySelector('.fe-elegir').setAttribute('aria-label', `Cambiar producto: ${producto.textContent}`);
    });
    const omitidos = seleccionados.length - elegidos.length;
    catalogo.close();
    calcular();
    if (omitidos > 0) {
      estadoCatalogo.textContent = `Se agregaron ${elegidos.length} productos. El límite del formulario es 20 filas.`;
    }
  }
  agregar.addEventListener('click', agregarFila);
  filas.addEventListener('click', e => {
    const boton = e.target.closest('.fe-elegir');
    if (boton) abrirCatalogo(boton);
  });
  buscarProducto.addEventListener('input', filtrarCatalogo);
  categoriaProducto.addEventListener('change', filtrarCatalogo);
  listaCatalogo.addEventListener('change', e => {
    if (!e.target.matches('.fe-catalogo-check')) return;
    const espaciosDisponibles = 20 - filas.children.length + (filaObjetivo ? 1 : 0);
    if (e.target.checked && listaCatalogo.querySelectorAll('.fe-catalogo-check:checked').length > espaciosDisponibles) {
      e.target.checked = false;
      estadoCatalogo.textContent = `Puedes agregar hasta ${espaciosDisponibles} productos en esta selección. El formulario admite 20 filas.`;
      actualizarResumen();
      return;
    }
    e.target.closest('.fe-catalogo__item').querySelector('.fe-catalogo-cantidad').disabled = !e.target.checked;
    actualizarResumen();
  });
  document.getElementById('feCerrarCatalogo').addEventListener('click', () => catalogo.close());
  document.getElementById('feCancelarCatalogo').addEventListener('click', () => catalogo.close());
  aplicarCatalogo.addEventListener('click', aplicarSeleccion);
  filas.addEventListener('input', calcular);
  filas.addEventListener('change', calcular);
  filas.addEventListener('click', e => { if (e.target.closest('.fe-quitar') && filas.children.length > 1) { e.target.closest('.fe-row').remove(); agregar.disabled = false; calcular(); } });
  tipo.addEventListener('change', () => {
    cancelarConsulta();
    cargarSerie();
    const factura = tipo.value === 'FACTURA';
    documento.pattern = factura ? '[0-9]{11}' : '[0-9]{8}';
    documento.maxLength = factura ? 11 : 8;
    documentoLabel.textContent = factura ? 'RUC del cliente' : 'DNI del cliente';
    documento.value = '';
    nombre.value = '';
    direccion.value = '';
    mensajeConsulta('Ingresa ' + (factura ? '11 dígitos para consultar el RUC.' : '8 dígitos para consultar el DNI.'));
  });
  documento.addEventListener('input', () => {
    cancelarConsulta();
    documento.value = documento.value.replace(/\D/g, '').slice(0, longitudDocumento());
    nombre.value = '';
    direccion.value = '';
    if (documento.value.length === longitudDocumento()) {
      consultaTimer = setTimeout(consultarDocumento, 350);
    } else {
      mensajeConsulta('Ingresa ' + longitudDocumento() + ' dígitos para consultar el ' + (tipo.value === 'FACTURA' ? 'RUC.' : 'DNI.'));
    }
  });
  buscarDocumento.addEventListener('click', consultarDocumento);
  serie.addEventListener('input', () => { serie.value = serie.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 4); if (serie.validity.valid) guardarSerie(); });
  document.getElementById('feForm').addEventListener('submit', e => {
    const filaIncompleta = Array.from(filas.querySelectorAll('.fe-row')).find(fila => !fila.querySelector('.fe-producto-input').value);
    if (filaIncompleta) {
      e.preventDefault();
      abrirCatalogo(filaIncompleta.querySelector('.fe-elegir'));
      estadoCatalogo.textContent = 'Elige un producto para completar la fila antes de registrar.';
      return;
    }
    guardarSerie();
    document.getElementById('feEnviar').disabled = true;
  });
  cargarSerie();
  crearFila();
})();
</script>
<?php require APP_PATH . '/views/layouts/footer.php'; ?>
