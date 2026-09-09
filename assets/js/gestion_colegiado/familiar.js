'use strict';

const registrosFamiliares = [];

let familiaresFiltradosActuales = [];
let paginaActualFamiliares = 1;
let registrosPorPaginaFamiliares = 'todos';

const tablaFamiliaresBody = document.getElementById('tablaFamiliaresBody');
const totalFamiliares = document.getElementById('totalFamiliares');
const resumenFamiliares = document.getElementById('resumenFamiliares');
const buscarFamiliarInput = document.getElementById('buscarFamiliar');
const filtrarEstadoFamiliarSelect = document.getElementById('filtrarEstadoFamiliar');
const btnLimpiarFiltrosFamiliar = document.getElementById('btnLimpiarFiltrosFamiliar');
const registrosPorPaginaFamiliaresSelect = document.getElementById('registrosPorPaginaFamiliares');
const registrosPorPaginaFamiliaresInferiorSelect = document.getElementById('registrosPorPaginaFamiliaresInferior');
const paginacionFamiliaresSuperior = document.getElementById('paginacionFamiliaresSuperior');
const paginacionFamiliaresInferior = document.getElementById('paginacionFamiliaresInferior');
const btnNuevoFamiliar = document.getElementById('btnNuevoFamiliar');
const modalFamiliar = document.getElementById('modalFamiliar');
const formFamiliar = document.getElementById('formFamiliar');
const btnCerrarModalFamiliar = document.getElementById('btnCerrarModalFamiliar');
const btnCancelarFamiliar = document.getElementById('btnCancelarFamiliar');
const tituloModalFamiliar = document.getElementById('tituloModalFamiliar');
const descripcionModalFamiliar = document.getElementById('descripcionModalFamiliar');
const modoFormularioFamiliar = document.getElementById('modoFormularioFamiliar');
const familiarId = document.getElementById('familiarId');
const familiarNombre = document.getElementById('familiarNombre');
const familiarVinculo = document.getElementById('familiarVinculo');
const textoBtnGuardarFamiliar = document.getElementById('textoBtnGuardarFamiliar');
const btnGuardarFamiliar = document.getElementById('btnGuardarFamiliar');
const mensajeFormularioFamiliar = document.getElementById('mensajeFormularioFamiliar');
const errorFamiliarNombre = document.getElementById('errorFamiliarNombre');
const errorFamiliarVinculo = document.getElementById('errorFamiliarVinculo');

const modalEstadoFamiliar = document.getElementById('modalEstadoFamiliar');
const btnCerrarModalEstadoFamiliar = document.getElementById('btnCerrarModalEstadoFamiliar');
const btnCancelarEstadoFamiliar = document.getElementById('btnCancelarEstadoFamiliar');
const btnConfirmarEstadoFamiliar = document.getElementById('btnConfirmarEstadoFamiliar');
const descripcionModalEstadoFamiliar = document.getElementById('descripcionModalEstadoFamiliar');
const ayudaModalEstadoFamiliar = document.getElementById('ayudaModalEstadoFamiliar');
const iconoModalEstadoFamiliar = document.getElementById('iconoModalEstadoFamiliar');
const familiarEstadoId = document.getElementById('familiarEstadoId');
const familiarNuevoEstado = document.getElementById('familiarNuevoEstado');
const mensajeEstadoFamiliar = document.getElementById('mensajeEstadoFamiliar');
const textoBtnConfirmarEstadoFamiliar = document.getElementById('textoBtnConfirmarEstadoFamiliar');

const modalEliminarFamiliar = document.getElementById('modalEliminarFamiliar');
const btnCerrarModalEliminarFamiliar = document.getElementById('btnCerrarModalEliminarFamiliar');
const btnCancelarEliminarFamiliar = document.getElementById('btnCancelarEliminarFamiliar');
const btnConfirmarEliminarFamiliar = document.getElementById('btnConfirmarEliminarFamiliar');
const descripcionModalEliminarFamiliar = document.getElementById('descripcionModalEliminarFamiliar');
const familiarEliminarId = document.getElementById('familiarEliminarId');
const mensajeEliminarFamiliar = document.getElementById('mensajeEliminarFamiliar');
const textoBtnConfirmarEliminarFamiliar = document.getElementById('textoBtnConfirmarEliminarFamiliar');

