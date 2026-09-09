'use strict';

/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let listadoPublicaciones = [];
let filtradasPublicaciones = [];
let paginaActualPub = 1;
let registrosPorPaginaPub = 'todos';
const idsSeleccionadosPub = new Set();

let elementoConFocoAntesDelModal = null;
let idsAEliminarPub = [];
let idsACambiarEstadoPub = [];

const API_URL = `${window.basePath}/api/publicaciones.php`;
const TC_API_URL = `${window.basePath}/api/tipo_contenido.php`;

const PERMISOS_PUB = window.__PERMISOS_PUBLICACIONES || {
    view: true, create: false, edit: false, duplicate: false, changeStatus: false, delete: false
};

/*
|--------------------------------------------------------------------------
| Tipos de contenido (íconos + clase de color por nombre)
|--------------------------------------------------------------------------
*/

const PUB_TIPO_ICONOS = {
    'Noticias': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>',
    'Comunicados': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
    'Eventos': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>',
    'Boletines': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/></svg>',
    'Convenios': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>',
    'Reconocimiento': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>',
    'Historia': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
    'Mision Vision Valores': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/></svg>',
    'Consejo Directivo': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857"/></svg>',
    'Galeria de Decanos': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16"/></svg>',
    'Organigrama': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="5" rx="1"/></svg>',
    'Pronunciamientos': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>',
    'Videos': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.723v6.554a1 1 0 01-1.447.894L15 14M3 8a2 2 0 012-2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8z"/></svg>',
    'Opinión': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8-1.5 0-2.9-.3-4.1-.9L3 20l1.1-3.3C3.4 15.5 3 13.8 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>',
    'Simbología Institucional': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 2l8 4v6c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6l8-4z"/></svg>',
    'Tribunal de honor': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18M5 7l-3 6a4 4 0 008 0l-3-6m14 0l-3 6a4 4 0 008 0l-3-6M5 7h14"/></svg>',
};

const PUB_TIPO_CLASE = {
    'Noticias': 'noticia', 'Comunicados': 'comunicado', 'Eventos': 'evento',
    'Boletines': 'boletin', 'Convenios': 'convenio',
    'Reconocimiento': 'reconocimiento', 'Historia': 'historia',
    'Mision Vision Valores': 'mision', 'Consejo Directivo': 'junta',
    'Galeria de Decanos': 'galeria', 'Organigrama': 'organigrama',
    'Pronunciamientos': 'pronunciamiento', 'Videos': 'video',
    'Opinión': 'opinion', 'Simbología Institucional': 'simbologia',
    'Tribunal de honor': 'tribunal',
};

const PUB_ESTADO_ICONOS = {
    publicado: '<i class="fa-solid fa-circle-check" aria-hidden="true"></i>',
    borrador: '<i class="fa-solid fa-pen" aria-hidden="true"></i>',
    programado: '<i class="fa-regular fa-clock" aria-hidden="true"></i>',
};
const PUB_ESTADO_LABELS = { publicado: 'Publicado', borrador: 'Borrador', programado: 'Programado' };
const PUB_ESTADO_BADGE = { publicado: 'status-badge--active', borrador: 'status-badge--neutral', programado: 'status-badge--info' };

const PUB_ORDEN_OPCIONES = {
    'fecha-desc': (a, b) => new Date(b.fechaOrden) - new Date(a.fechaOrden),
    'fecha-asc': (a, b) => new Date(a.fechaOrden) - new Date(b.fechaOrden),
    'titulo-asc': (a, b) => a.pub_titulo.localeCompare(b.pub_titulo, 'es'),
    'titulo-desc': (a, b) => b.pub_titulo.localeCompare(a.pub_titulo, 'es'),
    'vistas-desc': (a, b) => (b.pub_vistas || 0) - (a.pub_vistas || 0),
};

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const pubSearchInput = document.getElementById('pubSearch');
const pubFiltroTipoSelect = document.getElementById('pubFiltroTipo');
const pubFiltroEstadoSelect = document.getElementById('pubFiltroEstado');
const pubOrdenSelect = document.getElementById('pubOrden');
const btnLimpiarFiltrosPub = document.getElementById('btnLimpiarFiltrosPub');

