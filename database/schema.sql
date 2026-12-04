-- ============================================================================
-- BASE DE DATOS: MINI-ERP (INVENTARIO, COMPRAS, VENTAS Y DASHBOARD)
-- MOTOR: MySQL 8.0+ / MariaDB 10.6+ (InnoDB, UTF8MB4)
-- NORMALIZACIÓN: Tercera Forma Normal (3FN) + Trazabilidad Kardex
-- ============================================================================

CREATE DATABASE IF NOT EXISTS mini_erp_ventas
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE mini_erp_ventas;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Limpieza ordenada para reinstalación limpia
DROP VIEW IF EXISTS vw_flujo_mensual;
DROP VIEW IF EXISTS vw_top_productos_vendidos;
DROP VIEW IF EXISTS vw_productos_bajo_stock;

DROP TABLE IF EXISTS movimientos_inventario;
DROP TABLE IF EXISTS detalle_ventas;
DROP TABLE IF EXISTS ventas;
DROP TABLE IF EXISTS detalle_compras;
DROP TABLE IF EXISTS compras;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS proveedores;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS auditoria_accesos;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS roles;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- 1. MÓDULO DE SEGURIDAD Y AUDITORÍA
-- ============================================================================

CREATE TABLE roles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,
    descripcion VARCHAR(255) NULL,
    permisos_json JSON NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uk_roles_nombre UNIQUE (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rol_id INT UNSIGNED NOT NULL,
    nombre_completo VARCHAR(120) NOT NULL,
    email VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    intentos_fallidos TINYINT UNSIGNED NOT NULL DEFAULT 0,
    estado ENUM('ACTIVO','INACTIVO','BLOQUEADO') NOT NULL DEFAULT 'ACTIVO',
    ultimo_acceso DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uk_usuarios_email UNIQUE (email),
    INDEX idx_usuarios_estado (estado),
    CONSTRAINT fk_usuarios_rol FOREIGN KEY (rol_id)
        REFERENCES roles(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE auditoria_accesos (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NULL,
    email_intentado VARCHAR(120) NOT NULL,
    accion ENUM('LOGIN_OK','LOGIN_FAIL','LOGOUT','ANULACION_VENTA','ANULACION_COMPRA','AJUSTE_STOCK') NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    detalle VARCHAR(255) NULL,
    fecha_evento TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_auditoria_fecha (fecha_evento),
    INDEX idx_auditoria_usuario (usuario_id),
    CONSTRAINT fk_auditoria_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 2. MÓDULO DE CATÁLOGO E INVENTARIO (NÚCLEO DEL ERP)
-- ============================================================================

CREATE TABLE categorias (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(80) NOT NULL,
    descripcion VARCHAR(255) NULL,
    estado ENUM('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uk_categorias_nombre UNIQUE (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE productos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    categoria_id INT UNSIGNED NOT NULL,
    sku VARCHAR(40) NOT NULL,
    codigo_barras VARCHAR(64) NULL,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT NULL,
    unidad_medida VARCHAR(20) NOT NULL DEFAULT 'UND',
    precio_compra DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    precio_venta DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    stock_actual INT NOT NULL DEFAULT 0,
    stock_minimo INT UNSIGNED NOT NULL DEFAULT 5,
    estado ENUM('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uk_productos_sku UNIQUE (sku),
    CONSTRAINT uk_productos_barcode UNIQUE (codigo_barras),
    CONSTRAINT chk_productos_stock CHECK (stock_actual >= 0),
    CONSTRAINT chk_productos_precios CHECK (precio_compra >= 0 AND precio_venta >= 0),
    INDEX idx_productos_nombre (nombre),
    INDEX idx_productos_stock_alerta (estado, stock_actual, stock_minimo),
    CONSTRAINT fk_productos_categoria FOREIGN KEY (categoria_id)
        REFERENCES categorias(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 3. MÓDULO DE PROVEEDORES Y COMPRAS (ENTRADAS DE INVENTARIO)
-- ============================================================================

CREATE TABLE proveedores (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nit_ruc VARCHAR(30) NOT NULL,
    razon_social VARCHAR(150) NOT NULL,
    contacto_nombre VARCHAR(120) NULL,
    telefono VARCHAR(30) NULL,
    email VARCHAR(120) NULL,
    direccion VARCHAR(255) NULL,
    estado ENUM('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uk_proveedores_nit UNIQUE (nit_ruc),
    INDEX idx_proveedores_razon (razon_social)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE compras (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    proveedor_id INT UNSIGNED NOT NULL,
    usuario_id INT UNSIGNED NOT NULL,
    numero_factura_proveedor VARCHAR(50) NOT NULL,
    fecha_compra DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    impuesto DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    estado ENUM('COMPLETADA','ANULADA') NOT NULL DEFAULT 'COMPLETADA',
    observaciones TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uk_compra_proveedor_factura UNIQUE (proveedor_id, numero_factura_proveedor),
    INDEX idx_compras_fecha_estado (fecha_compra, estado),
    CONSTRAINT fk_compras_proveedor FOREIGN KEY (proveedor_id)
        REFERENCES proveedores(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_compras_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE detalle_compras (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    compra_id INT UNSIGNED NOT NULL,
    producto_id INT UNSIGNED NOT NULL,
    cantidad INT UNSIGNED NOT NULL,
    precio_unitario_compra DECIMAL(12,2) NOT NULL,
    subtotal_linea DECIMAL(12,2) NOT NULL,
    CONSTRAINT chk_detcompra_cant CHECK (cantidad > 0),
    INDEX idx_detcompra_compra (compra_id),
    INDEX idx_detcompra_producto (producto_id),
    CONSTRAINT fk_detcompra_compra FOREIGN KEY (compra_id)
        REFERENCES compras(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_detcompra_producto FOREIGN KEY (producto_id)
        REFERENCES productos(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 4. MÓDULO DE CLIENTES, PUNTO DE VENTA (POS) Y FACTURACIÓN
-- ============================================================================

CREATE TABLE clientes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tipo_documento ENUM('CC','NIT','CE','PASAPORTE','CF') NOT NULL DEFAULT 'CC',
    numero_documento VARCHAR(30) NOT NULL,
    nombre_completo VARCHAR(150) NOT NULL,
    telefono VARCHAR(30) NULL,
    email VARCHAR(120) NULL,
    direccion VARCHAR(255) NULL,
    estado ENUM('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uk_clientes_doc UNIQUE (numero_documento),
    INDEX idx_clientes_nombre (nombre_completo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ventas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT UNSIGNED NOT NULL,
    usuario_id INT UNSIGNED NOT NULL,
    numero_comprobante VARCHAR(30) NOT NULL,
    fecha_venta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    metodo_pago ENUM('EFECTIVO','TARJETA','TRANSFERENCIA','MIXTO') NOT NULL DEFAULT 'EFECTIVO',
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    descuento DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    impuesto DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    estado ENUM('PAGADA','ANULADA') NOT NULL DEFAULT 'PAGADA',
    observaciones TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uk_ventas_comprobante UNIQUE (numero_comprobante),
    INDEX idx_ventas_fecha_estado (fecha_venta, estado),
    INDEX idx_ventas_usuario (usuario_id),
    CONSTRAINT fk_ventas_cliente FOREIGN KEY (cliente_id)
        REFERENCES clientes(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_ventas_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE detalle_ventas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    venta_id INT UNSIGNED NOT NULL,
    producto_id INT UNSIGNED NOT NULL,
    cantidad INT UNSIGNED NOT NULL,
    precio_unitario_venta DECIMAL(12,2) NOT NULL,
    costo_unitario_momento DECIMAL(12,2) NOT NULL,
    subtotal_linea DECIMAL(12,2) NOT NULL,
    CONSTRAINT chk_detventa_cant CHECK (cantidad > 0),
    INDEX idx_detventa_venta (venta_id),
    INDEX idx_detventa_producto (producto_id),
    CONSTRAINT fk_detventa_venta FOREIGN KEY (venta_id)
        REFERENCES ventas(id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_detventa_producto FOREIGN KEY (producto_id)
        REFERENCES productos(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 5. KARDEX DE INVENTARIO (AUDITORÍA DE MOVIMIENTOS)
-- ============================================================================

CREATE TABLE movimientos_inventario (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    producto_id INT UNSIGNED NOT NULL,
    usuario_id INT UNSIGNED NOT NULL,
    tipo_movimiento ENUM('ENTRADA_COMPRA','SALIDA_VENTA','AJUSTE_POSITIVO','AJUSTE_NEGATIVO','ANULACION_VENTA','ANULACION_COMPRA') NOT NULL,
    cantidad INT UNSIGNED NOT NULL,
    stock_anterior INT NOT NULL,
    stock_nuevo INT NOT NULL,
    referencia_tabla VARCHAR(30) NULL,
    referencia_id INT UNSIGNED NULL,
    motivo VARCHAR(255) NULL,
    fecha_movimiento TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_kardex_producto_fecha (producto_id, fecha_movimiento),
    INDEX idx_kardex_tipo (tipo_movimiento),
    CONSTRAINT fk_kardex_producto FOREIGN KEY (producto_id)
        REFERENCES productos(id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_kardex_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- 6. VISTAS ANALÍTICAS PARA DASHBOARD FINANCIERO Y CHART.JS
-- ============================================================================

CREATE OR REPLACE VIEW vw_productos_bajo_stock AS
SELECT
    p.id,
    p.sku,
    p.nombre,
    c.nombre AS categoria,
    p.stock_actual,
    p.stock_minimo,
    (p.stock_minimo - p.stock_actual) AS deficit
FROM productos p
INNER JOIN categorias c ON c.id = p.categoria_id
WHERE p.estado = 'ACTIVO'
  AND p.stock_actual <= p.stock_minimo
ORDER BY deficit DESC, p.stock_actual ASC;

CREATE OR REPLACE VIEW vw_top_productos_vendidos AS
SELECT
    p.id,
    p.sku,
    p.nombre,
    c.nombre AS categoria,
    SUM(dv.cantidad) AS total_unidades_vendidas,
    SUM(dv.subtotal_linea) AS ingresos_totales,
    SUM((dv.precio_unitario_venta - dv.costo_unitario_momento) * dv.cantidad) AS utilidad_bruta
FROM detalle_ventas dv
INNER JOIN ventas v ON v.id = dv.venta_id
INNER JOIN productos p ON p.id = dv.producto_id
INNER JOIN categorias c ON c.id = p.categoria_id
WHERE v.estado = 'PAGADA'
GROUP BY p.id, p.sku, p.nombre, c.nombre
ORDER BY total_unidades_vendidas DESC;

CREATE OR REPLACE VIEW vw_flujo_mensual AS
SELECT
    mes,
    SUM(total_ventas) AS ingresos_ventas,
    SUM(total_compras) AS egresos_compras,
    SUM(total_ventas) - SUM(total_compras) AS flujo_neto
FROM (
    SELECT
        DATE_FORMAT(fecha_venta, '%Y-%m') AS mes,
        SUM(total) AS total_ventas,
        0.00 AS total_compras
    FROM ventas
    WHERE estado = 'PAGADA'
    GROUP BY mes
    UNION ALL
    SELECT
        DATE_FORMAT(fecha_compra, '%Y-%m') AS mes,
        0.00 AS total_ventas,
        SUM(total) AS total_compras
    FROM compras
    WHERE estado = 'COMPLETADA'
    GROUP BY mes
) resumen
GROUP BY mes
ORDER BY mes ASC;