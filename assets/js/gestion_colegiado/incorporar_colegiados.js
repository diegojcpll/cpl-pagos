'use strict';

/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/gestion_colegiado/incorporar_colegiados.php`;

let listadoPostulantes = [];
let filtradosPostulantes = [];
let categoriasDisponibles = [];
let catalogosCargados = false;

/*
 * Contador de secuencia: evita que una respuesta que llega tarde (tras
 * abrir el detalle de otro postulante antes de que resuelva la
 * petición anterior) sobrescriba el modal con datos de otro postulante.
 */
let solicitudDetalleActual = 0;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaPostulantesBody = document.getElementById('tablaPostulantesBody');
const totalPostulantes = document.getElementById('totalPostulantes');
const buscarPostulanteInput = document.getElementById('buscarPostulante');
const btnLimpiarFiltrosPostulante = document.getElementById('btnLimpiarFiltrosPostulante');

const modalIncorporar = document.getElementById('modalIncorporar');
const formIncorporar = document.getElementById('formIncorporar');
const incorporarTcId = document.getElementById('incorporarTcId');
const gridDatosPostulante = document.getElementById('gridDatosPostulante');
const listaDocumentosPostulante = document.getElementById('listaDocumentosPostulante');

const incorporarNumColegiatura = document.getElementById('incorporarNumColegiatura');
const incorporarFecha = document.getElementById('incorporarFecha');
const incorporarCategoria = document.getElementById('incorporarCategoria');
const incorporarCrearUsuario = document.getElementById('incorporarCrearUsuario');
const grupoCredencialesUsuario = document.getElementById('grupoCredencialesUsuario');
const incorporarUsuario = document.getElementById('incorporarUsuario');
const incorporarPassword = document.getElementById('incorporarPassword');

const btnGuardarIncorporar = document.getElementById('btnGuardarIncorporar');
const textoBtnGuardarIncorporar = document.getElementById('textoBtnGuardarIncorporar');
const mensajeFormularioIncorporar = document.getElementById('mensajeFormularioIncorporar');

const errorIncorporarNumColegiatura = document.getElementById('errorIncorporarNumColegiatura');
const errorIncorporarFecha = document.getElementById('errorIncorporarFecha');
const errorIncorporarCategoria = document.getElementById('errorIncorporarCategoria');
const errorIncorporarUsuario = document.getElementById('errorIncorporarUsuario');
const errorIncorporarPassword = document.getElementById('errorIncorporarPassword');

const modalIncorporacionExitosa = document.getElementById('modalIncorporacionExitosa');
const mensajeIncorporacionExitosa = document.getElementById('mensajeIncorporacionExitosa');
const credencialesIncorporacionExitosa = document.getElementById('credencialesIncorporacionExitosa');

let elementoConFocoAntesDelModal = null;

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarIncorporarColegiados();

async function iniciarIncorporarColegiados() {
    configurarEventos();
    await cargarPostulantes();
}

function configurarEventos() {
    buscarPostulanteInput?.addEventListener('input', filtrarPostulantes);
    btnLimpiarFiltrosPostulante?.addEventListener('click', () => {
        if (buscarPostulanteInput) buscarPostulanteInput.value = '';
        filtrarPostulantes();
    });

    document.addEventListener('click', (evento) => {
        const elementoAccion = evento.target.closest('[data-action-tc]');

        if (elementoAccion && elementoAccion.dataset.actionTc === 'incorporar') {
            abrirModalIncorporar(Number(elementoAccion.dataset.tcId));
        }
    });

    document.getElementById('btnCerrarModalIncorporar')?.addEventListener('click', cerrarModalIncorporar);
    document.getElementById('btnCancelarIncorporar')?.addEventListener('click', cerrarModalIncorporar);
    modalIncorporar?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="incorporar"]')) {
            cerrarModalIncorporar();
        }
    });

    incorporarCrearUsuario?.addEventListener('change', actualizarVisibilidadCredenciales);

    [incorporarNumColegiatura, incorporarFecha, incorporarCategoria, incorporarUsuario, incorporarPassword].forEach((campo) => {
        campo?.addEventListener('input', () => campo.classList.remove('is-invalid'));
        campo?.addEventListener('change', () => campo.classList.remove('is-invalid'));
    });

    formIncorporar?.addEventListener('submit', incorporarColegiado);

    document.getElementById('btnCerrarIncorporacionExitosa')?.addEventListener('click', () => {
        modalIncorporacionExitosa.hidden = true;
        document.body.classList.remove('maintenance-modal-open');
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && modalIncorporar && !modalIncorporar.hidden) {
            cerrarModalIncorporar();
        }
    });
}

function normalizarTexto(valor) {
    return String(valor ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(DIACRITICOS, '')
        .trim();
}

const DIACRITICOS = /[\u0300-\u036f]/g;

/*
|--------------------------------------------------------------------------
| Listado de postulantes
|--------------------------------------------------------------------------
*/

async function cargarPostulantes() {
    mostrarEstadoCarga();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los postulantes.');
        }

        listadoPostulantes = Array.isArray(resultado.data) ? resultado.data : [];
        filtrarPostulantes();
    } catch (error) {
        console.error('Error al cargar postulantes:', error);
        mostrarEstadoError(error.message || 'No se pudieron cargar los postulantes.');
    }
}

function filtrarPostulantes() {
    const textoBusqueda = normalizarTexto(buscarPostulanteInput?.value ?? '');

    filtradosPostulantes = listadoPostulantes.filter((item) => {
        if (textoBusqueda === '') {
            return true;
        }

        return normalizarTexto(item.nombre_completo).includes(textoBusqueda)
            || normalizarTexto(item.nro_documento).includes(textoBusqueda);
    });

    renderizarLista();
}

function renderizarLista() {
    if (totalPostulantes) {
        totalPostulantes.textContent = filtradosPostulantes.length === 1
            ? 'Se encontró 1 postulante pendiente.'
            : `Se encontraron ${filtradosPostulantes.length} postulantes pendientes.`;
    }

    if (!tablaPostulantesBody) {
        return;
    }

    if (filtradosPostulantes.length === 0) {
        tablaPostulantesBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No hay postulantes pendientes de incorporar.</span>
                </td>
            </tr>
        `;

        return;
    }

    tablaPostulantesBody.innerHTML = filtradosPostulantes
        .map((item) => {
            const nombre = escaparHtml(item.nombre_completo);
            const documento = `${escaparHtml(item.tipo_documento)}: ${escaparHtml(item.nro_documento)}`;
            const contacto = [item.email, item.celular].filter((v) => v && v !== '-').map(escaparHtml).join(' / ') || '-';
            const tramite = item.estado_tramite
                ? `<span class="status-badge">${escaparHtml(item.estado_tramite)}</span>`
                : '<span class="status-badge status-badge--inactive">Sin trámite vinculado</span>';

            return `
                <tr>
                    <td class="category-name">${nombre}</td>
                    <td>${documento}</td>
                    <td>${contacto}</td>
                    <td>${tramite}</td>
                    <td class="column-actions">
                        <button type="button" class="row-actions-button" data-action-tc="incorporar" data-tc-id="${item.tc_id}" title="Incorporar" aria-label="Incorporar a ${nombre}">
                            <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                        </button>
                    </td>
                </tr>
            `;
        })
        .join('');
}

