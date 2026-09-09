'use strict';

/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let nacionalidades = [];

let nacionalidadesFiltradasActuales = [];
let paginaActualNacionalidades = 1;
let registrosPorPaginaNacionalidades = 'todos';

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaNacionalidadesBody = document.getElementById(
    'tablaNacionalidadesBody'
);

const totalNacionalidades = document.getElementById(
    'totalNacionalidades'
);

const resumenNacionalidades = document.getElementById(
    'resumenNacionalidades'
);

const buscarNacionalidadInput = document.getElementById(
    'buscarNacionalidad'
);

const filtrarEstadoNacionalidadSelect = document.getElementById(
    'filtrarEstadoNacionalidad'
);

const btnLimpiarFiltrosNacionalidad = document.getElementById(
    'btnLimpiarFiltrosNacionalidad'
);

const registrosPorPaginaNacionalidadesSelect =
    document.getElementById(
        'registrosPorPaginaNacionalidades'
    );

const registrosPorPaginaNacionalidadesInferiorSelect =
    document.getElementById(
        'registrosPorPaginaNacionalidadesInferior'
    );

/*
|--------------------------------------------------------------------------
| Elementos del formulario de nacionalidad
|--------------------------------------------------------------------------
*/

const btnNuevaNacionalidad = document.getElementById(
    'btnNuevaNacionalidad'
);

const modalNacionalidad = document.getElementById(
    'modalNacionalidad'
);

const formNacionalidad = document.getElementById(
    'formNacionalidad'
);

const btnCerrarModalNacionalidad = document.getElementById(
    'btnCerrarModalNacionalidad'
);

const btnCancelarNacionalidad = document.getElementById(
    'btnCancelarNacionalidad'
);

const tituloModalNacionalidad = document.getElementById(
    'tituloModalNacionalidad'
);

const descripcionModalNacionalidad = document.getElementById(
    'descripcionModalNacionalidad'
);

const modoFormularioNacionalidad = document.getElementById(
    'modoFormularioNacionalidad'
);

const nacionalidadNombreOriginal = document.getElementById(
    'nacionalidadNombreOriginal'
);

const nacionalidadId = document.getElementById(
    'nacionalidadId'
);

const nacionalidadNombre = document.getElementById(
    'nacionalidadNombre'
);

const nacionalidadAbrev3 = document.getElementById(
    'nacionalidadAbrev3'
);

const nacionalidadAbrev2 = document.getElementById(
    'nacionalidadAbrev2'
);

const textoBtnGuardarNacionalidad = document.getElementById(
    'textoBtnGuardarNacionalidad'
);

const btnGuardarNacionalidad = document.getElementById(
    'btnGuardarNacionalidad'
);

const mensajeFormularioNacionalidad = document.getElementById(
    'mensajeFormularioNacionalidad'
);

const errorNacionalidadId = document.getElementById(
    'errorNacionalidadId'
);

const errorNacionalidadNombre = document.getElementById(
    'errorNacionalidadNombre'
);

const errorNacionalidadAbrev3 = document.getElementById(
    'errorNacionalidadAbrev3'
);

const errorNacionalidadAbrev2 = document.getElementById(
    'errorNacionalidadAbrev2'
);

let elementoConFocoAntesDelModal = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de cambio de estado
|--------------------------------------------------------------------------
*/

const modalEstadoNacionalidad = document.getElementById(
    'modalEstadoNacionalidad'
);

const btnCerrarModalEstadoNacionalidad = document.getElementById(
    'btnCerrarModalEstadoNacionalidad'
);

const btnCancelarEstadoNacionalidad = document.getElementById(
    'btnCancelarEstadoNacionalidad'
);

const btnConfirmarEstadoNacionalidad = document.getElementById(
    'btnConfirmarEstadoNacionalidad'
);

const tituloModalEstadoNacionalidad = document.getElementById(
    'tituloModalEstadoNacionalidad'
);

const descripcionModalEstadoNacionalidad = document.getElementById(
    'descripcionModalEstadoNacionalidad'
);

const ayudaModalEstadoNacionalidad = document.getElementById(
    'ayudaModalEstadoNacionalidad'
);

const iconoModalEstadoNacionalidad = document.getElementById(
    'iconoModalEstadoNacionalidad'
);

const nacionalidadEstadoNombre = document.getElementById(
    'nacionalidadEstadoNombre'
);

const mensajeEstadoNacionalidad = document.getElementById(
    'mensajeEstadoNacionalidad'
);

const textoBtnConfirmarEstadoNacionalidad =
    document.getElementById(
        'textoBtnConfirmarEstadoNacionalidad'
    );

let elementoConFocoAntesDelModalEstado = null;

/*
|--------------------------------------------------------------------------
| Elementos del modal de eliminación
|--------------------------------------------------------------------------
*/

const modalEliminarNacionalidad = document.getElementById(
    'modalEliminarNacionalidad'
);

const btnCerrarModalEliminarNacionalidad =
    document.getElementById(
        'btnCerrarModalEliminarNacionalidad'
    );

const btnCancelarEliminarNacionalidad =
    document.getElementById(
        'btnCancelarEliminarNacionalidad'
    );

const btnConfirmarEliminarNacionalidad =
    document.getElementById(
        'btnConfirmarEliminarNacionalidad'
    );

const descripcionModalEliminarNacionalidad =
    document.getElementById(
        'descripcionModalEliminarNacionalidad'
    );

const nacionalidadEliminarNombre = document.getElementById(
    'nacionalidadEliminarNombre'
);

const mensajeEliminarNacionalidad =
    document.getElementById(
        'mensajeEliminarNacionalidad'
    );

const textoBtnConfirmarEliminarNacionalidad =
    document.getElementById(
        'textoBtnConfirmarEliminarNacionalidad'
    );

