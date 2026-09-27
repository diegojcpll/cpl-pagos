'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/portal-admin/api/colegiatura/colegiatura/incorporar/trazabilidad_expedientes`;

const ETAPAS_ESTATUTO = [
    'Mesa de Partes',
    'Comisión Calificadora',
    'Notificación',
    'Dictamen Final',
    'Derivación al Consejo Nacional',
];

const DIACRITICOS = /[̀-ͯ]/g;

let listadoExpedientes = [];
let filtradosExpedientes = [];
let paginaActualExp = 1;
let registrosPorPaginaExp = 5;
let expedienteActual = null;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaExpedientesBody = document.getElementById('tablaExpedientesBody');
const totalExpedientes = document.getElementById('totalExpedientes');
const resumenExpedientes = document.getElementById('resumenExpedientes');
const buscarExpedienteInput = document.getElementById('buscarExpediente');
const filtroEstadoExpediente = document.getElementById('filtroEstadoExpediente');
const btnLimpiarFiltrosExpediente = document.getElementById('btnLimpiarFiltrosExpediente');

const registrosPorPaginaExpedientesSelect = document.getElementById('registrosPorPaginaExpedientes');
const registrosPorPaginaExpedientesInferiorSelect = document.getElementById('registrosPorPaginaExpedientesInferior');

const vistaListaExpedientes = document.getElementById('vistaListaExpedientes');
const vistaDetalleExpediente = document.getElementById('vistaDetalleExpediente');
const tituloDetalleExpediente = document.getElementById('tituloDetalleExpediente');
const subtituloDetalleExpediente = document.getElementById('subtituloDetalleExpediente');
const lineaTiempoProcesal = document.getElementById('lineaTiempoProcesal');
const tablaTrazabilidadBody = document.getElementById('tablaTrazabilidadBody');

const modalRegistrarEtapa = document.getElementById('modalRegistrarEtapa');
const formRegistrarEtapa = document.getElementById('formRegistrarEtapa');
const etapaTcId = document.getElementById('etapaTcId');
const etapaNombre = document.getElementById('etapaNombre');
const etapaEstado = document.getElementById('etapaEstado');
const etapaResponsable = document.getElementById('etapaResponsable');
const etapaFechaHora = document.getElementById('etapaFechaHora');
const etapaAccion = document.getElementById('etapaAccion');
const etapaDocumento = document.getElementById('etapaDocumento');
const etapaArchivoUrl = document.getElementById('etapaArchivoUrl');
const mensajeFormularioEtapa = document.getElementById('mensajeFormularioEtapa');
const btnGuardarEtapa = document.getElementById('btnGuardarEtapa');
const iconoBtnGuardarEtapa = document.getElementById('iconoBtnGuardarEtapa');
const textoBtnGuardarEtapa = document.getElementById('textoBtnGuardarEtapa');

let solicitudDetalleActual = 0;
let elementoConFocoAntesDelModal = null;

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarTrazabilidad();

function iniciarTrazabilidad() {
    configurarEventos();
    cargarExpedientes();
}

