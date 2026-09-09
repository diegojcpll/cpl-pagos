'use strict';

/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let estadosHabilitacion = [];

let estadosHabilitacionFiltradasActuales = [];
let paginaActualEstadosHabilitacion = 1;
let registrosPorPaginaEstadosHabilitacion = 'todos';

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaEstadosHabilitacionBody = document.getElementById(
    'tablaEstadosHabilitacionBody'
);

const totalEstadosHabilitacion = document.getElementById(
    'totalEstadosHabilitacion'
);

const resumenEstadosHabilitacion = document.getElementById(
    'resumenEstadosHabilitacion'
);

const buscarEstadoHabilitacionInput = document.getElementById(
    'buscarEstadoHabilitacion'
);

const filtrarEstadoHabilitacionSelect = document.getElementById(
    'filtrarEstadoHabilitacion'
);

const btnLimpiarFiltrosEstadosHabilitacion = document.getElementById(
    'btnLimpiarFiltrosEstadosHabilitacion'
);

const registrosPorPaginaEstadosHabilitacionSelect =
    document.getElementById(
        'registrosPorPaginaEstadosHabilitacion'
    );

const registrosPorPaginaEstadosHabilitacionInferiorSelect =
    document.getElementById(
        'registrosPorPaginaEstadosHabilitacionInferior'
    );

const paginacionEstadosHabilitacionSuperior =
    document.getElementById(
        'paginacionEstadosHabilitacionSuperior'
    );

const paginacionEstadosHabilitacionInferior =
    document.getElementById(
        'paginacionEstadosHabilitacionInferior'
    );

/*
|--------------------------------------------------------------------------
| Elementos del formulario de estado de habilitación
|--------------------------------------------------------------------------
*/

const btnNuevoEstadoHabilitacion = document.getElementById(
    'btnNuevoEstadoHabilitacion'
);

const modalEstadoHabilitacion = document.getElementById(
    'modalEstadoHabilitacion'
);

const formEstadoHabilitacion = document.getElementById(
    'formEstadoHabilitacion'
);

const btnCerrarModalEstadoHabilitacion = document.getElementById(
    'btnCerrarModalEstadoHabilitacion'
);

const btnCancelarEstadoHabilitacion = document.getElementById(
    'btnCancelarEstadoHabilitacion'
);

const tituloModalEstadoHabilitacion = document.getElementById(
    'tituloModalEstadoHabilitacion'
);

const descripcionModalEstadoHabilitacion = document.getElementById(
    'descripcionModalEstadoHabilitacion'
);

const modoFormularioEstadoHabilitacion = document.getElementById(
    'modoFormularioEstadoHabilitacion'
);

const estadoHabilitacionId = document.getElementById(
    'estadoHabilitacionId'
);

const estadoHabilitacionNombre = document.getElementById(
    'estadoHabilitacionNombre'
);

const estadoHabilitacionAbreviatura = document.getElementById(
    'estadoHabilitacionAbreviatura'
);

const textoBtnGuardarEstadoHabilitacion = document.getElementById(
    'textoBtnGuardarEstadoHabilitacion'
);

const btnGuardarEstadoHabilitacion = document.getElementById(
    'btnGuardarEstadoHabilitacion'
);

const mensajeFormularioEstadoHabilitacion = document.getElementById(
    'mensajeFormularioEstadoHabilitacion'
);

const errorEstadoHabilitacionNombre = document.getElementById(
    'errorEstadoHabilitacionNombre'
);

const errorEstadoHabilitacionAbreviatura = document.getElementById(
    'errorEstadoHabilitacionAbreviatura'
);

let elementoConFocoAntesDelModal = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de cambio de estado
|--------------------------------------------------------------------------
*/

const modalEstadoRegistroHabilitacion = document.getElementById(
    'modalEstadoRegistroHabilitacion'
);

const btnCerrarModalEstadoRegistroHabilitacion = document.getElementById(
    'btnCerrarModalEstadoRegistroHabilitacion'
);

const btnCancelarEstadoRegistroHabilitacion = document.getElementById(
    'btnCancelarEstadoRegistroHabilitacion'
);

const btnConfirmarEstadoRegistroHabilitacion = document.getElementById(
    'btnConfirmarEstadoRegistroHabilitacion'
);

const tituloModalEstadoRegistroHabilitacion = document.getElementById(
    'tituloModalEstadoRegistroHabilitacion'
);

const descripcionModalEstadoRegistroHabilitacion = document.getElementById(
    'descripcionModalEstadoRegistroHabilitacion'
);

const ayudaModalEstadoRegistroHabilitacion = document.getElementById(
    'ayudaModalEstadoRegistroHabilitacion'
);

const iconoModalEstadoRegistroHabilitacion = document.getElementById(
    'iconoModalEstadoRegistroHabilitacion'
);

const estadoHabilitacionEstadoId = document.getElementById(
    'estadoHabilitacionEstadoId'
);

const estadoHabilitacionNuevoEstado = document.getElementById(
    'estadoHabilitacionNuevoEstado'
);

const mensajeEstadoRegistroHabilitacion = document.getElementById(
    'mensajeEstadoRegistroHabilitacion'
);

const textoBtnConfirmarEstadoRegistroHabilitacion =
    document.getElementById(
        'textoBtnConfirmarEstadoRegistroHabilitacion'
    );

let elementoConFocoAntesDelModalEstado = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de eliminación
|--------------------------------------------------------------------------
*/

const modalEliminarEstadoHabilitacion = document.getElementById(
    'modalEliminarEstadoHabilitacion'
);

const btnCerrarModalEliminarEstadoHabilitacion =
    document.getElementById(
        'btnCerrarModalEliminarEstadoHabilitacion'
    );

const btnCancelarEliminarEstadoHabilitacion =
    document.getElementById(
        'btnCancelarEliminarEstadoHabilitacion'
    );

const btnConfirmarEliminarEstadoHabilitacion =
    document.getElementById(
        'btnConfirmarEliminarEstadoHabilitacion'
    );

const descripcionModalEliminarEstadoHabilitacion =
    document.getElementById(
        'descripcionModalEliminarEstadoHabilitacion'
    );

const estadoHabilitacionEliminarId = document.getElementById(
    'estadoHabilitacionEliminarId'
);

const mensajeEliminarEstadoHabilitacion =
    document.getElementById(
        'mensajeEliminarEstadoHabilitacion'
    );

const textoBtnConfirmarEliminarEstadoHabilitacion =
    document.getElementById(
        'textoBtnConfirmarEliminarEstadoHabilitacion'
    );

let elementoConFocoAntesDelModalEliminar = null;

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarEstadosHabilitacion();