let elementoConFocoAntesDelModalEliminar = null;

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarNacionalidades();

async function iniciarNacionalidades() {
    configurarEventos();
    await cargarNacionalidades();
}

/*
|--------------------------------------------------------------------------
| Configurar eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {

    document.addEventListener(
        'click',
        controlarClickPaginacionNacionalidades
    );

    buscarNacionalidadInput?.addEventListener(
        'input',
        () => {
            paginaActualNacionalidades = 1;
            aplicarFiltros();
        }
    );

    filtrarEstadoNacionalidadSelect?.addEventListener(
        'change',
        () => {
            paginaActualNacionalidades = 1;
            aplicarFiltros();
        }
    );

    btnLimpiarFiltrosNacionalidad?.addEventListener(
        'click',
        limpiarFiltrosNacionalidad
    );

    registrosPorPaginaNacionalidadesSelect?.addEventListener(
        'change',
        controlarCambioRegistrosPorPagina
    );

    registrosPorPaginaNacionalidadesInferiorSelect?.addEventListener(
        'change',
        controlarCambioRegistrosPorPagina
    );

    btnNuevaNacionalidad?.addEventListener(
        'click',
        abrirModalNuevaNacionalidad
    );

    btnCerrarModalNacionalidad?.addEventListener(
        'click',
        cerrarModalNacionalidad
    );

    btnCancelarNacionalidad?.addEventListener(
        'click',
        cerrarModalNacionalidad
    );

    modalNacionalidad?.addEventListener(
        'click',
        controlarClickModal
    );

    nacionalidadId?.addEventListener(
        'input',
        convertirCodigoNumerico
    );

    nacionalidadAbrev3?.addEventListener(
        'input',
        () => convertirAbreviaturaMayusculas(nacionalidadAbrev3, 3)
    );

    nacionalidadAbrev2?.addEventListener(
        'input',
        () => convertirAbreviaturaMayusculas(nacionalidadAbrev2, 2)
    );

    [
        [nacionalidadId, errorNacionalidadId],
        [nacionalidadNombre, errorNacionalidadNombre],
        [nacionalidadAbrev3, errorNacionalidadAbrev3],
        [nacionalidadAbrev2, errorNacionalidadAbrev2]
    ].forEach(([campo, contenedorError]) => {
        campo?.addEventListener('input', () => {
            campo.classList.remove('is-invalid');

            if (contenedorError) {
                contenedorError.textContent = '';
            }
        });
    });

    formNacionalidad?.addEventListener(
        'submit',
        controlarEnvioFormulario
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

    btnCerrarModalEstadoNacionalidad?.addEventListener(
        'click',
        cerrarModalEstadoNacionalidad
    );

    btnCancelarEstadoNacionalidad?.addEventListener(
        'click',
        cerrarModalEstadoNacionalidad
    );

    btnConfirmarEstadoNacionalidad?.addEventListener(
        'click',
        confirmarEstadoNacionalidad
    );

    modalEstadoNacionalidad?.addEventListener(
        'click',
        controlarClickModalEstadoNacionalidad
    );

    btnCerrarModalEliminarNacionalidad?.addEventListener(
        'click',
        () => cerrarModalEliminarNacionalidad()
    );

    btnCancelarEliminarNacionalidad?.addEventListener(
        'click',
        () => cerrarModalEliminarNacionalidad()
    );

    btnConfirmarEliminarNacionalidad?.addEventListener(
        'click',
        confirmarEliminacion
    );

    modalEliminarNacionalidad?.addEventListener(
        'click',
        controlarClickModalEliminarNacionalidad
    );
}

/*
|--------------------------------------------------------------------------
| Consultar nacionalidades
|--------------------------------------------------------------------------
*/

async function cargarNacionalidades() {
    mostrarEstadoCarga();

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'nacionalidades.php?action=listar';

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
                || 'No se pudieron cargar las nacionalidades.'
            );
        }

        nacionalidades = Array.isArray(resultado.data)
            ? resultado.data
            : [];

        aplicarFiltros();
    } catch (error) {
        console.error(
            'Error al cargar las nacionalidades:',
            error
        );

        mostrarEstadoError(
            error.message
            || 'No se pudieron cargar las nacionalidades.'
        );
    }
}

/*
|--------------------------------------------------------------------------
| Aplicar búsqueda y filtro
|--------------------------------------------------------------------------
*/

function limpiarFiltrosNacionalidad() {
    if (buscarNacionalidadInput) buscarNacionalidadInput.value = '';
    if (filtrarEstadoNacionalidadSelect) filtrarEstadoNacionalidadSelect.value = '';

    paginaActualNacionalidades = 1;
    aplicarFiltros();
}

