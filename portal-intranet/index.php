<?php
// Incluir configuración centralizada de rutas base
require_once __DIR__ . '/../config/basePath.php';

// Punto de entrada del portal-intranet (antes redirigia al portal público,
// porque vivia en la raiz del repo compartida con portal-public/ y
// portal-colegiado/; ahora que portal-intranet/ es su propia carpeta
// autocontenida -- pensada para desplegarse con su propio dominio/DocumentRoot --
// entrar aqui sin sesion debe llevar directo al login del panel).
header('Location: ' . INTRANET_BASE . '/login_admin.php');

?>