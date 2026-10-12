'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Anulaciones y extornos -- lee de /api/pagos/colegiado/anulaciones y
| escribe con las acciones 'anular_comprobante' / 'extornar_pago' de
| /api/pagos/colegiado/colegiados (ahí viven las reglas, los permisos y la
| bitácora). Cuatro listados paginados (comprobantes y pagos vigentes,
| comprobantes anulados y pagos extornados) y un detalle a pantalla completa.
|--------------------------------------------------------------------------
*/

const API_LECTURA = `${window.basePath}/api/pagos/colegiado/anulaciones`;
const API_ESCRITURA = `${window.basePath}/api/pagos/colegiado/colegiados`;
const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'set', 'oct', 'nov', 'dic'];

const $ = (id) => document.getElementById(id);

let datos = null;
let permisos = {anular: window.puedeAnular === true, extornar: window.puedeExtornar === true};
let reversion = null; // {tipo: 'comprobante'|'pago', registro}
let guardandoReversion = false;
let focoAntesModal = null;

const vistaAnulaciones = $('vistaAnulaciones');
const vistaDetalle = $('vistaDetalleAnulacion');
const modalReversion = $('modalReversion');
const formReversion = $('formReversion');
const motivoReversion = $('motivoReversion');
const btnConfirmarReversion = $('btnConfirmarReversion');
const textoBtnReversion = $('textoBtnReversion');
const iconoBtnReversion = $('iconoBtnReversion');

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/

async function leerJson(respuesta) {
    try {
        return await respuesta.json();
    } catch (error) {
        throw new Error('El servidor devolvió una respuesta no válida.');
    }
}

async function leer(accion, parametros) {
    const query = new URLSearchParams({action: accion, ...(parametros || {})});
    const respuesta = await fetch(`${API_LECTURA}?${query}`, {
        credentials: 'same-origin',
        headers: {Accept: 'application/json'}
    });
    const resultado = await leerJson(respuesta);

    if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'Ocurrió un error.');
    return resultado.data;
}

async function escribir(accion, cuerpo) {
    const respuesta = await fetch(`${API_ESCRITURA}?action=${encodeURIComponent(accion)}`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {Accept: 'application/json', 'Content-Type': 'application/json'},
        body: JSON.stringify(cuerpo)
    });
    const resultado = await leerJson(respuesta);

    if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'Ocurrió un error.');
    return resultado;
}

function escaparHtml(texto) {
    const div = document.createElement('div');
    div.textContent = texto == null ? '' : String(texto);
    return div.innerHTML;
}

function normalizarTexto(valor) {
    return String(valor ?? '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').trim();
}

