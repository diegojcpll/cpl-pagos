(function () {
'use strict';
// ─── LÓGICA DE NOTIFICACIONES TOAST (UI) ─────────────────────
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

  toast.innerHTML = `<div style="flex-shrink:0;">${iconHtml}</div><div class="toast-content"><span class="toast-title">${title}</span><span class="toast-message">${message}</span></div>`;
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

const API = `${window.basePath}/api/portalweb/configuracion/banners_accesos_rapidos`;

const ICONOS = [
  { nombre: "Documento", clase: "fa-solid fa-file" },
  { nombre: "Usuario", clase: "fa-solid fa-user" },
  { nombre: "Edificio", clase: "fa-solid fa-building" },
  { nombre: "Calendario", clase: "fa-solid fa-calendar" },
  { nombre: "Teléfono", clase: "fa-solid fa-phone" },
  { nombre: "Maletín", clase: "fa-solid fa-briefcase" },
  { nombre: "Imagen", clase: "fa-solid fa-image" },
  { nombre: "Enlace", clase: "fa-solid fa-link" },
  { nombre: "Periódico", clase: "fa-solid fa-newspaper" },
  { nombre: "Correo", clase: "fa-solid fa-envelope" },
  { nombre: "Información", clase: "fa-solid fa-circle-info" },
  { nombre: "Computadora", clase: "fa-solid fa-computer" },
  { nombre: "Ajuste", clase: "fa-solid fa-gear" },
  { nombre: "Persona colegiada", clase: "fa-solid fa-solid fa-graduation-cap" },
];

const accesosPermisos = window.accesosPermisos || {
  canCreate: false,
  canEdit: false,
  canDelete: false,
};

let banners = [];
let accesos = [];
let editandoBannerId = null;
let editandoAccesoId = null;
let rutaImagenActual = null;

function iniciarBannersAccesosRapidos() {
  renderIconPicker();
  cargarBanners();
  cargarAccesos();
  bindFiltros();
  bindForms();
  bindImagePreview();
  inicializarSelectsAnimados();
  bindUIEstatica();
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", iniciarBannersAccesosRapidos);
} else {
  iniciarBannersAccesosRapidos();
}

// ─── UI ESTÁTICA (antes onclick inline en la vista) ──────────
function bindUIEstatica() {
  document.getElementById("tab-banners")?.addEventListener("click", () => switchTab("banners"));
  document.getElementById("tab-accesos")?.addEventListener("click", () => switchTab("accesos"));
  document.getElementById("btn-crear-banner-interno")?.addEventListener("click", () => openBannerModal());
  document.getElementById("btn-crear-acceso-interno")?.addEventListener("click", () => openAccessModal());

  document.getElementById("btnCerrarModalBanner")?.addEventListener("click", () => closeBannerModal());
  document.getElementById("btnCancelarModalBanner")?.addEventListener("click", () => closeBannerModal());
  document.getElementById("modal-banner-content")?.addEventListener("click", (e) => e.stopPropagation());

  document.getElementById("btnCerrarModalAcceso")?.addEventListener("click", () => closeAccessModal());
  document.getElementById("btnCancelarAcceso")?.addEventListener("click", () => closeAccessModal());
  document.getElementById("modal-acceso-content")?.addEventListener("click", (e) => e.stopPropagation());
}

// ─── TABS ────────────────────────────────────────────────────
window.switchTab = function (tabName) {
  const isBanners = tabName === "banners";

  const tabBanners = document.getElementById("tab-banners");
  const tabAccesos = document.getElementById("tab-accesos");

  if (tabBanners && tabAccesos) {
    tabBanners.className = isBanners
      ? "pb-3 text-[14px] font-medium border-b-[3px] border-[#C90000] text-[#C90000] transition-colors"
      : "pb-3 text-[14px] font-medium border-b-[3px] border-transparent text-gray-500 hover:text-gray-800 transition-colors";

    tabAccesos.className = !isBanners
      ? "pb-3 text-[14px] font-medium border-b-[3px] border-[#C90000] text-[#C90000] transition-colors"
      : "pb-3 text-[14px] font-medium border-b-[3px] border-transparent text-gray-500 hover:text-gray-800 transition-colors";
  }

  // Contenidos
  const contentBanners = document.getElementById("content-banners");
  const contentAccesos = document.getElementById("content-accesos");
  if (contentBanners) {
    contentBanners.classList.toggle("hidden", !isBanners);
    contentBanners.classList.toggle("block", isBanners);
  }
  if (contentAccesos) {
    contentAccesos.classList.toggle("hidden", isBanners);
    contentAccesos.classList.toggle("block", !isBanners);
  }

  // Botones de acción principales
  const btnBanner = document.getElementById("btn-nuevo-banner");
  const btnAcceso = document.getElementById("btn-nuevo-acceso");
  if (btnBanner) btnBanner.classList.toggle("hidden", !isBanners);
  if (btnAcceso) btnAcceso.classList.toggle("hidden", isBanners);
};

// ─── ICON PICKER ─────────────────────────────────────────────
function renderIconPicker(seleccionado = null) {
  const picker = document.getElementById("icon-picker");
  if (!picker) return;
  picker.innerHTML = ICONOS.map(
    (ic) => `
        <button type="button"
            onclick="seleccionarIcono('${ic.clase}', this)"
            title="${ic.nombre}"
            data-clase="${ic.clase}"
            class="icon-opt flex flex-col items-center gap-1 p-2 rounded-lg border border-gray-200 hover:border-[#C90000] hover:bg-red-50 transition-colors ${seleccionado === ic.clase ? "border-[#C90000] bg-red-50" : ""}">
            <i class="${ic.clase} text-[18px] text-gray-700"></i>
            <span class="text-[10px] text-gray-500 leading-tight text-center">${ic.nombre}</span>
        </button>
    `,
  ).join("");
}

window.seleccionarIcono = function (clase, btn) {
  document.querySelectorAll("#icon-picker .icon-opt").forEach((b) => {
    b.classList.remove("border-[#C90000]", "bg-red-50");
    b.classList.add("border-gray-200");
  });
  btn.classList.add("border-[#C90000]", "bg-red-50");
  btn.classList.remove("border-gray-200");
  document.getElementById("access-icon").value = clase;
  document.getElementById("icon-error").classList.add("hidden");
};

// ─── PREVIEW IMAGEN Y DROPZONE ──────────────────────────────────────────
function bindImagePreview() {
  const input = document.getElementById("banner-image");
  const dropzone = document.getElementById("banner-dropzone");

  if (!input || !dropzone) return;

  const defaultUI = document.getElementById("dropzone-default");
  const uploadingUI = document.getElementById("dropzone-uploading");
  const errorUI = document.getElementById("dropzone-error");
  const errorMsgText = document.getElementById("error-message-text");
  const fileNameTxt = document.getElementById("upload-filename");
  const fileSizeTxt = document.getElementById("upload-filesize");

  let errorTimeout;

  ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
    dropzone.addEventListener(eventName, preventDefaults, false);
  });

  function preventDefaults(e) {
    e.preventDefault();
    e.stopPropagation();
  }

  ['dragenter', 'dragover'].forEach(eventName => {
    dropzone.addEventListener(eventName, () => dropzone.classList.add('dropzone-active'), false);
  });

  ['dragleave', 'drop'].forEach(eventName => {
    dropzone.addEventListener(eventName, () => dropzone.classList.remove('dropzone-active'), false);
  });

  dropzone.addEventListener('drop', (e) => {
    const dt = e.dataTransfer;
    if (dt.files && dt.files.length > 0) {
      input.files = dt.files;
      handleFiles(dt.files[0]);
    }
  }, false);

  input.addEventListener("change", () => {
    if (input.files.length > 0) handleFiles(input.files[0]);
  });

  function formatBytes(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
  }

  function resetDropzoneUI() {
    dropzone.className = "mt-1 relative flex flex-col items-center justify-center px-6 py-8 border-2 border-[#C90000] border-dashed rounded-[12px] bg-white hover:bg-[#FEF2F2] transition-colors cursor-pointer group";
    defaultUI.classList.remove('hidden');
    uploadingUI.classList.add('hidden');
    errorUI.classList.add('hidden');
  }

  function showErrorState(msg) {
    clearTimeout(errorTimeout);
    input.value = "";
    dropzone.className = "mt-1 relative flex flex-col items-center justify-center px-6 py-8 border-2 border-dashed rounded-[12px] transition-colors cursor-pointer dropzone-error-state";
    defaultUI.classList.add('hidden');
    uploadingUI.classList.add('hidden');
    errorUI.classList.remove('hidden');
    errorMsgText.textContent = msg;

    errorTimeout = setTimeout(() => {
      resetDropzoneUI();
    }, 3500);
  }

  function handleFiles(file) {
    clearTimeout(errorTimeout);
    const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
    if (!validTypes.includes(file.type)) {
      return showErrorState("El formato debe ser JPG, PNG o WEBP");
    }

    const maxSize = 5 * 1024 * 1024;
    if (file.size > maxSize) {
      return showErrorState(`El archivo pesa ${formatBytes(file.size)}, el máximo es 5 MB`);
    }

    resetDropzoneUI();
    dropzone.classList.add('dropzone-active');
    defaultUI.classList.add('hidden');
    uploadingUI.classList.remove('hidden');

    fileNameTxt.textContent = file.name;
    fileSizeTxt.textContent = formatBytes(file.size);

    setTimeout(() => {
      const reader = new FileReader();
      reader.onload = (e) => {
        mostrarPrevisualizacion(e.target.result);
      };
      reader.readAsDataURL(file);
    }, 800);
  }
}

