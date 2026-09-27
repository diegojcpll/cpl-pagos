'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let estadosCiviles = [];

let estadosCivilesFiltradasActuales = [];
let paginaActualEstadosCiviles = 1;
let registrosPorPaginaEstadosCiviles = 5;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaEstadosCivilesBody = document.getElementById('tablaEstadosCivilesBody');
const totalEstadosCiviles = document.getElementById('totalEstadosCiviles');
const resumenEstadosCiviles = document.getElementById('resumenEstadosCiviles');

const buscarEstadoCivilInput = document.getElementById('buscarEstadoCivil');
const filtrarEstadoEstadoCivilSelect = document.getElementById('filtrarEstadoEstadoCivil');
const btnLimpiarFiltrosEstadoCivil = document.getElementById('btnLimpiarFiltrosEstadoCivil');

const registrosPorPaginaEstadosCivilesSelect = document.getElementById('registrosPorPaginaEstadosCiviles');
const registrosPorPaginaEstadosCivilesInferiorSelect = document.getElementById('registrosPorPaginaEstadosCivilesInferior');

const paginacionEstadosCivilesSuperior = document.getElementById('paginacionEstadosCivilesSuperior');
const paginacionEstadosCivilesInferior = document.getElementById('paginacionEstadosCivilesInferior');

/*
|--------------------------------------------------------------------------
| Elementos del formulario de estadoCivil
|--------------------------------------------------------------------------
*/

const btnNuevoEstadoCivil = document.getElementById('btnNuevoEstadoCivil');
const modalEstadoCivil = document.getElementById('modalEstadoCivil');
const formEstadoCivil = document.getElementById('formEstadoCivil');
const btnCerrarModalEstadoCivil = document.getElementById('btnCerrarModalEstadoCivil');
const btnCancelarEstadoCivil = document.getElementById('btnCancelarEstadoCivil');
const tituloModalEstadoCivil = document.getElementById('tituloModalEstadoCivil');
const descripcionModalEstadoCivil = document.getElementById('descripcionModalEstadoCivil');
const modoFormularioEstadoCivil = document.getElementById('modoFormularioEstadoCivil');
const estadoCivilId = document.getElementById('estadoCivilId');
const estadoCivilNombre = document.getElementById('estadoCivilNombre');
const estadoCivilAbreviatura = document.getElementById('estadoCivilAbreviatura');
const estadoCivilEstado = document.getElementById('estadoCivilEstado');
const textoBtnGuardarEstadoCivil = document.getElementById('textoBtnGuardarEstadoCivil');
const iconoBtnGuardarEstadoCivil = document.getElementById('iconoBtnGuardarEstadoCivil');
const btnGuardarEstadoCivil = document.getElementById('btnGuardarEstadoCivil');
const mensajeFormularioEstadoCivil = document.getElementById('mensajeFormularioEstadoCivil');
const errorEstadoCivilNombre = document.getElementById('errorEstadoCivilNombre');
const errorEstadoCivilAbreviatura = document.getElementById('errorEstadoCivilAbreviatura');

let elementoConFocoAntesDelModal = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de cambio de estado
|--------------------------------------------------------------------------
*/

const modalEstadoEstadoCivil = document.getElementById('modalEstadoEstadoCivil');
const btnCerrarModalEstadoEstadoCivil = document.getElementById('btnCerrarModalEstadoEstadoCivil');
const btnCancelarEstadoEstadoCivil = document.getElementById('btnCancelarEstadoEstadoCivil');
const btnConfirmarEstadoEstadoCivil = document.getElementById('btnConfirmarEstadoEstadoCivil');
const tituloModalEstadoEstadoCivil = document.getElementById('tituloModalEstadoEstadoCivil');
const descripcionModalEstadoEstadoCivil = document.getElementById('descripcionModalEstadoEstadoCivil');
const ayudaModalEstadoEstadoCivil = document.getElementById('ayudaModalEstadoEstadoCivil');
const iconoModalEstadoEstadoCivil = document.getElementById('iconoModalEstadoEstadoCivil');
const estadoCivilEstadoId = document.getElementById('estadoCivilEstadoId');
const estadoCivilNuevoEstado = document.getElementById('estadoCivilNuevoEstado');
const mensajeEstadoEstadoCivil = document.getElementById('mensajeEstadoEstadoCivil');
const textoBtnConfirmarEstadoEstadoCivil = document.getElementById('textoBtnConfirmarEstadoEstadoCivil');

let elementoConFocoAntesDelModalEstado = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de eliminación
|--------------------------------------------------------------------------
*/

