/**
 * Lógica del Módulo 4: Consulta el endpoint JSON `/api/dashboard/resumen`
 * y renderiza las gráficas interactivas mediante Chart.js.
 */
document.addEventListener('DOMContentLoaded', async function () {
    const canvasFlujo = document.getElementById('chartFlujoMensual');
    if (!canvasFlujo || typeof Chart === 'undefined') return;

    try {
        const response = await fetch('/api/dashboard/resumen', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });

        if (!response.ok) return;
        const data = await response.json();
        if (!data.ok) return;

        // 1. Gráfica de Barras Agrupadas: Ingresos (Ventas) vs. Egresos (Compras)
        const flujoLabels  = (data.flujoMensual || []).map(item => item.mes);
        const ventasSerie  = (data.flujoMensual || []).map(item => Number(item.ingresos_ventas));
        const comprasSerie = (data.flujoMensual || []).map(item => Number(item.egresos_compras));

        new Chart(canvasFlujo, {
            type: 'bar',
            data: {
                labels: flujoLabels.length ? flujoLabels : ['Sin datos'],
                datasets: [
                    {
                        label: 'Ingresos por Ventas',
                        data: ventasSerie.length ? ventasSerie : [0],
                        backgroundColor: 'rgba(37, 99, 235, 0.85)',
                        borderColor: '#1d4ed8',
                        borderWidth: 1,
                        borderRadius: 6
                    },
                    {
                        label: 'Egresos por Compras',
                        data: comprasSerie.length ? comprasSerie : [0],
                        backgroundColor: 'rgba(234, 88, 12, 0.82)',
                        borderColor: '#c2410c',
                        borderWidth: 1,
                        borderRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'top' }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: value => '$' + Number(value).toLocaleString('en-US')
                        }
                    }
                }
            }
        });

        // 2. Gráfica Tipo Dona: Distribución de Ventas por Categoría
        const canvasCat = document.getElementById('chartCategorias');
        if (canvasCat) {
            const catLabels = (data.ventasCategoria || []).map(c => c.categoria);
            const catValues = (data.ventasCategoria || []).map(c => Number(c.ingresos));

            new Chart(canvasCat, {
                type: 'doughnut',
                data: {
                    labels: catLabels.length ? catLabels : ['Sin ventas registradas'],
                    datasets: [{
                        data: catValues.length ? catValues : [1],
                        backgroundColor: ['#1e3a8a', '#0f766e', '#d97706', '#2563eb', '#7c3aed', '#db2777'],
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { position: 'bottom' }
                    }
                }
            });
        }

        // 3. Gráfica de Barras Horizontales: Top 5 Productos Más Vendidos
        const canvasTop = document.getElementById('chartTopProductos');
        if (canvasTop) {
            const topLabels = (data.topProductos || []).map(p => `${p.sku} - ${p.nombre}`);
            const topUnits  = (data.topProductos || []).map(p => Number(p.total_unidades_vendidas));

            new Chart(canvasTop, {
                type: 'bar',
                data: {
                    labels: topLabels.length ? topLabels : ['Sin datos'],
                    datasets: [{
                        label: 'Unidades Vendidas',
                        data: topUnits.length ? topUnits : [0],
                        backgroundColor: 'rgba(15, 118, 110, 0.85)',
                        borderColor: '#0f766e',
                        borderWidth: 1,
                        borderRadius: 6
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        x: { beginAtZero: true }
                    }
                }
            });
        }
    } catch (error) {
        console.error('Error al cargar gráficas del Dashboard:', error);
    }
});