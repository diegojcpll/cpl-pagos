'use strict';

/*
|--------------------------------------------------------------------------
| Convocatoria de asambleas
|--------------------------------------------------------------------------
| CRUD de asambleas (modelo integrado con CONCEPTO_COBRO / DEUDA).
| Endpoints (router del portal-admin) bajo /portal-admin/convocatoria_asamblea:
|   GET listar · POST crear, editar, estado, estado_multiple,
|   eliminar, eliminar_multiple.
| Toda la lógica de negocio (validaciones, multas) vive en el servidor;
| aquí solo se pinta y se recogen los datos del formulario.
*/

const ASAMBLEA_BASE = (window.asambleaRutas && window.asambleaRutas.base) || '';
const PERMISOS = window.asambleaPermissions || {};

const TIPOS = { O: 'Ordinaria', E: 'Extraordinaria' };
const MODALIDADES = { P: 'Presencial', V: 'Virtual', M: 'Mixta' };
const REGISTROS = { C: 'Convocada', E: 'En curso', R: 'Realizada', A: 'Anulada' };
const CLASE_REGISTRO = { C: 'neutral', E: 'info', R: 'active', A: 'inactive' };

let asambleas = [];
let agenda = [];
let accionPendiente = null;
let elementoConFocoAntesDelModal = null;

const $ = (id) => document.getElementById(id);

const vistaLista = $('vistaListaAsambleas');
const vistaFormulario = $('vistaFormularioAsamblea');
const cuerpoTabla = $('tablaAsambleasBody');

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

async function pedir(accion) {
    const respuesta = await fetch(`${ASAMBLEA_BASE}/${accion}`, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin'
    });

    return leerRespuesta(respuesta);
}

async function enviar(accion, cuerpo) {
    const respuesta = await fetch(`${ASAMBLEA_BASE}/${accion}`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        body: JSON.stringify(cuerpo)
    });

    return leerRespuesta(respuesta);
}

/*
|--------------------------------------------------------------------------
| Paginación (componente compartido) y filtros
|--------------------------------------------------------------------------
*/

const paginacion = MaintenancePagination.crear({
    barraSuperiorId: 'paginacionAsambleasSuperior',
    barraInferiorId: 'paginacionAsambleasInferior',
    tamanoSuperiorId: 'registrosPorPaginaAsambleas',
    tamanoInferiorId: 'registrosPorPaginaAsambleasInferior',
    resumenId: 'resumenAsambleas',
    totalId: 'totalAsambleas',
    singular: 'asamblea',
    plural: 'asambleas',
    alRenderizar: pintarFilas
});

function normalizar(valor) {
    return String(valor ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '');
}

function aplicarFiltros(reiniciarPagina = true) {
    const texto = normalizar($('buscarAsamblea')?.value.trim());
    const estado = $('filtrarEstadoAsamblea')?.value ?? '';
    const tipo = $('filtrarTipoAsamblea')?.value ?? '';
    const registro = $('filtrarRegistroAsamblea')?.value ?? '';

    const filtradas = asambleas.filter((a) => {
        if (estado !== '' && String(a.asam_estado) !== estado) return false;
        if (tipo !== '' && a.asam_tipo !== tipo) return false;
        if (registro !== '' && a.asam_estado_registro !== registro) return false;

        if (texto === '') return true;

        return normalizar([a.asam_titulo, a.asam_numero, a.asam_lugar, a.asam_fecha, formatearFecha(a.asam_fecha)].join(' '))
            .includes(texto);
    });

    limpiarSeleccion();
    paginacion.mostrar(filtradas, asambleas.length, reiniciarPagina);
}

function limpiarFiltros() {
    $('buscarAsamblea').value = '';

    ['filtrarEstadoAsamblea', 'filtrarTipoAsamblea', 'filtrarRegistroAsamblea'].forEach((id) => {
        $(id).value = '';
    });

    aplicarFiltros();
}

/*
|--------------------------------------------------------------------------
| Formato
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
    return Number(valor || 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function formatearHoraAgenda(hhmm) {
    if (!hhmm) return '—';

    const [h, m] = hhmm.split(':').map(Number);

    return `${h % 12 || 12}:${String(m).padStart(2, '0')} ${h >= 12 ? 'pm' : 'am'}`;
}

/*
|--------------------------------------------------------------------------
| Carga y pintado del listado
|--------------------------------------------------------------------------
*/

