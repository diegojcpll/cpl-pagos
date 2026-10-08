// CONTENIDO.JS

/* PUBLICACIONES — vista tabla / tarjetas */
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

/* FILTROS */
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

/* ===SELECCIÓN MÚLTIPLE ===========*/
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

async function pubCambiarEstadoSel() {
    if (!publicacionesPermissions?.canChangeStatus) {
        mostrarToast('No tienes permisos para cambiar estado', 'error', 4000);
        return;
    }
    if (typeof window.pubCambiarEstadoSelAPI === 'function') {
        return window.pubCambiarEstadoSelAPI();
    }

    const nuevo = cselectGetValue('cs-sel-estado');
    if (!nuevo) return;

    const ids = Array.from(document.querySelectorAll('.pub-row-chk:checked'))
        .map(cb => parseInt(cb.closest('tr').dataset.id)).filter(Boolean);
    if (!ids.length) return;

    const labels = { publicado: 'Publicado', borrador: 'Borrador', programado: 'Programado' };
    if (!confirm(`¿Cambiar estado a "${labels[nuevo]}" en ${ids.length} publicación(es)?\nEsto se guardará en la base de datos.`)) {
        cselectSetValue('cs-sel-estado', '');
        return;
    }

    try {
        // PUB_API está en publicaciones_api.js, usar ruta directa aquí
        const res = await fetch(_gcApiUrl('/api/portalweb/contenido/publicaciones?action=cambiar_estado_multiple'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ids, estado: nuevo })
        });
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg);
        mostrarToast(json.msg || 'Estado actualizado ✓', 'success');
        pubDeselAll();
        if (typeof pubCargarTabla === 'function') pubCargarTabla();
    } catch (e) {
        mostrarToast('Error: ' + e.message, 'danger');
    }
    cselectSetValue('cs-sel-estado', '');
}

function pubEliminarSel() {
    if (!publicacionesPermissions?.canDelete) {
        mostrarToast('No tienes permisos para eliminar publicaciones', 'error', 4000);
        return;
    }
    const seleccionados = document.querySelectorAll('.pub-row-chk:checked');
    if (!seleccionados.length) return;
    if (!confirm('¿Eliminar ' + seleccionados.length + ' publicacion(es)?')) return;
    seleccionados.forEach(cb => cb.closest('tr').remove());
    pubDeselAll();
}

/* ===== DROPDOWN TRES PUNTOS =========== */
function pubAbrirMenu(e, id) {
    e.stopPropagation();
    cerrarDropsPub();
    document.getElementById('pub-dd-' + id)?.classList.add('open');
}
function cerrarDropsPub() {
    document.querySelectorAll('.dropdown-pub.open').forEach(d => d.classList.remove('open'));
}
document.addEventListener('click', cerrarDropsPub);

/* ======== ACCIONES INDIVIDUALES ======================== */
function pubEditar(id) {
    if (!publicacionesPermissions?.canEdit) {
        mostrarToast('No tienes permisos para editar publicaciones', 'error', 4000);
        return;
    }
    if (typeof window.__adminMarkInternalNavigation === 'function') {
        window.__adminMarkInternalNavigation();
    }
    window.location.href = 'nueva_publicacion.php?id=' + id;
}

function pubDuplicar(id) {
    if (!publicacionesPermissions?.canDuplicate) {
        mostrarToast('No tienes permisos para duplicar publicaciones', 'error', 4000);
        return;
    }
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
    if (!publicacionesPermissions?.canDelete) {
        mostrarToast('No tienes permisos para eliminar publicaciones', 'error', 4000);
        return;
    }
    cerrarDropsPub();
    if (!confirm('¿Eliminar esta publicación?')) return;
    document.querySelector('#pub-tbody tr[data-id="' + id + '"]')?.remove();
    actualizarSelBar();
}
/* ================MODAL CAMBIAR ESTADO ========================= */
let _pubModalId = null;

