'use strict';

const registrosDatosGenerales = [];

let datosGeneralesFiltradosActuales = [];
let paginaActualDatosGenerales = 1;
let registrosPorPaginaDatosGenerales = 'todos';

const tablaDatosGeneralesBody = document.getElementById('tablaDatosGeneralesBody');
const totalDatosGenerales = document.getElementById('totalDatosGenerales');
const resumenDatosGenerales = document.getElementById('resumenDatosGenerales');
const buscarDatosGeneralesInput = document.getElementById('buscarDatosGenerales');
const filtrarEstadoDatosGeneralesSelect = document.getElementById('filtrarEstadoDatosGenerales');
const btnLimpiarFiltrosDatosGenerales = document.getElementById('btnLimpiarFiltrosDatosGenerales');
const registrosPorPaginaDatosGeneralesSelect = document.getElementById('registrosPorPaginaDatosGenerales');
const registrosPorPaginaDatosGeneralesInferiorSelect = document.getElementById('registrosPorPaginaDatosGeneralesInferior');
const paginacionDatosGeneralesSuperior = document.getElementById('paginacionDatosGeneralesSuperior');
const paginacionDatosGeneralesInferior = document.getElementById('paginacionDatosGeneralesInferior');
const btnNuevaDatosGenerales = document.getElementById('btnNuevaDatosGenerales');
const modalDatosGenerales = document.getElementById('modalDatosGenerales');
const formDatosGenerales = document.getElementById('formDatosGenerales');
const btnCerrarModalDatosGenerales = document.getElementById('btnCerrarModalDatosGenerales');
const btnCancelarDatosGenerales = document.getElementById('btnCancelarDatosGenerales');
const tituloModalDatosGenerales = document.getElementById('tituloModalDatosGenerales');
const descripcionModalDatosGenerales = document.getElementById('descripcionModalDatosGenerales');
const modoFormularioDatosGenerales = document.getElementById('modoFormularioDatosGenerales');
const datosGeneralesId = document.getElementById('datosGeneralesId');
const datosGeneralesRazonSocial = document.getElementById('datosGeneralesRazonSocial');
const datosGeneralesEmail = document.getElementById('datosGeneralesEmail');
const textoBtnGuardarDatosGenerales = document.getElementById('textoBtnGuardarDatosGenerales');
const btnGuardarDatosGenerales = document.getElementById('btnGuardarDatosGenerales');
const mensajeFormularioDatosGenerales = document.getElementById('mensajeFormularioDatosGenerales');
const errorDatosGeneralesRazonSocial = document.getElementById('errorDatosGeneralesRazonSocial');
const errorDatosGeneralesEmail = document.getElementById('errorDatosGeneralesEmail');

const modalEstadoDatosGenerales = document.getElementById('modalEstadoDatosGenerales');
const btnCerrarModalEstadoDatosGenerales = document.getElementById('btnCerrarModalEstadoDatosGenerales');
const btnCancelarEstadoDatosGenerales = document.getElementById('btnCancelarEstadoDatosGenerales');
const btnConfirmarEstadoDatosGenerales = document.getElementById('btnConfirmarEstadoDatosGenerales');
const descripcionModalEstadoDatosGenerales = document.getElementById('descripcionModalEstadoDatosGenerales');
const ayudaModalEstadoDatosGenerales = document.getElementById('ayudaModalEstadoDatosGenerales');
const iconoModalEstadoDatosGenerales = document.getElementById('iconoModalEstadoDatosGenerales');
const datosGeneralesEstadoId = document.getElementById('datosGeneralesEstadoId');
const datosGeneralesNuevoEstado = document.getElementById('datosGeneralesNuevoEstado');
const mensajeEstadoDatosGenerales = document.getElementById('mensajeEstadoDatosGenerales');
const textoBtnConfirmarEstadoDatosGenerales = document.getElementById('textoBtnConfirmarEstadoDatosGenerales');

