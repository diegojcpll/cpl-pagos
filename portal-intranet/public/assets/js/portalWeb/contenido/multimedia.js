'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let archivosMultimedia = [];
let archivosFiltradosMed = [];
let paginaActualMed = 1;
// Mismo valor por defecto que el resto de mantenimientos (categorias.js,
// comisiones.js, documentos.js). Antes partía en 24 para evitar cargar de
// golpe las miniaturas de los ~500 archivos reales, pero la causa real del
// problema era que las imágenes se descargaban todas sin loading="lazy" —
// ya corregido en crearFilaMed()/crearTarjetaMed(), así que no hace falta
// esta excepción y la página vuelve a iniciar en "todos" como todas las demás.
let registrosPorPaginaMed = 5;
let vistaActualMed = 'lista';
let etiquetaActivaMed = '';
const idsSeleccionadosMed = new Set();

let elementoConFocoAntesDelModal = null;
let idsAEliminarMed = [];

const PERMISOS_MULTIMEDIA = window.__PERMISOS_MULTIMEDIA || { view: true, delete: false };

const API_URL = `${window.basePath}/api/portalweb/contenido/multimedia`;
const ETI_API_URL = `${window.basePath}/api/portalweb/configuracion/etiquetas`;

/*
| med_ruta en BD es relativa a la raiz compartida del proyecto
| (assets/img/..., /uploads/multimedia/...), no a portal-intranet/ --
| igual que banners/comisiones/tramites/tickets, necesita MAIN_SITE_URL.
*/
function resolverUrlMed(ruta) {
    if (!ruta) return '';
    if (/^https?:\/\//i.test(ruta)) return ruta;
    // Rutas viejas guardadas con el prefijo /portal_cpl_1 (el sitio público también lo quita).
    const limpia = window.cplRutaMedia(String(ruta).replace(/^\/?portal_cpl_1\//, '/'));
    return `${window.__MAIN_SITE_URL || ''}/${limpia.replace(/^\/+/, '')}`;
}

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const medTotalBadge = document.getElementById('medTotalBadge');
const medTagChipsWrap = document.getElementById('medTagChipsWrap');
const medSearchInput = document.getElementById('medSearch');
const medFiltroTipoSelect = document.getElementById('medFiltroTipo');
const btnLimpiarFiltrosMed = document.getElementById('btnLimpiarFiltrosMed');

const medSelInfo = document.getElementById('medSelInfo');
const medBtnSelAll = document.getElementById('medBtnSelAll');
const medBtnEliminarSel = document.getElementById('medBtnEliminarSel');
const medBtnDeselAll = document.getElementById('medBtnDeselAll');

const medBtnVistaLista = document.getElementById('medBtnVistaLista');
const medBtnVistaTarjetas = document.getElementById('medBtnVistaTarjetas');

const medTotalTexto = document.getElementById('medTotalTexto');
const medResumen = document.getElementById('medResumen');

const medListaWrapper = document.getElementById('medListaWrapper');
const medGridWrapper = document.getElementById('medGridWrapper');
const medEmpty = document.getElementById('medEmpty');
const medLoading = document.getElementById('medLoading');

const medRegistrosPorPaginaSelect = document.getElementById('medRegistrosPorPagina');
const medRegistrosPorPaginaInferiorSelect = document.getElementById('medRegistrosPorPaginaInferior');
const medPaginacionSuperior = document.getElementById('medPaginacionSuperior');
const medPaginacionInferior = document.getElementById('medPaginacionInferior');

const modalDetalleMultimedia = document.getElementById('modalDetalleMultimedia');
const detalleMultimediaThumb = document.getElementById('detalleMultimediaThumb');
const detalleMultimediaTipo = document.getElementById('detalleMultimediaTipo');
const detalleMultimediaSize = document.getElementById('detalleMultimediaSize');
const detalleMultimediaFecha = document.getElementById('detalleMultimediaFecha');
const detalleMultimediaUsado = document.getElementById('detalleMultimediaUsado');
const detalleMultimediaTags = document.getElementById('detalleMultimediaTags');
const detalleMultimediaPubs = document.getElementById('detalleMultimediaPubs');
const detalleMultimediaUrl = document.getElementById('detalleMultimediaUrl');
const btnCopiarEnlaceDetalle = document.getElementById('btnCopiarEnlaceDetalle');

const modalEliminarMultimedia = document.getElementById('modalEliminarMultimedia');
const descripcionModalEliminarMultimedia = document.getElementById('descripcionModalEliminarMultimedia');
const mensajeEliminarMultimedia = document.getElementById('mensajeEliminarMultimedia');
const btnConfirmarEliminarMultimedia = document.getElementById('btnConfirmarEliminarMultimedia');
const textoBtnConfirmarEliminarMultimedia = document.getElementById('textoBtnConfirmarEliminarMultimedia');

/*
|--------------------------------------------------------------------------
| Iniciar
|--------------------------------------------------------------------------
*/

iniciarMultimedia();

async function iniciarMultimedia() {
    configurarEventosMed();
    await cargarMultimedia();
}

/*
|--------------------------------------------------------------------------
| Configurar eventos
|--------------------------------------------------------------------------
*/

function configurarEventosMed() {
    document.addEventListener('click', controlarClickPaginacionMed);
    document.addEventListener('click', controlarClickDocumentoMed);

    medSearchInput?.addEventListener('input', () => {
        paginaActualMed = 1;
        aplicarFiltrosMed();
    });

    medFiltroTipoSelect?.addEventListener('change', () => {
        paginaActualMed = 1;
        aplicarFiltrosMed();
    });

    btnLimpiarFiltrosMed?.addEventListener('click', limpiarFiltrosMed);

    medRegistrosPorPaginaSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaMed);
    medRegistrosPorPaginaInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaMed);

    medBtnVistaLista?.addEventListener('click', () => cambiarVistaMed('lista'));
    medBtnVistaTarjetas?.addEventListener('click', () => cambiarVistaMed('tarjetas'));

    medBtnSelAll?.addEventListener('click', seleccionarTodoMed);
    medBtnDeselAll?.addEventListener('click', deseleccionarTodoMed);
    medBtnEliminarSel?.addEventListener('click', prepararEliminacionSeleccionMed);

    document.getElementById('btnCerrarModalDetalleMultimedia')?.addEventListener('click', cerrarModalDetalleMed);
    document.getElementById('btnCerrarDetalleMultimedia')?.addEventListener('click', cerrarModalDetalleMed);
    modalDetalleMultimedia?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="detalle-multimedia"]')) {
            cerrarModalDetalleMed();
        }
    });
    btnCopiarEnlaceDetalle?.addEventListener('click', copiarEnlaceDetalleMed);

    document.getElementById('btnCerrarModalEliminarMultimedia')?.addEventListener('click', () => cerrarModalEliminarMed());
    document.getElementById('btnCancelarEliminarMultimedia')?.addEventListener('click', () => cerrarModalEliminarMed());
    modalEliminarMultimedia?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="eliminar-multimedia"]')) {
            cerrarModalEliminarMed();
        }
    });
    btnConfirmarEliminarMultimedia?.addEventListener('click', ejecutarEliminacionMed);

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') return;

        if (modalEliminarMultimedia && !modalEliminarMultimedia.hidden) {
            cerrarModalEliminarMed();
            return;
        }

        if (modalDetalleMultimedia && !modalDetalleMultimedia.hidden) {
            cerrarModalDetalleMed();
        }
    });

    window.addEventListener('resize', cerrarMenusMed);
}

