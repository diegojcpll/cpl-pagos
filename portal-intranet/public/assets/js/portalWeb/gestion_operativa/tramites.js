'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let listadoTramites = [];
let formasPagoTramites = [];
let filtradosTramites = [];
let paginaActualTramites = 1;
let registrosPorPaginaTramites = 5;

let elementoConFocoAntesDelModal = null;
let idAEliminarTramites = null;
let idAGestionarTramites = null;

const API_URL = `${window.basePath}/api/portalweb/gestionoperativa/tramites`;

const PERMISOS_TRAMITES = window.__PERMISOS_TRAMITES || {
    view: true, review: false, approve: false, reject: false, observe: false, delete: false
};

const TRAMITE_ESTADO_BADGE = {
    Pendiente: 'status-badge--neutral',
    'En revisión': 'status-badge--info',
    Observados: 'status-badge--info',
    Aprobados: 'status-badge--active',
    Rechazados: 'status-badge--inactive',
};

const TRAMITE_ACCION_TEXTOS = {
    en_revision: { titulo: 'Poner en revisión', descripcion: 'El trámite pasará al estado En revisión.', boton: 'Poner en revisión' },
    aceptar: { titulo: 'Aceptar trámite', descripcion: 'El trámite pasará al estado Aprobados.', boton: 'Aceptar' },
    rechazar: { titulo: 'Rechazar trámite', descripcion: 'El trámite pasará al estado Rechazados.', boton: 'Rechazar' },
    observar: { titulo: 'Enviar observación', descripcion: 'El trámite pasará al estado Observados.', boton: 'Enviar observación' },
};

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tramitesSearchInput = document.getElementById('tramitesSearch');
const tramitesEstadoSelect = document.getElementById('tramitesFiltroEstado');
const btnLimpiarFiltrosTramites = document.getElementById('btnLimpiarFiltrosTramites');

const totalTramitesEl = document.getElementById('totalTramites');
const resumenTramitesEl = document.getElementById('resumenTramites');
const tablaTramitesBody = document.getElementById('tablaTramitesBody');

const registrosPorPaginaTramitesSelect = document.getElementById('registrosPorPaginaTramites');
const registrosPorPaginaTramitesInferiorSelect = document.getElementById('registrosPorPaginaTramitesInferior');
const paginacionTramitesSuperior = document.getElementById('paginacionTramitesSuperior');
const paginacionTramitesInferior = document.getElementById('paginacionTramitesInferior');

const statTotalTramites = document.getElementById('tramitesStatTotal');
const statPendientesTramites = document.getElementById('tramitesStatPendientes');
const statEnRevisionTramites = document.getElementById('tramitesStatEnRevision');
const statObservadosTramites = document.getElementById('tramitesStatObservados');
const statRechazadosTramites = document.getElementById('tramitesStatRechazados');
const statAprobadosTramites = document.getElementById('tramitesStatAprobados');

// modalVerTramite se convirtió en vista de pantalla completa (el body
// llegaba a ~1000px con datos reales, obligando a scroll interno, algo
// prohibido en este panel) -- mismo mecanismo que datos_generales.php.
const vistaListaTramites = document.getElementById('vistaListaTramites');
const vistaDetalleTramite = document.getElementById('vistaDetalleTramite');
const modalGestionarTramites = document.getElementById('modalGestionarTramite');
const modalEliminarTramites = document.getElementById('modalEliminarTramite');

/*
|--------------------------------------------------------------------------
| Iniciar
|--------------------------------------------------------------------------
*/

iniciarTramites();

async function iniciarTramites() {
    configurarEventosTramites();
    await cargarTramites();
}

/*
|--------------------------------------------------------------------------
| Configurar eventos
|--------------------------------------------------------------------------
*/

