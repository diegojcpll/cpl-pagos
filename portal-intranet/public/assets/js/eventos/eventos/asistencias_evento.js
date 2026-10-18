/*
|--------------------------------------------------------------------------
| Asistencias de cursos y eventos
|--------------------------------------------------------------------------
| Marcar la asistencia de los inscritos y emitir sus certificados (Estatuto Art. 43.b).
| Endpoints (router del portal-intranet) bajo /portal-intranet/asistencias_evento:
|   GET cursos · GET listar?ce_id · GET certificado?ins_id (PDF)
|   POST marcar · marcar_todos · emitir · emitir_todos
*/

'use strict';

// Envuelto en una función propia: el sistema navega sin recargar y vuelve a ejecutar el script de cada pantalla,
// y las variables sueltas (const) darían «ya existe» en la segunda visita.
(function () {

const BASE = (window.asistenciaRutas && window.asistenciaRutas.base) || '';
const PERMISOS = window.asistenciaEventoPermissions || {};

const $ = (id) => document.getElementById(id);

// Paginación compartida (5/10/15 por página, arriba y abajo). Las acciones «a todos» actúan sobre el curso completo, no solo la página.
const paginacion = window.MaintenancePagination.crear({
    barraSuperiorId: 'paginacionAsistenciaSuperior',
    barraInferiorId: 'paginacionAsistenciaInferior',
    tamanoSuperiorId: 'registrosPorPaginaAsistencia',
    tamanoInferiorId: 'registrosPorPaginaAsistenciaInferior',
    resumenId: 'resumenAsistencia',
    singular: 'inscrito',
    plural: 'inscritos',
    alRenderizar: pintarFilas
});

let cursoId = 0;
let datos = null;
let temporizadorAviso = null;

function texto(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, (c) => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
}

async function pedir(accion, cuerpo = null, consulta = '') {
    const opciones = cuerpo === null
        ? {headers: {Accept: 'application/json'}, credentials: 'same-origin'}
        : {
            method: 'POST',
            headers: {Accept: 'application/json', 'Content-Type': 'application/json'},
            credentials: 'same-origin',
            body: JSON.stringify(cuerpo)
        };

    const respuesta = await fetch(`${BASE}/${accion}${consulta}`, opciones);
    const resultado = await respuesta.json().catch(() => ({ok: false, msg: 'La respuesta del servidor no es válida.'}));

    if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'No se pudo completar la acción.');

    return resultado;
}

/** Aviso en la página: resultado de una acción. */
function avisar(mensaje, correcto = true) {
    const aviso = $('avisoAsistencia');

    window.clearTimeout(temporizadorAviso);
    aviso.textContent = mensaje;
    aviso.classList.toggle('asistencia-aviso--exito', correcto);
    aviso.hidden = false;
    temporizadorAviso = window.setTimeout(() => { aviso.hidden = true; }, correcto ? 6000 : 12000);
}

function formatearMonto(valor) {
    return Number(valor || 0).toLocaleString('es-PE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

function fechaCorta(valor) {
    const t = valor ? new Date(String(valor).replace(' ', 'T')) : null;

    return t && !Number.isNaN(t.getTime()) ? t.toLocaleDateString('es-PE') : '';
}

/*
|--------------------------------------------------------------------------
| Selector de cursos y eventos
|--------------------------------------------------------------------------
*/

async function cargarCursos() {
    const select = $('selectCursoAsistencia');

    try {
        const resultado = await pedir('cursos');
        const cursos = resultado.data || [];

        select.innerHTML = '';
        if (cursos.length === 0) {
            select.add(new Option('No hay cursos o eventos con inscritos', ''));
            return;
        }

        select.add(new Option('— Selecciona un curso o evento —', ''));
        cursos.forEach((c) => {
            const fecha = fechaCorta(c.inicio);
            select.add(new Option(`${c.nombre}${fecha ? ` (${fecha})` : ''} · ${c.asistieron}/${c.inscritos} asistieron · ${c.certificados} cert.`, String(c.id)));
        });

        const previa = Number(window.asistenciaEventoPreset || 0);
        const elegida = cursoId || previa;

        if (elegida && cursos.some((c) => Number(c.id) === elegida)) {
            select.value = String(elegida);
            // Si ya se estaba viendo este curso (refresco tras una acción) se conserva la página; la primera vez, empieza en la 1.
            await cambiarCurso(elegida, cursoId === elegida);
        }
    } catch (error) {
        select.innerHTML = '';
        select.add(new Option('No se pudieron cargar los cursos y eventos', ''));
        avisar(error.message, false);
    }

}

async function cambiarCurso(id, conservarPagina = false) {
    cursoId = Number(id) || 0;
    datos = null;

    if (!cursoId) {
        pintar();
        return;
    }

    try {
        const resultado = await pedir('listar', null, `?ce_id=${cursoId}`);
        datos = resultado;
    } catch (error) {
        avisar(error.message, false);
    }

    pintar(!conservarPagina);
}

/*
|--------------------------------------------------------------------------
| Tabla
|--------------------------------------------------------------------------
*/

function pintar(reiniciarPagina = true) {
    const hay = Boolean(datos);
    const inscritos = hay ? datos.inscritos : [];
    const resumen = hay ? datos.resumen : {inscritos: 0, asistieron: 0, certificados: 0};

    $('resumenInscritos').textContent = resumen.inscritos;
    $('resumenAsistieron').textContent = resumen.asistieron;
    $('resumenCertificados').textContent = resumen.certificados;

    const sinCertificado = inscritos.filter((i) => !i.certificado);
    const pendientesDeEmitir = sinCertificado.filter((i) => i.asistio).length;

    $('btnMarcarTodos') && ($('btnMarcarTodos').disabled = sinCertificado.filter((i) => !i.asistio).length === 0);
    $('btnQuitarTodos') && ($('btnQuitarTodos').disabled = sinCertificado.filter((i) => i.asistio).length === 0);
    $('btnEmitirTodos') && ($('btnEmitirTodos').disabled = pendientesDeEmitir === 0);

    if (!hay) {
        $('tituloTablaAsistencia').textContent = 'Asistencia del curso o evento';
        $('totalAsistencia').textContent = 'Selecciona un curso o evento...';
        paginacion.mostrar([], 0, true);
        $('resumenAsistencia').textContent = 'Selecciona un curso o evento...';
        return;
    }

    const curso = datos.curso;
    $('tituloTablaAsistencia').textContent = `Asistencia · ${curso.nombre}`;
    $('totalAsistencia').textContent = curso.terminado
        ? `${resumen.asistieron} de ${resumen.inscritos} asistieron · ${resumen.certificados} certificado(s). El curso o evento ya terminó: se pueden emitir certificados.`
        : `${resumen.asistieron} de ${resumen.inscritos} asistieron. El curso o evento aún no termina (${fechaCorta(curso.fin || curso.inicio)}): los certificados se emiten al finalizar.`;
    paginacion.mostrar(inscritos, inscritos.length, reiniciarPagina);
}

/** Dibuja las filas de la página actual (lo llama el componente de paginación). */
function pintarFilas(registros) {
    const cuerpo = $('tablaAsistenciaBody');

    if (registros.length === 0) {
        cuerpo.innerHTML = `
            <tr><td colspan="8" class="maintenance-table-empty">
                <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                <span>${datos ? 'Este curso o evento no tiene inscritos.' : 'Selecciona un curso o evento para ver a sus inscritos.'}</span>
            </td></tr>`;
        return;
    }

    cuerpo.innerHTML = registros.map(filaHtml).join('');
}

function filaHtml(i) {
    const clasePago = i.pago === 'Pendiente' ? 'status-badge--inactive' : (i.pago === 'Pagado' ? 'status-badge--active' : 'status-badge--neutral');

    const botonAsistencia = PERMISOS.canMark && !i.certificado
        ? `<button type="button" class="row-actions-button" data-accion="marcar" data-id="${i.id}" data-asistio="${i.asistio ? '0' : '1'}"
                title="${i.asistio ? 'Quitar asistencia' : 'Marcar que asistió'}" aria-label="${i.asistio ? 'Quitar asistencia de' : 'Marcar asistencia de'} ${texto(i.persona)}">
                <i class="fa-solid ${i.asistio ? 'fa-user-xmark' : 'fa-user-check'}" aria-hidden="true"></i></button>`
        : '';

    const botonCertificado = i.certificado
        ? `<button type="button" class="row-actions-button" data-accion="descargar" data-id="${i.id}" title="Descargar certificado ${texto(i.certificado)}" aria-label="Descargar certificado de ${texto(i.persona)}">
                <i class="fa-solid fa-file-arrow-down" aria-hidden="true"></i></button>`
        : (PERMISOS.canCertify && i.asistio
            ? `<button type="button" class="row-actions-button" data-accion="emitir" data-id="${i.id}" title="Emitir certificado" aria-label="Emitir certificado de ${texto(i.persona)}">
                <i class="fa-solid fa-award" aria-hidden="true"></i></button>`
            : '');

    return `
        <tr>
            <td>${i.id}</td>
            <td class="category-name">${texto(i.persona) || '-'}</td>
            <td>${texto(i.documento) || '-'}</td>
            <td class="column-money">${Number(i.costo) > 0 ? `S/ ${formatearMonto(i.costo)}` : 'Gratis'}</td>
            <td><span class="status-badge ${clasePago}">${texto(i.pago)}</span></td>
            <td><span class="status-badge ${i.asistio ? 'status-badge--active' : 'status-badge--neutral'}">${i.asistio ? 'Sí' : 'No'}</span></td>
            <td>${i.certificado ? texto(i.certificado) : '-'}</td>
            <td class="column-actions"><div class="row-actions row-actions--inline">${botonAsistencia}${botonCertificado}</div></td>
        </tr>`;
}

/*
|--------------------------------------------------------------------------
| Acciones
|--------------------------------------------------------------------------
*/

async function ejecutar(accion, cuerpo, recargarCursos = false) {
    try {
        const resultado = await pedir(accion, cuerpo);

        // Sin aviso verde: la fila o la tarjeta ya muestran el resultado. Solo el resumen de la emisión en bloque, si omitió
        // a alguien, se explica en un cuadro (no desplaza la página).
        if (Number(resultado.omitidos) > 0 && typeof window.cplAvisar === 'function') {
            await window.cplAvisar({titulo: 'Certificados', mensaje: resultado.msg, icono: 'fa-award'});
        }

        await cambiarCurso(cursoId, true);
        if (recargarCursos) await cargarCursos();
    } catch (error) {
        avisar(error.message, false);
    }
}

function confirmar(opciones) {
    return typeof window.cplConfirmar === 'function'
        ? window.cplConfirmar(opciones)
        : Promise.resolve(window.confirm(opciones.mensaje || opciones.titulo));
}

async function marcarTodos(asistio) {
    if (!cursoId) return;

    const ok = await confirmar({
        titulo: asistio ? 'Marcar a todos' : 'Quitar a todos',
        mensaje: asistio
            ? 'Se marcará que asistieron todos los inscritos que aún no tienen certificado. ¿Continuar?'
            : 'Se quitará la asistencia a todos los inscritos que aún no tienen certificado. ¿Continuar?',
        textoAceptar: 'Continuar'
    });

    if (ok) await ejecutar('marcar_todos', {ce_id: cursoId, asistio}, true);
}

async function emitirTodos() {
    if (!cursoId) return;

    const ok = await confirmar({
        titulo: 'Emitir certificados',
        mensaje: 'Se emitirá el certificado de todos los inscritos con asistencia marcada que cumplan las reglas (curso terminado y pago al día). Un certificado emitido no se puede deshacer. ¿Continuar?',
        textoAceptar: 'Emitir'
    });

    if (ok) await ejecutar('emitir_todos', {ce_id: cursoId}, true);
}

document.addEventListener('click', (e) => {
    const boton = e.target.closest('[data-accion]');
    if (!boton) return;

    const id = Number(boton.dataset.id);

    if (boton.dataset.accion === 'marcar') {
        ejecutar('marcar', {ins_id: id, asistio: boton.dataset.asistio === '1'}, true);
    } else if (boton.dataset.accion === 'emitir') {
        ejecutar('emitir', {ins_id: id}, true);
    } else if (boton.dataset.accion === 'descargar') {
        window.location.href = `${BASE}/certificado?ins_id=${id}`;
    }
});

$('selectCursoAsistencia').addEventListener('change', (e) => cambiarCurso(e.target.value));
$('btnMarcarTodos')?.addEventListener('click', () => marcarTodos(true));
$('btnQuitarTodos')?.addEventListener('click', () => marcarTodos(false));
$('btnEmitirTodos')?.addEventListener('click', emitirTodos);

pintar();
cargarCursos();

})();
