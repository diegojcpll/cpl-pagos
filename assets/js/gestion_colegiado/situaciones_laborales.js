'use strict';

/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let situacionesLaborales = [];

let situacionesLaboralesFiltradasActuales = [];
let paginaActualSituacionesLaborales = 1;
let registrosPorPaginaSituacionesLaborales = 'todos';

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaSituacionesLaboralesBody = document.getElementById(
    'tablaSituacionesLaboralesBody'
);

const totalSituacionesLaborales = document.getElementById(
    'totalSituacionesLaborales'
);

const resumenSituacionesLaborales = document.getElementById(
    'resumenSituacionesLaborales'
);

const buscarSituacionLaboralInput = document.getElementById(
    'buscarSituacionLaboral'
);

const registrosPorPaginaSituacionesLaboralesSelect =
    document.getElementById(
        'registrosPorPaginaSituacionesLaborales'
    );

const registrosPorPaginaSituacionesLaboralesInferiorSelect =
    document.getElementById(
        'registrosPorPaginaSituacionesLaboralesInferior'
    );

const paginacionSituacionesLaboralesSuperior =
    document.getElementById(
        'paginacionSituacionesLaboralesSuperior'
    );

const paginacionSituacionesLaboralesInferior =
    document.getElementById(
        'paginacionSituacionesLaboralesInferior'
    );

const filtrarSituacionLaboralSelect = document.getElementById(
    'filtrarSituacionLaboral'
);

const btnLimpiarFiltrosSituacionesLaborales = document.getElementById(
    'btnLimpiarFiltrosSituacionesLaborales'
);

/*
|--------------------------------------------------------------------------
| Elementos del formulario de situación laboral
|--------------------------------------------------------------------------
*/

const btnNuevaSituacionLaboral = document.getElementById(
    'btnNuevaSituacionLaboral'
);

const modalSituacionLaboral = document.getElementById(
    'modalSituacionLaboral'
);

const formSituacionLaboral = document.getElementById(
    'formSituacionLaboral'
);

const btnCerrarModalSituacionLaboral = document.getElementById(
    'btnCerrarModalSituacionLaboral'
);

const btnCancelarSituacionLaboral = document.getElementById(
    'btnCancelarSituacionLaboral'
);

const tituloModalSituacionLaboral = document.getElementById(
    'tituloModalSituacionLaboral'
);

const descripcionModalSituacionLaboral = document.getElementById(
    'descripcionModalSituacionLaboral'
);

const modoFormularioSituacionLaboral = document.getElementById(
    'modoFormularioSituacionLaboral'
);

const situacionLaboralId = document.getElementById(
    'situacionLaboralId'
);

const situacionLaboralNombre = document.getElementById(
    'situacionLaboralNombre'
);



const textoBtnGuardarSituacionLaboral = document.getElementById(
    'textoBtnGuardarSituacionLaboral'
);

const btnGuardarSituacionLaboral = document.getElementById(
    'btnGuardarSituacionLaboral'
);

const mensajeFormularioSituacionLaboral = document.getElementById(
    'mensajeFormularioSituacionLaboral'
);