function configurarEventosTramites() {
    document.addEventListener('click', controlarClickPaginacionTramites);
    document.addEventListener('click', controlarClickDocumentoTramites);

    tramitesSearchInput?.addEventListener('input', () => {
        paginaActualTramites = 1;
        aplicarFiltrosTramites();
    });

    tramitesEstadoSelect?.addEventListener('change', () => {
        paginaActualTramites = 1;
        sincronizarTarjetaActivaTramites(tramitesEstadoSelect.value);
        aplicarFiltrosTramites();
    });

    btnLimpiarFiltrosTramites?.addEventListener('click', limpiarFiltrosTramites);

    registrosPorPaginaTramitesSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaTramites);
    registrosPorPaginaTramitesInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaTramites);

    // Las tarjetas son un atajo visual sobre el mismo filtro que el select
    // "Estado" — fijan su valor y disparan 'change' para que el combo
    // (custom-select.js) se sincronice también.
    document.querySelectorAll('.tramite-stat-card').forEach((card) => {
        card.addEventListener('click', () => {
            if (!tramitesEstadoSelect) return;
            tramitesEstadoSelect.value = card.dataset.estado || '';
            tramitesEstadoSelect.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });

    document.getElementById('btnVolverListaTramites')?.addEventListener('click', cerrarVistaDetalleTramite);
    document.getElementById('btnCerrarVerTramite')?.addEventListener('click', cerrarVistaDetalleTramite);

    document.getElementById('btnEnRevisionDesdeDetalle')?.addEventListener('click', () => accionDesdeDetalleTramites('en_revision'));
    document.getElementById('btnAceptarDesdeDetalle')?.addEventListener('click', () => accionDesdeDetalleTramites('aceptar'));
    document.getElementById('btnObservarDesdeDetalle')?.addEventListener('click', () => accionDesdeDetalleTramites('observar'));
    document.getElementById('btnRechazarDesdeDetalle')?.addEventListener('click', () => accionDesdeDetalleTramites('rechazar'));
    document.getElementById('btnEliminarDesdeDetalle')?.addEventListener('click', eliminarDesdeDetalleTramites);

    document.getElementById('btnCerrarModalGestionarTramite')?.addEventListener('click', () => cerrarModalGestionarTramites());
    document.getElementById('btnCancelarGestionarTramite')?.addEventListener('click', () => cerrarModalGestionarTramites());
    modalGestionarTramites?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="gestionar-tramite"]')) cerrarModalGestionarTramites();
    });
    document.getElementById('btnConfirmarGestionarTramite')?.addEventListener('click', ejecutarGestionTramites);

    document.getElementById('btnCerrarModalEliminarTramite')?.addEventListener('click', () => cerrarModalEliminarTramites());
    document.getElementById('btnCancelarEliminarTramite')?.addEventListener('click', () => cerrarModalEliminarTramites());
    modalEliminarTramites?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="eliminar-tramite"]')) cerrarModalEliminarTramites();
    });
    document.getElementById('btnConfirmarEliminarTramite')?.addEventListener('click', ejecutarEliminacionTramites);

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') return;
        if (modalEliminarTramites && !modalEliminarTramites.hidden) { cerrarModalEliminarTramites(); return; }
        if (modalGestionarTramites && !modalGestionarTramites.hidden) cerrarModalGestionarTramites();
    });
}

function sincronizarTarjetaActivaTramites(estado) {
    document.querySelectorAll('.tramite-stat-card').forEach((card) => {
        card.classList.toggle('is-active', (card.dataset.estado || '') === estado);
    });
}

/*
|--------------------------------------------------------------------------
| Consultar trámites
|--------------------------------------------------------------------------
*/

