'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let tiposEvento = [];

let tiposEventoFiltradasActuales = [];
let paginaActualTiposEvento = 1;
let registrosPorPaginaTiposEvento = 5;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaTiposEventoBody = document.getElementById('tablaTiposEventoBody');
const totalTiposEvento = document.getElementById('totalTiposEvento');
const resumenTiposEvento = document.getElementById('resumenTiposEvento');

const buscarTipoEventoInput = document.getElementById('buscarTipoEvento');
const filtrarEstadoTipoEventoSelect = document.getElementById('filtrarEstadoTipoEvento');
const btnLimpiarFiltrosTipoEvento = document.getElementById('btnLimpiarFiltrosTipoEvento');

const registrosPorPaginaTiposEventoSelect = document.getElementById('registrosPorPaginaTiposEvento');
const registrosPorPaginaTiposEventoInferiorSelect = document.getElementById('registrosPorPaginaTiposEventoInferior');

const paginacionTiposEventoSuperior = document.getElementById('paginacionTiposEventoSuperior');
const paginacionTiposEventoInferior = document.getElementById('paginacionTiposEventoInferior');

/*
|--------------------------------------------------------------------------
| Elementos del formulario de tipoEvento
|--------------------------------------------------------------------------
*/

const btnNuevoTipoEvento = document.getElementById('btnNuevoTipoEvento');
const modalTipoEvento = document.getElementById('modalTipoEvento');
const formTipoEvento = document.getElementById('formTipoEvento');
const btnCerrarModalTipoEvento = document.getElementById('btnCerrarModalTipoEvento');
const btnCancelarTipoEvento = document.getElementById('btnCancelarTipoEvento');
const tituloModalTipoEvento = document.getElementById('tituloModalTipoEvento');
const descripcionModalTipoEvento = document.getElementById('descripcionModalTipoEvento');
const modoFormularioTipoEvento = document.getElementById('modoFormularioTipoEvento');
const tipoEventoId = document.getElementById('tipoEventoId');
const tipoEventoNombre = document.getElementById('tipoEventoNombre');
const tipoEventoTipo = document.getElementById('tipoEventoTipo');
const tipoEventoEstado = document.getElementById('tipoEventoEstado');
const textoBtnGuardarTipoEvento = document.getElementById('textoBtnGuardarTipoEvento');
const btnGuardarTipoEvento = document.getElementById('btnGuardarTipoEvento');
const iconoBtnGuardarTipoEvento = document.getElementById('iconoBtnGuardarTipoEvento');
const mensajeFormularioTipoEvento = document.getElementById('mensajeFormularioTipoEvento');
const errorTipoEventoNombre = document.getElementById('errorTipoEventoNombre');
const errorTipoEventoTipo = document.getElementById('errorTipoEventoTipo');

let elementoConFocoAntesDelModal = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de cambio de estado
|--------------------------------------------------------------------------
*/

const modalEstadoTipoEvento = document.getElementById('modalEstadoTipoEvento');
const btnCerrarModalEstadoTipoEvento = document.getElementById('btnCerrarModalEstadoTipoEvento');
const btnCancelarEstadoTipoEvento = document.getElementById('btnCancelarEstadoTipoEvento');
const btnConfirmarEstadoTipoEvento = document.getElementById('btnConfirmarEstadoTipoEvento');
const tituloModalEstadoTipoEvento = document.getElementById('tituloModalEstadoTipoEvento');
const descripcionModalEstadoTipoEvento = document.getElementById('descripcionModalEstadoTipoEvento');
const ayudaModalEstadoTipoEvento = document.getElementById('ayudaModalEstadoTipoEvento');
const iconoModalEstadoTipoEvento = document.getElementById('iconoModalEstadoTipoEvento');
const tipoEventoEstadoId = document.getElementById('tipoEventoEstadoId');
const tipoEventoNuevoEstado = document.getElementById('tipoEventoNuevoEstado');
const mensajeEstadoTipoEvento = document.getElementById('mensajeEstadoTipoEvento');
const textoBtnConfirmarEstadoTipoEvento = document.getElementById('textoBtnConfirmarEstadoTipoEvento');

let elementoConFocoAntesDelModalEstado = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de eliminación
|--------------------------------------------------------------------------
*/

const modalEliminarTipoEvento = document.getElementById('modalEliminarTipoEvento');
const btnCerrarModalEliminarTipoEvento = document.getElementById('btnCerrarModalEliminarTipoEvento');
const btnCancelarEliminarTipoEvento = document.getElementById('btnCancelarEliminarTipoEvento');
const btnConfirmarEliminarTipoEvento = document.getElementById('btnConfirmarEliminarTipoEvento');
const descripcionModalEliminarTipoEvento = document.getElementById('descripcionModalEliminarTipoEvento');
const tipoEventoEliminarId = document.getElementById('tipoEventoEliminarId');
const mensajeEliminarTipoEvento = document.getElementById('mensajeEliminarTipoEvento');
const textoBtnConfirmarEliminarTipoEvento = document.getElementById('textoBtnConfirmarEliminarTipoEvento');

