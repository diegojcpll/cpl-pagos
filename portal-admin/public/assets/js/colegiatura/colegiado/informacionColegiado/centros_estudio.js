'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/portal-admin/api/colegiatura/colegiado/informacioncolegiado/centros_estudio`;

let listadoCentros = [];
let filtradosCentros = [];
let paginaActualCeu = 1;
let registrosPorPaginaCeu = 5;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaCentrosEstudioBody = document.getElementById('tablaCentrosEstudioBody');
const totalCentrosEstudio = document.getElementById('totalCentrosEstudio');
const resumenCentrosEstudio = document.getElementById('resumenCentrosEstudio');
const buscarCentroEstudioInput = document.getElementById('buscarCentroEstudio');
const filtrarEstadoCentroEstudioSelect = document.getElementById('filtrarEstadoCentroEstudio');
const btnLimpiarFiltrosCentroEstudio = document.getElementById('btnLimpiarFiltrosCentroEstudio');

const registrosPorPaginaCentrosSelect = document.getElementById('registrosPorPaginaCentros');
const registrosPorPaginaCentrosInferiorSelect = document.getElementById('registrosPorPaginaCentrosInferior');

const modalCentroEstudio = document.getElementById('modalCentroEstudio');
const formCentroEstudio = document.getElementById('formCentroEstudio');
const modoFormularioCentroEstudio = document.getElementById('modoFormularioCentroEstudio');
const centroEstudioId = document.getElementById('centroEstudioId');
const centroEstudioTipo = document.getElementById('centroEstudioTipo');
const centroEstudioNombre = document.getElementById('centroEstudioNombre');
const centroEstudioDepProv = document.getElementById('centroEstudioDepProv');
const centroEstudioGestion = document.getElementById('centroEstudioGestion');
const tituloModalCentroEstudio = document.getElementById('tituloModalCentroEstudio');
const textoBtnGuardarCentroEstudio = document.getElementById('textoBtnGuardarCentroEstudio');
const iconoBtnGuardarCentroEstudio = document.getElementById('iconoBtnGuardarCentroEstudio');
const btnGuardarCentroEstudio = document.getElementById('btnGuardarCentroEstudio');
const mensajeFormularioCentroEstudio = document.getElementById('mensajeFormularioCentroEstudio');
const errorCentroEstudioNombre = document.getElementById('errorCentroEstudioNombre');
const errorCentroEstudioDepProv = document.getElementById('errorCentroEstudioDepProv');

let elementoConFocoAntesDelModal = null;

const modalEstadoCentroEstudio = document.getElementById('modalEstadoCentroEstudio');
const centroEstudioEstadoId = document.getElementById('centroEstudioEstadoId');
const descripcionModalEstadoCentroEstudio = document.getElementById('descripcionModalEstadoCentroEstudio');
const mensajeEstadoCentroEstudio = document.getElementById('mensajeEstadoCentroEstudio');
const btnConfirmarEstadoCentroEstudio = document.getElementById('btnConfirmarEstadoCentroEstudio');
const textoBtnConfirmarEstadoCentroEstudio = document.getElementById('textoBtnConfirmarEstadoCentroEstudio');

const modalEliminarCentroEstudio = document.getElementById('modalEliminarCentroEstudio');
const centroEstudioEliminarId = document.getElementById('centroEstudioEliminarId');
const descripcionModalEliminarCentroEstudio = document.getElementById('descripcionModalEliminarCentroEstudio');
const mensajeEliminarCentroEstudio = document.getElementById('mensajeEliminarCentroEstudio');
const btnConfirmarEliminarCentroEstudio = document.getElementById('btnConfirmarEliminarCentroEstudio');
const textoBtnConfirmarEliminarCentroEstudio = document.getElementById('textoBtnConfirmarEliminarCentroEstudio');

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarCentrosEstudio();

async function iniciarCentrosEstudio() {
    configurarEventos();
    await cargarListado();
}

