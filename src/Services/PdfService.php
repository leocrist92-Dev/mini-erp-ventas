<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;

/**
 * Integra la librería Open Source DomPDF para renderizar plantillas HTML/CSS
 * en comprobantes de venta y reportes gerenciales listos para imprimir.
 */
class PdfService
{
    public function __construct(
        private array $appConfig
    ) {}

    /**
     * Genera y envía al navegador la factura de venta en formato PDF.
     */
    public function generarFacturaVenta(array $venta, array $detalles): void
    {
        $html = $this->renderTemplate('pdf/factura_venta', [
            'venta'     => $venta,
            'detalles'  => $detalles,
            'appConfig' => $this->appConfig,
        ]);

        $filename = $venta['numero_comprobante'] . '.pdf';
        $this->streamPdf($html, $filename, 'letter', 'portrait', false);
    }

    /**
     * Genera y envía al navegador el reporte ejecutivo de cierre y rentabilidad en PDF.
     */
    public function generarReporteCierre(
        array $ventas,
        array $resumen,
        string $fechaInicio,
        string $fechaFin
    ): void {
        $html = $this->renderTemplate('pdf/reporte_financiero', [
            'ventas'      => $ventas,
            'resumen'     => $resumen,
            'fechaInicio' => $fechaInicio,
            'fechaFin'    => $fechaFin,
            'appConfig'   => $this->appConfig,
        ]);

        $filename = "cierre_rentabilidad_{$fechaInicio}_{$fechaFin}.pdf";
        $this->streamPdf($html, $filename, 'letter', 'landscape', false);
    }

    private function renderTemplate(string $templatePath, array $data): string
    {
        $file = BASE_PATH . '/src/Views/' . ltrim($templatePath, '/') . '.php';
        if (!file_exists($file)) {
            throw new RuntimeException("Plantilla PDF no encontrada: {$templatePath}");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }

    private function streamPdf(
        string $html,
        string $filename,
        string $paperSize = 'letter',
        string $orientation = 'portrait',
        bool $download = false
    ): void {
        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper($paperSize, $orientation);
        $dompdf->render();

        $dompdf->stream($filename, [
            'Attachment' => $download,
        ]);
        exit;
    }
}