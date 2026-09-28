'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Dashboard de Colegiatura -- gráficos (Chart.js)
|--------------------------------------------------------------------------
|
| Mismo patrón que assets/js/eventos/dashboard.js: los datos ya vienen
| calculados desde PHP en window.DASHBOARD_COLEGIATURA (ver
| portal-intranet/colegiatura/dashboard.php), este archivo solo arma los 3
| gráficos. Misma paleta reutilizada de .type-chip (ver admin.css).
*/

const PALETA_COLEGIATURA = ['#C90000', '#1D4ED8', '#7C3AED', '#059669', '#F59E0B', '#EC4899', '#8B5E3C', '#0EA5E9'];

function colorEnColegiatura(indice) {
    return PALETA_COLEGIATURA[indice % PALETA_COLEGIATURA.length];
}

(function iniciarGraficosColegiatura() {
    if (typeof Chart === 'undefined') {
        console.error('Chart.js no se cargó -- revisa assets/js/vendor/chart.umd.min.js');
        return;
    }

    const datos = window.DASHBOARD_COLEGIATURA || { porCategoria: {}, porEstadoHabilitacion: {}, tendencia: {} };

    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily || 'Inter, sans-serif';
    Chart.defaults.color = '#4b5563';

    /*
    |----------------------------------------------------------------
    | Gráfico 1: colegiados por categoría (dona)
    |----------------------------------------------------------------
    */

    const canvasCategoria = document.getElementById('chartPorCategoria');
    const porCategoria = datos.porCategoria || { labels: [], valores: [] };

    if (canvasCategoria && porCategoria.labels.length > 0) {
        new Chart(canvasCategoria, {
            type: 'doughnut',
            data: {
                labels: porCategoria.labels,
                datasets: [{
                    data: porCategoria.valores,
                    backgroundColor: porCategoria.labels.map((_, i) => colorEnColegiatura(i)),
                    borderWidth: 2,
                    borderColor: '#ffffff',
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'right', labels: { boxWidth: 12, padding: 12 } },
                },
            },
        });
    } else if (canvasCategoria) {
        mostrarSinDatosColegiatura(canvasCategoria);
    }

    /*
    |----------------------------------------------------------------
    | Gráfico 2: colegiados por estado de habilitación (barras)
    |----------------------------------------------------------------
    */

    const canvasEstado = document.getElementById('chartPorEstadoHabilitacion');
    const porEstado = datos.porEstadoHabilitacion || { labels: [], valores: [] };

    if (canvasEstado && porEstado.labels.length > 0) {
        new Chart(canvasEstado, {
            type: 'bar',
            data: {
                labels: porEstado.labels,
                datasets: [{
                    label: 'Colegiados',
                    data: porEstado.valores,
                    backgroundColor: porEstado.labels.map((_, i) => colorEnColegiatura(i)),
                    borderRadius: 6,
                    maxBarThickness: 40,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                },
            },
        });
    } else if (canvasEstado) {
        mostrarSinDatosColegiatura(canvasEstado);
    }

    /*
    |----------------------------------------------------------------
    | Gráfico 3: incorporaciones por mes (línea de tendencia)
    |----------------------------------------------------------------
    */

    const canvasTendencia = document.getElementById('chartTendenciaIncorporaciones');
    const tendencia = datos.tendencia || { labels: [], valores: [] };

    if (canvasTendencia && tendencia.labels.length > 0) {
        new Chart(canvasTendencia, {
            type: 'line',
            data: {
                labels: tendencia.labels,
                datasets: [{
                    label: 'Incorporaciones',
                    data: tendencia.valores,
                    borderColor: '#C90000',
                    backgroundColor: 'rgba(201, 0, 0, 0.1)',
                    fill: true,
                    tension: 0.3,
                    pointRadius: 4,
                    pointBackgroundColor: '#C90000',
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                },
            },
        });
    } else if (canvasTendencia) {
        mostrarSinDatosColegiatura(canvasTendencia);
    }
})();

function mostrarSinDatosColegiatura(canvas) {
    const contenedor = canvas.closest('.chart-panel__canvas');
    if (!contenedor) {
        return;
    }

    canvas.remove();

    const mensaje = document.createElement('p');
    mensaje.className = 'empty-state';
    mensaje.textContent = 'Aún no hay datos suficientes para este gráfico.';
    contenedor.appendChild(mensaje);
}
})();
