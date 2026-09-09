'use strict';

/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let listadoTickets = [];
let filtradosTickets = [];
let paginaActualTickets = 1;
let registrosPorPaginaTickets = 'todos';

let elementoConFocoAntesDelModal = null;
let idAEliminarTickets = null;
let idAGestionarTickets = null;

const API_URL = `${window.basePath}/api/tickets.php`;

const PERMISOS_TICKETS = window.__PERMISOS_TICKETS || {
    view: true, accept: false, observe: false, reject: false, derive: false, delete: false
};

// Mismo criterio que MESA_ESTADO_BADGE en mesa_partes.js: el estado "en
// curso hacia otra área" (Derivado) se trata como positivo, igual que
// Aceptado; Pendiente/Observado en ámbar (todavía requieren acción);
// Rechazado en rojo.
const TICKET_ESTADO_BADGE = {
    Pendiente: 'status-badge--info',
    Aceptado: 'status-badge--active',
    Observado: 'status-badge--info',
    Derivado: 'status-badge--active',
    Rechazado: 'status-badge--inactive',
};

const TICKET_ACCION_TEXTOS = {
    aceptar: { titulo: 'Aceptar ticket', descripcion: 'El ticket pasará al estado Aceptado.', boton: 'Aceptar' },
    observar: { titulo: 'Observar ticket', descripcion: 'El ticket pasará al estado Observado.', boton: 'Guardar observación' },
    rechazar: { titulo: 'Rechazar ticket', descripcion: 'El ticket pasará al estado Rechazado.', boton: 'Rechazar' },
    derivar: { titulo: 'Derivar ticket', descripcion: 'El ticket pasará al estado Derivado.', boton: 'Derivar' },
};

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const ticketsSearchInput = document.getElementById('ticketsSearch');
const ticketsEstadoSelect = document.getElementById('ticketsFiltroEstado');
const ticketsCategoriaSelect = document.getElementById('ticketsFiltroCategoria');
const btnLimpiarFiltrosTickets = document.getElementById('btnLimpiarFiltrosTickets');

const totalTicketsEl = document.getElementById('totalTickets');
const resumenTicketsEl = document.getElementById('resumenTickets');
const tablaTicketsBody = document.getElementById('tablaTicketsBody');

const registrosPorPaginaTicketsSelect = document.getElementById('registrosPorPaginaTickets');
const registrosPorPaginaTicketsInferiorSelect = document.getElementById('registrosPorPaginaTicketsInferior');
const paginacionTicketsSuperior = document.getElementById('paginacionTicketsSuperior');
const paginacionTicketsInferior = document.getElementById('paginacionTicketsInferior');

const statTotalTickets = document.getElementById('ticketsStatTotal');
const statPendientesTickets = document.getElementById('ticketsStatPendientes');
const statAceptadosTickets = document.getElementById('ticketsStatAceptados');
const statObservadosTickets = document.getElementById('ticketsStatObservados');
const statDerivadosTickets = document.getElementById('ticketsStatDerivados');
const statRechazadosTickets = document.getElementById('ticketsStatRechazados');

const modalVerTickets = document.getElementById('modalVerTicket');
const modalGestionarTickets = document.getElementById('modalGestionarTicket');
const modalEliminarTickets = document.getElementById('modalEliminarTicket');

/*
|--------------------------------------------------------------------------
| Iniciar
|--------------------------------------------------------------------------
*/

iniciarTickets();

async function iniciarTickets() {
    configurarEventosTickets();
    await cargarTickets();
}

/*
|--------------------------------------------------------------------------
| Configurar eventos
|--------------------------------------------------------------------------
*/