let elementoConFocoAntesDelModalEliminar = null;

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarTiposEvento();

async function iniciarTiposEvento() {
    configurarEventos();
    await cargarTiposEvento();
}

/*
|--------------------------------------------------------------------------
| Configurar eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    document.addEventListener('click', controlarClickPaginacionTiposEvento);

    buscarTipoEventoInput?.addEventListener('input', () => {
        paginaActualTiposEvento = 1;
        aplicarFiltros();
    });

    filtrarEstadoTipoEventoSelect?.addEventListener('change', () => {
        paginaActualTiposEvento = 1;
        aplicarFiltros();
    });

    btnLimpiarFiltrosTipoEvento?.addEventListener('click', limpiarFiltrosTipoEvento);

    registrosPorPaginaTiposEventoSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);
    registrosPorPaginaTiposEventoInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);

    btnNuevoTipoEvento?.addEventListener('click', abrirModalNuevoTipoEvento);
    btnCerrarModalTipoEvento?.addEventListener('click', cerrarModalTipoEvento);
    btnCancelarTipoEvento?.addEventListener('click', cerrarModalTipoEvento);

    tipoEventoNombre?.addEventListener('input', () => {
        tipoEventoNombre.classList.remove('is-invalid');
        if (errorTipoEventoNombre) errorTipoEventoNombre.textContent = '';
    });

    tipoEventoTipo?.addEventListener('input', (evento) => {
        evento.target.value = evento.target.value.toUpperCase();
        tipoEventoTipo.classList.remove('is-invalid');
        if (errorTipoEventoTipo) errorTipoEventoTipo.textContent = '';
    });

    formTipoEvento?.addEventListener('submit', controlarEnvioFormulario);

    document.addEventListener('click', controlarClickDocumento);
    document.addEventListener('keydown', controlarTeclado);
    window.addEventListener('resize', cerrarMenusAcciones);

    btnCerrarModalEstadoTipoEvento?.addEventListener('click', cerrarModalEstadoTipoEvento);
    btnCancelarEstadoTipoEvento?.addEventListener('click', cerrarModalEstadoTipoEvento);
    btnConfirmarEstadoTipoEvento?.addEventListener('click', confirmarEstadoTipoEvento);

    btnCerrarModalEliminarTipoEvento?.addEventListener('click', () => cerrarModalEliminarTipoEvento());
    btnCancelarEliminarTipoEvento?.addEventListener('click', () => cerrarModalEliminarTipoEvento());
    btnConfirmarEliminarTipoEvento?.addEventListener('click', confirmarEliminacionTipoEvento);

    // Cerrar cualquier maintenance-modal al hacer clic en su fondo oscuro
    // (mismo patrón data-close-modal que categorias.js).
    document.addEventListener('click', (evento) => {
        const fondo = evento.target.closest('[data-close-modal]');
        if (!fondo) return;

        const cierres = {
            'tipo-evento': cerrarModalTipoEvento,
            'estado-tipo-evento': cerrarModalEstadoTipoEvento,
            'eliminar-tipo-evento': () => cerrarModalEliminarTipoEvento(),
        };

        cierres[fondo.dataset.closeModal]?.();
    });
}

/*
|--------------------------------------------------------------------------
| Consultar tiposEvento
|--------------------------------------------------------------------------
*/

