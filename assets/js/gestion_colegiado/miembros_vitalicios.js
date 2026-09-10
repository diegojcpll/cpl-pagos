'use strict';

/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
| Mismo motor de filtro/paginación que categorias.js. El "Estado" de cada
| colegiado es su categoría real (Ordinario/Transitorio/Honorario/
| Vitalicio). Las opciones del filtro y del <select> del modal "Editar"
| se arman a partir del catálogo COMPLETO de categorías (api/gestion_colegiado/
| categorias.php) -- no solo de las que ya tiene algún colegiado en los
| datos cargados, para que las 4 categorías del Estatuto aparezcan
| siempre aunque hoy no haya, por ejemplo, ningún Transitorio u
| Honorario registrado.
*/

let colegiados = [];
let categoriasDisponibles = []; // [{id, nombre}], catálogo completo de CATEGORIA

let colegiadosFiltradosActuales = [];
let paginaActualColegiados = 1;
let registrosPorPaginaColegiados = 'todos';

const API_MIEMBROS_VITALICIOS = `${window.basePath}/api/gestion_colegiado/miembros_vitalicios.php`;
const API_CATEGORIAS = `${window.basePath}/api/gestion_colegiado/categorias.php`;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaColegiadosBody = document.getElementById('tablaColegiadosBody');
const totalColegiados = document.getElementById('totalColegiados');
const resumenColegiados = document.getElementById('resumenColegiados');

const buscarColegiadoInput = document.getElementById('buscarColegiado');
const filtrarEstadoColegiadoSelect = document.getElementById('filtrarEstadoColegiado');
const btnLimpiarFiltrosColegiado = document.getElementById('btnLimpiarFiltrosColegiado');
const btnExportarColegiados = document.getElementById('btnExportarColegiados');

const registrosPorPaginaColegiadosSelect = document.getElementById('registrosPorPaginaColegiados');
const registrosPorPaginaColegiadosInferiorSelect = document.getElementById('registrosPorPaginaColegiadosInferior');

const paginacionColegiadosSuperior = document.getElementById('paginacionColegiadosSuperior');
const paginacionColegiadosInferior = document.getElementById('paginacionColegiadosInferior');

/*
|--------------------------------------------------------------------------
| Elementos del modal "Ver"
|--------------------------------------------------------------------------
*/

const modalVerColegiado = document.getElementById('modalVerColegiado');
const tituloModalVerColegiado = document.getElementById('tituloModalVerColegiado');
const verColegiadoContenido = document.getElementById('verColegiadoContenido');
const btnCerrarModalVerColegiado = document.getElementById('btnCerrarModalVerColegiado');
const btnCerrarVerColegiado2 = document.getElementById('btnCerrarVerColegiado2');

let elementoConFocoAntesDelModalVer = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal "Editar"
|--------------------------------------------------------------------------
*/

const modalEditarColegiado = document.getElementById('modalEditarColegiado');
const editarColegiadoId = document.getElementById('editarColegiadoId');
const editarColegiadoNombreDni = document.getElementById('editarColegiadoNombreDni');
const editarColegiadoFechaNacimiento = document.getElementById('editarColegiadoFechaNacimiento');
const ayudaEdadColegiado = document.getElementById('ayudaEdadColegiado');
const errorEditarColegiadoFechaNacimiento = document.getElementById('errorEditarColegiadoFechaNacimiento');
const bloqueRequisitosVitalicio = document.getElementById('bloqueRequisitosVitalicio');
const listaRequisitosVitalicio = document.getElementById('listaRequisitosVitalicio');

// Documento presentado por el colegiado
const editarColegiadoDocumentoRutaRelativa = document.getElementById('editarColegiadoDocumentoRutaRelativa');
const editarColegiadoDocumentoNombre = document.getElementById('editarColegiadoDocumentoNombre');
const editarColegiadoDocumentoInput = document.getElementById('editarColegiadoDocumentoInput');
const enlaceDocumentoColegiado = document.getElementById('enlaceDocumentoColegiado');
const nombreDocumentoColegiado = document.getElementById('nombreDocumentoColegiado');
const sinDocumentoColegiado = document.getElementById('sinDocumentoColegiado');
const textoSubirDocumentoColegiado = document.getElementById('textoSubirDocumentoColegiado');
const errorEditarColegiadoDocumento = document.getElementById('errorEditarColegiadoDocumento');

// Estado de la solicitud, observación y datos de la decisión
const badgeEstadoSolicitudColegiado = document.getElementById('badgeEstadoSolicitudColegiado');
const editarColegiadoObservacion = document.getElementById('editarColegiadoObservacion');
const errorEditarColegiadoObservacion = document.getElementById('errorEditarColegiadoObservacion');
const editarColegiadoDocumentoAprobacion = document.getElementById('editarColegiadoDocumentoAprobacion');
const errorEditarColegiadoDocumentoAprobacion = document.getElementById('errorEditarColegiadoDocumentoAprobacion');
const editarColegiadoFechaResolucion = document.getElementById('editarColegiadoFechaResolucion');
const editarColegiadoAprobadoPor = document.getElementById('editarColegiadoAprobadoPor');
const errorEditarColegiadoAprobadoPor = document.getElementById('errorEditarColegiadoAprobadoPor');

