'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let centrosLaborales = [];
let ubigeosDisponiblesCentroLaboral = [];

let centrosLaboralesFiltradosActuales = [];
let paginaActualCentrosLaborales = 1;
let registrosPorPaginaCentrosLaborales = 5;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaCentrosLaboralesBody = document.getElementById('tablaCentrosLaboralesBody');
const totalCentrosLaborales = document.getElementById('totalCentrosLaborales');
const resumenCentrosLaborales = document.getElementById('resumenCentrosLaborales');

const buscarCentroLaboralInput = document.getElementById('buscarCentroLaboral');
const filtrarEstadoCentroLaboralSelect = document.getElementById('filtrarEstadoCentroLaboral');
const btnLimpiarFiltrosCentroLaboral = document.getElementById('btnLimpiarFiltrosCentroLaboral');

const registrosPorPaginaCentrosLaboralesSelect = document.getElementById('registrosPorPaginaCentrosLaborales');
const registrosPorPaginaCentrosLaboralesInferiorSelect = document.getElementById('registrosPorPaginaCentrosLaboralesInferior');

const paginacionCentrosLaboralesSuperior = document.getElementById('paginacionCentrosLaboralesSuperior');
const paginacionCentrosLaboralesInferior = document.getElementById('paginacionCentrosLaboralesInferior');

/*
|--------------------------------------------------------------------------
| Elementos del formulario de centro laboral
|--------------------------------------------------------------------------
*/

const btnNuevoCentroLaboral = document.getElementById('btnNuevoCentroLaboral');
const modalCentroLaboral = document.getElementById('modalCentroLaboral');
const formCentroLaboral = document.getElementById('formCentroLaboral');
const btnCerrarModalCentroLaboral = document.getElementById('btnCerrarModalCentroLaboral');
const btnCancelarCentroLaboral = document.getElementById('btnCancelarCentroLaboral');
const tituloModalCentroLaboral = document.getElementById('tituloModalCentroLaboral');
const descripcionModalCentroLaboral = document.getElementById('descripcionModalCentroLaboral');
const modoFormularioCentroLaboral = document.getElementById('modoFormularioCentroLaboral');
const centroLaboralId = document.getElementById('centroLaboralId');
const centroLaboralNombre = document.getElementById('centroLaboralNombre');
const centroLaboralRuc = document.getElementById('centroLaboralRuc');
const centroLaboralUbigeoId = document.getElementById('centroLaboralUbigeoId');
const centroLaboralDepartamento = document.getElementById('centroLaboralDepartamento');
const centroLaboralProvincia = document.getElementById('centroLaboralProvincia');
const centroLaboralDistrito = document.getElementById('centroLaboralDistrito');
const centroLaboralEstado = document.getElementById('centroLaboralEstado');
const textoBtnGuardarCentroLaboral = document.getElementById('textoBtnGuardarCentroLaboral');
const iconoBtnGuardarCentroLaboral = document.getElementById('iconoBtnGuardarCentroLaboral');
const btnGuardarCentroLaboral = document.getElementById('btnGuardarCentroLaboral');
const mensajeFormularioCentroLaboral = document.getElementById('mensajeFormularioCentroLaboral');
const errorCentroLaboralNombre = document.getElementById('errorCentroLaboralNombre');
const errorCentroLaboralRuc = document.getElementById('errorCentroLaboralRuc');

let elementoConFocoAntesDelModal = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de cambio de estado
|--------------------------------------------------------------------------
*/

const modalEstadoCentroLaboral = document.getElementById('modalEstadoCentroLaboral');
const btnCerrarModalEstadoCentroLaboral = document.getElementById('btnCerrarModalEstadoCentroLaboral');
const btnCancelarEstadoCentroLaboral = document.getElementById('btnCancelarEstadoCentroLaboral');
const btnConfirmarEstadoCentroLaboral = document.getElementById('btnConfirmarEstadoCentroLaboral');
const tituloModalEstadoCentroLaboral = document.getElementById('tituloModalEstadoCentroLaboral');
const descripcionModalEstadoCentroLaboral = document.getElementById('descripcionModalEstadoCentroLaboral');
const ayudaModalEstadoCentroLaboral = document.getElementById('ayudaModalEstadoCentroLaboral');
const iconoModalEstadoCentroLaboral = document.getElementById('iconoModalEstadoCentroLaboral');
const centroLaboralEstadoId = document.getElementById('centroLaboralEstadoId');
const centroLaboralNuevoEstado = document.getElementById('centroLaboralNuevoEstado');
const mensajeEstadoCentroLaboral = document.getElementById('mensajeEstadoCentroLaboral');
const textoBtnConfirmarEstadoCentroLaboral = document.getElementById('textoBtnConfirmarEstadoCentroLaboral');

let elementoConFocoAntesDelModalEstado = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de eliminación
|--------------------------------------------------------------------------
*/

const modalEliminarCentroLaboral = document.getElementById('modalEliminarCentroLaboral');
const btnCerrarModalEliminarCentroLaboral = document.getElementById('btnCerrarModalEliminarCentroLaboral');
const btnCancelarEliminarCentroLaboral = document.getElementById('btnCancelarEliminarCentroLaboral');
const btnConfirmarEliminarCentroLaboral = document.getElementById('btnConfirmarEliminarCentroLaboral');
const descripcionModalEliminarCentroLaboral = document.getElementById('descripcionModalEliminarCentroLaboral');
const centroLaboralEliminarId = document.getElementById('centroLaboralEliminarId');
const mensajeEliminarCentroLaboral = document.getElementById('mensajeEliminarCentroLaboral');
const textoBtnConfirmarEliminarCentroLaboral = document.getElementById('textoBtnConfirmarEliminarCentroLaboral');