function configurarEventosTickets() {
    document.addEventListener('click', controlarClickPaginacionTickets);
    document.addEventListener('click', controlarClickDocumentoTickets);

    ticketsSearchInput?.addEventListener('input', () => {
        paginaActualTickets = 1;
        aplicarFiltrosTickets();
    });

    ticketsEstadoSelect?.addEventListener('change', () => {
        paginaActualTickets = 1;
        sincronizarTarjetaActivaTickets(ticketsEstadoSelect.value);
        aplicarFiltrosTickets();
    });

    ticketsCategoriaSelect?.addEventListener('change', () => {
        paginaActualTickets = 1;
        aplicarFiltrosTickets();
    });

    btnLimpiarFiltrosTickets?.addEventListener('click', limpiarFiltrosTickets);

    registrosPorPaginaTicketsSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaTickets);
    registrosPorPaginaTicketsInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaTickets);

    // Las tarjetas son un atajo visual sobre el mismo filtro que el select
    // "Estado" — fijan su valor y disparan 'change' para que el combo
    // (custom-select.js) se sincronice también.
    document.querySelectorAll('.ticket-stat-card').forEach((card) => {
        card.addEventListener('click', () => {
            if (!ticketsEstadoSelect) return;
            ticketsEstadoSelect.value = card.dataset.estado || '';
            ticketsEstadoSelect.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });

    document.getElementById('btnCerrarModalVerTicket')?.addEventListener('click', cerrarModalVerTickets);
    document.getElementById('btnCerrarVerTicket')?.addEventListener('click', cerrarModalVerTickets);
    modalVerTickets?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="ver-ticket"]')) cerrarModalVerTickets();
    });

    document.getElementById('btnCerrarModalGestionarTicket')?.addEventListener('click', () => cerrarModalGestionarTickets());
    document.getElementById('btnCancelarGestionarTicket')?.addEventListener('click', () => cerrarModalGestionarTickets());
    modalGestionarTickets?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="gestionar-ticket"]')) cerrarModalGestionarTickets();
    });
    document.getElementById('btnConfirmarGestionarTicket')?.addEventListener('click', ejecutarGestionTickets);

    document.getElementById('btnCerrarModalEliminarTicket')?.addEventListener('click', () => cerrarModalEliminarTickets());
    document.getElementById('btnCancelarEliminarTicket')?.addEventListener('click', () => cerrarModalEliminarTickets());
    modalEliminarTickets?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="eliminar-ticket"]')) cerrarModalEliminarTickets();
    });
    document.getElementById('btnConfirmarEliminarTicket')?.addEventListener('click', ejecutarEliminacionTickets);

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') return;
        if (modalEliminarTickets && !modalEliminarTickets.hidden) { cerrarModalEliminarTickets(); return; }
        if (modalGestionarTickets && !modalGestionarTickets.hidden) { cerrarModalGestionarTickets(); return; }
        if (modalVerTickets && !modalVerTickets.hidden) cerrarModalVerTickets();
    });
}

function sincronizarTarjetaActivaTickets(estado) {
    document.querySelectorAll('.ticket-stat-card').forEach((card) => {
        card.classList.toggle('is-active', (card.dataset.estado || '') === estado);
    });
}

/*
|--------------------------------------------------------------------------
| Consultar tickets
|--------------------------------------------------------------------------
*/

