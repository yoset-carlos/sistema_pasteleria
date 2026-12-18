// public/assets/js/pos.js

let carrito = [];
let productos = [];
let esPrepagoGlobal = false;
let categoriaActual = 'all';
let impresionVentaActual = null;
let comprobanteObjectUrl = null;
let comprobanteVentaListo = false;

function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, char => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[char]));
}

// Inicialización
document.addEventListener('DOMContentLoaded', () => {
    const modalComprobante = document.getElementById('modalComprobanteVenta');
    if (modalComprobante) {
        modalComprobante.addEventListener('hidden.bs.modal', limpiarVisorComprobanteVenta);
    }

    // Verificar si hay carga importada (desde Mesas para cobro parcial)
    const importCart = sessionStorage.getItem('pos_cart_import');
    if (importCart) {
        try {
            const items = JSON.parse(importCart);
            if (Array.isArray(items) && items.length > 0) {
                carrito = items;
                sessionStorage.removeItem('pos_cart_import');
            }
        } catch (e) {
            console.error('Error importando carrito', e);
        }
    }

    // Verificar si hay ticket original para sobreescribir (cuando editamos)
    const editCorrelativo = sessionStorage.getItem('pos_edit_correlativo');
    if (editCorrelativo) {
        window.editCorrelativo = editCorrelativo;
    }

    // Escuchar cambios en la serie escrita para buscar el siguiente correlativo dinámicamente
    const selectSerie = document.getElementById('selectSerie');
    if (selectSerie) {
        selectSerie.addEventListener('input', function() {
            let val = this.value.toUpperCase();
            // Solo permitir letras y números (máximo 4 caracteres)
            val = val.replace(/[^A-Z0-9]/g, '');
            if (this.value !== val) {
                this.value = val;
            }
            
            // Guardar la última serie usada según tipo de comprobante
            const tipo = document.querySelector('input[name="tipoComprobante"]:checked').value;
            if (tipo === 'BOLETA' || tipo === 'FACTURA') {
                localStorage.setItem('last_serie_' + tipo, val);
            }
            
            if (val.length === 4) {
                fetch(BASE_URL + '/pos/get_next_correlativo?serie=' + val)
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            const inputCorr = document.getElementById('inputCorrelativo');
                            if (inputCorr) {
                                inputCorr.value = data.correlativo;
                            }
                        }
                    })
                    .catch(err => console.error('Error al obtener correlativo dinámico:', err));
            }
        });
    }
    renderizarCarrito();
});

function limpiarVisorComprobanteVenta() {
    const visor = document.getElementById('visorComprobanteVenta');
    if (visor) {
        visor.src = 'about:blank';
        visor.classList.add('d-none');
    }

    if (comprobanteObjectUrl) {
        URL.revokeObjectURL(comprobanteObjectUrl);
        comprobanteObjectUrl = null;
    }

    comprobanteVentaListo = false;
    impresionVentaActual = null;
}

function etiquetaTipoComprobante(tipo) {
    if (tipo === 'FACTURA') return 'Factura electrónica';
    if (tipo === 'BOLETA') return 'Boleta electrónica';
    return 'Ticket de venta';
}

function prepararEstadoComprobante(tipo, sunat) {
    if (tipo === 'TICKET') {
        return { texto: 'Venta completada. Elige qué documento imprimir.', clase: 'is-success' };
    }

    const estado = sunat ? String(sunat.estado || '').toUpperCase() : '';
    if (estado === 'ACEPTADO') {
        return { texto: 'Comprobante aceptado por SUNAT. Elige qué documento imprimir.', clase: 'is-success' };
    }
    if (['PENDIENTE', 'ENVIADO', 'EN_COLA', 'PROCESANDO'].includes(estado)) {
        return { texto: 'Comprobante en proceso de envío a SUNAT.', clase: 'is-warning' };
    }
    return {
        texto: (sunat && sunat.mensaje) ? sunat.mensaje : 'La venta se guardó, pero el comprobante no está disponible.',
        clase: 'is-error'
    };
}

