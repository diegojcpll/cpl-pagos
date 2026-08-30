'use strict';

window.abrirModalDetalle = function (id) {
    const colCard = document.getElementById('colegiaturaDetalleCard');
    const colgCard = document.getElementById('colegiadoDatosCard');
    const documentoBox = document.getElementById('detalleDocumento');

    // Ocultar ambas tarjetas de forma estricta al iniciar
    if (colCard) colCard.style.setProperty('display', 'none', 'important');
    if (colgCard) colgCard.style.setProperty('display', 'none', 'important');

    // Banner de Carga (Feedback visual para latencia Aiven DB)
    let loadingBanner = document.getElementById('detalleLoadingBanner');
    if (!loadingBanner) {
        loadingBanner = document.createElement('div');
        loadingBanner.id = 'detalleLoadingBanner';
        loadingBanner.style.cssText = 'background: #f0f9ff; border: 1px solid #bae6fd; color: #0369a1; padding: 14px 20px; border-radius: 10px; text-align: center; font-weight: 600; font-size: 14px; margin-bottom: 16px; display: flex; align-items: center; justify-content: center; gap: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.02);';
        loadingBanner.innerHTML = '<i class="fa-solid fa-spinner fa-spin" style="font-size: 18px; color: #0284c7;"></i> <span>Cargando datos del trámite desde la base de datos... por favor espere</span>';
        const modalBody = document.querySelector('#detalleTramiteModal .modal__body');
        if (modalBody) modalBody.insertBefore(loadingBanner, modalBody.firstChild);
    } else {
        loadingBanner.style.display = 'flex';
    }

    document.getElementById('detalleId').textContent = id || '-';
    document.getElementById('detalleSolicitante').textContent = 'Cargando datos...';
    document.getElementById('detalleDocumentoIdentidad').textContent = 'Cargando...';
    document.getElementById('detalleDireccion').textContent = 'Cargando...';
    document.getElementById('detalleTitulo').textContent = 'Cargando...';
    document.getElementById('detalleTipo').textContent = 'Cargando...';
    document.getElementById('detalleAsunto').textContent = 'Cargando...';
    document.getElementById('detalleGrupo').textContent = 'Cargando...';
    document.getElementById('detalleEstado').textContent = 'Cargando...';
    document.getElementById('detalleCosto').textContent = 'Cargando...';
    document.getElementById('detalleFechaCreacion').textContent = 'Cargando...';
    document.getElementById('detalleFechaLimite').textContent = 'Cargando...';
    document.getElementById('detalleFechaActualizacion').textContent = 'Cargando...';
    document.getElementById('detalleComentarios').textContent = 'Cargando...';

    if (documentoBox) {
        documentoBox.innerHTML = '<span style="color: #64748b; font-size: 13px;"><i class="fa-solid fa-spinner fa-spin"></i> Obteniendo documentos adjuntos...</span>';
    }

    const modal = document.getElementById('detalleTramiteModal');
    if (modal) modal.hidden = false;

    const basePath = window.basePath || '';
    fetch(`${basePath}/portal-admin/tramites.php?action=obtener_detalle&id=${id}`)
        .then(res => res.json())
        .then(response => {
            if (loadingBanner) loadingBanner.style.display = 'none';

            if (!response.success || !response.data) {
                if (documentoBox) documentoBox.textContent = 'Error al cargar los detalles del trámite.';
                return;
            }

            const tramite = response.data;

            document.getElementById('detalleId').textContent = tramite.id || '-';
            document.getElementById('detalleSolicitante').textContent = tramite.solicitante || '-';
            document.getElementById('detalleDocumentoIdentidad').textContent = tramite.documento_identidad || '-';
            document.getElementById('detalleDireccion').textContent = tramite.direccion || '-';
            document.getElementById('detalleTitulo').textContent = tramite.titulo || '-';
            document.getElementById('detalleTipo').textContent = tramite.tipo_tramite || '-';
            document.getElementById('detalleAsunto').textContent = tramite.asunto || '-';
            document.getElementById('detalleGrupo').textContent = tramite.grupo || '-';
            document.getElementById('detalleEstado').textContent = tramite.estado || '-';
            document.getElementById('detalleCosto').textContent = tramite.costo ? 'S/ ' + tramite.costo : '-';
            document.getElementById('detalleFechaCreacion').textContent = tramite.fecha_creacion_fmt || '-';
            document.getElementById('detalleFechaLimite').textContent = tramite.fecha_limite_fmt || '-';
            document.getElementById('detalleFechaActualizacion').textContent = tramite.fecha_actualizacion_fmt || '-';
            document.getElementById('detalleComentarios').textContent = tramite.comentarios || 'Sin comentarios.';

            // CASO A: Postulante (Colegiatura) -> Mostrar SOLO Detalles de Colegiatura, Ocultar Datos del Colegiado
            if (tramite.es_colegiatura && tramite.colegiatura_detalle && colCard) {
                const cd = tramite.colegiatura_detalle;
                document.getElementById('colEmail').textContent = cd.email || '-';
                document.getElementById('colContacto').textContent = `${cd.celular || '-'} / ${cd.telefono || '-'}`;
                document.getElementById('colUbicacion').textContent = cd.ubicacion || '-';
                document.getElementById('colDireccion').textContent = cd.direccion || '-';
                document.getElementById('colGrado').textContent = cd.grado_academico || '-';
                document.getElementById('colSituacionLaboral').textContent = cd.situacion_laboral || '-';
                document.getElementById('colAseguradora').textContent = cd.aseguradora || '-';
                document.getElementById('colNacionalidad').textContent = cd.nacionalidad || '-';
                document.getElementById('colGenero').textContent = cd.genero || '-';
                document.getElementById('colEstadoCivil').textContent = cd.estado_civil || '-';
                document.getElementById('colHijos').textContent = cd.num_hijos ?? '-';
                document.getElementById('colFecnac').textContent = cd.fecha_nacimiento || '-';
                colCard.style.setProperty('display', 'block', 'important');
                if (colgCard) colgCard.style.setProperty('display', 'none', 'important');
            }
            // CASO B: Colegiado Registrado -> Mostrar SOLO Datos del Colegiado, Ocultar Detalles de Colegiatura
            else if (tramite.colegiado_datos && colgCard) {
                const cg = tramite.colegiado_datos;
                document.getElementById('colgNombre').textContent = cg.solicitante || tramite.solicitante || '-';
                document.getElementById('colgDocumento').textContent = cg.documento || tramite.documento_identidad || '-';
                document.getElementById('colgEmail').textContent = cg.email || '-';
                document.getElementById('colgContacto').textContent = `${cg.celular || '-'} / ${cg.telefono || '-'}`;
                document.getElementById('colgUbicacion').textContent = cg.ubicacion || '-';
                document.getElementById('colgDireccion').textContent = cg.direccion || tramite.direccion || '-';
                colgCard.style.setProperty('display', 'block', 'important');
                if (colCard) colCard.style.setProperty('display', 'none', 'important');
            }
            else {
                if (colCard) colCard.style.setProperty('display', 'none', 'important');
                if (colgCard) colgCard.style.setProperty('display', 'none', 'important');
            }

            // MULTI-FILE ATTACHMENTS RENDERING
            const setRutas = new Set();

            if (tramite.colegiatura_detalle && tramite.colegiatura_detalle.rutas_pdf) {
                String(tramite.colegiatura_detalle.rutas_pdf).split(',').forEach(r => {
                    if (r.trim()) setRutas.add(r.trim());
                });
            }

            if (tramite.archivo_path) {
                let jsonFiles = null;
                try { jsonFiles = JSON.parse(tramite.archivo_path); } catch (e) { jsonFiles = null; }
                const list = Array.isArray(jsonFiles) ? jsonFiles : String(tramite.archivo_path).split(',');
                list.forEach(r => {
                    if (String(r).trim()) setRutas.add(String(r).trim());
                });
            }

            const archivos = Array.from(setRutas);

            if (archivos.length > 0) {
                let htmlArchivos = '';
                archivos.forEach((path, idx) => {
                    const url = `${basePath}/${String(path).replace(/^\/+/, '')}`;
                    const filename = path.split('/').pop();
                    htmlArchivos += `
                        <a href="${url}" target="_blank" class="tramite-document-link" style="display: inline-flex; align-items: center; gap: 8px; background: #f8fafc; border: 1px solid #cbd5e1; padding: 10px 16px; border-radius: 8px; text-decoration: none; color: #0f172a; font-weight: 600; font-size: 13px;">
                            <i class="fa-regular fa-file-pdf" style="color: #dc2626; font-size: 20px;"></i>
                            <!--<span>Ver documento #${idx + 1} (${filename})</span>-->
                            <span>Ver documento #${idx + 1}</span>
                        </a>
                    `;
                });
                if (documentoBox) documentoBox.innerHTML = htmlArchivos;
            } else {
                if (documentoBox) documentoBox.textContent = 'Sin documento adjunto.';
            }
        })
        .catch(err => {
            console.error(err);
            if (loadingBanner) loadingBanner.style.display = 'none';
            if (documentoBox) documentoBox.textContent = 'Error al cargar información del servidor.';
        });
};

