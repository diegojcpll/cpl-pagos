'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Conceptos de cobro -- listado plano (catálogo simple, sin maestro/
| detalle). Consume api/concepto_cobro.php, que delega en
| App\Pagos\Services\ConceptoCobroService (Controller -> Service ->
| Repository). Mismo motor de paginación/filtros que forma_pago.js.
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/pagos/administrar/conceptos_cobro`;

const registrosConceptosCobro = [];

let conceptosCobroFiltradosActuales = [];
let paginaActualConceptosCobro = 1;
let registrosPorPaginaConceptosCobro = 5;

const tablaConceptosCobroBody = document.getElementById('tablaConceptosCobroBody');
const totalConceptosCobro = document.getElementById('totalConceptosCobro');
const resumenConceptosCobro = document.getElementById('resumenConceptosCobro');
const buscarConceptoCobroInput = document.getElementById('buscarConceptoCobro');
const filtrarEstadoConceptoCobroSelect = document.getElementById('filtrarEstadoConceptoCobro');
const btnLimpiarFiltrosConceptoCobro = document.getElementById('btnLimpiarFiltrosConceptoCobro');
const registrosPorPaginaConceptosCobroSelect = document.getElementById('registrosPorPaginaConceptosCobro');
const registrosPorPaginaConceptosCobroInferiorSelect = document.getElementById('registrosPorPaginaConceptosCobroInferior');
const btnNuevoConceptoCobro = document.getElementById('btnNuevoConceptoCobro');

const modalConceptoCobro = document.getElementById('modalConceptoCobro');
const formConceptoCobro = document.getElementById('formConceptoCobro');
const modoFormularioConceptoCobro = document.getElementById('modoFormularioConceptoCobro');
const conceptoCobroId = document.getElementById('conceptoCobroId');
const conceptoCobroCodigo = document.getElementById('conceptoCobroCodigo');
const conceptoCobroNombre = document.getElementById('conceptoCobroNombre');
const conceptoCobroDescripcion = document.getElementById('conceptoCobroDescripcion');
const conceptoCobroAfectoIgv = document.getElementById('conceptoCobroAfectoIgv');
const tituloModalConceptoCobro = document.getElementById('tituloModalConceptoCobro');
const textoBtnGuardarConceptoCobro = document.getElementById('textoBtnGuardarConceptoCobro');
const btnGuardarConceptoCobro = document.getElementById('btnGuardarConceptoCobro');
const iconoBtnGuardarConceptoCobro = document.getElementById('iconoBtnGuardarConceptoCobro');
const mensajeFormularioConceptoCobro = document.getElementById('mensajeFormularioConceptoCobro');
const errorConceptoCobroCodigo = document.getElementById('errorConceptoCobroCodigo');
const errorConceptoCobroNombre = document.getElementById('errorConceptoCobroNombre');
const errorConceptoCobroDescripcion = document.getElementById('errorConceptoCobroDescripcion');
// Regla del Estatuto del concepto (concepto_regla)
const conceptoCobroTieneRegla = document.getElementById('conceptoCobroTieneRegla');
const conceptoCobroPctUit = document.getElementById('conceptoCobroPctUit');
const conceptoCobroPctNacional = document.getElementById('conceptoCobroPctNacional');
const conceptoCobroBase = document.getElementById('conceptoCobroBase');
const errorConceptoCobroPctUit = document.getElementById('errorConceptoCobroPctUit');
const errorConceptoCobroPctNacional = document.getElementById('errorConceptoCobroPctNacional');
const errorConceptoCobroBase = document.getElementById('errorConceptoCobroBase');

// Los campos de la regla solo se muestran con el interruptor «Regla del Estatuto» encendido
function alternarCamposRegla() {
    const activa = Boolean(conceptoCobroTieneRegla?.checked);
    [conceptoCobroPctUit, conceptoCobroPctNacional, conceptoCobroBase].forEach((campo) => {
        const grupo = campo?.closest('.maintenance-form__group');
        if (grupo) grupo.hidden = !activa;
    });
}

// Texto corto de la regla para la tabla: «10 % UIT · 100 % Nacional»
function resumenRegla(registro) {
    if (!registro.tiene_regla) return '';
    const partes = [];
    if (registro.rg_pct_uit !== null) partes.push(`${Number(registro.rg_pct_uit).toLocaleString('es-PE', {maximumFractionDigits: 3})} % UIT`);
    if (registro.rg_pct_nacional !== null) partes.push(`${Number(registro.rg_pct_nacional).toLocaleString('es-PE', {maximumFractionDigits: 2})} % Nacional`);
    return partes.join(' · ');
}

const modalEstadoConceptoCobro = document.getElementById('modalEstadoConceptoCobro');
const descripcionModalEstadoConceptoCobro = document.getElementById('descripcionModalEstadoConceptoCobro');
const conceptoCobroEstadoId = document.getElementById('conceptoCobroEstadoId');
const mensajeEstadoConceptoCobro = document.getElementById('mensajeEstadoConceptoCobro');
const btnConfirmarEstadoConceptoCobro = document.getElementById('btnConfirmarEstadoConceptoCobro');
const textoBtnConfirmarEstadoConceptoCobro = document.getElementById('textoBtnConfirmarEstadoConceptoCobro');

const modalEliminarConceptoCobro = document.getElementById('modalEliminarConceptoCobro');
const descripcionModalEliminarConceptoCobro = document.getElementById('descripcionModalEliminarConceptoCobro');
const conceptoCobroEliminarId = document.getElementById('conceptoCobroEliminarId');
const mensajeEliminarConceptoCobro = document.getElementById('mensajeEliminarConceptoCobro');
const btnConfirmarEliminarConceptoCobro = document.getElementById('btnConfirmarEliminarConceptoCobro');
const textoBtnConfirmarEliminarConceptoCobro = document.getElementById('textoBtnConfirmarEliminarConceptoCobro');

let focoAntesModalConceptoCobro = null;

inicializarConceptosCobro();

function inicializarConceptosCobro() {
    cargarConceptosCobro();
    configurarEventosConceptoCobro();
}

function configurarEventosConceptoCobro() {
    document.addEventListener('click', controlarClickPaginacionConceptosCobro);

    buscarConceptoCobroInput?.addEventListener('input', () => {
        paginaActualConceptosCobro = 1;
        aplicarFiltrosConceptoCobro();
    });

    filtrarEstadoConceptoCobroSelect?.addEventListener('change', () => {
        paginaActualConceptosCobro = 1;
        aplicarFiltrosConceptoCobro();
    });

    btnLimpiarFiltrosConceptoCobro?.addEventListener('click', limpiarFiltrosConceptoCobro);
    registrosPorPaginaConceptosCobroSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaConceptosCobro);
    registrosPorPaginaConceptosCobroInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaConceptosCobro);

    btnNuevoConceptoCobro?.addEventListener('click', abrirModalNuevoConceptoCobro);
    document.getElementById('btnCerrarModalConceptoCobro')?.addEventListener('click', cerrarModalConceptoCobro);
    document.getElementById('btnCancelarConceptoCobro')?.addEventListener('click', cerrarModalConceptoCobro);
    modalConceptoCobro?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="concepto-cobro"]')) cerrarModalConceptoCobro();
    });

    formConceptoCobro?.addEventListener('submit', manejarSubmitConceptoCobro);
    conceptoCobroTieneRegla?.addEventListener('change', alternarCamposRegla);
    [conceptoCobroCodigo, conceptoCobroNombre, conceptoCobroDescripcion].forEach((campo) => {
        campo?.addEventListener('input', () => campo.classList.remove('is-invalid'));
    });

    document.getElementById('btnCerrarModalEstadoConceptoCobro')?.addEventListener('click', cerrarModalEstadoConceptoCobro);
    document.getElementById('btnCancelarEstadoConceptoCobro')?.addEventListener('click', cerrarModalEstadoConceptoCobro);
    btnConfirmarEstadoConceptoCobro?.addEventListener('click', confirmarCambioEstadoConceptoCobro);
    modalEstadoConceptoCobro?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="estado-concepto-cobro"]')) cerrarModalEstadoConceptoCobro();
    });

    document.getElementById('btnCerrarModalEliminarConceptoCobro')?.addEventListener('click', cerrarModalEliminarConceptoCobro);
    document.getElementById('btnCancelarEliminarConceptoCobro')?.addEventListener('click', cerrarModalEliminarConceptoCobro);
    btnConfirmarEliminarConceptoCobro?.addEventListener('click', confirmarEliminacionConceptoCobro);
    modalEliminarConceptoCobro?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="eliminar-concepto-cobro"]')) cerrarModalEliminarConceptoCobro();
    });

    document.addEventListener('click', (evento) => {
        const accion = evento.target.closest('[data-action]');
        if (!accion) return;

        const id = Number(accion.dataset.id);
        const tipoAccion = accion.dataset.action;

        if (tipoAccion === 'editar-concepto-cobro') {
            abrirModalEditarConceptoCobro(id);
        } else if (tipoAccion === 'estado-concepto-cobro') {
            abrirModalEstadoConceptoCobro(id);
        } else if (tipoAccion === 'eliminar-concepto-cobro') {
            abrirModalEliminarConceptoCobro(id);
        }
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') return;

        if (modalEliminarConceptoCobro && !modalEliminarConceptoCobro.hidden) {
            cerrarModalEliminarConceptoCobro();
            return;
        }
        if (modalEstadoConceptoCobro && !modalEstadoConceptoCobro.hidden) {
            cerrarModalEstadoConceptoCobro();
            return;
        }
        if (modalConceptoCobro && !modalConceptoCobro.hidden) {
            cerrarModalConceptoCobro();
        }
    });
}

/*
|--------------------------------------------------------------------------
| Carga y filtros
|--------------------------------------------------------------------------
*/

async function cargarConceptosCobro() {
    mostrarEstadoCargaConceptosCobro();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los conceptos de cobro.');
        }

        registrosConceptosCobro.length = 0;
        (Array.isArray(resultado.data) ? resultado.data : []).forEach((item) => registrosConceptosCobro.push(item));
        aplicarFiltrosConceptoCobro();
    } catch (error) {
        console.error('Error al cargar conceptos de cobro:', error);
        mostrarEstadoErrorConceptosCobro(error.message || 'No se pudieron cargar los conceptos de cobro.');
    }
}

function limpiarFiltrosConceptoCobro() {
    if (buscarConceptoCobroInput) buscarConceptoCobroInput.value = '';
    if (filtrarEstadoConceptoCobroSelect) filtrarEstadoConceptoCobroSelect.value = '';

    paginaActualConceptosCobro = 1;
    aplicarFiltrosConceptoCobro();
}

function aplicarFiltrosConceptoCobro() {
    const textoBusqueda = normalizarTexto(buscarConceptoCobroInput?.value ?? '');
    const estadoSeleccionado = String(filtrarEstadoConceptoCobroSelect?.value ?? '');

    conceptosCobroFiltradosActuales = registrosConceptosCobro.filter((registro) => {
        const texto = normalizarTexto(`${registro.conc_codigo} ${registro.conc_nombre}`);
        const coincideBusqueda = textoBusqueda === '' || texto.includes(textoBusqueda);
        const coincideEstado = estadoSeleccionado === '' || String(registro.conc_estado) === estadoSeleccionado;
        return coincideBusqueda && coincideEstado;
    });

    const totalPaginas = obtenerTotalPaginasConceptosCobro();
    if (paginaActualConceptosCobro > totalPaginas) {
        paginaActualConceptosCobro = Math.max(totalPaginas, 1);
    }

    renderizarPaginaConceptosCobro();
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

function controlarCambioRegistrosPorPaginaConceptosCobro(evento) {
    const valor = String(evento?.target?.value ?? registrosPorPaginaConceptosCobroSelect?.value ?? 'todos');

    registrosPorPaginaConceptosCobro = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaConceptosCobroSelect) registrosPorPaginaConceptosCobroSelect.value = valor;
    if (registrosPorPaginaConceptosCobroInferiorSelect) registrosPorPaginaConceptosCobroInferiorSelect.value = valor;

    paginaActualConceptosCobro = 1;
    renderizarPaginaConceptosCobro();
}

function renderizarPaginaConceptosCobro() {
    const totalResultados = conceptosCobroFiltradosActuales.length;
    const totalPaginas = obtenerTotalPaginasConceptosCobro();

    if (paginaActualConceptosCobro > totalPaginas) {
        paginaActualConceptosCobro = Math.max(totalPaginas, 1);
    }

    let registrosPagina = conceptosCobroFiltradosActuales;

    if (registrosPorPaginaConceptosCobro !== 'todos') {
        const limite = Number(registrosPorPaginaConceptosCobro);
        const inicio = (paginaActualConceptosCobro - 1) * limite;
        registrosPagina = conceptosCobroFiltradosActuales.slice(inicio, inicio + limite);
    }

    renderizarConceptosCobro(registrosPagina);
    actualizarContadoresConceptosCobro(totalResultados, registrosConceptosCobro.length);
    renderizarPaginacionConceptosCobro(totalPaginas);
}

function obtenerTotalPaginasConceptosCobro() {
    if (registrosPorPaginaConceptosCobro === 'todos') return 1;

    const limite = Number(registrosPorPaginaConceptosCobro);
    if (limite <= 0) return 1;

    return Math.max(1, Math.ceil(conceptosCobroFiltradosActuales.length / limite));
}

function cambiarPaginaConceptosCobro(pagina) {
    const totalPaginas = obtenerTotalPaginasConceptosCobro();
    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualConceptosCobro) return;

    paginaActualConceptosCobro = pagina;
    renderizarPaginaConceptosCobro();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionConceptosCobro(totalPaginas) {
    const contenedorSuperior = document.getElementById('paginacionConceptosCobroSuperior');
    const contenedorInferior = document.getElementById('paginacionConceptosCobroInferior');
    const html = crearControlesPaginacionConceptosCobro(totalPaginas);

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionConceptosCobro(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesConceptosCobro(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActualConceptosCobro;

        return `<button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}" data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}>${pagina}</button>`;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualConceptosCobro - 1}" aria-label="Página anterior" title="Página anterior" ${paginaActualConceptosCobro <= 1 ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>
        ${botones}
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualConceptosCobro + 1}" aria-label="Página siguiente" title="Página siguiente" ${paginaActualConceptosCobro >= paginasDisponibles ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
    `;
}

function obtenerPaginasVisiblesConceptosCobro(totalPaginas) {
    if (totalPaginas <= 5) {
        return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    }
    if (paginaActualConceptosCobro <= 3) return [1, 2, 3, '...', totalPaginas];
    if (paginaActualConceptosCobro >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    return [1, '...', paginaActualConceptosCobro, '...', totalPaginas];
}

function controlarClickPaginacionConceptosCobro(evento) {
    const boton = evento.target.closest('[data-pagination-page]');
    if (!boton || boton.disabled) return;
    cambiarPaginaConceptosCobro(Number(boton.dataset.paginationPage));
}

function actualizarContadoresConceptosCobro(cantidadFiltrada, cantidadTotal) {
    if (totalConceptosCobro) {
        totalConceptosCobro.textContent = cantidadFiltrada === 1
            ? 'Se encontró 1 concepto de cobro.'
            : `Se encontraron ${cantidadFiltrada} conceptos de cobro.`;
    }

    if (!resumenConceptosCobro) return;

    if (cantidadFiltrada === 0) {
        resumenConceptosCobro.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaConceptosCobro === 'todos') {
        resumenConceptosCobro.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaConceptosCobro);
    const inicio = (paginaActualConceptosCobro - 1) * limite + 1;
    const fin = Math.min(paginaActualConceptosCobro * limite, cantidadFiltrada);
    resumenConceptosCobro.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

/*
|--------------------------------------------------------------------------
| Render de filas
|--------------------------------------------------------------------------
*/

function mostrarEstadoCargaConceptosCobro() {
    if (tablaConceptosCobroBody) {
        tablaConceptosCobroBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando conceptos de cobro...</span>
                </td>
            </tr>
        `;
    }
    if (totalConceptosCobro) totalConceptosCobro.textContent = 'Consultando conceptos de cobro...';
    if (resumenConceptosCobro) resumenConceptosCobro.textContent = 'Cargando registros...';
}

