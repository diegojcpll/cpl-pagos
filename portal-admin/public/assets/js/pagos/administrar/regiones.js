'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let regiones = [];

let regionesFiltradasActuales = [];
let paginaActualRegiones = 1;
let registrosPorPaginaRegiones = 5;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaRegionesBody = document.getElementById('tablaRegionesBody');
const totalRegiones = document.getElementById('totalRegiones');
const resumenRegiones = document.getElementById('resumenRegiones');

const buscarRegionInput = document.getElementById('buscarRegion');
const btnLimpiarFiltrosRegion = document.getElementById('btnLimpiarFiltrosRegion');

const registrosPorPaginaRegionesSelect = document.getElementById('registrosPorPaginaRegiones');
const registrosPorPaginaRegionesInferiorSelect = document.getElementById('registrosPorPaginaRegionesInferior');

const paginacionRegionesSuperior = document.getElementById('paginacionRegionesSuperior');
const paginacionRegionesInferior = document.getElementById('paginacionRegionesInferior');

/*
|--------------------------------------------------------------------------
| Elementos del formulario de región natural
|--------------------------------------------------------------------------
*/

const btnNuevaRegion = document.getElementById('btnNuevaRegion');
const modalRegion = document.getElementById('modalRegion');
const formRegion = document.getElementById('formRegion');
const btnCerrarModalRegion = document.getElementById('btnCerrarModalRegion');
const btnCancelarRegion = document.getElementById('btnCancelarRegion');
const tituloModalRegion = document.getElementById('tituloModalRegion');
const descripcionModalRegion = document.getElementById('descripcionModalRegion');
const modoFormularioRegion = document.getElementById('modoFormularioRegion');
const regionId = document.getElementById('regionId');
const regionNombre = document.getElementById('regionNombre');
const regionAbreviatura = document.getElementById('regionAbreviatura');
const textoBtnGuardarRegion = document.getElementById('textoBtnGuardarRegion');
const btnGuardarRegion = document.getElementById('btnGuardarRegion');
const iconoBtnGuardarRegion = document.getElementById('iconoBtnGuardarRegion');
const mensajeFormularioRegion = document.getElementById('mensajeFormularioRegion');
const errorRegionNombre = document.getElementById('errorRegionNombre');
const errorRegionAbreviatura = document.getElementById('errorRegionAbreviatura');

let elementoConFocoAntesDelModal = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de eliminación
|--------------------------------------------------------------------------
*/

const modalEliminarRegion = document.getElementById('modalEliminarRegion');
const btnCerrarModalEliminarRegion = document.getElementById('btnCerrarModalEliminarRegion');
const btnCancelarEliminarRegion = document.getElementById('btnCancelarEliminarRegion');
const btnConfirmarEliminarRegion = document.getElementById('btnConfirmarEliminarRegion');
const descripcionModalEliminarRegion = document.getElementById('descripcionModalEliminarRegion');
const regionEliminarId = document.getElementById('regionEliminarId');
const mensajeEliminarRegion = document.getElementById('mensajeEliminarRegion');
const textoBtnConfirmarEliminarRegion = document.getElementById('textoBtnConfirmarEliminarRegion');

let elementoConFocoAntesDelModalEliminar = null;

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarRegiones();

async function iniciarRegiones() {
    configurarEventos();
    await cargarRegiones();
}