const modalEliminarEstadoCivil = document.getElementById('modalEliminarEstadoCivil');
const btnCerrarModalEliminarEstadoCivil = document.getElementById('btnCerrarModalEliminarEstadoCivil');
const btnCancelarEliminarEstadoCivil = document.getElementById('btnCancelarEliminarEstadoCivil');
const btnConfirmarEliminarEstadoCivil = document.getElementById('btnConfirmarEliminarEstadoCivil');
const descripcionModalEliminarEstadoCivil = document.getElementById('descripcionModalEliminarEstadoCivil');
const estadoCivilEliminarId = document.getElementById('estadoCivilEliminarId');
const mensajeEliminarEstadoCivil = document.getElementById('mensajeEliminarEstadoCivil');
const textoBtnConfirmarEliminarEstadoCivil = document.getElementById('textoBtnConfirmarEliminarEstadoCivil');

let elementoConFocoAntesDelModalEliminar = null;

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarEstadosCiviles();

async function iniciarEstadosCiviles() {
    configurarEventos();
    await cargarEstadosCiviles();
}

/*
|--------------------------------------------------------------------------
| Configurar eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    document.addEventListener('click', controlarClickPaginacionEstadosCiviles);

    buscarEstadoCivilInput?.addEventListener('input', () => {
        paginaActualEstadosCiviles = 1;
        aplicarFiltros();
    });

    filtrarEstadoEstadoCivilSelect?.addEventListener('change', () => {
        paginaActualEstadosCiviles = 1;
        aplicarFiltros();
    });

    btnLimpiarFiltrosEstadoCivil?.addEventListener('click', limpiarFiltrosEstadoCivil);

    registrosPorPaginaEstadosCivilesSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);
    registrosPorPaginaEstadosCivilesInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);

    btnNuevoEstadoCivil?.addEventListener('click', abrirModalNuevoEstadoCivil);
    btnCerrarModalEstadoCivil?.addEventListener('click', cerrarModalEstadoCivil);
    btnCancelarEstadoCivil?.addEventListener('click', cerrarModalEstadoCivil);

    estadoCivilNombre?.addEventListener('input', () => {
        estadoCivilNombre.classList.remove('is-invalid');
        if (errorEstadoCivilNombre) errorEstadoCivilNombre.textContent = '';
    });

    estadoCivilAbreviatura?.addEventListener('input', (evento) => {
        evento.target.value = evento.target.value.toUpperCase();
        estadoCivilAbreviatura.classList.remove('is-invalid');
        if (errorEstadoCivilAbreviatura) errorEstadoCivilAbreviatura.textContent = '';
    });

    formEstadoCivil?.addEventListener('submit', controlarEnvioFormulario);

    document.addEventListener('click', controlarClickDocumento);
    document.addEventListener('keydown', controlarTeclado);
    window.addEventListener('resize', cerrarMenusAcciones);

    btnCerrarModalEstadoEstadoCivil?.addEventListener('click', cerrarModalEstadoEstadoCivil);
    btnCancelarEstadoEstadoCivil?.addEventListener('click', cerrarModalEstadoEstadoCivil);
    btnConfirmarEstadoEstadoCivil?.addEventListener('click', confirmarEstadoEstadoCivil);

    btnCerrarModalEliminarEstadoCivil?.addEventListener('click', () => cerrarModalEliminarEstadoCivil());
    btnCancelarEliminarEstadoCivil?.addEventListener('click', () => cerrarModalEliminarEstadoCivil());
    btnConfirmarEliminarEstadoCivil?.addEventListener('click', confirmarEliminacionEstadoCivil);

    // Cerrar cualquier maintenance-modal al hacer clic en su fondo oscuro
    // (mismo patrón data-close-modal que categorias.js).
    document.addEventListener('click', (evento) => {
        const fondo = evento.target.closest('[data-close-modal]');
        if (!fondo) return;

        const cierres = {
            'estado-civil': cerrarModalEstadoCivil,
            'cambiar-estado-civil': cerrarModalEstadoEstadoCivil,
            'eliminar-estado-civil': () => cerrarModalEliminarEstadoCivil(),
        };

        cierres[fondo.dataset.closeModal]?.();
    });
}

/*
|--------------------------------------------------------------------------
| Consultar estadosCiviles
|--------------------------------------------------------------------------
*/

