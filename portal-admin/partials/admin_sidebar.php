<?php
// PUENTE TEMPORAL: las páginas antiguas (Pagos/, Sistema_Seguridad/, estructura/, ...)
// todavía incluyen partials/; el layout real vive en views/layout/.
// Borrar esta carpeta cuando esas páginas pasen a routes/ + views/.
require dirname(__DIR__) . '/views/layout/admin_sidebar.php';
