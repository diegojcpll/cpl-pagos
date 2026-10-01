(function () {
'use strict';
// Escapa texto de la BD antes de meterlo en innerHTML (evita XSS almacenado).
const escH = (valor) => String(valor ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
// --- VARIABLES DE PAGINACIÓN DE USUARIOS ---
// Mismo motor de paginación (con números de página y selector "por
// página") que categorias.js -- reemplaza al anterior, que solo tenía
// anterior/siguiente sin indicar cuántas páginas había ni permitir
// saltar directamente a una.
let usuariosData = [];
let currentUsuariosPage = 1;
let registrosPorPaginaUsuarios = 5;

document.addEventListener('click', controlarClickPaginacionUsuarios);

function controlarClickPaginacionUsuarios(evento) {
    const boton = evento.target.closest('[data-pagination-page]');
    if (!boton || boton.disabled) return;
    cambiarPaginaUsuarios(Number(boton.dataset.paginationPage));
}

function obtenerTotalPaginasUsuarios() {
    if (registrosPorPaginaUsuarios === 'todos') return 1;
    const limite = Number(registrosPorPaginaUsuarios);
    if (limite <= 0) return 1;
    return Math.max(1, Math.ceil(usuariosData.length / limite));
}

function cambiarPaginaUsuarios(pagina) {
    const totalPaginas = obtenerTotalPaginasUsuarios();
    if (pagina < 1 || pagina > totalPaginas || pagina === currentUsuariosPage) return;
    currentUsuariosPage = pagina;
    renderUsuariosTabla();
    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function controlarCambioRegistrosPorPaginaUsuarios(evento) {
    const selectSuperior = document.getElementById('registrosPorPaginaUsuarios');
    const selectInferior = document.getElementById('registrosPorPaginaUsuariosInferior');
    const valor = String(evento?.target?.value ?? selectSuperior?.value ?? 5);

    registrosPorPaginaUsuarios = valor === 'todos' ? 'todos' : Number(valor);

    if (selectSuperior) selectSuperior.value = valor;
    if (selectInferior) selectInferior.value = valor;

    currentUsuariosPage = 1;
    renderUsuariosTabla();
}

function renderizarPaginacionUsuarios(totalPaginas) {
    const contenedorSuperior = document.getElementById('paginacionUsuariosSuperior');
    const contenedorInferior = document.getElementById('paginacionUsuariosInferior');
    const html = crearControlesPaginacionUsuarios(totalPaginas);

    [contenedorSuperior, contenedorInferior].forEach((contenedor) => {
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function crearControlesPaginacionUsuarios(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = obtenerPaginasVisiblesUsuarios(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return '<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>';
        }
        const activa = Number(pagina) === currentUsuariosPage;
        return `
            <button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}
            >${pagina}</button>
        `;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${currentUsuariosPage - 1}"
            aria-label="Página anterior" title="Página anterior" ${currentUsuariosPage <= 1 ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>

        ${botones}

        <button type="button" class="maintenance-pagination__button" data-pagination-page="${currentUsuariosPage + 1}"
            aria-label="Página siguiente" title="Página siguiente" ${currentUsuariosPage >= paginasDisponibles ? 'disabled' : ''}
        ><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    `;
}

function obtenerPaginasVisiblesUsuarios(totalPaginas) {
    if (totalPaginas <= 5) return Array.from({ length: totalPaginas }, (_, i) => i + 1);
    if (currentUsuariosPage <= 3) return [1, 2, 3, '...', totalPaginas];
    if (currentUsuariosPage >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    return [1, '...', currentUsuariosPage, '...', totalPaginas];
}


// ─── LÓGICA DE NOTIFICACIONES TOAST ───
function getToastContainer() {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        document.body.appendChild(container);
    }
    return container;
}

function showCustomToast(type, title, message) {
    const container = getToastContainer();
    const toast = document.createElement('div');
    toast.className = `toast-custom toast-${type}`;

    let iconHtml = '';
    if (type === 'success') {
        iconHtml = `<svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 5.09 19.5 4.5 21 8.8 18.5 12 21 15.2 19.5 19.5 15.09 18.91 12 22 8.91 18.91 4.5 19.5 3 15.2 5.5 12 3 8.8 4.5 4.5 8.91 5.09"></polygon><polyline points="9 12 11 14 15 10"></polyline></svg>`;
    } else if (type === 'warning') {
        iconHtml = `<svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="#ea580c" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>`;
    } else {
        iconHtml = `<svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="#ff3b3f" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>`;
    }

    toast.innerHTML = `
        <div style="flex-shrink:0;">${iconHtml}</div>
        <div class="toast-content">
            <span class="toast-title">${title}</span>
            <span class="toast-message">${message}</span>
        </div>
    `;

    container.appendChild(toast);

    setTimeout(() => {
        toast.classList.add('hiding');

        toast.addEventListener('animationend', () => toast.remove());
    }, 3500);
}

function showConfirmAction(message, onConfirmCallback) {
    const overlay = document.createElement('div');
    overlay.id = 'confirm-overlay';

    const box = document.createElement('div');
    box.className = 'toast-confirm-centered';

    box.innerHTML = `
        <div style="display:flex; align-items:center; gap: 20px; width: 100%;">
            <div style="flex-shrink:0;">
                <i class="fa-solid fa-triangle-exclamation" style="font-size: 56px; color: #ff3b3f;"></i>
            </div>
            <div class="toast-confirm-content">
                <span class="toast-confirm-title">¡Cuidado!</span>
                <span class="toast-confirm-msg">${message}</span>
                <div class="toast-confirm-buttons">
                    <button class="btn-toast-cancel" id="btn-cancel-toast"><i class="fa-solid fa-xmark"></i> Cancelar</button>
                    <button class="btn-toast-confirm" id="btn-confirm-toast"><i class="fa-regular fa-trash-can"></i> Eliminar</button>
                </div>
            </div>
        </div>`;

    overlay.appendChild(box);
    document.body.appendChild(overlay);

    const closeOverlay = () => {
        overlay.classList.add('hiding');
        overlay.addEventListener('animationend', () => overlay.remove());
    };

    box.querySelector('#btn-cancel-toast').onclick = closeOverlay;

    box.querySelector('#btn-confirm-toast').onclick = () => {
        closeOverlay();
        if (onConfirmCallback) onConfirmCallback();
    };
}

// =====================================================================
// LÓGICA DE MENÚS (3 PUNTOS Y DROPDOWNS)
// =====================================================================
// (La animación de los <select> de filtro -- antes .select-animado --
// ahora la maneja el widget compartido data-cs-select/custom-select.js,
// igual que el resto del panel.)

// Cierra absolutamente todos los menús desplegables
function cerrarMenus() {
    document.querySelectorAll('.row-actions-menu.is-open, .menu-select').forEach(menu => {
        menu.classList.remove('is-open');
        menu.setAttribute('aria-hidden', 'true');
    });

    document.querySelectorAll('.row-actions-button[aria-expanded="true"]').forEach(boton => {
        boton.setAttribute('aria-expanded', 'false');
    });
}

// Abrir/Cerrar menú de 3 puntos (.row-actions-menu)
// Expuesta como global: se llama desde el onclick="..." que renderUsuarios()
// genera dinámicamente en cada fila.
window.toggleMenuTresPuntos = function toggleMenuTresPuntos(event) {

    event.stopPropagation();

    const botonClickeado = event.currentTarget;
    const menuCorrespondiente = botonClickeado.nextElementSibling;
    const estabaAbierto = menuCorrespondiente.classList.contains('is-open');

    cerrarMenus();

    if (estabaAbierto) {
        return;
    }

    menuCorrespondiente.classList.add('is-open');
    menuCorrespondiente.setAttribute('aria-hidden', 'false');
    botonClickeado.setAttribute('aria-expanded', 'true');

    posicionarMenuDinamicamente(botonClickeado, menuCorrespondiente);
}

function posicionarMenuDinamicamente(boton, menu) {
    // Estilos en línea (no clases utilitarias) -- .row-actions-menu ya trae
    // su posicionamiento por defecto (debajo, a la derecha) desde
    // mantenimientos.css; aquí solo lo volteamos hacia arriba cuando no
    // hay espacio abajo.
    const rect = boton.getBoundingClientRect();
    const menuHeight = 160; // Altura estimada realista del menú de acciones
    const espacioArriba = rect.top;
    const espacioAbajo = window.innerHeight - rect.bottom;

    if (espacioAbajo < menuHeight && espacioArriba > menuHeight) {
        menu.style.top = 'auto';
        menu.style.bottom = 'calc(100% + 6px)';
    } else {
        menu.style.top = 'calc(100% + 6px)';
        menu.style.bottom = 'auto';
    }

    menu.style.right = '0px';
    menu.style.left = 'auto';
}

function buildRoleChipsHtml(roles) {
    return roles.map((rol, index) => {
        const esPrincipal = index === 0;
        const base = esPrincipal ? 'px-3 py-1 rounded-full text-[12px] font-medium' : 'px-2 py-1 rounded-full text-[11px] font-medium';
        const style = rol === 'Super Admin' ? 'border border-blue-400 text-blue-600 bg-white' :
            rol === 'Editor' ? 'border border-green-500 text-green-600 bg-white' :
                rol === 'Moderador' ? 'bg-yellow-50 border border-yellow-300 text-yellow-700' :
                    'bg-gray-100 text-gray-600 border border-transparent';
        return `<span class="${base} ${style}">${escH(rol)}</span>`;
    }).join('');
}

function getCheckedRoles(containerId) {
    return Array.from(document.querySelectorAll(`#${containerId} input[type=checkbox]:checked`))
        .map(cb => cb.value)
        .filter(role => role);
}

function setSelectedRoles(containerId, selectedRoles = []) {
    document.querySelectorAll(`#${containerId} input[type=checkbox]`).forEach(checkbox => {
        checkbox.checked = selectedRoles.includes(checkbox.value);
    });
}

function clearSelectedRoles(containerId) {
    document.querySelectorAll(`#${containerId} input[type=checkbox]`).forEach(checkbox => {
        checkbox.checked = false;
    });
}

// Listener Global: Si haces clic en cualquier parte fuera de los menús, se cierran
document.addEventListener('click', function (event) {
    const dentroDelMenu = event.target.closest('.row-actions-menu');
    const dentroDelContenedor = event.target.closest('.row-actions');

    // Solo cierra si está fuera TANTO del menú como del contenedor
    if (!dentroDelMenu && !dentroDelContenedor) {
        cerrarMenus();
    }
});


// =====================================================================
// LÓGICA VISTA: CREAR NUEVO USUARIO (antes un modal ancho -- con Datos
// personales + Contacto y cuenta seguía necesitando scroll interno
// incluso apretando espaciados, así que pasa a su propia pantalla, mismo
// mecanismo de vistas usado en datos_generales.php).
// =====================================================================
function mostrarVistaFormularioUsuario() {
    const vistaLista = document.getElementById('vistaListaUsuarios');
    const vistaFormulario = document.getElementById('vistaFormularioUsuario');
    if (!vistaLista || !vistaFormulario) return;

    vistaLista.hidden = true;
    vistaFormulario.hidden = false;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function cerrarVistaFormularioUsuario() {
    const vistaLista = document.getElementById('vistaListaUsuarios');
    const vistaFormulario = document.getElementById('vistaFormularioUsuario');
    if (!vistaLista || !vistaFormulario) return;

    vistaFormulario.hidden = true;
    vistaLista.hidden = false;
}

function abrirModalNuevoUsuario() {
    document.getElementById('new-tipo-doc').value = '';
    document.getElementById('new-num-doc').value = '';
    document.getElementById('new-nombres-completos').value = '';
    document.getElementById('new-nacionalidad').value = '';
    document.getElementById('new-direccion').value = '';
    document.getElementById('new-departamento').value = '';
    document.getElementById('new-telefono').value = '';
    document.getElementById('new-celular').value = '';
    document.getElementById('new-correo').value = '';
    document.getElementById('new-username').value = '';
    document.getElementById('new-contrasena').value = '';

    const provSelect = document.getElementById('new-provincia');
    provSelect.innerHTML = '<option value="">Provincia</option>';
    provSelect.disabled = true;

    const distSelect = document.getElementById('new-distrito');
    distSelect.innerHTML = '<option value="">Distrito</option>';
    distSelect.disabled = true;

    document.querySelector('input[name="new-genero"][value="M"]').checked = true;
    document.querySelector('input[name="new-estado"][value="1"]').checked = true;

    const checkboxesRoles = document.querySelectorAll('input[name="new-cargos"]');
    checkboxesRoles.forEach(cb => cb.checked = false);
    document.getElementById('roles-texto').textContent = 'Seleccionar...';

    mostrarVistaFormularioUsuario();
}

function crearNuevoUsuario() {
    let formValido = true;

    // 1. Array con los IDs de todos los campos que son OBLIGATORIOS
    const idsObligatorios = [
        'new-tipo-doc', 'new-num-doc', 'new-nombres-completos',
        'new-nacionalidad', 'new-departamento',
        'new-provincia', 'new-distrito',
        'new-celular', 'new-correo', 'new-contrasena'
    ];

    // 2. Recorremos cada campo para verificar si está vacío
    idsObligatorios.forEach(id => {
        const campo = document.getElementById(id);
        if (campo) {
            // Si el campo está vacío
            if (!campo.value.trim()) {
                formValido = false;

                // Pintamos de rojo usando clases de Tailwind
                campo.classList.add('!border-red-500', 'bg-red-50');

                // Le agregamos un evento para que se quite el rojo en cuanto el usuario escriba/seleccione
                campo.addEventListener('input', function () {
                    this.classList.remove('!border-red-500', 'bg-red-50');
                }, { once: true });

                campo.addEventListener('change', function () {
                    this.classList.remove('!border-red-500', 'bg-red-50');
                }, { once: true });
            }
        }
    });

    // 3. Validar que se haya seleccionado al menos un rol
    const checkboxesCargos = document.querySelectorAll('input[name="new-cargos"]:checked');
    const cargosSeleccionados = Array.from(checkboxesCargos).map(cb => cb.value);
    const btnRoles = document.getElementById('btn-roles');

    if (cargosSeleccionados.length === 0) {
        formValido = false;
        btnRoles.classList.add('!border-red-500', 'bg-red-50');

        // Quitar el rojo en cuanto seleccione un checkbox
        document.querySelectorAll('input[name="new-cargos"]').forEach(chk => {
            chk.addEventListener('change', function () {
                btnRoles.classList.remove('!border-red-500', 'bg-red-50');
            }, { once: true });
        });
    }

    // VALIDACIÓN DE FORMATO DE CORREO
    const correoNew = document.getElementById('new-correo');
    const regexEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (correoNew && correoNew.value.trim() && !regexEmail.test(correoNew.value.trim())) {
        formValido = false;
        correoNew.classList.add('!border-red-500', 'bg-red-50');
        showCustomToast('warning', '¡Atención!', 'El formato del correo ingresado no es válido.');
        return;
    }

    const username = document.getElementById('new-username').value.trim();
    if (!username) {
        formValido = false;
        document.getElementById('new-username').classList.add('!border-red-500', 'bg-red-50');
    }

    // SI EL FORMULARIO NO ES VÁLIDO: Detenemos todo y mostramos alerta
    if (!formValido) {
        showCustomToast('warning', '¡Atención!', 'Por favor, complete todos los campos resaltados en rojo.');
        return;
    }

    // SI TODO ESTÁ CORRECTO, PREPARAMOS LOS DATOS Y ENVIAMOS
    const nombresCompletos = document.getElementById('new-nombres-completos').value.trim();
    const partes = nombresCompletos.split(/\s+/);
    let nombres = '', apePaterno = '', apeMaterno = '';

    // Separar nombres y apellidos
    if (partes.length >= 3) {
        apeMaterno = partes.pop();
        apePaterno = partes.pop();
        nombres = partes.join(' ');
    } else if (partes.length === 2) {
        apePaterno = partes[1];
        nombres = partes[0];
    } else {
        nombres = partes[0];
    }

    const genero = document.querySelector('input[name="new-genero"]:checked')?.value || '';
    const estado = document.querySelector('input[name="new-estado"]:checked')?.value || '1';
    const distrito = document.getElementById('new-distrito').value;

    fetch(`${window.basePath}/api/portalweb/configuracion/usuarios?action=crear`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            tipo_doc: document.getElementById('new-tipo-doc').value,
            num_doc: document.getElementById('new-num-doc').value.trim(),
            ape_paterno: apePaterno,
            ape_materno: apeMaterno,
            nombres: nombres,
            nacionalidad: document.getElementById('new-nacionalidad').value,
            genero: genero,
            direccion: document.getElementById('new-direccion').value.trim(),
            ubigeo_id: distrito || null,
            telefono: document.getElementById('new-telefono').value.trim(),
            celular: document.getElementById('new-celular').value.trim(),
            email: document.getElementById('new-correo').value.trim(),
            cargos: cargosSeleccionados,
            username: username,
            password: document.getElementById('new-contrasena').value,
            estado: estado
        })
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showCustomToast('success', '¡Éxito!', data.message);
                cerrarVistaFormularioUsuario();
                cargarUsuarios();
                document.getElementById('roles-texto').textContent = 'Seleccionar...';
            } else {
                showCustomToast('error', '¡Error!', data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showCustomToast('error', '¡Error crítico!', 'Ocurrió un problema al conectar con el servidor.');
        });
}

function cerrarModalEditar() {
    const modal = document.getElementById('modal-editar-usuario');
    if (modal) {
        modal.hidden = true;
        document.body.classList.remove('maintenance-modal-open');
    }
    restablecerCampoContrasenaEdit();
    window.filaEditando = null;
}

function mostrarCampoContrasenaEdit() {
    const container = document.getElementById('edit-contrasena-container');
    const btnContainer = document.getElementById('edit-btn-cambiar-contrasena-container');
    if (container) container.hidden = false;
    if (btnContainer) btnContainer.hidden = true;
}

function restablecerCampoContrasenaEdit() {
    const container = document.getElementById('edit-contrasena-container');
    const btnContainer = document.getElementById('edit-btn-cambiar-contrasena-container');
    const input = document.getElementById('edit-contrasena');
    if (container) container.hidden = true;
    if (btnContainer) btnContainer.hidden = false;
    if (input) {
        input.value = '';
        input.type = 'password';
    }
}

function toggleVerContrasena(inputId, boton) {
    const input = document.getElementById(inputId);
    const esPassword = input.type === 'password';
    input.type = esPassword ? 'text' : 'password';

    // Icono: ojo abierto / ojo tachado
    boton.innerHTML = esPassword
        ? `<svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
               <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
               <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
           </svg>`
        : `<svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
               <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
           </svg>`;
}


// =====================================================================
// LÓGICA TABLA: CAMBIAR ESTADO A "DESACTIVADO" / "ACTIVO"
// =====================================================================
function desactivarUsuario(event, botonClickeado) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    cerrarMenus();

    const fila = botonClickeado.closest('tr');
    const contenedorEstado = fila.querySelector('.contenedor-estado');
    const spanTextoAccion = botonClickeado.querySelector('.texto-btn-estado');

    // Comprobar qué estado tiene actualmente la fila
    const esInactivo = contenedorEstado.querySelector('.chip-inactivo') !== null;

    if (esInactivo) {
        // Pasarlo a Activo
        contenedorEstado.innerHTML = `<span class="chip-estado chip-activo">Activo</span>`;
        spanTextoAccion.textContent = "Desactivar";
    } else {
        // Pasarlo a Inactivo
        contenedorEstado.innerHTML = `<span class="chip-estado chip-inactivo">Inactivo</span>`;
        spanTextoAccion.textContent = "Activar";
    }
}

function actualizarTarjetasResumen(listaUsuarios) {
    // Calcular totales recorriendo el array de datos de la base de datos
    const total = listaUsuarios.length;
    const activos = listaUsuarios.filter(u => u.usu_estado == 1).length;
    const inactivos = listaUsuarios.filter(u => u.usu_estado == 0).length;

    const suspendidos = listaUsuarios.filter(u => u.usu_estado == 2).length;

    // Actualizar el HTML
    document.getElementById('count-total').textContent = total;
    document.getElementById('count-activos').textContent = activos;
    document.getElementById('count-inactivos').textContent = inactivos;
    document.getElementById('count-suspendidos').textContent = suspendidos;
}

// =====================================================================
// ACCIONES DEL MENÚ CON MANEJO DE EVENTOS
// =====================================================================
function verPerfil(e) {
    e.preventDefault();
    e.stopPropagation();
    cerrarMenus();
    console.log('Ver perfil');
}

// --- Lógica del Dropdown de Roles para Editar ---
function toggleRolesDropdownEdit(e) {
    e.stopPropagation();
    const dropdown = document.getElementById('edit-roles-dropdown');
    dropdown.hidden = !dropdown.hidden;
}

function actualizarTextoRolesEdit() {
    const checkboxes = document.querySelectorAll('input[name="edit-cargos"]:checked');
    const span = document.getElementById('edit-roles-texto');
    if (checkboxes.length === 0) {
        span.textContent = 'Seleccionar...';
    } else if (checkboxes.length === 1) {
        span.textContent = checkboxes[0].nextElementSibling.textContent;
    } else {
        span.textContent = `${checkboxes.length} roles seleccionados`;
    }
}

// Escuchar clics fuera para cerrar dropdowns de edición
document.addEventListener('click', function (event) {
    const dropdownEdit = document.getElementById('edit-roles-dropdown');
    const botonEdit = document.getElementById('edit-btn-roles');
    if (dropdownEdit && !dropdownEdit.hidden && !dropdownEdit.contains(event.target) && !botonEdit.contains(event.target)) {
        dropdownEdit.hidden = true;
    }
});

// --- Lógica Principal de Edición ---
// Expuesta como global: se llama desde el onclick="..." que renderUsuarios()
// genera dinámicamente en el menú de acciones de cada fila.
window.editarUsuario = async function editarUsuario(e, usu_id) {
    e.preventDefault(); e.stopPropagation(); cerrarMenus();

    try {
        // 1. Obtener datos del usuario desde la BD
        const response = await fetch(`${window.basePath}/api/portalweb/configuracion/usuarios?action=obtener&id=${usu_id}`);
        const data = await response.json();

        if (!data.success) throw new Error(data.message);
        const user = data.data;

        // 2. Llenar campos simples
        document.getElementById('edit-usu-id').value = user.usu_id;
        document.getElementById('edit-direccion').value = user.per_direccion || '';
        document.getElementById('edit-telefono').value = user.per_telefono || '';
        document.getElementById('edit-celular').value = user.per_celular || '';
        document.getElementById('edit-correo').value = user.per_email || '';
        document.getElementById('edit-contrasena').value = '';
        restablecerCampoContrasenaEdit();

        // 3. Marcar los roles que tiene el usuario
        const checks = document.querySelectorAll('input[name="edit-cargos"]');
        checks.forEach(c => c.checked = user.cargos.includes(Number(c.value)) || user.cargos.includes(c.value));
        actualizarTextoRolesEdit();

        // 4. Lógica de Ubigeo
        const deptoSelect = document.getElementById('edit-departamento');
        const provSelect = document.getElementById('edit-provincia');
        const distSelect = document.getElementById('edit-distrito');

        deptoSelect.value = user.ubigeo_dep || '';
        provSelect.innerHTML = '<option value="">Provincia</option>';
        distSelect.innerHTML = '<option value="">Distrito</option>';

        if (user.ubigeo_dep) {
            // Cargar Provincias
            const resProv = await fetch(`${window.basePath}/api/portalweb/configuracion/usuarios?action=provincias&dep=${encodeURIComponent(user.ubigeo_dep)}`);
            const dataProv = await resProv.json();
            dataProv.data.forEach(p => provSelect.innerHTML += `<option value="${escH(p.ubigeo_prov)}">${escH(p.ubigeo_prov)}</option>`);
            provSelect.value = user.ubigeo_prov || '';

            if (user.ubigeo_prov) {
                // Cargar Distritos
                const resDist = await fetch(`${window.basePath}/api/portalweb/configuracion/usuarios?action=distritos&dep=${encodeURIComponent(user.ubigeo_dep)}&prov=${encodeURIComponent(user.ubigeo_prov)}`);
                const dataDist = await resDist.json();
                dataDist.data.forEach(d => distSelect.innerHTML += `<option value="${escH(d.ubigeo_id)}">${escH(d.ubigeo_dis)}</option>`);
                distSelect.value = user.ubigeo_id || '';
            }
        }

        // Mostrar Modal
        const modal = document.getElementById('modal-editar-usuario');
        modal.hidden = false;
        document.body.classList.add('maintenance-modal-open');

    } catch (error) {
        console.error(error);
        showCustomToast('error', '¡Error!', 'Error al cargar los datos del usuario.');
    }
}

function guardarEdicionUsuario() {
    const usu_id = document.getElementById('edit-usu-id').value;
    const direccion = document.getElementById('edit-direccion').value.trim();
    const departamento = document.getElementById('edit-departamento').value;
    const provincia = document.getElementById('edit-provincia').value;
    const distrito = document.getElementById('edit-distrito').value;
    const telefono = document.getElementById('edit-telefono').value.trim();
    const celular = document.getElementById('edit-celular').value.trim();
    const correo = document.getElementById('edit-correo').value.trim();
    const contrasena = document.getElementById('edit-contrasena').value;

    const checkboxesCargos = document.querySelectorAll('input[name="edit-cargos"]:checked');
    const cargosSeleccionados = Array.from(checkboxesCargos).map(cb => cb.value);

    const regexEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    if (!correo || !regexEmail.test(correo)) {
        document.getElementById('edit-correo').classList.add('!border-red-500', 'bg-red-50');
        showCustomToast('warning', '¡Atención!', 'Por favor, ingrese un correo electrónico válido.');
        return; // Detiene el guardado
    } else {
        document.getElementById('edit-correo').classList.remove('!border-red-500', 'bg-red-50');
    }

    if (cargosSeleccionados.length === 0) {
        showCustomToast('warning', '¡Atención!', 'Debe seleccionar al menos un rol.');
        return; // Detiene el guardado
    }

    let ubigeoId = null;
    if (departamento && provincia && distrito) { ubigeoId = distrito; }

    fetch(`${window.basePath}/api/portalweb/configuracion/usuarios?action=editar`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            usu_id: usu_id,
            direccion: direccion,
            ubigeo_id: ubigeoId,
            telefono: telefono,
            celular: celular,
            email: correo,
            cargos: cargosSeleccionados,
            password: contrasena
        })
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showCustomToast('success', '¡Éxito!', data.message);
                cerrarModalEditar();
                cargarUsuarios();
            } else {
                showCustomToast('error', '¡Error!', data.message);
            }
        })
        .catch(error => console.error('Error:', error));
}

// (cerrarModalEditar ya está definida más arriba -- esta era una
// redefinición duplicada e idéntica que, por hoisting, pisaba a la
// primera; se elimina para no tener dos fuentes de verdad.)

// Expuesta como global: se llama desde el onclick="..." que renderUsuarios()
// genera dinámicamente en cada fila.
window.verDetallesUsuario = async function verDetallesUsuario(e, usu_id) {
    if (e) {
        e.preventDefault();
        e.stopPropagation();
    }
    cerrarMenus();

    try {
        const response = await fetch(`${window.basePath}/api/portalweb/configuracion/usuarios?action=obtener&id=${usu_id}`);
        const data = await response.json();

        if (!data.success) throw new Error(data.message);
        const user = data.data;

        const nombreCompleto = `${user.per_nombres} ${user.per_ape_paterno} ${user.per_ape_materno}`.trim();
        const iniciales = ((user.per_nombres[0] || '') + (user.per_ape_paterno[0] || '')).toUpperCase();

        // 1. Cabecera resumen
        document.getElementById('ver-usuario-avatar').textContent = iniciales;
        document.getElementById('ver-usuario-nombre').textContent = nombreCompleto;
        document.getElementById('ver-usuario-correo').textContent = user.per_email || '---';

        // 2. Chips de Estado y Rol Principal
        const chipsContainer = document.getElementById('ver-usuario-chips');
        chipsContainer.innerHTML = '';

        const estadoVal = parseInt(user.usu_estado);
        let estadoHtml = '';
        if (estadoVal === 1) {
            estadoHtml = `<span class="status-badge status-badge--active">Activo</span>`;
        } else if (estadoVal === 2) {
            let fechaFormateada = 'Indefinida';
            if (user.usu_suspension_fin) {
                const partes = user.usu_suspension_fin.split('-');
                if (partes.length === 3) fechaFormateada = `${partes[2]}/${partes[1]}/${partes[0]}`;
            }
            estadoHtml = `<span class="status-badge status-badge--inactive" title="Suspendido hasta ${fechaFormateada}">Suspendido hasta ${fechaFormateada}</span>`;
        } else {
            estadoHtml = `<span class="status-badge status-badge--neutral">Inactivo</span>`;
        }
        chipsContainer.innerHTML += estadoHtml;

        const firstRole = (user.cargos_detalles && user.cargos_detalles[0]) ? user.cargos_detalles[0].cargo_nombre : 'SIN ROL';
        const roleHtml = `<span class="status-badge status-badge--info">${firstRole}</span>`;
        chipsContainer.innerHTML += roleHtml;

        // 3. Información Personal
        const docTipo = user.tipo_dociden_abreviatura || 'DNI';
        document.getElementById('ver-usuario-doc').textContent = `${docTipo}: ${user.per_nro_dociden || '---'}`;

        let generoTexto = '---';
        if (user.per_genero === 'M') generoTexto = 'Masculino';
        else if (user.per_genero === 'F') generoTexto = 'Femenino';
        else if (user.per_genero) generoTexto = user.per_genero;
        document.getElementById('ver-usuario-genero').textContent = generoTexto;

        document.getElementById('ver-usuario-nacionalidad').textContent = user.nac_nombre || '---';

        // 4. Cuenta del Sistema
        document.getElementById('ver-usuario-username').textContent = user.usu_nombre_usuario || '---';

        const rolesListContainer = document.getElementById('ver-usuario-roles-list');
        rolesListContainer.innerHTML = '';
        if (user.cargos_detalles && user.cargos_detalles.length > 0) {
            user.cargos_detalles.forEach(c => {
                rolesListContainer.innerHTML += `<span class="status-badge status-badge--info">${escH(c.cargo_nombre)}</span> `;
            });
        } else {
            rolesListContainer.innerHTML = '<span class="maintenance-form__help">Sin cargos</span>';
        }

        const ultimoAccesoStr = user.usu_ultimo_acceso
            ? `${user.usu_ultimo_acceso} (${obtenerTiempoRelativo(user.usu_ultimo_acceso)})`
            : 'Nunca';
        document.getElementById('ver-usuario-ultimo-acceso').textContent = ultimoAccesoStr;

        // 5. Contacto y Ubicación
        document.getElementById('ver-usuario-celular').textContent = user.per_celular || '---';
        document.getElementById('ver-usuario-telefono').textContent = user.per_telefono || '---';
        document.getElementById('ver-usuario-direccion').textContent = user.per_direccion || '---';

        let ubigeoStr = '---';
        if (user.ubigeo_dep) {
            ubigeoStr = `${user.ubigeo_dep} / ${user.ubigeo_prov || ''} / ${user.ubigeo_dis || ''}`.replace(/\/ \/$/, '').trim();
        }
        document.getElementById('ver-usuario-ubigeo').textContent = ubigeoStr;

        // Mostrar el modal
        const modal = document.getElementById('modal-ver-usuario');
        modal.hidden = false;
        document.body.classList.add('maintenance-modal-open');

    } catch (error) {
        console.error('Error al ver usuario:', error);
        showCustomToast('error', '¡Error!', 'Error al obtener los detalles del usuario.');
    }
}

function cerrarModalVerUsuario() {
    const modal = document.getElementById('modal-ver-usuario');
    if (modal) {
        modal.hidden = true;
        document.body.classList.remove('maintenance-modal-open');
    }
}

function cambiarContrasena(e) {
    e.preventDefault();
    e.stopPropagation();
    cerrarMenus();
    //Implementar cambiar contraseña
    console.log('Cambiar contraseña');
}

// Expuesta como global: se llama desde el onclick="..." que renderUsuarios()
// genera dinámicamente en el menú de acciones de cada fila.
window.cambiarEstadoUsuario = function cambiarEstadoUsuario(e, id, nuevoEstado) {
    e.preventDefault(); e.stopPropagation(); cerrarMenus();

    fetch(`${window.basePath}/api/portalweb/configuracion/usuarios?action=cambiar_estado`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id, estado: nuevoEstado })
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showCustomToast('success', '¡Éxito!', 'Estado actualizado correctamente.');
                cargarUsuarios();
            } else {
                showCustomToast('error', '¡Error!', data.message);
            }
        })
        .catch(err => console.error("Error cambiando estado:", err));
}

