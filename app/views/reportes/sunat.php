<?php require_once APP_PATH . '/views/layouts/header.php'; ?>

<style>
/* ── Variables ───────────────────────────────────────────────── */
:root {
  --color-bg:      #f1f5f9;
  --color-card:    #ffffff;
  --color-border:  #e2e8f0;
  --color-text:    #0f172a;
  --color-muted:   #64748b;
  --color-accent:  #2563eb;
  --color-green:   #16a34a;
  --color-red:     #dc2626;
  --color-yellow:  #d97706;
  --color-purple:  #7c3aed;
  --radius:        0.75rem;
  --shadow:        0 1px 3px rgba(0,0,0,.06), 0 1px 2px rgba(0,0,0,.04);
}

/* ── Layout ──────────────────────────────────────────────────── */
.sn-page { padding: 1.5rem; max-width: 1280px; margin: 0 auto; font-family: 'Inter', system-ui, sans-serif; }
.sn-header { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:1rem; margin-bottom:1.5rem; }
.sn-title { display:flex; align-items:center; gap:.625rem; font-size:1.5rem; font-weight:800; color:var(--color-text); margin:0; }
.sn-title svg { color:var(--color-accent); }

/* ── Cards ───────────────────────────────────────────────────── */
.sn-card { background:var(--color-card); border:1px solid var(--color-border); border-radius:var(--radius); box-shadow:var(--shadow); }
.sn-card-body { padding:1.25rem 1.5rem; }

