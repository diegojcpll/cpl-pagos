'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/colegiatura/colegiatura/requisitos/establecer_requisitos`;

let listadoColegiados = [];
let filtradosColegiados = [];
let paginaActualCol = 1;
let registrosPorPaginaCol = 5;
let totalRequisitosActivos = 0;

let colegiadoActual = null;
let listadoRequisitos = [];

/*
 * Contador de secuencia: evita que una respuesta que llega tarde (tras
 * cambiar de colegiado antes de que resuelva la petición anterior)
 * sobrescriba la vista con datos de otro colegiado.
 */
let solicitudRequisitosActual = 0;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz — vista de colegiados
|--------------------------------------------------------------------------
*/

const vistaColegiados = document.getElementById('vistaColegiados');
const vistaRequisitosColegiado = document.getElementById('vistaRequisitosColegiado');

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
const tablaDetalleRequisitosBody = document.getElementById('tablaDetalleRequisitosBody');
const totalDetalleRequisitos = document.getElementById('totalDetalleRequisitos');
const mensajeDetalleRequisitos = document.getElementById('mensajeDetalleRequisitos');

const PUEDE_EDITAR = Boolean(window.establecerRequisitosPermissions?.canEdit);

const btnCumplioRequisitos = document.getElementById('btnCumplioRequisitos');
const modalCumplioRequisitos = document.getElementById('modalCumplioRequisitos');
const descripcionModalCumplioRequisitos = document.getElementById('descripcionModalCumplioRequisitos');
const mensajeModalCumplioRequisitos = document.getElementById('mensajeModalCumplioRequisitos');
const btnConfirmarCumplioRequisitos = document.getElementById('btnConfirmarCumplioRequisitos');
const textoBtnConfirmarCumplioRequisitos = document.getElementById('textoBtnConfirmarCumplioRequisitos');
let elementoConFocoAntesDelModalCumplio = null;

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarEstablecerRequisitos();

async function iniciarEstablecerRequisitos() {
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

    btnCumplioRequisitos?.addEventListener('click', abrirModalCumplioRequisitos);
    btnConfirmarCumplioRequisitos?.addEventListener('click', confirmarCumplioRequisitos);
    document.getElementById('btnCancelarCumplioRequisitos')?.addEventListener('click', cerrarModalCumplioRequisitos);
    document.getElementById('btnCerrarModalCumplioRequisitos')?.addEventListener('click', cerrarModalCumplioRequisitos);
    modalCumplioRequisitos?.querySelector('[data-close-modal]')?.addEventListener('click', cerrarModalCumplioRequisitos);

    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && modalCumplioRequisitos && !modalCumplioRequisitos.hidden) {
            cerrarModalCumplioRequisitos();
        }
    });

    document.addEventListener('click', (evento) => {
        const elementoAccionCol = evento.target.closest('[data-action-col]');

        if (elementoAccionCol && elementoAccionCol.dataset.actionCol === 'ver-requisitos') {
            verRequisitosDeColegiado(Number(elementoAccionCol.dataset.colId));
        }
    });

    document.addEventListener('change', (evento) => {
        const checkbox = evento.target.closest('[data-req-checkbox]');

        if (checkbox) {
            marcarRequisito(Number(checkbox.dataset.reqId), checkbox.checked, checkbox);
        }
    });

    document.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-pagination-page]');

        if (!boton || boton.disabled) {
            return;
        }

        cambiarPaginaCol(Number(boton.dataset.paginationPage));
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
        totalRequisitosActivos = Number(resultado.total_requisitos_activos ?? 0);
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
    const html = crearControlesPaginacion(totalPaginas, paginaActualCol);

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
            const totalItem = Number(item.total ?? totalRequisitosActivos);
            const completo = totalItem > 0 && item.cumplidos >= totalItem;
            const clasePildora = completo ? 'status-badge--active' : '';
            const claseEstado = completo ? 'status-badge--active' : 'status-badge--inactive';

            return `
                <tr>
                    <td class="column-id">${item.col_id}</td>
                    <td class="category-name">${nombre}</td>
                    <td>${numColegiatura}</td>
                    <td><span class="status-badge ${claseEstado}">${completo ? 'Cumplió' : 'No cumplió'}</span></td>
                    <td class="column-actions">
                        <button type="button" class="row-actions-button" data-action-col="ver-requisitos" data-col-id="${item.col_id}" title="Establecer requisitos" aria-label="Establecer requisitos de ${nombre}">
                            <span class="status-badge ${clasePildora}">${item.cumplidos} / ${totalItem}</span>
                        </button>
                    </td>
                </tr>
            `;
        })
        .join('');
}

/*
|--------------------------------------------------------------------------
| Paginación (numerada con elipsis, mismo motor que categorias.js)
|--------------------------------------------------------------------------
*/

