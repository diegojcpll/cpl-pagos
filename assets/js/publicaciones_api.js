/* =========================================================
   publicaciones_api.js
   ========================================================= */

const PUB_API = '../../api/publicaciones.php';

/* ── Iconos tipo ──────────────────────────────────────────── */
const PUB_ICONOS_TIPO = {
    'Noticias': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/></svg>',
    'Comunicados': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
    'Eventos': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>',
    'Boletines': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/></svg>',
    'Convenios': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>',
    'Cursos': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>',
    'Reconocimiento': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>',
    'Historia y Resena': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13"/></svg>',
    'Mision Vision Valores': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/></svg>',
    'Junta Directiva': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857"/></svg>',
    'Galeria de Decanos': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16"/></svg>',
    'Organigrama': '<svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="5" rx="1"/></svg>',
};

const PUB_EST_ICONS = {
    'publicado': '<svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path stroke-linecap="round" d="M12 6v6l4 2"/></svg>',
    'borrador': '<svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>',
    'programado': '<svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path stroke-linecap="round" d="M12 6v6l4 2"/></svg>',
};

const PUB_EST_LABELS = { publicado: 'Publicado', borrador: 'Borrador', programado: 'Programado' };

/* ── Helpers ──────────────────────────────────────────────── */
const _avatarColors = ['#6d28d9', '#0088FF', '#374151', '#065f46', '#b45309', '#be185d', '#0369a1'];
function _avatarColor(str) {
    let h = 0;
    for (let i = 0; i < (str || '').length; i++) h = str.charCodeAt(i) + ((h << 5) - h);
    return _avatarColors[Math.abs(h) % _avatarColors.length];
}
function _iniciales(nombre) {
    return (nombre || 'AD').split(' ').slice(0, 2).map(w => w[0]).join('').toUpperCase();
}
function _formatFecha(iso) {
    if (!iso) return '—';
    const d = new Date(iso);
    if (isNaN(d)) return '—';
    return d.toLocaleDateString('es-PE', { day: '2-digit', month: 'short', year: 'numeric' });
}
function _escPub(s) {
    return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

/* ── Obtener icono/clase de tipo ─────────────────────────── */
function _tipoInfo(nombre) {
    // Mapeo de nombre BD → clase CSS y key de icono
    const map = {
        'Noticias': { cls: 'noticia', ico: PUB_ICONOS_TIPO['Noticias'] },
        'Comunicados': { cls: 'comunicado', ico: PUB_ICONOS_TIPO['Comunicados'] },
        'Eventos': { cls: 'evento', ico: PUB_ICONOS_TIPO['Eventos'] },
        'Boletines': { cls: 'boletin', ico: PUB_ICONOS_TIPO['Boletines'] },
        'Convenios': { cls: 'convenio', ico: PUB_ICONOS_TIPO['Convenios'] },
        'Cursos': { cls: 'curso', ico: PUB_ICONOS_TIPO['Cursos'] },
        'Reconocimiento': { cls: 'reconocimiento', ico: PUB_ICONOS_TIPO['Reconocimiento'] },
        'Historia y Resena': { cls: 'historia', ico: PUB_ICONOS_TIPO['Historia y Resena'] },
        'Mision Vision Valores': { cls: 'mision', ico: PUB_ICONOS_TIPO['Mision Vision Valores'] },
        'Junta Directiva': { cls: 'junta', ico: PUB_ICONOS_TIPO['Junta Directiva'] },
        'Galeria de Decanos': { cls: 'galeria', ico: PUB_ICONOS_TIPO['Galeria de Decanos'] },
        'Organigrama': { cls: 'organigrama', ico: PUB_ICONOS_TIPO['Organigrama'] },
    };
    return map[nombre] || { cls: 'noticia', ico: '' };
}

/* ── Renderizar fila de tabla ─────────────────────────────── */
function _renderFilaPub(p) {
    const ti = _tipoInfo(p.tipo_nombre);
    const ico_est = PUB_EST_ICONS[p.pub_estado] || '';
    const lbl_est = PUB_EST_LABELS[p.pub_estado] || p.pub_estado;
    const fechaL = _formatFecha(p.pub_fecha_pub || p.pub_created_at);
    const autor = p.autor_nombre || 'Administrador';
    const color = _avatarColor(autor);
    const ini = _iniciales(autor);
    const star = p.pub_destacado == 1
        ? '<svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-amber-400 shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>'
        : '';

    const canEdit = Boolean(publicacionesPermissions?.canEdit);
    const canDuplicate = Boolean(publicacionesPermissions?.canDuplicate);
    const canChangeStatus = Boolean(publicacionesPermissions?.canChangeStatus);
    const canDelete = Boolean(publicacionesPermissions?.canDelete);

    const menuItems = [];
    if (canEdit) {
        menuItems.push(`<div class="dd-item" onclick="pubEditar(${p.pub_id})"><span>Editar</span><svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg></div>`);
    }
    if (canDuplicate) {
        if (menuItems.length) menuItems.push('<div class="dd-sep"></div>');
        menuItems.push(`<div class="dd-item" onclick="cerrarDropsPub();pubDuplicarAPI(${p.pub_id})"><span>Duplicar</span><svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg></div>`);
    }
    if (canChangeStatus) {
        if (menuItems.length) menuItems.push('<div class="dd-sep"></div>');
        menuItems.push(`<div class="dd-item" onclick="cerrarDropsPub();pubCambiarEstadoIndividual(${p.pub_id}, '${p.pub_estado}')"><span>Cambiar estado</span><svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" /></svg></div>`);
    }
    if (canDelete) {
        if (menuItems.length) menuItems.push('<div class="dd-sep"></div>');
        menuItems.push(`<div class="dd-item red" onclick="cerrarDropsPub();pubEliminarAPI(${p.pub_id})"><span>Eliminar</span><svg width="13" height="13" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></div>`);
    }

    const hasActions = menuItems.length > 0;

    return `
    <tr data-id="${p.pub_id}"
        data-titulo="${_escPub((p.pub_titulo || '').toLowerCase())}"
        data-tipo="${_escPub(p.tipo_nombre)}"
        data-estado="${_escPub(p.pub_estado)}"
        data-fecha="${p.pub_fecha_pub || p.pub_created_at || ''}"
        data-vistas="${p.pub_vistas || 0}">

        <td><input type="checkbox" class="pub-row-chk rounded border-gray-300 w-4 h-4" onchange="pubToggleRow(this)"></td>

        <td>
            <div class="flex items-center gap-2">
                ${star}
                <a href="nueva_publicacion.php?id=${p.pub_id}"
                   class="pub-titulo-link font-medium text-gray-800 hover:text-primary transition-colors text-sm">
                    ${_escPub(p.pub_titulo)}
                </a>
            </div>
        </td>

        <td class="col-center">
            <span class="chip-tipo chip-${ti.cls}">${ti.ico} ${_escPub(p.tipo_nombre)}</span>
        </td>

        <td class="col-center">
            <span class="chip chip-${p.pub_estado} pub-estado-chip">
                ${ico_est}
                <span class="chip-label">${lbl_est}</span>
            </span>
        </td>

        <td class="col-center text-gray-500 text-sm">${fechaL}</td>

        <td class="col-autor">
            <div class="autor-inner">
                <span class="avatar" style="background:${color}">${ini}</span>
                <span class="text-sm text-gray-700">${_escPub(autor)}</span>
            </div>
        </td>

        <td class="col-center text-gray-500 text-sm">${p.pub_vistas ? p.pub_vistas.toLocaleString() : '—'}</td>

        <td>
            ${hasActions ? `<div style="position:relative"><button class="btn-dots" onclick="pubAbrirMenu(event, ${p.pub_id})">···</button><div class="dropdown-pub" id="pub-dd-${p.pub_id}">${menuItems.join('')}</div></div>` : ''}
        </td>
    </tr>`;
}

/* ── CARGAR TABLA ─────────────────────────────────────────── */
async function pubCargarTabla() {
    const tbody = document.getElementById('pub-tbody');
    if (!tbody) return;

    tbody.innerHTML = `<tr><td colspan="8" class="px-6 py-10 text-center text-gray-400 text-sm">
        Cargando publicaciones...</td></tr>`;

    try {
        const res = await fetch(PUB_API + '?action=listar');
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg);

        if (json.data.length === 0) {
            tbody.innerHTML = `<tr><td colspan="8" class="px-6 py-10 text-center text-gray-400 text-sm">
                No hay publicaciones aún.</td></tr>`;
            document.getElementById('pub-empty').style.display = 'none';
            return;
        }

        tbody.innerHTML = json.data.map(_renderFilaPub).join('');
        actualizarSelBar();

    } catch (e) {
        tbody.innerHTML = `<tr><td colspan="8" class="px-6 py-8 text-center text-red-400 text-sm">
            Error al cargar: ${e.message}</td></tr>`;
    }
}

