// Escapa texto antes de meterlo en innerHTML (evita XSS almacenado).
function escaparTextoBolsa(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

(function () {
'use strict';
function iniciarBolsaLaboralPrincipal() {
    const body = document.body;

    const detalleModal = document.getElementById('detalleOfertaModal');
    const deleteModal = document.getElementById('modalEliminarOferta');
    const vistaListaOfertas = document.getElementById('vistaListaOfertas');
    const vistaFormularioOferta = document.getElementById('vistaFormularioOferta');

    const abrirNuevaOferta = document.getElementById('abrirNuevaOferta');
    const btnEditarDesdeDetalle = document.getElementById('btnEditarDesdeDetalle');
    const btnIrOferta = document.getElementById('btnIrOferta');

    const modalTitulo = document.getElementById('modalTitulo');
    const modalEmpresa = document.getElementById('modalEmpresa');
    const modalCategoria = document.getElementById('modalCategoria');
    const modalUbicacion = document.getElementById('modalUbicacion');
    const modalModalidad = document.getElementById('modalModalidad');
    const modalJornada = document.getElementById('modalJornada');
    const modalDescripcion = document.getElementById('modalDescripcion');
    const modalRequisitos = document.getElementById('modalRequisitos');
    const modalHabilidades = document.getElementById('modalHabilidades');
    const detalleLogoWrapper = document.getElementById('detalleLogoWrapper');

    const formOferta = document.getElementById('formOferta');
    const accionOferta = document.getElementById('accionOferta');
    const ofertaId = document.getElementById('ofertaId');
    const logoActual = document.getElementById('logoActual');
    const archivoPdfActual = document.getElementById('archivoPdfActual');

    // CAMPOS NUEVOS: OPORTUNIDAD_LABORAL
    const olNombre = document.getElementById('ol_nombre');
    const olUbicacion = document.getElementById('ol_ubicacion');
    const olTipo = document.getElementById('ol_tipo');
    const olEnlace = document.getElementById('ol_enlace');
    const olFechaFinalizacion = document.getElementById('ol_fecha_finalizacion');
    const olDestacado = document.getElementById('ol_destacado');
    const olEstado = document.getElementById('ol_estado');
    const olDescripcion = document.getElementById('ol_descripcion');
    const olArchivo = document.getElementById('ol_archivo');

    const tituloModalFormulario = document.getElementById('tituloModalFormulario');
    const textoSubmitOferta = document.getElementById('textoSubmitOferta');

    const logoInput = document.getElementById('logoInput');
    const logoPreview = document.getElementById('logoPreview');

    const bolsaPdfTitle = document.getElementById('bolsa-pdf-title');
    const bolsaPdfText = document.getElementById('bolsa-pdf-text');

    const ofertaIdEliminar = document.getElementById('ofertaIdEliminar');
    const textoEliminarOferta = document.getElementById('textoEliminarOferta');

    const flashToast = document.getElementById('flashToast');

    const formFiltros = document.getElementById('formFiltros');
    const inputBusqueda = document.getElementById('inputBusqueda');
    const selectEstado = document.getElementById('selectEstado');
    const selectTipo = document.getElementById('selectTipo');

    let ofertaDetalleActual = null;

    function parseJSON(value) {
        try {
            return JSON.parse(value);
        } catch {
            return null;
        }
    }

    function normalizarValor(valor) {
        return String(valor || '').trim();
    }
    function mostrarToastBolsa(tipo = 'success', mensaje = 'Tu cambio se ha guardado de manera exitosa.') {
        let toast = document.getElementById('flashToast');

        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'flashToast';
            document.body.appendChild(toast);
        }

        const config = {
            success: {
                title: '¡Éxito!',
                icon: 'fa-solid fa-circle-check',
                className: 'bolsa-toast-ics bolsa-toast-ics--success',
                buttonText: 'Aceptar',
                buttonIcon: 'fa-solid fa-check'
            },
            error: {
                title: '¡Cuidado!',
                icon: 'fa-solid fa-triangle-exclamation',
                className: 'bolsa-toast-ics bolsa-toast-ics--error',
                buttonText: 'Aceptar',
                buttonIcon: 'fa-solid fa-xmark'
            }
        };

        const current = config[tipo] || config.success;

        toast.className = current.className;
        toast.innerHTML = `
        <div class="bolsa-toast-ics__icon">
            <i class="${current.icon}"></i>
        </div>

        <div class="bolsa-toast-ics__content">
            <p class="bolsa-toast-ics__title">${current.title}</p>
            <p class="bolsa-toast-ics__message">${escaparTextoBolsa(mensaje)}</p>

            <button type="button" class="bolsa-toast-ics__button">
                <i class="${current.buttonIcon}"></i>
                ${current.buttonText}
            </button>
        </div>
    `;

        toast.querySelector('.bolsa-toast-ics__button')?.addEventListener('click', () => {
            toast.classList.remove('is-visible');
        });

        requestAnimationFrame(() => {
            toast.classList.add('is-visible');
        });

        clearTimeout(toast.timer);

        toast.timer = setTimeout(() => {
            toast.classList.remove('is-visible');
        }, 2600);
    }
    function normalizarUrl(url) {
        const valor = normalizarValor(url);

        if (!valor || valor === '#') {
            return '';
        }

        if (/^https?:\/\//i.test(valor)) {
            return valor;
        }

        return `https://${valor}`;
    }

    function valorCampo(oferta, claves, fallback = '') {
        for (const clave of claves) {
            if (
                oferta &&
                oferta[clave] !== undefined &&
                oferta[clave] !== null &&
                oferta[clave] !== ''
            ) {
                return oferta[clave];
            }
        }

        return fallback;
    }

    function estadoNumero(oferta) {
        const valor = valorCampo(oferta, ['ol_estado', 'estado_num'], '');

        if (String(valor) === '1') {
            return 1;
        }

        if (String(valor) === '0') {
            return 0;
        }

        const texto = String(valorCampo(oferta, ['estado'], 'Activa')).toLowerCase();

        return texto === 'activa' ? 1 : 0;
    }

    function formatearFechaParaInput(fecha) {
        const valor = normalizarValor(fecha);

        if (!valor) {
            return '';
        }

        // Si viene como YYYY-MM-DD
        if (/^\d{4}-\d{2}-\d{2}$/.test(valor)) {
            return valor;
        }

        // Si viene como YYYY-MM-DD HH:mm:ss
        if (/^\d{4}-\d{2}-\d{2}\s/.test(valor)) {
            return valor.substring(0, 10);
        }

        // Si viene como YYYY-MM-DDTHH:mm
        if (/^\d{4}-\d{2}-\d{2}T/.test(valor)) {
            return valor.substring(0, 10);
        }

        // Si viene como DD/MM/YYYY
        if (/^\d{2}\/\d{2}\/\d{4}$/.test(valor)) {
            const [dia, mes, anio] = valor.split('/');
            return `${anio}-${mes}-${dia}`;
        }

        return '';
    }
    function estaAbierto(modal) {
        return modal && modal.classList.contains('is-open');
    }

    function actualizarOverflowBody() {
        const abierto = estaAbierto(detalleModal) || estaAbierto(deleteModal);
        body.style.overflow = abierto ? 'hidden' : '';
    }

    function abrirModal(modal) {
        if (!modal) return;

        modal.classList.add('is-open');
        actualizarOverflowBody();
    }

    function cerrarModal(modal) {
        if (!modal) return;

        modal.classList.remove('is-open');
        actualizarOverflowBody();
    }

    function mostrarVistaFormularioOferta() {
        if (!vistaListaOfertas || !vistaFormularioOferta) return;

        vistaListaOfertas.hidden = true;
        vistaFormularioOferta.hidden = false;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function cerrarVistaFormularioOferta() {
        if (!vistaListaOfertas || !vistaFormularioOferta) return;

        vistaFormularioOferta.hidden = true;
        vistaListaOfertas.hidden = false;
    }
    function limpiarErrores() {
        if (!formOferta) return;

        formOferta.querySelectorAll('.is-invalid').forEach((campo) => {
            campo.classList.remove('is-invalid');
        });

        formOferta.querySelectorAll('.field-error').forEach((error) => {
            error.textContent = '';
            error.classList.remove('is-visible');
        });
    }
    function mostrarError(idCampo, mensaje) {
        const campo = document.getElementById(idCampo);

        const error = formOferta?.querySelector(`[data-error-for="${idCampo}"]`);

        if (campo) {
            campo.classList.add('is-invalid');
        }

        if (error) {
            error.textContent = mensaje;
            error.classList.add('is-visible');
        }
    }

    function resetLogoPreview() {
        if (!logoPreview) return;

        logoPreview.classList.remove('logo-preview--has-image');

        logoPreview.innerHTML = `
        <i class="fa-regular fa-image"></i>
        <p>
            <span>Selecciona</span> o arrastra tu imagen
        </p>
        <small>PNG, JPG o WEBP · máx. 2 MB</small>
    `;
    }
    function renderLogoPreview(src) {
        if (!logoPreview) return;

        if (!src) {
            resetLogoPreview();
            return;
        }

        logoPreview.innerHTML = '';

        logoPreview.classList.add('logo-preview--has-image');

        const img = document.createElement('img');
        img.src = src;
        img.alt = 'Vista previa de la imagen';

        const btnEliminar = document.createElement('button');
        btnEliminar.type = 'button';
        btnEliminar.className = 'logo-preview__delete';
        btnEliminar.title = 'Eliminar imagen';
        btnEliminar.innerHTML = '<i class="fa-regular fa-trash-can"></i>';

        btnEliminar.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();

            if (logoInput) {
                logoInput.value = '';
            }

            if (logoActual) {
                logoActual.value = '';
            }

            resetLogoPreview();
        });

        logoPreview.appendChild(img);
        logoPreview.appendChild(btnEliminar);
    }

    function resetPdfPreview() {
        if (bolsaPdfTitle) {
            bolsaPdfTitle.textContent = 'Selecciona o arrastra tu archivo';
        }

        if (bolsaPdfText) {
            bolsaPdfText.textContent = 'PDF · máx. 10 MB';
        }
    }

    function renderPdfPreview(nombreArchivo) {
        if (bolsaPdfTitle) {
            bolsaPdfTitle.textContent = nombreArchivo || 'PDF cargado';
        }

        if (bolsaPdfText) {
            bolsaPdfText.textContent = 'Archivo PDF seleccionado';
        }
    }

    window.previewBolsaPdf = function (input) {
        const archivo = input?.files?.[0];

        if (!archivo) {
            resetPdfPreview();
            return;
        }

        renderPdfPreview(archivo.name);
    };

    function resetFormulario() {
        if (!formOferta) return;

        formOferta.reset();
        limpiarErrores();

        if (accionOferta) accionOferta.value = 'crear_oferta';
        if (ofertaId) ofertaId.value = '';
        if (logoActual) logoActual.value = '';
        if (archivoPdfActual) archivoPdfActual.value = '';

        if (tituloModalFormulario) {
            tituloModalFormulario.textContent = 'Nueva oferta laboral';
        }

        if (textoSubmitOferta) {
            textoSubmitOferta.textContent = 'Guardar';
        }

        if (olNombre) olNombre.value = '';
        if (olUbicacion) olUbicacion.value = '';
        if (olTipo) olTipo.value = 'Tiempo Completo';
        if (olEnlace) olEnlace.value = '';
        if (olFechaFinalizacion) olFechaFinalizacion.value = '';
        if (olDestacado) olDestacado.checked = false;
        if (olEstado) olEstado.checked = true;
        if (olDescripcion) olDescripcion.value = '';
        if (olArchivo) olArchivo.value = '';
        if (logoInput) logoInput.value = '';

        resetLogoPreview();
        resetPdfPreview();
    }

    function cargarFormulario(oferta) {
        resetFormulario();

        const id = valorCampo(oferta, ['ol_id', 'id'], '');
        const nombre = valorCampo(oferta, ['ol_nombre', 'titulo'], '');
        const ubicacion = valorCampo(oferta, ['ol_ubicacion', 'ubicacion'], '');
        const tipo = valorCampo(oferta, ['ol_tipo', 'tipo', 'modalidad'], 'Tiempo Completo');
        const enlace = valorCampo(oferta, ['ol_enlace', 'url_oficial', 'enlace'], '');
        const descripcion = valorCampo(oferta, ['ol_descripcion', 'descripcion'], '');
        const imagen = valorCampo(oferta, ['ol_imagen', 'imagen', 'logo'], '');
        const imagenUrl = valorCampo(oferta, ['logo_url', 'imagen_url', 'ol_imagen_url'], '');
        const archivo = valorCampo(oferta, ['ol_archivo', 'archivo_pdf'], '');
        const fechaFinalizacion = valorCampo(oferta, ['ol_fecha_finalizacion', 'fecha_finalizacion'], '');

        if (accionOferta) accionOferta.value = 'editar_oferta';
        if (ofertaId) ofertaId.value = id;
        if (logoActual) logoActual.value = imagen;
        if (archivoPdfActual) archivoPdfActual.value = archivo;

        if (tituloModalFormulario) {
            tituloModalFormulario.textContent = 'Editar oferta laboral';
        }

        if (textoSubmitOferta) {
            textoSubmitOferta.textContent = 'Actualizar';
        }

        if (olNombre) olNombre.value = nombre;
        if (olUbicacion) olUbicacion.value = ubicacion;
        if (olTipo) olTipo.value = tipo;
        if (olEnlace) olEnlace.value = enlace === '#' ? '' : enlace;
        if (olDescripcion) olDescripcion.value = descripcion;

        if (olFechaFinalizacion) {
            olFechaFinalizacion.value = formatearFechaParaInput(fechaFinalizacion);
        }

        if (olDestacado) {
            olDestacado.checked = String(valorCampo(oferta, ['ol_destacado', 'destacado'], 0)) === '1';
        }

        if (olEstado) {
            olEstado.checked = estadoNumero(oferta) === 1;
        }

        if (imagenUrl) {
            renderLogoPreview(imagenUrl);
        } else if (imagen) {
            // La imagen vive en assets/uploads/ de la raíz del dominio principal.
            const principal = window.__MAIN_SITE_URL || window.basePath || '';
            renderLogoPreview(`${principal}/${window.cplRutaMedia(String(imagen)).replace(/^\/+/, '')}`);
        }

        if (archivo) {
            renderPdfPreview(String(archivo).split('/').pop());
        }
    }

    function poblarDetalle(oferta) {
        ofertaDetalleActual = oferta;

        const nombre = valorCampo(oferta, ['ol_nombre', 'titulo'], '');
        const ubicacion = valorCampo(oferta, ['ol_ubicacion', 'ubicacion'], '');
        const tipo = valorCampo(oferta, ['ol_tipo', 'tipo', 'modalidad'], '');
        const descripcion = valorCampo(oferta, ['ol_descripcion', 'descripcion'], '');
        const enlace = valorCampo(oferta, ['ol_enlace', 'url_oficial', 'enlace'], '');
        const imagenUrl = valorCampo(oferta, ['logo_url', 'imagen_url', 'ol_imagen_url'], '');

        if (modalTitulo) {
            modalTitulo.textContent = nombre;
        }

        if (modalEmpresa) {
            modalEmpresa.textContent = tipo || 'Oportunidad laboral';
        }

        if (modalCategoria) {
            modalCategoria.textContent = valorCampo(oferta, ['estado'], '');
        }

        if (modalUbicacion) {
            modalUbicacion.innerHTML = `<i class="fa-solid fa-location-dot"></i> ${escaparTextoBolsa(ubicacion || 'Sin ubicación')}`;
        }

        if (modalModalidad) {
            modalModalidad.innerHTML = `<i class="fa-regular fa-building"></i> ${escaparTextoBolsa(tipo || 'Sin tipo')}`;
        }

        if (modalJornada) {
            modalJornada.textContent = '';
        }

        if (modalDescripcion) {
            modalDescripcion.textContent = descripcion;
        }

        if (modalRequisitos) {
            modalRequisitos.innerHTML = '<li>No se registraron requisitos.</li>';
        }

        if (modalHabilidades) {
            modalHabilidades.innerHTML = '<span class="oferta-tag">Sin habilidades</span>';
        }

        if (detalleLogoWrapper) {
            detalleLogoWrapper.innerHTML = '';

            if (imagenUrl) {
                const img = document.createElement('img');
                img.src = imagenUrl;
                img.alt = `Imagen de ${nombre || 'oportunidad'}`;
                detalleLogoWrapper.appendChild(img);
            } else {
                detalleLogoWrapper.innerHTML = '<i class="fa-regular fa-image"></i>';
            }
        }

        if (btnIrOferta) {
            const urlFinal = normalizarUrl(enlace);

            btnIrOferta.classList.toggle('is-hidden', !urlFinal);

            if (urlFinal) {
                btnIrOferta.href = urlFinal;
                btnIrOferta.setAttribute('target', '_blank');
                btnIrOferta.setAttribute('rel', 'noopener noreferrer');
            } else {
                btnIrOferta.href = '#';
                btnIrOferta.removeAttribute('target');
                btnIrOferta.removeAttribute('rel');
            }
        }
    }
    function validarFormulario() {
        limpiarErrores();

        let valido = true;

        const accion = accionOferta?.value || 'crear_oferta';

        const nombre = normalizarValor(olNombre?.value);
        const ubicacion = normalizarValor(olUbicacion?.value);
        const tipo = normalizarValor(olTipo?.value);
        const enlace = normalizarValor(olEnlace?.value);
        const fechaFinalizacion = normalizarValor(olFechaFinalizacion?.value);
        const descripcion = normalizarValor(olDescripcion?.value);

        const imagenArchivo = logoInput?.files?.[0] || null;
        const pdfArchivo = olArchivo?.files?.[0] || null;

        /* const tieneLogoActual = normalizarValor(logoActual?.value) !== '';
         const tienePdfActual = normalizarValor(archivoPdfActual?.value) !== '';*/

        const textoRegex = /^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s.,:;()\-\/]+$/;
        const patronUrl = /^https?:\/\/[^\s/$.?#].[^\s]*$/i;

        if (!nombre) {
            mostrarError('ol_nombre', 'El nombre de la oferta es obligatorio.');
            valido = false;
        } else if (nombre.length < 3) {
            mostrarError('ol_nombre', 'El nombre debe tener al menos 3 caracteres.');
            valido = false;
        } else if (!textoRegex.test(nombre)) {
            mostrarError('ol_nombre', 'Este campo no admite caracteres numéricos o especiales.');
            valido = false;
        }

        if (!ubicacion) {
            mostrarError('ol_ubicacion', 'La ubicación es obligatoria.');
            valido = false;
        } else if (ubicacion.length < 3) {
            mostrarError('ol_ubicacion', 'La ubicación debe tener al menos 3 caracteres.');
            valido = false;
        }

        if (!tipo) {
            mostrarError('ol_tipo', 'El tipo de oferta es obligatorio.');
            valido = false;
        }

        if (!enlace) {
            mostrarError('ol_enlace', 'El enlace oficial es obligatorio.');
            valido = false;
        } else {
            const urlNormalizada = normalizarUrl(enlace);

            if (!patronUrl.test(urlNormalizada)) {
                mostrarError('ol_enlace', 'Ingresa una URL válida. Ejemplo: https://empresa.com/oferta');
                valido = false;
            } else {
                olEnlace.value = urlNormalizada;
            }
        }

        if (!fechaFinalizacion) {
            mostrarError('ol_fecha_finalizacion', 'La fecha de finalización es obligatoria.');
            valido = false;
        }

        if (!descripcion) {
            mostrarError('ol_descripcion', 'La descripción es obligatoria.');
            valido = false;
        } else if (descripcion.length < 10) {
            mostrarError('ol_descripcion', 'La descripción debe tener al menos 10 caracteres.');
            valido = false;
        }

        /*
            Logo obligatorio solo al crear.
            En editar no es obligatorio si ya existe logoActual.
        */
        if (accion === 'crear_oferta' && !imagenArchivo) {
            mostrarError('logoInput', 'La imagen de la oferta es obligatoria.');
            valido = false;
        }

        /* if (accion === 'editar_oferta' && !imagenArchivo && !tieneLogoActual) {
             mostrarError('logoInput', 'La imagen de la oferta es obligatoria.');
             valido = false;
         }*/

        if (imagenArchivo) {
            const tiposImagenPermitidos = ['image/png', 'image/jpeg', 'image/webp'];

            if (!tiposImagenPermitidos.includes(imagenArchivo.type)) {
                mostrarError('logoInput', 'La imagen debe ser PNG, JPG o WEBP.');
                valido = false;
            } else if (imagenArchivo.size > 2 * 1024 * 1024) {
                mostrarError('logoInput', 'La imagen no debe superar los 2 MB.');
                valido = false;
            }
        }

        /*
            PDF obligatorio solo al crear.
            En editar no es obligatorio si ya existe archivoPdfActual.
        */
        /*if (accion === 'crear_oferta' && !pdfArchivo) {
            mostrarError('ol_archivo', 'El archivo PDF de la oferta es obligatorio.');
            valido = false;
        }*/

        /*if (accion === 'editar_oferta' && !pdfArchivo && !tienePdfActual) {
            mostrarError('ol_archivo', 'El archivo PDF de la oferta es obligatorio.');
            valido = false;
        }*/

        if (pdfArchivo) {
            if (pdfArchivo.type !== 'application/pdf') {
                mostrarError('ol_archivo', 'Solo se permite subir archivos PDF.');
                valido = false;
            } else if (pdfArchivo.size > 50 * 1024 * 1024) {
                mostrarError('ol_archivo', 'El PDF no debe superar los 50 MB.');
                valido = false;
            }
        }

        if (!valido) {
            const primerError = formOferta?.querySelector('.is-invalid');

            if (primerError) {
                primerError.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });

                setTimeout(() => {
                    primerError.focus?.();
                }, 250);
            }
        }

        return valido;
    }

    if (selectEstado) {
        selectEstado.addEventListener('change', function () {
            formFiltros?.submit();
        });
    }

    if (selectTipo) {
        selectTipo.addEventListener('change', function () {
            formFiltros?.submit();
        });
    }

    if (inputBusqueda) {
        inputBusqueda.addEventListener('keydown', function (event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                formFiltros?.submit();
            }
        });
    }

    // Los filtros de esta página (búsqueda, estado, tipo) viajan por GET y
    // recalculan el listado + la paginación en el servidor, así que "Limpiar"
    // simplemente recarga la página sin query string en vez de manipular el
    // DOM (a diferencia de las páginas de mantenimiento, que filtran 100% en
    // el cliente).
    const btnLimpiarFiltrosBolsa = document.getElementById('btnLimpiarFiltrosBolsa');

    if (btnLimpiarFiltrosBolsa) {
        btnLimpiarFiltrosBolsa.addEventListener('click', function () {
            window.location.href = window.location.pathname;
        });
    }

    document.querySelectorAll('.js-ver-oferta').forEach((boton) => {
        boton.addEventListener('click', function () {
            const oferta = parseJSON(this.getAttribute('data-oferta'));

            if (!oferta) return;

            poblarDetalle(oferta);
            abrirModal(detalleModal);
        });
    });

    document.querySelectorAll('.js-editar-oferta').forEach((boton) => {
        boton.addEventListener('click', function () {
            const oferta = parseJSON(this.getAttribute('data-oferta'));

            if (!oferta) return;

            cargarFormulario(oferta);
            mostrarVistaFormularioOferta();
        });
    });

    document.querySelectorAll('.js-eliminar-oferta').forEach((boton) => {
        boton.addEventListener('click', function () {
            const id = this.dataset.id || '';
            const tituloOferta = this.dataset.titulo || 'esta oferta';

            if (ofertaIdEliminar) {
                ofertaIdEliminar.value = id;
            }

            if (textoEliminarOferta) {
                textoEliminarOferta.textContent = `¿Seguro que deseas eliminar la oferta "${tituloOferta}"? Esta acción no se puede deshacer.`;
            }

            abrirModal(deleteModal);
        });
    });

    if (abrirNuevaOferta) {
        abrirNuevaOferta.addEventListener('click', function (event) {
            event.preventDefault();
            resetFormulario();
            mostrarVistaFormularioOferta();
        });
    }

    if (btnEditarDesdeDetalle) {
        btnEditarDesdeDetalle.addEventListener('click', function () {
            if (!ofertaDetalleActual) return;

            cerrarModal(detalleModal);
            cargarFormulario(ofertaDetalleActual);
            mostrarVistaFormularioOferta();
        });
    }

    if (logoInput) {
        logoInput.addEventListener('change', function () {
            const archivo = this.files[0];

            if (!archivo) {
                const ruta = logoActual?.value || '';

                if (ruta) {
                    const principal = window.__MAIN_SITE_URL || window.basePath || '';
                    renderLogoPreview(`${principal}/${window.cplRutaMedia(String(ruta)).replace(/^\/+/, '')}`);
                } else {
                    resetLogoPreview();
                }

                return;
            }

            const lector = new FileReader();

            lector.onload = function (event) {
                renderLogoPreview(event.target.result);
            };

            lector.readAsDataURL(archivo);
        });
    }

    document.querySelectorAll('[data-close-modal]').forEach((boton) => {
        boton.addEventListener('click', function () {
            const modal = document.getElementById(this.dataset.closeModal);
            cerrarModal(modal);
        });
    });

    document.getElementById('btnVolverListaOferta')?.addEventListener('click', cerrarVistaFormularioOferta);

    [detalleModal, deleteModal].forEach((modal) => {
        if (!modal) return;

        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                cerrarModal(modal);
            }
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') return;

        if (estaAbierto(deleteModal)) {
            cerrarModal(deleteModal);
            return;
        }

        if (estaAbierto(detalleModal)) {
            cerrarModal(detalleModal);
        }
    });

    if (flashToast) {
        const tipo = flashToast.dataset.type || 'success';
        const mensaje = flashToast.dataset.message || flashToast.textContent.trim() || 'Tu cambio se ha guardado de manera exitosa.';

        mostrarToastBolsa(tipo, mensaje);
    }

    const btnCancelarOferta = document.querySelector('.js-cancelar-oferta');
    const btnGuardarOferta = document.querySelector('.js-guardar-oferta');

    if (btnCancelarOferta) {
        btnCancelarOferta.addEventListener('click', function () {
            cerrarVistaFormularioOferta();
        });
    }

    if (formOferta) {
        formOferta.addEventListener('submit', function (event) {
            try {
                if (!validarFormulario()) {
                    event.preventDefault();
                    return;
                }

                if (btnGuardarOferta) {
                    btnGuardarOferta.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Guardando...';
                    setTimeout(() => {
                        btnGuardarOferta.disabled = true;
                    }, 10);
                }
            } catch (err) {
                console.error("Error during form validation:", err);
                mostrarToastBolsa('error', 'Ocurrió un error al validar el formulario. Intenta nuevamente.');
                event.preventDefault();
            }
        });
    }

    // Zona de subida del PDF de la oferta (antes onclick/onchange inline).
    const zonaOlArchivo = document.getElementById('zone-ol-archivo');
    if (zonaOlArchivo && olArchivo) {
        zonaOlArchivo.addEventListener('click', () => olArchivo.click());
        olArchivo.addEventListener('change', function () { previewBolsaPdf(this); });
    }
}