const modalEliminarDatosGenerales = document.getElementById('modalEliminarDatosGenerales');
const btnCerrarModalEliminarDatosGenerales = document.getElementById('btnCerrarModalEliminarDatosGenerales');
const btnCancelarEliminarDatosGenerales = document.getElementById('btnCancelarEliminarDatosGenerales');
const btnConfirmarEliminarDatosGenerales = document.getElementById('btnConfirmarEliminarDatosGenerales');
const descripcionModalEliminarDatosGenerales = document.getElementById('descripcionModalEliminarDatosGenerales');
const datosGeneralesEliminarId = document.getElementById('datosGeneralesEliminarId');
const mensajeEliminarDatosGenerales = document.getElementById('mensajeEliminarDatosGenerales');
const textoBtnConfirmarEliminarDatosGenerales = document.getElementById('textoBtnConfirmarEliminarDatosGenerales');

let focoAntesModal = null;
let focoAntesModalEstado = null;
let focoAntesModalEliminar = null;

inicializarDatosGenerales();

function inicializarDatosGenerales() {
    cargarDatosGenerales();
    configurarEventos();
}

function configurarEventos() {
    document.addEventListener('click', controlarClickPaginacionDatosGenerales);
    buscarDatosGeneralesInput?.addEventListener('input', () => {
        paginaActualDatosGenerales = 1;
        aplicarFiltros();
    });
    filtrarEstadoDatosGeneralesSelect?.addEventListener('change', () => {
        paginaActualDatosGenerales = 1;
        aplicarFiltros();
    });
    btnLimpiarFiltrosDatosGenerales?.addEventListener('click', limpiarFiltrosDatosGenerales);
    registrosPorPaginaDatosGeneralesSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaDatosGenerales);
    registrosPorPaginaDatosGeneralesInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaDatosGenerales);
    btnNuevaDatosGenerales?.addEventListener('click', abrirModalNuevaDatosGenerales);
    btnCerrarModalDatosGenerales?.addEventListener('click', cerrarModalDatosGenerales);
    btnCancelarDatosGenerales?.addEventListener('click', cerrarModalDatosGenerales);
    modalDatosGenerales?.addEventListener('click', (event) => {
        if (event.target.closest('[data-close-modal="datos-generales"]')) {
            cerrarModalDatosGenerales();
        }
    });
    formDatosGenerales?.addEventListener('submit', manejarSubmitDatosGenerales);
    datosGeneralesRazonSocial?.addEventListener('input', () => {
        datosGeneralesRazonSocial.classList.remove('is-invalid');
        errorDatosGeneralesRazonSocial.textContent = '';
    });
    datosGeneralesEmail?.addEventListener('input', () => {
        datosGeneralesEmail.classList.remove('is-invalid');
        errorDatosGeneralesEmail.textContent = '';
    });

    btnCerrarModalEstadoDatosGenerales?.addEventListener('click', cerrarModalEstadoDatosGenerales);
    btnCancelarEstadoDatosGenerales?.addEventListener('click', cerrarModalEstadoDatosGenerales);
    btnConfirmarEstadoDatosGenerales?.addEventListener('click', confirmarCambioEstadoDatosGenerales);
    modalEstadoDatosGenerales?.addEventListener('click', (event) => {
        if (event.target.closest('[data-close-modal="estado-datos-generales"]')) {
            cerrarModalEstadoDatosGenerales();
        }
    });

    btnCerrarModalEliminarDatosGenerales?.addEventListener('click', cerrarModalEliminarDatosGenerales);
    btnCancelarEliminarDatosGenerales?.addEventListener('click', cerrarModalEliminarDatosGenerales);
    btnConfirmarEliminarDatosGenerales?.addEventListener('click', confirmarEliminacionDatosGenerales);
    modalEliminarDatosGenerales?.addEventListener('click', (event) => {
        if (event.target.closest('[data-close-modal="eliminar-datos-generales"]')) {
            cerrarModalEliminarDatosGenerales();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            if (modalEliminarDatosGenerales && !modalEliminarDatosGenerales.hidden) {
                cerrarModalEliminarDatosGenerales();
                return;
            }
            if (modalEstadoDatosGenerales && !modalEstadoDatosGenerales.hidden) {
                cerrarModalEstadoDatosGenerales();
                return;
            }
            if (modalDatosGenerales && !modalDatosGenerales.hidden) {
                cerrarModalDatosGenerales();
            }
        }
    });
}

