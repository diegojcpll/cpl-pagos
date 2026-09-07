/* ============== DOCUMENTOS INSTITUCIONALES — documentos.js ============================== */
/*
 * Ruta absoluta (sin basePath): solo "funcionaba" en este equipo porque
 * existe un symlink local (htdocs/api -> htdocs/CPL/api) que nadie
 * documentó. En cualquier otra máquina o despliegue donde el sitio no
 * viva en la raíz del dominio, esta ruta da 404 y la página completa
 * deja de cargar documentos. Se usa window.basePath, igual que el
 * resto del panel.
 */
const DOC_API = `${window.basePath}/api/documentos.php`;

let ordenAscendente = true;
let categoriaActiva = '';
let _docsData = [];
let _selectedPdfFile = null;

/* ======= INIT ============================== */
document.addEventListener('DOMContentLoaded', function () {

    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('toggle-input')) {
            const lbl = e.target.nextElementSibling;
            if (lbl) lbl.style.backgroundColor = e.target.checked ? '#C90000' : '#d1d5db';
        }
    });
    document.querySelectorAll('.toggle-input:checked').forEach(inp => {
        const lbl = inp.nextElementSibling;
        if (lbl) lbl.style.backgroundColor = '#C90000';
    });

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.doc-dropdown') && !e.target.closest('.doc-dots-btn')) {
            cerrarDocDropdowns();
        }
    });

    _bindPdfInput();

    _bindDragDrop();

    docCargarTabla();
});

/* =======ESCAPE HTML =================================== */
function _docEsc(s) {
    return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function _bindPdfInput() {
    const pdfInput = document.getElementById('pdf-input');
    if (!pdfInput) return;

    pdfInput.addEventListener('change', _onPdfFileChange);
    pdfInput.addEventListener('click', e => e.stopPropagation());
}

function _onPdfFileChange() {
    const zone = document.querySelector('.upload-zone-doc');
    if (!zone) return;
    if (this.files && this.files[0]) {
        const f = this.files[0];

        _selectedPdfFile = f;

        const kb = f.size > 1024 * 1024
            ? (f.size / (1024 * 1024)).toFixed(1) + ' MB'
            : Math.round(f.size / 1024) + ' KB';

        zone.innerHTML = `
            <svg xmlns="http://www.w3.org/2000/svg" class="w-9 h-9 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
            <p class="text-sm font-medium text-gray-700">${_docEsc(f.name)}</p>
            <p class="text-xs text-gray-400">${kb} · PDF listo para subir</p>
            <p class="text-xs text-green-500 font-medium mt-1">&#10003; Archivo listo</p>
            <input type="file" id="pdf-input" accept=".pdf" class="hidden" />`;

        const newInput = document.getElementById('pdf-input');
        if (newInput) {
            newInput.addEventListener('change', _onPdfFileChange);
            newInput.addEventListener('click', e => e.stopPropagation());
        }
    }
}

function _bindDragDrop() {
    const zone = document.querySelector('.upload-zone-doc');
    const pdfInput = document.getElementById('pdf-input');
    if (!zone || !pdfInput) return;

    zone.addEventListener('dragover', e => {
        e.preventDefault();
        zone.style.borderColor = '#0088ff';
        zone.style.background = '#f0f7ff';
    });
    zone.addEventListener('dragleave', () => {
        zone.style.borderColor = '';
        zone.style.background = '';
    });
    zone.addEventListener('drop', e => {
        e.preventDefault();
        zone.style.borderColor = '';
        zone.style.background = '';
        const file = e.dataTransfer.files[0];
        if (file && file.type === 'application/pdf') {
            _selectedPdfFile = file;
            _onPdfFileChange.call({ files: [file] });
        } else if (file) {
            _docToast('Solo se aceptan archivos PDF', false);
        }
    });
}

/* ========CARGAR TABLA DESDE API====================================== */
async function docCargarTabla() {
    const tbody = document.getElementById('docs-tbody');
    if (!tbody) return;

    tbody.innerHTML = `<tr><td colspan="6" style="padding:40px;text-align:center;color:#9ca3af;font-size:13px">Cargando...</td></tr>`;

    try {
        const params = new URLSearchParams({ action: 'listar' });
        if (categoriaActiva) params.set('categoria', categoriaActiva);

        const res = await fetch(DOC_API + '?' + params.toString());
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg || 'Error al cargar');

        _docsData = json.data || [];

        _alertarCategoriasInvalidas(_docsData);

        docRenderTabla(_docsData);

    } catch (e) {
        tbody.innerHTML = `<tr><td colspan="6" style="padding:40px;text-align:center;color:#ef4444;font-size:13px">Error al conectar con la API: ${_docEsc(e.message)}</td></tr>`;
        console.error('docCargarTabla:', e);
    }
}