function mostrarPrevisualizacion(src) {
  const input = document.getElementById("banner-image");
  const dropzone = document.getElementById("banner-dropzone");

  if (dropzone) dropzone.style.display = "none";
  let previewContainer = document.getElementById("preview-container-wrapper");

  if (!previewContainer) {
    previewContainer = document.createElement("div");
    previewContainer.id = "preview-container-wrapper";
    previewContainer.className = "mt-2 relative group cursor-pointer block";
    previewContainer.title = "Clic para cambiar la imagen";
    previewContainer.onclick = () => input.click();

    const img = document.createElement("img");
    img.id = "banner-img-preview";
    img.className = "w-full max-h-48 object-contain bg-gray-50 rounded-lg border border-gray-200 transition-all duration-300";

    const hoverOverlay = document.createElement("div");
    hoverOverlay.className = "absolute inset-0 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity duration-300 bg-black/50 rounded-lg";
    hoverOverlay.innerHTML = '<span class="text-white text-[13px] font-medium"><i class="fa-solid fa-camera mr-2"></i>Cambiar imagen</span>';

    previewContainer.appendChild(img);
    previewContainer.appendChild(hoverOverlay);
    dropzone.parentNode.insertBefore(previewContainer, dropzone.nextSibling);
  }

  document.getElementById("banner-img-preview").src = src;
  previewContainer.style.display = "block";
}

