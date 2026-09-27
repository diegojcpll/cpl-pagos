'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let trabajadores = [];

let trabajadoresFiltradasActuales = [];
let paginaActualTrabajadores = 1;
let registrosPorPaginaTrabajadores = 5;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaTrabajadoresBody = document.getElementById('tablaTrabajadoresBody');
const totalTrabajadores = document.getElementById('totalTrabajadores');
const resumenTrabajadores = document.getElementById('resumenTrabajadores');

const buscarTrabajadorInput = document.getElementById('buscarTrabajador');
const filtrarEstadoTrabajadorSelect = document.getElementById('filtrarEstadoTrabajador');
const btnLimpiarFiltrosTrabajador = document.getElementById('btnLimpiarFiltrosTrabajador');

const registrosPorPaginaTrabajadoresSelect = document.getElementById('registrosPorPaginaTrabajadores');
const registrosPorPaginaTrabajadoresInferiorSelect = document.getElementById('registrosPorPaginaTrabajadoresInferior');

const paginacionTrabajadoresSuperior = document.getElementById('paginacionTrabajadoresSuperior');
const paginacionTrabajadoresInferior = document.getElementById('paginacionTrabajadoresInferior');

/*
|--------------------------------------------------------------------------
| Elementos del formulario de trabajador
|--------------------------------------------------------------------------
*/

const btnNuevoTrabajador = document.getElementById('btnNuevoTrabajador');
const modalTrabajador = document.getElementById('modalTrabajador');
const formTrabajador = document.getElementById('formTrabajador');
const btnCerrarModalTrabajador = document.getElementById('btnCerrarModalTrabajador');
const btnCancelarTrabajador = document.getElementById('btnCancelarTrabajador');
const tituloModalTrabajador = document.getElementById('tituloModalTrabajador');
const descripcionModalTrabajador = document.getElementById('descripcionModalTrabajador');
const modoFormularioTrabajador = document.getElementById('modoFormularioTrabajador');
const trabajadorId = document.getElementById('trabajadorId');
const trabajadorNombre = document.getElementById('trabajadorNombre');
const trabajadorDocumento = document.getElementById('trabajadorDocumento');
const trabajadorEstado = document.getElementById('trabajadorEstado');
const textoBtnGuardarTrabajador = document.getElementById('textoBtnGuardarTrabajador');
const btnGuardarTrabajador = document.getElementById('btnGuardarTrabajador');
const iconoBtnGuardarTrabajador = document.getElementById('iconoBtnGuardarTrabajador');
const mensajeFormularioTrabajador = document.getElementById('mensajeFormularioTrabajador');
const errorTrabajadorNombre = document.getElementById('errorTrabajadorNombre');
const errorTrabajadorDocumento = document.getElementById('errorTrabajadorDocumento');

let elementoConFocoAntesDelModal = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de cambio de estado
|--------------------------------------------------------------------------
*/

const modalEstadoTrabajador = document.getElementById('modalEstadoTrabajador');
const btnCerrarModalEstadoTrabajador = document.getElementById('btnCerrarModalEstadoTrabajador');
const btnCancelarEstadoTrabajador = document.getElementById('btnCancelarEstadoTrabajador');
const btnConfirmarEstadoTrabajador = document.getElementById('btnConfirmarEstadoTrabajador');
const tituloModalEstadoTrabajador = document.getElementById('tituloModalEstadoTrabajador');
const descripcionModalEstadoTrabajador = document.getElementById('descripcionModalEstadoTrabajador');
const ayudaModalEstadoTrabajador = document.getElementById('ayudaModalEstadoTrabajador');
const iconoModalEstadoTrabajador = document.getElementById('iconoModalEstadoTrabajador');
const trabajadorEstadoId = document.getElementById('trabajadorEstadoId');
const trabajadorNuevoEstado = document.getElementById('trabajadorNuevoEstado');
const mensajeEstadoTrabajador = document.getElementById('mensajeEstadoTrabajador');
const textoBtnConfirmarEstadoTrabajador = document.getElementById('textoBtnConfirmarEstadoTrabajador');

let elementoConFocoAntesDelModalEstado = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de eliminación
|--------------------------------------------------------------------------
*/