async function cargarAsambleas() {
    cuerpoTabla.innerHTML = `
        <tr><td colspan="8" class="maintenance-table-empty">
            <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
            <span>Cargando asambleas...</span>
        </td></tr>`;

    try {
        const resultado = await pedir('listar');

        if (!resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar las asambleas.');
        }

        asambleas = (resultado.data || []).sort((a, b) => Number(b.asam_id) - Number(a.asam_id));
        aplicarFiltros(false);
    } catch (error) {
        cuerpoTabla.innerHTML = `
            <tr><td colspan="8" class="maintenance-table-empty">
                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                <span>${escaparHtml(error.message)}</span>
            </td></tr>`;
    }
}

function pintarFilas(registros) {
    if (registros.length === 0) {
        cuerpoTabla.innerHTML = `
            <tr><td colspan="8" class="maintenance-table-empty">
                <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                <span>No se encontraron asambleas.</span>
            </td></tr>`;
        return;
    }

    cuerpoTabla.innerHTML = registros.map(crearFila).join('');
    actualizarSeleccion();
}

function crearFila(a) {
    const cerrada = Number(a.asam_multas_generadas) === 1;
    const activa = Number(a.asam_estado) === 1;
    const id = Number(a.asam_id);
    const titulo = escaparHtml(a.asam_titulo);

    const detalle = [a.asam_numero, MODALIDADES[a.asam_modalidad], a.asam_lugar]
        .filter(Boolean)
        .map(escaparHtml)
        .join(' · ');

    const puedeSeleccionar = PERMISOS.canChangeStatus || PERMISOS.canDelete;

    const acciones = [`
        <button type="button" class="row-actions-button" data-action="asistencias" data-id="${id}"
                title="Ver asistencias" aria-label="Ver asistencias de ${titulo}">
            <i class="fa-solid fa-clipboard-check" aria-hidden="true"></i>
        </button>`];

    if (PERMISOS.canEdit && !cerrada) {
        acciones.push(`
        <button type="button" class="row-actions-button" data-action="editar" data-id="${id}"
                title="Editar asamblea" aria-label="Editar ${titulo}">
            <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
        </button>`);
    }

    if (PERMISOS.canChangeStatus) {
        acciones.push(`
        <button type="button" class="row-actions-button ${activa ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}"
                data-action="cambiar-estado" data-id="${id}"
                title="${activa ? 'Desactivar' : 'Activar'}" aria-label="${activa ? 'Desactivar' : 'Activar'} ${titulo}">
            <i class="${activa ? 'fa-solid fa-ban' : 'fa-solid fa-check'}" aria-hidden="true"></i>
        </button>`);
    }

    if (PERMISOS.canDelete && !cerrada) {
        acciones.push(`
        <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${id}"
                title="Eliminar asamblea" aria-label="Eliminar ${titulo}">
            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
        </button>`);
    }

    return `
        <tr data-id="${id}">
            <td>${puedeSeleccionar
                ? `<label class="id-select"><input type="checkbox" class="asamblea-check" data-id="${id}" aria-label="Seleccionar ${titulo}"><span>${id}</span></label>`
                : id}</td>
            <td class="category-name">
                ${titulo}
                ${detalle ? `<small class="asamblea-detalle">${detalle}</small>` : ''}
            </td>
            <td><span class="status-badge status-badge--${a.asam_tipo === 'E' ? 'info' : 'neutral'}">${escaparHtml(a.asam_tipo === 'E' ? 'Extraord.' : (TIPOS[a.asam_tipo] || '—'))}</span></td>
            <td>${escaparHtml(formatearFecha(a.asam_fecha))}</td>
            <td>S/ ${formatearMonto(a.asam_monto_multa)}${cerrada ? ' <i class="fa-solid fa-circle-check asamblea-multa-generada" title="Multas generadas" aria-label="Multas generadas"></i>' : ''}</td>
            <td><span class="status-badge status-badge--${CLASE_REGISTRO[a.asam_estado_registro] || 'neutral'}">${escaparHtml(REGISTROS[a.asam_estado_registro] || '—')}</span></td>
            <td><span class="status-badge status-badge--${activa ? 'active' : 'inactive'}">${activa ? 'Activa' : 'Inactiva'}</span></td>
            <td class="column-actions"><div class="row-actions row-actions--inline">${acciones.join('')}</div></td>
        </tr>`;
}

