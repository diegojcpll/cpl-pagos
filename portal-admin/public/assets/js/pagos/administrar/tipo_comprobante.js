'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Tipos de comprobante de pago -- listado plano (catálogo simple, PK
| manual tcp_id). Consume api/tipo_comprobante.php, que delega en
| App\Pagos\Services\TipoComprobanteService (Controller -> Service ->
| Repository). Mismo motor que forma_pago.js.
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/portal-admin/api/pagos/administrar/tipos_comprobante`;

const registrosTiposComprobante = [];

let tiposComprobanteFiltradosActuales = [];
let paginaActualTiposComprobante = 1;
let registrosPorPaginaTiposComprobante = 5;

const tablaTiposComprobanteBody = document.getElementById('tablaTiposComprobanteBody');
const totalTiposComprobante = document.getElementById('totalTiposComprobante');
const resumenTiposComprobante = document.getElementById('resumenTiposComprobante');
const buscarTipoComprobanteInput = document.getElementById('buscarTipoComprobante');
const filtrarEstadoTipoComprobanteSelect = document.getElementById('filtrarEstadoTipoComprobante');
const btnLimpiarFiltrosTipoComprobante = document.getElementById('btnLimpiarFiltrosTipoComprobante');
const registrosPorPaginaTiposComprobanteSelect = document.getElementById('registrosPorPaginaTiposComprobante');
const registrosPorPaginaTiposComprobanteInferiorSelect = document.getElementById('registrosPorPaginaTiposComprobanteInferior');
const btnNuevoTipoComprobante = document.getElementById('btnNuevoTipoComprobante');

const modalTipoComprobante = document.getElementById('modalTipoComprobante');
const formTipoComprobante = document.getElementById('formTipoComprobante');
const modoFormularioTipoComprobante = document.getElementById('modoFormularioTipoComprobante');
const tipoComprobanteId = document.getElementById('tipoComprobanteId');
const tipoComprobanteNombre = document.getElementById('tipoComprobanteNombre');
const tipoComprobanteAbreviatura = document.getElementById('tipoComprobanteAbreviatura');
const tituloModalTipoComprobante = document.getElementById('tituloModalTipoComprobante');
const textoBtnGuardarTipoComprobante = document.getElementById('textoBtnGuardarTipoComprobante');
const btnGuardarTipoComprobante = document.getElementById('btnGuardarTipoComprobante');
const iconoBtnGuardarTipoComprobante = document.getElementById('iconoBtnGuardarTipoComprobante');
const mensajeFormularioTipoComprobante = document.getElementById('mensajeFormularioTipoComprobante');
const errorTipoComprobanteId = document.getElementById('errorTipoComprobanteId');
const errorTipoComprobanteNombre = document.getElementById('errorTipoComprobanteNombre');
const errorTipoComprobanteAbreviatura = document.getElementById('errorTipoComprobanteAbreviatura');

const modalEstadoTipoComprobante = document.getElementById('modalEstadoTipoComprobante');
const descripcionModalEstadoTipoComprobante = document.getElementById('descripcionModalEstadoTipoComprobante');
const tipoComprobanteEstadoId = document.getElementById('tipoComprobanteEstadoId');
const mensajeEstadoTipoComprobante = document.getElementById('mensajeEstadoTipoComprobante');
const btnConfirmarEstadoTipoComprobante = document.getElementById('btnConfirmarEstadoTipoComprobante');
const textoBtnConfirmarEstadoTipoComprobante = document.getElementById('textoBtnConfirmarEstadoTipoComprobante');

const modalEliminarTipoComprobante = document.getElementById('modalEliminarTipoComprobante');
const descripcionModalEliminarTipoComprobante = document.getElementById('descripcionModalEliminarTipoComprobante');
const tipoComprobanteEliminarId = document.getElementById('tipoComprobanteEliminarId');
const mensajeEliminarTipoComprobante = document.getElementById('mensajeEliminarTipoComprobante');
const btnConfirmarEliminarTipoComprobante = document.getElementById('btnConfirmarEliminarTipoComprobante');
const textoBtnConfirmarEliminarTipoComprobante = document.getElementById('textoBtnConfirmarEliminarTipoComprobante');

let focoAntesModalTipoComprobante = null;

inicializarTiposComprobante();

function inicializarTiposComprobante() {
    cargarTiposComprobante();
    configurarEventosTipoComprobante();
}

function configurarEventosTipoComprobante() {
    document.addEventListener('click', controlarClickPaginacionTiposComprobante);

    buscarTipoComprobanteInput?.addEventListener('input', () => {
        paginaActualTiposComprobante = 1;
        aplicarFiltrosTipoComprobante();
    });

    filtrarEstadoTipoComprobanteSelect?.addEventListener('change', () => {
        paginaActualTiposComprobante = 1;
        aplicarFiltrosTipoComprobante();
    });

    btnLimpiarFiltrosTipoComprobante?.addEventListener('click', limpiarFiltrosTipoComprobante);
    registrosPorPaginaTiposComprobanteSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaTiposComprobante);
    registrosPorPaginaTiposComprobanteInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaTiposComprobante);

    btnNuevoTipoComprobante?.addEventListener('click', abrirModalNuevoTipoComprobante);
    document.getElementById('btnCerrarModalTipoComprobante')?.addEventListener('click', cerrarModalTipoComprobante);
    document.getElementById('btnCancelarTipoComprobante')?.addEventListener('click', cerrarModalTipoComprobante);
    modalTipoComprobante?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="tipo-comprobante"]')) cerrarModalTipoComprobante();
    });

    formTipoComprobante?.addEventListener('submit', manejarSubmitTipoComprobante);
    [tipoComprobanteId, tipoComprobanteNombre, tipoComprobanteAbreviatura].forEach((campo) => {
        campo?.addEventListener('input', () => campo.classList.remove('is-invalid'));
    });

    document.getElementById('btnCerrarModalEstadoTipoComprobante')?.addEventListener('click', cerrarModalEstadoTipoComprobante);
    document.getElementById('btnCancelarEstadoTipoComprobante')?.addEventListener('click', cerrarModalEstadoTipoComprobante);
    btnConfirmarEstadoTipoComprobante?.addEventListener('click', confirmarCambioEstadoTipoComprobante);
    modalEstadoTipoComprobante?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="estado-tipo-comprobante"]')) cerrarModalEstadoTipoComprobante();
    });

    document.getElementById('btnCerrarModalEliminarTipoComprobante')?.addEventListener('click', cerrarModalEliminarTipoComprobante);
    document.getElementById('btnCancelarEliminarTipoComprobante')?.addEventListener('click', cerrarModalEliminarTipoComprobante);
    btnConfirmarEliminarTipoComprobante?.addEventListener('click', confirmarEliminacionTipoComprobante);
    modalEliminarTipoComprobante?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="eliminar-tipo-comprobante"]')) cerrarModalEliminarTipoComprobante();
    });

    document.addEventListener('click', (evento) => {
        const accion = evento.target.closest('[data-action]');
        if (!accion) return;

        const id = accion.dataset.id;
        const tipoAccion = accion.dataset.action;

        if (tipoAccion === 'editar-tipo-comprobante') {
            abrirModalEditarTipoComprobante(id);
        } else if (tipoAccion === 'estado-tipo-comprobante') {
            abrirModalEstadoTipoComprobante(id);
        } else if (tipoAccion === 'eliminar-tipo-comprobante') {
            abrirModalEliminarTipoComprobante(id);
        }
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') return;

        if (modalEliminarTipoComprobante && !modalEliminarTipoComprobante.hidden) {
            cerrarModalEliminarTipoComprobante();
            return;
        }
        if (modalEstadoTipoComprobante && !modalEstadoTipoComprobante.hidden) {
            cerrarModalEstadoTipoComprobante();
            return;
        }
        if (modalTipoComprobante && !modalTipoComprobante.hidden) {
            cerrarModalTipoComprobante();
        }
    });
}

/*
|--------------------------------------------------------------------------
| Carga y filtros
|--------------------------------------------------------------------------
*/

async function cargarTiposComprobante() {
    mostrarEstadoCargaTiposComprobante();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los tipos de comprobante.');
        }

        registrosTiposComprobante.length = 0;
        (Array.isArray(resultado.data) ? resultado.data : []).forEach((item) => registrosTiposComprobante.push(item));
        aplicarFiltrosTipoComprobante();
    } catch (error) {
        console.error('Error al cargar tipos de comprobante:', error);
        mostrarEstadoErrorTiposComprobante(error.message || 'No se pudieron cargar los tipos de comprobante.');
    }
}

function limpiarFiltrosTipoComprobante() {
    if (buscarTipoComprobanteInput) buscarTipoComprobanteInput.value = '';
    if (filtrarEstadoTipoComprobanteSelect) filtrarEstadoTipoComprobanteSelect.value = '';

    paginaActualTiposComprobante = 1;
    aplicarFiltrosTipoComprobante();
}

function aplicarFiltrosTipoComprobante() {
    const textoBusqueda = normalizarTexto(buscarTipoComprobanteInput?.value ?? '');
    const estadoSeleccionado = String(filtrarEstadoTipoComprobanteSelect?.value ?? '');

    tiposComprobanteFiltradosActuales = registrosTiposComprobante.filter((registro) => {
        const texto = normalizarTexto(`${registro.tcp_id} ${registro.tcp_nombre} ${registro.tcp_abreviatura}`);
        const coincideBusqueda = textoBusqueda === '' || texto.includes(textoBusqueda);
        const coincideEstado = estadoSeleccionado === '' || String(registro.tcp_estado) === estadoSeleccionado;
        return coincideBusqueda && coincideEstado;
    });

    const totalPaginas = obtenerTotalPaginasTiposComprobante();
    if (paginaActualTiposComprobante > totalPaginas) {
        paginaActualTiposComprobante = Math.max(totalPaginas, 1);
    }

    renderizarPaginaTiposComprobante();
}

function normalizarTexto(valor) {
    return String(valor ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .trim();
}

/*
|--------------------------------------------------------------------------
| Paginación (mismo motor que forma_pago.js)
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaTiposComprobante(evento) {
    const valor = String(evento?.target?.value ?? registrosPorPaginaTiposComprobanteSelect?.value ?? 'todos');

    registrosPorPaginaTiposComprobante = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaTiposComprobanteSelect) registrosPorPaginaTiposComprobanteSelect.value = valor;
    if (registrosPorPaginaTiposComprobanteInferiorSelect) registrosPorPaginaTiposComprobanteInferiorSelect.value = valor;

    paginaActualTiposComprobante = 1;
    renderizarPaginaTiposComprobante();
}

function renderizarPaginaTiposComprobante() {
    const totalResultados = tiposComprobanteFiltradosActuales.length;
    const totalPaginas = obtenerTotalPaginasTiposComprobante();

    if (paginaActualTiposComprobante > totalPaginas) {
        paginaActualTiposComprobante = Math.max(totalPaginas, 1);
    }

    let registrosPagina = tiposComprobanteFiltradosActuales;

    if (registrosPorPaginaTiposComprobante !== 'todos') {
        const limite = Number(registrosPorPaginaTiposComprobante);
        const inicio = (paginaActualTiposComprobante - 1) * limite;
        registrosPagina = tiposComprobanteFiltradosActuales.slice(inicio, inicio + limite);
    }

    renderizarTiposComprobante(registrosPagina);
    actualizarContadoresTiposComprobante(totalResultados, registrosTiposComprobante.length);
    renderizarPaginacionTiposComprobante(totalPaginas);
}

function obtenerTotalPaginasTiposComprobante() {
    if (registrosPorPaginaTiposComprobante === 'todos') return 1;

    const limite = Number(registrosPorPaginaTiposComprobante);
    if (limite <= 0) return 1;

    return Math.max(1, Math.ceil(tiposComprobanteFiltradosActuales.length / limite));
}

function cambiarPaginaTiposComprobante(pagina) {
    const totalPaginas = obtenerTotalPaginasTiposComprobante();
    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualTiposComprobante) return;

    paginaActualTiposComprobante = pagina;
    renderizarPaginaTiposComprobante();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionTiposComprobante(totalPaginas) {
    const contenedorSuperior = document.getElementById('paginacionTiposComprobanteSuperior');
    const contenedorInferior = document.getElementById('paginacionTiposComprobanteInferior');
    const html = crearControlesPaginacionTiposComprobante(totalPaginas);

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionTiposComprobante(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesTiposComprobante(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActualTiposComprobante;

        return `<button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}" data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}>${pagina}</button>`;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualTiposComprobante - 1}" aria-label="Página anterior" title="Página anterior" ${paginaActualTiposComprobante <= 1 ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>
        ${botones}
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualTiposComprobante + 1}" aria-label="Página siguiente" title="Página siguiente" ${paginaActualTiposComprobante >= paginasDisponibles ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
    `;
}

function obtenerPaginasVisiblesTiposComprobante(totalPaginas) {
    if (totalPaginas <= 5) {
        return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    }
    if (paginaActualTiposComprobante <= 3) return [1, 2, 3, '...', totalPaginas];
    if (paginaActualTiposComprobante >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    return [1, '...', paginaActualTiposComprobante, '...', totalPaginas];
}

function controlarClickPaginacionTiposComprobante(evento) {
    const boton = evento.target.closest('[data-pagination-page]');
    if (!boton || boton.disabled) return;
    cambiarPaginaTiposComprobante(Number(boton.dataset.paginationPage));
}

function actualizarContadoresTiposComprobante(cantidadFiltrada, cantidadTotal) {
    if (totalTiposComprobante) {
        totalTiposComprobante.textContent = cantidadFiltrada === 1
            ? 'Se encontró 1 tipo de comprobante.'
            : `Se encontraron ${cantidadFiltrada} tipos de comprobante.`;
    }

    if (!resumenTiposComprobante) return;

    if (cantidadFiltrada === 0) {
        resumenTiposComprobante.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaTiposComprobante === 'todos') {
        resumenTiposComprobante.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaTiposComprobante);
    const inicio = (paginaActualTiposComprobante - 1) * limite + 1;
    const fin = Math.min(paginaActualTiposComprobante * limite, cantidadFiltrada);
    resumenTiposComprobante.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

/*
|--------------------------------------------------------------------------
| Render de filas
|--------------------------------------------------------------------------
*/

function mostrarEstadoCargaTiposComprobante() {
    if (tablaTiposComprobanteBody) {
        tablaTiposComprobanteBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando tipos de comprobante...</span>
                </td>
            </tr>
        `;
    }
    if (totalTiposComprobante) totalTiposComprobante.textContent = 'Consultando tipos de comprobante...';
    if (resumenTiposComprobante) resumenTiposComprobante.textContent = 'Cargando registros...';
}