function pubAbrirModalEstado(id) {
    if (!publicacionesPermissions?.canChangeStatus) {
        mostrarToast('No tienes permisos para cambiar estado', 'error', 4000);
        return;
    }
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

/* =============DROPDOWN GENÉRICO ================= */
function toggleDropdown(btn) {
    const menu = btn.nextElementSibling;
    const isOpen = menu.classList.contains('open');
    document.querySelectorAll('.dropdown-menu.open').forEach(m => m.classList.remove('open'));
    if (!isOpen) menu.classList.add('open');
}

/* =========================================================
   CSELECT — Motor de combo box estilizado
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
                <div class="cselect-option${o.value === _cselectState[id].value ? ' selected' : ''}${o.disabled ? ' disabled' : ''}"
                     ${o.disabled ? '' : `onclick="cselectSelect('${id}', '${o.value}', this)"`}
                     ${o.disabled ? 'style="opacity: 0.5; cursor: not-allowed; background-color: #f9fafb;"' : ''}>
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

/* ── Fecha de la publicación (Nueva / Editar publicación) ───────────────────────
   El campo "Fecha de programación" se muestra en todos los estados del combo Estado.
   Se completa solo con la fecha y hora ACTUALES, y se puede cambiar a mano: una vez
   cambiada (data-manual="1") ya no se vuelve a reemplazar. */
function _npAhoraLocalISO() {
    const d = new Date();
    const p = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}T${p(d.getHours())}:${p(d.getMinutes())}`;
}

function _npActualizarFechaPorEstado(estado) {
    const inp = document.getElementById('pub_fecha_pub');
    const hint = document.getElementById('hint-fecha-programacion');
    const actual = estado
        || (typeof cselectGetValue === 'function' && cselectGetValue('cs-estado-pub'))
        || 'borrador';
    const esEvento = typeof cselectGetValue === 'function' && cselectGetValue('cs-tipo') === 'eventos';

    if (hint) {
        let texto;
        if (actual === 'programado') {
            texto = 'Elige la fecha y hora futura en la que la publicación pasará automáticamente a estado "publicado". Se sugiere 1 hora después de la actual.';
        } else if (actual === 'publicado') {
            texto = 'Se completa con la fecha y hora actuales; puedes cambiarla manualmente. Si la fecha es futura, usa el estado "Programado".';
        } else {
            texto = 'Se completa con la fecha y hora actuales; puedes cambiarla manualmente.';
        }
        if (esEvento) {
            texto += ' En un evento, si no cambias esta fecha se usa la fecha del evento.';
        }
        hint.textContent = texto;
    }

    if (inp && inp.dataset.manual !== '1') {
        // Programado exige una fecha futura: se sugiere 1 hora después de la actual (editable).
        const base = new Date();
        if (actual === 'programado') base.setHours(base.getHours() + 1);
        const p = (n) => String(n).padStart(2, '0');
        inp.value = `${base.getFullYear()}-${p(base.getMonth() + 1)}-${p(base.getDate())}T${p(base.getHours())}:${p(base.getMinutes())}`;
    }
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

/* ======== INIT DOMContentLoaded =========== */
document.addEventListener('DOMContentLoaded', async function () {
    /* ── Quill ───────────────────────────────────────────── */
    if (document.getElementById('editor')) {
        window.quill = new Quill('#editor', {
            theme: 'snow',
            placeholder: 'Escribe el contenido de la publicación aquí...',
            modules: { toolbar: false, syntax: false },
            formats: ['bold', 'italic', 'underline', 'align', 'size', 'image', 'link']
        });
    }

    /* ── Toolbar Quill ───────────────────────────────────── */
    document.querySelectorAll('.qtc-btn[data-action]').forEach(btn => {
        btn.addEventListener('click', async function (e) {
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
                // El cuadro quita el foco del editor: se guarda la posición del cursor antes de abrirlo.
                const posicion = q.getSelection(true);
                const url = await cplPedirTexto({
                    titulo: 'Insertar imagen',
                    mensaje: 'Pega la dirección (URL) de la imagen.',
                    etiqueta: 'URL de la imagen',
                    placeholder: 'https://...',
                    icono: 'fa-image',
                    textoAceptar: 'Insertar',
                });
                if (url) { q.insertEmbed(posicion.index, 'image', url); }
            }
        });
    });

    /* ── Toggle switches ─────────────────────────────────── */
    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('toggle-input')) {
            const lbl = e.target.nextElementSibling;
            if (lbl) lbl.style.backgroundColor = e.target.checked ? '#C90000' : '';
        }
    });
    document.querySelectorAll('.toggle-input:checked').forEach(inp => {
        const lbl = inp.nextElementSibling;
        if (lbl) lbl.style.backgroundColor = '#C90000';
    });

    /* ── Cerrar dropdowns de archivos ────────────────────── */
    document.addEventListener('click', function (e) {
        if (!e.target.closest('[id^="fpc-dd-"]') && !e.target.closest('.fpc-menu-btn')) {
            document.querySelectorAll('[id^="fpc-dd-"]:not(.fpc-dropdown)').forEach(d => d.style.display = 'none');
        }
    });

    /* ── cselects de publicaciones.php ──────────────────── */
    /* ── cselects de publicaciones.php ──────────────────── */
    if (document.getElementById('cs-filtro-tipo')) {
        const opcionesFiltroTipoFallback = [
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
        ];

        let opcionesFiltroTipo = opcionesFiltroTipoFallback;
        try {
            const res = await fetch(_gcApiUrl('/api/portalweb/contenido/tipo_contenido?action=listar'));
            const json = await res.json();
            if (json.ok && json.data.length > 0) {
                const activos = json.data.filter(t => t.tc_estado == 1);
                opcionesFiltroTipo = [
                    { value: '', label: 'Todos los tipos' },
                    ...activos.map(t => ({ value: t.tc_nombre, label: t.tc_nombre }))
                ];
            }
        } catch (e) {
            console.warn('Tipos desde API no disponibles para el filtro, usando fallback');
        }

        cselectInit('cs-filtro-tipo', opcionesFiltroTipo, '', filtrarPublicaciones);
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
            { value: 'programado', label: 'Programado (Propuesta - No disponible)', disabled: true },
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
        ], 'borrador', function (val) {
            // La fecha se muestra en TODOS los estados (Borrador, Publicado y Programado).
            _npActualizarFechaPorEstado(val);
        });

        // Si el usuario cambia la fecha a mano, ya no se vuelve a reemplazar por la actual.
        document.getElementById('pub_fecha_pub')?.addEventListener('change', function () {
            this.dataset.manual = '1';
        });
        _npActualizarFechaPorEstado('borrador');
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
            const res = await fetch(_gcApiUrl('/api/portalweb/contenido/tipo_contenido?action=listar'));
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

        cselectInit('cs-tipo', tiposOpciones, tiposOpciones[0]?.value || 'noticias', function () {
            actualizarTipo.apply(this, arguments);
            _npActualizarFechaPorEstado(); // el aviso de la fecha cambia si el tipo es Evento
        });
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
            const res = await fetch(`${window.basePath}/api/portalweb/configuracion/etiquetas?action=listar`);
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
    if (document.getElementById('junta-miembros-lista')) {
        _poblarPeriodosJunta();   // llena el select de periodo del consejo
        agregarMiembroJunta();    // primer miembro por defecto
    }
    if (document.getElementById('galeria-decanos-lista')) {
        agregarDecano();          // primer decano por defecto
    }

    /* ── Destacado: escuchar toggle para reflejar estrella ── */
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
    // La carga de #eti-tbody (etiquetas.php) vive en su propio
    // DOMContentLoaded más abajo, junto con el resto de listeners de
    // filtro/paginación de esa página -- aquí duplicaba el fetch a
    // api/etiquetas.php en cada carga (2 peticiones "listar" por visita).

}); /* fin DOMContentLoaded */
/* ===============ACCIONES TOOLBAR QUILL============================== */
function guardarContenido() { mostrarToast('Contenido guardado correctamente', 'success'); }
function modoEdicion() { window.quill?.focus(); mostrarToast('Modo edición activo', 'info'); }
async function limpiarEditor() {
    if (!window.quill) return;
    const confirmado = await cplConfirmar({
        titulo: 'Limpiar contenido',
        mensaje: '¿Limpiar todo el contenido del editor?',
        ayuda: 'Se borrará todo el texto escrito en el editor.',
        textoAceptar: 'Limpiar',
        icono: 'fa-trash-can',
        iconoAceptar: 'fa-trash-can',
        variante: 'peligro',
    });
    if (confirmado) {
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

/* ====================CONTADOR DE CARACTERES ====================================== */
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

/* =============TAGS=============================== */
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
            const res = await fetch(`${window.basePath}/api/portalweb/configuracion/etiquetas?action=crear`, {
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

/* ========TIPO DE CONTENIDO========================================= */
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

    const tiposEspeciales = ['reconocimiento', 'mision', 'junta', 'galeria', 'organigrama'];
    const esEspecial = tiposEspeciales.includes(panelKey);

    const bloqueInfo = document.getElementById('bloque-info-general');
    const bloqueEditor = document.getElementById('bloque-editor');

    const ocultarEditor = esEspecial || panelKey === 'videos';

    if (bloqueEditor) bloqueEditor.style.display = ocultarEditor ? 'none' : '';
    if (bloqueInfo) bloqueInfo.style.display = esEspecial ? 'none' : '';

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

    const target = document.getElementById('campos-' + panelKey);
    if (target) target.classList.remove('hidden');

    moverCamposTipoADerecha(panelKey);

    if (panelKey === 'junta') {
        _poblarPeriodosJunta();
        const lista = document.getElementById('junta-miembros-lista');
        if (lista && lista.children.length === 0) agregarMiembroJunta();
    }
    if (panelKey === 'galeria') {
        const lista = document.getElementById('galeria-decanos-lista');
        if (lista && lista.children.length === 0) agregarDecano();
    }
    if (panelKey === 'reconocimiento') {
        _poblarSelectReconocimiento();
    }
}

function moverCamposTipoADerecha(panelKey) {
    const contenedorDerecha = document.getElementById('contenedor-campos-derecha');
    const colIzquierda = document.getElementById('col-izquierda');

    if (!contenedorDerecha || !colIzquierda) return;

    const tiposQueVanDerecha = [
        'noticia',
        'comunicado',
        'evento',
        'boletin',
        'curso',
        'convenio'
    ];

    // 1. Ocultar todos los bloques simples primero
    tiposQueVanDerecha.forEach(tipo => {
        const bloque = document.getElementById('campos-' + tipo);

        if (bloque) {
            bloque.classList.add('hidden');
            bloque.style.display = 'none';
            contenedorDerecha.appendChild(bloque);
        }
    });

    // 2. Mostrar solo el bloque seleccionado si corresponde
    if (tiposQueVanDerecha.includes(panelKey)) {
        const bloqueActivo = document.getElementById('campos-' + panelKey);

        if (bloqueActivo) {
            bloqueActivo.classList.remove('hidden');
            bloqueActivo.style.display = 'block';
            contenedorDerecha.appendChild(bloqueActivo);
        }

        contenedorDerecha.style.display = 'flex';
        return;
    }

    // 3. Si el tipo NO va a la derecha, ocultar el contenedor derecho
    contenedorDerecha.style.display = 'none';
}
/* ==========MODAL SUBIR ARCHIVOS=================================== */
let archivosAdjuntos = [];
let mediaSeleccionados = [];
let filtroTipoMedia = '';

// campo especial - reconocimiento
function abrirModalParaCampoEspecial(inputId, wrapId) {
    window._modalCampoEspecialTarget = { inputId, wrapId };
    abrirModalSubir();
    // Preseleccionar el filtro "Imágenes" en la pestaña Multimedia
    setTimeout(() => {
        const chipImg = document.querySelectorAll('.media-filter-chip')[1]; // 0=Todos, 1=Imagenes
        if (chipImg) chipImg.click();
    }, 50);
    // Restringir "Mi computadora" solo a imágenes mientras dure este modo
    const fileInput = document.getElementById('file-input-modal');
    if (fileInput) fileInput.setAttribute('accept', '.jpg,.jpeg,.png,.gif,.webp');
}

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
    window._modalCampoEspecialTarget = null;
    const fileInput = document.getElementById('file-input-modal');
    if (fileInput) fileInput.setAttribute('accept', '.pdf,.jpg,.jpeg,.png,.mp4,.webm,.mov');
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

function handleFileInputChange(input) {
    if (!input.files?.length) return;
    Array.from(input.files).forEach(file => procesarArchivo(file));
}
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
    const formatos = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];
    const maxSize = 50 * 1024 * 1024;
    if (!formatos.includes(file.type)) { _mostrarEstado('error', null, 'Formato no permitido. Use JPG, PNG, GIF, WEBP o PDF.'); setTimeout(resetearEstadoUpload, 3500); return; }
    if (file.size > maxSize) { _mostrarEstado('error', null, 'El archivo supera el limite de 50 MB.'); setTimeout(resetearEstadoUpload, 3500); return; }
    _mostrarEstado('loading', file.name);
    setTimeout(() => {
        _mostrarEstado('success', file.name);
        const ext = file.name.split('.').pop().toLowerCase();
        const tipo = ['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext) ? 'img' : (ext === 'pdf' ? 'doc' : 'vid');
        const sizeStr = file.size > 1024 * 1024 ? (file.size / (1024 * 1024)).toFixed(1) + ' MB' : Math.round(file.size / 1024) + ' KB';
        if (window._modalCampoEspecialTarget && !window._modalCampoEspecialTarget.modoGaleria) {
            mediaSeleccionados.length = 0;
        }
        mediaSeleccionados.push({ nombre: file.name, size: sizeStr, tipo, origen: 'computadora', _file: file });
        actualizarBotonConfirmar();
        setTimeout(resetearEstadoUpload, 1500);
    }, 1200);
}

function toggleMediaSelect(card, nombre, size, tipo) {
    const medId = card.dataset.medId ? parseInt(card.dataset.medId) : null;
    let ruta = '';
    if (medId && window._mediaLibrary) {
        const item = window._mediaLibrary.find(m => m.med_id === medId);
        if (item) ruta = item.med_ruta;
    }

    if (window._modalCampoEspecialTarget) {
        if (window._modalCampoEspecialTarget.modoGaleria) {
            // Modo galería: se permiten varias selecciones
            card.classList.toggle('selected');
            const ya = mediaSeleccionados.findIndex(m => m.med_id === medId && m.origen === 'multimedia');
            if (card.classList.contains('selected')) {
                if (ya === -1) mediaSeleccionados.push({ nombre, size, tipo, origen: 'multimedia', med_id: medId, ruta });
            } else if (ya !== -1) {
                mediaSeleccionados.splice(ya, 1);
            }
            actualizarBotonConfirmar();
            return;
        }
        // Modo de una sola imagen (otros campos especiales)
        document.querySelectorAll('.media-select-card.selected').forEach(c => c.classList.remove('selected'));
        mediaSeleccionados.length = 0;
        card.classList.add('selected');
        mediaSeleccionados.push({ nombre, size, tipo, origen: 'multimedia', med_id: medId, ruta });
        actualizarBotonConfirmar();
        return;
    }

    card.classList.toggle('selected');
    const ya = mediaSeleccionados.findIndex(m => m.nombre === nombre && m.origen === 'multimedia');
    if (card.classList.contains('selected')) {
        if (ya === -1) mediaSeleccionados.push({ nombre, size, tipo, origen: 'multimedia', med_id: medId, ruta });
    } else {
        if (ya !== -1) mediaSeleccionados.splice(ya, 1);
    }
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

function _gcApiUrl(path) {
    const base = (window.APP_BASE || window.basePath || window.location.pathname.split('/')[0] || '').replace(/\/+$/, '');
    return base + path;
}

function _gcDisplayMediaUrl(ruta) {
    if (!ruta) return '';
    if (/^(https?:)?\/\//.test(ruta) || ruta.startsWith('data:') || ruta.startsWith('blob:')) return ruta;
    // Rutas viejas guardadas con el prefijo /portal_cpl_1 (el sitio público también lo quita).
    ruta = String(ruta).replace(/^\/?portal_cpl_1\//, '/');
    if (typeof _getAbsoluteImageUrl === 'function') return _getAbsoluteImageUrl(ruta);
    // Los archivos subidos viven en la raíz del dominio principal (ver __MAIN_SITE_URL en admin_head.php).
    const base = (window.__MAIN_SITE_URL ?? window.APP_BASE ?? window.basePath ?? window.location.pathname.split('/')[0] ?? '').replace(/\/+$/, '');
    if (base && ruta.startsWith(base + '/')) return ruta;
    if (!base && ruta.startsWith('/')) return ruta;
    return base + '/' + String(ruta).replace(/^\/+/, '');
}

async function _gcSubirArchivoModal(item) {
    if (item.ruta || !item._file) {
        return { ruta: item.ruta || '', id: item.med_id || null };
    }

    const fd = new FormData();
    fd.append('archivo', item._file);
    const res = await fetch(_gcApiUrl('/api/portalweb/contenido/multimedia?action=subir'), { method: 'POST', body: fd });
    const text = await res.text();
    let json;
    try {
        json = JSON.parse(text);
    } catch (e) {
        throw new Error('El servidor no devolvio una respuesta valida al subir la imagen.');
    }
    if (!res.ok || !json.ok) {
        throw new Error(json?.msg || 'No se pudo subir la imagen.');
    }
    return { ruta: json.ruta || '', id: json.id || null };
}

// "Aceptar" del modal Subir archivos: mientras se suben los archivos preparados (foto de
// un campo especial) el botón queda deshabilitado para evitar dobles clics.
async function confirmarArchivos() {
    const btnOk = document.getElementById('btn-modal-confirmar');
    if (btnOk) btnOk.disabled = true;
    try {
        await _confirmarArchivosInterno();
    } finally {
        actualizarBotonConfirmar();
    }
}

async function _confirmarArchivosInterno() {
    if (window._modalCampoEspecialTarget) {
        const target = window._modalCampoEspecialTarget;

        if (target.modoGaleria) {
            window._reconocimientoFotos = window._reconocimientoFotos || [];
            for (const item of mediaSeleccionados) {
                let ruta = item.ruta || '';
                let medId = item.med_id || null;
                if (!ruta && item._file) {
                    try {
                        const subida = await _gcSubirArchivoModal(item);
                        ruta = subida.ruta;
                        medId = subida.id;
                    } catch (e) {
                        console.error('Error subiendo imagen:', e);
                        if (typeof mostrarToast === 'function') mostrarToast(e.message, 'danger');
                        return;
                    }
                }
                if (ruta && !window._reconocimientoFotos.some(f => f.ruta === ruta)) {
                    window._reconocimientoFotos.push({ ruta, med_id: medId });
                }
            }
            if (typeof renderizarGaleriaReconocimiento === 'function') renderizarGaleriaReconocimiento();
            if (typeof mostrarToast === 'function') mostrarToast('Fotos agregadas ✓', 'success');
            window._modalCampoEspecialTarget = null;
            mediaSeleccionados = [];
            cerrarModalSubir();
            return;
        }

        // Modo de 1 sola imagen (otros campos especiales, si aplica)
        const item = mediaSeleccionados[0];
        if (!item) { window._modalCampoEspecialTarget = null; cerrarModalSubir(); return; }

        let ruta = item.ruta || '';
        let medId = item.med_id || null;

        if (!ruta && item._file) {
            try {
                const subida = await _gcSubirArchivoModal(item);
                ruta = subida.ruta;
                medId = subida.id;
            } catch (e) {
                console.error('Error subiendo imagen:', e);
                if (typeof mostrarToast === 'function') mostrarToast(e.message, 'danger');
                return;
            }
        }

        if (ruta) {
            window._fotosEspeciales = window._fotosEspeciales || {};
            window._fotosEspeciales[target.inputId] = ruta;
            if (medId) {
                window._fotosEspecialesMedIds = window._fotosEspecialesMedIds || {};
                window._fotosEspecialesMedIds[target.inputId] = medId;
            }
            const wrap = document.getElementById(target.wrapId);
            if (wrap) wrap.innerHTML = `<img src="${_gcDisplayMediaUrl(ruta)}" style="width:110px;height:130px;object-fit:cover;border-radius:10px;">`;
            if (typeof mostrarToast === 'function') mostrarToast('Foto actualizada ✓', 'success');
        } else {
            if (typeof mostrarToast === 'function') mostrarToast('No se pudo obtener la ruta de la imagen subida.', 'danger');
            return;
        }

        window._modalCampoEspecialTarget = null;
        mediaSeleccionados = [];
        cerrarModalSubir();
        return;
    }

    mediaSeleccionados.forEach(arch => {
        const yaEsta = (window._archivosNuevos || []).some(a => a.nombre === arch.nombre)
            || (window._archivosExistentes || []).some(a => a.nombre === arch.nombre);
        if (yaEsta) return;

        if (!window._archivosNuevos) window._archivosNuevos = [];
        window._archivosNuevos.push({
            nombre: arch.nombre, size: arch.size, tipo: arch.tipo, origen: arch.origen,
            _file: arch._file || null, med_id: arch.med_id || null, ruta: arch.ruta || null,
        });
        if (!window.archivosAdjuntos) window.archivosAdjuntos = [];
        window.archivosAdjuntos.push(arch);
    });

    _renderizarArchivosGrid();
    cerrarModalSubir();
}

function abrirModalGaleriaReconocimiento() {
    window._modalCampoEspecialTarget = { modoGaleria: true };
    abrirModalSubir();
    setTimeout(() => {
        const chipImg = document.querySelectorAll('.media-filter-chip')[1];
        if (chipImg) chipImg.click();
    }, 50);
    const fileInput = document.getElementById('file-input-modal');
    if (fileInput) fileInput.setAttribute('accept', '.jpg,.jpeg,.png,.gif,.webp');
}

function renderizarGaleriaReconocimiento() {
    const cont = document.getElementById('reconocimiento-galeria');
    if (!cont) return;
    const fotos = window._reconocimientoFotos || [];
    let html = fotos.map((f, idx) => `
        <div style="position:relative;width:90px;height:90px;border-radius:10px;overflow:hidden;">
            <img src="${_gcDisplayMediaUrl(f.ruta)}" style="width:100%;height:100%;object-fit:cover;">
            <button type="button" onclick="eliminarFotoReconocimiento(${idx})"
                style="position:absolute;top:3px;right:3px;width:20px;height:20px;border-radius:50%;background:rgba(0,0,0,.6);color:#fff;border:none;cursor:pointer;font-size:12px;line-height:1;">×</button>
        </div>
    `).join('');
    html += `
        <div onclick="abrirModalGaleriaReconocimiento()"
            style="width:90px;height:90px;border-radius:10px;border:2px dashed #d1d5db;display:flex;flex-direction:column;align-items:center;justify-content:center;cursor:pointer;color:#9ca3af;">
            <svg xmlns="http://www.w3.org/2000/svg" style="width:20px;height:20px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            <span style="font-size:10px;margin-top:2px">Agregar</span>
        </div>`;
    cont.innerHTML = `<div style="display:flex;gap:8px;flex-wrap:wrap;">${html}</div>`;
}

function eliminarFotoReconocimiento(idx) {
    window._reconocimientoFotos.splice(idx, 1);
    renderizarGaleriaReconocimiento();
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

/* ==============RENDERIZAR ARCHIVOS====================================== */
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

/* ============FOTO UPLOAD (tipos especiales)===================================== */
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

// async function _subirFotoEspecial(file, inputId) {
//     try {
//         const fd = new FormData();
//         fd.append('archivo', file);
//         const res  = await fetch(_gcApiUrl('/api/portalweb/contenido/multimedia?action=subir'), { method: 'POST', body: fd });
//         const json = await res.json();
//         if (json.ok) {
//             // Guardar ruta para usarla al guardar la publicación
//             window._fotosEspeciales[inputId] = json.ruta;
//             console.log('Foto especial subida:', inputId, json.ruta);
//         } else {
//             console.error('Error subiendo foto especial:', json.msg);
//         }
//     } catch(e) {
//         console.error('Error subiendo foto especial:', e);
//     }
// }
async function _subirFotoEspecial(file, inputId) {
    try {
        const fd = new FormData();
        fd.append('archivo', file);
        const res = await fetch(_gcApiUrl('/api/portalweb/contenido/multimedia?action=subir'), { method: 'POST', body: fd });
        const json = await res.json();
        if (json.ok) {
            window._fotosEspeciales[inputId] = json.ruta;
            // Guardar el med_id para vincularlo al guardar la publicación
            if (!window._fotosEspecialesMedIds) window._fotosEspecialesMedIds = {};
            window._fotosEspecialesMedIds[inputId] = json.id;
            console.log('Foto especial subida:', inputId, json.ruta, 'med_id:', json.id);
        }
    } catch (e) {
        console.error('Error subiendo foto especial:', e);
    }
}

function triggerFotoUpload(inputId) {
    const input = document.getElementById(inputId);
    if (input) input.click();
}

/* ── Cache de datos BD ──────────────────────────── */
window._bdColegiados = null;
window._bdCargos = null;
window._bdPeriodos = null;

async function _cargarCatalogos() {
    if (window._bdColegiados && window._bdCargos && window._bdPeriodos) return;
    try {
        const endpoint = (window.APP_BASE || '../..').replace(/\/$/, '') + '/api/portalweb/contenido/publicaciones';
        const [rC, rCg, rP] = await Promise.all([
            fetch(endpoint + '?action=colegiados'),
            fetch(endpoint + '?action=cargos'),
            fetch(endpoint + '?action=periodos'),
        ]);
        const [jC, jCg, jP] = await Promise.all([rC.json(), rCg.json(), rP.json()]);
        if (jC.ok) window._bdColegiados = jC.data;
        if (jCg.ok) window._bdCargos = jCg.data;
        if (jP.ok) window._bdPeriodos = jP.data;
    } catch (e) {
        console.warn('No se pudieron cargar catálogos BD:', e);
    }
}

function _opcionesSelect(arr, valueKey, labelKey, placeholder = 'Seleccionar...') {
    let html = `<option value="">${placeholder}</option>`;
    (arr || []).forEach(r => {
        html += `<option value="${r[valueKey]}">${r[labelKey]}</option>`;
    });
    return html;
}

/* ── Poblar select de periodos en Consejo Directivo ─ */
async function _poblarPeriodosJunta() {
    await _cargarCatalogos();
    const sel = document.getElementById('junta-periodo-id');
    if (sel && window._bdPeriodos) {
        sel.innerHTML = _opcionesSelect(window._bdPeriodos, 'perio_id', 'perio_nombre', 'Seleccionar periodo...');
    }
}

/* ═══════════════════════════════════════════════════
   CONSEJO DIRECTIVO — miembros dinámicos
   ═══════════════════════════════════════════════════ */
let _juntaCount = 0;

async function agregarMiembroJunta() {
    await _cargarCatalogos();
    const lista = document.getElementById('junta-miembros-lista');
    if (!lista) return;
    _juntaCount++;
    const idx = _juntaCount;

    const opsColegiados = _opcionesSelect(
        window._bdColegiados, 'col_id', 'nombre_completo', 'Buscar colegiado...'
    );
    const opsCargos = _opcionesSelect(
        window._bdCargos, 'cargo_id', 'cargo_nombre', 'Seleccionar cargo...'
    );

    const div = document.createElement('div');
    div.className = 'miembro-card';
    div.id = 'miembro-junta-' + idx;
    div.innerHTML = `
        <div class="miembro-card-header">
            <span class="miembro-card-num">Miembro ${idx}</span>
            <button type="button" class="miembro-card-del"
                onclick="document.getElementById('miembro-junta-${idx}').remove()">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none"
                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <div class="miembro-card-body">
            <div class="grid grid-cols-1 gap-3">

                <!-- Foto -->
                <div class="tipo-foto-row">
                    <div class="tipo-foto-upload" onclick="triggerFotoUpload('foto-junta-${idx}')">
                        <input type="file" id="foto-junta-${idx}" class="hidden" accept="image/*"
                               onchange="previewFoto(this,'prev-junta-${idx}')">
                        <div id="prev-junta-${idx}" class="foto-preview-wrap">
                            <div class="foto-placeholder">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-gray-300"
                                     fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                <span class="text-xs text-gray-400 mt-1">Foto</span>
                                <span class="foto-upload-btn">Subir</span>
                            </div>
                        </div>
                    </div>

                    <div class="tipo-foto-fields">
                        <!-- Colegiado -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Colegiado <span class="text-red-400">*</span>
                            </label>
                            <select id="junta-col-${idx}" data-cs-select data-cs-searchable>
                                ${opsColegiados}
                            </select>
                        </div>

                        <!-- Cargo -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Cargo <span class="text-red-400">*</span>
                            </label>
                            <select id="junta-cargo-${idx}" data-cs-select>
                                ${opsCargos}
                            </select>
                        </div>
                    </div>
                </div>

            </div>
        </div>`;
    lista.appendChild(div);
    window.CustomSelect?.refrescar(); // estiliza los combos recién agregados
}

/* ═══════════════════════════════════════════════════
   GALERÍA DE DECANOS — dinámico con colegiados BD
   ═══════════════════════════════════════════════════ */
let _decanoCount = 0;

async function agregarDecano() {
    await _cargarCatalogos();
    const lista = document.getElementById('galeria-decanos-lista');
    if (!lista) return;
    _decanoCount++;
    const idx = _decanoCount;

    const opsColegiados = _opcionesSelect(
        window._bdColegiados, 'col_id', 'nombre_completo', 'Buscar colegiado...'
    );
    const opsPeriodos = _opcionesSelect(
        window._bdPeriodos, 'perio_id', 'perio_nombre', 'Seleccionar periodo...'
    );

    const div = document.createElement('div');
    div.className = 'miembro-card';
    div.id = 'decano-' + idx;
    div.innerHTML = `
        <div class="miembro-card-header">
            <span class="miembro-card-num">Decano ${idx}</span>
            <button type="button" class="miembro-card-del"
                onclick="document.getElementById('decano-${idx}').remove()">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none"
                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
        <div class="miembro-card-body">
            <div class="tipo-foto-row">
                <div class="tipo-foto-upload" onclick="triggerFotoUpload('foto-decano-${idx}')">
                    <input type="file" id="foto-decano-${idx}" class="hidden" accept="image/*"
                           onchange="previewFoto(this,'prev-decano-${idx}')">
                    <div id="prev-decano-${idx}" class="foto-preview-wrap">
                        <div class="foto-placeholder">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-gray-300"
                                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                            <span class="text-xs text-gray-400 mt-1">Foto</span>
                            <span class="foto-upload-btn">Subir</span>
                        </div>
                    </div>
                </div>

                <div class="tipo-foto-fields">
                    <!-- Colegiado -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Colegiado <span class="text-red-400">*</span>
                        </label>
                        <select id="decano-col-${idx}" data-cs-select data-cs-searchable>
                            ${opsColegiados}
                        </select>
                    </div>

                    <!-- Periodos -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Periodo(s) de gestión <span class="text-red-400">*</span>
                        </label>
                        <div class="periodos-lista" id="periodos-decano-${idx}">
                            <div class="periodo-item">
                                <select class="decano-periodo-sel" data-cs-select>
                                    ${opsPeriodos}
                                </select>
                                <button type="button" class="btn-del-periodo"
                                    onclick="this.closest('.periodo-item').remove()">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" fill="none"
                                         viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </div>
                        </div>
                        <button type="button" class="btn-add-periodo mt-2"
                            onclick="agregarPeriodoDecano('periodos-decano-${idx}')">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" fill="none"
                                 viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                            Agregar periodo
                        </button>
                    </div>
                </div>
            </div>
        </div>`;
    lista.appendChild(div);
    window.CustomSelect?.refrescar(); // estiliza los combos recién agregados
}

async function agregarPeriodoDecano(listaId) {
    await _cargarCatalogos();
    const lista = document.getElementById(listaId);
    if (!lista) return;
    const opsPeriodos = _opcionesSelect(
        window._bdPeriodos, 'perio_id', 'perio_nombre', 'Seleccionar periodo...'
    );
    const div = document.createElement('div');
    div.className = 'periodo-item';
    div.innerHTML = `
        <select class="decano-periodo-sel" data-cs-select>
            ${opsPeriodos}
        </select>
        <button type="button" class="btn-del-periodo"
            onclick="this.closest('.periodo-item').remove()">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3" fill="none"
                 viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>`;
    lista.appendChild(div);
    window.CustomSelect?.refrescar(); // estiliza los combos recién agregados
}

/* =========================================================
   JS TIPOS DE CONTENIDO — CRUD (tipo_contenido.php)
   ========================================================= */
const API = _gcApiUrl('/api/portalweb/contenido/tipo_contenido');
function escHtml(s) { return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
function initToggles() {
    document.querySelectorAll('.toggle-input').forEach(i => {
        const l = i.nextElementSibling;
        if (l) l.style.backgroundColor = i.checked ? '#C90000' : '';
    });
} function toast(msg, ok = true) {
    const el = document.getElementById('toast');
    if (!el) return;
    document.getElementById('toast-msg').textContent = msg;
    el.className = `fixed bottom-6 right-6 z-[9999] flex items-center gap-3 text-white text-sm px-4 py-3 rounded-xl shadow-xl ${ok ? 'bg-gray-900' : 'bg-red-600'}`;
    el.classList.remove('hidden');
    setTimeout(() => el.classList.add('hidden'), 3000);
}
function toggleMenu(btn) { const m = btn.nextElementSibling; const open = m.classList.contains('hidden'); cerrarMenus(); if (open) m.classList.remove('hidden'); }
function cerrarMenus() { document.querySelectorAll('.menu-opciones').forEach(m => m.classList.add('hidden')); }
document.addEventListener('click', e => { if (!e.target.closest('.relative')) cerrarMenus(); });

let _tiposData = [];
let _tiposCurrentPage = 1;
const _tiposPerPage = 10;

async function cargarTabla() {
    const tbody = document.getElementById('tabla-tipos');
    if (!tbody) return;
    const permisos = window.tipoPermisos || {};
    const canEdit = Boolean(permisos.canEdit);
    const canDelete = Boolean(permisos.canDelete);
    const canAnyAction = canEdit || canDelete;
    const colspan = canAnyAction ? 7 : 6;
    tbody.innerHTML = `<tr><td colspan="${colspan}" class="px-6 py-10 text-center text-gray-400 text-sm">Cargando...</td></tr>`;
    try {
        const res = await fetch(API + '?action=listar');
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg);
        _tiposData = json.data;
        _tiposCurrentPage = 1;
        renderTiposPage();
    } catch (e) { tbody.innerHTML = `<tr><td colspan="${colspan}" class="px-6 py-8 text-center text-red-400 text-sm">Error: ${e.message}</td></tr>`; }
}

function renderTiposPage() {
    const tbody = document.getElementById('tabla-tipos');
    if (!tbody) return;
    const permisos = window.tipoPermisos || {};
    const canEdit = Boolean(permisos.canEdit);
    const canDelete = Boolean(permisos.canDelete);
    const canAnyAction = canEdit || canDelete;
    if (_tiposData.length === 0) {
        tbody.innerHTML = `<tr><td colspan="${canAnyAction ? 7 : 6}" class="px-6 py-10 text-center text-gray-400 text-sm">No hay tipos configurados aun.</td></tr>`;
        renderTiposPagination();
        return;
    }

    const start = (_tiposCurrentPage - 1) * _tiposPerPage;
    const end = start + _tiposPerPage;
    const pageData = _tiposData.slice(start, end);

    tbody.innerHTML = pageData.map(t => {
        const actions = [];
        if (canEdit) {
            actions.push(`<button class="opcion-menu" onclick="editarTipo(${t.tc_id});cerrarMenus()"><svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487z"/></svg>Editar</button>`);
            actions.push(`<button class="opcion-menu" onclick="cambiarEstado(${t.tc_id});cerrarMenus()"><svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5"/></svg>Cambiar Estado</button>`);
        }
        if (canDelete) {
            actions.push(`<button class="opcion-menu text-red-500" onclick="pedirEliminar(${t.tc_id},'${escHtml(t.tc_nombre)}');cerrarMenus()"><svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>Eliminar</button>`);
        }
        const menuHtml = canAnyAction ? `<td class="px-6 py-4"><div class="relative"><button onclick="toggleMenu(this)" class="w-8 h-8 flex items-center justify-center rounded-full bg-gray-100 hover:bg-gray-200 transition text-base">⋯</button><div class="menu-opciones hidden absolute right-0 mt-2 w-44 bg-white border border-gray-200 rounded-lg shadow-lg z-10">${actions.join('')}</div></div></td>` : '';
        return `
        <tr class="border-b border-gray-50 hover:bg-gray-50 transition-colors">
            <td class="px-6 py-4 font-medium text-gray-900">${escHtml(t.tc_nombre)}</td>
            <td class="px-6 py-4"><span class="slug-badge">${escHtml(t.tc_slug)}</span></td>
            <td class="px-6 py-4 text-gray-500">${escHtml(t.tc_descripcion || '—')}</td>
            <td class="px-6 py-4 text-gray-700">${t.total_campos}</td>
            <td class="px-6 py-4 text-gray-700">${t.total_publicaciones}</td>
            <td class="px-6 py-4">${t.tc_estado == 1 ? '<span class="chip-activo">Activo</span>' : '<span class="chip-inactivo">Inactivo</span>'}</td>
            ${menuHtml}
        </tr>`;
    }).join('');

    renderTiposPagination();
}