const logoDropZone = document.getElementById('logoDropZone');
const logoInputGlobal = document.getElementById('logoInput');

if (logoDropZone && logoInputGlobal) {
    logoDropZone.addEventListener('click', () => {
        logoInputGlobal.click();
    });

    /*
     * El texto de la zona ("Selecciona o arrastra tu imagen") prometía
     * arrastrar-y-soltar, pero antes no había ningún listener de
     * drag&drop — solo funcionaba el click. Al soltar el archivo se
     * asigna al input real y se dispara 'change' para reutilizar la
     * misma vista previa/validación que ya existe para la selección
     * manual, en vez de duplicar esa lógica aquí.
     */
    ['dragenter', 'dragover'].forEach((tipoEvento) => {
        logoDropZone.addEventListener(tipoEvento, (evento) => {
            evento.preventDefault();
            evento.stopPropagation();
            logoDropZone.classList.add('is-dragover');
        });
    });

    ['dragleave', 'dragend'].forEach((tipoEvento) => {
        logoDropZone.addEventListener(tipoEvento, (evento) => {
            evento.preventDefault();
            evento.stopPropagation();
            logoDropZone.classList.remove('is-dragover');
        });
    });

    logoDropZone.addEventListener('drop', (evento) => {
        evento.preventDefault();
        evento.stopPropagation();
        logoDropZone.classList.remove('is-dragover');

        const archivo = evento.dataTransfer?.files?.[0];

        if (!archivo) {
            return;
        }

        const transferencia = new DataTransfer();
        transferencia.items.add(archivo);
        logoInputGlobal.files = transferencia.files;

        logoInputGlobal.dispatchEvent(new Event('change', { bubbles: true }));
    });
}
function activarLimpiezaErroresEnTiempoReal() {
    if (!formOferta) return;

    formOferta.querySelectorAll('input, select, textarea').forEach((campo) => {
        const limpiarCampo = () => {
            campo.classList.remove('is-invalid');

            const error = formOferta.querySelector(`[data-error-for="${campo.id}"]`);

            if (error) {
                error.textContent = '';
                error.classList.remove('is-visible');
            }
        };

        campo.addEventListener('input', limpiarCampo);
        campo.addEventListener('change', limpiarCampo);
    });
}
activarLimpiezaErroresEnTiempoReal();

