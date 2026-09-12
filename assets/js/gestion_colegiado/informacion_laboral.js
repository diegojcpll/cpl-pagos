'use strict';

/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let informacionesLaborales = [];
let colegiados = [];
let ubigeos = [];
let centrosLaborales = [];

let informacionLaboralFiltradaActual = [];
let paginaActualInformacionLaboral = 1;
let registrosPorPaginaInformacionLaboral = 'todos';

/*
|--------------------------------------------------------------------------
| Elementos del listado
|--------------------------------------------------------------------------
*/

const tablaInformacionLaboralBody = document.getElementById(
    'tablaInformacionLaboralBody'
);

const totalInformacionLaboral = document.getElementById(
    'totalInformacionLaboral'
);

const resumenInformacionLaboral = document.getElementById(
    'resumenInformacionLaboral'
);

const buscarInformacionLaboral = document.getElementById(
    'buscarInformacionLaboral'
);

const btnLimpiarFiltrosInformacionLaboral = document.getElementById(
    'btnLimpiarFiltrosInformacionLaboral'
);

const btnNuevaInformacionLaboral = document.getElementById(
    'btnNuevaInformacionLaboral'
);

const registrosPorPaginaInformacionLaboralSelect =
    document.getElementById(
        'registrosPorPaginaInformacionLaboral'
    );

const registrosPorPaginaInformacionLaboralInferiorSelect =
    document.getElementById(
        'registrosPorPaginaInformacionLaboralInferior'
    );

const paginacionInformacionLaboralSuperior =
    document.getElementById(
        'paginacionInformacionLaboralSuperior'
    );

const paginacionInformacionLaboralInferior =
    document.getElementById(
        'paginacionInformacionLaboralInferior'
    );

/*
|--------------------------------------------------------------------------
| Elementos del formulario
|--------------------------------------------------------------------------
*/

const vistaListaInformacionLaboral = document.getElementById(
    'vistaListaInformacionLaboral'
);

const vistaFormularioInformacionLaboral = document.getElementById(
    'vistaFormularioInformacionLaboral'
);

const btnVolverListaInformacionLaboral = document.getElementById(
    'btnVolverListaInformacionLaboral'
);

const formInformacionLaboral = document.getElementById(
    'formInformacionLaboral'
);

const modoFormularioInformacionLaboral = document.getElementById(
    'modoFormularioInformacionLaboral'
);

const informacionLaboralId = document.getElementById(
    'informacionLaboralId'
);

const informacionLaboralUbigeoId = document.getElementById(
    'informacionLaboralUbigeoId'
);

const informacionLaboralColegiado = document.getElementById(
    'informacionLaboralColegiado'
);

const informacionLaboralCentro = document.getElementById(
    'informacionLaboralCentro'
);

const informacionLaboralRuc = document.getElementById(
    'informacionLaboralRuc'
);

const informacionLaboralCargo = document.getElementById(
    'informacionLaboralCargo'
);

const informacionLaboralFechaInicio = document.getElementById(
    'informacionLaboralFechaInicio'
);

const informacionLaboralFechaFin = document.getElementById(
    'informacionLaboralFechaFin'
);

const informacionLaboralTelefono = document.getElementById(
    'informacionLaboralTelefono'
);

const informacionLaboralCorreo = document.getElementById(
    'informacionLaboralCorreo'
);

const informacionLaboralDepartamento = document.getElementById(
    'informacionLaboralDepartamento'
);

const informacionLaboralProvincia = document.getElementById(
    'informacionLaboralProvincia'
);

const informacionLaboralDistrito = document.getElementById(
    'informacionLaboralDistrito'
);

const informacionLaboralActual = document.getElementById(
    'informacionLaboralActual'
);

const btnCancelarInformacionLaboral = document.getElementById(
    'btnCancelarInformacionLaboral'
);

const tituloVistaFormularioInformacionLaboral = document.getElementById(
    'tituloVistaFormularioInformacionLaboral'
);

const descripcionModalInformacionLaboral = document.getElementById(
    'descripcionModalInformacionLaboral'
);

const mensajeFormularioInformacionLaboral = document.getElementById(
    'mensajeFormularioInformacionLaboral'
);

/*
|--------------------------------------------------------------------------
| Modal de eliminación
|--------------------------------------------------------------------------
*/

const modalEliminarInformacionLaboral = document.getElementById(
    'modalEliminarInformacionLaboral'
);

const btnCerrarModalEliminarInformacionLaboral = document.getElementById(
    'btnCerrarModalEliminarInformacionLaboral'
);

const btnCancelarEliminarInformacionLaboral = document.getElementById(
    'btnCancelarEliminarInformacionLaboral'
);

const btnConfirmarEliminarInformacionLaboral = document.getElementById(
    'btnConfirmarEliminarInformacionLaboral'
);

const informacionLaboralEliminarId = document.getElementById(
    'informacionLaboralEliminarId'
);

const descripcionModalEliminarInformacionLaboral = document.getElementById(
    'descripcionModalEliminarInformacionLaboral'
);

