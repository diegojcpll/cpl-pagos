'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/colegiatura/administrar/config_constancias`;

let listadoConfig = [];

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaConfigConstanciasBody = document.getElementById('tablaConfigConstanciasBody');
const totalConfigConstancias = document.getElementById('totalConfigConstancias');

const modalConfigConstancia = document.getElementById('modalConfigConstancia');
const formConfigConstancia = document.getElementById('formConfigConstancia');
const configConstanciaTitId = document.getElementById('configConstanciaTitId');
const configConstanciaDescargas = document.getElementById('configConstanciaDescargas');
const subtituloModalConfigConstancia = document.getElementById('subtituloModalConfigConstancia');
const btnGuardarConfigConstancia = document.getElementById('btnGuardarConfigConstancia');
const textoBtnGuardarConfigConstancia = document.getElementById('textoBtnGuardarConfigConstancia');
const iconoBtnGuardarConfigConstancia = document.getElementById('iconoBtnGuardarConfigConstancia');
const mensajeFormularioConfigConstancia = document.getElementById('mensajeFormularioConfigConstancia');
const errorConfigConstanciaDescargas = document.getElementById('errorConfigConstanciaDescargas');

let elementoConFocoAntesDelModal = null;

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarConfigConstancias();

async function iniciarConfigConstancias() {
    configurarEventos();
    await cargarConfiguracion();
}

function configurarEventos() {
    document.getElementById('btnCerrarModalConfigConstancia')?.addEventListener('click', cerrarModal);
    document.getElementById('btnCancelarConfigConstancia')?.addEventListener('click', cerrarModal);
    modalConfigConstancia?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="config-constancia"]')) {
            cerrarModal();
        }
    });

    configConstanciaDescargas?.addEventListener('input', () => configConstanciaDescargas.classList.remove('is-invalid'));

    formConfigConstancia?.addEventListener('submit', guardarConfiguracion);

    document.addEventListener('click', (evento) => {
        const elementoAccion = evento.target.closest('[data-action-cc]');

        if (elementoAccion && elementoAccion.dataset.actionCc === 'editar') {
            abrirModalEditar(Number(elementoAccion.dataset.titId));
        }
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && modalConfigConstancia && !modalConfigConstancia.hidden) {
            cerrarModal();
        }
    });
}

/*
|--------------------------------------------------------------------------
| Listado
|--------------------------------------------------------------------------
*/

async function cargarConfiguracion() {
    mostrarEstadoCarga();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudo cargar la configuración.');
        }

        listadoConfig = Array.isArray(resultado.data) ? resultado.data : [];
        renderizarLista();
    } catch (error) {
        console.error('Error al cargar la configuración de constancias:', error);
        mostrarEstadoError(error.message || 'No se pudo cargar la configuración.');
    }
}

function renderizarLista() {
    if (totalConfigConstancias) {
        totalConfigConstancias.textContent = listadoConfig.length === 1
            ? 'Se encontró 1 tipo de constancia.'
            : `Se encontraron ${listadoConfig.length} tipos de constancia.`;
    }

    if (!tablaConfigConstanciasBody) {
        return;
    }

    if (listadoConfig.length === 0) {
        tablaConfigConstanciasBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No hay tipos de trámite que generen una constancia.</span>
                </td>
            </tr>
        `;

        return;
    }

    tablaConfigConstanciasBody.innerHTML = listadoConfig
        .map((item) => {
            const descargas = item.tit_numero_descargas === 0
                ? 'Sin límite'
                : `${item.tit_numero_descargas} descarga${item.tit_numero_descargas === 1 ? '' : 's'}`;

            return `
                <tr>
                    <td class="column-id">${item.tit_id}</td>
                    <td class="category-name">${escaparHtml(item.tipo_documento)}</td>
                    <td>${escaparHtml(item.tit_nombre)}</td>
                    <td class="column-money">${escaparHtml(item.tit_monto)}</td>
                    <td>${escaparHtml(descargas)}</td>
                    <td class="column-actions">
                        <button type="button" class="row-actions-button" data-action-cc="editar" data-tit-id="${item.tit_id}" title="Editar" aria-label="Editar configuración de ${escaparHtml(item.tipo_documento)}">
                            <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                        </button>
                    </td>
                </tr>
            `;
        })
        .join('');
}

function mostrarEstadoCarga() {
    if (tablaConfigConstanciasBody) {
        tablaConfigConstanciasBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando configuración...</span>
                </td>
            </tr>
        `;
    }

    if (totalConfigConstancias) {
        totalConfigConstancias.textContent = 'Consultando configuración...';
    }
}