const modalEliminarTrabajador = document.getElementById('modalEliminarTrabajador');
const btnCerrarModalEliminarTrabajador = document.getElementById('btnCerrarModalEliminarTrabajador');
const btnCancelarEliminarTrabajador = document.getElementById('btnCancelarEliminarTrabajador');
const btnConfirmarEliminarTrabajador = document.getElementById('btnConfirmarEliminarTrabajador');
const descripcionModalEliminarTrabajador = document.getElementById('descripcionModalEliminarTrabajador');
const trabajadorEliminarId = document.getElementById('trabajadorEliminarId');
const mensajeEliminarTrabajador = document.getElementById('mensajeEliminarTrabajador');
const textoBtnConfirmarEliminarTrabajador = document.getElementById('textoBtnConfirmarEliminarTrabajador');

let elementoConFocoAntesDelModalEliminar = null;

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarTrabajadores();

async function iniciarTrabajadores() {
    configurarEventos();
    await cargarTrabajadores();
}

/*
|--------------------------------------------------------------------------
| Configurar eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    document.addEventListener('click', controlarClickPaginacionTrabajadores);

    buscarTrabajadorInput?.addEventListener('input', () => {
        paginaActualTrabajadores = 1;
        aplicarFiltros();
    });

    filtrarEstadoTrabajadorSelect?.addEventListener('change', () => {
        paginaActualTrabajadores = 1;
        aplicarFiltros();
    });

    btnLimpiarFiltrosTrabajador?.addEventListener('click', limpiarFiltrosTrabajador);

    registrosPorPaginaTrabajadoresSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);
    registrosPorPaginaTrabajadoresInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);

    btnNuevoTrabajador?.addEventListener('click', abrirModalNuevoTrabajador);
    btnCerrarModalTrabajador?.addEventListener('click', cerrarModalTrabajador);
    btnCancelarTrabajador?.addEventListener('click', cerrarModalTrabajador);

    trabajadorNombre?.addEventListener('input', () => {
        trabajadorNombre.classList.remove('is-invalid');
        if (errorTrabajadorNombre) errorTrabajadorNombre.textContent = '';
    });

    trabajadorDocumento?.addEventListener('input', (evento) => {
        evento.target.value = evento.target.value.replace(/\D/g, '').slice(0, 15);
        trabajadorDocumento.classList.remove('is-invalid');
        if (errorTrabajadorDocumento) errorTrabajadorDocumento.textContent = '';
    });

    formTrabajador?.addEventListener('submit', controlarEnvioFormulario);

    document.addEventListener('click', controlarClickDocumento);
    document.addEventListener('keydown', controlarTeclado);
    window.addEventListener('resize', cerrarMenusAcciones);

    btnCerrarModalEstadoTrabajador?.addEventListener('click', cerrarModalEstadoTrabajador);
    btnCancelarEstadoTrabajador?.addEventListener('click', cerrarModalEstadoTrabajador);
    btnConfirmarEstadoTrabajador?.addEventListener('click', confirmarEstadoTrabajador);

    btnCerrarModalEliminarTrabajador?.addEventListener('click', () => cerrarModalEliminarTrabajador());
    btnCancelarEliminarTrabajador?.addEventListener('click', () => cerrarModalEliminarTrabajador());
    btnConfirmarEliminarTrabajador?.addEventListener('click', confirmarEliminacionTrabajador);

    // Cerrar cualquier maintenance-modal al hacer clic en su fondo oscuro
    // (mismo patrón data-close-modal que categorias.js).
    document.addEventListener('click', (evento) => {
        const fondo = evento.target.closest('[data-close-modal]');
        if (!fondo) return;

        const cierres = {
            'trabajador': cerrarModalTrabajador,
            'estado-trabajador': cerrarModalEstadoTrabajador,
            'eliminar-trabajador': () => cerrarModalEliminarTrabajador(),
        };

        cierres[fondo.dataset.closeModal]?.();
    });
}

/*
|--------------------------------------------------------------------------
| Consultar trabajadores
|--------------------------------------------------------------------------
*/