const mensajeEliminarInformacionLaboral = document.getElementById(
    'mensajeEliminarInformacionLaboral'
);

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarInformacionLaboral();

async function iniciarInformacionLaboral() {
    configurarEventos();

    await Promise.all([
        cargarInformacionLaboral(),
        cargarCatalogos()
    ]);
}

/*
|--------------------------------------------------------------------------
| Eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    document.addEventListener(
        'click',
        controlarClickPaginacionInformacionLaboral
    );

    buscarInformacionLaboral?.addEventListener(
        'input',
        () => {
            paginaActualInformacionLaboral = 1;
            aplicarFiltroInformacionLaboral();
        }
    );

    btnLimpiarFiltrosInformacionLaboral?.addEventListener(
        'click',
        limpiarFiltrosInformacionLaboral
    );

    registrosPorPaginaInformacionLaboralSelect?.addEventListener(
        'change',
        controlarCambioRegistrosPorPaginaInformacionLaboral
    );

    registrosPorPaginaInformacionLaboralInferiorSelect?.addEventListener(
        'change',
        controlarCambioRegistrosPorPaginaInformacionLaboral
    );

    btnNuevaInformacionLaboral?.addEventListener(
        'click',
        abrirVistaNuevaInformacionLaboral
    );

    btnVolverListaInformacionLaboral?.addEventListener(
        'click',
        cerrarVistaFormularioInformacionLaboral
    );

    btnCancelarInformacionLaboral?.addEventListener(
        'click',
        cerrarVistaFormularioInformacionLaboral
    );

    informacionLaboralDepartamento?.addEventListener(
        'change',
        cargarProvincias
    );

    informacionLaboralProvincia?.addEventListener(
        'change',
        cargarDistritos
    );

    informacionLaboralDistrito?.addEventListener(
        'change',
        actualizarUbigeoSeleccionado
    );

    informacionLaboralRuc?.addEventListener(
        'input',
        limitarRuc
    );

    formInformacionLaboral?.addEventListener(
        'submit',
        controlarEnvioTemporalFormulario
    );

    btnCerrarModalEliminarInformacionLaboral?.addEventListener(
        'click',
        cerrarModalEliminarInformacionLaboral
    );

    btnCancelarEliminarInformacionLaboral?.addEventListener(
        'click',
        cerrarModalEliminarInformacionLaboral
    );

    btnConfirmarEliminarInformacionLaboral?.addEventListener(
        'click',
        mostrarEliminacionPendiente
    );

    modalEliminarInformacionLaboral?.addEventListener(
        'click',
        controlarClickModalEliminar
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
}

/*
|--------------------------------------------------------------------------
| Consultar información laboral
|--------------------------------------------------------------------------
*/

async function cargarInformacionLaboral() {
    mostrarEstadoCarga();

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/`
            + 'informaciones_laborales.php?action=listar';

        const respuesta = await fetch(endpoint, {
            method: 'GET',
            headers: {
                Accept: 'application/json'
            },
            credentials: 'same-origin'
        });

        const resultado = await leerRespuestaJson(respuesta);

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(
                resultado.msg
                || 'No se pudo cargar la información laboral.'
            );
        }

        informacionesLaborales = Array.isArray(resultado.data)
            ? resultado.data
            : [];

        aplicarFiltroInformacionLaboral();
    } catch (error) {
        console.error(
            'Error al cargar la información laboral:',
            error
        );

        mostrarEstadoError(
            error.message
            || 'No se pudo cargar la información laboral.'
        );
    }
}

/*
|--------------------------------------------------------------------------
| Consultar catálogos
|--------------------------------------------------------------------------
*/

async function cargarCatalogos() {
    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/`
            + 'informaciones_laborales.php?action=catalogos';

        const respuesta = await fetch(endpoint, {
            method: 'GET',
            headers: {
                Accept: 'application/json'
            },
            credentials: 'same-origin'
        });

        const resultado = await leerRespuestaJson(respuesta);

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(
                resultado.msg
                || 'No se pudieron cargar los catálogos.'
            );
        }

        colegiados = Array.isArray(resultado.data?.colegiados)
            ? resultado.data.colegiados
            : [];

        ubigeos = Array.isArray(resultado.data?.ubigeos)
            ? resultado.data.ubigeos
            : [];

        centrosLaborales = Array.isArray(resultado.data?.centrosLaborales)
            ? resultado.data.centrosLaborales
            : [];

        llenarSelectorColegiados();
        llenarSelectorDepartamentos();
        llenarSelectorCentrosLaborales();
    } catch (error) {
        console.error(
            'Error al cargar los catálogos:',
            error
        );

        mostrarMensajeFormulario(
            error.message
            || 'No se pudieron cargar los catálogos.'
        );
    }
}

/*
|--------------------------------------------------------------------------
| Filtrar registros
|--------------------------------------------------------------------------
*/

function limpiarFiltrosInformacionLaboral() {
    if (buscarInformacionLaboral) buscarInformacionLaboral.value = '';

    paginaActualInformacionLaboral = 1;
    aplicarFiltroInformacionLaboral();
}

