/* Paginación de Convenios y Reconocimientos en el inicio del portal.
   Cada cuadrícula marcada con [data-home-paginado] se pagina por separado: 2 filas por página
   (las columnas salen de --home-cols en home.css). Si caben en 2 filas no se muestra nada.
   Sin JavaScript se ven todas las tarjetas, igual que antes. */
(function () {
    'use strict';

    var FILAS_POR_PAGINA = 2;
    var PUNTOS_ESCRITORIO = 7;
    var PUNTOS_MOVIL = 5;
    var FLECHA_IZQ = '<svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="15 18 9 12 15 6"></polyline></svg>';
    var FLECHA_DER = '<svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="9 18 15 12 9 6"></polyline></svg>';

    function columnas(grid) {
        var v = parseInt(getComputedStyle(grid).getPropertyValue('--home-cols'), 10);
        return v > 0 ? v : 1;
    }

    function maxPuntos() {
        return window.matchMedia('(max-width: 700px)').matches ? PUNTOS_MOVIL : PUNTOS_ESCRITORIO;
    }

    function iniciar(grid) {
        var items = Array.prototype.filter.call(grid.children, function (el) {
            return el.tagName === 'ARTICLE';
        });
        var total = items.length;
        if (total === 0) return;

        var etiqueta = grid.getAttribute('data-home-paginado') || 'contenido';
        var pagina = 0;
        var porPagina = columnas(grid) * FILAS_POR_PAGINA;

        var caja = document.createElement('div');
        caja.className = 'home-pager';
        caja.hidden = true;
        caja.innerHTML =
            '<nav class="home-pager__nav" aria-label="Paginación de ' + etiqueta + '">' +
                '<button type="button" class="home-pager__arrow" data-dir="-1" aria-label="Página anterior">' + FLECHA_IZQ + '</button>' +
                '<div class="home-pager__dots"></div>' +
                '<span class="home-pager__count"></span>' +
                '<button type="button" class="home-pager__arrow" data-dir="1" aria-label="Página siguiente">' + FLECHA_DER + '</button>' +
            '</nav>' +
            '<p class="home-pager__info" aria-live="polite"></p>';
        grid.parentNode.insertBefore(caja, grid.nextSibling);

        var puntos = caja.querySelector('.home-pager__dots');
        var contador = caja.querySelector('.home-pager__count');
        var info = caja.querySelector('.home-pager__info');
        var anterior = caja.querySelector('[data-dir="-1"]');
        var siguiente = caja.querySelector('[data-dir="1"]');

        function totalPaginas() {
            return Math.ceil(total / porPagina);
        }

        function pintarPuntos(paginas) {
            var max = maxPuntos();
            var desde = 0;
            var hasta = paginas;
            if (paginas > max) {
                desde = Math.min(Math.max(pagina - Math.floor(max / 2), 0), paginas - max);
                hasta = desde + max;
            }
            var html = '';
            for (var i = desde; i < hasta; i++) {
                var actual = i === pagina;
                var borde = paginas > max && !actual && ((i === desde && desde > 0) || (i === hasta - 1 && hasta < paginas));
                html += '<button type="button" class="home-pager__dot' + (borde ? ' home-pager__dot--edge' : '') + '"' +
                    ' data-pagina="' + i + '" aria-label="Ir a la página ' + (i + 1) + '"' +
                    (actual ? ' aria-current="page"' : '') + '></button>';
            }
            puntos.innerHTML = html;
            contador.textContent = paginas > max ? (pagina + 1) + ' de ' + paginas : '';
        }

        function pintar(animar) {
            var paginas = totalPaginas();
            if (pagina > paginas - 1) pagina = paginas - 1;
            if (pagina < 0) pagina = 0;

            var desde = pagina * porPagina;
            var hasta = Math.min(total, desde + porPagina);
            var paginar = paginas > 1;

            items.forEach(function (el, i) {
                el.hidden = paginar && (i < desde || i >= hasta);
            });

            caja.hidden = !paginar;
            if (!paginar) return;

            pintarPuntos(paginas);
            anterior.disabled = pagina === 0;
            siguiente.disabled = pagina === paginas - 1;
            info.textContent = 'Mostrando ' + (desde + 1) + '–' + hasta + ' de ' + total;

            if (animar) {
                grid.classList.remove('home-grid--cambio');
                void grid.offsetWidth;
                grid.classList.add('home-grid--cambio');
            }
        }

        function ir(nueva, enfocarPunto) {
            var paginas = totalPaginas();
            nueva = Math.min(Math.max(nueva, 0), paginas - 1);
            if (nueva === pagina) return;
            pagina = nueva;
            pintar(true);
            if (enfocarPunto) {
                var boton = puntos.querySelector('[data-pagina="' + pagina + '"]');
                if (boton) boton.focus();
            }
        }

        caja.addEventListener('click', function (e) {
            var flecha = e.target.closest('.home-pager__arrow');
            if (flecha && !flecha.disabled) {
                ir(pagina + parseInt(flecha.getAttribute('data-dir'), 10), false);
                return;
            }
            var punto = e.target.closest('.home-pager__dot');
            if (punto) ir(parseInt(punto.getAttribute('data-pagina'), 10), true);
        });

        var temporizador = null;
        function recalcular() {
            var nuevo = columnas(grid) * FILAS_POR_PAGINA;
            if (nuevo === porPagina) {
                if (!caja.hidden) pintarPuntos(totalPaginas());
                return;
            }
            var primero = pagina * porPagina;
            porPagina = nuevo;
            pagina = Math.floor(primero / porPagina);
            pintar(false);
        }
        window.addEventListener('resize', function () {
            clearTimeout(temporizador);
            temporizador = setTimeout(recalcular, 150);
        });

        pintar(false);
    }

    function arrancar() {
        Array.prototype.forEach.call(document.querySelectorAll('[data-home-paginado]'), iniciar);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', arrancar);
    } else {
        arrancar();
    }
})();