async function cargarEstadosCiviles() {
    mostrarEstadoCarga();

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/estado_civil?action=listar`;

        const respuesta = await fetch(endpoint, {
            method: 'GET',
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los estados civiles.');
        }

        estadosCiviles = Array.isArray(resultado.data) ? resultado.data : [];

        aplicarFiltros();
    } catch (error) {
        console.error('Error al cargar los estados civiles:', error);
        mostrarEstadoError(error.message || 'No se pudieron cargar los estados civiles.');
    }
}

/*
|--------------------------------------------------------------------------
| Aplicar búsqueda y filtro
|--------------------------------------------------------------------------
*/

function aplicarFiltros() {
    cerrarMenusAcciones();

    const textoBusqueda = normalizarTexto(buscarEstadoCivilInput?.value ?? '');
    const estadoSeleccionado = String(filtrarEstadoEstadoCivilSelect?.value ?? '');

    const filtradas = estadosCiviles.filter((estadoCivil) => {
        const nombre = normalizarTexto(estadoCivil.nombre);
        const abreviatura = normalizarTexto(estadoCivil.abreviatura);

        const coincideBusqueda =
            textoBusqueda === ''
            || nombre.includes(textoBusqueda)
            || abreviatura.includes(textoBusqueda);

        const coincideEstado =
            estadoSeleccionado === ''
            || String(estadoCivil.estado) === estadoSeleccionado;

        return coincideBusqueda && coincideEstado;
    });

    estadosCivilesFiltradasActuales = filtradas;

    const totalPaginas = obtenerTotalPaginasEstadosCiviles();

    if (paginaActualEstadosCiviles > totalPaginas) {
        paginaActualEstadosCiviles = Math.max(totalPaginas, 1);
    }

    renderizarPaginaEstadosCiviles();
}

/*
|--------------------------------------------------------------------------
| Limpiar filtros
|--------------------------------------------------------------------------
*/

function limpiarFiltrosEstadoCivil() {
    if (buscarEstadoCivilInput) buscarEstadoCivilInput.value = '';
    if (filtrarEstadoEstadoCivilSelect) filtrarEstadoEstadoCivilSelect.value = '';

    paginaActualEstadosCiviles = 1;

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
        ?? registrosPorPaginaEstadosCivilesSelect?.value
        ?? 'todos'
    );

    registrosPorPaginaEstadosCiviles = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaEstadosCivilesSelect) registrosPorPaginaEstadosCivilesSelect.value = valor;
    if (registrosPorPaginaEstadosCivilesInferiorSelect) registrosPorPaginaEstadosCivilesInferiorSelect.value = valor;

    paginaActualEstadosCiviles = 1;

    renderizarPaginaEstadosCiviles();
}

function renderizarPaginaEstadosCiviles() {
    const totalResultados = estadosCivilesFiltradasActuales.length;
    const totalPaginas = obtenerTotalPaginasEstadosCiviles();

    if (paginaActualEstadosCiviles > totalPaginas) {
        paginaActualEstadosCiviles = Math.max(totalPaginas, 1);
    }

    let registrosPagina = estadosCivilesFiltradasActuales;

    if (registrosPorPaginaEstadosCiviles !== 'todos') {
        const limite = Number(registrosPorPaginaEstadosCiviles);
        const inicio = (paginaActualEstadosCiviles - 1) * limite;

        registrosPagina = estadosCivilesFiltradasActuales.slice(inicio, inicio + limite);
    }

    renderizarEstadosCiviles(registrosPagina);
    actualizarContadoresPaginados(totalResultados, estadosCiviles.length);
    renderizarPaginacionEstadosCiviles(totalPaginas);
}

function obtenerTotalPaginasEstadosCiviles() {
    if (registrosPorPaginaEstadosCiviles === 'todos') return 1;

    const limite = Number(registrosPorPaginaEstadosCiviles);

    if (limite <= 0) return 1;

    return Math.max(1, Math.ceil(estadosCivilesFiltradasActuales.length / limite));
}

function cambiarPaginaEstadosCiviles(pagina) {
    const totalPaginas = obtenerTotalPaginasEstadosCiviles();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualEstadosCiviles) return;

    paginaActualEstadosCiviles = pagina;

    renderizarPaginaEstadosCiviles();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionEstadosCiviles(totalPaginas) {
    const html = crearControlesPaginacionEstadosCiviles(totalPaginas);

    [paginacionEstadosCivilesSuperior, paginacionEstadosCivilesInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionEstadosCiviles(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesEstadosCiviles(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActualEstadosCiviles;

        return `
            <button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}
            >${pagina}</button>
        `;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualEstadosCiviles - 1}"
            aria-label="Página anterior" title="Página anterior" ${paginaActualEstadosCiviles <= 1 ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>

        ${botones}

        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualEstadosCiviles + 1}"
            aria-label="Página siguiente" title="Página siguiente" ${paginaActualEstadosCiviles >= paginasDisponibles ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function obtenerPaginasVisiblesEstadosCiviles(totalPaginas) {
    if (totalPaginas <= 5) return Array.from({ length: totalPaginas }, (_, i) => i + 1);
    if (paginaActualEstadosCiviles <= 3) return [1, 2, 3, '...', totalPaginas];
    if (paginaActualEstadosCiviles >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    return [1, '...', paginaActualEstadosCiviles, '...', totalPaginas];
}

function controlarClickPaginacionEstadosCiviles(evento) {
    const boton = evento.target.closest('[data-pagination-page]');

    if (!boton || boton.disabled) return;

    cambiarPaginaEstadosCiviles(Number(boton.dataset.paginationPage));
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function renderizarEstadosCiviles(registros) {
    if (!tablaEstadosCivilesBody) return;

    if (registros.length === 0) {
        tablaEstadosCivilesBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron estados civiles.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaEstadosCivilesBody.innerHTML = registros.map(crearFilaEstadoCivil).join('');
}

/*
|--------------------------------------------------------------------------
| Crear fila de estadoCivil
|--------------------------------------------------------------------------
*/

function crearFilaEstadoCivil(estadoCivil) {
    const estaActiva = String(estadoCivil.estado) === '1';

    const claseEstado = estaActiva ? 'status-badge--active' : 'status-badge--inactive';
    const accionEstado = estaActiva ? 'Desactivar' : 'Activar';
    const iconoEstado = estaActiva ? 'fa-solid fa-ban' : 'fa-solid fa-check';

    const permisos = window.estadoCivilPermissions ?? {};
    const id = escaparHtml(estadoCivil.id);
    const nombre = escaparHtml(estadoCivil.nombre);
    const abreviatura = escaparHtml(estadoCivil.abreviatura);

    const botonEditar = permisos.canEdit
        ? `
            <button type="button" class="row-actions-button" data-action="editar" data-id="${id}" title="Editar estadoCivil" aria-label="Editar ${nombre}">
                <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
            </button>
        `
        : '';

    const botonEstado = permisos.canChangeStatus
        ? `
            <button type="button" class="row-actions-button ${estaActiva ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}" data-action="cambiar-estado" data-id="${id}" title="${accionEstado}" aria-label="${accionEstado} ${nombre}">
                <i class="${iconoEstado}" aria-hidden="true"></i>
            </button>
        `
        : '';

    const botonEliminar = permisos.canDelete
        ? `
            <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${id}" title="Eliminar estadoCivil" aria-label="Eliminar ${nombre}">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            </button>
        `
        : '';

    return `
        <tr>
            <td>${id}</td>
            <td class="category-name">${nombre}</td>
            <td>${abreviatura !== '' ? abreviatura : '-'}</td>
            <td><span class="status-badge ${claseEstado}">${escaparHtml(estadoCivil.estado_texto)}</span></td>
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
        seleccionarEstadoCivilParaEditar(id);
        return;
    }

    if (accion === 'cambiar-estado') {
        cerrarMenusAcciones();
        seleccionarEstadoCivilParaCambiarEstado(id);
        return;
    }

    if (accion === 'eliminar') {
        cerrarMenusAcciones();
        seleccionarEstadoCivilParaEliminar(id);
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

    if (modalEliminarEstadoCivil && !modalEliminarEstadoCivil.hidden) {
        cerrarModalEliminarEstadoCivil();
        return;
    }

    if (modalEstadoEstadoCivil && !modalEstadoEstadoCivil.hidden) {
        cerrarModalEstadoEstadoCivil();
        return;
    }

    if (modalEstadoCivil && !modalEstadoCivil.hidden) {
        cerrarModalEstadoCivil();
        return;
    }

    cerrarMenusAcciones();
}

