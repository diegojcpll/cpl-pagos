'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/portal-admin/api/colegiatura/colegiado/informacioncolegiado/informaciones_laborales`;

let listadoColegiados = [];
let filtradosColegiados = [];
let paginaActualCol = 1;
let registrosPorPaginaCol = 5;

let colegiadoActual = null;
let informacionesLaborales = [];
let paginaActualInformacionLaboral = 1;
let registrosPorPaginaInformacionLaboral = 5;

let ubigeos = [];
let centrosLaborales = [];
let catalogosCargados = false;

/*
 * Contadores de secuencia: evitan que una respuesta que llega tarde
 * (tras cambiar de colegiado antes de que resuelva la petición
 * anterior) sobrescriba la vista con datos de otro colegiado.
 */
let solicitudInformacionLaboralActual = 0;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz — vista de colegiados
|--------------------------------------------------------------------------
*/

const vistaColegiados = document.getElementById('vistaColegiados');
const vistaInformacionLaboralColegiado = document.getElementById(
    'vistaInformacionLaboralColegiado'
);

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

const tablaInformacionLaboralBody = document.getElementById(
    'tablaInformacionLaboralBody'
);

const totalInformacionLaboral = document.getElementById(
    'totalInformacionLaboral'
);

const resumenInformacionLaboral = document.getElementById(
    'resumenInformacionLaboral'
);

const btnNuevaInformacionLaboral = document.getElementById(
    'btnNuevaInformacionLaboral'
);

const registrosPorPaginaInformacionLaboralSelect =
    document.getElementById(
        'registrosPorPaginaInformacionLaboral'
    );

const registrosPorPaginaInformacionLaboralInferiorSelect =
    document.getElementById(
        'registrosPorPaginaInformacionLaboralInferior'
    );

/*
|--------------------------------------------------------------------------
| Elementos del formulario
|--------------------------------------------------------------------------
*/

const vistaFormularioInformacionLaboral = document.getElementById(
    'vistaFormularioInformacionLaboral'
);

const btnVolverListaInformacionLaboral = document.getElementById(
    'btnVolverListaInformacionLaboral'
);

const formInformacionLaboral = document.getElementById(
    'formInformacionLaboral'
);

const modoFormularioInformacionLaboral = document.getElementById(
    'modoFormularioInformacionLaboral'
);

const informacionLaboralId = document.getElementById(
    'informacionLaboralId'
);

const informacionLaboralColId = document.getElementById(
    'informacionLaboralColId'
);

const informacionLaboralUbigeoId = document.getElementById(
    'informacionLaboralUbigeoId'
);

const informacionLaboralCentro = document.getElementById(
    'informacionLaboralCentro'
);

const informacionLaboralRuc = document.getElementById(
    'informacionLaboralRuc'
);

const informacionLaboralCargo = document.getElementById(
    'informacionLaboralCargo'
);

const informacionLaboralFechaInicio = document.getElementById(
    'informacionLaboralFechaInicio'
);

const informacionLaboralFechaFin = document.getElementById(
    'informacionLaboralFechaFin'
);

const informacionLaboralTelefono = document.getElementById(
    'informacionLaboralTelefono'
);

const informacionLaboralCorreo = document.getElementById(
    'informacionLaboralCorreo'
);

const informacionLaboralDepartamento = document.getElementById(
    'informacionLaboralDepartamento'
);

const informacionLaboralProvincia = document.getElementById(
    'informacionLaboralProvincia'
);

const informacionLaboralDistrito = document.getElementById(
    'informacionLaboralDistrito'
);

const informacionLaboralActual = document.getElementById(
    'informacionLaboralActual'
);

const btnCancelarInformacionLaboral = document.getElementById(
    'btnCancelarInformacionLaboral'
);

const btnGuardarInformacionLaboral = document.getElementById(
    'btnGuardarInformacionLaboral'
);

const textoBtnGuardarInformacionLaboral = document.getElementById(
    'textoBtnGuardarInformacionLaboral'
);

const iconoBtnGuardarInformacionLaboral = document.getElementById(
    'iconoBtnGuardarInformacionLaboral'
);

const tituloVistaFormularioInformacionLaboral = document.getElementById(
    'tituloVistaFormularioInformacionLaboral'
);

const descripcionModalInformacionLaboral = document.getElementById(
    'descripcionModalInformacionLaboral'
);

const mensajeFormularioInformacionLaboral = document.getElementById(
    'mensajeFormularioInformacionLaboral'
);

/*
|--------------------------------------------------------------------------
| Modal de eliminación
|--------------------------------------------------------------------------
*/

const modalEliminarInformacionLaboral = document.getElementById(
    'modalEliminarInformacionLaboral'
);

const btnCerrarModalEliminarInformacionLaboral = document.getElementById(
    'btnCerrarModalEliminarInformacionLaboral'
);

const btnCancelarEliminarInformacionLaboral = document.getElementById(
    'btnCancelarEliminarInformacionLaboral'
);

const btnConfirmarEliminarInformacionLaboral = document.getElementById(
    'btnConfirmarEliminarInformacionLaboral'
);

const informacionLaboralEliminarId = document.getElementById(
    'informacionLaboralEliminarId'
);