/* ── DUPLICAR ─────────────────────────────────────────────── */
async function pubDuplicarAPI(id) {
    if (!publicacionesPermissions?.canDuplicate) {
        return;
    }
    try {
        const res = await fetch(PUB_API + '?action=duplicar', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ pub_id: id })
        });
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg);
        mostrarToast('Publicación duplicada', 'success');
        pubCargarTabla();
    } catch (e) { mostrarToast(e.message, 'danger'); }
}

/* ── ELIMINAR INDIVIDUAL ──────────────────────────────────── */
let _pubIdEliminar = null;
async function pubEliminarAPI(id) {
    if (!publicacionesPermissions?.canDelete) {
        return;
    }
    _pubIdEliminar = id;
    document.getElementById('titulo-modal-eliminar-pub').innerText = 'Eliminar publicación';
    const modal = document.getElementById('modal-eliminar-pub');
    if (modal) modal.classList.remove('hidden');
    modal.style.display = 'flex';

    document.getElementById('btn-confirmar-eliminar-pub').onclick = async function () {
        if (!_pubIdEliminar) return;
        const btn = this;
        const oldHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = 'Eliminando...';

        try {
            const res = await fetch(PUB_API + '?action=eliminar', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ pub_id: _pubIdEliminar })
            });
            const json = await res.json();
            if (!json.ok) throw new Error(json.msg);
            mostrarToast('Publicación eliminada', 'success');
            pubCargarTabla();
            pubCerrarEliminar();
        } catch (e) { mostrarToast(e.message, 'danger'); }
        finally {
            btn.disabled = false;
            btn.innerHTML = oldHtml;
        }
    };
}

