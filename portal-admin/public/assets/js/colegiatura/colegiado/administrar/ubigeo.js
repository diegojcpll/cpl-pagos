'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let ubigeos = [];
let regionesNaturales = [];

let ubigeosFiltradosActuales = [];
let paginaActualUbigeos = 1;
let registrosPorPaginaUbigeos = 5;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaUbigeosBody = document.getElementById('tablaUbigeosBody');
const totalUbigeos = document.getElementById('totalUbigeos');
const resumenUbigeos = document.getElementById('resumenUbigeos');

const buscarUbigeoInput = document.getElementById('buscarUbigeo');
const filtrarRegionUbigeoSelect = document.getElementById('filtrarRegionUbigeo');
const btnLimpiarFiltrosUbigeo = document.getElementById('btnLimpiarFiltrosUbigeo');

const registrosPorPaginaUbigeosSelect = document.getElementById('registrosPorPaginaUbigeos');
const registrosPorPaginaUbigeosInferiorSelect = document.getElementById('registrosPorPaginaUbigeosInferior');

const paginacionUbigeosSuperior = document.getElementById('paginacionUbigeosSuperior');
const paginacionUbigeosInferior = document.getElementById('paginacionUbigeosInferior');

/*
|--------------------------------------------------------------------------
| Elementos del formulario de ubigeo
|--------------------------------------------------------------------------
*/

const btnNuevoUbigeo = document.getElementById('btnNuevoUbigeo');
const modalUbigeo = document.getElementById('modalUbigeo');
const formUbigeo = document.getElementById('formUbigeo');
const btnCerrarModalUbigeo = document.getElementById('btnCerrarModalUbigeo');
const btnCancelarUbigeo = document.getElementById('btnCancelarUbigeo');
const tituloModalUbigeo = document.getElementById('tituloModalUbigeo');
const descripcionModalUbigeo = document.getElementById('descripcionModalUbigeo');
const modoFormularioUbigeo = document.getElementById('modoFormularioUbigeo');
const ubigeoCodigo = document.getElementById('ubigeoCodigo');
const ubigeoDepartamento = document.getElementById('ubigeoDepartamento');
const ubigeoProvincia = document.getElementById('ubigeoProvincia');
const ubigeoDistrito = document.getElementById('ubigeoDistrito');
const ubigeoCapital = document.getElementById('ubigeoCapital');
const ubigeoRegion = document.getElementById('ubigeoRegion');
const textoBtnGuardarUbigeo = document.getElementById('textoBtnGuardarUbigeo');
const iconoBtnGuardarUbigeo = document.getElementById('iconoBtnGuardarUbigeo');
const btnGuardarUbigeo = document.getElementById('btnGuardarUbigeo');
const mensajeFormularioUbigeo = document.getElementById('mensajeFormularioUbigeo');
const errorUbigeoCodigo = document.getElementById('errorUbigeoCodigo');
const errorUbigeoDepartamento = document.getElementById('errorUbigeoDepartamento');
const errorUbigeoProvincia = document.getElementById('errorUbigeoProvincia');
const errorUbigeoDistrito = document.getElementById('errorUbigeoDistrito');

let elementoConFocoAntesDelModal = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de asignar región
|--------------------------------------------------------------------------
*/

const modalRegionUbigeo = document.getElementById('modalRegionUbigeo');
const btnCerrarModalRegionUbigeo = document.getElementById('btnCerrarModalRegionUbigeo');
const btnCancelarRegionUbigeo = document.getElementById('btnCancelarRegionUbigeo');
const btnConfirmarRegionUbigeo = document.getElementById('btnConfirmarRegionUbigeo');
const descripcionModalRegionUbigeo = document.getElementById('descripcionModalRegionUbigeo');
const ubigeoRegionCodigo = document.getElementById('ubigeoRegionCodigo');
const ubigeoRegionSeleccion = document.getElementById('ubigeoRegionSeleccion');
const mensajeRegionUbigeo = document.getElementById('mensajeRegionUbigeo');
const textoBtnConfirmarRegionUbigeo = document.getElementById('textoBtnConfirmarRegionUbigeo');

let elementoConFocoAntesDelModalRegion = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de eliminación
|--------------------------------------------------------------------------
*/

