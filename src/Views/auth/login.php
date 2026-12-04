<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión | <?= htmlspecialchars($appConfig['name'] ?? 'Mini-ERP Comercial', ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/assets/css/erp-custom.css" rel="stylesheet">
</head>
<body class="login-page-bg">

<div class="card login-card bg-white p-4 p-md-5">
    <div class="text-center mb-4">
        <div class="erp-brand-icon mx-auto mb-3" style="width:54px;height:54px;font-size:1.6rem;">
            <i class="bi bi-box-seam-fill"></i>
        </div>
        <h4 class="fw-bold text-dark mb-1"><?= htmlspecialchars($appConfig['name'] ?? 'Mini-ERP Comercial', ENT_QUOTES, 'UTF-8') ?></h4>
        <p class="text-muted small mb-0">Inventario • Compras • Punto de Venta • Analítica</p>
    </div>

    <form action="/login" method="POST" autocomplete="off">
        <?= $csrfField ?? '' ?>

        <div class="mb-3">
            <label for="email" class="form-label fw-semibold small text-secondary">Correo Electrónico</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-envelope text-muted"></i></span>
                <input type="email"
                       class="form-control"
                       id="email"
                       name="email"
                       value="<?= htmlspecialchars((string) ($flashes['old_email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                       placeholder="usuario@minierp.com"
                       required
                       autofocus>
            </div>
        </div>

        <div class="mb-4">
            <label for="password" class="form-label fw-semibold small text-secondary">Contraseña</label>
            <div class="input-group">
                <span class="input-group-text bg-light"><i class="bi bi-lock text-muted"></i></span>
                <input type="password"
                       class="form-control"
                       id="password"
                       name="password"
                       placeholder="••••••••"
                       required>
                <button class="btn btn-outline-secondary" type="button" id="btnTogglePass" title="Mostrar/Ocultar">
                    <i class="bi bi-eye" id="iconPass"></i>
                </button>
            </div>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold shadow-sm">
            <i class="bi bi-box-arrow-in-right me-1"></i> Ingresar al Sistema
        </button>
    </form>

    <!-- Accesos rápidos para demostración académica -->
    <div class="mt-4 pt-3 border-top">
        <div class="text-center text-muted small mb-2">Cuentas de prueba (clave: <code>password</code>):</div>
        <div class="d-flex justify-content-center gap-2 flex-wrap">
            <button type="button" class="btn btn-sm btn-outline-primary btn-demo-cred" data-email="admin@minierp.com">
                Admin
            </button>
            <button type="button" class="btn btn-sm btn-outline-success btn-demo-cred" data-email="vendedor@minierp.com">
                Vendedor POS
            </button>
            <button type="button" class="btn btn-sm btn-outline-warning text-dark btn-demo-cred" data-email="almacen@minierp.com">
                Almacenista
            </button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Mostrar/ocultar contraseña
    const btnPass  = document.getElementById('btnTogglePass');
    const inputPwd = document.getElementById('password');
    const iconPass = document.getElementById('iconPass');

    btnPass?.addEventListener('click', () => {
        const isPwd = inputPwd.type === 'password';
        inputPwd.type = isPwd ? 'text' : 'password';
        iconPass.className = isPwd ? 'bi bi-eye-slash' : 'bi bi-eye';
    });

    // Autocompletar usuario demo
    document.querySelectorAll('.btn-demo-cred').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('email').value = btn.dataset.email;
            inputPwd.value = 'password';
        });
    });

    // Alertas Flash
    <?php foreach (['error', 'warning', 'info', 'success'] as $flashKey): ?>
        <?php if (!empty($flashes[$flashKey])): ?>
            Swal.fire({
                icon: <?= json_encode($flashKey) ?>,
                title: <?= json_encode($flashKey === 'error' ? 'Acceso Denegado' : 'Aviso del Sistema') ?>,
                text: <?= json_encode((string) $flashes[$flashKey], JSON_UNESCAPED_UNICODE) ?>,
                confirmButtonColor: '#1e3a8a'
            });
        <?php endif; ?>
    <?php endforeach; ?>
});
</script>
</body>
</html>