let focoAntesModalFamiliar = null;
let focoAntesModalEstadoFamiliar = null;
let focoAntesModalEliminarFamiliar = null;

inicializarFamiliares();

function inicializarFamiliares() {
    cargarFamiliares();
    configurarEventosFamiliar();
}

function configurarEventosFamiliar() {
    document.addEventListener('click', controlarClickPaginacionFamiliares);
    buscarFamiliarInput?.addEventListener('input', () => {
        paginaActualFamiliares = 1;
        aplicarFiltrosFamiliar();
    });
    filtrarEstadoFamiliarSelect?.addEventListener('change', () => {
        paginaActualFamiliares = 1;
        aplicarFiltrosFamiliar();
    });
    btnLimpiarFiltrosFamiliar?.addEventListener('click', limpiarFiltrosFamiliar);
    registrosPorPaginaFamiliaresSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaFamiliares);
    registrosPorPaginaFamiliaresInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaFamiliares);
    btnNuevoFamiliar?.addEventListener('click', abrirModalNuevoFamiliar);
    btnCerrarModalFamiliar?.addEventListener('click', cerrarModalFamiliar);
    btnCancelarFamiliar?.addEventListener('click', cerrarModalFamiliar);
    modalFamiliar?.addEventListener('click', (event) => {
        if (event.target.closest('[data-close-modal="familiar"]')) cerrarModalFamiliar();
    });
    formFamiliar?.addEventListener('submit', manejarSubmitFamiliar);
    familiarNombre?.addEventListener('input', () => {
        familiarNombre.classList.remove('is-invalid');
        errorFamiliarNombre.textContent = '';
    });
    familiarVinculo?.addEventListener('change', () => {
        familiarVinculo.classList.remove('is-invalid');
        errorFamiliarVinculo.textContent = '';
    });

    btnCerrarModalEstadoFamiliar?.addEventListener('click', cerrarModalEstadoFamiliar);
    btnCancelarEstadoFamiliar?.addEventListener('click', cerrarModalEstadoFamiliar);
    btnConfirmarEstadoFamiliar?.addEventListener('click', confirmarCambioEstadoFamiliar);
    modalEstadoFamiliar?.addEventListener('click', (event) => {
        if (event.target.closest('[data-close-modal="estado-familiar"]')) cerrarModalEstadoFamiliar();
    });

    btnCerrarModalEliminarFamiliar?.addEventListener('click', cerrarModalEliminarFamiliar);
    btnCancelarEliminarFamiliar?.addEventListener('click', cerrarModalEliminarFamiliar);
    btnConfirmarEliminarFamiliar?.addEventListener('click', confirmarEliminacionFamiliar);
    modalEliminarFamiliar?.addEventListener('click', (event) => {
        if (event.target.closest('[data-close-modal="eliminar-familiar"]')) cerrarModalEliminarFamiliar();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            if (modalEliminarFamiliar && !modalEliminarFamiliar.hidden) {
                cerrarModalEliminarFamiliar();
                return;
            }
            if (modalEstadoFamiliar && !modalEstadoFamiliar.hidden) {
                cerrarModalEstadoFamiliar();
                return;
            }
            if (modalFamiliar && !modalFamiliar.hidden) {
                cerrarModalFamiliar();
            }
        }
    });
}

