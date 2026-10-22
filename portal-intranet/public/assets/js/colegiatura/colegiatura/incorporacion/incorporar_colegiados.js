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
const avisoDocumentosIncorporar = document.getElementById('avisoDocumentosIncorporar');
const textoTabDocumentos = document.querySelector('#vistaIncorporarColegiado [data-tab-target="documentos"] span');

/* Estado de la pestaña Documentos (la respuesta de la acción «documentos» del servidor). */
let panelDocumentos = null;
let iniciales = '--';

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
const incorporarCobrarDerecho = document.getElementById('incorporarCobrarDerecho');
const filaCobrarDerecho = document.getElementById('filaCobrarDerecho');
const grupoCobroDerecho = document.getElementById('grupoCobroDerecho');
const incorporarMontoDerecho = document.getElementById('incorporarMontoDerecho');
const incorporarFormaPago = document.getElementById('incorporarFormaPago');
const incorporarReferencia = document.getElementById('incorporarReferencia');
const errorIncorporarMontoDerecho = document.getElementById('errorIncorporarMontoDerecho');
const errorIncorporarFormaPago = document.getElementById('errorIncorporarFormaPago');
let montoDerechoSugerido = 0;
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
    incorporarCobrarDerecho?.addEventListener('change', actualizarVisibilidadCobro);
    incorporarCategoria?.addEventListener('change', actualizarVisibilidadCobro);

    [incorporarNumColegiatura, incorporarFecha, incorporarCategoria, incorporarUsuario, incorporarPassword].forEach((campo) => {
        campo?.addEventListener('input', () => campo.classList.remove('is-invalid'));
        campo?.addEventListener('change', () => campo.classList.remove('is-invalid'));
    });

    formIncorporar?.addEventListener('submit', incorporarColegiado);

    // Pestaña Documentos: las acciones de cada requisito (aprobar, observar, adjuntar...) se delegan aquí.
    listaDocumentosPostulante?.addEventListener('click', manejarClicDocumentos);
    listaDocumentosPostulante?.addEventListener('change', manejarCambioDocumentos);
    listaDocumentosPostulante?.addEventListener('keydown', manejarTeclaDocumentos);
    incorporarCategoria?.addEventListener('change', actualizarAvisoDocumentos);
    document.getElementById('btnIrADocumentos')?.addEventListener('click', () => activarTabPostulante('documentos'));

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

        if (incorporarFormaPago) {
            const formas = Array.isArray(resultado.data?.formas_pago) ? resultado.data.formas_pago : [];
            incorporarFormaPago.innerHTML = '<option value="">Selecciona...</option>'
                + formas.map((f) => `<option value="${escaparHtml(f.fp_codigo)}">${escaparHtml(f.fp_nombre)}</option>`).join('');
        }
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
    if (incorporarCobrarDerecho) incorporarCobrarDerecho.checked = true;
    montoDerechoSugerido = 0;
    actualizarVisibilidadCobro();

    if (gridIdentificacionPostulante) gridIdentificacionPostulante.innerHTML = '';
    if (gridPerfilPostulante) gridPerfilPostulante.innerHTML = '';
    if (gridContactoPostulante) gridContactoPostulante.innerHTML = '';
    if (listaDocumentosPostulante) listaDocumentosPostulante.innerHTML = '';

    if (avatarPostulante) {
        avatarPostulante.textContent = '--';
        avatarPostulante.style.backgroundImage = '';
    }
    panelDocumentos = null;
    docTabActual = null;
    docArchivoPorTab = {};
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

        // Documentos del postulante: una pestaña por requisito, con su visor, su estado y sus acciones.
        iniciales = obtenerIniciales(data.nombre_completo);
        panelDocumentos = data.documentos || null;
        pintarDocumentos();

        montoDerechoSugerido = Number(data.monto_derecho_sugerido) || 0;
        if (incorporarMontoDerecho) incorporarMontoDerecho.value = montoDerechoSugerido > 0 ? montoDerechoSugerido.toFixed(2) : '';
        actualizarVisibilidadCobro();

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

