(function () {
function iniciarAgenda() {
    const $ = (id) => document.getElementById(id);

    const MONTHS_ES = [
        'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
        'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
    ];

    const pad = (value) => String(value).padStart(2, '0');

    const formatIsoDate = (date) => {
        return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
    };

    const parseIsoDate = (isoDate) => {
        const [year, month, day] = String(isoDate || '').split('-').map(Number);
        return new Date(year, month - 1, day);
    };

    const escapeHtml = (text) => {
        const div = document.createElement('div');
        div.textContent = text ?? '';
        return div.innerHTML;
    };

    const normalizeText = (text) => {
        return String(text || '').trim().toLowerCase();
    };

    const getTodayIso = () => {
        if (window.agendaHoy && /^\d{4}-\d{2}-\d{2}$/.test(window.agendaHoy)) {
            return window.agendaHoy;
        }

        return formatIsoDate(new Date());
    };

    const todayIso = getTodayIso();
    const today = parseIsoDate(todayIso);
    const agendaPermisos = window.agendaPermisos || {
        canCreate: true,
        canEdit: true,
        canDelete: true
    };

    const canCreate = Boolean(agendaPermisos.canCreate);
    const canEdit = Boolean(agendaPermisos.canEdit);
    const canDelete = Boolean(agendaPermisos.canDelete);

    const state = {
        events: Array.isArray(window.agendaEventos) ? [...window.agendaEventos] : [],
        tipos: Array.isArray(window.agendaTipos) ? [...window.agendaTipos] : [],
        selectedDate: todayIso,
        currentView: 'calendario',
        currentPage: 1,
        itemsPerPage: 5,
        currentMonth: today.getMonth(),
        currentYear: today.getFullYear(),
        filters: {
            search: '',
            type: '',
            status: ''
        }
    };

    let agendaAdjuntos = [];
    let editAgendaAdjuntos = [];
    let editAdjuntosEliminar = [];

    const els = {
        calendarPanel: $('agendaCalendarPanel'),
        listPanel: $('agendaListPanel'),
        calendarGrid: $('agendaCalendarGrid'),
        calendarMonthTitle: $('calendarMonthTitle'),
        listTable: $('agendaListTable'),
        pagination: $('agendaPagination'),
        paginationPages: $('agendaPaginationPages'),
        paginationPrev: $('agendaPrevPage'),
        paginationNext: $('agendaNextPage'),

        searchInput: $('agendaSearchInput'),
        typeFilter: $('agendaTypeFilter'),
        typeFilterLabel: $('agendaTypeFilterLabel'),
        typeFilterTrigger: $('agendaTypeFilterTrigger'),
        typeSelect: $('agendaTypeSelect'),
        typeOptions: document.querySelectorAll('.custom-select__option'),

        applyFiltersBtn: $('applyFiltersBtn'),
        clearBtn: $('clearSelectedDate'),
        clearFiltersBtn: $('agendaClearFiltersBtn'),

        prevBtn: $('calNavPrev'),
        nextBtn: $('calNavNext'),
        todayBtn: $('calNavToday'),

        switchButtons: document.querySelectorAll('.view-switch__item'),
        statCards: document.querySelectorAll('.agenda-stat-card'),
        openNuevoModal: $('openNuevoModal'),

        modalFecha: $('modalFecha'),
        modalFechaTitle: $('modalFechaTitle'),
        modalFechaCount: $('modalFechaCount'),
        modalFechaList: $('modalFechaList'),

        vistaListaAgenda: $('vistaListaAgenda'),
        modalNuevo: $('modalNuevo'),
        modalEditar: $('modalEditar'),
        modalEliminar: $('modalEliminar'),

        editId: $('editId'),
        deleteId: $('deleteId'),
        deleteText: $('deleteText'),

        btnGuardarNuevo: $('btnGuardarNuevo'),
        btnGuardarEditar: $('btnGuardarEditar'),
        btnConfirmDelete: $('btnConfirmDelete'),

        nuevoCategoriaAgenda: $('nuevoCategoriaAgenda'),
        nuevoTipo: $('nuevoTipo'),
        nuevoTitulo: $('nuevoTitulo'),
        nuevoDescripcion: $('nuevoDescripcion'),
        nuevoFechaInicio: $('nuevoFechaInicio'),
        nuevoFechaFin: $('nuevoFechaFin'),
        nuevoHoraInicio: $('nuevoHoraInicio'),
        nuevoHoraFin: $('nuevoHoraFin'),
        nuevoCostoColegiado: $('nuevoCostoColegiado'),
        nuevoCostoExterno: $('nuevoCostoExterno'),
        nuevoHoras: $('nuevoHoras'),
        nuevoCreditos: $('nuevoCreditos'),
        nuevoImagen: $('nuevoImagen'),
        nuevoImagenSeleccionada: $('nuevoImagenSeleccionada'),
        nuevoArchivosAdjuntos: $('nuevoArchivosAdjuntos'),
        btnAbrirModalAdjuntosAgenda: $('btnAbrirModalAdjuntosAgenda'),
        agendaAdjuntosPreview: $('agendaAdjuntosPreview'),
        nuevoArchivo: $('nuevoArchivo'),
        nuevoEnlace: $('nuevoEnlace'),
        nuevoEstado: $('nuevoEstado'),
        nuevoImagenPreview: $('nuevoImagenPreview'),
        nuevoAmbiente: $('nuevoAmbiente'),
        agendaAmbientePreview: $('agendaAmbientePreview'),
        btnVerMapaAmbiente: $('btnVerMapaAmbiente'),

        editTipo: $('editTipo'),
        editTitulo: $('editTitulo'),
        editDescripcion: $('editDescripcion'),
        editFecha: $('editFecha'),
        editFechaFin: $('editFechaFin'),
        editHoraInicio: $('editHoraInicio'),
        editHoraFin: $('editHoraFin'),
        editCostoColegiado: $('editCostoColegiado'),
        editCostoExterno: $('editCostoExterno'),
        editHoras: $('editHoras'),
        editCreditos: $('editCreditos'),
        editImagen: $('editImagen'),
        editArchivo: $('editArchivo'),
        editArchivoActual: $('editArchivoActual'),
        editArchivoActualTexto: $('editArchivoActualTexto'),
        editEnlace: $('editEnlace'),
        editEstado: $('editEstado'),
        editAmbiente: $('editAmbiente'),
        editAmbientePreview: $('editAmbientePreview'),
        btnVerMapaEditAmbiente: $('btnVerMapaEditAmbiente'),
        btnAbrirModalAdjuntosEditarAgenda: $('btnAbrirModalAdjuntosEditarAgenda'),
        editAgendaAdjuntosPreview: $('editAgendaAdjuntosPreview'),
        editArchivosAdjuntos: $('editArchivosAdjuntos'),
        editImagenPreview: $('editImagenPreview')
    };

    const agendaUpload = {
        modal: $('modalImagenAgenda'),
        closeBtn: $('btnCerrarModalImagenAgenda'),
        cancelBtn: $('btnCancelarImagenAgenda'),
        addBtn: $('btnAgregarImagenAgenda'),
        tabs: document.querySelectorAll('.agenda-upload-tab'),
        tabComputadora: $('agendaTabComputadora'),
        tabMultimedia: $('agendaTabMultimedia'),
        dropArea: $('agendaDropArea'),
        dropDefault: $('agendaDropDefault'),
        dropSuccess: $('agendaDropSuccess'),
        dropError: $('agendaDropError'),
        dropFilename: $('agendaDropFilename'),
        dropErrorText: $('agendaDropErrorText'),
        mediaSearch: $('agendaMediaSearch'),
        mediaGrid: $('agendaMediaGrid'),
        mediaCount: $('agendaMediaCount'),
        selectedMediaUrl: '',
        selectedMediaName: '',
        selectedMediaItems: [],
        mode: 'imagen'
    };

    function showToast(message = 'Operación realizada correctamente.', type = 'success') {
        let toast = $('agendaToast');

        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'agendaToast';
            toast.className = 'agenda-toast';
            document.body.appendChild(toast);
        }

        const config = {
            success: {
                title: '¡Éxito!',
                icon: 'fa-solid fa-circle-check',
                className: 'agenda-toast--success',
                buttonText: 'Aceptar',
                buttonIcon: 'fa-solid fa-check'
            },
            error: {
                title: '¡Cuidado!',
                icon: 'fa-solid fa-triangle-exclamation',
                className: 'agenda-toast--error',
                buttonText: 'Aceptar',
                buttonIcon: 'fa-solid fa-xmark'
            },
            warning: {
                title: '¡Cuidado!',
                icon: 'fa-solid fa-triangle-exclamation',
                className: 'agenda-toast--warning',
                buttonText: 'Aceptar',
                buttonIcon: 'fa-solid fa-check'
            }
        };

        const current = config[type] || config.success;

        toast.className = `agenda-toast ${current.className}`;
        toast.innerHTML = `
            <div class="agenda-toast__icon">
                <i class="${current.icon}"></i>
            </div>

            <div class="agenda-toast__content">
                <p class="agenda-toast__title">${current.title}</p>
                <p class="agenda-toast__message">${escapeHtml(message)}</p>

                <button type="button" class="agenda-toast__button">
                    <i class="${current.buttonIcon}"></i>
                    ${current.buttonText}
                </button>
            </div>
        `;

        const button = toast.querySelector('.agenda-toast__button');

        if (button) {
            button.addEventListener('click', hideToast);
        }

        requestAnimationFrame(() => {
            toast.classList.add('is-visible');
        });

        clearTimeout(toast.timer);

        toast.timer = setTimeout(() => {
            hideToast();
        }, 2600);
    }

    function hideToast() {
        const toast = $('agendaToast');

        if (!toast) return;

        toast.classList.remove('is-visible');
    }

    function openModal(modal) {
        if (!modal) return;

        resetModalValidation(modal);

        modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    }

    function closeModal(modal) {
        if (!modal) return;

        modal.classList.remove('is-open');
        resetModalValidation(modal);

        const anyOpen = document.querySelector('.modal-backdrop.is-open');
        const uploadOpen = document.querySelector('.agenda-upload-overlay.is-open');

        document.body.style.overflow = anyOpen || uploadOpen ? 'hidden' : '';
    }

    /* #modalNuevo/#modalEditar ya no son ".modal-backdrop" (overlay) --
       son vistas normales dentro de <main>, alternadas con
       #vistaListaAgenda vía el atributo hidden (mismo mecanismo de
       vistas usado en datos_generales.js). openModal/closeModal siguen
       igual para modalFecha/modalEliminar/el modal de adjuntos, que sí
       siguen siendo overlays de verdad. */
    function mostrarVistaFormulario(vista) {
        if (!vista || !els.vistaListaAgenda) return;

        resetModalValidation(vista);
        els.vistaListaAgenda.hidden = true;
        vista.hidden = false;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function cerrarVistaFormulario(vista) {
        if (!vista || !els.vistaListaAgenda) return;

        vista.hidden = true;
        els.vistaListaAgenda.hidden = false;
        resetModalValidation(vista);
    }

    function setButtonLoading(button, loading, defaultHtml, loadingText = 'Guardando...') {
        if (!button) return;

        button.disabled = loading;
        button.innerHTML = loading
            ? `<i class="fa-solid fa-spinner fa-spin"></i><span>${loadingText}</span>`
            : defaultHtml;
    }

    async function postAgenda(url, formData) {
        if (!url) {
            throw new Error('No se encontró la ruta del servidor.');
        }

        const response = await fetch(url, {
            method: 'POST',
            body: formData
        });

        const rawText = await response.text();
        let data;

        try {
            data = JSON.parse(rawText);
        } catch (error) {
            console.error('Respuesta no JSON:', rawText);
            throw new Error('El servidor no devolvió JSON válido.');
        }

        if (!response.ok || !data.success) {
            throw new Error(data.message || 'Ocurrió un error en la solicitud.');
        }

        return data;
    }

    function isPastDate(isoDate) {
        return isoDate < todayIso;
    }

    function getImagenPrincipalDesdeAdjuntos(adjuntos = []) {
        if (!Array.isArray(adjuntos)) return '';

        const imagen = adjuntos.find((adjunto) => {
            const tipo = String(adjunto.tipo || adjunto.cea_tipo || adjunto.type || '').toLowerCase();
            const mime = String(adjunto.mime || adjunto.cea_mime || '').toLowerCase();

            return tipo === 'img' || mime.startsWith('image/');
        });

        return imagen?.ruta || imagen?.cea_ruta || imagen?.url || '';
    }

    window.obtenerValorAgenda = function (selector) {
        const campo = document.querySelector(selector);
        return campo ? campo.value.trim() : "";
    };

    window.mostrarErrorAgenda = function (selector, mensaje) {
        const error = document.querySelector(selector);
        if (error) {
            error.textContent = mensaje;
        }
    };

    window.limpiarErroresNuevaAgenda = function () {
        [
            "#nuevoTipoError",
            "#nuevoTituloError",
            "#nuevoFechaInicioError",
            "#nuevoHoraInicioError",
            "#nuevoFechaFinError",
            "#nuevoHoraFinError"
        ].forEach(selector => {
            const error = document.querySelector(selector);
            if (error) {
                error.textContent = "";
            }
        });
    };

    window.validarNuevaAgenda = function () {
        limpiarErroresNuevaAgenda();

        let valido = true;

        const tipo = obtenerValorAgenda("#nuevoTipo");
        const titulo = obtenerValorAgenda("#nuevoTitulo");
        const fechaInicio = obtenerValorAgenda("#nuevoFechaInicio");
        const horaInicio = obtenerValorAgenda("#nuevoHoraInicio");
        const fechaFin = obtenerValorAgenda("#nuevoFechaFin");
        const horaFin = obtenerValorAgenda("#nuevoHoraFin");

        if (tipo === "") {
            mostrarErrorAgenda("#nuevoTipoError", "Seleccione una categoría.");
            valido = false;
        }

        if (titulo === "") {
            mostrarErrorAgenda("#nuevoTituloError", "Ingrese el nombre de la actividad.");
            valido = false;
        }

        if (fechaInicio === "") {
            mostrarErrorAgenda("#nuevoFechaInicioError", "Seleccione la fecha de inicio.");
            valido = false;
        }

        if (horaInicio === "") {
            mostrarErrorAgenda("#nuevoHoraInicioError", "Seleccione la hora de inicio.");
            valido = false;
        }

        if (fechaFin === "") {
            mostrarErrorAgenda("#nuevoFechaFinError", "Seleccione la fecha de fin.");
            valido = false;
        }

        if (horaFin === "") {
            mostrarErrorAgenda("#nuevoHoraFinError", "Seleccione la hora de fin.");
            valido = false;
        }

        return valido;
    };

    function normalizeEvent(event) {
        const fechaInicio = event.fecha_inicio || event.fecha || '';
        const fechaFin = event.fecha_fin || fechaInicio;
        const adjuntos = Array.isArray(event.adjuntos) ? event.adjuntos : [];

        return {
            ...event,
            id: Number(event.id || event.ce_id || 0),
            ce_id: Number(event.ce_id || event.id || 0),
            tce_id: Number(event.tce_id || 0),
            ambiente_id: Number(event.ambiente_id || 0),
            titulo: event.titulo || event.ce_nombre || '',
            descripcion: event.descripcion || event.ce_descripcion || '',
            tipo: event.tipo || event.tipo_nombre || '',
            tipo_nombre: event.tipo_nombre || event.tipo || '',
            fecha: fechaInicio,
            fecha_inicio: fechaInicio,
            fecha_fin: fechaFin,
            hora_inicio: event.hora_inicio || '',
            hora_fin: event.hora_fin || '',
            costo_colegiado: Number(event.costo_colegiado || 0),
            costo_externo: Number(event.costo_externo || 0),
            horas: Number(event.horas || 0),
            creditos: Number(event.creditos || 0),
            imagen: getImagenPrincipalDesdeAdjuntos(adjuntos),
            archivo: event.archivo || event.ce_archivo || '',
            enlace: event.enlace || event.ce_enlace || '',
            adjuntos,
            ce_archivo: event.ce_archivo || event.archivo || '',
            ce_enlace: event.ce_enlace || event.enlace || '',
            estado: event.estado || 'Inactivo',
            estado_id: Number(event.estado_id ?? event.ce_estado ?? 0)
        };
    }

    function sortEvents() {
        state.events = state.events
            .map(normalizeEvent)
            .sort((a, b) => {
                const dateA = `${a.fecha_inicio} ${a.hora_inicio}`;
                const dateB = `${b.fecha_inicio} ${b.hora_inicio}`;
                return dateA.localeCompare(dateB);
            });
    }

    function getStatusClass(status) {
        return normalizeText(status) === 'activo'
            ? 'status-chip--activo'
            : 'status-chip--inactivo';
    }

    function getTypeIcon(type) {
        return normalizeText(type) === 'evento'
            ? 'fa-regular fa-calendar-check'
            : 'fa-solid fa-graduation-cap';
    }

    function getLeftBarClass(type) {
        return normalizeText(type) === 'evento'
            ? 'detail-card__left-bar detail-card__left-bar--evento'
            : 'detail-card__left-bar';
    }

    function formatLongDate(isoDate) {
        return new Date(`${isoDate}T00:00:00`).toLocaleDateString('es-PE', {
            weekday: 'long',
            day: '2-digit',
            month: 'long',
            year: 'numeric'
        });
    }

    function formatShortDate(isoDate) {
        return new Date(`${isoDate}T00:00:00`).toLocaleDateString('es-PE');
    }

    function formatMoney(value) {
        return Number(value || 0).toLocaleString('es-PE', {
            style: 'currency',
            currency: 'PEN'
        });
    }

    function occursOnDate(event, isoDate) {
        return isoDate >= event.fecha_inicio && isoDate <= event.fecha_fin;
    }

    function getBaseFilteredEvents() {
        const search = normalizeText(state.filters.search);
        const type = normalizeText(state.filters.type);
        const status = normalizeText(state.filters.status);

        return state.events.filter((event) => {
            const searchableText = [
                event.titulo,
                event.descripcion,
                event.tipo,
                event.tipo_nombre,
                event.estado,
                event.enlace
            ].join(' ').toLowerCase();

            return (
                (search === '' || searchableText.includes(search)) &&
                (
                    type === '' ||
                    normalizeText(event.tipo) === type ||
                    normalizeText(event.tipo_nombre) === type
                ) &&
                (status === '' || normalizeText(event.estado) === status)
            );
        });
    }

    function getEventsForDate(isoDate) {
        return getBaseFilteredEvents().filter((event) => occursOnDate(event, isoDate));
    }

    function buildEmptyState(title, text) {
        return `
            <div class="empty-state">
                <i class="fa-regular fa-calendar-xmark"></i>
                <h3>${escapeHtml(title)}</h3>
                <p>${escapeHtml(text)}</p>
            </div>
        `;
    }

    function getDateRangeLabel(event) {
        if (event.fecha_inicio === event.fecha_fin) {
            return formatShortDate(event.fecha_inicio);
        }

        return `${formatShortDate(event.fecha_inicio)} - ${formatShortDate(event.fecha_fin)}`;
    }

    // Lo subido por los admins (uploads/agenda/...) vive en la raíz compartida del
    // dominio principal, no dentro de portal-intranet/ (que es su propio subdominio):
    // por eso se pide a MAIN_SITE_URL y no a la base del intranet (window.basePath),
    // que daba 404 al abrir la imagen o el adjunto desde la vista Lista.
    function getUploadsBase() {
        const main = window.__MAIN_SITE_URL;
        const base = (main !== undefined && main !== null && main !== '') ? main : (window.basePath || '');

        return String(base).replace(/\/+$/, '');
    }

    function getFileUrl(path) {
        if (!path) return '';

        if (/^(https?:\/\/|blob:|data:)/i.test(path)) {
            return path;
        }

        const cleanPath = String(path).replace(/^\/+/, '');
        const basePath = String(window.basePath || '').replace(/\/+$/, '');

        if (cleanPath.startsWith('assets/')) {
            return `${basePath}/${cleanPath}`;
        }

        if (cleanPath.startsWith('uploads/')) {
            return `${getUploadsBase()}/${cleanPath}`;
        }

        return `${getUploadsBase()}/uploads/agenda/${cleanPath}`;
    }

    function getAdjuntoUrl(path) {
        if (!path) return '';

        // blob:/data: son vistas previas de archivos recién elegidos en el navegador
        // (aún sin subir): se usan tal cual, sin anteponerles ninguna ruta.
        if (/^(https?:\/\/|blob:|data:)/i.test(path)) {
            return path;
        }

        const cleanPath = String(path).replace(/^\/+/, '');
        const basePath = String(window.basePath || '').replace(/\/+$/, '');

        if (cleanPath.startsWith('assets/')) {
            return `${basePath}/${cleanPath}`;
        }

        if (cleanPath.startsWith('uploads/')) {
            return `${getUploadsBase()}/${cleanPath}`;
        }

        return `${getUploadsBase()}/uploads/agenda/adjuntos/${cleanPath}`;
    }

    function buildResourceLinks(event) {
        const links = [];

        if (event.imagen) {
            links.push(`
                <a href="${escapeHtml(getAdjuntoUrl(event.imagen))}" target="_blank" rel="noopener">
                    <i class="fa-regular fa-image"></i>
                    <span>Imagen</span>
                </a>
            `);
        }

        if (event.archivo) {
            links.push(`
                <a href="${escapeHtml(getFileUrl(event.archivo))}" target="_blank" rel="noopener">
                    <i class="fa-regular fa-file-lines"></i>
                    <span>Archivo</span>
                </a>
            `);
        }

        if (event.enlace) {
            links.push(`
                <a href="${escapeHtml(event.enlace)}" target="_blank" rel="noopener">
                    <i class="fa-solid fa-link"></i>
                    <span>Enlace</span>
                </a>
            `);
        }

        return links.length
            ? `<div class="detail-card__resources">${links.join('')}</div>`
            : '';
    }

    function renderAdjuntosDetalle(event) {
        const adjuntos = Array.isArray(event.adjuntos) ? event.adjuntos : [];

        if (!adjuntos.length) {
            return '';
        }

        const html = adjuntos.map((adjunto) => {
            const nombre = adjunto.nombre || adjunto.cea_nombre_original || 'Archivo adjunto';
            const ruta = adjunto.ruta || adjunto.cea_ruta || adjunto.url || '';
            const tipo = String(adjunto.tipo || adjunto.cea_tipo || adjunto.type || '').toLowerCase();
            const mime = String(adjunto.mime || adjunto.cea_mime || '').toLowerCase();
            const url = getAdjuntoUrl(ruta);

            const esImagen = tipo === 'img' || mime.startsWith('image/');
            const esVideo = tipo === 'vid' || mime.startsWith('video/');
            const esPdf = tipo === 'pdf' || mime.includes('pdf');

            if (esImagen) {
                return `
                    <a href="${escapeHtml(url)}" target="_blank" rel="noopener"
                        class="detail-adjunto detail-adjunto--image">
                        <img src="${escapeHtml(url)}" alt="${escapeHtml(nombre)}">
                        <span>${escapeHtml(nombre)}</span>
                    </a>
                `;
            }

            if (esVideo) {
                return `
                    <a href="${escapeHtml(url)}" target="_blank" rel="noopener"
                        class="detail-adjunto detail-adjunto--file">
                        <i class="fa-regular fa-file-video"></i>
                        <span>${escapeHtml(nombre)}</span>
                    </a>
                `;
            }

            if (esPdf) {
                return `
                    <a href="${escapeHtml(url)}" target="_blank" rel="noopener"
                        class="detail-adjunto detail-adjunto--file">
                        <i class="fa-regular fa-file-pdf"></i>
                        <span>${escapeHtml(nombre)}</span>
                    </a>
                `;
            }

            return `
                <a href="${escapeHtml(url)}" target="_blank" rel="noopener"
                    class="detail-adjunto detail-adjunto--file">
                    <i class="fa-regular fa-file-lines"></i>
                    <span>${escapeHtml(nombre)}</span>
                </a>
            `;
        }).join('');

        return `
            <div class="detail-adjuntos">
                <h4>Archivos adjuntos</h4>
                <div class="detail-adjuntos__grid">
                    ${html}
                </div>
            </div>
        `;
    }

    function resetFieldError(input, errorId) {
        const errorEl = errorId ? $(errorId) : null;

        if (input) {
            input.classList.remove('is-invalid');
        }

        if (errorEl) {
            errorEl.innerHTML = '';
            errorEl.classList.remove('is-visible');
        }
    }

    function setFieldError(input, errorId, message) {
        const errorEl = errorId ? $(errorId) : null;
        const hasError = Boolean(message);

        if (input) {
            input.classList.toggle('is-invalid', hasError);
        }

        if (errorEl) {
            errorEl.innerHTML = hasError
                ? `<i class="fa-solid fa-triangle-exclamation"></i><span>${escapeHtml(message)}</span>`
                : '';

            errorEl.classList.toggle('is-visible', hasError);
        }
    }

    function resetModalValidation(modal) {
        if (!modal) return;

        modal.querySelectorAll('.field-error').forEach((error) => {
            error.innerHTML = '';
            error.classList.remove('is-visible');
        });

        modal.querySelectorAll('.is-invalid').forEach((field) => {
            field.classList.remove('is-invalid');
        });
    }

    function scrollToFirstError(modal) {
        if (!modal) return;

        const firstError = modal.querySelector('.is-invalid');

        if (firstError) {
            firstError.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });

            setTimeout(() => {
                firstError.focus?.();
            }, 250);
        }
    }

    function timeToMinutes(time) {
        if (!time) return null;

        const [hours, minutes] = time.split(':').map(Number);

        if (Number.isNaN(hours) || Number.isNaN(minutes)) {
            return null;
        }

        return hours * 60 + minutes;
    }

    function isValidUrl(value) {
        if (!value) return true;

        try {
            const url = new URL(value);
            return ['http:', 'https:'].includes(url.protocol);
        } catch (error) {
            return false;
        }
    }

    function isPositiveOrZero(value) {
        if (value === '') return true;

        const number = Number(value);

        return !Number.isNaN(number) && number >= 0;
    }

    function getFormConfig(prefix) {
        if (prefix === 'nuevo') {
            return {
                categoria: { input: els.nuevoCategoriaAgenda, errorId: 'nuevoCategoriaAgendaError' },
                tipo: { input: els.nuevoTipo, errorId: 'nuevoTipoError' },
                titulo: { input: els.nuevoTitulo, errorId: 'nuevoTituloError' },
                descripcion: { input: els.nuevoDescripcion, errorId: 'nuevoDescripcionError' },
                fechaInicio: { input: els.nuevoFechaInicio, errorId: 'nuevoFechaInicioError' },
                fechaFin: { input: els.nuevoFechaFin, errorId: 'nuevoFechaFinError' },
                horaInicio: { input: els.nuevoHoraInicio, errorId: 'nuevoHoraInicioError' },
                horaFin: { input: els.nuevoHoraFin, errorId: 'nuevoHoraFinError' },
                costoColegiado: { input: els.nuevoCostoColegiado, errorId: 'nuevoCostoColegiadoError' },
                costoExterno: { input: els.nuevoCostoExterno, errorId: 'nuevoCostoExternoError' },
                horas: { input: els.nuevoHoras, errorId: 'nuevoHorasError' },
                creditos: { input: els.nuevoCreditos, errorId: 'nuevoCreditosError' },
                enlace: { input: els.nuevoEnlace, errorId: 'nuevoEnlaceError' },
                estado: { input: els.nuevoEstado, errorId: 'nuevoEstadoError' }
            };
        }

        return {
            tipo: { input: els.editTipo, errorId: 'editTipoError' },
            titulo: { input: els.editTitulo, errorId: 'editTituloError' },
            descripcion: { input: els.editDescripcion, errorId: 'editDescripcionError' },
            fechaInicio: { input: els.editFecha, errorId: 'editFechaInicioError' },
            fechaFin: { input: els.editFechaFin, errorId: 'editFechaFinError' },
            horaInicio: { input: els.editHoraInicio, errorId: 'editHoraInicioError' },
            horaFin: { input: els.editHoraFin, errorId: 'editHoraFinError' },
            costoColegiado: { input: els.editCostoColegiado, errorId: 'editCostoColegiadoError' },
            costoExterno: { input: els.editCostoExterno, errorId: 'editCostoExternoError' },
            horas: { input: els.editHoras, errorId: 'editHorasError' },
            creditos: { input: els.editCreditos, errorId: 'editCreditosError' },
            enlace: { input: els.editEnlace, errorId: 'editEnlaceError' },
            estado: { input: els.editEstado, errorId: 'editEstadoError' }
        };
    }

    function validateForm(prefix) {
        const cfg = getFormConfig(prefix);
        let valid = true;

        Object.values(cfg).forEach(({ input, errorId }) => {
            resetFieldError(input, errorId);
        });

        const tipo = cfg.tipo.input?.value || '';
        const titulo = cfg.titulo.input?.value.trim() || '';
        const descripcion = cfg.descripcion.input?.value.trim() || '';
        const fechaInicio = cfg.fechaInicio.input?.value || '';
        const fechaFin = cfg.fechaFin.input?.value || '';
        const horaInicio = cfg.horaInicio.input?.value || '';
        const horaFin = cfg.horaFin.input?.value || '';
        const costoColegiado = cfg.costoColegiado.input?.value || '';
        const costoExterno = cfg.costoExterno.input?.value || '';
        const horas = cfg.horas.input?.value || '';
        const creditos = cfg.creditos.input?.value || '';
        const enlace = cfg.enlace.input?.value.trim() || '';
        const estado = cfg.estado.input?.value || '';

        const nombreRegex = /^[a-zA-ZáéíóúÁÉÍÓÚñÑ0-9\s.,:;()\-¿?¡!]+$/;

        if (cfg.categoria && !cfg.categoria.input?.value) {
            setFieldError(cfg.categoria.input, cfg.categoria.errorId, 'Selecciona si será curso o evento.');
            valid = false;
        }

        if (!tipo) {
            setFieldError(cfg.tipo.input, cfg.tipo.errorId, 'Selecciona una categoría.');
            valid = false;
        }

        if (!titulo) {
            setFieldError(cfg.titulo.input, cfg.titulo.errorId, 'El nombre es obligatorio.');
            valid = false;
        } else if (titulo.length < 3) {
            setFieldError(cfg.titulo.input, cfg.titulo.errorId, 'El nombre debe tener al menos 3 caracteres.');
            valid = false;
        } else if (titulo.length > 150) {
            setFieldError(cfg.titulo.input, cfg.titulo.errorId, 'El nombre no debe superar los 150 caracteres.');
            valid = false;
        } else if (!nombreRegex.test(titulo)) {
            setFieldError(cfg.titulo.input, cfg.titulo.errorId, 'El nombre contiene caracteres no permitidos.');
            valid = false;
        }

        if (descripcion && descripcion.length < 5) {
            setFieldError(cfg.descripcion.input, cfg.descripcion.errorId, 'La descripción debe tener al menos 5 caracteres.');
            valid = false;
        } else if (descripcion.length > 255) {
            setFieldError(cfg.descripcion.input, cfg.descripcion.errorId, 'La descripción no debe superar los 255 caracteres.');
            valid = false;
        }

        if (!fechaInicio) {
            setFieldError(cfg.fechaInicio.input, cfg.fechaInicio.errorId, 'La fecha de inicio es obligatoria.');
            valid = false;
        } else if (fechaInicio < todayIso) {
            setFieldError(cfg.fechaInicio.input, cfg.fechaInicio.errorId, 'La fecha de inicio no puede ser anterior a hoy.');
            valid = false;
        }

        if (!fechaFin) {
            setFieldError(cfg.fechaFin.input, cfg.fechaFin.errorId, 'La fecha de fin es obligatoria.');
            valid = false;
        } else if (fechaInicio && fechaFin < fechaInicio) {
            setFieldError(cfg.fechaFin.input, cfg.fechaFin.errorId, 'La fecha de fin no puede ser anterior a la fecha de inicio.');
            valid = false;
        }

        if (!horaInicio) {
            setFieldError(cfg.horaInicio.input, cfg.horaInicio.errorId, 'La hora de inicio es obligatoria.');
            valid = false;
        }

        if (!horaFin) {
            setFieldError(cfg.horaFin.input, cfg.horaFin.errorId, 'La hora de fin es obligatoria.');
            valid = false;
        }

        if (fechaInicio && fechaFin && horaInicio && horaFin && fechaInicio === fechaFin) {
            const inicioMinutos = timeToMinutes(horaInicio);
            const finMinutos = timeToMinutes(horaFin);

            if (inicioMinutos !== null && finMinutos !== null && finMinutos <= inicioMinutos) {
                setFieldError(cfg.horaFin.input, cfg.horaFin.errorId, 'La hora de fin debe ser mayor a la hora de inicio.');
                valid = false;
            }
        }

        if (!isPositiveOrZero(costoColegiado)) {
            setFieldError(cfg.costoColegiado.input, cfg.costoColegiado.errorId, 'El costo colegiado debe ser un número mayor o igual a 0.');
            valid = false;
        }

        if (!isPositiveOrZero(costoExterno)) {
            setFieldError(cfg.costoExterno.input, cfg.costoExterno.errorId, 'El costo externo debe ser un número mayor o igual a 0.');
            valid = false;
        }

        if (!isPositiveOrZero(horas)) {
            setFieldError(cfg.horas.input, cfg.horas.errorId, 'Las horas deben ser un número mayor o igual a 0.');
            valid = false;
        }

        if (!isPositiveOrZero(creditos)) {
            setFieldError(cfg.creditos.input, cfg.creditos.errorId, 'Los créditos deben ser un número mayor o igual a 0.');
            valid = false;
        }

        if (enlace && !isValidUrl(enlace)) {
            setFieldError(cfg.enlace.input, cfg.enlace.errorId, 'Ingresa un enlace válido. Debe iniciar con http:// o https://.');
            valid = false;
        }

        if (estado === '') {
            setFieldError(cfg.estado.input, cfg.estado.errorId, 'Selecciona un estado.');
            valid = false;
        }

        return valid;
    }

    function bindInlineValidation(prefix) {
        const cfg = getFormConfig(prefix);

        Object.values(cfg).forEach(({ input, errorId }) => {
            if (!input) return;

            const eventName = input.tagName === 'SELECT' ? 'change' : 'input';

            input.addEventListener(eventName, () => {
                resetFieldError(input, errorId);
            });

            input.addEventListener('change', () => {
                resetFieldError(input, errorId);
            });
        });
    }

    function applyMinDateToForms() {
        if (els.nuevoFechaInicio) els.nuevoFechaInicio.min = todayIso;
        if (els.nuevoFechaFin) els.nuevoFechaFin.min = todayIso;
        if (els.editFecha) els.editFecha.min = todayIso;
        if (els.editFechaFin) els.editFechaFin.min = todayIso;
    }

    function resetImagePreview(previewElement) {
        if (!previewElement) return;

        previewElement.innerHTML = `
            <i class="fa-regular fa-image"></i>
            <strong>Selecciona o arrastra tu imagen</strong>
            <small>PNG, JPG o WEBP · máx. 2 MB</small>
        `;
    }

    function setImagePreview(previewElement, imageSrc) {
        if (!previewElement || !imageSrc) return;

        previewElement.innerHTML = `
            <img src="${escapeHtml(imageSrc)}" alt="Vista previa de imagen">
        `;
    }

    function initImagePreview(input, preview) {
        if (!input || !preview) return;

        input.addEventListener('change', function () {
            const file = this.files?.[0];

            if (!file) {
                resetImagePreview(preview);
                return;
            }

            if (!file.type.startsWith('image/')) {
                this.value = '';
                resetImagePreview(preview);
                showToast('Selecciona una imagen válida.', 'error');
                return;
            }

            const reader = new FileReader();

            reader.onload = function (event) {
                setImagePreview(preview, event.target.result);
            };

            reader.readAsDataURL(file);
        });
    }

    function initImagePreviews() {
        initImagePreview(els.editImagen, els.editImagenPreview);
    }

    function getCodigoCategoriaTipo(tipo) {
        return String(tipo.codigo || tipo.tce_tipo || '').trim().toUpperCase();
    }

    function cargarTiposAgendaPorCategoria() {
        if (!els.nuevoCategoriaAgenda || !els.nuevoTipo) return;

        const categoria = String(els.nuevoCategoriaAgenda.value || 'E').trim().toUpperCase();

        const tiposFiltrados = state.tipos.filter((tipo) => {
            return getCodigoCategoriaTipo(tipo) === categoria;
        });

        els.nuevoTipo.innerHTML = '';

        const opcionBase = document.createElement('option');
        opcionBase.value = '';
        opcionBase.textContent = categoria === 'C'
            ? 'Seleccionar tipo de curso'
            : 'Seleccionar tipo de evento';

        els.nuevoTipo.appendChild(opcionBase);

        tiposFiltrados.forEach((tipo) => {
            const option = document.createElement('option');
            option.value = tipo.id;
            option.textContent = tipo.nombre;
            els.nuevoTipo.appendChild(option);
        });

        if (tiposFiltrados.length > 0) {
            els.nuevoTipo.value = String(tiposFiltrados[0].id);
        }
    }

    function bindCategoriaAgenda() {
        if (!els.nuevoCategoriaAgenda) return;

        els.nuevoCategoriaAgenda.addEventListener('change', () => {
            cargarTiposAgendaPorCategoria();
        });
    }

    function setCurrentFileText(element, label, value, icon) {
        if (!element) return;

        element.innerHTML = value
            ? `<i class="${icon}"></i> ${label}: ${escapeHtml(value)}`
            : `Sin ${label.toLowerCase()} registrada`;
    }

    function getAgendaAmbientes() {
        return Array.isArray(window.agendaAmbientes) ? window.agendaAmbientes : [];
    }

    function getAmbienteById(id) {
        return getAgendaAmbientes().find((item) => Number(item.id) === Number(id)) || null;
    }

    function resolveAmbienteImage(path) {
        if (!path) return '';

        if (/^https?:\/\//i.test(path)) {
            return path;
        }

        const cleanPath = String(path).replace(/^\/+/, '');

        // Las fotos de los ambientes (assets/img/ambientes/...) y lo subido por los
        // admins viven en la raíz compartida del dominio principal, no en el
        // intranet: se piden a MAIN_SITE_URL (ver getUploadsBase).
        return `${getUploadsBase()}/${cleanPath}`;
    }

    function renderAmbientePreview(ambienteId = '', previewElement = els.agendaAmbientePreview) {
        if (!previewElement) return;

        if (!ambienteId) {
            previewElement.classList.add('agenda-Ambiente-preview--empty');
            previewElement.innerHTML = `
                <div class="agenda-ambiente-preview__empty">
                    <i class="fa-regular fa-building"></i>
                    <span>Selecciona un ambiente para ver su detalle.</span>
                </div>
            `;
            return;
        }

        const ambiente = getAmbienteById(ambienteId);

        if (!ambiente) {
            previewElement.classList.add('agenda-Ambiente-preview--empty');
            previewElement.innerHTML = `
                <div class="agenda-ambiente-preview__empty">
                    <i class="fa-regular fa-building"></i>
                    <span>No se encontró el ambiente seleccionado.</span>
                </div>
            `;
            return;
        }

        const imagen = resolveAmbienteImage(ambiente.ruta_imagen || '');
        const caracteristicas = Array.isArray(ambiente.caracteristicas)
            ? ambiente.caracteristicas
            : [];

        previewElement.classList.remove('agenda-Ambiente-preview--empty');
        previewElement.innerHTML = `
            <div class="agenda-ambiente-detail agenda-ambiente-detail--split">
                <div class="agenda-ambiente-detail__content">
                    <div class="agenda-ambiente-detail__meta">
                        <div class="agenda-ambiente-detail__item">
                            <span class="agenda-ambiente-detail__label">Ambiente</span>
                            <span class="agenda-ambiente-detail__value">${escapeHtml(ambiente.nombre || '—')}</span>
                        </div>

                        <div class="agenda-ambiente-detail__item">
                            <span class="agenda-ambiente-detail__label">Aforo</span>
                            <span class="agenda-ambiente-detail__value agenda-ambiente-detail__value--blue">
                                ${Number(ambiente.capacidad || 0) > 0 ? `${Number(ambiente.capacidad)} personas` : 'No definido'}
                            </span>
                        </div>

                        <div class="agenda-ambiente-detail__item">
                            <span class="agenda-ambiente-detail__label">Costo</span>
                            <span class="agenda-ambiente-detail__value agenda-ambiente-detail__value--green">
                                ${Number(ambiente.precio_base || 0) > 0 ? `S/${Number(ambiente.precio_base).toFixed(2)}` : 'Sin costo'}
                            </span>
                        </div>

                        <div class="agenda-ambiente-detail__item">
                            <span class="agenda-ambiente-detail__label">Estado</span>
                            <span class="agenda-ambiente-status">${escapeHtml(ambiente.estado_texto || 'disponible')}</span>
                        </div>
                    </div>

                    <div class="agenda-ambiente-detail__description">
                        <span class="agenda-ambiente-detail__label">Descripción</span>
                        <p>${escapeHtml(ambiente.descripcion || 'Ambiente disponible para cursos y eventos.')}</p>
                    </div>

                    <div class="agenda-ambiente-detail__features-block">
                        <span class="agenda-ambiente-detail__label">Características</span>
                        <div class="agenda-ambiente-detail__features">
                            ${caracteristicas.length
                ? caracteristicas.map((item) => `
                                    <span class="agenda-ambiente-feature">${escapeHtml(item)}</span>
                                `).join('')
                : '<span class="agenda-Ambiente-feature">Sin características registradas</span>'
            }
                        </div>
                    </div>
                </div>

                <div class="agenda-ambiente-detail__image">
                    ${imagen
                ? `<img src="${escapeHtml(imagen)}" alt="${escapeHtml(ambiente.nombre || 'Ambiente')}">`
                : `
                            <div class="agenda-ambiente-preview__empty">
                                <i class="fa-regular fa-image"></i>
                                <span>Sin imagen disponible</span>
                            </div>
                        `
            }
                </div>
            </div>
        `;
    }

    function openAmbienteMap() {
        const ambienteId = els.nuevoAmbiente?.value || '';
        const ambiente = getAmbienteById(ambienteId);

        if (!ambiente) {
            showToast('Selecciona un Ambiente para ver el mapa.', 'error');
            return;
        }

        const mapUrl = ambiente.mapa_url || `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(ambiente.nombre || 'Ambiente')}`;
        window.open(mapUrl, '_blank', 'noopener');
    }

    function fillEditForm(event) {
        const imagenActual = getImagenPrincipalDesdeAdjuntos(event.adjuntos);
        const archivoActual = event.archivo || event.ce_archivo || '';

        if (els.editId) els.editId.value = event.ce_id || event.id;
        if (els.editTipo) els.editTipo.value = event.tce_id;
        if (els.editTitulo) els.editTitulo.value = event.titulo;
        if (els.editDescripcion) els.editDescripcion.value = event.descripcion || '';
        if (els.editFecha) els.editFecha.value = event.fecha_inicio;
        if (els.editFechaFin) els.editFechaFin.value = event.fecha_fin;
        if (els.editHoraInicio) els.editHoraInicio.value = event.hora_inicio;
        if (els.editHoraFin) els.editHoraFin.value = event.hora_fin;
        if (els.editCostoColegiado) els.editCostoColegiado.value = event.costo_colegiado || '';
        if (els.editCostoExterno) els.editCostoExterno.value = event.costo_externo || '';
        if (els.editHoras) els.editHoras.value = event.horas || '';
        if (els.editCreditos) els.editCreditos.value = event.creditos || '';
        if (els.editImagen) els.editImagen.value = '';
        if (els.editArchivo) els.editArchivo.value = '';
        if (els.editArchivoActual) els.editArchivoActual.value = archivoActual;
        if (els.editEnlace) els.editEnlace.value = event.enlace || event.ce_enlace || '';
        if (els.editEstado) els.editEstado.value = String(event.estado_id ?? 0);

        if (els.editAmbiente) {
            els.editAmbiente.value = event.ambiente_id ? String(event.ambiente_id) : '';
            renderAmbientePreview(els.editAmbiente.value, els.editAmbientePreview);
        }

        setCurrentFileText(els.editArchivoActualTexto, 'Archivo actual', archivoActual, 'fa-regular fa-file-lines');

        if (imagenActual) {
            setImagePreview(els.editImagenPreview, getAdjuntoUrl(imagenActual));
        } else {
            resetImagePreview(els.editImagenPreview);
        }

        editAdjuntosEliminar = [];

        editAgendaAdjuntos = Array.isArray(event.adjuntos)
            ? event.adjuntos.map((adjunto) => ({
                id: Number(adjunto.id || adjunto.cea_id || 0),
                cea_id: Number(adjunto.cea_id || adjunto.id || 0),
                source: 'db',
                type: adjunto.tipo || adjunto.cea_tipo || adjunto.type || 'doc',
                name: adjunto.nombre || adjunto.cea_nombre_original || 'archivo',
                sizeLabel: adjunto.size_label || adjunto.sizeLabel || '—',
                ruta: adjunto.ruta || adjunto.cea_ruta || '',
                url: adjunto.ruta || adjunto.cea_ruta || '',
                preview: adjunto.ruta || adjunto.cea_ruta || ''
            }))
            : [];

        renderEditAgendaAdjuntos();
    }

    function buildDateTime(fecha, hora) {
        return `${fecha} ${hora}:00`;
    }

    function appendFileIfExists(formData, key, input) {
        const file = input?.files?.[0];

        if (file) {
            formData.append(key, file);
        }
    }

    function formatFileSize(bytes) {
        const size = Number(bytes || 0);

        if (size >= 1024 * 1024) {
            return `${(size / (1024 * 1024)).toFixed(1)} MB`;
        }

        return `${Math.max(1, Math.round(size / 1024))} KB`;
    }

    function getAttachmentType(file) {
        const mime = file.type || '';
        const name = file.name || '';

        if (mime.startsWith('image/')) return 'img';
        if (mime.startsWith('video/')) return 'vid';
        if (mime.includes('pdf') || /\.pdf$/i.test(name)) return 'pdf';

        return 'doc';
    }

    function getAttachmentIcon(type) {
        if (type === 'vid') return 'fa-regular fa-file-video';
        if (type === 'pdf') return 'fa-regular fa-file-pdf';
        if (type === 'doc') return 'fa-regular fa-file-lines';

        return 'fa-regular fa-image';
    }

    function renderAgendaAdjuntos() {
        if (!els.agendaAdjuntosPreview) return;

        if (!agendaAdjuntos.length) {
            els.agendaAdjuntosPreview.innerHTML = `
                <div class="agenda-attachments-empty" id="agendaAdjuntosEmpty">
                    <i class="fa-regular fa-folder-open"></i>
                    <span>Aún no hay archivos adjuntos.</span>
                </div>
            `;
            return;
        }

        els.agendaAdjuntosPreview.innerHTML = agendaAdjuntos.map((item, index) => {
            let thumb = '';

            if (item.type === 'img' && item.preview) {
                thumb = `<img src="${escapeHtml(item.preview)}" alt="${escapeHtml(item.name)}">`;
            } else if (item.type === 'vid' && item.preview) {
                thumb = `<video src="${escapeHtml(item.preview)}" muted></video>`;
            } else {
                thumb = `<i class="${getAttachmentIcon(item.type)}"></i>`;
            }

            return `
                <article class="agenda-attachment-card">
                    <div class="agenda-attachment-thumb agenda-attachment-thumb--${escapeHtml(item.type)}">
                        ${thumb}

                        <div class="agenda-attachment-actions">
                            <button type="button" class="agenda-attachment-remove" data-index="${index}" aria-label="Eliminar archivo">
                                <i class="fa-regular fa-trash-can"></i>
                            </button>
                        </div>

                        <span class="agenda-attachment-type">${escapeHtml(item.type)}</span>
                    </div>

                    <div class="agenda-attachment-info">
                        <p class="agenda-attachment-name">${escapeHtml(item.name)}</p>
                        <p class="agenda-attachment-size">${escapeHtml(item.sizeLabel)}</p>
                    </div>
                </article>
            `;
        }).join('');
    }

    function getAttachmentPreview(item) {
        const type = item.type || item.tipo || 'doc';
        const path = item.preview || item.ruta || item.url || '';

        if ((type === 'img' || type === 'vid') && path) {
            return getAdjuntoUrl(path);
        }

        return '';
    }

    function renderEditAgendaAdjuntos() {
        if (!els.editAgendaAdjuntosPreview) return;

        if (!editAgendaAdjuntos.length) {
            els.editAgendaAdjuntosPreview.innerHTML = `
                <div class="agenda-attachments-empty">
                    <i class="fa-regular fa-folder-open"></i>
                    <span>Aún no hay archivos adjuntos.</span>
                </div>
            `;
            return;
        }

        els.editAgendaAdjuntosPreview.innerHTML = editAgendaAdjuntos.map((item, index) => {
            const type = item.type || item.tipo || 'doc';
            const name = item.name || item.nombre || item.cea_nombre_original || 'archivo';
            const sizeLabel = item.sizeLabel || item.size_label || '—';
            const preview = getAttachmentPreview(item);

            let thumb = '';

            if (type === 'img' && preview) {
                thumb = `<img src="${escapeHtml(preview)}" alt="${escapeHtml(name)}">`;
            } else if (type === 'vid' && preview) {
                thumb = `<video src="${escapeHtml(preview)}" muted></video>`;
            } else {
                thumb = `<i class="${getAttachmentIcon(type)}"></i>`;
            }

            return `
                <article class="agenda-attachment-card">
                    <div class="agenda-attachment-thumb agenda-attachment-thumb--${escapeHtml(type)}">
                        ${thumb}

                        <div class="agenda-attachment-actions">
                            <button type="button" class="agenda-attachment-remove agenda-attachment-remove--edit"
                                data-index="${index}" aria-label="Eliminar archivo">
                                <i class="fa-regular fa-trash-can"></i>
                            </button>
                        </div>

                        <span class="agenda-attachment-type">${escapeHtml(type)}</span>
                    </div>

                    <div class="agenda-attachment-info">
                        <p class="agenda-attachment-name">${escapeHtml(name)}</p>
                        <p class="agenda-attachment-size">${escapeHtml(sizeLabel)}</p>
                    </div>
                </article>
            `;
        }).join('');
    }

    function addEditAgendaAdjuntos(files) {
        const allowedTypes = [
            'image/png',
            'image/jpeg',
            'image/webp',
            'video/mp4',
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation'
        ];

        const maxSize = 50 * 1024 * 1024;

        Array.from(files || []).forEach((file) => {
            const isOfficeFile = /\.(doc|docx|xls|xlsx|ppt|pptx)$/i.test(file.name || '');

            if (!allowedTypes.includes(file.type) && !isOfficeFile) {
                showToast(`Formato no permitido: ${file.name}`, 'error');
                return;
            }

            if (file.size > maxSize) {
                showToast(`El archivo supera 50 MB: ${file.name}`, 'error');
                return;
            }

            const type = getAttachmentType(file);
            const preview = type === 'img' || type === 'vid'
                ? URL.createObjectURL(file)
                : '';

            editAgendaAdjuntos.push({
                file,
                source: 'new',
                type,
                preview,
                name: file.name,
                sizeLabel: formatFileSize(file.size)
            });
        });

        renderEditAgendaAdjuntos();
    }

    function addEditAgendaAdjuntosDesdeMultimedia(items) {
        Array.from(items || []).forEach((item) => {
            if (!item.url) return;

            const exists = editAgendaAdjuntos.some((adjunto) => {
                return adjunto.source === 'media' && adjunto.url === item.url;
            });

            if (exists) return;

            editAgendaAdjuntos.push({
                med_id: Number(item.med_id || 0),
                file: null,
                source: 'media',
                type: item.type || 'doc',
                preview: item.type === 'img' || item.type === 'vid'
                    ? getFileUrl(item.url)
                    : '',
                name: item.name || 'archivo',
                sizeLabel: item.sizeLabel || '—',
                url: item.url
            });
        });

        renderEditAgendaAdjuntos();
    }

    function addAgendaAdjuntosDesdeMultimedia(items) {
        Array.from(items || []).forEach((item) => {
            if (!item.url) return;

            const exists = agendaAdjuntos.some((adjunto) => {
                return adjunto.source === 'media' && Number(adjunto.med_id) === Number(item.med_id);
            });

            if (exists) return;

            agendaAdjuntos.push({
                med_id: Number(item.med_id || 0),
                file: null,
                source: 'media',
                type: item.type || 'doc',
                preview: item.type === 'img' || item.type === 'vid'
                    ? getFileUrl(item.url)
                    : '',
                name: item.name || 'archivo',
                sizeLabel: item.sizeLabel || '—',
                url: item.url
            });
        });

        renderAgendaAdjuntos();
    }

    function addAgendaAdjuntos(files) {
        const allowedTypes = [
            'image/png',
            'image/jpeg',
            'image/webp',
            'video/mp4',
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation'
        ];

        const maxSize = 50 * 1024 * 1024;

        Array.from(files || []).forEach((file) => {
            const isOfficeFile = /\.(doc|docx|xls|xlsx|ppt|pptx)$/i.test(file.name || '');

            if (!allowedTypes.includes(file.type) && !isOfficeFile) {
                showToast(`Formato no permitido: ${file.name}`, 'error');
                return;
            }

            if (file.size > maxSize) {
                showToast(`El archivo supera 50 MB: ${file.name}`, 'error');
                return;
            }

            const type = getAttachmentType(file);
            const preview = type === 'img' || type === 'vid'
                ? URL.createObjectURL(file)
                : '';

            agendaAdjuntos.push({
                file,
                source: 'new',
                type,
                preview,
                name: file.name,
                sizeLabel: formatFileSize(file.size)
            });
        });

        renderAgendaAdjuntos();
    }

    function buildNuevoFormData() {
        const formData = new FormData();

        formData.append('tce_id', els.nuevoTipo?.value || '');
        formData.append('ce_nombre', els.nuevoTitulo?.value.trim() || '');
        formData.append('ce_descripcion', els.nuevoDescripcion?.value.trim() || '');
        formData.append('ce_fecha_inicio', buildDateTime(els.nuevoFechaInicio?.value || '', els.nuevoHoraInicio?.value || ''));
        formData.append('ce_fecha_fin', buildDateTime(els.nuevoFechaFin?.value || '', els.nuevoHoraFin?.value || ''));
        formData.append('ce_costo_colegiado', els.nuevoCostoColegiado?.value || 0);
        formData.append('ce_costo_externo', els.nuevoCostoExterno?.value || 0);
        formData.append('ce_horas', els.nuevoHoras?.value || 0);
        formData.append('ce_creditos', els.nuevoCreditos?.value || 0);
        formData.append('ce_enlace', els.nuevoEnlace?.value.trim() || '');
        formData.append('ce_estado', els.nuevoEstado?.value || 1);
        formData.append('ambiente_id', els.nuevoAmbiente?.value || '');

        if (els.nuevoImagen?.files?.[0]) {
            formData.append('archivos_adjuntos[]', els.nuevoImagen.files[0]);
        }

        if (els.nuevoImagenSeleccionada?.value) {
            formData.append('adjuntos_existentes[]', els.nuevoImagenSeleccionada.value);
            formData.append('adjuntos_existentes_nombre[]', agendaUpload.selectedMediaName || 'imagen');
            formData.append('adjuntos_existentes_tipo[]', 'img');
        }

        agendaAdjuntos.forEach((item) => {
            if (item.source === 'media') {
                formData.append('adjuntos_existentes_id[]', item.med_id || 0);
                formData.append('adjuntos_existentes[]', item.url);
                formData.append('adjuntos_existentes_nombre[]', item.name);
                formData.append('adjuntos_existentes_tipo[]', item.type);
                return;
            }

            if (item.file) {
                formData.append('archivos_adjuntos[]', item.file);
            }
        });

        appendFileIfExists(formData, 'ce_archivo', els.nuevoArchivo);

        return formData;
    }

    function buildEditFormData() {
        const formData = new FormData();
        const editId = els.editId?.value || '';

        formData.append('ce_id', editId);
        formData.append('id', editId);
        formData.append('tce_id', els.editTipo?.value || '');
        formData.append('ambiente_id', els.editAmbiente?.value || '');
        formData.append('ce_nombre', els.editTitulo?.value.trim() || '');
        formData.append('ce_descripcion', els.editDescripcion?.value.trim() || '');
        formData.append('ce_fecha_inicio', buildDateTime(els.editFecha?.value || '', els.editHoraInicio?.value || ''));
        formData.append('ce_fecha_fin', buildDateTime(els.editFechaFin?.value || '', els.editHoraFin?.value || ''));
        formData.append('ce_costo_colegiado', els.editCostoColegiado?.value || 0);
        formData.append('ce_costo_externo', els.editCostoExterno?.value || 0);
        formData.append('ce_horas', els.editHoras?.value || 0);
        formData.append('ce_creditos', els.editCreditos?.value || 0);
        formData.append('ce_enlace', els.editEnlace?.value.trim() || '');
        formData.append('ce_estado', els.editEstado?.value || 0);
        formData.append('archivo_actual', els.editArchivoActual?.value || '');

        if (els.editImagen?.files?.[0]) {
            formData.append('archivos_adjuntos[]', els.editImagen.files[0]);
        }

        appendFileIfExists(formData, 'ce_archivo', els.editArchivo);

        editAgendaAdjuntos.forEach((item) => {
            if (item.source === 'db') {
                return;
            }

            if (item.source === 'media') {
                formData.append('adjuntos_existentes_id[]', item.med_id || 0);
                formData.append('adjuntos_existentes[]', item.url);
                formData.append('adjuntos_existentes_nombre[]', item.name);
                formData.append('adjuntos_existentes_tipo[]', item.type);
                return;
            }

            if (item.file) {
                formData.append('archivos_adjuntos[]', item.file);
            }
        });

        editAdjuntosEliminar.forEach((idAdjunto) => {
            formData.append('adjuntos_eliminar[]', idAdjunto);
        });

        return formData;
    }

    function openEditModalById(id) {
        if (!canEdit) return;

        const event = state.events.find((item) => {
            return Number(item.id) === Number(id) || Number(item.ce_id) === Number(id);
        });

        if (!event) {
            showToast('No se encontró la actividad seleccionada.', 'error');
            return;
        }

        fillEditForm(event);
        closeModal(els.modalFecha);
        mostrarVistaFormulario(els.modalEditar);
    }

    function openDeleteModalById(id) {
        if (!canDelete) return;

        const event = state.events.find((item) => {
            return Number(item.id) === Number(id) || Number(item.ce_id) === Number(id);
        });

        if (!event) {
            showToast('No se encontró la actividad seleccionada.', 'error');
            return;
        }

        if (els.deleteId) els.deleteId.value = event.ce_id || event.id;
        if (els.deleteText) els.deleteText.textContent = `Se eliminará "${event.titulo}" de la agenda.`;

        openModal(els.modalEliminar);
    }

    function setTypeFilter(value, label) {
        if (els.typeFilter) els.typeFilter.value = value;
        if (els.typeFilterLabel) els.typeFilterLabel.textContent = label;

        els.typeOptions.forEach((option) => {
            option.classList.toggle('is-active', option.dataset.value === value);
        });
    }

    function closeTypeSelect() {
        if (!els.typeSelect || !els.typeFilterTrigger) return;

        els.typeSelect.classList.remove('is-open');
        els.typeFilterTrigger.setAttribute('aria-expanded', 'false');
    }

    function setupCustomSelect() {
        if (!els.typeSelect || !els.typeFilterTrigger) return;

        setTypeFilter('', 'Todas las actividades');

        els.typeFilterTrigger.addEventListener('click', () => {
            const isOpen = els.typeSelect.classList.contains('is-open');

            els.typeSelect.classList.toggle('is-open', !isOpen);
            els.typeFilterTrigger.setAttribute('aria-expanded', String(!isOpen));
        });

        els.typeOptions.forEach((option) => {
            option.addEventListener('click', () => {
                const value = option.dataset.value || '';
                const label = option.textContent.trim();

                state.filters.type = value;
                state.filters.status = '';

                setTypeFilter(value, label);
                closeTypeSelect();
                clearActiveStatCards();
                refreshUI();
            });
        });

        document.addEventListener('click', (event) => {
            if (!els.typeSelect.contains(event.target)) {
                closeTypeSelect();
            }
        });
    }

    function setupSearchClear() {
        if (!els.searchInput || !els.searchInput.parentElement) return;

        const searchbar = els.searchInput.parentElement;
        let clearButton = searchbar.querySelector('.clear-btn');

        if (!clearButton) {
            clearButton = document.createElement('button');
            clearButton.type = 'button';
            clearButton.className = 'clear-btn';
            clearButton.setAttribute('aria-label', 'Limpiar búsqueda');
            clearButton.innerHTML = '<i class="fa-solid fa-xmark"></i>';
            searchbar.appendChild(clearButton);
        }

        const syncSearchState = () => {
            const value = els.searchInput.value.trim();

            searchbar.classList.toggle('has-value', value.length > 0);

            state.filters.search = value;
            state.currentPage = 1;
            refreshUI();
        };

        els.searchInput.addEventListener('input', syncSearchState);

        clearButton.addEventListener('click', () => {
            els.searchInput.value = '';
            state.filters.search = '';
            searchbar.classList.remove('has-value');
            refreshUI();
            els.searchInput.focus();
        });

        syncSearchState();
    }

    function clearActiveStatCards() {
        els.statCards.forEach((card) => card.classList.remove('is-active'));
    }

    function setupStatCards() {
        els.statCards.forEach((card) => {
            card.addEventListener('click', () => {
                clearActiveStatCards();
                card.classList.add('is-active');

                if (card.classList.contains('agenda-stat-card--total')) {
                    state.filters.type = '';
                    state.filters.status = '';
                    setTypeFilter('', 'Todas las actividades');
                    card.classList.remove('is-active');
                }

                if (card.classList.contains('agenda-stat-card--cursos')) {
                    state.filters.type = 'Curso';
                    state.filters.status = '';
                    setTypeFilter('Curso', 'Curso');
                }

                if (card.classList.contains('agenda-stat-card--eventos')) {
                    state.filters.type = 'Evento';
                    state.filters.status = '';
                    setTypeFilter('Evento', 'Evento');
                }

                if (card.classList.contains('agenda-stat-card--cerrados')) {
                    state.filters.type = '';
                    state.filters.status = 'Inactivo';
                    setTypeFilter('', 'Inactivos');
                }

                refreshUI();
            });
        });
    }

    function setupClearFilters() {
        if (!els.clearFiltersBtn) return;

        els.clearFiltersBtn.addEventListener('click', () => {
            if (els.searchInput) {
                els.searchInput.value = '';
                els.searchInput.parentElement?.classList.remove('has-value');
            }

            state.filters.search = '';
            state.filters.type = '';
            state.filters.status = '';
            state.currentPage = 1;

            setTypeFilter('', 'Todas las actividades');
            clearActiveStatCards();

            refreshUI();
        });
    }

    function renderCalendar() {
        const year = state.currentYear;
        const month = state.currentMonth;

        if (els.calendarMonthTitle) {
            els.calendarMonthTitle.textContent = `${MONTHS_ES[month]} ${year}`;
        }

        if (!els.calendarGrid) return;

        const firstDay = new Date(year, month, 1).getDay();
        const daysInMonth = new Date(year, month + 1, 0).getDate();
        const totalCells = Math.ceil((firstDay + daysInMonth) / 7) * 7;

        let html = '';

        for (let i = 0; i < totalCells; i += 1) {
            const dayNumber = i - firstDay + 1;

            if (dayNumber < 1 || dayNumber > daysInMonth) {
                html += '<button type="button" class="calendar__day is-empty" disabled></button>';
                continue;
            }

            const isoDate = `${year}-${pad(month + 1)}-${pad(dayNumber)}`;
            const items = getEventsForDate(isoDate);
            const isToday = isoDate === todayIso;
            const isSelected = isoDate === state.selectedDate;
            const isPast = isPastDate(isoDate);

            const chips = items.slice(0, 2).map((item) => `
                <span class="event-chip ${normalizeText(item.tipo) === 'evento' ? 'event-chip--evento' : 'event-chip--curso'}">
                    ${escapeHtml(item.titulo)}
                </span>
            `).join('');

            const extraCount = items.length > 2
                ? `<span class="event-chip event-chip--more">+${items.length - 2} más</span>`
                : '';

            html += `
                <button
                    type="button"
                    class="calendar__day ${isToday ? 'is-today' : ''} ${isSelected ? 'is-selected' : ''} ${isPast ? 'is-past' : ''}"
                    data-date="${isoDate}"
                    ${isPast ? 'aria-disabled="true"' : ''}
                >
                    <div class="calendar__day-number">${dayNumber}</div>
                    <div class="calendar__events">
                        ${chips}
                        ${extraCount}
                    </div>
                </button>
            `;
        }

        els.calendarGrid.innerHTML = html;
    }

    function renderAgendaPagination(totalItems) {
        if (!els.pagination || !els.paginationPages || !els.paginationPrev || !els.paginationNext) return;

        const totalPages = Math.ceil(totalItems / state.itemsPerPage);

        if (totalPages <= 1) {
            els.pagination.classList.add('is-hidden');
            return;
        }

        els.pagination.classList.remove('is-hidden');
        els.paginationPages.innerHTML = '';

        els.paginationPrev.classList.toggle('is-disabled', state.currentPage <= 1);
        els.paginationNext.classList.toggle('is-disabled', state.currentPage >= totalPages);

        els.paginationPrev.onclick = () => {
            if (state.currentPage <= 1) return;
            state.currentPage -= 1;
            renderList();
        };

        els.paginationNext.onclick = () => {
            if (state.currentPage >= totalPages) return;
            state.currentPage += 1;
            renderList();
        };

        for (let i = 1; i <= totalPages; i += 1) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = `agenda-pagination__page ${i === state.currentPage ? 'is-active' : ''}`;
            button.textContent = i;

            button.addEventListener('click', () => {
                state.currentPage = i;
                renderList();
            });

            els.paginationPages.appendChild(button);
        }
    }

    function renderList() {
        // La Lista muestra primero lo más reciente (fecha de inicio descendente).
        // state.events queda en orden ascendente a propósito: lo usan el calendario
        // y el detalle por día, donde las actividades del mismo día van por hora.
        const events = getBaseFilteredEvents().slice().sort((a, b) => {
            const dateA = `${a.fecha_inicio} ${a.hora_inicio}`;
            const dateB = `${b.fecha_inicio} ${b.hora_inicio}`;

            return dateB.localeCompare(dateA) || (Number(b.ce_id || b.id) - Number(a.ce_id || a.id));
        });

        if (!els.listTable) return;

        if (!events.length) {
            els.listTable.innerHTML = buildEmptyState(
                'Sin resultados',
                'No hay actividades que coincidan con los filtros aplicados.'
            );

            if (els.pagination) {
                els.pagination.classList.add('is-hidden');
            }

            return;
        }

        const totalPages = Math.ceil(events.length / state.itemsPerPage);

        if (state.currentPage > totalPages) {
            state.currentPage = totalPages || 1;
        }

        const start = (state.currentPage - 1) * state.itemsPerPage;
        const end = start + state.itemsPerPage;
        const paginatedEvents = events.slice(start, end);

        els.listTable.innerHTML = paginatedEvents.map((event) => {
            const actions = [];

            if (canEdit) {
                actions.push(`
                    <button type="button" class="table-action openEditarModal" data-id="${event.ce_id || event.id}" aria-label="Editar">
                        <i class="fa-regular fa-pen-to-square"></i>
                    </button>
                `);
            }

            if (canDelete) {
                actions.push(`
                    <button type="button" class="table-action table-action--danger openEliminarModal" data-id="${event.ce_id || event.id}" aria-label="Eliminar">
                        <i class="fa-regular fa-trash-can"></i>
                    </button>
                `);
            }

            return `
                <article class="list-card">
                    <div class="list-card__left">
                        <div class="list-card__icon">
                            <i class="${getTypeIcon(event.tipo)}"></i>
                        </div>

                        <div class="list-card__content">
                            <div class="list-card__top">
                                <h3>${escapeHtml(event.titulo)}</h3>
                                <span class="status-chip ${getStatusClass(event.estado)}">
                                    ${escapeHtml(event.estado)}
                                </span>
                            </div>

                            <p>${escapeHtml(event.descripcion || 'Sin descripción')}</p>

                            <div class="list-card__meta">
                                <span><i class="fa-regular fa-calendar-days"></i> ${escapeHtml(getDateRangeLabel(event))}</span>
                                <span><i class="fa-regular fa-clock"></i> ${escapeHtml(`${event.hora_inicio} - ${event.hora_fin}`)}</span>
                                <span><i class="${getTypeIcon(event.tipo)}"></i> ${escapeHtml(event.tipo)}</span>
                                <span><i class="fa-solid fa-coins"></i> ${escapeHtml(formatMoney(event.costo_colegiado))}</span>
                                <span><i class="fa-regular fa-clock"></i> ${escapeHtml(`${event.horas} h`)}</span>
                            </div>

                            ${buildResourceLinks(event)}
                        </div>
                    </div>

                    ${actions.length ? `<div class="list-card__actions">${actions.join('')}</div>` : ''}
                </article>
            `;
        }).join('');

        renderAgendaPagination(events.length);
    }

    function renderDateModal(dateIso) {
        const items = getEventsForDate(dateIso);

        if (els.modalFechaTitle) els.modalFechaTitle.textContent = formatLongDate(dateIso);
        if (els.modalFechaCount) els.modalFechaCount.textContent = `${items.length} actividad(es) programada(s)`;

        if (!els.modalFechaList) return;

        if (!items.length) {
            els.modalFechaList.innerHTML = buildEmptyState(
                'No hay actividades para esta fecha',
                'Selecciona otro día o registra una nueva actividad.'
            );
            return;
        }

        els.modalFechaList.innerHTML = items.map((item) => {
            const actions = [];

            if (canEdit) {
                actions.push(`
                    <button type="button" class="btn btn-secondary btn-sm openEditarModal" data-id="${item.ce_id || item.id}">
                        <i class="fa-regular fa-pen-to-square"></i>
                    </button>
                `);
            }

            if (canDelete) {
                actions.push(`
                    <button type="button" class="icon-btn icon-btn--danger openEliminarModal" data-id="${item.ce_id || item.id}" aria-label="Eliminar">
                        <i class="fa-regular fa-trash-can"></i>
                    </button>
                `);
            }

            return `
                <article class="detail-card">
                    <div class="${getLeftBarClass(item.tipo)}"></div>

                    <div class="detail-card__content">
                        <div class="detail-card__top">
                            <div class="detail-card__title-wrap">
                                <div class="detail-card__title">
                                    <i class="${getTypeIcon(item.tipo)}"></i>
                                    <h3>${escapeHtml(item.titulo)}</h3>
                                </div>

                                <span class="status-chip ${getStatusClass(item.estado)}">
                                    ${escapeHtml(item.estado)}
                                </span>
                            </div>

                            ${actions.length ? `<div class="detail-card__actions">${actions.join('')}</div>` : ''}
                        </div>

                        <p class="detail-card__description">${escapeHtml(item.descripcion || 'Sin descripción')}</p>

                        <div class="detail-card__meta">
                            <span><i class="fa-regular fa-clock"></i> ${escapeHtml(`${item.hora_inicio} - ${item.hora_fin}`)}</span>
                            <span><i class="${getTypeIcon(item.tipo)}"></i> ${escapeHtml(item.tipo)}</span>
                            <span><i class="fa-solid fa-user-graduate"></i> Colegiado: ${escapeHtml(formatMoney(item.costo_colegiado))}</span>
                            <span><i class="fa-solid fa-user"></i> Externo: ${escapeHtml(formatMoney(item.costo_externo))}</span>
                            <span><i class="fa-regular fa-clock"></i> ${escapeHtml(`${item.horas} horas`)}</span>
                            <span><i class="fa-solid fa-star"></i> ${escapeHtml(`${item.creditos} créditos`)}</span>
                        </div>

                        ${buildResourceLinks(item)}
                        ${renderAdjuntosDetalle(item)}

                        <div class="detail-card__footer">
                            Fecha: ${escapeHtml(getDateRangeLabel(item))}
                        </div>
                    </div>
                </article>
            `;
        }).join('');
    }

    function refreshUI() {
        sortEvents();
        renderCalendar();
        renderList();

        if (
            els.modalFecha &&
            els.modalFecha.classList.contains('is-open') &&
            state.selectedDate &&
            !isPastDate(state.selectedDate)
        ) {
            renderDateModal(state.selectedDate);
        }
    }

    function switchView(view) {
        state.currentView = view;

        els.switchButtons.forEach((button) => {
            button.classList.toggle('is-active', button.dataset.view === view);
        });

        if (els.calendarPanel) els.calendarPanel.classList.toggle('is-hidden', view !== 'calendario');
        if (els.listPanel) els.listPanel.classList.toggle('is-hidden', view !== 'lista');
    }

    function applyCurrentFilters() {
        state.filters.search = els.searchInput?.value.trim() || '';
        state.filters.type = els.typeFilter?.value || '';
        state.filters.status = '';
        state.currentPage = 1;

        clearActiveStatCards();
        refreshUI();
    }

    function openAgendaUploadModal(mode = 'imagen') {
        agendaUpload.mode = mode;
        agendaUpload.modal?.classList.add('is-open');

        const title = agendaUpload.modal?.querySelector('.agenda-upload-modal__header h3');
        const defaultText = agendaUpload.dropDefault?.querySelector('strong');
        const smallText = agendaUpload.dropDefault?.querySelector('small');

        const isAdjuntos = mode === 'adjuntos' || mode === 'editAdjuntos';

        if (title) {
            title.textContent = isAdjuntos ? 'Subir archivos' : 'Subir imagen';
        }

        if (defaultText) {
            defaultText.textContent = isAdjuntos
                ? 'Selecciona o arrastra tus archivos'
                : 'Selecciona o arrastra tu imagen';
        }

        if (smallText) {
            smallText.textContent = isAdjuntos
                ? 'PDF, JPG, PNG, WEBP, MP4 o documentos · máx. 50 MB'
                : 'PNG, JPG o WEBP · máx. 2 MB';
        }

        document.querySelectorAll('.agenda-media-chip').forEach((chip) => {
            const isAll = (chip.dataset.filter || '') === '';
            chip.classList.toggle('is-active', isAll);
        });

        agendaUpload.mediaGrid?.querySelectorAll('.agenda-media-card').forEach((card) => {
            card.style.display = '';
            card.classList.remove('is-selected');
        });

        agendaUpload.selectedMediaUrl = '';
        agendaUpload.selectedMediaName = '';
        agendaUpload.selectedMediaItems = [];

        if (agendaUpload.mediaCount) {
            agendaUpload.mediaCount.textContent = '0 archivos seleccionados';
        }

        setAgendaUploadState('default');
        document.body.style.overflow = 'hidden';
    }

    function closeAgendaUploadModal() {
        agendaUpload.modal?.classList.remove('is-open');

        const anyOpen = document.querySelector('.modal-backdrop.is-open');
        document.body.style.overflow = anyOpen ? 'hidden' : '';
    }

    function setAgendaUploadState(stateName, filename = '', errorText = '') {
        agendaUpload.dropDefault?.classList.add('is-hidden');
        agendaUpload.dropSuccess?.classList.add('is-hidden');
        agendaUpload.dropError?.classList.add('is-hidden');

        if (stateName === 'success') {
            agendaUpload.dropSuccess?.classList.remove('is-hidden');

            if (agendaUpload.dropFilename) {
                agendaUpload.dropFilename.textContent = filename;
            }

            return;
        }

        if (stateName === 'error') {
            agendaUpload.dropError?.classList.remove('is-hidden');

            if (agendaUpload.dropErrorText) {
                agendaUpload.dropErrorText.textContent = errorText || 'Formato no permitido';
            }

            return;
        }

        agendaUpload.dropDefault?.classList.remove('is-hidden');
    }

    function validateMainImage(file) {
        const allowedTypes = ['image/png', 'image/jpeg', 'image/webp'];
        const maxSize = 2 * 1024 * 1024;

        if (!file) return false;

        if (!allowedTypes.includes(file.type)) {
            setAgendaUploadState('error', '', 'Solo se permite PNG, JPG o WEBP.');
            return false;
        }

        if (file.size > maxSize) {
            setAgendaUploadState('error', '', 'La imagen no debe superar 2 MB.');
            return false;
        }

        return true;
    }

    function setMainImageFromFile(file) {
        if (!validateMainImage(file)) {
            if (els.nuevoImagen) els.nuevoImagen.value = '';
            return;
        }

        const reader = new FileReader();

        reader.onload = (event) => {
            setImagePreview(els.nuevoImagenPreview, event.target.result);
        };

        reader.readAsDataURL(file);

        if (els.nuevoImagenSeleccionada) {
            els.nuevoImagenSeleccionada.value = '';
        }

        agendaUpload.selectedMediaUrl = '';
        agendaUpload.selectedMediaName = '';

        setAgendaUploadState('success', file.name);
    }

    function setMainImageFromMedia(url, name) {
        if (!url) return;

        const rutaLimpia = String(url).replace(/^\/+/, '');
        // La biblioteca multimedia también vive en uploads/ de la raíz compartida.
        const basePath = rutaLimpia.startsWith('uploads/')
            ? getUploadsBase()
            : String(window.basePath || '').replace(/\/+$/, '');
        const finalUrl = /^https?:\/\//i.test(url)
            ? url
            : `${basePath}/${rutaLimpia}`;

        setImagePreview(els.nuevoImagenPreview, finalUrl);

        if (els.nuevoImagenSeleccionada) {
            els.nuevoImagenSeleccionada.value = String(url).replace(/^\/+/, '');
        }

        if (els.nuevoImagen) {
            els.nuevoImagen.value = '';
        }

        agendaUpload.selectedMediaUrl = url;
        agendaUpload.selectedMediaName = name || '';
        setAgendaUploadState('default');
    }

    function bindAgendaUploadModal() {
        document.addEventListener('click', (event) => {
            const imageButton = event.target.closest('#btnAbrirModalImagenAgenda');
            const adjuntosButton = event.target.closest('#btnAbrirModalAdjuntosAgenda');
            const editAdjuntosButton = event.target.closest('#btnAbrirModalAdjuntosEditarAgenda');
            const removeEditAdjunto = event.target.closest('.agenda-attachment-remove--edit');
            const removeNuevoAdjunto = event.target.closest('.agenda-attachment-remove:not(.agenda-attachment-remove--edit)');

            if (imageButton) {
                event.preventDefault();
                event.stopPropagation();
                openAgendaUploadModal('imagen');
                return;
            }

            if (adjuntosButton) {
                event.preventDefault();
                event.stopPropagation();
                openAgendaUploadModal('adjuntos');
                return;
            }

            if (editAdjuntosButton) {
                event.preventDefault();
                event.stopPropagation();
                openAgendaUploadModal('editAdjuntos');
                return;
            }

            if (removeEditAdjunto) {
                event.preventDefault();
                event.stopPropagation();

                const index = Number(removeEditAdjunto.dataset.index);
                const item = editAgendaAdjuntos[index];

                if (!item) return;

                if (item.source === 'db' && Number(item.cea_id || item.id) > 0) {
                    editAdjuntosEliminar.push(Number(item.cea_id || item.id));
                }

                editAgendaAdjuntos.splice(index, 1);
                renderEditAgendaAdjuntos();
                return;
            }

            if (removeNuevoAdjunto) {
                event.preventDefault();
                event.stopPropagation();

                const index = Number(removeNuevoAdjunto.dataset.index);

                if (Number.isNaN(index)) return;

                if (agendaAdjuntos[index]?.preview && agendaAdjuntos[index]?.file) {
                    URL.revokeObjectURL(agendaAdjuntos[index].preview);
                }

                agendaAdjuntos.splice(index, 1);
                renderAgendaAdjuntos();
            }
        });

        agendaUpload.closeBtn?.addEventListener('click', closeAgendaUploadModal);
        agendaUpload.cancelBtn?.addEventListener('click', closeAgendaUploadModal);

        agendaUpload.modal?.addEventListener('click', (event) => {
            if (event.target === agendaUpload.modal) {
                closeAgendaUploadModal();
            }
        });

        agendaUpload.tabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                const selectedTab = tab.dataset.tab;

                agendaUpload.tabs.forEach((item) => {
                    item.classList.toggle('is-active', item === tab);
                });

                agendaUpload.tabComputadora?.classList.toggle('is-active', selectedTab === 'computadora');
                agendaUpload.tabMultimedia?.classList.toggle('is-active', selectedTab === 'multimedia');
            });
        });

        agendaUpload.dropArea?.addEventListener('click', () => {
            if (agendaUpload.mode === 'adjuntos') {
                els.nuevoArchivosAdjuntos?.click();
                return;
            }

            if (agendaUpload.mode === 'editAdjuntos') {
                els.editArchivosAdjuntos?.click();
                return;
            }

            els.nuevoImagen?.click();
        });

        agendaUpload.dropArea?.addEventListener('dragover', (event) => {
            event.preventDefault();
            agendaUpload.dropArea.classList.add('is-dragging');
        });

        agendaUpload.dropArea?.addEventListener('dragleave', () => {
            agendaUpload.dropArea.classList.remove('is-dragging');
        });

        agendaUpload.dropArea?.addEventListener('drop', (event) => {
            event.preventDefault();
            agendaUpload.dropArea.classList.remove('is-dragging');

            const files = event.dataTransfer.files;

            if (!files || !files.length) return;

            if (agendaUpload.mode === 'adjuntos') {
                addAgendaAdjuntos(files);
                setAgendaUploadState('success', `${files.length} archivo(s) agregado(s)`);
                return;
            }

            if (agendaUpload.mode === 'editAdjuntos') {
                addEditAgendaAdjuntos(files);
                setAgendaUploadState('success', `${files.length} archivo(s) agregado(s)`);
                return;
            }

            const file = files[0];
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(file);

            if (els.nuevoImagen) {
                els.nuevoImagen.files = dataTransfer.files;
            }

            setMainImageFromFile(file);
        });

        els.nuevoImagen?.addEventListener('change', function () {
            const file = this.files?.[0];

            if (!file) {
                setAgendaUploadState('default');
                return;
            }

            setMainImageFromFile(file);
        });

        els.nuevoArchivosAdjuntos?.addEventListener('change', function () {
            addAgendaAdjuntos(this.files);

            if (this.files?.length) {
                setAgendaUploadState('success', `${this.files.length} archivo(s) agregado(s)`);
            }

            this.value = '';
        });

        els.editArchivosAdjuntos?.addEventListener('change', function () {
            addEditAgendaAdjuntos(this.files);

            if (this.files?.length) {
                setAgendaUploadState('success', `${this.files.length} archivo(s) agregado(s)`);
            }

            this.value = '';
        });

        agendaUpload.mediaGrid?.addEventListener('click', (event) => {
            const card = event.target.closest('.agenda-media-card');

            if (!card) return;

            const item = {
                med_id: Number(card.dataset.medId || 0),
                url: card.dataset.url || '',
                name: card.dataset.name || card.querySelector('strong')?.textContent?.trim() || 'archivo',
                type: card.dataset.type || 'doc',
                sizeLabel: card.dataset.size || card.querySelector('small')?.textContent?.trim() || '—'
            };

            if (!item.url) return;

            if (agendaUpload.mode === 'imagen') {
                if (item.type !== 'img') {
                    showToast('Para la imagen principal solo puedes seleccionar imágenes.', 'error');
                    return;
                }

                agendaUpload.mediaGrid.querySelectorAll('.agenda-media-card').forEach((cardItem) => {
                    cardItem.classList.remove('is-selected');
                });

                card.classList.add('is-selected');

                agendaUpload.selectedMediaUrl = item.url;
                agendaUpload.selectedMediaName = item.name;
                agendaUpload.selectedMediaItems = [item];

                if (agendaUpload.mediaCount) {
                    agendaUpload.mediaCount.textContent = '1 archivo seleccionado';
                }

                return;
            }

            const alreadySelected = card.classList.contains('is-selected');
            card.classList.toggle('is-selected', !alreadySelected);

            if (alreadySelected) {
                agendaUpload.selectedMediaItems = agendaUpload.selectedMediaItems.filter((selected) => {
                    return Number(selected.med_id) !== Number(item.med_id);
                });
            } else {
                agendaUpload.selectedMediaItems.push(item);
            }

            if (agendaUpload.mediaCount) {
                const count = agendaUpload.selectedMediaItems.length;
                agendaUpload.mediaCount.textContent = `${count} archivo${count === 1 ? '' : 's'} seleccionado${count === 1 ? '' : 's'}`;
            }
        });

        agendaUpload.mediaSearch?.addEventListener('input', function () {
            const query = normalizeText(this.value);

            agendaUpload.mediaGrid?.querySelectorAll('.agenda-media-card').forEach((card) => {
                const name = normalizeText(card.dataset.name || '');
                card.style.display = name.includes(query) ? '' : 'none';
            });
        });

        document.querySelectorAll('.agenda-media-chip').forEach((chip) => {
            chip.addEventListener('click', () => {
                const filter = chip.dataset.filter || '';

                document.querySelectorAll('.agenda-media-chip').forEach((item) => {
                    item.classList.remove('is-active');
                });

                chip.classList.add('is-active');

                agendaUpload.mediaGrid?.querySelectorAll('.agenda-media-card').forEach((card) => {
                    const type = card.dataset.type || '';
                    const isDocument = filter === 'doc' && ['doc', 'pdf'].includes(type);

                    card.style.display = !filter || type === filter || isDocument ? '' : 'none';
                });
            });
        });

        agendaUpload.addBtn?.addEventListener('click', () => {
            if (agendaUpload.mode === 'imagen') {
                if (!agendaUpload.selectedMediaUrl) {
                    showToast('Selecciona una imagen.', 'error');
                    return;
                }

                setMainImageFromMedia(agendaUpload.selectedMediaUrl, agendaUpload.selectedMediaName);
                closeAgendaUploadModal();
                return;
            }

            if (agendaUpload.mode === 'adjuntos') {
                if (!agendaUpload.selectedMediaItems.length) {
                    showToast('Selecciona al menos un archivo.', 'error');
                    return;
                }

                addAgendaAdjuntosDesdeMultimedia(agendaUpload.selectedMediaItems);
                closeAgendaUploadModal();
                return;
            }

            if (agendaUpload.mode === 'editAdjuntos') {
                if (!agendaUpload.selectedMediaItems.length) {
                    showToast('Selecciona al menos un archivo.', 'error');
                    return;
                }

                addEditAgendaAdjuntosDesdeMultimedia(agendaUpload.selectedMediaItems);
                closeAgendaUploadModal();
            }
        });
    }

    function resetNuevoForm() {
        if (els.nuevoCategoriaAgenda) els.nuevoCategoriaAgenda.value = 'E';

        cargarTiposAgendaPorCategoria();

        if (els.nuevoTitulo) els.nuevoTitulo.value = '';
        if (els.nuevoDescripcion) els.nuevoDescripcion.value = '';
        if (els.nuevoFechaInicio) els.nuevoFechaInicio.value = todayIso;
        if (els.nuevoFechaFin) els.nuevoFechaFin.value = todayIso;
        if (els.nuevoHoraInicio) els.nuevoHoraInicio.value = '';
        if (els.nuevoHoraFin) els.nuevoHoraFin.value = '';
        if (els.nuevoCostoColegiado) els.nuevoCostoColegiado.value = '';
        if (els.nuevoCostoExterno) els.nuevoCostoExterno.value = '';
        if (els.nuevoHoras) els.nuevoHoras.value = '';
        if (els.nuevoCreditos) els.nuevoCreditos.value = '';
        if (els.nuevoImagen) els.nuevoImagen.value = '';
        if (els.nuevoArchivosAdjuntos) els.nuevoArchivosAdjuntos.value = '';
        if (els.nuevoArchivo) els.nuevoArchivo.value = '';
        if (els.nuevoEnlace) els.nuevoEnlace.value = '';
        if (els.nuevoEstado) els.nuevoEstado.value = '1';
        if (els.nuevoImagenSeleccionada) els.nuevoImagenSeleccionada.value = '';

        if (els.nuevoAmbiente) {
            els.nuevoAmbiente.value = '';
            renderAmbientePreview('', els.agendaAmbientePreview);
        }

        resetImagePreview(els.nuevoImagenPreview);
        setAgendaUploadState('default');

        agendaAdjuntos.forEach((item) => {
            if (item.preview && item.file) {
                URL.revokeObjectURL(item.preview);
            }
        });

        agendaAdjuntos = [];
        renderAgendaAdjuntos();

        agendaUpload.selectedMediaUrl = '';
        agendaUpload.selectedMediaName = '';
        agendaUpload.selectedMediaItems = [];

        agendaUpload.mediaGrid?.querySelectorAll('.agenda-media-card').forEach((card) => {
            card.classList.remove('is-selected');
        });

        if (agendaUpload.mediaCount) {
            agendaUpload.mediaCount.textContent = '0 archivos seleccionados';
        }
    }

    function bindEvents() {
        els.switchButtons.forEach((button) => {
            button.addEventListener('click', () => switchView(button.dataset.view));
        });

        els.nuevoAmbiente?.addEventListener('change', function () {
            renderAmbientePreview(this.value, els.agendaAmbientePreview);
        });

        els.btnVerMapaAmbiente?.addEventListener('click', openAmbienteMap);

        els.editAmbiente?.addEventListener('change', function () {
            renderAmbientePreview(this.value, els.editAmbientePreview);
        });

        els.btnVerMapaEditAmbiente?.addEventListener('click', () => {
            const ambienteId = els.editAmbiente?.value || '';
            const ambiente = getAmbienteById(ambienteId);

            if (!ambiente) {
                showToast('Selecciona un Ambiente para ver el mapa.', 'error');
                return;
            }

            const mapUrl = ambiente.mapa_url || `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(ambiente.nombre || 'Ambiente')}`;
            window.open(mapUrl, '_blank', 'noopener');
        });

        els.calendarGrid?.addEventListener('click', (event) => {
            const dayButton = event.target.closest('.calendar__day');

            if (!dayButton || dayButton.classList.contains('is-empty')) return;

            const selectedDate = dayButton.dataset.date;

            if (!selectedDate) return;

            state.selectedDate = selectedDate;
            renderCalendar();
            renderDateModal(selectedDate);
            openModal(els.modalFecha);
        });

        els.listTable?.addEventListener('click', (event) => {
            const editButton = event.target.closest('.openEditarModal');
            const deleteButton = event.target.closest('.openEliminarModal');

            if (editButton) openEditModalById(editButton.dataset.id);
            if (deleteButton) openDeleteModalById(deleteButton.dataset.id);
        });

        els.modalFechaList?.addEventListener('click', (event) => {
            const editButton = event.target.closest('.openEditarModal');
            const deleteButton = event.target.closest('.openEliminarModal');

            if (editButton) openEditModalById(editButton.dataset.id);
            if (deleteButton) openDeleteModalById(deleteButton.dataset.id);
        });

        els.openNuevoModal?.addEventListener('click', () => {
            if (!canCreate) return;

            resetNuevoForm();
            mostrarVistaFormulario(els.modalNuevo);
        });

        els.applyFiltersBtn?.addEventListener('click', applyCurrentFilters);

        els.searchInput?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                applyCurrentFilters();
            }
        });

        els.clearBtn?.addEventListener('click', () => {
            if (els.searchInput) {
                els.searchInput.value = '';
                els.searchInput.parentElement?.classList.remove('has-value');
            }

            setTypeFilter('', 'Todas las actividades');
            clearActiveStatCards();

            state.filters.search = '';
            state.filters.type = '';
            state.filters.status = '';
            state.selectedDate = todayIso;
            state.currentYear = today.getFullYear();
            state.currentMonth = today.getMonth();
            state.currentPage = 1;

            closeModal(els.modalFecha);
            refreshUI();
        });

        els.prevBtn?.addEventListener('click', () => {
            state.currentMonth -= 1;

            if (state.currentMonth < 0) {
                state.currentMonth = 11;
                state.currentYear -= 1;
            }

            renderCalendar();
        });

        els.nextBtn?.addEventListener('click', () => {
            state.currentMonth += 1;

            if (state.currentMonth > 11) {
                state.currentMonth = 0;
                state.currentYear += 1;
            }

            renderCalendar();
        });

        els.todayBtn?.addEventListener('click', () => {
            state.currentYear = today.getFullYear();
            state.currentMonth = today.getMonth();
            state.selectedDate = todayIso;

            renderCalendar();
        });

        els.nuevoFechaInicio?.addEventListener('change', function () {
            if (!els.nuevoFechaFin) return;

            els.nuevoFechaFin.min = this.value;

            if (els.nuevoFechaFin.value < this.value) {
                els.nuevoFechaFin.value = this.value;
            }
        });

        els.editFecha?.addEventListener('change', function () {
            if (!els.editFechaFin) return;

            els.editFechaFin.min = this.value;

            if (els.editFechaFin.value < this.value) {
                els.editFechaFin.value = this.value;
            }
        });

        els.btnGuardarNuevo?.addEventListener('click', saveNewEvent);
        els.btnGuardarEditar?.addEventListener('click', saveEditedEvent);
        els.btnConfirmDelete?.addEventListener('click', deleteEvent);

        document.querySelectorAll('[data-close-modal]').forEach((button) => {
            button.addEventListener('click', () => {
                const target = $(button.dataset.closeModal);

                if (target === els.modalNuevo || target === els.modalEditar) {
                    cerrarVistaFormulario(target);
                    return;
                }

                closeModal(target);
            });
        });

        document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
            backdrop.addEventListener('click', (event) => {
                if (event.target === backdrop) {
                    closeModal(backdrop);
                }
            });
        });

        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') return;

            document.querySelectorAll('.modal-backdrop.is-open').forEach((modal) => {
                closeModal(modal);
            });

            closeAgendaUploadModal();
            closeTypeSelect();
        });
    }

    async function saveNewEvent() {
        if (!validateForm('nuevo')) {
            showToast('Corrige los errores antes de guardar.', 'error');
            scrollToFirstError(els.modalNuevo);
            return;
        }

        const defaultHtml = '<i class="fa-solid fa-floppy-disk"></i><span>Guardar</span>';

        setButtonLoading(els.btnGuardarNuevo, true, defaultHtml);

        try {
            await postAgenda(window.agendaRoutes?.guardar, buildNuevoFormData());

            cerrarVistaFormulario(els.modalNuevo);
            showToast('Tu cambio se ha guardado de manera exitosa.', 'success');

            setTimeout(() => {
                window.location.reload();
            }, 1400);
        } catch (error) {
            showToast(error.message, 'error');
        } finally {
            setButtonLoading(els.btnGuardarNuevo, false, defaultHtml);
        }
    }

    async function saveEditedEvent() {
        if (!validateForm('editar')) {
            showToast('Corrige los errores antes de actualizar.', 'error');
            scrollToFirstError(els.modalEditar);
            return;
        }

        const defaultHtml = '<i class="fa-solid fa-floppy-disk"></i><span>Actualizar</span>';

        setButtonLoading(els.btnGuardarEditar, true, defaultHtml);

        try {
            await postAgenda(window.agendaRoutes?.actualizar, buildEditFormData());

            cerrarVistaFormulario(els.modalEditar);
            showToast('Tu cambio se ha guardado de manera exitosa.', 'success');

            setTimeout(() => {
                window.location.reload();
            }, 1400);
        } catch (error) {
            showToast(error.message, 'error');
        } finally {
            setButtonLoading(els.btnGuardarEditar, false, defaultHtml);
        }
    }

    async function deleteEvent() {
        const id = els.deleteId?.value;

        if (!id) {
            showToast('No se encontró la actividad a eliminar.', 'error');
            return;
        }

        const defaultHtml = '<i class="fa-regular fa-trash-can"></i><span>Eliminar</span>';

        setButtonLoading(els.btnConfirmDelete, true, defaultHtml, 'Eliminando...');

        try {
            const formData = new FormData();

            formData.append('ce_id', id);
            formData.append('id', id);

            await postAgenda(window.agendaRoutes?.eliminar, formData);

            closeModal(els.modalEliminar);
            showToast('Tu cambio se ha guardado de manera exitosa.', 'success');

            setTimeout(() => {
                window.location.reload();
            }, 1400);
        } catch (error) {
            showToast(error.message, 'error');
        } finally {
            setButtonLoading(els.btnConfirmDelete, false, defaultHtml);
        }
    }

    function bloquearNumerosNegativos() {
        const campos = [
            els.nuevoCostoColegiado,
            els.nuevoCostoExterno,
            els.nuevoHoras,
            els.nuevoCreditos,
            els.editCostoColegiado,
            els.editCostoExterno,
            els.editHoras,
            els.editCreditos
        ];

        campos.forEach((input) => {
            if (!input) return;

            input.setAttribute('min', '0');

            input.addEventListener('keydown', (event) => {
                if (event.key === '-' || event.key === 'e' || event.key === 'E' || event.key === '+') {
                    event.preventDefault();
                }
            });

            input.addEventListener('input', () => {
                if (input.value === '') return;

                const value = Number(input.value);

                if (Number.isNaN(value) || value < 0) {
                    input.value = '';
                }
            });

            input.addEventListener('paste', (event) => {
                const pastedText = event.clipboardData.getData('text');

                if (pastedText.includes('-') || Number(pastedText) < 0) {
                    event.preventDefault();
                }
            });
        });
    }

    function init() {
        if (!canCreate && els.openNuevoModal) {
            els.openNuevoModal.style.display = 'none';
        }

        resetModalValidation(els.modalNuevo);
        resetModalValidation(els.modalEditar);

        bindInlineValidation('nuevo');
        bindInlineValidation('editar');

        applyMinDateToForms();
        setupCustomSelect();
        setupSearchClear();
        setupStatCards();
        setupClearFilters();

        cargarTiposAgendaPorCategoria();
        bindCategoriaAgenda();
        bindAgendaUploadModal();

        bindEvents();
        initImagePreviews();

        sortEvents();
        switchView('calendario');
        renderCalendar();
        renderList();
        renderAgendaAdjuntos();
        renderEditAgendaAdjuntos();
        bloquearNumerosNegativos();
    }

    init();
}

// Antes: document.addEventListener('DOMContentLoaded', ...) envolviendo
// todo el archivo -- funcionaba en la carga real (el script, al final de
// <body>, corre justo antes de que se dispare DOMContentLoaded), pero al
// re-ejecutarse por la navegación AJAX del sidebar (ver admin-ajax-nav.js)
// ese evento ya había pasado hace rato y no se vuelve a disparar nunca:
// iniciarAgenda() no corría nunca en la segunda visita. Con este chequeo
// se comporta igual en ambos casos.
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciarAgenda);
} else {
    iniciarAgenda();
}
})();
