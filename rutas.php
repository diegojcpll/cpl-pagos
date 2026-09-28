<?php
// Incluir configuración centralizada de rutas base
require_once __DIR__ . '/config/basePath.php';

?>

<h2>Seleccionar vista</h2>
<p>Esto obviamente se cambiará luego</p>

<ul>
    <li>
        <a href="<?php echo "portal-public/home/ambiente.php" ?>" >Portal público</a>
        <!-- <a href="portal-public/home/index.php">Portal público</a> -->
    </li>
    <li>
        <a href="<?php echo "portal-colegiado/dashboard.php" ?>" >Portal colegiado</a>
        <!-- <a href="portal-colegiado/correo/index.php">Portal colegiado</a> -->
    </li>
    <li>
         <a href="<?php echo "portal-intranet/dashboard.php" ?>">Portal administradores</a>
         <!-- <a href="portal-intranet/dashboard.php">Portal administradores</a> -->
    </li>
    <li>
         <a href="<?php echo "test_cargos.php" ?>">Prueba de conexión</a>
         <!-- <a href="portal-intranet/dashboard.php">Portal administradores</a> -->
    </li>
</ul>
