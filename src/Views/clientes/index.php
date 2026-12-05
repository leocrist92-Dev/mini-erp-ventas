<?php
$simbolo = $appConfig['currency']['symbol'] ?? '$';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Directorio de Clientes</h4>
        <p class="text-muted small mb-0">Administre los compradores registrados para facturación electrónica y seguimiento comercial.</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCrearCliente">
        <i class="bi bi-person-plus-fill me-1"></i> Nuevo Cliente
    </button>
</div>

<div class="card card-erp">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaClientes" class="table table-hover align-middle w-100">
                <thead class="table-light">
                    <tr>
                        <th>Documento</th>
                        <th>Nombre / Razón Social</th>
                        <th>Teléfono / Correo</th>
                        <th class="text-end">Compras Realizadas</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clientes as $cli): ?>
                        <tr>
                            <td>
                                <span class="badge bg-light text-dark border"><?= htmlspecialchars($cli['tipo_documento'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="fw-bold text-primary ms-1"><?= htmlspecialchars($cli['numero_documento'], ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= htmlspecialchars($cli['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></div>
                                <?php if (!empty($cli['direccion'])): ?>
                                    <small class="text-muted"><i class="bi bi-geo-alt"></i> <?= htmlspecialchars($cli['direccion'], ENT_QUOTES, 'UTF-8') ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <div><?= htmlspecialchars((string) ($cli['telefono'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="text-muted"><?= htmlspecialchars((string) ($cli['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td class="text-end">
                                <div class="fw-semibold"><?= $simbolo . number_format((float) $cli['monto_comprado'], 2) ?></div>
                                <small class="text-muted"><?= (int) $cli['total_ventas'] ?> facturas</small>
                            </td>
                            <td>
                                <?php if ($cli['estado'] === 'ACTIVO'): ?>
                                    <span class="badge bg-success">ACTIVO</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">INACTIVO</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary btn-editar-cliente"
                                        data-id="<?= (int) $cli['id'] ?>"
                                        data-tipo="<?= htmlspecialchars($cli['tipo_documento'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-doc="<?= htmlspecialchars($cli['numero_documento'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-nombre="<?= htmlspecialchars($cli['nombre_completo'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-tel="<?= htmlspecialchars((string) ($cli['telefono'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                        data-email="<?= htmlspecialchars((string) ($cli['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                        data-dir="<?= htmlspecialchars((string) ($cli['direccion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                        data-estado="<?= htmlspecialchars($cli['estado'], ENT_QUOTES, 'UTF-8') ?>">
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

<!-- MODAL CREAR CLIENTE -->
<div class="modal fade" id="modalCrearCliente" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form action="/clientes/guardar" method="POST" class="modal-content">
            <?= $csrfField ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus me-2 text-primary"></i>Registrar Nuevo Cliente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Tipo Documento *</label>
                        <select name="tipo_documento" class="form-select" required>
                            <option value="CC">Cédula de Ciudadanía (CC)</option>
                            <option value="NIT">NIT Empresarial</option>
                            <option value="CE">Cédula Extranjería (CE)</option>
                            <option value="PASAPORTE">Pasaporte</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Número de Documento *</label>
                        <input type="text" name="numero_documento" class="form-control text-uppercase" required minlength="3" maxlength="30">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Nombre Completo o Razón Social *</label>
                        <input type="text" name="nombre_completo" class="form-control" required minlength="3" maxlength="150">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Teléfono</label>
                        <input type="text" name="telefono" class="form-control" maxlength="30">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Correo Electrónico</label>
                        <input type="email" name="email" class="form-control" maxlength="120">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Dirección</label>
                        <input type="text" name="direccion" class="form-control" maxlength="255">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar Cliente</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDITAR CLIENTE -->
<div class="modal fade" id="modalEditarCliente" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="formEditarCliente" action="" method="POST" class="modal-content">
            <?= $csrfField ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2 text-primary"></i>Editar Cliente</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Tipo Documento *</label>
                        <select id="editCliTipo" name="tipo_documento" class="form-select" required>
                            <option value="CC">CC</option>
                            <option value="NIT">NIT</option>
                            <option value="CE">CE</option>
                            <option value="PASAPORTE">PASAPORTE</option>
                            <option value="CF">CF</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Número de Documento *</label>
                        <input type="text" id="editCliDoc" name="numero_documento" class="form-control text-uppercase" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Nombre Completo *</label>
                        <input type="text" id="editCliNombre" name="nombre_completo" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Teléfono</label>
                        <input type="text" id="editCliTel" name="telefono" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Correo Electrónico</label>
                        <input type="email" id="editCliEmail" name="email" class="form-control">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label fw-semibold">Dirección</label>
                        <input type="text" id="editCliDir" name="direccion" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Estado</label>
                        <select id="editCliEstado" name="estado" class="form-select">
                            <option value="ACTIVO">ACTIVO</option>
                            <option value="INACTIVO">INACTIVO</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Actualizar Cliente</button>
            </div>
        </form>
    </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () {
    $('#tablaClientes').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json' },
        pageLength: 10
    });

    const modalEdit = new bootstrap.Modal(document.getElementById('modalEditarCliente'));
    document.querySelectorAll('.btn-editar-cliente').forEach(btn => {
        btn.addEventListener('click', () => {
            const baseUrl = window.APP_BASE_URL || '';
            document.getElementById('formEditarCliente').action = `${baseUrl}/clientes/${btn.dataset.id}/actualizar`;
            document.getElementById('editCliTipo').value   = btn.dataset.tipo;
            document.getElementById('editCliDoc').value    = btn.dataset.doc;
            document.getElementById('editCliNombre').value = btn.dataset.nombre;
            document.getElementById('editCliTel').value    = btn.dataset.tel;
            document.getElementById('editCliEmail').value  = btn.dataset.email;
            document.getElementById('editCliDir').value    = btn.dataset.dir;
            document.getElementById('editCliEstado').value = btn.dataset.estado;
            modalEdit.show();
        });
    });
});
</script>
HTML;
?>