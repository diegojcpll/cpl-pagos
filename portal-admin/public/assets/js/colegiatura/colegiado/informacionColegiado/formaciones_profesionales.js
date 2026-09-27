'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/portal-admin/api/colegiatura/colegiado/informacioncolegiado/formaciones_profesionales`;

let listadoColegiados = [];
let filtradosColegiados = [];
let paginaActualCol = 1;
let registrosPorPaginaCol = 5;

let colegiadoActual = null;
let listadoFormaciones = [];
let paginaActualFp = 1;
let registrosPorPaginaFp = 5;

let centrosDisponibles = [];
let gradosDisponibles = [];
let combosCargados = false;

/*
 * Contadores de secuencia: evitan que una respuesta que llega tarde
 * (tras cambiar de colegiado o de registro a editar antes de que
 * resuelva la petición anterior) sobrescriba la vista con datos de
 * otro colegiado/registro.
 */
let solicitudFormacionesActual = 0;
let solicitudEditarActual = 0;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz — vista de colegiados
|--------------------------------------------------------------------------
*/

const vistaColegiados = document.getElementById('vistaColegiados');
const vistaFormacionesColegiado = document.getElementById('vistaFormacionesColegiado');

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
const tablaDetalleFormacionesBody = document.getElementById('tablaDetalleFormacionesBody');
const totalDetalleFormaciones = document.getElementById('totalDetalleFormaciones');
const resumenDetalleFormaciones = document.getElementById('resumenDetalleFormaciones');

const registrosPorPaginaFormacionesSelect = document.getElementById('registrosPorPaginaFormaciones');
const registrosPorPaginaFormacionesInferiorSelect = document.getElementById('registrosPorPaginaFormacionesInferior');

/*
|--------------------------------------------------------------------------
| Elementos del modal de formulario
|--------------------------------------------------------------------------
*/

const modalFormacion = document.getElementById('modalFormacion');
const formFormacion = document.getElementById('formFormacion');
const formacionFpId = document.getElementById('formacionFpId');
const formacionColId = document.getElementById('formacionColId');
const formacionCentro = document.getElementById('formacionCentro');
const formacionGrado = document.getElementById('formacionGrado');
const formacionEspecialidad = document.getElementById('formacionEspecialidad');
const formacionFechaTitulo = document.getElementById('formacionFechaTitulo');
const tituloModalFormacion = document.getElementById('tituloModalFormacion');
const textoBtnGuardarFormacion = document.getElementById('textoBtnGuardarFormacion');
const iconoBtnGuardarFormacion = document.getElementById('iconoBtnGuardarFormacion');
const btnGuardarFormacion = document.getElementById('btnGuardarFormacion');
const mensajeFormularioFormacion = document.getElementById('mensajeFormularioFormacion');
const errorFormacionCentro = document.getElementById('errorFormacionCentro');
const errorFormacionGrado = document.getElementById('errorFormacionGrado');
const errorFormacionEspecialidad = document.getElementById('errorFormacionEspecialidad');
const errorFormacionFecha = document.getElementById('errorFormacionFecha');

let elementoConFocoAntesDelModal = null;

const modalEliminarFormacion = document.getElementById('modalEliminarFormacion');
const formacionEliminarId = document.getElementById('formacionEliminarId');
const descripcionModalEliminarFormacion = document.getElementById('descripcionModalEliminarFormacion');
const mensajeEliminarFormacion = document.getElementById('mensajeEliminarFormacion');
const btnConfirmarEliminarFormacion = document.getElementById('btnConfirmarEliminarFormacion');
const textoBtnConfirmarEliminarFormacion = document.getElementById('textoBtnConfirmarEliminarFormacion');

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarFormaciones();

