'use strict';
(function () {

/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
| La tabla ahora se pinta por AJAX (GET /portal-intranet/ambiente/listar), con
| filtro/búsqueda/paginación en el cliente -- mismo patrón que
| assets/js/colegiatura/colegiado/categorias.js. Los 2 modales (Nuevo/Editar
| Ambiente) y el toast propio de esta página no cambian de arquitectura,
| solo se adaptan para leer/refrescar contra este nuevo modelo de datos
| en vez de parsear el texto de la fila del DOM.
*/

let ambientes = [];

let ambientesFiltradosActuales = [];
let paginaActualAmbientes = 1;
let registrosPorPaginaAmbientes = 5;

// true si el usuario tiene al menos un permiso que agregue la columna
// "Acciones" -- usado para el colspan de las filas de carga/vacío/error.
const hayAccionesAmbiente = Boolean(
    ambientesPermissions?.canEdit
    || ambientesPermissions?.canDisable
    || ambientesPermissions?.canDelete
);

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaAmbientesBody = document.getElementById('tablaAmbientesBody');
const totalAmbientes = document.getElementById('totalAmbientes');
const resumenAmbientes = document.getElementById('resumenAmbientes');

const buscarAmbienteInput = document.getElementById('buscarAmbiente');
const filtrarEstadoAmbienteSelect = document.getElementById('filtrarEstadoAmbiente');
const btnLimpiarFiltrosAmbiente = document.getElementById('btnLimpiarFiltrosAmbiente');

const registrosPorPaginaAmbientesSelect = document.getElementById('registrosPorPaginaAmbientes');
const registrosPorPaginaAmbientesInferiorSelect = document.getElementById('registrosPorPaginaAmbientesInferior');

const paginacionAmbientesSuperior = document.getElementById('paginacionAmbientesSuperior');
const paginacionAmbientesInferior = document.getElementById('paginacionAmbientesInferior');

const btnNuevoAmbiente = document.getElementById('btnNuevoAmbiente');

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarAmbientes();

async function iniciarAmbientes() {
    configurarEventosAmbiente();
    await cargarAmbientes();
}

function configurarEventosAmbiente() {
    document.addEventListener('click', controlarClickPaginacionAmbientes);
    document.addEventListener('click', controlarClickDocumentoAmbiente);
    document.addEventListener('keydown', controlarTecladoAmbiente);

    buscarAmbienteInput?.addEventListener('input', () => {
        paginaActualAmbientes = 1;
        aplicarFiltrosAmbiente();
    });

    filtrarEstadoAmbienteSelect?.addEventListener('change', () => {
        paginaActualAmbientes = 1;
        aplicarFiltrosAmbiente();
    });

    btnLimpiarFiltrosAmbiente?.addEventListener('click', limpiarFiltrosAmbiente);

    registrosPorPaginaAmbientesSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaAmbientes);
    registrosPorPaginaAmbientesInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaAmbientes);

    btnNuevoAmbiente?.addEventListener('click', abrirModalNuevoAmbiente);

    document.getElementById('btnCerrarModalNuevoAmbiente')?.addEventListener('click', cerrarModalNuevoAmbiente);
    document.getElementById('btnCerrarModalEditarAmbiente')?.addEventListener('click', cerrarModalEditar);
    document.getElementById('btnCancelarNuevoAmbiente')?.addEventListener('click', cerrarModalNuevoAmbiente);
    document.getElementById('btnCrearAmbiente')?.addEventListener('click', crearNuevoAmbiente);
    document.getElementById('btnCancelarEditarAmbiente')?.addEventListener('click', cerrarModalEditar);
    document.getElementById('btnGuardarEditarAmbiente')?.addEventListener('click', guardarEdicionAmbiente);

    // Antes onclick="event.stopPropagation()" en el HTML: evita que un
    // click dentro del cuadro del modal se confunda con un click en el
    // fondo (el mismo listener de fondo no llegó a agregarse en esta
    // página, pero se mantiene por si algo lo asume).
    document.querySelectorAll('.ambiente-modal').forEach((caja) => {
        caja.addEventListener('click', (evento) => evento.stopPropagation());
    });

    document.querySelectorAll('#modal-nuevo-ambiente input, #modal-nuevo-ambiente select').forEach((input) => {
        input.addEventListener('input', () => limpiarErrorCampo(input));
        input.addEventListener('change', () => limpiarErrorCampo(input));
    });

    document.querySelectorAll('#modal-editar-ambiente input, #modal-editar-ambiente select').forEach((input) => {
        input.addEventListener('input', () => limpiarErrorCampo(input));
        input.addEventListener('change', () => limpiarErrorCampo(input));
    });
}

