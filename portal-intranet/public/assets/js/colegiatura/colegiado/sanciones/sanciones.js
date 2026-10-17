'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/colegiatura/colegiado/sanciones/sanciones`;

let listadoColegiados = [];
let filtradosColegiados = [];
let paginaActualCol = 1;
let registrosPorPaginaCol = 5;

let colegiadoActual = null;
let listadoSanciones = [];
let paginaActualSc = 1;
let registrosPorPaginaSc = 5;

let tiposDisponibles = [];
let organosDisponibles = [];
let catalogosCargados = false;

/*
 * Contadores de secuencia: evitan que una respuesta que llega tarde
 * (tras cambiar de colegiado o de registro a editar antes de que
 * resuelva la petición anterior) sobrescriba la vista con datos de
 * otro colegiado/registro.
 */
let solicitudSancionesActual = 0;
let solicitudEditarActual = 0;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz — vista de colegiados
|--------------------------------------------------------------------------
*/

const vistaColegiados = document.getElementById('vistaColegiados');
const vistaSancionesColegiado = document.getElementById('vistaSancionesColegiado');

const tablaColegiadosBody = document.getElementById('tablaColegiadosBody');
const totalColegiados = document.getElementById('totalColegiados');
const resumenColegiados = document.getElementById('resumenColegiados');
const buscarColegiadoInput = document.getElementById('buscarColegiado');
const btnLimpiarFiltrosColegiado = document.getElementById('btnLimpiarFiltrosColegiado');

const registrosPorPaginaColegiadosSelect = document.getElementById('registrosPorPaginaColegiados');
const registrosPorPaginaColegiadosInferiorSelect = document.getElementById('registrosPorPaginaColegiadosInferior');

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz — vista de detalle
|--------------------------------------------------------------------------
*/

const tituloColegiadoSeleccionado = document.getElementById('tituloColegiadoSeleccionado');
const subtituloColegiadoSeleccionado = document.getElementById('subtituloColegiadoSeleccionado');
const tablaDetalleSancionesBody = document.getElementById('tablaDetalleSancionesBody');
const totalDetalleSanciones = document.getElementById('totalDetalleSanciones');
const resumenDetalleSanciones = document.getElementById('resumenDetalleSanciones');

const registrosPorPaginaSancionesSelect = document.getElementById('registrosPorPaginaSanciones');
const registrosPorPaginaSancionesInferiorSelect = document.getElementById('registrosPorPaginaSancionesInferior');

/*
|--------------------------------------------------------------------------
| Elementos del modal de formulario
|--------------------------------------------------------------------------
*/

const modalSancion = document.getElementById('modalSancion');
const formSancion = document.getElementById('formSancion');
const sancionSancId = document.getElementById('sancionSancId');
const sancionColId = document.getElementById('sancionColId');
const sancionTipo = document.getElementById('sancionTipo');
const grupoSancionFechaFin = document.getElementById('grupoSancionFechaFin');
const sancionFechaFin = document.getElementById('sancionFechaFin');
const sancionFechaInicio = document.getElementById('sancionFechaInicio');
const sancionFechaHecho = document.getElementById('sancionFechaHecho');
const errorSancionFechaHecho = document.getElementById('errorSancionFechaHecho');
const sancionOrgano = document.getElementById('sancionOrgano');
const sancionResolucion = document.getElementById('sancionResolucion');
const sancionMotivo = document.getElementById('sancionMotivo');
const tituloModalSancion = document.getElementById('tituloModalSancion');
const textoBtnGuardarSancion = document.getElementById('textoBtnGuardarSancion');
const iconoBtnGuardarSancion = document.getElementById('iconoBtnGuardarSancion');
const btnGuardarSancion = document.getElementById('btnGuardarSancion');
const mensajeFormularioSancion = document.getElementById('mensajeFormularioSancion');
const errorSancionTipo = document.getElementById('errorSancionTipo');
const errorSancionFechaFin = document.getElementById('errorSancionFechaFin');
const errorSancionFechaInicio = document.getElementById('errorSancionFechaInicio');
const errorSancionOrgano = document.getElementById('errorSancionOrgano');
const errorSancionResolucion = document.getElementById('errorSancionResolucion');
const errorSancionMotivo = document.getElementById('errorSancionMotivo');

let elementoConFocoAntesDelModal = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de cambio de estado
|--------------------------------------------------------------------------
*/

const modalEstadoSancion = document.getElementById('modalEstadoSancion');
const iconoModalEstadoSancion = document.getElementById('iconoModalEstadoSancion');
const descripcionModalEstadoSancion = document.getElementById('descripcionModalEstadoSancion');
const mensajeEstadoSancion = document.getElementById('mensajeEstadoSancion');
const sancionEstadoId = document.getElementById('sancionEstadoId');
const btnConfirmarEstadoSancion = document.getElementById('btnConfirmarEstadoSancion');
const textoBtnConfirmarEstadoSancion = document.getElementById('textoBtnConfirmarEstadoSancion');

/*
|--------------------------------------------------------------------------
| Elementos del modal eliminar
|--------------------------------------------------------------------------
*/

