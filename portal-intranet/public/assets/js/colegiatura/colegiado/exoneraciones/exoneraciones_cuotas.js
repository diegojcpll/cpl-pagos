/* Exoneración del pago de cuotas ordinarias (Reglamento, Título VIII, Art. 76 a 79). */
(function () {
'use strict';

const API_URL = `${window.basePath}/api/colegiatura/colegiado/exoneraciones/exoneraciones_cuotas`;
const permisos = window.exoneracionPermisos || { crear: false, editar: false, eliminar: false };

let exoneraciones = [];
let filtradas = [];
let catalogos = null;
let actual = null; // solicitud abierta en el detalle (datos de la API), o null si es una nueva
let guardando = false;

const $ = (id) => document.getElementById(id);

const vistaLista = $('vistaListaExoneraciones');
const vistaDetalle = $('vistaExoneracion');
const formulario = $('formExoneracion');
const tablaBody = $('tablaExoneracionesBody');
const campoColegiado = $('exoColegiado');
const campoCausal = $('exoCausal');
const campoSolicitante = $('exoSolicitante');
const campoMedio = $('exoMedio');

const ESTADOS_CLASE = {
    Solicitada: 'status-badge--neutral',
    Otorgada: 'status-badge--active',
    Rechazada: 'status-badge--inactive',
    Revocada: 'status-badge--info'
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar);
} else {
    iniciar();
}

async function iniciar() {
    $('btnNuevaExoneracion')?.addEventListener('click', abrirNueva);
    $('btnVolverListaExoneraciones')?.addEventListener('click', volverALista);
    $('btnCancelarExo')?.addEventListener('click', volverALista);
    $('buscarExoneracion')?.addEventListener('input', filtrar);
    $('filtroCausalExoneracion')?.addEventListener('change', filtrar);
    $('filtroEstadoExoneracion')?.addEventListener('change', filtrar);
    $('btnLimpiarFiltrosExoneracion')?.addEventListener('click', limpiarFiltros);
    campoCausal?.addEventListener('change', aplicarCausal);
    campoSolicitante?.addEventListener('change', aplicarSolicitante);
    campoColegiado?.addEventListener('change', verificarColegiadoElegido);
    formulario?.addEventListener('submit', guardar);
    $('btnOtorgarExo')?.addEventListener('click', otorgar);
    $('btnRechazarExo')?.addEventListener('click', rechazar);
    $('btnPublicarExo')?.addEventListener('click', publicar);
    $('btnRevocarExo')?.addEventListener('click', revocar);

    formulario?.addEventListener('input', (e) => e.target.classList?.remove('is-invalid'));
    formulario?.addEventListener('change', (e) => e.target.classList?.remove('is-invalid'));

    tablaBody?.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-accion]');
        if (!boton) return;

        const id = Number(boton.dataset.id);

        if (boton.dataset.accion === 'gestionar') abrirExistente(id);
        else if (boton.dataset.accion === 'eliminar') eliminar(id);
    });

    await cargar();
}

/* --------------------------------------------------------------------------
 | Utilidades
 * ------------------------------------------------------------------------ */

