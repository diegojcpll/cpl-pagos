/*
|--------------------------------------------------------------------------
| Cuotas extraordinarias (Pagos > Colegiado)
|--------------------------------------------------------------------------
| Endpoints bajo /portal-intranet/cuotas_extraordinarias: GET listar · POST crear
*/

'use strict';

// Envuelto en una función propia: el sistema navega sin recargar y vuelve a ejecutar el script de cada pantalla.
(function () {

const BASE = (window.cuotaRutas && window.cuotaRutas.base) || '';
const $ = (id) => document.getElementById(id);

let cotizan = 0;
let elementoConFoco = null;

function texto(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, (c) => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
}

function monto(valor) {
    return Number(valor || 0).toLocaleString('es-PE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

function fecha(valor) {
    const t = valor ? new Date(`${String(valor).slice(0, 10)}T00:00:00`) : null;

    return t && !Number.isNaN(t.getTime()) ? t.toLocaleDateString('es-PE') : '-';
}

async function pedir(accion, cuerpo = null) {
    const opciones = cuerpo === null
        ? {headers: {Accept: 'application/json'}, credentials: 'same-origin'}
        : {
            method: 'POST',
            headers: {Accept: 'application/json', 'Content-Type': 'application/json'},
            credentials: 'same-origin',
            body: JSON.stringify(cuerpo)
        };

    const respuesta = await fetch(`${BASE}/${accion}`, opciones);
    const resultado = await respuesta.json().catch(() => ({ok: false, msg: 'La respuesta del servidor no es válida.'}));

    if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'No se pudo completar la acción.');

    return resultado;
}

async function cargar() {
    try {
        const resultado = await pedir('listar');
        const cuotas = resultado.data || [];
        cotizan = Number(resultado.cotizan || 0);

        $('totalCuotas').textContent = cuotas.length === 1 ? 'Se encontró 1 cuota.' : `Se encontraron ${cuotas.length} cuotas.`;
        $('tablaCuotasBody').innerHTML = cuotas.length === 0
            ? '<tr><td colspan="7" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>Aún no se generó ninguna cuota extraordinaria.</span></td></tr>'
            : cuotas.map((c) => `
                <tr>
                    <td class="category-name">${texto(c.nombre)}</td>
                    <td>${monto(c.monto)}</td>
                    <td>${fecha(c.vencimiento)}</td>
                    <td>${texto(c.acta)} <small>(${fecha(c.fechaActa)})</small></td>
                    <td>${c.generadas}</td>
                    <td>${c.pendientes}</td>
                    <td>${monto(c.recaudado)}</td>
                </tr>`).join('');
    } catch (error) {
        $('tablaCuotasBody').innerHTML = `<tr><td colspan="7" class="maintenance-table-empty"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>${texto(error.message)}</span></td></tr>`;
    }
}

function actualizarResumen() {
    const m = Number($('cuotaMonto').value || 0);

    $('resumenCuota').textContent = `Se generará una deuda por cada uno de los ${cotizan} colegiados que cotizan${m > 0 ? `: S/ ${monto(m * cotizan)} en total` : ''}. No se puede deshacer desde esta pantalla.`;
}

function abrirModal() {
    elementoConFoco = document.activeElement;
    $('formCuota').reset();
    $('mensajeFormularioCuota').hidden = true;
    actualizarResumen();

    $('modalCuota').hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => $('cuotaNombre').focus(), 0);
}

function cerrarModal() {
    $('modalCuota').hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    elementoConFoco?.focus?.();
}

async function guardar(evento) {
    evento.preventDefault();

    const ok = typeof window.cplConfirmar === 'function'
        ? await window.cplConfirmar({
            titulo: 'Generar cuota extraordinaria',
            mensaje: `Se creará una deuda de S/ ${monto($('cuotaMonto').value)} para cada uno de los ${cotizan} colegiados que cotizan, según el acuerdo ${$('cuotaActa').value.trim() || '(sin acta)'} de la Asamblea. ¿Continuar?`,
            textoAceptar: 'Generar',
            variante: 'peligro'
        })
        : window.confirm('¿Generar la cuota extraordinaria para todos los colegiados?');

    if (!ok) return;

    const boton = $('btnGuardarCuota');
    boton.disabled = true;

    try {
        const resultado = await pedir('crear', {
            nombre: $('cuotaNombre').value,
            monto: $('cuotaMonto').value,
            vencimiento: $('cuotaVencimiento').value,
            acta: $('cuotaActa').value,
            fechaActa: $('cuotaFechaActa').value
        });

        cerrarModal();
        if (typeof window.cplToast === 'function') window.cplToast(resultado.msg, 4500);
        await cargar();
    } catch (error) {
        $('mensajeFormularioCuota').textContent = error.message;
        $('mensajeFormularioCuota').hidden = false;
    } finally {
        boton.disabled = false;
    }
}

document.addEventListener('click', (e) => {
    if (e.target.closest('[data-close-modal="cuota"]')) cerrarModal();
});

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && $('modalCuota') && !$('modalCuota').hidden) cerrarModal();
});

$('btnNuevaCuota')?.addEventListener('click', abrirModal);
$('btnCerrarModalCuota').addEventListener('click', cerrarModal);
$('btnCancelarCuota').addEventListener('click', cerrarModal);
$('cuotaMonto').addEventListener('input', actualizarResumen);
$('formCuota').addEventListener('submit', guardar);

cargar();

})();