const btnCerrarModalEditarColegiado = document.getElementById('btnCerrarModalEditarColegiado');
const btnCancelarEditarColegiado = document.getElementById('btnCancelarEditarColegiado');
const btnRechazarSolicitudColegiado = document.getElementById('btnRechazarSolicitudColegiado');
const btnAprobarSolicitudColegiado = document.getElementById('btnAprobarSolicitudColegiado');
const textoBtnAprobarColegiado = document.getElementById('textoBtnAprobarColegiado');
const mensajeFormularioColegiado = document.getElementById('mensajeFormularioColegiado');

let elementoConFocoAntesDelModalEditar = null;
let organosAprobacionVitalicio = []; // se llena con lo que devuelva la API

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarMiembrosVitalicios();

async function iniciarMiembrosVitalicios() {
    configurarEventos();
    await cargarColegiados();
}

function configurarEventos() {
    document.addEventListener('click', controlarClickPaginacionColegiados);
    document.addEventListener('click', controlarClickDocumentoColegiado);
    document.addEventListener('keydown', controlarTecladoColegiado);

    buscarColegiadoInput?.addEventListener('input', () => {
        paginaActualColegiados = 1;
        aplicarFiltrosColegiado();
    });

    filtrarEstadoColegiadoSelect?.addEventListener('change', () => {
        paginaActualColegiados = 1;
        aplicarFiltrosColegiado();
    });

    btnLimpiarFiltrosColegiado?.addEventListener('click', limpiarFiltrosColegiado);
    btnExportarColegiados?.addEventListener('click', exportarColegiados);

    registrosPorPaginaColegiadosSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);
    registrosPorPaginaColegiadosInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);

    btnCerrarModalVerColegiado?.addEventListener('click', cerrarModalVerColegiado);
    btnCerrarVerColegiado2?.addEventListener('click', cerrarModalVerColegiado);
    modalVerColegiado?.addEventListener('click', controlarClickModalVer);

    btnCerrarModalEditarColegiado?.addEventListener('click', cerrarModalEditarColegiado);
    btnCancelarEditarColegiado?.addEventListener('click', cerrarModalEditarColegiado);
    modalEditarColegiado?.addEventListener('click', controlarClickModalEditar);

    editarColegiadoFechaNacimiento?.addEventListener('input', actualizarBloqueRequisitosVitalicio);
    editarColegiadoDocumentoInput?.addEventListener('change', subirDocumentoColegiado);

    btnRechazarSolicitudColegiado?.addEventListener('click', () => resolverSolicitudColegiado('rechazado'));
    btnAprobarSolicitudColegiado?.addEventListener('click', () => resolverSolicitudColegiado('aprobado'));
}

function controlarTecladoColegiado(evento) {
    if (evento.key !== 'Escape') {
        return;
    }

    if (modalEditarColegiado && !modalEditarColegiado.hidden) {
        cerrarModalEditarColegiado();
        return;
    }

    if (modalVerColegiado && !modalVerColegiado.hidden) {
        cerrarModalVerColegiado();
    }
}

/*
|--------------------------------------------------------------------------
| Consultar colegiados
|--------------------------------------------------------------------------
*/

async function cargarColegiados() {
    mostrarEstadoCargaColegiados();

    try {
        const [colegiadosRes, categoriasRes] = await Promise.all([
            fetch(`${API_MIEMBROS_VITALICIOS}?action=listar`, {
                method: 'GET',
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            }),
            // Catálogo COMPLETO de categorías (Ordinario/Transitorio/Honorario/
            // Vitalicio) -- se pide aparte para que las 4 aparezcan en el
            // filtro y en el <select> de "Editar" aunque, como pasa hoy,
            // ningún colegiado de prueba tenga todavía Transitorio ni
            // Honorario asignado.
            fetch(`${API_CATEGORIAS}?action=listar`, {
                method: 'GET',
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            }),
        ]);

        const resultadoColegiados = await colegiadosRes.json();

        if (!colegiadosRes.ok || !resultadoColegiados.ok) {
            throw new Error(resultadoColegiados.msg || 'No se pudieron cargar los colegiados.');
        }

        colegiados = Array.isArray(resultadoColegiados.data) ? resultadoColegiados.data : [];
        organosAprobacionVitalicio = Array.isArray(resultadoColegiados.organos_aprobacion)
            ? resultadoColegiados.organos_aprobacion
            : [];

        const resultadoCategorias = await categoriasRes.json();

        categoriasDisponibles = (categoriasRes.ok && resultadoCategorias.ok && Array.isArray(resultadoCategorias.data))
            ? resultadoCategorias.data.map((cat) => ({ id: cat.id, nombre: cat.nombre }))
            : deducirCategoriasDesdeColegiados(); // respaldo si el catálogo no responde

        poblarSelectsDeCategorias();
        poblarSelectAprobadoPor();
        aplicarFiltrosColegiado();
    } catch (error) {
        console.error('Error al cargar los colegiados:', error);
        mostrarEstadoErrorColegiados(error.message || 'No se pudieron cargar los colegiados.');
    }
}

