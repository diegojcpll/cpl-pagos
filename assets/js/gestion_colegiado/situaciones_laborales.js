'use strict';

/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let situacionesLaborales = [];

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

const filtrarSituacionLaboralSelect = document.getElementById(
    'filtrarSituacionLaboral'
);

/*
|--------------------------------------------------------------------------
| Elementos del formulario de estado de habilitación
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
    buscarSituacionLaboralInput?.addEventListener(
        'input',
        aplicarFiltros
    );

    filtrarSituacionLaboralSelect?.addEventListener(
        'change',
        aplicarFiltros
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
| Consultar estados de habilitación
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
                || 'No se pudieron cargar las estados de habilitación.'
            );
        }

        situacionesLaborales = Array.isArray(resultado.data)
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

    renderizarSituacionesLaborales(situacionesLaboralesFiltradas);

    actualizarContadores(
        situacionesLaboralesFiltradas.length,
        situacionesLaborales.length
    );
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
                        No se encontraron estados de habilitación.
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
| Crear fila de estado de habilitación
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
        ? 'fa-circle-xmark'
        : 'fa-circle-check';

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
                <div class="row-actions">

                    <button
                        type="button"
                        class="row-actions-button"
                        data-action="abrir-menu"
                        data-id="${id}"
                        aria-label="Mostrar acciones de ${nombre}"
                        aria-expanded="false"
                        aria-controls="menuSituacionLaboral${id}"
                        title="Mostrar acciones"
                    >
                        <i
                            class="fa-solid fa-ellipsis-vertical"
                            aria-hidden="true"
                        ></i>
                    </button>

                    <div
                        class="row-actions-menu"
                        id="menuSituacionLaboral${id}"
                        data-menu-id="${id}"
                        role="menu"
                        aria-hidden="true"
                    >
                        <button
                            type="button"
                            class="row-actions-menu__item"
                            data-action="editar"
                            data-id="${id}"
                            role="menuitem"
                        >
                            <i
                                class="fa-solid fa-pen"
                                aria-hidden="true"
                            ></i>

                            <span>Editar</span>
                        </button>

                        <button
                            type="button"
                            class="row-actions-menu__item"
                            data-action="cambiar-estado"
                            data-id="${id}"
                            role="menuitem"
                        >
                            <i
                                class="fa-solid ${iconoEstado}"
                                aria-hidden="true"
                            ></i>

                            <span>${accionEstado}</span>
                        </button>
                                                <button
                            type="button"
                            class="row-actions-menu__item
                                   row-actions-menu__item--danger"
                            data-action="eliminar"
                            data-id="${id}"
                            role="menuitem"
                        >
                            <i
                                class="fa-solid fa-trash-can"
                                aria-hidden="true"
                            ></i>

                            <span>Eliminar</span>
                        </button>
                    </div>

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
| Seleccionar estado de habilitación para editar
|--------------------------------------------------------------------------
*/

function seleccionarSituacionLaboralParaEditar(id) {
    const situacionLaboral = obtenerSituacionLaboralPorId(id);

    if (!situacionLaboral) {
        console.error(
            'No se encontró la estado de habilitación seleccionada.'
        );

        return;
    }

    abrirModalEditarSituacionLaboral(situacionLaboral);
}

