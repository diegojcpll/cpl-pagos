document.addEventListener('DOMContentLoaded', () => {
    if (window.location.search) {
        window.history.replaceState({path: window.location.pathname}, document.title, window.location.pathname);
    }

    function actualizarResultadosAJAX(url) {
        const tbody = document.getElementById('tabla_resultados_body');
        if (tbody) tbody.style.opacity = '0.5';

        fetch(url, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
            .then(response => response.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                
                const newTbody = doc.getElementById('tabla_resultados_body');
                if (newTbody && tbody) {
                    tbody.innerHTML = newTbody.innerHTML;
                    tbody.style.opacity = '1';
                }
                
                const paginationContainer = document.getElementById('paginacion_container');
                const newPagination = doc.getElementById('paginacion_container');
                if (paginationContainer && newPagination) {
                    paginationContainer.innerHTML = newPagination.innerHTML;
                }

                window.history.pushState({path: url}, '', url);
            })
            .catch(err => {
                console.error(err);
                window.location.href = url;
            });
    }

    const estadoSelect = document.getElementById('estado_select');
    const form = document.getElementById('consulta_form');

    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();

            const q = document.querySelector('input[name="q"]').value;
            const estado = estadoSelect ? estadoSelect.value : '';

            const url = new URL(form.action, window.location.origin);
            url.searchParams.set('q', q);
            url.searchParams.set('estado', estado);
            url.searchParams.set('page', 1);

            actualizarResultadosAJAX(url.toString());
        });
    }

    // AJAX Paginación
    document.addEventListener('click', function(e) {
        const pagLink = e.target.closest('#paginacion_container a');
        if (pagLink) {
            e.preventDefault();
            actualizarResultadosAJAX(pagLink.href);
        }
    });

    window.addEventListener('popstate', function(e) {
        if (e.state && e.state.path) {
            window.location.reload();
        }
    });

    const exportSelect = document.getElementById('export_format');
    const modalSuccess = document.getElementById('download-success-modal');
    const popupSuccess = document.getElementById('download-success-popup');
    const msgSuccess = document.getElementById('download-success-message');
    const btnAcceptSuccess = document.getElementById('btn-accept-download');
    const btnCancelSuccess = document.getElementById('btn-cancel-download');

    const modalWarning = document.getElementById('download-warning-modal');
    const popupWarning = document.getElementById('download-warning-popup');
    const msgWarning = document.getElementById('download-warning-message');
    const btnAcceptWarning = document.getElementById('btn-accept-warning');

    let activeModal = null;
    let activePopup = null;

    function hidePopup() {
        if (!activeModal) return;
        
        // Iniciar animación de salida
        activeModal.classList.remove('opacity-100');
        activeModal.classList.add('opacity-0');
        
        activePopup.classList.remove('scale-100', 'opacity-100');
        activePopup.classList.add('scale-95', 'opacity-0');

        setTimeout(() => {
            activeModal.classList.remove('flex');
            activeModal.classList.add('hidden');
            activeModal = null;
            activePopup = null;
            if (exportSelect) exportSelect.value = ''; // Resetear select
        }, 300);
    }

    function showPopup(type, message) {
        if (type === 'success') {
            activeModal = modalSuccess;
            activePopup = popupSuccess;
            if (msgSuccess) msgSuccess.textContent = message;
            
            if (btnCancelSuccess) {
                btnCancelSuccess.onclick = hidePopup;
            }
            if (btnAcceptSuccess) {
                btnAcceptSuccess.onclick = function() {
                    const urlParams = new URLSearchParams(window.location.search);
                    const q = urlParams.get('q') || '';
                    const estado = urlParams.get('estado') || '';
                    const formato = exportSelect ? exportSelect.value : '';

                    // Determinar la ruta de exportación basada en la URL actual
                    let path = window.location.pathname;
                    if (!path.endsWith('/')) {
                        path = path.substring(0, path.lastIndexOf('/') + 1);
                    }
                    const exportUrl = new URL(window.location.origin + path + 'exportar_colegiados.php');
                    
                    if (q) exportUrl.searchParams.set('q', q);
                    if (estado) exportUrl.searchParams.set('estado', estado);
                    if (formato) exportUrl.searchParams.set('formato', formato);

                    window.location.href = exportUrl.toString();
                    hidePopup();
                };
            }
        } else {
            activeModal = modalWarning;
            activePopup = popupWarning;
            if (msgWarning) msgWarning.textContent = message;

            if (btnAcceptWarning) {
                btnAcceptWarning.onclick = hidePopup;
            }
        }

        if (!activeModal) return;

        activeModal.classList.remove('hidden');
        activeModal.classList.add('flex');

        // Forzar reflow para que las transiciones de entrada se ejecuten
        void activeModal.offsetWidth;

        activeModal.classList.remove('opacity-0');
        activeModal.classList.add('opacity-100');
        
        activePopup.classList.remove('scale-95', 'opacity-0');
        activePopup.classList.add('scale-100', 'opacity-100');
    }

    if (exportSelect) {
        exportSelect.addEventListener('change', function() {
            if (this.value !== "") {
                const tbody = document.getElementById('tabla_resultados_body');
                let hayResultados = false;
                if (tbody) {
                    const filas = tbody.querySelectorAll('tr');
                    if (filas.length > 0) {
                        const primeraFila = filas[0];
                        if (!primeraFila.innerText.includes("No se encontraron resultados") && 
                            !primeraFila.innerHTML.includes("Estado inicial") && 
                            primeraFila.innerHTML.trim() !== "") {
                            hayResultados = true;
                        }
                    }
                }

                if (!hayResultados) {
                    showPopup('warning', 'No hay datos disponibles para descargar.');
                } else {
                    const formato = this.value === 'pdf' ? 'PDF' : 'Excel';
                    showPopup('success', `Se descargará la relación en archivo ${formato}.`);
                }
            }
        });
    }
});
