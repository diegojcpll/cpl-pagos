/*
|--------------------------------------------------------------------------
| Estados de inscripción (Eventos > Administrar)
|--------------------------------------------------------------------------
| Lista fija: solo se renombra y se activa o desactiva (los estados base no se desactivan).
| Endpoints bajo /portal-intranet/estado_inscripcion: GET listar · POST editar · POST estado
*/

'use strict';

const BASE = (window.estadoRutas && window.estadoRutas.base) || '';
const PERMISOS = window.estadoPermissions || {};
const $ = (id) => document.getElementById(id);

let estados = [];
let temporizadorAviso = null;
let elementoConFoco = null;

function texto(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, (c) => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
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

    if (!respuesta.ok || !resultado.ok) {
        const error = new Error(resultado.msg || 'No se pudo completar la acción.');
        error.errores = resultado.errors || {};
        throw error;
    }

    return resultado;
}

function avisar(mensaje, correcto = true) {
    const aviso = $('avisoEstados');

    window.clearTimeout(temporizadorAviso);
    aviso.textContent = mensaje;
    aviso.classList.toggle('asistencia-aviso--exito', correcto);
    aviso.hidden = false;
    temporizadorAviso = window.setTimeout(() => { aviso.hidden = true; }, correcto ? 5000 : 10000);
}

/*
|--------------------------------------------------------------------------
| Tabla
|--------------------------------------------------------------------------
*/

async function cargar() {
    try {
        estados = (await pedir('listar')).data || [];
        pintar();
    } catch (error) {
        $('tablaEstadosBody').innerHTML = `<tr><td colspan="7" class="maintenance-table-empty"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>${texto(error.message)}</span></td></tr>`;
    }
}

function sino(valor) {
    return `<span class="status-badge ${valor ? 'status-badge--active' : 'status-badge--neutral'}">${valor ? 'Sí' : 'No'}</span>`;
}

function pintar() {
    $('totalEstados').textContent = `Se encontraron ${estados.length} estados.`;

    $('tablaEstadosBody').innerHTML = estados.map((e) => {
        const botonEditar = PERMISOS.canEdit
            ? `<button type="button" class="row-actions-button" data-accion="editar" data-codigo="${texto(e.codigo)}" title="Editar nombre" aria-label="Editar nombre de ${texto(e.nombre)}"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i></button>`
            : '';
        const botonEstado = PERMISOS.canChangeStatus && !(e.base && e.activo)
            ? `<button type="button" class="row-actions-button" data-accion="estado" data-codigo="${texto(e.codigo)}" title="${e.activo ? 'Desactivar' : 'Activar'}" aria-label="${e.activo ? 'Desactivar' : 'Activar'} ${texto(e.nombre)}"><i class="fa-solid ${e.activo ? 'fa-ban' : 'fa-circle-check'}" aria-hidden="true"></i></button>`
            : '';

        return `
            <tr>
                <td>${texto(e.codigo)}</td>
                <td class="category-name">${texto(e.nombre)}${e.base ? ' <small>(base)</small>' : ''}</td>
                <td>${sino(e.cuenta)}</td>
                <td>${sino(e.vigente)}</td>
                <td>${e.usos}</td>
                <td><span class="status-badge ${e.activo ? 'status-badge--active' : 'status-badge--inactive'}">${e.activo ? 'Activo' : 'Inactivo'}</span></td>
                <td class="column-actions"><div class="row-actions row-actions--inline">${botonEditar}${botonEstado}</div></td>
            </tr>`;
    }).join('');
}

/*
|--------------------------------------------------------------------------
| Editar nombre
|--------------------------------------------------------------------------
*/

function abrirModal(codigo) {
    const estado = estados.find((e) => e.codigo === codigo);
    if (!estado) return;

    elementoConFoco = document.activeElement;
    $('estadoCodigo').value = estado.codigo;
    $('estadoNombre').value = estado.nombre;
    $('tituloModalEstado').textContent = `Editar estado «${estado.codigo}»`;
    $('errorEstadoNombre').textContent = '';
    $('estadoNombre').classList.remove('is-invalid');
    $('mensajeFormularioEstado').hidden = true;

    $('modalEstado').hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => $('estadoNombre').focus(), 0);
}

function cerrarModal() {
    $('modalEstado').hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    elementoConFoco?.focus?.();
}

async function guardar(evento) {
    evento.preventDefault();

    const boton = $('btnGuardarEstado');
    boton.disabled = true;

    try {
        const resultado = await pedir('editar', {codigo: $('estadoCodigo').value, nombre: $('estadoNombre').value});

        cerrarModal();
        avisar(resultado.msg, true);
        await cargar();
    } catch (error) {
        if (error.errores?.esi_nombre) {
            $('errorEstadoNombre').textContent = error.errores.esi_nombre;
            $('estadoNombre').classList.add('is-invalid');
        }

        $('mensajeFormularioEstado').textContent = error.message;
        $('mensajeFormularioEstado').hidden = false;
    } finally {
        boton.disabled = false;
    }
}

/*
|--------------------------------------------------------------------------
| Activar / desactivar
|--------------------------------------------------------------------------
*/

async function alternar(codigo) {
    const estado = estados.find((e) => e.codigo === codigo);
    if (!estado) return;

    const activar = !estado.activo;
    const mensaje = activar
        ? `Se activará «${estado.nombre}»: volverá a aparecer en el combo de Inscripción.`
        : `Se desactivará «${estado.nombre}»: dejará de aparecer en el combo de Inscripción (las inscripciones que ya lo tienen se conservan). ${estado.usos > 0 ? `Hoy lo usan ${estado.usos} inscripción(es).` : ''}`;

    const ok = typeof window.cplConfirmar === 'function'
        ? await window.cplConfirmar({titulo: activar ? 'Activar estado' : 'Desactivar estado', mensaje, boton: activar ? 'Activar' : 'Desactivar'})
        : window.confirm(mensaje);

    if (!ok) return;

    try {
        const resultado = await pedir('estado', {codigo});

        avisar(resultado.msg, true);
        await cargar();
    } catch (error) {
        avisar(error.message, false);
    }
}

document.addEventListener('click', (e) => {
    const boton = e.target.closest('[data-accion]');

    if (boton) {
        if (boton.dataset.accion === 'editar') abrirModal(boton.dataset.codigo);
        else if (boton.dataset.accion === 'estado') alternar(boton.dataset.codigo);

        return;
    }

    if (e.target.closest('[data-close-modal="estado"]')) cerrarModal();
});

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !$('modalEstado').hidden) cerrarModal();
});

$('btnCerrarModalEstado').addEventListener('click', cerrarModal);
$('btnCancelarEstado').addEventListener('click', cerrarModal);
$('formEstado').addEventListener('submit', guardar);

cargar();