function configurarEventos() {
    buscarCentroEstudioInput?.addEventListener('input', () => {
        paginaActualCeu = 1;
        filtrarTabla();
    });

    filtrarEstadoCentroEstudioSelect?.addEventListener('change', () => {
        paginaActualCeu = 1;
        filtrarTabla();
    });

    btnLimpiarFiltrosCentroEstudio?.addEventListener('click', limpiarFiltrosCeu);

    registrosPorPaginaCentrosSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaCeu);
    registrosPorPaginaCentrosInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaCeu);

    document.addEventListener('click', controlarClickPaginacionCeu);

    document.getElementById('btnNuevoCentroEstudio')?.addEventListener('click', abrirModalCrear);
    document.getElementById('btnCerrarModalCentroEstudio')?.addEventListener('click', cerrarModalFormulario);
    document.getElementById('btnCancelarCentroEstudio')?.addEventListener('click', cerrarModalFormulario);
    modalCentroEstudio?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="centro-estudio"]')) {
            cerrarModalFormulario();
        }
    });

    [centroEstudioNombre, centroEstudioDepProv].forEach((campo) => {
        campo?.addEventListener('input', () => {
            campo.classList.remove('is-invalid');
        });
    });

    formCentroEstudio?.addEventListener('submit', guardarCentroEstudio);

    document.getElementById('btnCerrarModalEstadoCentroEstudio')?.addEventListener('click', cerrarModalEstado);
    document.getElementById('btnCancelarEstadoCentroEstudio')?.addEventListener('click', cerrarModalEstado);
    modalEstadoCentroEstudio?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="estado-centro-estudio"]')) {
            cerrarModalEstado();
        }
    });
    btnConfirmarEstadoCentroEstudio?.addEventListener('click', ejecutarCambioEstado);

    document.getElementById('btnCerrarModalEliminarCentroEstudio')?.addEventListener('click', () => cerrarModalEliminar());
    document.getElementById('btnCancelarEliminarCentroEstudio')?.addEventListener('click', () => cerrarModalEliminar());
    modalEliminarCentroEstudio?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="eliminar-centro-estudio"]')) {
            cerrarModalEliminar();
        }
    });
    btnConfirmarEliminarCentroEstudio?.addEventListener('click', ejecutarEliminacion);

    document.addEventListener('click', (evento) => {
        const elementoAccion = evento.target.closest('[data-action]');

        if (!elementoAccion) {
            cerrarMenusAcciones();
            return;
        }

        const accion = elementoAccion.dataset.action;
        const id = Number(elementoAccion.dataset.id);

        if (accion === 'abrir-menu') {
            evento.stopPropagation();
            alternarMenu(id, elementoAccion);
            return;
        }

        if (accion === 'editar') {
            cerrarMenusAcciones();
            abrirModalEditar(id);
            return;
        }

        if (accion === 'cambiar-estado') {
            cerrarMenusAcciones();
            abrirModalEstado(id);
            return;
        }

        if (accion === 'eliminar') {
            cerrarMenusAcciones();
            abrirModalEliminar(id);
        }
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') {
            return;
        }

        if (modalEliminarCentroEstudio && !modalEliminarCentroEstudio.hidden) {
            cerrarModalEliminar();
            return;
        }

        if (modalEstadoCentroEstudio && !modalEstadoCentroEstudio.hidden) {
            cerrarModalEstado();
            return;
        }

        if (modalCentroEstudio && !modalCentroEstudio.hidden) {
            cerrarModalFormulario();
            return;
        }

        cerrarMenusAcciones();
    });

    window.addEventListener('resize', cerrarMenusAcciones);
}

