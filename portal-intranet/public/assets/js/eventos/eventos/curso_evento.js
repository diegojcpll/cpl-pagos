'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let cursosEventos = [];
let tiposDisponibles = [];

let cursosEventosFiltradosActuales = [];
let paginaActualCursosEventos = 1;
let registrosPorPaginaCursosEventos = 5;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaCursosEventosBody = document.getElementById('tablaCursosEventosBody');
const totalCursosEventos = document.getElementById('totalCursosEventos');
const resumenCursosEventos = document.getElementById('resumenCursosEventos');

const buscarCursoEventoInput = document.getElementById('buscarCursoEvento');
const filtrarTipoCursoEventoSelect = document.getElementById('filtrarTipoCursoEvento');
const filtrarEstadoCursoEventoSelect = document.getElementById('filtrarEstadoCursoEvento');
const btnLimpiarFiltrosCursoEvento = document.getElementById('btnLimpiarFiltrosCursoEvento');

const registrosPorPaginaCursosEventosSelect = document.getElementById('registrosPorPaginaCursosEventos');
const registrosPorPaginaCursosEventosInferiorSelect = document.getElementById('registrosPorPaginaCursosEventosInferior');

const paginacionCursosEventosSuperior = document.getElementById('paginacionCursosEventosSuperior');
const paginacionCursosEventosInferior = document.getElementById('paginacionCursosEventosInferior');

/*
|--------------------------------------------------------------------------
| Elementos del formulario de curso/evento
|--------------------------------------------------------------------------
*/

const btnNuevoCursoEvento = document.getElementById('btnNuevoCursoEvento');
const vistaListaCursoEvento = document.getElementById('vistaListaCursoEvento');
const vistaFormularioCursoEvento = document.getElementById('vistaFormularioCursoEvento');
const btnVolverListaCursoEvento = document.getElementById('btnVolverListaCursoEvento');
const formCursoEvento = document.getElementById('formCursoEvento');
const btnCancelarCursoEvento = document.getElementById('btnCancelarCursoEvento');
const tituloVistaFormularioCursoEvento = document.getElementById('tituloVistaFormularioCursoEvento');
const descripcionModalCursoEvento = document.getElementById('descripcionModalCursoEvento');
const modoFormularioCursoEvento = document.getElementById('modoFormularioCursoEvento');
const cursoEventoId = document.getElementById('cursoEventoId');
const cursoEventoNombre = document.getElementById('cursoEventoNombre');
const cursoEventoTipo = document.getElementById('cursoEventoTipo');
const cursoEventoDescripcion = document.getElementById('cursoEventoDescripcion');
const cursoEventoFechaInicio = document.getElementById('cursoEventoFechaInicio');
const cursoEventoFechaFin = document.getElementById('cursoEventoFechaFin');
const cursoEventoCostoColegiado = document.getElementById('cursoEventoCostoColegiado');
const cursoEventoCostoExterno = document.getElementById('cursoEventoCostoExterno');
const cursoEventoHoras = document.getElementById('cursoEventoHoras');
const cursoEventoCreditos = document.getElementById('cursoEventoCreditos');
const cursoEventoEstado = document.getElementById('cursoEventoEstado');
const textoBtnGuardarCursoEvento = document.getElementById('textoBtnGuardarCursoEvento');
const iconoBtnGuardarCursoEvento = document.getElementById('iconoBtnGuardarCursoEvento');
const btnGuardarCursoEvento = document.getElementById('btnGuardarCursoEvento');
const mensajeFormularioCursoEvento = document.getElementById('mensajeFormularioCursoEvento');
const errorCursoEventoNombre = document.getElementById('errorCursoEventoNombre');
const errorCursoEventoDescripcion = document.getElementById('errorCursoEventoDescripcion');
const errorCursoEventoFechaFin = document.getElementById('errorCursoEventoFechaFin');

/*
|--------------------------------------------------------------------------
| Elementos del modal de cambio de estado
|--------------------------------------------------------------------------
*/

const modalEstadoCursoEvento = document.getElementById('modalEstadoCursoEvento');
const btnCerrarModalEstadoCursoEvento = document.getElementById('btnCerrarModalEstadoCursoEvento');
const btnCancelarEstadoCursoEvento = document.getElementById('btnCancelarEstadoCursoEvento');
const btnConfirmarEstadoCursoEvento = document.getElementById('btnConfirmarEstadoCursoEvento');
const tituloModalEstadoCursoEvento = document.getElementById('tituloModalEstadoCursoEvento');
const descripcionModalEstadoCursoEvento = document.getElementById('descripcionModalEstadoCursoEvento');
const ayudaModalEstadoCursoEvento = document.getElementById('ayudaModalEstadoCursoEvento');
const iconoModalEstadoCursoEvento = document.getElementById('iconoModalEstadoCursoEvento');
const cursoEventoEstadoId = document.getElementById('cursoEventoEstadoId');
const cursoEventoNuevoEstado = document.getElementById('cursoEventoNuevoEstado');
const mensajeEstadoCursoEvento = document.getElementById('mensajeEstadoCursoEvento');
const textoBtnConfirmarEstadoCursoEvento = document.getElementById('textoBtnConfirmarEstadoCursoEvento');

let elementoConFocoAntesDelModalEstado = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de eliminación
|--------------------------------------------------------------------------
*/