function renderTiposPagination() {
    const container = document.getElementById('paginacion-tipos');
    if (!container) return;
    const totalPages = Math.ceil(_tiposData.length / _tiposPerPage);

    if (totalPages <= 1) {
        container.innerHTML = '';
        return;
    }

    let html = `<div class="flex items-center gap-2 mt-6 justify-end">`;

    // Ant button
    html += `<button onclick="_tiposCurrentPage--; renderTiposPage()" 
                class="px-3 py-1.5 rounded-lg border border-gray-200 text-sm font-medium hover:bg-gray-50 transition-colors ${_tiposCurrentPage === 1 ? 'opacity-50 cursor-not-allowed pointer-events-none' : 'text-gray-700'}" 
                ${_tiposCurrentPage === 1 ? 'disabled' : ''}>Anterior</button>`;

    for (let i = 1; i <= totalPages; i++) {
        const isCurrent = (i === _tiposCurrentPage);
        html += `<button onclick="_tiposCurrentPage = ${i}; renderTiposPage()" 
                    class="w-8 h-8 flex items-center justify-center rounded-lg text-sm font-medium transition-colors 
                    ${isCurrent ? 'bg-[#c90000] text-white' : 'text-gray-600 hover:bg-gray-100'}">${i}</button>`;
    }

    // Sig button
    html += `<button onclick="_tiposCurrentPage++; renderTiposPage()" 
                class="px-3 py-1.5 rounded-lg border border-gray-200 text-sm font-medium hover:bg-gray-50 transition-colors ${_tiposCurrentPage === totalPages ? 'opacity-50 cursor-not-allowed pointer-events-none' : 'text-gray-700'}" 
                ${_tiposCurrentPage === totalPages ? 'disabled' : ''}>Siguiente</button>`;

    html += `</div>`;
    container.innerHTML = html;
}