async function cargarTickets() {
    mostrarEstadoCargaTickets();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar`, {
            headers: { Accept: 'application/json' }, credentials: 'same-origin'
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los tickets.');
        }

        listadoTickets = Array.isArray(resultado.data) ? resultado.data : [];

        const stats = resultado.stats || {};
        if (statTotalTickets) statTotalTickets.textContent = stats.total ?? listadoTickets.length;
        if (statPendientesTickets) statPendientesTickets.textContent = stats.pendientes ?? 0;
        if (statAceptadosTickets) statAceptadosTickets.textContent = stats.aceptados ?? 0;
        if (statObservadosTickets) statObservadosTickets.textContent = stats.observados ?? 0;
        if (statDerivadosTickets) statDerivadosTickets.textContent = stats.derivados ?? 0;
        if (statRechazadosTickets) statRechazadosTickets.textContent = stats.rechazados ?? 0;

        aplicarFiltrosTickets();
    } catch (error) {
        console.error('Error al cargar tickets:', error);
        mostrarEstadoErrorTickets(error.message || 'No se pudieron cargar los tickets.');
    }
}

/*
|--------------------------------------------------------------------------
| Filtrar
|--------------------------------------------------------------------------
*/

function aplicarFiltrosTickets() {
    const textoBusqueda = normalizarTexto(ticketsSearchInput?.value ?? '');
    const estado = ticketsEstadoSelect?.value ?? '';
    const categoria = ticketsCategoriaSelect?.value ?? '';

    filtradosTickets = listadoTickets.filter((item) => {
        const coincideEstado = estado === '' || item.estado === estado;
        const coincideCategoria = categoria === '' || item.categoria === categoria;

        const coincideBusqueda = textoBusqueda === '' || normalizarTexto([
            item.id, item.codigo, item.solicitante, item.categoria, item.asunto, item.estado,
        ].join(' ')).includes(textoBusqueda);

        return coincideEstado && coincideCategoria && coincideBusqueda;
    });

    const totalPaginas = obtenerTotalPaginasTickets();
    if (paginaActualTickets > totalPaginas) paginaActualTickets = Math.max(totalPaginas, 1);

    renderizarPaginaTickets();
}

function limpiarFiltrosTickets() {
    if (ticketsSearchInput) ticketsSearchInput.value = '';
    if (ticketsEstadoSelect) ticketsEstadoSelect.value = '';
    if (ticketsCategoriaSelect) ticketsCategoriaSelect.value = '';

    sincronizarTarjetaActivaTickets('');
    paginaActualTickets = 1;
    aplicarFiltrosTickets();
}

/*
|--------------------------------------------------------------------------
| Paginación (mismo motor reutilizado en categorias.js / mesa_partes.js)
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaTickets(evento) {
    const valor = String(evento?.target?.value ?? registrosPorPaginaTicketsSelect?.value ?? 'todos');

    registrosPorPaginaTickets = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaTicketsSelect) registrosPorPaginaTicketsSelect.value = valor;
    if (registrosPorPaginaTicketsInferiorSelect) registrosPorPaginaTicketsInferiorSelect.value = valor;

    paginaActualTickets = 1;
    renderizarPaginaTickets();
}

function renderizarPaginaTickets() {
    const totalResultados = filtradosTickets.length;
    const totalPaginas = obtenerTotalPaginasTickets();

    if (paginaActualTickets > totalPaginas) paginaActualTickets = Math.max(totalPaginas, 1);

    let registrosPagina = filtradosTickets;
    if (registrosPorPaginaTickets !== 'todos') {
        const limite = Number(registrosPorPaginaTickets);
        const inicio = (paginaActualTickets - 1) * limite;
        registrosPagina = filtradosTickets.slice(inicio, inicio + limite);
    }

    renderizarTablaTickets(registrosPagina);
    actualizarContadoresPaginadosTickets(totalResultados, listadoTickets.length);
    renderizarPaginacionTickets(totalPaginas);
}

function obtenerTotalPaginasTickets() {
    if (registrosPorPaginaTickets === 'todos') return 1;
    const limite = Number(registrosPorPaginaTickets);
    if (limite <= 0) return 1;
    return Math.max(1, Math.ceil(filtradosTickets.length / limite));
}

function cambiarPaginaTickets(pagina) {
    const totalPaginas = obtenerTotalPaginasTickets();
    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualTickets) return;

    paginaActualTickets = pagina;
    renderizarPaginaTickets();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionTickets(totalPaginas) {
    const html = crearControlesPaginacionTickets(totalPaginas);
    [paginacionTicketsSuperior, paginacionTicketsInferior].forEach((contenedor) => {
        if (contenedor) contenedor.innerHTML = html;
    });
}

function crearControlesPaginacionTickets(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesTickets(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return `<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>`;
        }
        const activa = Number(pagina) === paginaActualTickets;
        return `
            <button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}>
                ${pagina}
            </button>
        `;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualTickets - 1}"
            aria-label="Página anterior" title="Página anterior" ${paginaActualTickets <= 1 ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>
        ${botones}
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualTickets + 1}"
            aria-label="Página siguiente" title="Página siguiente" ${paginaActualTickets >= paginasDisponibles ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
    `;
}

