'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Gestionar pagos de eventos -- maestro/detalle (eventos -> sus
| inscripciones). Consume api/gestionar_pagos_eventos.php, que delega
| en App\Pagos\Services\GestionPagosEventosService.
|
| El costo de una inscripción se cobra generando su DEUDA (contra el
| concepto ING-CUR-EVEN) y pagándola -- exactamente el mismo mecanismo
| que colegiado_pago.js, hasta el punto de compartir componentes CSS
| (.maintenance-payment-list, .id-select en mantenimientos.css) y
| el mismo Service de orquestación (RegistrarPagoService) en el
| backend. Por eso una inscripción tiene 3 estados posibles: sin deuda
| generada, pendiente (deuda con saldo > 0) o pagada.
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/pagos/eventos/gestionar_pagos_eventos`;

let listadoEventos = [];
let filtradosEventos = [];
let paginaActualEventos = 1;
let registrosPorPaginaEventos = 5;
let eventoActual = null;
let inscripcionesActuales = [];
let combosCargados = false;

// Selección de deudas (una por inscripción pendiente) a cubrir en un
// solo pago, igual que colegiado_pago.js.
let deudasSeleccionadas = new Set();
let aplicacionesPagoActuales = [];

const vistaEventos = document.getElementById('vistaEventos');
const vistaInscripcionesEvento = document.getElementById('vistaInscripcionesEvento');

const tablaEventosBody = document.getElementById('tablaEventosBody');
const totalEventos = document.getElementById('totalEventos');
const resumenEventos = document.getElementById('resumenEventos');
const buscarEventoInput = document.getElementById('buscarEvento');
const btnLimpiarFiltrosEvento = document.getElementById('btnLimpiarFiltrosEvento');
const registrosPorPaginaEventosSelect = document.getElementById('registrosPorPaginaEventos');
const registrosPorPaginaEventosInferiorSelect = document.getElementById('registrosPorPaginaEventosInferior');

const tituloEventoSeleccionado = document.getElementById('tituloEventoSeleccionado');
const subtituloEventoSeleccionado = document.getElementById('subtituloEventoSeleccionado');
const tablaInscripcionesBody = document.getElementById('tablaInscripcionesBody');
const totalInscripciones = document.getElementById('totalInscripciones');
const checkTodasInscripciones = document.getElementById('checkTodasInscripciones');
const btnRegistrarPagoSeleccionEvento = document.getElementById('btnRegistrarPagoSeleccionEvento');
const contadorSeleccionPagoEvento = document.getElementById('contadorSeleccionPagoEvento');
const tablaPagosEventoBody = document.getElementById('tablaPagosEventoBody');
const totalPagosEvento = document.getElementById('totalPagosEvento');

const modalPagoInscripcion = document.getElementById('modalPagoInscripcion');
const formPagoInscripcion = document.getElementById('formPagoInscripcion');
const listaAplicacionesPagoEvento = document.getElementById('listaAplicacionesPagoEvento');
const pagoInscripcionTotalInfo = document.getElementById('pagoInscripcionTotalInfo');
const pagoInscripcionFormaPago = document.getElementById('pagoInscripcionFormaPago');
const pagoInscripcionTrabajador = document.getElementById('pagoInscripcionTrabajador');
const mensajeFormularioPagoInscripcion = document.getElementById('mensajeFormularioPagoInscripcion');
const btnGuardarPagoInscripcion = document.getElementById('btnGuardarPagoInscripcion');
const textoBtnGuardarPagoInscripcion = document.getElementById('textoBtnGuardarPagoInscripcion');
const iconoBtnGuardarPagoInscripcion = document.getElementById('iconoBtnGuardarPagoInscripcion');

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

    registrosPorPaginaEventosSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaEventos);
    registrosPorPaginaEventosInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaEventos);
    vistaEventos?.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-pagination-page]');
        if (!boton || boton.disabled) return;
        cambiarPaginaEventos(Number(boton.dataset.paginationPage));
    });

    document.getElementById('btnVolverEventos')?.addEventListener('click', volverAEventos);

    checkTodasInscripciones?.addEventListener('change', controlarCambioCheckTodasInscripciones);
    btnRegistrarPagoSeleccionEvento?.addEventListener('click', () => abrirModalPago([...deudasSeleccionadas]));

    document.getElementById('btnCerrarModalPagoInscripcion')?.addEventListener('click', cerrarModalPago);
    document.getElementById('btnCancelarPagoInscripcion')?.addEventListener('click', cerrarModalPago);
    modalPagoInscripcion?.addEventListener('click', (e) => {
        if (e.target.closest('[data-close-modal="pago-inscripcion"]')) cerrarModalPago();
    });
    formPagoInscripcion?.addEventListener('submit', guardarPago);

    document.addEventListener('click', (evento) => {
        const accionEvento = evento.target.closest('[data-action-evento]');
        if (accionEvento) {
            verInscripcionesDeEvento(Number(accionEvento.dataset.ceId));
            return;
        }

        const accionInscripcion = evento.target.closest('[data-action-inscripcion]');
        if (accionInscripcion) {
            if (accionInscripcion.dataset.actionInscripcion === 'pagar') {
                abrirModalPago([Number(accionInscripcion.dataset.deuId)]);
            } else if (accionInscripcion.dataset.actionInscripcion === 'generar-deuda') {
                generarDeuda(Number(accionInscripcion.dataset.insId), accionInscripcion);
            }
        }
    });

    document.addEventListener('change', (evento) => {
        const check = evento.target.closest('[data-deuda-checkbox]');
        if (!check) return;

        const deuId = Number(check.dataset.deudaCheckbox);
        if (check.checked) {
            deudasSeleccionadas.add(deuId);
        } else {
            deudasSeleccionadas.delete(deuId);
        }
        actualizarBarraSeleccionPago();
        sincronizarCheckTodasInscripciones();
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

function importe(valor) {
    // Importe sin el símbolo: la unidad (S/) va en el encabezado de la columna
    return (Number(valor) || 0).toLocaleString('es-PE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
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
        tablaEventosBody.innerHTML = '<tr><td colspan="5" class="maintenance-table-empty"><i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i><span>Cargando eventos...</span></td></tr>';
    }

    try {
        const respuesta = await fetch(`${API_URL}?action=listar_eventos`, {
            headers: {Accept: 'application/json'},
            credentials: 'same-origin'
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'No se pudieron cargar los eventos.');

        listadoEventos = Array.isArray(resultado.data) ? resultado.data : [];
        filtrarEventos();
    } catch (error) {
        console.error('Error al cargar eventos:', error);
        if (tablaEventosBody) {
            tablaEventosBody.innerHTML = `<tr><td colspan="5" class="maintenance-table-empty"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>${escaparHtml(error.message)}</span></td></tr>`;
        }
    }
}

function filtrarEventos() {
    const texto = normalizarTexto(buscarEventoInput?.value ?? '');

    filtradosEventos = listadoEventos.filter((item) => texto === '' || normalizarTexto(item.ce_nombre).includes(texto));

    paginaActualEventos = 1;
    renderizarPaginaEventos();
}

function controlarCambioRegistrosPorPaginaEventos(evento) {
    const valor = Number(evento?.target?.value ?? registrosPorPaginaEventosSelect?.value ?? 5) || 5;
    registrosPorPaginaEventos = valor;
    if (registrosPorPaginaEventosSelect) registrosPorPaginaEventosSelect.value = String(valor);
    if (registrosPorPaginaEventosInferiorSelect) registrosPorPaginaEventosInferiorSelect.value = String(valor);
    window.CustomSelect?.refrescar?.();
    paginaActualEventos = 1;
    renderizarPaginaEventos();
}

function totalPaginasEventos() {
    return Math.max(1, Math.ceil(filtradosEventos.length / registrosPorPaginaEventos));
}

function renderizarPaginaEventos() {
    const totalPaginas = totalPaginasEventos();
    if (paginaActualEventos > totalPaginas) paginaActualEventos = totalPaginas;

    const inicio = (paginaActualEventos - 1) * registrosPorPaginaEventos;
    const pagina = filtradosEventos.slice(inicio, inicio + registrosPorPaginaEventos);

    renderizarEventos(pagina);

    if (totalEventos) {
        totalEventos.textContent = filtradosEventos.length === 1 ? 'Se encontró 1 evento.' : `Se encontraron ${filtradosEventos.length} eventos.`;
    }
    if (resumenEventos) {
        resumenEventos.textContent = filtradosEventos.length === 0
            ? `Mostrando 0 de ${listadoEventos.length} registros`
            : `Mostrando ${inicio + 1} a ${inicio + pagina.length} de ${filtradosEventos.length} registros`;
    }

    const html = crearControlesPaginacionEventos(totalPaginas, paginaActualEventos);
    ['paginacionEventosSuperior', 'paginacionEventosInferior'].forEach((idEl) => {
        const contenedor = document.getElementById(idEl);
        if (contenedor) {
            contenedor.innerHTML = html;
            contenedor.style.display = 'flex';
        }
    });
}

function cambiarPaginaEventos(pagina) {
    const totalPaginas = totalPaginasEventos();
    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualEventos) return;
    paginaActualEventos = pagina;
    renderizarPaginaEventos();
    document.querySelector('#vistaEventos .maintenance-list-card')?.scrollIntoView({behavior: 'smooth', block: 'start'});
}

function crearControlesPaginacionEventos(totalPaginas, paginaActual) {
    const total = Math.max(Number(totalPaginas) || 1, 1);
    let visibles;
    if (total <= 5) visibles = Array.from({length: total}, (_, i) => i + 1);
    else if (paginaActual <= 3) visibles = [1, 2, 3, '...', total];
    else if (paginaActual >= total - 2) visibles = [1, '...', total - 2, total - 1, total];
    else visibles = [1, '...', paginaActual, '...', total];

    const botones = visibles.map((p) => {
        if (p === '...') return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        const activa = Number(p) === paginaActual;
        return `<button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}" data-pagination-page="${p}" ${activa ? 'aria-current="page"' : ''}>${p}</button>`;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActual - 1}" ${paginaActual <= 1 ? 'disabled' : ''}><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
        ${botones}
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActual + 1}" ${paginaActual >= total ? 'disabled' : ''}><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function renderizarEventos(registros) {
    if (!tablaEventosBody) return;

    if (registros.length === 0) {
        tablaEventosBody.innerHTML = '<tr><td colspan="5" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>No se encontraron eventos.</span></td></tr>';
        return;
    }

    tablaEventosBody.innerHTML = registros.map((item) => {
        const nombre = escaparHtml(item.ce_nombre);
        const pendientes = item.pendientes_pago > 0;

        return `
            <tr>
                <td class="column-id">${item.ce_id}</td>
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
| Vista 2: inscripciones y Pagos
|--------------------------------------------------------------------------
*/

function colspanInscripciones() {
    return 7;
}

async function cargarInscripciones(ceId) {
    deudasSeleccionadas.clear();

    if (tablaInscripcionesBody) {
        tablaInscripcionesBody.innerHTML = `<tr><td colspan="${colspanInscripciones()}" class="maintenance-table-empty"><i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i><span>Cargando inscripciones...</span></td></tr>`;
    }
    if (tablaPagosEventoBody) {
        tablaPagosEventoBody.innerHTML = '<tr><td colspan="6" class="maintenance-table-empty"><i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i><span>Cargando pagos...</span></td></tr>';
    }

    try {
        const respuesta = await fetch(`${API_URL}?action=listar_por_evento&ce_id=${ceId}`, {
            headers: {Accept: 'application/json'},
            credentials: 'same-origin'
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'No se pudieron cargar las inscripciones.');

        inscripcionesActuales = Array.isArray(resultado.data?.inscripciones) ? resultado.data.inscripciones : [];
        const pagos = Array.isArray(resultado.data?.pagos) ? resultado.data.pagos : [];

        renderizarInscripciones(inscripcionesActuales);
        renderizarPagosEvento(pagos);
    } catch (error) {
        console.error('Error al cargar inscripciones:', error);
        if (tablaInscripcionesBody) {
            tablaInscripcionesBody.innerHTML = `<tr><td colspan="${colspanInscripciones()}" class="maintenance-table-empty"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>${escaparHtml(error.message)}</span></td></tr>`;
        }
    }
}

function renderizarInscripciones(registros) {
    if (totalInscripciones) {
        totalInscripciones.textContent = registros.length === 1 ? 'Se encontró 1 inscripción.' : `Se encontraron ${registros.length} inscripciones.`;
    }

    if (!tablaInscripcionesBody) return;

    if (registros.length === 0) {
        tablaInscripcionesBody.innerHTML = `<tr><td colspan="${colspanInscripciones()}" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>Este evento no tiene inscripciones registradas.</span></td></tr>`;
        return;
    }

    tablaInscripcionesBody.innerHTML = registros.map((i) => {
        let boton = '-';

        if (i.pendiente && window.puedeRegistrarPagoEvento) {
            boton = `<button type="button" class="row-actions-button row-actions-button--activate" data-action-inscripcion="pagar" data-deu-id="${i.deu_id}" title="Registrar pago" aria-label="Registrar pago de ${escaparHtml(i.persona)}"><i class="fa-solid fa-hand-holding-dollar" aria-hidden="true"></i></button>`;
        } else if (!i.tiene_deuda && window.puedeGenerarDeudaEvento) {
            boton = `<button type="button" class="row-actions-button" data-action-inscripcion="generar-deuda" data-ins-id="${i.ins_id}" title="Generar deuda" aria-label="Generar deuda para ${escaparHtml(i.persona)}"><i class="fa-solid fa-file-circle-plus" aria-hidden="true"></i></button>`;
        }

        // La casilla vive dentro de la celda ID (la tabla siempre empieza por ID).
        const celdaId = window.puedeRegistrarPagoEvento
            ? `<label class="id-select">${i.pendiente ? `<input type="checkbox" data-deuda-checkbox="${i.deu_id}" aria-label="Seleccionar deuda de ${escaparHtml(i.persona)}" ${deudasSeleccionadas.has(Number(i.deu_id)) ? 'checked' : ''}>` : '<span class="id-select__hueco"></span>'}<span>${i.ins_id}</span></label>`
            : i.ins_id;

        const saldoTexto = i.tiene_deuda ? importe(i.deu_saldo) : '-';

        return `
            <tr>
                <td class="column-id">${celdaId}</td>
                <td class="category-name">${escaparHtml(i.persona)}</td>
                <td>${escaparHtml(i.ins_fecha || '-')}</td>
                <td class="column-money">${importe(i.ins_costo)}</td>
                <td class="column-money">${saldoTexto}</td>
                <td><span class="status-badge ${!i.tiene_deuda ? 'status-badge--inactive' : (i.pendiente ? 'status-badge--inactive' : 'status-badge--active')}">${escaparHtml(i.estado_texto)}</span></td>
                <td class="column-actions">${boton}</td>
            </tr>
        `;
    }).join('');

    actualizarBarraSeleccionPago();
    sincronizarCheckTodasInscripciones();
}

function renderizarPagosEvento(pagos) {
    if (totalPagosEvento) {
        totalPagosEvento.textContent = pagos.length === 1 ? 'Se encontró 1 pago.' : `Se encontraron ${pagos.length} pagos.`;
    }

    if (!tablaPagosEventoBody) return;

    if (pagos.length === 0) {
        tablaPagosEventoBody.innerHTML = '<tr><td colspan="6" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>Este evento no tiene pagos registrados.</span></td></tr>';
        return;
    }

    tablaPagosEventoBody.innerHTML = pagos.map((p) => `
        <tr>
            <td class="column-id">${p.pago_id}</td>
            <td class="category-name">${escaparHtml(p.persona)}</td>
            <td>${escaparHtml(p.fecha || '-')}</td>
            <td class="column-money">${importe(p.monto)}</td>
            <td>${escaparHtml(p.forma_pago || '-')}</td>
            <td>${escaparHtml(p.trabajador || '-')}</td>
        </tr>
    `).join('');
}

/*
|--------------------------------------------------------------------------
| Selección de deudas (checkboxes) para pagar varias a la vez
|--------------------------------------------------------------------------
*/

function controlarCambioCheckTodasInscripciones() {
    const idsPendientes = inscripcionesActuales.filter((i) => i.pendiente).map((i) => Number(i.deu_id));

    if (checkTodasInscripciones?.checked) {
        idsPendientes.forEach((id) => deudasSeleccionadas.add(id));
    } else {
        idsPendientes.forEach((id) => deudasSeleccionadas.delete(id));
    }

    renderizarInscripciones(inscripcionesActuales);
}

function sincronizarCheckTodasInscripciones() {
    if (!checkTodasInscripciones) return;

    const idsPendientes = inscripcionesActuales.filter((i) => i.pendiente).map((i) => Number(i.deu_id));
    const todasSeleccionadas = idsPendientes.length > 0 && idsPendientes.every((id) => deudasSeleccionadas.has(id));

    checkTodasInscripciones.checked = todasSeleccionadas;
    checkTodasInscripciones.indeterminate = !todasSeleccionadas && idsPendientes.some((id) => deudasSeleccionadas.has(id));
    checkTodasInscripciones.disabled = idsPendientes.length === 0;
}

function actualizarBarraSeleccionPago() {
    if (contadorSeleccionPagoEvento) contadorSeleccionPagoEvento.textContent = String(deudasSeleccionadas.size);
    if (btnRegistrarPagoSeleccionEvento) btnRegistrarPagoSeleccionEvento.disabled = deudasSeleccionadas.size === 0;
}

/*
|--------------------------------------------------------------------------
| Generar deuda
|--------------------------------------------------------------------------
*/

async function generarDeuda(insId, boton) {
    if (insId <= 0 || !eventoActual) return;

    if (boton) boton.disabled = true;

    try {
        const respuesta = await fetch(`${API_URL}?action=generar_deuda`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', Accept: 'application/json'},
            credentials: 'same-origin',
            body: JSON.stringify({ins_id: insId})
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'No se pudo generar la deuda.');

        await cargarInscripciones(eventoActual.ce_id);
        await cargarEventos();
    } catch (error) {
        console.error('Error al generar la deuda:', error);
        await cplAvisar({
            titulo: 'No se pudo generar la deuda',
            mensaje: error.message || 'No se pudo generar la deuda.',
            icono: 'fa-triangle-exclamation',
            variante: 'peligro',
        });
        if (boton) boton.disabled = false;
    }
}

/*
|--------------------------------------------------------------------------
| Catálogos (formas de pago, trabajadores)
|--------------------------------------------------------------------------
*/

async function asegurarCombosCargados() {
    if (combosCargados) return;

    try {
        const respuesta = await fetch(`${API_URL}?action=catalogos`, {
            headers: {Accept: 'application/json'},
            credentials: 'same-origin'
        });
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

/**
 * Abre el modal de pago con la lista de deudas (una por inscripción) a
 * cubrir: deuIds puede ser una sola (botón "pagar" de la fila) o varias
 * (botón "Registrar pago (N)" armado desde los checkboxes).
 */
async function abrirModalPago(deuIds) {
    const idsValidos = [...new Set((deuIds || []).map(Number))].filter(
        (id) => inscripcionesActuales.some((i) => Number(i.deu_id) === id && i.pendiente)
    );

    if (idsValidos.length === 0 || !modalPagoInscripcion) return;

    focoAntesModal = document.activeElement;
    await asegurarCombosCargados();

    formPagoInscripcion.reset();
    limpiarErroresPago();

    aplicacionesPagoActuales = idsValidos.map((id) => {
        const inscripcion = inscripcionesActuales.find((i) => Number(i.deu_id) === id);
        return {
            deu_id: id,
            saldo: Number(inscripcion.deu_saldo),
            persona: inscripcion.persona
        };
    });

    renderizarListaAplicacionesPago();

    modalPagoInscripcion.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => listaAplicacionesPagoEvento?.querySelector('input')?.focus(), 0);
}

function renderizarListaAplicacionesPago() {
    if (!listaAplicacionesPagoEvento) return;

    if (aplicacionesPagoActuales.length === 0) {
        listaAplicacionesPagoEvento.innerHTML = '<p class="maintenance-payment-list__empty">No hay inscripciones seleccionadas.</p>';
        actualizarTotalPago();
        return;
    }

    const nombreEvento = eventoActual ? eventoActual.ce_nombre : '';

    listaAplicacionesPagoEvento.innerHTML = aplicacionesPagoActuales.map((a) => `
        <div class="maintenance-payment-list__item">
            <div class="maintenance-payment-list__info">
                <strong>${escaparHtml(a.persona || '-')}</strong>
                <span>${escaparHtml(nombreEvento)} · Saldo: ${formatearMonto(a.saldo)}</span>
            </div>
            <div class="maintenance-payment-list__monto">
                <input type="number" min="0.01" max="${a.saldo}" step="0.01" value="${a.saldo}" data-aplicacion-monto="${a.deu_id}" aria-label="Monto a pagar para ${escaparHtml(a.persona || 'la inscripción')}">
            </div>
        </div>
    `).join('');

    listaAplicacionesPagoEvento.querySelectorAll('[data-aplicacion-monto]').forEach((input) => {
        input.addEventListener('input', actualizarTotalPago);
    });

    actualizarTotalPago();
}

function obtenerAplicacionesDesdeFormulario() {
    if (!listaAplicacionesPagoEvento) return [];

    return Array.from(listaAplicacionesPagoEvento.querySelectorAll('[data-aplicacion-monto]')).map((input) => ({
        deu_id: Number(input.dataset.aplicacionMonto),
        monto: Number(input.value || 0)
    }));
}

function actualizarTotalPago() {
    if (!pagoInscripcionTotalInfo) return;
    const total = obtenerAplicacionesDesdeFormulario().reduce((acumulado, a) => acumulado + a.monto, 0);
    pagoInscripcionTotalInfo.textContent = `Total a pagar: ${formatearMonto(total)}`;
}

function cerrarModalPago() {
    if (!modalPagoInscripcion) return;
    modalPagoInscripcion.hidden = true;
    aplicacionesPagoActuales = [];
    document.body.classList.remove('maintenance-modal-open');
    if (focoAntesModal instanceof HTMLElement) focoAntesModal.focus();
}

function cambiarEstadoBotonGuardarPago(guardando) {
    if (!btnGuardarPagoInscripcion) return;

    btnGuardarPagoInscripcion.disabled = guardando;

    // Texto fijo ("Aceptar"): el título del modal ya dice "Registrar pago".
    const texto = guardando ? 'Guardando...' : 'Aceptar';
    if (textoBtnGuardarPagoInscripcion) textoBtnGuardarPagoInscripcion.textContent = texto;
    btnGuardarPagoInscripcion.setAttribute('title', texto);
    if (iconoBtnGuardarPagoInscripcion) {
        iconoBtnGuardarPagoInscripcion.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

async function guardarPago(evento) {
    evento.preventDefault();
    limpiarErroresPago();

    const aplicaciones = obtenerAplicacionesDesdeFormulario();

    const payload = {
        aplicaciones,
        fp_codigo: pagoInscripcionFormaPago.value,
        tra_id: Number(pagoInscripcionTrabajador.value || 0)
    };

    let valido = true;

    if (aplicaciones.length === 0) {
        mostrarErrorPago(null, 'errorPagoInscripcionAplicaciones', 'Selecciona al menos una inscripción a pagar.');
        valido = false;
    } else if (aplicaciones.some((a) => a.monto <= 0)) {
        mostrarErrorPago(null, 'errorPagoInscripcionAplicaciones', 'Cada inscripción debe tener un monto mayor a cero.');
        valido = false;
    }
    if (payload.fp_codigo === '') {
        mostrarErrorPago(pagoInscripcionFormaPago, 'errorPagoInscripcionFormaPago', 'Selecciona la forma de pago.');
        valido = false;
    }
    if (!valido) {
        mostrarMensajeFormulario('Revisa los campos señalados.');
        return;
    }

    cambiarEstadoBotonGuardarPago(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=registrar_pago`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', Accept: 'application/json'},
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            if (resultado.errors) {
                if (resultado.errors.fp_codigo) mostrarErrorPago(pagoInscripcionFormaPago, 'errorPagoInscripcionFormaPago', resultado.errors.fp_codigo);

                const erroresAplicacion = Object.keys(resultado.errors)
                    .filter((clave) => clave === 'aplicaciones' || clave.startsWith('deuda_'))
                    .map((clave) => resultado.errors[clave]);

                if (erroresAplicacion.length > 0) {
                    mostrarErrorPago(null, 'errorPagoInscripcionAplicaciones', erroresAplicacion.join(' '));
                }
            }
            throw new Error(resultado.msg || 'No se pudo registrar el pago.');
        }

        deudasSeleccionadas.clear();
        cerrarModalPago();
        await cargarInscripciones(eventoActual.ce_id);
        await cargarEventos();
    } catch (error) {
        console.error('Error al registrar el pago:', error);
        mostrarMensajeFormulario(error.message || 'No se pudo registrar el pago.');
    } finally {
        cambiarEstadoBotonGuardarPago(false);
    }
}

function mostrarErrorPago(input, idError, mensaje) {
    input?.classList.add('is-invalid');
    const el = document.getElementById(idError);
    if (el) el.textContent = mensaje;
}

function limpiarErroresPago() {
    pagoInscripcionFormaPago?.classList.remove('is-invalid');
    ['errorPagoInscripcionFormaPago', 'errorPagoInscripcionAplicaciones'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.textContent = '';
    });
    if (mensajeFormularioPagoInscripcion) {
        mensajeFormularioPagoInscripcion.textContent = '';
        mensajeFormularioPagoInscripcion.hidden = true;
    }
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
})();
