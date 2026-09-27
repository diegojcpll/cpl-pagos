'use strict';

(function () {
const registrosVinculoFamiliar = [];

let vinculosFamiliaresFiltradosActuales = [];
let paginaActualVinculosFamiliares = 1;
let registrosPorPaginaVinculosFamiliares = 5;

const tablaVinculosFamiliaresBody = document.getElementById('tablaVinculosFamiliaresBody');
const totalVinculosFamiliares = document.getElementById('totalVinculosFamiliares');
const resumenVinculosFamiliares = document.getElementById('resumenVinculosFamiliares');
const buscarVinculoFamiliarInput = document.getElementById('buscarVinculoFamiliar');
const filtrarEstadoVinculoFamiliarSelect = document.getElementById('filtrarEstadoVinculoFamiliar');
const btnLimpiarFiltrosVinculoFamiliar = document.getElementById('btnLimpiarFiltrosVinculoFamiliar');
const registrosPorPaginaVinculosFamiliaresSelect = document.getElementById('registrosPorPaginaVinculosFamiliares');
const registrosPorPaginaVinculosFamiliaresInferiorSelect = document.getElementById('registrosPorPaginaVinculosFamiliaresInferior');
const paginacionVinculosFamiliaresSuperior = document.getElementById('paginacionVinculosFamiliaresSuperior');
const paginacionVinculosFamiliaresInferior = document.getElementById('paginacionVinculosFamiliaresInferior');
const btnNuevoVinculoFamiliar = document.getElementById('btnNuevoVinculoFamiliar');
const modalVinculoFamiliar = document.getElementById('modalVinculoFamiliar');
const formVinculoFamiliar = document.getElementById('formVinculoFamiliar');
const btnCerrarModalVinculoFamiliar = document.getElementById('btnCerrarModalVinculoFamiliar');
const btnCancelarVinculoFamiliar = document.getElementById('btnCancelarVinculoFamiliar');
const tituloModalVinculoFamiliar = document.getElementById('tituloModalVinculoFamiliar');
const descripcionModalVinculoFamiliar = document.getElementById('descripcionModalVinculoFamiliar');
const modoFormularioVinculoFamiliar = document.getElementById('modoFormularioVinculoFamiliar');
const vinculoFamiliarId = document.getElementById('vinculoFamiliarId');
const vinculoFamiliarDescripcion = document.getElementById('vinculoFamiliarDescripcion');
const textoBtnGuardarVinculoFamiliar = document.getElementById('textoBtnGuardarVinculoFamiliar');
const iconoBtnGuardarVinculoFamiliar = document.getElementById('iconoBtnGuardarVinculoFamiliar');
const btnGuardarVinculoFamiliar = document.getElementById('btnGuardarVinculoFamiliar');
const mensajeFormularioVinculoFamiliar = document.getElementById('mensajeFormularioVinculoFamiliar');
const errorVinculoFamiliarDescripcion = document.getElementById('errorVinculoFamiliarDescripcion');

const modalEstadoVinculoFamiliar = document.getElementById('modalEstadoVinculoFamiliar');
const btnCerrarModalEstadoVinculoFamiliar = document.getElementById('btnCerrarModalEstadoVinculoFamiliar');
const btnCancelarEstadoVinculoFamiliar = document.getElementById('btnCancelarEstadoVinculoFamiliar');
const btnConfirmarEstadoVinculoFamiliar = document.getElementById('btnConfirmarEstadoVinculoFamiliar');
const descripcionModalEstadoVinculoFamiliar = document.getElementById('descripcionModalEstadoVinculoFamiliar');
const ayudaModalEstadoVinculoFamiliar = document.getElementById('ayudaModalEstadoVinculoFamiliar');
const iconoModalEstadoVinculoFamiliar = document.getElementById('iconoModalEstadoVinculoFamiliar');
const vinculoFamiliarEstadoId = document.getElementById('vinculoFamiliarEstadoId');
const vinculoFamiliarNuevoEstado = document.getElementById('vinculoFamiliarNuevoEstado');
const mensajeEstadoVinculoFamiliar = document.getElementById('mensajeEstadoVinculoFamiliar');
const textoBtnConfirmarEstadoVinculoFamiliar = document.getElementById('textoBtnConfirmarEstadoVinculoFamiliar');

const modalEliminarVinculoFamiliar = document.getElementById('modalEliminarVinculoFamiliar');
const btnCerrarModalEliminarVinculoFamiliar = document.getElementById('btnCerrarModalEliminarVinculoFamiliar');
const btnCancelarEliminarVinculoFamiliar = document.getElementById('btnCancelarEliminarVinculoFamiliar');
const btnConfirmarEliminarVinculoFamiliar = document.getElementById('btnConfirmarEliminarVinculoFamiliar');
const descripcionModalEliminarVinculoFamiliar = document.getElementById('descripcionModalEliminarVinculoFamiliar');
const vinculoFamiliarEliminarId = document.getElementById('vinculoFamiliarEliminarId');
const mensajeEliminarVinculoFamiliar = document.getElementById('mensajeEliminarVinculoFamiliar');
const textoBtnConfirmarEliminarVinculoFamiliar = document.getElementById('textoBtnConfirmarEliminarVinculoFamiliar');

let focoAntesModalVinculo = null;
let focoAntesModalEstadoVinculo = null;
let focoAntesModalEliminarVinculo = null;

inicializarVinculoFamiliar();

function inicializarVinculoFamiliar() {
    cargarVinculosFamiliares();
    configurarEventosVinculoFamiliar();
}

function configurarEventosVinculoFamiliar() {
    document.addEventListener('click', controlarClickPaginacionVinculosFamiliares);
    buscarVinculoFamiliarInput?.addEventListener('input', () => {
        paginaActualVinculosFamiliares = 1;
        aplicarFiltrosVinculoFamiliar();
    });
    filtrarEstadoVinculoFamiliarSelect?.addEventListener('change', () => {
        paginaActualVinculosFamiliares = 1;
        aplicarFiltrosVinculoFamiliar();
    });
    btnLimpiarFiltrosVinculoFamiliar?.addEventListener('click', limpiarFiltrosVinculoFamiliar);
    registrosPorPaginaVinculosFamiliaresSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaVinculosFamiliares);
    registrosPorPaginaVinculosFamiliaresInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaVinculosFamiliares);
    btnNuevoVinculoFamiliar?.addEventListener('click', abrirModalNuevoVinculoFamiliar);
    btnCerrarModalVinculoFamiliar?.addEventListener('click', cerrarModalVinculoFamiliar);
    btnCancelarVinculoFamiliar?.addEventListener('click', cerrarModalVinculoFamiliar);
    modalVinculoFamiliar?.addEventListener('click', (event) => {
        if (event.target.closest('[data-close-modal="vinculo-familiar"]')) cerrarModalVinculoFamiliar();
    });
    formVinculoFamiliar?.addEventListener('submit', manejarSubmitVinculoFamiliar);
    vinculoFamiliarDescripcion?.addEventListener('input', () => {
        vinculoFamiliarDescripcion.classList.remove('is-invalid');
        errorVinculoFamiliarDescripcion.textContent = '';
    });

    btnCerrarModalEstadoVinculoFamiliar?.addEventListener('click', cerrarModalEstadoVinculoFamiliar);
    btnCancelarEstadoVinculoFamiliar?.addEventListener('click', cerrarModalEstadoVinculoFamiliar);
    btnConfirmarEstadoVinculoFamiliar?.addEventListener('click', confirmarCambioEstadoVinculoFamiliar);
    modalEstadoVinculoFamiliar?.addEventListener('click', (event) => {
        if (event.target.closest('[data-close-modal="estado-vinculo-familiar"]')) cerrarModalEstadoVinculoFamiliar();
    });

    btnCerrarModalEliminarVinculoFamiliar?.addEventListener('click', cerrarModalEliminarVinculoFamiliar);
    btnCancelarEliminarVinculoFamiliar?.addEventListener('click', cerrarModalEliminarVinculoFamiliar);
    btnConfirmarEliminarVinculoFamiliar?.addEventListener('click', confirmarEliminacionVinculoFamiliar);
    modalEliminarVinculoFamiliar?.addEventListener('click', (event) => {
        if (event.target.closest('[data-close-modal="eliminar-vinculo-familiar"]')) cerrarModalEliminarVinculoFamiliar();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            if (modalEliminarVinculoFamiliar && !modalEliminarVinculoFamiliar.hidden) {
                cerrarModalEliminarVinculoFamiliar();
                return;
            }
            if (modalEstadoVinculoFamiliar && !modalEstadoVinculoFamiliar.hidden) {
                cerrarModalEstadoVinculoFamiliar();
                return;
            }
            if (modalVinculoFamiliar && !modalVinculoFamiliar.hidden) {
                cerrarModalVinculoFamiliar();
            }
        }
    });
}