// ─── MODALES BANNERS ─────────────────────────────────────────
window.openBannerModal = function (id = null) {
  editandoBannerId = id;
  rutaImagenActual = null;
  document.getElementById("form-banner").reset();

  const dropzone = document.getElementById("banner-dropzone");
  if (dropzone) {
    dropzone.style.display = "flex";
    dropzone.className = "mt-1 relative flex flex-col items-center justify-center px-6 py-8 border-2 border-[#C90000] border-dashed rounded-[12px] bg-white hover:bg-[#FEF2F2] transition-colors cursor-pointer group";
    document.getElementById("dropzone-default").classList.remove('hidden');
    document.getElementById("dropzone-uploading").classList.add('hidden');
    document.getElementById("dropzone-error").classList.add('hidden');
  }

  const previewWrapper = document.getElementById("preview-container-wrapper");
  if (previewWrapper) previewWrapper.style.display = "none";

  document.getElementById("modal-banner-title").textContent = id ? "Editar banner" : "Agregar nuevo banner";

  if (id) {
    const b = banners.find((x) => x.ban_id == id);
    if (b) {
      document.getElementById("banner-name").value = b.ban_nombre;
      document.getElementById("banner-link").value = b.ban_link || "";
      const bannerType = document.getElementById("banner-type");
      if (bannerType) bannerType.value = b.ban_tipo || "carrusel";

      rutaImagenActual = b.ban_imagen;
      if (b.ban_imagen) {
        mostrarPrevisualizacion(`${window.__MAIN_SITE_URL}/` + b.ban_imagen);
      }
    }
  }

  const m = document.getElementById("modal-banner");
  m.classList.remove("hidden");
  m.classList.add("flex");
};

window.closeBannerModal = function () {
  const m = document.getElementById("modal-banner");
  m.classList.add("hidden");
  m.classList.remove("flex");
  document.getElementById("form-banner").reset();
  editandoBannerId = null;
  rutaImagenActual = null;
};

// ─── MODALES ACCESOS ─────────────────────────────────────────
window.openAccessModal = function (id = null) {
  editandoAccesoId = id;
  document.getElementById("form-acceso").reset();
  document.getElementById("access-icon").value = "";
  renderIconPicker();

  document.getElementById("modal-acceso-title").textContent = id
    ? "Editar acceso rápido"
    : "Agregar acceso rápido";

  if (id) {
    const a = accesos.find((x) => x.ar_id == id);
    if (a) {
      document.getElementById("access-name").value = a.ar_nombre;
      document.getElementById("access-link").value = a.ar_link;
      document.getElementById("access-icon").value = a.ar_icono;
      renderIconPicker(a.ar_icono);
    }
  }

  const m = document.getElementById("modal-acceso");
  m.classList.remove("hidden");
  m.classList.add("flex");
};

window.closeAccessModal = function () {
  const m = document.getElementById("modal-acceso");
  m.classList.add("hidden");
  m.classList.remove("flex");
  editandoAccesoId = null;
};

