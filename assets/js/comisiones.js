//    COMISIONES — comisiones.js

const COM_API = '../../api/comisiones.php';

/* ── Estado ─────────────────────────────────────── */
let _comData = [];   // datos en memoria, poblados desde la BD real por comCargarTabla()
let _comNextId = 1;
let _comDelId = null;
let _comFiltroEstado = '';

/* ── Escape HTML ────────────────────────────────── */
function _comEsc(s) {
    return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

/* ── Toast ──────────────────────────────────────── */
function comToast(msg, ok = true) {
    const el = document.getElementById('com-toast');
    const msg_el = document.getElementById('com-toast-msg');
    if (!el || !msg_el) return;
    msg_el.textContent = msg;
    el.className = `fixed bottom-6 right-6 z-50 flex items-center gap-3 text-white text-sm px-4 py-3 rounded-xl shadow-xl ${ok ? 'bg-gray-900' : 'bg-red-600'}`;
    el.classList.remove('hidden');
    setTimeout(() => el.classList.add('hidden'), 3000);
}

/* ── Filtrar ────────────────────────────────────── */
function comFiltrar() {
    const q = (document.getElementById('com-search')?.value || '').toLowerCase().trim();
    const estado = _comFiltroEstado;

    const filas = document.querySelectorAll('#com-tbody tr[data-id]');
    let visibles = 0;

    filas.forEach(tr => {
        const nombre = (tr.dataset.nombre || '').toLowerCase();
        const trEstado = tr.dataset.activo || '';
        const okQ = !q || nombre.includes(q);
        const okEstado = estado === '' || trEstado === estado;
        const visible = okQ && okEstado;
        tr.style.display = visible ? '' : 'none';
        if (visible) visibles++;
    });

    const empty = document.getElementById('com-empty');
    if (empty) empty.classList.toggle('hidden', visibles > 0);
    _comActualizarBadge(visibles);
}

function _comActualizarBadge(n) {
    const badge = document.getElementById('com-count-badge');
    if (badge) badge.textContent = n + ' comisión' + (n !== 1 ? 'es' : '');
}

/* ── cselect simple ─────────────────────────────── */
function comToggleCselect(id) {
    const el = document.getElementById(id);
    if (!el) return;
    const isOpen = el.classList.contains('open');
    document.querySelectorAll('.com-cselect.open').forEach(c => c.classList.remove('open'));
    if (!isOpen) el.classList.add('open');
}
function comSetCselect(id, val, label, optEl) {
    const el = document.getElementById(id);
    if (!el) return;
    const span = el.querySelector(`#${id}-val`);
    if (span) span.textContent = label;
    el.querySelectorAll('.com-cselect-opt').forEach(o => o.classList.remove('selected'));
    optEl.classList.add('selected');
    el.classList.remove('open');
    if (id === 'csel-com-estado') _comFiltroEstado = val;
}
document.addEventListener('click', e => {
    if (!e.target.closest('.com-cselect')) {
        document.querySelectorAll('.com-cselect.open').forEach(c => c.classList.remove('open'));
    }
});

/* ── Toggle Switches ────────────────────────────── */
function _comInitToggles() {
    document.querySelectorAll('.com-toggle-input').forEach(inp => {
        _comUpdateToggleLabel(inp);
    });
}
document.addEventListener('change', function (e) {
    if (e.target.classList.contains('com-toggle-input')) {
        _comUpdateToggleLabel(e.target);
    }
});
function _comUpdateToggleLabel(inp) {
    const lblSpan = document.getElementById(inp.id + '-lbl');
    if (lblSpan) {
        lblSpan.textContent = inp.checked ? 'Activo' : 'Inactivo';
        lblSpan.className = inp.checked 
            ? 'text-xs font-semibold text-red-600' 
            : 'text-xs font-semibold text-gray-400';
    }
}

/* ── Icono preview ──────────────────────────────── */
function comPreviewIcon(input) {
    const file = input.files && input.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function (e) {
        const wrap = document.getElementById('com-icon-preview');
        if (wrap) {
            wrap.innerHTML = `<img src="${e.target.result}" alt="icono" style="width:100%;height:100%;object-fit:cover;border-radius:10px;">`;
            wrap.dataset.src = e.target.result;
        }
    };
    reader.readAsDataURL(file);
}

function _comResetIconPreview(src) {
    const wrap = document.getElementById('com-icon-preview');
    if (!wrap) return;
    if (src) {
        wrap.innerHTML = `<img src="${src}" alt="icono" style="width:100%;height:100%;object-fit:cover;border-radius:10px;">`;
        wrap.dataset.src = src;
    } else {
        wrap.innerHTML = `
            <div class="com-icon-placeholder">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
                <span style="font-size:11px;color:#9ca3af;margin-top:4px;text-align:center;line-height:1.3">Subir icono</span>
            </div>`;
        wrap.dataset.src = '';
    }
    const inp = document.getElementById('com-icon-input');
    if (inp) inp.value = '';
}

/* ── Funciones dinámicas ────────────────────────── */
function comAgregarFuncion(texto = '') {
    const lista = document.getElementById('com-funciones-lista');
    const vacio = document.getElementById('com-funciones-vacio');
    if (!lista) return;
    if (vacio) vacio.style.display = 'none';

    const div = document.createElement('div');
    div.className = 'com-funcion-item';
    div.innerHTML = `
        <svg xmlns="http://www.w3.org/2000/svg" style="width:14px;height:14px;color:#9ca3af;flex-shrink:0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
        </svg>
        <input type="text" value="${_comEsc(texto)}" placeholder="Ej: Promover el cumplimiento del código de ética..." />
        <button type="button" class="com-funcion-del" onclick="comEliminarFuncion(this)">
            <svg xmlns="http://www.w3.org/2000/svg" style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>`;
    lista.appendChild(div);
}

function comEliminarFuncion(btn) {
    const item = btn.closest('.com-funcion-item');
    if (item) item.remove();
    const lista = document.getElementById('com-funciones-lista');
    const vacio = document.getElementById('com-funciones-vacio');
    if (lista && lista.children.length === 0 && vacio) vacio.style.display = '';
}

function _comGetFunciones() {
    return Array.from(document.querySelectorAll('#com-funciones-lista .com-funcion-item input'))
        .map(inp => inp.value.trim())
        .filter(v => v !== '');
}

/* ── Modal abrir / cerrar ───────────────────────── */
function _comNormalizar(c) {
    return {
        id: Number(c.com_id ?? c.id),
        titulo: c.com_titulo ?? c.titulo ?? '',
        responsable: c.com_responsable ?? c.responsable ?? '',
        desc: c.com_descripcion ?? c.desc ?? '',
        icono: c.com_icono ?? c.icono ?? '',
        orden: Number(c.com_orden ?? c.orden) || 1,
        activo: (c.com_activo ?? c.activo) == 1 || (c.com_activo ?? c.activo) === true,
        funciones: (c.funciones || []).map(f => typeof f === 'string' ? f : (f.cf_texto ?? '')),
    };
}

async function _comObtenerParaEditar(id) {
    const idNum = Number(id);
    const enMemoria = _comData.find(c => Number(c.id) === idNum);

    try {
        const res = await fetch(COM_API + '?action=obtener&id=' + encodeURIComponent(idNum));
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg || 'No se pudo obtener la comisión');
        return _comNormalizar(json.data);
    } catch (e) {
        if (enMemoria) return enMemoria;
        throw e;
    }
}