/* ── ELIMINAR MÚLTIPLE ────────────────────────────────────── */
async function pubEliminarSelAPI() {
    if (!publicacionesPermissions?.canDelete) {
        return;
    }
    const ids = Array.from(document.querySelectorAll('.pub-row-chk:checked'))
        .map(cb => parseInt(cb.closest('tr').dataset.id)).filter(Boolean);
    if (!ids.length) return;

    _pubIdEliminar = 'multiple'; // Special flag for multiple deletion
    document.getElementById('titulo-modal-eliminar-pub').innerText = `Eliminar ${ids.length} publicación(es)`;
    const modal = document.getElementById('modal-eliminar-pub');
    if (modal) modal.classList.remove('hidden');
    modal.style.display = 'flex';

    document.getElementById('btn-confirmar-eliminar-pub').onclick = async function () {
        const btn = this;
        const oldHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = 'Eliminando...';

        try {
            const res = await fetch(PUB_API + '?action=eliminar_multiple', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ids })
            });
            const json = await res.json();
            if (!json.ok) throw new Error(json.msg);
            mostrarToast(json.msg, 'success');
            pubDeselAll();
            pubCargarTabla();
            pubCerrarEliminar();
        } catch (e) { mostrarToast(e.message, 'danger'); }
        finally {
            btn.disabled = false;
            btn.innerHTML = oldHtml;
        }
    };
}

function pubCerrarEliminar() {
    const modal = document.getElementById('modal-eliminar-pub');
    if (modal) {
        modal.classList.add('hidden');
        modal.style.display = 'none';
    }
    _pubIdEliminar = null;
}

/* ── ESTADOS ─────────────────────────────────────────────── */

let _pubEstadoData = null;

async function pubCambiarEstadoIndividual(id, estadoActual) {
    if (!publicacionesPermissions?.canChangeStatus) {
        return;
    }
    _pubEstadoData = { tipo: 'individual', id: id };

    document.getElementById('titulo-modal-estado-pub').innerText = 'Cambiar estado';
    const select = document.getElementById('select-modal-estado-pub');
    if (select) select.value = estadoActual;

    const modal = document.getElementById('modal-estado-pub');
    if (modal) {
        modal.classList.remove('hidden');
        modal.style.display = 'flex';
    }
}

