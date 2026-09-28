'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Dashboard de eventos -- gráficos (Chart.js)
|--------------------------------------------------------------------------
|
| Los datos ya vienen calculados desde PHP en window.DASHBOARD_EVENTOS
| (ver portal-intranet/eventos/dashboard.php) -- este archivo solo arma los
| 3 gráficos. Paleta reutilizada de los mismos colores ya definidos en
| .type-chip (ver admin.css), para no inventar una paleta nueva.
*/

const PALETA = ['#C90000', '#1D4ED8', '#7C3AED', '#059669', '#F59E0B', '#EC4899', '#8B5E3C', '#0EA5E9'];

function colorEn(indice) {
    return PALETA[indice % PALETA.length];
}

(function iniciarGraficosEventos() {
    if (typeof Chart === 'undefined') {
        console.error('Chart.js no se cargó -- revisa assets/js/vendor/chart.umd.min.js');
        return;
    }

    const datos = window.DASHBOARD_EVENTOS || { porTipo: {}, topEventos: {}, tendencia: {} };

    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily || 'Inter, sans-serif';
    Chart.defaults.color = '#4b5563';

    /*
    |----------------------------------------------------------------
    | Gráfico 1: eventos por tipo (dona)
    |----------------------------------------------------------------
    */

    const canvasTipo = document.getElementById('chartEventosPorTipo');
    const porTipo = datos.porTipo || { labels: [], valores: [] };

    if (canvasTipo && porTipo.labels.length > 0) {
        new Chart(canvasTipo, {
            type: 'doughnut',
            data: {
                labels: porTipo.labels,
                datasets: [{
                    data: porTipo.valores,
                    backgroundColor: porTipo.labels.map((_, i) => colorEn(i)),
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
    } else if (canvasTipo) {
        mostrarSinDatos(canvasTipo);
    }

    /*
    |----------------------------------------------------------------
    | Gráfico 2: eventos con más inscripciones (barras horizontales)
    |----------------------------------------------------------------
    */

    const canvasTop = document.getElementById('chartTopEventos');
    const topEventos = datos.topEventos || { labels: [], valores: [] };

    if (canvasTop && topEventos.labels.length > 0) {
        new Chart(canvasTop, {
            type: 'bar',
            data: {
                labels: topEventos.labels,
                datasets: [{
                    label: 'Inscripciones',
                    data: topEventos.valores,
                    backgroundColor: '#C90000',
                    borderRadius: 6,
                    maxBarThickness: 28,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { beginAtZero: true, ticks: { precision: 0 } },
                },
            },
        });
    } else if (canvasTop) {
        mostrarSinDatos(canvasTop);
    }

    /*
    |----------------------------------------------------------------
    | Gráfico 3: inscripciones por mes (línea de tendencia)
    |----------------------------------------------------------------
    */

    const canvasTendencia = document.getElementById('chartTendenciaInscripciones');
    const tendencia = datos.tendencia || { labels: [], valores: [] };

    if (canvasTendencia && tendencia.labels.length > 0) {
        new Chart(canvasTendencia, {
            type: 'line',
            data: {
                labels: tendencia.labels,
                datasets: [{
                    label: 'Inscripciones',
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
        mostrarSinDatos(canvasTendencia);
    }
})();

function mostrarSinDatos(canvas) {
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
