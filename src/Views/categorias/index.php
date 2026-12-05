<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1">Categorías de Productos</h4>
        <p class="text-muted small mb-0">Organice el catálogo comercial para facilitar filtros y analítica por línea.</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalCrearCategoria">
        <i class="bi bi-plus-circle-fill me-1"></i> Nueva Categoría
    </button>
</div>

<div class="card card-erp">
    <div class="card-body">
        <div class="table-responsive">
            <table id="tablaCategorias" class="table table-hover align-middle w-100">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Descripción</th>
                        <th class="text-center">Productos Asociados</th>
                        <th>Estado</th>
                        <th class="text-end">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categorias as $cat): ?>
                        <tr>
                            <td class="fw-semibold">#<?= (int) $cat['id'] ?></td>
                            <td class="fw-semibold text-dark"><?= htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-muted small"><?= htmlspecialchars((string) ($cat['descripcion'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border"><?= (int) $cat['total_productos'] ?></span>
                            </td>
                            <td>
                                <?php if ($cat['estado'] === 'ACTIVO'): ?>
                                    <span class="badge bg-success">ACTIVO</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">INACTIVO</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <button type="button"
                                        class="btn btn-sm btn-outline-primary btn-editar-categoria"
                                        data-id="<?= (int) $cat['id'] ?>"
                                        data-nombre="<?= htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                        data-descripcion="<?= htmlspecialchars((string) ($cat['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                        data-estado="<?= htmlspecialchars($cat['estado'], ENT_QUOTES, 'UTF-8') ?>">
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

<!-- MODAL CREAR CATEGORÍA -->
<div class="modal fade" id="modalCrearCategoria" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="/categorias/guardar" method="POST" class="modal-content">
            <?= $csrfField ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-tag-fill me-2 text-primary"></i>Nueva Categoría</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nombre de la Categoría *</label>
                    <input type="text" name="nombre" class="form-control" required minlength="3" maxlength="80">
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Descripción</label>
                    <textarea name="descripcion" class="form-control" rows="3" maxlength="255"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar Categoría</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL EDITAR CATEGORÍA -->
<div class="modal fade" id="modalEditarCategoria" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="formEditarCategoria" action="" method="POST" class="modal-content">
            <?= $csrfField ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2 text-primary"></i>Editar Categoría</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Nombre de la Categoría *</label>
                    <input type="text" id="editCatNombre" name="nombre" class="form-control" required minlength="3" maxlength="80">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Descripción</label>
                    <textarea id="editCatDesc" name="descripcion" class="form-control" rows="3" maxlength="255"></textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label fw-semibold">Estado</label>
                    <select id="editCatEstado" name="estado" class="form-select">
                        <option value="ACTIVO">ACTIVO</option>
                        <option value="INACTIVO">INACTIVO</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Actualizar</button>
            </div>
        </form>
    </div>
</div>

<?php
$extraScripts = <<<'HTML'
<script>
document.addEventListener('DOMContentLoaded', function () {
    $('#tablaCategorias').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json' },
        pageLength: 10
    });

    const modalEdit = new bootstrap.Modal(document.getElementById('modalEditarCategoria'));
    document.querySelectorAll('.btn-editar-categoria').forEach(btn => {
        btn.addEventListener('click', () => {
            const baseUrl = window.APP_BASE_URL || '';
            document.getElementById('formEditarCategoria').action = `${baseUrl}/categorias/${btn.dataset.id}/actualizar`;
            document.getElementById('editCatNombre').value = btn.dataset.nombre;
            document.getElementById('editCatDesc').value   = btn.dataset.descripcion;
            document.getElementById('editCatEstado').value = btn.dataset.estado;
            modalEdit.show();
        });
    });
});
</script>
HTML;
?>