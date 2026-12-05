<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Token CSRF accesible desde JavaScript (Fetch / AJAX) -->
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken ?? '', ENT_QUOTES, 'UTF-8') ?>">
    <title><?= htmlspecialchars(($pageTitle ?? 'Panel') . ' | ' . ($appConfig['name'] ?? 'Mini-ERP'), ENT_QUOTES, 'UTF-8') ?></title>

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- DataTables.js Bootstrap 5 CSS -->
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <!-- Select2 + Tema Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
    <!-- Estilos Personalizados Mini-ERP -->
    <link href="/assets/css/erp-custom.css" rel="stylesheet">
    <script>
        window.APP_BASE_URL = <?= json_encode(defined('BASE_URL') ? BASE_URL : '') ?>;
        if (window.APP_BASE_URL) {
            const _origFetch = window.fetch;
            window.fetch = function (input, init) {
                if (typeof input === 'string' && input.startsWith('/') && !input.startsWith('//') && !input.startsWith(window.APP_BASE_URL)) {
                    input = window.APP_BASE_URL + input;
                }
                return _origFetch.call(this, input, init);
            };
        }
    </script>
</head>
<body>
<div class="erp-wrapper">
    <div class="erp-backdrop" id="erpBackdrop"></div>