function iniciarBolsaLaboralBusqueda() {
    const inputBusqueda = document.getElementById('inputBusqueda');
    const btnLimpiarBusqueda = document.getElementById('btnLimpiarBusqueda');
    const bolsaSearch = document.querySelector('.bolsa-search');
    const resultadoTexto = document.querySelector('.bolsa-resultados-info');

    function normalizarTexto(texto) {
        return String(texto || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .trim();
    }

    function filtrarOfertasDinamico() {
        const termino = normalizarTexto(inputBusqueda?.value || '');
        const cards = document.querySelectorAll('.oferta-card');
        let visibles = 0;

        if (bolsaSearch) {
            bolsaSearch.classList.toggle('has-value', termino.length > 0);
        }

        cards.forEach((card) => {
            const textoCard = normalizarTexto(card.textContent);
            const coincide = termino === '' || textoCard.includes(termino);

            card.style.display = coincide ? '' : 'none';

            if (coincide) {
                visibles++;
            }
        });

        if (resultadoTexto) {
            if (termino === '') {
                resultadoTexto.innerHTML = `<i class="fa-solid fa-circle-info"></i> Se encontraron <strong>${visibles}</strong> resultado(s).`;
            } else {
                resultadoTexto.innerHTML = `<i class="fa-solid fa-circle-info"></i> Se encontraron <strong>${visibles}</strong> resultado(s) para <em>"${escaparTextoBolsa(inputBusqueda.value.trim())}"</em>`;
            }
        }
    }

    if (inputBusqueda) {
        inputBusqueda.addEventListener('input', filtrarOfertasDinamico);
    }

    if (btnLimpiarBusqueda) {
        btnLimpiarBusqueda.addEventListener('click', () => {
            inputBusqueda.value = '';
            filtrarOfertasDinamico();
            inputBusqueda.focus();
        });
    }

    filtrarOfertasDinamico();
}

function iniciarBolsaLaboral() {
    iniciarBolsaLaboralPrincipal();
    iniciarBolsaLaboralBusqueda();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciarBolsaLaboral);
} else {
    iniciarBolsaLaboral();
}
})();