function aplicarFiltros() {
    cerrarMenusAcciones();

    const textoBusqueda = normalizarTexto(
        buscarNacionalidadInput?.value ?? ''
    );

    const estadoSeleccionado = String(
        filtrarEstadoNacionalidadSelect?.value ?? ''
    );

    const nacionalidadesFiltradas = nacionalidades.filter(
        (nacionalidad) => {
            const nombre = normalizarTexto(
                nacionalidad.nombre
            );

            const codigo = normalizarTexto(
                nacionalidad.codigo
            );

            const abrev3 = normalizarTexto(
                nacionalidad.abrev_3
            );

            const abrev2 = normalizarTexto(
                nacionalidad.abrev_2
            );

            const coincideBusqueda =
                textoBusqueda === ''
                || nombre.includes(textoBusqueda)
                || codigo.includes(textoBusqueda)
                || abrev3.includes(textoBusqueda)
                || abrev2.includes(textoBusqueda);

            const coincideEstado =
                estadoSeleccionado === ''
                || String(nacionalidad.estado)
                === estadoSeleccionado;

            return coincideBusqueda && coincideEstado;
        }
    );

    nacionalidadesFiltradasActuales = nacionalidadesFiltradas;

    const totalPaginas = obtenerTotalPaginasNacionalidades();

    if (paginaActualNacionalidades > totalPaginas) {
        paginaActualNacionalidades = Math.max(totalPaginas, 1);
    }

    renderizarPaginaNacionalidades();
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPagina(evento) {
    const valor = String(
        evento?.target?.value
        ?? registrosPorPaginaNacionalidadesSelect?.value
        ?? 'todos'
    );

    registrosPorPaginaNacionalidades =
        valor === 'todos'
            ? 'todos'
            : Number(valor);

    if (registrosPorPaginaNacionalidadesSelect) {
        registrosPorPaginaNacionalidadesSelect.value = valor;
    }

    if (registrosPorPaginaNacionalidadesInferiorSelect) {
        registrosPorPaginaNacionalidadesInferiorSelect.value = valor;
    }

    paginaActualNacionalidades = 1;

    renderizarPaginaNacionalidades();
}

function renderizarPaginaNacionalidades() {
    const totalResultados =
        nacionalidadesFiltradasActuales.length;

    const totalPaginas =
        obtenerTotalPaginasNacionalidades();

    if (paginaActualNacionalidades > totalPaginas) {
        paginaActualNacionalidades = Math.max(
            totalPaginas,
            1
        );
    }

    let registrosPagina =
        nacionalidadesFiltradasActuales;

    if (registrosPorPaginaNacionalidades !== 'todos') {
        const limite = Number(
            registrosPorPaginaNacionalidades
        );

        const inicio =
            (paginaActualNacionalidades - 1) * limite;

        registrosPagina =
            nacionalidadesFiltradasActuales.slice(
                inicio,
                inicio + limite
            );
    }

    renderizarNacionalidades(registrosPagina);

    actualizarContadoresPaginados(
        totalResultados,
        nacionalidades.length
    );

    renderizarPaginacionNacionalidades(
        totalPaginas
    );
}

function obtenerTotalPaginasNacionalidades() {
    if (
        registrosPorPaginaNacionalidades === 'todos'
    ) {
        return 1;
    }

    const limite = Number(
        registrosPorPaginaNacionalidades
    );

    if (limite <= 0) {
        return 1;
    }

    return Math.max(
        1,
        Math.ceil(
            nacionalidadesFiltradasActuales.length
            / limite
        )
    );
}

function cambiarPaginaNacionalidades(pagina) {
    const totalPaginas =
        obtenerTotalPaginasNacionalidades();

    if (
        pagina < 1
        || pagina > totalPaginas
        || pagina === paginaActualNacionalidades
    ) {
        return;
    }

    paginaActualNacionalidades = pagina;

    renderizarPaginaNacionalidades();

    document
        .querySelector('.maintenance-list-card')
        ?.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
}

function renderizarPaginacionNacionalidades(
    totalPaginas
) {
    const contenedorSuperior = document.getElementById(
        'paginacionNacionalidadesSuperior'
    );

    const contenedorInferior = document.getElementById(
        'paginacionNacionalidadesInferior'
    );

    const html = crearControlesPaginacionNacionalidades(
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

function crearControlesPaginacionNacionalidades(
    totalPaginas
) {
    const paginasDisponibles = Math.max(
        Number(totalPaginas) || 1,
        1
    );

    const paginasVisibles = obtenerPaginasVisiblesNacionalidades(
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
            Number(pagina) === paginaActualNacionalidades;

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
            data-pagination-page="${paginaActualNacionalidades - 1
        }"
            aria-label="Página anterior"
            title="Página anterior"
            ${paginaActualNacionalidades <= 1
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
            data-pagination-page="${paginaActualNacionalidades + 1
        }"
            aria-label="Página siguiente"
            title="Página siguiente"
            ${paginaActualNacionalidades >= paginasDisponibles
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

function obtenerPaginasVisiblesNacionalidades(
    totalPaginas
) {
    if (totalPaginas <= 5) {
        return Array.from(
            { length: totalPaginas },
            (_, indice) => indice + 1
        );
    }

    if (paginaActualNacionalidades <= 3) {
        return [
            1,
            2,
            3,
            '...',
            totalPaginas
        ];
    }

    if (
        paginaActualNacionalidades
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
        paginaActualNacionalidades,
        '...',
        totalPaginas
    ];
}

function renderizarNacionalidades(registros) {
    if (!tablaNacionalidadesBody) {
        return;
    }

    if (registros.length === 0) {
        tablaNacionalidadesBody.innerHTML = `
            <tr>
                <td
                    colspan="6"
                    class="maintenance-table-empty"
                >
                    <i
                        class="fa-regular fa-folder-open"
                        aria-hidden="true"
                    ></i>

                    <span>
                        No se encontraron nacionalidades.
                    </span>
                </td>
            </tr>
        `;

        return;
    }

    tablaNacionalidadesBody.innerHTML = registros
        .map(crearFilaNacionalidad)
        .join('');
}

/*
|--------------------------------------------------------------------------
| Crear fila de nacionalidad
|--------------------------------------------------------------------------
*/

function crearFilaNacionalidad(nacionalidad) {
    const estaActiva =
        String(nacionalidad.estado) === '1';

    const claseEstado = estaActiva
        ? 'status-badge--active'
        : 'status-badge--inactive';

    const accionEstado = estaActiva
        ? 'Desactivar'
        : 'Activar';

    const iconoEstado = estaActiva
        ? 'fa-solid fa-ban'
        : 'fa-solid fa-check';

    /*
     * nac_nombre es la clave primaria real: se usa como identificador
     * en los atributos data-id de las acciones de la fila.
     */
    const nombre = escaparHtml(nacionalidad.nombre);
    const codigo = escaparHtml(nacionalidad.codigo);
    const abrev3 = escaparHtml(nacionalidad.abrev_3);
    const abrev2 = escaparHtml(nacionalidad.abrev_2);

    return `
        <tr>
            <td>
                ${codigo || '&mdash;'}
            </td>

            <td class="category-name">
                ${nombre}
            </td>

            <td>
                ${abrev3 || '&mdash;'}
            </td>

            <td>
                ${abrev2 || '&mdash;'}
            </td>

            <td>
                <span
                    class="status-badge ${claseEstado}"
                >
                    ${escaparHtml(nacionalidad.estado_texto)}
                </span>
            </td>

            <td class="column-actions">
                <div class="row-actions row-actions--inline">

                    <button
                        type="button"
                        class="row-actions-button"
                        data-action="editar"
                        data-id="${nombre}"
                        title="Editar nacionalidad"
                        aria-label="Editar ${nombre}"
                    >
                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                    </button>

                    <button
                        type="button"
                        class="row-actions-button ${estaActiva ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}"
                        data-action="cambiar-estado"
                        data-id="${nombre}"
                        title="${accionEstado}"
                        aria-label="${accionEstado} ${nombre}"
                    >
                        <i class="${iconoEstado}" aria-hidden="true"></i>
                    </button>

                    <button
                        type="button"
                        class="row-actions-button row-actions-button--danger"
                        data-action="eliminar"
                        data-id="${nombre}"
                        title="Eliminar nacionalidad"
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

function controlarClickPaginacionNacionalidades(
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

    cambiarPaginaNacionalidades(pagina);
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
    const nombre = elementoAccion.dataset.id;

    if (accion === 'abrir-menu') {
        evento.stopPropagation();

        alternarMenuAcciones(
            nombre,
            elementoAccion
        );

        return;
    }

    if (accion === 'editar') {
        cerrarMenusAcciones();
        seleccionarNacionalidadParaEditar(nombre);
        return;
    }

    if (accion === 'cambiar-estado') {
        cerrarMenusAcciones();
        seleccionarNacionalidadParaCambiarEstado(nombre);
        return;
    }

    if (accion === 'eliminar') {
        cerrarMenusAcciones();
        seleccionarNacionalidadParaEliminar(nombre);
    }
}

/*
|--------------------------------------------------------------------------
| Menú de acciones
|--------------------------------------------------------------------------
*/

function alternarMenuAcciones(nombre, boton) {
    const menu = document.querySelector(
        `[data-menu-id="${nombre}"]`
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
        modalEliminarNacionalidad
        && !modalEliminarNacionalidad.hidden
    ) {
        cerrarModalEliminarNacionalidad();
        return;
    }

    if (
        modalEstadoNacionalidad
        && !modalEstadoNacionalidad.hidden
    ) {
        cerrarModalEstadoNacionalidad();
        return;
    }

    if (
        modalNacionalidad
        && !modalNacionalidad.hidden
    ) {
        cerrarModalNacionalidad();
        return;
    }

    cerrarMenusAcciones();
}

/*
|--------------------------------------------------------------------------
| Seleccionar nacionalidad para editar
|--------------------------------------------------------------------------
*/

function seleccionarNacionalidadParaEditar(nombre) {
    const nacionalidad = obtenerNacionalidadPorNombre(nombre);

    if (!nacionalidad) {
        console.error(
            'No se encontró la nacionalidad seleccionada.'
        );

        return;
    }

    abrirModalEditarNacionalidad(nacionalidad);
}

/*
|--------------------------------------------------------------------------
| Abrir modal para nueva nacionalidad
|--------------------------------------------------------------------------
*/

function abrirModalNuevaNacionalidad() {
    if (!modalNacionalidad || !formNacionalidad) {
        return;
    }

    elementoConFocoAntesDelModal =
        document.activeElement;

    formNacionalidad.reset();

    limpiarErroresFormularioNacionalidad();

    if (modoFormularioNacionalidad) {
        modoFormularioNacionalidad.value = 'crear';
    }

    if (nacionalidadNombreOriginal) {
        nacionalidadNombreOriginal.value = '';
    }

    if (tituloModalNacionalidad) {
        tituloModalNacionalidad.textContent =
            'Nueva nacionalidad';
    }

    if (descripcionModalNacionalidad) {
        descripcionModalNacionalidad.textContent =
            'Completa los datos de la nacionalidad.';
    }

    if (textoBtnGuardarNacionalidad) {
        textoBtnGuardarNacionalidad.textContent =
            'Guardar nacionalidad';
    }

    mostrarModalNacionalidad();
}

/*
|--------------------------------------------------------------------------
| Abrir modal para editar nacionalidad
|--------------------------------------------------------------------------
*/

function abrirModalEditarNacionalidad(nacionalidad) {
    if (!modalNacionalidad || !formNacionalidad) {
        return;
    }

    elementoConFocoAntesDelModal =
        document.activeElement;

    formNacionalidad.reset();

    limpiarErroresFormularioNacionalidad();

    if (modoFormularioNacionalidad) {
        modoFormularioNacionalidad.value = 'editar';
    }

    if (nacionalidadNombreOriginal) {
        nacionalidadNombreOriginal.value =
            nacionalidad.nombre ?? '';
    }

    if (nacionalidadId) {
        nacionalidadId.value =
            nacionalidad.codigo ?? '';
    }

    if (nacionalidadNombre) {
        nacionalidadNombre.value =
            nacionalidad.nombre ?? '';
    }

    if (nacionalidadAbrev3) {
        nacionalidadAbrev3.value =
            nacionalidad.abrev_3 ?? '';
    }

    if (nacionalidadAbrev2) {
        nacionalidadAbrev2.value =
            nacionalidad.abrev_2 ?? '';
    }

    if (tituloModalNacionalidad) {
        tituloModalNacionalidad.textContent =
            'Editar nacionalidad';
    }

    if (descripcionModalNacionalidad) {
        descripcionModalNacionalidad.textContent =
            'Actualiza los datos de la nacionalidad seleccionada.';
    }

    if (textoBtnGuardarNacionalidad) {
        textoBtnGuardarNacionalidad.textContent =
            'Guardar cambios';
    }

    mostrarModalNacionalidad();
}

/*
|--------------------------------------------------------------------------
| Mostrar y cerrar modal
|--------------------------------------------------------------------------
*/

function mostrarModalNacionalidad() {
    if (!modalNacionalidad) {
        return;
    }

    cerrarMenusAcciones();

    modalNacionalidad.hidden = false;

    document.body.classList.add(
        'maintenance-modal-open'
    );

    window.setTimeout(() => {
        nacionalidadId?.focus();
    }, 0);
}

function cerrarModalNacionalidad() {
    if (!modalNacionalidad) {
        return;
    }

    modalNacionalidad.hidden = true;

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
        '[data-close-modal="nacionalidad"]'
    );

    if (cerrarDesdeFondo) {
        cerrarModalNacionalidad();
    }
}

function convertirCodigoNumerico(evento) {
    evento.target.value = String(
        evento.target.value ?? ''
    )
        .replace(/\D/g, '')
        .slice(0, 3);
}

function convertirAbreviaturaMayusculas(campo, longitud) {
    campo.value = String(
        campo.value ?? ''
    )
        .replace(/[^a-zA-Z]/g, '')
        .toUpperCase()
        .slice(0, longitud);
}

/*
|--------------------------------------------------------------------------
| Envío del formulario
|--------------------------------------------------------------------------
*/

async function controlarEnvioFormulario(evento) {
    evento.preventDefault();

    limpiarErroresFormularioNacionalidad();

    const modo = modoFormularioNacionalidad?.value
        ?? 'crear';

    const codigo = String(
        nacionalidadId?.value ?? ''
    ).trim();

    const nombre = String(
        nacionalidadNombre?.value ?? ''
    )
        .replace(/\s+/g, ' ')
        .trim();

    const abrev3 = String(
        nacionalidadAbrev3?.value ?? ''
    )
        .trim()
        .toUpperCase();

    const abrev2 = String(
        nacionalidadAbrev2?.value ?? ''
    )
        .trim()
        .toUpperCase();

    let formularioValido = true;

    if (codigo === '') {
        mostrarErrorCampoNacionalidad(
            nacionalidadId,
            errorNacionalidadId,
            'Ingresa el código de la nacionalidad.'
        );

        formularioValido = false;
    } else if (!/^\d{1,3}$/.test(codigo)) {
        mostrarErrorCampoNacionalidad(
            nacionalidadId,
            errorNacionalidadId,
            'El código admite como máximo tres dígitos numéricos.'
        );

        formularioValido = false;
    }

    if (nombre === '') {
        mostrarErrorCampoNacionalidad(
            nacionalidadNombre,
            errorNacionalidadNombre,
            'Ingresa el nombre de la nacionalidad.'
        );

        formularioValido = false;
    } else if (nombre.length > 255) {
        mostrarErrorCampoNacionalidad(
            nacionalidadNombre,
            errorNacionalidadNombre,
            'El nombre admite como máximo 255 caracteres.'
        );

        formularioValido = false;
    }

    if (abrev3 !== '' && !/^[A-Z]{3}$/.test(abrev3)) {
        mostrarErrorCampoNacionalidad(
            nacionalidadAbrev3,
            errorNacionalidadAbrev3,
            'La abreviatura de 3 dígitos debe contener exactamente tres letras.'
        );

        formularioValido = false;
    }

    if (abrev2 !== '' && !/^[A-Z]{2}$/.test(abrev2)) {
        mostrarErrorCampoNacionalidad(
            nacionalidadAbrev2,
            errorNacionalidadAbrev2,
            'La abreviatura de 2 dígitos debe contener exactamente dos letras.'
        );

        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormularioNacionalidad(
            'Revisa los campos señalados.'
        );

        return;
    }

    const codigoNormalizado = codigo.padStart(3, '0');

    if (nacionalidadId) {
        nacionalidadId.value = codigoNormalizado;
    }

    if (nacionalidadNombre) {
        nacionalidadNombre.value = nombre;
    }

    if (nacionalidadAbrev3) {
        nacionalidadAbrev3.value = abrev3;
    }

    if (nacionalidadAbrev2) {
        nacionalidadAbrev2.value = abrev2;
    }

    const datosNacionalidad = {
        nac_id: codigoNormalizado,
        nac_nombre: nombre,
        nac_abrev_3_dig: abrev3,
        nac_abrev_2_dig: abrev2
    };

    if (modo === 'editar') {
        const nombreOriginal = String(
            nacionalidadNombreOriginal?.value ?? ''
        );

        if (nombreOriginal === '') {
            mostrarMensajeFormularioNacionalidad(
                'No se pudo identificar la nacionalidad seleccionada.'
            );

            return;
        }

        datosNacionalidad.nac_nombre_original = nombreOriginal;

        await actualizarNacionalidad(datosNacionalidad);
        return;
    }

    await crearNacionalidad(datosNacionalidad);
}

/*
|--------------------------------------------------------------------------
| Registrar nacionalidad
|--------------------------------------------------------------------------
*/

async function crearNacionalidad(datosNacionalidad) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'nacionalidades.php?action=crear';

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify(datosNacionalidad)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiNacionalidad(
                resultado.errors ?? {}
            );

            throw new Error(
                resultado.msg
                || 'No se pudo registrar la nacionalidad.'
            );
        }

        cerrarModalNacionalidad();

        await cargarNacionalidades();

    } catch (error) {
        console.error(
            'Error al registrar la nacionalidad:',
            error
        );

        mostrarMensajeFormularioNacionalidad(
            error.message
            || 'No se pudo registrar la nacionalidad.'
        );
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

/*
|--------------------------------------------------------------------------
| Actualizar nacionalidad
|--------------------------------------------------------------------------
*/

async function actualizarNacionalidad(datosNacionalidad) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'nacionalidades.php?action=actualizar';

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify(datosNacionalidad)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiNacionalidad(
                resultado.errors ?? {}
            );

            throw new Error(
                resultado.msg
                || 'No se pudo actualizar la nacionalidad.'
            );
        }

        cerrarModalNacionalidad();

        await cargarNacionalidades();

    } catch (error) {
        console.error(
            'Error al actualizar la nacionalidad:',
            error
        );

        mostrarMensajeFormularioNacionalidad(
            error.message
            || 'No se pudo actualizar la nacionalidad.'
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

function mostrarErroresApiNacionalidad(errors) {
    if (errors.nac_id) {
        mostrarErrorCampoNacionalidad(
            nacionalidadId,
            errorNacionalidadId,
            errors.nac_id
        );
    }

    if (errors.nac_nombre) {
        mostrarErrorCampoNacionalidad(
            nacionalidadNombre,
            errorNacionalidadNombre,
            errors.nac_nombre
        );
    }

    if (errors.nac_abrev_3_dig) {
        mostrarErrorCampoNacionalidad(
            nacionalidadAbrev3,
            errorNacionalidadAbrev3,
            errors.nac_abrev_3_dig
        );
    }

    if (errors.nac_abrev_2_dig) {
        mostrarErrorCampoNacionalidad(
            nacionalidadAbrev2,
            errorNacionalidadAbrev2,
            errors.nac_abrev_2_dig
        );
    }
}

/*
|--------------------------------------------------------------------------
| Errores del formulario
|--------------------------------------------------------------------------
*/

function mostrarErrorCampoNacionalidad(
    input,
    contenedorError,
    mensaje
) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormularioNacionalidad() {
    [
        nacionalidadId,
        nacionalidadNombre,
        nacionalidadAbrev3,
        nacionalidadAbrev2
    ].forEach((campo) => campo?.classList.remove('is-invalid'));

    [
        errorNacionalidadId,
        errorNacionalidadNombre,
        errorNacionalidadAbrev3,
        errorNacionalidadAbrev2
    ].forEach((contenedorError) => {
        if (contenedorError) {
            contenedorError.textContent = '';
        }
    });

    if (mensajeFormularioNacionalidad) {
        mensajeFormularioNacionalidad.textContent = '';
        mensajeFormularioNacionalidad.hidden = true;
    }
}

function mostrarMensajeFormularioNacionalidad(mensaje) {
    if (!mensajeFormularioNacionalidad) {
        return;
    }

    mensajeFormularioNacionalidad.textContent = mensaje;
    mensajeFormularioNacionalidad.hidden = false;
}

/*
|--------------------------------------------------------------------------
| Estado del botón Guardar
|--------------------------------------------------------------------------
*/

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarNacionalidad) {
        return;
    }

    btnGuardarNacionalidad.disabled = guardando;

    if (!textoBtnGuardarNacionalidad) {
        return;
    }

    const modo = modoFormularioNacionalidad?.value
        ?? 'crear';

    textoBtnGuardarNacionalidad.textContent = guardando
        ? 'Guardando...'
        : (
            modo === 'editar'
                ? 'Guardar cambios'
                : 'Guardar nacionalidad'
        );
}

/*
|--------------------------------------------------------------------------
| Seleccionar nacionalidad para cambiar estado
|--------------------------------------------------------------------------
*/

function seleccionarNacionalidadParaCambiarEstado(nombre) {
    const nacionalidad = obtenerNacionalidadPorNombre(nombre);

    if (!nacionalidad) {
        console.error(
            'No se encontró la nacionalidad seleccionada.'
        );

        return;
    }

    abrirModalEstadoNacionalidad(nacionalidad);
}

/*
|--------------------------------------------------------------------------
| Abrir modal de cambio de estado
|--------------------------------------------------------------------------
*/

function abrirModalEstadoNacionalidad(nacionalidad) {
    if (!modalEstadoNacionalidad) {
        return;
    }

    elementoConFocoAntesDelModalEstado = document.activeElement;

    const estaActiva =
        String(nacionalidad.estado) === '1';

    const nuevoEstado = estaActiva
        ? '0'
        : '1';

    const accion = estaActiva
        ? 'Desactivar'
        : 'Activar';

    if (nacionalidadEstadoNombre) {
        nacionalidadEstadoNombre.value =
            String(nacionalidad.nombre);
    }

    if (tituloModalEstadoNacionalidad) {
        tituloModalEstadoNacionalidad.textContent =
            `${accion} nacionalidad`;
    }

    if (descripcionModalEstadoNacionalidad) {
        descripcionModalEstadoNacionalidad.textContent =
            `¿Deseas ${accion.toLowerCase()} la nacionalidad ` +
            `"${nacionalidad.nombre}"?`;
    }

    if (ayudaModalEstadoNacionalidad) {
        ayudaModalEstadoNacionalidad.textContent =
            estaActiva
                ? 'La nacionalidad dejará de estar disponible para nuevos registros, pero conservará sus relaciones existentes.'
                : 'La nacionalidad volverá a estar disponible para nuevos registros.';
    }

    if (textoBtnConfirmarEstadoNacionalidad) {
        textoBtnConfirmarEstadoNacionalidad.textContent =
            accion;
    }

    configurarAparienciaModalEstado(
        nuevoEstado
    );

    limpiarMensajeEstadoNacionalidad();

    cerrarMenusAcciones();
    modalEstadoNacionalidad.hidden = false;

    document.body.classList.add(
        'maintenance-modal-open'
    );

    window.setTimeout(() => {
        btnConfirmarEstadoNacionalidad?.focus();
    }, 0);
}

/*
|--------------------------------------------------------------------------
| Apariencia del modal según la operación
|--------------------------------------------------------------------------
*/

function configurarAparienciaModalEstado(
    nuevoEstado
) {
    const seVaAActivar =
        String(nuevoEstado) === '1';

    iconoModalEstadoNacionalidad?.classList.remove(
        'maintenance-confirmation-icon--activate',
        'maintenance-confirmation-icon--deactivate'
    );

    iconoModalEstadoNacionalidad?.classList.add(
        seVaAActivar
            ? 'maintenance-confirmation-icon--activate'
            : 'maintenance-confirmation-icon--deactivate'
    );

    if (iconoModalEstadoNacionalidad) {
        iconoModalEstadoNacionalidad.innerHTML = `
            <i
                class="fa-solid ${seVaAActivar
                ? 'fa-circle-check'
                : 'fa-circle-exclamation'
            }"
                aria-hidden="true"
            ></i>
        `;
    }

    btnConfirmarEstadoNacionalidad?.classList.remove(
        'maintenance-primary-button--activate',
        'maintenance-primary-button--deactivate'
    );

    btnConfirmarEstadoNacionalidad?.classList.add(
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

function cerrarModalEstadoNacionalidad() {
    if (!modalEstadoNacionalidad) {
        return;
    }

    modalEstadoNacionalidad.hidden = true;

    document.body.classList.remove(
        'maintenance-modal-open'
    );

    limpiarMensajeEstadoNacionalidad();

    if (nacionalidadEstadoNombre) {
        nacionalidadEstadoNombre.value = '';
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

function controlarClickModalEstadoNacionalidad(evento) {
    const cerrarDesdeFondo = evento.target.closest(
        '[data-close-modal="estado-nacionalidad"]'
    );

    if (cerrarDesdeFondo) {
        cerrarModalEstadoNacionalidad();
    }
}

/*
|--------------------------------------------------------------------------
| Confirmar cambio de estado
|--------------------------------------------------------------------------
*/

async function confirmarEstadoNacionalidad() {
    const nombre = String(
        nacionalidadEstadoNombre?.value ?? ''
    );

    const nacionalidad = obtenerNacionalidadPorNombre(nombre);

    if (!nacionalidad) {
        mostrarMensajeEstadoNacionalidad(
            'No se pudo identificar la operación seleccionada.'
        );

        return;
    }

    limpiarMensajeEstadoNacionalidad();
    cambiarEstadoBotonConfirmacionEstado(true);

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'nacionalidades.php?action=cambiar_estado';

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                nac_nombre: nombre
            })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(
                resultado.msg
                || 'No se pudo cambiar el estado de la nacionalidad.'
            );
        }

        cerrarModalEstadoNacionalidad();

        await cargarNacionalidades();

    } catch (error) {
        console.error(
            'Error al cambiar el estado de la nacionalidad:',
            error
        );

        mostrarMensajeEstadoNacionalidad(
            error.message
            || 'No se pudo cambiar el estado de la nacionalidad.'
        );
    } finally {
        cambiarEstadoBotonConfirmacionEstado(false);
    }
}

/*
|--------------------------------------------------------------------------
| Estado del botón de confirmación
|--------------------------------------------------------------------------
*/

function cambiarEstadoBotonConfirmacionEstado(procesando) {
    if (!btnConfirmarEstadoNacionalidad) {
        return;
    }

    btnConfirmarEstadoNacionalidad.disabled = procesando;

    if (!textoBtnConfirmarEstadoNacionalidad) {
        return;
    }

    textoBtnConfirmarEstadoNacionalidad.textContent =
        procesando ? 'Procesando...' : textoBtnConfirmarEstadoNacionalidad.textContent;
}

/*
|--------------------------------------------------------------------------
| Mensaje del modal de estado
|--------------------------------------------------------------------------
*/

function mostrarMensajeEstadoNacionalidad(mensaje) {
    if (!mensajeEstadoNacionalidad) {
        return;
    }

    mensajeEstadoNacionalidad.textContent = mensaje;
    mensajeEstadoNacionalidad.hidden = false;
}

function limpiarMensajeEstadoNacionalidad() {
    if (!mensajeEstadoNacionalidad) {
        return;
    }

    mensajeEstadoNacionalidad.textContent = '';
    mensajeEstadoNacionalidad.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Seleccionar nacionalidad para eliminar
|--------------------------------------------------------------------------
*/

function seleccionarNacionalidadParaEliminar(nombre) {
    const nacionalidad = obtenerNacionalidadPorNombre(nombre);

    if (!nacionalidad) {
        console.error(
            'No se encontró la nacionalidad seleccionada.'
        );

        return;
    }

    abrirModalEliminarNacionalidad(nacionalidad);
}

/*
|--------------------------------------------------------------------------
| Abrir modal de eliminación
|--------------------------------------------------------------------------
*/

function abrirModalEliminarNacionalidad(nacionalidad) {
    if (!modalEliminarNacionalidad) {
        return;
    }

    elementoConFocoAntesDelModalEliminar =
        document.activeElement;

    if (nacionalidadEliminarNombre) {
        nacionalidadEliminarNombre.value =
            String(nacionalidad.nombre);
    }

    if (descripcionModalEliminarNacionalidad) {
        descripcionModalEliminarNacionalidad.textContent =
            '¿Deseas eliminar permanentemente la nacionalidad ' +
            `"${nacionalidad.nombre}"?`;
    }

    limpiarMensajeEliminarNacionalidad();
    cerrarMenusAcciones();

    modalEliminarNacionalidad.hidden = false;

    document.body.classList.add(
        'maintenance-modal-open'
    );

    window.setTimeout(() => {
        btnConfirmarEliminarNacionalidad?.focus();
    }, 0);
}

/*
|--------------------------------------------------------------------------
| Cerrar modal de eliminación
|--------------------------------------------------------------------------
*/

function cerrarModalEliminarNacionalidad(
    forzarCierre = false
) {
    if (
        btnConfirmarEliminarNacionalidad?.disabled
        && !forzarCierre
    ) {
        return;
    }

    if (!modalEliminarNacionalidad) {
        return;
    }

    modalEliminarNacionalidad.hidden = true;

    document.body.classList.remove(
        'maintenance-modal-open'
    );

    limpiarMensajeEliminarNacionalidad();

    if (nacionalidadEliminarNombre) {
        nacionalidadEliminarNombre.value = '';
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

function controlarClickModalEliminarNacionalidad(evento) {
    const cerrarDesdeFondo = evento.target.closest(
        '[data-close-modal="eliminar-nacionalidad"]'
    );

    if (cerrarDesdeFondo) {
        cerrarModalEliminarNacionalidad();
    }
}

/*
|--------------------------------------------------------------------------
| Confirmar eliminación
|--------------------------------------------------------------------------
*/

async function confirmarEliminacion() {
    const nombre = String(
        nacionalidadEliminarNombre?.value ?? ''
    );

    const nacionalidad = obtenerNacionalidadPorNombre(nombre);

    if (!nacionalidad) {
        mostrarMensajeEliminarNacionalidad(
            'No se pudo identificar la nacionalidad seleccionada.'
        );

        return;
    }

    limpiarMensajeEliminarNacionalidad();
    cambiarEstadoBotonEliminar(true);

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/` +
            'nacionalidades.php?action=eliminar';

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                nac_nombre: nombre
            })
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(
                resultado.msg
                || 'No se pudo eliminar la nacionalidad.'
            );
        }

        cambiarEstadoBotonEliminar(false);

        cerrarModalEliminarNacionalidad(true);

        await cargarNacionalidades();

    } catch (error) {
        console.error(
            'Error al eliminar la nacionalidad:',
            error
        );

        mostrarMensajeEliminarNacionalidad(
            error.message
            || 'No se pudo eliminar la nacionalidad.'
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
    if (!btnConfirmarEliminarNacionalidad) {
        return;
    }

    btnConfirmarEliminarNacionalidad.disabled =
        procesando;

    if (!textoBtnConfirmarEliminarNacionalidad) {
        return;
    }

    textoBtnConfirmarEliminarNacionalidad.textContent =
        procesando
            ? 'Eliminando...'
            : 'Eliminar';
}

/*
|--------------------------------------------------------------------------
| Mensajes del modal de eliminación
|--------------------------------------------------------------------------
*/

function mostrarMensajeEliminarNacionalidad(mensaje) {
    if (!mensajeEliminarNacionalidad) {
        return;
    }

    mensajeEliminarNacionalidad.textContent = mensaje;
    mensajeEliminarNacionalidad.hidden = false;
}

function limpiarMensajeEliminarNacionalidad() {
    if (!mensajeEliminarNacionalidad) {
        return;
    }

    mensajeEliminarNacionalidad.textContent = '';
    mensajeEliminarNacionalidad.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Buscar nacionalidad por nombre (clave primaria real)
|--------------------------------------------------------------------------
*/

function obtenerNacionalidadPorNombre(nombre) {
    return nacionalidades.find(
        (nacionalidad) =>
            String(nacionalidad.nombre) === String(nombre)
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
    if (totalNacionalidades) {
        totalNacionalidades.textContent =
            cantidadFiltrada === 1
                ? 'Se encontró 1 nacionalidad.'
                : `Se encontraron ${cantidadFiltrada} nacionalidades.`;
    }

    if (!resumenNacionalidades) {
        return;
    }

    if (cantidadFiltrada === 0) {
        resumenNacionalidades.textContent =
            `Mostrando 0 de ${cantidadTotal} registros`;

        return;
    }

    if (registrosPorPaginaNacionalidades === 'todos') {
        resumenNacionalidades.textContent =
            `Mostrando 1 a ${cantidadFiltrada} `
            + `de ${cantidadFiltrada} registros`;

        return;
    }

    const limite = Number(
        registrosPorPaginaNacionalidades
    );

    const inicio =
        (paginaActualNacionalidades - 1) * limite + 1;

    const fin = Math.min(
        paginaActualNacionalidades * limite,
        cantidadFiltrada
    );

    resumenNacionalidades.textContent =
        `Mostrando ${inicio} a ${fin} `
        + `de ${cantidadFiltrada} registros`;
}

/*
|--------------------------------------------------------------------------
| Estados visuales
|--------------------------------------------------------------------------
*/

function mostrarEstadoCarga() {
    if (tablaNacionalidadesBody) {
        tablaNacionalidadesBody.innerHTML = `
            <tr>
                <td
                    colspan="6"
                    class="maintenance-table-empty"
                >
                    <i
                        class="fa-solid fa-spinner fa-spin"
                        aria-hidden="true"
                    ></i>

                    <span>Cargando nacionalidades...</span>
                </td>
            </tr>
        `;
    }

    if (totalNacionalidades) {
        totalNacionalidades.textContent =
            'Consultando nacionalidades...';
    }

    if (resumenNacionalidades) {
        resumenNacionalidades.textContent =
            'Cargando registros...';
    }
}

function mostrarEstadoError(mensaje) {
    if (tablaNacionalidadesBody) {
        tablaNacionalidadesBody.innerHTML = `
            <tr>
                <td
                    colspan="6"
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

    if (totalNacionalidades) {
        totalNacionalidades.textContent =
            'No se pudieron consultar las nacionalidades.';
    }

    if (resumenNacionalidades) {
        resumenNacionalidades.textContent =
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
