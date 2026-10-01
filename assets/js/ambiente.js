// =====================================================================
// LÓGICA DE MENÚS
// =====================================================================

function cerrarMenus() {
    document.querySelectorAll('.menu-opciones, .menu-select').forEach(menu => {
        menu.classList.add('hidden');
    });
}

function toggleMenuTresPuntos(event) {
    event.stopPropagation();

    const boton = event.currentTarget;
    const menu = boton.nextElementSibling;

    document.querySelectorAll('.menu-opciones').forEach(m => {
        if (m !== menu) m.classList.add('hidden');
    });

    if (menu) {
        menu.classList.toggle('hidden');

        setTimeout(() => {
            if (!menu.classList.contains('hidden')) {
                posicionarMenuDinamicamente(boton, menu);
            }
        }, 0);
    }
}

function posicionarMenuDinamicamente(boton, menu) {
    const rect = boton.getBoundingClientRect();
    const menuHeight = 200;

    menu.classList.remove('bottom-full', 'mb-2', 'top-full', 'mt-2');

    if (rect.top > menuHeight) {
        menu.classList.add('bottom-full', 'mb-2');
    } else {
        menu.classList.add('top-full', 'mt-2');
    }
}

function toggleSelectDropdown(event) {
    event.stopPropagation();

    const menu = event.currentTarget.nextElementSibling;
    if (!menu) return;

    document.querySelectorAll('.menu-select').forEach(m => {
        if (m !== menu) m.classList.add('hidden');
    });

    menu.classList.toggle('hidden');
}

document.addEventListener('click', function (event) {
    if (!event.target.closest('.menu-opciones') && !event.target.closest('.relative')) {
        cerrarMenus();
    }
});

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        cerrarModalNuevoAmbiente();
        cerrarModalEditar();
        cerrarMenus();
        cerrarToastAmbiente();
    }
});


// =====================================================================
// UTILIDADES
// =====================================================================

function obtenerFilaAmbiente(event) {
    return event.target.closest('tr[data-id]');
}

function actualizarContador() {
    const filas = document.querySelectorAll('tbody tr[data-id]');
    const visibles = [...filas].filter(fila => fila.style.display !== 'none').length;
    const total = filas.length;

    const texto = document.getElementById('texto-paginacion');
    if (texto) {
        texto.textContent = total === 0
            ? 'Mostrando 0-0 de 0 ambientes'
            : `Mostrando 1-${visibles} de ${total} ambientes`;
    }

    const contador = document.getElementById('contador-ambientes');
    if (contador) {
        contador.textContent = `${total} ambientes registrados`;
    }
}

function buildChipEstado(estado) {
    if (parseInt(estado, 10) === 1) {
        return `<span class="chip-estado chip-activo">Activo</span>`;
    }

    return `<span class="chip-estado chip-inactivo">Mantenimiento</span>`;
}

function actualizarTextoBotonEstado(fila) {
    const esActivo = !!fila.querySelector('.chip-activo');
    const spanTexto = fila.querySelector('.texto-btn-estado');

    if (spanTexto) {
        spanTexto.textContent = esActivo ? 'Desactivar' : 'Activar';
    }
}

function esRutaImagenValida(ruta) {
    if (ruta === '') return true;

    return /^\/?[a-zA-Z0-9_\-\/.]+\.(jpg|jpeg|png|webp)$/i.test(ruta);
}

async function postFormData(url, formData) {
    const response = await fetch(url, {
        method: 'POST',
        body: formData
    });

    const text = await response.text();

    try {
        return JSON.parse(text);
    } catch (error) {
        console.error('Respuesta no JSON:', text);
        return {
            success: false,
            message: 'La respuesta del servidor no es válida.'
        };
    }
}


// =====================================================================
// BÚSQUEDA Y FILTRO
// =====================================================================

let filtroEstadoActual = 'todos';

