/* =========================================================
   PUBLICACIONES — vista tabla / tarjetas
   ========================================================= */
function setVista(v) {
    const tabla = document.getElementById('vista-tabla');
    const tarjetas = document.getElementById('vista-tarjetas');
    const btnLista = document.getElementById('btn-lista');
    const btnTarjetas = document.getElementById('btn-tarjetas');
    if (v === 'lista') {
        tabla.style.display = 'block';
        tarjetas.style.display = 'none';
        if (btnLista) btnLista.classList.add('active');
        if (btnTarjetas) btnTarjetas.classList.remove('active');
    } else {
        tabla.style.display = 'none';
        tarjetas.style.display = 'block';
        if (btnLista) btnLista.classList.remove('active');
        if (btnTarjetas) btnTarjetas.classList.add('active');
    }
}

/* =========================================================
   FILTROS
   ========================================================= */
function filtrarPublicaciones() {
    const q = (document.getElementById('pub-search')?.value || '').toLowerCase();
    const tipo = cselectGetValue('cs-filtro-tipo') || '';
    const estado = cselectGetValue('cs-filtro-estado') || '';
    const orden = cselectGetValue('cs-filtro-orden') || '';

    const filas = Array.from(document.querySelectorAll('#pub-tbody tr[data-id]'));

    filas.forEach(tr => {
        const titulo = (tr.dataset.titulo || '').toLowerCase();
        const ftipo = tr.dataset.tipo || '';
        const festado = tr.dataset.estado || '';

        const okQ = !q || titulo.includes(q);
        const okTipo = !tipo || ftipo === tipo;
        const okEstado = !estado || festado === estado;

        tr.style.display = (okQ && okTipo && okEstado) ? '' : 'none';
    });

    if (orden) {
        const tbody = document.getElementById('pub-tbody');
        const visibles = filas.filter(tr => tr.style.display !== 'none');
        visibles.sort((a, b) => {
            if (orden === 'titulo-asc') return a.dataset.titulo.localeCompare(b.dataset.titulo);
            if (orden === 'titulo-desc') return b.dataset.titulo.localeCompare(a.dataset.titulo);
            if (orden === 'fecha-asc') return a.dataset.fecha.localeCompare(b.dataset.fecha);
            if (orden === 'fecha-desc') return b.dataset.fecha.localeCompare(a.dataset.fecha);
            if (orden === 'vistas-desc') return (+b.dataset.vistas || 0) - (+a.dataset.vistas || 0);
            return 0;
        });
        visibles.forEach(tr => tbody.appendChild(tr));
    }

    const hayResultados = filas.some(tr => tr.style.display !== 'none');
    const empty = document.getElementById('pub-empty');
    if (empty) empty.style.display = hayResultados ? 'none' : 'block';
}

/* =========================================================
   SELECCIÓN MÚLTIPLE
   ========================================================= */
function pubToggleAll(chk) {
    const visibles = Array.from(
        document.querySelectorAll('#pub-tbody tr[data-id]')
    ).filter(tr => tr.style.display !== 'none');
    visibles.forEach(tr => {
        const cb = tr.querySelector('.pub-row-chk');
        if (cb) { cb.checked = chk.checked; tr.classList.toggle('selected', chk.checked); }
    });
    actualizarSelBar();
}

function pubToggleRow(chk) {
    const tr = chk.closest('tr');
    tr.classList.toggle('selected', chk.checked);
    actualizarSelBar();
    const all = document.getElementById('pub-chk-all');
    const visibles = Array.from(document.querySelectorAll('#pub-tbody tr[data-id]'))
        .filter(tr => tr.style.display !== 'none');
    if (all) all.checked = visibles.length > 0 && visibles.every(tr => tr.querySelector('.pub-row-chk')?.checked);
}

function actualizarSelBar() {
    const n = document.querySelectorAll('.pub-row-chk:checked').length;
    const bar = document.getElementById('pub-sel-bar');
    if (!bar) return;
    bar.classList.toggle('show', n > 0);
    const label = document.getElementById('pub-sel-count');
    if (label) label.textContent = n + ' seleccionado' + (n !== 1 ? 's' : '');
}

function pubDeselAll() {
    document.querySelectorAll('.pub-row-chk').forEach(cb => { cb.checked = false; });
    document.querySelectorAll('#pub-tbody tr.selected').forEach(tr => tr.classList.remove('selected'));
    const all = document.getElementById('pub-chk-all');
    if (all) all.checked = false;
    actualizarSelBar();
}

function pubCambiarEstadoSel() {
    const nuevo = cselectGetValue('cs-sel-estado');
    if (!nuevo) return;
    document.querySelectorAll('.pub-row-chk:checked').forEach(cb => {
        const tr = cb.closest('tr');
        const chip = tr.querySelector('.pub-estado-chip');
        if (chip) {
            chip.className = 'chip chip-' + nuevo + ' pub-estado-chip';
            const labels = { publicado: 'Publicado', borrador: 'Borrador', programado: 'Programado' };
            chip.querySelector('span.chip-label').textContent = labels[nuevo] || nuevo;
            tr.dataset.estado = nuevo;
        }
    });
    cselectSetValue('cs-sel-estado', '');
}

function pubEliminarSel() {
    const seleccionados = document.querySelectorAll('.pub-row-chk:checked');
    if (!seleccionados.length) return;
    if (!confirm('¿Eliminar ' + seleccionados.length + ' publicacion(es)?')) return;
    seleccionados.forEach(cb => cb.closest('tr').remove());
    pubDeselAll();
}

/* =========================================================
   DROPDOWN TRES PUNTOS
   ========================================================= */
function pubAbrirMenu(e, id) {
    e.stopPropagation();
    cerrarDropsPub();
    document.getElementById('pub-dd-' + id)?.classList.add('open');
}
function cerrarDropsPub() {
    document.querySelectorAll('.dropdown-pub.open').forEach(d => d.classList.remove('open'));
}
document.addEventListener('click', cerrarDropsPub);

/* =========================================================
   ACCIONES INDIVIDUALES
   ========================================================= */
function pubEditar(id) { window.location.href = 'nueva_publicacion.php?id=' + id; }

function pubDuplicar(id) {
    cerrarDropsPub();
    const tr = document.querySelector('#pub-tbody tr[data-id="' + id + '"]');
    if (!tr) return;
    const clone = tr.cloneNode(true);
    const nuevoId = 'dup-' + Date.now();
    clone.dataset.id = nuevoId;
    clone.dataset.estado = 'borrador';

    const chip = clone.querySelector('.pub-estado-chip');
    if (chip) { chip.className = 'chip chip-borrador pub-estado-chip'; chip.querySelector('span.chip-label').textContent = 'Borrador'; }

    const tituloEl = clone.querySelector('.pub-titulo-link');
    if (tituloEl) tituloEl.textContent = '[Copia] ' + tituloEl.textContent;

    clone.querySelector('.pub-row-chk').checked = false;
    clone.querySelector('.btn-dots').setAttribute('onclick', 'pubAbrirMenu(event,' + JSON.stringify(nuevoId) + ')');
    clone.querySelector('.dropdown-pub').id = 'pub-dd-' + nuevoId;
    tr.after(clone);
}

function pubEliminar(id) {
    cerrarDropsPub();
    if (!confirm('¿Eliminar esta publicacion?')) return;
    document.querySelector('#pub-tbody tr[data-id="' + id + '"]')?.remove();
    actualizarSelBar();
}

/* =========================================================
   MODAL CAMBIAR ESTADO
   ========================================================= */
let _pubModalId = null;

function pubAbrirModalEstado(id) {
    _pubModalId = id;

    document.getElementById('pub-modal').style.display = 'flex';

    // setear valor actual (opcional)
    const row = document.querySelector(`tr[data-id="${id}"]`);
    if (row) {
        const estado = row.dataset.estado;
        cselectSetValue('cs-modal-estado', estado);
    }
}

function pubCerrarModal() {
    document.getElementById('pub-modal').style.display = 'none';
    _pubModalId = null;
}
function pubGuardarEstadoModal() {
    if (!_pubModalId) return;
    const nuevo = cselectGetValue('cs-modal-estado');
    const tr = document.querySelector('#pub-tbody tr[data-id="' + _pubModalId + '"]');
    if (tr) {
        tr.dataset.estado = nuevo;
        const chip = tr.querySelector('.pub-estado-chip');
        if (chip) {
            chip.className = 'chip chip-' + nuevo + ' pub-estado-chip';
            const labels = { publicado: 'Publicado', borrador: 'Borrador', programado: 'Programado' };
            chip.querySelector('span.chip-label').textContent = labels[nuevo];
        }
    }
    pubCerrarModal();
}

document.addEventListener('keydown', e => { if (e.key === 'Escape') { pubCerrarModal(); cerrarModalSubir && cerrarModalSubir(); } });

/* =========================================================
   DROPDOWN GENÉRICO
   ========================================================= */
function toggleDropdown(btn) {
    const menu = btn.nextElementSibling;
    const isOpen = menu.classList.contains('open');
    document.querySelectorAll('.dropdown-menu.open').forEach(m => m.classList.remove('open'));
    if (!isOpen) menu.classList.add('open');
}

/* =========================================================
   CSELECT — Motor de combo box estilizado
   Uso: cselectInit(id, opciones, valorInicial, onChange)
   opciones = [{ value, label }]
   ========================================================= */
const _cselectState = {};

function cselectInit(id, opciones, valorInicial, onChange) {
    const wrap = document.getElementById(id);
    if (!wrap) return;

    _cselectState[id] = { value: valorInicial ?? (opciones[0]?.value ?? ''), onChange };

    const labelInicial = opciones.find(o => o.value === _cselectState[id].value)?.label ?? opciones[0]?.label ?? '';

    wrap.innerHTML = `
        <button type="button" class="cselect-btn" onclick="cselectToggle('${id}')">
            <span class="cselect-btn-text">${labelInicial}</span>
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                <path d="M6 9l6 6 6-6"/>
            </svg>
        </button>
        <div class="cselect-dropdown">
            ${opciones.map(o => `
                <div class="cselect-option${o.value === _cselectState[id].value ? ' selected' : ''}"
                     onclick="cselectSelect('${id}', '${o.value}', this)">
                    ${o.label}
                </div>
            `).join('')}
        </div>`;
}