async function cargarTramites() {
    mostrarEstadoCargaTramites();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar`, {
            headers: { Accept: 'application/json' }, credentials: 'same-origin'
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los trámites.');
        }

        listadoTramites = Array.isArray(resultado.data) ? resultado.data : [];
        formasPagoTramites = Array.isArray(resultado.formas_pago) ? resultado.formas_pago : [];

        const stats = resultado.stats || {};
        if (statTotalTramites) statTotalTramites.textContent = stats.total ?? listadoTramites.length;
        if (statPendientesTramites) statPendientesTramites.textContent = stats.pendientes ?? 0;
        if (statEnRevisionTramites) statEnRevisionTramites.textContent = stats.en_revision ?? 0;
        if (statObservadosTramites) statObservadosTramites.textContent = stats.observados ?? 0;
        if (statRechazadosTramites) statRechazadosTramites.textContent = stats.rechazados ?? 0;
        if (statAprobadosTramites) statAprobadosTramites.textContent = stats.aprobados ?? 0;

        aplicarFiltrosTramites();
    } catch (error) {
        console.error('Error al cargar trámites:', error);
        mostrarEstadoErrorTramites(error.message || 'No se pudieron cargar los trámites.');
    }
}

/*
|--------------------------------------------------------------------------
| Filtrar
|--------------------------------------------------------------------------
*/

function aplicarFiltrosTramites() {
    const textoBusqueda = normalizarTexto(tramitesSearchInput?.value ?? '');
    const estado = tramitesEstadoSelect?.value ?? '';

    filtradosTramites = listadoTramites.filter((item) => {
        const coincideEstado = estado === '' || item.estado === estado;

        const coincideBusqueda = textoBusqueda === '' || normalizarTexto([
            item.id, item.solicitante, item.tipo_tramite, item.titulo, item.asunto, item.estado,
        ].join(' ')).includes(textoBusqueda);

        return coincideEstado && coincideBusqueda;
    });

    const totalPaginas = obtenerTotalPaginasTramites();
    if (paginaActualTramites > totalPaginas) paginaActualTramites = Math.max(totalPaginas, 1);

    renderizarPaginaTramites();
}

function limpiarFiltrosTramites() {
    if (tramitesSearchInput) tramitesSearchInput.value = '';
    if (tramitesEstadoSelect) tramitesEstadoSelect.value = '';

    sincronizarTarjetaActivaTramites('');
    paginaActualTramites = 1;
    aplicarFiltrosTramites();
}

/*
|--------------------------------------------------------------------------
| Paginación (mismo motor reutilizado en categorias.js / tickets.js)
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaTramites(evento) {
    const valor = String(evento?.target?.value ?? registrosPorPaginaTramitesSelect?.value ?? 'todos');

    registrosPorPaginaTramites = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaTramitesSelect) registrosPorPaginaTramitesSelect.value = valor;
    if (registrosPorPaginaTramitesInferiorSelect) registrosPorPaginaTramitesInferiorSelect.value = valor;

    paginaActualTramites = 1;
    renderizarPaginaTramites();
}

function renderizarPaginaTramites() {
    const totalResultados = filtradosTramites.length;
    const totalPaginas = obtenerTotalPaginasTramites();

    if (paginaActualTramites > totalPaginas) paginaActualTramites = Math.max(totalPaginas, 1);

    let registrosPagina = filtradosTramites;
    if (registrosPorPaginaTramites !== 'todos') {
        const limite = Number(registrosPorPaginaTramites);
        const inicio = (paginaActualTramites - 1) * limite;
        registrosPagina = filtradosTramites.slice(inicio, inicio + limite);
    }

    renderizarTablaTramites(registrosPagina);
    actualizarContadoresPaginadosTramites(totalResultados, listadoTramites.length);
    renderizarPaginacionTramites(totalPaginas);
}

function obtenerTotalPaginasTramites() {
    if (registrosPorPaginaTramites === 'todos') return 1;
    const limite = Number(registrosPorPaginaTramites);
    if (limite <= 0) return 1;
    return Math.max(1, Math.ceil(filtradosTramites.length / limite));
}

function cambiarPaginaTramites(pagina) {
    const totalPaginas = obtenerTotalPaginasTramites();
    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualTramites) return;

    paginaActualTramites = pagina;
    renderizarPaginaTramites();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionTramites(totalPaginas) {
    const html = crearControlesPaginacionTramites(totalPaginas);
    [paginacionTramitesSuperior, paginacionTramitesInferior].forEach((contenedor) => {
        if (contenedor) contenedor.innerHTML = html;
    });
}

function crearControlesPaginacionTramites(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesTramites(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return `<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>`;
        }
        const activa = Number(pagina) === paginaActualTramites;
        return `
            <button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}>
                ${pagina}
            </button>
        `;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualTramites - 1}"
            aria-label="Página anterior" title="Página anterior" ${paginaActualTramites <= 1 ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>
        ${botones}
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualTramites + 1}"
            aria-label="Página siguiente" title="Página siguiente" ${paginaActualTramites >= paginasDisponibles ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
    `;
}