// Respaldo: si api/categorias.php no responde por algún motivo, al menos
// se arma el filtro con las categorías que sí trae cada colegiado.
function deducirCategoriasDesdeColegiados() {
    const mapa = new Map();

    colegiados.forEach((c) => {
        if (c.cat_id) {
            mapa.set(c.cat_id, c.categoria || `Categoría #${c.cat_id}`);
        }
    });

    return Array.from(mapa, ([id, nombre]) => ({ id, nombre }));
}

function poblarSelectsDeCategorias() {
    const categoriasOrdenadas = [...categoriasDisponibles]
        .sort((a, b) => a.nombre.localeCompare(b.nombre, 'es'));

    if (filtrarEstadoColegiadoSelect) {
        const valorActual = filtrarEstadoColegiadoSelect.value;

        filtrarEstadoColegiadoSelect.innerHTML = '<option value="">Todos los estados</option>'
            + categoriasOrdenadas.map((cat) => `<option value="${cat.id}">${escaparHtml(cat.nombre)}</option>`).join('');

        filtrarEstadoColegiadoSelect.value = valorActual;
    }

}

// Órganos que pueden aprobar/rechazar la solicitud (Comisión Calificadora /
// Consejo Directivo Departamental / Consejo Directivo Nacional -- los
// devuelve la propia API, ver ORGANOS_APROBACION_VITALICIO en el backend).
function poblarSelectAprobadoPor() {
    if (!editarColegiadoAprobadoPor) return;

    const valorActual = editarColegiadoAprobadoPor.value;

    editarColegiadoAprobadoPor.innerHTML = '<option value="">Selecciona un órgano</option>'
        + organosAprobacionVitalicio.map((organo) => `<option value="${escaparHtml(organo)}">${escaparHtml(organo)}</option>`).join('');

    editarColegiadoAprobadoPor.value = valorActual;
}

function obtenerColegiadoPorId(id) {
    return colegiados.find((c) => Number(c.id) === Number(id)) || null;
}

/*
|--------------------------------------------------------------------------
| Aplicar búsqueda y filtro
|--------------------------------------------------------------------------
*/

function aplicarFiltrosColegiado() {
    const textoBusqueda = normalizarTexto(buscarColegiadoInput?.value ?? '');
    const estadoSeleccionado = String(filtrarEstadoColegiadoSelect?.value ?? '');

    colegiadosFiltradosActuales = colegiados.filter((c) => {
        const nombre = normalizarTexto(c.nombre);
        const dni = normalizarTexto(c.dni);

        const coincideBusqueda = textoBusqueda === ''
            || nombre.includes(textoBusqueda)
            || dni.includes(textoBusqueda);

        const coincideEstado = estadoSeleccionado === ''
            || String(c.cat_id) === estadoSeleccionado;

        return coincideBusqueda && coincideEstado;
    });

    const totalPaginas = obtenerTotalPaginasColegiados();

    if (paginaActualColegiados > totalPaginas) {
        paginaActualColegiados = Math.max(totalPaginas, 1);
    }

    renderizarPaginaColegiados();
}

function limpiarFiltrosColegiado() {
    if (buscarColegiadoInput) buscarColegiadoInput.value = '';
    if (filtrarEstadoColegiadoSelect) filtrarEstadoColegiadoSelect.value = '';

    paginaActualColegiados = 1;
    aplicarFiltrosColegiado();
}

/*
|--------------------------------------------------------------------------
| Exportar (respeta los filtros aplicados en la vista)
|--------------------------------------------------------------------------
*/

function exportarColegiados() {
    const q = buscarColegiadoInput?.value ?? '';
    const estado = filtrarEstadoColegiadoSelect?.value ?? '';

    window.location.href = `${API_MIEMBROS_VITALICIOS}?action=exportar&q=${encodeURIComponent(q)}&estado=${encodeURIComponent(estado)}`;
}