/*
|--------------------------------------------------------------------------
| Selección múltiple
|--------------------------------------------------------------------------
*/

function idsSeleccionados() {
    return [...document.querySelectorAll('.asamblea-check:checked')].map((c) => Number(c.dataset.id));
}

function actualizarSeleccion() {
    const cantidad = idsSeleccionados().length;
    const todas = document.querySelectorAll('.asamblea-check');

    const contador = $('contadorSeleccionAsamblea');
    if (contador) contador.textContent = String(cantidad);

    const eliminar = $('btnEliminarSeleccionAsamblea');
    if (eliminar) eliminar.disabled = cantidad === 0;

    const estadoMasivo = $('estadoMasivoAsamblea');
    if (estadoMasivo) {
        estadoMasivo.disabled = cantidad === 0;
        estadoMasivo.value = ''; // vuelve a "Cambiar estado…" y refresca el combo visual
    }

    const marcarTodas = $('checkTodasAsambleas');
    if (marcarTodas) {
        marcarTodas.checked = todas.length > 0 && cantidad === todas.length;
    }
}

function limpiarSeleccion() {
    document.querySelectorAll('.asamblea-check').forEach((c) => { c.checked = false; });
    const marcarTodas = $('checkTodasAsambleas');
    if (marcarTodas) marcarTodas.checked = false;
}

/*
|--------------------------------------------------------------------------
| Vistas (listado <-> formulario)
|--------------------------------------------------------------------------
*/

function mostrarLista() {
    vistaFormulario.hidden = true;
    vistaLista.hidden = false;
    window.scrollTo({ top: 0 });
}

function mostrarFormulario() {
    vistaLista.hidden = true;
    vistaFormulario.hidden = false;
    window.scrollTo({ top: 0 });
    $('asambleaTitulo')?.focus();
}

/*
|--------------------------------------------------------------------------
| Formulario: valores, fechas y agenda
|--------------------------------------------------------------------------
*/

/** Asigna el valor de un <select>; custom-select.js sincroniza el combo visual. */
function establecerSelect(id, valor) {
    $(id).value = String(valor);
}

function partirFecha(iso) {
    if (!iso) return { d: '', t: '' };

    const dt = new Date(String(iso).replace(' ', 'T'));

    if (Number.isNaN(dt.getTime())) return { d: '', t: '' };

    const p = (n) => String(n).padStart(2, '0');

    return {
        d: `${dt.getFullYear()}-${p(dt.getMonth() + 1)}-${p(dt.getDate())}`,
        t: `${p(dt.getHours())}:${p(dt.getMinutes())}`
    };
}

function ponerFecha(base, iso) {
    const partes = partirFecha(iso);
    $(`${base}D`).value = partes.d;
    $(`${base}T`).value = partes.t;
}

function leerFecha(base) {
    const dia = $(`${base}D`).value;
    const hora = $(`${base}T`).value;

    return dia ? `${dia}T${hora || '00:00'}` : '';
}

/** Siguiente N° de convocatoria correlativo "NNN-AAAA" del año en curso. */
function siguienteNumero() {
    const anio = new Date().getFullYear();
    let maximo = 0;

    asambleas.forEach((a) => {
        const m = /^(\d+)-(\d{4})$/.exec(String(a.asam_numero || '').trim());

        if (m && parseInt(m[2], 10) === anio) {
            maximo = Math.max(maximo, parseInt(m[1], 10));
        }
    });

    return `${String(maximo + 1).padStart(3, '0')}-${anio}`;
}

/** Autocompleta el monto con el último importe usado para el concepto elegido. */
function autocompletarMonto() {
    const monto = $('asambleaMonto');
    const sugerido = (window.asambleaConceptoMonto || {})[$('asambleaConcepto').value];

    if (sugerido != null && (monto.value === '' || monto.dataset.auto === '1')) {
        monto.value = sugerido;
        monto.dataset.auto = '1';
    }
}

function renderizarAgenda() {
    const cuerpo = $('agendaAsambleaBody');

    if (agenda.length === 0) {
        cuerpo.innerHTML = '<tr><td colspan="3" class="asamblea-agenda__vacia">Sin ítems de agenda todavía</td></tr>';
        return;
    }

    cuerpo.innerHTML = agenda.map((item, i) => `
        <tr>
            <td>${escaparHtml(formatearHoraAgenda(item.hora))}</td>
            <td>${escaparHtml(item.descripcion)}</td>
            <td class="asamblea-agenda__quitar">
                <button type="button" class="row-actions-button row-actions-button--danger" data-agenda-quitar="${i}"
                        title="Quitar" aria-label="Quitar ítem de agenda">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </td>
        </tr>`).join('');
}