function cselectToggle(id) {
    const wrap = document.getElementById(id);
    if (!wrap) return;
    const isOpen = wrap.classList.contains('open');
    // Cerrar todos los demás
    document.querySelectorAll('.cselect.open').forEach(el => {
        if (el.id !== id) el.classList.remove('open');
    });
    wrap.classList.toggle('open', !isOpen);
}

function cselectSelect(id, value, optEl) {
    const wrap = document.getElementById(id);
    if (!wrap) return;

    _cselectState[id].value = value;

    // Actualizar texto del botón
    const textEl = wrap.querySelector('.cselect-btn-text');
    if (textEl) textEl.textContent = optEl.textContent.trim();

    // Actualizar clase selected
    wrap.querySelectorAll('.cselect-option').forEach(o => o.classList.remove('selected'));
    optEl.classList.add('selected');

    wrap.classList.remove('open');

    // Callback
    if (_cselectState[id].onChange) _cselectState[id].onChange(value);
}

function cselectGetValue(id) {
    return _cselectState[id]?.value ?? '';
}

function cselectSetValue(id, value) {
    const wrap = document.getElementById(id);
    if (!wrap) return;
    const opt = wrap.querySelector(`.cselect-option[onclick*="'${value}'"]`);
    if (opt) {
        _cselectState[id].value = value;
        const textEl = wrap.querySelector('.cselect-btn-text');
        if (textEl) textEl.textContent = opt.textContent.trim();
        wrap.querySelectorAll('.cselect-option').forEach(o => o.classList.remove('selected'));
        opt.classList.add('selected');
    } else if (value === '') {
        // Reset al primer elemento
        const first = wrap.querySelector('.cselect-option');
        if (first) {
            first.click();
        }
    }
}

// Cerrar cselect al hacer clic fuera
document.addEventListener('click', function (e) {
    if (!e.target.closest('.cselect')) {
        document.querySelectorAll('.cselect.open').forEach(el => el.classList.remove('open'));
    }
});

/* =========================================================
   INIT DOMContentLoaded
   ========================================================= */
document.addEventListener('DOMContentLoaded', async function () {

    /* ── Quill ───────────────────────────────────────────── */
    if (document.getElementById('editor')) {
        window.quill = new Quill('#editor', {
            theme: 'snow',
            placeholder: 'Escribe el contenido de la publicacion aqui...',
            modules: { toolbar: false, syntax: false },
            formats: ['bold', 'italic', 'underline', 'align', 'size', 'image', 'link']
        });
    }

    /* ── Toolbar Quill ───────────────────────────────────── */
    document.querySelectorAll('.qtc-btn[data-action]').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            if (!window.quill && document.getElementById('editor')) {
                window.quill = new Quill('#editor', { theme: 'snow', modules: { toolbar: false } });
            }
            if (!window.quill) return;
            const q = window.quill;
            const action = this.dataset.action;
            if (action === 'bold') { q.format('bold', !q.getFormat().bold); this.classList.toggle('active'); }
            if (action === 'italic') { q.format('italic', !q.getFormat().italic); this.classList.toggle('active'); }
            if (action === 'underline') { q.format('underline', !q.getFormat().underline); this.classList.toggle('active'); }
            if (action === 'align') {
                const ord = [false, 'center', 'right', 'justify'];
                q.format('align', ord[(ord.indexOf(q.getFormat().align) + 1) % ord.length]);
            }
            if (action === 'font') {
                const sizes = [false, 'large', 'small'];
                const cur = q.getFormat().size || false;
                const nxt = sizes[(sizes.indexOf(cur) + 1) % sizes.length];
                if (nxt) q.format('size', nxt);
                else q.removeFormat(q.getSelection()?.index || 0, q.getLength());
            }
            if (action === 'image') {
                const url = prompt('URL de la imagen:');
                if (url) { const r = q.getSelection(true); q.insertEmbed(r.index, 'image', url); }
            }
        });
    });

    /* ── Toggle switches ─────────────────────────────────── */
    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('toggle-input')) {
            const lbl = e.target.nextElementSibling;
            if (lbl) lbl.style.backgroundColor = e.target.checked ? '#0088FF' : '';
        }
    });
    document.querySelectorAll('.toggle-input:checked').forEach(inp => {
        const lbl = inp.nextElementSibling;
        if (lbl) lbl.style.backgroundColor = '#0088FF';
    });

    /* ── Cerrar dropdowns de archivos ────────────────────── */
    document.addEventListener('click', function (e) {
        if (!e.target.closest('[id^="fpc-dd-"]') && !e.target.closest('.fpc-menu-btn')) {
            document.querySelectorAll('[id^="fpc-dd-"]').forEach(d => d.style.display = 'none');
        }
    });

    /* ── cselects de publicaciones.php ──────────────────── */
    if (document.getElementById('cs-filtro-tipo')) {
        cselectInit('cs-filtro-tipo', [
            { value: '', label: 'Todos los tipos' },
            { value: 'Noticias', label: 'Noticias' },
            { value: 'Comunicados', label: 'Comunicados' },
            { value: 'Eventos', label: 'Eventos' },
            { value: 'Boletines', label: 'Boletines' },
            { value: 'Convenios', label: 'Convenios' },
            { value: 'Cursos', label: 'Cursos' },
            { value: 'Reconocimiento', label: 'Reconocimientos' },
            { value: 'Historia y Resena', label: 'Historia y reseña' },
            { value: 'Mision Vision Valores', label: 'Misión, visión y valores' },
            { value: 'Junta Directiva', label: 'Junta directiva' },
            { value: 'Galeria de Decanos', label: 'Galería de decanos' },
            { value: 'Organigrama', label: 'Organigrama' },
            { value: 'pronunciamiento', label: 'Pronunciamiento' },
            { value: 'videos', label: 'Videos institucionales' },
        ], '', filtrarPublicaciones);
    }
    if (document.getElementById('cs-filtro-estado')) {
        cselectInit('cs-filtro-estado', [
            { value: '', label: 'Todos los estados' },
            { value: 'publicado', label: 'Publicado' },
            { value: 'borrador', label: 'Borrador' },
            { value: 'programado', label: 'Programado' },
        ], '', filtrarPublicaciones);
    }
    if (document.getElementById('cs-filtro-orden')) {
        cselectInit('cs-filtro-orden', [
            { value: 'fecha-desc', label: 'Más recientes' },
            { value: 'fecha-asc', label: 'Más antiguos' },
            { value: 'titulo-asc', label: 'Título A–Z' },
            { value: 'titulo-desc', label: 'Título Z–A' },
            { value: 'vistas-desc', label: 'Más vistas' },
        ], 'fecha-desc', filtrarPublicaciones);
    }
    if (document.getElementById('cs-sel-estado')) {
        cselectInit('cs-sel-estado', [
            { value: '', label: 'Cambiar estado…' },
            { value: 'publicado', label: 'Publicar' },
            { value: 'borrador', label: 'Mover a borrador' },
            { value: 'programado', label: 'Programar' },
        ], '', pubCambiarEstadoSel);
    }
    if (document.getElementById('cs-modal-estado')) {
        cselectInit('cs-modal-estado', [
            { value: 'publicado', label: 'Publicado' },
            { value: 'borrador', label: 'Borrador' },
            { value: 'programado', label: 'Programado' },
        ], 'borrador', function (val) {
            // Actualizar descripción en el modal
            const desc = document.getElementById('pub-modal-estado-desc');
            if (!desc) return;
            const textos = {
                publicado: 'La publicación será visible para todos los visitantes del portal.',
                borrador: 'La publicación no será visible. Solo puede verla el administrador.',
                programado: 'La publicación se publicará automáticamente en la fecha indicada.',
            };
            desc.textContent = textos[val] || '';
            desc.dataset.estado = val;
        });
    }

    /* ── cselects de nueva_publicacion.php ──────────────── */
    if (document.getElementById('cs-estado-pub')) {
        cselectInit('cs-estado-pub', [
            { value: 'borrador', label: 'Borrador' },
            { value: 'publicado', label: 'Publicado' },
            { value: 'programado', label: 'Programado' },
        ], 'borrador');
    }

    /* ── TIPOS: cargar desde API (con fallback hardcodeado) ─ */
    if (document.getElementById('cs-tipo')) {

        const tiposFallback = [
            { value: 'noticias', label: 'Noticia' },
            { value: 'comunicados', label: 'Comunicado' },
            { value: 'eventos', label: 'Evento' },
            { value: 'boletines', label: 'Boletín' },
            { value: 'convenios', label: 'Convenio' },
            { value: 'cursos', label: 'Curso' },
            { value: 'reconocimientos', label: 'Reconocimiento' },
            { value: 'historia', label: 'Historia y reseña (CPL)' },
            { value: 'mision', label: 'Misión, visión y valores' },
            { value: 'junta-directiva', label: 'Junta directiva actual' },
            { value: 'galeria-decanos', label: 'Galería de decanos' },
            { value: 'organigrama', label: 'Organigrama estructural' },
        ];

        // Mapa slug → id (fallback)
        window._tcSlugToId = {};
        window._tcSlugToNombre = {};

        let tiposOpciones = tiposFallback;

        try {
            const res = await fetch('../../api/tipo_contenido.php?action=listar');
            const json = await res.json();
            if (json.ok && json.data.length > 0) {
                const activos = json.data.filter(t => t.tc_estado == 1);
                tiposOpciones = activos.map(t => ({
                    value: t.tc_slug.replace('/', ''),
                    label: t.tc_nombre,
                    tc_id: t.tc_id
                }));
                activos.forEach(t => {
                    const slug = t.tc_slug.replace('/', '');
                    window._tcSlugToId[slug] = t.tc_id;
                    window._tcSlugToNombre[slug] = t.tc_nombre;
                });
            }
        } catch (e) {
            console.warn('Tipos desde API no disponibles, usando fallback');
        }

        cselectInit('cs-tipo', tiposOpciones, tiposOpciones[0]?.value || 'noticias', actualizarTipo);
        actualizarTipo();
    }

    /* ── ETIQUETAS: cargar desde API (con fallback) ────────── */
    if (document.getElementById('cs-etiqueta')) {

        const etiFallback = [
            { value: '', label: 'Seleccionar etiqueta' },
            { value: 'CPL', label: 'CPL' },
            { value: 'Institucional', label: 'Institucional' },
            { value: 'Nacional', label: 'Nacional' },
            { value: 'Internacional', label: 'Internacional' },
            { value: 'Capacitacion', label: 'Capacitación' },
            { value: 'Eventos', label: 'Eventos' },
            { value: 'Comunicados', label: 'Comunicados' },
            { value: 'Documentos Oficiales', label: 'Documentos oficiales' },
        ];

        window._etiNombreToId = {};
        let etiOpciones = etiFallback;

        try {
            const res = await fetch('../../api/etiquetas.php?action=listar');
            const json = await res.json();
            if (json.ok && json.data.length > 0) {
                const activas = json.data.filter(e => e.eti_estado == 1);
                etiOpciones = [
                    { value: '', label: 'Seleccionar etiqueta' },
                    ...activas.map(e => ({ value: e.eti_nombre, label: e.eti_nombre }))
                ];
                activas.forEach(e => { window._etiNombreToId[e.eti_nombre] = e.eti_id; });
            }
        } catch (e) {
            console.warn('Etiquetas desde API no disponibles, usando fallback');
        }

        cselectInit('cs-etiqueta', etiOpciones, '', function (val) {
            if (val) { _insertarTag(val); cselectSetValue('cs-etiqueta', ''); }
        });
    }

    /* ── cselects modalidad/distinción ──────────────────── */
    if (document.getElementById('cs-modalidad-curso')) {
        cselectInit('cs-modalidad-curso', [
            { value: '', label: 'Seleccionar modalidad' },
            { value: 'presencial', label: 'Presencial' },
            { value: 'virtual', label: 'Virtual' },
            { value: 'hibrido', label: 'Híbrido' },
        ], '');
    }
    if (document.getElementById('cs-tipo-distincion')) {
        cselectInit('cs-tipo-distincion', [
            { value: '', label: 'Seleccionar tipo' },
            { value: 'merito', label: 'Mérito profesional' },
            { value: 'trayectoria', label: 'Trayectoria' },
            { value: 'honorifica', label: 'Honorífica' },
        ], '');
    }

    /* ── Junta y Galería: primer item por defecto ─────── */
    if (document.getElementById('junta-miembros-lista')) agregarMiembroJunta();
    if (document.getElementById('galeria-decanos-lista')) agregarDecano();

    /* ── Destacado: escuchar toggle para reflejar estrella ── */
    // El checkbox "Destacado" en el panel lateral
    document.querySelectorAll('.toggle-input').forEach(inp => {
        if (inp.id || inp.closest('[data-tipo="destacado"]')) {
            inp.addEventListener('change', function () {
                // Buscar si hay un span de estrella cerca del título
                const titleInput = document.querySelector('#bloque-info-general input[type="text"]');
                if (!titleInput) return;
                // Pequeño ícono de estrella junto al label
                let starEl = document.getElementById('np-star-preview');
                if (!starEl) {
                    starEl = document.createElement('span');
                    starEl.id = 'np-star-preview';
                    starEl.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-amber-400" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>';
                    starEl.style.cssText = 'display:inline-flex;align-items:center;margin-left:6px;vertical-align:middle';
                    titleInput.parentElement.style.position = 'relative';
                }
                const label = titleInput.previousElementSibling;
                if (label) {
                    if (this.checked) {
                        if (!label.contains(starEl)) label.appendChild(starEl);
                    } else {
                        starEl.remove();
                    }
                }
            });
        }
    });

    /* ── Valores Institucionales ────────────────────────── */
    mvRenderizarTabla();

    /* ── Tipos de contenido (tipo.php) ─────────────────── */
    if (document.getElementById('tabla-tipos')) {
        cargarTabla();
        initToggles();
    }
    if (document.getElementById('eti-tbody')) {
        etiCargarTabla();
    }

}); /* fin DOMContentLoaded */
/* =========================================================
   ACCIONES TOOLBAR QUILL
   ========================================================= */