/*
|--------------------------------------------------------------------------
| Paginación (mismo motor que categorias.js / ambiente.js / etiquetas)
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPagina(evento) {
    const valor = String(
        evento?.target?.value ?? registrosPorPaginaColegiadosSelect?.value ?? 'todos'
    );

    registrosPorPaginaColegiados = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaColegiadosSelect) registrosPorPaginaColegiadosSelect.value = valor;
    if (registrosPorPaginaColegiadosInferiorSelect) registrosPorPaginaColegiadosInferiorSelect.value = valor;

    paginaActualColegiados = 1;
    renderizarPaginaColegiados();
}

function renderizarPaginaColegiados() {
    const totalResultados = colegiadosFiltradosActuales.length;
    const totalPaginas = obtenerTotalPaginasColegiados();

    if (paginaActualColegiados > totalPaginas) {
        paginaActualColegiados = Math.max(totalPaginas, 1);
    }

    let registrosPagina = colegiadosFiltradosActuales;

    if (registrosPorPaginaColegiados !== 'todos') {
        const limite = Number(registrosPorPaginaColegiados);
        const inicio = (paginaActualColegiados - 1) * limite;
        registrosPagina = colegiadosFiltradosActuales.slice(inicio, inicio + limite);
    }

    renderizarColegiados(registrosPagina);
    actualizarContadoresPaginadosColegiados(totalResultados, colegiados.length);
    renderizarPaginacionColegiados(totalPaginas);
}

function obtenerTotalPaginasColegiados() {
    if (registrosPorPaginaColegiados === 'todos') return 1;

    const limite = Number(registrosPorPaginaColegiados);
    if (limite <= 0) return 1;

    return Math.max(1, Math.ceil(colegiadosFiltradosActuales.length / limite));
}

function cambiarPaginaColegiados(pagina) {
    const totalPaginas = obtenerTotalPaginasColegiados();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualColegiados) {
        return;
    }

    paginaActualColegiados = pagina;
    renderizarPaginaColegiados();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionColegiados(totalPaginas) {
    const html = crearControlesPaginacionColegiados(totalPaginas);

    [paginacionColegiadosSuperior, paginacionColegiadosInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionColegiados(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesColegiados(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return `<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>`;
        }

        const activa = Number(pagina) === paginaActualColegiados;

        return `
            <button
                type="button"
                class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}"
                aria-label="Ir a la página ${pagina}"
                ${activa ? 'aria-current="page"' : ''}
            >
                ${pagina}
            </button>
        `;
    }).join('');

    return `
        <button
            type="button"
            class="maintenance-pagination__button"
            data-pagination-page="${paginaActualColegiados - 1}"
            aria-label="Página anterior"
            title="Página anterior"
            ${paginaActualColegiados <= 1 ? 'disabled' : ''}
        >
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>

        ${botones}

        <button
            type="button"
            class="maintenance-pagination__button"
            data-pagination-page="${paginaActualColegiados + 1}"
            aria-label="Página siguiente"
            title="Página siguiente"
            ${paginaActualColegiados >= paginasDisponibles ? 'disabled' : ''}
        >
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
    `;
}

function obtenerPaginasVisiblesColegiados(totalPaginas) {
    if (totalPaginas <= 5) {
        return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    }

    if (paginaActualColegiados <= 3) {
        return [1, 2, 3, '...', totalPaginas];
    }

    if (paginaActualColegiados >= totalPaginas - 2) {
        return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    }

    return [1, '...', paginaActualColegiados, '...', totalPaginas];
}

function controlarClickPaginacionColegiados(evento) {
    const boton = evento.target.closest('[data-pagination-page]');

    if (!boton || boton.disabled) {
        return;
    }

    cambiarPaginaColegiados(Number(boton.dataset.paginationPage));
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function renderizarColegiados(registros) {
    if (!tablaColegiadosBody) return;

    if (registros.length === 0) {
        tablaColegiadosBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron colegiados.</span>
                </td>
            </tr>
        `;

        return;
    }

    tablaColegiadosBody.innerHTML = registros.map(crearFilaColegiado).join('');
}

// Cada categoría tiene su propio color de status-badge -- Vitalicio se
// distingue del resto a propósito (ver mantenimientos.css).
function claseBadgeEstadoColegiado(categoria) {
    const valor = normalizarTexto(categoria);

    if (valor === 'vitalicio') return 'status-badge--vitalicio';
    if (valor === 'ordinario') return 'status-badge--active';
    if (valor === 'honorario') return 'status-badge--info';

    return 'status-badge--neutral'; // Transitorio y cualquier otra
}

function crearFilaColegiado(colegiado) {
    const id = escaparHtml(colegiado.id);
    const nombre = escaparHtml(colegiado.nombre);
    const dni = colegiado.dni ? escaparHtml(colegiado.dni) : '—';
    const edad = colegiado.edad !== null && colegiado.edad !== undefined ? colegiado.edad : '—';
    const claseBadge = claseBadgeEstadoColegiado(colegiado.categoria);

    return `
        <tr>
            <td>${id}</td>
            <td class="category-name">${nombre}</td>
            <td>${dni}</td>
            <td>${edad}</td>
            <td>
                <span class="status-badge ${claseBadge}">${escaparHtml(colegiado.categoria)}</span>
            </td>
            <td class="column-actions">
                <div class="row-actions row-actions--inline">

                    <button
                        type="button"
                        class="row-actions-button"
                        data-action="ver"
                        data-id="${id}"
                        title="Ver ficha"
                        aria-label="Ver ficha de ${nombre}"
                    >
                        <i class="fa-regular fa-eye" aria-hidden="true"></i>
                    </button>

                    ${window.miembrosVitaliciosPermissions?.canEdit ? `
                    <button
                        type="button"
                        class="row-actions-button"
                        data-action="editar"
                        data-id="${id}"
                        title="Editar estado"
                        aria-label="Editar estado de ${nombre}"
                    >
                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                    </button>
                    ` : ''}

                </div>
            </td>
        </tr>
    `;
}

/*
|--------------------------------------------------------------------------
| Controlar clics de acciones por fila
|--------------------------------------------------------------------------
*/

