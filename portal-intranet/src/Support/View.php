<?php

declare(strict_types=1);

namespace PortalIntranet\Support;

/**
 * Renderiza una vista de views/ pasándole las variables que armó el
 * controlador. Las vistas no tienen lógica de negocio: solo pintan lo que
 * reciben ($pageTitle, $canCreateX, etc.) más $basePath y $assetUrl.
 *
 * Soporte de navegación AJAX (ver assets/js/shared/admin-ajax-nav.js):
 * cuando la petición trae el header X-Requested-With: XMLHttpRequest, en
 * vez de imprimir el documento HTML completo (doctype/head/topbar/
 * sidebar/main/scripts) se captura, se recorta solo <section
 * class="admin-content"> (que incluye <main>), los <div
 * class="maintenance-modal"> que queden FUERA de ese contenedor (varias
 * vistas los ponen como hermanos de #adminLayout a nivel de <body> a
 * propósito, para que el overflow/scroll de .admin-content no los
 * recorte -- ver recortarFragmento()), los <link rel="stylesheet"> del
 * <head> (la CSS propia de la página, ver $cssSectionMap en
 * admin_head.php -- el cliente solo reemplaza .admin-content, así que
 * sin esto una página cuya hoja de estilos nunca se cargó antes se
 * vería sin estilos) y los <script> que la vista agrega después de
 * #adminLayout (los específicos de esa página), y se devuelve todo como
 * JSON. No hay que tocar cada vista para esto: todas ya siguen el mismo
 * layout (admin_head/admin_topbar/admin_sidebar + <section
 * class="admin-content">), así que el recorte funciona igual para
 * cualquiera.
 */