function guardarContenido() { mostrarToast('Contenido guardado correctamente', 'success'); }
function modoEdicion() { window.quill?.focus(); mostrarToast('Modo edicion activo', 'info'); }
function limpiarEditor() {
    if (!window.quill) return;
    if (confirm('¿Limpiar todo el contenido del editor?')) {
        window.quill.setContents([]);
        mostrarToast('Contenido eliminado', 'danger');
    }
}
function mostrarToast(msg, tipo) {
    const colores = { success: '#22c55e', info: '#6b7280', danger: '#ef4444' };
    const t = document.createElement('div');
    t.style.cssText = `position:fixed;bottom:24px;right:24px;background:${colores[tipo] || '#374151'};color:#fff;padding:10px 18px;border-radius:10px;font-size:13px;font-weight:500;z-index:9999;box-shadow:0 4px 16px rgba(0,0,0,.15);transition:opacity .3s`;
    t.textContent = msg;
    document.body.appendChild(t);
    setTimeout(() => { t.style.opacity = '0'; setTimeout(() => t.remove(), 300); }, 2200);
}

/* =========================================================
   CONTADOR DE CARACTERES
   ========================================================= */
function contarChars(textarea, counterId) {
    const counter = document.getElementById(counterId);
    if (!counter) return;
    const max = parseInt(textarea.getAttribute('maxlength') || '9999');
    const len = textarea.value.length;
    counter.textContent = len + ' / ' + max;
    counter.classList.remove('warn', 'over');
    if (len > max * 0.85) counter.classList.add('warn');
    if (len >= max) counter.classList.add('over');
}

/* =========================================================
   TAGS
   ========================================================= */
function agregarTag() {
    const input = document.getElementById('nueva-etiqueta');
    const val = input?.value.trim();
    if (!val) return;
    _insertarTag(val);
    input.value = '';
}
async function _insertarTag(val) {
    const container = document.getElementById('tags-container');
    if (!container) return;

    const existentes = Array.from(container.querySelectorAll('.tag-item'))
        .map(s => s.textContent.trim().replace('×', '').trim());
    if (existentes.includes(val)) return;

    // ¿Ya existe en las etiquetas cargadas?
    let etiId = window._etiNombreToId?.[val] || null;

    // Si no existe, crearla en BD
    if (!etiId) {
        try {
            const res = await fetch('../../api/etiquetas.php?action=crear', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ eti_nombre: val, eti_estado: 1 })
            });
            const json = await res.json();
            if (json.ok) {
                etiId = json.id;
                // Registrar en el mapa para futuras referencias
                if (window._etiNombreToId) window._etiNombreToId[val] = etiId;
            }
        } catch (e) {
            console.warn('No se pudo crear etiqueta en BD:', e);
        }
    }

    const span = document.createElement('span');
    span.className = 'tag-item';
    if (etiId) span.dataset.etiId = etiId;
    span.innerHTML = `${val} <button onclick="quitarTag(this)">×</button>`;
    container.appendChild(span);
}
function quitarTag(btn) { btn.closest('.tag-item').remove(); }

/* =========================================================
   TIPO DE CONTENIDO
   ========================================================= */
function actualizarTipo() {
    const val = cselectGetValue('cs-tipo') || '';
    if (!val) return;

    const slugMap = {
        'noticias': 'noticia',
        'comunicados': 'comunicado',
        'eventos': 'evento',
        'boletines': 'boletin',
        'convenios': 'convenio',
        'cursos': 'curso',
        'reconocimientos': 'reconocimiento',
        'historia': 'historia',
        'mision': 'mision',
        'junta-directiva': 'junta',
        'galeria-decanos': 'galeria',
        'organigrama': 'organigrama',
        'pronunciamiento': 'pronunciamiento',
        'pronunciamientos': 'pronunciamiento',
        'videos': 'videos',
        'videos-institucionales': 'videos',
        'noticia': 'noticia',
        'comunicado': 'comunicado',
        'evento': 'evento',
        'boletin': 'boletin',
        'convenio': 'convenio',
        'curso': 'curso',
        'reconocimiento': 'reconocimiento',
        'historia-resena': 'historia',
        'mision-vision-valores': 'mision',
        'junta': 'junta',
        'galeria': 'galeria',
    };

    const panelKey = slugMap[val] || val;

    // Tipos que ocultan info general Y editor (tienen su propio layout completo)
    const tiposEspeciales = ['reconocimiento', 'historia', 'mision', 'junta', 'galeria', 'organigrama'];
    const esEspecial = tiposEspeciales.includes(panelKey);

    const bloqueInfo = document.getElementById('bloque-info-general');
    const bloqueEditor = document.getElementById('bloque-editor');

    // Videos: oculta editor pero mantiene info general
    const ocultarEditor = esEspecial || panelKey === 'videos';

    if (bloqueEditor) bloqueEditor.style.display = ocultarEditor ? 'none' : '';
    if (bloqueInfo) bloqueInfo.style.display = esEspecial ? 'none' : '';

    // Ocultar todos los paneles
    const todosPaneles = [
        'campos-noticia', 'campos-comunicado', 'campos-evento',
        'campos-boletin', 'campos-convenio', 'campos-curso',
        'campos-reconocimiento', 'campos-historia', 'campos-mision',
        'campos-junta', 'campos-galeria', 'campos-organigrama',
        'campos-pronunciamiento', 'campos-videos', 'campos-valor'
    ];
    todosPaneles.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.classList.add('hidden');
    });

    // Mostrar panel correcto
    const target = document.getElementById('campos-' + panelKey);
    if (target) target.classList.remove('hidden');
}
/* =========================================================
   MODAL SUBIR ARCHIVOS
   ========================================================= */
let archivosAdjuntos = [];
let mediaSeleccionados = [];
let filtroTipoMedia = '';