function controlarClickDocumentoColegiado(evento) {
    const elementoAccion = evento.target.closest('[data-action]');

    if (!elementoAccion) {
        return;
    }

    const accion = elementoAccion.dataset.action;
    const id = Number(elementoAccion.dataset.id);

    if (accion === 'ver') {
        abrirModalVerColegiado(id);
    } else if (accion === 'editar') {
        abrirModalEditarColegiado(id);
    }
}

/*
|--------------------------------------------------------------------------
| Modal "Ver" (ficha de solo lectura)
|--------------------------------------------------------------------------
*/

function abrirModalVerColegiado(id) {
    const colegiado = obtenerColegiadoPorId(id);

    if (!colegiado || !modalVerColegiado) {
        return;
    }

    elementoConFocoAntesDelModalVer = document.activeElement;

    if (tituloModalVerColegiado) {
        tituloModalVerColegiado.textContent = colegiado.nombre;
    }

    const campo = (etiqueta, valor) => `
        <div>
            <dt>${escaparHtml(etiqueta)}</dt>
            <dd>${valor !== null && valor !== undefined && valor !== '' ? escaparHtml(valor) : ''}</dd>
        </div>
    `;

    const edadTexto = colegiado.edad !== null && colegiado.edad !== undefined
        ? `${colegiado.edad} años`
        : '';

    let html = ''
        + campo('Nombre completo', colegiado.nombre)
        + campo('DNI / Documento', colegiado.dni)
        + campo('N.º de registro CPP', colegiado.nro_registro_cpp)
        + campo('Estado', colegiado.categoria)
        + campo('Fecha de nacimiento', formatearFecha(colegiado.fecha_nacimiento))
        + campo('Edad', edadTexto)
        + campo('Email', colegiado.email)
        + campo('Celular', colegiado.celular)
        + campo('Teléfono', colegiado.telefono)
        + campo('Al día en cotizaciones', colegiado.al_dia_cotizaciones ? 'Sí' : 'No');

    // Datos de la solicitud de Miembro Vitalicio -- solo si ya se
    // presentó/revisó alguna (documento adjunto o una decisión tomada).
    const tieneSolicitud = Boolean(colegiado.documento_ruta) || colegiado.estado_solicitud !== 'pendiente';

    if (tieneSolicitud) {
        const textosEstado = { pendiente: 'Pendiente', aprobado: 'Aprobado', rechazado: 'Rechazado' };

        // "Documento presentado" abre el archivo en una pestaña nueva al
        // hacer clic, en vez de mostrar solo el nombre como texto plano.
        const documentoHtml = colegiado.documento_ruta
            ? `<a href="${escaparHtml(colegiado.documento_ruta)}" target="_blank" rel="noopener">${escaparHtml(colegiado.documento_nombre || 'Ver documento')}</a>`
            : '';

        html += ''
            + campo('Estado de la solicitud', textosEstado[colegiado.estado_solicitud] || 'Pendiente')
            + `<div><dt>${escaparHtml('Documento presentado')}</dt><dd>${documentoHtml}</dd></div>`
            + campo('Observación', colegiado.observacion)
            + campo('Documento de aprobación', colegiado.documento_aprobacion)
            + campo('Aprobado por', colegiado.aprobado_por)
            + campo('Fecha de la resolución', formatearFecha(colegiado.fecha_resolucion));
    }

    if (verColegiadoContenido) {
        verColegiadoContenido.innerHTML = html;
    }

    modalVerColegiado.hidden = false;
    document.body.classList.add('maintenance-modal-open');
}

function cerrarModalVerColegiado() {
    if (!modalVerColegiado) return;

    modalVerColegiado.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (elementoConFocoAntesDelModalVer instanceof HTMLElement) {
        elementoConFocoAntesDelModalVer.focus();
    }
}

function controlarClickModalVer(evento) {
    if (evento.target.closest('[data-close-modal="ver-colegiado"]')) {
        cerrarModalVerColegiado();
    }
}

/*
|--------------------------------------------------------------------------
| Modal "Editar" (estado / categoría del colegiado)
|--------------------------------------------------------------------------
*/