// ─── FORMS ───────────────────────────────────────────────────
function bindForms() {
  const formBanner = document.getElementById("form-banner");
  if (formBanner) {
    formBanner.addEventListener("submit", async (e) => {
      e.preventDefault();
      const nombre = document.getElementById("banner-name").value.trim();
      const link = document.getElementById("banner-link").value.trim();

      const tipoElement = document.getElementById("banner-type");
      const tipo = tipoElement ? tipoElement.value : "carrusel";

      const fileInput = document.getElementById("banner-image");
      const file = fileInput ? fileInput.files[0] : null;

      if (!nombre) return mostrarError("El nombre es obligatorio");

      let rutaImagen = rutaImagenActual;

      if (file) {
        const fd = new FormData();
        fd.append("imagen", file);
        try {
          const res = await fetch(`${API}?action=subir_imagen`, {
            method: "POST",
            body: fd,
          });

          const textResponse = await res.text();
          let data;
          try {
            data = JSON.parse(textResponse);
          } catch (e) {
            console.error("Respuesta no JSON:", textResponse);
            return mostrarError("Error en servidor al procesar imagen.");
          }

          if (!data.success) return mostrarError(data.message || "Error al subir imagen");
          rutaImagen = data.ruta;
        } catch (error) {
          console.error("Error en subida de imagen:", error);
          return mostrarError("Error de red al subir imagen: " + error.message);
        }
      }

      if (!rutaImagen) return mostrarError("La imagen es obligatoria");

      const action = editandoBannerId ? "editar_banner" : "crear_banner";
      const body = { nombre, imagen: rutaImagen, link, tipo };
      if (editandoBannerId) body.id = editandoBannerId;

      try {
        const res = await fetch(`${API}?action=${action}`, {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify(body),
        });

        const textResponse = await res.text();
        let data;
        try {
          data = JSON.parse(textResponse);
        } catch (e) {
          console.error("Respuesta no JSON:", textResponse);
          return mostrarError("Error en servidor al guardar.");
        }

        if (!data.success) return mostrarError(data.message);

        mostrarExito(data.message);
        closeBannerModal();
        cargarBanners();

      } catch (error) {
        console.error("Error en petición de guardado de banner:", error);
        mostrarError("Error de red al intentar guardar el banner.");
      }
    });
  }

  const formAcceso = document.getElementById("form-acceso");
  if (formAcceso) {
    formAcceso.addEventListener("submit", async (e) => {
      e.preventDefault();
      const nombre = document.getElementById("access-name").value.trim();
      const link = document.getElementById("access-link").value.trim();
      const icono = document.getElementById("access-icon").value;

      if (!nombre) return mostrarError("El nombre del acceso es obligatorio");
      if (!link) return mostrarError("La URL es obligatoria");
      if (!icono) {
        document.getElementById("icon-error").classList.remove("hidden");
        return mostrarError("Debes seleccionar un ícono");
      }

      const action = editandoAccesoId ? "editar_acceso" : "crear_acceso";
      const body = { nombre, link, icono };
      if (editandoAccesoId) body.id = editandoAccesoId;

      try {
        const res = await fetch(`${API}?action=${action}`, {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify(body),
        });

        const textResponse = await res.text();
        let data;
        try {
          data = JSON.parse(textResponse);
        } catch (e) {
          return mostrarError("Error del servidor.");
        }

        if (!data.success) return mostrarError(data.message);

        mostrarExito(data.message);
        closeAccessModal();
        cargarAccesos();
      } catch (error) {
        mostrarError("Error de red al intentar guardar.");
      }
    });
  }
}

// ─── FILTROS ─────────────────────────────────────────────────
function bindFiltros() {
  document.getElementById("filtro-busqueda-banners")?.addEventListener("input", renderBanners);
  document.getElementById("filtro-estado-banners")?.addEventListener("change", renderBanners);
  document.getElementById("filtro-tipo-banners")?.addEventListener("change", renderBanners);
  document.getElementById("filtro-busqueda-accesos")?.addEventListener("input", renderAccesos);
  document.getElementById("filtro-estado-accesos")?.addEventListener("change", renderAccesos);
}

// ─── CARGA Y RENDER BANNERS ──────────────────────────────────
// ─── ORDEN DE LAS TARJETAS (banners y accesos rápidos) ───────
// Regla: el número MÁS ALTO sale primero (aquí y en el portal público). Mientras el usuario
// está en esta pantalla:
//  - al cambiar un número en el combo, o al activar uno, las tarjetas ACTIVAS se reordenan
//    solas, de mayor a menor número;
//  - una tarjeta que se APAGA no salta: se queda donde está ("congelada") hasta que se
//    recargue la página o se vuelva a entrar desde el menú. Así, si el usuario se equivocó,
//    la encuentra donde la dejó y no tiene que ir hasta el final a volver a activarla.
//    Al recargar o volver a entrar, todos los desactivados pasan al final.
function ordenarTarjetas(items, idDe, estaActivo, comparar, ordenPrevio, congelados) {
  const porId = new Map(items.map((it) => [idDe(it), it]));
  let base;

  if (ordenPrevio === null) {
    // Primera carga: el servidor ya manda activos primero y desactivados al final.
    base = [...items];
    congelados.clear();
  } else {
    // Se parte del orden que ya se estaba mostrando; lo recién creado va arriba y,
    // si está inactivo, se queda arriba (congelado) hasta recargar.
    const conocidos = ordenPrevio.filter((id) => porId.has(id)).map((id) => porId.get(id));
    const nuevos = items.filter((it) => !ordenPrevio.includes(idDe(it)));
    nuevos.forEach((it) => { if (!estaActivo(it)) congelados.add(idDe(it)); });
    base = [...nuevos, ...conocidos];
  }

  // Un congelado que se vuelve a activar deja de estar congelado.
  base.forEach((it) => { if (estaActivo(it)) congelados.delete(idDe(it)); });

  const esFijo = (it) => congelados.has(idDe(it)) && !estaActivo(it);
  const movibles = base.filter((it) => !esFijo(it));
  const secuencia = [
    ...movibles.filter(estaActivo).sort(comparar),
    ...movibles.filter((it) => !estaActivo(it)),
  ];

  return base.map((it) => (esFijo(it) ? it : secuencia.shift()));
}

