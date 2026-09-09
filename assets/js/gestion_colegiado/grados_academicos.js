'use strict';

/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let gradosAcademicos = [];

let gradosAcademicosFiltradasActuales = [];
let paginaActualGradosAcademicos = 1;
let registrosPorPaginaGradosAcademicos = 'todos';

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaGradosAcademicosBody = document.getElementById(
    'tablaGradosAcademicosBody'
);

const totalGradosAcademicos = document.getElementById(
    'totalGradosAcademicos'
);

const resumenGradosAcademicos = document.getElementById(
    'resumenGradosAcademicos'
);

const buscarGradoAcademicoInput = document.getElementById(
    'buscarGradoAcademico'
);

const registrosPorPaginaGradosAcademicosSelect =
    document.getElementById(
        'registrosPorPaginaGradosAcademicos'
    );

const registrosPorPaginaGradosAcademicosInferiorSelect =
    document.getElementById(
        'registrosPorPaginaGradosAcademicosInferior'
    );

const paginacionGradosAcademicosSuperior =
    document.getElementById(
        'paginacionGradosAcademicosSuperior'
    );

const paginacionGradosAcademicosInferior =
    document.getElementById(
        'paginacionGradosAcademicosInferior'
    );

const filtrarGradoAcademicoSelect = document.getElementById(
    'filtrarGradoAcademico'
);

const btnLimpiarFiltrosGradosAcademicos = document.getElementById(
    'btnLimpiarFiltrosGradosAcademicos'
);

/*
|--------------------------------------------------------------------------
| Elementos del formulario de grado académico
|--------------------------------------------------------------------------
*/

const btnNuevoGradoAcademico = document.getElementById(
    'btnNuevoGradoAcademico'
);

const modalGradoAcademico = document.getElementById(
    'modalGradoAcademico'
);

const formGradoAcademico = document.getElementById(
    'formGradoAcademico'
);

const btnCerrarModalGradoAcademico = document.getElementById(
    'btnCerrarModalGradoAcademico'
);

const btnCancelarGradoAcademico = document.getElementById(
    'btnCancelarGradoAcademico'
);

const tituloModalGradoAcademico = document.getElementById(
    'tituloModalGradoAcademico'
);

const descripcionModalGradoAcademico = document.getElementById(
    'descripcionModalGradoAcademico'
);

const modoFormularioGradoAcademico = document.getElementById(
    'modoFormularioGradoAcademico'
);

const gradoAcademicoId = document.getElementById(
    'gradoAcademicoId'
);

const gradoAcademicoNombre = document.getElementById(
    'gradoAcademicoNombre'
);



const textoBtnGuardarGradoAcademico = document.getElementById(
    'textoBtnGuardarGradoAcademico'
);

const btnGuardarGradoAcademico = document.getElementById(
    'btnGuardarGradoAcademico'
);

const mensajeFormularioGradoAcademico = document.getElementById(
    'mensajeFormularioGradoAcademico'
);