/*
|--------------------------------------------------------------------------
| Crear / editar estadoCivil
|--------------------------------------------------------------------------
*/

function seleccionarEstadoCivilParaEditar(id) {
    const estadoCivil = obtenerEstadoCivilPorId(id);

    if (!estadoCivil) {
        console.error('No se encontró el estado civil seleccionado.');
        return;
    }

    abrirModalEditarEstadoCivil(estadoCivil);
}

function abrirModalNuevoEstadoCivil() {
    if (!modalEstadoCivil || !formEstadoCivil) return;

    elementoConFocoAntesDelModal = document.activeElement;

    formEstadoCivil.reset();
    limpiarErroresFormularioEstadoCivil();

    if (modoFormularioEstadoCivil) modoFormularioEstadoCivil.value = 'crear';
    if (estadoCivilId) estadoCivilId.value = '';
    if (estadoCivilEstado) estadoCivilEstado.checked = true;
    if (tituloModalEstadoCivil) tituloModalEstadoCivil.textContent = 'Nueva estadoCivil';
    if (descripcionModalEstadoCivil) descripcionModalEstadoCivil.textContent = 'Disponible al registrar colegiados.';
    cambiarEstadoBotonGuardar(false);

    mostrarModalEstadoCivil();
}

function abrirModalEditarEstadoCivil(estadoCivil) {
    if (!modalEstadoCivil || !formEstadoCivil) return;

    elementoConFocoAntesDelModal = document.activeElement;

    formEstadoCivil.reset();
    limpiarErroresFormularioEstadoCivil();

    if (modoFormularioEstadoCivil) modoFormularioEstadoCivil.value = 'editar';
    if (estadoCivilId) estadoCivilId.value = estadoCivil.id;
    if (estadoCivilNombre) estadoCivilNombre.value = estadoCivil.nombre ?? '';
    if (estadoCivilAbreviatura) estadoCivilAbreviatura.value = estadoCivil.abreviatura ?? '';
    if (estadoCivilEstado) estadoCivilEstado.checked = String(estadoCivil.estado) === '1';
    if (tituloModalEstadoCivil) tituloModalEstadoCivil.textContent = 'Editar estadoCivil';
    if (descripcionModalEstadoCivil) descripcionModalEstadoCivil.textContent = 'Actualiza los datos del estado civil seleccionado.';
    cambiarEstadoBotonGuardar(false);

    mostrarModalEstadoCivil();
}

