'use strict';

/*
|--------------------------------------------------------------------------
| Gestionar pagos de eventos -- maestro/detalle (eventos -> sus
| inscripciones). Consume api/gestionar_pagos_eventos.php, que delega
| en App\Pagos\Services\GestionPagosEventosService.
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/gestionar_pagos_eventos.php`;

let listadoEventos = [];
let filtradosEventos = [];
let eventoActual = null;
let inscripcionesActuales = [];
let combosCargados = false;

const vistaEventos = document.getElementById('vistaEventos');
const vistaInscripcionesEvento = document.getElementById('vistaInscripcionesEvento');

const tablaEventosBody = document.getElementById('tablaEventosBody');
const totalEventos = document.getElementById('totalEventos');
const resumenEventos = document.getElementById('resumenEventos');
const buscarEventoInput = document.getElementById('buscarEvento');
const btnLimpiarFiltrosEvento = document.getElementById('btnLimpiarFiltrosEvento');

const tituloEventoSeleccionado = document.getElementById('tituloEventoSeleccionado');
const subtituloEventoSeleccionado = document.getElementById('subtituloEventoSeleccionado');
const tablaInscripcionesBody = document.getElementById('tablaInscripcionesBody');
const totalInscripciones = document.getElementById('totalInscripciones');

const modalPagoInscripcion = document.getElementById('modalPagoInscripcion');
const formPagoInscripcion = document.getElementById('formPagoInscripcion');
const pagoInscripcionInsId = document.getElementById('pagoInscripcionInsId');
const pagoInscripcionInfo = document.getElementById('pagoInscripcionInfo');
const pagoInscripcionFormaPago = document.getElementById('pagoInscripcionFormaPago');
const pagoInscripcionTrabajador = document.getElementById('pagoInscripcionTrabajador');
const mensajeFormularioPagoInscripcion = document.getElementById('mensajeFormularioPagoInscripcion');
const btnGuardarPagoInscripcion = document.getElementById('btnGuardarPagoInscripcion');
const textoBtnGuardarPagoInscripcion = document.getElementById('textoBtnGuardarPagoInscripcion');

let focoAntesModal = null;

iniciarGestionPagosEventos();

async function iniciarGestionPagosEventos() {
    configurarEventos();
    await cargarEventos();
}

function configurarEventos() {
    buscarEventoInput?.addEventListener('input', filtrarEventos);
    btnLimpiarFiltrosEvento?.addEventListener('click', () => {
        if (buscarEventoInput) buscarEventoInput.value = '';
        filtrarEventos();
    });

    document.getElementById('btnVolverEventos')?.addEventListener('click', volverAEventos);

    document.getElementById('btnCerrarModalPagoInscripcion')?.addEventListener('click', cerrarModalPago);
    document.getElementById('btnCancelarPagoInscripcion')?.addEventListener('click', cerrarModalPago);
    modalPagoInscripcion?.addEventListener('click', (e) => { if (e.target.closest('[data-close-modal="pago-inscripcion"]')) cerrarModalPago(); });
    formPagoInscripcion?.addEventListener('submit', guardarPago);

    document.addEventListener('click', (evento) => {
        const accionEvento = evento.target.closest('[data-action-evento]');
        if (accionEvento) {
            verInscripcionesDeEvento(Number(accionEvento.dataset.ceId));
            return;
        }

        const accionInscripcion = evento.target.closest('[data-action-inscripcion]');
        if (accionInscripcion && accionInscripcion.dataset.actionInscripcion === 'pagar') {
            abrirModalPago(Number(accionInscripcion.dataset.insId));
        }
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && modalPagoInscripcion && !modalPagoInscripcion.hidden) {
            cerrarModalPago();
        }
    });
}

function normalizarTexto(valor) {
    return String(valor ?? '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').trim();
}

function formatearMonto(valor) {
    return 'S/ ' + Number(valor ?? 0).toFixed(2);
}

/*
|--------------------------------------------------------------------------
| Vista 1: eventos
|--------------------------------------------------------------------------
*/

async function cargarEventos() {
    if (tablaEventosBody) {
        tablaEventosBody.innerHTML = '<tr><td colspan="4" class="maintenance-table-empty"><i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i><span>Cargando eventos...</span></td></tr>';
    }

    try {
        const respuesta = await fetch(`${API_URL}?action=listar_eventos`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'No se pudieron cargar los eventos.');

        listadoEventos = Array.isArray(resultado.data) ? resultado.data : [];
        filtrarEventos();
    } catch (error) {
        console.error('Error al cargar eventos:', error);
        if (tablaEventosBody) {
            tablaEventosBody.innerHTML = `<tr><td colspan="4" class="maintenance-table-empty"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>${escaparHtml(error.message)}</span></td></tr>`;
        }
    }
}

