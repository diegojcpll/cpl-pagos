'use strict';

/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/asistencias_asamblea.php`;

let listadoConvocatorias = [];
let convocatoriaActual = null;
let listadoColegiados = [];

/*
 * Contador de secuencia: evita que una respuesta que llega tarde (tras
 * cambiar de convocatoria antes de que resuelva la petición anterior)
 * sobrescriba la vista con datos de otra convocatoria.
 */
let solicitudAsistenciaActual = 0;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const vistaConvocatorias = document.getElementById('vistaConvocatorias');
const vistaAsistencia = document.getElementById('vistaAsistencia');

const tablaConvocatoriasBody = document.getElementById('tablaConvocatoriasBody');
const totalConvocatorias = document.getElementById('totalConvocatorias');

const tituloConvocatoriaSeleccionada = document.getElementById('tituloConvocatoriaSeleccionada');
const subtituloConvocatoriaSeleccionada = document.getElementById('subtituloConvocatoriaSeleccionada');
const mensajeAsistencia = document.getElementById('mensajeAsistencia');
const gridQuorum = document.getElementById('gridQuorum');
const resumenQuorum = document.getElementById('resumenQuorum');
const totalPadron = document.getElementById('totalPadron');
const tablaAsistenciaBody = document.getElementById('tablaAsistenciaBody');

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarAsistencias();

async function iniciarAsistencias() {
    configurarEventos();
    await cargarConvocatorias();

    if (window.convIdInicial > 0) {
        await verAsistenciaDeConvocatoria(window.convIdInicial);
    }
}

function configurarEventos() {
    document.addEventListener('click', (evento) => {
        const elementoAccion = evento.target.closest('[data-action-conv]');

        if (elementoAccion && elementoAccion.dataset.actionConv === 'ver') {
            verAsistenciaDeConvocatoria(Number(elementoAccion.dataset.convId));
        }
    });

    document.getElementById('btnVolverConvocatorias')?.addEventListener('click', volverAConvocatorias);

    document.addEventListener('change', (evento) => {
        const checkbox = evento.target.closest('[data-col-checkbox]');

        if (checkbox) {
            marcarAsistencia(Number(checkbox.dataset.colId), checkbox.checked, checkbox);
        }
    });
}

function normalizarTexto(valor) {
    return String(valor ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(DIACRITICOS, '')
        .trim();
}

const DIACRITICOS = /[\u0300-\u036f]/g;

/*
|--------------------------------------------------------------------------
| Vista 1: convocatorias
|--------------------------------------------------------------------------
*/

async function cargarConvocatorias() {
    mostrarEstadoCargaConvocatorias();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar_convocatorias`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar las convocatorias.');
        }

        listadoConvocatorias = Array.isArray(resultado.data) ? resultado.data : [];
        renderizarConvocatorias();
    } catch (error) {
        console.error('Error al cargar convocatorias:', error);
        mostrarEstadoErrorConvocatorias(error.message || 'No se pudieron cargar las convocatorias.');
    }
}

function renderizarConvocatorias() {
    if (totalConvocatorias) {
        totalConvocatorias.textContent = listadoConvocatorias.length === 1
            ? 'Se encontró 1 convocatoria.'
            : `Se encontraron ${listadoConvocatorias.length} convocatorias.`;
    }

    if (!tablaConvocatoriasBody) {
        return;
    }

    if (listadoConvocatorias.length === 0) {
        tablaConvocatoriasBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No hay convocatorias registradas.</span>
                </td>
            </tr>
        `;

        return;
    }

    tablaConvocatoriasBody.innerHTML = listadoConvocatorias
        .map((item) => {
            const claseEstado = item.conv_estado === 'Programada'
                ? 'status-badge--active'
                : (item.conv_estado === 'Cancelada' ? 'status-badge--inactive' : '');

            return `
                <tr>
                    <td>${escaparHtml(item.conv_tipo)}</td>
                    <td>${escaparHtml(item.conv_fecha)}</td>
                    <td>${escaparHtml(item.conv_hora)}</td>
                    <td class="category-name">${escaparHtml(item.conv_lugar)}</td>
                    <td><span class="status-badge ${claseEstado}">${escaparHtml(item.conv_estado)}</span></td>
                    <td class="column-actions">
                        <button type="button" class="row-actions-button" data-action-conv="ver" data-conv-id="${item.conv_id}" title="Ver asistencia" aria-label="Ver asistencia">
                            <i class="fa-solid fa-clipboard-check" aria-hidden="true"></i>
                            <span>${item.asistentes}</span>
                        </button>
                    </td>
                </tr>
            `;
        })
        .join('');
}

function mostrarEstadoCargaConvocatorias() {
    if (tablaConvocatoriasBody) {
        tablaConvocatoriasBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando convocatorias...</span>
                </td>
            </tr>
        `;
    }

    if (totalConvocatorias) {
        totalConvocatorias.textContent = 'Consultando convocatorias...';
    }
}

