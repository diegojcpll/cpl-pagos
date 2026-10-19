'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let inscripciones = [];
let personasDisponibles = [];
let cursosDisponibles = [];

// Vista maestra: cursos y eventos; el elegido (cursoActual) filtra las inscripciones.
let eventos = [];
let cursoActual = null;

let inscripcionesFiltradasActuales = [];
let paginaActualInscripciones = 1;
let registrosPorPaginaInscripciones = 5;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaInscripcionesBody = document.getElementById('tablaInscripcionesBody');
const totalInscripciones = document.getElementById('totalInscripciones');
const resumenInscripciones = document.getElementById('resumenInscripciones');

const buscarInscripcionInput = document.getElementById('buscarInscripcion');
const filtrarCursoInscripcionSelect = document.getElementById('filtrarCursoInscripcion');
const btnLimpiarFiltrosInscripcion = document.getElementById('btnLimpiarFiltrosInscripcion');

const registrosPorPaginaInscripcionesSelect = document.getElementById('registrosPorPaginaInscripciones');
const registrosPorPaginaInscripcionesInferiorSelect = document.getElementById('registrosPorPaginaInscripcionesInferior');

const paginacionInscripcionesSuperior = document.getElementById('paginacionInscripcionesSuperior');
const paginacionInscripcionesInferior = document.getElementById('paginacionInscripcionesInferior');

/*
|--------------------------------------------------------------------------
| Elementos del formulario de inscripción
|--------------------------------------------------------------------------
*/

const btnNuevaInscripcion = document.getElementById('btnNuevaInscripcion');
const modalInscripcion = document.getElementById('modalInscripcion');
const formInscripcion = document.getElementById('formInscripcion');
const btnCerrarModalInscripcion = document.getElementById('btnCerrarModalInscripcion');
const btnCancelarInscripcion = document.getElementById('btnCancelarInscripcion');
const tituloModalInscripcion = document.getElementById('tituloModalInscripcion');
const descripcionModalInscripcion = document.getElementById('descripcionModalInscripcion');
const modoFormularioInscripcion = document.getElementById('modoFormularioInscripcion');
const inscripcionId = document.getElementById('inscripcionId');
const inscripcionPersona = document.getElementById('inscripcionPersona');
const inscripcionCurso = document.getElementById('inscripcionCurso');
const inscripcionCosto = document.getElementById('inscripcionCosto');
const inscripcionFecha = document.getElementById('inscripcionFecha');
// Estado: tres botones de opción (Inscrito, Retirado, Culminado). Esta fachada deja leer y escribir «.value» como antes.
const inscripcionEstadoRadios = Array.from(document.querySelectorAll('input[name="ins_estado"]'));
const inscripcionEstado = {
    get value() { return inscripcionEstadoRadios.find((r) => r.checked)?.value ?? 'I'; },
    set value(codigo) { inscripcionEstadoRadios.forEach((r) => { r.checked = r.value === String(codigo); }); }
};

/** Al crear solo se permite «Inscrito»: Retirado y Culminado se ven pero no se eligen; únicamente al editar. */
function permitirCambioDeEstado(permitir) {
    inscripcionEstadoRadios.forEach((r) => { r.disabled = r.value !== 'I' && !permitir; });
}const textoBtnGuardarInscripcion = document.getElementById('textoBtnGuardarInscripcion');
const iconoBtnGuardarInscripcion = document.getElementById('iconoBtnGuardarInscripcion');
const btnGuardarInscripcion = document.getElementById('btnGuardarInscripcion');
const mensajeFormularioInscripcion = document.getElementById('mensajeFormularioInscripcion');
const errorInscripcionPersona = document.getElementById('errorInscripcionPersona');
const errorInscripcionCurso = document.getElementById('errorInscripcionCurso');

let elementoConFocoAntesDelModal = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de eliminación
|--------------------------------------------------------------------------
*/

const modalEliminarInscripcion = document.getElementById('modalEliminarInscripcion');
const btnCerrarModalEliminarInscripcion = document.getElementById('btnCerrarModalEliminarInscripcion');
const btnCancelarEliminarInscripcion = document.getElementById('btnCancelarEliminarInscripcion');
const btnConfirmarEliminarInscripcion = document.getElementById('btnConfirmarEliminarInscripcion');
const descripcionModalEliminarInscripcion = document.getElementById('descripcionModalEliminarInscripcion');
const inscripcionEliminarId = document.getElementById('inscripcionEliminarId');
const mensajeEliminarInscripcion = document.getElementById('mensajeEliminarInscripcion');
const textoBtnConfirmarEliminarInscripcion = document.getElementById('textoBtnConfirmarEliminarInscripcion');

let elementoConFocoAntesDelModalEliminar = null;

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarInscripciones();

async function iniciarInscripciones() {
    configurarEventos();
    await Promise.all([cargarPersonas(), cargarCursos(), cargarEstados(), cargarEventos()]);

    // ?ce_id=N abre directamente los inscritos de ese curso o evento.
    const preseleccionado = Number(new URLSearchParams(window.location.search).get('ce_id') || 0);
    if (preseleccionado > 0 && eventos.some((e) => Number(e.id) === preseleccionado)) {
        abrirEvento(preseleccionado);
    }
}

/*
|--------------------------------------------------------------------------
| Vista 1: cursos y eventos
|--------------------------------------------------------------------------
*/

const paginacionEventos = window.MaintenancePagination.crear({
    barraSuperiorId: 'paginacionEventosSuperior',
    barraInferiorId: 'paginacionEventosInferior',
    tamanoSuperiorId: 'registrosPorPaginaEventos',
    tamanoInferiorId: 'registrosPorPaginaEventosInferior',
    resumenId: 'resumenEventos',
    totalId: 'totalEventos',
    singular: 'curso o evento',
    plural: 'cursos y eventos',
    alRenderizar: pintarFilasEventos
});