function filtrarEventos() {
    const texto = normalizarTexto(buscarEventoInput?.value ?? '');

    filtradosEventos = listadoEventos.filter((item) => texto === '' || normalizarTexto(item.ce_nombre).includes(texto));

    renderizarEventos(filtradosEventos);

    if (totalEventos) {
        totalEventos.textContent = filtradosEventos.length === 1 ? 'Se encontró 1 evento.' : `Se encontraron ${filtradosEventos.length} eventos.`;
    }
    if (resumenEventos) {
        resumenEventos.textContent = `Mostrando ${filtradosEventos.length} de ${listadoEventos.length} registros`;
    }
}

function renderizarEventos(registros) {
    if (!tablaEventosBody) return;

    if (registros.length === 0) {
        tablaEventosBody.innerHTML = '<tr><td colspan="4" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>No se encontraron eventos.</span></td></tr>';
        return;
    }

    tablaEventosBody.innerHTML = registros.map((item) => {
        const nombre = escaparHtml(item.ce_nombre);
        const pendientes = item.pendientes_pago > 0;

        return `
            <tr>
                <td class="category-name">${nombre}</td>
                <td>${escaparHtml(item.fecha_inicio || '-')}</td>
                <td>${item.total_inscritos}</td>
                <td class="column-actions">
                    <button type="button" class="row-actions-button" data-action-evento data-ce-id="${item.ce_id}" title="Ver inscripciones" aria-label="Ver inscripciones de ${nombre}">
                        <i class="fa-solid ${pendientes ? 'fa-triangle-exclamation' : 'fa-check'}" aria-hidden="true"></i>
                        <span>${item.pendientes_pago}</span>
                    </button>
                </td>
            </tr>
        `;
    }).join('');
}

/*
|--------------------------------------------------------------------------
| Cambiar entre vistas
|--------------------------------------------------------------------------
*/

async function verInscripcionesDeEvento(ceId) {
    const evento = listadoEventos.find((e) => Number(e.ce_id) === ceId);
    if (!evento) return;

    eventoActual = evento;

    if (tituloEventoSeleccionado) {
        tituloEventoSeleccionado.innerHTML = `<i class="fa-solid fa-receipt" aria-hidden="true"></i> ${escaparHtml(evento.ce_nombre)}`;
    }
    if (subtituloEventoSeleccionado) {
        subtituloEventoSeleccionado.textContent = `Fecha de inicio: ${evento.fecha_inicio || '-'}`;
    }

    vistaEventos.hidden = true;
    vistaInscripcionesEvento.hidden = false;

    await cargarInscripciones(ceId);
}

function volverAEventos() {
    eventoActual = null;
    vistaInscripcionesEvento.hidden = true;
    vistaEventos.hidden = false;
    cargarEventos();
}

/*
|--------------------------------------------------------------------------
| Vista 2: inscripciones
|--------------------------------------------------------------------------
*/