const pubSelBar = document.getElementById('pubSelBar');
const pubSelCount = document.getElementById('pubSelCount');
const pubBtnCambiarEstadoSel = document.getElementById('btnCambiarEstadoSel');
const pubBtnEliminarSel = document.getElementById('btnEliminarSel');

const totalPublicaciones = document.getElementById('totalPublicaciones');
const resumenPublicaciones = document.getElementById('resumenPublicaciones');
const tablaPublicacionesBody = document.getElementById('tablaPublicacionesBody');

const registrosPorPaginaPubSelect = document.getElementById('registrosPorPaginaPublicaciones');
const registrosPorPaginaPubInferiorSelect = document.getElementById('registrosPorPaginaPublicacionesInferior');
const paginacionPubSuperior = document.getElementById('paginacionPublicacionesSuperior');
const paginacionPubInferior = document.getElementById('paginacionPublicacionesInferior');

const modalEliminarPub = document.getElementById('modalEliminarPublicacion');
const descripcionModalEliminarPub = document.getElementById('descripcionModalEliminarPublicacion');
const mensajeEliminarPub = document.getElementById('mensajeEliminarPublicacion');
const btnConfirmarEliminarPub = document.getElementById('btnConfirmarEliminarPublicacion');
const textoBtnConfirmarEliminarPub = document.getElementById('textoBtnConfirmarEliminarPublicacion');

const modalEstadoPub = document.getElementById('modalEstadoPublicacion');
const descripcionModalEstadoPub = document.getElementById('descripcionModalEstadoPublicacion');
const selectNuevoEstadoPub = document.getElementById('selectNuevoEstadoPublicacion');
const mensajeEstadoPub = document.getElementById('mensajeEstadoPublicacion');
const btnConfirmarEstadoPub = document.getElementById('btnConfirmarEstadoPublicacion');
const textoBtnConfirmarEstadoPub = document.getElementById('textoBtnConfirmarEstadoPublicacion');

/*
|--------------------------------------------------------------------------
| Iniciar
|--------------------------------------------------------------------------
*/

iniciarPublicaciones();

async function iniciarPublicaciones() {
    configurarEventosPub();
    await Promise.all([cargarPublicaciones(), cargarTiposFiltro()]);
}

/*
|--------------------------------------------------------------------------
| Configurar eventos
|--------------------------------------------------------------------------
*/

function configurarEventosPub() {
    document.addEventListener('click', controlarClickPaginacionPub);
    document.addEventListener('click', controlarClickDocumentoPub);

    pubSearchInput?.addEventListener('input', () => {
        paginaActualPub = 1;
        aplicarFiltrosPub();
    });
    pubFiltroTipoSelect?.addEventListener('change', () => {
        paginaActualPub = 1;
        aplicarFiltrosPub();
    });
    pubFiltroEstadoSelect?.addEventListener('change', () => {
        paginaActualPub = 1;
        aplicarFiltrosPub();
    });
    pubOrdenSelect?.addEventListener('change', () => aplicarFiltrosPub());

    btnLimpiarFiltrosPub?.addEventListener('click', limpiarFiltrosPub);

    registrosPorPaginaPubSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaPub);
    registrosPorPaginaPubInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaPub);

    pubBtnEliminarSel?.addEventListener('click', prepararEliminacionSeleccionPub);
    pubBtnCambiarEstadoSel?.addEventListener('click', prepararCambioEstadoSeleccionPub);

    document.getElementById('btnCerrarModalEliminarPublicacion')?.addEventListener('click', () => cerrarModalEliminarPub());
    document.getElementById('btnCancelarEliminarPublicacion')?.addEventListener('click', () => cerrarModalEliminarPub());
    modalEliminarPub?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="eliminar-publicacion"]')) cerrarModalEliminarPub();
    });
    btnConfirmarEliminarPub?.addEventListener('click', ejecutarEliminacionPub);

    document.getElementById('btnCerrarModalEstadoPublicacion')?.addEventListener('click', () => cerrarModalEstadoPub());
    document.getElementById('btnCancelarEstadoPublicacion')?.addEventListener('click', () => cerrarModalEstadoPub());
    modalEstadoPub?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="estado-publicacion"]')) cerrarModalEstadoPub();
    });
    btnConfirmarEstadoPub?.addEventListener('click', ejecutarCambioEstadoPub);

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') return;
        if (modalEliminarPub && !modalEliminarPub.hidden) { cerrarModalEliminarPub(); return; }
        if (modalEstadoPub && !modalEstadoPub.hidden) cerrarModalEstadoPub();
    });
}

