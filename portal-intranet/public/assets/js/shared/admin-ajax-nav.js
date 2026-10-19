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

        // Otros modales sueltos a nivel de <body> sin la clase maintenance-modal
        // (Agenda: modal-backdrop y agenda-upload-overlay; Publicaciones:
        // modal-upload-overlay). El servidor los manda en datos.modales; aquí se
        // mudan los de la carga completa para que no queden duplicados por id.
        Array.prototype.slice.call(document.body.children).forEach(function (el) {
            if (el === contenedorModales || el.id === 'adminLayout' || el.tagName === 'SCRIPT') {
                return;
            }
            if (el.classList.contains('maintenance-modal') || el.classList.contains('cs-select__menu')) {
                return;
            }
            if (/modal|overlay|backdrop/i.test(el.className + ' ' + el.id)) {
                contenedorModales.appendChild(el);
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

            await reejecutarScripts(datos.scripts || []);
            marcarLinkActivo(url);

            if (agregarHistorial) {
                history.pushState({ ajaxNav: true }, '', url);
            }

            // Antes se hacia destino.scrollIntoView({block:'start'}), pero eso
            // alinea el CONTENIDO con el borde superior del viewport -- como
            // la topbar va ANTES del contenido en el documento, ese scroll
            // termina tapando la topbar en vez de mostrar la pagina "desde el
            // inicio" como en una carga completa normal.
            window.scrollTo({ top: 0, left: 0, behavior: 'instant' });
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
    var SCRIPTS_GLOBALES_LEGACY = [
        '/assets/js/portalWeb/contenido/contenido.js',
        '/assets/js/portalWeb/contenido/nueva_publicacion_api.js',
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

    // Un <script src> creado por JS es async por defecto: el navegador lo
    // ejecuta apenas termina de descargarlo, no en el orden en que se
    // insertó. Poner async=false arregla el orden ENTRE scripts externos
    // (ver comentario más abajo), pero no basta para intercalar con los
    // inline: appendChild() de uno externo vuelve al toque (no espera la
    // descarga), así que un forEach que fuera insertando todo sin esperar
    // ejecutaba cualquier <script> inline ANTES de que un externo previo
    // (ej. contenido.js, que define initToggles()) terminara de cargar --
    // "initToggles is not defined". Por eso esta función recorre la lista
    // en orden estricto y con await, esperando el 'load' de cada externo
    // antes de seguir con el siguiente, igual que haría el parser del HTML
    // con un documento normal.
    function cargarScript(item) {
        return new Promise(function (resolve) {
            if (!item.src) {
                var inline = document.createElement('script');
                inline.textContent = item.inline;
                document.body.appendChild(inline);
                resolve();
                return;
            }

            var existente = document.querySelector('script[src="' + item.src + '"]');

            if (esScriptDeUnaSolaEjecucion(item.src)) {
                // Compartido (o vista todavía sin migrar a
                // addEventListener): nunca se duplica.
                if (existente) {
                    resolve();
                    return;
                }
            } else if (existente) {
                // Propio de la página: SIEMPRE se re-ejecuta al volver a
                // entrar por AJAX -- si no, los elementos recién
                // insertados por el innerHTML de arriba quedarían sin sus
                // event listeners (los que el primer insert registró
                // apuntaban a nodos que ya no existen). Se quita el
                // <script> viejo e inserta uno nuevo: insertar un
                // <script src> siempre dispara su ejecución, aunque el
                // navegador ya tenga el archivo en caché. Cada uno de
                // estos archivos está envuelto en su propia IIFE, así que
                // volver a ejecutarlos no choca con un "Identifier ya
                // declarado" de un let/const de nivel superior.
                existente.remove();
            }

            var externo = document.createElement('script');
            externo.async = false;
            externo.src = item.src;
            externo.onload = resolve;
            externo.onerror = resolve;
            document.body.appendChild(externo);
        });
    }

    async function reejecutarScripts(scripts) {
        for (var i = 0; i < scripts.length; i++) {
            await cargarScript(scripts[i]);
        }
    }

    // El sidebar (admin_sidebar.php) nunca se reemplaza entre navegaciones
    // por AJAX -- solo .admin-content -- así que las clases is-active/
    // has-active/is-open que PHP calcula en la carga completa
    // ($isParentActive/$hasActiveChild/$isSubgroupActive) se quedan
    // pegadas a la sección anterior si esta función no las recalcula
    // también en el propio cliente: antes solo se marcaba el <a> final
    // (ítem hoja), nunca el botón toggle de su grupo/subgrupo ("carpeta"),
    // así que esa carpeta dejaba de verse resaltada/abierta al llegar por
    // AJAX en vez de por una carga completa.
    function marcarLinkActivo(url) {
        var destino = new URL(url, window.location.origin);
        var ruta = destino.pathname;

        document.querySelectorAll('.admin-sidebar__group.has-active').forEach(function (grupo) {
            grupo.classList.remove('has-active', 'is-open');
        });
        document.querySelectorAll('[data-toggle-menu].is-active').forEach(function (boton) {
            boton.classList.remove('is-active');
            boton.setAttribute('aria-expanded', 'false');
        });

        var linkActivo = null;

        document.querySelectorAll('.admin-sidebar__link, .admin-sidebar__sublink').forEach(function (link) {
            // Los botones toggle ("Colegiado", "Administrar", etc.) no
            // tienen href real -- su estado se recalcula más abajo, a
            // partir de si son ancestros del <a> que sí coincide con la
            // ruta actual.
            if (link.matches('[data-toggle-menu]')) {
                return;
            }
            var linkUrl;
            try {
                linkUrl = new URL(link.getAttribute('href'), window.location.origin);
            } catch (e) {
                return;
            }
            // Varios ítems pueden compartir la ruta y distinguirse solo por su consulta (Reportes gráficos: ?r=1 ... ?r=8):
            // si el enlace trae consulta, también debe coincidir.
            var esActivo = linkUrl.pathname === ruta && (linkUrl.search === '' || linkUrl.search === destino.search);
            link.classList.toggle('is-active', esActivo);
            if (esActivo) {
                linkActivo = link;
            }
        });

        if (!linkActivo) {
            return;
        }

        // Resalta y despliega toda la "carpeta" del link activo: cada
        // .admin-sidebar__group ancestro (hasta 2 niveles -- grupo y
        // subgrupo, ver admin_sidebar.php) y su propio botón toggle.
        var grupo = linkActivo.closest('.admin-sidebar__group');
        while (grupo) {
            grupo.classList.add('has-active', 'is-open');
            var boton = grupo.querySelector(':scope > [data-toggle-menu]');
            if (boton) {
                boton.classList.add('is-active');
                boton.setAttribute('aria-expanded', 'true');
            }
            grupo = grupo.parentElement ? grupo.parentElement.closest('.admin-sidebar__group') : null;
        }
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
