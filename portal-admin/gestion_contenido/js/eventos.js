document.addEventListener('DOMContentLoaded', () => {
    const imageInput = document.getElementById('ce_imagen');
    const fileInput = document.getElementById('ce_archivo');
    const imagePreviewText = document.getElementById('imagePreviewText');
    const filePreviewText = document.getElementById('filePreviewText');
    const btnResetForm = document.getElementById('btnResetForm');
    const eventoForm = document.getElementById('eventoForm');

    const MIN_IMAGE_WIDTH = 800;
    const MIN_IMAGE_HEIGHT = 450;
    const MAX_IMAGE_SIZE = 5 * 1024 * 1024;
    const MAX_FILE_SIZE = 10 * 1024 * 1024;

    let imageIsValid = true;

    const markError = (field) => {
        if (!field) return;
        field.style.borderColor = '#dc2626';
        field.style.boxShadow = '0 0 0 4px rgba(220, 38, 38, 0.10)';
    };

    const clearError = (field) => {
        if (!field) return;
        field.style.borderColor = '#cbd5e1';
        field.style.boxShadow = 'none';
    };

    const setPreviewMessage = (element, message, isError = false) => {
        if (!element) return;

        element.textContent = message;
        element.classList.toggle('is-error', isError);
    };

    const formatSize = (bytes) => {
        if (!bytes) return '0 KB';

        const kb = bytes / 1024;
        if (kb < 1024) {
            return `${kb.toFixed(2)} KB`;
        }

        return `${(kb / 1024).toFixed(2)} MB`;
    };

    const validateImageFile = (file) => {
        return new Promise((resolve) => {
            if (!file) {
                resolve({
                    valid: true,
                    message: 'No se ha seleccionado imagen.'
                });
                return;
            }

            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];

            if (!allowedTypes.includes(file.type)) {
                resolve({
                    valid: false,
                    message: 'Imagen no válida. Usa JPG, PNG o WEBP.'
                });
                return;
            }

            if (file.size > MAX_IMAGE_SIZE) {
                resolve({
                    valid: false,
                    message: `La imagen supera el tamaño máximo permitido de ${formatSize(MAX_IMAGE_SIZE)}.`
                });
                return;
            }

            const imageUrl = URL.createObjectURL(file);
            const img = new Image();

            img.onload = () => {
                const width = img.naturalWidth;
                const height = img.naturalHeight;
                const ratio = width / height;

                URL.revokeObjectURL(imageUrl);

                if (width < MIN_IMAGE_WIDTH || height < MIN_IMAGE_HEIGHT) {
                    resolve({
                        valid: false,
                        message: `Imagen muy pequeña: ${width}x${height}px. Mínimo ${MIN_IMAGE_WIDTH}x${MIN_IMAGE_HEIGHT}px.`
                    });
                    return;
                }

                if (width < height) {
                    resolve({
                        valid: false,
                        message: `La imagen debe ser horizontal. Actual: ${width}x${height}px.`
                    });
                    return;
                }

                if (ratio < 1.45 || ratio > 2.20) {
                    resolve({
                        valid: false,
                        message: `Proporción incorrecta: ${width}x${height}px. Recomendado 1200x675px o similar 16:9.`
                    });
                    return;
                }

                resolve({
                    valid: true,
                    message: `${file.name} (${formatSize(file.size)}) · ${width}x${height}px · Imagen válida.`
                });
            };

            img.onerror = () => {
                URL.revokeObjectURL(imageUrl);

                resolve({
                    valid: false,
                    message: 'No se pudo leer la imagen seleccionada.'
                });
            };

            img.src = imageUrl;
        });
    };

    const updateDocumentPreview = (input, previewElement, emptyMessage) => {
        if (!input || !previewElement) return true;

        if (!input.files || input.files.length === 0) {
            setPreviewMessage(previewElement, emptyMessage, false);
            return true;
        }

        const file = input.files[0];
        const allowedTypes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ];

        const allowedExtensions = ['pdf', 'doc', 'docx'];
        const extension = file.name.split('.').pop().toLowerCase();

        if (!allowedTypes.includes(file.type) && !allowedExtensions.includes(extension)) {
            setPreviewMessage(previewElement, 'Documento no válido. Usa PDF, DOC o DOCX.', true);
            markError(input);
            return false;
        }

        if (file.size > MAX_FILE_SIZE) {
            setPreviewMessage(previewElement, `El documento supera el tamaño máximo permitido de ${formatSize(MAX_FILE_SIZE)}.`, true);
            markError(input);
            return false;
        }

        setPreviewMessage(previewElement, `${file.name} (${formatSize(file.size)})`, false);
        clearError(input);
        return true;
    };

    const resetPreviews = () => {
        imageIsValid = true;

        setPreviewMessage(imagePreviewText, 'No se ha seleccionado imagen.', false);
        setPreviewMessage(filePreviewText, 'No se ha seleccionado documento.', false);

        clearError(imageInput);
        clearError(fileInput);
    };

    if (imageInput) {
        imageInput.addEventListener('change', async () => {
            clearError(imageInput);

            const file = imageInput.files && imageInput.files.length > 0
                ? imageInput.files[0]
                : null;

            const result = await validateImageFile(file);

            imageIsValid = result.valid;
            setPreviewMessage(imagePreviewText, result.message, !result.valid);

            if (!result.valid) {
                markError(imageInput);
            }
        });
    }

    if (fileInput) {
        fileInput.addEventListener('change', () => {
            updateDocumentPreview(fileInput, filePreviewText, 'No se ha seleccionado documento.');
        });
    }

    if (btnResetForm && eventoForm) {
        btnResetForm.addEventListener('click', () => {
            setTimeout(resetPreviews, 0);
        });
    }

    if (eventoForm) {
        eventoForm.addEventListener('submit', async (event) => {
            event.preventDefault();

            const requiredFields = [
                document.getElementById('tce_id'),
                document.getElementById('ce_nombre'),
                document.getElementById('ce_descripcion'),
                document.getElementById('ce_fecha_inicio'),
                document.getElementById('ce_fecha_fin')
            ];

            let hasErrors = false;

            requiredFields.forEach((field) => {
                if (!field) return;

                clearError(field);

                if (!field.value.trim()) {
                    hasErrors = true;
                    markError(field);
                }
            });

            const fechaInicio = document.getElementById('ce_fecha_inicio');
            const fechaFin = document.getElementById('ce_fecha_fin');

            if (fechaInicio && fechaFin && fechaInicio.value && fechaFin.value) {
                const inicio = new Date(fechaInicio.value);
                const fin = new Date(fechaFin.value);

                clearError(fechaInicio);
                clearError(fechaFin);

                if (fin < inicio) {
                    hasErrors = true;
                    markError(fechaInicio);
                    markError(fechaFin);
                }
            }

            if (imageInput && imageInput.files && imageInput.files.length > 0) {
                const result = await validateImageFile(imageInput.files[0]);

                imageIsValid = result.valid;
                setPreviewMessage(imagePreviewText, result.message, !result.valid);

                if (!result.valid) {
                    hasErrors = true;
                    markError(imageInput);
                }
            }

            const documentIsValid = updateDocumentPreview(
                fileInput,
                filePreviewText,
                'No se ha seleccionado documento.'
            );

            if (!documentIsValid) {
                hasErrors = true;
            }

            if (!imageIsValid) {
                hasErrors = true;
                markError(imageInput);
            }

            if (hasErrors) {
                return;
            }

            eventoForm.submit();
        });
    }
});