function aplicarFiltroInformacionLaboral() {
    cerrarMenusAcciones();

    const texto = normalizarTexto(
        buscarInformacionLaboral?.value ?? ''
    );

    const registrosFiltrados = informacionesLaborales.filter(
        (registro) => {
            const contenido = normalizarTexto(
                [
                    registro.colegiado,
                    registro.numero_documento,
                    registro.numero_registro,
                    registro.centro_laboral,
                    registro.cargo,
                    registro.ubicacion,
                    registro.telefono
                ].join(' ')
            );

            return texto === ''
                || contenido.includes(texto);
        }
    );

    informacionLaboralFiltradaActual = registrosFiltrados;

    const totalPaginas = obtenerTotalPaginasInformacionLaboral();

    if (paginaActualInformacionLaboral > totalPaginas) {
        paginaActualInformacionLaboral = Math.max(totalPaginas, 1);
    }

    renderizarPaginaInformacionLaboral();
}

/*
|--------------------------------------------------------------------------
| Paginación
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaInformacionLaboral(evento) {
    const valor = String(
        evento?.target?.value
        ?? registrosPorPaginaInformacionLaboralSelect?.value
        ?? 'todos'
    );

    registrosPorPaginaInformacionLaboral =
        valor === 'todos'
            ? 'todos'
            : Number(valor);

    if (registrosPorPaginaInformacionLaboralSelect) {
        registrosPorPaginaInformacionLaboralSelect.value = valor;
    }

    if (registrosPorPaginaInformacionLaboralInferiorSelect) {
        registrosPorPaginaInformacionLaboralInferiorSelect.value = valor;
    }

    paginaActualInformacionLaboral = 1;

    renderizarPaginaInformacionLaboral();
}

function renderizarPaginaInformacionLaboral() {
    const totalResultados = informacionLaboralFiltradaActual.length;
    const totalPaginas = obtenerTotalPaginasInformacionLaboral();

    if (paginaActualInformacionLaboral > totalPaginas) {
        paginaActualInformacionLaboral = Math.max(totalPaginas, 1);
    }

    let registrosPagina = informacionLaboralFiltradaActual;

    if (registrosPorPaginaInformacionLaboral !== 'todos') {
        const limite = Number(registrosPorPaginaInformacionLaboral);
        const inicio = (paginaActualInformacionLaboral - 1) * limite;

        registrosPagina = informacionLaboralFiltradaActual.slice(
            inicio,
            inicio + limite
        );
    }

    renderizarInformacionLaboral(registrosPagina);

    actualizarContadores(
        totalResultados,
        informacionesLaborales.length
    );

    renderizarPaginacionInformacionLaboral(totalPaginas);
}

function obtenerTotalPaginasInformacionLaboral() {
    if (registrosPorPaginaInformacionLaboral === 'todos') {
        return 1;
    }

    const limite = Number(registrosPorPaginaInformacionLaboral);

    if (limite <= 0) {
        return 1;
    }

    return Math.max(
        1,
        Math.ceil(informacionLaboralFiltradaActual.length / limite)
    );
}

function cambiarPaginaInformacionLaboral(pagina) {
    const totalPaginas = obtenerTotalPaginasInformacionLaboral();

    if (
        pagina < 1
        || pagina > totalPaginas
        || pagina === paginaActualInformacionLaboral
    ) {
        return;
    }

    paginaActualInformacionLaboral = pagina;

    renderizarPaginaInformacionLaboral();

    document
        .querySelector('.maintenance-list-card')
        ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionInformacionLaboral(totalPaginas) {
    const contenedorSuperior = document.getElementById(
        'paginacionInformacionLaboralSuperior'
    );

    const contenedorInferior = document.getElementById(
        'paginacionInformacionLaboralInferior'
    );

    const html = crearControlesPaginacionInformacionLaboral(totalPaginas);

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) {
            return;
        }

        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionInformacionLaboral(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);

    const paginasVisibles = obtenerPaginasVisiblesInformacionLaboral(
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

        const activa = Number(pagina) === paginaActualInformacionLaboral;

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
            data-pagination-page="${paginaActualInformacionLaboral - 1}"
            aria-label="Página anterior"
            title="Página anterior"
            ${paginaActualInformacionLaboral <= 1 ? 'disabled' : ''}
        >
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>

        ${botones}

        <button
            type="button"
            class="maintenance-pagination__button"
            data-pagination-page="${paginaActualInformacionLaboral + 1}"
            aria-label="Página siguiente"
            title="Página siguiente"
            ${paginaActualInformacionLaboral >= paginasDisponibles ? 'disabled' : ''}
        >
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
    `;
}

function obtenerPaginasVisiblesInformacionLaboral(totalPaginas) {
    if (totalPaginas <= 5) {
        return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    }

    if (paginaActualInformacionLaboral <= 3) {
        return [1, 2, 3, '...', totalPaginas];
    }

    if (paginaActualInformacionLaboral >= totalPaginas - 2) {
        return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    }

    return [1, '...', paginaActualInformacionLaboral, '...', totalPaginas];
}

function controlarClickPaginacionInformacionLaboral(evento) {
    const boton = evento.target.closest('[data-pagination-page]');

    if (!boton || boton.disabled) {
        return;
    }

    const pagina = Number(boton.dataset.paginationPage);

    cambiarPaginaInformacionLaboral(pagina);
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function renderizarInformacionLaboral(registros) {
    if (!tablaInformacionLaboralBody) {
        return;
    }

    if (registros.length === 0) {
        tablaInformacionLaboralBody.innerHTML = `
            <tr>
                <td
                    colspan="7"
                    class="maintenance-table-empty"
                >
                    <i
                        class="fa-regular fa-folder-open"
                        aria-hidden="true"
                    ></i>
                    <span>
                        No se encontró información laboral.
                    </span>
                </td>
            </tr>
        `;

        return;
    }

    tablaInformacionLaboralBody.innerHTML = registros
        .map(crearFilaInformacionLaboral)
        .join('');
}

function crearFilaInformacionLaboral(registro) {
    const id = Number(registro.id);

    const colegiado = escaparHtml(
        registro.colegiado || 'Sin colegiado'
    );

    const centroLaboral = escaparHtml(
        registro.centro_laboral || '-'
    );

    const cargo = escaparHtml(
        registro.cargo || '-'
    );

    const ubicacion = escaparHtml(
        registro.ubicacion || '-'
    );

    const telefono = escaparHtml(
        registro.telefono || '-'
    );

    const esActual =
        Number(registro.es_actual) === 1;

    const claseActual = esActual
        ? 'status-badge--active'
        : 'status-badge--inactive';

    const textoActual = esActual
        ? 'Sí'
        : 'No';

    return `
        <tr>
            <td class="category-name">
                ${colegiado}
            </td>

            <td>
                ${centroLaboral}
            </td>

            <td>
                ${cargo}
            </td>

            <td>
                ${ubicacion}
            </td>

            <td>
                ${telefono}
            </td>

            <td>
                <span
                    class="status-badge ${claseActual}"
                >
                    ${textoActual}
                </span>
            </td>

            <td class="column-actions">
                <div class="row-actions row-actions--inline">

                    <button
                        type="button"
                        class="row-actions-button"
                        data-action="editar"
                        data-id="${id}"
                        title="Editar información laboral"
                        aria-label="Editar información laboral de ${colegiado}"
                    >
                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                    </button>

                    <button
                        type="button"
                        class="row-actions-button row-actions-button--danger"
                        data-action="eliminar"
                        data-id="${id}"
                        title="Eliminar información laboral"
                        aria-label="Eliminar información laboral de ${colegiado}"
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
| Selector de colegiados
|--------------------------------------------------------------------------
*/