function crearControlesPaginacion(totalPaginas, paginaActual) {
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
            aria-label="Página anterior"
            title="Página anterior"
            ${paginaActual <= 1 ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>

        ${botones}

        <button
            type="button"
            class="maintenance-pagination__button"
            data-pagination-page="${paginaActual + 1}"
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

async function verRequisitosDeColegiado(colId) {
    const colegiado = listadoColegiados.find((item) => Number(item.col_id) === Number(colId));

    if (!colegiado) {
        console.error('No se encontró el colegiado seleccionado.');
        return;
    }

    colegiadoActual = colegiado;

    if (tituloColegiadoSeleccionado) {
        tituloColegiadoSeleccionado.innerHTML = `<i class="fa-solid fa-square-check" aria-hidden="true"></i> ${escaparHtml(colegiado.nombre_colegiado)}`;
    }

    if (subtituloColegiadoSeleccionado) {
        subtituloColegiadoSeleccionado.textContent = `Nº de colegiatura: ${colegiado.num_colegiatura}`;
    }

    vistaColegiados.hidden = true;
    vistaRequisitosColegiado.hidden = false;

    await cargarRequisitosDelColegiado(colId);
}

function volverAColegiados() {
    colegiadoActual = null;
    vistaRequisitosColegiado.hidden = true;
    vistaColegiados.hidden = false;
    cargarColegiados();
}

/*
|--------------------------------------------------------------------------
| Vista 2: checklist de requisitos
|--------------------------------------------------------------------------
*/

async function cargarRequisitosDelColegiado(colId) {
    const idSolicitud = ++solicitudRequisitosActual;

    ocultarMensajeDetalle();
    mostrarEstadoCargaDetalle();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar_por_colegiado&col_id=${colId}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (idSolicitud !== solicitudRequisitosActual) {
            // Llegó una respuesta de un colegiado que ya no está activo
            // (el usuario cambió de colegiado mientras cargaba).
            return;
        }

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cargar el checklist.');
        }

        listadoRequisitos = Array.isArray(resultado.data) ? resultado.data : [];
        renderizarDetalleRequisitos();
    } catch (error) {
        if (idSolicitud !== solicitudRequisitosActual) {
            return;
        }

        console.error('Error al cargar requisitos:', error);
        mostrarEstadoErrorDetalle(error.message || 'No se pudo cargar el checklist.');
    }
}

function renderizarDetalleRequisitos() {
    const cumplidos = listadoRequisitos.filter((r) => r.cumplido).length;

    if (totalDetalleRequisitos) {
        totalDetalleRequisitos.textContent = `${cumplidos} de ${listadoRequisitos.length} requisitos presentados.`;
    }

    // Con todo presentado (o sin requisitos) no hay nada que confirmar.
    if (btnCumplioRequisitos) {
        btnCumplioRequisitos.disabled = listadoRequisitos.length === 0 || cumplidos === listadoRequisitos.length;
    }

    if (!tablaDetalleRequisitosBody) {
        return;
    }

    if (listadoRequisitos.length === 0) {
        tablaDetalleRequisitosBody.innerHTML = `
            <tr>
                <td colspan="4" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No hay requisitos activos en el catálogo.</span>
                </td>
            </tr>
        `;

        return;
    }

    tablaDetalleRequisitosBody.innerHTML = listadoRequisitos
        .map((item) => {
            const nombreApp = escaparHtml(item.req_nombre_app)
                + (item.req_inactivo ? ' <em>(inactivo)</em>' : '');

            return `
                <tr>
                    <td class="category-name">${nombreApp}</td>
                    <td>${escaparHtml(item.req_nombre_web)}</td>
                    <td>${escaparHtml(item.req_abreviatura)}</td>
                    <td class="column-actions">
                        <label class="maintenance-form__checkbox">
                            <input type="checkbox" data-req-checkbox data-req-id="${item.req_id}" ${item.cumplido ? 'checked' : ''} ${PUEDE_EDITAR ? '' : 'disabled'}>
                            <span class="status-badge ${item.cumplido ? 'status-badge--active' : 'status-badge--inactive'}">${item.cumplido ? 'Cumplido' : 'Pendiente'}</span>
                        </label>
                    </td>
                </tr>
            `;
        })
        .join('');
}

function mostrarEstadoCargaDetalle() {
    if (tablaDetalleRequisitosBody) {
        tablaDetalleRequisitosBody.innerHTML = `
            <tr>
                <td colspan="4" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando checklist...</span>
                </td>
            </tr>
        `;
    }

    if (totalDetalleRequisitos) {
        totalDetalleRequisitos.textContent = 'Consultando requisitos...';
    }
}

