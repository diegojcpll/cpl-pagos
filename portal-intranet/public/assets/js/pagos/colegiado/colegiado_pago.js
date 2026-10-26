'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Gestionar pagos del colegiado -- maestro/detalle (colegiados -> sus
| deudas y pagos), mismo patrón que formaciones_profesionales.js /
| sanciones.js. Consume api/colegiado_pago.php, que delega en
| App\Pagos\Services\GestionPagosColegiadoService.
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/pagos/colegiado/colegiados`;

let listadoColegiados = [];
let filtradosColegiados = [];
let paginaActualCol = 1;
let registrosPorPaginaCol = 5;

let colegiadoActual = null;
let deudasActuales = [];
let combosCargados = false;

// Selección de deudas a cubrir en un solo pago (checkboxes de la tabla
// de deudas) y las aplicaciones (deu_id + monto editable) que arma el
// modal "Registrar pago" a partir de esa selección.
let deudasSeleccionadas = new Set();
let aplicacionesPagoActuales = [];

const vistaColegiados = document.getElementById('vistaColegiados');
const vistaPagosColegiado = document.getElementById('vistaPagosColegiado');

const tablaColegiadosBody = document.getElementById('tablaColegiadosBody');
const totalColegiados = document.getElementById('totalColegiados');
const resumenColegiados = document.getElementById('resumenColegiados');
const buscarColegiadoInput = document.getElementById('buscarColegiado');
const btnLimpiarFiltrosColegiado = document.getElementById('btnLimpiarFiltrosColegiado');
const registrosPorPaginaColegiadosSelect = document.getElementById('registrosPorPaginaColegiados');
const registrosPorPaginaColegiadosInferiorSelect = document.getElementById('registrosPorPaginaColegiadosInferior');

const tituloColegiadoSeleccionado = document.getElementById('tituloColegiadoSeleccionado');
const subtituloColegiadoSeleccionado = document.getElementById('subtituloColegiadoSeleccionado');
const tablaDeudasBody = document.getElementById('tablaDeudasBody');
const totalDeudas = document.getElementById('totalDeudas');
const checkTodasDeudas = document.getElementById('checkTodasDeudas');
const btnRegistrarPagoSeleccion = document.getElementById('btnRegistrarPagoSeleccion');
const contadorSeleccionPago = document.getElementById('contadorSeleccionPago');
const tablaPagosBody = document.getElementById('tablaPagosBody');
const totalPagos = document.getElementById('totalPagos');

const modalDeuda = document.getElementById('modalDeuda');
const formDeuda = document.getElementById('formDeuda');
const deudaConcepto = document.getElementById('deudaConcepto');
const deudaMonto = document.getElementById('deudaMonto');
const deudaVencimiento = document.getElementById('deudaVencimiento');
const deudaDescripcion = document.getElementById('deudaDescripcion');
const mensajeFormularioDeuda = document.getElementById('mensajeFormularioDeuda');
const btnGuardarDeuda = document.getElementById('btnGuardarDeuda');
const textoBtnGuardarDeuda = document.getElementById('textoBtnGuardarDeuda');
const iconoBtnGuardarDeuda = document.getElementById('iconoBtnGuardarDeuda');

const modalEliminarDeuda = document.getElementById('modalEliminarDeuda');
const deudaEliminarId = document.getElementById('deudaEliminarId');
const descripcionModalEliminarDeuda = document.getElementById('descripcionModalEliminarDeuda');
const mensajeEliminarDeuda = document.getElementById('mensajeEliminarDeuda');
const btnConfirmarEliminarDeuda = document.getElementById('btnConfirmarEliminarDeuda');
const textoBtnConfirmarEliminarDeuda = document.getElementById('textoBtnConfirmarEliminarDeuda');

const modalPago = document.getElementById('modalPago');
const formPago = document.getElementById('formPago');
const listaAplicacionesPago = document.getElementById('listaAplicacionesPago');
const pagoTotalInfo = document.getElementById('pagoTotalInfo');
const pagoFormaPago = document.getElementById('pagoFormaPago');
const pagoTrabajador = document.getElementById('pagoTrabajador');
const mensajeFormularioPago = document.getElementById('mensajeFormularioPago');
const btnGuardarPago = document.getElementById('btnGuardarPago');
const textoBtnGuardarPago = document.getElementById('textoBtnGuardarPago');
const iconoBtnGuardarPago = document.getElementById('iconoBtnGuardarPago');

let focoAntesModal = null;

iniciarColegiadoPago();

async function iniciarColegiadoPago() {
    configurarEventos();
    await cargarColegiados();
}

function configurarEventos() {
    buscarColegiadoInput?.addEventListener('input', () => {
        paginaActualCol = 1;
        filtrarColegiados();
    });

    btnLimpiarFiltrosColegiado?.addEventListener('click', () => {
        if (buscarColegiadoInput) buscarColegiadoInput.value = '';
        paginaActualCol = 1;
        filtrarColegiados();
    });

    registrosPorPaginaColegiadosSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaCol);
    registrosPorPaginaColegiadosInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaCol);

    document.getElementById('btnVolverColegiados')?.addEventListener('click', volverAColegiados);
    document.getElementById('btnNuevaDeuda')?.addEventListener('click', abrirModalNuevaDeuda);

    checkTodasDeudas?.addEventListener('change', controlarCambioCheckTodasDeudas);
    btnRegistrarPagoSeleccion?.addEventListener('click', () => abrirModalPago([...deudasSeleccionadas]));

    document.addEventListener('click', controlarClickPaginacionCol);

    document.getElementById('btnCerrarModalDeuda')?.addEventListener('click', cerrarModalDeuda);
    document.getElementById('btnCancelarDeuda')?.addEventListener('click', cerrarModalDeuda);
    modalDeuda?.addEventListener('click', (e) => {
        if (e.target.closest('[data-close-modal="deuda"]')) cerrarModalDeuda();
    });
    formDeuda?.addEventListener('submit', guardarDeuda);

    document.getElementById('btnCerrarModalEliminarDeuda')?.addEventListener('click', cerrarModalEliminarDeuda);
    document.getElementById('btnCancelarEliminarDeuda')?.addEventListener('click', cerrarModalEliminarDeuda);
    modalEliminarDeuda?.addEventListener('click', (e) => {
        if (e.target.closest('[data-close-modal="eliminar-deuda"]')) cerrarModalEliminarDeuda();
    });
    btnConfirmarEliminarDeuda?.addEventListener('click', confirmarEliminarDeuda);

    document.getElementById('btnCerrarModalPago')?.addEventListener('click', cerrarModalPago);
    document.getElementById('btnCancelarPago')?.addEventListener('click', cerrarModalPago);
    modalPago?.addEventListener('click', (e) => {
        if (e.target.closest('[data-close-modal="pago"]')) cerrarModalPago();
    });
    formPago?.addEventListener('submit', guardarPago);

    document.addEventListener('click', (evento) => {
        const accionCol = evento.target.closest('[data-action-col]');
        if (accionCol) {
            if (accionCol.dataset.actionCol === 'ver-pagos') {
                verPagosDeColegiado(Number(accionCol.dataset.colId));
            }
            return;
        }

        const accionDeuda = evento.target.closest('[data-action-deuda]');
        if (accionDeuda) {
            const deuId = Number(accionDeuda.dataset.deuId);
            if (accionDeuda.dataset.actionDeuda === 'pagar') {
                abrirModalPago([deuId]);
            } else if (accionDeuda.dataset.actionDeuda === 'eliminar') {
                abrirModalEliminarDeuda(deuId);
            }
        }
    });

    document.addEventListener('change', (evento) => {
        const check = evento.target.closest('[data-deuda-checkbox]');
        if (!check) return;

        const deuId = Number(check.dataset.deudaCheckbox);
        if (check.checked) {
            deudasSeleccionadas.add(deuId);
        } else {
            deudasSeleccionadas.delete(deuId);
        }
        actualizarBarraSeleccionPago();
        sincronizarCheckTodasDeudas();
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') return;
        if (modalEliminarDeuda && !modalEliminarDeuda.hidden) {
            cerrarModalEliminarDeuda();
            return;
        }
        if (modalPago && !modalPago.hidden) {
            cerrarModalPago();
            return;
        }
        if (modalDeuda && !modalDeuda.hidden) cerrarModalDeuda();
    });
}

function normalizarTexto(valor) {
    return String(valor ?? '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').trim();
}

function importe(valor) {
    // Importe sin el símbolo: la unidad (S/) va en el encabezado de la columna
    return (Number(valor) || 0).toLocaleString('es-PE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

function formatearMonto(valor) {
    return 'S/ ' + Number(valor ?? 0).toFixed(2);
}

/*
|--------------------------------------------------------------------------
| Vista 1: colegiados
|--------------------------------------------------------------------------
*/

async function cargarColegiados() {
    mostrarEstadoCargaColegiados();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar_colegiados`, {
            headers: {Accept: 'application/json'},
            credentials: 'same-origin'
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'No se pudieron cargar los colegiados.');

        listadoColegiados = Array.isArray(resultado.data) ? resultado.data : [];
        filtrarColegiados();
    } catch (error) {
        console.error('Error al cargar colegiados:', error);
        if (tablaColegiadosBody) {
            tablaColegiadosBody.innerHTML = `<tr><td colspan="5" class="maintenance-table-empty"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>${escaparHtml(error.message)}</span></td></tr>`;
        }
    }
}

