'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/colegiatura/administrar/requisitos`;

let listadoRequisitos = [];
let filtradosRequisitos = [];
let paginaActualReq = 1;
let registrosPorPaginaReq = 5;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaRequisitosBody = document.getElementById('tablaRequisitosBody');
const totalRequisitos = document.getElementById('totalRequisitos');
const resumenRequisitos = document.getElementById('resumenRequisitos');
const buscarRequisitoInput = document.getElementById('buscarRequisito');
const filtrarEstadoRequisitoSelect = document.getElementById('filtrarEstadoRequisito');
const btnLimpiarFiltrosRequisito = document.getElementById('btnLimpiarFiltrosRequisito');

const registrosPorPaginaRequisitosSelect = document.getElementById('registrosPorPaginaRequisitos');
const registrosPorPaginaRequisitosInferiorSelect = document.getElementById('registrosPorPaginaRequisitosInferior');

const modalRequisito = document.getElementById('modalRequisito');
const formRequisito = document.getElementById('formRequisito');
const modoFormularioRequisito = document.getElementById('modoFormularioRequisito');
const requisitoId = document.getElementById('requisitoId');
const requisitoNombreWeb = document.getElementById('requisitoNombreWeb');
const requisitoNombreApp = document.getElementById('requisitoNombreApp');
const requisitoAbreviatura = document.getElementById('requisitoAbreviatura');
const requisitoCategoria = document.getElementById('requisitoCategoria');
const tituloModalRequisito = document.getElementById('tituloModalRequisito');
const textoBtnGuardarRequisito = document.getElementById('textoBtnGuardarRequisito');
const btnGuardarRequisito = document.getElementById('btnGuardarRequisito');
const iconoBtnGuardarRequisito = document.getElementById('iconoBtnGuardarRequisito');
const mensajeFormularioRequisito = document.getElementById('mensajeFormularioRequisito');
const errorRequisitoNombreWeb = document.getElementById('errorRequisitoNombreWeb');
const errorRequisitoAbreviatura = document.getElementById('errorRequisitoAbreviatura');

let elementoConFocoAntesDelModal = null;

const modalEstadoRequisito = document.getElementById('modalEstadoRequisito');
const requisitoEstadoId = document.getElementById('requisitoEstadoId');
const descripcionModalEstadoRequisito = document.getElementById('descripcionModalEstadoRequisito');
const mensajeEstadoRequisito = document.getElementById('mensajeEstadoRequisito');
const btnConfirmarEstadoRequisito = document.getElementById('btnConfirmarEstadoRequisito');
const textoBtnConfirmarEstadoRequisito = document.getElementById('textoBtnConfirmarEstadoRequisito');

const modalEliminarRequisito = document.getElementById('modalEliminarRequisito');
const requisitoEliminarId = document.getElementById('requisitoEliminarId');
const descripcionModalEliminarRequisito = document.getElementById('descripcionModalEliminarRequisito');
const mensajeEliminarRequisito = document.getElementById('mensajeEliminarRequisito');
const btnConfirmarEliminarRequisito = document.getElementById('btnConfirmarEliminarRequisito');
const textoBtnConfirmarEliminarRequisito = document.getElementById('textoBtnConfirmarEliminarRequisito');

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarRequisitos();

async function iniciarRequisitos() {
    configurarEventos();
    await cargarListado();
}