async function cargarEventos() {
    try {
        const respuesta = await fetch(`${window.basePath}/api/eventos/eventos/inscripcion?action=eventos`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'No se pudieron cargar los cursos y eventos.');

        eventos = Array.isArray(resultado.data) ? resultado.data : [];

        const tipos = [...new Set(eventos.map((e) => e.tipo).filter(Boolean))].sort();
        const filtroTipo = document.getElementById('filtrarTipoEvento');
        if (filtroTipo) {
            const actual = filtroTipo.value;
            filtroTipo.innerHTML = `<option value="">Todos los tipos</option>${tipos.map((t) => `<option value="${escaparHtml(t)}">${escaparHtml(t)}</option>`).join('')}`;
            filtroTipo.value = tipos.includes(actual) ? actual : '';
        }

        aplicarFiltrosEventos(false);
    } catch (error) {
        console.error('Error al cargar los cursos y eventos:', error);
        const cuerpo = document.getElementById('tablaEventosBody');
        if (cuerpo) {
            cuerpo.innerHTML = `<tr><td colspan="8" class="maintenance-table-empty"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>${escaparHtml(error.message)}</span></td></tr>`;
        }
    }
}

function aplicarFiltrosEventos(reiniciarPagina = true) {
    const texto = normalizarTexto(document.getElementById('buscarEvento')?.value ?? '');
    const tipo = document.getElementById('filtrarTipoEvento')?.value ?? '';
    const estado = document.getElementById('filtrarEstadoEvento')?.value ?? '';

    const filtrados = eventos.filter((e) => {
        if (tipo !== '' && e.tipo !== tipo) return false;
        if (estado !== '' && (e.activo ? '1' : '0') !== estado) return false;
        if (texto === '') return true;

        return normalizarTexto([e.nombre, e.tipo, formatearFechaCorta(e.inicio)].join(' ')).includes(texto);
    });

    paginacionEventos.mostrar(filtrados, eventos.length, reiniciarPagina);
}

function formatearFechaCorta(valor) {
    const fecha = valor ? new Date(String(valor).replace(' ', 'T')) : null;

    return fecha && !Number.isNaN(fecha.getTime()) ? fecha.toLocaleDateString('es-PE') : '';
}

