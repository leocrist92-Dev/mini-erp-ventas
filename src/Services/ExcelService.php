<?php

namespace App\Services;

use PDO;
use Exception;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use App\Models\CategoriaModel;
use App\Models\ProductoModel;
use App\Models\KardexModel;

/**
 * Integra la librería Open Source PhpOffice\PhpSpreadsheet para:
 * 1. Exportar inventario completo a .xlsx estilizado.
 * 2. Descargar plantilla oficial de carga masiva.
 * 3. Importar productos masivamente validando fila por fila dentro de una transacción.
 * 4. Exportar reportes gerenciales de cierre de caja.
 */
class ExcelService
{
    public function __construct(private PDO $db) {}

    /**
     * Genera y descarga un libro Excel (.xlsx) con el listado de productos e indicadores de stock.
     */
    public function exportarInventario(array $productos, string $empresaNombre): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Inventario Actual');

        // Título corporativo superior
        $sheet->mergeCells('A1:J1');
        $sheet->setCellValue('A1', strtoupper($empresaNombre) . ' — REPORTE DE INVENTARIO');
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F172A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        $sheet->mergeCells('A2:J2');
        $sheet->setCellValue('A2', 'Generado el: ' . date('Y-m-d H:i:s') . '  |  Total referencias: ' . count($productos));
        $sheet->getStyle('A2')->applyFromArray([
            'font'      => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '334155']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        // Encabezados de tabla (Fila 4)
        $headers = [
            'SKU', 'Código Barras', 'Nombre del Producto', 'Categoría', 'Unidad',
            'Precio Compra', 'Precio Venta', 'Stock Actual', 'Stock Mínimo', 'Estado'
        ];
        $sheet->fromArray($headers, null, 'A4');
        $sheet->getStyle('A4:J4')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(24);

        // Llenado de datos
        $rowNum = 5;
        foreach ($productos as $p) {
            $sheet->fromArray([
                $p['sku'],
                $p['codigo_barras'] ?? '',
                $p['nombre'],
                $p['categoria_nombre'],
                $p['unidad_medida'],
                (float) $p['precio_compra'],
                (float) $p['precio_venta'],
                (int) $p['stock_actual'],
                (int) $p['stock_minimo'],
                $p['estado'],
            ], null, "A{$rowNum}");

            // Formato numérico y moneda
            $sheet->getStyle("F{$rowNum}:G{$rowNum}")->getNumberFormat()->setFormatCode('$#,##0.00');
            $sheet->getStyle("H{$rowNum}:I{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Resaltar en rojo suave si está en stock crítico
            if ((int) $p['stock_actual'] <= (int) $p['stock_minimo'] && $p['estado'] === 'ACTIVO') {
                $sheet->getStyle("H{$rowNum}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'B91C1C']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FEE2E2']],
                ]);
            }

            $rowNum++;
        }

        // Bordes y autoajuste de ancho de columnas
        $lastRow = max(4, $rowNum - 1);
        $sheet->getStyle("A4:J{$lastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'inventario_' . date('Ymd_His') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    /**
     * Descarga una plantilla .xlsx lista para llenar e importar productos masivamente.
     */
    public function descargarPlantillaImportacion(array $categoriasActivas): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Productos_Importar');

        $headers = [
            'sku', 'codigo_barras', 'nombre', 'categoria',
            'unidad_medida', 'precio_compra', 'precio_venta', 'stock_inicial', 'stock_minimo'
        ];
        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:I1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F766E']],
        ]);