/* ── Categorías válidas (únicas fuente de verdad en el frontend) ── */
// const CATEGORIAS_VALIDAS = ['Normativa','Actas','Formatos','Memorias','Convenios','Estatutos','Sesion','Otros'];
const CATEGORIAS_VALIDAS = ['Normativa', 'Actas', 'Formatos', 'Memorias', 'Convenios', 'Estatutos', 'Sesion', 'Sesión', 'Tribunal', 'Otros'];


function _alertarCategoriasInvalidas(docs) {
    const invalidos = docs.filter(d => !CATEGORIAS_VALIDAS.includes(d.di_categoria));
    if (invalidos.length === 0) return;

    const nombres = invalidos.map(d => `"${d.di_nombre}" (categoría: ${d.di_categoria})`).join(', ');
    console.warn('[Documentos] Categorías inválidas detectadas:', nombres);

    /* Banner de advertencia visible en el panel */
    let banner = document.getElementById('doc-cat-warning');
    if (!banner) {
        banner = document.createElement('div');
        banner.id = 'doc-cat-warning';
        banner.style.cssText = `
            background:#fffbeb;border:1px solid #fbbf24;color:#92400e;
            border-radius:10px;padding:10px 16px;font-size:13px;
            display:flex;align-items:flex-start;gap:10px;margin-bottom:12px;`;
        banner.innerHTML = `
            <svg xmlns="http://www.w3.org/2000/svg" style="width:18px;height:18px;flex-shrink:0;margin-top:1px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
            </svg>
            <div>
                <strong>Categorías no reconocidas detectadas.</strong>
                Estos documentos tienen categorías que no existen en el sistema y no aparecerán en ningún filtro:
                <br><span id="doc-cat-warning-list" style="font-style:italic"></span>
                <br><small>Éditalos y asígnales una categoría válida.</small>
            </div>
            <button onclick="this.parentElement.remove()" style="margin-left:auto;background:none;border:none;cursor:pointer;color:#92400e;font-size:18px;line-height:1">×</button>`;

        const main = document.querySelector('main') || document.body;
        const tabla = document.querySelector('.bg-white.rounded-xl.border');
        if (tabla) tabla.parentElement.insertBefore(banner, tabla);
        else main.prepend(banner);
    }
    document.getElementById('doc-cat-warning-list').textContent = invalidos
        .map(d => `"${d.di_nombre}" → categoría "${d.di_categoria}"`).join(' · ');
}