function buscarAmbientes() {
    const input = document.querySelector('input[placeholder*="Buscar"]');
    const termino = input ? input.value.toLowerCase().trim() : '';
    const filas = document.querySelectorAll('tbody tr[data-id]');
    let visibles = 0;

    filas.forEach(fila => {
        const nombre = fila.querySelector('.nombre-ambiente')?.textContent.toLowerCase() || '';
        const chipActivo = fila.querySelector('.chip-activo');
        const chipInactivo = fila.querySelector('.chip-inactivo');

        const coincideTexto = !termino || nombre.includes(termino);

        let coincideEstado = true;

        if (filtroEstadoActual === 'activo') {
            coincideEstado = !!chipActivo;
        }

        if (filtroEstadoActual === 'inactivo') {
            coincideEstado = !!chipInactivo;
        }

        const visible = coincideTexto && coincideEstado;
        fila.style.display = visible ? '' : 'none';

        if (visible) visibles++;
    });

    const texto = document.getElementById('texto-paginacion');
    const total = filas.length;

    if (texto) {
        texto.textContent = total === 0
            ? 'Mostrando 0-0 de 0 ambientes'
            : `Mostrando 1-${visibles} de ${total} ambientes`;
    }
}

function filtrarPorEstado(estado, opcionClickeada) {
    filtroEstadoActual = estado;

    const label = document.getElementById('label-filtro-estado');

    if (label) {
        label.textContent = opcionClickeada.textContent.trim().split('\n')[0].trim();
    }

    document.querySelectorAll('.menu-select > div').forEach(op => {
        op.classList.remove('bg-green-700', 'text-white');
        op.classList.add('text-gray-700');

        const check = op.querySelector('.icono-check');
        if (check) check.classList.add('hidden');
    });

    opcionClickeada.classList.add('bg-green-700', 'text-white');
    opcionClickeada.classList.remove('text-gray-700');

    const checkActivo = opcionClickeada.querySelector('.icono-check');
    if (checkActivo) checkActivo.classList.remove('hidden');

    cerrarMenus();
    buscarAmbientes();
}


// =====================================================================
// ERRORES NUEVO
// =====================================================================

function limpiarErroresNuevoAmbiente() {
    const campos = [
        'new-nombre',
        'new-capacidad',
        'new-precio',
        'new-imagen',
        'new-estado'
    ];

    campos.forEach(id => {
        const input = document.getElementById(id);
        const error = document.getElementById(`error-${id}`);

        if (input) input.classList.remove('is-invalid');

        if (error) {
            error.classList.remove('is-visible');
            error.textContent = '';
        }
    });
}

function mostrarErrorNuevoAmbiente(id, mensaje) {
    const input = document.getElementById(id);
    const error = document.getElementById(`error-${id}`);

    if (input) input.classList.add('is-invalid');

    if (error) {
        error.textContent = mensaje;
        error.classList.add('is-visible');
    }
}

function limpiarFormularioNuevoAmbiente() {
    ['new-nombre', 'new-capacidad', 'new-precio', 'new-imagen'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.value = '';
    });

    const estado = document.getElementById('new-estado');
    if (estado) estado.value = '1';
}

function validarNuevoAmbiente() {
    limpiarErroresNuevoAmbiente();

    const nombre = document.getElementById('new-nombre')?.value.trim() || '';
    const capacidad = document.getElementById('new-capacidad')?.value.trim() || '';
    const precio = document.getElementById('new-precio')?.value.trim() || '';
    const imagen = document.getElementById('new-imagen')?.value.trim() || '';

    let valido = true;

    if (nombre === '') {
        mostrarErrorNuevoAmbiente('new-nombre', 'El nombre del ambiente es obligatorio');
        valido = false;
    } else if (nombre.length < 3) {
        mostrarErrorNuevoAmbiente('new-nombre', 'El nombre debe tener al menos 3 caracteres');
        valido = false;
    } else if (!/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/.test(nombre)) {
        mostrarErrorNuevoAmbiente('new-nombre', 'Este campo no admite caracteres numéricos o especiales');
        valido = false;
    }

    if (capacidad === '') {
        mostrarErrorNuevoAmbiente('new-capacidad', 'La capacidad es obligatoria');
        valido = false;
    } else if (parseInt(capacidad, 10) < 1) {
        mostrarErrorNuevoAmbiente('new-capacidad', 'La capacidad debe ser al menos 1 persona');
        valido = false;
    }

    if (precio === '') {
        mostrarErrorNuevoAmbiente('new-precio', 'El precio base es obligatorio');
        valido = false;
    } else if (parseFloat(precio) < 0) {
        mostrarErrorNuevoAmbiente('new-precio', 'El precio base no puede ser negativo');
        valido = false;
    }

    if (!esRutaImagenValida(imagen)) {
        mostrarErrorNuevoAmbiente('new-imagen', 'La ruta debe terminar en .jpg, .jpeg, .png o .webp');
        valido = false;
    }

    return valido;
}


