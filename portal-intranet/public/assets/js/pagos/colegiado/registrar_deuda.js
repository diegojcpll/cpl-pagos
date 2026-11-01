'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Pagos > Colegiado > Registrar deuda
| Lista a colegiados y externos con su saldo, permite registrarles una deuda
| y crear un deudor externo nuevo. Consume la API de Pagos del colegiado
| (listar_deudores, catalogos, crear_externo, crear_deuda).
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/pagos/colegiado/colegiados`;

let listado = [];
let filtrados = [];
let paginaActual = 1;
let registrosPorPagina = 5;
let perIdDeuda = null;
let catalogos = {conceptos_cobro: [], tipos_documento: []};
let focoAntesModal = null;

const tablaBody = document.getElementById('tablaDeudoresBody');
const totalDeudores = document.getElementById('totalDeudores');
const resumenDeudores = document.getElementById('resumenDeudores');
const buscarInput = document.getElementById('buscarDeudor');
const filtroSituacion = document.getElementById('filtroSituacionDeuda');
const filtroTipo = document.getElementById('filtroTipoDeuda');
const selectPorPagina = document.getElementById('registrosPorPaginaDeuda');

const modalDeuda = document.getElementById('modalDeuda');
const formDeuda = document.getElementById('formDeuda');
const deudaConcepto = document.getElementById('deudaConcepto');
const deudaMonto = document.getElementById('deudaMonto');
const deudaVencimiento = document.getElementById('deudaVencimiento');
const deudaDescripcion = document.getElementById('deudaDescripcion');
const deudaPeriodo = document.getElementById('deudaPeriodo');
const deudaCantidad = document.getElementById('deudaCantidad');
const resumenCuotasDeuda = document.getElementById('resumenCuotasDeuda');
let periodosExistentes = [];
const grupoDeudaPeriodo = document.getElementById('grupoDeudaPeriodo');
const grupoDeudaDescripcion = document.getElementById('grupoDeudaDescripcion');
const mensajeFormularioDeuda = document.getElementById('mensajeFormularioDeuda');
const grupoDeudaSustento = document.getElementById('grupoDeudaSustento');
const deudaSustento = document.getElementById('deudaSustento');
let deudaEsExterno = false;
const subtituloModalDeuda = document.getElementById('subtituloModalDeuda');
const btnGuardarDeuda = document.getElementById('btnGuardarDeuda');
const textoBtnGuardarDeuda = document.getElementById('textoBtnGuardarDeuda');
const iconoBtnGuardarDeuda = document.getElementById('iconoBtnGuardarDeuda');

const modalDeudor = document.getElementById('modalDeudor');
const formDeudor = document.getElementById('formDeudor');
const deudorTipoDoc = document.getElementById('deudorTipoDoc');
const deudorNroDoc = document.getElementById('deudorNroDoc');
const deudorRazonSocial = document.getElementById('deudorRazonSocial');
const deudorApePaterno = document.getElementById('deudorApePaterno');
const deudorApeMaterno = document.getElementById('deudorApeMaterno');
const deudorNombres = document.getElementById('deudorNombres');
const deudorDireccion = document.getElementById('deudorDireccion');
const grupoRazonSocial = document.getElementById('grupoRazonSocial');
const grupoApePaterno = document.getElementById('grupoApePaterno');
const grupoApeMaterno = document.getElementById('grupoApeMaterno');
const grupoNombres = document.getElementById('grupoNombres');
const grupoFechaNac = document.getElementById('grupoFechaNac');
const deudorFechaNac = document.getElementById('deudorFechaNac');
const mensajeFormularioDeudor = document.getElementById('mensajeFormularioDeudor');
const btnGuardarDeudor = document.getElementById('btnGuardarDeudor');
const textoBtnGuardarDeudor = document.getElementById('textoBtnGuardarDeudor');
const iconoBtnGuardarDeudor = document.getElementById('iconoBtnGuardarDeudor');

iniciar();

async function iniciar() {
    configurarEventos();
    await cargarCatalogos();
    await cargarDeudores();
}

/*
|--------------------------------------------------------------------------
| API
|--------------------------------------------------------------------------
*/

// GET si no hay datos; POST JSON si los hay. Lanza Error con .detalle (errors) si falla.
async function api(action, datos) {
    const esGet = datos === undefined;
    const respuesta = await fetch(`${API_URL}?action=${encodeURIComponent(action)}`, {
        method: esGet ? 'GET' : 'POST',
        headers: esGet ? {Accept: 'application/json'} : {Accept: 'application/json', 'Content-Type': 'application/json'},
        credentials: 'same-origin',
        body: esGet ? undefined : JSON.stringify(datos)
    });

    let resultado = null;
    try {
        resultado = await respuesta.json();
    } catch (e) {
        resultado = null;
    }

    if (!respuesta.ok || !resultado || !resultado.ok) {
        const error = new Error((resultado && resultado.msg) || 'Ocurrió un error inesperado.');
        error.detalle = (resultado && resultado.errors) || null;
        throw error;
    }
    return resultado;
}

/*
|--------------------------------------------------------------------------
| Utilidades de presentación
|--------------------------------------------------------------------------
*/

function normalizarTexto(valor) {
    return String(valor ?? '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').trim();
}

function importe(valor) {
    // Importe sin el símbolo: la unidad (S/) va en el encabezado de la columna
    return (Number(valor) || 0).toLocaleString('es-PE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

function formatearMonto(valor) {
    return 'S/ ' + (Number(valor) || 0).toLocaleString('es-PE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

function nombreDeudor(fila) {
    if (fila.per_razon_social) return fila.per_razon_social;
    const nombre = `${fila.per_ape_paterno || ''} ${fila.per_ape_materno || ''}, ${fila.per_nombres || ''}`.trim();
    if (nombre === ',') return fila.tipo === 'COL' ? `Colegiado #${fila.col_id}` : `Persona #${fila.per_id}`;
    return nombre;
}