const errorGradoAcademicoNombre = document.getElementById(
    'errorGradoAcademicoNombre'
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

const gradoAcademicoEstadoId = document.getElementById(
    'gradoAcademicoEstadoId'
);

const gradoAcademicoNuevoEstado = document.getElementById(
    'gradoAcademicoNuevoEstado'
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

const modalEliminarGradoAcademico = document.getElementById(
    'modalEliminarGradoAcademico'
);

const btnCerrarModalEliminarGradoAcademico =
    document.getElementById(
        'btnCerrarModalEliminarGradoAcademico'
    );

const btnCancelarEliminarGradoAcademico =
    document.getElementById(
        'btnCancelarEliminarGradoAcademico'
    );

const btnConfirmarEliminarGradoAcademico =
    document.getElementById(
        'btnConfirmarEliminarGradoAcademico'
    );

const descripcionModalEliminarGradoAcademico =
    document.getElementById(
        'descripcionModalEliminarGradoAcademico'
    );

const gradoAcademicoEliminarId = document.getElementById(
    'gradoAcademicoEliminarId'
);

const mensajeEliminarGradoAcademico =
    document.getElementById(
        'mensajeEliminarGradoAcademico'
    );

const textoBtnConfirmarEliminarGradoAcademico =
    document.getElementById(
        'textoBtnConfirmarEliminarGradoAcademico'
    );

let elementoConFocoAntesDelModalEliminar = null;

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarGradosAcademicos();

async function iniciarGradosAcademicos() {
    configurarEventos();
    await cargarGradosAcademicos();
}

/*
|--------------------------------------------------------------------------
| Configurar eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    document.addEventListener(
        'click',
        controlarClickPaginacionGradosAcademicos
    );

    buscarGradoAcademicoInput?.addEventListener(
        'input',
        () => {
            paginaActualGradosAcademicos = 1;
            aplicarFiltros();
        }
    );

    filtrarGradoAcademicoSelect?.addEventListener(
        'change',
        () => {
            paginaActualGradosAcademicos = 1;
            aplicarFiltros();
        }
    );

    btnLimpiarFiltrosGradosAcademicos?.addEventListener(
        'click',
        limpiarFiltrosGradosAcademicos
    );

    registrosPorPaginaGradosAcademicosSelect?.addEventListener(
        'change',
        controlarCambioRegistrosPorPaginaGradosAcademicos
    );

    registrosPorPaginaGradosAcademicosInferiorSelect?.addEventListener(
        'change',
        controlarCambioRegistrosPorPaginaGradosAcademicos
    );

    btnNuevoGradoAcademico?.addEventListener(
        'click',
        abrirModalNuevoGradoAcademico
    );

    btnCerrarModalGradoAcademico?.addEventListener(
        'click',
        cerrarModalGradoAcademico
    );

    btnCancelarGradoAcademico?.addEventListener(
        'click',
        cerrarModalGradoAcademico
    );

    modalGradoAcademico?.addEventListener(
        'click',
        controlarClickModal
    );


    gradoAcademicoNombre?.addEventListener(
        'input',
        () => {
            gradoAcademicoNombre.classList.remove('is-invalid');

            if (errorGradoAcademicoNombre) {
                errorGradoAcademicoNombre.textContent = '';
            }
        }
    );



    formGradoAcademico?.addEventListener(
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
        cerrarModalEstadoGradoAcademico
    );

    btnCancelarEstadoRegistroHabilitacion?.addEventListener(
        'click',
        cerrarModalEstadoGradoAcademico
    );

    btnConfirmarEstadoRegistroHabilitacion?.addEventListener(
        'click',
        confirmarEstadoGradoAcademicoTemporalmente
    );

    modalEstadoRegistroHabilitacion?.addEventListener(
        'click',
        controlarClickModalEstadoGradoAcademico
    );

    btnCerrarModalEliminarGradoAcademico?.addEventListener(
        'click',
        () => cerrarModalEliminarGradoAcademico()
    );

    btnCancelarEliminarGradoAcademico?.addEventListener(
        'click',
        () => cerrarModalEliminarGradoAcademico()
    );

    btnConfirmarEliminarGradoAcademico?.addEventListener(
        'click',
        confirmarEliminacionTemporalmente
    );

    modalEliminarGradoAcademico?.addEventListener(
        'click',
        controlarClickModalEliminarGradoAcademico
    );
}

/*
|--------------------------------------------------------------------------
| Consultar grados académicos
|--------------------------------------------------------------------------
*/

async function cargarGradosAcademicos() {
    mostrarEstadoCarga();

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'grados_academicos.php?action=listar';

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
                || 'No se pudieron cargar los grados académicos.'
            );
        }

        gradosAcademicos = Array.isArray(resultado.data)
            ? resultado.data
            : [];

        aplicarFiltros();
    } catch (error) {
        console.error(
            'Error al cargar los grados académicos:',
            error
        );

        mostrarEstadoError(
            error.message
            || 'No se pudieron cargar los grados académicos.'
        );
    }
}

/*
|--------------------------------------------------------------------------
| Aplicar búsqueda y filtro
|--------------------------------------------------------------------------
*/

function limpiarFiltrosGradosAcademicos() {
    if (buscarGradoAcademicoInput) buscarGradoAcademicoInput.value = '';
    if (filtrarGradoAcademicoSelect) filtrarGradoAcademicoSelect.value = '';

    paginaActualGradosAcademicos = 1;
    aplicarFiltros();
}

function aplicarFiltros() {
    cerrarMenusAcciones();

    const textoBusqueda = normalizarTexto(
        buscarGradoAcademicoInput?.value ?? ''
    );

    const estadoSeleccionado = String(
        filtrarGradoAcademicoSelect?.value ?? ''
    );

    const gradosAcademicosFiltradas = gradosAcademicos.filter(
        (gradoAcademico) => {
            const nombre = normalizarTexto(
                gradoAcademico.nombre
            );

            const coincideBusqueda =
                textoBusqueda === ''
                || nombre.includes(textoBusqueda);

            const coincideEstado =
                estadoSeleccionado === ''
                || String(gradoAcademico.estado)
                === estadoSeleccionado;

            return coincideBusqueda && coincideEstado;
        }
    );

    gradosAcademicosFiltradasActuales = gradosAcademicosFiltradas;

    const totalPaginas = obtenerTotalPaginasGradosAcademicos();

    if (paginaActualGradosAcademicos > totalPaginas) {
        paginaActualGradosAcademicos = Math.max(totalPaginas, 1);
    }

    renderizarPaginaGradosAcademicos();
}

