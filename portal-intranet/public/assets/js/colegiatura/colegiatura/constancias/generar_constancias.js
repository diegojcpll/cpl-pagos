'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Estado local
|--------------------------------------------------------------------------
*/

const API_URL = `${window.basePath}/api/colegiatura/colegiatura/constancias/generar_constancias`;

let listadoColegiados = [];
let filtradosColegiados = [];
let paginaActualCol = 1;
let registrosPorPaginaCol = 5;

let tiposDisponibles = [];
let catalogosCargados = false;
let colegiadoActual = null;

/*
|--------------------------------------------------------------------------
| Elementos de la interfaz
|--------------------------------------------------------------------------
*/

const tablaColegiadosBody = document.getElementById('tablaColegiadosBody');
const totalColegiados = document.getElementById('totalColegiados');
const resumenColegiados = document.getElementById('resumenColegiados');
const buscarColegiadoInput = document.getElementById('buscarColegiado');
const btnLimpiarFiltrosColegiado = document.getElementById('btnLimpiarFiltrosColegiado');

const registrosPorPaginaColegiadosSelect = document.getElementById('registrosPorPaginaColegiados');
const registrosPorPaginaColegiadosInferiorSelect = document.getElementById('registrosPorPaginaColegiadosInferior');

const modalGenerarConstancia = document.getElementById('modalGenerarConstancia');
const formGenerarConstancia = document.getElementById('formGenerarConstancia');
const generarColId = document.getElementById('generarColId');
const subtituloModalGenerarConstancia = document.getElementById('subtituloModalGenerarConstancia');
const generarTipo = document.getElementById('generarTipo');
const generarObservacion = document.getElementById('generarObservacion');
const generarFormaPago = document.getElementById('generarFormaPago');
const generarReferencia = document.getElementById('generarReferencia');
const errorGenerarFormaPago = document.getElementById('errorGenerarFormaPago');
const btnGuardarGenerarConstancia = document.getElementById('btnGuardarGenerarConstancia');
const textoBtnGuardarGenerarConstancia = document.getElementById('textoBtnGuardarGenerarConstancia');
const mensajeFormularioGenerarConstancia = document.getElementById('mensajeFormularioGenerarConstancia');
const errorGenerarTipo = document.getElementById('errorGenerarTipo');

const modalConstanciaGenerada = document.getElementById('modalConstanciaGenerada');
const mensajeConstanciaGenerada = document.getElementById('mensajeConstanciaGenerada');
const mensajeDescargaConstancia = document.getElementById('mensajeDescargaConstancia');
const btnDescargarConstancia = document.getElementById('btnDescargarConstancia');
const textoBtnDescargarConstancia = document.getElementById('textoBtnDescargarConstancia');

let elementoConFocoAntesDelModal = null;
let bloqueoSinUsuario = false;
let constanciaGenerada = null; // { traId, colId } de la última constancia emitida (para descargarla)

/*
|--------------------------------------------------------------------------
| Inicialización
|--------------------------------------------------------------------------
*/

iniciarGenerarConstancias();

async function iniciarGenerarConstancias() {
    configurarEventos();
    await cargarColegiados();

    // ?col_id=N (ej. desde Pagos > Recalcular habilitación): abre directamente su constancia
    const colIdUrl = Number(new URLSearchParams(window.location.search).get('col_id') || 0);
    if (colIdUrl > 0) {
        await abrirModalGenerar(colIdUrl);
    }
}

