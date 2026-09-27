'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
|
| CDL_DATOS_GENERALES es un registro único -- no hay lista ni paginación,
| solo se consulta y se guarda una fila.
*/

let datosGeneralesColegioActuales = null;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const estadoCargaDatosGeneralesColegio = document.getElementById('estadoCargaDatosGeneralesColegio');

const btnCancelarDatosGeneralesColegio = document.getElementById('btnCancelarDatosGeneralesColegio');
const btnGuardarDatosGeneralesColegio = document.getElementById('btnGuardarDatosGeneralesColegio');
const textoBtnGuardarDatosGeneralesColegio = document.getElementById('textoBtnGuardarDatosGeneralesColegio');

const formDatosGeneralesColegio = document.getElementById('formDatosGeneralesColegio');
const datosGeneralesColegioId = document.getElementById('datosGeneralesColegioId');
const datosGeneralesColegioNombre = document.getElementById('datosGeneralesColegioNombre');
const datosGeneralesColegioRazonSocial = document.getElementById('datosGeneralesColegioRazonSocial');
const datosGeneralesColegioRuc = document.getElementById('datosGeneralesColegioRuc');
const datosGeneralesColegioFechaFundacion = document.getElementById('datosGeneralesColegioFechaFundacion');
const datosGeneralesColegioRegistroPj = document.getElementById('datosGeneralesColegioRegistroPj');
const datosGeneralesColegioEstado = document.getElementById('datosGeneralesColegioEstado');

const mensajeFormularioDatosGeneralesColegio = document.getElementById('mensajeFormularioDatosGeneralesColegio');
const errorDatosGeneralesColegioNombre = document.getElementById('errorDatosGeneralesColegioNombre');
const errorDatosGeneralesColegioRazonSocial = document.getElementById('errorDatosGeneralesColegioRazonSocial');
const errorDatosGeneralesColegioRuc = document.getElementById('errorDatosGeneralesColegioRuc');
const errorDatosGeneralesColegioRegistroPj = document.getElementById('errorDatosGeneralesColegioRegistroPj');

const CAMPOS_EDITABLES = [
    datosGeneralesColegioNombre,
    datosGeneralesColegioRazonSocial,
    datosGeneralesColegioRuc,
    datosGeneralesColegioFechaFundacion,
    datosGeneralesColegioRegistroPj,
    datosGeneralesColegioEstado
];

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarDatosGeneralesColegio();

async function iniciarDatosGeneralesColegio() {
    configurarEventos();
    await cargarDatosGeneralesColegio();
}

/*
|--------------------------------------------------------------------------
| Configurar eventos
|--------------------------------------------------------------------------
*/

function configurarEventos() {
    const permisos = window.datosGeneralesColegioPermissions ?? {};

    if (!permisos.canEdit) return;

    datosGeneralesColegioNombre?.addEventListener('input', () => {
        datosGeneralesColegioNombre.classList.remove('is-invalid');
        if (errorDatosGeneralesColegioNombre) errorDatosGeneralesColegioNombre.textContent = '';
    });

    datosGeneralesColegioRazonSocial?.addEventListener('input', () => {
        datosGeneralesColegioRazonSocial.classList.remove('is-invalid');
        if (errorDatosGeneralesColegioRazonSocial) errorDatosGeneralesColegioRazonSocial.textContent = '';
    });

    datosGeneralesColegioRuc?.addEventListener('input', (evento) => {
        evento.target.value = evento.target.value.replace(/\D/g, '').slice(0, 11);
        datosGeneralesColegioRuc.classList.remove('is-invalid');
        if (errorDatosGeneralesColegioRuc) errorDatosGeneralesColegioRuc.textContent = '';
    });

    datosGeneralesColegioRegistroPj?.addEventListener('input', () => {
        datosGeneralesColegioRegistroPj.classList.remove('is-invalid');
        if (errorDatosGeneralesColegioRegistroPj) errorDatosGeneralesColegioRegistroPj.textContent = '';
    });

    formDatosGeneralesColegio?.addEventListener('submit', controlarEnvioFormulario);

    btnCancelarDatosGeneralesColegio?.addEventListener('click', () => {
        rellenarFormulario(datosGeneralesColegioActuales);
        limpiarErroresFormulario();
    });
}

