/**
 * Comunicados Oficiales - JavaScript
 * Misma lógica que Videos Institucionales, adaptada para PDFs.
 */

document.addEventListener('DOMContentLoaded', function () {

    // ====================== VIEW TOGGLE ======================
    const viewToggleBtn = document.getElementById('viewToggleBtn');
    const videosContainer = document.getElementById('videosContainer');
    const listView = document.getElementById('listView');
    const gridView = document.getElementById('gridView');

    const ICON_GRID = '<span style="display: inline-block; width: 20px; height: 20px; background-color: #000000; -webkit-mask: url(../../assets/img/rectangle.grid.2x2.svg) no-repeat center; -webkit-mask-size: contain; mask: url(../../assets/img/rectangle.grid.2x2.svg) no-repeat center; mask-size: contain; vertical-align: middle;"></span>';
    const ICON_LIST = '<i class="fas fa-list"></i>';

    if (viewToggleBtn && videosContainer && listView && gridView) {
        let currentView = localStorage.getItem('comunicadoView') || 'list';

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
            localStorage.setItem('comunicadoView', view);

            videosContainer.style.animation = 'none';
            videosContainer.offsetHeight;
            videosContainer.style.animation = '';
        }

        applyView(currentView);

        viewToggleBtn.addEventListener('click', function () {
            applyView(currentView === 'list' ? 'grid' : 'list');
        });
    }



    // ====================== NAVBAR MOBILE TOGGLE ======================
    const navToggle = document.getElementById('navbarToggle');
    const navMenu = document.getElementById('navbarMenu');

    if (navToggle && navMenu) {
        navToggle.addEventListener('click', function () {
            navMenu.classList.toggle('navbar__menu--open');
        });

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

// ─── Descarga ZIP (imágenes + PDFs) ─────────────────────────────────────────
/**
 * descargarZipItem(btn)
 * Usada por comunicados.php y Pronunciamientos.php.
 * Lee el JSON de data-item del botón y descarga todas las imágenes
 * y documentos PDF de la publicación como un archivo .zip.
 */
function descargarZipItem(btn) {
    if (!window.JSZip) {
        alert('No se pudo cargar la librería de compresión. Verifica tu conexión.');
        return;
    }

    var raw = btn.getAttribute('data-item') || '';
    var txtNode = document.createElement('textarea');
    txtNode.innerHTML = raw;
    var data;
    try { data = JSON.parse(txtNode.value); } catch (e) { return; }

    var titulo = data.titulo || 'Documento';
    var fecha = data.fecha || '';
    var imgs = data.imgs || [];
    var docs = data.docs || [];

    if (imgs.length === 0 && docs.length === 0) {
        alert('Este documento no tiene archivos descargables.');
        return;
    }

    var MESES_C = { ene: 1, feb: 2, mar: 3, abr: 4, may: 5, jun: 6, jul: 7, ago: 8, sep: 9, oct: 10, nov: 11, dic: 12 };
    function fmtFecha(str) {
        var p = (str || '').toLowerCase().trim().split(/\s+/);
        if (p.length < 3) return str;
        return p[0].padStart(2, '0') + '-' + String(MESES_C[p[1]] || 1).padStart(2, '0') + '-' + p[2].slice(-2);
    }
    function sanitizar(str) {
        return (str || '').replace(/[<>:"/\\|?*]/g, '').replace(/\s+/g, ' ').trim().slice(0, 120);
    }

    var labelEl = btn.querySelector('.btn-terciario__label');
    btn.disabled = true;
    if (labelEl) labelEl.textContent = 'Descargar';

    var zip = new JSZip();
    var carpetaI = zip.folder('imagenes');
    var carpetaD = zip.folder('documentos');
    var promesas = [];

    imgs.forEach(function (archivo, i) {
        var src = (typeof archivo === 'string') ? archivo : (archivo.ruta || '');
        if (!src) return;
        var nombre = (typeof archivo === 'object' && archivo.nombre) ? archivo.nombre : ('imagen_' + (i + 1));
        var ext = (src.split('.').pop().split('?')[0] || 'jpg').toLowerCase();
        if (nombre.indexOf('.') === -1) nombre += '.' + ext;
        promesas.push(
            fetch(src).then(function (r) { return r.blob(); })
                .then(function (b) { carpetaI.file(nombre, b); })
                .catch(function () { })
        );
    });

    docs.forEach(function (archivo, i) {
        var src = (typeof archivo === 'string') ? archivo : (archivo.ruta || '');
        if (!src) return;
        var nombre = (typeof archivo === 'object' && archivo.nombre) ? archivo.nombre : ('documento_' + (i + 1));
        var ext = (src.split('.').pop().split('?')[0] || 'pdf').toLowerCase();
        if (nombre.indexOf('.') === -1) nombre += '.' + ext;
        promesas.push(
            fetch(src).then(function (r) { return r.blob(); })
                .then(function (b) { carpetaD.file(nombre, b); })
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

