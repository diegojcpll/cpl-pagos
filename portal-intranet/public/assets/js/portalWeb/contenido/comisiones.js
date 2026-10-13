'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Comisiones — reescrito para usar la misma arquitectura maintenance-*
| que categorias.php (plantilla base del proyecto): fetch() con
| acciones listar/crear/editar/cambiar_estado/eliminar, paginación
| numerada con elipsis, acciones en línea (sin menú "···"), y modales
| .maintenance-modal en vez de .com-modal-overlay.
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/portalweb/contenido/comisiones`;

let listadoComisiones = [];
let filtradosComisiones = [];
let paginaActualCom = 1;
let registrosPorPaginaCom = 5;
let _selectedIconoFile = null;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaComisionesBody = document.getElementById('tablaComisionesBody');
const totalComisiones = document.getElementById('totalComisiones');
const resumenComisiones = document.getElementById('resumenComisiones');
const buscarComisionInput = document.getElementById('buscarComision');
const filtrarEstadoComisionSelect = document.getElementById('filtrarEstadoComision');
const btnLimpiarFiltrosComision = document.getElementById('btnLimpiarFiltrosComision');

const registrosPorPaginaComisionesSelect = document.getElementById('registrosPorPaginaComisiones');
const registrosPorPaginaComisionesInferiorSelect = document.getElementById('registrosPorPaginaComisionesInferior');

const vistaListaComisiones = document.getElementById('vistaListaComisiones');
const vistaFormularioComision = document.getElementById('vistaFormularioComision');
const formComision = document.getElementById('formComision');
const modoFormularioComision = document.getElementById('modoFormularioComision');
const comisionId = document.getElementById('comisionId');
const comisionTitulo = document.getElementById('comisionTitulo');
const comisionResponsable = document.getElementById('comisionResponsable');
const comisionOrden = document.getElementById('comisionOrden');
const comisionDescripcion = document.getElementById('comisionDescripcion');
const comisionActiva = document.getElementById('comisionActiva');
const comisionIconoInput = document.getElementById('comisionIconoInput');
const comisionIconoWrap = document.getElementById('comisionIconoWrap');
const comisionIconoPreview = document.getElementById('comisionIconoPreview');
const comisionFuncionesLista = document.getElementById('comisionFuncionesLista');
const comisionFuncionesVacio = document.getElementById('comisionFuncionesVacio');
const tituloModalComision = document.getElementById('tituloModalComision');
const descripcionModalComision = document.getElementById('descripcionModalComision');
const textoBtnGuardarComision = document.getElementById('textoBtnGuardarComision');
const iconoBtnGuardarComision = document.getElementById('iconoBtnGuardarComision');
const btnGuardarComision = document.getElementById('btnGuardarComision');
const mensajeFormularioComision = document.getElementById('mensajeFormularioComision');
const errorComisionTitulo = document.getElementById('errorComisionTitulo');

let elementoConFocoAntesDelModal = null;
let _iconoActualUrl = '';

const modalEstadoComision = document.getElementById('modalEstadoComision');
const comisionEstadoId = document.getElementById('comisionEstadoId');
const descripcionModalEstadoComision = document.getElementById('descripcionModalEstadoComision');
const mensajeEstadoComision = document.getElementById('mensajeEstadoComision');
const btnConfirmarEstadoComision = document.getElementById('btnConfirmarEstadoComision');
const textoBtnConfirmarEstadoComision = document.getElementById('textoBtnConfirmarEstadoComision');

const modalEliminarComision = document.getElementById('modalEliminarComision');
const comisionEliminarId = document.getElementById('comisionEliminarId');
const descripcionModalEliminarComision = document.getElementById('descripcionModalEliminarComision');
const mensajeEliminarComision = document.getElementById('mensajeEliminarComision');
const btnConfirmarEliminarComision = document.getElementById('btnConfirmarEliminarComision');

const modalVerComision = document.getElementById('modalVerComision');
const tituloModalVerComision = document.getElementById('tituloModalVerComision');
const comisionVerResponsable = document.getElementById('comisionVerResponsable');
const comisionVerIcono = document.getElementById('comisionVerIcono');
const comisionVerDescripcionWrap = document.getElementById('comisionVerDescripcionWrap');
const comisionVerDescripcion = document.getElementById('comisionVerDescripcion');
const comisionVerFunciones = document.getElementById('comisionVerFunciones');
const comisionVerSinFunciones = document.getElementById('comisionVerSinFunciones');

const PERMISOS_COMISIONES = window.__PERMISOS_COMISIONES || {};

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarComisiones();

async function iniciarComisiones() {
    configurarEventos();
    await cargarListado();
}

function configurarEventos() {
    buscarComisionInput?.addEventListener('input', () => {
        paginaActualCom = 1;
        filtrarTabla();
    });

    filtrarEstadoComisionSelect?.addEventListener('change', () => {
        paginaActualCom = 1;
        filtrarTabla();
    });

    btnLimpiarFiltrosComision?.addEventListener('click', limpiarFiltrosCom);

    registrosPorPaginaComisionesSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaCom);
    registrosPorPaginaComisionesInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaCom);

    document.getElementById('btnNuevaComision')?.addEventListener('click', abrirModalCrear);
    document.getElementById('btnVolverListaComision')?.addEventListener('click', cerrarModalFormulario);
    document.getElementById('btnCancelarComision')?.addEventListener('click', cerrarModalFormulario);

    comisionTitulo?.addEventListener('input', () => {
        comisionTitulo.classList.remove('is-invalid');
        if (errorComisionTitulo) errorComisionTitulo.textContent = '';
    });

    formComision?.addEventListener('submit', guardarComision);

    document.getElementById('btnAgregarFuncion')?.addEventListener('click', () => agregarFuncion(''));

    _configurarSubidaIcono();

    document.getElementById('btnCerrarModalEstadoComision')?.addEventListener('click', cerrarModalEstado);
    document.getElementById('btnCancelarEstadoComision')?.addEventListener('click', cerrarModalEstado);
    modalEstadoComision?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="estado-comision"]')) {
            cerrarModalEstado();
        }
    });
    btnConfirmarEstadoComision?.addEventListener('click', ejecutarCambioEstado);

    document.getElementById('btnCerrarModalEliminarComision')?.addEventListener('click', cerrarModalEliminar);
    document.getElementById('btnCancelarEliminarComision')?.addEventListener('click', cerrarModalEliminar);
    modalEliminarComision?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="eliminar-comision"]')) {
            cerrarModalEliminar();
        }
    });
    btnConfirmarEliminarComision?.addEventListener('click', ejecutarEliminacion);

    document.getElementById('btnCerrarModalVerComision')?.addEventListener('click', cerrarModalVer);
    document.getElementById('btnCerrarVerComision')?.addEventListener('click', cerrarModalVer);
    modalVerComision?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="ver-comision"]')) {
            cerrarModalVer();
        }
    });

    document.addEventListener('click', controlarClickComisionGeneral);

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') return;

        if (modalEliminarComision && !modalEliminarComision.hidden) {
            cerrarModalEliminar();
            return;
        }

        if (modalEstadoComision && !modalEstadoComision.hidden) {
            cerrarModalEstado();
            return;
        }

        if (modalVerComision && !modalVerComision.hidden) {
            cerrarModalVer();
        }
    });
}

function normalizarTexto(valor) {
    return String(valor ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim();
}

/*
|--------------------------------------------------------------------------
| Consultar comisiones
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
            throw new Error(resultado.msg || 'No se pudieron cargar las comisiones.');
        }

        listadoComisiones = Array.isArray(resultado.data) ? resultado.data : [];
        filtrarTabla();
    } catch (error) {
        console.error('Error al cargar comisiones:', error);
        mostrarEstadoError(error.message || 'No se pudieron cargar las comisiones.');
    }
}

function filtrarTabla() {
    const textoBusqueda = normalizarTexto(buscarComisionInput?.value ?? '');
    const estadoSeleccionado = String(filtrarEstadoComisionSelect?.value ?? '');

    filtradosComisiones = listadoComisiones.filter((item) => {
        const titulo = normalizarTexto(item.com_titulo);
        const responsable = normalizarTexto(item.com_responsable);

        const coincideBusqueda = textoBusqueda === '' || titulo.includes(textoBusqueda) || responsable.includes(textoBusqueda);
        const coincideEstado = estadoSeleccionado === '' || String(item.com_activo) === estadoSeleccionado;

        return coincideBusqueda && coincideEstado;
    });

    renderizarPaginaCom();
}

function limpiarFiltrosCom() {
    if (buscarComisionInput) buscarComisionInput.value = '';
    if (filtrarEstadoComisionSelect) filtrarEstadoComisionSelect.value = '';

    paginaActualCom = 1;
    filtrarTabla();
}

/*
|--------------------------------------------------------------------------
| Paginación (mismo motor que categorias.js)
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaCom(evento) {
    const valor = String(evento?.target?.value ?? registrosPorPaginaComisionesSelect?.value ?? 'todos');

    registrosPorPaginaCom = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaComisionesSelect) registrosPorPaginaComisionesSelect.value = valor;
    if (registrosPorPaginaComisionesInferiorSelect) registrosPorPaginaComisionesInferiorSelect.value = valor;

    paginaActualCom = 1;
    renderizarPaginaCom();
}

function renderizarPaginaCom() {
    const totalResultados = filtradosComisiones.length;
    const totalPaginas = obtenerTotalPaginasCom();

    if (paginaActualCom > totalPaginas) {
        paginaActualCom = Math.max(totalPaginas, 1);
    }

    let registrosPagina = filtradosComisiones;

    if (registrosPorPaginaCom !== 'todos') {
        const limite = Number(registrosPorPaginaCom);
        const inicio = (paginaActualCom - 1) * limite;
        registrosPagina = filtradosComisiones.slice(inicio, inicio + limite);
    }

    renderizarComisiones(registrosPagina);
    actualizarContadoresPaginadosCom(totalResultados, listadoComisiones.length);
    renderizarPaginacionCom(totalPaginas);
}

function obtenerTotalPaginasCom() {
    if (registrosPorPaginaCom === 'todos') return 1;

    const limite = Number(registrosPorPaginaCom);
    if (limite <= 0) return 1;

    return Math.max(1, Math.ceil(filtradosComisiones.length / limite));
}

function cambiarPaginaCom(pagina) {
    const totalPaginas = obtenerTotalPaginasCom();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualCom) return;

    paginaActualCom = pagina;
    renderizarPaginaCom();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionCom(totalPaginas) {
    const contenedorSuperior = document.getElementById('paginacionComisionesSuperior');
    const contenedorInferior = document.getElementById('paginacionComisionesInferior');
    const html = crearControlesPaginacionCom(totalPaginas);

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionCom(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesCom(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActualCom;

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
            data-pagination-page="${paginaActualCom - 1}"
            aria-label="Página anterior"
            title="Página anterior"
            ${paginaActualCom <= 1 ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>

        ${botones}

        <button
            type="button"
            class="maintenance-pagination__button"
            data-pagination-page="${paginaActualCom + 1}"
            aria-label="Página siguiente"
            title="Página siguiente"
            ${paginaActualCom >= paginasDisponibles ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function obtenerPaginasVisiblesCom(totalPaginas) {
    if (totalPaginas <= 5) {
        return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    }

    if (paginaActualCom <= 3) {
        return [1, 2, 3, '...', totalPaginas];
    }

    if (paginaActualCom >= totalPaginas - 2) {
        return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    }

    return [1, '...', paginaActualCom, '...', totalPaginas];
}

function actualizarContadoresPaginadosCom(cantidadFiltrada, cantidadTotal) {
    if (totalComisiones) {
        totalComisiones.textContent = cantidadFiltrada === 1
            ? 'Se encontró 1 comisión.'
            : `Se encontraron ${cantidadFiltrada} comisiones.`;
    }

    if (!resumenComisiones) return;

    if (cantidadFiltrada === 0) {
        resumenComisiones.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaCom === 'todos') {
        resumenComisiones.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaCom);
    const inicio = (paginaActualCom - 1) * limite + 1;
    const fin = Math.min(paginaActualCom * limite, cantidadFiltrada);

    resumenComisiones.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

function controlarClickComisionGeneral(evento) {
    const botonPaginacion = evento.target.closest('[data-pagination-page]');
    if (botonPaginacion && !botonPaginacion.disabled) {
        cambiarPaginaCom(Number(botonPaginacion.dataset.paginationPage));
        return;
    }

    const elementoAccion = evento.target.closest('[data-action]');
    if (!elementoAccion) return;

    const accion = elementoAccion.dataset.action;
    const id = Number(elementoAccion.dataset.id);

    if (accion === 'ver') {
        abrirModalVer(id);
        return;
    }

    if (accion === 'editar') {
        abrirModalEditar(id);
        return;
    }

    if (accion === 'cambiar-estado') {
        abrirModalEstado(id);
        return;
    }

    if (accion === 'eliminar') {
        abrirModalEliminar(id);
    }
}

/*
|--------------------------------------------------------------------------
| Render tabla
|--------------------------------------------------------------------------
*/

function renderizarComisiones(registros) {
    if (!tablaComisionesBody) return;

    if (registros.length === 0) {
        tablaComisionesBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron comisiones.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaComisionesBody.innerHTML = registros.map(crearFilaComision).join('');
}

function crearFilaComision(com) {
    const estaActiva = String(com.com_activo) === '1';
    const claseEstado = estaActiva ? 'status-badge--active' : 'status-badge--inactive';
    const textoEstado = estaActiva ? 'Activo' : 'Inactivo';
    const accionEstado = estaActiva ? 'Desactivar' : 'Activar';
    const iconoEstado = estaActiva ? 'fa-solid fa-ban' : 'fa-solid fa-check';

    const id = com.com_id;
    const titulo = escaparHtml(com.com_titulo);
    const descripcion = escaparHtml(com.com_descripcion || '');
    const responsable = escaparHtml(com.com_responsable || '—');
    const numFunciones = (com.funciones || []).length;
    const iconoUrl = com.com_icono ? `${window.__MAIN_SITE_URL}/${window.cplRutaMedia(String(com.com_icono)).replace(/^\/+/, '')}` : '';

    const iconoCelda = iconoUrl
        ? `<div class="com-table-icon"><img src="${escaparHtml(iconoUrl)}" alt="Icono de ${titulo}"></div>`
        : `<div class="com-table-icon"><i class="fa-regular fa-image" aria-hidden="true"></i></div>`;

    return `
        <tr>
            <td>${iconoCelda}</td>
            <td class="category-name">
                <p class="category-name-title">${titulo}</p>
                ${descripcion ? `<p class="category-name-sub" title="${descripcion}">${descripcion.replace(/\n/g, ' ')}</p>` : ''}
            </td>
            <td>${responsable}</td>
            <td>${numFunciones}</td>
            <td>${com.com_orden || 1}</td>
            <td>
                <span class="status-badge ${claseEstado}">${textoEstado}</span>
            </td>
            <td class="column-actions">
                <div class="row-actions row-actions--inline">
                    <button type="button" class="row-actions-button" data-action="ver" data-id="${id}" title="Ver detalle" aria-label="Ver detalle de ${titulo}">
                        <i class="fa-regular fa-eye" aria-hidden="true"></i>
                    </button>
                    ${PERMISOS_COMISIONES.edit ? `
                    <button type="button" class="row-actions-button" data-action="editar" data-id="${id}" title="Editar" aria-label="Editar ${titulo}">
                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="row-actions-button ${estaActiva ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}" data-action="cambiar-estado" data-id="${id}" title="${accionEstado}" aria-label="${accionEstado} ${titulo}">
                        <i class="${iconoEstado}" aria-hidden="true"></i>
                    </button>` : ''}
                    ${PERMISOS_COMISIONES.delete ? `
                    <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${id}" title="Eliminar" aria-label="Eliminar ${titulo}">
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    </button>` : ''}
                </div>
            </td>
        </tr>
    `;
}

function mostrarEstadoCarga() {
    if (tablaComisionesBody) {
        tablaComisionesBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando comisiones...</span>
                </td>
            </tr>
        `;
    }

    if (totalComisiones) totalComisiones.textContent = 'Consultando comisiones...';
    if (resumenComisiones) resumenComisiones.textContent = 'Cargando registros...';
}

