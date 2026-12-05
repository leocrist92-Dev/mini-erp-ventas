</main>

    <footer class="bg-white border-top py-2 px-4 text-muted small d-flex justify-content-between align-items-center">
        <span>&copy; <?= date('Y') ?> <?= htmlspecialchars($appConfig['company']['name'] ?? 'Mini-ERP Comercial', ENT_QUOTES, 'UTF-8') ?></span>
        <span>Arquitectura MVC Modular • PHP 8 + MySQL InnoDB</span>
    </footer>
</div> <!-- Fin .erp-main -->
</div> <!-- Fin .erp-wrapper -->

<!-- jQuery 3.7 (Requerido por DataTables y Select2) -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<!-- Bootstrap 5.3 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- DataTables.js + Integración Bootstrap 5 -->
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<!-- Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    // Inyectar automáticamente token CSRF y prefijo de subdirectorio en todas las peticiones AJAX jQuery
    if (window.jQuery) {
        $.ajaxSetup({
            headers: { 'X-CSRF-TOKEN': csrfToken }
        });
        if (window.APP_BASE_URL) {
            $.ajaxPrefilter(function (options) {
                if (options.url && options.url.startsWith('/') && !options.url.startsWith('//') && !options.url.startsWith(window.APP_BASE_URL)) {
                    options.url = window.APP_BASE_URL + options.url;
                }
            });
        }
    }

    // Toggle Sidebar en pantallas móviles/tablets
    const sidebar   = document.getElementById('erpSidebar');
    const backdrop  = document.getElementById('erpBackdrop');
    const btnToggle = document.getElementById('btnToggleSidebar');

    if (btnToggle && sidebar && backdrop) {
        btnToggle.addEventListener('click', () => {
            sidebar.classList.toggle('show');
            backdrop.classList.toggle('show');
        });
        backdrop.addEventListener('click', () => {
            sidebar.classList.remove('show');
            backdrop.classList.remove('show');
        });
    }

    // Renderizar mensajes Flash de sesión mediante SweetAlert2
    <?php if (!empty($flashes)): ?>
        <?php foreach ($flashes as $type => $msg): ?>
            <?php
                $icon = match ($type) {
                    'success' => 'success',
                    'error'   => 'error',
                    'warning' => 'warning',
                    default   => 'info',
                };
            ?>
            Swal.fire({
                icon: <?= json_encode($icon) ?>,
                title: <?= json_encode($type === 'error' ? 'Atención' : ($type === 'success' ? 'Operación Exitosa' : 'Aviso')) ?>,
                text: <?= json_encode((string) $msg, JSON_UNESCAPED_UNICODE) ?>,
                confirmButtonColor: '#1e3a8a',
                timer: <?= $type === 'success' ? 3200 : 5000 ?>,
                timerProgressBar: true
            });
        <?php endforeach; ?>
    <?php endif; ?>
});
</script>

<?php if (!empty($extraScripts)): ?>
    <?= $extraScripts ?>
<?php endif; ?>
</body>
</html>