let ordenVistoBanners = null;
const congeladosBanners = new Set();
let ordenVistoAccesos = null;
const congeladosAccesos = new Set();

async function cargarBanners() {
  const res = await fetch(`${API}?action=listar_banners`);
  const data = await res.json();
  if (data.success) {
    // Activos primero: carrusel y luego popup, cada grupo del número más alto al más bajo.
    banners = ordenarTarjetas(
      data.data,
      (b) => b.ban_id,
      (b) => parseInt(b.ban_estado, 10) === 1,
      (a, b) => (a.ban_tipo === b.ban_tipo
        ? (parseInt(b.posicion, 10) || 0) - (parseInt(a.posicion, 10) || 0)
        : (a.ban_tipo < b.ban_tipo ? -1 : 1)),
      ordenVistoBanners,
      congeladosBanners,
    );
    ordenVistoBanners = banners.map((b) => b.ban_id);
    renderBanners();
  }
}

// Combo con el número del banner en el portal público: el MÁS ALTO sale primero. La
// numeración es entre los banners ACTIVOS de su mismo tipo (carrusel o popup). Un banner
// inactivo no se publica, así que no tiene número: el combo queda deshabilitado hasta que
// se active.
function comboOrdenBanner(b) {
  if (!accesosPermisos.canEdit) return '';

  const activo = parseInt(b.ban_estado, 10) === 1;
  const posicion = parseInt(b.posicion, 10) || 0;
  const total = parseInt(b.total_posiciones, 10) || 0;

  // Del más alto al más bajo. El "-" solo aparece en un banner inactivo (sin número).
  let opciones = posicion === 0 ? `<option value="0" selected>-</option>` : "";
  for (let i = total; i >= 1; i--) {
    opciones += `<option value="${i}" ${posicion === i ? 'selected' : ''}>${i}</option>`;
  }

  const titulo = activo
    ? `Orden en el portal (${b.ban_tipo === 'popup' ? 'publicidad emergente' : 'carrusel'}): el número más alto se muestra primero`
    : 'Activa el banner para elegir su orden';

  // Combo estándar del sistema (data-cs-select), en versión compacta (.orden-combo).
  return `
    <div class="orden-combo" title="${titulo}">
      <select data-cs-select ${activo ? '' : 'disabled'}
          onchange="cambiarOrdenBanner(${b.ban_id}, this.value)">
          ${opciones}
      </select>
    </div>
  `;
}

window.cambiarOrdenBanner = async function (id, orden) {
  const ordenNum = parseInt(orden, 10);
  if (!ordenNum || ordenNum < 1) { cargarBanners(); return; }

  try {
    const res = await fetch(`${API}?action=cambiar_orden_banner`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ id, orden: ordenNum }),
    });
    const data = await res.json();
    if (data.success) {
      showCustomToast('success', 'Orden actualizado', `El banner quedó con el número ${ordenNum}.`);
    } else {
      showCustomToast('error', '¡Error!', data.message || 'No se pudo cambiar el orden.');
    }
  } catch (error) {
    showCustomToast('error', '¡Error de red!', 'No hay conexión con el servidor.');
  }
  cargarBanners();
};