const descripcionModalEliminarInformacionLaboral = document.getElementById(
    'descripcionModalEliminarInformacionLaboral'
);

const mensajeEliminarInformacionLaboral = document.getElementById(
    'mensajeEliminarInformacionLaboral'
);

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarInformacionLaboral();

async function iniciarInformacionLaboral() {
    configurarEventos();

    await Promise.all([
        cargarColegiados(),
        cargarCatalogos()
    ]);
}

/*
|--------------------------------------------------------------------------
| eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    buscarColegiadoInput?.addEventListener('input', () => {
        paginaActualCol = 1;
        filtrarColegiados();
    });

    btnLimpiarFiltrosColegiado?.addEventListener('click', limpiarFiltrosColegiado);

    registrosPorPaginaColegiadosSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaCol);
    registrosPorPaginaColegiadosInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaCol);

    document.getElementById('btnVolverColegiados')?.addEventListener('click', volverAColegiados);

    document.addEventListener(
        'click',
        controlarClickPaginacionInformacionLaboral
    );

    registrosPorPaginaInformacionLaboralSelect?.addEventListener(
        'change',
        controlarCambioRegistrosPorPaginaInformacionLaboral
    );

    registrosPorPaginaInformacionLaboralInferiorSelect?.addEventListener(
        'change',
        controlarCambioRegistrosPorPaginaInformacionLaboral
    );

    btnNuevaInformacionLaboral?.addEventListener(
        'click',
        abrirVistaNuevaInformacionLaboral
    );

    btnVolverListaInformacionLaboral?.addEventListener(
        'click',
        cerrarVistaFormularioInformacionLaboral
    );

    btnCancelarInformacionLaboral?.addEventListener(
        'click',
        cerrarVistaFormularioInformacionLaboral
    );

    informacionLaboralDepartamento?.addEventListener(
        'change',
        cargarProvincias
    );

    informacionLaboralProvincia?.addEventListener(
        'change',
        cargarDistritos
    );

    informacionLaboralDistrito?.addEventListener(
        'change',
        actualizarUbigeoSeleccionado
    );

    informacionLaboralCentro?.addEventListener(
        'change',
        actualizarRucDesdeCentroLaboral
    );

    formInformacionLaboral?.addEventListener(
        'submit',
        guardarInformacionLaboral
    );

    btnCerrarModalEliminarInformacionLaboral?.addEventListener(
        'click',
        cerrarModalEliminarInformacionLaboral
    );

    btnCancelarEliminarInformacionLaboral?.addEventListener(
        'click',
        cerrarModalEliminarInformacionLaboral
    );

    btnConfirmarEliminarInformacionLaboral?.addEventListener(
        'click',
        ejecutarEliminacion
    );

    modalEliminarInformacionLaboral?.addEventListener(
        'click',
        controlarClickModalEliminar
    );

    document.addEventListener(
        'click',
        controlarClickDocumento
    );

    document.addEventListener(
        'keydown',
        controlarTeclado
    );

    window.addEventListener(
        'resize',
        cerrarMenusAcciones
    );
}

function normalizarTexto(valor) {
    return String(valor ?? '')
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .trim()
        .toLowerCase();
}

/*
|--------------------------------------------------------------------------
| Vista 1: colegiados
|--------------------------------------------------------------------------
*/

