'use strict';

/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/gestion_colegiado/expediente.php`;

let listadoColegiados = [];
let filtradosColegiados = [];
let paginaActualCol = 1;
let registrosPorPaginaCol = 'todos';

/*
 * Contador de secuencia: evita que una respuesta que llega tarde (tras
 * abrir el expediente de otro colegiado antes de que resuelva la
 * petición anterior) sobrescriba la vista con datos de otro colegiado.
 */
let solicitudExpedienteActual = 0;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz — vista de colegiados
|--------------------------------------------------------------------------
*/

const vistaColegiados = document.getElementById('vistaColegiados');
const vistaExpediente = document.getElementById('vistaExpediente');

const tablaColegiadosBody = document.getElementById('tablaColegiadosBody');
const totalColegiados = document.getElementById('totalColegiados');
const resumenColegiados = document.getElementById('resumenColegiados');
const buscarColegiadoInput = document.getElementById('buscarColegiado');
const btnLimpiarFiltrosColegiado = document.getElementById('btnLimpiarFiltrosColegiado');

const registrosPorPaginaColegiadosSelect = document.getElementById('registrosPorPaginaColegiados');
const registrosPorPaginaColegiadosInferiorSelect = document.getElementById('registrosPorPaginaColegiadosInferior');

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz — vista de expediente
|--------------------------------------------------------------------------
*/

const tituloColegiadoSeleccionado = document.getElementById('tituloColegiadoSeleccionado');
const subtituloColegiadoSeleccionado = document.getElementById('subtituloColegiadoSeleccionado');
const mensajeExpediente = document.getElementById('mensajeExpediente');

const gridDatosGenerales = document.getElementById('gridDatosGenerales');
const tablaFormacionBody = document.getElementById('tablaFormacionBody');
const tablaLaboralBody = document.getElementById('tablaLaboralBody');
const tablaFamiliaresBody = document.getElementById('tablaFamiliaresBody');
const tablaSancionesBody = document.getElementById('tablaSancionesBody');
const tablaRequisitosBody = document.getElementById('tablaRequisitosBody');
const totalRequisitosExpediente = document.getElementById('totalRequisitosExpediente');

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarExpediente();

async function iniciarExpediente() {
    configurarEventos();
    await cargarColegiados();
}

function configurarEventos() {
    buscarColegiadoInput?.addEventListener('input', () => {
        paginaActualCol = 1;
        filtrarColegiados();
    });

    btnLimpiarFiltrosColegiado?.addEventListener('click', limpiarFiltrosColegiado);

    registrosPorPaginaColegiadosSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaCol);
    registrosPorPaginaColegiadosInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaCol);

    document.getElementById('btnVolverColegiados')?.addEventListener('click', volverAColegiados);

    document.addEventListener('click', (evento) => {
        const elementoAccion = evento.target.closest('[data-action-col]');

        if (elementoAccion && elementoAccion.dataset.actionCol === 'ver-expediente') {
            verExpedienteDeColegiado(Number(elementoAccion.dataset.colId));
            return;
        }

        const boton = evento.target.closest('[data-pagination-page]');

        if (boton && !boton.disabled) {
            cambiarPaginaCol(Number(boton.dataset.paginationPage));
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
| Vista 1: colegiados
|--------------------------------------------------------------------------
*/

async function cargarColegiados() {
    mostrarEstadoCargaColegiados();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar_colegiados`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los colegiados.');
        }

        listadoColegiados = Array.isArray(resultado.data) ? resultado.data : [];
        filtrarColegiados();
    } catch (error) {
        console.error('Error al cargar colegiados:', error);
        mostrarEstadoErrorColegiados(error.message || 'No se pudieron cargar los colegiados.');
    }
}

function limpiarFiltrosColegiado() {
    if (buscarColegiadoInput) buscarColegiadoInput.value = '';

    paginaActualCol = 1;
    filtrarColegiados();
}

function filtrarColegiados() {
    const textoBusqueda = normalizarTexto(buscarColegiadoInput?.value ?? '');

    filtradosColegiados = listadoColegiados.filter((item) => {
        if (textoBusqueda === '') {
            return true;
        }

        const numColegiatura = normalizarTexto(item.num_colegiatura);
        const nombre = normalizarTexto(item.nombre_colegiado);

        return numColegiatura.includes(textoBusqueda) || nombre.includes(textoBusqueda);
    });

    renderizarPaginaCol();
}