let elementoConFocoAntesDelModalEliminar = null;

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarCentrosLaborales();

async function iniciarCentrosLaborales() {
    configurarEventos();
    await Promise.all([cargarUbigeos(), cargarCentrosLaborales()]);
}

/*
|--------------------------------------------------------------------------
| Configurar eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    document.addEventListener('click', controlarClickPaginacionCentrosLaborales);

    buscarCentroLaboralInput?.addEventListener('input', () => {
        paginaActualCentrosLaborales = 1;
        aplicarFiltros();
    });

    filtrarEstadoCentroLaboralSelect?.addEventListener('change', () => {
        paginaActualCentrosLaborales = 1;
        aplicarFiltros();
    });

    btnLimpiarFiltrosCentroLaboral?.addEventListener('click', limpiarFiltrosCentroLaboral);

    registrosPorPaginaCentrosLaboralesSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);
    registrosPorPaginaCentrosLaboralesInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);

    btnNuevoCentroLaboral?.addEventListener('click', abrirModalNuevoCentroLaboral);
    btnCerrarModalCentroLaboral?.addEventListener('click', cerrarModalCentroLaboral);
    btnCancelarCentroLaboral?.addEventListener('click', cerrarModalCentroLaboral);

    centroLaboralNombre?.addEventListener('input', () => {
        centroLaboralNombre.classList.remove('is-invalid');
        if (errorCentroLaboralNombre) errorCentroLaboralNombre.textContent = '';
    });

    centroLaboralRuc?.addEventListener('input', (evento) => {
        evento.target.value = evento.target.value.replace(/\D/g, '').slice(0, 11);
        centroLaboralRuc.classList.remove('is-invalid');
        if (errorCentroLaboralRuc) errorCentroLaboralRuc.textContent = '';
    });

    centroLaboralDepartamento?.addEventListener('change', cargarProvinciasCentroLaboral);
    centroLaboralProvincia?.addEventListener('change', cargarDistritosCentroLaboral);
    centroLaboralDistrito?.addEventListener('change', actualizarUbigeoSeleccionadoCentroLaboral);

    formCentroLaboral?.addEventListener('submit', controlarEnvioFormulario);

    document.addEventListener('click', controlarClickDocumento);
    document.addEventListener('keydown', controlarTeclado);
    window.addEventListener('resize', cerrarMenusAcciones);

    btnCerrarModalEstadoCentroLaboral?.addEventListener('click', cerrarModalEstadoCentroLaboral);
    btnCancelarEstadoCentroLaboral?.addEventListener('click', cerrarModalEstadoCentroLaboral);
    btnConfirmarEstadoCentroLaboral?.addEventListener('click', confirmarEstadoCentroLaboral);

    btnCerrarModalEliminarCentroLaboral?.addEventListener('click', () => cerrarModalEliminarCentroLaboral());
    btnCancelarEliminarCentroLaboral?.addEventListener('click', () => cerrarModalEliminarCentroLaboral());
    btnConfirmarEliminarCentroLaboral?.addEventListener('click', confirmarEliminacionCentroLaboral);

    // Cerrar cualquier maintenance-modal al hacer clic en su fondo oscuro
    // (mismo patrón data-close-modal que categorias.js).
    document.addEventListener('click', (evento) => {
        const fondo = evento.target.closest('[data-close-modal]');
        if (!fondo) return;

        const cierres = {
            'centro-laboral': cerrarModalCentroLaboral,
            'estado-centro-laboral': cerrarModalEstadoCentroLaboral,
            'eliminar-centro-laboral': () => cerrarModalEliminarCentroLaboral(),
        };

        cierres[fondo.dataset.closeModal]?.();
    });
}

/*
|--------------------------------------------------------------------------
| Consultar ubigeos disponibles (para la cascada Departamento/Provincia/
| Distrito del formulario)
|--------------------------------------------------------------------------
*/