const fmtNum = (n) => (Number(n) || 0).toLocaleString('es-PE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
const fmt = (n) => 'S/ ' + fmtNum(n);

function fechaCorta(iso) {
    if (!iso) return '-';
    const [a, m, d] = iso.split('-').map(Number);
    return `${String(d).padStart(2, '0')} ${MESES[m - 1]} ${a}`;
}

function filaVacia(columnas, texto, icono) {
    return `<tr><td colspan="${columnas}" class="maintenance-table-empty"><i class="${icono || 'fa-regular fa-folder-open'}" aria-hidden="true"></i><span>${escaparHtml(texto)}</span></td></tr>`;
}

function botonAccion(accion, id, icono, titulo, clase) {
    return `<button type="button" class="row-actions-button ${clase || ''}" data-action="${accion}" data-id="${id}" title="${escaparHtml(titulo)}" aria-label="${escaparHtml(titulo)}"><i class="${icono}" aria-hidden="true"></i></button>`;
}

function celdaId(id) {
    return `<td class="column-id">${id}</td>`;
}

/*
|--------------------------------------------------------------------------
| Listados (orden descendente por ID: el más reciente primero)
|--------------------------------------------------------------------------
*/

function crearListado(clave, opciones) {
    const cuerpo = $(`tabla${clave}Body`);

    const paginacion = window.MaintenancePagination.crear({
        barraSuperiorId: `paginacion${clave}Superior`,
        barraInferiorId: `paginacion${clave}Inferior`,
        tamanoSuperiorId: `registrosPorPagina${clave}`,
        tamanoInferiorId: `registrosPorPagina${clave}Inferior`,
        resumenId: `resumen${clave}`,
        totalId: `total${clave}`,
        singular: opciones.unidad[0],
        plural: opciones.unidad[1],
        alRenderizar: (pagina) => {
            cuerpo.innerHTML = pagina.length
                ? pagina.map(opciones.fila).join('')
                : filaVacia(opciones.columnas, opciones.vacio);
        }
    });

    return {
        filtrar() {
            if (!datos) return;
            const todos = opciones.registros();
            const filtrados = todos.filter(opciones.coincide).sort((a, b) => opciones.id(b) - opciones.id(a));
            paginacion.mostrar(filtrados, todos.length, true);
        },
        error(mensaje) {
            cuerpo.innerHTML = filaVacia(opciones.columnas, mensaje, 'fa-regular fa-circle-xmark');
            $(`total${clave}`).textContent = 'Error al consultar la información';
            $(`resumen${clave}`).textContent = '';
        }
    };
}

const listadoComprobantes = crearListado('Comprobantes', {
    columnas: 6,
    unidad: ['comprobante', 'comprobantes'],
    vacio: 'No hay comprobantes vigentes.',
    registros: () => datos.comprobantes,
    id: (c) => c.cp_id,
    coincide: (c) => {
        const q = normalizarTexto($('buscarComprobante').value);
        return q === '' || normalizarTexto(`${c.documento} ${c.receptor} ${c.doc_receptor}`).includes(q);
    },
    fila: (c) => `
        <tr>
            ${celdaId(c.cp_id)}
            <td class="category-name">${escaparHtml(c.documento)}</td>
            <td class="col-center">${fechaCorta(c.fecha)}</td>
            <td>${escaparHtml(c.receptor)}</td>
            <td class="column-money">${fmtNum(c.total)}</td>
            <td class="column-actions"><div class="row-actions row-actions--inline">
                ${permisos.anular ? botonAccion('anular', c.cp_id, 'fa-solid fa-ban', `Anular ${c.documento}`, 'row-actions-button--danger') : ''}
                ${botonAccion('ver-comprobante', c.cp_id, 'fa-regular fa-eye', 'Ver comprobante')}
            </div></td>
        </tr>`
});

const listadoPagos = crearListado('Pagos', {
    columnas: 6,
    unidad: ['pago', 'pagos'],
    vacio: 'No hay pagos vigentes.',
    registros: () => datos.pagos,
    id: (p) => p.pago_id,
    coincide: (p) => {
        const situacion = $('filtrarSituacionPago').value;
        if (situacion === 'con' && !p.comprobante_vigente) return false;
        if (situacion === 'sin' && p.comprobante_vigente) return false;

        const q = normalizarTexto($('buscarPago').value).replace(/^#/, '');
        return q === '' || normalizarTexto(`${p.pago_id} ${p.deudor} ${p.doc_deudor} ${p.referencia}`).includes(q);
    },
    fila: (p) => `
        <tr>
            ${celdaId(p.pago_id)}
            <td class="category-name">${escaparHtml(p.deudor)}</td>
            <td class="col-center">${fechaCorta(p.fecha)}</td>
            <td class="column-money">${fmtNum(p.importe)}</td>
            <td class="col-center">${p.comprobante_vigente
                ? `<span class="status-badge anulaciones-badge--con" title="${escaparHtml(p.comprobante_vigente)}">Con comprobante</span>`
                : '<span class="status-badge status-badge--neutral">Sin comprobante</span>'}</td>
            <td class="column-actions"><div class="row-actions row-actions--inline">
                ${permisos.extornar ? botonAccion('extornar', p.pago_id, 'fa-solid fa-rotate-left', `Extornar pago #${p.pago_id}`, 'row-actions-button--danger') : ''}
                ${botonAccion('ver-pago', p.pago_id, 'fa-regular fa-eye', 'Ver pago')}
            </div></td>
        </tr>`
});

const listadoAnulados = crearListado('Anulados', {
    columnas: 7,
    unidad: ['comprobante anulado', 'comprobantes anulados'],
    vacio: 'No hay comprobantes anulados.',
    registros: () => datos.anulados,
    id: (c) => c.cp_id,
    coincide: () => true,
    fila: (c) => `
        <tr>
            ${celdaId(c.cp_id)}
            <td class="category-name">${escaparHtml(c.documento)}</td>
            <td class="col-center">${fechaCorta(c.fecha)}</td>
            <td>${escaparHtml(c.receptor)}</td>
            <td class="column-money">${fmtNum(c.total)}</td>
            <td>${escaparHtml(c.motivo || '-')}</td>
            <td class="column-actions"><div class="row-actions row-actions--inline">${botonAccion('ver-comprobante', c.cp_id, 'fa-regular fa-eye', 'Ver comprobante')}</div></td>
        </tr>`
});

const listadoExtornados = crearListado('Extornados', {
    columnas: 6,
    unidad: ['pago extornado', 'pagos extornados'],
    vacio: 'No hay pagos extornados.',
    registros: () => datos.extornados,
    id: (p) => p.pago_id,
    coincide: () => true,
    fila: (p) => `
        <tr>
            ${celdaId(p.pago_id)}
            <td class="category-name">${escaparHtml(p.deudor)}</td>
            <td class="col-center">${fechaCorta(p.fecha)}</td>
            <td class="column-money">${fmtNum(p.importe)}</td>
            <td>${escaparHtml(p.motivo || '-')}</td>
            <td class="column-actions"><div class="row-actions row-actions--inline">${botonAccion('ver-pago', p.pago_id, 'fa-regular fa-eye', 'Ver pago')}</div></td>
        </tr>`
});

async function cargar() {
    try {
        datos = await leer('listar');
        permisos = datos.permisos || permisos;
    } catch (error) {
        console.error('Error al cargar anulaciones y extornos:', error);
        datos = null;
        [listadoComprobantes, listadoPagos, listadoAnulados, listadoExtornados].forEach((l) => l.error(error.message));
        return;
    }

    listadoComprobantes.filtrar();
    listadoPagos.filtrar();
    listadoAnulados.filtrar();
    listadoExtornados.filtrar();
}

/*
|--------------------------------------------------------------------------
| Modal anular comprobante / extornar pago
|--------------------------------------------------------------------------
*/

function dato(etiqueta, valor) {
    return `<div class="anulaciones-dato"><span>${escaparHtml(etiqueta)}</span><strong>${valor}</strong></div>`;
}

function estadoBotonReversion(guardando) {
    guardandoReversion = guardando;
    btnConfirmarReversion.disabled = guardando;
    iconoBtnReversion.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    textoBtnReversion.textContent = guardando ? 'Guardando...' : 'Aceptar';
}

async function abrirReversion(tipo, id) {
    const esComprobante = tipo === 'comprobante';
    const registro = esComprobante
        ? datos.comprobantes.find((c) => c.cp_id === id)
        : datos.pagos.find((p) => p.pago_id === id);

    if (!registro) return;

    // Un pago con comprobante vigente no se extorna: primero hay que anular el comprobante.
    if (!esComprobante && registro.comprobante_vigente) {
        await cplAvisar({
            titulo: 'No se puede extornar el pago',
            mensaje: `El pago #${registro.pago_id} tiene el comprobante vigente ${registro.comprobante_vigente}.`,
            ayuda: 'Anula primero ese comprobante en la tabla de comprobantes vigentes.',
            icono: 'fa-lock',
            variante: 'peligro'
        });
        return;
    }

    reversion = {tipo, registro};

    $('tituloModalReversion').textContent = esComprobante ? `Anular ${registro.documento}` : `Extornar pago #${registro.pago_id}`;
    $('descripcionModalReversion').textContent = esComprobante
        ? 'El comprobante queda anulado; el pago y las deudas no cambian.'
        : 'El pago queda extornado y su importe vuelve al saldo de las deudas que cubrió.';

    $('datosReversion').innerHTML = '<div class="anulaciones-datos">'
        + (esComprobante
            ? dato('Receptor', escaparHtml(registro.receptor)) + dato('Fecha', fechaCorta(registro.fecha)) + dato('Total', fmt(registro.total))
            : dato('Deudor', escaparHtml(registro.deudor)) + dato('Fecha', fechaCorta(registro.fecha)) + dato('Importe', fmt(registro.importe)))
        + '</div>'
        + (esComprobante
            ? '<div class="anulaciones-alerta anulaciones-alerta--info"><i class="fa-solid fa-circle-info" aria-hidden="true"></i><span>Para extornar luego el pago, este debe quedar sin comprobante vigente.</span></div>'
            : '<div class="anulaciones-alerta anulaciones-alerta--warning"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>Las deudas que cubrió este pago vuelven a quedar pendientes.</span></div>');

    motivoReversion.value = '';
    motivoReversion.classList.remove('is-invalid');
    $('errorMotivoReversion').textContent = '';
    $('mensajeReversion').hidden = true;
    estadoBotonReversion(false);

    focoAntesModal = document.activeElement;
    modalReversion.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => motivoReversion.focus(), 0);
}

