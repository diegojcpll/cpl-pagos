/* =============================================================================
   Fondo de la imagen de las tarjetas (componente card-principal2)

   El fondo difuminado queda muy bien con fotos, pero con un logo de fondo blanco (o de un solo
   color) deja franjas manchadas a los lados de la imagen. Este script mira el borde de la imagen:
   si es uniforme (blanco o un color liso), el fondo de la caja se rellena con ESE color y la imagen
   se funde con la tarjeta; si es una foto, se conserva el difuminado.

   Solo marca  data-fondo="solido"  y la variable --media-solid; el aspecto lo define
   assets/css/card-principal.css. Si el navegador no deja leer la imagen (otro dominio) o algo falla,
   no hace nada y queda el difuminado de siempre.
   ============================================================================= */
(function () {
    'use strict';

    var MUESTRA = 40;          // la imagen se reduce a 40x40 solo para leer sus bordes
    var DESVIO_MAXIMO = 22;    // cuánto pueden variar los bordes para considerarlos "lisos"
    var BLANCO_MINIMO = 225;   // por encima de esto en R, G y B se toma como blanco
    var PROPORCION_BLANCO = 0.7; // si el 70 % del borde es blanco, el fondo se considera blanco (logo que toca el borde)

    function colorDeBorde(img) {
        var canvas = document.createElement('canvas');
        canvas.width = MUESTRA;
        canvas.height = MUESTRA;
        var ctx = canvas.getContext('2d', { willReadFrequently: true });

        // Fondo blanco: un PNG transparente se evalúa como si estuviera sobre la tarjeta blanca.
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, MUESTRA, MUESTRA);
        ctx.drawImage(img, 0, 0, MUESTRA, MUESTRA);

        var datos = ctx.getImageData(0, 0, MUESTRA, MUESTRA).data;
        var r = [], g = [], b = [], blancos = 0;

        function tomar(x, y) {
            var i = (y * MUESTRA + x) * 4;
            r.push(datos[i]);
            g.push(datos[i + 1]);
            b.push(datos[i + 2]);

            if (datos[i] >= BLANCO_MINIMO && datos[i + 1] >= BLANCO_MINIMO && datos[i + 2] >= BLANCO_MINIMO) {
                blancos++;
            }
        }

        for (var k = 0; k < MUESTRA; k++) {
            tomar(k, 0);
            tomar(k, MUESTRA - 1);
            tomar(0, k);
            tomar(MUESTRA - 1, k);
        }

        function media(v) { return v.reduce(function (a, c) { return a + c; }, 0) / v.length; }
        function desvio(v, m) {
            return Math.sqrt(v.reduce(function (a, c) { return a + (c - m) * (c - m); }, 0) / v.length);
        }

        var mr = media(r), mg = media(g), mb = media(b);
        // Un logo cuyo dibujo toca el borde en algún punto: la mayor parte del borde sigue siendo blanca.
        if (blancos / r.length >= PROPORCION_BLANCO) {
            return 'rgb(255, 255, 255)';
        }

        var liso = Math.max(desvio(r, mr), desvio(g, mg), desvio(b, mb)) <= DESVIO_MAXIMO;

        if (!liso) {
            return null;
        }

        if (mr >= BLANCO_MINIMO && mg >= BLANCO_MINIMO && mb >= BLANCO_MINIMO) {
            return 'rgb(255, 255, 255)';
        }

        return 'rgb(' + Math.round(mr) + ', ' + Math.round(mg) + ', ' + Math.round(mb) + ')';
    }

    function evaluar(media) {
        var img = media.querySelector('img.cpl-card-principal__image');

        if (!img || media.dataset.fondoEvaluado === '1') {
            return;
        }

        media.dataset.fondoEvaluado = '1';

        try {
            var color = colorDeBorde(img);

            if (color) {
                media.style.setProperty('--media-solid', color);
                media.dataset.fondo = 'solido';
            }
        } catch (error) {
            // Imagen de otro dominio sin permiso de lectura: se deja el difuminado.
        }
    }

    function preparar(media) {
        var img = media.querySelector('img.cpl-card-principal__image');

        if (!img) {
            return;
        }

        if (img.complete && img.naturalWidth > 0) {
            evaluar(media);
        } else {
            img.addEventListener('load', function () { evaluar(media); }, { once: true });
        }
    }

    function iniciar() {
        document.querySelectorAll('.cpl-card-principal2 .cpl-card-principal__media').forEach(preparar);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', iniciar);
    } else {
        iniciar();
    }
})();