async function cargarTiposEvento() {
    mostrarEstadoCarga();

    try {
        const endpoint = `${window.basePath}/portal-admin/api/eventos/administrar/tipo_evento?action=listar`;

        const respuesta = await fetch(endpoint, {
            method: 'GET',
            headers: {Accept: 'application/json'},
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los tipos de curso/evento.');
        }

        tiposEvento = Array.isArray(resultado.data) ? resultado.data : [];

        aplicarFiltros();
    } catch (error) {
        console.error('Error al cargar los tipos de curso/evento:', error);
        mostrarEstadoError(error.message || 'No se pudieron cargar los tipos de curso/evento.');
    }
}

/*
|--------------------------------------------------------------------------
| Aplicar búsqueda y filtro
|--------------------------------------------------------------------------
*/

function aplicarFiltros() {
    cerrarMenusAcciones();

    const textoBusqueda = normalizarTexto(buscarTipoEventoInput?.value ?? '');
    const estadoSeleccionado = String(filtrarEstadoTipoEventoSelect?.value ?? '');

    const filtradas = tiposEvento.filter((tipoEvento) => {
        const nombre = normalizarTexto(tipoEvento.nombre);
        const tipo = normalizarTexto(tipoEvento.tipo);

        const coincideBusqueda =
            textoBusqueda === ''
            || nombre.includes(textoBusqueda)
            || tipo.includes(textoBusqueda);

        const coincideEstado =
            estadoSeleccionado === ''
            || String(tipoEvento.estado) === estadoSeleccionado;

        return coincideBusqueda && coincideEstado;
    });

    tiposEventoFiltradasActuales = filtradas;

    const totalPaginas = obtenerTotalPaginasTiposEvento();

    if (paginaActualTiposEvento > totalPaginas) {
        paginaActualTiposEvento = Math.max(totalPaginas, 1);
    }

    renderizarPaginaTiposEvento();
}

/*
|--------------------------------------------------------------------------
| Limpiar filtros
|--------------------------------------------------------------------------
*/

function limpiarFiltrosTipoEvento() {
    if (buscarTipoEventoInput) buscarTipoEventoInput.value = '';
    if (filtrarEstadoTipoEventoSelect) filtrarEstadoTipoEventoSelect.value = '';

    paginaActualTiposEvento = 1;

    aplicarFiltros();
}

/*
|--------------------------------------------------------------------------
| Paginación
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPagina(evento) {
    const valor = String(
        evento?.target?.value
        ?? registrosPorPaginaTiposEventoSelect?.value
        ?? 'todos'
    );

    registrosPorPaginaTiposEvento = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaTiposEventoSelect) registrosPorPaginaTiposEventoSelect.value = valor;
    if (registrosPorPaginaTiposEventoInferiorSelect) registrosPorPaginaTiposEventoInferiorSelect.value = valor;

    paginaActualTiposEvento = 1;

    renderizarPaginaTiposEvento();
}

function renderizarPaginaTiposEvento() {
    const totalResultados = tiposEventoFiltradasActuales.length;
    const totalPaginas = obtenerTotalPaginasTiposEvento();

    if (paginaActualTiposEvento > totalPaginas) {
        paginaActualTiposEvento = Math.max(totalPaginas, 1);
    }

    let registrosPagina = tiposEventoFiltradasActuales;

    if (registrosPorPaginaTiposEvento !== 'todos') {
        const limite = Number(registrosPorPaginaTiposEvento);
        const inicio = (paginaActualTiposEvento - 1) * limite;

        registrosPagina = tiposEventoFiltradasActuales.slice(inicio, inicio + limite);
    }

    renderizarTiposEvento(registrosPagina);
    actualizarContadoresPaginados(totalResultados, tiposEvento.length);
    renderizarPaginacionTiposEvento(totalPaginas);
}

function obtenerTotalPaginasTiposEvento() {
    if (registrosPorPaginaTiposEvento === 'todos') return 1;

    const limite = Number(registrosPorPaginaTiposEvento);

    if (limite <= 0) return 1;

    return Math.max(1, Math.ceil(tiposEventoFiltradasActuales.length / limite));
}

function cambiarPaginaTiposEvento(pagina) {
    const totalPaginas = obtenerTotalPaginasTiposEvento();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualTiposEvento) return;

    paginaActualTiposEvento = pagina;

    renderizarPaginaTiposEvento();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({behavior: 'smooth', block: 'start'});
}

function renderizarPaginacionTiposEvento(totalPaginas) {
    const html = crearControlesPaginacionTiposEvento(totalPaginas);

    [paginacionTiposEventoSuperior, paginacionTiposEventoInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionTiposEvento(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesTiposEvento(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActualTiposEvento;

        return `
            <button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}
            >${pagina}</button>
        `;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualTiposEvento - 1}"
            aria-label="Página anterior" title="Página anterior" ${paginaActualTiposEvento <= 1 ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>

        ${botones}

        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualTiposEvento + 1}"
            aria-label="Página siguiente" title="Página siguiente" ${paginaActualTiposEvento >= paginasDisponibles ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function obtenerPaginasVisiblesTiposEvento(totalPaginas) {
    if (totalPaginas <= 5) return Array.from({length: totalPaginas}, (_, i) => i + 1);
    if (paginaActualTiposEvento <= 3) return [1, 2, 3, '...', totalPaginas];
    if (paginaActualTiposEvento >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    return [1, '...', paginaActualTiposEvento, '...', totalPaginas];
}

function controlarClickPaginacionTiposEvento(evento) {
    const boton = evento.target.closest('[data-pagination-page]');

    if (!boton || boton.disabled) return;

    cambiarPaginaTiposEvento(Number(boton.dataset.paginationPage));
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function renderizarTiposEvento(registros) {
    if (!tablaTiposEventoBody) return;

    if (registros.length === 0) {
        tablaTiposEventoBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron tipos de curso/evento.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaTiposEventoBody.innerHTML = registros.map(crearFilaTipoEvento).join('');
}

/*
|--------------------------------------------------------------------------
| Crear fila de tipoEvento
|--------------------------------------------------------------------------
*/

function crearFilaTipoEvento(tipoEvento) {
    const estaActiva = String(tipoEvento.estado) === '1';

    const claseEstado = estaActiva ? 'status-badge--active' : 'status-badge--inactive';
    const accionEstado = estaActiva ? 'Desactivar' : 'Activar';
    const iconoEstado = estaActiva ? 'fa-solid fa-ban' : 'fa-solid fa-check';

    const permisos = window.tipoEventoPermissions ?? {};
    const id = escaparHtml(tipoEvento.id);
    const nombre = escaparHtml(tipoEvento.nombre);
    const tipo = escaparHtml(tipoEvento.tipo);

    const botonEditar = permisos.canEdit
        ? `
            <button type="button" class="row-actions-button" data-action="editar" data-id="${id}" title="Editar tipoEvento" aria-label="Editar ${nombre}">
                <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
            </button>
        `
        : '';

    const botonEstado = permisos.canChangeStatus
        ? `
            <button type="button" class="row-actions-button ${estaActiva ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}" data-action="cambiar-estado" data-id="${id}" title="${accionEstado}" aria-label="${accionEstado} ${nombre}">
                <i class="${iconoEstado}" aria-hidden="true"></i>
            </button>
        `
        : '';

    const botonEliminar = permisos.canDelete
        ? `
            <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${id}" title="Eliminar tipoEvento" aria-label="Eliminar ${nombre}">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            </button>
        `
        : '';

    return `
        <tr>
            <td>${id}</td>
            <td class="category-name">${nombre}</td>
            <td>${tipo !== '' ? tipo : '-'}</td>
            <td><span class="status-badge ${claseEstado}">${escaparHtml(tipoEvento.estado_texto)}</span></td>
            <td class="column-actions">
                <div class="row-actions row-actions--inline">
                    ${botonEditar}
                    ${botonEstado}
                    ${botonEliminar}
                </div>
            </td>
        </tr>
    `;
}

/*
|--------------------------------------------------------------------------
| Controlar clics del documento
|--------------------------------------------------------------------------
*/

function controlarClickDocumento(evento) {
    const elementoAccion = evento.target.closest('[data-action]');

    if (!elementoAccion) {
        cerrarMenusAcciones();
        return;
    }

    const accion = elementoAccion.dataset.action;
    const id = Number(elementoAccion.dataset.id);

    if (accion === 'editar') {
        cerrarMenusAcciones();
        seleccionarTipoEventoParaEditar(id);
        return;
    }

    if (accion === 'cambiar-estado') {
        cerrarMenusAcciones();
        seleccionarTipoEventoParaCambiarEstado(id);
        return;
    }

    if (accion === 'eliminar') {
        cerrarMenusAcciones();
        seleccionarTipoEventoParaEliminar(id);
    }
}

function cerrarMenusAcciones() {
    document.querySelectorAll('.row-actions-menu.is-open').forEach((menu) => {
        menu.classList.remove('is-open');
        menu.setAttribute('aria-hidden', 'true');
    });

    document.querySelectorAll('.row-actions-button[aria-expanded="true"]').forEach((boton) => {
        boton.setAttribute('aria-expanded', 'false');
    });
}

function controlarTeclado(evento) {
    if (evento.key !== 'Escape') return;

    if (modalEliminarTipoEvento && !modalEliminarTipoEvento.hidden) {
        cerrarModalEliminarTipoEvento();
        return;
    }

    if (modalEstadoTipoEvento && !modalEstadoTipoEvento.hidden) {
        cerrarModalEstadoTipoEvento();
        return;
    }

    if (modalTipoEvento && !modalTipoEvento.hidden) {
        cerrarModalTipoEvento();
        return;
    }

    cerrarMenusAcciones();
}

/*
|--------------------------------------------------------------------------
| Crear / editar tipoEvento
|--------------------------------------------------------------------------
*/

function seleccionarTipoEventoParaEditar(id) {
    const tipoEvento = obtenerTipoEventoPorId(id);

    if (!tipoEvento) {
        console.error('No se encontró el tipo seleccionado.');
        return;
    }

    abrirModalEditarTipoEvento(tipoEvento);
}

function abrirModalNuevoTipoEvento() {
    if (!modalTipoEvento || !formTipoEvento) return;

    elementoConFocoAntesDelModal = document.activeElement;

    formTipoEvento.reset();
    limpiarErroresFormularioTipoEvento();

    if (modoFormularioTipoEvento) modoFormularioTipoEvento.value = 'crear';
    if (tipoEventoId) tipoEventoId.value = '';
    if (tipoEventoEstado) tipoEventoEstado.checked = true;
    if (tituloModalTipoEvento) tituloModalTipoEvento.textContent = 'Nuevo tipo de evento';
    if (descripcionModalTipoEvento) descripcionModalTipoEvento.textContent = 'Disponible al registrar colegiados.';
    cambiarEstadoBotonGuardar(false);

    mostrarModalTipoEvento();
}

function abrirModalEditarTipoEvento(tipoEvento) {
    if (!modalTipoEvento || !formTipoEvento) return;

    elementoConFocoAntesDelModal = document.activeElement;

    formTipoEvento.reset();
    limpiarErroresFormularioTipoEvento();

    if (modoFormularioTipoEvento) modoFormularioTipoEvento.value = 'editar';
    if (tipoEventoId) tipoEventoId.value = tipoEvento.id;
    if (tipoEventoNombre) tipoEventoNombre.value = tipoEvento.nombre ?? '';
    if (tipoEventoTipo) tipoEventoTipo.value = tipoEvento.tipo ?? '';
    if (tipoEventoEstado) tipoEventoEstado.checked = String(tipoEvento.estado) === '1';
    if (tituloModalTipoEvento) tituloModalTipoEvento.textContent = 'Editar tipo de evento';
    if (descripcionModalTipoEvento) descripcionModalTipoEvento.textContent = 'Actualiza los datos del tipo seleccionado.';
    cambiarEstadoBotonGuardar(false);

    mostrarModalTipoEvento();
}

function mostrarModalTipoEvento() {
    if (!modalTipoEvento) return;

    cerrarMenusAcciones();

    modalTipoEvento.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        tipoEventoNombre?.focus();
    }, 0);
}