function pintarFilasEventos(registros) {
    const cuerpo = document.getElementById('tablaEventosBody');
    if (!cuerpo) return;

    if (registros.length === 0) {
        cuerpo.innerHTML = '<tr><td colspan="8" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>No se encontraron cursos o eventos.</span></td></tr>';
        return;
    }

    cuerpo.innerHTML = registros.map((e) => `
        <tr>
            <td>${escaparHtml(e.id)}</td>
            <td class="category-name">${escaparHtml(e.nombre) || '-'}</td>
            <td>${escaparHtml(e.tipo) || '-'}</td>
            <td>${formatearFechaCorta(e.inicio) || '-'}</td>
            <td>${textoCostos(e.costoColegiado, e.costoExterno)}</td>
            <td>${escaparHtml(e.inscritos)}</td>
            <td><span class="status-badge ${e.activo ? 'status-badge--active' : 'status-badge--inactive'}">${e.activo ? 'Activo' : 'Inactivo'}</span></td>
            <td class="column-actions">
                <div class="row-actions row-actions--inline">
                    <button type="button" class="row-actions-button" data-action="ver-inscritos" data-id="${escaparHtml(e.id)}" title="Ver inscritos" aria-label="Ver inscritos de ${escaparHtml(e.nombre)}">
                        <i class="fa-solid fa-users" aria-hidden="true"></i>
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
}

/*
|--------------------------------------------------------------------------
| Navegación entre la lista de eventos y los inscritos de uno
|--------------------------------------------------------------------------
*/

function abrirEvento(id) {
    const evento = eventos.find((e) => Number(e.id) === Number(id));
    if (!evento) return;

    cursoActual = evento;

    document.getElementById('tituloInscritos').textContent = `Inscritos · ${evento.nombre}`;
    document.getElementById('detalleEventoInscripcion').textContent =
        `${evento.tipo || 'Curso o evento'}${evento.inicio ? ` · ${formatearFechaCorta(evento.inicio)}` : ''}`
        + ` · Tarifa colegiado: ${textoCosto(evento.costoColegiado)} · externo: ${textoCosto(evento.costoExterno)}`
        + (evento.activo ? '' : ' · INACTIVO: no admite nuevas inscripciones');

    if (btnNuevaInscripcion) btnNuevaInscripcion.disabled = !evento.activo;
    if (buscarInscripcionInput) buscarInscripcionInput.value = '';
    paginaActualInscripciones = 1;

    document.getElementById('vistaEventosInscripcion').style.display = 'none';
    document.getElementById('vistaInscritosInscripcion').style.display = '';
    window.scrollTo({ top: 0 });

    cargarInscripciones();
}

function volverAEventos() {
    cursoActual = null;
    inscripciones = [];

    document.getElementById('vistaInscritosInscripcion').style.display = 'none';
    document.getElementById('vistaEventosInscripcion').style.display = '';

    cargarEventos(); // los contadores de inscritos pueden haber cambiado
}

/*
|--------------------------------------------------------------------------
| Configurar eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    document.addEventListener('click', controlarClickPaginacionInscripciones);

    buscarInscripcionInput?.addEventListener('input', () => {
        paginaActualInscripciones = 1;
        aplicarFiltros();
    });

    filtrarCursoInscripcionSelect?.addEventListener('change', () => {
        paginaActualInscripciones = 1;
        aplicarFiltros();
    });

    btnLimpiarFiltrosInscripcion?.addEventListener('click', limpiarFiltrosInscripcion);

    document.getElementById('buscarEvento')?.addEventListener('input', () => aplicarFiltrosEventos());
    ['filtrarTipoEvento', 'filtrarEstadoEvento'].forEach((id) => {
        document.getElementById(id)?.addEventListener('change', () => aplicarFiltrosEventos());
    });
    document.getElementById('btnLimpiarFiltrosEvento')?.addEventListener('click', () => {
        document.getElementById('buscarEvento').value = '';
        document.getElementById('filtrarTipoEvento').value = '';
        document.getElementById('filtrarEstadoEvento').value = '';
        aplicarFiltrosEventos();
    });
    document.getElementById('btnVolverEventos')?.addEventListener('click', volverAEventos);
    registrosPorPaginaInscripcionesSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);
    registrosPorPaginaInscripcionesInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);

    btnNuevaInscripcion?.addEventListener('click', abrirModalNuevaInscripcion);
    btnCerrarModalInscripcion?.addEventListener('click', cerrarModalInscripcion);
    btnCancelarInscripcion?.addEventListener('click', cerrarModalInscripcion);

    inscripcionPersona?.addEventListener('change', () => {
        inscripcionPersona.classList.remove('is-invalid');
        if (errorInscripcionPersona) errorInscripcionPersona.textContent = '';
        actualizarTarifa();
    });

    inscripcionCurso?.addEventListener('change', () => {
        inscripcionCurso.classList.remove('is-invalid');
        if (errorInscripcionCurso) errorInscripcionCurso.textContent = '';
        actualizarTarifa();
    });

    formInscripcion?.addEventListener('submit', controlarEnvioFormulario);

    document.addEventListener('click', controlarClickDocumento);
    document.addEventListener('keydown', controlarTeclado);
    window.addEventListener('resize', cerrarMenusAcciones);

    btnCerrarModalEliminarInscripcion?.addEventListener('click', () => cerrarModalEliminarInscripcion());
    btnCancelarEliminarInscripcion?.addEventListener('click', () => cerrarModalEliminarInscripcion());
    btnConfirmarEliminarInscripcion?.addEventListener('click', confirmarEliminacionInscripcion);

    // Cerrar cualquier maintenance-modal al hacer clic en su fondo oscuro
    // (mismo patrón data-close-modal que categorias.js).
    document.addEventListener('click', (evento) => {
        const fondo = evento.target.closest('[data-close-modal]');
        if (!fondo) return;

        const cierres = {
            'inscripcion': cerrarModalInscripcion,
            'eliminar-inscripcion': () => cerrarModalEliminarInscripcion(),
        };

        cierres[fondo.dataset.closeModal]?.();
    });
}

/*
|--------------------------------------------------------------------------
| Consultar personas y cursos/eventos disponibles (para los <select>)
|--------------------------------------------------------------------------
*/

async function cargarPersonas() {
    try {
        const endpoint = `${window.basePath}/api/eventos/eventos/inscripcion?action=personas`;

        const respuesta = await fetch(endpoint, { credentials: 'same-origin' });
        const resultado = await respuesta.json();

        personasDisponibles = Array.isArray(resultado.data) ? resultado.data : [];

        if (inscripcionPersona) {
            const opciones = personasDisponibles
                .map((persona) => `<option value="${escaparHtml(persona.id)}">${escaparHtml(persona.nombre)}</option>`)
                .join('');

            inscripcionPersona.innerHTML = `<option value="">Selecciona una persona...</option>${opciones}`;
        }
    } catch (error) {
        console.error('Error al cargar las personas disponibles:', error);
    }
}

/** Estados de la inscripción (tabla estado_inscripcion) para el combo del formulario y las etiquetas de la tabla. */
let estadosInscripcion = [];

async function cargarEstados() {
    try {
        const respuesta = await fetch(`${window.basePath}/api/eventos/eventos/inscripcion?action=estados`, { credentials: 'same-origin' });
        const resultado = await respuesta.json();

        estadosInscripcion = Array.isArray(resultado.data) ? resultado.data : [];

        rellenarComboEstados('I');
    } catch (error) {
        console.error('Error al cargar los estados de la inscripción:', error);
    }
}

/** Combo de estado: solo los estados activos (Mantenimiento «Estados de inscripción») más el que ya tiene el registro. */
function rellenarComboEstados(actual) {
    inscripcionEstado.value = actual;
}

/** Clase de color de la etiqueta de estado: Inscrito (azul), Culminado (verde), Retirado (rojo). */
function claseEstadoInscripcion(codigo) {
    return { I: 'status-badge--info', C: 'status-badge--active', R: 'status-badge--inactive' }[codigo] ?? 'status-badge--neutral';
}

async function cargarCursos() {
    try {
        const endpoint = `${window.basePath}/api/eventos/eventos/inscripcion?action=cursos`;

        const respuesta = await fetch(endpoint, { credentials: 'same-origin' });
        const resultado = await respuesta.json();

        cursosDisponibles = Array.isArray(resultado.data) ? resultado.data : [];

        const opciones = cursosDisponibles
            .map((curso) => `<option value="${escaparHtml(curso.id)}">${escaparHtml(curso.nombre)}</option>`)
            .join('');

        if (inscripcionCurso) {
            inscripcionCurso.innerHTML = `<option value="">Selecciona un curso o evento...</option>${opciones}`;
        }

        if (filtrarCursoInscripcionSelect) {
            filtrarCursoInscripcionSelect.innerHTML = `<option value="">Todos los cursos</option>${opciones}`;
        }
    } catch (error) {
        console.error('Error al cargar los cursos y eventos disponibles:', error);
    }
}

/*
|--------------------------------------------------------------------------
| Consultar inscripciones
|--------------------------------------------------------------------------
*/

async function cargarInscripciones() {
    mostrarEstadoCarga();

    try {
        const endpoint = `${window.basePath}/api/eventos/eventos/inscripcion?action=listar&ce_id=${Number(cursoActual?.id ?? 0)}`;

        const respuesta = await fetch(endpoint, {
            method: 'GET',
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar las inscripciones.');
        }

        inscripciones = Array.isArray(resultado.data) ? resultado.data : [];

        actualizarBotonesAsistenciaMasiva();
        aplicarFiltros();
    } catch (error) {
        console.error('Error al cargar las inscripciones:', error);
        mostrarEstadoError(error.message || 'No se pudieron cargar las inscripciones.');
    }
}

/*
|--------------------------------------------------------------------------
| Aplicar búsqueda y filtros
|--------------------------------------------------------------------------
*/

function aplicarFiltros() {
    cerrarMenusAcciones();

    const textoBusqueda = normalizarTexto(buscarInscripcionInput?.value ?? '');
    const cursoSeleccionado = String(filtrarCursoInscripcionSelect?.value ?? '');

    const filtradas = inscripciones.filter((inscripcion) => {
        const persona = normalizarTexto(inscripcion.perNombre);
        const curso = normalizarTexto(inscripcion.documento ?? '');

        const coincideBusqueda =
            textoBusqueda === ''
            || persona.includes(textoBusqueda)
            || curso.includes(textoBusqueda);

        const coincideCurso =
            cursoSeleccionado === ''
            || String(inscripcion.ceId) === cursoSeleccionado;

        return coincideBusqueda && coincideCurso;
    });

    inscripcionesFiltradasActuales = filtradas;

    const totalPaginas = obtenerTotalPaginasInscripciones();

    if (paginaActualInscripciones > totalPaginas) {
        paginaActualInscripciones = Math.max(totalPaginas, 1);
    }

    renderizarPaginaInscripciones();
}

/*
|--------------------------------------------------------------------------
| Limpiar filtros
|--------------------------------------------------------------------------
*/

function limpiarFiltrosInscripcion() {
    if (buscarInscripcionInput) buscarInscripcionInput.value = '';
    if (filtrarCursoInscripcionSelect) filtrarCursoInscripcionSelect.value = '';

    paginaActualInscripciones = 1;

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
        ?? registrosPorPaginaInscripcionesSelect?.value
        ?? 'todos'
    );

    registrosPorPaginaInscripciones = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaInscripcionesSelect) registrosPorPaginaInscripcionesSelect.value = valor;
    if (registrosPorPaginaInscripcionesInferiorSelect) registrosPorPaginaInscripcionesInferiorSelect.value = valor;

    paginaActualInscripciones = 1;

    renderizarPaginaInscripciones();
}

function renderizarPaginaInscripciones() {
    const totalResultados = inscripcionesFiltradasActuales.length;
    const totalPaginas = obtenerTotalPaginasInscripciones();

    if (paginaActualInscripciones > totalPaginas) {
        paginaActualInscripciones = Math.max(totalPaginas, 1);
    }

    let registrosPagina = inscripcionesFiltradasActuales;

    if (registrosPorPaginaInscripciones !== 'todos') {
        const limite = Number(registrosPorPaginaInscripciones);
        const inicio = (paginaActualInscripciones - 1) * limite;

        registrosPagina = inscripcionesFiltradasActuales.slice(inicio, inicio + limite);
    }

    renderizarInscripciones(registrosPagina);
    actualizarContadoresPaginados(totalResultados, inscripciones.length);
    renderizarPaginacionInscripciones(totalPaginas);
}

function obtenerTotalPaginasInscripciones() {
    if (registrosPorPaginaInscripciones === 'todos') return 1;

    const limite = Number(registrosPorPaginaInscripciones);

    if (limite <= 0) return 1;

    return Math.max(1, Math.ceil(inscripcionesFiltradasActuales.length / limite));
}

function cambiarPaginaInscripciones(pagina) {
    const totalPaginas = obtenerTotalPaginasInscripciones();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualInscripciones) return;

    paginaActualInscripciones = pagina;

    renderizarPaginaInscripciones();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionInscripciones(totalPaginas) {
    const html = crearControlesPaginacionInscripciones(totalPaginas);

    [paginacionInscripcionesSuperior, paginacionInscripcionesInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionInscripciones(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesInscripciones(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActualInscripciones;

        return `
            <button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}
            >${pagina}</button>
        `;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualInscripciones - 1}"
            aria-label="Página anterior" title="Página anterior" ${paginaActualInscripciones <= 1 ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>

        ${botones}

        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualInscripciones + 1}"
            aria-label="Página siguiente" title="Página siguiente" ${paginaActualInscripciones >= paginasDisponibles ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function obtenerPaginasVisiblesInscripciones(totalPaginas) {
    if (totalPaginas <= 5) return Array.from({ length: totalPaginas }, (_, i) => i + 1);
    if (paginaActualInscripciones <= 3) return [1, 2, 3, '...', totalPaginas];
    if (paginaActualInscripciones >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    return [1, '...', paginaActualInscripciones, '...', totalPaginas];
}

function controlarClickPaginacionInscripciones(evento) {
    const boton = evento.target.closest('[data-pagination-page]');

    if (!boton || boton.disabled) return;

    cambiarPaginaInscripciones(Number(boton.dataset.paginationPage));
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function renderizarInscripciones(registros) {
    if (!tablaInscripcionesBody) return;

    if (registros.length === 0) {
        tablaInscripcionesBody.innerHTML = `
            <tr>
                <td colspan="8" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron inscripciones.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaInscripcionesBody.innerHTML = registros.map(crearFilaInscripcion).join('');
}