const modalEliminarUbigeo = document.getElementById('modalEliminarUbigeo');
const btnCerrarModalEliminarUbigeo = document.getElementById('btnCerrarModalEliminarUbigeo');
const btnCancelarEliminarUbigeo = document.getElementById('btnCancelarEliminarUbigeo');
const btnConfirmarEliminarUbigeo = document.getElementById('btnConfirmarEliminarUbigeo');
const descripcionModalEliminarUbigeo = document.getElementById('descripcionModalEliminarUbigeo');
const ubigeoEliminarCodigo = document.getElementById('ubigeoEliminarCodigo');
const mensajeEliminarUbigeo = document.getElementById('mensajeEliminarUbigeo');
const textoBtnConfirmarEliminarUbigeo = document.getElementById('textoBtnConfirmarEliminarUbigeo');

let elementoConFocoAntesDelModalEliminar = null;

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarUbigeos();

async function iniciarUbigeos() {
    configurarEventos();
    await cargarRegionesNaturales();
    await cargarUbigeos();
}

/*
|--------------------------------------------------------------------------
| Configurar eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    document.addEventListener('click', controlarClickPaginacionUbigeos);

    buscarUbigeoInput?.addEventListener('input', () => {
        paginaActualUbigeos = 1;
        aplicarFiltros();
    });

    filtrarRegionUbigeoSelect?.addEventListener('change', () => {
        paginaActualUbigeos = 1;
        aplicarFiltros();
    });

    btnLimpiarFiltrosUbigeo?.addEventListener('click', limpiarFiltrosUbigeo);

    registrosPorPaginaUbigeosSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);
    registrosPorPaginaUbigeosInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);

    btnNuevoUbigeo?.addEventListener('click', abrirModalNuevoUbigeo);
    btnCerrarModalUbigeo?.addEventListener('click', cerrarModalUbigeo);
    btnCancelarUbigeo?.addEventListener('click', cerrarModalUbigeo);

    ubigeoCodigo?.addEventListener('input', (evento) => {
        evento.target.value = evento.target.value.replace(/\D/g, '').slice(0, 6);
        ubigeoCodigo.classList.remove('is-invalid');
        if (errorUbigeoCodigo) errorUbigeoCodigo.textContent = '';
    });

    [ubigeoDepartamento, ubigeoProvincia, ubigeoDistrito].forEach((campo) => {
        campo?.addEventListener('input', (evento) => {
            evento.target.value = evento.target.value.toUpperCase();
            campo.classList.remove('is-invalid');
            const errores = {
                ubigeoDepartamento: errorUbigeoDepartamento,
                ubigeoProvincia: errorUbigeoProvincia,
                ubigeoDistrito: errorUbigeoDistrito,
            };
            const errorEl = errores[campo.id];
            if (errorEl) errorEl.textContent = '';
        });
    });

    ubigeoCapital?.addEventListener('input', (evento) => {
        evento.target.value = evento.target.value.toUpperCase();
    });

    formUbigeo?.addEventListener('submit', controlarEnvioFormulario);

    document.addEventListener('click', controlarClickDocumento);
    document.addEventListener('keydown', controlarTeclado);
    window.addEventListener('resize', cerrarMenusAcciones);

    btnCerrarModalRegionUbigeo?.addEventListener('click', cerrarModalRegionUbigeo);
    btnCancelarRegionUbigeo?.addEventListener('click', cerrarModalRegionUbigeo);
    btnConfirmarRegionUbigeo?.addEventListener('click', confirmarRegionUbigeo);

    btnCerrarModalEliminarUbigeo?.addEventListener('click', () => cerrarModalEliminarUbigeo());
    btnCancelarEliminarUbigeo?.addEventListener('click', () => cerrarModalEliminarUbigeo());
    btnConfirmarEliminarUbigeo?.addEventListener('click', confirmarEliminacionUbigeo);

    // Cerrar cualquier maintenance-modal al hacer clic en su fondo oscuro
    // (mismo patrón data-close-modal que categorias.js).
    document.addEventListener('click', (evento) => {
        const fondo = evento.target.closest('[data-close-modal]');
        if (!fondo) return;

        const cierres = {
            'ubigeo': cerrarModalUbigeo,
            'region-ubigeo': cerrarModalRegionUbigeo,
            'eliminar-ubigeo': () => cerrarModalEliminarUbigeo(),
        };

        cierres[fondo.dataset.closeModal]?.();
    });
}

/*
|--------------------------------------------------------------------------
| Consultar regiones naturales
|--------------------------------------------------------------------------
*/