function abrirModal() {
    if (window.tipoPermisos && !window.tipoPermisos.canCreate) {
        toast('No tienes permisos para crear tipos de contenido.', false);
        return;
    }
    const m = document.getElementById('modal-tipo'); if (!m) return;
    document.getElementById('edit-id').value = '';
    document.getElementById('modal-titulo').textContent = 'Crear tipo de contenido';
    document.getElementById('btn-guardar').textContent = '✓ Aceptar';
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

// async function editarTipo(id) {
//     try {
//         const res  = await fetch(API + `?action=obtener&id=${id}`);
//         const json = await res.json();
//         if (!json.ok) throw new Error(json.msg);
//         const t = json.data;

//         document.getElementById('edit-id').value      = t.tc_id;
//         document.getElementById('modal-titulo').textContent = 'Editar tipo de contenido';
//         document.getElementById('btn-guardar').textContent  = 'Guardar cambios';
//         document.getElementById('inp-nombre').value   = t.tc_nombre;
//         document.getElementById('inp-slug').value     = t.tc_slug;
//         document.getElementById('inp-desc').value     = t.tc_descripcion || '';

//         // ── GUARDS: solo asignar si el elemento existe ──
//         const togEstado = document.getElementById('tog-estado');
//         if (togEstado) togEstado.checked = t.tc_estado == 1;

//         const togAprov = document.getElementById('tog-aprobacion');
//         if (togAprov) togAprov.checked = t.tc_req_aprobacion == 1;

//         const togMenu = document.getElementById('tog-menu');
//         if (togMenu) togMenu.checked = t.tc_menu_publico == 1;

//         document.getElementById('lista-campos').innerHTML = '';
//         (t.campos || []).forEach(c => agregarCampo(c.tcam_nombre, c.tcam_tipo, c.tcam_requerido == 1));

//         ['err-nombre', 'err-slug'].forEach(id => document.getElementById(id)?.classList.add('hidden'));
//         initToggles();

//         document.getElementById('modal-tipo').classList.add('active');
//         document.body.style.overflow = 'hidden';

//     } catch(e) {
//         toast('Error: ' + e.message, false);
//     }
// }

async function editarTipo(id) {
    if (window.tipoPermisos && !window.tipoPermisos.canEdit) {
        toast('No tienes permisos para editar tipos de contenido.', false);
        return;
    }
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

        const togEstado = document.getElementById('tog-estado');
        if (togEstado) togEstado.checked = t.tc_estado == 1;

        const togAprov = document.getElementById('tog-aprobacion');
        if (togAprov) togAprov.checked = t.tc_req_aprobacion == 1;

        const togMenu = document.getElementById('tog-menu');
        if (togMenu) togMenu.checked = t.tc_menu_publico == 1;

        const listaCampos = document.getElementById('lista-campos');
        if (listaCampos) {
            listaCampos.innerHTML = '';
            (t.campos || []).forEach(c => agregarCampo(c.tcam_nombre, c.tcam_tipo, c.tcam_requerido == 1));
        }

        ['err-nombre', 'err-slug'].forEach(id => document.getElementById(id)?.classList.add('hidden'));
        initToggles();

        document.getElementById('modal-tipo').classList.add('active');
        document.body.style.overflow = 'hidden';

    } catch (e) {
        toast('Error: ' + e.message, false);
    }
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
        <select class="campo-tipo" data-cs-select>${opts}</select>
        <label class="flex items-center gap-1.5 cursor-pointer select-none">
            <input type="checkbox" ${requerido ? 'checked' : ''} class="sr-only toggle-input campo-req" />
            <div class="toggle-label relative w-10 h-5 bg-gray-300 rounded-full transition-colors duration-200"><div class="toggle-dot absolute top-0.5 left-0.5 w-4 h-4 bg-white rounded-full shadow transition-transform duration-200"></div></div>
            <span class="text-xs text-gray-500"></span>
        </label>
        <button onclick="this.closest('.campo-item').remove()" class="text-red-400 hover:text-red-600 ml-1"><svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
    `;
    lista.appendChild(div);
    window.CustomSelect?.refrescar(); // estiliza los combos recién agregados
    const tog = div.querySelector('.campo-req');
    const lab = tog?.nextElementSibling;
    if (lab) lab.style.backgroundColor = tog.checked ? '#c90000' : '';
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
    if (window.tipoPermisos && !window.tipoPermisos.canEdit) {
        toast('No tienes permisos para cambiar el estado de tipos de contenido.', false);
        return;
    }
    try {
        const res = await fetch(API + '?action=cambiar_estado', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ tc_id: id }) });
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg);
        toast(json.estado == 1 ? 'Tipo activado' : 'Tipo desactivado'); cargarTabla();
    } catch (e) { toast(e.message, false); }
}

let eliminarId = null;
function pedirEliminar(id, nombre) {
    if (window.tipoPermisos && !window.tipoPermisos.canDelete) {
        toast('No tienes permisos para eliminar tipos de contenido.', false);
        return;
    }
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
        if (window.tipoPermisos && !window.tipoPermisos.canDelete) {
            toast('No tienes permisos para eliminar tipos de contenido.', false);
            return;
        }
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

if (document.getElementById('tabla-tipos')) { cargarTabla(); initToggles(); }


// JS DE SECCION VALORES EN NUVA PUBLCIACION
let _mvValores = [];
let _mvNextId = 1;

function _mvEsc(s) {
    return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function mvCambiarTab(tab, btn) {
    document.querySelectorAll('.mv-tab').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.mv-panel').forEach(p => p.classList.add('hidden'));
    btn.classList.add('active');
    document.getElementById('mv-panel-' + tab)?.classList.remove('hidden');

    if (tab === 'valores') {
        mvRenderizarTabla();
    }
}

/* ── MODAL VALOR ──────────────────────────────────── */
function mvAgregarValor() {
    document.getElementById('mv-edit-idx').value = '-1';
    document.getElementById('mv-modal-titulo').textContent = 'Nuevo valor';
    const btnTxtNuevo = document.getElementById('mv-modal-btn-txt');
    if (btnTxtNuevo) btnTxtNuevo.textContent = 'Aceptar';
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
    const btnTxtEditar = document.getElementById('mv-modal-btn-txt');
    if (btnTxtEditar) btnTxtEditar.textContent = 'Aceptar';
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
        // Se muestra con la URL del dominio principal; wrap.dataset.src conserva la ruta tal como se guarda.
        wrap.innerHTML = '<img src="' + _mvEsc(_gcDisplayMediaUrl(src)) + '" alt="icono" style="width:100%;height:100%;object-fit:cover;border-radius:8px;">';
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

async function mvGuardarValor() {
    try {
        const tituloEl = document.getElementById('mv-val-titulo');
        const titulo = tituloEl ? tituloEl.value.trim() : '';
        if (!titulo) {
            document.getElementById('mv-err-titulo')?.classList.remove('hidden');
            return;
        }
        document.getElementById('mv-err-titulo')?.classList.add('hidden');

        // Subir imagen si hay archivo seleccionado
        const imgInput = document.getElementById('mv-val-img-input');
        let imagenRuta = '';

        const imgWrap = document.getElementById('mv-img-preview');
        // Si ya tiene una ruta guardada (edición), conservarla
        if (imgWrap?.dataset?.src && !imgWrap.dataset.src.startsWith('data:')) {
            imagenRuta = imgWrap.dataset.src;
        }

        // Si hay archivo nuevo seleccionado, subirlo
        if (imgInput?.files?.[0]) {
            try {
                const fd = new FormData();
                fd.append('archivo', imgInput.files[0]);
                const res = await fetch(_gcApiUrl('/api/portalweb/contenido/multimedia?action=subir'), { method: 'POST', body: fd });
                const json = await res.json();
                if (json.ok) imagenRuta = json.ruta;
            } catch (e) {
                console.error('Error subiendo imagen de valor:', e);
            }
        }

        const obj = {
            id: _mvNextId++,
            imagen: imagenRuta,
            titulo: titulo,
            desc: (document.getElementById('mv-val-desc')?.value || '').trim(),
            orden: parseInt(document.getElementById('mv-val-orden')?.value || '1') || 1,
        };

        const editIdxEl = document.getElementById('mv-edit-idx');
        const editIdx = editIdxEl ? parseInt(editIdxEl.value) : -1;

        if (editIdx >= 0 && _mvValores[editIdx]) {
            obj.id = _mvValores[editIdx].id;
            _mvValores[editIdx] = obj;
        } else {
            _mvValores.push(obj);
        }

        _mvValores.sort((a, b) => a.orden - b.orden);
        mvRenderizarTabla();
        mvCerrarModal();

    } catch (err) {
        console.error('mvGuardarValor error:', err);
        mvCerrarModal();
    }

    // Asegurar soporte de cierre limpio con tecla Escape para este modal específico
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') {
            mvCerrarModal();
        }
    });
}

async function mvEliminarValor(idx) {
    const confirmado = await cplConfirmar({
        titulo: 'Eliminar valor',
        mensaje: '¿Eliminar este valor?',
        ayuda: 'Se quitará de la lista; el cambio se guarda al aceptar la publicación.',
        textoAceptar: 'Eliminar',
        icono: 'fa-trash-can',
        iconoAceptar: 'fa-trash-can',
        variante: 'peligro',
    });
    if (!confirmado) return;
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
            ? '<img src="' + _mvEsc(_gcDisplayMediaUrl(v.imagen)) + '" style="width:36px;height:36px;object-fit:cover;border-radius:8px;margin:auto;display:block;">'
            : '<span style="display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;background:#f3f4f6;border-radius:8px;color:#d1d5db;"><svg xmlns=\'http://www.w3.org/2000/svg\' style=\'width:15px;height:15px\' fill=\'none\' viewBox=\'0 0 24 24\' stroke=\'currentColor\' stroke-width=\'1.5\'><rect x=\'3\' y=\'3\' width=\'18\' height=\'18\' rx=\'2\'/><circle cx=\'8.5\' cy=\'8.5\' r=\'1.5\'/><polyline points=\'21 15 16 10 5 21\'/></svg></span>';
        var descCell = v.desc
            ? '<span style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden">' + _mvEsc(v.desc) + '</span>'
            : '<span style="color:#d1d5db;font-style:italic">Sin descripción</span>';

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

if (document.getElementById('reconocimiento-galeria')) {
    renderizarGaleriaReconocimiento();
}


// JS DE GESTIONAR ETIQUETAS
/* =====================================================
   ETIQUETAS — JS para agregar al final de contenido.js

   ENDPOINT: portal-intranet/api/etiquetas.php
   Acciones: listar | crear | editar | cambiar_estado | eliminar

   TABLA BD:
   etiqueta (eti_id, eti_nombre, eti_estado, eti_configurable, eti_created_at, eti_updated_at)
   eti_configurable = 0 → Sistema (no se puede eliminar)
   eti_configurable = 1 → Usuario (creadas por el admin)

   La tabla usa el mismo motor de filtro/paginación que categorias.js
   (paginaActualEtiquetas, registrosPorPaginaEtiquetas, etc.) y el mismo
   patrón row-actions--inline con delegación por data-action, en vez del
   menú "···" que tenía antes.
   ===================================================== */

const ETI_API = `${window.basePath}/api/portalweb/configuracion/etiquetas`;

/* ── Estado ─────────────────────────────────────── */
let _etiData = [];      // Array de etiquetas cargadas
let _etiDelId = null;    // ID pendiente de eliminar

let etiquetasFiltradasActuales = [];
let paginaActualEtiquetas = 1;
let registrosPorPaginaEtiquetas = 10;

/* ── Escape HTML ────────────────────────────────── */
function _etiEsc(s) {
    return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

/* ── Quitar tildes/diacríticos antes de comparar ──
   Sin esto, buscar "educacion" no encuentra "Educación" (mismo bug real
   encontrado y corregido en el buscador de Roles.php). Ninguna etiqueta
   del Ambiente de pruebas tiene tilde hoy, pero el bug se reproduce
   igual con cualquier nombre acentuado que se cree a futuro. */
function _etiNormalizarTexto(valor) {
    return String(valor ?? '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .trim()
        .toLowerCase();
}

/* ── Cargar tabla desde API ─────────────────────── */
async function etiCargarTabla() {
    const tbody = document.getElementById('eti-tbody');
    if (!tbody) return;

    mostrarEstadoCargaEtiquetas();

    try {
        const res = await fetch(ETI_API + '?action=listar');
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg);
        _etiData = json.data;
        etiAplicarFiltros();
    } catch (e) {
        mostrarEstadoErrorEtiquetas(e.message || 'No se pudieron cargar las etiquetas.');
    }
}

/* ── Aplicar búsqueda y filtro de estado ─────────── */
function etiAplicarFiltros() {
    const textoBusqueda = _etiNormalizarTexto(document.getElementById('eti-search')?.value ?? '');
    const estadoSeleccionado = String(document.getElementById('eti-filtro-estado')?.value ?? '');

    etiquetasFiltradasActuales = _etiData.filter((e) => {
        const coincideBusqueda = textoBusqueda === '' || _etiNormalizarTexto(e.eti_nombre).includes(textoBusqueda);
        const coincideEstado = estadoSeleccionado === '' || String(e.eti_estado) === estadoSeleccionado;
        return coincideBusqueda && coincideEstado;
    });

    const totalPaginas = etiObtenerTotalPaginas();
    if (paginaActualEtiquetas > totalPaginas) {
        paginaActualEtiquetas = Math.max(totalPaginas, 1);
    }

    etiRenderizarPagina();
}

function etiFiltrar() {
    paginaActualEtiquetas = 1;
    etiAplicarFiltros();
}

function etiLimpiarFiltros() {
    const buscador = document.getElementById('eti-search');
    const filtroEstado = document.getElementById('eti-filtro-estado');
    if (buscador) buscador.value = '';
    if (filtroEstado) filtroEstado.value = '';
    paginaActualEtiquetas = 1;
    etiAplicarFiltros();
}

/* ── Paginación ───────────────────────────────────── */
function etiControlarCambioRegistrosPorPagina(evento) {
    const valor = String(evento?.target?.value ?? 'todos');
    registrosPorPaginaEtiquetas = valor === 'todos' ? 'todos' : Number(valor);

    ['eti-registros-por-pagina', 'eti-registros-por-pagina-inferior'].forEach((id) => {
        const select = document.getElementById(id);
        if (select) select.value = valor;
    });

    paginaActualEtiquetas = 1;
    etiRenderizarPagina();
}

function etiRenderizarPagina() {
    const totalResultados = etiquetasFiltradasActuales.length;
    const totalPaginas = etiObtenerTotalPaginas();

    if (paginaActualEtiquetas > totalPaginas) {
        paginaActualEtiquetas = Math.max(totalPaginas, 1);
    }

    let registrosPagina = etiquetasFiltradasActuales;

    if (registrosPorPaginaEtiquetas !== 'todos') {
        const limite = Number(registrosPorPaginaEtiquetas);
        const inicio = (paginaActualEtiquetas - 1) * limite;
        registrosPagina = etiquetasFiltradasActuales.slice(inicio, inicio + limite);
    }

    etiRenderTabla(registrosPagina);
    etiActualizarContadores(totalResultados, _etiData.length);
    etiRenderizarPaginacion(totalPaginas);
}

function etiObtenerTotalPaginas() {
    if (registrosPorPaginaEtiquetas === 'todos') return 1;
    const limite = Number(registrosPorPaginaEtiquetas);
    if (limite <= 0) return 1;
    return Math.max(1, Math.ceil(etiquetasFiltradasActuales.length / limite));
}

function etiCambiarPagina(pagina) {
    const totalPaginas = etiObtenerTotalPaginas();
    if (pagina < 1 || pagina > totalPaginas || pagina === paginaActualEtiquetas) return;
    paginaActualEtiquetas = pagina;
    etiRenderizarPagina();
    document.querySelector('.maintenance-list-card')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function etiRenderizarPaginacion(totalPaginas) {
    const html = etiCrearControlesPaginacion(totalPaginas);
    ['eti-paginacion-superior', 'eti-paginacion-inferior'].forEach((id) => {
        const contenedor = document.getElementById(id);
        if (!contenedor) return;
        contenedor.innerHTML = html;
        contenedor.style.display = 'flex';
    });
}

function etiCrearControlesPaginacion(totalPaginas) {
    const paginasDisponibles = Math.max(Number(totalPaginas) || 1, 1);
    const paginasVisibles = etiObtenerPaginasVisibles(paginasDisponibles);

    const botones = paginasVisibles.map((pagina) => {
        if (pagina === '...') {
            return `<span class="maintenance-pagination__ellipsis" aria-hidden="true">...</span>`;
        }
        const activa = Number(pagina) === paginaActualEtiquetas;
        return `
            <button type="button" class="maintenance-pagination__button ${activa ? 'is-active' : ''}"
                data-pagination-page="${pagina}" aria-label="Ir a la página ${pagina}" ${activa ? 'aria-current="page"' : ''}>
                ${pagina}
            </button>
        `;
    }).join('');

    return `
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualEtiquetas - 1}"
            aria-label="Página anterior" title="Página anterior" ${paginaActualEtiquetas <= 1 ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>
        ${botones}
        <button type="button" class="maintenance-pagination__button" data-pagination-page="${paginaActualEtiquetas + 1}"
            aria-label="Página siguiente" title="Página siguiente" ${paginaActualEtiquetas >= paginasDisponibles ? 'disabled' : ''}>
            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
    `;
}

function etiObtenerPaginasVisibles(totalPaginas) {
    if (totalPaginas <= 5) return Array.from({ length: totalPaginas }, (_, i) => i + 1);
    if (paginaActualEtiquetas <= 3) return [1, 2, 3, '...', totalPaginas];
    if (paginaActualEtiquetas >= totalPaginas - 2) return [1, '...', totalPaginas - 2, totalPaginas - 1, totalPaginas];
    return [1, '...', paginaActualEtiquetas, '...', totalPaginas];
}

function etiControlarClickPaginacion(evento) {
    const boton = evento.target.closest('[data-pagination-page]');
    if (!boton || boton.disabled) return;
    etiCambiarPagina(Number(boton.dataset.paginationPage));
}

/* ── Contadores / estados visuales ────────────────── */
function etiActualizarContadores(cantidadFiltrada, cantidadTotal) {
    const total = document.getElementById('eti-total');
    const resumen = document.getElementById('eti-resumen');

    if (total) {
        total.textContent = cantidadFiltrada === 1
            ? 'Se encontró 1 etiqueta.'
            : `Se encontraron ${cantidadFiltrada} etiquetas.`;
    }

    if (!resumen) return;

    if (cantidadFiltrada === 0) {
        resumen.textContent = `Mostrando 0 de ${cantidadTotal} registros`;
        return;
    }

    if (registrosPorPaginaEtiquetas === 'todos') {
        resumen.textContent = `Mostrando 1 a ${cantidadFiltrada} de ${cantidadFiltrada} registros`;
        return;
    }

    const limite = Number(registrosPorPaginaEtiquetas);
    const inicio = (paginaActualEtiquetas - 1) * limite + 1;
    const fin = Math.min(paginaActualEtiquetas * limite, cantidadFiltrada);
    resumen.textContent = `Mostrando ${inicio} a ${fin} de ${cantidadFiltrada} registros`;
}

function mostrarEstadoCargaEtiquetas() {
    const tbody = document.getElementById('eti-tbody');
    if (tbody) {
        tbody.innerHTML = `
            <tr>
                <td colspan="4" class="maintenance-table-empty">
                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>Cargando etiquetas...</span>
                </td>
            </tr>
        `;
    }
    const total = document.getElementById('eti-total');
    const resumen = document.getElementById('eti-resumen');
    if (total) total.textContent = 'Consultando etiquetas...';
    if (resumen) resumen.textContent = 'Cargando registros...';
}

function mostrarEstadoErrorEtiquetas(mensaje) {
    const tbody = document.getElementById('eti-tbody');
    if (tbody) {
        tbody.innerHTML = `
            <tr>
                <td colspan="4" class="maintenance-table-empty">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <span>${_etiEsc(mensaje)}</span>
                </td>
            </tr>
        `;
    }
    const total = document.getElementById('eti-total');
    const resumen = document.getElementById('eti-resumen');
    if (total) total.textContent = 'No se pudieron consultar las etiquetas.';
    if (resumen) resumen.textContent = 'No hay información disponible.';
}

/* ── Render tabla ───────────────────────────────── */
function etiRenderTabla(registros) {
    const tbody = document.getElementById('eti-tbody');
    if (!tbody) return;

    if (registros.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="4" class="maintenance-table-empty">
                    <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
                    <span>No se encontraron etiquetas.</span>
                </td>
            </tr>
        `;
        return;
    }

    tbody.innerHTML = registros.map(etiCrearFila).join('');
}