async function iniciarFormaciones() {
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
    document.getElementById('btnNuevaFormacion')?.addEventListener('click', abrirModalCrear);

    registrosPorPaginaFormacionesSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaFp);
    registrosPorPaginaFormacionesInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaFp);

    document.addEventListener('click', controlarClickPaginacionColFp);

    document.getElementById('btnCerrarModalFormacion')?.addEventListener('click', cerrarModalFormulario);
    document.getElementById('btnCancelarFormacion')?.addEventListener('click', cerrarModalFormulario);
    modalFormacion?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="formacion"]')) {
            cerrarModalFormulario();
        }
    });

    [formacionCentro, formacionGrado, formacionEspecialidad].forEach((campo) => {
        campo?.addEventListener('input', () => campo.classList.remove('is-invalid'));
        campo?.addEventListener('change', () => campo.classList.remove('is-invalid'));
    });

    formFormacion?.addEventListener('submit', guardarFormacion);

    document.getElementById('btnCerrarModalEliminarFormacion')?.addEventListener('click', () => cerrarModalEliminar());
    document.getElementById('btnCancelarEliminarFormacion')?.addEventListener('click', () => cerrarModalEliminar());
    modalEliminarFormacion?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="eliminar-formacion"]')) {
            cerrarModalEliminar();
        }
    });
    btnConfirmarEliminarFormacion?.addEventListener('click', ejecutarEliminacion);

    document.addEventListener('click', (evento) => {
        const elementoAccionCol = evento.target.closest('[data-action-col]');

        if (elementoAccionCol) {
            const accion = elementoAccionCol.dataset.actionCol;
            const colId = Number(elementoAccionCol.dataset.colId);

            if (accion === 'ver-formaciones') {
                verFormacionesDeColegiado(colId);
            }

            return;
        }

        const elementoAccionFp = evento.target.closest('[data-action-fp]');

        if (elementoAccionFp) {
            const accion = elementoAccionFp.dataset.actionFp;
            const fpId = Number(elementoAccionFp.dataset.fpId);

            if (accion === 'editar') {
                abrirModalEditar(fpId);
            } else if (accion === 'eliminar') {
                abrirModalEliminar(fpId);
            }
        }
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') {
            return;
        }

        if (modalEliminarFormacion && !modalEliminarFormacion.hidden) {
            cerrarModalEliminar();
            return;
        }

        if (modalFormacion && !modalFormacion.hidden) {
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
                <td colspan="4" class="maintenance-table-empty">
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

            return `
                <tr>
                    <td class="column-id">${item.col_id}</td>
                    <td class="category-name">${nombre}</td>
                    <td>${numColegiatura}</td>
                    <td class="column-actions">
                        <button type="button" class="row-actions-button" data-action-col="ver-formaciones" data-col-id="${item.col_id}" title="Ver formación académica" aria-label="Ver formación académica de ${nombre}">
                            <i class="fa-solid fa-graduation-cap" aria-hidden="true"></i>
                            <span>${item.total_formaciones}</span>
                        </button>
                    </td>
                </tr>
            `;
        })
        .join('');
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

function controlarClickPaginacionColFp(evento) {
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

    if (grupo === 'fp') {
        cambiarPaginaFp(pagina);
    }
}

