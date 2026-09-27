'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Formas de pago -- listado plano (sin maestro/detalle, es un catálogo
| simple igual que categorias.js). Consume api/forma_pago.php, que a su
| vez delega en App\Pagos\Services\FormaPagoService (Controller -> Service
| -> Repository).
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/portal-admin/api/pagos/administrar/formas_pago`;

const registrosFormasPago = [];

let formasPagoFiltradasActuales = [];
let paginaActualFormasPago = 1;
let registrosPorPaginaFormasPago = 5;

const tablaFormasPagoBody = document.getElementById('tablaFormasPagoBody');
const totalFormasPago = document.getElementById('totalFormasPago');
const resumenFormasPago = document.getElementById('resumenFormasPago');
const buscarFormaPagoInput = document.getElementById('buscarFormaPago');
const filtrarEstadoFormaPagoSelect = document.getElementById('filtrarEstadoFormaPago');
const btnLimpiarFiltrosFormaPago = document.getElementById('btnLimpiarFiltrosFormaPago');
const registrosPorPaginaFormasPagoSelect = document.getElementById('registrosPorPaginaFormasPago');
const registrosPorPaginaFormasPagoInferiorSelect = document.getElementById('registrosPorPaginaFormasPagoInferior');
const btnNuevaFormaPago = document.getElementById('btnNuevaFormaPago');

const modalFormaPago = document.getElementById('modalFormaPago');
const formFormaPago = document.getElementById('formFormaPago');
const modoFormularioFormaPago = document.getElementById('modoFormularioFormaPago');
const formaPagoCodigo = document.getElementById('formaPagoCodigo');
const formaPagoNombre = document.getElementById('formaPagoNombre');
const tituloModalFormaPago = document.getElementById('tituloModalFormaPago');
const textoBtnGuardarFormaPago = document.getElementById('textoBtnGuardarFormaPago');
const btnGuardarFormaPago = document.getElementById('btnGuardarFormaPago');
const iconoBtnGuardarFormaPago = document.getElementById('iconoBtnGuardarFormaPago');
const mensajeFormularioFormaPago = document.getElementById('mensajeFormularioFormaPago');
const errorFormaPagoCodigo = document.getElementById('errorFormaPagoCodigo');
const errorFormaPagoNombre = document.getElementById('errorFormaPagoNombre');

const modalEstadoFormaPago = document.getElementById('modalEstadoFormaPago');
const descripcionModalEstadoFormaPago = document.getElementById('descripcionModalEstadoFormaPago');
const formaPagoEstadoCodigo = document.getElementById('formaPagoEstadoCodigo');
const mensajeEstadoFormaPago = document.getElementById('mensajeEstadoFormaPago');
const btnConfirmarEstadoFormaPago = document.getElementById('btnConfirmarEstadoFormaPago');
const textoBtnConfirmarEstadoFormaPago = document.getElementById('textoBtnConfirmarEstadoFormaPago');

const modalEliminarFormaPago = document.getElementById('modalEliminarFormaPago');
const descripcionModalEliminarFormaPago = document.getElementById('descripcionModalEliminarFormaPago');
const formaPagoEliminarCodigo = document.getElementById('formaPagoEliminarCodigo');
const mensajeEliminarFormaPago = document.getElementById('mensajeEliminarFormaPago');
const btnConfirmarEliminarFormaPago = document.getElementById('btnConfirmarEliminarFormaPago');
const textoBtnConfirmarEliminarFormaPago = document.getElementById('textoBtnConfirmarEliminarFormaPago');

let focoAntesModalFormaPago = null;

inicializarFormasPago();

function inicializarFormasPago() {
    cargarFormasPago();
    configurarEventosFormaPago();
}

function configurarEventosFormaPago() {
    document.addEventListener('click', controlarClickPaginacionFormasPago);

    buscarFormaPagoInput?.addEventListener('input', () => {
        paginaActualFormasPago = 1;
        aplicarFiltrosFormaPago();
    });

    filtrarEstadoFormaPagoSelect?.addEventListener('change', () => {
        paginaActualFormasPago = 1;
        aplicarFiltrosFormaPago();
    });

    btnLimpiarFiltrosFormaPago?.addEventListener('click', limpiarFiltrosFormaPago);
    registrosPorPaginaFormasPagoSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaFormasPago);
    registrosPorPaginaFormasPagoInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaFormasPago);

    btnNuevaFormaPago?.addEventListener('click', abrirModalNuevaFormaPago);
    document.getElementById('btnCerrarModalFormaPago')?.addEventListener('click', cerrarModalFormaPago);
    document.getElementById('btnCancelarFormaPago')?.addEventListener('click', cerrarModalFormaPago);
    modalFormaPago?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="forma-pago"]')) cerrarModalFormaPago();
    });

    formFormaPago?.addEventListener('submit', manejarSubmitFormaPago);
    formaPagoCodigo?.addEventListener('input', () => {
        formaPagoCodigo.classList.remove('is-invalid');
        errorFormaPagoCodigo.textContent = '';
    });
    formaPagoNombre?.addEventListener('input', () => {
        formaPagoNombre.classList.remove('is-invalid');
        errorFormaPagoNombre.textContent = '';
    });

    document.getElementById('btnCerrarModalEstadoFormaPago')?.addEventListener('click', cerrarModalEstadoFormaPago);
    document.getElementById('btnCancelarEstadoFormaPago')?.addEventListener('click', cerrarModalEstadoFormaPago);
    btnConfirmarEstadoFormaPago?.addEventListener('click', confirmarCambioEstadoFormaPago);
    modalEstadoFormaPago?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="estado-forma-pago"]')) cerrarModalEstadoFormaPago();
    });

    document.getElementById('btnCerrarModalEliminarFormaPago')?.addEventListener('click', cerrarModalEliminarFormaPago);
    document.getElementById('btnCancelarEliminarFormaPago')?.addEventListener('click', cerrarModalEliminarFormaPago);
    btnConfirmarEliminarFormaPago?.addEventListener('click', confirmarEliminacionFormaPago);
    modalEliminarFormaPago?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="eliminar-forma-pago"]')) cerrarModalEliminarFormaPago();
    });

    document.addEventListener('click', (evento) => {
        const accion = evento.target.closest('[data-action]');
        if (!accion) return;

        const codigo = accion.dataset.codigo;
        const tipoAccion = accion.dataset.action;

        if (tipoAccion === 'editar-forma-pago') {
            abrirModalEditarFormaPago(codigo);
        } else if (tipoAccion === 'estado-forma-pago') {
            abrirModalEstadoFormaPago(codigo);
        } else if (tipoAccion === 'eliminar-forma-pago') {
            abrirModalEliminarFormaPago(codigo);
        }
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') return;

        if (modalEliminarFormaPago && !modalEliminarFormaPago.hidden) {
            cerrarModalEliminarFormaPago();
            return;
        }
        if (modalEstadoFormaPago && !modalEstadoFormaPago.hidden) {
            cerrarModalEstadoFormaPago();
            return;
        }
        if (modalFormaPago && !modalFormaPago.hidden) {
            cerrarModalFormaPago();
        }
    });
}

/*
|--------------------------------------------------------------------------
| Carga y filtros
|--------------------------------------------------------------------------
*/

async function cargarFormasPago() {
    mostrarEstadoCargaFormasPago();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar las formas de pago.');
        }

        registrosFormasPago.length = 0;
        (Array.isArray(resultado.data) ? resultado.data : []).forEach((item) => registrosFormasPago.push(item));
        aplicarFiltrosFormaPago();
    } catch (error) {
        console.error('Error al cargar formas de pago:', error);
        mostrarEstadoErrorFormasPago(error.message || 'No se pudieron cargar las formas de pago.');
    }
}

function limpiarFiltrosFormaPago() {
    if (buscarFormaPagoInput) buscarFormaPagoInput.value = '';
    if (filtrarEstadoFormaPagoSelect) filtrarEstadoFormaPagoSelect.value = '';

    paginaActualFormasPago = 1;
    aplicarFiltrosFormaPago();
}

function aplicarFiltrosFormaPago() {
    const textoBusqueda = normalizarTexto(buscarFormaPagoInput?.value ?? '');
    const estadoSeleccionado = String(filtrarEstadoFormaPagoSelect?.value ?? '');

    formasPagoFiltradasActuales = registrosFormasPago.filter((registro) => {
        const texto = normalizarTexto(`${registro.fp_codigo} ${registro.fp_nombre}`);
        const coincideBusqueda = textoBusqueda === '' || texto.includes(textoBusqueda);
        const coincideEstado = estadoSeleccionado === '' || String(registro.fp_estado) === estadoSeleccionado;
        return coincideBusqueda && coincideEstado;
    });

    const totalPaginas = obtenerTotalPaginasFormasPago();
    if (paginaActualFormasPago > totalPaginas) {
        paginaActualFormasPago = Math.max(totalPaginas, 1);
    }

    renderizarPaginaFormasPago();
}

function normalizarTexto(valor) {
    return String(valor ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .trim();
}

/*
|--------------------------------------------------------------------------
| Paginación (mismo motor que categorias.js)
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaFormasPago(evento) {
    const valor = String(evento?.target?.value ?? registrosPorPaginaFormasPagoSelect?.value ?? 'todos');

    registrosPorPaginaFormasPago = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaFormasPagoSelect) registrosPorPaginaFormasPagoSelect.value = valor;
    if (registrosPorPaginaFormasPagoInferiorSelect) registrosPorPaginaFormasPagoInferiorSelect.value = valor;

    paginaActualFormasPago = 1;
    renderizarPaginaFormasPago();
}

function renderizarPaginaFormasPago() {
    const totalResultados = formasPagoFiltradasActuales.length;
    const totalPaginas = obtenerTotalPaginasFormasPago();

    if (paginaActualFormasPago > totalPaginas) {
        paginaActualFormasPago = Math.max(totalPaginas, 1);
    }

    let registrosPagina = formasPagoFiltradasActuales;

    if (registrosPorPaginaFormasPago !== 'todos') {
        const limite = Number(registrosPorPaginaFormasPago);
        const inicio = (paginaActualFormasPago - 1) * limite;
        registrosPagina = formasPagoFiltradasActuales.slice(inicio, inicio + limite);
    }

    renderizarFormasPago(registrosPagina);
    actualizarContadoresFormasPago(totalResultados, registrosFormasPago.length);
    renderizarPaginacionFormasPago(totalPaginas);
}

function obtenerTotalPaginasFormasPago() {
    if (registrosPorPaginaFormasPago === 'todos') return 1;

    const limite = Number(registrosPorPaginaFormasPago);
    if (limite <= 0) return 1;

    return Math.max(1, Math.ceil(formasPagoFiltradasActuales.length / limite));
}

function cambiarPaginaFormasPago(pagina) {
    const totalPaginas = obtenerTotalPaginasFormasPago();
    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualFormasPago) return;

    paginaActualFormasPago = pagina;
    renderizarPaginaFormasPago();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionFormasPago(totalPaginas) {
    const contenedorSuperior = document.getElementById('paginacionFormasPagoSuperior');
    const contenedorInferior = document.getElementById('paginacionFormasPagoInferior');
    const html = crearControlesPaginacionFormasPago(totalPaginas);

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionFormasPago(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesFormasPago(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActualFormasPago;

        return `<button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}" data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}>${pagina}</button>`;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualFormasPago - 1}" aria-label="Página anterior" title="Página anterior" ${paginaActualFormasPago <= 1 ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>
        ${botones}
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualFormasPago + 1}" aria-label="Página siguiente" title="Página siguiente" ${paginaActualFormasPago >= paginasDisponibles ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
    `;
}

function obtenerPaginasVisiblesFormasPago(totalPaginas) {
    if (totalPaginas <= 5) {
        return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    }
    if (paginaActualFormasPago <= 3) return [1, 2, 3, '...', totalPaginas];
    if (paginaActualFormasPago >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    return [1, '...', paginaActualFormasPago, '...', totalPaginas];
}

function controlarClickPaginacionFormasPago(evento) {
    const boton = evento.target.closest('[data-pagination-page]');
    if (!boton || boton.disabled) return;
    cambiarPaginaFormasPago(Number(boton.dataset.paginationPage));
}

function actualizarContadoresFormasPago(cantidadFiltrada, cantidadTotal) {
    if (totalFormasPago) {
        totalFormasPago.textContent = cantidadFiltrada === 1
            ? 'Se encontró 1 forma de pago.'
            : `Se encontraron ${cantidadFiltrada} formas de pago.`;
    }

    if (!resumenFormasPago) return;

    if (cantidadFiltrada === 0) {
        resumenFormasPago.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaFormasPago === 'todos') {
        resumenFormasPago.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaFormasPago);
    const inicio = (paginaActualFormasPago - 1) * limite + 1;
    const fin = Math.min(paginaActualFormasPago * limite, cantidadFiltrada);
    resumenFormasPago.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

/*
|--------------------------------------------------------------------------
| Render de filas
|--------------------------------------------------------------------------
*/

function mostrarEstadoCargaFormasPago() {
    if (tablaFormasPagoBody) {
        tablaFormasPagoBody.innerHTML = `
            <tr>
                <td colspan="4" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando formas de pago...</span>
                </td>
            </tr>
        `;
    }
    if (totalFormasPago) totalFormasPago.textContent = 'Consultando formas de pago...';
    if (resumenFormasPago) resumenFormasPago.textContent = 'Cargando registros...';
}

function mostrarEstadoErrorFormasPago(mensaje) {
    if (tablaFormasPagoBody) {
        tablaFormasPagoBody.innerHTML = `
            <tr>
                <td colspan="4" class="maintenance-table-empty">
                    <i class="fa-regular fa-circle-xmark" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }
    if (totalFormasPago) totalFormasPago.textContent = 'Error al consultar formas de pago';
    if (resumenFormasPago) resumenFormasPago.textContent = 'No se pudo cargar la información.';
}

