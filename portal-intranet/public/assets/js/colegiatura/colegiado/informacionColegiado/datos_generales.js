'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Datos generales de colegiado -- lista y CRUD real de COLEGIADO. Consume
| api/gestion_colegiado/datos_generales.php (PDO directo, sin capas --
| mismo patrón que categorias.js/incorporar_colegiados.js).
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/colegiatura/colegiado/informacioncolegiado/datos_generales`;

const registrosColegiados = [];
let colegiadosFiltradosActuales = [];
let paginaActualColegiados = 1;
let registrosPorPaginaColegiados = 5;

let catalogosColegiado = null;
let catalogosCargados = false;

const tablaColegiadosBody = document.getElementById('tablaColegiadosBody');
const totalColegiados = document.getElementById('totalColegiados');
const resumenColegiados = document.getElementById('resumenColegiados');
const buscarColegiadoInput = document.getElementById('buscarColegiado');
const filtrarEstadoColegiadoSelect = document.getElementById('filtrarEstadoColegiado');
const btnLimpiarFiltrosColegiado = document.getElementById('btnLimpiarFiltrosColegiado');
const registrosPorPaginaColegiadosSelect = document.getElementById('registrosPorPaginaColegiados');
const registrosPorPaginaColegiadosInferiorSelect = document.getElementById('registrosPorPaginaColegiadosInferior');

const statTotalColegiados = document.getElementById('statTotalColegiados');
const statHabilitados = document.getElementById('statHabilitados');
const statNoHabilitados = document.getElementById('statNoHabilitados');

const btnNuevoColegiado = document.getElementById('btnNuevoColegiado');
const vistaListaColegiados = document.getElementById('vistaListaColegiados');
const vistaFormularioColegiado = document.getElementById('vistaFormularioColegiado');
const btnVolverListaColegiado = document.getElementById('btnVolverListaColegiado');
const formColegiado = document.getElementById('formColegiado');
const tituloVistaFormularioColegiado = document.getElementById('tituloVistaFormularioColegiado');
const descripcionModalColegiado = document.getElementById('descripcionModalColegiado');
const modoFormularioColegiado = document.getElementById('modoFormularioColegiado');
const colegiadoId = document.getElementById('colegiadoId');
const colegiadoPersona = document.getElementById('colegiadoPersona');
const colegiadoNroRegistro = document.getElementById('colegiadoNroRegistro');
const colegiadoFechaRegistro = document.getElementById('colegiadoFechaRegistro');
const colegiadoFechaVencimiento = document.getElementById('colegiadoFechaVencimiento');
const colegiadoFechaVigencia = document.getElementById('colegiadoFechaVigencia');
const colegiadoCategoria = document.getElementById('colegiadoCategoria');
const colegiadoEsthab = document.getElementById('colegiadoEsthab');

// Categoría «Honorario» (Estatuto Art. 11 y 15): no lleva N° de registro, estado de habilitación ni vencimiento.
const CATEGORIA_HONORARIO = '3';
const colegiadoGradoAcademico = document.getElementById('colegiadoGradoAcademico');
const colegiadoSituacionLaboral = document.getElementById('colegiadoSituacionLaboral');
const colegiadoEstadoCivil = document.getElementById('colegiadoEstadoCivil');
const colegiadoNroHijos = document.getElementById('colegiadoNroHijos');
const colegiadoAseguradora = document.getElementById('colegiadoAseguradora');
const colegiadoSeguro = document.getElementById('colegiadoSeguro');
const colegiadoTipoCobertura = document.getElementById('colegiadoTipoCobertura');
const mensajeFormularioColegiado = document.getElementById('mensajeFormularioColegiado');
const btnGuardarColegiado = document.getElementById('btnGuardarColegiado');
const textoBtnGuardarColegiado = document.getElementById('textoBtnGuardarColegiado');
const iconoBtnGuardarColegiado = document.getElementById('iconoBtnGuardarColegiado');

const modalEliminarColegiado = document.getElementById('modalEliminarColegiado');
const colegiadoEliminarId = document.getElementById('colegiadoEliminarId');
const descripcionModalEliminarColegiado = document.getElementById('descripcionModalEliminarColegiado');
const mensajeEliminarColegiado = document.getElementById('mensajeEliminarColegiado');
const btnConfirmarEliminarColegiado = document.getElementById('btnConfirmarEliminarColegiado');
const textoBtnConfirmarEliminarColegiado = document.getElementById('textoBtnConfirmarEliminarColegiado');

let focoAntesModalEliminar = null;

inicializarColegiados();

async function inicializarColegiados() {
    configurarEventos();
    await Promise.all([cargarColegiados(), asegurarCatalogosCargados()]);
}

function configurarEventos() {
    document.addEventListener('click', controlarClickPaginacionColegiados);

    buscarColegiadoInput?.addEventListener('input', () => {
        paginaActualColegiados = 1;
        aplicarFiltrosColegiados();
    });
    filtrarEstadoColegiadoSelect?.addEventListener('change', () => {
        paginaActualColegiados = 1;
        aplicarFiltrosColegiados();
    });
    btnLimpiarFiltrosColegiado?.addEventListener('click', () => {
        if (buscarColegiadoInput) buscarColegiadoInput.value = '';
        if (filtrarEstadoColegiadoSelect) filtrarEstadoColegiadoSelect.value = '';
        paginaActualColegiados = 1;
        aplicarFiltrosColegiados();
    });
    registrosPorPaginaColegiadosSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaColegiados);
    registrosPorPaginaColegiadosInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaColegiados);

    btnNuevoColegiado?.addEventListener('click', abrirVistaNuevaColegiado);
    colegiadoCategoria?.addEventListener('change', aplicarReglasCategoria);
    // La vigencia del carné no se escribe: el carné dura 2 años desde el registro (Art. 99.f; la renovación tiene su propia acción).
    if (colegiadoFechaVigencia) colegiadoFechaVigencia.readOnly = true;
    if (colegiadoFechaVencimiento) colegiadoFechaVencimiento.readOnly = true;
    colegiadoFechaRegistro?.addEventListener('change', () => {
        if (modoFormularioColegiado.value === 'crear' || colegiadoFechaVigencia.value === '') calcularVigenciaDelCarne();
    });
    btnVolverListaColegiado?.addEventListener('click', cerrarVistaFormularioColegiado);
    document.getElementById('btnCancelarColegiado')?.addEventListener('click', cerrarVistaFormularioColegiado);
    formColegiado?.addEventListener('submit', guardarColegiado);

    document.getElementById('btnCerrarModalEliminarColegiado')?.addEventListener('click', cerrarModalEliminarColegiado);
    document.getElementById('btnCancelarEliminarColegiado')?.addEventListener('click', cerrarModalEliminarColegiado);
    modalEliminarColegiado?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="eliminar-colegiado"]')) cerrarModalEliminarColegiado();
    });
    btnConfirmarEliminarColegiado?.addEventListener('click', confirmarEliminarColegiado);

    document.addEventListener('click', (evento) => {
        const accion = evento.target.closest('[data-action-colegiado]');
        if (!accion) return;

        const id = Number(accion.dataset.colId);
        if (accion.dataset.actionColegiado === 'editar') {
            abrirVistaEditarColegiado(id);
        } else if (accion.dataset.actionColegiado === 'eliminar') {
            abrirModalEliminarColegiado(id);
        } else if (accion.dataset.actionColegiado === 'renovar-carne') {
            renovarCarneColegiado(id);
        }
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') return;
        if (modalEliminarColegiado && !modalEliminarColegiado.hidden) cerrarModalEliminarColegiado();
    });
}

/*
|--------------------------------------------------------------------------
| Listado, filtros y paginación
|--------------------------------------------------------------------------
*/

async function cargarColegiados() {
    mostrarEstadoCargaColegiados();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'No se pudieron cargar los colegiados.');

        registrosColegiados.length = 0;
        const datos = Array.isArray(resultado.data) ? resultado.data : [];
        datos.forEach((item) => registrosColegiados.push(item));

        actualizarEstadisticas();
        aplicarFiltrosColegiados();
    } catch (error) {
        console.error('Error al cargar colegiados:', error);
        if (tablaColegiadosBody) {
            tablaColegiadosBody.innerHTML = `<tr><td colspan="9" class="maintenance-table-empty"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>${escaparHtml(error.message)}</span></td></tr>`;
        }
        if (totalColegiados) totalColegiados.textContent = 'Error al consultar registros';
        if (resumenColegiados) resumenColegiados.textContent = 'No se pudo cargar la información.';
    }
}

function actualizarEstadisticas() {
    const total = registrosColegiados.length;
    const habilitados = registrosColegiados.filter((r) => Number(r.esthab_id) === 1).length;

    if (statTotalColegiados) statTotalColegiados.textContent = String(total);
    if (statHabilitados) statHabilitados.textContent = String(habilitados);
    if (statNoHabilitados) statNoHabilitados.textContent = String(total - habilitados);
}

function normalizarTexto(valor) {
    return String(valor ?? '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').trim();
}

function aplicarFiltrosColegiados() {
    const texto = normalizarTexto(buscarColegiadoInput?.value ?? '');
    const estado = String(filtrarEstadoColegiadoSelect?.value ?? '');

    colegiadosFiltradosActuales = registrosColegiados.filter((r) => {
        const coincideBusqueda = texto === '' || normalizarTexto(
            `${r.col_nro_registro_cpp} ${r.nro_documento} ${r.nombre_completo}`
        ).includes(texto);
        const coincideEstado = estado === '' || String(r.esthab_id) === estado;
        return coincideBusqueda && coincideEstado;
    });

    const totalPaginas = obtenerTotalPaginasColegiados();
    if (paginaActualColegiados > totalPaginas) paginaActualColegiados = Math.max(totalPaginas, 1);

    renderizarPaginaColegiados();
}

function controlarCambioRegistrosPorPaginaColegiados(evento) {
    const valor = String(evento?.target?.value ?? registrosPorPaginaColegiadosSelect?.value ?? 'todos');
    registrosPorPaginaColegiados = valor === 'todos' ? 'todos' : Number(valor);
    if (registrosPorPaginaColegiadosSelect) registrosPorPaginaColegiadosSelect.value = valor;
    if (registrosPorPaginaColegiadosInferiorSelect) registrosPorPaginaColegiadosInferiorSelect.value = valor;
    paginaActualColegiados = 1;
    renderizarPaginaColegiados();
}

function obtenerTotalPaginasColegiados() {
    if (registrosPorPaginaColegiados === 'todos') return 1;
    const limite = Number(registrosPorPaginaColegiados);
    return limite <= 0 ? 1 : Math.max(1, Math.ceil(colegiadosFiltradosActuales.length / limite));
}

function renderizarPaginaColegiados() {
    const totalPaginas = obtenerTotalPaginasColegiados();
    if (paginaActualColegiados > totalPaginas) paginaActualColegiados = Math.max(totalPaginas, 1);

    let pagina = colegiadosFiltradosActuales;
    if (registrosPorPaginaColegiados !== 'todos') {
        const limite = Number(registrosPorPaginaColegiados);
        const inicio = (paginaActualColegiados - 1) * limite;
        pagina = colegiadosFiltradosActuales.slice(inicio, inicio + limite);
    }

    renderizarColegiados(pagina);
    actualizarContadoresColegiados(colegiadosFiltradosActuales.length, registrosColegiados.length);
    renderizarPaginacionColegiados(totalPaginas);
}

function cambiarPaginaColegiados(pagina) {
    const totalPaginas = obtenerTotalPaginasColegiados();
    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualColegiados) return;
    paginaActualColegiados = pagina;
    renderizarPaginaColegiados();
    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionColegiados(totalPaginas) {
    const html = crearControlesPaginacionColegiados(totalPaginas);
    ['paginacionColegiadosSuperior', 'paginacionColegiadosInferior'].forEach((idEl) => {
        const contenedor = document.getElementById(idEl);
        if (contenedor) { contenedor.innerHTML = html; contenedor.style.display = 'flex'; }
    });
}

function crearControlesPaginacionColegiados(totalPaginas) {
    const total = Math.max(Number(totalPaginas) || 1, 1);
    const visibles = obtenerPaginasVisiblesColegiados(total);

    const botones = visibles.map((p) => {
        if (p === '...') return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        const activa = Number(p) === paginaActualColegiados;
        return `<button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}" data-pagination-page="${p}" ${activa ? 'aria-current="page"' : ''}>${p}</button>`;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualColegiados - 1}" ${paginaActualColegiados <= 1 ? 'disabled' : ''}><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
        ${botones}
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualColegiados + 1}" ${paginaActualColegiados >= total ? 'disabled' : ''}><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function obtenerPaginasVisiblesColegiados(total) {
    if (total <= 5) return Array.from({ length: total }, (_, i) => i + 1);
    if (paginaActualColegiados <= 3) return [1, 2, 3, '...', total];
    if (paginaActualColegiados >= total - 2) return [1, '...', total - 2, total - 1, total];
    return [1, '...', paginaActualColegiados, '...', total];
}