function abrirModalComprobanteVenta(respuesta, tipoComprobante) {
    const modalEl = document.getElementById('modalComprobanteVenta');
    const visor = document.getElementById('visorComprobanteVenta');
    const cargando = document.getElementById('cargandoComprobanteVenta');
    const error = document.getElementById('errorComprobanteVenta');
    const mensajeError = document.getElementById('mensajeErrorComprobanteVenta');
    const btnComprobante = document.getElementById('btnImprimirComprobanteVenta');
    const titulo = document.getElementById('tituloComprobanteVenta');
    const estado = document.getElementById('estadoComprobanteVenta');
    const textoBoton = document.getElementById('textoBtnImprimirComprobante');

    if (!modalEl || !visor || !cargando || !error || !btnComprobante) {
        alert('La venta se completó, pero no se pudo abrir el visor de impresión.');
        return;
    }

    limpiarVisorComprobanteVenta();
    impresionVentaActual = {
        ventaId: respuesta.venta_id,
        tipo: tipoComprobante,
        urlComanda: BASE_URL + '/ticket/comanda_venta/' + respuesta.venta_id
    };

    const tipoLabel = etiquetaTipoComprobante(tipoComprobante);
    const tipoBoton = tipoComprobante === 'FACTURA'
        ? 'factura'
        : (tipoComprobante === 'BOLETA' ? 'boleta' : 'ticket');
    const estadoVista = prepararEstadoComprobante(tipoComprobante, respuesta.sunat);
    titulo.textContent = tipoLabel;
    estado.textContent = estadoVista.texto;
    estado.classList.remove('is-success', 'is-warning', 'is-error');
    estado.classList.add(estadoVista.clase);
    textoBoton.textContent = 'Imprimir ' + tipoBoton;
    btnComprobante.disabled = true;
    cargando.classList.remove('d-none');
    error.classList.add('d-none');
    visor.classList.add('d-none');

    bootstrap.Modal.getOrCreateInstance(modalEl, {
        backdrop: 'static',
        keyboard: true
    }).show();

    let urlComprobante = null;
    let esperaPdf = false;

    if (tipoComprobante === 'BOLETA' || tipoComprobante === 'FACTURA') {
        if (respuesta.sunat && respuesta.sunat.external_id) {
            urlComprobante = BASE_URL + '/ticket/proxy_sunat/' + respuesta.venta_id + '/pdf?format=ticket-80';
            esperaPdf = true;
        }
    } else {
        urlComprobante = BASE_URL + '/ticket/venta/' + respuesta.venta_id + '?embed=1';
    }

    if (!urlComprobante) {
        cargando.classList.add('d-none');
        error.classList.remove('d-none');
        mensajeError.textContent = (respuesta.sunat && respuesta.sunat.mensaje)
            ? respuesta.sunat.mensaje
            : 'Todavía no existe un PDF para esta venta. Puedes imprimir la comanda y revisar la emisión en Facturación SUNAT.';
        return;
    }

    fetch(urlComprobante, {
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
        .then(async response => {
            const contentType = String(response.headers.get('Content-Type') || '').toLowerCase();
            if (!response.ok) {
                throw new Error((await response.text()).replace(/<[^>]*>/g, ' ').trim() || 'No se pudo obtener el comprobante.');
            }
            if (esperaPdf && !contentType.includes('application/pdf')) {
                throw new Error((await response.text()).replace(/<[^>]*>/g, ' ').trim() || 'La API no devolvió un PDF válido.');
            }
            return response.blob();
        })
        .then(blob => {
            comprobanteObjectUrl = URL.createObjectURL(blob);
            visor.onload = () => {
                cargando.classList.add('d-none');
                visor.classList.remove('d-none');
                comprobanteVentaListo = true;
                btnComprobante.disabled = false;
            };
            visor.src = comprobanteObjectUrl + (esperaPdf ? '#toolbar=1&navpanes=0&view=FitH' : '');
        })
        .catch(err => {
            console.error('Error al mostrar el comprobante:', err);
            cargando.classList.add('d-none');
            visor.classList.add('d-none');
            error.classList.remove('d-none');
            mensajeError.textContent = err.message || 'No se pudo mostrar el comprobante. Revisa Facturación SUNAT.';
        });
}

function mostrarResultadoVenta(respuesta, tipoComprobante) {
    const modalPagoEl = document.getElementById('modalPago');
    const abrirResultado = () => abrirModalComprobanteVenta(respuesta, tipoComprobante);

    if (modalPagoEl && modalPagoEl.classList.contains('show')) {
        modalPagoEl.addEventListener('hidden.bs.modal', abrirResultado, { once: true });
        const modalPago = bootstrap.Modal.getInstance(modalPagoEl);
        if (modalPago) modalPago.hide();
        return;
    }

    abrirResultado();
}

function imprimirComprobanteVentaActual() {
    const visor = document.getElementById('visorComprobanteVenta');
    if (!impresionVentaActual || !comprobanteVentaListo || !visor || !visor.contentWindow) {
        alert('El comprobante todavía no está listo para imprimir.');
        return;
    }

    try {
        visor.contentWindow.focus();
        visor.contentWindow.print();
    } catch (error) {
        console.error('Error al imprimir el comprobante:', error);
        alert('No se pudo abrir la impresión del comprobante desde el visor.');
    }
}

function imprimirComandaVentaActual() {
    if (!impresionVentaActual) {
        alert('No se encontró la venta para imprimir su comanda.');
        return;
    }
    imprimirComandaEnPagina(impresionVentaActual.urlComanda).catch(() => {});
}

function reimprimirUltimo() {
    fetch(BASE_URL + '/pos/ultimo_ticket', {
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
        .then(response => response.json())
        .then(respuesta => {
            if (!respuesta.success) {
                throw new Error(respuesta.error || 'No hay ventas recientes para imprimir.');
            }
            mostrarResultadoVenta(
                respuesta,
                String(respuesta.tipo_comprobante || 'TICKET').toUpperCase()
            );
        })
        .catch(error => {
            console.error('Error al recuperar la última venta:', error);
            alert(error.message || 'No se pudo recuperar la última venta.');
        });
}

// --- NUEVAS FUNCIONES SUNAT ---
let consultaClienteActual = null;
let secuenciaConsultaCliente = 0;

function cancelarConsultaCliente() {
    secuenciaConsultaCliente++;
    if (consultaClienteActual) consultaClienteActual.abort();
    consultaClienteActual = null;
    document.getElementById('spinnerSearchWrap')?.classList.add('d-none');
}

function cambiarTipoComprobante() {
    const tipo = document.querySelector('input[name="tipoComprobante"]:checked').value;
    const txtDoc = document.getElementById('clienteDocumento');
    const txtNombre = document.getElementById('clienteNombre');
    cancelarConsultaCliente();
    txtDoc.value = '';
    txtNombre.value = '';
    document.getElementById('clienteDireccion').value = '';
    document.getElementById('bloqueClienteDireccion').classList.toggle('d-none', tipo === 'TICKET');
    document.getElementById('msgCliente').classList.add('d-none');

    if (tipo === 'FACTURA') {
        txtDoc.placeholder = 'RUC (11 dígitos)';
        txtDoc.maxLength = 11;
        // Si estaba vacío, enfocar
        if (txtDoc.value.length !== 11) txtDoc.focus();
    } else if (tipo === 'BOLETA') {
        txtDoc.placeholder = 'DNI (8 dígitos)';
        txtDoc.maxLength = 8;
    } else {
        txtDoc.placeholder = 'DNI/RUC (Opcional)';
        txtDoc.maxLength = 11;
        txtDoc.value = '';
        txtNombre.value = 'Cliente General';
        txtDoc.maxLength = 11;
    }

    const bloque = document.getElementById('bloqueSerieCorrelativo');
    const selectSerie = document.getElementById('selectSerie');
    const inputCorr = document.getElementById('inputCorrelativo');
    if (!bloque || !selectSerie || !inputCorr) return;

    if (tipo === 'TICKET') {
        bloque.classList.add('d-none');
    } else {
        bloque.classList.remove('d-none');
        if (tipo === 'BOLETA') {
            const savedSerie = localStorage.getItem('last_serie_BOLETA') || 'BP01';
            selectSerie.value = savedSerie;
            if (savedSerie.length === 4) {
                fetch(BASE_URL + '/pos/get_next_correlativo?serie=' + savedSerie)
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            inputCorr.value = data.correlativo;
                        }
                    });
            } else {
                inputCorr.value = typeof NEXT_CORR_BP01 !== 'undefined' ? NEXT_CORR_BP01 : '00000001';
            }
        } else {
            const savedSerie = localStorage.getItem('last_serie_FACTURA') || 'FP01';
            selectSerie.value = savedSerie;
            if (savedSerie.length === 4) {
                fetch(BASE_URL + '/pos/get_next_correlativo?serie=' + savedSerie)
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            inputCorr.value = data.correlativo;
                        }
                    });
            } else {
                inputCorr.value = typeof NEXT_CORR_FP01 !== 'undefined' ? NEXT_CORR_FP01 : '00000001';
            }
        }
    }
}