function llenarSelectorColegiados() {
    if (!informacionLaboralColegiado) {
        return;
    }

    const opciones = colegiados.map((colegiado) => {
        const informacionAdicional = [
            colegiado.numero_registro
                ? `CPP: ${colegiado.numero_registro}`
                : '',
            colegiado.numero_documento
                ? `DNI: ${colegiado.numero_documento}`
                : ''
        ]
            .filter(Boolean)
            .join(' | ');

        const etiqueta = informacionAdicional
            ? `${colegiado.nombre} (${informacionAdicional})`
            : colegiado.nombre;

        return `
            <option value="${escaparHtml(colegiado.id)}">
                ${escaparHtml(etiqueta)}
            </option>
        `;
    });

    informacionLaboralColegiado.innerHTML = `
        <option value="">
            Selecciona un colegiado
        </option>
        ${opciones.join('')}
    `;
}

/*
|--------------------------------------------------------------------------
| Selector de centro laboral (catálogo CENTRO_LABORAL)
|--------------------------------------------------------------------------
*/

function llenarSelectorCentrosLaborales() {
    if (!informacionLaboralCentro) {
        return;
    }

    const opciones = centrosLaborales.map((centro) => `
        <option value="${escaparHtml(centro.id)}">
            ${escaparHtml(centro.nombre)}
        </option>
    `);

    informacionLaboralCentro.innerHTML = `
        <option value="">
            Selecciona un centro laboral...
        </option>
        ${opciones.join('')}
    `;
}

/*
|--------------------------------------------------------------------------
| Selectores de ubigeo
|--------------------------------------------------------------------------
*/

function llenarSelectorDepartamentos() {
    if (!informacionLaboralDepartamento) {
        return;
    }

    const departamentos = obtenerValoresUnicos(
        ubigeos.map((ubigeo) => ubigeo.departamento)
    );

    informacionLaboralDepartamento.innerHTML = `
        <option value="">
            Selecciona un departamento
        </option>
        ${departamentos.map((departamento) => `
            <option value="${escaparHtml(departamento)}">
                ${escaparHtml(departamento)}
            </option>
        `).join('')}
    `;

    reiniciarSelectorProvincia();
    reiniciarSelectorDistrito();
}

