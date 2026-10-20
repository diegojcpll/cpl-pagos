'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/colegiatura/colegiatura/incorporar/incorporar_colegiados`;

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

const vistaListaPostulantes = document.getElementById('vistaListaPostulantes');
const vistaIncorporarColegiado = document.getElementById('vistaIncorporarColegiado');
const btnVolverListaPostulantes = document.getElementById('btnVolverListaPostulantes');
const formIncorporar = document.getElementById('formIncorporar');
const incorporarTcId = document.getElementById('incorporarTcId');
const gridIdentificacionPostulante = document.getElementById('gridIdentificacionPostulante');
const gridPerfilPostulante = document.getElementById('gridPerfilPostulante');
const gridContactoPostulante = document.getElementById('gridContactoPostulante');
const listaDocumentosPostulante = document.getElementById('listaDocumentosPostulante');

const botonesTabPostulante = document.querySelectorAll('#vistaIncorporarColegiado .expediente-tabs__button');
const panelesTabPostulante = document.querySelectorAll('#vistaIncorporarColegiado .expediente-tab-panel');

const avatarPostulante = document.getElementById('avatarPostulante');
const nombrePostulanteSeleccionado = document.getElementById('nombrePostulanteSeleccionado');
const documentoPostulanteSeleccionado = document.getElementById('documentoPostulanteSeleccionado');
const badgeTramitePostulante = document.getElementById('badgeTramitePostulante');

const incorporarNumColegiatura = document.getElementById('incorporarNumColegiatura');
const incorporarFecha = document.getElementById('incorporarFecha');
const incorporarCategoria = document.getElementById('incorporarCategoria');
const incorporarCrearUsuario = document.getElementById('incorporarCrearUsuario');
const grupoCredencialesUsuario = document.getElementById('grupoCredencialesUsuario');
const incorporarUsuario = document.getElementById('incorporarUsuario');
const incorporarPassword = document.getElementById('incorporarPassword');

const btnGuardarIncorporar = document.getElementById('btnGuardarIncorporar');
const textoBtnGuardarIncorporar = document.getElementById('textoBtnGuardarIncorporar');
const iconoBtnGuardarIncorporar = document.getElementById('iconoBtnGuardarIncorporar');
const mensajeFormularioIncorporar = document.getElementById('mensajeFormularioIncorporar');

const errorIncorporarNumColegiatura = document.getElementById('errorIncorporarNumColegiatura');
const errorIncorporarFecha = document.getElementById('errorIncorporarFecha');
const errorIncorporarCategoria = document.getElementById('errorIncorporarCategoria');
const errorIncorporarUsuario = document.getElementById('errorIncorporarUsuario');
const errorIncorporarPassword = document.getElementById('errorIncorporarPassword');