async function cargarFamiliares() {
    mostrarEstadoCargaFamiliares();

    try {
        const endpoint = `${window.basePath}/api/gestion_colegiado/familiares.php?action=listar`;
        const respuesta = await fetch(endpoint, {
            method: 'GET',
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los familiares.');
        }

        registrosFamiliares.length = 0;
        const datos = Array.isArray(resultado.data) ? resultado.data : [];
        datos.forEach((item) => registrosFamiliares.push(item));
        aplicarFiltrosFamiliar();
    } catch (error) {
        console.error('Error al cargar familiares:', error);
        tablaFamiliaresBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-regular fa-circle-xmark" aria-hidden="true"></i>
                    <span>${escaparHtml(error.message || 'No se pudieron cargar los familiares.')}</span>
                </td>
            </tr>
        `;
        totalFamiliares.textContent = 'Error al consultar familiares';
        resumenFamiliares.textContent = 'No se pudo cargar la información.';
    }
}

function limpiarFiltrosFamiliar() {
    if (buscarFamiliarInput) buscarFamiliarInput.value = '';
    if (filtrarEstadoFamiliarSelect) filtrarEstadoFamiliarSelect.value = '';

    paginaActualFamiliares = 1;
    aplicarFiltrosFamiliar();
}

function aplicarFiltrosFamiliar() {
    const textoBusqueda = normalizarTexto(buscarFamiliarInput?.value ?? '');
    const estadoSeleccionado = String(filtrarEstadoFamiliarSelect?.value ?? '');
    const filtrados = registrosFamiliares.filter((registro) => {
        const texto = normalizarTexto(`${registro.nombre} ${registro.vinculo}`);
        const coincideBusqueda = textoBusqueda === '' || texto.includes(textoBusqueda);
        const coincideEstado = estadoSeleccionado === '' || String(registro.estado) === estadoSeleccionado;
        return coincideBusqueda && coincideEstado;
    });
    familiaresFiltradosActuales = filtrados;

    const totalPaginas = obtenerTotalPaginasFamiliares();

    if (paginaActualFamiliares > totalPaginas) {
        paginaActualFamiliares = Math.max(totalPaginas, 1);
    }

    renderizarPaginaFamiliares();
}

function controlarCambioRegistrosPorPaginaFamiliares(evento) {
    const valor = String(evento?.target?.value ?? registrosPorPaginaFamiliaresSelect?.value ?? 'todos');

    registrosPorPaginaFamiliares = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaFamiliaresSelect) registrosPorPaginaFamiliaresSelect.value = valor;
    if (registrosPorPaginaFamiliaresInferiorSelect) registrosPorPaginaFamiliaresInferiorSelect.value = valor;

    paginaActualFamiliares = 1;

    renderizarPaginaFamiliares();
}

function renderizarPaginaFamiliares() {
    const totalResultados = familiaresFiltradosActuales.length;
    const totalPaginas = obtenerTotalPaginasFamiliares();

    if (paginaActualFamiliares > totalPaginas) {
        paginaActualFamiliares = Math.max(totalPaginas, 1);
    }

    let registrosPagina = familiaresFiltradosActuales;

    if (registrosPorPaginaFamiliares !== 'todos') {
        const limite = Number(registrosPorPaginaFamiliares);
        const inicio = (paginaActualFamiliares - 1) * limite;
        registrosPagina = familiaresFiltradosActuales.slice(inicio, inicio + limite);
    }

    renderizarFamiliares(registrosPagina);
    actualizarContadoresFamiliares(totalResultados, registrosFamiliares.length);
    renderizarPaginacionFamiliares(totalPaginas);
}

function obtenerTotalPaginasFamiliares() {
    if (registrosPorPaginaFamiliares === 'todos') return 1;

    const limite = Number(registrosPorPaginaFamiliares);
    if (limite <= 0) return 1;

    return Math.max(1, Math.ceil(familiaresFiltradosActuales.length / limite));
}

function cambiarPaginaFamiliares(pagina) {
    const totalPaginas = obtenerTotalPaginasFamiliares();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualFamiliares) return;

    paginaActualFamiliares = pagina;
    renderizarPaginaFamiliares();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionFamiliares(totalPaginas) {
    const contenedorSuperior = document.getElementById('paginacionFamiliaresSuperior');
    const contenedorInferior = document.getElementById('paginacionFamiliaresInferior');
    const html = crearControlesPaginacionFamiliares(totalPaginas);

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionFamiliares(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesFamiliares(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return `<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>`;
        }

        const activa = Number(pagina) === paginaActualFamiliares;

        return `<button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}" data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}>${pagina}</button>`;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualFamiliares - 1}" aria-label="Página anterior" title="Página anterior" ${paginaActualFamiliares <= 1 ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>
        ${botones}
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualFamiliares + 1}" aria-label="Página siguiente" title="Página siguiente" ${paginaActualFamiliares >= paginasDisponibles ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
    `;
}

function obtenerPaginasVisiblesFamiliares(totalPaginas) {
    if (totalPaginas <= 5) {
        return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    }

    if (paginaActualFamiliares <= 3) {
        return [1, 2, 3, '...', totalPaginas];
    }

    if (paginaActualFamiliares >= totalPaginas - 2) {
        return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    }

    return [1, '...', paginaActualFamiliares, '...', totalPaginas];
}

function controlarClickPaginacionFamiliares(evento) {
    const boton = evento.target.closest('[data-pagination-page]');
    if (!boton || boton.disabled) return;

    const pagina = Number(boton.dataset.paginationPage);
    cambiarPaginaFamiliares(pagina);
}

function renderizarFamiliares(registros) {
    if (!tablaFamiliaresBody) return;
    if (registros.length === 0) {
        tablaFamiliaresBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron familiares.</span>
                </td>
            </tr>
        `;
        return;
    }
    tablaFamiliaresBody.innerHTML = registros.map((registro) => crearFilaFamiliar(registro)).join('');
}