function cerrarModalTipoEvento() {
    if (!modalTipoEvento) return;

    modalTipoEvento.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (elementoConFocoAntesDelModal instanceof HTMLElement) {
        elementoConFocoAntesDelModal.focus();
    }
}

/*
|--------------------------------------------------------------------------
| Envío del formulario
|--------------------------------------------------------------------------
*/

async function controlarEnvioFormulario(evento) {
    evento.preventDefault();

    limpiarErroresFormularioTipoEvento();

    const modo = modoFormularioTipoEvento?.value ?? 'crear';

    if (modo === 'editar') {
        const id = Number(tipoEventoId?.value ?? 0);

        if (id <= 0) {
            mostrarMensajeFormularioTipoEvento('No se pudo identificar el tipo seleccionado.');
            return;
        }
    }

    const nombre = String(tipoEventoNombre?.value ?? '').replace(/\s+/g, ' ').trim();
    const tipo = String(tipoEventoTipo?.value ?? '').trim().toUpperCase();
    const estado = tipoEventoEstado?.checked ? 1 : 0;

    let formularioValido = true;

    if (nombre === '') {
        mostrarErrorCampoTipoEvento(tipoEventoNombre, errorTipoEventoNombre, 'Ingresa el nombre.');
        formularioValido = false;
    } else if (nombre.length > 255) {
        mostrarErrorCampoTipoEvento(tipoEventoNombre, errorTipoEventoNombre, 'El nombre admite como máximo 255 caracteres.');
        formularioValido = false;
    }

    if (tipo.length > 1) {
        mostrarErrorCampoTipoEvento(tipoEventoTipo, errorTipoEventoTipo, 'El tipo admite como máximo 1 carácter.');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormularioTipoEvento('Revisa los campos señalados.');
        return;
    }

    if (tipoEventoNombre) tipoEventoNombre.value = nombre;
    if (tipoEventoTipo) tipoEventoTipo.value = tipo;

    if (modo === 'editar') {
        await actualizarTipoEvento({
            tce_id: Number(tipoEventoId?.value ?? 0),
            tce_nombre: nombre,
            tce_tipo: tipo,
            tce_estado: estado
        });
        return;
    }

    await crearTipoEvento({
        tce_nombre: nombre,
        tce_tipo: tipo,
        tce_estado: estado
    });
}

