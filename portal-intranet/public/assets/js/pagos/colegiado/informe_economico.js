/*
|--------------------------------------------------------------------------
| Informe económico (Pagos > Colegiado)
|--------------------------------------------------------------------------
| Solo lectura. Endpoint: GET /portal-intranet/informe_economico/datos?anio=&periodo=
*/

'use strict';

// Envuelto en una función propia: el sistema navega sin recargar y vuelve a ejecutar el script de cada pantalla.
(function () {

const BASE = (window.informeRutas && window.informeRutas.base) || '';
const $ = (id) => document.getElementById(id);

let informe = null;

function texto(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, (c) => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
}

function monto(valor) {
    return Number(valor || 0).toLocaleString('es-PE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

function filaVacia(columnas, mensaje) {
    return `<tr><td colspan="${columnas}" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>${mensaje}</span></td></tr>`;
}

async function cargar() {
    const anio = Number($('informeAnio').value) || new Date().getFullYear();
    const periodo = $('informePeriodo').value;

    $('mensajeInforme').hidden = true;
    $('subtituloIngresos').textContent = 'Cargando...';

    try {
        const respuesta = await fetch(`${BASE}/datos?anio=${anio}&periodo=${encodeURIComponent(periodo)}`, {headers: {Accept: 'application/json'}, credentials: 'same-origin'});
        const resultado = await respuesta.json().catch(() => ({ok: false, msg: 'La respuesta del servidor no es válida.'}));

        if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'No se pudo generar el informe.');

        informe = resultado.data;
        pintar();
    } catch (error) {
        informe = null;
        $('btnExportarInforme').disabled = true;
        $('mensajeInforme').textContent = error.message;
        $('mensajeInforme').hidden = false;
    }
}

function pintar() {
    $('btnExportarInforme').disabled = false;
    $('subtituloIngresos').textContent = `${informe.etiqueta} (${informe.desde} al ${informe.hasta}).`;

    // Ingresos por concepto
    const t = informe.totales;
    $('tablaIngresos').innerHTML = informe.conceptos.length === 0
        ? filaVacia(4, 'No hubo movimientos en este período.')
        : informe.conceptos.map((c) => `<tr><td class="category-name">${texto(c.nombre)}</td><td>${monto(c.generado)}</td><td>${monto(c.recaudado)}</td><td>${monto(c.porCobrar)}</td></tr>`).join('')
            + `<tr><td class="category-name"><strong>Total</strong></td><td><strong>${monto(t.generado)}</strong></td><td><strong>${monto(t.recaudado)}</strong></td><td><strong>${monto(t.porCobrar)}</strong></td></tr>`;

    // Reparto
    const rt = informe.repartoTotales;
    $('tablaReparto').innerHTML = informe.reparto.length === 0
        ? filaVacia(5, 'No hubo cobros repartibles en este período.')
        : informe.reparto.map((r) => `<tr><td class="category-name" title="${texto(r.base)}">${texto(r.concepto)}</td><td>${monto(r.recaudado)}</td><td class="informe-centrado">${Number(r.pctNacional)} %</td><td>${monto(r.nacional)}</td><td>${monto(r.departamental)}</td></tr>`).join('')
            + `<tr><td class="category-name"><strong>Total</strong></td><td><strong>${monto(rt.recaudado)}</strong></td><td></td><td><strong>${monto(rt.nacional)}</strong></td><td><strong>${monto(rt.departamental)}</strong></td></tr>`;

    // Art. 104
    const a = informe.art104;
    $('tablaArt104').innerHTML = `
        <tr><td class="category-name">Derechos de incorporación</td><td class="informe-centrado">${a.incorporaciones.cantidad}</td><td>${monto(a.incorporaciones.monto)}</td></tr>
        <tr><td class="category-name">Cotizaciones mensuales</td><td class="informe-centrado">${a.cotizaciones.cantidad}</td><td>${monto(a.cotizaciones.monto)}</td></tr>`;

    $('tablaColegiados').innerHTML = informe.colegiados.map((c) => `<tr><td class="category-name">${texto(c.estado)}</td><td class="informe-centrado">${c.total}</td></tr>`).join('');
}

/** CSV simple (separado por «;» para que Excel en español lo abra bien). */
function exportar() {
    if (!informe) return;

    const celda = (v) => `"${String(v ?? '').replace(/"/g, '""')}"`;
    const filas = [
        [`Informe económico · ${informe.etiqueta} (${informe.desde} al ${informe.hasta})`],
        [],
        ['INGRESOS Y CUENTAS POR COBRAR'], ['Concepto', 'Generado', 'Recaudado', 'Por cobrar'],
        ...informe.conceptos.map((c) => [c.nombre, c.generado, c.recaudado, c.porCobrar]),
        ['Total', informe.totales.generado, informe.totales.recaudado, informe.totales.porCobrar],
        [],
        ['REPARTO ENTRE CONSEJOS'], ['Concepto', 'Recaudado', '% Nacional', 'Consejo Nacional', 'Departamental'],
        ...informe.reparto.map((r) => [r.concepto, r.recaudado, r.pctNacional, r.nacional, r.departamental]),
        ['Total', informe.repartoTotales.recaudado, '', informe.repartoTotales.nacional, informe.repartoTotales.departamental],
        [],
        ['INFORME AL CONSEJO NACIONAL (ART. 104)'], ['Concepto', 'Pagos / cuotas', 'Monto recaudado'],
        ['Derechos de incorporación', informe.art104.incorporaciones.cantidad, informe.art104.incorporaciones.monto],
        ['Cotizaciones mensuales', informe.art104.cotizaciones.cantidad, informe.art104.cotizaciones.monto],
        [],
        ['COLEGIADOS POR ESTADO'], ['Estado', 'Total'],
        ...informe.colegiados.map((c) => [c.estado, c.total]),
    ];

    const csv = '﻿' + filas.map((f) => f.map(celda).join(';')).join('\r\n');
    const enlace = document.createElement('a');
    enlace.href = URL.createObjectURL(new Blob([csv], {type: 'text/csv;charset=utf-8'}));
    enlace.download = `informe_economico_${informe.anio}_${informe.periodo}.csv`;
    document.body.appendChild(enlace);
    enlace.click();
    enlace.remove();
    URL.revokeObjectURL(enlace.href);
}

$('informeAnio').value = new Date().getFullYear();
$('informeAnio').addEventListener('change', cargar);
$('informePeriodo').addEventListener('change', cargar);
$('btnExportarInforme').addEventListener('click', exportar);

cargar();

})();
