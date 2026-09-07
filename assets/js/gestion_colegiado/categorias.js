'use strict';

/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let categorias = [];

let categoriasFiltradasActuales = [];
let paginaActualCategorias = 1;
let registrosPorPaginaCategorias = 'todos';
/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaCategoriasBody = document.getElementById(
    'tablaCategoriasBody'
);

const totalCategorias = document.getElementById(
    'totalCategorias'
);

const resumenCategorias = document.getElementById(
    'resumenCategorias'
);

const buscarCategoriaInput = document.getElementById(
    'buscarCategoria'
);

const filtrarEstadoCategoriaSelect = document.getElementById(
    'filtrarEstadoCategoria'
);

const btnLimpiarFiltrosCategoria = document.getElementById(
    'btnLimpiarFiltrosCategoria'
);

const registrosPorPaginaCategoriasSelect =
    document.getElementById(
        'registrosPorPaginaCategorias'
    );

const registrosPorPaginaCategoriasInferiorSelect =
    document.getElementById(
        'registrosPorPaginaCategoriasInferior'
    );

const paginacionCategoriasSuperior =
    document.getElementById(
        'paginacionCategoriasSuperior'
    );

const paginacionCategoriasInferior =
    document.getElementById(
        'paginacionCategoriasInferior'
    );

/*
|--------------------------------------------------------------------------
| Elementos del formulario de categoría
|--------------------------------------------------------------------------
*/

const btnNuevaCategoria = document.getElementById(
    'btnNuevaCategoria'
);

const modalCategoria = document.getElementById(
    'modalCategoria'
);

const formCategoria = document.getElementById(
    'formCategoria'
);

const btnCerrarModalCategoria = document.getElementById(
    'btnCerrarModalCategoria'
);

const btnCancelarCategoria = document.getElementById(
    'btnCancelarCategoria'
);

const tituloModalCategoria = document.getElementById(
    'tituloModalCategoria'
);

const descripcionModalCategoria = document.getElementById(
    'descripcionModalCategoria'
);

const modoFormularioCategoria = document.getElementById(
    'modoFormularioCategoria'
);

const categoriaId = document.getElementById(
    'categoriaId'
);

const categoriaNombre = document.getElementById(
    'categoriaNombre'
);

const categoriaAbreviatura = document.getElementById(
    'categoriaAbreviatura'
);

const textoBtnGuardarCategoria = document.getElementById(
    'textoBtnGuardarCategoria'
);

const btnGuardarCategoria = document.getElementById(
    'btnGuardarCategoria'
);

const mensajeFormularioCategoria = document.getElementById(
    'mensajeFormularioCategoria'
);

const errorCategoriaNombre = document.getElementById(
    'errorCategoriaNombre'
);

const errorCategoriaAbreviatura = document.getElementById(
    'errorCategoriaAbreviatura'
);

let elementoConFocoAntesDelModal = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de cambio de estado
|--------------------------------------------------------------------------
*/

const modalEstadoCategoria = document.getElementById(
    'modalEstadoCategoria'
);

const btnCerrarModalEstadoCategoria = document.getElementById(
    'btnCerrarModalEstadoCategoria'
);

const btnCancelarEstadoCategoria = document.getElementById(
    'btnCancelarEstadoCategoria'
);

const btnConfirmarEstadoCategoria = document.getElementById(
    'btnConfirmarEstadoCategoria'
);

const tituloModalEstadoCategoria = document.getElementById(
    'tituloModalEstadoCategoria'
);

const descripcionModalEstadoCategoria = document.getElementById(
    'descripcionModalEstadoCategoria'
);

const ayudaModalEstadoCategoria = document.getElementById(
    'ayudaModalEstadoCategoria'
);

const iconoModalEstadoCategoria = document.getElementById(
    'iconoModalEstadoCategoria'
);

const categoriaEstadoId = document.getElementById(
    'categoriaEstadoId'
);

const categoriaNuevoEstado = document.getElementById(
    'categoriaNuevoEstado'
);

const mensajeEstadoCategoria = document.getElementById(
    'mensajeEstadoCategoria'
);

const textoBtnConfirmarEstadoCategoria =
    document.getElementById(
        'textoBtnConfirmarEstadoCategoria'
    );

let elementoConFocoAntesDelModalEstado = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de eliminación
|--------------------------------------------------------------------------
*/

const modalEliminarCategoria = document.getElementById(
    'modalEliminarCategoria'
);

const btnCerrarModalEliminarCategoria =
    document.getElementById(
        'btnCerrarModalEliminarCategoria'
    );

const btnCancelarEliminarCategoria =
    document.getElementById(
        'btnCancelarEliminarCategoria'
    );

const btnConfirmarEliminarCategoria =
    document.getElementById(
        'btnConfirmarEliminarCategoria'
    );

const descripcionModalEliminarCategoria =
    document.getElementById(
        'descripcionModalEliminarCategoria'
    );

const categoriaEliminarId = document.getElementById(
    'categoriaEliminarId'
);

const mensajeEliminarCategoria =
    document.getElementById(
        'mensajeEliminarCategoria'
    );

