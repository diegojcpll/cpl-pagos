'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let aseguradoras = [];

let aseguradorasFiltradasActuales = [];
let paginaActualAseguradoras = 1;
let registrosPorPaginaAseguradoras = 5;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaAseguradorasBody = document.getElementById('tablaAseguradorasBody');
const totalAseguradoras = document.getElementById('totalAseguradoras');
const resumenAseguradoras = document.getElementById('resumenAseguradoras');

const buscarAseguradoraInput = document.getElementById('buscarAseguradora');
const filtrarEstadoAseguradoraSelect = document.getElementById('filtrarEstadoAseguradora');
const btnLimpiarFiltrosAseguradora = document.getElementById('btnLimpiarFiltrosAseguradora');

const registrosPorPaginaAseguradorasSelect = document.getElementById('registrosPorPaginaAseguradoras');
const registrosPorPaginaAseguradorasInferiorSelect = document.getElementById('registrosPorPaginaAseguradorasInferior');

const paginacionAseguradorasSuperior = document.getElementById('paginacionAseguradorasSuperior');
const paginacionAseguradorasInferior = document.getElementById('paginacionAseguradorasInferior');

/*
|--------------------------------------------------------------------------
| Elementos del formulario de aseguradora
|--------------------------------------------------------------------------
*/

const btnNuevaAseguradora = document.getElementById('btnNuevaAseguradora');
const modalAseguradora = document.getElementById('modalAseguradora');
const formAseguradora = document.getElementById('formAseguradora');
const btnCerrarModalAseguradora = document.getElementById('btnCerrarModalAseguradora');
const btnCancelarAseguradora = document.getElementById('btnCancelarAseguradora');
const tituloModalAseguradora = document.getElementById('tituloModalAseguradora');
const descripcionModalAseguradora = document.getElementById('descripcionModalAseguradora');
const modoFormularioAseguradora = document.getElementById('modoFormularioAseguradora');
const aseguradoraId = document.getElementById('aseguradoraId');
const aseguradoraNombre = document.getElementById('aseguradoraNombre');
const aseguradoraAbreviatura = document.getElementById('aseguradoraAbreviatura');
const aseguradoraEstado = document.getElementById('aseguradoraEstado');
const textoBtnGuardarAseguradora = document.getElementById('textoBtnGuardarAseguradora');
const iconoBtnGuardarAseguradora = document.getElementById('iconoBtnGuardarAseguradora');
const btnGuardarAseguradora = document.getElementById('btnGuardarAseguradora');
const mensajeFormularioAseguradora = document.getElementById('mensajeFormularioAseguradora');
const errorAseguradoraNombre = document.getElementById('errorAseguradoraNombre');
const errorAseguradoraAbreviatura = document.getElementById('errorAseguradoraAbreviatura');

let elementoConFocoAntesDelModal = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de cambio de estado
|--------------------------------------------------------------------------
*/

const modalEstadoAseguradora = document.getElementById('modalEstadoAseguradora');
const btnCerrarModalEstadoAseguradora = document.getElementById('btnCerrarModalEstadoAseguradora');
const btnCancelarEstadoAseguradora = document.getElementById('btnCancelarEstadoAseguradora');
const btnConfirmarEstadoAseguradora = document.getElementById('btnConfirmarEstadoAseguradora');
const tituloModalEstadoAseguradora = document.getElementById('tituloModalEstadoAseguradora');
const descripcionModalEstadoAseguradora = document.getElementById('descripcionModalEstadoAseguradora');
const ayudaModalEstadoAseguradora = document.getElementById('ayudaModalEstadoAseguradora');
const iconoModalEstadoAseguradora = document.getElementById('iconoModalEstadoAseguradora');
const aseguradoraEstadoId = document.getElementById('aseguradoraEstadoId');
const aseguradoraNuevoEstado = document.getElementById('aseguradoraNuevoEstado');
const mensajeEstadoAseguradora = document.getElementById('mensajeEstadoAseguradora');
const textoBtnConfirmarEstadoAseguradora = document.getElementById('textoBtnConfirmarEstadoAseguradora');

let elementoConFocoAntesDelModalEstado = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de eliminación
|--------------------------------------------------------------------------
*/

