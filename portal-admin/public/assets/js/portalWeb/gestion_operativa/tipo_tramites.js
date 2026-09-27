'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let tiposTramite = [];

let tiposTramiteFiltradosActuales = [];
let paginaActualTiposTramite = 1;
let registrosPorPaginaTiposTramite = 5;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaTiposTramiteBody = document.getElementById('tablaTiposTramiteBody');
const totalTiposTramite = document.getElementById('totalTiposTramite');
const resumenTiposTramite = document.getElementById('resumenTiposTramite');

const buscarTipoTramiteInput = document.getElementById('buscarTipoTramite');
const filtrarEstadoTipoTramiteSelect = document.getElementById('filtrarEstadoTipoTramite');
const btnLimpiarFiltrosTipoTramite = document.getElementById('btnLimpiarFiltrosTipoTramite');

const registrosPorPaginaTiposTramiteSelect = document.getElementById('registrosPorPaginaTiposTramite');
const registrosPorPaginaTiposTramiteInferiorSelect = document.getElementById('registrosPorPaginaTiposTramiteInferior');

const paginacionTiposTramiteSuperior = document.getElementById('paginacionTiposTramiteSuperior');
const paginacionTiposTramiteInferior = document.getElementById('paginacionTiposTramiteInferior');

/*
|--------------------------------------------------------------------------
| Elementos del formulario de tipo de trámite
|--------------------------------------------------------------------------
*/

const btnNuevoTipoTramite = document.getElementById('btnNuevoTipoTramite');
const modalTipoTramite = document.getElementById('modalTipoTramite');
const formTipoTramite = document.getElementById('formTipoTramite');
const btnCerrarModalTipoTramite = document.getElementById('btnCerrarModalTipoTramite');
const btnCancelarTipoTramite = document.getElementById('btnCancelarTipoTramite');
const tituloModalTipoTramite = document.getElementById('tituloModalTipoTramite');
const descripcionModalTipoTramite = document.getElementById('descripcionModalTipoTramite');
const modoFormularioTipoTramite = document.getElementById('modoFormularioTipoTramite');
const tipoTramiteId = document.getElementById('tipoTramiteId');
const tipoTramiteNombre = document.getElementById('tipoTramiteNombre');
const tipoTramiteGrupo = document.getElementById('tipoTramiteGrupo');
const tipoTramiteMonto = document.getElementById('tipoTramiteMonto');
const textoBtnGuardarTipoTramite = document.getElementById('textoBtnGuardarTipoTramite');
const iconoBtnGuardarTipoTramite = document.getElementById('iconoBtnGuardarTipoTramite');
const btnGuardarTipoTramite = document.getElementById('btnGuardarTipoTramite');
const mensajeFormularioTipoTramite = document.getElementById('mensajeFormularioTipoTramite');
const errorTipoTramiteNombre = document.getElementById('errorTipoTramiteNombre');
const errorTipoTramiteGrupo = document.getElementById('errorTipoTramiteGrupo');
const errorTipoTramiteMonto = document.getElementById('errorTipoTramiteMonto');

let elementoConFocoAntesDelModal = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de cambio de estado
|--------------------------------------------------------------------------
*/

const modalEstadoTipoTramite = document.getElementById('modalEstadoTipoTramite');
const btnCerrarModalEstadoTipoTramite = document.getElementById('btnCerrarModalEstadoTipoTramite');
const btnCancelarEstadoTipoTramite = document.getElementById('btnCancelarEstadoTipoTramite');
const btnConfirmarEstadoTipoTramite = document.getElementById('btnConfirmarEstadoTipoTramite');
const tituloModalEstadoTipoTramite = document.getElementById('tituloModalEstadoTipoTramite');
const descripcionModalEstadoTipoTramite = document.getElementById('descripcionModalEstadoTipoTramite');
const ayudaModalEstadoTipoTramite = document.getElementById('ayudaModalEstadoTipoTramite');
const iconoModalEstadoTipoTramite = document.getElementById('iconoModalEstadoTipoTramite');
const tipoTramiteEstadoId = document.getElementById('tipoTramiteEstadoId');
const tipoTramiteNuevoEstado = document.getElementById('tipoTramiteNuevoEstado');
const mensajeEstadoTipoTramite = document.getElementById('mensajeEstadoTipoTramite');
const textoBtnConfirmarEstadoTipoTramite = document.getElementById('textoBtnConfirmarEstadoTipoTramite');

let elementoConFocoAntesDelModalEstado = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de eliminación
|--------------------------------------------------------------------------
*/