async function cargarDatosGenerales() {
    mostrarEstadoCargaDatosGenerales();

    try {
        const endpoint = `${window.basePath}/api/gestion_colegiado/datos_generales.php?action=listar`;
        const respuesta = await fetch(endpoint, {
            method: 'GET',
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los datos generales.');
        }

        registrosDatosGenerales.length = 0;
        const datos = Array.isArray(resultado.data) ? resultado.data : [];
        datos.forEach((item) => registrosDatosGenerales.push(item));
        aplicarFiltros();
    } catch (error) {
        console.error('Error al cargar datos generales:', error);
        tablaDatosGeneralesBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-regular fa-circle-xmark" aria-hidden="true"></i>
                    <span>${escaparHtml(error.message || 'No se pudieron cargar los registros.')}</span>
                </td>
            </tr>
        `;
        totalDatosGenerales.textContent = 'Error al consultar registros';
        resumenDatosGenerales.textContent = 'No se pudo cargar la información.';
    }
}

function limpiarFiltrosDatosGenerales() {
    if (buscarDatosGeneralesInput) buscarDatosGeneralesInput.value = '';
    if (filtrarEstadoDatosGeneralesSelect) filtrarEstadoDatosGeneralesSelect.value = '';

    paginaActualDatosGenerales = 1;
    aplicarFiltros();
}

function aplicarFiltros() {
    const textoBusqueda = normalizarTexto(buscarDatosGeneralesInput?.value ?? '');
    const estadoSeleccionado = String(filtrarEstadoDatosGeneralesSelect?.value ?? '');

    const filtrados = registrosDatosGenerales.filter((registro) => {
        const texto = normalizarTexto(`${registro.razonSocial} ${registro.email} ${registro.telefono}`);
        const coincideBusqueda = textoBusqueda === '' || texto.includes(textoBusqueda);
        const coincideEstado = estadoSeleccionado === '' || String(registro.estado) === estadoSeleccionado;
        return coincideBusqueda && coincideEstado;
    });

    datosGeneralesFiltradosActuales = filtrados;

    const totalPaginas = obtenerTotalPaginasDatosGenerales();

    if (paginaActualDatosGenerales > totalPaginas) {
        paginaActualDatosGenerales = Math.max(totalPaginas, 1);
    }

    renderizarPaginaDatosGenerales();
}

function controlarCambioRegistrosPorPaginaDatosGenerales(evento) {
    const valor = String(evento?.target?.value ?? registrosPorPaginaDatosGeneralesSelect?.value ?? 'todos');

    registrosPorPaginaDatosGenerales = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaDatosGeneralesSelect) registrosPorPaginaDatosGeneralesSelect.value = valor;
    if (registrosPorPaginaDatosGeneralesInferiorSelect) registrosPorPaginaDatosGeneralesInferiorSelect.value = valor;

    paginaActualDatosGenerales = 1;

    renderizarPaginaDatosGenerales();
}

function renderizarPaginaDatosGenerales() {
    const totalResultados = datosGeneralesFiltradosActuales.length;
    const totalPaginas = obtenerTotalPaginasDatosGenerales();

    if (paginaActualDatosGenerales > totalPaginas) {
        paginaActualDatosGenerales = Math.max(totalPaginas, 1);
    }

    let registrosPagina = datosGeneralesFiltradosActuales;

    if (registrosPorPaginaDatosGenerales !== 'todos') {
        const limite = Number(registrosPorPaginaDatosGenerales);
        const inicio = (paginaActualDatosGenerales - 1) * limite;
        registrosPagina = datosGeneralesFiltradosActuales.slice(inicio, inicio + limite);
    }

    renderizarDatosGenerales(registrosPagina);
    actualizarContadoresDatosGenerales(totalResultados, registrosDatosGenerales.length);
    renderizarPaginacionDatosGenerales(totalPaginas);
}

function obtenerTotalPaginasDatosGenerales() {
    if (registrosPorPaginaDatosGenerales === 'todos') return 1;

    const limite = Number(registrosPorPaginaDatosGenerales);
    if (limite <= 0) return 1;

    return Math.max(1, Math.ceil(datosGeneralesFiltradosActuales.length / limite));
}

function cambiarPaginaDatosGenerales(pagina) {
    const totalPaginas = obtenerTotalPaginasDatosGenerales();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualDatosGenerales) return;

    paginaActualDatosGenerales = pagina;
    renderizarPaginaDatosGenerales();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionDatosGenerales(totalPaginas) {
    const contenedorSuperior = document.getElementById('paginacionDatosGeneralesSuperior');
    const contenedorInferior = document.getElementById('paginacionDatosGeneralesInferior');
    const html = crearControlesPaginacionDatosGenerales(totalPaginas);

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionDatosGenerales(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesDatosGenerales(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return `<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>`;
        }

        const activa = Number(pagina) === paginaActualDatosGenerales;

        return `<button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}" data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}>${pagina}</button>`;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualDatosGenerales - 1}" aria-label="Página anterior" title="Página anterior" ${paginaActualDatosGenerales <= 1 ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>
        ${botones}
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualDatosGenerales + 1}" aria-label="Página siguiente" title="Página siguiente" ${paginaActualDatosGenerales >= paginasDisponibles ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
    `;
}

function obtenerPaginasVisiblesDatosGenerales(totalPaginas) {
    if (totalPaginas <= 5) {
        return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    }

    if (paginaActualDatosGenerales <= 3) {
        return [1, 2, 3, '...', totalPaginas];
    }

    if (paginaActualDatosGenerales >= totalPaginas - 2) {
        return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    }

    return [1, '...', paginaActualDatosGenerales, '...', totalPaginas];
}

function controlarClickPaginacionDatosGenerales(evento) {
    const boton = evento.target.closest('[data-pagination-page]');
    if (!boton || boton.disabled) return;

    const pagina = Number(boton.dataset.paginationPage);
    cambiarPaginaDatosGenerales(pagina);
}

function renderizarDatosGenerales(registros) {
    if (!tablaDatosGeneralesBody) return;

    if (registros.length === 0) {
        tablaDatosGeneralesBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron registros.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaDatosGeneralesBody.innerHTML = registros.map((registro) => crearFilaDatosGenerales(registro)).join('');
}

function crearFilaDatosGenerales(registro) {
    const activa = String(registro.estado) === '1';
    const accionEstado = activa ? 'Desactivar' : 'Activar';
    const iconoEstado = activa ? 'fa-solid fa-ban' : 'fa-solid fa-check';
    const claseEstado = activa ? 'status-badge--active' : 'status-badge--inactive';
    const id = escaparHtml(String(registro.id));
    const razon = escaparHtml(registro.razonSocial || 'Sin nombre');
    const email = escaparHtml(registro.email || '—');
    const telefono = escaparHtml(registro.telefono || '—');
    const estadoTexto = activa ? 'Activo' : 'Inactivo';

    return `
        <tr>
            <td>${id}</td>
            <td class="category-name">${razon}</td>
            <td>${email}</td>
            <td>${telefono}</td>
            <td>
                <span class="status-badge ${claseEstado}">${estadoTexto}</span>
            </td>
            <td class="column-actions">
                <div class="row-actions row-actions--inline">
                    <button type="button" class="row-actions-button" data-action="editar-datos" data-id="${id}" title="Editar registro" aria-label="Editar ${razon}">
                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="row-actions-button ${activa ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}" data-action="estado-datos" data-id="${id}" title="${accionEstado}" aria-label="${accionEstado} ${razon}">
                        <i class="${iconoEstado}" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar-datos" data-id="${id}" title="Eliminar registro" aria-label="Eliminar ${razon}">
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
        cerrarTodosLosMenusDatosGenerales();
        return;
    }

    const id = Number(accion.dataset.id);
    const accionName = accion.dataset.action;

    if (accionName === 'abrir-menu-datos') {
        event.stopPropagation();
        alternarMenuDatosGenerales(id, accion);
        return;
    }

    if (accionName === 'editar-datos') {
        cerrarTodosLosMenusDatosGenerales();
        abrirModalEditarDatosGenerales(id);
        return;
    }

    if (accionName === 'estado-datos') {
        cerrarTodosLosMenusDatosGenerales();
        abrirModalCambioEstadoDatosGenerales(id);
        return;
    }

    if (accionName === 'eliminar-datos') {
        cerrarTodosLosMenusDatosGenerales();
        abrirModalEliminarDatosGenerales(id);
    }
});

