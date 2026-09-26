<?php
// Incluimos la configuración de rutas si no se ha incluido antes
require_once __DIR__ . '/../../config/basePath.php';

$colegiadoMenu = [
    ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'fa-solid fa-table-columns', 'url' => BASE_PATH . '/portal-colegiado/dashboard.php'],
    ['key' => 'perfil', 'label' => 'Perfil de usuario', 'icon' => 'fa-solid fa-user-pen', 'url' => BASE_PATH . '/portal-colegiado/perfil/index.php'],
    ['key' => 'habilidad', 'label' => 'Mi Habilidad', 'icon' => 'fa-solid fa-id-card-clip', 'url' => BASE_PATH . '/portal-colegiado/habilidad/index.php'],
    ['key' => 'eventos', 'label' => 'Cursos y eventos', 'icon' => 'fa-solid fa-chalkboard-user', 'url' => BASE_PATH . '/portal-colegiado/eventos/index.php'],
    ['key' => 'Pagos', 'label' => 'Mis Pagos', 'icon' => 'fa-solid fa-credit-card', 'url' => BASE_PATH . '/portal-colegiado/Pagos/index.php'],
    ['key' => 'tramites', 'label' => 'Buzón de Trámites', 'icon' => 'fa-solid fa-inbox', 'url' => BASE_PATH . '/portal-colegiado/tramites/index.php'],
    ['key' => 'correo', 'label' => 'Correo Institucional', 'icon' => 'fa-solid fa-envelope-open-text', 'url' => BASE_PATH . '/portal-colegiado/correo/index.php'],
    ['key' => 'soporte', 'label' => 'Soporte y Ayuda', 'icon' => 'fa-solid fa-circle-question', 'url' => BASE_PATH . '/portal-colegiado/soporte/index.php'],
];