async function cargarUbigeos() {
    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/centro_laboral?action=ubigeos`;

        const respuesta = await fetch(endpoint, { credentials: 'same-origin' });
        const resultado = await respuesta.json();

        ubigeosDisponiblesCentroLaboral = Array.isArray(resultado.data) ? resultado.data : [];

        llenarSelectorDepartamentosCentroLaboral();
    } catch (error) {
        console.error('Error al cargar los ubigeos disponibles:', error);
    }
}

function llenarSelectorDepartamentosCentroLaboral() {
    if (!centroLaboralDepartamento) return;

    const departamentos = obtenerValoresUnicosCentroLaboral(
        ubigeosDisponiblesCentroLaboral.map((ubigeo) => ubigeo.departamento)
    );

    centroLaboralDepartamento.innerHTML = `
        <option value="">Selecciona un departamento</option>
        ${departamentos.map((departamento) => `<option value="${escaparHtml(departamento)}">${escaparHtml(departamento)}</option>`).join('')}
    `;

    reiniciarSelectorProvinciaCentroLaboral();
    reiniciarSelectorDistritoCentroLaboral();
}

function cargarProvinciasCentroLaboral() {
    const departamento = String(centroLaboralDepartamento?.value ?? '');

    reiniciarSelectorProvinciaCentroLaboral();
    reiniciarSelectorDistritoCentroLaboral();
    limpiarUbigeoSeleccionadoCentroLaboral();

    if (departamento === '' || !centroLaboralProvincia) return;

    const provincias = obtenerValoresUnicosCentroLaboral(
        ubigeosDisponiblesCentroLaboral
            .filter((ubigeo) => ubigeo.departamento === departamento)
            .map((ubigeo) => ubigeo.provincia)
    );

    centroLaboralProvincia.innerHTML = `
        <option value="">Selecciona una provincia</option>
        ${provincias.map((provincia) => `<option value="${escaparHtml(provincia)}">${escaparHtml(provincia)}</option>`).join('')}
    `;

    centroLaboralProvincia.disabled = false;
}

function cargarDistritosCentroLaboral() {
    const departamento = String(centroLaboralDepartamento?.value ?? '');
    const provincia = String(centroLaboralProvincia?.value ?? '');

    reiniciarSelectorDistritoCentroLaboral();
    limpiarUbigeoSeleccionadoCentroLaboral();

    if (departamento === '' || provincia === '' || !centroLaboralDistrito) return;

    const distritos = ubigeosDisponiblesCentroLaboral.filter(
        (ubigeo) => ubigeo.departamento === departamento && ubigeo.provincia === provincia
    );

    centroLaboralDistrito.innerHTML = `
        <option value="">Selecciona un distrito</option>
        ${distritos.map((ubigeo) => `<option value="${escaparHtml(ubigeo.id)}">${escaparHtml(ubigeo.distrito)}</option>`).join('')}
    `;

    centroLaboralDistrito.disabled = false;
}

function actualizarUbigeoSeleccionadoCentroLaboral() {
    if (!centroLaboralUbigeoId) return;

    centroLaboralUbigeoId.value = String(centroLaboralDistrito?.value ?? '');
}

function reiniciarSelectorProvinciaCentroLaboral() {
    if (!centroLaboralProvincia) return;

    centroLaboralProvincia.innerHTML = '<option value="">Selecciona una provincia</option>';
    centroLaboralProvincia.disabled = true;
}

function reiniciarSelectorDistritoCentroLaboral() {
    if (!centroLaboralDistrito) return;

    centroLaboralDistrito.innerHTML = '<option value="">Selecciona un distrito</option>';
    centroLaboralDistrito.disabled = true;
}

function limpiarUbigeoSeleccionadoCentroLaboral() {
    if (centroLaboralUbigeoId) centroLaboralUbigeoId.value = '';
}

/*
 * Reconstruye la cascada al editar: la API solo trae el ubigeo_id
 * guardado, así que se busca en el catálogo ya cargado para saber su
 * departamento/provincia y poder preseleccionarlos en orden (igual
 * criterio que seleccionarUbigeoRegistro en informacion_laboral.js).
 */
function seleccionarUbigeoCentroLaboral(ubigeoId) {
    limpiarUbigeoSeleccionadoCentroLaboral();
    reiniciarSelectorProvinciaCentroLaboral();
    reiniciarSelectorDistritoCentroLaboral();

    if (centroLaboralDepartamento) centroLaboralDepartamento.value = '';

    if (!ubigeoId) return;

    const ubigeo = ubigeosDisponiblesCentroLaboral.find((item) => String(item.id) === String(ubigeoId));

    if (!ubigeo) return;

    if (centroLaboralDepartamento) centroLaboralDepartamento.value = ubigeo.departamento;

    cargarProvinciasCentroLaboral();

    if (centroLaboralProvincia) centroLaboralProvincia.value = ubigeo.provincia;

    cargarDistritosCentroLaboral();

    if (centroLaboralDistrito) centroLaboralDistrito.value = ubigeo.id;

    actualizarUbigeoSeleccionadoCentroLaboral();
}

function obtenerValoresUnicosCentroLaboral(valores) {
    return [...new Set(
        valores.map((valor) => String(valor ?? '').trim()).filter((valor) => valor !== '')
    )].sort((a, b) => a.localeCompare(b, 'es', { sensitivity: 'base' }));
}

/*
|--------------------------------------------------------------------------
| Consultar centros laborales
|--------------------------------------------------------------------------
*/

async function cargarCentrosLaborales() {
    mostrarEstadoCarga();

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/centro_laboral?action=listar`;

        const respuesta = await fetch(endpoint, {
            method: 'GET',
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los centros laborales.');
        }

        centrosLaborales = Array.isArray(resultado.data) ? resultado.data : [];

        aplicarFiltros();
    } catch (error) {
        console.error('Error al cargar los centros laborales:', error);
        mostrarEstadoError(error.message || 'No se pudieron cargar los centros laborales.');
    }
}

/*
|--------------------------------------------------------------------------
| Aplicar búsqueda y filtro
|--------------------------------------------------------------------------
*/

function aplicarFiltros() {
    cerrarMenusAcciones();

    const textoBusqueda = normalizarTexto(buscarCentroLaboralInput?.value ?? '');
    const estadoSeleccionado = String(filtrarEstadoCentroLaboralSelect?.value ?? '');

    const filtrados = centrosLaborales.filter((centro) => {
        const nombre = normalizarTexto(centro.nombre);
        const ruc = normalizarTexto(centro.ruc);
        const ubicacion = normalizarTexto(centro.ubicacion);

        const coincideBusqueda =
            textoBusqueda === ''
            || nombre.includes(textoBusqueda)
            || ruc.includes(textoBusqueda)
            || ubicacion.includes(textoBusqueda);

        const coincideEstado =
            estadoSeleccionado === ''
            || String(centro.estado) === estadoSeleccionado;

        return coincideBusqueda && coincideEstado;
    });

    centrosLaboralesFiltradosActuales = filtrados;

    const totalPaginas = obtenerTotalPaginasCentrosLaborales();

    if (paginaActualCentrosLaborales > totalPaginas) {
        paginaActualCentrosLaborales = Math.max(totalPaginas, 1);
    }

    renderizarPaginaCentrosLaborales();
}

