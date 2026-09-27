'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let cdlRedesSociales = [];
let cdlsDisponibles = [];
let redesDisponibles = [];

let cdlRedesSocialesFiltradasActuales = [];
let paginaActualCdlRedesSociales = 1;
let registrosPorPaginaCdlRedesSociales = 5;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaCdlRedesSocialesBody = document.getElementById('tablaCdlRedesSocialesBody');
const totalCdlRedesSociales = document.getElementById('totalCdlRedesSociales');
const resumenCdlRedesSociales = document.getElementById('resumenCdlRedesSociales');

const buscarCdlRedSocialInput = document.getElementById('buscarCdlRedSocial');
const filtrarRedCdlRedSocialSelect = document.getElementById('filtrarRedCdlRedSocial');
const filtrarEstadoCdlRedSocialSelect = document.getElementById('filtrarEstadoCdlRedSocial');
const btnLimpiarFiltrosCdlRedSocial = document.getElementById('btnLimpiarFiltrosCdlRedSocial');

const registrosPorPaginaCdlRedesSocialesSelect = document.getElementById('registrosPorPaginaCdlRedesSociales');
const registrosPorPaginaCdlRedesSocialesInferiorSelect = document.getElementById('registrosPorPaginaCdlRedesSocialesInferior');

const paginacionCdlRedesSocialesSuperior = document.getElementById('paginacionCdlRedesSocialesSuperior');
const paginacionCdlRedesSocialesInferior = document.getElementById('paginacionCdlRedesSocialesInferior');

/*
|--------------------------------------------------------------------------
| Elementos del formulario de enlace
|--------------------------------------------------------------------------
*/

const btnNuevoCdlRedSocial = document.getElementById('btnNuevoCdlRedSocial');
const modalCdlRedSocial = document.getElementById('modalCdlRedSocial');
const formCdlRedSocial = document.getElementById('formCdlRedSocial');
const btnCerrarModalCdlRedSocial = document.getElementById('btnCerrarModalCdlRedSocial');
const btnCancelarCdlRedSocial = document.getElementById('btnCancelarCdlRedSocial');
const tituloModalCdlRedSocial = document.getElementById('tituloModalCdlRedSocial');
const descripcionModalCdlRedSocial = document.getElementById('descripcionModalCdlRedSocial');
const modoFormularioCdlRedSocial = document.getElementById('modoFormularioCdlRedSocial');
const cdlRedSocialId = document.getElementById('cdlRedSocialId');
const cdlRedSocialCdl = document.getElementById('cdlRedSocialCdl');
const cdlRedSocialRed = document.getElementById('cdlRedSocialRed');
const cdlRedSocialEnlace = document.getElementById('cdlRedSocialEnlace');
const cdlRedSocialEstado = document.getElementById('cdlRedSocialEstado');
const textoBtnGuardarCdlRedSocial = document.getElementById('textoBtnGuardarCdlRedSocial');
const iconoBtnGuardarCdlRedSocial = document.getElementById('iconoBtnGuardarCdlRedSocial');
const btnGuardarCdlRedSocial = document.getElementById('btnGuardarCdlRedSocial');
const mensajeFormularioCdlRedSocial = document.getElementById('mensajeFormularioCdlRedSocial');
const errorCdlRedSocialCdl = document.getElementById('errorCdlRedSocialCdl');
const errorCdlRedSocialRed = document.getElementById('errorCdlRedSocialRed');
const errorCdlRedSocialEnlace = document.getElementById('errorCdlRedSocialEnlace');

let elementoConFocoAntesDelModal = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de cambio de estado
|--------------------------------------------------------------------------
*/

const modalEstadoCdlRedSocial = document.getElementById('modalEstadoCdlRedSocial');
const btnCerrarModalEstadoCdlRedSocial = document.getElementById('btnCerrarModalEstadoCdlRedSocial');
const btnCancelarEstadoCdlRedSocial = document.getElementById('btnCancelarEstadoCdlRedSocial');
const btnConfirmarEstadoCdlRedSocial = document.getElementById('btnConfirmarEstadoCdlRedSocial');
const tituloModalEstadoCdlRedSocial = document.getElementById('tituloModalEstadoCdlRedSocial');
const descripcionModalEstadoCdlRedSocial = document.getElementById('descripcionModalEstadoCdlRedSocial');
const ayudaModalEstadoCdlRedSocial = document.getElementById('ayudaModalEstadoCdlRedSocial');
const iconoModalEstadoCdlRedSocial = document.getElementById('iconoModalEstadoCdlRedSocial');
const cdlRedSocialEstadoId = document.getElementById('cdlRedSocialEstadoId');
const cdlRedSocialNuevoEstado = document.getElementById('cdlRedSocialNuevoEstado');
const mensajeEstadoCdlRedSocial = document.getElementById('mensajeEstadoCdlRedSocial');
const textoBtnConfirmarEstadoCdlRedSocial = document.getElementById('textoBtnConfirmarEstadoCdlRedSocial');

let elementoConFocoAntesDelModalEstado = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de eliminación
|--------------------------------------------------------------------------
*/