function mostrarModalEstadoCivil() {
    if (!modalEstadoCivil) return;

    cerrarMenusAcciones();

    modalEstadoCivil.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        estadoCivilNombre?.focus();
    }, 0);
}

function cerrarModalEstadoCivil() {
    if (!modalEstadoCivil) return;

    modalEstadoCivil.hidden = true;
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

    limpiarErroresFormularioEstadoCivil();

    const modo = modoFormularioEstadoCivil?.value ?? 'crear';

    if (modo === 'editar') {
        const id = Number(estadoCivilId?.value ?? 0);

        if (id <= 0) {
            mostrarMensajeFormularioEstadoCivil('No se pudo identificar el estado civil seleccionado.');
            return;
        }
    }

    const nombre = String(estadoCivilNombre?.value ?? '').replace(/\s+/g, ' ').trim();
    const abreviatura = String(estadoCivilAbreviatura?.value ?? '').trim().toUpperCase();
    const estado = estadoCivilEstado?.checked ? 1 : 0;

    let formularioValido = true;

    if (nombre === '') {
        mostrarErrorCampoEstadoCivil(estadoCivilNombre, errorEstadoCivilNombre, 'Ingresa el nombre del estado civil.');
        formularioValido = false;
    } else if (nombre.length > 255) {
        mostrarErrorCampoEstadoCivil(estadoCivilNombre, errorEstadoCivilNombre, 'El nombre admite como máximo 255 caracteres.');
        formularioValido = false;
    }

    if (abreviatura.length > 50) {
        mostrarErrorCampoEstadoCivil(estadoCivilAbreviatura, errorEstadoCivilAbreviatura, 'La abreviatura admite como máximo 50 caracteres.');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormularioEstadoCivil('Revisa los campos señalados.');
        return;
    }

    if (estadoCivilNombre) estadoCivilNombre.value = nombre;
    if (estadoCivilAbreviatura) estadoCivilAbreviatura.value = abreviatura;

    if (modo === 'editar') {
        await actualizarEstadoCivil({
            ecv_id: Number(estadoCivilId?.value ?? 0),
            ecv_nombre: nombre,
            ecv_abreviatura: abreviatura,
            ecv_estado: estado
        });
        return;
    }

    await crearEstadoCivil({
        ecv_nombre: nombre,
        ecv_abreviatura: abreviatura,
        ecv_estado: estado
    });
}

/*
|--------------------------------------------------------------------------
| Registrar estadoCivil
|--------------------------------------------------------------------------
*/