function agregarItemAgenda() {
    const hora = $('agendaAsambleaHora').value;
    const descripcion = $('agendaAsambleaDescripcion').value.trim();

    if (!descripcion) {
        mostrarMensaje('mensajeFormularioAsamblea', 'Escribe una descripción para el ítem de agenda.');
        return;
    }

    ocultarMensaje('mensajeFormularioAsamblea');
    agenda.push({ hora, descripcion });
    $('agendaAsambleaHora').value = '';
    $('agendaAsambleaDescripcion').value = '';
    $('agendaAsambleaDescripcion').focus();
    renderizarAgenda();
}

/*
|--------------------------------------------------------------------------
| Mensajes y errores de campo
|--------------------------------------------------------------------------
*/

function mostrarMensaje(id, texto) {
    const contenedor = $(id);

    if (!contenedor) return;

    contenedor.textContent = texto;
    contenedor.hidden = false;
}

function ocultarMensaje(id) {
    const contenedor = $(id);

    if (!contenedor) return;

    contenedor.textContent = '';
    contenedor.hidden = true;
}

function errorCampo(idError, idCampo, texto) {
    const error = $(idError);
    if (error) error.textContent = texto;

    if (idCampo) {
        document.getElementById(idCampo)?.classList.toggle('is-invalid', texto !== '');
    }
}

function limpiarErroresFormulario() {
    ocultarMensaje('mensajeFormularioAsamblea');
    errorCampo('errorAsambleaTitulo', 'asambleaTitulo', '');
    errorCampo('errorAsambleaInicio', 'asambleaInicioD', '');
    errorCampo('errorAsambleaFin', 'asambleaFinD', '');
    errorCampo('errorAsambleaEnlace', 'asambleaEnlace', '');
}

/*
|--------------------------------------------------------------------------
| Abrir el formulario (nueva / editar)
|--------------------------------------------------------------------------
*/

function prepararFormulario(asamblea) {
    limpiarErroresFormulario();

    const editando = Boolean(asamblea);

    $('tituloFormularioAsamblea').textContent = editando ? 'Editar asamblea' : 'Nueva asamblea';
    cambiarEstadoBotonGuardar(false);
    $('asambleaId').value = editando ? asamblea.asam_id : '';

    $('asambleaTitulo').value = asamblea?.asam_titulo || '';
    $('asambleaNumero').value = editando ? (asamblea.asam_numero || '') : siguienteNumero();
    $('asambleaDescripcion').value = asamblea?.asam_descripcion || '';
    $('asambleaLugar').value = asamblea?.asam_lugar || '';
    $('asambleaEnlace').value = asamblea?.asam_enlace || '';

    establecerSelect('asambleaTipo', asamblea?.asam_tipo || 'O');
    establecerSelect('asambleaModalidad', asamblea?.asam_modalidad || 'P');
    establecerSelect('asambleaEstadoRegistro', asamblea?.asam_estado_registro || 'C');
    establecerSelect('asambleaConcepto', asamblea?.conc_id || 14);

    ponerFecha('asambleaFechaConvocatoria', asamblea?.asam_fecha_convocatoria);
    ponerFecha('asambleaInicio', asamblea?.asam_hora_inicio || asamblea?.asam_fecha);
    ponerFecha('asambleaFin', asamblea?.asam_hora_fin);

    try {
        agenda = JSON.parse(asamblea?.asam_agenda || '[]') || [];
    } catch (error) {
        agenda = [];
    }
    renderizarAgenda();

    const monto = $('asambleaMonto');
    monto.value = editando && asamblea.asam_monto_multa !== null
        ? Number(asamblea.asam_monto_multa).toFixed(2)
        : '';
    monto.dataset.auto = editando ? '' : '1';

    if (!editando) autocompletarMonto();

    $('asambleaDias').value = asamblea?.asam_dias_venc_multa ?? '30';
    $('asambleaEstadoActivo').checked = editando ? Number(asamblea.asam_estado) === 1 : true;

    mostrarFormulario();
}

function abrirNueva() {
    if (!PERMISOS.canCreate) return;

    prepararFormulario(null);
}