function etiCrearFila(e) {
    const permisos = window.tipoPermisos || {};
    const canEdit = Boolean(permisos.etiCanEdit);
    const canDelete = Boolean(permisos.etiCanDelete);

    const esSistema = e.eti_configurable == 0;
    const activo = e.eti_estado == 1;
    const id = e.eti_id;
    const nombre = _etiEsc(e.eti_nombre);

    const chipTipo = esSistema
        ? `<span class="status-badge status-badge--info"><i class="fa-solid fa-lock" aria-hidden="true"></i> Sistema</span>`
        : `<span class="status-badge status-badge--neutral">Usuario</span>`;

    const chipEstado = activo
        ? `<span class="status-badge status-badge--active">Activo</span>`
        : `<span class="status-badge status-badge--inactive">Inactiva</span>`;

    const botones = [];

    if (canEdit && !esSistema) {
        botones.push(`
            <button type="button" class="row-actions-button" data-action="editar" data-id="${id}"
                title="Editar etiqueta" aria-label="Editar ${nombre}">
                <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
            </button>
        `);
    }

    if (canEdit) {
        botones.push(`
            <button type="button" class="row-actions-button ${activo ? 'row-actions-button--deactivate' : 'row-actions-button--activate'}"
                data-action="cambiar-estado" data-id="${id}"
                title="${activo ? 'Desactivar' : 'Activar'}" aria-label="${activo ? 'Desactivar' : 'Activar'} ${nombre}">
                <i class="${activo ? 'fa-solid fa-ban' : 'fa-solid fa-check'}" aria-hidden="true"></i>
            </button>
        `);
    }

    if (canDelete && !esSistema) {
        botones.push(`
            <button type="button" class="row-actions-button row-actions-button--danger" data-action="eliminar" data-id="${id}"
                title="Eliminar etiqueta" aria-label="Eliminar ${nombre}">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            </button>
        `);
    }

    return `
        <tr>
            <td>
                <div class="eti-tag-preview-row">
                    <span class="eti-tag-preview">
                        <i class="fa-solid fa-tag" aria-hidden="true"></i>
                        ${nombre}
                    </span>
                    ${esSistema ? '<span class="eti-protegida-label">· Protegida</span>' : ''}
                </div>
            </td>
            <td>${chipTipo}</td>
            <td>${chipEstado}</td>
            <td class="column-actions">
                ${botones.length > 0 ? `<div class="row-actions row-actions--inline">${botones.join('')}</div>` : ''}
            </td>
        </tr>
    `;
}