async function crearEstadoCivil(datosEstadoCivil) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/estado_civil?action=crear`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(datosEstadoCivil)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiEstadoCivil(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo registrar el estado civil.');
        }

        cerrarModalEstadoCivil();
        await cargarEstadosCiviles();
    } catch (error) {
        console.error('Error al registrar el estado civil:', error);
        mostrarMensajeFormularioEstadoCivil(error.message || 'No se pudo registrar el estado civil.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

/*
|--------------------------------------------------------------------------
| Actualizar estadoCivil
|--------------------------------------------------------------------------
*/

async function actualizarEstadoCivil(datosEstadoCivil) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/estado_civil?action=actualizar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(datosEstadoCivil)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiEstadoCivil(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo actualizar el estado civil.');
        }

        cerrarModalEstadoCivil();
        await cargarEstadosCiviles();
    } catch (error) {
        console.error('Error al actualizar el estado civil:', error);
        mostrarMensajeFormularioEstadoCivil(error.message || 'No se pudo actualizar el estado civil.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function mostrarErroresApiEstadoCivil(errors) {
    if (errors.ecv_nombre) {
        mostrarErrorCampoEstadoCivil(estadoCivilNombre, errorEstadoCivilNombre, errors.ecv_nombre);
    }

    if (errors.ecv_abreviatura) {
        mostrarErrorCampoEstadoCivil(estadoCivilAbreviatura, errorEstadoCivilAbreviatura, errors.ecv_abreviatura);
    }
}

function mostrarErrorCampoEstadoCivil(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormularioEstadoCivil() {
    estadoCivilNombre?.classList.remove('is-invalid');
    estadoCivilAbreviatura?.classList.remove('is-invalid');

    if (errorEstadoCivilNombre) errorEstadoCivilNombre.textContent = '';
    if (errorEstadoCivilAbreviatura) errorEstadoCivilAbreviatura.textContent = '';

    if (mensajeFormularioEstadoCivil) {
        mensajeFormularioEstadoCivil.textContent = '';
        mensajeFormularioEstadoCivil.hidden = true;
    }
}

function mostrarMensajeFormularioEstadoCivil(mensaje) {
    if (!mensajeFormularioEstadoCivil) return;

    mensajeFormularioEstadoCivil.textContent = mensaje;
    mensajeFormularioEstadoCivil.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarEstadoCivil) return;

    btnGuardarEstadoCivil.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título del
    // modal, así que el botón no repite el nombre del registro.
    const texto = guardando ? 'Guardando...' : 'Aceptar';

    if (textoBtnGuardarEstadoCivil) textoBtnGuardarEstadoCivil.textContent = texto;
    btnGuardarEstadoCivil.setAttribute('title', texto);

    if (iconoBtnGuardarEstadoCivil) {
        iconoBtnGuardarEstadoCivil.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Cambiar estado
|--------------------------------------------------------------------------
*/

function seleccionarEstadoCivilParaCambiarEstado(id) {
    const estadoCivil = obtenerEstadoCivilPorId(id);

    if (!estadoCivil) {
        console.error('No se encontró el estado civil seleccionado.');
        return;
    }

    abrirModalEstadoEstadoCivil(estadoCivil);
}

function abrirModalEstadoEstadoCivil(estadoCivil) {
    if (!modalEstadoEstadoCivil) return;

    elementoConFocoAntesDelModalEstado = document.activeElement;

    const estaActiva = String(estadoCivil.estado) === '1';
    const nuevoEstado = estaActiva ? '0' : '1';
    const accion = estaActiva ? 'Desactivar' : 'Activar';

    if (estadoCivilEstadoId) estadoCivilEstadoId.value = String(estadoCivil.id);
    if (estadoCivilNuevoEstado) estadoCivilNuevoEstado.value = nuevoEstado;
    if (tituloModalEstadoEstadoCivil) tituloModalEstadoEstadoCivil.textContent = `${accion} estadoCivil`;

    if (descripcionModalEstadoEstadoCivil) {
        descripcionModalEstadoEstadoCivil.textContent = `¿Deseas ${accion.toLowerCase()} el estado civil "${estadoCivil.nombre}"?`;
    }

    if (ayudaModalEstadoEstadoCivil) {
        ayudaModalEstadoEstadoCivil.textContent = estaActiva
            ? 'La estadoCivil dejará de estar disponible al registrar colegiados, pero conservará sus relaciones existentes.'
            : 'La estadoCivil volverá a estar disponible al registrar colegiados.';
    }

    if (textoBtnConfirmarEstadoEstadoCivil) textoBtnConfirmarEstadoEstadoCivil.textContent = accion;

    configurarAparienciaModalEstado(nuevoEstado);
    limpiarMensajeEstadoEstadoCivil();
    cerrarMenusAcciones();

    modalEstadoEstadoCivil.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        btnConfirmarEstadoEstadoCivil?.focus();
    }, 0);
}

function configurarAparienciaModalEstado(nuevoEstado) {
    const seVaAActivar = String(nuevoEstado) === '1';

    iconoModalEstadoEstadoCivil?.classList.remove(
        'maintenance-confirmation-icon--activate',
        'maintenance-confirmation-icon--deactivate'
    );

    iconoModalEstadoEstadoCivil?.classList.add(
        seVaAActivar ? 'maintenance-confirmation-icon--activate' : 'maintenance-confirmation-icon--deactivate'
    );

    if (iconoModalEstadoEstadoCivil) {
        iconoModalEstadoEstadoCivil.innerHTML = `
            <i class="fa-solid ${seVaAActivar ? 'fa-circle-check' : 'fa-circle-exclamation'}" aria-hidden="true"></i>
        `;
    }

    btnConfirmarEstadoEstadoCivil?.classList.remove(
        'maintenance-primary-button--activate',
        'maintenance-primary-button--deactivate'
    );

    btnConfirmarEstadoEstadoCivil?.classList.add(
        seVaAActivar ? 'maintenance-primary-button--activate' : 'maintenance-primary-button--deactivate'
    );
}

function cerrarModalEstadoEstadoCivil() {
    if (!modalEstadoEstadoCivil) return;

    modalEstadoEstadoCivil.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    limpiarMensajeEstadoEstadoCivil();

    if (estadoCivilEstadoId) estadoCivilEstadoId.value = '';
    if (estadoCivilNuevoEstado) estadoCivilNuevoEstado.value = '';

    if (elementoConFocoAntesDelModalEstado instanceof HTMLElement) {
        elementoConFocoAntesDelModalEstado.focus();
    }
}

async function confirmarEstadoEstadoCivil() {
    const id = Number(estadoCivilEstadoId?.value ?? 0);
    const nuevoEstado = String(estadoCivilNuevoEstado?.value ?? '');
    const estadoCivil = obtenerEstadoCivilPorId(id);

    if (!estadoCivil || !['0', '1'].includes(nuevoEstado)) {
        mostrarMensajeEstadoEstadoCivil('No se pudo identificar la operación seleccionada.');
        return;
    }

    limpiarMensajeEstadoEstadoCivil();
    cambiarEstadoBotonConfirmacion(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/estado_civil?action=cambiar_estado`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ ecv_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cambiar el estado del registro.');
        }

        cerrarModalEstadoEstadoCivil();
        await cargarEstadosCiviles();
    } catch (error) {
        console.error('Error al cambiar el estado del registro:', error);
        mostrarMensajeEstadoEstadoCivil(error.message || 'No se pudo cambiar el estado del registro.');
    } finally {
        cambiarEstadoBotonConfirmacion(false);
    }
}