const textoBtnConfirmarEliminarCategoria =
    document.getElementById(
        'textoBtnConfirmarEliminarCategoria'
    );

let elementoConFocoAntesDelModalEliminar = null;

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarCategorias();

async function iniciarCategorias() {
    configurarEventos();
    await cargarCategorias();
}

/*
|--------------------------------------------------------------------------
| Configurar eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {

    document.addEventListener(
        'click',
        controlarClickPaginacionCategorias
    );

    buscarCategoriaInput?.addEventListener(
        'input',
        () => {
            paginaActualCategorias = 1;
            aplicarFiltros();
        }
    );

    filtrarEstadoCategoriaSelect?.addEventListener(
        'change',
        () => {
            paginaActualCategorias = 1;
            aplicarFiltros();
        }
    );

    btnLimpiarFiltrosCategoria?.addEventListener(
        'click',
        limpiarFiltrosCategoria
    );

    registrosPorPaginaCategoriasSelect?.addEventListener(
        'change',
        controlarCambioRegistrosPorPagina
    );

    registrosPorPaginaCategoriasInferiorSelect?.addEventListener(
        'change',
        controlarCambioRegistrosPorPagina
    );

    btnNuevaCategoria?.addEventListener(
        'click',
        abrirModalNuevaCategoria
    );

    btnCerrarModalCategoria?.addEventListener(
        'click',
        cerrarModalCategoria
    );

    btnCancelarCategoria?.addEventListener(
        'click',
        cerrarModalCategoria
    );

    modalCategoria?.addEventListener(
        'click',
        controlarClickModal
    );

    categoriaAbreviatura?.addEventListener(
        'input',
        convertirAbreviaturaMayusculas
    );

    categoriaNombre?.addEventListener(
        'input',
        () => {
            categoriaNombre.classList.remove('is-invalid');

            if (errorCategoriaNombre) {
                errorCategoriaNombre.textContent = '';
            }
        }
    );

    categoriaAbreviatura?.addEventListener(
        'input',
        () => {
            categoriaAbreviatura.classList.remove('is-invalid');

            if (errorCategoriaAbreviatura) {
                errorCategoriaAbreviatura.textContent = '';
            }
        }
    );

    formCategoria?.addEventListener(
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

    btnCerrarModalEstadoCategoria?.addEventListener(
        'click',
        cerrarModalEstadoCategoria
    );

    btnCancelarEstadoCategoria?.addEventListener(
        'click',
        cerrarModalEstadoCategoria
    );

    btnConfirmarEstadoCategoria?.addEventListener(
        'click',
        confirmarEstadoCategoriaTemporalmente
    );

    modalEstadoCategoria?.addEventListener(
        'click',
        controlarClickModalEstadoCategoria
    );

    btnCerrarModalEliminarCategoria?.addEventListener(
        'click',
        () => cerrarModalEliminarCategoria()
    );

    btnCancelarEliminarCategoria?.addEventListener(
        'click',
        () => cerrarModalEliminarCategoria()
    );

    btnConfirmarEliminarCategoria?.addEventListener(
        'click',
        confirmarEliminacionTemporalmente
    );

    modalEliminarCategoria?.addEventListener(
        'click',
        controlarClickModalEliminarCategoria
    );
}

/*
|--------------------------------------------------------------------------
| Consultar categorías
|--------------------------------------------------------------------------
*/

async function cargarCategorias() {
    mostrarEstadoCarga();

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'categorias.php?action=listar';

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
                || 'No se pudieron cargar las categorías.'
            );
        }

        categorias = Array.isArray(resultado.data)
            ? resultado.data
            : [];

        aplicarFiltros();
    } catch (error) {
        console.error(
            'Error al cargar las categorías:',
            error
        );

        mostrarEstadoError(
            error.message
            || 'No se pudieron cargar las categorías.'
        );
    }
}

/*
|--------------------------------------------------------------------------
| Aplicar búsqueda y filtro
|--------------------------------------------------------------------------
*/

function aplicarFiltros() {
    cerrarMenusAcciones();

    const textoBusqueda = normalizarTexto(
        buscarCategoriaInput?.value ?? ''
    );

    const estadoSeleccionado = String(
        filtrarEstadoCategoriaSelect?.value ?? ''
    );

    const categoriasFiltradas = categorias.filter(
        (categoria) => {
            const nombre = normalizarTexto(
                categoria.nombre
            );

            const abreviatura = normalizarTexto(
                categoria.abreviatura
            );

            const coincideBusqueda =
                textoBusqueda === ''
                || nombre.includes(textoBusqueda)
                || abreviatura.includes(textoBusqueda);

            const coincideEstado =
                estadoSeleccionado === ''
                || String(categoria.estado)
                === estadoSeleccionado;

            return coincideBusqueda && coincideEstado;
        }
    );

    categoriasFiltradasActuales = categoriasFiltradas;

    const totalPaginas = obtenerTotalPaginasCategorias();

    if (paginaActualCategorias > totalPaginas) {
        paginaActualCategorias = Math.max(totalPaginas, 1);
    }

    renderizarPaginaCategorias();
}