function mostrarEstadoError(mensaje) {
    if (tablaComisionesBody) {
        tablaComisionesBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }
}

/*
|--------------------------------------------------------------------------
| Modal Ver detalle
|--------------------------------------------------------------------------
*/

function abrirModalVer(id) {
    const com = listadoComisiones.find((item) => Number(item.com_id) === id);
    if (!com || !modalVerComision) return;

    elementoConFocoAntesDelModal = document.activeElement;

    tituloModalVerComision.textContent = com.com_titulo || '';
    comisionVerResponsable.textContent = com.com_responsable ? `Responsable: ${com.com_responsable}` : '';

    const iconoUrl = com.com_icono ? `${window.__MAIN_SITE_URL}/${window.cplRutaMedia(String(com.com_icono)).replace(/^\/+/, '')}` : '';
    comisionVerIcono.innerHTML = iconoUrl
        ? `<img src="${escaparHtml(iconoUrl)}" alt="Icono de ${escaparHtml(com.com_titulo)}">`
        : '<i class="fa-regular fa-image" aria-hidden="true"></i>';

    if (com.com_descripcion) {
        comisionVerDescripcion.textContent = com.com_descripcion;
        comisionVerDescripcionWrap.hidden = false;
    } else {
        comisionVerDescripcionWrap.hidden = true;
    }

    const funciones = com.funciones || [];

    if (funciones.length > 0) {
        comisionVerFunciones.innerHTML = funciones.map((f) => `<li>${escaparHtml(f.cf_texto ?? f)}</li>`).join('');
        comisionVerSinFunciones.hidden = true;
    } else {
        comisionVerFunciones.innerHTML = '';
        comisionVerSinFunciones.hidden = false;
    }

    modalVerComision.hidden = false;
    document.body.classList.add('maintenance-modal-open');
}