function controlarClickPaginacionColegiados(evento) {
    const boton = evento.target.closest('[data-pagination-page]');
    if (!boton || boton.disabled) return;
    cambiarPaginaColegiados(Number(boton.dataset.paginationPage));
}

function actualizarContadoresColegiados(cantidadFiltrada, cantidadTotal) {
    if (totalColegiados) {
        totalColegiados.textContent = cantidadFiltrada === 1 ? 'Se encontró 1 colegiado.' : `Se encontraron ${cantidadFiltrada} colegiados.`;
    }
    if (!resumenColegiados) return;
    resumenColegiados.textContent = cantidadFiltrada === 0
        ? `Mostrando 0 de ${cantidadTotal} registros`
        : `Mostrando 1 a ${cantidadFiltrada} de ${cantidadTotal} registros`;
}

function mostrarEstadoCargaColegiados() {
    if (tablaColegiadosBody) {
        tablaColegiadosBody.innerHTML = '<tr><td colspan="9" class="maintenance-table-empty"><i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i><span>Cargando colegiados...</span></td></tr>';
    }
    if (totalColegiados) totalColegiados.textContent = 'Consultando registros...';
    if (resumenColegiados) resumenColegiados.textContent = 'Cargando registros...';
}

/**
 * Vigencia del carné (Estatuto Art. 99.f): fecha + estado. Vencido = ya pasó; Por vencer = faltan 60 días o menos.
 * Sin fecha (colegiados antiguos y honorarios) se muestra un guion.
 */