function alternarMenuDatosGenerales(id, boton) {
    const menu = document.querySelector(`[data-menu-id="${id}"]`);
    if (!menu) return;
    const abierto = menu.classList.contains('is-open');
    cerrarTodosLosMenusDatosGenerales();
    if (abierto) return;
    menu.classList.add('is-open');
    menu.setAttribute('aria-hidden', 'false');
    boton.setAttribute('aria-expanded', 'true');
}

function cerrarTodosLosMenusDatosGenerales() {
    document.querySelectorAll('.row-actions-menu.is-open').forEach((menu) => {
        menu.classList.remove('is-open');
        menu.setAttribute('aria-hidden', 'true');
    });
    document.querySelectorAll('.row-actions-button[aria-expanded="true"]').forEach((boton) => {
        boton.setAttribute('aria-expanded', 'false');
    });
}

function abrirModalNuevaDatosGenerales() {
    focoAntesModal = document.activeElement;
    formDatosGenerales.reset();
    limpiarErroresDatosGenerales();
    modoFormularioDatosGenerales.value = 'crear';
    datosGeneralesId.value = '';
    tituloModalDatosGenerales.textContent = 'Nuevo registro';
    descripcionModalDatosGenerales.textContent = 'Completa los datos del registro.';
    textoBtnGuardarDatosGenerales.textContent = 'Guardar registro';
    modalDatosGenerales.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    setTimeout(() => datosGeneralesRazonSocial?.focus(), 0);
}

