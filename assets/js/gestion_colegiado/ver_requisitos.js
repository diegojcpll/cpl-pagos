'use strict';

/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/gestion_colegiado/ver_requisitos.php`;

let listadoColegiados = [];
let filtradosColegiados = [];
let paginaActualCol = 1;
let registrosPorPaginaCol = 'todos';
let totalRequisitosActivos = 0;

/*
 * Contador de secuencia: evita que una respuesta que llega tarde (tras
 * abrir el detalle de otro colegiado antes de que resuelva la
 * petición anterior) sobrescriba el modal con datos de otro colegiado.
 */
let solicitudDetalleActual = 0;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaColegiadosBody = document.getElementById('tablaColegiadosBody');
const totalColegiados = document.getElementById('totalColegiados');
const resumenColegiados = document.getElementById('resumenColegiados');
const buscarColegiadoInput = document.getElementById('buscarColegiado');
const btnLimpiarFiltrosColegiado = document.getElementById('btnLimpiarFiltrosColegiado');

const registrosPorPaginaColegiadosSelect = document.getElementById('registrosPorPaginaColegiados');
const registrosPorPaginaColegiadosInferiorSelect = document.getElementById('registrosPorPaginaColegiadosInferior');

const modalDetalleRequisitos = document.getElementById('modalDetalleRequisitos');
const subtituloModalDetalleRequisitos = document.getElementById('subtituloModalDetalleRequisitos');
const totalModalDetalleRequisitos = document.getElementById('totalModalDetalleRequisitos');
const tablaModalDetalleRequisitosBody = document.getElementById('tablaModalDetalleRequisitosBody');
const mensajeModalDetalleRequisitos = document.getElementById('mensajeModalDetalleRequisitos');

let elementoConFocoAntesDelModal = null;

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarVerRequisitos();

async function iniciarVerRequisitos() {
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

    document.addEventListener('click', (evento) => {
        const elementoAccion = evento.target.closest('[data-action-col]');

        if (elementoAccion && elementoAccion.dataset.actionCol === 'ver-detalle') {
            abrirModalDetalle(Number(elementoAccion.dataset.colId));
            return;
        }

        const boton = evento.target.closest('[data-pagination-page]');

        if (boton && !boton.disabled) {
            cambiarPaginaCol(Number(boton.dataset.paginationPage));
        }
    });

    document.getElementById('btnCerrarModalDetalleRequisitos')?.addEventListener('click', cerrarModalDetalle);
    document.getElementById('btnCerrarDetalleRequisitos')?.addEventListener('click', cerrarModalDetalle);
    modalDetalleRequisitos?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="detalle-requisitos"]')) {
            cerrarModalDetalle();
        }
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && modalDetalleRequisitos && !modalDetalleRequisitos.hidden) {
            cerrarModalDetalle();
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
| Listado de colegiados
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
| Paginación (mismo motor que categorias.js)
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
            const completo = totalRequisitosActivos > 0 && item.cumplidos >= totalRequisitosActivos;
            const clasePildora = completo ? 'status-badge--active' : 'status-badge--inactive';

            return `
                <tr>
                    <td class="column-id"><strong>${numColegiatura}</strong></td>
                    <td class="category-name">${nombre}</td>
                    <td><span class="status-badge ${clasePildora}">${item.cumplidos} / ${totalRequisitosActivos}</span></td>
                    <td class="column-actions">
                        <button type="button" class="row-actions-button" data-action-col="ver-detalle" data-col-id="${item.col_id}" title="Ver requisitos" aria-label="Ver requisitos de ${nombre}">
                            <i class="fa-solid fa-eye" aria-hidden="true"></i>
                        </button>
                    </td>
                </tr>
            `;
        })
        .join('');
}

/*
|--------------------------------------------------------------------------
| Paginación numerada con elipsis (mismo motor que categorias.js)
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
| Modal "Ver detalle" (solo lectura)
|--------------------------------------------------------------------------
*/

async function abrirModalDetalle(colId) {
    if (!modalDetalleRequisitos) {
        return;
    }

    const idSolicitud = ++solicitudDetalleActual;

    elementoConFocoAntesDelModal = document.activeElement;

    mostrarModal();
    mostrarEstadoCargaDetalle();

    try {
        const respuesta = await fetch(`${API_URL}?action=obtener_detalle&col_id=${colId}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (idSolicitud !== solicitudDetalleActual) {
            // El usuario ya abrió el detalle de otro colegiado antes de
            // que esta respuesta llegara; descartarla evita mezclar datos.
            return;
        }

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo obtener el checklist.');
        }

        renderizarDetalle(resultado.data);
    } catch (error) {
        if (idSolicitud !== solicitudDetalleActual) {
            return;
        }

        console.error('Error al obtener el checklist:', error);
        mostrarMensajeModal(error.message || 'No se pudo obtener el checklist.');
    }
}