const modalEliminarCdlRedSocial = document.getElementById('modalEliminarCdlRedSocial');
const btnCerrarModalEliminarCdlRedSocial = document.getElementById('btnCerrarModalEliminarCdlRedSocial');
const btnCancelarEliminarCdlRedSocial = document.getElementById('btnCancelarEliminarCdlRedSocial');
const btnConfirmarEliminarCdlRedSocial = document.getElementById('btnConfirmarEliminarCdlRedSocial');
const descripcionModalEliminarCdlRedSocial = document.getElementById('descripcionModalEliminarCdlRedSocial');
const cdlRedSocialEliminarId = document.getElementById('cdlRedSocialEliminarId');
const mensajeEliminarCdlRedSocial = document.getElementById('mensajeEliminarCdlRedSocial');
const textoBtnConfirmarEliminarCdlRedSocial = document.getElementById('textoBtnConfirmarEliminarCdlRedSocial');

let elementoConFocoAntesDelModalEliminar = null;

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarCdlRedesSociales();

async function iniciarCdlRedesSociales() {
    configurarEventos();
    await Promise.all([cargarOpciones(), cargarCdlRedesSociales()]);
}

/*
|--------------------------------------------------------------------------
| Configurar eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    document.addEventListener('click', controlarClickPaginacionCdlRedesSociales);

    buscarCdlRedSocialInput?.addEventListener('input', () => {
        paginaActualCdlRedesSociales = 1;
        aplicarFiltros();
    });

    filtrarRedCdlRedSocialSelect?.addEventListener('change', () => {
        paginaActualCdlRedesSociales = 1;
        aplicarFiltros();
    });

    filtrarEstadoCdlRedSocialSelect?.addEventListener('change', () => {
        paginaActualCdlRedesSociales = 1;
        aplicarFiltros();
    });

    btnLimpiarFiltrosCdlRedSocial?.addEventListener('click', limpiarFiltrosCdlRedSocial);

    registrosPorPaginaCdlRedesSocialesSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);
    registrosPorPaginaCdlRedesSocialesInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);

    btnNuevoCdlRedSocial?.addEventListener('click', abrirModalNuevoCdlRedSocial);
    btnCerrarModalCdlRedSocial?.addEventListener('click', cerrarModalCdlRedSocial);
    btnCancelarCdlRedSocial?.addEventListener('click', cerrarModalCdlRedSocial);

    cdlRedSocialCdl?.addEventListener('change', () => {
        cdlRedSocialCdl.classList.remove('is-invalid');
        if (errorCdlRedSocialCdl) errorCdlRedSocialCdl.textContent = '';
    });

    cdlRedSocialRed?.addEventListener('change', () => {
        cdlRedSocialRed.classList.remove('is-invalid');
        if (errorCdlRedSocialRed) errorCdlRedSocialRed.textContent = '';
    });

    cdlRedSocialEnlace?.addEventListener('input', () => {
        cdlRedSocialEnlace.classList.remove('is-invalid');
        if (errorCdlRedSocialEnlace) errorCdlRedSocialEnlace.textContent = '';
    });

    formCdlRedSocial?.addEventListener('submit', controlarEnvioFormulario);

    document.addEventListener('click', controlarClickDocumento);
    document.addEventListener('keydown', controlarTeclado);
    window.addEventListener('resize', cerrarMenusAcciones);

    btnCerrarModalEstadoCdlRedSocial?.addEventListener('click', cerrarModalEstadoCdlRedSocial);
    btnCancelarEstadoCdlRedSocial?.addEventListener('click', cerrarModalEstadoCdlRedSocial);
    btnConfirmarEstadoCdlRedSocial?.addEventListener('click', confirmarEstadoCdlRedSocial);

    btnCerrarModalEliminarCdlRedSocial?.addEventListener('click', () => cerrarModalEliminarCdlRedSocial());
    btnCancelarEliminarCdlRedSocial?.addEventListener('click', () => cerrarModalEliminarCdlRedSocial());
    btnConfirmarEliminarCdlRedSocial?.addEventListener('click', confirmarEliminacionCdlRedSocial);

    // Cerrar cualquier maintenance-modal al hacer clic en su fondo oscuro
    // (mismo patrón data-close-modal que categorias.js).
    document.addEventListener('click', (evento) => {
        const fondo = evento.target.closest('[data-close-modal]');
        if (!fondo) return;

        const cierres = {
            'cdl-red-social': cerrarModalCdlRedSocial,
            'estado-cdl-red-social': cerrarModalEstadoCdlRedSocial,
            'eliminar-cdl-red-social': () => cerrarModalEliminarCdlRedSocial(),
        };

        cierres[fondo.dataset.closeModal]?.();
    });
}

/*
|--------------------------------------------------------------------------
| Consultar colegios y redes sociales disponibles (para los <select>)
|--------------------------------------------------------------------------
*/

async function cargarOpciones() {
    try {
        const [respuestaCdls, respuestaRedes] = await Promise.all([
            fetch(`${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/cdl_redes_sociales?action=cdls`, { credentials: 'same-origin' }),
            fetch(`${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/cdl_redes_sociales?action=redes`, { credentials: 'same-origin' })
        ]);

        const resultadoCdls = await respuestaCdls.json();
        const resultadoRedes = await respuestaRedes.json();

        cdlsDisponibles = Array.isArray(resultadoCdls.data) ? resultadoCdls.data : [];
        redesDisponibles = Array.isArray(resultadoRedes.data) ? resultadoRedes.data : [];

        poblarSelectsDeOpciones();
    } catch (error) {
        console.error('Error al cargar los colegios y redes sociales disponibles:', error);
    }
}