window.cerrarModalDetalle = function () {
    const modal = document.getElementById('detalleTramiteModal');
    if (modal) modal.hidden = true;
};

window.abrirModalAccion = function (accion, id, titulo) {
    document.querySelectorAll('.actions-menu__dropdown').forEach(menu => {
        menu.classList.remove('is-open');
    });

    const modal = document.getElementById('accionTramiteModal');
    const accionInput = document.getElementById('accionTipo');
    const idInput = document.getElementById('accionTraId');
    const title = document.getElementById('accionTitulo');
    const subtitle = document.getElementById('accionSubtitulo');
    const submitBtn = document.getElementById('accionSubmitBtn');
    const comentario = document.getElementById('accionComentario');

    if (!modal || !accionInput || !idInput || !title || !subtitle || !submitBtn || !comentario) {
        return;
    }

    accionInput.value = accion;
    idInput.value = id;
    comentario.value = '';

    if (accion === 'aceptar') {
        title.textContent = 'Aceptar trámite';
        subtitle.textContent = 'Se aprobará el trámite: ' + titulo;
        submitBtn.textContent = 'Aceptar';
    }

    if (accion === 'rechazar') {
        title.textContent = 'Rechazar trámite';
        subtitle.textContent = 'Se rechazará el trámite: ' + titulo;
        submitBtn.textContent = 'Rechazar';
    }

    if (accion === 'observar') {
        title.textContent = 'Enviar observación';
        subtitle.textContent = 'Se registrará una observación para: ' + titulo;
        submitBtn.textContent = 'Enviar observación';
    }

    modal.hidden = false;
};
