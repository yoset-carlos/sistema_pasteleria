<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-4">
    <div class="row mb-5 fade-in align-items-end g-3">
        <div class="col-lg-4">
            <h2 class="display-5 fw-bold mb-1" style="color: var(--bakery-chocolate); font-family: 'Playfair Display';">Salón Principal</h2>
            <p class="text-muted fs-5 mb-0" style="font-family: 'Quicksand';">Consulta las mesas y sus pedidos pendientes</p>
        </div>
        
        <div class="col-lg-8">
            <div class="glass-card border-0 p-3 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-3">
                <!-- Leyenda Pro -->
                <div class="d-flex gap-3 align-items-center bg-white bg-opacity-50 px-3 py-2 rounded-pill border">
                    <div class="d-flex align-items-center gap-2">
                        <span class="rounded-circle" style="width: 12px; height: 12px; background: #0DCAF0; box-shadow: 0 0 10px rgba(13, 202, 240, 0.5);"></span>
                        <small class="fw-bold text-muted">LIBRE</small>
                    </div>
                    <div class="vr h-50 my-auto text-muted opacity-25"></div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="rounded-circle" style="width: 12px; height: 12px; background: #FF6B6B; box-shadow: 0 0 10px rgba(255, 107, 107, 0.5);"></span>
                        <small class="fw-bold text-muted">OCUPADA</small>
                    </div>
                    <div class="vr h-50 my-auto text-muted opacity-25"></div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="rounded-circle" style="width: 12px; height: 12px; background: #FFC107; box-shadow: 0 0 10px rgba(255, 193, 7, 0.5);"></span>
                        <small class="fw-bold text-muted">COBRAR</small>
                    </div>
                </div>

                <!-- Acciones -->
                <div class="d-flex gap-2 ms-auto">
                    <?php if (Auth::hasRole(['ADMIN', 'CAJERO'])): ?>
                    <button class="btn btn-outline-danger btn-sm rounded-pill px-3 py-2 d-flex align-items-center gap-2 border-opacity-25" data-bs-toggle="modal" data-bs-target="#modalGestionMesas">
                        <i class="bi bi-trash3 fs-6"></i> <span>Gestionar mesas</span>
                    </button>
                    <a href="<?= BASE_URL ?>/mesas/crear" class="btn btn-primary rounded-pill px-4 py-2 d-flex align-items-center gap-2 shadow-sm border-0" style="background: linear-gradient(135deg, var(--bakery-pink), var(--bakery-coral));">
                        <i class="bi bi-plus-lg fs-5"></i> <span class="fw-bold">Añadir Mesa</span>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php if(isset($_GET['success']) && $_GET['success'] === 'eliminado'): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-pill shadow-sm border-0 mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> Mesa eliminada correctamente.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if(isset($_GET['error']) && $_GET['error'] === 'ocupada'): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-pill shadow-sm border-0 mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> No se puede eliminar la mesa porque tiene un pedido abierto.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php
    $resumenMesas = ['libre' => 0, 'ocupada' => 0, 'cobrar' => 0, 'otro' => 0];
    foreach ($mesas as $mesaResumen) {
        $estadoResumen = strtolower(trim($mesaResumen->estado));
        $grupoResumen = in_array($estadoResumen, ['por cobrar', 'cobro_pendiente'], true) ? 'cobrar' : (in_array($estadoResumen, ['libre', 'ocupada'], true) ? $estadoResumen : 'otro');
        $resumenMesas[$grupoResumen]++;
    }
    ?>
    <div class="mesa-filtros mb-4" role="group" aria-label="Filtrar mesas por estado">
        <button type="button" class="btn btn-sm btn-primary" data-filtro-mesa="todas" aria-pressed="true">Todas <strong><?= count($mesas) ?></strong></button>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-filtro-mesa="libre" aria-pressed="false">Libres <strong><?= $resumenMesas['libre'] ?></strong></button>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-filtro-mesa="ocupada" aria-pressed="false">Ocupadas <strong><?= $resumenMesas['ocupada'] ?></strong></button>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-filtro-mesa="cobrar" aria-pressed="false">Por cobrar <strong><?= $resumenMesas['cobrar'] ?></strong></button>
        <span class="small text-muted">Actualiza la página para consultar cambios recientes.</span>
    </div>
    <p id="mesasSinResultados" class="text-muted" role="status" hidden>No hay mesas en este estado.</p>
    <?php if (empty($mesas)): ?><p class="text-muted">Aún no hay mesas. Usa «Añadir mesa» para comenzar.</p><?php endif; ?>
    <div class="row g-4" id="listadoMesas">
        <?php foreach($mesas as $mesa): ?>
            <?php 
                // Mapeo de estados a clases visuales
                $estadoClass = match(strtolower($mesa->estado)) {
                    'libre' => 'mesa-libre',
                    'ocupada' => 'mesa-ocupada',
                    'por cobrar', 'cobro_pendiente' => 'mesa-cobrar',
                    default => 'mesa-libre'
                };
                
            ?>
        
            <div class="col-6 col-md-4 col-lg-3" data-estado-mesa="<?= $estadoClass === 'mesa-cobrar' ? 'cobrar' : ($estadoClass === 'mesa-ocupada' ? 'ocupada' : (strtolower(trim($mesa->estado)) === 'libre' ? 'libre' : 'otro')) ?>">
                <div class="card h-100 shadow-sm border-0 mesa-card <?= $estadoClass ?> position-relative" role="button" tabindex="0" aria-label="Abrir <?= htmlspecialchars((string)$mesa->nombre, ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars((string)$mesa->estado, ENT_QUOTES, 'UTF-8') ?>"
                     onclick="gestionarMesa(<?= $mesa->id ?>)" onkeydown="if(event.key === 'Enter' || event.key === ' '){event.preventDefault(); gestionarMesa(<?= $mesa->id ?>);}">
                    
                    <div class="card-body d-flex flex-column justify-content-center align-items-start p-4">
                        <span class="mesa-state-icon" aria-hidden="true"><i class="bi bi-table"></i></span>
                        
                        <h4 class="fw-bold mb-1"><?= htmlspecialchars((string)$mesa->nombre, ENT_QUOTES, 'UTF-8') ?></h4>
                        
                        <span class="badge rounded-pill fw-bold text-uppercase px-3 py-2 mt-2 status-badge" style="font-size: 0.65rem; letter-spacing: 1px;">
                            <?= htmlspecialchars((string)$mesa->estado, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </span>
                        
                        <?php if($mesa->total_consumo > 0): ?>
                            <div class="mt-3 bg-white px-3 py-1 rounded-pill border border-light-subtle">
                                <span class="text-primary fw-bold" style="font-size: 0.85rem;">S/ <?= number_format($mesa->total_consumo, 2) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Modal Mesa (Con Selección de Items) -->
<div class="modal fade" id="modalMesa" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content glass-card border-0">
      <div class="modal-header border-0 pb-0">
        <h5 class="modal-title fw-bold text-dark" id="lblMesaNombre">Mesa X</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="contenidoMesa" class="p-3">
             <div class="text-center py-5"><div class="spinner-border text-primary"></div></div>
        </div>
      </div>
      <div class="modal-footer border-0 justify-content-between pt-0 pb-4 px-4">
        <button type="button" class="btn btn-outline-secondary rounded-pill" data-bs-dismiss="modal">Cerrar</button>
        <div class="d-flex gap-2">
             <a href="#" id="btnAgregar" class="btn btn-primary rounded-pill px-4"><i class="bi bi-cart-plus"></i> Pedido</a>
             <button type="button" id="btnCobrarParcial" class="btn btn-success rounded-pill px-4" onclick="cobrarSeleccionados()" disabled>
                <i class="bi bi-cash-coin"></i> Cobrar
             </button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal Gestión de Mesas (Para eliminar) -->
<div class="modal fade" id="modalGestionMesas" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content glass-card border-0">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-trash3 text-danger"></i> Eliminar Mesas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small px-2">Solo se pueden eliminar mesas que estén actualmente <b>Libres</b>.</p>
                <div class="list-group list-group-flush rounded-3 border">
                    <?php foreach($mesas as $mesa): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center py-3">
                            <div>
                                <span class="fw-bold text-dark"><?= htmlspecialchars((string)$mesa->nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                <br>
                                <small class="badge <?= (strtolower($mesa->estado) === 'libre') ? 'bg-light text-success' : 'bg-light text-danger' ?> border mt-1">
                                    <?= htmlspecialchars((string)$mesa->estado, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                </small>
                            </div>
                            <?php if(strtolower($mesa->estado) === 'libre'): ?>
                                <button class="btn btn-danger btn-sm rounded-pill px-3" data-nombre="<?= htmlspecialchars((string)$mesa->nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" onclick="confirmarEliminarMesa(<?= (int)$mesa->id ?>, this.dataset.nombre)">
                                    <i class="bi bi-trash"></i> Eliminar
                                </button>
                            <?php else: ?>
                                <button class="btn btn-light btn-sm rounded-pill px-3 disabled" title="Mesa Ocupada">
                                    <i class="bi bi-lock"></i> Bloqueado
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-outline-secondary rounded-pill" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
    </div>
</div>

<style>
    .mesa-filtros { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; }
    .mesa-filtros strong { margin-left: .25rem; }
    /* Estilos Mesas */
    .mesa-card {
        cursor: pointer;
        transition: all 0.5s cubic-bezier(0.165, 0.84, 0.44, 1);
        border-radius: 30px;
        background: rgba(255, 255, 255, 0.8);
        backdrop-filter: blur(10px);
        overflow: hidden;
    }
    
    .mesa-card:hover { 
        transform: translateY(-8px); 
        box-shadow: 0 20px 40px rgba(0,0,0,0.12) !important;
        background: rgba(255, 255, 255, 1);
    }

    .mesa-icon-wrapper {
        transition: transform 0.5s ease;
    }
    .mesa-card:hover .mesa-icon-wrapper {
        transform: scale(1.1) rotate(2deg);
    }
    
    .mesa-icon-wrapper img {
        transition: filter 0.3s ease;
    }
    
    .mesa-libre:hover .mesa-icon-wrapper img { filter: drop-shadow(0 0 15px rgba(13, 202, 240, 0.4)); }
    .mesa-ocupada:hover .mesa-icon-wrapper img { filter: drop-shadow(0 0 15px rgba(255, 107, 107, 0.4)); }
    .mesa-cobrar:hover .mesa-icon-wrapper img { filter: drop-shadow(0 0 15px rgba(255, 193, 7, 0.4)); }
    
    /* Estados Refinados */
    .mesa-libre {
        background: linear-gradient(145deg, #ffffff, #f9fdff);
        border: 1px solid rgba(13, 202, 240, 0.2) !important;
    }
    .mesa-libre .status-badge { 
        background: rgba(13, 202, 240, 0.1); 
        color: #00838F; 
        border: 1px solid rgba(13, 202, 240, 0.2);
        letter-spacing: 0.5px;
        font-size: 0.75rem;
        font-weight: 700;
    }
    
    .mesa-ocupada {
        background: linear-gradient(145deg, #fffafa, #fff5f5);
        border: 1px solid rgba(255, 107, 107, 0.2) !important;
    }
    .mesa-ocupada .status-badge { 
        background: rgba(255, 107, 107, 0.12); 
        color: #C62828; 
        border: 1px solid rgba(255, 107, 107, 0.2);
        letter-spacing: 0.5px;
        font-size: 0.75rem;
        font-weight: 700;
    }
    
    .mesa-cobrar {
        background: linear-gradient(145deg, #fffdf5, #fffcf0);
        border: 1px solid rgba(255, 193, 7, 0.3) !important;
    }
    .mesa-cobrar .status-badge { 
        background: rgba(255, 193, 7, 0.15); 
        color: #A67C00; 
        border: 1px solid rgba(255, 193, 7, 0.2);
        letter-spacing: 0.5px;
        font-size: 0.75rem;
        font-weight: 700;
    }

    /* Paleta Extra */
    .bg-cyan { background-color: #E0F7FA !important; }
    .bg-pastel-red { background-color: #FFCDD2 !important; color: #B71C1C !important; }
    .bg-amber { background-color: #FFECB3 !important; }
</style>

<script>
const escapeMesaHtml = value => String(value).replace(/[&<>"']/g, char => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[char]));
let itemsMesaActual = [];
let mesaIdActual = 0;

(() => {
    const botones = document.querySelectorAll('[data-filtro-mesa]');
    const mesas = document.querySelectorAll('#listadoMesas [data-estado-mesa]');
    const vacio = document.getElementById('mesasSinResultados');
    botones.forEach(boton => boton.addEventListener('click', () => {
        const filtro = boton.dataset.filtroMesa;
        let visibles = 0;
        mesas.forEach(mesa => {
            const mostrar = filtro === 'todas' || mesa.dataset.estadoMesa === filtro;
            mesa.hidden = !mostrar;
            if (mostrar) visibles++;
        });
        botones.forEach(otro => {
            const activo = otro === boton;
            otro.setAttribute('aria-pressed', String(activo));
            otro.classList.toggle('btn-primary', activo);
            otro.classList.toggle('btn-outline-secondary', !activo);
        });
        vacio.hidden = visibles > 0 || (mesas.length === 0 && filtro === 'todas');
    }));
})();

function gestionarMesa(id) {
    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalMesa'));
    mesaIdActual = id;
    itemsMesaActual = [];
    document.getElementById('lblMesaNombre').innerText = 'Cargando...';
    document.getElementById('contenidoMesa').innerHTML = '<div class="text-center py-5" role="status"><div class="spinner-border text-primary" aria-hidden="true"></div><p class="mt-2">Cargando pedido...</p></div>';
    document.getElementById('btnCobrarParcial').disabled = true;
    document.getElementById('btnCobrarParcial').style.display = '';
    document.getElementById('btnAgregar').classList.add('disabled');
    
    document.getElementById('btnAgregar').href = '<?= BASE_URL ?>/pos?mesa_id=' + id;
    
    fetch('<?= BASE_URL ?>/mesas/detalle/' + id)
        .then(r => { if (!r.ok) throw new Error('No se pudo consultar la mesa'); return r.json(); })
        .then(data => {
            if (mesaIdActual !== id) return;
            if (!data.mesa || !Array.isArray(data.items)) throw new Error('Respuesta incompleta');
            document.getElementById('lblMesaNombre').innerText = data.mesa.nombre;
            document.getElementById('btnAgregar').classList.remove('disabled');
            itemsMesaActual = data.items;
            
            let html = '';
            if (data.items.length > 0) {
                html += '<div class="alert alert-warning py-2 text-center mb-3"><small>Selecciona productos para cobrar una parte. Si no seleccionas ninguno, todo el pedido pasará al cobro.</small></div>';
                html += '<div class="table-responsive rounded-3 border"><table class="table table-hover align-middle mb-0">';
                html += '<thead class="table-light"><tr><th width="40" class="text-center"><input type="checkbox" class="form-check-input" aria-label="Seleccionar todos los productos" onchange="toggleAll(this)"></th><th>Producto</th><th class="text-center">Cant</th><th class="text-end">Total</th><th></th></tr></thead><tbody>';
                let total = 0;
                
                data.items.forEach(i => {
                    html += `<tr>
                        <td class="text-center"><input type="checkbox" class="form-check-input chk-item" value="${i.id}" data-monto="${(i.cantidad*i.precio_unitario)}" onchange="checkCobrar()" style="transform: scale(1.2);"></td>
                         <td><span class="fw-bold text-dark">${escapeMesaHtml(i.producto_nombre)}</span></td>
                        <td class="text-center"><span class="badge bg-light text-dark border">${i.cantidad}</span></td>
                        <td class="text-end fw-bold">S/ ${(i.cantidad*i.precio_unitario).toFixed(2)}</td>
                        <td class="text-end" style="width: 50px;">
                             <button class="btn btn-sm text-danger hover-scale" onclick="eliminarItemMesa(${i.id})" title="Mover a Papelera">
                                <i class="bi bi-trash"></i>
                             </button>
                        </td>
                    </tr>`;
                    total += (i.cantidad*i.precio_unitario);
                });
                html += '</tbody></table></div>';
                html += `<div class="d-flex justify-content-between align-items-center mt-3 px-2">
                            <span class="text-muted">Total Pendiente</span>
                            <h3 class="text-primary mb-0">S/ ${total.toFixed(2)}</h3>
                         </div>`;
            } else {
                html = '<div class="text-center py-4 text-muted"><i class="bi bi-cup-hot display-4 d-block mb-3 opacity-25"></i><p>No hay productos pendientes de cobro.</p></div>';
                document.getElementById('btnCobrarParcial').style.display = 'none';
            }
            document.getElementById('contenidoMesa').innerHTML = html;
            // Ejecutar checkCobrar para inicializar el botón con el total
            checkCobrar();
        })
        .catch(() => {
            if (mesaIdActual !== id) return;
            document.getElementById('lblMesaNombre').textContent = 'No se pudo cargar la mesa';
            document.getElementById('contenidoMesa').textContent = 'Revisa la conexión, cierra esta ventana y vuelve a intentarlo.';
            document.getElementById('btnCobrarParcial').disabled = true;
        });

    modal.show();
}

function toggleAll(source) {
    const checkboxes = document.querySelectorAll('.chk-item');
    checkboxes.forEach(chk => chk.checked = source.checked);
    checkCobrar();
}

function checkCobrar() {
    const checked = document.querySelectorAll('.chk-item:checked');
    const btn = document.getElementById('btnCobrarParcial');
    
    // Si no hay items, ocultar botón. Si hay, mostrarlo.
    if (itemsMesaActual.length === 0) {
        btn.style.display = 'none';
        return;
    } else {
        btn.style.display = 'block';
    }

    let totalSel = 0;
    checked.forEach(c => totalSel += parseFloat(c.dataset.monto));
    
    if (checked.length === 0) {
        btn.innerHTML = `<i class="bi bi-cash-coin"></i> Cobrar Todo`;
        btn.classList.remove('btn-success');
        btn.classList.add('btn-primary');
        btn.disabled = false;
    } else {
        btn.innerHTML = `<i class="bi bi-cash-coin"></i> Cobrar S/ ${totalSel.toFixed(2)}`;
        btn.classList.remove('btn-primary');
        btn.classList.add('btn-success');
        btn.disabled = false;
    }
}

function cobrarSeleccionados() {
    let checked = document.querySelectorAll('.chk-item:checked');
    
    // Si no hay nada seleccionado, asumimos que quiere cobrar TODO
    if(checked.length === 0) {
        const allChecks = document.querySelectorAll('.chk-item');
        allChecks.forEach(c => c.checked = true);
        checked = document.querySelectorAll('.chk-item:checked');
    }

    if(checked.length === 0) return;

    let itemsParaPos = [];
    checked.forEach(chk => {
        const idDetalle = chk.value;
        const itemOriginal = itemsMesaActual.find(i => i.id == idDetalle);
        if(itemOriginal) {
            itemsParaPos.push({
                id: itemOriginal.producto_id,
                nombre: itemOriginal.producto_nombre,
                precio: parseFloat(itemOriginal.precio_unitario),
                cantidad: parseInt(itemOriginal.cantidad),
                pedido_detalle_id: itemOriginal.id
            });
        }
    });

    console.log('Enviando al POS:', itemsParaPos);
    sessionStorage.setItem('pos_cart_import', JSON.stringify(itemsParaPos));
    window.location.href = '<?= BASE_URL ?>/pos?mesa_id=' + mesaIdActual + '&mode=cobro';
}

function confirmarEliminarMesa(id, nombre) {
    if(confirm('¿Está seguro de eliminar la ' + nombre + '?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '<?= BASE_URL ?>/mesas/eliminar/' + encodeURIComponent(id);
        const token = document.createElement('input');
        token.type = 'hidden';
        token.name = 'csrf_token';
        token.value = '<?= Csrf::getToken() ?>';
        form.appendChild(token);
        document.body.appendChild(form);
        form.submit();
    }
}

function eliminarItemMesa(itemId) {
    const motivo = prompt("¿Por qué elimina este item? (Opcional)");
    if (motivo === null) return; // Cancelado

    const formData = new FormData();
    formData.append('motivo', motivo);
    formData.append('csrf_token', '<?= Csrf::getToken() ?>');

    fetch('<?= BASE_URL ?>/mesas/eliminar_item/' + itemId, {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        if(res.success) {
            // Recargar modal
            gestionarMesa(mesaIdActual);
        } else {
            alert('Error: ' + res.error);
        }
    })
    .catch(e => {
        console.error(e);
        alert('Error de red');
    });
}
</script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
