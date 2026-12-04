<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Importación Masiva desde Excel</h4>
        <p class="text-muted small mb-0">Cargue o actualice múltiples productos simultáneamente mediante PhpSpreadsheet.</p>
    </div>
    <a href="/productos" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Volver a Productos
    </a>
</div>

<?php if (!empty($flashes['error_importacion'])): ?>
    <div class="alert alert-danger border-0 shadow-sm mb-4">
        <h6 class="fw-bold"><i class="bi bi-x-octagon-fill me-2"></i>La importación fue revertida por errores de validación:</h6>
        <pre class="mb-0 small" style="white-space: pre-wrap;"><?= htmlspecialchars($flashes['error_importacion'], ENT_QUOTES, 'UTF-8') ?></pre>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card card-erp h-100">
            <div class="card-header">
                <i class="bi bi-info-circle me-2 text-primary"></i>Instrucciones de Carga
            </div>
            <div class="card-body">
                <ol class="small text-secondary ps-3 mb-4">
                    <li class="mb-2">Descargue la <strong>plantilla oficial .xlsx</strong> usando el botón inferior.</li>
                    <li class="mb-2">Complete las columnas desde la fila 2 sin alterar el orden de los encabezados.</li>
                    <li class="mb-2">La columna <code>categoria</code> debe coincidir exactamente con una categoría activa (consulte la segunda pestaña del archivo).</li>
                    <li class="mb-2">Si el <code>sku</code> ya existe en el sistema, se actualizarán sus datos y precios; si es nuevo, se creará con su stock inicial auditado en el Kardex.</li>
                    <li>Si una sola fila tiene error, toda la operación se revierte (<code>ROLLBACK</code>) para proteger la integridad de los datos.</li>
                </ol>

                <a href="/productos/plantilla-excel" class="btn btn-success w-100">
                    <i class="bi bi-file-earmark-arrow-down me-1"></i> Descargar Plantilla Excel (.xlsx)
                </a>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card card-erp h-100">
            <div class="card-header">
                <i class="bi bi-cloud-upload me-2 text-primary"></i>Subir Archivo Excel
            </div>
            <div class="card-body d-flex flex-column justify-content-center">
                <form action="/productos/importar-excel" method="POST" enctype="multipart/form-data" id="formImportarExcel">
                    <?= $csrfField ?>

                    <div class="mb-4">
                        <label for="archivo_excel" class="form-label fw-semibold">Seleccione archivo (.xlsx o .xls) *</label>
                        <input type="file"
                               class="form-control form-control-lg"
                               id="archivo_excel"
                               name="archivo_excel"
                               accept=".xlsx,.xls"
                               required>
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100">
                        <i class="bi bi-gear-wide-connected me-2"></i> Procesar e Importar Inventario
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>