/*
|--------------------------------------------------------------------------
| Paginación (mismo motor que categorias.js)
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaCol(evento) {
    const valor = String(
        evento?.target?.value ?? registrosPorPaginaColegiadosSelect?.value ?? 'todos'
    );

    registrosPorPaginaCol = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaColegiadosSelect) {
        registrosPorPaginaColegiadosSelect.value = valor;
    }

    if (registrosPorPaginaColegiadosInferiorSelect) {
        registrosPorPaginaColegiadosInferiorSelect.value = valor;
    }

    paginaActualCol = 1;

    renderizarPaginaCol();
}

function renderizarPaginaCol() {
    const totalResultados = filtradosColegiados.length;
    const totalPaginas = obtenerTotalPaginasCol();

    if (paginaActualCol > totalPaginas) {
        paginaActualCol = Math.max(totalPaginas, 1);
    }

    let registrosPagina = filtradosColegiados;

    if (registrosPorPaginaCol !== 'todos') {
        const limite = Number(registrosPorPaginaCol);
        const inicio = (paginaActualCol - 1) * limite;

        registrosPagina = filtradosColegiados.slice(inicio, inicio + limite);
    }

    renderizarColegiados(registrosPagina);
    actualizarContadoresPaginadosCol(totalResultados, listadoColegiados.length);
    renderizarPaginacionCol(totalPaginas);
}

function obtenerTotalPaginasCol() {
    if (registrosPorPaginaCol === 'todos') {
        return 1;
    }

    const limite = Number(registrosPorPaginaCol);

    if (limite <= 0) {
        return 1;
    }

    return Math.max(1, Math.ceil(filtradosColegiados.length / limite));
}

function cambiarPaginaCol(pagina) {
    const totalPaginas = obtenerTotalPaginasCol();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualCol) {
        return;
    }

    paginaActualCol = pagina;

    renderizarPaginaCol();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionCol(totalPaginas) {
    const contenedorSuperior = document.getElementById('paginacionColegiadosSuperior');
    const contenedorInferior = document.getElementById('paginacionColegiadosInferior');
    const html = crearControlesPaginacion(totalPaginas, paginaActualCol);

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) {
            return;
        }

        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function actualizarContadoresPaginadosCol(cantidadFiltrada, cantidadTotal) {
    if (totalColegiados) {
        totalColegiados.textContent = cantidadFiltrada === 1
            ? 'Se encontró 1 colegiado.'
            : `Se encontraron ${cantidadFiltrada} colegiados.`;
    }

    if (!resumenColegiados) {
        return;
    }

    if (cantidadFiltrada === 0) {
        resumenColegiados.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaCol === 'todos') {
        resumenColegiados.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaCol);
    const inicio = (paginaActualCol - 1) * limite + 1;
    const fin = Math.min(paginaActualCol * limite, cantidadFiltrada);

    resumenColegiados.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

function renderizarColegiados(registros) {
    if (!tablaColegiadosBody) {
        return;
    }

    if (registros.length === 0) {
        tablaColegiadosBody.innerHTML = `
            <tr>
                <td colspan="3" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron colegiados.</span>
                </td>
            </tr>
        `;

        return;
    }

    tablaColegiadosBody.innerHTML = registros
        .map((item) => {
            const numColegiatura = escaparHtml(item.num_colegiatura);
            const nombre = escaparHtml(item.nombre_colegiado);

            return `
                <tr>
                    <td class="column-id"><strong>${numColegiatura}</strong></td>
                    <td class="category-name">${nombre}</td>
                    <td class="column-actions">
                        <button type="button" class="row-actions-button" data-action-col="ver-expediente" data-col-id="${item.col_id}" title="Ver expediente" aria-label="Ver expediente de ${nombre}">
                            <i class="fa-solid fa-folder-open" aria-hidden="true"></i>
                        </button>
                    </td>
                </tr>
            `;
        })
        .join('');
}

/*
|--------------------------------------------------------------------------
| Paginación numerada con elipsis (mismo motor que categorias.js)
|--------------------------------------------------------------------------
*/

function crearControlesPaginacion(totalPaginas, paginaActual) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisibles(paginasDisponibles, paginaActual);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActual;

        return `
            <button
                type="button"
                class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}"
                aria-label="Ir a la página ${pagina}"
                ${activa ? 'aria-current="page"' : ''}
            >${pagina}</button>
        `;
    }).join('');

    return `
        <button
            type="button"
            class="maintenance-pagination__button"
            data-pagination-page="${paginaActual - 1}"
            aria-label="Página anterior"
            title="Página anterior"
            ${paginaActual <= 1 ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>

        ${botones}

        <button
            type="button"
            class="maintenance-pagination__button"
            data-pagination-page="${paginaActual + 1}"
            aria-label="Página siguiente"
            title="Página siguiente"
            ${paginaActual >= paginasDisponibles ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function obtenerPaginasVisibles(totalPaginas, paginaActual) {
    if (totalPaginas <= 5) {
        return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    }

    if (paginaActual <= 3) {
        return [1, 2, 3, '...', totalPaginas];
    }

    if (paginaActual >= totalPaginas - 2) {
        return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    }

    return [1, '...', paginaActual, '...', totalPaginas];
}

function mostrarEstadoCargaColegiados() {
    if (tablaColegiadosBody) {
        tablaColegiadosBody.innerHTML = `
            <tr>
                <td colspan="3" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando colegiados...</span>
                </td>
            </tr>
        `;
    }

    if (totalColegiados) {
        totalColegiados.textContent = 'Consultando registros...';
    }

    if (resumenColegiados) {
        resumenColegiados.textContent = 'Cargando registros...';
    }
}

function mostrarEstadoErrorColegiados(mensaje) {
    if (tablaColegiadosBody) {
        tablaColegiadosBody.innerHTML = `
            <tr>
                <td colspan="3" class="maintenance-table-empty">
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