// Expuesta como global: se llama desde el onclick="..." que renderUsuarios()
// genera dinámicamente en el menú de acciones de cada fila.
window.eliminarUsuario = function eliminarUsuario(e, id, nombreUsuario) {
    e.preventDefault(); e.stopPropagation(); cerrarMenus();

    // Reemplazamos el confirm() nativo por showConfirmAction
    showConfirmAction(`¿Deseas eliminar permanentemente al usuario ${nombreUsuario}?`, async () => {
        try {
            const res = await fetch(`${window.basePath}/api/portalweb/configuracion/usuarios?action=eliminar`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: id })
            });
            const data = await res.json();
            if (data.success) {
                showCustomToast('success', '¡Éxito!', 'Usuario eliminado correctamente.');
                cargarUsuarios();
            } else {
                showCustomToast('error', '¡Error!', data.message);
            }
        } catch (err) {
            showCustomToast('error', '¡Error!', 'Error al conectar con el servidor.');
        }
    });
}

// Cerrar modales con la tecla Escape (vistaFormularioUsuario ya no es un
// modal -- se cierra solo con "Volver al listado", igual que
// datos_generales.php).
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        cerrarModalSuspender();
        cerrarModalEditar();
        cerrarModalVerUsuario();
        cerrarMenus();
    }
});