function abrirModalEditarDatosGenerales(id) {
    const registro = obtenerDatosGeneralesPorId(id);
    if (!registro) return;
    focoAntesModal = document.activeElement;
    formDatosGenerales.reset();
    limpiarErroresDatosGenerales();
    modoFormularioDatosGenerales.value = 'editar';
    datosGeneralesId.value = String(registro.id);
    datosGeneralesRazonSocial.value = registro.razonSocial ?? '';
    datosGeneralesEmail.value = registro.email ?? '';
    document.getElementById('datosGeneralesTelefono').value = registro.telefono ?? '';
    document.getElementById('datosGeneralesCelular').value = registro.celular ?? '';
    document.getElementById('datosGeneralesHorario').value = registro.horario ?? '';
    tituloModalDatosGenerales.textContent = 'Editar registro';
    descripcionModalDatosGenerales.textContent = 'Actualiza la información del registro seleccionado.';
    textoBtnGuardarDatosGenerales.textContent = 'Guardar cambios';
    modalDatosGenerales.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    setTimeout(() => datosGeneralesRazonSocial?.focus(), 0);
}

function cerrarModalDatosGenerales() {
    modalDatosGenerales.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarErroresDatosGenerales();
    if (focoAntesModal instanceof HTMLElement) focoAntesModal.focus();
}