const modalEliminarAseguradora = document.getElementById('modalEliminarAseguradora');
const btnCerrarModalEliminarAseguradora = document.getElementById('btnCerrarModalEliminarAseguradora');
const btnCancelarEliminarAseguradora = document.getElementById('btnCancelarEliminarAseguradora');
const btnConfirmarEliminarAseguradora = document.getElementById('btnConfirmarEliminarAseguradora');
const descripcionModalEliminarAseguradora = document.getElementById('descripcionModalEliminarAseguradora');
const aseguradoraEliminarId = document.getElementById('aseguradoraEliminarId');
const mensajeEliminarAseguradora = document.getElementById('mensajeEliminarAseguradora');
const textoBtnConfirmarEliminarAseguradora = document.getElementById('textoBtnConfirmarEliminarAseguradora');

let elementoConFocoAntesDelModalEliminar = null;

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarAseguradoras();

async function iniciarAseguradoras() {
    configurarEventos();
    await cargarAseguradoras();
}

/*
|--------------------------------------------------------------------------
| Configurar eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    document.addEventListener('click', controlarClickPaginacionAseguradoras);

    buscarAseguradoraInput?.addEventListener('input', () => {
        paginaActualAseguradoras = 1;
        aplicarFiltros();
    });

    filtrarEstadoAseguradoraSelect?.addEventListener('change', () => {
        paginaActualAseguradoras = 1;
        aplicarFiltros();
    });

    btnLimpiarFiltrosAseguradora?.addEventListener('click', limpiarFiltrosAseguradora);

    registrosPorPaginaAseguradorasSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);
    registrosPorPaginaAseguradorasInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);

    btnNuevaAseguradora?.addEventListener('click', abrirModalNuevaAseguradora);
    btnCerrarModalAseguradora?.addEventListener('click', cerrarModalAseguradora);
    btnCancelarAseguradora?.addEventListener('click', cerrarModalAseguradora);

    aseguradoraNombre?.addEventListener('input', () => {
        aseguradoraNombre.classList.remove('is-invalid');
        if (errorAseguradoraNombre) errorAseguradoraNombre.textContent = '';
    });

    aseguradoraAbreviatura?.addEventListener('input', (evento) => {
        evento.target.value = evento.target.value.toUpperCase();
        aseguradoraAbreviatura.classList.remove('is-invalid');
        if (errorAseguradoraAbreviatura) errorAseguradoraAbreviatura.textContent = '';
    });

    formAseguradora?.addEventListener('submit', controlarEnvioFormulario);

    document.addEventListener('click', controlarClickDocumento);
    document.addEventListener('keydown', controlarTeclado);
    window.addEventListener('resize', cerrarMenusAcciones);

    btnCerrarModalEstadoAseguradora?.addEventListener('click', cerrarModalEstadoAseguradora);
    btnCancelarEstadoAseguradora?.addEventListener('click', cerrarModalEstadoAseguradora);
    btnConfirmarEstadoAseguradora?.addEventListener('click', confirmarEstadoAseguradora);

    btnCerrarModalEliminarAseguradora?.addEventListener('click', () => cerrarModalEliminarAseguradora());
    btnCancelarEliminarAseguradora?.addEventListener('click', () => cerrarModalEliminarAseguradora());
    btnConfirmarEliminarAseguradora?.addEventListener('click', confirmarEliminacionAseguradora);

    // Cerrar cualquier maintenance-modal al hacer clic en su fondo oscuro
    // (mismo patrón data-close-modal que categorias.js).
    document.addEventListener('click', (evento) => {
        const fondo = evento.target.closest('[data-close-modal]');
        if (!fondo) return;

        const cierres = {
            'aseguradora': cerrarModalAseguradora,
            'estado-aseguradora': cerrarModalEstadoAseguradora,
            'eliminar-aseguradora': () => cerrarModalEliminarAseguradora(),
        };

        cierres[fondo.dataset.closeModal]?.();
    });
}

/*
|--------------------------------------------------------------------------
| Consultar aseguradoras
|--------------------------------------------------------------------------
*/