/*
|--------------------------------------------------------------------------
| Registrar tipoEvento
|--------------------------------------------------------------------------
*/

async function crearTipoEvento(datosTipoEvento) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/eventos/administrar/tipo_evento?action=crear`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {Accept: 'application/json', 'Content-Type': 'application/json'},
            credentials: 'same-origin',
            body: JSON.stringify(datosTipoEvento)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiTipoEvento(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo registrar el tipo.');
        }

        cerrarModalTipoEvento();
        await cargarTiposEvento();
    } catch (error) {
        console.error('Error al registrar el tipo:', error);
        mostrarMensajeFormularioTipoEvento(error.message || 'No se pudo registrar el tipo.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

/*
|--------------------------------------------------------------------------
| Actualizar tipoEvento
|--------------------------------------------------------------------------
*/

async function actualizarTipoEvento(datosTipoEvento) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/eventos/administrar/tipo_evento?action=actualizar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {Accept: 'application/json', 'Content-Type': 'application/json'},
            credentials: 'same-origin',
            body: JSON.stringify(datosTipoEvento)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiTipoEvento(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo actualizar el tipo.');
        }

        cerrarModalTipoEvento();
        await cargarTiposEvento();
    } catch (error) {
        console.error('Error al actualizar el tipo:', error);
        mostrarMensajeFormularioTipoEvento(error.message || 'No se pudo actualizar el tipo.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function mostrarErroresApiTipoEvento(errors) {
    if (errors.tce_nombre) {
        mostrarErrorCampoTipoEvento(tipoEventoNombre, errorTipoEventoNombre, errors.tce_nombre);
    }

    if (errors.tce_tipo) {
        mostrarErrorCampoTipoEvento(tipoEventoTipo, errorTipoEventoTipo, errors.tce_tipo);
    }
}

function mostrarErrorCampoTipoEvento(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormularioTipoEvento() {
    tipoEventoNombre?.classList.remove('is-invalid');
    tipoEventoTipo?.classList.remove('is-invalid');

    if (errorTipoEventoNombre) errorTipoEventoNombre.textContent = '';
    if (errorTipoEventoTipo) errorTipoEventoTipo.textContent = '';

    if (mensajeFormularioTipoEvento) {
        mensajeFormularioTipoEvento.textContent = '';
        mensajeFormularioTipoEvento.hidden = true;
    }
}

function mostrarMensajeFormularioTipoEvento(mensaje) {
    if (!mensajeFormularioTipoEvento) return;

    mensajeFormularioTipoEvento.textContent = mensaje;
    mensajeFormularioTipoEvento.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarTipoEvento) return;

    btnGuardarTipoEvento.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título del
    // modal, así que el botón no repite el nombre del tipo.
    const texto = guardando ? 'Guardando...' : 'Aceptar';

    if (textoBtnGuardarTipoEvento) textoBtnGuardarTipoEvento.textContent = texto;
    btnGuardarTipoEvento.setAttribute('title', texto);

    if (iconoBtnGuardarTipoEvento) {
        iconoBtnGuardarTipoEvento.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Cambiar estado
|--------------------------------------------------------------------------
*/

function seleccionarTipoEventoParaCambiarEstado(id) {
    const tipoEvento = obtenerTipoEventoPorId(id);

    if (!tipoEvento) {
        console.error('No se encontró el tipo seleccionado.');
        return;
    }

    abrirModalEstadoTipoEvento(tipoEvento);
}

function abrirModalEstadoTipoEvento(tipoEvento) {
    if (!modalEstadoTipoEvento) return;

    elementoConFocoAntesDelModalEstado = document.activeElement;

    const estaActiva = String(tipoEvento.estado) === '1';
    const nuevoEstado = estaActiva ? '0' : '1';
    const accion = estaActiva ? 'Desactivar' : 'Activar';

    if (tipoEventoEstadoId) tipoEventoEstadoId.value = String(tipoEvento.id);
    if (tipoEventoNuevoEstado) tipoEventoNuevoEstado.value = nuevoEstado;
    if (tituloModalEstadoTipoEvento) tituloModalEstadoTipoEvento.textContent = `${accion} tipo de evento`;

    if (descripcionModalEstadoTipoEvento) {
        descripcionModalEstadoTipoEvento.textContent = `¿Deseas ${accion.toLowerCase()} el tipo "${tipoEvento.nombre}"?`;
    }

    if (ayudaModalEstadoTipoEvento) {
        ayudaModalEstadoTipoEvento.textContent = estaActiva
            ? 'El tipo dejará de estar disponible al registrar colegiados, pero conservará sus relaciones existentes.'
            : 'El tipo volverá a estar disponible al registrar colegiados.';
    }

    if (textoBtnConfirmarEstadoTipoEvento) textoBtnConfirmarEstadoTipoEvento.textContent = accion;

    configurarAparienciaModalEstado(nuevoEstado);
    limpiarMensajeEstadoTipoEvento();
    cerrarMenusAcciones();

    modalEstadoTipoEvento.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        btnConfirmarEstadoTipoEvento?.focus();
    }, 0);
}

function configurarAparienciaModalEstado(nuevoEstado) {
    const seVaAActivar = String(nuevoEstado) === '1';

    iconoModalEstadoTipoEvento?.classList.remove(
        'maintenance-confirmation-icon--activate',
        'maintenance-confirmation-icon--deactivate'
    );

    iconoModalEstadoTipoEvento?.classList.add(
        seVaAActivar ? 'maintenance-confirmation-icon--activate' : 'maintenance-confirmation-icon--deactivate'
    );

    if (iconoModalEstadoTipoEvento) {
        iconoModalEstadoTipoEvento.innerHTML = `
            <i class="fa-solid ${seVaAActivar ? 'fa-circle-check' : 'fa-circle-exclamation'}" aria-hidden="true"></i>
        `;
    }

    btnConfirmarEstadoTipoEvento?.classList.remove(
        'maintenance-primary-button--activate',
        'maintenance-primary-button--deactivate'
    );

    btnConfirmarEstadoTipoEvento?.classList.add(
        seVaAActivar ? 'maintenance-primary-button--activate' : 'maintenance-primary-button--deactivate'
    );
}

function cerrarModalEstadoTipoEvento() {
    if (!modalEstadoTipoEvento) return;

    modalEstadoTipoEvento.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    limpiarMensajeEstadoTipoEvento();

    if (tipoEventoEstadoId) tipoEventoEstadoId.value = '';
    if (tipoEventoNuevoEstado) tipoEventoNuevoEstado.value = '';

    if (elementoConFocoAntesDelModalEstado instanceof HTMLElement) {
        elementoConFocoAntesDelModalEstado.focus();
    }
}

async function confirmarEstadoTipoEvento() {
    const id = Number(tipoEventoEstadoId?.value ?? 0);
    const nuevoEstado = String(tipoEventoNuevoEstado?.value ?? '');
    const tipoEvento = obtenerTipoEventoPorId(id);

    if (!tipoEvento || !['0', '1'].includes(nuevoEstado)) {
        mostrarMensajeEstadoTipoEvento('No se pudo identificar la operación seleccionada.');
        return;
    }

    limpiarMensajeEstadoTipoEvento();
    cambiarEstadoBotonConfirmacion(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/eventos/administrar/tipo_evento?action=cambiar_estado`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {Accept: 'application/json', 'Content-Type': 'application/json'},
            credentials: 'same-origin',
            body: JSON.stringify({tce_id: id})
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cambiar el estado del registro.');
        }

        cerrarModalEstadoTipoEvento();
        await cargarTiposEvento();
    } catch (error) {
        console.error('Error al cambiar el estado del registro:', error);
        mostrarMensajeEstadoTipoEvento(error.message || 'No se pudo cambiar el estado del registro.');
    } finally {
        cambiarEstadoBotonConfirmacion(false);
    }
}