/*
|--------------------------------------------------------------------------
| Formatear fecha y costo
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

/** Un costo en 0 o vacío se muestra como «Gratis»; si no, «S/ 40.00». */
function textoCosto(valor) {
    const numero = Number(valor ?? 0);

    return Number.isFinite(numero) && numero > 0 ? `S/ ${numero.toFixed(2)}` : 'Gratis';
}

/** «Gratis» si ambas tarifas son 0; si no, «colegiado / externo». */
function textoCostos(colegiado, externo) {
    return textoCosto(colegiado) === 'Gratis' && textoCosto(externo) === 'Gratis'
        ? 'Gratis'
        : `${textoCosto(colegiado)} / ${textoCosto(externo)}`;
}

function formatearCosto(valor) {
    const numero = Number(valor ?? 0);

    return Number.isFinite(numero) ? numero.toFixed(2) : '0.00';
}

/*
|--------------------------------------------------------------------------
| Crear fila de inscripción
|--------------------------------------------------------------------------
*/

function crearFilaInscripcion(inscripcion) {
    const permisos = window.inscripcionPermissions ?? {};
    const id = escaparHtml(inscripcion.id);
    const perNombre = escaparHtml(inscripcion.perNombre);
    const ceNombre = escaparHtml(inscripcion.ceNombre);
    const estado = escaparHtml(inscripcion.estado);
    const estadoNombre = escaparHtml(inscripcion.estadoNombre || inscripcion.estado);

    const botonEditar = permisos.canEdit
        ? `
            <button type="button" class="row-actions-button" data-action="editar" data-id="${id}" title="Editar inscripción" aria-label="Editar inscripción de ${perNombre}">
                <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
            </button>
        `
        : '';

    const botonDuplicar = permisos.canCreate
        ? `
            <button type="button" class="row-actions-button" data-action="duplicar" data-id="${id}" title="Duplicar inscripción" aria-label="Duplicar inscripción de ${perNombre}">
                <i class="fa-regular fa-copy" aria-hidden="true"></i>
            </button>
        `
        : '';

    const botonEliminar = permisos.canDelete
        ? `
            <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${id}" title="Eliminar inscripción" aria-label="Eliminar inscripción de ${perNombre}">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            </button>
        `
        : '';

    // Asistencia: la misma de «Asistencias eventos». No aplica a retirados ni a quien ya tiene certificado.
    const cuentaAsistencia = inscripcion.estado !== 'R';
    const botonAsistencia = permisos.canMark && cuentaAsistencia && !inscripcion.certificado
        ? `
            <button type="button" class="row-actions-button" data-action="marcar-asistencia" data-id="${id}" data-asistio="${inscripcion.asistio ? '0' : '1'}"
                title="${inscripcion.asistio ? 'Quitar asistencia' : 'Marcar que asistió'}" aria-label="${inscripcion.asistio ? 'Quitar asistencia de' : 'Marcar asistencia de'} ${perNombre}">
                <i class="fa-solid ${inscripcion.asistio ? 'fa-user-xmark' : 'fa-user-check'}" aria-hidden="true"></i>
            </button>
        `
        : '';
    const celdaAsistio = cuentaAsistencia
        ? `<span class="status-badge ${inscripcion.asistio ? 'status-badge--active' : 'status-badge--neutral'}">${inscripcion.asistio ? 'Sí' : 'No'}</span>`
        : '-';

    return `
        <tr>
            <td>${id}</td>
            <td class="category-name">${perNombre !== '' ? perNombre : '-'}</td>
            <td>${inscripcion.documento ? escaparHtml(inscripcion.documento) : '-'}</td>
            <td class="column-money">${textoCosto(inscripcion.costo)}</td>
            <td>${formatearFecha(inscripcion.fecha)}</td>
            <td>${estado !== '' ? `<span class="status-badge ${claseEstadoInscripcion(inscripcion.estado)}">${estadoNombre}</span>` : '-'}</td>
            <td>${celdaAsistio}</td>
            <td class="column-actions">
                <div class="row-actions row-actions--inline">
                    ${botonAsistencia}
                    ${botonEditar}
                    ${botonDuplicar}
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

/*
|--------------------------------------------------------------------------
| Asistencia (la misma de «Asistencias eventos»)
|--------------------------------------------------------------------------
*/

async function pedirAsistencia(accion, cuerpo) {
    const respuesta = await fetch(`${window.basePath}/asistencias_evento/${accion}`, {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify(cuerpo)
    });
    const resultado = await respuesta.json().catch(() => ({ ok: false, msg: 'La respuesta del servidor no es válida.' }));

    if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'No se pudo registrar la asistencia.');

    return resultado;
}

async function ejecutarAsistencia(accion, cuerpo) {
    try {
        await pedirAsistencia(accion, cuerpo);
        await cargarInscripciones();
    } catch (error) {
        if (typeof window.cplAvisar === 'function') window.cplAvisar({ titulo: 'Asistencia', mensaje: error.message });
        else window.alert(error.message);
    }
}

function marcarAsistenciaInscripcion(id, asistio) {
    return ejecutarAsistencia('marcar', { ins_id: id, asistio });
}

async function marcarAsistenciaATodos(asistio) {
    if (!cursoActual) return;

    const mensaje = asistio
        ? 'Se marcará que asistieron todos los inscritos que aún no tienen certificado. ¿Continuar?'
        : 'Se quitará la asistencia a todos los inscritos que aún no tienen certificado. ¿Continuar?';
    const ok = typeof window.cplConfirmar === 'function'
        ? await window.cplConfirmar({ titulo: asistio ? 'Marcar a todos' : 'Quitar a todos', mensaje, textoAceptar: 'Continuar' })
        : window.confirm(mensaje);

    if (ok) await ejecutarAsistencia('marcar_todos', { ce_id: cursoActual.id, asistio });
}

/** Habilita «Marcar a todos» / «Quitar a todos» según haya inscritos a quienes aplique (no retirados, sin certificado). */
function actualizarBotonesAsistenciaMasiva() {
    const aplicables = inscripciones.filter((i) => i.estado !== 'R' && !i.certificado);
    const marcar = document.getElementById('btnMarcarTodosInscritos');
    const quitar = document.getElementById('btnQuitarTodosInscritos');

    if (marcar) marcar.disabled = aplicables.filter((i) => !i.asistio).length === 0;
    if (quitar) quitar.disabled = aplicables.filter((i) => i.asistio).length === 0;
}

document.getElementById('btnMarcarTodosInscritos')?.addEventListener('click', () => marcarAsistenciaATodos(true));
document.getElementById('btnQuitarTodosInscritos')?.addEventListener('click', () => marcarAsistenciaATodos(false));

function controlarClickDocumento(evento) {
    const elementoAccion = evento.target.closest('[data-action]');

    if (!elementoAccion) {
        cerrarMenusAcciones();
        return;
    }

    const accion = elementoAccion.dataset.action;
    const id = Number(elementoAccion.dataset.id);

    if (accion === 'ver-inscritos') {
        abrirEvento(id);
        return;
    }

    if (accion === 'marcar-asistencia') {
        marcarAsistenciaInscripcion(id, elementoAccion.dataset.asistio === '1');
        return;
    }

    if (accion === 'editar') {
        cerrarMenusAcciones();
        seleccionarInscripcionParaEditar(id);
        return;
    }

    if (accion === 'duplicar') {
        cerrarMenusAcciones();
        seleccionarInscripcionParaDuplicar(id);
        return;
    }

    if (accion === 'eliminar') {
        cerrarMenusAcciones();
        seleccionarInscripcionParaEliminar(id);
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

    if (modalEliminarInscripcion && !modalEliminarInscripcion.hidden) {
        cerrarModalEliminarInscripcion();
        return;
    }

    if (modalInscripcion && !modalInscripcion.hidden) {
        cerrarModalInscripcion();
        return;
    }

    cerrarMenusAcciones();
}

/*
|--------------------------------------------------------------------------
| Crear / editar inscripción
|--------------------------------------------------------------------------
*/

function seleccionarInscripcionParaEditar(id) {
    const inscripcion = obtenerInscripcionPorId(id);

    if (!inscripcion) {
        console.error('No se encontró la inscripción seleccionada.');
        return;
    }

    abrirModalEditarInscripcion(inscripcion);
}

function seleccionarInscripcionParaDuplicar(id) {
    const inscripcion = obtenerInscripcionPorId(id);

    if (!inscripcion || !window.inscripcionPermissions?.canCreate) return;

    abrirModalDuplicarInscripcion(inscripcion);
}

function abrirModalNuevaInscripcion() {
    if (!modalInscripcion || !formInscripcion) return;

    elementoConFocoAntesDelModal = document.activeElement;

    formInscripcion.reset();
    limpiarErroresFormularioInscripcion();

    if (modoFormularioInscripcion) modoFormularioInscripcion.value = 'crear';
    if (inscripcionId) inscripcionId.value = '';
    if (inscripcionEstado) inscripcionEstado.value = 'I';
    permitirCambioDeEstado(false);
    if (inscripcionFecha) {
        const ahora = new Date();
        ahora.setMinutes(ahora.getMinutes() - ahora.getTimezoneOffset());
        inscripcionFecha.value = ahora.toISOString().slice(0, 16); // la fecha de inscripción es la del registro
    }
    if (inscripcionCurso && cursoActual) inscripcionCurso.value = String(cursoActual.id);
    fijarCursoEnModal();
    if (tituloModalInscripcion) tituloModalInscripcion.textContent = 'Nueva inscripción';
    if (descripcionModalInscripcion) descripcionModalInscripcion.textContent = `Registra la inscripción de una persona a «${cursoActual?.nombre ?? 'el curso o evento'}».`;
    cambiarEstadoBotonGuardar(false);

    mostrarModalInscripcion();
}

/** Pide al servidor la tarifa que corresponde a la persona y al curso elegidos y la muestra (no es editable). */
async function actualizarTarifa() {
    const perId = Number(inscripcionPersona?.value || 0);
    const ceId = Number(inscripcionCurso?.value || 0);
    const ayuda = document.getElementById('ayudaInscripcionCosto');

    if (perId <= 0 || ceId <= 0) {
        if (inscripcionCosto) inscripcionCosto.value = '';
        return;
    }

    try {
        const respuesta = await fetch(`${window.basePath}/api/eventos/eventos/inscripcion?action=tarifa&per_id=${perId}&ce_id=${ceId}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'No se pudo calcular la tarifa.');

        // Si la selección cambió mientras se consultaba, se descarta esta respuesta.
        if (Number(inscripcionPersona?.value || 0) !== perId || Number(inscripcionCurso?.value || 0) !== ceId) return;

        if (inscripcionCosto) inscripcionCosto.value = Number(resultado.data.costo).toFixed(2);
        if (ayuda) ayuda.textContent = resultado.data.motivo;
    } catch (error) {
        if (inscripcionCosto) inscripcionCosto.value = '';
        if (ayuda) ayuda.textContent = error.message;
    }
}