const modalEliminarTipoTramite = document.getElementById('modalEliminarTipoTramite');
const btnCerrarModalEliminarTipoTramite = document.getElementById('btnCerrarModalEliminarTipoTramite');
const btnCancelarEliminarTipoTramite = document.getElementById('btnCancelarEliminarTipoTramite');
const btnConfirmarEliminarTipoTramite = document.getElementById('btnConfirmarEliminarTipoTramite');
const descripcionModalEliminarTipoTramite = document.getElementById('descripcionModalEliminarTipoTramite');
const tipoTramiteEliminarId = document.getElementById('tipoTramiteEliminarId');
const mensajeEliminarTipoTramite = document.getElementById('mensajeEliminarTipoTramite');
const textoBtnConfirmarEliminarTipoTramite = document.getElementById('textoBtnConfirmarEliminarTipoTramite');

let elementoConFocoAntesDelModalEliminar = null;

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarTiposTramite();

async function iniciarTiposTramite() {
    configurarEventos();
    await cargarTiposTramite();
}

/*
|--------------------------------------------------------------------------
| Configurar eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    document.addEventListener('click', controlarClickPaginacionTiposTramite);

    buscarTipoTramiteInput?.addEventListener('input', () => {
        paginaActualTiposTramite = 1;
        aplicarFiltros();
    });

    filtrarEstadoTipoTramiteSelect?.addEventListener('change', () => {
        paginaActualTiposTramite = 1;
        aplicarFiltros();
    });

    btnLimpiarFiltrosTipoTramite?.addEventListener('click', limpiarFiltrosTipoTramite);

    registrosPorPaginaTiposTramiteSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);
    registrosPorPaginaTiposTramiteInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);

    btnNuevoTipoTramite?.addEventListener('click', abrirModalNuevoTipoTramite);
    btnCerrarModalTipoTramite?.addEventListener('click', cerrarModalTipoTramite);
    btnCancelarTipoTramite?.addEventListener('click', cerrarModalTipoTramite);
    modalTipoTramite?.addEventListener('click', controlarClickModal);

    tipoTramiteNombre?.addEventListener('input', () => {
        tipoTramiteNombre.classList.remove('is-invalid');
        if (errorTipoTramiteNombre) errorTipoTramiteNombre.textContent = '';
    });

    tipoTramiteGrupo?.addEventListener('input', () => {
        tipoTramiteGrupo.classList.remove('is-invalid');
        if (errorTipoTramiteGrupo) errorTipoTramiteGrupo.textContent = '';
    });

    tipoTramiteMonto?.addEventListener('input', () => {
        tipoTramiteMonto.classList.remove('is-invalid');
        if (errorTipoTramiteMonto) errorTipoTramiteMonto.textContent = '';
    });

    formTipoTramite?.addEventListener('submit', controlarEnvioFormulario);

    document.addEventListener('click', controlarClickDocumento);
    document.addEventListener('keydown', controlarTeclado);
    window.addEventListener('resize', cerrarMenusAcciones);

    btnCerrarModalEstadoTipoTramite?.addEventListener('click', cerrarModalEstadoTipoTramite);
    btnCancelarEstadoTipoTramite?.addEventListener('click', cerrarModalEstadoTipoTramite);
    btnConfirmarEstadoTipoTramite?.addEventListener('click', confirmarEstadoTipoTramite);
    modalEstadoTipoTramite?.addEventListener('click', controlarClickModalEstadoTipoTramite);

    btnCerrarModalEliminarTipoTramite?.addEventListener('click', () => cerrarModalEliminarTipoTramite());
    btnCancelarEliminarTipoTramite?.addEventListener('click', () => cerrarModalEliminarTipoTramite());
    btnConfirmarEliminarTipoTramite?.addEventListener('click', confirmarEliminacionTipoTramite);
    modalEliminarTipoTramite?.addEventListener('click', controlarClickModalEliminarTipoTramite);
}

/*
|--------------------------------------------------------------------------
| Consultar tipos de trámite
|--------------------------------------------------------------------------
*/

