'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Tipos de documento de identidad -- listado plano (catálogo simple, PK
| manual tipo_dociden_id). Consume api/tipo_documento_identidad.php, que delega en
| App\Pagos\Services\TipoDocumentoService (Controller -> Service ->
| Repository). Mismo motor que forma_pago.js.
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/pagos/administrar/tipos_documento_identidad`;

const registrosTiposDocumento = [];

let tiposDocumentoFiltradosActuales = [];
let paginaActualTiposDocumento = 1;
let registrosPorPaginaTiposDocumento = 5;

const tablaTiposDocumentoBody = document.getElementById('tablaTiposDocumentoBody');
const totalTiposDocumento = document.getElementById('totalTiposDocumento');
const resumenTiposDocumento = document.getElementById('resumenTiposDocumento');
const buscarTipoDocumentoInput = document.getElementById('buscarTipoDocumento');
const filtrarEstadoTipoDocumentoSelect = document.getElementById('filtrarEstadoTipoDocumento');
const btnLimpiarFiltrosTipoDocumento = document.getElementById('btnLimpiarFiltrosTipoDocumento');
const registrosPorPaginaTiposDocumentoSelect = document.getElementById('registrosPorPaginaTiposDocumento');
const registrosPorPaginaTiposDocumentoInferiorSelect = document.getElementById('registrosPorPaginaTiposDocumentoInferior');
const btnNuevoTipoDocumento = document.getElementById('btnNuevoTipoDocumento');

const modalTipoDocumento = document.getElementById('modalTipoDocumento');
const formTipoDocumento = document.getElementById('formTipoDocumento');
const modoFormularioTipoDocumento = document.getElementById('modoFormularioTipoDocumento');
const tipoDocumentoId = document.getElementById('tipoDocumentoId');
const tipoDocumentoNombre = document.getElementById('tipoDocumentoNombre');
const tipoDocumentoAbreviatura = document.getElementById('tipoDocumentoAbreviatura');
const tipoDocumentoMin = document.getElementById('tipoDocumentoMin');
const tipoDocumentoMax = document.getElementById('tipoDocumentoMax');
const tipoDocumentoSoloNumeros = document.getElementById('tipoDocumentoSoloNumeros');
const errorTipoDocumentoMin = document.getElementById('errorTipoDocumentoMin');
const errorTipoDocumentoMax = document.getElementById('errorTipoDocumentoMax');
const tituloModalTipoDocumento = document.getElementById('tituloModalTipoDocumento');
const textoBtnGuardarTipoDocumento = document.getElementById('textoBtnGuardarTipoDocumento');
const btnGuardarTipoDocumento = document.getElementById('btnGuardarTipoDocumento');
const iconoBtnGuardarTipoDocumento = document.getElementById('iconoBtnGuardarTipoDocumento');
const mensajeFormularioTipoDocumento = document.getElementById('mensajeFormularioTipoDocumento');
const errorTipoDocumentoId = document.getElementById('errorTipoDocumentoId');
const errorTipoDocumentoNombre = document.getElementById('errorTipoDocumentoNombre');
const errorTipoDocumentoAbreviatura = document.getElementById('errorTipoDocumentoAbreviatura');

const modalEstadoTipoDocumento = document.getElementById('modalEstadoTipoDocumento');
const descripcionModalEstadoTipoDocumento = document.getElementById('descripcionModalEstadoTipoDocumento');
const tipoDocumentoEstadoId = document.getElementById('tipoDocumentoEstadoId');
const mensajeEstadoTipoDocumento = document.getElementById('mensajeEstadoTipoDocumento');
const btnConfirmarEstadoTipoDocumento = document.getElementById('btnConfirmarEstadoTipoDocumento');
const textoBtnConfirmarEstadoTipoDocumento = document.getElementById('textoBtnConfirmarEstadoTipoDocumento');

const modalEliminarTipoDocumento = document.getElementById('modalEliminarTipoDocumento');
const descripcionModalEliminarTipoDocumento = document.getElementById('descripcionModalEliminarTipoDocumento');
const tipoDocumentoEliminarId = document.getElementById('tipoDocumentoEliminarId');
const mensajeEliminarTipoDocumento = document.getElementById('mensajeEliminarTipoDocumento');
const btnConfirmarEliminarTipoDocumento = document.getElementById('btnConfirmarEliminarTipoDocumento');
const textoBtnConfirmarEliminarTipoDocumento = document.getElementById('textoBtnConfirmarEliminarTipoDocumento');

let focoAntesModalTipoDocumento = null;

inicializarTiposDocumento();

function inicializarTiposDocumento() {
    cargarTiposDocumento();
    configurarEventosTipoDocumento();
}

function configurarEventosTipoDocumento() {
    document.addEventListener('click', controlarClickPaginacionTiposDocumento);

    buscarTipoDocumentoInput?.addEventListener('input', () => {
        paginaActualTiposDocumento = 1;
        aplicarFiltrosTipoDocumento();
    });

    filtrarEstadoTipoDocumentoSelect?.addEventListener('change', () => {
        paginaActualTiposDocumento = 1;
        aplicarFiltrosTipoDocumento();
    });

    btnLimpiarFiltrosTipoDocumento?.addEventListener('click', limpiarFiltrosTipoDocumento);
    registrosPorPaginaTiposDocumentoSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaTiposDocumento);
    registrosPorPaginaTiposDocumentoInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaTiposDocumento);

    btnNuevoTipoDocumento?.addEventListener('click', abrirModalNuevoTipoDocumento);
    document.getElementById('btnCerrarModalTipoDocumento')?.addEventListener('click', cerrarModalTipoDocumento);
    document.getElementById('btnCancelarTipoDocumento')?.addEventListener('click', cerrarModalTipoDocumento);
    modalTipoDocumento?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="tipo-documento"]')) cerrarModalTipoDocumento();
    });

    formTipoDocumento?.addEventListener('submit', manejarSubmitTipoDocumento);
    [tipoDocumentoId, tipoDocumentoNombre, tipoDocumentoAbreviatura].forEach((campo) => {
        campo?.addEventListener('input', () => campo.classList.remove('is-invalid'));
    });

    document.getElementById('btnCerrarModalEstadoTipoDocumento')?.addEventListener('click', cerrarModalEstadoTipoDocumento);
    document.getElementById('btnCancelarEstadoTipoDocumento')?.addEventListener('click', cerrarModalEstadoTipoDocumento);
    btnConfirmarEstadoTipoDocumento?.addEventListener('click', confirmarCambioEstadoTipoDocumento);
    modalEstadoTipoDocumento?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="estado-tipo-documento"]')) cerrarModalEstadoTipoDocumento();
    });

    document.getElementById('btnCerrarModalEliminarTipoDocumento')?.addEventListener('click', cerrarModalEliminarTipoDocumento);
    document.getElementById('btnCancelarEliminarTipoDocumento')?.addEventListener('click', cerrarModalEliminarTipoDocumento);
    btnConfirmarEliminarTipoDocumento?.addEventListener('click', confirmarEliminacionTipoDocumento);
    modalEliminarTipoDocumento?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="eliminar-tipo-documento"]')) cerrarModalEliminarTipoDocumento();
    });

    document.addEventListener('click', (evento) => {
        const accion = evento.target.closest('[data-action]');
        if (!accion) return;

        const id = accion.dataset.id;
        const tipoAccion = accion.dataset.action;

        if (tipoAccion === 'editar-tipo-documento') {
            abrirModalEditarTipoDocumento(id);
        } else if (tipoAccion === 'estado-tipo-documento') {
            abrirModalEstadoTipoDocumento(id);
        } else if (tipoAccion === 'eliminar-tipo-documento') {
            abrirModalEliminarTipoDocumento(id);
        }
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') return;

        if (modalEliminarTipoDocumento && !modalEliminarTipoDocumento.hidden) {
            cerrarModalEliminarTipoDocumento();
            return;
        }
        if (modalEstadoTipoDocumento && !modalEstadoTipoDocumento.hidden) {
            cerrarModalEstadoTipoDocumento();
            return;
        }
        if (modalTipoDocumento && !modalTipoDocumento.hidden) {
            cerrarModalTipoDocumento();
        }
    });
}

/*
|--------------------------------------------------------------------------
| Carga y filtros
|--------------------------------------------------------------------------
*/

async function cargarTiposDocumento() {
    mostrarEstadoCargaTiposDocumento();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los tipos de documento.');
        }

        registrosTiposDocumento.length = 0;
        (Array.isArray(resultado.data) ? resultado.data : []).forEach((item) => registrosTiposDocumento.push(item));
        aplicarFiltrosTipoDocumento();
    } catch (error) {
        console.error('Error al cargar tipos de documento:', error);
        mostrarEstadoErrorTiposDocumento(error.message || 'No se pudieron cargar los tipos de documento.');
    }
}

function limpiarFiltrosTipoDocumento() {
    if (buscarTipoDocumentoInput) buscarTipoDocumentoInput.value = '';
    if (filtrarEstadoTipoDocumentoSelect) filtrarEstadoTipoDocumentoSelect.value = '';

    paginaActualTiposDocumento = 1;
    aplicarFiltrosTipoDocumento();
}

function aplicarFiltrosTipoDocumento() {
    const textoBusqueda = normalizarTexto(buscarTipoDocumentoInput?.value ?? '');
    const estadoSeleccionado = String(filtrarEstadoTipoDocumentoSelect?.value ?? '');

    tiposDocumentoFiltradosActuales = registrosTiposDocumento.filter((registro) => {
        const texto = normalizarTexto(`${registro.tipo_dociden_id} ${registro.tipo_dociden_nombre} ${registro.tipo_dociden_abreviatura}`);
        const coincideBusqueda = textoBusqueda === '' || texto.includes(textoBusqueda);
        const coincideEstado = estadoSeleccionado === '' || String(registro.tipo_dociden_estado) === estadoSeleccionado;
        return coincideBusqueda && coincideEstado;
    });

    const totalPaginas = obtenerTotalPaginasTiposDocumento();
    if (paginaActualTiposDocumento > totalPaginas) {
        paginaActualTiposDocumento = Math.max(totalPaginas, 1);
    }

    renderizarPaginaTiposDocumento();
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

function controlarCambioRegistrosPorPaginaTiposDocumento(evento) {
    const valor = String(evento?.target?.value ?? registrosPorPaginaTiposDocumentoSelect?.value ?? 'todos');

    registrosPorPaginaTiposDocumento = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaTiposDocumentoSelect) registrosPorPaginaTiposDocumentoSelect.value = valor;
    if (registrosPorPaginaTiposDocumentoInferiorSelect) registrosPorPaginaTiposDocumentoInferiorSelect.value = valor;

    paginaActualTiposDocumento = 1;
    renderizarPaginaTiposDocumento();
}

function renderizarPaginaTiposDocumento() {
    const totalResultados = tiposDocumentoFiltradosActuales.length;
    const totalPaginas = obtenerTotalPaginasTiposDocumento();

    if (paginaActualTiposDocumento > totalPaginas) {
        paginaActualTiposDocumento = Math.max(totalPaginas, 1);
    }

    let registrosPagina = tiposDocumentoFiltradosActuales;

    if (registrosPorPaginaTiposDocumento !== 'todos') {
        const limite = Number(registrosPorPaginaTiposDocumento);
        const inicio = (paginaActualTiposDocumento - 1) * limite;
        registrosPagina = tiposDocumentoFiltradosActuales.slice(inicio, inicio + limite);
    }

    renderizarTiposDocumento(registrosPagina);
    actualizarContadoresTiposDocumento(totalResultados, registrosTiposDocumento.length);
    renderizarPaginacionTiposDocumento(totalPaginas);
}

function obtenerTotalPaginasTiposDocumento() {
    if (registrosPorPaginaTiposDocumento === 'todos') return 1;

    const limite = Number(registrosPorPaginaTiposDocumento);
    if (limite <= 0) return 1;

    return Math.max(1, Math.ceil(tiposDocumentoFiltradosActuales.length / limite));
}

function cambiarPaginaTiposDocumento(pagina) {
    const totalPaginas = obtenerTotalPaginasTiposDocumento();
    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualTiposDocumento) return;

    paginaActualTiposDocumento = pagina;
    renderizarPaginaTiposDocumento();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionTiposDocumento(totalPaginas) {
    const contenedorSuperior = document.getElementById('paginacionTiposDocumentoSuperior');
    const contenedorInferior = document.getElementById('paginacionTiposDocumentoInferior');
    const html = crearControlesPaginacionTiposDocumento(totalPaginas);

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionTiposDocumento(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesTiposDocumento(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActualTiposDocumento;

        return `<button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}" data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}>${pagina}</button>`;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualTiposDocumento - 1}" aria-label="Página anterior" title="Página anterior" ${paginaActualTiposDocumento <= 1 ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>
        ${botones}
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualTiposDocumento + 1}" aria-label="Página siguiente" title="Página siguiente" ${paginaActualTiposDocumento >= paginasDisponibles ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
    `;
}

function obtenerPaginasVisiblesTiposDocumento(totalPaginas) {
    if (totalPaginas <= 5) {
        return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    }
    if (paginaActualTiposDocumento <= 3) return [1, 2, 3, '...', totalPaginas];
    if (paginaActualTiposDocumento >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    return [1, '...', paginaActualTiposDocumento, '...', totalPaginas];
}

function controlarClickPaginacionTiposDocumento(evento) {
    const boton = evento.target.closest('[data-pagination-page]');
    if (!boton || boton.disabled) return;
    cambiarPaginaTiposDocumento(Number(boton.dataset.paginationPage));
}

function actualizarContadoresTiposDocumento(cantidadFiltrada, cantidadTotal) {
    if (totalTiposDocumento) {
        totalTiposDocumento.textContent = cantidadFiltrada === 1
            ? 'Se encontró 1 tipo de documento.'
            : `Se encontraron ${cantidadFiltrada} tipos de documento.`;
    }

    if (!resumenTiposDocumento) return;

    if (cantidadFiltrada === 0) {
        resumenTiposDocumento.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaTiposDocumento === 'todos') {
        resumenTiposDocumento.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaTiposDocumento);
    const inicio = (paginaActualTiposDocumento - 1) * limite + 1;
    const fin = Math.min(paginaActualTiposDocumento * limite, cantidadFiltrada);
    resumenTiposDocumento.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

/*
|--------------------------------------------------------------------------
| Render de filas
|--------------------------------------------------------------------------
*/

function mostrarEstadoCargaTiposDocumento() {
    if (tablaTiposDocumentoBody) {
        tablaTiposDocumentoBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando tipos de documento...</span>
                </td>
            </tr>
        `;
    }
    if (totalTiposDocumento) totalTiposDocumento.textContent = 'Consultando tipos de documento...';
    if (resumenTiposDocumento) resumenTiposDocumento.textContent = 'Cargando registros...';
}