function abrirModalEditarColegiado(id) {
    const colegiado = obtenerColegiadoPorId(id);

    if (!colegiado || !modalEditarColegiado) {
        return;
    }

    elementoConFocoAntesDelModalEditar = document.activeElement;

    limpiarErroresFormularioColegiado();

    if (editarColegiadoId) editarColegiadoId.value = colegiado.id;

    if (editarColegiadoNombreDni) {
        editarColegiadoNombreDni.textContent = `${colegiado.nombre} · DNI ${colegiado.dni || 'no registrado'}`;
    }

    if (editarColegiadoFechaNacimiento) editarColegiadoFechaNacimiento.value = colegiado.fecha_nacimiento || '';
    if (editarColegiadoObservacion) editarColegiadoObservacion.value = colegiado.observacion || '';
    if (editarColegiadoDocumentoAprobacion) editarColegiadoDocumentoAprobacion.value = colegiado.documento_aprobacion || '';
    if (editarColegiadoFechaResolucion) {
        editarColegiadoFechaResolucion.value = colegiado.fecha_resolucion
            ? String(colegiado.fecha_resolucion).slice(0, 10)
            : new Date().toISOString().slice(0, 10);
    }
    if (editarColegiadoAprobadoPor) editarColegiadoAprobadoPor.value = colegiado.aprobado_por || '';

    if (editarColegiadoDocumentoRutaRelativa) editarColegiadoDocumentoRutaRelativa.value = '';
    if (editarColegiadoDocumentoNombre) editarColegiadoDocumentoNombre.value = colegiado.documento_nombre || '';
    if (editarColegiadoDocumentoInput) editarColegiadoDocumentoInput.value = '';

    actualizarVistaDocumentoColegiado(colegiado.documento_ruta, colegiado.documento_nombre);
    actualizarBadgeEstadoSolicitud(colegiado.estado_solicitud);
    actualizarBloqueRequisitosVitalicio();

    modalEditarColegiado.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => editarColegiadoFechaNacimiento?.focus(), 0);
}

function cerrarModalEditarColegiado() {
    if (!modalEditarColegiado) return;

    modalEditarColegiado.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (elementoConFocoAntesDelModalEditar instanceof HTMLElement) {
        elementoConFocoAntesDelModalEditar.focus();
    }
}

function controlarClickModalEditar(evento) {
    if (evento.target.closest('[data-close-modal="editar-colegiado"]')) {
        cerrarModalEditarColegiado();
    }
}

// Refleja el documento actual (ya subido o recién adjuntado) como enlace
// que abre el archivo en una pestaña nueva -- si no hay ninguno, muestra
// el aviso "Aún no se ha adjuntado ningún documento."
function actualizarVistaDocumentoColegiado(ruta, nombre) {
    const hayDocumento = Boolean(ruta);

    if (enlaceDocumentoColegiado) {
        enlaceDocumentoColegiado.hidden = !hayDocumento;
        enlaceDocumentoColegiado.href = ruta || '#';
    }

    if (nombreDocumentoColegiado) {
        nombreDocumentoColegiado.textContent = nombre || 'Ver documento';
    }

    if (sinDocumentoColegiado) {
        sinDocumentoColegiado.hidden = hayDocumento;
    }
}

// Estado de la SOLICITUD (pendiente/aprobado/rechazado) -- no confundir
// con la categoría del colegiado (Ordinario/Transitorio/Honorario/
// Vitalicio), que se muestra en la columna "Estado" de la tabla.
function actualizarBadgeEstadoSolicitud(estado) {
    if (!badgeEstadoSolicitudColegiado) return;

    const normalizado = normalizarTexto(estado || 'pendiente');
    const textos = { pendiente: 'Pendiente', aprobado: 'Aprobado', rechazado: 'Rechazado' };
    const clases = { pendiente: 'status-badge--neutral', aprobado: 'status-badge--active', rechazado: 'status-badge--inactive' };

    badgeEstadoSolicitudColegiado.textContent = textos[normalizado] || 'Pendiente';
    badgeEstadoSolicitudColegiado.className = `status-badge ${clases[normalizado] || 'status-badge--neutral'}`;
}

// Recalcula en vivo si el colegiado cumple los 2 requisitos del Art. 17
// (edad y cotizaciones al día) a medida que cambia la fecha de
// nacimiento -- antes de intentar aprobar, para que el mensaje de error
// del backend no sea la primera vez que el admin se entera de que no
// cumple. El bloque queda siempre visible: el único propósito de esta
// modal es evaluar la solicitud de Vitalicio.
function actualizarBloqueRequisitosVitalicio() {
    if (!bloqueRequisitosVitalicio) return;

    const colegiado = obtenerColegiadoPorId(Number(editarColegiadoId?.value ?? 0));
    const fechaNacimiento = editarColegiadoFechaNacimiento?.value ?? '';
    const edad = calcularEdadDesdeFecha(fechaNacimiento);
    const alDia = colegiado?.al_dia_cotizaciones ?? null;

    if (ayudaEdadColegiado) {
        ayudaEdadColegiado.textContent = edad !== null
            ? `Edad calculada a partir de la fecha de nacimiento: ${edad} años.`
            : 'Ingresa la fecha de nacimiento para calcular la edad.';
    }

    const itemRequisito = (texto, cumple) => {
        const clase = cumple === null ? 'is-unknown' : (cumple ? 'is-ok' : 'is-fail');
        const icono = cumple === null ? 'fa-solid fa-circle-question' : (cumple ? 'fa-solid fa-circle-check' : 'fa-solid fa-circle-xmark');

        return `<li class="${clase}"><i class="${icono}" aria-hidden="true"></i> ${escaparHtml(texto)}</li>`;
    };

    if (listaRequisitosVitalicio) {
        listaRequisitosVitalicio.innerHTML = ''
            + itemRequisito(
                edad !== null ? `70 años cumplidos (tiene ${edad})` : '70 años cumplidos',
                edad === null ? null : edad >= 70
            )
            + itemRequisito('Al día en el pago de cotizaciones mensuales', alDia);
    }
}

