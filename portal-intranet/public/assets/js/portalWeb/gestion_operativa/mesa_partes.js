'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let listadoMesa = [];
let filtradosMesa = [];
let paginaActualMesa = 1;
let registrosPorPaginaMesa = 5;
let tipoActivoMesa = '';

let elementoConFocoAntesDelModal = null;
let idAEliminarMesa = null;
let idAGestionarMesa = null;

const API_URL = `${window.basePath}/api/portalweb/gestionoperativa/mesa_partes`;

const PERMISOS_MESA = window.__PERMISOS_MESA_PARTES || {
    view: true, review: false, accept: false, observe: false, reject: false, derive: false, delete: false
};

const MESA_ESTADO_BADGE = {
    Aceptado: 'status-badge--active',
    Derivado: 'status-badge--active',
    Registrado: 'status-badge--info',
    'En revisión': 'status-badge--neutral',
    Observado: 'status-badge--info',
    Rechazado: 'status-badge--inactive',
    Cerrado: 'status-badge--inactive',
};

const MESA_ACCION_TEXTOS = {
    revisar: { titulo: 'Poner en revisión', descripcion: 'La solicitud pasará al estado En revisión y se notificará al solicitante por correo.', boton: 'Poner en revisión' },
    aceptar: { titulo: 'Aceptar solicitud', descripcion: 'La solicitud pasará al estado Aceptado.', boton: 'Aceptar' },
    observar: { titulo: 'Observar solicitud', descripcion: 'La solicitud pasará al estado Observado.', boton: 'Guardar observación' },
    rechazar: { titulo: 'Rechazar solicitud', descripcion: 'La solicitud pasará al estado Rechazado.', boton: 'Rechazar' },
    derivar: { titulo: 'Derivar solicitud', descripcion: 'La solicitud pasará al estado Derivado.', boton: 'Derivar' },
};

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const mesaSearchInput = document.getElementById('mesaSearch');
const mesaFiltroTipoSelect = document.getElementById('mesaFiltroTipo');
const btnLimpiarFiltrosMesa = document.getElementById('btnLimpiarFiltrosMesa');

const totalMesaPartes = document.getElementById('totalMesaPartes');
const resumenMesaPartes = document.getElementById('resumenMesaPartes');
const tablaMesaPartesBody = document.getElementById('tablaMesaPartesBody');

const registrosPorPaginaMesaSelect = document.getElementById('registrosPorPaginaMesaPartes');
const registrosPorPaginaMesaInferiorSelect = document.getElementById('registrosPorPaginaMesaPartesInferior');
const paginacionMesaSuperior = document.getElementById('paginacionMesaPartesSuperior');
const paginacionMesaInferior = document.getElementById('paginacionMesaPartesInferior');

const statTotal = document.getElementById('mesaStatTotal');
const statNaturales = document.getElementById('mesaStatNaturales');
const statJuridicas = document.getElementById('mesaStatJuridicas');

const modalVerMesa = document.getElementById('modalVerMesaParte');
const modalGestionarMesa = document.getElementById('modalGestionarMesaParte');
const modalEliminarMesa = document.getElementById('modalEliminarMesaParte');

/*
|--------------------------------------------------------------------------
| Iniciar
|--------------------------------------------------------------------------
*/

iniciarMesaPartes();

async function iniciarMesaPartes() {
    configurarEventosMesa();
    await cargarMesaPartes();
}

/*
|--------------------------------------------------------------------------
| Configurar eventos
|--------------------------------------------------------------------------
*/