function estadoCarne(fechaIso) {
    if (!fechaIso) return '-';

    const vence = new Date(`${String(fechaIso).slice(0, 10)}T00:00:00`);

    if (Number.isNaN(vence.getTime())) return '-';

    const hoy = new Date();
    hoy.setHours(0, 0, 0, 0);

    const dias = Math.round((vence - hoy) / 86400000);
    const [anio, mes, dia] = String(fechaIso).slice(0, 10).split('-');
    const fecha = `${dia}/${mes}/${anio}`;
    const clase = dias < 0 ? 'status-badge--inactive' : dias <= 60 ? 'status-badge--info' : 'status-badge--active';
    const texto = dias < 0 ? 'Vencido' : dias <= 60 ? 'Por vencer' : 'Vigente';

    return `<span class="status-badge ${clase}" title="${texto}">${fecha}</span>`;
}

/** Renueva el carné de un colegiado: la nueva vigencia es hoy + 2 años (Estatuto Art. 99.f). */
async function renovarCarneColegiado(colId) {
    const registro = registrosColegiados.find((r) => Number(r.col_id) === colId);
    if (!registro) return;

    const nueva = new Date();
    nueva.setFullYear(nueva.getFullYear() + 2);
    const textoNueva = nueva.toLocaleDateString('es-PE', { day: '2-digit', month: '2-digit', year: 'numeric' });
    const [anio, mes, dia] = String(registro.col_fecha_vigencia || '').slice(0, 10).split('-');
    const textoActual = registro.col_fecha_vigencia ? `${dia}/${mes}/${anio}` : 'sin fecha registrada';

    const confirmado = await window.cplConfirmar({
        titulo: 'Renovar carné',
        mensaje: `¿Renovar el carné de ${registro.nombre_completo}?`,
        ayuda: `Vigencia actual: ${textoActual}. La nueva vigencia será hasta el ${textoNueva} (2 años desde hoy, Art. 99.f).`,
        textoAceptar: 'Renovar',
        icono: 'fa-id-card',
        variante: 'ok'
    });

    if (!confirmado) return;

    try {
        const respuesta = await fetch(`${API_URL}?action=renovar_carne`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ col_id: colId })
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo renovar el carné.');
        }

        await cargarColegiados();

        // Reglamento Art. 57: la renovación se cobra con la tarifa del año (Parámetros económicos).
        const monto = resultado.data && resultado.data.deuda_monto;
        const cobro = monto
            ? ` Se generó una deuda de S/ ${Number(monto).toFixed(2)} por el derecho de carné: se cobra en Pagos.`
            : ' No se generó cobro: no hay una tarifa de carné cargada para este año en Parámetros económicos.';
        await window.cplAvisar({ titulo: 'Carné renovado', mensaje: `El carné de ${registro.nombre_completo} quedó vigente hasta el ${textoNueva}.${cobro}`, icono: 'fa-circle-check', variante: 'ok' });
    } catch (error) {
        console.error('Error al renovar el carné:', error);
        await window.cplAvisar({ titulo: 'No se pudo renovar', mensaje: error.message || 'No se pudo renovar el carné.', icono: 'fa-circle-exclamation', variante: 'peligro' });
    }
}