const errorSituacionLaboralNombre = document.getElementById(
    'errorSituacionLaboralNombre'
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

const situacionLaboralEstadoId = document.getElementById(
    'situacionLaboralEstadoId'
);

const situacionLaboralNuevoEstado = document.getElementById(
    'situacionLaboralNuevoEstado'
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

const modalEliminarSituacionLaboral = document.getElementById(
    'modalEliminarSituacionLaboral'
);

const btnCerrarModalEliminarSituacionLaboral =
    document.getElementById(
        'btnCerrarModalEliminarSituacionLaboral'
    );

const btnCancelarEliminarSituacionLaboral =
    document.getElementById(
        'btnCancelarEliminarSituacionLaboral'
    );

const btnConfirmarEliminarSituacionLaboral =
    document.getElementById(
        'btnConfirmarEliminarSituacionLaboral'
    );

const descripcionModalEliminarSituacionLaboral =
    document.getElementById(
        'descripcionModalEliminarSituacionLaboral'
    );

const situacionLaboralEliminarId = document.getElementById(
    'situacionLaboralEliminarId'
);

const mensajeEliminarSituacionLaboral =
    document.getElementById(
        'mensajeEliminarSituacionLaboral'
    );

const textoBtnConfirmarEliminarSituacionLaboral =
    document.getElementById(
        'textoBtnConfirmarEliminarSituacionLaboral'
    );

let elementoConFocoAntesDelModalEliminar = null;

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarSituacionesLaborales();

async function iniciarSituacionesLaborales() {
    configurarEventos();
    await cargarSituacionesLaborales();
}

/*
|--------------------------------------------------------------------------
| Configurar eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    document.addEventListener(
        'click',
        controlarClickPaginacionSituacionesLaborales
    );

    buscarSituacionLaboralInput?.addEventListener(
        'input',
        () => {
            paginaActualSituacionesLaborales = 1;
            aplicarFiltros();
        }
    );

    filtrarSituacionLaboralSelect?.addEventListener(
        'change',
        () => {
            paginaActualSituacionesLaborales = 1;
            aplicarFiltros();
        }
    );

    btnLimpiarFiltrosSituacionesLaborales?.addEventListener(
        'click',
        limpiarFiltrosSituacionesLaborales
    );

    registrosPorPaginaSituacionesLaboralesSelect?.addEventListener(
        'change',
        controlarCambioRegistrosPorPaginaSituacionesLaborales
    );

    registrosPorPaginaSituacionesLaboralesInferiorSelect?.addEventListener(
        'change',
        controlarCambioRegistrosPorPaginaSituacionesLaborales
    );

    btnNuevaSituacionLaboral?.addEventListener(
        'click',
        abrirModalNuevaSituacionLaboral
    );

    btnCerrarModalSituacionLaboral?.addEventListener(
        'click',
        cerrarModalSituacionLaboral
    );

    btnCancelarSituacionLaboral?.addEventListener(
        'click',
        cerrarModalSituacionLaboral
    );

    modalSituacionLaboral?.addEventListener(
        'click',
        controlarClickModal
    );


    situacionLaboralNombre?.addEventListener(
        'input',
        () => {
            situacionLaboralNombre.classList.remove('is-invalid');

            if (errorSituacionLaboralNombre) {
                errorSituacionLaboralNombre.textContent = '';
            }
        }
    );



    formSituacionLaboral?.addEventListener(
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
        cerrarModalEstadoSituacionLaboral
    );

    btnCancelarEstadoRegistroHabilitacion?.addEventListener(
        'click',
        cerrarModalEstadoSituacionLaboral
    );

    btnConfirmarEstadoRegistroHabilitacion?.addEventListener(
        'click',
        confirmarEstadoSituacionLaboralTemporalmente
    );

    modalEstadoRegistroHabilitacion?.addEventListener(
        'click',
        controlarClickModalEstadoSituacionLaboral
    );

    btnCerrarModalEliminarSituacionLaboral?.addEventListener(
        'click',
        () => cerrarModalEliminarSituacionLaboral()
    );

    btnCancelarEliminarSituacionLaboral?.addEventListener(
        'click',
        () => cerrarModalEliminarSituacionLaboral()
    );

    btnConfirmarEliminarSituacionLaboral?.addEventListener(
        'click',
        confirmarEliminacionTemporalmente
    );

    modalEliminarSituacionLaboral?.addEventListener(
        'click',
        controlarClickModalEliminarSituacionLaboral
    );
}

/*
|--------------------------------------------------------------------------
| Consultar situaciones laborales
|--------------------------------------------------------------------------
*/

async function cargarSituacionesLaborales() {
    mostrarEstadoCarga();

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'situaciones_laborales.php?action=listar';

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
                || 'No se pudieron cargar las situaciones laborales.'
            );
        }

        situacionesLaborales = Array.isArray(resultado.data)
            ? resultado.data
            : [];

        aplicarFiltros();
    } catch (error) {
        console.error(
            'Error al cargar las situaciones laborales:',
            error
        );

        mostrarEstadoError(
            error.message
            || 'No se pudieron cargar las situaciones laborales.'
        );
    }
}

/*
|--------------------------------------------------------------------------
| Aplicar búsqueda y filtro
|--------------------------------------------------------------------------
*/

function limpiarFiltrosSituacionesLaborales() {
    if (buscarSituacionLaboralInput) buscarSituacionLaboralInput.value = '';
    if (filtrarSituacionLaboralSelect) filtrarSituacionLaboralSelect.value = '';

    paginaActualSituacionesLaborales = 1;
    aplicarFiltros();
}

function aplicarFiltros() {
    cerrarMenusAcciones();

    const textoBusqueda = normalizarTexto(
        buscarSituacionLaboralInput?.value ?? ''
    );

    const estadoSeleccionado = String(
        filtrarSituacionLaboralSelect?.value ?? ''
    );

    const situacionesLaboralesFiltradas = situacionesLaborales.filter(
        (situacionLaboral) => {
            const nombre = normalizarTexto(
                situacionLaboral.nombre
            );

            const coincideBusqueda =
                textoBusqueda === ''
                || nombre.includes(textoBusqueda);

            const coincideEstado =
                estadoSeleccionado === ''
                || String(situacionLaboral.estado)
                === estadoSeleccionado;

            return coincideBusqueda && coincideEstado;
        }
    );

    situacionesLaboralesFiltradasActuales = situacionesLaboralesFiltradas;

    const totalPaginas = obtenerTotalPaginasSituacionesLaborales();

    if (paginaActualSituacionesLaborales > totalPaginas) {
        paginaActualSituacionesLaborales = Math.max(totalPaginas, 1);
    }

    renderizarPaginaSituacionesLaborales();
}