async function cargarAseguradoras() {
    mostrarEstadoCarga();

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/aseguradora?action=listar`;

        const respuesta = await fetch(endpoint, {
            method: 'GET',
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar las aseguradoras.');
        }

        aseguradoras = Array.isArray(resultado.data) ? resultado.data : [];

        aplicarFiltros();
    } catch (error) {
        console.error('Error al cargar las aseguradoras:', error);
        mostrarEstadoError(error.message || 'No se pudieron cargar las aseguradoras.');
    }
}

/*
|--------------------------------------------------------------------------
| Aplicar búsqueda y filtro
|--------------------------------------------------------------------------
*/

function aplicarFiltros() {
    cerrarMenusAcciones();

    const textoBusqueda = normalizarTexto(buscarAseguradoraInput?.value ?? '');
    const estadoSeleccionado = String(filtrarEstadoAseguradoraSelect?.value ?? '');

    const filtradas = aseguradoras.filter((aseguradora) => {
        const nombre = normalizarTexto(aseguradora.nombre);
        const abreviatura = normalizarTexto(aseguradora.abreviatura);

        const coincideBusqueda =
            textoBusqueda === ''
            || nombre.includes(textoBusqueda)
            || abreviatura.includes(textoBusqueda);

        const coincideEstado =
            estadoSeleccionado === ''
            || String(aseguradora.estado) === estadoSeleccionado;

        return coincideBusqueda && coincideEstado;
    });

    aseguradorasFiltradasActuales = filtradas;

    const totalPaginas = obtenerTotalPaginasAseguradoras();

    if (paginaActualAseguradoras > totalPaginas) {
        paginaActualAseguradoras = Math.max(totalPaginas, 1);
    }

    renderizarPaginaAseguradoras();
}

/*
|--------------------------------------------------------------------------
| Limpiar filtros
|--------------------------------------------------------------------------
*/

function limpiarFiltrosAseguradora() {
    if (buscarAseguradoraInput) buscarAseguradoraInput.value = '';
    if (filtrarEstadoAseguradoraSelect) filtrarEstadoAseguradoraSelect.value = '';

    paginaActualAseguradoras = 1;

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
        ?? registrosPorPaginaAseguradorasSelect?.value
        ?? 'todos'
    );

    registrosPorPaginaAseguradoras = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaAseguradorasSelect) registrosPorPaginaAseguradorasSelect.value = valor;
    if (registrosPorPaginaAseguradorasInferiorSelect) registrosPorPaginaAseguradorasInferiorSelect.value = valor;

    paginaActualAseguradoras = 1;

    renderizarPaginaAseguradoras();
}

function renderizarPaginaAseguradoras() {
    const totalResultados = aseguradorasFiltradasActuales.length;
    const totalPaginas = obtenerTotalPaginasAseguradoras();

    if (paginaActualAseguradoras > totalPaginas) {
        paginaActualAseguradoras = Math.max(totalPaginas, 1);
    }

    let registrosPagina = aseguradorasFiltradasActuales;

    if (registrosPorPaginaAseguradoras !== 'todos') {
        const limite = Number(registrosPorPaginaAseguradoras);
        const inicio = (paginaActualAseguradoras - 1) * limite;

        registrosPagina = aseguradorasFiltradasActuales.slice(inicio, inicio + limite);
    }

    renderizarAseguradoras(registrosPagina);
    actualizarContadoresPaginados(totalResultados, aseguradoras.length);
    renderizarPaginacionAseguradoras(totalPaginas);
}

function obtenerTotalPaginasAseguradoras() {
    if (registrosPorPaginaAseguradoras === 'todos') return 1;

    const limite = Number(registrosPorPaginaAseguradoras);

    if (limite <= 0) return 1;

    return Math.max(1, Math.ceil(aseguradorasFiltradasActuales.length / limite));
}

function cambiarPaginaAseguradoras(pagina) {
    const totalPaginas = obtenerTotalPaginasAseguradoras();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualAseguradoras) return;

    paginaActualAseguradoras = pagina;

    renderizarPaginaAseguradoras();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionAseguradoras(totalPaginas) {
    const html = crearControlesPaginacionAseguradoras(totalPaginas);

    [paginacionAseguradorasSuperior, paginacionAseguradorasInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionAseguradoras(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesAseguradoras(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActualAseguradoras;

        return `
            <button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}
            >${pagina}</button>
        `;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualAseguradoras - 1}"
            aria-label="Página anterior" title="Página anterior" ${paginaActualAseguradoras <= 1 ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>

        ${botones}

        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualAseguradoras + 1}"
            aria-label="Página siguiente" title="Página siguiente" ${paginaActualAseguradoras >= paginasDisponibles ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function obtenerPaginasVisiblesAseguradoras(totalPaginas) {
    if (totalPaginas <= 5) return Array.from({ length: totalPaginas }, (_, i) => i + 1);
    if (paginaActualAseguradoras <= 3) return [1, 2, 3, '...', totalPaginas];
    if (paginaActualAseguradoras >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    return [1, '...', paginaActualAseguradoras, '...', totalPaginas];
}

function controlarClickPaginacionAseguradoras(evento) {
    const boton = evento.target.closest('[data-pagination-page]');

    if (!boton || boton.disabled) return;

    cambiarPaginaAseguradoras(Number(boton.dataset.paginationPage));
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function renderizarAseguradoras(registros) {
    if (!tablaAseguradorasBody) return;

    if (registros.length === 0) {
        tablaAseguradorasBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron aseguradoras.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaAseguradorasBody.innerHTML = registros.map(crearFilaAseguradora).join('');
}

/*
|--------------------------------------------------------------------------
| Crear fila de aseguradora
|--------------------------------------------------------------------------
*/

function crearFilaAseguradora(aseguradora) {
    const estaActiva = String(aseguradora.estado) === '1';

    const claseEstado = estaActiva ? 'status-badge--active' : 'status-badge--inactive';
    const accionEstado = estaActiva ? 'Desactivar' : 'Activar';
    const iconoEstado = estaActiva ? 'fa-solid fa-ban' : 'fa-solid fa-check';

    const permisos = window.aseguradoraPermissions ?? {};
    const id = escaparHtml(aseguradora.id);
    const nombre = escaparHtml(aseguradora.nombre);
    const abreviatura = escaparHtml(aseguradora.abreviatura);

    const botonEditar = permisos.canEdit
        ? `
            <button type="button" class="row-actions-button" data-action="editar" data-id="${id}" title="Editar aseguradora" aria-label="Editar ${nombre}">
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
            <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${id}" title="Eliminar aseguradora" aria-label="Eliminar ${nombre}">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            </button>
        `
        : '';

    return `
        <tr>
            <td>${id}</td>
            <td class="category-name">${nombre}</td>
            <td>${abreviatura !== '' ? abreviatura : '-'}</td>
            <td><span class="status-badge ${claseEstado}">${escaparHtml(aseguradora.estado_texto)}</span></td>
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
        seleccionarAseguradoraParaEditar(id);
        return;
    }

    if (accion === 'cambiar-estado') {
        cerrarMenusAcciones();
        seleccionarAseguradoraParaCambiarEstado(id);
        return;
    }

    if (accion === 'eliminar') {
        cerrarMenusAcciones();
        seleccionarAseguradoraParaEliminar(id);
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

    if (modalEliminarAseguradora && !modalEliminarAseguradora.hidden) {
        cerrarModalEliminarAseguradora();
        return;
    }

    if (modalEstadoAseguradora && !modalEstadoAseguradora.hidden) {
        cerrarModalEstadoAseguradora();
        return;
    }

    if (modalAseguradora && !modalAseguradora.hidden) {
        cerrarModalAseguradora();
        return;
    }

    cerrarMenusAcciones();
}

