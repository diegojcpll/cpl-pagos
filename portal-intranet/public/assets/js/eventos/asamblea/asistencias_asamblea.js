'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Asistencias de asamblea
|--------------------------------------------------------------------------
| Asistencia por asamblea con condición A / T / F (y Tf / Fj al cerrar) y
| multas (DEUDA). Endpoints (router del portal-intranet) bajo
| /portal-intranet/asistencias_asamblea:
|   GET asambleas, listar · POST generar, marcar, marcar_todos, reiniciar,
|   guardar, verificar_pago, cerrar, eliminar.
| Las reglas de negocio (multas, cierre, bloqueos) las aplica el servidor;
| aquí solo se pinta y se recogen las acciones.
|
| Condición: A = Asistió · F = Falta · J (Fj) = Falta justificada ·
|            T = Tardanza · TJ (Tf) = Tardanza justificada.
| La Tardanza se trata igual que la Falta pero paga la mitad de la multa.
*/

const ASISTENCIA_BASE = (window.asistenciaRutas && window.asistenciaRutas.base) || '';
const PERMISOS = window.asistenciaAsambleaPermissions || {};

/** Las ceremonias oficiales reutilizan esta pantalla: los textos fijos hablan de «ceremonia» en vez de «asamblea». */
const CER = window.familiaConvocatoria === 'ceremonia';
const t = (s) => (CER
    ? s.replace(/asambleas/g, 'ceremonias').replace(/Asambleas/g, 'Ceremonias').replace(/asamblea/g, 'ceremonia').replace(/Asamblea/g, 'Ceremonia')
    : s);

const COND_ETIQUETA = {A: 'Asistió', F: 'Falta', J: 'Falta justificada', T: 'Tardanza', TJ: 'Tardanza justificada'};
const COND_CORTA = {A: 'A', F: 'F', J: 'Fj', T: 'T', TJ: 'Tf'};
const COND_TODAS = ['A', 'T', 'TJ', 'F', 'J'];
const COND_ABIERTA = ['A', 'T', 'F'];

let asambleas = [];
let padron = [];
let asambleaActual = null;
let asambleaId = 0;
let cerrada = false;
let decision = 'aprobar';
let modoRevision = 'justif';        // 'justif' (Fj/Tf) | 'pago' (comprobante de multa)
let familiaRevision = 'falta';      // 'falta' (F/J) | 'tardanza' (T/TJ)
let revisionSoloLectura = false;
let alAceptarConfirmacion = null;
let temporizadorAviso = null;
let elementoConFocoAntesDelModal = null;

const $ = (id) => document.getElementById(id);
const cuerpoTabla = $('tablaAsistenciaBody');

/*
|--------------------------------------------------------------------------
| Comunicación con el servidor
|--------------------------------------------------------------------------
*/

async function leerRespuesta(respuesta) {
    try {
        return await respuesta.json();
    } catch (error) {
        throw new Error('La respuesta del servidor no es válida.');
    }
}

async function pedir(accion, parametros) {
    const consulta = parametros ? `?${parametros.toString()}` : '';
    const respuesta = await fetch(`${ASISTENCIA_BASE}/${accion}${consulta}`, {
        headers: {Accept: 'application/json'},
        credentials: 'same-origin'
    });

    return leerRespuesta(respuesta);
}

async function enviar(accion, cuerpo) {
    const respuesta = await fetch(`${ASISTENCIA_BASE}/${accion}`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {Accept: 'application/json', 'Content-Type': 'application/json'},
        body: JSON.stringify(cuerpo)
    });

    return leerRespuesta(respuesta);
}

/*
|--------------------------------------------------------------------------
| Formato y avisos
|--------------------------------------------------------------------------
*/

function formatearFecha(iso) {
    if (!iso) return '—';

    const d = new Date(String(iso).replace(' ', 'T'));

    if (Number.isNaN(d.getTime())) return '—';

    const p = (n) => String(n).padStart(2, '0');
    let hora = d.getHours();
    const meridiano = hora >= 12 ? 'pm' : 'am';
    hora = hora % 12 || 12;

    return `${p(d.getDate())}/${p(d.getMonth() + 1)}/${d.getFullYear()} ${hora}:${p(d.getMinutes())} ${meridiano}`;
}