function configurarEventos() {
    buscarExpedienteInput?.addEventListener('input', () => {
        paginaActualExp = 1;
        filtrarExpedientes();
    });

    filtroEstadoExpediente?.addEventListener('change', () => {
        paginaActualExp = 1;
        filtrarExpedientes();
    });

    btnLimpiarFiltrosExpediente?.addEventListener('click', () => {
        if (buscarExpedienteInput) buscarExpedienteInput.value = '';
        if (filtroEstadoExpediente) filtroEstadoExpediente.value = '';
        paginaActualExp = 1;
        filtrarExpedientes();
    });

    registrosPorPaginaExpedientesSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaExp);
    registrosPorPaginaExpedientesInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaExp);

    document.addEventListener('click', (evento) => {
        const elementoAccion = evento.target.closest('[data-action-exp]');
        if (elementoAccion && elementoAccion.dataset.actionExp === 'ver-trazabilidad') {
            verTrazabilidad(Number(elementoAccion.dataset.tcId));
            return;
        }

        const boton = evento.target.closest('[data-pagination-page]');
        if (boton && !boton.disabled) {
            cambiarPaginaExp(Number(boton.dataset.paginationPage));
        }
    });

    document.getElementById('btnVolverListaExpedientes')?.addEventListener('click', volverAGeneral);

    document.getElementById('btnAbrirRegistrarEtapa')?.addEventListener('click', abrirModalRegistrarEtapa);
    document.getElementById('btnCerrarModalRegistrarEtapa')?.addEventListener('click', cerrarModalRegistrarEtapa);
    document.getElementById('btnCancelarEtapa')?.addEventListener('click', cerrarModalRegistrarEtapa);
    modalRegistrarEtapa?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="registrar-etapa"]')) {
            cerrarModalRegistrarEtapa();
        }
    });
    formRegistrarEtapa?.addEventListener('submit', guardarEtapa);
}

function normalizarTexto(valor) {
    return String(valor ?? '').toLowerCase().normalize('NFD').replace(DIACRITICOS, '').trim();
}

/*
|--------------------------------------------------------------------------
| Listado de expedientes
|--------------------------------------------------------------------------
*/

async function cargarExpedientes() {
    mostrarEstadoCargaExpedientes();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los expedientes.');
        }

        listadoExpedientes = Array.isArray(resultado.data) ? resultado.data : [];
        filtrarExpedientes();
    } catch (error) {
        console.error('Error al cargar expedientes:', error);
        mostrarEstadoErrorExpedientes(error.message || 'No se pudieron cargar los expedientes.');
    }
}

function filtrarExpedientes() {
    const texto = normalizarTexto(buscarExpedienteInput?.value ?? '');
    const estado = filtroEstadoExpediente?.value ?? '';

    filtradosExpedientes = listadoExpedientes.filter((item) => {
        const coincideTexto = texto === ''
            || normalizarTexto(item.nro_expediente).includes(texto)
            || normalizarTexto(item.postulante).includes(texto);

        const coincideEstado = estado === '' || item.estado === estado;

        return coincideTexto && coincideEstado;
    });

    renderizarPaginaExp();
}

function controlarCambioRegistrosPorPaginaExp(evento) {
    const valor = String(evento?.target?.value ?? registrosPorPaginaExpedientesSelect?.value ?? '5');
    registrosPorPaginaExp = Number(valor);

    if (registrosPorPaginaExpedientesSelect) registrosPorPaginaExpedientesSelect.value = valor;
    if (registrosPorPaginaExpedientesInferiorSelect) registrosPorPaginaExpedientesInferiorSelect.value = valor;

    paginaActualExp = 1;
    renderizarPaginaExp();
}

function renderizarPaginaExp() {
    const totalResultados = filtradosExpedientes.length;
    const totalPaginas = obtenerTotalPaginasExp();

    if (paginaActualExp > totalPaginas) {
        paginaActualExp = Math.max(totalPaginas, 1);
    }

    const limite = registrosPorPaginaExp;
    const inicio = (paginaActualExp - 1) * limite;
    const registrosPagina = filtradosExpedientes.slice(inicio, inicio + limite);

    renderizarExpedientes(registrosPagina);
    actualizarContadoresExp(totalResultados, listadoExpedientes.length);
    renderizarPaginacionExp(totalPaginas);
}

function obtenerTotalPaginasExp() {
    return Math.max(1, Math.ceil(filtradosExpedientes.length / registrosPorPaginaExp));
}