function validarLongitudDoc(doc) {
    const tipo = document.querySelector('input[name="tipoComprobante"]:checked').value;
    cancelarConsultaCliente();
    document.getElementById('clienteNombre').value = '';
    document.getElementById('clienteDireccion').value = '';
    document.getElementById('msgCliente').classList.add('d-none');

    // Auto-disparar búsqueda si tiene la longitud exacta
    if (tipo === 'BOLETA' && doc.length === 8) {
        consultarFactiliza();
    } else if (tipo === 'FACTURA' && doc.length === 11) {
        consultarFactiliza();
    }
}

function consultarFactiliza() {
    const doc = document.getElementById('clienteDocumento').value;
    const spinnerWrap = document.getElementById('spinnerSearchWrap');
    const msg = document.getElementById('msgCliente');
    const txtNombre = document.getElementById('clienteNombre');
    const txtDireccion = document.getElementById('clienteDireccion');
    const tipo = document.querySelector('input[name="tipoComprobante"]:checked').value;

    if (!((tipo === 'BOLETA' && /^\d{8}$/.test(doc)) || (tipo === 'FACTURA' && /^\d{11}$/.test(doc)))) {
        return;
    }
    cancelarConsultaCliente();
    const secuencia = secuenciaConsultaCliente;
    const controlador = new AbortController();
    consultaClienteActual = controlador;
    const nombreInicial = txtNombre.value;
    const direccionInicial = txtDireccion.value;

    // UI Feedback
    if (spinnerWrap) spinnerWrap.classList.remove('d-none');
    msg.classList.add('d-none');
    msg.classList.remove('text-danger', 'text-success');

    fetch(`${BASE_URL}/pos/consultar_documento?doc=${encodeURIComponent(doc)}`, { signal: controlador.signal })
        .then(res => res.json())
        .then(res => {
            if (secuencia !== secuenciaConsultaCliente || document.getElementById('clienteDocumento').value !== doc) return;
            if (res.success && res.data) {
                if (doc.length === 8) {
                    // Normalización: intentar nombre_completo, o concatenar apellidos
                    const d = res.data;
                    const nombreEncontrado = d.nombre_completo ||
                        ((d.nombres || d.nombre || '') + ' ' +
                            (d.apellido_paterno || d.paterno || '') + ' ' +
                            (d.apellido_materno || d.materno || '')).trim();
                    
                    if (txtNombre.value === nombreInicial) txtNombre.value = nombreEncontrado;
                    if (txtDireccion.value === direccionInicial) txtDireccion.value = d.direccion_completa || d.direccion || '';

                } else {
                    if (txtNombre.value === nombreInicial) txtNombre.value = res.data.nombre_o_razon_social || res.data.razon_social || '';
                    
                    if (txtDireccion.value === direccionInicial) txtDireccion.value = res.data.direccion_completa || res.data.direccion || '';
                }
                msg.innerText = "Cliente encontrado. Revisa sus datos antes de emitir.";
                msg.classList.add('text-success');
                msg.classList.remove('d-none');
            } else {
                msg.innerText = res.message || "No se encontró el documento.";
                msg.classList.add('text-danger');
                msg.classList.remove('d-none');
                // Alerta opcional si no se encontró
                console.warn(res.message);
            }
        })
        .catch(err => {
            if (err.name === 'AbortError' || secuencia !== secuenciaConsultaCliente) return;
            console.error('Error Factiliza:', err);
            msg.innerText = "Error al conectar con la API.";
            msg.classList.add('text-danger');
            msg.classList.remove('d-none');
        })
        .finally(() => {
            if (secuencia !== secuenciaConsultaCliente) return;
            consultaClienteActual = null;
            const spinnerWrap = document.getElementById('spinnerSearchWrap');
            if (spinnerWrap) spinnerWrap.classList.add('d-none');
        });
}
// --- FIN FUNCIONES SUNAT ---

function filtrarProductos(catId) {
    categoriaActual = catId;

    // Actualizar botones
    const botones = document.querySelectorAll('.cat-btn');
    botones.forEach(btn => {
        btn.classList.remove('active');
        if (btn.dataset.id == catId) btn.classList.add('active');
    });

    filtrarGeneral();
}

function filtrarGeneral() {
    const busqueda = document.getElementById('txtBuscarProducto').value.trim().toLocaleLowerCase();
    const items = document.querySelectorAll('.prod-card-container');
    let visibles = 0;

    items.forEach(item => {
        // Filtro por Categoría
        const cumpleCat = (categoriaActual === 'all' || item.dataset.cat == categoriaActual);

        // Filtro por Nombre (Buscador)
        const nombreProd = item.querySelector('h6').textContent.toLocaleLowerCase();
        const cumpleBusqueda = nombreProd.includes(busqueda);

        if (cumpleCat && cumpleBusqueda) {
            item.style.display = 'block';
            visibles++;
        } else {
            item.style.display = 'none';
        }
    });
    const vacio = document.getElementById('productosSinResultados');
    if (vacio) vacio.hidden = visibles !== 0;
}

let productoPendiente = null;
let seleccionMenu = { sopa: null, entrada: null, segundo: null, desayuno: null, refresco: null };

function agregarAlCarrito(producto) {
    // Verificar si requiere configuración de menú
    let tipoConfig = 'NINGUNO';
    const nombreUpper = (producto.nombre || '').toUpperCase();
    const esMenuOAlmuerzo = nombreUpper.includes('ALMUERZO') || nombreUpper.includes('MENU') || nombreUpper.includes('MENÚ');

    if (esMenuOAlmuerzo) {
        if (nombreUpper.includes('BASICO') || nombreUpper.includes('BÁSICO')) {
            tipoConfig = 'MENU_BASICO';
        } else if (nombreUpper.includes('COMPLETO')) {
            tipoConfig = 'MENU_COMPLETO';
        } else {
            // Por defecto para otros menús, usar lo que diga la DB
            tipoConfig = producto.config_menu || 'NINGUNO';
        }
    }

    // Regla especial: Sopa Sola/Solo es directo siempre NO, debe ser seleccionable si hay variación (pero aqui asumimos directo por ahora)
    // CORRECCION: El usuario quiere que Segundo Solo ABRA MODAL.
    if (nombreUpper.includes('SEGUNDO') && nombreUpper.includes('SOLO')) {
        tipoConfig = 'SOLO_SEGUNDO';
    } else if (nombreUpper.includes('SOPA') && (nombreUpper.includes('SOLA') || nombreUpper.includes('SOLO'))) {
        // Sopa Solo si sigue directo? O lo cambiamos? Por ahora conservamos logica anterior salvo que pidan cambio.
        tipoConfig = 'NINGUNO';
    }

    if (tipoConfig && tipoConfig !== 'NINGUNO') {
        productoPendiente = producto;
        seleccionMenu = { sopa: null, entrada: null, segundo: null, desayuno: null, refresco: null };
        mostrarModalSeleccion(tipoConfig);
        return;
    }

    // Lógica normal
    procesarAgregado(producto);
}

