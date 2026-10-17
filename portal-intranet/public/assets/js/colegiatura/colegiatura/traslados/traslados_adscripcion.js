/* Traslados de adscripción entre Consejos Departamentales (Estatuto/Reglamento Art. 49 a 52). */
(function () {
'use strict';

const API_URL = `${window.basePath}/api/colegiatura/colegiatura/traslados/traslados_adscripcion`;
const permisos = window.trasladoPermisos || { crear: false, editar: false, eliminar: false };

let traslados = [];
let filtrados = [];
let catalogos = null;
let actual = null; // traslado abierto en la vista de detalle (datos de la API), o null si es uno nuevo
let guardando = false;

const $ = (id) => document.getElementById(id);

const vistaLista = $('vistaListaTraslados');
const vistaTraslado = $('vistaTraslado');
const formTraslado = $('formTraslado');
const tablaBody = $('tablaTrasladosBody');
const totalTraslados = $('totalTraslados');
const campoTipo = $('trasladoTipo');
const campoColegiado = $('trasladoColegiado');
const campoSedeDestino = $('trasladoSedeDestino');
const campoSedeOrigen = $('trasladoSedeOrigen');
const campoTipoDoc = $('trasladoTipoDoc');

const ESTADOS_CLASE = {
    Solicitado: 'status-badge--neutral',
    Aprobado: 'status-badge--info',
    Completado: 'status-badge--active',
    Rechazado: 'status-badge--inactive'
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar);
} else {
    iniciar();
}

async function iniciar() {
    $('btnNuevoTraslado')?.addEventListener('click', abrirNuevo);
    $('btnVolverListaTraslados')?.addEventListener('click', volverALista);
    $('btnCancelarTraslado')?.addEventListener('click', volverALista);
    $('buscarTraslado')?.addEventListener('input', filtrar);
    $('filtroTipoTraslado')?.addEventListener('change', filtrar);
    $('filtroEstadoTraslado')?.addEventListener('change', filtrar);
    $('btnLimpiarFiltrosTraslado')?.addEventListener('click', limpiarFiltros);
    campoTipo?.addEventListener('change', aplicarTipo);
    campoColegiado?.addEventListener('change', verificarColegiadoElegido);
    $('trasladoCosto')?.addEventListener('input', actualizarReparto);
    formTraslado?.addEventListener('submit', guardar);
    $('btnAprobarTraslado')?.addEventListener('click', aprobar);
    $('btnRechazarTraslado')?.addEventListener('click', rechazar);
    $('btnCompletarTraslado')?.addEventListener('click', completar);
    $('btnRegistrarAviso')?.addEventListener('click', registrarAviso);

    formTraslado?.addEventListener('input', (e) => e.target.classList?.remove('is-invalid'));
    formTraslado?.addEventListener('change', (e) => e.target.classList?.remove('is-invalid'));

    tablaBody?.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-accion]');
        if (!boton) return;

        const id = Number(boton.dataset.id);

        if (boton.dataset.accion === 'gestionar') abrirExistente(id);
        else if (boton.dataset.accion === 'eliminar') eliminar(id);
    });

    await cargarTraslados();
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