const modalEliminarSancion = document.getElementById('modalEliminarSancion');
const sancionEliminarId = document.getElementById('sancionEliminarId');
const descripcionModalEliminarSancion = document.getElementById('descripcionModalEliminarSancion');
const mensajeEliminarSancion = document.getElementById('mensajeEliminarSancion');
const btnConfirmarEliminarSancion = document.getElementById('btnConfirmarEliminarSancion');
const textoBtnConfirmarEliminarSancion = document.getElementById('textoBtnConfirmarEliminarSancion');

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarSanciones();

async function iniciarSanciones() {
    configurarEventos();
    await cargarColegiados();
}

function configurarEventos() {
    buscarColegiadoInput?.addEventListener('input', () => {
        paginaActualCol = 1;
        filtrarColegiados();
    });

    btnLimpiarFiltrosColegiado?.addEventListener('click', limpiarFiltrosColegiado);

    registrosPorPaginaColegiadosSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaCol);
    registrosPorPaginaColegiadosInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaCol);

    document.getElementById('btnVolverColegiados')?.addEventListener('click', volverAColegiados);
    document.getElementById('btnNuevaSancion')?.addEventListener('click', abrirModalCrear);

    registrosPorPaginaSancionesSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaSc);
    registrosPorPaginaSancionesInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaSc);

    document.addEventListener('click', controlarClickPaginacionColSc);

    document.getElementById('btnCerrarModalSancion')?.addEventListener('click', cerrarModalFormulario);
    document.getElementById('btnCancelarSancion')?.addEventListener('click', cerrarModalFormulario);
    modalSancion?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="sancion"]')) {
            cerrarModalFormulario();
        }
    });

    sancionTipo?.addEventListener('change', actualizarVisibilidadFechaFin);

    [sancionTipo, sancionFechaInicio, sancionOrgano, sancionResolucion, sancionMotivo, sancionFechaFin].forEach((campo) => {
        campo?.addEventListener('input', () => campo.classList.remove('is-invalid'));
        campo?.addEventListener('change', () => campo.classList.remove('is-invalid'));
    });

    formSancion?.addEventListener('submit', guardarSancion);

    document.getElementById('btnCerrarModalEstadoSancion')?.addEventListener('click', () => cerrarModalEstado());
    document.getElementById('btnCancelarEstadoSancion')?.addEventListener('click', () => cerrarModalEstado());
    modalEstadoSancion?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="estado-sancion"]')) {
            cerrarModalEstado();
        }
    });
    btnConfirmarEstadoSancion?.addEventListener('click', ejecutarCambioEstado);

    document.getElementById('btnCerrarModalEliminarSancion')?.addEventListener('click', () => cerrarModalEliminar());
    document.getElementById('btnCancelarEliminarSancion')?.addEventListener('click', () => cerrarModalEliminar());
    modalEliminarSancion?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="eliminar-sancion"]')) {
            cerrarModalEliminar();
        }
    });
    btnConfirmarEliminarSancion?.addEventListener('click', ejecutarEliminacion);

    document.addEventListener('click', (evento) => {
        const elementoAccionCol = evento.target.closest('[data-action-col]');

        if (elementoAccionCol) {
            const accion = elementoAccionCol.dataset.actionCol;
            const colId = Number(elementoAccionCol.dataset.colId);

            if (accion === 'ver-sanciones') {
                verSancionesDeColegiado(colId);
            }

            return;
        }

        const elementoAccionSc = evento.target.closest('[data-action-sc]');

        if (elementoAccionSc) {
            const accion = elementoAccionSc.dataset.actionSc;
            const sancId = Number(elementoAccionSc.dataset.sancId);

            if (accion === 'editar') {
                abrirModalEditar(sancId);
            } else if (accion === 'cambiar-estado') {
                abrirModalEstado(sancId);
            } else if (accion === 'eliminar') {
                abrirModalEliminar(sancId);
            }
        }
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') {
            return;
        }

        if (modalEliminarSancion && !modalEliminarSancion.hidden) {
            cerrarModalEliminar();
            return;
        }

        if (modalEstadoSancion && !modalEstadoSancion.hidden) {
            cerrarModalEstado();
            return;
        }

        if (modalSancion && !modalSancion.hidden) {
            cerrarModalFormulario();
        }
    });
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
| Vista 1: colegiados
|--------------------------------------------------------------------------
*/