function cambiarEstadoBotonConfirmacion(procesando) {
    if (!btnConfirmarEstadoTipoEvento) return;

    btnConfirmarEstadoTipoEvento.disabled = procesando;

    if (!textoBtnConfirmarEstadoTipoEvento) return;

    const nuevoEstado = String(tipoEventoNuevoEstado?.value ?? '');
    const textoAccion = nuevoEstado === '1' ? 'Activar' : 'Desactivar';

    textoBtnConfirmarEstadoTipoEvento.textContent = procesando ? 'Procesando...' : textoAccion;
}

function mostrarMensajeEstadoTipoEvento(mensaje) {
    if (!mensajeEstadoTipoEvento) return;

    mensajeEstadoTipoEvento.textContent = mensaje;
    mensajeEstadoTipoEvento.hidden = false;
}

function limpiarMensajeEstadoTipoEvento() {
    if (!mensajeEstadoTipoEvento) return;

    mensajeEstadoTipoEvento.textContent = '';
    mensajeEstadoTipoEvento.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Eliminar tipoEvento
|--------------------------------------------------------------------------
*/

function seleccionarTipoEventoParaEliminar(id) {
    const tipoEvento = obtenerTipoEventoPorId(id);

    if (!tipoEvento) {
        console.error('No se encontró el tipo seleccionado.');
        return;
    }

    abrirModalEliminarTipoEvento(tipoEvento);
}

function abrirModalEliminarTipoEvento(tipoEvento) {
    if (!modalEliminarTipoEvento) return;

    elementoConFocoAntesDelModalEliminar = document.activeElement;

    if (tipoEventoEliminarId) tipoEventoEliminarId.value = String(tipoEvento.id);

    if (descripcionModalEliminarTipoEvento) {
        descripcionModalEliminarTipoEvento.textContent = `¿Deseas eliminar permanentemente el tipo "${tipoEvento.nombre}"?`;
    }

    limpiarMensajeEliminarTipoEvento();
    cerrarMenusAcciones();

    modalEliminarTipoEvento.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        btnConfirmarEliminarTipoEvento?.focus();
    }, 0);
}

