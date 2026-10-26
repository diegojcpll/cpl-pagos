'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Personas -- listado plano (catálogo maestro, sin maestro/detalle).
| Consume api/persona.php, que delega en App\Pagos\Services\PersonaService
| (Controller -> Service -> Repository). Mismo motor de paginación que
| forma_pago.js/concepto_cobro.js.
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/pagos/administrar/personas`;

const registrosPersonas = [];

let personasFiltradasActuales = [];
let paginaActualPersonas = 1;
let registrosPorPaginaPersonas = 5;

let combosCargados = false;
let ubigeosDisponiblesPersona = [];

const tablaPersonasBody = document.getElementById('tablaPersonasBody');
const totalPersonas = document.getElementById('totalPersonas');
const resumenPersonas = document.getElementById('resumenPersonas');
const buscarPersonaInput = document.getElementById('buscarPersona');
const filtrarEstadoPersonaSelect = document.getElementById('filtrarEstadoPersona');
const btnLimpiarFiltrosPersona = document.getElementById('btnLimpiarFiltrosPersona');
const registrosPorPaginaPersonasSelect = document.getElementById('registrosPorPaginaPersonas');
const registrosPorPaginaPersonasInferiorSelect = document.getElementById('registrosPorPaginaPersonasInferior');
const btnNuevaPersona = document.getElementById('btnNuevaPersona');

const vistaListaPersonas = document.getElementById('vistaListaPersonas');
const vistaFormularioPersona = document.getElementById('vistaFormularioPersona');
const btnVolverListaPersonas = document.getElementById('btnVolverListaPersonas');
const tituloVistaFormularioPersona = document.getElementById('tituloVistaFormularioPersona');
const formPersona = document.getElementById('formPersona');
const personaId = document.getElementById('personaId');
const personaTipoPersona = document.getElementById('personaTipoPersona');
const personaTipoDocumento = document.getElementById('personaTipoDocumento');
const personaNroDocumento = document.getElementById('personaNroDocumento');
const personaGenero = document.getElementById('personaGenero');
const personaFechaNacimiento = document.getElementById('personaFechaNacimiento');
const personaApePaterno = document.getElementById('personaApePaterno');
const personaApeMaterno = document.getElementById('personaApeMaterno');
const personaNombres = document.getElementById('personaNombres');
const personaRazonSocial = document.getElementById('personaRazonSocial');
const personaNacionalidad = document.getElementById('personaNacionalidad');
const personaUbigeoId = document.getElementById('personaUbigeoId');
const personaDepartamento = document.getElementById('personaDepartamento');
const personaProvincia = document.getElementById('personaProvincia');
const personaDistrito = document.getElementById('personaDistrito');
const personaDireccion = document.getElementById('personaDireccion');
const personaTelefono = document.getElementById('personaTelefono');
const personaCelular = document.getElementById('personaCelular');
const personaEmail = document.getElementById('personaEmail');
const textoBtnGuardarPersona = document.getElementById('textoBtnGuardarPersona');
const btnGuardarPersona = document.getElementById('btnGuardarPersona');
const iconoBtnGuardarPersona = document.getElementById('iconoBtnGuardarPersona');
const mensajeFormularioPersona = document.getElementById('mensajeFormularioPersona');

const CAMPOS_CON_ERROR = {
    per_tipo_persona: [personaTipoPersona, document.getElementById('errorPersonaTipoPersona')],
    tipo_dociden_id: [personaTipoDocumento, document.getElementById('errorPersonaTipoDocumento')],
    per_nro_dociden: [personaNroDocumento, document.getElementById('errorPersonaNroDocumento')],
    per_genero: [personaGenero, document.getElementById('errorPersonaGenero')],
    per_fecha_nacimiento: [personaFechaNacimiento, document.getElementById('errorPersonaFechaNacimiento')],
    per_ape_paterno: [personaApePaterno, document.getElementById('errorPersonaApePaterno')],
    per_ape_materno: [personaApeMaterno, document.getElementById('errorPersonaApeMaterno')],
    per_nombres: [personaNombres, document.getElementById('errorPersonaNombres')],
    per_razon_social: [personaRazonSocial, document.getElementById('errorPersonaRazonSocial')],
    per_email: [personaEmail, document.getElementById('errorPersonaEmail')],
    per_telefono: [document.getElementById('personaTelefono'), document.getElementById('errorPersonaTelefono')],
    per_celular: [document.getElementById('personaCelular'), document.getElementById('errorPersonaCelular')],
};

const modalEstadoPersona = document.getElementById('modalEstadoPersona');
const descripcionModalEstadoPersona = document.getElementById('descripcionModalEstadoPersona');
const personaEstadoId = document.getElementById('personaEstadoId');
const mensajeEstadoPersona = document.getElementById('mensajeEstadoPersona');
const btnConfirmarEstadoPersona = document.getElementById('btnConfirmarEstadoPersona');
const textoBtnConfirmarEstadoPersona = document.getElementById('textoBtnConfirmarEstadoPersona');

const modalEliminarPersona = document.getElementById('modalEliminarPersona');
const descripcionModalEliminarPersona = document.getElementById('descripcionModalEliminarPersona');
const personaEliminarId = document.getElementById('personaEliminarId');
const mensajeEliminarPersona = document.getElementById('mensajeEliminarPersona');
const btnConfirmarEliminarPersona = document.getElementById('btnConfirmarEliminarPersona');
const textoBtnConfirmarEliminarPersona = document.getElementById('textoBtnConfirmarEliminarPersona');

let focoAntesModalPersona = null;

inicializarPersonas();

function inicializarPersonas() {
    cargarPersonas();
    configurarEventosPersona();
}

function configurarEventosPersona() {
    document.addEventListener('click', controlarClickPaginacionPersonas);

    buscarPersonaInput?.addEventListener('input', () => {
        paginaActualPersonas = 1;
        aplicarFiltrosPersona();
    });

    filtrarEstadoPersonaSelect?.addEventListener('change', () => {
        paginaActualPersonas = 1;
        aplicarFiltrosPersona();
    });

    btnLimpiarFiltrosPersona?.addEventListener('click', limpiarFiltrosPersona);
    registrosPorPaginaPersonasSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaPersonas);
    registrosPorPaginaPersonasInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaPersonas);

    btnNuevaPersona?.addEventListener('click', abrirModalNuevaPersona);
    btnVolverListaPersonas?.addEventListener('click', cerrarModalPersona);
    document.getElementById('btnCancelarPersona')?.addEventListener('click', cerrarModalPersona);

    personaDepartamento?.addEventListener('change', cargarProvinciasPersona);
    personaProvincia?.addEventListener('change', cargarDistritosPersona);
    personaDistrito?.addEventListener('change', actualizarUbigeoSeleccionadoPersona);

    formPersona?.addEventListener('submit', manejarSubmitPersona);
    personaTipoPersona?.addEventListener('change', () => ajustarPorTipoPersona(true));
    window.cplDocumento?.vincular(personaTipoDocumento, personaNroDocumento);
    Object.values(CAMPOS_CON_ERROR).forEach(([campo]) => {
        campo?.addEventListener('input', () => campo.classList.remove('is-invalid'));
        campo?.addEventListener('change', () => campo.classList.remove('is-invalid'));
    });

    document.getElementById('btnCerrarModalEstadoPersona')?.addEventListener('click', cerrarModalEstadoPersona);
    document.getElementById('btnCancelarEstadoPersona')?.addEventListener('click', cerrarModalEstadoPersona);
    btnConfirmarEstadoPersona?.addEventListener('click', confirmarCambioEstadoPersona);
    modalEstadoPersona?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="estado-persona"]')) cerrarModalEstadoPersona();
    });

    document.getElementById('btnCerrarModalEliminarPersona')?.addEventListener('click', cerrarModalEliminarPersona);
    document.getElementById('btnCancelarEliminarPersona')?.addEventListener('click', cerrarModalEliminarPersona);
    btnConfirmarEliminarPersona?.addEventListener('click', confirmarEliminacionPersona);
    modalEliminarPersona?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="eliminar-persona"]')) cerrarModalEliminarPersona();
    });

    document.addEventListener('click', (evento) => {
        const accion = evento.target.closest('[data-action]');
        if (!accion) return;

        const id = Number(accion.dataset.id);
        const tipoAccion = accion.dataset.action;

        if (tipoAccion === 'editar-persona') {
            abrirModalEditarPersona(id);
        } else if (tipoAccion === 'estado-persona') {
            abrirModalEstadoPersona(id);
        } else if (tipoAccion === 'eliminar-persona') {
            abrirModalEliminarPersona(id);
        }
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key !== 'Escape') return;

        if (modalEliminarPersona && !modalEliminarPersona.hidden) {
            cerrarModalEliminarPersona();
            return;
        }
        if (modalEstadoPersona && !modalEstadoPersona.hidden) {
            cerrarModalEstadoPersona();
        }
        // La vista de formulario (antes modal) ya no se cierra con Escape
        // -- mismo criterio que informacion_laboral.js/sanciones.js: al
        // ser pantalla completa y no una superposición, cerrarla sin
        // querer perdería los datos ya digitados.
    });
}

/*
|--------------------------------------------------------------------------
| Carga y filtros
|--------------------------------------------------------------------------
*/

async function cargarPersonas() {
    mostrarEstadoCargaPersonas();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar`, {
            headers: {Accept: 'application/json'},
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar las personas.');
        }

        registrosPersonas.length = 0;
        (Array.isArray(resultado.data) ? resultado.data : []).forEach((item) => registrosPersonas.push(item));
        aplicarFiltrosPersona();
    } catch (error) {
        console.error('Error al cargar personas:', error);
        mostrarEstadoErrorPersonas(error.message || 'No se pudieron cargar las personas.');
    }
}