/* =====RENDER TABLA (local, sin recargar)======================================= */
function docRenderTabla(docs) {
    const tbody = document.getElementById('docs-tbody');
    const empty = document.getElementById('docs-empty');
    if (!tbody) return;

    const q = (document.getElementById('doc-search')?.value || '').toLowerCase().trim();

    const filtrados = docs.filter(d => {
        const matchCat = !categoriaActiva || d.di_categoria === categoriaActiva;
        const matchQ = !q || (d.di_nombre || '').toLowerCase().includes(q);
        return matchCat && matchQ;
    });

    if (filtrados.length === 0) {
        tbody.innerHTML = '';
        if (empty) empty.classList.remove('hidden');
        return;
    }
    if (empty) empty.classList.add('hidden');

    const estIconos = {
        publicado: `<svg xmlns="http://www.w3.org/2000/svg" style="width:12px;height:12px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>`,
        borrador: `<svg xmlns="http://www.w3.org/2000/svg" style="width:12px;height:12px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>`,
        programado: `<svg xmlns="http://www.w3.org/2000/svg" style="width:12px;height:12px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>`,
    };
    const estLabels = { publicado: 'Publicado', borrador: 'Borrador', programado: 'Programado' };

    tbody.innerHTML = filtrados.map(d => {
        const est = d.di_estado || 'borrador';
        const catLower = (d.di_categoria || 'otros').toLowerCase().replace(/ /g, '-');
        const sizeStr = d.di_tamanio
            ? (d.di_tamanio > 1024 * 1024
                ? (d.di_tamanio / (1024 * 1024)).toFixed(1) + ' MB'
                : Math.round(d.di_tamanio / 1024) + ' KB')
            : '—';
        const rutaPdf = d.di_ruta_pdf || '';

        /* Badge de categoría inválida */
        const catInvalida = !CATEGORIAS_VALIDAS.includes(d.di_categoria);
        const catBadge = catInvalida
            ? `<span title="Categoría no reconocida — edita este documento" style="
                display:inline-flex;align-items:center;gap:3px;
                background:#fef3c7;color:#92400e;border:1px solid #fbbf24;
                border-radius:6px;font-size:10px;padding:1px 6px;font-weight:600">
                ⚠ ${_docEsc(d.di_categoria)}
               </span>`
            : `<span class="doc-cat-chip doc-cat-${catLower}">${_docEsc(d.di_categoria)}</span>`;

        return `
        <tr class="doc-row border-b border-gray-50 hover:bg-gray-50 transition-colors"
            data-id="${d.di_id}"
            data-cat="${_docEsc(d.di_categoria)}"
            data-nombre="${_docEsc((d.di_nombre || '').toLowerCase())}"
            data-ruta="${_docEsc(rutaPdf)}">
            <td class="px-5 py-4">
                <div class="flex items-start gap-3">
                    <div class="w-9 h-9 bg-red-50 rounded-lg flex items-center justify-center shrink-0 mt-0.5">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="font-medium text-gray-800 leading-snug">${_docEsc(d.di_nombre)}</p>
                        <p class="text-xs text-gray-400 mt-0.5">${_docEsc(d.di_descripcion || '')}</p>
                        <p class="text-xs text-gray-300 mt-0.5">${rutaPdf ? rutaPdf.split('/').pop() : 'Sin archivo'}&nbsp;·&nbsp;${sizeStr}</p>
                    </div>
                </div>
            </td>
            <td class="px-3 py-4 text-center">${catBadge}</td>
            <td class="px-3 py-4 text-center text-gray-600 text-sm">${d.di_paginas || '—'}</td>
            <td class="px-3 py-4 text-center text-gray-600 text-sm">${d.di_descargas || 0}</td>
            <td class="px-3 py-4 text-center">
                <span class="chip-estado chip-${est}">
                    ${estIconos[est] || ''}
                    ${estLabels[est] || est}
                </span>
            </td>
            <td class="px-3 py-4">
                <div class="relative inline-block">
                    <button onclick="toggleDocDropdown(this)" class="doc-dots-btn">···</button>
                    <div class="doc-dropdown">
                        ${PERMISOS_DOCUMENTOS.edit ? `
                        <div class="doc-dd-item" onclick="editarDocumento(${d.di_id})">
                            <span>Editar</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        </div>` : ''}
                        ${PERMISOS_DOCUMENTOS.download ? `
                        <div class="doc-dd-item" onclick="descargarDocumento(${d.di_id}, '${_docEsc(rutaPdf)}')">
                            <span>Descargar</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        </div>` : ''}
                        ${PERMISOS_DOCUMENTOS.view ? `
                        <div class="doc-dd-item" onclick="copiarEnlaceDocumento('${_docEsc(rutaPdf)}')">
                            <span>Copiar enlace</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                        </div>` : ''}
                        ${PERMISOS_DOCUMENTOS.edit ? `
                        <div class="doc-dd-item" onclick="cambiarEstadoDocumento(${d.di_id})">
                            <span>${est === 'publicado' ? 'Pasar a borrador' : 'Publicar'}</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                        </div>` : ''}
                        ${PERMISOS_DOCUMENTOS.delete ? `
                        <div class="doc-dd-item doc-dd-danger" onclick="eliminarDocumento(${d.di_id})">
                            <span>Eliminar</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </div>` : ''}
                    </div>
                </div>
            </td>
        </tr>`;
    }).join('');
}

