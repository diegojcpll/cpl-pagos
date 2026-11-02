/*
|--------------------------------------------------------------------------
| Cuotas extraordinarias (Pagos > Colegiado)
|--------------------------------------------------------------------------
| Endpoints bajo /portal-intranet/cuotas_extraordinarias:
| GET listar · GET detalle · POST crear · POST editar · POST eliminar
*/

'use strict';

// Envuelto en una función propia: el sistema navega sin recargar y vuelve a ejecutar el script de cada pantalla.
(function () {

const BASE = (window.cuotaRutas && window.cuotaRutas.base) || '';
const PERMISOS = window.cuotaPermisos || {};
const $ = (id) => document.getElementById(id);

let cotizan = 0;
let cuotas = [];
let elementoConFoco = null;
let idEliminar = null;

function texto(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, (c) => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
}

function monto(valor) {
    return Number(valor || 0).toLocaleString('es-PE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

function fecha(valor) {
    const t = valor ? new Date(`${String(valor).slice(0, 10)}T00:00:00`) : null;

    return t && !Number.isNaN(t.getTime()) ? t.toLocaleDateString('es-PE') : '-';
}

async function pedir(accion, cuerpo = null) {
    const opciones = cuerpo === null
        ? {headers: {Accept: 'application/json'}, credentials: 'same-origin'}
        : {
            method: 'POST',
            headers: {Accept: 'application/json', 'Content-Type': 'application/json'},
            credentials: 'same-origin',
            body: JSON.stringify(cuerpo)
        };

    const respuesta = await fetch(`${BASE}/${accion}`, opciones);
    const resultado = await respuesta.json().catch(() => ({ok: false, msg: 'La respuesta del servidor no es válida.'}));

    if (!respuesta.ok || !resultado.ok) throw new Error(resultado.msg || 'No se pudo completar la acción.');

    return resultado;
}

function abrir(modal) {
    elementoConFoco = document.activeElement;
    $(modal).hidden = false;
    document.body.classList.add('maintenance-modal-open');
}

function cerrar(modal) {
    if (!$(modal) || $(modal).hidden) return;
    $(modal).hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    elementoConFoco?.focus?.();
}

/*
|--------------------------------------------------------------------------
| Tabla
|--------------------------------------------------------------------------
*/

// Mismo estilo de acciones que los demás mantenimientos: editar, activar/desactivar y eliminar (en rojo)
function acciones(c) {
    // Con pagos ya no se puede eliminar (ni cambiar el monto): hay que extornar primero
    const conPagos = Number(c.recaudado) > 0;
    const nombre = texto(c.nombre);
    let html = `
        <button type="button" class="row-actions-button" data-accion="ver" data-id="${c.id}" title="Ver detalle" aria-label="Ver el detalle de ${nombre}">
            <i class="fa-regular fa-eye" aria-hidden="true"></i>
        </button>`;

    if (PERMISOS.editar) {
        const estado = c.activa ? 'Desactivar' : 'Activar';
        html += `
        <button type="button" class="row-actions-button" data-accion="editar" data-id="${c.id}" title="Editar" aria-label="Editar ${nombre}">
            <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
        </button>
        <button type="button" class="row-actions-button ${c.activa ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}" data-accion="estado" data-id="${c.id}" title="${estado}" aria-label="${estado} ${nombre}">
            <i class="fa-solid ${c.activa ? 'fa-ban' : 'fa-check'}" aria-hidden="true"></i>
        </button>`;
    }
    if (PERMISOS.eliminar) {
        html += `
        <button type="button" class="row-actions-button row-actions-button--danger" data-accion="eliminar" data-id="${c.id}" ${conPagos ? 'disabled' : ''} title="${conPagos ? 'No se puede eliminar: ya tiene pagos' : 'Eliminar'}" aria-label="Eliminar ${nombre}">
            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
        </button>`;
    }

    return `<div class="row-actions row-actions--inline">${html}</div>`;
}

async function cambiarEstado(cuota) {
    const desactivar = cuota.activa;
    const ok = typeof window.cplConfirmar === 'function'
        ? await window.cplConfirmar(desactivar
            ? {
                titulo: 'Desactivar cuota',
                mensaje: `Se suspenderá el cobro de «${cuota.nombre}»: sus deudas pendientes sin pagos dejarán de cobrarse. Lo ya pagado se respeta.`,
                textoAceptar: 'Desactivar',
                icono: 'fa-ban',
                variante: 'peligro'
            }
            : {
                titulo: 'Activar cuota',
                mensaje: `Se volverá a cobrar «${cuota.nombre}»: se generará la deuda a los colegiados que cotizan y no la tienen.`,
                textoAceptar: 'Activar',
                icono: 'fa-check'
            })
        : window.confirm(desactivar ? '¿Desactivar la cuota?' : '¿Activar la cuota?');

    if (!ok) return;

    try {
        const resultado = await pedir('estado', {id: cuota.id});
        if (typeof window.cplToast === 'function') window.cplToast(resultado.msg, 4500);
        await cargar();
    } catch (error) {
        if (typeof window.cplAvisar === 'function') {
            await window.cplAvisar({titulo: 'No se pudo cambiar el estado', mensaje: error.message, icono: 'fa-triangle-exclamation', variante: 'peligro'});
        }
    }
}

async function cargar() {
    try {
        const resultado = await pedir('listar');
        cuotas = resultado.data || [];
        cotizan = Number(resultado.cotizan || 0);

        $('totalCuotas').textContent = cuotas.length === 1 ? 'Se encontró 1 cuota.' : `Se encontraron ${cuotas.length} cuotas.`;
        $('tablaCuotasBody').innerHTML = cuotas.length === 0
            ? '<tr><td colspan="9" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>Aún no se generó ninguna cuota extraordinaria.</span></td></tr>'
            : cuotas.map((c) => `
                <tr>
                    <td class="category-name">${texto(c.nombre)}</td>
                    <td>${monto(c.monto)}</td>
                    <td>${fecha(c.vencimiento)}</td>
                    <td>${texto(c.acta)} <small>(${fecha(c.fechaActa)})</small></td>
                    <td>${c.generadas}</td>
                    <td>${c.pendientes}</td>
                    <td>${monto(c.recaudado)}</td>
                    <td><span class="status-badge ${c.activa ? 'status-badge--active' : 'status-badge--inactive'}">${c.activa ? 'Activa' : 'Inactiva'}</span></td>
                    <td class="column-actions">${acciones(c)}</td>
                </tr>`).join('');
    } catch (error) {
        $('tablaCuotasBody').innerHTML = `<tr><td colspan="9" class="maintenance-table-empty"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>${texto(error.message)}</span></td></tr>`;
    }
}

/*
|--------------------------------------------------------------------------
| Ver detalle
|--------------------------------------------------------------------------
*/

async function verDetalle(id) {
    $('tituloDetalleCuota').textContent = 'Detalle de la cuota';
    $('subtituloDetalleCuota').textContent = 'Consultando...';
    $('datosDetalleCuota').innerHTML = '';
    $('tablaDetalleCuotaBody').innerHTML = '<tr><td colspan="5" class="maintenance-table-empty"><i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i><span>Cargando colegiados...</span></td></tr>';
    abrir('modalDetalleCuota');

    try {
        const d = (await pedir(`detalle?id=${encodeURIComponent(id)}`)).data;
        const pagadas = d.colegiados.filter((c) => c.estado === 'Pagada').length;

        $('tituloDetalleCuota').textContent = d.nombre;
        $('subtituloDetalleCuota').textContent = `${d.colegiados.length} colegiados · ${pagadas} pagaron · ${d.colegiados.length - pagadas} deben`;
        $('datosDetalleCuota').innerHTML = [
            ['Monto por colegiado', `S/ ${monto(d.monto)}`],
            ['Vencimiento', fecha(d.vencimiento)],
            ['Acuerdo de la Asamblea', `${texto(d.acta)} (${fecha(d.fechaActa)})`],
            ['Generada por', `${texto(d.usuario || '-')} · ${fecha(d.fecha)}`],
        ].map(([etiqueta, valor]) => `<div><small class="maintenance-form__help">${etiqueta}</small><div><strong>${valor}</strong></div></div>`).join('');
        $('tablaDetalleCuotaBody').innerHTML = d.colegiados.length === 0
            ? '<tr><td colspan="5" class="maintenance-table-empty"><span>Esta cuota no tiene deudas.</span></td></tr>'
            : d.colegiados.map((c) => {
                const estilo = c.estado === 'Pagada' ? 'status-badge--active' : (c.estado === 'Pago parcial' ? 'status-badge--info' : 'status-badge--inactive');
                return `
                    <tr>
                        <td class="category-name">${texto(c.persona)}</td>
                        <td>${texto(c.colegiatura || '-')}</td>
                        <td>${monto(c.monto)}</td>
                        <td>${monto(c.saldo)}</td>
                        <td><span class="status-badge ${estilo}">${texto(c.estado)}</span></td>
                    </tr>`;
            }).join('');
    } catch (error) {
        $('subtituloDetalleCuota').textContent = error.message;
        $('tablaDetalleCuotaBody').innerHTML = '';
    }
}

/*
|--------------------------------------------------------------------------
| Nueva / Editar (mismo formulario)
|--------------------------------------------------------------------------
*/

function actualizarResumen() {
    if ($('cuotaId').value !== '') {
        $('resumenCuota').textContent = 'Los cambios se aplican también a las deudas ya generadas de esta cuota.';
        return;
    }

    const m = Number($('cuotaMonto').value || 0);
    $('resumenCuota').textContent = `Se generará una deuda por cada uno de los ${cotizan} colegiados que cotizan${m > 0 ? `: S/ ${monto(m * cotizan)} en total` : ''}.`;
}

function abrirModal(cuota = null) {
    $('formCuota').reset();
    $('mensajeFormularioCuota').hidden = true;
    $('cuotaId').value = cuota ? cuota.id : '';
    $('tituloModalCuota').textContent = cuota ? 'Editar cuota extraordinaria' : 'Nueva cuota extraordinaria';
    $('descripcionModalCuota').textContent = cuota
        ? 'Corrige los datos de la cuota según el acuerdo de la Asamblea.'
        : 'Se generará una deuda por cada colegiado que cotiza.';

    // Si alguien ya pagó, el monto queda fijo (todos deben pagar lo mismo por la misma cuota)
    const montoFijo = Boolean(cuota) && Number(cuota.recaudado) > 0;
    $('cuotaMonto').readOnly = montoFijo;
    $('ayudaCuotaMonto').hidden = !montoFijo;

    if (cuota) {
        $('cuotaNombre').value = cuota.nombre;
        $('cuotaMonto').value = Number(cuota.monto).toFixed(2);
        $('cuotaVencimiento').value = String(cuota.vencimiento).slice(0, 10);
        $('cuotaActa').value = cuota.acta;
        $('cuotaFechaActa').value = String(cuota.fechaActa).slice(0, 10);
    }

    actualizarResumen();
    abrir('modalCuota');
    window.setTimeout(() => $('cuotaNombre').focus(), 0);
}

async function guardar(evento) {
    evento.preventDefault();

    const id = $('cuotaId').value;
    const editando = id !== '';

    const ok = typeof window.cplConfirmar === 'function'
        ? await window.cplConfirmar(editando
            ? {
                titulo: 'Guardar cambios',
                mensaje: `Se actualizará la cuota «${$('cuotaNombre').value.trim()}» y sus deudas ya generadas. ¿Continuar?`,
                textoAceptar: 'Guardar'
            }
            : {
                titulo: 'Generar cuota extraordinaria',
                mensaje: `Se creará una deuda de S/ ${monto($('cuotaMonto').value)} para cada uno de los ${cotizan} colegiados que cotizan, según el acuerdo ${$('cuotaActa').value.trim() || '(sin acta)'} de la Asamblea. ¿Continuar?`,
                textoAceptar: 'Generar',
                variante: 'peligro'
            })
        : window.confirm(editando ? '¿Guardar los cambios?' : '¿Generar la cuota extraordinaria para todos los colegiados?');

    if (!ok) return;

    const boton = $('btnGuardarCuota');
    boton.disabled = true;

    try {
        const datos = {
            nombre: $('cuotaNombre').value,
            monto: $('cuotaMonto').value,
            vencimiento: $('cuotaVencimiento').value,
            acta: $('cuotaActa').value,
            fechaActa: $('cuotaFechaActa').value
        };
        const resultado = editando ? await pedir('editar', {id: Number(id), ...datos}) : await pedir('crear', datos);

        cerrar('modalCuota');
        if (typeof window.cplToast === 'function') window.cplToast(resultado.msg, 4500);
        await cargar();
    } catch (error) {
        $('mensajeFormularioCuota').textContent = error.message;
        $('mensajeFormularioCuota').hidden = false;
    } finally {
        boton.disabled = false;
    }
}

/*
|--------------------------------------------------------------------------
| Eliminar (con motivo)
|--------------------------------------------------------------------------
*/

function abrirEliminar(cuota) {
    idEliminar = cuota.id;
    $('subtituloEliminarCuota').textContent = `Se borrarán la cuota «${cuota.nombre}» y sus ${cuota.generadas} deudas. No se puede deshacer.`;
    $('motivoEliminarCuota').value = '';
    $('mensajeEliminarCuota').hidden = true;
    abrir('modalEliminarCuota');
    window.setTimeout(() => $('motivoEliminarCuota').focus(), 0);
}

async function confirmarEliminar(evento) {
    evento.preventDefault();

    const motivo = $('motivoEliminarCuota').value.trim();
    if (motivo.length < 5) {
        $('mensajeEliminarCuota').textContent = 'Escribe el motivo de la eliminación.';
        $('mensajeEliminarCuota').hidden = false;
        return;
    }

    const boton = $('btnConfirmarEliminarCuota');
    boton.disabled = true;

    try {
        const resultado = await pedir('eliminar', {id: idEliminar, motivo});
        cerrar('modalEliminarCuota');
        if (typeof window.cplToast === 'function') window.cplToast(resultado.msg, 4500);
        await cargar();
    } catch (error) {
        $('mensajeEliminarCuota').textContent = error.message;
        $('mensajeEliminarCuota').hidden = false;
    } finally {
        boton.disabled = false;
    }
}

/*
|--------------------------------------------------------------------------
| Eventos
|--------------------------------------------------------------------------
*/

document.addEventListener('click', (e) => {
    const accion = e.target.closest('[data-accion]');
    if (accion && !accion.disabled) {
        const cuota = cuotas.find((c) => c.id === Number(accion.dataset.id));
        if (cuota && accion.dataset.accion === 'ver') verDetalle(cuota.id);
        if (cuota && accion.dataset.accion === 'editar') abrirModal(cuota);
        if (cuota && accion.dataset.accion === 'estado') cambiarEstado(cuota);
        if (cuota && accion.dataset.accion === 'eliminar') abrirEliminar(cuota);
        return;
    }

    if (e.target.closest('[data-close-modal="cuota"]')) cerrar('modalCuota');
    if (e.target.closest('[data-close-modal="detalle"]')) cerrar('modalDetalleCuota');
    if (e.target.closest('[data-close-modal="eliminar"]')) cerrar('modalEliminarCuota');
});

document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    cerrar('modalCuota');
    cerrar('modalDetalleCuota');
    cerrar('modalEliminarCuota');
});

$('btnNuevaCuota')?.addEventListener('click', () => abrirModal(null));
$('btnCerrarModalCuota').addEventListener('click', () => cerrar('modalCuota'));
$('btnCancelarCuota').addEventListener('click', () => cerrar('modalCuota'));
$('cuotaMonto').addEventListener('input', actualizarResumen);
$('formCuota').addEventListener('submit', guardar);
$('formEliminarCuota').addEventListener('submit', confirmarEliminar);

cargar();

})();