/*
|--------------------------------------------------------------------------
| Configurar eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    document.addEventListener('click', controlarClickPaginacionRegiones);

    buscarRegionInput?.addEventListener('input', () => {
        paginaActualRegiones = 1;
        aplicarFiltros();
    });

    btnLimpiarFiltrosRegion?.addEventListener('click', limpiarFiltrosRegion);

    registrosPorPaginaRegionesSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);
    registrosPorPaginaRegionesInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPagina);

    btnNuevaRegion?.addEventListener('click', abrirModalNuevaRegion);
    btnCerrarModalRegion?.addEventListener('click', cerrarModalRegion);
    btnCancelarRegion?.addEventListener('click', cerrarModalRegion);

    regionNombre?.addEventListener('input', () => {
        regionNombre.classList.remove('is-invalid');
        if (errorRegionNombre) errorRegionNombre.textContent = '';
    });

    regionAbreviatura?.addEventListener('input', (evento) => {
        evento.target.value = evento.target.value.toUpperCase();
        regionAbreviatura.classList.remove('is-invalid');
        if (errorRegionAbreviatura) errorRegionAbreviatura.textContent = '';
    });

    formRegion?.addEventListener('submit', controlarEnvioFormulario);

    document.addEventListener('click', controlarClickDocumento);
    document.addEventListener('keydown', controlarTeclado);
    window.addEventListener('resize', cerrarMenusAcciones);

    btnCerrarModalEliminarRegion?.addEventListener('click', () => cerrarModalEliminarRegion());
    btnCancelarEliminarRegion?.addEventListener('click', () => cerrarModalEliminarRegion());
    btnConfirmarEliminarRegion?.addEventListener('click', confirmarEliminacionRegion);

    // Cerrar cualquier maintenance-modal al hacer clic en su fondo oscuro
    // (mismo patrón data-close-modal que categorias.js).
    document.addEventListener('click', (evento) => {
        const fondo = evento.target.closest('[data-close-modal]');
        if (!fondo) return;

        const cierres = {
            'region': cerrarModalRegion,
            'eliminar-region': () => cerrarModalEliminarRegion(),
        };

        cierres[fondo.dataset.closeModal]?.();
    });
}

/*
|--------------------------------------------------------------------------
| Consultar regiones naturales
|--------------------------------------------------------------------------
*/

async function cargarRegiones() {
    mostrarEstadoCarga();

    try {
        const endpoint = `${window.basePath}/portal-admin/api/pagos/administrar/regiones?action=listar`;

        const respuesta = await fetch(endpoint, {
            method: 'GET',
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar las regiones naturales.');
        }

        regiones = Array.isArray(resultado.data) ? resultado.data : [];

        aplicarFiltros();
    } catch (error) {
        console.error('Error al cargar las regiones naturales:', error);
        mostrarEstadoError(error.message || 'No se pudieron cargar las regiones naturales.');
    }
}

/*
|--------------------------------------------------------------------------
| Aplicar búsqueda
|--------------------------------------------------------------------------
*/

function aplicarFiltros() {
    cerrarMenusAcciones();

    const textoBusqueda = normalizarTexto(buscarRegionInput?.value ?? '');

    const filtradas = regiones.filter((region) => {
        const nombre = normalizarTexto(region.nombre);
        const abreviatura = normalizarTexto(region.abreviatura);

        return (
            textoBusqueda === ''
            || nombre.includes(textoBusqueda)
            || abreviatura.includes(textoBusqueda)
        );
    });

    regionesFiltradasActuales = filtradas;

    const totalPaginas = obtenerTotalPaginasRegiones();

    if (paginaActualRegiones > totalPaginas) {
        paginaActualRegiones = Math.max(totalPaginas, 1);
    }

    renderizarPaginaRegiones();
}

/*
|--------------------------------------------------------------------------
| Limpiar filtros
|--------------------------------------------------------------------------
*/

function limpiarFiltrosRegion() {
    if (buscarRegionInput) buscarRegionInput.value = '';

    paginaActualRegiones = 1;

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
        ?? registrosPorPaginaRegionesSelect?.value
        ?? 'todos'
    );

    registrosPorPaginaRegiones = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaRegionesSelect) registrosPorPaginaRegionesSelect.value = valor;
    if (registrosPorPaginaRegionesInferiorSelect) registrosPorPaginaRegionesInferiorSelect.value = valor;

    paginaActualRegiones = 1;

    renderizarPaginaRegiones();
}