function normalizarTexto(valor) {
    return String(valor ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim();
}

/*
|--------------------------------------------------------------------------
| Consultar centros de estudio
|--------------------------------------------------------------------------
*/

async function cargarListado() {
    mostrarEstadoCarga();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los centros de estudio.');
        }

        listadoCentros = Array.isArray(resultado.data) ? resultado.data : [];
        filtrarTabla();
    } catch (error) {
        console.error('Error al cargar centros de estudio:', error);
        mostrarEstadoError(error.message || 'No se pudieron cargar los centros de estudio.');
    }
}

function limpiarFiltrosCeu() {
    if (buscarCentroEstudioInput) buscarCentroEstudioInput.value = '';
    if (filtrarEstadoCentroEstudioSelect) filtrarEstadoCentroEstudioSelect.value = '';

    paginaActualCeu = 1;
    filtrarTabla();
}

function filtrarTabla() {
    cerrarMenusAcciones();

    const textoBusqueda = normalizarTexto(buscarCentroEstudioInput?.value ?? '');
    const estadoSeleccionado = String(filtrarEstadoCentroEstudioSelect?.value ?? '');

    filtradosCentros = listadoCentros.filter((item) => {
        const nombre = normalizarTexto(item.ceu_nombre);
        const depProv = normalizarTexto(item.ceu_dep_prov);
        const tipo = normalizarTexto(item.ceu_tipo);

        const coincideBusqueda =
            textoBusqueda === ''
            || nombre.includes(textoBusqueda)
            || depProv.includes(textoBusqueda)
            || tipo.includes(textoBusqueda);

        const coincideEstado = estadoSeleccionado === '' || String(item.ceu_estado) === estadoSeleccionado;

        return coincideBusqueda && coincideEstado;
    });

    renderizarPaginaCeu();
}

/*
|--------------------------------------------------------------------------
| Paginación (mismo motor que categorias.js — ver AUDITORIA_INTRANET.md)
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaCeu(evento) {
    const valor = String(
        evento?.target?.value ?? registrosPorPaginaCentrosSelect?.value ?? 'todos'
    );

    registrosPorPaginaCeu = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaCentrosSelect) {
        registrosPorPaginaCentrosSelect.value = valor;
    }

    if (registrosPorPaginaCentrosInferiorSelect) {
        registrosPorPaginaCentrosInferiorSelect.value = valor;
    }

    paginaActualCeu = 1;

    renderizarPaginaCeu();
}

function renderizarPaginaCeu() {
    const totalResultados = filtradosCentros.length;
    const totalPaginas = obtenerTotalPaginasCeu();

    if (paginaActualCeu > totalPaginas) {
        paginaActualCeu = Math.max(totalPaginas, 1);
    }

    let registrosPagina = filtradosCentros;

    if (registrosPorPaginaCeu !== 'todos') {
        const limite = Number(registrosPorPaginaCeu);
        const inicio = (paginaActualCeu - 1) * limite;

        registrosPagina = filtradosCentros.slice(inicio, inicio + limite);
    }

    renderizarCentrosEstudio(registrosPagina);
    actualizarContadoresPaginadosCeu(totalResultados, listadoCentros.length);
    renderizarPaginacionCeu(totalPaginas);
}

function obtenerTotalPaginasCeu() {
    if (registrosPorPaginaCeu === 'todos') {
        return 1;
    }

    const limite = Number(registrosPorPaginaCeu);

    if (limite <= 0) {
        return 1;
    }

    return Math.max(1, Math.ceil(filtradosCentros.length / limite));
}

function cambiarPaginaCeu(pagina) {
    const totalPaginas = obtenerTotalPaginasCeu();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualCeu) {
        return;
    }

    paginaActualCeu = pagina;

    renderizarPaginaCeu();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionCeu(totalPaginas) {
    const contenedorSuperior = document.getElementById('paginacionCentrosSuperior');
    const contenedorInferior = document.getElementById('paginacionCentrosInferior');
    const html = crearControlesPaginacionCeu(totalPaginas);

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) {
            return;
        }

        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionCeu(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesCeu(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActualCeu;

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
            data-pagination-page="${paginaActualCeu - 1}"
            aria-label="Página anterior"
            title="Página anterior"
            ${paginaActualCeu <= 1 ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>

        ${botones}

        <button
            type="button"
            class="maintenance-pagination__button"
            data-pagination-page="${paginaActualCeu + 1}"
            aria-label="Página siguiente"
            title="Página siguiente"
            ${paginaActualCeu >= paginasDisponibles ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function obtenerPaginasVisiblesCeu(totalPaginas) {
    if (totalPaginas <= 5) {
        return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    }

    if (paginaActualCeu <= 3) {
        return [1, 2, 3, '...', totalPaginas];
    }

    if (paginaActualCeu >= totalPaginas - 2) {
        return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    }

    return [1, '...', paginaActualCeu, '...', totalPaginas];
}

function controlarClickPaginacionCeu(evento) {
    const boton = evento.target.closest('[data-pagination-page]');

    if (!boton || boton.disabled) {
        return;
    }

    cambiarPaginaCeu(Number(boton.dataset.paginationPage));
}

function actualizarContadoresPaginadosCeu(cantidadFiltrada, cantidadTotal) {
    if (totalCentrosEstudio) {
        totalCentrosEstudio.textContent = cantidadFiltrada === 1
            ? 'Se encontró 1 centro de estudio.'
            : `Se encontraron ${cantidadFiltrada} centros de estudio.`;
    }

    if (!resumenCentrosEstudio) {
        return;
    }

    if (cantidadFiltrada === 0) {
        resumenCentrosEstudio.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaCeu === 'todos') {
        resumenCentrosEstudio.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaCeu);
    const inicio = (paginaActualCeu - 1) * limite + 1;
    const fin = Math.min(paginaActualCeu * limite, cantidadFiltrada);

    resumenCentrosEstudio.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

function renderizarCentrosEstudio(registros) {
    if (!tablaCentrosEstudioBody) {
        return;
    }

    if (registros.length === 0) {
        tablaCentrosEstudioBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron centros de estudio.</span>
                </td>
            </tr>
        `;

        return;
    }

    tablaCentrosEstudioBody.innerHTML = registros.map(crearFilaCentroEstudio).join('');
}

/*
|--------------------------------------------------------------------------
| Crear fila
|--------------------------------------------------------------------------
*/