/*
|--------------------------------------------------------------------------
| Paginación
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaGradosAcademicos(evento) {
    const valor = String(
        evento?.target?.value
        ?? registrosPorPaginaGradosAcademicosSelect?.value
        ?? 'todos'
    );

    registrosPorPaginaGradosAcademicos =
        valor === 'todos'
            ? 'todos'
            : Number(valor);

    if (registrosPorPaginaGradosAcademicosSelect) {
        registrosPorPaginaGradosAcademicosSelect.value = valor;
    }

    if (registrosPorPaginaGradosAcademicosInferiorSelect) {
        registrosPorPaginaGradosAcademicosInferiorSelect.value = valor;
    }

    paginaActualGradosAcademicos = 1;

    renderizarPaginaGradosAcademicos();
}

function renderizarPaginaGradosAcademicos() {
    const totalResultados = gradosAcademicosFiltradasActuales.length;
    const totalPaginas = obtenerTotalPaginasGradosAcademicos();

    if (paginaActualGradosAcademicos > totalPaginas) {
        paginaActualGradosAcademicos = Math.max(totalPaginas, 1);
    }

    let registrosPagina = gradosAcademicosFiltradasActuales;

    if (registrosPorPaginaGradosAcademicos !== 'todos') {
        const limite = Number(registrosPorPaginaGradosAcademicos);
        const inicio = (paginaActualGradosAcademicos - 1) * limite;

        registrosPagina = gradosAcademicosFiltradasActuales.slice(
            inicio,
            inicio + limite
        );
    }

    renderizarGradosAcademicos(registrosPagina);

    actualizarContadores(
        totalResultados,
        gradosAcademicos.length
    );

    renderizarPaginacionGradosAcademicos(totalPaginas);
}

function obtenerTotalPaginasGradosAcademicos() {
    if (registrosPorPaginaGradosAcademicos === 'todos') {
        return 1;
    }

    const limite = Number(registrosPorPaginaGradosAcademicos);

    if (limite <= 0) {
        return 1;
    }

    return Math.max(
        1,
        Math.ceil(gradosAcademicosFiltradasActuales.length / limite)
    );
}

function cambiarPaginaGradosAcademicos(pagina) {
    const totalPaginas = obtenerTotalPaginasGradosAcademicos();

    if (
        pagina < 1
        || pagina > totalPaginas
        || pagina === paginaActualGradosAcademicos
    ) {
        return;
    }

    paginaActualGradosAcademicos = pagina;

    renderizarPaginaGradosAcademicos();

    document
        .querySelector('.maintenance-list-card')
        ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionGradosAcademicos(totalPaginas) {
    const contenedorSuperior = document.getElementById(
        'paginacionGradosAcademicosSuperior'
    );

    const contenedorInferior = document.getElementById(
        'paginacionGradosAcademicosInferior'
    );

    const html = crearControlesPaginacionGradosAcademicos(totalPaginas);

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) {
            return;
        }

        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionGradosAcademicos(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);

    const paginasVisibles = obtenerPaginasVisiblesGradosAcademicos(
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

        const activa = Number(pagina) === paginaActualGradosAcademicos;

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
            data-pagination-page="${paginaActualGradosAcademicos - 1}"
            aria-label="Página anterior"
            title="Página anterior"
            ${paginaActualGradosAcademicos <= 1 ? 'disabled' : ''}
        >
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>

        ${botones}

        <button
            type="button"
            class="maintenance-pagination__button"
            data-pagination-page="${paginaActualGradosAcademicos + 1}"
            aria-label="Página siguiente"
            title="Página siguiente"
            ${paginaActualGradosAcademicos >= paginasDisponibles ? 'disabled' : ''}
        >
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
    `;
}

function obtenerPaginasVisiblesGradosAcademicos(totalPaginas) {
    if (totalPaginas <= 5) {
        return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    }

    if (paginaActualGradosAcademicos <= 3) {
        return [1, 2, 3, '...', totalPaginas];
    }

    if (paginaActualGradosAcademicos >= totalPaginas - 2) {
        return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    }

    return [1, '...', paginaActualGradosAcademicos, '...', totalPaginas];
}

function controlarClickPaginacionGradosAcademicos(evento) {
    const boton = evento.target.closest('[data-pagination-page]');

    if (!boton || boton.disabled) {
        return;
    }

    const pagina = Number(boton.dataset.paginationPage);

    cambiarPaginaGradosAcademicos(pagina);
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function renderizarGradosAcademicos(registros) {
    if (!tablaGradosAcademicosBody) {
        return;
    }

    if (registros.length === 0) {
        tablaGradosAcademicosBody.innerHTML = `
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
                        No se encontraron grados académicos.
                    </span>
                </td>
            </tr>
        `;

        return;
    }

    tablaGradosAcademicosBody.innerHTML = registros
        .map(crearFilaGradoAcademico)
        .join('');
}

/*
|--------------------------------------------------------------------------
| Crear fila de grado académico
|--------------------------------------------------------------------------
*/

