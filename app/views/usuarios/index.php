<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold" style="color: var(--bakery-chocolate);">Gestión de Usuarios</h2>
        <a href="<?= BASE_URL ?>/usuarios/crear" class="btn btn-primary rounded-pill shadow-sm">
            <i class="bi bi-person-plus-fill"></i> Nuevo Usuario
        </a>
    </div>

    <!-- Stats Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card glass-card border-0 border-start border-5 border-primary h-100 p-3">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3">
                        <i class="bi bi-people-fill text-primary fs-3"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-1">Total Usuarios</h6>
                        <h3 class="mb-0 fw-bold"><?= count($usuarios) ?></h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card glass-card border-0 border-start border-5 border-success h-100 p-3">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-success bg-opacity-10 p-3 me-3">
                        <i class="bi bi-person-check-fill text-success fs-3"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-1">Activos</h6>
                        <h3 class="mb-0 fw-bold">
                            <!-- Simple count logic via PHP if available, otherwise static or derived -->
                            <?= count(array_filter($usuarios, fn($u) => $u->estado == 1)) ?>
                        </h3>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card glass-card border-0 border-start border-5 border-dark h-100 p-3">
                 <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-dark bg-opacity-10 p-3 me-3">
                        <i class="bi bi-shield-lock-fill text-dark fs-3"></i>
                    </div>
                    <div>
                        <h6 class="text-muted mb-1">Administradores</h6>
                        <h3 class="mb-0 fw-bold">
                            <?= count(array_filter($usuarios, fn($u) => $u->rol === 'ADMIN')) ?>
                        </h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if(isset($_GET['success'])): ?>
        <div class="alert alert-success rounded-pill shadow-sm border-0 mb-4">
            <i class="bi bi-check-circle-fill me-2"></i> Operación realizada con éxito.
        </div>
    <?php endif; ?>

    <div class="card shadow-lg border-0 rounded-4 overflow-hidden">
        <div class="card-body p-0">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4">Nombre</th>
                        <th>Usuario (Login)</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th class="text-end pe-4">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white">
                    <?php foreach($usuarios as $u): ?>
                        <tr>
                            <td class="ps-4 fw-bold text-dark"><?= htmlspecialchars($u->nombre_completo) ?></td>
                            <td class="text-muted">@<?= htmlspecialchars($u->usuario) ?></td>
                            <td>
                                <?php if($u->rol === 'ADMIN'): ?>
                                    <span class="badge bg-dark rounded-pill shadow-sm px-3">ADMIN</span>
                                <?php elseif($u->rol === 'MOZO'): ?>
                                    <span class="badge bg-warning text-dark rounded-pill shadow-sm px-3">MOZO</span>
                                <?php else: ?>
                                    <span class="badge bg-info text-dark rounded-pill shadow-sm px-3">CAJERO</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($u->estado): ?>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-3">Activo</span>
                                <?php else: ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger rounded-pill px-3">Inactivo</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <a href="<?= BASE_URL ?>/usuarios/reset_password/<?= $u->id ?>" class="btn btn-sm btn-light text-warning rounded-circle shadow-sm me-1" title="Cambiar Contraseña">
                                    <i class="bi bi-key-fill"></i>
                                </a>
                                <a href="<?= BASE_URL ?>/usuarios/editar/<?= $u->id ?>" class="btn btn-sm btn-light text-primary rounded-circle shadow-sm" title="Editar">
                                    <i class="bi bi-pencil-fill"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
