'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let redesSociales = [];

let redesSocialesFiltradasActuales = [];
let paginaActualRedesSociales = 1;
let registrosPorPaginaRedesSociales = 5;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaRedesSocialesBody = document.getElementById('tablaRedesSocialesBody');
const totalRedesSociales = document.getElementById('totalRedesSociales');
const resumenRedesSociales = document.getElementById('resumenRedesSociales');

const buscarRedSocialInput = document.getElementById('buscarRedSocial');
const filtrarEstadoRedSocialSelect = document.getElementById('filtrarEstadoRedSocial');
const btnLimpiarFiltrosRedSocial = document.getElementById('btnLimpiarFiltrosRedSocial');

const registrosPorPaginaRedesSocialesSelect = document.getElementById('registrosPorPaginaRedesSociales');
const registrosPorPaginaRedesSocialesInferiorSelect = document.getElementById('registrosPorPaginaRedesSocialesInferior');

const paginacionRedesSocialesSuperior = document.getElementById('paginacionRedesSocialesSuperior');
const paginacionRedesSocialesInferior = document.getElementById('paginacionRedesSocialesInferior');

/*
|--------------------------------------------------------------------------
| Elementos del formulario de red social
|--------------------------------------------------------------------------
*/

const btnNuevaRedSocial = document.getElementById('btnNuevaRedSocial');
const modalRedSocial = document.getElementById('modalRedSocial');
const formRedSocial = document.getElementById('formRedSocial');
const btnCerrarModalRedSocial = document.getElementById('btnCerrarModalRedSocial');
const btnCancelarRedSocial = document.getElementById('btnCancelarRedSocial');
const tituloModalRedSocial = document.getElementById('tituloModalRedSocial');
const descripcionModalRedSocial = document.getElementById('descripcionModalRedSocial');
const modoFormularioRedSocial = document.getElementById('modoFormularioRedSocial');
const redSocialId = document.getElementById('redSocialId');
const redSocialNombre = document.getElementById('redSocialNombre');
const redSocialAbreviatura = document.getElementById('redSocialAbreviatura');
const redSocialUso = document.getElementById('redSocialUso');
const redSocialEstado = document.getElementById('redSocialEstado');
const textoBtnGuardarRedSocial = document.getElementById('textoBtnGuardarRedSocial');
const iconoBtnGuardarRedSocial = document.getElementById('iconoBtnGuardarRedSocial');
const btnGuardarRedSocial = document.getElementById('btnGuardarRedSocial');
const mensajeFormularioRedSocial = document.getElementById('mensajeFormularioRedSocial');
const errorRedSocialNombre = document.getElementById('errorRedSocialNombre');
const errorRedSocialAbreviatura = document.getElementById('errorRedSocialAbreviatura');
const errorRedSocialUso = document.getElementById('errorRedSocialUso');

let elementoConFocoAntesDelModal = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de cambio de estado
|--------------------------------------------------------------------------
*/

const modalEstadoRedSocial = document.getElementById('modalEstadoRedSocial');
const btnCerrarModalEstadoRedSocial = document.getElementById('btnCerrarModalEstadoRedSocial');
const btnCancelarEstadoRedSocial = document.getElementById('btnCancelarEstadoRedSocial');
const btnConfirmarEstadoRedSocial = document.getElementById('btnConfirmarEstadoRedSocial');
const tituloModalEstadoRedSocial = document.getElementById('tituloModalEstadoRedSocial');
const descripcionModalEstadoRedSocial = document.getElementById('descripcionModalEstadoRedSocial');
const ayudaModalEstadoRedSocial = document.getElementById('ayudaModalEstadoRedSocial');
const iconoModalEstadoRedSocial = document.getElementById('iconoModalEstadoRedSocial');
const redSocialEstadoId = document.getElementById('redSocialEstadoId');
const redSocialNuevoEstado = document.getElementById('redSocialNuevoEstado');
const mensajeEstadoRedSocial = document.getElementById('mensajeEstadoRedSocial');
const textoBtnConfirmarEstadoRedSocial = document.getElementById('textoBtnConfirmarEstadoRedSocial');

let elementoConFocoAntesDelModalEstado = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de eliminación
|--------------------------------------------------------------------------
*/