async function iniciarEstadosHabilitacion() {
    configurarEventos();
    await cargarEstadosHabilitacion();
}

/*
|--------------------------------------------------------------------------
| Configurar eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    document.addEventListener(
        'click',
        controlarClickPaginacionEstadosHabilitacion
    );

    buscarEstadoHabilitacionInput?.addEventListener(
        'input',
        () => {
            paginaActualEstadosHabilitacion = 1;
            aplicarFiltros();
        }
    );

    filtrarEstadoHabilitacionSelect?.addEventListener(
        'change',
        () => {
            paginaActualEstadosHabilitacion = 1;
            aplicarFiltros();
        }
    );

    btnLimpiarFiltrosEstadosHabilitacion?.addEventListener(
        'click',
        limpiarFiltrosEstadosHabilitacion
    );

    registrosPorPaginaEstadosHabilitacionSelect?.addEventListener(
        'change',
        controlarCambioRegistrosPorPaginaEstadosHabilitacion
    );

    registrosPorPaginaEstadosHabilitacionInferiorSelect?.addEventListener(
        'change',
        controlarCambioRegistrosPorPaginaEstadosHabilitacion
    );

    btnNuevoEstadoHabilitacion?.addEventListener(
        'click',
        abrirModalNuevoEstadoHabilitacion
    );

    btnCerrarModalEstadoHabilitacion?.addEventListener(
        'click',
        cerrarModalEstadoHabilitacion
    );

    btnCancelarEstadoHabilitacion?.addEventListener(
        'click',
        cerrarModalEstadoHabilitacion
    );

    modalEstadoHabilitacion?.addEventListener(
        'click',
        controlarClickModal
    );

    estadoHabilitacionAbreviatura?.addEventListener(
        'input',
        convertirAbreviaturaMayusculas
    );

    estadoHabilitacionNombre?.addEventListener(
        'input',
        () => {
            estadoHabilitacionNombre.classList.remove('is-invalid');

            if (errorEstadoHabilitacionNombre) {
                errorEstadoHabilitacionNombre.textContent = '';
            }
        }
    );

    estadoHabilitacionAbreviatura?.addEventListener(
        'input',
        () => {
            estadoHabilitacionAbreviatura.classList.remove('is-invalid');

            if (errorEstadoHabilitacionAbreviatura) {
                errorEstadoHabilitacionAbreviatura.textContent = '';
            }
        }
    );

    formEstadoHabilitacion?.addEventListener(
        'submit',
        controlarEnvioTemporalFormulario
    );

    document.addEventListener(
        'click',
        controlarClickDocumento
    );

    document.addEventListener(
        'keydown',
        controlarTeclado
    );

    window.addEventListener(
        'resize',
        cerrarMenusAcciones
    );

    btnCerrarModalEstadoRegistroHabilitacion?.addEventListener(
        'click',
        cerrarModalEstadoEstadoHabilitacion
    );

    btnCancelarEstadoRegistroHabilitacion?.addEventListener(
        'click',
        cerrarModalEstadoEstadoHabilitacion
    );

    btnConfirmarEstadoRegistroHabilitacion?.addEventListener(
        'click',
        confirmarEstadoEstadoHabilitacionTemporalmente
    );

    modalEstadoRegistroHabilitacion?.addEventListener(
        'click',
        controlarClickModalEstadoEstadoHabilitacion
    );

    btnCerrarModalEliminarEstadoHabilitacion?.addEventListener(
        'click',
        () => cerrarModalEliminarEstadoHabilitacion()
    );

    btnCancelarEliminarEstadoHabilitacion?.addEventListener(
        'click',
        () => cerrarModalEliminarEstadoHabilitacion()
    );

    btnConfirmarEliminarEstadoHabilitacion?.addEventListener(
        'click',
        confirmarEliminacionTemporalmente
    );

    modalEliminarEstadoHabilitacion?.addEventListener(
        'click',
        controlarClickModalEliminarEstadoHabilitacion
    );
}

/*
|--------------------------------------------------------------------------
| Consultar estados de habilitación
|--------------------------------------------------------------------------
*/

async function cargarEstadosHabilitacion() {
    mostrarEstadoCarga();

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'estados_habilitacion.php?action=listar';

        const respuesta = await fetch(endpoint, {
            method: 'GET',
            headers: {
                Accept: 'application/json'
            },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(
                resultado.msg
                || 'No se pudieron cargar las estados de habilitación.'
            );
        }

        estadosHabilitacion = Array.isArray(resultado.data)
            ? resultado.data
            : [];

        aplicarFiltros();
    } catch (error) {
        console.error(
            'Error al cargar las estados de habilitación:',
            error
        );

        mostrarEstadoError(
            error.message
            || 'No se pudieron cargar las estados de habilitación.'
        );
    }
}

/*
|--------------------------------------------------------------------------
| Aplicar búsqueda y filtro
|--------------------------------------------------------------------------
*/

function limpiarFiltrosEstadosHabilitacion() {
    if (buscarEstadoHabilitacionInput) buscarEstadoHabilitacionInput.value = '';
    if (filtrarEstadoHabilitacionSelect) filtrarEstadoHabilitacionSelect.value = '';

    paginaActualEstadosHabilitacion = 1;
    aplicarFiltros();
}

function aplicarFiltros() {
    cerrarMenusAcciones();

    const textoBusqueda = normalizarTexto(
        buscarEstadoHabilitacionInput?.value ?? ''
    );

    const estadoSeleccionado = String(
        filtrarEstadoHabilitacionSelect?.value ?? ''
    );

    const estadosHabilitacionFiltradas = estadosHabilitacion.filter(
        (estadoHabilitacion) => {
            const nombre = normalizarTexto(
                estadoHabilitacion.nombre
            );

            const abreviatura = normalizarTexto(
                estadoHabilitacion.abreviatura
            );

            const coincideBusqueda =
                textoBusqueda === ''
                || nombre.includes(textoBusqueda)
                || abreviatura.includes(textoBusqueda);

            const coincideEstado =
                estadoSeleccionado === ''
                || String(estadoHabilitacion.estado)
                === estadoSeleccionado;

            return coincideBusqueda && coincideEstado;
        }
    );

    estadosHabilitacionFiltradasActuales = estadosHabilitacionFiltradas;

    const totalPaginas = obtenerTotalPaginasEstadosHabilitacion();

    if (paginaActualEstadosHabilitacion > totalPaginas) {
        paginaActualEstadosHabilitacion = Math.max(totalPaginas, 1);
    }

    renderizarPaginaEstadosHabilitacion();
}