/*
|--------------------------------------------------------------------------
| Limpiar filtros
|--------------------------------------------------------------------------
*/

function limpiarFiltrosCategoria() {
    if (buscarCategoriaInput) {
        buscarCategoriaInput.value = '';
    }

    if (filtrarEstadoCategoriaSelect) {
        filtrarEstadoCategoriaSelect.value = '';
    }

    paginaActualCategorias = 1;

    aplicarFiltros();
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPagina(evento) {
    const valor = String(
        evento?.target?.value
        ?? registrosPorPaginaCategoriasSelect?.value
        ?? 'todos'
    );

    registrosPorPaginaCategorias =
        valor === 'todos'
            ? 'todos'
            : Number(valor);

    if (registrosPorPaginaCategoriasSelect) {
        registrosPorPaginaCategoriasSelect.value = valor;
    }

    if (registrosPorPaginaCategoriasInferiorSelect) {
        registrosPorPaginaCategoriasInferiorSelect.value = valor;
    }

    paginaActualCategorias = 1;

    renderizarPaginaCategorias();
}

function renderizarPaginaCategorias() {
    const totalResultados =
        categoriasFiltradasActuales.length;

    const totalPaginas =
        obtenerTotalPaginasCategorias();

    if (paginaActualCategorias > totalPaginas) {
        paginaActualCategorias = Math.max(
            totalPaginas,
            1
        );
    }

    let registrosPagina =
        categoriasFiltradasActuales;

    if (registrosPorPaginaCategorias !== 'todos') {
        const limite = Number(
            registrosPorPaginaCategorias
        );

        const inicio =
            (paginaActualCategorias - 1) * limite;

        registrosPagina =
            categoriasFiltradasActuales.slice(
                inicio,
                inicio + limite
            );
    }

    renderizarCategorias(registrosPagina);

    actualizarContadoresPaginados(
        totalResultados,
        categorias.length
    );

    renderizarPaginacionCategorias(
        totalPaginas
    );
}

function obtenerTotalPaginasCategorias() {
    if (
        registrosPorPaginaCategorias === 'todos'
    ) {
        return 1;
    }

    const limite = Number(
        registrosPorPaginaCategorias
    );

    if (limite <= 0) {
        return 1;
    }

    return Math.max(
        1,
        Math.ceil(
            categoriasFiltradasActuales.length
            / limite
        )
    );
}

function cambiarPaginaCategorias(pagina) {
    const totalPaginas =
        obtenerTotalPaginasCategorias();

    if (
        pagina < 1
        || pagina > totalPaginas
        || pagina === paginaActualCategorias
    ) {
        return;
    }

    paginaActualCategorias = pagina;

    renderizarPaginaCategorias();

    document
        .querySelector('.maintenance-list-card')
        ?.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
}

function renderizarPaginacionCategorias(
    totalPaginas
) {
    const contenedorSuperior = document.getElementById(
        'paginacionCategoriasSuperior'
    );

    const contenedorInferior = document.getElementById(
        'paginacionCategoriasInferior'
    );

    const html = crearControlesPaginacionCategorias(
        totalPaginas
    );

    [
        contenedorSuperior,
        contenedorInferior
    ].forEach((contenedor) => {
        if (!contenedor) {
            return;
        }

        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionCategorias(
    totalPaginas
) {
    const paginasDisponibles = Math.max(
        Number(totalPaginas) || 1,
        1
    );

    const paginasVisibles = obtenerPaginasVisiblesCategorias(
        paginasDisponibles
    );

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return `
                <span
                    class="maintenance-pagination__ellipsis"
                    aria-hidden="true"
                >
                    ...
                </span>
            `;
        }

        const activa =
            Number(pagina) === paginaActualCategorias;

        return `
            <button
                type="button"
                class="maintenance-pagination__button
                       ${activa ? 'is-active' : ''}"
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
            data-pagination-page="${paginaActualCategorias - 1
        }"
            aria-label="Página anterior"
            title="Página anterior"
            ${paginaActualCategorias <= 1
            ? 'disabled'
            : ''}
        >
            <i
                class="fa-solid fa-chevron-left"
                aria-hidden="true"
            ></i>
        </button>

        ${botones}

        <button
            type="button"
            class="maintenance-pagination__button"
            data-pagination-page="${paginaActualCategorias + 1
        }"
            aria-label="Página siguiente"
            title="Página siguiente"
            ${paginaActualCategorias >= paginasDisponibles
            ? 'disabled'
            : ''}
        >
            <i
                class="fa-solid fa-chevron-right"
                aria-hidden="true"
            ></i>
        </button>
    `;
}

function obtenerPaginasVisiblesCategorias(
    totalPaginas
) {
    if (totalPaginas <= 5) {
        return Array.from(
            { length: totalPaginas },
            (_, indice) => indice + 1
        );
    }

    if (paginaActualCategorias <= 3) {
        return [
            1,
            2,
            3,
            '...',
            totalPaginas
        ];
    }

    if (
        paginaActualCategorias
        >= totalPaginas - 2
    ) {
        return [
            1,
            '...',
            totalPaginas - 2,
            totalPaginas - 1,
            totalPaginas
        ];
    }

    return [
        1,
        '...',
        paginaActualCategorias,
        '...',
        totalPaginas
    ];
}


function renderizarCategorias(registros) {
    if (!tablaCategoriasBody) {
        return;
    }

    if (registros.length === 0) {
        tablaCategoriasBody.innerHTML = `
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
                        No se encontraron categorías.
                    </span>
                </td>
            </tr>
        `;

        return;
    }

    tablaCategoriasBody.innerHTML = registros
        .map(crearFilaCategoria)
        .join('');
}

/*
|--------------------------------------------------------------------------
| Crear fila de categoría
|--------------------------------------------------------------------------
*/

function crearFilaCategoria(categoria) {
    const estaActiva =
        String(categoria.estado) === '1';

    const claseEstado = estaActiva
        ? 'status-badge--active'
        : 'status-badge--inactive';

    const accionEstado = estaActiva
        ? 'Desactivar'
        : 'Activar';

    const iconoEstado = estaActiva
        ? 'fa-solid fa-ban'
        : 'fa-solid fa-check';

    const id = escaparHtml(categoria.id);
    const nombre = escaparHtml(categoria.nombre);
    const abreviatura = escaparHtml(
        categoria.abreviatura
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
                    ${escaparHtml(categoria.estado_texto)}
                </span>
            </td>

                      <td class="column-actions">
                <div class="row-actions row-actions--inline">

                    <button
                        type="button"
                        class="row-actions-button"
                        data-action="editar"
                        data-id="${id}"
                        title="Editar categoría"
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
                        title="Eliminar categoría"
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
function controlarClickPaginacionCategorias(
    evento
) {
    const boton = evento.target.closest(
        '[data-pagination-page]'
    );

    if (!boton || boton.disabled) {
        return;
    }

    const pagina = Number(
        boton.dataset.paginationPage
    );

    cambiarPaginaCategorias(pagina);
}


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
        seleccionarCategoriaParaEditar(id);
        return;
    }

    if (accion === 'cambiar-estado') {
        cerrarMenusAcciones();
        seleccionarCategoriaParaCambiarEstado(id);
        return;
    }
    if (accion === 'eliminar') {
        cerrarMenusAcciones();
        seleccionarCategoriaParaEliminar(id);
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
        modalEliminarCategoria
        && !modalEliminarCategoria.hidden
    ) {
        cerrarModalEliminarCategoria();
        return;
    }

    if (
        modalEstadoCategoria
        && !modalEstadoCategoria.hidden
    ) {
        cerrarModalEstadoCategoria();
        return;
    }

    if (
        modalCategoria
        && !modalCategoria.hidden
    ) {
        cerrarModalCategoria();
        return;
    }

    cerrarMenusAcciones();
}

/*
|--------------------------------------------------------------------------
| Seleccionar categoría para editar
|--------------------------------------------------------------------------
*/

function seleccionarCategoriaParaEditar(id) {
    const categoria = obtenerCategoriaPorId(id);

    if (!categoria) {
        console.error(
            'No se encontró la categoría seleccionada.'
        );

        return;
    }

    abrirModalEditarCategoria(categoria);
}

/*
|--------------------------------------------------------------------------
| Abrir modal para nueva categoría
|--------------------------------------------------------------------------
*/

function abrirModalNuevaCategoria() {
    if (!modalCategoria || !formCategoria) {
        return;
    }

    elementoConFocoAntesDelModal =
        document.activeElement;

    formCategoria.reset();

    limpiarErroresFormularioCategoria();

    if (modoFormularioCategoria) {
        modoFormularioCategoria.value = 'crear';
    }

    if (categoriaId) {
        categoriaId.value = '';
    }

    if (tituloModalCategoria) {
        tituloModalCategoria.textContent =
            'Nueva categoría';
    }

    if (descripcionModalCategoria) {
        descripcionModalCategoria.textContent =
            'Completa los datos de la categoría.';
    }

    if (textoBtnGuardarCategoria) {
        textoBtnGuardarCategoria.textContent =
            'Guardar categoría';
    }

    mostrarModalCategoria();
}

/*
|--------------------------------------------------------------------------
| Abrir modal para editar categoría
|--------------------------------------------------------------------------
*/

function abrirModalEditarCategoria(categoria) {
    if (!modalCategoria || !formCategoria) {
        return;
    }

    elementoConFocoAntesDelModal =
        document.activeElement;

    formCategoria.reset();

    limpiarErroresFormularioCategoria();

    if (modoFormularioCategoria) {
        modoFormularioCategoria.value = 'editar';
    }

    if (categoriaId) {
        categoriaId.value = categoria.id;
    }

    if (categoriaNombre) {
        categoriaNombre.value =
            categoria.nombre ?? '';
    }

    if (categoriaAbreviatura) {
        categoriaAbreviatura.value =
            categoria.abreviatura ?? '';
    }

    if (tituloModalCategoria) {
        tituloModalCategoria.textContent =
            'Editar categoría';
    }

    if (descripcionModalCategoria) {
        descripcionModalCategoria.textContent =
            'Actualiza los datos de la categoría seleccionada.';
    }

    if (textoBtnGuardarCategoria) {
        textoBtnGuardarCategoria.textContent =
            'Guardar cambios';
    }

    mostrarModalCategoria();
}

/*
|--------------------------------------------------------------------------
| Mostrar y cerrar modal
|--------------------------------------------------------------------------
*/

function mostrarModalCategoria() {
    if (!modalCategoria) {
        return;
    }

    cerrarMenusAcciones();

    modalCategoria.hidden = false;

    document.body.classList.add(
        'maintenance-modal-open'
    );

    window.setTimeout(() => {
        categoriaNombre?.focus();
    }, 0);
}

function cerrarModalCategoria() {
    if (!modalCategoria) {
        return;
    }

    modalCategoria.hidden = true;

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
        '[data-close-modal="categoria"]'
    );

    if (cerrarDesdeFondo) {
        cerrarModalCategoria();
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

    limpiarErroresFormularioCategoria();

    const modo = modoFormularioCategoria?.value
        ?? 'crear';

    /*
     * En este paso solo implementamos el registro.
     * La edición se conectará posteriormente.
     */
    if (modo === 'editar') {
        const id = Number(
            categoriaId?.value ?? 0
        );

        if (id <= 0) {
            mostrarMensajeFormularioCategoria(
                'No se pudo identificar la categoría seleccionada.'
            );

            return;
        }
    }

    const nombre = String(
        categoriaNombre?.value ?? ''
    )
        .replace(/\s+/g, ' ')
        .trim();

    const abreviatura = String(
        categoriaAbreviatura?.value ?? ''
    )
        .trim()
        .toUpperCase();

    let formularioValido = true;

    /*
     * Validar nombre.
     */
    if (nombre === '') {
        mostrarErrorCampoCategoria(
            categoriaNombre,
            errorCategoriaNombre,
            'Ingresa el nombre de la categoría.'
        );

        formularioValido = false;
    } else if (nombre.length > 255) {
        mostrarErrorCampoCategoria(
            categoriaNombre,
            errorCategoriaNombre,
            'El nombre admite como máximo 255 caracteres.'
        );

        formularioValido = false;
    }

    /*
     * Validar abreviatura.
     */
    if (abreviatura === '') {
        mostrarErrorCampoCategoria(
            categoriaAbreviatura,
            errorCategoriaAbreviatura,
            'Ingresa la abreviatura.'
        );

        formularioValido = false;
    } else if (!/^[A-Z]{3}$/.test(abreviatura)) {
        mostrarErrorCampoCategoria(
            categoriaAbreviatura,
            errorCategoriaAbreviatura,
            'La abreviatura debe contener exactamente tres letras.'
        );

        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormularioCategoria(
            'Revisa los campos señalados.'
        );

        return;
    }

    if (categoriaNombre) {
        categoriaNombre.value = nombre;
    }

    if (categoriaAbreviatura) {
        categoriaAbreviatura.value = abreviatura;
    }

    if (modo === 'editar') {
        await actualizarCategoria({
            cat_id: Number(categoriaId?.value ?? 0),
            cat_nombre: nombre,
            cat_abreviatura: abreviatura
        });

        return;
    }

    await crearCategoria({
        cat_nombre: nombre,
        cat_abreviatura: abreviatura
    });
}

/*
|--------------------------------------------------------------------------
| Registrar categoría
|--------------------------------------------------------------------------
*/

async function crearCategoria(datosCategoria) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'categorias.php?action=crear';

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify(datosCategoria)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiCategoria(
                resultado.errors ?? {}
            );

            throw new Error(
                resultado.msg
                || 'No se pudo registrar la categoría.'
            );
        }

        cerrarModalCategoria();

        await cargarCategorias();

    } catch (error) {
        console.error(
            'Error al registrar la categoría:',
            error
        );

        mostrarMensajeFormularioCategoria(
            error.message
            || 'No se pudo registrar la categoría.'
        );
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

/*
|--------------------------------------------------------------------------
| Actualizar categoría
|--------------------------------------------------------------------------
*/

async function actualizarCategoria(datosCategoria) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'categorias.php?action=actualizar';

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify(datosCategoria)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiCategoria(
                resultado.errors ?? {}
            );

            throw new Error(
                resultado.msg
                || 'No se pudo actualizar la categoría.'
            );
        }

        cerrarModalCategoria();

        await cargarCategorias();

    } catch (error) {
        console.error(
            'Error al actualizar la categoría:',
            error
        );

        mostrarMensajeFormularioCategoria(
            error.message
            || 'No se pudo actualizar la categoría.'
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

function mostrarErroresApiCategoria(errors) {
    if (errors.cat_nombre) {
        mostrarErrorCampoCategoria(
            categoriaNombre,
            errorCategoriaNombre,
            errors.cat_nombre
        );
    }

    if (errors.cat_abreviatura) {
        mostrarErrorCampoCategoria(
            categoriaAbreviatura,
            errorCategoriaAbreviatura,
            errors.cat_abreviatura
        );
    }
}

/*
|--------------------------------------------------------------------------
| Errores del formulario
|--------------------------------------------------------------------------
*/

function mostrarErrorCampoCategoria(
    input,
    contenedorError,
    mensaje
) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormularioCategoria() {
    categoriaNombre?.classList.remove('is-invalid');
    categoriaAbreviatura?.classList.remove('is-invalid');

    if (errorCategoriaNombre) {
        errorCategoriaNombre.textContent = '';
    }

    if (errorCategoriaAbreviatura) {
        errorCategoriaAbreviatura.textContent = '';
    }

    if (mensajeFormularioCategoria) {
        mensajeFormularioCategoria.textContent = '';
        mensajeFormularioCategoria.hidden = true;
    }
}

function mostrarMensajeFormularioCategoria(mensaje) {
    if (!mensajeFormularioCategoria) {
        return;
    }

    mensajeFormularioCategoria.textContent = mensaje;
    mensajeFormularioCategoria.hidden = false;
}

/*
|--------------------------------------------------------------------------
| Estado del botón Guardar
|--------------------------------------------------------------------------
*/

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarCategoria) {
        return;
    }

    btnGuardarCategoria.disabled = guardando;

    if (!textoBtnGuardarCategoria) {
        return;
    }

    const modo = modoFormularioCategoria?.value
        ?? 'crear';

    textoBtnGuardarCategoria.textContent = guardando
        ? 'Guardando...'
        : (
            modo === 'editar'
                ? 'Guardar cambios'
                : 'Guardar categoría'
        );


}