function cargarProvincias() {
    const departamento = String(
        informacionLaboralDepartamento?.value ?? ''
    );

    reiniciarSelectorProvincia();
    reiniciarSelectorDistrito();
    limpiarUbigeoSeleccionado();

    if (departamento === '' || !informacionLaboralProvincia) {
        return;
    }

    const provincias = obtenerValoresUnicos(
        ubigeos
            .filter(
                (ubigeo) =>
                    ubigeo.departamento === departamento
            )
            .map((ubigeo) => ubigeo.provincia)
    );

    informacionLaboralProvincia.innerHTML = `
        <option value="">
            Selecciona una provincia
        </option>
        ${provincias.map((provincia) => `
            <option value="${escaparHtml(provincia)}">
                ${escaparHtml(provincia)}
            </option>
        `).join('')}
    `;

    informacionLaboralProvincia.disabled = false;
}

function cargarDistritos() {
    const departamento = String(
        informacionLaboralDepartamento?.value ?? ''
    );

    const provincia = String(
        informacionLaboralProvincia?.value ?? ''
    );

    reiniciarSelectorDistrito();
    limpiarUbigeoSeleccionado();

    if (
        departamento === ''
        || provincia === ''
        || !informacionLaboralDistrito
    ) {
        return;
    }

    const distritos = ubigeos.filter(
        (ubigeo) =>
            ubigeo.departamento === departamento
            && ubigeo.provincia === provincia
    );

    informacionLaboralDistrito.innerHTML = `
        <option value="">
            Selecciona un distrito
        </option>
        ${distritos.map((ubigeo) => `
            <option value="${escaparHtml(ubigeo.id)}">
                ${escaparHtml(ubigeo.distrito)}
            </option>
        `).join('')}
    `;

    informacionLaboralDistrito.disabled = false;
}

function actualizarUbigeoSeleccionado() {
    if (!informacionLaboralUbigeoId) {
        return;
    }

    informacionLaboralUbigeoId.value = String(
        informacionLaboralDistrito?.value ?? ''
    );
}

function reiniciarSelectorProvincia() {
    if (!informacionLaboralProvincia) {
        return;
    }

    informacionLaboralProvincia.innerHTML = `
        <option value="">
            Selecciona una provincia
        </option>
    `;

    informacionLaboralProvincia.disabled = true;
}

function reiniciarSelectorDistrito() {
    if (!informacionLaboralDistrito) {
        return;
    }

    informacionLaboralDistrito.innerHTML = `
        <option value="">
            Selecciona un distrito
        </option>
    `;

    informacionLaboralDistrito.disabled = true;
}

function limpiarUbigeoSeleccionado() {
    if (informacionLaboralUbigeoId) {
        informacionLaboralUbigeoId.value = '';
    }
}

/*
|--------------------------------------------------------------------------
| Vista de formulario (crear/editar) a pantalla completa
|--------------------------------------------------------------------------
*/

function abrirVistaNuevaInformacionLaboral() {
    if (!vistaFormularioInformacionLaboral || !formInformacionLaboral) {
        return;
    }

    formInformacionLaboral.reset();

    if (modoFormularioInformacionLaboral) {
        modoFormularioInformacionLaboral.value = 'crear';
    }

    if (informacionLaboralId) {
        informacionLaboralId.value = '';
    }

    limpiarUbigeoSeleccionado();
    reiniciarSelectorProvincia();
    reiniciarSelectorDistrito();
    limpiarMensajeFormulario();

    if (tituloVistaFormularioInformacionLaboral) {
        tituloVistaFormularioInformacionLaboral.textContent =
            'Nuevo registro laboral';
    }

    if (descripcionModalInformacionLaboral) {
        descripcionModalInformacionLaboral.textContent =
            'Completa los datos del centro laboral.';
    }

    mostrarVistaFormularioInformacionLaboral();
}

function mostrarVistaFormularioInformacionLaboral() {
    if (!vistaListaInformacionLaboral || !vistaFormularioInformacionLaboral) {
        return;
    }

    vistaListaInformacionLaboral.hidden = true;
    vistaFormularioInformacionLaboral.hidden = false;
    window.scrollTo({ top: 0, behavior: 'smooth' });

    window.setTimeout(() => {
        informacionLaboralColegiado?.focus();
    }, 0);
}