function cambiarEstadoBotonConfirmacion(procesando) {
    if (!btnConfirmarEstadoEstadoCivil) return;

    btnConfirmarEstadoEstadoCivil.disabled = procesando;

    if (!textoBtnConfirmarEstadoEstadoCivil) return;

    const nuevoEstado = String(estadoCivilNuevoEstado?.value ?? '');
    const textoAccion = nuevoEstado === '1' ? 'Activar' : 'Desactivar';

    textoBtnConfirmarEstadoEstadoCivil.textContent = procesando ? 'Procesando...' : textoAccion;
}

function mostrarMensajeEstadoEstadoCivil(mensaje) {
    if (!mensajeEstadoEstadoCivil) return;

    mensajeEstadoEstadoCivil.textContent = mensaje;
    mensajeEstadoEstadoCivil.hidden = false;
}

function limpiarMensajeEstadoEstadoCivil() {
    if (!mensajeEstadoEstadoCivil) return;

    mensajeEstadoEstadoCivil.textContent = '';
    mensajeEstadoEstadoCivil.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Eliminar estadoCivil
|--------------------------------------------------------------------------
*/

function seleccionarEstadoCivilParaEliminar(id) {
    const estadoCivil = obtenerEstadoCivilPorId(id);

    if (!estadoCivil) {
        console.error('No se encontró el estado civil seleccionado.');
        return;
    }

    abrirModalEliminarEstadoCivil(estadoCivil);
}

function abrirModalEliminarEstadoCivil(estadoCivil) {
    if (!modalEliminarEstadoCivil) return;

    elementoConFocoAntesDelModalEliminar = document.activeElement;

    if (estadoCivilEliminarId) estadoCivilEliminarId.value = String(estadoCivil.id);

    if (descripcionModalEliminarEstadoCivil) {
        descripcionModalEliminarEstadoCivil.textContent = `¿Deseas eliminar permanentemente el estado civil "${estadoCivil.nombre}"?`;
    }

    limpiarMensajeEliminarEstadoCivil();
    cerrarMenusAcciones();

    modalEliminarEstadoCivil.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        btnConfirmarEliminarEstadoCivil?.focus();
    }, 0);
}

