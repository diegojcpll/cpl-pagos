document.addEventListener('DOMContentLoaded', () => {
    const imageInput = document.getElementById('conv_imagen');
    const fileInput = document.getElementById('conv_archivo');
    const imagePreviewText = document.getElementById('imagePreviewText');
    const filePreviewText = document.getElementById('filePreviewText');
    const btnResetForm = document.getElementById('btnResetForm');
    const convenioForm = document.getElementById('convenioForm');

    const updatePreview = (input, previewElement, emptyMessage) => {
        if (!input || !previewElement) return;

        if (input.files && input.files.length > 0) {
            const file = input.files[0];
            const sizeKB = (file.size / 1024).toFixed(2);
            previewElement.textContent = `${file.name} (${sizeKB} KB)`;
        } else {
            previewElement.textContent = emptyMessage;
        }
    };

    if (imageInput) {
        imageInput.addEventListener('change', () => {
            updatePreview(imageInput, imagePreviewText, 'No se ha seleccionado imagen.');
        });
    }

    if (fileInput) {
        fileInput.addEventListener('change', () => {
            updatePreview(fileInput, filePreviewText, 'No se ha seleccionado documento.');
        });
    }

    if (btnResetForm && convenioForm) {
        btnResetForm.addEventListener('click', () => {
            setTimeout(() => {
                updatePreview(imageInput, imagePreviewText, 'No se ha seleccionado imagen.');
                updatePreview(fileInput, filePreviewText, 'No se ha seleccionado documento.');
            }, 0);
        });
    }

    if (convenioForm) {
        convenioForm.addEventListener('submit', (event) => {
            const titulo = document.getElementById('conv_titulo');
            const categoria = document.getElementById('conv_categoria');
            const fecha = document.getElementById('conv_fecha');
            const descripcion = document.getElementById('conv_descripcion');

            let hasErrors = false;
            const requiredFields = [titulo, categoria, fecha, descripcion];

            requiredFields.forEach((field) => {
                if (!field) return;
                field.style.borderColor = '#cbd5e1';
                field.style.boxShadow = 'none';

                if (!field.value.trim()) {
                    hasErrors = true;
                    field.style.borderColor = '#dc2626';
                    field.style.boxShadow = '0 0 0 4px rgba(220, 38, 38, 0.10)';
                }
            });

            if (hasErrors) {
                event.preventDefault();
            }
        });
    }
});