function mostrarEstadoErrorTiposComprobante(mensaje) {
    if (tablaTiposComprobanteBody) {
        tablaTiposComprobanteBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-regular fa-circle-xmark" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }
    if (totalTiposComprobante) totalTiposComprobante.textContent = 'Error al consultar tipos de comprobante';
    if (resumenTiposComprobante) resumenTiposComprobante.textContent = 'No se pudo cargar la información.';
}

function renderizarTiposComprobante(registros) {
    if (!tablaTiposComprobanteBody) return;

    if (registros.length === 0) {
        tablaTiposComprobanteBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron tipos de comprobante.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaTiposComprobanteBody.innerHTML = registros.map((registro) => crearFilaTipoComprobante(registro)).join('');
}

function crearFilaTipoComprobante(registro) {
    const activo = String(registro.tcp_estado) === '1';
    const accionEstado = activo ? 'Desactivar' : 'Activar';
    const iconoEstado = activo ? 'fa-solid fa-ban' : 'fa-solid fa-check';
    const claseEstado = activo ? 'status-badge--active' : 'status-badge--inactive';
    const id = escaparHtml(registro.tcp_id);
    const nombre = escaparHtml(registro.tcp_nombre || '-');

    return `
        <tr>
            <td class="column-id"><strong>${id}</strong></td>
            <td class="category-name">${nombre}</td>
            <td>${escaparHtml(registro.tcp_abreviatura || '-')}</td>
            <td><span class="status-badge ${claseEstado}">${activo ? 'Activo' : 'Inactivo'}</span></td>
            <td class="column-actions">
                <div class="row-actions row-actions--inline">
                    <button type="button" class="row-actions-button" data-action="editar-tipo-comprobante" data-id="${id}" title="Editar tipo de comprobante" aria-label="Editar ${nombre}">
                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="row-actions-button ${activo ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}" data-action="estado-tipo-comprobante" data-id="${id}" title="${accionEstado}" aria-label="${accionEstado} ${nombre}">
                        <i class="${iconoEstado}" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar-tipo-comprobante" data-id="${id}" title="Eliminar tipo de comprobante" aria-label="Eliminar ${nombre}">
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    </button>
                </div>
            </td>
        </tr>
    `;
}

/*
|--------------------------------------------------------------------------
| Modal crear/editar
|--------------------------------------------------------------------------
*/

function abrirModalNuevoTipoComprobante() {
    if (!modalTipoComprobante || !formTipoComprobante) return;

    focoAntesModalTipoComprobante = document.activeElement;

    formTipoComprobante.reset();
    limpiarErroresTipoComprobante();

    modoFormularioTipoComprobante.value = 'crear';
    tipoComprobanteId.disabled = false;
    tituloModalTipoComprobante.textContent = 'Nuevo tipo de comprobante';
    cambiarEstadoBotonGuardarTipoComprobante(false);

    mostrarModalTipoComprobante();
}

function abrirModalEditarTipoComprobante(id) {
    const registro = registrosTiposComprobante.find((t) => t.tcp_id === id);
    if (!registro || !modalTipoComprobante || !formTipoComprobante) return;

    focoAntesModalTipoComprobante = document.activeElement;

    formTipoComprobante.reset();
    limpiarErroresTipoComprobante();

    modoFormularioTipoComprobante.value = 'actualizar';
    tipoComprobanteId.value = registro.tcp_id;
    tipoComprobanteId.disabled = true; // tcp_id es la PK: no se puede modificar al editar
    tipoComprobanteNombre.value = registro.tcp_nombre || '';
    tipoComprobanteAbreviatura.value = registro.tcp_abreviatura || '';

    tituloModalTipoComprobante.textContent = 'Editar tipo de comprobante';
    cambiarEstadoBotonGuardarTipoComprobante(false);

    mostrarModalTipoComprobante();
}

function mostrarModalTipoComprobante() {
    modalTipoComprobante.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => (modoFormularioTipoComprobante.value === 'crear' ? tipoComprobanteId : tipoComprobanteNombre)?.focus(), 0);
}

function cerrarModalTipoComprobante() {
    if (!modalTipoComprobante) return;

    modalTipoComprobante.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (focoAntesModalTipoComprobante instanceof HTMLElement) {
        focoAntesModalTipoComprobante.focus();
    }
}

async function manejarSubmitTipoComprobante(evento) {
    evento.preventDefault();
    limpiarErroresTipoComprobante();

    const esNuevo = modoFormularioTipoComprobante.value === 'crear';
    const payload = {
        tcp_id: tipoComprobanteId.value.trim().toUpperCase(),
        tcp_nombre: tipoComprobanteNombre.value.replace(/\s+/g, ' ').trim(),
        tcp_abreviatura: tipoComprobanteAbreviatura.value.trim().toUpperCase()
    };

    let formularioValido = true;

    if (esNuevo && payload.tcp_id === '') {
        mostrarErrorCampoTipoComprobante(tipoComprobanteId, errorTipoComprobanteId, 'Ingresa el código.');
        formularioValido = false;
    }

    if (payload.tcp_nombre === '') {
        mostrarErrorCampoTipoComprobante(tipoComprobanteNombre, errorTipoComprobanteNombre, 'Ingresa el nombre.');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormularioTipoComprobante('Revisa los campos señalados.');
        return;
    }

    cambiarEstadoBotonGuardarTipoComprobante(true);

    try {
        const accion = esNuevo ? 'crear' : 'actualizar';
        const respuesta = await fetch(`${API_URL}?action=${accion}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiTipoComprobante(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo guardar el tipo de comprobante.');
        }

        cerrarModalTipoComprobante();
        await cargarTiposComprobante();
    } catch (error) {
        console.error('Error al guardar el tipo de comprobante:', error);
        mostrarMensajeFormularioTipoComprobante(error.message || 'No se pudo guardar el tipo de comprobante.');
    } finally {
        cambiarEstadoBotonGuardarTipoComprobante(false);
    }
}

function mostrarErroresApiTipoComprobante(errors) {
    if (errors.tcp_id) mostrarErrorCampoTipoComprobante(tipoComprobanteId, errorTipoComprobanteId, errors.tcp_id);
    if (errors.tcp_nombre) mostrarErrorCampoTipoComprobante(tipoComprobanteNombre, errorTipoComprobanteNombre, errors.tcp_nombre);
    if (errors.tcp_abreviatura) mostrarErrorCampoTipoComprobante(tipoComprobanteAbreviatura, errorTipoComprobanteAbreviatura, errors.tcp_abreviatura);
}

function mostrarErrorCampoTipoComprobante(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');
    if (contenedorError) contenedorError.textContent = mensaje;
}

function limpiarErroresTipoComprobante() {
    [tipoComprobanteId, tipoComprobanteNombre, tipoComprobanteAbreviatura].forEach((campo) => campo?.classList.remove('is-invalid'));
    [errorTipoComprobanteId, errorTipoComprobanteNombre, errorTipoComprobanteAbreviatura].forEach((contenedor) => {
        if (contenedor) contenedor.textContent = '';
    });

    if (mensajeFormularioTipoComprobante) {
        mensajeFormularioTipoComprobante.textContent = '';
        mensajeFormularioTipoComprobante.hidden = true;
    }
}

function mostrarMensajeFormularioTipoComprobante(mensaje) {
    if (!mensajeFormularioTipoComprobante) return;
    mensajeFormularioTipoComprobante.textContent = mensaje;
    mensajeFormularioTipoComprobante.hidden = false;
}

function cambiarEstadoBotonGuardarTipoComprobante(guardando) {
    if (!btnGuardarTipoComprobante) return;

    btnGuardarTipoComprobante.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título del
    // modal, así que el botón no repite el nombre del tipo de comprobante.
    const texto = guardando ? 'Guardando...' : 'Aceptar';
    if (textoBtnGuardarTipoComprobante) textoBtnGuardarTipoComprobante.textContent = texto;
    btnGuardarTipoComprobante.setAttribute('title', texto);
    if (iconoBtnGuardarTipoComprobante) {
        iconoBtnGuardarTipoComprobante.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Modal cambiar estado
|--------------------------------------------------------------------------
*/

function abrirModalEstadoTipoComprobante(id) {
    const registro = registrosTiposComprobante.find((t) => t.tcp_id === id);
    if (!registro || !modalEstadoTipoComprobante) return;

    const activo = String(registro.tcp_estado) === '1';

    tipoComprobanteEstadoId.value = registro.tcp_id;
    descripcionModalEstadoTipoComprobante.textContent = activo
        ? `¿Deseas desactivar el tipo de comprobante "${registro.tcp_nombre}"?`
        : `¿Deseas activar el tipo de comprobante "${registro.tcp_nombre}"?`;

    if (textoBtnConfirmarEstadoTipoComprobante) {
        textoBtnConfirmarEstadoTipoComprobante.textContent = activo ? 'Desactivar' : 'Activar';
    }

    limpiarMensajeEstadoTipoComprobante();
    modalEstadoTipoComprobante.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => btnConfirmarEstadoTipoComprobante?.focus(), 0);
}

function cerrarModalEstadoTipoComprobante(forzarCierre = false) {
    if (btnConfirmarEstadoTipoComprobante?.disabled && !forzarCierre) return;
    if (!modalEstadoTipoComprobante) return;

    modalEstadoTipoComprobante.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEstadoTipoComprobante();
    tipoComprobanteEstadoId.value = '';
}

async function confirmarCambioEstadoTipoComprobante() {
    const id = tipoComprobanteEstadoId.value;
    if (!id) {
        mostrarMensajeEstadoTipoComprobante('No se pudo identificar el registro.');
        return;
    }

    limpiarMensajeEstadoTipoComprobante();
    cambiarEstadoBotonConfirmacionEstadoTipoComprobante(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=cambiar_estado`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ tcp_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cambiar el estado del tipo de comprobante.');
        }

        cerrarModalEstadoTipoComprobante(true);
        await cargarTiposComprobante();
    } catch (error) {
        console.error('Error al cambiar el estado del tipo de comprobante:', error);
        mostrarMensajeEstadoTipoComprobante(error.message || 'No se pudo cambiar el estado del tipo de comprobante.');
    } finally {
        cambiarEstadoBotonConfirmacionEstadoTipoComprobante(false);
    }
}

function cambiarEstadoBotonConfirmacionEstadoTipoComprobante(procesando) {
    if (btnConfirmarEstadoTipoComprobante) btnConfirmarEstadoTipoComprobante.disabled = procesando;
}

function mostrarMensajeEstadoTipoComprobante(mensaje) {
    if (!mensajeEstadoTipoComprobante) return;
    mensajeEstadoTipoComprobante.textContent = mensaje;
    mensajeEstadoTipoComprobante.hidden = false;
}

function limpiarMensajeEstadoTipoComprobante() {
    if (!mensajeEstadoTipoComprobante) return;
    mensajeEstadoTipoComprobante.textContent = '';
    mensajeEstadoTipoComprobante.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Modal eliminar
|--------------------------------------------------------------------------
*/

function abrirModalEliminarTipoComprobante(id) {
    const registro = registrosTiposComprobante.find((t) => t.tcp_id === id);
    if (!registro || !modalEliminarTipoComprobante) return;

    tipoComprobanteEliminarId.value = registro.tcp_id;
    descripcionModalEliminarTipoComprobante.textContent = `¿Deseas eliminar el tipo de comprobante "${registro.tcp_nombre}"?`;

    limpiarMensajeEliminarTipoComprobante();
    modalEliminarTipoComprobante.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => btnConfirmarEliminarTipoComprobante?.focus(), 0);
}

function cerrarModalEliminarTipoComprobante(forzarCierre = false) {
    if (btnConfirmarEliminarTipoComprobante?.disabled && !forzarCierre) return;
    if (!modalEliminarTipoComprobante) return;

    modalEliminarTipoComprobante.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEliminarTipoComprobante();
    tipoComprobanteEliminarId.value = '';
}

async function confirmarEliminacionTipoComprobante() {
    const id = tipoComprobanteEliminarId.value;
    if (!id) {
        mostrarMensajeEliminarTipoComprobante('No se pudo identificar el registro.');
        return;
    }

    limpiarMensajeEliminarTipoComprobante();
    cambiarEstadoBotonEliminarTipoComprobante(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=eliminar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ tcp_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar el tipo de comprobante.');
        }

        cerrarModalEliminarTipoComprobante(true);
        await cargarTiposComprobante();
    } catch (error) {
        console.error('Error al eliminar el tipo de comprobante:', error);
        mostrarMensajeEliminarTipoComprobante(error.message || 'No se pudo eliminar el tipo de comprobante.');
    } finally {
        cambiarEstadoBotonEliminarTipoComprobante(false);
    }
}

function cambiarEstadoBotonEliminarTipoComprobante(procesando) {
    if (!btnConfirmarEliminarTipoComprobante) return;

    btnConfirmarEliminarTipoComprobante.disabled = procesando;

    if (textoBtnConfirmarEliminarTipoComprobante) {
        textoBtnConfirmarEliminarTipoComprobante.textContent = procesando ? 'Eliminando...' : 'Eliminar';
    }
}

function mostrarMensajeEliminarTipoComprobante(mensaje) {
    if (!mensajeEliminarTipoComprobante) return;
    mensajeEliminarTipoComprobante.textContent = mensaje;
    mensajeEliminarTipoComprobante.hidden = false;
}

function limpiarMensajeEliminarTipoComprobante() {
    if (!mensajeEliminarTipoComprobante) return;
    mensajeEliminarTipoComprobante.textContent = '';
    mensajeEliminarTipoComprobante.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/
})();