const modalEliminarCursoEvento = document.getElementById('modalEliminarCursoEvento');
const btnCerrarModalEliminarCursoEvento = document.getElementById('btnCerrarModalEliminarCursoEvento');
const btnCancelarEliminarCursoEvento = document.getElementById('btnCancelarEliminarCursoEvento');
const btnConfirmarEliminarCursoEvento = document.getElementById('btnConfirmarEliminarCursoEvento');
const descripcionModalEliminarCursoEvento = document.getElementById('descripcionModalEliminarCursoEvento');
const cursoEventoEliminarId = document.getElementById('cursoEventoEliminarId');
const mensajeEliminarCursoEvento = document.getElementById('mensajeEliminarCursoEvento');
const textoBtnConfirmarEliminarCursoEvento = document.getElementById('textoBtnConfirmarEliminarCursoEvento');

let elementoConFocoAntesDelModalEliminar = null;

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarCursosEventos();

async function iniciarCursosEventos() {
    configurarEventos();
    await Promise.all([cargarTipos(), cargarCursosEventos()]);
}

/*
|--------------------------------------------------------------------------
| Configurar eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    document.addEventListener('click', controlarClickPaginacionCursosEventos);

    buscarCursoEventoInput?.addEventListener('input', () => {
        paginaActualCursosEventos = 1;
        aplicarFiltros();
    });

    filtrarTipoCursoEventoSelect?.addEventListener('change', () => {
        paginaActualCursosEventos = 1;
        aplicarFiltros();
    });

    filtrarEstadoCursoEventoSelect?.addEventListener('change', () => {
        paginaActualCursosEventos = 1;
        aplicarFiltros();
    });

    btnLimpiarFiltrosCursoEvento?.addEventListener('click', limpiarFiltrosCursoEvento);

    registrosPorPaginaCursosEventosSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);
    registrosPorPaginaCursosEventosInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);

    btnNuevoCursoEvento?.addEventListener('click', abrirVistaCrearCursoEvento);
    btnVolverListaCursoEvento?.addEventListener('click', cerrarVistaFormularioCursoEvento);
    btnCancelarCursoEvento?.addEventListener('click', cerrarVistaFormularioCursoEvento);

    cursoEventoNombre?.addEventListener('input', () => {
        cursoEventoNombre.classList.remove('is-invalid');
        if (errorCursoEventoNombre) errorCursoEventoNombre.textContent = '';
    });

    cursoEventoDescripcion?.addEventListener('input', () => {
        cursoEventoDescripcion.classList.remove('is-invalid');
        if (errorCursoEventoDescripcion) errorCursoEventoDescripcion.textContent = '';
    });

    cursoEventoFechaFin?.addEventListener('change', () => {
        cursoEventoFechaFin.classList.remove('is-invalid');
        if (errorCursoEventoFechaFin) errorCursoEventoFechaFin.textContent = '';
    });

    formCursoEvento?.addEventListener('submit', controlarEnvioFormulario);

    document.addEventListener('click', controlarClickDocumento);
    document.addEventListener('keydown', controlarTeclado);
    window.addEventListener('resize', cerrarMenusAcciones);

    btnCerrarModalEstadoCursoEvento?.addEventListener('click', cerrarModalEstadoCursoEvento);
    btnCancelarEstadoCursoEvento?.addEventListener('click', cerrarModalEstadoCursoEvento);
    btnConfirmarEstadoCursoEvento?.addEventListener('click', confirmarEstadoCursoEvento);

    btnCerrarModalEliminarCursoEvento?.addEventListener('click', () => cerrarModalEliminarCursoEvento());
    btnCancelarEliminarCursoEvento?.addEventListener('click', () => cerrarModalEliminarCursoEvento());
    btnConfirmarEliminarCursoEvento?.addEventListener('click', confirmarEliminacionCursoEvento);

    // Cerrar cualquier maintenance-modal al hacer clic en su fondo oscuro
    // (mismo patrón data-close-modal que categorias.js).
    document.addEventListener('click', (evento) => {
        const fondo = evento.target.closest('[data-close-modal]');
        if (!fondo) return;

        const cierres = {
            'estado-curso-evento': cerrarModalEstadoCursoEvento,
            'eliminar-curso-evento': () => cerrarModalEliminarCursoEvento(),
        };

        cierres[fondo.dataset.closeModal]?.();
    });
}

/*
|--------------------------------------------------------------------------
| Consultar tipos de curso/evento disponibles (para los <select>)
|--------------------------------------------------------------------------
*/

async function cargarTipos() {
    try {
        const endpoint = `${window.basePath}/api/eventos/eventos/curso_evento?action=tipos`;

        const respuesta = await fetch(endpoint, { credentials: 'same-origin' });
        const resultado = await respuesta.json();

        tiposDisponibles = Array.isArray(resultado.data) ? resultado.data : [];

        poblarSelectsDeTipos();
    } catch (error) {
        console.error('Error al cargar los tipos de curso/evento:', error);
    }
}

function poblarSelectsDeTipos() {
    const opciones = tiposDisponibles
        .map((tipo) => `<option value="${escaparHtml(tipo.id)}">${escaparHtml(tipo.nombre)}</option>`)
        .join('');

    if (cursoEventoTipo) {
        cursoEventoTipo.innerHTML = `<option value="">Sin asignar</option>${opciones}`;
    }

    if (filtrarTipoCursoEventoSelect) {
        filtrarTipoCursoEventoSelect.innerHTML = `<option value="">Todos los tipos</option>${opciones}`;
    }
}

/*
|--------------------------------------------------------------------------
| Consultar cursos/eventos
|--------------------------------------------------------------------------
*/