const modalEliminarRedSocial = document.getElementById('modalEliminarRedSocial');
const btnCerrarModalEliminarRedSocial = document.getElementById('btnCerrarModalEliminarRedSocial');
const btnCancelarEliminarRedSocial = document.getElementById('btnCancelarEliminarRedSocial');
const btnConfirmarEliminarRedSocial = document.getElementById('btnConfirmarEliminarRedSocial');
const descripcionModalEliminarRedSocial = document.getElementById('descripcionModalEliminarRedSocial');
const redSocialEliminarId = document.getElementById('redSocialEliminarId');
const mensajeEliminarRedSocial = document.getElementById('mensajeEliminarRedSocial');
const textoBtnConfirmarEliminarRedSocial = document.getElementById('textoBtnConfirmarEliminarRedSocial');

let elementoConFocoAntesDelModalEliminar = null;

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarRedesSociales();

async function iniciarRedesSociales() {
    configurarEventos();
    await cargarRedesSociales();
}

/*
|--------------------------------------------------------------------------
| Configurar eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    document.addEventListener('click', controlarClickPaginacionRedesSociales);

    buscarRedSocialInput?.addEventListener('input', () => {
        paginaActualRedesSociales = 1;
        aplicarFiltros();
    });

    filtrarEstadoRedSocialSelect?.addEventListener('change', () => {
        paginaActualRedesSociales = 1;
        aplicarFiltros();
    });

    btnLimpiarFiltrosRedSocial?.addEventListener('click', limpiarFiltrosRedSocial);

    registrosPorPaginaRedesSocialesSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);
    registrosPorPaginaRedesSocialesInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);

    btnNuevaRedSocial?.addEventListener('click', abrirModalNuevaRedSocial);
    btnCerrarModalRedSocial?.addEventListener('click', cerrarModalRedSocial);
    btnCancelarRedSocial?.addEventListener('click', cerrarModalRedSocial);

    redSocialNombre?.addEventListener('input', () => {
        redSocialNombre.classList.remove('is-invalid');
        if (errorRedSocialNombre) errorRedSocialNombre.textContent = '';
    });

    redSocialAbreviatura?.addEventListener('input', (evento) => {
        evento.target.value = evento.target.value.toUpperCase();
        redSocialAbreviatura.classList.remove('is-invalid');
        if (errorRedSocialAbreviatura) errorRedSocialAbreviatura.textContent = '';
    });

    redSocialUso?.addEventListener('input', () => {
        redSocialUso.classList.remove('is-invalid');
        if (errorRedSocialUso) errorRedSocialUso.textContent = '';
    });

    formRedSocial?.addEventListener('submit', controlarEnvioFormulario);

    document.addEventListener('click', controlarClickDocumento);
    document.addEventListener('keydown', controlarTeclado);
    window.addEventListener('resize', cerrarMenusAcciones);

    btnCerrarModalEstadoRedSocial?.addEventListener('click', cerrarModalEstadoRedSocial);
    btnCancelarEstadoRedSocial?.addEventListener('click', cerrarModalEstadoRedSocial);
    btnConfirmarEstadoRedSocial?.addEventListener('click', confirmarEstadoRedSocial);

    btnCerrarModalEliminarRedSocial?.addEventListener('click', () => cerrarModalEliminarRedSocial());
    btnCancelarEliminarRedSocial?.addEventListener('click', () => cerrarModalEliminarRedSocial());
    btnConfirmarEliminarRedSocial?.addEventListener('click', confirmarEliminacionRedSocial);

    // Cerrar cualquier maintenance-modal al hacer clic en su fondo oscuro
    // (mismo patrón data-close-modal que categorias.js).
    document.addEventListener('click', (evento) => {
        const fondo = evento.target.closest('[data-close-modal]');
        if (!fondo) return;

        const cierres = {
            'red-social': cerrarModalRedSocial,
            'estado-red-social': cerrarModalEstadoRedSocial,
            'eliminar-red-social': () => cerrarModalEliminarRedSocial(),
        };

        cierres[fondo.dataset.closeModal]?.();
    });
}

/*
|--------------------------------------------------------------------------
| Consultar redes sociales
|--------------------------------------------------------------------------
*/

