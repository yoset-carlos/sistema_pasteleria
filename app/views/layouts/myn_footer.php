        </div>
    </main>
</div>
<?php if (($role ?? '') === 'ADMIN'): ?>
<div id="fiscalToastRegion" class="fiscal-toast-region" role="region" aria-label="Avisos de facturación" aria-live="polite" data-base-url="<?= htmlspecialchars(BASE_URL, ENT_QUOTES, 'UTF-8') ?>" data-ultimo-id="<?= (int)$notificacionesUltimoId ?>" data-user-id="<?= (int)Session::get('user_id') ?>"></div>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js?v=<?= filemtime(PUBLIC_PATH . '/assets/js/main.js') ?>"></script>
<?php if (($role ?? '') === 'ADMIN'): ?><script src="<?= BASE_URL ?>/assets/js/fiscal-toasts.js?v=<?= filemtime(PUBLIC_PATH . '/assets/js/fiscal-toasts.js') ?>"></script><?php endif; ?>
</body>
</html>