/*/ =====================================================================
// BÚSQUEDA Y FILTROS
// =====================================================================
let estadoFiltroActual = 'Todos los Estados';

function buscarUsuarios() {
    const inputBusqueda = document.querySelector('input[placeholder*="Buscar"]');
    const termino = inputBusqueda ? inputBusqueda.value.toLowerCase().trim() : '';
    const rows = document.querySelectorAll('tbody tr');
    let resultados = 0;

    rows.forEach(row => {
        const texto = row.textContent.toLowerCase();
        const estadoChip = row.querySelector('.chip-activo, .chip-inactivo, .chip-suspendido');
        const tieneEstado = estadoChip && (estadoFiltroActual === 'Todos los Estados' || estadoChip.textContent.includes(estadoFiltroActual));

        // Búsqueda: Nombre, Correo, Colegiatura
        const coincideBusqueda = !termino || texto.includes(termino);
        const debeVisible = coincideBusqueda && tieneEstado;

        // Mostrar/Ocultar fila
        if (debeVisible) {
            row.style.display = '';
            resultados++;
        } else {
            row.style.display = 'none';
        }
    });

    // Actualizar contador
    actualizarContador(rows, resultados);
}

function filtrarPorEstado(estado) {
    estadoFiltroActual = estado;
    const rows = document.querySelectorAll('tbody tr');
    let resultados = 0;

    const inputBusqueda = document.querySelector('input[placeholder*="Buscar"]');
    const termino = inputBusqueda ? inputBusqueda.value.toLowerCase().trim() : '';

    rows.forEach(row => {
        const estadoChip = row.querySelector('.chip-activo, .chip-inactivo, .chip-suspendido');
        const tieneEstado = estadoChip && (estado === 'Todos los Estados' || estadoChip.textContent.includes(estado));
        const texto = row.textContent.toLowerCase();
        const coincideBusqueda = !termino || texto.includes(termino);

        const debeVisible = tieneEstado && coincideBusqueda;

        row.style.display = debeVisible ? '' : 'none';
        if (debeVisible) resultados++;
    });

    actualizarContador(rows, resultados);
}

function actualizarContador(rows, resultados) {
    const contadores = document.querySelectorAll('span');
    let totalRows = 0;
    rows.forEach(row => {
        if (row.style.display !== 'none') totalRows++;
    });

    contadores.forEach(contador => {
        if (contador.textContent.includes('Mostrando')) {
            contador.textContent = `Mostrando 1-${Math.max(1, totalRows)} de ${rows.length} usuarios`;
        }
    });
} */

