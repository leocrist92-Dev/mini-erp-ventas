<?php
$simbolo = $appConfig['currency']['symbol'] ?? '$';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Directorio de Proveedores</h4>
        <p class="text-muted small mb-0">Administre las empresas abastecedoras de mercancía para el módulo de Compras.</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCrearProveedor">
        <i class="bi bi-building-add me-1"></i> Nuevo Proveedor
    </button>
</div>

<div class="card card-erp">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaProveedores" class="table table-hover align-middle w-100">
                <thead class="table-light">
                    <tr>
                        <th>NIT / RUC</th>
                        <th>Razón Social</th>
                        <th>Contacto</th>
                        <th>Teléfono / Correo</th>
                        <th class="text-end">Compras Totales</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($proveedores as $pr): ?>
                        <tr>
                            <td class="fw-bold text-primary"><?= htmlspecialchars($pr['nit_ruc'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($pr['razon_social'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php if (!empty($pr['direccion'])): ?>
                                    <small class="text-muted"><i class="bi bi-geo-alt"></i> <?= htmlspecialchars($pr['direccion'], ENT_QUOTES, 'UTF-8') ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="small"><?= htmlspecialchars((string) ($pr['contacto_nombre'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="small">
                                <div><?= htmlspecialchars((string) ($pr['telefono'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="text-muted"><?= htmlspecialchars((string) ($pr['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td class="text-end">
                                <div class="fw-semibold"><?= $simbolo . number_format((float) $pr['monto_comprado'], 2) ?></div>
                                <small class="text-muted"><?= (int) $pr['total_compras'] ?> facturas</small>
                            </td>
                            <td>
                                <?php if ($pr['estado'] === 'ACTIVO'): ?>
                                    <span class="badge bg-success">ACTIVO</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">INACTIVO</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary btn-editar-proveedor"
                                        data-id="<?= (int) $pr['id'] ?>"
                                        data-nit="<?= htmlspecialchars($pr['nit_ruc'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-razon="<?= htmlspecialchars($pr['razon_social'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-contacto="<?= htmlspecialchars((string) ($pr['contacto_nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                        data-telefono="<?= htmlspecialchars((string) ($pr['telefono'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                        data-email="<?= htmlspecialchars((string) ($pr['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                        data-direccion="<?= htmlspecialchars((string) ($pr['direccion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                        data-estado="<?= htmlspecialchars($pr['estado'], ENT_QUOTES, 'UTF-8') ?>">
                                    <i class="bi bi-pencil-square me-1"></i> Editar
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL CREAR PROVEEDOR -->
<div class="modal fade" id="modalCrearProveedor" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form action="/proveedores/guardar" method="POST" class="modal-content">
            <?= $csrfField ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-building-add me-2 text-primary"></i>Registrar Nuevo Proveedor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">NIT / RUC *</label>
                        <input type="text" name="nit_ruc" class="form-control text-uppercase" required minlength="4" maxlength="30">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Razón Social *</label>
                        <input type="text" name="razon_social" class="form-control" required minlength="3" maxlength="150">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Nombre de Contacto / Asesor</label>
                        <input type="text" name="contacto_nombre" class="form-control" maxlength="120">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Teléfono</label>
                        <input type="text" name="telefono" class="form-control" maxlength="30">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Correo Electrónico</label>
                        <input type="email" name="email" class="form-control" maxlength="120">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Dirección Física</label>
                        <input type="text" name="direccion" class="form-control" maxlength="255">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar Proveedor</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDITAR PROVEEDOR -->
<div class="modal fade" id="modalEditarProveedor" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="formEditarProveedor" action="" method="POST" class="modal-content">
            <?= $csrfField ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2 text-primary"></i>Editar Proveedor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">NIT / RUC *</label>
                        <input type="text" id="editProvNit" name="nit_ruc" class="form-control text-uppercase" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Razón Social *</label>
                        <input type="text" id="editProvRazon" name="razon_social" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Nombre de Contacto</label>
                        <input type="text" id="editProvContacto" name="contacto_nombre" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Teléfono</label>
                        <input type="text" id="editProvTel" name="telefono" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Correo Electrónico</label>
                        <input type="email" id="editProvEmail" name="email" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Estado</label>
                        <select id="editProvEstado" name="estado" class="form-select">
                            <option value="ACTIVO">ACTIVO</option>
                            <option value="INACTIVO">INACTIVO</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Dirección</label>
                        <input type="text" id="editProvDir" name="direccion" class="form-control">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Actualizar Proveedor</button>
            </div>
        </form>
    </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () {
    $('#tablaProveedores').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json' },
        pageLength: 10
    });

    const modalEdit = new bootstrap.Modal(document.getElementById('modalEditarProveedor'));
    document.querySelectorAll('.btn-editar-proveedor').forEach(btn => {
        btn.addEventListener('click', () => {
            const baseUrl = window.APP_BASE_URL || '';
            document.getElementById('formEditarProveedor').action = `${baseUrl}/proveedores/${btn.dataset.id}/actualizar`;
            document.getElementById('editProvNit').value      = btn.dataset.nit;
            document.getElementById('editProvRazon').value    = btn.dataset.razon;
            document.getElementById('editProvContacto').value = btn.dataset.contacto;
            document.getElementById('editProvTel').value      = btn.dataset.telefono;
            document.getElementById('editProvEmail').value    = btn.dataset.email;
            document.getElementById('editProvDir').value      = btn.dataset.direccion;
            document.getElementById('editProvEstado').value   = btn.dataset.estado;
            modalEdit.show();
        });
    });
});
</script>
HTML;
?>