async function cargarRedesSociales() {
    mostrarEstadoCarga();

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/redes_sociales?action=listar`;

        const respuesta = await fetch(endpoint, {
            method: 'GET',
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar las redes sociales.');
        }

        redesSociales = Array.isArray(resultado.data) ? resultado.data : [];

        aplicarFiltros();
    } catch (error) {
        console.error('Error al cargar las redes sociales:', error);
        mostrarEstadoError(error.message || 'No se pudieron cargar las redes sociales.');
    }
}

/*
|--------------------------------------------------------------------------
| Aplicar búsqueda y filtro
|--------------------------------------------------------------------------
*/

function aplicarFiltros() {
    cerrarMenusAcciones();

    const textoBusqueda = normalizarTexto(buscarRedSocialInput?.value ?? '');
    const estadoSeleccionado = String(filtrarEstadoRedSocialSelect?.value ?? '');

    const filtradas = redesSociales.filter((redSocial) => {
        const nombre = normalizarTexto(redSocial.nombre);
        const abreviatura = normalizarTexto(redSocial.abreviatura);
        const uso = normalizarTexto(redSocial.uso);

        const coincideBusqueda =
            textoBusqueda === ''
            || nombre.includes(textoBusqueda)
            || abreviatura.includes(textoBusqueda)
            || uso.includes(textoBusqueda);

        const coincideEstado =
            estadoSeleccionado === ''
            || String(redSocial.estado) === estadoSeleccionado;

        return coincideBusqueda && coincideEstado;
    });

    redesSocialesFiltradasActuales = filtradas;

    const totalPaginas = obtenerTotalPaginasRedesSociales();

    if (paginaActualRedesSociales > totalPaginas) {
        paginaActualRedesSociales = Math.max(totalPaginas, 1);
    }

    renderizarPaginaRedesSociales();
}

/*
|--------------------------------------------------------------------------
| Limpiar filtros
|--------------------------------------------------------------------------
*/

function limpiarFiltrosRedSocial() {
    if (buscarRedSocialInput) buscarRedSocialInput.value = '';
    if (filtrarEstadoRedSocialSelect) filtrarEstadoRedSocialSelect.value = '';

    paginaActualRedesSociales = 1;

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
        ?? registrosPorPaginaRedesSocialesSelect?.value
        ?? 'todos'
    );

    registrosPorPaginaRedesSociales = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaRedesSocialesSelect) registrosPorPaginaRedesSocialesSelect.value = valor;
    if (registrosPorPaginaRedesSocialesInferiorSelect) registrosPorPaginaRedesSocialesInferiorSelect.value = valor;

    paginaActualRedesSociales = 1;

    renderizarPaginaRedesSociales();
}

function renderizarPaginaRedesSociales() {
    const totalResultados = redesSocialesFiltradasActuales.length;
    const totalPaginas = obtenerTotalPaginasRedesSociales();

    if (paginaActualRedesSociales > totalPaginas) {
        paginaActualRedesSociales = Math.max(totalPaginas, 1);
    }

    let registrosPagina = redesSocialesFiltradasActuales;

    if (registrosPorPaginaRedesSociales !== 'todos') {
        const limite = Number(registrosPorPaginaRedesSociales);
        const inicio = (paginaActualRedesSociales - 1) * limite;

        registrosPagina = redesSocialesFiltradasActuales.slice(inicio, inicio + limite);
    }

    renderizarRedesSociales(registrosPagina);
    actualizarContadoresPaginados(totalResultados, redesSociales.length);
    renderizarPaginacionRedesSociales(totalPaginas);
}

function obtenerTotalPaginasRedesSociales() {
    if (registrosPorPaginaRedesSociales === 'todos') return 1;

    const limite = Number(registrosPorPaginaRedesSociales);

    if (limite <= 0) return 1;

    return Math.max(1, Math.ceil(redesSocialesFiltradasActuales.length / limite));
}

function cambiarPaginaRedesSociales(pagina) {
    const totalPaginas = obtenerTotalPaginasRedesSociales();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualRedesSociales) return;

    paginaActualRedesSociales = pagina;

    renderizarPaginaRedesSociales();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionRedesSociales(totalPaginas) {
    const html = crearControlesPaginacionRedesSociales(totalPaginas);

    [paginacionRedesSocialesSuperior, paginacionRedesSocialesInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionRedesSociales(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesRedesSociales(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActualRedesSociales;

        return `
            <button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}
            >${pagina}</button>
        `;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualRedesSociales - 1}"
            aria-label="Página anterior" title="Página anterior" ${paginaActualRedesSociales <= 1 ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>

        ${botones}

        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualRedesSociales + 1}"
            aria-label="Página siguiente" title="Página siguiente" ${paginaActualRedesSociales >= paginasDisponibles ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function obtenerPaginasVisiblesRedesSociales(totalPaginas) {
    if (totalPaginas <= 5) return Array.from({ length: totalPaginas }, (_, i) => i + 1);
    if (paginaActualRedesSociales <= 3) return [1, 2, 3, '...', totalPaginas];
    if (paginaActualRedesSociales >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    return [1, '...', paginaActualRedesSociales, '...', totalPaginas];
}

function controlarClickPaginacionRedesSociales(evento) {
    const boton = evento.target.closest('[data-pagination-page]');

    if (!boton || boton.disabled) return;

    cambiarPaginaRedesSociales(Number(boton.dataset.paginationPage));
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function renderizarRedesSociales(registros) {
    if (!tablaRedesSocialesBody) return;

    if (registros.length === 0) {
        tablaRedesSocialesBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron redes sociales.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaRedesSocialesBody.innerHTML = registros.map(crearFilaRedSocial).join('');
}

/*
|--------------------------------------------------------------------------
| Crear fila de red social
|--------------------------------------------------------------------------
*/

function crearFilaRedSocial(redSocial) {
    const estaActiva = String(redSocial.estado) === '1';

    const claseEstado = estaActiva ? 'status-badge--active' : 'status-badge--inactive';
    const accionEstado = estaActiva ? 'Desactivar' : 'Activar';
    const iconoEstado = estaActiva ? 'fa-solid fa-ban' : 'fa-solid fa-check';

    const permisos = window.redSocialPermissions ?? {};
    const id = escaparHtml(redSocial.id);
    const nombre = escaparHtml(redSocial.nombre);
    const abreviatura = escaparHtml(redSocial.abreviatura);
    const uso = escaparHtml(redSocial.uso);

    const botonEditar = permisos.canEdit
        ? `
            <button type="button" class="row-actions-button" data-action="editar" data-id="${id}" title="Editar red social" aria-label="Editar ${nombre}">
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
            <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${id}" title="Eliminar red social" aria-label="Eliminar ${nombre}">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            </button>
        `
        : '';

    return `
        <tr>
            <td>${id}</td>
            <td class="category-name">${nombre}</td>
            <td>${abreviatura !== '' ? abreviatura : '-'}</td>
            <td>${uso !== '' ? uso : '-'}</td>
            <td><span class="status-badge ${claseEstado}">${escaparHtml(redSocial.estado_texto)}</span></td>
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
        seleccionarRedSocialParaEditar(id);
        return;
    }

    if (accion === 'cambiar-estado') {
        cerrarMenusAcciones();
        seleccionarRedSocialParaCambiarEstado(id);
        return;
    }

    if (accion === 'eliminar') {
        cerrarMenusAcciones();
        seleccionarRedSocialParaEliminar(id);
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

    if (modalEliminarRedSocial && !modalEliminarRedSocial.hidden) {
        cerrarModalEliminarRedSocial();
        return;
    }

    if (modalEstadoRedSocial && !modalEstadoRedSocial.hidden) {
        cerrarModalEstadoRedSocial();
        return;
    }

    if (modalRedSocial && !modalRedSocial.hidden) {
        cerrarModalRedSocial();
        return;
    }

    cerrarMenusAcciones();
}