function mostrarEstadoErrorConvocatorias(mensaje) {
    if (tablaConvocatoriasBody) {
        tablaConvocatoriasBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }
}

/*
|--------------------------------------------------------------------------
| Cambiar entre las dos vistas
|--------------------------------------------------------------------------
*/

async function verAsistenciaDeConvocatoria(convId) {
    vistaConvocatorias.hidden = true;
    vistaAsistencia.hidden = false;

    await cargarAsistencia(convId);
}

function volverAConvocatorias() {
    convocatoriaActual = null;
    vistaAsistencia.hidden = true;
    vistaConvocatorias.hidden = false;

    // Quita el conv_id de la URL para que "Volver" no reabra la misma
    // convocatoria si el usuario recarga la página desde el listado.
    if (window.history?.replaceState) {
        window.history.replaceState({}, '', window.location.pathname);
    }

    cargarConvocatorias();
}

/*
|--------------------------------------------------------------------------
| Vista 2: checklist de asistencia
|--------------------------------------------------------------------------
*/

async function cargarAsistencia(convId) {
    const idSolicitud = ++solicitudAsistenciaActual;

    ocultarMensaje();
    mostrarEstadoCargaAsistencia();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar_asistencia&conv_id=${convId}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (idSolicitud !== solicitudAsistenciaActual) {
            // El usuario ya abrió otra convocatoria antes de que esta
            // respuesta llegara; descartarla evita mezclar datos.
            return;
        }

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cargar la asistencia.');
        }

        convocatoriaActual = resultado.data.convocatoria;
        listadoColegiados = Array.isArray(resultado.data.colegiados) ? resultado.data.colegiados : [];

        renderizarEncabezado(convocatoriaActual);
        renderizarQuorum(resultado.data);
        renderizarPadron();
    } catch (error) {
        if (idSolicitud !== solicitudAsistenciaActual) {
            return;
        }

        console.error('Error al cargar la asistencia:', error);
        mostrarMensaje(error.message || 'No se pudo cargar la asistencia.');
    }
}

function renderizarEncabezado(convocatoria) {
    if (tituloConvocatoriaSeleccionada) {
        tituloConvocatoriaSeleccionada.innerHTML = `<i class="fa-solid fa-clipboard-check" aria-hidden="true"></i> Asamblea ${escaparHtml(convocatoria.conv_tipo)}`;
    }

    if (subtituloConvocatoriaSeleccionada) {
        subtituloConvocatoriaSeleccionada.textContent =
            `${convocatoria.conv_fecha} ${convocatoria.conv_hora} — ${convocatoria.conv_lugar} — Estado: ${convocatoria.conv_estado}`;
    }
}

function campoDetalle(etiqueta, valor) {
    return `
        <div class="maintenance-detail-field">
            <p>${escaparHtml(etiqueta)}</p>
            <p>${escaparHtml(valor)}</p>
        </div>
    `;
}

function renderizarQuorum(data) {
    if (gridQuorum) {
        gridQuorum.innerHTML = [
            campoDetalle('Miembros hábiles', String(data.total_habiles)),
            campoDetalle('Presentes', String(data.presentes)),
            campoDetalle('Quórum necesario (mitad + 1)', String(data.quorum_necesario)),
            campoDetalle('¿Hay quórum?', data.hay_quorum ? 'Sí' : 'No'),
        ].join('');
    }

    if (resumenQuorum) {
        resumenQuorum.innerHTML = data.hay_quorum
            ? `<span class="status-badge status-badge--active">Hay quórum</span>`
            : `<span class="status-badge status-badge--inactive">Sin quórum todavía</span>`;
    }
}