function obtenerPaginasVisiblesTickets(totalPaginas) {
    if (totalPaginas <= 5) return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    if (paginaActualTickets <= 3) return [1, 2, 3, '...', totalPaginas];
    if (paginaActualTickets >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    return [1, '...', paginaActualTickets, '...', totalPaginas];
}

function controlarClickPaginacionTickets(evento) {
    const boton = evento.target.closest('[data-pagination-page]');
    if (!boton || boton.disabled) return;
    cambiarPaginaTickets(Number(boton.dataset.paginationPage));
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function renderizarTablaTickets(registros) {
    if (!tablaTicketsBody) return;

    if (registros.length === 0) {
        tablaTicketsBody.innerHTML = `
            <tr>
                <td colspan="8" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>Sin tickets que coincidan con los filtros.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaTicketsBody.innerHTML = registros.map((item) => crearFilaTickets(item)).join('');
}

function crearFilaTickets(item) {
    const estado = item.estado || 'Pendiente';
    const badge = TICKET_ESTADO_BADGE[estado] || 'status-badge--neutral';
    const fecha = formatearFechaTickets(item.fecha);

    const acciones = [
        `<button type="button" class="row-actions-button" data-action="ver" data-id="${item.id}" title="Ver detalle" aria-label="Ver detalle del ticket ${item.id}"><i class="fa-regular fa-eye" aria-hidden="true"></i></button>`,
    ];

    if (PERMISOS_TICKETS.accept) {
        acciones.push(`<button type="button" class="row-actions-button row-actions-button--activate" data-action="aceptar" data-id="${item.id}" title="Aceptar" aria-label="Aceptar ticket ${item.id}"><i class="fa-solid fa-check" aria-hidden="true"></i></button>`);
    }
    if (PERMISOS_TICKETS.observe) {
        acciones.push(`<button type="button" class="row-actions-button" data-action="observar" data-id="${item.id}" title="Observar" aria-label="Observar ticket ${item.id}"><i class="fa-solid fa-comment-dots" aria-hidden="true"></i></button>`);
    }
    if (PERMISOS_TICKETS.reject) {
        acciones.push(`<button type="button" class="row-actions-button row-actions-button--deactivate" data-action="rechazar" data-id="${item.id}" title="Rechazar" aria-label="Rechazar ticket ${item.id}"><i class="fa-solid fa-ban" aria-hidden="true"></i></button>`);
    }
    if (PERMISOS_TICKETS.derive) {
        acciones.push(`<button type="button" class="row-actions-button" data-action="derivar" data-id="${item.id}" title="Derivar" aria-label="Derivar ticket ${item.id}"><i class="fa-solid fa-share" aria-hidden="true"></i></button>`);
    }
    if (PERMISOS_TICKETS.delete) {
        acciones.push(`<button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${item.id}" title="Eliminar" aria-label="Eliminar ticket ${item.id}"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>`);
    }

    return `
        <tr data-id="${item.id}">
            <td>${item.id}</td>
            <td><strong>${escaparHtml(item.codigo) || '—'}</strong></td>
            <td>${escaparHtml(item.solicitante) || '—'}</td>
            <td><span class="status-badge status-badge--neutral">${escaparHtml(item.categoria) || 'Sin categoría'}</span></td>
            <td class="ticket-asunto-cell"><span title="${escaparHtml(item.asunto)}">${escaparHtml(item.asunto) || '—'}</span></td>
            <td><span class="status-badge ${badge}">${escaparHtml(estado)}</span></td>
            <td>${fecha}</td>
            <td>
                <div class="row-actions row-actions--inline">${acciones.join('')}</div>
            </td>
        </tr>
    `;
}

function formatearFechaTickets(iso) {
    if (!iso) return '—';
    const fecha = new Date(iso.replace(' ', 'T'));
    // Formato numérico dd/mm/aaaa — ver mesa_partes.js:formatearFechaMesa
    // para el detalle del bug (wrap a 2 líneas con el formato 'short').
    return isNaN(fecha) ? '—' : fecha.toLocaleDateString('es-PE', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

/*
|--------------------------------------------------------------------------
| Delegación de clics (fila, paginación, tarjetas de indicadores)
|--------------------------------------------------------------------------
*/

function controlarClickDocumentoTickets(evento) {
    const elementoAccion = evento.target.closest('[data-action]');
    if (!elementoAccion) return;

    const accion = elementoAccion.dataset.action;
    const id = Number(elementoAccion.dataset.id);

    if (accion === 'ver') {
        abrirModalVerTickets(id);
        return;
    }
    if (['aceptar', 'observar', 'rechazar', 'derivar'].includes(accion)) {
        abrirModalGestionarTickets(accion, id);
        return;
    }
    if (accion === 'eliminar') {
        abrirModalEliminarTickets(id);
    }
}

/*
|--------------------------------------------------------------------------
| Modal "Ver detalle" (solo lectura)
|--------------------------------------------------------------------------
*/

function abrirModalVerTickets(id) {
    const item = listadoTickets.find((row) => Number(row.id) === id);
    if (!item || !modalVerTickets) return;

    elementoConFocoAntesDelModal = document.activeElement;

    const set = (elId, valor) => {
        const el = document.getElementById(elId);
        if (el) el.textContent = valor || '—';
    };

    set('verTicketId', item.id);
    set('verTicketCodigo', item.codigo);
    set('verTicketSolicitante', item.solicitante);
    set('verTicketCategoria', item.categoria);
    set('verTicketAsunto', item.asunto);
    set('verTicketEstado', item.estado);
    set('verTicketFecha', formatearFechaTickets(item.fecha));
    set('verTicketObservacion', item.observacion);
    set('verTicketAreaDestino', item.area_destino);
    set('verTicketDescripcion', item.descripcion || 'Sin descripción.');

    const filaArchivo = document.getElementById('verTicketArchivoFila');
    const enlaceArchivo = document.getElementById('verTicketArchivo');
    if (filaArchivo && enlaceArchivo) {
        if (item.archivo) {
            enlaceArchivo.href = `${window.basePath}/${item.archivo}`.replace(/([^:])\/{2,}/g, '$1/');
            filaArchivo.hidden = false;
        } else {
            filaArchivo.hidden = true;
        }
    }

    modalVerTickets.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => document.getElementById('btnCerrarModalVerTicket')?.focus(), 0);
}

function cerrarModalVerTickets() {
    if (!modalVerTickets) return;

    modalVerTickets.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (elementoConFocoAntesDelModal instanceof HTMLElement && document.body.contains(elementoConFocoAntesDelModal)) {
        elementoConFocoAntesDelModal.focus();
    }
    elementoConFocoAntesDelModal = null;
}

/*
|--------------------------------------------------------------------------
| Modal "Gestionar" (aceptar/observar/rechazar/derivar, unificados)
|--------------------------------------------------------------------------
*/

function abrirModalGestionarTickets(accion, id) {
    if (!modalGestionarTickets) return;

    elementoConFocoAntesDelModal = document.activeElement;

    idAGestionarTickets = { accion, id };

    const textos = TICKET_ACCION_TEXTOS[accion] || { titulo: 'Gestionar ticket', descripcion: '', boton: 'Confirmar' };

    document.getElementById('tituloModalGestionarTicket').textContent = textos.titulo;
    document.getElementById('descripcionModalGestionarTicket').textContent = textos.descripcion;
    document.getElementById('textoBtnConfirmarGestionarTicket').textContent = textos.boton;

    const campoObservacion = document.getElementById('gestionarTicketObservacion');
    if (campoObservacion) campoObservacion.value = '';

    const campoAreaDestinoSelect = document.getElementById('gestionarTicketAreaDestino');
    if (campoAreaDestinoSelect) campoAreaDestinoSelect.value = '';

    const campoAreaDestino = document.getElementById('campoAreaDestinoTicket');
    if (campoAreaDestino) campoAreaDestino.hidden = accion !== 'derivar';

    limpiarMensajeGestionarTickets();

    modalGestionarTickets.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => campoObservacion?.focus(), 0);
}

function cerrarModalGestionarTickets(forzarCierre = false) {
    const boton = document.getElementById('btnConfirmarGestionarTicket');
    if (boton?.disabled && !forzarCierre) return;
    if (!modalGestionarTickets) return;

    modalGestionarTickets.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeGestionarTickets();
    idAGestionarTickets = null;

    if (elementoConFocoAntesDelModal instanceof HTMLElement && document.body.contains(elementoConFocoAntesDelModal)) {
        elementoConFocoAntesDelModal.focus();
    }
    elementoConFocoAntesDelModal = null;
}

async function ejecutarGestionTickets() {
    if (!idAGestionarTickets) return;

    const observacion = document.getElementById('gestionarTicketObservacion')?.value.trim() ?? '';
    const areaDestino = document.getElementById('gestionarTicketAreaDestino')?.value ?? '';

    if (idAGestionarTickets.accion === 'derivar' && areaDestino === '') {
        mostrarMensajeGestionarTickets('Selecciona un área destino.');
        return;
    }

    limpiarMensajeGestionarTickets();
    cambiarEstadoBotonGestionarTickets(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=gestionar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({
                tic_id: idAGestionarTickets.id,
                accion: idAGestionarTickets.accion,
                observacion,
                area_destino: areaDestino,
            })
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo actualizar el ticket.');
        }

        cerrarModalGestionarTickets(true);
        await cargarTickets();
    } catch (error) {
        console.error('Error al gestionar el ticket:', error);
        mostrarMensajeGestionarTickets(error.message || 'No se pudo actualizar el ticket.');
    } finally {
        cambiarEstadoBotonGestionarTickets(false);
    }
}

function mostrarMensajeGestionarTickets(mensaje) {
    const el = document.getElementById('mensajeGestionarTicket');
    if (!el) return;
    el.textContent = mensaje;
    el.hidden = false;
}

function limpiarMensajeGestionarTickets() {
    const el = document.getElementById('mensajeGestionarTicket');
    if (!el) return;
    el.textContent = '';
    el.hidden = true;
}

function cambiarEstadoBotonGestionarTickets(procesando) {
    const boton = document.getElementById('btnConfirmarGestionarTicket');
    if (!boton) return;
    boton.disabled = procesando;
}

/*
|--------------------------------------------------------------------------
| Modal "Eliminar"
|--------------------------------------------------------------------------
*/

function abrirModalEliminarTickets(id) {
    if (!modalEliminarTickets) return;

    const item = listadoTickets.find((row) => Number(row.id) === id);

    elementoConFocoAntesDelModal = document.activeElement;
    idAEliminarTickets = id;

    const descripcion = document.getElementById('descripcionModalEliminarTicket');
    if (descripcion) {
        descripcion.textContent = item
            ? `¿Deseas eliminar permanentemente el ticket "${item.codigo || 'sin código'}" (ID: ${id})?`
            : `¿Deseas eliminar permanentemente el ticket ID: ${id}?`;
    }

    limpiarMensajeEliminarTickets();

    modalEliminarTickets.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => document.getElementById('btnConfirmarEliminarTicket')?.focus(), 0);
}