/*
|--------------------------------------------------------------------------
| Crear / editar aseguradora
|--------------------------------------------------------------------------
*/

function seleccionarAseguradoraParaEditar(id) {
    const aseguradora = obtenerAseguradoraPorId(id);

    if (!aseguradora) {
        console.error('No se encontró la aseguradora seleccionada.');
        return;
    }

    abrirModalEditarAseguradora(aseguradora);
}

function abrirModalNuevaAseguradora() {
    if (!modalAseguradora || !formAseguradora) return;

    elementoConFocoAntesDelModal = document.activeElement;

    formAseguradora.reset();
    limpiarErroresFormularioAseguradora();

    if (modoFormularioAseguradora) modoFormularioAseguradora.value = 'crear';
    if (aseguradoraId) aseguradoraId.value = '';
    if (aseguradoraEstado) aseguradoraEstado.checked = true;
    if (tituloModalAseguradora) tituloModalAseguradora.textContent = 'Nueva aseguradora';
    if (descripcionModalAseguradora) descripcionModalAseguradora.textContent = 'Disponible al registrar colegiados.';
    cambiarEstadoBotonGuardar(false);

    mostrarModalAseguradora();
}

function abrirModalEditarAseguradora(aseguradora) {
    if (!modalAseguradora || !formAseguradora) return;

    elementoConFocoAntesDelModal = document.activeElement;

    formAseguradora.reset();
    limpiarErroresFormularioAseguradora();

    if (modoFormularioAseguradora) modoFormularioAseguradora.value = 'editar';
    if (aseguradoraId) aseguradoraId.value = aseguradora.id;
    if (aseguradoraNombre) aseguradoraNombre.value = aseguradora.nombre ?? '';
    if (aseguradoraAbreviatura) aseguradoraAbreviatura.value = aseguradora.abreviatura ?? '';
    if (aseguradoraEstado) aseguradoraEstado.checked = String(aseguradora.estado) === '1';
    if (tituloModalAseguradora) tituloModalAseguradora.textContent = 'Editar aseguradora';
    if (descripcionModalAseguradora) descripcionModalAseguradora.textContent = 'Actualiza los datos de la aseguradora seleccionada.';
    cambiarEstadoBotonGuardar(false);

    mostrarModalAseguradora();
}