async function cargarRegionesNaturales() {
    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/ubigeo?action=regiones`;

        const respuesta = await fetch(endpoint, {
            method: 'GET',
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar las regiones naturales.');
        }

        regionesNaturales = Array.isArray(resultado.data) ? resultado.data : [];

        poblarSelectsDeRegiones();
    } catch (error) {
        console.error('Error al cargar las regiones naturales:', error);
    }
}

function poblarSelectsDeRegiones() {
    const opciones = regionesNaturales
        .map((region) => `<option value="${escaparHtml(region.id)}">${escaparHtml(region.nombre)}</option>`)
        .join('');

    if (filtrarRegionUbigeoSelect) {
        filtrarRegionUbigeoSelect.innerHTML = `<option value="">Todas las regiones</option>${opciones}`;
    }

    if (ubigeoRegion) {
        ubigeoRegion.innerHTML = `<option value="">Sin asignar</option>${opciones}`;
    }

    if (ubigeoRegionSeleccion) {
        ubigeoRegionSeleccion.innerHTML = `<option value="">Sin asignar</option>${opciones}`;
    }
}

/*
|--------------------------------------------------------------------------
| Consultar ubigeos
|--------------------------------------------------------------------------
*/

async function cargarUbigeos() {
    mostrarEstadoCarga();

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/ubigeo?action=listar`;

        const respuesta = await fetch(endpoint, {
            method: 'GET',
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los ubigeos.');
        }

        ubigeos = Array.isArray(resultado.data) ? resultado.data : [];

        aplicarFiltros();
    } catch (error) {
        console.error('Error al cargar los ubigeos:', error);
        mostrarEstadoError(error.message || 'No se pudieron cargar los ubigeos.');
    }
}

/*
|--------------------------------------------------------------------------
| Aplicar búsqueda y filtro
|--------------------------------------------------------------------------
*/

function aplicarFiltros() {
    cerrarMenusAcciones();

    const textoBusqueda = normalizarTexto(buscarUbigeoInput?.value ?? '');
    const regionSeleccionada = String(filtrarRegionUbigeoSelect?.value ?? '');

    const filtrados = ubigeos.filter((ubigeo) => {
        const codigo = normalizarTexto(ubigeo.id);
        const departamento = normalizarTexto(ubigeo.departamento);
        const provincia = normalizarTexto(ubigeo.provincia);
        const distrito = normalizarTexto(ubigeo.distrito);

        const coincideBusqueda =
            textoBusqueda === ''
            || codigo.includes(textoBusqueda)
            || departamento.includes(textoBusqueda)
            || provincia.includes(textoBusqueda)
            || distrito.includes(textoBusqueda);

        const coincideRegion =
            regionSeleccionada === ''
            || String(ubigeo.region_id ?? '') === regionSeleccionada;

        return coincideBusqueda && coincideRegion;
    });

    ubigeosFiltradosActuales = filtrados;

    const totalPaginas = obtenerTotalPaginasUbigeos();

    if (paginaActualUbigeos > totalPaginas) {
        paginaActualUbigeos = Math.max(totalPaginas, 1);
    }

    renderizarPaginaUbigeos();
}

/*
|--------------------------------------------------------------------------
| Limpiar filtros
|--------------------------------------------------------------------------
*/

function limpiarFiltrosUbigeo() {
    if (buscarUbigeoInput) buscarUbigeoInput.value = '';
    if (filtrarRegionUbigeoSelect) filtrarRegionUbigeoSelect.value = '';

    paginaActualUbigeos = 1;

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
        ?? registrosPorPaginaUbigeosSelect?.value
        ?? 'todos'
    );

    registrosPorPaginaUbigeos = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaUbigeosSelect) registrosPorPaginaUbigeosSelect.value = valor;
    if (registrosPorPaginaUbigeosInferiorSelect) registrosPorPaginaUbigeosInferiorSelect.value = valor;

    paginaActualUbigeos = 1;

    renderizarPaginaUbigeos();
}

function renderizarPaginaUbigeos() {
    const totalResultados = ubigeosFiltradosActuales.length;
    const totalPaginas = obtenerTotalPaginasUbigeos();

    if (paginaActualUbigeos > totalPaginas) {
        paginaActualUbigeos = Math.max(totalPaginas, 1);
    }

    let registrosPagina = ubigeosFiltradosActuales;

    if (registrosPorPaginaUbigeos !== 'todos') {
        const limite = Number(registrosPorPaginaUbigeos);
        const inicio = (paginaActualUbigeos - 1) * limite;

        registrosPagina = ubigeosFiltradosActuales.slice(inicio, inicio + limite);
    }

    renderizarUbigeos(registrosPagina);
    actualizarContadoresPaginados(totalResultados, ubigeos.length);
    renderizarPaginacionUbigeos(totalPaginas);
}