function soles(valor) {
    return `S/ ${Number(valor || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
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
    const caja = $('mensajeFormularioTraslado');
    if (!caja) return;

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
    formTraslado.querySelectorAll('.maintenance-form__error').forEach((e) => { e.textContent = ''; });
    formTraslado.querySelectorAll('.is-invalid').forEach((e) => e.classList.remove('is-invalid'));
}

function errorCampo(campo, idError, texto) {
    campo?.classList.add('is-invalid');
    const e = $(idError);
    if (e) e.textContent = texto;
}

/* --------------------------------------------------------------------------
 | Lista
 * ------------------------------------------------------------------------ */

async function cargarTraslados() {
    try {
        const resultado = await pedir('listar');
        traslados = resultado.data || [];
        filtrar();
    } catch (error) {
        console.error('Error al cargar traslados:', error);
        totalTraslados.textContent = 'No se pudieron consultar los traslados.';
        tablaBody.innerHTML = '<tr><td colspan="8" class="maintenance-table-empty"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>No se pudieron cargar los traslados.</span></td></tr>';
    }
}

function normalizar(t) {
    return String(t || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
}

function filtrar() {
    const texto = normalizar($('buscarTraslado')?.value);
    const tipo = $('filtroTipoTraslado')?.value || '';
    const estado = $('filtroEstadoTraslado')?.value || '';

    filtrados = traslados.filter((t) => {
        if (tipo && t.tas_tipo !== tipo) return false;
        if (estado && t.tas_estado !== estado) return false;

        return texto === '' || [t.solicitante, t.documento, t.tas_sede_origen, t.tas_sede_destino].some((v) => normalizar(v).includes(texto));
    });

    renderizarLista();
}

function limpiarFiltros() {
    $('buscarTraslado').value = '';

    ['filtroTipoTraslado', 'filtroEstadoTraslado'].forEach((id) => {
        const s = $(id);
        if (!s) return;
        s.value = '';
        s.dispatchEvent(new Event('change', { bubbles: true }));
    });

    filtrar();
}

function renderizarLista() {
    totalTraslados.textContent = filtrados.length === 1 ? 'Se encontró 1 traslado.' : `Se encontraron ${filtrados.length} traslados.`;

    if (filtrados.length === 0) {
        tablaBody.innerHTML = '<tr><td colspan="8" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>No hay traslados registrados.</span></td></tr>';
        return;
    }

    tablaBody.innerHTML = filtrados.map((t) => {
        const saliente = t.tas_tipo === 'Saliente';
        const puedeEliminar = permisos.eliminar && ['Solicitado', 'Rechazado'].includes(t.tas_estado);
        const aviso = t.aviso_estado && t.aviso_estado !== 'No aplica'
            ? `<br><small class="traslado-aviso traslado-aviso--${esc(t.aviso_estado.split(' ')[0].toLowerCase())}">Aviso: ${esc(t.aviso_estado)}${t.aviso_estado === 'Pendiente' ? ` (vence ${fecha(t.aviso_limite)})` : ''}</small>`
            : '';

        return `
            <tr>
                <td class="column-id">${t.tas_id}</td>
                <td class="category-name">${esc(t.solicitante)}<br><small>${esc(t.documento)}</small></td>
                <td><span class="status-badge status-badge--neutral"><i class="fa-solid ${saliente ? 'fa-arrow-right-from-bracket' : 'fa-arrow-right-to-bracket'}" aria-hidden="true"></i> ${esc(t.tas_tipo)}</span></td>
                <td>${esc(t.tas_sede_origen)}</td>
                <td>${esc(t.tas_sede_destino)}</td>
                <td>${fecha(t.tas_fecha_solicitud)}</td>
                <td><span class="status-badge ${ESTADOS_CLASE[t.tas_estado] || 'status-badge--neutral'}">${esc(t.tas_estado)}</span>${aviso}</td>
                <td class="column-actions">
                    <div class="row-actions row-actions--inline">
                        <button type="button" class="row-actions-button" data-accion="gestionar" data-id="${t.tas_id}" title="Ver y gestionar" aria-label="Ver y gestionar el traslado de ${esc(t.solicitante)}"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i></button>
                        ${puedeEliminar ? `<button type="button" class="row-actions-button row-actions-button--danger" data-accion="eliminar" data-id="${t.tas_id}" title="Eliminar" aria-label="Eliminar el traslado de ${esc(t.solicitante)}"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>` : ''}
                    </div>
                </td>
            </tr>`;
    }).join('');
}

async function eliminar(id) {
    const t = traslados.find((x) => x.tas_id === id);

    const ok = await window.cplConfirmar({
        titulo: 'Eliminar traslado',
        mensaje: `¿Eliminar el traslado de ${t?.solicitante || 'este colegiado'}?`,
        ayuda: 'Solo se pueden eliminar los traslados solicitados o rechazados. No se puede deshacer.',
        textoAceptar: 'Eliminar',
        icono: 'fa-trash-can',
        variante: 'peligro'
    });

    if (!ok) return;

    try {
        await pedir('eliminar', { metodo: 'POST', datos: { tas_id: id } });
        await cargarTraslados();
    } catch (error) {
        await window.cplAvisar({ titulo: 'No se pudo eliminar', mensaje: error.message, icono: 'fa-circle-exclamation', variante: 'peligro' });
    }
}

/* --------------------------------------------------------------------------
 | Catálogos y vista de detalle
 * ------------------------------------------------------------------------ */

async function asegurarCatalogos() {
    if (catalogos) return;

    const resultado = await pedir('catalogos');
    catalogos = resultado.data;

    poblar(campoColegiado, catalogos.colegiados.map((c) => [c.col_id, c.etiqueta]), 'Selecciona al colegiado');
    poblar(campoSedeDestino, catalogos.sedes.map((s) => [s, s]), 'Selecciona la sede');
    poblar(campoSedeOrigen, catalogos.sedes.map((s) => [s, s]), 'Selecciona la sede');
    poblar(campoTipoDoc, catalogos.tipos_documento.map((t) => [t.tipo_dociden_id, t.tipo_dociden_abreviatura]), 'Selecciona');

    $('listaDocumentosTraslado').innerHTML = catalogos.documentos.map((d) => `
        <label class="traslado-check">
            <input type="checkbox" data-doc="${esc(d.campo)}">
            <span><strong>Art. 50.${esc(d.inciso)}</strong> — ${esc(d.texto)}</span>
        </label>`).join('');
}

function poblar(select, opciones, textoVacio) {
    select.innerHTML = `<option value="">${esc(textoVacio)}</option>` + opciones.map(([v, t]) => `<option value="${esc(v)}">${esc(t)}</option>`).join('');
}

function fijar(select, valor) {
    select.value = valor ?? '';
    select.dispatchEvent(new Event('change', { bubbles: true }));
}

function mostrarVista(verDetalle) {
    vistaLista.hidden = verDetalle;
    vistaTraslado.hidden = !verDetalle;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function volverALista() {
    if (guardando) return;
    mostrarVista(false);
    cargarTraslados();
}

function aplicarTipo() {
    const tipo = campoTipo.value;

    $('bloqueSaliente').hidden = tipo !== 'Saliente';
    $('bloqueEntrante').hidden = tipo !== 'Entrante';
}

async function abrirNuevo() {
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
        const resultado = await pedir('obtener', { query: `&tas_id=${id}` });
        actual = resultado.data;
    } catch (error) {
        await window.cplAvisar({ titulo: 'No se pudo abrir el traslado', mensaje: error.message, icono: 'fa-circle-exclamation', variante: 'peligro' });
        return;
    }

    rellenar(actual);
    mostrarVista(true);
}

/** Llena el formulario con un traslado (o lo deja en blanco si es null) y ajusta qué se puede hacer según su estado. */
function rellenar(t) {
    limpiarErrores();

    $('trasladoId').value = t ? t.tas_id : '';
    $('tituloVistaTraslado').textContent = t ? `Traslado #${t.tas_id}` : 'Nuevo traslado';
    $('descripcionVistaTraslado').textContent = t
        ? `${t.tas_tipo === 'Saliente' ? 'Sale de ' + t.tas_sede_origen + ' hacia ' + t.tas_sede_destino : 'Llega de ' + t.tas_sede_origen + ' a ' + t.tas_sede_destino} — ${t.solicitante}`
        : 'Registra la solicitud y verifica los requisitos de los Art. 49 y 50.';

    const badge = $('badgeEstadoTraslado');
    badge.hidden = !t;
    if (t) {
        badge.textContent = t.tas_estado;
        badge.className = `status-badge ${ESTADOS_CLASE[t.tas_estado] || 'status-badge--neutral'}`;
    }

    fijar(campoTipo, t ? t.tas_tipo : '');
    aplicarTipo();

    fijar(campoColegiado, t && t.col_id ? t.col_id : '');
    fijar(campoSedeDestino, t && t.tas_tipo === 'Saliente' ? t.tas_sede_destino : '');
    fijar(campoSedeOrigen, t && t.tas_tipo === 'Entrante' ? t.tas_sede_origen : '');
    fijar(campoTipoDoc, t ? t.tas_tipo_dociden : '');

    $('trasladoNroDoc').value = t ? t.tas_nro_dociden : '';
    $('trasladoApePaterno').value = t ? t.tas_ape_paterno : '';
    $('trasladoApeMaterno').value = t ? t.tas_ape_materno : '';
    $('trasladoNombres').value = t ? t.tas_nombres : '';
    $('trasladoEmail').value = t ? t.tas_email : '';
    $('trasladoCelular').value = t ? t.tas_celular : '';
    $('trasladoNroRegistro').value = t && t.tas_tipo === 'Entrante' ? t.tas_nro_registro_origen : '';
    $('trasladoReciboNro').value = t ? t.tas_recibo_nro : '';
    $('trasladoReciboFecha').value = t ? t.tas_recibo_fecha : '';
    $('trasladoCosto').value = t ? Number(t.tas_costo).toFixed(2) : '0.00';
    $('trasladoPagosAdelantados').value = t ? Number(t.tas_pagos_adelantados).toFixed(2) : '0.00';

    formTraslado.querySelectorAll('[data-doc]').forEach((c) => { c.checked = Boolean(t && t.documentos && t.documentos[c.dataset.doc]); });

    actualizarReparto();
    pintarVerificacion(t ? t.verificacion : null);
    pintarSeguimiento(t);
    aplicarModoSegunEstado(t);
}