/*
|--------------------------------------------------------------------------
| Crear / editar red social
|--------------------------------------------------------------------------
*/

function seleccionarRedSocialParaEditar(id) {
    const redSocial = obtenerRedSocialPorId(id);

    if (!redSocial) {
        console.error('No se encontró la red social seleccionada.');
        return;
    }

    abrirModalEditarRedSocial(redSocial);
}

function abrirModalNuevaRedSocial() {
    if (!modalRedSocial || !formRedSocial) return;

    elementoConFocoAntesDelModal = document.activeElement;

    formRedSocial.reset();
    limpiarErroresFormularioRedSocial();

    if (modoFormularioRedSocial) modoFormularioRedSocial.value = 'crear';
    if (redSocialId) redSocialId.value = '';
    if (redSocialEstado) redSocialEstado.checked = true;
    if (tituloModalRedSocial) tituloModalRedSocial.textContent = 'Nueva red social';
    if (descripcionModalRedSocial) descripcionModalRedSocial.textContent = 'Disponible en el portal del colegio.';
    cambiarEstadoBotonGuardar(false);

    mostrarModalRedSocial();
}

function abrirModalEditarRedSocial(redSocial) {
    if (!modalRedSocial || !formRedSocial) return;

    elementoConFocoAntesDelModal = document.activeElement;

    formRedSocial.reset();
    limpiarErroresFormularioRedSocial();

    if (modoFormularioRedSocial) modoFormularioRedSocial.value = 'editar';
    if (redSocialId) redSocialId.value = redSocial.id;
    if (redSocialNombre) redSocialNombre.value = redSocial.nombre ?? '';
    if (redSocialAbreviatura) redSocialAbreviatura.value = redSocial.abreviatura ?? '';
    if (redSocialUso) redSocialUso.value = redSocial.uso ?? '';
    if (redSocialEstado) redSocialEstado.checked = String(redSocial.estado) === '1';
    if (tituloModalRedSocial) tituloModalRedSocial.textContent = 'Editar red social';
    if (descripcionModalRedSocial) descripcionModalRedSocial.textContent = 'Actualiza los datos de la red social seleccionada.';
    cambiarEstadoBotonGuardar(false);

    mostrarModalRedSocial();
}

