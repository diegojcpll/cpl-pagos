'use strict';

/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/convocatoria_asamblea.php`;

let listadoConvocatorias = [];
let filtradosConvocatorias = [];
let paginaActualConv = 1;
let registrosPorPaginaConv = 'todos';

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaConvocatoriasBody = document.getElementById('tablaConvocatoriasBody');
const totalConvocatorias = document.getElementById('totalConvocatorias');
const resumenConvocatorias = document.getElementById('resumenConvocatorias');
const buscarConvocatoriaInput = document.getElementById('buscarConvocatoria');
const filtrarEstadoConvocatoriaSelect = document.getElementById('filtrarEstadoConvocatoria');
const btnLimpiarFiltrosConvocatoria = document.getElementById('btnLimpiarFiltrosConvocatoria');

const registrosPorPaginaConvocatoriasSelect = document.getElementById('registrosPorPaginaConvocatorias');
const registrosPorPaginaConvocatoriasInferiorSelect = document.getElementById('registrosPorPaginaConvocatoriasInferior');

const modalConvocatoria = document.getElementById('modalConvocatoria');
const formConvocatoria = document.getElementById('formConvocatoria');
const modoFormularioConvocatoria = document.getElementById('modoFormularioConvocatoria');
const convocatoriaId = document.getElementById('convocatoriaId');
const convocatoriaTipo = document.getElementById('convocatoriaTipo');
const convocatoriaEstado = document.getElementById('convocatoriaEstado');
const convocatoriaFecha = document.getElementById('convocatoriaFecha');
const convocatoriaHora = document.getElementById('convocatoriaHora');
const convocatoriaLugar = document.getElementById('convocatoriaLugar');
const convocatoriaAgenda = document.getElementById('convocatoriaAgenda');
const convocatoriaFechaPublicacion = document.getElementById('convocatoriaFechaPublicacion');
const convocatoriaFechaSegunda = document.getElementById('convocatoriaFechaSegunda');
const convocatoriaHoraSegunda = document.getElementById('convocatoriaHoraSegunda');
const tituloModalConvocatoria = document.getElementById('tituloModalConvocatoria');
const textoBtnGuardarConvocatoria = document.getElementById('textoBtnGuardarConvocatoria');
const btnGuardarConvocatoria = document.getElementById('btnGuardarConvocatoria');
const mensajeFormularioConvocatoria = document.getElementById('mensajeFormularioConvocatoria');

const errorConvocatoriaTipo = document.getElementById('errorConvocatoriaTipo');
const errorConvocatoriaFecha = document.getElementById('errorConvocatoriaFecha');
const errorConvocatoriaHora = document.getElementById('errorConvocatoriaHora');
const errorConvocatoriaLugar = document.getElementById('errorConvocatoriaLugar');
const errorConvocatoriaAgenda = document.getElementById('errorConvocatoriaAgenda');
const errorConvocatoriaFechaPublicacion = document.getElementById('errorConvocatoriaFechaPublicacion');
const errorConvocatoriaFechaSegunda = document.getElementById('errorConvocatoriaFechaSegunda');
const errorConvocatoriaHoraSegunda = document.getElementById('errorConvocatoriaHoraSegunda');

let elementoConFocoAntesDelModal = null;

const modalEliminarConvocatoria = document.getElementById('modalEliminarConvocatoria');
const convocatoriaEliminarId = document.getElementById('convocatoriaEliminarId');
const descripcionModalEliminarConvocatoria = document.getElementById('descripcionModalEliminarConvocatoria');
const mensajeEliminarConvocatoria = document.getElementById('mensajeEliminarConvocatoria');
const btnConfirmarEliminarConvocatoria = document.getElementById('btnConfirmarEliminarConvocatoria');
const textoBtnConfirmarEliminarConvocatoria = document.getElementById('textoBtnConfirmarEliminarConvocatoria');

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarConvocatorias();

async function iniciarConvocatorias() {
    configurarEventos();
    await cargarConvocatorias();
}

function configurarEventos() {
    buscarConvocatoriaInput?.addEventListener('input', () => {
        paginaActualConv = 1;
        filtrarConvocatorias();
    });

    filtrarEstadoConvocatoriaSelect?.addEventListener('change', () => {
        paginaActualConv = 1;
        filtrarConvocatorias();
    });

    btnLimpiarFiltrosConvocatoria?.addEventListener('click', limpiarFiltros);

    registrosPorPaginaConvocatoriasSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);
    registrosPorPaginaConvocatoriasInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);

    document.getElementById('btnNuevaConvocatoria')?.addEventListener('click', abrirModalCrear);
    document.getElementById('btnCerrarModalConvocatoria')?.addEventListener('click', cerrarModalFormulario);
    document.getElementById('btnCancelarConvocatoria')?.addEventListener('click', cerrarModalFormulario);
    modalConvocatoria?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="convocatoria"]')) {
            cerrarModalFormulario();
        }
    });

    [convocatoriaTipo, convocatoriaFecha, convocatoriaHora, convocatoriaLugar, convocatoriaAgenda, convocatoriaFechaPublicacion, convocatoriaFechaSegunda, convocatoriaHoraSegunda].forEach((campo) => {
        campo?.addEventListener('input', () => campo.classList.remove('is-invalid'));
        campo?.addEventListener('change', () => campo.classList.remove('is-invalid'));
    });

    formConvocatoria?.addEventListener('submit', guardarConvocatoria);

    document.getElementById('btnCerrarModalEliminarConvocatoria')?.addEventListener('click', () => cerrarModalEliminar());
    document.getElementById('btnCancelarEliminarConvocatoria')?.addEventListener('click', () => cerrarModalEliminar());
    modalEliminarConvocatoria?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="eliminar-convocatoria"]')) {
            cerrarModalEliminar();
        }
    });
    btnConfirmarEliminarConvocatoria?.addEventListener('click', ejecutarEliminacion);

    document.addEventListener('click', (evento) => {
        const elementoAccion = evento.target.closest('[data-action]');

        if (!elementoAccion) {
            return;
        }

        const accion = elementoAccion.dataset.action;
        const convId = Number(elementoAccion.dataset.id);

        if (accion === 'editar') {
            abrirModalEditar(convId);
        } else if (accion === 'eliminar') {
            abrirModalEliminar(convId);
        } else if (accion === 'ver-asistencias') {
            window.location.href = `${window.basePath}/portal-admin/eventos/asistencias_asamblea.php?conv_id=${convId}`;
        }
    });

    document.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-pagination-page]');

        if (boton && !boton.disabled) {
            cambiarPagina(Number(boton.dataset.paginationPage));
        }
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') {
            return;
        }

        if (modalEliminarConvocatoria && !modalEliminarConvocatoria.hidden) {
            cerrarModalEliminar();
            return;
        }

        if (modalConvocatoria && !modalConvocatoria.hidden) {
            cerrarModalFormulario();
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
| Listado
|--------------------------------------------------------------------------
*/

async function cargarConvocatorias() {
    mostrarEstadoCarga();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar las convocatorias.');
        }

        listadoConvocatorias = Array.isArray(resultado.data) ? resultado.data : [];
        filtrarConvocatorias();
    } catch (error) {
        console.error('Error al cargar convocatorias:', error);
        mostrarEstadoError(error.message || 'No se pudieron cargar las convocatorias.');
    }
}

function limpiarFiltros() {
    if (buscarConvocatoriaInput) buscarConvocatoriaInput.value = '';
    if (filtrarEstadoConvocatoriaSelect) filtrarEstadoConvocatoriaSelect.value = '';

    paginaActualConv = 1;
    filtrarConvocatorias();
}

function filtrarConvocatorias() {
    const textoBusqueda = normalizarTexto(buscarConvocatoriaInput?.value ?? '');
    const estadoFiltro = filtrarEstadoConvocatoriaSelect?.value ?? '';

    filtradosConvocatorias = listadoConvocatorias.filter((item) => {
        if (estadoFiltro !== '' && item.conv_estado !== estadoFiltro) {
            return false;
        }

        if (textoBusqueda === '') {
            return true;
        }

        return normalizarTexto(item.conv_lugar).includes(textoBusqueda);
    });

    renderizarPagina();
}

/*
|--------------------------------------------------------------------------
| Paginación (mismo motor que categorias.js)
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPagina(evento) {
    const valor = String(
        evento?.target?.value ?? registrosPorPaginaConvocatoriasSelect?.value ?? 'todos'
    );

    registrosPorPaginaConv = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaConvocatoriasSelect) {
        registrosPorPaginaConvocatoriasSelect.value = valor;
    }

    if (registrosPorPaginaConvocatoriasInferiorSelect) {
        registrosPorPaginaConvocatoriasInferiorSelect.value = valor;
    }

    paginaActualConv = 1;

    renderizarPagina();
}

function renderizarPagina() {
    const totalResultados = filtradosConvocatorias.length;
    const totalPaginas = obtenerTotalPaginas();

    if (paginaActualConv > totalPaginas) {
        paginaActualConv = Math.max(totalPaginas, 1);
    }

    let registrosPagina = filtradosConvocatorias;

    if (registrosPorPaginaConv !== 'todos') {
        const limite = Number(registrosPorPaginaConv);
        const inicio = (paginaActualConv - 1) * limite;

        registrosPagina = filtradosConvocatorias.slice(inicio, inicio + limite);
    }

    renderizarConvocatorias(registrosPagina);
    actualizarContadoresPaginados(totalResultados, listadoConvocatorias.length);
    renderizarPaginacion(totalPaginas);
}

function obtenerTotalPaginas() {
    if (registrosPorPaginaConv === 'todos') {
        return 1;
    }

    const limite = Number(registrosPorPaginaConv);

    if (limite <= 0) {
        return 1;
    }

    return Math.max(1, Math.ceil(filtradosConvocatorias.length / limite));
}

function cambiarPagina(pagina) {
    const totalPaginas = obtenerTotalPaginas();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualConv) {
        return;
    }

    paginaActualConv = pagina;

    renderizarPagina();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacion(totalPaginas) {
    const contenedorSuperior = document.getElementById('paginacionConvocatoriasSuperior');
    const contenedorInferior = document.getElementById('paginacionConvocatoriasInferior');
    const html = crearControlesPaginacion(totalPaginas, paginaActualConv);

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) {
            return;
        }

        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function actualizarContadoresPaginados(cantidadFiltrada, cantidadTotal) {
    if (totalConvocatorias) {
        totalConvocatorias.textContent = cantidadFiltrada === 1
            ? 'Se encontró 1 convocatoria.'
            : `Se encontraron ${cantidadFiltrada} convocatorias.`;
    }

    if (!resumenConvocatorias) {
        return;
    }

    if (cantidadFiltrada === 0) {
        resumenConvocatorias.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaConv === 'todos') {
        resumenConvocatorias.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaConv);
    const inicio = (paginaActualConv - 1) * limite + 1;
    const fin = Math.min(paginaActualConv * limite, cantidadFiltrada);

    resumenConvocatorias.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

function renderizarConvocatorias(registros) {
    if (!tablaConvocatoriasBody) {
        return;
    }

    if (registros.length === 0) {
        tablaConvocatoriasBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron convocatorias.</span>
                </td>
            </tr>
        `;

        return;
    }

    tablaConvocatoriasBody.innerHTML = registros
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
                    <td>${item.asistentes}</td>
                    <td class="column-actions">
                        <div class="row-actions row-actions--inline">
                            <button type="button" class="row-actions-button" data-action="ver-asistencias" data-id="${item.conv_id}" title="Ver asistencias" aria-label="Ver asistencias">
                                <i class="fa-solid fa-clipboard-check" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="row-actions-button" data-action="editar" data-id="${item.conv_id}" title="Editar" aria-label="Editar convocatoria">
                                <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${item.conv_id}" title="Eliminar" aria-label="Eliminar convocatoria">
                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        })
        .join('');
}