/** Un honorario no paga derechos (Art. 15): se oculta el cobro. Para los demás, los campos solo aparecen si se va a cobrar. */
function actualizarVisibilidadCobro() {
    const categoria = categoriasDisponibles.find((c) => String(c.cat_id) === String(incorporarCategoria?.value));
    const esHonorario = normalizarTexto(categoria?.cat_nombre) === 'honorario';

    if (filaCobrarDerecho) filaCobrarDerecho.hidden = esHonorario;
    if (grupoCobroDerecho) grupoCobroDerecho.hidden = esHonorario || !incorporarCobrarDerecho?.checked;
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
        cobrar_derecho: !!incorporarCobrarDerecho?.checked && !filaCobrarDerecho?.hidden,
        monto_derecho: Number(incorporarMontoDerecho?.value || 0),
        fp_codigo: incorporarFormaPago?.value || '',
        referencia: incorporarReferencia?.value.trim() || '',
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

    if (payload.cobrar_derecho) {
        if (payload.monto_derecho <= 0) {
            mostrarErrorCampo(incorporarMontoDerecho, errorIncorporarMontoDerecho, 'Ingresa el monto del derecho.');
            formularioValido = false;
        }

        if (payload.fp_codigo === '') {
            mostrarErrorCampo(incorporarFormaPago, errorIncorporarFormaPago, 'Elige la forma de pago.');
            formularioValido = false;
        }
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
        const cuenta = data.usuario
            ? `Cuenta creada -- usuario: ${data.usuario.usu_nombre_usuario}. Comunica la contraseña temporal al colegiado por un canal seguro; no vuelve a mostrarse.`
            : 'No se creó cuenta de acceso al portal para este colegiado.';

        const cobro = data.cobrado > 0 ? ` El cobro del derecho (S/ ${Number(data.cobrado).toFixed(2)}) quedó registrado en Pagos.` : '';

        credencialesIncorporacionExitosa.textContent = (data.foto_perfil
            ? `${cuenta} Su foto de perfil ya quedó asignada.`
            : cuenta) + cobro;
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

    if (errors.monto_derecho) {
        mostrarErrorCampo(incorporarMontoDerecho, errorIncorporarMontoDerecho, errors.monto_derecho);
    }

    if (errors.fp_codigo) {
        mostrarErrorCampo(incorporarFormaPago, errorIncorporarFormaPago, errors.fp_codigo);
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
| Pestaña «Documentos»: revisión requisito por requisito
|--------------------------------------------------------------------------
| Cada requisito pasa por: sin enviar -> por revisar -> aprobado / observado. Todos deben quedar
| aprobados (o recibidos en ventanilla) para poder incorporar; el servidor también lo exige.
| La imagen aprobada de las fotos puede elegirse como foto de perfil del colegiado.
*/

const ESTADOS_DOCUMENTO = {
    A: { texto: 'Aprobado', clase: 'status-badge--active' },
    P: { texto: 'Por revisar', clase: 'status-badge--neutral' },
    O: { texto: 'Observado', clase: 'status-badge--info' },
    S: { texto: 'Sin enviar', clase: 'status-badge--inactive' }
};

function puedeRevisarDocumentos() {
    return Boolean(window.incorporarPermissions?.canCreate);
}

const ICONOS_ESTADO_DOCUMENTO = {
    A: 'fa-solid fa-circle-check',
    P: 'fa-solid fa-hourglass-half',
    O: 'fa-solid fa-triangle-exclamation',
    S: 'fa-regular fa-circle',
    L: 'fa-solid fa-folder-open'
};

const URL_ARCHIVO_DOCUMENTO = `${window.basePath}/api/colegiatura/colegiatura/incorporar/documento_postulante`;

/** Pestaña de requisito abierta y archivo que se está viendo en cada una (se conservan al repintar). */
let docTabActual = null;
let docArchivoPorTab = {};

/** Dirección del visor del intranet para un archivo del postulante (ver dentro de la pantalla o descargar). */
function urlArchivoDocumento(archivo, descargar = false) {
    const tcId = Number(incorporarTcId?.value || 0);
    const base = archivo.tcd_id
        ? `${URL_ARCHIVO_DOCUMENTO}?tc_id=${tcId}&tcd_id=${archivo.tcd_id}`
        : `${URL_ARCHIVO_DOCUMENTO}?tc_id=${tcId}&ruta=${encodeURIComponent(archivo.ruta || '')}`;

    return descargar ? `${base}&descargar=1` : base;
}

/** Las solicitudes antiguas (sin requisito asignado) se muestran como una pestaña más, solo para consultar. */
function requisitoSinClasificar(panel) {
    if (!panel.sin_clasificar || panel.sin_clasificar.length === 0) {
        return null;
    }

    return {
        req_id: 'legado',
        legado: true,
        nombre: 'Archivos sin clasificar',
        ayuda: '',
        max: 0,
        solo_imagen: false,
        estado: 'L',
        observacion: '',
        restantes: 0,
        recibido_ventanilla: false,
        archivos: panel.sin_clasificar.map((d, i) => ({
            clave: `l${i}`,
            tcd_id: 0,
            ruta: d.ruta,
            nombre: d.nombre,
            es_imagen: /\.(jpe?g|png)$/i.test(d.nombre),
            fisico: false,
            es_perfil: false
        }))
    };
}

function pintarDocumentos() {
    if (!listaDocumentosPostulante) {
        return;
    }

    const panel = panelDocumentos;

    if (!panel) {
        listaDocumentosPostulante.innerHTML = '';
        actualizarAvisoDocumentos();
        return;
    }

    const puede = puedeRevisarDocumentos();
    const porcentaje = panel.total > 0 ? Math.round((panel.aprobados / panel.total) * 100) : 100;
    const hayPorEnviar = panel.requisitos.some((r) => r.estado === 'S');
    const hayArchivos = panel.requisitos.some((r) => r.archivos.some((a) => !a.fisico)) || (panel.sin_clasificar || []).length > 0;
    const legado = requisitoSinClasificar(panel);
    const pestanas = legado ? [...panel.requisitos, legado] : panel.requisitos;

    if (!pestanas.some((r) => String(r.req_id) === String(docTabActual))) {
        const primeroPorRevisar = panel.requisitos.find((r) => r.estado === 'P');
        docTabActual = String((primeroPorRevisar || pestanas[0])?.req_id ?? '');
    }

    const resumen = `
        <div class="doc-resumen">
            <div class="doc-resumen__texto">
                <strong>${panel.aprobados} de ${panel.total} requisitos aprobados</strong>
                <span>${panel.extranjero
                    ? 'Postulante extranjero: en lugar del DNI y el Certificado Único Laboral se piden los documentos de transitorios.'
                    : 'Cada requisito debe quedar aprobado para poder incorporar al colegiado.'}</span>
            </div>
            <div class="doc-resumen__barra" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="${porcentaje}"><i style="width:${porcentaje}%"></i></div>
            <div class="doc-resumen__acciones">
                ${hayArchivos ? `
                    <a class="maintenance-primary-button" href="${escaparHtml(`${URL_ARCHIVO_DOCUMENTO}?tc_id=${Number(incorporarTcId?.value || 0)}&todos=1`)}" title="Descarga todos los archivos del postulante en un ZIP, una carpeta por requisito">
                        <i class="fa-solid fa-file-zipper" aria-hidden="true"></i>
                        <span>Descargar documentos</span>
                    </a>` : ''}
                ${puede && hayPorEnviar ? `
                    <button type="button" class="maintenance-secondary-button" data-doc="recibir-todos">
                        <i class="fa-solid fa-box-archive" aria-hidden="true"></i>
                        <span>Marcar los que faltan como recibidos en ventanilla</span>
                    </button>` : ''}
            </div>
        </div>
    `;

    const botonesPestanas = pestanas.map((r) => {
        const estado = ESTADOS_DOCUMENTO[r.estado];
        const activa = String(r.req_id) === String(docTabActual);

        return `
            <button type="button" class="doc-tab doc-tab--${r.estado.toLowerCase()} ${activa ? 'is-active' : ''}" role="tab"
                    aria-selected="${activa ? 'true' : 'false'}" tabindex="${activa ? '0' : '-1'}" data-doc-tab="${r.req_id}">
                <i class="doc-tab__icono ${ICONOS_ESTADO_DOCUMENTO[r.estado] || ICONOS_ESTADO_DOCUMENTO.S}" aria-hidden="true"></i>
                <span class="doc-tab__nombre">${escaparHtml(r.nombre)}</span>
                <small>${r.legado ? `${r.archivos.length} archivo${r.archivos.length === 1 ? '' : 's'}` : (estado?.texto || '')}</small>
            </button>`;
    }).join('');

    const actual = pestanas.find((r) => String(r.req_id) === String(docTabActual));

    listaDocumentosPostulante.innerHTML = `
        ${resumen}
        <div class="doc-visor-layout">
            <div class="doc-tabs" role="tablist" aria-label="Requisitos del postulante" aria-orientation="vertical">${botonesPestanas}</div>
            ${actual ? htmlRequisitoDocumento(actual, puede) : ''}
        </div>
    `;

    actualizarAvatarPostulante();
    actualizarAvisoDocumentos();
}

/** Archivo que se muestra en el visor de un requisito: el elegido por el personal o, por defecto, el primero con archivo. */
function archivoEnVisor(r) {
    const conArchivo = r.archivos.filter((a) => !a.fisico);
    const clave = docArchivoPorTab[String(r.req_id)];

    return conArchivo.find((a) => claveArchivoDocumento(a) === clave) || conArchivo[0] || null;
}

function claveArchivoDocumento(a) {
    return a.clave || `t${a.tcd_id}`;
}

function htmlVisorDocumento(r, visto) {
    if (!visto) {
        const recibido = r.recibido_ventanilla;

        return `
            <div class="doc-visor__vacio">
                <i class="fa-solid ${recibido ? 'fa-box-archive' : 'fa-file-circle-question'}" aria-hidden="true"></i>
                <strong>${recibido ? 'Recibido en ventanilla' : 'Todavía sin archivo'}</strong>
                <span>${recibido
                    ? 'El postulante entregó este documento en papel; no hay archivo digital que mostrar.'
                    : 'El postulante aún no envía este documento. Puedes adjuntarlo tú mismo o marcarlo como recibido en ventanilla.'}</span>
            </div>`;
    }

    const url = escaparHtml(urlArchivoDocumento(visto));

    if (visto.es_imagen) {
        return `
            <a class="doc-visor__enlace" href="${url}" target="_blank" rel="noopener noreferrer" title="Abrir la imagen en una pestaña nueva">
                <img class="doc-visor__imagen" src="${url}" alt="${escaparHtml(visto.nombre)}">
            </a>`;
    }

    return `<iframe class="doc-visor__marco" src="${url}#view=FitH" title="${escaparHtml(visto.nombre)}"></iframe>`;
}

function htmlRequisitoDocumento(r, puede) {
    const estado = ESTADOS_DOCUMENTO[r.estado];
    const visto = archivoEnVisor(r);
    const claveVista = visto ? claveArchivoDocumento(visto) : '';

    const filas = r.archivos.map((a) => {
        if (a.fisico) {
            return `<div class="doc-archivo doc-archivo--fisico"><span class="doc-archivo__ver"><i class="fa-solid fa-box-archive" aria-hidden="true"></i><span>Recibido en ventanilla</span></span></div>`;
        }

        const activo = claveArchivoDocumento(a) === claveVista;
        const etiquetaPerfil = a.es_perfil ? '<small class="doc-archivo__perfil"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Foto de perfil</small>' : '';

        return `
            <div class="doc-archivo ${activo ? 'is-activo' : ''}">
                <button type="button" class="doc-archivo__ver" data-doc-archivo="${claveArchivoDocumento(a)}" title="Ver este archivo">
                    <i class="${a.es_imagen ? 'fa-regular fa-image' : 'fa-regular fa-file-pdf'}" aria-hidden="true"></i>
                    <span>${escaparHtml(a.nombre)}${etiquetaPerfil}</span>
                </button>
                <a class="doc-archivo__accion" href="${escaparHtml(urlArchivoDocumento(a, true))}" title="Descargar" aria-label="Descargar ${escaparHtml(a.nombre)}">
                    <i class="fa-solid fa-download" aria-hidden="true"></i>
                </a>
                <a class="doc-archivo__accion" href="${escaparHtml(urlArchivoDocumento(a))}" target="_blank" rel="noopener noreferrer" title="Abrir en una pestaña nueva" aria-label="Abrir ${escaparHtml(a.nombre)} en una pestaña nueva">
                    <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                </a>
            </div>`;
    }).join('');

    // La foto de perfil se elige entre las imágenes ya aprobadas de un requisito de fotografías.
    const elegirPerfil = visto && visto.es_imagen && r.solo_imagen && r.estado === 'A' && puede
        ? `<button type="button" class="doc-foto__elegir ${visto.es_perfil ? 'is-activa' : ''}" data-doc="foto" data-tcd="${visto.tcd_id}">${visto.es_perfil
            ? '<i class="fa-solid fa-circle-check" aria-hidden="true"></i> Es su foto de perfil'
            : '<i class="fa-regular fa-id-badge" aria-hidden="true"></i> Usar esta imagen como foto de perfil'}</button>`
        : '';

    const observacion = r.estado === 'O' && r.observacion
        ? `<div class="doc-observacion"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
               <div><strong>Observación enviada al postulante</strong><p>${escaparHtml(r.observacion)}</p>
               <small>Espera que vuelva a subirlo con el enlace del correo, o adjúntalo tú mismo.</small></div></div>`
        : '';

    const notaLegado = r.legado
        ? `<p class="doc-nota">Esta solicitud se hizo antes de que el formulario separara los documentos por requisito. Revísalos aquí y luego marca cada requisito como recibido en ventanilla o adjunta el archivo en su pestaña.</p>`
        : '';

    let acciones = '';

    if (puede && !r.legado) {
        const botones = [];

        if (r.estado === 'P' || r.estado === 'O') {
            botones.push(`<button type="button" class="maintenance-primary-button" data-doc="aprobar"><i class="fa-solid fa-check" aria-hidden="true"></i><span>Aprobar</span></button>`);
        }

        if (r.estado === 'P') {
            botones.push(`<button type="button" class="maintenance-secondary-button" data-doc="observar"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>Observar</span></button>`);
        }

        if (r.restantes > 0) {
            botones.push(`
                <label class="maintenance-secondary-button doc-adjuntar">
                    <i class="fa-solid fa-paperclip" aria-hidden="true"></i>
                    <span>${r.archivos.some((a) => !a.fisico) ? 'Agregar archivo' : 'Adjuntar archivo'}</span>
                    <input type="file" hidden data-doc-input ${r.max > 1 ? 'multiple' : ''} accept="${r.solo_imagen ? '.jpg,.jpeg,.png' : '.pdf,.jpg,.jpeg,.png'}">
                </label>`);
        }

        if (r.estado === 'S') {
            botones.push(`<button type="button" class="maintenance-secondary-button" data-doc="recibir"><i class="fa-solid fa-box-archive" aria-hidden="true"></i><span>Recibido en ventanilla</span></button>`);
        }

        if (r.estado === 'A' || r.estado === 'O') {
            botones.push(`<button type="button" class="maintenance-secondary-button" data-doc="deshacer"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i><span>${r.recibido_ventanilla ? 'Quitar recepción' : 'Volver a revisar'}</span></button>`);
        }

        acciones = `<div class="doc-acciones">${botones.join('')}</div>`;
    }

    const subtitulo = r.legado
        ? ''
        : `${r.max > 1 ? `Hasta ${r.max} archivos` : 'Un archivo'}${r.solo_imagen ? ' · solo imagen' : ''}`;

    return `
        <article class="doc-panel" role="tabpanel" data-req-id="${r.legado ? '' : r.req_id}">
            <header class="doc-panel__cabecera">
                <div class="doc-panel__titulo">
                    <h4>${escaparHtml(r.nombre)}</h4>
                    ${subtitulo ? `<small>${subtitulo}</small>` : ''}
                </div>
                ${estado && !r.legado ? `<span class="status-badge ${estado.clase}">${estado.texto}</span>` : ''}
            </header>
            <div class="doc-panel__cuerpo">
                <div class="doc-visor">${htmlVisorDocumento(r, visto)}</div>
                <aside class="doc-lateral">
                    ${notaLegado}
                    ${filas ? `<div class="doc-archivos">${filas}</div>` : ''}
                    ${elegirPerfil}
                    ${observacion}
                    ${acciones}
                </aside>
            </div>
        </article>`;
}

/** Si hay una foto de perfil elegida, el círculo del encabezado la muestra en lugar de las iniciales. */
function actualizarAvatarPostulante() {
    if (!avatarPostulante) {
        return;
    }

    const elegida = (panelDocumentos?.requisitos || []).flatMap((r) => r.archivos).find((a) => a.es_perfil && a.url);

    if (elegida) {
        avatarPostulante.textContent = '';
        avatarPostulante.style.backgroundImage = `url("${elegida.url}")`;
        avatarPostulante.style.backgroundSize = 'cover';
        avatarPostulante.style.backgroundPosition = 'center';
    } else {
        avatarPostulante.style.backgroundImage = '';
        avatarPostulante.textContent = iniciales;
    }
}

/** Aviso en «Datos de incorporación» y contador en la pestaña, según los requisitos que falten. */
function actualizarAvisoDocumentos() {
    const panel = panelDocumentos;

    if (textoTabDocumentos) {
        textoTabDocumentos.textContent = panel ? `Documentos (${panel.aprobados}/${panel.total})` : 'Documentos';
    }

    if (!avisoDocumentosIncorporar) {
        return;
    }

    const categoria = categoriasDisponibles.find((c) => String(c.cat_id) === String(incorporarCategoria?.value));
    const esHonorario = normalizarTexto(categoria?.cat_nombre) === 'honorario';
    const faltan = panel ? panel.total - panel.aprobados : 0;

    const mostrar = Boolean(panel) && faltan > 0 && !esHonorario;
    avisoDocumentosIncorporar.hidden = !mostrar;

    const texto = avisoDocumentosIncorporar.querySelector('[data-aviso-texto]');
    if (texto) {
        texto.textContent = faltan === 1
            ? 'Falta 1 documento por aprobar. Para incorporar al colegiado todos los requisitos deben estar aprobados.'
            : `Faltan ${faltan} documentos por aprobar. Para incorporar al colegiado todos los requisitos deben estar aprobados.`;
    }
}

async function manejarClicDocumentos(evento) {
    const pestana = evento.target.closest('[data-doc-tab]');

    if (pestana) {
        docTabActual = String(pestana.dataset.docTab);
        pintarDocumentos();
        return;
    }

    const archivoVisto = evento.target.closest('[data-doc-archivo]');

    if (archivoVisto) {
        docArchivoPorTab[String(docTabActual)] = archivoVisto.dataset.docArchivo;
        pintarDocumentos();
        return;
    }

    const boton = evento.target.closest('[data-doc]');

    if (!boton || boton.disabled || !puedeRevisarDocumentos()) {
        return;
    }

    const tcId = Number(incorporarTcId?.value || 0);
    const reqId = Number(boton.closest('[data-req-id]')?.dataset.reqId || 0);

    switch (boton.dataset.doc) {
        case 'aprobar':
            await enviarAccionDocumento('revisar_documento', { tc_id: tcId, req_id: reqId, decision: 'A' }, boton);
            break;

        case 'deshacer':
            await enviarAccionDocumento('revisar_documento', { tc_id: tcId, req_id: reqId, decision: 'P' }, boton);
            break;

        case 'observar': {
            const motivo = await pedirMotivoObservacion();

            if (motivo !== null) {
                await enviarAccionDocumento('revisar_documento', { tc_id: tcId, req_id: reqId, decision: 'O', observacion: motivo }, boton);
            }
            break;
        }

        case 'recibir':
            await enviarAccionDocumento('marcar_recibido', { tc_id: tcId, req_id: reqId }, boton);
            break;

        case 'recibir-todos': {
            const confirmado = typeof window.cplConfirmar === 'function'
                ? await window.cplConfirmar({
                    titulo: 'Marcar como recibidos',
                    mensaje: 'Todos los requisitos que aún no tienen archivo quedarán aprobados como «recibido en ventanilla».',
                    ayuda: 'Úsalo cuando el postulante entregó los documentos en papel. Puedes deshacerlo requisito por requisito.',
                    textoAceptar: 'Marcar como recibidos'
                })
                : false;

            if (confirmado) {
                await enviarAccionDocumento('marcar_recibido', { tc_id: tcId, req_id: 0 }, boton);
            }
            break;
        }

        case 'foto':
            await enviarAccionDocumento('elegir_foto', { tc_id: tcId, tcd_id: Number(boton.dataset.tcd) }, boton);
            break;

        default:
            break;
    }
}

async function pedirMotivoObservacion() {
    if (typeof window.cplPedirTexto !== 'function') {
        return null;
    }

    const motivo = await window.cplPedirTexto({
        titulo: 'Observar documento',
        mensaje: 'Escribe qué debe corregir el postulante. Le llegará por correo, con un enlace para volver a subir solo este documento.',
        etiqueta: 'Motivo de la observación',
        placeholder: 'Ej.: el sello de legalización no se lee'
    });

    if (motivo === null) {
        return null;
    }

    if (motivo.trim().length < 5) {
        await window.cplAvisar({ titulo: 'Falta el motivo', mensaje: 'Escribe el motivo de la observación (mínimo 5 caracteres).', icono: 'fa-circle-exclamation', variante: 'peligro' });
        return null;
    }

    return motivo.trim();
}

/** POST de una acción de la pestaña Documentos; al terminar repinta con el panel que devuelve el servidor. */
async function enviarAccionDocumento(accion, cuerpo, boton) {
    if (boton) {
        boton.disabled = true;
    }

    try {
        const respuesta = await fetch(`${API_URL}?action=${accion}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(cuerpo)
        });

        await procesarRespuestaDocumento(respuesta, accion);
    } catch (error) {
        console.error('Error en la acción de documentos:', error);
        await avisarErrorDocumento(error.message || 'No se pudo completar la acción.');
    } finally {
        if (boton && boton.isConnected) {
            boton.disabled = false;
        }
    }
}

async function procesarRespuestaDocumento(respuesta, accion) {
    const resultado = await respuesta.json();

    if (!respuesta.ok || !resultado.ok) {
        throw new Error(resultado.errors?.general || resultado.msg || 'No se pudo completar la acción.');
    }

    panelDocumentos = resultado.data?.panel || panelDocumentos;
    pintarDocumentos();

    let mensaje = resultado.msg || 'Listo.';

    if (accion === 'revisar_documento' && resultado.data && 'correo' in resultado.data && resultado.data.correo !== null) {
        mensaje = resultado.data.correo
            ? 'Documento observado. Se avisó al postulante por correo.'
            : 'Documento observado, pero no se pudo enviar el correo al postulante.';
    }

    if (typeof window.cplToast === 'function') {
        window.cplToast(mensaje);
    }
}

async function avisarErrorDocumento(mensaje) {
    if (typeof window.cplAvisar === 'function') {
        await window.cplAvisar({ titulo: 'No se pudo completar', mensaje, icono: 'fa-circle-exclamation', variante: 'peligro' });
    } else {
        mostrarMensajeFormulario(mensaje);
    }
}

/** Flechas arriba/abajo (o izquierda/derecha) para pasar de un requisito a otro, como en cualquier lista de pestañas. */
function manejarTeclaDocumentos(evento) {
    const pestana = evento.target.closest('[data-doc-tab]');

    if (!pestana || !['ArrowDown', 'ArrowUp', 'ArrowRight', 'ArrowLeft', 'Home', 'End'].includes(evento.key)) {
        return;
    }

    const pestanas = Array.from(listaDocumentosPostulante.querySelectorAll('[data-doc-tab]'));
    const indice = pestanas.indexOf(pestana);
    let destino = indice;

    if (evento.key === 'Home') destino = 0;
    else if (evento.key === 'End') destino = pestanas.length - 1;
    else if (evento.key === 'ArrowDown' || evento.key === 'ArrowRight') destino = Math.min(indice + 1, pestanas.length - 1);
    else destino = Math.max(indice - 1, 0);

    evento.preventDefault();
    docTabActual = String(pestanas[destino].dataset.docTab);
    pintarDocumentos();
    listaDocumentosPostulante.querySelector('.doc-tab.is-active')?.focus({ preventScroll: true });
}

/** El personal adjunta uno o más archivos a un requisito. */
async function manejarCambioDocumentos(evento) {
    const input = evento.target.closest('[data-doc-input]');

    if (!input || !input.files || input.files.length === 0 || !puedeRevisarDocumentos()) {
        return;
    }

    const reqId = Number(input.closest('[data-req-id]')?.dataset.reqId || 0);
    const datos = new FormData();
    datos.append('tc_id', String(Number(incorporarTcId?.value || 0)));
    datos.append('req_id', String(reqId));
    Array.from(input.files).forEach((archivo) => datos.append('archivo[]', archivo));

    input.closest('label')?.classList.add('is-cargando');

    try {
        const respuesta = await fetch(`${API_URL}?action=adjuntar_documento`, {
            method: 'POST',
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
            body: datos
        });

        await procesarRespuestaDocumento(respuesta, 'adjuntar_documento');
    } catch (error) {
        console.error('Error al adjuntar el documento:', error);
        await avisarErrorDocumento(error.message || 'No se pudo adjuntar el archivo.');
    } finally {
        input.value = '';
        input.closest('label')?.classList.remove('is-cargando');
    }
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/
})();