function cerrarReversion() {
    if (guardandoReversion) return;
    modalReversion.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    reversion = null;
    if (focoAntesModal instanceof HTMLElement && document.body.contains(focoAntesModal)) focoAntesModal.focus();
}

async function confirmarReversion(evento) {
    evento.preventDefault();
    if (!reversion || guardandoReversion) return;

    const motivo = motivoReversion.value.replace(/\s+/g, ' ').trim();
    if (motivo === '') {
        motivoReversion.classList.add('is-invalid');
        $('errorMotivoReversion').textContent = 'Escribe el motivo.';
        motivoReversion.focus();
        return;
    }

    const {tipo, registro} = reversion;
    estadoBotonReversion(true);

    try {
        let mensaje;
        if (tipo === 'comprobante') {
            await escribir('anular_comprobante', {cp_id: registro.cp_id, observacion: motivo});
            mensaje = `El comprobante ${registro.documento} quedó anulado.`;
        } else {
            await escribir('extornar_pago', {pago_id: registro.pago_id, motivo});
            mensaje = `El pago #${registro.pago_id} quedó extornado: ${fmt(registro.importe)} volvieron al saldo de sus deudas.`;
        }

        estadoBotonReversion(false);
        cerrarReversion();
        await cargar();
        await cplAvisar({titulo: 'Operación realizada', mensaje, icono: 'fa-circle-check', variante: 'ok'});
    } catch (error) {
        console.error('Error al registrar la reversión:', error);
        $('mensajeReversion').textContent = error.message || 'No se pudo completar la operación.';
        $('mensajeReversion').hidden = false;
        estadoBotonReversion(false);
    }
}

