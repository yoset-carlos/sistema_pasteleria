<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Comanda - Mesa <?= htmlspecialchars((string)$mesa->nombre, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
    <style>
        @media print {
            @page { margin: 0; size: 80mm auto; }
            body { margin: 0; padding: 10px; } 
        }
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 15px;
            width: 72mm; /* Ajustado para margen */
            margin: 0 auto;
            color: #000;
            background: #fff;
            font-weight: 900;
        }
        .header { 
            text-align: center; 
            margin-bottom: 2px;
        }
        .header-title {
            font-size: 28px; /* Standardized to match mesa */
            font-weight: 900;
            margin-bottom: 5px;
            text-transform: uppercase;
        }
        .header-mesa {
            font-size: 28px;
            font-weight: 900;
            margin-bottom: 5px;
        }
        .separator-thick {
            border-bottom: 3px solid #000;
            margin-bottom: 10px;
        }
        .separator-thin {
            border-bottom: 1px solid #000;
            margin-bottom: 5px;
        }
        .meta { 
            font-size: 15px; 
            margin-bottom: 15px; 
            line-height: 1.4;
            font-weight: 900;
        }
        .items-header {
            font-weight: 900;
            font-size: 16px;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
            table-layout: fixed; /* Ensures column widths are respected */
        }
        .items-table th {
            text-align: left;
            border-top: 1px solid #000; /* Added line above */
            border-bottom: 1px solid #000;
            padding-top: 5px;
            padding-bottom: 5px;
            font-size: 13px;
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
            padding-left: 20px; /* Increased padding as requested */
        }
        .price-col {
            width: 25%;
            text-align: right;
            font-size: 14px;
            font-weight: 900;
        }
        .total-col {
            width: 25%;
            text-align: right;
            font-size: 14px;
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
            font-size: 12px;
            border-top: 1px dashed #000;
            padding-top: 5px;
            font-weight: 900;
        }
    </style>
</head>
<body onload="window.print()">

    <div class="header">
        <div class="header-title">COMANDA</div>
        <div class="header-mesa">Mesa</div>
    </div>
    
    <div class="separator-thick"></div>

    <div class="meta">
        Mesa: <?= htmlspecialchars((string)($mesa->nombre ?? '?'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><br>
        Fecha: <?= date('d/m/Y H:i') ?><br>
        Mozo: <?= htmlspecialchars((string)($usuario->nombre_completo ?? 'Sistema'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><br>
        Ticket: <?= $pedido->id ?>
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

</body>
</html>