function configurarEventosMesa() {
    document.addEventListener('click', controlarClickPaginacionMesa);
    document.addEventListener('click', controlarClickDocumentoMesa);

    mesaSearchInput?.addEventListener('input', () => {
        paginaActualMesa = 1;
        aplicarFiltrosMesa();
    });

    mesaFiltroTipoSelect?.addEventListener('change', () => {
        filtrarPorTipoMesa(mesaFiltroTipoSelect.value);
    });

    btnLimpiarFiltrosMesa?.addEventListener('click', limpiarFiltrosMesa);

    registrosPorPaginaMesaSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaMesa);
    registrosPorPaginaMesaInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaMesa);

    document.querySelectorAll('.mesa-stat-card').forEach((card) => {
        card.addEventListener('click', () => filtrarPorTipoMesa(card.dataset.tipo || ''));
    });

    document.getElementById('btnCerrarModalVerMesaParte')?.addEventListener('click', cerrarModalVerMesa);
    document.getElementById('btnCerrarVerMesaParte')?.addEventListener('click', cerrarModalVerMesa);
    modalVerMesa?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="ver-mesa-parte"]')) cerrarModalVerMesa();
    });

    document.getElementById('btnCerrarModalGestionarMesaParte')?.addEventListener('click', () => cerrarModalGestionarMesa());
    document.getElementById('btnCancelarGestionarMesaParte')?.addEventListener('click', () => cerrarModalGestionarMesa());
    modalGestionarMesa?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="gestionar-mesa-parte"]')) cerrarModalGestionarMesa();
    });
    document.getElementById('btnConfirmarGestionarMesaParte')?.addEventListener('click', ejecutarGestionMesa);

    document.getElementById('btnCerrarModalEliminarMesaParte')?.addEventListener('click', () => cerrarModalEliminarMesa());
    document.getElementById('btnCancelarEliminarMesaParte')?.addEventListener('click', () => cerrarModalEliminarMesa());
    modalEliminarMesa?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="eliminar-mesa-parte"]')) cerrarModalEliminarMesa();
    });
    document.getElementById('btnConfirmarEliminarMesaParte')?.addEventListener('click', ejecutarEliminacionMesa);

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') return;
        if (modalEliminarMesa && !modalEliminarMesa.hidden) { cerrarModalEliminarMesa(); return; }
        if (modalGestionarMesa && !modalGestionarMesa.hidden) { cerrarModalGestionarMesa(); return; }
        if (modalVerMesa && !modalVerMesa.hidden) cerrarModalVerMesa();
    });
}

/*
|--------------------------------------------------------------------------
| Consultar solicitudes
|--------------------------------------------------------------------------
*/