async function cargarCursosEventos() {
    mostrarEstadoCarga();

    try {
        const endpoint = `${window.basePath}/api/eventos/eventos/curso_evento?action=listar`;

        const respuesta = await fetch(endpoint, {
            method: 'GET',
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los cursos y eventos.');
        }

        cursosEventos = Array.isArray(resultado.data) ? resultado.data : [];

        aplicarFiltros();
    } catch (error) {
        console.error('Error al cargar los cursos y eventos:', error);
        mostrarEstadoError(error.message || 'No se pudieron cargar los cursos y eventos.');
    }
}

/*
|--------------------------------------------------------------------------
| Aplicar búsqueda y filtros
|--------------------------------------------------------------------------
*/

function aplicarFiltros() {
    cerrarMenusAcciones();

    const textoBusqueda = normalizarTexto(buscarCursoEventoInput?.value ?? '');
    const tipoSeleccionado = String(filtrarTipoCursoEventoSelect?.value ?? '');
    const estadoSeleccionado = String(filtrarEstadoCursoEventoSelect?.value ?? '');

    const filtrados = cursosEventos.filter((curso) => {
        const nombre = normalizarTexto(curso.nombre);
        const descripcion = normalizarTexto(curso.descripcion);

        const coincideBusqueda =
            textoBusqueda === ''
            || nombre.includes(textoBusqueda)
            || descripcion.includes(textoBusqueda);

        const coincideTipo =
            tipoSeleccionado === ''
            || String(curso.tceId) === tipoSeleccionado;

        const coincideEstado =
            estadoSeleccionado === ''
            || String(curso.estado) === estadoSeleccionado;

        return coincideBusqueda && coincideTipo && coincideEstado;
    });

    cursosEventosFiltradosActuales = filtrados;

    const totalPaginas = obtenerTotalPaginasCursosEventos();

    if (paginaActualCursosEventos > totalPaginas) {
        paginaActualCursosEventos = Math.max(totalPaginas, 1);
    }

    renderizarPaginaCursosEventos();
}

/*
|--------------------------------------------------------------------------
| Limpiar filtros
|--------------------------------------------------------------------------
*/

function limpiarFiltrosCursoEvento() {
    if (buscarCursoEventoInput) buscarCursoEventoInput.value = '';
    if (filtrarTipoCursoEventoSelect) filtrarTipoCursoEventoSelect.value = '';
    if (filtrarEstadoCursoEventoSelect) filtrarEstadoCursoEventoSelect.value = '';

    paginaActualCursosEventos = 1;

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
        ?? registrosPorPaginaCursosEventosSelect?.value
        ?? 'todos'
    );

    registrosPorPaginaCursosEventos = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaCursosEventosSelect) registrosPorPaginaCursosEventosSelect.value = valor;
    if (registrosPorPaginaCursosEventosInferiorSelect) registrosPorPaginaCursosEventosInferiorSelect.value = valor;

    paginaActualCursosEventos = 1;

    renderizarPaginaCursosEventos();
}

function renderizarPaginaCursosEventos() {
    const totalResultados = cursosEventosFiltradosActuales.length;
    const totalPaginas = obtenerTotalPaginasCursosEventos();

    if (paginaActualCursosEventos > totalPaginas) {
        paginaActualCursosEventos = Math.max(totalPaginas, 1);
    }

    let registrosPagina = cursosEventosFiltradosActuales;

    if (registrosPorPaginaCursosEventos !== 'todos') {
        const limite = Number(registrosPorPaginaCursosEventos);
        const inicio = (paginaActualCursosEventos - 1) * limite;

        registrosPagina = cursosEventosFiltradosActuales.slice(inicio, inicio + limite);
    }

    renderizarCursosEventos(registrosPagina);
    actualizarContadoresPaginados(totalResultados, cursosEventos.length);
    renderizarPaginacionCursosEventos(totalPaginas);
}

function obtenerTotalPaginasCursosEventos() {
    if (registrosPorPaginaCursosEventos === 'todos') return 1;

    const limite = Number(registrosPorPaginaCursosEventos);

    if (limite <= 0) return 1;

    return Math.max(1, Math.ceil(cursosEventosFiltradosActuales.length / limite));
}

