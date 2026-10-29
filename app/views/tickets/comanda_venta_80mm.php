<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Comanda Venta #<?= $venta->id ?></title>
    <style>
        @media print {
            @page { margin: 0; size: 80mm auto; }
            body { margin: 0; padding: 10px; } 
            .ticket-section:not(:last-of-type) { page-break-after: always; }
        }
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 15px; 
            width: 72mm; 
            margin: 0 auto;
            padding-bottom: 20px;
            color: #000;
            background: #fff;
            font-weight: 900; /* Global bold */
        }
        .header { 
            text-align: center; 
            margin-bottom: 5px;
        }
        .header-title {
            font-size: 28px; /* Standardized to match reference image */
            font-weight: 900; /* Extra bold */
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        .header-mesa {
            font-size: 28px; /* Standardized to match title */
            font-weight: 900;
            margin-bottom: 5px;
        }
        .separator-thick {
            border-bottom: 4px solid #000; /* Thicker */
            margin-bottom: 10px;
        }
        .separator-thin {
            border-bottom: 2px solid #000; /* Thicker */
            margin-bottom: 5px;
        }
        .meta { 
            font-size: 15px; 
            margin-bottom: 15px; 
            line-height: 1.4;
            font-weight: 900;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
            table-layout: fixed; 
        }
        .items-table th {
            text-align: left;
            border-top: 2px solid #000; /* Added line above */
            border-bottom: 2px solid #000;
            padding-top: 5px;
            padding-bottom: 5px;
            font-size: 14px; /* Increased */
            text-transform: uppercase;
            font-weight: 900;
        }
        .items-table td {
            vertical-align: top;
            padding-top: 5px;
            padding-bottom: 5px;
        }
        .qty-col {
            width: 10%;
            font-size: 22px; 
            font-weight: 900;
            text-align: center;
        }
        .desc-col {
            width: 40%;
            padding-left: 10px;
        }
        .price-col {
            width: 25%;
            text-align: right;
            font-size: 16px; /* Increased */
            font-weight: 900;
        }
        .total-col {
            width: 25%;
            text-align: right;
            font-size: 18px; /* Increased */
            font-weight: 900;
        }
        .prod-name {
            font-size: 16px; 
            font-weight: 900;
            display: block;
            line-height: 1.1;
        }
        .prod-detail {
            font-size: 14px;
            font-weight: 900;
            margin-top: 2px;
            display: block;
        }
        .footer {
            margin-top: 5px;
            text-align: center;
            font-size: 14px;
            border-top: 2px dashed #000;
            padding-top: 5px;
            font-weight: 900;
        }
        @media print {
            .no-print { display: none !important; }
        }
    </style>
</head>
<body onload="setTimeout(function(){ window.print(); }, 500)">

<?php if(!empty($sunat_pdf)): ?>
    <div class="no-print" style="text-align: center; margin-bottom: 20px; padding: 15px; background: #e8f5e9; border: 2px dashed #4caf50; border-radius: 8px;">
        <p style="margin-top:0; color:#2e7d32; font-family:sans-serif; font-weight:bold; font-size:16px;">✅ ¡Comprobante SUNAT Generado!</p>
        <a href="<?= htmlspecialchars($sunat_pdf) ?>" target="_blank" style="display:inline-block; padding: 12px 20px; background-color: #0d6efd; color: white; text-decoration: none; font-family: sans-serif; font-weight: bold; border-radius: 8px; font-size: 16px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">
            🖨️ Abrir PDF SUNAT
        </a>
        <p style="margin-bottom:0; color:#555; font-size:12px; font-family:sans-serif; margin-top:10px;">(El ticket inferior es la comanda para cocina.<br>Cierre el diálogo de impresión para hacer clic en el botón.)</p>
    </div>
<?php endif; ?>

    <div class="header">
        <div class="header-title">COMANDA</div>
        <div class="header-mesa">Mesa</div>
    </div>
    
    <div class="separator-thick"></div>

    <div class="meta">
        <?php if(!empty($venta->mesa_id)): ?>
            Mesa: <?= $venta->mesa_id ?><br>
        <?php endif; ?>
        Fecha: <?= date('d/m/Y H:i', strtotime($venta->fecha_creacion ?? 'now')) ?><br>
        Cajero: <?= htmlspecialchars((string)($venta->cajero ?? 'Sistema'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><br>
        Cliente: <?= htmlspecialchars((string)$venta->cliente_nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><br>
        Ticket: <?= htmlspecialchars((string)($venta->correlativo ?? $venta->id), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 10%; text-align: center;">CANT</th>
                <th style="width: 40%; padding-left: 20px;">PRODUCTO</th>
                <th style="width: 25%; text-align: right;">PRECIO</th>
                <th style="width: 25%; text-align: right;">TOTAL</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            // Agrupar items
            $groupedDetalles = [];
            foreach($detalles as $d) {
                $nombreBase = preg_replace('/\s*\(.*\)$/', '', $d->nombre);
                $key = $d->producto_id . '_' . $d->precio_unitario . '_' . $nombreBase;

                if (!isset($groupedDetalles[$key])) {
                    $groupedDetalles[$key] = (object)[
                        'nombre' => $nombreBase,
                        'precio_unitario' => $d->precio_unitario,
                        'cantidad' => 0,
                        'notas_agrupadas' => []
                    ];
                }

                $groupedDetalles[$key]->cantidad += $d->cantidad;

                if (!empty($d->notas)) {
                    $partes = explode(' | ', $d->notas);
                    foreach($partes as $parte) {
                        $p = trim($parte);
                        if (!empty($p)) {
                            if (!isset($groupedDetalles[$key]->notas_agrupadas[$p])) {
                                $groupedDetalles[$key]->notas_agrupadas[$p] = 0;
                            }
                            $groupedDetalles[$key]->notas_agrupadas[$p] += $d->cantidad;
                        }
                    }
                }
            }

            $totalGeneral = 0;
            foreach($groupedDetalles as $d): 
                $subtotal = $d->cantidad * $d->precio_unitario;
                $totalGeneral += $subtotal;
            ?>
            <tr>
                <td class="qty-col"><?= $d->cantidad ?></td>
                <td class="desc-col">
                    <span class="prod-name"><?= htmlspecialchars((string)$d->nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                    <?php if(!empty($d->notas_agrupadas)): 
                        // Ordenar: Sopa -> Entrada -> Segundos (Resto)
                        uksort($d->notas_agrupadas, function($a, $b) {
                            $priA = 3;
                            if (stripos($a, 'SOPA') !== false) $priA = 1;
                            elseif (stripos($a, 'ENTRADA') !== false) $priA = 2;
                            
                            $priB = 3;
                            if (stripos($b, 'SOPA') !== false) $priB = 1;
                            elseif (stripos($b, 'ENTRADA') !== false) $priB = 2;
                            
                            if ($priA !== $priB) return $priA - $priB;
                            return strcasecmp($a, $b);
                        });
                        foreach($d->notas_agrupadas as $nota => $cant): 
                    ?>
                            <span class="prod-detail">- <?= (int)$cant ?> <?= htmlspecialchars((string)$nota, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </td>
                <td class="price-col">
                    <?= number_format($d->precio_unitario, 2) ?>
                </td>
                <td class="total-col">
                    <?= number_format($subtotal, 2) ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="separator-thin"></div>

    <div style="text-align: right; margin-top: 10px; margin-bottom: 10px; font-size: 22px; font-weight: 900; border-top: 1px solid #000; padding-top: 5px;">
        TOTAL: S/ <?= number_format($totalGeneral, 2) ?>
    </div>

    <div class="footer">
        --- FIN DE IMPRESIÓN ---
    </div>

</body>
</html>