function crearFilaGradoAcademico(gradoAcademico) {
    const estaActiva =
        String(gradoAcademico.estado) === '1';

    const claseEstado = estaActiva
        ? 'status-badge--active'
        : 'status-badge--inactive';

    const accionEstado = estaActiva
        ? 'Desactivar'
        : 'Activar';

    const iconoEstado = estaActiva
        ? 'fa-solid fa-ban'
        : 'fa-solid fa-check';

    const id = escaparHtml(gradoAcademico.id);
    const nombre = escaparHtml(gradoAcademico.nombre);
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
                    ${escaparHtml(gradoAcademico.estado_texto)}
                </span>
            </td>

            <td class="column-actions">
                <div class="row-actions row-actions--inline">

                    <button
                        type="button"
                        class="row-actions-button"
                        data-action="editar"
                        data-id="${id}"
                        title="Editar grado académico"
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
                        title="Eliminar grado académico"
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
        seleccionarGradoAcademicoParaEditar(id);
        return;
    }

    if (accion === 'cambiar-estado') {
        cerrarMenusAcciones();
        seleccionarGradoAcademicoParaCambiarEstado(id);
        return;
    }
    if (accion === 'eliminar') {
        cerrarMenusAcciones();
        seleccionarGradoAcademicoParaEliminar(id);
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
        modalEliminarGradoAcademico
        && !modalEliminarGradoAcademico.hidden
    ) {
        cerrarModalEliminarGradoAcademico();
        return;
    }

    if (
        modalEstadoRegistroHabilitacion
        && !modalEstadoRegistroHabilitacion.hidden
    ) {
        cerrarModalEstadoGradoAcademico();
        return;
    }

    if (
        modalGradoAcademico
        && !modalGradoAcademico.hidden
    ) {
        cerrarModalGradoAcademico();
        return;
    }

    cerrarMenusAcciones();
}

/*
|--------------------------------------------------------------------------
| Seleccionar grado académico para editar
|--------------------------------------------------------------------------
*/

function seleccionarGradoAcademicoParaEditar(id) {
    const gradoAcademico = obtenerGradoAcademicoPorId(id);

    if (!gradoAcademico) {
        console.error(
            'No se encontró el grado académico seleccionado.'
        );

        return;
    }

    abrirModalEditarGradoAcademico(gradoAcademico);
}

/*
|--------------------------------------------------------------------------
| Abrir modal para nuevo grado académico
|--------------------------------------------------------------------------
*/

function abrirModalNuevoGradoAcademico() {
    if (!modalGradoAcademico || !formGradoAcademico) {
        return;
    }

    elementoConFocoAntesDelModal =
        document.activeElement;

    formGradoAcademico.reset();

    limpiarErroresFormularioGradoAcademico();

    if (modoFormularioGradoAcademico) {
        modoFormularioGradoAcademico.value = 'crear';
    }

    if (gradoAcademicoId) {
        gradoAcademicoId.value = '';
    }

    if (tituloModalGradoAcademico) {
        tituloModalGradoAcademico.textContent =
            'Nuevo grado académico';
    }

    if (descripcionModalGradoAcademico) {
        descripcionModalGradoAcademico.textContent =
            'Completa los datos del grado académico.';
    }

    if (textoBtnGuardarGradoAcademico) {
        textoBtnGuardarGradoAcademico.textContent =
            'Guardar grado académico';
    }

    mostrarModalGradoAcademico();
}

/*
|--------------------------------------------------------------------------
| Abrir modal para editar grado académico
|--------------------------------------------------------------------------
*/