async function cargarMesaPartes() {
    mostrarEstadoCargaMesa();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar`, {
            headers: { Accept: 'application/json' }, credentials: 'same-origin'
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar las solicitudes.');
        }

        listadoMesa = Array.isArray(resultado.data) ? resultado.data : [];

        const stats = resultado.stats || {};
        if (statTotal) statTotal.textContent = stats.total ?? listadoMesa.length;
        if (statNaturales) statNaturales.textContent = stats.naturales ?? 0;
        if (statJuridicas) statJuridicas.textContent = stats.juridicas ?? 0;

        aplicarFiltrosMesa();
    } catch (error) {
        console.error('Error al cargar mesa de partes:', error);
        mostrarEstadoErrorMesa(error.message || 'No se pudieron cargar las solicitudes.');
    }
}

/*
|--------------------------------------------------------------------------
| Filtrar
|--------------------------------------------------------------------------
*/

function aplicarFiltrosMesa() {
    const textoBusqueda = normalizarTexto(mesaSearchInput?.value ?? '');

    filtradosMesa = listadoMesa.filter((item) => {
        const coincideTipo = tipoActivoMesa === '' || item.tipo_persona === tipoActivoMesa;

        const coincideBusqueda = textoBusqueda === '' || normalizarTexto([
            item.id, item.solicitante, item.tipo_persona, item.correo, item.asunto, item.mensaje, item.estado,
        ].join(' ')).includes(textoBusqueda);

        return coincideTipo && coincideBusqueda;
    });

    const totalPaginas = obtenerTotalPaginasMesa();
    if (paginaActualMesa > totalPaginas) paginaActualMesa = Math.max(totalPaginas, 1);

    renderizarPaginaMesa();
}

function filtrarPorTipoMesa(tipo) {
    tipoActivoMesa = tipo;
    paginaActualMesa = 1;

    document.querySelectorAll('.mesa-stat-card').forEach((card) => {
        card.classList.toggle('is-active', (card.dataset.tipo || '') === tipo);
    });

    if (mesaFiltroTipoSelect && mesaFiltroTipoSelect.value !== tipo) {
        mesaFiltroTipoSelect.value = tipo;
    }

    aplicarFiltrosMesa();
}

function limpiarFiltrosMesa() {
    if (mesaSearchInput) mesaSearchInput.value = '';

    filtrarPorTipoMesa('');
}

/*
|--------------------------------------------------------------------------
| Paginación (mismo motor reutilizado en categorias.js / publicaciones.js)
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaMesa(evento) {
    const valor = String(evento?.target?.value ?? registrosPorPaginaMesaSelect?.value ?? 'todos');

    registrosPorPaginaMesa = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaMesaSelect) registrosPorPaginaMesaSelect.value = valor;
    if (registrosPorPaginaMesaInferiorSelect) registrosPorPaginaMesaInferiorSelect.value = valor;

    paginaActualMesa = 1;
    renderizarPaginaMesa();
}

function renderizarPaginaMesa() {
    const totalResultados = filtradosMesa.length;
    const totalPaginas = obtenerTotalPaginasMesa();

    if (paginaActualMesa > totalPaginas) paginaActualMesa = Math.max(totalPaginas, 1);

    let registrosPagina = filtradosMesa;
    if (registrosPorPaginaMesa !== 'todos') {
        const limite = Number(registrosPorPaginaMesa);
        const inicio = (paginaActualMesa - 1) * limite;
        registrosPagina = filtradosMesa.slice(inicio, inicio + limite);
    }

    renderizarTablaMesa(registrosPagina);
    actualizarContadoresPaginadosMesa(totalResultados, listadoMesa.length);
    renderizarPaginacionMesa(totalPaginas);
}

function obtenerTotalPaginasMesa() {
    if (registrosPorPaginaMesa === 'todos') return 1;
    const limite = Number(registrosPorPaginaMesa);
    if (limite <= 0) return 1;
    return Math.max(1, Math.ceil(filtradosMesa.length / limite));
}

function cambiarPaginaMesa(pagina) {
    const totalPaginas = obtenerTotalPaginasMesa();
    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualMesa) return;

    paginaActualMesa = pagina;
    renderizarPaginaMesa();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionMesa(totalPaginas) {
    const html = crearControlesPaginacionMesa(totalPaginas);
    [paginacionMesaSuperior, paginacionMesaInferior].forEach((contenedor) => {
        if (contenedor) contenedor.innerHTML = html;
    });
}

function crearControlesPaginacionMesa(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesMesa(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return `<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>`;
        }
        const activa = Number(pagina) === paginaActualMesa;
        return `
            <button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}>
                ${pagina}
            </button>
        `;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualMesa - 1}"
            aria-label="Página anterior" title="Página anterior" ${paginaActualMesa <= 1 ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>
        ${botones}
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualMesa + 1}"
            aria-label="Página siguiente" title="Página siguiente" ${paginaActualMesa >= paginasDisponibles ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
    `;
}