/*
|--------------------------------------------------------------------------
| Paginación
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaSituacionesLaborales(evento) {
    const valor = String(
        evento?.target?.value
        ?? registrosPorPaginaSituacionesLaboralesSelect?.value
        ?? 'todos'
    );

    registrosPorPaginaSituacionesLaborales =
        valor === 'todos'
            ? 'todos'
            : Number(valor);

    if (registrosPorPaginaSituacionesLaboralesSelect) {
        registrosPorPaginaSituacionesLaboralesSelect.value = valor;
    }

    if (registrosPorPaginaSituacionesLaboralesInferiorSelect) {
        registrosPorPaginaSituacionesLaboralesInferiorSelect.value = valor;
    }

    paginaActualSituacionesLaborales = 1;

    renderizarPaginaSituacionesLaborales();
}

function renderizarPaginaSituacionesLaborales() {
    const totalResultados = situacionesLaboralesFiltradasActuales.length;
    const totalPaginas = obtenerTotalPaginasSituacionesLaborales();

    if (paginaActualSituacionesLaborales > totalPaginas) {
        paginaActualSituacionesLaborales = Math.max(totalPaginas, 1);
    }

    let registrosPagina = situacionesLaboralesFiltradasActuales;

    if (registrosPorPaginaSituacionesLaborales !== 'todos') {
        const limite = Number(registrosPorPaginaSituacionesLaborales);
        const inicio = (paginaActualSituacionesLaborales - 1) * limite;

        registrosPagina = situacionesLaboralesFiltradasActuales.slice(
            inicio,
            inicio + limite
        );
    }

    renderizarSituacionesLaborales(registrosPagina);

    actualizarContadores(
        totalResultados,
        situacionesLaborales.length
    );

    renderizarPaginacionSituacionesLaborales(totalPaginas);
}

function obtenerTotalPaginasSituacionesLaborales() {
    if (registrosPorPaginaSituacionesLaborales === 'todos') {
        return 1;
    }

    const limite = Number(registrosPorPaginaSituacionesLaborales);

    if (limite <= 0) {
        return 1;
    }

    return Math.max(
        1,
        Math.ceil(situacionesLaboralesFiltradasActuales.length / limite)
    );
}

function cambiarPaginaSituacionesLaborales(pagina) {
    const totalPaginas = obtenerTotalPaginasSituacionesLaborales();

    if (
        pagina < 1
        || pagina > totalPaginas
        || pagina === paginaActualSituacionesLaborales
    ) {
        return;
    }

    paginaActualSituacionesLaborales = pagina;

    renderizarPaginaSituacionesLaborales();

    document
        .querySelector('.maintenance-list-card')
        ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionSituacionesLaborales(totalPaginas) {
    const contenedorSuperior = document.getElementById(
        'paginacionSituacionesLaboralesSuperior'
    );

    const contenedorInferior = document.getElementById(
        'paginacionSituacionesLaboralesInferior'
    );

    const html = crearControlesPaginacionSituacionesLaborales(totalPaginas);

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) {
            return;
        }

        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionSituacionesLaborales(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);

    const paginasVisibles = obtenerPaginasVisiblesSituacionesLaborales(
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

        const activa = Number(pagina) === paginaActualSituacionesLaborales;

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
            data-pagination-page="${paginaActualSituacionesLaborales - 1}"
            aria-label="Página anterior"
            title="Página anterior"
            ${paginaActualSituacionesLaborales <= 1 ? 'disabled' : ''}
        >
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>

        ${botones}

        <button
            type="button"
            class="maintenance-pagination__button"
            data-pagination-page="${paginaActualSituacionesLaborales + 1}"
            aria-label="Página siguiente"
            title="Página siguiente"
            ${paginaActualSituacionesLaborales >= paginasDisponibles ? 'disabled' : ''}
        >
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
    `;
}

function obtenerPaginasVisiblesSituacionesLaborales(totalPaginas) {
    if (totalPaginas <= 5) {
        return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    }

    if (paginaActualSituacionesLaborales <= 3) {
        return [1, 2, 3, '...', totalPaginas];
    }

    if (paginaActualSituacionesLaborales >= totalPaginas - 2) {
        return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    }

    return [1, '...', paginaActualSituacionesLaborales, '...', totalPaginas];
}

function controlarClickPaginacionSituacionesLaborales(evento) {
    const boton = evento.target.closest('[data-pagination-page]');

    if (!boton || boton.disabled) {
        return;
    }

    const pagina = Number(boton.dataset.paginationPage);

    cambiarPaginaSituacionesLaborales(pagina);
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function renderizarSituacionesLaborales(registros) {
    if (!tablaSituacionesLaboralesBody) {
        return;
    }

    if (registros.length === 0) {
        tablaSituacionesLaboralesBody.innerHTML = `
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
                        No se encontraron situaciones laborales.
                    </span>
                </td>
            </tr>
        `;

        return;
    }

    tablaSituacionesLaboralesBody.innerHTML = registros
        .map(crearFilaSituacionLaboral)
        .join('');
}

/*
|--------------------------------------------------------------------------
| Crear fila de situación laboral
|--------------------------------------------------------------------------
*/