function abrirModalEditarGradoAcademico(gradoAcademico) {
    if (!modalGradoAcademico || !formGradoAcademico) {
        return;
    }

    elementoConFocoAntesDelModal =
        document.activeElement;

    formGradoAcademico.reset();

    limpiarErroresFormularioGradoAcademico();

    if (modoFormularioGradoAcademico) {
        modoFormularioGradoAcademico.value = 'editar';
    }

    if (gradoAcademicoId) {
        gradoAcademicoId.value = gradoAcademico.id;
    }

    if (gradoAcademicoNombre) {
        gradoAcademicoNombre.value =
            gradoAcademico.nombre ?? '';
    }


    if (tituloModalGradoAcademico) {
        tituloModalGradoAcademico.textContent =
            'Editar grado académico';
    }

    if (descripcionModalGradoAcademico) {
        descripcionModalGradoAcademico.textContent =
            'Actualiza los datos del grado académico seleccionado.';
    }

    if (textoBtnGuardarGradoAcademico) {
        textoBtnGuardarGradoAcademico.textContent =
            'Guardar cambios';
    }

    mostrarModalGradoAcademico();
}

/*
|--------------------------------------------------------------------------
| Mostrar y cerrar modal
|--------------------------------------------------------------------------
*/

function mostrarModalGradoAcademico() {
    if (!modalGradoAcademico) {
        return;
    }

    cerrarMenusAcciones();

    modalGradoAcademico.hidden = false;

    document.body.classList.add(
        'maintenance-modal-open'
    );

    window.setTimeout(() => {
        gradoAcademicoNombre?.focus();
    }, 0);
}

function cerrarModalGradoAcademico() {
    if (!modalGradoAcademico) {
        return;
    }

    modalGradoAcademico.hidden = true;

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
        '[data-close-modal="gradoAcademico"]'
    );

    if (cerrarDesdeFondo) {
        cerrarModalGradoAcademico();
    }
}



/*
|--------------------------------------------------------------------------
| Envío temporal
|--------------------------------------------------------------------------
*/

async function controlarEnvioTemporalFormulario(evento) {
    evento.preventDefault();

    limpiarErroresFormularioGradoAcademico();

    const modo = modoFormularioGradoAcademico?.value
        ?? 'crear';

    /*
     * En este paso solo implementamos el registro.
     * La edición se conectará posteriormente.
     */
    if (modo === 'editar') {
        const id = Number(
            gradoAcademicoId?.value ?? 0
        );

        if (id <= 0) {
            mostrarMensajeFormularioGradoAcademico(
                'No se pudo identificar el grado académico seleccionado.'
            );

            return;
        }
    }

    const nombre = String(
        gradoAcademicoNombre?.value ?? ''
    )
        .replace(/\s+/g, ' ')
        .trim();


    let formularioValido = true;

    /*
     * Validar nombre.
     */
    if (nombre === '') {
        mostrarErrorCampoGradoAcademico(
            gradoAcademicoNombre,
            errorGradoAcademicoNombre,
            'Ingresa el nombre del grado académico.'
        );

        formularioValido = false;
    } else if (nombre.length > 255) {
        mostrarErrorCampoGradoAcademico(
            gradoAcademicoNombre,
            errorGradoAcademicoNombre,
            'El nombre admite como máximo 255 caracteres.'
        );

        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormularioGradoAcademico(
            'Revisa los campos señalados.'
        );

        return;
    }

    if (gradoAcademicoNombre) {
        gradoAcademicoNombre.value = nombre;
    }

    if (modo === 'editar') {
        await actualizarGradoAcademico({
            ga_id: Number(gradoAcademicoId?.value ?? 0),
            ga_nombre: nombre
        });

        return;
    }

    await crearGradoAcademico({
        ga_nombre: nombre
    });
}

/*
|--------------------------------------------------------------------------
| Registrar grado académico
|--------------------------------------------------------------------------
*/