function formatearMonto(valor) {
    return Number(valor || 0).toLocaleString('es-PE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

function normalizar(valor) {
    return String(valor ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '');
}

/** Aviso en la página (reemplaza al toast): resultado de una acción. */
/**
 * Resultado de una acción correcta: sin aviso verde (la tabla ya muestra el cambio). Solo la generación del padrón y el cierre
 * (que crean o multan en bloque) se explican en un cuadro.
 */
function notificarExito(mensaje) {
    if (mensaje && /Padrón generado|cerrad[ao]/i.test(mensaje) && typeof window.cplAvisar === 'function') {
        window.cplAvisar({titulo: 'Listo', mensaje, icono: 'fa-circle-check'});
    }
}

function avisar(texto, correcto = true) {
    const aviso = $('avisoAsistencia');

    window.clearTimeout(temporizadorAviso);
    aviso.textContent = texto;
    aviso.classList.toggle('asistencia-aviso--exito', correcto);
    aviso.hidden = false;

    temporizadorAviso = window.setTimeout(() => {
        aviso.hidden = true;
    }, 7000);
}

function mostrarMensaje(id, texto) {
    const contenedor = $(id);

    contenedor.textContent = texto;
    contenedor.hidden = false;
}

function ocultarMensaje(id) {
    const contenedor = $(id);

    contenedor.textContent = '';
    contenedor.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Paginación (componente compartido)
|--------------------------------------------------------------------------
*/

const paginacion = MaintenancePagination.crear({
    barraSuperiorId: 'paginacionAsistenciaSuperior',
    barraInferiorId: 'paginacionAsistenciaInferior',
    tamanoSuperiorId: 'registrosPorPaginaAsistencia',
    tamanoInferiorId: 'registrosPorPaginaAsistenciaInferior',
    resumenId: 'resumenAsistencia',
    singular: 'colegiado',
    plural: 'colegiados',
    alRenderizar: pintarFilas
});

/*
|--------------------------------------------------------------------------
| Selector de asambleas
|--------------------------------------------------------------------------
*/

async function cargarAsambleas() {
    const select = $('selectAsambleaAsistencia');

    try {
        const resultado = await pedir('asambleas');

        if (!resultado.ok) {
            throw new Error(resultado.msg || t('No se pudieron cargar las asambleas.'));
        }

        asambleas = resultado.data || [];
        select.replaceChildren();

        if (asambleas.length === 0) {
            select.add(new Option(t('No hay asambleas registradas'), ''));
            select.value = '';
            return;
        }

        select.add(new Option(t('— Selecciona una asamblea —'), ''));

        asambleas.forEach((a) => {
            const marca = Number(a.asam_multas_generadas) === 1
                ? ' [CERRADA]'
                : (Number(a.padron_total) ? '' : ' (sin asistencia)');
            const numero = a.asam_numero ? `${a.asam_numero} · ` : '';

            select.add(new Option(`${numero}${a.asam_titulo} · ${formatearFecha(a.asam_fecha)}${marca}`, String(a.asam_id)));
        });

        const previa = Number(window.asistenciaAsambleaPreset || 0);
        const elegida = asambleaId || previa;

        if (elegida && asambleas.some((a) => Number(a.asam_id) === elegida)) {
            select.value = String(elegida);
            cambiarAsamblea(elegida);
        } else {
            select.value = '';
        }
    } catch (error) {
        select.replaceChildren(new Option('Error al cargar', ''));
        select.value = '';
        avisar(error.message, false);
    }
}

function cambiarAsamblea(id) {
    asambleaId = parseInt(id, 10) || 0;

    if (!asambleaId) {
        padron = [];
        asambleaActual = null;
        cerrada = false;
        actualizarResumen({});
        sincronizarBotones();
        actualizarEncabezados();
        paginacion.mostrar([], 0, true);
        $('totalAsistencia').textContent = t('Selecciona una asamblea...');
        $('tituloTablaAsistencia').textContent = t('Asistencia de la asamblea');
        return;
    }

    cargarPadron(true);
}

/*
|--------------------------------------------------------------------------
| Carga del padrón y resumen
|--------------------------------------------------------------------------
*/

async function cargarPadron(reiniciarPagina = false) {
    if (!asambleaId) return;

    cuerpoTabla.innerHTML = `
        <tr><td colspan="6" class="maintenance-table-empty">
            <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
            <span>Cargando asistencia...</span>
        </td></tr>`;

    try {
        const resultado = await pedir('listar', new URLSearchParams({asam_id: asambleaId}));

        if (!resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cargar la asistencia.');
        }

        padron = resultado.data || [];
        asambleaActual = resultado.asamblea || null;
        cerrada = Boolean(resultado.cerrada);

        actualizarResumen(resultado.resumen || {});
        actualizarQuorum(resultado.quorum || null);
        sincronizarBotones();
        actualizarEncabezados();

        $('tituloTablaAsistencia').textContent = asambleaActual
            ? `Asistencia · ${asambleaActual.asam_titulo}${cerrada ? ' (CERRADA)' : ''}`
            : t('Asistencia de la asamblea');

        aplicarFiltros(reiniciarPagina);
    } catch (error) {
        cuerpoTabla.innerHTML = `
            <tr><td colspan="6" class="maintenance-table-empty">
                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                <span>${escaparHtml(error.message)}</span>
            </td></tr>`;
    }
}

/** Quórum de la asamblea según la citación y el tipo (Reglamento Art. 18); solo informa. */
function actualizarQuorum(q) {
    const caja = $('panelQuorum');
    if (!caja) return;

    if (!q || !q.padron) {
        caja.hidden = true;
        return;
    }

    const citacion = `${q.citacion}.ª citación`;
    const estado = q.cumple === null
        ? 'Sin quórum definido.'
        : (q.cumple ? 'Hay quórum.' : 'Aún no hay quórum.');
    const requerido = q.requerido === null ? '' : ` — se requieren ${q.requerido}`;

    caja.hidden = false;
    caja.className = `maintenance-form-message asistencia-quorum ${q.cumple === false ? '' : 'maintenance-form-message--success'}`.trim();
    caja.textContent = `${estado} Presentes: ${q.presentes} de ${q.padron} miembros (${citacion})${requerido}. ${q.regla}.`;
}

function actualizarResumen(r) {
    $('resumenConvocados').textContent = r.total ?? 0;
    $('resumenAsistieron').textContent = r.asistieron ?? 0;
    $('resumenJustificadas').textContent = Number(r.justificados || 0);

    if (cerrada) {
        // Cerrada: cada falta ya generó multa; en vez de "Faltas" se muestra el avance de cobro.
        $('resumenFaltasEtiqueta').textContent = 'Multas pagadas';
        $('resumenFaltas').textContent = `${Number(r.multas_pagadas || 0)} de ${Number(r.multados || 0)}`;
        $('resumenMultaEtiqueta').textContent = 'Multas generadas (S/)';
        $('resumenMulta').textContent = formatearMonto(r.multa_generada ?? 0);
    } else {
        $('resumenFaltasEtiqueta').textContent = 'Faltas';
        $('resumenFaltas').textContent = Number(r.faltaron || 0);
        $('resumenMultaEtiqueta').textContent = 'Multa estimada (S/)';
        $('resumenMulta').textContent = formatearMonto(r.multa_estimada ?? 0);
    }
}

function sincronizarBotones() {
    const bloqueado = cerrada || !asambleaId;

    ['btnMarcarTodos', 'btnReiniciar'].forEach((id) => {
        const boton = $(id);
        if (boton) boton.disabled = bloqueado;
    });

    const generar = $('btnGenerarPadron');
    if (generar) generar.disabled = bloqueado;

    const cerrar = $('btnCerrarAsamblea');
    if (cerrar) cerrar.disabled = bloqueado;
}

/** Encabezados que dependen de si la asamblea está abierta o cerrada. */
function actualizarEncabezados() {
    const claves = cerrada ? COND_TODAS : COND_ABIERTA;

    $('encabezadoCondicion').innerHTML = claves.map((k) => `<span class="cond-slot">${COND_CORTA[k]}</span>`).join('');
    $('columnaCondicion').classList.toggle('asistencia-cond--ancha', cerrada);
    $('columnaUltima').textContent = cerrada ? 'Multa' : 'Acciones';

    const marcarTodas = $('checkTodasAsistencias');
    if (marcarTodas) marcarTodas.style.visibility = cerrada ? 'hidden' : '';
}

/*
|--------------------------------------------------------------------------
| Filtros y pintado
|--------------------------------------------------------------------------
*/

function hayFiltroActivo() {
    return $('buscarAsistencia').value.trim() !== '' || $('filtrarCondicionAsistencia').value !== '';
}

function filtrar() {
    const texto = normalizar($('buscarAsistencia').value.trim());
    const filtro = $('filtrarCondicionAsistencia').value;

    return padron.filter((r) => {
        if (filtro.startsWith('multa:') && String(r.asis_genera_multa) !== filtro.slice(6)) return false;
        if (filtro !== '' && !filtro.startsWith('multa:') && r.asis_condicion !== filtro) return false;

        if (texto === '') return true;

        return normalizar([r.apellidos_nombres, r.col_nro_registro_cpp, r.per_nro_dociden].join(' ')).includes(texto);
    });
}

function aplicarFiltros(reiniciarPagina = true) {
    limpiarSeleccion();
    paginacion.mostrar(filtrar(), padron.length, reiniciarPagina);

    const total = $('totalAsistencia');

    if (!asambleaId) {
        total.textContent = t('Selecciona una asamblea...');
    } else if (padron.length === 0) {
        total.textContent = 'Asistencia sin generar';
    } else {
        const cantidad = filtrar().length;
        total.textContent = `${cantidad} colegiado(s) en la asistencia`;
    }
}

function limpiarFiltros() {
    $('buscarAsistencia').value = '';
    $('filtrarCondicionAsistencia').value = '';
    aplicarFiltros();
}

function pintarFilas(registros) {
    if (!asambleaId) {
        cuerpoTabla.innerHTML = `
            <tr><td colspan="6" class="maintenance-table-empty">
                <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                <span>${t('Selecciona una asamblea para ver la asistencia.')}</span>
            </td></tr>`;
        return;
    }

    if (registros.length === 0) {
        const mensaje = padron.length === 0
            ? 'Asistencia sin generar. Usa "Generar asistencia" para agregar a todos los colegiados.'
            : 'No hay colegiados que coincidan con el filtro.';

        cuerpoTabla.innerHTML = `
            <tr><td colspan="6" class="maintenance-table-empty">
                <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                <span>${escaparHtml(mensaje)}</span>
            </td></tr>`;
        return;
    }

    cuerpoTabla.innerHTML = registros.map(crearFila).join('');
    actualizarSeleccion();
}

function crearFila(r) {
    const id = Number(r.asis_id);
    const cond = r.asis_condicion || 'F';
    const multado = Number(r.asis_genera_multa) === 1;
    const nombre = escaparHtml(r.apellidos_nombres || '—');
    const puedeMarcar = PERMISOS.canMark && !cerrada;
    const editable = puedeMarcar && !multado;
    const tieneJustificacion = cond === 'J' || cond === 'TJ' || Boolean(r.asis_justificacion);

    const habilitacion = String(r.estado_habilitacion || '').toLowerCase();
    const inhabilitado = habilitacion.includes('inhab') || habilitacion.includes('suspend') || habilitacion.includes('expuls');

    const detalle = [
        `DNI: ${escaparHtml(r.per_nro_dociden || '—')}`,
        r.asis_justificacion ? escaparHtml(r.asis_justificacion) : '',
        r.registrado_por ? `reg: ${escaparHtml(r.registrado_por)}` : ''
    ].filter(Boolean).join(' · ');

    // Asamblea cerrada: el grupo entero abre el modal (pago de la multa o justificación).
    let modalDelGrupo = '';
    if (cerrada) {
        if (multado) modalDelGrupo = ' data-revision="pago" title="Verificar comprobante de pago"';
        else if (tieneJustificacion) modalDelGrupo = ' data-revision="justif-lectura" title="Ver justificación"';
    }

    const claves = cerrada ? COND_TODAS : COND_ABIERTA;
    const grupo = `<div class="cond-rg${modalDelGrupo ? ' cond-rg--locked' : ''}" role="radiogroup" aria-label="Condición"${modalDelGrupo} data-asis="${id}">`
        + claves.map((k) => `<label class="cond-slot"${editable ? ` title="${COND_ETIQUETA[k]}"` : ''}>`
            + `<input type="radio" name="cond-${id}" value="${k}" data-cond="${k}" data-asis="${id}"${k === cond ? ' checked' : ''}${editable ? '' : ' disabled'}>`
            + '</label>').join('')
        + '</div>';

    let ultima;
    if (cerrada) {
        const pagado = r.deu_estado_deudor != null && Number(r.deu_estado_deudor) === 0;

        ultima = multado
            ? `<span class="status-badge status-badge--${pagado ? 'active' : 'inactive'}" title="${pagado ? 'Multa pagada' : 'Multa pendiente de pago'}">${pagado ? 'Pagado' : 'Multa'}</span>`
            : '<span class="asistencia-sin-multa">—</span>';
    } else {
        const acciones = [];

        if (tieneJustificacion) {
            acciones.push(`
                <button type="button" class="row-actions-button" data-action="revisar" data-id="${id}"
                        title="Ver / revisar justificación" aria-label="Revisar justificación de ${nombre}">
                    <i class="fa-regular fa-eye" aria-hidden="true"></i>
                </button>`);
        }

        if (PERMISOS.canDelete && !multado) {
            acciones.push(`
                <button type="button" class="row-actions-button row-actions-button--danger" data-action="quitar" data-id="${id}"
                        title="Quitar de la asistencia" aria-label="Quitar a ${nombre} de la asistencia">
                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                </button>`);
        }

        ultima = `<div class="row-actions row-actions--inline">${acciones.join('')}</div>`;
    }

    const puedeSeleccionar = PERMISOS.canMark || PERMISOS.canDelete;

    return `
        <tr data-id="${id}">
            <td>${puedeSeleccionar
        ? `<label class="id-select">${cerrada ? '<span class="id-select__hueco"></span>' : `<input type="checkbox" class="asistencia-check" data-id="${id}" aria-label="Seleccionar a ${nombre}">`}<span>${id}</span></label>`
        : id}</td>
            <td class="category-name">
                ${nombre}
                <small class="asamblea-detalle">${detalle}</small>
            </td>
            <td>${escaparHtml(r.col_nro_registro_cpp || '—')}</td>
            <td><span class="status-badge status-badge--${inhabilitado ? 'inactive' : 'active'}">${escaparHtml(r.estado_habilitacion || '—')}</span></td>
            <td class="asistencia-cond">${grupo}</td>
            <td class="column-actions">${ultima}</td>
        </tr>`;
}

/*
|--------------------------------------------------------------------------
| Selección de filas (para acciones en bloque)
|--------------------------------------------------------------------------
*/

function idsSeleccionados() {
    return [...document.querySelectorAll('.asistencia-check:checked')].map((c) => Number(c.dataset.id));
}

function actualizarSeleccion() {
    const todas = document.querySelectorAll('.asistencia-check');
    const marcadas = idsSeleccionados().length;
    const marcarTodas = $('checkTodasAsistencias');

    if (marcarTodas) marcarTodas.checked = todas.length > 0 && marcadas === todas.length;
}

function limpiarSeleccion() {
    document.querySelectorAll('.asistencia-check').forEach((c) => {
        c.checked = false;
    });
    const marcarTodas = $('checkTodasAsistencias');
    if (marcarTodas) marcarTodas.checked = false;
}

/** Alcance de "Marcar a todos" / "Reiniciar": selección > filtro activo > todo el padrón. */
function subconjunto() {
    const seleccion = idsSeleccionados();

    if (seleccion.length) return {ids: seleccion, alcance: `${seleccion.length} seleccionado(s)`};

    if (hayFiltroActivo()) {
        const filtrados = filtrar();
        return {ids: filtrados.map((r) => Number(r.asis_id)), alcance: `${filtrados.length} filtrado(s)`};
    }

    return {ids: null, alcance: 'TODA la asistencia'};
}

/*
|--------------------------------------------------------------------------
| Modales: apertura y cierre
|--------------------------------------------------------------------------
*/

function abrirModal(modal, botonEnfocar) {
    elementoConFocoAntesDelModal = document.activeElement;
    modal.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => botonEnfocar?.focus(), 0);
}

function cerrarModal(modal) {
    modal.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (elementoConFocoAntesDelModal instanceof HTMLElement) {
        elementoConFocoAntesDelModal.focus();
    }
}

/*
|--------------------------------------------------------------------------
| Confirmación genérica
|--------------------------------------------------------------------------
*/

const ICONOS_CONFIRMACION = {
    normal: 'fa-circle-exclamation',
    peligro: 'fa-trash-can',
    aviso: 'fa-triangle-exclamation'
};

/**
 * @param {{titulo:string,texto:string,boton:string,variante?:'normal'|'aviso'|'peligro',
 *          alAceptar:function():Promise<string>}} datos alAceptar devuelve el mensaje de éxito.
 */
function confirmar(datos) {
    const variante = datos.variante || 'normal';
    const icono = $('iconoModalConfirmarAsistencia');
    const boton = $('btnAceptarConfirmarAsistencia');

    $('tituloModalConfirmarAsistencia').textContent = datos.titulo;
    $('textoModalConfirmarAsistencia').textContent = datos.texto;
    $('textoBtnAceptarConfirmarAsistencia').textContent = datos.boton;

    icono.className = 'maintenance-confirmation-icon';
    boton.className = 'maintenance-primary-button';

    if (variante === 'peligro') {
        icono.classList.add('maintenance-confirmation-icon--delete');
        boton.classList.add('maintenance-primary-button--delete');
    } else if (variante === 'aviso') {
        icono.classList.add('maintenance-confirmation-icon--deactivate');
        boton.classList.add('maintenance-primary-button--deactivate');
    }

    icono.innerHTML = `<i class="fa-solid ${ICONOS_CONFIRMACION[variante]}" aria-hidden="true"></i>`;

    alAceptarConfirmacion = datos.alAceptar;
    ocultarMensaje('mensajeConfirmarAsistencia');
    abrirModal($('modalConfirmarAsistencia'), boton);
}

async function aceptarConfirmacion() {
    if (typeof alAceptarConfirmacion !== 'function') return;

    const boton = $('btnAceptarConfirmarAsistencia');

    boton.disabled = true;

    try {
        const mensaje = await alAceptarConfirmacion();

        cerrarModal($('modalConfirmarAsistencia'));
        alAceptarConfirmacion = null;

        notificarExito(mensaje);
    } catch (error) {
        mostrarMensaje('mensajeConfirmarAsistencia', error.message);
    } finally {
        boton.disabled = false;
    }
}

/** POST que devuelve el mensaje de éxito o lanza el error del servidor. */
async function accion(nombre, cuerpo, recargarAsambleas = false) {
    const resultado = await enviar(nombre, cuerpo);

    if (!resultado.ok) {
        throw new Error(resultado.msg || 'No se pudo completar la operación.');
    }

    limpiarSeleccion();
    await cargarPadron();

    if (recargarAsambleas) await cargarAsambleas();

    return resultado.msg;
}

/*
|--------------------------------------------------------------------------
| Acciones: generar, marcar, marcar a todos, reiniciar, cerrar, quitar
|--------------------------------------------------------------------------
*/

function generarAsistencia() {
    if (!PERMISOS.canGenerate) return avisar('Sin permisos para generar la asistencia.', false);
    if (!asambleaId) return avisar(t('Selecciona una asamblea primero.'), false);

    confirmar({
        titulo: 'Generar asistencia',
        texto: CER
            ? 'Se agregarán a la asistencia todos los colegiados hábiles (Reglamento Art. 22 y 23). ¿Continuar?'
            : 'Se agregarán a la asistencia los miembros que conforman la asamblea: directivos y ordinarios o vitalicios hábiles (Estatuto Art. 56.a). ¿Continuar?',
        boton: 'Generar',
        alAceptar: () => accion('generar', {asam_id: asambleaId}, true)
    });
}

async function marcarCondicion(asisId, condicion) {
    if (!PERMISOS.canMark) {
        avisar('Sin permisos para marcar asistencia.', false);
        await cargarPadron();
        return;
    }

    // Reglamento Art. 65: solo es tardanza la llegada de hasta 30 minutos de iniciada la asamblea. Si la asistencia
    // se toma el día de la asamblea y ya pasaron más, se pide confirmar antes de registrarla como tardanza.
    let forzar = false;

    if (condicion === 'T' && asambleaActual?.asam_hora_inicio) {
        const inicio = new Date(String(asambleaActual.asam_hora_inicio).replace(' ', 'T'));
        const ahora = new Date();
        const minutos = Math.floor((ahora - inicio) / 60000);

        if (!Number.isNaN(inicio.getTime()) && inicio.toDateString() === ahora.toDateString() && minutos > 30) {
            const seguir = await window.cplConfirmar({
                titulo: 'Tardanza fuera de plazo',
                mensaje: t(`Han pasado ${minutos} minutos del inicio de la asamblea.`),
                ayuda: 'El Reglamento (Art. 65) considera tardanza solo hasta 30 minutos; pasado ese tiempo corresponde la Falta. ¿Registrar como tardanza de todos modos?',
                textoAceptar: 'Registrar tardanza',
                icono: 'fa-clock',
                variante: 'advertencia'
            });

            if (!seguir) {
                await cargarPadron();
                return;
            }

            forzar = true;
        }
    }

    try {
        const resultado = await enviar('marcar', {asis_id: asisId, condicion, forzar});

        if (!resultado.ok) throw new Error(resultado.msg);
    } catch (error) {
        avisar(error.message, false);
    }

    await cargarPadron();
}

function marcarTodos() {
    if (!PERMISOS.canMark) return avisar('Sin permisos.', false);
    if (!padron.length) return avisar('La asistencia está vacía.', false);

    const {ids, alcance} = subconjunto();

    confirmar({
        titulo: 'Marcar asistencia a todos',
        texto: `Se marcará ASISTIÓ a ${alcance} de "${asambleaActual?.asam_titulo || t('la asamblea')}" (no toca a las faltas justificadas ni a los ya multados). ¿Continuar?`,
        boton: 'Marcar',
        alAceptar: () => accion('marcar_todos', ids ? {asam_id: asambleaId, ids} : {asam_id: asambleaId})
    });
}

function reiniciar() {
    if (!PERMISOS.canMark) return avisar('Sin permisos.', false);
    if (!padron.length) return avisar('La asistencia está vacía.', false);

    const {ids, alcance} = subconjunto();

    confirmar({
        titulo: 'Reiniciar a falta',
        texto: `Se pondrá FALTA a ${alcance} (sólo lo aún no multado). ¿Continuar?`,
        boton: 'Reiniciar',
        variante: 'aviso',
        alAceptar: () => accion('reiniciar', ids ? {asam_id: asambleaId, ids} : {asam_id: asambleaId})
    });
}

function cerrarAsamblea() {
    if (!PERMISOS.canClose) return avisar(t('Sin permisos para cerrar la asamblea.'), false);
    if (!asambleaId) return avisar(t('Selecciona una asamblea primero.'), false);

    const faltas = padron.filter((r) => r.asis_condicion === 'F' && Number(r.asis_genera_multa) !== 1).length;
    const tardanzas = padron.filter((r) => r.asis_condicion === 'T' && Number(r.asis_genera_multa) !== 1).length;
    const monto = Number(asambleaActual?.asam_monto_multa || 0);
    const montoTardanza = Math.round((monto / 2) * 100) / 100;

    confirmar({
        titulo: t('Cerrar asamblea y generar multas'),
        texto: t(`Se cerrará la asamblea y se generará una DEUDA de S/ ${formatearMonto(monto)} por cada FALTA injustificada `)
            + `y de S/ ${formatearMonto(montoTardanza)} por cada TARDANZA injustificada. `
            + `Ahora mismo hay ~${faltas} falta(s) y ~${tardanzas} tardanza(s) sin multar. Esta acción NO se puede deshacer. ¿Continuar?`,
        boton: 'Cerrar y generar multas',
        variante: 'peligro',
        alAceptar: () => accion('cerrar', {asam_id: asambleaId}, true)
    });
}

function quitarDeAsistencia(asisId) {
    if (!PERMISOS.canDelete) return avisar('Sin permisos para eliminar.', false);

    confirmar({
        titulo: 'Quitar de la asistencia',
        texto: t('Se quitará a este colegiado de la asistencia de la asamblea. ¿Continuar?'),
        boton: 'Quitar',
        variante: 'peligro',
        alAceptar: () => accion('eliminar', {asis_id: asisId}, true)
    });
}

/*
|--------------------------------------------------------------------------
| Modal de revisión: justificación (Fj/Tf) o comprobante de pago de la multa
|--------------------------------------------------------------------------
*/

function elegirDecision(valor) {
    decision = valor;

    ['aprobar', 'rechazar'].forEach((k) => {
        $(k === 'aprobar' ? 'btnDecisionAprobar' : 'btnDecisionRechazar').classList.toggle('is-on', k === valor);
    });
}

function abrirRevision(asisId, soloLectura) {
    const r = padron.find((x) => Number(x.asis_id) === asisId);

    if (!r) return;

    modoRevision = Number(r.asis_genera_multa) === 1 ? 'pago' : 'justif';
    // El comprobante de pago se puede aprobar/rechazar aunque la asamblea esté cerrada;
    // la Fj/Tf en una asamblea cerrada solo se ve, no se modifica.
    revisionSoloLectura = !PERMISOS.canEdit || (modoRevision === 'justif' && soloLectura);
    familiaRevision = (r.asis_condicion === 'T' || r.asis_condicion === 'TJ') ? 'tardanza' : 'falta';

    const esTardanza = familiaRevision === 'tardanza';
    const titulo = $('tituloModalRevisionAsistencia');
    const etiqueta = $('etiquetaDocumentoRevision');
    const verTexto = $('textoBtnVerDocumentoRevision');
    const vistaPrevia = $('textoVistaPreviaRevision');
    const pista = $('pistaDocumentoRevision');
    const aprobar = $('textoDecisionAprobar');
    const rechazar = $('textoDecisionRechazar');

    $('revisionAsistenciaId').value = asisId;
    ocultarMensaje('mensajeRevisionAsistencia');

    if (modoRevision === 'pago') {
        titulo.textContent = 'Verificación de pago de multa';
        etiqueta.textContent = 'Comprobante de pago';
        verTexto.textContent = 'Ver comprobante';
        vistaPrevia.textContent = 'El comprobante (voucher / recibo) llegará desde el Buzón de trámite del colegiado (módulo pendiente).';
        pista.textContent = `${esTardanza ? 'Multa por tardanza' : 'Multa por inasistencia'} · S/ `
            + `${formatearMonto(r.deu_monto_original ?? asambleaActual?.asam_monto_multa ?? 0)}`
            + `${Number(r.deu_estado_deudor) === 0 ? ' · PAGADA' : ' · PENDIENTE'}`;
        aprobar.textContent = 'Aprobar — pago conforme';
        rechazar.textContent = 'Rechazar — pago no válido';
    } else {
        titulo.textContent = revisionSoloLectura
            ? 'Justificación'
            : (esTardanza ? 'Revisión de tardanza justificada' : 'Revisión de falta justificada');
        etiqueta.textContent = 'Documento de justificación';
        verTexto.textContent = 'Ver justificación';
        vistaPrevia.textContent = 'El archivo adjunto llegará desde el Buzón de trámite del colegiado (módulo pendiente).';

        const aprobada = r.asis_condicion === (esTardanza ? 'TJ' : 'J');

        pista.textContent = aprobada
            ? `Ya está aprobada como ${esTardanza ? 'Tardanza justificada (Tf)' : 'Falta justificada (Fj)'}.`
            : 'Módulo de buzón de trámite pendiente — se muestra la información disponible.';
        aprobar.textContent = esTardanza ? 'Aprobar — Tardanza justificada (Tf)' : 'Aprobar — Falta justificada (Fj)';
        rechazar.textContent = esTardanza ? 'Rechazar — Tardanza (T)' : 'Rechazar — Falta (F)';
    }

    $('subtituloModalRevisionAsistencia').textContent =
        `${r.apellidos_nombres || ''}${r.col_nro_registro_cpp ? `  ·  N° ${r.col_nro_registro_cpp}` : ''}`;

    const observacion = $('observacionRevisionAsistencia');
    observacion.value = r.asis_justificacion || '';
    observacion.readOnly = revisionSoloLectura;

    $('justificacionVistaPreviaRevision').textContent = r.asis_justificacion || '—';
    $('vistaPreviaDocumentoRevision').hidden = true;
    $('grupoObservacionRevision').hidden = modoRevision === 'pago';
    $('etiquetaObservacionRevision').textContent = revisionSoloLectura ? 'Justificación registrada' : 'Observación del revisor (opcional)';

    elegirDecision('aprobar');

    // Los controles siempre se ven; en solo lectura quedan deshabilitados.
    ['btnDecisionAprobar', 'btnDecisionRechazar', 'btnGuardarRevisionAsistencia'].forEach((id) => {
        $(id).disabled = revisionSoloLectura;
    });

    abrirModal($('modalRevisionAsistencia'), $('btnCancelarRevisionAsistencia'));
}

function cerrarRevision() {
    cerrarModal($('modalRevisionAsistencia'));
    cargarPadron();
}

function guardarRevision(evento) {
    evento.preventDefault();

    if (revisionSoloLectura) return;

    // Aprobar Fj/Tf queda fijo una vez guardado: se advierte antes de confirmar.
    if (modoRevision === 'justif' && decision === 'aprobar') {
        const esTardanza = familiaRevision === 'tardanza';

        cerrarModal($('modalRevisionAsistencia'));
        confirmar({
            titulo: '¿Confirmar justificación?',
            texto: `Una vez guardado como ${esTardanza ? 'Tardanza justificada (Tf)' : 'Falta justificada (Fj)'}, no habrá forma de cambiarlo desde aquí. ¿Confirmas que quieres guardarlo?`,
            boton: 'Confirmar',
            variante: 'aviso',
            alAceptar: guardarRevisionReal
        });
        return;
    }

    guardarRevisionReal().then((mensaje) => {
        cerrarModal($('modalRevisionAsistencia'));
        notificarExito(mensaje);
    }).catch((error) => mostrarMensaje('mensajeRevisionAsistencia', error.message));
}

async function guardarRevisionReal() {
    if (!PERMISOS.canEdit) throw new Error('Sin permisos para esta acción.');

    const id = parseInt($('revisionAsistenciaId').value, 10);

    if (!id) return '';

    let resultado;
    let mensajePorDefecto = '';

    if (modoRevision === 'pago') {
        resultado = await enviar('verificar_pago', {asis_id: id, decision});
    } else {
        const esTardanza = familiaRevision === 'tardanza';
        const condicion = decision === 'aprobar' ? (esTardanza ? 'TJ' : 'J') : (esTardanza ? 'T' : 'F');

        mensajePorDefecto = decision === 'aprobar'
            ? `Guardado: la fila queda como ${esTardanza ? 'Tardanza justificada (Tf)' : 'Falta justificada (Fj)'}.`
            : `Guardado: la fila queda como ${esTardanza ? 'Tardanza (T)' : 'Falta (F)'}.`;

        resultado = await enviar('guardar', {
            asis_id: id,
            condicion,
            justificacion: $('observacionRevisionAsistencia').value.trim()
        });
    }

    if (!resultado.ok) throw new Error(resultado.msg);

    await cargarPadron();

    return resultado.msg || mensajePorDefecto;
}

/*
|--------------------------------------------------------------------------
| eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    $('selectAsambleaAsistencia').addEventListener('change', (e) => cambiarAsamblea(e.target.value));

    $('buscarAsistencia').addEventListener('input', () => aplicarFiltros());
    $('filtrarCondicionAsistencia').addEventListener('change', () => aplicarFiltros());
    $('btnLimpiarFiltrosAsistencia').addEventListener('click', limpiarFiltros);

    $('btnGenerarPadron')?.addEventListener('click', generarAsistencia);
    $('btnCerrarAsamblea')?.addEventListener('click', cerrarAsamblea);
    $('btnMarcarTodos')?.addEventListener('click', marcarTodos);
    $('btnReiniciar')?.addEventListener('click', reiniciar);

    $('checkTodasAsistencias')?.addEventListener('change', (e) => {
        document.querySelectorAll('.asistencia-check').forEach((c) => {
            c.checked = e.target.checked;
        });
    });

    cuerpoTabla.addEventListener('change', (e) => {
        if (e.target.classList.contains('asistencia-check')) {
            actualizarSeleccion();
        } else if (e.target.matches('.cond-rg input[data-asis]')) {
            marcarCondicion(Number(e.target.dataset.asis), e.target.dataset.cond);
        }
    });

    cuerpoTabla.addEventListener('click', (e) => {
        const boton = e.target.closest('[data-action]');
        const grupo = e.target.closest('[data-revision]');

        if (boton) {
            const id = Number(boton.dataset.id);

            if (boton.dataset.action === 'revisar') abrirRevision(id, false);
            else if (boton.dataset.action === 'quitar') quitarDeAsistencia(id);
        } else if (grupo) {
            abrirRevision(Number(grupo.dataset.asis), grupo.dataset.revision === 'justif-lectura');
        }
    });

    // Revisión
    const modalRevision = $('modalRevisionAsistencia');

    $('btnDecisionAprobar').addEventListener('click', () => elegirDecision('aprobar'));
    $('btnDecisionRechazar').addEventListener('click', () => elegirDecision('rechazar'));
    $('btnVerDocumentoRevision').addEventListener('click', () => {
        const vista = $('vistaPreviaDocumentoRevision');
        vista.hidden = !vista.hidden;
    });
    $('formRevisionAsistencia').addEventListener('submit', guardarRevision);
    $('btnCancelarRevisionAsistencia').addEventListener('click', cerrarRevision);
    $('btnCerrarModalRevisionAsistencia').addEventListener('click', cerrarRevision);
    modalRevision.addEventListener('click', (e) => {
        if (e.target.closest('[data-close-modal="revision-asistencia"]')) cerrarRevision();
    });

    // Confirmación
    const modalConfirmar = $('modalConfirmarAsistencia');

    $('btnAceptarConfirmarAsistencia').addEventListener('click', aceptarConfirmacion);
    $('btnCancelarConfirmarAsistencia').addEventListener('click', () => cerrarModal(modalConfirmar));
    $('btnCerrarModalConfirmarAsistencia').addEventListener('click', () => cerrarModal(modalConfirmar));
    modalConfirmar.addEventListener('click', (e) => {
        if (e.target.closest('[data-close-modal="confirmar-asistencia"]')) cerrarModal(modalConfirmar);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;

        if (!modalConfirmar.hidden) cerrarModal(modalConfirmar);
        else if (!modalRevision.hidden) cerrarRevision();
    });
}

configurarEventos();
paginacion.mostrar([], 0, true);
cargarAsambleas();
})();
