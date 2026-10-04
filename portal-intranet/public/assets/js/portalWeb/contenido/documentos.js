'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Documentos institucionales — reescrito para usar la misma arquitectura
| AJAX/maintenance-* que categorias.php (plantilla base del proyecto):
| fetch() con acciones listar/crear/editar/cambiar_estado/eliminar,
| paginación numerada con elipsis, acciones en línea (sin menú "···"),
| y modales .maintenance-modal en vez de .doc-modal-overlay.
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/portalweb/contenido/documentos`;

let listadoDocumentos = [];
let filtradosDocumentos = [];
let paginaActualDoc = 1;
let registrosPorPaginaDoc = 5;
let _selectedPdfFile = null;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaDocumentosBody = document.getElementById('tablaDocumentosBody');
const totalDocumentos = document.getElementById('totalDocumentos');
const resumenDocumentos = document.getElementById('resumenDocumentos');
const buscarDocumentoInput = document.getElementById('buscarDocumento');
const chipsCategoriaDocumento = document.querySelectorAll('[data-cat-filter]');

let categoriaActivaDoc = '';

const registrosPorPaginaDocumentosSelect = document.getElementById('registrosPorPaginaDocumentos');
const registrosPorPaginaDocumentosInferiorSelect = document.getElementById('registrosPorPaginaDocumentosInferior');

const modalDocumento = document.getElementById('modalDocumento');
const formDocumento = document.getElementById('formDocumento');
const modoFormularioDocumento = document.getElementById('modoFormularioDocumento');
const documentoId = document.getElementById('documentoId');
const documentoNombre = document.getElementById('documentoNombre');
const documentoDescripcion = document.getElementById('documentoDescripcion');
const documentoCategoria = document.getElementById('documentoCategoria');
const grupoArchivoDocumento = document.getElementById('grupoArchivoDocumento');
const documentoArchivo = document.getElementById('documentoArchivo');
const documentoDropZone = document.getElementById('documentoDropZone');
const documentoArchivoPreview = document.getElementById('documentoArchivoPreview');
const documentoPublicar = document.getElementById('documentoPublicar');
const documentoPermitirDescarga = document.getElementById('documentoPermitirDescarga');
const tituloModalDocumento = document.getElementById('tituloModalDocumento');
const descripcionModalDocumento = document.getElementById('descripcionModalDocumento');
const textoBtnGuardarDocumento = document.getElementById('textoBtnGuardarDocumento');
const iconoBtnGuardarDocumento = document.getElementById('iconoBtnGuardarDocumento');
const btnGuardarDocumento = document.getElementById('btnGuardarDocumento');
const mensajeFormularioDocumento = document.getElementById('mensajeFormularioDocumento');
const errorDocumentoNombre = document.getElementById('errorDocumentoNombre');
const errorDocumentoArchivo = document.getElementById('errorDocumentoArchivo');

let elementoConFocoAntesDelModal = null;

const modalEstadoDocumento = document.getElementById('modalEstadoDocumento');
const documentoEstadoId = document.getElementById('documentoEstadoId');
const descripcionModalEstadoDocumento = document.getElementById('descripcionModalEstadoDocumento');
const mensajeEstadoDocumento = document.getElementById('mensajeEstadoDocumento');
const btnConfirmarEstadoDocumento = document.getElementById('btnConfirmarEstadoDocumento');
const textoBtnConfirmarEstadoDocumento = document.getElementById('textoBtnConfirmarEstadoDocumento');

const modalEliminarDocumento = document.getElementById('modalEliminarDocumento');
const documentoEliminarId = document.getElementById('documentoEliminarId');
const descripcionModalEliminarDocumento = document.getElementById('descripcionModalEliminarDocumento');
const mensajeEliminarDocumento = document.getElementById('mensajeEliminarDocumento');
const btnConfirmarEliminarDocumento = document.getElementById('btnConfirmarEliminarDocumento');
const textoBtnConfirmarEliminarDocumento = document.getElementById('textoBtnConfirmarEliminarDocumento');

const PERMISOS_DOCUMENTOS = window.__PERMISOS_DOCUMENTOS || {};

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarDocumentos();

async function iniciarDocumentos() {
    configurarEventos();
    await cargarListado();
}

function configurarEventos() {
    buscarDocumentoInput?.addEventListener('input', () => {
        paginaActualDoc = 1;
        filtrarTabla();
    });

    chipsCategoriaDocumento.forEach((chip) => {
        chip.addEventListener('click', () => seleccionarCategoriaDoc(chip));
    });

    registrosPorPaginaDocumentosSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaDoc);
    registrosPorPaginaDocumentosInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaDoc);

    document.getElementById('btnNuevoDocumento')?.addEventListener('click', abrirModalCrear);
    document.getElementById('btnCerrarModalDocumento')?.addEventListener('click', cerrarModalFormulario);
    document.getElementById('btnCancelarDocumento')?.addEventListener('click', cerrarModalFormulario);
    modalDocumento?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="documento"]')) {
            cerrarModalFormulario();
        }
    });

    documentoNombre?.addEventListener('input', () => {
        documentoNombre.classList.remove('is-invalid');
        if (errorDocumentoNombre) errorDocumentoNombre.textContent = '';
    });

    formDocumento?.addEventListener('submit', guardarDocumento);

    _configurarSubidaPdf();

    document.getElementById('btnCerrarModalEstadoDocumento')?.addEventListener('click', cerrarModalEstado);
    document.getElementById('btnCancelarEstadoDocumento')?.addEventListener('click', cerrarModalEstado);
    modalEstadoDocumento?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="estado-documento"]')) {
            cerrarModalEstado();
        }
    });
    btnConfirmarEstadoDocumento?.addEventListener('click', ejecutarCambioEstado);

    document.getElementById('btnCerrarModalEliminarDocumento')?.addEventListener('click', cerrarModalEliminar);
    document.getElementById('btnCancelarEliminarDocumento')?.addEventListener('click', cerrarModalEliminar);
    modalEliminarDocumento?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="eliminar-documento"]')) {
            cerrarModalEliminar();
        }
    });
    btnConfirmarEliminarDocumento?.addEventListener('click', ejecutarEliminacion);

    document.addEventListener('click', controlarClickDocumentoGeneral);

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') return;

        if (modalEliminarDocumento && !modalEliminarDocumento.hidden) {
            cerrarModalEliminar();
            return;
        }

        if (modalEstadoDocumento && !modalEstadoDocumento.hidden) {
            cerrarModalEstado();
            return;
        }

        if (modalDocumento && !modalDocumento.hidden) {
            cerrarModalFormulario();
        }
    });
}

function normalizarTexto(valor) {
    return String(valor ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim();
}

/*
|--------------------------------------------------------------------------
| Consultar documentos
|--------------------------------------------------------------------------
*/

async function cargarListado() {
    mostrarEstadoCarga();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los documentos.');
        }

        listadoDocumentos = Array.isArray(resultado.data) ? resultado.data : [];
        filtrarTabla();
    } catch (error) {
        console.error('Error al cargar documentos:', error);
        mostrarEstadoError(error.message || 'No se pudieron cargar los documentos.');
    }
}

function filtrarTabla() {
    const textoBusqueda = normalizarTexto(buscarDocumentoInput?.value ?? '');

    filtradosDocumentos = listadoDocumentos.filter((item) => {
        const nombre = normalizarTexto(item.di_nombre);
        const descripcion = normalizarTexto(item.di_descripcion);

        const coincideBusqueda = textoBusqueda === '' || nombre.includes(textoBusqueda) || descripcion.includes(textoBusqueda);
        const coincideCategoria = categoriaActivaDoc === '' || item.di_categoria === categoriaActivaDoc;

        return coincideBusqueda && coincideCategoria;
    });

    renderizarPaginaDoc();
}

function seleccionarCategoriaDoc(chip) {
    chipsCategoriaDocumento.forEach((boton) => {
        boton.classList.remove('active');
        boton.setAttribute('aria-pressed', 'false');
    });

    chip.classList.add('active');
    chip.setAttribute('aria-pressed', 'true');
    categoriaActivaDoc = chip.dataset.catFilter || '';

    paginaActualDoc = 1;
    filtrarTabla();
}

/*
|--------------------------------------------------------------------------
| Paginación (mismo motor que categorias.js)
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaDoc(evento) {
    const valor = String(evento?.target?.value ?? registrosPorPaginaDocumentosSelect?.value ?? 'todos');

    registrosPorPaginaDoc = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaDocumentosSelect) registrosPorPaginaDocumentosSelect.value = valor;
    if (registrosPorPaginaDocumentosInferiorSelect) registrosPorPaginaDocumentosInferiorSelect.value = valor;

    paginaActualDoc = 1;
    renderizarPaginaDoc();
}

function renderizarPaginaDoc() {
    const totalResultados = filtradosDocumentos.length;
    const totalPaginas = obtenerTotalPaginasDoc();

    if (paginaActualDoc > totalPaginas) {
        paginaActualDoc = Math.max(totalPaginas, 1);
    }

    let registrosPagina = filtradosDocumentos;

    if (registrosPorPaginaDoc !== 'todos') {
        const limite = Number(registrosPorPaginaDoc);
        const inicio = (paginaActualDoc - 1) * limite;
        registrosPagina = filtradosDocumentos.slice(inicio, inicio + limite);
    }

    renderizarDocumentos(registrosPagina);
    actualizarContadoresPaginadosDoc(totalResultados, listadoDocumentos.length);
    renderizarPaginacionDoc(totalPaginas);
}

function obtenerTotalPaginasDoc() {
    if (registrosPorPaginaDoc === 'todos') return 1;

    const limite = Number(registrosPorPaginaDoc);
    if (limite <= 0) return 1;

    return Math.max(1, Math.ceil(filtradosDocumentos.length / limite));
}

function cambiarPaginaDoc(pagina) {
    const totalPaginas = obtenerTotalPaginasDoc();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualDoc) return;

    paginaActualDoc = pagina;
    renderizarPaginaDoc();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionDoc(totalPaginas) {
    const contenedorSuperior = document.getElementById('paginacionDocumentosSuperior');
    const contenedorInferior = document.getElementById('paginacionDocumentosInferior');
    const html = crearControlesPaginacionDoc(totalPaginas);

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionDoc(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesDoc(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActualDoc;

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
            data-pagination-page="${paginaActualDoc - 1}"
            aria-label="Página anterior"
            title="Página anterior"
            ${paginaActualDoc <= 1 ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>

        ${botones}

        <button
            type="button"
            class="maintenance-pagination__button"
            data-pagination-page="${paginaActualDoc + 1}"
            aria-label="Página siguiente"
            title="Página siguiente"
            ${paginaActualDoc >= paginasDisponibles ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function obtenerPaginasVisiblesDoc(totalPaginas) {
    if (totalPaginas <= 5) {
        return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    }

    if (paginaActualDoc <= 3) {
        return [1, 2, 3, '...', totalPaginas];
    }

    if (paginaActualDoc >= totalPaginas - 2) {
        return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    }

    return [1, '...', paginaActualDoc, '...', totalPaginas];
}

function actualizarContadoresPaginadosDoc(cantidadFiltrada, cantidadTotal) {
    if (totalDocumentos) {
        totalDocumentos.textContent = cantidadFiltrada === 1
            ? 'Se encontró 1 documento.'
            : `Se encontraron ${cantidadFiltrada} documentos.`;
    }

    if (!resumenDocumentos) return;

    if (cantidadFiltrada === 0) {
        resumenDocumentos.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaDoc === 'todos') {
        resumenDocumentos.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaDoc);
    const inicio = (paginaActualDoc - 1) * limite + 1;
    const fin = Math.min(paginaActualDoc * limite, cantidadFiltrada);

    resumenDocumentos.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

function controlarClickDocumentoGeneral(evento) {
    const botonPaginacion = evento.target.closest('[data-pagination-page]');
    if (botonPaginacion && !botonPaginacion.disabled) {
        cambiarPaginaDoc(Number(botonPaginacion.dataset.paginationPage));
        return;
    }

    const elementoAccion = evento.target.closest('[data-action]');
    if (!elementoAccion) return;

    const accion = elementoAccion.dataset.action;
    const id = Number(elementoAccion.dataset.id);

    if (accion === 'editar') {
        abrirModalEditar(id);
        return;
    }

    if (accion === 'descargar') {
        descargarDocumento(id);
        return;
    }

    if (accion === 'cambiar-estado') {
        abrirModalEstado(id);
        return;
    }

    if (accion === 'eliminar') {
        abrirModalEliminar(id);
    }
}

/*
|--------------------------------------------------------------------------
| Render tabla
|--------------------------------------------------------------------------
*/

const CATEGORIA_A_CLASE = {
    Normativa: 'doc-cat-normativa',
    Actas: 'doc-cat-actas',
    Formatos: 'doc-cat-formatos',
    Memorias: 'doc-cat-memorias',
    Convenios: 'doc-cat-convenios',
    Estatutos: 'doc-cat-estatutos',
    Sesion: 'doc-cat-sesion',
    Tribunal: 'doc-cat-tribunal',
    Otros: 'doc-cat-otros'
};

function renderizarDocumentos(registros) {
    if (!tablaDocumentosBody) return;

    if (registros.length === 0) {
        tablaDocumentosBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron documentos.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaDocumentosBody.innerHTML = registros.map(crearFilaDocumento).join('');
}

function crearFilaDocumento(doc) {
    const estaPublicado = doc.di_estado === 'publicado';
    const claseEstado = estaPublicado ? 'chip-publicado' : 'chip-borrador';
    const textoEstado = estaPublicado ? 'Publicado' : 'Borrador';
    const accionEstado = estaPublicado ? 'Pasar a borrador' : 'Publicar';
    const iconoEstado = estaPublicado ? 'fa-solid fa-arrow-rotate-left' : 'fa-solid fa-upload';

    const id = doc.di_id;
    const nombre = escaparHtml(doc.di_nombre);
    const descripcion = escaparHtml(doc.di_descripcion || '');
    const claseCategoria = CATEGORIA_A_CLASE[doc.di_categoria] || 'doc-cat-otros';
    const categoria = escaparHtml(doc.di_categoria || 'Otros');
    const rutaPdf = doc.di_ruta_pdf || '';
    const nombreArchivo = rutaPdf ? rutaPdf.split('/').pop() : 'Sin archivo';
    const tamanio = formatearTamanio(doc.di_tamanio);

    const puedeDescargar = PERMISOS_DOCUMENTOS.download && !!rutaPdf;

    return `
        <tr>
            <td class="category-name">
                <div class="doc-cell">
                    <div class="doc-icon"><i class="fa-regular fa-file-lines" aria-hidden="true"></i></div>
                    <div class="doc-cell-text">
                        <p class="doc-nombre">${nombre}</p>
                        ${descripcion ? `<p class="doc-descripcion">${descripcion}</p>` : ''}
                        <p class="doc-archivo-info">${escaparHtml(nombreArchivo)} · ${tamanio}</p>
                    </div>
                </div>
            </td>
            <td>
                <span class="doc-cat-chip ${claseCategoria}">${categoria}</span>
            </td>
            <td>${doc.di_paginas || '—'}</td>
            <td>${doc.di_descargas || 0}</td>
            <td>
                <span class="chip-estado ${claseEstado}">
                    <i class="${estaPublicado ? 'fa-solid fa-earth-americas' : 'fa-regular fa-pen-to-square'}" aria-hidden="true"></i>
                    ${textoEstado}
                </span>
            </td>
            <td class="column-actions">
                <div class="row-actions row-actions--inline">
                    ${PERMISOS_DOCUMENTOS.edit ? `
                    <button type="button" class="row-actions-button" data-action="editar" data-id="${id}" title="Editar" aria-label="Editar ${nombre}">
                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                    </button>` : ''}
                    ${puedeDescargar ? `
                    <button type="button" class="row-actions-button" data-action="descargar" data-id="${id}" title="Descargar" aria-label="Descargar ${nombre}">
                        <i class="fa-solid fa-download" aria-hidden="true"></i>
                    </button>` : ''}
                    ${PERMISOS_DOCUMENTOS.edit ? `
                    <button type="button" class="row-actions-button ${estaPublicado ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}" data-action="cambiar-estado" data-id="${id}" title="${accionEstado}" aria-label="${accionEstado} ${nombre}">
                        <i class="${iconoEstado}" aria-hidden="true"></i>
                    </button>` : ''}
                    ${PERMISOS_DOCUMENTOS.delete ? `
                    <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${id}" title="Eliminar" aria-label="Eliminar ${nombre}">
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    </button>` : ''}
                </div>
            </td>
        </tr>
    `;
}

function formatearTamanio(bytes) {
    const valor = Number(bytes) || 0;
    if (valor <= 0) return '—';

    return valor > 1024 * 1024
        ? `${(valor / (1024 * 1024)).toFixed(1)} MB`
        : `${Math.round(valor / 1024)} KB`;
}

function mostrarEstadoCarga() {
    if (tablaDocumentosBody) {
        tablaDocumentosBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando documentos...</span>
                </td>
            </tr>
        `;
    }

    if (totalDocumentos) totalDocumentos.textContent = 'Consultando documentos...';
    if (resumenDocumentos) resumenDocumentos.textContent = 'Cargando registros...';
}

