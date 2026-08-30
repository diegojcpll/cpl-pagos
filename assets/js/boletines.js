/**
 * Boletines Institucionales - JavaScript
 * Handles: View toggle (grid/list), Filter logic
 */

document.addEventListener('DOMContentLoaded', function () {

    // ====================== VIEW TOGGLE ======================
    const viewToggleBtn = document.getElementById('viewToggleBtn');
    const videosContainer = document.getElementById('videosContainer');
    const listView = document.getElementById('listView');
    const gridView = document.getElementById('gridView');

    // Icons for toggle
    const ICON_GRID = '<span style="display: inline-block; width: 20px; height: 20px; background-color: #000000; -webkit-mask: url(../../assets/img/rectangle.grid.2x2.svg) no-repeat center; -webkit-mask-size: contain; mask: url(../../assets/img/rectangle.grid.2x2.svg) no-repeat center; mask-size: contain; vertical-align: middle;"></span>';
    const ICON_LIST = '<i class="fas fa-list"></i>';

    // Current state: 'list' or 'grid'
    let currentView = localStorage.getItem('videoView') || 'list';

    function applyView(view) {
        if (view === 'grid') {
            listView.classList.add('hidden');
            gridView.classList.remove('hidden');
            viewToggleBtn.innerHTML = ICON_LIST;
            viewToggleBtn.title = 'Cambiar a vista lista';
        } else {
            listView.classList.remove('hidden');
            gridView.classList.add('hidden');
            viewToggleBtn.innerHTML = ICON_GRID;
            viewToggleBtn.title = 'Cambiar a vista cuadrícula';
        }
        currentView = view;
        localStorage.setItem('videoView', view);

        // Re-trigger animation
        videosContainer.style.animation = 'none';
        videosContainer.offsetHeight; // force reflow
        videosContainer.style.animation = '';
    }

    // Initialize
    applyView(currentView);

    viewToggleBtn.addEventListener('click', function () {
        applyView(currentView === 'list' ? 'grid' : 'list');
    });

    // ====================== NAVBAR MOBILE TOGGLE ======================
    const navToggle = document.getElementById('navbarToggle');
    const navMenu = document.getElementById('navbarMenu');

    if (navToggle && navMenu) {
        navToggle.addEventListener('click', function () {
            navMenu.classList.toggle('navbar__menu--open');
        });

        // Toggle dropdowns on mobile
        const navItems = navMenu.querySelectorAll('.navbar__item');
        navItems.forEach(function (item) {
            const link = item.querySelector('.navbar__link');
            const dropdown = item.querySelector('.navbar__dropdown');
            if (dropdown && link) {
                link.addEventListener('click', function (e) {
                    if (window.innerWidth <= 992) {
                        e.preventDefault();
                        item.classList.toggle('navbar__item--open');
                    }
                });
            }
        });
    }

    // ====================== FILTER LOGIC ======================
    const yearSelect = document.getElementById('yearFilter');
    const categorySelect = document.getElementById('categoryFilter');

    if (yearSelect) {
        yearSelect.addEventListener('change', function () {
            // In a real app this would trigger an AJAX call or form submit
            const url = new URL(window.location.href);
            url.searchParams.set('anio', this.value);
            url.searchParams.set('pagina', '1');
            window.location.href = url.toString();
        });
    }

    if (categorySelect) {
        categorySelect.addEventListener('change', function () {
            const url = new URL(window.location.href);
            url.searchParams.set('filtro', this.value);
            url.searchParams.set('pagina', '1');
            window.location.href = url.toString();
        });
    }

});

// ─── Descarga ZIP de un boletín (imágenes + PDFs) ──────────────────────────
/**
 * descargarZipBoletin(btn)
 * Lee el JSON de data-boletin del botón de la tarjeta y descarga
 * todas las imágenes y documentos PDF en un archivo .zip nombrado
 * con el título + fecha del boletín.
 */