/* ── Delegación de clics de acciones por fila ────── */
function etiControlarClickDocumento(evento) {
    // Antes onclick="..." inline en cada elemento del HTML -- se pasó a
    // delegación en document (se registra UNA sola vez, dentro del
    // DOMContentLoaded de más abajo, y sigue funcionando aunque los
    // elementos se reemplacen por la navegación AJAX del sidebar, ya que
    // el propio document nunca se destruye). El backdrop del modal de
    // borrar solo cierra si el click fue directo sobre él (no sobre su
    // contenido), igual que antes con "if(event.target===this)".
    if (evento.target === document.getElementById('eti-modal')) {
        etiCerrarModalFuera(evento);
        return;
    }
    if (evento.target.closest('#btnCerrarEtiModal, #btnCancelarEtiqueta')) {
        etiCerrarModal();
        return;
    }
    if (evento.target === document.getElementById('eti-modal-del')) {
        etiCerrarDel();
        return;
    }
    if (evento.target.closest('#btnCancelarEtiDel')) {
        etiCerrarDel();
        return;
    }
    if (evento.target.closest('#eti-btn-guardar')) {
        etiGuardar();
        return;
    }

    const elementoAccion = evento.target.closest('[data-action]');
    if (!elementoAccion) return;

    const accion = elementoAccion.dataset.action;
    const id = Number(elementoAccion.dataset.id);

    if (accion === 'editar') {
        etiAbrirModal(id);
    } else if (accion === 'cambiar-estado') {
        etiCambiarEstado(id);
    } else if (accion === 'eliminar') {
        const eti = _etiData.find((e) => e.eti_id == id);
        etiPedirEliminar(id, eti?.eti_nombre || '');
    }
}