        $catEjemplo = $categoriasActivas[0]['nombre'] ?? 'Periféricos y Accesorios';
        $sheet->fromArray([
            ['AUD-101', '770999000101', 'Diadema Gamer USB 7.1', $catEjemplo, 'UND', 85000, 129900, 15, 4],
            ['CAB-202', '770999000202', 'Cable HDMI 2.1 Ultra HD 2m', $catEjemplo, 'UND', 18000, 32000, 30, 8],
        ], null, 'A2');

        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        // Segunda hoja con catálogo de categorías válidas como referencia
        $catSheet = $spreadsheet->createSheet();
        $catSheet->setTitle('Categorias_Validas');
        $catSheet->setCellValue('A1', 'Nombre Exacto de Categoría Activa');
        $catSheet->getStyle('A1')->getFont()->setBold(true);
        $r = 2;
        foreach ($categoriasActivas as $c) {
            $catSheet->setCellValue("A{$r}", $c['nombre']);
            $r++;
        }
        $catSheet->getColumnDimension('A')->setAutoSize(true);
        $spreadsheet->setActiveSheetIndex(0);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="plantilla_importacion_productos.xlsx"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    /**
     * Lee un archivo .xlsx cargado, valida todas sus filas y las inserta/actualiza en una transacción.
     *
     * @return array{creados: int, actualizados: int}
     * @throws Exception Si alguna fila contiene errores de formato o negocio.
     */
    public function importarProductosDesdeExcel(string $tmpFilePath, int $usuarioId): array
    {
        $spreadsheet = IOFactory::load($tmpFilePath);
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);

        if (count($rows) < 2) {
            throw new Exception('El archivo Excel está vacío o no contiene filas de datos debajo de los encabezados.');
        }

        $categoriaModel = new CategoriaModel($this->db);
        $productoModel  = new ProductoModel($this->db);
        $kardexModel    = new KardexModel($this->db);

        $errores      = [];
        $filasLimpias = [];
        $skusEnArchivo = [];

        // Fase 1: Validación integral antes de tocar la base de datos
        foreach ($rows as $rowIndex => $row) {
            if ($rowIndex === 1) {
                continue; // Saltar fila de encabezados
            }

            $sku     = strtoupper(trim((string) ($row['A'] ?? '')));
            $barcode = trim((string) ($row['B'] ?? ''));
            $nombre  = trim((string) ($row['C'] ?? ''));
            $catName = trim((string) ($row['D'] ?? ''));
            $unidad  = strtoupper(trim((string) ($row['E'] ?? 'UND'))) ?: 'UND';
            $pCompra = (float) ($row['F'] ?? -1);
            $pVenta  = (float) ($row['G'] ?? -1);
            $stockIn = (int) ($row['H'] ?? 0);
            $stockMn = (int) ($row['I'] ?? 5);

            // Ignorar filas completamente vacías al final del Excel
            if ($sku === '' && $nombre === '' && $catName === '') {
                continue;
            }

            if ($sku === '' || mb_strlen($sku) > 40) {
                $errores[] = "Fila {$rowIndex}: El SKU es obligatorio (máx. 40 caracteres).";
            } elseif (isset($skusEnArchivo[$sku])) {
                $errores[] = "Fila {$rowIndex}: El SKU '{$sku}' está repetido dentro del mismo archivo Excel.";
            }
            $skusEnArchivo[$sku] = true;

            if (mb_strlen($nombre) < 3) {
                $errores[] = "Fila {$rowIndex}: El nombre del producto debe tener al menos 3 caracteres.";
            }

            $categoria = $categoriaModel->findByName($catName);
            if (!$categoria || $categoria['estado'] !== 'ACTIVO') {
                $errores[] = "Fila {$rowIndex}: La categoría '{$catName}' no existe o está inactiva.";
            }

            if ($pCompra < 0 || $pVenta <= 0) {
                $errores[] = "Fila {$rowIndex}: Los precios deben ser numéricos válidos (Precio Venta > 0).";
            }

            if ($stockIn < 0 || $stockMn < 0) {
                $errores[] = "Fila {$rowIndex}: El stock inicial y mínimo no pueden ser negativos.";
            }

            if (empty($errores)) {
                $filasLimpias[] = [
                    'sku'           => $sku,
                    'codigo_barras' => $barcode !== '' ? $barcode : null,
                    'nombre'        => $nombre,
                    'categoria_id'  => (int) $categoria['id'],
                    'unidad_medida' => $unidad,
                    'precio_compra' => $pCompra,
                    'precio_venta'  => $pVenta,
                    'stock_actual'  => $stockIn,
                    'stock_minimo'  => $stockMn,
                ];
            }
        }