async function comAbrirModal(id) {
    const modal = document.getElementById('com-modal');
    if (!modal) return;

    // Reset
    document.getElementById('com-edit-id').value = '';
    document.getElementById('com-modal-titulo').textContent = 'Nueva comisión';
    document.getElementById('com-modal-subtitulo').textContent = 'Completa los datos de la comisión institucional';
    //document.getElementById('com-btn-txt').textContent = 'Aceptar';
    const btnTxt = document.getElementById('com-btn-txt');
    if (btnTxt) btnTxt.textContent = 'Aceptar';
    document.getElementById('com-inp-titulo').value = '';
    document.getElementById('com-inp-responsable').value = '';
    document.getElementById('com-inp-desc').value = '';
    document.getElementById('com-inp-orden').value = _comData.length + 1;
    const togActivoNew = document.getElementById('com-tog-activo');
    if (togActivoNew) togActivoNew.checked = true;
    document.getElementById('com-funciones-lista').innerHTML = '';
    document.getElementById('com-funciones-vacio').style.display = '';
    document.getElementById('com-err-titulo')?.classList.add('hidden');
    _comResetIconPreview(null);
    _comInitToggles();

    // Si se pasa id, cargar datos para editar
    if (id !== undefined) {
        try {
            const com = await _comObtenerParaEditar(id);
            document.getElementById('com-edit-id').value = com.id;
            document.getElementById('com-modal-titulo').textContent = 'Editar comisión';
            document.getElementById('com-modal-subtitulo').textContent = 'Modifica los datos de la comisión';
            // document.getElementById('com-btn-txt').textContent = 'Guardar cambios';
            const btnTxtEdit = document.getElementById('com-btn-txt');
            if (btnTxtEdit) btnTxtEdit.textContent = 'Guardar cambios';
            document.getElementById('com-inp-titulo').value = com.titulo || '';
            document.getElementById('com-inp-responsable').value = com.responsable || '';
            document.getElementById('com-inp-desc').value = com.desc || '';
            document.getElementById('com-inp-orden').value = com.orden || 1;
            const togActivo = document.getElementById('com-tog-activo');
            if (togActivo) togActivo.checked = com.activo !== false;
            document.getElementById('com-funciones-lista').innerHTML = '';
            (com.funciones || []).forEach(f => comAgregarFuncion(f));
            if ((com.funciones || []).length > 0) {
                document.getElementById('com-funciones-vacio').style.display = 'none';
            }
            _comResetIconPreview(com.icono || null);
            _comInitToggles();
        } catch (e) {
            console.error(e);
            comToast('Error cargando comisión: ' + e.message, false);
            return;
        }
    }

    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
    setTimeout(() => document.getElementById('com-inp-titulo')?.focus(), 100);
}