final class View
{
    /** @param array<string,mixed> $datos */
    public static function render(string $vista, array $datos = []): void
    {
        if (!is_file($vista)) {
            http_response_code(500);
            die('Error crítico: no se encuentra la vista en ' . $vista);
        }

        $datos += [
            'basePath' => INTRANET_BASE,
            'assetUrl' => INTRANET_BASE . '/public',
        ];

        $esAjax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';

        if (!$esAjax) {
            self::incluir($vista, $datos);
            return;
        }

        ob_start();
        self::incluir($vista, $datos);
        $html = ob_get_clean();

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(self::recortarFragmento($html), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** @param array<string,mixed> $datos */
    private static function incluir(string $vista, array $datos): void
    {
        // Closure estática: la vista solo ve $datos, no el controlador ($this).
        (static function (string $__vista, array $__datos): void {
            extract($__datos, EXTR_SKIP);
            require $__vista;
        })($vista, $datos);
    }

    /** @return array{title: string, content: string, styles: list<string>, modales: string, scripts: list<array{src: ?string, inline: ?string}>} */
    private static function recortarFragmento(string $html): array
    {
        // El parser HTML de libxml2 no trata <script> como texto crudo: si
        // su contenido incluye un "<" o ">" suelto (ej. "a > b", o una
        // regex /</g -- visto en vivo en identidad_visual.php, corrompía el
        // JS con "SyntaxError: missing ) after argument list"), lo
        // interpreta como el inicio/fin de una etiqueta HTML y descarta lo
        // que hay en el medio. Se guarda el contenido real de cada <script>
        // aparte (por regex, sobre el HTML crudo) y se reinyecta después de
        // parsear, en vez de confiar en $nodo->textContent.
        // La alternativa "<!--.*?-->" evita que un <script>...</script> que
        // esté comentado (ej. admin_head.php trae uno de ejemplo dentro de
        // un comentario) se cuente como script real: sin ella, el regex lo
        // encuentra igual que uno de verdad y el conteo queda desalineado
        // con los <script> que sí ve DOMDocument, mezclando el contenido
        // de un script con el de otro.
        $scriptsCrudos = [];
        $htmlParaDom = preg_replace_callback(
            '/<!--.*?-->|(<script\b[^>]*>)(.*?)(<\/script>)/is',
            function (array $m) use (&$scriptsCrudos): string {
                if (!isset($m[1])) {
                    return $m[0];
                }
                $scriptsCrudos[] = $m[2];
                return $m[1] . $m[3];
            },
            $html
        );
        $htmlParaDom = $htmlParaDom ?? $html;

        $doc = new \DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8">' . $htmlParaDom, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        $xpath = new \DOMXPath($doc);

        // Empareja cada <script> del DOM ya parseado (vacío de contenido)
        // con su texto crudo original, en el mismo orden en que aparecen.
        $scriptCrudoPorNodo = new \SplObjectStorage();
        $i = 0;
        foreach ($xpath->query('//script') as $nodoScript) {
            $scriptCrudoPorNodo[$nodoScript] = $scriptsCrudos[$i] ?? '';
            $i++;
        }

        $titulo = $xpath->query('//title')->item(0);
        $contenido = $xpath->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' admin-content ')]")->item(0);
        $layout = $xpath->query('//*[@id="adminLayout"]')->item(0);

        // CSS propia de la página (ej. categorias.css, agregada por
        // $cssSectionMap en admin_head.php -- ver ese archivo): el cliente
        // solo reemplaza .admin-content, nunca el <head>, así que si el
        // usuario llega por AJAX a una página cuya hoja de estilos nunca se
        // cargó antes, se vería sin esos estilos. Se manda la lista de
        // <link rel="stylesheet"> del <head> para que el cliente agregue
        // los que falten (ver aplicarEstilos() en admin-ajax-nav.js).
        $styles = [];
        foreach ($xpath->query('//link[@rel="stylesheet"]') as $link) {
            $href = $link->getAttribute('href');
            if ($href !== '') {
                $styles[] = $href;
            }
        }

        // Modales que viven FUERA de .admin-content: bastantes vistas (ej.
        // familiar.php, sanciones.php, tickets.php -- ~20 de las ~65) ponen
        // sus <div class="maintenance-modal"> como hermanos de #adminLayout,
        // a nivel de <body>, en vez de anidarlos dentro de .admin-content
        // como el resto. Es a propósito (evita que el overflow/scroll de
        // .admin-content los recorte, mismo motivo por el que el menú
        // desplegable de un <select> se movió a position:fixed en
        // document.body -- ver custom-select.js), pero significa que
        // recortar solo .admin-content los deja afuera del fragmento. Se
        // capturan aparte (los que YA están dentro de .admin-content no se
        // duplican acá) para que el cliente los reinserte en <body>.
        $modales = '';
        foreach ($xpath->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' maintenance-modal ')]") as $modal) {
            if ($contenido !== null && $xpath->query('ancestor::*[contains(concat(" ", normalize-space(@class), " "), " admin-content ")]', $modal)->length > 0) {
                continue;
            }
            $modales .= $doc->saveHTML($modal);
        }

        // Otros modales sueltos a nivel de <body> que NO llevan la clase
        // maintenance-modal (ej. agenda.php: modal-backdrop y
        // agenda-upload-overlay; publicaciones: modal-upload-overlay). Sin
        // esto, al entrar por AJAX desde el menú el modal no existía y
        // botones como «Agregar archivos» de Agenda no hacían nada.
        if ($layout !== null) {
            for ($nodo = $layout->nextSibling; $nodo !== null; $nodo = $nodo->nextSibling) {
                if (!($nodo instanceof \DOMElement)) {
                    continue;
                }
                $etiqueta = strtolower($nodo->tagName);
                if (in_array($etiqueta, ['script', 'link', 'style', 'noscript'], true)) {
                    continue;
                }
                $clases = ' ' . preg_replace('/\s+/', ' ', trim($nodo->getAttribute('class'))) . ' ';
                if (str_contains($clases, ' maintenance-modal ') || str_contains($clases, ' cs-select__menu ')) {
                    continue; // los maintenance-modal ya se capturaron arriba
                }
                $pistas = $clases . ' ' . $nodo->getAttribute('id');
                if (preg_match('/modal|overlay|backdrop/i', $pistas) === 1) {
                    $modales .= $doc->saveHTML($nodo);
                }
            }
        }

        $scripts = [];
        if ($layout !== null) {
            // Scripts que la vista agrega DESPUÉS de #adminLayout (los
            // específicos de esa página) -- los compartidos (admin-menu.js,
            // etc.) también se repiten ahí, el cliente los deduplica por
            // src antes de reinyectarlos, así que no hace falta filtrarlos
            // aquí.
            $nodo = $layout->nextSibling;
            while ($nodo !== null) {
                if ($nodo instanceof \DOMElement && strtolower($nodo->tagName) === 'script') {
                    $scripts[] = [
                        'src' => $nodo->getAttribute('src') ?: null,
                        'inline' => $nodo->getAttribute('src') ? null : ($scriptCrudoPorNodo[$nodo] ?? $nodo->textContent),
                    ];
                }
                $nodo = $nodo->nextSibling;
            }
        }

        return [
            'title' => $titulo !== null ? $titulo->textContent : '',
            'content' => $contenido !== null ? self::innerHtml($contenido) : $html,
            'styles' => $styles,
            'modales' => $modales,
            'scripts' => $scripts,
        ];
    }

    private static function innerHtml(\DOMElement $nodo): string
    {
        $html = '';
        foreach ($nodo->childNodes as $hijo) {
            $html .= $nodo->ownerDocument->saveHTML($hijo);
        }

        return $html;
    }
}
