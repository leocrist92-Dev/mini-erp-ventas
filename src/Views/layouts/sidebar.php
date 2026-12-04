<?php
$rolActual    = $authUser['rol'] ?? '';
$nombreActual = $authUser['nombre'] ?? 'Usuario';
$rutaActual   = $currentPath ?? '/dashboard';

// Consulta rápida de alerta transversal: productos en stock mínimo
$productosCriticosCount = 0;
try {
    if (isset($this->db)) {
        $stmtCrit = $this->db->query(
            "SELECT COUNT(*) FROM productos WHERE estado = 'ACTIVO' AND stock_actual <= stock_minimo"
        );
        $productosCriticosCount = (int) $stmtCrit->fetchColumn();
    }
} catch (\Throwable $e) {
    $productosCriticosCount = 0;
}

$isActive = static function (string $prefix) use ($rutaActual): string {
    return str_starts_with($rutaActual, $prefix) ? 'active' : '';
};
?>

<!-- SIDEBAR LATERAL DINÁMICO SEGÚN ROL -->
<aside class="erp-sidebar" id="erpSidebar">
    <div class="erp-brand">
        <div class="erp-brand-icon">
            <i class="bi bi-box-seam-fill"></i>
        </div>
        <div>
            <div class="fw-bold text-white lh-1"><?= htmlspecialchars($appConfig['name'] ?? 'Mini-ERP', ENT_QUOTES, 'UTF-8') ?></div>
            <small class="text-secondary" style="font-size: 0.72rem;">Gestión Comercial & POS</small>
        </div>
    </div>

    <nav class="nav flex-column flex-grow-1 pb-3">
        <div class="erp-nav-section">Principal</div>
        <a class="nav-link <?= $isActive('/dashboard') ?>" href="/dashboard">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard Financiero</span>
        </a>

        <!-- MÓDULO 3: VENTAS Y POS (ADMIN y VENDEDOR) -->
        <?php if (in_array($rolActual, ['ADMIN', 'VENDEDOR'], true)): ?>
            <div class="erp-nav-section">Punto de Venta</div>
            <a class="nav-link <?= $isActive('/pos') ?>" href="/pos">
                <i class="bi bi-cart-check-fill text-info"></i>
                <span>Nueva Venta (POS)</span>
            </a>
            <a class="nav-link <?= $isActive('/ventas') ?>" href="/ventas">
                <i class="bi bi-receipt-cutoff"></i>
                <span>Historial de Ventas</span>
            </a>
            <a class="nav-link <?= $isActive('/clientes') ?>" href="/clientes">
                <i class="bi bi-people"></i>
                <span>Clientes</span>
            </a>
        <?php endif; ?>

        <!-- MÓDULO 1: INVENTARIO (TODOS LOS ROLES, LECTURA PARA VENDEDOR) -->
        <div class="erp-nav-section">Almacén e Inventario</div>
        <a class="nav-link <?= $isActive('/productos') ?>" href="/productos">
            <i class="bi bi-boxes"></i>
            <span class="flex-grow-1">Productos</span>
            <?php if ($productosCriticosCount > 0): ?>
                <span class="badge bg-danger rounded-pill" title="Productos en stock crítico">
                    <?= $productosCriticosCount ?>
                </span>
            <?php endif; ?>
        </a>

        <?php if (in_array($rolActual, ['ADMIN', 'ALMACENISTA'], true)): ?>
            <a class="nav-link <?= $isActive('/categorias') ?>" href="/categorias">
                <i class="bi bi-tags"></i>
                <span>Categorías</span>
            </a>

            <!-- MÓDULO 2: PROVEEDORES Y COMPRAS (ADMIN y ALMACENISTA) -->
            <div class="erp-nav-section">Abastecimiento</div>
            <a class="nav-link <?= $isActive('/compras/crear') ?>" href="/compras/crear">
                <i class="bi bi-bag-plus-fill text-warning"></i>
                <span>Registrar Compra</span>
            </a>
            <a class="nav-link <?= ($rutaActual === '/compras' || str_contains($rutaActual, '/detalle')) && str_starts_with($rutaActual, '/compras') ? 'active' : '' ?>" href="/compras">
                <i class="bi bi-truck"></i>
                <span>Historial de Compras</span>
            </a>
            <a class="nav-link <?= $isActive('/proveedores') ?>" href="/proveedores">
                <i class="bi bi-building"></i>
                <span>Proveedores</span>
            </a>
        <?php endif; ?>

        <!-- MÓDULO 0 Y REPORTES GERENCIALES (EXCLUSIVO ADMIN) -->
        <?php if ($rolActual === 'ADMIN'): ?>
            <div class="erp-nav-section">Administración</div>
            <a class="nav-link <?= $isActive('/reportes') ?>" href="/reportes/cierre">
                <i class="bi bi-file-earmark-bar-graph"></i>
                <span>Cierre y Rentabilidad</span>
            </a>
            <a class="nav-link <?= $isActive('/usuarios') ?>" href="/usuarios">
                <i class="bi bi-shield-lock"></i>
                <span>Usuarios y Roles</span>
            </a>
        <?php endif; ?>
    </nav>

    <div class="p-3 border-top border-secondary border-opacity-25">
        <div class="small text-secondary mb-1">Sesión activa como:</div>
        <div class="fw-semibold text-white text-truncate"><?= htmlspecialchars($nombreActual, ENT_QUOTES, 'UTF-8') ?></div>
        <span class="badge bg-primary bg-opacity-75 mt-1"><?= htmlspecialchars($rolActual, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
</aside>

<!-- CONTENEDOR PRINCIPAL DERECHO -->
<div class="erp-main">
    <header class="erp-topbar">
        <div class="d-flex align-items-center gap-2">
            <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" id="btnToggleSidebar">
                <i class="bi bi-list fs-5"></i>
            </button>
            <h5 class="mb-0 fw-bold text-dark"><?= htmlspecialchars($pageTitle ?? 'Panel de Control', ENT_QUOTES, 'UTF-8') ?></h5>
        </div>

        <div class="d-flex align-items-center gap-3">
            <?php if ($productosCriticosCount > 0): ?>
                <a href="/productos?solo_criticos=1" class="btn btn-sm btn-outline-danger d-none d-sm-inline-flex align-items-center gap-1">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span><?= $productosCriticosCount ?> Stock Bajo</span>
                </a>
            <?php endif; ?>

            <div class="d-none d-md-flex align-items-center gap-2 text-muted small">
                <i class="bi bi-person-circle fs-5 text-primary"></i>
                <span><?= htmlspecialchars($nombreActual, ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <form action="/logout" method="POST" class="m-0">
                <?= $csrfField ?? '' ?>
                <button type="submit" class="btn btn-sm btn-outline-dark d-flex align-items-center gap-1">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Salir</span>
                </button>
            </form>
        </div>
    </header>

    <main class="erp-content">