function configurarEventos() {
    buscarRequisitoInput?.addEventListener('input', () => {
        paginaActualReq = 1;
        filtrarTabla();
    });

    filtrarEstadoRequisitoSelect?.addEventListener('change', () => {
        paginaActualReq = 1;
        filtrarTabla();
    });

    btnLimpiarFiltrosRequisito?.addEventListener('click', limpiarFiltrosRequisito);

    registrosPorPaginaRequisitosSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaReq);
    registrosPorPaginaRequisitosInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaReq);

    document.addEventListener('click', controlarClickPaginacionReq);

    document.getElementById('btnNuevoRequisito')?.addEventListener('click', abrirModalCrear);
    document.getElementById('btnCerrarModalRequisito')?.addEventListener('click', cerrarModalFormulario);
    document.getElementById('btnCancelarRequisito')?.addEventListener('click', cerrarModalFormulario);
    modalRequisito?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="requisito"]')) {
            cerrarModalFormulario();
        }
    });

    requisitoAbreviatura?.addEventListener('input', () => {
        requisitoAbreviatura.value = requisitoAbreviatura.value.toUpperCase();
        requisitoAbreviatura.classList.remove('is-invalid');
    });

    requisitoNombreWeb?.addEventListener('input', () => requisitoNombreWeb.classList.remove('is-invalid'));

    formRequisito?.addEventListener('submit', guardarRequisito);

    document.getElementById('btnCerrarModalEstadoRequisito')?.addEventListener('click', cerrarModalEstado);
    document.getElementById('btnCancelarEstadoRequisito')?.addEventListener('click', cerrarModalEstado);
    modalEstadoRequisito?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="estado-requisito"]')) {
            cerrarModalEstado();
        }
    });
    btnConfirmarEstadoRequisito?.addEventListener('click', ejecutarCambioEstado);

    document.getElementById('btnCerrarModalEliminarRequisito')?.addEventListener('click', () => cerrarModalEliminar());
    document.getElementById('btnCancelarEliminarRequisito')?.addEventListener('click', () => cerrarModalEliminar());
    modalEliminarRequisito?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="eliminar-requisito"]')) {
            cerrarModalEliminar();
        }
    });
    btnConfirmarEliminarRequisito?.addEventListener('click', ejecutarEliminacion);

    document.addEventListener('click', (evento) => {
        const elementoAccion = evento.target.closest('[data-action]');

        if (!elementoAccion) {
            cerrarMenusAcciones();
            return;
        }

        const accion = elementoAccion.dataset.action;
        const id = Number(elementoAccion.dataset.id);

        if (accion === 'abrir-menu') {
            evento.stopPropagation();
            alternarMenu(id, elementoAccion);
            return;
        }

        if (accion === 'editar') {
            cerrarMenusAcciones();
            abrirModalEditar(id);
            return;
        }

        if (accion === 'cambiar-estado') {
            cerrarMenusAcciones();
            abrirModalEstado(id);
            return;
        }

        if (accion === 'eliminar') {
            cerrarMenusAcciones();
            abrirModalEliminar(id);
        }
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') {
            return;
        }

        if (modalEliminarRequisito && !modalEliminarRequisito.hidden) {
            cerrarModalEliminar();
            return;
        }

        if (modalEstadoRequisito && !modalEstadoRequisito.hidden) {
            cerrarModalEstado();
            return;
        }

        if (modalRequisito && !modalRequisito.hidden) {
            cerrarModalFormulario();
            return;
        }

        cerrarMenusAcciones();
    });

    window.addEventListener('resize', cerrarMenusAcciones);
}

function normalizarTexto(valor) {
    return String(valor ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(DIACRITICOS, '')
        .trim();
}

const DIACRITICOS = /[\u0300-\u036f]/g;

/*
|--------------------------------------------------------------------------
| Consultar requisitos
|--------------------------------------------------------------------------
*/

async function cargarListado() {
    mostrarEstadoCarga();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los requisitos.');
        }

        listadoRequisitos = Array.isArray(resultado.data) ? resultado.data : [];
        filtrarTabla();
    } catch (error) {
        console.error('Error al cargar requisitos:', error);
        mostrarEstadoError(error.message || 'No se pudieron cargar los requisitos.');
    }
}

function limpiarFiltrosRequisito() {
    if (buscarRequisitoInput) buscarRequisitoInput.value = '';
    if (filtrarEstadoRequisitoSelect) filtrarEstadoRequisitoSelect.value = '';

    paginaActualReq = 1;
    filtrarTabla();
}

function filtrarTabla() {
    cerrarMenusAcciones();

    const textoBusqueda = normalizarTexto(buscarRequisitoInput?.value ?? '');
    const estadoSeleccionado = String(filtrarEstadoRequisitoSelect?.value ?? '');

    filtradosRequisitos = listadoRequisitos.filter((item) => {
        const nombreWeb = normalizarTexto(item.nombre_web);
        const nombreApp = normalizarTexto(item.nombre_app);
        const abreviatura = normalizarTexto(item.abreviatura);

        const coincideBusqueda =
            textoBusqueda === ''
            || nombreWeb.includes(textoBusqueda)
            || nombreApp.includes(textoBusqueda)
            || abreviatura.includes(textoBusqueda);

        const coincideEstado = estadoSeleccionado === '' || String(item.estado) === estadoSeleccionado;

        return coincideBusqueda && coincideEstado;
    });

    renderizarPaginaReq();
}