function configurarEventos() {
    buscarColegiadoInput?.addEventListener('input', () => {
        paginaActualCol = 1;
        filtrarColegiados();
    });

    btnLimpiarFiltrosColegiado?.addEventListener('click', () => {
        if (buscarColegiadoInput) buscarColegiadoInput.value = '';
        paginaActualCol = 1;
        filtrarColegiados();
    });

    registrosPorPaginaColegiadosSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaCol);
    registrosPorPaginaColegiadosInferiorSelect?.addEventListener('change', controlarCambioRegistrosPorPaginaCol);

    document.addEventListener('click', (evento) => {
        const elementoAccion = evento.target.closest('[data-action-col]');

        if (elementoAccion && elementoAccion.dataset.actionCol === 'generar') {
            abrirModalGenerar(Number(elementoAccion.dataset.colId));
            return;
        }

        const boton = evento.target.closest('[data-pagination-page]');

        if (boton && !boton.disabled) {
            cambiarPaginaCol(Number(boton.dataset.paginationPage));
        }
    });

    document.getElementById('btnCerrarModalGenerarConstancia')?.addEventListener('click', cerrarModal);
    document.getElementById('btnCancelarGenerarConstancia')?.addEventListener('click', cerrarModal);
    modalGenerarConstancia?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="generar-constancia"]')) {
            cerrarModal();
        }
    });

    generarTipo?.addEventListener('change', () => generarTipo.classList.remove('is-invalid'));

    formGenerarConstancia?.addEventListener('submit', generarConstancia);

    document.getElementById('btnCerrarConstanciaGenerada')?.addEventListener('click', () => {
        modalConstanciaGenerada.hidden = true;
        document.body.classList.remove('maintenance-modal-open');
    });
    btnDescargarConstancia?.addEventListener('click', descargarConstanciaGenerada);
    modalConstanciaGenerada?.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-close-modal="constancia-generada"]')) {
            modalConstanciaGenerada.hidden = true;
            document.body.classList.remove('maintenance-modal-open');
        }
    });

    document.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape' && modalGenerarConstancia && !modalGenerarConstancia.hidden) {
            cerrarModal();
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
| Listado de colegiados
|--------------------------------------------------------------------------
*/

async function cargarColegiados() {
    mostrarEstadoCarga();

    try {
        const respuesta = await fetch(`${API_URL}?action=listar_colegiados`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin'
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            throw new Error(resultado.msg || 'No se pudieron cargar los colegiados.');
        }

        listadoColegiados = Array.isArray(resultado.data) ? resultado.data : [];
        filtrarColegiados();
    } catch (error) {
        console.error('Error al cargar colegiados:', error);
        mostrarEstadoError(error.message || 'No se pudieron cargar los colegiados.');
    }
}

function filtrarColegiados() {
    const textoBusqueda = normalizarTexto(buscarColegiadoInput?.value ?? '');

    filtradosColegiados = listadoColegiados.filter((item) => {
        if (textoBusqueda === '') {
            return true;
        }

        return normalizarTexto(item.num_colegiatura).includes(textoBusqueda)
            || normalizarTexto(item.nombre_colegiado).includes(textoBusqueda);
    });

    renderizarPaginaCol();
}

/*
|--------------------------------------------------------------------------
| Paginación (mismo motor que categorias.js)
|--------------------------------------------------------------------------
*/

function controlarCambioRegistrosPorPaginaCol(evento) {
    const valor = String(
        evento?.target?.value ?? registrosPorPaginaColegiadosSelect?.value ?? 'todos'
    );

    registrosPorPaginaCol = valor === 'todos' ? 'todos' : Number(valor);

    if (registrosPorPaginaColegiadosSelect) {
        registrosPorPaginaColegiadosSelect.value = valor;
    }

    if (registrosPorPaginaColegiadosInferiorSelect) {
        registrosPorPaginaColegiadosInferiorSelect.value = valor;
    }

    paginaActualCol = 1;

    renderizarPaginaCol();
}