/* ── Filtros ─────────────────────────────────────────────────── */
.sn-filters { display:flex; flex-wrap:wrap; gap:.75rem; align-items:flex-end; }
.sn-filter-group { display:flex; flex-direction:column; gap:.25rem; }
.sn-label { font-size:.75rem; font-weight:600; text-transform:uppercase; letter-spacing:.04em; color:var(--color-muted); }
.sn-input {
  height:2.375rem; padding:0 .75rem; border:1px solid var(--color-border);
  border-radius:.5rem; font-size:.875rem; color:var(--color-text);
  background:#fff; outline:none; transition:border-color .15s;
}
.sn-input:focus { border-color:var(--color-accent); box-shadow:0 0 0 3px rgba(37,99,235,.12); }
.sn-select { appearance:none; padding-right:2rem; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3E%3Cpath fill='%2364748b' d='M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06z'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right .5rem center; background-size:1.25rem; }
.sn-btn { display:inline-flex; align-items:center; gap:.375rem; height:2.375rem; padding:0 1rem; border-radius:.5rem; font-size:.875rem; font-weight:600; cursor:pointer; border:none; transition:background .15s, transform .1s; }
.sn-btn:active { transform:scale(.97); }
.sn-btn-primary { background:var(--color-accent); color:#fff; }
.sn-btn-primary:hover { background:#1d4ed8; }
.sn-btn-ghost { background:var(--color-bg); color:var(--color-muted); border:1px solid var(--color-border); }
.sn-btn-ghost:hover { background:#e2e8f0; color:var(--color-text); }

/* ── Tabla ───────────────────────────────────────────────────── */
.sn-table-wrap { overflow-x:auto; }
.sn-table { width:100%; border-collapse:collapse; font-size:.875rem; }
.sn-table thead th {
  padding:.75rem 1rem; text-align:left; font-size:.7rem; font-weight:700;
  text-transform:uppercase; letter-spacing:.05em; color:var(--color-muted);
  border-bottom:1px solid var(--color-border); white-space:nowrap;
}
.sn-table tbody tr { border-bottom:1px solid var(--color-border); transition:background .1s; }
.sn-table tbody tr:last-child { border-bottom:none; }
.sn-table tbody tr:hover { background:rgba(241,245,249,.6); }
.sn-table td { padding:.875rem 1rem; vertical-align:middle; }
.sn-mono { font-family:'Fira Code','Cascadia Code','JetBrains Mono',monospace; font-size:.8125rem; }

/* ── Badges de Estado SUNAT ──────────────────────────────────── */
.sn-badge {
  display:inline-flex; align-items:center; gap:.25rem;
  padding:.2rem .6rem; border-radius:9999px;
  font-size:.7rem; font-weight:700; letter-spacing:.04em; white-space:nowrap;
}
.sn-badge-green  { background:rgb(240 253 244); color:var(--color-green);  border:1px solid rgb(187 247 208); }
.sn-badge-red    { background:rgb(254 242 242); color:var(--color-red);    border:1px solid rgb(254 202 202); }
.sn-badge-yellow { background:rgb(255 251 235); color:var(--color-yellow); border:1px solid rgb(253 230 138); }
.sn-badge-blue   { background:rgb(239 246 255); color:var(--color-accent); border:1px solid rgb(191 219 254); }
.sn-badge-purple { background:rgb(245 243 255); color:var(--color-purple); border:1px solid rgb(221 214 254); }
.sn-badge-gray   { background:rgb(248 250 252); color:var(--color-muted);  border:1px solid var(--color-border); }
.sn-badge-tipo-f { background:rgb(239 246 255); color:#1d4ed8; border:1px solid #bfdbfe; font-size:.65rem; }
.sn-badge-tipo-b { background:rgb(240 253 244); color:#15803d; border:1px solid #bbf7d0; font-size:.65rem; }

/* ── Botones de acción inline ─────────────────────────────────── */
.sn-actions { display:flex; align-items:center; gap:.25rem; flex-wrap:wrap; }
.sn-action-btn {
  display:inline-flex; align-items:center; gap:.2rem; padding:.25rem .5rem;
  border-radius:.375rem; font-size:.7rem; font-weight:700; cursor:pointer;
  border:none; background:transparent; transition:background .12s; white-space:nowrap;
}
.sn-action-btn:hover { background:var(--color-bg); }
.sn-action-btn.pdf  { color:#dc2626; }
.sn-action-btn.xml  { color:#2563eb; }
.sn-action-btn.cdr  { color:#d97706; }
.sn-action-btn.ticket { color:#4b5563; }
.sn-action-btn.resend { color:#7c3aed; background:rgb(245 243 255); }
.sn-action-btn.resend:hover { background:rgb(237 233 254); }
.sn-action-btn:disabled { cursor:wait; opacity:.65; }
.sn-rejection-reason { display:block; max-width:15rem; margin-top:.35rem; color:var(--color-red); font-size:.7rem; line-height:1.35; }

/* ── Paginación ──────────────────────────────────────────────── */
.sn-pagination { display:flex; align-items:center; justify-content:flex-end; gap:.35rem; flex-wrap:wrap; }
.sn-page-link { display:inline-flex; align-items:center; justify-content:center; min-width:2.25rem; height:2.25rem; padding:0 .6rem; border:1px solid var(--color-border); border-radius:.5rem; color:var(--color-muted); background:#fff; font-size:.8125rem; font-weight:700; text-decoration:none; }
.sn-page-link:hover { border-color:#bfdbfe; background:rgb(239 246 255); color:var(--color-accent); }
.sn-page-link.is-active { border-color:var(--color-accent); background:var(--color-accent); color:#fff; }
.sn-page-link.is-disabled { cursor:not-allowed; opacity:.45; pointer-events:none; }

/* ── Estados vacío / error / cargando ────────────────────────── */
.sn-empty { text-align:center; padding:3rem 1rem; color:var(--color-muted); }
.sn-empty svg { display:block; margin:0 auto 1rem; opacity:.3; }
.sn-alert { display:flex; align-items:flex-start; gap:.75rem; padding:1rem 1.25rem; border-radius:var(--radius); margin-bottom:1.25rem; font-size:.875rem; }
.sn-alert-red { background:rgb(254 242 242); color:var(--color-red); border:1px solid rgb(254 202 202); }
.sn-alert-blue { background:rgb(239 246 255); color:var(--color-accent); border:1px solid rgb(191 219 254); }

/* ── Stats rápidos ───────────────────────────────────────────── */
.sn-stats { display:grid; grid-template-columns:repeat(auto-fit, minmax(10rem,1fr)); gap:1rem; margin-bottom:1.25rem; }
.sn-stat { background:var(--color-card); border:1px solid var(--color-border); border-radius:var(--radius); padding:1rem 1.25rem; }
.sn-stat-label { font-size:.7rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:var(--color-muted); margin-bottom:.25rem; }
.sn-stat-value { font-size:1.5rem; font-weight:800; color:var(--color-text); }
.sn-stat-sub { font-size:.75rem; color:var(--color-muted); margin-top:.125rem; }

@media (max-width: 640px) {
  .sn-page { padding:1rem; }
  .sn-card-body { padding:1rem; }
  .sn-filters > * { flex:1 1 100%; }
  .sn-filters .sn-btn, .sn-filters a.sn-btn { justify-content:center; }
  .sn-pagination .sn-page-number { display:none; }
}
</style>

<?php
/* ── Helpers PHP ─────────────────────────────────────────────── */

/**
 * Devuelve HTML del badge de estado SUNAT
 */
function estadoBadge(string $estado): string {
    $map = [
        'aceptado'            => ['sn-badge-green',  '✓', 'ACEPTADO'],
        'rechazado'           => ['sn-badge-red',    '✗', 'RECHAZADO'],
        'pendiente'           => ['sn-badge-yellow', '◷', 'PENDIENTE'],
        'enviado'             => ['sn-badge-blue',   '↑', 'ENVIADO'],
        'anulado'             => ['sn-badge-gray',   '⊘', 'ANULADO'],
        'anulacion_en_proceso'=> ['sn-badge-yellow', '◷', 'ANULANDO'],
        'en_cola'             => ['sn-badge-blue',   '◷', 'EN COLA'],
        'procesando'          => ['sn-badge-blue',   '◷', 'PROCESANDO'],
        'error'               => ['sn-badge-red',    '✗', 'ERROR'],
    ];
    [$cls, $icon, $label] = $map[strtolower($estado)] ?? ['sn-badge-gray', '?', strtoupper($estado)];
    return "<span class=\"sn-badge {$cls}\">{$icon} {$label}</span>";
}

/**
 * Extrae valores del documento normalizado
 */
function docVal(array $d, string $campo, string $default = ''): string {
    return htmlspecialchars((string)($d[$campo] ?? $default), ENT_QUOTES);
}

/* ── Datos de la vista ───────────────────────────────────────── */
$docs       = $docs       ?? [];
$filtros    = $filtros    ?? ['tipo'=>'todos','estado'=>'','buscar'=>'','fecha_desde'=>'','fecha_hasta'=>'','page'=>1,'por_pagina'=>30];
$apiError   = $apiError   ?? null;
$filterError = $filterError ?? null;
$monto_total = $monto_total ?? 0.0;
$paginacion = $paginacion ?? ['pagina_actual'=>1,'ultima_pagina'=>1,'por_pagina'=>30,'total'=>count($docs)];
$csrfToken = $csrfToken ?? Csrf::getToken();
$canResend = $canResend ?? false;

// Calcular stats
$estadoDocumento = fn($d) => strtolower($d['sunat']['estado'] ?? $d['sunat_status'] ?? $d['estado_sunat'] ?? 'pendiente');
$totalDocs    = (int)($paginacion['total'] ?? count($docs));
$totalAcept   = count(array_filter($docs, fn($d) => $estadoDocumento($d) === 'aceptado'));
$totalPend    = count(array_filter($docs, fn($d) => in_array($estadoDocumento($d), ['pendiente','enviado','en_cola','procesando'])));
$totalRechaz  = count(array_filter($docs, fn($d) => $estadoDocumento($d) === 'rechazado'));
$baseUrl = BASE_URL;
$paginaActual = max(1, (int)($paginacion['pagina_actual'] ?? 1));
$ultimaPagina = max(1, (int)($paginacion['ultima_pagina'] ?? 1));
$porPagina = max(1, (int)($paginacion['por_pagina'] ?? 30));
$inicioRegistro = $totalDocs > 0 ? (($paginaActual - 1) * $porPagina) + 1 : 0;
$finRegistro = min($totalDocs, $inicioRegistro + count($docs) - 1);
$urlPagina = function (int $pagina) use ($baseUrl, $filtros): string {
    $parametros = [
        'tipo' => $filtros['tipo'] ?? 'todos',
        'estado' => $filtros['estado'] ?? '',
        'buscar' => $filtros['buscar'] ?? '',
        'fecha_desde' => $filtros['fecha_desde'] ?? '',
        'fecha_hasta' => $filtros['fecha_hasta'] ?? '',
        'por_pagina' => $filtros['por_pagina'] ?? 30,
        'page' => $pagina,
    ];
    return $baseUrl . '/reportes/sunat?' . http_build_query($parametros);
};
?>

<div class="sn-page">

  <!-- ENCABEZADO -->
  <div class="sn-header">
    <h1 class="sn-title">
      <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
      Comprobantes Electrónicos (SUNAT)
    </h1>
    <a href="<?= $baseUrl ?>/reportes" class="sn-btn sn-btn-ghost">
      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
      Volver a Reportes
    </a>
  </div>

  <!-- ALERTA DE ERROR API -->
  <?php if ($apiError): ?>
  <div class="sn-alert sn-alert-red" style="margin-bottom:1.25rem;">
    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;margin-top:.1rem"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    <div>
      <strong>Error al conectar con la API SUNAT:</strong><br>
      <span style="font-size:.8rem"><?= htmlspecialchars($apiError) ?></span>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($filterError): ?>
  <div class="sn-alert sn-alert-red" style="margin-bottom:1.25rem;">
    <div>
      <strong>No se aplicaron los filtros:</strong><br>
      <span style="font-size:.8rem"><?= htmlspecialchars($filterError) ?></span>
    </div>
  </div>
  <?php endif; ?>

  <!-- ALERTA DE EXPORTACIÓN -->
  <?php if (isset($_GET['error']) && $_GET['error'] === 'no_docs'): ?>
  <div class="sn-alert sn-alert-red" style="margin-bottom:1.25rem;">
    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;margin-top:.1rem"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    <div>
      <strong>No se pudo exportar el ZIP:</strong><br>
      <span style="font-size:.8rem">No hay comprobantes para exportar con los filtros actuales.</span>
    </div>
  </div>
  <?php endif; ?>

  <!-- STATS -->
  <div class="sn-stats">
    <div class="sn-stat">
      <div class="sn-stat-label">Total documentos</div>
      <div class="sn-stat-value"><?= $totalDocs ?></div>
      <div class="sn-stat-sub">Con los filtros actuales</div>
    </div>
    <div class="sn-stat">
      <div class="sn-stat-label">Aceptados</div>
      <div class="sn-stat-value" style="color:var(--color-green)"><?= $totalAcept ?></div>
      <div class="sn-stat-sub">En esta página</div>
    </div>
    <div class="sn-stat">
      <div class="sn-stat-label">Pendientes</div>
      <div class="sn-stat-value" style="color:var(--color-yellow)"><?= $totalPend ?></div>
      <div class="sn-stat-sub">En esta página</div>
    </div>
    <div class="sn-stat">
      <div class="sn-stat-label">Rechazados</div>
      <div class="sn-stat-value" style="color:var(--color-red)"><?= $totalRechaz ?></div>
      <div class="sn-stat-sub">En esta página</div>
    </div>
    <div class="sn-stat" style="border-left:4px solid #7c3aed;">
      <div class="sn-stat-label">
        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#7c3aed" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-2px;margin-right:3px;"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
        Monto Total
      </div>
      <div class="sn-stat-value" style="color:#7c3aed;">
        S/ <?= number_format($monto_total, 2) ?>
      </div>
      <div class="sn-stat-sub">Aceptado en esta página</div>
    </div>
  </div>

  <!-- FILTROS -->
  <div class="sn-card" style="margin-bottom:1.25rem;">
    <div class="sn-card-body">
      <form method="GET" action="<?= $baseUrl ?>/reportes/sunat" class="sn-filters">

        <div class="sn-filter-group">
          <label for="sn-tipo" class="sn-label">Tipo</label>
          <select name="tipo" id="sn-tipo" class="sn-input sn-select" style="width:9rem">
            <option value="todos"    <?= ($filtros['tipo']==='todos'    ? 'selected' : '') ?>>Todos</option>
            <option value="boletas"  <?= ($filtros['tipo']==='boletas'  ? 'selected' : '') ?>>Boletas</option>
            <option value="facturas" <?= ($filtros['tipo']==='facturas' ? 'selected' : '') ?>>Facturas</option>
          </select>
        </div>

        <div class="sn-filter-group">
          <label for="sn-estado" class="sn-label">Estado SUNAT</label>
          <select name="estado" id="sn-estado" class="sn-input sn-select" style="width:9.5rem">
            <option value=""                <?= ($filtros['estado']===''                 ? 'selected' : '') ?>>Todos</option>
            <option value="pendiente"       <?= ($filtros['estado']==='pendiente'        ? 'selected' : '') ?>>Pendiente</option>
            <option value="enviado"         <?= ($filtros['estado']==='enviado'          ? 'selected' : '') ?>>Enviado</option>
            <option value="aceptado"        <?= ($filtros['estado']==='aceptado'         ? 'selected' : '') ?>>Aceptado</option>
            <option value="rechazado"       <?= ($filtros['estado']==='rechazado'        ? 'selected' : '') ?>>Rechazado</option>
            <option value="anulado"         <?= ($filtros['estado']==='anulado'          ? 'selected' : '') ?>>Anulado</option>
          </select>
        </div>

        <div class="sn-filter-group" style="flex:1;min-width:12rem;">
          <label for="sn-buscar" class="sn-label">Buscar</label>
          <input type="search" name="buscar" id="sn-buscar" class="sn-input" placeholder="Serie, correlativo, cliente"
                 value="<?= htmlspecialchars($filtros['buscar']) ?>" style="width:100%;min-width:10rem">
        </div>

        <div class="sn-filter-group">
          <label for="sn-fecha-desde" class="sn-label">Fecha desde</label>
          <input type="date" name="fecha_desde" id="sn-fecha-desde" class="sn-input" value="<?= htmlspecialchars($filtros['fecha_desde'] ?? '') ?>">
        </div>

        <div class="sn-filter-group">
          <label for="sn-fecha-hasta" class="sn-label">Fecha hasta</label>
          <input type="date" name="fecha_hasta" id="sn-fecha-hasta" class="sn-input" value="<?= htmlspecialchars($filtros['fecha_hasta'] ?? '') ?>">
        </div>

        <div class="sn-filter-group">
          <label for="sn-por-pagina" class="sn-label">Por página</label>
          <select name="por_pagina" id="sn-por-pagina" class="sn-input sn-select" style="width:7.5rem">
            <?php foreach ([15, 30, 50, 100] as $cantidad): ?>
            <option value="<?= $cantidad ?>" <?= ((int)($filtros['por_pagina'] ?? 30) === $cantidad ? 'selected' : '') ?>><?= $cantidad ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <button type="submit" class="sn-btn sn-btn-primary" style="align-self:flex-end">
          <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          Filtrar
        </button>
        <a href="<?= $baseUrl ?>/reportes/exportar_zip?tipo=<?= urlencode($filtros['tipo']) ?>&estado=<?= urlencode($filtros['estado']) ?>&buscar=<?= urlencode($filtros['buscar']) ?>&fecha_desde=<?= urlencode($filtros['fecha_desde'] ?? '') ?>&fecha_hasta=<?= urlencode($filtros['fecha_hasta'] ?? '') ?>" class="sn-btn" style="align-self:flex-end;background:#7c3aed;color:#fff;">
          <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          Exportar ZIP
        </a>
        <a href="<?= $baseUrl ?>/reportes/sunat" class="sn-btn sn-btn-ghost" style="align-self:flex-end">Limpiar</a>

      </form>
    </div>
  </div>

  <!-- TABLA DE DOCUMENTOS -->
  <div class="sn-card">
    <div class="sn-table-wrap">
      <table class="sn-table">
        <thead>
          <tr>
            <th>Número</th>
            <th>Tipo</th>
            <th>Fecha</th>
            <th>Cliente</th>
            <th style="text-align:right">Total</th>
            <th>Estado SUNAT</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
        <?php if (empty($docs)): ?>
          <tr>
            <td colspan="7">
              <div class="sn-empty">
                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                <?php if ($apiError): ?>
                  No se pudieron cargar los documentos. Verifica la conexión con la API.
                <?php else: ?>
                  No se encontraron comprobantes con los filtros actuales.
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($docs as $d):
            $tipo       = $d['_tipo'] ?? 'boletas';
            $tipoLabel  = ($tipo === 'facturas') ? 'FACTURA' : 'BOLETA';
            $tipoCls    = ($tipo === 'facturas') ? 'sn-badge-tipo-f' : 'sn-badge-tipo-b';

            $numero     = $d['numero_completo'] ?? (($d['serie'] ?? '') . '-' . ($d['correlativo'] ?? ''));
            $fecha      = substr($d['fecha_emision'] ?? '', 0, 10);
            $cliente    = $d['cliente']['razon_social'] ?? $d['client_razon_social'] ?? '-';
            $total      = $d['totales']['total'] ?? $d['mto_imp_venta'] ?? $d['monto_total'] ?? 0;
            $moneda     = $d['tipo_moneda'] ?? 'PEN';
            $simbolo    = ($moneda === 'USD') ? '$' : 'S/';
            $estadoStr  = $estadoDocumento($d);
            $docId      = (int)($d['id'] ?? 0);
            $esBoleta   = ($tipo === 'boletas');
            $codigoRechazo = $d['sunat_code'] ?? $d['codigo_sunat'] ?? '';
            $detalleRechazo = $d['sunat_description'] ?? $d['respuesta_sunat'] ?? $d['sunat']['descripcion'] ?? '';
          ?>
          <tr>
            <!-- Número -->
            <td>
              <span class="sn-mono" style="font-weight:700;color:var(--color-text)">
                <?= htmlspecialchars($numero) ?>
              </span>
            </td>

            <!-- Tipo -->
            <td><span class="sn-badge <?= $tipoCls ?>"><?= $tipoLabel ?></span></td>

            <!-- Fecha -->
            <td style="color:var(--color-muted)"><?= htmlspecialchars($fecha) ?></td>

            <!-- Cliente -->
            <td style="max-width:18rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
              <?= htmlspecialchars($cliente) ?>
            </td>

            <!-- Total -->
            <td style="text-align:right;font-weight:700;color:var(--color-text)">
              <?= $simbolo ?> <?= number_format((float)$total, 2) ?>
            </td>

            <!-- Estado SUNAT -->
            <td>
              <?= estadoBadge($estadoStr) ?>
              <?php if ($estadoStr === 'rechazado' && ($codigoRechazo || $detalleRechazo)): ?>
              <span class="sn-rejection-reason" title="<?= htmlspecialchars(trim($codigoRechazo . ' ' . $detalleRechazo)) ?>">
                <?= htmlspecialchars(trim(($codigoRechazo ? $codigoRechazo . ': ' : '') . $detalleRechazo)) ?>
              </span>
              <?php endif; ?>
            </td>

            <!-- Acciones de descarga -->
            <td>
              <?php if ($docId): ?>
              <div class="sn-actions">
                <!-- PDF A4 -->
                <a href="<?= $baseUrl ?>/reportes/sunat_proxy/<?= $tipo ?>/<?= $docId ?>/pdf?format=a4"
                   target="_blank" class="sn-action-btn pdf" title="PDF A4">
                  <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                  A4
                </a>
                <!-- PDF Ticket 80mm -->
                <a href="<?= $baseUrl ?>/reportes/sunat_proxy/<?= $tipo ?>/<?= $docId ?>/pdf?format=80mm"
                   target="_blank" class="sn-action-btn ticket" title="PDF Ticket 80mm">
                  <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="6" width="20" height="12" rx="2"/><path d="M12 12h.01"/></svg>
                  Ticket
                </a>
                <!-- XML -->
                <a href="<?= $baseUrl ?>/reportes/sunat_proxy/<?= $tipo ?>/<?= $docId ?>/xml"
                   class="sn-action-btn xml" title="Descargar XML">
                  <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                  XML
                </a>
                <!-- CDR (solo si no es boleta simple) -->
                <?php if ($estadoStr === 'aceptado' || $estadoStr === 'rechazado'): ?>
                <a href="<?= $baseUrl ?>/reportes/sunat_proxy/<?= $tipo ?>/<?= $docId ?>/cdr"
                   class="sn-action-btn cdr" title="Descargar CDR">
                  <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                  CDR
                </a>
                <?php endif; ?>
                <?php if ($canResend && $estadoStr === 'rechazado'): ?>
                <button type="button" class="sn-action-btn resend" data-sunat-resend data-tipo="<?= htmlspecialchars($tipo) ?>" data-documento-id="<?= $docId ?>" data-numero="<?= htmlspecialchars($numero) ?>" title="Reenviar a SUNAT">
                  <svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 11a8.1 8.1 0 0 0-15.5-2M4 5v4h4"/><path d="M4 13a8.1 8.1 0 0 0 15.5 2M20 19v-4h-4"/></svg>
                  Reenviar
                </button>
                <?php endif; ?>
              </div>
              <?php else: ?>
                <span style="font-size:.75rem;color:var(--color-muted)">—</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
      </table>
    </div>

    <?php if ($totalDocs > 0): ?>
    <!-- Footer con conteo y paginación -->
    <div style="padding:.75rem 1.5rem;border-top:1px solid var(--color-border);display:flex;align-items:center;justify-content:space-between;font-size:.8rem;color:var(--color-muted);">
      <span>Mostrando <?= $inicioRegistro ?>–<?= $finRegistro ?> de <?= $totalDocs ?> documento<?= $totalDocs !== 1 ? 's' : '' ?></span>
      <?php if ($ultimaPagina > 1): ?>
      <nav class="sn-pagination" aria-label="Paginación de comprobantes">
        <a class="sn-page-link <?= $paginaActual <= 1 ? 'is-disabled' : '' ?>" href="<?= $urlPagina(max(1, $paginaActual - 1)) ?>" aria-label="Página anterior">Anterior</a>
        <?php
          $inicioPaginas = max(1, $paginaActual - 2);
          $finPaginas = min($ultimaPagina, $paginaActual + 2);
          for ($pagina = $inicioPaginas; $pagina <= $finPaginas; $pagina++):
        ?>
          <a class="sn-page-link sn-page-number <?= $pagina === $paginaActual ? 'is-active' : '' ?>" href="<?= $urlPagina($pagina) ?>" <?= $pagina === $paginaActual ? 'aria-current="page"' : '' ?>><?= $pagina ?></a>
        <?php endfor; ?>
        <a class="sn-page-link <?= $paginaActual >= $ultimaPagina ? 'is-disabled' : '' ?>" href="<?= $urlPagina(min($ultimaPagina, $paginaActual + 1)) ?>" aria-label="Página siguiente">Siguiente</a>
      </nav>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>

</div><!-- .sn-page -->

<script>
(() => {
  const baseUrl = <?= json_encode(BASE_URL) ?>;
  const csrfToken = <?= json_encode($csrfToken) ?>;

  document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-sunat-resend]');
    if (!button || button.disabled) return;

    const numero = button.dataset.numero || 'este comprobante';
    if (!window.confirm(`¿Reenviar ${numero} a SUNAT? Úsalo solo después de corregir el motivo del rechazo, si corresponde.`)) return;

    const textoOriginal = button.textContent.trim();
    button.disabled = true;
    button.textContent = 'Reenviando…';

    try {
      const response = await fetch(
        `${baseUrl}/reportes/reenviar_sunat/${encodeURIComponent(button.dataset.tipo)}/${encodeURIComponent(button.dataset.documentoId)}`,
        {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
          body: JSON.stringify({ csrf_token: csrfToken })
        }
      );
      const data = await response.json().catch(() => ({}));
      if (!response.ok || !data.success) {
        throw new Error(data.message || 'No se pudo reenviar el comprobante a SUNAT.');
      }

      window.alert(data.message || 'El comprobante fue reenviado a SUNAT.');
      window.location.reload();
    } catch (error) {
      window.alert(error.message || 'No se pudo reenviar el comprobante a SUNAT.');
      button.disabled = false;
      button.textContent = textoOriginal;
    }
  });
})();
</script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