async function cargarInscripciones(ceId) {
    if (tablaInscripcionesBody) {
        tablaInscripcionesBody.innerHTML = '<tr><td colspan="6" class="maintenance-table-empty"><i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i><span>Cargando inscripciones...</span></td></tr>';
    }

    try {
        const respuesta = await fetch(`${API_URL}?action=listar_por_evento&ce_id=${ceId}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'No se pudieron cargar las inscripciones.');

        inscripcionesActuales = Array.isArray(resultado.data) ? resultado.data : [];
        renderizarInscripciones(inscripcionesActuales);
    } catch (error) {
        console.error('Error al cargar inscripciones:', error);
        if (tablaInscripcionesBody) {
            tablaInscripcionesBody.innerHTML = `<tr><td colspan="6" class="maintenance-table-empty"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>${escaparHtml(error.message)}</span></td></tr>`;
        }
    }
}

function renderizarInscripciones(registros) {
    if (totalInscripciones) {
        totalInscripciones.textContent = registros.length === 1 ? 'Se encontró 1 inscripción.' : `Se encontraron ${registros.length} inscripciones.`;
    }

    if (!tablaInscripcionesBody) return;

    if (registros.length === 0) {
        tablaInscripcionesBody.innerHTML = '<tr><td colspan="6" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>Este evento no tiene inscripciones registradas.</span></td></tr>';
        return;
    }

    tablaInscripcionesBody.innerHTML = registros.map((i) => {
        const boton = (i.pagado || !window.puedeRegistrarPagoEvento)
            ? '-'
            : `<button type="button" class="row-actions-button row-actions-button--activate" data-action-inscripcion="pagar" data-ins-id="${i.ins_id}" title="Registrar pago" aria-label="Registrar pago de ${escaparHtml(i.persona)}"><i class="fa-solid fa-hand-holding-dollar" aria-hidden="true"></i></button>`;

        return `
            <tr>
                <td class="category-name">${escaparHtml(i.persona)}</td>
                <td>${escaparHtml(i.ins_fecha || '-')}</td>
                <td>${formatearMonto(i.ins_costo)}</td>
                <td><span class="status-badge ${i.pagado ? 'status-badge--active' : 'status-badge--inactive'}">${escaparHtml(i.estado_texto)}</span></td>
                <td>${escaparHtml(i.forma_pago || '-')}</td>
                <td class="column-actions">${boton}</td>
            </tr>
        `;
    }).join('');
}

/*
|--------------------------------------------------------------------------
| Catálogos (formas de pago, trabajadores)
|--------------------------------------------------------------------------
*/

async function asegurarCombosCargados() {
    if (combosCargados) return;

    try {
        const respuesta = await fetch(`${API_URL}?action=catalogos`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        const resultado = await respuesta.json();
        if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'No se pudieron cargar los catálogos.');

        const formas = Array.isArray(resultado.data?.formas_pago) ? resultado.data.formas_pago : [];
        const trabajadores = Array.isArray(resultado.data?.trabajadores) ? resultado.data.trabajadores : [];

        combosCargados = true;

        if (pagoInscripcionFormaPago) {
            pagoInscripcionFormaPago.innerHTML = '<option value="">Selecciona la forma de pago</option>'
                + formas.map((f) => `<option value="${escaparHtml(f.fp_codigo)}">${escaparHtml(f.fp_nombre)}</option>`).join('');
        }

        if (pagoInscripcionTrabajador) {
            pagoInscripcionTrabajador.innerHTML = '<option value="">Sin especificar</option>'
                + trabajadores.map((t) => `<option value="${t.tra_id}">${escaparHtml(t.tra_apellidos_nombres)}</option>`).join('');
        }
    } catch (error) {
        console.error('Error al cargar catálogos:', error);
    }
}

/*
|--------------------------------------------------------------------------
| Modal Registrar pago
|--------------------------------------------------------------------------
*/

async function abrirModalPago(insId) {
    const inscripcion = inscripcionesActuales.find((i) => Number(i.ins_id) === insId);
    if (!inscripcion || !modalPagoInscripcion) return;

    focoAntesModal = document.activeElement;
    await asegurarCombosCargados();

    formPagoInscripcion.reset();
    limpiarErroresPago();

    pagoInscripcionInsId.value = String(insId);
    pagoInscripcionInfo.textContent = `${inscripcion.persona} · Monto a pagar: ${formatearMonto(inscripcion.ins_costo)}`;

    modalPagoInscripcion.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => pagoInscripcionFormaPago?.focus(), 0);
}

function cerrarModalPago() {
    if (!modalPagoInscripcion) return;
    modalPagoInscripcion.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    if (focoAntesModal instanceof HTMLElement) focoAntesModal.focus();
}

async function guardarPago(evento) {
    evento.preventDefault();
    limpiarErroresPago();

    const payload = {
        ins_id: Number(pagoInscripcionInsId.value || 0),
        fp_codigo: pagoInscripcionFormaPago.value,
        tra_id: Number(pagoInscripcionTrabajador.value || 0)
    };

    if (payload.fp_codigo === '') {
        mostrarErrorPago(pagoInscripcionFormaPago, 'errorPagoInscripcionFormaPago', 'Selecciona la forma de pago.');
        mostrarMensajeFormulario('Revisa los campos señalados.');
        return;
    }

    btnGuardarPagoInscripcion.disabled = true;
    textoBtnGuardarPagoInscripcion.textContent = 'Guardando...';

    try {
        const respuesta = await fetch(`${API_URL}?action=registrar_pago`, {
            method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, credentials: 'same-origin', body: JSON.stringify(payload)
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            if (resultado.errors?.fp_codigo) mostrarErrorPago(pagoInscripcionFormaPago, 'errorPagoInscripcionFormaPago', resultado.errors.fp_codigo);
            throw new Error(resultado.msg || 'No se pudo registrar el pago.');
        }

        cerrarModalPago();
        await cargarInscripciones(eventoActual.ce_id);
        await cargarEventos();
    } catch (error) {
        console.error('Error al registrar el pago:', error);
        mostrarMensajeFormulario(error.message || 'No se pudo registrar el pago.');
    } finally {
        btnGuardarPagoInscripcion.disabled = false;
        textoBtnGuardarPagoInscripcion.textContent = 'Registrar pago';
    }
}

function mostrarErrorPago(input, idError, mensaje) {
    input?.classList.add('is-invalid');
    const el = document.getElementById(idError);
    if (el) el.textContent = mensaje;
}

function limpiarErroresPago() {
    pagoInscripcionFormaPago?.classList.remove('is-invalid');
    const el = document.getElementById('errorPagoInscripcionFormaPago');
    if (el) el.textContent = '';
    if (mensajeFormularioPagoInscripcion) { mensajeFormularioPagoInscripcion.textContent = ''; mensajeFormularioPagoInscripcion.hidden = true; }
}

function mostrarMensajeFormulario(mensaje) {
    if (!mensajeFormularioPagoInscripcion) return;
    mensajeFormularioPagoInscripcion.textContent = mensaje;
    mensajeFormularioPagoInscripcion.hidden = false;
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/

function escaparHtml(valor) {
    return String(valor ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}