function calcularEdadDesdeFecha(fechaTexto) {
    if (!fechaTexto) return null;

    const nacimiento = new Date(`${fechaTexto}T00:00:00`);

    if (Number.isNaN(nacimiento.getTime())) return null;

    const hoy = new Date();

    if (nacimiento > hoy) return null;

    let edad = hoy.getFullYear() - nacimiento.getFullYear();
    const aunNoCumplioEsteAnio = (hoy.getMonth() < nacimiento.getMonth())
        || (hoy.getMonth() === nacimiento.getMonth() && hoy.getDate() < nacimiento.getDate());

    if (aunNoCumplioEsteAnio) edad -= 1;

    return edad;
}

/*
|--------------------------------------------------------------------------
| Subir el documento presentado
|--------------------------------------------------------------------------
*/

async function subirDocumentoColegiado() {
    const archivo = editarColegiadoDocumentoInput?.files?.[0];
    if (!archivo) return;

    if (errorEditarColegiadoDocumento) errorEditarColegiadoDocumento.textContent = '';

    const textoOriginal = textoSubirDocumentoColegiado?.textContent;
    if (textoSubirDocumentoColegiado) textoSubirDocumentoColegiado.textContent = 'Subiendo...';

    const datos = new FormData();
    datos.append('documento', archivo);

    try {
        const respuesta = await fetch(`${API_MIEMBROS_VITALICIOS}?action=subir_documento`, {
            method: 'POST',
            credentials: 'same-origin',
            body: datos,
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo subir el documento.');
        }

        if (editarColegiadoDocumentoRutaRelativa) editarColegiadoDocumentoRutaRelativa.value = resultado.data.ruta_relativa;
        if (editarColegiadoDocumentoNombre) editarColegiadoDocumentoNombre.value = resultado.data.nombre;

        actualizarVistaDocumentoColegiado(resultado.data.ruta, resultado.data.nombre);
    } catch (error) {
        console.error('Error al subir el documento:', error);
        if (errorEditarColegiadoDocumento) errorEditarColegiadoDocumento.textContent = error.message || 'Error de conexión al subir el documento.';
        if (editarColegiadoDocumentoInput) editarColegiadoDocumentoInput.value = '';
    } finally {
        if (textoSubirDocumentoColegiado) textoSubirDocumentoColegiado.textContent = textoOriginal;
    }
}

/*
|--------------------------------------------------------------------------
| Aprobar / rechazar la solicitud
|--------------------------------------------------------------------------
*/

async function resolverSolicitudColegiado(decision) {
    limpiarErroresFormularioColegiado();

    const colId = Number(editarColegiadoId?.value ?? 0);

    if (colId <= 0) {
        mostrarMensajeFormularioColegiado('No se pudo identificar al colegiado seleccionado.');
        return;
    }

    const payload = {
        col_id: colId,
        decision,
        per_fecha_nacimiento: editarColegiadoFechaNacimiento?.value ?? '',
        documento_aprobacion: editarColegiadoDocumentoAprobacion?.value ?? '',
        aprobado_por: editarColegiadoAprobadoPor?.value ?? '',
        observacion: editarColegiadoObservacion?.value ?? '',
        fecha_resolucion: editarColegiadoFechaResolucion?.value ?? '',
        documento_ruta_relativa: editarColegiadoDocumentoRutaRelativa?.value ?? '',
        documento_nombre: editarColegiadoDocumentoNombre?.value ?? '',
    };

    cambiarEstadoBotonesColegiado(true);

    try {
        const respuesta = await fetch(`${API_MIEMBROS_VITALICIOS}?action=actualizar`, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
            },
            credentials: 'same-origin',
            body: JSON.stringify(payload),
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            if (resultado.errors) {
                mostrarErroresApiColegiado(resultado.errors);
            }

            mostrarMensajeFormularioColegiado(resultado.msg || 'No se pudo procesar la solicitud.');
            return;
        }

        cerrarModalEditarColegiado();
        await cargarColegiados();
    } catch (error) {
        console.error('Error al procesar la solicitud:', error);
        mostrarMensajeFormularioColegiado('Error de conexión al guardar los cambios.');
    } finally {
        cambiarEstadoBotonesColegiado(false);
    }
}

