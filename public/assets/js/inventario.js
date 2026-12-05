/**
 * Lógica frontend del Módulo 1: Inventario, Productos, Margen en Vivo y Modal de Ajustes.
 */
document.addEventListener('DOMContentLoaded', function () {
    // 1. Inicializar DataTables en listado de productos
    const tablaProd = document.getElementById('tablaProductos');
    if (tablaProd && window.jQuery) {
        $('#tablaProductos').DataTable({
            language: { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/es-ES.json' },
            pageLength: 15,
            order: [[0, 'asc']]
        });
    }

    // 2. Modal de Ajuste Manual de Stock
    const modalAjusteEl = document.getElementById('modalAjusteStock');
    if (modalAjusteEl) {
        const modalAjuste = new bootstrap.Modal(modalAjusteEl);
        const formAjuste  = document.getElementById('formAjusteStock');

        document.querySelectorAll('.btn-abrir-ajuste').forEach(btn => {
            btn.addEventListener('click', () => {
                const id     = btn.dataset.id;
                const sku    = btn.dataset.sku;
                const nombre = btn.dataset.nombre;
                const stock  = btn.dataset.stock;

                const baseUrl = window.APP_BASE_URL || '';
                formAjuste.action = `${baseUrl}/productos/${id}/ajuste`;
                document.getElementById('ajusteProductoInfo').textContent = `[${sku}] ${nombre}`;
                document.getElementById('ajusteStockActual').textContent  = stock;
                document.getElementById('ajusteCantidad').value           = '';
                modalAjuste.show();
            });
        });

        // Validar en cliente antes de enviar que no se reste más stock del disponible
        formAjuste?.addEventListener('submit', function (e) {
            const tipo       = document.getElementById('ajusteTipo').value;
            const cantidad   = parseInt(document.getElementById('ajusteCantidad').value || '0', 10);
            const stockActual = parseInt(document.getElementById('ajusteStockActual').textContent || '0', 10);

            if (tipo === 'AJUSTE_NEGATIVO' && cantidad > stockActual) {
                e.preventDefault();
                Swal.fire({
                    icon: 'error',
                    title: 'Stock Insuficiente',
                    text: `No puedes descontar ${cantidad} unidades porque el stock actual es ${stockActual}.`,
                    confirmButtonColor: '#1e3a8a'
                });
            }
        });
    }

    // 3. Calculadora de margen de ganancia en tiempo real (Formulario Producto)
    const inputCompra = document.getElementById('inputPrecioCompra');
    const inputVenta  = document.getElementById('inputPrecioVenta');
    const boxMargen   = document.getElementById('boxMargenGanancia');

    if (inputCompra && inputVenta && boxMargen) {
        const recalcularMargen = () => {
            const compra = parseFloat(inputCompra.value) || 0;
            const venta  = parseFloat(inputVenta.value) || 0;
            const utilidad = venta - compra;
            const porcentaje = compra > 0 ? ((utilidad / compra) * 100) : (venta > 0 ? 100 : 0);

            boxMargen.textContent = `$${utilidad.toFixed(2)} (${porcentaje.toFixed(1)}%)`;
            boxMargen.className = 'form-control bg-light fw-bold ' + (utilidad >= 0 ? 'text-success' : 'text-danger');
        };

        inputCompra.addEventListener('input', recalcularMargen);
        inputVenta.addEventListener('input', recalcularMargen);
        recalcularMargen();
    }
});