/*
|--------------------------------------------------------------------------
| Consultar publicaciones y tipos de contenido
|--------------------------------------------------------------------------
*/

async function cargarPublicaciones() {
    mostrarEstadoCargaPub();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar`, {
            headers: { Accept: 'application/json' }, credentials: 'same-origin'
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar las publicaciones.');
        }

        listadoPublicaciones = (Array.isArray(resultado.data) ? resultado.data : []).map((p) => ({
            ...p,
            fechaOrden: p.pub_fecha_pub || p.pub_created_at || 0,
        }));

        aplicarFiltrosPub();
    } catch (error) {
        console.error('Error al cargar publicaciones:', error);
        mostrarEstadoErrorPub(error.message || 'No se pudieron cargar las publicaciones.');
    }
}

async function cargarTiposFiltro() {
    if (!pubFiltroTipoSelect) return;

    try {
        const respuesta = await fetch(`${TC_API_URL}?action=listar`, {
            headers: { Accept: 'application/json' }, credentials: 'same-origin'
        });
        const resultado = await respuesta.json();
        if (!resultado.ok || !Array.isArray(resultado.data)) return;

        resultado.data.forEach((tipo) => {
            const option = document.createElement('option');
            option.value = tipo.tc_nombre;
            option.textContent = tipo.tc_nombre;
            pubFiltroTipoSelect.appendChild(option);
        });
    } catch (error) {
        console.error('Error al cargar tipos de contenido:', error);
    }
}

/*
|--------------------------------------------------------------------------
| Filtrar y ordenar
|--------------------------------------------------------------------------
*/

function aplicarFiltrosPub() {
    const textoBusqueda = normalizarTexto(pubSearchInput?.value ?? '');
    const tipoSeleccionado = String(pubFiltroTipoSelect?.value ?? '');
    const estadoSeleccionado = String(pubFiltroEstadoSelect?.value ?? '');
    const orden = String(pubOrdenSelect?.value ?? 'fecha-desc');

    filtradasPublicaciones = listadoPublicaciones.filter((p) => {
        const coincideBusqueda = textoBusqueda === '' || normalizarTexto(p.pub_titulo).includes(textoBusqueda);
        const coincideTipo = tipoSeleccionado === '' || p.tipo_nombre === tipoSeleccionado;
        const coincideEstado = estadoSeleccionado === '' || p.pub_estado === estadoSeleccionado;
        return coincideBusqueda && coincideTipo && coincideEstado;
    });

    filtradasPublicaciones.sort(PUB_ORDEN_OPCIONES[orden] || PUB_ORDEN_OPCIONES['fecha-desc']);

    const totalPaginas = obtenerTotalPaginasPub();
    if (paginaActualPub > totalPaginas) paginaActualPub = Math.max(totalPaginas, 1);

    renderizarPaginaPub();
}

function limpiarFiltrosPub() {
    if (pubSearchInput) pubSearchInput.value = '';
    if (pubFiltroTipoSelect) pubFiltroTipoSelect.value = '';
    if (pubFiltroEstadoSelect) pubFiltroEstadoSelect.value = '';
    if (pubOrdenSelect) pubOrdenSelect.value = 'fecha-desc';

    paginaActualPub = 1;
    aplicarFiltrosPub();
}

/*
|--------------------------------------------------------------------------
| Paginación (mismo motor reutilizado en categorias.js / comisiones.js)
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaPub(evento) {
    const valor = String(evento?.target?.value ?? registrosPorPaginaPubSelect?.value ?? 'todos');

    registrosPorPaginaPub = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaPubSelect) registrosPorPaginaPubSelect.value = valor;
    if (registrosPorPaginaPubInferiorSelect) registrosPorPaginaPubInferiorSelect.value = valor;

    paginaActualPub = 1;
    renderizarPaginaPub();
}

function renderizarPaginaPub() {
    const totalResultados = filtradasPublicaciones.length;
    const totalPaginas = obtenerTotalPaginasPub();

    if (paginaActualPub > totalPaginas) paginaActualPub = Math.max(totalPaginas, 1);

    let registrosPagina = filtradasPublicaciones;
    if (registrosPorPaginaPub !== 'todos') {
        const limite = Number(registrosPorPaginaPub);
        const inicio = (paginaActualPub - 1) * limite;
        registrosPagina = filtradasPublicaciones.slice(inicio, inicio + limite);
    }

    renderizarTablaPub(registrosPagina);
    actualizarContadoresPaginadosPub(totalResultados, listadoPublicaciones.length);
    renderizarPaginacionPub(totalPaginas);
    actualizarBarraSeleccionPub();
}

function obtenerTotalPaginasPub() {
    if (registrosPorPaginaPub === 'todos') return 1;
    const limite = Number(registrosPorPaginaPub);
    if (limite <= 0) return 1;
    return Math.max(1, Math.ceil(filtradasPublicaciones.length / limite));
}

function cambiarPaginaPub(pagina) {
    const totalPaginas = obtenerTotalPaginasPub();
    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualPub) return;

    paginaActualPub = pagina;
    renderizarPaginaPub();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionPub(totalPaginas) {
    const html = crearControlesPaginacionPub(totalPaginas);
    [paginacionPubSuperior, paginacionPubInferior].forEach((contenedor) => {
        if (contenedor) contenedor.innerHTML = html;
    });
}

function crearControlesPaginacionPub(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesPub(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return `<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>`;
        }
        const activa = Number(pagina) === paginaActualPub;
        return `
            <button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}>
                ${pagina}
            </button>
        `;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualPub - 1}"
            aria-label="Página anterior" title="Página anterior" ${paginaActualPub <= 1 ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>
        ${botones}
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualPub + 1}"
            aria-label="Página siguiente" title="Página siguiente" ${paginaActualPub >= paginasDisponibles ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
    `;
}