function abrirModalSubir() {
    document.getElementById('modal-subir').classList.add('active');
    document.body.style.overflow = 'hidden';
    resetearEstadoUpload();
}
function cerrarModalSubir() {
    document.getElementById('modal-subir').classList.remove('active');
    document.body.style.overflow = '';
    mediaSeleccionados = [];
    actualizarBotonConfirmar();
}
function cerrarModalSubirFuera(e) {
    if (e.target === document.getElementById('modal-subir')) cerrarModalSubir();
}

function cambiarTab(tab, btn) {
    document.querySelectorAll('.modal-tab').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('tab-computadora').classList.add('hidden');
    document.getElementById('tab-multimedia').classList.add('hidden');
    document.getElementById('tab-' + tab).classList.remove('hidden');
}

function resetearEstadoUpload() {
    _mostrarEstado('default');
    const inp = document.getElementById('file-input-modal');
    if (inp) inp.value = '';
}
function _mostrarEstado(estado, nombre, errorMsg) {
    ['default', 'loading', 'success', 'error'].forEach(s => document.getElementById('upload-state-' + s)?.classList.add('hidden'));
    document.getElementById('upload-state-' + estado)?.classList.remove('hidden');
    if (nombre) {
        const fnL = document.getElementById('upload-filename-loading');
        const fnS = document.getElementById('upload-filename-success');
        if (fnL) fnL.textContent = nombre;
        if (fnS) fnS.textContent = nombre;
    }
    if (errorMsg) { const errEl = document.getElementById('upload-error-msg'); if (errEl) errEl.textContent = errorMsg; }
}

function handleFileInputChange(input) { if (input.files?.length) procesarArchivo(input.files[0]); }
function handleModalDrop(event) {
    event.preventDefault();
    document.getElementById('modal-drop-zone')?.classList.remove('dragging');
    const file = event.dataTransfer.files[0];
    if (file) procesarArchivo(file);
}
function handleDrop(event) {
    event.preventDefault();
    document.getElementById('drop-zone')?.classList.remove('dragging');
    const file = event.dataTransfer.files[0];
    if (file) { abrirModalSubir(); setTimeout(() => procesarArchivo(file), 300); }
}