function crearFilaSituacionLaboral(situacionLaboral) {
    const estaActiva =
        String(situacionLaboral.estado) === '1';

    const claseEstado = estaActiva
        ? 'status-badge--active'
        : 'status-badge--inactive';

    const accionEstado = estaActiva
        ? 'Desactivar'
        : 'Activar';

    const iconoEstado = estaActiva
        ? 'fa-solid fa-ban'
        : 'fa-solid fa-check';

    const id = escaparHtml(situacionLaboral.id);
    const nombre = escaparHtml(situacionLaboral.nombre);
    return `
        <tr>
            <td>
                ${id}
            </td>

            <td class="category-name">
                ${nombre}
            </td>

            <td>
                <span
                    class="status-badge ${claseEstado}"
                >
                    ${escaparHtml(situacionLaboral.estado_texto)}
                </span>
            </td>

            <td class="column-actions">
                <div class="row-actions row-actions--inline">

                    <button
                        type="button"
                        class="row-actions-button"
                        data-action="editar"
                        data-id="${id}"
                        title="Editar situación laboral"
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
                        title="Eliminar situación laboral"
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
        seleccionarSituacionLaboralParaEditar(id);
        return;
    }

    if (accion === 'cambiar-estado') {
        cerrarMenusAcciones();
        seleccionarSituacionLaboralParaCambiarEstado(id);
        return;
    }
    if (accion === 'eliminar') {
        cerrarMenusAcciones();
        seleccionarSituacionLaboralParaEliminar(id);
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
        modalEliminarSituacionLaboral
        && !modalEliminarSituacionLaboral.hidden
    ) {
        cerrarModalEliminarSituacionLaboral();
        return;
    }

    if (
        modalEstadoRegistroHabilitacion
        && !modalEstadoRegistroHabilitacion.hidden
    ) {
        cerrarModalEstadoSituacionLaboral();
        return;
    }

    if (
        modalSituacionLaboral
        && !modalSituacionLaboral.hidden
    ) {
        cerrarModalSituacionLaboral();
        return;
    }

    cerrarMenusAcciones();
}

/*
|--------------------------------------------------------------------------
| Seleccionar situación laboral para editar
|--------------------------------------------------------------------------
*/

function seleccionarSituacionLaboralParaEditar(id) {
    const situacionLaboral = obtenerSituacionLaboralPorId(id);

    if (!situacionLaboral) {
        console.error(
            'No se encontró la situación laboral seleccionada.'
        );

        return;
    }

    abrirModalEditarSituacionLaboral(situacionLaboral);
}

/*
|--------------------------------------------------------------------------
| Abrir modal para nueva situación laboral
|--------------------------------------------------------------------------
*/

function abrirModalNuevaSituacionLaboral() {
    if (!modalSituacionLaboral || !formSituacionLaboral) {
        return;
    }

    elementoConFocoAntesDelModal =
        document.activeElement;

    formSituacionLaboral.reset();

    limpiarErroresFormularioSituacionLaboral();

    if (modoFormularioSituacionLaboral) {
        modoFormularioSituacionLaboral.value = 'crear';
    }

    if (situacionLaboralId) {
        situacionLaboralId.value = '';
    }

    if (tituloModalSituacionLaboral) {
        tituloModalSituacionLaboral.textContent =
            'Nueva situación laboral';
    }

    if (descripcionModalSituacionLaboral) {
        descripcionModalSituacionLaboral.textContent =
            'Completa los datos de la situación laboral.';
    }

    if (textoBtnGuardarSituacionLaboral) {
        textoBtnGuardarSituacionLaboral.textContent =
            'Guardar situación laboral';
    }

    mostrarModalSituacionLaboral();
}

/*
|--------------------------------------------------------------------------
| Abrir modal para editar situación laboral
|--------------------------------------------------------------------------
*/

function abrirModalEditarSituacionLaboral(situacionLaboral) {
    if (!modalSituacionLaboral || !formSituacionLaboral) {
        return;
    }

    elementoConFocoAntesDelModal =
        document.activeElement;

    formSituacionLaboral.reset();

    limpiarErroresFormularioSituacionLaboral();

    if (modoFormularioSituacionLaboral) {
        modoFormularioSituacionLaboral.value = 'editar';
    }

    if (situacionLaboralId) {
        situacionLaboralId.value = situacionLaboral.id;
    }

    if (situacionLaboralNombre) {
        situacionLaboralNombre.value =
            situacionLaboral.nombre ?? '';
    }


    if (tituloModalSituacionLaboral) {
        tituloModalSituacionLaboral.textContent =
            'Editar situación laboral';
    }

    if (descripcionModalSituacionLaboral) {
        descripcionModalSituacionLaboral.textContent =
            'Actualiza los datos de la situación laboral seleccionada.';
    }

    if (textoBtnGuardarSituacionLaboral) {
        textoBtnGuardarSituacionLaboral.textContent =
            'Guardar cambios';
    }

    mostrarModalSituacionLaboral();
}

/*
|--------------------------------------------------------------------------
| Mostrar y cerrar modal
|--------------------------------------------------------------------------
*/

function mostrarModalSituacionLaboral() {
    if (!modalSituacionLaboral) {
        return;
    }

    cerrarMenusAcciones();

    modalSituacionLaboral.hidden = false;

    document.body.classList.add(
        'maintenance-modal-open'
    );

    window.setTimeout(() => {
        situacionLaboralNombre?.focus();
    }, 0);
}

function cerrarModalSituacionLaboral() {
    if (!modalSituacionLaboral) {
        return;
    }

    modalSituacionLaboral.hidden = true;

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
        '[data-close-modal="situacionLaboral"]'
    );

    if (cerrarDesdeFondo) {
        cerrarModalSituacionLaboral();
    }
}



/*
|--------------------------------------------------------------------------
| Envío temporal
|--------------------------------------------------------------------------
*/

async function controlarEnvioTemporalFormulario(evento) {
    evento.preventDefault();

    limpiarErroresFormularioSituacionLaboral();

    const modo = modoFormularioSituacionLaboral?.value
        ?? 'crear';

    /*
     * En este paso solo implementamos el registro.
     * La edición se conectará posteriormente.
     */
    if (modo === 'editar') {
        const id = Number(
            situacionLaboralId?.value ?? 0
        );

        if (id <= 0) {
            mostrarMensajeFormularioSituacionLaboral(
                'No se pudo identificar la situación laboral seleccionada.'
            );

            return;
        }
    }

    const nombre = String(
        situacionLaboralNombre?.value ?? ''
    )
        .replace(/\s+/g, ' ')
        .trim();


    let formularioValido = true;

    /*
     * Validar nombre.
     */
    if (nombre === '') {
        mostrarErrorCampoSituacionLaboral(
            situacionLaboralNombre,
            errorSituacionLaboralNombre,
            'Ingresa el nombre de la situación laboral.'
        );

        formularioValido = false;
    } else if (nombre.length > 255) {
        mostrarErrorCampoSituacionLaboral(
            situacionLaboralNombre,
            errorSituacionLaboralNombre,
            'El nombre admite como máximo 255 caracteres.'
        );

        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormularioSituacionLaboral(
            'Revisa los campos señalados.'
        );

        return;
    }

    if (situacionLaboralNombre) {
        situacionLaboralNombre.value = nombre;
    }

    if (modo === 'editar') {
        await actualizarSituacionLaboral({
            sl_id: Number(situacionLaboralId?.value ?? 0),
            sl_nombre: nombre
        });

        return;
    }

    await crearSituacionLaboral({
        sl_nombre: nombre
    });
}

/*
|--------------------------------------------------------------------------
| Registrar situación laboral
|--------------------------------------------------------------------------
*/

async function crearSituacionLaboral(datosSituacionLaboral) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'situaciones_laborales.php?action=crear';

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify(datosSituacionLaboral)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiSituacionLaboral(
                resultado.errors ?? {}
            );

            throw new Error(
                resultado.msg
                || 'No se pudo registrar la situación laboral.'
            );
        }

        cerrarModalSituacionLaboral();

        await cargarSituacionesLaborales();

    } catch (error) {
        console.error(
            'Error al registrar la situación laboral:',
            error
        );

        mostrarMensajeFormularioSituacionLaboral(
            error.message
            || 'No se pudo registrar la situación laboral.'
        );
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

/*
|--------------------------------------------------------------------------
| Actualizar situación laboral
|--------------------------------------------------------------------------
*/

async function actualizarSituacionLaboral(datosSituacionLaboral) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'situaciones_laborales.php?action=actualizar';

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify(datosSituacionLaboral)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiSituacionLaboral(
                resultado.errors ?? {}
            );

            throw new Error(
                resultado.msg
                || 'No se pudo actualizar la situación laboral.'
            );
        }

        cerrarModalSituacionLaboral();

        await cargarSituacionesLaborales();

    } catch (error) {
        console.error(
            'Error al actualizar la situación laboral:',
            error
        );

        mostrarMensajeFormularioSituacionLaboral(
            error.message
            || 'No se pudo actualizar la situación laboral.'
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

function mostrarErroresApiSituacionLaboral(errors) {
    if (errors.sl_nombre) {
        mostrarErrorCampoSituacionLaboral(
            situacionLaboralNombre,
            errorSituacionLaboralNombre,
            errors.sl_nombre
        );
    }
}

/*
|--------------------------------------------------------------------------
| Errores del formulario
|--------------------------------------------------------------------------
*/

function mostrarErrorCampoSituacionLaboral(
    input,
    contenedorError,
    mensaje
) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormularioSituacionLaboral() {


    if (mensajeFormularioSituacionLaboral) {
        mensajeFormularioSituacionLaboral.textContent = '';
        mensajeFormularioSituacionLaboral.hidden = true;
    }
}

function mostrarMensajeFormularioSituacionLaboral(mensaje) {
    if (!mensajeFormularioSituacionLaboral) {
        return;
    }

    mensajeFormularioSituacionLaboral.textContent = mensaje;
    mensajeFormularioSituacionLaboral.hidden = false;
}

/*
|--------------------------------------------------------------------------
| Estado del botón Guardar
|--------------------------------------------------------------------------
*/

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarSituacionLaboral) {
        return;
    }

    btnGuardarSituacionLaboral.disabled = guardando;

    if (!textoBtnGuardarSituacionLaboral) {
        return;
    }

    const modo = modoFormularioSituacionLaboral?.value
        ?? 'crear';

    textoBtnGuardarSituacionLaboral.textContent = guardando
        ? 'Guardando...'
        : (
            modo === 'editar'
                ? 'Guardar cambios'
                : 'Guardar situación laboral'
        );


}


/*
|--------------------------------------------------------------------------
| Seleccionar situación laboral para cambiar estado
|--------------------------------------------------------------------------
*/

function seleccionarSituacionLaboralParaCambiarEstado(id) {
    const situacionLaboral = obtenerSituacionLaboralPorId(id);

    if (!situacionLaboral) {
        console.error(
            'No se encontró la situación laboral seleccionada.'
        );

        return;
    }

    abrirModalEstadoSituacionLaboral(situacionLaboral);
}

/*
|------------------*----------------------------------*--------------------
| Abrir modal*de cambio de estado
|-------------*----------------------------------*-------------------------
*/

function abrirModalEstadoSituacionLaboral(situacionLaboral) {
    if (!modalEstadoRegistroHabilitacion) {
        return;
    }

    elementoConFocoAntesDelModalEstado = document.activeElement;

    const estaActiva =
        String(situacionLaboral.estado) === '1';

    const nuevoEstado = estaActiva
        ? '0'
        : '1';

    const accion = estaActiva
        ? 'Desactivar'
        : 'Activar';

    if (situacionLaboralEstadoId) {
        situacionLaboralEstadoId.value =
            String(situacionLaboral.id);
    }

    if (situacionLaboralNuevoEstado) {
        situacionLaboralNuevoEstado.value =
            nuevoEstado;
    }

    if (tituloModalEstadoRegistroHabilitacion) {
        tituloModalEstadoRegistroHabilitacion.textContent =
            `${accion} situación laboral`;
    }

    if (descripcionModalEstadoRegistroHabilitacion) {
        descripcionModalEstadoRegistroHabilitacion.textContent =
            `¿Deseas ${accion.toLowerCase()} la situación laboral ` +
            `"${situacionLaboral.nombre}"?`;
    }

    if (ayudaModalEstadoRegistroHabilitacion) {
        ayudaModalEstadoRegistroHabilitacion.textContent =
            estaActiva
                ? 'La situación laboral dejará de estar disponible para nuevas asignaciones, pero conservará sus relaciones existentes.'
                : 'La situación laboral volverá a estar disponible para nuevas asignaciones.';
    }

    if (textoBtnConfirmarEstadoRegistroHabilitacion) {
        textoBtnConfirmarEstadoRegistroHabilitacion.textContent =
            accion;
    }

    configurarAparienciaModalEstado(
        nuevoEstado
    );

    limpiarMensajeEstadoSituacionLaboral();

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

function cerrarModalEstadoSituacionLaboral() {
    if (!modalEstadoRegistroHabilitacion) {
        return;
    }

    modalEstadoRegistroHabilitacion.hidden = true;

    document.body.classList.remove(
        'maintenance-modal-open'
    );

    limpiarMensajeEstadoSituacionLaboral();

    if (situacionLaboralEstadoId) {
        situacionLaboralEstadoId.value = '';
    }

    if (situacionLaboralNuevoEstado) {
        situacionLaboralNuevoEstado.value = '';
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

function controlarClickModalEstadoSituacionLaboral(evento) {
    const cerrarDesdeFondo = evento.target.closest(
        '[data-close-modal="estado-situacionLaboral"]'
    );

    if (cerrarDesdeFondo) {
        cerrarModalEstadoSituacionLaboral();
    }
}

/*
|--------------------------------------------------------------------------
| Confirmación temporal
|--------------------------------------------------------------------------
*/

async function confirmarEstadoSituacionLaboralTemporalmente() {
    const id = Number(
        situacionLaboralEstadoId?.value ?? 0
    );

    const nuevoEstado = String(
        situacionLaboralNuevoEstado?.value ?? ''
    );

    const situacionLaboral = obtenerSituacionLaboralPorId(id);

    if (!situacionLaboral || !['0', '1'].includes(nuevoEstado)) {
        mostrarMensajeEstadoSituacionLaboral(
            'No se pudo identificar la operación seleccionada.'
        );

        return;
    }

    limpiarMensajeEstadoSituacionLaboral();
    cambiarEstadoBotonConfirmacion(true);

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'situaciones_laborales.php?action=cambiar_estado';

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                sl_id: id
            })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(
                resultado.msg
                || 'No se pudo cambiar el estado de la situación laboral.'
            );
        }

        cerrarModalEstadoSituacionLaboral();

        await cargarSituacionesLaborales();

    } catch (error) {
        console.error(
            'Error al cambiar el estado de la situación laboral:',
            error
        );

        mostrarMensajeEstadoSituacionLaboral(
            error.message
            || 'No se pudo cambiar el estado de la situación laboral.'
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
        situacionLaboralNuevoEstado?.value ?? ''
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

function mostrarMensajeEstadoSituacionLaboral(mensaje) {
    if (!mensajeEstadoRegistroHabilitacion) {
        return;
    }

    mensajeEstadoRegistroHabilitacion.textContent = mensaje;
    mensajeEstadoRegistroHabilitacion.hidden = false;
}

function limpiarMensajeEstadoSituacionLaboral() {
    if (!mensajeEstadoRegistroHabilitacion) {
        return;
    }

    mensajeEstadoRegistroHabilitacion.textContent = '';
    mensajeEstadoRegistroHabilitacion.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Seleccionar situación laboral para eliminar
|--------------------------------------------------------------------------
*/

function seleccionarSituacionLaboralParaEliminar(id) {
    const situacionLaboral = obtenerSituacionLaboralPorId(id);

    if (!situacionLaboral) {
        console.error(
            'No se encontró la situación laboral seleccionada.'
        );

        return;
    }

    abrirModalEliminarSituacionLaboral(situacionLaboral);
}

/*
|--------------------------------------------------------------------------
| Abrir modal de eliminación
|--------------------------------------------------------------------------
*/

function abrirModalEliminarSituacionLaboral(situacionLaboral) {
    if (!modalEliminarSituacionLaboral) {
        return;
    }

    elementoConFocoAntesDelModalEliminar =
        document.activeElement;

    if (situacionLaboralEliminarId) {
        situacionLaboralEliminarId.value =
            String(situacionLaboral.id);
    }

    if (descripcionModalEliminarSituacionLaboral) {
        descripcionModalEliminarSituacionLaboral.textContent =
            '¿Deseas eliminar permanentemente la situación laboral ' +
            `"${situacionLaboral.nombre}"?`;
    }

    limpiarMensajeEliminarSituacionLaboral();
    cerrarMenusAcciones();

    modalEliminarSituacionLaboral.hidden = false;

    document.body.classList.add(
        'maintenance-modal-open'
    );

    window.setTimeout(() => {
        btnConfirmarEliminarSituacionLaboral?.focus();
    }, 0);
}

/*
|--------------------------------------------------------------------------
| Cerrar modal de eliminación
|--------------------------------------------------------------------------
*/

function cerrarModalEliminarSituacionLaboral(
    forzarCierre = false
) {
    if (
        btnConfirmarEliminarSituacionLaboral?.disabled
        && !forzarCierre
    ) {
        return;
    }

    if (!modalEliminarSituacionLaboral) {
        return;
    }

    modalEliminarSituacionLaboral.hidden = true;

    document.body.classList.remove(
        'maintenance-modal-open'
    );

    limpiarMensajeEliminarSituacionLaboral();

    if (situacionLaboralEliminarId) {
        situacionLaboralEliminarId.value = '';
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

function controlarClickModalEliminarSituacionLaboral(evento) {
    const cerrarDesdeFondo = evento.target.closest(
        '[data-close-modal="eliminar-situacionLaboral"]'
    );

    if (cerrarDesdeFondo) {
        cerrarModalEliminarSituacionLaboral();
    }
}

/*
|--------------------------------------------------------------------------
| Confirmación temporal de eliminación
|--------------------------------------------------------------------------
*/

async function confirmarEliminacionTemporalmente() {
    const id = Number(
        situacionLaboralEliminarId?.value ?? 0
    );

    const situacionLaboral = obtenerSituacionLaboralPorId(id);

    if (!situacionLaboral) {
        mostrarMensajeEliminarSituacionLaboral(
                'No se pudo identificar la situación laboral seleccionada.'
        );

        return;
    }

    limpiarMensajeEliminarSituacionLaboral();
    cambiarEstadoBotonEliminar(true);

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'situaciones_laborales.php?action=eliminar';

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                sl_id: id
            })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(
                resultado.msg
                || 'No se pudo eliminar la situación laboral.'
            );
        }

        cambiarEstadoBotonEliminar(false);

        cerrarModalEliminarSituacionLaboral(true);

        await cargarSituacionesLaborales();

    } catch (error) {
        console.error(
            'Error al eliminar la situación laboral:',
            error
        );

        mostrarMensajeEliminarSituacionLaboral(
            error.message
            || 'No se pudo eliminar la situación laboral.'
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
    if (!btnConfirmarEliminarSituacionLaboral) {
        return;
    }

    btnConfirmarEliminarSituacionLaboral.disabled =
        procesando;

    if (!textoBtnConfirmarEliminarSituacionLaboral) {
        return;
    }

    textoBtnConfirmarEliminarSituacionLaboral.textContent =
        procesando
            ? 'Eliminando...'
            : 'Eliminar';
}

/*
|--------------------------------------------------------------------------
| Mensajes del modal de eliminación
|--------------------------------------------------------------------------
*/

function mostrarMensajeEliminarSituacionLaboral(mensaje) {
    if (!mensajeEliminarSituacionLaboral) {
        return;
    }

    mensajeEliminarSituacionLaboral.textContent = mensaje;
    mensajeEliminarSituacionLaboral.hidden = false;
}

function limpiarMensajeEliminarSituacionLaboral() {
    if (!mensajeEliminarSituacionLaboral) {
        return;
    }

    mensajeEliminarSituacionLaboral.textContent = '';
    mensajeEliminarSituacionLaboral.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Buscar situación laboral por ID
|--------------------------------------------------------------------------
*/

function obtenerSituacionLaboralPorId(id) {
    return situacionesLaborales.find(
        (situacionLaboral) =>
            Number(situacionLaboral.id) === Number(id)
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
    if (totalSituacionesLaborales) {
        totalSituacionesLaborales.textContent =
            cantidadFiltrada === 1
                ? 'Se encontró 1 situación laboral.'
                : `Se encontraron ${cantidadFiltrada} situaciones laborales.`;
    }

    if (!resumenSituacionesLaborales) {
        return;
    }

    if (cantidadFiltrada === 0) {
        resumenSituacionesLaborales.textContent =
            `Mostrando 0 de ${cantidadTotal} registros`;

        return;
    }

    if (registrosPorPaginaSituacionesLaborales === 'todos') {
        resumenSituacionesLaborales.textContent =
            `Mostrando 1 a ${cantidadFiltrada} `
            + `de ${cantidadFiltrada} registros`;

        return;
    }

    const limite = Number(registrosPorPaginaSituacionesLaborales);
    const inicio = (paginaActualSituacionesLaborales - 1) * limite + 1;
    const fin = Math.min(
        paginaActualSituacionesLaborales * limite,
        cantidadFiltrada
    );

    resumenSituacionesLaborales.textContent =
        `Mostrando ${inicio} a ${fin} `
        + `de ${cantidadFiltrada} registros`;
}

/*
|--------------------------------------------------------------------------
| Estados visuales
|--------------------------------------------------------------------------
*/

function mostrarEstadoCarga() {
    if (tablaSituacionesLaboralesBody) {
        tablaSituacionesLaboralesBody.innerHTML = `
            <tr>
                <td
                    colspan="5"
                    class="maintenance-table-empty"
                >
                    <i
                        class="fa-solid fa-spinner fa-spin"
                        aria-hidden="true"
                    ></i>

                    <span>Cargando situaciones laborales...</span>
                </td>
            </tr>
        `;
    }

    if (totalSituacionesLaborales) {
        totalSituacionesLaborales.textContent =
            'Consultando situaciones laborales...';
    }

    if (resumenSituacionesLaborales) {
        resumenSituacionesLaborales.textContent =
            'Cargando registros...';
    }
}

function mostrarEstadoError(mensaje) {
    if (tablaSituacionesLaboralesBody) {
        tablaSituacionesLaboralesBody.innerHTML = `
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

    if (totalSituacionesLaborales) {
        totalSituacionesLaborales.textContent =
                'No se pudieron consultar las situaciones laborales.';
    }

    if (resumenSituacionesLaborales) {
        resumenSituacionesLaborales.textContent =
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