function mostrarEstadoErrorTiposDocumento(mensaje) {
    if (tablaTiposDocumentoBody) {
        tablaTiposDocumentoBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-regular fa-circle-xmark" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }
    if (totalTiposDocumento) totalTiposDocumento.textContent = 'Error al consultar tipos de documento';
    if (resumenTiposDocumento) resumenTiposDocumento.textContent = 'No se pudo cargar la información.';
}

function renderizarTiposDocumento(registros) {
    if (!tablaTiposDocumentoBody) return;

    if (registros.length === 0) {
        tablaTiposDocumentoBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron tipos de documento.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaTiposDocumentoBody.innerHTML = registros.map((registro) => crearFilaTipoDocumento(registro)).join('');
}

function crearFilaTipoDocumento(registro) {
    const activo = String(registro.tipo_dociden_estado) === '1';
    const accionEstado = activo ? 'Desactivar' : 'Activar';
    const iconoEstado = activo ? 'fa-solid fa-ban' : 'fa-solid fa-check';
    const claseEstado = activo ? 'status-badge--active' : 'status-badge--inactive';
    const id = escaparHtml(registro.tipo_dociden_id);
    const nombre = escaparHtml(registro.tipo_dociden_nombre || '-');

    return `
        <tr>
            <td class="column-id"><strong>${id}</strong></td>
            <td class="category-name">${nombre}</td>
            <td>${escaparHtml(registro.tipo_dociden_abreviatura || '-')}</td>
            <td>${Number(registro.tipo_dociden_long_min) === Number(registro.tipo_dociden_long_max) ? Number(registro.tipo_dociden_long_min) : `${Number(registro.tipo_dociden_long_min)} a ${Number(registro.tipo_dociden_long_max)}`}</td>
            <td><span class="status-badge status-badge--neutral">${String(registro.tipo_dociden_solo_numeros) === '1' ? 'Solo números' : 'Letras y números'}</span></td>
            <td><span class="status-badge ${claseEstado}">${activo ? 'Activo' : 'Inactivo'}</span></td>
            <td class="column-actions">
                <div class="row-actions row-actions--inline">
                    <button type="button" class="row-actions-button" data-action="editar-tipo-documento" data-id="${id}" title="Editar tipo de documento" aria-label="Editar ${nombre}">
                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="row-actions-button ${activo ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}" data-action="estado-tipo-documento" data-id="${id}" title="${accionEstado}" aria-label="${accionEstado} ${nombre}">
                        <i class="${iconoEstado}" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar-tipo-documento" data-id="${id}" title="Eliminar tipo de documento" aria-label="Eliminar ${nombre}">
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

function abrirModalNuevoTipoDocumento() {
    if (!modalTipoDocumento || !formTipoDocumento) return;

    focoAntesModalTipoDocumento = document.activeElement;

    formTipoDocumento.reset();
    limpiarErroresTipoDocumento();

    modoFormularioTipoDocumento.value = 'crear';
    tipoDocumentoId.disabled = false;
    tipoDocumentoMin.value = 1;
    tipoDocumentoMax.value = 20;
    tipoDocumentoSoloNumeros.checked = false;
    tituloModalTipoDocumento.textContent = 'Nuevo tipo de documento';
    cambiarEstadoBotonGuardarTipoDocumento(false);

    mostrarModalTipoDocumento();
}

function abrirModalEditarTipoDocumento(id) {
    const registro = registrosTiposDocumento.find((t) => t.tipo_dociden_id === id);
    if (!registro || !modalTipoDocumento || !formTipoDocumento) return;

    focoAntesModalTipoDocumento = document.activeElement;

    formTipoDocumento.reset();
    limpiarErroresTipoDocumento();

    modoFormularioTipoDocumento.value = 'actualizar';
    tipoDocumentoId.value = registro.tipo_dociden_id;
    tipoDocumentoId.disabled = true; // tipo_dociden_id es la PK: no se puede modificar al editar
    tipoDocumentoNombre.value = registro.tipo_dociden_nombre || '';
    tipoDocumentoAbreviatura.value = registro.tipo_dociden_abreviatura || '';
    tipoDocumentoMin.value = registro.tipo_dociden_long_min ?? 1;
    tipoDocumentoMax.value = registro.tipo_dociden_long_max ?? 20;
    tipoDocumentoSoloNumeros.checked = String(registro.tipo_dociden_solo_numeros) === '1';

    tituloModalTipoDocumento.textContent = 'Editar tipo de documento';
    cambiarEstadoBotonGuardarTipoDocumento(false);

    mostrarModalTipoDocumento();
}

function mostrarModalTipoDocumento() {
    modalTipoDocumento.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => (modoFormularioTipoDocumento.value === 'crear' ? tipoDocumentoId : tipoDocumentoNombre)?.focus(), 0);
}

function cerrarModalTipoDocumento() {
    if (!modalTipoDocumento) return;

    modalTipoDocumento.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (focoAntesModalTipoDocumento instanceof HTMLElement) {
        focoAntesModalTipoDocumento.focus();
    }
}

async function manejarSubmitTipoDocumento(evento) {
    evento.preventDefault();
    limpiarErroresTipoDocumento();

    const esNuevo = modoFormularioTipoDocumento.value === 'crear';
    const payload = {
        tipo_dociden_id: tipoDocumentoId.value.trim().toUpperCase(),
        tipo_dociden_nombre: tipoDocumentoNombre.value.replace(/\s+/g, ' ').trim(),
        tipo_dociden_abreviatura: tipoDocumentoAbreviatura.value.trim().toUpperCase(),
        tipo_dociden_long_min: Number(tipoDocumentoMin.value),
        tipo_dociden_long_max: Number(tipoDocumentoMax.value),
        tipo_dociden_solo_numeros: tipoDocumentoSoloNumeros.checked
    };

    let formularioValido = true;

    if (esNuevo && payload.tipo_dociden_id === '') {
        mostrarErrorCampoTipoDocumento(tipoDocumentoId, errorTipoDocumentoId, 'Ingresa el código.');
        formularioValido = false;
    }

    if (payload.tipo_dociden_nombre === '') {
        mostrarErrorCampoTipoDocumento(tipoDocumentoNombre, errorTipoDocumentoNombre, 'Ingresa el nombre.');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormularioTipoDocumento('Revisa los campos señalados.');
        return;
    }

    cambiarEstadoBotonGuardarTipoDocumento(true);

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
            mostrarErroresApiTipoDocumento(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo guardar el tipo de documento.');
        }

        cerrarModalTipoDocumento();
        await cargarTiposDocumento();
    } catch (error) {
        console.error('Error al guardar el tipo de documento:', error);
        mostrarMensajeFormularioTipoDocumento(error.message || 'No se pudo guardar el tipo de documento.');
    } finally {
        cambiarEstadoBotonGuardarTipoDocumento(false);
    }
}

function mostrarErroresApiTipoDocumento(errors) {
    if (errors.tipo_dociden_id) mostrarErrorCampoTipoDocumento(tipoDocumentoId, errorTipoDocumentoId, errors.tipo_dociden_id);
    if (errors.tipo_dociden_nombre) mostrarErrorCampoTipoDocumento(tipoDocumentoNombre, errorTipoDocumentoNombre, errors.tipo_dociden_nombre);
    if (errors.tipo_dociden_abreviatura) mostrarErrorCampoTipoDocumento(tipoDocumentoAbreviatura, errorTipoDocumentoAbreviatura, errors.tipo_dociden_abreviatura);
    if (errors.tipo_dociden_long_min) mostrarErrorCampoTipoDocumento(tipoDocumentoMin, errorTipoDocumentoMin, errors.tipo_dociden_long_min);
    if (errors.tipo_dociden_long_max) mostrarErrorCampoTipoDocumento(tipoDocumentoMax, errorTipoDocumentoMax, errors.tipo_dociden_long_max);
}

function mostrarErrorCampoTipoDocumento(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');
    if (contenedorError) contenedorError.textContent = mensaje;
}

function limpiarErroresTipoDocumento() {
    [tipoDocumentoId, tipoDocumentoNombre, tipoDocumentoAbreviatura, tipoDocumentoMin, tipoDocumentoMax].forEach((campo) => campo?.classList.remove('is-invalid'));
    [errorTipoDocumentoId, errorTipoDocumentoNombre, errorTipoDocumentoAbreviatura, errorTipoDocumentoMin, errorTipoDocumentoMax].forEach((contenedor) => {
        if (contenedor) contenedor.textContent = '';
    });

    if (mensajeFormularioTipoDocumento) {
        mensajeFormularioTipoDocumento.textContent = '';
        mensajeFormularioTipoDocumento.hidden = true;
    }
}

function mostrarMensajeFormularioTipoDocumento(mensaje) {
    if (!mensajeFormularioTipoDocumento) return;
    mensajeFormularioTipoDocumento.textContent = mensaje;
    mensajeFormularioTipoDocumento.hidden = false;
}

function cambiarEstadoBotonGuardarTipoDocumento(guardando) {
    if (!btnGuardarTipoDocumento) return;

    btnGuardarTipoDocumento.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título del
    // modal, así que el botón no repite el nombre del tipo de documento.
    const texto = guardando ? 'Guardando...' : 'Aceptar';
    if (textoBtnGuardarTipoDocumento) textoBtnGuardarTipoDocumento.textContent = texto;
    btnGuardarTipoDocumento.setAttribute('title', texto);
    if (iconoBtnGuardarTipoDocumento) {
        iconoBtnGuardarTipoDocumento.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Modal cambiar estado
|--------------------------------------------------------------------------
*/

function abrirModalEstadoTipoDocumento(id) {
    const registro = registrosTiposDocumento.find((t) => t.tipo_dociden_id === id);
    if (!registro || !modalEstadoTipoDocumento) return;

    const activo = String(registro.tipo_dociden_estado) === '1';

    tipoDocumentoEstadoId.value = registro.tipo_dociden_id;
    descripcionModalEstadoTipoDocumento.textContent = activo
        ? `¿Deseas desactivar el tipo de documento "${registro.tipo_dociden_nombre}"?`
        : `¿Deseas activar el tipo de documento "${registro.tipo_dociden_nombre}"?`;

    if (textoBtnConfirmarEstadoTipoDocumento) {
        textoBtnConfirmarEstadoTipoDocumento.textContent = activo ? 'Desactivar' : 'Activar';
    }

    limpiarMensajeEstadoTipoDocumento();
    modalEstadoTipoDocumento.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => btnConfirmarEstadoTipoDocumento?.focus(), 0);
}

function cerrarModalEstadoTipoDocumento(forzarCierre = false) {
    if (btnConfirmarEstadoTipoDocumento?.disabled && !forzarCierre) return;
    if (!modalEstadoTipoDocumento) return;

    modalEstadoTipoDocumento.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEstadoTipoDocumento();
    tipoDocumentoEstadoId.value = '';
}

async function confirmarCambioEstadoTipoDocumento() {
    const id = tipoDocumentoEstadoId.value;
    if (!id) {
        mostrarMensajeEstadoTipoDocumento('No se pudo identificar el registro.');
        return;
    }

    limpiarMensajeEstadoTipoDocumento();
    cambiarEstadoBotonConfirmacionEstadoTipoDocumento(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=cambiar_estado`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ tipo_dociden_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cambiar el estado del tipo de documento.');
        }

        cerrarModalEstadoTipoDocumento(true);
        await cargarTiposDocumento();
    } catch (error) {
        console.error('Error al cambiar el estado del tipo de documento:', error);
        mostrarMensajeEstadoTipoDocumento(error.message || 'No se pudo cambiar el estado del tipo de documento.');
    } finally {
        cambiarEstadoBotonConfirmacionEstadoTipoDocumento(false);
    }
}