function mostrarEstadoError(mensaje) {
    if (tablaDocumentosBody) {
        tablaDocumentosBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }
}

/*
|--------------------------------------------------------------------------
| Descargar documento
|--------------------------------------------------------------------------
*/

// Los PDF viven en uploads/documentos/ de la raíz del dominio principal y la BD
// guarda la ruta como /uploads/documentos/x.pdf: en el subdominio del intranet
// hay que pedirlos a MAIN_SITE_URL (sin repetir el prefijo del proyecto en local).
function urlPublicaDocumento(ruta) {
    const texto = String(ruta || '');
    if (/^https?:\/\//i.test(texto)) return texto;

    const principal = String(window.__MAIN_SITE_URL || '').replace(/\/+$/, '');
    const prefijo = principal.replace(/^https?:\/\/[^/]+/i, '').replace(/^\/+/, '');
    let limpia = texto.replace(/^\/+/, '');
    if (prefijo && limpia.startsWith(prefijo + '/')) {
        limpia = limpia.slice(prefijo.length + 1);
    }

    return `${principal}/${limpia}`;
}

async function descargarDocumento(id) {
    const doc = listadoDocumentos.find((item) => Number(item.di_id) === id);
    if (!doc || !doc.di_ruta_pdf) return;

    try {
        await fetch(`${API_URL}?action=descarga`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ di_id: id })
        });

        doc.di_descargas = (doc.di_descargas || 0) + 1;
        renderizarPaginaDoc();
    } catch (error) {
        console.error('Error al registrar la descarga:', error);
    }

    const enlace = document.createElement('a');
    enlace.href = urlPublicaDocumento(doc.di_ruta_pdf);
    enlace.target = '_blank';
    enlace.rel = 'noopener noreferrer';
    enlace.download = doc.di_ruta_pdf.split('/').pop();
    document.body.appendChild(enlace);
    enlace.click();
    document.body.removeChild(enlace);
}