/*
|--------------------------------------------------------------------------
| Detalle a pantalla completa
|--------------------------------------------------------------------------
*/

function tablaDetalle(cabeceras, filas) {
    return `
        <div class="maintenance-table-wrapper">
            <table class="maintenance-data-table anulaciones-tabla">
                <thead><tr>${cabeceras.map((c) => `<th scope="col" class="${c.clase || ''}">${c.texto}</th>`).join('')}</tr></thead>
                <tbody>${filas.length
                    ? filas.join('')
                    : filaVacia(cabeceras.length, 'Sin líneas.')}</tbody>
            </table>
        </div>`;
}

function mostrarDetalle(titulo, subtitulo, html) {
    $('tituloDetalleAnulacion').innerHTML = `<i class="fa-solid fa-file-invoice" aria-hidden="true"></i> ${escaparHtml(titulo)}`;
    $('subtituloDetalleAnulacion').textContent = subtitulo || '';
    $('cuerpoDetalleAnulacion').innerHTML = html;
}

async function verDetalle(tipo, id) {
    vistaAnulaciones.hidden = true;
    vistaDetalle.hidden = false;
    window.scrollTo({top: 0, behavior: 'instant'});

    mostrarDetalle(tipo === 'comprobante' ? 'Comprobante' : `Pago #${id}`, '',
        '<div class="anulaciones-cargando"><i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i> Cargando...</div>');

    try {
        if (tipo === 'comprobante') {
            const c = await leer('detalle_comprobante', {cp_id: id});

            const lineas = c.lineas.map((l) => `
                <tr>
                    <td class="category-name">${escaparHtml(l.descripcion)}</td>
                    <td class="col-center">${l.cantidad}</td>
                    <td class="column-money">${fmtNum(l.precio)}</td>
                    <td class="column-money">${fmtNum(l.subtotal)}</td>
                </tr>`);

            mostrarDetalle(
                `${c.tipo || 'Comprobante'} ${c.documento}`,
                c.anulado ? 'Comprobante anulado' : 'Comprobante vigente',
                (c.anulado ? `<div class="anulaciones-alerta anulaciones-alerta--error"><i class="fa-solid fa-ban" aria-hidden="true"></i><span>Anulado. Motivo: ${escaparHtml(c.observacion || '-')}</span></div>` : '')
                + '<div class="anulaciones-datos">'
                + dato('Receptor', escaparHtml(c.receptor))
                + dato('Documento', escaparHtml(c.doc_receptor || '-'))
                + dato('Emisión', `${fechaCorta(c.fecha)}${c.hora ? ' · ' + escaparHtml(c.hora) : ''}`)
                + dato('Pagos', c.pagos.length ? c.pagos.map((p) => '#' + p).join(', ') : '-')
                + '</div>'
                + tablaDetalle([
                    {texto: 'Descripción'},
                    {texto: 'Cantidad', clase: 'col-center'},
                    {texto: 'P. unitario S/', clase: 'column-money'},
                    {texto: 'Subtotal S/', clase: 'column-money'}
                ], lineas)
                + `<div class="anulaciones-totales">
                        <span>Gravado ${fmt(c.gravado)}</span><span>Inafecto ${fmt(c.inafecto)}</span><span>IGV ${fmt(c.igv)}</span>
                        <strong>Total ${fmt(c.total)}</strong>
                    </div>`
                + (c.son ? `<p class="anulaciones-son">${escaparHtml(c.son)}</p>` : '')
                + (!c.anulado && c.observacion ? `<p class="anulaciones-son">Observación: ${escaparHtml(c.observacion)}</p>` : '')
            );
        } else {
            const p = await leer('detalle_pago', {pago_id: id});

            const lineas = p.lineas
                .slice()
                .sort((a, b) => b.deu_id - a.deu_id)
                .map((l) => `
                    <tr>
                        <td class="column-id">${l.deu_id}</td>
                        <td class="category-name">${escaparHtml(l.concepto || '-')}${l.descripcion ? `<br><small class="anulaciones-hint">${escaparHtml(l.descripcion)}</small>` : ''}</td>
                        <td class="column-money">${fmtNum(l.aplicado)}</td>
                        <td class="column-money">${fmtNum(l.saldo)}</td>
                    </tr>`);

            mostrarDetalle(
                `Pago #${p.pago_id}`,
                p.extornado ? 'Pago extornado' : 'Pago vigente',
                (p.extornado ? `<div class="anulaciones-alerta anulaciones-alerta--error"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i><span>Extornado. Motivo: ${escaparHtml(p.motivo || '-')}</span></div>` : '')
                + '<div class="anulaciones-datos">'
                + dato('Deudor', escaparHtml(p.deudor))
                + dato('Fecha', fechaCorta(p.fecha))
                + dato('Forma de pago', escaparHtml(p.forma_pago || '-') + (p.referencia ? ` · ${escaparHtml(p.referencia)}` : ''))
                + dato('Cajero', escaparHtml(p.cajero || '-'))
                + dato('Comprobantes', p.comprobantes.length
                    ? p.comprobantes.map((c) => escaparHtml(c.documento) + (c.anulado ? ' (anulado)' : '')).join(', ')
                    : '-')
                + '</div>'
                + '<h3 class="anulaciones-subtitulo">Deudas que cubrió</h3>'
                + tablaDetalle([
                    {texto: 'ID', clase: 'column-id'},
                    {texto: 'Concepto'},
                    {texto: 'Aplicado S/', clase: 'column-money'},
                    {texto: 'Saldo actual S/', clase: 'column-money'}
                ], lineas)
                + `<div class="anulaciones-totales"><strong>Total pagado ${fmt(p.importe)}</strong></div>`
            );
        }
    } catch (error) {
        console.error('Error al cargar el detalle:', error);
        $('cuerpoDetalleAnulacion').innerHTML = `<div class="maintenance-form-message">${escaparHtml(error.message)}</div>`;
    }
}