function procesarArchivo(file) {
    const formatos = [
        'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf',
        'video/mp4', 'video/webm', 'video/quicktime', 'video/x-msvideo', 'video/mpeg', 'video/3gpp'
    ];
    const maxSize = 5120 * 1024 * 1024; // 5 GB
    if (!formatos.includes(file.type) && !file.type.startsWith('video/')) {
        _mostrarEstado('error', null, 'Formato no permitido. Use JPG, PNG, PDF o Vídeo (MP4, WEBM, MOV).');
        setTimeout(resetearEstadoUpload, 3500);
        return;
    }
    if (file.size > maxSize) {
        _mostrarEstado('error', null, 'El archivo supera el límite de 5 GB.');
        setTimeout(resetearEstadoUpload, 3500);
        return;
    }
    _mostrarEstado('loading', file.name);
    setTimeout(() => {
        _mostrarEstado('success', file.name);
        const ext = file.name.split('.').pop().toLowerCase();
        const tipo = ['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext) ? 'img' : (ext === 'pdf' ? 'doc' : 'vid');
        const sizeStr = file.size > 1024 * 1024 ? (file.size / (1024 * 1024)).toFixed(1) + ' MB' : Math.round(file.size / 1024) + ' KB';
        mediaSeleccionados.push({ nombre: file.name, size: sizeStr, tipo, origen: 'computadora' });
        actualizarBotonConfirmar();
        setTimeout(resetearEstadoUpload, 1500);
    }, 1200);
}

function toggleMediaSelect(card, nombre, size, tipo) {
    card.classList.toggle('selected');
    const ya = mediaSeleccionados.findIndex(m => m.nombre === nombre && m.origen === 'multimedia');
    if (card.classList.contains('selected')) { if (ya === -1) mediaSeleccionados.push({ nombre, size, tipo, origen: 'multimedia' }); }
    else { if (ya !== -1) mediaSeleccionados.splice(ya, 1); }
    actualizarBotonConfirmar();
    const cnt = document.getElementById('multimedia-sel-count');
    if (cnt) {
        const n = mediaSeleccionados.filter(m => m.origen === 'multimedia').length;
        cnt.textContent = n > 0 ? n + ' archivo' + (n > 1 ? 's' : '') + ' seleccionado' + (n > 1 ? 's' : '') : '';
        cnt.classList.toggle('hidden', n === 0);
    }
}
function actualizarBotonConfirmar() {
    const btn = document.getElementById('btn-modal-confirmar');
    if (btn) btn.disabled = mediaSeleccionados.length === 0;
}
function confirmarArchivos() {
    mediaSeleccionados.forEach(arch => { if (!archivosAdjuntos.find(a => a.nombre === arch.nombre)) archivosAdjuntos.push(arch); });
    renderizarArchivos();
    cerrarModalSubir();
}

function filtrarTipoMedia(btn, tipo) {
    document.querySelectorAll('.media-filter-chip').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    filtroTipoMedia = tipo;
    aplicarFiltroMedia();
}
function filtrarMultimedia() { aplicarFiltroMedia(); }
function aplicarFiltroMedia() {
    const q = (document.getElementById('multimedia-search')?.value || '').toLowerCase();
    document.querySelectorAll('.media-select-card').forEach(card => {
        const matchQ = !q || (card.dataset.nombre || '').includes(q);
        const matchT = !filtroTipoMedia || card.dataset.tipo === filtroTipoMedia;
        card.style.display = (matchQ && matchT) ? '' : 'none';
    });
}

/* =========================================================
   RENDERIZAR ARCHIVOS
   ========================================================= */
function renderizarArchivos() {
    const grid = document.getElementById('archivos-grid');
    const dropZ = document.getElementById('drop-zone');
    const btnMas = document.getElementById('btn-agregar-mas');
    if (!grid) return;
    grid.innerHTML = '';
    if (archivosAdjuntos.length === 0) {
        grid.classList.add('hidden');
        if (dropZ) dropZ.style.display = 'flex';
        if (btnMas) btnMas.classList.add('hidden');
        return;
    }
    if (dropZ) dropZ.style.display = 'none';
    grid.classList.remove('hidden');
    if (btnMas) btnMas.classList.remove('hidden');
    archivosAdjuntos.forEach((arch, idx) => grid.appendChild(_crearCardArchivo(arch, idx)));
}

function _crearCardArchivo(arch, idx) {
    const ext = arch.nombre.split('.').pop().toLowerCase();
    const thumb = arch.tipo === 'img' ? 'thumb-img' : arch.tipo === 'doc' ? 'thumb-pdf' : 'thumb-gray';
    const badge = ext === 'pdf' ? 'badge-pdf' : ['jpg', 'jpeg'].includes(ext) ? 'badge-jpg' : ext === 'png' ? 'badge-png' : 'badge-def';
    const iconSVG = arch.tipo === 'img'
        ? `<svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>`
        : arch.tipo === 'doc'
            ? `<svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>`
            : `<svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.723v6.554a1 1 0 01-1.447.894L15 14M3 8a2 2 0 012-2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8z"/></svg>`;
    const card = document.createElement('div');
    card.className = 'file-preview-card';
    card.innerHTML = `
        <div class="fpc-top">
            <button class="fpc-menu-btn" onclick="toggleFpcMenu(this,${idx})">···</button>
            <div class="fpc-checkbox" onclick="toggleFpcCheck(this)"></div>
        </div>
        <div class="fpc-thumb ${thumb}">${iconSVG}</div>
        <div class="fpc-info">
            <p class="fpc-name" title="${arch.nombre}">${arch.nombre}</p>
            <div class="fpc-meta"><span class="fpc-size">${arch.size}</span><span class="fpc-badge ${badge}">${ext.toUpperCase()}</span></div>
        </div>
        <div id="fpc-dd-${idx}" style="display:none;position:absolute;right:8px;top:36px;background:#fff;border:1px solid #e5e7eb;border-radius:10px;box-shadow:0 8px 24px rgba(0,0,0,.12);min-width:150px;z-index:50;padding:4px;">
            <div class="fpc-dd-item" onclick="copiarEnlaceArchivo(${idx})">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
                Copiar enlace
            </div>
            <div style="height:1px;background:#f3f4f6;margin:3px 0;"></div>
            <div class="fpc-dd-item fpc-dd-danger" onclick="eliminarArchivo(${idx})">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                Eliminar
            </div>
        </div>`;
    return card;
}

function toggleFpcMenu(btn, idx) {
    const dd = document.getElementById('fpc-dd-' + idx);
    if (!dd) return;
    const abierto = dd.style.display === 'block';
    document.querySelectorAll('[id^="fpc-dd-"]').forEach(d => d.style.display = 'none');
    if (!abierto) dd.style.display = 'block';
}
function toggleFpcCheck(el) {
    el.classList.toggle('checked');
    el.innerHTML = el.classList.contains('checked')
        ? `<svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>`
        : '';
}
function eliminarArchivo(idx) { archivosAdjuntos.splice(idx, 1); renderizarArchivos(); }
function copiarEnlaceArchivo(idx) {
    const arch = archivosAdjuntos[idx];
    if (arch) { navigator.clipboard.writeText('/uploads/' + arch.nombre).catch(() => { }); mostrarToast('Enlace copiado', 'success'); }
}

/* =========================================================
   FOTO UPLOAD (tipos especiales)
   ========================================================= */
window._fotosEspeciales = window._fotosEspeciales || {};

function previewFoto(input, wrapId) {
    const file = input.files?.[0];
    if (!file) return;
    // Preview inmediato
    const reader = new FileReader();
    reader.onload = e => {
        const wrap = document.getElementById(wrapId);
        if (wrap) wrap.innerHTML = `<img src="${e.target.result}" style="width:110px;height:130px;object-fit:cover;border-radius:10px;">`;
    };
    reader.readAsDataURL(file);
    // Subir al servidor
    _subirFotoEspecial(file, input.id);
}

function previewFotoWide(input, wrapId) {
    const file = input.files?.[0];
    if (!file) return;
    // Preview inmediato
    const reader = new FileReader();
    reader.onload = e => {
        const wrap = document.getElementById(wrapId);
        if (wrap) wrap.innerHTML = `<img src="${e.target.result}" style="width:100%;max-height:320px;object-fit:cover;border-radius:12px;">`;
    };
    reader.readAsDataURL(file);
    // Subir al servidor
    _subirFotoEspecial(file, input.id);
}

async function _subirFotoEspecial(file, inputId) {
    try {
        const fd = new FormData();
        fd.append('archivo', file);
        const res = await fetch('../../api/multimedia.php?action=subir', { method: 'POST', body: fd });
        const json = await res.json();
        if (json.ok) {
            // Guardar ruta para usarla al guardar la publicación
            window._fotosEspeciales[inputId] = json.ruta;
            console.log('Foto especial subida:', inputId, json.ruta);
        } else {
            console.error('Error subiendo foto especial:', json.msg);
        }
    } catch (e) {
        console.error('Error subiendo foto especial:', e);
    }
}

function triggerFotoUpload(inputId) {
    const input = document.getElementById(inputId);
    if (input) input.click();
}
/* =========================================================
   JUNTA DIRECTIVA — miembros dinámicos
   ========================================================= */
let _juntaCount = 0;

function agregarMiembroJunta() {
    const lista = document.getElementById('junta-miembros-lista');
    if (!lista) return;
    _juntaCount++;
    const idx = _juntaCount;
    const div = document.createElement('div');
    div.className = 'miembro-card';
    div.id = 'miembro-junta-' + idx;
    div.innerHTML = `
        <div class="miembro-card-header">
            <span class="miembro-card-num">Miembro ${idx}</span>
            <button type="button" class="miembro-card-del" onclick="document.getElementById('miembro-junta-${idx}').remove()">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="miembro-card-body">
            <div class="tipo-foto-row">
                <div class="tipo-foto-upload" onclick="triggerFotoUpload('foto-junta-${idx}')">
                    <input type="file" id="foto-junta-${idx}" class="hidden" accept="image/*" onchange="previewFoto(this,'prev-junta-${idx}')">
                    <div id="prev-junta-${idx}" class="foto-preview-wrap">
                        <div class="foto-placeholder">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span class="text-xs text-gray-400 mt-1">Foto</span>
                            <span class="foto-upload-btn">Subir</span>
                        </div>
                    </div>
                </div>
                <div class="tipo-foto-fields">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-[6px]">Nombres y apellidos <span class="text-red-400">*</span></label>
                        <input type="text" placeholder="Ej: María Castañeda Barbarán"
                            class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-colors" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-[6px]">Cargo <span class="text-red-400">*</span></label>
                        <input type="text" placeholder="Ej: Director de asuntos profesionales"
                            class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-colors" />
                    </div>
                </div>
            </div>
        </div>`;
    lista.appendChild(div);
}

/* =========================================================
   GALERÍA DE DECANOS — decanos dinámicos*/
let _decanoCount = 0;

function agregarDecano() {
    const lista = document.getElementById('galeria-decanos-lista');
    if (!lista) return;
    _decanoCount++;
    const idx = _decanoCount;
    const pidx = 'p' + idx + '_1';
    const div = document.createElement('div');
    div.className = 'miembro-card';
    div.id = 'decano-' + idx;
    div.innerHTML = `
        <div class="miembro-card-header">
            <span class="miembro-card-num">Decano ${idx}</span>
            <button type="button" class="miembro-card-del" onclick="document.getElementById('decano-${idx}').remove()">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="miembro-card-body">
            <div class="tipo-foto-row">
                <div class="tipo-foto-upload" onclick="triggerFotoUpload('foto-decano-${idx}')">
                    <input type="file" id="foto-decano-${idx}" class="hidden" accept="image/*" onchange="previewFoto(this,'prev-decano-${idx}')">
                    <div id="prev-decano-${idx}" class="foto-preview-wrap">
                        <div class="foto-placeholder">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <span class="text-xs text-gray-400 mt-1">Foto</span>
                            <span class="foto-upload-btn">Subir</span>
                        </div>
                    </div>
                </div>
                <div class="tipo-foto-fields">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-[6px]">Nombres y apellidos <span class="text-red-400">*</span></label>
                        <input type="text" placeholder="Ej: José Antonio Trujillo Ripamontti"
                            class="w-full border border-gray-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-primary/30 focus:border-primary transition-colors" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-[6px]">Periodos de gestion <span class="text-red-400">*</span></label>
                        <div class="periodos-lista" id="periodos-decano-${idx}">
                            <div class="periodo-item">
                                <input type="text" id="${pidx}" placeholder="Ej: Consejo Directivo 1993-1998" />
                                <button type="button" class="btn-del-periodo" onclick="this.closest('.periodo-item').remove()">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                        </div>
                        <button type="button" class="btn-add-periodo mt-2" onclick="agregarPeriodo('periodos-decano-${idx}')">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            Agregar periodo
                        </button>
                    </div>
                </div>
            </div>
        </div>`;
    lista.appendChild(div);
}

function agregarPeriodo(listaId) {
    const lista = document.getElementById(listaId);
    if (!lista) return;
    const div = document.createElement('div');
    div.className = 'periodo-item';
    div.innerHTML = `
        <input type="text" placeholder="Ej: Consejo Directivo 2002-2004" />
        <button type="button" class="btn-del-periodo" onclick="this.closest('.periodo-item').remove()">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>`;
    lista.appendChild(div);
}

/* =========================================================
   JS TIPOS DE CONTENIDO — CRUD (tipo_contenido.php)
   ========================================================= */
const API = '../../api/tipo_contenido.php';
function escHtml(s) { return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
function initToggles() { document.querySelectorAll('.toggle-input').forEach(i => { const l = i.nextElementSibling; if (l) l.style.backgroundColor = i.checked ? '#0088FF' : ''; }) }
function toast(msg, ok = true) {
    const el = document.getElementById('toast');
    if (!el) return;
    document.getElementById('toast-msg').textContent = msg;
    el.className = `fixed bottom-6 right-6 z-50 flex items-center gap-3 text-white text-sm px-4 py-3 rounded-xl shadow-xl ${ok ? 'bg-gray-900' : 'bg-red-600'}`;
    el.classList.remove('hidden');
    setTimeout(() => el.classList.add('hidden'), 3000);
}
function toggleMenu(btn) { const m = btn.nextElementSibling; const open = m.classList.contains('hidden'); cerrarMenus(); if (open) m.classList.remove('hidden'); }
function cerrarMenus() { document.querySelectorAll('.menu-opciones').forEach(m => m.classList.add('hidden')); }
document.addEventListener('click', e => { if (!e.target.closest('.relative')) cerrarMenus(); });

async function cargarTabla() {
    const tbody = document.getElementById('tabla-tipos');
    if (!tbody) return;
    tbody.innerHTML = '<tr><td colspan="7" class="px-6 py-10 text-center text-gray-400 text-sm">Cargando...</td></tr>';
    try {
        const res = await fetch(API + '?action=listar');
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg);
        if (json.data.length === 0) { tbody.innerHTML = '<tr><td colspan="7" class="px-6 py-10 text-center text-gray-400 text-sm">No hay tipos configurados aun.</td></tr>'; return; }
        tbody.innerHTML = json.data.map(t => `
            <tr class="border-b border-gray-50 hover:bg-gray-50 transition-colors">
                <td class="px-6 py-4 font-medium text-gray-900">${escHtml(t.tc_nombre)}</td>
                <td class="px-6 py-4"><span class="slug-badge">${escHtml(t.tc_slug)}</span></td>
                <td class="px-6 py-4 text-gray-500">${escHtml(t.tc_descripcion || '—')}</td>
                <td class="px-6 py-4 text-gray-700">${t.total_campos}</td>
                <td class="px-6 py-4 text-gray-700">${t.total_publicaciones}</td>
                <td class="px-6 py-4">${t.tc_estado == 1 ? '<span class="chip-activo">Activo</span>' : '<span class="chip-inactivo">Inactivo</span>'}</td>
                <td class="px-6 py-4">
                    <div class="relative">
                        <button onclick="toggleMenu(this)" class="w-8 h-8 flex items-center justify-center rounded-full bg-gray-100 hover:bg-gray-200 transition text-base">⋯</button>
                        <div class="menu-opciones hidden absolute right-0 mt-2 w-44 bg-white border border-gray-200 rounded-lg shadow-lg z-10">
                            <button class="opcion-menu" onclick="editarTipo(${t.tc_id});cerrarMenus()"><svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487z"/></svg>Editar</button>
                            <button class="opcion-menu" onclick="cambiarEstado(${t.tc_id});cerrarMenus()"><svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg>Cambiar Estado</button>
                            <button class="opcion-menu text-red-500" onclick="pedirEliminar(${t.tc_id},'${escHtml(t.tc_nombre)}');cerrarMenus()"><svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>Eliminar</button>
                        </div>
                    </div>
                </td>
            </tr>`).join('');
    } catch (e) { tbody.innerHTML = `<tr><td colspan="7" class="px-6 py-8 text-center text-red-400 text-sm">Error: ${e.message}</td></tr>`; }
}

function abrirModal() {
    const m = document.getElementById('modal-tipo'); if (!m) return;
    document.getElementById('edit-id').value = '';
    document.getElementById('modal-titulo').textContent = 'Crear tipo de contenido';
    document.getElementById('btn-guardar').textContent = 'Aceptar';
    ['inp-nombre', 'inp-slug', 'inp-desc'].forEach(id => { const el = document.getElementById(id); if (el) el.value = ''; });
    const te = document.getElementById('tog-estado'); if (te) te.checked = true;
    const ta = document.getElementById('tog-aprobacion'); if (ta) ta.checked = false;
    const tm = document.getElementById('tog-menu'); if (tm) tm.checked = true;
    const lc = document.getElementById('lista-campos'); if (lc) lc.innerHTML = '';
    ['err-nombre', 'err-slug'].forEach(id => document.getElementById(id)?.classList.add('hidden'));
    initToggles();
    m.classList.add('active');
    document.body.style.overflow = 'hidden';
}
function cerrarModal() {
    const m = document.getElementById('modal-tipo'); if (!m) return;
    m.classList.remove('active'); document.body.style.overflow = '';
}
function cerrarModalFuera(e) { if (e.target === document.getElementById('modal-tipo')) cerrarModal(); }

async function editarTipo(id) {
    try {
        const res = await fetch(API + `?action=obtener&id=${id}`);
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg);
        const t = json.data;
        document.getElementById('edit-id').value = t.tc_id;
        document.getElementById('modal-titulo').textContent = 'Editar tipo de contenido';
        document.getElementById('btn-guardar').textContent = 'Guardar cambios';
        document.getElementById('inp-nombre').value = t.tc_nombre;
        document.getElementById('inp-slug').value = t.tc_slug;
        document.getElementById('inp-desc').value = t.tc_descripcion || '';
        document.getElementById('tog-estado').checked = t.tc_estado == 1;
        document.getElementById('tog-aprobacion').checked = t.tc_req_aprobacion == 1;
        document.getElementById('tog-menu').checked = t.tc_menu_publico == 1;
        document.getElementById('lista-campos').innerHTML = '';
        (t.campos || []).forEach(c => agregarCampo(c.tcam_nombre, c.tcam_tipo, c.tcam_requerido == 1));
        ['err-nombre', 'err-slug'].forEach(id => document.getElementById(id)?.classList.add('hidden'));
        initToggles();
        document.getElementById('modal-tipo').classList.add('active');
        document.body.style.overflow = 'hidden';
    } catch (e) { toast('Error: ' + e.message, false); }
}