function cerrarModalEliminarTipoEvento(forzarCierre = false) {
    if (btnConfirmarEliminarTipoEvento?.disabled && !forzarCierre) return;

    if (!modalEliminarTipoEvento) return;

    modalEliminarTipoEvento.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    limpiarMensajeEliminarTipoEvento();

    if (tipoEventoEliminarId) tipoEventoEliminarId.value = '';

    if (
        elementoConFocoAntesDelModalEliminar instanceof HTMLElement
        && document.body.contains(elementoConFocoAntesDelModalEliminar)
    ) {
        elementoConFocoAntesDelModalEliminar.focus();
    }

    elementoConFocoAntesDelModalEliminar = null;
}

async function confirmarEliminacionTipoEvento() {
    const id = Number(tipoEventoEliminarId?.value ?? 0);
    const tipoEvento = obtenerTipoEventoPorId(id);

    if (!tipoEvento) {
        mostrarMensajeEliminarTipoEvento('No se pudo identificar el tipo seleccionado.');
        return;
    }

    limpiarMensajeEliminarTipoEvento();
    cambiarEstadoBotonEliminar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/eventos/administrar/tipo_evento?action=eliminar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {Accept: 'application/json', 'Content-Type': 'application/json'},
            credentials: 'same-origin',
            body: JSON.stringify({tce_id: id})
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar el tipo.');
        }

        cambiarEstadoBotonEliminar(false);
        cerrarModalEliminarTipoEvento(true);

        await cargarTiposEvento();
    } catch (error) {
        console.error('Error al eliminar el tipo:', error);
        mostrarMensajeEliminarTipoEvento(error.message || 'No se pudo eliminar el tipo.');
    } finally {
        cambiarEstadoBotonEliminar(false);
    }
}

