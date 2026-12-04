/**
 * Lógica interactiva del Módulo 2: Registro de Compras a Proveedores.
 * Conecta con /api/productos/buscar mediante Select2 AJAX, gestiona filas dinámicas
 * y calcula subtotal, IVA y total en tiempo real.
 */
document.addEventListener('DOMContentLoaded', function () {
    const formCompra = document.getElementById('formRegistrarCompra');
    if (!formCompra || !window.jQuery) return;

    const tasaIva    = parseFloat(formCompra.dataset.iva || '0.19');
    const tbody      = document.getElementById('tbodyItemsCompra');
    const filaVacia  = document.getElementById('filaVaciaCompra');
    let rowIndex     = 0;

    // 1. Inicializar Select2 para Proveedores
    $('#selectProveedorCompra').select2({
        theme: 'bootstrap-5',
        placeholder: 'Seleccione un proveedor...',
        width: '100%'
    });

    // 2. Inicializar Select2 AJAX para buscar productos del catálogo
    $('#selectProductoCompra').select2({
        theme: 'bootstrap-5',
        placeholder: 'Escriba SKU, nombre o código de barras del producto...',
        allowClear: true,
        width: '100%',
        ajax: {
            url: '/api/productos/buscar',
            dataType: 'json',
            delay: 250,
            data: params => ({ q: params.term || '' }),
            processResults: data => ({ results: data.results || [] }),
            cache: true
        },
        minimumInputLength: 1
    });

    // 3. Al seleccionar un producto, agregar fila o incrementar cantidad si ya está en la tabla
    $('#selectProductoCompra').on('select2:select', function (e) {
        const prod = e.params.data;
        $(this).val(null).trigger('change');

        const filaExistente = tbody.querySelector(`tr[data-producto-id="${prod.id}"]`);
        if (filaExistente) {
            const inputCant = filaExistente.querySelector('.input-cantidad');
            inputCant.value = parseInt(inputCant.value || '1', 10) + 1;
            recalcularTotales();
            return;
        }

        if (filaVacia) filaVacia.style.display = 'none';

        const tr = document.createElement('tr');
        tr.dataset.productoId = prod.id;
        tr.innerHTML = `
            <td>
                <input type="hidden" name="items[${rowIndex}][producto_id]" value="${prod.id}">
                <div class="fw-bold text-primary">${escapeHtml(prod.sku)}</div>
                <div class="small fw-semibold text-dark">${escapeHtml(prod.nombre)}</div>
                <small class="text-muted">Stock actual: ${prod.stock_actual} ${escapeHtml(prod.unidad_medida)}</small>
            </td>
            <td>
                <input type="number"
                       name="items[${rowIndex}][cantidad]"
                       class="form-control form-control-sm input-cantidad"
                       value="1"
                       min="1"
                       required>
            </td>
            <td>
                <div class="input-group input-group-sm">
                    <span class="input-group-text">$</span>
                    <input type="number"
                           step="0.01"
                           min="0"
                           name="items[${rowIndex}][precio_compra]"
                           class="form-control input-costo"
                           value="${Number(prod.precio_compra).toFixed(2)}"
                           required>
                </div>
            </td>
            <td class="text-end fw-bold celda-subtotal">$${Number(prod.precio_compra).toFixed(2)}</td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger btn-quitar-fila" title="Quitar línea">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;

        tbody.appendChild(tr);
        rowIndex++;
        recalcularTotales();
    });

    // 4. Escuchar cambios de cantidad, costo o eliminación de filas
    tbody.addEventListener('input', function (e) {
        if (e.target.classList.contains('input-cantidad') || e.target.classList.contains('input-costo')) {
            recalcularTotales();
        }
    });

    tbody.addEventListener('click', function (e) {
        const btnQuitar = e.target.closest('.btn-quitar-fila');
        if (btnQuitar) {
            btnQuitar.closest('tr').remove();
            const filasActivas = tbody.querySelectorAll('tr[data-producto-id]');
            if (filasActivas.length === 0 && filaVacia) {
                filaVacia.style.display = '';
            }
            recalcularTotales();
        }
    });

    // 5. Validación con SweetAlert2 antes de enviar la orden de compra
    formCompra.addEventListener('submit', function (e) {
        const filasActivas = tbody.querySelectorAll('tr[data-producto-id]');
        if (filasActivas.length === 0) {
            e.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'Orden de compra vacía',
                text: 'Debe agregar al menos un producto antes de confirmar el ingreso a bodega.',
                confirmButtonColor: '#1e3a8a'
            });
            return;
        }

        e.preventDefault();
        Swal.fire({
            title: '¿Confirmar ingreso de compra?',
            text: 'Se sumarán las cantidades al stock del inventario y se actualizarán los costos de compra.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#1e3a8a',
            cancelButtonText: 'Revisar',
            confirmButtonText: 'Sí, registrar compra'
        }).then(result => {
            if (result.isConfirmed) {
                formCompra.submit();
            }
        });
    });

    function recalcularTotales() {
        let subtotal = 0;
        tbody.querySelectorAll('tr[data-producto-id]').forEach(tr => {
            const cant  = Math.max(0, parseInt(tr.querySelector('.input-cantidad').value || '0', 10));
            const costo = Math.max(0, parseFloat(tr.querySelector('.input-costo').value || '0'));
            const linea = cant * costo;
            tr.querySelector('.celda-subtotal').textContent = formatearMoneda(linea);
            subtotal += linea;
        });

        const impuesto = subtotal * tasaIva;
        const total    = subtotal + impuesto;

        document.getElementById('compraSubtotal').textContent = formatearMoneda(subtotal);
        document.getElementById('compraImpuesto').textContent = formatearMoneda(impuesto);
        document.getElementById('compraTotal').textContent    = formatearMoneda(total);
    }

    function formatearMoneda(valor) {
        return '$' + Number(valor).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function escapeHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }
});