/*
|--------------------------------------------------------------------------
| Paginación (mismo motor que categorias.js — ver AUDITORIA_INTRANET.md)
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaReq(evento) {
    const valor = String(
        evento?.target?.value ?? registrosPorPaginaRequisitosSelect?.value ?? 'todos'
    );

    registrosPorPaginaReq = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaRequisitosSelect) {
        registrosPorPaginaRequisitosSelect.value = valor;
    }

    if (registrosPorPaginaRequisitosInferiorSelect) {
        registrosPorPaginaRequisitosInferiorSelect.value = valor;
    }

    paginaActualReq = 1;

    renderizarPaginaReq();
}

function renderizarPaginaReq() {
    const totalResultados = filtradosRequisitos.length;
    const totalPaginas = obtenerTotalPaginasReq();

    if (paginaActualReq > totalPaginas) {
        paginaActualReq = Math.max(totalPaginas, 1);
    }

    let registrosPagina = filtradosRequisitos;

    if (registrosPorPaginaReq !== 'todos') {
        const limite = Number(registrosPorPaginaReq);
        const inicio = (paginaActualReq - 1) * limite;

        registrosPagina = filtradosRequisitos.slice(inicio, inicio + limite);
    }

    renderizarRequisitos(registrosPagina);
    actualizarContadoresPaginadosReq(totalResultados, listadoRequisitos.length);
    renderizarPaginacionReq(totalPaginas);
}

function obtenerTotalPaginasReq() {
    if (registrosPorPaginaReq === 'todos') {
        return 1;
    }

    const limite = Number(registrosPorPaginaReq);

    if (limite <= 0) {
        return 1;
    }

    return Math.max(1, Math.ceil(filtradosRequisitos.length / limite));
}

function cambiarPaginaReq(pagina) {
    const totalPaginas = obtenerTotalPaginasReq();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualReq) {
        return;
    }

    paginaActualReq = pagina;

    renderizarPaginaReq();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionReq(totalPaginas) {
    const contenedorSuperior = document.getElementById('paginacionRequisitosSuperior');
    const contenedorInferior = document.getElementById('paginacionRequisitosInferior');
    const html = crearControlesPaginacionReq(totalPaginas);

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) {
            return;
        }

        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionReq(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesReq(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActualReq;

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
            data-pagination-page="${paginaActualReq - 1}"
            aria-label="Página anterior"
            title="Página anterior"
            ${paginaActualReq <= 1 ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>

        ${botones}

        <button
            type="button"
            class="maintenance-pagination__button"
            data-pagination-page="${paginaActualReq + 1}"
            aria-label="Página siguiente"
            title="Página siguiente"
            ${paginaActualReq >= paginasDisponibles ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function obtenerPaginasVisiblesReq(totalPaginas) {
    if (totalPaginas <= 5) {
        return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    }

    if (paginaActualReq <= 3) {
        return [1, 2, 3, '...', totalPaginas];
    }

    if (paginaActualReq >= totalPaginas - 2) {
        return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    }

    return [1, '...', paginaActualReq, '...', totalPaginas];
}

function controlarClickPaginacionReq(evento) {
    const boton = evento.target.closest('[data-pagination-page]');

    if (!boton || boton.disabled) {
        return;
    }

    cambiarPaginaReq(Number(boton.dataset.paginationPage));
}

function actualizarContadoresPaginadosReq(cantidadFiltrada, cantidadTotal) {
    if (totalRequisitos) {
        totalRequisitos.textContent = cantidadFiltrada === 1
            ? 'Se encontró 1 requisito.'
            : `Se encontraron ${cantidadFiltrada} requisitos.`;
    }

    if (!resumenRequisitos) {
        return;
    }

    if (cantidadFiltrada === 0) {
        resumenRequisitos.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaReq === 'todos') {
        resumenRequisitos.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaReq);
    const inicio = (paginaActualReq - 1) * limite + 1;
    const fin = Math.min(paginaActualReq * limite, cantidadFiltrada);

    resumenRequisitos.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

function renderizarRequisitos(registros) {
    if (!tablaRequisitosBody) {
        return;
    }

    if (registros.length === 0) {
        tablaRequisitosBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron requisitos.</span>
                </td>
            </tr>
        `;

        return;
    }

    tablaRequisitosBody.innerHTML = registros.map(crearFilaRequisito).join('');
}

/*
|--------------------------------------------------------------------------
| Crear fila
|--------------------------------------------------------------------------
*/