function mostrarEstadoCargaColegiados() {
    if (tablaColegiadosBody) {
        tablaColegiadosBody.innerHTML = `
            <tr>
                <td colspan="4" class="maintenance-table-empty">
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
                <td colspan="4" class="maintenance-table-empty">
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

async function verFormacionesDeColegiado(colId) {
    const colegiado = listadoColegiados.find((item) => Number(item.col_id) === Number(colId));

    if (!colegiado) {
        console.error('No se encontró el colegiado seleccionado.');
        return;
    }

    colegiadoActual = colegiado;
    paginaActualFp = 1;

    if (tituloColegiadoSeleccionado) {
        tituloColegiadoSeleccionado.innerHTML = `<i class="fa-solid fa-graduation-cap" aria-hidden="true"></i> ${escaparHtml(colegiado.nombre_colegiado)}`;
    }

    if (subtituloColegiadoSeleccionado) {
        subtituloColegiadoSeleccionado.textContent = `Nº de colegiatura: ${colegiado.num_colegiatura}`;
    }

    vistaColegiados.hidden = true;
    vistaFormacionesColegiado.hidden = false;

    await cargarFormacionesDelColegiado(colId);
}

function volverAColegiados() {
    colegiadoActual = null;
    vistaFormacionesColegiado.hidden = true;
    vistaColegiados.hidden = false;
    cargarColegiados();
}

/*
|--------------------------------------------------------------------------
| Vista 2: formaciones del colegiado
|--------------------------------------------------------------------------
*/

async function cargarFormacionesDelColegiado(colId) {
    const idSolicitud = ++solicitudFormacionesActual;

    mostrarEstadoCargaDetalle();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar_por_colegiado&col_id=${colId}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (idSolicitud !== solicitudFormacionesActual) {
            // Llegó una respuesta de una vista/colegiado que ya no está
            // activo (el usuario cambió de colegiado mientras cargaba).
            return;
        }

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cargar la formación académica.');
        }

        listadoFormaciones = Array.isArray(resultado.data) ? resultado.data : [];
        renderizarPaginaFp();
    } catch (error) {
        if (idSolicitud !== solicitudFormacionesActual) {
            return;
        }

        console.error('Error al cargar formaciones:', error);
        mostrarEstadoErrorDetalle(error.message || 'No se pudo cargar la formación académica.');
    }
}

/*
|--------------------------------------------------------------------------
| Paginación de formaciones (mismo motor que categorias.js)
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaFp(evento) {
    const valor = String(
        evento?.target?.value ?? registrosPorPaginaFormacionesSelect?.value ?? 'todos'
    );

    registrosPorPaginaFp = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaFormacionesSelect) {
        registrosPorPaginaFormacionesSelect.value = valor;
    }

    if (registrosPorPaginaFormacionesInferiorSelect) {
        registrosPorPaginaFormacionesInferiorSelect.value = valor;
    }

    paginaActualFp = 1;

    renderizarPaginaFp();
}

function renderizarPaginaFp() {
    const totalResultados = listadoFormaciones.length;
    const totalPaginas = obtenerTotalPaginasFp();

    if (paginaActualFp > totalPaginas) {
        paginaActualFp = Math.max(totalPaginas, 1);
    }

    let registrosPagina = listadoFormaciones;

    if (registrosPorPaginaFp !== 'todos') {
        const limite = Number(registrosPorPaginaFp);
        const inicio = (paginaActualFp - 1) * limite;

        registrosPagina = listadoFormaciones.slice(inicio, inicio + limite);
    }

    renderizarDetalleFormaciones(registrosPagina);
    actualizarContadoresPaginadosFp(totalResultados);
    renderizarPaginacionFp(totalPaginas);
}

function obtenerTotalPaginasFp() {
    if (registrosPorPaginaFp === 'todos') {
        return 1;
    }

    const limite = Number(registrosPorPaginaFp);

    if (limite <= 0) {
        return 1;
    }

    return Math.max(1, Math.ceil(listadoFormaciones.length / limite));
}

function cambiarPaginaFp(pagina) {
    const totalPaginas = obtenerTotalPaginasFp();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualFp) {
        return;
    }

    paginaActualFp = pagina;

    renderizarPaginaFp();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionFp(totalPaginas) {
    const contenedorSuperior = document.getElementById('paginacionFormacionesSuperior');
    const contenedorInferior = document.getElementById('paginacionFormacionesInferior');
    const html = crearControlesPaginacion(totalPaginas, paginaActualFp, 'fp');

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) {
            return;
        }

        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function actualizarContadoresPaginadosFp(cantidadTotal) {
    if (totalDetalleFormaciones) {
        totalDetalleFormaciones.textContent = cantidadTotal === 1
            ? 'Se encontró 1 registro.'
            : `Se encontraron ${cantidadTotal} registros.`;
    }

    if (!resumenDetalleFormaciones) {
        return;
    }

    if (cantidadTotal === 0) {
        resumenDetalleFormaciones.textContent = 'Mostrando 0 de 0 registros';
        return;
    }

    if (registrosPorPaginaFp === 'todos') {
        resumenDetalleFormaciones.textContent = `Mostrando 1 a ${cantidadTotal} de ${cantidadTotal} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaFp);
    const inicio = (paginaActualFp - 1) * limite + 1;
    const fin = Math.min(paginaActualFp * limite, cantidadTotal);

    resumenDetalleFormaciones.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadTotal} registros`;
}

function renderizarDetalleFormaciones(registros) {
    if (!tablaDetalleFormacionesBody) {
        return;
    }

    if (registros.length === 0) {
        tablaDetalleFormacionesBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>Este colegiado no tiene formación académica registrada.</span>
                </td>
            </tr>
        `;

        return;
    }

    tablaDetalleFormacionesBody.innerHTML = registros
        .map((item) => `
            <tr>
                <td>${escaparHtml(item.ceu_nombre)}</td>
                <td>${escaparHtml(item.fp_fecha_reg_titulo)}</td>
                <td>${escaparHtml(item.ga_nombre)}</td>
                <td class="category-name">${escaparHtml(item.fp_especialidad)}</td>
                <td class="column-actions">
                    <div class="row-actions row-actions--inline">
                        <button type="button" class="row-actions-button" data-action-fp="editar" data-fp-id="${item.fp_id}" title="Editar" aria-label="Editar formación">
                            <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="row-actions-button row-actions-button--danger" data-action-fp="eliminar" data-fp-id="${item.fp_id}" title="Eliminar" aria-label="Eliminar formación">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `)
        .join('');
}