function cambiarEstadoBotonEliminar(procesando) {
    if (!btnConfirmarEliminarTipoEvento) return;

    btnConfirmarEliminarTipoEvento.disabled = procesando;

    if (!textoBtnConfirmarEliminarTipoEvento) return;

    textoBtnConfirmarEliminarTipoEvento.textContent = procesando ? 'Eliminando...' : 'Eliminar';
}

function mostrarMensajeEliminarTipoEvento(mensaje) {
    if (!mensajeEliminarTipoEvento) return;

    mensajeEliminarTipoEvento.textContent = mensaje;
    mensajeEliminarTipoEvento.hidden = false;
}

function limpiarMensajeEliminarTipoEvento() {
    if (!mensajeEliminarTipoEvento) return;

    mensajeEliminarTipoEvento.textContent = '';
    mensajeEliminarTipoEvento.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Buscar tipoEvento por ID
|--------------------------------------------------------------------------
*/

function obtenerTipoEventoPorId(id) {
    return tiposEvento.find((tipoEvento) => Number(tipoEvento.id) === Number(id)) ?? null;
}

/*
|--------------------------------------------------------------------------
| Contadores
|--------------------------------------------------------------------------
*/

function actualizarContadoresPaginados(cantidadFiltrada, cantidadTotal) {
    if (totalTiposEvento) {
        totalTiposEvento.textContent =
            cantidadFiltrada === 1
                ? 'Se encontró 1 tipo de curso/evento.'
                : `Se encontraron ${cantidadFiltrada} tipos de curso/evento.`;
    }

    if (!resumenTiposEvento) return;

    if (cantidadFiltrada === 0) {
        resumenTiposEvento.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaTiposEvento === 'todos') {
        resumenTiposEvento.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaTiposEvento);
    const inicio = (paginaActualTiposEvento - 1) * limite + 1;
    const fin = Math.min(paginaActualTiposEvento * limite, cantidadFiltrada);

    resumenTiposEvento.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

/*
|--------------------------------------------------------------------------
| Estados visuales
|--------------------------------------------------------------------------
*/

function mostrarEstadoCarga() {
    if (tablaTiposEventoBody) {
        tablaTiposEventoBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando tipos de curso/evento...</span>
                </td>
            </tr>
        `;
    }

    if (totalTiposEvento) totalTiposEvento.textContent = 'Consultando tipos de curso/evento...';
    if (resumenTiposEvento) resumenTiposEvento.textContent = 'Cargando registros...';
}

function mostrarEstadoError(mensaje) {
    if (tablaTiposEventoBody) {
        tablaTiposEventoBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }

    if (totalTiposEvento) totalTiposEvento.textContent = 'No se pudieron consultar los tipos de curso/evento.';
    if (resumenTiposEvento) resumenTiposEvento.textContent = 'No hay información disponible.';
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/

function normalizarTexto(valor) {
    return String(valor ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim()
        .toLowerCase();
}
})();
