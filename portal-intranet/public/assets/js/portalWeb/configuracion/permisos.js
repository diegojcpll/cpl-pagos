'use strict';

(function () {
/*
|--------------------------------------------------------------------------
| Asignar permisos
|--------------------------------------------------------------------------
| Matriz cargo x módulo x acción. Endpoints (router del portal-intranet) bajo
| /portal-intranet/permisos: GET cargos, catalogo, asignados · POST guardar.
| El servidor es quien valida qué permisos existen; aquí solo se marca y se
| envía la selección.
|
| Reglas de la matriz (heredadas de la versión anterior):
|   - no se puede activar una acción sin "Ver" en ese módulo;
|   - quitar "Ver" quita también las demás acciones de ese módulo.
*/

const PERMISOS_BASE = (window.permisosRutas && window.permisosRutas.base) || '';
const PUEDE_EDITAR = Boolean(window.permisosPuedeEditar);

const ACCIONES_PRINCIPALES = [
    {key: 'view', label: 'Ver'},
    {key: 'create', label: 'Crear'},
    {key: 'edit', label: 'Editar'},
    {key: 'delete', label: 'Eliminar'}
];

const CLAVES_PRINCIPALES = ACCIONES_PRINCIPALES.map((a) => a.key);

const AREAS = {
    administracion: 'Administración',
    colegiatura: 'Colegiatura',
    eventos: 'Eventos',
    pagos: 'Pagos'
};

let cargos = [];
let catalogo = [];
let cargoActualId = null;
let cargoPendienteId = null;
let cargandoCargo = false;
const estado = {};          // estado[cargoId][modulo][accion] = bool
const guardado = {};        // copia del último estado guardado por cargo
const plegados = new Set(); // módulos contraídos
// Qué puede conceder/modificar quien usa la pantalla (lo decide y hace cumplir el
// servidor; aquí solo se refleja para no ofrecer lo que sería rechazado).
let contexto = {acceso_total: true, cargos_bloqueados: [], permisos: {}};
let filtro = '';
let popoverAbierto = null;
let temporizadorAviso = null;
let elementoConFocoAntesDelModal = null;

const $ = (id) => document.getElementById(id);

/*
|--------------------------------------------------------------------------
| Servidor
|--------------------------------------------------------------------------
*/

async function leer(respuesta) {
    try {
        return await respuesta.json();
    } catch (error) {
        throw new Error('La respuesta del servidor no es válida.');
    }
}

async function pedir(accion, parametros) {
    const consulta = parametros ? `?${new URLSearchParams(parametros).toString()}` : '';
    const respuesta = await fetch(`${PERMISOS_BASE}/${accion}${consulta}`, {
        headers: {Accept: 'application/json'},
        credentials: 'same-origin'
    });
    const resultado = await leer(respuesta);

    if (!resultado.ok) {
        throw new Error(resultado.msg || 'No se pudo completar la operación.');
    }

    return resultado;
}

async function enviar(accion, cuerpo) {
    const respuesta = await fetch(`${PERMISOS_BASE}/${accion}`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {Accept: 'application/json', 'Content-Type': 'application/json'},
        body: JSON.stringify(cuerpo)
    });
    const resultado = await leer(respuesta);

    if (!resultado.ok) {
        throw new Error(resultado.msg || 'No se pudo completar la operación.');
    }

    return resultado;
}

/*
|--------------------------------------------------------------------------
| Utilidades
|--------------------------------------------------------------------------
*/

function cargoEditable() {
    return PUEDE_EDITAR && !contexto.cargos_bloqueados.map(Number).includes(Number(cargoActualId));
}

function puedeConceder(modulo, accion) {
    return contexto.acceso_total || (contexto.permisos[modulo] || []).includes(accion);
}

// Un permiso que el usuario no posee no se puede añadir; si el cargo ya lo tenía sí se puede quitar.
function checkBloqueado(modulo, accion) {
    if (!cargoEditable()) return true;

    return !puedeConceder(modulo, accion) && !estado[cargoActualId]?.[modulo]?.[accion];
}

function normalizar(valor) {
    return String(valor ?? '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '');
}

function titulo(texto) {
    const t = String(texto ?? '');

    return t.charAt(0).toUpperCase() + t.slice(1);
}

function clonar(valor) {
    return JSON.parse(JSON.stringify(valor));
}

function avisar(texto, tipo = 'exito') {
    const aviso = $('avisoPermisos');

    window.clearTimeout(temporizadorAviso);
    aviso.textContent = texto;
    aviso.classList.toggle('permisos-aviso--exito', tipo === 'exito');
    aviso.classList.toggle('permisos-aviso--aviso', tipo === 'aviso');
    aviso.hidden = false;

    temporizadorAviso = window.setTimeout(() => {
        aviso.hidden = true;
    }, 6000);
}

/** Nodos con acciones (módulo raíz o página) del catálogo. */
function recorrerNodos(alVisitar) {
    catalogo.forEach((modulo) => {
        alVisitar(modulo);
        modulo.groups.forEach((grupo) => grupo.items.forEach(alVisitar));
    });
}

function estadoVacio() {
    const vacio = {};

    recorrerNodos((nodo) => {
        if (nodo.actions.length) {
            vacio[nodo.key] = Object.fromEntries(nodo.actions.map((a) => [a.key, false]));
        }
    });

    return vacio;
}

function hayCambios() {
    return cargoActualId !== null
        && JSON.stringify(estado[cargoActualId]) !== JSON.stringify(guardado[cargoActualId]);
}

function sincronizarCambios() {
    const cambios = hayCambios();

    $('badgeCambiosPermisos').hidden = !cambios;

    ['btnGuardarPermisos', 'btnGuardarPermisosPie', 'btnCancelarPermisos'].forEach((id) => {
        const boton = $(id);
        if (boton) boton.disabled = !cambios;
    });

    ['btnActivarTodoPermisos', 'btnDesactivarTodoPermisos'].forEach((id) => {
        const boton = $(id);
        if (boton) boton.disabled = !cargoEditable();
    });
}

/*
|--------------------------------------------------------------------------
| Cargos (lista lateral)
|--------------------------------------------------------------------------
*/

function esqueletoCargos() {
    $('listaCargosPermisos').innerHTML = Array.from({length: 7}).map((_, i) => `
        <div class="permisos-esqueleto-cargo"><span class="permisos-esqueleto permisos-esqueleto--punto"></span>
        <span class="permisos-esqueleto" style="width:${55 + ((i * 13) % 35)}%"></span></div>`).join('');
}

function pintarCargos() {
    $('totalCargosPermisos').textContent = cargos.length === 1 ? '1 cargo' : `${cargos.length} cargos`;

    $('listaCargosPermisos').innerHTML = cargos.map((c) => {
        const activo = String(c.cargo_id) === String(cargoActualId);
        const nombre = escaparHtml(c.cargo_nombre);

        return `
            <button type="button" class="permisos-cargo${activo ? ' is-active' : ''}" data-cargo="${Number(c.cargo_id)}"
                    title="${nombre}" ${activo ? 'aria-current="true"' : ''}>
                <span class="permisos-cargo__punto" aria-hidden="true"></span>
                <span class="permisos-cargo__nombre">${nombre}</span>
            </button>`;
    }).join('');
}

/*
|--------------------------------------------------------------------------
| Matriz
|--------------------------------------------------------------------------
*/

function esqueletoMatriz() {
    $('encabezadoMatrizPermisos').innerHTML = `
        <th scope="col">Módulo / Sección</th>
        ${ACCIONES_PRINCIPALES.map(() => '<th scope="col"></th>').join('')}
        <th scope="col"></th>`;

    $('cuerpoMatrizPermisos').innerHTML = Array.from({length: 8}).map((_, i) => `
        <tr>
            <td><div class="permisos-esqueleto-fila">
                <span class="permisos-esqueleto permisos-esqueleto--icono"></span>
                <span class="permisos-esqueleto" style="width:${110 + ((i * 29) % 90)}px"></span></div></td>
            ${ACCIONES_PRINCIPALES.map(() => '<td><span class="permisos-esqueleto permisos-esqueleto--check"></span></td>').join('')}
            <td></td>
        </tr>`).join('');
}

function celdaAccion(clave, accion, admite) {
    if (!admite) return '<td class="permisos-celda"></td>';

    const valor = Boolean(estado[cargoActualId]?.[clave]?.[accion]);

    return `<td class="permisos-celda">
        <input type="checkbox" class="permisos-check" data-mod="${escaparHtml(clave)}" data-perm="${accion}"
               aria-label="${escaparHtml(accion)}" ${valor ? 'checked' : ''} ${checkBloqueado(clave, accion) ? 'disabled' : ''}>
    </td>`;
}

function celdaMas(nodo) {
    const extras = nodo.actions.filter((a) => !CLAVES_PRINCIPALES.includes(a.key));

    if (!extras.length) return '<td class="permisos-celda"></td>';

    const activas = extras.filter((a) => estado[cargoActualId]?.[nodo.key]?.[a.key]).length;

    return `<td class="permisos-celda">
        <button type="button" class="row-actions-button permisos-mas-btn${activas ? ' tiene-activas' : ''}" data-mas="${escaparHtml(nodo.key)}"
                title="Más permisos${activas ? ` (${activas} activos)` : ''}" aria-label="Más permisos de ${escaparHtml(nodo.label)}"
                ${cargoEditable() ? '' : 'disabled'}>
            <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
        </button>
    </td>`;
}

function iconoNodo(nodo, area) {
    const icono = nodo.icon || 'fa-solid fa-cube';

    return `<span class="permisos-icono permisos-area--${escaparHtml(area || 'administracion')}"><i class="${escaparHtml(icono)}" aria-hidden="true"></i></span>`;
}

function filaNodo(nodo, area, clase, mostrarArea) {
    const etiquetaArea = mostrarArea && AREAS[area]
        ? `<small class="permisos-area-etiqueta">${escaparHtml(AREAS[area])}</small>`
        : '';

    return `
        <tr class="${clase}" data-nodo="${escaparHtml(nodo.key)}">
            <td>
                <div class="permisos-nombre">
                    ${iconoNodo(nodo, area)}
                    <span class="permisos-nombre__texto">${escaparHtml(titulo(nodo.label))}${etiquetaArea}</span>
                </div>
            </td>
            ${ACCIONES_PRINCIPALES.map((a) => celdaAccion(nodo.key, a.key, nodo.actions.some((x) => x.key === a.key))).join('')}
            ${celdaMas(nodo)}
        </tr>`;
}

function contarActivos() {
    let activos = 0;
    let total = 0;

    Object.values(estado[cargoActualId] || {}).forEach((acciones) => {
        Object.values(acciones).forEach((v) => {
            total += 1;
            if (v) activos += 1;
        });
    });

    return {activos, total};
}

function pintarMatriz() {
    const cargo = cargos.find((c) => String(c.cargo_id) === String(cargoActualId));

    $('tituloMatrizPermisos').textContent = cargo ? `Permisos de ${cargo.cargo_nombre}` : 'Permisos';

    const {activos, total} = contarActivos();
    $('descripcionMatrizPermisos').textContent = cargo
        ? `${activos} de ${total} permisos activos.`
        : 'Selecciona un cargo para ver sus permisos.';

    $('encabezadoMatrizPermisos').innerHTML = `
        <th scope="col" class="permisos-columna-modulo">Módulo / Sección</th>
        ${ACCIONES_PRINCIPALES.map((a) => `<th scope="col">${a.label}</th>`).join('')}
        <th scope="col">Más permisos</th>`;

    const buscado = normalizar(filtro.trim());
    const coincide = (texto) => buscado === '' || normalizar(texto).includes(buscado);
    let filas = '';
    let visibles = 0;

    catalogo.forEach((modulo) => {
        const tieneGrupos = modulo.groups.some((g) => g.items.length > 0);
        const area = modulo.area;

        if (!tieneGrupos) {
            // Módulo sin páginas debajo (los "Dashboard"): una sola fila.
            if (coincide(modulo.label) || coincide(AREAS[area] || '')) {
                filas += filaNodo(modulo, area, 'permisos-fila permisos-fila--raiz', true);
                visibles += 1;
            }
            return;
        }

        const moduloCoincide = coincide(modulo.label);
        let cuerpo = '';
        let cantidad = 0;

        modulo.groups.forEach((grupo) => {
            const grupoCoincide = moduloCoincide || coincide(grupo.label);
            const paginas = grupo.items.filter((p) => grupoCoincide || coincide(p.label));

            if (!paginas.length) return;

            if (grupo.label) {
                cuerpo += `<tr class="permisos-grupo"><td colspan="${ACCIONES_PRINCIPALES.length + 2}">${escaparHtml(titulo(grupo.label))}</td></tr>`;
            }

            paginas.forEach((pagina) => {
                cuerpo += filaNodo(pagina, area, 'permisos-fila permisos-fila--pagina', false);
                cantidad += 1;
            });
        });

        if (cantidad === 0) return;

        visibles += cantidad;

        // Con una búsqueda activa todo se muestra abierto.
        const abierto = buscado !== '' || !plegados.has(modulo.key);

        filas += `
            <tr class="permisos-modulo" data-modulo="${escaparHtml(modulo.key)}" tabindex="0" role="button" aria-expanded="${abierto}">
                <td colspan="${ACCIONES_PRINCIPALES.length + 2}">
                    <div class="permisos-nombre">
                        ${iconoNodo(modulo, area)}
                        <span class="permisos-nombre__texto">${escaparHtml(titulo(modulo.label))}
                            <small class="permisos-area-etiqueta">${cantidad} ${cantidad === 1 ? 'sección' : 'secciones'}</small>
                        </span>
                        <i class="fa-solid fa-chevron-right permisos-chevron${abierto ? ' is-open' : ''}" aria-hidden="true"></i>
                    </div>
                </td>
            </tr>${abierto ? cuerpo : ''}`;
    });

    if (visibles === 0) {
        filas = `<tr><td colspan="${ACCIONES_PRINCIPALES.length + 2}" class="maintenance-table-empty">
            <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
            <span>No se encontraron módulos para "${escaparHtml(filtro.trim())}".</span></td></tr>`;
    }

    $('cuerpoMatrizPermisos').innerHTML = filas;
    sincronizarCambios();
}

/*
|--------------------------------------------------------------------------
| Carga de datos
|--------------------------------------------------------------------------
*/

async function cargarPermisosDelCargo(cargoId) {
    cargandoCargo = true;
    esqueletoMatriz();

    try {
        const resultado = await pedir('asignados', {cargo_id: cargoId});
        const nuevo = estadoVacio();

        (resultado.data || []).forEach((p) => {
            if (nuevo[p.mod_key] && typeof nuevo[p.mod_key][p.perm_key] !== 'undefined') {
                nuevo[p.mod_key][p.perm_key] = true;
            }
        });

        estado[cargoId] = nuevo;
        guardado[cargoId] = clonar(nuevo);
    } catch (error) {
        avisar(error.message, 'error');
        estado[cargoId] = estadoVacio();
        guardado[cargoId] = clonar(estado[cargoId]);
    } finally {
        cargandoCargo = false;
    }

    pintarMatriz();

    if (PUEDE_EDITAR && !cargoEditable()) {
        avisar('Este cargo es el tuyo o tiene acceso total: solo puedes consultarlo. Los cambios los hace otro administrador.', 'aviso');
    }
}

function activarCargo(cargoId) {
    cargoActualId = cargoId;
    cerrarPopover();
    pintarCargos();
    cargarPermisosDelCargo(cargoId);
}

function seleccionarCargo(cargoId) {
    if (String(cargoId) === String(cargoActualId) || cargandoCargo) return;

    if (hayCambios()) {
        cargoPendienteId = cargoId;
        abrirModalDescartar();
        return;
    }

    activarCargo(cargoId);
}

/*
|--------------------------------------------------------------------------
| Acciones sobre la matriz
|--------------------------------------------------------------------------
*/

function cambiarPermiso(modulo, accion, valor) {
    const modulos = estado[cargoActualId];

    if (!modulos || !modulos[modulo]) return;

    if (valor && accion !== 'view' && !modulos[modulo].view) {
        avisar('Debe habilitar primero el permiso "Ver" para este módulo.', 'aviso');
        pintarMatriz();
        refrescarPopover();
        return;
    }

    modulos[modulo][accion] = valor;

    if (accion === 'view' && !valor) {
        Object.keys(modulos[modulo]).forEach((p) => {
            if (p !== 'view') modulos[modulo][p] = false;
        });
    }

    pintarMatriz();
    refrescarPopover();
}

function activarTodo(valor) {
    const modulos = estado[cargoActualId];

    if (!modulos || !cargoEditable()) return;

    Object.keys(modulos).forEach((k) => {
        Object.keys(modulos[k]).forEach((p) => {
            if (!valor || puedeConceder(k, p)) modulos[k][p] = valor;
        });
    });

    pintarMatriz();
}

function cancelarCambios() {
    if (cargoActualId === null) return;

    estado[cargoActualId] = clonar(guardado[cargoActualId]);
    pintarMatriz();
}

async function guardarPermisos() {
    const cargo = cargos.find((c) => String(c.cargo_id) === String(cargoActualId));

    if (!cargo || !cargoEditable() || !hayCambios()) return;

    const permisos = [];

    Object.entries(estado[cargoActualId]).forEach(([modulo, acciones]) => {
        Object.entries(acciones).forEach(([accion, permitido]) => {
            if (permitido) permisos.push({mod_key: modulo, perm_key: accion});
        });
    });

    ['btnGuardarPermisos', 'btnGuardarPermisosPie', 'btnCancelarPermisos'].forEach((id) => {
        const boton = $(id);
        if (boton) boton.disabled = true;
    });

    try {
        await enviar('guardar', {cargo_id: cargoActualId, permisos});

        guardado[cargoActualId] = clonar(estado[cargoActualId]);
        avisar(`Permisos guardados para "${cargo.cargo_nombre}". Los usuarios con este cargo los recibirán en su próxima acción, sin cerrar sesión.`);
    } catch (error) {
        avisar(error.message, 'error');
    }

    sincronizarCambios();
}

/*
|--------------------------------------------------------------------------
| "Más permisos" (ventana flotante fuera de la tabla, no se recorta)
|--------------------------------------------------------------------------
*/

function buscarNodo(clave) {
    let encontrado = null;

    recorrerNodos((n) => {
        if (n.key === clave) encontrado = n;
    });

    return encontrado;
}

function cerrarPopover() {
    document.getElementById('popoverMasPermisos')?.remove();
    popoverAbierto = null;
}

function refrescarPopover() {
    if (popoverAbierto) {
        const boton = document.querySelector(`[data-mas="${CSS.escape(popoverAbierto)}"]`);

        if (boton) {
            abrirPopover(popoverAbierto, boton);
        } else {
            cerrarPopover();
        }
    }
}

function abrirPopover(clave, boton) {
    const nodo = buscarNodo(clave);

    if (!nodo) return;

    document.getElementById('popoverMasPermisos')?.remove();
    popoverAbierto = clave;

    const extras = nodo.actions.filter((a) => !CLAVES_PRINCIPALES.includes(a.key));
    const ventana = document.createElement('div');

    ventana.id = 'popoverMasPermisos';
    ventana.className = 'permisos-popover';
    ventana.setAttribute('role', 'dialog');
    ventana.setAttribute('aria-label', `Más permisos de ${nodo.label}`);
    ventana.innerHTML = `
        <p class="permisos-popover__titulo">${escaparHtml(titulo(nodo.label))}</p>
        ${extras.map((a) => `
            <label class="permisos-popover__opcion">
                <span>${escaparHtml(a.label)}</span>
                <input type="checkbox" class="permisos-check" data-mod="${escaparHtml(clave)}" data-perm="${escaparHtml(a.key)}"
                       ${estado[cargoActualId]?.[clave]?.[a.key] ? 'checked' : ''} ${checkBloqueado(clave, a.key) ? 'disabled' : ''}>
            </label>`).join('')}`;

    document.body.appendChild(ventana);

    const rectBoton = boton.getBoundingClientRect();
    const alto = ventana.offsetHeight;
    const abajo = window.innerHeight - rectBoton.bottom;
    const arriba = abajo < alto + 12 && rectBoton.top > alto + 12;

    ventana.style.top = `${arriba ? rectBoton.top - alto - 6 : rectBoton.bottom + 6}px`;
    ventana.style.left = `${Math.max(8, rectBoton.right - ventana.offsetWidth)}px`;
}

/*
|--------------------------------------------------------------------------
| Modal: descartar cambios
|--------------------------------------------------------------------------
*/

function abrirModalDescartar() {
    elementoConFocoAntesDelModal = document.activeElement;
    $('modalDescartarPermisos').hidden = false;
    document.body.classList.add('maintenance-modal-open');
    window.setTimeout(() => $('btnConfirmarDescartarPermisos').focus(), 0);
}

function cerrarModalDescartar() {
    $('modalDescartarPermisos').hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    cargoPendienteId = null;

    if (elementoConFocoAntesDelModal instanceof HTMLElement) {
        elementoConFocoAntesDelModal.focus();
    }
}

function confirmarDescartar() {
    const destino = cargoPendienteId;

    cerrarModalDescartar();

    if (destino !== null) activarCargo(destino);
}

/*
|--------------------------------------------------------------------------
| eventos
|--------------------------------------------------------------------------
*/

function alternarModulo(clave) {
    if (plegados.has(clave)) plegados.delete(clave);
    else plegados.add(clave);

    pintarMatriz();
}

function configurarEventos() {
    $('listaCargosPermisos').addEventListener('click', (e) => {
        const boton = e.target.closest('[data-cargo]');

        if (boton) seleccionarCargo(Number(boton.dataset.cargo));
    });

    const cuerpo = $('cuerpoMatrizPermisos');

    cuerpo.addEventListener('change', (e) => {
        if (e.target.classList.contains('permisos-check')) {
            cambiarPermiso(e.target.dataset.mod, e.target.dataset.perm, e.target.checked);
        }
    });

    cuerpo.addEventListener('click', (e) => {
        const mas = e.target.closest('[data-mas]');

        if (mas) {
            e.stopPropagation();

            if (popoverAbierto === mas.dataset.mas) cerrarPopover();
            else abrirPopover(mas.dataset.mas, mas);
            return;
        }

        const modulo = e.target.closest('tr[data-modulo]');

        if (modulo && !e.target.closest('input')) alternarModulo(modulo.dataset.modulo);
    });

    cuerpo.addEventListener('keydown', (e) => {
        const modulo = e.target.closest('tr[data-modulo]');

        if (modulo && (e.key === 'Enter' || e.key === ' ')) {
            e.preventDefault();
            alternarModulo(modulo.dataset.modulo);
        }
    });

    document.addEventListener('change', (e) => {
        if (e.target.closest('#popoverMasPermisos') && e.target.classList.contains('permisos-check')) {
            cambiarPermiso(e.target.dataset.mod, e.target.dataset.perm, e.target.checked);
        }
    });

    document.addEventListener('click', (e) => {
        if (popoverAbierto && !e.target.closest('#popoverMasPermisos') && !e.target.closest('[data-mas]')) {
            cerrarPopover();
        }
    });

    window.addEventListener('resize', cerrarPopover);
    window.addEventListener('scroll', cerrarPopover, true);

    $('buscarModuloPermiso').addEventListener('input', (e) => {
        filtro = e.target.value;
        cerrarPopover();
        if (cargoActualId !== null && estado[cargoActualId]) pintarMatriz();
    });

    $('btnLimpiarBusquedaPermiso').addEventListener('click', () => {
        $('buscarModuloPermiso').value = '';
        filtro = '';
        if (cargoActualId !== null && estado[cargoActualId]) pintarMatriz();
    });

    $('btnActivarTodoPermisos')?.addEventListener('click', () => activarTodo(true));
    $('btnDesactivarTodoPermisos')?.addEventListener('click', () => activarTodo(false));
    $('btnCancelarPermisos')?.addEventListener('click', cancelarCambios);
    $('btnGuardarPermisos')?.addEventListener('click', guardarPermisos);
    $('btnGuardarPermisosPie')?.addEventListener('click', guardarPermisos);

    const modal = $('modalDescartarPermisos');

    $('btnConfirmarDescartarPermisos').addEventListener('click', confirmarDescartar);
    $('btnCancelarDescartarPermisos').addEventListener('click', cerrarModalDescartar);
    $('btnCerrarModalDescartarPermisos').addEventListener('click', cerrarModalDescartar);
    modal.addEventListener('click', (e) => {
        if (e.target.closest('[data-close-modal="descartar-permisos"]')) cerrarModalDescartar();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;

        cerrarPopover();
        if (!modal.hidden) cerrarModalDescartar();
    });

    // Aviso del navegador si se intenta salir con cambios sin guardar.
    window.addEventListener('beforeunload', (e) => {
        if (hayCambios()) {
            e.preventDefault();
            e.returnValue = '';
        }
    });
}

async function iniciar() {
    configurarEventos();
    esqueletoCargos();
    esqueletoMatriz();

    try {
        const [resCargos, resCatalogo, resContexto] = await Promise.all([pedir('cargos'), pedir('catalogo'), pedir('contexto')]);

        cargos = resCargos.data || [];
        catalogo = resCatalogo.data || [];
        contexto = resContexto.data || contexto;
    } catch (error) {
        $('listaCargosPermisos').innerHTML = '';
        $('cuerpoMatrizPermisos').innerHTML = `<tr><td colspan="6" class="maintenance-table-empty">
            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i><span>${escaparHtml(error.message)}</span></td></tr>`;
        return;
    }

    if (cargos.length === 0) {
        $('totalCargosPermisos').textContent = 'No hay cargos registrados';
        $('cuerpoMatrizPermisos').innerHTML = '';
        return;
    }

    activarCargo(Number(cargos[0].cargo_id));
}

iniciar();
})();