function filtrarColegiados() {
    const texto = normalizarTexto(buscarColegiadoInput?.value ?? '');

    filtradosColegiados = listadoColegiados.filter((item) => {
        if (texto === '') return true;
        return normalizarTexto(item.num_colegiatura).includes(texto) || normalizarTexto(item.nombre_colegiado).includes(texto);
    });

    renderizarPaginaCol();
}

function controlarCambioRegistrosPorPaginaCol(evento) {
    const valor = String(evento?.target?.value ?? registrosPorPaginaColegiadosSelect?.value ?? 'todos');
    registrosPorPaginaCol = valor === 'todos' ? 'todos' : Number(valor);
    if (registrosPorPaginaColegiadosSelect) registrosPorPaginaColegiadosSelect.value = valor;
    if (registrosPorPaginaColegiadosInferiorSelect) registrosPorPaginaColegiadosInferiorSelect.value = valor;
    paginaActualCol = 1;
    renderizarPaginaCol();
}

function obtenerTotalPaginasCol() {
    if (registrosPorPaginaCol === 'todos') return 1;
    const limite = Number(registrosPorPaginaCol);
    return limite <= 0 ? 1 : Math.max(1, Math.ceil(filtradosColegiados.length / limite));
}

function renderizarPaginaCol() {
    const totalPaginas = obtenerTotalPaginasCol();
    if (paginaActualCol > totalPaginas) paginaActualCol = Math.max(totalPaginas, 1);

    let pagina = filtradosColegiados;
    if (registrosPorPaginaCol !== 'todos') {
        const limite = Number(registrosPorPaginaCol);
        const inicio = (paginaActualCol - 1) * limite;
        pagina = filtradosColegiados.slice(inicio, inicio + limite);
    }

    renderizarColegiados(pagina);
    actualizarContadoresCol(filtradosColegiados.length, listadoColegiados.length);
    renderizarPaginacionCol(totalPaginas);
}