function renderizarDetalle(data) {
    if (subtituloModalDetalleRequisitos) {
        subtituloModalDetalleRequisitos.textContent = `Nº de colegiatura: ${data.num_colegiatura} — ${data.nombre_colegiado}`;
    }

    const requisitos = Array.isArray(data.requisitos) ? data.requisitos : [];
    const cumplidos = requisitos.filter((r) => r.cumplido).length;

    if (totalModalDetalleRequisitos) {
        totalModalDetalleRequisitos.textContent = `${cumplidos} de ${requisitos.length} requisitos presentados.`;
    }

    if (!tablaModalDetalleRequisitosBody) {
        return;
    }

    if (requisitos.length === 0) {
        tablaModalDetalleRequisitosBody.innerHTML = `
            <tr>
                <td colspan="4" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No hay requisitos activos en el catálogo.</span>
                </td>
            </tr>
        `;

        return;
    }

    tablaModalDetalleRequisitosBody.innerHTML = requisitos
        .map((item) => {
            const nombreApp = escaparHtml(item.req_nombre_app)
                + (item.req_inactivo ? ' <em>(inactivo)</em>' : '');
            const claseEstado = item.cumplido ? 'status-badge--active' : 'status-badge--inactive';

            return `
                <tr>
                    <td class="category-name">${nombreApp}</td>
                    <td>${escaparHtml(item.req_nombre_web)}</td>
                    <td>${escaparHtml(item.req_abreviatura)}</td>
                    <td class="column-actions"><span class="status-badge ${claseEstado}">${item.cumplido ? 'Cumplido' : 'Pendiente'}</span></td>
                </tr>
            `;
        })
        .join('');
}

function mostrarEstadoCargaDetalle() {
    if (tablaModalDetalleRequisitosBody) {
        tablaModalDetalleRequisitosBody.innerHTML = `
            <tr>
                <td colspan="4" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando checklist...</span>
                </td>
            </tr>
        `;
    }

    if (totalModalDetalleRequisitos) {
        totalModalDetalleRequisitos.textContent = 'Consultando requisitos...';
    }

    if (subtituloModalDetalleRequisitos) {
        subtituloModalDetalleRequisitos.textContent = 'Nº de colegiatura: -';
    }
}

function mostrarModal() {
    ocultarMensajeModal();
    modalDetalleRequisitos.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => document.getElementById('btnCerrarModalDetalleRequisitos')?.focus(), 0);
}

function cerrarModalDetalle() {
    if (!modalDetalleRequisitos) {
        return;
    }

    modalDetalleRequisitos.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (elementoConFocoAntesDelModal instanceof HTMLElement) {
        elementoConFocoAntesDelModal.focus();
    }
}

function mostrarMensajeModal(mensaje) {
    if (!mensajeModalDetalleRequisitos) {
        return;
    }

    mensajeModalDetalleRequisitos.textContent = mensaje;
    mensajeModalDetalleRequisitos.hidden = false;
}

function ocultarMensajeModal() {
    if (!mensajeModalDetalleRequisitos) {
        return;
    }

    mensajeModalDetalleRequisitos.textContent = '';
    mensajeModalDetalleRequisitos.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/

function escaparHtml(valor) {
    return String(valor ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}