/*
|--------------------------------------------------------------------------
| Paginación
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaEstadosHabilitacion(evento) {
    const valor = String(
        evento?.target?.value
        ?? registrosPorPaginaEstadosHabilitacionSelect?.value
        ?? 'todos'
    );

    registrosPorPaginaEstadosHabilitacion =
        valor === 'todos'
            ? 'todos'
            : Number(valor);

    if (registrosPorPaginaEstadosHabilitacionSelect) {
        registrosPorPaginaEstadosHabilitacionSelect.value = valor;
    }

    if (registrosPorPaginaEstadosHabilitacionInferiorSelect) {
        registrosPorPaginaEstadosHabilitacionInferiorSelect.value = valor;
    }

    paginaActualEstadosHabilitacion = 1;

    renderizarPaginaEstadosHabilitacion();
}

function renderizarPaginaEstadosHabilitacion() {
    const totalResultados = estadosHabilitacionFiltradasActuales.length;
    const totalPaginas = obtenerTotalPaginasEstadosHabilitacion();

    if (paginaActualEstadosHabilitacion > totalPaginas) {
        paginaActualEstadosHabilitacion = Math.max(totalPaginas, 1);
    }

    let registrosPagina = estadosHabilitacionFiltradasActuales;

    if (registrosPorPaginaEstadosHabilitacion !== 'todos') {
        const limite = Number(registrosPorPaginaEstadosHabilitacion);
        const inicio = (paginaActualEstadosHabilitacion - 1) * limite;

        registrosPagina = estadosHabilitacionFiltradasActuales.slice(
            inicio,
            inicio + limite
        );
    }

    renderizarEstadosHabilitacion(registrosPagina);

    actualizarContadores(
        totalResultados,
        estadosHabilitacion.length
    );

    renderizarPaginacionEstadosHabilitacion(totalPaginas);
}

function obtenerTotalPaginasEstadosHabilitacion() {
    if (registrosPorPaginaEstadosHabilitacion === 'todos') {
        return 1;
    }

    const limite = Number(registrosPorPaginaEstadosHabilitacion);

    if (limite <= 0) {
        return 1;
    }

    return Math.max(
        1,
        Math.ceil(estadosHabilitacionFiltradasActuales.length / limite)
    );
}

function cambiarPaginaEstadosHabilitacion(pagina) {
    const totalPaginas = obtenerTotalPaginasEstadosHabilitacion();

    if (
        pagina < 1
        || pagina > totalPaginas
        || pagina === paginaActualEstadosHabilitacion
    ) {
        return;
    }

    paginaActualEstadosHabilitacion = pagina;

    renderizarPaginaEstadosHabilitacion();

    document
        .querySelector('.maintenance-list-card')
        ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionEstadosHabilitacion(totalPaginas) {
    const contenedorSuperior = document.getElementById(
        'paginacionEstadosHabilitacionSuperior'
    );

    const contenedorInferior = document.getElementById(
        'paginacionEstadosHabilitacionInferior'
    );

    const html = crearControlesPaginacionEstadosHabilitacion(totalPaginas);

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) {
            return;
        }

        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionEstadosHabilitacion(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);

    const paginasVisibles = obtenerPaginasVisiblesEstadosHabilitacion(
        paginasDisponibles
    );

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return `
                <span class="maintenance-pagination__ellipsis" aria-hidden="true">
                    ...
                </span>
            `;
        }

        const activa = Number(pagina) === paginaActualEstadosHabilitacion;

        return `
            <button
                type="button"
                class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}"
                aria-label="Ir a la página ${pagina}"
                ${activa ? 'aria-current="page"' : ''}
            >
                ${pagina}
            </button>
        `;
    }).join('');

    return `
        <button
            type="button"
            class="maintenance-pagination__button"
            data-pagination-page="${paginaActualEstadosHabilitacion - 1}"
            aria-label="Página anterior"
            title="Página anterior"
            ${paginaActualEstadosHabilitacion <= 1 ? 'disabled' : ''}
        >
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>

        ${botones}

        <button
            type="button"
            class="maintenance-pagination__button"
            data-pagination-page="${paginaActualEstadosHabilitacion + 1}"
            aria-label="Página siguiente"
            title="Página siguiente"
            ${paginaActualEstadosHabilitacion >= paginasDisponibles ? 'disabled' : ''}
        >
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
    `;
}

function obtenerPaginasVisiblesEstadosHabilitacion(totalPaginas) {
    if (totalPaginas <= 5) {
        return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    }

    if (paginaActualEstadosHabilitacion <= 3) {
        return [1, 2, 3, '...', totalPaginas];
    }

    if (paginaActualEstadosHabilitacion >= totalPaginas - 2) {
        return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    }

    return [1, '...', paginaActualEstadosHabilitacion, '...', totalPaginas];
}

function controlarClickPaginacionEstadosHabilitacion(evento) {
    const boton = evento.target.closest('[data-pagination-page]');

    if (!boton || boton.disabled) {
        return;
    }

    const pagina = Number(boton.dataset.paginationPage);

    cambiarPaginaEstadosHabilitacion(pagina);
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function renderizarEstadosHabilitacion(registros) {
    if (!tablaEstadosHabilitacionBody) {
        return;
    }

    if (registros.length === 0) {
        tablaEstadosHabilitacionBody.innerHTML = `
            <tr>
                <td
                    colspan="5"
                    class="maintenance-table-empty"
                >
                    <i
                        class="fa-regular fa-folder-open"
                        aria-hidden="true"
                    ></i>

                    <span>
                        No se encontraron estados de habilitación.
                    </span>
                </td>
            </tr>
        `;

        return;
    }

    tablaEstadosHabilitacionBody.innerHTML = registros
        .map(crearFilaEstadoHabilitacion)
        .join('');
}

/*
|--------------------------------------------------------------------------
| Crear fila de estado de habilitación
|--------------------------------------------------------------------------
*/