function renderizarFormasPago(registros) {
    if (!tablaFormasPagoBody) return;

    if (registros.length === 0) {
        tablaFormasPagoBody.innerHTML = `
            <tr>
                <td colspan="4" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron formas de pago.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaFormasPagoBody.innerHTML = registros.map((registro) => crearFilaFormaPago(registro)).join('');
}

function crearFilaFormaPago(registro) {
    const activa = String(registro.fp_estado) === '1';
    const accionEstado = activa ? 'Desactivar' : 'Activar';
    const iconoEstado = activa ? 'fa-solid fa-ban' : 'fa-solid fa-check';
    const claseEstado = activa ? 'status-badge--active' : 'status-badge--inactive';
    const codigo = escaparHtml(registro.fp_codigo);
    const nombre = escaparHtml(registro.fp_nombre || '-');

    return `
        <tr>
            <td class="column-id"><strong>${codigo}</strong></td>
            <td class="category-name">${nombre}</td>
            <td><span class="status-badge ${claseEstado}">${activa ? 'Activo' : 'Inactivo'}</span></td>
            <td class="column-actions">
                <div class="row-actions row-actions--inline">
                    <button type="button" class="row-actions-button" data-action="editar-forma-pago" data-codigo="${codigo}" title="Editar forma de pago" aria-label="Editar ${nombre}">
                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="row-actions-button ${activa ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}" data-action="estado-forma-pago" data-codigo="${codigo}" title="${accionEstado}" aria-label="${accionEstado} ${nombre}">
                        <i class="${iconoEstado}" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar-forma-pago" data-codigo="${codigo}" title="Eliminar forma de pago" aria-label="Eliminar ${nombre}">
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    </button>
                </div>
            </td>
        </tr>
    `;
}

/*
|--------------------------------------------------------------------------
| Modal crear/editar
|--------------------------------------------------------------------------
*/

function abrirModalNuevaFormaPago() {
    if (!modalFormaPago || !formFormaPago) return;

    focoAntesModalFormaPago = document.activeElement;

    formFormaPago.reset();
    limpiarErroresFormaPago();

    modoFormularioFormaPago.value = 'crear';
    formaPagoCodigo.disabled = false;
    tituloModalFormaPago.textContent = 'Nueva forma de pago';
    cambiarEstadoBotonGuardarFormaPago(false);

    mostrarModalFormaPago();
}

function abrirModalEditarFormaPago(codigo) {
    const registro = registrosFormasPago.find((f) => f.fp_codigo === codigo);
    if (!registro || !modalFormaPago || !formFormaPago) return;

    focoAntesModalFormaPago = document.activeElement;

    formFormaPago.reset();
    limpiarErroresFormaPago();

    modoFormularioFormaPago.value = 'actualizar';
    formaPagoCodigo.value = registro.fp_codigo;
    formaPagoCodigo.disabled = true; // fp_codigo es la PK: no se puede modificar al editar
    formaPagoNombre.value = registro.fp_nombre || '';

    tituloModalFormaPago.textContent = 'Editar forma de pago';
    cambiarEstadoBotonGuardarFormaPago(false);

    mostrarModalFormaPago();
}

function mostrarModalFormaPago() {
    modalFormaPago.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => (modoFormularioFormaPago.value === 'crear' ? formaPagoCodigo : formaPagoNombre)?.focus(), 0);
}

function cerrarModalFormaPago() {
    if (!modalFormaPago) return;

    modalFormaPago.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (focoAntesModalFormaPago instanceof HTMLElement) {
        focoAntesModalFormaPago.focus();
    }
}

async function manejarSubmitFormaPago(evento) {
    evento.preventDefault();
    limpiarErroresFormaPago();

    const esNuevo = modoFormularioFormaPago.value === 'crear';
    const payload = {
        fp_codigo: formaPagoCodigo.value.trim().toUpperCase(),
        fp_nombre: formaPagoNombre.value.replace(/\s+/g, ' ').trim()
    };

    let formularioValido = true;

    if (esNuevo && payload.fp_codigo === '') {
        mostrarErrorCampoFormaPago(formaPagoCodigo, errorFormaPagoCodigo, 'Ingresa el código.');
        formularioValido = false;
    }

    if (payload.fp_nombre === '') {
        mostrarErrorCampoFormaPago(formaPagoNombre, errorFormaPagoNombre, 'Ingresa el nombre.');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormularioFormaPago('Revisa los campos señalados.');
        return;
    }

    cambiarEstadoBotonGuardarFormaPago(true);

    try {
        const accion = esNuevo ? 'crear' : 'actualizar';
        const respuesta = await fetch(`${API_URL}?action=${accion}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiFormaPago(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo guardar la forma de pago.');
        }

        cerrarModalFormaPago();
        await cargarFormasPago();
    } catch (error) {
        console.error('Error al guardar la forma de pago:', error);
        mostrarMensajeFormularioFormaPago(error.message || 'No se pudo guardar la forma de pago.');
    } finally {
        cambiarEstadoBotonGuardarFormaPago(false);
    }
}

