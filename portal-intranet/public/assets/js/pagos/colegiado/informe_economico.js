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

/** Descarga el mismo informe en un libro de Excel (una hoja por bloque), generado en el servidor. */
function exportar() {
    if (!informe) return;

    window.location.href = `${BASE}/exportar?anio=${informe.anio}&periodo=${encodeURIComponent(informe.periodo)}`;
}
$('informeAnio').value = new Date().getFullYear();
$('informeAnio').addEventListener('change', cargar);
$('informePeriodo').addEventListener('change', cargar);
$('btnExportarInforme').addEventListener('click', exportar);

cargar();

})();