async function cargarColegiados() {
    mostrarEstadoCargaColegiados();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar_colegiados`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los colegiados.');
        }

        listadoColegiados = Array.isArray(resultado.data) ? resultado.data : [];
        filtrarColegiados();
    } catch (error) {
        console.error('Error al cargar colegiados:', error);
        mostrarEstadoErrorColegiados(error.message || 'No se pudieron cargar los colegiados.');
    }
}

function limpiarFiltrosColegiado() {
    if (buscarColegiadoInput) buscarColegiadoInput.value = '';

    paginaActualCol = 1;
    filtrarColegiados();
}

function filtrarColegiados() {
    const textoBusqueda = normalizarTexto(buscarColegiadoInput?.value ?? '');

    filtradosColegiados = listadoColegiados.filter((item) => {
        if (textoBusqueda === '') {
            return true;
        }

        const numColegiatura = normalizarTexto(item.num_colegiatura);
        const nombre = normalizarTexto(item.nombre_colegiado);

        return numColegiatura.includes(textoBusqueda) || nombre.includes(textoBusqueda);
    });

    renderizarPaginaCol();
}

/*
|--------------------------------------------------------------------------
| Paginación de colegiados (mismo motor que categorias.js)
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaCol(evento) {
    const valor = String(
        evento?.target?.value ?? registrosPorPaginaColegiadosSelect?.value ?? 'todos'
    );

    registrosPorPaginaCol = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaColegiadosSelect) {
        registrosPorPaginaColegiadosSelect.value = valor;
    }

    if (registrosPorPaginaColegiadosInferiorSelect) {
        registrosPorPaginaColegiadosInferiorSelect.value = valor;
    }

    paginaActualCol = 1;

    renderizarPaginaCol();
}

function renderizarPaginaCol() {
    const totalResultados = filtradosColegiados.length;
    const totalPaginas = obtenerTotalPaginasCol();

    if (paginaActualCol > totalPaginas) {
        paginaActualCol = Math.max(totalPaginas, 1);
    }

    let registrosPagina = filtradosColegiados;

    if (registrosPorPaginaCol !== 'todos') {
        const limite = Number(registrosPorPaginaCol);
        const inicio = (paginaActualCol - 1) * limite;

        registrosPagina = filtradosColegiados.slice(inicio, inicio + limite);
    }

    renderizarColegiados(registrosPagina);
    actualizarContadoresPaginadosCol(totalResultados, listadoColegiados.length);
    renderizarPaginacionCol(totalPaginas);
}

function obtenerTotalPaginasCol() {
    if (registrosPorPaginaCol === 'todos') {
        return 1;
    }

    const limite = Number(registrosPorPaginaCol);

    if (limite <= 0) {
        return 1;
    }

    return Math.max(1, Math.ceil(filtradosColegiados.length / limite));
}

function cambiarPaginaCol(pagina) {
    const totalPaginas = obtenerTotalPaginasCol();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualCol) {
        return;
    }

    paginaActualCol = pagina;

    renderizarPaginaCol();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionCol(totalPaginas) {
    const contenedorSuperior = document.getElementById('paginacionColegiadosSuperior');
    const contenedorInferior = document.getElementById('paginacionColegiadosInferior');
    const html = crearControlesPaginacion(totalPaginas, paginaActualCol, 'col');

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) {
            return;
        }

        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function actualizarContadoresPaginadosCol(cantidadFiltrada, cantidadTotal) {
    if (totalColegiados) {
        totalColegiados.textContent = cantidadFiltrada === 1
            ? 'Se encontró 1 colegiado.'
            : `Se encontraron ${cantidadFiltrada} colegiados.`;
    }

    if (!resumenColegiados) {
        return;
    }

    if (cantidadFiltrada === 0) {
        resumenColegiados.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaCol === 'todos') {
        resumenColegiados.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaCol);
    const inicio = (paginaActualCol - 1) * limite + 1;
    const fin = Math.min(paginaActualCol * limite, cantidadFiltrada);

    resumenColegiados.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

function renderizarColegiados(registros) {
    if (!tablaColegiadosBody) {
        return;
    }

    if (registros.length === 0) {
        tablaColegiadosBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron colegiados.</span>
                </td>
            </tr>
        `;

        return;
    }

    tablaColegiadosBody.innerHTML = registros
        .map((item) => {
            const numColegiatura = escaparHtml(item.num_colegiatura);
            const nombre = escaparHtml(item.nombre_colegiado);
            const esthabNombre = escaparHtml(item.esthab_nombre);
            const claseHabilitacion = claseBadgeHabilitacion(item.esthab_nombre);

            return `
                <tr>
                    <td class="column-id">${item.col_id}</td>
                    <td class="category-name">${nombre}</td>
                    <td>${numColegiatura}</td>
                    <td><span class="status-badge ${claseHabilitacion}">${esthabNombre}</span></td>
                    <td class="column-actions">
                        <button type="button" class="row-actions-button" data-action-col="ver-sanciones" data-col-id="${item.col_id}" title="Ver sanciones" aria-label="Ver sanciones de ${nombre}">
                            <i class="fa-solid fa-gavel" aria-hidden="true"></i>
                            <span>${item.total_sanciones}</span>
                        </button>
                    </td>
                </tr>
            `;
        })
        .join('');
}

function claseBadgeHabilitacion(esthabNombre) {
    const nombre = normalizarTexto(esthabNombre);

    if (nombre === 'habilitado') {
        return 'status-badge--active';
    }

    if (nombre === 'suspendido' || nombre === 'expulsado' || nombre === 'inhabilitado') {
        return 'status-badge--inactive';
    }

    return '';
}

/*
|--------------------------------------------------------------------------
| Controles de paginación compartidos por las 2 vistas de este módulo
|--------------------------------------------------------------------------
*/

