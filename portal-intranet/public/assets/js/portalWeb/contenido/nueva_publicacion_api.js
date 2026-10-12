/* ==========nueva_publicacion_api.js ============================ */

const NP_API = `${window.basePath}/api/portalweb/contenido/publicaciones`;
const MED_API = `${window.basePath}/api/portalweb/contenido/multimedia`;
const COL_API = `${window.basePath}/api/colegiados_api.php`;

let _fpcJustOpened = false;

// Helper: espera hasta que un select tenga opciones (más de 1)
function _esperarOpciones(selectEl, maxMs = 3000) {
    return new Promise(resolve => {
        if (selectEl.options.length > 1) {
            resolve();
            return;
        }
        const t0 = Date.now();
        const iv = setInterval(() => {
            if (selectEl.options.length > 1 || Date.now() - t0 > maxMs) {
                clearInterval(iv);
                resolve();
            }
        }, 50);
    });
}

/* ── ID de la publicación (0 = nueva) ───────────────────── */
const NP_ID = (function () {
    const p = new URLSearchParams(window.location.search);
    return parseInt(p.get("id") || "0") || 0;
})();

/* ── Estado de archivos ─────────────────────────────────── */
window._archivosExistentes = [];
window._archivosNuevos = [];
window._archivosEliminados = [];
window._misionMedId = null;
window._visionMedId = null;

/* ── Mapas slug ↔ tc_id ─────────────────────────────────── */
window._tcSlugToId = window._tcSlugToId || {};
window._etiNombreToId = window._etiNombreToId || {};

/* ──────────────────TIPOS SIN TÍTULO MANUAL (se auto-genera) ───────────────────────────────────── */
const NP_TIPOS_SIN_TITULO = [
    "reconocimientos", "junta-directiva", "galeria-decanos",
    "organigrama", "mision",
    "reconocimiento", "junta", "galeria"
];

const NP_TITULO_DEFAULT = {
    reconocimientos: () => "Reconocimiento " + new Date().getFullYear(),
    reconocimiento: () => "Reconocimiento " + new Date().getFullYear(),
    "junta-directiva": () => "Consejo Directivo " + new Date().getFullYear(),
    "junta": () => "Consejo Directivo " + new Date().getFullYear(),
    "galeria-decanos": () => "Galería de Decanos " + new Date().getFullYear(),
    "galeria": () => "Galería de Decanos " + new Date().getFullYear(),
    organigrama: () => "Organigrama " + new Date().getFullYear(),
    videos: () => "Videos Institucionales " + new Date().getFullYear(),
    pronunciamiento: () => "Pronunciamientos " + new Date().getFullYear(),
    mision: () => "Misión, Visión y Valores",
};

/* ────────────────────────INIT ────────────────────────────────── */
document.addEventListener("DOMContentLoaded", function () {
    if (NP_ID) {
        const titulo = document.getElementById("npTituloPagina");
        if (titulo) titulo.textContent = "Editar publicación";
        const subtitulo = document.getElementById("npSubtituloPagina");
        if (subtitulo) subtitulo.textContent = "Modifica los datos de la publicación y guarda los cambios.";
        const breadLast = document.querySelector(".admin-breadcrumb .admin-breadcrumb__current");
        if (breadLast) breadLast.textContent = "Editar";
        npCargarPublicacion(NP_ID);
    }

    const _btnAceptar = document.getElementById('btn-guardar-pub');
    if (_btnAceptar) _btnAceptar.addEventListener('click', npGuardar);

    window.procesarArchivo = _procesarArchivoLocal;
    window.eliminarArchivo = _eliminarArchivoLocal;

    /* Cargar multimedia cuando se abre su tab */
    document.addEventListener('click', function (e) {
        if (e.target.closest('[onclick*="multimedia"]')) npCargarMultimedia();
    });
});

/* ──────────────── CARGAR PUBLICACIÓN EXISTENTE ─────────────────────────────────── */
async function npCargarPublicacion(id) {
    try {
        const res = await fetch(NP_API + "?action=obtener&id=" + id);
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg);
        const p = json.data;

        const inpTitulo = document.querySelector('#bloque-info-general input[type="text"]');
        if (inpTitulo) inpTitulo.value = p.pub_titulo || "";

        const textareaRes = document.getElementById("textarea-resumen");
        if (textareaRes) {
            textareaRes.value = p.pub_extracto || "";
            if (typeof contarChars === "function") contarChars(textareaRes, "counter-resumen");
        }

        if (window.quill && p.pub_contenido) window.quill.root.innerHTML = p.pub_contenido;

        if (typeof cselectSetValue === "function" && p.pub_estado) {
            cselectSetValue("cs-estado-pub", p.pub_estado);
            // La fecha se muestra en todos los estados: la guardada si existe; si no, la actual.
            const inpFecha = document.getElementById('pub_fecha_pub');
            if (inpFecha && p.pub_fecha_pub) {
                inpFecha.value = p.pub_fecha_pub.replace(' ', 'T').substring(0, 16);
                inpFecha.dataset.manual = '1'; // no se pisa con la fecha actual
            }
            if (typeof _npActualizarFechaPorEstado === 'function') _npActualizarFechaPorEstado(p.pub_estado);
        }

        const togglesAll = document.querySelectorAll(".toggle-input");
        if (togglesAll[0]) {
            togglesAll[0].checked = p.pub_destacado == 1;
            const lbl = togglesAll[0].nextElementSibling;
            if (lbl) lbl.style.backgroundColor = togglesAll[0].checked ? "#0088FF" : "";
        }
        if (togglesAll[1]) {
            togglesAll[1].checked = p.pub_publico == 1;
            const lbl = togglesAll[1].nextElementSibling;
            if (lbl) lbl.style.backgroundColor = togglesAll[1].checked ? "#0088FF" : "";
        }

        const tipoSlug = _tcIdToSlug(p.tipo_id || p.pub_tc_id);
        if (typeof cselectSetValue === "function") {
            cselectSetValue("cs-tipo", tipoSlug);
            setTimeout(() => {
                if (typeof actualizarTipo === "function") actualizarTipo();
            }, 80);
        }

        const container = document.getElementById("tags-container");
        if (container && p.etiquetas?.length) {
            container.innerHTML = "";
            p.etiquetas.forEach(eti => {
                const span = document.createElement("span");
                span.className = "tag-item";
                span.dataset.etiId = eti.eti_id;
                span.innerHTML = eti.eti_nombre + ' <button onclick="quitarTag(this)">×</button>';
                container.appendChild(span);
            });
        }

        if (p.campos?.length) setTimeout(() => _rellenarCampos(p.campos, tipoSlug), 250);

        if (p.contenido_institucional) {
            const ci = p.contenido_institucional;
            setTimeout(() => {
                const mt = document.getElementById('mision-titulo');
                const ms = document.getElementById('mision-subtitulo');
                const mx = document.getElementById('mision-texto');
                const vt = document.getElementById('vision-titulo');
                const vs = document.getElementById('vision-subtitulo');
                const vx = document.getElementById('vision-texto');
                const vd = document.getElementById('valores-descripcion');

                if (mt) mt.value = ci.ci_mision_titulo || '';
                if (ms) ms.value = ci.ci_mision_subtitulo || '';
                if (mx) mx.value = ci.ci_mision_texto || '';
                if (vt) vt.value = ci.ci_vision_titulo || '';
                if (vs) vs.value = ci.ci_vision_subtitulo || '';
                if (vx) vx.value = ci.ci_vision_texto || '';
                if (vd) vd.value = ci.ci_valores_descripcion || '';

                if (ci.mision_foto) {
                    const w = document.getElementById('prev-mision-wide');
                    if (w) w.innerHTML = `<img src="${_getAbsoluteImageUrl(ci.mision_foto)}" style="width:100%;max-height:320px;object-fit:cover;border-radius:12px;">`;
                    window._fotosEspeciales = window._fotosEspeciales || {};
                    window._fotosEspeciales['foto-mision'] = ci.mision_foto;
                    if (ci.ci_mision_med_id) window._misionMedId = ci.ci_mision_med_id;
                    if (ci.ci_vision_med_id) window._visionMedId = ci.ci_vision_med_id;
                }
                if (ci.vision_foto) {
                    const w = document.getElementById('prev-vision-wide');
                    if (w) w.innerHTML = `<img src="${_getAbsoluteImageUrl(ci.vision_foto)}" style="width:100%;max-height:320px;object-fit:cover;border-radius:12px;">`;
                    window._fotosEspeciales = window._fotosEspeciales || {};
                    window._fotosEspeciales['foto-vision'] = ci.vision_foto;
                }
            }, 300);

            setTimeout(() => {
                if (p.perio_id_valor) {
                    const sel = document.getElementById('junta-periodo-id');
                    if (sel) {
                        _esperarOpciones(sel).then(() => {
                            sel.value = p.perio_id_valor;
                        });
                    }
                }
                if (p.junta_miembros?.length) _cargarJuntaMiembros(p.junta_miembros);
                if (p.galeria_decanos?.length) _cargarDecanos(p.galeria_decanos);
            }, 400);
        }

        // Cargar valores institucionales al editar
        if (p.valores_institucionales?.length) {
            _mvValores = p.valores_institucionales.map((v, i) => ({
                id: _mvNextId++,
                titulo: v.vi_titulo || '',
                desc: v.vi_texto || '',
                orden: v.vi_orden || i + 1,
                imagen: v.vi_icono || '',
            }));
            setTimeout(() => mvRenderizarTabla(), 400);
        }

        window._archivosExistentes = (p.multimedia || []).map(m => ({
            med_id: m.med_id, nombre: m.med_nombre, ruta: m.med_ruta,
            tipo: m.med_tipo, tamanio: m.med_tamanio, _existente: true,
            _portada: Number(m.pm_portada) === 1,
        }));
        _renderizarArchivosGrid();

        setTimeout(() => {
            if (p.junta_miembros?.length) _cargarJuntaMiembros(p.junta_miembros);
            if (p.galeria_decanos?.length) _cargarDecanos(p.galeria_decanos);
        }, 400);

        setTimeout(() => {
            _hidratandoFormulario = false;
            _ocultarLoadingOverlay();
        }, 600);

    } catch (e) {
        _hidratandoFormulario = false;
        console.error("Error cargando publicación:", e);
        if (typeof mostrarToast === "function") mostrarToast("Error al cargar: " + e.message, "danger");
        _ocultarLoadingOverlay();
    }
}