function cambiarPaginaCol(pagina) {
    const totalPaginas = obtenerTotalPaginasCol();
    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualCol) return;
    paginaActualCol = pagina;
    renderizarPaginaCol();
    document.querySelector('.maintenance-list-card')?.scrollIntoView({behavior: 'smooth', block: 'start'});
}

function renderizarPaginacionCol(totalPaginas) {
    const html = crearControlesPaginacion(totalPaginas, paginaActualCol);
    ['paginacionColegiadosSuperior', 'paginacionColegiadosInferior'].forEach((idEl) => {
        const contenedor = document.getElementById(idEl);
        if (contenedor) {
            contenedor.innerHTML = html;
            contenedor.style.display = 'flex';
        }
    });
}

function crearControlesPaginacion(totalPaginas, paginaActual) {
    const total = Math.max(Number(totalPaginas) || 1, 1);
    const visibles = obtenerPaginasVisibles(total, paginaActual);

    const botones = visibles.map((p) => {
        if (p === '...') return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        const activa = Number(p) === paginaActual;
        return `<button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}" data-pagination-page="${p}" ${activa ? 'aria-current="page"' : ''}>${p}</button>`;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActual - 1}" ${paginaActual <= 1 ? 'disabled' : ''}><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
        ${botones}
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActual + 1}" ${paginaActual >= total ? 'disabled' : ''}><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function obtenerPaginasVisibles(total, actual) {
    if (total <= 5) return Array.from({length: total}, (_, i) => i + 1);
    if (actual <= 3) return [1, 2, 3, '...', total];
    if (actual >= total - 2) return [1, '...', total - 2, total - 1, total];
    return [1, '...', actual, '...', total];
}

function controlarClickPaginacionCol(evento) {
    const boton = evento.target.closest('[data-pagination-page]');
    if (!boton || boton.disabled) return;
    cambiarPaginaCol(Number(boton.dataset.paginationPage));
}

function actualizarContadoresCol(cantidadFiltrada, cantidadTotal) {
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
        tablaColegiadosBody.innerHTML = '<tr><td colspan="5" class="maintenance-table-empty"><i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i><span>Cargando colegiados...</span></td></tr>';
    }
}