function cerrarModalEliminarTickets(forzarCierre = false) {
    const boton = document.getElementById('btnConfirmarEliminarTicket');
    if (boton?.disabled && !forzarCierre) return;
    if (!modalEliminarTickets) return;

    modalEliminarTickets.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEliminarTickets();
    idAEliminarTickets = null;

    if (elementoConFocoAntesDelModal instanceof HTMLElement && document.body.contains(elementoConFocoAntesDelModal)) {
        elementoConFocoAntesDelModal.focus();
    }
    elementoConFocoAntesDelModal = null;
}

async function ejecutarEliminacionTickets() {
    if (!idAEliminarTickets) return;

    limpiarMensajeEliminarTickets();
    cambiarEstadoBotonEliminarTickets(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=eliminar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ tic_id: idAEliminarTickets })
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar el ticket.');
        }

        cerrarModalEliminarTickets(true);
        await cargarTickets();
    } catch (error) {
        console.error('Error al eliminar el ticket:', error);
        mostrarMensajeEliminarTickets(error.message || 'No se pudo eliminar el ticket.');
    } finally {
        cambiarEstadoBotonEliminarTickets(false);
    }
}

function mostrarMensajeEliminarTickets(mensaje) {
    const el = document.getElementById('mensajeEliminarTicket');
    if (!el) return;
    el.textContent = mensaje;
    el.hidden = false;
}