function mostrarEstadoCarga() {
    if (tablaPostulantesBody) {
        tablaPostulantesBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando postulantes...</span>
                </td>
            </tr>
        `;
    }

    if (totalPostulantes) {
        totalPostulantes.textContent = 'Consultando postulantes...';
    }
}

function mostrarEstadoError(mensaje) {
    if (tablaPostulantesBody) {
        tablaPostulantesBody.innerHTML = `
            <tr>
                <td colspan="5" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${escaparHtml(mensaje)}</span>
                </td>
            </tr>
        `;
    }
}

/*
|--------------------------------------------------------------------------
| Catálogos del formulario (categorías)
|--------------------------------------------------------------------------
*/

async function asegurarCatalogosCargados() {
    if (catalogosCargados) {
        return;
    }

    try {
        const respuesta = await fetch(`${API_URL}?action=catalogos`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar las categorías.');
        }

        categoriasDisponibles = Array.isArray(resultado.data?.categorias) ? resultado.data.categorias : [];
        catalogosCargados = true;

        if (incorporarCategoria) {
            incorporarCategoria.innerHTML = '<option value="">Selecciona la categoría</option>'
                + categoriasDisponibles.map((c) => `<option value="${c.cat_id}">${escaparHtml(c.cat_nombre)}</option>`).join('');
        }
    } catch (error) {
        console.error('Error al cargar categorías:', error);
        mostrarMensajeFormulario('No se pudieron cargar las categorías. Intenta nuevamente.');
    }
}

/*
|--------------------------------------------------------------------------
| Modal incorporar
|--------------------------------------------------------------------------
*/

function campoDetalle(etiqueta, valor) {
    return `
        <div class="maintenance-detail-field">
            <p>${escaparHtml(etiqueta)}</p>
            <p>${escaparHtml(valor)}</p>
        </div>
    `;
}

async function abrirModalIncorporar(tcId) {
    if (!modalIncorporar || !formIncorporar) {
        return;
    }

    const idSolicitud = ++solicitudDetalleActual;

    elementoConFocoAntesDelModal = document.activeElement;

    await asegurarCatalogosCargados();

    formIncorporar.reset();
    limpiarErroresFormulario();
    incorporarCrearUsuario.checked = true;
    actualizarVisibilidadCredenciales();

    if (gridDatosPostulante) gridDatosPostulante.innerHTML = '';
    if (listaDocumentosPostulante) listaDocumentosPostulante.innerHTML = '';

    mostrarModal();

    try {
        const respuesta = await fetch(`${API_URL}?action=obtener&tc_id=${tcId}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (idSolicitud !== solicitudDetalleActual) {
            // El usuario ya abrió el modal de otro postulante antes de
            // que esta respuesta llegara; descartarla evita mezclar
            // datos de dos personas distintas.
            return;
        }

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo obtener el expediente.');
        }

        const data = resultado.data;

        incorporarTcId.value = String(data.tc_id);

        if (gridDatosPostulante) {
            gridDatosPostulante.innerHTML = [
                campoDetalle('Nombre completo', data.nombre_completo),
                campoDetalle('Documento', `${data.tipo_documento}: ${data.nro_documento}`),
                campoDetalle('Nacionalidad', data.nacionalidad),
                campoDetalle('Género', data.genero),
                campoDetalle('Estado civil', data.estado_civil),
                campoDetalle('Nº de hijos', String(data.num_hijos ?? 0)),
                campoDetalle('Fecha de nacimiento', data.fecha_nacimiento),
                campoDetalle('Grado académico', data.grado_academico),
                campoDetalle('Aseguradora', data.aseguradora),
                campoDetalle('Situación laboral', data.situacion_laboral),
                campoDetalle('Dirección', data.direccion),
                campoDetalle('Ubicación', data.ubicacion),
                campoDetalle('Teléfono', data.telefono),
                campoDetalle('Celular', data.celular),
                campoDetalle('Correo', data.email),
            ].join('');
        }

        if (listaDocumentosPostulante) {
            const documentos = Array.isArray(data.documentos) ? data.documentos : [];
            listaDocumentosPostulante.innerHTML = documentos.length === 0
                ? ''
                : `<p class="maintenance-detail-label">Documentos presentados</p>`
                    + documentos.map((d) => `<a href="${escaparHtml(d.ruta)}" target="_blank" rel="noopener noreferrer">${escaparHtml(d.nombre)}</a>`).join(', ');
        }

        incorporarUsuario.value = data.sugerencia_usuario || '';
        incorporarPassword.value = data.sugerencia_contrasena || '';
        incorporarFecha.value = new Date().toISOString().slice(0, 10);
    } catch (error) {
        if (idSolicitud !== solicitudDetalleActual) {
            return;
        }

        console.error('Error al obtener el expediente:', error);
        mostrarMensajeFormulario(error.message || 'No se pudo obtener el expediente.');
    }
}