function identificador(fila) {
    if (fila.tipo === 'COL') return {valor: fila.col_nro_registro_cpp || String(fila.col_id), hint: 'COLEGIADO'};
    return {valor: fila.per_nro_dociden || '-', hint: fila.tipo_dociden_abreviatura || 'DOC'};
}

function situacionDe(fila) {
    if (Number(fila.deudas_vencidas) > 0) return 'vencida';
    if (Number(fila.deudas_pendientes) > 0) return 'deuda';
    return 'aldia';
}

function chipSituacion(situacion) {
    if (situacion === 'vencida') return '<span class="status-badge status-badge--inactive">Vencida</span>';
    if (situacion === 'deuda') return '<span class="status-badge status-badge--info">Pendiente</span>';
    return '<span class="status-badge status-badge--active">Al día</span>';
}

function mostrarMensaje(elemento, texto) {
    if (!elemento) return;
    elemento.textContent = texto;
    elemento.hidden = false;
}

function ocultarMensaje(elemento) {
    if (!elemento) return;
    elemento.textContent = '';
    elemento.hidden = true;
}

function marcarError(input, idError, texto) {
    input?.classList.add('is-invalid');
    const el = document.getElementById(idError);
    if (el) el.textContent = texto;
}

function limpiarErrores(inputs, idsError, mensaje) {
    inputs.forEach((i) => i?.classList.remove('is-invalid'));
    idsError.forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.textContent = '';
    });
    ocultarMensaje(mensaje);
}

/*
|--------------------------------------------------------------------------
| Listado, filtros y paginación
|--------------------------------------------------------------------------
*/

async function cargarDeudores() {
    if (tablaBody) {
        tablaBody.innerHTML = '<tr><td colspan="7" class="maintenance-table-empty"><i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i><span>Cargando registros...</span></td></tr>';
    }

    try {
        const resultado = await api('listar_deudores');
        listado = Array.isArray(resultado.data) ? resultado.data : [];
        // Número de ID más alto primero (convención de listados del sistema).
        listado.sort((a, b) => Number(b.per_id) - Number(a.per_id));
        filtrar(false);
    } catch (error) {
        console.error('Error al cargar deudores:', error);
        if (tablaBody) {
            tablaBody.innerHTML = `<tr><td colspan="7" class="maintenance-table-empty"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>${escaparHtml(error.message)}</span></td></tr>`;
        }
    }
}

// reiniciarPagina=false se usa tras recargar datos para quedarse en la misma página.
function filtrar(reiniciarPagina = true) {
    const texto = normalizarTexto(buscarInput?.value ?? '');
    const situacion = filtroSituacion?.value ?? '';
    const tipo = filtroTipo?.value ?? '';

    filtrados = listado.filter((fila) => {
        if (tipo && fila.tipo !== tipo) return false;
        if (situacion && situacionDe(fila) !== situacion) return false;
        if (texto === '') return true;
        const ident = identificador(fila);
        const haystack = normalizarTexto(`${nombreDeudor(fila)} ${ident.valor} ${fila.col_nro_registro_cpp || ''} ${fila.per_nro_dociden || ''}`);
        return haystack.includes(texto);
    });

    if (reiniciarPagina) paginaActual = 1;
    renderizarPagina();
}

function totalPaginas() {
    if (registrosPorPagina === 'todos') return 1;
    return Math.max(1, Math.ceil(filtrados.length / Number(registrosPorPagina)));
}

function renderizarPagina() {
    const total = totalPaginas();
    if (paginaActual > total) paginaActual = total;

    let pagina = filtrados;
    let inicio = 0;
    if (registrosPorPagina !== 'todos') {
        inicio = (paginaActual - 1) * Number(registrosPorPagina);
        pagina = filtrados.slice(inicio, inicio + Number(registrosPorPagina));
    }

    renderizarTabla(pagina);
    renderizarPaginacion(total);

    if (totalDeudores) {
        totalDeudores.textContent = filtrados.length === 1 ? 'Se encontró 1 persona.' : `Se encontraron ${filtrados.length} personas.`;
    }
    if (resumenDeudores) {
        resumenDeudores.textContent = filtrados.length === 0
            ? `Mostrando 0 de ${listado.length} registros`
            : `Mostrando ${inicio + 1} a ${inicio + pagina.length} de ${filtrados.length} registros`;
    }
}