/** Texto de ayuda del campo «Pagos adelantados»: lo calculado desde Pagos (Art. 52), si hay. */
function pintarSugerenciaAdelantados(v) {
    const ayuda = $('textoPagosAdelantados');
    const base = 'Los pagos adelantados a la sede de origen pasan a la nueva sede (Art. 52).';
    const pa = v && v.pagos_adelantados;

    ayuda.textContent = pa && pa.cuotas > 0
        ? `${base} Según Pagos: ${pa.cuotas} cuota(s) pagada(s) por adelantado, ${soles(pa.monto)}. Puedes ajustar el monto.`
        : (v ? `${base} Según Pagos no hay cuotas pagadas por adelantado.` : base);
}

function pintarVerificacion(v) {
    const panel = $('panelVerificacion');

    pintarSugerenciaAdelantados(v);

    if (!v) {
        panel.hidden = true;
        $('listaVerificacion').innerHTML = '';
        return;
    }

    $('listaVerificacion').innerHTML = v.criterios.map((c) => `
        <li class="traslado-verificacion__item traslado-verificacion__item--${c.cumple ? 'ok' : 'falla'}">
            <i class="fa-solid ${c.cumple ? 'fa-circle-check' : 'fa-circle-xmark'}" aria-hidden="true"></i>
            <span><strong>Art. 49.${esc(c.inciso)}</strong> — ${esc(c.titulo)}<br><small>${esc(c.detalle)}</small></span>
        </li>`).join('') + `
        <li class="traslado-verificacion__resumen traslado-verificacion__resumen--${v.cumple_todo ? 'ok' : 'falla'}">
            ${v.cumple_todo ? 'Cumple los requisitos verificables del sistema.' : 'No cumple todos los requisitos: no se podrá aprobar hasta regularizarlos.'}
        </li>`;
    panel.hidden = false;
}