function mostrarModalAseguradora() {
    if (!modalAseguradora) return;

    cerrarMenusAcciones();

    modalAseguradora.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        aseguradoraNombre?.focus();
    }, 0);
}

function cerrarModalAseguradora() {
    if (!modalAseguradora) return;

    modalAseguradora.hidden = true;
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

    limpiarErroresFormularioAseguradora();

    const modo = modoFormularioAseguradora?.value ?? 'crear';

    if (modo === 'editar') {
        const id = Number(aseguradoraId?.value ?? 0);

        if (id <= 0) {
            mostrarMensajeFormularioAseguradora('No se pudo identificar la aseguradora seleccionada.');
            return;
        }
    }

    const nombre = String(aseguradoraNombre?.value ?? '').replace(/\s+/g, ' ').trim();
    const abreviatura = String(aseguradoraAbreviatura?.value ?? '').trim().toUpperCase();
    const estado = aseguradoraEstado?.checked ? 1 : 0;

    let formularioValido = true;

    if (nombre === '') {
        mostrarErrorCampoAseguradora(aseguradoraNombre, errorAseguradoraNombre, 'Ingresa el nombre de la aseguradora.');
        formularioValido = false;
    } else if (nombre.length > 255) {
        mostrarErrorCampoAseguradora(aseguradoraNombre, errorAseguradoraNombre, 'El nombre admite como máximo 255 caracteres.');
        formularioValido = false;
    }

    if (abreviatura.length > 50) {
        mostrarErrorCampoAseguradora(aseguradoraAbreviatura, errorAseguradoraAbreviatura, 'La abreviatura admite como máximo 50 caracteres.');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormularioAseguradora('Revisa los campos señalados.');
        return;
    }

    if (aseguradoraNombre) aseguradoraNombre.value = nombre;
    if (aseguradoraAbreviatura) aseguradoraAbreviatura.value = abreviatura;

    if (modo === 'editar') {
        await actualizarAseguradora({
            aseg_id: Number(aseguradoraId?.value ?? 0),
            aseg_nombre: nombre,
            aseg_abreviatura: abreviatura,
            aseg_estado: estado
        });
        return;
    }

    await crearAseguradora({
        aseg_nombre: nombre,
        aseg_abreviatura: abreviatura,
        aseg_estado: estado
    });
}

/*
|--------------------------------------------------------------------------
| Registrar aseguradora
|--------------------------------------------------------------------------
*/