async function crearGradoAcademico(datosGradoAcademico) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'grados_academicos.php?action=crear';

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify(datosGradoAcademico)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiGradoAcademico(
                resultado.errors ?? {}
            );

            throw new Error(
                resultado.msg
                || 'No se pudo registrar el grado académico.'
            );
        }

        cerrarModalGradoAcademico();

        await cargarGradosAcademicos();

    } catch (error) {
        console.error(
            'Error al registrar el grado académico:',
            error
        );

        mostrarMensajeFormularioGradoAcademico(
            error.message
            || 'No se pudo registrar el grado académico.'
        );
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

/*
|--------------------------------------------------------------------------
| Actualizar grado académico
|--------------------------------------------------------------------------
*/

async function actualizarGradoAcademico(datosGradoAcademico) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'grados_academicos.php?action=actualizar';

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify(datosGradoAcademico)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiGradoAcademico(
                resultado.errors ?? {}
            );

            throw new Error(
                resultado.msg
                || 'No se pudo actualizar el grado académico.'
            );
        }

        cerrarModalGradoAcademico();

        await cargarGradosAcademicos();

    } catch (error) {
        console.error(
            'Error al actualizar el grado académico:',
            error
        );

        mostrarMensajeFormularioGradoAcademico(
            error.message
            || 'No se pudo actualizar el grado académico.'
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

function mostrarErroresApiGradoAcademico(errors) {
    if (errors.ga_nombre) {
        mostrarErrorCampoGradoAcademico(
            gradoAcademicoNombre,
            errorGradoAcademicoNombre,
            errors.ga_nombre
        );
    }
}

/*
|--------------------------------------------------------------------------
| Errores del formulario
|--------------------------------------------------------------------------
*/

function mostrarErrorCampoGradoAcademico(
    input,
    contenedorError,
    mensaje
) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormularioGradoAcademico() {


    if (mensajeFormularioGradoAcademico) {
        mensajeFormularioGradoAcademico.textContent = '';
        mensajeFormularioGradoAcademico.hidden = true;
    }
}

function mostrarMensajeFormularioGradoAcademico(mensaje) {
    if (!mensajeFormularioGradoAcademico) {
        return;
    }

    mensajeFormularioGradoAcademico.textContent = mensaje;
    mensajeFormularioGradoAcademico.hidden = false;
}

/*
|--------------------------------------------------------------------------
| Estado del botón Guardar
|--------------------------------------------------------------------------
*/

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarGradoAcademico) {
        return;
    }

    btnGuardarGradoAcademico.disabled = guardando;

    if (!textoBtnGuardarGradoAcademico) {
        return;
    }

    const modo = modoFormularioGradoAcademico?.value
        ?? 'crear';

    textoBtnGuardarGradoAcademico.textContent = guardando
        ? 'Guardando...'
        : (
            modo === 'editar'
                ? 'Guardar cambios'
                : 'Guardar grado académico'
        );


}


/*
|--------------------------------------------------------------------------
| Seleccionar grado académico para cambiar estado
|--------------------------------------------------------------------------
*/

function seleccionarGradoAcademicoParaCambiarEstado(id) {
    const gradoAcademico = obtenerGradoAcademicoPorId(id);

    if (!gradoAcademico) {
        console.error(
            'No se encontró el grado académico seleccionado.'
        );

        return;
    }

    abrirModalEstadoGradoAcademico(gradoAcademico);
}

/*
|------------------*----------------------------------*--------------------
| Abrir modal*de cambio de estado
|-------------*----------------------------------*-------------------------
*/

