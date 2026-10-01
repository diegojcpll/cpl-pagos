// --- VARIABLES DE PAGINACIÓN DE USUARIOS ---
let usuariosData = [];
let currentUsuariosPage = 1;
const usuariosPerPage = 5; // x por página

// --- EVENTOS DE PAGINACIÓN ---
document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('usuarios-prev-page')?.addEventListener('click', () => {
        if (currentUsuariosPage > 1) {
            currentUsuariosPage--;
            renderUsuariosTabla();
        }
    });

    document.getElementById('usuarios-next-page')?.addEventListener('click', () => {
        const maxPages = Math.ceil(usuariosData.length / usuariosPerPage);
        if (currentUsuariosPage < maxPages) {
            currentUsuariosPage++;
            renderUsuariosTabla();
        }
    });
});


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
// ANIMACIÓN DE SELECTS (Filtros)
// =====================================================================
function inicializarSelectsAnimados() {
    const selects = document.querySelectorAll('.select-animado');

    selects.forEach(select => {
        // Interceptamos el clic antes de que actúe el navegador
        select.addEventListener('mousedown', function (e) {
            if (document.activeElement === this) {
                e.preventDefault();
                this.blur();
            }
        });

        // Al abrirse (ganar el foco) -> Flecha arriba y roja
        select.addEventListener('focus', function () {
            const icon = this.nextElementSibling;
            if (icon && icon.tagName.toLowerCase() === 'i') {
                icon.classList.add('-rotate-180', 'text-[#C90000]');
                icon.classList.remove('text-gray-400');
            }
        });

        // Al cerrarse (perder el foco) -> Flecha abajo y gris
        select.addEventListener('blur', function () {
            const icon = this.nextElementSibling;
            if (icon && icon.tagName.toLowerCase() === 'i') {
                icon.classList.remove('-rotate-180', 'text-[#C90000]');
                icon.classList.add('text-gray-400');
            }
        });

        // Al cambiar de opción -> Forzamos el cierre visual
        select.addEventListener('change', function () {
            this.blur();
        });
    });
}

// =====================================================================
// LÓGICA DE MENÚS (3 PUNTOS Y DROPDOWNS)
// =====================================================================

// Cierra absolutamente todos los menús desplegables
function cerrarMenus() {
    document.querySelectorAll('.menu-opciones, .menu-select').forEach(menu => {
        menu.classList.add('hidden');
    });
}

// Abrir/Cerrar menú de 3 puntos
function toggleMenuTresPuntos(event) {

    event.stopPropagation();

    const botonClickeado = event.currentTarget;
    const menuCorrespondiente = botonClickeado.nextElementSibling;

    document.querySelectorAll('.menu-opciones').forEach(m => {
        if (m !== menuCorrespondiente) {
            m.classList.add('hidden');
        }
    });

    menuCorrespondiente.classList.toggle('hidden');

    setTimeout(() => {
        if (!menuCorrespondiente.classList.contains('hidden')) {
            posicionarMenuDinamicamente(botonClickeado, menuCorrespondiente);
        }
    }, 0);
}