function renderBanners() {
  const q = document.getElementById("filtro-busqueda-banners")?.value.toLowerCase() || "";
  const estado = document.getElementById("filtro-estado-banners")?.value ?? "";
  const tipo = document.getElementById("filtro-tipo-banners")?.value ?? ""; // NUEVO: Captura el valor del tipo

  const cont = document.getElementById("banners-grid");
  if (!cont) return;

  const filtrados = banners.filter((b) => {
    const matchQ = b.ban_nombre.toLowerCase().includes(q);
    const matchE = estado === "" || String(b.ban_estado) === estado;
    const matchT = tipo === "" || b.ban_tipo === tipo; // NUEVO: Valida el tipo de banner

    // Retorna true solo si cumple con la búsqueda, el estado y el tipo
    return matchQ && matchE && matchT;
  });

  if (!filtrados.length) {
    cont.innerHTML = `<div class="col-span-3 text-center py-12 text-gray-400 text-[14px]">No hay banners para mostrar</div>`;
    return;
  }

  cont.innerHTML = filtrados
    .map(
      (b) => `
        <div class="banner-card bg-white border border-gray-200 rounded-2xl overflow-hidden shadow-sm">
            <div class="relative h-36 bg-gray-100">
                <img src="${window.__MAIN_SITE_URL}/${b.ban_imagen}" alt="${b.ban_nombre}"
                  class="w-full h-full object-cover"
                  onerror="this.src='https://placehold.co/400x144?text=Sin+imagen'">
                <div class="absolute top-2 right-2 flex flex-col gap-1 items-end">
                    <span class="banner-status-badge font-semibold px-3 ${b.ban_estado == 1 ? "bg-green-100 text-green-700" : "bg-gray-100 text-gray-500"}">
                        ${b.ban_estado == 1 ? "Activo" : "Inactivo"}
                    </span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase shadow-sm ${b.ban_tipo === 'popup' ? 'bg-purple-600 text-white' : 'bg-red-600 text-white'}">
                        ${b.ban_tipo || 'carrusel'}
                    </span>
                </div>
            </div>
            <div class="p-4">
                <h3 class="font-semibold text-gray-900 text-[14px] truncate">${b.ban_nombre}</h3>
                <p class="text-[11px] text-gray-400 mt-0.5 truncate">${b.ban_link || "Sin enlace"}</p>
                <div class="flex flex-wrap items-center justify-between gap-2 mt-3">
                    <div class="flex items-center gap-2">
                    ${accesosPermisos.canEdit ? `<div class="toggle-switch" data-active="${b.ban_estado == 1 ? "true" : "false"}"
                        title="${b.ban_estado == 1 ? "Visible en el portal: clic para ocultar" : "Oculto: clic para mostrar en el portal"}"
                        onclick="toggleBanner(${b.ban_id}, ${b.ban_estado})"></div>` : ''}
                    ${comboOrdenBanner(b)}
                    </div>
                    <div class="flex gap-2">
                        ${accesosPermisos.canEdit ? `<button onclick="openBannerModal(${b.ban_id})"
                            class="px-3 py-1.5 rounded-lg text-[12px] font-medium bg-gray-100 text-gray-600 hover:bg-gray-200 transition-colors">
                            Editar
                        </button>` : ''}
                        ${accesosPermisos.canDelete ? `<button onclick="eliminarBanner(${b.ban_id})"
                            class="px-3 py-1.5 rounded-lg text-[12px] font-medium bg-red-50 text-[#C90000] hover:bg-red-100 transition-colors">
                            Eliminar
                        </button>` : ''}
                    </div>
                </div>
            </div>
        </div>
    `,
    ).join("");

  // Los combos se vuelven a pintar en cada render: se les aplica el estilo estándar.
  window.CustomSelect?.refrescar();
}

window.toggleBanner = async function (id, estadoActual) {
  const nuevoEstado = estadoActual == 1 ? 0 : 1;

  // Al apagarlo la tarjeta NO salta (se queda "congelada" hasta recargar o volver a entrar);
  // al activarlo toma el número más alto y sube sola al principio de su grupo.
  if (nuevoEstado === 0) congeladosBanners.add(id); else congeladosBanners.delete(id);

  const res = await fetch(`${API}?action=cambiar_estado_banner`, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ id, estado: nuevoEstado }),
  });
  const data = await res.json();
  if (data.success) {
    showCustomToast('success', 'Estado actualizado', nuevoEstado === 1
      ? 'El banner ya se muestra en el portal (primero). Cambia su número con el combo si quieres otro lugar.'
      : 'El banner se ocultó del portal.');
  } else {
    showCustomToast('error', '¡Error!', data.message || 'No se pudo cambiar el estado.');
  }
  cargarBanners();
};

window.eliminarBanner = async function (id) {
  showConfirmAction("¿Eliminar este banner? Esta acción no se puede deshacer.", async () => {
    const res = await fetch(`${API}?action=eliminar_banner`, { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ id }), });
    const data = await res.json();
    if (data.success) { mostrarExito(data.message); cargarBanners(); } else { mostrarError(data.message); }
  });
};

// ─── CARGA Y RENDER ACCESOS ──────────────────────────────────
async function cargarAccesos() {
  const res = await fetch(`${API}?action=listar_accesos`);
  const data = await res.json();
  if (data.success) {
    // Mismo criterio que los banners: el lugar más alto (4) sale primero; al apagar un
    // acceso la tarjeta no salta hasta recargar; al cambiar un número se reordena sola.
    accesos = ordenarTarjetas(
      data.data,
      (a) => a.ar_id,
      (a) => parseInt(a.ar_estado, 10) === 1,
      (a, b) => (parseInt(b.hs_orden_ui, 10) || 0) - (parseInt(a.hs_orden_ui, 10) || 0),
      ordenVistoAccesos,
      congeladosAccesos,
    );
    ordenVistoAccesos = accesos.map((a) => a.ar_id);
    renderAccesos();
  }
}