function mostrarErroresApiColegiado(errors) {
    if (errors.per_fecha_nacimiento) {
        mostrarErrorCampoColegiado(editarColegiadoFechaNacimiento, errorEditarColegiadoFechaNacimiento, errors.per_fecha_nacimiento);
    }

    if (errors.documento_aprobacion) {
        mostrarErrorCampoColegiado(editarColegiadoDocumentoAprobacion, errorEditarColegiadoDocumentoAprobacion, errors.documento_aprobacion);
    }

    if (errors.aprobado_por) {
        mostrarErrorCampoColegiado(editarColegiadoAprobadoPor, errorEditarColegiadoAprobadoPor, errors.aprobado_por);
    }

    if (errors.observacion) {
        mostrarErrorCampoColegiado(editarColegiadoObservacion, errorEditarColegiadoObservacion, errors.observacion);
    }

    // "decision" (edad/cotizaciones no cumplidas) no tiene un campo propio
    // -- se muestra solo en el mensaje general del formulario.
}

function mostrarErrorCampoColegiado(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormularioColegiado() {
    editarColegiadoFechaNacimiento?.classList.remove('is-invalid');
    editarColegiadoDocumentoAprobacion?.classList.remove('is-invalid');
    editarColegiadoAprobadoPor?.classList.remove('is-invalid');
    editarColegiadoObservacion?.classList.remove('is-invalid');

    if (errorEditarColegiadoFechaNacimiento) errorEditarColegiadoFechaNacimiento.textContent = '';
    if (errorEditarColegiadoDocumentoAprobacion) errorEditarColegiadoDocumentoAprobacion.textContent = '';
    if (errorEditarColegiadoAprobadoPor) errorEditarColegiadoAprobadoPor.textContent = '';
    if (errorEditarColegiadoObservacion) errorEditarColegiadoObservacion.textContent = '';

    if (mensajeFormularioColegiado) {
        mensajeFormularioColegiado.textContent = '';
        mensajeFormularioColegiado.hidden = true;
    }
}

function mostrarMensajeFormularioColegiado(mensaje) {
    if (!mensajeFormularioColegiado) return;

    mensajeFormularioColegiado.textContent = mensaje;
    mensajeFormularioColegiado.hidden = false;
}

function cambiarEstadoBotonesColegiado(procesando) {
    if (btnAprobarSolicitudColegiado) btnAprobarSolicitudColegiado.disabled = procesando;
    if (btnRechazarSolicitudColegiado) btnRechazarSolicitudColegiado.disabled = procesando;

    if (textoBtnAprobarColegiado) {
        textoBtnAprobarColegiado.textContent = procesando ? 'Guardando...' : 'Aprobar';
    }
}

/*
|--------------------------------------------------------------------------
| Contadores / estados visuales
|--------------------------------------------------------------------------
*/

function actualizarContadoresPaginadosColegiados(cantidadFiltrada, cantidadTotal) {
    if (totalColegiados) {
        totalColegiados.textContent = cantidadFiltrada === 1
            ? 'Se encontró 1 colegiado.'
            : `Se encontraron ${cantidadFiltrada} colegiados.`;
    }

    if (!resumenColegiados) return;

    if (cantidadFiltrada === 0) {
        resumenColegiados.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaColegiados === 'todos') {
        resumenColegiados.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaColegiados);
    const inicio = (paginaActualColegiados - 1) * limite + 1;
    const fin = Math.min(paginaActualColegiados * limite, cantidadFiltrada);

    resumenColegiados.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

function mostrarEstadoCargaColegiados() {
    if (tablaColegiadosBody) {
        tablaColegiadosBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando colegiados...</span>
                </td>
            </tr>
        `;
    }

    if (totalColegiados) totalColegiados.textContent = 'Consultando colegiados...';
    if (resumenColegiados) resumenColegiados.textContent = 'Cargando registros...';
}

function mostrarEstadoErrorColegiados(mensaje) {
    if (tablaColegiadosBody) {
        tablaColegiadosBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }

    if (totalColegiados) totalColegiados.textContent = 'No se pudieron consultar los colegiados.';
    if (resumenColegiados) resumenColegiados.textContent = 'No hay información disponible.';
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/

function formatearFecha(valor) {
    if (!valor) return '';

    // Admite tanto "AAAA-MM-DD" como "AAAA-MM-DD HH:MM:SS" (datetime).
    const soloFecha = String(valor).slice(0, 10);
    const partes = soloFecha.split('-');

    if (partes.length !== 3) return soloFecha;

    const [anio, mes, dia] = partes;
    return `${dia}/${mes}/${anio}`;
}

function normalizarTexto(valor) {
    return String(valor ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim()
        .toLowerCase();
}

function escaparHtml(valor) {
    return String(valor ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}