async function cargarTiposTramite() {
    mostrarEstadoCarga();

    try {
        const endpoint = `${window.basePath}/portal-admin/api/portalweb/gestionoperativa/tipo_tramites?action=listar`;

        const respuesta = await fetch(endpoint, {
            method: 'GET',
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los tipos de trámite.');
        }

        tiposTramite = Array.isArray(resultado.data) ? resultado.data : [];

        aplicarFiltros();
    } catch (error) {
        console.error('Error al cargar los tipos de trámite:', error);
        mostrarEstadoError(error.message || 'No se pudieron cargar los tipos de trámite.');
    }
}

/*
|--------------------------------------------------------------------------
| Aplicar búsqueda y filtro
|--------------------------------------------------------------------------
*/

function aplicarFiltros() {
    cerrarMenusAcciones();

    const textoBusqueda = normalizarTexto(buscarTipoTramiteInput?.value ?? '');
    const estadoSeleccionado = String(filtrarEstadoTipoTramiteSelect?.value ?? '');

    const filtrados = tiposTramite.filter((tipo) => {
        const grupo = normalizarTexto(tipo.grupo);
        const nombre = normalizarTexto(tipo.nombre);

        const coincideBusqueda =
            textoBusqueda === ''
            || grupo.includes(textoBusqueda)
            || nombre.includes(textoBusqueda);

        const coincideEstado =
            estadoSeleccionado === ''
            || String(tipo.estado) === estadoSeleccionado;

        return coincideBusqueda && coincideEstado;
    });

    tiposTramiteFiltradosActuales = filtrados;

    const totalPaginas = obtenerTotalPaginasTiposTramite();

    if (paginaActualTiposTramite > totalPaginas) {
        paginaActualTiposTramite = Math.max(totalPaginas, 1);
    }

    renderizarPaginaTiposTramite();
}

/*
|--------------------------------------------------------------------------
| Limpiar filtros
|--------------------------------------------------------------------------
*/

function limpiarFiltrosTipoTramite() {
    if (buscarTipoTramiteInput) buscarTipoTramiteInput.value = '';
    if (filtrarEstadoTipoTramiteSelect) filtrarEstadoTipoTramiteSelect.value = '';

    paginaActualTiposTramite = 1;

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
        ?? registrosPorPaginaTiposTramiteSelect?.value
        ?? 'todos'
    );

    registrosPorPaginaTiposTramite = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaTiposTramiteSelect) registrosPorPaginaTiposTramiteSelect.value = valor;
    if (registrosPorPaginaTiposTramiteInferiorSelect) registrosPorPaginaTiposTramiteInferiorSelect.value = valor;

    paginaActualTiposTramite = 1;

    renderizarPaginaTiposTramite();
}

function renderizarPaginaTiposTramite() {
    const totalResultados = tiposTramiteFiltradosActuales.length;
    const totalPaginas = obtenerTotalPaginasTiposTramite();

    if (paginaActualTiposTramite > totalPaginas) {
        paginaActualTiposTramite = Math.max(totalPaginas, 1);
    }

    let registrosPagina = tiposTramiteFiltradosActuales;

    if (registrosPorPaginaTiposTramite !== 'todos') {
        const limite = Number(registrosPorPaginaTiposTramite);
        const inicio = (paginaActualTiposTramite - 1) * limite;

        registrosPagina = tiposTramiteFiltradosActuales.slice(inicio, inicio + limite);
    }

    renderizarTiposTramite(registrosPagina);
    actualizarContadoresPaginados(totalResultados, tiposTramite.length);
    renderizarPaginacionTiposTramite(totalPaginas);
}

function obtenerTotalPaginasTiposTramite() {
    if (registrosPorPaginaTiposTramite === 'todos') {
        return 1;
    }

    const limite = Number(registrosPorPaginaTiposTramite);

    if (limite <= 0) {
        return 1;
    }

    return Math.max(1, Math.ceil(tiposTramiteFiltradosActuales.length / limite));
}