/** El modal siempre trabaja sobre el curso o evento elegido: se oculta el selector de curso. */
function fijarCursoEnModal() {
    const grupo = inscripcionCurso?.closest('.maintenance-form__group');
    if (grupo) grupo.style.display = 'none';
}

function abrirModalEditarInscripcion(inscripcion) {
    if (!modalInscripcion || !formInscripcion) return;

    elementoConFocoAntesDelModal = document.activeElement;

    formInscripcion.reset();
    limpiarErroresFormularioInscripcion();

    if (modoFormularioInscripcion) modoFormularioInscripcion.value = 'editar';
    if (inscripcionId) inscripcionId.value = inscripcion.id;
    if (inscripcionPersona) inscripcionPersona.value = inscripcion.perId != null ? String(inscripcion.perId) : '';
    if (inscripcionCurso) inscripcionCurso.value = inscripcion.ceId != null ? String(inscripcion.ceId) : '';
    if (inscripcionCosto) inscripcionCosto.value = inscripcion.costo != null ? Number(inscripcion.costo).toFixed(2) : '';
    fijarCursoEnModal();
    if (inscripcionFecha) inscripcionFecha.value = formatearFechaParaInput(inscripcion.fecha);
    rellenarComboEstados(inscripcion.estado || 'I');
    permitirCambioDeEstado(true);
    if (tituloModalInscripcion) tituloModalInscripcion.textContent = 'Editar inscripción';
    if (descripcionModalInscripcion) descripcionModalInscripcion.textContent = 'Actualiza los datos de la inscripción seleccionada.';
    cambiarEstadoBotonGuardar(false);

    mostrarModalInscripcion();
}

