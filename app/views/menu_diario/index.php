<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container-fluid mt-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h3 class="fw-bold text-primary mb-0"><i class="bi bi-calendar-check"></i> Menú diario</h3>
            <p class="text-muted mb-0">Gestione los platos disponibles para: <span class="fw-bold text-dark"><?= date('d/m/Y') ?></span></p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/pos" class="btn btn-primary"><i class="bi bi-shop"></i> Ir a Vender</a>
        </div>
    </div>

    <div class="row h-100">
        
        <!-- COLUMNA IZQUIERDA: BIBLIOTECA (MIS PLATOS) -->
        <div class="col-md-5 col-lg-4">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-book"></i> Biblioteca de Platos</h6>
                    <button class="btn btn-sm btn-light py-0" id="btnAbrirModal">
                        <i class="bi bi-plus-lg"></i> Nuevo
                    </button>
                </div>
                <div class="card-body bg-light p-2 d-flex flex-column" style="height: 70vh;">
                    
                    <!-- Buscador -->
                    <div class="input-group input-group-sm mb-2">
                        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                        <input type="search" class="form-control" id="txtBuscarPlato" placeholder="Buscar en biblioteca..." aria-label="Buscar plato en biblioteca" oninput="filtrarBiblioteca()">
                    </div>

                    <!-- Lista con Scroll -->
                    <div class="overflow-auto flex-grow-1" id="contenedorBiblioteca">
                        <!-- Se llena con JS -->
                        <div class="text-center py-5 text-muted">Cargando biblioteca...</div>
                    </div>
                    <p id="bibliotecaSinResultados" class="text-muted small mt-2 mb-0" role="status" hidden>No se encontraron platos para esa búsqueda.</p>
                </div>
            </div>
        </div>

        <!-- FLECHAS CENTRALES (Solo decorativo en Desktop) -->
        <div class="col-md-1 d-none d-md-flex align-items-center justify-content-center">
            <div class="text-muted text-center">
                <i class="bi bi-chevron-double-right fs-1"></i>
                <div style="font-size: 0.8rem;">Agregar al Día</div>
            </div>
        </div>

        <!-- COLUMNA DERECHA: MENÚ DE HOY -->
        <div class="col-md-6 col-lg-7">
            <div class="card shadow border-primary h-100">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0 fw-bold"><i class="bi bi-check2-circle"></i> Disponible Hoy en POS</h6>
                </div>
                <div class="card-body p-3 bg-white d-flex flex-column" style="height: 70vh; overflow-y: auto;">
                    
                    <div class="alert alert-info py-2 mb-3">
                        <small><i class="bi bi-info-circle"></i> Marque los platos de la izquierda o use el botón (+) para agregarlos aquí.</small>
                    </div>
                    <p id="estadoMenuHoy" class="small text-muted" role="status">Cargando menú...</p>

                    <!-- SECCIÓN SOPAS -->
                    <h6 class="fw-bold text-primary border-bottom pb-1">SOPAS / ENTRADAS</h6>
                    <div id="hoySopas" class="mb-3 row g-2"></div>

                    <!-- SECCIÓN SEGUNDOS -->
                    <h6 class="fw-bold text-success border-bottom pb-1">SEGUNDOS (PLATOS DE FONDO)</h6>
                    <div id="hoySegundos" class="mb-3 row g-2"></div>

                    <!-- SECCIÓN DESAYUNOS -->
                    <h6 class="fw-bold text-warning border-bottom pb-1">DESAYUNOS</h6>
                    <div id="hoyDesayunos" class="mb-3 row g-2"></div>
                    
                    <!-- SECCIÓN BEBIDAS -->
                    <h6 class="fw-bold text-info border-bottom pb-1">BEBIDAS / EXTRAS</h6>
                    <div id="hoyRefrescos" class="mb-3 row g-2"></div>

                </div>
            </div>
        </div>

    </div>
</div>

<!-- Modal Crear Nuevo Plato en Biblioteca -->
<div class="modal fade" id="modalCrearPlato" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content">
      <div class="modal-header bg-dark text-white py-2">
        <h6 class="modal-title">Nuevo Plato</h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-2">
            <label class="form-label small">Nombre del Plato</label>
            <input type="text" class="form-control" id="newPlatoNombre" placeholder="Ej: Lentejas con Carne">
        </div>
        <div class="mb-3">
            <label class="form-label small">Tipo</label>
            <select class="form-select" id="newPlatoTipo">
                <option value="SEGUNDO">Segundo</option>
                <option value="SOPA">Sopa</option>
                <option value="DESAYUNO">Desayuno</option>
                <option value="REFRESCO">Bebida / Extra</option>
            </select>
        </div>
        <div class="d-grid">
            <button class="btn btn-primary" id="btnGuardarPlato">Guardar en Biblioteca</button>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>