function comCerrarModal() {
    document.getElementById('com-modal')?.classList.remove('active');
    document.body.style.overflow = '';
}
function comCerrarModalFuera(e) {
    if (e.target === document.getElementById('com-modal')) comCerrarModal();
}

/* ── Guardar ────────────────────────────────────── */
async function comGuardar() {
    const titulo = document.getElementById('com-inp-titulo')?.value.trim();
    if (!titulo) {
        document.getElementById('com-err-titulo')?.classList.remove('hidden');
        document.getElementById('com-inp-titulo')?.focus();
        return;
    }

    const editId = document.getElementById('com-edit-id')?.value;
    const iconInput = document.getElementById('com-icon-input');
    const tieneNuevoIcono = iconInput && iconInput.files && iconInput.files[0];
    const togActivo = document.getElementById('com-tog-activo');
    const activo = togActivo ? (togActivo.checked ? 1 : 0) : 1;

    const btn = document.getElementById('com-btn-guardar');
    const txt = document.getElementById('com-btn-txt');
    if (btn) btn.disabled = true;
    if (txt) txt.textContent = 'Guardando...';

    try {
        let res, json;

        if (tieneNuevoIcono) {
            // Con archivo: usar FormData
            const fd = new FormData();
            if (editId) fd.append('com_id', editId);
            fd.append('com_titulo', titulo);
            fd.append('com_responsable', document.getElementById('com-inp-responsable')?.value.trim() || '');
            fd.append('com_descripcion', document.getElementById('com-inp-desc')?.value.trim() || '');
            fd.append('com_orden', document.getElementById('com-inp-orden')?.value || '1');
            fd.append('com_activo', activo);
            fd.append('com_icono_file', iconInput.files[0]);
            const funciones = _comGetFunciones();
            funciones.forEach((f, i) => fd.append(`funciones[${i}]`, f));

            res = await fetch(COM_API + '?action=' + (editId ? 'editar' : 'crear'), { method: 'POST', body: fd });
        } else {
            // Sin archivo nuevo: JSON normal
            const obj = {
                com_titulo: titulo,
                com_responsable: document.getElementById('com-inp-responsable')?.value.trim() || '',
                com_descripcion: document.getElementById('com-inp-desc')?.value.trim() || '',
                com_orden: parseInt(document.getElementById('com-inp-orden')?.value) || 1,
                com_activo: activo,
                funciones: _comGetFunciones(),
            };
            if (editId) obj.com_id = editId;

            res = await fetch(COM_API + '?action=' + (editId ? 'editar' : 'crear'), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(obj),
            });
        }

        json = await res.json();
        if (!json.ok) throw new Error(json.msg);

        comToast(json.msg);
        comCerrarModal();
        comCargarTabla();

    } catch (e) {
        console.error(e);
        comToast(e.message, false);
    } finally {
        if (btn) btn.disabled = false;
        if (txt) txt.textContent = editId ? 'Guardar cambios' : 'Aceptar';
    }
}