// Nueva función para evitar errores de renderizado en HTML
function agregarPorId(id) {
    if (typeof POS_PRODUCTS === 'undefined') {
        console.error('POS_PRODUCTS no definido');
        return;
    }
    // Convertir a int por si acaso
    const producto = POS_PRODUCTS.find(p => p.id == id);
    if (producto) {
        agregarAlCarrito(producto);
    } else {
        console.error('Producto no encontrado en memoria:', id);
    }
}

function procesarAgregado(producto, notaExtra = '') {
    const existe = carrito.find(p => p.id === producto.id && p.nota === notaExtra);
    const cantidadActual = existe ? existe.cantidad : 0;

    // Validación de Stock (Solo Pastelería)
    if (producto.control_stock === 'MANUAL') {
        const unidadesEnCarrito = carrito
            .filter(item => item.id === producto.id)
            .reduce((total, item) => total + item.cantidad, 0);

        if (unidadesEnCarrito + 1 > parseFloat(producto.stock_actual)) {
            alert('No hay stock suficiente para este producto.');
            return; // Bloquear adición
        }
    }

    if (existe) {
        existe.cantidad++;
    } else {
        carrito.push({
            id: producto.id,
            nombre: producto.nombre,
            precio: parseFloat(producto.precio_venta),
            cantidad: 1,
            control_stock: producto.control_stock,
            stock_max: parseFloat(producto.stock_actual),
            nota: notaExtra
        });
    }
    renderizarCarrito();
}

// Variables de Estado del Wizard
let currentConfig = '';
let currentStep = 1;
let totalSteps = 3;

function mostrarModalSeleccion(tipoConfig) {
    const modalEl = document.getElementById('modalMenuSeleccion');
    const modal = new bootstrap.Modal(modalEl);

    currentConfig = tipoConfig;
    seleccionMenu = { sopa: null, entrada: null, segundo: null, desayuno: null, refresco: null };
    document.getElementById('lblResumenMenu').innerText = 'Seleccionando...';

    // Configurar Pasos según el Tipo
    if (tipoConfig === 'MENU_COMPLETO' || tipoConfig === 'MENU_BASICO') {
        totalSteps = 0; // Modo Selector
        currentStep = 0;
        mostrarPaso(0); // Abrir el DashBoard
    } else if (tipoConfig === 'SOLO_SOPA') {
        totalSteps = 1;
        currentStep = 1;
        mostrarPaso(1);
    } else if (tipoConfig === 'SOLO_SEGUNDO') {
        totalSteps = 1;
        currentStep = 1;
        mostrarPaso(2);
    } else if (tipoConfig === 'SOLO_DESAYUNO') {
        totalSteps = 1;
        currentStep = 1;
        mostrarPaso(99);
    }

    modal.show();
}

// Helpers para ir a pasos específicos
window.configurarEntradaSolida = function () {
    mostrarPaso(1.5);
}
window.irASopasBasico = function () {
    mostrarPaso(1); // Va al grid de sopas normal
}

window.abrirSopasDashboard = function () {
    // Según pedido del usuario, no hay opciones de sopa (es única). Toggle directo.
    const nombreSopa = 'SOPA DEL DÍA';
    const nuevoValor = (seleccionMenu.sopa === nombreSopa) ? 'SIN SOPA' : nombreSopa;
    seleccionarOpcion('SOPA', nuevoValor);
}