// Alta nueva precargada con persona, curso y costo de la inscripción elegida.
// Al ser un registro nuevo, la fecha es la actual y el estado el inicial.
function abrirModalDuplicarInscripcion(inscripcion) {
    abrirModalEditarInscripcion(inscripcion);

    if (modoFormularioInscripcion) modoFormularioInscripcion.value = 'crear';
    if (inscripcionId) inscripcionId.value = '';
    if (inscripcionFecha) {
        const ahora = new Date();
        ahora.setMinutes(ahora.getMinutes() - ahora.getTimezoneOffset());
        inscripcionFecha.value = ahora.toISOString().slice(0, 16);
    }
    if (inscripcionEstado) inscripcionEstado.value = 'I';
    permitirCambioDeEstado(false);
    if (tituloModalInscripcion) tituloModalInscripcion.textContent = 'Duplicar inscripción';
    actualizarTarifa();
    if (descripcionModalInscripcion) descripcionModalInscripcion.textContent = 'Se creará una inscripción nueva con estos datos. Cambia la persona o el curso si hace falta.';
    cambiarEstadoBotonGuardar(false);
}

function mostrarModalInscripcion() {
    if (!modalInscripcion) return;

    cerrarMenusAcciones();

    modalInscripcion.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        inscripcionPersona?.focus();
    }, 0);
}