/*
|--------------------------------------------------------------------------
| Controles de paginación (mismo motor que categorias.js)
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

function mostrarEstadoCarga() {
    if (tablaConvocatoriasBody) {
        tablaConvocatoriasBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando convocatorias...</span>
                </td>
            </tr>
        `;
    }

    if (totalConvocatorias) {
        totalConvocatorias.textContent = 'Consultando registros...';
    }

    if (resumenConvocatorias) {
        resumenConvocatorias.textContent = 'Cargando registros...';
    }
}

function mostrarEstadoError(mensaje) {
    if (tablaConvocatoriasBody) {
        tablaConvocatoriasBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }
}

/*
|--------------------------------------------------------------------------
| Modal crear/editar
|--------------------------------------------------------------------------
*/

function abrirModalCrear() {
    if (!modalConvocatoria || !formConvocatoria) {
        return;
    }

    elementoConFocoAntesDelModal = document.activeElement;

    formConvocatoria.reset();
    limpiarErroresFormulario();

    modoFormularioConvocatoria.value = 'crear';
    convocatoriaId.value = '';
    convocatoriaEstado.value = 'Programada';
    tituloModalConvocatoria.textContent = 'Nueva convocatoria';
    textoBtnGuardarConvocatoria.textContent = 'Guardar convocatoria';

    mostrarModalFormulario();
}