function mostrarPaso(pasoNum) {
    const bar = document.getElementById('menuProgressBar');
    const ind = document.getElementById('lblPasoIndicador');
    let percent = 100;

    // Resetear visibilidad
    document.querySelectorAll('.step-container').forEach(el => el.classList.add('d-none'));

    if (currentConfig === 'MENU_COMPLETO' || currentConfig === 'MENU_BASICO') {
        if (pasoNum === 0) { // DASHBOARD (COMPLETO)
            ind.innerText = 'Resumen del Menú';
            document.getElementById('pasoSelector').classList.remove('d-none');
            actualizarDashboardUI();
            percent = 10;
        }
        else if (pasoNum === 0.5) { // ELECCIÓN BÁSICA (LO QUE PIDIÓ EL USUARIO)
            ind.innerText = 'Paso 1 de 2: Acompañamiento';
            document.getElementById('pasoEleccionBasica').classList.remove('d-none');
            document.getElementById('lblResumenMenu').innerText = '¿Sopa o Entrada?';
            percent = 30;
        }
        else if (pasoNum === 1) { // SOLO SOPA (GRID DE SOPAS)
            ind.innerText = currentConfig === 'MENU_BASICO' ? 'Elija la Sopa' : 'Elija la Sopa';
            document.getElementById('pasoSopa').classList.remove('d-none');

            const grid = document.getElementById('gridSopas');
            grid.innerHTML = '';

            // Si es básico y viene de elegir "SOPA", solo mostramos SOPAS
            let opciones = menuOptions['SOPA'] || [];
            document.getElementById('lblResumenMenu').innerText = '1. Seleccione la SOPA';

            opciones.forEach(op => {
                const btn = document.createElement('button');
                btn.className = 'btn btn-white border shadow-sm w-100 py-3 mb-2 rounded-pill text-start ps-4 fw-bold text-uppercase';
                btn.style.color = 'var(--myn-primary)';

                const icon = document.createElement('i');
                icon.className = 'bi bi-cup-hot me-2 fs-5';
                icon.setAttribute('aria-hidden', 'true');
                btn.replaceChildren(icon, document.createTextNode(op.nombre));
                btn.onclick = () => seleccionarOpcion('SOPA', op.nombre);
                grid.appendChild(btn);
            });
            percent = 25;
        }
        else if (pasoNum === 1.5) { // SOLO ENTRADA
            ind.innerText = 'Elija la Entrada';
            document.getElementById('pasoEntrada').classList.remove('d-none');

            const grid = document.getElementById('gridEntradas');
            grid.innerHTML = '';
            const entradas = menuOptions['ENTRADA'] || [];

            entradas.forEach(op => {
                const btn = document.createElement('button');
                btn.className = 'btn btn-white border shadow-sm w-100 py-3 mb-2 rounded-pill text-start ps-4 fw-bold text-uppercase';
                btn.style.color = 'var(--myn-primary)';
                const icon = document.createElement('i');
                icon.className = 'bi bi-basket-fill me-2 fs-5';
                icon.setAttribute('aria-hidden', 'true');
                btn.replaceChildren(icon, document.createTextNode(op.nombre));
                btn.onclick = () => seleccionarOpcion('ENTRADA', op.nombre);
                grid.appendChild(btn);
            });

            let resumen = seleccionMenu.sopa ? `Sopa: ${seleccionMenu.sopa}` : 'Sin Sopa';
            document.getElementById('lblResumenMenu').innerHTML = `<small class="text-muted">${escapeHtml(resumen)}</small> <br> 2. Seleccione la ENTRADA`;
            percent = 50;
        }
        else if (pasoNum === 2) { // SEGUNDO
            ind.innerText = currentConfig === 'MENU_BASICO' ? 'Paso 2 de 2' : 'Elija el Segundo';
            document.getElementById('pasoSegundo').classList.remove('d-none');
            llenarGrid('SEGUNDO', 'gridSegundos');

            let elegidoPrev = seleccionMenu.sopa || seleccionMenu.entrada || 'Nada';
            document.getElementById('lblResumenMenu').innerHTML = `<small class="text-muted">Elegido: ${escapeHtml(elegidoPrev)}</small> <br> ${currentConfig === 'MENU_BASICO' ? '2. Elija el SEGUNDO' : '3. Seleccione el SEGUNDO'}`;
            percent = 75;
        }
        else if (pasoNum === 3) { // BEBIDA
            ind.innerText = 'Elija la Bebida';
            document.getElementById('pasoRefresco').classList.remove('d-none');
            llenarGrid('REFRESCO', 'gridRefrescos');

            let prev = [];
            if (seleccionMenu.sopa) prev.push(seleccionMenu.sopa);
            if (seleccionMenu.entrada) prev.push(seleccionMenu.entrada);
            if (seleccionMenu.segundo) prev.push(seleccionMenu.segundo);
            document.getElementById('lblResumenMenu').innerHTML = `<small class="text-muted">Va: ${escapeHtml(prev.join(' + '))}</small>`;
            percent = 90;
        }

    } else {
        // Modos Simples
        ind.innerText = 'Opción Única';
        if (currentConfig === 'SOLO_SOPA') {
            document.getElementById('pasoSopa').classList.remove('d-none');
            llenarGrid('SOPA', 'gridSopas');
        }
        if (currentConfig === 'SOLO_SEGUNDO') {
            document.getElementById('pasoSegundo').classList.remove('d-none');
            llenarGrid('SEGUNDO', 'gridSegundos');
        }
        if (pasoNum === 99) { // Desayuno
            document.getElementById('pasoDesayuno').classList.remove('d-none');
            llenarGrid('DESAYUNO', 'gridDesayunos');
        }
    }

    if (bar) {
        bar.style.width = percent + '%';
    }
}

function actualizarDashboardUI() {
    // Título según configuración
    const titleDash = document.getElementById('dashTitle');
    if (titleDash) {
        titleDash.innerText = (currentConfig === 'MENU_BASICO') ? 'Almuerzo Básico (3 opciones)' : 'Almuerzo Completo (4 opciones)';
    }

    // Actualizar estados visuales de los apartados
    document.getElementById('resumenSopa').innerText = seleccionMenu.sopa || 'Ninguno';
    document.getElementById('resumenEntrada').innerText = seleccionMenu.entrada || 'Ninguno';
    document.getElementById('resumenSegundo').innerText = seleccionMenu.segundo || 'Ninguno';
    document.getElementById('resumenRefresco').innerText = seleccionMenu.refresco || 'Ninguno';

    // Ocultar Bebida si es Almuerzo Básico (Solo Entrada, Sopa, Segundo)
    const btnBebida = document.getElementById('btnCaterogiaBebida');
    if (btnBebida) {
        if (currentConfig === 'MENU_BASICO') {
            btnBebida.classList.add('d-none');
        } else {
            btnBebida.classList.remove('d-none');
        }
    }

    // Habilitar botón Finalizar solo si hay Segundo (es lo mínimo)
    const btnFin = document.getElementById('btnFinalizarMenu');
    if (btnFin) {
        btnFin.disabled = !seleccionMenu.segundo;
    }

    // Resumen superior
    let elegidos = [];
    if (seleccionMenu.sopa) elegidos.push(seleccionMenu.sopa);
    if (seleccionMenu.entrada) elegidos.push(seleccionMenu.entrada);
    if (seleccionMenu.segundo) elegidos.push(seleccionMenu.segundo);
    if (seleccionMenu.refresco) elegidos.push(seleccionMenu.refresco);

    document.getElementById('lblResumenMenu').innerHTML = elegidos.length > 0 ?
        `<small class="text-muted">Llevas:</small> ${escapeHtml(elegidos.join(' + '))}` :
        'Elija Sopa o Entrada + Segundo...';
}

function llenarGrid(tipo, gridId) {
    const grid = document.getElementById(gridId);
    grid.innerHTML = '';
    const opciones = menuOptions[tipo] || [];

    opciones.forEach(op => {
        const btn = document.createElement('button');
        btn.className = 'btn btn-white border shadow-sm w-100 py-3 mb-2 rounded-pill text-start ps-4 fw-bold text-uppercase';
        btn.style.color = 'var(--myn-primary)';

        const iconByType = {
            SOPA: 'bi-cup-hot',
            ENTRADA: 'bi-basket-fill',
            SEGUNDO: 'bi-egg-fried',
            REFRESCO: 'bi-cup-straw'
        };
        const icon = document.createElement('i');
        icon.className = `bi ${iconByType[tipo] || 'bi-basket-fill'} me-2`;
        icon.setAttribute('aria-hidden', 'true');
        btn.replaceChildren(icon, document.createTextNode(op.nombre));
        btn.onclick = () => seleccionarOpcion(tipo, op.nombre);
        grid.appendChild(btn);
    });

    if (opciones.length === 0) {
        grid.innerHTML = '<div class="alert alert-warning py-2 text-center"><small>No hay opciones hoy.</small></div>';
    }
}

