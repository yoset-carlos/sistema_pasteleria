<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Gestión de Categorías</h2>
        <button class="btn btn-primary" onclick="abrirModal()">
            <i class="bi bi-plus-lg"></i> Nueva Categoría
        </button>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Nombre</th>
                            <th>Tipo Negocio</th>
                            <th>Impresora Destino</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tablaCategorias">
                        <!-- JS Load -->
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Crear/Editar -->
<div class="modal fade" id="modalCategoria" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Nueva Categoría</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="frmCategoria" onsubmit="event.preventDefault(); guardarCategoria();">
            <input type="hidden" id="catId">
            <div class="mb-3">
                <label class="form-label">Nombre</label>
                <input type="text" class="form-control" id="catNombre" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Tipo de Negocio</label>
                <select class="form-select" id="catTipo">
                    <option value="RESTAURANTE">Restaurante</option>
                    <option value="CAFETERIA">Cafetería</option>
                    <option value="PASTELERIA">Pastelería</option>
                    <option value="OTRO">Otro</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Impresora Destino</label>
                <select class="form-select" id="catImpresora">
                    <option value="NINGUNA">Ninguna</option>
                    <option value="COCINA">Cocina</option>
                    <option value="BAR">Bar</option>
                    <option value="DESPACHO">Despacho</option>
                </select>
            </div>
            <div class="d-grid">
                <button type="submit" class="btn btn-primary">Guardar</button>
            </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', cargarCategorias);

function cargarCategorias() {
    fetch('<?= BASE_URL ?>/categorias/ajax_list')
    .then(r => r.json())
    .then(data => {
        const tbody = document.getElementById('tablaCategorias');
        tbody.innerHTML = '';
        data.forEach(cat => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td class="fw-bold">${cat.nombre}</td>
                <td><span class="badge bg-secondary">${cat.tipo_negocio}</span></td>
                <td><small>${cat.impresora_destino}</small></td>
                <td class="text-end">
                    <button class="btn btn-sm btn-outline-danger" onclick="eliminar(${cat.id})"><i class="bi bi-trash"></i></button>
                </td>
            `;
            tbody.appendChild(tr);
        });
    });
}

function abrirModal() {
    document.getElementById('frmCategoria').reset();
    document.getElementById('catId').value = '';
    const modal = new bootstrap.Modal(document.getElementById('modalCategoria'));
    modal.show();
}

function guardarCategoria() {
    const nombre = document.getElementById('catNombre').value;
    const tipo = document.getElementById('catTipo').value;
    const impresora = document.getElementById('catImpresora').value;
    
    // Solo creación por ahora (ajax_create)
    // Para edición completa necesitaríamos ajax_update en controller
    
    fetch('<?= BASE_URL ?>/categorias/ajax_create', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({nombre, tipo_negocio: tipo, impresora_destino: impresora})
    })
    .then(r => r.json())
    .then(res => {
        if(res.success) {
            bootstrap.Modal.getInstance(document.getElementById('modalCategoria')).hide();
            cargarCategorias();
        } else {
            alert(res.error);
        }
    });
}

function eliminar(id) {
    if(!confirm('¿Eliminar categoría?')) return;
    
    fetch('<?= BASE_URL ?>/categorias/ajax_delete', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({id})
    })
    .then(r => r.json())
    .then(res => {
        if(res.success) {
            cargarCategorias();
        } else {
            alert(res.error);
        }
    });
}
</script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