function cambiarPaginaTiposTramite(pagina) {
    const totalPaginas = obtenerTotalPaginasTiposTramite();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualTiposTramite) {
        return;
    }

    paginaActualTiposTramite = pagina;

    renderizarPaginaTiposTramite();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionTiposTramite(totalPaginas) {
    const html = crearControlesPaginacionTiposTramite(totalPaginas);

    [paginacionTiposTramiteSuperior, paginacionTiposTramiteInferior].forEach((contenedor) => {
        if (!contenedor) return;

        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionTiposTramite(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesTiposTramite(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActualTiposTramite;

        return `
            <button
                type="button"
                class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}"
                aria-label="Ir a la página ${pagina}"
                ${activa ? 'aria-current="page"' : ''}
            >${pagina}</button>
        `;
    }).join('');

    return `
        <button
            type="button"
            class="maintenance-pagination__button"
            data-pagination-page="${paginaActualTiposTramite - 1}"
            aria-label="Página anterior"
            title="Página anterior"
            ${paginaActualTiposTramite <= 1 ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>

        ${botones}

        <button
            type="button"
            class="maintenance-pagination__button"
            data-pagination-page="${paginaActualTiposTramite + 1}"
            aria-label="Página siguiente"
            title="Página siguiente"
            ${paginaActualTiposTramite >= paginasDisponibles ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function obtenerPaginasVisiblesTiposTramite(totalPaginas) {
    if (totalPaginas <= 5) {
        return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    }

    if (paginaActualTiposTramite <= 3) {
        return [1, 2, 3, '...', totalPaginas];
    }

    if (paginaActualTiposTramite >= totalPaginas - 2) {
        return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    }

    return [1, '...', paginaActualTiposTramite, '...', totalPaginas];
}

function controlarClickPaginacionTiposTramite(evento) {
    const boton = evento.target.closest('[data-pagination-page]');

    if (!boton || boton.disabled) {
        return;
    }

    cambiarPaginaTiposTramite(Number(boton.dataset.paginationPage));
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function renderizarTiposTramite(registros) {
    if (!tablaTiposTramiteBody) {
        return;
    }

    if (registros.length === 0) {
        tablaTiposTramiteBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron tipos de trámite.</span>
                </td>
            </tr>
        `;

        return;
    }

    tablaTiposTramiteBody.innerHTML = registros.map(crearFilaTipoTramite).join('');
}

function formatearMonto(valor) {
    const numero = Number(valor);

    return 'S/ ' + (Number.isFinite(numero) ? numero : 0).toFixed(2);
}

function formatearFecha(valor) {
    if (!valor) {
        return '-';
    }

    const fecha = new Date(String(valor).replace(' ', 'T'));

    if (Number.isNaN(fecha.getTime())) {
        return '-';
    }

    return fecha.toLocaleString('es-PE', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function crearFilaTipoTramite(tipo) {
    const estaActivo = String(tipo.estado) === '1';

    const claseEstado = estaActivo ? 'status-badge--active' : 'status-badge--inactive';
    const accionEstado = estaActivo ? 'Desactivar' : 'Activar';
    const iconoEstado = estaActivo ? 'fa-solid fa-ban' : 'fa-solid fa-check';

    const permisos = window.tipoTramitesPermissions ?? {};

    const id = escaparHtml(tipo.id);
    const nombre = escaparHtml(tipo.nombre);
    const grupo = escaparHtml(tipo.grupo);

    const botonEditar = permisos.canEdit
        ? `
            <button type="button" class="row-actions-button" data-action="editar" data-id="${id}" title="Editar tipo de trámite" aria-label="Editar ${nombre}">
                <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
            </button>
        `
        : '';

    const botonEstado = permisos.canDisable
        ? `
            <button type="button" class="row-actions-button ${estaActivo ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}" data-action="cambiar-estado" data-id="${id}" title="${accionEstado}" aria-label="${accionEstado} ${nombre}">
                <i class="${iconoEstado}" aria-hidden="true"></i>
            </button>
        `
        : '';

    const botonEliminar = permisos.canDelete
        ? `
            <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${id}" title="Eliminar tipo de trámite" aria-label="Eliminar ${nombre}">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            </button>
        `
        : '';

    return `
        <tr>
            <td>${id}</td>
            <td>${grupo !== '' ? grupo : '-'}</td>
            <td class="category-name">${nombre}</td>
            <td>${formatearMonto(tipo.monto)}</td>
            <td><span class="status-badge ${claseEstado}">${escaparHtml(tipo.estado_texto)}</span></td>
            <td>${formatearFecha(tipo.fecha_creacion)}</td>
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
        seleccionarTipoTramiteParaEditar(id);
        return;
    }

    if (accion === 'cambiar-estado') {
        cerrarMenusAcciones();
        seleccionarTipoTramiteParaCambiarEstado(id);
        return;
    }

    if (accion === 'eliminar') {
        cerrarMenusAcciones();
        seleccionarTipoTramiteParaEliminar(id);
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
    if (evento.key !== 'Escape') {
        return;
    }

    if (modalEliminarTipoTramite && !modalEliminarTipoTramite.hidden) {
        cerrarModalEliminarTipoTramite();
        return;
    }

    if (modalEstadoTipoTramite && !modalEstadoTipoTramite.hidden) {
        cerrarModalEstadoTipoTramite();
        return;
    }

    if (modalTipoTramite && !modalTipoTramite.hidden) {
        cerrarModalTipoTramite();
        return;
    }

    cerrarMenusAcciones();
}

/*
|--------------------------------------------------------------------------
| Crear / editar tipo de trámite
|--------------------------------------------------------------------------
*/

function seleccionarTipoTramiteParaEditar(id) {
    const tipo = obtenerTipoTramitePorId(id);

    if (!tipo) {
        console.error('No se encontró el tipo de trámite seleccionado.');
        return;
    }

    abrirModalEditarTipoTramite(tipo);
}

function abrirModalNuevoTipoTramite() {
    if (!modalTipoTramite || !formTipoTramite) {
        return;
    }

    elementoConFocoAntesDelModal = document.activeElement;

    formTipoTramite.reset();
    limpiarErroresFormularioTipoTramite();

    if (modoFormularioTipoTramite) modoFormularioTipoTramite.value = 'crear';
    if (tipoTramiteId) tipoTramiteId.value = '';
    if (tipoTramiteMonto) tipoTramiteMonto.value = '0.00';
    if (tituloModalTipoTramite) tituloModalTipoTramite.textContent = 'Nuevo tipo de trámite';
    if (descripcionModalTipoTramite) descripcionModalTipoTramite.textContent = 'Completa los datos del tipo de trámite.';
    cambiarEstadoBotonGuardar(false);

    mostrarModalTipoTramite();
}

function abrirModalEditarTipoTramite(tipo) {
    if (!modalTipoTramite || !formTipoTramite) {
        return;
    }

    elementoConFocoAntesDelModal = document.activeElement;

    formTipoTramite.reset();
    limpiarErroresFormularioTipoTramite();

    if (modoFormularioTipoTramite) modoFormularioTipoTramite.value = 'editar';
    if (tipoTramiteId) tipoTramiteId.value = tipo.id;
    if (tipoTramiteNombre) tipoTramiteNombre.value = tipo.nombre ?? '';
    if (tipoTramiteGrupo) tipoTramiteGrupo.value = tipo.grupo ?? '';
    if (tipoTramiteMonto) tipoTramiteMonto.value = tipo.monto ?? '0.00';
    if (tituloModalTipoTramite) tituloModalTipoTramite.textContent = 'Editar tipo de trámite';
    if (descripcionModalTipoTramite) descripcionModalTipoTramite.textContent = 'Actualiza los datos del tipo de trámite seleccionado.';
    cambiarEstadoBotonGuardar(false);

    mostrarModalTipoTramite();
}

function mostrarModalTipoTramite() {
    if (!modalTipoTramite) {
        return;
    }

    cerrarMenusAcciones();

    modalTipoTramite.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        tipoTramiteNombre?.focus();
    }, 0);
}

function cerrarModalTipoTramite() {
    if (!modalTipoTramite) {
        return;
    }

    modalTipoTramite.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (elementoConFocoAntesDelModal instanceof HTMLElement) {
        elementoConFocoAntesDelModal.focus();
    }
}

function controlarClickModal(evento) {
    const cerrarDesdeFondo = evento.target.closest('[data-close-modal="tipo-tramite"]');

    if (cerrarDesdeFondo) {
        cerrarModalTipoTramite();
    }
}

/*
|--------------------------------------------------------------------------
| Envío del formulario
|--------------------------------------------------------------------------
*/

async function controlarEnvioFormulario(evento) {
    evento.preventDefault();

    limpiarErroresFormularioTipoTramite();

    const modo = modoFormularioTipoTramite?.value ?? 'crear';

    if (modo === 'editar') {
        const id = Number(tipoTramiteId?.value ?? 0);

        if (id <= 0) {
            mostrarMensajeFormularioTipoTramite('No se pudo identificar el tipo de trámite seleccionado.');
            return;
        }
    }

    const nombre = String(tipoTramiteNombre?.value ?? '').replace(/\s+/g, ' ').trim();
    const grupo = String(tipoTramiteGrupo?.value ?? '').replace(/\s+/g, ' ').trim();
    const monto = Number(tipoTramiteMonto?.value ?? 0);

    let formularioValido = true;

    if (nombre === '') {
        mostrarErrorCampoTipoTramite(tipoTramiteNombre, errorTipoTramiteNombre, 'Ingresa el nombre del trámite.');
        formularioValido = false;
    } else if (nombre.length > 255) {
        mostrarErrorCampoTipoTramite(tipoTramiteNombre, errorTipoTramiteNombre, 'El nombre admite como máximo 255 caracteres.');
        formularioValido = false;
    }

    if (grupo.length > 50) {
        mostrarErrorCampoTipoTramite(tipoTramiteGrupo, errorTipoTramiteGrupo, 'El grupo admite como máximo 50 caracteres.');
        formularioValido = false;
    }

    if (!Number.isFinite(monto) || monto < 0) {
        mostrarErrorCampoTipoTramite(tipoTramiteMonto, errorTipoTramiteMonto, 'Ingresa un monto válido.');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormularioTipoTramite('Revisa los campos señalados.');
        return;
    }

    const datos = {
        tit_nombre: nombre,
        tit_grupo: grupo,
        tit_monto: monto
    };

    if (modo === 'editar') {
        datos.tit_id = Number(tipoTramiteId?.value ?? 0);
        await actualizarTipoTramite(datos);
        return;
    }

    await crearTipoTramite(datos);
}

async function crearTipoTramite(datos) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/portalweb/gestionoperativa/tipo_tramites?action=crear`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(datos)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiTipoTramite(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo registrar el tipo de trámite.');
        }

        cerrarModalTipoTramite();
        await cargarTiposTramite();
    } catch (error) {
        console.error('Error al registrar el tipo de trámite:', error);
        mostrarMensajeFormularioTipoTramite(error.message || 'No se pudo registrar el tipo de trámite.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

async function actualizarTipoTramite(datos) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/portalweb/gestionoperativa/tipo_tramites?action=actualizar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(datos)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiTipoTramite(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo actualizar el tipo de trámite.');
        }

        cerrarModalTipoTramite();
        await cargarTiposTramite();
    } catch (error) {
        console.error('Error al actualizar el tipo de trámite:', error);
        mostrarMensajeFormularioTipoTramite(error.message || 'No se pudo actualizar el tipo de trámite.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function mostrarErroresApiTipoTramite(errors) {
    if (errors.tit_nombre) {
        mostrarErrorCampoTipoTramite(tipoTramiteNombre, errorTipoTramiteNombre, errors.tit_nombre);
    }

    if (errors.tit_grupo) {
        mostrarErrorCampoTipoTramite(tipoTramiteGrupo, errorTipoTramiteGrupo, errors.tit_grupo);
    }

    if (errors.tit_monto) {
        mostrarErrorCampoTipoTramite(tipoTramiteMonto, errorTipoTramiteMonto, errors.tit_monto);
    }
}

function mostrarErrorCampoTipoTramite(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormularioTipoTramite() {
    tipoTramiteNombre?.classList.remove('is-invalid');
    tipoTramiteGrupo?.classList.remove('is-invalid');
    tipoTramiteMonto?.classList.remove('is-invalid');

    if (errorTipoTramiteNombre) errorTipoTramiteNombre.textContent = '';
    if (errorTipoTramiteGrupo) errorTipoTramiteGrupo.textContent = '';
    if (errorTipoTramiteMonto) errorTipoTramiteMonto.textContent = '';

    if (mensajeFormularioTipoTramite) {
        mensajeFormularioTipoTramite.textContent = '';
        mensajeFormularioTipoTramite.hidden = true;
    }
}

function mostrarMensajeFormularioTipoTramite(mensaje) {
    if (!mensajeFormularioTipoTramite) {
        return;
    }

    mensajeFormularioTipoTramite.textContent = mensaje;
    mensajeFormularioTipoTramite.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarTipoTramite) {
        return;
    }

    btnGuardarTipoTramite.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título del
    // modal, así que el botón no repite el nombre del tipo.
    const texto = guardando ? 'Guardando...' : 'Aceptar';
    if (textoBtnGuardarTipoTramite) textoBtnGuardarTipoTramite.textContent = texto;
    btnGuardarTipoTramite.setAttribute('title', texto);
    if (iconoBtnGuardarTipoTramite) {
        iconoBtnGuardarTipoTramite.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Cambiar estado
|--------------------------------------------------------------------------
*/

function seleccionarTipoTramiteParaCambiarEstado(id) {
    const tipo = obtenerTipoTramitePorId(id);

    if (!tipo) {
        console.error('No se encontró el tipo de trámite seleccionado.');
        return;
    }

    abrirModalEstadoTipoTramite(tipo);
}

function abrirModalEstadoTipoTramite(tipo) {
    if (!modalEstadoTipoTramite) {
        return;
    }

    elementoConFocoAntesDelModalEstado = document.activeElement;

    const estaActivo = String(tipo.estado) === '1';
    const nuevoEstado = estaActivo ? '0' : '1';
    const accion = estaActivo ? 'Desactivar' : 'Activar';

    if (tipoTramiteEstadoId) tipoTramiteEstadoId.value = String(tipo.id);
    if (tipoTramiteNuevoEstado) tipoTramiteNuevoEstado.value = nuevoEstado;

    if (tituloModalEstadoTipoTramite) tituloModalEstadoTipoTramite.textContent = `${accion} tipo de trámite`;

    if (descripcionModalEstadoTipoTramite) {
        descripcionModalEstadoTipoTramite.textContent =
            `¿Deseas ${accion.toLowerCase()} el tipo de trámite "${tipo.nombre}"?`;
    }

    if (ayudaModalEstadoTipoTramite) {
        ayudaModalEstadoTipoTramite.textContent = estaActivo
            ? 'Dejará de estar disponible para nuevas solicitudes, pero conservará sus relaciones existentes.'
            : 'Volverá a estar disponible para nuevas solicitudes.';
    }

    if (textoBtnConfirmarEstadoTipoTramite) textoBtnConfirmarEstadoTipoTramite.textContent = accion;

    configurarAparienciaModalEstado(nuevoEstado);
    limpiarMensajeEstadoTipoTramite();
    cerrarMenusAcciones();

    modalEstadoTipoTramite.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        btnConfirmarEstadoTipoTramite?.focus();
    }, 0);
}

function configurarAparienciaModalEstado(nuevoEstado) {
    const seVaAActivar = String(nuevoEstado) === '1';

    iconoModalEstadoTipoTramite?.classList.remove(
        'maintenance-confirmation-icon--activate',
        'maintenance-confirmation-icon--deactivate'
    );

    iconoModalEstadoTipoTramite?.classList.add(
        seVaAActivar ? 'maintenance-confirmation-icon--activate' : 'maintenance-confirmation-icon--deactivate'
    );

    if (iconoModalEstadoTipoTramite) {
        iconoModalEstadoTipoTramite.innerHTML = `
            <i class="fa-solid ${seVaAActivar ? 'fa-circle-check' : 'fa-circle-exclamation'}" aria-hidden="true"></i>
        `;
    }

    btnConfirmarEstadoTipoTramite?.classList.remove(
        'maintenance-primary-button--activate',
        'maintenance-primary-button--deactivate'
    );

    btnConfirmarEstadoTipoTramite?.classList.add(
        seVaAActivar ? 'maintenance-primary-button--activate' : 'maintenance-primary-button--deactivate'
    );
}

function cerrarModalEstadoTipoTramite() {
    if (!modalEstadoTipoTramite) {
        return;
    }

    modalEstadoTipoTramite.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    limpiarMensajeEstadoTipoTramite();

    if (tipoTramiteEstadoId) tipoTramiteEstadoId.value = '';
    if (tipoTramiteNuevoEstado) tipoTramiteNuevoEstado.value = '';

    if (elementoConFocoAntesDelModalEstado instanceof HTMLElement) {
        elementoConFocoAntesDelModalEstado.focus();
    }
}

function controlarClickModalEstadoTipoTramite(evento) {
    const cerrarDesdeFondo = evento.target.closest('[data-close-modal="estado-tipo-tramite"]');

    if (cerrarDesdeFondo) {
        cerrarModalEstadoTipoTramite();
    }
}

async function confirmarEstadoTipoTramite() {
    const id = Number(tipoTramiteEstadoId?.value ?? 0);
    const nuevoEstado = String(tipoTramiteNuevoEstado?.value ?? '');
    const tipo = obtenerTipoTramitePorId(id);

    if (!tipo || !['0', '1'].includes(nuevoEstado)) {
        mostrarMensajeEstadoTipoTramite('No se pudo identificar la operación seleccionada.');
        return;
    }

    limpiarMensajeEstadoTipoTramite();
    cambiarEstadoBotonConfirmacion(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/portalweb/gestionoperativa/tipo_tramites?action=cambiar_estado`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ tit_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cambiar el estado del tipo de trámite.');
        }

        cerrarModalEstadoTipoTramite();
        await cargarTiposTramite();
    } catch (error) {
        console.error('Error al cambiar el estado del tipo de trámite:', error);
        mostrarMensajeEstadoTipoTramite(error.message || 'No se pudo cambiar el estado del tipo de trámite.');
    } finally {
        cambiarEstadoBotonConfirmacion(false);
    }
}

function cambiarEstadoBotonConfirmacion(procesando) {
    if (!btnConfirmarEstadoTipoTramite) {
        return;
    }

    btnConfirmarEstadoTipoTramite.disabled = procesando;

    if (!textoBtnConfirmarEstadoTipoTramite) {
        return;
    }

    const nuevoEstado = String(tipoTramiteNuevoEstado?.value ?? '');
    const textoAccion = nuevoEstado === '1' ? 'Activar' : 'Desactivar';

    textoBtnConfirmarEstadoTipoTramite.textContent = procesando ? 'Procesando...' : textoAccion;
}

function mostrarMensajeEstadoTipoTramite(mensaje) {
    if (!mensajeEstadoTipoTramite) {
        return;
    }

    mensajeEstadoTipoTramite.textContent = mensaje;
    mensajeEstadoTipoTramite.hidden = false;
}

function limpiarMensajeEstadoTipoTramite() {
    if (!mensajeEstadoTipoTramite) {
        return;
    }

    mensajeEstadoTipoTramite.textContent = '';
    mensajeEstadoTipoTramite.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Eliminar tipo de trámite
|--------------------------------------------------------------------------
*/

function seleccionarTipoTramiteParaEliminar(id) {
    const tipo = obtenerTipoTramitePorId(id);

    if (!tipo) {
        console.error('No se encontró el tipo de trámite seleccionado.');
        return;
    }

    abrirModalEliminarTipoTramite(tipo);
}

function abrirModalEliminarTipoTramite(tipo) {
    if (!modalEliminarTipoTramite) {
        return;
    }

    elementoConFocoAntesDelModalEliminar = document.activeElement;

    if (tipoTramiteEliminarId) tipoTramiteEliminarId.value = String(tipo.id);

    if (descripcionModalEliminarTipoTramite) {
        descripcionModalEliminarTipoTramite.textContent =
            `¿Deseas eliminar permanentemente el tipo de trámite "${tipo.nombre}"?`;
    }

    limpiarMensajeEliminarTipoTramite();
    cerrarMenusAcciones();

    modalEliminarTipoTramite.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        btnConfirmarEliminarTipoTramite?.focus();
    }, 0);
}

function cerrarModalEliminarTipoTramite(forzarCierre = false) {
    if (btnConfirmarEliminarTipoTramite?.disabled && !forzarCierre) {
        return;
    }

    if (!modalEliminarTipoTramite) {
        return;
    }

    modalEliminarTipoTramite.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    limpiarMensajeEliminarTipoTramite();

    if (tipoTramiteEliminarId) tipoTramiteEliminarId.value = '';

    if (
        elementoConFocoAntesDelModalEliminar instanceof HTMLElement
        && document.body.contains(elementoConFocoAntesDelModalEliminar)
    ) {
        elementoConFocoAntesDelModalEliminar.focus();
    }

    elementoConFocoAntesDelModalEliminar = null;
}

function controlarClickModalEliminarTipoTramite(evento) {
    const cerrarDesdeFondo = evento.target.closest('[data-close-modal="eliminar-tipo-tramite"]');

    if (cerrarDesdeFondo) {
        cerrarModalEliminarTipoTramite();
    }
}

async function confirmarEliminacionTipoTramite() {
    const id = Number(tipoTramiteEliminarId?.value ?? 0);
    const tipo = obtenerTipoTramitePorId(id);

    if (!tipo) {
        mostrarMensajeEliminarTipoTramite('No se pudo identificar el tipo de trámite seleccionado.');
        return;
    }

    limpiarMensajeEliminarTipoTramite();
    cambiarEstadoBotonEliminar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/portalweb/gestionoperativa/tipo_tramites?action=eliminar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ tit_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar el tipo de trámite.');
        }

        cambiarEstadoBotonEliminar(false);
        cerrarModalEliminarTipoTramite(true);

        await cargarTiposTramite();
    } catch (error) {
        console.error('Error al eliminar el tipo de trámite:', error);
        mostrarMensajeEliminarTipoTramite(error.message || 'No se pudo eliminar el tipo de trámite.');
    } finally {
        cambiarEstadoBotonEliminar(false);
    }
}

function cambiarEstadoBotonEliminar(procesando) {
    if (!btnConfirmarEliminarTipoTramite) {
        return;
    }

    btnConfirmarEliminarTipoTramite.disabled = procesando;

    if (!textoBtnConfirmarEliminarTipoTramite) {
        return;
    }

    textoBtnConfirmarEliminarTipoTramite.textContent = procesando ? 'Eliminando...' : 'Eliminar';
}

function mostrarMensajeEliminarTipoTramite(mensaje) {
    if (!mensajeEliminarTipoTramite) {
        return;
    }

    mensajeEliminarTipoTramite.textContent = mensaje;
    mensajeEliminarTipoTramite.hidden = false;
}

function limpiarMensajeEliminarTipoTramite() {
    if (!mensajeEliminarTipoTramite) {
        return;
    }

    mensajeEliminarTipoTramite.textContent = '';
    mensajeEliminarTipoTramite.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Buscar tipo de trámite por ID
|--------------------------------------------------------------------------
*/

function obtenerTipoTramitePorId(id) {
    return tiposTramite.find((tipo) => Number(tipo.id) === Number(id)) ?? null;
}

/*
|--------------------------------------------------------------------------
| Contadores
|--------------------------------------------------------------------------
*/

function actualizarContadoresPaginados(cantidadFiltrada, cantidadTotal) {
    if (totalTiposTramite) {
        totalTiposTramite.textContent =
            cantidadFiltrada === 1
                ? 'Se encontró 1 tipo de trámite.'
                : `Se encontraron ${cantidadFiltrada} tipos de trámite.`;
    }

    if (!resumenTiposTramite) {
        return;
    }

    if (cantidadFiltrada === 0) {
        resumenTiposTramite.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaTiposTramite === 'todos') {
        resumenTiposTramite.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaTiposTramite);
    const inicio = (paginaActualTiposTramite - 1) * limite + 1;
    const fin = Math.min(paginaActualTiposTramite * limite, cantidadFiltrada);

    resumenTiposTramite.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

/*
|--------------------------------------------------------------------------
| Estados visuales
|--------------------------------------------------------------------------
*/

function mostrarEstadoCarga() {
    if (tablaTiposTramiteBody) {
        tablaTiposTramiteBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando tipos de trámite...</span>
                </td>
            </tr>
        `;
    }

    if (totalTiposTramite) totalTiposTramite.textContent = 'Consultando tipos de trámite...';
    if (resumenTiposTramite) resumenTiposTramite.textContent = 'Cargando registros...';
}

function mostrarEstadoError(mensaje) {
    if (tablaTiposTramiteBody) {
        tablaTiposTramiteBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }

    if (totalTiposTramite) totalTiposTramite.textContent = 'No se pudieron consultar los tipos de trámite.';
    if (resumenTiposTramite) resumenTiposTramite.textContent = 'No hay información disponible.';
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