// =====================================================================
// FUNCIONES PARA CARGAR DATOS DINÁMICAMENTE
// =====================================================================

function cargarOpciones() {
    fetch(`${window.basePath}/api/portalweb/configuracion/usuarios?action=opciones`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Cargar tipos de documento
                // 1. Llenamos el select guardando ambos valores usando atributos personalizados "data-"
                const tipoDocSelect = document.getElementById('new-tipo-doc');
                tipoDocSelect.innerHTML = '<option value="" data-nombre="Tipo de documento" data-abrev="Tipo de documento">Tipo de documento</option>';

                data.tipo_docs.forEach(tipo => {
                    const nombre = tipo.tipo_dociden_nombre;
                    const abrev = tipo.tipo_dociden_abreviatura || nombre; // Respaldo por si algún doc no tiene abreviatura

                    // Guardamos 'nombre' y 'abrev' ocultos en la etiqueta
                    tipoDocSelect.innerHTML += `<option value="${escH(tipo.tipo_dociden_id)}" data-nombre="${escH(nombre)}" data-abrev="${escH(abrev)}">${escH(nombre)}</option>`;
                });

                // 2. Evento para mostrar nombres completos al hacer clic o enfocar el select
                ['focus', 'mousedown'].forEach(evt => {
                    tipoDocSelect.addEventListener(evt, function () {
                        Array.from(this.options).forEach(opt => {
                            if (opt.dataset.nombre) {
                                opt.textContent = opt.dataset.nombre;
                            }
                        });
                    });
                });

                // 3. Evento para mostrar SOLO la abreviatura cuando se selecciona una opción
                ['change', 'blur'].forEach(evt => {
                    tipoDocSelect.addEventListener(evt, function () {
                        const selectedOpt = this.options[this.selectedIndex];
                        // Solo cambiamos a abreviatura si hay un documento real seleccionado
                        if (selectedOpt && selectedOpt.dataset.abrev && this.value !== "") {
                            selectedOpt.textContent = selectedOpt.dataset.abrev;
                        }
                    });
                });

                // Cargar nacionalidades
                const nacionalidadSelect = document.getElementById('new-nacionalidad');
                nacionalidadSelect.innerHTML = '<option value="">Seleccionar</option>';
                data.nacionalidades.forEach(nac => {
                    nacionalidadSelect.innerHTML += `<option value="${escH(nac.nac_nombre)}">${escH(nac.nac_nombre)}</option>`;
                });

                // Cargar departamentos
                const deptoSelect = document.getElementById('new-departamento');
                deptoSelect.innerHTML = '<option value="">Seleccionar</option>';
                data.departamentos.forEach(dep => {
                    deptoSelect.innerHTML += `<option value="${escH(dep.ubigeo_dep)}">${escH(dep.ubigeo_dep)}</option>`;
                });

                // Cargar Cargos
                const contenedorCargos = document.getElementById('roles-dropdown');
                contenedorCargos.innerHTML = '';
                data.cargos.forEach(cargo => {
                    contenedorCargos.innerHTML += `
                    <label class="flex items-center gap-2 px-3 py-1.5 hover:bg-gray-50 cursor-pointer text-[12px] text-gray-700">
                        <input type="checkbox" name="new-cargos" value="${cargo.cargo_id}" class="accent-primary w-3.5 h-3.5 rounded border-gray-300" onchange="actualizarTextoRoles()" />
                        <span>${cargo.cargo_nombre}</span>
                    </label>
                `;
                });

                const filtroRolSelect = document.getElementById('filtro-rol');
                if (filtroRolSelect && data.cargos) {
                    filtroRolSelect.innerHTML = '<option value="">Todos los roles</option>';
                    data.cargos.forEach(cargo => {
                        filtroRolSelect.innerHTML += `<option value="${escH(cargo.cargo_nombre)}">${escH(cargo.cargo_nombre)}</option>`;
                    });
                }

                const editDeptoSelect = document.getElementById('edit-departamento');
                if (editDeptoSelect) {
                    editDeptoSelect.innerHTML = '<option value="">Seleccionar</option>';
                    data.departamentos.forEach(dep => editDeptoSelect.innerHTML += `<option value="${escH(dep.ubigeo_dep)}">${escH(dep.ubigeo_dep)}</option>`);
                }

                const editContenedorCargos = document.getElementById('edit-roles-dropdown');
                if (editContenedorCargos) {
                    editContenedorCargos.innerHTML = '';
                    data.cargos.forEach(cargo => {
                        editContenedorCargos.innerHTML += `
            <label class="flex items-center gap-2 px-3 py-1.5 hover:bg-gray-50 cursor-pointer text-[12px] text-gray-700">
                <input type="checkbox" name="edit-cargos" value="${cargo.cargo_id}" class="accent-primary w-3.5 h-3.5 rounded border-gray-300" onchange="actualizarTextoRolesEdit()" />
                <span>${cargo.cargo_nombre}</span>
            </label>
        `;
                    });
                }
            }
        })
        .catch(error => console.error('Error cargando opciones:', error));
}