<script>
const MENU_CSRF_TOKEN = '<?= Csrf::getToken() ?>';
const escapeMenuHtml = value => String(value).replace(/[&<>"']/g, char => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[char]));
// Variables Globales
let biblioteca = [];
let menuHoy = [];
let modalCrearInstance = null;

document.addEventListener('DOMContentLoaded', () => {
    console.log('Inicializando Configuración de Menú...');
    cargarTodo();
    
    // Asignar evento al botón de guardar manualmente
    const btn = document.getElementById('btnGuardarPlato');
    if(btn) {
        btn.addEventListener('click', guardarNuevoPlato);
    } else {
        console.error('Botón btnGuardarPlato no encontrado');
    }

    // Asignar evento al botón de abrir modal
    const btnAbrir = document.getElementById('btnAbrirModal');
    if(btnAbrir) {
        btnAbrir.addEventListener('click', abrirModalCrearPlato);
    } else {
        console.error('Botón btnAbrirModal no encontrado');
    }
});

function cargarTodo() {
    // Cargar ambas listas en paralelo
    Promise.all([
        fetch('<?= BASE_URL ?>/menu_diario/ajax_library_list').then(r => { if (!r.ok) throw new Error(); return r.json(); }),
        fetch('<?= BASE_URL ?>/menu_diario/ajax_get_today').then(r => { if (!r.ok) throw new Error(); return r.json(); })
    ]).then(([libData, hoyData]) => {
        if (!Array.isArray(libData) || !Array.isArray(hoyData)) throw new Error();
        biblioteca = libData;
        menuHoy = hoyData;
        renderizarBiblioteca();
        renderizarHoy();
        filtrarBiblioteca();
    }).catch(() => {
        document.getElementById('contenedorBiblioteca').textContent = 'No se pudo cargar la biblioteca. Actualiza la página para reintentar.';
        document.getElementById('estadoMenuHoy').textContent = 'No se pudo cargar el menú de hoy. Actualiza la página para reintentar.';
        ['hoySopas', 'hoySegundos', 'hoyDesayunos', 'hoyRefrescos'].forEach(id => { document.getElementById(id).textContent = ''; });
        document.getElementById('bibliotecaSinResultados').hidden = true;
    });
}

// --- RENDERIZADO BIBLIOTECA ---
function renderizarBiblioteca() {
    const contenedor = document.getElementById('contenedorBiblioteca');
    contenedor.innerHTML = '';

    // Agrupar por tipo para ordenar visualmente
    const grupos = { 'SOPA': [], 'SEGUNDO': [], 'DESAYUNO': [], 'REFRESCO': [] };
    
    biblioteca.forEach(plato => {
        if(grupos[plato.tipo]) grupos[plato.tipo].push(plato);
    });
    if (biblioteca.length === 0) contenedor.textContent = 'Aún no hay platos. Usa «Nuevo» para agregar uno.';

    // Renderizar por grupos
    for (const [tipo, items] of Object.entries(grupos)) {
        if (items.length === 0) continue;

        const titulo = document.createElement('div');
        titulo.className = 'bg-secondary text-white px-2 py-1 small fw-bold mt-2 rounded-top';
        titulo.innerText = tipo;
        contenedor.appendChild(titulo);

        const lista = document.createElement('div');
        lista.className = 'list-group list-group-flush shadow-sm mb-2';
        
        items.forEach(item => {
            // Verificar si ya está en el menú de hoy
            const estaEnHoy = menuHoy.some(h => h.nombre === item.nombre && h.tipo === item.tipo);
            
            const btn = document.createElement('button');
            btn.className = `list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2 ${estaEnHoy ? 'bg-light text-muted' : ''}`;
            btn.innerHTML = `
                <span>${escapeMenuHtml(item.nombre)}</span>
                ${estaEnHoy 
                    ? '<span class="badge bg-success"><i class="bi bi-check"></i></span>' 
                    : '<i class="bi bi-plus-circle text-primary"></i>'}
            `;
            
            if (!estaEnHoy) {
                btn.onclick = () => agregarAlDia(item.tipo, item.nombre);
            }
            
            // Botón eliminar de biblioteca (pequeño y discreto)
            /*
            const delBtn = document.createElement('i');
            delBtn.className = 'bi bi-trash text-danger ms-2';
            delBtn.style.cursor = 'pointer';
            delBtn.onclick = (e) => { e.stopPropagation(); eliminarDeBiblioteca(item.id); };
            */

            lista.appendChild(btn);
        });
        contenedor.appendChild(lista);
    }
}

function filtrarBiblioteca() {
    const texto = document.getElementById('txtBuscarPlato').value.trim().toLocaleLowerCase();
    const items = document.querySelectorAll('#contenedorBiblioteca .list-group-item');
    let visibles = 0;
    items.forEach(item => {
        const nombre = item.querySelector('span').innerText.toLowerCase();
        if(nombre.includes(texto)) {
            item.style.display = 'flex';
            visibles++;
        } else {
            item.style.display = 'none';
        }
    });
    document.getElementById('bibliotecaSinResultados').hidden = !texto || visibles > 0 || items.length === 0;
}

// --- RENDERIZADO MENÚ DE HOY ---
function renderizarHoy() {
    document.getElementById('estadoMenuHoy').textContent = menuHoy.length === 0 ? 'Aún no hay platos para hoy. Agrégalos desde la biblioteca.' : `${menuHoy.length} platos disponibles hoy.`;
    // Limpiar contenedores
    document.getElementById('hoySopas').innerHTML = '';
    document.getElementById('hoySegundos').innerHTML = '';
    document.getElementById('hoyDesayunos').innerHTML = '';
    document.getElementById('hoyRefrescos').innerHTML = '';

    menuHoy.forEach(item => {
        const card = document.createElement('div');
        card.className = 'col-md-6 col-lg-4';
        
        let borde = 'border-secondary';
        if(item.tipo === 'SOPA') borde = 'border-primary';
        if(item.tipo === 'SEGUNDO') borde = 'border-success';
        
        card.innerHTML = `
            <div class="card ${borde} shadow-sm h-100">
                <div class="card-body p-2 d-flex justify-content-between align-items-center">
                    <span class="fw-medium text-truncate" title="${escapeMenuHtml(item.nombre)}">${escapeMenuHtml(item.nombre)}</span>
                    <button class="btn btn-sm btn-outline-danger border-0" onclick="quitarDelDia(${item.id})">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            </div>
        `;

        if(item.tipo === 'SOPA') document.getElementById('hoySopas').appendChild(card);
        else if(item.tipo === 'SEGUNDO') document.getElementById('hoySegundos').appendChild(card);
        else if(item.tipo === 'DESAYUNO') document.getElementById('hoyDesayunos').appendChild(card);
        else document.getElementById('hoyRefrescos').appendChild(card);
    });
}

// --- ACCIONES ---

function abrirModalCrearPlato() {
    try {
        const el = document.getElementById('modalCrearPlato');
        if (!modalCrearInstance) {
            // VERIFICACIÓN CRÍTICA: BOOTSTRAP
            if (typeof bootstrap === 'undefined') {
                throw new Error('Bootstrap no está cargado');
            }
            modalCrearInstance = new bootstrap.Modal(el);
        }
        modalCrearInstance.show();
        setTimeout(() => document.getElementById('newPlatoNombre').focus(), 500);
    } catch (e) {
        console.error('ERROR AL ABRIR MODAL:', e);
        alert('Error: No se pudo cargar la ventana. Verifica la consola.');
    }
}

function guardarNuevoPlato() {
    const nombre = document.getElementById('newPlatoNombre').value.trim();
    const tipo = document.getElementById('newPlatoTipo').value;
    
    if(!nombre) {
        alert('Por favor, escriba un nombre para el plato.');
        return;
    }

    const btnGuardar = document.getElementById('btnGuardarPlato');
    const txtOriginal = btnGuardar.innerText;
    btnGuardar.disabled = true;
    btnGuardar.innerText = 'Guardando...';

    fetch('<?= BASE_URL ?>/menu_diario/ajax_library_create', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ nombre, tipo, csrf_token: MENU_CSRF_TOKEN })
    })
    .then(r => r.text()) // Leemos como texto primero para ver si hay errores PHP
    .then(text => {
        console.log('Respuesta cruda del servidor:', text);
        try {
            return JSON.parse(text);
        } catch (e) {
            throw new Error('Respuesta del servidor no es JSON válido: ' + text.substring(0, 100));
        }
    })
    .then(res => {
        btnGuardar.disabled = false;
        btnGuardar.innerText = txtOriginal;

        if(res.success) {
            document.getElementById('newPlatoNombre').value = '';
            modalCrearInstance.hide();
            cargarTodo(); 
        } else {
            alert('Error: ' + (res.error || 'No se pudo guardar.'));
        }
    })
    .catch(err => {
        console.error(err);
        alert('Error conectando a: <?= BASE_URL ?>/menu_diario/ajax_library_create\nRevise la consola para más detalles.');
        btnGuardar.disabled = false;
        btnGuardar.innerText = txtOriginal;
    });
}