// =====================================================================
// NUEVO AMBIENTE
// =====================================================================

function abrirModalNuevoAmbiente() {
    if (!ambientesPermissions?.canCreate) {
        mostrarToastAmbiente('error', 'No tienes permisos para crear ambientes.');
        return;
    }

    const modal = document.getElementById('modal-nuevo-ambiente');
    if (!modal) return;

    limpiarFormularioNuevoAmbiente();
    limpiarErroresNuevoAmbiente();

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function cerrarModalNuevoAmbiente() {
    const modal = document.getElementById('modal-nuevo-ambiente');
    if (!modal) return;

    modal.classList.add('hidden');
    modal.classList.remove('flex');

    limpiarFormularioNuevoAmbiente();
    limpiarErroresNuevoAmbiente();
}

async function crearNuevoAmbiente() {
    if (!validarNuevoAmbiente()) return;

    if (!window.ambienteRoutes || !window.ambienteRoutes.guardar) {
        mostrarErrorNuevoAmbiente('new-nombre', 'No está configurada la ruta para guardar ambientes');
        return;
    }

    const formData = new FormData();
    formData.append('amb_nombre', document.getElementById('new-nombre').value.trim());
    formData.append('amb_capacidad', document.getElementById('new-capacidad').value.trim());
    formData.append('amb_precio_base', document.getElementById('new-precio').value.trim());
    formData.append('amb_imagen', document.getElementById('new-imagen').value.trim());
    formData.append('amb_estado', document.getElementById('new-estado').value);

    try {
        const data = await postFormData(window.ambienteRoutes.guardar, formData);

        if (!data.success) {
            mostrarErrorNuevoAmbiente('new-nombre', data.message || 'No se pudo guardar el ambiente');
            return;
        }

        cerrarModalNuevoAmbiente();
        mostrarToastAmbiente('success', data.message || 'Ambiente registrado correctamente.');

        setTimeout(() => window.location.reload(), 1200);
    } catch (error) {
        console.error(error);
        mostrarErrorNuevoAmbiente('new-nombre', 'Error de conexión al guardar el ambiente');
    }
}


// =====================================================================
// ERRORES EDITAR
// =====================================================================

function limpiarErroresEditarAmbiente() {
    const campos = [
        'edit-nombre',
        'edit-capacidad',
        'edit-precio',
        'edit-imagen',
        'edit-estado'
    ];

    campos.forEach(id => {
        const input = document.getElementById(id);
        const error = document.getElementById(`error-${id}`);

        if (input) input.classList.remove('is-invalid');

        if (error) {
            error.classList.remove('is-visible');
            error.textContent = '';
        }
    });
}

function mostrarErrorEditarAmbiente(id, mensaje) {
    const input = document.getElementById(id);
    const error = document.getElementById(`error-${id}`);

    if (input) input.classList.add('is-invalid');

    if (error) {
        error.textContent = mensaje;
        error.classList.add('is-visible');
    }
}

function validarEditarAmbiente() {
    limpiarErroresEditarAmbiente();

    const nombre = document.getElementById('edit-nombre')?.value.trim() || '';
    const capacidad = document.getElementById('edit-capacidad')?.value.trim() || '';
    const precio = document.getElementById('edit-precio')?.value.trim() || '';
    const imagen = document.getElementById('edit-imagen')?.value.trim() || '';

    let valido = true;

    if (nombre === '') {
        mostrarErrorEditarAmbiente('edit-nombre', 'El nombre del ambiente es obligatorio');
        valido = false;
    } else if (nombre.length < 3) {
        mostrarErrorEditarAmbiente('edit-nombre', 'El nombre debe tener al menos 3 caracteres');
        valido = false;
    } else if (!/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/.test(nombre)) {
        mostrarErrorEditarAmbiente('edit-nombre', 'Este campo no admite caracteres numéricos o especiales');
        valido = false;
    }

    if (capacidad === '') {
        mostrarErrorEditarAmbiente('edit-capacidad', 'La capacidad es obligatoria');
        valido = false;
    } else if (parseInt(capacidad, 10) < 1) {
        mostrarErrorEditarAmbiente('edit-capacidad', 'La capacidad debe ser al menos 1 persona');
        valido = false;
    }

    if (precio === '') {
        mostrarErrorEditarAmbiente('edit-precio', 'El precio base es obligatorio');
        valido = false;
    } else if (parseFloat(precio) < 0) {
        mostrarErrorEditarAmbiente('edit-precio', 'El precio base no puede ser negativo');
        valido = false;
    }

    if (imagen !== '' && !esRutaImagenValida(imagen)) {
        mostrarErrorEditarAmbiente('edit-imagen', 'La ruta debe terminar en .jpg, .jpeg, .png o .webp');
        valido = false;
    }

    return valido;
}


// =====================================================================
// EDITAR AMBIENTE
// =====================================================================

window.filaEditando = null;

function editarAmbiente(event) {
    if (!ambientesPermissions?.canEdit) {
        mostrarToastAmbiente('error', 'No tienes permisos para editar ambientes.');
        return;
    }

    event.preventDefault();
    event.stopPropagation();

    cerrarMenus();
    limpiarErroresEditarAmbiente();

    const fila = obtenerFilaAmbiente(event);
    if (!fila) return;

    window.filaEditando = fila;

    const id = fila.dataset.id || '';
    const nombre = fila.querySelector('.nombre-ambiente')?.textContent.trim() || '';
    const capacidad = fila.querySelector('td:nth-child(2)')?.textContent.replace(/\D/g, '').trim() || '';
    const precioRaw = fila.querySelector('.precio-ambiente')?.textContent.replace('S/', '').trim() || '';
    const esActivo = !!fila.querySelector('.chip-activo');
    const imgEl = fila.querySelector('img');

    document.getElementById('edit-id').value = id;
    document.getElementById('edit-nombre').value = nombre;
    document.getElementById('edit-capacidad').value = capacidad;
    document.getElementById('edit-precio').value = precioRaw;
    document.getElementById('edit-imagen').value = imgEl ? imgEl.getAttribute('src') : '';
    document.getElementById('edit-estado').value = esActivo ? '1' : '0';

    const modal = document.getElementById('modal-editar-ambiente');

    if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }
}