function abrirVistaEditarInformacionLaboral(registro) {
    abrirVistaNuevaInformacionLaboral();

    if (modoFormularioInformacionLaboral) {
        modoFormularioInformacionLaboral.value = 'editar';
    }

    if (informacionLaboralId) {
        informacionLaboralId.value = registro.id ?? '';
    }

    if (informacionLaboralColegiado) {
        informacionLaboralColegiado.value =
            String(registro.col_id ?? '');
    }

    if (informacionLaboralCentro) {
        informacionLaboralCentro.value =
            String(registro.cl_id ?? '');
    }

    if (informacionLaboralRuc) {
        informacionLaboralRuc.value =
            registro.ruc ?? '';
    }

    if (informacionLaboralCargo) {
        informacionLaboralCargo.value =
            registro.cargo ?? '';
    }

    if (informacionLaboralFechaInicio) {
        informacionLaboralFechaInicio.value =
            registro.fecha_inicio ?? '';
    }

    if (informacionLaboralFechaFin) {
        informacionLaboralFechaFin.value =
            registro.fecha_fin ?? '';
    }

    if (informacionLaboralTelefono) {
        informacionLaboralTelefono.value =
            registro.telefono ?? '';
    }

    if (informacionLaboralCorreo) {
        informacionLaboralCorreo.value =
            registro.correo ?? '';
    }

    if (informacionLaboralActual) {
        informacionLaboralActual.checked =
            Number(registro.es_actual) === 1;
    }

    seleccionarUbigeoRegistro(registro);

    if (tituloVistaFormularioInformacionLaboral) {
        tituloVistaFormularioInformacionLaboral.textContent =
            'Editar información laboral';
    }

    if (descripcionModalInformacionLaboral) {
        descripcionModalInformacionLaboral.textContent =
            'Actualiza los datos del centro laboral seleccionado.';
    }

    const textoGuardar = document.getElementById(
        'textoBtnGuardarInformacionLaboral'
    );

    if (textoGuardar) {
        textoGuardar.textContent = 'Guardar cambios';
    }
}

function seleccionarUbigeoRegistro(registro) {
    if (!registro.ubigeo_id) {
        return;
    }

    if (informacionLaboralDepartamento) {
        informacionLaboralDepartamento.value =
            registro.departamento ?? '';
    }

    cargarProvincias();

    if (informacionLaboralProvincia) {
        informacionLaboralProvincia.value =
            registro.provincia ?? '';
    }

    cargarDistritos();

    if (informacionLaboralDistrito) {
        informacionLaboralDistrito.value =
            registro.ubigeo_id ?? '';
    }

    actualizarUbigeoSeleccionado();
}

function cerrarVistaFormularioInformacionLaboral() {
    if (!vistaListaInformacionLaboral || !vistaFormularioInformacionLaboral) {
        return;
    }

    vistaFormularioInformacionLaboral.hidden = true;
    vistaListaInformacionLaboral.hidden = false;

    limpiarMensajeFormulario();

    btnNuevaInformacionLaboral?.focus();
}

/*
|--------------------------------------------------------------------------
| Escritura temporalmente deshabilitada
|--------------------------------------------------------------------------
*/