function mostrarEstadoErrorConceptosCobro(mensaje) {
    if (tablaConceptosCobroBody) {
        tablaConceptosCobroBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-regular fa-circle-xmark" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }
    if (totalConceptosCobro) totalConceptosCobro.textContent = 'Error al consultar conceptos de cobro';
    if (resumenConceptosCobro) resumenConceptosCobro.textContent = 'No se pudo cargar la información.';
}

function renderizarConceptosCobro(registros) {
    if (!tablaConceptosCobroBody) return;

    if (registros.length === 0) {
        tablaConceptosCobroBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron conceptos de cobro.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaConceptosCobroBody.innerHTML = registros.map((registro) => crearFilaConceptoCobro(registro)).join('');
}

function crearFilaConceptoCobro(registro) {
    const activo = String(registro.conc_estado) === '1';
    const accionEstado = activo ? 'Desactivar' : 'Activar';
    const iconoEstado = activo ? 'fa-solid fa-ban' : 'fa-solid fa-check';
    const claseEstado = activo ? 'status-badge--active' : 'status-badge--inactive';
    const nombre = escaparHtml(registro.conc_nombre || '-');

    return `
        <tr>
            <td class="column-id">${registro.conc_id}</td>
            <td class="category-name">${nombre}${registro.tiene_regla ? `<br><small class="maintenance-form__help" title="${escaparHtml(registro.rg_base)}"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i> ${escaparHtml(resumenRegla(registro))}</small>` : ''}</td>
            <td>${escaparHtml(registro.conc_codigo)}</td>
            <td>${escaparHtml(registro.conc_descripcion || '-')}</td>
            <td><span class="status-badge ${claseEstado}">${activo ? 'Activo' : 'Inactivo'}</span></td>
            <td class="column-actions">
                <div class="row-actions row-actions--inline">
                    <button type="button" class="row-actions-button" data-action="editar-concepto-cobro" data-id="${registro.conc_id}" title="Editar concepto" aria-label="Editar ${nombre}">
                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="row-actions-button ${activo ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}" data-action="estado-concepto-cobro" data-id="${registro.conc_id}" title="${accionEstado}" aria-label="${accionEstado} ${nombre}">
                        <i class="${iconoEstado}" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar-concepto-cobro" data-id="${registro.conc_id}" title="Eliminar concepto" aria-label="Eliminar ${nombre}">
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

function abrirModalNuevoConceptoCobro() {
    if (!modalConceptoCobro || !formConceptoCobro) return;

    focoAntesModalConceptoCobro = document.activeElement;

    formConceptoCobro.reset();
    limpiarErroresConceptoCobro();

    modoFormularioConceptoCobro.value = 'crear';
    conceptoCobroId.value = '';
    alternarCamposRegla();
    tituloModalConceptoCobro.textContent = 'Nuevo concepto de cobro';
    cambiarEstadoBotonGuardarConceptoCobro(false);

    mostrarModalConceptoCobro();
}

function abrirModalEditarConceptoCobro(id) {
    const registro = registrosConceptosCobro.find((c) => Number(c.conc_id) === id);
    if (!registro || !modalConceptoCobro || !formConceptoCobro) return;

    focoAntesModalConceptoCobro = document.activeElement;

    formConceptoCobro.reset();
    limpiarErroresConceptoCobro();

    modoFormularioConceptoCobro.value = 'actualizar';
    conceptoCobroId.value = String(registro.conc_id);
    conceptoCobroCodigo.value = registro.conc_codigo || '';
    conceptoCobroNombre.value = registro.conc_nombre || '';
    conceptoCobroDescripcion.value = registro.conc_descripcion || '';
    conceptoCobroAfectoIgv.checked = String(registro.conc_afecto_igv) === '1';
    conceptoCobroTieneRegla.checked = Boolean(registro.tiene_regla);
    conceptoCobroPctUit.value = registro.rg_pct_uit ?? '';
    conceptoCobroPctNacional.value = registro.rg_pct_nacional ?? '';
    conceptoCobroBase.value = registro.rg_base || '';
    alternarCamposRegla();

    tituloModalConceptoCobro.textContent = 'Editar concepto de cobro';
    cambiarEstadoBotonGuardarConceptoCobro(false);

    mostrarModalConceptoCobro();
}

function mostrarModalConceptoCobro() {
    modalConceptoCobro.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => conceptoCobroCodigo?.focus(), 0);
}

function cerrarModalConceptoCobro() {
    if (!modalConceptoCobro) return;

    modalConceptoCobro.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (focoAntesModalConceptoCobro instanceof HTMLElement) {
        focoAntesModalConceptoCobro.focus();
    }
}

async function manejarSubmitConceptoCobro(evento) {
    evento.preventDefault();
    limpiarErroresConceptoCobro();

    const esNuevo = modoFormularioConceptoCobro.value === 'crear';
    const payload = {
        conc_id: Number(conceptoCobroId.value || 0),
        conc_codigo: conceptoCobroCodigo.value.trim(),
        conc_nombre: conceptoCobroNombre.value.replace(/\s+/g, ' ').trim(),
        conc_descripcion: conceptoCobroDescripcion.value.replace(/\s+/g, ' ').trim(),
        conc_afecto_igv: conceptoCobroAfectoIgv.checked ? 1 : 0,
        // Apagado = se quita la regla del concepto
        rg_activa: conceptoCobroTieneRegla.checked ? 1 : 0,
        rg_pct_uit: conceptoCobroPctUit.value.trim(),
        rg_pct_nacional: conceptoCobroPctNacional.value.trim(),
        rg_base: conceptoCobroBase.value.replace(/\s+/g, ' ').trim()
    };

    let formularioValido = true;

    if (payload.conc_codigo === '') {
        mostrarErrorCampoConceptoCobro(conceptoCobroCodigo, errorConceptoCobroCodigo, 'Ingresa el código.');
        formularioValido = false;
    }

    if (payload.conc_nombre === '') {
        mostrarErrorCampoConceptoCobro(conceptoCobroNombre, errorConceptoCobroNombre, 'Ingresa el nombre.');
        formularioValido = false;
    }

    if (payload.rg_activa) {
        const fueraDeRango = (valor) => valor !== '' && !(Number(valor) > 0 && Number(valor) <= 100);
        if (fueraDeRango(payload.rg_pct_uit)) {
            mostrarErrorCampoConceptoCobro(conceptoCobroPctUit, errorConceptoCobroPctUit, 'Debe ser mayor a 0 y como máximo 100 %.');
            formularioValido = false;
        }
        if (fueraDeRango(payload.rg_pct_nacional)) {
            mostrarErrorCampoConceptoCobro(conceptoCobroPctNacional, errorConceptoCobroPctNacional, 'Debe ser mayor a 0 y como máximo 100 %.');
            formularioValido = false;
        }
        if (payload.rg_pct_uit === '' && payload.rg_pct_nacional === '') {
            mostrarErrorCampoConceptoCobro(conceptoCobroPctUit, errorConceptoCobroPctUit, 'Indica el % de la UIT, el % para el Consejo Nacional o ambos.');
            formularioValido = false;
        }
        if (payload.rg_base.length < 5) {
            mostrarErrorCampoConceptoCobro(conceptoCobroBase, errorConceptoCobroBase, 'Indica la base legal (por ejemplo «Reglamento Art. 75»).');
            formularioValido = false;
        }
    }

    if (!formularioValido) {
        mostrarMensajeFormularioConceptoCobro('Revisa los campos señalados.');
        return;
    }

    cambiarEstadoBotonGuardarConceptoCobro(true);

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
            mostrarErroresApiConceptoCobro(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo guardar el concepto de cobro.');
        }

        cerrarModalConceptoCobro();
        await cargarConceptosCobro();
    } catch (error) {
        console.error('Error al guardar el concepto de cobro:', error);
        mostrarMensajeFormularioConceptoCobro(error.message || 'No se pudo guardar el concepto de cobro.');
    } finally {
        cambiarEstadoBotonGuardarConceptoCobro(false);
    }
}

function mostrarErroresApiConceptoCobro(errors) {
    if (errors.conc_codigo) mostrarErrorCampoConceptoCobro(conceptoCobroCodigo, errorConceptoCobroCodigo, errors.conc_codigo);
    if (errors.conc_nombre) mostrarErrorCampoConceptoCobro(conceptoCobroNombre, errorConceptoCobroNombre, errors.conc_nombre);
    if (errors.conc_descripcion) mostrarErrorCampoConceptoCobro(conceptoCobroDescripcion, errorConceptoCobroDescripcion, errors.conc_descripcion);
    if (errors.rg_pct_uit) mostrarErrorCampoConceptoCobro(conceptoCobroPctUit, errorConceptoCobroPctUit, errors.rg_pct_uit);
    if (errors.rg_pct_nacional) mostrarErrorCampoConceptoCobro(conceptoCobroPctNacional, errorConceptoCobroPctNacional, errors.rg_pct_nacional);
    if (errors.rg_base) mostrarErrorCampoConceptoCobro(conceptoCobroBase, errorConceptoCobroBase, errors.rg_base);
}

function mostrarErrorCampoConceptoCobro(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');
    if (contenedorError) contenedorError.textContent = mensaje;
}

function limpiarErroresConceptoCobro() {
    [conceptoCobroCodigo, conceptoCobroNombre, conceptoCobroDescripcion, conceptoCobroPctUit, conceptoCobroPctNacional, conceptoCobroBase].forEach((campo) => campo?.classList.remove('is-invalid'));
    [errorConceptoCobroCodigo, errorConceptoCobroNombre, errorConceptoCobroDescripcion, errorConceptoCobroPctUit, errorConceptoCobroPctNacional, errorConceptoCobroBase].forEach((contenedor) => {
        if (contenedor) contenedor.textContent = '';
    });

    if (mensajeFormularioConceptoCobro) {
        mensajeFormularioConceptoCobro.textContent = '';
        mensajeFormularioConceptoCobro.hidden = true;
    }
}

function mostrarMensajeFormularioConceptoCobro(mensaje) {
    if (!mensajeFormularioConceptoCobro) return;
    mensajeFormularioConceptoCobro.textContent = mensaje;
    mensajeFormularioConceptoCobro.hidden = false;
}

function cambiarEstadoBotonGuardarConceptoCobro(guardando) {
    if (!btnGuardarConceptoCobro) return;

    btnGuardarConceptoCobro.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título del
    // modal, así que el botón no repite el nombre del concepto.
    const texto = guardando ? 'Guardando...' : 'Aceptar';
    if (textoBtnGuardarConceptoCobro) textoBtnGuardarConceptoCobro.textContent = texto;
    btnGuardarConceptoCobro.setAttribute('title', texto);
    if (iconoBtnGuardarConceptoCobro) {
        iconoBtnGuardarConceptoCobro.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Modal cambiar estado
|--------------------------------------------------------------------------
*/

function abrirModalEstadoConceptoCobro(id) {
    const registro = registrosConceptosCobro.find((c) => Number(c.conc_id) === id);
    if (!registro || !modalEstadoConceptoCobro) return;

    const activo = String(registro.conc_estado) === '1';

    conceptoCobroEstadoId.value = String(registro.conc_id);
    descripcionModalEstadoConceptoCobro.textContent = activo
        ? `¿Deseas desactivar el concepto "${registro.conc_nombre}"?`
        : `¿Deseas activar el concepto "${registro.conc_nombre}"?`;

    if (textoBtnConfirmarEstadoConceptoCobro) {
        textoBtnConfirmarEstadoConceptoCobro.textContent = activo ? 'Desactivar' : 'Activar';
    }

    limpiarMensajeEstadoConceptoCobro();
    modalEstadoConceptoCobro.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => btnConfirmarEstadoConceptoCobro?.focus(), 0);
}

function cerrarModalEstadoConceptoCobro(forzarCierre = false) {
    if (btnConfirmarEstadoConceptoCobro?.disabled && !forzarCierre) return;
    if (!modalEstadoConceptoCobro) return;

    modalEstadoConceptoCobro.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEstadoConceptoCobro();
    conceptoCobroEstadoId.value = '';
}

async function confirmarCambioEstadoConceptoCobro() {
    const id = Number(conceptoCobroEstadoId.value || 0);
    if (id <= 0) {
        mostrarMensajeEstadoConceptoCobro('No se pudo identificar el registro.');
        return;
    }

    limpiarMensajeEstadoConceptoCobro();
    cambiarEstadoBotonConfirmacionEstadoConceptoCobro(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=cambiar_estado`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ conc_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cambiar el estado del concepto de cobro.');
        }

        cerrarModalEstadoConceptoCobro(true);
        await cargarConceptosCobro();
    } catch (error) {
        console.error('Error al cambiar el estado del concepto de cobro:', error);
        mostrarMensajeEstadoConceptoCobro(error.message || 'No se pudo cambiar el estado del concepto de cobro.');
    } finally {
        cambiarEstadoBotonConfirmacionEstadoConceptoCobro(false);
    }
}