function agregarCampo(nombre = '', tipo = 'texto', requerido = false) {
    const lista = document.getElementById('lista-campos');
    if (!lista) return;
    const div = document.createElement('div');
    div.className = 'campo-item flex items-center gap-2 bg-gray-50 border border-gray-200 rounded-lg px-3 py-2';
    const tipos = ['texto', 'numero', 'fecha', 'imagen', 'archivo', 'booleano'];
    const opts = tipos.map(t => `<option value="${t}"${t === tipo ? ' selected' : ''}>${t.charAt(0).toUpperCase() + t.slice(1)}</option>`).join('');
    div.innerHTML = `
        <span class="text-gray-300 cursor-grab"><svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><circle cx="9" cy="6" r="1.5"/><circle cx="15" cy="6" r="1.5"/><circle cx="9" cy="12" r="1.5"/><circle cx="15" cy="12" r="1.5"/><circle cx="9" cy="18" r="1.5"/><circle cx="15" cy="18" r="1.5"/></svg></span>
        <input type="text" value="${escHtml(nombre)}" placeholder="Nombre del campo" class="campo-nombre flex-1 border border-gray-200 rounded px-2 py-1 text-xs focus:outline-none focus:ring-1 focus:ring-primary/40" />
        <select class="campo-tipo border border-gray-200 rounded-lg px-2 py-1 bg-white text-xs text-gray-600 focus:outline-none" style="min-width:90px">${opts}</select>
        <label class="flex items-center gap-1.5 cursor-pointer select-none">
            <input type="checkbox" ${requerido ? 'checked' : ''} class="sr-only toggle-input campo-req" />
            <div class="toggle-label relative w-10 h-5 bg-gray-300 rounded-full transition-colors duration-200"><div class="toggle-dot absolute top-0.5 left-0.5 w-4 h-4 bg-white rounded-full shadow transition-transform duration-200"></div></div>
            <span class="text-xs text-gray-500">Req.</span>
        </label>
        <button onclick="this.closest('.campo-item').remove()" class="text-red-400 hover:text-red-600 ml-1"><svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
    `;
    lista.appendChild(div);
    const tog = div.querySelector('.campo-req');
    const lab = tog?.nextElementSibling;
    if (lab) lab.style.backgroundColor = tog.checked ? '#0088FF' : '';
}

async function guardarTipo() {
    const nombre = document.getElementById('inp-nombre')?.value.trim();
    const slug = document.getElementById('inp-slug')?.value.trim();
    document.getElementById('err-nombre')?.classList.toggle('hidden', !!nombre);
    document.getElementById('err-slug')?.classList.toggle('hidden', !!slug);
    if (!nombre || !slug) return;
    const campos = [];
    document.querySelectorAll('#lista-campos .campo-item').forEach(item => {
        const n = item.querySelector('.campo-nombre')?.value.trim();
        const t = item.querySelector('.campo-tipo')?.value;
        const r = item.querySelector('.campo-req')?.checked;
        if (n) campos.push({ nombre: n, tipo: t, requerido: r });
    });
    const editId = document.getElementById('edit-id')?.value;
    const action = editId ? 'editar' : 'crear';
    const payload = {
        tc_nombre: nombre, tc_slug: slug,
        tc_descripcion: document.getElementById('inp-desc')?.value.trim(),
        tc_estado: document.getElementById('tog-estado')?.checked ? 1 : 0,
        tc_req_aprobacion: document.getElementById('tog-aprobacion')?.checked ? 1 : 0,
        tc_menu_publico: document.getElementById('tog-menu')?.checked ? 1 : 0,
        campos
    };
    if (editId) payload.tc_id = parseInt(editId);
    const btn = document.getElementById('btn-guardar');
    // if(btn){btn.disabled=true;btn.textContent='Guardando...';}
    const txt = document.getElementById('btn-texto');
    if (btn) btn.disabled = true;
    if (txt) txt.textContent = 'Guardando...';
    try {
        const res = await fetch(API + '?action=' + action, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg);
        cerrarModal(); toast(json.msg); cargarTabla();
    } catch (e) { toast(e.message, false); }
    // finally{if(btn){btn.disabled=false;btn.textContent=editId?'Guardar cambios':'Aceptar';}}
    finally {
        if (btn) btn.disabled = false;
        if (txt) txt.textContent = editId ? 'Guardar cambios' : 'Aceptar';
    }
}

async function cambiarEstado(id) {
    try {
        const res = await fetch(API + '?action=cambiar_estado', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ tc_id: id }) });
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg);
        toast(json.estado == 1 ? 'Tipo activado' : 'Tipo desactivado'); cargarTabla();
    } catch (e) { toast(e.message, false); }
}

let eliminarId = null;
function pedirEliminar(id, nombre) {
    eliminarId = id;
    const txt = document.getElementById('txt-eliminar');
    if (txt) txt.textContent = '¿Eliminar el tipo "' + nombre + '"?';
    const m = document.getElementById('modal-eliminar');
    if (m) { m.classList.add('active'); document.body.style.overflow = 'hidden'; }
}
function cerrarEliminar() {
    const m = document.getElementById('modal-eliminar');
    if (m) { m.classList.remove('active'); document.body.style.overflow = ''; }
    eliminarId = null;
}
function cerrarEliminarFuera(e) { if (e.target === document.getElementById('modal-eliminar')) cerrarEliminar(); }

const btnConfElim = document.getElementById('btn-confirmar-eliminar');
if (btnConfElim) {
    btnConfElim.addEventListener('click', async () => {
        if (!eliminarId) return;
        try {
            const res = await fetch(API + '?action=eliminar', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ tc_id: eliminarId }) });
            const json = await res.json();
            if (!json.ok) throw new Error(json.msg);
            cerrarEliminar(); toast(json.msg); cargarTabla();
        } catch (e) { toast(e.message, false); }
    });
}

const inpNombre = document.getElementById('inp-nombre');
if (inpNombre) {
    inpNombre.addEventListener('input', function () {
        const slug = document.getElementById('inp-slug');
        const editId = document.getElementById('edit-id')?.value;
        if (!editId && slug) {
            slug.value = '/' + this.value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9\s-]/g, '').trim().replace(/\s+/g, '-');
        }
    });
}

// Iniciar tabla si existe
if (document.getElementById('tabla-tipos')) { cargarTabla(); initToggles(); }


// JS DE SECCION VALORES EN NUVA PUBLCIACION
/* ── DATOS en memoria (en prod se envía al backend) ── */
let _mvValores = [];
let _mvNextId = 1;