/* =======FILTRO POR CATEGORÍA ========================================== */
function filtrarCategoria(btn, cat) {
    document.querySelectorAll('.cat-chip').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    categoriaActiva = cat;
    docRenderTabla(_docsData);
}

/* =======BÚSQUEDA================================== */
function buscarDocumentos() {
    docRenderTabla(_docsData);
}

/* ====== ORDENAR A-Z / Z-A==================================== */
function toggleOrden() {
    ordenAscendente = !ordenAscendente;
    const lbl = document.getElementById('orden-label');
    if (lbl) lbl.textContent = ordenAscendente ? 'A–Z' : 'Z–A';

    _docsData.sort((a, b) => {
        const na = (a.di_nombre || '').toLowerCase();
        const nb = (b.di_nombre || '').toLowerCase();
        return ordenAscendente ? na.localeCompare(nb) : nb.localeCompare(na);
    });
    docRenderTabla(_docsData);
}

/* =======DROPDOWN TRES PUNTOS=============================== */
function toggleDocDropdown(btn) {
    const menu = btn.nextElementSibling;
    const estaAbierto = menu.classList.contains('open');

    cerrarDocDropdowns();
    if (estaAbierto) return;

    const rect = btn.getBoundingClientRect();

    menu.style.top = (rect.bottom + 4) + 'px';
    menu.style.left = 'auto';
    menu.style.right = (window.innerWidth - rect.right) + 'px';

    menu.classList.add('open');
}

function cerrarDocDropdowns() {
    document.querySelectorAll('.doc-dropdown.open').forEach(d => d.classList.remove('open'));
}

/* =======DESCARGAR DOCUMENTO====================================== */
async function descargarDocumento(id, ruta) {
    if (!PERMISOS_DOCUMENTOS.download) {
        _docToast('No tienes permiso para descargar documentos', false);
        return;
    }

    cerrarDocDropdowns();

    if (!ruta) {
        _docToast('Este documento no tiene archivo adjunto', false);
        return;
    }

    try {
        await fetch(DOC_API + '?action=descarga', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ di_id: id })
        });
        const doc = _docsData.find(d => d.di_id == id);
        if (doc) doc.di_descargas = (doc.di_descargas || 0) + 1;
        docRenderTabla(_docsData);
    } catch (_) { }

    const a = document.createElement('a');
    a.href = ruta;
    a.target = '_blank';
    a.download = ruta.split('/').pop();
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
}

/* ==========COPIAR ENLACE==================================== */
function copiarEnlaceDocumento(ruta) {
    if (!PERMISOS_DOCUMENTOS.view) {
        _docToast('No tienes permiso para copiar enlaces de documentos', false);
        return;
    }
    cerrarDocDropdowns();

    if (!ruta) {
        _docToast('Este documento no tiene archivo adjunto', false);
        return;
    }

    const url = window.location.origin + ruta;
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url)
            .then(() => _docToast('Enlace copiado al portapapeles'))
            .catch(() => _docToastFallback(url));
    } else {
        _docToastFallback(url);
    }
}

function _docToastFallback(url) {
    const ta = document.createElement('textarea');
    ta.value = url;
    ta.style.cssText = 'position:fixed;opacity:0;pointer-events:none';
    document.body.appendChild(ta);
    ta.select();
    document.execCommand('copy');
    document.body.removeChild(ta);
    _docToast('Enlace copiado al portapapeles');
}