function abrirModalEstadoGradoAcademico(gradoAcademico) {
    if (!modalEstadoRegistroHabilitacion) {
        return;
    }

    elementoConFocoAntesDelModalEstado = document.activeElement;

    const estaActiva =
        String(gradoAcademico.estado) === '1';

    const nuevoEstado = estaActiva
        ? '0'
        : '1';

    const accion = estaActiva
        ? 'Desactivar'
        : 'Activar';

    if (gradoAcademicoEstadoId) {
        gradoAcademicoEstadoId.value =
            String(gradoAcademico.id);
    }

    if (gradoAcademicoNuevoEstado) {
        gradoAcademicoNuevoEstado.value =
            nuevoEstado;
    }

    if (tituloModalEstadoRegistroHabilitacion) {
        tituloModalEstadoRegistroHabilitacion.textContent =
            `${accion} grado académico`;
    }

    if (descripcionModalEstadoRegistroHabilitacion) {
        descripcionModalEstadoRegistroHabilitacion.textContent =
            `¿Deseas ${accion.toLowerCase()} el grado académico ` +
            `"${gradoAcademico.nombre}"?`;
    }

    if (ayudaModalEstadoRegistroHabilitacion) {
        ayudaModalEstadoRegistroHabilitacion.textContent =
            estaActiva
                ? 'El grado académico dejará de estar disponible para nuevas asignaciones, pero conservará sus relaciones existentes.'
                : 'El grado académico volverá a estar disponible para nuevas asignaciones.';
    }

    if (textoBtnConfirmarEstadoRegistroHabilitacion) {
        textoBtnConfirmarEstadoRegistroHabilitacion.textContent =
            accion;
    }

    configurarAparienciaModalEstado(
        nuevoEstado
    );

    limpiarMensajeEstadoGradoAcademico();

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

function cerrarModalEstadoGradoAcademico() {
    if (!modalEstadoRegistroHabilitacion) {
        return;
    }

    modalEstadoRegistroHabilitacion.hidden = true;

    document.body.classList.remove(
        'maintenance-modal-open'
    );

    limpiarMensajeEstadoGradoAcademico();

    if (gradoAcademicoEstadoId) {
        gradoAcademicoEstadoId.value = '';
    }

    if (gradoAcademicoNuevoEstado) {
        gradoAcademicoNuevoEstado.value = '';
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

function controlarClickModalEstadoGradoAcademico(evento) {
    const cerrarDesdeFondo = evento.target.closest(
        '[data-close-modal="estado-gradoAcademico"]'
    );

    if (cerrarDesdeFondo) {
        cerrarModalEstadoGradoAcademico();
    }
}

/*
|--------------------------------------------------------------------------
| Confirmación temporal
|--------------------------------------------------------------------------
*/

async function confirmarEstadoGradoAcademicoTemporalmente() {
    const id = Number(
        gradoAcademicoEstadoId?.value ?? 0
    );

    const nuevoEstado = String(
        gradoAcademicoNuevoEstado?.value ?? ''
    );

    const gradoAcademico = obtenerGradoAcademicoPorId(id);

    if (!gradoAcademico || !['0', '1'].includes(nuevoEstado)) {
        mostrarMensajeEstadoGradoAcademico(
            'No se pudo identificar la operación seleccionada.'
        );

        return;
    }

    limpiarMensajeEstadoGradoAcademico();
    cambiarEstadoBotonConfirmacion(true);

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'grados_academicos.php?action=cambiar_estado';

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                ga_id: id
            })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(
                resultado.msg
                || 'No se pudo cambiar el estado del grado académico.'
            );
        }

        cerrarModalEstadoGradoAcademico();

        await cargarGradosAcademicos();

    } catch (error) {
        console.error(
            'Error al cambiar el estado del grado académico:',
            error
        );

        mostrarMensajeEstadoGradoAcademico(
            error.message
            || 'No se pudo cambiar el estado del grado académico.'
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
        gradoAcademicoNuevoEstado?.value ?? ''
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

function mostrarMensajeEstadoGradoAcademico(mensaje) {
    if (!mensajeEstadoRegistroHabilitacion) {
        return;
    }

    mensajeEstadoRegistroHabilitacion.textContent = mensaje;
    mensajeEstadoRegistroHabilitacion.hidden = false;
}

function limpiarMensajeEstadoGradoAcademico() {
    if (!mensajeEstadoRegistroHabilitacion) {
        return;
    }

    mensajeEstadoRegistroHabilitacion.textContent = '';
    mensajeEstadoRegistroHabilitacion.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Seleccionar grado académico para eliminar
|--------------------------------------------------------------------------
*/

function seleccionarGradoAcademicoParaEliminar(id) {
    const gradoAcademico = obtenerGradoAcademicoPorId(id);

    if (!gradoAcademico) {
        console.error(
            'No se encontró el grado académico seleccionado.'
        );

        return;
    }

    abrirModalEliminarGradoAcademico(gradoAcademico);
}

/*
|--------------------------------------------------------------------------
| Abrir modal de eliminación
|--------------------------------------------------------------------------
*/

function abrirModalEliminarGradoAcademico(gradoAcademico) {
    if (!modalEliminarGradoAcademico) {
        return;
    }

    elementoConFocoAntesDelModalEliminar =
        document.activeElement;

    if (gradoAcademicoEliminarId) {
        gradoAcademicoEliminarId.value =
            String(gradoAcademico.id);
    }

    if (descripcionModalEliminarGradoAcademico) {
        descripcionModalEliminarGradoAcademico.textContent =
            '¿Deseas eliminar permanentemente el grado académico ' +
            `"${gradoAcademico.nombre}"?`;
    }

    limpiarMensajeEliminarGradoAcademico();
    cerrarMenusAcciones();

    modalEliminarGradoAcademico.hidden = false;

    document.body.classList.add(
        'maintenance-modal-open'
    );

    window.setTimeout(() => {
        btnConfirmarEliminarGradoAcademico?.focus();
    }, 0);
}

/*
|--------------------------------------------------------------------------
| Cerrar modal de eliminación
|--------------------------------------------------------------------------
*/

function cerrarModalEliminarGradoAcademico(
    forzarCierre = false
) {
    if (
        btnConfirmarEliminarGradoAcademico?.disabled
        && !forzarCierre
    ) {
        return;
    }

    if (!modalEliminarGradoAcademico) {
        return;
    }

    modalEliminarGradoAcademico.hidden = true;

    document.body.classList.remove(
        'maintenance-modal-open'
    );

    limpiarMensajeEliminarGradoAcademico();

    if (gradoAcademicoEliminarId) {
        gradoAcademicoEliminarId.value = '';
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

function controlarClickModalEliminarGradoAcademico(evento) {
    const cerrarDesdeFondo = evento.target.closest(
        '[data-close-modal="eliminar-gradoAcademico"]'
    );

    if (cerrarDesdeFondo) {
        cerrarModalEliminarGradoAcademico();
    }
}

/*
|--------------------------------------------------------------------------
| Confirmación temporal de eliminación
|--------------------------------------------------------------------------
*/

async function confirmarEliminacionTemporalmente() {
    const id = Number(
        gradoAcademicoEliminarId?.value ?? 0
    );

    const gradoAcademico = obtenerGradoAcademicoPorId(id);

    if (!gradoAcademico) {
        mostrarMensajeEliminarGradoAcademico(
                'No se pudo identificar el grado académico seleccionado.'
        );

        return;
    }

    limpiarMensajeEliminarGradoAcademico();
    cambiarEstadoBotonEliminar(true);

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'grados_academicos.php?action=eliminar';

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                ga_id: id
            })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(
                resultado.msg
                || 'No se pudo eliminar el grado académico.'
            );
        }

        cambiarEstadoBotonEliminar(false);

        cerrarModalEliminarGradoAcademico(true);

        await cargarGradosAcademicos();

    } catch (error) {
        console.error(
            'Error al eliminar el grado académico:',
            error
        );

        mostrarMensajeEliminarGradoAcademico(
            error.message
            || 'No se pudo eliminar el grado académico.'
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
    if (!btnConfirmarEliminarGradoAcademico) {
        return;
    }

    btnConfirmarEliminarGradoAcademico.disabled =
        procesando;

    if (!textoBtnConfirmarEliminarGradoAcademico) {
        return;
    }

    textoBtnConfirmarEliminarGradoAcademico.textContent =
        procesando
            ? 'Eliminando...'
            : 'Eliminar';
}

/*
|--------------------------------------------------------------------------
| Mensajes del modal de eliminación
|--------------------------------------------------------------------------
*/

function mostrarMensajeEliminarGradoAcademico(mensaje) {
    if (!mensajeEliminarGradoAcademico) {
        return;
    }

    mensajeEliminarGradoAcademico.textContent = mensaje;
    mensajeEliminarGradoAcademico.hidden = false;
}

function limpiarMensajeEliminarGradoAcademico() {
    if (!mensajeEliminarGradoAcademico) {
        return;
    }

    mensajeEliminarGradoAcademico.textContent = '';
    mensajeEliminarGradoAcademico.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Buscar grado académico por ID
|--------------------------------------------------------------------------
*/

function obtenerGradoAcademicoPorId(id) {
    return gradosAcademicos.find(
        (gradoAcademico) =>
            Number(gradoAcademico.id) === Number(id)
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
    if (totalGradosAcademicos) {
        totalGradosAcademicos.textContent =
            cantidadFiltrada === 1
                ? 'Se encontró 1 grado académico.'
                : `Se encontraron ${cantidadFiltrada} grados académicos.`;
    }

    if (!resumenGradosAcademicos) {
        return;
    }

    if (cantidadFiltrada === 0) {
        resumenGradosAcademicos.textContent =
            `Mostrando 0 de ${cantidadTotal} registros`;

        return;
    }

    if (registrosPorPaginaGradosAcademicos === 'todos') {
        resumenGradosAcademicos.textContent =
            `Mostrando 1 a ${cantidadFiltrada} `
            + `de ${cantidadFiltrada} registros`;

        return;
    }

    const limite = Number(registrosPorPaginaGradosAcademicos);
    const inicio = (paginaActualGradosAcademicos - 1) * limite + 1;
    const fin = Math.min(
        paginaActualGradosAcademicos * limite,
        cantidadFiltrada
    );

    resumenGradosAcademicos.textContent =
        `Mostrando ${inicio} a ${fin} `
        + `de ${cantidadFiltrada} registros`;
}

/*
|--------------------------------------------------------------------------
| Estados visuales
|--------------------------------------------------------------------------
*/

function mostrarEstadoCarga() {
    if (tablaGradosAcademicosBody) {
        tablaGradosAcademicosBody.innerHTML = `
            <tr>
                <td
                    colspan="5"
                    class="maintenance-table-empty"
                >
                    <i
                        class="fa-solid fa-spinner fa-spin"
                        aria-hidden="true"
                    ></i>

                    <span>Cargando grados académicos...</span>
                </td>
            </tr>
        `;
    }

    if (totalGradosAcademicos) {
        totalGradosAcademicos.textContent =
            'Consultando grados académicos...';
    }

    if (resumenGradosAcademicos) {
        resumenGradosAcademicos.textContent =
            'Cargando registros...';
    }
}

function mostrarEstadoError(mensaje) {
    if (tablaGradosAcademicosBody) {
        tablaGradosAcademicosBody.innerHTML = `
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

    if (totalGradosAcademicos) {
        totalGradosAcademicos.textContent =
                'No se pudieron consultar los grados académicos.';
    }

    if (resumenGradosAcademicos) {
        resumenGradosAcademicos.textContent =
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


