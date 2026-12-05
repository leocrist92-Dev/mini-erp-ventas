<?php
$empresa = $appConfig['company'] ?? [];
$simbolo = $appConfig['currency']['symbol'] ?? '$';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Factura <?= htmlspecialchars($venta['numero_comprobante'], ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #1e293b;
            margin: 0;
            padding: 15px;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #1e3a8a;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .company-name {
            font-size: 17px;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 4px;
        }
        .company-meta {
            font-size: 10px;
            color: #475569;
            line-height: 1.4;
        }
        .invoice-box {
            border: 1px solid #cbd5e1;
            background-color: #f8fafc;
            padding: 10px 14px;
            text-align: right;
            border-radius: 6px;
        }
        .invoice-title {
            font-size: 12px;
            font-weight: bold;
            color: #1e3a8a;
            text-transform: uppercase;
        }
        .invoice-number {
            font-size: 15px;
            font-weight: bold;
            color: #0f172a;
            margin: 4px 0;
        }
        .status-anulada {
            color: #b91c1c;
            font-weight: bold;
            font-size: 12px;
            border: 1px solid #b91c1c;
            padding: 2px 6px;
            display: inline-block;
        }
        .client-box {
            width: 100%;
            background-color: #f1f5f9;
            border-left: 4px solid #1e3a8a;
            padding: 10px 12px;
            margin-bottom: 18px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }
        .items-table th {
            background-color: #1e3a8a;
            color: #ffffff;
            padding: 8px;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
        }
        .items-table td {
            padding: 7px 8px;
            border-bottom: 1px solid #e2e8f0;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .totals-table {
            width: 42%;
            margin-left: auto;
            border-collapse: collapse;
        }
        .totals-table td {
            padding: 5px 8px;
            border-bottom: 1px solid #e2e8f0;
        }
        .totals-final {
            background-color: #0f172a;
            color: #ffffff;
            font-weight: bold;
            font-size: 13px;
        }
        .footer-note {
            margin-top: 30px;
            padding-top: 10px;
            border-top: 1px dashed #cbd5e1;
            text-align: center;
            font-size: 9.5px;
            color: #64748b;
        }
    </style>
</head>
<body>

<table class="header-table">
    <tr>
        <td style="width: 60%; vertical-align: top;">
            <div class="company-name"><?= htmlspecialchars($empresa['name'] ?? 'Comercializadora TechStore S.A.S.', ENT_QUOTES, 'UTF-8') ?></div>
            <div class="company-meta">
                NIT: <?= htmlspecialchars($empresa['nit'] ?? '901.456.789-1', ENT_QUOTES, 'UTF-8') ?><br>
                Dirección: <?= htmlspecialchars($empresa['address'] ?? '', ENT_QUOTES, 'UTF-8') ?><br>
                Teléfono: <?= htmlspecialchars($empresa['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?> | Email: <?= htmlspecialchars($empresa['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>
            </div>
        </td>
        <td style="width: 40%; vertical-align: top;">
            <div class="invoice-box">
                <div class="invoice-title">Comprobante de Venta</div>
                <div class="invoice-number"><?= htmlspecialchars($venta['numero_comprobante'], ENT_QUOTES, 'UTF-8') ?></div>
                <div class="company-meta">
                    Fecha: <?= htmlspecialchars($venta['fecha_venta'], ENT_QUOTES, 'UTF-8') ?><br>
                    Forma de Pago: <strong><?= htmlspecialchars($venta['metodo_pago'], ENT_QUOTES, 'UTF-8') ?></strong><br>
                    Atendido por: <?= htmlspecialchars($venta['vendedor_nombre'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php if ($venta['estado'] === 'ANULADA'): ?>
                    <div style="margin-top:6px;"><span class="status-anulada">DOCUMENTO ANULADO</span></div>
                <?php endif; ?>
            </div>
        </td>
    </tr>
</table>

<div class="client-box">
    <strong>Cliente:</strong> <?= htmlspecialchars($venta['cliente_nombre'], ENT_QUOTES, 'UTF-8') ?> &nbsp;&nbsp;|&nbsp;&nbsp;
    <strong>Documento:</strong> <?= htmlspecialchars($venta['cliente_tipo_doc'] . ' ' . $venta['cliente_documento'], ENT_QUOTES, 'UTF-8') ?><br>
    <strong>Teléfono:</strong> <?= htmlspecialchars((string) ($venta['cliente_telefono'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?> &nbsp;&nbsp;|&nbsp;&nbsp;
    <strong>Dirección:</strong> <?= htmlspecialchars((string) ($venta['cliente_direccion'] ?? 'Mostrador'), ENT_QUOTES, 'UTF-8') ?>
</div>

<table class="items-table">
    <thead>
        <tr>
            <th style="width: 14%;">SKU</th>
            <th style="width: 44%;">Descripción del Producto</th>
            <th class="text-center" style="width: 12%;">Cant.</th>
            <th class="text-right" style="width: 15%;">V. Unitario</th>
            <th class="text-right" style="width: 15%;">Subtotal</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($detalles as $d): ?>
            <tr>
                <td><strong><?= htmlspecialchars($d['sku'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                <td><?= htmlspecialchars($d['producto_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                <td class="text-center"><?= (int) $d['cantidad'] ?> <?= htmlspecialchars($d['unidad_medida'], ENT_QUOTES, 'UTF-8') ?></td>
                <td class="text-right"><?= $simbolo . number_format((float) $d['precio_unitario_venta'], 2) ?></td>
                <td class="text-right"><strong><?= $simbolo . number_format((float) $d['subtotal_linea'], 2) ?></strong></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<table class="totals-table">
    <tr>
        <td>Subtotal:</td>
        <td class="text-right"><?= $simbolo . number_format((float) $venta['subtotal'], 2) ?></td>
    </tr>
    <tr>
        <td>Descuento:</td>
        <td class="text-right">-<?= $simbolo . number_format((float) $venta['descuento'], 2) ?></td>
    </tr>
    <tr>
        <td>IVA (<?= (int) (($appConfig['iva'] ?? 0.19) * 100) ?>%):</td>
        <td class="text-right"><?= $simbolo . number_format((float) $venta['impuesto'], 2) ?></td>
    </tr>
    <tr class="totals-final">
        <td>TOTAL PAGADO:</td>
        <td class="text-right"><?= $simbolo . number_format((float) $venta['total'], 2) ?></td>
    </tr>
</table>

<div class="footer-note">
    Gracias por su compra. Documento generado electrónicamente por <?= htmlspecialchars($appConfig['name'] ?? 'Mini-ERP Comercial', ENT_QUOTES, 'UTF-8') ?>.
</div>

</body>
</html>