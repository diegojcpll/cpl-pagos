'use strict';

/*
|--------------------------------------------------------------------------
| Pagos > Colegiado > Aprobación de deudas
| Lista las solicitudes de deuda a externos y permite aprobarlas (se crea la
| deuda) o rechazarlas con motivo. Quien registró la solicitud no puede
| resolverla. Consume /api/pagos/colegiado/colegiados (listar_solicitudes,
| aprobar_solicitud, rechazar_solicitud).
|--------------------------------------------------------------------------
*/

(function () {
    const API_URL = `${window.basePath}/api/pagos/colegiado/colegiados`;
    const PUEDE_RESOLVER = window.puedeResolverSolicitudes === true;
    const ESTADOS = {
        P: '<span class="status-badge status-badge--info">Pendiente</span>',
        A: '<span class="status-badge status-badge--active">Aprobada</span>',
        R: '<span class="status-badge status-badge--inactive">Rechazada</span>',
    };

    const $ = (id) => document.getElementById(id);
    let solicitudes = [];
    let dsIdRechazo = null;

    const escaparHtml = (texto) => String(texto ?? '').replace(/[&<>"']/g, (c) => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
    const importe = (valor) => (Number(valor) || 0).toLocaleString('es-PE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    const fecha = (texto) => (texto ? String(texto).slice(0, 10).split('-').reverse().join('/') : '—');

    async function api(accion, datos, consulta = '') {
        const esGet = datos === undefined;
        const respuesta = await fetch(`${API_URL}?action=${encodeURIComponent(accion)}${consulta}`, {
            method: esGet ? 'GET' : 'POST',
            headers: esGet ? {Accept: 'application/json'} : {Accept: 'application/json', 'Content-Type': 'application/json'},
            credentials: 'same-origin',
            body: esGet ? undefined : JSON.stringify(datos),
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

    function acciones(s) {
        if (s.estado !== 'P') {
            const detalle = s.estado === 'A'
                ? `Deuda #${s.deu_id ?? '—'}`
                : escaparHtml(s.motivo_rechazo);
            return `<span class="solicitud-detalle">${detalle}<br>por ${escaparHtml(s.resuelto_por || '—')} · ${fecha(s.fecha_resolucion)}</span>`;
        }
        if (!PUEDE_RESOLVER) return '<span class="solicitud-detalle">Sin permiso para resolver</span>';
        if (s.es_propia) return '<span class="solicitud-detalle">La registraste tú: debe resolverla otro usuario</span>';

        return `
            <div class="row-actions row-actions--inline">
                <button type="button" class="row-actions-button" data-accion="aprobar" data-ds-id="${s.ds_id}" title="Aprobar" aria-label="Aprobar la solicitud ${s.ds_id}">
                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                </button>
                <button type="button" class="row-actions-button" data-accion="rechazar" data-ds-id="${s.ds_id}" title="Rechazar" aria-label="Rechazar la solicitud ${s.ds_id}">
                    <i class="fa-solid fa-ban" aria-hidden="true"></i>
                </button>
            </div>`;
    }

    function renderizar() {
        const cuerpo = $('tablaSolicitudesBody');
        $('totalSolicitudes').textContent = solicitudes.length === 1 ? 'Se encontró 1 solicitud.' : `Se encontraron ${solicitudes.length} solicitudes.`;

        if (solicitudes.length === 0) {
            cuerpo.innerHTML = '<tr><td colspan="9" class="maintenance-table-empty"><span>No hay solicitudes en este estado.</span></td></tr>';
            return;
        }

        cuerpo.innerHTML = solicitudes.map((s) => `
            <tr>
                <td class="column-id">${s.ds_id}</td>
                <td class="category-name">${escaparHtml(s.persona)}<span class="solicitud-detalle">${escaparHtml(s.documento)}</span></td>
                <td>${escaparHtml(s.concepto)}${s.descripcion ? `<span class="solicitud-detalle">${escaparHtml(s.descripcion)}</span>` : ''}</td>
                <td class="column-money">${importe(s.monto)}</td>
                <td>${fecha(s.vencimiento)}</td>
                <td class="solicitud-sustento">${escaparHtml(s.sustento)}</td>
                <td>${escaparHtml(s.solicitado_por || '—')}<span class="solicitud-detalle">${fecha(s.fecha_solicitud)}</span></td>
                <td>${ESTADOS[s.estado] || escaparHtml(s.estado)}</td>
                <td class="column-actions">${acciones(s)}</td>
            </tr>`).join('');
    }

    async function cargar() {
        try {
            const estado = $('filtroEstadoSolicitud').value;
            solicitudes = (await api('listar_solicitudes', undefined, `&estado=${encodeURIComponent(estado)}`)).data || [];
            renderizar();
        } catch (error) {
            $('tablaSolicitudesBody').innerHTML = `<tr><td colspan="9" class="maintenance-table-empty"><span>${escaparHtml(error.message)}</span></td></tr>`;
            $('totalSolicitudes').textContent = 'Error al consultar la información';
        }
    }

    async function aprobar(dsId) {
        const s = solicitudes.find((x) => x.ds_id === dsId);
        if (!s) return;

        const confirmado = await window.cplConfirmar({
            titulo: 'Aprobar solicitud',
            mensaje: `Se registrará la deuda de S/ ${importe(s.monto)} (${s.concepto}) a ${s.persona}, con vencimiento el ${fecha(s.vencimiento)}.`,
            ayuda: `Sustento: ${s.sustento}`,
            textoAceptar: 'Aprobar',
            icono: 'fa-file-circle-check',
        });
        if (!confirmado) return;

        try {
            const resultado = await api('aprobar_solicitud', {ds_id: dsId});
            await window.cplAvisar({titulo: 'Solicitud aprobada', mensaje: resultado.msg, icono: 'fa-circle-check', variante: 'ok'});
        } catch (error) {
            await window.cplAvisar({titulo: 'No se pudo aprobar', mensaje: error.message, icono: 'fa-triangle-exclamation'});
        }
        await cargar();
    }

    function abrirRechazo(dsId) {
        const s = solicitudes.find((x) => x.ds_id === dsId);
        if (!s) return;
        dsIdRechazo = dsId;
        $('subtituloModalRechazo').textContent = `S/ ${importe(s.monto)} · ${s.concepto} · ${s.persona}. La deuda no se creará.`;
        $('motivoRechazo').value = '';
        $('errorMotivoRechazo').textContent = '';
        $('mensajeRechazo').hidden = true;
        $('modalRechazo').hidden = false;
        document.body.classList.add('maintenance-modal-open');
        window.setTimeout(() => $('motivoRechazo').focus(), 0);
    }

    function cerrarRechazo() {
        $('modalRechazo').hidden = true;
        document.body.classList.remove('maintenance-modal-open');
        dsIdRechazo = null;
    }

    async function confirmarRechazo(evento) {
        evento.preventDefault();
        const motivo = $('motivoRechazo').value.trim();
        $('errorMotivoRechazo').textContent = '';
        if (motivo.length < 5) {
            $('errorMotivoRechazo').textContent = 'Escribe el motivo del rechazo.';
            return;
        }

        try {
            await api('rechazar_solicitud', {ds_id: dsIdRechazo, motivo});
            cerrarRechazo();
            await cargar();
        } catch (error) {
            const d = error.detalle || {};
            if (d.ds_motivo_rechazo) $('errorMotivoRechazo').textContent = d.ds_motivo_rechazo;
            $('mensajeRechazo').textContent = error.message;
            $('mensajeRechazo').hidden = false;
        }
    }

    $('filtroEstadoSolicitud').addEventListener('change', cargar);
    $('tablaSolicitudesBody').addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-accion]');
        if (!boton) return;
        const dsId = Number(boton.dataset.dsId);
        if (boton.dataset.accion === 'aprobar') aprobar(dsId);
        if (boton.dataset.accion === 'rechazar') abrirRechazo(dsId);
    });
    $('formRechazo').addEventListener('submit', confirmarRechazo);
    document.querySelectorAll('[data-close-modal="rechazo"]').forEach((el) => el.addEventListener('click', cerrarRechazo));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !$('modalRechazo').hidden) cerrarRechazo();
    });

    cargar();
})();