const modalIncorporacionExitosa = document.getElementById('modalIncorporacionExitosa');
const mensajeIncorporacionExitosa = document.getElementById('mensajeIncorporacionExitosa');
const credencialesIncorporacionExitosa = document.getElementById('credencialesIncorporacionExitosa');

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
            abrirVistaIncorporar(Number(elementoAccion.dataset.tcId));
        }

        if (elementoAccion && elementoAccion.dataset.actionTc === 'descartar') {
            descartarPostulante(Number(elementoAccion.dataset.tcId));
        }
    });

    btnVolverListaPostulantes?.addEventListener('click', cerrarVistaIncorporar);
    document.getElementById('btnCancelarIncorporar')?.addEventListener('click', cerrarVistaIncorporar);

    botonesTabPostulante.forEach((boton) => {
        boton.addEventListener('click', () => activarTabPostulante(boton.dataset.tabTarget));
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

}

/*
|--------------------------------------------------------------------------
| Navegación por pestañas del expediente del postulante (mismo
| mecanismo que activarTabExpediente() en expediente.js)
|--------------------------------------------------------------------------
*/

function activarTabPostulante(tabId) {
    botonesTabPostulante.forEach((boton) => {
        const activo = boton.dataset.tabTarget === tabId;

        boton.classList.toggle('is-active', activo);
        boton.setAttribute('aria-selected', activo ? 'true' : 'false');
    });

    panelesTabPostulante.forEach((panel) => {
        panel.hidden = panel.dataset.tabPanel !== tabId;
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
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No hay postulantes pendientes de incorporar.</span>
                </td>
            </tr>
        `;

        return;
    }

    // Quien puede incorporar puede también descartar una solicitud (mismo permiso).
    const puedeDescartar = window.incorporarPermissions?.canCreate !== false;

    tablaPostulantesBody.innerHTML = filtradosPostulantes
        .map((item) => {
            const nombre = escaparHtml(item.nombre_completo);
            // Abreviatura (DNI/CE/PAS) en vez del nombre completo del tipo de
            // documento -- mismo criterio que ya usa familiares.js -- para
            // que quepa en una sola línea ("DNI 73073168" en vez de
            // "Documento nacional de identidad: 73073168").
            const documento = [escaparHtml(item.tipo_documento_abrev), escaparHtml(item.nro_documento)].filter(Boolean).join(' ');
            // Correo y celular apilados en líneas separadas -- unidos con
            // " / " en una sola línea, el correo se cortaba a la mitad en
            // columnas angostas.
            const contacto = [item.email, item.celular].filter((v) => v && v !== '-').map(escaparHtml).join('<br>') || '-';
            const tramite = item.estado_tramite
                ? `<span class="status-badge">${escaparHtml(item.estado_tramite)}</span>`
                : '<span class="status-badge status-badge--inactive">Sin trámite vinculado</span>';

            return `
                <tr>
                    <td class="column-id">${item.tc_id}</td>
                    <td class="category-name">${nombre}</td>
                    <td>${documento}</td>
                    <td class="incorporar-contact-cell">${contacto}</td>
                    <td>${tramite}</td>
                    <td class="column-actions">
                        <button type="button" class="row-actions-button" data-action-tc="incorporar" data-tc-id="${item.tc_id}" title="Incorporar" aria-label="Incorporar a ${nombre}">
                            <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                        </button>
                        ${puedeDescartar ? `<button type="button" class="row-actions-button row-actions-button--danger" data-action-tc="descartar" data-tc-id="${item.tc_id}" title="Descartar solicitud" aria-label="Descartar la solicitud de ${nombre}">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                        </button>` : ''}
                    </td>
                </tr>
            `;
        })
        .join('');
}

/** Descarta una solicitud pendiente que no se va a incorporar (p. ej. documento ya registrado, duplicada o de prueba). */
async function descartarPostulante(tcId) {
    const fila = listadoPostulantes.find((p) => Number(p.tc_id) === Number(tcId));
    const nombre = fila?.nombre_completo || 'este postulante';

    const confirmado = await window.cplConfirmar({
        titulo: 'Descartar solicitud',
        mensaje: `¿Descartar la solicitud de ${nombre}?`,
        ayuda: 'Sale de esta lista y su trámite queda como Rechazado en Portal web > Trámites, donde se conserva su información.',
        textoAceptar: 'Descartar',
        icono: 'fa-trash-can',
        variante: 'peligro'
    });

    if (!confirmado) {
        return;
    }

    try {
        const respuesta = await fetch(`${API_URL}?action=descartar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ tc_id: tcId })
        });
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo descartar la solicitud.');
        }

        await cargarPostulantes();
        await window.cplAvisar({ titulo: 'Solicitud descartada', mensaje: `Se descartó la solicitud de ${nombre}.`, icono: 'fa-circle-check', variante: 'ok' });
    } catch (error) {
        console.error('Error al descartar:', error);
        await window.cplAvisar({ titulo: 'No se pudo descartar', mensaje: error.message || 'No se pudo descartar la solicitud.', icono: 'fa-circle-exclamation', variante: 'peligro' });
    }
}