/* ── Helper escape HTML propio (no depende de _esc global) ── */
function _mvEsc(s) {
    return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

/* ── TABS ─────────────────────────────────────────── */
function mvCambiarTab(tab, btn) {
    document.querySelectorAll('.mv-tab').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.mv-panel').forEach(p => p.classList.add('hidden'));
    btn.classList.add('active');
    document.getElementById('mv-panel-' + tab)?.classList.remove('hidden');
}

/* ── MODAL VALOR ──────────────────────────────────── */
function mvAgregarValor() {
    document.getElementById('mv-edit-idx').value = '-1';
    document.getElementById('mv-modal-titulo').textContent = 'Nuevo valor';
    document.getElementById('mv-modal-btn-txt').textContent = 'Aceptar';
    document.getElementById('mv-val-titulo').value = '';
    document.getElementById('mv-val-desc').value = '';
    document.getElementById('mv-val-orden').value = _mvValores.length + 1;
    _mvResetImgPreview();
    document.getElementById('mv-err-titulo')?.classList.add('hidden');
    document.getElementById('mv-modal-valor').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function mvEditarValor(idx) {
    const v = _mvValores[idx];
    if (!v) return;
    document.getElementById('mv-edit-idx').value = idx;
    document.getElementById('mv-modal-titulo').textContent = 'Editar valor';
    document.getElementById('mv-modal-btn-txt').textContent = 'Aceptar';
    document.getElementById('mv-val-titulo').value = v.titulo || '';
    document.getElementById('mv-val-desc').value = v.desc || '';
    document.getElementById('mv-val-orden').value = v.orden || (idx + 1);
    _mvResetImgPreview(v.imagen || null);
    document.getElementById('mv-err-titulo')?.classList.add('hidden');
    document.getElementById('mv-modal-valor').classList.add('active');
    document.body.style.overflow = 'hidden';
}

/* ── Imagen ── */
function _mvResetImgPreview(src) {
    const wrap = document.getElementById('mv-img-preview');
    if (!wrap) return;
    if (src) {
        wrap.innerHTML = '<img src="' + src + '" alt="icono" style="width:100%;height:100%;object-fit:cover;border-radius:8px;">';
    } else {
        wrap.innerHTML = '<div class="mv-img-placeholder"><svg xmlns="http://www.w3.org/2000/svg" style="width:28px;height:28px;color:#d1d5db" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg><span style="font-size:11px;color:#9ca3af;margin-top:4px">Clic para subir imagen</span><span style="font-size:10px;color:#d1d5db">PNG, JPG, SVG · opcional</span></div>';
    }
    const inp = document.getElementById('mv-val-img-input');
    if (inp) inp.value = '';
    wrap.dataset.src = src || '';
}

function mvTriggerImgUpload() {
    document.getElementById('mv-val-img-input')?.click();
}

function mvPreviewImg(input) {
    const file = input.files && input.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function (e) {
        const wrap = document.getElementById('mv-img-preview');
        if (wrap) {
            wrap.innerHTML = '<img src="' + e.target.result + '" alt="icono" style="width:100%;height:100%;object-fit:cover;border-radius:8px;">';
            wrap.dataset.src = e.target.result;
        }
    };
    reader.readAsDataURL(file);
}

/* ── GUARDAR ─────────────────────────────────────── */
function mvGuardarValor() {
    try {
        const tituloEl = document.getElementById('mv-val-titulo');
        const titulo = tituloEl ? tituloEl.value.trim() : '';
        if (!titulo) {
            document.getElementById('mv-err-titulo')?.classList.remove('hidden');
            return;
        }
        document.getElementById('mv-err-titulo')?.classList.add('hidden');

        const imgWrap = document.getElementById('mv-img-preview');
        const obj = {
            id: _mvNextId++,
            imagen: (imgWrap && imgWrap.dataset && imgWrap.dataset.src) ? imgWrap.dataset.src : '',
            titulo: titulo,
            desc: (document.getElementById('mv-val-desc') ? document.getElementById('mv-val-desc').value : '').trim(),
            orden: parseInt(document.getElementById('mv-val-orden') ? document.getElementById('mv-val-orden').value : '1') || 1,
        };

        const editIdxEl = document.getElementById('mv-edit-idx');
        const editIdx = editIdxEl ? parseInt(editIdxEl.value) : -1;

        if (editIdx >= 0 && _mvValores[editIdx]) {
            obj.id = _mvValores[editIdx].id;
            _mvValores[editIdx] = obj;
        } else {
            _mvValores.push(obj);
        }

        _mvValores.sort(function (a, b) { return a.orden - b.orden; });
        mvRenderizarTabla();
    } catch (err) {
        console.error('mvGuardarValor error:', err);
    }
    mvCerrarModal();
}

function mvEliminarValor(idx) {
    if (!confirm('Eliminar este valor?')) return;
    _mvValores.splice(idx, 1);
    mvRenderizarTabla();
}

function mvCerrarModal() {
    const modal = document.getElementById('mv-modal-valor');
    if (modal) modal.classList.remove('active');
    document.body.style.overflow = '';
}

function mvCerrarModalFuera(e) {
    if (e.target && e.target.id === 'mv-modal-valor') mvCerrarModal();
}

/* ── RENDER TABLA ─────────────────────────────────── */
function mvRenderizarTabla() {
    const tbody = document.getElementById('mv-valores-body');
    const vacio = document.getElementById('mv-valores-vacio');
    const count = document.getElementById('mv-valores-count');

    if (count) count.textContent = _mvValores.length;
    if (!tbody) return;

    if (_mvValores.length === 0) {
        tbody.innerHTML = '';
        if (vacio) vacio.style.display = '';
        return;
    }
    if (vacio) vacio.style.display = 'none';

    var rows = '';
    for (var i = 0; i < _mvValores.length; i++) {
        var v = _mvValores[i];
        var idx = i;
        var imgCell = v.imagen
            ? '<img src="' + _mvEsc(v.imagen) + '" style="width:36px;height:36px;object-fit:cover;border-radius:8px;margin:auto;display:block;">'
            : '<span style="display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;background:#f3f4f6;border-radius:8px;color:#d1d5db;"><svg xmlns=\'http://www.w3.org/2000/svg\' style=\'width:15px;height:15px\' fill=\'none\' viewBox=\'0 0 24 24\' stroke=\'currentColor\' stroke-width=\'1.5\'><rect x=\'3\' y=\'3\' width=\'18\' height=\'18\' rx=\'2\'/><circle cx=\'8.5\' cy=\'8.5\' r=\'1.5\'/><polyline points=\'21 15 16 10 5 21\'/></svg></span>';
        var descCell = v.desc
            ? '<span style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">' + _mvEsc(v.desc) + '</span>'
            : '<span style="color:#d1d5db;font-style:italic">Sin descripcion</span>';

        rows += '<tr class="mv-valor-row" style="border-bottom:1px solid #f9fafb">';
        rows += '<td style="padding:10px 16px;text-align:center">' + imgCell + '</td>';
        rows += '<td style="padding:10px 16px"><span style="font-weight:500;color:#1f2937;font-size:13px">' + _mvEsc(v.titulo) + '</span></td>';
        rows += '<td style="padding:10px 16px;color:#6b7280;font-size:13px;max-width:240px">' + descCell + '</td>';
        rows += '<td style="padding:10px 16px;text-align:center;color:#4b5563;font-size:13px">' + v.orden + '</td>';
        rows += '<td style="padding:10px 16px">';
        rows += '<div style="display:flex;align-items:center;justify-content:flex-end;gap:4px">';
        rows += '<button onclick="mvEditarValor(' + idx + ')" title="Editar" style="width:30px;height:30px;border-radius:8px;border:none;background:none;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#6b7280" onmouseover="this.style.background=\'#f3f4f6\'" onmouseout="this.style.background=\'none\'">';
        rows += '<svg xmlns="http://www.w3.org/2000/svg" style="width:15px;height:15px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487z"/></svg>';
        rows += '</button>';
        rows += '<button onclick="mvEliminarValor(' + idx + ')" title="Eliminar" style="width:30px;height:30px;border-radius:8px;border:none;background:none;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#dc2626" onmouseover="this.style.background=\'#fee2e2\'" onmouseout="this.style.background=\'none\'">';
        rows += '<svg xmlns="http://www.w3.org/2000/svg" style="width:15px;height:15px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>';
        rows += '</button>';
        rows += '</div></td></tr>';
    }
    tbody.innerHTML = rows;
}

document.addEventListener('DOMContentLoaded', mvRenderizarTabla);


// JS DE GESTIONAR ETIQUETAS
/* =====================================================
   ETIQUETAS — JS para agregar al final de contenido.js
   (o en un archivo etiquetas.js separado)
   =====================================================

   ENDPOINT: portal-admin/api/etiquetas.php
   Acciones: listar | crear | editar | cambiar_estado | eliminar

   TABLA BD:
   etiqueta (eti_id, eti_nombre, eti_estado, eti_configurable, eti_created_at, eti_updated_at)
   eti_configurable = 0 → Sistema (no se puede eliminar)
   eti_configurable = 1 → Usuario (creadas por el admin)
   ===================================================== */

const ETI_API = '../../api/etiquetas.php';

/* ── Estado ─────────────────────────────────────── */
let _etiData = [];      // Array de etiquetas cargadas
let _etiDelId = null;    // ID pendiente de eliminar
let _etiBuscar = '';      // Texto de búsqueda activo

/* ── Escape HTML ────────────────────────────────── */
function _etiEsc(s) {
    return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

/* ── Cargar tabla desde API ─────────────────────── */
async function etiCargarTabla() {
    const tbody = document.getElementById('eti-tbody');
    if (!tbody) return;
    tbody.innerHTML = '<tr><td colspan="4" class="px-6 py-10 text-center text-gray-400 text-sm">Cargando...</td></tr>';
    try {
        const res = await fetch(ETI_API + '?action=listar');
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg);
        _etiData = json.data;
        etiRenderTabla();
    } catch (e) {
        tbody.innerHTML = `<tr><td colspan="4" class="px-6 py-8 text-center text-red-400 text-sm">Error: ${e.message}</td></tr>`;
    }
}

/* ── Filtrar búsqueda ───────────────────────────── */
function etiFiltrar() {
    _etiBuscar = (document.getElementById('eti-search')?.value || '').toLowerCase().trim();
    etiRenderTabla();
}

/* ── Render tabla ───────────────────────────────── */
function etiRenderTabla() {
    const tbody = document.getElementById('eti-tbody');
    const empty = document.getElementById('eti-empty');
    if (!tbody) return;

    const permisos = window.tipoPermisos || {};
    const canEdit = Boolean(permisos.etiCanEdit);
    const canDelete = Boolean(permisos.etiCanDelete);
    const canCreate = Boolean(permisos.etiCanCreate);

    const btnNueva = document.getElementById('btnNuevaEtiqueta');
    if (btnNueva) {
        btnNueva.style.display = canCreate ? '' : 'none';
    }

    const filtradas = _etiData.filter(e =>
        !_etiBuscar || (e.eti_nombre || '').toLowerCase().includes(_etiBuscar)
    );

    if (filtradas.length === 0) {
        tbody.innerHTML = '';
        if (empty) empty.classList.remove('hidden');
        return;
    }
    if (empty) empty.classList.add('hidden');

    tbody.innerHTML = filtradas.map(e => {
        const esSistema = e.eti_configurable == 0;
        const activo = e.eti_estado == 1;

        const chipTipo = esSistema
            ? `<span style="display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:500;padding:2px 10px;border-radius:999px;background:#fef3c7;color:#92400e">
                   <svg xmlns="http://www.w3.org/2000/svg" style="width:10px;height:10px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                   Sistema
               </span>`
            : `<span style="font-size:11px;font-weight:500;padding:2px 10px;border-radius:999px;background:#f0fdf4;color:#166534">Usuario</span>`;

        const chipEstado = activo
            ? `<span style="display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:500;padding:3px 10px;border-radius:999px;background:#dcfce7;color:#15803d">
                   <svg xmlns="http://www.w3.org/2000/svg" style="width:10px;height:10px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                   Activo
               </span>`
            : `<span style="font-size:11px;font-weight:500;padding:3px 10px;border-radius:999px;background:#f3f4f6;color:#6b7280">Inactiva</span>`;

        const tagPreview = `<span style="display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:500;padding:3px 10px;border-radius:999px;background:#e0f2fe;color:#0369a1">
            <svg xmlns="http://www.w3.org/2000/svg" style="width:11px;height:11px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
            ${_etiEsc(e.eti_nombre)}
        </span>`;

        const menuItems = [];
        if (canEdit) {
            if (esSistema) {
                menuItems.push(`<div class="eti-dd-item" onclick="etiCambiarEstado(${e.eti_id})">
                   <span>Cambiar estado</span>
                   <svg xmlns="http://www.w3.org/2000/svg" style="width:14px;height:14px;color:#9ca3af" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg>
               </div>`);
            } else {
                menuItems.push(`<div class="eti-dd-item" onclick="etiAbrirModal(${e.eti_id});etiCerrarDropdowns()">
                   <span>Editar</span>
                   <svg xmlns="http://www.w3.org/2000/svg" style="width:14px;height:14px;color:#9ca3af" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487z"/></svg>
               </div>`);
                menuItems.push(`<div class="eti-dd-item" onclick="etiCambiarEstado(${e.eti_id})">
                   <span>Cambiar estado</span>
                   <svg xmlns="http://www.w3.org/2000/svg" style="width:14px;height:14px;color:#9ca3af" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg>
               </div>`);
            }
        }
        if (canDelete && !esSistema) {
            menuItems.push(`<div style="height:1px;background:#f3f4f6;margin:3px 0"></div><div class="eti-dd-item eti-dd-danger" onclick="etiPedirEliminar(${e.eti_id},'${_etiEsc(e.eti_nombre)}')">
                   <span>Eliminar</span>
                   <svg xmlns="http://www.w3.org/2000/svg" style="width:14px;height:14px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
               </div>`);
        }

        const hasActions = menuItems.length > 0;

        return `
        <tr style="border-bottom:1px solid #f9fafb;transition:background .1s" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
            <td style="padding:12px 24px">
                <div style="display:flex;align-items:center;gap:10px">
                    ${tagPreview}
                    ${esSistema ? '<span style="font-size:10px;color:#9ca3af;font-style:italic">· Protegida</span>' : ''}
                </div>
            </td>
            <td style="padding:12px 24px;text-align:center">${chipTipo}</td>
            <td style="padding:12px 24px;text-align:center">${chipEstado}</td>
            <td style="padding:12px 24px">
                ${hasActions ? `<div style="position:relative;display:inline-block">
                    <button onclick="etiToggleDropdown(this,${e.eti_id})"
                        style="width:32px;height:32px;border-radius:50%;background:#f3f4f6;border:none;cursor:pointer;font-size:15px;display:flex;align-items:center;justify-content:center;color:#6b7280;letter-spacing:1px;transition:background .12s"
                        onmouseover="this.style.background='#e5e7eb'" onmouseout="this.style.background='#f3f4f6'">···</button>
                    <div class="eti-dropdown" id="eti-dd-${e.eti_id}">
                        ${menuItems.join('')}
                    </div>
                </div>` : ''}
            </td>
        </tr>`;
    }).join('');
}

/* ── Modal abrir / cerrar ───────────────────────── */
function etiAbrirModal(id) {
    const modal = document.getElementById('eti-modal');
    if (!modal) return;

    document.getElementById('eti-edit-id').value = '';
    document.getElementById('eti-modal-titulo').textContent = 'Nueva etiqueta';
    document.getElementById('eti-btn-txt').textContent = 'Aceptar';
    document.getElementById('eti-inp-nombre').value = '';
    document.getElementById('eti-tog-estado').checked = true;
    document.getElementById('eti-preview-txt').textContent = 'Nombre de ejemplo';
    document.getElementById('eti-err-nombre')?.classList.add('hidden');

    if (id !== undefined) {
        const eti = _etiData.find(e => e.eti_id == id);
        if (eti) {
            document.getElementById('eti-edit-id').value = eti.eti_id;
            document.getElementById('eti-modal-titulo').textContent = 'Editar etiqueta';
            document.getElementById('eti-btn-txt').textContent = 'Guardar cambios';
            document.getElementById('eti-inp-nombre').value = eti.eti_nombre || '';
            document.getElementById('eti-tog-estado').checked = eti.eti_estado == 1;
            document.getElementById('eti-preview-txt').textContent = eti.eti_nombre || 'Nombre de ejemplo';
        }
    }

    // Inicializar toggle
    const tog = document.getElementById('eti-tog-estado');
    const lbl = tog?.nextElementSibling;
    if (lbl) lbl.style.backgroundColor = tog?.checked ? '#0088FF' : '';

    // Actualizar preview en tiempo real
    const inp = document.getElementById('eti-inp-nombre');
    if (inp) {
        inp.oninput = function () {
            const prev = document.getElementById('eti-preview-txt');
            if (prev) prev.textContent = this.value.trim() || 'Nombre de ejemplo';
        };
    }

    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
    setTimeout(() => inp?.focus(), 100);
    etiCerrarDropdowns();
}

function etiCerrarModal() {
    document.getElementById('eti-modal')?.classList.remove('active');
    document.body.style.overflow = '';
}
function etiCerrarModalFuera(e) {
    if (e.target === document.getElementById('eti-modal')) etiCerrarModal();
}

/* ── Guardar ────────────────────────────────────── */
async function etiGuardar() {
    const nombre = document.getElementById('eti-inp-nombre')?.value.trim();
    if (!nombre) {
        document.getElementById('eti-err-nombre')?.classList.remove('hidden');
        document.getElementById('eti-inp-nombre')?.focus();
        return;
    }
    document.getElementById('eti-err-nombre')?.classList.add('hidden');

    const editId = document.getElementById('eti-edit-id')?.value;
    const estado = document.getElementById('eti-tog-estado')?.checked ? 1 : 0;
    const action = editId ? 'editar' : 'crear';

    const payload = { eti_nombre: nombre, eti_estado: estado };
    if (editId) payload.eti_id = parseInt(editId);

    const btn = document.getElementById('eti-btn-guardar');
    const txt = document.getElementById('eti-btn-txt');
    if (btn) btn.disabled = true;
    if (txt) txt.textContent = 'Guardando...';

    try {
        const res = await fetch(ETI_API + '?action=' + action, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg);
        toast(json.msg);           // reutiliza la función toast de contenido.js
        etiCerrarModal();
        etiCargarTabla();
    } catch (e) {
        toast(e.message, false);
    } finally {
        if (btn) btn.disabled = false;
        if (txt) txt.textContent = editId ? 'Guardar cambios' : 'Aceptar';
    }
}

/* ── Cambiar estado ─────────────────────────────── */
async function etiCambiarEstado(id) {
    try {
        const res = await fetch(ETI_API + '?action=cambiar_estado', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ eti_id: id })
        });
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg);
        toast(json.estado == 1 ? 'Etiqueta activada' : 'Etiqueta desactivada');
        etiCargarTabla();
    } catch (e) {
        toast(e.message, false);
    }
    etiCerrarDropdowns();
}

