'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Familiares -- maestro/detalle (colegiado -> sus familiares)
|--------------------------------------------------------------------------
|
| Mismo patrón que formaciones_profesionales.js (2 vistas: colegiados y
| detalle) combinado con el modal de cambiar estado de sanciones.js
| (activo/inactivo). Antes esta página mostraba un único listado plano
| con TODOS los familiares de TODOS los colegiados mezclados y sin poder
| guardar nada; ver api/gestion_colegiado/familiares.php para el detalle.
*/

const API_URL = `${window.basePath}/portal-admin/api/colegiatura/colegiado/informacioncolegiado/familiares`;

let listadoColegiados = [];
let filtradosColegiados = [];
let paginaActualCol = 1;
let registrosPorPaginaCol = 5;

let colegiadoActual = null;
let listadoFamiliares = [];
let paginaActualFam = 1;
let registrosPorPaginaFam = 5;

let vinculosDisponibles = [];
let tiposDocumentoDisponibles = [];
let ubigeosDisponibles = [];
let combosCargados = false;

/*
 * Contadores de secuencia: evitan que una respuesta que llega tarde
 * (tras cambiar de colegiado o de registro a editar antes de que
 * resuelva la petición anterior) sobrescriba la vista con datos de
 * otro colegiado/registro.
 */
let solicitudFamiliaresActual = 0;
let solicitudEditarActual = 0;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz -- vista de colegiados
|--------------------------------------------------------------------------
*/

const vistaColegiados = document.getElementById('vistaColegiados');
const vistaFamiliaresColegiado = document.getElementById('vistaFamiliaresColegiado');

const tablaColegiadosBody = document.getElementById('tablaColegiadosBody');
const totalColegiados = document.getElementById('totalColegiados');
const resumenColegiados = document.getElementById('resumenColegiados');
const buscarColegiadoInput = document.getElementById('buscarColegiado');
const btnLimpiarFiltrosColegiado = document.getElementById('btnLimpiarFiltrosColegiado');

const registrosPorPaginaColegiadosSelect = document.getElementById('registrosPorPaginaColegiados');
const registrosPorPaginaColegiadosInferiorSelect = document.getElementById('registrosPorPaginaColegiadosInferior');

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz -- vista de detalle
|--------------------------------------------------------------------------
*/

const tituloColegiadoSeleccionado = document.getElementById('tituloColegiadoSeleccionado');
const subtituloColegiadoSeleccionado = document.getElementById('subtituloColegiadoSeleccionado');
const tablaDetalleFamiliaresBody = document.getElementById('tablaDetalleFamiliaresBody');
const totalDetalleFamiliares = document.getElementById('totalDetalleFamiliares');
const resumenDetalleFamiliares = document.getElementById('resumenDetalleFamiliares');

const registrosPorPaginaFamiliaresSelect = document.getElementById('registrosPorPaginaFamiliares');
const registrosPorPaginaFamiliaresInferiorSelect = document.getElementById('registrosPorPaginaFamiliaresInferior');

/*
|--------------------------------------------------------------------------
| Elementos del modal de formulario
|--------------------------------------------------------------------------
*/

const modalFamiliar = document.getElementById('modalFamiliar');
const formFamiliar = document.getElementById('formFamiliar');
const familiarFamId = document.getElementById('familiarFamId');
const familiarColId = document.getElementById('familiarColId');
const familiarNombre = document.getElementById('familiarNombre');
const familiarVinculo = document.getElementById('familiarVinculo');
const familiarTipoDocumento = document.getElementById('familiarTipoDocumento');
const familiarNroDocumento = document.getElementById('familiarNroDocumento');
const familiarTelefono = document.getElementById('familiarTelefono');
const familiarCelular = document.getElementById('familiarCelular');
const familiarEmail = document.getElementById('familiarEmail');
const familiarUbigeoId = document.getElementById('familiarUbigeoId');
const familiarDepartamento = document.getElementById('familiarDepartamento');
const familiarProvincia = document.getElementById('familiarProvincia');
const familiarDistrito = document.getElementById('familiarDistrito');
const tituloModalFamiliar = document.getElementById('tituloModalFamiliar');
const textoBtnGuardarFamiliar = document.getElementById('textoBtnGuardarFamiliar');
const iconoBtnGuardarFamiliar = document.getElementById('iconoBtnGuardarFamiliar');
const btnGuardarFamiliar = document.getElementById('btnGuardarFamiliar');
const mensajeFormularioFamiliar = document.getElementById('mensajeFormularioFamiliar');
const errorFamiliarNombre = document.getElementById('errorFamiliarNombre');
const errorFamiliarVinculo = document.getElementById('errorFamiliarVinculo');
const errorFamiliarTipoDocumento = document.getElementById('errorFamiliarTipoDocumento');
const errorFamiliarNroDocumento = document.getElementById('errorFamiliarNroDocumento');
const errorFamiliarTelefono = document.getElementById('errorFamiliarTelefono');
const errorFamiliarCelular = document.getElementById('errorFamiliarCelular');
const errorFamiliarEmail = document.getElementById('errorFamiliarEmail');
const errorFamiliarUbigeo = document.getElementById('errorFamiliarUbigeo');