function renderizarPaginaRegiones() {
    const totalResultados = regionesFiltradasActuales.length;
    const totalPaginas = obtenerTotalPaginasRegiones();

    if (paginaActualRegiones > totalPaginas) {
        paginaActualRegiones = Math.max(totalPaginas, 1);
    }

    let registrosPagina = regionesFiltradasActuales;

    if (registrosPorPaginaRegiones !== 'todos') {
        const limite = Number(registrosPorPaginaRegiones);
        const inicio = (paginaActualRegiones - 1) * limite;

        registrosPagina = regionesFiltradasActuales.slice(inicio, inicio + limite);
    }

    renderizarRegiones(registrosPagina);
    actualizarContadoresPaginados(totalResultados, regiones.length);
    renderizarPaginacionRegiones(totalPaginas);
}

function obtenerTotalPaginasRegiones() {
    if (registrosPorPaginaRegiones === 'todos') return 1;

    const limite = Number(registrosPorPaginaRegiones);

    if (limite <= 0) return 1;

    return Math.max(1, Math.ceil(regionesFiltradasActuales.length / limite));
}

function cambiarPaginaRegiones(pagina) {
    const totalPaginas = obtenerTotalPaginasRegiones();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualRegiones) return;

    paginaActualRegiones = pagina;

    renderizarPaginaRegiones();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionRegiones(totalPaginas) {
    const html = crearControlesPaginacionRegiones(totalPaginas);

    [paginacionRegionesSuperior, paginacionRegionesInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionRegiones(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesRegiones(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActualRegiones;

        return `
            <button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}
            >${pagina}</button>
        `;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualRegiones - 1}"
            aria-label="Página anterior" title="Página anterior" ${paginaActualRegiones <= 1 ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>

        ${botones}

        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualRegiones + 1}"
            aria-label="Página siguiente" title="Página siguiente" ${paginaActualRegiones >= paginasDisponibles ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function obtenerPaginasVisiblesRegiones(totalPaginas) {
    if (totalPaginas <= 5) return Array.from({ length: totalPaginas }, (_, i) => i + 1);
    if (paginaActualRegiones <= 3) return [1, 2, 3, '...', totalPaginas];
    if (paginaActualRegiones >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    return [1, '...', paginaActualRegiones, '...', totalPaginas];
}

function controlarClickPaginacionRegiones(evento) {
    const boton = evento.target.closest('[data-pagination-page]');

    if (!boton || boton.disabled) return;

    cambiarPaginaRegiones(Number(boton.dataset.paginationPage));
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function renderizarRegiones(registros) {
    if (!tablaRegionesBody) return;

    if (registros.length === 0) {
        tablaRegionesBody.innerHTML = `
            <tr>
                <td colspan="4" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron regiones naturales.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaRegionesBody.innerHTML = registros.map(crearFilaRegion).join('');
}

/*
|--------------------------------------------------------------------------
| Crear fila de región natural
|--------------------------------------------------------------------------
*/

function crearFilaRegion(region) {
    const permisos = window.regionPermissions ?? {};
    const id = escaparHtml(region.id);
    const nombre = escaparHtml(region.nombre);
    const abreviatura = escaparHtml(region.abreviatura);

    const botonEditar = permisos.canEdit
        ? `
            <button type="button" class="row-actions-button" data-action="editar" data-id="${id}" title="Editar región natural" aria-label="Editar ${nombre}">
                <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
            </button>
        `
        : '';

    const botonEliminar = permisos.canDelete
        ? `
            <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${id}" title="Eliminar región natural" aria-label="Eliminar ${nombre}">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            </button>
        `
        : '';

    return `
        <tr>
            <td>${id}</td>
            <td class="category-name">${nombre}</td>
            <td>${abreviatura !== '' ? abreviatura : '-'}</td>
            <td class="column-actions">
                <div class="row-actions row-actions--inline">
                    ${botonEditar}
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
        seleccionarRegionParaEditar(id);
        return;
    }

    if (accion === 'eliminar') {
        cerrarMenusAcciones();
        seleccionarRegionParaEliminar(id);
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

    if (modalEliminarRegion && !modalEliminarRegion.hidden) {
        cerrarModalEliminarRegion();
        return;
    }

    if (modalRegion && !modalRegion.hidden) {
        cerrarModalRegion();
        return;
    }

    cerrarMenusAcciones();
}

/*
|--------------------------------------------------------------------------
| Crear / editar región natural
|--------------------------------------------------------------------------
*/

function seleccionarRegionParaEditar(id) {
    const region = obtenerRegionPorId(id);

    if (!region) {
        console.error('No se encontró la región natural seleccionada.');
        return;
    }

    abrirModalEditarRegion(region);
}

function abrirModalNuevaRegion() {
    if (!modalRegion || !formRegion) return;

    elementoConFocoAntesDelModal = document.activeElement;

    formRegion.reset();
    limpiarErroresFormularioRegion();

    if (modoFormularioRegion) modoFormularioRegion.value = 'crear';
    if (regionId) regionId.value = '';
    if (tituloModalRegion) tituloModalRegion.textContent = 'Nueva región natural';
    if (descripcionModalRegion) descripcionModalRegion.textContent = 'Disponible al registrar ubigeos.';
    cambiarEstadoBotonGuardar(false);

    mostrarModalRegion();
}

function abrirModalEditarRegion(region) {
    if (!modalRegion || !formRegion) return;

    elementoConFocoAntesDelModal = document.activeElement;

    formRegion.reset();
    limpiarErroresFormularioRegion();

    if (modoFormularioRegion) modoFormularioRegion.value = 'editar';
    if (regionId) regionId.value = region.id;
    if (regionNombre) regionNombre.value = region.nombre ?? '';
    if (regionAbreviatura) regionAbreviatura.value = region.abreviatura ?? '';
    if (tituloModalRegion) tituloModalRegion.textContent = 'Editar región natural';
    if (descripcionModalRegion) descripcionModalRegion.textContent = 'Actualiza los datos de la región natural seleccionada.';
    cambiarEstadoBotonGuardar(false);

    mostrarModalRegion();
}

function mostrarModalRegion() {
    if (!modalRegion) return;

    cerrarMenusAcciones();

    modalRegion.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        regionNombre?.focus();
    }, 0);
}

function cerrarModalRegion() {
    if (!modalRegion) return;

    modalRegion.hidden = true;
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

    limpiarErroresFormularioRegion();

    const modo = modoFormularioRegion?.value ?? 'crear';

    if (modo === 'editar') {
        const id = Number(regionId?.value ?? 0);

        if (id <= 0) {
            mostrarMensajeFormularioRegion('No se pudo identificar la región natural seleccionada.');
            return;
        }
    }

    const nombre = String(regionNombre?.value ?? '').replace(/\s+/g, ' ').trim();
    const abreviatura = String(regionAbreviatura?.value ?? '').trim().toUpperCase();

    let formularioValido = true;

    if (nombre === '') {
        mostrarErrorCampoRegion(regionNombre, errorRegionNombre, 'Ingresa el nombre de la región natural.');
        formularioValido = false;
    } else if (nombre.length > 255) {
        mostrarErrorCampoRegion(regionNombre, errorRegionNombre, 'El nombre admite como máximo 255 caracteres.');
        formularioValido = false;
    }

    if (abreviatura.length > 50) {
        mostrarErrorCampoRegion(regionAbreviatura, errorRegionAbreviatura, 'La abreviatura admite como máximo 50 caracteres.');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormularioRegion('Revisa los campos señalados.');
        return;
    }

    if (regionNombre) regionNombre.value = nombre;
    if (regionAbreviatura) regionAbreviatura.value = abreviatura;

    if (modo === 'editar') {
        await actualizarRegion({
            regnat_id: Number(regionId?.value ?? 0),
            regnat_nombre: nombre,
            regnat_abreviatura: abreviatura
        });
        return;
    }

    await crearRegion({
        regnat_nombre: nombre,
        regnat_abreviatura: abreviatura
    });
}

/*
|--------------------------------------------------------------------------
| Registrar región natural
|--------------------------------------------------------------------------
*/

async function crearRegion(datosRegion) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/pagos/administrar/regiones?action=crear`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(datosRegion)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiRegion(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo registrar la región natural.');
        }

        cerrarModalRegion();
        await cargarRegiones();
    } catch (error) {
        console.error('Error al registrar la región natural:', error);
        mostrarMensajeFormularioRegion(error.message || 'No se pudo registrar la región natural.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

/*
|--------------------------------------------------------------------------
| Actualizar región natural
|--------------------------------------------------------------------------
*/

async function actualizarRegion(datosRegion) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/pagos/administrar/regiones?action=actualizar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(datosRegion)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiRegion(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo actualizar la región natural.');
        }

        cerrarModalRegion();
        await cargarRegiones();
    } catch (error) {
        console.error('Error al actualizar la región natural:', error);
        mostrarMensajeFormularioRegion(error.message || 'No se pudo actualizar la región natural.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function mostrarErroresApiRegion(errors) {
    if (errors.regnat_nombre) {
        mostrarErrorCampoRegion(regionNombre, errorRegionNombre, errors.regnat_nombre);
    }

    if (errors.regnat_abreviatura) {
        mostrarErrorCampoRegion(regionAbreviatura, errorRegionAbreviatura, errors.regnat_abreviatura);
    }
}

function mostrarErrorCampoRegion(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormularioRegion() {
    regionNombre?.classList.remove('is-invalid');
    regionAbreviatura?.classList.remove('is-invalid');

    if (errorRegionNombre) errorRegionNombre.textContent = '';
    if (errorRegionAbreviatura) errorRegionAbreviatura.textContent = '';

    if (mensajeFormularioRegion) {
        mensajeFormularioRegion.textContent = '';
        mensajeFormularioRegion.hidden = true;
    }
}

function mostrarMensajeFormularioRegion(mensaje) {
    if (!mensajeFormularioRegion) return;

    mensajeFormularioRegion.textContent = mensaje;
    mensajeFormularioRegion.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarRegion) return;

    btnGuardarRegion.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título del
    // modal, así que el botón no repite el nombre de la región.
    const texto = guardando ? 'Guardando...' : 'Aceptar';
    if (textoBtnGuardarRegion) textoBtnGuardarRegion.textContent = texto;
    btnGuardarRegion.setAttribute('title', texto);
    if (iconoBtnGuardarRegion) {
        iconoBtnGuardarRegion.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Eliminar región natural
|--------------------------------------------------------------------------
*/

function seleccionarRegionParaEliminar(id) {
    const region = obtenerRegionPorId(id);

    if (!region) {
        console.error('No se encontró la región natural seleccionada.');
        return;
    }

    abrirModalEliminarRegion(region);
}

function abrirModalEliminarRegion(region) {
    if (!modalEliminarRegion) return;

    elementoConFocoAntesDelModalEliminar = document.activeElement;

    if (regionEliminarId) regionEliminarId.value = String(region.id);

    if (descripcionModalEliminarRegion) {
        descripcionModalEliminarRegion.textContent = `¿Deseas eliminar permanentemente la región natural "${region.nombre}"?`;
    }

    limpiarMensajeEliminarRegion();
    cerrarMenusAcciones();

    modalEliminarRegion.hidden = false;
    document.body.classList.add('maintenance-modal-open');

    window.setTimeout(() => {
        btnConfirmarEliminarRegion?.focus();
    }, 0);
}

function cerrarModalEliminarRegion(forzarCierre = false) {
    if (btnConfirmarEliminarRegion?.disabled && !forzarCierre) return;

    if (!modalEliminarRegion) return;

    modalEliminarRegion.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    limpiarMensajeEliminarRegion();

    if (regionEliminarId) regionEliminarId.value = '';

    if (
        elementoConFocoAntesDelModalEliminar instanceof HTMLElement
        && document.body.contains(elementoConFocoAntesDelModalEliminar)
    ) {
        elementoConFocoAntesDelModalEliminar.focus();
    }

    elementoConFocoAntesDelModalEliminar = null;
}

async function confirmarEliminacionRegion() {
    const id = Number(regionEliminarId?.value ?? 0);
    const region = obtenerRegionPorId(id);

    if (!region) {
        mostrarMensajeEliminarRegion('No se pudo identificar la región natural seleccionada.');
        return;
    }

    limpiarMensajeEliminarRegion();
    cambiarEstadoBotonEliminar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/pagos/administrar/regiones?action=eliminar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ regnat_id: id })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar la región natural.');
        }

        cambiarEstadoBotonEliminar(false);
        cerrarModalEliminarRegion(true);

        await cargarRegiones();
    } catch (error) {
        console.error('Error al eliminar la región natural:', error);
        mostrarMensajeEliminarRegion(error.message || 'No se pudo eliminar la región natural.');
    } finally {
        cambiarEstadoBotonEliminar(false);
    }
}

function cambiarEstadoBotonEliminar(procesando) {
    if (!btnConfirmarEliminarRegion) return;

    btnConfirmarEliminarRegion.disabled = procesando;

    if (!textoBtnConfirmarEliminarRegion) return;

    textoBtnConfirmarEliminarRegion.textContent = procesando ? 'Eliminando...' : 'Eliminar';
}

function mostrarMensajeEliminarRegion(mensaje) {
    if (!mensajeEliminarRegion) return;

    mensajeEliminarRegion.textContent = mensaje;
    mensajeEliminarRegion.hidden = false;
}

function limpiarMensajeEliminarRegion() {
    if (!mensajeEliminarRegion) return;

    mensajeEliminarRegion.textContent = '';
    mensajeEliminarRegion.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Buscar región natural por ID
|--------------------------------------------------------------------------
*/

function obtenerRegionPorId(id) {
    return regiones.find((region) => Number(region.id) === Number(id)) ?? null;
}

/*
|--------------------------------------------------------------------------
| Contadores
|--------------------------------------------------------------------------
*/

function actualizarContadoresPaginados(cantidadFiltrada, cantidadTotal) {
    if (totalRegiones) {
        totalRegiones.textContent =
            cantidadFiltrada === 1
                ? 'Se encontró 1 región natural.'
                : `Se encontraron ${cantidadFiltrada} regiones naturales.`;
    }

    if (!resumenRegiones) return;

    if (cantidadFiltrada === 0) {
        resumenRegiones.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaRegiones === 'todos') {
        resumenRegiones.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaRegiones);
    const inicio = (paginaActualRegiones - 1) * limite + 1;
    const fin = Math.min(paginaActualRegiones * limite, cantidadFiltrada);

    resumenRegiones.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

/*
|--------------------------------------------------------------------------
| Estados visuales
|--------------------------------------------------------------------------
*/

function mostrarEstadoCarga() {
    if (tablaRegionesBody) {
        tablaRegionesBody.innerHTML = `
            <tr>
                <td colspan="4" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando regiones naturales...</span>
                </td>
            </tr>
        `;
    }

    if (totalRegiones) totalRegiones.textContent = 'Consultando regiones naturales...';
    if (resumenRegiones) resumenRegiones.textContent = 'Cargando registros...';
}

function mostrarEstadoError(mensaje) {
    if (tablaRegionesBody) {
        tablaRegionesBody.innerHTML = `
            <tr>
                <td colspan="4" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }

    if (totalRegiones) totalRegiones.textContent = 'No se pudieron consultar las regiones naturales.';
    if (resumenRegiones) resumenRegiones.textContent = 'No hay información disponible.';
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