function cambiarEstadoBotonConfirmacionEstadoTipoDocumento(procesando) {
    if (btnConfirmarEstadoTipoDocumento) btnConfirmarEstadoTipoDocumento.disabled = procesando;
}

function mostrarMensajeEstadoTipoDocumento(mensaje) {
    if (!mensajeEstadoTipoDocumento) return;
    mensajeEstadoTipoDocumento.textContent = mensaje;
    mensajeEstadoTipoDocumento.hidden = false;
}

function limpiarMensajeEstadoTipoDocumento() {
    if (!mensajeEstadoTipoDocumento) return;
    mensajeEstadoTipoDocumento.textContent = '';
    mensajeEstadoTipoDocumento.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Modal eliminar
|--------------------------------------------------------------------------
*/

function abrirModalEliminarTipoDocumento(id) {
    const registro = registrosTiposDocumento.find((t) => t.tipo_dociden_id === id);
    if (!registro || !modalEliminarTipoDocumento) return;

    tipoDocumentoEliminarId.value = registro.tipo_dociden_id;
    descripcionModalEliminarTipoDocumento.textContent = `¿Deseas eliminar el tipo de documento "${registro.tipo_dociden_nombre}"?`;

    limpiarMensajeEliminarTipoDocumento();
    modalEliminarTipoDocumento.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => btnConfirmarEliminarTipoDocumento?.focus(), 0);
}