function cambiarEstadoBotonConfirmacionEstadoConceptoCobro(procesando) {
    if (btnConfirmarEstadoConceptoCobro) btnConfirmarEstadoConceptoCobro.disabled = procesando;
}

function mostrarMensajeEstadoConceptoCobro(mensaje) {
    if (!mensajeEstadoConceptoCobro) return;
    mensajeEstadoConceptoCobro.textContent = mensaje;
    mensajeEstadoConceptoCobro.hidden = false;
}

function limpiarMensajeEstadoConceptoCobro() {
    if (!mensajeEstadoConceptoCobro) return;
    mensajeEstadoConceptoCobro.textContent = '';
    mensajeEstadoConceptoCobro.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Modal eliminar
|--------------------------------------------------------------------------
*/

function abrirModalEliminarConceptoCobro(id) {
    const registro = registrosConceptosCobro.find((c) => Number(c.conc_id) === id);
    if (!registro || !modalEliminarConceptoCobro) return;

    conceptoCobroEliminarId.value = String(registro.conc_id);
    descripcionModalEliminarConceptoCobro.textContent = `¿Deseas eliminar el concepto "${registro.conc_nombre}"?`;

    limpiarMensajeEliminarConceptoCobro();
    modalEliminarConceptoCobro.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => btnConfirmarEliminarConceptoCobro?.focus(), 0);
}