/*
|--------------------------------------------------------------------------
| Consultar archivos y etiquetas
|--------------------------------------------------------------------------
*/

async function cargarMultimedia() {
    mostrarEstadoCargaMed();

    try {
        const [respuestaMed, respuestaEti] = await Promise.all([
            fetch(`${API_URL}?action=listar`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' }),
            fetch(`${ETI_API_URL}?action=listar`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        ]);

        const resultadoMed = await respuestaMed.json();

        if (!respuestaMed.ok || !resultadoMed.ok) {
            throw new Error(resultadoMed.msg || 'No se pudieron cargar los archivos.');
        }

        archivosMultimedia = Array.isArray(resultadoMed.data) ? resultadoMed.data : [];

        if (medTotalBadge) {
            const n = archivosMultimedia.length;
            medTotalBadge.textContent = n === 1 ? '1 archivo' : `${n} archivos`;
        }

        let etiquetas = [];
        try {
            const resultadoEti = await respuestaEti.json();
            if (resultadoEti.ok && Array.isArray(resultadoEti.data)) {
                etiquetas = resultadoEti.data.filter((eti) => eti.eti_estado == 1);
            }
        } catch {
            etiquetas = [];
        }

        renderizarChipsEtiquetasMed(etiquetas);
        aplicarFiltrosMed();
    } catch (error) {
        console.error('Error al cargar multimedia:', error);
        mostrarEstadoErrorMed(error.message || 'No se pudieron cargar los archivos.');
    }
}

function renderizarChipsEtiquetasMed(etiquetas) {
    if (!medTagChipsWrap) return;

    medTagChipsWrap.innerHTML = `
        <span class="med-tag-filter__label">Etiquetas:</span>
        <button type="button" class="med-tag-chip ${etiquetaActivaMed === '' ? 'is-active' : ''}" data-tag-filter="">Todas</button>
    ` + etiquetas.map((eti) => `
        <button type="button" class="med-tag-chip ${etiquetaActivaMed === eti.eti_nombre ? 'is-active' : ''}" data-tag-filter="${escaparHtml(eti.eti_nombre)}">
            ${escaparHtml(eti.eti_nombre)}
        </button>
    `).join('');
}

/*
|--------------------------------------------------------------------------
| Filtrar
|--------------------------------------------------------------------------
*/

function aplicarFiltrosMed() {
    cerrarMenusMed();

    const textoBusqueda = normalizarTexto(medSearchInput?.value ?? '');
    const tipoSeleccionado = String(medFiltroTipoSelect?.value ?? '');

    archivosFiltradosMed = archivosMultimedia.filter((archivo) => {
        const coincideBusqueda = textoBusqueda === '' || normalizarTexto(archivo.med_nombre).includes(textoBusqueda);
        const coincideTipo = tipoSeleccionado === '' || archivo.med_tipo === tipoSeleccionado;
        const coincideEtiqueta = etiquetaActivaMed === ''
            || (archivo.etiquetas || []).some((eti) => eti.eti_nombre === etiquetaActivaMed);

        return coincideBusqueda && coincideTipo && coincideEtiqueta;
    });

    const totalPaginas = obtenerTotalPaginasMed();
    if (paginaActualMed > totalPaginas) {
        paginaActualMed = Math.max(totalPaginas, 1);
    }

    renderizarPaginaMed();
}

function limpiarFiltrosMed() {
    if (medSearchInput) medSearchInput.value = '';
    if (medFiltroTipoSelect) medFiltroTipoSelect.value = '';
    etiquetaActivaMed = '';

    document.querySelectorAll('[data-tag-filter]').forEach((boton) => {
        boton.classList.toggle('is-active', (boton.dataset.tagFilter || '') === '');
    });

    paginaActualMed = 1;
    aplicarFiltrosMed();
}

function filtrarPorEtiquetaMed(nombre) {
    etiquetaActivaMed = nombre;
    paginaActualMed = 1;

    document.querySelectorAll('[data-tag-filter]').forEach((boton) => {
        boton.classList.toggle('is-active', boton.dataset.tagFilter === nombre);
    });

    aplicarFiltrosMed();
}

/*
|--------------------------------------------------------------------------
| Paginación (mismo motor reutilizado en categorias.js / comisiones.js)
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaMed(evento) {
    const valor = String(evento?.target?.value ?? medRegistrosPorPaginaSelect?.value ?? 'todos');

    registrosPorPaginaMed = valor === 'todos' ? 'todos' : Number(valor);

    if (medRegistrosPorPaginaSelect) medRegistrosPorPaginaSelect.value = valor;
    if (medRegistrosPorPaginaInferiorSelect) medRegistrosPorPaginaInferiorSelect.value = valor;

    paginaActualMed = 1;
    renderizarPaginaMed();
}

function renderizarPaginaMed() {
    const totalResultados = archivosFiltradosMed.length;
    const totalPaginas = obtenerTotalPaginasMed();

    if (paginaActualMed > totalPaginas) {
        paginaActualMed = Math.max(totalPaginas, 1);
    }

    let registrosPagina = archivosFiltradosMed;

    if (registrosPorPaginaMed !== 'todos') {
        const limite = Number(registrosPorPaginaMed);
        const inicio = (paginaActualMed - 1) * limite;
        registrosPagina = archivosFiltradosMed.slice(inicio, inicio + limite);
    }

    renderizarListaMed(registrosPagina);
    renderizarGridMed(registrosPagina);
    actualizarVaciosMed(registrosPagina.length);

    actualizarContadoresPaginadosMed(totalResultados, archivosMultimedia.length);
    renderizarPaginacionMed(totalPaginas);
    actualizarBarraSeleccionMed();
}

function obtenerTotalPaginasMed() {
    if (registrosPorPaginaMed === 'todos') return 1;

    const limite = Number(registrosPorPaginaMed);
    if (limite <= 0) return 1;

    return Math.max(1, Math.ceil(archivosFiltradosMed.length / limite));
}

function cambiarPaginaMed(pagina) {
    const totalPaginas = obtenerTotalPaginasMed();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualMed) return;

    paginaActualMed = pagina;
    renderizarPaginaMed();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionMed(totalPaginas) {
    const html = crearControlesPaginacionMed(totalPaginas);

    [medPaginacionSuperior, medPaginacionInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
    });
}

function crearControlesPaginacionMed(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesMed(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return `<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>`;
        }

        const activa = Number(pagina) === paginaActualMed;

        return `
            <button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}>
                ${pagina}
            </button>
        `;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualMed - 1}"
            aria-label="Página anterior" title="Página anterior" ${paginaActualMed <= 1 ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>
        ${botones}
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualMed + 1}"
            aria-label="Página siguiente" title="Página siguiente" ${paginaActualMed >= paginasDisponibles ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
    `;
}

function obtenerPaginasVisiblesMed(totalPaginas) {
    if (totalPaginas <= 5) {
        return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    }

    if (paginaActualMed <= 3) return [1, 2, 3, '...', totalPaginas];
    if (paginaActualMed >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];

    return [1, '...', paginaActualMed, '...', totalPaginas];
}

function controlarClickPaginacionMed(evento) {
    const boton = evento.target.closest('[data-pagination-page]');
    if (!boton || boton.disabled) return;

    cambiarPaginaMed(Number(boton.dataset.paginationPage));
}

/*
|--------------------------------------------------------------------------
| Renderizar vista lista / tarjetas
|--------------------------------------------------------------------------
*/

function cambiarVistaMed(vista) {
    vistaActualMed = vista;

    if (medListaWrapper) medListaWrapper.hidden = vista !== 'lista';
    if (medGridWrapper) medGridWrapper.hidden = vista !== 'tarjetas';

    medBtnVistaLista?.classList.toggle('is-active', vista === 'lista');
    medBtnVistaTarjetas?.classList.toggle('is-active', vista === 'tarjetas');
}

function actualizarVaciosMed(cantidadEnPagina) {
    const sinResultados = cantidadEnPagina === 0;

    if (medEmpty) medEmpty.hidden = !sinResultados;
    if (medListaWrapper) medListaWrapper.hidden = sinResultados || vistaActualMed !== 'lista';
    if (medGridWrapper) medGridWrapper.hidden = sinResultados || vistaActualMed !== 'tarjetas';
}

function renderizarListaMed(items) {
    if (!medListaWrapper) return;

    medListaWrapper.innerHTML = items.map((archivo) => crearFilaMed(archivo)).join('');
}

function crearFilaMed(archivo) {
    const seleccionada = idsSeleccionadosMed.has(Number(archivo.med_id));
    const puedeEliminar = PERMISOS_MULTIMEDIA.delete;

    const etiquetasHtml = (archivo.etiquetas || [])
        .map((eti) => `<span class="eti-tag-pill">${escaparHtml(eti.eti_nombre)}</span>`)
        .join('');

    const thumb = archivo.med_tipo === 'img'
        ? `<img src="${escaparHtml(resolverUrlMed(archivo.med_ruta))}" alt="${escaparHtml(archivo.med_nombre)}" loading="lazy" decoding="async" onerror="this.classList.add('is-broken')">
           <span class="med-thumb-fallback">${iconoSvgMed(archivo.med_tipo)}</span>`
        : iconoSvgMed(archivo.med_tipo);

    return `
        <div class="med-row ${seleccionada ? 'is-selected' : ''}" data-id="${archivo.med_id}">
            ${puedeEliminar ? `<input type="checkbox" class="med-row__chk" data-action="toggle-seleccion" data-id="${archivo.med_id}" ${seleccionada ? 'checked' : ''}>` : ''}

            <div class="med-row__thumb" data-action="ver" data-id="${archivo.med_id}">${thumb}</div>

            <div class="med-row__info" data-action="ver" data-id="${archivo.med_id}">
                <p class="med-row__name">${escaparHtml(archivo.med_nombre) || '—'}</p>
                <div class="med-row__meta">
                    <span class="med-row__date">${formatearFechaMed(archivo.med_created_at)}</span>
                    ${etiquetasHtml}
                </div>
            </div>

            <div class="med-row__size" data-action="ver" data-id="${archivo.med_id}">${formatearTamanioMed(archivo.med_tamanio)}</div>

            <span class="med-row__used">Usado en ${archivo.usado_en || 0}</span>

            <div class="med-row__menu">
                <button type="button" class="med-row__menu-btn" data-action="abrir-menu" data-id="${archivo.med_id}" aria-label="Más acciones">···</button>
                <div class="med-dropdown" data-menu-id="${archivo.med_id}">
                    <div class="med-dropdown__item" data-action="copiar-enlace" data-id="${archivo.med_id}">
                        <i class="fa-solid fa-link" aria-hidden="true"></i> Copiar enlace
                    </div>
                    ${puedeEliminar ? `
                    <div class="med-dropdown__sep"></div>
                    <div class="med-dropdown__item med-dropdown__item--danger" data-action="eliminar-uno" data-id="${archivo.med_id}">
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i> Eliminar
                    </div>` : ''}
                </div>
            </div>
        </div>
    `;
}

function renderizarGridMed(items) {
    if (!medGridWrapper) return;

    medGridWrapper.innerHTML = items.map((archivo) => crearTarjetaMed(archivo)).join('');
}

function crearTarjetaMed(archivo) {
    const seleccionada = idsSeleccionadosMed.has(Number(archivo.med_id));
    const puedeEliminar = PERMISOS_MULTIMEDIA.delete;

    const thumb = archivo.med_tipo === 'img'
        ? `<img src="${escaparHtml(resolverUrlMed(archivo.med_ruta))}" alt="${escaparHtml(archivo.med_nombre)}" loading="lazy" decoding="async" onerror="this.classList.add('is-broken')">
           <span class="med-thumb-fallback">${iconoSvgMed(archivo.med_tipo, true)}</span>`
        : iconoSvgMed(archivo.med_tipo, true);

    return `
        <div class="med-card ${seleccionada ? 'is-selected' : ''}" data-id="${archivo.med_id}">
            <div class="med-card__thumb">
                ${thumb}
                ${puedeEliminar ? `<input type="checkbox" class="med-card__chk" data-action="toggle-seleccion" data-id="${archivo.med_id}" ${seleccionada ? 'checked' : ''}>` : ''}
            </div>
            <div class="med-card__body" data-action="ver" data-id="${archivo.med_id}">
                <p class="med-card__name">${escaparHtml(archivo.med_nombre) || '—'}</p>
                <div class="med-card__foot">
                    <span class="med-card__size">${formatearTamanioMed(archivo.med_tamanio)}</span>
                    <span class="med-card__type">${escaparHtml(archivo.med_tipo)}</span>
                </div>
            </div>
        </div>
    `;
}

function iconoSvgMed(tipo, grande = false) {
    const tam = grande ? '40' : '20';
    if (tipo === 'img') return `<svg width="${tam}" height="${tam}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>`;
    if (tipo === 'vid') return `<svg width="${tam}" height="${tam}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M15 10l4.553-2.276A1 1 0 0121 8.723v6.554a1 1 0 01-1.447.894L15 14M3 8a2 2 0 012-2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8z"/></svg>`;
    if (tipo === 'aud') return `<svg width="${tam}" height="${tam}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3"/></svg>`;
    return `<svg width="${tam}" height="${tam}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>`;
}

function formatearTamanioMed(bytes) {
    if (!bytes) return '—';
    if (bytes > 1024 * 1024) return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    return Math.round(bytes / 1024) + ' KB';
}

function formatearFechaMed(iso) {
    if (!iso) return '—';
    const fecha = new Date(iso);
    return isNaN(fecha) ? '—' : fecha.toLocaleDateString('es-PE', { day: '2-digit', month: 'short', year: 'numeric' });
}

/*
|--------------------------------------------------------------------------
| Delegación de clics (fila/tarjeta, menú, paginación, chips)
|--------------------------------------------------------------------------
*/

function controlarClickDocumentoMed(evento) {
    const chip = evento.target.closest('[data-tag-filter]');
    if (chip) {
        filtrarPorEtiquetaMed(chip.dataset.tagFilter);
        return;
    }

    const elementoAccion = evento.target.closest('[data-action]');

    if (!elementoAccion) {
        if (!evento.target.closest('.med-row__menu')) cerrarMenusMed();
        return;
    }

    const accion = elementoAccion.dataset.action;
    const id = Number(elementoAccion.dataset.id);

    if (accion === 'toggle-seleccion') {
        evento.stopPropagation();
        alternarSeleccionMed(id, elementoAccion.checked);
        return;
    }

    if (accion === 'ver') {
        abrirModalDetalleMed(id);
        return;
    }

    if (accion === 'abrir-menu') {
        evento.stopPropagation();
        alternarMenuMed(id, elementoAccion);
        return;
    }

    if (accion === 'copiar-enlace') {
        cerrarMenusMed();
        copiarEnlaceFilaMed(id);
        return;
    }

    if (accion === 'eliminar-uno') {
        cerrarMenusMed();
        prepararEliminacionUnoMed(id);
    }
}

function alternarMenuMed(id, boton) {
    const menu = boton.nextElementSibling;
    const estabaAbierto = menu?.classList.contains('is-open');

    cerrarMenusMed();

    if (menu && !estabaAbierto) menu.classList.add('is-open');
}

function cerrarMenusMed() {
    document.querySelectorAll('.med-dropdown.is-open').forEach((menu) => menu.classList.remove('is-open'));
}

/*
|--------------------------------------------------------------------------
| Selección múltiple
|--------------------------------------------------------------------------
*/

function alternarSeleccionMed(id, marcado) {
    if (marcado) {
        idsSeleccionadosMed.add(id);
    } else {
        idsSeleccionadosMed.delete(id);
    }

    document.querySelectorAll(`[data-id="${id}"].med-row, [data-id="${id}"].med-card`)
        .forEach((elemento) => elemento.classList.toggle('is-selected', marcado));

    actualizarBarraSeleccionMed();
}

function seleccionarTodoMed() {
    archivosFiltradosMed.forEach((archivo) => idsSeleccionadosMed.add(Number(archivo.med_id)));
    renderizarPaginaMed();
}

function deseleccionarTodoMed() {
    idsSeleccionadosMed.clear();
    renderizarPaginaMed();
}

function actualizarBarraSeleccionMed() {
    const n = idsSeleccionadosMed.size;

    if (medSelInfo) {
        medSelInfo.hidden = n === 0;
        medSelInfo.textContent = `${n} sel.`;
    }
}

/*
|--------------------------------------------------------------------------
| Copiar enlace
|--------------------------------------------------------------------------
*/

function copiarEnlaceFilaMed(id) {
    const archivo = archivosMultimedia.find((item) => Number(item.med_id) === id);
    if (!archivo) return;

    navigator.clipboard?.writeText(resolverUrlMed(archivo.med_ruta)).catch(() => {});
}

function copiarEnlaceDetalleMed() {
    const url = detalleMultimediaUrl?.textContent || '';

    navigator.clipboard?.writeText(url).then(() => {
        if (!btnCopiarEnlaceDetalle) return;

        const original = btnCopiarEnlaceDetalle.innerHTML;
        btnCopiarEnlaceDetalle.innerHTML = '<i class="fa-solid fa-check" aria-hidden="true"></i>';

        window.setTimeout(() => {
            btnCopiarEnlaceDetalle.innerHTML = original;
        }, 1500);
    }).catch(() => {});
}

/*
|--------------------------------------------------------------------------
| Modal de detalle (solo lectura)
|--------------------------------------------------------------------------
*/

function abrirModalDetalleMed(id) {
    const archivo = archivosMultimedia.find((item) => Number(item.med_id) === id);
    if (!archivo || !modalDetalleMultimedia) return;

    elementoConFocoAntesDelModal = document.activeElement;

    const tituloModal = document.getElementById('tituloModalDetalleMultimedia');
    if (tituloModal) tituloModal.textContent = archivo.med_nombre || 'Archivo';

    const tipos = { img: 'Imagen', vid: 'Video', doc: 'Documento', aud: 'Audio' };
    if (detalleMultimediaTipo) detalleMultimediaTipo.textContent = tipos[archivo.med_tipo] || archivo.med_tipo;
    if (detalleMultimediaSize) detalleMultimediaSize.textContent = formatearTamanioMed(archivo.med_tamanio);
    if (detalleMultimediaFecha) detalleMultimediaFecha.textContent = formatearFechaMed(archivo.med_created_at);
    if (detalleMultimediaUsado) detalleMultimediaUsado.textContent = `${archivo.usado_en || 0} publicación(es)`;
    if (detalleMultimediaUrl) detalleMultimediaUrl.textContent = resolverUrlMed(archivo.med_ruta);

    if (detalleMultimediaTags) {
        detalleMultimediaTags.innerHTML = (archivo.etiquetas || [])
            .map((eti) => `<span class="eti-tag-pill">${escaparHtml(eti.eti_nombre)}</span>`)
            .join('') || '<span class="med-detail-empty">Sin etiquetas</span>';
    }

    if (detalleMultimediaPubs) {
        detalleMultimediaPubs.innerHTML = (archivo.publicaciones || [])
            .map((pub) => `<a href="${escaparHtml(window.basePath)}/publicaciones/nueva?id=${Number(pub.pub_id)}">${escaparHtml(pub.pub_titulo)}</a>`)
            .join('') || '<span class="med-detail-empty">Sin publicaciones</span>';
    }

    if (detalleMultimediaThumb) {
        detalleMultimediaThumb.innerHTML = archivo.med_tipo === 'img'
            ? `<img src="${escaparHtml(resolverUrlMed(archivo.med_ruta))}" alt="${escaparHtml(archivo.med_nombre)}" onerror="this.classList.add('is-broken')">
               <span class="med-thumb-fallback">${iconoSvgMed(archivo.med_tipo, true)}</span>`
            : iconoSvgMed(archivo.med_tipo, true);
    }

    modalDetalleMultimedia.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => document.getElementById('btnCerrarModalDetalleMultimedia')?.focus(), 0);
}

function cerrarModalDetalleMed() {
    if (!modalDetalleMultimedia) return;

    modalDetalleMultimedia.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (elementoConFocoAntesDelModal instanceof HTMLElement && document.body.contains(elementoConFocoAntesDelModal)) {
        elementoConFocoAntesDelModal.focus();
    }

    elementoConFocoAntesDelModal = null;
}

/*
|--------------------------------------------------------------------------
| Eliminar (uno o varios)
|--------------------------------------------------------------------------
*/

function prepararEliminacionUnoMed(id) {
    if (!PERMISOS_MULTIMEDIA.delete) return;

    idsAEliminarMed = [id];
    abrirModalEliminarMed('¿Deseas eliminar este archivo permanentemente?');
}

function prepararEliminacionSeleccionMed() {
    if (!PERMISOS_MULTIMEDIA.delete) return;

    const ids = Array.from(idsSeleccionadosMed);
    if (!ids.length) return;

    idsAEliminarMed = ids;

    abrirModalEliminarMed(
        ids.length === 1
            ? '¿Deseas eliminar el archivo seleccionado permanentemente?'
            : `¿Deseas eliminar los ${ids.length} archivos seleccionados permanentemente?`
    );
}

function abrirModalEliminarMed(mensaje) {
    if (!modalEliminarMultimedia) return;

    elementoConFocoAntesDelModal = document.activeElement;

    if (descripcionModalEliminarMultimedia) descripcionModalEliminarMultimedia.textContent = mensaje;

    limpiarMensajeEliminarMed();

    modalEliminarMultimedia.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => btnConfirmarEliminarMultimedia?.focus(), 0);
}