function volverAListados() {
    vistaDetalle.hidden = true;
    vistaAnulaciones.hidden = false;
    window.scrollTo({top: 0, behavior: 'instant'});
}

/*
|--------------------------------------------------------------------------
| Eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    $('buscarComprobante')?.addEventListener('input', () => listadoComprobantes.filtrar());
    $('buscarPago')?.addEventListener('input', () => listadoPagos.filtrar());
    $('filtrarSituacionPago')?.addEventListener('change', () => listadoPagos.filtrar());

    $('btnVolverAnulaciones')?.addEventListener('click', volverAListados);

    vistaAnulaciones?.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-action]');
        if (!boton || boton.disabled || !datos) return;

        const id = Number(boton.dataset.id);
        switch (boton.dataset.action) {
            case 'anular': abrirReversion('comprobante', id); break;
            case 'extornar': abrirReversion('pago', id); break;
            case 'ver-comprobante': verDetalle('comprobante', id); break;
            case 'ver-pago': verDetalle('pago', id); break;
        }
    });

    formReversion?.addEventListener('submit', confirmarReversion);
    motivoReversion?.addEventListener('input', () => {
        motivoReversion.classList.remove('is-invalid');
        $('errorMotivoReversion').textContent = '';
    });

    $('btnCerrarModalReversion')?.addEventListener('click', cerrarReversion);
    $('btnCancelarReversion')?.addEventListener('click', cerrarReversion);
    modalReversion?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="reversion"]')) cerrarReversion();
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && modalReversion && !modalReversion.hidden) cerrarReversion();
    });
}

configurarEventos();
cargar();
})();