async function crearAseguradora(datosAseguradora) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/aseguradora?action=crear`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(datosAseguradora)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiAseguradora(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo registrar la aseguradora.');
        }

        cerrarModalAseguradora();
        await cargarAseguradoras();
    } catch (error) {
        console.error('Error al registrar la aseguradora:', error);
        mostrarMensajeFormularioAseguradora(error.message || 'No se pudo registrar la aseguradora.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

/*
|--------------------------------------------------------------------------
| Actualizar aseguradora
|--------------------------------------------------------------------------
*/

async function actualizarAseguradora(datosAseguradora) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/aseguradora?action=actualizar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(datosAseguradora)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiAseguradora(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo actualizar la aseguradora.');
        }

        cerrarModalAseguradora();
        await cargarAseguradoras();
    } catch (error) {
        console.error('Error al actualizar la aseguradora:', error);
        mostrarMensajeFormularioAseguradora(error.message || 'No se pudo actualizar la aseguradora.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function mostrarErroresApiAseguradora(errors) {
    if (errors.aseg_nombre) {
        mostrarErrorCampoAseguradora(aseguradoraNombre, errorAseguradoraNombre, errors.aseg_nombre);
    }

    if (errors.aseg_abreviatura) {
        mostrarErrorCampoAseguradora(aseguradoraAbreviatura, errorAseguradoraAbreviatura, errors.aseg_abreviatura);
    }
}

function mostrarErrorCampoAseguradora(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormularioAseguradora() {
    aseguradoraNombre?.classList.remove('is-invalid');
    aseguradoraAbreviatura?.classList.remove('is-invalid');

    if (errorAseguradoraNombre) errorAseguradoraNombre.textContent = '';
    if (errorAseguradoraAbreviatura) errorAseguradoraAbreviatura.textContent = '';

    if (mensajeFormularioAseguradora) {
        mensajeFormularioAseguradora.textContent = '';
        mensajeFormularioAseguradora.hidden = true;
    }
}

function mostrarMensajeFormularioAseguradora(mensaje) {
    if (!mensajeFormularioAseguradora) return;

    mensajeFormularioAseguradora.textContent = mensaje;
    mensajeFormularioAseguradora.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarAseguradora) return;

    btnGuardarAseguradora.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título del
    // modal, así que el botón no repite el nombre de la aseguradora.
    const texto = guardando ? 'Guardando...' : 'Aceptar';

    if (textoBtnGuardarAseguradora) textoBtnGuardarAseguradora.textContent = texto;
    btnGuardarAseguradora.setAttribute('title', texto);

    if (iconoBtnGuardarAseguradora) {
        iconoBtnGuardarAseguradora.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Cambiar estado
|--------------------------------------------------------------------------
*/

function seleccionarAseguradoraParaCambiarEstado(id) {
    const aseguradora = obtenerAseguradoraPorId(id);

    if (!aseguradora) {
        console.error('No se encontró la aseguradora seleccionada.');
        return;
    }

    abrirModalEstadoAseguradora(aseguradora);
}

function abrirModalEstadoAseguradora(aseguradora) {
    if (!modalEstadoAseguradora) return;

    elementoConFocoAntesDelModalEstado = document.activeElement;

    const estaActiva = String(aseguradora.estado) === '1';
    const nuevoEstado = estaActiva ? '0' : '1';
    const accion = estaActiva ? 'Desactivar' : 'Activar';

    if (aseguradoraEstadoId) aseguradoraEstadoId.value = String(aseguradora.id);
    if (aseguradoraNuevoEstado) aseguradoraNuevoEstado.value = nuevoEstado;
    if (tituloModalEstadoAseguradora) tituloModalEstadoAseguradora.textContent = `${accion} aseguradora`;

    if (descripcionModalEstadoAseguradora) {
        descripcionModalEstadoAseguradora.textContent = `¿Deseas ${accion.toLowerCase()} la aseguradora "${aseguradora.nombre}"?`;
    }

    if (ayudaModalEstadoAseguradora) {
        ayudaModalEstadoAseguradora.textContent = estaActiva
            ? 'La aseguradora dejará de estar disponible al registrar colegiados, pero conservará sus relaciones existentes.'
            : 'La aseguradora volverá a estar disponible al registrar colegiados.';
    }

    if (textoBtnConfirmarEstadoAseguradora) textoBtnConfirmarEstadoAseguradora.textContent = accion;

    configurarAparienciaModalEstado(nuevoEstado);
    limpiarMensajeEstadoAseguradora();
    cerrarMenusAcciones();

    modalEstadoAseguradora.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        btnConfirmarEstadoAseguradora?.focus();
    }, 0);
}

function configurarAparienciaModalEstado(nuevoEstado) {
    const seVaAActivar = String(nuevoEstado) === '1';

    iconoModalEstadoAseguradora?.classList.remove(
        'maintenance-confirmation-icon--activate',
        'maintenance-confirmation-icon--deactivate'
    );

    iconoModalEstadoAseguradora?.classList.add(
        seVaAActivar ? 'maintenance-confirmation-icon--activate' : 'maintenance-confirmation-icon--deactivate'
    );

    if (iconoModalEstadoAseguradora) {
        iconoModalEstadoAseguradora.innerHTML = `
            <i class="fa-solid ${seVaAActivar ? 'fa-circle-check' : 'fa-circle-exclamation'}" aria-hidden="true"></i>
        `;
    }

    btnConfirmarEstadoAseguradora?.classList.remove(
        'maintenance-primary-button--activate',
        'maintenance-primary-button--deactivate'
    );

    btnConfirmarEstadoAseguradora?.classList.add(
        seVaAActivar ? 'maintenance-primary-button--activate' : 'maintenance-primary-button--deactivate'
    );
}

function cerrarModalEstadoAseguradora() {
    if (!modalEstadoAseguradora) return;

    modalEstadoAseguradora.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    limpiarMensajeEstadoAseguradora();

    if (aseguradoraEstadoId) aseguradoraEstadoId.value = '';
    if (aseguradoraNuevoEstado) aseguradoraNuevoEstado.value = '';

    if (elementoConFocoAntesDelModalEstado instanceof HTMLElement) {
        elementoConFocoAntesDelModalEstado.focus();
    }
}

async function confirmarEstadoAseguradora() {
    const id = Number(aseguradoraEstadoId?.value ?? 0);
    const nuevoEstado = String(aseguradoraNuevoEstado?.value ?? '');
    const aseguradora = obtenerAseguradoraPorId(id);

    if (!aseguradora || !['0', '1'].includes(nuevoEstado)) {
        mostrarMensajeEstadoAseguradora('No se pudo identificar la operación seleccionada.');
        return;
    }

    limpiarMensajeEstadoAseguradora();
    cambiarEstadoBotonConfirmacion(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/aseguradora?action=cambiar_estado`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ aseg_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cambiar el estado de la aseguradora.');
        }

        cerrarModalEstadoAseguradora();
        await cargarAseguradoras();
    } catch (error) {
        console.error('Error al cambiar el estado de la aseguradora:', error);
        mostrarMensajeEstadoAseguradora(error.message || 'No se pudo cambiar el estado de la aseguradora.');
    } finally {
        cambiarEstadoBotonConfirmacion(false);
    }
}