function cargarProvincias() {
    const depto = document.getElementById('new-departamento').value;
    const provSelect = document.getElementById('new-provincia');
    const distSelect = document.getElementById('new-distrito');

    provSelect.innerHTML = '<option value="">Seleccionar</option>';
    distSelect.innerHTML = '<option value="">Seleccionar</option>';

    // Bloqueamos por defecto
    provSelect.disabled = true;
    distSelect.disabled = true;

    if (depto) {
        // Desbloqueamos si hay departamento seleccionado
        provSelect.disabled = false;

        fetch(`${window.basePath}/api/portalweb/configuracion/usuarios?action=provincias&dep=${encodeURIComponent(depto)}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    data.data.forEach(prov => {
                        provSelect.innerHTML += `<option value="${escH(prov.ubigeo_prov)}">${escH(prov.ubigeo_prov)}</option>`;
                    });
                }
            })
            .catch(error => console.error('Error cargando provincias:', error));
    }
}

function cargarDistritos() {
    const depto = document.getElementById('new-departamento').value;
    const prov = document.getElementById('new-provincia').value;
    const distSelect = document.getElementById('new-distrito');

    distSelect.innerHTML = '<option value="">Seleccionar</option>';

    // Bloqueamos por defecto
    distSelect.disabled = true;

    if (depto && prov) {
        // Desbloqueamos si hay departamento y provincia
        distSelect.disabled = false;

        fetch(`${window.basePath}/api/portalweb/configuracion/usuarios?action=distritos&dep=${encodeURIComponent(depto)}&prov=${encodeURIComponent(prov)}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    data.data.forEach(dist => {
                        distSelect.innerHTML += `<option value="${escH(dist.ubigeo_id)}">${escH(dist.ubigeo_dis)}</option>`;
                    });
                }
            })
            .catch(error => console.error('Error cargando distritos:', error));
    }
}


function obtenerTiempoRelativo(fechaString) {
    // 1. Manejo de nulos y fechas por defecto de MySQL
    if (!fechaString || fechaString === '0000-00-00 00:00:00') return 'Nunca';

    // 2. Reemplazo de guiones por slashes para compatibilidad con navegadores
    const fecha = new Date(fechaString.replace(/-/g, '/'));
    const ahora = new Date();

    // 3. Seguro contra fechas inválidas en la BD
    if (isNaN(fecha.getTime())) return 'Nunca';

    // Diferencia inicial en segundos
    let diferenciaSegundos = Math.floor((ahora - fecha) / 1000);

    // 4. Si el servidor está adelantado y da negativo, lo forzamos a 0 para que no se rompa
    if (diferenciaSegundos < 0) diferenciaSegundos = 0;

    if (diferenciaSegundos < 60) return 'hace unos segundos';

    const minutos = Math.floor(diferenciaSegundos / 60);
    if (minutos < 60) return `hace ${minutos} minuto${minutos !== 1 ? 's' : ''}`;

    const horas = Math.floor(minutos / 60);
    if (horas < 24) return `hace ${horas} hora${horas !== 1 ? 's' : ''}`;

    const dias = Math.floor(horas / 24);
    if (dias < 30) return `hace ${dias} día${dias !== 1 ? 's' : ''}`;

    const meses = Math.floor(dias / 30);
    if (meses < 12) return `hace ${meses} mes${meses !== 1 ? 'es' : ''}`;

    const anios = Math.floor(meses / 12);
    return `hace ${anios} año${anios !== 1 ? 's' : ''}`;
}


// Contador de peticiones para descartar respuestas fuera de orden: si el
// usuario escribe en el buscador y de inmediato pulsa "Limpiar" (u otro
// filtro), pueden quedar dos fetch() de cargarUsuarios() en vuelo a la
// vez -- sin esto, la que responde más tarde (aunque se haya lanzado
// antes) pisaba a la más reciente y la tabla se quedaba mostrando un
// filtro que el usuario ya no tenía puesto.
let solicitudUsuariosActual = 0;