async function controlarEnvioTemporalFormulario(evento) {
    evento.preventDefault();
    limpiarMensajeFormulario();

    const datos = obtenerDatosFormulario();

    const errores = validarFormulario(datos);

    if (errores.length > 0) {
        mostrarMensajeFormulario(errores[0]);
        return;
    }

    const modo = String(
        modoFormularioInformacionLaboral?.value ?? 'crear'
    );

    const action = modo === 'editar'
        ? 'actualizar'
        : 'crear';

    const botonGuardar = document.getElementById(
        'btnGuardarInformacionLaboral'
    );

    const textoGuardar = document.getElementById(
        'textoBtnGuardarInformacionLaboral'
    );

    botonGuardar?.setAttribute('disabled', 'disabled');

    if (textoGuardar) {
        textoGuardar.textContent = 'Guardando...';
    }

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/`
            + `informaciones_laborales.php?action=${action}`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify(datos)
        });

        const resultado = await leerRespuestaJson(respuesta);

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApi(resultado.errors ?? {});

            throw new Error(
                resultado.msg
                || 'No se pudo guardar la información laboral.'
            );
        }

        cerrarVistaFormularioInformacionLaboral();
        await cargarInformacionLaboral();

    } catch (error) {
        console.error(
            'Error al guardar información laboral:',
            error
        );

        mostrarMensajeFormulario(
            error.message
            || 'No se pudo guardar la información laboral.'
        );
    } finally {
        botonGuardar?.removeAttribute('disabled');

        if (textoGuardar) {
            textoGuardar.textContent = modo === 'editar'
                ? 'Guardar cambios'
                : 'Guardar registro';
        }
    }
}

function obtenerDatosFormulario() {
    return {
        il_id: Number(
            informacionLaboralId?.value ?? 0
        ),
        col_id: Number(
            informacionLaboralColegiado?.value ?? 0
        ),
        cl_id: Number(
            informacionLaboralCentro?.value ?? 0
        ),
        il_ruc: String(
            informacionLaboralRuc?.value ?? ''
        ).trim(),
        il_cargo: String(
            informacionLaboralCargo?.value ?? ''
        ).replace(/\s+/g, ' ').trim(),
        il_fecha_inicio: String(
            informacionLaboralFechaInicio?.value ?? ''
        ),
        il_fecha_fin: String(
            informacionLaboralFechaFin?.value ?? ''
        ),
        ubigeo_id: String(
            informacionLaboralUbigeoId?.value ?? ''
        ),
        il_telefono: String(
            informacionLaboralTelefono?.value ?? ''
        ).trim(),
        il_correo_corporativo: String(
            informacionLaboralCorreo?.value ?? ''
        ).trim(),
        il_centro_laboral_actual:
            Boolean(informacionLaboralActual?.checked)
    };
}

function validarFormulario(datos) {
    const errores = [];

    if (datos.col_id <= 0) {
        errores.push('Selecciona un colegiado.');
    }

    if (datos.cl_id <= 0) {
        errores.push(
            'Selecciona un centro laboral.'
        );
    }

    if (
        datos.il_ruc !== ''
        && !/^\d{11}$/.test(datos.il_ruc)
    ) {
        errores.push(
            'El RUC debe contener exactamente 11 dígitos.'
        );
    }

    if (
        datos.il_correo_corporativo !== ''
        && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(
            datos.il_correo_corporativo
        )
    ) {
        errores.push(
            'Ingresa un correo corporativo válido.'
        );
    }

    if (
        datos.il_fecha_inicio !== ''
        && datos.il_fecha_fin !== ''
        && datos.il_fecha_fin < datos.il_fecha_inicio
    ) {
        errores.push(
            'La fecha de fin no puede ser anterior '
            + 'a la fecha de inicio.'
        );
    }

    return errores;
}

function mostrarErroresApi(errors) {
    const mensajes = Object.values(errors ?? {});

    if (mensajes.length > 0) {
        mostrarMensajeFormulario(
            String(mensajes[0])
        );
    }
}
/*
|--------------------------------------------------------------------------
| Acciones de tabla
|--------------------------------------------------------------------------
*/

function controlarClickDocumento(evento) {
    const elemento = evento.target.closest(
        '[data-action]'
    );

    if (!elemento) {
        cerrarMenusAcciones();
        return;
    }

    const accion = elemento.dataset.action;
    const id = Number(elemento.dataset.id);

    if (accion === 'abrir-menu') {
        evento.stopPropagation();
        alternarMenuAcciones(id, elemento);
        return;
    }

    const registro = obtenerInformacionLaboralPorId(id);

    if (!registro) {
        return;
    }

    cerrarMenusAcciones();

    if (accion === 'editar') {
        abrirVistaEditarInformacionLaboral(registro);
        return;
    }

    if (accion === 'eliminar') {
        abrirModalEliminarInformacionLaboral(registro);
    }
}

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
    menu.setAttribute('aria-hidden', 'false');
    boton.setAttribute('aria-expanded', 'true');
}

function cerrarMenusAcciones() {
    document
        .querySelectorAll('.row-actions-menu.is-open')
        .forEach((menu) => {
            menu.classList.remove('is-open');
            menu.setAttribute('aria-hidden', 'true');
        });

    document
        .querySelectorAll(
            '.row-actions-button[aria-expanded="true"]'
        )
        .forEach((boton) => {
            boton.setAttribute('aria-expanded', 'false');
        });
}

/*
|--------------------------------------------------------------------------
| Modal de eliminación
|--------------------------------------------------------------------------
*/

function abrirModalEliminarInformacionLaboral(registro) {
    if (!modalEliminarInformacionLaboral) {
        return;
    }

    if (informacionLaboralEliminarId) {
        informacionLaboralEliminarId.value =
            String(registro.id);
    }

    if (descripcionModalEliminarInformacionLaboral) {
        descripcionModalEliminarInformacionLaboral.textContent =
            '¿Deseas eliminar el registro laboral de '
            + `"${registro.centro_laboral}"?`;
    }

    limpiarMensajeEliminarInformacionLaboral();

    modalEliminarInformacionLaboral.hidden = false;

    document.body.classList.add(
        'maintenance-modal-open'
    );
}

function cerrarModalEliminarInformacionLaboral() {
    if (!modalEliminarInformacionLaboral) {
        return;
    }

    modalEliminarInformacionLaboral.hidden = true;

    limpiarMensajeEliminarInformacionLaboral();

    if (informacionLaboralEliminarId) {
        informacionLaboralEliminarId.value = '';
    }

    document.body.classList.remove(
        'maintenance-modal-open'
    );
}

function mostrarMensajeEliminarInformacionLaboral(mensaje) {
    if (!mensajeEliminarInformacionLaboral) {
        return;
    }

    mensajeEliminarInformacionLaboral.textContent = mensaje;
    mensajeEliminarInformacionLaboral.hidden = false;
}

function limpiarMensajeEliminarInformacionLaboral() {
    if (!mensajeEliminarInformacionLaboral) {
        return;
    }

    mensajeEliminarInformacionLaboral.textContent = '';
    mensajeEliminarInformacionLaboral.hidden = true;
}

function controlarClickModalEliminar(evento) {
    const fondo = evento.target.closest(
        '[data-close-modal="eliminar-informacion-laboral"]'
    );

    if (fondo) {
        cerrarModalEliminarInformacionLaboral();
    }
}

async function mostrarEliminacionPendiente() {
    const id = Number(
        informacionLaboralEliminarId?.value ?? 0
    );

    if (id <= 0) {
        mostrarMensajeEliminarInformacionLaboral(
            'No se pudo identificar el registro.'
        );

        return;
    }

    limpiarMensajeEliminarInformacionLaboral();

    btnConfirmarEliminarInformacionLaboral?.setAttribute(
        'disabled',
        'disabled'
    );

    try {
        const endpoint =
            `${window.basePath}/api/gestion_colegiado/`
            + 'informaciones_laborales.php?action=eliminar';

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json'
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                il_id: id
            })
        });

        const resultado = await leerRespuestaJson(respuesta);

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(
                resultado.msg
                || 'No se pudo eliminar el registro.'
            );
        }

        cerrarModalEliminarInformacionLaboral();
        await cargarInformacionLaboral();

    } catch (error) {
        console.error(
            'Error al eliminar información laboral:',
            error
        );

        mostrarMensajeEliminarInformacionLaboral(
            error.message
            || 'No se pudo eliminar el registro.'
        );

    } finally {
        btnConfirmarEliminarInformacionLaboral
            ?.removeAttribute('disabled');
    }
}

/*
|--------------------------------------------------------------------------
| Teclado
|--------------------------------------------------------------------------
*/

function controlarTeclado(evento) {
    if (evento.key !== 'Escape') {
        return;
    }

    if (
        modalEliminarInformacionLaboral
        && !modalEliminarInformacionLaboral.hidden
    ) {
        cerrarModalEliminarInformacionLaboral();
        return;
    }

    cerrarMenusAcciones();
}

/*
|--------------------------------------------------------------------------
| Contadores y estados visuales
|--------------------------------------------------------------------------
*/

function actualizarContadores(cantidadFiltrada, cantidadTotal) {
    if (totalInformacionLaboral) {
        totalInformacionLaboral.textContent =
            cantidadFiltrada === 1
                ? 'Se encontró 1 registro laboral.'
                : `Se encontraron ${cantidadFiltrada} registros laborales.`;
    }

    if (!resumenInformacionLaboral) {
        return;
    }

    if (cantidadFiltrada === 0) {
        resumenInformacionLaboral.textContent =
            `Mostrando 0 de ${cantidadTotal} registros`;

        return;
    }

    if (registrosPorPaginaInformacionLaboral === 'todos') {
        resumenInformacionLaboral.textContent =
            `Mostrando 1 a ${cantidadFiltrada} `
            + `de ${cantidadFiltrada} registros`;

        return;
    }

    const limite = Number(registrosPorPaginaInformacionLaboral);
    const inicio = (paginaActualInformacionLaboral - 1) * limite + 1;
    const fin = Math.min(
        paginaActualInformacionLaboral * limite,
        cantidadFiltrada
    );

    resumenInformacionLaboral.textContent =
        `Mostrando ${inicio} a ${fin} `
        + `de ${cantidadFiltrada} registros`;
}

function mostrarEstadoCarga() {
    if (tablaInformacionLaboralBody) {
        tablaInformacionLaboralBody.innerHTML = `
            <tr>
                <td
                    colspan="7"
                    class="maintenance-table-empty"
                >
                    <i
                        class="fa-solid fa-spinner fa-spin"
                        aria-hidden="true"
                    ></i>

                    <span>
                        Cargando información laboral...
                    </span>
                </td>
            </tr>
        `;
    }
}

function mostrarEstadoError(mensaje) {
    if (tablaInformacionLaboralBody) {
        tablaInformacionLaboralBody.innerHTML = `
            <tr>
                <td
                    colspan="7"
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

    if (totalInformacionLaboral) {
        totalInformacionLaboral.textContent =
            'No se pudo consultar la información laboral.';
    }

    if (resumenInformacionLaboral) {
        resumenInformacionLaboral.textContent =
            'No hay información disponible.';
    }
}

