<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Usuarios del Sistema</h4>
        <p class="text-muted small mb-0">Administre las cuentas de acceso y los permisos por rol (RBAC).</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCrearUsuario">
        <i class="bi bi-person-plus-fill me-1"></i> Nuevo Usuario
    </button>
</div>

<div class="card card-erp">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaUsuarios" class="table table-hover align-middle w-100">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Nombre Completo</th>
                        <th>Correo Electrónico</th>
                        <th>Rol</th>
                        <th>Estado</th>
                        <th>Último Acceso</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $u): ?>
                        <tr>
                            <td class="fw-semibold">#<?= (int) $u['id'] ?></td>
                            <td><?= htmlspecialchars($u['nombre_completo'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <?php
                                    $rolBadge = match ($u['rol_nombre']) {
                                        'ADMIN'       => 'bg-dark',
                                        'VENDEDOR'    => 'bg-primary',
                                        'ALMACENISTA' => 'bg-info text-dark',
                                        default       => 'bg-secondary',
                                    };
                                ?>
                                <span class="badge <?= $rolBadge ?>"><?= htmlspecialchars($u['rol_nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                            </td>
                            <td>
                                <?php if ($u['estado'] === 'ACTIVO'): ?>
                                    <span class="badge bg-success">ACTIVO</span>
                                <?php elseif ($u['estado'] === 'BLOQUEADO'): ?>
                                    <span class="badge bg-danger">BLOQUEADO (<?= (int) $u['intentos_fallidos'] ?> fallos)</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">INACTIVO</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted">
                                <?= $u['ultimo_acceso'] ? htmlspecialchars($u['ultimo_acceso'], ENT_QUOTES, 'UTF-8') : 'Sin registros' ?>
                            </td>
                            <td class="text-end">
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary btn-editar-usuario"
                                        data-id="<?= (int) $u['id'] ?>"
                                        data-nombre="<?= htmlspecialchars($u['nombre_completo'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-email="<?= htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-rol="<?= (int) $u['rol_id'] ?>"
                                        title="Editar usuario">
                                    <i class="bi bi-pencil-square"></i>
                                </button>

                                <?php if ((int) $u['id'] !== (int) ($authUser['id'] ?? 0)): ?>
                                    <form action="/usuarios/<?= (int) $u['id'] ?>/estado" method="POST" class="d-inline form-estado-usuario">
                                        <?= $csrfField ?>
                                        <button type="submit"
                                                class="btn btn-sm <?= $u['estado'] === 'ACTIVO' ? 'btn-outline-danger' : 'btn-outline-success' ?>"
                                                title="<?= $u['estado'] === 'ACTIVO' ? 'Inactivar cuenta' : 'Activar / Desbloquear cuenta' ?>">
                                            <i class="bi <?= $u['estado'] === 'ACTIVO' ? 'bi-person-x' : 'bi-person-check' ?>"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL CREAR USUARIO -->
<div class="modal fade" id="modalCrearUsuario" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="/usuarios/guardar" method="POST" class="modal-content">
            <?= $csrfField ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-person-plus me-2 text-primary"></i>Registrar Nuevo Usuario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nombre Completo *</label>
                    <input type="text" name="nombre_completo" class="form-control" required minlength="3">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Correo Electrónico *</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Rol de Acceso *</label>
                    <select name="rol_id" class="form-select" required>
                        <option value="">Seleccione un rol...</option>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= (int) $r['id'] ?>">
                                <?= htmlspecialchars($r['nombre'] . ' — ' . $r['descripcion'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Contraseña Inicial (mín. 8 caracteres) *</label>
                    <input type="password" name="password" class="form-control" required minlength="8">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar Usuario</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDITAR USUARIO -->
<div class="modal fade" id="modalEditarUsuario" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formEditarUsuario" action="" method="POST" class="modal-content">
            <?= $csrfField ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2 text-primary"></i>Editar Usuario</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nombre Completo *</label>
                    <input type="text" id="editNombre" name="nombre_completo" class="form-control" required minlength="3">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Correo Electrónico *</label>
                    <input type="email" id="editEmail" name="email" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Rol de Acceso *</label>
                    <select id="editRol" name="rol_id" class="form-select" required>
                        <?php foreach ($roles as $r): ?>
                            <option value="<?= (int) $r['id'] ?>"><?= htmlspecialchars($r['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Nueva Contraseña <small class="text-muted">(dejar vacío para mantener la actual)</small></label>
                    <input type="password" name="password" class="form-control" minlength="8">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Actualizar Cambios</button>
            </div>
        </form>
    </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () {
    $('#tablaUsuarios').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json' },
        pageLength: 10
    });

    const modalEditar = new bootstrap.Modal(document.getElementById('modalEditarUsuario'));
    document.querySelectorAll('.btn-editar-usuario').forEach(btn => {
        btn.addEventListener('click', () => {
            const baseUrl = window.APP_BASE_URL || '';
            document.getElementById('formEditarUsuario').action = `${baseUrl}/usuarios/${btn.dataset.id}/actualizar`;
            document.getElementById('editNombre').value = btn.dataset.nombre;
            document.getElementById('editEmail').value  = btn.dataset.email;
            document.getElementById('editRol').value    = btn.dataset.rol;
            modalEditar.show();
        });
    });

    document.querySelectorAll('.form-estado-usuario').forEach(form => {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            Swal.fire({
                title: '¿Cambiar estado de la cuenta?',
                text: 'Se actualizará el permiso de acceso de este usuario.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#1e3a8a',
                cancelButtonText: 'Cancelar',
                confirmButtonText: 'Sí, confirmar'
            }).then(result => {
                if (result.isConfirmed) form.submit();
            });
        });
    });
});
</script>
HTML;
?>