function crearControlesPaginacion(totalPaginas, paginaActual, grupo) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisibles(paginasDisponibles, paginaActual);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActual;

        return `
            <button
                type="button"
                class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}"
                data-pagination-group="${grupo}"
                aria-label="Ir a la página ${pagina}"
                ${activa ? 'aria-current="page"' : ''}
            >${pagina}</button>
        `;
    }).join('');

    return `
        <button
            type="button"
            class="maintenance-pagination__button"
            data-pagination-page="${paginaActual - 1}"
            data-pagination-group="${grupo}"
            aria-label="Página anterior"
            title="Página anterior"
            ${paginaActual <= 1 ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>

        ${botones}

        <button
            type="button"
            class="maintenance-pagination__button"
            data-pagination-page="${paginaActual + 1}"
            data-pagination-group="${grupo}"
            aria-label="Página siguiente"
            title="Página siguiente"
            ${paginaActual >= paginasDisponibles ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function obtenerPaginasVisibles(totalPaginas, paginaActual) {
    if (totalPaginas <= 5) {
        return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    }

    if (paginaActual <= 3) {
        return [1, 2, 3, '...', totalPaginas];
    }

    if (paginaActual >= totalPaginas - 2) {
        return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    }

    return [1, '...', paginaActual, '...', totalPaginas];
}

function controlarClickPaginacionColSc(evento) {
    const boton = evento.target.closest('[data-pagination-page]');

    if (!boton || boton.disabled) {
        return;
    }

    const pagina = Number(boton.dataset.paginationPage);
    const grupo = boton.dataset.paginationGroup;

    if (grupo === 'col') {
        cambiarPaginaCol(pagina);
        return;
    }

    if (grupo === 'sc') {
        cambiarPaginaSc(pagina);
    }
}

function mostrarEstadoCargaColegiados() {
    if (tablaColegiadosBody) {
        tablaColegiadosBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando colegiados...</span>
                </td>
            </tr>
        `;
    }

    if (totalColegiados) {
        totalColegiados.textContent = 'Consultando registros...';
    }

    if (resumenColegiados) {
        resumenColegiados.textContent = 'Cargando registros...';
    }
}

function mostrarEstadoErrorColegiados(mensaje) {
    if (tablaColegiadosBody) {
        tablaColegiadosBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }
}

/*
|--------------------------------------------------------------------------
| Cambiar entre las dos vistas
|--------------------------------------------------------------------------
*/

async function verSancionesDeColegiado(colId) {
    const colegiado = listadoColegiados.find((item) => Number(item.col_id) === Number(colId));

    if (!colegiado) {
        console.error('No se encontró el colegiado seleccionado.');
        return;
    }

    colegiadoActual = colegiado;
    paginaActualSc = 1;

    if (tituloColegiadoSeleccionado) {
        tituloColegiadoSeleccionado.innerHTML = `<i class="fa-solid fa-gavel" aria-hidden="true"></i> ${escaparHtml(colegiado.nombre_colegiado)}`;
    }

    if (subtituloColegiadoSeleccionado) {
        subtituloColegiadoSeleccionado.textContent = `Nº de colegiatura: ${colegiado.num_colegiatura} — Habilitación actual: ${colegiado.esthab_nombre}`;
    }

    vistaColegiados.hidden = true;
    vistaSancionesColegiado.hidden = false;

    await cargarSancionesDelColegiado(colId);
}

function volverAColegiados() {
    colegiadoActual = null;
    vistaSancionesColegiado.hidden = true;
    vistaColegiados.hidden = false;
    cargarColegiados();
}

/*
|--------------------------------------------------------------------------
| Vista 2: sanciones del colegiado
|--------------------------------------------------------------------------
*/

async function cargarSancionesDelColegiado(colId) {
    const idSolicitud = ++solicitudSancionesActual;

    mostrarEstadoCargaDetalle();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar_por_colegiado&col_id=${colId}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (idSolicitud !== solicitudSancionesActual) {
            // Llegó una respuesta de una vista/colegiado que ya no está
            // activo (el usuario cambió de colegiado mientras cargaba).
            return;
        }

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar las sanciones.');
        }

        listadoSanciones = Array.isArray(resultado.data) ? resultado.data : [];
        renderizarPaginaSc();
    } catch (error) {
        if (idSolicitud !== solicitudSancionesActual) {
            return;
        }

        console.error('Error al cargar sanciones:', error);
        mostrarEstadoErrorDetalle(error.message || 'No se pudieron cargar las sanciones.');
    }
}

