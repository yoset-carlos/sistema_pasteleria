<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/caja.css?v=<?= filemtime(PUBLIC_PATH . '/assets/css/caja.css') ?>">

<div class="container caja-reporte mt-4">
    <div class="card shadow border-top border-4 border-<?= $sesion->diferencia == 0 ? 'success' : ($sesion->diferencia > 0 ? 'info' : 'danger') ?>">
        <div class="card-body text-center p-5">
            <h1 class="h2 mb-1">Rendición de caja completada</h1>
            <p class="text-muted mb-4"><?= htmlspecialchars((string)$sesion->caja_nombre, ENT_QUOTES, 'UTF-8') ?> · sesión #<?= (int)$sesion->id ?> · <?= date('d/m/Y H:i', strtotime($sesion->fecha_cierre)) ?></p>
            
            <div class="row justify-content-center mb-4">
                <div class="col-md-3">
                    <small class="text-muted">Esperado (Sistema)</small>
                    <h3>S/ <?= number_format($sesion->monto_calculado, 2) ?></h3>
                </div>
                <div class="col-md-3 border-start border-end">
                    <small class="text-muted">Declarado (Usuario)</small>
                    <h3>S/ <?= number_format($sesion->monto_real, 2) ?></h3>
                </div>
                <div class="col-md-3">
                    <small class="text-muted">Diferencia</small>
                    <h3 class="<?= $sesion->diferencia < 0 ? 'text-danger' : 'text-success' ?>">
                        S/ <?= number_format($sesion->diferencia, 2) ?>
                    </h3>
                    <?php if($sesion->diferencia < 0): ?>
                        <span class="badge bg-danger">FALTANTE</span>
                    <?php elseif($sesion->diferencia > 0): ?>
                        <span class="badge bg-info">SOBRANTE</span>
                    <?php else: ?>
                        <span class="badge bg-success">CUADRADO PERFECTO</span>
                    <?php endif; ?>
                </div>
            </div>

            <hr>

            <p class="text-start text-muted small">Esta rendición corresponde solo al turno de esta caja. No incluye boletas ni facturas emitidas fuera de caja.</p>

            <div class="row text-start mb-4">
                <div class="col-md-6">
                    <h5 class="mb-3">Resumen de Flujo (Efectivo)</h5>
                    <table class="table table-sm">
                        <tr>
                            <td>Monto Inicial (Apertura)</td>
                            <td class="text-end">S/ <?= number_format($sesion->monto_inicial, 2) ?></td>
                        </tr>
                        <tr>
                            <td>(+) Ventas en Efectivo</td>
                            <td class="text-end">
                                <?php 
                                    $ventasEfectivo = 0;
                                    foreach($pagos as $p) { if($p->metodo_pago === 'EFECTIVO') $ventasEfectivo = $p->total; }
                                    echo "S/ " . number_format($ventasEfectivo, 2);
                                ?>
                            </td>
                        </tr>
                        <tr>
                            <td>(+) Otros Ingresos</td>
                            <td class="text-end">S/ <?= number_format($sesion->total_ingresos, 2) ?></td>
                        </tr>
                        <tr class="text-danger">
                            <td>(-) Egresos / Gastos</td>
                            <td class="text-end">S/ <?= number_format($sesion->total_egresos, 2) ?></td>
                        </tr>
                        <tr class="table-light fw-bold">
                            <td>Total Esperado en Caja</td>
                            <td class="text-end">S/ <?= number_format($sesion->monto_calculado, 2) ?></td>
                        </tr>
                    </table>
                </div>
                <div class="col-md-6">
                    <h5 class="mb-3">Detalle de Ventas (Por Medio)</h5>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>Método</th>
                                    <th>Cant.</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($pagos as $p): ?>
                                    <tr>
                                        <td><?= $p->metodo_pago ?></td>
                                        <td><?= $p->cantidad ?></td>
                                        <td>S/ <?= number_format($p->total, 2) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="mt-4 no-print">
                <button type="button" class="btn btn-outline-dark me-2" data-bs-toggle="modal" data-bs-target="#cierrePrintModal"><i class="bi bi-printer"></i> Imprimir Reporte</button>
                <a href="<?= BASE_URL ?>/caja" class="btn btn-primary">Volver a cajas</a>
            </div>
        </div>
    </div>
</div>

