<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Ticket #<?= $venta->correlativo ?></title>
    <style>
        @media print {
            @page { margin: 0; size: 80mm auto; }
            body { margin: 0; padding: 10px; } 
        }
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            width: 65mm; /* Mucho más margen lateral */
            margin: 0 auto;
            padding: 10px; 
            color: #000;
            background: #fff;
        }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .fw-bold { font-weight: bold; }
        .line { border-top: 1px dashed #000; margin: 5px 0; }
        .header { margin-bottom: 10px; }
        .items { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .items th, .items td { text-align: left; padding: 2px 0; vertical-align: top; }
        .items .price { text-align: right; }
        .totals { margin-top: 5px; }
        .totals div { display: flex; justify-content: space-between; }
        .footer { margin-top: 15px; text-align: center; font-size: 10px; }
    </style>
</head>
<body onload="window.print()">

    <div class="header text-center">
        <?php if($empresa->logo_path): ?>
            <!-- <img src="..." style="max-width: 100px;"> -->
        <?php endif; ?>
        <div class="fw-bold fs-14">CORPORACION MW VEN AMI&BOOM AMI E.I.R.L.</div>
        <div>RUC: 20615163059</div>
        <div><?= $empresa->direccion ?></div>
        <div>Tel: <?= $empresa->telefono ?></div>
    </div>

    <div class="line"></div>

    <div>
        Fecha: <?= date('d/m/Y H:i', strtotime($venta->fecha_emision)) ?><br>
        Ticket: <?= $venta->correlativo ?><br>
        Cajero: <?= $venta->cajero ?><br>
        Cliente: <?= $venta->cliente_nombre ?>
    </div>

    <div class="line"></div>

    <table class="items">
        <thead>
            <tr>
                <th width="10%">Cant</th>
                <th width="60%">Descrip</th>
                <th width="30%" class="price">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($detalles as $d): ?>
            <tr>
                <td><?= $d->cantidad ?></td>
                <td>
                    <?= $d->nombre ?>
                    <?php if(!empty($d->notas)): ?>
                        <div style="font-size: 10px; font-style: italic;">
                            (<?= $d->notas ?>)
                        </div>
                    <?php endif; ?>
                </td>
                <td class="price"><?= number_format($d->subtotal, 2) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="line"></div>

    <div class="totals">
        <div>
            <span>SUBTOTAL:</span>
            <span>S/ <?= number_format($venta->subtotal, 2) ?></span>
        </div>
        <div>
            <span>IGV:</span>
            <span>S/ <?= number_format($venta->igv, 2) ?></span>
        </div>
        <div class="fw-bold" style="font-size: 14px; margin-top: 5px;">
            <span>TOTAL:</span>
            <span>S/ <?= number_format($venta->total, 2) ?></span>
        </div>
    </div>

    <div class="line"></div>

    <div class="totals">
        <div><span class="fw-bold">PAGOS:</span></div>
        <?php foreach($pagos as $p): ?>
            <?php 
                $label = $p->metodo_pago;
                $monto = $p->monto;
                if($monto < 0) {
                    $label = "VUELTO";
                    $monto = abs($monto);
                }
            ?>
            <div>
                <span><?= $label ?></span>
                <span>S/ <?= number_format($monto, 2) ?></span>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="line"></div>

    <div class="footer">
        ¡GRACIAS POR SU COMPRA!
    </div>

</body>
</html>