/* ==============CAMBIAR ESTADO (publicado ↔ borrador)=================================== */
async function cambiarEstadoDocumento(id) {
    if (!PERMISOS_DOCUMENTOS.edit) {
        _docToast('No tienes permiso para cambiar el estado de documentos', false);
        return;
    }
    cerrarDocDropdowns();
    try {
        const res = await fetch(DOC_API + '?action=cambiar_estado', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ di_id: id })
        });
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg || 'Error');

        const doc = _docsData.find(d => d.di_id == id);
        if (doc) doc.di_estado = json.estado;
        docRenderTabla(_docsData);
        _docToast(json.estado === 'publicado' ? 'Documento publicado' : 'Pasado a borrador');
    } catch (e) {
        _docToast('Error: ' + e.message, false);
    }
}

/* ========ELIMINAR DOCUMENTO============================= */
let _docIdAEliminar = null;
function eliminarDocumento(id) {
    if (!PERMISOS_DOCUMENTOS.delete) {
        _docToast('No tienes permiso para eliminar documentos', false);
        return;
    }
    cerrarDocDropdowns();
    _docIdAEliminar = id;

    const modal = document.getElementById('modal-eliminar-doc');
    modal.classList.remove('hidden');

    document.getElementById('btn-confirmar-eliminar-doc').onclick = async function () {
        if (!_docIdAEliminar) return;

        const btn = this;
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<svg class="animate-spin w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path></svg> Eliminando...`;

        try {
            const res = await fetch(DOC_API + '?action=eliminar', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ di_id: _docIdAEliminar })
            });
            const json = await res.json();
            if (!json.ok) throw new Error(json.msg || 'Error al eliminar');

            _docsData = _docsData.filter(d => d.di_id != _docIdAEliminar);
            docRenderTabla(_docsData);
            _docToast('Documento eliminado');
            docCerrarEliminar();
        } catch (e) {
            _docToast('Error: ' + e.message, false);
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    };
}

function docCerrarEliminar() {
    const modal = document.getElementById('modal-eliminar-doc');
    if (modal) modal.classList.add('hidden');
    _docIdAEliminar = null;
    const btn = document.getElementById('btn-confirmar-eliminar-doc');
    if (btn) {
        btn.disabled = false;
        btn.textContent = 'Eliminar';
    }
}

/* =============MODAL: CREAR DOCUMENTO================================= */
let _docEditId = null;

function abrirModal() {
    _docEditId = null;
    _setField('modal-nombre-doc', '');
    _setField('modal-desc-doc', '');
    _setField('modal-orden-doc', '1');

    /* ── Preseleccionar la categoría activa (o Normativa por defecto) ── */
    const catParaModal = (categoriaActiva && CATEGORIAS_VALIDAS.includes(categoriaActiva))
        ? categoriaActiva
        : 'Normativa';
    _preseleccionarCategoria(catParaModal);

    _selectedPdfFile = null;
    _resetUploadZone();

    const uploadSec = document.getElementById('modal-upload-section');
    if (uploadSec) uploadSec.style.display = '';

    _setTexto('modal-doc-titulo', 'Crear documento');
    _setTexto('modal-doc-subtitulo', 'Agrega un nuevo documento al repositorio institucional');

    _setBtnGuardar(false);

    /* Reset toggles */
    document.querySelectorAll('#modal-doc-box .toggle-input').forEach(inp => {
        inp.checked = true;
        const lbl = inp.nextElementSibling;
        if (lbl) lbl.style.backgroundColor = '#c90000';
    });

    document.getElementById('modal-doc').classList.add('active');
    document.body.style.overflow = 'hidden';
}