/*
|--------------------------------------------------------------------------
| Paginación de sanciones (mismo motor que categorias.js)
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaSc(evento) {
    const valor = String(
        evento?.target?.value ?? registrosPorPaginaSancionesSelect?.value ?? 'todos'
    );

    registrosPorPaginaSc = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaSancionesSelect) {
        registrosPorPaginaSancionesSelect.value = valor;
    }

    if (registrosPorPaginaSancionesInferiorSelect) {
        registrosPorPaginaSancionesInferiorSelect.value = valor;
    }

    paginaActualSc = 1;

    renderizarPaginaSc();
}

function renderizarPaginaSc() {
    const totalResultados = listadoSanciones.length;
    const totalPaginas = obtenerTotalPaginasSc();

    if (paginaActualSc > totalPaginas) {
        paginaActualSc = Math.max(totalPaginas, 1);
    }

    let registrosPagina = listadoSanciones;

    if (registrosPorPaginaSc !== 'todos') {
        const limite = Number(registrosPorPaginaSc);
        const inicio = (paginaActualSc - 1) * limite;

        registrosPagina = listadoSanciones.slice(inicio, inicio + limite);
    }

    renderizarDetalleSanciones(registrosPagina);
    actualizarContadoresPaginadosSc(totalResultados);
    renderizarPaginacionSc(totalPaginas);
}

function obtenerTotalPaginasSc() {
    if (registrosPorPaginaSc === 'todos') {
        return 1;
    }

    const limite = Number(registrosPorPaginaSc);

    if (limite <= 0) {
        return 1;
    }

    return Math.max(1, Math.ceil(listadoSanciones.length / limite));
}

function cambiarPaginaSc(pagina) {
    const totalPaginas = obtenerTotalPaginasSc();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualSc) {
        return;
    }

    paginaActualSc = pagina;

    renderizarPaginaSc();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionSc(totalPaginas) {
    const contenedorSuperior = document.getElementById('paginacionSancionesSuperior');
    const contenedorInferior = document.getElementById('paginacionSancionesInferior');
    const html = crearControlesPaginacion(totalPaginas, paginaActualSc, 'sc');

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) {
            return;
        }

        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function actualizarContadoresPaginadosSc(cantidadTotal) {
    if (totalDetalleSanciones) {
        totalDetalleSanciones.textContent = cantidadTotal === 1
            ? 'Se encontró 1 sanción.'
            : `Se encontraron ${cantidadTotal} sanciones.`;
    }

    if (!resumenDetalleSanciones) {
        return;
    }

    if (cantidadTotal === 0) {
        resumenDetalleSanciones.textContent = 'Mostrando 0 de 0 registros';
        return;
    }

    if (registrosPorPaginaSc === 'todos') {
        resumenDetalleSanciones.textContent = `Mostrando 1 a ${cantidadTotal} de ${cantidadTotal} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaSc);
    const inicio = (paginaActualSc - 1) * limite + 1;
    const fin = Math.min(paginaActualSc * limite, cantidadTotal);

    resumenDetalleSanciones.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadTotal} registros`;
}

function renderizarDetalleSanciones(registros) {
    if (!tablaDetalleSancionesBody) {
        return;
    }

    if (registros.length === 0) {
        tablaDetalleSancionesBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>Este colegiado no tiene sanciones registradas.</span>
                </td>
            </tr>
        `;

        return;
    }

    tablaDetalleSancionesBody.innerHTML = registros
        .map((item) => {
            const estaVigente = Number(item.sanc_estado) === 1;
            const claseEstado = estaVigente ? 'status-badge--active' : 'status-badge--inactive';
            const accionEstado = estaVigente ? 'Revocar' : 'Marcar como vigente';

            return `
                <tr>
                    <td class="category-name">${escaparHtml(item.sanc_tipo)}</td>
                    <td class="category-name">${escaparHtml(item.sanc_motivo)}</td>
                    <td>${escaparHtml(item.sanc_organo)}</td>
                    <td>${escaparHtml(item.sanc_fecha_inicio)}</td>
                    <td>${escaparHtml(item.sanc_fecha_fin)}</td>
                    <td><span class="status-badge ${claseEstado}">${escaparHtml(item.estado_texto)}</span></td>
                    <td class="column-actions">
                        <div class="row-actions row-actions--inline">
                            <button type="button" class="row-actions-button" data-action-sc="editar" data-sanc-id="${item.sanc_id}" title="Editar" aria-label="Editar sanción">
                                <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="row-actions-button ${estaVigente ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}" data-action-sc="cambiar-estado" data-sanc-id="${item.sanc_id}" title="${accionEstado}" aria-label="${accionEstado} sanción">
                                <i class="fa-solid ${estaVigente ? 'fa-ban' : 'fa-rotate-left'}" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="row-actions-button row-actions-button--danger" data-action-sc="eliminar" data-sanc-id="${item.sanc_id}" title="Eliminar" aria-label="Eliminar sanción">
                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        })
        .join('');
}

function mostrarEstadoCargaDetalle() {
    if (tablaDetalleSancionesBody) {
        tablaDetalleSancionesBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando detalle...</span>
                </td>
            </tr>
        `;
    }

    if (totalDetalleSanciones) {
        totalDetalleSanciones.textContent = 'Consultando sanciones...';
    }

    if (resumenDetalleSanciones) {
        resumenDetalleSanciones.textContent = 'Cargando registros...';
    }
}

function mostrarEstadoErrorDetalle(mensaje) {
    if (tablaDetalleSancionesBody) {
        tablaDetalleSancionesBody.innerHTML = `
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
| Catálogos fijos del formulario (tipos y órganos)
|--------------------------------------------------------------------------
*/

async function asegurarCatalogosCargados() {
    if (catalogosCargados) {
        return;
    }

    try {
        const respuesta = await fetch(`${API_URL}?action=catalogos`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los catálogos.');
        }

        tiposDisponibles = Array.isArray(resultado.data?.tipos) ? resultado.data.tipos : [];
        organosDisponibles = Array.isArray(resultado.data?.organos) ? resultado.data.organos : [];
        catalogosCargados = true;

        poblarTiposSancion();

        if (sancionOrgano) {
            sancionOrgano.innerHTML = '<option value="">Selecciona el órgano</option>'
                + organosDisponibles.map((o) => `<option value="${escaparHtml(o)}">${escaparHtml(o)}</option>`).join('');
        }
    } catch (error) {
        console.error('Error al cargar los catálogos del formulario:', error);
        mostrarMensajeFormulario('No se pudieron cargar los tipos y órganos. Intenta nuevamente.');
    }
}