function abrirEdicion(id) {
    const asamblea = asambleas.find((a) => Number(a.asam_id) === id);

    if (!PERMISOS.canEdit || !asamblea) return;

    prepararFormulario(asamblea);
}

/*
|--------------------------------------------------------------------------
| Guardar
|--------------------------------------------------------------------------
*/

function cambiarEstadoBotonGuardar(guardando) {
    const boton = $('btnGuardarAsamblea');
    if (!boton) return;

    boton.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título de la
    // vista, así que el botón no repite el nombre del tipo.
    const texto = guardando ? 'Guardando...' : 'Aceptar';
    const textoSpan = $('textoBtnGuardarAsamblea');
    if (textoSpan) textoSpan.textContent = texto;
    boton.setAttribute('title', texto);

    const icono = $('iconoBtnGuardarAsamblea');
    if (icono) icono.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
}

function validarFormulario() {
    limpiarErroresFormulario();

    let valido = true;
    const inicio = leerFecha('asambleaInicio');
    const fin = leerFecha('asambleaFin');
    const enlace = $('asambleaEnlace').value.trim();

    if (!$('asambleaTitulo').value.trim()) {
        errorCampo('errorAsambleaTitulo', 'asambleaTitulo', 'El título es obligatorio.');
        valido = false;
    }

    if (!inicio) {
        errorCampo('errorAsambleaInicio', 'asambleaInicioD', 'La fecha de inicio es obligatoria.');
        valido = false;
    }

    if (inicio && fin && fin <= inicio) {
        errorCampo('errorAsambleaFin', 'asambleaFinD', 'La fecha/hora de fin debe ser posterior al inicio.');
        valido = false;
    }

    if (enlace && !/^https?:\/\/\S+$/i.test(enlace)) {
        errorCampo('errorAsambleaEnlace', 'asambleaEnlace', 'Usa una dirección http:// o https:// válida.');
        valido = false;
    }

    return valido;
}

