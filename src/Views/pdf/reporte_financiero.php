<?php
$empresa = $appConfig['company'] ?? [];
$simbolo = $appConfig['currency']['symbol'] ?? '$';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de Cierre y Rentabilidad</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1e293b; padding: 12px; }
        .banner { background-color: #0f172a; color: #ffffff; padding: 12px 16px; margin-bottom: 14px; }
        .banner h2 { margin: 0 0 4px 0; font-size: 15px; }
        .banner p { margin: 0; font-size: 10px; color: #cbd5e1; }
        .kpi-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .kpi-table td { border: 1px solid #cbd5e1; padding: 8px; text-align: center; background-color: #f8fafc; }
        .kpi-label { font-size: 9px; color: #64748b; text-transform: uppercase; }
        .kpi-val { font-size: 13px; font-weight: bold; color: #0f172a; margin-top: 3px; }
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th { background-color: #1e3a8a; color: #ffffff; padding: 6px; text-align: left; font-size: 9px; }
        .data-table td { padding: 5px 6px; border-bottom: 1px solid #e2e8f0; }
        .text-right { text-align: right; }
    </style>
</head>
<body>

<div class="banner">
    <h2><?= htmlspecialchars(strtoupper($empresa['name'] ?? 'MINI-ERP COMERCIAL'), ENT_QUOTES, 'UTF-8') ?> — REPORTE DE CIERRE Y RENTABILIDAD</h2>
    <p>Período analizado: <strong><?= htmlspecialchars($fechaInicio, ENT_QUOTES, 'UTF-8') ?></strong> al <strong><?= htmlspecialchars($fechaFin, ENT_QUOTES, 'UTF-8') ?></strong> | Generado el <?= date('Y-m-d H:i') ?></p>
</div>

<table class="kpi-table">
    <tr>
        <td>
            <div class="kpi-label">Facturas Pagadas</div>
            <div class="kpi-val"><?= (int) ($resumen['cantidad_ventas'] ?? 0) ?></div>
        </td>
        <td>
            <div class="kpi-label">Ventas Netas (Sin IVA)</div>
            <div class="kpi-val"><?= $simbolo . number_format((float) ($resumen['subtotal_ventas'] ?? 0) - (float) ($resumen['total_descuentos'] ?? 0), 2) ?></div>
        </td>
        <td>
            <div class="kpi-label">Total Facturado (Con IVA)</div>
            <div class="kpi-val"><?= $simbolo . number_format((float) ($resumen['total_facturado'] ?? 0), 2) ?></div>
        </td>
        <td>
            <div class="kpi-label">Costo Mercancía (COGS)</div>
            <div class="kpi-val"><?= $simbolo . number_format((float) ($resumen['costo_ventas'] ?? 0), 2) ?></div>
        </td>
        <td>
            <div class="kpi-label">Utilidad Bruta Real</div>
            <div class="kpi-val" style="color: #15803d;"><?= $simbolo . number_format((float) ($resumen['utilidad_bruta'] ?? 0), 2) ?></div>
        </td>
    </tr>
</table>

<table class="data-table">
    <thead>
        <tr>
            <th>Comprobante</th>
            <th>Fecha</th>
            <th>Cliente</th>
            <th>Cajero</th>
            <th>Método Pago</th>
            <th class="text-right">Subtotal</th>
            <th class="text-right">IVA</th>
            <th class="text-right">Total</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($ventas as $v): ?>
            <tr>
                <td><strong><?= htmlspecialchars($v['numero_comprobante'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                <td><?= htmlspecialchars($v['fecha_venta'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($v['cliente_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($v['vendedor_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($v['metodo_pago'], ENT_QUOTES, 'UTF-8') ?></td>
                <td class="text-right"><?= $simbolo . number_format((float) $v['subtotal'], 2) ?></td>
                <td class="text-right"><?= $simbolo . number_format((float) $v['impuesto'], 2) ?></td>
                <td class="text-right"><strong><?= $simbolo . number_format((float) $v['total'], 2) ?></strong></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

</body>
</html>