function cargarUsuarios() {
    const tbody = document.getElementById('tabla-usuarios-body');
    if (!tbody) return;

    const q = document.getElementById('filtro-busqueda')?.value.trim() || '';
    const rol = document.getElementById('filtro-rol')?.value || '';
    const estado = document.getElementById('filtro-estado')?.value || '';

    const url = `${window.basePath}/api/portalweb/configuracion/usuarios?action=listar&q=${encodeURIComponent(q)}&rol=${encodeURIComponent(rol)}&estado=${encodeURIComponent(estado)}&_t=${Date.now()}`;
    const idSolicitud = ++solicitudUsuariosActual;

    fetch(url)
        .then(response => response.json())
        .then(data => {
            // Descartar si ya salió una petición más nueva mientras esta viajaba.
            if (idSolicitud !== solicitudUsuariosActual) return;

            if (data.success) {
                // 1. Guardamos los datos en la variable global
                usuariosData = data.data;

                // 2. Actualizamos las tarjetas resumen (toda la data)
                actualizarTarjetasResumen(usuariosData);

                // 3. Reseteamos la página y dibujamos la tabla
                currentUsuariosPage = 1;
                renderUsuariosTabla();
            }
        })
        .catch(error => console.error('Error cargando usuarios:', error));
}

function renderUsuariosTabla() {
    const tbody = document.getElementById('tabla-usuarios-body');
    if (!tbody) return;

    tbody.innerHTML = '';

    const totalPaginas = obtenerTotalPaginasUsuarios();
    if (currentUsuariosPage > totalPaginas) {
        currentUsuariosPage = Math.max(totalPaginas, 1);
    }

    let start = 0;
    let end = usuariosData.length;
    if (registrosPorPaginaUsuarios !== 'todos') {
        const limite = Number(registrosPorPaginaUsuarios);
        start = (currentUsuariosPage - 1) * limite;
        end = start + limite;
    }
    const paginatedUsers = usuariosData.slice(start, end);

    const columnsCount = userPermissions.canAnyAction ? 6 : 5;
    if (paginatedUsers.length === 0) {
        tbody.innerHTML = `<tr><td colspan="${columnsCount}" class="maintenance-table-empty"><i class="fa-regular fa-folder-open" aria-hidden="true"></i><span>No hay usuarios para mostrar.</span></td></tr>`;
    } else {
        paginatedUsers.forEach(user => {
            const nombreCompleto = `${user.per_nombres} ${user.per_ape_paterno} ${user.per_ape_materno}`.trim();
            const iniciales = ((user.per_nombres[0] || '') + (user.per_ape_paterno[0] || '')).toUpperCase();

            // --- Lógica del Estado ---
            const estadoVal = parseInt(user.usu_estado);
            let estadoHtml = '';
            let accionEstadoTexto = 'Activar';
            let nuevoEstadoVal = 1;

            if (estadoVal === 1) {
                // ACTIVO
                estadoHtml = `<span class="status-badge status-badge--active">Activo</span>`;
                accionEstadoTexto = 'Deshabilitar';
                nuevoEstadoVal = 0;

            } else if (estadoVal === 2) {
                // SUSPENDIDO
                let fechaFormateada = 'Indefinida';
                if (user.usu_suspension_fin) {
                    const partes = user.usu_suspension_fin.split('-');
                    if (partes.length === 3) fechaFormateada = `${partes[2]}/${partes[1]}/${partes[0]}`;
                }

                estadoHtml = `
                            <div class="maintenance-status-stack">
                                <span class="status-badge status-badge--inactive">Suspendido</span>
                                <span class="maintenance-status-stack__hint">Hasta ${fechaFormateada}</span>
                            </div>`;
                // Si está suspendido, el botón del menú debe permitir "Activar"
                accionEstadoTexto = 'Activar';
                nuevoEstadoVal = 1;

            } else {
                // INACTIVO
                estadoHtml = `<span class="status-badge status-badge--neutral">Inactivo</span>`;
                accionEstadoTexto = 'Activar';
                nuevoEstadoVal = 1;
            }

            // --- Lógica de Roles (Ej: DECANO +1) ---
            const rolesArray = user.rol ? user.rol.split(', ') : ['Sin rol'];
            const mainRole = rolesArray[0];
            const extraCount = rolesArray.length - 1;

            let rolesHtml = `<span class="inline-flex items-center justify-center px-2 py-1 rounded text-[11px] font-bold bg-[#e0f2fe] text-[#0369a1] whitespace-nowrap uppercase">${mainRole}</span>`;
            if (extraCount > 0) {
                rolesHtml += `<span class="inline-flex items-center justify-center px-1.5 py-1 rounded text-[10px] font-bold bg-gray-100 text-gray-600 ml-1 whitespace-nowrap">+${extraCount}</span>`;
            }

            // DNI
            const docNumero = user.per_nro_dociden || '---';

            //Ultimo Acceso
            const ultimoAccesoTexto = obtenerTiempoRelativo(user.usu_ultimo_acceso);

            // --- Fila HTML ---
            let menuOpcionesHTML = '';

            // Verificamos si la fila pertenece al usuario que tiene la sesión iniciada
            const esUsuarioActual = (user.usu_id == currentUserId);

            if (userPermissions.canEdit) {
                menuOpcionesHTML += '<button type="button" class="row-actions-menu__item" onclick="editarUsuario(event, ' + user.usu_id + ')"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i> Editar</button>';
            }

            // SOLO mostramos estas opciones si NO es el usuario actual
            if (!esUsuarioActual) {
                if (userPermissions.canDisable) {
                    const iconDisable = nuevoEstadoVal === 1 ? 'fa-solid fa-check' : 'fa-solid fa-ban';
                    menuOpcionesHTML += '<button type="button" class="row-actions-menu__item" onclick="cambiarEstadoUsuario(event, ' + user.usu_id + ', ' + nuevoEstadoVal + ')"><i class="' + iconDisable + '" aria-hidden="true"></i> ' + accionEstadoTexto + '</button>';
                }

                if (userPermissions.canSuspend) {
                    menuOpcionesHTML += '<button type="button" class="row-actions-menu__item row-actions-menu__item--danger" onclick="abrirModalSuspender(event, ' + user.usu_id + ', \'' + nombreCompleto + '\')"><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i> Suspender</button>';
                }

                if ((userPermissions.canEdit || userPermissions.canDisable || userPermissions.canSuspend) && userPermissions.canDelete) {
                    menuOpcionesHTML += '<div class="row-actions-menu__separator"></div>';
                }

                if (userPermissions.canDelete) {
                    menuOpcionesHTML += '<button type="button" class="row-actions-menu__item row-actions-menu__item--danger" onclick="eliminarUsuario(event, ' + user.usu_id + ', \'' + nombreCompleto + '\')"><i class="fa-regular fa-trash-can" aria-hidden="true"></i> Eliminar</button>';
                }
            }

            const filaHTML = `
                    <tr>
                        <td>
                            <div class="maintenance-user-cell">
                                <div class="maintenance-user-cell__avatar">${iniciales}</div>
                                <div class="maintenance-user-cell__info">
                                    <span class="maintenance-user-cell__name">${nombreCompleto}</span>
                                    <div class="maintenance-user-cell__meta">
                                        <span>${user.per_email}</span>
                                        <span class="maintenance-user-cell__sep">•</span>
                                        <span>Usuario: ${user.usu_nombre_usuario}</span>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>${docNumero}</td>
                        <td>${rolesHtml}</td>
                        <td>${estadoHtml}</td>
                        <td>${ultimoAccesoTexto}</td>
                        ${userPermissions.canAnyAction ? `
                        <td class="column-actions">
                            <div class="row-actions row-actions--inline">
                                <button type="button" class="row-actions-button" onclick="verDetallesUsuario(event, ${user.usu_id})" title="Ver detalles" aria-label="Ver detalles de ${nombreCompleto}">
                                    <i class="fa-regular fa-eye" aria-hidden="true"></i>
                                </button>
                                <div class="row-actions">
                                    <button type="button" class="row-actions-button" data-action="abrir-menu" data-id="${user.usu_id}" onclick="toggleMenuTresPuntos(event)" aria-haspopup="true" aria-expanded="false" title="Más acciones" aria-label="Más acciones para ${nombreCompleto}">
                                        <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
                                    </button>
                                    <div class="row-actions-menu" data-menu-id="${user.usu_id}" aria-hidden="true">
                                        ${menuOpcionesHTML}
                                    </div>
                                </div>
                            </div>
                        </td>
                        ` : ''}
                    </tr>
                `;
            tbody.innerHTML += filaHTML;
        });
    }

    // Actualizar textos y controles de paginación
    const textoTop = document.getElementById('text-resultados-top');
    const textoPaginacion = document.getElementById('usuarios-pagination-text');

    if (textoTop) {
        textoTop.textContent = usuariosData.length === 1
            ? 'Se encontró 1 usuario.'
            : `Se encontraron ${usuariosData.length} usuarios.`;
    }

    if (textoPaginacion) {
        const startDisplay = usuariosData.length === 0 ? 0 : start + 1;
        const endDisplay = Math.min(end, usuariosData.length);
        textoPaginacion.textContent = `Mostrando ${startDisplay} a ${endDisplay} de ${usuariosData.length} registros`;
    }

    renderizarPaginacionUsuarios(totalPaginas);
}

function inicializarFiltros() {
    const inputBusqueda = document.getElementById('filtro-busqueda');
    const selectRol = document.getElementById('filtro-rol');
    const selectEstado = document.getElementById('filtro-estado');

    // Escuchar tipeo en la búsqueda
    let timeoutId;
    if (inputBusqueda) {
        inputBusqueda.addEventListener('input', () => {
            clearTimeout(timeoutId);
            timeoutId = setTimeout(() => cargarUsuarios(), 400);
        });
    }

    if (selectRol) selectRol.addEventListener('change', cargarUsuarios);
    if (selectEstado) selectEstado.addEventListener('change', cargarUsuarios);
}