let elementoConFocoAntesDelModal = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal cambiar estado
|--------------------------------------------------------------------------
*/

const modalEstadoFamiliar = document.getElementById('modalEstadoFamiliar');
const iconoModalEstadoFamiliar = document.getElementById('iconoModalEstadoFamiliar');
const descripcionModalEstadoFamiliar = document.getElementById('descripcionModalEstadoFamiliar');
const mensajeEstadoFamiliar = document.getElementById('mensajeEstadoFamiliar');
const familiarEstadoId = document.getElementById('familiarEstadoId');
const btnConfirmarEstadoFamiliar = document.getElementById('btnConfirmarEstadoFamiliar');
const textoBtnConfirmarEstadoFamiliar = document.getElementById('textoBtnConfirmarEstadoFamiliar');

/*
|--------------------------------------------------------------------------
| Elementos del modal eliminar
|--------------------------------------------------------------------------
*/

const modalEliminarFamiliar = document.getElementById('modalEliminarFamiliar');
const familiarEliminarId = document.getElementById('familiarEliminarId');
const descripcionModalEliminarFamiliar = document.getElementById('descripcionModalEliminarFamiliar');
const mensajeEliminarFamiliar = document.getElementById('mensajeEliminarFamiliar');
const btnConfirmarEliminarFamiliar = document.getElementById('btnConfirmarEliminarFamiliar');
const textoBtnConfirmarEliminarFamiliar = document.getElementById('textoBtnConfirmarEliminarFamiliar');

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarFamiliares();

