'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Generación de cuotas por año -- consume /api/pagos/colegiado/cuotas_anio
| (CuotaAnualService). Tres vistas en la misma página: periodos del año
| (línea de tiempo + tabla), Generar / Actualizar cuotas y detalle de un
| periodo. Las dos últimas son pantalla completa con "Volver a periodos".
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/pagos/colegiado/cuotas_anio`;
const PUEDE_GENERAR = window.puedeGenerarCuotas === true;
const MESES_CORTOS = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Set', 'Oct', 'Nov', 'Dic'];
const MESES_LARGOS = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'setiembre', 'octubre', 'noviembre', 'diciembre'];

const $ = (id) => document.getElementById(id);

// Resúmenes ya consultados, por año (la vista Generar puede pedir otro año distinto al de la página)
const cache = {};
let anioPagina = new Date().getFullYear();
let datos = null;
let periodoDetalle = null;

// Estado de la vista Generar / Actualizar
let gc = null;

const paginacion = window.MaintenancePagination.crear({
    barraSuperiorId: 'paginacionPeriodosSuperior',
    barraInferiorId: 'paginacionPeriodosInferior',
    tamanoSuperiorId: 'registrosPorPaginaPeriodos',
    tamanoInferiorId: 'registrosPorPaginaPeriodosInferior',
    resumenId: 'resumenPeriodos',
    totalId: 'totalPeriodos',
    singular: 'periodo',
    plural: 'periodos',
    tamanoInicial: 5,
    alRenderizar: renderizarTabla
});

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/

async function api(accion, parametros, cuerpo) {
    const query = new URLSearchParams({action: accion, ...(parametros || {})});
    const opciones = {method: cuerpo ? 'POST' : 'GET', credentials: 'same-origin', headers: {Accept: 'application/json'}};

    if (cuerpo) {
        opciones.headers['Content-Type'] = 'application/json';
        opciones.body = JSON.stringify(cuerpo);
    }

    const respuesta = await fetch(`${API_URL}?${query}`, opciones);
    let resultado = null;

    try {
        resultado = await respuesta.json();
    } catch (error) {
        throw new Error('El servidor devolvió una respuesta no válida.');
    }

    if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'Ocurrió un error.');
    return resultado.data;
}

async function resumenDe(anio, recargar) {
    if (recargar || !cache[anio]) cache[anio] = await api('resumen', {anio});
    return cache[anio];
}

function invalidarCache() {
    Object.keys(cache).forEach((k) => delete cache[k]);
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
const r2 = (n) => Math.round((Number(n) || 0) * 100) / 100;

function fechaLarga(iso) {
    if (!iso) return '-';
    const [a, m, d] = iso.split('-').map(Number);
    return `${d} de ${MESES_LARGOS[m - 1]} de ${a}`;
}

function nombreMesSolo(periodo) {
    const nombre = MESES_LARGOS[Number(periodo.slice(5, 7)) - 1];
    return nombre.charAt(0).toUpperCase() + nombre.slice(1);
}

function listaMeses(periodos) {
    return periodos.map((p) => MESES_CORTOS[Number(p.slice(5, 7)) - 1]).join(', ');
}

function nombresPeriodos(periodos) {
    const nombres = periodos.slice(0, 6).map((p) => `${nombreMesSolo(p)} ${p.slice(0, 4)}`);
    return nombres.join(', ') + (periodos.length > 6 ? ` y ${periodos.length - 6} más` : '');
}

/* Meses vacíos entre el primer y el último mes con cuotas (igual que CuotaAnualService::huecos) */
function calcularHuecos(periodos) {
    const lista = Array.from(new Set(periodos)).sort();
    if (lista.length < 2) return [];

    const hay = new Set(lista);
    const huecos = [];
    let [a, m] = lista[0].split('-').map(Number);
    const ultimo = lista[lista.length - 1];

    for (;;) {
        const p = `${a}-${String(m).padStart(2, '0')}`;
        if (p >= ultimo) break;
        if (!hay.has(p)) huecos.push(p);
        m++;
        if (m > 12) { m = 1; a++; }
    }

    return huecos;
}

/* gen: todos los que cotizan tienen su cuota · parc: tiene cuotas pero faltan colegiados
   pend: ya corresponde y no tiene ninguna · fut: mes que aún no llega · hueco: saltado */
function estadoMes(mes, hoy) {
    if (mes.n) return mes.faltan ? 'parc' : 'gen';
    if (datos && datos.huecos.includes(mes.periodo)) return 'hueco';
    return mes.periodo <= hoy.slice(0, 7) ? 'pend' : 'fut';
}

function badge(texto, clase, titulo) {
    return `<span class="status-badge ${clase}"${titulo ? ` title="${escaparHtml(titulo)}"` : ''}>${escaparHtml(texto)}</span>`;
}

function badgeEstado(est, mes) {
    if (est === 'gen') return badge('Generado', 'status-badge--active');
    if (est === 'parc') return badge('Incompleto', 'status-badge--parcial', `Faltan ${mes.faltan} colegiados. Usa "Generar cuotas" para completarlo.`);
    if (est === 'hueco') return badge('Falta generar', 'status-badge--inactive', 'Hay meses posteriores con cuotas: este mes no puede quedar sin generar.');
    if (est === 'pend') return badge('Sin generar', 'status-badge--info');
    return badge('Por venir', 'status-badge--neutral');
}

function valorCuota(mes) {
    if (!mes.n) return '-';
    return mes.minimo === mes.maximo ? fmtNum(mes.minimo) : `${fmtNum(mes.minimo)} – ${fmtNum(mes.maximo)}`;
}

function avisarExito(titulo, mensaje) {
    return cplAvisar({titulo, mensaje, icono: 'fa-circle-check', variante: 'ok'});
}

function avisarError(titulo, mensaje) {
    return cplAvisar({titulo, mensaje, icono: 'fa-triangle-exclamation', variante: 'peligro'});
}

function mostrarVista(nombre) {
    $('vistaPeriodos').hidden = nombre !== 'periodos';
    if ($('vistaGenerarCuotas')) $('vistaGenerarCuotas').hidden = nombre !== 'generar';
    $('vistaDetallePeriodo').hidden = nombre !== 'detalle';
    window.scrollTo({top: 0, behavior: 'instant'});
}

function volverAPeriodos() {
    if (gc && gc.guardando) return;
    gc = null;
    mostrarVista('periodos');
}

/*
|--------------------------------------------------------------------------
| Carga y render de la página de periodos
|--------------------------------------------------------------------------
*/

async function cargar(recargar) {
    try {
        datos = await resumenDe(anioPagina, recargar);
    } catch (error) {
        console.error('Error al cargar los periodos:', error);
        datos = null;
        $('lineaAnual').innerHTML = `<div class="cuotas-cargando"><i class="fa-regular fa-circle-xmark" aria-hidden="true"></i> ${escaparHtml(error.message)}</div>`;
        $('tablaPeriodosBody').innerHTML = `<tr><td colspan="8" class="maintenance-table-empty"><i class="fa-regular fa-circle-xmark" aria-hidden="true"></i><span>${escaparHtml(error.message)}</span></td></tr>`;
        $('totalPeriodos').textContent = 'Error al consultar los periodos';
        return;
    }

    renderizarSelectorAnio();
    renderizarAlertaHuecos();
    renderizarLineaAnual();
    filtrar();
}

/* Aviso cuando hay meses saltados (en cualquier año) y botón para completarlos */
function renderizarAlertaHuecos() {
    const caja = $('alertaHuecos');
    const huecos = datos.huecos || [];

    if (!huecos.length) {
        caja.hidden = true;
        caja.innerHTML = '';
        return;
    }

    const anio = Number(huecos[0].slice(0, 4));
    caja.hidden = false;
    caja.innerHTML = `
        <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
        <div class="cuotas-alerta-huecos__texto">
            <b>Hay meses saltados:</b> ${escaparHtml(nombresPeriodos(huecos))} no tienen cuotas, pero hay meses posteriores que sí.
            Las cuotas se generan en orden; mientras falten, no se podrán generar ni eliminar otros meses.
        </div>
        ${PUEDE_GENERAR ? `<button type="button" class="maintenance-primary-button" id="btnCompletarHuecos" data-anio="${anio}"><i class="fa-solid fa-bolt" aria-hidden="true"></i><span>Generar meses faltantes</span></button>` : ''}`;
}

function renderizarSelectorAnio() {
    const select = $('selectAnioCuotas');

    select.innerHTML = datos.anios.map((a) => `<option value="${a}"${a === datos.anio ? ' selected' : ''}>${a}</option>`).join('');
    select.value = String(datos.anio);
    window.CustomSelect?.refrescar();

    $('tituloPeriodoAnual').textContent = `Periodo anual ${datos.anio}`;
    $('tituloPeriodos').textContent = `Periodos ${datos.anio}`;
}

// Línea de tiempo Ene a Dic: los meses generados seguidos quedan unidos por la línea
function renderizarLineaAnual() {
    const hoy = datos.hoy.slice(0, 7);
    let previoGenerado = false;
    let generados = 0;
    let incompletos = 0;
    let devengado = 0;

    $('lineaAnual').innerHTML = datos.meses.map((mes, i) => {
        const est = estadoMes(mes, datos.hoy);
        const unida = est === 'gen' && previoGenerado;
        previoGenerado = est === 'gen';

        if (est === 'gen') generados++;
        if (est === 'parc') incompletos++;
        if (mes.n) devengado = r2(devengado + mes.monto);

        const clase = `linea-anual__mes is-${est}${unida ? ' is-unida' : ''}${mes.periodo === hoy ? ' is-hoy' : ''}`;
        const dato = est === 'gen' ? `${mes.n} ${mes.n === 1 ? 'cuota' : 'cuotas'}`
            : est === 'parc' ? `Faltan ${mes.faltan}`
            : est === 'hueco' ? 'Falta generar'
            : (est === 'pend' ? 'Sin generar' : 'Por venir');
        const icono = est === 'gen' ? '<i class="fa-solid fa-check" aria-hidden="true"></i>' : '';
        const contenido =
            `<span class="linea-anual__punto">${icono}</span>` +
            `<span class="linea-anual__nombre">${MESES_CORTOS[i]}</span>` +
            `<span class="linea-anual__dato">${dato}</span>`;

        // Generado: abre su detalle. Sin cuotas: abre la vista para generarlo (si hay permiso).
        if (mes.n) {
            const titulo = est === 'parc'
                ? `${mes.nombre}: ${mes.n} cuotas, faltan ${mes.faltan} colegiados. Ver detalle`
                : `${mes.nombre}: ${mes.n} cuotas. Ver detalle`;
            return `<button type="button" class="${clase}" data-mes-detalle="${mes.periodo}" title="${escaparHtml(titulo)}">${contenido}</button>`;
        }

        if (PUEDE_GENERAR) {
            return `<button type="button" class="${clase}" data-mes-generar="${mes.periodo}" title="${escaparHtml(mes.nombre)}: sin cuotas. Generar">${contenido}</button>`;
        }

        return `<div class="${clase}" title="${escaparHtml(mes.nombre)}: sin cuotas generadas">${contenido}</div>`;
    }).join('');

    $('resumenLineaAnual').innerHTML = `<b>${generados}</b> de 12 meses generados` +
        (incompletos ? ` · <b>${incompletos}</b> ${incompletos === 1 ? 'incompleto' : 'incompletos'}` : '') +
        ` · devengado <b>${fmt(devengado)}</b>`;
}

function filtrar() {
    if (!datos) return;

    const q = normalizarTexto($('buscarPeriodo').value);
    const estado = $('filtrarEstadoPeriodo').value;

    const filtrados = datos.meses.filter((mes) => {
        if (estado === 'gen' && (!mes.n || mes.faltan)) return false;
        if (estado === 'parc' && !(mes.n && mes.faltan)) return false;
        if (estado === 'sin' && mes.n) return false;
        if (estado === 'pagos' && !(mes.n && mes.con_pagos)) return false;
        if (q === '') return true;
        return normalizarTexto(`${mes.nombre} ${mes.periodo}`).includes(q);
    });

    // El mes más reciente (diciembre) primero
    filtrados.sort((a, b) => b.periodo.localeCompare(a.periodo));
    paginacion.mostrar(filtrados, datos.meses.length, true);
}

function renderizarTabla(meses) {
    const tbody = $('tablaPeriodosBody');

    if (meses.length === 0) {
        tbody.innerHTML = '<tr><td colspan="8" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>No se encontraron periodos.</span></td></tr>';
        return;
    }

    tbody.innerHTML = meses.map((mes) => {
        const est = estadoMes(mes, datos.hoy);
        const pct = mes.monto ? Math.round(mes.cobrado / mes.monto * 100) : 0;
        const avance = mes.n
            ? badge(`${pct}% cobrado`, pct >= 80 ? 'status-badge--active' : pct >= 50 ? 'status-badge--info' : 'status-badge--inactive')
            : '-';
        const nombre = escaparHtml(mes.nombre);

        let acciones = '';

        if (PUEDE_GENERAR) {
            const tituloEditar = mes.n ? `Actualizar cuotas de ${mes.nombre}` : `Generar cuotas de ${mes.nombre}`;
            acciones += `<button type="button" class="row-actions-button" data-action="editar" data-periodo="${mes.periodo}" title="${escaparHtml(tituloEditar)}" aria-label="${escaparHtml(tituloEditar)}"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i></button>`;
        }

        acciones += `<button type="button" class="row-actions-button" data-action="detalle" data-periodo="${mes.periodo}" title="${mes.n ? 'Ver detalle del periodo' : 'Aún no tiene cuotas'}" aria-label="Ver detalle de ${nombre}" ${mes.n ? '' : 'disabled'}><i class="fa-regular fa-eye" aria-hidden="true"></i></button>`;

        if (PUEDE_GENERAR) {
            const bloqueado = !mes.n || mes.con_pagos;
            const tituloBorrar = !mes.n ? 'No hay cuotas que eliminar' : mes.con_pagos ? 'No se puede eliminar: el periodo ya tiene pagos' : `Eliminar las cuotas de ${mes.nombre}`;
            acciones += `<button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-periodo="${mes.periodo}" title="${escaparHtml(tituloBorrar)}" aria-label="${escaparHtml(tituloBorrar)}" ${bloqueado ? 'disabled' : ''}><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>`;
        }

        return `
            <tr>
                <td class="category-name">${nombre}</td>
                <td class="col-center">${mes.n || '-'}</td>
                <td class="column-money">${valorCuota(mes)}</td>
                <td class="column-money">${mes.n ? fmtNum(mes.monto) : '-'}</td>
                <td class="column-money">${mes.n ? fmtNum(mes.cobrado) : '-'}</td>
                <td class="col-center">${avance}</td>
                <td class="col-center">${badgeEstado(est, mes)}</td>
                <td class="column-actions"><div class="row-actions row-actions--inline">${acciones}</div></td>
            </tr>`;
    }).join('');
}

/*
|--------------------------------------------------------------------------
| Detalle del periodo
|--------------------------------------------------------------------------
*/

async function verDetalle(periodo) {
    periodoDetalle = periodo;
    const mes = datos.meses.find((m) => m.periodo === periodo);
    const tbody = $('tablaDetallePeriodoBody');

    $('tituloDetallePeriodo').innerHTML = `<i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Cuotas de ${escaparHtml(mes ? mes.nombre : periodo)}`;
    tbody.innerHTML = '<tr><td colspan="6" class="maintenance-table-empty"><i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i><span>Cargando...</span></td></tr>';
    mostrarVista('detalle');

    try {
        const filas = await api('detalle', {periodo});

        tbody.innerHTML = filas.length === 0
            ? '<tr><td colspan="6" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>Este periodo todavía no tiene cuotas generadas.</span></td></tr>'
            : filas.map((f) => `
                <tr>
                    <td class="category-name">${escaparHtml(f.conc_nombre)}<br><small class="cuotas-hint">${escaparHtml(f.conc_codigo)}</small></td>
                    <td class="col-center">${f.n}</td>
                    <td class="column-money">${fmtNum(f.monto)}</td>
                    <td class="column-money">${fmtNum(f.cobrado)}</td>
                    <td class="column-money">${fmtNum(f.por_cobrar)}</td>
                    <td class="col-center">${f.deben}</td>
                </tr>`).join('');
    } catch (error) {
        console.error('Error al cargar el detalle del periodo:', error);
        tbody.innerHTML = `<tr><td colspan="6" class="maintenance-table-empty"><i class="fa-regular fa-circle-xmark" aria-hidden="true"></i><span>${escaparHtml(error.message)}</span></td></tr>`;
    }
}

/*
|--------------------------------------------------------------------------
| Eliminar las cuotas de un mes
|--------------------------------------------------------------------------
*/

async function confirmarEliminar(periodo) {
    const mes = datos.meses.find((m) => m.periodo === periodo);
    if (!mes || !mes.n) return;

    if (mes.con_pagos) {
        await avisarError('No se pueden eliminar', `${mes.nombre} ya tiene pagos registrados: sus cuotas no se pueden eliminar.`);
        return;
    }

    const confirmado = await cplConfirmar({
        titulo: 'Eliminar cuotas',
        mensaje: `Se eliminarán las ${mes.n} cuotas de ${mes.nombre} por ${fmt(mes.monto)}.`,
        ayuda: 'Ninguna tiene pagos ni comprobante, por eso se pueden quitar. Esta acción no se puede deshacer.',
        textoAceptar: 'Eliminar',
        icono: 'fa-trash-can',
        variante: 'peligro'
    });

    if (!confirmado) return;

    try {
        const res = await api('guardar', null, {anio: Number(periodo.slice(0, 4)), monto: 0, generar: [], eliminar: [periodo]});
        invalidarCache();
        await cargar(true);
        await avisarExito('Cuotas eliminadas', `${res.eliminadas} cuotas de ${mes.nombre} eliminadas.`);
    } catch (error) {
        console.error('Error al eliminar las cuotas:', error);
        await avisarError('No se pudieron eliminar', error.message);
    }
}

/*
|--------------------------------------------------------------------------
| Vista Generar / Actualizar
|   'nuevo' (botón "Generar cuotas" o un mes sin cuotas): solo genera; los
|           meses completos salen bloqueados y los incompletos se pueden completar.
|   'act'   (lápiz de un mes ya generado): además permite desmarcar meses
|           para eliminar sus cuotas (solo si no tienen pagos).
|--------------------------------------------------------------------------
*/

async function abrirCuotas(anio, periodo, modo) {
    if (!PUEDE_GENERAR || !datos) return;

    anio = anio || datos.anio;
    const lim = datos.limites;

    gc = {anio, anioOk: true, lejano: anio > lim.libre, preguntando: false, modo: modo === 'act' ? 'act' : 'nuevo', sel: {}, datos: null, cargando: false, guardando: false};

    const act = gc.modo === 'act';
    $('tituloVistaCuotas').innerHTML = `<i class="fa-solid ${act ? 'fa-pen-to-square' : 'fa-bolt'}" aria-hidden="true"></i> ${act ? 'Actualizar cuotas' : 'Generar cuotas'}`;
    $('descripcionVistaCuotas').textContent = `${datos.concepto.conc_nombre} (${datos.concepto.conc_codigo}) · ${datos.colegiados_cotizan} colegiados que cotizan`;
    $('gcMarcarTodos').textContent = act ? 'Marcar todos' : 'Marcar pendientes';
    $('mensajeFormularioCuotas').hidden = true;
    $('gcAnio').value = String(anio);
    $('gcAnio').placeholder = String(new Date().getFullYear());

    mostrarVista('generar');
    await cargarAnioVista(anio);
    if (!gc) return;

    // periodo puede ser un mes o una lista (ej. los meses saltados que hay que completar)
    const preseleccion = Array.isArray(periodo) ? periodo : (periodo ? [periodo] : []);
    preseleccion.forEach((p) => { gc.sel[p] = true; });
    periodo = preseleccion[0] || null;

    const mes = periodo ? gc.datos.meses.find((m) => m.periodo === periodo) : null;
    $('gcMonto').value = Number(mes && mes.n ? mes.maximo : gc.datos.monto_sugerido).toFixed(2);

    // Reglamento Art. 40: tope por inflación y ratificación de la Asamblea (se cargan en «Parámetros económicos»).
    const regla = gc.datos.estatuto || {};
    const avisos = [];
    if (regla.tope !== null && regla.tope !== undefined) {
        avisos.push(`Máximo S/ ${Number(regla.tope).toFixed(2)} (año anterior S/ ${Number(regla.monto_anterior).toFixed(2)} + inflación ${Number(regla.inflacion)} %).`);
    }
    avisos.push(regla.ratificada
        ? `Cuota ratificada por la Asamblea${regla.acta ? ` (${regla.acta})` : ''}.`
        : 'Falta registrar la ratificación de la Asamblea en Parámetros económicos (Art. 40).');
    if ($('gcMontoEstatuto')) $('gcMontoEstatuto').textContent = avisos.join(' ');

    aplicarAnio(false);
    window.setTimeout(() => $('gcMonto').focus(), 0);
}

async function cargarAnioVista(anio) {
    gc.cargando = true;
    pintarVistaGenerar();

    try {
        const resumen = await resumenDe(anio);
        if (!gc || gc.anio !== anio) return;
        gc.datos = resumen;
        marcarGenerados();
    } catch (error) {
        console.error('Error al cargar los meses del año:', error);
        if (!gc) return;
        $('mensajeFormularioCuotas').textContent = error.message;
        $('mensajeFormularioCuotas').hidden = false;
    } finally {
        if (gc) {
            gc.cargando = false;
            pintarVistaGenerar();
        }
    }
}

// En "Actualizar" los meses generados salen marcados (desmarcar = eliminar)
function marcarGenerados() {
    gc.sel = {};
    if (gc.modo !== 'act' || !gc.datos) return;
    gc.datos.meses.forEach((m) => { if (m.n) gc.sel[m.periodo] = true; });
}

/* ---- Año escrito a mano ----
   min: 10 años atrás · libre: hasta 10 años adelante sin preguntar · max: tope aun confirmando */
function validarAnio(txt, lejanoConfirmado) {
    const lim = datos.limites;

    if (!txt) return {error: 'Escribe el año.'};
    if (!/^\d+$/.test(txt)) return {error: 'Solo se permiten números.'};
    if (txt.length < 4) return {error: `El año debe tener 4 dígitos (por ejemplo, ${new Date().getFullYear() + 1}).`};
    if (txt.charAt(0) === '0') return {error: 'Un año no puede empezar con 0.'};

    const n = Number(txt);
    if (n < lim.min) return {error: `No se pueden generar cuotas antes de ${lim.min}.`};
    if (n > lim.max) return {error: `El año no puede pasar de ${lim.max}.`};
    if (n > lim.libre && !lejanoConfirmado) return {confirmar: true, anio: n};

    return {ok: true, anio: n};
}

// alSalir: al dejar el campo se muestran también los errores de un año incompleto
function aplicarAnio(alSalir) {
    if (!gc) return;

    const txt = $('gcAnio').value;
    const v = validarAnio(txt, gc.lejano);
    let error = '';

    if (v.ok) {
        gc.anioOk = true;

        if (v.anio !== gc.anio) {
            gc.anio = v.anio;
            gc.datos = null;
            gc.sel = {};
            cargarAnioVista(v.anio);
        }
    } else {
        gc.anioOk = false;

        if (v.confirmar) {
            if (!gc.preguntando) preguntarAnioLejano(v.anio);
        } else if (txt.length === 4 || alSalir) {
            error = v.error; // mientras escribe (20, 202...) no se regaña
        }
    }

    const lim = datos.limites;
    $('gcAnioHint').textContent = error ? '' : `De ${lim.min} a ${gc.lejano ? lim.max : lim.libre}. Usa ↑ ↓ para cambiarlo.`;
    $('gcAnioError').textContent = error;
    $('gcAnio').classList.toggle('is-invalid', !!error);
    pintarVistaGenerar();
}

async function preguntarAnioLejano(anio) {
    const actual = gc;
    actual.preguntando = true;

    const si = await cplConfirmar({
        titulo: 'Año lejano',
        mensaje: `${anio} está a más de 10 años de hoy. ¿Seguro que quieres generar cuotas para ese año?`,
        textoAceptar: `Sí, usar ${anio}`,
        icono: 'fa-triangle-exclamation'
    });

    if (gc !== actual) return;
    actual.preguntando = false;
    confirmarAnio(si);
}

function confirmarAnio(si) {
    if (si) {
        gc.lejano = true; // desde aquí acepta cualquier año hasta el máximo
        aplicarAnio(false);
        $('gcMonto').focus();
    } else {
        $('gcAnio').value = String(gc.anio); // vuelve al último año válido
        aplicarAnio(false);
        $('gcAnio').focus();
        $('gcAnio').select();
    }
}

// Lo que hará el botón: meses por generar (o completar) y meses por eliminar
function calcularCambios() {
    const act = gc.modo === 'act';
    const r = {monto: parseFloat($('gcMonto').value || '0'), generar: [], eliminar: [], vencidos: [], nNuevas: 0, nBorrar: 0, meses: [], montoOk: true};

    gc.datos.meses.forEach((mes) => {
        const pagos = act && mes.n > 0 && mes.con_pagos;
        // Bloqueado: en "Generar", un mes completo; en "Actualizar", un mes con pagos (no se puede eliminar)
        const fijo = act ? pagos : (mes.n > 0 && !mes.faltan);
        const on = !!gc.sel[mes.periodo] || fijo;

        if (gc.sel[mes.periodo] && mes.faltan) {
            r.generar.push(mes.periodo);
            r.nNuevas += mes.faltan;
            if (mes.vencimiento < gc.datos.hoy) r.vencidos.push(mes.periodo);
        }

        // Solo "Actualizar" elimina: en "Generar" un mes sin marcar simplemente no se toca
        if (act && !on && mes.n) {
            r.eliminar.push(mes.periodo);
            r.nBorrar += mes.n;
        }

        r.meses.push({...mes, on, pagos, fijo});
    });

    r.montoOk = !r.generar.length || r.monto > 0;

    // Igual que el servidor: después de guardar no puede quedar ningún mes saltado
    const resultado = new Set(gc.datos.periodos_generados.concat(r.generar));
    r.eliminar.forEach((p) => resultado.delete(p));
    r.huecos = calcularHuecos(Array.from(resultado));

    return r;
}

function pintarBoton(guardando, deshabilitado) {
    $('gcBoton').disabled = deshabilitado;
    $('gcBotonIcono').className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    $('gcBotonTexto').textContent = guardando ? 'Guardando...' : 'Aceptar';
}

function pintarVistaGenerar() {
    if (!gc) return;

    const act = gc.modo === 'act';

    // Mientras el año no sea válido (o falte confirmarlo, o esté cargando) no hay meses ni botón
    if (!gc.anioOk || gc.cargando || !gc.datos) {
        const texto = gc.cargando
            ? '<i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i> Cargando meses...'
            : `<i class="fa-solid fa-calendar-check" aria-hidden="true"></i> ${gc.preguntando ? 'Confirma el año para ver sus meses.' : 'Escribe un año válido para ver sus meses.'}`;

        $('gcVence').value = '';
        $('gcContador').textContent = '';
        $('gcMeses').innerHTML = `<div class="gc-vacio meses-grid__vacio">${texto}</div>`;
        $('gcResumen').innerHTML = '';
        $('gcPrev').innerHTML = '';
        pintarBoton(false, true);
        return;
    }

    const r = calcularCambios();
    const hoy = gc.datos.hoy.slice(0, 7);

    $('gcVence').value = gc.datos.meses.some((m) => m.con_tarifa) ? 'Según CUOTA_COLEGIATURA' : 'Último día de cada mes';

    // El CSS los ordena por columnas: Ene-Abr | May-Ago | Set-Dic
    $('gcMeses').innerHTML = r.meses.map((m) => {
        let estado;
        let clase = '';
        let titulo;

        if (m.pagos) { estado = '<i class="fa-solid fa-lock" aria-hidden="true"></i> Con pagos'; clase = 'is-gen is-bloqueado'; titulo = 'Tiene pagos registrados: sus cuotas no se pueden eliminar'; }
        else if (m.fijo) { estado = '<i class="fa-solid fa-check" aria-hidden="true"></i> Generado'; clase = 'is-gen is-bloqueado'; titulo = `Ya tiene la cuota de los ${m.n} colegiados`; }
        // Mes generado al que le faltan colegiados (se incorporaron después): en "Generar" se puede completar
        else if (m.n && !m.on && !act) { estado = `Faltan ${m.faltan}`; clase = 'is-incompleto'; titulo = `${m.faltan} colegiados aún no tienen esta cuota. Marca para completarla`; }
        else if (m.n && !m.on) { estado = 'Se eliminará'; clase = 'is-borrar'; titulo = `Vuelve a marcar para conservar sus ${m.n} cuotas`; }
        else if (m.n && m.on && m.faltan) { estado = `Se completará (${m.faltan})`; clase = 'is-nuevo'; titulo = `Genera la cuota a los ${m.faltan} colegiados que aún no la tienen`; }
        else if (m.n) { estado = 'Generado'; clase = 'is-gen'; titulo = `Desmarca para eliminar sus ${m.n} cuotas`; }
        else if (m.on) { estado = 'Se generará'; clase = 'is-nuevo'; titulo = `Vence el ${fechaLarga(m.vencimiento)}`; }
        else if (r.huecos.includes(m.periodo)) { estado = '<i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> Falta generar'; clase = 'is-hueco'; titulo = 'No se pueden saltar meses: márcalo para generarlo'; }
        else { estado = m.periodo <= hoy ? 'Sin generar' : 'Por venir'; titulo = `Marca para generar · vence el ${fechaLarga(m.vencimiento)}`; }

        return `
            <label class="mes-check ${clase}" title="${escaparHtml(titulo)}">
                <input type="checkbox" data-mes="${m.periodo}" ${m.on ? 'checked' : ''} ${m.fijo ? 'disabled' : ''}>
                <span class="mes-check__nombre">${nombreMesSolo(m.periodo)}</span>
                <span class="mes-check__estado">${estado}</span>
            </label>`;
    }).join('');

    $('gcContador').textContent = r.generar.length ? `· ${r.generar.length} por generar` : '';

    $('gcMonto').classList.toggle('is-invalid', !r.montoOk);
    $('gcMontoError').textContent = r.montoOk ? '' : 'Indica un valor mayor que cero.';

    // Resumen en cifras de lo que se va a generar
    const total = r2(r.nNuevas * (r.monto || 0));
    $('gcResumen').innerHTML = r.nNuevas
        ? `<div class="gc-resumen">
               <div><span>Meses</span><strong>${r.generar.length}</strong><small>${listaMeses(r.generar)}</small></div>
               <div><span>Colegiados</span><strong>${gc.datos.colegiados_cotizan}</strong><small>Sin honorarios ni vitalicios</small></div>
               <div><span>Cuotas</span><strong>${r.nNuevas}</strong><small>de ${fmt(r.monto || 0)} c/u</small></div>
               <div class="gc-resumen__total"><span>Total a devengar</span><strong>${fmt(total)}</strong></div>
           </div>`
        : '';

    const avisos = [];

    if (r.huecos.length && (r.nNuevas || r.nBorrar)) {
        avisos.push(r.nBorrar && !r.nNuevas
            ? `<div class="cuotas-alerta cuotas-alerta--error"><i class="fa-solid fa-ban" aria-hidden="true"></i><span><b>No se puede dejar un mes vacío entre meses con cuotas:</b> quedaría sin cuotas ${escaparHtml(nombresPeriodos(r.huecos))}. Elimina solo desde el último mes generado.</span></div>`
            : `<div class="cuotas-alerta cuotas-alerta--error"><i class="fa-solid fa-ban" aria-hidden="true"></i><span><b>No se pueden saltar meses:</b> también hay que generar ${escaparHtml(nombresPeriodos(r.huecos))}. ${r.huecos.some((p) => !p.startsWith(String(gc.anio))) ? 'Algunos son de otro año: genéralos primero.' : 'Márcalos para generarlos en orden.'}</span></div>`);
    }

    if (r.vencidos.length) {
        avisos.push(`<div class="cuotas-alerta cuotas-alerta--warning"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>${listaMeses(r.vencidos)} ${r.vencidos.length === 1 ? 'ya venció' : 'ya vencieron'}: esas cuotas nacen vencidas y cuentan para la mora y la habilitación.</span></div>`);
    }

    if (r.nBorrar) {
        avisos.push(`<div class="cuotas-alerta cuotas-alerta--error"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>Se eliminarán <b>${r.nBorrar}</b> cuotas (${listaMeses(r.eliminar)}). No tienen pagos, por eso se pueden quitar.</span></div>`);
    }

    if (!r.nNuevas && !r.nBorrar) {
        const libres = r.meses.some((m) => !m.fijo);
        avisos.push(`<div class="gc-vacio"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> ${libres ? 'Marca los meses que quieres generar.' : `Los 12 meses de ${gc.anio} ya están generados. Elige otro año.`}</div>`);
    }

    $('gcPrev').innerHTML = avisos.join('');

    // El botón se desactiva si no hay nada que hacer
    const puede = (r.nNuevas || r.nBorrar) && r.montoOk && !r.huecos.length && !gc.guardando;
    pintarBoton(gc.guardando, !puede);
}

function marcarTodos(on) {
    if (!gc || !gc.datos) return;

    if (on) {
        // "Generar": solo los que aún tienen colegiados sin cuota · "Actualizar": todos
        gc.datos.meses.forEach((m) => { if (gc.modo === 'act' || m.faltan) gc.sel[m.periodo] = true; });
    } else {
        marcarGenerados(); // nunca deja un mes generado marcado para eliminar
    }

    pintarVistaGenerar();
}

async function guardarCuotas(evento) {
    evento.preventDefault();
    if (!gc || gc.guardando) return;

    if (!gc.anioOk) {
        aplicarAnio(true);
        $('gcAnio').focus();
        return;
    }

    if (!gc.datos) return;

    const r = calcularCambios();
    if (!r.generar.length && !r.eliminar.length) return;

    if (!r.montoOk) {
        $('gcMonto').focus();
        return;
    }

    gc.guardando = true;
    $('mensajeFormularioCuotas').hidden = true;
    pintarVistaGenerar();

    try {
        const res = await api('guardar', null, {anio: gc.anio, monto: r2(r.monto), generar: r.generar, eliminar: r.eliminar});
        const anio = gc.anio;

        gc = null;
        mostrarVista('periodos');

        const partes = [];
        if (res.creadas) partes.push(`${res.creadas} cuotas generadas por ${fmt(res.monto)}`);
        if (res.eliminadas) partes.push(`${res.eliminadas} cuotas eliminadas`);

        invalidarCache();
        anioPagina = anio;
        await cargar(true);

        await avisarExito(
            'Cambios guardados',
            partes.length ? `${partes.join(' · ')}.` : 'No había cuotas por generar: ya estaban todas.'
        );
    } catch (error) {
        console.error('Error al guardar las cuotas:', error);

        if (gc) {
            gc.guardando = false;
            $('mensajeFormularioCuotas').textContent = error.message;
            $('mensajeFormularioCuotas').hidden = false;
            pintarVistaGenerar();
        }
    }
}

/*
|--------------------------------------------------------------------------
| Eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    $('selectAnioCuotas').addEventListener('change', (evento) => {
        const anio = Number(evento.target.value);
        if (!anio || anio === anioPagina) return;
        anioPagina = anio;
        cargar(false);
    });

    $('buscarPeriodo').addEventListener('input', filtrar);
    $('filtrarEstadoPeriodo').addEventListener('change', filtrar);

    $('btnLimpiarFiltrosPeriodo').addEventListener('click', () => {
        $('buscarPeriodo').value = '';
        $('filtrarEstadoPeriodo').value = '';
        window.CustomSelect?.refrescar();
        filtrar();
    });

    $('lineaAnual').addEventListener('click', (evento) => {
        const detalle = evento.target.closest('[data-mes-detalle]');
        if (detalle) {
            verDetalle(detalle.dataset.mesDetalle);
            return;
        }

        const generar = evento.target.closest('[data-mes-generar]');
        if (generar && datos) abrirCuotas(datos.anio, generar.dataset.mesGenerar, 'nuevo');
    });

    $('tablaPeriodosBody').addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-action]');
        if (!boton || boton.disabled || !datos) return;

        const periodo = boton.dataset.periodo;
        const mes = datos.meses.find((m) => m.periodo === periodo);

        if (boton.dataset.action === 'editar') abrirCuotas(datos.anio, periodo, mes && mes.n ? 'act' : 'nuevo');
        if (boton.dataset.action === 'detalle') verDetalle(periodo);
        if (boton.dataset.action === 'eliminar') confirmarEliminar(periodo);
    });

    $('alertaHuecos').addEventListener('click', (evento) => {
        const boton = evento.target.closest('#btnCompletarHuecos');
        if (!boton || !datos) return;

        const anio = Number(boton.dataset.anio);
        // Preselecciona los meses saltados de ese año (los de años anteriores se completan primero)
        abrirCuotas(anio, datos.huecos.filter((p) => p.startsWith(`${anio}-`)), 'nuevo');
    });

    $('btnGenerarCuotas')?.addEventListener('click', () => abrirCuotas(datos ? datos.anio : anioPagina));

    $('btnVolverDesdeDetalle').addEventListener('click', volverAPeriodos);
    $('btnVolverDesdeGenerar')?.addEventListener('click', volverAPeriodos);
    $('btnCancelarCuotas')?.addEventListener('click', volverAPeriodos);

    $('btnActualizarDesdeDetalle')?.addEventListener('click', () => {
        if (periodoDetalle) abrirCuotas(Number(periodoDetalle.slice(0, 4)), periodoDetalle, 'act');
    });

    const form = $('formCuotas');
    if (!form) return;

    form.addEventListener('submit', guardarCuotas);
    $('gcMonto').addEventListener('input', pintarVistaGenerar);
    $('gcMarcarTodos').addEventListener('click', () => marcarTodos(true));
    $('gcDesmarcar').addEventListener('click', () => marcarTodos(false));

    $('gcMeses').addEventListener('change', (evento) => {
        const check = evento.target.closest('[data-mes]');
        if (!check || !gc) return;
        gc.sel[check.dataset.mes] = check.checked;
        pintarVistaGenerar();
    });

    const inputAnio = $('gcAnio');

    inputAnio.addEventListener('input', () => {
        const limpio = inputAnio.value.replace(/\D/g, '').slice(0, 4); // fuera letras, espacios y símbolos
        if (limpio !== inputAnio.value) inputAnio.value = limpio;
        aplicarAnio(false);
    });

    inputAnio.addEventListener('blur', () => aplicarAnio(true));

    inputAnio.addEventListener('keydown', (evento) => {
        if (!gc || !datos) return;

        if (evento.key === 'ArrowUp' || evento.key === 'ArrowDown') {
            evento.preventDefault();
            const lim = datos.limites;
            const base = /^[1-9]\d{3}$/.test(inputAnio.value) ? Number(inputAnio.value) : gc.anio;
            inputAnio.value = String(Math.min(lim.max, Math.max(lim.min, base + (evento.key === 'ArrowUp' ? 1 : -1))));
            aplicarAnio(false);
        } else if (evento.key === 'Enter') {
            evento.preventDefault();
            aplicarAnio(true);
            if (gc.anioOk) $('gcMonto').focus();
        }
    });
}

configurarEventos();
cargar(false);
})();