function actualizarVisibilidadFechaFin() {
    const esSuspension = sancionTipo?.value === 'Suspensión';

    if (grupoSancionFechaFin) {
        grupoSancionFechaFin.hidden = !esSuspension;
    }

    if (!esSuspension && sancionFechaFin) {
        sancionFechaFin.value = '';
    }
}

/*
|--------------------------------------------------------------------------
| Modal crear/editar
|--------------------------------------------------------------------------
*/

/** Un honorario (cat. 3) no puede ser suspendido (Estatuto Art. 15 y 54): no se le ofrece ese tipo. */
function poblarTiposSancion() {
    if (!sancionTipo) return;

    const esHonorario = String(colegiadoActual?.cat_id ?? '') === '3';
    const tipos = esHonorario ? tiposDisponibles.filter((t) => t !== 'Suspensión') : tiposDisponibles;

    sancionTipo.innerHTML = '<option value="">Selecciona el tipo</option>'
        + tipos.map((t) => `<option value="${escaparHtml(t)}">${escaparHtml(t)}</option>`).join('');
}

async function abrirModalCrear() {
    if (!modalSancion || !formSancion || !colegiadoActual) {
        return;
    }

    elementoConFocoAntesDelModal = document.activeElement;

    await asegurarCatalogosCargados();
    poblarTiposSancion();

    formSancion.reset();
    limpiarErroresFormulario();
    actualizarVisibilidadFechaFin();

    sancionSancId.value = '';
    sancionColId.value = String(colegiadoActual.col_id);
    tituloModalSancion.textContent = 'Nueva sanción';
    cambiarEstadoBotonGuardar(false);

    mostrarModalFormulario();
}