// Inicializar cuando se carga la página
function iniciarUsuariosPrincipal() {
    cargarOpciones();
    inicializarFiltros();
    cargarUsuarios();

    document.getElementById('new-departamento').addEventListener('change', cargarProvincias);
    document.getElementById('new-provincia').addEventListener('change', cargarDistritos);

    configurarValidacionesFormulario();

    document.getElementById('btnLimpiarFiltrosUsuarios')?.addEventListener('click', limpiarFiltrosUsuarios);

    document.getElementById('registrosPorPaginaUsuarios')?.addEventListener('change', controlarCambioRegistrosPorPaginaUsuarios);
    document.getElementById('registrosPorPaginaUsuariosInferior')?.addEventListener('change', controlarCambioRegistrosPorPaginaUsuarios);

    // Cerrar cualquier maintenance-modal al hacer clic en su fondo oscuro
    // (mismo patrón data-close-modal que categorias.js).
    document.addEventListener('click', (evento) => {
        const fondo = evento.target.closest('[data-close-modal]');
        if (!fondo) return;

        const cierres = {
            'suspender': cerrarModalSuspender,
            'editar-usuario': cerrarModalEditar,
            'ver-usuario': cerrarModalVerUsuario,
        };

        cierres[fondo.dataset.closeModal]?.();
    });
}

function limpiarFiltrosUsuarios() {
    const inputBusqueda = document.getElementById('filtro-busqueda');
    const selectRol = document.getElementById('filtro-rol');
    const selectEstado = document.getElementById('filtro-estado');

    if (inputBusqueda) inputBusqueda.value = '';
    if (selectRol) selectRol.value = '';
    if (selectEstado) selectEstado.value = '';

    cargarUsuarios();
}

function separarNombresCompletos(nombreCompleto) {
    const partes = nombreCompleto.trim().split(/\s+/);
    let nombres = '', apePaterno = '', apeMaterno = '';

    if (partes.length >= 3) {
        apeMaterno = partes.pop(); // Última palabra
        apePaterno = partes.pop(); // Penúltima palabra
        nombres = partes.join(' '); // El resto
    } else if (partes.length === 2) {
        apePaterno = partes[1];
        nombres = partes[0];
    } else {
        nombres = partes[0];
    }

    return { nombres, apePaterno, apeMaterno };
}

function iniciarUsuariosSecundario() {
    const inputNombres = document.getElementById('new-nombres-completos');
    if (inputNombres) {
        inputNombres.addEventListener('input', function (e) {
            const { nombres, apePaterno } = separarNombresCompletos(e.target.value);
            const primerNombre = nombres.split(' ')[0].toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");
            const primerApellido = apePaterno.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");

            const usernameInput = document.getElementById('new-username');
            if (primerNombre && primerApellido) {
                usernameInput.value = `${primerNombre}.${primerApellido}`;
            } else if (primerNombre) {
                usernameInput.value = primerNombre;
            } else {
                usernameInput.value = '';
            }
        });
    }
    const btnNuevoUsuario = document.getElementById('abrirNuevoUsuario');
    const btnExportarUsuarios = document.getElementById('btnExportarUsuarios');

    if (btnNuevoUsuario) {
        btnNuevoUsuario.addEventListener('click', abrirModalNuevoUsuario);
    }

    document.getElementById('btnVolverListaUsuario')?.addEventListener('click', cerrarVistaFormularioUsuario);

    if (btnExportarUsuarios) {
        btnExportarUsuarios.addEventListener('click', exportarExcel);
    }

    document.getElementById('edit-departamento').addEventListener('change', async function () {
        const dep = this.value;
        const provSelect = document.getElementById('edit-provincia');
        provSelect.innerHTML = '<option value="">Provincia</option>';
        document.getElementById('edit-distrito').innerHTML = '<option value="">Distrito</option>';
        if (!dep) return;
        const res = await fetch(`${window.basePath}/api/portalweb/configuracion/usuarios?action=provincias&dep=${encodeURIComponent(dep)}`);
        const data = await res.json();
        data.data.forEach(p => provSelect.innerHTML += `<option value="${escH(p.ubigeo_prov)}">${escH(p.ubigeo_prov)}</option>`);
    });

    document.getElementById('edit-provincia').addEventListener('change', async function () {
        const dep = document.getElementById('edit-departamento').value;
        const prov = this.value;
        const distSelect = document.getElementById('edit-distrito');
        distSelect.innerHTML = '<option value="">Distrito</option>';
        if (!prov) return;
        const res = await fetch(`${window.basePath}/api/portalweb/configuracion/usuarios?action=distritos&dep=${encodeURIComponent(dep)}&prov=${encodeURIComponent(prov)}`);
        const data = await res.json();
        data.data.forEach(d => distSelect.innerHTML += `<option value="${escH(d.ubigeo_id)}">${escH(d.ubigeo_dis)}</option>`);
    });
}

// UI ESTÁTICA: elementos fijos de la vista (antes onclick/oninput
// inline) -- se conectan con addEventListener acá para que sigan
// funcionando ahora que el script se re-ejecuta en cada navegación AJAX.
function bindUIEstaticaUsuarios() {
    document.getElementById('btn-roles')?.addEventListener('click', toggleRolesDropdown);
    document.getElementById('btnTogglePassNew')?.addEventListener('click', function (e) {
        toggleVerContrasena('new-contrasena', e.currentTarget);
    });
    document.getElementById('btnCancelarNuevoUsuario')?.addEventListener('click', cerrarVistaFormularioUsuario);
    document.getElementById('btnGuardarNuevoUsuario')?.addEventListener('click', crearNuevoUsuario);

    document.getElementById('btnCerrarModalSuspender')?.addEventListener('click', cerrarModalSuspender);
    document.getElementById('btnCancelarSuspension')?.addEventListener('click', cerrarModalSuspender);
    document.getElementById('btn-confirmar-suspension')?.addEventListener('click', confirmarSuspension);
    document.querySelectorAll('.suspension-duration-btn[data-duracion]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            seleccionarDuracion(boton, boton.dataset.duracion);
        });
    });
    document.getElementById('input-duracion')?.addEventListener('input', actualizarResumenSuspension);

    document.getElementById('btnCerrarModalEditarUsuario')?.addEventListener('click', cerrarModalEditar);
    document.getElementById('btnCancelarEditarUsuario')?.addEventListener('click', cerrarModalEditar);
    document.getElementById('btnGuardarEditarUsuario')?.addEventListener('click', guardarEdicionUsuario);
    document.getElementById('edit-btn-roles')?.addEventListener('click', toggleRolesDropdownEdit);
    document.getElementById('btnMostrarCambiarContrasenaEdit')?.addEventListener('click', mostrarCampoContrasenaEdit);
    document.getElementById('btnTogglePassEdit')?.addEventListener('click', function (e) {
        toggleVerContrasena('edit-contrasena', e.currentTarget);
    });

    document.getElementById('btnCerrarModalVerUsuario')?.addEventListener('click', cerrarModalVerUsuario);
    document.getElementById('btnCerrarFooterVerUsuario')?.addEventListener('click', cerrarModalVerUsuario);
}

function iniciarUsuarios() {
    iniciarUsuariosPrincipal();
    iniciarUsuariosSecundario();
    bindUIEstaticaUsuarios();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciarUsuarios);
} else {
    iniciarUsuarios();
}

// 1. Mostrar/Ocultar el dropdown personalizado de Roles
function toggleRolesDropdown(e) {
    e.stopPropagation();
    const dropdown = document.getElementById('roles-dropdown');
    dropdown.hidden = !dropdown.hidden;
}

// 2. Actualizar el texto del botón al seleccionar roles
function actualizarTextoRoles() {
    const checkboxes = document.querySelectorAll('input[name="new-cargos"]:checked');
    const span = document.getElementById('roles-texto');
    if (checkboxes.length === 0) {
        span.textContent = 'Seleccionar...';
    } else if (checkboxes.length === 1) {
        span.textContent = checkboxes[0].nextElementSibling.textContent;
    } else {
        span.textContent = `${checkboxes.length} roles seleccionados`;
    }
}

// 3. Cerrar el dropdown de roles si se hace clic afuera
document.addEventListener('click', function (event) {
    const dropdown = document.getElementById('roles-dropdown');
    const boton = document.getElementById('btn-roles');
    if (dropdown && !dropdown.hidden) {
        if (!dropdown.contains(event.target) && !boton.contains(event.target)) {
            dropdown.hidden = true;
        }
    }
});


// --- Función para Exportar ---
function exportarExcel() {
    // Obtenemos los filtros actuales para exportar lo que el usuario está viendo
    const q = document.getElementById('filtro-busqueda')?.value || '';
    const rol = document.getElementById('filtro-rol')?.value || '';
    const estado = document.getElementById('filtro-estado')?.value || '';

    // Redirigimos directamente a la API que generará el archivo
    window.location.href = `${window.basePath}/api/portalweb/configuracion/usuarios?action=exportar&q=${encodeURIComponent(q)}&rol=${encodeURIComponent(rol)}&estado=${encodeURIComponent(estado)}`;
}


