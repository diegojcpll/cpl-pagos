function pubAbrirMenu(e, id) {
    e.stopPropagation();
    cerrarDropsPub();

    const dd = document.getElementById('pub-dd-' + id);
    if (!dd) return;

    // Mostrar para poder medir
    dd.classList.add('open');

    // ¿Hay suficiente espacio abajo? Si no, abrir hacia arriba
    const rect = dd.getBoundingClientRect();
    const spaceBelow = window.innerHeight - rect.top;
    if (spaceBelow < rect.height + 16) {
        dd.style.top    = 'auto';
        dd.style.bottom = 'calc(100% + 4px)';
    } else {
        dd.style.top    = 'calc(100% + 4px)';
        dd.style.bottom = 'auto';
    }
}

/* ============================================================
   FIX 2 — MODAL CAMBIAR ESTADO:
   ============================================================ */
let _pubModalEstadoFixId = null;

function pubAbrirModalEstado(id) {
    cerrarDropsPub();
    _pubModalEstadoFixId = id;

    const tr    = document.querySelector('#pub-tbody tr[data-id="' + id + '"]');
    const modal = document.getElementById('pub-modal-estado');
    if (!modal || !tr) return;

    // Título del modal = título de la publicación
    const titulo = tr.dataset.titulo || '';
    const tituloEl = document.getElementById('pub-modal-estado-titulo');
    if (tituloEl) tituloEl.textContent =
        titulo.length > 55 ? titulo.substring(0, 55) + '…' : titulo;

    // Pre-seleccionar estado actual
    cselectSetValue('cs-modal-estado', tr.dataset.estado || 'borrador');

    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
}

function pubCerrarModalEstado() {
    const modal = document.getElementById('pub-modal-estado');
    if (modal) modal.classList.remove('active');
    document.body.style.overflow = '';
    _pubModalEstadoFixId = null;
}

async function pubGuardarEstadoModal() {
    if (!_pubModalEstadoFixId) return;
    const nuevo = cselectGetValue('cs-modal-estado');

    // Si tienes API conectada:
    // try {
    //     const res = await fetch(PUB_API + '?action=cambiar_estado', {
    //         method: 'POST',
    //         headers: { 'Content-Type': 'application/json' },
    //         body: JSON.stringify({ pub_id: _pubModalEstadoFixId, pub_estado: nuevo })
    //     });
    //     const json = await res.json();
    //     if (!json.ok) throw new Error(json.msg);
    // } catch(e) { mostrarToast(e.message, 'danger'); return; }

    // Actualizar fila en tabla sin recargar
    const tr = document.querySelector('#pub-tbody tr[data-id="' + _pubModalEstadoFixId + '"]');
    if (tr) {
        tr.dataset.estado = nuevo;
        const chip = tr.querySelector('.pub-estado-chip');
        if (chip) {
            const icons  = { publicado: '<svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>', borrador: '<svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>', programado: '<svg width="11" height="11" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path stroke-linecap="round" d="M12 6v6l4 2"/></svg>' };
            const labels = { publicado: 'Publicado', borrador: 'Borrador', programado: 'Programado' };
            chip.className = 'chip chip-' + nuevo + ' pub-estado-chip';
            chip.innerHTML = (icons[nuevo] || '') + '<span class="chip-label">' + (labels[nuevo] || nuevo) + '</span>';
        }
    }

    mostrarToast('Estado actualizado a: ' + nuevo, 'success');
    pubCerrarModalEstado();
}

/* ============================================================
   FIX 3 — DESTACADO: toggle de estrella en la tabla
   ============================================================ */
function pubToggleDestacado(id) {
    cerrarDropsPub();
    const tr = document.querySelector('#pub-tbody tr[data-id="' + id + '"]');
    if (!tr) return;

    const eraDestacado = tr.dataset.destacado === '1';
    const nuevoValor   = eraDestacado ? '0' : '1';
    tr.dataset.destacado = nuevoValor;

    const starCell = tr.querySelector('.pub-star-cell');
    if (starCell) {
        starCell.innerHTML = nuevoValor === '1'
            ? '<svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-amber-400 shrink-0" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>'
            : '';
    }

    mostrarToast(nuevoValor === '1' ? 'Marcado como destacado' : 'Quitado de destacados', 'success');

    // Con API:
    // fetch(PUB_API + '?action=editar', { method: 'POST', ... })
}