function posicionarMenuDinamicamente(boton, menu) {
    const rect = boton.getBoundingClientRect();
    const menuHeight = 160; // Altura estimada realista del menú de acciones
    const espacioArriba = rect.top;
    const espacioAbajo = window.innerHeight - rect.bottom;

    menu.classList.remove('bottom-full', 'mb-2', 'top-full', 'mt-2');

    // Priorizar abrir hacia abajo, y abrir hacia arriba solo si abajo no hay espacio y arriba sí
    // if (espacioAbajo >= menuHeight) {
    //     menu.classList.add('top-full', 'mt-2');
    // } 
    // else 
    if (espacioArriba > menuHeight) {
        menu.classList.add('bottom-full', 'mb-2');
    } else {
        // Fallback: abrir hacia abajo
        menu.classList.add('top-full', 'mt-2');
    }

    // Forzar alineación a la derecha del botón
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
        return `<span class="${base} ${style}">${rol}</span>`;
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

// Abrir/Cerrar Dropdown custom "Todos los Estados"
function toggleSelectDropdown(event) {
    event.stopPropagation();
    const boton = event.currentTarget;
    const menu = boton.nextElementSibling;
    menu.classList.toggle('hidden');
}

// Listener Global: Si haces clic en cualquier parte fuera de los menús, se cierran
document.addEventListener('click', function (event) {
    const dentroDelMenu = event.target.closest('.menu-opciones');
    const dentroDelContenedor = event.target.closest('.relative');

    // Solo cierra si está fuera TANTO del menú como del contenedor
    if (!dentroDelMenu && !dentroDelContenedor) {
        cerrarMenus();
    }
});


// =====================================================================
// LÓGICA MODAL: CREAR NUEVO USUARIO
// =====================================================================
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

    const modal = document.getElementById('modal-nuevo-usuario');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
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

    fetch('../../api/usuarios.php?action=crear', {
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
                cerrarModalNuevoUsuario();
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

function cerrarModalNuevoUsuario() {
    const modal = document.getElementById('modal-nuevo-usuario');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function cerrarModalEditar() {
    const modal = document.getElementById('modal-editar-usuario');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
    restablecerCampoContrasenaEdit();
    window.filaEditando = null;
}

function mostrarCampoContrasenaEdit() {
    const container = document.getElementById('edit-contrasena-container');
    const btnContainer = document.getElementById('edit-btn-cambiar-contrasena-container');
    if (container) container.classList.remove('hidden');
    if (btnContainer) btnContainer.classList.add('hidden');
}

function restablecerCampoContrasenaEdit() {
    const container = document.getElementById('edit-contrasena-container');
    const btnContainer = document.getElementById('edit-btn-cambiar-contrasena-container');
    const input = document.getElementById('edit-contrasena');
    if (container) container.classList.add('hidden');
    if (btnContainer) btnContainer.classList.remove('hidden');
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
    document.getElementById('edit-roles-dropdown').classList.toggle('hidden');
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
    if (dropdownEdit && !dropdownEdit.classList.contains('hidden') && !dropdownEdit.contains(event.target) && !botonEdit.contains(event.target)) {
        dropdownEdit.classList.add('hidden');
    }
});

// --- Lógica Principal de Edición ---
async function editarUsuario(e, usu_id) {
    e.preventDefault(); e.stopPropagation(); cerrarMenus();

    try {
        // 1. Obtener datos del usuario desde la BD
        const response = await fetch(`../../api/usuarios.php?action=obtener&id=${usu_id}`);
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
            const resProv = await fetch(`../../api/usuarios.php?action=provincias&dep=${encodeURIComponent(user.ubigeo_dep)}`);
            const dataProv = await resProv.json();
            dataProv.data.forEach(p => provSelect.innerHTML += `<option value="${p.ubigeo_prov}">${p.ubigeo_prov}</option>`);
            provSelect.value = user.ubigeo_prov || '';

            if (user.ubigeo_prov) {
                // Cargar Distritos
                const resDist = await fetch(`../../api/usuarios.php?action=distritos&dep=${encodeURIComponent(user.ubigeo_dep)}&prov=${encodeURIComponent(user.ubigeo_prov)}`);
                const dataDist = await resDist.json();
                dataDist.data.forEach(d => distSelect.innerHTML += `<option value="${d.ubigeo_id}">${d.ubigeo_dis}</option>`);
                distSelect.value = user.ubigeo_id || '';
            }
        }

        // Mostrar Modal
        const modal = document.getElementById('modal-editar-usuario');
        modal.classList.remove('hidden');
        modal.classList.add('flex');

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

    fetch('../../api/usuarios.php?action=editar', {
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

function cerrarModalEditar() {
    const modal = document.getElementById('modal-editar-usuario');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
}

async function verDetallesUsuario(e, usu_id) {
    if (e) {
        e.preventDefault();
        e.stopPropagation();
    }
    cerrarMenus();

    try {
        const response = await fetch(`../../api/usuarios.php?action=obtener&id=${usu_id}`);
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
            estadoHtml = `<span class="inline-flex items-center px-2.5 py-1 rounded-full text-[12px] font-medium bg-green-100 text-green-800">Activo</span>`;
        } else if (estadoVal === 2) {
            let fechaFormateada = 'Indefinida';
            if (user.usu_suspension_fin) {
                const partes = user.usu_suspension_fin.split('-');
                if (partes.length === 3) fechaFormateada = `${partes[2]}/${partes[1]}/${partes[0]}`;
            }
            estadoHtml = `<span class="inline-flex items-center px-2.5 py-1 rounded-full text-[12px] font-medium bg-red-100 text-red-800" title="Suspendido hasta ${fechaFormateada}">Suspendido hasta ${fechaFormateada}</span>`;
        } else {
            estadoHtml = `<span class="inline-flex items-center px-2.5 py-1 rounded-full text-[12px] font-medium bg-gray-100 text-gray-800">Inactivo</span>`;
        }
        chipsContainer.innerHTML += estadoHtml;

        const firstRole = (user.cargos_detalles && user.cargos_detalles[0]) ? user.cargos_detalles[0].cargo_nombre : 'SIN ROL';
        const roleHtml = `<span class="inline-flex items-center px-2.5 py-1 rounded-full text-[12px] font-semibold bg-blue-100 text-blue-800 uppercase ml-2">${firstRole}</span>`;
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
                rolesListContainer.innerHTML += `
                    <span class="inline-flex items-center px-2 py-1 rounded text-[11px] font-bold bg-[#e0f2fe] text-[#0369a1] uppercase">
                        ${c.cargo_nombre}
                    </span>
                `;
            });
        } else {
            rolesListContainer.innerHTML = '<span class="text-gray-400 italic text-[12px]">Sin cargos</span>';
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
        modal.classList.remove('hidden');
        modal.classList.add('flex');

    } catch (error) {
        console.error('Error al ver usuario:', error);
        showCustomToast('error', '¡Error!', 'Error al obtener los detalles del usuario.');
    }
}

function cerrarModalVerUsuario() {
    const modal = document.getElementById('modal-ver-usuario');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
}

function cambiarContrasena(e) {
    e.preventDefault();
    e.stopPropagation();
    cerrarMenus();
    //Implementar cambiar contraseña
    console.log('Cambiar contraseña');
}

function cambiarEstadoUsuario(e, id, nuevoEstado) {
    e.preventDefault(); e.stopPropagation(); cerrarMenus();

    fetch('../../api/usuarios.php?action=cambiar_estado', {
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

function eliminarUsuario(e, id, nombreUsuario) {
    e.preventDefault(); e.stopPropagation(); cerrarMenus();

    // Reemplazamos el confirm() nativo por showConfirmAction
    showConfirmAction(`¿Deseas eliminar permanentemente al usuario ${nombreUsuario}?`, async () => {
        try {
            const res = await fetch('../../api/usuarios.php?action=eliminar', {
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

// Cerrar modales con la tecla Escape
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        cerrarModalNuevoUsuario();
        cerrarModalSuspender();
        cerrarMenus();
        const modalEditar = document.getElementById('modal-editar-usuario');
        if (modalEditar) modalEditar.classList.add('hidden');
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
    fetch('../../api/usuarios.php?action=opciones')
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
                    tipoDocSelect.innerHTML += `<option value="${tipo.tipo_dociden_id}" data-nombre="${nombre}" data-abrev="${abrev}">${nombre}</option>`;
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
                    nacionalidadSelect.innerHTML += `<option value="${nac.nac_nombre}">${nac.nac_nombre}</option>`;
                });

                // Cargar departamentos
                const deptoSelect = document.getElementById('new-departamento');
                deptoSelect.innerHTML = '<option value="">Seleccionar</option>';
                data.departamentos.forEach(dep => {
                    deptoSelect.innerHTML += `<option value="${dep.ubigeo_dep}">${dep.ubigeo_dep}</option>`;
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
                        filtroRolSelect.innerHTML += `<option value="${cargo.cargo_nombre}">${cargo.cargo_nombre}</option>`;
                    });
                }

                const editDeptoSelect = document.getElementById('edit-departamento');
                if (editDeptoSelect) {
                    editDeptoSelect.innerHTML = '<option value="">Seleccionar</option>';
                    data.departamentos.forEach(dep => editDeptoSelect.innerHTML += `<option value="${dep.ubigeo_dep}">${dep.ubigeo_dep}</option>`);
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

        fetch(`../../api/usuarios.php?action=provincias&dep=${encodeURIComponent(depto)}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    data.data.forEach(prov => {
                        provSelect.innerHTML += `<option value="${prov.ubigeo_prov}">${prov.ubigeo_prov}</option>`;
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

        fetch(`../../api/usuarios.php?action=distritos&dep=${encodeURIComponent(depto)}&prov=${encodeURIComponent(prov)}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    data.data.forEach(dist => {
                        distSelect.innerHTML += `<option value="${dist.ubigeo_id}">${dist.ubigeo_dis}</option>`;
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


function cargarUsuarios() {
    const tbody = document.getElementById('tabla-usuarios-body');
    if (!tbody) return;

    const q = document.getElementById('filtro-busqueda')?.value.trim() || '';
    const rol = document.getElementById('filtro-rol')?.value || '';
    const estado = document.getElementById('filtro-estado')?.value || '';

    const url = `../../api/usuarios.php?action=listar&q=${encodeURIComponent(q)}&rol=${encodeURIComponent(rol)}&estado=${encodeURIComponent(estado)}&_t=${Date.now()}`;

    fetch(url)
        .then(response => response.json())
        .then(data => {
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

    // Lógica de "corte" de 5 en 5
    const start = (currentUsuariosPage - 1) * usuariosPerPage;
    const end = start + usuariosPerPage;
    const paginatedUsers = usuariosData.slice(start, end);

    const columnsCount = userPermissions.canAnyAction ? 6 : 5;
    if (paginatedUsers.length === 0) {
        tbody.innerHTML = `<tr><td colspan="${columnsCount}" class="px-6 py-8 text-center text-gray-400 text-[14px]">No hay usuarios para mostrar</td></tr>`;
    } else {
        paginatedUsers.forEach(user => {
            const nombreCompleto = `${user.per_nombres} ${user.per_ape_paterno} ${user.per_ape_materno}`.trim();
            const iniciales = ((user.per_nombres[0] || '') + (user.per_ape_paterno[0] || '')).toUpperCase();

            // --- Lógica del Estado ---
            const estadoVal = parseInt(user.usu_estado);
            let estadoHtml = '';
            let accionEstadoTexto = 'Activar';
            let accionEstadoColor = 'text-green-600 hover:bg-green-50';
            let nuevoEstadoVal = 1;

            if (estadoVal === 1) {
                // ACTIVO
                estadoHtml = `<span class="inline-flex items-center justify-center px-3 py-1.5 rounded-full text-[13px] font-medium" style="background: var(--chip-active); color: var(--chip-active-text);">Activo</span>`;
                accionEstadoTexto = 'Deshabilitar';
                accionEstadoColor = 'text-orange-600 hover:bg-orange-50';
                nuevoEstadoVal = 0;

            } else if (estadoVal === 2) {
                // SUSPENDIDO
                let fechaFormateada = 'Indefinida';
                if (user.usu_suspension_fin) {
                    const partes = user.usu_suspension_fin.split('-');
                    if (partes.length === 3) fechaFormateada = `${partes[2]}/${partes[1]}/${partes[0]}`;
                }

                estadoHtml = `
                            <div class="flex flex-col items-start">
                                <span class="inline-flex items-center justify-center px-3 py-1.5 rounded-full text-[13px] font-medium" style="background: var(--chip-error); color: var(--chip-error-text);">Suspendido</span>
                                <span class="text-[11px] text-gray-500 mt-1 ml-1">Hasta ${fechaFormateada}</span>
                            </div>`;
                // Si está suspendido, el botón del menú debe permitir "Activar"
                accionEstadoTexto = 'Activar';
                accionEstadoColor = 'text-green-600 hover:bg-green-50';
                nuevoEstadoVal = 1;

            } else {
                // INACTIVO
                estadoHtml = `<span class="inline-flex items-center justify-center px-3 py-1.5 rounded-full text-[13px] font-medium" style="background: var(--chip-inactive); color: var(--chip-inactive-text);">Inactivo</span>`;
                accionEstadoTexto = 'Activar';
                accionEstadoColor = 'text-green-600 hover:bg-green-50';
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
                menuOpcionesHTML += '<button class="opcion-menu text-gray-700 hover:bg-gray-50" onclick="editarUsuario(event, ' + user.usu_id + ')"><svg class="w-4 h-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>Editar</button>';
            }

            // SOLO mostramos estas opciones si NO es el usuario actual
            if (!esUsuarioActual) {
                if (userPermissions.canDisable) {
                    const iconDisable = nuevoEstadoVal === 1
                        ? '<svg class="w-4 h-4 text-green-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>'
                        : '<svg class="w-4 h-4 text-orange-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" /></svg>';
                    menuOpcionesHTML += '<button class="opcion-menu ' + accionEstadoColor + '" onclick="cambiarEstadoUsuario(event, ' + user.usu_id + ', ' + nuevoEstadoVal + ')">' + iconDisable + accionEstadoTexto + '</button>';
                }

                if (userPermissions.canSuspend) {
                    menuOpcionesHTML += '<button class="opcion-menu text-red-600 hover:bg-red-50" onclick="abrirModalSuspender(event, ' + user.usu_id + ', \'' + nombreCompleto + '\')"><svg class="w-4 h-4 text-red-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" /></svg>Suspender</button>';
                }

                if ((userPermissions.canEdit || userPermissions.canDisable || userPermissions.canSuspend) && userPermissions.canDelete) {
                    menuOpcionesHTML += '<div class="border-t border-gray-100 my-1"></div>';
                }

                if (userPermissions.canDelete) {
                    menuOpcionesHTML += '<button class="opcion-menu text-red-600 hover:bg-red-50" onclick="eliminarUsuario(event, ' + user.usu_id + ', \'' + nombreCompleto + '\')"><svg class="w-4 h-4 text-red-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>Eliminar</button>';
                }
            }

            const filaHTML = `
                    <tr class="border-b border-gray-100 hover:bg-gray-50/50 transition-colors">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full flex items-center justify-center text-[13px] font-bold bg-[#e0f2fe] text-[#0284c7] flex-shrink-0">
                                    ${iniciales}
                                </div>
                                <div class="flex flex-col">
                                    <span class="font-medium text-gray-900 text-[14px]">${nombreCompleto}</span>
                                    <div class="flex flex-col md:flex-row md:items-center md:gap-1.5">
                                        <span class="text-gray-500 text-[13px]">${user.per_email}</span>
                                        <span class="hidden md:inline text-gray-300">•</span>
                                        <span class="text-gray-400 text-[12px] font-semibold">Usuario: ${user.usu_nombre_usuario}</span>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-[14px] text-gray-700 font-medium">${docNumero}</td>
                        <td class="px-6 py-4">
                            <div class="flex items-center">
                                ${rolesHtml}
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            ${estadoHtml}
                        </td>
                        <td class="px-6 py-4 text-[14px] text-gray-500">${ultimoAccesoTexto}</td>
                        ${userPermissions.canAnyAction ? `
                        <td class="px-6 py-4 text-center whitespace-nowrap">
                            <div class="flex items-center justify-center gap-2">
                                <button type="button" onclick="verDetallesUsuario(event, ${user.usu_id})" class="w-8 h-8 inline-flex items-center justify-center rounded-full bg-gray-100 text-gray-500 hover:bg-gray-200 hover:text-gray-700 transition-colors" title="Ver detalles">
                                    <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </button>
                                <div class="relative inline-block text-left" style="position: relative;">
                                    <button type="button" onclick="toggleMenuTresPuntos(event)" class="w-8 h-8 inline-flex items-center justify-center rounded-full bg-gray-200 text-gray-600 hover:bg-gray-300 transition-colors">
                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 8c1.1 0 2-.9 2-2s-.9-2-2-2-2 .9-2 2 .9 2 2 2zm0 2c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2zm0 6c-1.1 0-2 .9-2 2s.9 2 2 2 2-.9 2-2-.9-2-2-2z"/></svg>
                                    </button>
                                    <div class="menu-opciones hidden absolute right-0 top-full mt-2 w-48 bg-white border border-gray-200 rounded-xl shadow-xl z-50 py-1.5 text-left flex flex-col min-w-[170px]">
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

    // Actualizar Textos y Estado de Botones de Paginación
    const textoTop = document.getElementById('text-resultados-top');
    const textoPaginacion = document.getElementById('usuarios-pagination-text');
    const btnAnterior = document.getElementById('usuarios-prev-page');
    const btnSiguiente = document.getElementById('usuarios-next-page');

    if (textoTop) {
        textoTop.textContent = `${usuariosData.length} usuarios encontrados`;
    }

    if (textoPaginacion) {
        const startDisplay = usuariosData.length === 0 ? 0 : start + 1;
        const endDisplay = Math.min(end, usuariosData.length);
        textoPaginacion.textContent = `Mostrando ${startDisplay}-${endDisplay} de ${usuariosData.length} usuarios`;
    }

    if (btnAnterior) {
        btnAnterior.disabled = currentUsuariosPage === 1;
    }

    if (btnSiguiente) {
        btnSiguiente.disabled = end >= usuariosData.length;
    }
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
document.addEventListener('DOMContentLoaded', function () {
    cargarOpciones();
    inicializarFiltros();
    cargarUsuarios();

    document.getElementById('new-departamento').addEventListener('change', cargarProvincias);
    document.getElementById('new-provincia').addEventListener('change', cargarDistritos);

    inicializarSelectsAnimados();

    configurarValidacionesFormulario();
});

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

document.addEventListener('DOMContentLoaded', () => {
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

    if (btnExportarUsuarios) {
        btnExportarUsuarios.addEventListener('click', exportarExcel);
    }

    document.getElementById('edit-departamento').addEventListener('change', async function () {
        const dep = this.value;
        const provSelect = document.getElementById('edit-provincia');
        provSelect.innerHTML = '<option value="">Provincia</option>';
        document.getElementById('edit-distrito').innerHTML = '<option value="">Distrito</option>';
        if (!dep) return;
        const res = await fetch(`../../api/usuarios.php?action=provincias&dep=${encodeURIComponent(dep)}`);
        const data = await res.json();
        data.data.forEach(p => provSelect.innerHTML += `<option value="${p.ubigeo_prov}">${p.ubigeo_prov}</option>`);
    });

    document.getElementById('edit-provincia').addEventListener('change', async function () {
        const dep = document.getElementById('edit-departamento').value;
        const prov = this.value;
        const distSelect = document.getElementById('edit-distrito');
        distSelect.innerHTML = '<option value="">Distrito</option>';
        if (!prov) return;
        const res = await fetch(`../../api/usuarios.php?action=distritos&dep=${encodeURIComponent(dep)}&prov=${encodeURIComponent(prov)}`);
        const data = await res.json();
        data.data.forEach(d => distSelect.innerHTML += `<option value="${d.ubigeo_id}">${d.ubigeo_dis}</option>`);
    });
});


// 1. Mostrar/Ocultar el dropdown personalizado de Roles
function toggleRolesDropdown(e) {
    e.stopPropagation();
    document.getElementById('roles-dropdown').classList.toggle('hidden');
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
    if (dropdown && !dropdown.classList.contains('hidden')) {
        if (!dropdown.contains(event.target) && !boton.contains(event.target)) {
            dropdown.classList.add('hidden');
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
    window.location.href = `../../api/usuarios.php?action=exportar&q=${encodeURIComponent(q)}&rol=${encodeURIComponent(rol)}&estado=${encodeURIComponent(estado)}`;
}


// =====================================================================
// LÓGICA MODAL: SUSPENDER USUARIO
// =====================================================================
let usuarioIdASuspender = null;
let tipoDuracionSeleccionada = 'dias';

function abrirModalSuspender(event, id, nombreUsuario) {
    if (event) { event.preventDefault(); event.stopPropagation(); }
    cerrarMenus();

    usuarioIdASuspender = id;
    document.getElementById('suspension-nombre').textContent = nombreUsuario;

    // Resetear al estado por defecto
    document.getElementById('input-duracion').value = '7';
    seleccionarDuracion(document.querySelector('.btn-duracion'), 'dias');

    const modal = document.getElementById('modal-suspender');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function cerrarModalSuspender() {
    const modal = document.getElementById('modal-suspender');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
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

    fetch('../../api/usuarios.php?action=suspender', {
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