function cerrarModalEditar() {
    const modal = document.getElementById('modal-editar-ambiente');

    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    limpiarErroresEditarAmbiente();
    window.filaEditando = null;
}

async function guardarEdicionAmbiente() {
    if (!validarEditarAmbiente()) return;

    const id = document.getElementById('edit-id').value;

    if (!id) {
        mostrarErrorEditarAmbiente('edit-nombre', 'No se encontró el ID del ambiente');
        return;
    }

    if (!window.ambienteRoutes || !window.ambienteRoutes.actualizar) {
        mostrarErrorEditarAmbiente('edit-nombre', 'No está configurada la ruta para actualizar ambientes');
        return;
    }

    const formData = new FormData();
    formData.append('id', id);
    formData.append('nombre', document.getElementById('edit-nombre').value.trim());
    formData.append('capacidad', document.getElementById('edit-capacidad').value.trim());
    formData.append('precio_base', document.getElementById('edit-precio').value.trim());
    formData.append('ruta_imagen', document.getElementById('edit-imagen').value.trim());
    formData.append('estado', document.getElementById('edit-estado').value);

    try {
        const data = await postFormData(window.ambienteRoutes.actualizar, formData);

        if (!data.success) {
            mostrarErrorEditarAmbiente('edit-nombre', data.message || 'No se pudo actualizar el ambiente');
            return;
        }

        cerrarModalEditar();
        mostrarToastAmbiente('success', data.message || 'Ambiente actualizado correctamente.');

        setTimeout(() => window.location.reload(), 1200);
    } catch (error) {
        console.error(error);
        mostrarErrorEditarAmbiente('edit-nombre', 'Error de conexión al actualizar el ambiente');
    }
}