/* ── Eliminar ───────────────────────────────────── */
function etiPedirEliminar(id, nombre) {
    _etiDelId = id;
    const txt = document.getElementById('eti-del-txt');
    if (txt) txt.textContent = `¿Eliminar la etiqueta "${nombre}"?`;
    document.getElementById('eti-modal-del')?.classList.add('active');
    document.body.style.overflow = 'hidden';
    etiCerrarDropdowns();
}
function etiCerrarDel() {
    document.getElementById('eti-modal-del')?.classList.remove('active');
    document.body.style.overflow = '';
    _etiDelId = null;
}

document.addEventListener('DOMContentLoaded', function () {
    const btnDelEti = document.getElementById('eti-btn-confirmar-del');
    if (btnDelEti) {
        btnDelEti.addEventListener('click', async function () {
            if (_etiDelId === null) return;
            try {
                const res = await fetch(ETI_API + '?action=eliminar', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ eti_id: _etiDelId })
                });
                const json = await res.json();
                if (!json.ok) throw new Error(json.msg);
                toast(json.msg);
                etiCerrarDel();
                etiCargarTabla();
            } catch (e) {
                toast(e.message, false);
            }
        });
    }

    // Cargar tabla si existe en la página
    if (document.getElementById('eti-tbody')) {
        etiCargarTabla();
    }
});

/* ── Dropdown ───────────────────────────────────── */
function etiToggleDropdown(btn, id) {
    const dd = document.getElementById('eti-dd-' + id);
    if (!dd) return;
    const isOpen = dd.classList.contains('open');
    etiCerrarDropdowns();
    if (!isOpen) dd.classList.add('open');
}
function etiCerrarDropdowns() {
    document.querySelectorAll('.eti-dropdown.open').forEach(d => d.classList.remove('open'));
}
document.addEventListener('click', function (e) {
    if (!e.target.closest('.eti-dropdown') && !e.target.closest('[onclick*="etiToggleDropdown"]')) {
        etiCerrarDropdowns();
    }
});

/* ── Preview de video YouTube/Vimeo ── */
document.addEventListener('input', function (e) {
    if (e.target.id !== 'inp-video-url') return;
    const url = e.target.value.trim();
    const wrap = document.getElementById('video-preview-wrap');
    const iframe = document.getElementById('video-preview-iframe');
    if (!wrap || !iframe) return;

    // Convertir URL de YouTube a embed
    let embedUrl = '';
    const ytMatch = url.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&\s]+)/);
    const vimeoMatch = url.match(/vimeo\.com\/(\d+)/);

    if (ytMatch) embedUrl = 'https://www.youtube.com/embed/' + ytMatch[1];
    else if (vimeoMatch) embedUrl = 'https://player.vimeo.com/video/' + vimeoMatch[1];

    if (embedUrl) {
        iframe.src = embedUrl;
        wrap.classList.remove('hidden');
    } else {
        iframe.src = '';
        wrap.classList.add('hidden');
    }
});