function cerrarModalEliminarConceptoCobro(forzarCierre = false) {
    if (btnConfirmarEliminarConceptoCobro?.disabled && !forzarCierre) return;
    if (!modalEliminarConceptoCobro) return;

    modalEliminarConceptoCobro.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEliminarConceptoCobro();
    conceptoCobroEliminarId.value = '';
}

async function confirmarEliminacionConceptoCobro() {
    const id = Number(conceptoCobroEliminarId.value || 0);
    if (id <= 0) {
        mostrarMensajeEliminarConceptoCobro('No se pudo identificar el registro.');
        return;
    }

    limpiarMensajeEliminarConceptoCobro();
    cambiarEstadoBotonEliminarConceptoCobro(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=eliminar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ conc_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar el concepto de cobro.');
        }

        cerrarModalEliminarConceptoCobro(true);
        await cargarConceptosCobro();
    } catch (error) {
        console.error('Error al eliminar el concepto de cobro:', error);
        mostrarMensajeEliminarConceptoCobro(error.message || 'No se pudo eliminar el concepto de cobro.');
    } finally {
        cambiarEstadoBotonEliminarConceptoCobro(false);
    }
}

function cambiarEstadoBotonEliminarConceptoCobro(procesando) {
    if (!btnConfirmarEliminarConceptoCobro) return;

    btnConfirmarEliminarConceptoCobro.disabled = procesando;

    if (textoBtnConfirmarEliminarConceptoCobro) {
        textoBtnConfirmarEliminarConceptoCobro.textContent = procesando ? 'Eliminando...' : 'Eliminar';
    }
}

function mostrarMensajeEliminarConceptoCobro(mensaje) {
    if (!mensajeEliminarConceptoCobro) return;
    mensajeEliminarConceptoCobro.textContent = mensaje;
    mensajeEliminarConceptoCobro.hidden = false;
}

function limpiarMensajeEliminarConceptoCobro() {
    if (!mensajeEliminarConceptoCobro) return;
    mensajeEliminarConceptoCobro.textContent = '';
    mensajeEliminarConceptoCobro.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/
})();