async function cargarVinculosFamiliares() {
    mostrarEstadoCargaVinculoFamiliar();

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/vinculo_familiar?action=listar`;
        const respuesta = await fetch(endpoint, {
            method: 'GET',
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los vínculos familiares.');
        }

        registrosVinculoFamiliar.length = 0;
        const datos = Array.isArray(resultado.data) ? resultado.data : [];
        datos.forEach((item) => registrosVinculoFamiliar.push(item));
        aplicarFiltrosVinculoFamiliar();
    } catch (error) {
        console.error('Error al cargar vínculos familiares:', error);
        tablaVinculosFamiliaresBody.innerHTML = `
            <tr>
                <td colspan="4" class="maintenance-table-empty">
                    <i class="fa-regular fa-circle-xmark" aria-hidden="true"></i>
                    <span>${escaparHtml(error.message || 'No se pudieron cargar los vínculos.')}</span>
                </td>
            </tr>
        `;
        totalVinculosFamiliares.textContent = 'Error al consultar vínculos';
        resumenVinculosFamiliares.textContent = 'No se pudo cargar la información.';
    }
}

function limpiarFiltrosVinculoFamiliar() {
    if (buscarVinculoFamiliarInput) buscarVinculoFamiliarInput.value = '';
    if (filtrarEstadoVinculoFamiliarSelect) filtrarEstadoVinculoFamiliarSelect.value = '';

    paginaActualVinculosFamiliares = 1;
    aplicarFiltrosVinculoFamiliar();
}

function aplicarFiltrosVinculoFamiliar() {
    const textoBusqueda = normalizarTexto(buscarVinculoFamiliarInput?.value ?? '');
    const estadoSeleccionado = String(filtrarEstadoVinculoFamiliarSelect?.value ?? '');
    const filtrados = registrosVinculoFamiliar.filter((registro) => {
        const texto = normalizarTexto(registro.descripcion || '');
        const coincideBusqueda = textoBusqueda === '' || texto.includes(textoBusqueda);
        const coincideEstado = estadoSeleccionado === '' || String(registro.estado) === estadoSeleccionado;
        return coincideBusqueda && coincideEstado;
    });
    vinculosFamiliaresFiltradosActuales = filtrados;

    const totalPaginas = obtenerTotalPaginasVinculosFamiliares();

    if (paginaActualVinculosFamiliares > totalPaginas) {
        paginaActualVinculosFamiliares = Math.max(totalPaginas, 1);
    }

    renderizarPaginaVinculosFamiliares();
}

function controlarCambioRegistrosPorPaginaVinculosFamiliares(evento) {
    const valor = String(evento?.target?.value ?? registrosPorPaginaVinculosFamiliaresSelect?.value ?? 'todos');

    registrosPorPaginaVinculosFamiliares = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaVinculosFamiliaresSelect) registrosPorPaginaVinculosFamiliaresSelect.value = valor;
    if (registrosPorPaginaVinculosFamiliaresInferiorSelect) registrosPorPaginaVinculosFamiliaresInferiorSelect.value = valor;

    paginaActualVinculosFamiliares = 1;

    renderizarPaginaVinculosFamiliares();
}

function renderizarPaginaVinculosFamiliares() {
    const totalResultados = vinculosFamiliaresFiltradosActuales.length;
    const totalPaginas = obtenerTotalPaginasVinculosFamiliares();

    if (paginaActualVinculosFamiliares > totalPaginas) {
        paginaActualVinculosFamiliares = Math.max(totalPaginas, 1);
    }

    let registrosPagina = vinculosFamiliaresFiltradosActuales;

    if (registrosPorPaginaVinculosFamiliares !== 'todos') {
        const limite = Number(registrosPorPaginaVinculosFamiliares);
        const inicio = (paginaActualVinculosFamiliares - 1) * limite;
        registrosPagina = vinculosFamiliaresFiltradosActuales.slice(inicio, inicio + limite);
    }

    renderizarVinculosFamiliares(registrosPagina);
    actualizarContadoresVinculoFamiliar(totalResultados, registrosVinculoFamiliar.length);
    renderizarPaginacionVinculosFamiliares(totalPaginas);
}

function obtenerTotalPaginasVinculosFamiliares() {
    if (registrosPorPaginaVinculosFamiliares === 'todos') return 1;

    const limite = Number(registrosPorPaginaVinculosFamiliares);
    if (limite <= 0) return 1;

    return Math.max(1, Math.ceil(vinculosFamiliaresFiltradosActuales.length / limite));
}

function cambiarPaginaVinculosFamiliares(pagina) {
    const totalPaginas = obtenerTotalPaginasVinculosFamiliares();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualVinculosFamiliares) return;

    paginaActualVinculosFamiliares = pagina;
    renderizarPaginaVinculosFamiliares();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionVinculosFamiliares(totalPaginas) {
    const contenedorSuperior = document.getElementById('paginacionVinculosFamiliaresSuperior');
    const contenedorInferior = document.getElementById('paginacionVinculosFamiliaresInferior');
    const html = crearControlesPaginacionVinculosFamiliares(totalPaginas);

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionVinculosFamiliares(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesVinculosFamiliares(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return `<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>`;
        }

        const activa = Number(pagina) === paginaActualVinculosFamiliares;

        return `<button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}" data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}>${pagina}</button>`;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualVinculosFamiliares - 1}" aria-label="Página anterior" title="Página anterior" ${paginaActualVinculosFamiliares <= 1 ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>
        ${botones}
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualVinculosFamiliares + 1}" aria-label="Página siguiente" title="Página siguiente" ${paginaActualVinculosFamiliares >= paginasDisponibles ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
    `;
}

function obtenerPaginasVisiblesVinculosFamiliares(totalPaginas) {
    if (totalPaginas <= 5) {
        return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    }

    if (paginaActualVinculosFamiliares <= 3) {
        return [1, 2, 3, '...', totalPaginas];
    }

    if (paginaActualVinculosFamiliares >= totalPaginas - 2) {
        return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    }

    return [1, '...', paginaActualVinculosFamiliares, '...', totalPaginas];
}

function controlarClickPaginacionVinculosFamiliares(evento) {
    const boton = evento.target.closest('[data-pagination-page]');
    if (!boton || boton.disabled) return;

    const pagina = Number(boton.dataset.paginationPage);
    cambiarPaginaVinculosFamiliares(pagina);
}

function renderizarVinculosFamiliares(registros) {
    if (!tablaVinculosFamiliaresBody) return;
    if (registros.length === 0) {
        tablaVinculosFamiliaresBody.innerHTML = `
            <tr>
                <td colspan="4" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron vínculos.</span>
                </td>
            </tr>
        `;
        return;
    }
    tablaVinculosFamiliaresBody.innerHTML = registros.map((registro) => crearFilaVinculoFamiliar(registro)).join('');
}

function crearFilaVinculoFamiliar(registro) {
    const activa = String(registro.estado) === '1';
    const accionEstado = activa ? 'Desactivar' : 'Activar';
    const iconoEstado = activa ? 'fa-solid fa-ban' : 'fa-solid fa-check';
    const claseEstado = activa ? 'status-badge--active' : 'status-badge--inactive';
    const descripcion = escaparHtml(registro.descripcion || '—');
    return `
        <tr>
            <td>${escaparHtml(String(registro.id))}</td>
            <td class="category-name">${descripcion}</td>
            <td><span class="status-badge ${claseEstado}">${activa ? 'Activo' : 'Inactivo'}</span></td>
            <td class="column-actions">
                <div class="row-actions row-actions--inline">
                    <button type="button" class="row-actions-button" data-action="editar-vinculo" data-id="${registro.id}" title="Editar vínculo" aria-label="Editar ${descripcion}">
                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="row-actions-button ${activa ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}" data-action="estado-vinculo" data-id="${registro.id}" title="${accionEstado}" aria-label="${accionEstado} ${descripcion}">
                        <i class="${iconoEstado}" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar-vinculo" data-id="${registro.id}" title="Eliminar vínculo" aria-label="Eliminar ${descripcion}">
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    </button>
                </div>
            </td>
        </tr>
    `;
}

document.addEventListener('click', (event) => {
    const accion = event.target.closest('[data-action]');
    if (!accion) {
        cerrarTodosLosMenusVinculoFamiliar();
        return;
    }
    const id = Number(accion.dataset.id);
    const action = accion.dataset.action;
    if (action === 'abrir-menu-vinculo') {
        event.stopPropagation();
        alternarMenuVinculoFamiliar(id, accion);
        return;
    }
    if (action === 'editar-vinculo') {
        cerrarTodosLosMenusVinculoFamiliar();
        abrirModalEditarVinculoFamiliar(id);
        return;
    }
    if (action === 'estado-vinculo') {
        cerrarTodosLosMenusVinculoFamiliar();
        abrirModalCambioEstadoVinculoFamiliar(id);
        return;
    }
    if (action === 'eliminar-vinculo') {
        cerrarTodosLosMenusVinculoFamiliar();
        abrirModalEliminarVinculoFamiliar(id);
    }
});

function alternarMenuVinculoFamiliar(id, boton) {
    const menu = document.querySelector(`[data-menu-id="${id}"]`);
    if (!menu) return;
    const abierto = menu.classList.contains('is-open');
    cerrarTodosLosMenusVinculoFamiliar();
    if (abierto) return;
    menu.classList.add('is-open');
    menu.setAttribute('aria-hidden', 'false');
    boton.setAttribute('aria-expanded', 'true');
}

function cerrarTodosLosMenusVinculoFamiliar() {
    document.querySelectorAll('.row-actions-menu.is-open').forEach((menu) => {
        menu.classList.remove('is-open');
        menu.setAttribute('aria-hidden', 'true');
    });
    document.querySelectorAll('.row-actions-button[aria-expanded="true"]').forEach((boton) => {
        boton.setAttribute('aria-expanded', 'false');
    });
}

function abrirModalNuevoVinculoFamiliar() {
    focoAntesModalVinculo = document.activeElement;
    formVinculoFamiliar.reset();
    limpiarErroresVinculoFamiliar();
    modoFormularioVinculoFamiliar.value = 'crear';
    vinculoFamiliarId.value = '';
    tituloModalVinculoFamiliar.textContent = 'Nuevo vínculo';
    descripcionModalVinculoFamiliar.textContent = 'Completa los datos del vínculo familiar.';
    cambiarEstadoBotonGuardar(false);
    modalVinculoFamiliar.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    setTimeout(() => vinculoFamiliarDescripcion?.focus(), 0);
}

function abrirModalEditarVinculoFamiliar(id) {
    const registro = obtenerVinculoFamiliarPorId(id);
    if (!registro) return;
    focoAntesModalVinculo = document.activeElement;
    formVinculoFamiliar.reset();
    limpiarErroresVinculoFamiliar();
    modoFormularioVinculoFamiliar.value = 'editar';
    vinculoFamiliarId.value = String(registro.id);
    vinculoFamiliarDescripcion.value = registro.descripcion ?? '';
    tituloModalVinculoFamiliar.textContent = 'Editar vínculo';
    descripcionModalVinculoFamiliar.textContent = 'Actualiza la descripción del vínculo seleccionado.';
    cambiarEstadoBotonGuardar(false);
    modalVinculoFamiliar.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    setTimeout(() => vinculoFamiliarDescripcion?.focus(), 0);
}

function cerrarModalVinculoFamiliar() {
    modalVinculoFamiliar.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarErroresVinculoFamiliar();
    if (focoAntesModalVinculo instanceof HTMLElement) focoAntesModalVinculo.focus();
}

function manejarSubmitVinculoFamiliar(event) {
    event.preventDefault();
    limpiarErroresVinculoFamiliar();

    const descripcion = String(vinculoFamiliarDescripcion?.value ?? '').replace(/\s+/g, ' ').trim();
    if (!descripcion) {
        mostrarErrorVinculoFamiliar(vinculoFamiliarDescripcion, errorVinculoFamiliarDescripcion, 'Ingresa la descripción del vínculo.');
        mostrarMensajeFormularioVinculoFamiliar('Revisa los campos señalados.');
        return;
    }

    const registro = {
        id: Number(vinculoFamiliarId.value || Date.now()),
        descripcion,
        estado: 1
    };

    if (modoFormularioVinculoFamiliar.value === 'editar') {
        const pos = registrosVinculoFamiliar.findIndex((item) => Number(item.id) === Number(registro.id));
        if (pos >= 0) registrosVinculoFamiliar[pos] = { ...registrosVinculoFamiliar[pos], ...registro };
    } else {
        registrosVinculoFamiliar.push(registro);
    }

    cerrarModalVinculoFamiliar();
    aplicarFiltrosVinculoFamiliar();
}

function mostrarErrorVinculoFamiliar(input, contenedor, mensaje) {
    input?.classList.add('is-invalid');
    if (contenedor) contenedor.textContent = mensaje;
}

function limpiarErroresVinculoFamiliar() {
    vinculoFamiliarDescripcion?.classList.remove('is-invalid');
    if (errorVinculoFamiliarDescripcion) errorVinculoFamiliarDescripcion.textContent = '';
    if (mensajeFormularioVinculoFamiliar) {
        mensajeFormularioVinculoFamiliar.textContent = '';
        mensajeFormularioVinculoFamiliar.hidden = true;
    }
}

function mostrarMensajeFormularioVinculoFamiliar(mensaje) {
    mensajeFormularioVinculoFamiliar.textContent = mensaje;
    mensajeFormularioVinculoFamiliar.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarVinculoFamiliar) return;

    btnGuardarVinculoFamiliar.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título del
    // modal, así que el botón no repite el nombre del vínculo.
    const texto = guardando ? 'Guardando...' : 'Aceptar';

    if (textoBtnGuardarVinculoFamiliar) textoBtnGuardarVinculoFamiliar.textContent = texto;
    btnGuardarVinculoFamiliar.setAttribute('title', texto);

    if (iconoBtnGuardarVinculoFamiliar) {
        iconoBtnGuardarVinculoFamiliar.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

function abrirModalCambioEstadoVinculoFamiliar(id) {
    const registro = obtenerVinculoFamiliarPorId(id);
    if (!registro) return;
    focoAntesModalEstadoVinculo = document.activeElement;
    const nuevoEstado = String(registro.estado) === '1' ? '0' : '1';
    const accion = String(registro.estado) === '1' ? 'Desactivar' : 'Activar';
    vinculoFamiliarEstadoId.value = String(registro.id);
    vinculoFamiliarNuevoEstado.value = nuevoEstado;
    descripcionModalEstadoVinculoFamiliar.textContent = `¿Deseas ${accion.toLowerCase()} el vínculo "${registro.descripcion}"?`;
    ayudaModalEstadoVinculoFamiliar.textContent = String(registro.estado) === '1' ? 'El vínculo dejará de estar disponible para nuevos usos.' : 'El vínculo volverá a estar disponible.';
    textoBtnConfirmarEstadoVinculoFamiliar.textContent = accion;
    modalEstadoVinculoFamiliar.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    setTimeout(() => btnConfirmarEstadoVinculoFamiliar?.focus(), 0);
}

function cerrarModalEstadoVinculoFamiliar() {
    modalEstadoVinculoFamiliar.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    if (focoAntesModalEstadoVinculo instanceof HTMLElement) focoAntesModalEstadoVinculo.focus();
}

function confirmarCambioEstadoVinculoFamiliar() {
    const id = Number(vinculoFamiliarEstadoId.value || 0);
    const registro = obtenerVinculoFamiliarPorId(id);
    if (!registro) return;
    registro.estado = String(registro.estado) === '1' ? 0 : 1;
    cerrarModalEstadoVinculoFamiliar();
    aplicarFiltrosVinculoFamiliar();
}

function abrirModalEliminarVinculoFamiliar(id) {
    const registro = obtenerVinculoFamiliarPorId(id);
    if (!registro) return;
    focoAntesModalEliminarVinculo = document.activeElement;
    vinculoFamiliarEliminarId.value = String(registro.id);
    descripcionModalEliminarVinculoFamiliar.textContent = `¿Deseas eliminar permanentemente el vínculo "${registro.descripcion}"?`;
    modalEliminarVinculoFamiliar.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    setTimeout(() => btnConfirmarEliminarVinculoFamiliar?.focus(), 0);
}

function cerrarModalEliminarVinculoFamiliar() {
    modalEliminarVinculoFamiliar.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    if (focoAntesModalEliminarVinculo instanceof HTMLElement) focoAntesModalEliminarVinculo.focus();
}

function confirmarEliminacionVinculoFamiliar() {
    const id = Number(vinculoFamiliarEliminarId.value || 0);
    const index = registrosVinculoFamiliar.findIndex((item) => Number(item.id) === id);
    if (index < 0) return;
    registrosVinculoFamiliar.splice(index, 1);
    cerrarModalEliminarVinculoFamiliar();
    aplicarFiltrosVinculoFamiliar();
}

function obtenerVinculoFamiliarPorId(id) {
    return registrosVinculoFamiliar.find((item) => Number(item.id) === Number(id)) || null;
}

function actualizarContadoresVinculoFamiliar(cantidadFiltrada, cantidadTotal) {
    totalVinculosFamiliares.textContent = cantidadFiltrada === 1 ? 'Se encontró 1 vínculo.' : `Se encontraron ${cantidadFiltrada} vínculos.`;

    if (cantidadFiltrada === 0) {
        resumenVinculosFamiliares.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaVinculosFamiliares === 'todos') {
        resumenVinculosFamiliares.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaVinculosFamiliares);
    const inicio = (paginaActualVinculosFamiliares - 1) * limite + 1;
    const fin = Math.min(paginaActualVinculosFamiliares * limite, cantidadFiltrada);

    resumenVinculosFamiliares.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

function mostrarEstadoCargaVinculoFamiliar() {
    tablaVinculosFamiliaresBody.innerHTML = `
        <tr>
            <td colspan="4" class="maintenance-table-empty">
                <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                <span>Cargando vínculos...</span>
            </td>
        </tr>
    `;
    totalVinculosFamiliares.textContent = 'Consultando vínculos...';
    resumenVinculosFamiliares.textContent = 'Cargando registros...';
}

function normalizarTexto(valor) {
    return String(valor ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim().toLowerCase();
}
})();