function renderizarTabla(pagina) {
    if (!tablaBody) return;

    if (pagina.length === 0) {
        tablaBody.innerHTML = '<tr><td colspan="7" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>No se encontraron resultados.</span></td></tr>';
        return;
    }

    tablaBody.innerHTML = pagina.map((fila) => {
        const ident = identificador(fila);
        const nombre = escaparHtml(nombreDeudor(fila));
        const tipo = fila.tipo === 'COL' ? escaparHtml(fila.cat_nombre || 'Colegiado') : 'Externo';

        return `
            <tr>
                <td class="column-id">${Number(fila.per_id)}</td>
                <td class="category-name">${nombre}</td>
                <td>${escaparHtml(ident.valor)}<span class="deudor-hint">${escaparHtml(ident.hint)}</span></td>
                <td><span class="status-badge status-badge--neutral">${tipo}</span></td>
                <td class="column-money">${importe(fila.saldo_pendiente)}</td>
                <td>${chipSituacion(situacionDe(fila))}</td>
                <td class="column-actions">
                    <div class="row-actions row-actions--inline">
                        <button type="button" class="row-actions-button" data-accion="nueva-deuda" data-per-id="${Number(fila.per_id)}" title="Registrar deuda" aria-label="Registrar deuda a ${nombre}">
                            <i class="fa-solid fa-file-circle-plus" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="row-actions-button" data-accion="ver-deudas" data-per-id="${Number(fila.per_id)}" title="Ver y eliminar deudas" aria-label="Ver las deudas de ${nombre}">
                            <i class="fa-solid fa-list-ul" aria-hidden="true"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }).join('');
}

function paginasVisibles(total, actual) {
    if (total <= 5) return Array.from({length: total}, (_, i) => i + 1);
    if (actual <= 3) return [1, 2, 3, '...', total];
    if (actual >= total - 2) return [1, '...', total - 2, total - 1, total];
    return [1, '...', actual, '...', total];
}

function renderizarPaginacion(total) {
    const botones = paginasVisibles(total, paginaActual).map((p) => {
        if (p === '...') return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        const activa = p === paginaActual;
        return `<button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}" data-pagination-page="${p}" ${activa ? 'aria-current="page"' : ''}>${p}</button>`;
    }).join('');

    const html = `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActual - 1}" ${paginaActual <= 1 ? 'disabled' : ''}><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
        ${botones}
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActual + 1}" ${paginaActual >= total ? 'disabled' : ''}><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;

    ['paginacionDeudaSuperior', 'paginacionDeudaInferior'].forEach((id) => {
        const contenedor = document.getElementById(id);
        if (contenedor) {
            contenedor.innerHTML = html;
            contenedor.style.display = 'flex';
        }
    });
}

/*
|--------------------------------------------------------------------------
| Catálogos (conceptos de cobro y tipos de documento)
|--------------------------------------------------------------------------
*/

async function cargarCatalogos() {
    try {
        const resultado = await api('catalogos');
        catalogos = Object.assign(catalogos, resultado.data || {});

        if (deudaConcepto) {
            deudaConcepto.innerHTML = '<option value="">Selecciona el concepto</option>'
                + (catalogos.conceptos_cobro || []).map((c) => `<option value="${Number(c.conc_id)}">${escaparHtml(c.conc_nombre)}</option>`).join('');
        }

        if (deudorTipoDoc) {
            deudorTipoDoc.innerHTML = '<option value="">Selecciona</option>'
                + (catalogos.tipos_documento || []).map((t) => `<option value="${escaparHtml(t.tipo_dociden_id)}">${escaparHtml(t.tipo_dociden_nombre)}</option>`).join('');
        }

        deudaConcepto?.addEventListener('change', () => {
            aplicarReglaDeMonto();
            alternarCuotaPorMes();
        });
        deudaPeriodo?.addEventListener('change', actualizarResumenCuotas);
        deudaCantidad?.addEventListener('change', actualizarResumenCuotas);
        deudaMonto?.addEventListener('input', actualizarResumenCuotas);

        window.CustomSelect?.refrescar();
    } catch (error) {
        console.error('Error al cargar catálogos:', error);
    }
}

/*
|--------------------------------------------------------------------------
| Modal Nueva deuda
|--------------------------------------------------------------------------
*/

/** Si el Estatuto fija el monto como % de la UIT (apelación 10 %, reincorporación 1.5 %), se precarga y no se edita. */
function aplicarReglaDeMonto() {
    const concepto = (catalogos.conceptos_cobro || []).find((c) => Number(c.conc_id) === Number(deudaConcepto?.value));
    const pct = concepto && concepto.rg_pct_uit !== null && concepto.rg_pct_uit !== undefined ? Number(concepto.rg_pct_uit) : null;
    const uit = catalogos.uit ? Number(catalogos.uit) : null;

    if (pct !== null && uit !== null) {
        deudaMonto.value = (Math.round(uit * pct) / 100).toFixed(2);
        deudaMonto.readOnly = true;
        deudaMonto.title = `${pct} % de la UIT (S/ ${uit.toLocaleString('es-PE')}) según el Estatuto`;
    } else {
        deudaMonto.readOnly = false;
        deudaMonto.title = '';
    }
}

const MESES_NOMBRE = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Setiembre', 'Octubre', 'Noviembre', 'Diciembre'];

// Cuota ordinaria de un colegiado: se elige el mes de la cuota (adelantar cuotas) en vez de escribir descripción y vencimiento.
function esCuotaOrdinariaDeColegiado() {
    const concepto = (catalogos.conceptos_cobro || []).find((c) => Number(c.conc_id) === Number(deudaConcepto?.value));
    const fila = listado.find((f) => Number(f.per_id) === perIdDeuda);

    return !!concepto && concepto.conc_codigo === 'COL-CUO-ORDI' && !!fila && fila.tipo === 'COL';
}

// Meses que se van a generar: desde el elegido, saltando los que ya tiene, tantos como la cantidad indicada.
function mesesAGenerar() {
    const desde = deudaPeriodo?.value || '';
    const cantidad = Number(deudaCantidad?.value) || 0;
    if (!/^\d{4}-\d{2}$/.test(desde) || cantidad < 1) return [];

    const [anio, mes] = desde.split('-').map(Number);
    const lista = [];
    for (let i = 0; lista.length < cantidad && i < 60; i++) {
        const f = new Date(anio, mes - 1 + i, 1);
        const periodo = `${f.getFullYear()}-${String(f.getMonth() + 1).padStart(2, '0')}`;
        if (!periodosExistentes.includes(periodo)) lista.push(f);
    }

    return lista;
}

function actualizarResumenCuotas() {
    if (!resumenCuotasDeuda || !grupoDeudaPeriodo || grupoDeudaPeriodo.hidden) return;

    const meses = mesesAGenerar();
    if (meses.length === 0) {
        resumenCuotasDeuda.textContent = '';
        return;
    }

    const nombre = (f) => `${MESES_NOMBRE[f.getMonth()]} ${f.getFullYear()}`;
    const monto = Number(deudaMonto.value) || 0;
    const rango = meses.length === 1 ? nombre(meses[0]) : `${nombre(meses[0])} a ${nombre(meses[meses.length - 1])}`;
    resumenCuotasDeuda.textContent = `Se generarán ${meses.length} ${meses.length === 1 ? 'cuota' : 'cuotas'}: ${rango}`
        + (monto > 0 ? ` · ${formatearMonto(monto * meses.length)} en total.` : '.')
        + ' Cada una vence el último día de su mes.';
}

function restablecerCuotaPorMes() {
    if (grupoDeudaPeriodo) grupoDeudaPeriodo.hidden = true;
    if (grupoDeudaDescripcion) grupoDeudaDescripcion.hidden = false;
    deudaVencimiento.closest('.maintenance-form__group').hidden = false;
    if (deudaPeriodo) deudaPeriodo.innerHTML = '';
    if (deudaCantidad) deudaCantidad.innerHTML = '';
    if (resumenCuotasDeuda) resumenCuotasDeuda.textContent = '';
    periodosExistentes = [];
    const etiqueta = document.getElementById('etiquetaDeudaMonto');
    if (etiqueta) etiqueta.innerHTML = 'Monto <span class="maintenance-form__required">*</span>';
}
async function alternarCuotaPorMes() {
    if (!esCuotaOrdinariaDeColegiado()) {
        restablecerCuotaPorMes();
        return;
    }

    let existentes = [];
    try {
        const resultado = await api('periodos_cuota', undefined, `&per_id=${encodeURIComponent(perIdDeuda)}`);
        existentes = Array.isArray(resultado.data?.periodos) ? resultado.data.periodos : [];
        if (resultado.data?.cuota_mensual) deudaMonto.value = Number(resultado.data.cuota_mensual).toFixed(2);
    } catch (error) {
        mostrarMensaje(mensajeFormularioDeuda, error.message || 'No se pudo consultar las cuotas del colegiado.');
        restablecerCuotaPorMes();
        return;
    }

    // Del mes vigente hasta 24 meses más; los que ya tienen cuota quedan marcados y no se pueden elegir.
    const hoy = new Date();
    const opciones = [];
    for (let i = 0; i <= 24; i++) {
        const f = new Date(hoy.getFullYear(), hoy.getMonth() + i, 1);
        const periodo = `${f.getFullYear()}-${String(f.getMonth() + 1).padStart(2, '0')}`;
        const ya = existentes.includes(periodo);
        opciones.push(`<option value="${periodo}" ${ya ? 'disabled' : ''}>${MESES_NOMBRE[f.getMonth()]} ${f.getFullYear()}${ya ? ' (ya generada)' : ''}${i === 0 ? ' · mes vigente' : ''}</option>`);
    }

    periodosExistentes = existentes;
    deudaPeriodo.innerHTML = opciones.join('');
    const libre = Array.from(deudaPeriodo.options).find((o) => !o.disabled);
    deudaPeriodo.value = libre ? libre.value : '';
    deudaCantidad.innerHTML = Array.from({length: 12}, (_, i) => `<option value="${i + 1}">${i + 1} ${i === 0 ? 'cuota' : 'cuotas'}</option>`).join('');
    deudaCantidad.value = '1';

    grupoDeudaPeriodo.hidden = false;
    grupoDeudaDescripcion.hidden = true;
    // El vencimiento lo fija el sistema (último día de cada mes): no se pide
    deudaVencimiento.closest('.maintenance-form__group').hidden = true;
    const etiqueta = document.getElementById('etiquetaDeudaMonto');
    if (etiqueta) etiqueta.innerHTML = 'Monto por cuota <span class="maintenance-form__required">*</span>';
    actualizarResumenCuotas();
    window.CustomSelect?.refrescar();
}

function abrirModalDeuda(perId, nombreConocido = '') {
    const fila = listado.find((f) => Number(f.per_id) === perId);
    const nombre = fila ? nombreDeudor(fila) : nombreConocido;

    perIdDeuda = perId;
    focoAntesModal = document.activeElement;
    // Externo (o recién creado, que aún no figura en el listado): pide sustento y queda por aprobar
    deudaEsExterno = !fila || fila.tipo !== 'COL';

    formDeuda.reset();
    restablecerCuotaPorMes();
    // Vencimiento obligatorio: por defecto a 30 días y nunca antes de hoy
    const hoyLocal = new Date(Date.now() - new Date().getTimezoneOffset() * 60000);
    deudaVencimiento.min = hoyLocal.toISOString().slice(0, 10);
    deudaVencimiento.value = new Date(hoyLocal.getTime() + 30 * 86400000).toISOString().slice(0, 10);
    if (grupoDeudaSustento) grupoDeudaSustento.hidden = !deudaEsExterno;
    deudaMonto.readOnly = false;
    deudaMonto.title = '';
    limpiarErrores([deudaConcepto, deudaMonto, deudaDescripcion, deudaVencimiento, deudaSustento],
        ['errorDeudaConcepto', 'errorDeudaMonto', 'errorDeudaDescripcion', 'errorDeudaPeriodo', 'errorDeudaVencimiento', 'errorDeudaSustento'], mensajeFormularioDeuda);

    if (subtituloModalDeuda) {
        subtituloModalDeuda.textContent = nombre ? `Deuda para ${nombre}.` : 'Registra un concepto pendiente de cobro.';
    }

    modalDeuda.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => deudaConcepto?.focus(), 0);
}

/*
|--------------------------------------------------------------------------
| Modal Deudas de la persona (ver y eliminar)
|--------------------------------------------------------------------------
*/

let perIdVerDeudas = null;

async function cargarDeudasDePersona() {
    const cuerpo = document.getElementById('tablaVerDeudasBody');
    cuerpo.innerHTML = '<tr><td colspan="7" class="maintenance-table-empty"><i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i><span>Cargando deudas...</span></td></tr>';

    const respuesta = await fetch(`${API_URL}?action=listar_por_colegiado&per_id=${perIdVerDeudas}`, {headers: {Accept: 'application/json'}, credentials: 'same-origin'});
    const resultado = await respuesta.json().catch(() => null);
    if (!respuesta.ok || !resultado || !resultado.ok) throw new Error((resultado && resultado.msg) || 'No se pudieron cargar las deudas.');

    const deudas = resultado.data.deudas || [];
    if (deudas.length === 0) {
        cuerpo.innerHTML = '<tr><td colspan="7" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>Esta persona no tiene deudas registradas.</span></td></tr>';
        return;
    }

    cuerpo.innerHTML = deudas.map((d) => {
        const concepto = escaparHtml(d.concepto || 'Deuda');
        // Sin pagos aplicados = el saldo sigue igual al monto original (el servidor lo vuelve a comprobar)
        const sinPagos = Math.abs(Number(d.deu_saldo) - Number(d.deu_monto_original)) < 0.005;
        const accion = !window.puedeEliminarDeuda
            ? '-'
            : (sinPagos
                ? `<button type="button" class="row-actions-button" data-accion="eliminar-deuda" data-deu-id="${Number(d.deu_id)}" data-texto="${concepto} de ${formatearMonto(d.deu_monto_original)}" title="Eliminar deuda" aria-label="Eliminar la deuda de ${concepto}"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>`
                : '<span class="deudor-hint" title="Tiene pagos aplicados: para quitarla hay que extornar el pago">Tiene pagos</span>');

        return `
            <tr>
                <td class="category-name">${concepto}</td>
                <td>${escaparHtml(d.deu_descripcion || '-')}</td>
                <td class="col-center">${escaparHtml(d.fecha_vencimiento ? String(d.fecha_vencimiento).slice(0, 10).split('-').reverse().join('/') : '-')}</td>
                <td class="column-money">${importe(d.deu_monto_original)}</td>
                <td class="column-money">${importe(d.deu_saldo)}</td>
                <td class="col-center"><span class="status-badge ${d.pendiente ? 'status-badge--info' : 'status-badge--active'}">${escaparHtml(d.estado_texto)}</span></td>
                <td class="column-actions">${accion}</td>
            </tr>`;
    }).join('');
}

async function abrirModalVerDeudas(perId) {
    const fila = listado.find((f) => Number(f.per_id) === perId);
    perIdVerDeudas = perId;
    focoAntesModal = document.activeElement;
    document.getElementById('tituloModalVerDeudas').textContent = fila ? `Deudas de ${nombreDeudor(fila)}` : 'Deudas';
    ocultarMensaje(document.getElementById('mensajeVerDeudas'));
    document.getElementById('modalVerDeudas').hidden = false;
    document.body.classList.add('maintenance-modal-open');

    try {
        await cargarDeudasDePersona();
    } catch (error) {
        mostrarMensaje(document.getElementById('mensajeVerDeudas'), error.message);
    }
}

function cerrarModalVerDeudas() {
    const modal = document.getElementById('modalVerDeudas');
    if (!modal || modal.hidden) return;
    modal.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    if (focoAntesModal instanceof HTMLElement) focoAntesModal.focus();
}

async function eliminarDeuda(deuId, texto) {
    const confirmado = await window.cplConfirmar({
        titulo: 'Eliminar deuda',
        mensaje: `Se eliminará la deuda ${texto}. Esta acción no se puede deshacer.`,
        textoAceptar: 'Eliminar',
        icono: 'fa-trash-can',
        variante: 'peligro',
    });
    if (!confirmado) return;

    const mensaje = document.getElementById('mensajeVerDeudas');
    ocultarMensaje(mensaje);
    try {
        await api('eliminar_deuda', {deu_id: deuId});
        await cargarDeudasDePersona();
        await cargarDeudores();
        if (typeof window.cplToast === 'function') window.cplToast('Deuda eliminada correctamente.');
    } catch (error) {
        mostrarMensaje(mensaje, error.message || 'No se pudo eliminar la deuda.');
    }
}

function cerrarModalDeuda() {
    if (!modalDeuda || modalDeuda.hidden) return;
    modalDeuda.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    if (focoAntesModal instanceof HTMLElement) focoAntesModal.focus();
}

function estadoBotonGuardar(boton, texto, icono, guardando) {
    if (!boton) return;
    boton.disabled = guardando;
    const etiqueta = guardando ? 'Guardando...' : 'Aceptar';
    if (texto) texto.textContent = etiqueta;
    boton.setAttribute('title', etiqueta);
    if (icono) icono.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
}

async function guardarDeuda(evento) {
    evento.preventDefault();
    limpiarErrores([deudaConcepto, deudaMonto, deudaDescripcion, deudaVencimiento, deudaSustento],
        ['errorDeudaConcepto', 'errorDeudaMonto', 'errorDeudaDescripcion', 'errorDeudaPeriodo', 'errorDeudaVencimiento', 'errorDeudaSustento'], mensajeFormularioDeuda);

    const payload = {
        ds_sustento: deudaEsExterno && deudaSustento ? deudaSustento.value.trim() : '',
        per_id: perIdDeuda,
        conc_id: Number(deudaConcepto.value || 0),
        deu_monto_original: Number(deudaMonto.value || 0),
        deu_fecha_vencimiento: deudaVencimiento.value || '',
        deu_descripcion: deudaDescripcion.value.trim(),
        periodo: grupoDeudaPeriodo && !grupoDeudaPeriodo.hidden ? deudaPeriodo.value : '',
        cantidad: grupoDeudaPeriodo && !grupoDeudaPeriodo.hidden ? Number(deudaCantidad.value || 1) : 1
    };

    let valido = true;
    if (payload.conc_id <= 0) {
        marcarError(deudaConcepto, 'errorDeudaConcepto', 'Selecciona el concepto de cobro.');
        valido = false;
    }
    if (!(payload.deu_monto_original > 0)) {
        marcarError(deudaMonto, 'errorDeudaMonto', 'Ingresa un monto mayor a cero.');
        valido = false;
    }
    if (payload.periodo === '' && (payload.deu_fecha_vencimiento === '' || payload.deu_fecha_vencimiento < deudaVencimiento.min)) {
        marcarError(deudaVencimiento, 'errorDeudaVencimiento', payload.deu_fecha_vencimiento === ''
            ? 'Ingresa la fecha de vencimiento.' : 'La fecha de vencimiento no puede ser anterior a hoy.');
        valido = false;
    }
    if (deudaEsExterno && payload.ds_sustento.length < 15) {
        marcarError(deudaSustento, 'errorDeudaSustento', payload.ds_sustento === ''
            ? 'Escribe el sustento: por qué se le cobra a esta persona.'
            : 'El sustento es muy corto: detalla el motivo (mínimo 15 caracteres).');
        valido = false;
    }
    if (grupoDeudaPeriodo && !grupoDeudaPeriodo.hidden && payload.periodo === '') {
        marcarError(deudaPeriodo, 'errorDeudaPeriodo', 'No quedan meses disponibles: ya tiene generadas todas las cuotas.');
        valido = false;
    }
    if (!valido) {
        mostrarMensaje(mensajeFormularioDeuda, 'Revisa los campos señalados.');
        return;
    }

    estadoBotonGuardar(btnGuardarDeuda, textoBtnGuardarDeuda, iconoBtnGuardarDeuda, true);

    try {
        const resultado = await api('crear_deuda', payload);
        cerrarModalDeuda();
        await cargarDeudores();
        if (payload.periodo !== '') {
            window.cplAvisar({titulo: 'Cuotas generadas', mensaje: resultado.msg || 'Cuotas generadas correctamente.', variante: 'ok', icono: 'fa-circle-check'});
        }
    } catch (error) {
        console.error('Error al registrar la deuda:', error);
        const d = error.detalle || {};
        if (d.conc_id) marcarError(deudaConcepto, 'errorDeudaConcepto', d.conc_id);
        if (d.periodo) marcarError(deudaPeriodo, 'errorDeudaPeriodo', d.periodo);
        if (d.deu_monto_original) marcarError(deudaMonto, 'errorDeudaMonto', d.deu_monto_original);
        if (d.deu_descripcion) marcarError(deudaDescripcion, 'errorDeudaDescripcion', d.deu_descripcion);
        if (d.deu_fecha_vencimiento) marcarError(deudaVencimiento, 'errorDeudaVencimiento', d.deu_fecha_vencimiento);
        if (d.ds_sustento) marcarError(deudaSustento, 'errorDeudaSustento', d.ds_sustento);
        mostrarMensaje(mensajeFormularioDeuda, error.message || 'No se pudo registrar la deuda.');
    } finally {
        estadoBotonGuardar(btnGuardarDeuda, textoBtnGuardarDeuda, iconoBtnGuardarDeuda, false);
    }
}

/*
|--------------------------------------------------------------------------
| Modal Nuevo deudor externo
|--------------------------------------------------------------------------
*/

const CAMPOS_DEUDOR = () => [deudorTipoDoc, deudorNroDoc, deudorRazonSocial, deudorApePaterno, deudorApeMaterno, deudorNombres, deudorFechaNac];
const ERRORES_DEUDOR = ['errorDeudorTipoDoc', 'errorDeudorNroDoc', 'errorDeudorRazonSocial', 'errorDeudorApePaterno', 'errorDeudorApeMaterno', 'errorDeudorNombres', 'errorDeudorFechaNac'];

function esTipoRuc() {
    const tipo = (catalogos.tipos_documento || []).find((t) => String(t.tipo_dociden_id) === String(deudorTipoDoc?.value));
    return !!tipo && /ruc/i.test(`${tipo.tipo_dociden_nombre || ''} ${tipo.tipo_dociden_abreviatura || ''}`);
}

// RUC => razón social; cualquier otro documento => apellidos y nombres.
function alternarCamposPorTipo() {
    const ruc = esTipoRuc();
    if (grupoRazonSocial) grupoRazonSocial.hidden = !ruc;
    [grupoApePaterno, grupoApeMaterno, grupoNombres, grupoFechaNac].forEach((g) => {
        if (g) g.hidden = ruc;
    });
}

function abrirModalDeudor() {
    focoAntesModal = document.activeElement;
    formDeudor.reset();
    limpiarErrores(CAMPOS_DEUDOR(), ERRORES_DEUDOR, mensajeFormularioDeudor);
    alternarCamposPorTipo();

    modalDeudor.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => deudorTipoDoc?.focus(), 0);
}

function cerrarModalDeudor() {
    if (!modalDeudor || modalDeudor.hidden) return;
    modalDeudor.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    if (focoAntesModal instanceof HTMLElement) focoAntesModal.focus();
}

async function guardarDeudor(evento) {
    evento.preventDefault();
    limpiarErrores(CAMPOS_DEUDOR(), ERRORES_DEUDOR, mensajeFormularioDeudor);

    const ruc = esTipoRuc();
    const payload = {
        tipo_persona: ruc ? 'E' : 'N',
        tipo_dociden_id: deudorTipoDoc.value,
        nro_dociden: deudorNroDoc.value.trim(),
        razon_social: ruc ? deudorRazonSocial.value.trim() : '',
        ape_paterno: ruc ? '' : deudorApePaterno.value.trim(),
        ape_materno: ruc ? '' : deudorApeMaterno.value.trim(),
        nombres: ruc ? '' : deudorNombres.value.trim(),
        fecha_nacimiento: ruc ? '' : deudorFechaNac.value,
        direccion: deudorDireccion.value.trim()
    };

    let valido = true;
    if (payload.tipo_dociden_id === '') {
        marcarError(deudorTipoDoc, 'errorDeudorTipoDoc', 'Selecciona el tipo de documento.');
        valido = false;
    }
    if (payload.nro_dociden === '') {
        marcarError(deudorNroDoc, 'errorDeudorNroDoc', 'Ingresa el número de documento.');
        valido = false;
    }
    if (ruc && payload.razon_social === '') {
        marcarError(deudorRazonSocial, 'errorDeudorRazonSocial', 'Ingresa la razón social.');
        valido = false;
    }
    if (!ruc) {
        // Las mismas reglas que «Datos generales de personas» (PersonaValidator)
        const soloLetras = /^\p{L}[\p{L}\p{M}\s'.\-]*$/u;
        [[deudorApePaterno, 'errorDeudorApePaterno', payload.ape_paterno, 'el apellido paterno'],
         [deudorApeMaterno, 'errorDeudorApeMaterno', payload.ape_materno, 'el apellido materno'],
         [deudorNombres, 'errorDeudorNombres', payload.nombres, 'los nombres']].forEach(([campo, idError, valor, etiqueta]) => {
            if (valor === '') {
                marcarError(campo, idError, `Ingresa ${etiqueta}.`);
                valido = false;
            } else if (valor.length < 2 || !soloLetras.test(valor)) {
                marcarError(campo, idError, 'Solo se permiten letras, espacios, apóstrofo, guion y punto (mínimo 2).');
                valido = false;
            }
        });
    }
    if (!ruc && payload.fecha_nacimiento === '') {
        marcarError(deudorFechaNac, 'errorDeudorFechaNac', 'Ingresa la fecha de nacimiento.');
        valido = false;
    } else if (!ruc && payload.fecha_nacimiento > new Date().toISOString().slice(0, 10)) {
        marcarError(deudorFechaNac, 'errorDeudorFechaNac', 'La fecha de nacimiento no puede ser futura.');
        valido = false;
    }
    if (!valido) {
        mostrarMensaje(mensajeFormularioDeudor, 'Revisa los campos señalados.');
        return;
    }

    estadoBotonGuardar(btnGuardarDeudor, textoBtnGuardarDeudor, iconoBtnGuardarDeudor, true);

    try {
        const resultado = await api('crear_externo', payload);
        const perId = Number(resultado.data?.per_id || 0);

        cerrarModalDeudor();
        await cargarDeudores();
        // Siguiente paso natural: registrarle su primera deuda.
        // (un externo sin deudas todavía no aparece en el listado, por eso se pasa el nombre).
        if (perId > 0) {
            abrirModalDeuda(perId, ruc ? payload.razon_social : `${payload.ape_paterno} ${payload.ape_materno}, ${payload.nombres}`.trim());
        }
    } catch (error) {
        console.error('Error al crear el deudor externo:', error);
        const d = error.detalle || {};
        if (d.tipo_dociden_id) marcarError(deudorTipoDoc, 'errorDeudorTipoDoc', d.tipo_dociden_id);
        if (d.per_nro_dociden) marcarError(deudorNroDoc, 'errorDeudorNroDoc', d.per_nro_dociden);
        if (d.per_razon_social) marcarError(deudorRazonSocial, 'errorDeudorRazonSocial', d.per_razon_social);
        if (d.per_ape_paterno) marcarError(deudorApePaterno, 'errorDeudorApePaterno', d.per_ape_paterno);
        if (d.per_ape_materno) marcarError(deudorApeMaterno, 'errorDeudorApeMaterno', d.per_ape_materno);
        if (d.per_nombres) marcarError(deudorNombres, 'errorDeudorNombres', d.per_nombres);
        if (d.per_fecha_nacimiento) marcarError(deudorFechaNac, 'errorDeudorFechaNac', d.per_fecha_nacimiento);
        mostrarMensaje(mensajeFormularioDeudor, error.message || 'No se pudo registrar al deudor.');
    } finally {
        estadoBotonGuardar(btnGuardarDeudor, textoBtnGuardarDeudor, iconoBtnGuardarDeudor, false);
    }
}

/*
|--------------------------------------------------------------------------
| Eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    buscarInput?.addEventListener('input', () => filtrar());
    filtroSituacion?.addEventListener('change', () => filtrar());
    filtroTipo?.addEventListener('change', () => filtrar());

    document.getElementById('btnLimpiarFiltrosDeudor')?.addEventListener('click', () => {
        if (buscarInput) buscarInput.value = '';
        if (filtroSituacion) filtroSituacion.value = '';
        if (filtroTipo) filtroTipo.value = '';
        window.CustomSelect?.refrescar();
        filtrar();
    });

    selectPorPagina?.addEventListener('change', () => {
        const valor = String(selectPorPagina.value);
        registrosPorPagina = valor === 'todos' ? 'todos' : Number(valor);
        paginaActual = 1;
        renderizarPagina();
    });

    document.addEventListener('click', (evento) => {
        const pagina = evento.target.closest('[data-pagination-page]');
        if (pagina) {
            if (pagina.disabled) return;
            const destino = Number(pagina.dataset.paginationPage);
            if (destino >= 1 && destino <= totalPaginas() && destino !== paginaActual) {
                paginaActual = destino;
                renderizarPagina();
            }
            return;
        }

        const nueva = evento.target.closest('[data-accion="nueva-deuda"]');
        if (nueva) abrirModalDeuda(Number(nueva.dataset.perId));

        const ver = evento.target.closest('[data-accion="ver-deudas"]');
        if (ver) abrirModalVerDeudas(Number(ver.dataset.perId));

        const eliminar = evento.target.closest('[data-accion="eliminar-deuda"]');
        if (eliminar) eliminarDeuda(Number(eliminar.dataset.deuId), eliminar.dataset.texto || 'esta deuda');

        if (evento.target.closest('[data-close-modal="ver-deudas"]')) cerrarModalVerDeudas();
    });

    document.getElementById('btnNuevoDeudor')?.addEventListener('click', abrirModalDeudor);

    document.getElementById('btnCerrarModalDeuda')?.addEventListener('click', cerrarModalDeuda);
    document.getElementById('btnCancelarDeuda')?.addEventListener('click', cerrarModalDeuda);
    modalDeuda?.addEventListener('click', (e) => {
        if (e.target.closest('[data-close-modal="deuda"]')) cerrarModalDeuda();
    });
    formDeuda?.addEventListener('submit', guardarDeuda);

    document.getElementById('btnCerrarModalDeudor')?.addEventListener('click', cerrarModalDeudor);
    document.getElementById('btnCancelarDeudor')?.addEventListener('click', cerrarModalDeudor);
    modalDeudor?.addEventListener('click', (e) => {
        if (e.target.closest('[data-close-modal="deudor"]')) cerrarModalDeudor();
    });
    formDeudor?.addEventListener('submit', guardarDeudor);
    deudorTipoDoc?.addEventListener('change', alternarCamposPorTipo);

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') return;
        if (modalDeudor && !modalDeudor.hidden) {
            cerrarModalDeudor();
        } else if (modalDeuda && !modalDeuda.hidden) {
            cerrarModalDeuda();
        } else {
            cerrarModalVerDeudas();
        }
    });
}
})();
