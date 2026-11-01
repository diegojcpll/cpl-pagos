'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Pagos > Colegiado > Registrar pago
| Lista deudores, muestra su estado de cuenta y registra un pago que cubre
| una o varias deudas (con importe parcial por deuda). Consume la API de
| Pagos del colegiado (listar_deudores, catalogos, listar_por_colegiado,
| registrar_pago).
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/pagos/colegiado/colegiados`;

let listado = [];
let filtrados = [];
let paginaActual = 1;
let registrosPorPagina = 5;
let perIdPago = null;
let deudasModal = [];
let focoAntesModal = null;
let cuotaMensual = 0;
let nombreResponsable = '';

const tablaBody = document.getElementById('tablaDeudoresPagoBody');
const totalDeudores = document.getElementById('totalDeudoresPago');
const resumenDeudores = document.getElementById('resumenDeudoresPago');
const buscarInput = document.getElementById('buscarDeudorPago');
const filtroSituacion = document.getElementById('filtroSituacionPago');
const filtroTipo = document.getElementById('filtroTipoPago');
const selectPorPagina = document.getElementById('registrosPorPaginaPago');

const modalPago = document.getElementById('modalPago');
const formPago = document.getElementById('formPago');
const descripcionModalPago = document.getElementById('descripcionModalPago');
const listaDeudasPago = document.getElementById('listaDeudasPago');
const checkTodas = document.getElementById('checkTodasDeudasPago');
const pagoTotalInfo = document.getElementById('pagoTotalInfo');
const pagoFormaPago = document.getElementById('pagoFormaPago');
const pagoRegistradoPor = document.getElementById('pagoRegistradoPor');
const pagoVoucher = document.getElementById('pagoVoucher');
const pagoAdelanto = document.getElementById('pagoAdelanto');
const grupoPagoAdelanto = document.getElementById('grupoPagoAdelanto');
const pagoReferencia = document.getElementById('pagoReferencia');
const mensajeFormularioPago = document.getElementById('mensajeFormularioPago');
const btnGuardarPago = document.getElementById('btnGuardarPago');
const textoBtnGuardarPago = document.getElementById('textoBtnGuardarPago');
const iconoBtnGuardarPago = document.getElementById('iconoBtnGuardarPago');

const modalEstadoCuenta = document.getElementById('modalEstadoCuenta');

iniciar();

async function iniciar() {
    configurarEventos();
    await cargarCatalogos();
    await cargarDeudores();

    // ?per_id=N (por ejemplo desde Recalcular habilitación): abre directo el pago de esa persona.
    const perId = parseInt(new URLSearchParams(window.location.search).get('per_id') || '', 10);
    if (perId > 0) {
        const fila = listado.find((f) => Number(f.per_id) === perId);
        if (fila && buscarInput) {
            buscarInput.value = identificador(fila).valor;
            filtrar();
        }
        abrirModalPago(perId);
    }
}

/*
|--------------------------------------------------------------------------
| API
|--------------------------------------------------------------------------
*/

// GET si no hay datos; POST JSON si los hay. Lanza Error con .detalle (errors) si falla.
async function api(action, datos, extraQuery = '') {
    const esGet = datos === undefined;
    const respuesta = await fetch(`${API_URL}?action=${encodeURIComponent(action)}${extraQuery}`, {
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

// POST multipart (para adjuntar el voucher). Mismo manejo de errores que api().
async function apiConArchivo(action, formData) {
    const respuesta = await fetch(`${API_URL}?action=${encodeURIComponent(action)}`, {
        method: 'POST',
        headers: {Accept: 'application/json'},
        credentials: 'same-origin',
        body: formData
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

// "dd/mm/aaaa" -> número ordenable; sin fecha va al final.
function claveFecha(fecha) {
    const m = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(fecha || '');
    return m ? Date.UTC(Number(m[3]), Number(m[2]) - 1, Number(m[1])) : 8.64e15;
}

function mostrarMensaje(elemento, texto) {
    if (!elemento) return;
    elemento.textContent = texto;
    elemento.hidden = false;
}

function limpiarErroresPago() {
    pagoFormaPago?.classList.remove('is-invalid');
    pagoVoucher?.classList.remove('is-invalid');
    pagoAdelanto?.classList.remove('is-invalid');
    ['errorPagoFormaPago', 'errorPagoAplicaciones', 'errorPagoVoucher', 'errorPagoAdelanto'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.textContent = '';
    });
    if (mensajeFormularioPago) {
        mensajeFormularioPago.textContent = '';
        mensajeFormularioPago.hidden = true;
    }
}

function marcarError(input, idError, texto) {
    input?.classList.add('is-invalid');
    const el = document.getElementById(idError);
    if (el) el.textContent = texto;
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
        const tienePendiente = Number(fila.deudas_pendientes) > 0 || fila.tipo === 'COL';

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
                        <button type="button" class="row-actions-button row-actions-button--activate" data-accion="registrar-pago" data-per-id="${Number(fila.per_id)}" title="${tienePendiente ? 'Registrar pago' : 'No tiene deudas pendientes'}" aria-label="Registrar pago de ${nombre}" ${tienePendiente ? '' : 'disabled'}>
                            <i class="fa-solid fa-hand-holding-dollar" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="row-actions-button" data-accion="estado-cuenta" data-per-id="${Number(fila.per_id)}" title="Ver estado de cuenta" aria-label="Ver estado de cuenta de ${nombre}">
                            <i class="fa-regular fa-eye" aria-hidden="true"></i>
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

    ['paginacionPagoSuperior', 'paginacionPagoInferior'].forEach((id) => {
        const contenedor = document.getElementById(id);
        if (contenedor) {
            contenedor.innerHTML = html;
            contenedor.style.display = 'flex';
        }
    });
}

/*
|--------------------------------------------------------------------------
| Catálogos (formas de pago y trabajadores)
|--------------------------------------------------------------------------
*/

async function cargarCatalogos() {
    try {
        const resultado = await api('catalogos');
        const formas = Array.isArray(resultado.data?.formas_pago) ? resultado.data.formas_pago : [];
        cuotaMensual = Number(resultado.data?.cuota_mensual) || 0;
        nombreResponsable = resultado.data?.usuario_actual?.nombre || '';

        if (pagoFormaPago) {
            pagoFormaPago.innerHTML = '<option value="">Selecciona la forma de pago</option>'
                + formas.map((f) => `<option value="${escaparHtml(f.fp_codigo)}">${escaparHtml(f.fp_nombre)}</option>`).join('');
        }
        if (pagoRegistradoPor) pagoRegistradoPor.value = nombreResponsable;
        if (pagoAdelanto) {
            pagoAdelanto.innerHTML = '<option value="0">Ningún mes</option>'
                + Array.from({length: 12}, (_, i) => `<option value="${i + 1}">${i + 1} ${i === 0 ? 'mes' : 'meses'}</option>`).join('');
        }

        window.CustomSelect?.refrescar();
    } catch (error) {
        console.error('Error al cargar catálogos:', error);
    }
}

/*
|--------------------------------------------------------------------------
| Modal Registrar pago
|--------------------------------------------------------------------------
*/

async function abrirModalPago(perId) {
    const fila = listado.find((f) => Number(f.per_id) === perId);

    let deudas = [];
    try {
        const resultado = await api('listar_por_colegiado', undefined, `&per_id=${encodeURIComponent(perId)}`);
        deudas = (Array.isArray(resultado.data?.deudas) ? resultado.data.deudas : []).filter((d) => d.pendiente);
    } catch (error) {
        console.error('Error al cargar las deudas:', error);
        window.cplAvisar({titulo: 'No se pudieron cargar las deudas', mensaje: error.message, variante: 'peligro', icono: 'fa-triangle-exclamation'});
        return;
    }

    const esColegiado = Boolean(fila && fila.tipo === 'COL');

    if (deudas.length === 0 && !esColegiado) {
        window.cplAvisar({titulo: 'Sin deudas pendientes', mensaje: 'Esta persona no tiene deudas pendientes de pago.', icono: 'fa-circle-info'});
        return;
    }

    // Más antigua primero: es el orden en que conviene cubrirlas.
    deudas.sort((a, b) => claveFecha(a.fecha_vencimiento) - claveFecha(b.fecha_vencimiento));

    perIdPago = perId;
    deudasModal = deudas;
    focoAntesModal = document.activeElement;

    formPago.reset();
    limpiarErroresPago();
    // reset() borra el valor puesto por script: «Registrado por» siempre es el usuario con la sesión abierta
    if (pagoRegistradoPor) pagoRegistradoPor.value = nombreResponsable;
    if (grupoPagoAdelanto) grupoPagoAdelanto.hidden = !esColegiado;
    if (pagoAdelanto) pagoAdelanto.value = '0';

    if (descripcionModalPago) {
        descripcionModalPago.textContent = fila
            ? `${nombreDeudor(fila)}. ${deudas.length === 0 ? 'No tiene deudas pendientes: puedes registrar cuotas por adelantado.' : 'Marca las deudas que cubre este pago.'}`
            : 'Marca las deudas que cubre este pago.';
    }

    renderizarListaDeudas();

    modalPago.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => listaDeudasPago?.querySelector('input[type="checkbox"]')?.focus(), 0);
}

function cerrarModalPago() {
    if (!modalPago || modalPago.hidden) return;
    modalPago.hidden = true;
    deudasModal = [];
    document.body.classList.remove('maintenance-modal-open');
    if (focoAntesModal instanceof HTMLElement) focoAntesModal.focus();
}

function renderizarListaDeudas() {
    if (!listaDeudasPago) return;

    if (deudasModal.length === 0) {
        listaDeudasPago.innerHTML = '<p class="maintenance-form__help">Sin deudas pendientes.</p>';
        recalcularTotal();
        return;
    }

    listaDeudasPago.innerHTML = deudasModal.map((d) => {
        const saldo = Number(d.deu_saldo) || 0;
        const concepto = escaparHtml(d.concepto || d.deu_descripcion || 'Concepto');
        const detalle = [d.deu_descripcion && d.concepto ? escaparHtml(d.deu_descripcion) : '', `Vence: ${escaparHtml(d.fecha_vencimiento || '-')}`, `Saldo: ${formatearMonto(saldo)}`]
            .filter(Boolean).join(' · ');

        return `
            <div class="maintenance-payment-list__item" data-deu-id="${Number(d.deu_id)}">
                <label class="maintenance-payment-list__marca">
                    <input type="checkbox" data-deuda-check aria-label="Seleccionar la deuda de ${concepto}">
                    <span class="maintenance-payment-list__info">
                        <strong>${concepto}</strong>
                        <span>${detalle}</span>
                    </span>
                </label>
                <div class="maintenance-payment-list__monto">
                    <input type="number" min="0.01" max="${saldo.toFixed(2)}" step="0.01" value="${saldo.toFixed(2)}" data-deuda-monto aria-label="Monto a pagar de ${concepto}" disabled>
                </div>
            </div>
        `;
    }).join('');

    recalcularTotal();
}

function filasModal() {
    return Array.from(listaDeudasPago?.querySelectorAll('.maintenance-payment-list__item') ?? []);
}

// Habilita el importe solo de las deudas marcadas, suma el total y sincroniza "Seleccionar todas".
function recalcularTotal() {
    let total = 0;
    const filas = filasModal();

    filas.forEach((fila) => {
        const marcada = fila.querySelector('[data-deuda-check]').checked;
        const monto = fila.querySelector('[data-deuda-monto]');
        monto.disabled = !marcada;
        if (marcada) total += Number(monto.value) || 0;
    });

    const mesesAdelanto = Number(pagoAdelanto?.value) || 0;
    const adelanto = mesesAdelanto * cuotaMensual;
    total += adelanto;

    if (pagoTotalInfo) {
        pagoTotalInfo.textContent = `Total a pagar: ${formatearMonto(total)}`
            + (mesesAdelanto > 0 ? ` (incluye ${mesesAdelanto} ${mesesAdelanto === 1 ? 'mes' : 'meses'} por adelantado, según la cuota vigente)` : '');
    }

    if (checkTodas) {
        const marcadas = filas.filter((f) => f.querySelector('[data-deuda-check]').checked).length;
        checkTodas.checked = filas.length > 0 && marcadas === filas.length;
        checkTodas.indeterminate = marcadas > 0 && marcadas < filas.length;
    }
}

// Al marcar una deuda se marcan las anteriores (más antiguas); al desmarcar, las posteriores.
function alCambiarCheckDeuda(check) {
    const checks = filasModal().map((f) => f.querySelector('[data-deuda-check]'));
    const indice = checks.indexOf(check);

    checks.forEach((c, i) => {
        if (check.checked && i < indice) c.checked = true;
        if (!check.checked && i > indice) c.checked = false;
    });
    recalcularTotal();
}

function obtenerAplicaciones() {
    return filasModal()
        .filter((fila) => fila.querySelector('[data-deuda-check]').checked)
        .map((fila) => ({
            deu_id: Number(fila.dataset.deuId),
            monto: Number(fila.querySelector('[data-deuda-monto]').value) || 0,
            saldo: Number((deudasModal.find((d) => Number(d.deu_id) === Number(fila.dataset.deuId)) || {}).deu_saldo) || 0
        }));
}

function estadoBotonGuardar(guardando) {
    if (!btnGuardarPago) return;
    btnGuardarPago.disabled = guardando;
    const etiqueta = guardando ? 'Guardando...' : 'Aceptar';
    if (textoBtnGuardarPago) textoBtnGuardarPago.textContent = etiqueta;
    btnGuardarPago.setAttribute('title', etiqueta);
    if (iconoBtnGuardarPago) iconoBtnGuardarPago.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
}

async function guardarPago(evento) {
    evento.preventDefault();
    limpiarErroresPago();

    const aplicaciones = obtenerAplicaciones();
    const fpCodigo = pagoFormaPago.value;

    const mesesAdelanto = Number(pagoAdelanto?.value) || 0;
    const voucher = pagoVoucher?.files?.[0] || null;

    let valido = true;
    if (voucher && voucher.size > 5 * 1024 * 1024) {
        marcarError(pagoVoucher, 'errorPagoVoucher', 'El comprobante pesa más de 5 MB.');
        valido = false;
    } else if (voucher && !/\.(pdf|png|jpe?g)$/i.test(voucher.name)) {
        marcarError(pagoVoucher, 'errorPagoVoucher', 'Solo se admiten PDF, JPG o PNG.');
        valido = false;
    }
    if (aplicaciones.length === 0 && mesesAdelanto === 0) {
        marcarError(null, 'errorPagoAplicaciones', 'Selecciona al menos una deuda a pagar.');
        valido = false;
    } else if (aplicaciones.some((a) => a.monto <= 0)) {
        marcarError(null, 'errorPagoAplicaciones', 'Cada deuda debe tener un monto mayor a cero.');
        valido = false;
    } else if (aplicaciones.some((a) => a.monto > a.saldo + 0.001)) {
        marcarError(null, 'errorPagoAplicaciones', 'El monto no puede superar el saldo de la deuda.');
        valido = false;
    }
    if (fpCodigo === '') {
        marcarError(pagoFormaPago, 'errorPagoFormaPago', 'Selecciona la forma de pago.');
        valido = false;
    }
    if (!valido) {
        mostrarMensaje(mensajeFormularioPago, 'Revisa los campos señalados.');
        return;
    }

    estadoBotonGuardar(true);

    try {
        // «Registrado por» no se envía: el servidor usa al usuario con la sesión abierta
        const datos = new FormData();
        datos.append('per_id', String(perIdPago));
        datos.append('aplicaciones', JSON.stringify(aplicaciones.map((a) => ({deu_id: a.deu_id, monto: a.monto}))));
        datos.append('fp_codigo', fpCodigo);
        datos.append('referencia', pagoReferencia.value.trim());
        datos.append('adelanto_meses', String(mesesAdelanto));
        if (voucher) datos.append('voucher', voucher);

        await apiConArchivo('registrar_pago', datos);

        cerrarModalPago();
        await cargarDeudores();
    } catch (error) {
        console.error('Error al registrar el pago:', error);
        const d = error.detalle || {};
        if (d.fp_codigo) marcarError(pagoFormaPago, 'errorPagoFormaPago', d.fp_codigo);
        if (d.voucher) marcarError(pagoVoucher, 'errorPagoVoucher', d.voucher);
        if (d.adelanto) marcarError(pagoAdelanto, 'errorPagoAdelanto', d.adelanto);

        // Los errores por deuda llegan como "deuda_<id>": se muestran juntos bajo la lista.
        const erroresAplicacion = Object.keys(d)
            .filter((clave) => clave === 'aplicaciones' || clave.startsWith('deuda_'))
            .map((clave) => d[clave]);
        if (erroresAplicacion.length > 0) marcarError(null, 'errorPagoAplicaciones', erroresAplicacion.join(' '));

        mostrarMensaje(mensajeFormularioPago, error.message || 'No se pudo registrar el pago.');
    } finally {
        estadoBotonGuardar(false);
    }
}

/*
|--------------------------------------------------------------------------
| Modal Estado de cuenta (solo lectura)
|--------------------------------------------------------------------------
*/

async function abrirEstadoCuenta(perId) {
    const fila = listado.find((f) => Number(f.per_id) === perId);

    let deudas = [];
    let pagos = [];
    try {
        const resultado = await api('listar_por_colegiado', undefined, `&per_id=${encodeURIComponent(perId)}`);
        deudas = (Array.isArray(resultado.data?.deudas) ? resultado.data.deudas : []).filter((d) => d.pendiente);
        pagos = (Array.isArray(resultado.data?.pagos) ? resultado.data.pagos : []).slice(0, 6);
    } catch (error) {
        console.error('Error al cargar el estado de cuenta:', error);
        window.cplAvisar({titulo: 'No se pudo cargar el estado de cuenta', mensaje: error.message, variante: 'peligro', icono: 'fa-triangle-exclamation'});
        return;
    }

    document.getElementById('tituloModalEstadoCuenta').textContent = fila ? nombreDeudor(fila) : 'Estado de cuenta';
    document.getElementById('subtituloModalEstadoCuenta').textContent = fila ? `Saldo pendiente: ${formatearMonto(fila.saldo_pendiente)}` : '';

    document.getElementById('tablaEstadoCuentaDeudasBody').innerHTML = deudas.map((d) => `
        <tr>
            <td>${escaparHtml(d.concepto || 'Concepto')}</td>
            <td>${escaparHtml(d.deu_descripcion || '-')}</td>
            <td>${escaparHtml(d.fecha_vencimiento || '-')}</td>
            <td>${importe(d.deu_monto_original)}</td>
            <td>${importe(d.deu_saldo)}</td>
        </tr>
    `).join('') || '<tr><td colspan="5" class="maintenance-table-empty"><span>Sin deudas pendientes.</span></td></tr>';

    document.getElementById('tablaEstadoCuentaPagosBody').innerHTML = pagos.map((p) => `
        <tr>
            <td>${escaparHtml(p.fecha || '-')}</td>
            <td>${escaparHtml([p.deuda_cubierta !== '-' ? p.deuda_cubierta : '', p.descripcion].filter(Boolean).join(' — ') || '-')}</td>
            <td>${escaparHtml(p.forma_pago || '-')}</td>
            <td>${importe(p.monto)}</td>
            <td>${p.tiene_voucher ? `<a href="${API_URL}?action=ver_voucher&pago_id=${Number(p.pago_id)}" target="_blank" rel="noopener"><i class="fa-solid fa-paperclip" aria-hidden="true"></i> Ver</a>` : '—'}</td>
        </tr>
    `).join('') || '<tr><td colspan="5" class="maintenance-table-empty"><span>Sin pagos registrados.</span></td></tr>';

    focoAntesModal = document.activeElement;
    modalEstadoCuenta.hidden = false;
    document.body.classList.add('maintenance-modal-open');
}

function cerrarEstadoCuenta() {
    if (!modalEstadoCuenta || modalEstadoCuenta.hidden) return;
    modalEstadoCuenta.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    if (focoAntesModal instanceof HTMLElement) focoAntesModal.focus();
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

    document.getElementById('btnLimpiarFiltrosPago')?.addEventListener('click', () => {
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

        const pagar = evento.target.closest('[data-accion="registrar-pago"]');
        if (pagar) {
            if (!pagar.disabled) abrirModalPago(Number(pagar.dataset.perId));
            return;
        }

        const estado = evento.target.closest('[data-accion="estado-cuenta"]');
        if (estado) abrirEstadoCuenta(Number(estado.dataset.perId));
    });

    listaDeudasPago?.addEventListener('change', (evento) => {
        if (evento.target.matches('[data-deuda-check]')) alCambiarCheckDeuda(evento.target);
    });

    listaDeudasPago?.addEventListener('input', (evento) => {
        if (!evento.target.matches('[data-deuda-monto]')) return;
        // El importe no puede pasar del saldo de la deuda.
        const max = Number(evento.target.max);
        if (max > 0 && Number(evento.target.value) > max) evento.target.value = max.toFixed(2);
        recalcularTotal();
    });

    pagoAdelanto?.addEventListener('change', recalcularTotal);

    checkTodas?.addEventListener('change', () => {
        listaDeudasPago?.querySelectorAll('[data-deuda-check]').forEach((c) => {
            c.checked = checkTodas.checked;
        });
        recalcularTotal();
    });

    document.getElementById('btnCerrarModalPago')?.addEventListener('click', cerrarModalPago);
    document.getElementById('btnCancelarPago')?.addEventListener('click', cerrarModalPago);
    modalPago?.addEventListener('click', (e) => {
        if (e.target.closest('[data-close-modal="pago"]')) cerrarModalPago();
    });
    formPago?.addEventListener('submit', guardarPago);

    document.getElementById('btnCerrarModalEstadoCuenta')?.addEventListener('click', cerrarEstadoCuenta);
    document.getElementById('btnCerrarEstadoCuenta2')?.addEventListener('click', cerrarEstadoCuenta);
    modalEstadoCuenta?.addEventListener('click', (e) => {
        if (e.target.closest('[data-close-modal="estado-cuenta"]')) cerrarEstadoCuenta();
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') return;
        if (modalPago && !modalPago.hidden) {
            cerrarModalPago();
        } else if (modalEstadoCuenta && !modalEstadoCuenta.hidden) {
            cerrarEstadoCuenta();
        }
    });
}
})();