function limpiarFiltrosPersona() {
    if (buscarPersonaInput) buscarPersonaInput.value = '';
    if (filtrarEstadoPersonaSelect) filtrarEstadoPersonaSelect.value = '';

    paginaActualPersonas = 1;
    aplicarFiltrosPersona();
}

function aplicarFiltrosPersona() {
    const textoBusqueda = normalizarTexto(buscarPersonaInput?.value ?? '');
    const estadoSeleccionado = String(filtrarEstadoPersonaSelect?.value ?? '');

    personasFiltradasActuales = registrosPersonas.filter((registro) => {
        const texto = normalizarTexto(`${registro.per_nro_dociden} ${registro.nombre_texto}`);
        const coincideBusqueda = textoBusqueda === '' || texto.includes(textoBusqueda);
        const coincideEstado = estadoSeleccionado === '' || String(registro.per_estado) === estadoSeleccionado;
        return coincideBusqueda && coincideEstado;
    });

    const totalPaginas = obtenerTotalPaginasPersonas();
    if (paginaActualPersonas > totalPaginas) {
        paginaActualPersonas = Math.max(totalPaginas, 1);
    }

    renderizarPaginaPersonas();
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
| Paginación (mismo motor que forma_pago.js)
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaPersonas(evento) {
    const valor = String(evento?.target?.value ?? registrosPorPaginaPersonasSelect?.value ?? 'todos');

    registrosPorPaginaPersonas = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaPersonasSelect) registrosPorPaginaPersonasSelect.value = valor;
    if (registrosPorPaginaPersonasInferiorSelect) registrosPorPaginaPersonasInferiorSelect.value = valor;

    paginaActualPersonas = 1;
    renderizarPaginaPersonas();
}