function agregarAlDia(tipo, nombre) {
    fetch('<?= BASE_URL ?>/menu_diario/ajax_save', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ tipo, nombre, csrf_token: MENU_CSRF_TOKEN })
    })
    .then(r => r.json())
    .then(res => {
        if(res.success) {
            cargarTodo();
        } else {
            alert('Error al agregar');
        }
    }).catch(() => alert('No se pudo agregar el plato. Revisa la conexión e inténtalo de nuevo.'));
}

function quitarDelDia(id) {
    if(!confirm('¿Quitar del menú de hoy?')) return;

    fetch('<?= BASE_URL ?>/menu_diario/ajax_delete', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ id, csrf_token: MENU_CSRF_TOKEN })
    })
    .then(r => r.json())
    .then(res => {
        if(res.success) {
            cargarTodo();
        } else {
            alert('Error al quitar');
        }
    }).catch(() => alert('No se pudo quitar el plato. Revisa la conexión e inténtalo de nuevo.'));
}

function eliminarDeBiblioteca(id) {
    if(!confirm('¿Eliminar PERMANENTEMENTE de la biblioteca?')) return;
     fetch('<?= BASE_URL ?>/menu_diario/ajax_library_delete', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ id, csrf_token: MENU_CSRF_TOKEN })
    })
    .then(r => r.json())
    .then(res => {
        if(res.success) cargarTodo();
    });
}
</script>