function cambiarPaginaExp(pagina) {
    const totalPaginas = obtenerTotalPaginasExp();
    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualExp) return;

    paginaActualExp = pagina;
    renderizarPaginaExp();
    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionExp(totalPaginas) {
    const contenedorSuperior = document.getElementById('paginacionExpedientesSuperior');
    const contenedorInferior = document.getElementById('paginacionExpedientesInferior');
    const html = crearControlesPaginacion(totalPaginas, paginaActualExp);

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function actualizarContadoresExp(cantidadFiltrada, cantidadTotal) {
    if (totalExpedientes) {
        totalExpedientes.textContent = cantidadFiltrada === 1
            ? 'Se encontró 1 expediente.'
            : `Se encontraron ${cantidadFiltrada} expedientes.`;
    }

    if (!resumenExpedientes) return;

    if (cantidadFiltrada === 0) {
        resumenExpedientes.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    const inicio = (paginaActualExp - 1) * registrosPorPaginaExp + 1;
    const fin = Math.min(paginaActualExp * registrosPorPaginaExp, cantidadFiltrada);
    resumenExpedientes.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

const ESTADO_EXPEDIENTE_BADGE = {
    'Pendiente': 'status-badge--neutral',
    'En revisión': 'status-badge--info',
    'Observados': 'status-badge--inactive',
    'Aprobados': 'status-badge--active',
    'Derivado': 'status-badge--vitalicio',
    'Rechazados': 'status-badge--inactive',
};

function renderizarExpedientes(registros) {
    if (!tablaExpedientesBody) return;

    if (registros.length === 0) {
        tablaExpedientesBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron expedientes.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaExpedientesBody.innerHTML = registros.map((item) => {
        const badgeClase = ESTADO_EXPEDIENTE_BADGE[item.estado] || 'status-badge--neutral';
        const dias = item.dias_tramite === null || item.dias_tramite === undefined ? '-' : `${item.dias_tramite} días`;
        const fecha = item.fecha_ingreso_format || '-';

        return `
            <tr>
                <td class="column-id">${item.id}</td>
                <td class="category-name">${escaparHtml(item.postulante)}</td>
                <td>${escaparHtml(item.nro_expediente)}</td>
                <td>${fecha}</td>
                <td><span class="status-badge ${badgeClase}">${escaparHtml(item.estado)}</span></td>
                <td>${dias}</td>
                <td class="column-actions">
                    <button type="button" class="row-actions-button" data-action-exp="ver-trazabilidad" data-tc-id="${item.id}" title="Ver trazabilidad" aria-label="Ver trazabilidad de ${escaparHtml(item.postulante)}">
                        <i class="fa-regular fa-eye" aria-hidden="true"></i>
                    </button>
                </td>
            </tr>
        `;
    }).join('');
}

function mostrarEstadoCargaExpedientes() {
    if (tablaExpedientesBody) {
        tablaExpedientesBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando expedientes...</span>
                </td>
            </tr>
        `;
    }
    if (totalExpedientes) totalExpedientes.textContent = 'Consultando registros...';
    if (resumenExpedientes) resumenExpedientes.textContent = 'Cargando registros...';
}

function mostrarEstadoErrorExpedientes(mensaje) {
    if (tablaExpedientesBody) {
        tablaExpedientesBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }
}

/*
|--------------------------------------------------------------------------
| Paginación numerada con elipsis (mismo motor que ver_requisitos.js)
|--------------------------------------------------------------------------
*/

function crearControlesPaginacion(totalPaginas, paginaActual) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisibles(paginasDisponibles, paginaActual);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }
        const activa = Number(pagina) === paginaActual;
        return `
            <button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}
            >${pagina}</button>
        `;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActual - 1}"
            aria-label="Página anterior" title="Página anterior" ${paginaActual <= 1 ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
        ${botones}
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActual + 1}"
            aria-label="Página siguiente" title="Página siguiente" ${paginaActual >= paginasDisponibles ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function obtenerPaginasVisibles(totalPaginas, paginaActual) {
    if (totalPaginas <= 5) {
        return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    }
    if (paginaActual <= 3) return [1, 2, 3, '...', totalPaginas];
    if (paginaActual >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    return [1, '...', paginaActual, '...', totalPaginas];
}

/*
|--------------------------------------------------------------------------
| Detalle: línea de tiempo + historial de etapas
|--------------------------------------------------------------------------
*/

async function verTrazabilidad(tcId) {
    const expediente = listadoExpedientes.find((item) => item.id === tcId);
    if (!expediente || !vistaListaExpedientes || !vistaDetalleExpediente) return;

    expedienteActual = expediente;
    const idSolicitud = ++solicitudDetalleActual;

    vistaListaExpedientes.hidden = true;
    vistaDetalleExpediente.hidden = false;
    window.scrollTo({ top: 0, behavior: 'smooth' });

    if (tituloDetalleExpediente) {
        tituloDetalleExpediente.innerHTML = `<i class="fa-solid fa-timeline" aria-hidden="true"></i> ${escaparHtml(expediente.nro_expediente)}`;
    }
    if (subtituloDetalleExpediente) {
        subtituloDetalleExpediente.textContent = `Postulante: ${expediente.postulante}`;
    }

    if (tablaTrazabilidadBody) {
        tablaTrazabilidadBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando etapas procesales...</span>
                </td>
            </tr>
        `;
    }
    if (lineaTiempoProcesal) lineaTiempoProcesal.innerHTML = '';

    try {
        const respuesta = await fetch(`${API_URL}?action=obtener_trazabilidad&tc_id=${tcId}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        const resultado = await respuesta.json();

        if (idSolicitud !== solicitudDetalleActual) return;

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cargar la trazabilidad.');
        }

        const etapas = Array.isArray(resultado.data) ? resultado.data : [];
        dibujarLineaTemporal(etapas);
        renderizarHistorialEtapas(etapas);
    } catch (error) {
        if (idSolicitud !== solicitudDetalleActual) return;
        console.error('Error al cargar la trazabilidad:', error);
        if (tablaTrazabilidadBody) {
            tablaTrazabilidadBody.innerHTML = `
                <tr>
                    <td colspan="6" class="maintenance-table-empty">
                        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                        <span>${escaparHtml(error.message || 'No se pudo cargar la trazabilidad.')}</span>
                    </td>
                </tr>
            `;
        }
    }
}

const ESTADO_ETAPA_BADGE = {
    'Completado': 'status-badge--active',
    'En trámite': 'status-badge--info',
    'Observado': 'status-badge--inactive',
};

function renderizarHistorialEtapas(etapas) {
    if (!tablaTrazabilidadBody) return;

    if (etapas.length === 0) {
        tablaTrazabilidadBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se registran etapas procesales para este expediente.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaTrazabilidadBody.innerHTML = etapas.map((item) => {
        const badgeClase = ESTADO_ETAPA_BADGE[item.estado_etapa] || 'status-badge--neutral';
        const documentoHtml = item.archivo_url
            ? `<a href="${escaparAtributo(item.archivo_url)}" target="_blank" rel="noopener" class="doc-chip" title="Abrir documento">
                   <i class="fa-regular fa-file-lines" aria-hidden="true"></i>
                   <span>${escaparHtml(item.documento || 'Documento')}</span>
               </a>`
            : item.documento
                ? `<span class="doc-chip"><i class="fa-regular fa-file-lines" aria-hidden="true"></i><span>${escaparHtml(item.documento)}</span></span>`
                : `<span class="doc-chip doc-chip--empty">Sin documento</span>`;

        return `
            <tr>
                <td class="category-name">${escaparHtml(item.etapa)}</td>
                <td>${escaparHtml(item.fecha_hora)}</td>
                <td>${escaparHtml(item.responsable)}</td>
                <td>${escaparHtml(item.accion_realizado)}</td>
                <td><span class="status-badge ${badgeClase}">${escaparHtml(item.estado_etapa)}</span></td>
                <td class="column-actions">${documentoHtml}</td>
            </tr>
        `;
    }).join('');
}

function dibujarLineaTemporal(etapas) {
    if (!lineaTiempoProcesal) return;

    const registrosPorEtapa = new Map();
    etapas.forEach((item) => {
        if (!registrosPorEtapa.has(item.etapa)) {
            registrosPorEtapa.set(item.etapa, item);
        }
    });

    let ultimoIndiceAlcanzado = -1;
    ETAPAS_ESTATUTO.forEach((etapa, indice) => {
        if (registrosPorEtapa.has(etapa)) {
            ultimoIndiceAlcanzado = indice;
        }
    });

    lineaTiempoProcesal.innerHTML = ETAPAS_ESTATUTO.map((etapa, indice) => {
        const registro = registrosPorEtapa.get(etapa) || null;

        let claseModificadora = '';
        let iconoRender = String(indice + 1);
        let subtexto = 'Pendiente';

        if (indice < ultimoIndiceAlcanzado) {
            claseModificadora = 'timeline-step--completed';
            iconoRender = '<i class="fa-solid fa-check" aria-hidden="true"></i>';
            subtexto = registro ? registro.fecha_hora.split(' ')[0] : '';
        } else if (indice === ultimoIndiceAlcanzado) {
            subtexto = registro ? registro.fecha_hora.split(' ')[0] : '';

            if (registro && registro.estado_etapa === 'Observado') {
                claseModificadora = 'timeline-step--observed';
                iconoRender = '<i class="fa-solid fa-exclamation" aria-hidden="true"></i>';
            } else if (indice === ETAPAS_ESTATUTO.length - 1 && registro && registro.estado_etapa === 'Completado') {
                claseModificadora = 'timeline-step--completed';
                iconoRender = '<i class="fa-solid fa-check" aria-hidden="true"></i>';
            } else {
                claseModificadora = 'timeline-step--current';
                iconoRender = '<i class="fa-solid fa-circle" aria-hidden="true" style="font-size: 9px;"></i>';
            }
        }

        return `
            <li class="timeline-step ${claseModificadora}">
                <div class="timeline-step__icon">${iconoRender}</div>
                <div>
                    <div class="timeline-step__title">${escaparHtml(etapa)}</div>
                    <div class="timeline-step__date">${escaparHtml(subtexto)}</div>
                </div>
            </li>
        `;
    }).join('');
}

function volverAGeneral() {
    if (!vistaListaExpedientes || !vistaDetalleExpediente) return;
    vistaDetalleExpediente.hidden = true;
    vistaListaExpedientes.hidden = false;
    expedienteActual = null;
}

/*
|--------------------------------------------------------------------------
| Modal: Registrar etapa procesal
|--------------------------------------------------------------------------
*/

function abrirModalRegistrarEtapa() {
    if (!modalRegistrarEtapa || !formRegistrarEtapa || !expedienteActual) return;

    elementoConFocoAntesDelModal = document.activeElement;

    formRegistrarEtapa.reset();
    limpiarErroresEtapa();
    etapaTcId.value = String(expedienteActual.id);
    etapaEstado.value = 'Completado';

    const ahora = new Date();
    ahora.setMinutes(ahora.getMinutes() - ahora.getTimezoneOffset());
    etapaFechaHora.value = ahora.toISOString().slice(0, 16);

    modalRegistrarEtapa.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => etapaNombre?.focus(), 0);
}

function cerrarModalRegistrarEtapa() {
    if (!modalRegistrarEtapa) return;
    modalRegistrarEtapa.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (elementoConFocoAntesDelModal instanceof HTMLElement) {
        elementoConFocoAntesDelModal.focus();
    }
}

async function guardarEtapa(evento) {
    evento.preventDefault();
    limpiarErroresEtapa();

    let formularioValido = true;

    if (etapaNombre.value === '') {
        mostrarErrorCampoEtapa(etapaNombre, 'errorEtapaNombre', 'Selecciona la etapa procesal.');
        formularioValido = false;
    }
    if (etapaResponsable.value.trim() === '') {
        mostrarErrorCampoEtapa(etapaResponsable, 'errorEtapaResponsable', 'Ingresa el responsable.');
        formularioValido = false;
    }
    if (etapaFechaHora.value === '') {
        mostrarErrorCampoEtapa(etapaFechaHora, 'errorEtapaFechaHora', 'Ingresa la fecha y hora.');
        formularioValido = false;
    }
    if (etapaAccion.value.trim() === '') {
        mostrarErrorCampoEtapa(etapaAccion, 'errorEtapaAccion', 'Describe la acción realizada.');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeEtapa('Revisa los campos señalados.');
        return;
    }

    const datos = new URLSearchParams();
    datos.set('tc_id', etapaTcId.value);
    datos.set('tce_etapa', etapaNombre.value);
    datos.set('tce_estado_etapa', etapaEstado.value);
    datos.set('tce_responsable', etapaResponsable.value.trim());
    datos.set('tce_accion', etapaAccion.value.replace(/\s+/g, ' ').trim());
    datos.set('tce_fecha_hora', etapaFechaHora.value);
    datos.set('tce_documento', etapaDocumento.value.trim());
    datos.set('tce_archivo_url', etapaArchivoUrl.value.trim());

    cambiarEstadoBotonGuardarEtapa(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=crear`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', Accept: 'application/json' },
            credentials: 'same-origin',
            body: datos.toString(),
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo registrar la etapa.');
        }

        cerrarModalRegistrarEtapa();
        if (expedienteActual) {
            await verTrazabilidad(expedienteActual.id);
        }
    } catch (error) {
        console.error('Error al registrar la etapa:', error);
        mostrarMensajeEtapa(error.message || 'No se pudo registrar la etapa.');
    } finally {
        cambiarEstadoBotonGuardarEtapa(false);
    }
}

function mostrarErrorCampoEtapa(input, idError, mensaje) {
    input?.classList.add('is-invalid');
    const contenedor = document.getElementById(idError);
    if (contenedor) contenedor.textContent = mensaje;
}

function limpiarErroresEtapa() {
    [etapaNombre, etapaEstado, etapaResponsable, etapaFechaHora, etapaAccion, etapaDocumento, etapaArchivoUrl]
        .forEach((campo) => campo?.classList.remove('is-invalid'));

    ['errorEtapaNombre', 'errorEtapaEstado', 'errorEtapaResponsable', 'errorEtapaFechaHora', 'errorEtapaAccion', 'errorEtapaDocumento', 'errorEtapaArchivoUrl']
        .forEach((idError) => {
            const contenedor = document.getElementById(idError);
            if (contenedor) contenedor.textContent = '';
        });

    if (mensajeFormularioEtapa) {
        mensajeFormularioEtapa.textContent = '';
        mensajeFormularioEtapa.hidden = true;
    }
}

function mostrarMensajeEtapa(mensaje) {
    if (!mensajeFormularioEtapa) return;
    mensajeFormularioEtapa.textContent = mensaje;
    mensajeFormularioEtapa.hidden = false;
}

function cambiarEstadoBotonGuardarEtapa(guardando) {
    if (!btnGuardarEtapa) return;

    btnGuardarEtapa.disabled = guardando;

    const texto = guardando ? 'Guardando...' : 'Aceptar';
    if (textoBtnGuardarEtapa) textoBtnGuardarEtapa.textContent = texto;
    btnGuardarEtapa.setAttribute('title', texto);
    if (iconoBtnGuardarEtapa) {
        iconoBtnGuardarEtapa.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/

function escaparHtml(texto) {
    if (texto === null || texto === undefined) return '';
    return String(texto)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function escaparAtributo(texto) {
    return escaparHtml(texto);
}
})();