        if (!empty($errores)) {
            throw new Exception("Se encontraron errores en el archivo Excel:\n• " . implode("\n• ", array_slice($errores, 0, 12)));
        }

        if (empty($filasLimpias)) {
            throw new Exception('No se encontraron registros válidos para importar.');
        }

        // Fase 2: Persistencia transaccional atómica
        $creados      = 0;
        $actualizados = 0;

        try {
            $this->db->beginTransaction();

            foreach ($filasLimpias as $item) {
                $existente = $productoModel->findBySku($item['sku']);

                if ($existente) {
                    $productoModel->update((int) $existente['id'], array_merge($item, [
                        'descripcion' => $existente['descripcion'],
                        'estado'      => 'ACTIVO',
                    ]));
                    $actualizados++;
                } else {
                    $nuevoId = $productoModel->create($item);
                    if ($item['stock_actual'] > 0) {
                        $kardexModel->registrarMovimiento([
                            'producto_id'      => $nuevoId,
                            'usuario_id'       => $usuarioId,
                            'tipo_movimiento'  => 'AJUSTE_POSITIVO',
                            'cantidad'         => $item['stock_actual'],
                            'stock_anterior'   => 0,
                            'stock_nuevo'      => $item['stock_actual'],
                            'referencia_tabla' => 'importacion_excel',
                            'referencia_id'    => $nuevoId,
                            'motivo'           => 'Carga masiva inicial desde Excel',
                        ]);
                    }
                    $creados++;
                }
            }

            $this->db->commit();
            return ['creados' => $creados, 'actualizados' => $actualizados];
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Exporta a Excel el reporte financiero de cierre de caja / rentabilidad (Módulo 4).
     */
    public function exportarReporteCierre(
        array $ventas,
        array $resumen,
        string $fechaInicio,
        string $fechaFin,
        string $empresaNombre
    ): void {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Cierre_Rentabilidad');

        $sheet->mergeCells('A1:H1');
        $sheet->setCellValue('A1', strtoupper($empresaNombre) . " — REPORTE DE CIERRE Y RENTABILIDAD ({$fechaInicio} a {$fechaFin})");
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 13, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        // Resumen KPI
        $sheet->fromArray([
            ['Total Ventas Pagadas', 'Ingresos Brutos', 'Descuentos', 'Impuestos (IVA)', 'Total Facturado', 'Costo Mercancía (COGS)', 'Utilidad Bruta Real'],
            [
                (int) ($resumen['cantidad_ventas'] ?? 0),
                (float) ($resumen['subtotal_ventas'] ?? 0),
                (float) ($resumen['total_descuentos'] ?? 0),
                (float) ($resumen['total_impuestos'] ?? 0),
                (float) ($resumen['total_facturado'] ?? 0),
                (float) ($resumen['costo_ventas'] ?? 0),
                (float) ($resumen['utilidad_bruta'] ?? 0),
            ],
        ], null, 'A3');
        $sheet->getStyle('A3:G3')->getFont()->setBold(true);
        $sheet->getStyle('B4:G4')->getNumberFormat()->setFormatCode('$#,##0.00');

        // Detalle de facturas
        $headers = ['Comprobante', 'Fecha', 'Cliente', 'Cajero', 'Método Pago', 'Subtotal', 'IVA', 'Total'];
        $sheet->fromArray($headers, null, 'A7');
        $sheet->getStyle('A7:H7')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F172A']],
        ]);

        $r = 8;
        foreach ($ventas as $v) {
            $sheet->fromArray([
                $v['numero_comprobante'],
                $v['fecha_venta'],
                $v['cliente_nombre'],
                $v['vendedor_nombre'],
                $v['metodo_pago'],
                (float) $v['subtotal'],
                (float) $v['impuesto'],
                (float) $v['total'],
            ], null, "A{$r}");
            $sheet->getStyle("F{$r}:H{$r}")->getNumberFormat()->setFormatCode('$#,##0.00');
            $r++;
        }

        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = "reporte_cierre_{$fechaInicio}_{$fechaFin}.xlsx";
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}