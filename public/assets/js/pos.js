/**
 * Lógica interactiva del Módulo 3: Punto de Venta (POS).
 * - Buscador AJAX Select2 filtrado solo a productos con stock disponible (con_stock=1)
 * - Control de carrito en memoria con validación estricta de stock máximo
 * - Alta rápida de cliente por AJAX sin perder el carrito
 * - Confirmación transaccional vía Fetch JSON con SweetAlert2 y apertura de PDF
 */
document.addEventListener('DOMContentLoaded', function () {
    const posContainer = document.getElementById('posContainer');
    if (!posContainer || !window.jQuery) return;

    const tasaIva   = parseFloat(posContainer.dataset.iva || '0.19');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const tbody     = document.getElementById('tbodyCarritoPos');

    /** @type {Map<number, {id:number, sku:string, nombre:string, precio_venta:number, stock_actual:number, unidad_medida:string, cantidad:number}>} */
    const carrito = new Map();

    // 1. Inicializar Select2 de Clientes
    $('#selectClientePos').select2({
        theme: 'bootstrap-5',
        width: '100%'
    });

    // 2. Inicializar Select2 AJAX de Productos con stock disponible
    $('#selectProductoPos').select2({
        theme: 'bootstrap-5',
        placeholder: 'Escriba nombre, SKU o escanee código de barras...',
        allowClear: true,
        width: '100%',
        ajax: {
            url: '/api/productos/buscar',
            dataType: 'json',
            delay: 200,
            data: params => ({
                q: params.term || '',
                con_stock: '1'
            }),
            processResults: data => ({ results: data.results || [] }),
            cache: false
        },
        minimumInputLength: 1
    });

    // 3. Agregar producto al carrito al seleccionarlo
    $('#selectProductoPos').on('select2:select', function (e) {
        const prod = e.params.data;
        $(this).val(null).trigger('change');

        const id = Number(prod.id);
        const stockMax = Number(prod.stock_actual);

        if (carrito.has(id)) {
            const item = carrito.get(id);
            if (item.cantidad + 1 > stockMax) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Stock Máximo Alcanzado',
                    text: `Solo hay ${stockMax} unidades disponibles de "${item.nombre}".`,
                    confirmButtonColor: '#1e3a8a'
                });
                return;
            }
            item.cantidad += 1;
        } else {
            carrito.set(id, {
                id: id,
                sku: prod.sku,
                nombre: prod.nombre,
                precio_venta: Number(prod.precio_venta),
                stock_actual: stockMax,
                unidad_medida: prod.unidad_medida || 'UND',
                cantidad: 1
            });
        }

        renderizarCarrito();
    });

    // 4. Renderizar tabla del carrito y recalcular totales
    function renderizarCarrito() {
        tbody.innerHTML = '';

        if (carrito.size === 0) {
            tbody.innerHTML = `
                <tr id="filaCarritoVacio">
                    <td colspan="5" class="text-center text-muted py-5">
                        <i class="bi bi-cart-x fs-1 d-block mb-2 opacity-50"></i>
                        El carrito está vacío. Busque o escanee un producto para comenzar la venta.
                    </td>
                </tr>`;
            recalcularTotales();
            return;
        }

        carrito.forEach(item => {
            const subtotalLinea = item.cantidad * item.precio_venta;
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    <div class="fw-bold text-primary">${escapeHtml(item.sku)}</div>
                    <div class="small fw-semibold text-dark">${escapeHtml(item.nombre)}</div>
                    <small class="text-muted">Disponible: ${item.stock_actual} ${escapeHtml(item.unidad_medida)}</small>
                </td>
                <td class="text-end">${formatearMoneda(item.precio_venta)}</td>
                <td>
                    <div class="input-group input-group-sm justify-content-center">
                        <button type="button" class="btn btn-outline-secondary btn-restar" data-id="${item.id}">-</button>
                        <input type="number" class="form-control text-center input-cant-pos"
                               data-id="${item.id}" value="${item.cantidad}" min="1" max="${item.stock_actual}" style="max-width:60px;">
                        <button type="button" class="btn btn-outline-secondary btn-sumar" data-id="${item.id}">+</button>
                    </div>
                </td>
                <td class="text-end fw-bold">${formatearMoneda(subtotalLinea)}</td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-outline-danger btn-eliminar" data-id="${item.id}" title="Quitar">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </td>
            `;
            tbody.appendChild(tr);
        });

        recalcularTotales();
    }

    // 5. Eventos de +/- , cambio manual de cantidad y eliminar línea
    tbody.addEventListener('click', function (e) {
        const btnRestar = e.target.closest('.btn-restar');
        const btnSumar  = e.target.closest('.btn-sumar');
        const btnElim   = e.target.closest('.btn-eliminar');

        if (btnRestar) {
            const id = Number(btnRestar.dataset.id);
            const item = carrito.get(id);
            if (item && item.cantidad > 1) {
                item.cantidad--;
                renderizarCarrito();
            }
        } else if (btnSumar) {
            const id = Number(btnSumar.dataset.id);
            const item = carrito.get(id);
            if (item) {
                if (item.cantidad + 1 > item.stock_actual) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Stock Insuficiente',
                        text: `El inventario máximo disponible para este artículo es ${item.stock_actual}.`,
                        confirmButtonColor: '#1e3a8a'
                    });
                    return;
                }
                item.cantidad++;
                renderizarCarrito();
            }
        } else if (btnElim) {
            carrito.delete(Number(btnElim.dataset.id));
            renderizarCarrito();
        }
    });

    tbody.addEventListener('change', function (e) {
        if (e.target.classList.contains('input-cant-pos')) {
            const id = Number(e.target.dataset.id);
            const item = carrito.get(id);
            if (!item) return;

            let nuevaCant = parseInt(e.target.value || '1', 10);
            if (isNaN(nuevaCant) || nuevaCant < 1) nuevaCant = 1;

            if (nuevaCant > item.stock_actual) {
                nuevaCant = item.stock_actual;
                Swal.fire({
                    icon: 'warning',
                    title: 'Cantidad Ajustada al Stock',
                    text: `Solo existen ${item.stock_actual} unidades disponibles.`,
                    confirmButtonColor: '#1e3a8a'
                });
            }

            item.cantidad = nuevaCant;
            renderizarCarrito();
        }
    });

    document.getElementById('inputDescuentoPos')?.addEventListener('input', recalcularTotales);

    document.getElementById('btnVaciarCarrito')?.addEventListener('click', () => {
        if (carrito.size === 0) return;
        carrito.clear();
        renderizarCarrito();
    });

    function recalcularTotales() {
        let subtotal = 0;
        carrito.forEach(item => {
            subtotal += item.cantidad * item.precio_venta;
        });

        let descuento = Math.max(0, parseFloat(document.getElementById('inputDescuentoPos')?.value || '0'));
        if (descuento > subtotal) descuento = subtotal;

        const baseIva  = subtotal - descuento;
        const impuesto = baseIva * tasaIva;
        const total    = baseIva + impuesto;

        document.getElementById('posSubtotal').textContent  = formatearMoneda(subtotal);
        document.getElementById('posDescuento').textContent = '-' + formatearMoneda(descuento);
        document.getElementById('posImpuesto').textContent  = formatearMoneda(impuesto);
        document.getElementById('posTotal').textContent     = formatearMoneda(total);
    }

    // 6. Alta Rápida de Cliente vía Fetch AJAX sin perder el carrito
    const formClienteRapido = document.getElementById('formClienteRapido');
    formClienteRapido?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const formData = new FormData(formClienteRapido);

        try {
            const response = await fetch('/api/clientes/rapido', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: formData
            });

            const data = await response.json();
            if (!response.ok || !data.ok) {
                throw new Error(data.message || 'Error al registrar cliente.');
            }

            // Agregar nueva opción al Select2 y seleccionarla
            const newOption = new Option(data.cliente.text, data.cliente.id, true, true);
            $('#selectClientePos').append(newOption).trigger('change');

            bootstrap.Modal.getInstance(document.getElementById('modalClienteRapido')).hide();
            formClienteRapido.reset();

            Swal.fire({
                icon: 'success',
                title: 'Cliente Creado',
                text: data.message,
                timer: 2000,
                showConfirmButton: false
            });
        } catch (err) {
            Swal.fire({
                icon: 'error',
                title: 'No se pudo crear el cliente',
                text: err.message,
                confirmButtonColor: '#1e3a8a'
            });
        }
    });

    // 7. Procesar y Confirmar Venta Transaccional
    const btnConfirmar = document.getElementById('btnConfirmarVentaPos');
    btnConfirmar?.addEventListener('click', async function () {
        if (carrito.size === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Carrito Vacío',
                text: 'Agregue al menos un producto antes de procesar la venta.',
                confirmButtonColor: '#1e3a8a'
            });
            return;
        }

        const totalTexto = document.getElementById('posTotal').textContent;
        const confirmacion = await Swal.fire({
            title: '¿Confirmar cobro de venta?',
            html: `Total a cobrar: <strong class="fs-4 text-success">${totalTexto}</strong><br><small class="text-muted">Se descontará el stock y se generará la factura PDF.</small>`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#15803d',
            cancelButtonText: 'Cancelar',
            confirmButtonText: 'Sí, cobrar y facturar'
        });

        if (!confirmacion.isConfirmed) return;

        btnConfirmar.disabled = true;
        btnConfirmar.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Procesando...';

        const payload = {
            cliente_id: document.getElementById('selectClientePos').value,
            metodo_pago: document.getElementById('selectMetodoPago').value,
            descuento: parseFloat(document.getElementById('inputDescuentoPos').value || '0'),
            observaciones: document.getElementById('inputObsPos').value,
            items: Array.from(carrito.values()).map(i => ({
                producto_id: i.id,
                cantidad: i.cantidad
            }))
        };

        try {
            const response = await fetch('/ventas/guardar', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(payload)
            });

            const result = await response.json();
            if (!response.ok || !result.ok) {
                throw new Error(result.message || 'No fue posible completar la venta.');
            }

            carrito.clear();
            document.getElementById('inputDescuentoPos').value = '0';
            document.getElementById('inputObsPos').value = '';
            renderizarCarrito();

            const accionFinal = await Swal.fire({
                icon: 'success',
                title: `¡Factura ${result.comprobante} Emitida!`,
                text: 'El inventario y el Kardex han sido actualizados correctamente.',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#1e3a8a',
                confirmButtonText: '<i class="bi bi-file-earmark-pdf"></i> Abrir Factura PDF',
                cancelButtonText: 'Nueva Venta'
            });

            if (accionFinal.isConfirmed && result.pdf_url) {
                const baseUrl = window.APP_BASE_URL || '';
                const pdfFullUrl = result.pdf_url.startsWith(baseUrl) ? result.pdf_url : baseUrl + result.pdf_url;
                window.open(pdfFullUrl, '_blank');
            }
        } catch (err) {
            Swal.fire({
                icon: 'error',
                title: 'Error en la Transacción',
                text: err.message,
                confirmButtonColor: '#1e3a8a'
            });
        } finally {
            btnConfirmar.disabled = false;
            btnConfirmar.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> Procesar Venta y Emitir PDF';
        }
    });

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