function renderizarColegiados(registros) {
    if (!tablaColegiadosBody) return;

    if (registros.length === 0) {
        tablaColegiadosBody.innerHTML = '<tr><td colspan="9" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>No se encontraron colegiados.</span></td></tr>';
        return;
    }

    tablaColegiadosBody.innerHTML = registros.map((r) => {
        const habilitado = Number(r.esthab_id) === 1;
        const carne = estadoCarne(r.col_fecha_vigencia);
        const nombre = escaparHtml(r.nombre_completo);
        const documento = [r.tipo_documento, r.nro_documento].filter(Boolean).join(' ').trim();

        const acciones = [];
        acciones.push(`<button type="button" class="row-actions-button" data-action-colegiado="editar" data-col-id="${r.col_id}" title="Editar colegiado" aria-label="Editar ${nombre}"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i></button>`);
        // Renovar carné (Art. 99.f): quien puede editar, salvo honorarios (no tienen carné de colegiado).
        if (window.puedeEditarColegiado && String(r.cat_id) !== CATEGORIA_HONORARIO) {
            acciones.push(`<button type="button" class="row-actions-button" data-action-colegiado="renovar-carne" data-col-id="${r.col_id}" title="Renovar carné" aria-label="Renovar carné de ${nombre}"><i class="fa-solid fa-id-card" aria-hidden="true"></i></button>`);
        }
        if (window.puedeEliminarColegiado) {
            acciones.push(`<button type="button" class="row-actions-button row-actions-button--danger" data-action-colegiado="eliminar" data-col-id="${r.col_id}" title="Eliminar colegiado" aria-label="Eliminar ${nombre}"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>`);
        }

        return `
            <tr>
                <td class="column-id">${r.col_id}</td>
                <td class="category-name">${nombre}</td>
                <td>${escaparHtml(documento || '-')}</td>
                <td>${escaparHtml(r.col_nro_registro_cpp || '-')}</td>
                <td>${escaparHtml(r.categoria || '-')}</td>
                <td>${escaparHtml(r.grado_academico || '-')}</td>
                <td><span class="status-badge ${habilitado ? 'status-badge--active' : 'status-badge--inactive'}">${escaparHtml(r.esthab_nombre || '-')}</span></td>
                <td>${carne}</td>
                <td class="column-actions"><div class="row-actions row-actions--inline">${acciones.join('')}</div></td>
            </tr>
        `;
    }).join('');
}