function renderizarPaginaPersonas() {
    const totalResultados = personasFiltradasActuales.length;
    const totalPaginas = obtenerTotalPaginasPersonas();

    if (paginaActualPersonas > totalPaginas) {
        paginaActualPersonas = Math.max(totalPaginas, 1);
    }

    let registrosPagina = personasFiltradasActuales;

    if (registrosPorPaginaPersonas !== 'todos') {
        const limite = Number(registrosPorPaginaPersonas);
        const inicio = (paginaActualPersonas - 1) * limite;
        registrosPagina = personasFiltradasActuales.slice(inicio, inicio + limite);
    }

    renderizarPersonas(registrosPagina);
    actualizarContadoresPersonas(totalResultados, registrosPersonas.length);
    renderizarPaginacionPersonas(totalPaginas);
}

function obtenerTotalPaginasPersonas() {
    if (registrosPorPaginaPersonas === 'todos') return 1;

    const limite = Number(registrosPorPaginaPersonas);
    if (limite <= 0) return 1;

    return Math.max(1, Math.ceil(personasFiltradasActuales.length / limite));
}

function cambiarPaginaPersonas(pagina) {
    const totalPaginas = obtenerTotalPaginasPersonas();
    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualPersonas) return;

    paginaActualPersonas = pagina;
    renderizarPaginaPersonas();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({behavior: 'smooth', block: 'start'});
}

function renderizarPaginacionPersonas(totalPaginas) {
    const contenedorSuperior = document.getElementById('paginacionPersonasSuperior');
    const contenedorInferior = document.getElementById('paginacionPersonasInferior');
    const html = crearControlesPaginacionPersonas(totalPaginas);

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionPersonas(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesPersonas(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActualPersonas;

        return `<button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}" data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}>${pagina}</button>`;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualPersonas - 1}" aria-label="Página anterior" title="Página anterior" ${paginaActualPersonas <= 1 ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>
        ${botones}
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualPersonas + 1}" aria-label="Página siguiente" title="Página siguiente" ${paginaActualPersonas >= paginasDisponibles ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
    `;
}

function obtenerPaginasVisiblesPersonas(totalPaginas) {
    if (totalPaginas <= 5) {
        return Array.from({length: totalPaginas}, (_, indice) => indice + 1);
    }
    if (paginaActualPersonas <= 3) return [1, 2, 3, '...', totalPaginas];
    if (paginaActualPersonas >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    return [1, '...', paginaActualPersonas, '...', totalPaginas];
}

function controlarClickPaginacionPersonas(evento) {
    const boton = evento.target.closest('[data-pagination-page]');
    if (!boton || boton.disabled) return;
    cambiarPaginaPersonas(Number(boton.dataset.paginationPage));
}

function actualizarContadoresPersonas(cantidadFiltrada, cantidadTotal) {
    if (totalPersonas) {
        totalPersonas.textContent = cantidadFiltrada === 1
            ? 'Se encontró 1 persona.'
            : `Se encontraron ${cantidadFiltrada} personas.`;
    }

    if (!resumenPersonas) return;

    if (cantidadFiltrada === 0) {
        resumenPersonas.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaPersonas === 'todos') {
        resumenPersonas.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaPersonas);
    const inicio = (paginaActualPersonas - 1) * limite + 1;
    const fin = Math.min(paginaActualPersonas * limite, cantidadFiltrada);
    resumenPersonas.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

/*
|--------------------------------------------------------------------------
| Render de filas
|--------------------------------------------------------------------------
*/

const TEXTO_TIPO_PERSONA = {N: 'Natural', C: 'colegiado', E: 'Jurídica'};

function mostrarEstadoCargaPersonas() {
    if (tablaPersonasBody) {
        tablaPersonasBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando personas...</span>
                </td>
            </tr>
        `;
    }
    if (totalPersonas) totalPersonas.textContent = 'Consultando personas...';
    if (resumenPersonas) resumenPersonas.textContent = 'Cargando registros...';
}