function crearFilaFamiliar(registro) {
    const activa = String(registro.estado) === '1';
    const accionEstado = activa ? 'Desactivar' : 'Activar';
    const iconoEstado = activa ? 'fa-solid fa-ban' : 'fa-solid fa-check';
    const claseEstado = activa ? 'status-badge--active' : 'status-badge--inactive';
    const nombre = escaparHtml(registro.nombre || 'Sin nombre');
    const vinculo = escaparHtml(registro.vinculo || '—');
    return `
        <tr>
            <td>${escaparHtml(String(registro.id))}</td>
            <td class="category-name">${nombre}</td>
            <td>${vinculo}</td>
            <td><span class="status-badge ${claseEstado}">${activa ? 'Activo' : 'Inactivo'}</span></td>
            <td class="column-actions">
                <div class="row-actions row-actions--inline">
                    <button type="button" class="row-actions-button" data-action="editar-familiar" data-id="${registro.id}" title="Editar familiar" aria-label="Editar ${nombre}">
                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="row-actions-button ${activa ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}" data-action="estado-familiar" data-id="${registro.id}" title="${accionEstado}" aria-label="${accionEstado} ${nombre}">
                        <i class="${iconoEstado}" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar-familiar" data-id="${registro.id}" title="Eliminar familiar" aria-label="Eliminar ${nombre}">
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
        cerrarTodosLosMenusFamiliares();
        return;
    }
    const id = Number(accion.dataset.id);
    const action = accion.dataset.action;
    if (action === 'abrir-menu-familiar') {
        event.stopPropagation();
        alternarMenuFamiliar(id, accion);
        return;
    }
    if (action === 'editar-familiar') {
        cerrarTodosLosMenusFamiliares();
        abrirModalEditarFamiliar(id);
        return;
    }
    if (action === 'estado-familiar') {
        cerrarTodosLosMenusFamiliares();
        abrirModalCambioEstadoFamiliar(id);
        return;
    }
    if (action === 'eliminar-familiar') {
        cerrarTodosLosMenusFamiliares();
        abrirModalEliminarFamiliar(id);
    }
});

function alternarMenuFamiliar(id, boton) {
    const menu = document.querySelector(`[data-menu-id="${id}"]`);
    if (!menu) return;
    const abierto = menu.classList.contains('is-open');
    cerrarTodosLosMenusFamiliares();
    if (abierto) return;
    menu.classList.add('is-open');
    menu.setAttribute('aria-hidden', 'false');
    boton.setAttribute('aria-expanded', 'true');
}

function cerrarTodosLosMenusFamiliares() {
    document.querySelectorAll('.row-actions-menu.is-open').forEach((menu) => {
        menu.classList.remove('is-open');
        menu.setAttribute('aria-hidden', 'true');
    });
    document.querySelectorAll('.row-actions-button[aria-expanded="true"]').forEach((boton) => {
        boton.setAttribute('aria-expanded', 'false');
    });
}

function abrirModalNuevoFamiliar() {
    focoAntesModalFamiliar = document.activeElement;
    formFamiliar.reset();
    limpiarErroresFamiliar();
    modoFormularioFamiliar.value = 'crear';
    familiarId.value = '';
    tituloModalFamiliar.textContent = 'Nuevo familiar';
    descripcionModalFamiliar.textContent = 'Completa los datos del familiar.';
    textoBtnGuardarFamiliar.textContent = 'Guardar familiar';
    modalFamiliar.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    setTimeout(() => familiarNombre?.focus(), 0);
}

function abrirModalEditarFamiliar(id) {
    const registro = obtenerFamiliarPorId(id);
    if (!registro) return;
    focoAntesModalFamiliar = document.activeElement;
    formFamiliar.reset();
    limpiarErroresFamiliar();
    modoFormularioFamiliar.value = 'editar';
    familiarId.value = String(registro.id);
    familiarNombre.value = registro.nombre ?? '';
    familiarVinculo.value = obtenerValorVinculo(registro.vinculo) || '';
    tituloModalFamiliar.textContent = 'Editar familiar';
    descripcionModalFamiliar.textContent = 'Actualiza los datos del familiar.';
    textoBtnGuardarFamiliar.textContent = 'Guardar cambios';
    modalFamiliar.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    setTimeout(() => familiarNombre?.focus(), 0);
}

function cerrarModalFamiliar() {
    modalFamiliar.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarErroresFamiliar();
    if (focoAntesModalFamiliar instanceof HTMLElement) focoAntesModalFamiliar.focus();
}

function manejarSubmitFamiliar(event) {
    event.preventDefault();
    limpiarErroresFamiliar();

    const nombre = String(familiarNombre?.value ?? '').replace(/\s+/g, ' ').trim();
    const vinculo = String(familiarVinculo?.value ?? '').trim();
    let valido = true;

    if (!nombre) {
        mostrarErrorFamiliar(familiarNombre, errorFamiliarNombre, 'Ingresa el nombre completo.');
        valido = false;
    }

    if (!vinculo) {
        mostrarErrorFamiliar(familiarVinculo, errorFamiliarVinculo, 'Selecciona un vínculo.');
        valido = false;
    }

    if (!valido) {
        mostrarMensajeFormularioFamiliar('Revisa los campos señalados.');
        return;
    }

    const registro = {
        id: Number(familiarId.value || Date.now()),
        nombre,
        vinculo: obtenerTextoVinculo(vinculo),
        estado: 1
    };

    if (modoFormularioFamiliar.value === 'editar') {
        const pos = registrosFamiliares.findIndex((item) => Number(item.id) === Number(registro.id));
        if (pos >= 0) registrosFamiliares[pos] = { ...registrosFamiliares[pos], ...registro };
    } else {
        registrosFamiliares.push(registro);
    }

    cerrarModalFamiliar();
    aplicarFiltrosFamiliar();
}

function mostrarErrorFamiliar(input, contenedor, mensaje) {
    input?.classList.add('is-invalid');
    if (contenedor) contenedor.textContent = mensaje;
}

function limpiarErroresFamiliar() {
    familiarNombre?.classList.remove('is-invalid');
    familiarVinculo?.classList.remove('is-invalid');
    if (errorFamiliarNombre) errorFamiliarNombre.textContent = '';
    if (errorFamiliarVinculo) errorFamiliarVinculo.textContent = '';
    if (mensajeFormularioFamiliar) {
        mensajeFormularioFamiliar.textContent = '';
        mensajeFormularioFamiliar.hidden = true;
    }
}

function mostrarMensajeFormularioFamiliar(mensaje) {
    mensajeFormularioFamiliar.textContent = mensaje;
    mensajeFormularioFamiliar.hidden = false;
}

function abrirModalCambioEstadoFamiliar(id) {
    const registro = obtenerFamiliarPorId(id);
    if (!registro) return;
    focoAntesModalEstadoFamiliar = document.activeElement;
    const nuevoEstado = String(registro.estado) === '1' ? '0' : '1';
    const accion = String(registro.estado) === '1' ? 'Desactivar' : 'Activar';
    familiarEstadoId.value = String(registro.id);
    familiarNuevoEstado.value = nuevoEstado;
    descripcionModalEstadoFamiliar.textContent = `¿Deseas ${accion.toLowerCase()} al familiar "${registro.nombre}"?`;
    ayudaModalEstadoFamiliar.textContent = String(registro.estado) === '1' ? 'El familiar dejará de estar disponible para nuevas asignaciones.' : 'El familiar volverá a estar activo.';
    textoBtnConfirmarEstadoFamiliar.textContent = accion;
    modalEstadoFamiliar.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    setTimeout(() => btnConfirmarEstadoFamiliar?.focus(), 0);
}

function cerrarModalEstadoFamiliar() {
    modalEstadoFamiliar.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    if (focoAntesModalEstadoFamiliar instanceof HTMLElement) focoAntesModalEstadoFamiliar.focus();
}

function confirmarCambioEstadoFamiliar() {
    const id = Number(familiarEstadoId.value || 0);
    const registro = obtenerFamiliarPorId(id);
    if (!registro) return;
    registro.estado = String(registro.estado) === '1' ? 0 : 1;
    cerrarModalEstadoFamiliar();
    aplicarFiltrosFamiliar();
}

function abrirModalEliminarFamiliar(id) {
    const registro = obtenerFamiliarPorId(id);
    if (!registro) return;
    focoAntesModalEliminarFamiliar = document.activeElement;
    familiarEliminarId.value = String(registro.id);
    descripcionModalEliminarFamiliar.textContent = `¿Deseas eliminar permanentemente al familiar "${registro.nombre}"?`;
    modalEliminarFamiliar.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    setTimeout(() => btnConfirmarEliminarFamiliar?.focus(), 0);
}

function cerrarModalEliminarFamiliar() {
    modalEliminarFamiliar.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    if (focoAntesModalEliminarFamiliar instanceof HTMLElement) focoAntesModalEliminarFamiliar.focus();
}

function confirmarEliminacionFamiliar() {
    const id = Number(familiarEliminarId.value || 0);
    const index = registrosFamiliares.findIndex((item) => Number(item.id) === id);
    if (index < 0) return;
    registrosFamiliares.splice(index, 1);
    cerrarModalEliminarFamiliar();
    aplicarFiltrosFamiliar();
}

function obtenerFamiliarPorId(id) {
    return registrosFamiliares.find((item) => Number(item.id) === Number(id)) || null;
}

function actualizarContadoresFamiliares(cantidadFiltrada, cantidadTotal) {
    totalFamiliares.textContent = cantidadFiltrada === 1 ? 'Se encontró 1 familiar.' : `Se encontraron ${cantidadFiltrada} familiares.`;

    if (cantidadFiltrada === 0) {
        resumenFamiliares.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaFamiliares === 'todos') {
        resumenFamiliares.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaFamiliares);
    const inicio = (paginaActualFamiliares - 1) * limite + 1;
    const fin = Math.min(paginaActualFamiliares * limite, cantidadFiltrada);

    resumenFamiliares.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

function mostrarEstadoCargaFamiliares() {
    tablaFamiliaresBody.innerHTML = `
        <tr>
            <td colspan="5" class="maintenance-table-empty">
                <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                <span>Cargando familiares...</span>
            </td>
        </tr>
    `;
    totalFamiliares.textContent = 'Consultando familiares...';
    resumenFamiliares.textContent = 'Cargando registros...';
}

function normalizarTexto(valor) {
    return String(valor ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim().toLowerCase();
}

function obtenerTextoVinculo(valor) {
    const opciones = {
        '1': 'Padre',
        '2': 'Madre',
        '3': 'Cónyuge',
        '4': 'Hijo',
        '5': 'Otro'
    };
    return opciones[String(valor)] || 'Otro';
}

function obtenerValorVinculo(vinculo) {
    const opciones = {
        'Padre': '1',
        'Madre': '2',
        'Cónyuge': '3',
        'Hijo': '4',
        'Otro': '5'
    };
    return opciones[String(vinculo)] || '';
}

function escaparHtml(valor) {
    return String(valor ?? '').replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;').replaceAll("'", '&#039;');
}