/* ── Eliminar ───────────────────────────────────── */
function comPedirEliminar(id) {
    // El título se busca en memoria (igual que comVerDetalle) en vez de
    // pasarlo como argumento del onclick: _comEsc() no escapaba comillas
    // simples, así que un título con una comilla dentro rompía el string
    // de JavaScript del atributo onclick y permitía inyectar código
    // arbitrario que se ejecutaba con el clic de cualquier admin.
    const com = _comData.find(c => Number(c.id) === Number(id));
    const titulo = (com && com.titulo) || '';

    _comDelId = id;
    const txt = document.getElementById('com-del-txt');
    if (txt) txt.textContent = `¿Eliminar la comisión "${titulo}"?`;
    document.getElementById('com-modal-del')?.classList.add('active');
    document.body.style.overflow = 'hidden';
    // Cerrar dropdown si estaba abierto
    _comCerrarDropdowns();
}
function comCerrarDel() {
    document.getElementById('com-modal-del')?.classList.remove('active');
    document.body.style.overflow = '';
    _comDelId = null;
}

document.addEventListener('DOMContentLoaded', function () {
    const btnDel = document.getElementById('com-btn-confirmar-del');
    if (btnDel) {
        btnDel.addEventListener('click', function () {
            if (_comDelId === null) return;

            // Bloquear botón para evitar doble clic
            btnDel.disabled = true;
            btnDel.textContent = 'Eliminando...';

            fetch(COM_API + '?action=eliminar', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ com_id: _comDelId })
            })
                .then(r => r.json())
                .then(json => {
                    if (!json.ok) throw new Error(json.msg);

                    comToast(json.msg);
                    comCerrarDel();
                    comCargarTabla(); // Recargamos la tabla desde la BD para estar seguros
                })
                .catch(e => {
                    console.error(e);
                    comToast('Error: ' + e.message, false);
                })
                .finally(() => {
                    btnDel.disabled = false;
                    btnDel.textContent = 'Eliminar';
                });
        });
    }
});

/* ── Cambiar estado ─────────────────────────────── */
function comCambiarEstado(id) {
    fetch(COM_API + '?action=cambiar_estado', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ com_id: id })
    })
        .then(r => r.json())
        .then(json => {
            if (!json.ok) throw new Error(json.msg);
            comToast(json.activo ? 'Comisión activada' : 'Comisión desactivada');
            _comCerrarDropdowns();
            comCargarTabla(); // Refrescar vista
        })
        .catch(e => comToast(e.message, false));
}