/* ── Modal abrir / cerrar ───────────────────────── */
function etiAbrirModal(id) {
    const permisos = window.tipoPermisos || {};
    if (!Boolean(permisos.etiCanCreate) && id === undefined) {
        toast('No tienes permisos para crear etiquetas.', false);
        return;
    }
    if (!Boolean(permisos.etiCanEdit) && id !== undefined) {
        toast('No tienes permisos para editar etiquetas.', false);
        return;
    }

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
            document.getElementById('eti-btn-txt').textContent = 'Aceptar';
            document.getElementById('eti-inp-nombre').value = eti.eti_nombre || '';
            document.getElementById('eti-tog-estado').checked = eti.eti_estado == 1;
            document.getElementById('eti-preview-txt').textContent = eti.eti_nombre || 'Nombre de ejemplo';
        }
    }

    // Inicializar toggle
    const tog = document.getElementById('eti-tog-estado');
    const lbl = tog?.nextElementSibling;
    if (lbl) lbl.style.backgroundColor = tog?.checked ? '#C90000' : '';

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
        if (txt) txt.textContent = 'Aceptar';
    }
}

/* ── Cambiar estado ─────────────────────────────── */
async function etiCambiarEstado(id) {
    const permisos = window.tipoPermisos || {};
    if (!Boolean(permisos.etiCanEdit)) {
        toast('No tienes permisos para cambiar el estado de etiquetas.', false);
        return;
    }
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
}

/* ── Eliminar ───────────────────────────────────── */
function etiPedirEliminar(id, nombre) {
    const permisos = window.tipoPermisos || {};
    if (!Boolean(permisos.etiCanDelete)) {
        toast('No tienes permisos para eliminar etiquetas.', false);
        return;
    }
    _etiDelId = id;
    const txt = document.getElementById('eti-del-txt');
    if (txt) txt.textContent = `¿Eliminar la etiqueta "${nombre}"?`;
    document.getElementById('eti-modal-del')?.classList.add('active');
    document.body.style.overflow = 'hidden';
}
function etiCerrarDel() {
    document.getElementById('eti-modal-del')?.classList.remove('active');
    document.body.style.overflow = '';
    _etiDelId = null;
}