function cambiarEstadoBotonConfirmacion(procesando) {
    if (!btnConfirmarEstadoAseguradora) return;

    btnConfirmarEstadoAseguradora.disabled = procesando;

    if (!textoBtnConfirmarEstadoAseguradora) return;

    const nuevoEstado = String(aseguradoraNuevoEstado?.value ?? '');
    const textoAccion = nuevoEstado === '1' ? 'Activar' : 'Desactivar';

    textoBtnConfirmarEstadoAseguradora.textContent = procesando ? 'Procesando...' : textoAccion;
}

function mostrarMensajeEstadoAseguradora(mensaje) {
    if (!mensajeEstadoAseguradora) return;

    mensajeEstadoAseguradora.textContent = mensaje;
    mensajeEstadoAseguradora.hidden = false;
}

function limpiarMensajeEstadoAseguradora() {
    if (!mensajeEstadoAseguradora) return;

    mensajeEstadoAseguradora.textContent = '';
    mensajeEstadoAseguradora.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Eliminar aseguradora
|--------------------------------------------------------------------------
*/

function seleccionarAseguradoraParaEliminar(id) {
    const aseguradora = obtenerAseguradoraPorId(id);

    if (!aseguradora) {
        console.error('No se encontró la aseguradora seleccionada.');
        return;
    }

    abrirModalEliminarAseguradora(aseguradora);
}

function abrirModalEliminarAseguradora(aseguradora) {
    if (!modalEliminarAseguradora) return;

    elementoConFocoAntesDelModalEliminar = document.activeElement;

    if (aseguradoraEliminarId) aseguradoraEliminarId.value = String(aseguradora.id);

    if (descripcionModalEliminarAseguradora) {
        descripcionModalEliminarAseguradora.textContent = `¿Deseas eliminar permanentemente la aseguradora "${aseguradora.nombre}"?`;
    }

    limpiarMensajeEliminarAseguradora();
    cerrarMenusAcciones();

    modalEliminarAseguradora.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        btnConfirmarEliminarAseguradora?.focus();
    }, 0);
}