function mostrarEstadoError(mensaje) {
    if (tablaConfigConstanciasBody) {
        tablaConfigConstanciasBody.innerHTML = `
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
| Modal editar
|--------------------------------------------------------------------------
*/

function abrirModalEditar(titId) {
    const item = listadoConfig.find((i) => Number(i.tit_id) === Number(titId));

    if (!item || !modalConfigConstancia) {
        return;
    }

    elementoConFocoAntesDelModal = document.activeElement;

    limpiarErroresFormulario();

    configConstanciaTitId.value = String(item.tit_id);
    configConstanciaDescargas.value = String(item.tit_numero_descargas);
    subtituloModalConfigConstancia.textContent = `${item.tipo_documento} (${item.tit_nombre})`;

    modalConfigConstancia.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => configConstanciaDescargas?.focus(), 0);
}

function cerrarModal() {
    if (btnGuardarConfigConstancia?.disabled) {
        return;
    }

    if (!modalConfigConstancia) {
        return;
    }

    modalConfigConstancia.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (elementoConFocoAntesDelModal instanceof HTMLElement) {
        elementoConFocoAntesDelModal.focus();
    }
}

async function guardarConfiguracion(evento) {
    evento.preventDefault();
    limpiarErroresFormulario();

    const payload = {
        tit_id: Number(configConstanciaTitId.value || 0),
        tit_numero_descargas: configConstanciaDescargas.value.trim()
    };

    if (payload.tit_numero_descargas === '' || Number(payload.tit_numero_descargas) < 0 || !Number.isInteger(Number(payload.tit_numero_descargas))) {
        mostrarErrorCampo('Ingresa un número entero de 0 a más.');
        return;
    }

    cambiarEstadoBotonGuardar(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=actualizar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            if (resultado.errors?.tit_numero_descargas) {
                mostrarErrorCampo(resultado.errors.tit_numero_descargas);
            }

            throw new Error(resultado.msg || 'No se pudo guardar la configuración.');
        }

        cerrarModal();
        await cargarConfiguracion();
    } catch (error) {
        console.error('Error al guardar la configuración:', error);
        mostrarMensajeFormulario(error.message || 'No se pudo guardar la configuración.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function mostrarErrorCampo(mensaje) {
    configConstanciaDescargas?.classList.add('is-invalid');

    if (errorConfigConstanciaDescargas) {
        errorConfigConstanciaDescargas.textContent = mensaje;
    }
}

function limpiarErroresFormulario() {
    configConstanciaDescargas?.classList.remove('is-invalid');

    if (errorConfigConstanciaDescargas) {
        errorConfigConstanciaDescargas.textContent = '';
    }

    if (mensajeFormularioConfigConstancia) {
        mensajeFormularioConfigConstancia.textContent = '';
        mensajeFormularioConfigConstancia.hidden = true;
    }
}

function mostrarMensajeFormulario(mensaje) {
    if (!mensajeFormularioConfigConstancia) {
        return;
    }

    mensajeFormularioConfigConstancia.textContent = mensaje;
    mensajeFormularioConfigConstancia.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarConfigConstancia) {
        return;
    }

    btnGuardarConfigConstancia.disabled = guardando;

    // Texto fijo ("Aceptar"): el título del modal ya dice qué constancia se
    // está editando, así que el botón no repite el nombre.
    const texto = guardando ? 'Guardando...' : 'Aceptar';

    if (textoBtnGuardarConfigConstancia) {
        textoBtnGuardarConfigConstancia.textContent = texto;
    }

    btnGuardarConfigConstancia.setAttribute('title', texto);

    if (iconoBtnGuardarConfigConstancia) {
        iconoBtnGuardarConfigConstancia.className = guardando ? 'fa-solid fa-spinner fa-spin' : 'fa-solid fa-check';
    }
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/
})();
