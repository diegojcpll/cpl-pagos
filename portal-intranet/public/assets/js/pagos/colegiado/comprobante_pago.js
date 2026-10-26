'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Pagos > Colegiado > Comprobantes
| Bandeja de pagos sin comprobante (emitir o extornar el pago) y listado de
| comprobantes emitidos (anular). Consume la API de Pagos del colegiado
| (pagos_sin_comprobante, listar_comprobantes, catalogos, emitir_comprobante,
| anular_comprobante, extornar_pago).
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/pagos/colegiado/colegiados`;

const tablaPendientesBody = document.getElementById('tablaPendientesCompBody');
const totalPendientes = document.getElementById('totalPendientesComp');
const tablaComprobantesBody = document.getElementById('tablaComprobantesBody');
const totalComprobantes = document.getElementById('totalComprobantes');

const modalEmision = document.getElementById('modalEmision');
const formEmision = document.getElementById('formEmision');
const emisionPagoId = document.getElementById('emisionPagoId');
const emisionTipo = document.getElementById('emisionTipo');
const emisionSerie = document.getElementById('emisionSerie');
const emisionObservacion = document.getElementById('emisionObservacion');
const mensajeFormularioEmision = document.getElementById('mensajeFormularioEmision');
const btnGuardarEmision = document.getElementById('btnGuardarEmision');
const textoBtnGuardarEmision = document.getElementById('textoBtnGuardarEmision');
const iconoBtnGuardarEmision = document.getElementById('iconoBtnGuardarEmision');

let focoAntesModal = null;

iniciar();

async function iniciar() {
    configurarEventos();
    await cargarTiposComprobante();
    await Promise.all([cargarPendientes(), cargarComprobantes()]);
}

/*
|--------------------------------------------------------------------------
| API y utilidades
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

function importe(valor) {
    // Importe sin el símbolo: la unidad (S/) va en el encabezado de la columna
    return (Number(valor) || 0).toLocaleString('es-PE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

function formatearMonto(valor) {
    return 'S/ ' + (Number(valor) || 0).toLocaleString('es-PE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

// "2026-10-05 14:30:00" -> "05/10/2026"; si no es una fecha ISO, se muestra tal cual.
function formatearFecha(valor) {
    const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(String(valor ?? ''));
    return m ? `${m[3]}/${m[2]}/${m[1]}` : String(valor ?? '-') || '-';
}

function nombrePersona(fila) {
    if (fila.per_razon_social) return fila.per_razon_social;
    const nombre = `${fila.per_ape_paterno || ''} ${fila.per_ape_materno || ''}, ${fila.per_nombres || ''}`.trim();
    return nombre === ',' ? `Persona #${fila.per_id}` : nombre;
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

function avisarError(titulo, error) {
    return window.cplAvisar({
        titulo,
        mensaje: error?.message || 'Ocurrió un error inesperado.',
        variante: 'peligro',
        icono: 'fa-triangle-exclamation'
    });
}

/*
|--------------------------------------------------------------------------
| Paginación (5 / 10 / 15 por página, igual que el resto del sistema)
|--------------------------------------------------------------------------
*/

const paginacion = {
    pend: {pagina: 1, porPagina: 5, sufijo: 'Pendientes', recargar: () => cargarPendientes()},
    comp: {pagina: 1, porPagina: 5, sufijo: 'Comprobantes', recargar: () => cargarComprobantes()}
};

function paginar(clave, todas) {
    const est = paginacion[clave];
    const totalPaginas = Math.max(1, Math.ceil(todas.length / est.porPagina));
    if (est.pagina > totalPaginas) est.pagina = totalPaginas;

    const inicio = (est.pagina - 1) * est.porPagina;
    const pagina = todas.slice(inicio, inicio + est.porPagina);

    const html = controlesPaginacion(totalPaginas, est.pagina);
    ['Superior', 'Inferior'].forEach((pos) => {
        const contenedor = document.getElementById(`paginacion${est.sufijo}${pos}`);
        if (contenedor) {
            contenedor.innerHTML = html;
            contenedor.dataset.paginacion = clave;
            contenedor.style.display = 'flex';
        }
    });

    const resumen = document.getElementById(`resumen${est.sufijo}`);
    if (resumen) {
        resumen.textContent = todas.length === 0
            ? 'Mostrando 0 registros'
            : `Mostrando ${inicio + 1} a ${inicio + pagina.length} de ${todas.length} registros`;
    }

    return pagina;
}