function _ocultarLoadingOverlay() {
    const overlay = document.getElementById('loading-overlay');
    if (overlay) {
        overlay.style.opacity = '0';
        setTimeout(() => {
            if (overlay.parentNode) {
                overlay.parentNode.removeChild(overlay);
            }
        }, 300);
    }
}


// Los archivos subidos (uploads/multimedia, etc.) viven en la raíz del dominio
// PRINCIPAL, no en el subdominio del intranet: por eso se arma la URL con
// __MAIN_SITE_URL (en el servidor es https://cpplambayeque.pe; en local es
// la misma base del proyecto) y no con la base del intranet.
function _getAbsoluteImageUrl(ruta) {
    if (!ruta) return '';
    ruta = String(ruta);
    if (/^(https?:)?\/\//.test(ruta) || ruta.startsWith('data:') || ruta.startsWith('blob:')) return ruta;
    if (ruta.startsWith('../')) return ruta;

    // Rutas viejas guardadas con el prefijo /portal_cpl_1 (el sitio público también lo quita).
    ruta = ruta.replace(/^\/?portal_cpl_1\//, '/');

    const basePath = window.__GLOBAL_BASE_PATH ?? (window.location.pathname.split('/')[0] || '');
    const mainSite = String(window.__MAIN_SITE_URL ?? basePath).replace(/\/+$/, '');

    if (!ruta.includes('/') && !ruta.includes('\\')) {
        return `${mainSite}/uploads/multimedia/${ruta}`;
    }

    // Ya viene con la base del proyecto (caso local: /CPL_PRUEBA/uploads/...)
    if (basePath !== '' && ruta.startsWith(basePath + '/')) {
        return ruta;
    }

    return `${mainSite}/${ruta.replace(/^\/+/, '')}`;
}

/* ───────────────RELLENAR CAMPOS PERSONALIZADOS (modo editar) ─────────────────────────── */
function _rellenarCampos(campos, tipoSlug) {
    const panelKey = _slugToPanel(tipoSlug);
    const bloque = document.getElementById('campos-' + panelKey);
    if (!bloque) return;

    window._fotosEspeciales = window._fotosEspeciales || {};

    campos.forEach((c) => {
        const valor = c.pcv_valor || c.valor || '';
        if (!valor) return;
        const nombre = (c.tcam_nombre || c.nombre || '').toLowerCase().trim();

        // --- Imágenes: mostrar preview y guardar ruta ---
        if (nombre.includes('foto') || nombre.includes('imagen')) {
            let inp = null;
            const inputsFile = bloque.querySelectorAll('input[type="file"]');
            if (inputsFile.length === 1) {
                inp = inputsFile[0];
            } else {
                inputsFile.forEach(fileInput => {
                    const idNormalizado = fileInput.id.toLowerCase();
                    const nombreNormalizado = nombre.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
                    const palabrasNombre = nombreNormalizado.split(/\s+/);
                    const coincide = palabrasNombre.some(pal => pal.length > 2 && idNormalizado.includes(pal));
                    if (coincide) {
                        inp = fileInput;
                    }
                });
            }

            if (inp) {
                const wrapId = inp.id.replace('foto-', 'prev-') + (inp.id.includes('organigrama') ? '-wide' : '');
                const wrap = document.getElementById(wrapId) ||
                    document.getElementById(inp.id.replace('foto-', 'prev-') + '-wide') ||
                    document.getElementById(inp.id.replace('foto-', 'prev-'));
                const displayVal = _getAbsoluteImageUrl(valor);
                if (wrap) {
                    if (wrap.classList.contains('foto-preview-wrap') || wrap.closest('.foto-preview-wrap')) {
                        wrap.innerHTML = `<img src="${displayVal}" style="width:110px;height:130px;object-fit:cover;border-radius:10px;">`;
                    } else {
                        wrap.innerHTML = `<img src="${displayVal}" style="width:100%;max-height:320px;object-fit:cover;border-radius:12px;">`;
                    }
                }
                window._fotosEspeciales[inp.id] = valor;
            }
            return;
        }
        const labels = bloque.querySelectorAll('label');
        labels.forEach((lbl) => {
            const lblTxt = lbl.textContent.replace('*', '').trim().toLowerCase();
            if (!lblTxt || lblTxt.length < 3) return;
            // Match: el nombre del campo coincide con el label
            const match = lblTxt.includes(nombre.split(' ')[0]) ||
                nombre.includes(lblTxt.split(' ')[0]);
            if (!match) return;

            const control = lbl.closest('div')?.querySelector(
                'input:not([type="file"]):not(.sr-only):not([type="hidden"]), textarea, select'
            );
            if (control && !control.value) {
                control.value = valor;
            }
        });
    });

    if (panelKey === 'mision') {
        const countCampo = campos.find(c => (c.tcam_nombre || c.nombre || '').toLowerCase() === 'valores_count');
        if (countCampo) {
            const count = parseInt(countCampo.pcv_valor || countCampo.valor || '0');
            if (count > 0) {
                _mvValores = [];
                for (let i = 1; i <= count; i++) {
                    const titulo = campos.find(c => (c.tcam_nombre || c.nombre || '').toLowerCase() === 'valor titulo ' + i);
                    const desc = campos.find(c => (c.tcam_nombre || c.nombre || '').toLowerCase() === 'valor descripcion ' + i);
                    const orden = campos.find(c => (c.tcam_nombre || c.nombre || '').toLowerCase() === 'valor orden ' + i);
                    const img = campos.find(c => (c.tcam_nombre || c.nombre || '').toLowerCase() === 'valor imagen ' + i);
                    if (titulo) {
                        _mvValores.push({
                            id: _mvNextId++,
                            titulo: titulo.pcv_valor || titulo.valor || '',
                            desc: desc ? (desc.pcv_valor || desc.valor || '') : '',
                            orden: orden ? parseInt(orden.pcv_valor || orden.valor || i) : i,
                            imagen: img ? (img.pcv_valor || img.valor || '') : '',
                        });
                    }
                }
                // Render con delay para asegurar que el DOM esté listo
                setTimeout(() => mvRenderizarTabla(), 100);
            }
        }
    }
    if (panelKey === 'junta') {
        const inicio = campos.find(c => (c.tcam_nombre || c.nombre || '').toLowerCase() === 'periodo inicio');
        const fin = campos.find(c => (c.tcam_nombre || c.nombre || '').toLowerCase() === 'periodo fin');
        const periodoInputs = document.querySelectorAll('#campos-junta .junta-periodo-row input[type="number"]');
        if (inicio && periodoInputs[0]) periodoInputs[0].value = inicio.pcv_valor || inicio.valor || '';
        if (fin && periodoInputs[1]) periodoInputs[1].value = fin.pcv_valor || fin.valor || '';
    }

    if (panelKey === 'reconocimiento') {
        // Foto
        const fotoC = campos.find(c => (c.tcam_nombre || c.nombre || '').toLowerCase().includes('foto'));
        if (fotoC?.pcv_valor || fotoC?.valor) {
            const ruta = fotoC.pcv_valor || fotoC.valor;
            window._fotosEspeciales = window._fotosEspeciales || {};
            window._fotosEspeciales['foto-reconocimiento'] = ruta;
            const prev = document.getElementById('prev-reconocimiento');
            const displayRuta = _getAbsoluteImageUrl(ruta);
            if (prev) prev.innerHTML = `<img src="${displayRuta}" style="width:110px;height:130px;object-fit:cover;border-radius:10px;">`;
        }

        // Descripción
        const descC = campos.find(c => (c.tcam_nombre || c.nombre || '').toLowerCase().includes('descripcion'));
        const txtDesc = document.getElementById('rec-descripcion');
        if (descC && txtDesc) txtDesc.value = descC.pcv_valor || descC.valor || '';

        // Tipo de distinción
        const distC = campos.find(c => (c.tcam_nombre || c.nombre || '').toLowerCase().includes('distincion'));
        const selDist = document.getElementById('rec-distincion');
        if (distC && selDist) selDist.value = distC.pcv_valor || distC.valor || '';

        // colegiado
        const nomC = campos.find(c => (c.tcam_nombre || c.nombre || '').toLowerCase().includes('nombre completo'));
        if (nomC) {
            const selCol = document.getElementById('rec-col-id');
            if (selCol) {
                const colIdGuardado = nomC.col_id ? String(nomC.col_id) : null;
                const nombreVal = nomC.pcv_valor || nomC.valor || '';

                const esperarColegiados = (maxMs = 4000) => new Promise(resolve => {
                    if (window._bdColegiados?.length > 0 && selCol.options.length > 1) {
                        resolve();
                        return;
                    }
                    const t0 = Date.now();
                    const iv = setInterval(() => {
                        if ((window._bdColegiados?.length > 0 && selCol.options.length > 1) || Date.now() - t0 > maxMs) {
                            clearInterval(iv);
                            resolve();
                        }
                    }, 50);
                });

                esperarColegiados().then(() => {
                    let seleccionado = false;

                    if (colIdGuardado && colIdGuardado !== '0') {
                        selCol.value = colIdGuardado;
                        if (selCol.value === colIdGuardado) seleccionado = true;
                    }

                    if (!seleccionado && nombreVal) {
                        const matchOpt = Array.from(selCol.options).find(
                            o => o.textContent.split(' — ')[0].trim() === nombreVal
                        );
                        if (matchOpt) {
                            selCol.value = matchOpt.value;
                            seleccionado = true;
                        }
                    }

                    if (!seleccionado && nombreVal) {
                        const opt = document.createElement('option');
                        opt.value = '0';
                        opt.textContent = nombreVal;
                        selCol.appendChild(opt);
                        selCol.value = '0';
                    }

                    if (seleccionado) {
                        const col = window._bdColegiados.find(c => c.col_id == selCol.value);
                        if (col && col.per_foto && window._fotosEspeciales['foto-reconocimiento'] === col.per_foto) {
                            const chkFoto = document.getElementById('rec-usar-foto-perfil');
                            if (chkFoto) chkFoto.checked = true;
                            window._fotoReconocimientoOriginalHtml = document.getElementById('prev-reconocimiento')?.innerHTML;
                            window._fotoReconocimientoOriginalRuta = col.per_foto;
                        }
                    }

                    if (typeof _recActualizarTitulo === 'function') _recActualizarTitulo();
                });
            }
        }
    }

}

// no duplicado 
window._mediaLibrary = window._mediaLibrary || null;

async function _obtenerMultimediaLibrary() {
    if (window._mediaLibrary) return window._mediaLibrary;
    try {
        const res = await fetch(MED_API + "?action=listar");
        const json = await res.json();
        window._mediaLibrary = json.ok ? (json.data || []) : [];
    } catch (e) {
        window._mediaLibrary = [];
    }
    return window._mediaLibrary;
}

function _buscarDuplicadoEnLibreria(nombreArchivo) {
    const lib = window._mediaLibrary || [];
    const nombreLower = nombreArchivo.toLowerCase().trim();
    return lib.find(m => (m.med_nombre || "").toLowerCase().trim() === nombreLower) || null;
}

function mostrarAlertaCentro(mensaje) {
    const overlay = document.createElement('div');
    overlay.style.cssText = `position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;pointer-events:none;`;

    const box = document.createElement('div');
    box.style.cssText = `
    background:#eff6ff;color:#1d4ed8;border-radius:24px;padding:24px 28px;max-width:320px;
    text-align:center;box-shadow:0 12px 40px rgba(0,0,0,.18);font-size:14px;font-weight:500;line-height:1.4;
    display:flex;flex-direction:column;align-items:center;gap:10px;animation:alertaCentroIn .25s ease-out;`;
    box.innerHTML = `
    <div style="width:48px;height:48px;border-radius:50%;background:#3b82f6;display:flex;align-items:center;justify-content:center;">
      <svg xmlns="http://www.w3.org/2000/svg" style="width:24px;height:24px;color:#fff" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
      </svg>
    </div>
    <p>${mensaje}</p>`;

    overlay.appendChild(box);
    document.body.appendChild(overlay);

    setTimeout(() => {
        box.style.animation = 'alertaCentroOut .25s ease-in forwards';
        setTimeout(() => overlay.remove(), 250);
    }, 2600);
}

function _gcSubirArchivoConProgreso(file) {
    return new Promise((resolve, reject) => {
        const fd = new FormData();
        fd.append("archivo", file);

        const xhr = new XMLHttpRequest();
        xhr.open("POST", MED_API + "?action=subir", true);

        xhr.upload.onprogress = function (e) {
            if (e.lengthComputable) {
                const percent = Math.round((e.loaded / e.total) * 100);
                const txt = document.querySelector('#upload-state-loading p.text-xs') ||
                    document.querySelector('#upload-state-loading p:last-child');
                if (txt) {
                    txt.textContent = `SUBIENDO: ${percent}%`;
                }
            }
        };

        xhr.onload = function () {
            const txt = document.querySelector('#upload-state-loading p.text-xs') ||
                document.querySelector('#upload-state-loading p:last-child');
            if (txt) txt.textContent = 'CARGANDO';

            if (xhr.status === 200) {
                try {
                    const res = JSON.parse(xhr.responseText);
                    if (res.ok) {
                        resolve(res);
                    } else {
                        reject(new Error(res.msg || "Error al subir archivo"));
                    }
                } catch (e) {
                    reject(new Error("Error al procesar respuesta del servidor."));
                }
            } else {
                reject(new Error("Error de conexión con el servidor."));
            }
        };

        xhr.onerror = function () {
            const txt = document.querySelector('#upload-state-loading p.text-xs') ||
                document.querySelector('#upload-state-loading p:last-child');
            if (txt) txt.textContent = 'CARGANDO';
            reject(new Error("Error de red con el servidor."));
        };

        xhr.send(fd);
    });
}

if (!document.getElementById('alerta-centro-styles')) {
    const style = document.createElement('style');
    style.id = 'alerta-centro-styles';
    style.innerHTML = `
    @keyframes alertaCentroIn { from { opacity:0; transform:scale(.85); } to { opacity:1; transform:scale(1); } }
    @keyframes alertaCentroOut { from { opacity:1; transform:scale(1); } to { opacity:0; transform:scale(.9); } }
  `;
    document.head.appendChild(style);
}

/* ────────────ARCHIVOS — interceptar procesarArchivo ───────────────────────────────── */
async function _procesarArchivoLocal(file) {
    const formatosPermitidos = ["image/jpeg", "image/png", "application/pdf", "image/gif", "image/webp", "video/mp4", "video/webm", "video/quicktime"];
    const maxSize = 6000 * 1024 * 1024;

    if (!formatosPermitidos.includes(file.type)) {
        if (typeof _mostrarEstado === "function") _mostrarEstado("error", null, "Formato no permitido. Use JPG, PNG, PDF o un video MP4/WEBM/MOV.");
        setTimeout(() => {
            if (typeof resetearEstadoUpload === "function") resetearEstadoUpload();
        }, 3500);
        return;
    }

    if (file.size > maxSize) {
        if (typeof _mostrarEstado === "function") _mostrarEstado("error", null, "El archivo supera el máximo permitido de 6 GB.");
        setTimeout(() => {
            if (typeof resetearEstadoUpload === "function") resetearEstadoUpload();
        }, 3500);
        return;
    }

    const ext = file.name.split(".").pop().toLowerCase();
    const tipo = ["jpg", "jpeg", "png", "gif", "webp"].includes(ext) ? "img" : ext === "pdf" ? "doc" : "vid";
    const sizeStr = file.size > 1048576 ? (file.size / 1048576).toFixed(1) + " MB" : Math.round(file.size / 1024) + " KB";

    // IMPORTANTE: elegir un archivo solo lo PREPARA. No se sube ni se agrega a la publicación
    // hasta pulsar "Aceptar" (y a la biblioteca recién al guardar la publicación); "Cancelar"
    // lo descarta sin dejar nada en el servidor.

    // Si el modal se abrió para un campo especial (ej. foto de Reconocimiento)
    if (window._modalCampoEspecialTarget) {
        if (!window._modalCampoEspecialTarget.modoGaleria) mediaSeleccionados.length = 0;
        mediaSeleccionados.push({nombre: file.name, size: sizeStr, tipo, origen: "computadora", _file: file});
        if (typeof actualizarBotonConfirmar === "function") actualizarBotonConfirmar();
        if (typeof resetearEstadoUpload === "function") resetearEstadoUpload();
        return;
    }

    const yaEnPublicacion = (window._archivosNuevos || []).some(a => a.nombre === file.name)
        || (window._archivosExistentes || []).some(a => a.nombre === file.name);
    const yaPreparado = mediaSeleccionados.some(m => m.nombre === file.name);
    if (yaEnPublicacion || yaPreparado) {
        mostrarAlertaCentro(`"${file.name}" ya está agregado a esta publicación.`);
        if (typeof resetearEstadoUpload === "function") resetearEstadoUpload();
        return;
    }

    // --- Revisar si ya existe un archivo con el mismo nombre en la Biblioteca Multimedia ---
    await _obtenerMultimediaLibrary();
    const duplicado = _buscarDuplicadoEnLibreria(file.name);
    if (duplicado) {
        const yaEstaDup = (window._archivosNuevos || []).some(a => a.med_id === duplicado.med_id)
            || (window._archivosExistentes || []).some(a => a.med_id === duplicado.med_id)
            || mediaSeleccionados.some(m => m.med_id === duplicado.med_id);

        if (yaEstaDup) {
            mostrarAlertaCentro(`"${file.name}" ya está agregado a esta publicación.`);
        } else {
            const sizeDup = duplicado.med_tamanio > 1048576
                ? (duplicado.med_tamanio / 1048576).toFixed(1) + " MB"
                : Math.round(duplicado.med_tamanio / 1024) + " KB";
            mediaSeleccionados.push({
                nombre: duplicado.med_nombre, ruta: duplicado.med_ruta, size: sizeDup,
                tipo: duplicado.med_tipo, origen: "multimedia", med_id: duplicado.med_id,
            });
            if (typeof actualizarBotonConfirmar === "function") actualizarBotonConfirmar();
            mostrarAlertaCentro(`Ya tenías "${file.name}" en tu Biblioteca Multimedia.<br>Lo usamos sin subirlo de nuevo.`);
        }
        if (typeof resetearEstadoUpload === "function") resetearEstadoUpload();
        return;
    }

    // Caso regular: queda preparado en el modal (se sube al guardar la publicación)
    mediaSeleccionados.push({nombre: file.name, size: sizeStr, tipo, origen: "computadora", _file: file});
    if (typeof actualizarBotonConfirmar === "function") actualizarBotonConfirmar();
    if (typeof resetearEstadoUpload === "function") resetearEstadoUpload();
}

/* Lista de archivos preparados en la pestaña "Mi computadora" (aún sin subir). */
function _renderArchivosPreparados() {
    const tab = document.getElementById("tab-computadora");
    if (!tab) return;
    let lista = document.getElementById("computadora-sel-lista");
    if (!lista) {
        lista = document.createElement("div");
        lista.id = "computadora-sel-lista";
        lista.className = "mt-3";
        lista.addEventListener("click", function (e) {
            const btn = e.target.closest("[data-preparado-idx]");
            if (!btn) return;
            mediaSeleccionados.splice(parseInt(btn.dataset.preparadoIdx, 10), 1);
            if (typeof actualizarBotonConfirmar === "function") actualizarBotonConfirmar();
        });
        tab.appendChild(lista);
    }
    const esc = (t) => (typeof escaparHtml === "function" ? escaparHtml(t) : String(t));
    const items = mediaSeleccionados.map((m, i) => ({m, i})).filter(x => x.m.origen === "computadora");
    lista.innerHTML = items.map(({m, i}) => `
        <div class="flex items-center justify-between gap-3 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm mb-1.5">
            <span class="truncate text-gray-700" title="${esc(m.nombre)}">${esc(m.nombre)}</span>
            <span class="flex items-center gap-3 shrink-0">
                <span class="text-xs text-gray-400">${esc(m.size || "")}</span>
                <button type="button" data-preparado-idx="${i}" title="Quitar" aria-label="Quitar ${esc(m.nombre)}"
                    class="text-gray-400 hover:text-red-600 cursor-pointer"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </span>
        </div>`).join("") +
        (items.length ? '<p class="text-xs text-gray-400 mt-1">Se agregarán a la publicación al pulsar Aceptar.</p>' : "");
}

// Cada vez que cambia la selección del modal (o se cierra), se redibuja esa lista.
document.addEventListener("DOMContentLoaded", function () {
    const original = window.actualizarBotonConfirmar;
    if (typeof original !== "function") return;
    window.actualizarBotonConfirmar = function () {
        const r = original.apply(this, arguments);
        _renderArchivosPreparados();
        return r;
    };
});
function _eliminarArchivoLocal(idx) {
    const totalExist = window._archivosExistentes.length;
    if (idx < totalExist) {
        window._archivosEliminados.push(window._archivosExistentes[idx].med_id);
        window._archivosExistentes.splice(idx, 1);
    } else {
        const ni = idx - totalExist;
        window._archivosNuevos.splice(ni, 1);
        if (window.archivosAdjuntos) window.archivosAdjuntos.splice(ni, 1);
    }
    _renderizarArchivosGrid();
}

function _renderizarArchivosGrid() {
    const todos = [...window._archivosExistentes, ...window._archivosNuevos];
    const targets = [
        {grid: "archivos-grid", dropZ: "drop-zone", btnMas: "btn-agregar-mas"},
        {grid: "archivos-grid-rec", dropZ: "drop-zone-rec", btnMas: "btn-agregar-mas-rec"},
    ];

    targets.forEach(t => {
        const grid = document.getElementById(t.grid);
        if (!grid) return;
        const dropZ = document.getElementById(t.dropZ);
        const btnMas = document.getElementById(t.btnMas);

        if (todos.length === 0) {
            grid.innerHTML = "";
            grid.classList.add("hidden");
            if (dropZ) dropZ.style.display = "flex";
            if (btnMas) btnMas.classList.add("hidden");
            return;
        }
        if (dropZ) dropZ.style.display = "none";
        grid.classList.remove("hidden");
        if (btnMas) btnMas.classList.remove("hidden");
        grid.innerHTML = "";
        todos.forEach((arch, idx) => grid.appendChild(_crearCardArchivoV2(arch, idx)));
    });
}

function _crearCardArchivoV2(arch, idx) {
    const ext = arch.nombre.split(".").pop().toLowerCase();
    const tipo = arch.tipo || "doc";
    const thumb = tipo === "img" ? "thumb-img" : tipo === "doc" ? "thumb-pdf" : "thumb-gray";
    const badge = {pdf: "badge-pdf", jpg: "badge-jpg", jpeg: "badge-jpg", png: "badge-png"}[ext] || "badge-def";
    const esExistente = !!arch._existente;

    const rutaCopia = arch.ruta || ('/uploads/' + arch.nombre);
    let displayRuta;
    if (!arch.ruta && typeof Blob !== 'undefined' && arch._file instanceof Blob) {
        // Archivo recién elegido que aún no se sube: se previsualiza el archivo local
        // (antes se armaba una ruta /uploads/<nombre> que no existe y salía rota).
        arch._previewUrl = arch._previewUrl || URL.createObjectURL(arch._file);
        displayRuta = arch._previewUrl;
    } else {
        displayRuta = typeof _gcDisplayMediaUrl === 'function' ? _gcDisplayMediaUrl(rutaCopia) : (window.MAIN_SITE_URL || window.__MAIN_SITE_URL || window.APP_BASE || '') + rutaCopia;
    }

    const iconSVG = tipo === "img"
        ? `<img src="${displayRuta}" style="width:100%;height:100%;object-fit:cover;border-radius:8px;">`
        : tipo === "doc"
            ? `<svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>`
            : `<svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.723v6.554a1 1 0 01-1.447.894L15 14M3 8a2 2 0 012-2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8z"/></svg>`;

    const badgeGuardado = esExistente
        ? `<span style="position:absolute;top:6px;left:6px;background:#22c55e;color:#fff;font-size:9px;font-weight:700;padding:2px 6px;border-radius:999px;z-index:2">BD</span>`
        : `<span style="position:absolute;top:6px;left:6px;background:#f59e0b;color:#fff;font-size:9px;font-weight:700;padding:2px 6px;border-radius:999px;z-index:2">NUEVO</span>`;

    const textoEliminar = esExistente ? "Quitar" : "Eliminar";

    // Estrellita: solo en imágenes. Marca la imagen que se muestra como portada en el portal público.
    const esPortada = tipo === "img" && !!arch._portada;
    const botonPortada = tipo === "img"
        ? `<button class="fpc-btn-star" type="button" title="${esPortada ? 'Portada (clic para quitar)' : 'Usar como portada'}" aria-pressed="${esPortada}" style="width:28px;height:28px;border:none;background:${esPortada ? '#fef3c7' : '#f3f4f6'};border-radius:6px;cursor:pointer;display:flex;align-items:center;justify-content:center">
            <svg xmlns="http://www.w3.org/2000/svg" style="width:14px;height:14px" viewBox="0 0 24 24" fill="${esPortada ? '#f59e0b' : 'none'}" stroke="${esPortada ? '#f59e0b' : '#6b7280'}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
          </button>`
        : "";

    const card = document.createElement("div");
    card.className = "file-preview-card";
    card.style.position = "relative";

    card.innerHTML = `${badgeGuardado}
    <div class="fpc-top" style="display:flex;justify-content:flex-end;gap:4px;padding:4px 4px 0;">
      ${botonPortada}
      <button class="fpc-btn-copy" title="Copiar enlace" style="width:28px;height:28px;border:none;background:#f3f4f6;border-radius:6px;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#6b7280;flex-shrink:0;"
        onmouseover="this.style.background='#e5e7eb'" onmouseout="this.style.background='#f3f4f6'">
        <svg xmlns="http://www.w3.org/2000/svg" style="width:13px;height:13px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
      </button>
      <button class="fpc-btn-del" title="${textoEliminar}" style="width:28px;height:28px;border:none;background:#fee2e2;border-radius:6px;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#dc2626;flex-shrink:0;"
        onmouseover="this.style.background='#fecaca'" onmouseout="this.style.background='#fee2e2'">
        <svg xmlns="http://www.w3.org/2000/svg" style="width:13px;height:13px" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
      </button>
    </div>
    <div class="fpc-thumb ${thumb}">${iconSVG}</div>
    <div class="fpc-info">
      <p class="fpc-name" title="${arch.nombre}">${arch.nombre}</p>
      <div class="fpc-meta">
        <span class="fpc-size">${arch.size || _formatSize(arch.tamanio)}</span>
        <span class="fpc-badge ${badge}">${ext.toUpperCase()}</span>
      </div>
    </div>`;

    card.dataset.ruta = rutaCopia;

    card.querySelector('.fpc-btn-copy').addEventListener('click', function (e) {
        e.stopPropagation();
        navigator.clipboard.writeText(rutaCopia).then(() => {
            if (typeof mostrarToast === 'function') mostrarToast('Enlace copiado', 'success');
        }).catch(() => {
        });
    });

    card.querySelector('.fpc-btn-star')?.addEventListener('click', function (e) {
        e.stopPropagation();
        _alternarPortada(arch);
    });

    card.querySelector('.fpc-btn-del').addEventListener('click', function (e) {
        e.stopPropagation();
        _eliminarArchivoLocal(idx);
    });

    return card;
}

/** Solo una imagen puede ser la portada: al marcar una se desmarcan las demás; volver a pulsarla la quita. */
function _alternarPortada(arch) {
    const quedaMarcada = !arch._portada;
    [...window._archivosExistentes, ...window._archivosNuevos].forEach(a => {
        a._portada = false;
    });
    arch._portada = quedaMarcada;
    _renderizarArchivosGrid();
}

function _formatSize(bytes) {
    if (!bytes) return "—";
    return bytes > 1048576 ? (bytes / 1048576).toFixed(1) + " MB" : Math.round(bytes / 1024) + " KB";
}

/* ────────────────── GUARDAR ─────────────────────────────── */
let _npGuardando = false;

async function npGuardar() {
    if (_npGuardando) return; // ya se está guardando, ignora clics repetidos
    _npGuardando = true;

    const btn = document.getElementById('btn-guardar-pub');
    const btnTxt = document.getElementById('mv-modal-btn-txt');
    const txtOriginal = btnTxt ? btnTxt.textContent : null;

    if (btn) {
        btn.disabled = true;
        btn.style.opacity = '0.7';
        btn.style.cursor = 'not-allowed';
    }
    if (btnTxt) btnTxt.textContent = 'Guardando...';
    try {
        const tipoSlug = (typeof cselectGetValue === "function" && cselectGetValue("cs-tipo")) || "";
        const tc_id = window._tcSlugToId?.[tipoSlug] || _tcSlugFallback(tipoSlug);
        const tituloRaw = document.querySelector('#bloque-info-general input[type="text"]')?.value?.trim() || "";
        const titulo = _resolverTitulo(tipoSlug, tituloRaw);
        console.log('tipoSlug:', tipoSlug, '| titulo resuelto:', titulo);
        const extracto = document.getElementById("textarea-resumen")?.value?.trim() || "";
        const contenido = window.quill ? window.quill.root.innerHTML : "";
        const estado = (typeof cselectGetValue === "function" && cselectGetValue("cs-estado-pub")) || "borrador";

        let pub_fecha_pub = null;
        if (estado === 'programado') {
            const inpFecha = document.getElementById('pub_fecha_pub');
            if (!inpFecha || !inpFecha.value) {
                if (typeof mostrarToast === "function") mostrarToast("Debes especificar la fecha y hora de programación", "danger");
                _npGuardando = false;
                if (btn) {
                    btn.disabled = false;
                    btn.style.opacity = '';
                    btn.style.cursor = '';
                }
                if (btnTxt) btnTxt.textContent = txtOriginal || 'Aceptar';
                return;
            }
            // Validar que la fecha no sea anterior o igual a la actual
            const fechaSeleccionada = new Date(inpFecha.value);
            const fechaActual = new Date();
            if (fechaSeleccionada <= fechaActual) {
                if (typeof mostrarToast === "function") mostrarToast("La fecha de programación debe ser futura (posterior a la actual)", "danger");
                _npGuardando = false;
                if (btn) {
                    btn.disabled = false;
                    btn.style.opacity = '';
                    btn.style.cursor = '';
                }
                if (btnTxt) btnTxt.textContent = txtOriginal || 'Aceptar';
                return;
            }
            pub_fecha_pub = inpFecha.value;
        } else {
            // Borrador y Publicado: se guarda la fecha y hora indicadas (por defecto, las actuales).
            const inpOtra = document.getElementById('pub_fecha_pub');
            pub_fecha_pub = (inpOtra && inpOtra.value) ? inpOtra.value : null;
            // Publicado con fecha futura: el portal público lo mostraría ya (solo mira el estado) y
            // quedaría fijado arriba por su fecha. Para publicar en una fecha futura existe "Programado".
            if (estado === 'publicado' && pub_fecha_pub && new Date(pub_fecha_pub) > new Date(Date.now() + 60000)) {
                if (typeof mostrarToast === "function") mostrarToast('La fecha es futura. Para que se publique en esa fecha elige el estado "Programado", o deja la fecha actual para publicar ahora.', "danger");
                _npGuardando = false;
                if (btn) {
                    btn.disabled = false;
                    btn.style.opacity = '';
                    btn.style.cursor = '';
                }
                if (btnTxt) btnTxt.textContent = txtOriginal || 'Aceptar';
                return;
            }
        }

        const esTipoSinTitulo = NP_TIPOS_SIN_TITULO.includes(tipoSlug);
        if (!titulo && !esTipoSinTitulo) {
            if (typeof mostrarToast === "function") mostrarToast("El título es obligatorio", "danger");
            _npGuardando = false;
            if (btn) {
                btn.disabled = false;
                btn.style.opacity = '';
                btn.style.cursor = '';
            }
            if (btnTxt) btnTxt.textContent = txtOriginal || 'Aceptar';
            return;
        }

        const toggles = document.querySelectorAll(".toggle-input");
        const destacado = toggles[0]?.checked ? 1 : 0;
        const publico = toggles[1]?.checked !== false ? 1 : 0;
        // Esperar a que terminen uploads de fotos en curso (decanos / junta directiva)
        const uploadsEnCurso = document.querySelectorAll('[data-foto-uploading="1"]');
        if (uploadsEnCurso.length > 0) {
            if (btnTxt) btnTxt.textContent = 'Subiendo fotos...';
            await new Promise(resolve => {
                let intentos = 0;
                const maxIntentos = 100; // hasta 10 s (100 × 100 ms)
                const poll = setInterval(() => {
                    intentos++;
                    const aun = document.querySelectorAll('[data-foto-uploading="1"]').length;
                    if (aun === 0 || intentos >= maxIntentos) {
                        clearInterval(poll);
                        resolve();
                    }
                }, 100);
            });
            if (btnTxt) btnTxt.textContent = 'Guardando...';
        }

        const etiquetasIds = _recopilarEtiquetasIds();
        const panelKey = _slugToPanel(tipoSlug);
        const campos = _recopilarCampos(panelKey, tc_id);
        const medIdsNuevos = [];


        for (const arch of window._archivosNuevos) {
            // Si ya tiene med_id (pre-subido o de biblioteca), solo vincular
            if (arch.med_id) {
                medIdsNuevos.push(arch.med_id);
                continue;
            }
            // Fallback: subir archivo si por alguna razón tiene _file sin med_id
            if (!arch._file) continue;
            const fd = new FormData();
            fd.append("archivo", arch._file);
            const r = await fetch(MED_API + "?action=subir", {method: "POST", body: fd});
            const j = await r.json();
            if (!j.ok) throw new Error(j.msg || ('No se pudo subir el archivo "' + arch.nombre + '".'));
            arch.med_id = j.id;
            medIdsNuevos.push(j.id);
        }

        const payload = {
            pub_tc_id: tc_id, pub_titulo: titulo, pub_extracto: extracto,
            pub_contenido: contenido, pub_estado: estado,
            pub_destacado: destacado, pub_publico: publico,
            pub_fecha_pub: pub_fecha_pub,
            etiquetas: etiquetasIds, campos,
            junta_miembros: _recopilarJuntaMiembros(),
            galeria_decanos: _recopilarDecanos(),
        };

        if (panelKey === 'junta') {
            const selPeriodo = document.getElementById('junta-periodo-id');
            if (selPeriodo?.value) payload.perio_id = parseInt(selPeriodo.value);
        }

        if (panelKey === 'reconocimiento') {
            const selCol = document.getElementById('rec-col-id');
            const opt = selCol?.options[selCol?.selectedIndex];
            const nombreCol = opt?.value ? opt.textContent.split(' — ')[0].trim() : '';
            if (nombreCol) payload.pub_titulo = `Reconocimiento a ${nombreCol}`;
        }

        if (tipoSlug === 'mision') {
            // Misión
            payload.mision_titulo = document.getElementById('mision-titulo')?.value?.trim() || 'Misión';
            payload.mision_subtitulo = document.getElementById('mision-subtitulo')?.value?.trim() || '';
            payload.mision_texto = document.getElementById('mision-texto')?.value?.trim() || '';
            payload.vision_titulo = document.getElementById('vision-titulo')?.value?.trim() || 'Visión';
            payload.vision_subtitulo = document.getElementById('vision-subtitulo')?.value?.trim() || '';
            payload.vision_texto = document.getElementById('vision-texto')?.value?.trim() || '';

            payload.mision_med_id = window._misionMedId || null;
            payload.vision_med_id = window._visionMedId || null;

            payload.valores_descripcion = document.getElementById('valores-descripcion')?.value?.trim() || '';

            // Año de gestión
            payload.pub_anio = new Date().getFullYear();

            payload.valores_institucionales = _mvValores.map(v => ({
                titulo: v.titulo,
                desc: v.desc,
                orden: v.orden,
                imagen: v.imagen,
            }));
        }

        // --- ASIGNAR FECHA DE PUBLICACIÓN SEGÚN EL TIPO (si no es programado) ---
        if (estado !== 'programado' && (tipoSlug === 'eventos' || panelKey === 'evento')
            && document.getElementById('pub_fecha_pub')?.dataset.manual !== '1') {
            const fEvento = campos.find(c => c.nombre && c.nombre.toLowerCase().includes('fecha del evento'));
            if (fEvento && fEvento.valor) {
                payload.pub_fecha_pub = fEvento.valor;
            }
        }

        if (NP_ID) payload.pub_id = NP_ID;


        if (window._fotosEspecialesMedIds) {
            Object.values(window._fotosEspecialesMedIds).forEach(id => {
                const numId = parseInt(id);
                if (numId && !medIdsNuevos.includes(numId)) {
                    medIdsNuevos.push(numId);
                }
            });

        }

        const action = NP_ID ? "editar" : "crear";
        const res = await fetch(NP_API + "?action=" + action, {
            method: "POST",
            headers: {"Content-Type": "application/json"},
            body: JSON.stringify(payload)
        });
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg);
        const pub_id = NP_ID || json.id;

        for (const med_id of medIdsNuevos) {
            await fetch(MED_API + "?action=vincular", {
                method: "POST",
                headers: {"Content-Type": "application/json"},
                body: JSON.stringify({pub_id, med_id})
            });
        }
        for (const med_id of window._archivosEliminados) {
            await fetch(MED_API + "?action=desvincular", {
                method: "POST",
                headers: {"Content-Type": "application/json"},
                body: JSON.stringify({pub_id, med_id})
            });
        }

        // Portada: la imagen marcada con la estrellita (o ninguna). Ya está vinculada a la publicación.
        const archivoPortada = [...window._archivosExistentes, ...window._archivosNuevos].find(a => a._portada && a.med_id);
        await fetch(MED_API + "?action=portada", {
            method: "POST",
            headers: {"Content-Type": "application/json"},
            body: JSON.stringify({pub_id, med_id: archivoPortada ? archivoPortada.med_id : 0})
        });

        if (typeof mostrarToast === "function") mostrarToast(NP_ID ? "Publicación actualizada ✓" : "Publicación creada ✓", "success");
        if (typeof window.__adminMarkInternalNavigation === 'function') {
            window.__adminMarkInternalNavigation();
        }
        setTimeout(() => {
            window.location.href = `${window.basePath}/publicaciones`;
        }, 1100);
    } catch (e) {
        console.error("Error guardando:", e);
        if (typeof mostrarToast === "function") mostrarToast("Error: " + e.message, "danger");
        if (btn) {
            btn.disabled = false;
            btn.style.opacity = '';
            btn.style.cursor = '';
        }
        if (btnTxt && txtOriginal) btnTxt.textContent = txtOriginal;
        _npGuardando = false;
    }
}


/* ────────────────── HELPERS ───────────────────────────── */
function _recopilarEtiquetasIds() {
    const ids = [];
    document.querySelectorAll("#tags-container .tag-item").forEach(tag => {
        const nombre = tag.textContent.replace("×", "").trim();
        if (tag.dataset.etiId) ids.push(parseInt(tag.dataset.etiId));
        else if (window._etiNombreToId?.[nombre]) ids.push(window._etiNombreToId[nombre]);
    });
    return ids;
}

function _recopilarCampos(panelKey, tc_id) {
    if (panelKey === 'mision') return [];
    const bloque = document.getElementById('campos-' + panelKey);
    if (!bloque) return [];
    const campos = [];
    const fotoMap = {
        'foto principal': null,
        'imagen del organigrama': 'foto-organigrama',
    };

    bloque.querySelectorAll('label').forEach((lbl) => {
        const nombre = lbl.textContent.replace('*', '').trim();
        const nombreLower = nombre.toLowerCase();
        if (nombreLower.includes('foto') || nombreLower.includes('imagen')) {
            const inputFile = lbl.closest('div')?.querySelector('input[type="file"]');
            if (inputFile) {
                const ruta = window._fotosEspeciales[inputFile.id] || '';
                if (ruta) {
                    campos.push({
                        tcam_id: null,
                        nombre: nombre,
                        valor: ruta,
                    });
                }
            }

            return;
        }
        const control = lbl.closest('div')?.querySelector(
            'input:not([type="file"]):not(.sr-only):not([type="hidden"]), textarea, select'
        );
        if (!control || !nombre) return;

        // Ignorar inputs ocultos de IDs
        if (control.id === 'inp-reconocimiento-col-id') return;

        const tcamId = control.dataset?.tcamId || null;
        const valor = control.value?.trim() || '';

        if (valor) {
            const campo = {tcam_id: tcamId, nombre: nombre, valor};
            if (panelKey === 'reconocimiento' && nombreLower.includes('nombre completo')) {
                const hiddenColId = document.getElementById('inp-reconocimiento-col-id');
                if (hiddenColId?.value) campo.col_id = parseInt(hiddenColId.value);
            }
            campos.push(campo);
        }
    });

    // --- Caso especial: Misión, Visión y Valores ---
    if (panelKey === 'mision') {
        // Recopilar valores institucionales
        _mvValores.forEach((v, idx) => {
            if (v.titulo) {
                campos.push({nombre: 'Valor titulo ' + (idx + 1), valor: v.titulo});
                campos.push({nombre: 'Valor descripcion ' + (idx + 1), valor: v.desc || ''});
                campos.push({nombre: 'Valor orden ' + (idx + 1), valor: String(v.orden || idx + 1)});
                if (v.imagen) campos.push({nombre: 'Valor imagen ' + (idx + 1), valor: v.imagen});
            }
        });
        // Guardar count de valores
        if (_mvValores.length > 0) {
            campos.push({nombre: 'valores_count', valor: String(_mvValores.length)});
        }
    }

    if (panelKey === 'junta') {
        const periodoInputs = document.querySelectorAll('#campos-junta .junta-periodo-row input[type="number"]');
        if (periodoInputs.length >= 2) {
            const anioInicio = periodoInputs[0].value.trim();
            const anioFin = periodoInputs[1].value.trim();
            if (anioInicio) campos.push({nombre: 'Periodo inicio', valor: anioInicio});
            if (anioFin) campos.push({nombre: 'Periodo fin', valor: anioFin});
        }
    }

    if (panelKey === 'reconocimiento') {
        campos.length = 0; // limpiar lo que recopiló el bucle genérico

        const selCol = document.getElementById('rec-col-id');
        const selDist = document.getElementById('rec-distincion');
        const txtDesc = document.getElementById('rec-descripcion');
        const fotoRuta = window._fotosEspeciales?.['foto-reconocimiento'] || '';


        const colOpt = selCol?.options[selCol?.selectedIndex];
        const nombre = colOpt?.value ? colOpt.textContent.split(' — ')[0].trim() : '';
        const dist = selDist?.value || '';
        const desc = txtDesc?.value?.trim() || '';
        const colId = parseInt(selCol?.value || '0') || null;

        if (fotoRuta) campos.push({nombre: 'Foto del colegiado', valor: fotoRuta});
        if (nombre) campos.push({nombre: 'Nombre completo', valor: nombre, col_id: colId});
        if (dist) campos.push({nombre: 'Tipo de distincion', valor: dist});
        if (desc) campos.push({nombre: 'Descripcion / Resena', valor: desc});
    }

    return campos.filter(c => c.valor);
}

function _recopilarJuntaMiembros() {
    const miembros = [];
    document.querySelectorAll('#junta-miembros-lista .miembro-card').forEach((card, idx) => {
        // Obtener col_id desde el select de colegiado
        const selCol = card.querySelector('select[id^="junta-col-"]');
        const selCargo = card.querySelector('select[id^="junta-cargo-"]');
        const colId = selCol?.value || '';
        const cargoId = selCargo?.value || '';
        const fotoRuta = card.dataset.fotoRuta || '';

        // Necesitamos el nombre del colegiado para jdm_nombre
        const colOpt = selCol?.options[selCol.selectedIndex];
        const nombre = colOpt?.value
            ? colOpt.textContent.split(' — ')[0].trim()
            : '';

        // Nombre del cargo
        const cargoOpt = selCargo?.options[selCargo.selectedIndex];
        const cargo = cargoOpt?.value
            ? cargoOpt.textContent.trim()
            : '';

        if (!colId) return; // ignorar si no seleccionó colegiado

        miembros.push({
            nombre,
            cargo,
            col_id: parseInt(colId) || null,
            cargo_id: parseInt(cargoId) || null,
            foto_ruta: fotoRuta,
            orden: idx + 1,
            cons_id: card.dataset.consId || null,
        });
    });
    return miembros;
}

function _recopilarDecanos() {
    const decanos = [];
    document.querySelectorAll('#galeria-decanos-lista .miembro-card').forEach((card, idx) => {
        const selCol = card.querySelector('select[id^="decano-col-"]');
        const colId = selCol?.value || '';

        const colOpt = selCol?.options[selCol.selectedIndex];
        const nombre = colOpt?.value
            ? colOpt.textContent.split(' — ')[0].trim()
            : '';

        if (!colId) return; // ignorar si no seleccionó colegiado

        // Priorizar la ruta guardada en _fotosEspeciales (actualizada tras upload al servidor)
        // Si no existe, usar card.dataset.fotoRuta (foto preexistente cargada al editar)
        const inputFoto = card.querySelector('input[type="file"][id^="foto-decano-"]');
        const fotoDesdeEspeciales = inputFoto?.id ? (window._fotosEspeciales?.[inputFoto.id] || '') : '';
        const fotoRuta = fotoDesdeEspeciales || card.dataset.fotoRuta || '';

        // Periodos: cada .decano-periodo-sel es un select con perio_id como value
        const periodos = [];
        card.querySelectorAll('.decano-periodo-sel').forEach(sel => {
            if (sel.value) {
                const periodoOpt = sel.options[sel.selectedIndex];
                periodos.push(periodoOpt.textContent.trim()); // texto del periodo
            }
        });

        decanos.push({
            nombre,
            col_id: parseInt(colId) || null,
            foto_ruta: fotoRuta,
            orden: idx + 1,
            periodos, // array de strings con nombre del periodo
        });
    });
    return decanos;
}

function _tcIdToSlug(tc_id) {
    const map = {
        1: "noticias",
        2: "comunicados",
        3: "eventos",
        4: "boletines",
        5: "convenios",
        6: "cursos",
        7: "reconocimientos",
        8: "historia",
        9: "mision",
        10: "junta-directiva",
        11: "galeria-decanos",
        12: "organigrama"
    };
    if (window._tcSlugToId) {
        for (const [slug, id] of Object.entries(window._tcSlugToId)) {
            if (id == tc_id) return slug;
        }
    }
    return map[tc_id] || "noticias";
}

function _tcSlugFallback(slug) {
    const map = {
        noticias: 1, comunicados: 2, eventos: 3, boletines: 4, convenios: 5, cursos: 6,
        reconocimientos: 7, historia: 8, mision: 9, "junta-directiva": 10,
        "galeria-decanos": 11, organigrama: 12,
        pronunciamiento: 13, pronunciamientos: 13,
        videos: 14, "videos-institucionales": 14,
        // slugs cortos
        noticia: 1, comunicado: 2, evento: 3, boletin: 4, convenio: 5, curso: 6,
        reconocimiento: 7, junta: 10, galeria: 11
    };
    return map[slug] || 1;
}

function _slugToPanel(slug) {
    const map = {
        noticias: "noticia", comunicados: "comunicado", eventos: "evento",
        boletines: "boletin", convenios: "convenio", cursos: "curso",
        reconocimientos: "reconocimiento", historia: "historia", mision: "mision",
        "junta-directiva": "junta", "galeria-decanos": "galeria", organigrama: "organigrama",
        pronunciamiento: "pronunciamiento", pronunciamientos: "pronunciamiento",
        videos: "videos", "videos-institucionales": "videos",
        noticia: "noticia", comunicado: "comunicado", evento: "evento",
        boletin: "boletin", convenio: "convenio", curso: "curso",
        reconocimiento: "reconocimiento", junta: "junta", galeria: "galeria"
    };
    return map[slug] || slug;
}

function _resolverTitulo(tipoSlug, tituloActual) {
    if (tituloActual) return tituloActual;
    const fn = NP_TITULO_DEFAULT[tipoSlug];
    return fn ? fn() : "";
}

function _buscarBtnAceptar() {
    return Array.from(document.querySelectorAll("button")).find(btn => {
        const txt = (btn.textContent || "").trim();
        return (txt === "Aceptar" || txt.includes("Aceptar")) &&
            (btn.closest(".flex.items-start.justify-between") || btn.closest(".flex.items-center.gap-2"));
    });
}

/* ───────────────── MULTIMEDIA — cargar desde API ───────────────────────────────── */
let _multimediaCargada = false;

async function npCargarMultimedia() {
    if (_multimediaCargada) return;
    const grid = document.getElementById("multimedia-grid");
    const loading = document.getElementById("multimedia-loading");
    if (!grid) return;
    try {
        const res = await fetch(MED_API + "?action=listar");
        const json = await res.json();
        if (!json.ok) throw new Error(json.msg || "Error al listar");
        if (loading) loading.remove();
        _multimediaCargada = true;
        const items = json.data || [];
        // no duplicados
        window._mediaLibrary = items;
        if (!items.length) {
            grid.innerHTML = '<p class="text-xs text-gray-400 text-center py-8 col-span-full">No hay archivos.</p>';
            return;
        }
        grid.innerHTML = "";
        items.forEach(m => {
            const ext = (m.med_nombre || "").split(".").pop().toLowerCase();
            const tipo = m.med_tipo || (["jpg", "jpeg", "png", "gif", "webp"].includes(ext) ? "img" : ext === "pdf" ? "doc" : "vid");
            const size = m.med_tamanio ? (m.med_tamanio > 1048576 ? (m.med_tamanio / 1048576).toFixed(1) + " MB" : Math.round(m.med_tamanio / 1024) + " KB") : "—";
            const nombre = m.med_nombre || "archivo";
            // miniatura real para imágenes, ícono genérico para docs y videos - subir archivos/nueva_publicacion
            const iconImg = `<svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>`;
            const iconDoc = `<svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>`;
            const iconVid = `<svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.3"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.723v6.554a1 1 0 01-1.447.894L15 14M3 8a2 2 0 012-2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8z"/></svg>`;
            const colorClass = tipo === "img" ? "img-green" : "img-gray";
            const thumbContent = tipo === "img"
                ? `<img src="${_getAbsoluteImageUrl(m.med_ruta)}" alt="${nombre}" class="w-full h-full object-cover"
               onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
             <div class="w-full h-full hidden items-center justify-center">${iconImg}</div>`
                : (tipo === "vid" ? iconVid : iconDoc);
            const card = document.createElement("div");
            card.className = "media-select-card";
            card.dataset.tipo = tipo;
            card.dataset.nombre = nombre.toLowerCase();
            card.dataset.medId = m.med_id;
            card.innerHTML = `<div class="media-select-thumb ${colorClass}" style="overflow:hidden;position:relative">${thumbContent}<div class="media-check-overlay"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></div></div><div class="media-select-info"><p class="text-xs font-medium text-gray-700 truncate" title="${nombre}">${nombre}</p><p class="text-xs text-gray-400">${size}</p></div>`;
            card.addEventListener("click", () => toggleMediaSelect(card, nombre, size, tipo));
            grid.appendChild(card);
        });
    } catch (e) {
        if (loading) loading.innerHTML = '<p class="text-xs text-red-400 text-center py-8">Error al cargar.</p>';
    }
}

async function _cargarJuntaMiembros(miembros) {
    const lista = document.getElementById('junta-miembros-lista');
    if (!lista || !miembros?.length) return;
    lista.innerHTML = '';
    _juntaCount = 0;

    for (const m of miembros) {
        await agregarMiembroJunta();
        const cards = lista.querySelectorAll('.miembro-card');
        const card = cards[cards.length - 1];
        if (!card) continue;

        const selCol = card.querySelector('select[id^="junta-col-"]');
        const selCargo = card.querySelector('select[id^="junta-cargo-"]');

        // Esperar a que los selects tengan opciones
        if (selCol) await _esperarOpciones(selCol);
        if (selCargo) await _esperarOpciones(selCargo);

        if (selCol && m.col_id) {
            selCol.value = String(m.col_id);
            if (!selCol.value || selCol.value != m.col_id) {
                const opt = document.createElement('option');
                opt.value = m.col_id;
                opt.textContent = m.jdm_nombre || ('colegiado #' + m.col_id);
                selCol.appendChild(opt);
                selCol.value = m.col_id;
            }
        }

        if (selCargo && m.cargo_id) {
            selCargo.value = String(m.cargo_id);
            if (!selCargo.value || selCargo.value != m.cargo_id) {
                const opt = document.createElement('option');
                opt.value = m.cargo_id;
                opt.textContent = m.jdm_cargo || ('Cargo #' + m.cargo_id);
                selCargo.appendChild(opt);
                selCargo.value = m.cargo_id;
            }
        }

        if (m.jdm_foto_ruta) {
            card.dataset.fotoRuta = m.jdm_foto_ruta;
            window._fotosEspeciales = window._fotosEspeciales || {};
            const inputFoto = card.querySelector('input[type="file"]');
            if (inputFoto) window._fotosEspeciales[inputFoto.id] = m.jdm_foto_ruta;
            const preview = card.querySelector('.foto-preview-wrap');
            if (preview) preview.innerHTML = `<img src="${_getAbsoluteImageUrl(m.jdm_foto_ruta)}" style="width:110px;height:130px;object-fit:cover;border-radius:10px;">`;
        }

        if (m.col_id) card.dataset.colId = m.col_id;
        if (m.cargo_id) card.dataset.cargoId = m.cargo_id;
    }
}

async function _cargarDecanos(decanos) {
    const lista = document.getElementById('galeria-decanos-lista');
    if (!lista || !decanos?.length) return;
    lista.innerHTML = '';
    _decanoCount = 0;

    for (const d of decanos) {
        await agregarDecano();
        const cards = lista.querySelectorAll('.miembro-card');
        const card = cards[cards.length - 1];
        if (!card) continue;

        const selCol = card.querySelector('select[id^="decano-col-"]');

        // Esperar a que el select tenga opciones
        if (selCol) await _esperarOpciones(selCol);

        if (selCol && d.col_id) {
            selCol.value = String(d.col_id);
            if (!selCol.value || selCol.value != d.col_id) {
                const opt = document.createElement('option');
                opt.value = d.col_id;
                opt.textContent = d.gd_nombre || ('colegiado #' + d.col_id);
                selCol.appendChild(opt);
                selCol.value = d.col_id;
            }
        }

        if (d.gd_foto_ruta) {
            card.dataset.fotoRuta = d.gd_foto_ruta;
            window._fotosEspeciales = window._fotosEspeciales || {};
            const inputFoto = card.querySelector('input[type="file"]');
            if (inputFoto) window._fotosEspeciales[inputFoto.id] = d.gd_foto_ruta;
            const preview = card.querySelector('.foto-preview-wrap');
            if (preview) preview.innerHTML = `<img src="${_getAbsoluteImageUrl(d.gd_foto_ruta)}" style="width:110px;height:130px;object-fit:cover;border-radius:10px;">`;
        }

        if (d.col_id) card.dataset.colId = d.col_id;

        // Periodos
        const periodosCont = card.querySelector('[id^="periodos-decano-"]');
        if (periodosCont && d.periodos?.length) {
            periodosCont.innerHTML = '';
            for (const p of d.periodos) {
                const periodoTexto = typeof p === 'string' ? p : (p.gdp_periodo || '');
                if (!periodoTexto) continue;

                await agregarPeriodoDecano(periodosCont.id);
                const sels = periodosCont.querySelectorAll('.decano-periodo-sel');
                const sel = sels[sels.length - 1];
                if (!sel) continue;

                // Esperar opciones del select de periodo
                await _esperarOpciones(sel);

                const matchOpt = Array.from(sel.options).find(
                    o => o.textContent.trim() === periodoTexto
                );
                if (matchOpt) {
                    sel.value = matchOpt.value;
                } else {
                    const opt = document.createElement('option');
                    opt.value = '0';
                    opt.textContent = periodoTexto;
                    sel.appendChild(opt);
                    sel.value = '0';
                }
            }
        }
    }
}

// 8
document.addEventListener('DOMContentLoaded', () => {
    // Inicializar autocomplete cuando el campo ya existe en el HTML
    const inpReconom = document.getElementById('inp-reconocimiento-nombre');
    if (inpReconom) {
        let timerRec;
        inpReconom.addEventListener('input', () => {
            clearTimeout(timerRec);
            const q = inpReconom.value.trim();
            const dd = document.getElementById('dd-reconocimiento');
            if (!dd) return;
            if (q.length < 2) {
                dd.style.display = 'none';
                return;
            }
            timerRec = setTimeout(async () => {
                try {
                    const res = await fetch(`${COL_API}?action=buscar_colegiados&q=${encodeURIComponent(q)}`);
                    const json = await res.json();
                    if (!json.ok || !json.data.length) {
                        dd.innerHTML = `<div style="padding:10px 14px;font-size:13px;color:#9ca3af">Sin resultados</div>`;
                        dd.style.display = 'block';
                        return;
                    }
                    dd.innerHTML = json.data.map(c => `
                        <div style="padding:10px 14px;cursor:pointer;border-bottom:1px solid #f3f4f6;font-size:13px"
                            onmouseover="this.style.background='#f8faff'" onmouseout="this.style.background=''"
                            onclick="seleccionarColegiado('${c.nombre_completo.replace(/'/g, "\\'")}', ${c.col_id})">
                            <div style="font-weight:500;color:#111827">${c.nombre_completo}</div>
                            <div style="font-size:11px;color:#9ca3af;margin-top:2px">
                                Reg. ${c.col_nro_registro_cpp || '—'} · 
                                <span style="color:${c.estado_habilitacion === 'Habilitado' ? '#16a34a' : '#d97706'}">${c.estado_habilitacion || ''}</span>
                            </div>
                        </div>
                    `).join('');
                    dd.style.display = 'block';
                } catch (e) {
                    console.error(e);
                }
            }, 320);
        });
        document.addEventListener('click', e => {
            const dd = document.getElementById('dd-reconocimiento');
            if (dd && !dd.contains(e.target) && e.target !== inpReconom) dd.style.display = 'none';
        });
    }
    // Buscador de decanos en el HTML (filtrarDecanosHtml)
    window.filtrarDecanosHtml = function (q) {
        const dd = document.getElementById('dd-decanos-html');
        if (!dd) return;
        if (!q || q.length < 2) {
            dd.style.display = 'none';
            return;
        }
        const decanos = window.NP_DECANOS || [];
        const filtrados = decanos.filter(d => d.nombre_completo.toLowerCase().includes(q.toLowerCase()));
        if (!filtrados.length) {
            dd.innerHTML = `<div style="padding:10px 14px;font-size:13px;color:#9ca3af">Sin coincidencias</div>`;
            dd.style.display = 'block';
            return;
        }
        dd.innerHTML = filtrados.slice(0, 10).map(d => `
            <div style="padding:10px 14px;cursor:pointer;border-bottom:1px solid #f3f4f6;font-size:13px"
                onmouseover="this.style.background='#f0fdf4'" onmouseout="this.style.background=''"
                onclick="agregarDecanoDesdeHtml('${d.nombre_completo.replace(/'/g, "\\'")}', ${d.col_id})">
                <div style="font-weight:500;color:#111827">${d.nombre_completo}</div>
                <div style="font-size:11px;color:#9ca3af;margin-top:2px">${d.periodos_como_decano} periodo(s)</div>
            </div>
        `).join('');
        dd.style.display = 'block';
        document.addEventListener('click', e => {
            if (!dd.contains(e.target)) dd.style.display = 'none';
        }, {once: true});
    };

    window.agregarDecanoDesdeHtml = function (nombre, colId) {
        if (typeof agregarDecano === 'function') agregarDecano();
        const lista = document.getElementById('galeria-decanos-lista');
        const cards = lista?.querySelectorAll('.decano-card, .miembro-card');
        const card = cards?.[cards.length - 1];
        if (card) {
            const inp = card.querySelector('.gd-nombre') || card.querySelectorAll('input[type="text"]')[0];
            if (inp) inp.value = nombre;
            card.dataset.colId = colId;
        }
        const dd = document.getElementById('dd-decanos-html');
        const inpBuscar = document.getElementById('inp-buscar-decano-html');
        if (dd) dd.style.display = 'none';
        if (inpBuscar) inpBuscar.value = '';
        if (typeof mostrarToast === 'function') mostrarToast(`${nombre} agregado ✓`, 'success');
    };
    document.addEventListener('click', function (e) {
        if (_fpcJustOpened) return; // acababa de abrirse, ignorar este click
        if (!e.target.closest('.fpc-dropdown') && !e.target.closest('.fpc-menu-btn')) {
            document.querySelectorAll('.fpc-dropdown').forEach(d => d.style.display = 'none');
        }
    });
});

function seleccionarColegiado(nombre, colId) {
    const inp = document.getElementById('inp-reconocimiento-nombre');
    const hid = document.getElementById('inp-reconocimiento-col-id');
    const dd = document.getElementById('dd-reconocimiento');
    if (inp) inp.value = nombre;
    if (hid) hid.value = colId;
    if (dd) dd.style.display = 'none';
}

// 9. FIX en previewFoto para junta directiva y decanos
const _previewFotoOrig = window.previewFoto;
window.previewFoto = function (input, wrapId) {
    const file = input.files?.[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = e => {
        const wrap = document.getElementById(wrapId);
        if (wrap) wrap.innerHTML = `<img src="${e.target.result}" style="width:110px;height:130px;object-fit:cover;border-radius:10px;">`;
    };
    reader.readAsDataURL(file);

    // Marcar el card como "upload en curso" para que guardar pueda esperar si es necesario
    const cardRef = input.closest('.junta-miembro-card, .miembro-card, .decano-card');
    if (cardRef) cardRef.dataset.fotoUploading = '1';

    // Subir foto y guardar ruta en el card
    (async () => {
        try {
            const fd = new FormData();
            fd.append('archivo', file);
            const res = await fetch(`${MED_API}?action=subir`, {method: 'POST', body: fd});
            const json = await res.json();
            if (json.ok) {
                window._fotosEspeciales = window._fotosEspeciales || {};
                window._fotosEspeciales[input.id] = json.ruta;
                // Guardar med_id
                if (!window._fotosEspecialesMedIds) window._fotosEspecialesMedIds = {};
                window._fotosEspecialesMedIds[input.id] = json.id;
                const card = input.closest('.junta-miembro-card, .miembro-card, .decano-card');
                if (card) {
                    card.dataset.fotoRuta = json.ruta;       // actualizar ruta real en el card
                    delete card.dataset.fotoUploading;        // upload completado
                }
            } else {
                if (cardRef) delete cardRef.dataset.fotoUploading; // limpiar flag aunque falle
                console.error('Error al subir foto:', json.msg);
            }
        } catch (e) {
            if (cardRef) delete cardRef.dataset.fotoUploading;
            console.error('Error subiendo foto:', e);
        }
    })();
};


async function cancelarPublicacion() {
    const confirmar = await cplConfirmar({
        titulo: 'Cancelar edición',
        mensaje: '¿Deseas cancelar?',
        ayuda: 'Los cambios no guardados se perderán.',
        textoAceptar: 'Aceptar',
        icono: 'fa-triangle-exclamation',
    });

    if (!confirmar) return;

    if (typeof window.__adminMarkInternalNavigation === 'function') {
        window.__adminMarkInternalNavigation();
    }
    window.location.href = `${window.basePath}/publicaciones`;
}

async function previewFotoMision(input, wrapId) {
    const file = input.files?.[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = e => {
        const wrap = document.getElementById(wrapId);
        if (wrap) wrap.innerHTML = `<img src="${e.target.result}" 
            style="width:100%;max-height:320px;object-fit:cover;border-radius:12px;">`;
    };
    reader.readAsDataURL(file);

    try {
        const fd = new FormData();
        fd.append('archivo', file);
        const res = await fetch(`${MED_API}?action=subir`, {method: 'POST', body: fd});
        const json = await res.json();
        if (json.ok) {
            window._misionMedId = json.id;
            window._fotosEspeciales = window._fotosEspeciales || {};
            window._fotosEspeciales['foto-mision'] = json.ruta;
            console.log('Misión foto subida, med_id:', json.id);
        }
    } catch (e) {
        console.error('Error subiendo foto misión:', e);
    }
}

async function previewFotoVision(input, wrapId) {
    const file = input.files?.[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = e => {
        const wrap = document.getElementById(wrapId);
        if (wrap) wrap.innerHTML = `<img src="${e.target.result}" 
            style="width:100%;max-height:320px;object-fit:cover;border-radius:12px;">`;
    };
    reader.readAsDataURL(file);

    try {
        const fd = new FormData();
        fd.append('archivo', file);
        const res = await fetch(`${MED_API}?action=subir`, {method: 'POST', body: fd});
        const json = await res.json();
        if (json.ok) {
            window._visionMedId = json.id;
            window._fotosEspeciales = window._fotosEspeciales || {};
            window._fotosEspeciales['foto-vision'] = json.ruta;
            console.log('Visión foto subida, med_id:', json.id);
        }
    } catch (e) {
        console.error('Error subiendo foto visión:', e);
    }
}