function obtenerTotalPaginasUbigeos() {
    if (registrosPorPaginaUbigeos === 'todos') return 1;

    const limite = Number(registrosPorPaginaUbigeos);

    if (limite <= 0) return 1;

    return Math.max(1, Math.ceil(ubigeosFiltradosActuales.length / limite));
}

function cambiarPaginaUbigeos(pagina) {
    const totalPaginas = obtenerTotalPaginasUbigeos();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualUbigeos) return;

    paginaActualUbigeos = pagina;

    renderizarPaginaUbigeos();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionUbigeos(totalPaginas) {
    const html = crearControlesPaginacionUbigeos(totalPaginas);

    [paginacionUbigeosSuperior, paginacionUbigeosInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionUbigeos(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesUbigeos(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActualUbigeos;

        return `
            <button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}
            >${pagina}</button>
        `;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualUbigeos - 1}"
            aria-label="Página anterior" title="Página anterior" ${paginaActualUbigeos <= 1 ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>

        ${botones}

        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualUbigeos + 1}"
            aria-label="Página siguiente" title="Página siguiente" ${paginaActualUbigeos >= paginasDisponibles ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function obtenerPaginasVisiblesUbigeos(totalPaginas) {
    if (totalPaginas <= 5) return Array.from({ length: totalPaginas }, (_, i) => i + 1);
    if (paginaActualUbigeos <= 3) return [1, 2, 3, '...', totalPaginas];
    if (paginaActualUbigeos >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    return [1, '...', paginaActualUbigeos, '...', totalPaginas];
}

function controlarClickPaginacionUbigeos(evento) {
    const boton = evento.target.closest('[data-pagination-page]');

    if (!boton || boton.disabled) return;

    cambiarPaginaUbigeos(Number(boton.dataset.paginationPage));
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function renderizarUbigeos(registros) {
    if (!tablaUbigeosBody) return;

    if (registros.length === 0) {
        tablaUbigeosBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron ubigeos.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaUbigeosBody.innerHTML = registros.map(crearFilaUbigeo).join('');
}

/*
|--------------------------------------------------------------------------
| Crear fila de ubigeo
|--------------------------------------------------------------------------
*/

function crearFilaUbigeo(ubigeo) {
    const permisos = window.ubigeoPermissions ?? {};
    const codigo = escaparHtml(ubigeo.id);
    const departamento = escaparHtml(ubigeo.departamento);
    const provincia = escaparHtml(ubigeo.provincia);
    const distrito = escaparHtml(ubigeo.distrito);
    const region = ubigeo.region_nombre ? escaparHtml(ubigeo.region_nombre) : '-';
    const nombreCompleto = `${ubigeo.departamento} - ${ubigeo.distrito}`;

    const botonEditar = permisos.canEdit
        ? `
            <button type="button" class="row-actions-button" data-action="editar" data-id="${codigo}" title="Editar registro" aria-label="Editar ${escaparHtml(nombreCompleto)}">
                <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
            </button>
        `
        : '';

    const botonRegion = permisos.canEdit
        ? `
            <button type="button" class="row-actions-button" data-action="asignar-region" data-id="${codigo}" title="Asignar región natural" aria-label="Asignar región a ${escaparHtml(nombreCompleto)}">
                <i class="fa-solid fa-map-location-dot" aria-hidden="true"></i>
            </button>
        `
        : '';

    const botonEliminar = permisos.canDelete
        ? `
            <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${codigo}" title="Eliminar registro" aria-label="Eliminar ${escaparHtml(nombreCompleto)}">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            </button>
        `
        : '';

    return `
        <tr>
            <td>${codigo}</td>
            <td class="category-name">${region}</td>
            <td>${departamento}</td>
            <td>${provincia}</td>
            <td>${distrito}</td>
            <td class="column-actions">
                <div class="row-actions row-actions--inline">
                    ${botonEditar}
                    ${botonRegion}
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
    const id = elementoAccion.dataset.id;

    if (accion === 'editar') {
        cerrarMenusAcciones();
        seleccionarUbigeoParaEditar(id);
        return;
    }

    if (accion === 'asignar-region') {
        cerrarMenusAcciones();
        seleccionarUbigeoParaAsignarRegion(id);
        return;
    }

    if (accion === 'eliminar') {
        cerrarMenusAcciones();
        seleccionarUbigeoParaEliminar(id);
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

    if (modalEliminarUbigeo && !modalEliminarUbigeo.hidden) {
        cerrarModalEliminarUbigeo();
        return;
    }

    if (modalRegionUbigeo && !modalRegionUbigeo.hidden) {
        cerrarModalRegionUbigeo();
        return;
    }

    if (modalUbigeo && !modalUbigeo.hidden) {
        cerrarModalUbigeo();
        return;
    }

    cerrarMenusAcciones();
}

/*
|--------------------------------------------------------------------------
| Crear / editar ubigeo
|--------------------------------------------------------------------------
*/

function seleccionarUbigeoParaEditar(id) {
    const ubigeo = obtenerUbigeoPorId(id);

    if (!ubigeo) {
        console.error('No se encontró el registro seleccionado.');
        return;
    }

    abrirModalEditarUbigeo(ubigeo);
}

function abrirModalNuevoUbigeo() {
    if (!modalUbigeo || !formUbigeo) return;

    elementoConFocoAntesDelModal = document.activeElement;

    formUbigeo.reset();
    limpiarErroresFormularioUbigeo();

    if (modoFormularioUbigeo) modoFormularioUbigeo.value = 'crear';
    if (ubigeoCodigo) {
        ubigeoCodigo.value = '';
        ubigeoCodigo.readOnly = false;
        ubigeoCodigo.classList.remove('maintenance-form__group--readonly');
    }
    if (ubigeoRegion) ubigeoRegion.value = '';
    if (tituloModalUbigeo) tituloModalUbigeo.textContent = 'Nuevo registro de ubigeo';
    if (descripcionModalUbigeo) descripcionModalUbigeo.textContent = 'Código de ubicación geográfica del país.';
    cambiarEstadoBotonGuardar(false);

    mostrarModalUbigeo();
}

function abrirModalEditarUbigeo(ubigeo) {
    if (!modalUbigeo || !formUbigeo) return;

    elementoConFocoAntesDelModal = document.activeElement;

    formUbigeo.reset();
    limpiarErroresFormularioUbigeo();

    if (modoFormularioUbigeo) modoFormularioUbigeo.value = 'editar';
    if (ubigeoCodigo) {
        ubigeoCodigo.value = ubigeo.id;
        // El código es la clave primaria -- no se puede modificar al editar.
        ubigeoCodigo.readOnly = true;
    }
    if (ubigeoDepartamento) ubigeoDepartamento.value = ubigeo.departamento ?? '';
    if (ubigeoProvincia) ubigeoProvincia.value = ubigeo.provincia ?? '';
    if (ubigeoDistrito) ubigeoDistrito.value = ubigeo.distrito ?? '';
    if (ubigeoCapital) ubigeoCapital.value = ubigeo.capital ?? '';
    if (ubigeoRegion) ubigeoRegion.value = ubigeo.region_id != null ? String(ubigeo.region_id) : '';
    if (tituloModalUbigeo) tituloModalUbigeo.textContent = 'Editar registro de ubigeo';
    if (descripcionModalUbigeo) descripcionModalUbigeo.textContent = 'Actualiza los datos del registro seleccionado.';
    cambiarEstadoBotonGuardar(false);

    mostrarModalUbigeo();
}

function mostrarModalUbigeo() {
    if (!modalUbigeo) return;

    cerrarMenusAcciones();

    modalUbigeo.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        ubigeoCodigo?.focus();
    }, 0);
}

function cerrarModalUbigeo() {
    if (!modalUbigeo) return;

    modalUbigeo.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (ubigeoCodigo) ubigeoCodigo.readOnly = false;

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

    limpiarErroresFormularioUbigeo();

    const modo = modoFormularioUbigeo?.value ?? 'crear';

    const codigo = String(ubigeoCodigo?.value ?? '').trim();
    const departamento = String(ubigeoDepartamento?.value ?? '').replace(/\s+/g, ' ').trim();
    const provincia = String(ubigeoProvincia?.value ?? '').replace(/\s+/g, ' ').trim();
    const distrito = String(ubigeoDistrito?.value ?? '').replace(/\s+/g, ' ').trim();
    const capital = String(ubigeoCapital?.value ?? '').replace(/\s+/g, ' ').trim();
    const regionId = ubigeoRegion?.value ? Number(ubigeoRegion.value) : null;

    let formularioValido = true;

    if (!/^\d{6}$/.test(codigo)) {
        mostrarErrorCampoUbigeo(ubigeoCodigo, errorUbigeoCodigo, 'El código debe tener exactamente 6 dígitos.');
        formularioValido = false;
    }

    if (departamento === '') {
        mostrarErrorCampoUbigeo(ubigeoDepartamento, errorUbigeoDepartamento, 'Ingresa el departamento.');
        formularioValido = false;
    }

    if (provincia === '') {
        mostrarErrorCampoUbigeo(ubigeoProvincia, errorUbigeoProvincia, 'Ingresa la provincia.');
        formularioValido = false;
    }

    if (distrito === '') {
        mostrarErrorCampoUbigeo(ubigeoDistrito, errorUbigeoDistrito, 'Ingresa el distrito.');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormularioUbigeo('Revisa los campos señalados.');
        return;
    }

    const datos = {
        ubigeo_id: codigo,
        ubigeo_dep: departamento,
        ubigeo_prov: provincia,
        ubigeo_dis: distrito,
        ubigeo_nomcapitallegal: capital,
        regnat_id: regionId
    };

    if (modo === 'editar') {
        await actualizarUbigeo(datos);
        return;
    }

    await crearUbigeo(datos);
}

async function crearUbigeo(datosUbigeo) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/ubigeo?action=crear`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(datosUbigeo)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiUbigeo(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo registrar el ubigeo.');
        }

        cerrarModalUbigeo();
        await cargarUbigeos();
    } catch (error) {
        console.error('Error al registrar el ubigeo:', error);
        mostrarMensajeFormularioUbigeo(error.message || 'No se pudo registrar el ubigeo.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

async function actualizarUbigeo(datosUbigeo) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/ubigeo?action=actualizar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(datosUbigeo)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiUbigeo(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo actualizar el ubigeo.');
        }

        cerrarModalUbigeo();
        await cargarUbigeos();
    } catch (error) {
        console.error('Error al actualizar el ubigeo:', error);
        mostrarMensajeFormularioUbigeo(error.message || 'No se pudo actualizar el ubigeo.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function mostrarErroresApiUbigeo(errors) {
    if (errors.ubigeo_id) mostrarErrorCampoUbigeo(ubigeoCodigo, errorUbigeoCodigo, errors.ubigeo_id);
    if (errors.ubigeo_dep) mostrarErrorCampoUbigeo(ubigeoDepartamento, errorUbigeoDepartamento, errors.ubigeo_dep);
    if (errors.ubigeo_prov) mostrarErrorCampoUbigeo(ubigeoProvincia, errorUbigeoProvincia, errors.ubigeo_prov);
    if (errors.ubigeo_dis) mostrarErrorCampoUbigeo(ubigeoDistrito, errorUbigeoDistrito, errors.ubigeo_dis);
}

function mostrarErrorCampoUbigeo(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormularioUbigeo() {
    [ubigeoCodigo, ubigeoDepartamento, ubigeoProvincia, ubigeoDistrito].forEach((campo) => campo?.classList.remove('is-invalid'));
    [errorUbigeoCodigo, errorUbigeoDepartamento, errorUbigeoProvincia, errorUbigeoDistrito].forEach((el) => {
        if (el) el.textContent = '';
    });

    if (mensajeFormularioUbigeo) {
        mensajeFormularioUbigeo.textContent = '';
        mensajeFormularioUbigeo.hidden = true;
    }
}

function mostrarMensajeFormularioUbigeo(mensaje) {
    if (!mensajeFormularioUbigeo) return;

    mensajeFormularioUbigeo.textContent = mensaje;
    mensajeFormularioUbigeo.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarUbigeo) return;

    btnGuardarUbigeo.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título del
    // modal, así que el botón no repite el nombre del registro.
    const texto = guardando ? 'Guardando...' : 'Aceptar';

    if (textoBtnGuardarUbigeo) textoBtnGuardarUbigeo.textContent = texto;
    btnGuardarUbigeo.setAttribute('title', texto);

    if (iconoBtnGuardarUbigeo) {
        iconoBtnGuardarUbigeo.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Asignar región natural
|--------------------------------------------------------------------------
*/

function seleccionarUbigeoParaAsignarRegion(id) {
    const ubigeo = obtenerUbigeoPorId(id);

    if (!ubigeo) {
        console.error('No se encontró el registro seleccionado.');
        return;
    }

    abrirModalRegionUbigeo(ubigeo);
}

function abrirModalRegionUbigeo(ubigeo) {
    if (!modalRegionUbigeo) return;

    elementoConFocoAntesDelModalRegion = document.activeElement;

    if (ubigeoRegionCodigo) ubigeoRegionCodigo.value = String(ubigeo.id);
    if (ubigeoRegionSeleccion) ubigeoRegionSeleccion.value = ubigeo.region_id != null ? String(ubigeo.region_id) : '';

    if (descripcionModalRegionUbigeo) {
        descripcionModalRegionUbigeo.textContent = `${ubigeo.departamento} - ${ubigeo.provincia} - ${ubigeo.distrito}`;
    }

    limpiarMensajeRegionUbigeo();
    cerrarMenusAcciones();

    modalRegionUbigeo.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        ubigeoRegionSeleccion?.focus();
    }, 0);
}

function cerrarModalRegionUbigeo() {
    if (!modalRegionUbigeo) return;

    modalRegionUbigeo.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    limpiarMensajeRegionUbigeo();

    if (ubigeoRegionCodigo) ubigeoRegionCodigo.value = '';

    if (elementoConFocoAntesDelModalRegion instanceof HTMLElement) {
        elementoConFocoAntesDelModalRegion.focus();
    }
}

async function confirmarRegionUbigeo() {
    const codigo = String(ubigeoRegionCodigo?.value ?? '');
    const regionId = ubigeoRegionSeleccion?.value ? Number(ubigeoRegionSeleccion.value) : null;

    if (codigo === '') {
        mostrarMensajeRegionUbigeo('No se pudo identificar el registro seleccionado.');
        return;
    }

    limpiarMensajeRegionUbigeo();
    cambiarEstadoBotonConfirmarRegion(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/ubigeo?action=asignar_region`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ ubigeo_id: codigo, regnat_id: regionId })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo asignar la región natural.');
        }

        cerrarModalRegionUbigeo();
        await cargarUbigeos();
    } catch (error) {
        console.error('Error al asignar la región natural:', error);
        mostrarMensajeRegionUbigeo(error.message || 'No se pudo asignar la región natural.');
    } finally {
        cambiarEstadoBotonConfirmarRegion(false);
    }
}

function cambiarEstadoBotonConfirmarRegion(procesando) {
    if (!btnConfirmarRegionUbigeo) return;

    btnConfirmarRegionUbigeo.disabled = procesando;

    if (textoBtnConfirmarRegionUbigeo) {
        textoBtnConfirmarRegionUbigeo.textContent = procesando ? 'Guardando...' : 'Guardar';
    }
}

function mostrarMensajeRegionUbigeo(mensaje) {
    if (!mensajeRegionUbigeo) return;

    mensajeRegionUbigeo.textContent = mensaje;
    mensajeRegionUbigeo.hidden = false;
}

function limpiarMensajeRegionUbigeo() {
    if (!mensajeRegionUbigeo) return;

    mensajeRegionUbigeo.textContent = '';
    mensajeRegionUbigeo.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Eliminar ubigeo
|--------------------------------------------------------------------------
*/

function seleccionarUbigeoParaEliminar(id) {
    const ubigeo = obtenerUbigeoPorId(id);

    if (!ubigeo) {
        console.error('No se encontró el registro seleccionado.');
        return;
    }

    abrirModalEliminarUbigeo(ubigeo);
}

function abrirModalEliminarUbigeo(ubigeo) {
    if (!modalEliminarUbigeo) return;

    elementoConFocoAntesDelModalEliminar = document.activeElement;

    if (ubigeoEliminarCodigo) ubigeoEliminarCodigo.value = String(ubigeo.id);

    if (descripcionModalEliminarUbigeo) {
        descripcionModalEliminarUbigeo.textContent = `¿Deseas eliminar permanentemente el registro "${ubigeo.departamento} - ${ubigeo.distrito}" (${ubigeo.id})?`;
    }

    limpiarMensajeEliminarUbigeo();
    cerrarMenusAcciones();

    modalEliminarUbigeo.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        btnConfirmarEliminarUbigeo?.focus();
    }, 0);
}

function cerrarModalEliminarUbigeo(forzarCierre = false) {
    if (btnConfirmarEliminarUbigeo?.disabled && !forzarCierre) return;

    if (!modalEliminarUbigeo) return;

    modalEliminarUbigeo.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    limpiarMensajeEliminarUbigeo();

    if (ubigeoEliminarCodigo) ubigeoEliminarCodigo.value = '';

    if (
        elementoConFocoAntesDelModalEliminar instanceof HTMLElement
        && document.body.contains(elementoConFocoAntesDelModalEliminar)
    ) {
        elementoConFocoAntesDelModalEliminar.focus();
    }

    elementoConFocoAntesDelModalEliminar = null;
}

async function confirmarEliminacionUbigeo() {
    const codigo = String(ubigeoEliminarCodigo?.value ?? '');
    const ubigeo = obtenerUbigeoPorId(codigo);

    if (!ubigeo) {
        mostrarMensajeEliminarUbigeo('No se pudo identificar el registro seleccionado.');
        return;
    }

    limpiarMensajeEliminarUbigeo();
    cambiarEstadoBotonEliminar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/ubigeo?action=eliminar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ ubigeo_id: codigo })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar el registro.');
        }

        cambiarEstadoBotonEliminar(false);
        cerrarModalEliminarUbigeo(true);

        await cargarUbigeos();
    } catch (error) {
        console.error('Error al eliminar el registro:', error);
        mostrarMensajeEliminarUbigeo(error.message || 'No se pudo eliminar el registro.');
    } finally {
        cambiarEstadoBotonEliminar(false);
    }
}

function cambiarEstadoBotonEliminar(procesando) {
    if (!btnConfirmarEliminarUbigeo) return;

    btnConfirmarEliminarUbigeo.disabled = procesando;

    if (!textoBtnConfirmarEliminarUbigeo) return;

    textoBtnConfirmarEliminarUbigeo.textContent = procesando ? 'Eliminando...' : 'Eliminar';
}

function mostrarMensajeEliminarUbigeo(mensaje) {
    if (!mensajeEliminarUbigeo) return;

    mensajeEliminarUbigeo.textContent = mensaje;
    mensajeEliminarUbigeo.hidden = false;
}

function limpiarMensajeEliminarUbigeo() {
    if (!mensajeEliminarUbigeo) return;

    mensajeEliminarUbigeo.textContent = '';
    mensajeEliminarUbigeo.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Buscar ubigeo por ID
|--------------------------------------------------------------------------
*/

function obtenerUbigeoPorId(id) {
    return ubigeos.find((ubigeo) => String(ubigeo.id) === String(id)) ?? null;
}

/*
|--------------------------------------------------------------------------
| Contadores
|--------------------------------------------------------------------------
*/

function actualizarContadoresPaginados(cantidadFiltrada, cantidadTotal) {
    if (totalUbigeos) {
        totalUbigeos.textContent =
            cantidadFiltrada === 1
                ? 'Se encontró 1 ubigeo.'
                : `Se encontraron ${cantidadFiltrada} ubigeos.`;
    }

    if (!resumenUbigeos) return;

    if (cantidadFiltrada === 0) {
        resumenUbigeos.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaUbigeos === 'todos') {
        resumenUbigeos.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaUbigeos);
    const inicio = (paginaActualUbigeos - 1) * limite + 1;
    const fin = Math.min(paginaActualUbigeos * limite, cantidadFiltrada);

    resumenUbigeos.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

/*
|--------------------------------------------------------------------------
| Estados visuales
|--------------------------------------------------------------------------
*/

function mostrarEstadoCarga() {
    if (tablaUbigeosBody) {
        tablaUbigeosBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando ubigeos...</span>
                </td>
            </tr>
        `;
    }

    if (totalUbigeos) totalUbigeos.textContent = 'Consultando ubigeos...';
    if (resumenUbigeos) resumenUbigeos.textContent = 'Cargando registros...';
}

function mostrarEstadoError(mensaje) {
    if (tablaUbigeosBody) {
        tablaUbigeosBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }

    if (totalUbigeos) totalUbigeos.textContent = 'No se pudieron consultar los ubigeos.';
    if (resumenUbigeos) resumenUbigeos.textContent = 'No hay información disponible.';
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/

function normalizarTexto(valor) {
    return String(valor ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim()
        .toLowerCase();
}
})();