/*
|--------------------------------------------------------------------------
| Limpiar filtros
|--------------------------------------------------------------------------
*/

function limpiarFiltrosCentroLaboral() {
    if (buscarCentroLaboralInput) buscarCentroLaboralInput.value = '';
    if (filtrarEstadoCentroLaboralSelect) filtrarEstadoCentroLaboralSelect.value = '';

    paginaActualCentrosLaborales = 1;

    aplicarFiltros();
}

/*
|--------------------------------------------------------------------------
| Paginación
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPagina(evento) {
    const valor = String(
        evento?.target?.value
        ?? registrosPorPaginaCentrosLaboralesSelect?.value
        ?? 'todos'
    );

    registrosPorPaginaCentrosLaborales = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaCentrosLaboralesSelect) registrosPorPaginaCentrosLaboralesSelect.value = valor;
    if (registrosPorPaginaCentrosLaboralesInferiorSelect) registrosPorPaginaCentrosLaboralesInferiorSelect.value = valor;

    paginaActualCentrosLaborales = 1;

    renderizarPaginaCentrosLaborales();
}

function renderizarPaginaCentrosLaborales() {
    const totalResultados = centrosLaboralesFiltradosActuales.length;
    const totalPaginas = obtenerTotalPaginasCentrosLaborales();

    if (paginaActualCentrosLaborales > totalPaginas) {
        paginaActualCentrosLaborales = Math.max(totalPaginas, 1);
    }

    let registrosPagina = centrosLaboralesFiltradosActuales;

    if (registrosPorPaginaCentrosLaborales !== 'todos') {
        const limite = Number(registrosPorPaginaCentrosLaborales);
        const inicio = (paginaActualCentrosLaborales - 1) * limite;

        registrosPagina = centrosLaboralesFiltradosActuales.slice(inicio, inicio + limite);
    }

    renderizarCentrosLaborales(registrosPagina);
    actualizarContadoresPaginados(totalResultados, centrosLaborales.length);
    renderizarPaginacionCentrosLaborales(totalPaginas);
}

function obtenerTotalPaginasCentrosLaborales() {
    if (registrosPorPaginaCentrosLaborales === 'todos') return 1;

    const limite = Number(registrosPorPaginaCentrosLaborales);

    if (limite <= 0) return 1;

    return Math.max(1, Math.ceil(centrosLaboralesFiltradosActuales.length / limite));
}

function cambiarPaginaCentrosLaborales(pagina) {
    const totalPaginas = obtenerTotalPaginasCentrosLaborales();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualCentrosLaborales) return;

    paginaActualCentrosLaborales = pagina;

    renderizarPaginaCentrosLaborales();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionCentrosLaborales(totalPaginas) {
    const html = crearControlesPaginacionCentrosLaborales(totalPaginas);

    [paginacionCentrosLaboralesSuperior, paginacionCentrosLaboralesInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionCentrosLaborales(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesCentrosLaborales(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActualCentrosLaborales;

        return `
            <button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}
            >${pagina}</button>
        `;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualCentrosLaborales - 1}"
            aria-label="Página anterior" title="Página anterior" ${paginaActualCentrosLaborales <= 1 ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>

        ${botones}

        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualCentrosLaborales + 1}"
            aria-label="Página siguiente" title="Página siguiente" ${paginaActualCentrosLaborales >= paginasDisponibles ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function obtenerPaginasVisiblesCentrosLaborales(totalPaginas) {
    if (totalPaginas <= 5) return Array.from({ length: totalPaginas }, (_, i) => i + 1);
    if (paginaActualCentrosLaborales <= 3) return [1, 2, 3, '...', totalPaginas];
    if (paginaActualCentrosLaborales >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    return [1, '...', paginaActualCentrosLaborales, '...', totalPaginas];
}

function controlarClickPaginacionCentrosLaborales(evento) {
    const boton = evento.target.closest('[data-pagination-page]');

    if (!boton || boton.disabled) return;

    cambiarPaginaCentrosLaborales(Number(boton.dataset.paginationPage));
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function renderizarCentrosLaborales(registros) {
    if (!tablaCentrosLaboralesBody) return;

    if (registros.length === 0) {
        tablaCentrosLaboralesBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron centros laborales.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaCentrosLaboralesBody.innerHTML = registros.map(crearFilaCentroLaboral).join('');
}

/*
|--------------------------------------------------------------------------
| Crear fila de centro laboral
|--------------------------------------------------------------------------
*/