/* =======MODAL: EDITAR DOCUMENTO========================================== */
async function editarDocumento(id) {
    if (!PERMISOS_DOCUMENTOS.edit) {
        _docToast('No tienes permiso para editar documentos', false);
        return;
    }

    cerrarDocDropdowns();

    try {
        const res = await fetch(DOC_API + `?action=obtener&id=${id}`);
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg || 'No encontrado');

        const d = json.data;
        _docEditId = id;

        _setField('modal-nombre-doc', d.di_nombre || '');
        _setField('modal-desc-doc', d.di_descripcion || '');
        _setField('modal-orden-doc', d.di_orden || 1);
        _preseleccionarCategoria(d.di_categoria || 'Normativa');

        const uploadSec = document.getElementById('modal-upload-section');
        if (uploadSec) uploadSec.style.display = 'none';

        _setTexto('modal-doc-titulo', 'Editar documento');
        _setTexto('modal-doc-subtitulo', 'Modifica los datos del documento seleccionado');

        _setBtnGuardar(true);

        const toggles = document.querySelectorAll('#modal-doc-box .toggle-input');
        if (toggles[0]) {
            toggles[0].checked = d.di_estado === 'publicado';
            const lbl0 = toggles[0].nextElementSibling;
            if (lbl0) lbl0.style.backgroundColor = toggles[0].checked ? '#C90000' : '#d1d5db';
        }
        if (toggles[1]) {
            toggles[1].checked = d.di_permitir_descarga == 1;
            const lbl1 = toggles[1].nextElementSibling;
            if (lbl1) lbl1.style.backgroundColor = toggles[1].checked ? '#C90000' : '#d1d5db';
        }

        document.getElementById('modal-doc').classList.add('active');
        document.body.style.overflow = 'hidden';

    } catch (e) {
        _docToast('Error al cargar: ' + e.message, false);
    }
}

/* ============= HELPER: Actualizar texto e ícono del botón guardar=================================== */
function _setBtnGuardar(esEdicion) {
    const btn = document.getElementById('modal-doc-btn-guardar');
    if (!btn) return;
    const texto = esEdicion ? 'Guardar cambios' : 'Aceptar';
    btn.innerHTML = `
        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
        </svg>
        ${texto}`;
    btn.disabled = false;
}

/* ==========GUARDAR (crear o editar) — el botón llama a esta función =============================== */
async function guardarDocumento() {
    if (!_docEditId && !PERMISOS_DOCUMENTOS.create) {
        _docToast('No tienes permiso para crear documentos', false);
        return;
    }

    if (_docEditId && !PERMISOS_DOCUMENTOS.edit) {
        _docToast('No tienes permiso para editar documentos', false);
        return;
    }

    const nombre = document.getElementById('modal-nombre-doc')?.value.trim();
    if (!nombre) {
        document.getElementById('modal-nombre-doc')?.focus();
        _docToast('El nombre del documento es requerido', false);
        return;
    }

    const toggles = document.querySelectorAll('#modal-doc-box .toggle-input');
    const publicar = toggles[0]?.checked ? '1' : '0';
    const descargable = toggles[1]?.checked ? '1' : '0';
    const cat = (document.getElementById('modal-cat-doc')?.value || 'Normativa')
        .replace('Sesión', 'Sesion').trim();
    const orden = document.getElementById('modal-orden-doc')?.value || '1';
    const desc = document.getElementById('modal-desc-doc')?.value.trim() || '';

    /* Validar categoría en el frontend también */
    if (!CATEGORIAS_VALIDAS.includes(cat)) {
        _docToast(`Categoría "${cat}" no es válida`, false);
        return;
    }

    const btn = document.getElementById('modal-doc-btn-guardar');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = `<svg class="animate-spin w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path></svg> Guardando...`;
    }

    try {
        let resJson;

        if (_docEditId) {
            const payload = {
                di_id: _docEditId,
                di_nombre: nombre,
                di_descripcion: desc,
                di_categoria: cat,
                di_orden: parseInt(orden),
                di_publicar: publicar === '1' ? 1 : 0,
                di_permitir_descarga: descargable === '1' ? 1 : 0,
            };
            const res = await fetch(DOC_API + '?action=editar', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            resJson = await res.json();

        } else {
            if (!_selectedPdfFile) {
                _docToast('Debes seleccionar un archivo PDF', false);
                _setBtnGuardar(false);
                return;
            }

            const formData = new FormData();
            formData.append('di_nombre', nombre);
            formData.append('di_descripcion', desc);
            formData.append('di_categoria', cat);
            formData.append('di_orden', orden);
            formData.append('di_publicar', publicar);
            formData.append('di_permitir_descarga', descargable);
            formData.append('pdf', _selectedPdfFile);

            const res = await fetch(DOC_API + '?action=crear', {
                method: 'POST',
                body: formData,
            });
            resJson = await res.json();
        }

        if (!resJson.ok) throw new Error(resJson.msg || 'Error al guardar');

        _docToast(_docEditId ? 'Documento actualizado ✓' : 'Documento creado ✓');
        cerrarModal();

        categoriaActiva = '';
        document.querySelectorAll('.cat-chip').forEach(b => b.classList.remove('active'));
        document.querySelector('.cat-chip[data-cat=""]')?.classList.add('active');

        docCargarTabla();
    } catch (e) {
        _docToast('Error: ' + e.message, false);
        console.error('guardarDocumento:', e);
    } finally {
        _setBtnGuardar(!!_docEditId);
    }
}

