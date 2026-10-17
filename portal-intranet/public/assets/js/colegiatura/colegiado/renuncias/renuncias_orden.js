/* Renuncia a la Orden Profesional (Estatuto Art. 24.a y 88.d). */
(function () {
'use strict';

const API_URL = `${window.basePath}/api/colegiatura/colegiado/renuncias/renuncias_orden`;
const permisos = window.renunciaPermisos || { crear: false, editar: false, eliminar: false };

let renuncias = [];
let filtradas = [];
let catalogos = null;
let actual = null;
let guardando = false;

const $ = (id) => document.getElementById(id);

const vistaLista = $('vistaListaRenuncias');
const vistaDetalle = $('vistaRenuncia');
const formulario = $('formRenuncia');
const tablaBody = $('tablaRenunciasBody');
const campoColegiado = $('renColegiado');
const campoMedio = $('renMedio');

const ESTADOS_CLASE = {
    Solicitada: 'status-badge--neutral',
    Aceptada: 'status-badge--active',
    Rechazada: 'status-badge--inactive'
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar);
} else {
    iniciar();
}

async function iniciar() {
    $('btnNuevaRenuncia')?.addEventListener('click', abrirNueva);
    $('btnVolverListaRenuncias')?.addEventListener('click', volverALista);
    $('btnCancelarRen')?.addEventListener('click', volverALista);
    $('buscarRenuncia')?.addEventListener('input', filtrar);
    $('filtroEstadoRenuncia')?.addEventListener('change', filtrar);
    $('btnLimpiarFiltrosRenuncia')?.addEventListener('click', limpiarFiltros);
    campoColegiado?.addEventListener('change', informarColegiadoElegido);
    formulario?.addEventListener('submit', guardar);
    $('btnAceptarRen')?.addEventListener('click', aceptar);
    $('btnRechazarRen')?.addEventListener('click', rechazar);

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
    const caja = $('mensajeFormularioRenuncia');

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
        renuncias = (await pedir('listar')).data || [];
        filtrar();
    } catch (error) {
        console.error('Error al cargar renuncias:', error);
        $('totalRenuncias').textContent = 'No se pudieron consultar las solicitudes.';
        tablaBody.innerHTML = '<tr><td colspan="6" class="maintenance-table-empty"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>No se pudieron cargar las solicitudes.</span></td></tr>';
    }
}