async function abrirModalEditar(sancId) {
    if (!modalSancion || !formSancion) {
        return;
    }

    const idSolicitud = ++solicitudEditarActual;

    elementoConFocoAntesDelModal = document.activeElement;

    await asegurarCatalogosCargados();
    poblarTiposSancion();

    try {
        const respuesta = await fetch(`${API_URL}?action=obtener&sanc_id=${sancId}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (idSolicitud !== solicitudEditarActual) {
            // El usuario ya abrió "editar" en otro registro antes de que
            // esta respuesta llegara; descartarla evita mezclar datos.
            return;
        }

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo obtener el registro.');
        }

        const data = resultado.data;

        formSancion.reset();
        limpiarErroresFormulario();

        sancionSancId.value = data.sanc_id;
        sancionColId.value = data.col_id;
        sancionTipo.value = data.sanc_tipo || '';
        sancionFechaInicio.value = data.sanc_fecha_inicio || '';
        if (sancionFechaHecho) sancionFechaHecho.value = data.sanc_fecha_hecho || '';
        sancionOrgano.value = data.sanc_organo || '';
        sancionResolucion.value = data.sanc_resolucion || '';

        actualizarVisibilidadFechaFin();
        sancionFechaFin.value = data.sanc_fecha_fin || '';

        sancionMotivo.value = data.sanc_motivo || '';

        tituloModalSancion.textContent = 'Editar sanción';
        cambiarEstadoBotonGuardar(false);

        mostrarModalFormulario();
    } catch (error) {
        if (idSolicitud !== solicitudEditarActual) {
            return;
        }

        console.error('Error al obtener la sanción:', error);
        mostrarMensajeFormulario(error.message || 'No se pudo obtener el registro.');
    }
}

function mostrarModalFormulario() {
    modalSancion.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => sancionTipo?.focus(), 0);
}

function cerrarModalFormulario() {
    if (!modalSancion) {
        return;
    }

    modalSancion.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (elementoConFocoAntesDelModal instanceof HTMLElement) {
        elementoConFocoAntesDelModal.focus();
    }
}

async function guardarSancion(evento) {
    evento.preventDefault();
    limpiarErroresFormulario();

    const sancId = Number(sancionSancId.value || 0);

    const payload = {
        sanc_id: sancId,
        col_id: Number(sancionColId.value || 0),
        sanc_tipo: sancionTipo.value,
        sanc_motivo: sancionMotivo.value.replace(/\s+/g, ' ').trim(),
        sanc_organo: sancionOrgano.value,
        sanc_resolucion: sancionResolucion.value.trim(),
        sanc_fecha_inicio: sancionFechaInicio.value || '',
        sanc_fecha_hecho: sancionFechaHecho ? (sancionFechaHecho.value || '') : '',
        sanc_fecha_fin: sancionTipo.value === 'Suspensión' ? (sancionFechaFin.value || '') : ''
    };

    let formularioValido = true;

    if (payload.sanc_tipo === '') {
        mostrarErrorCampo(sancionTipo, errorSancionTipo, 'Selecciona el tipo de sanción.');
        formularioValido = false;
    }

    if (payload.sanc_fecha_inicio === '') {
        mostrarErrorCampo(sancionFechaInicio, errorSancionFechaInicio, 'Ingresa la fecha de inicio.');
        formularioValido = false;
    }

    if (payload.sanc_fecha_hecho === '' && Number(payload.sanc_id || 0) <= 0 && sancionFechaHecho) {
        mostrarErrorCampo(sancionFechaHecho, errorSancionFechaHecho, 'Ingresa la fecha en que ocurrieron los hechos.');
        formularioValido = false;
    }

    if (payload.sanc_organo === '') {
        mostrarErrorCampo(sancionOrgano, errorSancionOrgano, 'Selecciona el órgano que sanciona.');
        formularioValido = false;
    }

    if (payload.sanc_motivo === '') {
        mostrarErrorCampo(sancionMotivo, errorSancionMotivo, 'Ingresa el motivo de la sanción.');
        formularioValido = false;
    }

    if (payload.sanc_tipo === 'Suspensión' && payload.sanc_fecha_fin === '') {
        mostrarErrorCampo(sancionFechaFin, errorSancionFechaFin, 'La suspensión requiere una fecha de fin.');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormulario('Revisa los campos señalados.');
        return;
    }

    cambiarEstadoBotonGuardar(true);

    try {
        const accion = sancId > 0 ? 'actualizar' : 'crear';

        const respuesta = await fetch(`${API_URL}?action=${accion}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApi(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo guardar la sanción.');
        }

        cerrarModalFormulario();
        await cargarSancionesDelColegiado(payload.col_id);

        // La habilitación del colegiado pudo cambiar (Suspensión/Expulsión);
        // se refresca en segundo plano para que la vista de colegiados
        // muestre el estado correcto al volver.
        cargarColegiados();
    } catch (error) {
        console.error('Error al guardar la sanción:', error);
        mostrarMensajeFormulario(error.message || 'No se pudo guardar la sanción.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function mostrarErroresApi(errors) {
    if (errors.col_id) {
        mostrarMensajeFormulario(errors.col_id);
    }

    if (errors.sanc_tipo) {
        mostrarErrorCampo(sancionTipo, errorSancionTipo, errors.sanc_tipo);
    }

    if (errors.sanc_fecha_inicio) {
        mostrarErrorCampo(sancionFechaInicio, errorSancionFechaInicio, errors.sanc_fecha_inicio);
    }

    if (errors.sanc_fecha_hecho && sancionFechaHecho) {
        mostrarErrorCampo(sancionFechaHecho, errorSancionFechaHecho, errors.sanc_fecha_hecho);
    }

    if (errors.sanc_fecha_fin) {
        mostrarErrorCampo(sancionFechaFin, errorSancionFechaFin, errors.sanc_fecha_fin);
    }

    if (errors.sanc_organo) {
        mostrarErrorCampo(sancionOrgano, errorSancionOrgano, errors.sanc_organo);
    }

    if (errors.sanc_resolucion) {
        mostrarErrorCampo(sancionResolucion, errorSancionResolucion, errors.sanc_resolucion);
    }

    if (errors.sanc_motivo) {
        mostrarErrorCampo(sancionMotivo, errorSancionMotivo, errors.sanc_motivo);
    }
}

function mostrarErrorCampo(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormulario() {
    sancionFechaHecho?.classList.remove('is-invalid');
    if (errorSancionFechaHecho) errorSancionFechaHecho.textContent = '';
    [sancionTipo, sancionFechaInicio, sancionOrgano, sancionResolucion, sancionMotivo, sancionFechaFin].forEach((campo) => campo?.classList.remove('is-invalid'));
    [errorSancionTipo, errorSancionFechaInicio, errorSancionOrgano, errorSancionResolucion, errorSancionMotivo, errorSancionFechaFin].forEach((contenedor) => {
        if (contenedor) {
            contenedor.textContent = '';
        }
    });

    if (mensajeFormularioSancion) {
        mensajeFormularioSancion.textContent = '';
        mensajeFormularioSancion.hidden = true;
    }
}

function mostrarMensajeFormulario(mensaje) {
    if (!mensajeFormularioSancion) {
        return;
    }

    mensajeFormularioSancion.textContent = mensaje;
    mensajeFormularioSancion.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarSancion) {
        return;
    }

    btnGuardarSancion.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título del
    // modal, así que el botón no repite el nombre de la sanción.
    const texto = guardando ? 'Guardando...' : 'Aceptar';
    if (textoBtnGuardarSancion) {
        textoBtnGuardarSancion.textContent = texto;
    }
    btnGuardarSancion.setAttribute('title', texto);
    if (iconoBtnGuardarSancion) {
        iconoBtnGuardarSancion.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Modal cambiar estado (vigente/revocada)
|--------------------------------------------------------------------------
*/

function abrirModalEstado(sancId) {
    const item = listadoSanciones.find((s) => Number(s.sanc_id) === Number(sancId));

    if (!item || !modalEstadoSancion) {
        return;
    }

    const estaVigente = Number(item.sanc_estado) === 1;

    sancionEstadoId.value = String(item.sanc_id);

    if (iconoModalEstadoSancion) {
        iconoModalEstadoSancion.classList.remove('maintenance-confirmation-icon--activate', 'maintenance-confirmation-icon--deactivate');
        iconoModalEstadoSancion.classList.add(estaVigente ? 'maintenance-confirmation-icon--deactivate' : 'maintenance-confirmation-icon--activate');
    }

    descripcionModalEstadoSancion.textContent = estaVigente
        ? `¿Deseas revocar la sanción de tipo "${item.sanc_tipo}"?`
        : `¿Deseas marcar como vigente la sanción de tipo "${item.sanc_tipo}"?`;

    if (textoBtnConfirmarEstadoSancion) {
        textoBtnConfirmarEstadoSancion.textContent = estaVigente ? 'Revocar' : 'Marcar como vigente';
    }

    limpiarMensajeEstado();
    modalEstadoSancion.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => btnConfirmarEstadoSancion?.focus(), 0);
}

function cerrarModalEstado(forzarCierre = false) {
    if (btnConfirmarEstadoSancion?.disabled && !forzarCierre) {
        return;
    }

    if (!modalEstadoSancion) {
        return;
    }

    modalEstadoSancion.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEstado();
    sancionEstadoId.value = '';
}

async function ejecutarCambioEstado() {
    const sancId = Number(sancionEstadoId.value || 0);

    if (sancId <= 0) {
        mostrarMensajeEstado('No se pudo identificar el registro.');
        return;
    }

    limpiarMensajeEstado();
    cambiarEstadoBotonConfirmacionEstado(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=cambiar_estado`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ sanc_id: sancId })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cambiar el estado de la sanción.');
        }

        cambiarEstadoBotonConfirmacionEstado(false);
        cerrarModalEstado(true);

        if (colegiadoActual) {
            await cargarSancionesDelColegiado(colegiadoActual.col_id);
        }

        cargarColegiados();
    } catch (error) {
        console.error('Error al cambiar el estado de la sanción:', error);
        mostrarMensajeEstado(error.message || 'No se pudo cambiar el estado de la sanción.');
    } finally {
        cambiarEstadoBotonConfirmacionEstado(false);
    }
}

function cambiarEstadoBotonConfirmacionEstado(procesando) {
    if (!btnConfirmarEstadoSancion) {
        return;
    }

    btnConfirmarEstadoSancion.disabled = procesando;
}

function mostrarMensajeEstado(mensaje) {
    if (!mensajeEstadoSancion) {
        return;
    }

    mensajeEstadoSancion.textContent = mensaje;
    mensajeEstadoSancion.hidden = false;
}

function limpiarMensajeEstado() {
    if (!mensajeEstadoSancion) {
        return;
    }

    mensajeEstadoSancion.textContent = '';
    mensajeEstadoSancion.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Modal eliminar
|--------------------------------------------------------------------------
*/

function abrirModalEliminar(sancId) {
    const item = listadoSanciones.find((s) => Number(s.sanc_id) === Number(sancId));

    if (!item || !modalEliminarSancion) {
        return;
    }

    sancionEliminarId.value = String(item.sanc_id);
    descripcionModalEliminarSancion.textContent =
        `¿Deseas eliminar la sanción de tipo "${item.sanc_tipo}"?`;

    limpiarMensajeEliminar();
    modalEliminarSancion.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => btnConfirmarEliminarSancion?.focus(), 0);
}

function cerrarModalEliminar(forzarCierre = false) {
    if (btnConfirmarEliminarSancion?.disabled && !forzarCierre) {
        return;
    }

    if (!modalEliminarSancion) {
        return;
    }

    modalEliminarSancion.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEliminar();
    sancionEliminarId.value = '';
}

async function ejecutarEliminacion() {
    const sancId = Number(sancionEliminarId.value || 0);

    if (sancId <= 0) {
        mostrarMensajeEliminar('No se pudo identificar el registro.');
        return;
    }

    limpiarMensajeEliminar();
    cambiarEstadoBotonEliminar(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=eliminar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ sanc_id: sancId })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar la sanción.');
        }

        cambiarEstadoBotonEliminar(false);
        cerrarModalEliminar(true);

        if (colegiadoActual) {
            await cargarSancionesDelColegiado(colegiadoActual.col_id);
        }

        cargarColegiados();
    } catch (error) {
        console.error('Error al eliminar la sanción:', error);
        mostrarMensajeEliminar(error.message || 'No se pudo eliminar la sanción.');
    } finally {
        cambiarEstadoBotonEliminar(false);
    }
}

function cambiarEstadoBotonEliminar(procesando) {
    if (!btnConfirmarEliminarSancion) {
        return;
    }

    btnConfirmarEliminarSancion.disabled = procesando;

    if (textoBtnConfirmarEliminarSancion) {
        textoBtnConfirmarEliminarSancion.textContent = procesando ? 'Eliminando...' : 'Eliminar';
    }
}

function mostrarMensajeEliminar(mensaje) {
    if (!mensajeEliminarSancion) {
        return;
    }

    mensajeEliminarSancion.textContent = mensaje;
    mensajeEliminarSancion.hidden = false;
}

function limpiarMensajeEliminar() {
    if (!mensajeEliminarSancion) {
        return;
    }

    mensajeEliminarSancion.textContent = '';
    mensajeEliminarSancion.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/
})();
