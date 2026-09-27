'use strict';

/*
|--------------------------------------------------------------------------
| Navegación AJAX del panel admin (piloto)
|--------------------------------------------------------------------------
| Evita la recarga completa de página al navegar por el sidebar: en vez de
| dejar que el navegador destruya el documento y descargue uno nuevo,
| intercepta el clic, pide el fragmento vía fetch (View::render() del
| servidor ya sabe devolver solo el contenido cuando ve el header
| X-Requested-With), agrega la CSS propia de la página que aún falte,
| reemplaza #adminLayout .admin-content y los modales que vivan fuera de
| ese contenedor (ver obtenerContenedorModales()), re-ejecuta el JS de
| la página (ver reejecutarScripts()) y actualiza la URL con pushState.
|
| Piloto: solo intercepta enlaces marcados explícitamente con
| data-ajax-nav="1" (ver admin_sidebar.php) -- así se puede probar de a
| poco antes de generalizarlo a todo el sidebar.
*/

(function () {
    var contenedor = null;
    var contenedorModales = null;
    var navegando = false;

    function obtenerContenedor() {
        if (!contenedor) {
            contenedor = document.querySelector('#adminLayout .admin-content');
        }
        return contenedor;
    }

    // Varias vistas (ver comentario en View::recortarFragmento()) ponen sus
    // modales como hermanos de #adminLayout, a nivel de <body>, en vez de
    // anidarlos dentro de .admin-content -- a propósito, para que el
    // overflow/scroll de .admin-content no los recorte. Se junta a esos
    // modales en un contenedor propio para poder reemplazarlos en cada
    // navegación igual que a .admin-content.
    function obtenerContenedorModales() {
        if (contenedorModales) {
            return contenedorModales;
        }

        contenedorModales = document.getElementById('ajaxNavModales');
        if (contenedorModales) {
            return contenedorModales;
        }

        contenedorModales = document.createElement('div');
        contenedorModales.id = 'ajaxNavModales';
        document.body.appendChild(contenedorModales);

        // La carga inicial (completa, no AJAX) puede traer sus propios
        // modales sueltos fuera de .admin-content -- se mudan acá para que
        // la primera navegación por AJAX también los reemplace, en vez de
        // dejarlos duplicados o sin actualizar para siempre.
        var destino = obtenerContenedor();
        document.querySelectorAll('.maintenance-modal').forEach(function (modal) {
            if (!destino || !destino.contains(modal)) {
                contenedorModales.appendChild(modal);
            }
        });

        return contenedorModales;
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

            aplicarEstilos(datos.styles || []);
            destino.innerHTML = datos.content;
            obtenerContenedorModales().innerHTML = datos.modales || '';
            if (datos.title) {
                document.title = datos.title;
            }

            // Aviso genérico para componentes compartidos que necesitan
            // re-escanear el DOM nuevo (ej. custom-select.js, que solo
            // inicializa los <select data-cs-select> una vez al cargar la
            // página real) sin acoplarlos a este archivo.
            document.dispatchEvent(new CustomEvent('ajaxnav:contentswapped'));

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

    // Scripts que, aunque viven fuera de /assets/js/shared/, todavía
    // exponen sus funciones como globales porque su vista las llama desde
    // atributos onclick="..."/onchange="..." inline en el HTML (en vez de
    // addEventListener) -- envolverlos en una función los sacaría del
    // alcance global y esos botones dejarían de funcionar. Se tratan
    // igual que los compartidos (se ejecutan una sola vez) hasta que esas
    // vistas se migren a addEventListener.
    // agenda.js: mismo motivo que la lista de arriba, pero por una causa
    // distinta -- envuelve TODO su código en un solo
    // document.addEventListener('DOMContentLoaded', ...), que ya se
    // disparó una sola vez durante la carga real de la página. Si se
    // re-ejecutara este archivo, ese listener nunca volvería a dispararse
    // (DOMContentLoaded no se repite en el mismo documento) y la página
    // quedaría sin ningún bind en la segunda visita.
    var SCRIPTS_GLOBALES_LEGACY = [
        '/assets/js/portalWeb/configuracion/ambiente.js',
        '/assets/js/administracion/sistema_seguridad/Banners_AccesosRapidos.js',
        '/assets/js/portalWeb/contenido/contenido.js',
        '/assets/js/administracion/sistema_seguridad/usuarios.js',
        '/assets/js/portalWeb/contenido/nueva_publicacion_api.js',
        '/assets/js/portalWeb/contenido/bolsa_laboral.js',
        '/assets/js/portalWeb/contenido/agenda.js',
    ];

    function esScriptDeUnaSolaEjecucion(src) {
        if (src.indexOf('/assets/js/shared/') !== -1) {
            return true;
        }
        return SCRIPTS_GLOBALES_LEGACY.some(function (ruta) {
            return src.indexOf(ruta) !== -1;
        });
    }

    function aplicarEstilos(hrefs) {
        hrefs.forEach(function (href) {
            if (document.querySelector('link[rel="stylesheet"][href="' + href + '"]')) {
                return;
            }
            var link = document.createElement('link');
            link.rel = 'stylesheet';
            link.href = href;
            document.head.appendChild(link);
        });
    }

    function reejecutarScripts(scripts) {
        scripts.forEach(function (item) {
            if (item.src) {
                var existente = document.querySelector('script[src="' + item.src + '"]');

                if (esScriptDeUnaSolaEjecucion(item.src)) {
                    // Compartido (o vista todavía sin migrar a
                    // addEventListener): nunca se duplica.
                    if (existente) {
                        return;
                    }
                } else if (existente) {
                    // Propio de la página: SIEMPRE se re-ejecuta al volver
                    // a entrar por AJAX -- si no, los elementos recién
                    // insertados por el innerHTML de arriba quedarían sin
                    // sus event listeners (los que el primer insert
                    // registró apuntaban a nodos que ya no existen). Se
                    // quita el <script> viejo e inserta uno nuevo:
                    // insertar un <script src> siempre dispara su
                    // ejecución, aunque el navegador ya tenga el archivo
                    // en caché. Cada uno de estos archivos está envuelto
                    // en su propia IIFE, así que volver a ejecutarlos no
                    // choca con un "Identifier ya declarado" de un
                    // let/const de nivel superior.
                    existente.remove();
                }

                var externo = document.createElement('script');
                // Un <script> creado por JS es async por defecto: el
                // navegador lo ejecuta apenas termina de descargarlo, sin
                // importar el orden en que se insertó. Con async=false
                // vuelve a comportarse como un <script> normal del HTML
                // parseado -- se ejecuta en el mismo orden en que se
                // insertó, esperando a que el anterior termine. Sin esto,
                // una librería (ej. chart.umd.min.js) y el script de la
                // página que la usa (dashboard.js) podían ejecutarse en
                // cualquier orden.
                externo.async = false;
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