/*
|--------------------------------------------------------------------------
| Modal crear/editar
|--------------------------------------------------------------------------
*/

function abrirModalCrear() {
    if (!modalDocumento || !formDocumento) return;

    elementoConFocoAntesDelModal = document.activeElement;

    formDocumento.reset();
    limpiarErroresFormulario();

    modoFormularioDocumento.value = 'crear';
    documentoId.value = '';
    _selectedPdfFile = null;
    _resetVistaPreviaArchivo();

    if (grupoArchivoDocumento) grupoArchivoDocumento.hidden = false;
    if (documentoArchivo) documentoArchivo.required = true;

    documentoPublicar.checked = true;
    documentoPermitirDescarga.checked = true;

    tituloModalDocumento.textContent = 'Nuevo documento';
    descripcionModalDocumento.textContent = 'Agrega un nuevo documento al repositorio institucional.';
    cambiarEstadoBotonGuardar(false);

    mostrarModalFormulario();
}

async function abrirModalEditar(id) {
    if (!modalDocumento || !formDocumento) return;

    elementoConFocoAntesDelModal = document.activeElement;

    try {
        const respuesta = await fetch(`${API_URL}?action=obtener&id=${id}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo obtener el documento.');
        }

        const doc = resultado.data;

        formDocumento.reset();
        limpiarErroresFormulario();

        modoFormularioDocumento.value = 'editar';
        documentoId.value = doc.di_id;
        documentoNombre.value = doc.di_nombre || '';
        documentoDescripcion.value = doc.di_descripcion || '';
        documentoCategoria.value = doc.di_categoria || 'Normativa';
        documentoPublicar.checked = doc.di_estado === 'publicado';
        documentoPermitirDescarga.checked = String(doc.di_permitir_descarga) === '1';

        // El PDF no se reemplaza al editar (mismo comportamiento que la
        // versión anterior) — se oculta la zona de subida.
        _selectedPdfFile = null;
        if (grupoArchivoDocumento) grupoArchivoDocumento.hidden = true;
        if (documentoArchivo) documentoArchivo.required = false;

        tituloModalDocumento.textContent = 'Editar documento';
        descripcionModalDocumento.textContent = 'Modifica los datos del documento seleccionado.';
        cambiarEstadoBotonGuardar(false);

        mostrarModalFormulario();
    } catch (error) {
        console.error('Error al obtener el documento:', error);
        mostrarMensajeFormulario(error.message || 'No se pudo obtener el documento.');
    }
}

function mostrarModalFormulario() {
    modalDocumento.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => documentoNombre?.focus(), 0);
}

function cerrarModalFormulario() {
    if (!modalDocumento) return;

    modalDocumento.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    _selectedPdfFile = null;

    if (
        elementoConFocoAntesDelModal instanceof HTMLElement
        && document.body.contains(elementoConFocoAntesDelModal)
    ) {
        elementoConFocoAntesDelModal.focus();
    }
}

async function guardarDocumento(evento) {
    evento.preventDefault();
    limpiarErroresFormulario();

    const nombre = documentoNombre?.value.trim() || '';
    const esEdicion = modoFormularioDocumento.value === 'editar';

    let formularioValido = true;

    if (!nombre) {
        mostrarErrorCampo(documentoNombre, errorDocumentoNombre, 'El nombre del documento es obligatorio.');
        formularioValido = false;
    }

    if (!esEdicion && !_selectedPdfFile) {
        if (errorDocumentoArchivo) errorDocumentoArchivo.textContent = 'Debes seleccionar un archivo PDF.';
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormulario('Revisa los campos señalados.');
        return;
    }

    cambiarEstadoBotonGuardar(true);

    try {
        let respuesta;

        if (esEdicion) {
            const payload = {
                di_id: documentoId.value,
                di_nombre: nombre,
                di_descripcion: documentoDescripcion?.value.trim() || '',
                di_categoria: documentoCategoria?.value || 'Normativa',
                di_publicar: documentoPublicar?.checked ? 1 : 0,
                di_permitir_descarga: documentoPermitirDescarga?.checked ? 1 : 0
            };

            respuesta = await fetch(`${API_URL}?action=editar`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify(payload)
            });
        } else {
            const formData = new FormData();
            formData.append('di_nombre', nombre);
            formData.append('di_descripcion', documentoDescripcion?.value.trim() || '');
            formData.append('di_categoria', documentoCategoria?.value || 'Normativa');
            formData.append('di_publicar', documentoPublicar?.checked ? '1' : '0');
            formData.append('di_permitir_descarga', documentoPermitirDescarga?.checked ? '1' : '0');
            formData.append('pdf', _selectedPdfFile);

            respuesta = await fetch(`${API_URL}?action=crear`, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                body: formData
            });
        }

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo guardar el documento.');
        }

        cerrarModalFormulario();
        await cargarListado();
    } catch (error) {
        console.error('Error al guardar el documento:', error);
        mostrarMensajeFormulario(error.message || 'No se pudo guardar el documento.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function mostrarErrorCampo(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');
    if (contenedorError) contenedorError.textContent = mensaje;
}

function limpiarErroresFormulario() {
    documentoNombre?.classList.remove('is-invalid');
    if (errorDocumentoNombre) errorDocumentoNombre.textContent = '';
    if (errorDocumentoArchivo) errorDocumentoArchivo.textContent = '';

    if (mensajeFormularioDocumento) {
        mensajeFormularioDocumento.textContent = '';
        mensajeFormularioDocumento.hidden = true;
    }
}

function mostrarMensajeFormulario(mensaje) {
    if (!mensajeFormularioDocumento) return;
    mensajeFormularioDocumento.textContent = mensaje;
    mensajeFormularioDocumento.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarDocumento) return;
    btnGuardarDocumento.disabled = guardando;
    btnGuardarDocumento.classList.toggle('is-loading', guardando);
    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título del
    // modal, así que el botón no repite el nombre del documento.
    const texto = guardando ? 'Guardando...' : 'Aceptar';
    if (textoBtnGuardarDocumento) textoBtnGuardarDocumento.textContent = texto;
    btnGuardarDocumento.setAttribute('title', texto);
    if (iconoBtnGuardarDocumento) {
        iconoBtnGuardarDocumento.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Subida de PDF (selección + arrastrar y soltar)
|--------------------------------------------------------------------------
*/

function _configurarSubidaPdf() {
    if (!documentoDropZone || !documentoArchivo) return;

    documentoDropZone.addEventListener('click', () => documentoArchivo.click());

    documentoArchivo.addEventListener('change', () => {
        const archivo = documentoArchivo.files?.[0];
        _procesarArchivoSeleccionado(archivo);
    });

    ['dragenter', 'dragover'].forEach((tipoEvento) => {
        documentoDropZone.addEventListener(tipoEvento, (evento) => {
            evento.preventDefault();
            documentoDropZone.classList.add('is-dragover');
        });
    });

    ['dragleave', 'dragend'].forEach((tipoEvento) => {
        documentoDropZone.addEventListener(tipoEvento, (evento) => {
            evento.preventDefault();
            documentoDropZone.classList.remove('is-dragover');
        });
    });

    documentoDropZone.addEventListener('drop', (evento) => {
        evento.preventDefault();
        documentoDropZone.classList.remove('is-dragover');

        const archivo = evento.dataTransfer?.files?.[0];
        if (!archivo) return;

        if (archivo.type !== 'application/pdf') {
            if (errorDocumentoArchivo) errorDocumentoArchivo.textContent = 'Solo se aceptan archivos PDF.';
            return;
        }

        const transferencia = new DataTransfer();
        transferencia.items.add(archivo);
        documentoArchivo.files = transferencia.files;

        _procesarArchivoSeleccionado(archivo);
    });
}

function _procesarArchivoSeleccionado(archivo) {
    if (errorDocumentoArchivo) errorDocumentoArchivo.textContent = '';

    if (!archivo) {
        _resetVistaPreviaArchivo();
        return;
    }

    if (archivo.type !== 'application/pdf') {
        if (errorDocumentoArchivo) errorDocumentoArchivo.textContent = 'Solo se aceptan archivos PDF.';
        _selectedPdfFile = null;
        return;
    }

    if (archivo.size > 50 * 1024 * 1024) {
        if (errorDocumentoArchivo) errorDocumentoArchivo.textContent = 'El archivo supera el límite de 50 MB.';
        _selectedPdfFile = null;
        return;
    }

    _selectedPdfFile = archivo;

    if (documentoArchivoPreview) {
        const tamanio = formatearTamanio(archivo.size);
        documentoArchivoPreview.innerHTML = `
            <i class="fa-solid fa-file-circle-check" aria-hidden="true"></i>
            <p>${escaparHtml(archivo.name)}</p>
            <small>${tamanio} · listo para subir</small>
        `;
    }
}

function _resetVistaPreviaArchivo() {
    if (!documentoArchivoPreview) return;

    documentoArchivoPreview.innerHTML = `
        <i class="fa-regular fa-file-pdf" aria-hidden="true"></i>
        <p><span>Selecciona</span> o arrastra tu archivo PDF</p>
        <small>PDF · máx. 50 MB</small>
    `;
}

/*
|--------------------------------------------------------------------------
| Cambiar estado (publicado ↔ borrador)
|--------------------------------------------------------------------------
*/

function abrirModalEstado(id) {
    const doc = listadoDocumentos.find((item) => Number(item.di_id) === id);
    if (!doc || !modalEstadoDocumento) return;

    elementoConFocoAntesDelModal = document.activeElement;

    const estaPublicado = doc.di_estado === 'publicado';
    const accion = estaPublicado ? 'pasar a borrador' : 'publicar';

    documentoEstadoId.value = id;
    descripcionModalEstadoDocumento.textContent = `¿Deseas ${accion} el documento "${doc.di_nombre}"?`;
    textoBtnConfirmarEstadoDocumento.textContent = estaPublicado ? 'Pasar a borrador' : 'Publicar';

    limpiarMensajeEstado();

    modalEstadoDocumento.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => btnConfirmarEstadoDocumento?.focus(), 0);
}

function cerrarModalEstado() {
    if (!modalEstadoDocumento) return;

    modalEstadoDocumento.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEstado();
    documentoEstadoId.value = '';

    if (
        elementoConFocoAntesDelModal instanceof HTMLElement
        && document.body.contains(elementoConFocoAntesDelModal)
    ) {
        elementoConFocoAntesDelModal.focus();
    }
}

async function ejecutarCambioEstado() {
    const id = Number(documentoEstadoId.value);
    if (!id) return;

    limpiarMensajeEstado();
    cambiarEstadoBotonConfirmarEstado(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=cambiar_estado`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ di_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cambiar el estado.');
        }

        const doc = listadoDocumentos.find((item) => Number(item.di_id) === id);
        if (doc) doc.di_estado = resultado.estado;

        cerrarModalEstado();
        filtrarTabla();
    } catch (error) {
        console.error('Error al cambiar el estado del documento:', error);
        mostrarMensajeEstado(error.message || 'No se pudo cambiar el estado.');
    } finally {
        cambiarEstadoBotonConfirmarEstado(false);
    }
}