function obtenerPaginasVisiblesMesa(totalPaginas) {
    if (totalPaginas <= 5) return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    if (paginaActualMesa <= 3) return [1, 2, 3, '...', totalPaginas];
    if (paginaActualMesa >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    return [1, '...', paginaActualMesa, '...', totalPaginas];
}

function controlarClickPaginacionMesa(evento) {
    const boton = evento.target.closest('[data-pagination-page]');
    if (!boton || boton.disabled) return;
    cambiarPaginaMesa(Number(boton.dataset.paginationPage));
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function renderizarTablaMesa(registros) {
    if (!tablaMesaPartesBody) return;

    if (registros.length === 0) {
        tablaMesaPartesBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>Sin solicitudes que coincidan con los filtros.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaMesaPartesBody.innerHTML = registros.map((item) => crearFilaMesa(item)).join('');
}

function crearFilaMesa(item) {
    const estado = item.estado || 'Registrado';
    const badge = MESA_ESTADO_BADGE[estado] || 'status-badge--info';
    const fechaLimite = formatearFechaMesa(item.fecha_limite);

    const acciones = [
        `<button type="button" class="row-actions-button" data-action="ver" data-id="${item.id}" title="Ver detalle" aria-label="Ver detalle de la solicitud ${item.id}"><i class="fa-regular fa-eye" aria-hidden="true"></i></button>`,
        `<button type="button" class="row-actions-button" data-action="descargar_zip" data-id="${item.id}" title="Descargar todo (ZIP)" aria-label="Descargar todos los archivos de la solicitud ${item.id} en ZIP"><i class="fa-solid fa-file-zipper" aria-hidden="true"></i></button>`,
    ];

    if (PERMISOS_MESA.review) {
        acciones.push(`<button type="button" class="row-actions-button" data-action="revisar" data-id="${item.id}" title="Poner en revisión" aria-label="Poner en revisión la solicitud ${item.id}"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></button>`);
    }
    if (PERMISOS_MESA.accept) {
        acciones.push(`<button type="button" class="row-actions-button row-actions-button--activate" data-action="aceptar" data-id="${item.id}" title="Aceptar" aria-label="Aceptar solicitud ${item.id}"><i class="fa-solid fa-check" aria-hidden="true"></i></button>`);
    }
    if (PERMISOS_MESA.observe) {
        acciones.push(`<button type="button" class="row-actions-button" data-action="observar" data-id="${item.id}" title="Observar" aria-label="Observar solicitud ${item.id}"><i class="fa-solid fa-comment-dots" aria-hidden="true"></i></button>`);
    }
    if (PERMISOS_MESA.reject) {
        acciones.push(`<button type="button" class="row-actions-button row-actions-button--deactivate" data-action="rechazar" data-id="${item.id}" title="Rechazar" aria-label="Rechazar solicitud ${item.id}"><i class="fa-solid fa-ban" aria-hidden="true"></i></button>`);
    }
    if (PERMISOS_MESA.derive) {
        acciones.push(`<button type="button" class="row-actions-button" data-action="derivar" data-id="${item.id}" title="Derivar" aria-label="Derivar solicitud ${item.id}"><i class="fa-solid fa-share" aria-hidden="true"></i></button>`);
    }
    if (PERMISOS_MESA.delete) {
        acciones.push(`<button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${item.id}" title="Eliminar" aria-label="Eliminar solicitud ${item.id}"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>`);
    }

    return `
        <tr data-id="${item.id}">
            <td>${item.id}</td>
            <td>
                <div class="mesa-user-cell">
                    <strong>${escaparHtml(item.solicitante || 'Sin nombre')}</strong>
                    <span>${escaparHtml(item.correo || 'Sin correo')}</span>
                </div>
            </td>
            <td><span class="status-badge status-badge--info">${escaparHtml(item.tipo_persona || 'No definido')}</span></td>
            <td>${escaparHtml(item.asunto) || '—'}</td>
            <td><span class="status-badge ${badge}">${escaparHtml(estado)}</span></td>
            <td>
                <div class="mesa-fecha-cell">
                    <strong>${fechaLimite}</strong>
                    <span>10 días hábiles</span>
                </div>
            </td>
            <td>
                <div class="row-actions row-actions--inline">${acciones.join('')}</div>
            </td>
        </tr>
    `;
}

function formatearFechaMesa(iso) {
    if (!iso) return '—';
    const fecha = new Date(iso);
    // Formato numérico dd/mm/aaaa (antes 'short' con nombre de mes, ej.
    // "27 ago. 2026" — no cabía en una línea dentro de la columna Fecha
    // (10% de ancho) y forzaba el wrap a 2 líneas, agrandando toda la
    // fila de 39px a 52px. Mismo ajuste replicado en tickets.js,
    // tramites.js y publicaciones.js — bug compartido por las 4 tablas.
    return isNaN(fecha) ? '—' : fecha.toLocaleDateString('es-PE', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

/*
|--------------------------------------------------------------------------
| Delegación de clics (fila, paginación, tarjetas de indicadores)
|--------------------------------------------------------------------------
*/

function controlarClickDocumentoMesa(evento) {
    const elementoAccion = evento.target.closest('[data-action]');
    if (!elementoAccion) return;

    const accion = elementoAccion.dataset.action;
    const id = Number(elementoAccion.dataset.id);

    if (accion === 'ver') {
        abrirModalVerMesa(id);
        return;
    }
    if (accion === 'descargar_zip') {
        window.open(`${API_URL}_zip?id=${id}`, '_blank');
        return;
    }
    if (['revisar', 'aceptar', 'observar', 'rechazar', 'derivar'].includes(accion)) {
        abrirModalGestionarMesa(accion, id);
        return;
    }
    if (accion === 'eliminar') {
        abrirModalEliminarMesa(id);
    }
}

/*
|--------------------------------------------------------------------------
| Modal "Ver detalle" (solo lectura)
|--------------------------------------------------------------------------
*/

function abrirModalVerMesa(id) {
    const item = listadoMesa.find((row) => Number(row.id) === id);
    if (!item || !modalVerMesa) return;

    elementoConFocoAntesDelModal = document.activeElement;

    const set = (elId, valor) => {
        const el = document.getElementById(elId);
        if (el) el.textContent = valor || '—';
    };

    set('verMesaId', item.id);
    set('verMesaTipoPersona', item.tipo_persona);
    set('verMesaSolicitante', item.solicitante);
    const documento = [item.tipo_documento, item.numero_documento].filter(Boolean).join(' - ');
    set('verMesaDocumento', documento);
    set('verMesaCorreo', item.correo);
    set('verMesaTelefono', item.telefono);
    set('verMesaDireccion', item.direccion);
    set('verMesaAsunto', item.asunto);
    set('verMesaEstado', item.estado);
    set('verMesaFechaLimite', formatearFechaMesa(item.fecha_limite));
    set('verMesaObservacion', item.observacion);
    set('verMesaMensaje', item.mensaje || 'Sin mensaje.');

    const pdfContent = document.getElementById('verMesaPdfContent');
    const pdfs = Array.isArray(item.pdfs) ? item.pdfs : [];

    if (pdfContent) {
        pdfContent.innerHTML = pdfs.length > 0
            ? pdfs.map((pdf, index) => `
                <div class="mesa-pdf-card">
                    <div class="mesa-pdf-card__info">
                        <div class="mesa-pdf-card__icon"><i class="fa-regular fa-file-pdf" aria-hidden="true"></i></div>
                        <div>
                            <strong>${escaparHtml(pdf.nombre || `Documento PDF ${index + 1}`)}</strong>
                            <span>${escaparHtml(pdf.ruta || 'Archivo adjunto')}</span>
                        </div>
                    </div>
                    <div class="mesa-pdf-card__actions">
                        <a href="${escaparHtml(pdf.url)}" target="_blank" rel="noopener" class="maintenance-secondary-button">
                            <i class="fa-regular fa-eye" aria-hidden="true"></i> Ver
                        </a>
                    </div>
                </div>
                <iframe class="mesa-pdf-preview" src="${escaparHtml(pdf.url)}" title="Vista previa de ${escaparHtml(pdf.nombre || 'documento PDF')}"></iframe>
            `).join('')
            : '<p class="mesa-detail-label">No hay archivos PDF adjuntos.</p>';
    }

    modalVerMesa.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => document.getElementById('btnCerrarModalVerMesaParte')?.focus(), 0);
}

function cerrarModalVerMesa() {
    if (!modalVerMesa) return;

    modalVerMesa.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (elementoConFocoAntesDelModal instanceof HTMLElement && document.body.contains(elementoConFocoAntesDelModal)) {
        elementoConFocoAntesDelModal.focus();
    }
    elementoConFocoAntesDelModal = null;
}

/*
|--------------------------------------------------------------------------
| Modal "Gestionar" (aceptar/observar/rechazar/derivar, unificados)
|--------------------------------------------------------------------------
*/

function abrirModalGestionarMesa(accion, id) {
    if (!modalGestionarMesa) return;

    elementoConFocoAntesDelModal = document.activeElement;

    idAGestionarMesa = { accion, id };

    const textos = MESA_ACCION_TEXTOS[accion] || { titulo: 'Gestionar solicitud', descripcion: '', boton: 'Confirmar' };

    document.getElementById('tituloModalGestionarMesaParte').textContent = textos.titulo;
    document.getElementById('descripcionModalGestionarMesaParte').textContent = textos.descripcion;
    document.getElementById('textoBtnConfirmarGestionarMesaParte').textContent = textos.boton;

    const campoObservacion = document.getElementById('gestionarMesaObservacion');
    if (campoObservacion) campoObservacion.value = '';

    const campoAreaDestino = document.getElementById('campoAreaDestinoMesa');
    if (campoAreaDestino) campoAreaDestino.hidden = accion !== 'derivar';

    limpiarMensajeGestionarMesa();

    modalGestionarMesa.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => campoObservacion?.focus(), 0);
}

function cerrarModalGestionarMesa(forzarCierre = false) {
    const boton = document.getElementById('btnConfirmarGestionarMesaParte');
    if (boton?.disabled && !forzarCierre) return;
    if (!modalGestionarMesa) return;

    modalGestionarMesa.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeGestionarMesa();
    idAGestionarMesa = null;

    if (elementoConFocoAntesDelModal instanceof HTMLElement && document.body.contains(elementoConFocoAntesDelModal)) {
        elementoConFocoAntesDelModal.focus();
    }
    elementoConFocoAntesDelModal = null;
}

async function ejecutarGestionMesa() {
    if (!idAGestionarMesa) return;

    const observacion = document.getElementById('gestionarMesaObservacion')?.value.trim() ?? '';
    const areaDestino = document.getElementById('gestionarMesaAreaDestino')?.value ?? '';

    limpiarMensajeGestionarMesa();
    cambiarEstadoBotonGestionarMesa(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=gestionar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({
                mesa_parte_id: idAGestionarMesa.id,
                accion: idAGestionarMesa.accion,
                observacion,
                area_destino: areaDestino,
            })
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo actualizar la solicitud.');
        }

        cerrarModalGestionarMesa(true);
        await cargarMesaPartes();
    } catch (error) {
        console.error('Error al gestionar la solicitud:', error);
        mostrarMensajeGestionarMesa(error.message || 'No se pudo actualizar la solicitud.');
    } finally {
        cambiarEstadoBotonGestionarMesa(false);
    }
}

function mostrarMensajeGestionarMesa(mensaje) {
    const el = document.getElementById('mensajeGestionarMesaParte');
    if (!el) return;
    el.textContent = mensaje;
    el.hidden = false;
}

function limpiarMensajeGestionarMesa() {
    const el = document.getElementById('mensajeGestionarMesaParte');
    if (!el) return;
    el.textContent = '';
    el.hidden = true;
}

function cambiarEstadoBotonGestionarMesa(procesando) {
    const boton = document.getElementById('btnConfirmarGestionarMesaParte');
    if (!boton) return;
    boton.disabled = procesando;
}

/*
|--------------------------------------------------------------------------
| Modal "Eliminar"
|--------------------------------------------------------------------------
*/

function abrirModalEliminarMesa(id) {
    if (!modalEliminarMesa) return;

    const item = listadoMesa.find((row) => Number(row.id) === id);

    elementoConFocoAntesDelModal = document.activeElement;
    idAEliminarMesa = id;

    const descripcion = document.getElementById('descripcionModalEliminarMesaParte');
    if (descripcion) {
        descripcion.textContent = item
            ? `¿Deseas eliminar permanentemente la solicitud "${item.asunto || 'sin asunto'}" (ID: ${id})?`
            : `¿Deseas eliminar permanentemente la solicitud ID: ${id}?`;
    }

    limpiarMensajeEliminarMesa();

    modalEliminarMesa.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => document.getElementById('btnConfirmarEliminarMesaParte')?.focus(), 0);
}

function cerrarModalEliminarMesa(forzarCierre = false) {
    const boton = document.getElementById('btnConfirmarEliminarMesaParte');
    if (boton?.disabled && !forzarCierre) return;
    if (!modalEliminarMesa) return;

    modalEliminarMesa.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEliminarMesa();
    idAEliminarMesa = null;

    if (elementoConFocoAntesDelModal instanceof HTMLElement && document.body.contains(elementoConFocoAntesDelModal)) {
        elementoConFocoAntesDelModal.focus();
    }
    elementoConFocoAntesDelModal = null;
}

async function ejecutarEliminacionMesa() {
    if (!idAEliminarMesa) return;

    limpiarMensajeEliminarMesa();
    cambiarEstadoBotonEliminarMesa(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=eliminar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ mesa_parte_id: idAEliminarMesa })
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar la solicitud.');
        }

        cerrarModalEliminarMesa(true);
        await cargarMesaPartes();
    } catch (error) {
        console.error('Error al eliminar la solicitud:', error);
        mostrarMensajeEliminarMesa(error.message || 'No se pudo eliminar la solicitud.');
    } finally {
        cambiarEstadoBotonEliminarMesa(false);
    }
}