/*
|--------------------------------------------------------------------------
| Catálogos (categoría, habilitación, grado académico, situación laboral,
| aseguradora, personas disponibles)
|--------------------------------------------------------------------------
*/

async function asegurarCatalogosCargados() {
    if (catalogosCargados) return;

    try {
        const respuesta = await fetch(`${API_URL}?action=catalogos`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        const resultado = await respuesta.json();
        if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'No se pudieron cargar los catálogos.');

        catalogosColegiado = resultado.data || {};
        catalogosCargados = true;

        poblarSelect(colegiadoCategoria, catalogosColegiado.categorias, 'cat_id', 'cat_nombre', 'Selecciona la categoría');
        poblarSelect(colegiadoEsthab, catalogosColegiado.estados_habilitacion, 'esthab_id', 'esthab_nombre', 'Selecciona el estado');
        poblarSelect(colegiadoGradoAcademico, catalogosColegiado.grados_academicos, 'ga_id', 'ga_nombre', 'Sin especificar');
        poblarSelect(colegiadoSituacionLaboral, catalogosColegiado.situaciones_laborales, 'sl_id', 'sl_nombre', 'Sin especificar');
        poblarSelect(colegiadoAseguradora, catalogosColegiado.aseguradoras, 'aseg_id', 'aseg_nombre', 'Sin especificar');

        if (filtrarEstadoColegiadoSelect) {
            filtrarEstadoColegiadoSelect.innerHTML = '<option value="">Todos los estados</option>'
                + (catalogosColegiado.estados_habilitacion || [])
                    .map((e) => `<option value="${e.esthab_id}">${escaparHtml(e.esthab_nombre)}</option>`)
                    .join('');
        }
    } catch (error) {
        console.error('Error al cargar catálogos:', error);
    }
}

function poblarSelect(select, opciones, campoValor, campoTexto, textoVacio) {
    if (!select) return;
    const lista = Array.isArray(opciones) ? opciones : [];
    select.innerHTML = `<option value="">${escaparHtml(textoVacio)}</option>`
        + lista.map((o) => `<option value="${o[campoValor]}">${escaparHtml(o[campoTexto])}</option>`).join('');
}

function poblarSelectPersonas(personaActualId, personaActualLabel) {
    if (!colegiadoPersona) return;

    if (personaActualId) {
        // Editando: la persona ya asignada no está en el catálogo de
        // "personas disponibles" (porque ya es colegiado) -- se muestra
        // fija y el select queda bloqueado.
        colegiadoPersona.innerHTML = `<option value="${personaActualId}">${escaparHtml(personaActualLabel)}</option>`;
        colegiadoPersona.value = String(personaActualId);
        colegiadoPersona.disabled = true;
        return;
    }

    colegiadoPersona.disabled = false;
    const personas = catalogosColegiado?.personas || [];
    colegiadoPersona.innerHTML = '<option value="">— Selecciona una persona registrada —</option>'
        + personas.map((p) => `<option value="${p.per_id}">${escaparHtml(p.label)}</option>`).join('');
}

/*
|--------------------------------------------------------------------------
| Vista de formulario (crear/editar) a pantalla completa
|--------------------------------------------------------------------------
*/

/** Fecha de hoy (AAAA-MM-DD) con el reloj del equipo; el servidor vuelve a fijarla con su propia fecha si llega vacía. */
function fechaDeHoy() {
    const ahora = new Date();
    ahora.setMinutes(ahora.getMinutes() - ahora.getTimezoneOffset());

    return ahora.toISOString().slice(0, 10);
}