function mostrarEstadoErrorDetalle(mensaje) {
    if (tablaDetalleRequisitosBody) {
        tablaDetalleRequisitosBody.innerHTML = `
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
| Marcar un requisito (toggle instantáneo, sin modal de confirmación --
| es un checklist que se revisa ítem por ítem contra un expediente
| físico; pedir confirmación en cada clic sería más una molestia que
| una protección real, y la acción es trivialmente reversible con un
| segundo clic).
|--------------------------------------------------------------------------
*/

async function marcarRequisito(reqId, cumplido, checkbox) {
    if (!colegiadoActual) {
        return;
    }

    ocultarMensajeDetalle();
    checkbox.disabled = true;

    try {
        const respuesta = await fetch(`${API_URL}?action=establecer`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ col_id: colegiadoActual.col_id, req_id: reqId, cumplido })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo actualizar el requisito.');
        }

        const item = listadoRequisitos.find((r) => Number(r.req_id) === Number(reqId));

        if (item) {
            item.cumplido = cumplido;
        }

        renderizarDetalleRequisitos();

        // Refleja el nuevo avance en la vista de colegiados sin esperar
        // a que el usuario vuelva y la recargue por completo.
        const colegiadoEnLista = listadoColegiados.find((c) => Number(c.col_id) === Number(colegiadoActual.col_id));

        if (colegiadoEnLista) {
            colegiadoEnLista.cumplidos = listadoRequisitos.filter((r) => r.cumplido).length;
        }
    } catch (error) {
        console.error('Error al actualizar el requisito:', error);
        checkbox.checked = !cumplido;
        mostrarMensajeDetalle(error.message || 'No se pudo actualizar el requisito. Intenta nuevamente.');
    } finally {
        checkbox.disabled = false;
    }
}

/*
|--------------------------------------------------------------------------
| "Cumplió con los requisitos": marcar todo el checklist de una vez
|--------------------------------------------------------------------------
*/

function abrirModalCumplioRequisitos() {
    if (!PUEDE_EDITAR || !colegiadoActual || !modalCumplioRequisitos) {
        return;
    }

    const pendientes = listadoRequisitos.filter((r) => !r.cumplido && !r.req_inactivo).length;

    if (pendientes === 0) {
        return;
    }

    elementoConFocoAntesDelModalCumplio = document.activeElement;

    if (descripcionModalCumplioRequisitos) {
        descripcionModalCumplioRequisitos.textContent = pendientes === 1
            ? `¿Confirmas que ${colegiadoActual.nombre_colegiado} cumplió con el requisito que le faltaba?`
            : `¿Confirmas que ${colegiadoActual.nombre_colegiado} cumplió con los ${pendientes} requisitos que le faltan?`;
    }

    if (mensajeModalCumplioRequisitos) {
        mensajeModalCumplioRequisitos.textContent = '';
        mensajeModalCumplioRequisitos.hidden = true;
    }

    modalCumplioRequisitos.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    btnConfirmarCumplioRequisitos?.focus();
}

function cerrarModalCumplioRequisitos() {
    if (!modalCumplioRequisitos) {
        return;
    }

    modalCumplioRequisitos.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (elementoConFocoAntesDelModalCumplio instanceof HTMLElement) {
        elementoConFocoAntesDelModalCumplio.focus();
    }
}

async function confirmarCumplioRequisitos() {
    if (!PUEDE_EDITAR || !colegiadoActual || !btnConfirmarCumplioRequisitos) {
        return;
    }

    const colId = colegiadoActual.col_id;

    btnConfirmarCumplioRequisitos.disabled = true;

    if (textoBtnConfirmarCumplioRequisitos) {
        textoBtnConfirmarCumplioRequisitos.textContent = 'Guardando...';
    }

    try {
        const respuesta = await fetch(`${API_URL}?action=cumplir_todos`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ col_id: colId })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo completar la operación.');
        }

        cerrarModalCumplioRequisitos();

        // Se vuelve a leer el checklist real desde el servidor (fuente de verdad).
        await cargarRequisitosDelColegiado(colId);

        const colegiadoEnLista = listadoColegiados.find((c) => Number(c.col_id) === Number(colId));

        if (colegiadoEnLista) {
            colegiadoEnLista.cumplidos = listadoRequisitos.filter((r) => r.cumplido).length;
        }

        mostrarMensajeDetalle(resultado.msg || 'Requisitos marcados como cumplidos.', true);
    } catch (error) {
        console.error('Error al marcar los requisitos:', error);

        if (mensajeModalCumplioRequisitos) {
            mensajeModalCumplioRequisitos.textContent = error.message || 'No se pudo completar la operación. Intenta nuevamente.';
            mensajeModalCumplioRequisitos.hidden = false;
        }
    } finally {
        btnConfirmarCumplioRequisitos.disabled = false;

        if (textoBtnConfirmarCumplioRequisitos) {
            textoBtnConfirmarCumplioRequisitos.textContent = 'Sí, cumplió';
        }
    }
}

function mostrarMensajeDetalle(mensaje, exito = false) {
    if (!mensajeDetalleRequisitos) {
        return;
    }

    mensajeDetalleRequisitos.classList.toggle('maintenance-form-message--success', exito);
    mensajeDetalleRequisitos.textContent = mensaje;
    mensajeDetalleRequisitos.hidden = false;
}

function ocultarMensajeDetalle() {
    if (!mensajeDetalleRequisitos) {
        return;
    }

    mensajeDetalleRequisitos.textContent = '';
    mensajeDetalleRequisitos.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/
})();