function seleccionarOpcion(tipo, nombre) {
    if (tipo === 'SOPA') {
        seleccionMenu.sopa = (nombre.includes('SIN')) ? null : nombre;
        if (currentConfig === 'MENU_BASICO' && seleccionMenu.sopa) seleccionMenu.entrada = null;
    }
    if (tipo === 'ENTRADA') {
        seleccionMenu.entrada = (nombre.includes('SIN')) ? null : nombre;
        if (currentConfig === 'MENU_BASICO' && seleccionMenu.entrada) seleccionMenu.sopa = null;
    }
    if (tipo === 'SEGUNDO') seleccionMenu.segundo = nombre;
    if (tipo === 'REFRESCO') seleccionMenu.refresco = (nombre.includes('SIN')) ? null : nombre;
    if (tipo === 'DESAYUNO') seleccionMenu.desayuno = nombre;

    actualizarResumenUI();

    if (currentConfig === 'MENU_COMPLETO' || currentConfig === 'MENU_BASICO') {
        mostrarPaso(0); // Volver siempre al Dashboard
    } else {
        cerrarModalYAgregar();
    }
}

function actualizarResumenUI() {
    let partes = [];
    if (seleccionMenu.sopa) partes.push(seleccionMenu.sopa);
    if (seleccionMenu.entrada) partes.push(seleccionMenu.entrada);
    if (seleccionMenu.segundo) partes.push(seleccionMenu.segundo);
    if (seleccionMenu.refresco) partes.push(seleccionMenu.refresco);
    if (seleccionMenu.desayuno) partes.push(seleccionMenu.desayuno);

    document.getElementById('lblResumenMenu').innerText = partes.length > 0 ? partes.join(' + ') : 'Nada seleccionado';
}

function cerrarModalYAgregar() {
    const modalEl = document.getElementById('modalMenuSeleccion');
    const modal = bootstrap.Modal.getInstance(modalEl);
    if (modal) modal.hide();

    let partesNota = [];
    if (seleccionMenu.sopa) partesNota.push(seleccionMenu.sopa);
    if (seleccionMenu.entrada) partesNota.push(seleccionMenu.entrada);
    if (seleccionMenu.segundo) partesNota.push(seleccionMenu.segundo);
    if (seleccionMenu.refresco) partesNota.push(seleccionMenu.refresco);
    if (seleccionMenu.desayuno) partesNota.push(seleccionMenu.desayuno);

    const notaFinal = partesNota.join(' | ');
    const productoConNombreMenu = { ...productoPendiente };
    if (partesNota.length > 0) {
        productoConNombreMenu.nombre = `${productoPendiente.nombre} (${notaFinal})`;
    }

    procesarAgregado(productoConNombreMenu, notaFinal);
}

function quitarDelCarrito(index) {
    carrito.splice(index, 1);
    renderizarCarrito();
}

function cambiarCantidad(index, delta) {
    const item = carrito[index];
    item.cantidad += delta;
    if (item.cantidad <= 0) {
        quitarDelCarrito(index);
    } else {
        renderizarCarrito();
    }
}

function renderizarCarrito() {
    const tbody = document.getElementById('cartBody');
    tbody.innerHTML = '';
    let subtotal = 0;
    let count = 0; // Total de items para badge

    carrito.forEach((item, index) => {
        const totalLinea = item.precio * item.cantidad;
        subtotal += totalLinea;
        count += item.cantidad;

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>
                <div class="text-truncate" style="max-width: 150px;">${escapeHtml(item.nombre)}</div>
                <small class="text-muted ${POS_CAN_EDIT_PRICE ? 'editable-price' : ''}" ${POS_CAN_EDIT_PRICE ? `onclick="editarPrecio(${index}, this)"` : ''}>
                    S/ ${item.precio.toFixed(2)}
                </small>
            </td>
            <td>
                <div class="btn-group btn-group-sm">
                    <button class="btn btn-outline-secondary" onclick="cambiarCantidad(${index}, -1)">-</button>
                    <span class="btn btn-light disabled" style="width: 40px">${item.cantidad}</span>
                    <button class="btn btn-outline-secondary" onclick="cambiarCantidad(${index}, 1)">+</button>
                </div>
            </td>
            <td class="text-end fw-bold">S/ ${totalLinea.toFixed(2)}</td>
            <td class="text-end">
                <button class="btn btn-sm btn-link text-danger" onclick="quitarDelCarrito(${index})">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;
        tbody.appendChild(tr);
    });

    if (carrito.length === 0) {
        tbody.innerHTML = '<tr><td colspan="4" class="myn-cart-empty"><i class="bi bi-bag" aria-hidden="true"></i><span>Tu carrito está vacío</span><small>Selecciona un producto para agregarlo.</small></td></tr>';
    }

    const cartItemCount = document.getElementById('cartItemCount');
    if (cartItemCount) cartItemCount.textContent = count === 1 ? '1 producto' : `${count} productos`;

    // Update Desktop Totals
    document.getElementById('cartSubtotal').innerText = 'S/ ' + subtotal.toFixed(2);
    document.getElementById('cartTotal').innerText = 'S/ ' + subtotal.toFixed(2);
    document.getElementById('cartTotalFinal').textContent = subtotal.toFixed(2);

    // Update Mobile Bottom Bar
    const mobileTotal = document.getElementById('mobileTotal');
    const mobileCount = document.getElementById('mobileCount');
    if (mobileTotal) mobileTotal.innerText = 'S/ ' + subtotal.toFixed(2);
    if (mobileCount) mobileCount.innerText = count;
}

// Mobile UI Toggles
function mostrarCarritoMobile() {
    document.getElementById('panelProductos').classList.add('d-none');
    document.getElementById('panelProductos').classList.remove('d-flex');

    const cart = document.getElementById('panelCarrito');
    cart.classList.remove('d-none');
    cart.classList.add('d-flex'); // Ensure flex is restored

    // Hide bottom bar when in cart
    document.getElementById('mobileBottomBar').classList.add('d-none');
    document.getElementById('mobileBottomBar').classList.remove('d-flex');
}

function mostrarProductosMobile() {
    const cart = document.getElementById('panelCarrito');
    cart.classList.add('d-none');
    cart.classList.remove('d-flex');

    const prod = document.getElementById('panelProductos');
    prod.classList.remove('d-none');
    prod.classList.add('d-flex');

    // Show bottom bar when in products
    const bar = document.getElementById('mobileBottomBar');
    bar.classList.remove('d-none');
    bar.classList.add('d-flex');
}