async function verificarColegiadoElegido() {
    const colId = Number(campoColegiado.value || 0);

    if (campoTipo.value !== 'Saliente') return;

    if (colId <= 0) {
        pintarVerificacion(null);
        return;
    }

    try {
        const resultado = await pedir('verificar', { query: `&col_id=${colId}` });
        pintarVerificacion(resultado.data);

        // Al elegir al colegiado se propone el monto calculado, salvo que ya se haya escrito uno.
        const campo = $('trasladoPagosAdelantados');
        const calculado = resultado.data.pagos_adelantados?.monto || 0;

        if (!actual && Number(String(campo.value).replace(',', '.')) === 0 && calculado > 0) {
            campo.value = Number(calculado).toFixed(2);
        }
    } catch (error) {
        pintarVerificacion(null);
    }
}

function actualizarReparto() {
    const costo = Number(String($('trasladoCosto').value || '0').replace(',', '.'));
    const texto = $('textoReparto');

    if (!Number.isFinite(costo) || costo <= 0) {
        texto.textContent = 'Monto fijado por resolución administrativa anual. Se reparte 50 % para la sede de destino y 50 % para el Consejo Directivo Nacional (Art. 51).';
        return;
    }

    const mitad = Math.round(costo * 100 / 2) / 100;
    texto.textContent = `Reparto (Art. 51): sede de destino ${soles(mitad)} — Consejo Directivo Nacional ${soles(costo - mitad)}.`;
}