function mostrarModalRedSocial() {
    if (!modalRedSocial) return;

    cerrarMenusAcciones();

    modalRedSocial.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        redSocialNombre?.focus();
    }, 0);
}

function cerrarModalRedSocial() {
    if (!modalRedSocial) return;

    modalRedSocial.hidden = true;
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

    limpiarErroresFormularioRedSocial();

    const modo = modoFormularioRedSocial?.value ?? 'crear';

    if (modo === 'editar') {
        const id = Number(redSocialId?.value ?? 0);

        if (id <= 0) {
            mostrarMensajeFormularioRedSocial('No se pudo identificar la red social seleccionada.');
            return;
        }
    }

    const nombre = String(redSocialNombre?.value ?? '').replace(/\s+/g, ' ').trim();
    const abreviatura = String(redSocialAbreviatura?.value ?? '').trim().toUpperCase();
    const uso = String(redSocialUso?.value ?? '').replace(/\s+/g, ' ').trim();
    const estado = redSocialEstado?.checked ? 1 : 0;

    let formularioValido = true;

    if (nombre === '') {
        mostrarErrorCampoRedSocial(redSocialNombre, errorRedSocialNombre, 'Ingresa el nombre de la red social.');
        formularioValido = false;
    } else if (nombre.length > 255) {
        mostrarErrorCampoRedSocial(redSocialNombre, errorRedSocialNombre, 'El nombre admite como máximo 255 caracteres.');
        formularioValido = false;
    }

    // rs_abreviatura es VARCHAR(3) en la base de datos -- a diferencia de
    // aseguradora (VARCHAR 50), aquí el límite real es mucho más corto.
    if (abreviatura.length > 3) {
        mostrarErrorCampoRedSocial(redSocialAbreviatura, errorRedSocialAbreviatura, 'La abreviatura admite como máximo 3 caracteres.');
        formularioValido = false;
    }

    if (uso.length > 255) {
        mostrarErrorCampoRedSocial(redSocialUso, errorRedSocialUso, 'El uso admite como máximo 255 caracteres.');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormularioRedSocial('Revisa los campos señalados.');
        return;
    }

    if (redSocialNombre) redSocialNombre.value = nombre;
    if (redSocialAbreviatura) redSocialAbreviatura.value = abreviatura;
    if (redSocialUso) redSocialUso.value = uso;

    if (modo === 'editar') {
        await actualizarRedSocial({
            rs_id: Number(redSocialId?.value ?? 0),
            rs_nombre: nombre,
            rs_abreviatura: abreviatura,
            rs_uso: uso,
            rs_estado: estado
        });
        return;
    }

    await crearRedSocial({
        rs_nombre: nombre,
        rs_abreviatura: abreviatura,
        rs_uso: uso,
        rs_estado: estado
    });
}

/*
|--------------------------------------------------------------------------
| Registrar red social
|--------------------------------------------------------------------------
*/

