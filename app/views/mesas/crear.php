<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Registrar Nueva Mesa</h5>
                </div>
                <div class="card-body">
                    <form action="<?= BASE_URL ?>/mesas/crear" method="POST">
                        <?= Csrf::input() ?>
                        
                        <div class="mb-4">
                            <label class="form-label">Nombre de la Mesa</label>
                            <input type="text" name="nombre" class="form-control form-control-lg" placeholder="Ej: Mesa 6, Terraza 1..." required autofocus>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">Guardar Mesa</button>
                            <a href="<?= BASE_URL ?>/mesas" class="btn btn-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