function controlesPaginacion(total, actual) {
    let visibles;
    if (total <= 5) visibles = Array.from({length: total}, (_, i) => i + 1);
    else if (actual <= 3) visibles = [1, 2, 3, '...', total];
    else if (actual >= total - 2) visibles = [1, '...', total - 2, total - 1, total];
    else visibles = [1, '...', actual, '...', total];

    const botones = visibles.map((p) => {
        if (p === '...') return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        const activa = Number(p) === actual;
        return `<button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}" data-pagination-page="${p}" ${activa ? 'aria-current="page"' : ''}>${p}</button>`;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${actual - 1}" ${actual <= 1 ? 'disabled' : ''}><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
        ${botones}
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${actual + 1}" ${actual >= total ? 'disabled' : ''}><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

document.addEventListener('click', (evento) => {
    const boton = evento.target.closest('[data-pagination-page]');
    const contenedor = boton?.closest('[data-paginacion]');
    if (!boton || !contenedor || boton.disabled) return;

    const est = paginacion[contenedor.dataset.paginacion];
    if (!est) return;
    est.pagina = Number(boton.dataset.paginationPage) || 1;
    est.recargar();
});

document.addEventListener('change', (evento) => {
    const select = evento.target.closest('select[data-paginacion]');
    if (!select) return;

    const est = paginacion[select.dataset.paginacion];
    if (!est) return;
    est.porPagina = Number(select.value) || 5;
    est.pagina = 1;
    document.querySelectorAll(`select[data-paginacion="${select.dataset.paginacion}"]`).forEach((s) => {
        s.value = String(est.porPagina);
    });
    window.CustomSelect?.refrescar?.();
    est.recargar();
});

/*
|--------------------------------------------------------------------------
| Pagos pendientes de comprobante
|--------------------------------------------------------------------------
*/

async function cargarPendientes() {
    try {
        const resultado = await api('pagos_sin_comprobante');
        let filas = Array.isArray(resultado.data) ? resultado.data : [];
        // ID más alto primero.
        filas.sort((a, b) => Number(b.pago_id) - Number(a.pago_id));
        const todas = filas;
        filas = paginar('pend', todas);

        if (totalPendientes) {
            totalPendientes.textContent = todas.length === 1 ? 'Se encontró 1 pago pendiente.' : `Se encontraron ${todas.length} pagos pendientes.`;
        }

        if (filas.length === 0) {
            tablaPendientesBody.innerHTML = '<tr><td colspan="5" class="maintenance-table-empty"><i class="fa-regular fa-circle-check" aria-hidden="true"></i><span>No hay pagos pendientes de comprobante.</span></td></tr>';
            return;
        }

        tablaPendientesBody.innerHTML = filas.map((p) => {
            const botones = [];
            if (window.puedeEmitirComprobante) {
                botones.push(`<button type="button" class="row-actions-button row-actions-button--activate" data-accion="emitir" data-pago-id="${Number(p.pago_id)}" title="Emitir comprobante" aria-label="Emitir comprobante del pago ${Number(p.pago_id)}"><i class="fa-solid fa-file-invoice" aria-hidden="true"></i></button>`);
            }
            if (window.puedeExtornarPago) {
                botones.push(`<button type="button" class="row-actions-button row-actions-button--danger" data-accion="extornar" data-pago-id="${Number(p.pago_id)}" title="Extornar pago" aria-label="Extornar el pago ${Number(p.pago_id)}"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></button>`);
            }

            return `
                <tr>
                    <td class="column-id">${Number(p.pago_id)}</td>
                    <td class="category-name">${escaparHtml(nombrePersona(p))}</td>
                    <td>${escaparHtml(formatearFecha(p.pago_fecha))}</td>
                    <td class="column-money">${importe(p.pago_total_pagado)}</td>
                    <td class="column-actions"><div class="row-actions row-actions--inline">${botones.join('') || '-'}</div></td>
                </tr>
            `;
        }).join('');
    } catch (error) {
        console.error('Error al cargar los pagos pendientes:', error);
        tablaPendientesBody.innerHTML = `<tr><td colspan="5" class="maintenance-table-empty"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>${escaparHtml(error.message)}</span></td></tr>`;
    }
}

/*
|--------------------------------------------------------------------------
| Comprobantes emitidos
|--------------------------------------------------------------------------
*/

async function cargarComprobantes() {
    try {
        const resultado = await api('listar_comprobantes');
        let filas = Array.isArray(resultado.data) ? resultado.data : [];
        filas.sort((a, b) => Number(b.cp_id) - Number(a.cp_id));
        const todas = filas;
        filas = paginar('comp', todas);

        if (totalComprobantes) {
            totalComprobantes.textContent = todas.length === 1 ? 'Se encontró 1 comprobante.' : `Se encontraron ${todas.length} comprobantes.`;
        }

        if (filas.length === 0) {
            tablaComprobantesBody.innerHTML = '<tr><td colspan="8" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>Todavía no hay comprobantes emitidos.</span></td></tr>';
            return;
        }

        tablaComprobantesBody.innerHTML = filas.map((c) => {
            const estado = c.vigente
                ? '<span class="status-badge status-badge--active">Vigente</span>'
                : '<span class="status-badge status-badge--inactive">Anulado</span>';

            const anular = c.vigente && window.puedeAnularComprobante
                ? `<button type="button" class="row-actions-button row-actions-button--danger" data-accion="anular" data-cp-id="${Number(c.cp_id)}" data-numero="${escaparHtml(c.numero)}" title="Anular comprobante" aria-label="Anular el comprobante ${escaparHtml(c.numero)}"><i class="fa-solid fa-ban" aria-hidden="true"></i></button>`
                : '';

            return `
                <tr>
                    <td class="column-id">${Number(c.cp_id)}</td>
                    <td class="category-name">${escaparHtml(c.numero)}</td>
                    <td>${escaparHtml(c.receptor || '-')}</td>
                    <td>${escaparHtml(c.tipo_nombre || '-')}</td>
                    <td>${escaparHtml(formatearFecha(c.fecha_emision))}</td>
                    <td class="column-money">${importe(c.total)}</td>
                    <td>${estado}</td>
                    <td class="column-actions"><div class="row-actions row-actions--inline">${anular || '-'}</div></td>
                </tr>
            `;
        }).join('');
    } catch (error) {
        console.error('Error al cargar los comprobantes:', error);
        tablaComprobantesBody.innerHTML = `<tr><td colspan="8" class="maintenance-table-empty"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>${escaparHtml(error.message)}</span></td></tr>`;
    }
}

/*
|--------------------------------------------------------------------------
| Modal Emitir comprobante
|--------------------------------------------------------------------------
*/

async function cargarTiposComprobante() {
    try {
        const resultado = await api('catalogos');
        const tipos = Array.isArray(resultado.data?.tipos_comprobante) ? resultado.data.tipos_comprobante : [];

        emisionTipo.innerHTML = '<option value="">Selecciona</option>'
            + tipos.map((t) => `<option value="${escaparHtml(t.tcp_id)}">${escaparHtml(t.tcp_nombre)}</option>`).join('');

        window.CustomSelect?.refrescar();
    } catch (error) {
        console.error('Error al cargar los tipos de comprobante:', error);
    }
}

function abrirModalEmision(pagoId) {
    focoAntesModal = document.activeElement;

    formEmision.reset();
    emisionSerie.value = 'B001';
    emisionPagoId.value = String(pagoId);
    emisionTipo.classList.remove('is-invalid');
    document.getElementById('errorEmisionTipo').textContent = '';
    document.getElementById('errorEmisionSerie').textContent = '';
    ocultarMensaje(mensajeFormularioEmision);

    modalEmision.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => emisionTipo.focus(), 0);
}

function cerrarModalEmision() {
    if (!modalEmision || modalEmision.hidden) return;
    modalEmision.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    if (focoAntesModal instanceof HTMLElement) focoAntesModal.focus();
}

function estadoBotonEmision(guardando) {
    if (!btnGuardarEmision) return;
    btnGuardarEmision.disabled = guardando;
    const etiqueta = guardando ? 'Emitiendo...' : 'Aceptar';
    if (textoBtnGuardarEmision) textoBtnGuardarEmision.textContent = etiqueta;
    btnGuardarEmision.setAttribute('title', etiqueta);
    if (iconoBtnGuardarEmision) iconoBtnGuardarEmision.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
}

async function guardarEmision(evento) {
    evento.preventDefault();
    ocultarMensaje(mensajeFormularioEmision);
    document.getElementById('errorEmisionTipo').textContent = '';
    emisionTipo.classList.remove('is-invalid');

    if (emisionTipo.value === '') {
        emisionTipo.classList.add('is-invalid');
        document.getElementById('errorEmisionTipo').textContent = 'Selecciona el tipo de comprobante.';
        mostrarMensaje(mensajeFormularioEmision, 'Revisa los campos señalados.');
        return;
    }

    estadoBotonEmision(true);

    try {
        await api('emitir_comprobante', {
            pago_id: Number(emisionPagoId.value),
            tcp_id: emisionTipo.value,
            serie: emisionSerie.value.trim(),
            observacion: emisionObservacion.value.trim()
        });

        cerrarModalEmision();
        await Promise.all([cargarPendientes(), cargarComprobantes()]);
    } catch (error) {
        console.error('Error al emitir el comprobante:', error);
        mostrarMensaje(mensajeFormularioEmision, error.message || 'No se pudo emitir el comprobante.');
    } finally {
        estadoBotonEmision(false);
    }
}

/*
|--------------------------------------------------------------------------
| Anular comprobante / extornar pago (piden un motivo)
|--------------------------------------------------------------------------
*/

// Pide el motivo con el cuadro del sistema; si lo aceptan vacío, avisa y vuelve a pedir.
async function pedirMotivo(opciones) {
    for (;;) {
        const texto = await window.cplPedirTexto(opciones);
        if (texto === null) return null;
        if (texto !== '') return texto;

        await window.cplAvisar({titulo: 'Falta el motivo', mensaje: 'Ingresa el motivo para continuar.', icono: 'fa-circle-info'});
    }
}

async function anularComprobante(cpId, numero) {
    const motivo = await pedirMotivo({
        titulo: 'Anular comprobante',
        mensaje: `Se anulará el comprobante ${numero}. El pago volverá a quedar pendiente de comprobante.`,
        etiqueta: 'Motivo',
        placeholder: 'Escribe el motivo de la anulación',
        textoAceptar: 'Anular',
        icono: 'fa-ban',
        variante: 'peligro'
    });
    if (motivo === null) return;

    try {
        await api('anular_comprobante', {cp_id: cpId, observacion: motivo});
        await Promise.all([cargarPendientes(), cargarComprobantes()]);
    } catch (error) {
        console.error('Error al anular el comprobante:', error);
        await avisarError('No se pudo anular el comprobante', error);
    }
}

async function extornarPago(pagoId) {
    const motivo = await pedirMotivo({
        titulo: 'Extornar pago',
        mensaje: `Se extornará el pago ${pagoId}: las deudas que cubría recuperarán su saldo.`,
        etiqueta: 'Motivo',
        placeholder: 'Escribe el motivo del extorno',
        textoAceptar: 'Extornar',
        icono: 'fa-rotate-left',
        variante: 'peligro'
    });
    if (motivo === null) return;

    try {
        await api('extornar_pago', {pago_id: pagoId, motivo});
        await Promise.all([cargarPendientes(), cargarComprobantes()]);
    } catch (error) {
        console.error('Error al extornar el pago:', error);
        await avisarError('No se pudo extornar el pago', error);
    }
}

/*
|--------------------------------------------------------------------------
| Eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    tablaPendientesBody?.addEventListener('click', (evento) => {
        const emitir = evento.target.closest('[data-accion="emitir"]');
        if (emitir) {
            abrirModalEmision(Number(emitir.dataset.pagoId));
            return;
        }

        const extornar = evento.target.closest('[data-accion="extornar"]');
        if (extornar) extornarPago(Number(extornar.dataset.pagoId));
    });

    tablaComprobantesBody?.addEventListener('click', (evento) => {
        const anular = evento.target.closest('[data-accion="anular"]');
        if (anular) anularComprobante(Number(anular.dataset.cpId), anular.dataset.numero || '');
    });

    document.getElementById('btnCerrarModalEmision')?.addEventListener('click', cerrarModalEmision);
    document.getElementById('btnCancelarEmision')?.addEventListener('click', cerrarModalEmision);
    modalEmision?.addEventListener('click', (e) => {
        if (e.target.closest('[data-close-modal="emision"]')) cerrarModalEmision();
    });
    formEmision?.addEventListener('submit', guardarEmision);

    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && modalEmision && !modalEmision.hidden) cerrarModalEmision();
    });
}
})();
