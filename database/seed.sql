-- ============================================================================
-- DATOS SEMILLA INICIALES - MINI-ERP (VENTAS)
-- Contraseña por defecto para los 3 usuarios de prueba: password
-- (Hash Bcrypt estándar compatible con PHP password_verify)
-- ============================================================================

USE mini_erp_ventas;

-- 1. ROLES DEL SISTEMA
INSERT INTO roles (id, nombre, descripcion, permisos_json) VALUES
(1, 'ADMIN', 'Administrador general con acceso total, gestión de usuarios, anulaciones y reportes financieros',
 '{"usuarios":["*"],"inventario":["*"],"compras":["*"],"proveedores":["*"],"clientes":["*"],"ventas":["*"],"dashboard":["*"]}'),
(2, 'VENDEDOR', 'Operador de Punto de Venta (POS), registro de clientes y consulta de catálogo',
 '{"inventario":["ver"],"clientes":["ver","crear","editar"],"ventas":["ver","crear","pdf"],"dashboard":["ver_basico"]}'),
(3, 'ALMACENISTA', 'Encargado de bodega, catálogo de productos, proveedores, compras y Kardex',
 '{"inventario":["ver","crear","editar","excel","ajustar"],"compras":["ver","crear"],"proveedores":["ver","crear","editar"],"dashboard":["ver_stock"]}');

-- 2. USUARIOS DE PRUEBA (Clave para todos: password)
INSERT INTO usuarios (id, rol_id, nombre_completo, email, password_hash, estado) VALUES
(1, 1, 'Carlos Mendoza (Admin)', 'admin@minierp.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ACTIVO'),
(2, 2, 'Laura Gómez (Cajera POS)', 'vendedor@minierp.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ACTIVO'),
(3, 3, 'Andrés Rojas (Bodega)', 'almacen@minierp.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ACTIVO');

-- 3. CLIENTE POR DEFECTO (CONSUMIDOR FINAL PARA VENTAS RÁPIDAS EN POS)
INSERT INTO clientes (id, tipo_documento, numero_documento, nombre_completo, telefono, email, direccion) VALUES
(1, 'CF', '222222222222', 'Consumidor Final', '0000000000', 'consumidor@local.test', 'Mostrador Principal'),
(2, 'NIT', '900874512-3', 'Inversiones del Valle S.A.S.', '3154897720', 'compras@invalle.com', 'Av. Roosevelt # 28-14'),
(3, 'CC', '1116248950', 'María Fernanda Torres', '3107418520', 'mftorres@correo.com', 'Cra 14 # 8-22');

-- 4. CATEGORÍAS INICIALES
INSERT INTO categorias (id, nombre, descripcion) VALUES
(1, 'Computadores y Portátiles', 'Equipos de cómputo de escritorio, laptops y estaciones de trabajo'),
(2, 'Periféricos y Accesorios', 'Teclados, mouse, diademas, cámaras web y adaptadores'),
(3, 'Redes y Conectividad', 'Routers Wi-Fi, switches, cableado estructurado y puntos de acceso'),
(4, 'Almacenamiento y Memorias', 'Discos SSD NVMe, discos externos y memorias RAM');

-- 5. PROVEEDORES INICIALES
INSERT INTO proveedores (id, nit_ruc, razon_social, contacto_nombre, telefono, email, direccion) VALUES
(1, '800145963-2', 'Mayorista Tecnológico Andino S.A.', 'Jorge Iván Restrepo', '6014859600', 'ventas@mayoristaandino.com', 'Zona Franca Bodega 14'),
(2, '901258741-9', 'Importadora Global Hardware Ltda.', 'Diana Carolina Vélez', '6043219870', 'pedidos@globalhw.com', 'Parque Industrial Norte Lote 8');

-- 6. PRODUCTOS DE DEMOSTRACIÓN
INSERT INTO productos (id, categoria_id, sku, codigo_barras, nombre, descripcion, unidad_medida, precio_compra, precio_venta, stock_actual, stock_minimo) VALUES
(1, 2, 'PER-001', '7701001000011', 'Mouse Inalámbrico Logitech M185', 'Mouse óptico inalámbrico USB 1000 DPI color gris', 'UND', 38000.00, 59900.00, 25, 6),
(2, 2, 'PER-002', '7701001000028', 'Teclado Mecánico Redragon Kumara K552', 'Teclado compacto retroiluminado switch azul español', 'UND', 135000.00, 195000.00, 12, 4),
(3, 4, 'ALM-001', '7701001000035', 'Disco Sólido SSD Kingston NV2 500GB', 'Unidad M.2 PCIe 4.0 NVMe lectura 3500MB/s', 'UND', 142000.00, 210000.00, 4, 5),
(4, 3, 'RED-001', '7701001000042', 'Router Wi-Fi 6 TP-Link Archer AX12', 'Router Gigabit doble banda AX1500 4 antenas', 'UND', 165000.00, 239000.00, 8, 3),
(5, 1, 'CMP-001', '7701001000059', 'Portátil Lenovo IdeaPad Slim 3 15.6"', 'Intel Core i5-12450H, 16GB RAM, 512GB SSD', 'UND', 2150000.00, 2690000.00, 3, 2);

-- 7. ASIENTOS INICIALES EN KARDEX PARA CUADRAR INVENTARIO DEMO
INSERT INTO movimientos_inventario (producto_id, usuario_id, tipo_movimiento, cantidad, stock_anterior, stock_nuevo, referencia_tabla, motivo) VALUES
(1, 1, 'AJUSTE_POSITIVO', 25, 0, 25, 'inventario_inicial', 'Carga de saldo inicial de apertura'),
(2, 1, 'AJUSTE_POSITIVO', 12, 0, 12, 'inventario_inicial', 'Carga de saldo inicial de apertura'),
(3, 1, 'AJUSTE_POSITIVO', 4, 0, 4, 'inventario_inicial', 'Carga de saldo inicial de apertura'),
(4, 1, 'AJUSTE_POSITIVO', 8, 0, 8, 'inventario_inicial', 'Carga de saldo inicial de apertura'),
(5, 1, 'AJUSTE_POSITIVO', 3, 0, 3, 'inventario_inicial', 'Carga de saldo inicial de apertura');