async function cargarTrabajadores() {
    mostrarEstadoCarga();

    try {
        const endpoint = `${window.basePath}/portal-admin/api/pagos/trabajadores?action=listar`;

        const respuesta = await fetch(endpoint, {
            method: 'GET',
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los trabajadores.');
        }

        trabajadores = Array.isArray(resultado.data) ? resultado.data : [];

        aplicarFiltros();
    } catch (error) {
        console.error('Error al cargar los trabajadores:', error);
        mostrarEstadoError(error.message || 'No se pudieron cargar los trabajadores.');
    }
}

/*
|--------------------------------------------------------------------------
| Aplicar búsqueda y filtro
|--------------------------------------------------------------------------
*/

function aplicarFiltros() {
    cerrarMenusAcciones();

    const textoBusqueda = normalizarTexto(buscarTrabajadorInput?.value ?? '');
    const estadoSeleccionado = String(filtrarEstadoTrabajadorSelect?.value ?? '');

    const filtradas = trabajadores.filter((trabajador) => {
        const nombre = normalizarTexto(trabajador.nombre);
        const documento = normalizarTexto(trabajador.documento);

        const coincideBusqueda =
            textoBusqueda === ''
            || nombre.includes(textoBusqueda)
            || documento.includes(textoBusqueda);

        const coincideEstado =
            estadoSeleccionado === ''
            || String(trabajador.estado) === estadoSeleccionado;

        return coincideBusqueda && coincideEstado;
    });

    trabajadoresFiltradasActuales = filtradas;

    const totalPaginas = obtenerTotalPaginasTrabajadores();

    if (paginaActualTrabajadores > totalPaginas) {
        paginaActualTrabajadores = Math.max(totalPaginas, 1);
    }

    renderizarPaginaTrabajadores();
}

/*
|--------------------------------------------------------------------------
| Limpiar filtros
|--------------------------------------------------------------------------
*/

function limpiarFiltrosTrabajador() {
    if (buscarTrabajadorInput) buscarTrabajadorInput.value = '';
    if (filtrarEstadoTrabajadorSelect) filtrarEstadoTrabajadorSelect.value = '';

    paginaActualTrabajadores = 1;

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
        ?? registrosPorPaginaTrabajadoresSelect?.value
        ?? 'todos'
    );

    registrosPorPaginaTrabajadores = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaTrabajadoresSelect) registrosPorPaginaTrabajadoresSelect.value = valor;
    if (registrosPorPaginaTrabajadoresInferiorSelect) registrosPorPaginaTrabajadoresInferiorSelect.value = valor;

    paginaActualTrabajadores = 1;

    renderizarPaginaTrabajadores();
}

function renderizarPaginaTrabajadores() {
    const totalResultados = trabajadoresFiltradasActuales.length;
    const totalPaginas = obtenerTotalPaginasTrabajadores();

    if (paginaActualTrabajadores > totalPaginas) {
        paginaActualTrabajadores = Math.max(totalPaginas, 1);
    }

    let registrosPagina = trabajadoresFiltradasActuales;

    if (registrosPorPaginaTrabajadores !== 'todos') {
        const limite = Number(registrosPorPaginaTrabajadores);
        const inicio = (paginaActualTrabajadores - 1) * limite;

        registrosPagina = trabajadoresFiltradasActuales.slice(inicio, inicio + limite);
    }

    renderizarTrabajadores(registrosPagina);
    actualizarContadoresPaginados(totalResultados, trabajadores.length);
    renderizarPaginacionTrabajadores(totalPaginas);
}

function obtenerTotalPaginasTrabajadores() {
    if (registrosPorPaginaTrabajadores === 'todos') return 1;

    const limite = Number(registrosPorPaginaTrabajadores);

    if (limite <= 0) return 1;

    return Math.max(1, Math.ceil(trabajadoresFiltradasActuales.length / limite));
}