function crearFilaCentroEstudio(item) {
    const estaActivo = String(item.ceu_estado) === '1';
    const id = escaparHtml(item.ceu_id);
    const nombre = escaparHtml(item.ceu_nombre);

    return `
        <tr>
            <td class="column-id">${id}</td>
            <td class="category-name">${nombre}</td>
            <td>${escaparHtml(item.ceu_tipo || 'Universidad')}</td>
            <td>${escaparHtml(item.ceu_dep_prov || '-')}</td>
            <td>${escaparHtml(item.ceu_tipo_gestion || '-')}</td>
            <td>
                <span class="status-badge ${estaActivo ? 'status-badge--active' : 'status-badge--inactive'}">
                    ${escaparHtml(item.estado_texto)}
                </span>
            </td>
            <td class="column-actions">
                <div class="row-actions row-actions--inline">
                    <button type="button" class="row-actions-button" data-action="editar" data-id="${id}" title="Editar" aria-label="Editar ${nombre}">
                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="row-actions-button ${estaActivo ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}" data-action="cambiar-estado" data-id="${id}" title="${estaActivo ? 'Desactivar' : 'Activar'}" aria-label="${estaActivo ? 'Desactivar' : 'Activar'} ${nombre}">
                        <i class="fa-solid ${estaActivo ? 'fa-ban' : 'fa-check'}" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${id}" title="Eliminar" aria-label="Eliminar ${nombre}">
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    </button>
                </div>
            </td>
        </tr>
    `;
}

function cerrarMenusAcciones() {
    document.querySelectorAll('.row-actions-menu.is-open').forEach((menu) => menu.classList.remove('is-open'));
}