// =====================================================================
// ACTIVAR / DESACTIVAR AMBIENTE EN BD
// =====================================================================

async function toggleEstadoAmbiente(event) {
    if (!ambientesPermissions?.canDisable) {
        mostrarToastAmbiente('error', 'No tienes permisos para cambiar el estado de ambientes.');
        return;
    }

    event.preventDefault();
    event.stopPropagation();

    cerrarMenus();

    const fila = obtenerFilaAmbiente(event);
    if (!fila) return;

    if (!window.ambienteRoutes || !window.ambienteRoutes.estado) {
        mostrarToastAmbiente('error', 'No está configurada la ruta para cambiar estado.');
        return;
    }

    const id = fila.dataset.id;
    const esActivo = !!fila.querySelector('.chip-activo');
    const nuevoEstado = esActivo ? 0 : 1;

    const formData = new FormData();
    formData.append('id', id);
    formData.append('estado', nuevoEstado);

    try {
        const data = await postFormData(window.ambienteRoutes.estado, formData);

        if (!data.success) {
            mostrarToastAmbiente('error', data.message || 'No se pudo cambiar el estado.');
            return;
        }

        const contenedorEstado = fila.querySelector('.contenedor-estado');

        if (contenedorEstado) {
            contenedorEstado.innerHTML = buildChipEstado(nuevoEstado);
        }

        actualizarTextoBotonEstado(fila);
        buscarAmbientes();

        mostrarToastAmbiente(
            'success',
            nuevoEstado === 1
                ? 'Ambiente activado correctamente.'
                : 'Ambiente desactivado correctamente.'
        );
    } catch (error) {
        console.error(error);
        mostrarToastAmbiente('error', 'Error de conexión al cambiar el estado.');
    }
}


// =====================================================================
// ELIMINAR AMBIENTE EN BD
// =====================================================================

function eliminarAmbiente(event) {
    if (!ambientesPermissions?.canDelete) {
        mostrarToastAmbiente('error', 'No tienes permisos para eliminar ambientes.');
        return;
    }

    event.preventDefault();
    event.stopPropagation();

    cerrarMenus();

    const fila = obtenerFilaAmbiente(event);
    if (!fila) return;

    const id = fila.dataset.id;
    const nombre = fila.querySelector('.nombre-ambiente')?.textContent.trim() || 'este ambiente';

    if (!window.ambienteRoutes || !window.ambienteRoutes.eliminar) {
        mostrarToastAmbiente('error', 'No está configurada la ruta para eliminar ambientes.');
        return;
    }

    mostrarToastAmbiente(
        'error',
        `El ambiente "${nombre}" se eliminará de forma definitiva.`,
        async function () {
            const formData = new FormData();
            formData.append('id', id);

            try {
                const data = await postFormData(window.ambienteRoutes.eliminar, formData);

                if (!data.success) {
                    mostrarToastAmbiente('error', data.message || 'No se pudo eliminar el ambiente.');
                    return;
                }

                fila.style.transition = 'opacity 0.3s ease';
                fila.style.opacity = '0';

                setTimeout(() => {
                    fila.remove();
                    actualizarContador();
                    buscarAmbientes();
                    mostrarToastAmbiente('success', data.message || 'Ambiente eliminado correctamente.');
                }, 300);
            } catch (error) {
                console.error(error);
                mostrarToastAmbiente('error', 'Error de conexión al eliminar el ambiente.');
            }
        }
    );
}


// =====================================================================
// TOAST AMBIENTE
// =====================================================================

