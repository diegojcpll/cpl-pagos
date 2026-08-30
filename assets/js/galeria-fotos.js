/**
 * galeria-fotos.js
 * Colegio de Periodistas del Perú - Consejo Lambayeque
 *
 * Funcionalidades:
 *  - Toggle entre vista lista y cuadrícula
 *  - Sincronización de filtros (año, categoría) con la URL
 *  - Descarga de archivo .txt al pulsar "Descargar"
 *  - Modal carrusel con pestañas Fotos / Videos por publicación
 */

(function () {
    'use strict';

    // ─── Toggle de vista ──────────────────────────────────────────
    const viewToggleBtn  = document.getElementById('viewToggleBtn');
    const listView       = document.getElementById('listView');
    const gridView       = document.getElementById('gridView');
    const yearFilter     = document.getElementById('yearFilter');
    const categoryFilter = document.getElementById('categoryFilter');

    let currentView = localStorage.getItem('galeria_fotos_view') || 'list';

    function applyView(view) {
        if (view === 'grid') {
            listView.classList.add('hidden');
            gridView.classList.remove('hidden');
            viewToggleBtn.innerHTML = '<i class="fas fa-list"></i>';
            viewToggleBtn.title = 'Ver en lista';
            viewToggleBtn.setAttribute('aria-label', 'Cambiar a vista lista');
        } else {
            gridView.classList.add('hidden');
            listView.classList.remove('hidden');
            viewToggleBtn.innerHTML = '<span style="display: inline-block; width: 20px; height: 20px; background-color: #000000; -webkit-mask: url(../../assets/img/rectangle.grid.2x2.svg) no-repeat center; -webkit-mask-size: contain; mask: url(../../assets/img/rectangle.grid.2x2.svg) no-repeat center; mask-size: contain; vertical-align: middle;"></span>';
            viewToggleBtn.title = 'Ver en cuadrícula';
            viewToggleBtn.setAttribute('aria-label', 'Cambiar a vista cuadrícula');
        }
        currentView = view;
        localStorage.setItem('galeria_fotos_view', view);
    }

    applyView(currentView);

    viewToggleBtn.addEventListener('click', function () {
        applyView(currentView === 'list' ? 'grid' : 'list');
    });

    // ─── Filtros ──────────────────────────────────────────────────
    function applyFilters() {
        const params = new URLSearchParams(window.location.search);
        params.set('anio', yearFilter.value);
        if (categoryFilter.value) {
            params.set('filtro', categoryFilter.value);
        } else {
            params.delete('filtro');
        }
        params.set('pagina', '1');
        window.location.href = '?' + params.toString();
    }

    if (yearFilter)     yearFilter.addEventListener('change', applyFilters);
    if (categoryFilter) categoryFilter.addEventListener('change', applyFilters);

    // ═══════════════════════════════════════════════════════════════
    //  MODAL CARRUSEL  (Fotos + Videos por publicación)
    // ═══════════════════════════════════════════════════════════════

    const modal         = document.getElementById('galeriaModal');
    const modalTitulo   = document.getElementById('galeriaModalTitulo');
    const modalClose    = document.getElementById('galeriaModalClose');

    // Pestañas
    const tabFotos      = document.getElementById('tabFotos');
    const tabVideos     = document.getElementById('tabVideos');
    const panelFotos    = document.getElementById('panelFotos');
    const panelVideos   = document.getElementById('panelVideos');
    const tabFotosCount = document.getElementById('tabFotosCount');
    const tabVideosCount= document.getElementById('tabVideosCount');

    // Carrusel fotos
    const galeriaImg    = document.getElementById('galeriaImg');
    const fotoCounter   = document.getElementById('fotoCounter');
    const fotoThumbs           = document.getElementById('fotoThumbs');
    const fotoPrev             = document.getElementById('fotoPrev');
    const fotoNext             = document.getElementById('fotoNext');
    const fotoDescargar        = document.getElementById('fotoDescargar');
    const fotoPantallaCompleta = document.getElementById('fotoPantallaCompleta');

    // Carrusel videos
    const galeriaVideo  = document.getElementById('galeriaVideo');
    const videoCounter  = document.getElementById('videoCounter');
    const videoThumbs   = document.getElementById('videoThumbs');
    const videoPrev     = document.getElementById('videoPrev');
    const videoNext     = document.getElementById('videoNext');
    const videosEmpty   = document.getElementById('videosEmpty');

    // Estado interno
    let fotos  = [];
    let videos = [];
    let fotoIdx  = 0;
    let videoIdx = 0;
    let eventoTitulo = '';
    let eventoFecha  = '';

    // ── Helpers para URLs de video externas ──────────────────────
    function getYoutubeId(url) {
        var m = (url || '').match(
            /(?:youtube\.com\/watch\?(?:.*&)?v=|youtu\.be\/|youtube\.com\/embed\/)([a-zA-Z0-9_-]{11})/
        );
        return m ? m[1] : null;
    }

    function getEmbedUrl(url) {
        if (!url) return '';
        // YouTube
        var ytId = getYoutubeId(url);
        if (ytId) return 'https://www.youtube.com/embed/' + ytId + '?rel=0';
        // Google Drive: /file/d/ID/view  o  /edit
        var drFile = url.match(/drive\.google\.com\/file\/d\/([a-zA-Z0-9_-]+)/);
        if (drFile) return 'https://drive.google.com/file/d/' + drFile[1] + '/preview';
        // Google Drive: open?id=ID
        var drOpen = url.match(/drive\.google\.com\/open\?(?:.*&)?id=([a-zA-Z0-9_-]+)/);
        if (drOpen) return 'https://drive.google.com/file/d/' + drOpen[1] + '/preview';
        // Cualquier otra URL se pasa tal cual
        return url;
    }

    // ── Abrir modal ───────────────────────────────────────────────
    function openModal(data) {
        fotos  = data.fotos  || [];
        videos = data.videos || [];
        eventoTitulo = data.titulo || '';
        eventoFecha  = data.fecha  || '';

        modalTitulo.textContent = eventoTitulo;
        tabFotosCount.textContent  = fotos.length;
        tabVideosCount.textContent = videos.length;

        // Resetear a pestaña Fotos
        switchTab('fotos');

        fotoIdx  = 0;
        videoIdx = 0;

        renderFotos();
        renderVideos();

        modal.classList.add('galeria-modal--active');
        document.body.style.overflow = 'hidden';
    }

    // ── Cerrar modal ──────────────────────────────────────────────
    function closeModal() {
        modal.classList.remove('galeria-modal--active');
        galeriaVideo.src = '';   // vaciar el iframe detiene la reproducción
        document.body.style.overflow = '';
    }

    // ── Cambio de pestaña ─────────────────────────────────────────
    function switchTab(tab) {
        if (tab === 'fotos') {
            tabFotos.classList.add('galeria-modal__tab--active');
            tabFotos.setAttribute('aria-selected', 'true');
            tabVideos.classList.remove('galeria-modal__tab--active');
            tabVideos.setAttribute('aria-selected', 'false');
            panelFotos.classList.remove('galeria-modal__panel--hidden');
            panelVideos.classList.add('galeria-modal__panel--hidden');
            // Vaciar el iframe para detener la reproducción al cambiar pestaña
            galeriaVideo.src = '';
        } else {
            tabVideos.classList.add('galeria-modal__tab--active');
            tabVideos.setAttribute('aria-selected', 'true');
            tabFotos.classList.remove('galeria-modal__tab--active');
            tabFotos.setAttribute('aria-selected', 'false');
            panelVideos.classList.remove('galeria-modal__panel--hidden');
            panelFotos.classList.add('galeria-modal__panel--hidden');
        }
    }

    tabFotos.addEventListener('click',  () => switchTab('fotos'));
    tabVideos.addEventListener('click', () => switchTab('videos'));

    // ══════════════════════════════════════════════════════════════
    //  CARRUSEL FOTOS
    // ══════════════════════════════════════════════════════════════

    function renderFotos() {
        if (fotos.length === 0) {
            galeriaImg.src = '';
            galeriaImg.alt = '';
            fotoCounter.textContent = '0 / 0';
            fotoThumbs.innerHTML = '';
            fotoPrev.disabled = true;
            fotoNext.disabled = true;
            return;
        }

        goToFoto(fotoIdx);

        // Miniaturas
        fotoThumbs.innerHTML = '';
        fotos.forEach(function (src, i) {
            const thumb = document.createElement('img');
            thumb.src   = src;
            thumb.alt   = 'Foto ' + (i + 1);
            thumb.className = 'galeria-modal__thumb' + (i === fotoIdx ? ' galeria-modal__thumb--active' : '');
            thumb.addEventListener('click', function () { goToFoto(i); });
            fotoThumbs.appendChild(thumb);
        });
    }

    function goToFoto(idx) {
        fotoIdx = idx;
        const src = fotos[fotoIdx];

        // Micro-transición de fade
        galeriaImg.classList.add('galeria-modal__img--fade');
        setTimeout(function () {
            galeriaImg.src = src;
            galeriaImg.alt = 'Foto ' + (fotoIdx + 1);
            galeriaImg.classList.remove('galeria-modal__img--fade');
        }, 150);

        fotoCounter.textContent = (fotoIdx + 1) + ' / ' + fotos.length;
        fotoPrev.disabled = (fotoIdx === 0);
        fotoNext.disabled = (fotoIdx === fotos.length - 1);

        // Actualizar miniatura activa
        Array.from(fotoThumbs.children).forEach(function (el, i) {
            el.classList.toggle('galeria-modal__thumb--active', i === fotoIdx);
        });

        // Auto-scroll de la miniatura activa a la vista
        const activThumb = fotoThumbs.children[fotoIdx];
        if (activThumb) activThumb.scrollIntoView({ inline: 'nearest', behavior: 'smooth' });
    }

    fotoPrev.addEventListener('click', function () { if (fotoIdx > 0) goToFoto(fotoIdx - 1); });
    fotoNext.addEventListener('click', function () { if (fotoIdx < fotos.length - 1) goToFoto(fotoIdx + 1); });

    // ── Auxiliares de nombre de archivo ─────────────────────────────
    var MESES = { ene:1,feb:2,mar:3,abr:4,may:5,jun:6,jul:7,ago:8,sep:9,oct:10,nov:11,dic:12 };

    function formatearFecha(str) {
        // "16 abr 2026" → "16-04-26"
        var p = (str || '').toLowerCase().trim().split(/\s+/);
        if (p.length < 3) return str;
        var dia = p[0].padStart(2, '0');
        var mes = String(MESES[p[1]] || 1).padStart(2, '0');
        var anio = p[2].slice(-2);
        return dia + '-' + mes + '-' + anio;
    }

    function sanitizarNombre(str) {
        return (str || '')
            .replace(/[<>:"/\\|?*]/g, '')   // caracteres prohibidos en nombres de archivo
            .replace(/\s+/g, ' ')
            .trim()
            .slice(0, 120);                  // limitar longitud
    }

    // ── Botón Descargar del modal → descarga solo la foto actual ─────────
    fotoDescargar.addEventListener('click', function () {
        var src = fotos[fotoIdx];
        if (!src) return;

        fetch(src)
            .then(function (r) { return r.blob(); })
            .then(function (blob) {
                var ext  = (src.split('.').pop().split('?')[0] || 'jpg').toLowerCase();
                var url  = URL.createObjectURL(blob);
                var a    = document.createElement('a');
                a.href     = url;
                a.download = 'foto_' + (fotoIdx + 1) + '.' + ext;
                a.style.display = 'none';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
                URL.revokeObjectURL(url);
            })
            .catch(function () {
                var a = document.createElement('a');
                a.href = src;
                a.download = 'foto_' + (fotoIdx + 1);
                a.target = '_blank';
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
            });
    });

    // ── Botón Pantalla Completa ───────────────────────────────────
    fotoPantallaCompleta.addEventListener('click', function () {
        var el = galeriaImg;

        if (!document.fullscreenElement) {
            // Entrar en pantalla completa
            var req = el.requestFullscreen ||
                      el.webkitRequestFullscreen ||
                      el.mozRequestFullScreen ||
                      el.msRequestFullscreen;
            if (req) req.call(el);
            fotoPantallaCompleta.querySelector('i').className = 'fas fa-compress';
            fotoPantallaCompleta.querySelector('span').textContent = 'Salir';
        } else {
            // Salir de pantalla completa
            var exit = document.exitFullscreen ||
                       document.webkitExitFullscreen ||
                       document.mozCancelFullScreen ||
                       document.msExitFullscreen;
            if (exit) exit.call(document);
        }
    });

    // Restaurar icono cuando el usuario sale con Esc
    document.addEventListener('fullscreenchange', function () {
        if (!document.fullscreenElement) {
            fotoPantallaCompleta.querySelector('i').className = 'fas fa-expand';
            fotoPantallaCompleta.querySelector('span').textContent = 'Pantalla completa';
        }
    });

    // ══════════════════════════════════════════════════════════════
    //  CARRUSEL VIDEOS
    // ══════════════════════════════════════════════════════════════

    function renderVideos() {
        // Limpiar miniaturas
        videoThumbs.innerHTML = '';

        if (videos.length === 0) {
            galeriaVideo.src = '';
            videoCounter.textContent = '0 / 0';
            videoPrev.disabled = true;
            videoNext.disabled = true;
            // Mostrar empty state, ocultar reproductor y navegación
            galeriaVideo.closest('.galeria-modal__carrusel').style.display = 'none';
            videoCounter.style.display = 'none';
            videosEmpty.classList.remove('hidden');
            return;
        }

        // Mostrar reproductor, ocultar empty
        galeriaVideo.closest('.galeria-modal__carrusel').style.display = '';
        videoCounter.style.display = '';
        videosEmpty.classList.add('hidden');

        goToVideo(videoIdx);

        // Miniaturas: thumbnail real para YouTube, ícono play para otros
        videos.forEach(function (v, i) {
            var src  = (typeof v === 'string') ? v : (v.src || '');
            var ytId = getYoutubeId(src);
            var thumb = document.createElement('button');
            thumb.className = 'galeria-modal__thumb-video' + (i === videoIdx ? ' galeria-modal__thumb-video--active' : '');
            thumb.setAttribute('aria-label', 'Video ' + (i + 1));
            if (ytId) {
                var img = document.createElement('img');
                img.src = 'https://img.youtube.com/vi/' + ytId + '/mqdefault.jpg';
                img.alt = 'Video ' + (i + 1);
                img.style.cssText = 'width:100%;height:100%;object-fit:cover;border-radius:2px;display:block;';
                thumb.style.overflow = 'hidden';
                thumb.appendChild(img);
            } else {
                thumb.innerHTML = '<i class="fas fa-play"></i>';
            }
            thumb.addEventListener('click', function () { goToVideo(i); });
            videoThumbs.appendChild(thumb);
        });
    }

    function goToVideo(idx) {
        videoIdx = idx;
        const v = videos[videoIdx];
        var src = (typeof v === 'string') ? v : (v.src || '');

        // Convertir URL de YouTube/Drive a URL de embed y cargar en el iframe
        galeriaVideo.src = getEmbedUrl(src);

        videoCounter.textContent = (videoIdx + 1) + ' / ' + videos.length;
        videoPrev.disabled = (videoIdx === 0);
        videoNext.disabled = (videoIdx === videos.length - 1);

        // Actualizar miniatura activa
        Array.from(videoThumbs.children).forEach(function (el, i) {
            el.classList.toggle('galeria-modal__thumb-video--active', i === videoIdx);
        });

        const activThumb = videoThumbs.children[videoIdx];
        if (activThumb) activThumb.scrollIntoView({ inline: 'nearest', behavior: 'smooth' });
    }

    videoPrev.addEventListener('click', function () { if (videoIdx > 0) goToVideo(videoIdx - 1); });
    videoNext.addEventListener('click', function () { if (videoIdx < videos.length - 1) goToVideo(videoIdx + 1); });

    // ──  Navegación con teclado (←/→) ────────────────────────────
    document.addEventListener('keydown', function (e) {
        if (!modal.classList.contains('galeria-modal--active')) return;

        if (e.key === 'Escape') { closeModal(); return; }

        const enFotos  = !panelFotos.classList.contains('galeria-modal__panel--hidden');
        const enVideos = !panelVideos.classList.contains('galeria-modal__panel--hidden');

        if (e.key === 'ArrowLeft') {
            if (enFotos  && fotoIdx  > 0)              goToFoto(fotoIdx - 1);
            if (enVideos && videoIdx > 0)              goToVideo(videoIdx - 1);
        }
        if (e.key === 'ArrowRight') {
            if (enFotos  && fotoIdx  < fotos.length  - 1) goToFoto(fotoIdx + 1);
            if (enVideos && videoIdx < videos.length - 1) goToVideo(videoIdx + 1);
        }
    });

    // ── Delegación de eventos ─────────────────────────────────────
    document.addEventListener('click', function (e) {
        // Apertura desde overlay o botón Visualizar
        const trigger = e.target.closest('[data-open-galeria]');
        if (trigger && !e.target.closest('#galeriaModal')) {
            try {
                const raw = trigger.getAttribute('data-galeria');
                // html-decoded attribute
                const txt = document.createElement('textarea');
                txt.innerHTML = raw;
                const data = JSON.parse(txt.value);
                openModal(data);
            } catch (err) {
                console.error('Error al parsear datos de galería:', err);
            }
            return;
        }

        // Cerrar con botón ×
        if (e.target.closest('#galeriaModalClose')) {
            closeModal();
            return;
        }

        // Cerrar con clic en el fondo oscuro
        if (e.target === modal) {
            closeModal();
        }
    });

})();

// ─── Descarga ZIP desde tarjeta (botón exterior al modal) ───────────────────
/**
 * descargarZipGaleria(btn)
 * Lee el JSON de data-galeria del botón de la tarjeta, descarga todas
 * las fotos y videos de la publicación en un .zip nombrado con título + fecha.
 */
function descargarZipGaleria(btn) {
    if (!window.JSZip) {
        alert('No se pudo cargar la librería de compresión. Verifica tu conexión.');
        return;
    }

    // Decodificar el JSON del atributo
    var raw = btn.getAttribute('data-galeria') || '';
    var txtNode = document.createElement('textarea');
    txtNode.innerHTML = raw;
    var data;
    try { data = JSON.parse(txtNode.value); } catch (e) { return; }

    var titulo  = data.titulo  || 'Evento';
    var fecha   = data.fecha   || '';
    var fotosZip  = data.fotos  || [];
    var videosZip = data.videos || [];
    if (fotosZip.length === 0 && videosZip.length === 0) return;

    // Helpers (los mismos que usa el modal)
    var MESES_G = { ene:1,feb:2,mar:3,abr:4,may:5,jun:6,jul:7,ago:8,sep:9,oct:10,nov:11,dic:12 };
    function fmtFecha(str) {
        var p = (str || '').toLowerCase().trim().split(/\s+/);
        if (p.length < 3) return str;
        return p[0].padStart(2,'0') + '-' + String(MESES_G[p[1]]||1).padStart(2,'0') + '-' + p[2].slice(-2);
    }
    function sanitizar(str) {
        return (str||'').replace(/[<>:"/\\|?*]/g,'').replace(/\s+/g,' ').trim().slice(0,120);
    }

    // Estado de carga en el botón
    var icon = btn.querySelector('i');
    btn.disabled = true;
    if (icon) icon.className = 'fas fa-spinner fa-spin';

    var zip      = new JSZip();
    var carpetaF = zip.folder('fotos');
    var carpetaV = zip.folder('videos');
    var promesas = [];

    fotosZip.forEach(function (src, i) {
        var ext = (src.split('.').pop().split('?')[0] || 'jpg').toLowerCase();
        promesas.push(
            fetch(src).then(function (r) { return r.blob(); })
                      .then(function (b) { carpetaF.file('foto_' + (i+1) + '.' + ext, b); })
                      .catch(function () {})
        );
    });

    videosZip.forEach(function (v, i) {
        var src = v.src || '';
        if (!src) return;
        var ext = (src.split('.').pop().split('?')[0] || 'mp4').toLowerCase();
        promesas.push(
            fetch(src).then(function (r) { return r.blob(); })
                      .then(function (b) { carpetaV.file('video_' + (i+1) + '.' + ext, b); })
                      .catch(function () {})
        );
    });

    Promise.all(promesas)
        .then(function () {
            return zip.generateAsync({ type: 'blob', compression: 'DEFLATE', compressionOptions: { level: 6 } });
        })
        .then(function (content) {
            var nombre = sanitizar(titulo) + ' ' + fmtFecha(fecha);
            var url = URL.createObjectURL(content);
            var a   = document.createElement('a');
            a.href     = url;
            a.download = nombre + '.zip';
            a.style.display = 'none';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        })
        .catch(function () {
            alert('Ocurrió un error al generar el archivo. Inténtalo de nuevo.');
        })
        .finally(function () {
            btn.disabled = false;
            if (icon) icon.className = 'fas fa-download';
        });
}