function crearFilaCentroLaboral(centro) {
    const estaActivo = String(centro.estado) === '1';

    const claseEstado = estaActivo ? 'status-badge--active' : 'status-badge--inactive';
    const accionEstado = estaActivo ? 'Desactivar' : 'Activar';
    const iconoEstado = estaActivo ? 'fa-solid fa-ban' : 'fa-solid fa-check';

    const permisos = window.centroLaboralPermissions ?? {};
    const id = escaparHtml(centro.id);
    const nombre = escaparHtml(centro.nombre);
    const ruc = escaparHtml(centro.ruc);
    const ubicacion = escaparHtml(centro.ubicacion);

    const botonEditar = permisos.canEdit
        ? `
            <button type="button" class="row-actions-button" data-action="editar" data-id="${id}" title="Editar centro laboral" aria-label="Editar ${nombre}">
                <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
            </button>
        `
        : '';

    const botonEstado = permisos.canChangeStatus
        ? `
            <button type="button" class="row-actions-button ${estaActivo ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}" data-action="cambiar-estado" data-id="${id}" title="${accionEstado}" aria-label="${accionEstado} ${nombre}">
                <i class="${iconoEstado}" aria-hidden="true"></i>
            </button>
        `
        : '';

    const botonEliminar = permisos.canDelete
        ? `
            <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${id}" title="Eliminar centro laboral" aria-label="Eliminar ${nombre}">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            </button>
        `
        : '';

    return `
        <tr>
            <td>${id}</td>
            <td class="category-name">${nombre}</td>
            <td>${ruc !== '' ? ruc : '-'}</td>
            <td>${ubicacion !== '' ? ubicacion : '-'}</td>
            <td><span class="status-badge ${claseEstado}">${escaparHtml(centro.estado_texto)}</span></td>
            <td class="column-actions">
                <div class="row-actions row-actions--inline">
                    ${botonEditar}
                    ${botonEstado}
                    ${botonEliminar}
                </div>
            </td>
        </tr>
    `;
}

/*
|--------------------------------------------------------------------------
| Controlar clics del documento
|--------------------------------------------------------------------------
*/

function controlarClickDocumento(evento) {
    const elementoAccion = evento.target.closest('[data-action]');

    if (!elementoAccion) {
        cerrarMenusAcciones();
        return;
    }

    const accion = elementoAccion.dataset.action;
    const id = Number(elementoAccion.dataset.id);

    if (accion === 'editar') {
        cerrarMenusAcciones();
        seleccionarCentroLaboralParaEditar(id);
        return;
    }

    if (accion === 'cambiar-estado') {
        cerrarMenusAcciones();
        seleccionarCentroLaboralParaCambiarEstado(id);
        return;
    }

    if (accion === 'eliminar') {
        cerrarMenusAcciones();
        seleccionarCentroLaboralParaEliminar(id);
    }
}

function cerrarMenusAcciones() {
    document.querySelectorAll('.row-actions-menu.is-open').forEach((menu) => {
        menu.classList.remove('is-open');
        menu.setAttribute('aria-hidden', 'true');
    });

    document.querySelectorAll('.row-actions-button[aria-expanded="true"]').forEach((boton) => {
        boton.setAttribute('aria-expanded', 'false');
    });
}

function controlarTeclado(evento) {
    if (evento.key !== 'Escape') return;

    if (modalEliminarCentroLaboral && !modalEliminarCentroLaboral.hidden) {
        cerrarModalEliminarCentroLaboral();
        return;
    }

    if (modalEstadoCentroLaboral && !modalEstadoCentroLaboral.hidden) {
        cerrarModalEstadoCentroLaboral();
        return;
    }

    if (modalCentroLaboral && !modalCentroLaboral.hidden) {
        cerrarModalCentroLaboral();
        return;
    }

    cerrarMenusAcciones();
}

/*
|--------------------------------------------------------------------------
| Crear / editar centro laboral
|--------------------------------------------------------------------------
*/

function seleccionarCentroLaboralParaEditar(id) {
    const centro = obtenerCentroLaboralPorId(id);

    if (!centro) {
        console.error('No se encontró el centro laboral seleccionado.');
        return;
    }

    abrirModalEditarCentroLaboral(centro);
}

function abrirModalNuevoCentroLaboral() {
    if (!modalCentroLaboral || !formCentroLaboral) return;

    elementoConFocoAntesDelModal = document.activeElement;

    formCentroLaboral.reset();
    limpiarErroresFormularioCentroLaboral();

    if (modoFormularioCentroLaboral) modoFormularioCentroLaboral.value = 'crear';
    if (centroLaboralId) centroLaboralId.value = '';
    seleccionarUbigeoCentroLaboral('');
    if (centroLaboralEstado) centroLaboralEstado.checked = true;
    if (tituloModalCentroLaboral) tituloModalCentroLaboral.textContent = 'Nuevo centro laboral';
    if (descripcionModalCentroLaboral) descripcionModalCentroLaboral.textContent = 'Disponible al registrar información laboral.';
    cambiarEstadoBotonGuardar(false);

    mostrarModalCentroLaboral();
}

function abrirModalEditarCentroLaboral(centro) {
    if (!modalCentroLaboral || !formCentroLaboral) return;

    elementoConFocoAntesDelModal = document.activeElement;

    formCentroLaboral.reset();
    limpiarErroresFormularioCentroLaboral();

    if (modoFormularioCentroLaboral) modoFormularioCentroLaboral.value = 'editar';
    if (centroLaboralId) centroLaboralId.value = centro.id;
    if (centroLaboralNombre) centroLaboralNombre.value = centro.nombre ?? '';
    if (centroLaboralRuc) centroLaboralRuc.value = centro.ruc ?? '';
    seleccionarUbigeoCentroLaboral(centro.ubigeoId ?? '');
    if (centroLaboralEstado) centroLaboralEstado.checked = String(centro.estado) === '1';
    if (tituloModalCentroLaboral) tituloModalCentroLaboral.textContent = 'Editar centro laboral';
    if (descripcionModalCentroLaboral) descripcionModalCentroLaboral.textContent = 'Actualiza los datos del centro laboral seleccionado.';
    cambiarEstadoBotonGuardar(false);

    mostrarModalCentroLaboral();
}

function mostrarModalCentroLaboral() {
    if (!modalCentroLaboral) return;

    cerrarMenusAcciones();

    modalCentroLaboral.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        centroLaboralNombre?.focus();
    }, 0);
}