async function verExpedienteDeColegiado(colId) {
    const colegiado = listadoColegiados.find((item) => Number(item.col_id) === Number(colId));

    if (!colegiado) {
        console.error('No se encontró el colegiado seleccionado.');
        return;
    }

    if (tituloColegiadoSeleccionado) {
        tituloColegiadoSeleccionado.innerHTML = `<i class="fa-solid fa-folder-open" aria-hidden="true"></i> ${escaparHtml(colegiado.nombre_colegiado)}`;
    }

    if (subtituloColegiadoSeleccionado) {
        subtituloColegiadoSeleccionado.textContent = `Nº de colegiatura: ${colegiado.num_colegiatura}`;
    }

    vistaColegiados.hidden = true;
    vistaExpediente.hidden = false;

    await cargarExpediente(colId);
}

function volverAColegiados() {
    vistaExpediente.hidden = true;
    vistaColegiados.hidden = false;
}

/*
|--------------------------------------------------------------------------
| Vista 2: expediente
|--------------------------------------------------------------------------
*/

async function cargarExpediente(colId) {
    const idSolicitud = ++solicitudExpedienteActual;

    ocultarMensajeExpediente();
    mostrarEstadoCargaExpediente();

    try {
        const respuesta = await fetch(`${API_URL}?action=obtener_expediente&col_id=${colId}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (idSolicitud !== solicitudExpedienteActual) {
            // El usuario ya abrió el expediente de otro colegiado antes
            // de que esta respuesta llegara; descartarla evita mezclar
            // datos de dos colegiados distintos.
            return;
        }

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo obtener el expediente.');
        }

        renderizarExpediente(resultado.data);
    } catch (error) {
        if (idSolicitud !== solicitudExpedienteActual) {
            return;
        }

        console.error('Error al cargar el expediente:', error);
        mostrarMensajeExpediente(error.message || 'No se pudo obtener el expediente.');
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

function renderizarExpediente(data) {
    // --- Datos personales y de colegiatura ---
    if (gridDatosGenerales) {
        gridDatosGenerales.innerHTML = [
            campoDetalle('Nombre completo', data.nombre_completo),
            campoDetalle('Nº de colegiatura', data.num_colegiatura),
            campoDetalle('Nº de documento', data.nro_documento),
            campoDetalle('Nacionalidad', data.nacionalidad),
            campoDetalle('Género', data.genero),
            campoDetalle('Fecha de nacimiento', data.fecha_nacimiento),
            campoDetalle('Categoría', data.categoria),
            campoDetalle('Estado de habilitación', data.estado_habilitacion),
            campoDetalle('Fecha de registro', data.fecha_registro),
            campoDetalle('Vigencia de colegiatura', data.fecha_vigencia),
            campoDetalle('Vencimiento de habilidad', data.fecha_vencimiento_habilidad),
            campoDetalle('Dirección', data.direccion),
            campoDetalle('Ubicación', data.ubicacion),
            campoDetalle('Teléfono', data.telefono),
            campoDetalle('Celular', data.celular),
            campoDetalle('Correo', data.email),
        ].join('');
    }

    // --- Formación profesional ---
    const formaciones = Array.isArray(data.formaciones) ? data.formaciones : [];

    if (tablaFormacionBody) {
        tablaFormacionBody.innerHTML = formaciones.length === 0
            ? filaVacia(5, 'Sin formación profesional registrada.')
            : formaciones.map((f) => `
                <tr>
                    <td>${escaparHtml(f.centro)}</td>
                    <td>${escaparHtml(f.facultad)}</td>
                    <td class="category-name">${escaparHtml(f.especialidad)}</td>
                    <td>${escaparHtml(f.grado)}</td>
                    <td>${escaparHtml(f.fecha_titulo)}</td>
                </tr>
            `).join('');
    }

    // --- Experiencia laboral ---
    const experiencia = Array.isArray(data.experiencia_laboral) ? data.experiencia_laboral : [];

    if (tablaLaboralBody) {
        tablaLaboralBody.innerHTML = experiencia.length === 0
            ? filaVacia(4, 'Sin información laboral registrada.')
            : experiencia.map((l) => `
                <tr>
                    <td class="category-name">${escaparHtml(l.centro_laboral)}</td>
                    <td>${escaparHtml(l.cargo)}</td>
                    <td>${escaparHtml(l.fecha_inicio)}</td>
                    <td>${escaparHtml(l.fecha_fin)}</td>
                </tr>
            `).join('');
    }

    // --- Familiares ---
    const familiares = Array.isArray(data.familiares) ? data.familiares : [];

    if (tablaFamiliaresBody) {
        tablaFamiliaresBody.innerHTML = familiares.length === 0
            ? filaVacia(5, 'Sin familiares registrados.')
            : familiares.map((fm) => `
                <tr>
                    <td class="category-name">${escaparHtml(fm.nombre)}</td>
                    <td>${escaparHtml(fm.vinculo)}</td>
                    <td>${escaparHtml(fm.documento)}</td>
                    <td>${escaparHtml(fm.contacto)}</td>
                    <td class="column-actions"><span class="status-badge ${fm.estado ? 'status-badge--active' : 'status-badge--inactive'}">${fm.estado ? 'Activo' : 'Inactivo'}</span></td>
                </tr>
            `).join('');
    }

    // --- Sanciones ---
    const sanciones = Array.isArray(data.sanciones) ? data.sanciones : [];

    if (tablaSancionesBody) {
        tablaSancionesBody.innerHTML = sanciones.length === 0
            ? filaVacia(6, 'Sin sanciones registradas.')
            : sanciones.map((s) => `
                <tr>
                    <td>${escaparHtml(s.tipo)}</td>
                    <td class="category-name">${escaparHtml(s.motivo)}</td>
                    <td>${escaparHtml(s.organo)}</td>
                    <td>${escaparHtml(s.fecha_inicio)}</td>
                    <td>${escaparHtml(s.fecha_fin)}</td>
                    <td class="column-actions"><span class="status-badge ${s.vigente ? 'status-badge--active' : 'status-badge--inactive'}">${s.vigente ? 'Vigente' : 'Revocada'}</span></td>
                </tr>
            `).join('');
    }

    // --- Requisitos ---
    const requisitos = Array.isArray(data.requisitos) ? data.requisitos : [];

    if (totalRequisitosExpediente) {
        totalRequisitosExpediente.textContent = `${data.requisitos_cumplidos ?? 0} de ${data.requisitos_total ?? 0} requisitos presentados.`;
    }

    if (tablaRequisitosBody) {
        tablaRequisitosBody.innerHTML = requisitos.length === 0
            ? filaVacia(2, 'No hay requisitos activos en el catálogo.')
            : requisitos.map((r) => `
                <tr>
                    <td class="category-name">${escaparHtml(r.nombre)}</td>
                    <td class="column-actions"><span class="status-badge ${r.cumplido ? 'status-badge--active' : 'status-badge--inactive'}">${r.cumplido ? 'Cumplido' : 'Pendiente'}</span></td>
                </tr>
            `).join('');
    }
}

function filaVacia(colspan, mensaje) {
    return `
        <tr>
            <td colspan="${colspan}" class="maintenance-table-empty">
                <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                <span>${escaparHtml(mensaje)}</span>
            </td>
        </tr>
    `;
}

function mostrarEstadoCargaExpediente() {
    const cargando = '<tr><td colspan="10" class="maintenance-table-empty"><i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i><span>Cargando...</span></td></tr>';

    if (gridDatosGenerales) gridDatosGenerales.innerHTML = '';
    if (tablaFormacionBody) tablaFormacionBody.innerHTML = cargando;
    if (tablaLaboralBody) tablaLaboralBody.innerHTML = cargando;
    if (tablaFamiliaresBody) tablaFamiliaresBody.innerHTML = cargando;
    if (tablaSancionesBody) tablaSancionesBody.innerHTML = cargando;
    if (tablaRequisitosBody) tablaRequisitosBody.innerHTML = cargando;
    if (totalRequisitosExpediente) totalRequisitosExpediente.textContent = 'Consultando requisitos...';
}

function mostrarMensajeExpediente(mensaje) {
    if (!mensajeExpediente) {
        return;
    }

    mensajeExpediente.textContent = mensaje;
    mensajeExpediente.hidden = false;
}

function ocultarMensajeExpediente() {
    if (!mensajeExpediente) {
        return;
    }

    mensajeExpediente.textContent = '';
    mensajeExpediente.hidden = true;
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