function alternarMenu(id, boton) {
    const menu = document.querySelector(`[data-menu-id="${id}"]`);
    if (!menu) {
        return;
    }

    const estabaAbierto = menu.classList.contains('is-open');
    cerrarMenusAcciones();

    if (!estabaAbierto) {
        menu.classList.add('is-open');
        boton.setAttribute('aria-expanded', 'true');
    }
}

/*
|--------------------------------------------------------------------------
| Modal crear/editar
|--------------------------------------------------------------------------
*/

function abrirModalCrear() {
    if (!modalCentroEstudio || !formCentroEstudio) {
        return;
    }

    elementoConFocoAntesDelModal = document.activeElement;

    formCentroEstudio.reset();
    limpiarErroresFormulario();

    modoFormularioCentroEstudio.value = 'crear';
    centroEstudioId.value = '';
    tituloModalCentroEstudio.textContent = 'Nuevo centro de estudio';
    cambiarEstadoBotonGuardar(false);

    mostrarModalFormulario();
}

function abrirModalEditar(id) {
    const item = obtenerCentroPorId(id);

    if (!item) {
        console.error('No se encontró el centro de estudio seleccionado.');
        return;
    }

    if (!modalCentroEstudio || !formCentroEstudio) {
        return;
    }

    elementoConFocoAntesDelModal = document.activeElement;

    formCentroEstudio.reset();
    limpiarErroresFormulario();

    modoFormularioCentroEstudio.value = 'editar';
    centroEstudioId.value = item.ceu_id;
    centroEstudioTipo.value = item.ceu_tipo || 'Universidad';
    centroEstudioNombre.value = item.ceu_nombre || '';
    centroEstudioDepProv.value = item.ceu_dep_prov || '';
    centroEstudioGestion.value = item.ceu_tipo_gestion || 'Pública';

    tituloModalCentroEstudio.textContent = 'Editar centro de estudio';
    cambiarEstadoBotonGuardar(false);

    mostrarModalFormulario();
}

function mostrarModalFormulario() {
    cerrarMenusAcciones();
    modalCentroEstudio.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => centroEstudioNombre?.focus(), 0);
}

function cerrarModalFormulario() {
    if (!modalCentroEstudio) {
        return;
    }

    modalCentroEstudio.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (elementoConFocoAntesDelModal instanceof HTMLElement) {
        elementoConFocoAntesDelModal.focus();
    }
}