async function crearRedSocial(datosRedSocial) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/redes_sociales?action=crear`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(datosRedSocial)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiRedSocial(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo registrar la red social.');
        }

        cerrarModalRedSocial();
        await cargarRedesSociales();
    } catch (error) {
        console.error('Error al registrar la red social:', error);
        mostrarMensajeFormularioRedSocial(error.message || 'No se pudo registrar la red social.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

/*
|--------------------------------------------------------------------------
| Actualizar red social
|--------------------------------------------------------------------------
*/

async function actualizarRedSocial(datosRedSocial) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/redes_sociales?action=actualizar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(datosRedSocial)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiRedSocial(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo actualizar la red social.');
        }

        cerrarModalRedSocial();
        await cargarRedesSociales();
    } catch (error) {
        console.error('Error al actualizar la red social:', error);
        mostrarMensajeFormularioRedSocial(error.message || 'No se pudo actualizar la red social.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function mostrarErroresApiRedSocial(errors) {
    if (errors.rs_nombre) {
        mostrarErrorCampoRedSocial(redSocialNombre, errorRedSocialNombre, errors.rs_nombre);
    }

    if (errors.rs_abreviatura) {
        mostrarErrorCampoRedSocial(redSocialAbreviatura, errorRedSocialAbreviatura, errors.rs_abreviatura);
    }

    if (errors.rs_uso) {
        mostrarErrorCampoRedSocial(redSocialUso, errorRedSocialUso, errors.rs_uso);
    }
}

function mostrarErrorCampoRedSocial(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormularioRedSocial() {
    redSocialNombre?.classList.remove('is-invalid');
    redSocialAbreviatura?.classList.remove('is-invalid');
    redSocialUso?.classList.remove('is-invalid');

    if (errorRedSocialNombre) errorRedSocialNombre.textContent = '';
    if (errorRedSocialAbreviatura) errorRedSocialAbreviatura.textContent = '';
    if (errorRedSocialUso) errorRedSocialUso.textContent = '';

    if (mensajeFormularioRedSocial) {
        mensajeFormularioRedSocial.textContent = '';
        mensajeFormularioRedSocial.hidden = true;
    }
}

function mostrarMensajeFormularioRedSocial(mensaje) {
    if (!mensajeFormularioRedSocial) return;

    mensajeFormularioRedSocial.textContent = mensaje;
    mensajeFormularioRedSocial.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarRedSocial) return;

    btnGuardarRedSocial.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título del
    // modal, así que el botón no repite el nombre de la red social.
    const texto = guardando ? 'Guardando...' : 'Aceptar';
    if (textoBtnGuardarRedSocial) textoBtnGuardarRedSocial.textContent = texto;
    btnGuardarRedSocial.setAttribute('title', texto);
    if (iconoBtnGuardarRedSocial) {
        iconoBtnGuardarRedSocial.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Cambiar estado
|--------------------------------------------------------------------------
*/

function seleccionarRedSocialParaCambiarEstado(id) {
    const redSocial = obtenerRedSocialPorId(id);

    if (!redSocial) {
        console.error('No se encontró la red social seleccionada.');
        return;
    }

    abrirModalEstadoRedSocial(redSocial);
}

function abrirModalEstadoRedSocial(redSocial) {
    if (!modalEstadoRedSocial) return;

    elementoConFocoAntesDelModalEstado = document.activeElement;

    const estaActiva = String(redSocial.estado) === '1';
    const nuevoEstado = estaActiva ? '0' : '1';
    const accion = estaActiva ? 'Desactivar' : 'Activar';

    if (redSocialEstadoId) redSocialEstadoId.value = String(redSocial.id);
    if (redSocialNuevoEstado) redSocialNuevoEstado.value = nuevoEstado;
    if (tituloModalEstadoRedSocial) tituloModalEstadoRedSocial.textContent = `${accion} red social`;

    if (descripcionModalEstadoRedSocial) {
        descripcionModalEstadoRedSocial.textContent = `¿Deseas ${accion.toLowerCase()} la red social "${redSocial.nombre}"?`;
    }

    if (ayudaModalEstadoRedSocial) {
        ayudaModalEstadoRedSocial.textContent = estaActiva
            ? 'La red social dejará de aparecer en el portal del colegio, pero conservará sus relaciones existentes.'
            : 'La red social volverá a aparecer en el portal del colegio.';
    }

    if (textoBtnConfirmarEstadoRedSocial) textoBtnConfirmarEstadoRedSocial.textContent = accion;

    configurarAparienciaModalEstado(nuevoEstado);
    limpiarMensajeEstadoRedSocial();
    cerrarMenusAcciones();

    modalEstadoRedSocial.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        btnConfirmarEstadoRedSocial?.focus();
    }, 0);
}

function configurarAparienciaModalEstado(nuevoEstado) {
    const seVaAActivar = String(nuevoEstado) === '1';

    iconoModalEstadoRedSocial?.classList.remove(
        'maintenance-confirmation-icon--activate',
        'maintenance-confirmation-icon--deactivate'
    );

    iconoModalEstadoRedSocial?.classList.add(
        seVaAActivar ? 'maintenance-confirmation-icon--activate' : 'maintenance-confirmation-icon--deactivate'
    );

    if (iconoModalEstadoRedSocial) {
        iconoModalEstadoRedSocial.innerHTML = `
            <i class="fa-solid ${seVaAActivar ? 'fa-circle-check' : 'fa-circle-exclamation'}" aria-hidden="true"></i>
        `;
    }

    btnConfirmarEstadoRedSocial?.classList.remove(
        'maintenance-primary-button--activate',
        'maintenance-primary-button--deactivate'
    );

    btnConfirmarEstadoRedSocial?.classList.add(
        seVaAActivar ? 'maintenance-primary-button--activate' : 'maintenance-primary-button--deactivate'
    );
}

function cerrarModalEstadoRedSocial() {
    if (!modalEstadoRedSocial) return;

    modalEstadoRedSocial.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    limpiarMensajeEstadoRedSocial();

    if (redSocialEstadoId) redSocialEstadoId.value = '';
    if (redSocialNuevoEstado) redSocialNuevoEstado.value = '';

    if (elementoConFocoAntesDelModalEstado instanceof HTMLElement) {
        elementoConFocoAntesDelModalEstado.focus();
    }
}

async function confirmarEstadoRedSocial() {
    const id = Number(redSocialEstadoId?.value ?? 0);
    const nuevoEstado = String(redSocialNuevoEstado?.value ?? '');
    const redSocial = obtenerRedSocialPorId(id);

    if (!redSocial || !['0', '1'].includes(nuevoEstado)) {
        mostrarMensajeEstadoRedSocial('No se pudo identificar la operación seleccionada.');
        return;
    }

    limpiarMensajeEstadoRedSocial();
    cambiarEstadoBotonConfirmacion(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/redes_sociales?action=cambiar_estado`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ rs_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cambiar el estado de la red social.');
        }

        cerrarModalEstadoRedSocial();
        await cargarRedesSociales();
    } catch (error) {
        console.error('Error al cambiar el estado de la red social:', error);
        mostrarMensajeEstadoRedSocial(error.message || 'No se pudo cambiar el estado de la red social.');
    } finally {
        cambiarEstadoBotonConfirmacion(false);
    }
}