function cerrarModalEliminarMed(forzarCierre = false) {
    if (btnConfirmarEliminarMultimedia?.disabled && !forzarCierre) return;
    if (!modalEliminarMultimedia) return;

    modalEliminarMultimedia.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEliminarMed();
    idsAEliminarMed = [];

    if (elementoConFocoAntesDelModal instanceof HTMLElement && document.body.contains(elementoConFocoAntesDelModal)) {
        elementoConFocoAntesDelModal.focus();
    }

    elementoConFocoAntesDelModal = null;
}

async function ejecutarEliminacionMed() {
    if (!idsAEliminarMed.length) return;

    limpiarMensajeEliminarMed();
    cambiarEstadoBotonEliminarMed(true);

    try {
        const esMultiple = idsAEliminarMed.length > 1;

        const respuesta = await fetch(`${API_URL}?action=${esMultiple ? 'eliminar_multiple' : 'eliminar'}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(esMultiple ? { ids: idsAEliminarMed } : { med_id: idsAEliminarMed[0] })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar el archivo.');
        }

        idsAEliminarMed.forEach((id) => idsSeleccionadosMed.delete(id));

        cerrarModalEliminarMed(true);
        await cargarMultimedia();
    } catch (error) {
        console.error('Error al eliminar multimedia:', error);
        mostrarMensajeEliminarMed(error.message || 'No se pudo eliminar el archivo.');
    } finally {
        cambiarEstadoBotonEliminarMed(false);
    }
}

function mostrarMensajeEliminarMed(mensaje) {
    if (!mensajeEliminarMultimedia) return;
    mensajeEliminarMultimedia.textContent = mensaje;
    mensajeEliminarMultimedia.hidden = false;
}

function limpiarMensajeEliminarMed() {
    if (!mensajeEliminarMultimedia) return;
    mensajeEliminarMultimedia.textContent = '';
    mensajeEliminarMultimedia.hidden = true;
}

function cambiarEstadoBotonEliminarMed(procesando) {
    if (!btnConfirmarEliminarMultimedia) return;

    btnConfirmarEliminarMultimedia.disabled = procesando;

    if (textoBtnConfirmarEliminarMultimedia) {
        textoBtnConfirmarEliminarMultimedia.textContent = procesando ? 'Eliminando...' : 'Eliminar';
    }
}

/*
|--------------------------------------------------------------------------
| Estados visuales
|--------------------------------------------------------------------------
*/

function mostrarEstadoCargaMed() {
    if (medLoading) medLoading.hidden = false;
    if (medListaWrapper) medListaWrapper.innerHTML = '';
    if (medGridWrapper) medGridWrapper.innerHTML = '';
    if (medEmpty) medEmpty.hidden = true;

    if (medTotalTexto) medTotalTexto.textContent = 'Consultando archivos...';
    if (medResumen) medResumen.textContent = 'Cargando registros...';
}

function mostrarEstadoErrorMed(mensaje) {
    if (medLoading) medLoading.hidden = true;

    if (medListaWrapper) {
        medListaWrapper.innerHTML = `
            <div class="maintenance-table-empty">
                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                <span>${escaparHtml(mensaje)}</span>
            </div>
        `;
    }

    if (medTotalTexto) medTotalTexto.textContent = 'No se pudieron consultar los archivos.';
    if (medResumen) medResumen.textContent = 'No hay información disponible.';
}

function actualizarContadoresPaginadosMed(cantidadFiltrada, cantidadTotal) {
    if (medLoading) medLoading.hidden = true;

    if (medTotalTexto) {
        medTotalTexto.textContent = cantidadFiltrada === 1
            ? 'Se encontró 1 archivo.'
            : `Se encontraron ${cantidadFiltrada} archivos.`;
    }

    if (!medResumen) return;

    if (cantidadFiltrada === 0) {
        medResumen.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaMed === 'todos') {
        medResumen.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaMed);
    const inicio = (paginaActualMed - 1) * limite + 1;
    const fin = Math.min(paginaActualMed * limite, cantidadFiltrada);

    medResumen.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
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