function poblarSelectsDeOpciones() {
    const opcionesCdls = cdlsDisponibles
        .map((cdl) => `<option value="${escaparHtml(cdl.id)}">${escaparHtml(cdl.nombre)}</option>`)
        .join('');

    const opcionesRedes = redesDisponibles
        .map((red) => `<option value="${escaparHtml(red.id)}">${escaparHtml(red.nombre)}</option>`)
        .join('');

    if (cdlRedSocialCdl) {
        cdlRedSocialCdl.innerHTML = `<option value="">Selecciona un colegio...</option>${opcionesCdls}`;
    }

    if (cdlRedSocialRed) {
        cdlRedSocialRed.innerHTML = `<option value="">Selecciona una red social...</option>${opcionesRedes}`;
    }

    if (filtrarRedCdlRedSocialSelect) {
        filtrarRedCdlRedSocialSelect.innerHTML = `<option value="">Todas las redes</option>${opcionesRedes}`;
    }
}

/*
|--------------------------------------------------------------------------
| Consultar enlaces
|--------------------------------------------------------------------------
*/

async function cargarCdlRedesSociales() {
    mostrarEstadoCarga();

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/cdl_redes_sociales?action=listar`;

        const respuesta = await fetch(endpoint, {
            method: 'GET',
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los enlaces.');
        }

        cdlRedesSociales = Array.isArray(resultado.data) ? resultado.data : [];

        aplicarFiltros();
    } catch (error) {
        console.error('Error al cargar los enlaces:', error);
        mostrarEstadoError(error.message || 'No se pudieron cargar los enlaces.');
    }
}

/*
|--------------------------------------------------------------------------
| Aplicar búsqueda y filtros
|--------------------------------------------------------------------------
*/

function aplicarFiltros() {
    cerrarMenusAcciones();

    const textoBusqueda = normalizarTexto(buscarCdlRedSocialInput?.value ?? '');
    const redSeleccionada = String(filtrarRedCdlRedSocialSelect?.value ?? '');
    const estadoSeleccionado = String(filtrarEstadoCdlRedSocialSelect?.value ?? '');

    const filtradas = cdlRedesSociales.filter((enlace) => {
        const cdlNombre = normalizarTexto(enlace.cdlNombre);
        const rsNombre = normalizarTexto(enlace.rsNombre);
        const url = normalizarTexto(enlace.enlace);

        const coincideBusqueda =
            textoBusqueda === ''
            || cdlNombre.includes(textoBusqueda)
            || rsNombre.includes(textoBusqueda)
            || url.includes(textoBusqueda);

        const coincideRed =
            redSeleccionada === ''
            || String(enlace.rsId) === redSeleccionada;

        const coincideEstado =
            estadoSeleccionado === ''
            || String(enlace.estado) === estadoSeleccionado;

        return coincideBusqueda && coincideRed && coincideEstado;
    });

    cdlRedesSocialesFiltradasActuales = filtradas;

    const totalPaginas = obtenerTotalPaginasCdlRedesSociales();

    if (paginaActualCdlRedesSociales > totalPaginas) {
        paginaActualCdlRedesSociales = Math.max(totalPaginas, 1);
    }

    renderizarPaginaCdlRedesSociales();
}

/*
|--------------------------------------------------------------------------
| Limpiar filtros
|--------------------------------------------------------------------------
*/

function limpiarFiltrosCdlRedSocial() {
    if (buscarCdlRedSocialInput) buscarCdlRedSocialInput.value = '';
    if (filtrarRedCdlRedSocialSelect) filtrarRedCdlRedSocialSelect.value = '';
    if (filtrarEstadoCdlRedSocialSelect) filtrarEstadoCdlRedSocialSelect.value = '';

    paginaActualCdlRedesSociales = 1;

    aplicarFiltros();
}

/*
|--------------------------------------------------------------------------
| Paginación
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPagina(evento) {
    const valor = String(
        evento?.target?.value
        ?? registrosPorPaginaCdlRedesSocialesSelect?.value
        ?? 'todos'
    );

    registrosPorPaginaCdlRedesSociales = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaCdlRedesSocialesSelect) registrosPorPaginaCdlRedesSocialesSelect.value = valor;
    if (registrosPorPaginaCdlRedesSocialesInferiorSelect) registrosPorPaginaCdlRedesSocialesInferiorSelect.value = valor;

    paginaActualCdlRedesSociales = 1;

    renderizarPaginaCdlRedesSociales();
}

function renderizarPaginaCdlRedesSociales() {
    const totalResultados = cdlRedesSocialesFiltradasActuales.length;
    const totalPaginas = obtenerTotalPaginasCdlRedesSociales();

    if (paginaActualCdlRedesSociales > totalPaginas) {
        paginaActualCdlRedesSociales = Math.max(totalPaginas, 1);
    }

    let registrosPagina = cdlRedesSocialesFiltradasActuales;

    if (registrosPorPaginaCdlRedesSociales !== 'todos') {
        const limite = Number(registrosPorPaginaCdlRedesSociales);
        const inicio = (paginaActualCdlRedesSociales - 1) * limite;

        registrosPagina = cdlRedesSocialesFiltradasActuales.slice(inicio, inicio + limite);
    }

    renderizarCdlRedesSociales(registrosPagina);
    actualizarContadoresPaginados(totalResultados, cdlRedesSociales.length);
    renderizarPaginacionCdlRedesSociales(totalPaginas);
}

function obtenerTotalPaginasCdlRedesSociales() {
    if (registrosPorPaginaCdlRedesSociales === 'todos') return 1;

    const limite = Number(registrosPorPaginaCdlRedesSociales);

    if (limite <= 0) return 1;

    return Math.max(1, Math.ceil(cdlRedesSocialesFiltradasActuales.length / limite));
}

function cambiarPaginaCdlRedesSociales(pagina) {
    const totalPaginas = obtenerTotalPaginasCdlRedesSociales();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualCdlRedesSociales) return;

    paginaActualCdlRedesSociales = pagina;

    renderizarPaginaCdlRedesSociales();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionCdlRedesSociales(totalPaginas) {
    const html = crearControlesPaginacionCdlRedesSociales(totalPaginas);

    [paginacionCdlRedesSocialesSuperior, paginacionCdlRedesSocialesInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionCdlRedesSociales(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesCdlRedesSociales(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActualCdlRedesSociales;

        return `
            <button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}
            >${pagina}</button>
        `;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualCdlRedesSociales - 1}"
            aria-label="Página anterior" title="Página anterior" ${paginaActualCdlRedesSociales <= 1 ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>

        ${botones}

        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualCdlRedesSociales + 1}"
            aria-label="Página siguiente" title="Página siguiente" ${paginaActualCdlRedesSociales >= paginasDisponibles ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function obtenerPaginasVisiblesCdlRedesSociales(totalPaginas) {
    if (totalPaginas <= 5) return Array.from({ length: totalPaginas }, (_, i) => i + 1);
    if (paginaActualCdlRedesSociales <= 3) return [1, 2, 3, '...', totalPaginas];
    if (paginaActualCdlRedesSociales >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    return [1, '...', paginaActualCdlRedesSociales, '...', totalPaginas];
}

function controlarClickPaginacionCdlRedesSociales(evento) {
    const boton = evento.target.closest('[data-pagination-page]');

    if (!boton || boton.disabled) return;

    cambiarPaginaCdlRedesSociales(Number(boton.dataset.paginationPage));
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function renderizarCdlRedesSociales(registros) {
    if (!tablaCdlRedesSocialesBody) return;

    if (registros.length === 0) {
        tablaCdlRedesSocialesBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron enlaces.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaCdlRedesSocialesBody.innerHTML = registros.map(crearFilaCdlRedSocial).join('');
}

/*
|--------------------------------------------------------------------------
| Crear fila de enlace
|--------------------------------------------------------------------------
*/

function crearFilaCdlRedSocial(enlace) {
    const estaActivo = String(enlace.estado) === '1';

    const claseEstado = estaActivo ? 'status-badge--active' : 'status-badge--inactive';
    const accionEstado = estaActivo ? 'Desactivar' : 'Activar';
    const iconoEstado = estaActivo ? 'fa-solid fa-ban' : 'fa-solid fa-check';

    const permisos = window.cdlRedSocialPermissions ?? {};
    const id = escaparHtml(enlace.id);
    const cdlNombre = escaparHtml(enlace.cdlNombre);
    const rsNombre = escaparHtml(enlace.rsNombre);
    const url = String(enlace.enlace ?? '').trim();

    const celdaEnlace = url !== ''
        ? `<a href="${escaparHtml(url)}" target="_blank" rel="noopener noreferrer">${escaparHtml(url)}</a>`
        : '-';

    const botonEditar = permisos.canEdit
        ? `
            <button type="button" class="row-actions-button" data-action="editar" data-id="${id}" title="Editar enlace" aria-label="Editar enlace de ${rsNombre}">
                <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
            </button>
        `
        : '';

    const botonEstado = permisos.canChangeStatus
        ? `
            <button type="button" class="row-actions-button ${estaActivo ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}" data-action="cambiar-estado" data-id="${id}" title="${accionEstado}" aria-label="${accionEstado} enlace de ${rsNombre}">
                <i class="${iconoEstado}" aria-hidden="true"></i>
            </button>
        `
        : '';

    const botonEliminar = permisos.canDelete
        ? `
            <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${id}" title="Eliminar enlace" aria-label="Eliminar enlace de ${rsNombre}">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            </button>
        `
        : '';

    return `
        <tr>
            <td>${id}</td>
            <td class="category-name">${cdlNombre !== '' ? cdlNombre : '-'}</td>
            <td>${rsNombre !== '' ? rsNombre : '-'}</td>
            <td>${celdaEnlace}</td>
            <td><span class="status-badge ${claseEstado}">${escaparHtml(enlace.estado_texto)}</span></td>
            <td class="column-actions">
                <div class="row-actions row-actions--inline">
                    ${botonEditar}
                    ${botonEstado}
                    ${botonEliminar}
                </div>
            </td>
        </tr>
    `;
}

/*
|--------------------------------------------------------------------------
| Controlar clics del documento
|--------------------------------------------------------------------------
*/

function controlarClickDocumento(evento) {
    const elementoAccion = evento.target.closest('[data-action]');

    if (!elementoAccion) {
        cerrarMenusAcciones();
        return;
    }

    const accion = elementoAccion.dataset.action;
    const id = Number(elementoAccion.dataset.id);

    if (accion === 'editar') {
        cerrarMenusAcciones();
        seleccionarCdlRedSocialParaEditar(id);
        return;
    }

    if (accion === 'cambiar-estado') {
        cerrarMenusAcciones();
        seleccionarCdlRedSocialParaCambiarEstado(id);
        return;
    }

    if (accion === 'eliminar') {
        cerrarMenusAcciones();
        seleccionarCdlRedSocialParaEliminar(id);
    }
}

function cerrarMenusAcciones() {
    document.querySelectorAll('.row-actions-menu.is-open').forEach((menu) => {
        menu.classList.remove('is-open');
        menu.setAttribute('aria-hidden', 'true');
    });

    document.querySelectorAll('.row-actions-button[aria-expanded="true"]').forEach((boton) => {
        boton.setAttribute('aria-expanded', 'false');
    });
}

function controlarTeclado(evento) {
    if (evento.key !== 'Escape') return;

    if (modalEliminarCdlRedSocial && !modalEliminarCdlRedSocial.hidden) {
        cerrarModalEliminarCdlRedSocial();
        return;
    }

    if (modalEstadoCdlRedSocial && !modalEstadoCdlRedSocial.hidden) {
        cerrarModalEstadoCdlRedSocial();
        return;
    }

    if (modalCdlRedSocial && !modalCdlRedSocial.hidden) {
        cerrarModalCdlRedSocial();
        return;
    }

    cerrarMenusAcciones();
}

/*
|--------------------------------------------------------------------------
| Crear / editar enlace
|--------------------------------------------------------------------------
*/

function seleccionarCdlRedSocialParaEditar(id) {
    const enlace = obtenerCdlRedSocialPorId(id);

    if (!enlace) {
        console.error('No se encontró el enlace seleccionado.');
        return;
    }

    abrirModalEditarCdlRedSocial(enlace);
}

function abrirModalNuevoCdlRedSocial() {
    if (!modalCdlRedSocial || !formCdlRedSocial) return;

    elementoConFocoAntesDelModal = document.activeElement;

    formCdlRedSocial.reset();
    limpiarErroresFormularioCdlRedSocial();

    if (modoFormularioCdlRedSocial) modoFormularioCdlRedSocial.value = 'crear';
    if (cdlRedSocialId) cdlRedSocialId.value = '';
    if (cdlRedSocialEstado) cdlRedSocialEstado.checked = true;
    if (tituloModalCdlRedSocial) tituloModalCdlRedSocial.textContent = 'Nuevo enlace';
    if (descripcionModalCdlRedSocial) descripcionModalCdlRedSocial.textContent = 'Enlace de red social del colegio.';
    cambiarEstadoBotonGuardar(false);

    mostrarModalCdlRedSocial();
}

function abrirModalEditarCdlRedSocial(enlace) {
    if (!modalCdlRedSocial || !formCdlRedSocial) return;

    elementoConFocoAntesDelModal = document.activeElement;

    formCdlRedSocial.reset();
    limpiarErroresFormularioCdlRedSocial();

    if (modoFormularioCdlRedSocial) modoFormularioCdlRedSocial.value = 'editar';
    if (cdlRedSocialId) cdlRedSocialId.value = enlace.id;
    if (cdlRedSocialCdl) cdlRedSocialCdl.value = String(enlace.cdlId ?? '');
    if (cdlRedSocialRed) cdlRedSocialRed.value = String(enlace.rsId ?? '');
    if (cdlRedSocialEnlace) cdlRedSocialEnlace.value = enlace.enlace ?? '';
    if (cdlRedSocialEstado) cdlRedSocialEstado.checked = String(enlace.estado) === '1';
    if (tituloModalCdlRedSocial) tituloModalCdlRedSocial.textContent = 'Editar enlace';
    if (descripcionModalCdlRedSocial) descripcionModalCdlRedSocial.textContent = 'Actualiza los datos del enlace seleccionado.';
    cambiarEstadoBotonGuardar(false);

    mostrarModalCdlRedSocial();
}

function mostrarModalCdlRedSocial() {
    if (!modalCdlRedSocial) return;

    cerrarMenusAcciones();

    modalCdlRedSocial.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        cdlRedSocialCdl?.focus();
    }, 0);
}

function cerrarModalCdlRedSocial() {
    if (!modalCdlRedSocial) return;

    modalCdlRedSocial.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (elementoConFocoAntesDelModal instanceof HTMLElement) {
        elementoConFocoAntesDelModal.focus();
    }
}

/*
|--------------------------------------------------------------------------
| Envío del formulario
|--------------------------------------------------------------------------
*/

async function controlarEnvioFormulario(evento) {
    evento.preventDefault();

    limpiarErroresFormularioCdlRedSocial();

    const modo = modoFormularioCdlRedSocial?.value ?? 'crear';

    if (modo === 'editar') {
        const id = Number(cdlRedSocialId?.value ?? 0);

        if (id <= 0) {
            mostrarMensajeFormularioCdlRedSocial('No se pudo identificar el enlace seleccionado.');
            return;
        }
    }

    const cdlId = Number(cdlRedSocialCdl?.value ?? 0);
    const rsId = Number(cdlRedSocialRed?.value ?? 0);
    const enlace = String(cdlRedSocialEnlace?.value ?? '').trim();
    const estado = cdlRedSocialEstado?.checked ? 1 : 0;

    let formularioValido = true;

    if (cdlId <= 0) {
        mostrarErrorCampoCdlRedSocial(cdlRedSocialCdl, errorCdlRedSocialCdl, 'Selecciona un colegio.');
        formularioValido = false;
    }

    if (rsId <= 0) {
        mostrarErrorCampoCdlRedSocial(cdlRedSocialRed, errorCdlRedSocialRed, 'Selecciona una red social.');
        formularioValido = false;
    }

    if (enlace.length > 255) {
        mostrarErrorCampoCdlRedSocial(cdlRedSocialEnlace, errorCdlRedSocialEnlace, 'El enlace admite como máximo 255 caracteres.');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormularioCdlRedSocial('Revisa los campos señalados.');
        return;
    }

    if (modo === 'editar') {
        await actualizarCdlRedSocial({
            cdlrs_id: Number(cdlRedSocialId?.value ?? 0),
            cdl_id: cdlId,
            rs_id: rsId,
            cdlrs_enlace: enlace,
            cdlrs_estado: estado
        });
        return;
    }

    await crearCdlRedSocial({
        cdl_id: cdlId,
        rs_id: rsId,
        cdlrs_enlace: enlace,
        cdlrs_estado: estado
    });
}

/*
|--------------------------------------------------------------------------
| Registrar enlace
|--------------------------------------------------------------------------
*/

async function crearCdlRedSocial(datosEnlace) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/cdl_redes_sociales?action=crear`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(datosEnlace)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiCdlRedSocial(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo registrar el enlace.');
        }

        cerrarModalCdlRedSocial();
        await cargarCdlRedesSociales();
    } catch (error) {
        console.error('Error al registrar el enlace:', error);
        mostrarMensajeFormularioCdlRedSocial(error.message || 'No se pudo registrar el enlace.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

/*
|--------------------------------------------------------------------------
| Actualizar enlace
|--------------------------------------------------------------------------
*/

async function actualizarCdlRedSocial(datosEnlace) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/cdl_redes_sociales?action=actualizar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(datosEnlace)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiCdlRedSocial(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo actualizar el enlace.');
        }

        cerrarModalCdlRedSocial();
        await cargarCdlRedesSociales();
    } catch (error) {
        console.error('Error al actualizar el enlace:', error);
        mostrarMensajeFormularioCdlRedSocial(error.message || 'No se pudo actualizar el enlace.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function mostrarErroresApiCdlRedSocial(errors) {
    if (errors.cdl_id) {
        mostrarErrorCampoCdlRedSocial(cdlRedSocialCdl, errorCdlRedSocialCdl, errors.cdl_id);
    }

    if (errors.rs_id) {
        mostrarErrorCampoCdlRedSocial(cdlRedSocialRed, errorCdlRedSocialRed, errors.rs_id);
    }

    if (errors.cdlrs_enlace) {
        mostrarErrorCampoCdlRedSocial(cdlRedSocialEnlace, errorCdlRedSocialEnlace, errors.cdlrs_enlace);
    }
}

function mostrarErrorCampoCdlRedSocial(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormularioCdlRedSocial() {
    cdlRedSocialCdl?.classList.remove('is-invalid');
    cdlRedSocialRed?.classList.remove('is-invalid');
    cdlRedSocialEnlace?.classList.remove('is-invalid');

    if (errorCdlRedSocialCdl) errorCdlRedSocialCdl.textContent = '';
    if (errorCdlRedSocialRed) errorCdlRedSocialRed.textContent = '';
    if (errorCdlRedSocialEnlace) errorCdlRedSocialEnlace.textContent = '';

    if (mensajeFormularioCdlRedSocial) {
        mensajeFormularioCdlRedSocial.textContent = '';
        mensajeFormularioCdlRedSocial.hidden = true;
    }
}

function mostrarMensajeFormularioCdlRedSocial(mensaje) {
    if (!mensajeFormularioCdlRedSocial) return;

    mensajeFormularioCdlRedSocial.textContent = mensaje;
    mensajeFormularioCdlRedSocial.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarCdlRedSocial) return;

    btnGuardarCdlRedSocial.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título del
    // modal, así que el botón no repite el nombre del enlace.
    const texto = guardando ? 'Guardando...' : 'Aceptar';
    if (textoBtnGuardarCdlRedSocial) textoBtnGuardarCdlRedSocial.textContent = texto;
    btnGuardarCdlRedSocial.setAttribute('title', texto);
    if (iconoBtnGuardarCdlRedSocial) {
        iconoBtnGuardarCdlRedSocial.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Cambiar estado
|--------------------------------------------------------------------------
*/

function seleccionarCdlRedSocialParaCambiarEstado(id) {
    const enlace = obtenerCdlRedSocialPorId(id);

    if (!enlace) {
        console.error('No se encontró el enlace seleccionado.');
        return;
    }

    abrirModalEstadoCdlRedSocial(enlace);
}

function abrirModalEstadoCdlRedSocial(enlace) {
    if (!modalEstadoCdlRedSocial) return;

    elementoConFocoAntesDelModalEstado = document.activeElement;

    const estaActivo = String(enlace.estado) === '1';
    const nuevoEstado = estaActivo ? '0' : '1';
    const accion = estaActivo ? 'Desactivar' : 'Activar';

    if (cdlRedSocialEstadoId) cdlRedSocialEstadoId.value = String(enlace.id);
    if (cdlRedSocialNuevoEstado) cdlRedSocialNuevoEstado.value = nuevoEstado;
    if (tituloModalEstadoCdlRedSocial) tituloModalEstadoCdlRedSocial.textContent = `${accion} enlace`;

    if (descripcionModalEstadoCdlRedSocial) {
        descripcionModalEstadoCdlRedSocial.textContent = `¿Deseas ${accion.toLowerCase()} el enlace de "${enlace.rsNombre}"?`;
    }

    if (ayudaModalEstadoCdlRedSocial) {
        ayudaModalEstadoCdlRedSocial.textContent = estaActivo
            ? 'El enlace dejará de aparecer en los datos del colegio, pero conservará su información.'
            : 'El enlace volverá a aparecer en los datos del colegio.';
    }

    if (textoBtnConfirmarEstadoCdlRedSocial) textoBtnConfirmarEstadoCdlRedSocial.textContent = accion;

    configurarAparienciaModalEstado(nuevoEstado);
    limpiarMensajeEstadoCdlRedSocial();
    cerrarMenusAcciones();

    modalEstadoCdlRedSocial.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        btnConfirmarEstadoCdlRedSocial?.focus();
    }, 0);
}

function configurarAparienciaModalEstado(nuevoEstado) {
    const seVaAActivar = String(nuevoEstado) === '1';

    iconoModalEstadoCdlRedSocial?.classList.remove(
        'maintenance-confirmation-icon--activate',
        'maintenance-confirmation-icon--deactivate'
    );

    iconoModalEstadoCdlRedSocial?.classList.add(
        seVaAActivar ? 'maintenance-confirmation-icon--activate' : 'maintenance-confirmation-icon--deactivate'
    );

    if (iconoModalEstadoCdlRedSocial) {
        iconoModalEstadoCdlRedSocial.innerHTML = `
            <i class="fa-solid ${seVaAActivar ? 'fa-circle-check' : 'fa-circle-exclamation'}" aria-hidden="true"></i>
        `;
    }

    btnConfirmarEstadoCdlRedSocial?.classList.remove(
        'maintenance-primary-button--activate',
        'maintenance-primary-button--deactivate'
    );

    btnConfirmarEstadoCdlRedSocial?.classList.add(
        seVaAActivar ? 'maintenance-primary-button--activate' : 'maintenance-primary-button--deactivate'
    );
}

function cerrarModalEstadoCdlRedSocial() {
    if (!modalEstadoCdlRedSocial) return;

    modalEstadoCdlRedSocial.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    limpiarMensajeEstadoCdlRedSocial();

    if (cdlRedSocialEstadoId) cdlRedSocialEstadoId.value = '';
    if (cdlRedSocialNuevoEstado) cdlRedSocialNuevoEstado.value = '';

    if (elementoConFocoAntesDelModalEstado instanceof HTMLElement) {
        elementoConFocoAntesDelModalEstado.focus();
    }
}

async function confirmarEstadoCdlRedSocial() {
    const id = Number(cdlRedSocialEstadoId?.value ?? 0);
    const nuevoEstado = String(cdlRedSocialNuevoEstado?.value ?? '');
    const enlace = obtenerCdlRedSocialPorId(id);

    if (!enlace || !['0', '1'].includes(nuevoEstado)) {
        mostrarMensajeEstadoCdlRedSocial('No se pudo identificar la operación seleccionada.');
        return;
    }

    limpiarMensajeEstadoCdlRedSocial();
    cambiarEstadoBotonConfirmacion(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/cdl_redes_sociales?action=cambiar_estado`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ cdlrs_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cambiar el estado del enlace.');
        }

        cerrarModalEstadoCdlRedSocial();
        await cargarCdlRedesSociales();
    } catch (error) {
        console.error('Error al cambiar el estado del enlace:', error);
        mostrarMensajeEstadoCdlRedSocial(error.message || 'No se pudo cambiar el estado del enlace.');
    } finally {
        cambiarEstadoBotonConfirmacion(false);
    }
}

function cambiarEstadoBotonConfirmacion(procesando) {
    if (!btnConfirmarEstadoCdlRedSocial) return;

    btnConfirmarEstadoCdlRedSocial.disabled = procesando;

    if (!textoBtnConfirmarEstadoCdlRedSocial) return;

    const nuevoEstado = String(cdlRedSocialNuevoEstado?.value ?? '');
    const textoAccion = nuevoEstado === '1' ? 'Activar' : 'Desactivar';

    textoBtnConfirmarEstadoCdlRedSocial.textContent = procesando ? 'Procesando...' : textoAccion;
}

function mostrarMensajeEstadoCdlRedSocial(mensaje) {
    if (!mensajeEstadoCdlRedSocial) return;

    mensajeEstadoCdlRedSocial.textContent = mensaje;
    mensajeEstadoCdlRedSocial.hidden = false;
}

function limpiarMensajeEstadoCdlRedSocial() {
    if (!mensajeEstadoCdlRedSocial) return;

    mensajeEstadoCdlRedSocial.textContent = '';
    mensajeEstadoCdlRedSocial.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Eliminar enlace
|--------------------------------------------------------------------------
*/

function seleccionarCdlRedSocialParaEliminar(id) {
    const enlace = obtenerCdlRedSocialPorId(id);

    if (!enlace) {
        console.error('No se encontró el enlace seleccionado.');
        return;
    }

    abrirModalEliminarCdlRedSocial(enlace);
}

function abrirModalEliminarCdlRedSocial(enlace) {
    if (!modalEliminarCdlRedSocial) return;

    elementoConFocoAntesDelModalEliminar = document.activeElement;

    if (cdlRedSocialEliminarId) cdlRedSocialEliminarId.value = String(enlace.id);

    if (descripcionModalEliminarCdlRedSocial) {
        descripcionModalEliminarCdlRedSocial.textContent = `¿Deseas eliminar permanentemente el enlace de "${enlace.rsNombre}"?`;
    }

    limpiarMensajeEliminarCdlRedSocial();
    cerrarMenusAcciones();

    modalEliminarCdlRedSocial.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        btnConfirmarEliminarCdlRedSocial?.focus();
    }, 0);
}

function cerrarModalEliminarCdlRedSocial(forzarCierre = false) {
    if (btnConfirmarEliminarCdlRedSocial?.disabled && !forzarCierre) return;

    if (!modalEliminarCdlRedSocial) return;

    modalEliminarCdlRedSocial.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    limpiarMensajeEliminarCdlRedSocial();

    if (cdlRedSocialEliminarId) cdlRedSocialEliminarId.value = '';

    if (
        elementoConFocoAntesDelModalEliminar instanceof HTMLElement
        && document.body.contains(elementoConFocoAntesDelModalEliminar)
    ) {
        elementoConFocoAntesDelModalEliminar.focus();
    }

    elementoConFocoAntesDelModalEliminar = null;
}

async function confirmarEliminacionCdlRedSocial() {
    const id = Number(cdlRedSocialEliminarId?.value ?? 0);
    const enlace = obtenerCdlRedSocialPorId(id);

    if (!enlace) {
        mostrarMensajeEliminarCdlRedSocial('No se pudo identificar el enlace seleccionado.');
        return;
    }

    limpiarMensajeEliminarCdlRedSocial();
    cambiarEstadoBotonEliminar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/cdl_redes_sociales?action=eliminar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ cdlrs_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar el enlace.');
        }

        cambiarEstadoBotonEliminar(false);
        cerrarModalEliminarCdlRedSocial(true);

        await cargarCdlRedesSociales();
    } catch (error) {
        console.error('Error al eliminar el enlace:', error);
        mostrarMensajeEliminarCdlRedSocial(error.message || 'No se pudo eliminar el enlace.');
    } finally {
        cambiarEstadoBotonEliminar(false);
    }
}

function cambiarEstadoBotonEliminar(procesando) {
    if (!btnConfirmarEliminarCdlRedSocial) return;

    btnConfirmarEliminarCdlRedSocial.disabled = procesando;

    if (!textoBtnConfirmarEliminarCdlRedSocial) return;

    textoBtnConfirmarEliminarCdlRedSocial.textContent = procesando ? 'Eliminando...' : 'Eliminar';
}

function mostrarMensajeEliminarCdlRedSocial(mensaje) {
    if (!mensajeEliminarCdlRedSocial) return;

    mensajeEliminarCdlRedSocial.textContent = mensaje;
    mensajeEliminarCdlRedSocial.hidden = false;
}

function limpiarMensajeEliminarCdlRedSocial() {
    if (!mensajeEliminarCdlRedSocial) return;

    mensajeEliminarCdlRedSocial.textContent = '';
    mensajeEliminarCdlRedSocial.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Buscar enlace por ID
|--------------------------------------------------------------------------
*/

function obtenerCdlRedSocialPorId(id) {
    return cdlRedesSociales.find((enlace) => Number(enlace.id) === Number(id)) ?? null;
}

/*
|--------------------------------------------------------------------------
| Contadores
|--------------------------------------------------------------------------
*/

function actualizarContadoresPaginados(cantidadFiltrada, cantidadTotal) {
    if (totalCdlRedesSociales) {
        totalCdlRedesSociales.textContent =
            cantidadFiltrada === 1
                ? 'Se encontró 1 enlace.'
                : `Se encontraron ${cantidadFiltrada} enlaces.`;
    }

    if (!resumenCdlRedesSociales) return;

    if (cantidadFiltrada === 0) {
        resumenCdlRedesSociales.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaCdlRedesSociales === 'todos') {
        resumenCdlRedesSociales.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaCdlRedesSociales);
    const inicio = (paginaActualCdlRedesSociales - 1) * limite + 1;
    const fin = Math.min(paginaActualCdlRedesSociales * limite, cantidadFiltrada);

    resumenCdlRedesSociales.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

/*
|--------------------------------------------------------------------------
| Estados visuales
|--------------------------------------------------------------------------
*/

function mostrarEstadoCarga() {
    if (tablaCdlRedesSocialesBody) {
        tablaCdlRedesSocialesBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando enlaces...</span>
                </td>
            </tr>
        `;
    }

    if (totalCdlRedesSociales) totalCdlRedesSociales.textContent = 'Consultando enlaces...';
    if (resumenCdlRedesSociales) resumenCdlRedesSociales.textContent = 'Cargando registros...';
}

function mostrarEstadoError(mensaje) {
    if (tablaCdlRedesSocialesBody) {
        tablaCdlRedesSocialesBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }

    if (totalCdlRedesSociales) totalCdlRedesSociales.textContent = 'No se pudieron consultar los enlaces.';
    if (resumenCdlRedesSociales) resumenCdlRedesSociales.textContent = 'No hay información disponible.';
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/

function normalizarTexto(valor) {
    return String(valor ?? '')
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .trim()
        .toLowerCase();
}
})();