/* ── Ver detalle ────────────────────────────────── */
function comVerDetalle(id) {
    const com = _comData.find(c => Number(c.id) === Number(id));
    if (!com) return;
    _comCerrarDropdowns();

    const iconWrap = document.getElementById('com-ver-icon');
    if (iconWrap) {
        if (com.icono) {
            iconWrap.innerHTML = `<img src="${_comEsc(com.icono)}" alt="icono" style="width:48px;height:48px;object-fit:cover;border-radius:10px;">`;
        } else {
            iconWrap.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>`;
        }
    }

    const tituloEl = document.getElementById('com-ver-titulo');
    if (tituloEl) tituloEl.textContent = com.titulo || '';

    const respEl = document.getElementById('com-ver-responsable');
    if (respEl) respEl.textContent = com.responsable ? `Responsable: ${com.responsable}` : '';

    const descWrap = document.getElementById('com-ver-desc-wrap');
    const descEl = document.getElementById('com-ver-desc');
    if (descEl) descEl.textContent = com.desc || '';
    if (descWrap) descWrap.style.display = com.desc ? '' : 'none';

    const funcLista = document.getElementById('com-ver-funciones');
    const sinFunc = document.getElementById('com-ver-sin-func');
    if (funcLista) {
        if (com.funciones && com.funciones.length > 0) {
            funcLista.innerHTML = com.funciones.map(f =>
                `<li>${_comEsc(f)}</li>`
            ).join('');
            if (sinFunc) sinFunc.classList.add('hidden');
        } else {
            funcLista.innerHTML = '';
            if (sinFunc) sinFunc.classList.remove('hidden');
        }
    }

    document.getElementById('com-modal-ver')?.classList.add('active');
    document.body.style.overflow = 'hidden';
}
function comCerrarVer() {
    document.getElementById('com-modal-ver')?.classList.remove('active');
    document.body.style.overflow = '';
}

/* ── Dropdown tres puntos ───────────────────────── */
function comToggleDropdown(btn, id) {
    const dd = document.getElementById('com-dd-' + id);
    if (!dd) return;
    const isOpen = dd.classList.contains('open');
    _comCerrarDropdowns();
    if (!isOpen) dd.classList.add('open');
}
function _comCerrarDropdowns() {
    document.querySelectorAll('.com-dropdown.open').forEach(d => d.classList.remove('open'));
}
document.addEventListener('click', e => {
    if (!e.target.closest('.com-dots-btn') && !e.target.closest('.com-dropdown')) {
        _comCerrarDropdowns();
    }
});

/* ── Validación de permisos ─────────────────────── */
function _comHasPermission(action) {
    if (!window._comPermisos) return false;
    return window._comPermisos[action] || false;
}

/* ── Render tabla ───────────────────────────────── */
function comRenderTabla() {
    const tbody = document.getElementById('com-tbody');
    const empty = document.getElementById('com-empty');
    if (!tbody) return;

    const q = (document.getElementById('com-search')?.value || '').toLowerCase().trim();
    const estado = _comFiltroEstado;

    const filtrados = _comData.filter(c => {
        const okQ = !q || (c.titulo || '').toLowerCase().includes(q);
        const okEstado = estado === '' || String(c.activo ? 1 : 0) === estado;
        return okQ && okEstado;
    });

    _comActualizarBadge(filtrados.length);

    if (filtrados.length === 0) {
        tbody.innerHTML = '';
        if (empty) empty.classList.remove('hidden');
        return;
    }
    if (empty) empty.classList.add('hidden');

    tbody.innerHTML = filtrados.map(c => {
        const iconCell = c.icono
            ? `<div class="com-table-icon"><img src="${_comEsc(c.icono)}" alt="icono"></div>`
            : `<div class="com-table-icon">
                <svg xmlns="http://www.w3.org/2000/svg" style="width:18px;height:18px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
               </div>`;

        const chipEstado = c.activo
            ? `<span class="com-chip-activo"><svg xmlns="http://www.w3.org/2000/svg" style="width:10px;height:10px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>Activo</span>`
            : `<span class="com-chip-inactivo">Inactivo</span>`;

        const numFunc = (c.funciones || []).length;
        const descCorta = c.desc
            ? _comEsc(c.desc.length > 70 ? c.desc.substring(0, 70) + '…' : c.desc)
            : '<span style="color:#d1d5db;font-style:italic">Sin descripción</span>';
        const hasAnyAction = _comHasPermission('view') || _comHasPermission('edit') || _comHasPermission('delete');

        return `
        <tr data-id="${c.id}" data-nombre="${_comEsc((c.titulo || '').toLowerCase())}" data-activo="${c.activo ? 1 : 0}">
            <td class="px-5 py-3">${iconCell}</td>
            <td class="px-5 py-3">
                <p class="font-medium text-gray-800 text-sm leading-snug">${_comEsc(c.titulo)}</p>
                <p class="text-xs text-gray-400 mt-0.5">${descCorta}</p>
            </td>
            <td class="px-5 py-3 text-sm text-gray-600">${_comEsc(c.responsable || '—')}</td>
            <td class="px-5 py-3 text-center text-gray-700 text-sm">${numFunc}</td>
            <td class="px-5 py-3 text-center text-gray-700 text-sm">${c.orden || 1}</td>
            <td class="px-5 py-3 text-center">${chipEstado}</td>
            <td class="px-5 py-3">
                ${hasAnyAction ? `
                <div class="relative" style="display:inline-block">
                    <button class="com-dots-btn" onclick="comToggleDropdown(this,${c.id})">···</button>
                    <div class="com-dropdown" id="com-dd-${c.id}">
                        ${_comHasPermission('view') ? `
                        <div class="com-dd-item" onclick="comVerDetalle(${c.id})">
                            <span>Ver detalle</span>
                            <svg xmlns="http://www.w3.org/2000/svg" style="width:14px;height:14px;color:#9ca3af" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </div>
                        <div class="com-dd-sep"></div>
                        ` : ''}
                        ${_comHasPermission('edit') ? `
                        <div class="com-dd-item" onclick="comAbrirModal(${c.id});_comCerrarDropdowns()">
                            <span>Editar</span>
                            <svg xmlns="http://www.w3.org/2000/svg" style="width:14px;height:14px;color:#9ca3af" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487z"/></svg>
                        </div>
                        <div class="com-dd-item" onclick="comCambiarEstado(${c.id})">
                            <span>Cambiar estado</span>
                            <svg xmlns="http://www.w3.org/2000/svg" style="width:14px;height:14px;color:#9ca3af" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg>
                        </div>
                        <div class="com-dd-sep"></div>
                        ` : ''}
                        ${_comHasPermission('delete') ? `
                        <div class="com-dd-item red" onclick="comPedirEliminar(${c.id})">
                            <span>Eliminar</span>
                            <svg xmlns="http://www.w3.org/2000/svg" style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </div>
                        ` : ''}
                    </div>
                </div>
                ` : ''}
            </td>
        </tr>`;
    }).join('');
}

/* ── Cargar desde BD (cuando conectes) ─────────── */

async function comCargarTabla() {
    try {
        const res = await fetch(COM_API + '?action=listar');
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg);
        _comData = json.data.map(_comNormalizar);
        comRenderTabla();
    } catch (e) {
        comToast('Error cargando comisiones: ' + e.message, false);
    }
}


/* ── Escape teclado ─────────────────────────────── */
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        comCerrarModal();
        comCerrarDel();
        comCerrarVer();
    }
});

/* ── Init ───────────────────────────────────────── */
document.addEventListener('DOMContentLoaded', function () {
    _comInitToggles();

    // Ocultar botón "Nueva comisión" si no tiene permisos
    if (!_comHasPermission('create')) {
        const btnNueva = document.querySelector('[onclick="comAbrirModal()"]');
        if (btnNueva) btnNueva.style.display = 'none';
    }

    comCargarTabla(); // tabla vacía al inicio (reemplazar por comCargarTabla() con BD)
});