function cerrarModalEliminarEstadoCivil(forzarCierre = false) {
    if (btnConfirmarEliminarEstadoCivil?.disabled && !forzarCierre) return;

    if (!modalEliminarEstadoCivil) return;

    modalEliminarEstadoCivil.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    limpiarMensajeEliminarEstadoCivil();

    if (estadoCivilEliminarId) estadoCivilEliminarId.value = '';

    if (
        elementoConFocoAntesDelModalEliminar instanceof HTMLElement
        && document.body.contains(elementoConFocoAntesDelModalEliminar)
    ) {
        elementoConFocoAntesDelModalEliminar.focus();
    }

    elementoConFocoAntesDelModalEliminar = null;
}

async function confirmarEliminacionEstadoCivil() {
    const id = Number(estadoCivilEliminarId?.value ?? 0);
    const estadoCivil = obtenerEstadoCivilPorId(id);

    if (!estadoCivil) {
        mostrarMensajeEliminarEstadoCivil('No se pudo identificar el estado civil seleccionado.');
        return;
    }

    limpiarMensajeEliminarEstadoCivil();
    cambiarEstadoBotonEliminar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/estado_civil?action=eliminar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ ecv_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar el estado civil.');
        }

        cambiarEstadoBotonEliminar(false);
        cerrarModalEliminarEstadoCivil(true);

        await cargarEstadosCiviles();
    } catch (error) {
        console.error('Error al eliminar el estado civil:', error);
        mostrarMensajeEliminarEstadoCivil(error.message || 'No se pudo eliminar el estado civil.');
    } finally {
        cambiarEstadoBotonEliminar(false);
    }
}

function cambiarEstadoBotonEliminar(procesando) {
    if (!btnConfirmarEliminarEstadoCivil) return;

    btnConfirmarEliminarEstadoCivil.disabled = procesando;

    if (!textoBtnConfirmarEliminarEstadoCivil) return;

    textoBtnConfirmarEliminarEstadoCivil.textContent = procesando ? 'Eliminando...' : 'Eliminar';
}

function mostrarMensajeEliminarEstadoCivil(mensaje) {
    if (!mensajeEliminarEstadoCivil) return;

    mensajeEliminarEstadoCivil.textContent = mensaje;
    mensajeEliminarEstadoCivil.hidden = false;
}

function limpiarMensajeEliminarEstadoCivil() {
    if (!mensajeEliminarEstadoCivil) return;

    mensajeEliminarEstadoCivil.textContent = '';
    mensajeEliminarEstadoCivil.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Buscar estadoCivil por ID
|--------------------------------------------------------------------------
*/

function obtenerEstadoCivilPorId(id) {
    return estadosCiviles.find((estadoCivil) => Number(estadoCivil.id) === Number(id)) ?? null;
}

/*
|--------------------------------------------------------------------------
| Contadores
|--------------------------------------------------------------------------
*/

function actualizarContadoresPaginados(cantidadFiltrada, cantidadTotal) {
    if (totalEstadosCiviles) {
        totalEstadosCiviles.textContent =
            cantidadFiltrada === 1
                ? 'Se encontró 1 estado civil.'
                : `Se encontraron ${cantidadFiltrada} estados civiles.`;
    }

    if (!resumenEstadosCiviles) return;

    if (cantidadFiltrada === 0) {
        resumenEstadosCiviles.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaEstadosCiviles === 'todos') {
        resumenEstadosCiviles.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaEstadosCiviles);
    const inicio = (paginaActualEstadosCiviles - 1) * limite + 1;
    const fin = Math.min(paginaActualEstadosCiviles * limite, cantidadFiltrada);

    resumenEstadosCiviles.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

/*
|--------------------------------------------------------------------------
| Estados visuales
|--------------------------------------------------------------------------
*/

function mostrarEstadoCarga() {
    if (tablaEstadosCivilesBody) {
        tablaEstadosCivilesBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando estados civiles...</span>
                </td>
            </tr>
        `;
    }

    if (totalEstadosCiviles) totalEstadosCiviles.textContent = 'Consultando estados civiles...';
    if (resumenEstadosCiviles) resumenEstadosCiviles.textContent = 'Cargando registros...';
}

function mostrarEstadoError(mensaje) {
    if (tablaEstadosCivilesBody) {
        tablaEstadosCivilesBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }

    if (totalEstadosCiviles) totalEstadosCiviles.textContent = 'No se pudieron consultar los estados civiles.';
    if (resumenEstadosCiviles) resumenEstadosCiviles.textContent = 'No hay información disponible.';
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