function editarPrecio(index, element) {
    if (!POS_CAN_EDIT_PRICE) return;
    const item = carrito[index];
    const input = document.createElement('input');
    input.type = 'number';
    input.step = '0.01';
    input.className = 'input-precio-inline';
    input.value = item.precio.toFixed(2);

    // Al presionar Enter o perder el foco, guardar
    const finalizarEdicion = () => {
        const nuevoPrecio = parseFloat(input.value) || 0;
        if (nuevoPrecio >= 0) {
            item.precio = nuevoPrecio;
            renderizarCarrito();
        } else {
            renderizarCarrito(); // Restaurar si es inválido
        }
    };

    input.onkeydown = (e) => {
        if (e.key === 'Enter') finalizarEdicion();
        if (e.key === 'Escape') renderizarCarrito();
    };

    input.onblur = finalizarEdicion;

    element.parentNode.replaceChild(input, element);
    input.focus();
    input.select();
}

function limpiarCarrito() {
    if (confirm('¿Desea limpiar el carrito?')) {
        carrito = [];
        sessionStorage.removeItem('pos_edit_correlativo');
        window.editCorrelativo = null;
        renderizarCarrito();
    }
}

let isProcessingVenta = false;

function enviarPedidoMesa() {
    if (isProcessingVenta) return;
    if (carrito.length === 0) {
        alert('El carrito está vacío');
        return;
    }

    if (!MESA_ID || MESA_ID === '') {
        alert('Este pedido no pertenece a ninguna mesa.');
        return;
    }

    const data = {
        mesa_id: MESA_ID,
        items: carrito,
        csrf_token: POS_CSRF_TOKEN
    };

    isProcessingVenta = true;
    fetch(BASE_URL + '/pos/guardar_pedido_mesa', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                alert('El pedido fue enviado a cocina.');
                carrito = [];
                renderizarCarrito();
                imprimirComandaEnPagina(BASE_URL + '/ticket/comanda/' + res.pedido_id).catch(() => {});
            } else {
                alert('Ups: ' + (res.error || 'No se pudo enviar el pedido.'));
            }
        })
        .catch(err => {
            console.error('Error:', err);
            alert('Error de conexión al servidor.');
        })
        .finally(() => {
            isProcessingVenta = false;
        });
}

function cancelarPedido() {
    limpiarCarrito();
    sessionStorage.removeItem('pos_edit_correlativo');
    window.editCorrelativo = null;
}

let pagos = [];

function pagar(esMesa = false) {

    if (carrito.length === 0) {
        alert('El carrito está vacío');
        return;
    }

    const totalEl = document.getElementById('cartTotalFinal');
    if (!totalEl) {
        console.error("No se encontró el elemento 'cartTotalFinal'");
        return;
    }

    const total = parseFloat(totalEl.textContent) || 0;

    // Initialize new modal fields
    const modalTotalPagarEl = document.getElementById('modalTotalPagar');
    const txtEfectivoEl = document.getElementById('txtEfectivoRecibido');
    const txtYapeEl = document.getElementById('txtYape');
    const lblFaltanteEl = document.getElementById('lblFaltante');

    if (modalTotalPagarEl) modalTotalPagarEl.innerText = total.toFixed(2);
    if (txtEfectivoEl) txtEfectivoEl.value = '';
    if (txtYapeEl) txtYapeEl.value = '';
    if (lblFaltanteEl) {
        lblFaltanteEl.innerText = 'S/ ' + total.toFixed(2);
        lblFaltanteEl.style.color = '#f44336'; // Red for faltante
        lblFaltanteEl.previousElementSibling.innerText = 'FALTANTE';
    }

    // Disable confirm button initially
    const btnConfirmar = document.getElementById('btnConfirmarVenta');
    if (btnConfirmar) btnConfirmar.disabled = true;

    const modalEl = document.getElementById('modalPago');
    if (modalEl) {
        let modal = bootstrap.Modal.getInstance(modalEl);
        if (!modal) {
            modal = new bootstrap.Modal(modalEl);
        }
        modal.show();
    } else {
        console.error("No se encontró el modal 'modalPago'");
    }
}

// New functions for redesigned payment modal
function setMonto(monto) {
    const totalEl = document.getElementById('cartTotalFinal');
    const total = parseFloat(totalEl.textContent) || 0;
    const txtEfectivo = document.getElementById('txtEfectivoRecibido');

    if (txtEfectivo) {
        txtEfectivo.value = monto.toFixed(2);
        calcularVueltoNuevo();
    }
}

function setMontoExacto() {
    const totalEl = document.getElementById('cartTotalFinal');
    const total = parseFloat(totalEl.textContent) || 0;
    const txtEfectivo = document.getElementById('txtEfectivoRecibido');

    if (txtEfectivo) {
        txtEfectivo.value = total.toFixed(2);
        calcularVueltoNuevo();
    }
}

function calcularVueltoNuevo() {
    const totalEl = document.getElementById('cartTotalFinal');
    const total = parseFloat(totalEl.textContent) || 0;

    const efectivo = parseFloat(document.getElementById('txtEfectivoRecibido').value) || 0;
    const yape = parseFloat(document.getElementById('txtYape').value) || 0;

    const totalPagado = efectivo + yape;
    const diferencia = totalPagado - total;

    const lblFaltante = document.getElementById('lblFaltante');
    const btnConfirmar = document.getElementById('btnConfirmarVenta');

    if (diferencia >= 0) {
        // Vuelto (change to give back)
        lblFaltante.innerHTML = 'S/ ' + diferencia.toFixed(2);
        lblFaltante.style.color = '#4caf50'; // Green for positive
        lblFaltante.previousElementSibling.innerText = 'VUELTO';
        if (btnConfirmar) btnConfirmar.disabled = false;
    } else {
        // Faltante (still owed)
        lblFaltante.innerHTML = 'S/ ' + Math.abs(diferencia).toFixed(2);
        lblFaltante.style.color = '#f44336'; // Red for negative
        lblFaltante.previousElementSibling.innerText = 'FALTANTE';
        if (btnConfirmar) btnConfirmar.disabled = true;
    }
}