function cambiarEstadoBotonConfirmacion(procesando) {
    if (!btnConfirmarEstadoRedSocial) return;

    btnConfirmarEstadoRedSocial.disabled = procesando;

    if (!textoBtnConfirmarEstadoRedSocial) return;

    const nuevoEstado = String(redSocialNuevoEstado?.value ?? '');
    const textoAccion = nuevoEstado === '1' ? 'Activar' : 'Desactivar';

    textoBtnConfirmarEstadoRedSocial.textContent = procesando ? 'Procesando...' : textoAccion;
}

function mostrarMensajeEstadoRedSocial(mensaje) {
    if (!mensajeEstadoRedSocial) return;

    mensajeEstadoRedSocial.textContent = mensaje;
    mensajeEstadoRedSocial.hidden = false;
}

function limpiarMensajeEstadoRedSocial() {
    if (!mensajeEstadoRedSocial) return;

    mensajeEstadoRedSocial.textContent = '';
    mensajeEstadoRedSocial.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Eliminar red social
|--------------------------------------------------------------------------
*/

function seleccionarRedSocialParaEliminar(id) {
    const redSocial = obtenerRedSocialPorId(id);

    if (!redSocial) {
        console.error('No se encontró la red social seleccionada.');
        return;
    }

    abrirModalEliminarRedSocial(redSocial);
}

function abrirModalEliminarRedSocial(redSocial) {
    if (!modalEliminarRedSocial) return;

    elementoConFocoAntesDelModalEliminar = document.activeElement;

    if (redSocialEliminarId) redSocialEliminarId.value = String(redSocial.id);

    if (descripcionModalEliminarRedSocial) {
        descripcionModalEliminarRedSocial.textContent = `¿Deseas eliminar permanentemente la red social "${redSocial.nombre}"?`;
    }

    limpiarMensajeEliminarRedSocial();
    cerrarMenusAcciones();

    modalEliminarRedSocial.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        btnConfirmarEliminarRedSocial?.focus();
    }, 0);
}