function crearFilaRequisito(item) {
    const estaActivo = String(item.estado) === '1';
    const id = escaparHtml(item.id);
    const nombreWeb = escaparHtml(item.nombre_web);

    return `
        <tr>
            <td class="column-id">${id}</td>
            <td class="category-name">${nombreWeb}${item.cat_id ? `<br><small>${escaparHtml(item.categoria_texto || '')}</small>` : ''}</td>
            <td>${escaparHtml(item.nombre_app || '-')}</td>
            <td>${escaparHtml(item.abreviatura)}</td>
            <td>
                <span class="status-badge ${estaActivo ? 'status-badge--active' : 'status-badge--inactive'}">
                    ${escaparHtml(item.estado_texto)}
                </span>
            </td>
            <td class="column-actions">
                <div class="row-actions row-actions--inline">
                    <button type="button" class="row-actions-button" data-action="editar" data-id="${id}" title="Editar" aria-label="Editar ${nombreWeb}">
                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="row-actions-button ${estaActivo ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}" data-action="cambiar-estado" data-id="${id}" title="${estaActivo ? 'Desactivar' : 'Activar'}" aria-label="${estaActivo ? 'Desactivar' : 'Activar'} ${nombreWeb}">
                        <i class="fa-solid ${estaActivo ? 'fa-ban' : 'fa-check'}" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${id}" title="Eliminar" aria-label="Eliminar ${nombreWeb}">
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    </button>
                </div>
            </td>
        </tr>
    `;
}

function cerrarMenusAcciones() {
    document.querySelectorAll('.row-actions-menu.is-open').forEach((menu) => menu.classList.remove('is-open'));
}

function alternarMenu(id, boton) {
    const menu = document.querySelector(`[data-menu-id="${id}"]`);
    if (!menu) {
        return;
    }

    const estabaAbierto = menu.classList.contains('is-open');
    cerrarMenusAcciones();

    if (!estabaAbierto) {
        menu.classList.add('is-open');
        boton.setAttribute('aria-expanded', 'true');
    }
}

/*
|--------------------------------------------------------------------------
| Modal crear/editar
|--------------------------------------------------------------------------
*/

function abrirModalCrear() {
    if (!modalRequisito || !formRequisito) {
        return;
    }

    elementoConFocoAntesDelModal = document.activeElement;

    formRequisito.reset();
    limpiarErroresFormulario();
    requisitoCategoria?.dispatchEvent(new Event('change', { bubbles: true }));

    modoFormularioRequisito.value = 'crear';
    requisitoId.value = '';
    tituloModalRequisito.textContent = 'Nuevo requisito';
    cambiarEstadoBotonGuardar(false);

    mostrarModalFormulario();
}

function abrirModalEditar(id) {
    const item = obtenerRequisitoPorId(id);

    if (!item) {
        console.error('No se encontró el requisito seleccionado.');
        return;
    }

    if (!modalRequisito || !formRequisito) {
        return;
    }

    elementoConFocoAntesDelModal = document.activeElement;

    formRequisito.reset();
    limpiarErroresFormulario();

    modoFormularioRequisito.value = 'editar';
    requisitoId.value = item.id;
    requisitoNombreWeb.value = item.nombre_web || '';
    requisitoNombreApp.value = item.nombre_app || '';
    requisitoAbreviatura.value = item.abreviatura || '';
    if (requisitoCategoria) {
        requisitoCategoria.value = item.cat_id ? String(item.cat_id) : '';
        requisitoCategoria.dispatchEvent(new Event('change', { bubbles: true }));
    }

    tituloModalRequisito.textContent = 'Editar requisito';
    cambiarEstadoBotonGuardar(false);

    mostrarModalFormulario();
}

function mostrarModalFormulario() {
    cerrarMenusAcciones();
    modalRequisito.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => requisitoNombreWeb?.focus(), 0);
}

function cerrarModalFormulario() {
    if (!modalRequisito) {
        return;
    }

    modalRequisito.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (elementoConFocoAntesDelModal instanceof HTMLElement) {
        elementoConFocoAntesDelModal.focus();
    }
}