function cerrarModalInscripcion() {
    if (!modalInscripcion) return;

    modalInscripcion.hidden = true;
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

    limpiarErroresFormularioInscripcion();

    const modo = modoFormularioInscripcion?.value ?? 'crear';

    if (modo === 'editar') {
        const id = Number(inscripcionId?.value ?? 0);

        if (id <= 0) {
            mostrarMensajeFormularioInscripcion('No se pudo identificar la inscripción seleccionada.');
            return;
        }
    }

    const perId = inscripcionPersona?.value ? Number(inscripcionPersona.value) : 0;
    const ceId = inscripcionCurso?.value ? Number(inscripcionCurso.value) : 0;
    const costo = inscripcionCosto?.value || '0';
    const fecha = inscripcionFecha?.value || '';
    const estado = String(inscripcionEstado?.value ?? '').trim().toUpperCase() || 'I';

    let formularioValido = true;

    if (perId <= 0) {
        mostrarErrorCampoInscripcion(inscripcionPersona, errorInscripcionPersona, 'Selecciona una persona.');
        formularioValido = false;
    }

    if (ceId <= 0) {
        mostrarErrorCampoInscripcion(inscripcionCurso, errorInscripcionCurso, 'Selecciona un curso o evento.');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormularioInscripcion('Revisa los campos señalados.');
        return;
    }

    const datosInscripcion = {
        per_id: perId,
        ce_id: ceId,
        ins_costo: costo,
        ins_fecha: fecha,
        ins_estado: estado
    };

    if (modo === 'editar') {
        datosInscripcion.ins_id = Number(inscripcionId?.value ?? 0);

        // Retirar tiene consecuencias que no se deshacen: se confirman antes de guardar.
        const anterior = inscripciones.find((i) => Number(i.id) === datosInscripcion.ins_id);
        if (estado === 'R' && anterior && anterior.estado !== 'R') {
            const mensaje = 'Retirar NO devuelve lo pagado: si la persona ya pagó, el pago se conserva; si tiene un saldo pendiente, se anula. '
                + 'La inscripción dejará de contar y no podrá recibir certificado. ¿Retirar la inscripción?';
            const ok = typeof window.cplConfirmar === 'function'
                ? await window.cplConfirmar({ titulo: 'Retirar inscripción', mensaje, textoAceptar: 'Retirar inscripción', variante: 'peligro' })
                : window.confirm(mensaje);

            if (!ok) return;
        }

        await actualizarInscripcion(datosInscripcion);
        return;
    }

    await crearInscripcion(datosInscripcion);
}

/*
|--------------------------------------------------------------------------
| Registrar inscripción
|--------------------------------------------------------------------------
*/