async function guardarAsamblea(evento) {
    evento.preventDefault();

    if (!validarFormulario()) return;

    const inicio = leerFecha('asambleaInicio');
    const id = $('asambleaId').value;

    const datos = {
        asam_titulo: $('asambleaTitulo').value.trim(),
        asam_numero: $('asambleaNumero').value.trim(),
        asam_tipo: $('asambleaTipo').value,
        asam_modalidad: $('asambleaModalidad').value,
        asam_estado_registro: $('asambleaEstadoRegistro').value,
        asam_descripcion: $('asambleaDescripcion').value.trim(),
        asam_agenda: JSON.stringify(agenda),
        asam_fecha: inicio,
        asam_fecha_convocatoria: leerFecha('asambleaFechaConvocatoria'),
        asam_hora_inicio: inicio,
        asam_hora_fin: leerFecha('asambleaFin'),
        asam_lugar: $('asambleaLugar').value.trim(),
        asam_enlace: $('asambleaEnlace').value.trim(),
        conc_id: parseInt($('asambleaConcepto').value, 10) || 14,
        asam_monto_multa: $('asambleaMonto').value === '' ? '0' : Number($('asambleaMonto').value).toFixed(2),
        asam_dias_venc_multa: $('asambleaDias').value || '30',
        asam_observacion: '',
        asam_estado: $('asambleaEstadoActivo').checked ? 1 : 0
    };

    if (id) datos.asam_id = parseInt(id, 10);

    cambiarEstadoBotonGuardar(true);

    try {
        const resultado = await enviar(id ? 'editar' : 'crear', datos);

        if (!resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo guardar la asamblea.');
        }

        mostrarLista();
        await cargarAsambleas();
    } catch (error) {
        mostrarMensaje('mensajeFormularioAsamblea', error.message);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

/*
|--------------------------------------------------------------------------
| Modales de confirmación (cambiar estado / eliminar)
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
    accionPendiente = null;

    if (elementoConFocoAntesDelModal instanceof HTMLElement) {
        elementoConFocoAntesDelModal.focus();
    }
}

function abrirConfirmacionEstado(ids, nuevoEstado, descripcion) {
    const activar = nuevoEstado === 1;

    accionPendiente = { tipo: 'estado', ids, nuevoEstado };

    $('tituloModalEstadoAsamblea').textContent = `${activar ? 'Activar' : 'Desactivar'} ${ids.length > 1 ? 'asambleas' : 'asamblea'}`;
    $('descripcionModalEstadoAsamblea').textContent = descripcion;
    $('textoBtnConfirmarEstadoAsamblea').textContent = activar ? 'Activar' : 'Desactivar';

    const icono = $('iconoModalEstadoAsamblea');
    icono.classList.remove('maintenance-confirmation-icon--activate', 'maintenance-confirmation-icon--deactivate');
    icono.classList.add(activar ? 'maintenance-confirmation-icon--activate' : 'maintenance-confirmation-icon--deactivate');
    icono.innerHTML = `<i class="fa-solid ${activar ? 'fa-circle-check' : 'fa-circle-exclamation'}" aria-hidden="true"></i>`;

    const boton = $('btnConfirmarEstadoAsamblea');
    boton.classList.remove('maintenance-primary-button--activate', 'maintenance-primary-button--deactivate');
    boton.classList.add(activar ? 'maintenance-primary-button--activate' : 'maintenance-primary-button--deactivate');

    ocultarMensaje('mensajeEstadoAsamblea');
    abrirModal($('modalEstadoAsamblea'), boton);
}

function pedirCambioEstado(id) {
    const asamblea = asambleas.find((a) => Number(a.asam_id) === id);

    if (!PERMISOS.canChangeStatus || !asamblea) return;

    const activa = Number(asamblea.asam_estado) === 1;

    abrirConfirmacionEstado(
        [id],
        activa ? 0 : 1,
        `¿Deseas ${activa ? 'desactivar' : 'activar'} la asamblea "${asamblea.asam_titulo}"?`
    );
}

function pedirCambioEstadoMasivo(valor) {
    const ids = idsSeleccionados();

    if (!PERMISOS.canChangeStatus || ids.length === 0 || valor === '') return;

    abrirConfirmacionEstado(
        ids,
        Number(valor),
        `¿Deseas ${valor === '1' ? 'activar' : 'desactivar'} ${ids.length} asamblea(s) seleccionada(s)?`
    );
}

async function confirmarEstado() {
    if (!accionPendiente || accionPendiente.tipo !== 'estado') return;

    const { ids, nuevoEstado } = accionPendiente;
    const boton = $('btnConfirmarEstadoAsamblea');

    boton.disabled = true;

    try {
        const resultado = ids.length === 1
            ? await enviar('estado', { asam_id: ids[0] })
            : await enviar('estado_multiple', { ids, estado: nuevoEstado });

        if (!resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cambiar el estado.');
        }

        cerrarModal($('modalEstadoAsamblea'));
        await cargarAsambleas();
    } catch (error) {
        mostrarMensaje('mensajeEstadoAsamblea', error.message);
    } finally {
        boton.disabled = false;
    }
}

function abrirConfirmacionEliminar(ids, descripcion) {
    accionPendiente = { tipo: 'eliminar', ids };

    $('descripcionModalEliminarAsamblea').textContent = descripcion;
    ocultarMensaje('mensajeEliminarAsamblea');
    abrirModal($('modalEliminarAsamblea'), $('btnConfirmarEliminarAsamblea'));
}

function pedirEliminar(id) {
    const asamblea = asambleas.find((a) => Number(a.asam_id) === id);

    if (!PERMISOS.canDelete || !asamblea) return;

    abrirConfirmacionEliminar([id], `¿Deseas eliminar permanentemente la asamblea "${asamblea.asam_titulo}"?`);
}

function pedirEliminarSeleccion() {
    const ids = idsSeleccionados();

    if (!PERMISOS.canDelete || ids.length === 0) return;

    abrirConfirmacionEliminar(ids, `¿Deseas eliminar permanentemente ${ids.length} asamblea(s) seleccionada(s)?`);
}

async function confirmarEliminacion() {
    if (!accionPendiente || accionPendiente.tipo !== 'eliminar') return;

    const { ids } = accionPendiente;
    const boton = $('btnConfirmarEliminarAsamblea');

    boton.disabled = true;

    try {
        const resultado = ids.length === 1
            ? await enviar('eliminar', { asam_id: ids[0] })
            : await enviar('eliminar_multiple', { ids });

        if (!resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar.');
        }

        cerrarModal($('modalEliminarAsamblea'));
        await cargarAsambleas();
    } catch (error) {
        mostrarMensaje('mensajeEliminarAsamblea', error.message);
    } finally {
        boton.disabled = false;
    }
}

/*
|--------------------------------------------------------------------------
| Eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    $('btnNuevaAsamblea')?.addEventListener('click', abrirNueva);
    $('btnVolverListaAsambleas')?.addEventListener('click', mostrarLista);
    $('btnCancelarAsamblea')?.addEventListener('click', mostrarLista);
    $('formAsamblea')?.addEventListener('submit', guardarAsamblea);

    $('buscarAsamblea')?.addEventListener('input', () => aplicarFiltros());
    ['filtrarEstadoAsamblea', 'filtrarTipoAsamblea', 'filtrarRegistroAsamblea'].forEach((id) => {
        $(id)?.addEventListener('change', () => aplicarFiltros());
    });
    $('btnLimpiarFiltrosAsamblea')?.addEventListener('click', limpiarFiltros);

    $('asambleaConcepto')?.addEventListener('change', autocompletarMonto);
    $('asambleaMonto')?.addEventListener('input', (e) => { e.target.dataset.auto = ''; });

    $('btnAgregarAgendaAsamblea')?.addEventListener('click', agregarItemAgenda);
    $('agendaAsambleaDescripcion')?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            agregarItemAgenda();
        }
    });
    $('agendaAsambleaBody')?.addEventListener('click', (e) => {
        const boton = e.target.closest('[data-agenda-quitar]');

        if (boton) {
            agenda.splice(Number(boton.dataset.agendaQuitar), 1);
            renderizarAgenda();
        }
    });

    ['asambleaTitulo', 'asambleaInicioD', 'asambleaFinD', 'asambleaEnlace'].forEach((id) => {
        $(id)?.addEventListener('input', () => $(id).classList.remove('is-invalid'));
    });

    cuerpoTabla.addEventListener('click', (e) => {
        const boton = e.target.closest('[data-action]');

        if (!boton) return;

        const id = Number(boton.dataset.id);

        if (boton.dataset.action === 'asistencias') {
            window.location.href = `${window.asambleaRutas.asistencias}?asam_id=${id}`;
        } else if (boton.dataset.action === 'editar') {
            abrirEdicion(id);
        } else if (boton.dataset.action === 'cambiar-estado') {
            pedirCambioEstado(id);
        } else if (boton.dataset.action === 'eliminar') {
            pedirEliminar(id);
        }
    });

    cuerpoTabla.addEventListener('change', (e) => {
        if (e.target.classList.contains('asamblea-check')) actualizarSeleccion();
    });

    $('checkTodasAsambleas')?.addEventListener('change', (e) => {
        document.querySelectorAll('.asamblea-check').forEach((c) => { c.checked = e.target.checked; });
        actualizarSeleccion();
    });

    $('estadoMasivoAsamblea')?.addEventListener('change', (e) => {
        const valor = e.target.value;

        if (valor === '') return;

        e.target.value = '';
        pedirCambioEstadoMasivo(valor);
    });
    $('btnEliminarSeleccionAsamblea')?.addEventListener('click', pedirEliminarSeleccion);

    // Modales
    const modalEstado = $('modalEstadoAsamblea');
    const modalEliminar = $('modalEliminarAsamblea');

    $('btnConfirmarEstadoAsamblea')?.addEventListener('click', confirmarEstado);
    $('btnCancelarEstadoAsamblea')?.addEventListener('click', () => cerrarModal(modalEstado));
    $('btnCerrarModalEstadoAsamblea')?.addEventListener('click', () => cerrarModal(modalEstado));
    modalEstado?.addEventListener('click', (e) => {
        if (e.target.closest('[data-close-modal="estado-asamblea"]')) cerrarModal(modalEstado);
    });

    $('btnConfirmarEliminarAsamblea')?.addEventListener('click', confirmarEliminacion);
    $('btnCancelarEliminarAsamblea')?.addEventListener('click', () => cerrarModal(modalEliminar));
    $('btnCerrarModalEliminarAsamblea')?.addEventListener('click', () => cerrarModal(modalEliminar));
    modalEliminar?.addEventListener('click', (e) => {
        if (e.target.closest('[data-close-modal="eliminar-asamblea"]')) cerrarModal(modalEliminar);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;

        [modalEstado, modalEliminar].forEach((modal) => {
            if (modal && !modal.hidden) cerrarModal(modal);
        });
    });
}

configurarEventos();
cargarAsambleas();