function cerrarModalVer() {
    if (!modalVerComision) return;

    modalVerComision.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (
        elementoConFocoAntesDelModal instanceof HTMLElement
        && document.body.contains(elementoConFocoAntesDelModal)
    ) {
        elementoConFocoAntesDelModal.focus();
    }
}

/*
|--------------------------------------------------------------------------
| Modal crear/editar
|--------------------------------------------------------------------------
*/

function abrirModalCrear() {
    if (!vistaFormularioComision || !formComision) return;

    elementoConFocoAntesDelModal = document.activeElement;

    formComision.reset();
    limpiarErroresFormulario();

    modoFormularioComision.value = 'crear';
    comisionId.value = '';
    comisionOrden.value = listadoComisiones.length + 1;
    comisionActiva.checked = true;
    _selectedIconoFile = null;
    _iconoActualUrl = '';
    _resetVistaPreviaIcono();

    comisionFuncionesLista.innerHTML = '';
    _actualizarVacioFunciones();

    tituloModalComision.textContent = 'Nueva comisión';
    descripcionModalComision.textContent = 'Completa los datos de la comisión institucional.';
    cambiarEstadoBotonGuardar(false);

    mostrarModalFormulario();
}

async function abrirModalEditar(id) {
    if (!vistaFormularioComision || !formComision) return;

    elementoConFocoAntesDelModal = document.activeElement;

    try {
        const respuesta = await fetch(`${API_URL}?action=obtener&id=${id}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo obtener la comisión.');
        }

        const com = resultado.data;

        formComision.reset();
        limpiarErroresFormulario();

        modoFormularioComision.value = 'editar';
        comisionId.value = com.com_id;
        comisionTitulo.value = com.com_titulo || '';
        comisionResponsable.value = com.com_responsable || '';
        comisionOrden.value = com.com_orden || 1;
        comisionDescripcion.value = com.com_descripcion || '';
        comisionActiva.checked = String(com.com_activo) === '1';

        _selectedIconoFile = null;
        _iconoActualUrl = com.com_icono ? `${window.__MAIN_SITE_URL}/${window.cplRutaMedia(String(com.com_icono)).replace(/^\/+/, '')}` : '';
        _mostrarVistaPreviaIcono(_iconoActualUrl);

        comisionFuncionesLista.innerHTML = '';
        (com.funciones || []).forEach((f) => agregarFuncion(f.cf_texto ?? f));
        _actualizarVacioFunciones();

        tituloModalComision.textContent = 'Editar comisión';
        descripcionModalComision.textContent = 'Modifica los datos de la comisión seleccionada.';
        cambiarEstadoBotonGuardar(false);

        mostrarModalFormulario();
    } catch (error) {
        console.error('Error al obtener la comisión:', error);
        mostrarMensajeFormulario(error.message || 'No se pudo obtener la comisión.');
    }
}

function mostrarModalFormulario() {
    if (!vistaListaComisiones || !vistaFormularioComision) return;

    vistaListaComisiones.hidden = true;
    vistaFormularioComision.hidden = false;
    window.scrollTo({ top: 0, behavior: 'smooth' });

    window.setTimeout(() => comisionTitulo?.focus(), 0);
}

function cerrarModalFormulario() {
    if (!vistaListaComisiones || !vistaFormularioComision) return;

    vistaFormularioComision.hidden = true;
    vistaListaComisiones.hidden = false;
    _selectedIconoFile = null;

    if (
        elementoConFocoAntesDelModal instanceof HTMLElement
        && document.body.contains(elementoConFocoAntesDelModal)
    ) {
        elementoConFocoAntesDelModal.focus();
    }
}

async function guardarComision(evento) {
    evento.preventDefault();
    limpiarErroresFormulario();

    const titulo = comisionTitulo?.value.trim() || '';
    const esEdicion = modoFormularioComision.value === 'editar';

    if (!titulo) {
        mostrarErrorCampo(comisionTitulo, errorComisionTitulo, 'El título de la comisión es obligatorio.');
        mostrarMensajeFormulario('Revisa los campos señalados.');
        return;
    }

    cambiarEstadoBotonGuardar(true);

    try {
        let respuesta;
        const funciones = _obtenerFunciones();

        if (_selectedIconoFile) {
            const formData = new FormData();
            if (esEdicion) formData.append('com_id', comisionId.value);
            formData.append('com_titulo', titulo);
            formData.append('com_responsable', comisionResponsable?.value.trim() || '');
            formData.append('com_descripcion', comisionDescripcion?.value.trim() || '');
            formData.append('com_orden', comisionOrden?.value || '1');
            formData.append('com_activo', comisionActiva?.checked ? '1' : '0');
            formData.append('com_icono_file', _selectedIconoFile);
            funciones.forEach((f, i) => formData.append(`funciones[${i}]`, f));

            respuesta = await fetch(`${API_URL}?action=${esEdicion ? 'editar' : 'crear'}`, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                body: formData
            });
        } else {
            const payload = {
                com_titulo: titulo,
                com_responsable: comisionResponsable?.value.trim() || '',
                com_descripcion: comisionDescripcion?.value.trim() || '',
                com_orden: parseInt(comisionOrden?.value, 10) || 1,
                com_activo: comisionActiva?.checked ? 1 : 0,
                funciones
            };
            if (esEdicion) payload.com_id = comisionId.value;

            respuesta = await fetch(`${API_URL}?action=${esEdicion ? 'editar' : 'crear'}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify(payload)
            });
        }

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo guardar la comisión.');
        }

        cerrarModalFormulario();
        await cargarListado();
    } catch (error) {
        console.error('Error al guardar la comisión:', error);
        mostrarMensajeFormulario(error.message || 'No se pudo guardar la comisión.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function mostrarErrorCampo(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');
    if (contenedorError) contenedorError.textContent = mensaje;
}