function esc(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

function fecha(valor) {
    const m = String(valor || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
    return m ? `${m[3]}/${m[2]}/${m[1]}` : '-';
}

async function pedir(accion, { metodo = 'GET', datos = null, query = '' } = {}) {
    const opciones = { method: metodo, headers: { Accept: 'application/json' }, credentials: 'same-origin' };

    if (datos) {
        opciones.headers['Content-Type'] = 'application/json';
        opciones.body = JSON.stringify(datos);
    }

    const respuesta = await fetch(`${API_URL}?action=${accion}${query}`, opciones);
    const resultado = await respuesta.json().catch(() => ({}));

    if (!respuesta.ok || !resultado.ok) {
        const error = new Error(resultado.msg || 'No se pudo completar la operación.');
        error.errores = resultado.errors || null;
        throw error;
    }

    return resultado;
}

function mostrarMensaje(texto, lineas = null) {
    const caja = $('mensajeFormularioExoneracion');

    if (!texto && !lineas) {
        caja.hidden = true;
        caja.innerHTML = '';
        return;
    }

    caja.innerHTML = esc(texto || '') + (lineas ? `<ul class="traslado-mensaje__lista">${lineas.map((l) => `<li>${esc(l)}</li>`).join('')}</ul>` : '');
    caja.hidden = false;
    caja.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

function limpiarErrores() {
    mostrarMensaje('');
    formulario.querySelectorAll('.maintenance-form__error').forEach((e) => { e.textContent = ''; });
    formulario.querySelectorAll('.is-invalid').forEach((e) => e.classList.remove('is-invalid'));
}

function errorCampo(campo, idError, texto) {
    campo?.classList.add('is-invalid');
    const e = $(idError);
    if (e) e.textContent = texto;
}

/* --------------------------------------------------------------------------
 | Lista
 * ------------------------------------------------------------------------ */

async function cargar() {
    try {
        exoneraciones = (await pedir('listar')).data || [];
        filtrar();
    } catch (error) {
        console.error('Error al cargar exoneraciones:', error);
        $('totalExoneraciones').textContent = 'No se pudieron consultar las solicitudes.';
        tablaBody.innerHTML = '<tr><td colspan="7" class="maintenance-table-empty"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>No se pudieron cargar las solicitudes.</span></td></tr>';
    }
}

function normalizar(t) {
    return String(t || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
}

function filtrar() {
    const texto = normalizar($('buscarExoneracion')?.value);
    const causal = $('filtroCausalExoneracion')?.value || '';
    const estado = $('filtroEstadoExoneracion')?.value || '';

    filtradas = exoneraciones.filter((e) => {
        if (causal && e.exo_causal !== causal) return false;
        if (estado && e.exo_estado !== estado) return false;

        return texto === '' || [e.colegiado, e.documento, e.registro].some((v) => normalizar(v).includes(texto));
    });

    renderizar();
}

function limpiarFiltros() {
    $('buscarExoneracion').value = '';

    ['filtroCausalExoneracion', 'filtroEstadoExoneracion'].forEach((id) => {
        const s = $(id);
        if (!s) return;
        s.value = '';
        s.dispatchEvent(new Event('change', { bubbles: true }));
    });

    filtrar();
}

function renderizar() {
    $('totalExoneraciones').textContent = filtradas.length === 1 ? 'Se encontró 1 solicitud.' : `Se encontraron ${filtradas.length} solicitudes.`;

    if (filtradas.length === 0) {
        tablaBody.innerHTML = '<tr><td colspan="7" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>No hay solicitudes de exoneración.</span></td></tr>';
        return;
    }

    tablaBody.innerHTML = filtradas.map((e) => {
        const puedeEliminar = permisos.eliminar && ['Solicitada', 'Rechazada'].includes(e.exo_estado);
        const vigencia = e.vigencia ? `<br><small class="traslado-aviso ${e.vigencia === 'Vigente' ? 'traslado-aviso--cumplido' : 'traslado-aviso--pendiente'}">${esc(e.vigencia)}</small>` : '';

        return `
            <tr>
                <td class="column-id">${e.exo_id}</td>
                <td class="category-name">${esc(e.colegiado)}<br><small>${esc(e.documento)}${e.registro ? ' — Reg. ' + esc(e.registro) : ''}</small></td>
                <td>${esc(e.exo_causal)}</td>
                <td>${fecha(e.exo_fecha_solicitud)}</td>
                <td>${fecha(e.exo_fecha_inicio_resumen)}</td>
                <td><span class="status-badge ${ESTADOS_CLASE[e.exo_estado] || 'status-badge--neutral'}">${esc(e.exo_estado)}</span>${vigencia}</td>
                <td class="column-actions">
                    <div class="row-actions row-actions--inline">
                        <button type="button" class="row-actions-button" data-accion="gestionar" data-id="${e.exo_id}" title="Ver y gestionar" aria-label="Ver y gestionar la exoneración de ${esc(e.colegiado)}"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i></button>
                        ${puedeEliminar ? `<button type="button" class="row-actions-button row-actions-button--danger" data-accion="eliminar" data-id="${e.exo_id}" title="Eliminar" aria-label="Eliminar la solicitud de ${esc(e.colegiado)}"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>` : ''}
                    </div>
                </td>
            </tr>`;
    }).join('');
}

async function eliminar(id) {
    const e = exoneraciones.find((x) => x.exo_id === id);

    const ok = await window.cplConfirmar({
        titulo: 'Eliminar solicitud',
        mensaje: `¿Eliminar la solicitud de exoneración de ${e?.colegiado || 'este colegiado'}?`,
        ayuda: 'Solo se pueden eliminar las solicitudes pendientes o rechazadas. No se puede deshacer.',
        textoAceptar: 'Eliminar',
        icono: 'fa-trash-can',
        variante: 'peligro'
    });

    if (!ok) return;

    try {
        await pedir('eliminar', { metodo: 'POST', datos: { exo_id: id } });
        await cargar();
    } catch (error) {
        await window.cplAvisar({ titulo: 'No se pudo eliminar', mensaje: error.message, icono: 'fa-circle-exclamation', variante: 'peligro' });
    }
}

/* --------------------------------------------------------------------------
 | Catálogos y detalle
 * ------------------------------------------------------------------------ */

function poblar(select, opciones, textoVacio) {
    select.innerHTML = `<option value="">${esc(textoVacio)}</option>` + opciones.map(([v, t]) => `<option value="${esc(v)}">${esc(t)}</option>`).join('');
}

function fijar(select, valor) {
    select.value = valor ?? '';
    select.dispatchEvent(new Event('change', { bubbles: true }));
}

async function asegurarCatalogos() {
    if (catalogos) return;

    catalogos = (await pedir('catalogos')).data;

    poblar(campoColegiado, catalogos.colegiados.map((c) => [c.col_id, c.etiqueta]), 'Selecciona al colegiado');
    poblar(campoCausal, catalogos.causales.map((c) => [c.clave, c.texto]), 'Selecciona la causal');

    $('listaDocumentosExo').innerHTML = catalogos.documentos.map((d) => `
        <label class="traslado-check">
            <input type="checkbox" data-doc="${esc(d.campo)}">
            <span><strong>Art. 78.${esc(d.inciso)}</strong> — ${esc(d.texto)}</span>
        </label>`).join('');
}

function mostrarVista(verDetalle) {
    vistaLista.hidden = verDetalle;
    vistaDetalle.hidden = !verDetalle;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function volverALista() {
    if (guardando) return;
    mostrarVista(false);
    cargar();
}

function aplicarCausal() {
    const causal = campoCausal.value;

    $('grupoAusenciaDesde').hidden = causal !== 'Ausencia del país';
    $('grupoAusenciaHasta').hidden = causal !== 'Ausencia del país';
    $('marcaDetalleObligatorio').hidden = causal !== 'Otra';
}

function aplicarSolicitante() {
    const esRepresentante = campoSolicitante.value === 'Representante';

    $('grupoReprNombre').hidden = !esRepresentante;
    $('grupoReprDocumento').hidden = !esRepresentante;
}

async function abrirNueva() {
    try {
        await asegurarCatalogos();
    } catch (error) {
        await window.cplAvisar({ titulo: 'No se pudo abrir el formulario', mensaje: error.message, icono: 'fa-circle-exclamation', variante: 'peligro' });
        return;
    }

    actual = null;
    rellenar(null);
    mostrarVista(true);
}

async function abrirExistente(id) {
    try {
        await asegurarCatalogos();
        actual = (await pedir('obtener', { query: `&exo_id=${id}` })).data;
    } catch (error) {
        await window.cplAvisar({ titulo: 'No se pudo abrir la solicitud', mensaje: error.message, icono: 'fa-circle-exclamation', variante: 'peligro' });
        return;
    }

    rellenar(actual);
    mostrarVista(true);
}

function rellenar(e) {
    limpiarErrores();

    $('exoneracionId').value = e ? e.exo_id : '';
    $('tituloVistaExoneracion').textContent = e ? `Exoneración #${e.exo_id}` : 'Nueva solicitud';
    $('descripcionVistaExoneracion').textContent = e
        ? `${e.colegiado} — ${e.exo_causal}`
        : 'Registra la solicitud y verifica los documentos del Art. 78.';

    const badge = $('badgeEstadoExoneracion');
    badge.hidden = !e;
    if (e) {
        badge.textContent = e.exo_estado;
        badge.className = `status-badge ${ESTADOS_CLASE[e.exo_estado] || 'status-badge--neutral'}`;
    }

    fijar(campoColegiado, e ? e.col_id : '');
    fijar(campoCausal, e ? e.exo_causal : '');
    fijar(campoSolicitante, e ? e.exo_solicitante : 'Colegiado');
    fijar(campoMedio, e ? e.exo_medio : 'Escrito');
    aplicarCausal();
    aplicarSolicitante();

    $('exoAusenciaDesde').value = e ? e.exo_ausencia_desde : '';
    $('exoAusenciaHasta').value = e ? e.exo_ausencia_hasta : '';
    $('exoDetalle').value = e ? e.exo_detalle : '';
    $('exoReprNombre').value = e ? e.exo_repr_nombre : '';
    $('exoReprDocumento').value = e ? e.exo_repr_documento : '';
    $('exoTasaRecibo').value = e ? e.exo_tasa_recibo : '';
    $('exoAporteRecibo').value = e ? e.exo_aporte_recibo : '';
    $('exoResolucionNro').value = e ? e.exo_resolucion_nro : '';
    $('exoResolucionFecha').value = e ? e.exo_resolucion_fecha : '';
    $('exoFechaInicio').value = e ? e.exo_fecha_inicio : '';

    formulario.querySelectorAll('[data-doc]').forEach((c) => { c.checked = Boolean(e && e.documentos && e.documentos[c.dataset.doc]); });

    pintarVerificacion(e ? e.verificacion : null);
    pintarSeguimiento(e);
    aplicarModo(e);
}

function pintarVerificacion(v) {
    const panel = $('panelVerificacionExo');

    if (!v) {
        panel.hidden = true;
        $('listaVerificacionExo').innerHTML = '';
        return;
    }

    $('listaVerificacionExo').innerHTML = v.criterios.map((c) => `
        <li class="traslado-verificacion__item traslado-verificacion__item--${c.cumple ? 'ok' : 'falla'}">
            <i class="fa-solid ${c.cumple ? 'fa-circle-check' : 'fa-circle-xmark'}" aria-hidden="true"></i>
            <span><strong>Art. 78.${esc(c.inciso)}</strong> — ${esc(c.titulo)}<br><small>${esc(c.detalle)}</small></span>
        </li>`).join('') + `
        <li class="traslado-verificacion__resumen traslado-verificacion__resumen--${v.cumple_todo ? 'ok' : 'falla'}">
            ${v.cumple_todo ? 'El colegiado no tiene deudas vencidas: cumple la constancia de no adeudos.' : 'El colegiado tiene deudas vencidas: no se podrá otorgar hasta regularizarlas.'}
        </li>`;
    panel.hidden = false;
}

async function verificarColegiadoElegido() {
    const colId = Number(campoColegiado.value || 0);

    if (colId <= 0) {
        pintarVerificacion(null);
        return;
    }

    try {
        pintarVerificacion((await pedir('verificar', { query: `&col_id=${colId}` })).data);
    } catch (error) {
        pintarVerificacion(null);
    }
}

function pintarSeguimiento(e) {
    $('bloqueSeguimientoExo').hidden = !e;

    if (!e) return;

    const items = [`<li><strong>Solicitud:</strong> ${fecha(e.exo_fecha_solicitud)} (${esc(e.exo_solicitante === 'Representante' ? 'por representante' : 'por el colegiado')}, ${esc(e.exo_medio.toLowerCase())})</li>`];

    if (e.exo_fecha_otorgamiento) items.push(`<li><strong>Otorgada:</strong> ${fecha(e.exo_fecha_otorgamiento)} — rige desde el ${fecha(e.exo_fecha_inicio)}${e.vigencia ? ` (${esc(e.vigencia)})` : ''}</li>`);
    if (e.exo_estado === 'Otorgada') items.push(`<li><strong>Publicación de la resolución:</strong> ${e.exo_fecha_publicacion ? fecha(e.exo_fecha_publicacion) : 'pendiente de registrar'}</li>`);
    if (e.exo_estado === 'Rechazada') items.push(`<li><strong>Rechazada:</strong> ${esc(e.exo_motivo_rechazo || '-')}</li>`);
    if (e.exo_estado === 'Revocada') items.push(`<li><strong>Revocada:</strong> ${fecha(e.exo_fecha_revocacion)} — ${esc(e.exo_motivo_revocacion || '-')} (vuelve al régimen regular de aportes)</li>`);

    $('listaSeguimientoExo').innerHTML = items.join('');
}

function aplicarModo(e) {
    const estado = e ? e.exo_estado : 'Nueva';
    const editable = !e || estado === 'Solicitada';

    formulario.querySelectorAll('input:not([type="hidden"]), select, textarea').forEach((el) => { el.disabled = !editable; });
    formulario.querySelectorAll('select[data-cs-select]').forEach((s) => s.dispatchEvent(new Event('change', { bubbles: true })));

    $('accionesGuardarExo').hidden = !editable || (e ? !permisos.editar : !permisos.crear);

    const flujo = {
        otorgar: Boolean(e) && estado === 'Solicitada' && permisos.editar,
        rechazar: Boolean(e) && estado === 'Solicitada' && permisos.editar,
        publicar: Boolean(e) && estado === 'Otorgada' && !e.exo_fecha_publicacion && permisos.editar,
        revocar: Boolean(e) && estado === 'Otorgada' && permisos.editar
    };

    $('btnOtorgarExo').hidden = !flujo.otorgar;
    $('btnRechazarExo').hidden = !flujo.rechazar;
    $('btnPublicarExo').hidden = !flujo.publicar;
    $('btnRevocarExo').hidden = !flujo.revocar;
    $('accionesFlujoExo').hidden = !Object.values(flujo).some(Boolean);
}

/* --------------------------------------------------------------------------
 | Guardar y flujo
 * ------------------------------------------------------------------------ */

function leer() {
    const doc = {};
    formulario.querySelectorAll('[data-doc]').forEach((c) => { doc[c.dataset.doc] = c.checked; });

    return {
        exo_id: Number($('exoneracionId').value || 0),
        col_id: Number(campoColegiado.value || 0),
        exo_causal: campoCausal.value,
        exo_detalle: $('exoDetalle').value.trim(),
        exo_ausencia_desde: $('exoAusenciaDesde').value,
        exo_ausencia_hasta: $('exoAusenciaHasta').value,
        exo_solicitante: campoSolicitante.value,
        exo_repr_nombre: $('exoReprNombre').value.trim(),
        exo_repr_documento: $('exoReprDocumento').value.trim(),
        exo_medio: campoMedio.value,
        exo_tasa_recibo: $('exoTasaRecibo').value.trim(),
        exo_aporte_recibo: $('exoAporteRecibo').value.trim(),
        exo_resolucion_nro: $('exoResolucionNro').value.trim(),
        exo_resolucion_fecha: $('exoResolucionFecha').value,
        exo_fecha_inicio: $('exoFechaInicio').value,
        ...doc
    };
}

function pintarErroresServidor(errores) {
    const mapa = {
        col_id: [campoColegiado, 'errorExoColegiado'],
        exo_causal: [campoCausal, 'errorExoCausal'],
        exo_detalle: [$('exoDetalle'), 'errorExoDetalle'],
        exo_ausencia_desde: [$('exoAusenciaDesde'), 'errorExoAusenciaDesde'],
        exo_ausencia_hasta: [$('exoAusenciaHasta'), 'errorExoAusenciaHasta'],
        exo_repr_nombre: [$('exoReprNombre'), 'errorExoReprNombre'],
        exo_repr_documento: [$('exoReprDocumento'), 'errorExoReprDocumento'],
        exo_resolucion_fecha: [$('exoResolucionFecha'), 'errorExoResolucionFecha'],
        exo_fecha_inicio: [$('exoFechaInicio'), 'errorExoFechaInicio']
    };

    Object.entries(errores || {}).forEach(([clave, texto]) => {
        if (mapa[clave]) errorCampo(mapa[clave][0], mapa[clave][1], texto);
    });
}

async function guardar(evento) {
    evento.preventDefault();

    if (guardando) return;

    limpiarErrores();

    const datos = leer();
    const nueva = datos.exo_id === 0;

    guardando = true;
    $('btnGuardarExo').disabled = true;
    $('textoBtnGuardarExo').textContent = 'Guardando...';

    try {
        actual = (await pedir(nueva ? 'crear' : 'actualizar', { metodo: 'POST', datos })).data;
        rellenar(actual);
        await cargar();
        await window.cplAvisar({
            titulo: nueva ? 'Solicitud registrada' : 'Solicitud actualizada',
            mensaje: nueva ? 'La solicitud quedó en estado «Solicitada». Completa la resolución y otórgala, o recházala.' : 'Los cambios se guardaron.',
            icono: 'fa-circle-check',
            variante: 'ok'
        });
    } catch (error) {
        console.error('Error al guardar la exoneración:', error);
        pintarErroresServidor(error.errores);

        if (!error.errores || Object.keys(error.errores).length === 0) {
            await window.cplAvisar({ titulo: 'No se pudo guardar', mensaje: error.message, icono: 'fa-circle-exclamation', variante: 'peligro' });
        }
    } finally {
        guardando = false;
        $('btnGuardarExo').disabled = false;
        $('textoBtnGuardarExo').textContent = 'Aceptar';
    }
}

async function ejecutarPaso(accion, datos, titulo) {
    try {
        const resultado = await pedir(accion, { metodo: 'POST', datos: { exo_id: actual.exo_id, ...datos } });
        actual = resultado.data;
        rellenar(actual);
        await cargar();
        await window.cplAvisar({ titulo, mensaje: resultado.msg, icono: 'fa-circle-check', variante: 'ok' });
    } catch (error) {
        console.error(`Error en ${accion}:`, error);
        const lineas = error.errores?.general ? String(error.errores.general).split('\n').filter(Boolean) : null;

        if (lineas) {
            mostrarMensaje(error.message, lineas);
        } else {
            await window.cplAvisar({ titulo: 'No se pudo completar', mensaje: error.message, icono: 'fa-circle-exclamation', variante: 'peligro' });
        }
    }
}

async function otorgar() {
    const ok = await window.cplConfirmar({
        titulo: 'Otorgar exoneración',
        mensaje: `¿Otorgar la exoneración de cuotas a ${actual.colegiado}?`,
        ayuda: 'Se comprueban los documentos del Art. 78, que no tenga deudas y la resolución del Art. 79. Desde la fecha de inicio dejan de generarse sus cuotas.',
        textoAceptar: 'Otorgar',
        icono: 'fa-circle-check',
        variante: 'ok'
    });

    if (ok) await ejecutarPaso('otorgar_exoneracion', {}, 'Exoneración otorgada');
}

async function rechazar() {
    const motivo = await window.cplPedirTexto({
        titulo: 'Rechazar solicitud',
        mensaje: `Indica el motivo por el que se rechaza la solicitud de ${actual.colegiado}.`,
        etiqueta: 'Motivo del rechazo',
        placeholder: 'Ej: No acreditó la causal de salud'
    });

    if (motivo === null || motivo === undefined) return;

    await ejecutarPaso('rechazar_exoneracion', { motivo }, 'Solicitud rechazada');
}

async function publicar() {
    const ok = await window.cplConfirmar({
        titulo: 'Publicación de la resolución',
        mensaje: '¿Registrar que hoy se publicó la resolución de exoneración?',
        ayuda: 'Art. 79: la resolución que otorga la exoneración es emitida y publicada por el Consejo Directivo Departamental.',
        textoAceptar: 'Registrar',
        icono: 'fa-bullhorn',
        variante: 'ok'
    });

    if (ok) await ejecutarPaso('registrar_publicacion_exoneracion', {}, 'Publicación registrada');
}

async function revocar() {
    const motivo = await window.cplPedirTexto({
        titulo: 'Revocar exoneración',
        mensaje: `El colegiado ${actual.colegiado} vuelve al régimen de aportes regulares desde hoy. Indica el motivo de la revocación.`,
        etiqueta: 'Motivo de la revocación',
        placeholder: 'Ej: El colegiado retomó el ejercicio de la profesión'
    });

    if (motivo === null || motivo === undefined) return;

    await ejecutarPaso('revocar_exoneracion', { motivo }, 'Exoneración revocada');
}
})();
