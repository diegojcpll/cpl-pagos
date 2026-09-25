'use strict';

/*
|--------------------------------------------------------------------------
| Navegación AJAX del panel admin (piloto)
|--------------------------------------------------------------------------
| Evita la recarga completa de página al navegar por el sidebar: en vez de
| dejar que el navegador destruya el documento y descargue uno nuevo,
| intercepta el clic, pide el fragmento vía fetch (View::render() del
| servidor ya sabe devolver solo el contenido cuando ve el header
| X-Requested-With), reemplaza #adminLayout .admin-content y actualiza la
| URL con pushState.
|
| Piloto: solo intercepta enlaces marcados explícitamente con
| data-ajax-nav="1" (ver admin_sidebar.php) -- así se puede probar en 1-2
| páginas antes de generalizarlo a todo el sidebar.
*/

(function () {
    var contenedor = null;
    var navegando = false;

    function obtenerContenedor() {
        if (!contenedor) {
            contenedor = document.querySelector('#adminLayout .admin-content');
        }
        return contenedor;
    }

    function esNavegableAjax(link) {
        return link && link.matches('a[href][data-ajax-nav="1"]');
    }

    async function navegar(url, agregarHistorial) {
        var destino = obtenerContenedor();
        if (!destino || navegando) {
            window.location.href = url;
            return;
        }

        navegando = true;
        destino.setAttribute('aria-busy', 'true');

        try {
            var respuesta = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });

            if (!respuesta.ok) {
                window.location.href = url;
                return;
            }

            var datos = await respuesta.json();

            destino.innerHTML = datos.content;
            if (datos.title) {
                document.title = datos.title;
            }

            reejecutarScripts(datos.scripts || []);
            marcarLinkActivo(url);

            if (agregarHistorial) {
                history.pushState({ ajaxNav: true }, '', url);
            }

            destino.scrollIntoView({ behavior: 'instant', block: 'start' });
        } catch (error) {
            console.error('[admin-ajax-nav] Error al navegar, se hace fallback a carga completa:', error);
            window.location.href = url;
        } finally {
            destino.removeAttribute('aria-busy');
            navegando = false;
        }
    }

    function reejecutarScripts(scripts) {
        scripts.forEach(function (item) {
            if (item.src) {
                // No duplicar un script compartido que ya está cargado
                // (ej. admin-menu.js) -- si ya hay un <script> con ese src
                // en el documento, se salta.
                var yaCargado = document.querySelector('script[src="' + item.src + '"]');
                if (yaCargado) {
                    return;
                }
                var externo = document.createElement('script');
                externo.src = item.src;
                document.body.appendChild(externo);
                return;
            }

            if (item.inline) {
                var inline = document.createElement('script');
                inline.textContent = item.inline;
                document.body.appendChild(inline);
            }
        });
    }

    function marcarLinkActivo(url) {
        var ruta = new URL(url, window.location.origin).pathname;
        document.querySelectorAll('.admin-sidebar__link, .admin-sidebar__sublink').forEach(function (link) {
            var linkRuta;
            try {
                linkRuta = new URL(link.getAttribute('href'), window.location.origin).pathname;
            } catch (e) {
                return;
            }
            link.classList.toggle('is-active', linkRuta === ruta);
        });
    }

    document.addEventListener('click', function (evento) {
        if (evento.defaultPrevented || evento.button !== 0) {
            return;
        }
        if (evento.ctrlKey || evento.metaKey || evento.shiftKey || evento.altKey) {
            return;
        }

        var link = evento.target.closest('a[href]');
        if (!esNavegableAjax(link)) {
            return;
        }

        evento.preventDefault();
        navegar(link.getAttribute('href'), true);
    });

    window.addEventListener('popstate', function () {
        navegar(window.location.href, false);
    });
})();