async function iniciarFamiliares() {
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
    document.getElementById('btnNuevoFamiliar')?.addEventListener('click', abrirModalCrear);

    registrosPorPaginaFamiliaresSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaFam);
    registrosPorPaginaFamiliaresInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaFam);

    document.addEventListener('click', controlarClickPaginacionColFam);

    document.getElementById('btnCerrarModalFamiliar')?.addEventListener('click', cerrarModalFormulario);
    document.getElementById('btnCancelarFamiliar')?.addEventListener('click', cerrarModalFormulario);
    modalFamiliar?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="familiar"]')) {
            cerrarModalFormulario();
        }
    });

    [familiarNombre, familiarVinculo, familiarTipoDocumento, familiarNroDocumento, familiarTelefono, familiarCelular, familiarEmail, familiarDistrito].forEach((campo) => {
        campo?.addEventListener('input', () => campo.classList.remove('is-invalid'));
        campo?.addEventListener('change', () => campo.classList.remove('is-invalid'));
    });

    familiarDepartamento?.addEventListener('change', cargarProvinciasFamiliar);
    familiarProvincia?.addEventListener('change', cargarDistritosFamiliar);
    familiarDistrito?.addEventListener('change', actualizarUbigeoSeleccionadoFamiliar);

    formFamiliar?.addEventListener('submit', guardarFamiliar);

    document.getElementById('btnCerrarModalEstadoFamiliar')?.addEventListener('click', () => cerrarModalEstado());
    document.getElementById('btnCancelarEstadoFamiliar')?.addEventListener('click', () => cerrarModalEstado());
    modalEstadoFamiliar?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="estado-familiar"]')) {
            cerrarModalEstado();
        }
    });
    btnConfirmarEstadoFamiliar?.addEventListener('click', ejecutarCambioEstado);

    document.getElementById('btnCerrarModalEliminarFamiliar')?.addEventListener('click', () => cerrarModalEliminar());
    document.getElementById('btnCancelarEliminarFamiliar')?.addEventListener('click', () => cerrarModalEliminar());
    modalEliminarFamiliar?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="eliminar-familiar"]')) {
            cerrarModalEliminar();
        }
    });
    btnConfirmarEliminarFamiliar?.addEventListener('click', ejecutarEliminacion);

    document.addEventListener('click', (evento) => {
        const elementoAccionCol = evento.target.closest('[data-action-col]');

        if (elementoAccionCol) {
            const accion = elementoAccionCol.dataset.actionCol;
            const colId = Number(elementoAccionCol.dataset.colId);

            if (accion === 'ver-familiares') {
                verFamiliaresDeColegiado(colId);
            }

            return;
        }

        const elementoAccionFam = evento.target.closest('[data-action-fam]');

        if (elementoAccionFam) {
            const accion = elementoAccionFam.dataset.actionFam;
            const famId = Number(elementoAccionFam.dataset.famId);

            if (accion === 'editar') {
                abrirModalEditar(famId);
            } else if (accion === 'estado') {
                abrirModalEstado(famId);
            } else if (accion === 'eliminar') {
                abrirModalEliminar(famId);
            }
        }
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') {
            return;
        }

        if (modalEliminarFamiliar && !modalEliminarFamiliar.hidden) {
            cerrarModalEliminar();
            return;
        }

        if (modalEstadoFamiliar && !modalEstadoFamiliar.hidden) {
            cerrarModalEstado();
            return;
        }

        if (modalFamiliar && !modalFamiliar.hidden) {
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

const DIACRITICOS = /[̀-ͯ]/g;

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
| Paginación de colegiados (mismo motor que formaciones_profesionales.js)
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
                        <button type="button" class="row-actions-button" data-action-col="ver-familiares" data-col-id="${item.col_id}" title="Ver familiares" aria-label="Ver familiares de ${nombre}">
                            <i class="fa-solid fa-people-roof" aria-hidden="true"></i>
                            <span>${item.total_familiares}</span>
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

function controlarClickPaginacionColFam(evento) {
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

    if (grupo === 'fam') {
        cambiarPaginaFam(pagina);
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

async function verFamiliaresDeColegiado(colId) {
    const colegiado = listadoColegiados.find((item) => Number(item.col_id) === Number(colId));

    if (!colegiado) {
        console.error('No se encontró el colegiado seleccionado.');
        return;
    }

    colegiadoActual = colegiado;
    paginaActualFam = 1;

    if (tituloColegiadoSeleccionado) {
        tituloColegiadoSeleccionado.innerHTML = `<i class="fa-solid fa-people-roof" aria-hidden="true"></i> ${escaparHtml(colegiado.nombre_colegiado)}`;
    }

    if (subtituloColegiadoSeleccionado) {
        subtituloColegiadoSeleccionado.textContent = `Nº de colegiatura: ${colegiado.num_colegiatura}`;
    }

    vistaColegiados.hidden = true;
    vistaFamiliaresColegiado.hidden = false;

    await cargarFamiliaresDelColegiado(colId);
}

function volverAColegiados() {
    colegiadoActual = null;
    vistaFamiliaresColegiado.hidden = true;
    vistaColegiados.hidden = false;
    cargarColegiados();
}

/*
|--------------------------------------------------------------------------
| Vista 2: familiares del colegiado
|--------------------------------------------------------------------------
*/

async function cargarFamiliaresDelColegiado(colId) {
    const idSolicitud = ++solicitudFamiliaresActual;

    mostrarEstadoCargaDetalle();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar_por_colegiado&col_id=${colId}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (idSolicitud !== solicitudFamiliaresActual) {
            // Llegó una respuesta de una vista/colegiado que ya no está
            // activo (el usuario cambió de colegiado mientras cargaba).
            return;
        }

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cargar los familiares.');
        }

        listadoFamiliares = Array.isArray(resultado.data) ? resultado.data : [];
        renderizarPaginaFam();
    } catch (error) {
        if (idSolicitud !== solicitudFamiliaresActual) {
            return;
        }

        console.error('Error al cargar familiares:', error);
        mostrarEstadoErrorDetalle(error.message || 'No se pudo cargar los familiares.');
    }
}

/*
|--------------------------------------------------------------------------
| Paginación de familiares (mismo motor que formaciones_profesionales.js)
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaFam(evento) {
    const valor = String(
        evento?.target?.value ?? registrosPorPaginaFamiliaresSelect?.value ?? 'todos'
    );

    registrosPorPaginaFam = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaFamiliaresSelect) {
        registrosPorPaginaFamiliaresSelect.value = valor;
    }

    if (registrosPorPaginaFamiliaresInferiorSelect) {
        registrosPorPaginaFamiliaresInferiorSelect.value = valor;
    }

    paginaActualFam = 1;

    renderizarPaginaFam();
}

function renderizarPaginaFam() {
    const totalResultados = listadoFamiliares.length;
    const totalPaginas = obtenerTotalPaginasFam();

    if (paginaActualFam > totalPaginas) {
        paginaActualFam = Math.max(totalPaginas, 1);
    }

    let registrosPagina = listadoFamiliares;

    if (registrosPorPaginaFam !== 'todos') {
        const limite = Number(registrosPorPaginaFam);
        const inicio = (paginaActualFam - 1) * limite;

        registrosPagina = listadoFamiliares.slice(inicio, inicio + limite);
    }

    renderizarDetalleFamiliares(registrosPagina);
    actualizarContadoresPaginadosFam(totalResultados);
    renderizarPaginacionFam(totalPaginas);
}

function obtenerTotalPaginasFam() {
    if (registrosPorPaginaFam === 'todos') {
        return 1;
    }

    const limite = Number(registrosPorPaginaFam);

    if (limite <= 0) {
        return 1;
    }

    return Math.max(1, Math.ceil(listadoFamiliares.length / limite));
}

function cambiarPaginaFam(pagina) {
    const totalPaginas = obtenerTotalPaginasFam();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualFam) {
        return;
    }

    paginaActualFam = pagina;

    renderizarPaginaFam();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionFam(totalPaginas) {
    const contenedorSuperior = document.getElementById('paginacionFamiliaresSuperior');
    const contenedorInferior = document.getElementById('paginacionFamiliaresInferior');
    const html = crearControlesPaginacion(totalPaginas, paginaActualFam, 'fam');

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) {
            return;
        }

        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function actualizarContadoresPaginadosFam(cantidadTotal) {
    if (totalDetalleFamiliares) {
        totalDetalleFamiliares.textContent = cantidadTotal === 1
            ? 'Se encontró 1 registro.'
            : `Se encontraron ${cantidadTotal} registros.`;
    }

    if (!resumenDetalleFamiliares) {
        return;
    }

    if (cantidadTotal === 0) {
        resumenDetalleFamiliares.textContent = 'Mostrando 0 de 0 registros';
        return;
    }

    if (registrosPorPaginaFam === 'todos') {
        resumenDetalleFamiliares.textContent = `Mostrando 1 a ${cantidadTotal} de ${cantidadTotal} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaFam);
    const inicio = (paginaActualFam - 1) * limite + 1;
    const fin = Math.min(paginaActualFam * limite, cantidadTotal);

    resumenDetalleFamiliares.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadTotal} registros`;
}

function renderizarDetalleFamiliares(registros) {
    if (!tablaDetalleFamiliaresBody) {
        return;
    }

    if (registros.length === 0) {
        tablaDetalleFamiliaresBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>Este colegiado no tiene familiares registrados.</span>
                </td>
            </tr>
        `;

        return;
    }

    tablaDetalleFamiliaresBody.innerHTML = registros.map((item) => crearFilaFamiliar(item)).join('');
}

function crearFilaFamiliar(registro) {
    const activo = Number(registro.fam_estado) === 1;
    const accionEstado = activo ? 'Desactivar' : 'Activar';
    const iconoEstado = activo ? 'fa-solid fa-ban' : 'fa-solid fa-check';
    const claseEstado = activo ? 'status-badge--active' : 'status-badge--inactive';
    const nombre = escaparHtml(registro.fam_apenom || 'Sin nombre');

    const contacto = [registro.fam_celular, registro.fam_telefono]
        .filter((valor) => Boolean(valor))
        .map((valor) => escaparHtml(valor))
        .join(' / ') || '-';

    return `
        <tr>
            <td class="category-name">${nombre}</td>
            <td>${escaparHtml(registro.documento_texto || '-')}</td>
            <td>${escaparHtml(registro.vf_nombre || '-')}</td>
            <td>${contacto}</td>
            <td><span class="status-badge ${claseEstado}">${activo ? 'Activo' : 'Inactivo'}</span></td>
            <td class="column-actions">
                <div class="row-actions row-actions--inline">
                    <button type="button" class="row-actions-button" data-action-fam="editar" data-fam-id="${registro.fam_id}" title="Editar" aria-label="Editar familiar">
                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="row-actions-button ${activo ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}" data-action-fam="estado" data-fam-id="${registro.fam_id}" title="${accionEstado}" aria-label="${accionEstado} ${nombre}">
                        <i class="${iconoEstado}" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="row-actions-button row-actions-button--danger" data-action-fam="eliminar" data-fam-id="${registro.fam_id}" title="Eliminar" aria-label="Eliminar familiar">
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    </button>
                </div>
            </td>
        </tr>
    `;
}

function mostrarEstadoCargaDetalle() {
    if (tablaDetalleFamiliaresBody) {
        tablaDetalleFamiliaresBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando detalle...</span>
                </td>
            </tr>
        `;
    }

    if (totalDetalleFamiliares) {
        totalDetalleFamiliares.textContent = 'Consultando familiares...';
    }

    if (resumenDetalleFamiliares) {
        resumenDetalleFamiliares.textContent = 'Cargando registros...';
    }
}

function mostrarEstadoErrorDetalle(mensaje) {
    if (tablaDetalleFamiliaresBody) {
        tablaDetalleFamiliaresBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }
}

/*
|--------------------------------------------------------------------------
| Combos del formulario (vínculos, tipos de documento y ubigeos)
|--------------------------------------------------------------------------
*/

async function asegurarCombosCargados() {
    if (combosCargados) {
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

        vinculosDisponibles = Array.isArray(resultado.data?.vinculos) ? resultado.data.vinculos : [];
        tiposDocumentoDisponibles = Array.isArray(resultado.data?.tipos_documento) ? resultado.data.tipos_documento : [];
        ubigeosDisponibles = Array.isArray(resultado.data?.ubigeos) ? resultado.data.ubigeos : [];
        combosCargados = true;

        if (familiarVinculo) {
            familiarVinculo.innerHTML = '<option value="">Selecciona un vínculo</option>'
                + vinculosDisponibles.map((v) => `<option value="${v.vf_id}">${escaparHtml(v.vf_nombre)}</option>`).join('');
        }

        if (familiarTipoDocumento) {
            familiarTipoDocumento.innerHTML = '<option value="">Sin especificar</option>'
                + tiposDocumentoDisponibles.map((t) => `<option value="${escaparHtml(t.tipo_dociden_id)}">${escaparHtml(t.tipo_dociden_nombre)}</option>`).join('');
        }

        llenarSelectorDepartamentosFamiliar();
    } catch (error) {
        console.error('Error al cargar los catálogos del formulario:', error);
        mostrarMensajeFormulario('No se pudieron cargar los vínculos y documentos. Intenta nuevamente.');
    }
}

/*
|--------------------------------------------------------------------------
| Selectores de ubigeo en cascada (mismo patrón que informacion_laboral.js)
|--------------------------------------------------------------------------
*/

function obtenerValoresUnicosFamiliar(valores) {
    return Array.from(new Set(valores.filter((valor) => valor !== '' && valor != null))).sort();
}

function llenarSelectorDepartamentosFamiliar() {
    if (!familiarDepartamento) {
        return;
    }

    const departamentos = obtenerValoresUnicosFamiliar(ubigeosDisponibles.map((u) => u.departamento));

    familiarDepartamento.innerHTML = '<option value="">Selecciona un departamento</option>'
        + departamentos.map((d) => `<option value="${escaparHtml(d)}">${escaparHtml(d)}</option>`).join('');

    reiniciarSelectorProvinciaFamiliar();
    reiniciarSelectorDistritoFamiliar();
}

function cargarProvinciasFamiliar() {
    const departamento = String(familiarDepartamento?.value ?? '');

    reiniciarSelectorProvinciaFamiliar();
    reiniciarSelectorDistritoFamiliar();
    limpiarUbigeoSeleccionadoFamiliar();

    if (departamento === '' || !familiarProvincia) {
        return;
    }

    const provincias = obtenerValoresUnicosFamiliar(
        ubigeosDisponibles.filter((u) => u.departamento === departamento).map((u) => u.provincia)
    );

    familiarProvincia.innerHTML = '<option value="">Selecciona una provincia</option>'
        + provincias.map((p) => `<option value="${escaparHtml(p)}">${escaparHtml(p)}</option>`).join('');

    familiarProvincia.disabled = false;
}

function cargarDistritosFamiliar() {
    const departamento = String(familiarDepartamento?.value ?? '');
    const provincia = String(familiarProvincia?.value ?? '');

    reiniciarSelectorDistritoFamiliar();
    limpiarUbigeoSeleccionadoFamiliar();

    if (departamento === '' || provincia === '' || !familiarDistrito) {
        return;
    }

    const distritos = ubigeosDisponibles.filter(
        (u) => u.departamento === departamento && u.provincia === provincia
    );

    familiarDistrito.innerHTML = '<option value="">Selecciona un distrito</option>'
        + distritos.map((u) => `<option value="${escaparHtml(u.id)}">${escaparHtml(u.distrito)}</option>`).join('');

    familiarDistrito.disabled = false;
}

function actualizarUbigeoSeleccionadoFamiliar() {
    if (familiarUbigeoId) {
        familiarUbigeoId.value = String(familiarDistrito?.value ?? '');
    }
}

function reiniciarSelectorProvinciaFamiliar() {
    if (!familiarProvincia) {
        return;
    }

    familiarProvincia.innerHTML = '<option value="">Selecciona una provincia</option>';
    familiarProvincia.disabled = true;
}

function reiniciarSelectorDistritoFamiliar() {
    if (!familiarDistrito) {
        return;
    }

    familiarDistrito.innerHTML = '<option value="">Selecciona un distrito</option>';
    familiarDistrito.disabled = true;
}

function limpiarUbigeoSeleccionadoFamiliar() {
    if (familiarUbigeoId) {
        familiarUbigeoId.value = '';
    }
}

/*
|--------------------------------------------------------------------------
| Modal crear/editar
|--------------------------------------------------------------------------
*/

async function abrirModalCrear() {
    if (!modalFamiliar || !formFamiliar || !colegiadoActual) {
        return;
    }

    elementoConFocoAntesDelModal = document.activeElement;

    await asegurarCombosCargados();

    formFamiliar.reset();
    limpiarErroresFormulario();

    familiarFamId.value = '';
    familiarColId.value = String(colegiadoActual.col_id);
    reiniciarSelectorProvinciaFamiliar();
    reiniciarSelectorDistritoFamiliar();
    limpiarUbigeoSeleccionadoFamiliar();
    tituloModalFamiliar.textContent = 'Nuevo familiar';
    cambiarEstadoBotonGuardar(false);

    mostrarModalFormulario();
}

async function abrirModalEditar(famId) {
    if (!modalFamiliar || !formFamiliar) {
        return;
    }

    const idSolicitud = ++solicitudEditarActual;

    elementoConFocoAntesDelModal = document.activeElement;

    await asegurarCombosCargados();

    try {
        const respuesta = await fetch(`${API_URL}?action=obtener&fam_id=${famId}`, {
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

        formFamiliar.reset();
        limpiarErroresFormulario();

        familiarFamId.value = data.fam_id;
        familiarColId.value = data.col_id;
        familiarNombre.value = data.fam_apenom || '';

        /*
         * El vínculo, tipo de documento o ubigeo asignados a este
         * familiar pueden haberse desactivado después de registrarlo;
         * el combo solo trae los activos, así que si el valor guardado
         * ya no aparece se agrega como opción histórica para no perder
         * la referencia silenciosamente al editar.
         */
        asegurarOpcionSeleccionada(familiarVinculo, data.vf_id, null);
        familiarVinculo.value = String(data.vf_id || '');

        familiarTipoDocumento.value = data.tipo_dociden_id || '';
        familiarNroDocumento.value = data.fam_nro_dociden || '';
        familiarTelefono.value = data.fam_telefono || '';
        familiarCelular.value = data.fam_celular || '';
        familiarEmail.value = data.fam_email || '';

        reiniciarSelectorProvinciaFamiliar();
        reiniciarSelectorDistritoFamiliar();
        limpiarUbigeoSeleccionadoFamiliar();

        const ubigeoRegistro = data.ubigeo_id
            ? ubigeosDisponibles.find((u) => String(u.id) === String(data.ubigeo_id))
            : null;

        if (ubigeoRegistro && familiarDepartamento) {
            familiarDepartamento.value = ubigeoRegistro.departamento;
            cargarProvinciasFamiliar();
            familiarProvincia.value = ubigeoRegistro.provincia;
            cargarDistritosFamiliar();
            familiarDistrito.value = String(data.ubigeo_id);
            actualizarUbigeoSeleccionadoFamiliar();
        }

        tituloModalFamiliar.textContent = 'Editar familiar';
        cambiarEstadoBotonGuardar(false);

        mostrarModalFormulario();
    } catch (error) {
        if (idSolicitud !== solicitudEditarActual) {
            return;
        }

        console.error('Error al obtener el familiar:', error);
        mostrarMensajeFormulario(error.message || 'No se pudo obtener el registro.');
    }
}

function asegurarOpcionSeleccionada(select, valorId, nombre) {
    if (!select || !valorId) {
        return;
    }

    const valor = String(valorId);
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
    modalFamiliar.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => familiarNombre?.focus(), 0);
}

function cerrarModalFormulario() {
    if (!modalFamiliar) {
        return;
    }

    modalFamiliar.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (elementoConFocoAntesDelModal instanceof HTMLElement) {
        elementoConFocoAntesDelModal.focus();
    }
}

async function guardarFamiliar(evento) {
    evento.preventDefault();
    limpiarErroresFormulario();

    const payload = {
        fam_id: Number(familiarFamId.value || 0),
        col_id: Number(familiarColId.value || 0),
        fam_apenom: familiarNombre.value.replace(/\s+/g, ' ').trim(),
        vf_id: Number(familiarVinculo.value || 0),
        tipo_dociden_id: familiarTipoDocumento.value || '',
        fam_nro_dociden: familiarNroDocumento.value.trim(),
        fam_telefono: familiarTelefono.value.trim(),
        fam_celular: familiarCelular.value.trim(),
        fam_email: familiarEmail.value.trim(),
        ubigeo_id: familiarUbigeoId.value || ''
    };

    let formularioValido = true;

    if (payload.fam_apenom === '') {
        mostrarErrorCampo(familiarNombre, errorFamiliarNombre, 'Ingresa el nombre completo.');
        formularioValido = false;
    }

    if (payload.vf_id <= 0) {
        mostrarErrorCampo(familiarVinculo, errorFamiliarVinculo, 'Selecciona el vínculo familiar.');
        formularioValido = false;
    }

    if (payload.tipo_dociden_id !== '' && payload.fam_nro_dociden === '') {
        mostrarErrorCampo(familiarNroDocumento, errorFamiliarNroDocumento, 'Ingresa el número de documento.');
        formularioValido = false;
    }

    if (payload.fam_nro_dociden !== '' && payload.tipo_dociden_id === '') {
        mostrarErrorCampo(familiarTipoDocumento, errorFamiliarTipoDocumento, 'Selecciona el tipo de documento.');
        formularioValido = false;
    }

    if (payload.fam_email !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(payload.fam_email)) {
        mostrarErrorCampo(familiarEmail, errorFamiliarEmail, 'Ingresa un correo electrónico válido.');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormulario('Revisa los campos señalados.');
        return;
    }

    cambiarEstadoBotonGuardar(true);

    try {
        const accion = Number(familiarFamId.value || 0) > 0 ? 'actualizar' : 'crear';

        const respuesta = await fetch(`${API_URL}?action=${accion}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApi(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo guardar el familiar.');
        }

        cerrarModalFormulario();
        await cargarFamiliaresDelColegiado(payload.col_id);
        cargarColegiados();
    } catch (error) {
        console.error('Error al guardar el familiar:', error);
        mostrarMensajeFormulario(error.message || 'No se pudo guardar el familiar.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function mostrarErroresApi(errors) {
    if (errors.fam_apenom) {
        mostrarErrorCampo(familiarNombre, errorFamiliarNombre, errors.fam_apenom);
    }

    if (errors.vf_id) {
        mostrarErrorCampo(familiarVinculo, errorFamiliarVinculo, errors.vf_id);
    }

    if (errors.tipo_dociden_id) {
        mostrarErrorCampo(familiarTipoDocumento, errorFamiliarTipoDocumento, errors.tipo_dociden_id);
    }

    if (errors.fam_nro_dociden) {
        mostrarErrorCampo(familiarNroDocumento, errorFamiliarNroDocumento, errors.fam_nro_dociden);
    }

    if (errors.fam_telefono) {
        mostrarErrorCampo(familiarTelefono, errorFamiliarTelefono, errors.fam_telefono);
    }

    if (errors.fam_celular) {
        mostrarErrorCampo(familiarCelular, errorFamiliarCelular, errors.fam_celular);
    }

    if (errors.fam_email) {
        mostrarErrorCampo(familiarEmail, errorFamiliarEmail, errors.fam_email);
    }

    if (errors.ubigeo_id) {
        mostrarErrorCampo(familiarDistrito, errorFamiliarUbigeo, errors.ubigeo_id);
    }
}

function mostrarErrorCampo(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormulario() {
    [familiarNombre, familiarVinculo, familiarTipoDocumento, familiarNroDocumento, familiarTelefono, familiarCelular, familiarEmail, familiarDistrito].forEach((campo) => campo?.classList.remove('is-invalid'));
    [errorFamiliarNombre, errorFamiliarVinculo, errorFamiliarTipoDocumento, errorFamiliarNroDocumento, errorFamiliarTelefono, errorFamiliarCelular, errorFamiliarEmail, errorFamiliarUbigeo].forEach((contenedor) => {
        if (contenedor) {
            contenedor.textContent = '';
        }
    });

    if (mensajeFormularioFamiliar) {
        mensajeFormularioFamiliar.textContent = '';
        mensajeFormularioFamiliar.hidden = true;
    }
}

function mostrarMensajeFormulario(mensaje) {
    if (!mensajeFormularioFamiliar) {
        return;
    }

    mensajeFormularioFamiliar.textContent = mensaje;
    mensajeFormularioFamiliar.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarFamiliar) {
        return;
    }

    btnGuardarFamiliar.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título del
    // modal, así que el botón no repite el nombre del familiar.
    const texto = guardando ? 'Guardando...' : 'Aceptar';
    if (textoBtnGuardarFamiliar) {
        textoBtnGuardarFamiliar.textContent = texto;
    }
    btnGuardarFamiliar.setAttribute('title', texto);
    if (iconoBtnGuardarFamiliar) {
        iconoBtnGuardarFamiliar.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Modal cambiar estado
|--------------------------------------------------------------------------
*/

function abrirModalEstado(famId) {
    const item = listadoFamiliares.find((f) => Number(f.fam_id) === Number(famId));

    if (!item || !modalEstadoFamiliar) {
        return;
    }

    const activo = Number(item.fam_estado) === 1;

    familiarEstadoId.value = String(item.fam_id);

    if (iconoModalEstadoFamiliar) {
        iconoModalEstadoFamiliar.classList.remove('maintenance-confirmation-icon--activate', 'maintenance-confirmation-icon--deactivate');
        iconoModalEstadoFamiliar.classList.add(activo ? 'maintenance-confirmation-icon--deactivate' : 'maintenance-confirmation-icon--activate');
    }

    descripcionModalEstadoFamiliar.textContent = activo
        ? `¿Deseas desactivar a "${item.fam_apenom}"?`
        : `¿Deseas activar a "${item.fam_apenom}"?`;

    if (textoBtnConfirmarEstadoFamiliar) {
        textoBtnConfirmarEstadoFamiliar.textContent = activo ? 'Desactivar' : 'Activar';
    }

    limpiarMensajeEstado();
    modalEstadoFamiliar.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => btnConfirmarEstadoFamiliar?.focus(), 0);
}

function cerrarModalEstado(forzarCierre = false) {
    if (btnConfirmarEstadoFamiliar?.disabled && !forzarCierre) {
        return;
    }

    if (!modalEstadoFamiliar) {
        return;
    }

    modalEstadoFamiliar.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEstado();
    familiarEstadoId.value = '';
}

async function ejecutarCambioEstado() {
    const famId = Number(familiarEstadoId.value || 0);

    if (famId <= 0) {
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
            body: JSON.stringify({ fam_id: famId })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cambiar el estado del familiar.');
        }

        cambiarEstadoBotonConfirmacionEstado(false);
        cerrarModalEstado(true);

        if (colegiadoActual) {
            await cargarFamiliaresDelColegiado(colegiadoActual.col_id);
        }
    } catch (error) {
        console.error('Error al cambiar el estado del familiar:', error);
        mostrarMensajeEstado(error.message || 'No se pudo cambiar el estado del familiar.');
    } finally {
        cambiarEstadoBotonConfirmacionEstado(false);
    }
}

function cambiarEstadoBotonConfirmacionEstado(procesando) {
    if (!btnConfirmarEstadoFamiliar) {
        return;
    }

    btnConfirmarEstadoFamiliar.disabled = procesando;
}

function mostrarMensajeEstado(mensaje) {
    if (!mensajeEstadoFamiliar) {
        return;
    }

    mensajeEstadoFamiliar.textContent = mensaje;
    mensajeEstadoFamiliar.hidden = false;
}

function limpiarMensajeEstado() {
    if (!mensajeEstadoFamiliar) {
        return;
    }

    mensajeEstadoFamiliar.textContent = '';
    mensajeEstadoFamiliar.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Modal eliminar
|--------------------------------------------------------------------------
*/

function abrirModalEliminar(famId) {
    const item = listadoFamiliares.find((f) => Number(f.fam_id) === Number(famId));

    if (!item || !modalEliminarFamiliar) {
        return;
    }

    familiarEliminarId.value = String(item.fam_id);
    descripcionModalEliminarFamiliar.textContent = `¿Deseas eliminar a "${item.fam_apenom}"?`;

    limpiarMensajeEliminar();
    modalEliminarFamiliar.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => btnConfirmarEliminarFamiliar?.focus(), 0);
}

function cerrarModalEliminar(forzarCierre = false) {
    if (btnConfirmarEliminarFamiliar?.disabled && !forzarCierre) {
        return;
    }

    if (!modalEliminarFamiliar) {
        return;
    }

    modalEliminarFamiliar.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEliminar();
    familiarEliminarId.value = '';
}

async function ejecutarEliminacion() {
    const famId = Number(familiarEliminarId.value || 0);

    if (famId <= 0) {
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
            body: JSON.stringify({ fam_id: famId })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar el familiar.');
        }

        cambiarEstadoBotonEliminar(false);
        cerrarModalEliminar(true);

        if (colegiadoActual) {
            await cargarFamiliaresDelColegiado(colegiadoActual.col_id);
        }

        cargarColegiados();
    } catch (error) {
        console.error('Error al eliminar el familiar:', error);
        mostrarMensajeEliminar(error.message || 'No se pudo eliminar el familiar.');
    } finally {
        cambiarEstadoBotonEliminar(false);
    }
}

function cambiarEstadoBotonEliminar(procesando) {
    if (!btnConfirmarEliminarFamiliar) {
        return;
    }

    btnConfirmarEliminarFamiliar.disabled = procesando;

    if (textoBtnConfirmarEliminarFamiliar) {
        textoBtnConfirmarEliminarFamiliar.textContent = procesando ? 'Eliminando...' : 'Eliminar';
    }
}

function mostrarMensajeEliminar(mensaje) {
    if (!mensajeEliminarFamiliar) {
        return;
    }

    mensajeEliminarFamiliar.textContent = mensaje;
    mensajeEliminarFamiliar.hidden = false;
}

function limpiarMensajeEliminar() {
    if (!mensajeEliminarFamiliar) {
        return;
    }

    mensajeEliminarFamiliar.textContent = '';
    mensajeEliminarFamiliar.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/
})();