function obtenerPaginasVisiblesTramites(totalPaginas) {
    if (totalPaginas <= 5) return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    if (paginaActualTramites <= 3) return [1, 2, 3, '...', totalPaginas];
    if (paginaActualTramites >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    return [1, '...', paginaActualTramites, '...', totalPaginas];
}

function controlarClickPaginacionTramites(evento) {
    const boton = evento.target.closest('[data-pagination-page]');
    if (!boton || boton.disabled) return;
    cambiarPaginaTramites(Number(boton.dataset.paginationPage));
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function renderizarTablaTramites(registros) {
    if (!tablaTramitesBody) return;

    if (registros.length === 0) {
        tablaTramitesBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>Sin trámites que coincidan con los filtros.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaTramitesBody.innerHTML = registros.map((item) => crearFilaTramites(item)).join('');
}

function escaparHtmlTramites(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

function crearFilaTramites(item) {
    const estado = item.estado || 'Pendiente';
    const badge = TRAMITE_ESTADO_BADGE[estado] || 'status-badge--neutral';
    const fechaLimite = formatearFechaTramites(item.fecha_limite);

    const acciones = [
        `<button type="button" class="row-actions-button" data-action="ver" data-id="${item.id}" title="Ver detalle" aria-label="Ver detalle del trámite ${item.id}"><i class="fa-regular fa-eye" aria-hidden="true"></i></button>`,
    ];

    if (PERMISOS_TRAMITES.review) {
        acciones.push(`<button type="button" class="row-actions-button" data-action="en_revision" data-id="${item.id}" title="Poner en revisión" aria-label="Poner en revisión el trámite ${item.id}"><i class="fa-solid fa-spinner" aria-hidden="true"></i></button>`);
    }
    if (PERMISOS_TRAMITES.approve) {
        acciones.push(`<button type="button" class="row-actions-button row-actions-button--activate" data-action="aceptar" data-id="${item.id}" title="Aceptar" aria-label="Aceptar trámite ${item.id}"><i class="fa-solid fa-check" aria-hidden="true"></i></button>`);
    }
    if (PERMISOS_TRAMITES.observe) {
        acciones.push(`<button type="button" class="row-actions-button" data-action="observar" data-id="${item.id}" title="Observar" aria-label="Observar trámite ${item.id}"><i class="fa-solid fa-comment-dots" aria-hidden="true"></i></button>`);
    }
    if (PERMISOS_TRAMITES.reject) {
        acciones.push(`<button type="button" class="row-actions-button row-actions-button--deactivate" data-action="rechazar" data-id="${item.id}" title="Rechazar" aria-label="Rechazar trámite ${item.id}"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>`);
    }
    if (PERMISOS_TRAMITES.delete) {
        acciones.push(`<button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${item.id}" title="Eliminar" aria-label="Eliminar trámite ${item.id}"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>`);
    }

    return `
        <tr data-id="${item.id}">
            <td>${item.id}</td>
            <td class="tramite-truncate-cell"><span title="${escaparHtml(item.solicitante)}">${escaparHtml(item.solicitante) || '—'}</span></td>
            <td class="tramite-truncate-cell"><span class="status-badge status-badge--neutral" title="${escaparHtml(item.tipo_tramite)}"><span class="tramite-badge-text">${escaparHtml(item.tipo_tramite) || 'Sin tipo'}</span></span></td>
            <td class="tramite-truncate-cell"><span title="${escaparHtml(item.titulo)}">${escaparHtml(item.titulo) || '—'}</span></td>
            <td><span class="status-badge ${badge}">${escaparHtml(estado)}</span></td>
            <td>${fechaLimite}</td>
            <td>
                <div class="row-actions row-actions--inline">${acciones.join('')}</div>
            </td>
        </tr>
    `;
}

function formatearFechaTramites(iso) {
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

function controlarClickDocumentoTramites(evento) {
    const elementoAccion = evento.target.closest('[data-action]');
    if (!elementoAccion) return;

    const accion = elementoAccion.dataset.action;
    const id = Number(elementoAccion.dataset.id);

    if (accion === 'ver') {
        abrirModalVerTramites(id);
        return;
    }
    if (['en_revision', 'aceptar', 'observar', 'rechazar'].includes(accion)) {
        abrirModalGestionarTramites(accion, id);
        return;
    }
    if (accion === 'eliminar') {
        abrirModalEliminarTramites(id);
    }
}

/*
|--------------------------------------------------------------------------
| Modal "Ver detalle" (solo lectura) — trae el detalle completo por AJAX,
| igual que hacía el endpoint embebido original en tramites.php.
|--------------------------------------------------------------------------
*/

let tramiteDetalleSeleccionado = null;

async function abrirModalVerTramites(id) {
    if (!vistaListaTramites || !vistaDetalleTramite) return;

    elementoConFocoAntesDelModal = document.activeElement;
    tramiteDetalleSeleccionado = null;

    const loader = document.getElementById('verTramiteLoader');
    const contenido = document.getElementById('verTramiteContenido');
    const colCard = document.getElementById('verTramiteColegiaturaCard');
    const colgCard = document.getElementById('verTramiteColegiadoCard');

    loader?.classList.remove('field-hidden');
    contenido?.classList.add('field-hidden');
    colCard?.classList.add('field-hidden');
    colgCard?.classList.add('field-hidden');

    mostrarVistaDetalleTramite();

    try {
        const respuesta = await fetch(`${API_URL}?action=detalle&id=${id}`, {
            headers: { Accept: 'application/json' }, credentials: 'same-origin'
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok || !resultado.data) {
            throw new Error(resultado.msg || 'No se pudo cargar el detalle del trámite.');
        }

        const tramite = resultado.data;
        tramiteDetalleSeleccionado = tramite;

        const set = (elId, valor) => {
            const el = document.getElementById(elId);
            if (el) el.textContent = valor || '—';
        };

        set('verTramiteId', tramite.id);
        set('verTramiteSolicitante', tramite.solicitante);
        set('verTramiteDocumento', tramite.documento_identidad);
        set('verTramiteDireccion', tramite.direccion);
        set('verTramiteTitulo', tramite.titulo);
        set('verTramiteTipo', tramite.tipo_tramite);
        set('verTramiteAsunto', tramite.asunto);
        set('verTramiteGrupo', tramite.grupo);
        set('verTramiteEstado', tramite.estado);
        set('verTramiteCosto', tramite.costo ? 'S/ ' + tramite.costo : '—');
        set('verTramiteFechaCreacion', tramite.fecha_creacion_fmt);
        set('verTramiteFechaLimite', tramite.fecha_limite_fmt);
        set('verTramiteFechaActualizacion', tramite.fecha_actualizacion_fmt);
        set('verTramiteComentarios', tramite.comentarios || 'Sin comentarios.');

        // Tarjetas condicionales: colegiatura (postulante público) o
        // colegiado registrado, mutuamente excluyentes.
        if (tramite.es_colegiatura && tramite.colegiatura_detalle && colCard) {
            const cd = tramite.colegiatura_detalle;
            const setCol = (elId, valor) => { const el = document.getElementById(elId); if (el) el.textContent = valor || '—'; };
            setCol('colEmail', cd.email);
            setCol('colContacto', `${cd.celular || '—'} / ${cd.telefono || '—'}`);
            setCol('colUbicacion', cd.ubicacion);
            setCol('colDireccion', cd.direccion);
            setCol('colGrado', cd.grado_academico);
            setCol('colSituacionLaboral', cd.situacion_laboral);
            setCol('colAseguradora', cd.aseguradora);
            setCol('colNacionalidad', cd.nacionalidad);
            setCol('colGenero', cd.genero);
            setCol('colEstadoCivil', cd.estado_civil);
            setCol('colHijos', cd.num_hijos);
            setCol('colFecnac', cd.fecha_nacimiento);
            colCard.classList.remove('field-hidden');
            colgCard?.classList.add('field-hidden');
        } else if (tramite.colegiado_datos && colgCard) {
            const cg = tramite.colegiado_datos;
            const setColg = (elId, valor) => { const el = document.getElementById(elId); if (el) el.textContent = valor || '—'; };
            setColg('colgNombre', cg.solicitante || tramite.solicitante);
            setColg('colgDocumento', cg.documento || tramite.documento_identidad);
            setColg('colgEmail', cg.email);
            setColg('colgContacto', `${cg.celular || '—'} / ${cg.telefono || '—'}`);
            setColg('colgUbicacion', cg.ubicacion);
            setColg('colgDireccion', cg.direccion || tramite.direccion);
            colgCard.classList.remove('field-hidden');
            colCard?.classList.add('field-hidden');
        } else {
            colCard?.classList.add('field-hidden');
            colgCard?.classList.add('field-hidden');
        }

        // Archivos adjuntos: puede haber varios, combinando el archivo
        // general del trámite y los de TRAMITE_COLEGIATURA (rutas_pdf puede
        // traer varias rutas separadas por coma). escaparHtml() en el
        // nombre visible es defensa en profundidad — el nombre ya se
        // sanitiza al subirlo (ver colegiatura_formulario.php), pero un
        // registro antiguo previo a esa corrección no debe poder inyectar
        // HTML en este modal.
        const rutasUnicas = new Set();
        if (tramite.colegiatura_detalle?.rutas_pdf) {
            String(tramite.colegiatura_detalle.rutas_pdf).split(',').forEach((r) => {
                if (r.trim()) rutasUnicas.add(r.trim());
            });
        }
        if (tramite.archivo_path) {
            let jsonFiles = null;
            try { jsonFiles = JSON.parse(tramite.archivo_path); } catch { jsonFiles = null; }
            const lista = Array.isArray(jsonFiles) ? jsonFiles : String(tramite.archivo_path).split(',');
            lista.forEach((r) => { if (String(r).trim()) rutasUnicas.add(String(r).trim()); });
        }

        const documentoBox = document.getElementById('verTramiteDocumentos');
        const archivos = Array.from(rutasUnicas);
        if (documentoBox) {
            if (archivos.length > 0) {
                const urlAdjuntos = `${window.basePath}/api/portalweb/gestionoperativa/tramites_adjuntos?id=${encodeURIComponent(tramite.id)}`;
                documentoBox.innerHTML = archivos.map((ruta, indice) => {
                    const url = `${window.__MAIN_SITE_URL}/${window.cplRutaMedia(String(ruta)).replace(/^\/+/, '')}`;
                    const nombreArchivo = escaparHtml(String(ruta).split('/').pop());
                    return `
                        <div class="tramite-document-row">
                            <a href="${escaparHtml(url)}" target="_blank" rel="noopener" class="tramite-document-link">
                                <i class="fa-regular fa-file-pdf tramite-document-link__icon" aria-hidden="true"></i>
                                <span>Ver documento #${indice + 1} (${nombreArchivo})</span>
                            </a>
                            <a href="${urlAdjuntos}&i=${indice + 1}" class="row-actions-button" title="Descargar" aria-label="Descargar documento ${indice + 1}">
                                <i class="fa-solid fa-download" aria-hidden="true"></i>
                            </a>
                        </div>
                    `;
                }).join('') + (archivos.length > 1
                    ? `<a href="${urlAdjuntos}" class="maintenance-secondary-button tramite-document-zip"><i class="fa-solid fa-file-zipper" aria-hidden="true"></i><span>Descargar todo (ZIP)</span></a>`
                    : '');
            } else {
                documentoBox.textContent = 'Sin documento adjunto.';
            }
        }

        loader?.classList.add('field-hidden');
        contenido?.classList.remove('field-hidden');
        window.setTimeout(() => document.getElementById('btnVolverListaTramites')?.focus(), 0);
    } catch (error) {
        console.error('Error al cargar el detalle del trámite:', error);
        loader?.classList.add('field-hidden');
        contenido?.classList.remove('field-hidden');
        const documentoBox = document.getElementById('verTramiteDocumentos');
        if (documentoBox) documentoBox.textContent = 'Error al cargar el detalle del trámite.';
    }
}

function mostrarVistaDetalleTramite() {
    if (!vistaListaTramites || !vistaDetalleTramite) return;

    vistaListaTramites.hidden = true;
    vistaDetalleTramite.hidden = false;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function cerrarVistaDetalleTramite() {
    if (!vistaListaTramites || !vistaDetalleTramite) return;

    vistaDetalleTramite.hidden = true;
    vistaListaTramites.hidden = false;

    if (elementoConFocoAntesDelModal instanceof HTMLElement && document.body.contains(elementoConFocoAntesDelModal)) {
        elementoConFocoAntesDelModal.focus();
    }
    elementoConFocoAntesDelModal = null;
}

function accionDesdeDetalleTramites(accion) {
    if (!tramiteDetalleSeleccionado) return;
    cerrarVistaDetalleTramite();
    abrirModalGestionarTramites(accion, tramiteDetalleSeleccionado.id);
}

function eliminarDesdeDetalleTramites() {
    if (!tramiteDetalleSeleccionado) return;
    cerrarVistaDetalleTramite();
    abrirModalEliminarTramites(tramiteDetalleSeleccionado.id);
}

/*
|--------------------------------------------------------------------------
| Modal "Gestionar" (en_revision/aceptar/rechazar/observar, unificados)
|--------------------------------------------------------------------------
*/

function abrirModalGestionarTramites(accion, id) {
    if (!modalGestionarTramites) return;

    elementoConFocoAntesDelModal = document.activeElement;

    idAGestionarTramites = { accion, id };

    const textos = { ...(TRAMITE_ACCION_TEXTOS[accion] || { titulo: 'Gestionar trámite', descripcion: '', boton: 'Confirmar' }) };

    // Un reporte de pago del colegiado, al aceptarse, se registra solo en su deuda (no hay que anotarlo otra vez en Pagos).
    const reporte = accion === 'aceptar' ? listadoTramites.find((t) => Number(t.id) === Number(id)) : null;

    // Una constancia pedida desde el portal se cobra al aceptarla: se elige la forma de pago del voucher.
    const cobro = document.getElementById('gestionarTramiteCobro');
    const montoCobro = reporte ? Number(reporte.monto_cobro) || 0 : 0;
    if (cobro) {
        cobro.hidden = !(montoCobro > 0);
        const selectForma = document.getElementById('gestionarTramiteFormaPago');
        if (selectForma) {
            selectForma.innerHTML = '<option value="">Selecciona...</option>'
                + formasPagoTramites.map((f) => `<option value="${escaparHtmlTramites(f.fp_codigo)}">${escaparHtmlTramites(f.fp_nombre)}</option>`).join('');
        }
        const campoReferencia = document.getElementById('gestionarTramiteReferencia');
        if (campoReferencia) campoReferencia.value = '';
    }
    if (montoCobro > 0) {
        textos.titulo = 'Aceptar y registrar el cobro';
        textos.descripcion = `Se registrará el cobro de S/ ${montoCobro.toFixed(2)} en Pagos (${reporte.tipo_tramite}) con la forma de pago que elijas, y el trámite pasará a Aprobados. Ya no hace falta anotarlo en Pagos.`;
        textos.boton = 'Aceptar y registrar cobro';
    }
    if (reporte && reporte.es_reporte_pago) {
        const saldo = Number(reporte.deuda_saldo);
        const monto = Math.min(Number(reporte.costo) || saldo, saldo);
        textos.titulo = 'Aceptar reporte de pago';
        textos.descripcion = monto > 0
            ? `Se registrará un pago de S/ ${monto.toFixed(2)}${reporte.forma_pago ? ' (' + reporte.forma_pago + ')' : ''} en la deuda «${reporte.deuda_descripcion || 'Deuda'}», se descontará su saldo y se actualizará la habilitación del colegiado. Ya no hace falta registrarlo en Pagos.`
            : 'La deuda de este reporte ya está cancelada: el trámite solo pasará a Aprobados, sin registrar otro pago.';
        textos.boton = 'Aceptar y registrar pago';
    }

    document.getElementById('tituloModalGestionarTramite').textContent = textos.titulo;
    document.getElementById('descripcionModalGestionarTramite').textContent = textos.descripcion;
    document.getElementById('textoBtnConfirmarGestionarTramite').textContent = textos.boton;

    const campoComentario = document.getElementById('gestionarTramiteComentario');
    if (campoComentario) campoComentario.value = '';

    limpiarMensajeGestionarTramites();

    modalGestionarTramites.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => campoComentario?.focus(), 0);
}

function cerrarModalGestionarTramites(forzarCierre = false) {
    const boton = document.getElementById('btnConfirmarGestionarTramite');
    if (boton?.disabled && !forzarCierre) return;
    if (!modalGestionarTramites) return;

    modalGestionarTramites.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeGestionarTramites();
    idAGestionarTramites = null;

    if (elementoConFocoAntesDelModal instanceof HTMLElement && document.body.contains(elementoConFocoAntesDelModal)) {
        elementoConFocoAntesDelModal.focus();
    }
    elementoConFocoAntesDelModal = null;
}

async function ejecutarGestionTramites() {
    if (!idAGestionarTramites) return;

    const comentario = document.getElementById('gestionarTramiteComentario')?.value.trim() ?? '';
    const cobroVisible = document.getElementById('gestionarTramiteCobro') && !document.getElementById('gestionarTramiteCobro').hidden;
    const fpCodigo = cobroVisible ? (document.getElementById('gestionarTramiteFormaPago')?.value ?? '') : '';
    const referencia = cobroVisible ? (document.getElementById('gestionarTramiteReferencia')?.value.trim() ?? '') : '';

    limpiarMensajeGestionarTramites();
    cambiarEstadoBotonGestionarTramites(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=gestionar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({
                tra_id: idAGestionarTramites.id,
                accion: idAGestionarTramites.accion,
                comentario,
                fp_codigo: fpCodigo,
                referencia,
            })
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo actualizar el trámite.');
        }

        cerrarModalGestionarTramites(true);
        await cargarTramites();
    } catch (error) {
        console.error('Error al gestionar el trámite:', error);
        mostrarMensajeGestionarTramites(error.message || 'No se pudo actualizar el trámite.');
    } finally {
        cambiarEstadoBotonGestionarTramites(false);
    }
}

function mostrarMensajeGestionarTramites(mensaje) {
    const el = document.getElementById('mensajeGestionarTramite');
    if (!el) return;
    el.textContent = mensaje;
    el.hidden = false;
}

function limpiarMensajeGestionarTramites() {
    const el = document.getElementById('mensajeGestionarTramite');
    if (!el) return;
    el.textContent = '';
    el.hidden = true;
}

function cambiarEstadoBotonGestionarTramites(procesando) {
    const boton = document.getElementById('btnConfirmarGestionarTramite');
    if (!boton) return;
    boton.disabled = procesando;
}

/*
|--------------------------------------------------------------------------
| Modal "Eliminar"
|--------------------------------------------------------------------------
*/

function abrirModalEliminarTramites(id) {
    if (!modalEliminarTramites) return;

    const item = listadoTramites.find((row) => Number(row.id) === id);

    elementoConFocoAntesDelModal = document.activeElement;
    idAEliminarTramites = id;

    const descripcion = document.getElementById('descripcionModalEliminarTramite');
    if (descripcion) {
        descripcion.textContent = item
            ? `¿Deseas eliminar permanentemente el trámite "${item.titulo || 'sin título'}" (ID: ${id})?`
            : `¿Deseas eliminar permanentemente el trámite ID: ${id}?`;
    }

    limpiarMensajeEliminarTramites();

    modalEliminarTramites.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => document.getElementById('btnConfirmarEliminarTramite')?.focus(), 0);
}

function cerrarModalEliminarTramites(forzarCierre = false) {
    const boton = document.getElementById('btnConfirmarEliminarTramite');
    if (boton?.disabled && !forzarCierre) return;
    if (!modalEliminarTramites) return;

    modalEliminarTramites.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEliminarTramites();
    idAEliminarTramites = null;

    if (elementoConFocoAntesDelModal instanceof HTMLElement && document.body.contains(elementoConFocoAntesDelModal)) {
        elementoConFocoAntesDelModal.focus();
    }
    elementoConFocoAntesDelModal = null;
}

async function ejecutarEliminacionTramites() {
    if (!idAEliminarTramites) return;

    limpiarMensajeEliminarTramites();
    cambiarEstadoBotonEliminarTramites(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=eliminar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ tra_id: idAEliminarTramites })
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar el trámite.');
        }

        cerrarModalEliminarTramites(true);
        await cargarTramites();
    } catch (error) {
        console.error('Error al eliminar el trámite:', error);
        mostrarMensajeEliminarTramites(error.message || 'No se pudo eliminar el trámite.');
    } finally {
        cambiarEstadoBotonEliminarTramites(false);
    }
}

function mostrarMensajeEliminarTramites(mensaje) {
    const el = document.getElementById('mensajeEliminarTramite');
    if (!el) return;
    el.textContent = mensaje;
    el.hidden = false;
}

function limpiarMensajeEliminarTramites() {
    const el = document.getElementById('mensajeEliminarTramite');
    if (!el) return;
    el.textContent = '';
    el.hidden = true;
}

function cambiarEstadoBotonEliminarTramites(procesando) {
    const boton = document.getElementById('btnConfirmarEliminarTramite');
    if (!boton) return;
    boton.disabled = procesando;
}

/*
|--------------------------------------------------------------------------
| Estados visuales
|--------------------------------------------------------------------------
*/

function mostrarEstadoCargaTramites() {
    if (tablaTramitesBody) {
        tablaTramitesBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando trámites...</span>
                </td>
            </tr>
        `;
    }
    if (totalTramitesEl) totalTramitesEl.textContent = 'Consultando trámites...';
    if (resumenTramitesEl) resumenTramitesEl.textContent = 'Cargando registros...';
}

function mostrarEstadoErrorTramites(mensaje) {
    if (tablaTramitesBody) {
        tablaTramitesBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }
    if (totalTramitesEl) totalTramitesEl.textContent = 'No se pudieron consultar los trámites.';
    if (resumenTramitesEl) resumenTramitesEl.textContent = 'No hay información disponible.';
}

function actualizarContadoresPaginadosTramites(cantidadFiltrada, cantidadTotal) {
    if (totalTramitesEl) {
        totalTramitesEl.textContent = cantidadFiltrada === 1
            ? 'Se encontró 1 trámite.'
            : `Se encontraron ${cantidadFiltrada} trámites.`;
    }

    if (!resumenTramitesEl) return;

    if (cantidadFiltrada === 0) {
        resumenTramitesEl.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaTramites === 'todos') {
        resumenTramitesEl.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaTramites);
    const inicio = (paginaActualTramites - 1) * limite + 1;
    const fin = Math.min(paginaActualTramites * limite, cantidadFiltrada);

    resumenTramitesEl.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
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
})();