function cerrarModalCentroLaboral() {
    if (!modalCentroLaboral) return;

    modalCentroLaboral.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (elementoConFocoAntesDelModal instanceof HTMLElement) {
        elementoConFocoAntesDelModal.focus();
    }
}

/*
|--------------------------------------------------------------------------
| Envío del formulario
|--------------------------------------------------------------------------
*/

async function controlarEnvioFormulario(evento) {
    evento.preventDefault();

    limpiarErroresFormularioCentroLaboral();

    const modo = modoFormularioCentroLaboral?.value ?? 'crear';

    if (modo === 'editar') {
        const id = Number(centroLaboralId?.value ?? 0);

        if (id <= 0) {
            mostrarMensajeFormularioCentroLaboral('No se pudo identificar el centro laboral seleccionado.');
            return;
        }
    }

    const nombre = String(centroLaboralNombre?.value ?? '').replace(/\s+/g, ' ').trim();
    const ruc = String(centroLaboralRuc?.value ?? '').trim();
    const ubigeoId = String(centroLaboralUbigeoId?.value ?? '');
    const estado = centroLaboralEstado?.checked ? 1 : 0;

    let formularioValido = true;

    if (nombre === '') {
        mostrarErrorCampoCentroLaboral(centroLaboralNombre, errorCentroLaboralNombre, 'Ingresa el nombre del centro laboral.');
        formularioValido = false;
    } else if (nombre.length > 255) {
        mostrarErrorCampoCentroLaboral(centroLaboralNombre, errorCentroLaboralNombre, 'El nombre admite como máximo 255 caracteres.');
        formularioValido = false;
    }

    if (ruc !== '' && !/^\d{11}$/.test(ruc)) {
        mostrarErrorCampoCentroLaboral(centroLaboralRuc, errorCentroLaboralRuc, 'Ingresa un RUC válido de 11 dígitos.');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormularioCentroLaboral('Revisa los campos señalados.');
        return;
    }

    const datosCentroLaboral = {
        cl_nombre: nombre,
        cl_ruc: ruc,
        ubigeo_id: ubigeoId,
        cl_estado: estado
    };

    if (modo === 'editar') {
        datosCentroLaboral.cl_id = Number(centroLaboralId?.value ?? 0);
        await actualizarCentroLaboral(datosCentroLaboral);
        return;
    }

    await crearCentroLaboral(datosCentroLaboral);
}

/*
|--------------------------------------------------------------------------
| Registrar centro laboral
|--------------------------------------------------------------------------
*/