// =====================================================================
// LÓGICA MODAL: SUSPENDER USUARIO
// =====================================================================
let usuarioIdASuspender = null;
let tipoDuracionSeleccionada = 'dias';

// Expuesta como global: se llama desde el onclick="..." que renderUsuarios()
// genera dinámicamente en el menú de acciones de cada fila.
window.abrirModalSuspender = function abrirModalSuspender(event, id, nombreUsuario) {
    if (event) { event.preventDefault(); event.stopPropagation(); }
    cerrarMenus();

    usuarioIdASuspender = id;
    document.getElementById('suspension-nombre').textContent = nombreUsuario;

    // Resetear al estado por defecto
    document.getElementById('input-duracion').value = '7';
    seleccionarDuracion(document.querySelector('.btn-duracion'), 'dias');

    const modal = document.getElementById('modal-suspender');
    modal.hidden = false;
    document.body.classList.add('maintenance-modal-open');
}

function cerrarModalSuspender() {
    const modal = document.getElementById('modal-suspender');
    modal.hidden = true;
    document.body.classList.remove('maintenance-modal-open');
    usuarioIdASuspender = null;
}

function seleccionarDuracion(botonClickeado, tipo) {
    document.querySelectorAll('.btn-duracion').forEach(b => b.classList.remove('active'));
    botonClickeado.classList.add('active');
    tipoDuracionSeleccionada = tipo;

    const input = document.getElementById('input-duracion');
    const label = document.getElementById('label-cantidad');

    // Forzamos al input a escuchar el "clic" en el calendario
    input.addEventListener('change', actualizarResumenSuspension);

    if (tipo === 'fecha') {
        label.textContent = 'Fecha de fin de suspension';
        input.type = 'date';

        input.removeAttribute('min');

        // Hacemos que la fecha mínima seleccionable sea mañana
        const manana = new Date();
        manana.setDate(manana.getDate() + 1);
        input.setAttribute('min', manana.toISOString().split('T')[0]);

        input.value = '';
    } else {
        input.type = 'number';
        // Restauramos el mínimo de 1 para días/semanas/meses
        input.setAttribute('min', '1');

        if (tipo === 'dias') label.textContent = 'Cantidad de dias';
        if (tipo === 'semanas') label.textContent = 'Cantidad de semanas';
        if (tipo === 'meses') label.textContent = 'Cantidad de meses';
        input.value = '7';
    }

    actualizarResumenSuspension();
}

function actualizarResumenSuspension() {
    const inputValor = document.getElementById('input-duracion').value;
    const textoResumen = document.getElementById('texto-resumen');
    const btnConfirmar = document.getElementById('btn-confirmar-suspension');

    // Deshabilitar botón si no hay valor
    if (!inputValor) {
        textoResumen.textContent = tipoDuracionSeleccionada === 'fecha' ? 'Selecciona una fecha de fin' : 'Ingrese un valor para continuar';
        btnConfirmar.disabled = true;
        btnConfirmar.classList.add('opacity-50', 'cursor-not-allowed');
        return;
    }

    // Habilitar botón si hay valor
    btnConfirmar.disabled = false;
    btnConfirmar.classList.remove('opacity-50', 'cursor-not-allowed');

    if (tipoDuracionSeleccionada === 'fecha') {
        const partes = inputValor.split('-');
        const fechaFormateada = `${partes[2]}/${partes[1]}/${partes[0]}`;
        textoResumen.textContent = `El usuario estara suspendido hasta el ${fechaFormateada}`;
    } else {
        const sufijo = inputValor == 1 ? tipoDuracionSeleccionada.slice(0, -1) : tipoDuracionSeleccionada;
        textoResumen.textContent = `El usuario estara suspendido durante ${inputValor} ${sufijo}`;
    }
}

function confirmarSuspension() {
    if (!usuarioIdASuspender) return;
    const inputValor = document.getElementById('input-duracion').value;
    if (!inputValor) return;

    fetch(`${window.basePath}/api/portalweb/configuracion/usuarios?action=suspender`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            id: usuarioIdASuspender,
            tipo: tipoDuracionSeleccionada,
            valor: inputValor
        })
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showCustomToast('success', '¡Éxito!', 'Usuario suspendido correctamente.');
                cerrarModalSuspender();
                cargarUsuarios();
            } else {
                showCustomToast('error', '¡Error!', data.message);
            }
        })
        .catch(err => console.error("Error al suspender:", err));
}

// =====================================================================
// VALIDACIONES DE FORMULARIO (Documentos, Teléfonos, Usuario, Correo)
// =====================================================================
function configurarValidacionesFormulario() {
    // Campos de Creación
    const selectTipoDoc = document.getElementById('new-tipo-doc');
    const inputNumDoc = document.getElementById('new-num-doc');
    const inputTelefono = document.getElementById('new-telefono');
    const inputCelular = document.getElementById('new-celular');
    const inputUsername = document.getElementById('new-username');
    const inputCorreo = document.getElementById('new-correo');

    // Campos de Edición
    const editTelefono = document.getElementById('edit-telefono');
    const editCelular = document.getElementById('edit-celular');
    const editCorreo = document.getElementById('edit-correo');

    // 1. Función para solo números
    const soloNumeros = function () { this.value = this.value.replace(/\D/g, ''); };

    // 2. Aplicar validaciones a Teléfonos y Celulares (Crear y Editar)
    const telefonos = [inputTelefono, editTelefono];
    telefonos.forEach(tel => {
        if (tel) {
            tel.maxLength = 10;
            tel.addEventListener('input', soloNumeros);
        }
    });

    const celulares = [inputCelular, editCelular];
    celulares.forEach(cel => {
        if (cel) {
            cel.maxLength = 9;
            cel.addEventListener('input', soloNumeros);
        }
    });

    // 3. Validación visual del formato de Correo Electrónico
    const validarCorreoVisual = function (e) {
        const correo = e.target.value.trim();
        const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/; // Regla estándar de correos
        if (correo && !regex.test(correo)) {
            e.target.classList.add('!border-red-500', 'bg-red-50');
        } else {
            e.target.classList.remove('!border-red-500', 'bg-red-50');
        }
    };

    if (inputCorreo) {
        inputCorreo.addEventListener('blur', validarCorreoVisual);
        inputCorreo.addEventListener('input', () => inputCorreo.classList.remove('!border-red-500', 'bg-red-50'));
    }
    if (editCorreo) {
        editCorreo.addEventListener('blur', validarCorreoVisual);
        editCorreo.addEventListener('input', () => editCorreo.classList.remove('!border-red-500', 'bg-red-50'));
    }

    // 4. Lógica dinámica del Tipo de Documento (Creación)
    if (selectTipoDoc && inputNumDoc) {
        inputNumDoc.disabled = true;
        inputNumDoc.classList.add('bg-gray-100', 'cursor-not-allowed');
        inputNumDoc.placeholder = 'Seleccione tipo de documento primero';

        const soloNumEvent = (e) => { e.target.value = e.target.value.replace(/\D/g, ''); };
        const alfaNumEvent = (e) => { e.target.value = e.target.value.replace(/[^a-zA-Z0-9]/g, '').toUpperCase(); };

        selectTipoDoc.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            const nombreDoc = (opt.dataset.nombre || opt.textContent || '').toUpperCase();

            inputNumDoc.value = '';
            inputNumDoc.removeEventListener('input', soloNumEvent);
            inputNumDoc.removeEventListener('input', alfaNumEvent);

            if (!this.value) {
                inputNumDoc.disabled = true;
                inputNumDoc.classList.add('bg-gray-100', 'cursor-not-allowed');
                inputNumDoc.placeholder = 'Seleccione tipo de documento primero';
                return;
            }

            inputNumDoc.disabled = false;
            inputNumDoc.classList.remove('bg-gray-100', 'cursor-not-allowed');

            if (nombreDoc.includes('DNI') || nombreDoc.includes('NACIONAL DE IDENTIDAD')) {
                inputNumDoc.maxLength = 8;
                inputNumDoc.placeholder = '8 dígitos numéricos';
                inputNumDoc.addEventListener('input', soloNumEvent);
            } else if (nombreDoc.includes('RUC') || nombreDoc.includes('CONTRIBUYENTES')) {
                inputNumDoc.maxLength = 11;
                inputNumDoc.placeholder = '11 dígitos numéricos';
                inputNumDoc.addEventListener('input', soloNumEvent);
            } else if (nombreDoc.includes('EXTRANJERÍA') || nombreDoc.includes('PASAPORTE') || nombreDoc.includes('PTP') || nombreDoc.includes('PERMANENCIA')) {
                inputNumDoc.maxLength = 12;
                inputNumDoc.placeholder = 'Máx. 12 caracteres';
                inputNumDoc.addEventListener('input', alfaNumEvent);
            } else if (nombreDoc.includes('TAM') || nombreDoc.includes('ANDINA')) {
                inputNumDoc.removeAttribute('maxLength');
                inputNumDoc.placeholder = 'caracteres alfanuméricos';
                inputNumDoc.addEventListener('input', alfaNumEvent);
            } else {
                inputNumDoc.removeAttribute('maxLength');
                inputNumDoc.placeholder = 'Ingrese número de documento';
                inputNumDoc.addEventListener('input', alfaNumEvent);
            }
        });
    }
}
})();