function obtenerPaginasVisiblesPub(totalPaginas) {
    if (totalPaginas <= 5) return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    if (paginaActualPub <= 3) return [1, 2, 3, '...', totalPaginas];
    if (paginaActualPub >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    return [1, '...', paginaActualPub, '...', totalPaginas];
}

function controlarClickPaginacionPub(evento) {
    const boton = evento.target.closest('[data-pagination-page]');
    if (!boton || boton.disabled) return;
    cambiarPaginaPub(Number(boton.dataset.paginationPage));
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function renderizarTablaPub(registros) {
    if (!tablaPublicacionesBody) return;

    if (registros.length === 0) {
        tablaPublicacionesBody.innerHTML = `
            <tr>
                <td colspan="8" class="maintenance-table-empty">
                    <i class="fa-regular fa-file-lines" aria-hidden="true"></i>
                    <span>Sin publicaciones que coincidan con los filtros.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaPublicacionesBody.innerHTML = registros.map((p) => crearFilaPub(p)).join('');
}

function crearFilaPub(p) {
    const tipoCls = PUB_TIPO_CLASE[p.tipo_nombre] || 'noticia';
    const tipoIco = PUB_TIPO_ICONOS[p.tipo_nombre] || '';
    const estadoBadge = PUB_ESTADO_BADGE[p.pub_estado] || 'status-badge--neutral';
    const estadoIco = PUB_ESTADO_ICONOS[p.pub_estado] || '';
    const estadoLabel = PUB_ESTADO_LABELS[p.pub_estado] || escaparHtml(p.pub_estado);
    const fecha = formatearFechaPub(p.pub_fecha_pub || p.pub_created_at);
    const autor = p.autor_nombre || 'Administrador';
    const color = colorAvatarPub(autor);
    const iniciales = inicialesPub(autor);
    const seleccionada = idsSeleccionadosPub.has(Number(p.pub_id));
    const destacado = Number(p.pub_destacado) === 1;
    const editUrl = `${escaparHtml(window.basePath)}/portal-admin/gestion_contenido/nueva_publicacion.php?id=${Number(p.pub_id)}`;

    const acciones = [];
    if (PERMISOS_PUB.edit) {
        acciones.push(`<a href="${editUrl}" class="row-actions-button" title="Editar" aria-label="Editar ${escaparHtml(p.pub_titulo)}"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>`);
    }
    if (PERMISOS_PUB.duplicate) {
        acciones.push(`<button type="button" class="row-actions-button" data-action="duplicar" data-id="${p.pub_id}" title="Duplicar" aria-label="Duplicar ${escaparHtml(p.pub_titulo)}"><i class="fa-regular fa-copy" aria-hidden="true"></i></button>`);
    }
    if (PERMISOS_PUB.changeStatus) {
        acciones.push(`<button type="button" class="row-actions-button" data-action="cambiar-estado" data-id="${p.pub_id}" title="Cambiar estado" aria-label="Cambiar estado de ${escaparHtml(p.pub_titulo)}"><i class="fa-solid fa-arrow-right-arrow-left" aria-hidden="true"></i></button>`);
    }
    if (PERMISOS_PUB.delete) {
        acciones.push(`<button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${p.pub_id}" title="Eliminar" aria-label="Eliminar ${escaparHtml(p.pub_titulo)}"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>`);
    }

    return `
        <tr data-id="${p.pub_id}">
            <td>
                <input type="checkbox" class="pub-row-chk" data-action="toggle-seleccion" data-id="${p.pub_id}" ${seleccionada ? 'checked' : ''} aria-label="Seleccionar ${escaparHtml(p.pub_titulo)}">
            </td>
            <td>
                <div class="pub-titulo-cell">
                    ${destacado ? '<i class="fa-solid fa-star pub-star" aria-hidden="true" title="Destacada"></i>' : ''}
                    <a href="${editUrl}" class="pub-titulo-link" title="${escaparHtml(p.pub_titulo)}">${escaparHtml(p.pub_titulo)}</a>
                </div>
            </td>
            <td>
                <span class="pub-chip-tipo pub-chip-tipo--${tipoCls}" title="${escaparHtml(p.tipo_nombre)}">${tipoIco}<span class="pub-chip-tipo__text">${escaparHtml(p.tipo_nombre)}</span></span>
            </td>
            <td>
                <span class="status-badge ${estadoBadge}">${estadoIco} ${estadoLabel}</span>
            </td>
            <td>${fecha}</td>
            <td>
                <span class="pub-autor" title="${escaparHtml(autor)}">
                    <span class="pub-avatar" style="background:${color}">${escaparHtml(iniciales)}</span>
                    <span class="pub-autor__nombre">${escaparHtml(autor)}</span>
                </span>
            </td>
            <td>${p.pub_vistas ? Number(p.pub_vistas).toLocaleString('es-PE') : '—'}</td>
            <td>
                <div class="row-actions row-actions--inline">${acciones.join('')}</div>
            </td>
        </tr>
    `;
}

function colorAvatarPub(texto) {
    const colores = ['#6d28d9', '#0088FF', '#374151', '#065f46', '#b45309', '#be185d', '#0369a1'];
    let hash = 0;
    for (let i = 0; i < (texto || '').length; i++) hash = texto.charCodeAt(i) + ((hash << 5) - hash);
    return colores[Math.abs(hash) % colores.length];
}

function inicialesPub(nombre) {
    return (nombre || 'AD').trim().split(/\s+/).slice(0, 2).map((palabra) => palabra[0]).join('').toUpperCase();
}

function formatearFechaPub(iso) {
    if (!iso) return '—';
    const fecha = new Date(iso);
    // Formato numérico dd/mm/aaaa — ver mesa_partes.js:formatearFechaMesa
    // para el detalle del bug (wrap a 2 líneas con el formato 'short').
    return isNaN(fecha) ? '—' : fecha.toLocaleDateString('es-PE', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

/*
|--------------------------------------------------------------------------
| Delegación de clics (fila, paginación)
|--------------------------------------------------------------------------
*/

function controlarClickDocumentoPub(evento) {
    const elementoAccion = evento.target.closest('[data-action]');
    if (!elementoAccion) return;

    const accion = elementoAccion.dataset.action;
    const id = Number(elementoAccion.dataset.id);

    if (accion === 'toggle-seleccion') {
        alternarSeleccionPub(id, elementoAccion.checked);
        return;
    }
    if (accion === 'duplicar') {
        ejecutarDuplicadoPub(id);
        return;
    }
    if (accion === 'cambiar-estado') {
        prepararCambioEstadoUnoPub(id);
        return;
    }
    if (accion === 'eliminar') {
        prepararEliminacionUnaPub(id);
    }
}

/*
|--------------------------------------------------------------------------
| Selección múltiple
|--------------------------------------------------------------------------
*/

function alternarSeleccionPub(id, marcado) {
    if (marcado) idsSeleccionadosPub.add(id); else idsSeleccionadosPub.delete(id);
    actualizarBarraSeleccionPub();
}

function actualizarBarraSeleccionPub() {
    const n = idsSeleccionadosPub.size;

    if (pubSelBar) pubSelBar.classList.toggle('is-visible', n > 0);
    if (pubSelCount) pubSelCount.textContent = n === 1 ? '1 seleccionada' : `${n} seleccionadas`;
}

/*
|--------------------------------------------------------------------------
| Duplicar
|--------------------------------------------------------------------------
*/

async function ejecutarDuplicadoPub(id) {
    if (!PERMISOS_PUB.duplicate) return;

    try {
        const respuesta = await fetch(`${API_URL}?action=duplicar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ pub_id: id })
        });
        const resultado = await respuesta.json();
        if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'No se pudo duplicar la publicación.');

        await cargarPublicaciones();
    } catch (error) {
        console.error('Error al duplicar la publicación:', error);
    }
}

/*
|--------------------------------------------------------------------------
| Cambiar estado (uno o varios)
|--------------------------------------------------------------------------
*/

function prepararCambioEstadoUnoPub(id) {
    if (!PERMISOS_PUB.changeStatus) return;

    const p = listadoPublicaciones.find((item) => Number(item.pub_id) === id);
    if (!p) return;

    idsACambiarEstadoPub = [id];
    abrirModalEstadoPub(
        `Selecciona el nuevo estado para "${p.pub_titulo}".`,
        p.pub_estado
    );
}

function prepararCambioEstadoSeleccionPub() {
    if (!PERMISOS_PUB.changeStatus) return;

    const ids = Array.from(idsSeleccionadosPub);
    if (!ids.length) return;

    idsACambiarEstadoPub = ids;
    abrirModalEstadoPub(
        ids.length === 1
            ? 'Selecciona el nuevo estado para la publicación seleccionada.'
            : `Selecciona el nuevo estado para las ${ids.length} publicaciones seleccionadas.`,
        'borrador'
    );
}

function abrirModalEstadoPub(mensaje, estadoActual) {
    if (!modalEstadoPub) return;

    elementoConFocoAntesDelModal = document.activeElement;

    if (descripcionModalEstadoPub) descripcionModalEstadoPub.textContent = mensaje;
    if (selectNuevoEstadoPub) selectNuevoEstadoPub.value = estadoActual || 'borrador';

    limpiarMensajeEstadoPub();

    modalEstadoPub.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => selectNuevoEstadoPub?.focus(), 0);
}

function cerrarModalEstadoPub(forzarCierre = false) {
    if (btnConfirmarEstadoPub?.disabled && !forzarCierre) return;
    if (!modalEstadoPub) return;

    modalEstadoPub.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEstadoPub();
    idsACambiarEstadoPub = [];

    if (elementoConFocoAntesDelModal instanceof HTMLElement && document.body.contains(elementoConFocoAntesDelModal)) {
        elementoConFocoAntesDelModal.focus();
    }
    elementoConFocoAntesDelModal = null;
}

async function ejecutarCambioEstadoPub() {
    if (!idsACambiarEstadoPub.length) return;

    const nuevoEstado = selectNuevoEstadoPub?.value;
    if (!nuevoEstado) return;

    limpiarMensajeEstadoPub();
    cambiarEstadoBotonEstadoPub(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=cambiar_estado_multiple`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ ids: idsACambiarEstadoPub, estado: nuevoEstado })
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cambiar el estado.');
        }

        idsACambiarEstadoPub.forEach((id) => idsSeleccionadosPub.delete(id));

        cerrarModalEstadoPub(true);
        await cargarPublicaciones();
    } catch (error) {
        console.error('Error al cambiar el estado:', error);
        mostrarMensajeEstadoPub(error.message || 'No se pudo cambiar el estado.');
    } finally {
        cambiarEstadoBotonEstadoPub(false);
    }
}

function mostrarMensajeEstadoPub(mensaje) {
    if (!mensajeEstadoPub) return;
    mensajeEstadoPub.textContent = mensaje;
    mensajeEstadoPub.hidden = false;
}

function limpiarMensajeEstadoPub() {
    if (!mensajeEstadoPub) return;
    mensajeEstadoPub.textContent = '';
    mensajeEstadoPub.hidden = true;
}

function cambiarEstadoBotonEstadoPub(procesando) {
    if (!btnConfirmarEstadoPub) return;
    btnConfirmarEstadoPub.disabled = procesando;
    if (textoBtnConfirmarEstadoPub) textoBtnConfirmarEstadoPub.textContent = procesando ? 'Guardando...' : 'Guardar';
}

/*
|--------------------------------------------------------------------------
| Eliminar (una o varias)
|--------------------------------------------------------------------------
*/

function prepararEliminacionUnaPub(id) {
    if (!PERMISOS_PUB.delete) return;

    const p = listadoPublicaciones.find((item) => Number(item.pub_id) === id);
    if (!p) return;

    idsAEliminarPub = [id];
    abrirModalEliminarPub(`¿Deseas eliminar permanentemente la publicación "${p.pub_titulo}"?`);
}

function prepararEliminacionSeleccionPub() {
    if (!PERMISOS_PUB.delete) return;

    const ids = Array.from(idsSeleccionadosPub);
    if (!ids.length) return;

    idsAEliminarPub = ids;
    abrirModalEliminarPub(
        ids.length === 1
            ? '¿Deseas eliminar permanentemente la publicación seleccionada?'
            : `¿Deseas eliminar permanentemente las ${ids.length} publicaciones seleccionadas?`
    );
}

function abrirModalEliminarPub(mensaje) {
    if (!modalEliminarPub) return;

    elementoConFocoAntesDelModal = document.activeElement;

    if (descripcionModalEliminarPub) descripcionModalEliminarPub.textContent = mensaje;
    limpiarMensajeEliminarPub();

    modalEliminarPub.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => btnConfirmarEliminarPub?.focus(), 0);
}

function cerrarModalEliminarPub(forzarCierre = false) {
    if (btnConfirmarEliminarPub?.disabled && !forzarCierre) return;
    if (!modalEliminarPub) return;

    modalEliminarPub.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEliminarPub();
    idsAEliminarPub = [];

    if (elementoConFocoAntesDelModal instanceof HTMLElement && document.body.contains(elementoConFocoAntesDelModal)) {
        elementoConFocoAntesDelModal.focus();
    }
    elementoConFocoAntesDelModal = null;
}

async function ejecutarEliminacionPub() {
    if (!idsAEliminarPub.length) return;

    limpiarMensajeEliminarPub();
    cambiarEstadoBotonEliminarPub(true);

    try {
        const esMultiple = idsAEliminarPub.length > 1;

        const respuesta = await fetch(`${API_URL}?action=${esMultiple ? 'eliminar_multiple' : 'eliminar'}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(esMultiple ? { ids: idsAEliminarPub } : { pub_id: idsAEliminarPub[0] })
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar la publicación.');
        }

        idsAEliminarPub.forEach((id) => idsSeleccionadosPub.delete(id));

        cerrarModalEliminarPub(true);
        await cargarPublicaciones();
    } catch (error) {
        console.error('Error al eliminar la publicación:', error);
        mostrarMensajeEliminarPub(error.message || 'No se pudo eliminar la publicación.');
    } finally {
        cambiarEstadoBotonEliminarPub(false);
    }
}

function mostrarMensajeEliminarPub(mensaje) {
    if (!mensajeEliminarPub) return;
    mensajeEliminarPub.textContent = mensaje;
    mensajeEliminarPub.hidden = false;
}

function limpiarMensajeEliminarPub() {
    if (!mensajeEliminarPub) return;
    mensajeEliminarPub.textContent = '';
    mensajeEliminarPub.hidden = true;
}

function cambiarEstadoBotonEliminarPub(procesando) {
    if (!btnConfirmarEliminarPub) return;
    btnConfirmarEliminarPub.disabled = procesando;
    if (textoBtnConfirmarEliminarPub) textoBtnConfirmarEliminarPub.textContent = procesando ? 'Eliminando...' : 'Eliminar';
}

/*
|--------------------------------------------------------------------------
| Estados visuales
|--------------------------------------------------------------------------
*/

function mostrarEstadoCargaPub() {
    if (tablaPublicacionesBody) {
        tablaPublicacionesBody.innerHTML = `
            <tr>
                <td colspan="8" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando publicaciones...</span>
                </td>
            </tr>
        `;
    }
    if (totalPublicaciones) totalPublicaciones.textContent = 'Consultando publicaciones...';
    if (resumenPublicaciones) resumenPublicaciones.textContent = 'Cargando registros...';
}

function mostrarEstadoErrorPub(mensaje) {
    if (tablaPublicacionesBody) {
        tablaPublicacionesBody.innerHTML = `
            <tr>
                <td colspan="8" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }
    if (totalPublicaciones) totalPublicaciones.textContent = 'No se pudieron consultar las publicaciones.';
    if (resumenPublicaciones) resumenPublicaciones.textContent = 'No hay información disponible.';
}

function actualizarContadoresPaginadosPub(cantidadFiltrada, cantidadTotal) {
    if (totalPublicaciones) {
        totalPublicaciones.textContent = cantidadFiltrada === 1
            ? 'Se encontró 1 publicación.'
            : `Se encontraron ${cantidadFiltrada} publicaciones.`;
    }

    if (!resumenPublicaciones) return;

    if (cantidadFiltrada === 0) {
        resumenPublicaciones.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaPub === 'todos') {
        resumenPublicaciones.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaPub);
    const inicio = (paginaActualPub - 1) * limite + 1;
    const fin = Math.min(paginaActualPub * limite, cantidadFiltrada);

    resumenPublicaciones.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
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