function mostrarMensajeEliminarMesa(mensaje) {
    const el = document.getElementById('mensajeEliminarMesaParte');
    if (!el) return;
    el.textContent = mensaje;
    el.hidden = false;
}

function limpiarMensajeEliminarMesa() {
    const el = document.getElementById('mensajeEliminarMesaParte');
    if (!el) return;
    el.textContent = '';
    el.hidden = true;
}

function cambiarEstadoBotonEliminarMesa(procesando) {
    const boton = document.getElementById('btnConfirmarEliminarMesaParte');
    if (!boton) return;
    boton.disabled = procesando;
}

/*
|--------------------------------------------------------------------------
| Estados visuales
|--------------------------------------------------------------------------
*/

function mostrarEstadoCargaMesa() {
    if (tablaMesaPartesBody) {
        tablaMesaPartesBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando solicitudes...</span>
                </td>
            </tr>
        `;
    }
    if (totalMesaPartes) totalMesaPartes.textContent = 'Consultando solicitudes...';
    if (resumenMesaPartes) resumenMesaPartes.textContent = 'Cargando registros...';
}

function mostrarEstadoErrorMesa(mensaje) {
    if (tablaMesaPartesBody) {
        tablaMesaPartesBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }
    if (totalMesaPartes) totalMesaPartes.textContent = 'No se pudieron consultar las solicitudes.';
    if (resumenMesaPartes) resumenMesaPartes.textContent = 'No hay información disponible.';
}

function actualizarContadoresPaginadosMesa(cantidadFiltrada, cantidadTotal) {
    if (totalMesaPartes) {
        totalMesaPartes.textContent = cantidadFiltrada === 1
            ? 'Se encontró 1 solicitud.'
            : `Se encontraron ${cantidadFiltrada} solicitudes.`;
    }

    if (!resumenMesaPartes) return;

    if (cantidadFiltrada === 0) {
        resumenMesaPartes.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaMesa === 'todos') {
        resumenMesaPartes.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaMesa);
    const inicio = (paginaActualMesa - 1) * limite + 1;
    const fin = Math.min(paginaActualMesa * limite, cantidadFiltrada);

    resumenMesaPartes.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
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
