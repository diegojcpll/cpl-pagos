'use strict';

/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

let gradosAcademicos = [];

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

const filtrarGradoAcademicoSelect = document.getElementById(
    'filtrarGradoAcademico'
);

/*
|--------------------------------------------------------------------------
| Elementos del formulario de estado de habilitación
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
    buscarGradoAcademicoInput?.addEventListener(
        'input',
        aplicarFiltros
    );

    filtrarGradoAcademicoSelect?.addEventListener(
        'change',
        aplicarFiltros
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
| Consultar estados de habilitación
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
                || 'No se pudieron cargar las estados de habilitación.'
            );
        }

        gradosAcademicos = Array.isArray(resultado.data)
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

    renderizarGradosAcademicos(gradosAcademicosFiltradas);

    actualizarContadores(
        gradosAcademicosFiltradas.length,
        gradosAcademicos.length
    );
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
                        No se encontraron estados de habilitación.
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
| Crear fila de estado de habilitación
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
        ? 'fa-circle-xmark'
        : 'fa-circle-check';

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
                <div class="row-actions">

                    <button
                        type="button"
                        class="row-actions-button"
                        data-action="abrir-menu"
                        data-id="${id}"
                        aria-label="Mostrar acciones de ${nombre}"
                        aria-expanded="false"
                        aria-controls="menuGradoAcademico${id}"
                        title="Mostrar acciones"
                    >
                        <i
                            class="fa-solid fa-ellipsis-vertical"
                            aria-hidden="true"
                        ></i>
                    </button>

                    <div
                        class="row-actions-menu"
                        id="menuGradoAcademico${id}"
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
| Seleccionar estado de habilitación para editar
|--------------------------------------------------------------------------
*/

function seleccionarGradoAcademicoParaEditar(id) {
    const gradoAcademico = obtenerGradoAcademicoPorId(id);

    if (!gradoAcademico) {
        console.error(
            'No se encontró la estado de habilitación seleccionada.'
        );

        return;
    }

    abrirModalEditarGradoAcademico(gradoAcademico);
}

/*
|--------------------------------------------------------------------------
| Abrir modal para nueva estado de habilitación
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
            'Nueva estado de habilitación';
    }

    if (descripcionModalGradoAcademico) {
        descripcionModalGradoAcademico.textContent =
            'Completa los datos de la estado de habilitación.';
    }

    if (textoBtnGuardarGradoAcademico) {
        textoBtnGuardarGradoAcademico.textContent =
            'Guardar estado de habilitación';
    }

    mostrarModalGradoAcademico();
}

/*
|--------------------------------------------------------------------------
| Abrir modal para editar estado de habilitación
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
            'Editar estado de habilitación';
    }

    if (descripcionModalGradoAcademico) {
        descripcionModalGradoAcademico.textContent =
            'Actualiza los datos de la estado de habilitación seleccionada.';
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
                'No se pudo identificar la estado de habilitación seleccionada.'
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
            'Ingresa el nombre de la estado de habilitación.'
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
    }

    await crearGradoAcademico({
        ga_nombre: nombre
    });
}

/*
|--------------------------------------------------------------------------
| Registrar estado de habilitación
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
                || 'No se pudo registrar la estado de habilitación.'
            );
        }

        cerrarModalGradoAcademico();

        await cargarGradosAcademicos();

        window.alert(
            resultado.msg
            || 'Estado de habilitación registrada correctamente.'
        );
    } catch (error) {
        console.error(
            'Error al registrar la estado de habilitación:',
            error
        );

        mostrarMensajeFormularioGradoAcademico(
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
                || 'No se pudo actualizar la estado de habilitación.'
            );
        }

        cerrarModalGradoAcademico();

        await cargarGradosAcademicos();

        window.alert(
            resultado.msg
            || 'Estado de habilitación actualizada correctamente.'
        );
    } catch (error) {
        console.error(
            'Error al actualizar la estado de habilitación:',
            error
        );

        mostrarMensajeFormularioGradoAcademico(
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
                : 'Guardar estado de habilitación'
        );


}


/*
|--------------------------------------------------------------------------
| Seleccionar estado de habilitación para cambiar estado
|--------------------------------------------------------------------------
*/

function seleccionarGradoAcademicoParaCambiarEstado(id) {
    const gradoAcademico = obtenerGradoAcademicoPorId(id);

    if (!gradoAcademico) {
        console.error(
            'No se encontró la estado de habilitación seleccionada.'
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
            `${accion} estado de habilitación`;
    }

    if (descripcionModalEstadoRegistroHabilitacion) {
        descripcionModalEstadoRegistroHabilitacion.textContent =
            `¿Deseas ${accion.toLowerCase()} la estado de habilitación ` +
            `"${gradoAcademico.nombre}"?`;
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
                || 'No se pudo cambiar el estado de la estado de habilitación.'
            );
        }

        cerrarModalEstadoGradoAcademico();

        await cargarGradosAcademicos();

        window.alert(
            resultado.msg
            || 'El estado se actualizó correctamente.'
        );
    } catch (error) {
        console.error(
            'Error al cambiar el estado de la estado de habilitación:',
            error
        );

        mostrarMensajeEstadoGradoAcademico(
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
| Seleccionar estado de habilitación para eliminar
|--------------------------------------------------------------------------
*/

function seleccionarGradoAcademicoParaEliminar(id) {
    const gradoAcademico = obtenerGradoAcademicoPorId(id);

    if (!gradoAcademico) {
        console.error(
            'No se encontró la estado de habilitación seleccionada.'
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
            '¿Deseas eliminar permanentemente la estado de habilitación ' +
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
            'No se pudo identificar la estado de habilitación seleccionada.'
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
                || 'No se pudo eliminar la estado de habilitación.'
            );
        }

        cambiarEstadoBotonEliminar(false);

        cerrarModalEliminarGradoAcademico(true);

        await cargarGradosAcademicos();

        window.alert(
            resultado.msg
            || 'Estado de habilitación eliminada correctamente.'
        );
    } catch (error) {
        console.error(
            'Error al eliminar la estado de habilitación:',
            error
        );

        mostrarMensajeEliminarGradoAcademico(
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
| Buscar estado de habilitación por ID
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
    cantidadMostrada,
    cantidadTotal
) {
    if (totalGradosAcademicos) {
        totalGradosAcademicos.textContent =
            cantidadTotal === 1
                ? 'Se encontró 1 estado de habilitación.'
                : `Se encontraron ${cantidadTotal} estados de habilitación.`;
    }

    if (!resumenGradosAcademicos) {
        return;
    }

    if (cantidadMostrada === 0) {
        resumenGradosAcademicos.textContent =
            `Mostrando 0 de ${cantidadTotal} registros`;

        return;
    }

    resumenGradosAcademicos.textContent =
        `Mostrando 1 a ${cantidadMostrada} ` +
        `de ${cantidadTotal} registros`;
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

                    <span>Cargando estados de habilitación...</span>
                </td>
            </tr>
        `;
    }

    if (totalGradosAcademicos) {
        totalGradosAcademicos.textContent =
            'Consultando estados de habilitación...';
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
            'No se pudieron consultar las estados de habilitación.';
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