function actualizarVisibilidadCredenciales() {
    const activo = !!incorporarCrearUsuario?.checked;

    if (grupoCredencialesUsuario) {
        grupoCredencialesUsuario.hidden = !activo;
    }
}

function mostrarModal() {
    modalIncorporar.hidden = false;
    document.body.classList.add('maintenance-modal-open');
}

function cerrarModalIncorporar() {
    if (btnGuardarIncorporar?.disabled) {
        return;
    }

    if (!modalIncorporar) {
        return;
    }

    modalIncorporar.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (elementoConFocoAntesDelModal instanceof HTMLElement) {
        elementoConFocoAntesDelModal.focus();
    }
}

async function incorporarColegiado(evento) {
    evento.preventDefault();
    limpiarErroresFormulario();

    const crearUsuario = !!incorporarCrearUsuario?.checked;

    const payload = {
        tc_id: Number(incorporarTcId.value || 0),
        col_nro_registro_cpp: incorporarNumColegiatura.value.trim(),
        fecha_incorporacion: incorporarFecha.value || '',
        cat_id: Number(incorporarCategoria.value || 0),
        crear_usuario: crearUsuario,
        usu_nombre_usuario: crearUsuario ? incorporarUsuario.value.trim() : '',
        usu_password: crearUsuario ? incorporarPassword.value : '',
    };

    let formularioValido = true;

    if (payload.col_nro_registro_cpp === '') {
        mostrarErrorCampo(incorporarNumColegiatura, errorIncorporarNumColegiatura, 'Ingresa el número de colegiatura.');
        formularioValido = false;
    }

    if (payload.fecha_incorporacion === '') {
        mostrarErrorCampo(incorporarFecha, errorIncorporarFecha, 'Ingresa la fecha de incorporación.');
        formularioValido = false;
    }

    if (payload.cat_id <= 0) {
        mostrarErrorCampo(incorporarCategoria, errorIncorporarCategoria, 'Selecciona la categoría.');
        formularioValido = false;
    }

    if (crearUsuario) {
        if (payload.usu_nombre_usuario === '') {
            mostrarErrorCampo(incorporarUsuario, errorIncorporarUsuario, 'Ingresa el usuario.');
            formularioValido = false;
        }

        if (payload.usu_password.length < 8) {
            mostrarErrorCampo(incorporarPassword, errorIncorporarPassword, 'Ingresa una contraseña de al menos 8 caracteres.');
            formularioValido = false;
        }
    }

    if (!formularioValido) {
        mostrarMensajeFormulario('Revisa los campos señalados.');
        return;
    }

    cambiarEstadoBotonGuardar(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=incorporar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            if (resultado.errors) {
                mostrarErroresApi(resultado.errors);
            }

            throw new Error(resultado.msg || 'No se pudo incorporar al colegiado.');
        }

        cerrarModalIncorporar();
        mostrarConfirmacionExitosa(resultado.data);
        await cargarPostulantes();
    } catch (error) {
        console.error('Error al incorporar:', error);
        mostrarMensajeFormulario(error.message || 'No se pudo incorporar al colegiado.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function mostrarConfirmacionExitosa(data) {
    if (!modalIncorporacionExitosa) {
        return;
    }

    if (mensajeIncorporacionExitosa) {
        mensajeIncorporacionExitosa.textContent = `El colegiado quedó registrado con el número de colegiatura ${data.num_colegiatura}.`;
    }

    if (credencialesIncorporacionExitosa) {
        credencialesIncorporacionExitosa.textContent = data.usuario
            ? `Cuenta creada -- usuario: ${data.usuario.usu_nombre_usuario}. Comunica la contraseña temporal al colegiado por un canal seguro; no vuelve a mostrarse.`
            : 'No se creó cuenta de acceso al portal para este colegiado.';
    }

    modalIncorporacionExitosa.hidden = false;
    document.body.classList.add('maintenance-modal-open');
}

function mostrarErroresApi(errors) {
    if (errors.general) {
        mostrarMensajeFormulario(errors.general);
    }

    if (errors.col_nro_registro_cpp) {
        mostrarErrorCampo(incorporarNumColegiatura, errorIncorporarNumColegiatura, errors.col_nro_registro_cpp);
    }

    if (errors.fecha_incorporacion) {
        mostrarErrorCampo(incorporarFecha, errorIncorporarFecha, errors.fecha_incorporacion);
    }

    if (errors.cat_id) {
        mostrarErrorCampo(incorporarCategoria, errorIncorporarCategoria, errors.cat_id);
    }

    if (errors.usu_nombre_usuario) {
        mostrarErrorCampo(incorporarUsuario, errorIncorporarUsuario, errors.usu_nombre_usuario);
    }

    if (errors.usu_password) {
        mostrarErrorCampo(incorporarPassword, errorIncorporarPassword, errors.usu_password);
    }
}

function mostrarErrorCampo(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormulario() {
    [incorporarNumColegiatura, incorporarFecha, incorporarCategoria, incorporarUsuario, incorporarPassword].forEach((campo) => campo?.classList.remove('is-invalid'));
    [errorIncorporarNumColegiatura, errorIncorporarFecha, errorIncorporarCategoria, errorIncorporarUsuario, errorIncorporarPassword].forEach((contenedor) => {
        if (contenedor) {
            contenedor.textContent = '';
        }
    });

    if (mensajeFormularioIncorporar) {
        mensajeFormularioIncorporar.textContent = '';
        mensajeFormularioIncorporar.hidden = true;
    }
}

function mostrarMensajeFormulario(mensaje) {
    if (!mensajeFormularioIncorporar) {
        return;
    }

    mensajeFormularioIncorporar.textContent = mensaje;
    mensajeFormularioIncorporar.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarIncorporar) {
        return;
    }

    btnGuardarIncorporar.disabled = guardando;

    if (textoBtnGuardarIncorporar) {
        textoBtnGuardarIncorporar.textContent = guardando ? 'Incorporando...' : 'Incorporar colegiado';
    }
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/

function escaparHtml(valor) {
    return String(valor ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}