/*
|--------------------------------------------------------------------------
| Seleccionar categoría para cambiar estado
|--------------------------------------------------------------------------
*/

function seleccionarCategoriaParaCambiarEstado(id) {
    const categoria = obtenerCategoriaPorId(id);

    if (!categoria) {
        console.error(
            'No se encontró la categoría seleccionada.'
        );

        return;
    }

    abrirModalEstadoCategoria(categoria);
}

/*
|------------------*----------------------------------*--------------------
| Abrir modal*de cambio de estado
|-------------*----------------------------------*-------------------------
*/

function abrirModalEstadoCategoria(categoria) {
    if (!modalEstadoCategoria) {
        return;
    }

    elementoConFocoAntesDelModalEstado = document.activeElement;

    const estaActiva =
        String(categoria.estado) === '1';

    const nuevoEstado = estaActiva
        ? '0'
        : '1';

    const accion = estaActiva
        ? 'Desactivar'
        : 'Activar';

    if (categoriaEstadoId) {
        categoriaEstadoId.value =
            String(categoria.id);
    }

    if (categoriaNuevoEstado) {
        categoriaNuevoEstado.value =
            nuevoEstado;
    }

    if (tituloModalEstadoCategoria) {
        tituloModalEstadoCategoria.textContent =
            `${accion} categoría`;
    }

    if (descripcionModalEstadoCategoria) {
        descripcionModalEstadoCategoria.textContent =
            `¿Deseas ${accion.toLowerCase()} la categoría ` +
            `"${categoria.nombre}"?`;
    }

    if (ayudaModalEstadoCategoria) {
        ayudaModalEstadoCategoria.textContent =
            estaActiva
                ? 'La categoría dejará de estar disponible para nuevas asignaciones, pero conservará sus relaciones existentes.'
                : 'La categoría volverá a estar disponible para nuevas asignaciones.';
    }

    if (textoBtnConfirmarEstadoCategoria) {
        textoBtnConfirmarEstadoCategoria.textContent =
            accion;
    }

    configurarAparienciaModalEstado(
        nuevoEstado
    );

    limpiarMensajeEstadoCategoria();

    cerrarMenusAcciones();
    modalEstadoCategoria.hidden = false;

    document.body.classList.add(
        'maintenance-modal-open'
    );

    window.setTimeout(() => {
        btnConfirmarEstadoCategoria?.focus();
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

    iconoModalEstadoCategoria?.classList.remove(
        'maintenance-confirmation-icon--activate',
        'maintenance-confirmation-icon--deactivate'
    );

    iconoModalEstadoCategoria?.classList.add(
        seVaAActivar
            ? 'maintenance-confirmation-icon--activate'
            : 'maintenance-confirmation-icon--deactivate'
    );

    if (iconoModalEstadoCategoria) {
        iconoModalEstadoCategoria.innerHTML = `
            <i
                class="fa-solid ${seVaAActivar
                ? 'fa-circle-check'
                : 'fa-circle-exclamation'
            }"
                aria-hidden="true"
            ></i>
        `;
    }

    btnConfirmarEstadoCategoria?.classList.remove(
        'maintenance-primary-button--activate',
        'maintenance-primary-button--deactivate'
    );

    btnConfirmarEstadoCategoria?.classList.add(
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

function cerrarModalEstadoCategoria() {
    if (!modalEstadoCategoria) {
        return;
    }

    modalEstadoCategoria.hidden = true;

    document.body.classList.remove(
        'maintenance-modal-open'
    );

    limpiarMensajeEstadoCategoria();

    if (categoriaEstadoId) {
        categoriaEstadoId.value = '';
    }

    if (categoriaNuevoEstado) {
        categoriaNuevoEstado.value = '';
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

function controlarClickModalEstadoCategoria(evento) {
    const cerrarDesdeFondo = evento.target.closest(
        '[data-close-modal="estado-categoria"]'
    );

    if (cerrarDesdeFondo) {
        cerrarModalEstadoCategoria();
    }
}

/*
|--------------------------------------------------------------------------
| Confirmación temporal
|--------------------------------------------------------------------------
*/

async function confirmarEstadoCategoriaTemporalmente() {
    const id = Number(
        categoriaEstadoId?.value ?? 0
    );

    const nuevoEstado = String(
        categoriaNuevoEstado?.value ?? ''
    );

    const categoria = obtenerCategoriaPorId(id);

    if (!categoria || !['0', '1'].includes(nuevoEstado)) {
        mostrarMensajeEstadoCategoria(
            'No se pudo identificar la operación seleccionada.'
        );

        return;
    }

    limpiarMensajeEstadoCategoria();
    cambiarEstadoBotonConfirmacion(true);

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'categorias.php?action=cambiar_estado';

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                cat_id: id
            })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(
                resultado.msg
                || 'No se pudo cambiar el estado de la categoría.'
            );
        }

        cerrarModalEstadoCategoria();

        await cargarCategorias();

    } catch (error) {
        console.error(
            'Error al cambiar el estado de la categoría:',
            error
        );

        mostrarMensajeEstadoCategoria(
            error.message
            || 'No se pudo cambiar el estado de la categoría.'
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
    if (!btnConfirmarEstadoCategoria) {
        return;
    }

    btnConfirmarEstadoCategoria.disabled = procesando;

    if (!textoBtnConfirmarEstadoCategoria) {
        return;
    }

    const nuevoEstado = String(
        categoriaNuevoEstado?.value ?? ''
    );

    const textoAccion = nuevoEstado === '1'
        ? 'Activar'
        : 'Desactivar';

    textoBtnConfirmarEstadoCategoria.textContent =
        procesando
            ? 'Procesando...'
            : textoAccion;
}

/*
|--------------------------------------------------------------------------
| Mensaje del modal de estado
|--------------------------------------------------------------------------
*/

function mostrarMensajeEstadoCategoria(mensaje) {
    if (!mensajeEstadoCategoria) {
        return;
    }

    mensajeEstadoCategoria.textContent = mensaje;
    mensajeEstadoCategoria.hidden = false;
}

function limpiarMensajeEstadoCategoria() {
    if (!mensajeEstadoCategoria) {
        return;
    }

    mensajeEstadoCategoria.textContent = '';
    mensajeEstadoCategoria.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Seleccionar categoría para eliminar
|--------------------------------------------------------------------------
*/

function seleccionarCategoriaParaEliminar(id) {
    const categoria = obtenerCategoriaPorId(id);

    if (!categoria) {
        console.error(
            'No se encontró la categoría seleccionada.'
        );

        return;
    }

    abrirModalEliminarCategoria(categoria);
}

/*
|--------------------------------------------------------------------------
| Abrir modal de eliminación
|--------------------------------------------------------------------------
*/

function abrirModalEliminarCategoria(categoria) {
    if (!modalEliminarCategoria) {
        return;
    }

    elementoConFocoAntesDelModalEliminar =
        document.activeElement;

    if (categoriaEliminarId) {
        categoriaEliminarId.value =
            String(categoria.id);
    }

    if (descripcionModalEliminarCategoria) {
        descripcionModalEliminarCategoria.textContent =
            '¿Deseas eliminar permanentemente la categoría ' +
            `"${categoria.nombre}"?`;
    }

    limpiarMensajeEliminarCategoria();
    cerrarMenusAcciones();

    modalEliminarCategoria.hidden = false;

    document.body.classList.add(
        'maintenance-modal-open'
    );

    window.setTimeout(() => {
        btnConfirmarEliminarCategoria?.focus();
    }, 0);
}

/*
|--------------------------------------------------------------------------
| Cerrar modal de eliminación
|--------------------------------------------------------------------------
*/

function cerrarModalEliminarCategoria(
    forzarCierre = false
) {
    if (
        btnConfirmarEliminarCategoria?.disabled
        && !forzarCierre
    ) {
        return;
    }

    if (!modalEliminarCategoria) {
        return;
    }

    modalEliminarCategoria.hidden = true;

    document.body.classList.remove(
        'maintenance-modal-open'
    );

    limpiarMensajeEliminarCategoria();

    if (categoriaEliminarId) {
        categoriaEliminarId.value = '';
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

function controlarClickModalEliminarCategoria(evento) {
    const cerrarDesdeFondo = evento.target.closest(
        '[data-close-modal="eliminar-categoria"]'
    );

    if (cerrarDesdeFondo) {
        cerrarModalEliminarCategoria();
    }
}

/*
|--------------------------------------------------------------------------
| Confirmación temporal de eliminación
|--------------------------------------------------------------------------
*/

async function confirmarEliminacionTemporalmente() {
    const id = Number(
        categoriaEliminarId?.value ?? 0
    );

    const categoria = obtenerCategoriaPorId(id);

    if (!categoria) {
        mostrarMensajeEliminarCategoria(
            'No se pudo identificar la categoría seleccionada.'
        );

        return;
    }

    limpiarMensajeEliminarCategoria();
    cambiarEstadoBotonEliminar(true);

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'categorias.php?action=eliminar';

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                cat_id: id
            })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(
                resultado.msg
                || 'No se pudo eliminar la categoría.'
            );
        }

        cambiarEstadoBotonEliminar(false);

        cerrarModalEliminarCategoria(true);

        await cargarCategorias();

    } catch (error) {
        console.error(
            'Error al eliminar la categoría:',
            error
        );

        mostrarMensajeEliminarCategoria(
            error.message
            || 'No se pudo eliminar la categoría.'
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
    if (!btnConfirmarEliminarCategoria) {
        return;
    }

    btnConfirmarEliminarCategoria.disabled =
        procesando;

    if (!textoBtnConfirmarEliminarCategoria) {
        return;
    }

    textoBtnConfirmarEliminarCategoria.textContent =
        procesando
            ? 'Eliminando...'
            : 'Eliminar';
}

/*
|--------------------------------------------------------------------------
| Mensajes del modal de eliminación
|--------------------------------------------------------------------------
*/

function mostrarMensajeEliminarCategoria(mensaje) {
    if (!mensajeEliminarCategoria) {
        return;
    }

    mensajeEliminarCategoria.textContent = mensaje;
    mensajeEliminarCategoria.hidden = false;
}

function limpiarMensajeEliminarCategoria() {
    if (!mensajeEliminarCategoria) {
        return;
    }

    mensajeEliminarCategoria.textContent = '';
    mensajeEliminarCategoria.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Buscar categoría por ID
|--------------------------------------------------------------------------
*/

function obtenerCategoriaPorId(id) {
    return categorias.find(
        (categoria) =>
            Number(categoria.id) === Number(id)
    ) ?? null;
}

/*
|--------------------------------------------------------------------------
| Actualizar contadores
|--------------------------------------------------------------------------
*/

function actualizarContadoresPaginados(
    cantidadFiltrada,
    cantidadTotal
) {
    if (totalCategorias) {
        totalCategorias.textContent =
            cantidadFiltrada === 1
                ? 'Se encontró 1 categoría.'
                : `Se encontraron ${cantidadFiltrada} categorías.`;
    }

    if (!resumenCategorias) {
        return;
    }

    if (cantidadFiltrada === 0) {
        resumenCategorias.textContent =
            `Mostrando 0 de ${cantidadTotal} registros`;

        return;
    }

    if (registrosPorPaginaCategorias === 'todos') {
        resumenCategorias.textContent =
            `Mostrando 1 a ${cantidadFiltrada} `
            + `de ${cantidadFiltrada} registros`;

        return;
    }

    const limite = Number(
        registrosPorPaginaCategorias
    );

    const inicio =
        (paginaActualCategorias - 1) * limite + 1;

    const fin = Math.min(
        paginaActualCategorias * limite,
        cantidadFiltrada
    );

    resumenCategorias.textContent =
        `Mostrando ${inicio} a ${fin} `
        + `de ${cantidadFiltrada} registros`;
}



function actualizarContadores(
    cantidadMostrada,
    cantidadTotal
) {
    if (totalCategorias) {
        totalCategorias.textContent =
            cantidadTotal === 1
                ? 'Se encontró 1 categoría.'
                : `Se encontraron ${cantidadTotal} categorías.`;
    }

    if (!resumenCategorias) {
        return;
    }

    if (cantidadMostrada === 0) {
        resumenCategorias.textContent =
            `Mostrando 0 de ${cantidadTotal} registros`;

        return;
    }

    resumenCategorias.textContent =
        `Mostrando 1 a ${cantidadMostrada} ` +
        `de ${cantidadTotal} registros`;
}

/*
|--------------------------------------------------------------------------
| Estados visuales
|--------------------------------------------------------------------------
*/

function mostrarEstadoCarga() {
    if (tablaCategoriasBody) {
        tablaCategoriasBody.innerHTML = `
            <tr>
                <td
                    colspan="5"
                    class="maintenance-table-empty"
                >
                    <i
                        class="fa-solid fa-spinner fa-spin"
                        aria-hidden="true"
                    ></i>

                    <span>Cargando categorías...</span>
                </td>
            </tr>
        `;
    }

    if (totalCategorias) {
        totalCategorias.textContent =
            'Consultando categorías...';
    }

    if (resumenCategorias) {
        resumenCategorias.textContent =
            'Cargando registros...';
    }
}

function mostrarEstadoError(mensaje) {
    if (tablaCategoriasBody) {
        tablaCategoriasBody.innerHTML = `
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

    if (totalCategorias) {
        totalCategorias.textContent =
            'No se pudieron consultar las categorías.';
    }

    if (resumenCategorias) {
        resumenCategorias.textContent =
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