/* ============================================================
   FIX 4 — NUEVA PUBLICACIÓN: cargar tipos y etiquetas
            dinámicamente desde la API
   ============================================================ */
const TC_API  = '../../api/tipo_contenido.php';
const ETI_API_NP = '../../api/etiquetas.php';

async function npCargarTipos() {
    const cs = document.getElementById('cs-tipo');
    if (!cs) return;

    try {
        const res  = await fetch(TC_API + '?action=listar');
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg);

        const activos = json.data.filter(t => t.tc_estado == 1);
        if (activos.length === 0) return; // Mantener los hardcodeados como fallback

        const opciones = activos.map(t => ({
            value: t.tc_slug.replace('/', ''),   // /noticias → noticias
            label: t.tc_nombre,
            tc_id: t.tc_id
        }));

        // Guardar mapa slug→id para usarlo al guardar
        window._tcSlugToId = {};
        activos.forEach(t => {
            const slug = t.tc_slug.replace('/', '');
            window._tcSlugToId[slug] = t.tc_id;
        });

        cselectInit('cs-tipo', opciones, opciones[0]?.value || 'noticias', actualizarTipo);

    } catch(e) {
        console.warn('No se pudieron cargar tipos desde API, usando hardcodeados:', e.message);
    }
}

async function npCargarEtiquetas() {
    const cs = document.getElementById('cs-etiqueta');
    if (!cs) return;

    try {
        const res  = await fetch(ETI_API_NP + '?action=listar');
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg);

        // Solo las activas
        const activas = json.data.filter(e => e.eti_estado == 1);
        if (activas.length === 0) return;

        const opciones = [
            { value: '', label: 'Seleccionar etiqueta' },
            ...activas.map(e => ({ value: e.eti_nombre, label: e.eti_nombre, id: e.eti_id }))
        ];

        // Guardar mapa nombre→id
        window._etiNombreToId = {};
        activas.forEach(e => { window._etiNombreToId[e.eti_nombre] = e.eti_id; });

        cselectInit('cs-etiqueta', opciones, '', function(val) {
            if (val) { _insertarTag(val); cselectSetValue('cs-etiqueta', ''); }
        });

    } catch(e) {
        console.warn('No se pudieron cargar etiquetas desde API, usando hardcodeadas:', e.message);
    }
}

/* ============================================================
   FIX 5 — NUEVA PUBLICACIÓN: guardar archivos + etiquetas
            Se llama al hacer clic en "Aceptar"
   ============================================================ */
async function npGuardarPublicacion() {
    const btnAceptar = document.querySelector('[onclick="npGuardarPublicacion()"]');
    if (btnAceptar) { btnAceptar.disabled = true; btnAceptar.textContent = 'Guardando...'; }

    try {
        // 1. Recopilar datos básicos
        const titulo    = document.querySelector('#bloque-info-general input[type="text"]')?.value?.trim() || '';
        const extracto  = document.getElementById('textarea-resumen')?.value?.trim() || '';
        const contenido = window.quill ? window.quill.root.innerHTML : '';
        const estado    = cselectGetValue('cs-estado-pub') || 'borrador';
        const destacado = document.querySelector('#bloque-info-general ~ .w-72 input[type="checkbox"]:first-of-type')?.checked ? 1 : 0;
        const tipoSlug  = cselectGetValue('cs-tipo') || '';
        const tc_id     = (window._tcSlugToId && window._tcSlugToId[tipoSlug]) || 1;

        if (!titulo) {
            mostrarToast('El título es obligatorio', 'danger');
            return;
        }

        // 2. Recopilar etiquetas del container de tags
        const tagEls    = document.querySelectorAll('#tags-container .tag-item');
        const etiquetasNombres = Array.from(tagEls).map(el =>
            el.textContent.replace('×', '').trim()
        );
        const etiquetasIds = etiquetasNombres
            .map(n => window._etiNombreToId?.[n])
            .filter(Boolean);

        // 3. Recopilar campos personalizados del tipo actual
        const camposInputs = document.querySelectorAll('[data-tcam-id]');
        const campos = Array.from(camposInputs).map(el => ({
            tcam_id: el.dataset.tcamId,
            valor:   el.value?.trim() || ''
        })).filter(c => c.tcam_id);

        // 4. Crear la publicación
        const res = await fetch('../../api/publicaciones.php?action=crear', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                pub_tc_id:    tc_id,
                pub_titulo:   titulo,
                pub_extracto: extracto,
                pub_contenido: contenido,
                pub_estado:   estado,
                pub_destacado: destacado,
                pub_publico:  1,
                campos:       campos,
                etiquetas:    etiquetasIds,
            })
        });
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg);

        const pub_id = json.id;

        // 5. Subir archivos adjuntos (si los hay)
        if (window.archivosAdjuntos && window.archivosAdjuntos.length > 0) {
            for (const arch of window.archivosAdjuntos) {
                if (arch._file) { // archivo real del input
                    const fd = new FormData();
                    fd.append('archivo', arch._file);
                    fd.append('pub_id', pub_id);
                    await fetch('../../api/multimedia.php?action=subir', { method: 'POST', body: fd });
                }
            }
        }

        mostrarToast('Publicación guardada correctamente', 'success');
        if (typeof window.__adminMarkInternalNavigation === 'function') {
            window.__adminMarkInternalNavigation();
        }
        setTimeout(() => { window.location.href = 'publicaciones.php'; }, 1200);

    } catch(e) {
        mostrarToast('Error: ' + e.message, 'danger');
    } finally {
        if (btnAceptar) { btnAceptar.disabled = false; btnAceptar.textContent = 'Aceptar'; }
    }
}