function cerrarModalEliminarTipoDocumento(forzarCierre = false) {
    if (btnConfirmarEliminarTipoDocumento?.disabled && !forzarCierre) return;
    if (!modalEliminarTipoDocumento) return;

    modalEliminarTipoDocumento.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEliminarTipoDocumento();
    tipoDocumentoEliminarId.value = '';
}

async function confirmarEliminacionTipoDocumento() {
    const id = tipoDocumentoEliminarId.value;
    if (!id) {
        mostrarMensajeEliminarTipoDocumento('No se pudo identificar el registro.');
        return;
    }

    limpiarMensajeEliminarTipoDocumento();
    cambiarEstadoBotonEliminarTipoDocumento(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=eliminar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ tipo_dociden_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar el tipo de documento.');
        }

        cerrarModalEliminarTipoDocumento(true);
        await cargarTiposDocumento();
    } catch (error) {
        console.error('Error al eliminar el tipo de documento:', error);
        mostrarMensajeEliminarTipoDocumento(error.message || 'No se pudo eliminar el tipo de documento.');
    } finally {
        cambiarEstadoBotonEliminarTipoDocumento(false);
    }
}

function cambiarEstadoBotonEliminarTipoDocumento(procesando) {
    if (!btnConfirmarEliminarTipoDocumento) return;

    btnConfirmarEliminarTipoDocumento.disabled = procesando;

    if (textoBtnConfirmarEliminarTipoDocumento) {
        textoBtnConfirmarEliminarTipoDocumento.textContent = procesando ? 'Eliminando...' : 'Eliminar';
    }
}

function mostrarMensajeEliminarTipoDocumento(mensaje) {
    if (!mensajeEliminarTipoDocumento) return;
    mensajeEliminarTipoDocumento.textContent = mensaje;
    mensajeEliminarTipoDocumento.hidden = false;
}

function limpiarMensajeEliminarTipoDocumento() {
    if (!mensajeEliminarTipoDocumento) return;
    mensajeEliminarTipoDocumento.textContent = '';
    mensajeEliminarTipoDocumento.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/
})();