function mostrarErroresApiFormaPago(errors) {
    if (errors.fp_codigo) mostrarErrorCampoFormaPago(formaPagoCodigo, errorFormaPagoCodigo, errors.fp_codigo);
    if (errors.fp_nombre) mostrarErrorCampoFormaPago(formaPagoNombre, errorFormaPagoNombre, errors.fp_nombre);
}

function mostrarErrorCampoFormaPago(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');
    if (contenedorError) contenedorError.textContent = mensaje;
}

function limpiarErroresFormaPago() {
    [formaPagoCodigo, formaPagoNombre].forEach((campo) => campo?.classList.remove('is-invalid'));
    [errorFormaPagoCodigo, errorFormaPagoNombre].forEach((contenedor) => {
        if (contenedor) contenedor.textContent = '';
    });

    if (mensajeFormularioFormaPago) {
        mensajeFormularioFormaPago.textContent = '';
        mensajeFormularioFormaPago.hidden = true;
    }
}

function mostrarMensajeFormularioFormaPago(mensaje) {
    if (!mensajeFormularioFormaPago) return;
    mensajeFormularioFormaPago.textContent = mensaje;
    mensajeFormularioFormaPago.hidden = false;
}

function cambiarEstadoBotonGuardarFormaPago(guardando) {
    if (!btnGuardarFormaPago) return;

    btnGuardarFormaPago.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título del
    // modal, así que el botón no repite el nombre de la forma de pago.
    const texto = guardando ? 'Guardando...' : 'Aceptar';
    if (textoBtnGuardarFormaPago) textoBtnGuardarFormaPago.textContent = texto;
    btnGuardarFormaPago.setAttribute('title', texto);
    if (iconoBtnGuardarFormaPago) {
        iconoBtnGuardarFormaPago.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Modal cambiar estado
|--------------------------------------------------------------------------
*/

function abrirModalEstadoFormaPago(codigo) {
    const registro = registrosFormasPago.find((f) => f.fp_codigo === codigo);
    if (!registro || !modalEstadoFormaPago) return;

    const activa = String(registro.fp_estado) === '1';

    formaPagoEstadoCodigo.value = registro.fp_codigo;
    descripcionModalEstadoFormaPago.textContent = activa
        ? `¿Deseas desactivar la forma de pago "${registro.fp_nombre}"?`
        : `¿Deseas activar la forma de pago "${registro.fp_nombre}"?`;

    if (textoBtnConfirmarEstadoFormaPago) {
        textoBtnConfirmarEstadoFormaPago.textContent = activa ? 'Desactivar' : 'Activar';
    }

    limpiarMensajeEstadoFormaPago();
    modalEstadoFormaPago.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => btnConfirmarEstadoFormaPago?.focus(), 0);
}

function cerrarModalEstadoFormaPago(forzarCierre = false) {
    if (btnConfirmarEstadoFormaPago?.disabled && !forzarCierre) return;
    if (!modalEstadoFormaPago) return;

    modalEstadoFormaPago.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEstadoFormaPago();
    formaPagoEstadoCodigo.value = '';
}

async function confirmarCambioEstadoFormaPago() {
    const codigo = formaPagoEstadoCodigo.value;
    if (!codigo) {
        mostrarMensajeEstadoFormaPago('No se pudo identificar el registro.');
        return;
    }

    limpiarMensajeEstadoFormaPago();
    cambiarEstadoBotonConfirmacionEstadoFormaPago(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=cambiar_estado`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ fp_codigo: codigo })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cambiar el estado de la forma de pago.');
        }

        cerrarModalEstadoFormaPago(true);
        await cargarFormasPago();
    } catch (error) {
        console.error('Error al cambiar el estado de la forma de pago:', error);
        mostrarMensajeEstadoFormaPago(error.message || 'No se pudo cambiar el estado de la forma de pago.');
    } finally {
        cambiarEstadoBotonConfirmacionEstadoFormaPago(false);
    }
}

function cambiarEstadoBotonConfirmacionEstadoFormaPago(procesando) {
    if (btnConfirmarEstadoFormaPago) btnConfirmarEstadoFormaPago.disabled = procesando;
}

function mostrarMensajeEstadoFormaPago(mensaje) {
    if (!mensajeEstadoFormaPago) return;
    mensajeEstadoFormaPago.textContent = mensaje;
    mensajeEstadoFormaPago.hidden = false;
}

function limpiarMensajeEstadoFormaPago() {
    if (!mensajeEstadoFormaPago) return;
    mensajeEstadoFormaPago.textContent = '';
    mensajeEstadoFormaPago.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Modal eliminar
|--------------------------------------------------------------------------
*/

function abrirModalEliminarFormaPago(codigo) {
    const registro = registrosFormasPago.find((f) => f.fp_codigo === codigo);
    if (!registro || !modalEliminarFormaPago) return;

    formaPagoEliminarCodigo.value = registro.fp_codigo;
    descripcionModalEliminarFormaPago.textContent = `¿Deseas eliminar la forma de pago "${registro.fp_nombre}"?`;

    limpiarMensajeEliminarFormaPago();
    modalEliminarFormaPago.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => btnConfirmarEliminarFormaPago?.focus(), 0);
}

function cerrarModalEliminarFormaPago(forzarCierre = false) {
    if (btnConfirmarEliminarFormaPago?.disabled && !forzarCierre) return;
    if (!modalEliminarFormaPago) return;

    modalEliminarFormaPago.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEliminarFormaPago();
    formaPagoEliminarCodigo.value = '';
}

async function confirmarEliminacionFormaPago() {
    const codigo = formaPagoEliminarCodigo.value;
    if (!codigo) {
        mostrarMensajeEliminarFormaPago('No se pudo identificar el registro.');
        return;
    }

    limpiarMensajeEliminarFormaPago();
    cambiarEstadoBotonEliminarFormaPago(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=eliminar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ fp_codigo: codigo })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar la forma de pago.');
        }

        cerrarModalEliminarFormaPago(true);
        await cargarFormasPago();
    } catch (error) {
        console.error('Error al eliminar la forma de pago:', error);
        mostrarMensajeEliminarFormaPago(error.message || 'No se pudo eliminar la forma de pago.');
    } finally {
        cambiarEstadoBotonEliminarFormaPago(false);
    }
}

function cambiarEstadoBotonEliminarFormaPago(procesando) {
    if (!btnConfirmarEliminarFormaPago) return;

    btnConfirmarEliminarFormaPago.disabled = procesando;

    if (textoBtnConfirmarEliminarFormaPago) {
        textoBtnConfirmarEliminarFormaPago.textContent = procesando ? 'Eliminando...' : 'Eliminar';
    }
}

function mostrarMensajeEliminarFormaPago(mensaje) {
    if (!mensajeEliminarFormaPago) return;
    mensajeEliminarFormaPago.textContent = mensaje;
    mensajeEliminarFormaPago.hidden = false;
}

function limpiarMensajeEliminarFormaPago() {
    if (!mensajeEliminarFormaPago) return;
    mensajeEliminarFormaPago.textContent = '';
    mensajeEliminarFormaPago.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/
})();