function limpiarErroresFormulario() {
    comisionTitulo?.classList.remove('is-invalid');
    if (errorComisionTitulo) errorComisionTitulo.textContent = '';

    if (mensajeFormularioComision) {
        mensajeFormularioComision.textContent = '';
        mensajeFormularioComision.hidden = true;
    }
}

function mostrarMensajeFormulario(mensaje) {
    if (!mensajeFormularioComision) return;
    mensajeFormularioComision.textContent = mensaje;
    mensajeFormularioComision.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarComision) return;
    btnGuardarComision.disabled = guardando;
    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título del
    // modal, así que el botón no repite el nombre de la comisión.
    const texto = guardando ? 'Guardando...' : 'Aceptar';
    if (textoBtnGuardarComision) textoBtnGuardarComision.textContent = texto;
    btnGuardarComision.setAttribute('title', texto);
    if (iconoBtnGuardarComision) {
        iconoBtnGuardarComision.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Subida de icono (selección + arrastrar y soltar)
|--------------------------------------------------------------------------
*/

function _configurarSubidaIcono() {
    if (!comisionIconoWrap || !comisionIconoInput) return;

    comisionIconoWrap.addEventListener('click', () => comisionIconoInput.click());

    comisionIconoInput.addEventListener('change', () => {
        const archivo = comisionIconoInput.files?.[0];
        _procesarIconoSeleccionado(archivo);
    });

    ['dragenter', 'dragover'].forEach((tipoEvento) => {
        comisionIconoWrap.addEventListener(tipoEvento, (evento) => {
            evento.preventDefault();
            comisionIconoWrap.classList.add('is-dragover');
        });
    });

    ['dragleave', 'dragend'].forEach((tipoEvento) => {
        comisionIconoWrap.addEventListener(tipoEvento, (evento) => {
            evento.preventDefault();
            comisionIconoWrap.classList.remove('is-dragover');
        });
    });

    comisionIconoWrap.addEventListener('drop', (evento) => {
        evento.preventDefault();
        comisionIconoWrap.classList.remove('is-dragover');

        const archivo = evento.dataTransfer?.files?.[0];
        if (!archivo) return;

        const transferencia = new DataTransfer();
        transferencia.items.add(archivo);
        comisionIconoInput.files = transferencia.files;

        _procesarIconoSeleccionado(archivo);
    });
}

function _procesarIconoSeleccionado(archivo) {
    if (!archivo) return;

    _selectedIconoFile = archivo;

    const lector = new FileReader();
    lector.onload = (evento) => _mostrarVistaPreviaIcono(evento.target.result);
    lector.readAsDataURL(archivo);
}

function _mostrarVistaPreviaIcono(src) {
    if (!comisionIconoPreview) return;

    if (!src) {
        _resetVistaPreviaIcono();
        return;
    }

    comisionIconoPreview.innerHTML = `<img src="${escaparHtml(src)}" alt="Vista previa del icono">`;
}

function _resetVistaPreviaIcono() {
    if (!comisionIconoPreview) return;

    comisionIconoPreview.innerHTML = `
        <i class="fa-regular fa-image" aria-hidden="true"></i>
        <span>Subir icono</span>
    `;
}

/*
|--------------------------------------------------------------------------
| Funciones dinámicas
|--------------------------------------------------------------------------
*/

function agregarFuncion(texto) {
    if (!comisionFuncionesLista) return;

    const fila = document.createElement('div');
    fila.className = 'com-funcion-item';
    fila.innerHTML = `
        <input type="text" value="${escaparHtml(texto || '')}" placeholder="Ej: Promover el cumplimiento del código de ética...">
        <button type="button" class="com-funcion-del" aria-label="Quitar función">
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>
    `;

    fila.querySelector('.com-funcion-del').addEventListener('click', () => {
        fila.remove();
        _actualizarVacioFunciones();
    });

    comisionFuncionesLista.appendChild(fila);
    _actualizarVacioFunciones();
}

function _actualizarVacioFunciones() {
    if (!comisionFuncionesVacio) return;
    comisionFuncionesVacio.hidden = comisionFuncionesLista.children.length > 0;
}

function _obtenerFunciones() {
    return Array.from(comisionFuncionesLista.querySelectorAll('input'))
        .map((input) => input.value.trim())
        .filter((valor) => valor !== '');
}

/*
|--------------------------------------------------------------------------
| Cambiar estado (activo ↔ inactivo)
|--------------------------------------------------------------------------
*/

function abrirModalEstado(id) {
    const com = listadoComisiones.find((item) => Number(item.com_id) === id);
    if (!com || !modalEstadoComision) return;

    elementoConFocoAntesDelModal = document.activeElement;

    const estaActiva = String(com.com_activo) === '1';
    const accion = estaActiva ? 'desactivar' : 'activar';

    comisionEstadoId.value = id;
    descripcionModalEstadoComision.textContent = `¿Deseas ${accion} la comisión "${com.com_titulo}"?`;
    textoBtnConfirmarEstadoComision.textContent = estaActiva ? 'Desactivar' : 'Activar';

    limpiarMensajeEstado();

    modalEstadoComision.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => btnConfirmarEstadoComision?.focus(), 0);
}