/** Vigencia del carné = fecha de registro + 2 años (Estatuto Art. 99.f; Reglamento Art. 57). */
function calcularVigenciaDelCarne() {
    if (!colegiadoFechaVigencia) return;

    if (!colegiadoFechaRegistro.value) {
        colegiadoFechaVigencia.value = '';
        if (colegiadoFechaVencimiento) colegiadoFechaVencimiento.value = '';
        return;
    }

    const base = new Date(`${colegiadoFechaRegistro.value.slice(0, 10)}T00:00:00`);

    if (Number.isNaN(base.getTime())) return;

    const aISO = (f) => {
        f.setMinutes(f.getMinutes() - f.getTimezoneOffset());
        return f.toISOString().slice(0, 10);
    };

    // Habilidad: la constancia dura 3 meses desde su emisión (Art. 47); la primera se emite al registrar.
    // Se fija el día al fin de mes si el mes de destino es más corto (30/11 + 3 meses = 28/02, no 02/03).
    const habilidad = new Date(base);
    const dia = habilidad.getDate();
    habilidad.setDate(1);
    habilidad.setMonth(habilidad.getMonth() + 3);
    habilidad.setDate(Math.min(dia, new Date(habilidad.getFullYear(), habilidad.getMonth() + 1, 0).getDate()));
    if (colegiadoFechaVencimiento) colegiadoFechaVencimiento.value = aISO(habilidad);

    base.setFullYear(base.getFullYear() + 2);
    colegiadoFechaVigencia.value = aISO(base);
}

async function abrirVistaNuevaColegiado() {
    await asegurarCatalogosCargados();

    formColegiado.reset();
    limpiarErroresColegiado();

    modoFormularioColegiado.value = 'crear';
    colegiadoId.value = '';
    colegiadoNroHijos.value = '0';
    poblarSelectPersonas(null, null);
    colegiadoFechaRegistro.readOnly = false;
    colegiadoFechaRegistro.value = fechaDeHoy();
    calcularVigenciaDelCarne();

    if (tituloVistaFormularioColegiado) tituloVistaFormularioColegiado.textContent = 'Nuevo colegiado';
    descripcionModalColegiado.textContent = 'Completa los datos del colegiado.';
    cambiarEstadoBotonGuardar(false);

    aplicarReglasCategoria();
    mostrarVistaFormularioColegiado(colegiadoPersona);
}

/**
 * Si la categoría es Honorario se ocultan (y se vacían) N° de registro, vencimiento y estado de habilitación;
 * la cuadrícula de dos columnas reacomoda el resto sin dejar huecos. Con cualquier otra categoría vuelven a verse.
 */