function manejarSubmitDatosGenerales(event) {
    event.preventDefault();
    limpiarErroresDatosGenerales();

    const razonSocial = String(datosGeneralesRazonSocial?.value ?? '').trim();
    const email = String(datosGeneralesEmail?.value ?? '').trim();
    const telefono = String(document.getElementById('datosGeneralesTelefono')?.value ?? '').trim();
    const celular = String(document.getElementById('datosGeneralesCelular')?.value ?? '').trim();
    const horario = String(document.getElementById('datosGeneralesHorario')?.value ?? '').trim();

    let valido = true;

    if (!razonSocial) {
        mostrarErrorDatosGenerales(datosGeneralesRazonSocial, errorDatosGeneralesRazonSocial, 'Ingresa la razón social.');
        valido = false;
    }

    if (!email) {
        mostrarErrorDatosGenerales(datosGeneralesEmail, errorDatosGeneralesEmail, 'Ingresa un correo electrónico.');
        valido = false;
    } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        mostrarErrorDatosGenerales(datosGeneralesEmail, errorDatosGeneralesEmail, 'Ingresa un email válido.');
        valido = false;
    }

    if (!valido) {
        mostrarMensajeFormularioDatosGenerales('Revisa los campos señalados.');
        return;
    }

    const registro = {
        id: Number(datosGeneralesId.value || Date.now()),
        razonSocial,
        email,
        telefono,
        celular,
        horario,
        estado: 1
    };

    if (modoFormularioDatosGenerales.value === 'editar') {
        const pos = registrosDatosGenerales.findIndex((item) => Number(item.id) === Number(registro.id));
        if (pos >= 0) registrosDatosGenerales[pos] = { ...registrosDatosGenerales[pos], ...registro };
    } else {
        registrosDatosGenerales.push(registro);
    }

    cerrarModalDatosGenerales();
    aplicarFiltros();
}

function mostrarErrorDatosGenerales(input, contenedor, mensaje) {
    input?.classList.add('is-invalid');
    if (contenedor) contenedor.textContent = mensaje;
}

function limpiarErroresDatosGenerales() {
    datosGeneralesRazonSocial?.classList.remove('is-invalid');
    datosGeneralesEmail?.classList.remove('is-invalid');
    errorDatosGeneralesRazonSocial.textContent = '';
    errorDatosGeneralesEmail.textContent = '';
    if (mensajeFormularioDatosGenerales) {
        mensajeFormularioDatosGenerales.textContent = '';
        mensajeFormularioDatosGenerales.hidden = true;
    }
}

function mostrarMensajeFormularioDatosGenerales(mensaje) {
    mensajeFormularioDatosGenerales.textContent = mensaje;
    mensajeFormularioDatosGenerales.hidden = false;
}

function abrirModalCambioEstadoDatosGenerales(id) {
    const registro = obtenerDatosGeneralesPorId(id);
    if (!registro) return;
    focoAntesModalEstado = document.activeElement;
    const nuevoEstado = String(registro.estado) === '1' ? '0' : '1';
    const accion = String(registro.estado) === '1' ? 'Desactivar' : 'Activar';
    datosGeneralesEstadoId.value = String(registro.id);
    datosGeneralesNuevoEstado.value = nuevoEstado;
    descripcionModalEstadoDatosGenerales.textContent = `¿Deseas ${accion.toLowerCase()} el registro "${registro.razonSocial}"?`;
    ayudaModalEstadoDatosGenerales.textContent = String(registro.estado) === '1' ? 'El registro dejará de estar visible para nuevas asignaciones.' : 'El registro volverá a estar disponible.';
    textoBtnConfirmarEstadoDatosGenerales.textContent = accion;
    iconoModalEstadoDatosGenerales.classList.remove('maintenance-confirmation-icon--activate', 'maintenance-confirmation-icon--deactivate');
    iconoModalEstadoDatosGenerales.classList.add(String(nuevoEstado) === '1' ? 'maintenance-confirmation-icon--activate' : 'maintenance-confirmation-icon--deactivate');
    iconoModalEstadoDatosGenerales.innerHTML = `<i class="fa-solid ${String(nuevoEstado) === '1' ? 'fa-circle-check' : 'fa-circle-exclamation'}" aria-hidden="true"></i>`;
    modalEstadoDatosGenerales.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    setTimeout(() => btnConfirmarEstadoDatosGenerales?.focus(), 0);
}