/*
|--------------------------------------------------------------------------
| Abrir modal para nueva estado de habilitación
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
            'Nueva estado de habilitación';
    }

    if (descripcionModalSituacionLaboral) {
        descripcionModalSituacionLaboral.textContent =
            'Completa los datos de la estado de habilitación.';
    }

    if (textoBtnGuardarSituacionLaboral) {
        textoBtnGuardarSituacionLaboral.textContent =
            'Guardar estado de habilitación';
    }

    mostrarModalSituacionLaboral();
}

/*
|--------------------------------------------------------------------------
| Abrir modal para editar estado de habilitación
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
            'Editar estado de habilitación';
    }

    if (descripcionModalSituacionLaboral) {
        descripcionModalSituacionLaboral.textContent =
            'Actualiza los datos de la estado de habilitación seleccionada.';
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
                'No se pudo identificar la estado de habilitación seleccionada.'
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
            'Ingresa el nombre de la estado de habilitación.'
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
    }

    await crearSituacionLaboral({
        sl_nombre: nombre
    });
}

/*
|--------------------------------------------------------------------------
| Registrar estado de habilitación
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
                || 'No se pudo registrar la estado de habilitación.'
            );
        }

        cerrarModalSituacionLaboral();

        await cargarSituacionesLaborales();

        window.alert(
            resultado.msg
            || 'Estado de habilitación registrada correctamente.'
        );
    } catch (error) {
        console.error(
            'Error al registrar la estado de habilitación:',
            error
        );

        mostrarMensajeFormularioSituacionLaboral(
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
                || 'No se pudo actualizar la estado de habilitación.'
            );
        }

        cerrarModalSituacionLaboral();

        await cargarSituacionesLaborales();

        window.alert(
            resultado.msg
            || 'Estado de habilitación actualizada correctamente.'
        );
    } catch (error) {
        console.error(
            'Error al actualizar la estado de habilitación:',
            error
        );

        mostrarMensajeFormularioSituacionLaboral(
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
                : 'Guardar estado de habilitación'
        );


}


/*
|--------------------------------------------------------------------------
| Seleccionar estado de habilitación para cambiar estado
|--------------------------------------------------------------------------
*/

function seleccionarSituacionLaboralParaCambiarEstado(id) {
    const situacionLaboral = obtenerSituacionLaboralPorId(id);

    if (!situacionLaboral) {
        console.error(
            'No se encontró la estado de habilitación seleccionada.'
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
            `${accion} estado de habilitación`;
    }

    if (descripcionModalEstadoRegistroHabilitacion) {
        descripcionModalEstadoRegistroHabilitacion.textContent =
            `¿Deseas ${accion.toLowerCase()} la estado de habilitación ` +
            `"${situacionLaboral.nombre}"?`;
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
                || 'No se pudo cambiar el estado de la estado de habilitación.'
            );
        }

        cerrarModalEstadoSituacionLaboral();

        await cargarSituacionesLaborales();

        window.alert(
            resultado.msg
            || 'El estado se actualizó correctamente.'
        );
    } catch (error) {
        console.error(
            'Error al cambiar el estado de la estado de habilitación:',
            error
        );

        mostrarMensajeEstadoSituacionLaboral(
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
| Seleccionar estado de habilitación para eliminar
|--------------------------------------------------------------------------
*/

function seleccionarSituacionLaboralParaEliminar(id) {
    const situacionLaboral = obtenerSituacionLaboralPorId(id);

    if (!situacionLaboral) {
        console.error(
            'No se encontró la estado de habilitación seleccionada.'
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
            '¿Deseas eliminar permanentemente la estado de habilitación ' +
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
            'No se pudo identificar la estado de habilitación seleccionada.'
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
                || 'No se pudo eliminar la estado de habilitación.'
            );
        }

        cambiarEstadoBotonEliminar(false);

        cerrarModalEliminarSituacionLaboral(true);

        await cargarSituacionesLaborales();

        window.alert(
            resultado.msg
            || 'Estado de habilitación eliminada correctamente.'
        );
    } catch (error) {
        console.error(
            'Error al eliminar la estado de habilitación:',
            error
        );

        mostrarMensajeEliminarSituacionLaboral(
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
| Buscar estado de habilitación por ID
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
    cantidadMostrada,
    cantidadTotal
) {
    if (totalSituacionesLaborales) {
        totalSituacionesLaborales.textContent =
            cantidadTotal === 1
                ? 'Se encontró 1 estado de habilitación.'
                : `Se encontraron ${cantidadTotal} estados de habilitación.`;
    }

    if (!resumenSituacionesLaborales) {
        return;
    }

    if (cantidadMostrada === 0) {
        resumenSituacionesLaborales.textContent =
            `Mostrando 0 de ${cantidadTotal} registros`;

        return;
    }

    resumenSituacionesLaborales.textContent =
        `Mostrando 1 a ${cantidadMostrada} ` +
        `de ${cantidadTotal} registros`;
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

                    <span>Cargando estados de habilitación...</span>
                </td>
            </tr>
        `;
    }

    if (totalSituacionesLaborales) {
        totalSituacionesLaborales.textContent =
            'Consultando estados de habilitación...';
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
            'No se pudieron consultar las estados de habilitación.';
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