function crearFilaEstadoHabilitacion(estadoHabilitacion) {
    const estaActiva =
        String(estadoHabilitacion.estado) === '1';

    const claseEstado = estaActiva
        ? 'status-badge--active'
        : 'status-badge--inactive';

    const accionEstado = estaActiva
        ? 'Desactivar'
        : 'Activar';

    const iconoEstado = estaActiva
        ? 'fa-solid fa-ban'
        : 'fa-solid fa-check';

    const id = escaparHtml(estadoHabilitacion.id);
    const nombre = escaparHtml(estadoHabilitacion.nombre);
    const abreviatura = escaparHtml(
        estadoHabilitacion.abreviatura
    );
    return `
        <tr>
            <td>
                ${id}
            </td>

            <td class="category-name">
                ${nombre}
            </td>

            <td>
                ${abreviatura}
            </td>

            <td>
                <span
                    class="status-badge ${claseEstado}"
                >
                    ${escaparHtml(estadoHabilitacion.estado_texto)}
                </span>
            </td>

            <td class="column-actions">
                <div class="row-actions row-actions--inline">

                    <button
                        type="button"
                        class="row-actions-button"
                        data-action="editar"
                        data-id="${id}"
                        title="Editar estado de habilitación"
                        aria-label="Editar ${nombre}"
                    >
                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                    </button>

                    <button
                        type="button"
                        class="row-actions-button ${estaActiva ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}"
                        data-action="cambiar-estado"
                        data-id="${id}"
                        title="${accionEstado}"
                        aria-label="${accionEstado} ${nombre}"
                    >
                        <i class="${iconoEstado}" aria-hidden="true"></i>
                    </button>

                    <button
                        type="button"
                        class="row-actions-button row-actions-button--danger"
                        data-action="eliminar"
                        data-id="${id}"
                        title="Eliminar estado de habilitación"
                        aria-label="Eliminar ${nombre}"
                    >
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    </button>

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
    const elementoAccion = evento.target.closest(
        '[data-action]'
    );

    if (!elementoAccion) {
        cerrarMenusAcciones();
        return;
    }

    const accion = elementoAccion.dataset.action;
    const id = Number(elementoAccion.dataset.id);

    if (accion === 'abrir-menu') {
        evento.stopPropagation();

        alternarMenuAcciones(
            id,
            elementoAccion
        );

        return;
    }

    if (accion === 'editar') {
        cerrarMenusAcciones();
        seleccionarEstadoHabilitacionParaEditar(id);
        return;
    }

    if (accion === 'cambiar-estado') {
        cerrarMenusAcciones();
        seleccionarEstadoHabilitacionParaCambiarEstado(id);
        return;
    }
    if (accion === 'eliminar') {
        cerrarMenusAcciones();
        seleccionarEstadoHabilitacionParaEliminar(id);
    }
}

/*
|--------------------------------------------------------------------------
| Menú de acciones
|--------------------------------------------------------------------------
*/

function alternarMenuAcciones(id, boton) {
    const menu = document.querySelector(
        `[data-menu-id="${id}"]`
    );

    if (!menu) {
        return;
    }

    const estabaAbierto = menu.classList.contains(
        'is-open'
    );
    cerrarMenusAcciones();

    if (estabaAbierto) {
        return;
    }

    menu.classList.add('is-open');

    menu.setAttribute(
        'aria-hidden',
        'false'
    );

    boton.setAttribute(
        'aria-expanded',
        'true'
    );
}

function cerrarMenusAcciones() {
    document
        .querySelectorAll('.row-actions-menu.is-open')
        .forEach((menu) => {
            menu.classList.remove('is-open');

            menu.setAttribute(
                'aria-hidden',
                'true'
            );
        });

    document
        .querySelectorAll(
            '.row-actions-button[aria-expanded="true"]'
        )
        .forEach((boton) => {
            boton.setAttribute(
                'aria-expanded',
                'false'
            );
        });
}

function controlarTeclado(evento) {
    if (evento.key !== 'Escape') {
        return;
    }

    if (
        modalEliminarEstadoHabilitacion
        && !modalEliminarEstadoHabilitacion.hidden
    ) {
        cerrarModalEliminarEstadoHabilitacion();
        return;
    }

    if (
        modalEstadoRegistroHabilitacion
        && !modalEstadoRegistroHabilitacion.hidden
    ) {
        cerrarModalEstadoEstadoHabilitacion();
        return;
    }

    if (
        modalEstadoHabilitacion
        && !modalEstadoHabilitacion.hidden
    ) {
        cerrarModalEstadoHabilitacion();
        return;
    }

    cerrarMenusAcciones();
}

/*
|--------------------------------------------------------------------------
| Seleccionar estado de habilitación para editar
|--------------------------------------------------------------------------
*/

function seleccionarEstadoHabilitacionParaEditar(id) {
    const estadoHabilitacion = obtenerEstadoHabilitacionPorId(id);

    if (!estadoHabilitacion) {
        console.error(
            'No se encontró la estado de habilitación seleccionada.'
        );

        return;
    }

    abrirModalEditarEstadoHabilitacion(estadoHabilitacion);
}

/*
|--------------------------------------------------------------------------
| Abrir modal para nueva estado de habilitación
|--------------------------------------------------------------------------
*/

function abrirModalNuevoEstadoHabilitacion() {
    if (!modalEstadoHabilitacion || !formEstadoHabilitacion) {
        return;
    }

    elementoConFocoAntesDelModal =
        document.activeElement;

    formEstadoHabilitacion.reset();

    limpiarErroresFormularioEstadoHabilitacion();

    if (modoFormularioEstadoHabilitacion) {
        modoFormularioEstadoHabilitacion.value = 'crear';
    }

    if (estadoHabilitacionId) {
        estadoHabilitacionId.value = '';
    }

    if (tituloModalEstadoHabilitacion) {
        tituloModalEstadoHabilitacion.textContent =
            'Nueva estado de habilitación';
    }

    if (descripcionModalEstadoHabilitacion) {
        descripcionModalEstadoHabilitacion.textContent =
            'Completa los datos de la estado de habilitación.';
    }

    if (textoBtnGuardarEstadoHabilitacion) {
        textoBtnGuardarEstadoHabilitacion.textContent =
            'Guardar estado de habilitación';
    }

    mostrarModalEstadoHabilitacion();
}

/*
|--------------------------------------------------------------------------
| Abrir modal para editar estado de habilitación
|--------------------------------------------------------------------------
*/

function abrirModalEditarEstadoHabilitacion(estadoHabilitacion) {
    if (!modalEstadoHabilitacion || !formEstadoHabilitacion) {
        return;
    }

    elementoConFocoAntesDelModal =
        document.activeElement;

    formEstadoHabilitacion.reset();

    limpiarErroresFormularioEstadoHabilitacion();

    if (modoFormularioEstadoHabilitacion) {
        modoFormularioEstadoHabilitacion.value = 'editar';
    }

    if (estadoHabilitacionId) {
        estadoHabilitacionId.value = estadoHabilitacion.id;
    }

    if (estadoHabilitacionNombre) {
        estadoHabilitacionNombre.value =
            estadoHabilitacion.nombre ?? '';
    }

    if (estadoHabilitacionAbreviatura) {
        estadoHabilitacionAbreviatura.value =
            estadoHabilitacion.abreviatura ?? '';
    }

    if (tituloModalEstadoHabilitacion) {
        tituloModalEstadoHabilitacion.textContent =
            'Editar estado de habilitación';
    }

    if (descripcionModalEstadoHabilitacion) {
        descripcionModalEstadoHabilitacion.textContent =
            'Actualiza los datos de la estado de habilitación seleccionada.';
    }

    if (textoBtnGuardarEstadoHabilitacion) {
        textoBtnGuardarEstadoHabilitacion.textContent =
            'Guardar cambios';
    }

    mostrarModalEstadoHabilitacion();
}

/*
|--------------------------------------------------------------------------
| Mostrar y cerrar modal
|--------------------------------------------------------------------------
*/

function mostrarModalEstadoHabilitacion() {
    if (!modalEstadoHabilitacion) {
        return;
    }

    cerrarMenusAcciones();

    modalEstadoHabilitacion.hidden = false;

    document.body.classList.add(
        'maintenance-modal-open'
    );

    window.setTimeout(() => {
        estadoHabilitacionNombre?.focus();
    }, 0);
}

function cerrarModalEstadoHabilitacion() {
    if (!modalEstadoHabilitacion) {
        return;
    }

    modalEstadoHabilitacion.hidden = true;

    document.body.classList.remove(
        'maintenance-modal-open'
    );

    if (
        elementoConFocoAntesDelModal
        instanceof HTMLElement
    ) {
        elementoConFocoAntesDelModal.focus();
    }
}

/*
|--------------------------------------------------------------------------
| Eventos internos del modal
|--------------------------------------------------------------------------
*/

function controlarClickModal(evento) {
    const cerrarDesdeFondo = evento.target.closest(
        '[data-close-modal="estadoHabilitacion"]'
    );

    if (cerrarDesdeFondo) {
        cerrarModalEstadoHabilitacion();
    }
}

function convertirAbreviaturaMayusculas(evento) {
    evento.target.value = String(
        evento.target.value ?? ''
    )
        .replace(/[^a-zA-ZáéíóúÁÉÍÓÚñÑ]/g, '')
        .toUpperCase()
        .slice(0, 3);
}

/*
|--------------------------------------------------------------------------
| Envío temporal
|--------------------------------------------------------------------------
*/

async function controlarEnvioTemporalFormulario(evento) {
    evento.preventDefault();

    limpiarErroresFormularioEstadoHabilitacion();

    const modo = modoFormularioEstadoHabilitacion?.value
        ?? 'crear';

    /*
     * En este paso solo implementamos el registro.
     * La edición se conectará posteriormente.
     */
    if (modo === 'editar') {
        const id = Number(
            estadoHabilitacionId?.value ?? 0
        );

        if (id <= 0) {
            mostrarMensajeFormularioEstadoHabilitacion(
                'No se pudo identificar la estado de habilitación seleccionada.'
            );

            return;
        }
    }

    const nombre = String(
        estadoHabilitacionNombre?.value ?? ''
    )
        .replace(/\s+/g, ' ')
        .trim();

    const abreviatura = String(
        estadoHabilitacionAbreviatura?.value ?? ''
    )
        .trim()
        .toUpperCase();

    let formularioValido = true;

    /*
     * Validar nombre.
     */
    if (nombre === '') {
        mostrarErrorCampoEstadoHabilitacion(
            estadoHabilitacionNombre,
            errorEstadoHabilitacionNombre,
            'Ingresa el nombre de la estado de habilitación.'
        );

        formularioValido = false;
    } else if (nombre.length > 255) {
        mostrarErrorCampoEstadoHabilitacion(
            estadoHabilitacionNombre,
            errorEstadoHabilitacionNombre,
            'El nombre admite como máximo 255 caracteres.'
        );

        formularioValido = false;
    }

    /*
     * Validar abreviatura.
     */
    if (abreviatura === '') {
        mostrarErrorCampoEstadoHabilitacion(
            estadoHabilitacionAbreviatura,
            errorEstadoHabilitacionAbreviatura,
            'Ingresa la abreviatura.'
        );

        formularioValido = false;
    } else if (!/^[A-Z]{3}$/.test(abreviatura)) {
        mostrarErrorCampoEstadoHabilitacion(
            estadoHabilitacionAbreviatura,
            errorEstadoHabilitacionAbreviatura,
            'La abreviatura debe contener exactamente tres letras.'
        );

        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormularioEstadoHabilitacion(
            'Revisa los campos señalados.'
        );

        return;
    }

    if (estadoHabilitacionNombre) {
        estadoHabilitacionNombre.value = nombre;
    }

    if (estadoHabilitacionAbreviatura) {
        estadoHabilitacionAbreviatura.value = abreviatura;
    }

    if (modo === 'editar') {
        await actualizarEstadoHabilitacion({
            esthab_id: Number(estadoHabilitacionId?.value ?? 0),
            esthab_nombre: nombre,
            esthab_abreviatura: abreviatura
        });

        return;
    }

    await crearEstadoHabilitacion({
        esthab_nombre: nombre,
        esthab_abreviatura: abreviatura
    });
}

/*
|--------------------------------------------------------------------------
| Registrar estado de habilitación
|--------------------------------------------------------------------------
*/

async function crearEstadoHabilitacion(datosEstadoHabilitacion) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'estados_habilitacion.php?action=crear';

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify(datosEstadoHabilitacion)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiEstadoHabilitacion(
                resultado.errors ?? {}
            );

            throw new Error(
                resultado.msg
                || 'No se pudo registrar la estado de habilitación.'
            );
        }

        cerrarModalEstadoHabilitacion();

        await cargarEstadosHabilitacion();

    } catch (error) {
        console.error(
            'Error al registrar la estado de habilitación:',
            error
        );

        mostrarMensajeFormularioEstadoHabilitacion(
            error.message
            || 'No se pudo registrar la estado de habilitación.'
        );
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

/*
|--------------------------------------------------------------------------
| Actualizar estado de habilitación
|--------------------------------------------------------------------------
*/

async function actualizarEstadoHabilitacion(datosEstadoHabilitacion) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'estados_habilitacion.php?action=actualizar';

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify(datosEstadoHabilitacion)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiEstadoHabilitacion(
                resultado.errors ?? {}
            );

            throw new Error(
                resultado.msg
                || 'No se pudo actualizar la estado de habilitación.'
            );
        }

        cerrarModalEstadoHabilitacion();

        await cargarEstadosHabilitacion();

    } catch (error) {
        console.error(
            'Error al actualizar la estado de habilitación:',
            error
        );

        mostrarMensajeFormularioEstadoHabilitacion(
            error.message
            || 'No se pudo actualizar la estado de habilitación.'
        );
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}
/*
|--------------------------------------------------------------------------
| Mostrar errores devueltos por la API
|--------------------------------------------------------------------------
*/

function mostrarErroresApiEstadoHabilitacion(errors) {
    if (errors.esthab_nombre) {
        mostrarErrorCampoEstadoHabilitacion(
            estadoHabilitacionNombre,
            errorEstadoHabilitacionNombre,
            errors.esthab_nombre
        );
    }

    if (errors.esthab_abreviatura) {
        mostrarErrorCampoEstadoHabilitacion(
            estadoHabilitacionAbreviatura,
            errorEstadoHabilitacionAbreviatura,
            errors.esthab_abreviatura
        );
    }
}

/*
|--------------------------------------------------------------------------
| Errores del formulario
|--------------------------------------------------------------------------
*/

function mostrarErrorCampoEstadoHabilitacion(
    input,
    contenedorError,
    mensaje
) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormularioEstadoHabilitacion() {
    estadoHabilitacionNombre?.classList.remove('is-invalid');
    estadoHabilitacionAbreviatura?.classList.remove('is-invalid');

    if (errorEstadoHabilitacionNombre) {
        errorEstadoHabilitacionNombre.textContent = '';
    }

    if (errorEstadoHabilitacionAbreviatura) {
        errorEstadoHabilitacionAbreviatura.textContent = '';
    }

    if (mensajeFormularioEstadoHabilitacion) {
        mensajeFormularioEstadoHabilitacion.textContent = '';
        mensajeFormularioEstadoHabilitacion.hidden = true;
    }
}

function mostrarMensajeFormularioEstadoHabilitacion(mensaje) {
    if (!mensajeFormularioEstadoHabilitacion) {
        return;
    }

    mensajeFormularioEstadoHabilitacion.textContent = mensaje;
    mensajeFormularioEstadoHabilitacion.hidden = false;
}

/*
|--------------------------------------------------------------------------
| Estado del botón Guardar
|--------------------------------------------------------------------------
*/

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarEstadoHabilitacion) {
        return;
    }

    btnGuardarEstadoHabilitacion.disabled = guardando;

    if (!textoBtnGuardarEstadoHabilitacion) {
        return;
    }

    const modo = modoFormularioEstadoHabilitacion?.value
        ?? 'crear';

    textoBtnGuardarEstadoHabilitacion.textContent = guardando
        ? 'Guardando...'
        : (
            modo === 'editar'
                ? 'Guardar cambios'
                : 'Guardar estado de habilitación'
        );


}


/*
|--------------------------------------------------------------------------
| Seleccionar estado de habilitación para cambiar estado
|--------------------------------------------------------------------------
*/

function seleccionarEstadoHabilitacionParaCambiarEstado(id) {
    const estadoHabilitacion = obtenerEstadoHabilitacionPorId(id);

    if (!estadoHabilitacion) {
        console.error(
            'No se encontró la estado de habilitación seleccionada.'
        );

        return;
    }

    abrirModalEstadoEstadoHabilitacion(estadoHabilitacion);
}

/*
|------------------*----------------------------------*--------------------
| Abrir modal*de cambio de estado
|-------------*----------------------------------*-------------------------
*/

function abrirModalEstadoEstadoHabilitacion(estadoHabilitacion) {
    if (!modalEstadoRegistroHabilitacion) {
        return;
    }

    elementoConFocoAntesDelModalEstado = document.activeElement;

    const estaActiva =
        String(estadoHabilitacion.estado) === '1';

    const nuevoEstado = estaActiva
        ? '0'
        : '1';

    const accion = estaActiva
        ? 'Desactivar'
        : 'Activar';

    if (estadoHabilitacionEstadoId) {
        estadoHabilitacionEstadoId.value =
            String(estadoHabilitacion.id);
    }

    if (estadoHabilitacionNuevoEstado) {
        estadoHabilitacionNuevoEstado.value =
            nuevoEstado;
    }

    if (tituloModalEstadoRegistroHabilitacion) {
        tituloModalEstadoRegistroHabilitacion.textContent =
            `${accion} estado de habilitación`;
    }

    if (descripcionModalEstadoRegistroHabilitacion) {
        descripcionModalEstadoRegistroHabilitacion.textContent =
            `¿Deseas ${accion.toLowerCase()} la estado de habilitación ` +
            `"${estadoHabilitacion.nombre}"?`;
    }

    if (ayudaModalEstadoRegistroHabilitacion) {
        ayudaModalEstadoRegistroHabilitacion.textContent =
            estaActiva
                ? 'La estado de habilitación dejará de estar disponible para nuevas asignaciones, pero conservará sus relaciones existentes.'
                : 'La estado de habilitación volverá a estar disponible para nuevas asignaciones.';
    }

    if (textoBtnConfirmarEstadoRegistroHabilitacion) {
        textoBtnConfirmarEstadoRegistroHabilitacion.textContent =
            accion;
    }

    configurarAparienciaModalEstado(
        nuevoEstado
    );

    limpiarMensajeEstadoEstadoHabilitacion();

    cerrarMenusAcciones();
    modalEstadoRegistroHabilitacion.hidden = false;

    document.body.classList.add(
        'maintenance-modal-open'
    );

    window.setTimeout(() => {
        btnConfirmarEstadoRegistroHabilitacion?.focus();
    }, 0);
}

/*
*----------------------------------*----------------------------------*----
| Apariencia del modal según *a operación
|---------------------*----------------------------------*-----------------
*/

function configurarAparienciaModalEstado(
    nuevoEstado
) {
    const seVaAActivar =
        String(nuevoEstado) === '1';

    iconoModalEstadoRegistroHabilitacion?.classList.remove(
        'maintenance-confirmation-icon--activate',
        'maintenance-confirmation-icon--deactivate'
    );

    iconoModalEstadoRegistroHabilitacion?.classList.add(
        seVaAActivar
            ? 'maintenance-confirmation-icon--activate'
            : 'maintenance-confirmation-icon--deactivate'
    );

    if (iconoModalEstadoRegistroHabilitacion) {
        iconoModalEstadoRegistroHabilitacion.innerHTML = `
            <i
                class="fa-solid ${seVaAActivar
                ? 'fa-circle-check'
                : 'fa-circle-exclamation'
            }"
                aria-hidden="true"
            ></i>
        `;
    }

    btnConfirmarEstadoRegistroHabilitacion?.classList.remove(
        'maintenance-primary-button--activate',
        'maintenance-primary-button--deactivate'
    );

    btnConfirmarEstadoRegistroHabilitacion?.classList.add(
        seVaAActivar
            ? 'maintenance-primary-button--activate'
            : 'maintenance-primary-button--deactivate'
    );
}

/*
|--------------------------------------------------------------------------
| Cerrar modal de cambio de estado
|--------------------------------------------------------------------------
*/

function cerrarModalEstadoEstadoHabilitacion() {
    if (!modalEstadoRegistroHabilitacion) {
        return;
    }

    modalEstadoRegistroHabilitacion.hidden = true;

    document.body.classList.remove(
        'maintenance-modal-open'
    );

    limpiarMensajeEstadoEstadoHabilitacion();

    if (estadoHabilitacionEstadoId) {
        estadoHabilitacionEstadoId.value = '';
    }

    if (estadoHabilitacionNuevoEstado) {
        estadoHabilitacionNuevoEstado.value = '';
    }

    if (
        elementoConFocoAntesDelModalEstado
        instanceof HTMLElement
    ) {
        elementoConFocoAntesDelModalEstado.focus();
    }
}

/*
|--------------------------------------------------------------------------
| Cerrar desde el fondo oscuro
|--------------------------------------------------------------------------
*/

function controlarClickModalEstadoEstadoHabilitacion(evento) {
    const cerrarDesdeFondo = evento.target.closest(
        '[data-close-modal="estado-estadoHabilitacion"]'
    );

    if (cerrarDesdeFondo) {
        cerrarModalEstadoEstadoHabilitacion();
    }
}

/*
|--------------------------------------------------------------------------
| Confirmación temporal
|--------------------------------------------------------------------------
*/

async function confirmarEstadoEstadoHabilitacionTemporalmente() {
    const id = Number(
        estadoHabilitacionEstadoId?.value ?? 0
    );

    const nuevoEstado = String(
        estadoHabilitacionNuevoEstado?.value ?? ''
    );

    const estadoHabilitacion = obtenerEstadoHabilitacionPorId(id);

    if (!estadoHabilitacion || !['0', '1'].includes(nuevoEstado)) {
        mostrarMensajeEstadoEstadoHabilitacion(
            'No se pudo identificar la operación seleccionada.'
        );

        return;
    }

    limpiarMensajeEstadoEstadoHabilitacion();
    cambiarEstadoBotonConfirmacion(true);

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'estados_habilitacion.php?action=cambiar_estado';

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                esthab_id: id
            })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(
                resultado.msg
                || 'No se pudo cambiar el estado de la estado de habilitación.'
            );
        }

        cerrarModalEstadoEstadoHabilitacion();

        await cargarEstadosHabilitacion();

    } catch (error) {
        console.error(
            'Error al cambiar el estado de la estado de habilitación:',
            error
        );

        mostrarMensajeEstadoEstadoHabilitacion(
            error.message
            || 'No se pudo cambiar el estado de la estado de habilitación.'
        );
    } finally {
        cambiarEstadoBotonConfirmacion(false);
    }
}

/*
|--------------------------------------------------------------------------
| Estado del botón de confirmación
|--------------------------------------------------------------------------
*/

function cambiarEstadoBotonConfirmacion(procesando) {
    if (!btnConfirmarEstadoRegistroHabilitacion) {
        return;
    }

    btnConfirmarEstadoRegistroHabilitacion.disabled = procesando;

    if (!textoBtnConfirmarEstadoRegistroHabilitacion) {
        return;
    }

    const nuevoEstado = String(
        estadoHabilitacionNuevoEstado?.value ?? ''
    );

    const textoAccion = nuevoEstado === '1'
        ? 'Activar'
        : 'Desactivar';

    textoBtnConfirmarEstadoRegistroHabilitacion.textContent =
        procesando
            ? 'Procesando...'
            : textoAccion;
}

/*
|--------------------------------------------------------------------------
| Mensaje del modal de estado
|--------------------------------------------------------------------------
*/

function mostrarMensajeEstadoEstadoHabilitacion(mensaje) {
    if (!mensajeEstadoRegistroHabilitacion) {
        return;
    }

    mensajeEstadoRegistroHabilitacion.textContent = mensaje;
    mensajeEstadoRegistroHabilitacion.hidden = false;
}

function limpiarMensajeEstadoEstadoHabilitacion() {
    if (!mensajeEstadoRegistroHabilitacion) {
        return;
    }

    mensajeEstadoRegistroHabilitacion.textContent = '';
    mensajeEstadoRegistroHabilitacion.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Seleccionar estado de habilitación para eliminar
|--------------------------------------------------------------------------
*/

function seleccionarEstadoHabilitacionParaEliminar(id) {
    const estadoHabilitacion = obtenerEstadoHabilitacionPorId(id);

    if (!estadoHabilitacion) {
        console.error(
            'No se encontró la estado de habilitación seleccionada.'
        );

        return;
    }

    abrirModalEliminarEstadoHabilitacion(estadoHabilitacion);
}

/*
|--------------------------------------------------------------------------
| Abrir modal de eliminación
|--------------------------------------------------------------------------
*/

function abrirModalEliminarEstadoHabilitacion(estadoHabilitacion) {
    if (!modalEliminarEstadoHabilitacion) {
        return;
    }

    elementoConFocoAntesDelModalEliminar =
        document.activeElement;

    if (estadoHabilitacionEliminarId) {
        estadoHabilitacionEliminarId.value =
            String(estadoHabilitacion.id);
    }

    if (descripcionModalEliminarEstadoHabilitacion) {
        descripcionModalEliminarEstadoHabilitacion.textContent =
            '¿Deseas eliminar permanentemente la estado de habilitación ' +
            `"${estadoHabilitacion.nombre}"?`;
    }

    limpiarMensajeEliminarEstadoHabilitacion();
    cerrarMenusAcciones();

    modalEliminarEstadoHabilitacion.hidden = false;

    document.body.classList.add(
        'maintenance-modal-open'
    );

    window.setTimeout(() => {
        btnConfirmarEliminarEstadoHabilitacion?.focus();
    }, 0);
}

/*
|--------------------------------------------------------------------------
| Cerrar modal de eliminación
|--------------------------------------------------------------------------
*/

function cerrarModalEliminarEstadoHabilitacion(
    forzarCierre = false
) {
    if (
        btnConfirmarEliminarEstadoHabilitacion?.disabled
        && !forzarCierre
    ) {
        return;
    }

    if (!modalEliminarEstadoHabilitacion) {
        return;
    }

    modalEliminarEstadoHabilitacion.hidden = true;

    document.body.classList.remove(
        'maintenance-modal-open'
    );

    limpiarMensajeEliminarEstadoHabilitacion();

    if (estadoHabilitacionEliminarId) {
        estadoHabilitacionEliminarId.value = '';
    }

    if (
        elementoConFocoAntesDelModalEliminar
        instanceof HTMLElement
        && document.body.contains(
            elementoConFocoAntesDelModalEliminar
        )
    ) {
        elementoConFocoAntesDelModalEliminar.focus();
    }

    elementoConFocoAntesDelModalEliminar = null;
}

/*
|--------------------------------------------------------------------------
| Cerrar modal desde el fondo
|--------------------------------------------------------------------------
*/

function controlarClickModalEliminarEstadoHabilitacion(evento) {
    const cerrarDesdeFondo = evento.target.closest(
        '[data-close-modal="eliminar-estadoHabilitacion"]'
    );

    if (cerrarDesdeFondo) {
        cerrarModalEliminarEstadoHabilitacion();
    }
}

/*
|--------------------------------------------------------------------------
| Confirmación temporal de eliminación
|--------------------------------------------------------------------------
*/

async function confirmarEliminacionTemporalmente() {
    const id = Number(
        estadoHabilitacionEliminarId?.value ?? 0
    );

    const estadoHabilitacion = obtenerEstadoHabilitacionPorId(id);

    if (!estadoHabilitacion) {
        mostrarMensajeEliminarEstadoHabilitacion(
            'No se pudo identificar la estado de habilitación seleccionada.'
        );

        return;
    }

    limpiarMensajeEliminarEstadoHabilitacion();
    cambiarEstadoBotonEliminar(true);

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'estados_habilitacion.php?action=eliminar';

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                esthab_id: id
            })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(
                resultado.msg
                || 'No se pudo eliminar la estado de habilitación.'
            );
        }

        cambiarEstadoBotonEliminar(false);

        cerrarModalEliminarEstadoHabilitacion(true);

        await cargarEstadosHabilitacion();

    } catch (error) {
        console.error(
            'Error al eliminar la estado de habilitación:',
            error
        );

        mostrarMensajeEliminarEstadoHabilitacion(
            error.message
            || 'No se pudo eliminar la estado de habilitación.'
        );
    } finally {
        cambiarEstadoBotonEliminar(false);
    }
}

/*
|--------------------------------------------------------------------------
| Estado del botón de eliminación
|--------------------------------------------------------------------------
*/

function cambiarEstadoBotonEliminar(procesando) {
    if (!btnConfirmarEliminarEstadoHabilitacion) {
        return;
    }

    btnConfirmarEliminarEstadoHabilitacion.disabled =
        procesando;

    if (!textoBtnConfirmarEliminarEstadoHabilitacion) {
        return;
    }

    textoBtnConfirmarEliminarEstadoHabilitacion.textContent =
        procesando
            ? 'Eliminando...'
            : 'Eliminar';
}

/*
|--------------------------------------------------------------------------
| Mensajes del modal de eliminación
|--------------------------------------------------------------------------
*/

function mostrarMensajeEliminarEstadoHabilitacion(mensaje) {
    if (!mensajeEliminarEstadoHabilitacion) {
        return;
    }

    mensajeEliminarEstadoHabilitacion.textContent = mensaje;
    mensajeEliminarEstadoHabilitacion.hidden = false;
}

function limpiarMensajeEliminarEstadoHabilitacion() {
    if (!mensajeEliminarEstadoHabilitacion) {
        return;
    }

    mensajeEliminarEstadoHabilitacion.textContent = '';
    mensajeEliminarEstadoHabilitacion.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Buscar estado de habilitación por ID
|--------------------------------------------------------------------------
*/

function obtenerEstadoHabilitacionPorId(id) {
    return estadosHabilitacion.find(
        (estadoHabilitacion) =>
            Number(estadoHabilitacion.id) === Number(id)
    ) ?? null;
}

/*
|--------------------------------------------------------------------------
| Actualizar contadores
|--------------------------------------------------------------------------
*/

function actualizarContadores(
    cantidadFiltrada,
    cantidadTotal
) {
    if (totalEstadosHabilitacion) {
        totalEstadosHabilitacion.textContent =
            cantidadFiltrada === 1
                ? 'Se encontró 1 estado de habilitación.'
                : `Se encontraron ${cantidadFiltrada} estados de habilitación.`;
    }

    if (!resumenEstadosHabilitacion) {
        return;
    }

    if (cantidadFiltrada === 0) {
        resumenEstadosHabilitacion.textContent =
            `Mostrando 0 de ${cantidadTotal} registros`;

        return;
    }

    if (registrosPorPaginaEstadosHabilitacion === 'todos') {
        resumenEstadosHabilitacion.textContent =
            `Mostrando 1 a ${cantidadFiltrada} `
            + `de ${cantidadFiltrada} registros`;

        return;
    }

    const limite = Number(registrosPorPaginaEstadosHabilitacion);
    const inicio = (paginaActualEstadosHabilitacion - 1) * limite + 1;
    const fin = Math.min(
        paginaActualEstadosHabilitacion * limite,
        cantidadFiltrada
    );

    resumenEstadosHabilitacion.textContent =
        `Mostrando ${inicio} a ${fin} `
        + `de ${cantidadFiltrada} registros`;
}

/*
|--------------------------------------------------------------------------
| Estados visuales
|--------------------------------------------------------------------------
*/

function mostrarEstadoCarga() {
    if (tablaEstadosHabilitacionBody) {
        tablaEstadosHabilitacionBody.innerHTML = `
            <tr>
                <td
                    colspan="5"
                    class="maintenance-table-empty"
                >
                    <i
                        class="fa-solid fa-spinner fa-spin"
                        aria-hidden="true"
                    ></i>

                    <span>Cargando estados de habilitación...</span>
                </td>
            </tr>
        `;
    }

    if (totalEstadosHabilitacion) {
        totalEstadosHabilitacion.textContent =
            'Consultando estados de habilitación...';
    }

    if (resumenEstadosHabilitacion) {
        resumenEstadosHabilitacion.textContent =
            'Cargando registros...';
    }
}

function mostrarEstadoError(mensaje) {
    if (tablaEstadosHabilitacionBody) {
        tablaEstadosHabilitacionBody.innerHTML = `
            <tr>
                <td
                    colspan="5"
                    class="maintenance-table-empty"
                >
                    <i
                        class="fa-solid fa-triangle-exclamation"
                        aria-hidden="true"
                    ></i>

                    <span>
                        ${escaparHtml(mensaje)}
                    </span>
                </td>
            </tr>
        `;
    }

    if (totalEstadosHabilitacion) {
        totalEstadosHabilitacion.textContent =
            'No se pudieron consultar las estados de habilitación.';
    }

    if (resumenEstadosHabilitacion) {
        resumenEstadosHabilitacion.textContent =
            'No hay información disponible.';
    }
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

function escaparHtml(valor) {
    return String(valor ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}