window.pubCambiarEstadoSelAPI = async function () {
    if (!publicacionesPermissions?.canChangeStatus) {
        return;
    }
    const nuevo = cselectGetValue('cs-sel-estado');
    if (!nuevo) return;

    const ids = Array.from(document.querySelectorAll('.pub-row-chk:checked'))
        .map(cb => parseInt(cb.closest('tr').dataset.id)).filter(Boolean);
    if (!ids.length) return;

    const labels = { publicado: 'Publicado', borrador: 'Borrador', programado: 'Programado' };

    _pubIdEliminar = 'estado-multiple';
    _pubEstadoData = { tipo: 'multiple', ids: ids, estado: nuevo };

    document.getElementById('titulo-modal-estado-masivo').innerText = `¿Cambiar estado a "${labels[nuevo]}" en ${ids.length} publicación(es)?`;

    const iconContainer = document.getElementById('icon-estado-masivo-container');
    const iconSvg = document.getElementById('icon-estado-masivo');
    const confirmBtn = document.getElementById('btn-confirmar-estado-masivo-pub');

    if (nuevo === 'publicado') {
        iconContainer.className = 'w-10 h-10 rounded-full flex items-center justify-center shrink-0 bg-green-100';
        iconSvg.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />';
        iconSvg.className.baseVal = 'w-5 h-5 text-green-500';
        confirmBtn.className = 'px-4 py-2 text-sm font-medium text-white bg-green-600 rounded-lg hover:bg-green-700 transition-colors';
        confirmBtn.innerText = 'Publicar';
    } else {
        iconContainer.className = 'w-10 h-10 rounded-full flex items-center justify-center shrink-0 bg-gray-100';
        iconSvg.innerHTML = '<path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />';
        iconSvg.className.baseVal = 'w-5 h-5 text-gray-500';
        confirmBtn.className = 'px-4 py-2 text-sm font-medium text-white bg-gray-600 rounded-lg hover:bg-gray-700 transition-colors';
        confirmBtn.innerText = 'Cambiar a Borrador';
    }

    const modal = document.getElementById('modal-estado-masivo-pub');
    if (modal) {
        modal.classList.remove('hidden');
        modal.style.display = 'flex';
    }

    document.getElementById('btn-confirmar-estado-masivo-pub').onclick = async function () {
        const btn = this;
        const oldHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = 'Guardando...';

        try {
            const res = await fetch(PUB_API + '?action=cambiar_estado_multiple', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ids: _pubEstadoData.ids, estado: _pubEstadoData.estado })
            });
            const json = await res.json();
            if (!json.ok) throw new Error(json.msg);
            mostrarToast(json.msg || 'Estado actualizado ✓', 'success');
            pubDeselAll();
            pubCargarTabla();
            pubCerrarEstadoMasivo();
            cselectSetValue('cs-sel-estado', '');
        } catch (e) {
            mostrarToast('Error: ' + e.message, 'danger');
        } finally {
            btn.disabled = false;
            btn.innerHTML = oldHtml;
        }
    };
}

function pubCerrarEstadoMasivo() {
    const modal = document.getElementById('modal-estado-masivo-pub');
    if (modal) {
        modal.classList.add('hidden');
        modal.style.display = 'none';
    }
    _pubEstadoData = null;
}

function pubCerrarModalEstadoCustom() {
    const modal = document.getElementById('modal-estado-pub');
    if (modal) {
        modal.classList.add('hidden');
        modal.style.display = 'none';
    }
    _pubEstadoData = null;
}

/* ── INIT ─────────────────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', function () {

    // Cargar tabla al iniciar
    if (document.getElementById('pub-tbody')) {
        pubCargarTabla();
    }

    // Reemplazar botón eliminar masivo con la versión API
    const btnElimSel = document.querySelector('[onclick="pubEliminarSel()"]');
    if (btnElimSel) btnElimSel.setAttribute('onclick', 'pubEliminarSelAPI()');

    // Reemplazar el botón "Guardar cambio de estado" del modal por la versión API
    const btnGuardarEstadoPub = document.getElementById('btn-confirmar-estado-pub');
    if (btnGuardarEstadoPub) {
        btnGuardarEstadoPub.onclick = async function () {
            if (!_pubEstadoData) return;
            const nuevoEstado = document.getElementById('select-modal-estado-pub').value;
            if (nuevoEstado === 'programado') return; // disabled

            const btn = this;
            const oldHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = 'Guardando...';

            try {
                const res = await fetch(PUB_API + '?action=cambiar_estado_multiple', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ ids: [_pubEstadoData.id], estado: nuevoEstado })
                });
                const json = await res.json();
                if (!json.ok) throw new Error(json.msg);
                mostrarToast('Estado actualizado ✓', 'success');
                pubCargarTabla();
                pubCerrarModalEstadoCustom();
            } catch (e) {
                mostrarToast(e.message, 'danger');
            } finally {
                btn.disabled = false;
                btn.innerHTML = oldHtml;
            }
        };
    }

    // Override the dropdown cselect change behavior logic for state
    const csSelEstado = document.getElementById('cs-sel-estado');
    if (csSelEstado) {
        cselectInit('cs-sel-estado', [
            { value: '', label: 'Cambiar estado…' },
            { value: 'publicado', label: 'Publicar' },
            { value: 'borrador', label: 'Mover a borrador' },
            { value: 'programado', label: 'Programado (Propuesta - No disponible)', disabled: true },
        ], '', pubCambiarEstadoSelAPI);
    }

});