async function cargarColegiados() {
    mostrarEstadoCargaColegiados();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar_colegiados`, {
            headers: {Accept: 'application/json'},
            credentials: 'same-origin'
        });

        const resultado = await leerRespuestaJson(respuesta);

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
| Paginación de colegiados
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

    document.querySelector('.maintenance-list-card')?.scrollIntoView({behavior: 'smooth', block: 'start'});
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
                        <button type="button" class="row-actions-button" data-action-col="ver-informacion-laboral" data-col-id="${item.col_id}" title="Ver información laboral" aria-label="Ver información laboral de ${nombre}">
                            <i class="fa-solid fa-briefcase" aria-hidden="true"></i>
                            <span>${item.total_informacion_laboral}</span>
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
        return Array.from({length: totalPaginas}, (_, indice) => indice + 1);
    }

    if (paginaActual <= 3) {
        return [1, 2, 3, '...', totalPaginas];
    }

    if (paginaActual >= totalPaginas - 2) {
        return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    }

    return [1, '...', paginaActual, '...', totalPaginas];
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

async function verInformacionLaboralDeColegiado(colId) {
    const colegiado = listadoColegiados.find((item) => Number(item.col_id) === Number(colId));

    if (!colegiado) {
        console.error('No se encontró el colegiado seleccionado.');
        return;
    }

    colegiadoActual = colegiado;
    paginaActualInformacionLaboral = 1;

    if (tituloColegiadoSeleccionado) {
        tituloColegiadoSeleccionado.innerHTML = `<i class="fa-solid fa-briefcase" aria-hidden="true"></i> ${escaparHtml(colegiado.nombre_colegiado)}`;
    }

    if (subtituloColegiadoSeleccionado) {
        subtituloColegiadoSeleccionado.textContent = `Nº de colegiatura: ${colegiado.num_colegiatura}`;
    }

    vistaColegiados.hidden = true;
    vistaInformacionLaboralColegiado.hidden = false;

    await cargarInformacionLaboralDelColegiado(colId);
}

function volverAColegiados() {
    colegiadoActual = null;
    vistaInformacionLaboralColegiado.hidden = true;
    vistaColegiados.hidden = false;
    cargarColegiados();
}

/*
|--------------------------------------------------------------------------
| Vista 2: información laboral del colegiado
|--------------------------------------------------------------------------
*/

async function cargarInformacionLaboralDelColegiado(colId) {
    const idSolicitud = ++solicitudInformacionLaboralActual;

    mostrarEstadoCarga();

    try {
        const respuesta = await fetch(
            `${API_URL}?action=listar_por_colegiado&col_id=${colId}`,
            {
                headers: {Accept: 'application/json'},
                credentials: 'same-origin'
            }
        );

        const resultado = await leerRespuestaJson(respuesta);

        if (idSolicitud !== solicitudInformacionLaboralActual) {
            // Llegó una respuesta de una vista/colegiado que ya no está
            // activo (el usuario cambió de colegiado mientras cargaba).
            return;
        }

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(
                resultado.msg
                || 'No se pudo cargar la información laboral.'
            );
        }

        informacionesLaborales = Array.isArray(resultado.data)
            ? resultado.data
            : [];

        renderizarPaginaInformacionLaboral();
    } catch (error) {
        if (idSolicitud !== solicitudInformacionLaboralActual) {
            return;
        }

        console.error(
            'Error al cargar la información laboral:',
            error
        );

        mostrarEstadoError(
            error.message
            || 'No se pudo cargar la información laboral.'
        );
    }
}

/*
|--------------------------------------------------------------------------
| Consultar catálogos
|--------------------------------------------------------------------------
*/

async function cargarCatalogos() {
    try {
        const endpoint = `${API_URL}?action=catalogos`;

        const respuesta = await fetch(endpoint, {
            method: 'GET',
            headers: {
                Accept: 'application/json'
            },
            credentials: 'same-origin'
        });

        const resultado = await leerRespuestaJson(respuesta);

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(
                resultado.msg
                || 'No se pudieron cargar los catálogos.'
            );
        }

        ubigeos = Array.isArray(resultado.data?.ubigeos)
            ? resultado.data.ubigeos
            : [];

        centrosLaborales = Array.isArray(resultado.data?.centrosLaborales)
            ? resultado.data.centrosLaborales
            : [];

        catalogosCargados = true;

        llenarSelectorDepartamentos();
        llenarSelectorCentrosLaborales();
    } catch (error) {
        console.error(
            'Error al cargar los catálogos:',
            error
        );

        mostrarMensajeFormulario(
            error.message
            || 'No se pudieron cargar los catálogos.'
        );
    }
}

/*
|--------------------------------------------------------------------------
| Paginación de información laboral (mismo motor que las de colegiados)
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaInformacionLaboral(evento) {
    const valor = String(
        evento?.target?.value
        ?? registrosPorPaginaInformacionLaboralSelect?.value
        ?? 'todos'
    );

    registrosPorPaginaInformacionLaboral =
        valor === 'todos'
            ? 'todos'
            : Number(valor);

    if (registrosPorPaginaInformacionLaboralSelect) {
        registrosPorPaginaInformacionLaboralSelect.value = valor;
    }

    if (registrosPorPaginaInformacionLaboralInferiorSelect) {
        registrosPorPaginaInformacionLaboralInferiorSelect.value = valor;
    }

    paginaActualInformacionLaboral = 1;

    renderizarPaginaInformacionLaboral();
}

function renderizarPaginaInformacionLaboral() {
    const totalResultados = informacionesLaborales.length;
    const totalPaginas = obtenerTotalPaginasInformacionLaboral();

    if (paginaActualInformacionLaboral > totalPaginas) {
        paginaActualInformacionLaboral = Math.max(totalPaginas, 1);
    }

    let registrosPagina = informacionesLaborales;

    if (registrosPorPaginaInformacionLaboral !== 'todos') {
        const limite = Number(registrosPorPaginaInformacionLaboral);
        const inicio = (paginaActualInformacionLaboral - 1) * limite;

        registrosPagina = informacionesLaborales.slice(
            inicio,
            inicio + limite
        );
    }

    renderizarInformacionLaboral(registrosPagina);

    actualizarContadores(totalResultados);

    renderizarPaginacionInformacionLaboral(totalPaginas);
}

function obtenerTotalPaginasInformacionLaboral() {
    if (registrosPorPaginaInformacionLaboral === 'todos') {
        return 1;
    }

    const limite = Number(registrosPorPaginaInformacionLaboral);

    if (limite <= 0) {
        return 1;
    }

    return Math.max(
        1,
        Math.ceil(informacionesLaborales.length / limite)
    );
}

function cambiarPaginaInformacionLaboral(pagina) {
    const totalPaginas = obtenerTotalPaginasInformacionLaboral();

    if (
        pagina < 1
        || pagina > totalPaginas
        || pagina === paginaActualInformacionLaboral
    ) {
        return;
    }

    paginaActualInformacionLaboral = pagina;

    renderizarPaginaInformacionLaboral();

    document
        .querySelector('.maintenance-list-card')
        ?.scrollIntoView({behavior: 'smooth', block: 'start'});
}

function renderizarPaginacionInformacionLaboral(totalPaginas) {
    const contenedorSuperior = document.getElementById(
        'paginacionInformacionLaboralSuperior'
    );

    const contenedorInferior = document.getElementById(
        'paginacionInformacionLaboralInferior'
    );

    const html = crearControlesPaginacion(
        totalPaginas,
        paginaActualInformacionLaboral,
        'il'
    );

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) {
            return;
        }

        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function controlarClickPaginacionInformacionLaboral(evento) {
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

    if (grupo === 'il') {
        cambiarPaginaInformacionLaboral(pagina);
    }
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function renderizarInformacionLaboral(registros) {
    if (!tablaInformacionLaboralBody) {
        return;
    }

    if (registros.length === 0) {
        tablaInformacionLaboralBody.innerHTML = `
            <tr>
                <td
                    colspan="6"
                    class="maintenance-table-empty"
                >
                    <i
                        class="fa-regular fa-folder-open"
                        aria-hidden="true"
                    ></i>
                    <span>
                        Este colegiado no tiene información laboral registrada.
                    </span>
                </td>
            </tr>
        `;

        return;
    }

    tablaInformacionLaboralBody.innerHTML = registros
        .map(crearFilaInformacionLaboral)
        .join('');
}

function crearFilaInformacionLaboral(registro) {
    const id = Number(registro.id);

    const centroLaboral = escaparHtml(
        registro.centro_laboral || '-'
    );

    const cargo = escaparHtml(
        registro.cargo || '-'
    );

    const ubicacion = escaparHtml(
        registro.ubicacion || '-'
    );

    const telefono = escaparHtml(
        registro.telefono || '-'
    );

    const esActual =
        Number(registro.es_actual) === 1;

    const claseActual = esActual
        ? 'status-badge--active'
        : 'status-badge--inactive';

    const textoActual = esActual
        ? 'Sí'
        : 'No';

    return `
        <tr>
            <td class="category-name">
                ${centroLaboral}
            </td>

            <td>
                ${cargo}
            </td>

            <td>
                ${ubicacion}
            </td>

            <td>
                ${telefono}
            </td>

            <td>
                <span
                    class="status-badge ${claseActual}"
                >
                    ${textoActual}
                </span>
            </td>

            <td class="column-actions">
                <div class="row-actions row-actions--inline">

                    <button
                        type="button"
                        class="row-actions-button"
                        data-action="editar"
                        data-id="${id}"
                        title="Editar información laboral"
                        aria-label="Editar información laboral"
                    >
                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                    </button>

                    <button
                        type="button"
                        class="row-actions-button row-actions-button--danger"
                        data-action="eliminar"
                        data-id="${id}"
                        title="Eliminar información laboral"
                        aria-label="Eliminar información laboral"
                    >
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    </button>

                </div>
            </td>
        </tr>
    `;
}

/*
|--------------------------------------------------------------------------
| Selector de centro laboral (catálogo CENTRO_LABORAL)
|--------------------------------------------------------------------------
*/

function llenarSelectorCentrosLaborales() {
    if (!informacionLaboralCentro) {
        return;
    }

    const opciones = centrosLaborales.map((centro) => `
        <option value="${escaparHtml(centro.id)}">
            ${escaparHtml(centro.nombre)}
        </option>
    `);

    informacionLaboralCentro.innerHTML = `
        <option value="">
            Selecciona un centro laboral...
        </option>
        ${opciones.join('')}
    `;
}

/*
 * El RUC ya no se digita en este formulario: pertenece al centro
 * laboral (CENTRO_LABORAL.cl_ruc, mantenido en su propia página) y
 * aquí solo se refleja, de ahí el input[readonly] en el PHP.
 */
function actualizarRucDesdeCentroLaboral() {
    if (!informacionLaboralRuc) {
        return;
    }

    const centro = centrosLaborales.find(
        (item) => Number(item.id) === Number(informacionLaboralCentro?.value ?? 0)
    );

    informacionLaboralRuc.value = centro?.ruc ?? '';
}

/*
|--------------------------------------------------------------------------
| Selectores de ubigeo
|--------------------------------------------------------------------------
*/

function llenarSelectorDepartamentos() {
    if (!informacionLaboralDepartamento) {
        return;
    }

    const departamentos = obtenerValoresUnicos(
        ubigeos.map((ubigeo) => ubigeo.departamento)
    );

    informacionLaboralDepartamento.innerHTML = `
        <option value="">
            Selecciona un departamento
        </option>
        ${departamentos.map((departamento) => `
            <option value="${escaparHtml(departamento)}">
                ${escaparHtml(departamento)}
            </option>
        `).join('')}
    `;

    reiniciarSelectorProvincia();
    reiniciarSelectorDistrito();
}

function cargarProvincias() {
    const departamento = String(
        informacionLaboralDepartamento?.value ?? ''
    );

    reiniciarSelectorProvincia();
    reiniciarSelectorDistrito();
    limpiarUbigeoSeleccionado();

    if (departamento === '' || !informacionLaboralProvincia) {
        return;
    }

    const provincias = obtenerValoresUnicos(
        ubigeos
            .filter(
                (ubigeo) =>
                    ubigeo.departamento === departamento
            )
            .map((ubigeo) => ubigeo.provincia)
    );

    informacionLaboralProvincia.innerHTML = `
        <option value="">
            Selecciona una provincia
        </option>
        ${provincias.map((provincia) => `
            <option value="${escaparHtml(provincia)}">
                ${escaparHtml(provincia)}
            </option>
        `).join('')}
    `;

    informacionLaboralProvincia.disabled = false;
}

function cargarDistritos() {
    const departamento = String(
        informacionLaboralDepartamento?.value ?? ''
    );

    const provincia = String(
        informacionLaboralProvincia?.value ?? ''
    );

    reiniciarSelectorDistrito();
    limpiarUbigeoSeleccionado();

    if (
        departamento === ''
        || provincia === ''
        || !informacionLaboralDistrito
    ) {
        return;
    }

    const distritos = ubigeos.filter(
        (ubigeo) =>
            ubigeo.departamento === departamento
            && ubigeo.provincia === provincia
    );

    informacionLaboralDistrito.innerHTML = `
        <option value="">
            Selecciona un distrito
        </option>
        ${distritos.map((ubigeo) => `
            <option value="${escaparHtml(ubigeo.id)}">
                ${escaparHtml(ubigeo.distrito)}
            </option>
        `).join('')}
    `;

    informacionLaboralDistrito.disabled = false;
}

function actualizarUbigeoSeleccionado() {
    if (!informacionLaboralUbigeoId) {
        return;
    }

    informacionLaboralUbigeoId.value = String(
        informacionLaboralDistrito?.value ?? ''
    );
}

function reiniciarSelectorProvincia() {
    if (!informacionLaboralProvincia) {
        return;
    }

    informacionLaboralProvincia.innerHTML = `
        <option value="">
            Selecciona una provincia
        </option>
    `;

    informacionLaboralProvincia.disabled = true;
}

function reiniciarSelectorDistrito() {
    if (!informacionLaboralDistrito) {
        return;
    }

    informacionLaboralDistrito.innerHTML = `
        <option value="">
            Selecciona un distrito
        </option>
    `;

    informacionLaboralDistrito.disabled = true;
}

function limpiarUbigeoSeleccionado() {
    if (informacionLaboralUbigeoId) {
        informacionLaboralUbigeoId.value = '';
    }
}

/*
|--------------------------------------------------------------------------
| Vista de formulario (crear/editar) a pantalla completa
|--------------------------------------------------------------------------
*/

function abrirVistaNuevaInformacionLaboral() {
    if (
        !vistaFormularioInformacionLaboral
        || !formInformacionLaboral
        || !colegiadoActual
    ) {
        return;
    }

    formInformacionLaboral.reset();

    if (modoFormularioInformacionLaboral) {
        modoFormularioInformacionLaboral.value = 'crear';
    }

    if (informacionLaboralId) {
        informacionLaboralId.value = '';
    }

    if (informacionLaboralColId) {
        informacionLaboralColId.value = String(colegiadoActual.col_id);
    }

    limpiarUbigeoSeleccionado();
    reiniciarSelectorProvincia();
    reiniciarSelectorDistrito();
    limpiarMensajeFormulario();

    if (tituloVistaFormularioInformacionLaboral) {
        tituloVistaFormularioInformacionLaboral.textContent =
            'Nuevo registro laboral';
    }

    if (descripcionModalInformacionLaboral) {
        descripcionModalInformacionLaboral.textContent =
            'Completa los datos del centro laboral.';
    }

    cambiarEstadoBotonGuardar(false);

    mostrarVistaFormularioInformacionLaboral();
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarInformacionLaboral) {
        return;
    }

    btnGuardarInformacionLaboral.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título de
    // la vista, así que el botón no repite el nombre del registro laboral.
    const texto = guardando ? 'Guardando...' : 'Aceptar';
    if (textoBtnGuardarInformacionLaboral) {
        textoBtnGuardarInformacionLaboral.textContent = texto;
    }
    btnGuardarInformacionLaboral.setAttribute('title', texto);
    if (iconoBtnGuardarInformacionLaboral) {
        iconoBtnGuardarInformacionLaboral.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

function mostrarVistaFormularioInformacionLaboral() {
    if (!vistaInformacionLaboralColegiado || !vistaFormularioInformacionLaboral) {
        return;
    }

    vistaInformacionLaboralColegiado.hidden = true;
    vistaFormularioInformacionLaboral.hidden = false;
    window.scrollTo({top: 0, behavior: 'smooth'});

    window.setTimeout(() => {
        informacionLaboralCentro?.focus();
    }, 0);
}

function abrirVistaEditarInformacionLaboral(registro) {
    abrirVistaNuevaInformacionLaboral();

    if (modoFormularioInformacionLaboral) {
        modoFormularioInformacionLaboral.value = 'editar';
    }

    if (informacionLaboralId) {
        informacionLaboralId.value = registro.id ?? '';
    }

    if (informacionLaboralColId) {
        informacionLaboralColId.value =
            String(registro.col_id ?? colegiadoActual?.col_id ?? '');
    }

    if (informacionLaboralCentro) {
        informacionLaboralCentro.value =
            String(registro.cl_id ?? '');
    }

    // El RUC se refleja del centro laboral elegido, no del valor
    // guardado en el registro (ver actualizarRucDesdeCentroLaboral).
    actualizarRucDesdeCentroLaboral();

    if (informacionLaboralCargo) {
        informacionLaboralCargo.value =
            registro.cargo ?? '';
    }

    if (informacionLaboralFechaInicio) {
        informacionLaboralFechaInicio.value =
            registro.fecha_inicio ?? '';
    }

    if (informacionLaboralFechaFin) {
        informacionLaboralFechaFin.value =
            registro.fecha_fin ?? '';
    }

    if (informacionLaboralTelefono) {
        informacionLaboralTelefono.value =
            registro.telefono ?? '';
    }

    if (informacionLaboralCorreo) {
        informacionLaboralCorreo.value =
            registro.correo ?? '';
    }

    if (informacionLaboralActual) {
        informacionLaboralActual.checked =
            Number(registro.es_actual) === 1;
    }

    seleccionarUbigeoRegistro(registro);

    if (tituloVistaFormularioInformacionLaboral) {
        tituloVistaFormularioInformacionLaboral.textContent =
            'Editar información laboral';
    }

    if (descripcionModalInformacionLaboral) {
        descripcionModalInformacionLaboral.textContent =
            'Actualiza los datos del centro laboral seleccionado.';
    }

    cambiarEstadoBotonGuardar(false);
}

function seleccionarUbigeoRegistro(registro) {
    if (!registro.ubigeo_id) {
        return;
    }

    if (informacionLaboralDepartamento) {
        informacionLaboralDepartamento.value =
            registro.departamento ?? '';
    }

    cargarProvincias();

    if (informacionLaboralProvincia) {
        informacionLaboralProvincia.value =
            registro.provincia ?? '';
    }

    cargarDistritos();

    if (informacionLaboralDistrito) {
        informacionLaboralDistrito.value =
            registro.ubigeo_id ?? '';
    }

    actualizarUbigeoSeleccionado();
}

function cerrarVistaFormularioInformacionLaboral() {
    if (!vistaInformacionLaboralColegiado || !vistaFormularioInformacionLaboral) {
        return;
    }

    vistaFormularioInformacionLaboral.hidden = true;
    vistaInformacionLaboralColegiado.hidden = false;

    limpiarMensajeFormulario();

    btnNuevaInformacionLaboral?.focus();
}

/*
|--------------------------------------------------------------------------
| Guardar (crear/editar)
|--------------------------------------------------------------------------
*/

async function guardarInformacionLaboral(evento) {
    evento.preventDefault();
    limpiarMensajeFormulario();

    const datos = obtenerDatosFormulario();

    const errores = validarFormulario(datos);

    if (errores.length > 0) {
        mostrarMensajeFormulario(errores[0]);
        return;
    }

    const modo = String(
        modoFormularioInformacionLaboral?.value ?? 'crear'
    );

    const action = modo === 'editar'
        ? 'actualizar'
        : 'crear';

    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${API_URL}?action=${action}`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify(datos)
        });

        const resultado = await leerRespuestaJson(respuesta);

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApi(resultado.errors ?? {});

            throw new Error(
                resultado.msg
                || 'No se pudo guardar la información laboral.'
            );
        }

        cerrarVistaFormularioInformacionLaboral();

        if (colegiadoActual) {
            await cargarInformacionLaboralDelColegiado(colegiadoActual.col_id);
        }
    } catch (error) {
        console.error(
            'Error al guardar información laboral:',
            error
        );

        mostrarMensajeFormulario(
            error.message
            || 'No se pudo guardar la información laboral.'
        );
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function obtenerDatosFormulario() {
    return {
        il_id: Number(
            informacionLaboralId?.value ?? 0
        ),
        col_id: Number(
            informacionLaboralColId?.value ?? 0
        ),
        cl_id: Number(
            informacionLaboralCentro?.value ?? 0
        ),
        il_ruc: String(
            informacionLaboralRuc?.value ?? ''
        ).trim(),
        il_cargo: String(
            informacionLaboralCargo?.value ?? ''
        ).replace(/\s+/g, ' ').trim(),
        il_fecha_inicio: String(
            informacionLaboralFechaInicio?.value ?? ''
        ),
        il_fecha_fin: String(
            informacionLaboralFechaFin?.value ?? ''
        ),
        ubigeo_id: String(
            informacionLaboralUbigeoId?.value ?? ''
        ),
        il_telefono: String(
            informacionLaboralTelefono?.value ?? ''
        ).trim(),
        il_correo_corporativo: String(
            informacionLaboralCorreo?.value ?? ''
        ).trim(),
        il_centro_laboral_actual:
            Boolean(informacionLaboralActual?.checked)
    };
}

function validarFormulario(datos) {
    const errores = [];

    if (datos.col_id <= 0) {
        errores.push('No se pudo identificar al colegiado.');
    }

    if (datos.cl_id <= 0) {
        errores.push(
            'Selecciona un centro laboral.'
        );
    }

    if (
        datos.il_ruc !== ''
        && !/^\d{11}$/.test(datos.il_ruc)
    ) {
        errores.push(
            'El RUC debe contener exactamente 11 dígitos.'
        );
    }

    if (
        datos.il_correo_corporativo !== ''
        && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(
            datos.il_correo_corporativo
        )
    ) {
        errores.push(
            'Ingresa un correo corporativo válido.'
        );
    }

    if (
        datos.il_fecha_inicio !== ''
        && datos.il_fecha_fin !== ''
        && datos.il_fecha_fin < datos.il_fecha_inicio
    ) {
        errores.push(
            'La fecha de fin no puede ser anterior '
            + 'a la fecha de inicio.'
        );
    }

    return errores;
}

function mostrarErroresApi(errors) {
    const mensajes = Object.values(errors ?? {});

    if (mensajes.length > 0) {
        mostrarMensajeFormulario(
            String(mensajes[0])
        );
    }
}

/*
|--------------------------------------------------------------------------
| Acciones de tabla
|--------------------------------------------------------------------------
*/

function controlarClickDocumento(evento) {
    const elementoAccionCol = evento.target.closest('[data-action-col]');

    if (elementoAccionCol) {
        const accion = elementoAccionCol.dataset.actionCol;
        const colId = Number(elementoAccionCol.dataset.colId);

        if (accion === 'ver-informacion-laboral') {
            verInformacionLaboralDeColegiado(colId);
        }

        return;
    }

    const elemento = evento.target.closest(
        '[data-action]'
    );

    if (!elemento) {
        cerrarMenusAcciones();
        return;
    }

    const accion = elemento.dataset.action;
    const id = Number(elemento.dataset.id);

    if (accion === 'abrir-menu') {
        evento.stopPropagation();
        alternarMenuAcciones(id, elemento);
        return;
    }

    const registro = obtenerInformacionLaboralPorId(id);

    if (!registro) {
        return;
    }

    cerrarMenusAcciones();

    if (accion === 'editar') {
        abrirVistaEditarInformacionLaboral(registro);
        return;
    }

    if (accion === 'eliminar') {
        abrirModalEliminarInformacionLaboral(registro);
    }
}

function alternarMenuAcciones(id, boton) {
    const menu = document.querySelector(
        `[data-menu-id="${id}"]`
    );

    if (!menu) {
        return;
    }

    const estabaAbierto = menu.classList.contains(
        'is-open'
    );

    cerrarMenusAcciones();

    if (estabaAbierto) {
        return;
    }

    menu.classList.add('is-open');
    menu.setAttribute('aria-hidden', 'false');
    boton.setAttribute('aria-expanded', 'true');
}

function cerrarMenusAcciones() {
    document
        .querySelectorAll('.row-actions-menu.is-open')
        .forEach((menu) => {
            menu.classList.remove('is-open');
            menu.setAttribute('aria-hidden', 'true');
        });

    document
        .querySelectorAll(
            '.row-actions-button[aria-expanded="true"]'
        )
        .forEach((boton) => {
            boton.setAttribute('aria-expanded', 'false');
        });
}

/*
|--------------------------------------------------------------------------
| Modal de eliminación
|--------------------------------------------------------------------------
*/

function abrirModalEliminarInformacionLaboral(registro) {
    if (!modalEliminarInformacionLaboral) {
        return;
    }

    if (informacionLaboralEliminarId) {
        informacionLaboralEliminarId.value =
            String(registro.id);
    }

    if (descripcionModalEliminarInformacionLaboral) {
        descripcionModalEliminarInformacionLaboral.textContent =
            '¿Deseas eliminar el registro laboral de '
            + `"${registro.centro_laboral}"?`;
    }

    limpiarMensajeEliminarInformacionLaboral();

    modalEliminarInformacionLaboral.hidden = false;

    document.body.classList.add(
        'maintenance-modal-open'
    );
}

function cerrarModalEliminarInformacionLaboral() {
    if (!modalEliminarInformacionLaboral) {
        return;
    }

    modalEliminarInformacionLaboral.hidden = true;

    limpiarMensajeEliminarInformacionLaboral();

    if (informacionLaboralEliminarId) {
        informacionLaboralEliminarId.value = '';
    }

    document.body.classList.remove(
        'maintenance-modal-open'
    );
}

function mostrarMensajeEliminarInformacionLaboral(mensaje) {
    if (!mensajeEliminarInformacionLaboral) {
        return;
    }

    mensajeEliminarInformacionLaboral.textContent = mensaje;
    mensajeEliminarInformacionLaboral.hidden = false;
}

function limpiarMensajeEliminarInformacionLaboral() {
    if (!mensajeEliminarInformacionLaboral) {
        return;
    }

    mensajeEliminarInformacionLaboral.textContent = '';
    mensajeEliminarInformacionLaboral.hidden = true;
}

function controlarClickModalEliminar(evento) {
    const fondo = evento.target.closest(
        '[data-close-modal="eliminar-informacion-laboral"]'
    );

    if (fondo) {
        cerrarModalEliminarInformacionLaboral();
    }
}

async function ejecutarEliminacion() {
    const id = Number(
        informacionLaboralEliminarId?.value ?? 0
    );

    if (id <= 0) {
        mostrarMensajeEliminarInformacionLaboral(
            'No se pudo identificar el registro.'
        );

        return;
    }

    limpiarMensajeEliminarInformacionLaboral();

    btnConfirmarEliminarInformacionLaboral?.setAttribute(
        'disabled',
        'disabled'
    );

    try {
        const endpoint = `${API_URL}?action=eliminar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                il_id: id
            })
        });

        const resultado = await leerRespuestaJson(respuesta);

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(
                resultado.msg
                || 'No se pudo eliminar el registro.'
            );
        }

        cerrarModalEliminarInformacionLaboral();

        if (colegiadoActual) {
            await cargarInformacionLaboralDelColegiado(colegiadoActual.col_id);
        }
    } catch (error) {
        console.error(
            'Error al eliminar información laboral:',
            error
        );

        mostrarMensajeEliminarInformacionLaboral(
            error.message
            || 'No se pudo eliminar el registro.'
        );

    } finally {
        btnConfirmarEliminarInformacionLaboral
            ?.removeAttribute('disabled');
    }
}

/*
|--------------------------------------------------------------------------
| Teclado
|--------------------------------------------------------------------------
*/

function controlarTeclado(evento) {
    if (evento.key !== 'Escape') {
        return;
    }

    if (
        modalEliminarInformacionLaboral
        && !modalEliminarInformacionLaboral.hidden
    ) {
        cerrarModalEliminarInformacionLaboral();
        return;
    }

    cerrarMenusAcciones();
}

/*
|--------------------------------------------------------------------------
| Contadores y estados visuales
|--------------------------------------------------------------------------
*/

function actualizarContadores(cantidadTotal) {
    if (totalInformacionLaboral) {
        totalInformacionLaboral.textContent =
            cantidadTotal === 1
                ? 'Se encontró 1 registro laboral.'
                : `Se encontraron ${cantidadTotal} registros laborales.`;
    }

    if (!resumenInformacionLaboral) {
        return;
    }

    if (cantidadTotal === 0) {
        resumenInformacionLaboral.textContent =
            'Mostrando 0 de 0 registros';

        return;
    }

    if (registrosPorPaginaInformacionLaboral === 'todos') {
        resumenInformacionLaboral.textContent =
            `Mostrando 1 a ${cantidadTotal} `
            + `de ${cantidadTotal} registros`;

        return;
    }

    const limite = Number(registrosPorPaginaInformacionLaboral);
    const inicio = (paginaActualInformacionLaboral - 1) * limite + 1;
    const fin = Math.min(
        paginaActualInformacionLaboral * limite,
        cantidadTotal
    );

    resumenInformacionLaboral.textContent =
        `Mostrando ${inicio} a ${fin} `
        + `de ${cantidadTotal} registros`;
}

function mostrarEstadoCarga() {
    if (tablaInformacionLaboralBody) {
        tablaInformacionLaboralBody.innerHTML = `
            <tr>
                <td
                    colspan="6"
                    class="maintenance-table-empty"
                >
                    <i
                        class="fa-solid fa-spinner fa-spin"
                        aria-hidden="true"
                    ></i>

                    <span>
                        Cargando información laboral...
                    </span>
                </td>
            </tr>
        `;
    }

    if (totalInformacionLaboral) {
        totalInformacionLaboral.textContent = 'Consultando información laboral...';
    }

    if (resumenInformacionLaboral) {
        resumenInformacionLaboral.textContent = 'Cargando registros...';
    }
}

function mostrarEstadoError(mensaje) {
    if (tablaInformacionLaboralBody) {
        tablaInformacionLaboralBody.innerHTML = `
            <tr>
                <td
                    colspan="6"
                    class="maintenance-table-empty"
                >
                    <i
                        class="fa-solid fa-triangle-exclamation"
                        aria-hidden="true"
                    ></i>

                    <span>
                        ${escaparHtml(mensaje)}
                    </span>
                </td>
            </tr>
        `;
    }

    if (totalInformacionLaboral) {
        totalInformacionLaboral.textContent =
            'No se pudo consultar la información laboral.';
    }

    if (resumenInformacionLaboral) {
        resumenInformacionLaboral.textContent =
            'No hay información disponible.';
    }
}

/*
|--------------------------------------------------------------------------
| Mensajes del formulario
|--------------------------------------------------------------------------
*/

function mostrarMensajeFormulario(mensaje) {
    if (!mensajeFormularioInformacionLaboral) {
        return;
    }

    mensajeFormularioInformacionLaboral.textContent = mensaje;
    mensajeFormularioInformacionLaboral.hidden = false;
}

function limpiarMensajeFormulario() {
    if (!mensajeFormularioInformacionLaboral) {
        return;
    }

    mensajeFormularioInformacionLaboral.textContent = '';
    mensajeFormularioInformacionLaboral.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/

function obtenerInformacionLaboralPorId(id) {
    return informacionesLaborales.find(
        (registro) =>
            Number(registro.id) === Number(id)
    ) ?? null;
}

function obtenerValoresUnicos(valores) {
    return [...new Set(
        valores
            .map((valor) => String(valor ?? '').trim())
            .filter((valor) => valor !== '')
    )].sort(
        (a, b) => a.localeCompare(
            b,
            'es',
            {
                sensitivity: 'base'
            }
        )
    );
}

async function leerRespuestaJson(respuesta) {
    const texto = await respuesta.text();

    try {
        return JSON.parse(texto);
    } catch {
        throw new Error(
            'El servidor devolvió una respuesta no válida.'
        );
    }
}
})();