function renderizarColegiados(registros) {
    if (!tablaColegiadosBody) return;

    if (registros.length === 0) {
        tablaColegiadosBody.innerHTML = '<tr><td colspan="5" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>No se encontraron colegiados.</span></td></tr>';
        return;
    }

    tablaColegiadosBody.innerHTML = registros.map((item) => {
        const nombre = escaparHtml(item.nombre_colegiado);
        const conDeuda = item.deudas_pendientes > 0;

        return `
            <tr>
                <td class="column-id">${item.col_id}</td>
                <td class="category-name">${nombre}</td>
                <td>${escaparHtml(item.num_colegiatura)}</td>
                <td class="column-money"><span class="status-badge ${conDeuda ? 'status-badge--inactive' : 'status-badge--active'}">${formatearMonto(item.saldo_pendiente)}</span></td>
                <td class="column-actions">
                    <button type="button" class="row-actions-button" data-action-col="ver-pagos" data-col-id="${item.col_id}" title="Ver deudas y pagos" aria-label="Ver deudas y pagos de ${nombre}">
                        <i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i>
                        <span>${item.deudas_pendientes}</span>
                    </button>
                </td>
            </tr>
        `;
    }).join('');
}

/*
|--------------------------------------------------------------------------
| Cambiar entre vistas
|--------------------------------------------------------------------------
*/

async function verPagosDeColegiado(colId) {
    const colegiado = listadoColegiados.find((c) => Number(c.col_id) === colId);
    if (!colegiado) return;

    colegiadoActual = colegiado;

    if (tituloColegiadoSeleccionado) {
        tituloColegiadoSeleccionado.innerHTML = `<i class="fa-solid fa-money-check-dollar" aria-hidden="true"></i> ${escaparHtml(colegiado.nombre_colegiado)}`;
    }
    if (subtituloColegiadoSeleccionado) {
        subtituloColegiadoSeleccionado.textContent = `Nº de colegiatura: ${colegiado.num_colegiatura}`;
    }

    vistaColegiados.hidden = true;
    vistaPagosColegiado.hidden = false;

    await cargarDeudasYPagos(colegiado.per_id);
}

function volverAColegiados() {
    colegiadoActual = null;
    vistaPagosColegiado.hidden = true;
    vistaColegiados.hidden = false;
    cargarColegiados();
}

/*
|--------------------------------------------------------------------------
| Vista 2: deudas y pagos
|--------------------------------------------------------------------------
*/

function colspanDeudas() {
    return 8;
}