async function guardarRequisito(evento) {
    evento.preventDefault();
    limpiarErroresFormulario();

    const modo = modoFormularioRequisito.value;

    const payload = {
        req_id: Number(requisitoId.value || 0),
        req_nombre_web: requisitoNombreWeb.value.replace(/\s+/g, ' ').trim(),
        req_nombre_app: requisitoNombreApp.value.replace(/\s+/g, ' ').trim(),
        req_abreviatura: requisitoAbreviatura.value.trim().toUpperCase(),
        req_cat_id: requisitoCategoria ? Number(requisitoCategoria.value || 0) : 0
    };

    let formularioValido = true;

    if (payload.req_nombre_web === '') {
        mostrarErrorCampo(requisitoNombreWeb, errorRequisitoNombreWeb, 'Ingresa la descripción del requisito.');
        formularioValido = false;
    }

    if (payload.req_abreviatura === '') {
        mostrarErrorCampo(requisitoAbreviatura, errorRequisitoAbreviatura, 'Ingresa la abreviatura/código del requisito.');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormulario('Revisa los campos señalados.');
        return;
    }

    cambiarEstadoBotonGuardar(true);

    try {
        const accion = modo === 'editar' ? 'actualizar' : 'crear';

        const respuesta = await fetch(`${API_URL}?action=${accion}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApi(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo guardar el requisito.');
        }

        cerrarModalFormulario();
        await cargarListado();
    } catch (error) {
        console.error('Error al guardar el requisito:', error);
        mostrarMensajeFormulario(error.message || 'No se pudo guardar el requisito.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function mostrarErroresApi(errors) {
    if (errors.req_nombre_web) {
        mostrarErrorCampo(requisitoNombreWeb, errorRequisitoNombreWeb, errors.req_nombre_web);
    }

    if (errors.req_abreviatura) {
        mostrarErrorCampo(requisitoAbreviatura, errorRequisitoAbreviatura, errors.req_abreviatura);
    }
}

function mostrarErrorCampo(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormulario() {
    [requisitoNombreWeb, requisitoAbreviatura].forEach((campo) => campo?.classList.remove('is-invalid'));
    [errorRequisitoNombreWeb, errorRequisitoAbreviatura].forEach((contenedor) => {
        if (contenedor) {
            contenedor.textContent = '';
        }
    });

    if (mensajeFormularioRequisito) {
        mensajeFormularioRequisito.textContent = '';
        mensajeFormularioRequisito.hidden = true;
    }
}

function mostrarMensajeFormulario(mensaje) {
    if (!mensajeFormularioRequisito) {
        return;
    }

    mensajeFormularioRequisito.textContent = mensaje;
    mensajeFormularioRequisito.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarRequisito) {
        return;
    }

    btnGuardarRequisito.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título del
    // modal, así que el botón no repite el nombre del requisito.
    const texto = guardando ? 'Guardando...' : 'Aceptar';

    if (textoBtnGuardarRequisito) {
        textoBtnGuardarRequisito.textContent = texto;
    }

    btnGuardarRequisito.setAttribute('title', texto);

    if (iconoBtnGuardarRequisito) {
        iconoBtnGuardarRequisito.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Modal cambiar estado
|--------------------------------------------------------------------------
*/

function abrirModalEstado(id) {
    const item = obtenerRequisitoPorId(id);

    if (!item || !modalEstadoRequisito) {
        return;
    }

    const estaActivo = String(item.estado) === '1';
    const accion = estaActivo ? 'Desactivar' : 'Activar';

    requisitoEstadoId.value = String(item.id);
    descripcionModalEstadoRequisito.textContent = `¿Deseas ${accion.toLowerCase()} el requisito "${item.nombre_web}"?`;
    textoBtnConfirmarEstadoRequisito.textContent = accion;

    limpiarMensajeEstado();
    cerrarMenusAcciones();
    modalEstadoRequisito.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => btnConfirmarEstadoRequisito?.focus(), 0);
}

function cerrarModalEstado() {
    if (!modalEstadoRequisito) {
        return;
    }

    modalEstadoRequisito.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEstado();
    requisitoEstadoId.value = '';
}

async function ejecutarCambioEstado() {
    const id = Number(requisitoEstadoId.value || 0);

    if (id <= 0) {
        mostrarMensajeEstado('No se pudo identificar el requisito.');
        return;
    }

    limpiarMensajeEstado();
    btnConfirmarEstadoRequisito.disabled = true;

    try {
        const respuesta = await fetch(`${API_URL}?action=cambiar_estado`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ req_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cambiar el estado.');
        }

        cerrarModalEstado();
        await cargarListado();
    } catch (error) {
        console.error('Error al cambiar el estado:', error);
        mostrarMensajeEstado(error.message || 'No se pudo cambiar el estado.');
    } finally {
        btnConfirmarEstadoRequisito.disabled = false;
    }
}

function mostrarMensajeEstado(mensaje) {
    if (!mensajeEstadoRequisito) {
        return;
    }

    mensajeEstadoRequisito.textContent = mensaje;
    mensajeEstadoRequisito.hidden = false;
}

function limpiarMensajeEstado() {
    if (!mensajeEstadoRequisito) {
        return;
    }

    mensajeEstadoRequisito.textContent = '';
    mensajeEstadoRequisito.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Modal eliminar
|--------------------------------------------------------------------------
*/

function abrirModalEliminar(id) {
    const item = obtenerRequisitoPorId(id);

    if (!item || !modalEliminarRequisito) {
        return;
    }

    requisitoEliminarId.value = String(item.id);
    descripcionModalEliminarRequisito.textContent = `¿Deseas eliminar el requisito "${item.nombre_web}" de la lista?`;

    limpiarMensajeEliminar();
    cerrarMenusAcciones();
    modalEliminarRequisito.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => btnConfirmarEliminarRequisito?.focus(), 0);
}

function cerrarModalEliminar(forzarCierre = false) {
    if (btnConfirmarEliminarRequisito?.disabled && !forzarCierre) {
        return;
    }

    if (!modalEliminarRequisito) {
        return;
    }

    modalEliminarRequisito.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEliminar();
    requisitoEliminarId.value = '';
}

async function ejecutarEliminacion() {
    const id = Number(requisitoEliminarId.value || 0);

    if (id <= 0) {
        mostrarMensajeEliminar('No se pudo identificar el requisito.');
        return;
    }

    limpiarMensajeEliminar();
    cambiarEstadoBotonEliminar(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=eliminar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ req_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar el requisito.');
        }

        cambiarEstadoBotonEliminar(false);
        cerrarModalEliminar(true);
        await cargarListado();
    } catch (error) {
        console.error('Error al eliminar el requisito:', error);
        mostrarMensajeEliminar(error.message || 'No se pudo eliminar el requisito.');
    } finally {
        cambiarEstadoBotonEliminar(false);
    }
}

function cambiarEstadoBotonEliminar(procesando) {
    if (!btnConfirmarEliminarRequisito) {
        return;
    }

    btnConfirmarEliminarRequisito.disabled = procesando;

    if (textoBtnConfirmarEliminarRequisito) {
        textoBtnConfirmarEliminarRequisito.textContent = procesando ? 'Eliminando...' : 'Eliminar';
    }
}

function mostrarMensajeEliminar(mensaje) {
    if (!mensajeEliminarRequisito) {
        return;
    }

    mensajeEliminarRequisito.textContent = mensaje;
    mensajeEliminarRequisito.hidden = false;
}

function limpiarMensajeEliminar() {
    if (!mensajeEliminarRequisito) {
        return;
    }

    mensajeEliminarRequisito.textContent = '';
    mensajeEliminarRequisito.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/

function obtenerRequisitoPorId(id) {
    return listadoRequisitos.find((item) => Number(item.id) === Number(id)) ?? null;
}

function mostrarEstadoCarga() {
    if (tablaRequisitosBody) {
        tablaRequisitosBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando requisitos...</span>
                </td>
            </tr>
        `;
    }

    if (totalRequisitos) {
        totalRequisitos.textContent = 'Consultando requisitos...';
    }

    if (resumenRequisitos) {
        resumenRequisitos.textContent = 'Cargando registros...';
    }
}

function mostrarEstadoError(mensaje) {
    if (tablaRequisitosBody) {
        tablaRequisitosBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }

    if (totalRequisitos) {
        totalRequisitos.textContent = 'No se pudieron consultar los requisitos.';
    }

    if (resumenRequisitos) {
        resumenRequisitos.textContent = 'No hay información disponible.';
    }
}
})();