<style>
@media print {
    .no-print { display: none; }
    .navbar { display: none; }
    body { 
        font-family: 'Courier New', Courier, monospace !important; 
        font-weight: 950 !important;
        color: #000 !important;
        text-shadow: 0.5px 0px 0px #000, -0.5px 0px 0px #000;
    }
    h2, h3, h5, table, td, th {
        font-weight: 950 !important;
        color: #000 !important;
        text-shadow: 0.5px 0px 0px #000, -0.5px 0px 0px #000;
    }
    .text-muted { color: #000 !important; }
    .badge { border: 1px solid #000 !important; color: #000 !important; text-shadow: none !important; }
}
</style>

<?php
$cierrePrint = [
    'caja' => (string)$sesion->caja_nombre,
    'sesion' => (int)$sesion->id,
    'cajero' => (string)($cajeroNombre ?? ''),
    'apertura' => $sesion->fecha_apertura ? date('d/m/Y H:i', strtotime($sesion->fecha_apertura)) : '',
    'cierre' => $sesion->fecha_cierre ? date('d/m/Y H:i', strtotime($sesion->fecha_cierre)) : '',
    'esperado' => (float)$sesion->monto_calculado,
    'declarado' => (float)$sesion->monto_real,
    'diferencia' => (float)$sesion->diferencia,
    'inicial' => (float)$sesion->monto_inicial,
    'ventasEfectivo' => (float)$ventasEfectivo,
    'ingresos' => (float)$sesion->total_ingresos,
    'egresos' => (float)$sesion->total_egresos,
    'pagos' => array_map(fn($p) => ['metodo' => (string)$p->metodo_pago, 'cantidad' => (int)$p->cantidad, 'total' => (float)$p->total], $pagos ?? []),
    'movimientos' => array_map(fn($m) => ['tipo' => (string)$m->tipo, 'monto' => (float)$m->monto, 'descripcion' => (string)$m->descripcion, 'fecha' => $m->fecha ? date('d/m H:i', strtotime($m->fecha)) : ''], $movimientos ?? []),
    'impreso' => date('d/m/Y H:i'),
];
?>
<div class="modal fade cierre-print" id="cierrePrintModal" tabindex="-1" aria-labelledby="cierrePrintTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header cierre-print__header">
                <div>
                    <p class="cierre-print__eyebrow">Documento interno</p>
                    <h2 class="cierre-print__title" id="cierrePrintTitle">Imprimir cierre de caja</h2>
                    <p class="cierre-print__subtitle" data-step-text="opciones">Elige el papel y la información que necesita el cajero.</p>
                    <p class="cierre-print__subtitle d-none" data-step-text="vista">Revisa el documento antes de abrir el diálogo de impresión.</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>

            <div class="modal-body" data-step="opciones">
                <div class="cierre-print__papers" role="radiogroup" aria-label="Tipo de papel">
                    <label class="cierre-print__paper">
                        <input type="radio" name="cierrePapel" value="ticket" checked>
                        <span class="cierre-print__paper-icon"><i class="bi bi-receipt"></i></span>
                        <span class="cierre-print__paper-copy"><strong>Ticket 80 mm</strong><small>Predeterminado · impresión térmica compacta</small></span>
                        <span class="cierre-print__tag">Recomendado</span>
                    </label>
                    <label class="cierre-print__paper">
                        <input type="radio" name="cierrePapel" value="a4">
                        <span class="cierre-print__paper-icon"><i class="bi bi-file-earmark-text"></i></span>
                        <span class="cierre-print__paper-copy"><strong>Reporte A4</strong><small>Documento completo para archivo administrativo</small></span>
                    </label>
                </div>

                <div class="cierre-print__grid">
                    <section class="cierre-print__box">
                        <div class="cierre-print__box-head">
                            <div><h3>Información esencial</h3><p>Siempre se incluye para que el cierre conserve su contexto.</p></div>
                            <span class="cierre-print__fixed"><i class="bi bi-lock"></i> Fija</span>
                        </div>
                        <ul class="cierre-print__essentials">
                            <li>Caja, cajero y sesión</li>
                            <li>Hora de apertura y cierre</li>
                            <li>Efectivo esperado y declarado</li>
                            <li>Diferencia y estado del cierre</li>
                        </ul>
                    </section>
                    <section class="cierre-print__box">
                        <h3>Detalles opcionales</h3>
                        <p>Marca solamente lo que necesites imprimir.</p>
                        <label class="cierre-print__opt"><input type="checkbox" class="form-check-input" data-opt="flujo" checked><span><strong>Flujo de efectivo</strong><small>Fondo inicial, ventas, ingresos y salidas.</small></span></label>
                        <label class="cierre-print__opt"><input type="checkbox" class="form-check-input" data-opt="medios" checked><span><strong>Medios de pago</strong><small>Operaciones e importe por cada método.</small></span></label>
                        <label class="cierre-print__opt"><input type="checkbox" class="form-check-input" data-opt="movimientos"><span><strong>Ingresos y salidas</strong><small>Detalle de movimientos manuales del turno.</small></span></label>
                        <label class="cierre-print__opt is-disabled" title="Este cierre no registró el conteo por denominación"><input type="checkbox" class="form-check-input" data-opt="billetes" disabled><span><strong>Billetes y monedas</strong><small>Solo denominaciones con cantidad registrada. Este cierre no tiene conteo por denominación.</small></span></label>
                        <label class="cierre-print__opt"><input type="checkbox" class="form-check-input" data-opt="explicacion"><span><strong>Explicación de la diferencia</strong><small>Texto que explica el sobrante o faltante del turno.</small></span></label>
                        <label class="cierre-print__opt"><input type="checkbox" class="form-check-input" data-opt="firmas"><span><strong>Firmas</strong><small>Espacio para firma del cajero y del supervisor.</small></span></label>
                    </section>
                </div>
            </div>

            <div class="modal-body d-none" data-step="vista">
                <div class="cierre-print__preview"><iframe id="cierrePrintFrame" title="Vista previa del cierre de caja"></iframe></div>
            </div>

            <div class="modal-footer">
                <div data-step-foot="opciones" class="cierre-print__foot">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="cierrePrintPreview">Ver vista previa</button>
                </div>
                <div data-step-foot="vista" class="cierre-print__foot d-none">
                    <button type="button" class="btn btn-outline-secondary" id="cierrePrintBack">Volver a opciones</button>
                    <button type="button" class="btn btn-primary" id="cierrePrintGo"><i class="bi bi-printer"></i> Imprimir</button>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.cierre-print .modal-content{background:var(--myn-surface);color:var(--myn-ink);border:1px solid var(--myn-border);border-radius:14px}
.cierre-print__header{align-items:flex-start;padding:22px 26px 16px;border-bottom:1px solid var(--myn-border)}
.cierre-print__eyebrow{margin:0 0 4px;color:var(--myn-primary);font-size:.75rem;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
.cierre-print__title{margin:0;font-size:clamp(1.35rem,2.6vw,1.9rem);font-weight:800;color:var(--myn-ink)}
.cierre-print__subtitle{margin:6px 0 0;color:var(--myn-muted)}
.cierre-print .modal-body{padding:20px 26px}
.cierre-print__papers{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:16px}
.cierre-print__paper{display:flex;align-items:center;gap:14px;padding:16px 18px;border:1px solid var(--myn-border);border-radius:12px;background:var(--myn-surface-2);cursor:pointer;transition:border-color .15s,box-shadow .15s}
.cierre-print__paper:has(input:checked){border-color:var(--myn-primary);box-shadow:0 0 0 2px rgba(var(--myn-primary-rgb),.25);background:var(--myn-primary-soft)}
.cierre-print__paper input{width:18px;height:18px;accent-color:var(--myn-primary);flex:none}
.cierre-print__paper-icon{display:grid;place-items:center;width:42px;height:42px;border:1px solid var(--myn-border);border-radius:10px;background:var(--myn-surface);font-size:1.2rem;color:var(--myn-ink);flex:none}
.cierre-print__paper-copy{display:grid;gap:2px;flex:1}.cierre-print__paper-copy strong{font-size:1rem}.cierre-print__paper-copy small{color:var(--myn-muted)}
.cierre-print__tag{padding:4px 12px;border:1px solid var(--myn-primary);border-radius:999px;color:var(--myn-primary);font-size:.78rem;font-weight:700;white-space:nowrap}
.cierre-print__grid{display:grid;grid-template-columns:1fr 1.2fr;gap:14px}
.cierre-print__box{padding:18px 20px;border:1px solid var(--myn-border);border-radius:12px;background:var(--myn-surface-2)}
.cierre-print__box h3{margin:0;font-size:1rem;font-weight:800;color:var(--myn-ink)}.cierre-print__box p{margin:4px 0 12px;color:var(--myn-muted);font-size:.88rem}
.cierre-print__box-head{display:flex;justify-content:space-between;gap:12px;align-items:flex-start}
.cierre-print__fixed{display:inline-flex;gap:6px;align-items:center;padding:4px 12px;border:1px solid var(--myn-border);border-radius:999px;font-size:.8rem;font-weight:700;white-space:nowrap}
.cierre-print__essentials{margin:0;padding:0;list-style:none;display:grid;gap:12px}
.cierre-print__essentials li{display:flex;align-items:center;gap:12px}.cierre-print__essentials li::before{content:"";width:8px;height:8px;border-radius:50%;background:var(--myn-success);flex:none}
.cierre-print__opt{display:flex;gap:12px;align-items:flex-start;padding:9px 0;cursor:pointer}
.cierre-print__opt input{width:20px;height:20px;margin-top:2px;flex:none}.cierre-print__opt span{display:grid;gap:2px}.cierre-print__opt small{color:var(--myn-muted)}
.cierre-print__opt.is-disabled{opacity:.55;cursor:not-allowed}
.cierre-print__preview{background:var(--myn-surface-2);border:1px solid var(--myn-border);border-radius:12px;padding:16px;display:flex;justify-content:center}
.cierre-print__preview iframe{width:100%;max-width:360px;height:62vh;border:0;background:#fff;box-shadow:0 4px 18px rgba(0,0,0,.18)}
.cierre-print__preview.is-a4 iframe{max-width:820px}
.cierre-print .modal-footer{padding:14px 26px;border-top:1px solid var(--myn-border)}
.cierre-print__foot{display:flex;flex-wrap:wrap;justify-content:flex-end;gap:10px;width:100%}.cierre-print__foot .btn{min-width:140px}
@media(max-width:760px){.cierre-print__papers,.cierre-print__grid{grid-template-columns:1fr}.cierre-print__foot .btn{flex:1;min-width:0}}
</style>

<script>
(() => {
    const data = <?= json_encode($cierrePrint, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    const modal = document.getElementById('cierrePrintModal');
    if (!modal) return;
    const frame = document.getElementById('cierrePrintFrame');
    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    const money = (n) => 'S/ ' + Number(n || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const titleCase = (t) => String(t || '').toLowerCase().replace(/(^|\s)\S/g, (c) => c.toUpperCase());

    function estado() {
        const d = Math.round(data.diferencia * 100);
        if (d === 0) return {txt: 'CAJA CUADRADA', exp: 'El efectivo declarado coincide exactamente con el esperado por el sistema. No hay diferencia que justificar.'};
        if (d > 0) return {txt: 'SOBRANTE ' + money(data.diferencia), exp: 'Se declaró ' + money(data.declarado) + ', que es ' + money(data.diferencia) + ' más de lo esperado (' + money(data.esperado) + '). Revise vueltos no entregados o ingresos no registrados.'};
        return {txt: 'FALTANTE ' + money(Math.abs(data.diferencia)), exp: 'Se declaró ' + money(data.declarado) + ', que es ' + money(Math.abs(data.diferencia)) + ' menos de lo esperado (' + money(data.esperado) + '). Revise salidas sin registrar, vueltos o pagos digitales cobrados como efectivo.'};
    }

    function build() {
        const a4 = modal.querySelector('input[name="cierrePapel"]:checked').value === 'a4';
        const opt = (k) => { const el = modal.querySelector('[data-opt="' + k + '"]'); return el && el.checked && !el.disabled; };
        const e = estado();
        const row = (l, r, cls = '') => '<div class="r ' + cls + '"><span>' + l + '</span><span>' + r + '</span></div>';
        let h = '';
        h += '<h1>CIERRE DE CAJA</h1><p class="c sub">' + (a4 ? 'REPORTE INTERNO' : 'TICKET INTERNO') + '</p><hr class="d">';
        h += '<div class="kv">' + [['Caja', data.caja], ['Sesión', '#' + data.sesion], ['Cajero', data.cajero || '—'], ['Apertura', data.apertura], ['Cierre', data.cierre]].map(([k, v]) => '<span>' + k + '</span><span>' + esc(v) + '</span>').join('') + '</div>';
        h += '<hr class="d"><hr class="s"><h2 class="c">' + esc(e.txt) + '</h2>';
        h += row('Esperado', money(data.esperado)) + row('Declarado', money(data.declarado)) + row('Diferencia', money(data.diferencia), 'b');
        h += '<hr class="s">';
        if (opt('flujo')) {
            h += '<h3>FLUJO DE EFECTIVO</h3><hr class="d">';
            h += row('Monto inicial', money(data.inicial)) + row('Ventas en efectivo', '+ ' + money(data.ventasEfectivo)) + row('Otros ingresos', '+ ' + money(data.ingresos)) + row('Salidas', '− ' + money(data.egresos));
            h += '<hr class="d">' + row('Total esperado', money(data.esperado), 'b');
        }
        if (opt('medios')) {
            h += '<h3>VENTAS POR MEDIO DE PAGO</h3><table><thead><tr><th>MÉTODO</th><th class="n">OPS.</th><th class="n">TOTAL</th></tr></thead><tbody>';
            h += data.pagos.length ? data.pagos.map((p) => '<tr><td>' + esc(titleCase(p.metodo)) + '</td><td class="n">' + p.cantidad + '</td><td class="n">' + money(p.total) + '</td></tr>').join('') : '<tr><td colspan="3" class="c">Sin ventas en el turno</td></tr>';
            h += '</tbody></table>';
        }
        if (opt('movimientos')) {
            h += '<h3>INGRESOS Y SALIDAS</h3><table><thead><tr><th>HORA</th><th>DETALLE</th><th class="n">MONTO</th></tr></thead><tbody>';
            h += data.movimientos.length ? data.movimientos.map((m) => '<tr><td>' + esc(m.fecha) + '</td><td>' + esc(m.descripcion || titleCase(m.tipo)) + '</td><td class="n">' + (m.tipo === 'EGRESO' ? '− ' : '+ ') + money(m.monto) + '</td></tr>').join('') : '<tr><td colspan="3" class="c">Sin movimientos manuales</td></tr>';
            h += '</tbody></table>';
        }
        if (opt('explicacion')) h += '<h3>EXPLICACIÓN DE LA DIFERENCIA</h3><p class="txt">' + esc(e.exp) + '</p>';
        if (opt('firmas')) h += '<div class="firmas"><div>Cajero</div><div>Supervisor</div></div>';
        h += '<hr class="d"><p class="c foot">Documento interno · No es comprobante de pago<br>Impreso: ' + esc(data.impreso) + '</p>';

        const css = a4
            ? '@page{size:A4;margin:16mm}body{font-family:Arial,Helvetica,sans-serif;font-size:12.5px;max-width:720px;margin:24px auto;padding:0 16px}h1{font-size:22px}h2{font-size:16px}h3{font-size:13px;margin:18px 0 6px}'
            : '@page{size:80mm auto;margin:3mm}body{font-family:"Courier New",Courier,monospace;font-size:12px;width:72mm;margin:8px auto;font-weight:600}h1{font-size:16px}h2{font-size:14px}h3{font-size:12px;margin:12px 0 4px}';
        return '<!DOCTYPE html><html lang="es"><head><meta charset="utf-8"><title>Cierre de caja #' + data.sesion + '</title><style>' + css +
            'body{color:#000;background:#fff}h1,h2{margin:4px 0;text-align:center;letter-spacing:.04em}.c{text-align:center}.sub{margin:0 0 6px;font-size:.85em}' +
            'hr{border:0;margin:6px 0}hr.d{border-top:1px dashed #000}hr.s{border-top:2px solid #000}.kv{display:grid;grid-template-columns:auto 1fr;gap:2px 18px}' +
            '.r{display:flex;justify-content:space-between;gap:10px;padding:2px 0}.r.b{font-weight:800}table{width:100%;border-collapse:collapse}th{font-size:.8em;text-align:left;border-bottom:1px dashed #000;padding:3px 0}' +
            'td{padding:4px 0;border-bottom:1px dotted #999}.n{text-align:right}.txt{margin:0;line-height:1.4}.foot{font-size:.85em;margin-top:6px}' +
            '.firmas{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-top:38px;text-align:center}.firmas div{border-top:1px solid #000;padding-top:4px}' +
            '</style></head><body>' + h + '</body></html>';
    }

    function step(name) {
        modal.querySelectorAll('[data-step],[data-step-text],[data-step-foot]').forEach((el) => {
            const v = el.dataset.step || el.dataset.stepText || el.dataset.stepFoot;
            el.classList.toggle('d-none', v !== name);
        });
    }

    document.getElementById('cierrePrintPreview').addEventListener('click', () => {
        const a4 = modal.querySelector('input[name="cierrePapel"]:checked').value === 'a4';
        frame.parentElement.classList.toggle('is-a4', a4);
        frame.srcdoc = build();
        step('vista');
    });
    document.getElementById('cierrePrintBack').addEventListener('click', () => step('opciones'));
    document.getElementById('cierrePrintGo').addEventListener('click', () => {
        frame.contentWindow.focus();
        frame.contentWindow.print();
    });
    modal.addEventListener('hidden.bs.modal', () => step('opciones'));
})();
</script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