async function crearCentroLaboral(datosCentroLaboral) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/centro_laboral?action=crear`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(datosCentroLaboral)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiCentroLaboral(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo registrar el centro laboral.');
        }

        cerrarModalCentroLaboral();
        await cargarCentrosLaborales();
    } catch (error) {
        console.error('Error al registrar el centro laboral:', error);
        mostrarMensajeFormularioCentroLaboral(error.message || 'No se pudo registrar el centro laboral.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

/*
|--------------------------------------------------------------------------
| Actualizar centro laboral
|--------------------------------------------------------------------------
*/

async function actualizarCentroLaboral(datosCentroLaboral) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/centro_laboral?action=actualizar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(datosCentroLaboral)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiCentroLaboral(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo actualizar el centro laboral.');
        }

        cerrarModalCentroLaboral();
        await cargarCentrosLaborales();
    } catch (error) {
        console.error('Error al actualizar el centro laboral:', error);
        mostrarMensajeFormularioCentroLaboral(error.message || 'No se pudo actualizar el centro laboral.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function mostrarErroresApiCentroLaboral(errors) {
    if (errors.cl_nombre) {
        mostrarErrorCampoCentroLaboral(centroLaboralNombre, errorCentroLaboralNombre, errors.cl_nombre);
    }

    if (errors.cl_ruc) {
        mostrarErrorCampoCentroLaboral(centroLaboralRuc, errorCentroLaboralRuc, errors.cl_ruc);
    }
}

function mostrarErrorCampoCentroLaboral(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormularioCentroLaboral() {
    centroLaboralNombre?.classList.remove('is-invalid');
    centroLaboralRuc?.classList.remove('is-invalid');

    if (errorCentroLaboralNombre) errorCentroLaboralNombre.textContent = '';
    if (errorCentroLaboralRuc) errorCentroLaboralRuc.textContent = '';

    if (mensajeFormularioCentroLaboral) {
        mensajeFormularioCentroLaboral.textContent = '';
        mensajeFormularioCentroLaboral.hidden = true;
    }
}

function mostrarMensajeFormularioCentroLaboral(mensaje) {
    if (!mensajeFormularioCentroLaboral) return;

    mensajeFormularioCentroLaboral.textContent = mensaje;
    mensajeFormularioCentroLaboral.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarCentroLaboral) return;

    btnGuardarCentroLaboral.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título del
    // modal, así que el botón no repite el nombre del registro.
    const texto = guardando ? 'Guardando...' : 'Aceptar';

    if (textoBtnGuardarCentroLaboral) textoBtnGuardarCentroLaboral.textContent = texto;
    btnGuardarCentroLaboral.setAttribute('title', texto);

    if (iconoBtnGuardarCentroLaboral) {
        iconoBtnGuardarCentroLaboral.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Cambiar estado
|--------------------------------------------------------------------------
*/

function seleccionarCentroLaboralParaCambiarEstado(id) {
    const centro = obtenerCentroLaboralPorId(id);

    if (!centro) {
        console.error('No se encontró el centro laboral seleccionado.');
        return;
    }

    abrirModalEstadoCentroLaboral(centro);
}

function abrirModalEstadoCentroLaboral(centro) {
    if (!modalEstadoCentroLaboral) return;

    elementoConFocoAntesDelModalEstado = document.activeElement;

    const estaActivo = String(centro.estado) === '1';
    const nuevoEstado = estaActivo ? '0' : '1';
    const accion = estaActivo ? 'Desactivar' : 'Activar';

    if (centroLaboralEstadoId) centroLaboralEstadoId.value = String(centro.id);
    if (centroLaboralNuevoEstado) centroLaboralNuevoEstado.value = nuevoEstado;
    if (tituloModalEstadoCentroLaboral) tituloModalEstadoCentroLaboral.textContent = `${accion} centro laboral`;

    if (descripcionModalEstadoCentroLaboral) {
        descripcionModalEstadoCentroLaboral.textContent = `¿Deseas ${accion.toLowerCase()} el centro laboral "${centro.nombre}"?`;
    }

    if (ayudaModalEstadoCentroLaboral) {
        ayudaModalEstadoCentroLaboral.textContent = estaActivo
            ? 'El centro laboral dejará de estar disponible al registrar información laboral, pero conservará sus relaciones existentes.'
            : 'El centro laboral volverá a estar disponible al registrar información laboral.';
    }

    if (textoBtnConfirmarEstadoCentroLaboral) textoBtnConfirmarEstadoCentroLaboral.textContent = accion;

    configurarAparienciaModalEstado(nuevoEstado);
    limpiarMensajeEstadoCentroLaboral();
    cerrarMenusAcciones();

    modalEstadoCentroLaboral.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        btnConfirmarEstadoCentroLaboral?.focus();
    }, 0);
}

function configurarAparienciaModalEstado(nuevoEstado) {
    const seVaAActivar = String(nuevoEstado) === '1';

    iconoModalEstadoCentroLaboral?.classList.remove(
        'maintenance-confirmation-icon--activate',
        'maintenance-confirmation-icon--deactivate'
    );

    iconoModalEstadoCentroLaboral?.classList.add(
        seVaAActivar ? 'maintenance-confirmation-icon--activate' : 'maintenance-confirmation-icon--deactivate'
    );

    if (iconoModalEstadoCentroLaboral) {
        iconoModalEstadoCentroLaboral.innerHTML = `
            <i class="fa-solid ${seVaAActivar ? 'fa-circle-check' : 'fa-circle-exclamation'}" aria-hidden="true"></i>
        `;
    }

    btnConfirmarEstadoCentroLaboral?.classList.remove(
        'maintenance-primary-button--activate',
        'maintenance-primary-button--deactivate'
    );

    btnConfirmarEstadoCentroLaboral?.classList.add(
        seVaAActivar ? 'maintenance-primary-button--activate' : 'maintenance-primary-button--deactivate'
    );
}

function cerrarModalEstadoCentroLaboral() {
    if (!modalEstadoCentroLaboral) return;

    modalEstadoCentroLaboral.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    limpiarMensajeEstadoCentroLaboral();

    if (centroLaboralEstadoId) centroLaboralEstadoId.value = '';
    if (centroLaboralNuevoEstado) centroLaboralNuevoEstado.value = '';

    if (elementoConFocoAntesDelModalEstado instanceof HTMLElement) {
        elementoConFocoAntesDelModalEstado.focus();
    }
}

async function confirmarEstadoCentroLaboral() {
    const id = Number(centroLaboralEstadoId?.value ?? 0);
    const nuevoEstado = String(centroLaboralNuevoEstado?.value ?? '');
    const centro = obtenerCentroLaboralPorId(id);

    if (!centro || !['0', '1'].includes(nuevoEstado)) {
        mostrarMensajeEstadoCentroLaboral('No se pudo identificar la operación seleccionada.');
        return;
    }

    limpiarMensajeEstadoCentroLaboral();
    cambiarEstadoBotonConfirmacion(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/centro_laboral?action=cambiar_estado`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ cl_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cambiar el estado del centro laboral.');
        }

        cerrarModalEstadoCentroLaboral();
        await cargarCentrosLaborales();
    } catch (error) {
        console.error('Error al cambiar el estado del centro laboral:', error);
        mostrarMensajeEstadoCentroLaboral(error.message || 'No se pudo cambiar el estado del centro laboral.');
    } finally {
        cambiarEstadoBotonConfirmacion(false);
    }
}

function cambiarEstadoBotonConfirmacion(procesando) {
    if (!btnConfirmarEstadoCentroLaboral) return;

    btnConfirmarEstadoCentroLaboral.disabled = procesando;

    if (!textoBtnConfirmarEstadoCentroLaboral) return;

    const nuevoEstado = String(centroLaboralNuevoEstado?.value ?? '');
    const textoAccion = nuevoEstado === '1' ? 'Activar' : 'Desactivar';

    textoBtnConfirmarEstadoCentroLaboral.textContent = procesando ? 'Procesando...' : textoAccion;
}

function mostrarMensajeEstadoCentroLaboral(mensaje) {
    if (!mensajeEstadoCentroLaboral) return;

    mensajeEstadoCentroLaboral.textContent = mensaje;
    mensajeEstadoCentroLaboral.hidden = false;
}