/*
|--------------------------------------------------------------------------
| Consultar datos generales
|--------------------------------------------------------------------------
*/

async function cargarDatosGeneralesColegio() {
    mostrarEstadoCarga();

    try {
        const endpoint = `${window.basePath}/portal-admin/api/portalweb/configuracion/datos_generales_colegio?action=obtener`;

        const respuesta = await fetch(endpoint, {
            method: 'GET',
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los datos generales del colegio.');
        }

        datosGeneralesColegioActuales = resultado.data;

        rellenarFormulario(datosGeneralesColegioActuales);
        habilitarCampos();

        if (estadoCargaDatosGeneralesColegio) {
            estadoCargaDatosGeneralesColegio.textContent = datosGeneralesColegioActuales
                ? 'Datos consultados correctamente.'
                : 'Todavía no hay datos generales registrados -- completa el formulario para crearlos.';
        }
    } catch (error) {
        console.error('Error al cargar los datos generales del colegio:', error);
        if (estadoCargaDatosGeneralesColegio) {
            estadoCargaDatosGeneralesColegio.textContent = error.message || 'No se pudieron cargar los datos generales del colegio.';
        }
    }
}

function habilitarCampos() {
    const permisos = window.datosGeneralesColegioPermissions ?? {};

    if (!permisos.canEdit) return;

    CAMPOS_EDITABLES.forEach((campo) => {
        if (campo) campo.disabled = false;
    });
}

function rellenarFormulario(datos) {
    if (datosGeneralesColegioId) datosGeneralesColegioId.value = datos?.id ?? '';
    if (datosGeneralesColegioNombre) datosGeneralesColegioNombre.value = datos?.nombre ?? '';
    if (datosGeneralesColegioRazonSocial) datosGeneralesColegioRazonSocial.value = datos?.razonSocial ?? '';
    if (datosGeneralesColegioRuc) datosGeneralesColegioRuc.value = datos?.ruc ?? '';
    if (datosGeneralesColegioFechaFundacion) datosGeneralesColegioFechaFundacion.value = formatearFechaParaInput(datos?.fechaFundacion);
    if (datosGeneralesColegioRegistroPj) datosGeneralesColegioRegistroPj.value = datos?.registroPj ?? '';
    if (datosGeneralesColegioEstado) datosGeneralesColegioEstado.checked = datos ? String(datos.estado) === '1' : true;
}

function formatearFechaParaInput(valor) {
    if (!valor) return '';

    const fecha = new Date(String(valor).replace(' ', 'T'));

    if (Number.isNaN(fecha.getTime())) return '';

    const yyyy = fecha.getFullYear();
    const mm = String(fecha.getMonth() + 1).padStart(2, '0');
    const dd = String(fecha.getDate()).padStart(2, '0');

    return `${yyyy}-${mm}-${dd}`;
}

/*
|--------------------------------------------------------------------------
| Envío del formulario
|--------------------------------------------------------------------------
*/

async function controlarEnvioFormulario(evento) {
    evento.preventDefault();

    limpiarErroresFormulario();

    const nombre = String(datosGeneralesColegioNombre?.value ?? '').replace(/\s+/g, ' ').trim();
    const razonSocial = String(datosGeneralesColegioRazonSocial?.value ?? '').replace(/\s+/g, ' ').trim();
    const ruc = String(datosGeneralesColegioRuc?.value ?? '').trim();
    const fechaFundacion = datosGeneralesColegioFechaFundacion?.value || null;
    const registroPj = String(datosGeneralesColegioRegistroPj?.value ?? '').replace(/\s+/g, ' ').trim();
    const estado = datosGeneralesColegioEstado?.checked ? 1 : 0;

    let formularioValido = true;

    if (nombre === '') {
        mostrarErrorCampo(datosGeneralesColegioNombre, errorDatosGeneralesColegioNombre, 'Ingresa el nombre del colegio.');
        formularioValido = false;
    } else if (nombre.length > 255) {
        mostrarErrorCampo(datosGeneralesColegioNombre, errorDatosGeneralesColegioNombre, 'El nombre admite como máximo 255 caracteres.');
        formularioValido = false;
    }

    if (ruc !== '' && !/^\d{11}$/.test(ruc)) {
        mostrarErrorCampo(datosGeneralesColegioRuc, errorDatosGeneralesColegioRuc, 'Ingresa un RUC válido de 11 dígitos.');
        formularioValido = false;
    }

    if (!formularioValido) {
        mostrarMensajeFormulario('Revisa los campos señalados.');
        return;
    }

    await guardarDatosGeneralesColegio({
        cdl_nombre: nombre,
        cdl_razon_social_sunat: razonSocial,
        cdl_ruc: ruc,
        cdl_fecha_fundacion: fechaFundacion,
        cdl_registro_pj: registroPj,
        cdl_estado: estado
    });
}

async function guardarDatosGeneralesColegio(datos) {
    cambiarEstadoBotonGuardar(true);

    try {
        const endpoint = `${window.basePath}/portal-admin/api/portalweb/configuracion/datos_generales_colegio?action=guardar`;

        const respuesta = await fetch(endpoint, {
            method: 'POST',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(datos)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            mostrarErroresApi(resultado.errors ?? {});
            throw new Error(resultado.msg || 'No se pudieron guardar los datos generales del colegio.');
        }

        datosGeneralesColegioActuales = resultado.data;
        rellenarFormulario(datosGeneralesColegioActuales);
        mostrarMensajeFormulario('Datos guardados correctamente.', 'success');
    } catch (error) {
        console.error('Error al guardar los datos generales del colegio:', error);
        mostrarMensajeFormulario(error.message || 'No se pudieron guardar los datos generales del colegio.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function mostrarErroresApi(errors) {
    if (errors.cdl_nombre) {
        mostrarErrorCampo(datosGeneralesColegioNombre, errorDatosGeneralesColegioNombre, errors.cdl_nombre);
    }

    if (errors.cdl_ruc) {
        mostrarErrorCampo(datosGeneralesColegioRuc, errorDatosGeneralesColegioRuc, errors.cdl_ruc);
    }

    if (errors.cdl_razon_social_sunat) {
        mostrarErrorCampo(datosGeneralesColegioRazonSocial, errorDatosGeneralesColegioRazonSocial, errors.cdl_razon_social_sunat);
    }

    if (errors.cdl_registro_pj) {
        mostrarErrorCampo(datosGeneralesColegioRegistroPj, errorDatosGeneralesColegioRegistroPj, errors.cdl_registro_pj);
    }
}

function mostrarErrorCampo(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormulario() {
    datosGeneralesColegioNombre?.classList.remove('is-invalid');
    datosGeneralesColegioRazonSocial?.classList.remove('is-invalid');
    datosGeneralesColegioRuc?.classList.remove('is-invalid');
    datosGeneralesColegioRegistroPj?.classList.remove('is-invalid');

    if (errorDatosGeneralesColegioNombre) errorDatosGeneralesColegioNombre.textContent = '';
    if (errorDatosGeneralesColegioRazonSocial) errorDatosGeneralesColegioRazonSocial.textContent = '';
    if (errorDatosGeneralesColegioRuc) errorDatosGeneralesColegioRuc.textContent = '';
    if (errorDatosGeneralesColegioRegistroPj) errorDatosGeneralesColegioRegistroPj.textContent = '';

    if (mensajeFormularioDatosGeneralesColegio) {
        mensajeFormularioDatosGeneralesColegio.textContent = '';
        mensajeFormularioDatosGeneralesColegio.hidden = true;
    }
}

function mostrarMensajeFormulario(mensaje) {
    if (!mensajeFormularioDatosGeneralesColegio) return;

    mensajeFormularioDatosGeneralesColegio.textContent = mensaje;
    mensajeFormularioDatosGeneralesColegio.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarDatosGeneralesColegio) return;

    btnGuardarDatosGeneralesColegio.disabled = guardando;

    if (!textoBtnGuardarDatosGeneralesColegio) return;

    textoBtnGuardarDatosGeneralesColegio.textContent = guardando ? 'Guardando...' : 'Guardar cambios';
}

/*
|--------------------------------------------------------------------------
| Estados visuales
|--------------------------------------------------------------------------
*/

function mostrarEstadoCarga() {
    if (estadoCargaDatosGeneralesColegio) estadoCargaDatosGeneralesColegio.textContent = 'Consultando datos generales...';
}
})();