function cerrarModalEstado() {
    if (!modalEstadoComision) return;

    modalEstadoComision.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEstado();
    comisionEstadoId.value = '';

    if (
        elementoConFocoAntesDelModal instanceof HTMLElement
        && document.body.contains(elementoConFocoAntesDelModal)
    ) {
        elementoConFocoAntesDelModal.focus();
    }
}

async function ejecutarCambioEstado() {
    const id = Number(comisionEstadoId.value);
    if (!id) return;

    limpiarMensajeEstado();
    cambiarEstadoBotonConfirmarEstado(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=cambiar_estado`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ com_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cambiar el estado.');
        }

        const com = listadoComisiones.find((item) => Number(item.com_id) === id);
        if (com) com.com_activo = resultado.activo;

        cerrarModalEstado();
        filtrarTabla();
    } catch (error) {
        console.error('Error al cambiar el estado de la comisión:', error);
        mostrarMensajeEstado(error.message || 'No se pudo cambiar el estado.');
    } finally {
        cambiarEstadoBotonConfirmarEstado(false);
    }
}

function mostrarMensajeEstado(mensaje) {
    if (!mensajeEstadoComision) return;
    mensajeEstadoComision.textContent = mensaje;
    mensajeEstadoComision.hidden = false;
}

function limpiarMensajeEstado() {
    if (!mensajeEstadoComision) return;
    mensajeEstadoComision.textContent = '';
    mensajeEstadoComision.hidden = true;
}

function cambiarEstadoBotonConfirmarEstado(procesando) {
    if (!btnConfirmarEstadoComision) return;
    btnConfirmarEstadoComision.disabled = procesando;
}

/*
|--------------------------------------------------------------------------
| Eliminar comisión
|--------------------------------------------------------------------------
*/

function abrirModalEliminar(id) {
    const com = listadoComisiones.find((item) => Number(item.com_id) === id);
    if (!com || !modalEliminarComision) return;

    elementoConFocoAntesDelModal = document.activeElement;

    comisionEliminarId.value = id;
    descripcionModalEliminarComision.textContent = `¿Deseas eliminar la comisión "${com.com_titulo}"?`;

    limpiarMensajeEliminar();

    modalEliminarComision.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => btnConfirmarEliminarComision?.focus(), 0);
}

function cerrarModalEliminar(forzarCierre = false) {
    if (btnConfirmarEliminarComision?.disabled && !forzarCierre) return;
    if (!modalEliminarComision) return;

    modalEliminarComision.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEliminar();
    comisionEliminarId.value = '';

    if (
        elementoConFocoAntesDelModal instanceof HTMLElement
        && document.body.contains(elementoConFocoAntesDelModal)
    ) {
        elementoConFocoAntesDelModal.focus();
    }
}

async function ejecutarEliminacion() {
    const id = Number(comisionEliminarId.value);
    if (!id) return;

    limpiarMensajeEliminar();
    cambiarEstadoBotonEliminar(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=eliminar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ com_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar la comisión.');
        }

        cerrarModalEliminar(true);
        await cargarListado();
    } catch (error) {
        console.error('Error al eliminar la comisión:', error);
        mostrarMensajeEliminar(error.message || 'No se pudo eliminar la comisión.');
    } finally {
        cambiarEstadoBotonEliminar(false);
    }
}

function mostrarMensajeEliminar(mensaje) {
    if (!mensajeEliminarComision) return;
    mensajeEliminarComision.textContent = mensaje;
    mensajeEliminarComision.hidden = false;
}

function limpiarMensajeEliminar() {
    if (!mensajeEliminarComision) return;
    mensajeEliminarComision.textContent = '';
    mensajeEliminarComision.hidden = true;
}

function cambiarEstadoBotonEliminar(procesando) {
    if (!btnConfirmarEliminarComision) return;
    btnConfirmarEliminarComision.disabled = procesando;
}
})();