function mostrarToastAmbiente(tipo = 'success', mensaje = 'Operación realizada correctamente.', accionConfirmar = null) {
    let toast = document.getElementById('ambienteToast');

    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'ambienteToast';
        toast.className = 'ambiente-toast';
        document.body.appendChild(toast);
    }

    const config = {
        success: {
            title: '¡Éxito!',
            icon: 'fa-solid fa-circle-check',
            className: 'ambiente-toast--success',
            buttonText: 'Aceptar',
            buttonIcon: 'fa-solid fa-check'
        },
        error: {
            title: '¡Cuidado!',
            icon: 'fa-solid fa-triangle-exclamation',
            className: 'ambiente-toast--error',
            buttonText: accionConfirmar ? 'Eliminar' : 'Aceptar',
            buttonIcon: accionConfirmar ? 'fa-regular fa-trash-can' : 'fa-solid fa-check'
        },
        warning: {
            title: '¡Cuidado!',
            icon: 'fa-solid fa-triangle-exclamation',
            className: 'ambiente-toast--warning',
            buttonText: 'Aceptar',
            buttonIcon: 'fa-solid fa-check'
        }
    };

    const current = config[tipo] || config.success;

    toast.className = `ambiente-toast ${current.className}`;
    toast.innerHTML = `
        <div class="ambiente-toast__icon">
            <i class="${current.icon}"></i>
        </div>

        <div class="ambiente-toast__content">
            <p class="ambiente-toast__title">${current.title}</p>
            <p class="ambiente-toast__message">${mensaje}</p>

            <button type="button" class="ambiente-toast__button">
                <i class="${current.buttonIcon}"></i>
                ${current.buttonText}
            </button>
        </div>
    `;

    const button = toast.querySelector('.ambiente-toast__button');

    if (button) {
        button.onclick = function () {
            cerrarToastAmbiente();

            if (typeof accionConfirmar === 'function') {
                accionConfirmar();
            }
        };
    }

    requestAnimationFrame(() => {
        toast.classList.add('is-visible');
    });

    clearTimeout(toast.timer);

    if (!accionConfirmar) {
        toast.timer = setTimeout(() => {
            cerrarToastAmbiente();
        }, 2600);
    }
}

function cerrarToastAmbiente() {
    const toast = document.getElementById('ambienteToast');

    if (!toast) return;

    toast.classList.remove('is-visible');
}


// =====================================================================
// INICIALIZACIÓN
// =====================================================================

document.addEventListener('DOMContentLoaded', function () {
    const inputBusqueda = document.querySelector('input[placeholder*="Buscar"]');

    if (inputBusqueda) {
        inputBusqueda.addEventListener('input', buscarAmbientes);
    }

    document.querySelectorAll('#modal-nuevo-ambiente input, #modal-nuevo-ambiente select').forEach(input => {
        input.addEventListener('input', () => limpiarErrorCampo(input));
        input.addEventListener('change', () => limpiarErrorCampo(input));
    });

    document.querySelectorAll('#modal-editar-ambiente input, #modal-editar-ambiente select').forEach(input => {
        input.addEventListener('input', () => limpiarErrorCampo(input));
        input.addEventListener('change', () => limpiarErrorCampo(input));
    });

    document.querySelectorAll('tbody tr[data-id]').forEach(fila => {
        actualizarTextoBotonEstado(fila);
    });

    actualizarContador();
});

function limpiarErrorCampo(input) {
    input.classList.remove('is-invalid');

    const error = document.getElementById(`error-${input.id}`);

    if (error) {
        error.classList.remove('is-visible');
        error.textContent = '';
    }
}


// =====================================================================
// EXPONER FUNCIONES GLOBALES PARA ONCLICK DEL PHP
// =====================================================================

window.cerrarMenus = cerrarMenus;
window.toggleMenuTresPuntos = toggleMenuTresPuntos;
window.toggleSelectDropdown = toggleSelectDropdown;

window.buscarAmbientes = buscarAmbientes;
window.filtrarPorEstado = filtrarPorEstado;

window.abrirModalNuevoAmbiente = abrirModalNuevoAmbiente;
window.cerrarModalNuevoAmbiente = cerrarModalNuevoAmbiente;
window.crearNuevoAmbiente = crearNuevoAmbiente;

window.editarAmbiente = editarAmbiente;
window.cerrarModalEditar = cerrarModalEditar;
window.guardarEdicionAmbiente = guardarEdicionAmbiente;

window.toggleEstadoAmbiente = toggleEstadoAmbiente;
window.eliminarAmbiente = eliminarAmbiente;

window.mostrarToastAmbiente = mostrarToastAmbiente;
window.cerrarToastAmbiente = cerrarToastAmbiente;