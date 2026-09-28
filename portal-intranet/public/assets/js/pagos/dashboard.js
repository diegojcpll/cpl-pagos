'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Dashboard de Pagos -- gráficos (Chart.js)
|--------------------------------------------------------------------------
|
| Los datos ya vienen calculados desde PHP en window.DASHBOARD_PAGOS (ver
| portal-intranet/Pagos/dashboard.php) -- este archivo solo arma los 3
| gráficos. Misma paleta ya usada en assets/js/eventos/dashboard.js, para
| no inventar una paleta nueva.
*/

const PALETA = ['#C90000', '#1D4ED8', '#7C3AED', '#059669', '#F59E0B', '#EC4899', '#8B5E3C', '#0EA5E9'];

function colorEn(indice) {
    return PALETA[indice % PALETA.length];
}

(function iniciarGraficosPagos() {
    if (typeof Chart === 'undefined') {
        console.error('Chart.js no se cargó -- revisa assets/js/vendor/chart.umd.min.js');
        return;
    }

    const datos = window.DASHBOARD_PAGOS || {tendencia: {}, porConcepto: {}, porFormaPago: {}};

    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily || 'Inter, sans-serif';
    Chart.defaults.color = '#4b5563';

    /*
    |----------------------------------------------------------------
    | Gráfico 1: recaudación por mes (línea de tendencia)
    |----------------------------------------------------------------
    */

    const canvasTendencia = document.getElementById('chartTendenciaRecaudacion');
    const tendencia = datos.tendencia || {labels: [], valores: []};

    if (canvasTendencia && tendencia.labels.length > 0) {
        new Chart(canvasTendencia, {
            type: 'line',
            data: {
                labels: tendencia.labels,
                datasets: [{
                    label: 'Recaudado (S/)',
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
                plugins: {
                    legend: {display: false},
                    tooltip: {
                        callbacks: {
                            label: (contexto) => `S/ ${Number(contexto.parsed.y).toFixed(2)}`,
                        },
                    },
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {callback: (valor) => `S/ ${valor}`},
                    },
                },
            },
        });
    } else if (canvasTendencia) {
        mostrarSinDatos(canvasTendencia);
    }

    /*
    |----------------------------------------------------------------
    | Gráfico 2: recaudado por concepto de cobro (dona)
    |----------------------------------------------------------------
    */

    const canvasConcepto = document.getElementById('chartPorConcepto');
    const porConcepto = datos.porConcepto || {labels: [], valores: []};

    if (canvasConcepto && porConcepto.labels.length > 0) {
        new Chart(canvasConcepto, {
            type: 'doughnut',
            data: {
                labels: porConcepto.labels,
                datasets: [{
                    data: porConcepto.valores,
                    backgroundColor: porConcepto.labels.map((_, i) => colorEn(i)),
                    borderWidth: 2,
                    borderColor: '#ffffff',
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {position: 'right', labels: {boxWidth: 12, padding: 12}},
                    tooltip: {
                        callbacks: {
                            label: (contexto) => ` ${contexto.label}: S/ ${Number(contexto.parsed).toFixed(2)}`,
                        },
                    },
                },
            },
        });
    } else if (canvasConcepto) {
        mostrarSinDatos(canvasConcepto);
    }

    /*
    |----------------------------------------------------------------
    | Gráfico 3: formas de pago más usadas (barras horizontales)
    |----------------------------------------------------------------
    */

    const canvasFormas = document.getElementById('chartFormasPago');
    const porFormaPago = datos.porFormaPago || {labels: [], valores: []};

    if (canvasFormas && porFormaPago.labels.length > 0) {
        new Chart(canvasFormas, {
            type: 'bar',
            data: {
                labels: porFormaPago.labels,
                datasets: [{
                    label: 'Pagos',
                    data: porFormaPago.valores,
                    backgroundColor: '#C90000',
                    borderRadius: 6,
                    maxBarThickness: 28,
                }],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {legend: {display: false}},
                scales: {
                    x: {beginAtZero: true, ticks: {precision: 0}},
                },
            },
        });
    } else if (canvasFormas) {
        mostrarSinDatos(canvasFormas);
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