function mostrarMensajeEstado(mensaje) {
    if (!mensajeEstadoDocumento) return;
    mensajeEstadoDocumento.textContent = mensaje;
    mensajeEstadoDocumento.hidden = false;
}

function limpiarMensajeEstado() {
    if (!mensajeEstadoDocumento) return;
    mensajeEstadoDocumento.textContent = '';
    mensajeEstadoDocumento.hidden = true;
}

function cambiarEstadoBotonConfirmarEstado(procesando) {
    if (!btnConfirmarEstadoDocumento) return;
    btnConfirmarEstadoDocumento.disabled = procesando;
}

/*
|--------------------------------------------------------------------------
| Eliminar documento
|--------------------------------------------------------------------------
*/

function abrirModalEliminar(id) {
    const doc = listadoDocumentos.find((item) => Number(item.di_id) === id);
    if (!doc || !modalEliminarDocumento) return;

    elementoConFocoAntesDelModal = document.activeElement;

    documentoEliminarId.value = id;
    descripcionModalEliminarDocumento.textContent = `¿Deseas eliminar el documento "${doc.di_nombre}"?`;

    limpiarMensajeEliminar();

    modalEliminarDocumento.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => btnConfirmarEliminarDocumento?.focus(), 0);
}

function cerrarModalEliminar(forzarCierre = false) {
    if (btnConfirmarEliminarDocumento?.disabled && !forzarCierre) return;
    if (!modalEliminarDocumento) return;

    modalEliminarDocumento.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEliminar();
    documentoEliminarId.value = '';

    if (
        elementoConFocoAntesDelModal instanceof HTMLElement
        && document.body.contains(elementoConFocoAntesDelModal)
    ) {
        elementoConFocoAntesDelModal.focus();
    }
}

async function ejecutarEliminacion() {
    const id = Number(documentoEliminarId.value);
    if (!id) return;

    limpiarMensajeEliminar();
    cambiarEstadoBotonEliminar(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=eliminar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ di_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar el documento.');
        }

        cerrarModalEliminar(true);
        await cargarListado();
    } catch (error) {
        console.error('Error al eliminar el documento:', error);
        mostrarMensajeEliminar(error.message || 'No se pudo eliminar el documento.');
    } finally {
        cambiarEstadoBotonEliminar(false);
    }
}

function mostrarMensajeEliminar(mensaje) {
    if (!mensajeEliminarDocumento) return;
    mensajeEliminarDocumento.textContent = mensaje;
    mensajeEliminarDocumento.hidden = false;
}

function limpiarMensajeEliminar() {
    if (!mensajeEliminarDocumento) return;
    mensajeEliminarDocumento.textContent = '';
    mensajeEliminarDocumento.hidden = true;
}

function cambiarEstadoBotonEliminar(procesando) {
    if (!btnConfirmarEliminarDocumento) return;
    btnConfirmarEliminarDocumento.disabled = procesando;
}
})();