/*
|--------------------------------------------------------------------------
| Mensajes del formulario
|--------------------------------------------------------------------------
*/

function mostrarMensajeFormulario(mensaje) {
    if (!mensajeFormularioInformacionLaboral) {
        return;
    }

    mensajeFormularioInformacionLaboral.textContent = mensaje;
    mensajeFormularioInformacionLaboral.hidden = false;
}

function limpiarMensajeFormulario() {
    if (!mensajeFormularioInformacionLaboral) {
        return;
    }

    mensajeFormularioInformacionLaboral.textContent = '';
    mensajeFormularioInformacionLaboral.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/

function obtenerInformacionLaboralPorId(id) {
    return informacionesLaborales.find(
        (registro) =>
            Number(registro.id) === Number(id)
    ) ?? null;
}

function obtenerValoresUnicos(valores) {
    return [...new Set(
        valores
            .map((valor) => String(valor ?? '').trim())
            .filter((valor) => valor !== '')
    )].sort(
        (a, b) => a.localeCompare(
            b,
            'es',
            {
                sensitivity: 'base'
            }
        )
    );
}

function limitarRuc(evento) {
    evento.target.value = String(
        evento.target.value ?? ''
    )
        .replace(/\D/g, '')
        .slice(0, 11);
}

async function leerRespuestaJson(respuesta) {
    const texto = await respuesta.text();

    try {
        return JSON.parse(texto);
    } catch {
        throw new Error(
            'El servidor devolvió una respuesta no válida.'
        );
    }
}

function normalizarTexto(valor) {
    return String(valor ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim()
        .toLowerCase();
}

function escaparHtml(valor) {
    return String(valor ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}