function renderizarPaginaCol() {
    const totalResultados = filtradosColegiados.length;
    const totalPaginas = obtenerTotalPaginasCol();

    if (paginaActualCol > totalPaginas) {
        paginaActualCol = Math.max(totalPaginas, 1);
    }

    let registrosPagina = filtradosColegiados;

    if (registrosPorPaginaCol !== 'todos') {
        const limite = Number(registrosPorPaginaCol);
        const inicio = (paginaActualCol - 1) * limite;

        registrosPagina = filtradosColegiados.slice(inicio, inicio + limite);
    }

    renderizarColegiados(registrosPagina);
    actualizarContadoresPaginadosCol(totalResultados, listadoColegiados.length);
    renderizarPaginacionCol(totalPaginas);
}

function obtenerTotalPaginasCol() {
    if (registrosPorPaginaCol === 'todos') {
        return 1;
    }

    const limite = Number(registrosPorPaginaCol);

    if (limite <= 0) {
        return 1;
    }

    return Math.max(1, Math.ceil(filtradosColegiados.length / limite));
}

function cambiarPaginaCol(pagina) {
    const totalPaginas = obtenerTotalPaginasCol();

    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualCol) {
        return;
    }

    paginaActualCol = pagina;

    renderizarPaginaCol();

    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function renderizarPaginacionCol(totalPaginas) {
    const contenedorSuperior = document.getElementById('paginacionColegiadosSuperior');
    const contenedorInferior = document.getElementById('paginacionColegiadosInferior');
    const html = crearControlesPaginacion(totalPaginas, paginaActualCol);

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) {
            return;
        }

        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function actualizarContadoresPaginadosCol(cantidadFiltrada, cantidadTotal) {
    if (totalColegiados) {
        totalColegiados.textContent = cantidadFiltrada === 1
            ? 'Se encontró 1 colegiado.'
            : `Se encontraron ${cantidadFiltrada} colegiados.`;
    }

    if (!resumenColegiados) {
        return;
    }

    if (cantidadFiltrada === 0) {
        resumenColegiados.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaCol === 'todos') {
        resumenColegiados.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaCol);
    const inicio = (paginaActualCol - 1) * limite + 1;
    const fin = Math.min(paginaActualCol * limite, cantidadFiltrada);

    resumenColegiados.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

function renderizarColegiados(registros) {
    if (!tablaColegiadosBody) {
        return;
    }

    if (registros.length === 0) {
        tablaColegiadosBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron colegiados.</span>
                </td>
            </tr>
        `;

        return;
    }

    tablaColegiadosBody.innerHTML = registros
        .map((item) => {
            const numColegiatura = escaparHtml(item.num_colegiatura);
            const nombre = escaparHtml(item.nombre_colegiado);
            const claseHabilitacion = normalizarTexto(item.esthab_nombre) === 'habilitado' ? 'status-badge--active' : 'status-badge--inactive';
            const claseAcceso = item.tiene_usuario ? 'status-badge--active' : 'status-badge--inactive';

            return `
                <tr>
                    <td class="column-id">${item.col_id}</td>
                    <td class="category-name">${nombre}</td>
                    <td>${numColegiatura}</td>
                    <td><span class="status-badge ${claseHabilitacion}">${escaparHtml(item.esthab_nombre)}</span></td>
                    <td><span class="status-badge ${claseAcceso}">${item.tiene_usuario ? 'Sí' : 'No'}</span></td>
                    <td class="column-actions">
                        <button type="button" class="row-actions-button" data-action-col="generar" data-col-id="${item.col_id}" title="Generar constancia" aria-label="Generar constancia para ${nombre}">
                            <i class="fa-solid fa-file-invoice" aria-hidden="true"></i>
                        </button>
                    </td>
                </tr>
            `;
        })
        .join('');
}

/*
|--------------------------------------------------------------------------
| Paginación numerada con elipsis (mismo motor que categorias.js)
|--------------------------------------------------------------------------
*/

function crearControlesPaginacion(totalPaginas, paginaActual) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisibles(paginasDisponibles, paginaActual);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }

        const activa = Number(pagina) === paginaActual;

        return `
            <button
                type="button"
                class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}"
                aria-label="Ir a la página ${pagina}"
                ${activa ? 'aria-current="page"' : ''}
            >${pagina}</button>
        `;
    }).join('');

    return `
        <button
            type="button"
            class="maintenance-pagination__button"
            data-pagination-page="${paginaActual - 1}"
            aria-label="Página anterior"
            title="Página anterior"
            ${paginaActual <= 1 ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>

        ${botones}

        <button
            type="button"
            class="maintenance-pagination__button"
            data-pagination-page="${paginaActual + 1}"
            aria-label="Página siguiente"
            title="Página siguiente"
            ${paginaActual >= paginasDisponibles ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function obtenerPaginasVisibles(totalPaginas, paginaActual) {
    if (totalPaginas <= 5) {
        return Array.from({ length: totalPaginas }, (_, indice) => indice + 1);
    }

    if (paginaActual <= 3) {
        return [1, 2, 3, '...', totalPaginas];
    }

    if (paginaActual >= totalPaginas - 2) {
        return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    }

    return [1, '...', paginaActual, '...', totalPaginas];
}

function mostrarEstadoCarga() {
    if (tablaColegiadosBody) {
        tablaColegiadosBody.innerHTML = `
            <tr>
                <td colspan="6" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando colegiados...</span>
                </td>
            </tr>
        `;
    }

    if (totalColegiados) {
        totalColegiados.textContent = 'Consultando registros...';
    }

    if (resumenColegiados) {
        resumenColegiados.textContent = 'Cargando registros...';
    }
}

function mostrarEstadoError(mensaje) {
    if (tablaColegiadosBody) {
        tablaColegiadosBody.innerHTML = `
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
| Catálogos del formulario (tipos de constancia)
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
            throw new Error(resultado.msg || 'No se pudieron cargar los tipos de constancia.');
        }

        tiposDisponibles = Array.isArray(resultado.data?.tipos) ? resultado.data.tipos : [];
        catalogosCargados = true;

        if (generarTipo) {
            generarTipo.innerHTML = tiposDisponibles.map((t) => `<option value="${t.tit_id}">${escaparHtml(t.tit_nombre)} (S/ ${escaparHtml(t.tit_monto)})</option>`).join('');
        }

        const formasPago = Array.isArray(resultado.data?.formas_pago) ? resultado.data.formas_pago : [];
        if (generarFormaPago) {
            generarFormaPago.innerHTML = '<option value="">Selecciona...</option>'
                + formasPago.map((f) => `<option value="${escaparHtml(f.fp_codigo)}">${escaparHtml(f.fp_nombre)}</option>`).join('');
        }
    } catch (error) {
        console.error('Error al cargar tipos de constancia:', error);
        mostrarMensajeFormulario('No se pudieron cargar los tipos de constancia. Intenta nuevamente.');
    }
}

/*
|--------------------------------------------------------------------------
| Modal generar constancia
|--------------------------------------------------------------------------
*/

async function abrirModalGenerar(colId) {
    const colegiado = listadoColegiados.find((item) => Number(item.col_id) === Number(colId));

    if (!colegiado || !modalGenerarConstancia) {
        return;
    }

    colegiadoActual = colegiado;
    elementoConFocoAntesDelModal = document.activeElement;
    bloqueoSinUsuario = !colegiado.tiene_usuario;

    await asegurarCatalogosCargados();

    formGenerarConstancia.reset();
    limpiarErroresFormulario();

    // El tipo por defecto es el Certificado de habilidad (el más pedido); si no
    // existiera en el catálogo, queda el primero de la lista.
    const tipoPorDefecto = tiposDisponibles.find((t) => String(t.tit_nombre).toLowerCase().includes('habilidad')) || tiposDisponibles[0];

    if (tipoPorDefecto) {
        generarTipo.value = String(tipoPorDefecto.tit_id);
    }

    generarColId.value = String(colegiado.col_id);
    subtituloModalGenerarConstancia.textContent = `${colegiado.nombre_colegiado} (${colegiado.num_colegiatura})`;

    // TEMPORAL (a pedido de Junior): el aviso se sigue mostrando, pero ya no
    // bloquea: el formulario y el botón quedan siempre habilitados. Para volver
    // a bloquear, deshabilitar generarTipo y btnGuardarGenerarConstancia dentro
    // de este `if`.
    if (bloqueoSinUsuario) {
        mostrarMensajeFormulario('Este colegiado no tiene una cuenta de acceso al portal -- no podría descargar la constancia. Créala primero desde Usuarios.');
    }

    generarTipo.disabled = false;
    btnGuardarGenerarConstancia.disabled = false;

    modalGenerarConstancia.hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => generarTipo?.focus(), 0);
}

function cerrarModal(forzarCierre = false) {
    if (btnGuardarGenerarConstancia?.disabled && !forzarCierre) {
        return;
    }

    if (!modalGenerarConstancia) {
        return;
    }

    modalGenerarConstancia.hidden = true;
    document.body.classList.remove('maintenance-modal-open');

    if (elementoConFocoAntesDelModal instanceof HTMLElement) {
        elementoConFocoAntesDelModal.focus();
    }
}

async function generarConstancia(evento) {
    evento.preventDefault();
    limpiarErroresFormulario();

    const payload = {
        col_id: Number(generarColId.value || 0),
        tit_id: Number(generarTipo.value || 0),
        observacion: generarObservacion.value.trim(),
        fp_codigo: generarFormaPago?.value || '',
        referencia: generarReferencia?.value.trim() || '',
    };

    if (payload.tit_id <= 0) {
        mostrarErrorCampo(generarTipo, errorGenerarTipo, 'Selecciona el tipo de constancia.');
        mostrarMensajeFormulario('Revisa los campos señalados.');
        return;
    }

    cambiarEstadoBotonGuardar(true);

    try {
        const respuesta = await fetch(`${API_URL}?action=generar`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) {
            if (resultado.errors?.tit_id) {
                mostrarErrorCampo(generarTipo, errorGenerarTipo, resultado.errors.tit_id);
            }

            if (resultado.errors?.fp_codigo) {
                mostrarErrorCampo(generarFormaPago, errorGenerarFormaPago, resultado.errors.fp_codigo);
            }

            if (resultado.errors?.col_id) {
                mostrarMensajeFormulario(resultado.errors.col_id);
                throw new Error(resultado.errors.col_id);
            }

            throw new Error(resultado.msg || 'No se pudo generar la constancia.');
        }

        constanciaGenerada = resultado.data?.tra_id
            ? { traId: Number(resultado.data.tra_id), colId: payload.col_id }
            : null;

        cerrarModal(true);
        mostrarConfirmacionExitosa(resultado.msg || 'La constancia fue generada y aprobada.');
    } catch (error) {
        console.error('Error al generar la constancia:', error);
        mostrarMensajeFormulario(error.message || 'No se pudo generar la constancia.');
    } finally {
        cambiarEstadoBotonGuardar(false);
    }
}

function mostrarConfirmacionExitosa(mensaje) {
    if (!modalConstanciaGenerada) {
        return;
    }

    if (mensajeConstanciaGenerada) {
        mensajeConstanciaGenerada.textContent = mensaje;
    }

    if (mensajeDescargaConstancia) {
        mensajeDescargaConstancia.textContent = '';
        mensajeDescargaConstancia.hidden = true;
    }

    if (btnDescargarConstancia) {
        btnDescargarConstancia.disabled = !constanciaGenerada;
    }

    modalConstanciaGenerada.hidden = false;
    document.body.classList.add('maintenance-modal-open');
}

/*
|--------------------------------------------------------------------------
| Descargar la constancia recién generada
|--------------------------------------------------------------------------
| Se pide con fetch (misma sesión) para poder mostrar un error dentro del
| modal en vez de navegar a una página de texto si algo falla.
*/

async function descargarConstanciaGenerada() {
    if (!constanciaGenerada || !btnDescargarConstancia) {
        return;
    }

    const { traId, colId } = constanciaGenerada;

    btnDescargarConstancia.disabled = true;

    if (textoBtnDescargarConstancia) {
        textoBtnDescargarConstancia.textContent = 'Descargando...';
    }

    if (mensajeDescargaConstancia) {
        mensajeDescargaConstancia.hidden = true;
    }

    try {
        const respuesta = await fetch(
            `${window.basePath}/api/colegiatura/colegiatura/constancias/generar_constancias/descargar?tra_id=${traId}&col_id=${colId}`,
            { credentials: 'same-origin' }
        );

        const tipo = respuesta.headers.get('Content-Type') || '';
        const esPdf = tipo.includes('pdf') || tipo.includes('octet-stream') || tipo.includes('x-download');

        if (!respuesta.ok || !esPdf) {
            let texto = 'No se pudo descargar la constancia.';

            try {
                const cuerpo = (await respuesta.text()).trim();
                const json = cuerpo.startsWith('{') ? JSON.parse(cuerpo) : null;
                texto = (json && (json.msg || json.message)) || cuerpo.slice(0, 200) || texto;
            } catch (error) {
                // se queda el mensaje genérico
            }

            throw new Error(texto);
        }

        const disposicion = respuesta.headers.get('Content-Disposition') || '';
        const coincidencia = /filename\*?=(?:UTF-8'')?"?([^";]+)"?/i.exec(disposicion);
        const nombreArchivo = coincidencia ? decodeURIComponent(coincidencia[1]) : `Constancia_${traId}.pdf`;

        const url = URL.createObjectURL(await respuesta.blob());
        const enlace = document.createElement('a');

        enlace.href = url;
        enlace.download = nombreArchivo;
        document.body.appendChild(enlace);
        enlace.click();
        document.body.removeChild(enlace);
        window.setTimeout(() => URL.revokeObjectURL(url), 1000);
    } catch (error) {
        console.error('Error al descargar la constancia:', error);

        if (mensajeDescargaConstancia) {
            mensajeDescargaConstancia.textContent = error.message || 'No se pudo descargar la constancia.';
            mensajeDescargaConstancia.hidden = false;
        }
    } finally {
        btnDescargarConstancia.disabled = false;

        if (textoBtnDescargarConstancia) {
            textoBtnDescargarConstancia.textContent = 'Descargar';
        }
    }
}

function mostrarErrorCampo(input, contenedorError, mensaje) {
    input?.classList.add('is-invalid');

    if (contenedorError) {
        contenedorError.textContent = mensaje;
    }
}

function limpiarErroresFormulario() {
    generarTipo?.classList.remove('is-invalid');
    generarFormaPago?.classList.remove('is-invalid');
    if (errorGenerarFormaPago) errorGenerarFormaPago.textContent = '';

    if (errorGenerarTipo) {
        errorGenerarTipo.textContent = '';
    }

    if (mensajeFormularioGenerarConstancia) {
        mensajeFormularioGenerarConstancia.textContent = '';
        mensajeFormularioGenerarConstancia.hidden = true;
    }
}

function mostrarMensajeFormulario(mensaje) {
    if (!mensajeFormularioGenerarConstancia) {
        return;
    }

    mensajeFormularioGenerarConstancia.textContent = mensaje;
    mensajeFormularioGenerarConstancia.hidden = false;
}

function cambiarEstadoBotonGuardar(guardando) {
    if (!btnGuardarGenerarConstancia) {
        return;
    }

    btnGuardarGenerarConstancia.disabled = guardando;

    if (textoBtnGuardarGenerarConstancia) {
        textoBtnGuardarGenerarConstancia.textContent = guardando ? 'Generando...' : 'Generar constancia';
    }
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/
})();