function aplicarReglasCategoria() {
    const esHonorario = colegiadoCategoria.value === CATEGORIA_HONORARIO;

    [colegiadoNroRegistro, colegiadoFechaVencimiento, colegiadoFechaVigencia, colegiadoEsthab].forEach((campo) => {
        const grupo = campo?.closest('.maintenance-form__group');

        if (!grupo) return;

        // .maintenance-form__group usa display:flex, que anula el atributo hidden: se oculta con style.
        grupo.style.display = esHonorario ? 'none' : '';
        // Solo el N° de registro y el estado son obligatorios (para las demás categorías); las fechas son opcionales.
        campo.required = !esHonorario && (campo === colegiadoNroRegistro || campo === colegiadoEsthab);

        if (esHonorario) {
            campo.value = '';
            campo.classList.remove('is-invalid');
            campo.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });

    const ayuda = document.getElementById('ayudaCategoriaHonorario');
    if (ayuda) ayuda.style.display = esHonorario ? '' : 'none';
}

function mostrarVistaFormularioColegiado(elementoFoco) {
    if (!vistaListaColegiados || !vistaFormularioColegiado) return;

    vistaListaColegiados.hidden = true;
    vistaFormularioColegiado.hidden = false;
    window.scrollTo({ top: 0, behavior: 'smooth' });

    window.setTimeout(() => (elementoFoco ?? colegiadoPersona)?.focus(), 0);
}

async function abrirVistaEditarColegiado(id) {
    const registro = registrosColegiados.find((r) => Number(r.col_id) === id);
    if (!registro) return;

    await asegurarCatalogosCargados();

    formColegiado.reset();
    limpiarErroresColegiado();

    modoFormularioColegiado.value = 'editar';
    colegiadoId.value = String(registro.col_id);

    const documento = [registro.tipo_documento, registro.nro_documento].filter(Boolean).join(' ').trim();
    poblarSelectPersonas(registro.per_id, `${documento} — ${registro.nombre_completo}`.trim());

    colegiadoNroRegistro.value = registro.col_nro_registro_cpp ?? '';
    colegiadoFechaRegistro.value = registro.col_fecha_registro ?? '';
    // Solo se bloquea si ya tiene fecha; los colegiados antiguos sin fecha de registro la pueden completar.
    colegiadoFechaRegistro.readOnly = Boolean(registro.col_fecha_registro);
    colegiadoFechaVencimiento.value = registro.col_fecha_vencimiento_habilidad ?? '';
    colegiadoFechaVigencia.value = registro.col_fecha_vigencia ?? '';
    colegiadoCategoria.value = registro.cat_id ?? '';
    colegiadoEsthab.value = registro.esthab_id ?? '';
    colegiadoGradoAcademico.value = registro.ga_id ?? '';
    colegiadoSituacionLaboral.value = registro.sl_id ?? '';
    colegiadoEstadoCivil.value = registro.col_estciv ?? '';
    colegiadoNroHijos.value = String(registro.col_nro_hijos_depend ?? 0);
    colegiadoAseguradora.value = registro.aseg_id ?? '';
    colegiadoSeguro.value = registro.col_seguro ?? '';
    colegiadoTipoCobertura.value = registro.col_tipo_cobertura ?? '';

    if (tituloVistaFormularioColegiado) tituloVistaFormularioColegiado.textContent = 'Editar colegiado';
    descripcionModalColegiado.textContent = 'Actualiza la información del colegiado seleccionado.';
    cambiarEstadoBotonGuardar(false);

    aplicarReglasCategoria();
    mostrarVistaFormularioColegiado(colegiadoNroRegistro.offsetParent !== null ? colegiadoNroRegistro : colegiadoCategoria);
}

function cerrarVistaFormularioColegiado() {
    if (!vistaListaColegiados || !vistaFormularioColegiado) return;

    vistaFormularioColegiado.hidden = true;
    vistaListaColegiados.hidden = false;

    limpiarErroresColegiado();
    btnNuevoColegiado?.focus();
}

async function guardarColegiado(evento) {
    evento.preventDefault();
    limpiarErroresColegiado();

    const modoEditar = modoFormularioColegiado.value === 'editar';

    const payload = {
        col_id: colegiadoId.value,
        per_id: colegiadoPersona.value,
        col_nro_registro_cpp: colegiadoNroRegistro.value.trim(),
        col_fecha_registro: colegiadoFechaRegistro.value,
        col_fecha_vencimiento_habilidad: colegiadoFechaVencimiento.value,
        col_fecha_vigencia: colegiadoFechaVigencia.value,
        cat_id: colegiadoCategoria.value,
        esthab_id: colegiadoEsthab.value,
        ga_id: colegiadoGradoAcademico.value,
        sl_id: colegiadoSituacionLaboral.value,
        col_estciv: colegiadoEstadoCivil.value,
        col_nro_hijos_depend: colegiadoNroHijos.value,
        aseg_id: colegiadoAseguradora.value,
        col_seguro: colegiadoSeguro.value.trim(),
        col_tipo_cobertura: colegiadoTipoCobertura.value.trim(),
    };

    let valido = true;

    if (!modoEditar && !payload.per_id) {
        mostrarErrorColegiado(colegiadoPersona, 'errorColegiadoPersona', 'Selecciona una persona registrada.');
        valido = false;
    }
    const esHonorario = payload.cat_id === CATEGORIA_HONORARIO;

    if (!esHonorario && payload.col_nro_registro_cpp === '') {
        mostrarErrorColegiado(colegiadoNroRegistro, 'errorColegiadoNroRegistro', 'Ingresa el número de registro CPP.');
        valido = false;
    }
    if (!payload.cat_id) {
        mostrarErrorColegiado(colegiadoCategoria, 'errorColegiadoCategoria', 'Selecciona la categoría.');
        valido = false;
    }
    if (!esHonorario && !payload.esthab_id) {
        mostrarErrorColegiado(colegiadoEsthab, 'errorColegiadoEsthab', 'Selecciona el estado de habilitación.');
        valido = false;
    }
    if (!valido) {
        mostrarMensajeFormularioColegiado('Revisa los campos señalados.');
        return;
    }

    const accion = modoEditar ? 'actualizar' : 'crear';

    cambiarEstadoBotonGuardar(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=${accion}`, {
            method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, credentials: 'same-origin', body: JSON.stringify(payload)
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            if (resultado.errors) {
                const mapa = {
                    per_id: [colegiadoPersona, 'errorColegiadoPersona'],
                    col_nro_registro_cpp: [colegiadoNroRegistro, 'errorColegiadoNroRegistro'],
                    cat_id: [colegiadoCategoria, 'errorColegiadoCategoria'],
                    esthab_id: [colegiadoEsthab, 'errorColegiadoEsthab'],
                    col_fecha_vigencia: [colegiadoFechaVigencia, 'errorColegiadoFechaVigencia'],
                    col_nro_hijos_depend: [colegiadoNroHijos, 'errorColegiadoNroHijos'],
                };
                Object.entries(resultado.errors).forEach(([campo, mensaje]) => {
                    const [input, idError] = mapa[campo] || [null, null];
                    if (idError) mostrarErrorColegiado(input, idError, mensaje);
                });
            }
            throw new Error(resultado.msg || 'No se pudo guardar el colegiado.');
        }

        cerrarVistaFormularioColegiado();
        catalogosCargados = false; // la persona recién asignada debe salir del catálogo de disponibles
        await Promise.all([cargarColegiados(), asegurarCatalogosCargados()]);
    } catch (error) {
        console.error('Error al guardar el colegiado:', error);
        mostrarMensajeFormularioColegiado(error.message || 'No se pudo guardar el colegiado.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarColegiado) return;

    btnGuardarColegiado.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título de la
    // vista, así que el botón no repite el nombre del colegiado.
    const texto = guardando ? 'Guardando...' : 'Aceptar';
    if (textoBtnGuardarColegiado) textoBtnGuardarColegiado.textContent = texto;
    btnGuardarColegiado.setAttribute('title', texto);
    if (iconoBtnGuardarColegiado) {
        iconoBtnGuardarColegiado.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

function mostrarErrorColegiado(input, idError, mensaje) {
    input?.classList.add('is-invalid');
    const el = document.getElementById(idError);
    if (el) el.textContent = mensaje;
}

function limpiarErroresColegiado() {
    [colegiadoPersona, colegiadoNroRegistro, colegiadoCategoria, colegiadoEsthab, colegiadoNroHijos].forEach((c) => c?.classList.remove('is-invalid'));
    ['errorColegiadoPersona', 'errorColegiadoNroRegistro', 'errorColegiadoCategoria', 'errorColegiadoEsthab', 'errorColegiadoNroHijos'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.textContent = '';
    });
    if (mensajeFormularioColegiado) { mensajeFormularioColegiado.textContent = ''; mensajeFormularioColegiado.hidden = true; }
}

function mostrarMensajeFormularioColegiado(mensaje) {
    if (!mensajeFormularioColegiado) return;
    mensajeFormularioColegiado.textContent = mensaje;
    mensajeFormularioColegiado.hidden = false;
}

/*
|--------------------------------------------------------------------------
| Modal Eliminar colegiado
|--------------------------------------------------------------------------
*/

function abrirModalEliminarColegiado(id) {
    const registro = registrosColegiados.find((r) => Number(r.col_id) === id);
    if (!registro || !modalEliminarColegiado) return;

    focoAntesModalEliminar = document.activeElement;
    colegiadoEliminarId.value = String(id);
    descripcionModalEliminarColegiado.textContent = `¿Deseas eliminar permanentemente al colegiado "${registro.nombre_completo}"?`;

    if (mensajeEliminarColegiado) { mensajeEliminarColegiado.textContent = ''; mensajeEliminarColegiado.hidden = true; }
    modalEliminarColegiado.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => btnConfirmarEliminarColegiado?.focus(), 0);
}

function cerrarModalEliminarColegiado() {
    if (btnConfirmarEliminarColegiado?.disabled) return;
    if (!modalEliminarColegiado) return;
    modalEliminarColegiado.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    if (focoAntesModalEliminar instanceof HTMLElement) focoAntesModalEliminar.focus();
}

async function confirmarEliminarColegiado() {
    const id = Number(colegiadoEliminarId.value || 0);
    if (id <= 0) return;

    btnConfirmarEliminarColegiado.disabled = true;
    textoBtnConfirmarEliminarColegiado.textContent = 'Eliminando...';

    try {
        const respuesta = await fetch(`${API_URL}?action=eliminar`, {
            method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json' }, credentials: 'same-origin', body: JSON.stringify({ col_id: id })
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'No se pudo eliminar el colegiado.');

        modalEliminarColegiado.hidden = true;
        document.body.classList.remove('maintenance-modal-open');
        catalogosCargados = false; // la persona vuelve a estar disponible en el catálogo
        await Promise.all([cargarColegiados(), asegurarCatalogosCargados()]);
    } catch (error) {
        console.error('Error al eliminar el colegiado:', error);
        if (mensajeEliminarColegiado) { mensajeEliminarColegiado.textContent = error.message; mensajeEliminarColegiado.hidden = false; }
    } finally {
        btnConfirmarEliminarColegiado.disabled = false;
        textoBtnConfirmarEliminarColegiado.textContent = 'Eliminar';
    }
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/
})();