function finalizarVentaNuevo() {
    if (isProcessingVenta) return;
    if (carrito.length === 0) return;

    const totalVenta = parseFloat(document.getElementById('cartTotalFinal').textContent);
    const efectivo = parseFloat(document.getElementById('txtEfectivoRecibido').value) || 0;
    const yape = parseFloat(document.getElementById('txtYape').value) || 0;

    const totalPagado = efectivo + yape;

    if (totalPagado < totalVenta) {
        alert('El monto pagado es menor al total.');
        return;
    }

    // Build pagos array from the different payment methods
    const pagos = [];
    if (efectivo > 0) {
        pagos.push({ metodo: 'EFECTIVO', monto: efectivo });
    }
    if (yape > 0) {
        pagos.push({ metodo: 'YAPE', monto: yape });
    }

    const tipoComprobante = document.querySelector('input[name="tipoComprobante"]:checked').value;
    const documentoCliente = document.getElementById('clienteDocumento').value;
    const nombreCliente = document.getElementById('clienteNombre').value || 'Cliente General';
    const direccionCliente = document.getElementById('clienteDireccion') ? document.getElementById('clienteDireccion').value.trim() : '';

    // Validación Sunat
    if (tipoComprobante === 'FACTURA') {
        if (documentoCliente.length !== 11) {
            alert('Para FACTURA se requiere un RUC válido de 11 dígitos.');
            return;
        }
        if (nombreCliente.length < 3 || nombreCliente === 'Cliente General') {
            alert('Para FACTURA se requiere la Razón Social del cliente.');
            return;
        }
    }
    if (tipoComprobante === 'BOLETA' && totalVenta >= 700) {
        if (documentoCliente.length < 8) {
            alert('Para montos mayores a S/ 700 en BOLETA, se requiere DNI/RUC.');
            return;
        }
    }

    const btnConfirmar = document.getElementById('btnConfirmarVenta');
    if (btnConfirmar) {
        btnConfirmar.disabled = true;
        btnConfirmar.dataset.originalText = btnConfirmar.innerHTML;
        btnConfirmar.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Procesando...';
    }

    const selectSerie = document.getElementById('selectSerie');
    const inputCorrelativo = document.getElementById('inputCorrelativo');
    const bloqueCorr = document.getElementById('bloqueSerieCorrelativo');
    const usarSC = bloqueCorr && !bloqueCorr.classList.contains('d-none');

    const data = {
        items: carrito,
        csrf_token: POS_CSRF_TOKEN,
        total: totalVenta,
        pagos: pagos,
        monto_recibido: totalPagado,
        cliente: nombreCliente,
        cliente_documento: documentoCliente,
        cliente_direccion: direccionCliente,
        tipo_comprobante: tipoComprobante,
        mesa_id: (typeof MESA_ID !== 'undefined' && MESA_ID !== '') ? MESA_ID : null,
        serie: usarSC && selectSerie ? selectSerie.value : null,
        correlativo: usarSC && inputCorrelativo ? inputCorrelativo.value : null
    };


    isProcessingVenta = true;
    fetch(BASE_URL + '/pos/procesar_venta', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                sessionStorage.removeItem('pos_edit_correlativo');
                window.editCorrelativo = null;

                carrito = [];
                renderizarCarrito();
                mostrarResultadoVenta(res, tipoComprobante);
            } else {
                alert('Error: ' + res.error);
            }
        })
        .catch(err => {
            console.error('Error:', err);
            alert('Error al procesar la venta.');
        })
        .finally(() => {
            isProcessingVenta = false;
            const btnConfirmar = document.getElementById('btnConfirmarVenta');
            if (btnConfirmar && btnConfirmar.hasAttribute('disabled')) {
                btnConfirmar.disabled = false;
                btnConfirmar.innerHTML = btnConfirmar.dataset.originalText || 'RESOLVER PENDIENTES';
            }
        });
}


function agregarPago() {
    const metodo = document.getElementById('cboMetodoPago').value;
    const monto = parseFloat(document.getElementById('txtMontoPago').value) || 0;

    if (monto <= 0) return;

    pagos.push({ metodo, monto });
    actualizarTablaPagos();

    // Resetear input para el siguiente pago si falta
    const total = parseFloat(document.getElementById('cartTotalFinal').innerText);
    let pagado = pagos.reduce((acc, p) => acc + p.monto, 0);
    let falta = total - pagado;
    document.getElementById('txtMontoPago').value = falta > 0 ? falta.toFixed(2) : '0.00';
}

function eliminarPago(index) {
    pagos.splice(index, 1);
    actualizarTablaPagos();
}

function actualizarTablaPagos() {
    const tbody = document.getElementById('tblPagos');
    tbody.innerHTML = '';

    let totalPagado = 0;
    pagos.forEach((p, i) => {
        totalPagado += p.monto;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${p.metodo}</td>
            <td class="text-end">S/ ${p.monto.toFixed(2)}</td>
            <td class="text-end">
                <button class="btn btn-sm text-danger" onclick="eliminarPago(${i})"><i class="bi bi-x-lg"></i></button>
            </td>
        `;
        tbody.appendChild(tr);
    });

    const totalVenta = parseFloat(document.getElementById('cartTotalFinal').textContent);
    const vuelto = totalPagado - totalVenta;

    document.getElementById('lblVuelto').innerText = 'S/ ' + (vuelto > 0 ? vuelto.toFixed(2) : '0.00');

    const btnConfirmar = document.getElementById('btnConfirmarVenta');
    if (btnConfirmar) {
        // Usar un margen pequeño para evitar errores de coma flotante
        btnConfirmar.disabled = (totalPagado < (totalVenta - 0.01));
    }
}

function finalizarVenta() {
    if (isProcessingVenta) return;
    if (carrito.length === 0) return;

    const totalVenta = parseFloat(document.getElementById('cartTotalFinal').textContent);
    const totalPagado = pagos.reduce((acc, p) => acc + p.monto, 0);

    if (totalPagado < totalVenta) {
        alert('El monto pagado es menor al total.');
        return;
    }

    const btnConfirmar = document.getElementById('btnConfirmarVenta');
    if (btnConfirmar) {
        btnConfirmar.disabled = true;
        btnConfirmar.dataset.originalText = btnConfirmar.innerHTML;
        btnConfirmar.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Procesando...';
    }

    const data = {
        items: carrito,
        csrf_token: POS_CSRF_TOKEN,
        total: totalVenta,
        pagos: pagos,
        monto_recibido: totalPagado,
        cliente: document.getElementById('clienteNombre').value || 'Cliente General',
        mesa_id: (typeof MESA_ID !== 'undefined' && MESA_ID !== '') ? MESA_ID : null
    };

    isProcessingVenta = true;
    fetch(BASE_URL + '/pos/procesar_venta', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
        .then(res => res.json())
        .then(res => {
            if (res.success) {
                carrito = [];
                renderizarCarrito();
                mostrarResultadoVenta(res, 'TICKET');
            } else {
                alert('Error: ' + res.error);
            }
        })
        .catch(err => {
            console.error('Error:', err);
            alert('Error al procesar la venta.');
        })
        .finally(() => {
            isProcessingVenta = false;
            const btnConfirmar = document.getElementById('btnConfirmarVenta');
            if (btnConfirmar && btnConfirmar.hasAttribute('disabled')) {
                btnConfirmar.disabled = false;
                btnConfirmar.innerHTML = btnConfirmar.dataset.originalText || 'RESOLVER PENDIENTES';
            }
        });
}