function mostrarEstadoErrorPersonas(mensaje) {
    if (tablaPersonasBody) {
        tablaPersonasBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-regular fa-circle-xmark" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }
    if (totalPersonas) totalPersonas.textContent = 'Error al consultar personas';
    if (resumenPersonas) resumenPersonas.textContent = 'No se pudo cargar la información.';
}

function renderizarPersonas(registros) {
    if (!tablaPersonasBody) return;

    if (registros.length === 0) {
        tablaPersonasBody.innerHTML = `
            <tr>
                <td colspan="7" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron personas.</span>
                </td>
            </tr>
        `;
        return;
    }

    tablaPersonasBody.innerHTML = registros.map((registro) => crearFilaPersona(registro)).join('');
}

function crearFilaPersona(registro) {
    const activo = String(registro.per_estado) === '1';
    const accionEstado = activo ? 'Desactivar' : 'Activar';
    const iconoEstado = activo ? 'fa-solid fa-ban' : 'fa-solid fa-check';
    const claseEstado = activo ? 'status-badge--active' : 'status-badge--inactive';
    const nombre = escaparHtml(registro.nombre_texto || '-');
    const tipo = TEXTO_TIPO_PERSONA[registro.per_tipo_persona] || '-';

    return `
        <tr>
            <td class="column-id">${registro.per_id}</td>
            <td class="category-name">${nombre}</td>
            <td>${escaparHtml(registro.documento_texto || '-')}</td>
            <td>${escaparHtml(tipo)}</td>
            <td>${escaparHtml(registro.per_celular || '-')}</td>
            <td><span class="status-badge ${claseEstado}">${activo ? 'Activo' : 'Inactivo'}</span></td>
            <td class="column-actions">
                <div class="row-actions row-actions--inline">
                    <button type="button" class="row-actions-button" data-action="editar-persona" data-id="${registro.per_id}" title="Editar persona" aria-label="Editar ${nombre}">
                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="row-actions-button ${activo ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}" data-action="estado-persona" data-id="${registro.per_id}" title="${accionEstado}" aria-label="${accionEstado} ${nombre}">
                        <i class="${iconoEstado}" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar-persona" data-id="${registro.per_id}" title="Eliminar persona" aria-label="Eliminar ${nombre}">
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    </button>
                </div>
            </td>
        </tr>
    `;
}

/*
|--------------------------------------------------------------------------
| Combos del formulario (tipos de documento, nacionalidades, ubigeos)
|--------------------------------------------------------------------------
*/

async function asegurarCombosCargadosPersona() {
    if (combosCargados) return;

    try {
        const respuesta = await fetch(`${API_URL}?action=catalogos`, {
            headers: {Accept: 'application/json'},
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los catálogos.');
        }

        const tiposDocumento = Array.isArray(resultado.data?.tipos_documento) ? resultado.data.tipos_documento : [];
        const nacionalidades = Array.isArray(resultado.data?.nacionalidades) ? resultado.data.nacionalidades : [];
        ubigeosDisponiblesPersona = Array.isArray(resultado.data?.ubigeos) ? resultado.data.ubigeos : [];

        combosCargados = true;

        if (personaTipoDocumento) {
            personaTipoDocumento.innerHTML = '<option value="">Selecciona el tipo</option>'
                + tiposDocumento.map((t) => `<option value="${escaparHtml(t.tipo_dociden_id)}">${escaparHtml(t.tipo_dociden_nombre)}</option>`).join('');
        }

        if (personaNacionalidad) {
            personaNacionalidad.innerHTML = '<option value="">Sin especificar</option>'
                + nacionalidades.map((n) => `<option value="${escaparHtml(n)}">${escaparHtml(n)}</option>`).join('');
        }

        llenarSelectorDepartamentosPersona();
    } catch (error) {
        console.error('Error al cargar los catálogos del formulario:', error);
        mostrarMensajeFormularioPersona('No se pudieron cargar los catálogos del formulario. Intenta nuevamente.');
    }
}

/*
|--------------------------------------------------------------------------
| Selección de ubicación en cascada (Departamento -> Provincia -> Distrito)
|--------------------------------------------------------------------------
*/

function obtenerValoresUnicosPersona(valores) {
    return [...new Set(
        valores.map((valor) => String(valor ?? '').trim()).filter((valor) => valor !== '')
    )].sort((a, b) => a.localeCompare(b, 'es', {sensitivity: 'base'}));
}

function llenarSelectorDepartamentosPersona() {
    if (!personaDepartamento) return;

    const departamentos = obtenerValoresUnicosPersona(
        ubigeosDisponiblesPersona.map((u) => u.departamento)
    );

    personaDepartamento.innerHTML = `
        <option value="">Selecciona un departamento</option>
        ${departamentos.map((d) => `<option value="${escaparHtml(d)}">${escaparHtml(d)}</option>`).join('')}
    `;

    reiniciarSelectorProvinciaPersona();
    reiniciarSelectorDistritoPersona();
}

function cargarProvinciasPersona() {
    const departamento = String(personaDepartamento?.value ?? '');

    reiniciarSelectorProvinciaPersona();
    reiniciarSelectorDistritoPersona();
    limpiarUbigeoSeleccionadoPersona();

    if (departamento === '' || !personaProvincia) return;

    const provincias = obtenerValoresUnicosPersona(
        ubigeosDisponiblesPersona
            .filter((u) => u.departamento === departamento)
            .map((u) => u.provincia)
    );

    personaProvincia.innerHTML = `
        <option value="">Selecciona una provincia</option>
        ${provincias.map((p) => `<option value="${escaparHtml(p)}">${escaparHtml(p)}</option>`).join('')}
    `;

    personaProvincia.disabled = false;
}

function cargarDistritosPersona() {
    const departamento = String(personaDepartamento?.value ?? '');
    const provincia = String(personaProvincia?.value ?? '');

    reiniciarSelectorDistritoPersona();
    limpiarUbigeoSeleccionadoPersona();

    if (departamento === '' || provincia === '' || !personaDistrito) return;

    const distritos = ubigeosDisponiblesPersona.filter(
        (u) => u.departamento === departamento && u.provincia === provincia
    );

    personaDistrito.innerHTML = `
        <option value="">Selecciona un distrito</option>
        ${distritos.map((u) => `<option value="${escaparHtml(u.id)}">${escaparHtml(u.distrito)}</option>`).join('')}
    `;

    personaDistrito.disabled = false;
}

function actualizarUbigeoSeleccionadoPersona() {
    if (!personaUbigeoId) return;

    personaUbigeoId.value = String(personaDistrito?.value ?? '');
}

function reiniciarSelectorProvinciaPersona() {
    if (!personaProvincia) return;

    personaProvincia.innerHTML = '<option value="">Selecciona una provincia</option>';
    personaProvincia.disabled = true;
}

function reiniciarSelectorDistritoPersona() {
    if (!personaDistrito) return;

    personaDistrito.innerHTML = '<option value="">Selecciona un distrito</option>';
    personaDistrito.disabled = true;
}

function limpiarUbigeoSeleccionadoPersona() {
    if (personaUbigeoId) personaUbigeoId.value = '';
}

/*
 * Reconstruye la cascada al editar: la API solo trae el ubigeo_id
 * guardado, así que se busca en el catálogo ya cargado para saber su
 * departamento/provincia y poder preseleccionarlos en orden (igual
 * criterio que seleccionarUbigeoRegistro en informacion_laboral.js).
 */
function seleccionarUbigeoPersona(ubigeoId) {
    limpiarUbigeoSeleccionadoPersona();
    reiniciarSelectorProvinciaPersona();
    reiniciarSelectorDistritoPersona();

    if (personaDepartamento) personaDepartamento.value = '';

    if (!ubigeoId) return;

    const ubigeo = ubigeosDisponiblesPersona.find((u) => String(u.id) === String(ubigeoId));

    if (!ubigeo) return;

    if (personaDepartamento) personaDepartamento.value = ubigeo.departamento;

    cargarProvinciasPersona();

    if (personaProvincia) personaProvincia.value = ubigeo.provincia;

    cargarDistritosPersona();

    if (personaDistrito) personaDistrito.value = ubigeo.id;

    actualizarUbigeoSeleccionadoPersona();
}

/*
|--------------------------------------------------------------------------
| Vista de formulario crear/editar (antes modal)
|--------------------------------------------------------------------------
*/

/**
 * Persona jurídica: se pide razón social y se oculta apellidos, nombres y género; su documento es el RUC.
 * Persona natural o colegiado: se piden apellidos y nombres y no aparece la razón social; el documento no es RUC.
 */
function ajustarPorTipoPersona(autoseleccionarDocumento = false) {
    const esJuridica = personaTipoPersona.value === 'E';
    const grupo = (campo) => campo?.closest('.maintenance-form__group');

    [personaApePaterno, personaApeMaterno, personaNombres, personaGenero, personaFechaNacimiento].forEach((campo) => {
        const g = grupo(campo);
        if (g) g.hidden = esJuridica;
    });

    const grupoRazon = grupo(personaRazonSocial);
    if (grupoRazon) grupoRazon.hidden = !esJuridica;

    if (!autoseleccionarDocumento || !personaTipoDocumento) return;

    const opciones = Array.from(personaTipoDocumento.options);
    const esRuc = (o) => /ruc|contribuyente/i.test(o.textContent);
    const ruc = opciones.find(esRuc);

    if (esJuridica && ruc && personaTipoDocumento.value !== ruc.value) {
        personaTipoDocumento.value = ruc.value;
        personaTipoDocumento.dispatchEvent(new Event('change', {bubbles: true}));
    } else if (!esJuridica && ruc && personaTipoDocumento.value === ruc.value) {
        personaTipoDocumento.value = '';
        personaTipoDocumento.dispatchEvent(new Event('change', {bubbles: true}));
    }
}

async function abrirModalNuevaPersona() {
    if (!vistaFormularioPersona || !formPersona) return;

    focoAntesModalPersona = document.activeElement;

    await asegurarCombosCargadosPersona();

    formPersona.reset();
    limpiarErroresPersona();

    personaId.value = '';
    personaTipoPersona.value = 'N';
    ajustarPorTipoPersona();
    seleccionarUbigeoPersona('');
    if (tituloVistaFormularioPersona) tituloVistaFormularioPersona.textContent = 'Nueva persona';
    cambiarEstadoBotonGuardarPersona(false);

    mostrarModalPersona();
}

async function abrirModalEditarPersona(id) {
    const registro = registrosPersonas.find((p) => Number(p.per_id) === id);
    if (!registro || !vistaFormularioPersona || !formPersona) return;

    focoAntesModalPersona = document.activeElement;

    await asegurarCombosCargadosPersona();

    formPersona.reset();
    limpiarErroresPersona();

    personaId.value = String(registro.per_id);
    personaTipoPersona.value = registro.per_tipo_persona || 'N';
    asegurarOpcionSeleccionadaPersona(personaTipoDocumento, registro.tipo_dociden_id);
    personaTipoDocumento.value = registro.tipo_dociden_id || '';
    personaNroDocumento.value = registro.per_nro_dociden || '';
    personaGenero.value = registro.per_genero || '';
    personaFechaNacimiento.value = registro.per_fecha_nacimiento || '';
    personaApePaterno.value = registro.per_ape_paterno || '';
    personaApeMaterno.value = registro.per_ape_materno || '';
    personaNombres.value = registro.per_nombres || '';
    personaRazonSocial.value = registro.per_razon_social || '';
    ajustarPorTipoPersona();
    asegurarOpcionSeleccionadaPersona(personaNacionalidad, registro.nac_nombre);
    personaNacionalidad.value = registro.nac_nombre || '';
    seleccionarUbigeoPersona(registro.ubigeo_id);
    personaDireccion.value = registro.per_direccion || '';
    personaTelefono.value = registro.per_telefono || '';
    personaCelular.value = registro.per_celular || '';
    personaEmail.value = registro.per_email || '';

    if (tituloVistaFormularioPersona) tituloVistaFormularioPersona.textContent = 'Editar persona';
    cambiarEstadoBotonGuardarPersona(false);

    mostrarModalPersona();
}

function asegurarOpcionSeleccionadaPersona(select, valor) {
    if (!select || !valor) return;

    const yaExiste = Array.from(select.options).some((opcion) => opcion.value === String(valor));
    if (yaExiste) return;

    const opcion = document.createElement('option');
    opcion.value = String(valor);
    opcion.textContent = `${valor} (inactivo)`;
    select.appendChild(opcion);
}

function mostrarModalPersona() {
    if (!vistaListaPersonas || !vistaFormularioPersona) return;

    vistaListaPersonas.hidden = true;
    vistaFormularioPersona.hidden = false;
    window.scrollTo({top: 0, behavior: 'smooth'});

    window.setTimeout(() => personaTipoPersona?.focus(), 0);
}

function cerrarModalPersona() {
    if (!vistaListaPersonas || !vistaFormularioPersona) return;

    vistaFormularioPersona.hidden = true;
    vistaListaPersonas.hidden = false;

    if (focoAntesModalPersona instanceof HTMLElement) {
        focoAntesModalPersona.focus();
    }
}

async function manejarSubmitPersona(evento) {
    evento.preventDefault();
    limpiarErroresPersona();

    const payload = {
        per_id: Number(personaId.value || 0),
        tipo_persona: personaTipoPersona.value,
        tipo_dociden_id: personaTipoDocumento.value,
        nro_dociden: personaNroDocumento.value.trim(),
        genero: personaGenero.value,
        fecha_nacimiento: personaFechaNacimiento.value,
        ape_paterno: personaApePaterno.value.replace(/\s+/g, ' ').trim(),
        ape_materno: personaApeMaterno.value.replace(/\s+/g, ' ').trim(),
        nombres: personaNombres.value.replace(/\s+/g, ' ').trim(),
        razon_social: personaRazonSocial.value.replace(/\s+/g, ' ').trim(),
        nacionalidad: personaNacionalidad.value,
        ubigeo_id: String(personaUbigeoId?.value ?? ''),
        direccion: personaDireccion.value.trim(),
        telefono: personaTelefono.value.trim(),
        celular: personaCelular.value.trim(),
        email: personaEmail.value.trim()
    };

    let formularioValido = true;

    if (payload.tipo_dociden_id === '') {
        mostrarErrorCampoPersona('tipo_dociden_id', 'Selecciona el tipo de documento.');
        formularioValido = false;
    }

    if (payload.nro_dociden === '') {
        mostrarErrorCampoPersona('per_nro_dociden', 'Ingresa el número de documento.');
        formularioValido = false;
    } else if (payload.tipo_dociden_id !== '') {
        const errorDocumento = window.cplDocumento ? window.cplDocumento.validar(payload.tipo_dociden_id, payload.nro_dociden) : null;
        if (errorDocumento) {
            mostrarErrorCampoPersona('per_nro_dociden', errorDocumento);
            formularioValido = false;
        }
    }

    if (payload.tipo_persona === 'E') {
        if (payload.razon_social === '') {
            mostrarErrorCampoPersona('per_razon_social', 'Ingresa la razón social.');
            formularioValido = false;
        }
    } else {
        // Nombres y ambos apellidos obligatorios, solo letras (las mismas reglas que PersonaValidator)
        const soloLetras = /^\p{L}[\p{L}\p{M}\s'.\-]*$/u;
        [['per_ape_paterno', payload.ape_paterno, 'el apellido paterno'],
         ['per_ape_materno', payload.ape_materno, 'el apellido materno'],
         ['per_nombres', payload.nombres, 'los nombres']].forEach(([clave, valor, etiqueta]) => {
            if (valor === '') {
                mostrarErrorCampoPersona(clave, `Ingresa ${etiqueta}.`);
                formularioValido = false;
            } else if (valor.length < 2 || !soloLetras.test(valor)) {
                mostrarErrorCampoPersona(clave, 'Solo se permiten letras, espacios, apóstrofo, guion y punto (mínimo 2).');
                formularioValido = false;
            }
        });
    }

    if (payload.telefono !== '') {
        const digitos = payload.telefono.replace(/\D/g, '');
        if (!/^[0-9+()\s\-]+$/.test(payload.telefono) || digitos.length < 6 || digitos.length > 15) {
            mostrarErrorCampoPersona('per_telefono', 'Ingresa un teléfono válido (de 6 a 15 dígitos).');
            formularioValido = false;
        }
    }
    if (payload.celular !== '' && !/^(\+?51)?9\d{8}$/.test(payload.celular.replace(/[\s\-]/g, ''))) {
        mostrarErrorCampoPersona('per_celular', 'Ingresa un celular válido: 9 dígitos que empiecen con 9.');
        formularioValido = false;
    }

    if (payload.tipo_persona !== 'E') {
        const hoy = new Date().toISOString().slice(0, 10);
        if (payload.fecha_nacimiento === '') {
            mostrarErrorCampoPersona('per_fecha_nacimiento', 'Ingresa la fecha de nacimiento.');
            formularioValido = false;
        } else if (payload.fecha_nacimiento > hoy) {
            mostrarErrorCampoPersona('per_fecha_nacimiento', 'La fecha de nacimiento no puede ser futura.');
            formularioValido = false;
        }
    }

    if (payload.email !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(payload.email)) {
        mostrarErrorCampoPersona('per_email', 'Ingresa un correo electrónico válido.');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormularioPersona('Revisa los campos señalados.');
        return;
    }

    cambiarEstadoBotonGuardarPersona(true);

    try {
        const accion = payload.per_id > 0 ? 'actualizar' : 'crear';
        const respuesta = await fetch(`${API_URL}?action=${accion}`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', Accept: 'application/json'},
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApiPersona(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudo guardar la persona.');
        }

        cerrarModalPersona();
        await cargarPersonas();
    } catch (error) {
        console.error('Error al guardar la persona:', error);
        mostrarMensajeFormularioPersona(error.message || 'No se pudo guardar la persona.');
    } finally {
        cambiarEstadoBotonGuardarPersona(false);
    }
}

function mostrarErroresApiPersona(errors) {
    Object.entries(errors).forEach(([campo, mensaje]) => mostrarErrorCampoPersona(campo, mensaje));
}

function mostrarErrorCampoPersona(campo, mensaje) {
    const par = CAMPOS_CON_ERROR[campo];
    if (!par) return;

    const [input, contenedorError] = par;
    input?.classList.add('is-invalid');
    if (contenedorError) contenedorError.textContent = mensaje;
}

function limpiarErroresPersona() {
    Object.values(CAMPOS_CON_ERROR).forEach(([input, contenedorError]) => {
        input?.classList.remove('is-invalid');
        if (contenedorError) contenedorError.textContent = '';
    });

    if (mensajeFormularioPersona) {
        mensajeFormularioPersona.textContent = '';
        mensajeFormularioPersona.hidden = true;
    }
}

function mostrarMensajeFormularioPersona(mensaje) {
    if (!mensajeFormularioPersona) return;
    mensajeFormularioPersona.textContent = mensaje;
    mensajeFormularioPersona.hidden = false;
}

function cambiarEstadoBotonGuardarPersona(guardando) {
    if (!btnGuardarPersona) return;

    btnGuardarPersona.disabled = guardando;

    // Texto fijo ("Aceptar"): ya sea crear o editar lo dice el título de
    // la vista, así que el botón no repite el nombre de la persona.
    const texto = guardando ? 'Guardando...' : 'Aceptar';
    if (textoBtnGuardarPersona) textoBtnGuardarPersona.textContent = texto;
    btnGuardarPersona.setAttribute('title', texto);
    if (iconoBtnGuardarPersona) {
        iconoBtnGuardarPersona.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Modal cambiar estado
|--------------------------------------------------------------------------
*/

function abrirModalEstadoPersona(id) {
    const registro = registrosPersonas.find((p) => Number(p.per_id) === id);
    if (!registro || !modalEstadoPersona) return;

    const activo = String(registro.per_estado) === '1';

    personaEstadoId.value = String(registro.per_id);
    descripcionModalEstadoPersona.textContent = activo
        ? `¿Deseas desactivar a "${registro.nombre_texto}"?`
        : `¿Deseas activar a "${registro.nombre_texto}"?`;

    if (textoBtnConfirmarEstadoPersona) {
        textoBtnConfirmarEstadoPersona.textContent = activo ? 'Desactivar' : 'Activar';
    }

    limpiarMensajeEstadoPersona();
    modalEstadoPersona.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => btnConfirmarEstadoPersona?.focus(), 0);
}

function cerrarModalEstadoPersona(forzarCierre = false) {
    if (btnConfirmarEstadoPersona?.disabled && !forzarCierre) return;
    if (!modalEstadoPersona) return;

    modalEstadoPersona.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEstadoPersona();
    personaEstadoId.value = '';
}

async function confirmarCambioEstadoPersona() {
    const id = Number(personaEstadoId.value || 0);
    if (id <= 0) {
        mostrarMensajeEstadoPersona('No se pudo identificar el registro.');
        return;
    }

    limpiarMensajeEstadoPersona();
    cambiarEstadoBotonConfirmacionEstadoPersona(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=cambiar_estado`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', Accept: 'application/json'},
            credentials: 'same-origin',
            body: JSON.stringify({per_id: id})
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cambiar el estado de la persona.');
        }

        cerrarModalEstadoPersona(true);
        await cargarPersonas();
    } catch (error) {
        console.error('Error al cambiar el estado de la persona:', error);
        mostrarMensajeEstadoPersona(error.message || 'No se pudo cambiar el estado de la persona.');
    } finally {
        cambiarEstadoBotonConfirmacionEstadoPersona(false);
    }
}

function cambiarEstadoBotonConfirmacionEstadoPersona(procesando) {
    if (btnConfirmarEstadoPersona) btnConfirmarEstadoPersona.disabled = procesando;
}

function mostrarMensajeEstadoPersona(mensaje) {
    if (!mensajeEstadoPersona) return;
    mensajeEstadoPersona.textContent = mensaje;
    mensajeEstadoPersona.hidden = false;
}

function limpiarMensajeEstadoPersona() {
    if (!mensajeEstadoPersona) return;
    mensajeEstadoPersona.textContent = '';
    mensajeEstadoPersona.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Modal eliminar
|--------------------------------------------------------------------------
*/

function abrirModalEliminarPersona(id) {
    const registro = registrosPersonas.find((p) => Number(p.per_id) === id);
    if (!registro || !modalEliminarPersona) return;

    personaEliminarId.value = String(registro.per_id);
    descripcionModalEliminarPersona.textContent = `¿Deseas eliminar a "${registro.nombre_texto}"?`;

    limpiarMensajeEliminarPersona();
    modalEliminarPersona.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => btnConfirmarEliminarPersona?.focus(), 0);
}

function cerrarModalEliminarPersona(forzarCierre = false) {
    if (btnConfirmarEliminarPersona?.disabled && !forzarCierre) return;
    if (!modalEliminarPersona) return;

    modalEliminarPersona.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    limpiarMensajeEliminarPersona();
    personaEliminarId.value = '';
}

async function confirmarEliminacionPersona() {
    const id = Number(personaEliminarId.value || 0);
    if (id <= 0) {
        mostrarMensajeEliminarPersona('No se pudo identificar el registro.');
        return;
    }

    limpiarMensajeEliminarPersona();
    cambiarEstadoBotonEliminarPersona(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=eliminar`, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', Accept: 'application/json'},
            credentials: 'same-origin',
            body: JSON.stringify({per_id: id})
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo eliminar la persona.');
        }

        cerrarModalEliminarPersona(true);
        await cargarPersonas();
    } catch (error) {
        console.error('Error al eliminar la persona:', error);
        mostrarMensajeEliminarPersona(error.message || 'No se pudo eliminar la persona.');
    } finally {
        cambiarEstadoBotonEliminarPersona(false);
    }
}

function cambiarEstadoBotonEliminarPersona(procesando) {
    if (!btnConfirmarEliminarPersona) return;

    btnConfirmarEliminarPersona.disabled = procesando;

    if (textoBtnConfirmarEliminarPersona) {
        textoBtnConfirmarEliminarPersona.textContent = procesando ? 'Eliminando...' : 'Eliminar';
    }
}

function mostrarMensajeEliminarPersona(mensaje) {
    if (!mensajeEliminarPersona) return;
    mensajeEliminarPersona.textContent = mensaje;
    mensajeEliminarPersona.hidden = false;
}

function limpiarMensajeEliminarPersona() {
    if (!mensajeEliminarPersona) return;
    mensajeEliminarPersona.textContent = '';
    mensajeEliminarPersona.hidden = true;
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/
})();