function mostrarEstadoCargaDetalle() {
    if (tablaDetalleFormacionesBody) {
        tablaDetalleFormacionesBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando detalle...</span>
                </td>
            </tr>
        `;
    }

    if (totalDetalleFormaciones) {
        totalDetalleFormaciones.textContent = 'Consultando formación profesional...';
    }

    if (resumenDetalleFormaciones) {
        resumenDetalleFormaciones.textContent = 'Cargando registros...';
    }
}

function mostrarEstadoErrorDetalle(mensaje) {
    if (tablaDetalleFormacionesBody) {
        tablaDetalleFormacionesBody.innerHTML = `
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
| Combos del formulario (centros de estudio y grados académicos)
|--------------------------------------------------------------------------
*/

async function asegurarCombosCargados() {
    if (combosCargados) {
        return;
    }

    try {
        const respuesta = await fetch(`${API_URL}?action=obtener_combos`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los combos.');
        }

        centrosDisponibles = Array.isArray(resultado.data?.centros) ? resultado.data.centros : [];
        gradosDisponibles = Array.isArray(resultado.data?.grados) ? resultado.data.grados : [];
        combosCargados = true;

        if (formacionCentro) {
            formacionCentro.innerHTML = '<option value="">Selecciona la universidad</option>'
                + centrosDisponibles.map((c) => `<option value="${c.ceu_id}">${escaparHtml(c.ceu_nombre)}</option>`).join('');
        }

        if (formacionGrado) {
            formacionGrado.innerHTML = '<option value="">Selecciona el grado</option>'
                + gradosDisponibles.map((g) => `<option value="${g.ga_id}">${escaparHtml(g.ga_nombre)}</option>`).join('');
        }
    } catch (error) {
        console.error('Error al cargar los combos del formulario:', error);
        mostrarMensajeFormulario('No se pudieron cargar las universidades y grados académicos. Intenta nuevamente.');
    }
}

/*
|--------------------------------------------------------------------------
| Modal crear/editar
|--------------------------------------------------------------------------
*/

async function abrirModalCrear() {
    if (!modalFormacion || !formFormacion || !colegiadoActual) {
        return;
    }

    elementoConFocoAntesDelModal = document.activeElement;

    await asegurarCombosCargados();

    formFormacion.reset();
    limpiarErroresFormulario();

    formacionFpId.value = '';
    formacionColId.value = String(colegiadoActual.col_id);
    tituloModalFormacion.textContent = 'Nueva formación profesional';
    cambiarEstadoBotonGuardar(false);

    mostrarModalFormulario();
}

async function abrirModalEditar(fpId) {
    if (!modalFormacion || !formFormacion) {
        return;
    }

    const idSolicitud = ++solicitudEditarActual;

    elementoConFocoAntesDelModal = document.activeElement;

    await asegurarCombosCargados();

    try {
        const respuesta = await fetch(`${API_URL}?action=obtener&fp_id=${fpId}`, {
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

        formFormacion.reset();
        limpiarErroresFormulario();

        formacionFpId.value = data.fp_id;
        formacionColId.value = data.col_id;

        /*
         * El centro de estudio o el grado académico asignados a esta
         * formación pueden haberse desactivado después de registrarla;
         * el combo solo trae los activos, así que si el valor guardado
         * ya no aparece se agrega como opción histórica para no perder
         * la referencia silenciosamente al editar.
         */
        asegurarOpcionSeleccionada(formacionCentro, data.ceu_id, data.ceu_nombre);
        asegurarOpcionSeleccionada(formacionGrado, data.ga_id, data.ga_nombre);

        formacionCentro.value = String(data.ceu_id || '');
        formacionGrado.value = String(data.ga_id || '');
        formacionEspecialidad.value = data.fp_especialidad || '';
        formacionFechaTitulo.value = data.fecha_titulo || '';

        tituloModalFormacion.textContent = 'Editar formación profesional';
        cambiarEstadoBotonGuardar(false);

        mostrarModalFormulario();
    } catch (error) {
        if (idSolicitud !== solicitudEditarActual) {
            return;
        }

        console.error('Error al obtener la formación:', error);
        mostrarMensajeFormulario(error.message || 'No se pudo obtener el registro.');
    }
}

function asegurarOpcionSeleccionada(select, id, nombre) {
    if (!select || !id || Number(id) <= 0) {
        return;
    }

    const valor = String(id);
    const yaExiste = Array.from(select.options).some((opcion) => opcion.value === valor);

    if (yaExiste) {
        return;
    }

    const opcion = document.createElement('option');
    opcion.value = valor;
    opcion.textContent = `${nombre || 'Registro inactivo'} (inactivo)`;
    select.appendChild(opcion);
}

function mostrarModalFormulario() {
    modalFormacion.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => formacionCentro?.focus(), 0);
}

function cerrarModalFormulario() {
    if (!modalFormacion) {
        return;
    }

    modalFormacion.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (elementoConFocoAntesDelModal instanceof HTMLElement) {
        elementoConFocoAntesDelModal.focus();
    }
}

async function guardarFormacion(evento) {
    evento.preventDefault();
    limpiarErroresFormulario();

    const payload = {
        fp_id: Number(formacionFpId.value || 0),
        col_id: Number(formacionColId.value || 0),
        ceu_id: Number(formacionCentro.value || 0),
        ga_id: Number(formacionGrado.value || 0),
        fp_especialidad: formacionEspecialidad.value.replace(/\s+/g, ' ').trim(),
        fp_fecha_reg_titulo: formacionFechaTitulo.value || ''
    };

    let formularioValido = true;

    if (payload.ceu_id <= 0) {
        mostrarErrorCampo(formacionCentro, errorFormacionCentro, 'Selecciona la universidad.');
        formularioValido = false;
    }

    if (payload.ga_id <= 0) {
        mostrarErrorCampo(formacionGrado, errorFormacionGrado, 'Selecciona el grado académico.');
        formularioValido = false;
    }

    if (payload.fp_especialidad === '') {
        mostrarErrorCampo(formacionEspecialidad, errorFormacionEspecialidad, 'Ingresa la especialidad.');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormulario('Revisa los campos señalados.');
        return;
    }

    cambiarEstadoBotonGuardar(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=guardar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApi(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo guardar la formación.');
        }

        cerrarModalFormulario();
        await cargarFormacionesDelColegiado(payload.col_id);
    } catch (error) {
        console.error('Error al guardar la formación:', error);
        mostrarMensajeFormulario(error.message || 'No se pudo guardar la formación.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function mostrarErroresApi(errors) {
    if (errors.ceu_id) {
        mostrarErrorCampo(formacionCentro, errorFormacionCentro, errors.ceu_id);
    }

    if (errors.ga_id) {
        mostrarErrorCampo(formacionGrado, errorFormacionGrado, errors.ga_id);
    }

    if (errors.fp_especialidad) {
        mostrarErrorCampo(formacionEspecialidad, errorFormacionEspecialidad, errors.fp_especialidad);
    }

    if (errors.fp_fecha_reg_titulo) {
        mostrarErrorCampo(formacionFechaTitulo, errorFormacionFecha, errors.fp_fecha_reg_titulo);
    }
}

function mostrarErrorCampo(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormulario() {
    [formacionCentro, formacionGrado, formacionEspecialidad, formacionFechaTitulo].forEach((campo) => campo?.classList.remove('is-invalid'));
    [errorFormacionCentro, errorFormacionGrado, errorFormacionEspecialidad, errorFormacionFecha].forEach((contenedor) => {
        if (contenedor) {
            contenedor.textContent = '';
        }
    });

    if (mensajeFormularioFormacion) {
        mensajeFormularioFormacion.textContent = '';
        mensajeFormularioFormacion.hidden = true;
    }
}

function mostrarMensajeFormulario(mensaje) {
    if (!mensajeFormularioFormacion) {
        return;
    }

    mensajeFormularioFormacion.textContent = mensaje;
    mensajeFormularioFormacion.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarFormacion) {
        return;
    }

    btnGuardarFormacion.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título del
    // modal, así que el botón no repite el nombre de la formación.
    const texto = guardando ? 'Guardando...' : 'Aceptar';
    if (textoBtnGuardarFormacion) {
        textoBtnGuardarFormacion.textContent = texto;
    }
    btnGuardarFormacion.setAttribute('title', texto);
    if (iconoBtnGuardarFormacion) {
        iconoBtnGuardarFormacion.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Modal eliminar
|--------------------------------------------------------------------------
*/

function abrirModalEliminar(fpId) {
    const item = listadoFormaciones.find((f) => Number(f.fp_id) === Number(fpId));

    if (!item || !modalEliminarFormacion) {
        return;
    }

    formacionEliminarId.value = String(item.fp_id);
    descripcionModalEliminarFormacion.textContent =
        `¿Deseas eliminar la formación en "${item.ga_nombre}" (${item.ceu_nombre})?`;

    limpiarMensajeEliminar();
    modalEliminarFormacion.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => btnConfirmarEliminarFormacion?.focus(), 0);
}

function cerrarModalEliminar(forzarCierre = false) {
    if (btnConfirmarEliminarFormacion?.disabled && !forzarCierre) {
        return;
    }

    if (!modalEliminarFormacion) {
        return;
    }

    modalEliminarFormacion.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEliminar();
    formacionEliminarId.value = '';
}

async function ejecutarEliminacion() {
    const fpId = Number(formacionEliminarId.value || 0);

    if (fpId <= 0) {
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
            body: JSON.stringify({ fp_id: fpId })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar la formación.');
        }

        cambiarEstadoBotonEliminar(false);
        cerrarModalEliminar(true);

        if (colegiadoActual) {
            await cargarFormacionesDelColegiado(colegiadoActual.col_id);
        }
    } catch (error) {
        console.error('Error al eliminar la formación:', error);
        mostrarMensajeEliminar(error.message || 'No se pudo eliminar la formación.');
    } finally {
        cambiarEstadoBotonEliminar(false);
    }
}

function cambiarEstadoBotonEliminar(procesando) {
    if (!btnConfirmarEliminarFormacion) {
        return;
    }

    btnConfirmarEliminarFormacion.disabled = procesando;

    if (textoBtnConfirmarEliminarFormacion) {
        textoBtnConfirmarEliminarFormacion.textContent = procesando ? 'Eliminando...' : 'Eliminar';
    }
}

function mostrarMensajeEliminar(mensaje) {
    if (!mensajeEliminarFormacion) {
        return;
    }

    mensajeEliminarFormacion.textContent = mensaje;
    mensajeEliminarFormacion.hidden = false;
}

function limpiarMensajeEliminar() {
    if (!mensajeEliminarFormacion) {
        return;
    }

    mensajeEliminarFormacion.textContent = '';
    mensajeEliminarFormacion.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/
})();
