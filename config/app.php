<?php
/**
 * Configuración global y funciones auxiliares de formato del Mini-ERP.
 */

return [
    'name'       => $_ENV['APP_NAME'] ?? 'Mini-ERP Comercial',
    'env'        => $_ENV['APP_ENV'] ?? 'production',
    'debug'      => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'url'        => rtrim($_ENV['APP_URL'] ?? 'http://localhost:8000', '/'),
    'timezone'   => $_ENV['APP_TIMEZONE'] ?? 'America/Bogota',

    // Parámetros contables
    'iva'        => (float) ($_ENV['IVA_PORCENTAJE'] ?? 0.19),
    'currency'   => [
        'symbol' => $_ENV['MONEDA_SIMBOLO'] ?? '$',
        'code'   => $_ENV['MONEDA_CODIGO'] ?? 'COP',
    ],

    // Información corporativa para documentos PDF (DomPDF)
    'company'    => [
        'name'      => $_ENV['EMPRESA_NOMBRE'] ?? 'Comercializadora TechStore S.A.S.',
        'nit'       => $_ENV['EMPRESA_NIT'] ?? '901.456.789-1',
        'address'   => $_ENV['EMPRESA_DIRECCION'] ?? 'Calle Principal # 10-20',
        'phone'     => $_ENV['EMPRESA_TELEFONO'] ?? '+57 300 000 0000',
        'email'     => $_ENV['EMPRESA_EMAIL'] ?? 'contacto@minierp.local',
    ],
];