async function guardarCentroEstudio(evento) {
    evento.preventDefault();
    limpiarErroresFormulario();

    const modo = modoFormularioCentroEstudio.value;

    const payload = {
        ceu_id: Number(centroEstudioId.value || 0),
        ceu_tipo: centroEstudioTipo.value,
        ceu_nombre: centroEstudioNombre.value.replace(/\s+/g, ' ').trim(),
        ceu_dep_prov: centroEstudioDepProv.value.replace(/\s+/g, ' ').trim(),
        ceu_tipo_gestion: centroEstudioGestion.value
    };

    let formularioValido = true;

    if (payload.ceu_nombre === '') {
        mostrarErrorCampo(centroEstudioNombre, errorCentroEstudioNombre, 'Ingresa el nombre de la institución.');
        formularioValido = false;
    }

    if (payload.ceu_dep_prov === '') {
        mostrarErrorCampo(centroEstudioDepProv, errorCentroEstudioDepProv, 'Ingresa el departamento/provincia.');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormulario('Revisa los campos señalados.');
        return;
    }

    cambiarEstadoBotonGuardar(true);

    try {
        const accion = modo === 'editar' ? 'actualizar' : 'crear';

        const respuesta = await fetch(`${API_URL}?action=${accion}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApi(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo guardar el centro de estudio.');
        }

        cerrarModalFormulario();
        await cargarListado();
    } catch (error) {
        console.error('Error al guardar el centro de estudio:', error);
        mostrarMensajeFormulario(error.message || 'No se pudo guardar el centro de estudio.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function mostrarErroresApi(errors) {
    if (errors.ceu_nombre) {
        mostrarErrorCampo(centroEstudioNombre, errorCentroEstudioNombre, errors.ceu_nombre);
    }

    if (errors.ceu_dep_prov) {
        mostrarErrorCampo(centroEstudioDepProv, errorCentroEstudioDepProv, errors.ceu_dep_prov);
    }
}

function mostrarErrorCampo(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormulario() {
    [centroEstudioNombre, centroEstudioDepProv].forEach((campo) => campo?.classList.remove('is-invalid'));
    [errorCentroEstudioNombre, errorCentroEstudioDepProv].forEach((contenedor) => {
        if (contenedor) {
            contenedor.textContent = '';
        }
    });

    if (mensajeFormularioCentroEstudio) {
        mensajeFormularioCentroEstudio.textContent = '';
        mensajeFormularioCentroEstudio.hidden = true;
    }
}

function mostrarMensajeFormulario(mensaje) {
    if (!mensajeFormularioCentroEstudio) {
        return;
    }

    mensajeFormularioCentroEstudio.textContent = mensaje;
    mensajeFormularioCentroEstudio.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarCentroEstudio) {
        return;
    }

    btnGuardarCentroEstudio.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título del
    // modal, así que el botón no repite el nombre del centro de estudio.
    const texto = guardando ? 'Guardando...' : 'Aceptar';
    if (textoBtnGuardarCentroEstudio) {
        textoBtnGuardarCentroEstudio.textContent = texto;
    }
    btnGuardarCentroEstudio.setAttribute('title', texto);
    if (iconoBtnGuardarCentroEstudio) {
        iconoBtnGuardarCentroEstudio.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Modal cambiar estado
|--------------------------------------------------------------------------
*/

function abrirModalEstado(id) {
    const item = obtenerCentroPorId(id);

    if (!item || !modalEstadoCentroEstudio) {
        return;
    }

    const estaActivo = String(item.ceu_estado) === '1';
    const accion = estaActivo ? 'Desactivar' : 'Activar';

    centroEstudioEstadoId.value = String(item.ceu_id);
    descripcionModalEstadoCentroEstudio.textContent = `¿Deseas ${accion.toLowerCase()} el centro de estudio "${item.ceu_nombre}"?`;
    textoBtnConfirmarEstadoCentroEstudio.textContent = accion;

    limpiarMensajeEstado();
    cerrarMenusAcciones();
    modalEstadoCentroEstudio.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => btnConfirmarEstadoCentroEstudio?.focus(), 0);
}

function cerrarModalEstado() {
    if (!modalEstadoCentroEstudio) {
        return;
    }

    modalEstadoCentroEstudio.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEstado();
    centroEstudioEstadoId.value = '';
}

async function ejecutarCambioEstado() {
    const id = Number(centroEstudioEstadoId.value || 0);

    if (id <= 0) {
        mostrarMensajeEstado('No se pudo identificar el centro de estudio.');
        return;
    }

    limpiarMensajeEstado();
    btnConfirmarEstadoCentroEstudio.disabled = true;

    try {
        const respuesta = await fetch(`${API_URL}?action=cambiar_estado`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ ceu_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cambiar el estado.');
        }

        cerrarModalEstado();
        await cargarListado();
    } catch (error) {
        console.error('Error al cambiar el estado:', error);
        mostrarMensajeEstado(error.message || 'No se pudo cambiar el estado.');
    } finally {
        btnConfirmarEstadoCentroEstudio.disabled = false;
    }
}

function mostrarMensajeEstado(mensaje) {
    if (!mensajeEstadoCentroEstudio) {
        return;
    }

    mensajeEstadoCentroEstudio.textContent = mensaje;
    mensajeEstadoCentroEstudio.hidden = false;
}

function limpiarMensajeEstado() {
    if (!mensajeEstadoCentroEstudio) {
        return;
    }

    mensajeEstadoCentroEstudio.textContent = '';
    mensajeEstadoCentroEstudio.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Modal eliminar
|--------------------------------------------------------------------------
*/

function abrirModalEliminar(id) {
    const item = obtenerCentroPorId(id);

    if (!item || !modalEliminarCentroEstudio) {
        return;
    }

    centroEstudioEliminarId.value = String(item.ceu_id);
    descripcionModalEliminarCentroEstudio.textContent = `¿Deseas eliminar permanentemente el centro de estudio "${item.ceu_nombre}"?`;

    limpiarMensajeEliminar();
    cerrarMenusAcciones();
    modalEliminarCentroEstudio.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => btnConfirmarEliminarCentroEstudio?.focus(), 0);
}

function cerrarModalEliminar(forzarCierre = false) {
    if (btnConfirmarEliminarCentroEstudio?.disabled && !forzarCierre) {
        return;
    }

    if (!modalEliminarCentroEstudio) {
        return;
    }

    modalEliminarCentroEstudio.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEliminar();
    centroEstudioEliminarId.value = '';
}

async function ejecutarEliminacion() {
    const id = Number(centroEstudioEliminarId.value || 0);

    if (id <= 0) {
        mostrarMensajeEliminar('No se pudo identificar el centro de estudio.');
        return;
    }

    limpiarMensajeEliminar();
    cambiarEstadoBotonEliminar(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=eliminar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ ceu_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar el centro de estudio.');
        }

        cambiarEstadoBotonEliminar(false);
        cerrarModalEliminar(true);
        await cargarListado();
    } catch (error) {
        console.error('Error al eliminar el centro de estudio:', error);
        mostrarMensajeEliminar(error.message || 'No se pudo eliminar el centro de estudio.');
    } finally {
        cambiarEstadoBotonEliminar(false);
    }
}

function cambiarEstadoBotonEliminar(procesando) {
    if (!btnConfirmarEliminarCentroEstudio) {
        return;
    }

    btnConfirmarEliminarCentroEstudio.disabled = procesando;

    if (textoBtnConfirmarEliminarCentroEstudio) {
        textoBtnConfirmarEliminarCentroEstudio.textContent = procesando ? 'Eliminando...' : 'Eliminar';
    }
}

function mostrarMensajeEliminar(mensaje) {
    if (!mensajeEliminarCentroEstudio) {
        return;
    }

    mensajeEliminarCentroEstudio.textContent = mensaje;
    mensajeEliminarCentroEstudio.hidden = false;
}

function limpiarMensajeEliminar() {
    if (!mensajeEliminarCentroEstudio) {
        return;
    }

    mensajeEliminarCentroEstudio.textContent = '';
    mensajeEliminarCentroEstudio.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/

function obtenerCentroPorId(id) {
    return listadoCentros.find((item) => Number(item.ceu_id) === Number(id)) ?? null;
}

function mostrarEstadoCarga() {
    if (tablaCentrosEstudioBody) {
        tablaCentrosEstudioBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando centros de estudio...</span>
                </td>
            </tr>
        `;
    }

    if (totalCentrosEstudio) {
        totalCentrosEstudio.textContent = 'Consultando registros...';
    }

    if (resumenCentrosEstudio) {
        resumenCentrosEstudio.textContent = 'Cargando registros...';
    }
}

function mostrarEstadoError(mensaje) {
    if (tablaCentrosEstudioBody) {
        tablaCentrosEstudioBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }

    if (totalCentrosEstudio) {
        totalCentrosEstudio.textContent = 'No se pudieron consultar los centros de estudio.';
    }

    if (resumenCentrosEstudio) {
        resumenCentrosEstudio.textContent = 'No hay información disponible.';
    }
}
})();