async function abrirModalEditar(convId) {
    if (!modalConvocatoria || !formConvocatoria) {
        return;
    }

    elementoConFocoAntesDelModal = document.activeElement;

    try {
        const respuesta = await fetch(`${API_URL}?action=obtener&conv_id=${convId}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo obtener la convocatoria.');
        }

        const data = resultado.data;

        formConvocatoria.reset();
        limpiarErroresFormulario();

        modoFormularioConvocatoria.value = 'actualizar';
        convocatoriaId.value = data.conv_id;
        convocatoriaTipo.value = data.conv_tipo;
        convocatoriaEstado.value = data.conv_estado;
        convocatoriaFecha.value = (data.conv_fecha || '').substring(0, 10);
        convocatoriaHora.value = data.conv_hora || '';
        convocatoriaLugar.value = data.conv_lugar || '';
        convocatoriaAgenda.value = data.conv_agenda || '';
        convocatoriaFechaPublicacion.value = data.conv_fecha_publicacion ? String(data.conv_fecha_publicacion).substring(0, 10) : '';
        convocatoriaFechaSegunda.value = data.conv_fecha_segunda_citacion ? String(data.conv_fecha_segunda_citacion).substring(0, 10) : '';
        convocatoriaHoraSegunda.value = data.conv_hora_segunda_citacion || '';

        tituloModalConvocatoria.textContent = 'Editar convocatoria';
        textoBtnGuardarConvocatoria.textContent = 'Guardar cambios';

        mostrarModalFormulario();
    } catch (error) {
        console.error('Error al obtener la convocatoria:', error);
        mostrarMensajeFormulario(error.message || 'No se pudo obtener el registro.');
    }
}

function mostrarModalFormulario() {
    modalConvocatoria.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => convocatoriaTipo?.focus(), 0);
}

function cerrarModalFormulario() {
    if (!modalConvocatoria) {
        return;
    }

    modalConvocatoria.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (elementoConFocoAntesDelModal instanceof HTMLElement) {
        elementoConFocoAntesDelModal.focus();
    }
}

async function guardarConvocatoria(evento) {
    evento.preventDefault();
    limpiarErroresFormulario();

    const esEdicion = modoFormularioConvocatoria.value === 'actualizar';

    const payload = {
        conv_id: Number(convocatoriaId.value || 0),
        conv_tipo: convocatoriaTipo.value,
        conv_estado: convocatoriaEstado.value,
        conv_fecha: convocatoriaFecha.value || '',
        conv_hora: convocatoriaHora.value || '',
        conv_lugar: convocatoriaLugar.value.replace(/\s+/g, ' ').trim(),
        conv_agenda: convocatoriaAgenda.value.trim(),
        conv_fecha_publicacion: convocatoriaFechaPublicacion.value || '',
        conv_fecha_segunda_citacion: convocatoriaFechaSegunda.value || '',
        conv_hora_segunda_citacion: convocatoriaHoraSegunda.value || '',
    };

    let formularioValido = true;

    if (payload.conv_tipo === '') {
        mostrarErrorCampo(convocatoriaTipo, errorConvocatoriaTipo, 'Selecciona el tipo de asamblea.');
        formularioValido = false;
    }

    if (payload.conv_fecha === '') {
        mostrarErrorCampo(convocatoriaFecha, errorConvocatoriaFecha, 'Ingresa la fecha.');
        formularioValido = false;
    }

    if (payload.conv_hora === '') {
        mostrarErrorCampo(convocatoriaHora, errorConvocatoriaHora, 'Ingresa la hora.');
        formularioValido = false;
    }

    if (payload.conv_lugar === '') {
        mostrarErrorCampo(convocatoriaLugar, errorConvocatoriaLugar, 'Ingresa el lugar.');
        formularioValido = false;
    }

    if (payload.conv_agenda === '') {
        mostrarErrorCampo(convocatoriaAgenda, errorConvocatoriaAgenda, 'Ingresa la agenda.');
        formularioValido = false;
    }

    if ((payload.conv_fecha_segunda_citacion !== '') !== (payload.conv_hora_segunda_citacion !== '')) {
        mostrarErrorCampo(convocatoriaFechaSegunda, errorConvocatoriaFechaSegunda, 'Completa fecha y hora de la segunda citación, o deja ambas vacías.');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormulario('Revisa los campos señalados.');
        return;
    }

    cambiarEstadoBotonGuardar(true, esEdicion);

    try {
        const accion = esEdicion ? 'actualizar' : 'crear';

        const respuesta = await fetch(`${API_URL}?action=${accion}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApi(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo guardar la convocatoria.');
        }

        cerrarModalFormulario();
        await cargarConvocatorias();
    } catch (error) {
        console.error('Error al guardar la convocatoria:', error);
        mostrarMensajeFormulario(error.message || 'No se pudo guardar la convocatoria.');
    } finally {
        cambiarEstadoBotonGuardar(false, esEdicion);
    }
}

function mostrarErroresApi(errors) {
    const mapa = {
        conv_tipo: [convocatoriaTipo, errorConvocatoriaTipo],
        conv_fecha: [convocatoriaFecha, errorConvocatoriaFecha],
        conv_hora: [convocatoriaHora, errorConvocatoriaHora],
        conv_lugar: [convocatoriaLugar, errorConvocatoriaLugar],
        conv_agenda: [convocatoriaAgenda, errorConvocatoriaAgenda],
        conv_fecha_publicacion: [convocatoriaFechaPublicacion, errorConvocatoriaFechaPublicacion],
        conv_fecha_segunda_citacion: [convocatoriaFechaSegunda, errorConvocatoriaFechaSegunda],
        conv_hora_segunda_citacion: [convocatoriaHoraSegunda, errorConvocatoriaHoraSegunda],
    };

    Object.entries(errors).forEach(([campo, mensaje]) => {
        const par = mapa[campo];

        if (par) {
            mostrarErrorCampo(par[0], par[1], mensaje);
        }
    });
}

function mostrarErrorCampo(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormulario() {
    [convocatoriaTipo, convocatoriaFecha, convocatoriaHora, convocatoriaLugar, convocatoriaAgenda, convocatoriaFechaPublicacion, convocatoriaFechaSegunda, convocatoriaHoraSegunda].forEach((campo) => campo?.classList.remove('is-invalid'));
    [errorConvocatoriaTipo, errorConvocatoriaFecha, errorConvocatoriaHora, errorConvocatoriaLugar, errorConvocatoriaAgenda, errorConvocatoriaFechaPublicacion, errorConvocatoriaFechaSegunda, errorConvocatoriaHoraSegunda].forEach((contenedor) => {
        if (contenedor) {
            contenedor.textContent = '';
        }
    });

    if (mensajeFormularioConvocatoria) {
        mensajeFormularioConvocatoria.textContent = '';
        mensajeFormularioConvocatoria.hidden = true;
    }
}

function mostrarMensajeFormulario(mensaje) {
    if (!mensajeFormularioConvocatoria) {
        return;
    }

    mensajeFormularioConvocatoria.textContent = mensaje;
    mensajeFormularioConvocatoria.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando, esEdicion) {
    if (!btnGuardarConvocatoria) {
        return;
    }

    btnGuardarConvocatoria.disabled = guardando;

    if (textoBtnGuardarConvocatoria) {
        textoBtnGuardarConvocatoria.textContent = guardando ? 'Guardando...' : (esEdicion ? 'Guardar cambios' : 'Guardar convocatoria');
    }
}

/*
|--------------------------------------------------------------------------
| Modal eliminar
|--------------------------------------------------------------------------
*/

function abrirModalEliminar(convId) {
    const item = listadoConvocatorias.find((c) => Number(c.conv_id) === Number(convId));

    if (!item || !modalEliminarConvocatoria) {
        return;
    }

    convocatoriaEliminarId.value = String(item.conv_id);
    descripcionModalEliminarConvocatoria.textContent =
        `¿Deseas eliminar la convocatoria del ${item.conv_fecha} (${item.conv_tipo})?`;

    limpiarMensajeEliminar();
    modalEliminarConvocatoria.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => btnConfirmarEliminarConvocatoria?.focus(), 0);
}

function cerrarModalEliminar(forzarCierre = false) {
    if (btnConfirmarEliminarConvocatoria?.disabled && !forzarCierre) {
        return;
    }

    if (!modalEliminarConvocatoria) {
        return;
    }

    modalEliminarConvocatoria.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEliminar();
    convocatoriaEliminarId.value = '';
}

async function ejecutarEliminacion() {
    const convId = Number(convocatoriaEliminarId.value || 0);

    if (convId <= 0) {
        mostrarMensajeEliminar('No se pudo identificar el registro.');
        return;
    }

    limpiarMensajeEliminar();
    cambiarEstadoBotonEliminar(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=eliminar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ conv_id: convId })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar la convocatoria.');
        }

        cambiarEstadoBotonEliminar(false);
        cerrarModalEliminar(true);
        await cargarConvocatorias();
    } catch (error) {
        console.error('Error al eliminar la convocatoria:', error);
        mostrarMensajeEliminar(error.message || 'No se pudo eliminar la convocatoria.');
    } finally {
        cambiarEstadoBotonEliminar(false);
    }
}

function cambiarEstadoBotonEliminar(procesando) {
    if (!btnConfirmarEliminarConvocatoria) {
        return;
    }

    btnConfirmarEliminarConvocatoria.disabled = procesando;

    if (textoBtnConfirmarEliminarConvocatoria) {
        textoBtnConfirmarEliminarConvocatoria.textContent = procesando ? 'Eliminando...' : 'Eliminar';
    }
}

function mostrarMensajeEliminar(mensaje) {
    if (!mensajeEliminarConvocatoria) {
        return;
    }

    mensajeEliminarConvocatoria.textContent = mensaje;
    mensajeEliminarConvocatoria.hidden = false;
}

function limpiarMensajeEliminar() {
    if (!mensajeEliminarConvocatoria) {
        return;
    }

    mensajeEliminarConvocatoria.textContent = '';
    mensajeEliminarConvocatoria.hidden = true;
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