function cerrarModalEliminarAseguradora(forzarCierre = false) {
    if (btnConfirmarEliminarAseguradora?.disabled && !forzarCierre) return;

    if (!modalEliminarAseguradora) return;

    modalEliminarAseguradora.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    limpiarMensajeEliminarAseguradora();

    if (aseguradoraEliminarId) aseguradoraEliminarId.value = '';

    if (
        elementoConFocoAntesDelModalEliminar instanceof HTMLElement
        && document.body.contains(elementoConFocoAntesDelModalEliminar)
    ) {
        elementoConFocoAntesDelModalEliminar.focus();
    }

    elementoConFocoAntesDelModalEliminar = null;
}

async function confirmarEliminacionAseguradora() {
    const id = Number(aseguradoraEliminarId?.value ?? 0);
    const aseguradora = obtenerAseguradoraPorId(id);

    if (!aseguradora) {
        mostrarMensajeEliminarAseguradora('No se pudo identificar la aseguradora seleccionada.');
        return;
    }

    limpiarMensajeEliminarAseguradora();
    cambiarEstadoBotonEliminar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/aseguradora?action=eliminar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ aseg_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar la aseguradora.');
        }

        cambiarEstadoBotonEliminar(false);
        cerrarModalEliminarAseguradora(true);

        await cargarAseguradoras();
    } catch (error) {
        console.error('Error al eliminar la aseguradora:', error);
        mostrarMensajeEliminarAseguradora(error.message || 'No se pudo eliminar la aseguradora.');
    } finally {
        cambiarEstadoBotonEliminar(false);
    }
}

function cambiarEstadoBotonEliminar(procesando) {
    if (!btnConfirmarEliminarAseguradora) return;

    btnConfirmarEliminarAseguradora.disabled = procesando;

    if (!textoBtnConfirmarEliminarAseguradora) return;

    textoBtnConfirmarEliminarAseguradora.textContent = procesando ? 'Eliminando...' : 'Eliminar';
}

function mostrarMensajeEliminarAseguradora(mensaje) {
    if (!mensajeEliminarAseguradora) return;

    mensajeEliminarAseguradora.textContent = mensaje;
    mensajeEliminarAseguradora.hidden = false;
}

function limpiarMensajeEliminarAseguradora() {
    if (!mensajeEliminarAseguradora) return;

    mensajeEliminarAseguradora.textContent = '';
    mensajeEliminarAseguradora.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Buscar aseguradora por ID
|--------------------------------------------------------------------------
*/

function obtenerAseguradoraPorId(id) {
    return aseguradoras.find((aseguradora) => Number(aseguradora.id) === Number(id)) ?? null;
}

/*
|--------------------------------------------------------------------------
| Contadores
|--------------------------------------------------------------------------
*/

function actualizarContadoresPaginados(cantidadFiltrada, cantidadTotal) {
    if (totalAseguradoras) {
        totalAseguradoras.textContent =
            cantidadFiltrada === 1
                ? 'Se encontró 1 aseguradora.'
                : `Se encontraron ${cantidadFiltrada} aseguradoras.`;
    }

    if (!resumenAseguradoras) return;

    if (cantidadFiltrada === 0) {
        resumenAseguradoras.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaAseguradoras === 'todos') {
        resumenAseguradoras.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaAseguradoras);
    const inicio = (paginaActualAseguradoras - 1) * limite + 1;
    const fin = Math.min(paginaActualAseguradoras * limite, cantidadFiltrada);

    resumenAseguradoras.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

/*
|--------------------------------------------------------------------------
| Estados visuales
|--------------------------------------------------------------------------
*/

function mostrarEstadoCarga() {
    if (tablaAseguradorasBody) {
        tablaAseguradorasBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando aseguradoras...</span>
                </td>
            </tr>
        `;
    }

    if (totalAseguradoras) totalAseguradoras.textContent = 'Consultando aseguradoras...';
    if (resumenAseguradoras) resumenAseguradoras.textContent = 'Cargando registros...';
}

function mostrarEstadoError(mensaje) {
    if (tablaAseguradorasBody) {
        tablaAseguradorasBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }

    if (totalAseguradoras) totalAseguradoras.textContent = 'No se pudieron consultar las aseguradoras.';
    if (resumenAseguradoras) resumenAseguradoras.textContent = 'No hay información disponible.';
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