async function cargarDeudasYPagos(perId) {
    deudasSeleccionadas.clear();

    if (tablaDeudasBody) tablaDeudasBody.innerHTML = `<tr><td colspan="${colspanDeudas()}" class="maintenance-table-empty"><i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i><span>Cargando deudas...</span></td></tr>`;
    if (tablaPagosBody) tablaPagosBody.innerHTML = '<tr><td colspan="6" class="maintenance-table-empty"><i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i><span>Cargando pagos...</span></td></tr>';

    try {
        const respuesta = await fetch(`${API_URL}?action=listar_por_colegiado&per_id=${perId}`, {
            headers: {Accept: 'application/json'},
            credentials: 'same-origin'
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'No se pudo cargar la información.');

        deudasActuales = Array.isArray(resultado.data?.deudas) ? resultado.data.deudas : [];
        const pagos = Array.isArray(resultado.data?.pagos) ? resultado.data.pagos : [];

        renderizarDeudas(deudasActuales);
        renderizarPagos(pagos);
    } catch (error) {
        console.error('Error al cargar deudas y pagos:', error);
        if (tablaDeudasBody) tablaDeudasBody.innerHTML = `<tr><td colspan="${colspanDeudas()}" class="maintenance-table-empty"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>${escaparHtml(error.message)}</span></td></tr>`;
    }
}

function renderizarDeudas(deudas) {
    if (totalDeudas) {
        totalDeudas.textContent = deudas.length === 1 ? 'Se encontró 1 deuda.' : `Se encontraron ${deudas.length} deudas.`;
    }

    if (!tablaDeudasBody) return;

    if (deudas.length === 0) {
        tablaDeudasBody.innerHTML = `<tr><td colspan="${colspanDeudas()}" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>Este colegiado no tiene deudas registradas.</span></td></tr>`;
        return;
    }

    tablaDeudasBody.innerHTML = deudas.map((d) => {
        const acciones = [];

        if (d.pendiente && window.puedeRegistrarPago) {
            acciones.push(`<button type="button" class="row-actions-button row-actions-button--activate" data-action-deuda="pagar" data-deu-id="${d.deu_id}" title="Registrar pago" aria-label="Registrar pago"><i class="fa-solid fa-hand-holding-dollar" aria-hidden="true"></i></button>`);
        }

        if (window.puedeEliminarDeuda) {
            acciones.push(`<button type="button" class="row-actions-button row-actions-button--danger" data-action-deuda="eliminar" data-deu-id="${d.deu_id}" title="Eliminar deuda" aria-label="Eliminar deuda"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>`);
        }

        // La casilla vive dentro de la celda ID (la tabla siempre empieza por ID).
        const celdaId = window.puedeRegistrarPago
            ? `<label class="id-select">${d.pendiente ? `<input type="checkbox" data-deuda-checkbox="${d.deu_id}" aria-label="Seleccionar deuda de ${escaparHtml(d.concepto || '')}" ${deudasSeleccionadas.has(Number(d.deu_id)) ? 'checked' : ''}>` : '<span class="id-select__hueco"></span>'}<span>${d.deu_id}</span></label>`
            : d.deu_id;

        return `
            <tr>
                <td class="column-id">${celdaId}</td>
                <td class="category-name">${escaparHtml(d.concepto || '-')}</td>
                <td>${escaparHtml(d.deu_descripcion || '-')}</td>
                <td class="column-money">${importe(d.deu_monto_original)}</td>
                <td class="column-money">${importe(d.deu_saldo)}</td>
                <td>${escaparHtml(d.fecha_vencimiento || '-')}</td>
                <td><span class="status-badge ${d.pendiente ? 'status-badge--inactive' : 'status-badge--active'}">${escaparHtml(d.estado_texto)}</span></td>
                <td class="column-actions"><div class="row-actions row-actions--inline">${acciones.join('') || '-'}</div></td>
            </tr>
        `;
    }).join('');

    actualizarBarraSeleccionPago();
    sincronizarCheckTodasDeudas();
}

/*
|--------------------------------------------------------------------------
| Selección de deudas (checkboxes) para pagar varias a la vez
|--------------------------------------------------------------------------
*/

function controlarCambioCheckTodasDeudas() {
    const idsPendientes = deudasActuales.filter((d) => d.pendiente).map((d) => Number(d.deu_id));

    if (checkTodasDeudas?.checked) {
        idsPendientes.forEach((id) => deudasSeleccionadas.add(id));
    } else {
        idsPendientes.forEach((id) => deudasSeleccionadas.delete(id));
    }

    renderizarDeudas(deudasActuales);
}

function sincronizarCheckTodasDeudas() {
    if (!checkTodasDeudas) return;

    const idsPendientes = deudasActuales.filter((d) => d.pendiente).map((d) => Number(d.deu_id));
    const todasSeleccionadas = idsPendientes.length > 0 && idsPendientes.every((id) => deudasSeleccionadas.has(id));

    checkTodasDeudas.checked = todasSeleccionadas;
    checkTodasDeudas.indeterminate = !todasSeleccionadas && idsPendientes.some((id) => deudasSeleccionadas.has(id));
    checkTodasDeudas.disabled = idsPendientes.length === 0;
}

function actualizarBarraSeleccionPago() {
    if (contadorSeleccionPago) contadorSeleccionPago.textContent = String(deudasSeleccionadas.size);
    if (btnRegistrarPagoSeleccion) btnRegistrarPagoSeleccion.disabled = deudasSeleccionadas.size === 0;
}

function renderizarPagos(pagos) {
    if (totalPagos) {
        totalPagos.textContent = pagos.length === 1 ? 'Se encontró 1 pago.' : `Se encontraron ${pagos.length} pagos.`;
    }

    if (!tablaPagosBody) return;

    if (pagos.length === 0) {
        tablaPagosBody.innerHTML = '<tr><td colspan="6" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>Este colegiado no tiene pagos registrados.</span></td></tr>';
        return;
    }

    tablaPagosBody.innerHTML = pagos.map((p) => `
        <tr>
            <td class="column-id">${p.pago_id}</td>
            <td class="category-name">${escaparHtml(p.deuda_cubierta)}</td>
            <td>${escaparHtml(p.fecha || '-')}</td>
            <td class="column-money">${importe(p.monto)}</td>
            <td>${escaparHtml(p.forma_pago || '-')}</td>
            <td>${escaparHtml(p.trabajador)}</td>
        </tr>
    `).join('');
}

/*
|--------------------------------------------------------------------------
| Catálogos (conceptos de cobro, formas de pago, trabajadores)
|--------------------------------------------------------------------------
*/

async function asegurarCombosCargados() {
    if (combosCargados) return;

    try {
        const respuesta = await fetch(`${API_URL}?action=catalogos`, {
            headers: {Accept: 'application/json'},
            credentials: 'same-origin'
        });
        const resultado = await respuesta.json();
        if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'No se pudieron cargar los catálogos.');

        const conceptos = Array.isArray(resultado.data?.conceptos_cobro) ? resultado.data.conceptos_cobro : [];
        const formas = Array.isArray(resultado.data?.formas_pago) ? resultado.data.formas_pago : [];
        const trabajadores = Array.isArray(resultado.data?.trabajadores) ? resultado.data.trabajadores : [];

        combosCargados = true;

        if (deudaConcepto) {
            deudaConcepto.innerHTML = '<option value="">Selecciona el concepto</option>'
                + conceptos.map((c) => `<option value="${c.conc_id}">${escaparHtml(c.conc_nombre)}</option>`).join('');
        }

        [pagoFormaPago].forEach((select) => {
            if (!select) return;
            select.innerHTML = '<option value="">Selecciona la forma de pago</option>'
                + formas.map((f) => `<option value="${escaparHtml(f.fp_codigo)}">${escaparHtml(f.fp_nombre)}</option>`).join('');
        });

        if (pagoTrabajador) {
            pagoTrabajador.innerHTML = '<option value="">Sin especificar</option>'
                + trabajadores.map((t) => `<option value="${t.tra_id}">${escaparHtml(t.tra_apellidos_nombres)}</option>`).join('');
        }
    } catch (error) {
        console.error('Error al cargar catálogos:', error);
    }
}