function controlarTecladoAmbiente(evento) {
    if (evento.key === 'Escape') {
        cerrarModalNuevoAmbiente();
        cerrarModalEditar();
        cerrarToastAmbiente();
    }
}

/*
|--------------------------------------------------------------------------
| Consultar ambientes
|--------------------------------------------------------------------------
*/

async function cargarAmbientes() {
    mostrarEstadoCargaAmbientes();

    try {
        const endpoint = window.ambienteRoutes?.listar
            || `${window.basePath}/ambiente/listar`;

        const respuesta = await fetch(endpoint, {
            method: 'GET',
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los ambientes.');
        }

        ambientes = Array.isArray(resultado.data) ? resultado.data : [];

        aplicarFiltrosAmbiente();
    } catch (error) {
        console.error('Error al cargar los ambientes:', error);
        mostrarEstadoErrorAmbientes(error.message || 'No se pudieron cargar los ambientes.');
    }
}

function obtenerAmbientePorId(id) {
    return ambientes.find((ambiente) => Number(ambiente.id) === Number(id)) || null;
}

/*
|--------------------------------------------------------------------------
| Aplicar búsqueda y filtro
|--------------------------------------------------------------------------
*/

function aplicarFiltrosAmbiente() {
    const textoBusqueda = normalizarTexto(buscarAmbienteInput?.value ?? '');
    const estadoSeleccionado = String(filtrarEstadoAmbienteSelect?.value ?? '');

    ambientesFiltradosActuales = ambientes.filter((ambiente) => {
        const nombre = normalizarTexto(ambiente.nombre);

        const coincideBusqueda = textoBusqueda === '' || nombre.includes(textoBusqueda);

        const coincideEstado =
            estadoSeleccionado === ''
            || String(ambiente.estado) === estadoSeleccionado;

        return coincideBusqueda && coincideEstado;
    });

    const totalPaginas = obtenerTotalPaginasAmbientes();

    if (paginaActualAmbientes > totalPaginas) {
        paginaActualAmbientes = Math.max(totalPaginas, 1);
    }

    renderizarPaginaAmbientes();
}

function limpiarFiltrosAmbiente() {
    if (buscarAmbienteInput) {
        buscarAmbienteInput.value = '';
    }

    if (filtrarEstadoAmbienteSelect) {
        filtrarEstadoAmbienteSelect.value = '';
    }

    paginaActualAmbientes = 1;

    aplicarFiltrosAmbiente();
}

/*
|--------------------------------------------------------------------------
| Paginación
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaAmbientes(evento) {
    const valor = String(
        evento?.target?.value
        ?? registrosPorPaginaAmbientesSelect?.value
        ?? 'todos'
    );

    registrosPorPaginaAmbientes = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaAmbientesSelect) {
        registrosPorPaginaAmbientesSelect.value = valor;
    }

    if (registrosPorPaginaAmbientesInferiorSelect) {
        registrosPorPaginaAmbientesInferiorSelect.value = valor;
    }

    paginaActualAmbientes = 1;

    renderizarPaginaAmbientes();
}

function renderizarPaginaAmbientes() {
    const totalResultados = ambientesFiltradosActuales.length;
    const totalPaginas = obtenerTotalPaginasAmbientes();

    if (paginaActualAmbientes > totalPaginas) {
        paginaActualAmbientes = Math.max(totalPaginas, 1);
    }

    let registrosPagina = ambientesFiltradosActuales;

    if (registrosPorPaginaAmbientes !== 'todos') {
        const limite = Number(registrosPorPaginaAmbientes);
        const inicio = (paginaActualAmbientes - 1) * limite;

        registrosPagina = ambientesFiltradosActuales.slice(inicio, inicio + limite);
    }

    renderizarAmbientes(registrosPagina);
    actualizarContadoresPaginadosAmbientes(totalResultados, ambientes.length);
    renderizarPaginacionAmbientes(totalPaginas);
}

function obtenerTotalPaginasAmbientes() {
    if (registrosPorPaginaAmbientes === 'todos') {
        return 1;
    }

    const limite = Number(registrosPorPaginaAmbientes);

    if (limite <= 0) {
        return 1;
    }

    return Math.max(1, Math.ceil(ambientesFiltradosActuales.length / limite));
}

function cambiarPaginaAmbientes(pagina) {
    const totalPaginas = obtenerTotalPaginasAmbientes();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualAmbientes) {
        return;
    }

    paginaActualAmbientes = pagina;

    renderizarPaginaAmbientes();

    document
        .querySelector('.maintenance-list-card')
        ?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionAmbientes(totalPaginas) {
    const html = crearControlesPaginacionAmbientes(totalPaginas);

    [paginacionAmbientesSuperior, paginacionAmbientesInferior].forEach((contenedor) => {
        if (!contenedor) {
            return;
        }

        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionAmbientes(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesAmbientes(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return `
                <span class="maintenance-pagination__ellipsis" aria-hidden="true">
                    ...
                </span>
            `;
        }

        const activa = Number(pagina) === paginaActualAmbientes;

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
            data-pagination-page="${paginaActualAmbientes - 1}"
            aria-label="Página anterior"
            title="Página anterior"
            ${paginaActualAmbientes <= 1 ? 'disabled' : ''}
        >
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>

        ${botones}

        <button
            type="button"
            class="maintenance-pagination__button"
            data-pagination-page="${paginaActualAmbientes + 1}"
            aria-label="Página siguiente"
            title="Página siguiente"
            ${paginaActualAmbientes >= paginasDisponibles ? 'disabled' : ''}
        >
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
    `;
}

function obtenerPaginasVisiblesAmbientes(totalPaginas) {
    if (totalPaginas <= 5) {
        return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    }

    if (paginaActualAmbientes <= 3) {
        return [1, 2, 3, '...', totalPaginas];
    }

    if (paginaActualAmbientes >= totalPaginas - 2) {
        return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    }

    return [1, '...', paginaActualAmbientes, '...', totalPaginas];
}

function controlarClickPaginacionAmbientes(evento) {
    const boton = evento.target.closest('[data-pagination-page]');

    if (!boton || boton.disabled) {
        return;
    }

    cambiarPaginaAmbientes(Number(boton.dataset.paginationPage));
}

/*
|--------------------------------------------------------------------------
| Renderizar tabla
|--------------------------------------------------------------------------
*/

function renderizarAmbientes(registros) {
    if (!tablaAmbientesBody) {
        return;
    }

    if (registros.length === 0) {
        tablaAmbientesBody.innerHTML = `
            <tr>
                <td colspan="${hayAccionesAmbiente ? 5 : 4}" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron ambientes.</span>
                </td>
            </tr>
        `;

        return;
    }

    tablaAmbientesBody.innerHTML = registros.map(crearFilaAmbiente).join('');
}

function crearFilaAmbiente(ambiente) {
    const estaActivo = Number(ambiente.estado) === 1;

    const claseChip = estaActivo ? 'chip-activo' : 'chip-inactivo';
    const textoChip = estaActivo ? 'Activo' : 'Mantenimiento';
    const accionEstado = estaActivo ? 'Desactivar' : 'Activar';
    const iconoEstado = estaActivo ? 'fa-solid fa-ban' : 'fa-solid fa-check';

    const id = escaparHtml(ambiente.id);
    const nombre = escaparHtml(ambiente.nombre);
    const imagenUrl = escaparHtml(ambiente.imagen_url || '');

    return `
        <tr data-id="${id}">
            <td>
                <div class="ambiente-row-info">
                    <div class="ambiente-row-info__thumb">
                        <img
                            src="${imagenUrl}"
                            alt="${nombre}"
                            onerror="var p = this.parentElement; this.remove(); p.insertAdjacentHTML('beforeend', '<i class=\\'fa-regular fa-building\\' aria-hidden=\\'true\\'></i>');"
                        >
                    </div>

                    <span class="ambiente-row-info__nombre">${nombre}</span>
                </div>
            </td>

            <td>${Number(ambiente.capacidad)} personas</td>

            <td class="column-money">S/ ${Number(ambiente.precio_base).toFixed(2)}</td>

            <td class="contenedor-estado">
                <span class="chip-estado ${claseChip}">${textoChip}</span>
            </td>

            ${hayAccionesAmbiente ? `
            <td class="column-actions">
                <div class="row-actions row-actions--inline">

                    ${ambientesPermissions?.canEdit ? `
                    <button
                        type="button"
                        class="row-actions-button"
                        data-action="editar"
                        data-id="${id}"
                        title="Editar ambiente"
                        aria-label="Editar ${nombre}"
                    >
                        <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                    </button>
                    ` : ''}

                    ${ambientesPermissions?.canDisable ? `
                    <button
                        type="button"
                        class="row-actions-button ${estaActivo ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}"
                        data-action="cambiar-estado"
                        data-id="${id}"
                        title="${accionEstado}"
                        aria-label="${accionEstado} ${nombre}"
                    >
                        <i class="${iconoEstado}" aria-hidden="true"></i>
                    </button>
                    ` : ''}

                    ${ambientesPermissions?.canDelete ? `
                    <button
                        type="button"
                        class="row-actions-button row-actions-button--danger"
                        data-action="eliminar"
                        data-id="${id}"
                        title="Eliminar ambiente"
                        aria-label="Eliminar ${nombre}"
                    >
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                    </button>
                    ` : ''}

                </div>
            </td>
            ` : ''}
        </tr>
    `;
}

/*
|--------------------------------------------------------------------------
| Controlar clics de acciones por fila (delegado, igual que categorias.js)
|--------------------------------------------------------------------------
*/

function controlarClickDocumentoAmbiente(evento) {
    const elementoAccion = evento.target.closest('[data-action]');

    if (!elementoAccion) {
        return;
    }

    const accion = elementoAccion.dataset.action;
    const id = Number(elementoAccion.dataset.id);

    if (accion === 'editar') {
        abrirModalEditarAmbiente(id);
    } else if (accion === 'cambiar-estado') {
        cambiarEstadoAmbiente(id);
    } else if (accion === 'eliminar') {
        confirmarEliminacionAmbiente(id);
    }
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/

function esRutaImagenValida(ruta) {
    if (ruta === '') return true;

    return /^\/?[a-zA-Z0-9_\-\/.]+\.(jpg|jpeg|png|webp)$/i.test(ruta);
}

async function postFormData(url, formData) {
    const response = await fetch(url, {
        method: 'POST',
        body: formData
    });

    const text = await response.text();

    try {
        return JSON.parse(text);
    } catch (error) {
        console.error('Respuesta no JSON:', text);
        return {
            success: false,
            message: 'La respuesta del servidor no es válida.'
        };
    }
}

function limpiarErrorCampo(input) {
    input.classList.remove('is-invalid');

    const error = document.getElementById(`error-${input.id}`);

    if (error) {
        error.classList.remove('is-visible');
        error.textContent = '';
    }
}

function normalizarTexto(valor) {
    return String(valor ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim()
        .toLowerCase();
}

/*
|--------------------------------------------------------------------------
| Estados visuales (carga / error)
|--------------------------------------------------------------------------
*/

function mostrarEstadoCargaAmbientes() {
    if (tablaAmbientesBody) {
        tablaAmbientesBody.innerHTML = `
            <tr>
                <td colspan="${hayAccionesAmbiente ? 5 : 4}" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando ambientes...</span>
                </td>
            </tr>
        `;
    }

    if (totalAmbientes) {
        totalAmbientes.textContent = 'Consultando ambientes...';
    }

    if (resumenAmbientes) {
        resumenAmbientes.textContent = 'Cargando registros...';
    }
}

function mostrarEstadoErrorAmbientes(mensaje) {
    if (tablaAmbientesBody) {
        tablaAmbientesBody.innerHTML = `
            <tr>
                <td colspan="${hayAccionesAmbiente ? 5 : 4}" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }

    if (totalAmbientes) {
        totalAmbientes.textContent = 'No se pudieron consultar los ambientes.';
    }

    if (resumenAmbientes) {
        resumenAmbientes.textContent = 'No hay información disponible.';
    }
}

function actualizarContadoresPaginadosAmbientes(cantidadFiltrada, cantidadTotal) {
    if (totalAmbientes) {
        totalAmbientes.textContent =
            cantidadFiltrada === 1
                ? 'Se encontró 1 ambiente.'
                : `Se encontraron ${cantidadFiltrada} ambientes.`;
    }

    if (!resumenAmbientes) {
        return;
    }

    if (cantidadFiltrada === 0) {
        resumenAmbientes.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaAmbientes === 'todos') {
        resumenAmbientes.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaAmbientes);
    const inicio = (paginaActualAmbientes - 1) * limite + 1;
    const fin = Math.min(paginaActualAmbientes * limite, cantidadFiltrada);

    resumenAmbientes.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

/*
|--------------------------------------------------------------------------
| Errores del formulario "Nuevo Ambiente"
|--------------------------------------------------------------------------
*/

function limpiarErroresNuevoAmbiente() {
    ['new-nombre', 'new-capacidad', 'new-precio', 'new-imagen', 'new-estado'].forEach((id) => {
        const input = document.getElementById(id);
        const error = document.getElementById(`error-${id}`);

        if (input) input.classList.remove('is-invalid');

        if (error) {
            error.classList.remove('is-visible');
            error.textContent = '';
        }
    });
}

function mostrarErrorNuevoAmbiente(id, mensaje) {
    const input = document.getElementById(id);
    const error = document.getElementById(`error-${id}`);

    if (input) input.classList.add('is-invalid');

    if (error) {
        error.textContent = mensaje;
        error.classList.add('is-visible');
    }
}

function limpiarFormularioNuevoAmbiente() {
    ['new-nombre', 'new-capacidad', 'new-precio', 'new-imagen'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });

    const estado = document.getElementById('new-estado');
    if (estado) estado.value = '1';
}

function validarNuevoAmbiente() {
    limpiarErroresNuevoAmbiente();

    const nombre = document.getElementById('new-nombre')?.value.trim() || '';
    const capacidad = document.getElementById('new-capacidad')?.value.trim() || '';
    const precio = document.getElementById('new-precio')?.value.trim() || '';
    const imagen = document.getElementById('new-imagen')?.value.trim() || '';

    let valido = true;

    if (nombre === '') {
        mostrarErrorNuevoAmbiente('new-nombre', 'El nombre del ambiente es obligatorio');
        valido = false;
    } else if (nombre.length < 3) {
        mostrarErrorNuevoAmbiente('new-nombre', 'El nombre debe tener al menos 3 caracteres');
        valido = false;
    } else if (!/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/.test(nombre)) {
        mostrarErrorNuevoAmbiente('new-nombre', 'Este campo no admite caracteres numéricos o especiales');
        valido = false;
    }

    if (capacidad === '') {
        mostrarErrorNuevoAmbiente('new-capacidad', 'La capacidad es obligatoria');
        valido = false;
    } else if (parseInt(capacidad, 10) < 1) {
        mostrarErrorNuevoAmbiente('new-capacidad', 'La capacidad debe ser al menos 1 persona');
        valido = false;
    }

    if (precio === '') {
        mostrarErrorNuevoAmbiente('new-precio', 'El precio base es obligatorio');
        valido = false;
    } else if (parseFloat(precio) < 0) {
        mostrarErrorNuevoAmbiente('new-precio', 'El precio base no puede ser negativo');
        valido = false;
    }

    if (!esRutaImagenValida(imagen)) {
        mostrarErrorNuevoAmbiente('new-imagen', 'La ruta debe terminar en .jpg, .jpeg, .png o .webp');
        valido = false;
    }

    return valido;
}

/*
|--------------------------------------------------------------------------
| Modal: Nuevo Ambiente
|--------------------------------------------------------------------------
*/

function abrirModalNuevoAmbiente() {
    if (!ambientesPermissions?.canCreate) {
        mostrarToastAmbiente('error', 'No tienes permisos para crear ambientes.');
        return;
    }

    const modal = document.getElementById('modal-nuevo-ambiente');
    if (!modal) return;

    limpiarFormularioNuevoAmbiente();
    limpiarErroresNuevoAmbiente();

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function cerrarModalNuevoAmbiente() {
    const modal = document.getElementById('modal-nuevo-ambiente');
    if (!modal) return;

    modal.classList.add('hidden');
    modal.classList.remove('flex');

    limpiarFormularioNuevoAmbiente();
    limpiarErroresNuevoAmbiente();
}

async function crearNuevoAmbiente() {
    if (!validarNuevoAmbiente()) return;

    if (!window.ambienteRoutes?.guardar) {
        mostrarErrorNuevoAmbiente('new-nombre', 'No está configurada la ruta para guardar ambientes');
        return;
    }

    const formData = new FormData();
    formData.append('amb_nombre', document.getElementById('new-nombre').value.trim());
    formData.append('amb_capacidad', document.getElementById('new-capacidad').value.trim());
    formData.append('amb_precio_base', document.getElementById('new-precio').value.trim());
    formData.append('amb_imagen', document.getElementById('new-imagen').value.trim());
    formData.append('amb_estado', document.getElementById('new-estado').value);

    try {
        const data = await postFormData(window.ambienteRoutes.guardar, formData);

        if (!data.success) {
            mostrarErrorNuevoAmbiente('new-nombre', data.message || 'No se pudo guardar el ambiente');
            return;
        }

        cerrarModalNuevoAmbiente();
        mostrarToastAmbiente('success', data.message || 'Ambiente registrado correctamente.');

        await cargarAmbientes();
    } catch (error) {
        console.error(error);
        mostrarErrorNuevoAmbiente('new-nombre', 'Error de conexión al guardar el ambiente');
    }
}

/*
|--------------------------------------------------------------------------
| Errores del formulario "Editar Ambiente"
|--------------------------------------------------------------------------
*/

function limpiarErroresEditarAmbiente() {
    ['edit-nombre', 'edit-capacidad', 'edit-precio', 'edit-imagen', 'edit-estado'].forEach((id) => {
        const input = document.getElementById(id);
        const error = document.getElementById(`error-${id}`);

        if (input) input.classList.remove('is-invalid');

        if (error) {
            error.classList.remove('is-visible');
            error.textContent = '';
        }
    });
}

function mostrarErrorEditarAmbiente(id, mensaje) {
    const input = document.getElementById(id);
    const error = document.getElementById(`error-${id}`);

    if (input) input.classList.add('is-invalid');

    if (error) {
        error.textContent = mensaje;
        error.classList.add('is-visible');
    }
}

function validarEditarAmbiente() {
    limpiarErroresEditarAmbiente();

    const nombre = document.getElementById('edit-nombre')?.value.trim() || '';
    const capacidad = document.getElementById('edit-capacidad')?.value.trim() || '';
    const precio = document.getElementById('edit-precio')?.value.trim() || '';
    const imagen = document.getElementById('edit-imagen')?.value.trim() || '';

    let valido = true;

    if (nombre === '') {
        mostrarErrorEditarAmbiente('edit-nombre', 'El nombre del ambiente es obligatorio');
        valido = false;
    } else if (nombre.length < 3) {
        mostrarErrorEditarAmbiente('edit-nombre', 'El nombre debe tener al menos 3 caracteres');
        valido = false;
    } else if (!/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/.test(nombre)) {
        mostrarErrorEditarAmbiente('edit-nombre', 'Este campo no admite caracteres numéricos o especiales');
        valido = false;
    }

    if (capacidad === '') {
        mostrarErrorEditarAmbiente('edit-capacidad', 'La capacidad es obligatoria');
        valido = false;
    } else if (parseInt(capacidad, 10) < 1) {
        mostrarErrorEditarAmbiente('edit-capacidad', 'La capacidad debe ser al menos 1 persona');
        valido = false;
    }

    if (precio === '') {
        mostrarErrorEditarAmbiente('edit-precio', 'El precio base es obligatorio');
        valido = false;
    } else if (parseFloat(precio) < 0) {
        mostrarErrorEditarAmbiente('edit-precio', 'El precio base no puede ser negativo');
        valido = false;
    }

    if (imagen !== '' && !esRutaImagenValida(imagen)) {
        mostrarErrorEditarAmbiente('edit-imagen', 'La ruta debe terminar en .jpg, .jpeg, .png o .webp');
        valido = false;
    }

    return valido;
}

/*
|--------------------------------------------------------------------------
| Modal: Editar Ambiente
|--------------------------------------------------------------------------
*/

function abrirModalEditarAmbiente(id) {
    if (!ambientesPermissions?.canEdit) {
        mostrarToastAmbiente('error', 'No tienes permisos para editar ambientes.');
        return;
    }

    // Se lee del modelo de datos ya cargado (ambientes[]), no del DOM de la
    // fila -- antes se parseaba el texto de las celdas ya renderizadas, lo
    // cual era frágil (ej. la capacidad se sacaba con un regex sobre
    // "12 personas"). Ahora la fila ya no existe como HTML fijo del
    // servidor, así que esto además es más simple.
    const ambiente = obtenerAmbientePorId(id);

    if (!ambiente) {
        mostrarToastAmbiente('error', 'No se encontró el ambiente seleccionado.');
        return;
    }

    limpiarErroresEditarAmbiente();

    document.getElementById('edit-id').value = ambiente.id;
    document.getElementById('edit-nombre').value = ambiente.nombre;
    document.getElementById('edit-capacidad').value = ambiente.capacidad;
    document.getElementById('edit-precio').value = ambiente.precio_base;
    document.getElementById('edit-imagen').value = ambiente.ruta_imagen || '';
    document.getElementById('edit-estado').value = String(ambiente.estado);

    const modal = document.getElementById('modal-editar-ambiente');

    if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }
}

function cerrarModalEditar() {
    const modal = document.getElementById('modal-editar-ambiente');

    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    limpiarErroresEditarAmbiente();
}

async function guardarEdicionAmbiente() {
    if (!validarEditarAmbiente()) return;

    const id = document.getElementById('edit-id').value;

    if (!id) {
        mostrarErrorEditarAmbiente('edit-nombre', 'No se encontró el ID del ambiente');
        return;
    }

    if (!window.ambienteRoutes?.actualizar) {
        mostrarErrorEditarAmbiente('edit-nombre', 'No está configurada la ruta para actualizar ambientes');
        return;
    }

    const formData = new FormData();
    formData.append('id', id);
    formData.append('nombre', document.getElementById('edit-nombre').value.trim());
    formData.append('capacidad', document.getElementById('edit-capacidad').value.trim());
    formData.append('precio_base', document.getElementById('edit-precio').value.trim());
    formData.append('ruta_imagen', document.getElementById('edit-imagen').value.trim());
    formData.append('estado', document.getElementById('edit-estado').value);

    try {
        const data = await postFormData(window.ambienteRoutes.actualizar, formData);

        if (!data.success) {
            mostrarErrorEditarAmbiente('edit-nombre', data.message || 'No se pudo actualizar el ambiente');
            return;
        }

        cerrarModalEditar();
        mostrarToastAmbiente('success', data.message || 'Ambiente actualizado correctamente.');

        await cargarAmbientes();
    } catch (error) {
        console.error(error);
        mostrarErrorEditarAmbiente('edit-nombre', 'Error de conexión al actualizar el ambiente');
    }
}

/*
|--------------------------------------------------------------------------
| Activar / desactivar ambiente
|--------------------------------------------------------------------------
*/

async function cambiarEstadoAmbiente(id) {
    if (!ambientesPermissions?.canDisable) {
        mostrarToastAmbiente('error', 'No tienes permisos para cambiar el estado de ambientes.');
        return;
    }

    const ambiente = obtenerAmbientePorId(id);

    if (!ambiente) {
        mostrarToastAmbiente('error', 'No se encontró el ambiente seleccionado.');
        return;
    }

    if (!window.ambienteRoutes?.estado) {
        mostrarToastAmbiente('error', 'No está configurada la ruta para cambiar estado.');
        return;
    }

    const nuevoEstado = Number(ambiente.estado) === 1 ? 0 : 1;

    const formData = new FormData();
    formData.append('id', ambiente.id);
    formData.append('estado', nuevoEstado);

    try {
        const data = await postFormData(window.ambienteRoutes.estado, formData);

        if (!data.success) {
            mostrarToastAmbiente('error', data.message || 'No se pudo cambiar el estado.');
            return;
        }

        mostrarToastAmbiente(
            'success',
            nuevoEstado === 1
                ? 'Ambiente activado correctamente.'
                : 'Ambiente desactivado correctamente.'
        );

        await cargarAmbientes();
    } catch (error) {
        console.error(error);
        mostrarToastAmbiente('error', 'Error de conexión al cambiar el estado.');
    }
}

/*
|--------------------------------------------------------------------------
| Eliminar ambiente
|--------------------------------------------------------------------------
*/

function confirmarEliminacionAmbiente(id) {
    if (!ambientesPermissions?.canDelete) {
        mostrarToastAmbiente('error', 'No tienes permisos para eliminar ambientes.');
        return;
    }

    const ambiente = obtenerAmbientePorId(id);

    if (!ambiente) {
        mostrarToastAmbiente('error', 'No se encontró el ambiente seleccionado.');
        return;
    }

    if (!window.ambienteRoutes?.eliminar) {
        mostrarToastAmbiente('error', 'No está configurada la ruta para eliminar ambientes.');
        return;
    }

    mostrarToastAmbiente(
        'error',
        `El ambiente "${ambiente.nombre}" se eliminará de forma definitiva.`,
        async function () {
            const formData = new FormData();
            formData.append('id', ambiente.id);

            try {
                const data = await postFormData(window.ambienteRoutes.eliminar, formData);

                if (!data.success) {
                    mostrarToastAmbiente('error', data.message || 'No se pudo eliminar el ambiente.');
                    return;
                }

                mostrarToastAmbiente('success', data.message || 'Ambiente eliminado correctamente.');

                await cargarAmbientes();
            } catch (error) {
                console.error(error);
                mostrarToastAmbiente('error', 'Error de conexión al eliminar el ambiente.');
            }
        }
    );
}

/*
|--------------------------------------------------------------------------
| Toast propio de esta página (sin cambios de arquitectura)
|--------------------------------------------------------------------------
*/

function mostrarToastAmbiente(tipo = 'success', mensaje = 'Operación realizada correctamente.', accionConfirmar = null) {
    let toast = document.getElementById('ambienteToast');

    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'ambienteToast';
        toast.className = 'ambiente-toast';
        document.body.appendChild(toast);
    }

    const config = {
        success: {
            title: '¡Éxito!',
            icon: 'fa-solid fa-circle-check',
            className: 'ambiente-toast--success',
            buttonText: 'Aceptar',
            buttonIcon: 'fa-solid fa-check'
        },
        error: {
            title: '¡Cuidado!',
            icon: 'fa-solid fa-triangle-exclamation',
            className: 'ambiente-toast--error',
            buttonText: accionConfirmar ? 'Eliminar' : 'Aceptar',
            buttonIcon: accionConfirmar ? 'fa-regular fa-trash-can' : 'fa-solid fa-check'
        },
        warning: {
            title: '¡Cuidado!',
            icon: 'fa-solid fa-triangle-exclamation',
            className: 'ambiente-toast--warning',
            buttonText: 'Aceptar',
            buttonIcon: 'fa-solid fa-check'
        }
    };

    const current = config[tipo] || config.success;

    toast.className = `ambiente-toast ${current.className}`;
    toast.innerHTML = `
        <div class="ambiente-toast__icon">
            <i class="${current.icon}"></i>
        </div>

        <div class="ambiente-toast__content">
            <p class="ambiente-toast__title">${current.title}</p>
            <p class="ambiente-toast__message">${mensaje}</p>

            <button type="button" class="ambiente-toast__button">
                <i class="${current.buttonIcon}"></i>
                ${current.buttonText}
            </button>
        </div>
    `;

    const button = toast.querySelector('.ambiente-toast__button');

    if (button) {
        button.onclick = function () {
            cerrarToastAmbiente();

            if (typeof accionConfirmar === 'function') {
                accionConfirmar();
            }
        };
    }

    requestAnimationFrame(() => {
        toast.classList.add('is-visible');
    });

    clearTimeout(toast.timer);

    if (!accionConfirmar) {
        toast.timer = setTimeout(() => {
            cerrarToastAmbiente();
        }, 2600);
    }
}

function cerrarToastAmbiente() {
    const toast = document.getElementById('ambienteToast');

    if (!toast) return;

    toast.classList.remove('is-visible');
}
})();
