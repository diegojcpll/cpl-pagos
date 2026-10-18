/*
|--------------------------------------------------------------------------
| Parámetros económicos (Pagos > Administrar)
|--------------------------------------------------------------------------
| UIT, inflación anual y ratificación de la cuota por la Asamblea, por año.
| Endpoints bajo /portal-intranet/parametros_economicos: GET listar · POST crear · POST editar
*/

'use strict';

// Envuelto en una función propia: el sistema navega sin recargar y vuelve a ejecutar el script de cada pantalla.
(function () {

const BASE = (window.parametroRutas && window.parametroRutas.base) || '';
const PERMISOS = window.parametroPermissions || {};
const $ = (id) => document.getElementById(id);

let parametros = [];
let elementoConFoco = null;

function texto(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, (c) => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
}

function monto(valor) {
    return Number(valor || 0).toLocaleString('es-PE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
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

/*
|--------------------------------------------------------------------------
| Tabla
|--------------------------------------------------------------------------
*/

async function cargar() {
    try {
        parametros = (await pedir('listar')).data || [];
        pintar();
    } catch (error) {
        $('tablaParametrosBody').innerHTML = `<tr><td colspan="8" class="maintenance-table-empty"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>${texto(error.message)}</span></td></tr>`;
    }
}

function pintar() {
    $('totalParametros').textContent = parametros.length === 1 ? 'Se encontró 1 año.' : `Se encontraron ${parametros.length} años.`;

    if (parametros.length === 0) {
        $('tablaParametrosBody').innerHTML = '<tr><td colspan="8" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>Aún no hay parámetros. Agrega el año en curso.</span></td></tr>';
        return;
    }

    $('tablaParametrosBody').innerHTML = parametros.map((p) => {
        const botonEditar = PERMISOS.canEdit
            ? `<button type="button" class="row-actions-button" data-accion="editar" data-anio="${p.anio}" title="Editar" aria-label="Editar los parámetros de ${p.anio}"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i></button>`
            : '';
        const ratificacion = p.ratificada
            ? `<span class="status-badge status-badge--active">Sí</span> <small>${texto(p.acta || '')}</small>`
            : '<span class="status-badge status-badge--neutral">No</span>';

        return `
            <tr>
                <td>${p.anio}</td>
                <td>${monto(p.uit)}</td>
                <td>${monto(p.multaMora)}</td>
                <td>${monto(p.apelacion)}</td>
                <td>${p.carne === null ? '-' : monto(p.carne)}</td>
                <td>${p.inflacion === null ? '-' : `${Number(p.inflacion).toLocaleString('es-PE', {maximumFractionDigits: 3})} %`}</td>
                <td>${ratificacion}</td>
                <td class="column-actions"><div class="row-actions row-actions--inline">${botonEditar}</div></td>
            </tr>`;
    }).join('');
}

/*
|--------------------------------------------------------------------------
| Modal
|--------------------------------------------------------------------------
*/

function alternarRatificacion() {
    const activa = $('parametroRatificada').checked;

    $('bloqueRatificacion').style.display = activa ? '' : 'none';
}

function abrirModal(anio) {
    const existente = anio ? parametros.find((p) => p.anio === Number(anio)) : null;

    elementoConFoco = document.activeElement;
    $('mensajeFormularioParametro').hidden = true;
    $('parametroModo').value = existente ? 'editar' : 'crear';
    $('tituloModalParametro').textContent = existente ? `Parámetros de ${existente.anio}` : 'Nuevo año';

    $('parametroAnio').value = existente ? existente.anio : new Date().getFullYear();
    $('parametroAnio').readOnly = Boolean(existente);
    $('parametroUit').value = existente ? existente.uit : '';
    $('parametroInflacion').value = existente && existente.inflacion !== null ? existente.inflacion : '';
    $('parametroCarne').value = existente && existente.carne !== null ? existente.carne : '';
    $('parametroRatificada').checked = existente ? existente.ratificada : false;
    $('parametroFecha').value = existente && existente.fechaRatificacion ? existente.fechaRatificacion : '';
    $('parametroActa').value = existente && existente.acta ? existente.acta : '';
    $('parametroNota').value = existente && existente.nota ? existente.nota : '';
    alternarRatificacion();

    $('modalParametro').hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => $(existente ? 'parametroUit' : 'parametroAnio').focus(), 0);
}

function cerrarModal() {
    $('modalParametro').hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    elementoConFoco?.focus?.();
}

async function guardar(evento) {
    evento.preventDefault();

    const boton = $('btnGuardarParametro');
    boton.disabled = true;

    try {
        const modo = $('parametroModo').value;
        const resultado = await pedir(modo === 'editar' ? 'editar' : 'crear', {
            anio: Number($('parametroAnio').value),
            uit: $('parametroUit').value,
            inflacion: $('parametroInflacion').value,
            carne: $('parametroCarne').value,
            ratificada: $('parametroRatificada').checked,
            fecha: $('parametroFecha').value,
            acta: $('parametroActa').value,
            nota: $('parametroNota').value
        });

        cerrarModal();
        if (typeof window.cplToast === 'function') window.cplToast(resultado.msg);
        await cargar();
    } catch (error) {
        $('mensajeFormularioParametro').textContent = error.message;
        $('mensajeFormularioParametro').hidden = false;
    } finally {
        boton.disabled = false;
    }
}

document.addEventListener('click', (e) => {
    const boton = e.target.closest('[data-accion="editar"]');

    if (boton) {
        abrirModal(boton.dataset.anio);
        return;
    }

    if (e.target.closest('[data-close-modal="parametro"]')) cerrarModal();
});

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && $('modalParametro') && !$('modalParametro').hidden) cerrarModal();
});

$('btnNuevoParametro')?.addEventListener('click', () => abrirModal(null));
$('btnCerrarModalParametro').addEventListener('click', cerrarModal);
$('btnCancelarParametro').addEventListener('click', cerrarModal);
$('parametroRatificada').addEventListener('change', alternarRatificacion);
$('formParametro').addEventListener('submit', guardar);

cargar();

})();