window.cambiarOrdenAcceso = async function (id, orden) {
  const ordenNum = parseInt(orden, 10);

// (Sin actualización optimista: al elegir un lugar los demás se recorren en el servidor y  // la lista se vuelve a cargar y reordenar sola.)

  try {
    const res = await fetch(`${API}?action=cambiar_orden_acceso`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ id: id, orden: ordenNum }),
    });
    const data = await res.json();
    if (data.success) {
      showCustomToast('success', 'Orden actualizado', ordenNum === 0 ? 'El acceso ya no ocupa un lugar en el portal.' : `El acceso quedó con el lugar ${ordenNum}.`);
      cargarAccesos();
    } else {
      showCustomToast('error', '¡Error!', data.message);
      cargarAccesos();
    }
  } catch (error) {
    showCustomToast('error', '¡Error!', 'Error de red.');
    cargarAccesos();
  }
};

function renderAccesos() {
  const q = document.getElementById("filtro-busqueda-accesos")?.value.toLowerCase() || "";
  const estado = document.getElementById("filtro-estado-accesos")?.value ?? "";
  const cont = document.getElementById("accessGrid");
  if (!cont) return;

  const filtrados = accesos.filter((a) => {
    const matchQ = a.ar_nombre.toLowerCase().includes(q);
    const matchE = estado === "" || String(a.ar_estado) === estado;
    return matchQ && matchE;
  });

  if (!filtrados.length) {
    cont.innerHTML = `<div class="col-span-3 text-center py-12 text-gray-400 text-[14px]">No hay accesos para mostrar</div>`;
    return;
  }

  cont.innerHTML = filtrados
    .map((a) => {
      const ordenActual = parseInt(a.hs_orden_ui, 10) || 0;
      const ocupados = parseInt(a.total_lugares, 10) || 0;
      const estaActivo = parseInt(a.ar_estado, 10) === 1; // Evaluamos si está activo

      // Hay 4 lugares como máximo. Un acceso con lugar puede tomar cualquiera de los lugares
      // ocupados (los demás se recorren solos); uno activo sin lugar puede entrar al siguiente
      // libre si todavía no están los 4. Se lista del más alto al más bajo (el más alto sale
      // primero en el portal). El "-" quita el lugar sin desactivar el acceso.
      const maximo = ordenActual > 0 ? ocupados : Math.min(ocupados + 1, 4);
      let optionsHtml = '';
      for (let i = maximo; i >= 1; i--) {
        optionsHtml += `<option value="${i}" ${ordenActual === i ? 'selected' : ''}>${i}</option>`;
      }
      optionsHtml += `<option value="0" ${ordenActual === 0 ? 'selected' : ''}>-</option>`;

      // Si no está activo, desactivamos el select y cambiamos el mensaje al pasar el mouse
      const estadoSelect = estaActivo ? "" : "disabled";
      const tituloSelect = estaActivo ? "Orden en la página de inicio: el número más alto se muestra primero (máximo 4)" : "Debes activar el acceso para elegir un orden";
      const tituloSelect = estaActivo ? "Orden en la página de inicio (1-4)" : "Debes activar el acceso para elegir un orden";

      const comboOrden = accesosPermisos.canEdit ? `
        <div class="orden-combo" title="${tituloSelect}">
          <select data-cs-select ${estadoSelect}
              onchange="cambiarOrdenAcceso(${a.ar_id}, this.value)">
              ${optionsHtml}
          </select>
        </div>
      ` : '';

      return `
        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 flex items-center gap-4 access-card">
            <div class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white text-[#C90000] text-xl flex-shrink-0">
                <i class="${a.ar_icono}"></i>
            </div>
            <div class="flex-1 min-w-0">
                <h3 class="font-semibold text-gray-900 text-[14px] truncate">${a.ar_nombre}</h3>
                <p class="text-[11px] text-gray-500 mt-1 truncate">${a.ar_link}</p>
            </div>
            <div class="flex flex-col items-center gap-2 flex-shrink-0">
                ${accesosPermisos.canEdit ? `<div class="toggle-switch" data-active="${a.ar_estado == 1 ? "true" : "false"}"
                    onclick="toggleAcceso(${a.ar_id}, ${a.ar_estado})"></div>` : ''}
                    
                <div class="flex gap-1 items-center">
                    ${comboOrden}
                    
                    ${accesosPermisos.canEdit ? `<button onclick="openAccessModal(${a.ar_id})"
                        class="p-1.5 h-[28px] w-[28px] flex items-center justify-center rounded-lg bg-red-50 text-[#C90000] hover:bg-red-100 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536M9 13l6.586-6.586a2 2 0 012.828 2.828L11.828 15.828A2 2 0 019 16.414V18h1.586a2 2 0 001.414-.586L9 13z"/>
                        </svg>
                    </button>` : ''}
                    ${accesosPermisos.canDelete ? `<button onclick="eliminarAcceso(${a.ar_id})"
                        class="p-1.5 h-[28px] w-[28px] flex items-center justify-center rounded-lg bg-gray-100 text-gray-600 hover:bg-gray-200 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </button>` : ''}
                </div>
            </div>
        </div>
    `;
    }).join("");

  // Los combos se vuelven a pintar en cada render: se les aplica el estilo estándar.
  window.CustomSelect?.refrescar();
}

window.toggleAcceso = async function (id, estadoActual) {
  // Si estaba en 1 (activo) pasa a 0 (inactivo) y viceversa
  const nuevoEstado = parseInt(estadoActual, 10) === 1 ? 0 : 1;

  // Al apagarlo la tarjeta NO salta (queda "congelada" hasta recargar o volver a entrar);
  // al activarlo toma su lugar y se reordena sola.
  if (nuevoEstado === 0) congeladosAccesos.add(id); else congeladosAccesos.delete(id);

  //Actualizamos visualmente al instante
  const acceso = accesos.find(a => a.ar_id == id);
  if (acceso) {
    acceso.ar_estado = nuevoEstado;
    // Si lo estamos desactivando, también le quitamos el número visualmente
    if (nuevoEstado === 0) {
      acceso.hs_orden_ui = 0;
    }
  }
  renderAccesos();

  try {
    // 1. Cambiamos el estado en la base de datos
    const res = await fetch(`${API}?action=cambiar_estado_acceso`, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ id: id, estado: nuevoEstado }),
    });
    const data = await res.json();

    if (data.success) {
      // 2. Si se apagó, automáticamente liberamos su lugar enviando un 0 al servidor
      if (nuevoEstado === 0) {
        await fetch(`${API}?action=cambiar_orden_acceso`, {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ id: id, orden: 0 })
        });
      }

      // Al activar, el servidor le asigna solo el primer lugar libre (1 a 4) del portal.
      await cargarAccesos(); // Refrescamos todo desde la BD
      const activado = accesos.find(a => a.ar_id == id);
      if (nuevoEstado === 1 && !(parseInt(activado?.hs_orden_ui, 10) >= 1)) {
        showCustomToast('warning', 'Acceso activo, sin lugar', 'Ya hay 4 accesos publicados. Quita uno o cámbiale el orden para que este se muestre.');
      } else {
        showCustomToast('success', 'Estado actualizado', nuevoEstado === 1 ? 'El acceso ya se muestra en el portal.' : 'El acceso se ha ocultado.');
      }
    } else {
      showCustomToast('error', '¡Error!', data.message || 'No se pudo cambiar el estado.');
      cargarAccesos(); // Revertimos visualmente en caso de error
    }
  } catch (error) {
    showCustomToast('error', '¡Error de red!', 'No hay conexión con el servidor.');
    cargarAccesos();
  }
};

window.eliminarAcceso = async function (id) {
  showConfirmAction("¿Eliminar este acceso rápido? Esta acción no se puede deshacer.", async () => {
    const res = await fetch(`${API}?action=eliminar_acceso`, { method: "POST", headers: { "Content-Type": "application/json" }, body: JSON.stringify({ id }), });
    const data = await res.json();
    if (data.success) { mostrarExito(data.message); cargarAccesos(); } else { mostrarError(data.message); }
  });
};

function mostrarError(msg) {
  showCustomToast('error', '¡Error!', msg);
}
function mostrarExito(msg) {
  showCustomToast('success', '¡Éxito!', msg || 'Guardado exitosamente.');
}

function inicializarSelectsAnimados() {
  const selects = document.querySelectorAll('.select-animado');

  selects.forEach(select => {
    // Interceptamos el clic antes de que actúe el navegador
    select.addEventListener('mousedown', function (e) {
      // Si el select YA tenía el foco (ya estaba abierto), lo cerramos forzosamente
      if (document.activeElement === this) {
        e.preventDefault();
        this.blur();
      }
    });

    // Al abrirse (ganar el foco) -> Flecha arriba y roja
    select.addEventListener('focus', function () {
      const icon = this.nextElementSibling;
      icon.classList.add('-rotate-180', 'text-[#C90000]');
      icon.classList.remove('text-gray-400');
    });

    // Al cerrarse (perder el foco) -> Flecha abajo y gris
    select.addEventListener('blur', function () {
      const icon = this.nextElementSibling;
      icon.classList.remove('-rotate-180', 'text-[#C90000]');
      icon.classList.add('text-gray-400');
    });

    // Al cambiar de opción -> Forzamos el cierre visual
    select.addEventListener('change', function () {
      this.blur();
    });
  });
}
})();