function cambiarPaginaCursosEventos(pagina) {
    const totalPaginas = obtenerTotalPaginasCursosEventos();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualCursosEventos) return;

    paginaActualCursosEventos = pagina;

    renderizarPaginaCursosEventos();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionCursosEventos(totalPaginas) {
    const html = crearControlesPaginacionCursosEventos(totalPaginas);

    [paginacionCursosEventosSuperior, paginacionCursosEventosInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionCursosEventos(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesCursosEventos(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActualCursosEventos;

        return `
            <button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}
            >${pagina}</button>
        `;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualCursosEventos - 1}"
            aria-label="Página anterior" title="Página anterior" ${paginaActualCursosEventos <= 1 ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>

        ${botones}

        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualCursosEventos + 1}"
            aria-label="Página siguiente" title="Página siguiente" ${paginaActualCursosEventos >= paginasDisponibles ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function obtenerPaginasVisiblesCursosEventos(totalPaginas) {
    if (totalPaginas <= 5) return Array.from({ length: totalPaginas }, (_, i) => i + 1);
    if (paginaActualCursosEventos <= 3) return [1, 2, 3, '...', totalPaginas];
    if (paginaActualCursosEventos >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    return [1, '...', paginaActualCursosEventos, '...', totalPaginas];
}

function controlarClickPaginacionCursosEventos(evento) {
    const boton = evento.target.closest('[data-pagination-page]');

    if (!boton || boton.disabled) return;

    cambiarPaginaCursosEventos(Number(boton.dataset.paginationPage));
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function renderizarCursosEventos(registros) {
    if (!tablaCursosEventosBody) return;

    if (registros.length === 0) {
        tablaCursosEventosBody.innerHTML = `
            <tr>
                <td colspan="9" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron cursos ni eventos.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaCursosEventosBody.innerHTML = registros.map(crearFilaCursoEvento).join('');
}

/*
|--------------------------------------------------------------------------
| Formatear fecha
|--------------------------------------------------------------------------
*/

function formatearFecha(valor) {
    if (!valor) return '-';

    const fecha = new Date(String(valor).replace(' ', 'T'));

    if (Number.isNaN(fecha.getTime())) return '-';

    const dd = String(fecha.getDate()).padStart(2, '0');
    const mm = String(fecha.getMonth() + 1).padStart(2, '0');
    const yyyy = fecha.getFullYear();
    let hh = fecha.getHours();
    const mi = String(fecha.getMinutes()).padStart(2, '0');
    const ampm = hh >= 12 ? 'pm' : 'am';
    hh = hh % 12 || 12;

    return `${dd}/${mm}/${yyyy} ${hh}:${mi} ${ampm}`;
}

/** Fecha arriba y hora abajo (cada una en su línea, sin partirse): ocupa menos ancho que «fecha hora am/pm» en una sola. */
function formatearFechaDosLineas(valor) {
    const texto = formatearFecha(valor);
    const corte = texto.indexOf(' ');

    return corte === -1
        ? texto
        : `<span class="fecha-dia">${texto.slice(0, corte)}</span><span class="fecha-hora">${texto.slice(corte + 1)}</span>`;
}

function formatearFechaParaInput(valor) {
    if (!valor) return '';

    const fecha = new Date(String(valor).replace(' ', 'T'));

    if (Number.isNaN(fecha.getTime())) return '';

    const yyyy = fecha.getFullYear();
    const mm = String(fecha.getMonth() + 1).padStart(2, '0');
    const dd = String(fecha.getDate()).padStart(2, '0');
    const hh = String(fecha.getHours()).padStart(2, '0');
    const mi = String(fecha.getMinutes()).padStart(2, '0');

    return `${yyyy}-${mm}-${dd}T${hh}:${mi}`;
}

/*
|--------------------------------------------------------------------------
| Crear fila de curso/evento
|--------------------------------------------------------------------------
*/

/** Un costo en 0 o vacío se muestra como «Gratis»; si no, «S/ 40.00». */
function textoCostoEvento(valor) {
    const numero = Number(valor ?? 0);

    return Number.isFinite(numero) && numero > 0 ? 'S/ ' + numero.toFixed(2) : 'Gratis';
}

function crearFilaCursoEvento(curso) {
    const estaActivo = String(curso.estado) === '1';

    const claseEstado = estaActivo ? 'status-badge--active' : 'status-badge--inactive';
    const accionEstado = estaActivo ? 'Desactivar' : 'Activar';
    const iconoEstado = estaActivo ? 'fa-solid fa-ban' : 'fa-solid fa-check';

    const permisos = window.cursoEventoPermissions ?? {};
    const id = escaparHtml(curso.id);
    const nombre = escaparHtml(curso.nombre);
    const tipoNombre = escaparHtml(curso.tceNombre);

    const botonEditar = permisos.canEdit
        ? `
            <button type="button" class="row-actions-button" data-action="editar" data-id="${id}" title="Editar registro" aria-label="Editar ${nombre}">
                <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
            </button>
        `
        : '';

    const botonDuplicar = permisos.canCreate
        ? `
            <button type="button" class="row-actions-button" data-action="duplicar" data-id="${id}" title="Duplicar registro" aria-label="Duplicar ${nombre}">
                <i class="fa-regular fa-copy" aria-hidden="true"></i>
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
            <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${id}" title="Eliminar registro" aria-label="Eliminar ${nombre}">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            </button>
        `
        : '';

    return `
        <tr>
            <td>${id}</td>
            <td class="category-name">${nombre}</td>
            <td>${tipoNombre !== '' ? tipoNombre : '-'}</td>
            <td>${formatearFechaDosLineas(curso.fechaInicio)}</td>
            <td>${formatearFechaDosLineas(curso.fechaFin)}</td>
            <td>${textoCostoEvento(curso.costoColegiado) === 'Gratis' && textoCostoEvento(curso.costoExterno) === 'Gratis' ? 'Gratis' : `${textoCostoEvento(curso.costoColegiado)} / ${textoCostoEvento(curso.costoExterno)}`}</td>
            <td>${Number(curso.inscritos ?? 0)}</td>
            <td><span class="status-badge ${claseEstado}">${escaparHtml(curso.estado_texto)}</span></td>
            <td class="column-actions">
                <div class="row-actions row-actions--inline">
                    ${botonEditar}
                    ${botonDuplicar}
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
        seleccionarCursoEventoParaEditar(id);
        return;
    }

    if (accion === 'duplicar') {
        cerrarMenusAcciones();
        seleccionarCursoEventoParaDuplicar(id);
        return;
    }

    if (accion === 'cambiar-estado') {
        cerrarMenusAcciones();
        seleccionarCursoEventoParaCambiarEstado(id);
        return;
    }

    if (accion === 'eliminar') {
        cerrarMenusAcciones();
        seleccionarCursoEventoParaEliminar(id);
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

    if (modalEliminarCursoEvento && !modalEliminarCursoEvento.hidden) {
        cerrarModalEliminarCursoEvento();
        return;
    }

    if (modalEstadoCursoEvento && !modalEstadoCursoEvento.hidden) {
        cerrarModalEstadoCursoEvento();
        return;
    }

    cerrarMenusAcciones();
}

/*
|--------------------------------------------------------------------------
| Crear / editar curso/evento
|--------------------------------------------------------------------------
*/

function seleccionarCursoEventoParaEditar(id) {
    const curso = obtenerCursoEventoPorId(id);

    if (!curso) {
        console.error('No se encontró el registro seleccionado.');
        return;
    }

    abrirVistaEditarCursoEvento(curso);
}

function seleccionarCursoEventoParaDuplicar(id) {
    const curso = obtenerCursoEventoPorId(id);

    if (!curso || !window.cursoEventoPermissions?.canCreate) return;

    abrirVistaDuplicarCursoEvento(curso);
}

function abrirVistaCrearCursoEvento() {
    if (!vistaFormularioCursoEvento || !formCursoEvento) return;

    formCursoEvento.reset();
    limpiarErroresFormularioCursoEvento();

    if (modoFormularioCursoEvento) modoFormularioCursoEvento.value = 'crear';
    if (cursoEventoId) cursoEventoId.value = '';
    if (cursoEventoTipo) cursoEventoTipo.value = '';
    if (cursoEventoEstado) cursoEventoEstado.checked = true;
    if (tituloVistaFormularioCursoEvento) tituloVistaFormularioCursoEvento.textContent = 'Nuevo curso / evento';
    if (descripcionModalCursoEvento) descripcionModalCursoEvento.textContent = 'Datos del curso o evento a gestionar.';
    cambiarEstadoBotonGuardar(false);

    mostrarVistaFormularioCursoEvento();
}

function abrirVistaEditarCursoEvento(curso) {
    if (!vistaFormularioCursoEvento || !formCursoEvento) return;

    formCursoEvento.reset();
    limpiarErroresFormularioCursoEvento();

    if (modoFormularioCursoEvento) modoFormularioCursoEvento.value = 'editar';
    if (cursoEventoId) cursoEventoId.value = curso.id;
    if (cursoEventoNombre) cursoEventoNombre.value = curso.nombre ?? '';
    if (cursoEventoTipo) cursoEventoTipo.value = curso.tceId != null ? String(curso.tceId) : '';
    if (cursoEventoDescripcion) cursoEventoDescripcion.value = curso.descripcion ?? '';
    if (cursoEventoFechaInicio) cursoEventoFechaInicio.value = formatearFechaParaInput(curso.fechaInicio);
    if (cursoEventoFechaFin) cursoEventoFechaFin.value = formatearFechaParaInput(curso.fechaFin);
    if (cursoEventoCostoColegiado) cursoEventoCostoColegiado.value = curso.costoColegiado ?? '';
    if (cursoEventoCostoExterno) cursoEventoCostoExterno.value = curso.costoExterno ?? '';
    if (cursoEventoHoras) cursoEventoHoras.value = curso.horas ?? '';
    if (cursoEventoCreditos) cursoEventoCreditos.value = curso.creditos ?? '';
    if (cursoEventoEstado) cursoEventoEstado.checked = String(curso.estado) === '1';
    if (tituloVistaFormularioCursoEvento) tituloVistaFormularioCursoEvento.textContent = 'Editar curso / evento';
    if (descripcionModalCursoEvento) descripcionModalCursoEvento.textContent = 'Actualiza los datos del registro seleccionado.';
    cambiarEstadoBotonGuardar(false);

    mostrarVistaFormularioCursoEvento();
}

// Formulario de un registro NUEVO, precargado con los datos del seleccionado.
// Se guarda como cualquier alta: el original no se toca.
function abrirVistaDuplicarCursoEvento(curso) {
    abrirVistaEditarCursoEvento(curso);

    if (modoFormularioCursoEvento) modoFormularioCursoEvento.value = 'crear';
    if (cursoEventoId) cursoEventoId.value = '';
    if (tituloVistaFormularioCursoEvento) tituloVistaFormularioCursoEvento.textContent = 'Duplicar curso / evento';
    if (descripcionModalCursoEvento) descripcionModalCursoEvento.textContent = 'Se creará un registro nuevo con estos datos. Revísalos antes de guardar.';
    cambiarEstadoBotonGuardar(false);
}

function mostrarVistaFormularioCursoEvento() {
    if (!vistaListaCursoEvento || !vistaFormularioCursoEvento) return;

    cerrarMenusAcciones();

    vistaListaCursoEvento.hidden = true;
    vistaFormularioCursoEvento.hidden = false;
    window.scrollTo({ top: 0, behavior: 'smooth' });

    window.setTimeout(() => {
        cursoEventoNombre?.focus();
    }, 0);
}

function cerrarVistaFormularioCursoEvento() {
    if (!vistaListaCursoEvento || !vistaFormularioCursoEvento) return;

    vistaFormularioCursoEvento.hidden = true;
    vistaListaCursoEvento.hidden = false;

    btnNuevoCursoEvento?.focus();
}

/*
|--------------------------------------------------------------------------
| Envío del formulario
|--------------------------------------------------------------------------
*/

async function controlarEnvioFormulario(evento) {
    evento.preventDefault();

    limpiarErroresFormularioCursoEvento();

    const modo = modoFormularioCursoEvento?.value ?? 'crear';

    if (modo === 'editar') {
        const id = Number(cursoEventoId?.value ?? 0);

        if (id <= 0) {
            mostrarMensajeFormularioCursoEvento('No se pudo identificar el registro seleccionado.');
            return;
        }
    }

    const nombre = String(cursoEventoNombre?.value ?? '').replace(/\s+/g, ' ').trim();
    const tceId = cursoEventoTipo?.value ? Number(cursoEventoTipo.value) : null;
    const descripcion = String(cursoEventoDescripcion?.value ?? '').trim();
    const fechaInicio = cursoEventoFechaInicio?.value || null;
    const fechaFin = cursoEventoFechaFin?.value || null;
    const costoColegiado = cursoEventoCostoColegiado?.value || null;
    const costoExterno = cursoEventoCostoExterno?.value || null;
    const horas = cursoEventoHoras?.value || null;
    const creditos = cursoEventoCreditos?.value || null;
    const estado = cursoEventoEstado?.checked ? 1 : 0;

    let formularioValido = true;

    if (nombre === '') {
        mostrarErrorCampoCursoEvento(cursoEventoNombre, errorCursoEventoNombre, 'Ingresa el nombre del curso o evento.');
        formularioValido = false;
    } else if (nombre.length > 150) {
        mostrarErrorCampoCursoEvento(cursoEventoNombre, errorCursoEventoNombre, 'El nombre admite como máximo 150 caracteres.');
        formularioValido = false;
    }

    if (descripcion.length > 255) {
        mostrarErrorCampoCursoEvento(cursoEventoDescripcion, errorCursoEventoDescripcion, 'La descripción admite como máximo 255 caracteres.');
        formularioValido = false;
    }

    // Validación agregada -- no estaba en el formulario original: evita
    // registrar una fecha de fin anterior a la de inicio.
    if (fechaInicio && fechaFin && new Date(fechaFin) < new Date(fechaInicio)) {
        mostrarErrorCampoCursoEvento(cursoEventoFechaFin, errorCursoEventoFechaFin, 'Debe ser igual o posterior a la fecha de inicio.');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormularioCursoEvento('Revisa los campos señalados.');
        return;
    }

    const datosCursoEvento = {
        ce_nombre: nombre,
        tce_id: tceId,
        ce_descripcion: descripcion,
        ce_fecha_inicio: fechaInicio,
        ce_fecha_fin: fechaFin,
        ce_costo_colegiado: costoColegiado,
        ce_costo_externo: costoExterno,
        ce_horas: horas,
        ce_creditos: creditos,
        ce_estado: estado
    };

    if (modo === 'editar') {
        datosCursoEvento.ce_id = Number(cursoEventoId?.value ?? 0);
        await actualizarCursoEvento(datosCursoEvento);
        return;
    }

    await crearCursoEvento(datosCursoEvento);
}

/*
|--------------------------------------------------------------------------
| Registrar curso/evento
|--------------------------------------------------------------------------
*/

async function crearCursoEvento(datosCursoEvento) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/api/eventos/eventos/curso_evento?action=crear`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(datosCursoEvento)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiCursoEvento(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo registrar el curso o evento.');
        }

        cerrarVistaFormularioCursoEvento();
        await cargarCursosEventos();
    } catch (error) {
        console.error('Error al registrar el curso o evento:', error);
        mostrarMensajeFormularioCursoEvento(error.message || 'No se pudo registrar el curso o evento.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

/*
|--------------------------------------------------------------------------
| Actualizar curso/evento
|--------------------------------------------------------------------------
*/

async function actualizarCursoEvento(datosCursoEvento) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/api/eventos/eventos/curso_evento?action=actualizar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(datosCursoEvento)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiCursoEvento(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo actualizar el curso o evento.');
        }

        cerrarVistaFormularioCursoEvento();
        await cargarCursosEventos();
    } catch (error) {
        console.error('Error al actualizar el curso o evento:', error);
        mostrarMensajeFormularioCursoEvento(error.message || 'No se pudo actualizar el curso o evento.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function mostrarErroresApiCursoEvento(errors) {
    if (errors.ce_nombre) {
        mostrarErrorCampoCursoEvento(cursoEventoNombre, errorCursoEventoNombre, errors.ce_nombre);
    }

    if (errors.ce_descripcion) {
        mostrarErrorCampoCursoEvento(cursoEventoDescripcion, errorCursoEventoDescripcion, errors.ce_descripcion);
    }

    if (errors.ce_fecha_fin) {
        mostrarErrorCampoCursoEvento(cursoEventoFechaFin, errorCursoEventoFechaFin, errors.ce_fecha_fin);
    }
}

function mostrarErrorCampoCursoEvento(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormularioCursoEvento() {
    cursoEventoNombre?.classList.remove('is-invalid');
    cursoEventoDescripcion?.classList.remove('is-invalid');
    cursoEventoFechaFin?.classList.remove('is-invalid');

    if (errorCursoEventoNombre) errorCursoEventoNombre.textContent = '';
    if (errorCursoEventoDescripcion) errorCursoEventoDescripcion.textContent = '';
    if (errorCursoEventoFechaFin) errorCursoEventoFechaFin.textContent = '';

    if (mensajeFormularioCursoEvento) {
        mensajeFormularioCursoEvento.textContent = '';
        mensajeFormularioCursoEvento.hidden = true;
    }
}

function mostrarMensajeFormularioCursoEvento(mensaje) {
    if (!mensajeFormularioCursoEvento) return;

    mensajeFormularioCursoEvento.textContent = mensaje;
    mensajeFormularioCursoEvento.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarCursoEvento) return;

    btnGuardarCursoEvento.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear, editar o duplicar lo dice el
    // título de la vista, así que el botón no repite el nombre del tipo.
    const texto = guardando ? 'Guardando...' : 'Aceptar';

    if (textoBtnGuardarCursoEvento) textoBtnGuardarCursoEvento.textContent = texto;
    btnGuardarCursoEvento.setAttribute('title', texto);

    if (iconoBtnGuardarCursoEvento) {
        iconoBtnGuardarCursoEvento.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Cambiar estado
|--------------------------------------------------------------------------
*/

function seleccionarCursoEventoParaCambiarEstado(id) {
    const curso = obtenerCursoEventoPorId(id);

    if (!curso) {
        console.error('No se encontró el registro seleccionado.');
        return;
    }

    abrirModalEstadoCursoEvento(curso);
}

function abrirModalEstadoCursoEvento(curso) {
    if (!modalEstadoCursoEvento) return;

    elementoConFocoAntesDelModalEstado = document.activeElement;

    const estaActivo = String(curso.estado) === '1';
    const nuevoEstado = estaActivo ? '0' : '1';
    const accion = estaActivo ? 'Desactivar' : 'Activar';

    if (cursoEventoEstadoId) cursoEventoEstadoId.value = String(curso.id);
    if (cursoEventoNuevoEstado) cursoEventoNuevoEstado.value = nuevoEstado;
    if (tituloModalEstadoCursoEvento) tituloModalEstadoCursoEvento.textContent = `${accion} registro`;

    if (descripcionModalEstadoCursoEvento) {
        descripcionModalEstadoCursoEvento.textContent = `¿Deseas ${accion.toLowerCase()} "${curso.nombre}"?`;
    }

    if (ayudaModalEstadoCursoEvento) {
        ayudaModalEstadoCursoEvento.textContent = estaActivo
            ? 'Dejará de estar disponible al registrar actividades, pero conservará sus relaciones existentes.'
            : 'Volverá a estar disponible al registrar actividades.';
    }

    if (textoBtnConfirmarEstadoCursoEvento) textoBtnConfirmarEstadoCursoEvento.textContent = accion;

    configurarAparienciaModalEstado(nuevoEstado);
    limpiarMensajeEstadoCursoEvento();
    cerrarMenusAcciones();

    modalEstadoCursoEvento.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        btnConfirmarEstadoCursoEvento?.focus();
    }, 0);
}

function configurarAparienciaModalEstado(nuevoEstado) {
    const seVaAActivar = String(nuevoEstado) === '1';

    iconoModalEstadoCursoEvento?.classList.remove(
        'maintenance-confirmation-icon--activate',
        'maintenance-confirmation-icon--deactivate'
    );

    iconoModalEstadoCursoEvento?.classList.add(
        seVaAActivar ? 'maintenance-confirmation-icon--activate' : 'maintenance-confirmation-icon--deactivate'
    );

    if (iconoModalEstadoCursoEvento) {
        iconoModalEstadoCursoEvento.innerHTML = `
            <i class="fa-solid ${seVaAActivar ? 'fa-circle-check' : 'fa-circle-exclamation'}" aria-hidden="true"></i>
        `;
    }

    btnConfirmarEstadoCursoEvento?.classList.remove(
        'maintenance-primary-button--activate',
        'maintenance-primary-button--deactivate'
    );

    btnConfirmarEstadoCursoEvento?.classList.add(
        seVaAActivar ? 'maintenance-primary-button--activate' : 'maintenance-primary-button--deactivate'
    );
}

function cerrarModalEstadoCursoEvento() {
    if (!modalEstadoCursoEvento) return;

    modalEstadoCursoEvento.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    limpiarMensajeEstadoCursoEvento();

    if (cursoEventoEstadoId) cursoEventoEstadoId.value = '';
    if (cursoEventoNuevoEstado) cursoEventoNuevoEstado.value = '';

    if (elementoConFocoAntesDelModalEstado instanceof HTMLElement) {
        elementoConFocoAntesDelModalEstado.focus();
    }
}

async function confirmarEstadoCursoEvento() {
    const id = Number(cursoEventoEstadoId?.value ?? 0);
    const nuevoEstado = String(cursoEventoNuevoEstado?.value ?? '');
    const curso = obtenerCursoEventoPorId(id);

    if (!curso || !['0', '1'].includes(nuevoEstado)) {
        mostrarMensajeEstadoCursoEvento('No se pudo identificar la operación seleccionada.');
        return;
    }

    limpiarMensajeEstadoCursoEvento();
    cambiarEstadoBotonConfirmacion(true);

    try {
        const endpoint = `${window.basePath}/api/eventos/eventos/curso_evento?action=cambiar_estado`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ ce_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cambiar el estado del registro.');
        }

        cerrarModalEstadoCursoEvento();
        await cargarCursosEventos();
    } catch (error) {
        console.error('Error al cambiar el estado del registro:', error);
        mostrarMensajeEstadoCursoEvento(error.message || 'No se pudo cambiar el estado del registro.');
    } finally {
        cambiarEstadoBotonConfirmacion(false);
    }
}

function cambiarEstadoBotonConfirmacion(procesando) {
    if (!btnConfirmarEstadoCursoEvento) return;

    btnConfirmarEstadoCursoEvento.disabled = procesando;

    if (!textoBtnConfirmarEstadoCursoEvento) return;

    const nuevoEstado = String(cursoEventoNuevoEstado?.value ?? '');
    const textoAccion = nuevoEstado === '1' ? 'Activar' : 'Desactivar';

    textoBtnConfirmarEstadoCursoEvento.textContent = procesando ? 'Procesando...' : textoAccion;
}

function mostrarMensajeEstadoCursoEvento(mensaje) {
    if (!mensajeEstadoCursoEvento) return;

    mensajeEstadoCursoEvento.textContent = mensaje;
    mensajeEstadoCursoEvento.hidden = false;
}

function limpiarMensajeEstadoCursoEvento() {
    if (!mensajeEstadoCursoEvento) return;

    mensajeEstadoCursoEvento.textContent = '';
    mensajeEstadoCursoEvento.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Eliminar curso/evento
|--------------------------------------------------------------------------
*/

function seleccionarCursoEventoParaEliminar(id) {
    const curso = obtenerCursoEventoPorId(id);

    if (!curso) {
        console.error('No se encontró el registro seleccionado.');
        return;
    }

    abrirModalEliminarCursoEvento(curso);
}

function abrirModalEliminarCursoEvento(curso) {
    if (!modalEliminarCursoEvento) return;

    elementoConFocoAntesDelModalEliminar = document.activeElement;

    if (cursoEventoEliminarId) cursoEventoEliminarId.value = String(curso.id);

    if (descripcionModalEliminarCursoEvento) {
        descripcionModalEliminarCursoEvento.textContent = `¿Deseas eliminar permanentemente "${curso.nombre}"?`;
    }

    limpiarMensajeEliminarCursoEvento();
    cerrarMenusAcciones();

    modalEliminarCursoEvento.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        btnConfirmarEliminarCursoEvento?.focus();
    }, 0);
}

function cerrarModalEliminarCursoEvento(forzarCierre = false) {
    if (btnConfirmarEliminarCursoEvento?.disabled && !forzarCierre) return;

    if (!modalEliminarCursoEvento) return;

    modalEliminarCursoEvento.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    limpiarMensajeEliminarCursoEvento();

    if (cursoEventoEliminarId) cursoEventoEliminarId.value = '';

    if (
        elementoConFocoAntesDelModalEliminar instanceof HTMLElement
        && document.body.contains(elementoConFocoAntesDelModalEliminar)
    ) {
        elementoConFocoAntesDelModalEliminar.focus();
    }

    elementoConFocoAntesDelModalEliminar = null;
}

async function confirmarEliminacionCursoEvento() {
    const id = Number(cursoEventoEliminarId?.value ?? 0);
    const curso = obtenerCursoEventoPorId(id);

    if (!curso) {
        mostrarMensajeEliminarCursoEvento('No se pudo identificar el registro seleccionado.');
        return;
    }

    limpiarMensajeEliminarCursoEvento();
    cambiarEstadoBotonEliminar(true);

    try {
        const endpoint = `${window.basePath}/api/eventos/eventos/curso_evento?action=eliminar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ ce_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar el registro.');
        }

        cambiarEstadoBotonEliminar(false);
        cerrarModalEliminarCursoEvento(true);

        await cargarCursosEventos();
    } catch (error) {
        console.error('Error al eliminar el registro:', error);
        mostrarMensajeEliminarCursoEvento(error.message || 'No se pudo eliminar el registro.');
    } finally {
        cambiarEstadoBotonEliminar(false);
    }
}

function cambiarEstadoBotonEliminar(procesando) {
    if (!btnConfirmarEliminarCursoEvento) return;

    btnConfirmarEliminarCursoEvento.disabled = procesando;

    if (!textoBtnConfirmarEliminarCursoEvento) return;

    textoBtnConfirmarEliminarCursoEvento.textContent = procesando ? 'Eliminando...' : 'Eliminar';
}

function mostrarMensajeEliminarCursoEvento(mensaje) {
    if (!mensajeEliminarCursoEvento) return;

    mensajeEliminarCursoEvento.textContent = mensaje;
    mensajeEliminarCursoEvento.hidden = false;
}

function limpiarMensajeEliminarCursoEvento() {
    if (!mensajeEliminarCursoEvento) return;

    mensajeEliminarCursoEvento.textContent = '';
    mensajeEliminarCursoEvento.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Buscar curso/evento por ID
|--------------------------------------------------------------------------
*/

function obtenerCursoEventoPorId(id) {
    return cursosEventos.find((curso) => Number(curso.id) === Number(id)) ?? null;
}

/*
|--------------------------------------------------------------------------
| Contadores
|--------------------------------------------------------------------------
*/

function actualizarContadoresPaginados(cantidadFiltrada, cantidadTotal) {
    if (totalCursosEventos) {
        totalCursosEventos.textContent =
            cantidadFiltrada === 1
                ? 'Se encontró 1 registro.'
                : `Se encontraron ${cantidadFiltrada} registros.`;
    }

    if (!resumenCursosEventos) return;

    if (cantidadFiltrada === 0) {
        resumenCursosEventos.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaCursosEventos === 'todos') {
        resumenCursosEventos.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaCursosEventos);
    const inicio = (paginaActualCursosEventos - 1) * limite + 1;
    const fin = Math.min(paginaActualCursosEventos * limite, cantidadFiltrada);

    resumenCursosEventos.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

/*
|--------------------------------------------------------------------------
| Estados visuales
|--------------------------------------------------------------------------
*/

function mostrarEstadoCarga() {
    if (tablaCursosEventosBody) {
        tablaCursosEventosBody.innerHTML = `
            <tr>
                <td colspan="9" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando registros...</span>
                </td>
            </tr>
        `;
    }

    if (totalCursosEventos) totalCursosEventos.textContent = 'Consultando registros...';
    if (resumenCursosEventos) resumenCursosEventos.textContent = 'Cargando registros...';
}

function mostrarEstadoError(mensaje) {
    if (tablaCursosEventosBody) {
        tablaCursosEventosBody.innerHTML = `
            <tr>
                <td colspan="9" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }

    if (totalCursosEventos) totalCursosEventos.textContent = 'No se pudieron consultar los registros.';
    if (resumenCursosEventos) resumenCursosEventos.textContent = 'No hay información disponible.';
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