/* ===========CERRAR MODAL================================== */
function cerrarModal() {
    document.getElementById('modal-doc')?.classList.remove('active');
    document.body.style.overflow = '';
    _docEditId = null;
    _selectedPdfFile = null;
}

function cerrarModalFuera(e) {
    if (e.target === document.getElementById('modal-doc')) cerrarModal();
}

document.addEventListener('keydown', e => { if (e.key === 'Escape') cerrarModal(); });

/* ===========HELPERS =================================== */
function _setField(id, val) {
    const el = document.getElementById(id);
    if (el) el.value = val;
}
function _setTexto(id, txt) {
    const el = document.getElementById(id);
    if (el) el.textContent = txt;
}

function _resetUploadZone() {
    const zone = document.querySelector('.upload-zone-doc');
    if (zone) {
        zone.style.borderColor = '';
        zone.style.background = '';
        zone.innerHTML = `
            <svg xmlns="http://www.w3.org/2000/svg" class="w-9 h-9 text-blue-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
            </svg>
            <p class="text-sm font-medium text-blue-500">Seleccionar o arrastrar archivo PDF</p>
            <p class="text-xs text-gray-400">PDF · máx. 50 MB</p>
            <input type="file" id="pdf-input" accept=".pdf" class="hidden" />`;

        const newInput = document.getElementById('pdf-input');
        if (newInput) {
            newInput.addEventListener('change', _onPdfFileChange);
            newInput.addEventListener('click', e => e.stopPropagation());
        }
        _bindDragDrop();
    }
}

/* =============== PRESELECCIONAR CATEGORÍA EN EL MODAL=========================== */
function _preseleccionarCategoria(cat) {
    if (!cat) return;
    const catNorm = cat.replace('Sesión', 'Sesion');

    // Si existe la función cselectSetValue, usarla para actualizar el componente UI
    if (typeof cselectSetValue === 'function' && document.getElementById('cs-modal-cat-doc')) {
        cselectSetValue('cs-modal-cat-doc', catNorm);
        return;
    }

    const select = document.getElementById('modal-cat-doc');
    if (select) {
        select.value = catNorm;
        // Si no se asignó correctamente, intentar con la original
        if (select.value !== catNorm) {
            select.value = cat;
        }
    }
}

/* ===========TOAST================================ */
function _docToast(msg, ok = true) {
    if (typeof mostrarToast === 'function') {
        mostrarToast(msg, ok ? 'success' : 'danger');
        return;
    }
    const t = document.createElement('div');
    t.style.cssText = `position:fixed;bottom:24px;right:24px;background:${ok ? '#22c55e' : '#ef4444'};color:#fff;padding:10px 18px;border-radius:10px;font-size:13px;font-weight:500;z-index:99999;box-shadow:0 4px 16px rgba(0,0,0,.15);transition:opacity .3s;display:flex;align-items:center;gap:8px`;
    t.innerHTML = (ok
        ? `<svg xmlns="http://www.w3.org/2000/svg" style="width:16px;height:16px;flex-shrink:0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>`
        : `<svg xmlns="http://www.w3.org/2000/svg" style="width:16px;height:16px;flex-shrink:0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>`)
        + `<span>${_docEsc(msg)}</span>`;
    document.body.appendChild(t);
    setTimeout(() => { t.style.opacity = '0'; setTimeout(() => t.remove(), 300); }, 3000);
}