function cerrarModalEliminarRedSocial(forzarCierre = false) {
    if (btnConfirmarEliminarRedSocial?.disabled && !forzarCierre) return;

    if (!modalEliminarRedSocial) return;

    modalEliminarRedSocial.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    limpiarMensajeEliminarRedSocial();

    if (redSocialEliminarId) redSocialEliminarId.value = '';

    if (
        elementoConFocoAntesDelModalEliminar instanceof HTMLElement
        && document.body.contains(elementoConFocoAntesDelModalEliminar)
    ) {
        elementoConFocoAntesDelModalEliminar.focus();
    }

    elementoConFocoAntesDelModalEliminar = null;
}

async function confirmarEliminacionRedSocial() {
    const id = Number(redSocialEliminarId?.value ?? 0);
    const redSocial = obtenerRedSocialPorId(id);

    if (!redSocial) {
        mostrarMensajeEliminarRedSocial('No se pudo identificar la red social seleccionada.');
        return;
    }

    limpiarMensajeEliminarRedSocial();
    cambiarEstadoBotonEliminar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/colegiatura/colegiado/administrar/redes_sociales?action=eliminar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ rs_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar la red social.');
        }

        cambiarEstadoBotonEliminar(false);
        cerrarModalEliminarRedSocial(true);

        await cargarRedesSociales();
    } catch (error) {
        console.error('Error al eliminar la red social:', error);
        mostrarMensajeEliminarRedSocial(error.message || 'No se pudo eliminar la red social.');
    } finally {
        cambiarEstadoBotonEliminar(false);
    }
}

function cambiarEstadoBotonEliminar(procesando) {
    if (!btnConfirmarEliminarRedSocial) return;

    btnConfirmarEliminarRedSocial.disabled = procesando;

    if (!textoBtnConfirmarEliminarRedSocial) return;

    textoBtnConfirmarEliminarRedSocial.textContent = procesando ? 'Eliminando...' : 'Eliminar';
}

function mostrarMensajeEliminarRedSocial(mensaje) {
    if (!mensajeEliminarRedSocial) return;

    mensajeEliminarRedSocial.textContent = mensaje;
    mensajeEliminarRedSocial.hidden = false;
}

function limpiarMensajeEliminarRedSocial() {
    if (!mensajeEliminarRedSocial) return;

    mensajeEliminarRedSocial.textContent = '';
    mensajeEliminarRedSocial.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Buscar red social por ID
|--------------------------------------------------------------------------
*/

function obtenerRedSocialPorId(id) {
    return redesSociales.find((redSocial) => Number(redSocial.id) === Number(id)) ?? null;
}

/*
|--------------------------------------------------------------------------
| Contadores
|--------------------------------------------------------------------------
*/

function actualizarContadoresPaginados(cantidadFiltrada, cantidadTotal) {
    if (totalRedesSociales) {
        totalRedesSociales.textContent =
            cantidadFiltrada === 1
                ? 'Se encontró 1 red social.'
                : `Se encontraron ${cantidadFiltrada} redes sociales.`;
    }

    if (!resumenRedesSociales) return;

    if (cantidadFiltrada === 0) {
        resumenRedesSociales.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaRedesSociales === 'todos') {
        resumenRedesSociales.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaRedesSociales);
    const inicio = (paginaActualRedesSociales - 1) * limite + 1;
    const fin = Math.min(paginaActualRedesSociales * limite, cantidadFiltrada);

    resumenRedesSociales.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

/*
|--------------------------------------------------------------------------
| Estados visuales
|--------------------------------------------------------------------------
*/

function mostrarEstadoCarga() {
    if (tablaRedesSocialesBody) {
        tablaRedesSocialesBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando redes sociales...</span>
                </td>
            </tr>
        `;
    }

    if (totalRedesSociales) totalRedesSociales.textContent = 'Consultando redes sociales...';
    if (resumenRedesSociales) resumenRedesSociales.textContent = 'Cargando registros...';
}

function mostrarEstadoError(mensaje) {
    if (tablaRedesSocialesBody) {
        tablaRedesSocialesBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }

    if (totalRedesSociales) totalRedesSociales.textContent = 'No se pudieron consultar las redes sociales.';
    if (resumenRedesSociales) resumenRedesSociales.textContent = 'No hay información disponible.';
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/

function normalizarTexto(valor) {
    return String(valor ?? '')
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .trim()
        .toLowerCase();
}
})();