function limpiarMensajeEliminarTickets() {
    const el = document.getElementById('mensajeEliminarTicket');
    if (!el) return;
    el.textContent = '';
    el.hidden = true;
}

function cambiarEstadoBotonEliminarTickets(procesando) {
    const boton = document.getElementById('btnConfirmarEliminarTicket');
    if (!boton) return;
    boton.disabled = procesando;
}

/*
|--------------------------------------------------------------------------
| Estados visuales
|--------------------------------------------------------------------------
*/

function mostrarEstadoCargaTickets() {
    if (tablaTicketsBody) {
        tablaTicketsBody.innerHTML = `
            <tr>
                <td colspan="8" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando tickets...</span>
                </td>
            </tr>
        `;
    }
    if (totalTicketsEl) totalTicketsEl.textContent = 'Consultando tickets...';
    if (resumenTicketsEl) resumenTicketsEl.textContent = 'Cargando registros...';
}

function mostrarEstadoErrorTickets(mensaje) {
    if (tablaTicketsBody) {
        tablaTicketsBody.innerHTML = `
            <tr>
                <td colspan="8" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }
    if (totalTicketsEl) totalTicketsEl.textContent = 'No se pudieron consultar los tickets.';
    if (resumenTicketsEl) resumenTicketsEl.textContent = 'No hay información disponible.';
}

function actualizarContadoresPaginadosTickets(cantidadFiltrada, cantidadTotal) {
    if (totalTicketsEl) {
        totalTicketsEl.textContent = cantidadFiltrada === 1
            ? 'Se encontró 1 ticket.'
            : `Se encontraron ${cantidadFiltrada} tickets.`;
    }

    if (!resumenTicketsEl) return;

    if (cantidadFiltrada === 0) {
        resumenTicketsEl.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaTickets === 'todos') {
        resumenTicketsEl.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaTickets);
    const inicio = (paginaActualTickets - 1) * limite + 1;
    const fin = Math.min(paginaActualTickets * limite, cantidadFiltrada);

    resumenTicketsEl.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/

function normalizarTexto(valor) {
    return String(valor ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim()
        .toLowerCase();
}

function escaparHtml(valor) {
    return String(valor ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}