function descargarZipBoletin(btn) {
    if (!window.JSZip) {
        alert('No se pudo cargar la librería de compresión. Verifica tu conexión.');
        return;
    }

    // Decodificar el JSON del atributo data-boletin
    var raw = btn.getAttribute('data-boletin') || '';
    var txtNode = document.createElement('textarea');
    txtNode.innerHTML = raw;
    var data;
    try { data = JSON.parse(txtNode.value); } catch (e) { return; }

    var titulo = data.titulo || 'Boletin';
    var fecha = data.fecha || '';
    var imgs = data.imgs || [];
    var docs = data.docs || [];

    if (imgs.length === 0 && docs.length === 0) {
        alert('Este boletín no tiene archivos descargables.');
        return;
    }

    // Helpers de nombre de archivo
    var MESES_B = { ene: 1, feb: 2, mar: 3, abr: 4, may: 5, jun: 6, jul: 7, ago: 8, sep: 9, oct: 10, nov: 11, dic: 12 };
    function fmtFecha(str) {
        var p = (str || '').toLowerCase().trim().split(/\s+/);
        if (p.length < 3) return str;
        return p[0].padStart(2, '0') + '-' + String(MESES_B[p[1]] || 1).padStart(2, '0') + '-' + p[2].slice(-2);
    }
    function sanitizar(str) {
        return (str || '').replace(/[<>:"/\\|?*]/g, '').replace(/\s+/g, ' ').trim().slice(0, 120);
    }

    // Feedback visual en el botón
    var labelEl = btn.querySelector('.btn-terciario__label');
    btn.disabled = true;
    if (labelEl) labelEl.textContent = 'Descargar';

    var zip = new JSZip();
    var carpetaI = zip.folder('imagenes');
    var carpetaD = zip.folder('documentos');
    var promesas = [];

    // Agregar imágenes al ZIP
    imgs.forEach(function (archivo, i) {
        var src = (typeof archivo === 'string') ? archivo : (archivo.ruta || '');
        if (!src) return;
        var nombreArchivo = (typeof archivo === 'object' && archivo.nombre) ? archivo.nombre : ('imagen_' + (i + 1));
        var ext = (src.split('.').pop().split('?')[0] || 'jpg').toLowerCase();
        if (nombreArchivo.indexOf('.') === -1) nombreArchivo += '.' + ext;
        promesas.push(
            fetch(src)
                .then(function (r) { return r.blob(); })
                .then(function (b) { carpetaI.file(nombreArchivo, b); })
                .catch(function () { })
        );
    });

    // Agregar documentos (PDF) al ZIP
    docs.forEach(function (archivo, i) {
        var src = (typeof archivo === 'string') ? archivo : (archivo.ruta || '');
        if (!src) return;
        var nombreArchivo = (typeof archivo === 'object' && archivo.nombre) ? archivo.nombre : ('documento_' + (i + 1));
        var ext = (src.split('.').pop().split('?')[0] || 'pdf').toLowerCase();
        if (nombreArchivo.indexOf('.') === -1) nombreArchivo += '.' + ext;
        promesas.push(
            fetch(src)
                .then(function (r) { return r.blob(); })
                .then(function (b) { carpetaD.file(nombreArchivo, b); })
                .catch(function () { })
        );
    });

    Promise.all(promesas)
        .then(function () {
            return zip.generateAsync({ type: 'blob', compression: 'DEFLATE', compressionOptions: { level: 6 } });
        })
        .then(function (content) {
            var nombre = sanitizar(titulo) + (fecha ? ' ' + fmtFecha(fecha) : '');
            var url = URL.createObjectURL(content);
            var a = document.createElement('a');
            a.href = url;
            a.download = nombre + '.zip';
            a.style.display = 'none';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        })
        .catch(function () {
            alert('Ocurrió un error al generar el archivo ZIP. Inténtalo de nuevo.');
        })
        .finally(function () {
            btn.disabled = false;
            if (labelEl) labelEl.textContent = 'Descargar';
        });
}