function iniciarEtiquetas() {
    // "Nueva etiqueta" ya no se muestra/oculta por JS -- ahora el propio
    // PHP solo la imprime cuando $canCreateEtiqueta es true, igual que el
    // resto de páginas unificadas (categorias.php, Ambiente.php).
    document.getElementById('btnNuevaEtiqueta')?.addEventListener('click', () => etiAbrirModal());

    document.getElementById('eti-search')?.addEventListener('input', etiFiltrar);
    document.getElementById('eti-filtro-estado')?.addEventListener('change', etiFiltrar);
    document.getElementById('eti-btn-limpiar')?.addEventListener('click', etiLimpiarFiltros);

    document.getElementById('eti-registros-por-pagina')?.addEventListener('change', etiControlarCambioRegistrosPorPagina);
    document.getElementById('eti-registros-por-pagina-inferior')?.addEventListener('change', etiControlarCambioRegistrosPorPagina);

    document.addEventListener('click', etiControlarClickDocumento);
    document.addEventListener('click', etiControlarClickPaginacion);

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
}

// contenido.js se comparte con nueva_publicacion.php (que todavía no
// navega por AJAX), así que no se puede envolver en una IIFE ni forzar su
// re-ejecución completa como con otros scripts propios de página -- se
// rompería el resto de sus funciones, que ese archivo sigue llamando por
// onclick="..." inline. En cambio, iniciarEtiquetas() -- que solo toca
// elementos con prefijo eti-, inofensivo en cualquier otra página -- se
// llama tanto al cargar (si el documento ya terminó de parsear, este
// <script> se insertó por la navegación AJAX del sidebar y
// DOMContentLoaded ya pasó hace rato) como en cada
// 'ajaxnav:contentswapped' (ver admin-ajax-nav.js), para que los
// filtros/tabla/modal de Etiquetas se re-liguen a los elementos nuevos
// en cada visita, sin depender de que este archivo se re-ejecute entero.
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciarEtiquetas);
} else {
    iniciarEtiquetas();
}
document.addEventListener('ajaxnav:contentswapped', () => {
    if (document.getElementById('eti-tbody')) iniciarEtiquetas();
});

/* ── Preview de video YouTube / Vimeo / Facebook / Local ── */
document.addEventListener('input', function (e) {
    const esVideoInstitucional = e.target.id === 'inp-video-url';
    const esVideoEvento = e.target.id === 'inp-evento-video-url';
    if (!esVideoInstitucional && !esVideoEvento) return;

    const url = e.target.value.trim();
    const wrapId = esVideoInstitucional ? 'video-preview-wrap' : 'evento-video-preview-wrap';
    const ifrId = esVideoInstitucional ? 'video-preview-iframe' : 'evento-video-preview-iframe';
    const wrap = document.getElementById(wrapId);
    const iframe = document.getElementById(ifrId);
    if (!wrap) return;

    // Buscar si hay un reproductor local en el mismo contenedor
    const player = wrap.querySelector('video') || document.getElementById('video-preview-player') || document.getElementById('evento-video-preview-player');

    if (!url) {
        if (iframe) iframe.src = '';
        if (player) player.src = '';
        wrap.classList.add('hidden');
        return;
    }

    const embedUrl = _resolverEmbedUrl(url);

    if (embedUrl) {
        if (iframe) {
            iframe.src = embedUrl;
            iframe.classList.remove('hidden');
        }
        if (player) {
            player.src = '';
            player.classList.add('hidden');
        }
        wrap.classList.remove('hidden');
    } else {
        // Es un video local
        if (iframe) {
            iframe.src = '';
            iframe.classList.add('hidden');
        }
        if (player) {
            let videoSrc = url;
            if (url.startsWith('/')) {
                // Los videos subidos viven en la raíz del dominio principal, no en el intranet.
                const base = window.__MAIN_SITE_URL ?? window.APP_BASE ?? '';
                if (base && url.startsWith(base)) {
                    videoSrc = url;
                } else {
                    videoSrc = base + url;
                }
            }
            player.src = videoSrc;
            player.classList.remove('hidden');
        }
        wrap.classList.remove('hidden');
    }
});

function _resolverEmbedUrl(url) {
    if (!url) return '';

    // YouTube: youtube.com/watch?v=ID  o  youtu.be/ID
    const ytMatch = url.match(/(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&\s?]+)/);
    if (ytMatch) return 'https://www.youtube.com/embed/' + ytMatch[1];

    // Vimeo: vimeo.com/ID
    const vimeoMatch = url.match(/vimeo\.com\/(\d+)/);
    if (vimeoMatch) return 'https://player.vimeo.com/video/' + vimeoMatch[1];

    // Facebook: facebook.com/*/videos/ID  o  fb.watch/ID
    const fbMatch = url.match(/facebook\.com\/(?:[^/]+\/videos\/|video\.php\?v=|watch\/\?v=)(\d+)/i)
        || url.match(/fb\.watch\/([^/?]+)/i);
    if (fbMatch) {
        const encoded = encodeURIComponent(url);
        return `https://www.facebook.com/plugins/video.php?href=${encoded}&show_text=false&width=560`;
    }

    return '';
}


/* ═══════════════════════════════════════════════════
   RECONOCIMIENTO — select de colegiado desde BD
   ═══════════════════════════════════════════════════ */

async function _poblarSelectReconocimiento() {
    await _cargarCatalogos();
    const sel = document.getElementById('rec-col-id');
    if (!sel || !window._bdColegiados) return;
    const prevValue = sel.value;
    const prevText = sel.options[sel.selectedIndex]?.textContent?.split(' — ')[0]?.trim();

    sel.innerHTML = _opcionesSelect(
        window._bdColegiados,
        'col_id',
        'nombre_completo',
        'Seleccionar colegiado...'
    );
    // Actualizar opciones con DNI visible
    window._bdColegiados.forEach(c => {
        const opt = sel.querySelector(`option[value="${c.col_id}"]`);
        if (opt && c.per_nro_dociden) {
            opt.textContent = c.nombre_completo + ' — ' + c.per_nro_dociden;
        }
    });

    if (prevValue && prevValue !== '0' && prevValue !== '') {
        sel.value = prevValue;
    } else if (prevText && prevText !== 'Seleccionar colegiado...' && prevText !== 'Cargando colegiados...') {
        const matchOpt = Array.from(sel.options).find(o => o.textContent.split(' — ')[0].trim() === prevText);
        if (matchOpt) {
            sel.value = matchOpt.value;
        } else {
            const opt = document.createElement('option');
            opt.value = '0';
            opt.textContent = prevText;
            sel.appendChild(opt);
            sel.value = '0';
        }
    }
}

function _recActualizarTitulo() {
    const sel = document.getElementById('rec-col-id');
    const preview = document.getElementById('rec-titulo-preview');
    const titInput = document.querySelector('#bloque-info-general input[type="text"]');

    if (!sel || !preview) return;

    const opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) {
        preview.textContent = 'Selecciona un colegiado...';
        return;
    }

    const nombreCompleto = opt.textContent.split(' — ')[0].trim();
    const titulo = 'Reconocimiento a ' + nombreCompleto;

    preview.textContent = titulo;

    if (titInput) {
        titInput.value = titulo;
    }

    const chkFoto = document.getElementById('rec-usar-foto-perfil');
    if (chkFoto && chkFoto.checked) {
        _toggleFotoPerfil(true);
    }
}

window._fotoReconocimientoOriginalHtml = null;
window._fotoReconocimientoOriginalRuta = null;
function _toggleFotoPerfil(checked) {
    const sel = document.getElementById('rec-col-id');
    const prev = document.getElementById('prev-reconocimiento');
    if (!sel || !prev) return;

    const chk = document.getElementById('rec-usar-foto-perfil');
    if (checked) {
        if (window._fotoReconocimientoOriginalHtml === null) {
            window._fotoReconocimientoOriginalHtml = prev.innerHTML;
            window._fotoReconocimientoOriginalRuta = window._fotosEspeciales?.['foto-reconocimiento'];
        }

        const colId = sel.value;
        if (!colId || colId === '0') {
            if (typeof mostrarToast === 'function') mostrarToast('Primero selecciona un colegiado de la lista', 'warning');
            else if (typeof toast === 'function') toast('Primero selecciona un colegiado de la lista', false);
            if (chk) chk.checked = false;
            return;
        }

        const col = window._bdColegiados?.find(c => c.col_id == colId);
        if (col && col.per_foto) {
            const displayUrl = _getAbsoluteImageUrl(col.per_foto);
            prev.innerHTML = `<img src="${displayUrl}" style="width:110px;height:130px;object-fit:cover;border-radius:10px;">`;
            window._fotosEspeciales = window._fotosEspeciales || {};
            window._fotosEspeciales['foto-reconocimiento'] = col.per_foto;
        } else {
            if (typeof mostrarToast === 'function') mostrarToast('El colegiado seleccionado no tiene foto de perfil', 'warning');
            else if (typeof toast === 'function') toast('El colegiado seleccionado no tiene foto de perfil', false);
            if (chk) chk.checked = false;
            if (window._fotoReconocimientoOriginalHtml !== null) {
                prev.innerHTML = window._fotoReconocimientoOriginalHtml;
            }
            window._fotoReconocimientoOriginalHtml = null;
            window._fotoReconocimientoOriginalRuta = null;
        }
    } else {
        if (window._fotoReconocimientoOriginalHtml !== null) {
            prev.innerHTML = window._fotoReconocimientoOriginalHtml;
        }
        if (window._fotosEspeciales) {
            if (window._fotoReconocimientoOriginalRuta) {
                window._fotosEspeciales['foto-reconocimiento'] = window._fotoReconocimientoOriginalRuta;
            } else {
                delete window._fotosEspeciales['foto-reconocimiento'];
            }
        }
        window._fotoReconocimientoOriginalHtml = null;
        window._fotoReconocimientoOriginalRuta = null;
    }
}