function cambiarPaginaTrabajadores(pagina) {
    const totalPaginas = obtenerTotalPaginasTrabajadores();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualTrabajadores) return;

    paginaActualTrabajadores = pagina;

    renderizarPaginaTrabajadores();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionTrabajadores(totalPaginas) {
    const html = crearControlesPaginacionTrabajadores(totalPaginas);

    [paginacionTrabajadoresSuperior, paginacionTrabajadoresInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionTrabajadores(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesTrabajadores(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActualTrabajadores;

        return `
            <button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}
            >${pagina}</button>
        `;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualTrabajadores - 1}"
            aria-label="Página anterior" title="Página anterior" ${paginaActualTrabajadores <= 1 ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>

        ${botones}

        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualTrabajadores + 1}"
            aria-label="Página siguiente" title="Página siguiente" ${paginaActualTrabajadores >= paginasDisponibles ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function obtenerPaginasVisiblesTrabajadores(totalPaginas) {
    if (totalPaginas <= 5) return Array.from({ length: totalPaginas }, (_, i) => i + 1);
    if (paginaActualTrabajadores <= 3) return [1, 2, 3, '...', totalPaginas];
    if (paginaActualTrabajadores >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    return [1, '...', paginaActualTrabajadores, '...', totalPaginas];
}

function controlarClickPaginacionTrabajadores(evento) {
    const boton = evento.target.closest('[data-pagination-page]');

    if (!boton || boton.disabled) return;

    cambiarPaginaTrabajadores(Number(boton.dataset.paginationPage));
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function renderizarTrabajadores(registros) {
    if (!tablaTrabajadoresBody) return;

    if (registros.length === 0) {
        tablaTrabajadoresBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron trabajadores.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaTrabajadoresBody.innerHTML = registros.map(crearFilaTrabajador).join('');
}

/*
|--------------------------------------------------------------------------
| Crear fila de trabajador
|--------------------------------------------------------------------------
*/

function crearFilaTrabajador(trabajador) {
    const estaActiva = String(trabajador.estado) === '1';

    const claseEstado = estaActiva ? 'status-badge--active' : 'status-badge--inactive';
    const accionEstado = estaActiva ? 'Desactivar' : 'Activar';
    const iconoEstado = estaActiva ? 'fa-solid fa-ban' : 'fa-solid fa-check';

    const permisos = window.trabajadorPermissions ?? {};
    const id = escaparHtml(trabajador.id);
    const nombre = escaparHtml(trabajador.nombre);
    const documento = escaparHtml(trabajador.documento);

    const botonEditar = permisos.canEdit
        ? `
            <button type="button" class="row-actions-button" data-action="editar" data-id="${id}" title="Editar trabajador" aria-label="Editar ${nombre}">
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
            <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${id}" title="Eliminar trabajador" aria-label="Eliminar ${nombre}">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            </button>
        `
        : '';

    return `
        <tr>
            <td>${id}</td>
            <td class="category-name">${nombre}</td>
            <td>${documento !== '' ? documento : '-'}</td>
            <td><span class="status-badge ${claseEstado}">${escaparHtml(trabajador.estado_texto)}</span></td>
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
        seleccionarTrabajadorParaEditar(id);
        return;
    }

    if (accion === 'cambiar-estado') {
        cerrarMenusAcciones();
        seleccionarTrabajadorParaCambiarEstado(id);
        return;
    }

    if (accion === 'eliminar') {
        cerrarMenusAcciones();
        seleccionarTrabajadorParaEliminar(id);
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

    if (modalEliminarTrabajador && !modalEliminarTrabajador.hidden) {
        cerrarModalEliminarTrabajador();
        return;
    }

    if (modalEstadoTrabajador && !modalEstadoTrabajador.hidden) {
        cerrarModalEstadoTrabajador();
        return;
    }

    if (modalTrabajador && !modalTrabajador.hidden) {
        cerrarModalTrabajador();
        return;
    }

    cerrarMenusAcciones();
}

/*
|--------------------------------------------------------------------------
| Crear / editar trabajador
|--------------------------------------------------------------------------
*/

function seleccionarTrabajadorParaEditar(id) {
    const trabajador = obtenerTrabajadorPorId(id);

    if (!trabajador) {
        console.error('No se encontró el trabajador seleccionado.');
        return;
    }

    abrirModalEditarTrabajador(trabajador);
}

function abrirModalNuevoTrabajador() {
    if (!modalTrabajador || !formTrabajador) return;

    elementoConFocoAntesDelModal = document.activeElement;

    formTrabajador.reset();
    limpiarErroresFormularioTrabajador();

    if (modoFormularioTrabajador) modoFormularioTrabajador.value = 'crear';
    if (trabajadorId) trabajadorId.value = '';
    if (trabajadorEstado) trabajadorEstado.checked = true;
    if (tituloModalTrabajador) tituloModalTrabajador.textContent = 'Nuevo trabajador';
    if (descripcionModalTrabajador) descripcionModalTrabajador.textContent = 'Disponible al registrar colegiados.';
    cambiarEstadoBotonGuardar(false);

    mostrarModalTrabajador();
}

function abrirModalEditarTrabajador(trabajador) {
    if (!modalTrabajador || !formTrabajador) return;

    elementoConFocoAntesDelModal = document.activeElement;

    formTrabajador.reset();
    limpiarErroresFormularioTrabajador();

    if (modoFormularioTrabajador) modoFormularioTrabajador.value = 'editar';
    if (trabajadorId) trabajadorId.value = trabajador.id;
    if (trabajadorNombre) trabajadorNombre.value = trabajador.nombre ?? '';
    if (trabajadorDocumento) trabajadorDocumento.value = trabajador.documento ?? '';
    if (trabajadorEstado) trabajadorEstado.checked = String(trabajador.estado) === '1';
    if (tituloModalTrabajador) tituloModalTrabajador.textContent = 'Editar trabajador';
    if (descripcionModalTrabajador) descripcionModalTrabajador.textContent = 'Actualiza los datos del trabajador seleccionado.';
    cambiarEstadoBotonGuardar(false);

    mostrarModalTrabajador();
}

function mostrarModalTrabajador() {
    if (!modalTrabajador) return;

    cerrarMenusAcciones();

    modalTrabajador.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        trabajadorNombre?.focus();
    }, 0);
}

function cerrarModalTrabajador() {
    if (!modalTrabajador) return;

    modalTrabajador.hidden = true;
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

    limpiarErroresFormularioTrabajador();

    const modo = modoFormularioTrabajador?.value ?? 'crear';

    if (modo === 'editar') {
        const id = Number(trabajadorId?.value ?? 0);

        if (id <= 0) {
            mostrarMensajeFormularioTrabajador('No se pudo identificar el trabajador seleccionado.');
            return;
        }
    }

    const nombre = String(trabajadorNombre?.value ?? '').replace(/\s+/g, ' ').trim();
    const documento = String(trabajadorDocumento?.value ?? '').replace(/\D/g, '').trim();
    const estado = trabajadorEstado?.checked ? 1 : 0;

    let formularioValido = true;

    if (nombre === '') {
        mostrarErrorCampoTrabajador(trabajadorNombre, errorTrabajadorNombre, 'Ingresa los apellidos y nombres del trabajador.');
        formularioValido = false;
    } else if (nombre.length > 255) {
        mostrarErrorCampoTrabajador(trabajadorNombre, errorTrabajadorNombre, 'El nombre admite como máximo 255 caracteres.');
        formularioValido = false;
    }

    if (documento !== '' && !/^\d{6,15}$/.test(documento)) {
        mostrarErrorCampoTrabajador(trabajadorDocumento, errorTrabajadorDocumento, 'Ingresa solo números (6 a 15 dígitos).');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormularioTrabajador('Revisa los campos señalados.');
        return;
    }

    if (trabajadorNombre) trabajadorNombre.value = nombre;
    if (trabajadorDocumento) trabajadorDocumento.value = documento;

    if (modo === 'editar') {
        await actualizarTrabajador({
            tra_id: Number(trabajadorId?.value ?? 0),
            tra_apellidos_nombres: nombre,
            tra_nro_dociden: documento,
            tra_estado: estado
        });
        return;
    }

    await crearTrabajador({
        tra_apellidos_nombres: nombre,
        tra_nro_dociden: documento,
        tra_estado: estado
    });
}

/*
|--------------------------------------------------------------------------
| Registrar trabajador
|--------------------------------------------------------------------------
*/

async function crearTrabajador(datosTrabajador) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/pagos/trabajadores?action=crear`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(datosTrabajador)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiTrabajador(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo registrar el trabajador.');
        }

        cerrarModalTrabajador();
        await cargarTrabajadores();
    } catch (error) {
        console.error('Error al registrar el trabajador:', error);
        mostrarMensajeFormularioTrabajador(error.message || 'No se pudo registrar el trabajador.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

/*
|--------------------------------------------------------------------------
| Actualizar trabajador
|--------------------------------------------------------------------------
*/

async function actualizarTrabajador(datosTrabajador) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/pagos/trabajadores?action=actualizar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(datosTrabajador)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiTrabajador(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo actualizar el trabajador.');
        }

        cerrarModalTrabajador();
        await cargarTrabajadores();
    } catch (error) {
        console.error('Error al actualizar el trabajador:', error);
        mostrarMensajeFormularioTrabajador(error.message || 'No se pudo actualizar el trabajador.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function mostrarErroresApiTrabajador(errors) {
    if (errors.tra_apellidos_nombres) {
        mostrarErrorCampoTrabajador(trabajadorNombre, errorTrabajadorNombre, errors.tra_apellidos_nombres);
    }

    if (errors.tra_nro_dociden) {
        mostrarErrorCampoTrabajador(trabajadorDocumento, errorTrabajadorDocumento, errors.tra_nro_dociden);
    }
}

function mostrarErrorCampoTrabajador(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormularioTrabajador() {
    trabajadorNombre?.classList.remove('is-invalid');
    trabajadorDocumento?.classList.remove('is-invalid');

    if (errorTrabajadorNombre) errorTrabajadorNombre.textContent = '';
    if (errorTrabajadorDocumento) errorTrabajadorDocumento.textContent = '';

    if (mensajeFormularioTrabajador) {
        mensajeFormularioTrabajador.textContent = '';
        mensajeFormularioTrabajador.hidden = true;
    }
}

function mostrarMensajeFormularioTrabajador(mensaje) {
    if (!mensajeFormularioTrabajador) return;

    mensajeFormularioTrabajador.textContent = mensaje;
    mensajeFormularioTrabajador.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarTrabajador) return;

    btnGuardarTrabajador.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título del
    // modal, así que el botón no repite el nombre del trabajador.
    const texto = guardando ? 'Guardando...' : 'Aceptar';
    if (textoBtnGuardarTrabajador) textoBtnGuardarTrabajador.textContent = texto;
    btnGuardarTrabajador.setAttribute('title', texto);
    if (iconoBtnGuardarTrabajador) {
        iconoBtnGuardarTrabajador.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Cambiar estado
|--------------------------------------------------------------------------
*/

function seleccionarTrabajadorParaCambiarEstado(id) {
    const trabajador = obtenerTrabajadorPorId(id);

    if (!trabajador) {
        console.error('No se encontró el trabajador seleccionado.');
        return;
    }

    abrirModalEstadoTrabajador(trabajador);
}

function abrirModalEstadoTrabajador(trabajador) {
    if (!modalEstadoTrabajador) return;

    elementoConFocoAntesDelModalEstado = document.activeElement;

    const estaActiva = String(trabajador.estado) === '1';
    const nuevoEstado = estaActiva ? '0' : '1';
    const accion = estaActiva ? 'Desactivar' : 'Activar';

    if (trabajadorEstadoId) trabajadorEstadoId.value = String(trabajador.id);
    if (trabajadorNuevoEstado) trabajadorNuevoEstado.value = nuevoEstado;
    if (tituloModalEstadoTrabajador) tituloModalEstadoTrabajador.textContent = `${accion} trabajador`;

    if (descripcionModalEstadoTrabajador) {
        descripcionModalEstadoTrabajador.textContent = `¿Deseas ${accion.toLowerCase()} el trabajador "${trabajador.nombre}"?`;
    }

    if (ayudaModalEstadoTrabajador) {
        ayudaModalEstadoTrabajador.textContent = estaActiva
            ? 'La trabajador dejará de estar disponible al registrar colegiados, pero conservará sus relaciones existentes.'
            : 'La trabajador volverá a estar disponible al registrar colegiados.';
    }

    if (textoBtnConfirmarEstadoTrabajador) textoBtnConfirmarEstadoTrabajador.textContent = accion;

    configurarAparienciaModalEstado(nuevoEstado);
    limpiarMensajeEstadoTrabajador();
    cerrarMenusAcciones();

    modalEstadoTrabajador.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        btnConfirmarEstadoTrabajador?.focus();
    }, 0);
}

function configurarAparienciaModalEstado(nuevoEstado) {
    const seVaAActivar = String(nuevoEstado) === '1';

    iconoModalEstadoTrabajador?.classList.remove(
        'maintenance-confirmation-icon--activate',
        'maintenance-confirmation-icon--deactivate'
    );

    iconoModalEstadoTrabajador?.classList.add(
        seVaAActivar ? 'maintenance-confirmation-icon--activate' : 'maintenance-confirmation-icon--deactivate'
    );

    if (iconoModalEstadoTrabajador) {
        iconoModalEstadoTrabajador.innerHTML = `
            <i class="fa-solid ${seVaAActivar ? 'fa-circle-check' : 'fa-circle-exclamation'}" aria-hidden="true"></i>
        `;
    }

    btnConfirmarEstadoTrabajador?.classList.remove(
        'maintenance-primary-button--activate',
        'maintenance-primary-button--deactivate'
    );

    btnConfirmarEstadoTrabajador?.classList.add(
        seVaAActivar ? 'maintenance-primary-button--activate' : 'maintenance-primary-button--deactivate'
    );
}

function cerrarModalEstadoTrabajador() {
    if (!modalEstadoTrabajador) return;

    modalEstadoTrabajador.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    limpiarMensajeEstadoTrabajador();

    if (trabajadorEstadoId) trabajadorEstadoId.value = '';
    if (trabajadorNuevoEstado) trabajadorNuevoEstado.value = '';

    if (elementoConFocoAntesDelModalEstado instanceof HTMLElement) {
        elementoConFocoAntesDelModalEstado.focus();
    }
}

async function confirmarEstadoTrabajador() {
    const id = Number(trabajadorEstadoId?.value ?? 0);
    const nuevoEstado = String(trabajadorNuevoEstado?.value ?? '');
    const trabajador = obtenerTrabajadorPorId(id);

    if (!trabajador || !['0', '1'].includes(nuevoEstado)) {
        mostrarMensajeEstadoTrabajador('No se pudo identificar la operación seleccionada.');
        return;
    }

    limpiarMensajeEstadoTrabajador();
    cambiarEstadoBotonConfirmacion(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/pagos/trabajadores?action=cambiar_estado`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ tra_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cambiar el estado del registro.');
        }

        cerrarModalEstadoTrabajador();
        await cargarTrabajadores();
    } catch (error) {
        console.error('Error al cambiar el estado del registro:', error);
        mostrarMensajeEstadoTrabajador(error.message || 'No se pudo cambiar el estado del registro.');
    } finally {
        cambiarEstadoBotonConfirmacion(false);
    }
}

function cambiarEstadoBotonConfirmacion(procesando) {
    if (!btnConfirmarEstadoTrabajador) return;

    btnConfirmarEstadoTrabajador.disabled = procesando;

    if (!textoBtnConfirmarEstadoTrabajador) return;

    const nuevoEstado = String(trabajadorNuevoEstado?.value ?? '');
    const textoAccion = nuevoEstado === '1' ? 'Activar' : 'Desactivar';

    textoBtnConfirmarEstadoTrabajador.textContent = procesando ? 'Procesando...' : textoAccion;
}

function mostrarMensajeEstadoTrabajador(mensaje) {
    if (!mensajeEstadoTrabajador) return;

    mensajeEstadoTrabajador.textContent = mensaje;
    mensajeEstadoTrabajador.hidden = false;
}

function limpiarMensajeEstadoTrabajador() {
    if (!mensajeEstadoTrabajador) return;

    mensajeEstadoTrabajador.textContent = '';
    mensajeEstadoTrabajador.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Eliminar trabajador
|--------------------------------------------------------------------------
*/

function seleccionarTrabajadorParaEliminar(id) {
    const trabajador = obtenerTrabajadorPorId(id);

    if (!trabajador) {
        console.error('No se encontró el trabajador seleccionado.');
        return;
    }

    abrirModalEliminarTrabajador(trabajador);
}

function abrirModalEliminarTrabajador(trabajador) {
    if (!modalEliminarTrabajador) return;

    elementoConFocoAntesDelModalEliminar = document.activeElement;

    if (trabajadorEliminarId) trabajadorEliminarId.value = String(trabajador.id);

    if (descripcionModalEliminarTrabajador) {
        descripcionModalEliminarTrabajador.textContent = `¿Deseas eliminar permanentemente el trabajador "${trabajador.nombre}"?`;
    }

    limpiarMensajeEliminarTrabajador();
    cerrarMenusAcciones();

    modalEliminarTrabajador.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        btnConfirmarEliminarTrabajador?.focus();
    }, 0);
}

function cerrarModalEliminarTrabajador(forzarCierre = false) {
    if (btnConfirmarEliminarTrabajador?.disabled && !forzarCierre) return;

    if (!modalEliminarTrabajador) return;

    modalEliminarTrabajador.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    limpiarMensajeEliminarTrabajador();

    if (trabajadorEliminarId) trabajadorEliminarId.value = '';

    if (
        elementoConFocoAntesDelModalEliminar instanceof HTMLElement
        && document.body.contains(elementoConFocoAntesDelModalEliminar)
    ) {
        elementoConFocoAntesDelModalEliminar.focus();
    }

    elementoConFocoAntesDelModalEliminar = null;
}

async function confirmarEliminacionTrabajador() {
    const id = Number(trabajadorEliminarId?.value ?? 0);
    const trabajador = obtenerTrabajadorPorId(id);

    if (!trabajador) {
        mostrarMensajeEliminarTrabajador('No se pudo identificar el trabajador seleccionado.');
        return;
    }

    limpiarMensajeEliminarTrabajador();
    cambiarEstadoBotonEliminar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/pagos/trabajadores?action=eliminar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ tra_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar el trabajador.');
        }

        cambiarEstadoBotonEliminar(false);
        cerrarModalEliminarTrabajador(true);

        await cargarTrabajadores();
    } catch (error) {
        console.error('Error al eliminar el trabajador:', error);
        mostrarMensajeEliminarTrabajador(error.message || 'No se pudo eliminar el trabajador.');
    } finally {
        cambiarEstadoBotonEliminar(false);
    }
}

function cambiarEstadoBotonEliminar(procesando) {
    if (!btnConfirmarEliminarTrabajador) return;

    btnConfirmarEliminarTrabajador.disabled = procesando;

    if (!textoBtnConfirmarEliminarTrabajador) return;

    textoBtnConfirmarEliminarTrabajador.textContent = procesando ? 'Eliminando...' : 'Eliminar';
}

function mostrarMensajeEliminarTrabajador(mensaje) {
    if (!mensajeEliminarTrabajador) return;

    mensajeEliminarTrabajador.textContent = mensaje;
    mensajeEliminarTrabajador.hidden = false;
}

function limpiarMensajeEliminarTrabajador() {
    if (!mensajeEliminarTrabajador) return;

    mensajeEliminarTrabajador.textContent = '';
    mensajeEliminarTrabajador.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Buscar trabajador por ID
|--------------------------------------------------------------------------
*/

function obtenerTrabajadorPorId(id) {
    return trabajadores.find((trabajador) => Number(trabajador.id) === Number(id)) ?? null;
}

/*
|--------------------------------------------------------------------------
| Contadores
|--------------------------------------------------------------------------
*/

function actualizarContadoresPaginados(cantidadFiltrada, cantidadTotal) {
    if (totalTrabajadores) {
        totalTrabajadores.textContent =
            cantidadFiltrada === 1
                ? 'Se encontró 1 trabajador.'
                : `Se encontraron ${cantidadFiltrada} trabajadores.`;
    }

    if (!resumenTrabajadores) return;

    if (cantidadFiltrada === 0) {
        resumenTrabajadores.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaTrabajadores === 'todos') {
        resumenTrabajadores.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaTrabajadores);
    const inicio = (paginaActualTrabajadores - 1) * limite + 1;
    const fin = Math.min(paginaActualTrabajadores * limite, cantidadFiltrada);

    resumenTrabajadores.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

/*
|--------------------------------------------------------------------------
| Estados visuales
|--------------------------------------------------------------------------
*/

function mostrarEstadoCarga() {
    if (tablaTrabajadoresBody) {
        tablaTrabajadoresBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando trabajadores...</span>
                </td>
            </tr>
        `;
    }

    if (totalTrabajadores) totalTrabajadores.textContent = 'Consultando trabajadores...';
    if (resumenTrabajadores) resumenTrabajadores.textContent = 'Cargando registros...';
}

function mostrarEstadoError(mensaje) {
    if (tablaTrabajadoresBody) {
        tablaTrabajadoresBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }

    if (totalTrabajadores) totalTrabajadores.textContent = 'No se pudieron consultar los trabajadores.';
    if (resumenTrabajadores) resumenTrabajadores.textContent = 'No hay información disponible.';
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