async function crearInscripcion(datosInscripcion) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/api/eventos/eventos/inscripcion?action=crear`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(datosInscripcion)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiInscripcion(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo registrar la inscripción.');
        }

        cerrarModalInscripcion();
        await cargarInscripciones();
    } catch (error) {
        console.error('Error al registrar la inscripción:', error);
        mostrarMensajeFormularioInscripcion(error.message || 'No se pudo registrar la inscripción.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

/*
|--------------------------------------------------------------------------
| Actualizar inscripción
|--------------------------------------------------------------------------
*/

async function actualizarInscripcion(datosInscripcion) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/api/eventos/eventos/inscripcion?action=actualizar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(datosInscripcion)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiInscripcion(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo actualizar la inscripción.');
        }

        cerrarModalInscripcion();
        await cargarInscripciones();
    } catch (error) {
        console.error('Error al actualizar la inscripción:', error);
        mostrarMensajeFormularioInscripcion(error.message || 'No se pudo actualizar la inscripción.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function mostrarErroresApiInscripcion(errors) {
    if (errors.per_id) {
        mostrarErrorCampoInscripcion(inscripcionPersona, errorInscripcionPersona, errors.per_id);
    }

    if (errors.ce_id) {
        mostrarErrorCampoInscripcion(inscripcionCurso, errorInscripcionCurso, errors.ce_id);
    }
}

function mostrarErrorCampoInscripcion(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormularioInscripcion() {
    inscripcionPersona?.classList.remove('is-invalid');
    inscripcionCurso?.classList.remove('is-invalid');

    if (errorInscripcionPersona) errorInscripcionPersona.textContent = '';
    if (errorInscripcionCurso) errorInscripcionCurso.textContent = '';

    if (mensajeFormularioInscripcion) {
        mensajeFormularioInscripcion.textContent = '';
        mensajeFormularioInscripcion.hidden = true;
    }
}

function mostrarMensajeFormularioInscripcion(mensaje) {
    if (!mensajeFormularioInscripcion) return;

    mensajeFormularioInscripcion.textContent = mensaje;
    mensajeFormularioInscripcion.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarInscripcion) return;

    btnGuardarInscripcion.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear, editar o duplicar lo dice el
    // título del modal, así que el botón no repite el nombre del tipo.
    const texto = guardando ? 'Guardando...' : 'Aceptar';

    if (textoBtnGuardarInscripcion) textoBtnGuardarInscripcion.textContent = texto;
    btnGuardarInscripcion.setAttribute('title', texto);

    if (iconoBtnGuardarInscripcion) {
        iconoBtnGuardarInscripcion.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Eliminar inscripción
|--------------------------------------------------------------------------
*/

function seleccionarInscripcionParaEliminar(id) {
    const inscripcion = obtenerInscripcionPorId(id);

    if (!inscripcion) {
        console.error('No se encontró la inscripción seleccionada.');
        return;
    }

    abrirModalEliminarInscripcion(inscripcion);
}

function abrirModalEliminarInscripcion(inscripcion) {
    if (!modalEliminarInscripcion) return;

    elementoConFocoAntesDelModalEliminar = document.activeElement;

    if (inscripcionEliminarId) inscripcionEliminarId.value = String(inscripcion.id);

    if (descripcionModalEliminarInscripcion) {
        descripcionModalEliminarInscripcion.textContent = `¿Deseas eliminar permanentemente la inscripción de "${inscripcion.perNombre}"?`;
    }

    limpiarMensajeEliminarInscripcion();
    cerrarMenusAcciones();

    modalEliminarInscripcion.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        btnConfirmarEliminarInscripcion?.focus();
    }, 0);
}

function cerrarModalEliminarInscripcion(forzarCierre = false) {
    if (btnConfirmarEliminarInscripcion?.disabled && !forzarCierre) return;

    if (!modalEliminarInscripcion) return;

    modalEliminarInscripcion.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    limpiarMensajeEliminarInscripcion();

    if (inscripcionEliminarId) inscripcionEliminarId.value = '';

    if (
        elementoConFocoAntesDelModalEliminar instanceof HTMLElement
        && document.body.contains(elementoConFocoAntesDelModalEliminar)
    ) {
        elementoConFocoAntesDelModalEliminar.focus();
    }

    elementoConFocoAntesDelModalEliminar = null;
}

async function confirmarEliminacionInscripcion() {
    const id = Number(inscripcionEliminarId?.value ?? 0);
    const inscripcion = obtenerInscripcionPorId(id);

    if (!inscripcion) {
        mostrarMensajeEliminarInscripcion('No se pudo identificar la inscripción seleccionada.');
        return;
    }

    limpiarMensajeEliminarInscripcion();
    cambiarEstadoBotonEliminar(true);

    try {
        const endpoint = `${window.basePath}/api/eventos/eventos/inscripcion?action=eliminar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ ins_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar la inscripción.');
        }

        cambiarEstadoBotonEliminar(false);
        cerrarModalEliminarInscripcion(true);

        await cargarInscripciones();
    } catch (error) {
        console.error('Error al eliminar la inscripción:', error);
        mostrarMensajeEliminarInscripcion(error.message || 'No se pudo eliminar la inscripción.');
    } finally {
        cambiarEstadoBotonEliminar(false);
    }
}

function cambiarEstadoBotonEliminar(procesando) {
    if (!btnConfirmarEliminarInscripcion) return;

    btnConfirmarEliminarInscripcion.disabled = procesando;

    if (!textoBtnConfirmarEliminarInscripcion) return;

    textoBtnConfirmarEliminarInscripcion.textContent = procesando ? 'Eliminando...' : 'Eliminar';
}

function mostrarMensajeEliminarInscripcion(mensaje) {
    if (!mensajeEliminarInscripcion) return;

    mensajeEliminarInscripcion.textContent = mensaje;
    mensajeEliminarInscripcion.hidden = false;
}

function limpiarMensajeEliminarInscripcion() {
    if (!mensajeEliminarInscripcion) return;

    mensajeEliminarInscripcion.textContent = '';
    mensajeEliminarInscripcion.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Buscar inscripción por ID
|--------------------------------------------------------------------------
*/

function obtenerInscripcionPorId(id) {
    return inscripciones.find((inscripcion) => Number(inscripcion.id) === Number(id)) ?? null;
}

/*
|--------------------------------------------------------------------------
| Contadores
|--------------------------------------------------------------------------
*/

function actualizarContadoresPaginados(cantidadFiltrada, cantidadTotal) {
    if (totalInscripciones) {
        totalInscripciones.textContent =
            cantidadFiltrada === 1
                ? 'Se encontró 1 inscripción.'
                : `Se encontraron ${cantidadFiltrada} inscripciones.`;
    }

    if (!resumenInscripciones) return;

    if (cantidadFiltrada === 0) {
        resumenInscripciones.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaInscripciones === 'todos') {
        resumenInscripciones.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaInscripciones);
    const inicio = (paginaActualInscripciones - 1) * limite + 1;
    const fin = Math.min(paginaActualInscripciones * limite, cantidadFiltrada);

    resumenInscripciones.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

/*
|--------------------------------------------------------------------------
| Estados visuales
|--------------------------------------------------------------------------
*/

function mostrarEstadoCarga() {
    if (tablaInscripcionesBody) {
        tablaInscripcionesBody.innerHTML = `
            <tr>
                <td colspan="8" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando inscripciones...</span>
                </td>
            </tr>
        `;
    }

    if (totalInscripciones) totalInscripciones.textContent = 'Consultando inscripciones...';
    if (resumenInscripciones) resumenInscripciones.textContent = 'Cargando registros...';
}

function mostrarEstadoError(mensaje) {
    if (tablaInscripcionesBody) {
        tablaInscripcionesBody.innerHTML = `
            <tr>
                <td colspan="8" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }

    if (totalInscripciones) totalInscripciones.textContent = 'No se pudieron consultar las inscripciones.';
    if (resumenInscripciones) resumenInscripciones.textContent = 'No hay información disponible.';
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