/*
|--------------------------------------------------------------------------
| Modal Nueva deuda
|--------------------------------------------------------------------------
*/

async function abrirModalNuevaDeuda() {
    if (!modalDeuda || !colegiadoActual) return;

    focoAntesModal = document.activeElement;
    await asegurarCombosCargados();

    formDeuda.reset();
    limpiarErroresDeuda();

    modalDeuda.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => deudaConcepto?.focus(), 0);
}

function cerrarModalDeuda() {
    if (!modalDeuda) return;
    modalDeuda.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    if (focoAntesModal instanceof HTMLElement) focoAntesModal.focus();
}

function cambiarEstadoBotonGuardarDeuda(guardando) {
    if (!btnGuardarDeuda) return;

    btnGuardarDeuda.disabled = guardando;

    // Texto fijo ("Aceptar"): el título del modal ya dice "Nueva deuda".
    const texto = guardando ? 'Guardando...' : 'Aceptar';
    if (textoBtnGuardarDeuda) textoBtnGuardarDeuda.textContent = texto;
    btnGuardarDeuda.setAttribute('title', texto);
    if (iconoBtnGuardarDeuda) {
        iconoBtnGuardarDeuda.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

async function guardarDeuda(evento) {
    evento.preventDefault();
    limpiarErroresDeuda();

    const payload = {
        per_id: colegiadoActual?.per_id,
        conc_id: Number(deudaConcepto.value || 0),
        deu_monto_original: Number(deudaMonto.value || 0),
        deu_fecha_vencimiento: deudaVencimiento.value || '',
        deu_descripcion: deudaDescripcion.value.trim()
    };

    let valido = true;

    if (payload.conc_id <= 0) {
        mostrarErrorDeuda(deudaConcepto, 'errorDeudaConcepto', 'Selecciona el concepto de cobro.');
        valido = false;
    }
    if (payload.deu_monto_original <= 0) {
        mostrarErrorDeuda(deudaMonto, 'errorDeudaMonto', 'Ingresa un monto mayor a cero.');
        valido = false;
    }
    if (!valido) {
        mostrarMensajeFormulario(mensajeFormularioDeuda, 'Revisa los campos señalados.');
        return;
    }

    cambiarEstadoBotonGuardarDeuda(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=crear_deuda`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', Accept: 'application/json'},
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            if (resultado.errors) {
                if (resultado.errors.conc_id) mostrarErrorDeuda(deudaConcepto, 'errorDeudaConcepto', resultado.errors.conc_id);
                if (resultado.errors.deu_monto_original) mostrarErrorDeuda(deudaMonto, 'errorDeudaMonto', resultado.errors.deu_monto_original);
                if (resultado.errors.deu_descripcion) mostrarErrorDeuda(deudaDescripcion, 'errorDeudaDescripcion', resultado.errors.deu_descripcion);
            }
            throw new Error(resultado.msg || 'No se pudo registrar la deuda.');
        }

        cerrarModalDeuda();
        await cargarDeudasYPagos(colegiadoActual.per_id);
        await cargarColegiados();
    } catch (error) {
        console.error('Error al guardar la deuda:', error);
        mostrarMensajeFormulario(mensajeFormularioDeuda, error.message || 'No se pudo registrar la deuda.');
    } finally {
        cambiarEstadoBotonGuardarDeuda(false);
    }
}

function mostrarErrorDeuda(input, idError, mensaje) {
    input?.classList.add('is-invalid');
    const el = document.getElementById(idError);
    if (el) el.textContent = mensaje;
}

function limpiarErroresDeuda() {
    [deudaConcepto, deudaMonto, deudaDescripcion].forEach((c) => c?.classList.remove('is-invalid'));
    ['errorDeudaConcepto', 'errorDeudaMonto', 'errorDeudaDescripcion'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.textContent = '';
    });
    if (mensajeFormularioDeuda) {
        mensajeFormularioDeuda.textContent = '';
        mensajeFormularioDeuda.hidden = true;
    }
}

/*
|--------------------------------------------------------------------------
| Modal Eliminar deuda
|--------------------------------------------------------------------------
*/

function abrirModalEliminarDeuda(deuId) {
    const deuda = deudasActuales.find((d) => Number(d.deu_id) === deuId);
    if (!deuda || !modalEliminarDeuda) return;

    deudaEliminarId.value = String(deuId);
    descripcionModalEliminarDeuda.textContent = `¿Deseas eliminar la deuda de "${deuda.concepto}"?`;

    if (mensajeEliminarDeuda) {
        mensajeEliminarDeuda.textContent = '';
        mensajeEliminarDeuda.hidden = true;
    }
    modalEliminarDeuda.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => btnConfirmarEliminarDeuda?.focus(), 0);
}

function cerrarModalEliminarDeuda() {
    if (btnConfirmarEliminarDeuda?.disabled) return;
    if (!modalEliminarDeuda) return;
    modalEliminarDeuda.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
}

async function confirmarEliminarDeuda() {
    const deuId = Number(deudaEliminarId.value || 0);
    if (deuId <= 0) return;

    btnConfirmarEliminarDeuda.disabled = true;
    textoBtnConfirmarEliminarDeuda.textContent = 'Eliminando...';

    try {
        const respuesta = await fetch(`${API_URL}?action=eliminar_deuda`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', Accept: 'application/json'},
            credentials: 'same-origin',
            body: JSON.stringify({deu_id: deuId})
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'No se pudo eliminar la deuda.');

        modalEliminarDeuda.hidden = true;
        document.body.classList.remove('maintenance-modal-open');
        await cargarDeudasYPagos(colegiadoActual.per_id);
        await cargarColegiados();
    } catch (error) {
        console.error('Error al eliminar la deuda:', error);
        if (mensajeEliminarDeuda) {
            mensajeEliminarDeuda.textContent = error.message;
            mensajeEliminarDeuda.hidden = false;
        }
    } finally {
        btnConfirmarEliminarDeuda.disabled = false;
        textoBtnConfirmarEliminarDeuda.textContent = 'Eliminar';
    }
}

/*
|--------------------------------------------------------------------------
| Modal Registrar pago
|--------------------------------------------------------------------------
*/

/**
 * Abre el modal de pago con la lista de deudas a cubrir: deuIds puede
 * ser una sola deuda (botón "pagar" de la fila) o varias (botón
 * "Registrar pago (N)" armado desde los checkboxes seleccionados).
 */
async function abrirModalPago(deuIds) {
    const idsValidos = [...new Set((deuIds || []).map(Number))].filter(
        (id) => deudasActuales.some((d) => Number(d.deu_id) === id && d.pendiente)
    );

    if (idsValidos.length === 0 || !modalPago) return;

    focoAntesModal = document.activeElement;
    await asegurarCombosCargados();

    formPago.reset();
    limpiarErroresPago();

    aplicacionesPagoActuales = idsValidos.map((id) => {
        const deuda = deudasActuales.find((d) => Number(d.deu_id) === id);
        return {
            deu_id: id,
            saldo: Number(deuda.deu_saldo),
            concepto: deuda.concepto,
            descripcion: deuda.deu_descripcion
        };
    });

    renderizarListaAplicacionesPago();

    modalPago.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => listaAplicacionesPago?.querySelector('input')?.focus(), 0);
}

function renderizarListaAplicacionesPago() {
    if (!listaAplicacionesPago) return;

    if (aplicacionesPagoActuales.length === 0) {
        listaAplicacionesPago.innerHTML = '<p class="maintenance-payment-list__empty">No hay deudas seleccionadas.</p>';
        actualizarTotalPago();
        return;
    }

    listaAplicacionesPago.innerHTML = aplicacionesPagoActuales.map((a) => `
        <div class="maintenance-payment-list__item">
            <div class="maintenance-payment-list__info">
                <strong>${escaparHtml(a.concepto || '-')}</strong>
                <span>${escaparHtml(a.descripcion || '-')} · Saldo: ${formatearMonto(a.saldo)}</span>
            </div>
            <div class="maintenance-payment-list__monto">
                <input type="number" min="0.01" max="${a.saldo}" step="0.01" value="${a.saldo}" data-aplicacion-monto="${a.deu_id}" aria-label="Monto a pagar para ${escaparHtml(a.concepto || 'la deuda')}">
            </div>
        </div>
    `).join('');

    listaAplicacionesPago.querySelectorAll('[data-aplicacion-monto]').forEach((input) => {
        input.addEventListener('input', actualizarTotalPago);
    });

    actualizarTotalPago();
}

function obtenerAplicacionesDesdeFormulario() {
    if (!listaAplicacionesPago) return [];

    return Array.from(listaAplicacionesPago.querySelectorAll('[data-aplicacion-monto]')).map((input) => ({
        deu_id: Number(input.dataset.aplicacionMonto),
        monto: Number(input.value || 0)
    }));
}

function actualizarTotalPago() {
    if (!pagoTotalInfo) return;
    const total = obtenerAplicacionesDesdeFormulario().reduce((acumulado, a) => acumulado + a.monto, 0);
    pagoTotalInfo.textContent = `Total a pagar: ${formatearMonto(total)}`;
}

function cerrarModalPago() {
    if (!modalPago) return;
    modalPago.hidden = true;
    aplicacionesPagoActuales = [];
    document.body.classList.remove('maintenance-modal-open');
    if (focoAntesModal instanceof HTMLElement) focoAntesModal.focus();
}

function cambiarEstadoBotonGuardarPago(guardando) {
    if (!btnGuardarPago) return;

    btnGuardarPago.disabled = guardando;

    // Texto fijo ("Aceptar"): el título del modal ya dice "Registrar pago".
    const texto = guardando ? 'Guardando...' : 'Aceptar';
    if (textoBtnGuardarPago) textoBtnGuardarPago.textContent = texto;
    btnGuardarPago.setAttribute('title', texto);
    if (iconoBtnGuardarPago) {
        iconoBtnGuardarPago.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

async function guardarPago(evento) {
    evento.preventDefault();
    limpiarErroresPago();

    const aplicaciones = obtenerAplicacionesDesdeFormulario();

    const payload = {
        aplicaciones,
        fp_codigo: pagoFormaPago.value,
        tra_id: Number(pagoTrabajador.value || 0)
    };

    let valido = true;

    if (aplicaciones.length === 0) {
        mostrarErrorPago(null, 'errorPagoAplicaciones', 'Selecciona al menos una deuda a pagar.');
        valido = false;
    } else if (aplicaciones.some((a) => a.monto <= 0)) {
        mostrarErrorPago(null, 'errorPagoAplicaciones', 'Cada deuda debe tener un monto mayor a cero.');
        valido = false;
    }
    if (payload.fp_codigo === '') {
        mostrarErrorPago(pagoFormaPago, 'errorPagoFormaPago', 'Selecciona la forma de pago.');
        valido = false;
    }
    if (!valido) {
        mostrarMensajeFormulario(mensajeFormularioPago, 'Revisa los campos señalados.');
        return;
    }

    cambiarEstadoBotonGuardarPago(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=registrar_pago`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', Accept: 'application/json'},
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            if (resultado.errors) {
                if (resultado.errors.fp_codigo) mostrarErrorPago(pagoFormaPago, 'errorPagoFormaPago', resultado.errors.fp_codigo);

                // Errores por deuda vienen como "deuda_<id>" (ver
                // RegistrarPagoService::registrar) -- se muestran todos
                // juntos bajo la lista de aplicaciones.
                const erroresAplicacion = Object.keys(resultado.errors)
                    .filter((clave) => clave === 'aplicaciones' || clave.startsWith('deuda_'))
                    .map((clave) => resultado.errors[clave]);

                if (erroresAplicacion.length > 0) {
                    mostrarErrorPago(null, 'errorPagoAplicaciones', erroresAplicacion.join(' '));
                }
            }
            throw new Error(resultado.msg || 'No se pudo registrar el pago.');
        }

        deudasSeleccionadas.clear();
        cerrarModalPago();
        await cargarDeudasYPagos(colegiadoActual.per_id);
        await cargarColegiados();
    } catch (error) {
        console.error('Error al registrar el pago:', error);
        mostrarMensajeFormulario(mensajeFormularioPago, error.message || 'No se pudo registrar el pago.');
    } finally {
        cambiarEstadoBotonGuardarPago(false);
    }
}

function mostrarErrorPago(input, idError, mensaje) {
    input?.classList.add('is-invalid');
    const el = document.getElementById(idError);
    if (el) el.textContent = mensaje;
}

function limpiarErroresPago() {
    pagoFormaPago?.classList.remove('is-invalid');
    ['errorPagoFormaPago', 'errorPagoAplicaciones'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.textContent = '';
    });
    if (mensajeFormularioPago) {
        mensajeFormularioPago.textContent = '';
        mensajeFormularioPago.hidden = true;
    }
}

function mostrarMensajeFormulario(elemento, mensaje) {
    if (!elemento) return;
    elemento.textContent = mensaje;
    elemento.hidden = false;
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/
})();