function mostrarEstadoCarga() {
    if (tablaPostulantesBody) {
        tablaPostulantesBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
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
                <td colspan="6" class="maintenance-table-empty">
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

/** La categoría «Ordinario» viene elegida por defecto (la que corresponde a casi todos los postulantes); se puede cambiar. */
function seleccionarCategoriaPorDefecto() {
    if (!incorporarCategoria) return;

    const ordinaria = categoriasDisponibles.find((c) => String(c.cat_nombre ?? '').trim().toLowerCase() === 'ordinario');

    if (!ordinaria) return;

    incorporarCategoria.value = String(ordinaria.cat_id);
    incorporarCategoria.dispatchEvent(new Event('change', { bubbles: true }));
}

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
            seleccionarCategoriaPorDefecto();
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

/*
 * Iniciales para el avatar del encabezado de perfil -- mismo criterio
 * que expediente.js (primer y último "token" del nombre completo).
 */
function obtenerIniciales(nombreCompleto) {
    const partes = String(nombreCompleto ?? '')
        .trim()
        .split(/\s+/)
        .filter(Boolean);

    if (partes.length === 0) {
        return '--';
    }

    if (partes.length === 1) {
        return partes[0].slice(0, 2).toUpperCase();
    }

    return (partes[0][0] + partes[partes.length - 1][0]).toUpperCase();
}

async function abrirVistaIncorporar(tcId) {
    if (!vistaIncorporarColegiado || !formIncorporar) {
        return;
    }

    const idSolicitud = ++solicitudDetalleActual;

    await asegurarCatalogosCargados();

    formIncorporar.reset();
    seleccionarCategoriaPorDefecto();
    limpiarErroresFormulario();
    incorporarCrearUsuario.checked = true;
    actualizarVisibilidadCredenciales();

    if (gridIdentificacionPostulante) gridIdentificacionPostulante.innerHTML = '';
    if (gridPerfilPostulante) gridPerfilPostulante.innerHTML = '';
    if (gridContactoPostulante) gridContactoPostulante.innerHTML = '';
    if (listaDocumentosPostulante) listaDocumentosPostulante.innerHTML = '';

    if (avatarPostulante) avatarPostulante.textContent = '--';
    if (nombrePostulanteSeleccionado) nombrePostulanteSeleccionado.textContent = 'Cargando postulante…';
    if (documentoPostulanteSeleccionado) documentoPostulanteSeleccionado.textContent = 'Documento: -';

    if (badgeTramitePostulante) {
        badgeTramitePostulante.textContent = 'Consultando…';
        badgeTramitePostulante.className = 'status-badge status-badge--neutral';
    }

    mostrarVistaIncorporar();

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

        if (avatarPostulante) {
            avatarPostulante.textContent = obtenerIniciales(data.nombre_completo);
        }

        if (nombrePostulanteSeleccionado) {
            nombrePostulanteSeleccionado.textContent = data.nombre_completo;
        }

        if (documentoPostulanteSeleccionado) {
            documentoPostulanteSeleccionado.textContent = `${data.tipo_documento}: ${data.nro_documento}`;
        }

        if (badgeTramitePostulante) {
            const tieneTramite = !!data.estado_tramite;

            badgeTramitePostulante.textContent = tieneTramite ? data.estado_tramite : 'Sin trámite vinculado';
            badgeTramitePostulante.className = `status-badge ${tieneTramite ? 'status-badge--info' : 'status-badge--neutral'}`;
        }

        if (gridIdentificacionPostulante) {
            gridIdentificacionPostulante.innerHTML = [
                campoDetalle('Nombre completo', data.nombre_completo),
                campoDetalle('Documento', `${data.tipo_documento}: ${data.nro_documento}`),
                campoDetalle('Nacionalidad', data.nacionalidad),
                campoDetalle('Género', data.genero),
                campoDetalle('Estado civil', data.estado_civil),
                campoDetalle('Nº de hijos', String(data.num_hijos ?? 0)),
                campoDetalle('Fecha de nacimiento', data.fecha_nacimiento),
            ].join('');
        }

        if (gridPerfilPostulante) {
            gridPerfilPostulante.innerHTML = [
                campoDetalle('Grado académico', data.grado_academico),
                campoDetalle('Situación laboral', data.situacion_laboral),
                campoDetalle('Aseguradora', data.aseguradora),
            ].join('');
        }

        if (gridContactoPostulante) {
            gridContactoPostulante.innerHTML = [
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
                ? `
                    <p class="incorporar-documents-empty">
                        <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                        <span>El postulante no adjuntó documentos.</span>
                    </p>
                `
                : `<div class="incorporar-documents-grid">${documentos.map((d) => `
                    <a class="incorporar-document-chip" href="${escaparHtml(d.ruta)}" target="_blank" rel="noopener noreferrer">
                        <i class="fa-regular fa-file-lines" aria-hidden="true"></i>
                        <span>${escaparHtml(d.nombre)}</span>
                        <i class="fa-solid fa-arrow-up-right-from-square incorporar-document-chip__open" aria-hidden="true"></i>
                    </a>
                `).join('')}</div>`;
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

function mostrarVistaIncorporar() {
    if (!vistaListaPostulantes || !vistaIncorporarColegiado) {
        return;
    }

    activarTabPostulante('identificacion');

    vistaListaPostulantes.hidden = true;
    vistaIncorporarColegiado.hidden = false;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function cerrarVistaIncorporar() {
    if (btnGuardarIncorporar?.disabled) {
        return;
    }

    if (!vistaListaPostulantes || !vistaIncorporarColegiado) {
        return;
    }

    vistaIncorporarColegiado.hidden = true;
    vistaListaPostulantes.hidden = false;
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
        // Cada campo ya muestra su propio error: no hace falta un banner genérico; se lleva el foco al primero.
        enfocarPrimerCampoConError();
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

            // El error "general" (p. ej. documento ya registrado) explica la causa; el mensaje genérico
            // "Revisa los campos señalados" lo taparía.
            const falla = new Error(resultado.errors?.general || resultado.msg || 'No se pudo incorporar al colegiado.');
            // Errores de campos concretos se ven junto al campo; el resto (documento repetido,
            // fallo del servidor) va además en un cuadro del sistema, que no depende del scroll.
            falla.avisarEnCuadro = !resultado.errors || Boolean(resultado.errors.general);
            throw falla;
        }

        // Se suelta el botón ANTES de cerrar: cerrarVistaIncorporar() no cierra mientras
        // el botón sigue deshabilitado (guarda contra cerrar a mitad de un guardado).
        cambiarEstadoBotonGuardar(false);
        cerrarVistaIncorporar();
        mostrarConfirmacionExitosa(resultado.data);
        await cargarPostulantes();
    } catch (error) {
        console.error('Error al incorporar:', error);
        const mensajeError = error.message || 'No se pudo incorporar al colegiado.';

        if (error.avisarEnCuadro !== false && typeof window.cplAvisar === 'function') {
            // Con el cuadro no se repite el mensaje en el banner del formulario.
            await window.cplAvisar({
                titulo: 'No se pudo incorporar',
                mensaje: mensajeError,
                icono: 'fa-circle-exclamation',
                variante: 'peligro'
            });
        } else if (error.avisarEnCuadro !== false) {
            mostrarMensajeFormulario(mensajeError);
        } else {
            // Errores de campos concretos del servidor: ya están junto a cada campo.
            enfocarPrimerCampoConError();
        }
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

/** Lleva el foco al primer campo con error; si es un combo del sistema (el <select> nativo está oculto), a su botón. */
function enfocarPrimerCampoConError() {
    const campo = formIncorporar?.querySelector('.is-invalid');

    if (!campo) {
        return;
    }

    const grupo = campo.closest('.maintenance-form__group');
    // Un combo del sistema se enfoca por su botón visible, no por el <select> nativo que queda oculto.
    const destino = grupo?.querySelector('.cs-select__trigger')
        ?? (campo.offsetParent !== null ? campo : grupo?.querySelector('input:not([type="hidden"]), textarea'));

    destino?.focus({ preventScroll: false });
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
    // El error "general" lo muestra el cuadro del sistema (ver incorporarColegiado); solo si ese
    // cuadro no existiera se usa el banner del formulario.
    if (errors.general && typeof window.cplAvisar !== 'function') {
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

    // Texto fijo ("Aceptar"): el título de la sección ya deja claro que se
    // trata de incorporar al colegiado, así que el botón no repite la acción.
    const texto = guardando ? 'Guardando...' : 'Aceptar';

    if (textoBtnGuardarIncorporar) {
        textoBtnGuardarIncorporar.textContent = texto;
    }

    btnGuardarIncorporar.setAttribute('title', texto);

    if (iconoBtnGuardarIncorporar) {
        iconoBtnGuardarIncorporar.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/
})();
