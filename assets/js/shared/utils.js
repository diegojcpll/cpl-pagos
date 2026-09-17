/**
 * Utilidades JS compartidas por todo el panel administrativo.
 * Se carga en admin_head.php (una sola vez por página), antes que el JS
 * propio de cada módulo, por lo que estas funciones quedan disponibles
 * como globales para cualquier script que se cargue después.
 */

// Escapa texto antes de insertarlo como HTML, para evitar XSS al pintar
// datos que vienen del servidor (nombres, descripciones, etc.) en el DOM.
function escaparHtml(valor) {
    return String(valor ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}