function limpiarMensajeEstadoCentroLaboral() {
    if (!mensajeEstadoCentroLaboral) return;

    mensajeEstadoCentroLaboral.textContent = '';
    mensajeEstadoCentroLaboral.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Eliminar centro laboral
|--------------------------------------------------------------------------
*/

function seleccionarCentroLaboralParaEliminar(id) {
    const centro = obtenerCentroLaboralPorId(id);

    if (!centro) {
        console.error('No se encontró el centro laboral seleccionado.');
        return;
    }

    abrirModalEliminarCentroLaboral(centro);
}

function abrirModalEliminarCentroLaboral(centro) {
    if (!modalEliminarCentroLaboral) return;

    elementoConFocoAntesDelModalEliminar = document.activeElement;

    if (centroLaboralEliminarId) centroLaboralEliminarId.value = String(centro.id);

    if (descripcionModalEliminarCentroLaboral) {
        descripcionModalEliminarCentroLaboral.textContent = `¿Deseas eliminar permanentemente "${centro.nombre}"?`;
    }

    limpiarMensajeEliminarCentroLaboral();
    cerrarMenusAcciones();

    modalEliminarCentroLaboral.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        btnConfirmarEliminarCentroLaboral?.focus();
    }, 0);
}

function cerrarModalEliminarCentroLaboral(forzarCierre = false) {
    if (btnConfirmarEliminarCentroLaboral?.disabled && !forzarCierre) return;

    if (!modalEliminarCentroLaboral) return;

    modalEliminarCentroLaboral.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    limpiarMensajeEliminarCentroLaboral();

    if (centroLaboralEliminarId) centroLaboralEliminarId.value = '';

    if (
        elementoConFocoAntesDelModalEliminar instanceof HTMLElement
        && document.body.contains(elementoConFocoAntesDelModalEliminar)
    ) {
        elementoConFocoAntesDelModalEliminar.focus();
    }

    elementoConFocoAntesDelModalEliminar = null;
}

async function confirmarEliminacionCentroLaboral() {
    const id = Number(centroLaboralEliminarId?.value ?? 0);
    const centro = obtenerCentroLaboralPorId(id);

    if (!centro) {
        mostrarMensajeEliminarCentroLaboral('No se pudo identificar el centro laboral seleccionado.');
        return;
    }

    limpiarMensajeEliminarCentroLaboral();
    cambiarEstadoBotonEliminar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/centro_laboral?action=eliminar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ cl_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar el centro laboral.');
        }

        cambiarEstadoBotonEliminar(false);
        cerrarModalEliminarCentroLaboral(true);

        await cargarCentrosLaborales();
    } catch (error) {
        console.error('Error al eliminar el centro laboral:', error);
        mostrarMensajeEliminarCentroLaboral(error.message || 'No se pudo eliminar el centro laboral.');
    } finally {
        cambiarEstadoBotonEliminar(false);
    }
}

function cambiarEstadoBotonEliminar(procesando) {
    if (!btnConfirmarEliminarCentroLaboral) return;

    btnConfirmarEliminarCentroLaboral.disabled = procesando;

    if (!textoBtnConfirmarEliminarCentroLaboral) return;

    textoBtnConfirmarEliminarCentroLaboral.textContent = procesando ? 'Eliminando...' : 'Eliminar';
}

function mostrarMensajeEliminarCentroLaboral(mensaje) {
    if (!mensajeEliminarCentroLaboral) return;

    mensajeEliminarCentroLaboral.textContent = mensaje;
    mensajeEliminarCentroLaboral.hidden = false;
}

function limpiarMensajeEliminarCentroLaboral() {
    if (!mensajeEliminarCentroLaboral) return;

    mensajeEliminarCentroLaboral.textContent = '';
    mensajeEliminarCentroLaboral.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Buscar centro laboral por ID
|--------------------------------------------------------------------------
*/

function obtenerCentroLaboralPorId(id) {
    return centrosLaborales.find((centro) => Number(centro.id) === Number(id)) ?? null;
}

/*
|--------------------------------------------------------------------------
| Contadores
|--------------------------------------------------------------------------
*/

function actualizarContadoresPaginados(cantidadFiltrada, cantidadTotal) {
    if (totalCentrosLaborales) {
        totalCentrosLaborales.textContent =
            cantidadFiltrada === 1
                ? 'Se encontró 1 centro laboral.'
                : `Se encontraron ${cantidadFiltrada} centros laborales.`;
    }

    if (!resumenCentrosLaborales) return;

    if (cantidadFiltrada === 0) {
        resumenCentrosLaborales.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaCentrosLaborales === 'todos') {
        resumenCentrosLaborales.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaCentrosLaborales);
    const inicio = (paginaActualCentrosLaborales - 1) * limite + 1;
    const fin = Math.min(paginaActualCentrosLaborales * limite, cantidadFiltrada);

    resumenCentrosLaborales.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

/*
|--------------------------------------------------------------------------
| Estados visuales
|--------------------------------------------------------------------------
*/

function mostrarEstadoCarga() {
    if (tablaCentrosLaboralesBody) {
        tablaCentrosLaboralesBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando registros...</span>
                </td>
            </tr>
        `;
    }

    if (totalCentrosLaborales) totalCentrosLaborales.textContent = 'Consultando registros...';
    if (resumenCentrosLaborales) resumenCentrosLaborales.textContent = 'Cargando registros...';
}

function mostrarEstadoError(mensaje) {
    if (tablaCentrosLaboralesBody) {
        tablaCentrosLaboralesBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }

    if (totalCentrosLaborales) totalCentrosLaborales.textContent = 'No se pudieron consultar los centros laborales.';
    if (resumenCentrosLaborales) resumenCentrosLaborales.textContent = 'No hay información disponible.';
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/

function normalizarTexto(valor) {
    return String(valor ?? '')
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .trim()
        .toLowerCase();
}
})();