function cerrarModalEstadoDatosGenerales() {
    modalEstadoDatosGenerales.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    if (focoAntesModalEstado instanceof HTMLElement) focoAntesModalEstado.focus();
}

function confirmarCambioEstadoDatosGenerales() {
    const id = Number(datosGeneralesEstadoId.value || 0);
    const registro = obtenerDatosGeneralesPorId(id);
    if (!registro) return;
    registro.estado = String(registro.estado) === '1' ? 0 : 1;
    cerrarModalEstadoDatosGenerales();
    aplicarFiltros();
}

function abrirModalEliminarDatosGenerales(id) {
    const registro = obtenerDatosGeneralesPorId(id);
    if (!registro) return;
    focoAntesModalEliminar = document.activeElement;
    datosGeneralesEliminarId.value = String(registro.id);
    descripcionModalEliminarDatosGenerales.textContent = `¿Deseas eliminar permanentemente el registro "${registro.razonSocial}"?`;
    modalEliminarDatosGenerales.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    setTimeout(() => btnConfirmarEliminarDatosGenerales?.focus(), 0);
}

function cerrarModalEliminarDatosGenerales() {
    modalEliminarDatosGenerales.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    if (focoAntesModalEliminar instanceof HTMLElement) focoAntesModalEliminar.focus();
}

function confirmarEliminacionDatosGenerales() {
    const id = Number(datosGeneralesEliminarId.value || 0);
    const index = registrosDatosGenerales.findIndex((item) => Number(item.id) === id);
    if (index < 0) return;
    registrosDatosGenerales.splice(index, 1);
    cerrarModalEliminarDatosGenerales();
    aplicarFiltros();
}

function obtenerDatosGeneralesPorId(id) {
    return registrosDatosGenerales.find((item) => Number(item.id) === Number(id)) || null;
}

function actualizarContadoresDatosGenerales(cantidadFiltrada, cantidadTotal) {
    totalDatosGenerales.textContent = cantidadFiltrada === 1 ? 'Se encontró 1 registro.' : `Se encontraron ${cantidadFiltrada} registros.`;

    if (cantidadFiltrada === 0) {
        resumenDatosGenerales.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaDatosGenerales === 'todos') {
        resumenDatosGenerales.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaDatosGenerales);
    const inicio = (paginaActualDatosGenerales - 1) * limite + 1;
    const fin = Math.min(paginaActualDatosGenerales * limite, cantidadFiltrada);

    resumenDatosGenerales.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

function mostrarEstadoCargaDatosGenerales() {
    tablaDatosGeneralesBody.innerHTML = `
        <tr>
            <td colspan="6" class="maintenance-table-empty">
                <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                <span>Cargando registros...</span>
            </td>
        </tr>
    `;
    totalDatosGenerales.textContent = 'Consultando registros...';
    resumenDatosGenerales.textContent = 'Cargando registros...';
}

function normalizarTexto(valor) {
    return String(valor ?? '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').trim().toLowerCase();
}

function escaparHtml(valor) {
    return String(valor ?? '').replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;').replaceAll('"', '&quot;').replaceAll("'", '&#039;');
}