function renderizarPadron() {
    const presentes = listadoColegiados.filter((c) => c.presente).length;

    if (totalPadron) {
        totalPadron.textContent = `${presentes} de ${listadoColegiados.length} miembros hábiles presentes.`;
    }

    if (!tablaAsistenciaBody) {
        return;
    }

    if (listadoColegiados.length === 0) {
        tablaAsistenciaBody.innerHTML = `
            <tr>
                <td colspan="3" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No hay colegiados habilitados en el padrón.</span>
                </td>
            </tr>
        `;

        return;
    }

    tablaAsistenciaBody.innerHTML = listadoColegiados
        .map((item) => `
            <tr>
                <td class="column-id"><strong>${escaparHtml(item.num_colegiatura)}</strong></td>
                <td class="category-name">${escaparHtml(item.nombre_colegiado)}</td>
                <td class="column-actions">
                    <label class="maintenance-form__checkbox">
                        <input type="checkbox" data-col-checkbox data-col-id="${item.col_id}" ${item.presente ? 'checked' : ''}>
                        <span class="status-badge ${item.presente ? 'status-badge--active' : 'status-badge--inactive'}">${item.presente ? 'Presente' : 'Ausente'}</span>
                    </label>
                </td>
            </tr>
        `)
        .join('');
}

function mostrarEstadoCargaAsistencia() {
    if (tablaAsistenciaBody) {
        tablaAsistenciaBody.innerHTML = `
            <tr>
                <td colspan="3" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando padrón...</span>
                </td>
            </tr>
        `;
    }

    if (totalPadron) {
        totalPadron.textContent = 'Cargando padrón...';
    }

    if (resumenQuorum) {
        resumenQuorum.textContent = 'Consultando...';
    }

    if (gridQuorum) {
        gridQuorum.innerHTML = '';
    }
}

/*
|--------------------------------------------------------------------------
| Marcar asistencia (toggle instantáneo, sin modal de confirmación --
| es un control de asistencia que se toma en vivo durante la sesión;
| pedir confirmación en cada casilla sería más friccion que protección
| real, y la accion es trivialmente reversible con un segundo clic).
|--------------------------------------------------------------------------
*/

async function marcarAsistencia(colId, presente, checkbox) {
    if (!convocatoriaActual) {
        return;
    }

    ocultarMensaje();
    checkbox.disabled = true;

    try {
        const respuesta = await fetch(`${API_URL}?action=marcar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ conv_id: convocatoriaActual.conv_id, col_id: colId, presente })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo actualizar la asistencia.');
        }

        const item = listadoColegiados.find((c) => Number(c.col_id) === Number(colId));

        if (item) {
            item.presente = presente;
        }

        renderizarPadron();

        // Recalcula el quórum en el cliente (evita otra ida y vuelta al
        // servidor solo por un cambio de casilla).
        const presentes = listadoColegiados.filter((c) => c.presente).length;
        const totalHabiles = listadoColegiados.length;
        const quorumNecesario = Math.floor(totalHabiles / 2) + 1;

        renderizarQuorum({
            total_habiles: totalHabiles,
            presentes,
            quorum_necesario: quorumNecesario,
            hay_quorum: presentes >= quorumNecesario,
        });
    } catch (error) {
        console.error('Error al actualizar la asistencia:', error);
        checkbox.checked = !presente;
        mostrarMensaje(error.message || 'No se pudo actualizar la asistencia. Intenta nuevamente.');
    } finally {
        checkbox.disabled = false;
    }
}

function mostrarMensaje(mensaje) {
    if (!mensajeAsistencia) {
        return;
    }

    mensajeAsistencia.textContent = mensaje;
    mensajeAsistencia.hidden = false;
}

function ocultarMensaje() {
    if (!mensajeAsistencia) {
        return;
    }

    mensajeAsistencia.textContent = '';
    mensajeAsistencia.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/

function escaparHtml(valor) {
    return String(valor ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}