function normalizar(t) {
    return String(t || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
}

function filtrar() {
    const texto = normalizar($('buscarRenuncia')?.value);
    const estado = $('filtroEstadoRenuncia')?.value || '';

    filtradas = renuncias.filter((r) => {
        if (estado && r.ren_estado !== estado) return false;

        return texto === '' || [r.colegiado, r.documento, r.registro].some((v) => normalizar(v).includes(texto));
    });

    renderizar();
}

function limpiarFiltros() {
    $('buscarRenuncia').value = '';

    const s = $('filtroEstadoRenuncia');
    if (s) {
        s.value = '';
        s.dispatchEvent(new Event('change', { bubbles: true }));
    }

    filtrar();
}

function renderizar() {
    $('totalRenuncias').textContent = filtradas.length === 1 ? 'Se encontró 1 solicitud.' : `Se encontraron ${filtradas.length} solicitudes.`;

    if (filtradas.length === 0) {
        tablaBody.innerHTML = '<tr><td colspan="6" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>No hay solicitudes de renuncia.</span></td></tr>';
        return;
    }

    tablaBody.innerHTML = filtradas.map((r) => {
        const puedeEliminar = permisos.eliminar && ['Solicitada', 'Rechazada'].includes(r.ren_estado);

        return `
            <tr>
                <td class="column-id">${r.ren_id}</td>
                <td class="category-name">${esc(r.colegiado)}<br><small>${esc(r.documento)}${r.registro ? ' — Reg. ' + esc(r.registro) : ''}</small></td>
                <td>${fecha(r.ren_fecha_solicitud)}</td>
                <td>${fecha(r.ren_fecha_retiro_resumen)}</td>
                <td><span class="status-badge ${ESTADOS_CLASE[r.ren_estado] || 'status-badge--neutral'}">${esc(r.ren_estado)}</span></td>
                <td class="column-actions">
                    <div class="row-actions row-actions--inline">
                        <button type="button" class="row-actions-button" data-accion="gestionar" data-id="${r.ren_id}" title="Ver y gestionar" aria-label="Ver y gestionar la renuncia de ${esc(r.colegiado)}"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i></button>
                        ${puedeEliminar ? `<button type="button" class="row-actions-button row-actions-button--danger" data-accion="eliminar" data-id="${r.ren_id}" title="Eliminar" aria-label="Eliminar la solicitud de ${esc(r.colegiado)}"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>` : ''}
                    </div>
                </td>
            </tr>`;
    }).join('');
}

async function eliminar(id) {
    const r = renuncias.find((x) => x.ren_id === id);

    const ok = await window.cplConfirmar({
        titulo: 'Eliminar solicitud',
        mensaje: `¿Eliminar la solicitud de renuncia de ${r?.colegiado || 'este colegiado'}?`,
        ayuda: 'Solo se pueden eliminar las solicitudes pendientes o rechazadas. No se puede deshacer.',
        textoAceptar: 'Eliminar',
        icono: 'fa-trash-can',
        variante: 'peligro'
    });

    if (!ok) return;

    try {
        await pedir('eliminar', { metodo: 'POST', datos: { ren_id: id } });
        await cargar();
    } catch (error) {
        await window.cplAvisar({ titulo: 'No se pudo eliminar', mensaje: error.message, icono: 'fa-circle-exclamation', variante: 'peligro' });
    }
}

/* --------------------------------------------------------------------------
 | Detalle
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

async function abrirNueva() {
    try {
        // El catálogo cambia (un retirado deja de ser elegible): se vuelve a pedir cada vez.
        catalogos = null;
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
        catalogos = null;
        await asegurarCatalogos();
        actual = (await pedir('obtener', { query: `&ren_id=${id}` })).data;
    } catch (error) {
        await window.cplAvisar({ titulo: 'No se pudo abrir la solicitud', mensaje: error.message, icono: 'fa-circle-exclamation', variante: 'peligro' });
        return;
    }

    // Una renuncia ya aceptada no está entre los elegibles: se agrega su colegiado para poder mostrarlo.
    if (!catalogos.colegiados.some((c) => c.col_id === actual.col_id)) {
        campoColegiado.insertAdjacentHTML('beforeend', `<option value="${actual.col_id}">${esc(actual.colegiado)} — ${esc(actual.documento)}</option>`);
    }

    rellenar(actual);
    mostrarVista(true);
}

function rellenar(r) {
    limpiarErrores();

    $('renunciaId').value = r ? r.ren_id : '';
    $('tituloVistaRenuncia').textContent = r ? `Renuncia #${r.ren_id}` : 'Nueva solicitud';
    $('descripcionVistaRenuncia').textContent = r ? r.colegiado : 'Registra la solicitud de renuncia del colegiado.';

    const badge = $('badgeEstadoRenuncia');
    badge.hidden = !r;
    if (r) {
        badge.textContent = r.ren_estado;
        badge.className = `status-badge ${ESTADOS_CLASE[r.ren_estado] || 'status-badge--neutral'}`;
    }

    fijar(campoColegiado, r ? r.col_id : '');
    fijar(campoMedio, r ? r.ren_medio : 'Escrito');
    $('renMotivo').value = r ? r.ren_motivo : '';
    $('renDocCarta').checked = Boolean(r && r.ren_doc_carta);
    $('renCarneDevuelto').checked = Boolean(r && r.ren_carne_devuelto);
    $('renResolucionNro').value = r ? r.ren_resolucion_nro : '';
    $('renResolucionFecha').value = r ? r.ren_resolucion_fecha : '';

    pintarInformacion(r ? r.informacion : null);
    pintarSeguimiento(r);
    aplicarModo(r);
}

function pintarInformacion(info) {
    const panel = $('panelInformacionRen');

    if (!info) {
        panel.hidden = true;
        $('listaInformacionRen').innerHTML = '';
        return;
    }

    $('listaInformacionRen').innerHTML = info.avisos.map((a) => `
        <li class="traslado-verificacion__item traslado-verificacion__item--${a.alerta ? 'falla' : 'ok'}">
            <i class="fa-solid ${a.alerta ? 'fa-triangle-exclamation' : 'fa-circle-check'}" aria-hidden="true"></i>
            <span><strong>${esc(a.titulo)}</strong><br><small>${esc(a.detalle)}</small></span>
        </li>`).join('');
    panel.hidden = false;
}

async function informarColegiadoElegido() {
    const colId = Number(campoColegiado.value || 0);

    if (colId <= 0 || (actual && actual.col_id === colId && actual.ren_estado !== 'Solicitada')) {
        pintarInformacion(null);
        return;
    }

    try {
        pintarInformacion((await pedir('informacion', { query: `&col_id=${colId}` })).data);
    } catch (error) {
        pintarInformacion(null);
    }
}

function pintarSeguimiento(r) {
    $('bloqueSeguimientoRen').hidden = !r;

    if (!r) return;

    const items = [`<li><strong>Solicitud:</strong> ${fecha(r.ren_fecha_solicitud)} (${esc(r.ren_medio.toLowerCase())})</li>`];

    if (r.ren_estado === 'Aceptada') items.push(`<li><strong>Aceptada:</strong> retirado del registro el ${fecha(r.ren_fecha_retiro)}. Su estado pasó a «Retirado». La renuncia es definitiva (Art. 24.a).</li>`);
    if (r.ren_estado === 'Rechazada') items.push(`<li><strong>Rechazada:</strong> ${esc(r.ren_motivo_rechazo || '-')}</li>`);

    $('listaSeguimientoRen').innerHTML = items.join('');
}

function aplicarModo(r) {
    const estado = r ? r.ren_estado : 'Nueva';
    const editable = !r || estado === 'Solicitada';

    formulario.querySelectorAll('input:not([type="hidden"]), select, textarea').forEach((el) => { el.disabled = !editable; });
    formulario.querySelectorAll('select[data-cs-select]').forEach((s) => s.dispatchEvent(new Event('change', { bubbles: true })));

    $('accionesGuardarRen').hidden = !editable || (r ? !permisos.editar : !permisos.crear);

    const flujo = {
        aceptar: Boolean(r) && estado === 'Solicitada' && permisos.editar,
        rechazar: Boolean(r) && estado === 'Solicitada' && permisos.editar
    };

    $('btnAceptarRen').hidden = !flujo.aceptar;
    $('btnRechazarRen').hidden = !flujo.rechazar;
    $('accionesFlujoRen').hidden = !Object.values(flujo).some(Boolean);
}

/* --------------------------------------------------------------------------
 | Guardar y flujo
 * ------------------------------------------------------------------------ */

function leer() {
    return {
        ren_id: Number($('renunciaId').value || 0),
        col_id: Number(campoColegiado.value || 0),
        ren_medio: campoMedio.value,
        ren_motivo: $('renMotivo').value.trim(),
        ren_doc_carta: $('renDocCarta').checked,
        ren_carne_devuelto: $('renCarneDevuelto').checked,
        ren_resolucion_nro: $('renResolucionNro').value.trim(),
        ren_resolucion_fecha: $('renResolucionFecha').value
    };
}

function pintarErroresServidor(errores) {
    const mapa = {
        col_id: [campoColegiado, 'errorRenColegiado'],
        ren_resolucion_fecha: [$('renResolucionFecha'), 'errorRenResolucionFecha']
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
    const nueva = datos.ren_id === 0;

    guardando = true;
    $('btnGuardarRen').disabled = true;
    $('textoBtnGuardarRen').textContent = 'Guardando...';

    try {
        actual = (await pedir(nueva ? 'crear' : 'actualizar', { metodo: 'POST', datos })).data;
        rellenar(actual);
        await cargar();
        await window.cplAvisar({
            titulo: nueva ? 'Solicitud registrada' : 'Solicitud actualizada',
            mensaje: nueva ? 'La solicitud quedó en estado «Solicitada». Marca la carta de renuncia firmada y acéptala, o recházala.' : 'Los cambios se guardaron.',
            icono: 'fa-circle-check',
            variante: 'ok'
        });
    } catch (error) {
        console.error('Error al guardar la renuncia:', error);
        pintarErroresServidor(error.errores);

        if (!error.errores || Object.keys(error.errores).length === 0) {
            await window.cplAvisar({ titulo: 'No se pudo guardar', mensaje: error.message, icono: 'fa-circle-exclamation', variante: 'peligro' });
        }
    } finally {
        guardando = false;
        $('btnGuardarRen').disabled = false;
        $('textoBtnGuardarRen').textContent = 'Aceptar';
    }
}

async function ejecutarPaso(accion, datos, titulo) {
    try {
        const resultado = await pedir(accion, { metodo: 'POST', datos: { ren_id: actual.ren_id, ...datos } });
        actual = resultado.data;
        catalogos = null;
        rellenar(actual);
        await cargar();
        await window.cplAvisar({ titulo, mensaje: resultado.msg, icono: 'fa-circle-check', variante: 'ok' });
    } catch (error) {
        console.error(`Error en ${accion}:`, error);
        const lineas = error.errores?.general ? [String(error.errores.general)] : null;

        if (lineas) {
            mostrarMensaje(error.message, lineas);
        } else {
            await window.cplAvisar({ titulo: 'No se pudo completar', mensaje: error.message, icono: 'fa-circle-exclamation', variante: 'peligro' });
        }
    }
}

async function aceptar() {
    const ok = await window.cplConfirmar({
        titulo: 'Aceptar renuncia',
        mensaje: `¿Aceptar la renuncia de ${actual.colegiado} a la Orden?`,
        ayuda: 'Su inscripción se retira de inmediato del registro (Art. 88.d) y su estado pasa a «Retirado». La renuncia es definitiva: no se puede deshacer.',
        textoAceptar: 'Aceptar renuncia',
        icono: 'fa-person-walking-arrow-right',
        variante: 'peligro'
    });

    if (ok) await ejecutarPaso('aceptar_renuncia', {}, 'Renuncia aceptada');
}

async function rechazar() {
    const motivo = await window.cplPedirTexto({
        titulo: 'Rechazar solicitud',
        mensaje: `Indica el motivo por el que se rechaza la solicitud de ${actual.colegiado}.`,
        etiqueta: 'Motivo del rechazo',
        placeholder: 'Ej: El colegiado desistió'
    });

    if (motivo === null || motivo === undefined) return;

    await ejecutarPaso('rechazar_renuncia', { motivo }, 'Solicitud rechazada');
}
})();