/* ============================================================
   FIX 6 — ARCHIVOS: guardar referencia al File real para subida
   ============================================================ */
function procesarArchivoConRef(file) {
    const formatos = ['image/jpeg','image/png','application/pdf'];
    const maxSize  = 50 * 1024 * 1024;

    if (!formatos.includes(file.type)) {
        _mostrarEstado('error', null, 'Formato no permitido. Use JPG, PNG o PDF.');
        setTimeout(resetearEstadoUpload, 3500);
        return;
    }
    if (file.size > maxSize) {
        _mostrarEstado('error', null, 'El archivo supera el límite de 50 MB.');
        setTimeout(resetearEstadoUpload, 3500);
        return;
    }

    _mostrarEstado('loading', file.name);

    setTimeout(() => {
        _mostrarEstado('success', file.name);
        const ext     = file.name.split('.').pop().toLowerCase();
        const tipo    = ['jpg','jpeg','png'].includes(ext) ? 'img' : (ext === 'pdf' ? 'doc' : 'vid');
        const sizeStr = file.size > 1024*1024
            ? (file.size/(1024*1024)).toFixed(1)+' MB'
            : Math.round(file.size/1024)+' KB';

        mediaSeleccionados.push({
            nombre: file.name,
            size:   sizeStr,
            tipo,
            origen: 'computadora',
            _file:  file   // ← referencia real para subir
        });
        actualizarBotonConfirmar();
        setTimeout(resetearEstadoUpload, 1500);
    }, 800);
}

/* ============================================================
   INIT — Ejecutar al cargar la página
   ============================================================ */
document.addEventListener('DOMContentLoaded', function() {

    // ── Página PUBLICACIONES.PHP ──────────────────────────
    if (document.getElementById('pub-tbody')) {

        // Inicializar cselect del modal de estado
        if (document.getElementById('cs-modal-estado')) {
            cselectInit('cs-modal-estado', [
                { value: 'publicado',  label: 'Publicado' },
                { value: 'borrador',   label: 'Borrador' },
                { value: 'programado', label: 'Programado' },
            ], 'borrador');
        }
    }

    // ── Página NUEVA_PUBLICACION.PHP ──────────────────────
    if (document.getElementById('cs-tipo')) {
        // Sobrescribir procesarArchivo para guardar referencia al File
        window.procesarArchivo = procesarArchivoConRef;

        // Cargar tipos y etiquetas desde BD
        npCargarTipos();
        npCargarEtiquetas();
    }

    // ── Cerrar modal estado con ESC ───────────────────────
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') pubCerrarModalEstado();
    });

    // ── Evitar que dropdown pub quede cortado por overflow ─
    // Asegurar que las celdas de acciones sean position:relative
    document.querySelectorAll('#pub-tbody td:last-child').forEach(td => {
        td.style.overflow = 'visible';
    });

    // Escuchar cambios en el checkbox Destacado (columna derecha de nueva publicacion)
    const togDestacado = document.querySelector('input[type="checkbox"].toggle-input[id*="destacado"], .toggle-input + .toggle-label');
    if (togDestacado) {
        togDestacado.addEventListener('change', function() {
            const starPreview = document.getElementById('star-preview-titulo');
            if (starPreview) starPreview.style.display = this.checked ? 'inline-flex' : 'none';
        });
    }
});