function pintarSeguimiento(t) {
    const bloque = $('bloqueSeguimiento');
    bloque.hidden = !t;

    if (!t) return;

    const items = [`<li><strong>Solicitud:</strong> ${fecha(t.tas_fecha_solicitud)}</li>`];

    if (t.tas_fecha_aprobacion) items.push(`<li><strong>Aprobación:</strong> ${fecha(t.tas_fecha_aprobacion)}</li>`);
    if (t.tas_estado === 'Rechazado') items.push(`<li><strong>Rechazado:</strong> ${esc(t.tas_motivo_rechazo || '-')}</li>`);
    if (t.tas_fecha_traslado) items.push(`<li><strong>Traslado completado:</strong> ${fecha(t.tas_fecha_traslado)}${t.col_id ? ` (colegiado #${t.col_id})` : ''}</li>`);

    if (t.aviso_estado && t.aviso_estado !== 'No aplica') {
        const detalle = t.tas_fecha_aviso_nacional
            ? `registrado el ${fecha(t.tas_fecha_aviso_nacional)}`
            : `debe registrarse hasta el ${fecha(t.aviso_limite)} (2 días hábiles, Art. 52)`;
        items.push(`<li><strong>Aviso al Consejo Directivo Nacional:</strong> ${esc(t.aviso_estado)} — ${detalle}</li>`);
    }

    $('listaSeguimiento').innerHTML = items.join('');
}

/** Un traslado solo se edita mientras está «Solicitado»; después solo se avanza el flujo con los botones. */
function aplicarModoSegunEstado(t) {
    const estado = t ? t.tas_estado : 'Nuevo';
    const editable = !t || estado === 'Solicitado';

    formTraslado.querySelectorAll('input:not([type="hidden"]), select, textarea').forEach((el) => {
        el.disabled = !editable || (el === campoTipo && Boolean(t));
    });

    // Los combos del sistema copian el estado del <select>: se les avisa del cambio.
    formTraslado.querySelectorAll('select[data-cs-select]').forEach((s) => s.dispatchEvent(new Event('change', { bubbles: true })));

    $('accionesGuardarTraslado').hidden = !editable || (t ? !permisos.editar : !permisos.crear);

    const flujo = {
        aprobar: Boolean(t) && estado === 'Solicitado' && permisos.editar,
        rechazar: Boolean(t) && estado === 'Solicitado' && permisos.editar,
        completar: Boolean(t) && estado === 'Aprobado' && permisos.editar,
        aviso: Boolean(t) && t.tas_tipo === 'Entrante' && estado === 'Completado' && !t.tas_fecha_aviso_nacional && permisos.editar
    };

    $('btnAprobarTraslado').hidden = !flujo.aprobar;
    $('btnRechazarTraslado').hidden = !flujo.rechazar;
    $('btnCompletarTraslado').hidden = !flujo.completar;
    $('btnRegistrarAviso').hidden = !flujo.aviso;
    $('accionesFlujoTraslado').hidden = !Object.values(flujo).some(Boolean);
}

/* --------------------------------------------------------------------------
 | Guardar y flujo
 * ------------------------------------------------------------------------ */

function leerFormulario() {
    const doc = {};
    formTraslado.querySelectorAll('[data-doc]').forEach((c) => { doc[c.dataset.doc] = c.checked; });

    return {
        tas_id: Number($('trasladoId').value || 0),
        tas_tipo: campoTipo.value,
        col_id: Number(campoColegiado.value || 0),
        tas_sede_destino: campoSedeDestino.value,
        tas_sede_origen: campoSedeOrigen.value,
        tas_tipo_dociden: campoTipoDoc.value,
        tas_nro_dociden: $('trasladoNroDoc').value.trim(),
        tas_ape_paterno: $('trasladoApePaterno').value.trim(),
        tas_ape_materno: $('trasladoApeMaterno').value.trim(),
        tas_nombres: $('trasladoNombres').value.trim(),
        tas_email: $('trasladoEmail').value.trim(),
        tas_celular: $('trasladoCelular').value.trim(),
        tas_nro_registro_origen: $('trasladoNroRegistro').value.trim(),
        tas_recibo_nro: $('trasladoReciboNro').value.trim(),
        tas_recibo_fecha: $('trasladoReciboFecha').value,
        tas_costo: $('trasladoCosto').value.trim(),
        tas_pagos_adelantados: $('trasladoPagosAdelantados').value.trim(),
        ...doc
    };
}

function pintarErroresServidor(errores) {
    const mapa = {
        tas_tipo: [campoTipo, 'errorTrasladoTipo'],
        col_id: [campoColegiado, 'errorTrasladoColegiado'],
        tas_sede_destino: [campoSedeDestino, 'errorTrasladoSedeDestino'],
        tas_sede_origen: [campoSedeOrigen, 'errorTrasladoSedeOrigen'],
        tas_tipo_dociden: [campoTipoDoc, 'errorTrasladoTipoDoc'],
        tas_nro_dociden: [$('trasladoNroDoc'), 'errorTrasladoNroDoc'],
        tas_ape_paterno: [$('trasladoApePaterno'), 'errorTrasladoApePaterno'],
        tas_nombres: [$('trasladoNombres'), 'errorTrasladoNombres'],
        tas_email: [$('trasladoEmail'), 'errorTrasladoEmail'],
        tas_recibo_fecha: [$('trasladoReciboFecha'), 'errorTrasladoReciboFecha'],
        tas_costo: [$('trasladoCosto'), 'errorTrasladoCosto'],
        tas_pagos_adelantados: [$('trasladoPagosAdelantados'), 'errorTrasladoPagosAdelantados']
    };

    Object.entries(errores || {}).forEach(([clave, texto]) => {
        if (mapa[clave]) errorCampo(mapa[clave][0], mapa[clave][1], texto);
    });
}

async function guardar(evento) {
    evento.preventDefault();

    if (guardando) return;

    limpiarErrores();

    const datos = leerFormulario();
    const nuevo = datos.tas_id === 0;

    guardando = true;
    $('btnGuardarTraslado').disabled = true;
    $('textoBtnGuardarTraslado').textContent = 'Guardando...';

    try {
        const resultado = await pedir(nuevo ? 'crear' : 'actualizar', { metodo: 'POST', datos });
        actual = resultado.data;
        rellenar(actual);
        await cargarTraslados();
        await window.cplAvisar({
            titulo: nuevo ? 'Traslado registrado' : 'Traslado actualizado',
            mensaje: nuevo ? 'La solicitud quedó en estado «Solicitado». Revisa los requisitos y apruébala o recházala.' : 'Los cambios se guardaron.',
            icono: 'fa-circle-check',
            variante: 'ok'
        });
    } catch (error) {
        console.error('Error al guardar el traslado:', error);
        pintarErroresServidor(error.errores);

        if (!error.errores || Object.keys(error.errores).length === 0) {
            await window.cplAvisar({ titulo: 'No se pudo guardar', mensaje: error.message, icono: 'fa-circle-exclamation', variante: 'peligro' });
        }
    } finally {
        guardando = false;
        $('btnGuardarTraslado').disabled = false;
        $('textoBtnGuardarTraslado').textContent = 'Aceptar';
    }
}

/** Ejecuta un paso del flujo y vuelve a pintar el traslado con el resultado. */
async function ejecutarPaso(accion, datos, textoExito) {
    try {
        const resultado = await pedir(accion, { metodo: 'POST', datos: { tas_id: actual.tas_id, ...datos } });
        actual = resultado.data;
        rellenar(actual);
        await cargarTraslados();
        await window.cplAvisar({ titulo: textoExito, mensaje: resultado.msg, icono: 'fa-circle-check', variante: 'ok' });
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

async function aprobar() {
    const ok = await window.cplConfirmar({
        titulo: 'Aprobar traslado',
        mensaje: `¿Aprobar el traslado de ${actual.solicitante}?`,
        ayuda: 'Se comprueba que estén todos los documentos del Art. 50 y, en un traslado saliente, los requisitos del Art. 49.',
        textoAceptar: 'Aprobar',
        icono: 'fa-circle-check',
        variante: 'ok'
    });

    if (ok) await ejecutarPaso('aprobar_traslado', {}, 'Traslado aprobado');
}

async function rechazar() {
    const motivo = await window.cplPedirTexto({
        titulo: 'Rechazar traslado',
        mensaje: `Indica el motivo por el que se rechaza el traslado de ${actual.solicitante}.`,
        etiqueta: 'Motivo del rechazo',
        placeholder: 'Ej: No presentó la constancia de aportes'
    });

    if (motivo === null || motivo === undefined) return;

    await ejecutarPaso('rechazar_traslado', { motivo }, 'Traslado rechazado');
}

async function completar() {
    const entrante = actual.tas_tipo === 'Entrante';
    let nroRegistro = '';

    if (entrante && !actual.tas_nro_registro_origen) {
        const valor = await window.cplPedirTexto({
            titulo: 'Número de registro CPP',
            mensaje: 'El registro se traslada con el colegiado. Ingresa el número de registro CPP con el que quedará en este Consejo.',
            etiqueta: 'N° de registro CPP',
            placeholder: 'Ej: 014 - 306'
        });

        if (valor === null || valor === undefined) return;

        nroRegistro = String(valor).trim();
    }

    const ok = await window.cplConfirmar({
        titulo: 'Completar traslado',
        mensaje: `¿Completar el traslado de ${actual.solicitante}?`,
        ayuda: entrante
            ? 'Se registrará al colegiado en este Consejo como Habilitado. No se puede deshacer.'
            : 'El colegiado quedará con el estado «Trasladado» y dejará de contar como colegiado de esta sede. No se puede deshacer.',
        textoAceptar: 'Completar',
        icono: 'fa-flag-checkered',
        variante: 'advertencia'
    });

    if (ok) await ejecutarPaso('completar_traslado', { nro_registro: nroRegistro }, 'Traslado completado');
}

async function registrarAviso() {
    const ok = await window.cplConfirmar({
        titulo: 'Aviso al Consejo Directivo Nacional',
        mensaje: '¿Registrar que hoy se informó la adscripción al Consejo Directivo Nacional?',
        ayuda: `Art. 52: la sede de destino lo informa en un plazo de 2 días hábiles${actual.aviso_limite ? ' (vence ' + fecha(actual.aviso_limite) + ')' : ''}.`,
        textoAceptar: 'Registrar',
        icono: 'fa-paper-plane',
        variante: 'ok'
    });

    if (ok) await ejecutarPaso('registrar_aviso_traslado', {}, 'Aviso registrado');
}
})();
