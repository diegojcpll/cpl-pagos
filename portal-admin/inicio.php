<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/basePath.php';
require_once __DIR__ . '/../api/auth.php';

/*
|--------------------------------------------------------------------------
| Protección de la página
|--------------------------------------------------------------------------
*/

requireLogin('/login_admin.php');

/*
|--------------------------------------------------------------------------
| Configuración de la página
|--------------------------------------------------------------------------
*/

$pageTitle = 'Inicio administrativo';
$currentSection = 'inicio_admin';
$currentSubsection = '';

$usuario = currentUser();

$nombreUsuario = trim(
    (string) ($usuario['nombres'] ?? '')
);

if ($nombreUsuario === '') {
    $nombreUsuario = trim(
        (string) ($usuario['username'] ?? 'Administrador')
    );
}

/*
|--------------------------------------------------------------------------
| Función para escapar contenido
|--------------------------------------------------------------------------
*/

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES,
            'UTF-8'
        );
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<?php require __DIR__ . '/partials/admin_head.php'; ?>

<body class="admin-module-selection-page">

    <?php require __DIR__ . '/partials/admin_topbar.php'; ?>

    <main class="module-selection">

        <section
            class="module-selection__container"
            aria-labelledby="moduleSelectionTitle">
            <!-- Encabezado -->
            <header class="module-selection__header">

                <h1 id="moduleSelectionTitle">
                    Bienvenido, <?= e($nombreUsuario); ?>
                </h1>

                <p>
                    Selecciona el módulo administrativo
                    al que deseas ingresar.
                </p>

            </header>

            <!-- Opciones principales -->
            <div class="module-selection__grid">

                <!-- Administración (antes "Portal web" -- ahora "Portal
                     web" es un ítem dentro de este módulo, ver
                     admin_menu.php) -->
                <a
                    class="module-card"
                    href="<?= e($basePath . '/portal-admin/dashboard.php'); ?>"
                    aria-label="Ingresar al módulo de Administración">
                    <div class="module-card__visual">

                        <!-- Imagen provisional -->
                        <div class="module-card__placeholder">
                            <img
                                class="module-card__image"
                                src="<?= e($basePath); ?>/assets/img/inicio-admin/Portal_Web.png"
                                alt="Administración">
                        </div>

                    </div>

                    <div class="module-card__content">

                        <h2>ADMINISTRACIÓN PORTAL WEB</h2>

                        <p>
                            Accede al portal web, contenido, configuración y ajustes del sistema.
                        </p>

                    </div>
                </a>

                <!-- Colegiatura -->
                <a
                    class="module-card"
                    href="<?= e($basePath . '/portal-admin/colegiatura/dashboard.php'); ?>"
                    aria-label="Ingresar al módulo de Colegiatura">
                    <div class="module-card__visual">

                        <!-- Imagen provisional hasta recibir la definitiva -->
                        <div class="module-card__placeholder">
                            <img
                                class="module-card__image"
                                src="<?= e($basePath); ?>/assets/img/inicio-admin/Colegiatura.png"
                                alt="Módulo de Colegiatura">
                        </div>

                    </div>

                    <div class="module-card__content">

                        <h2>COLEGIATURA</h2>

                        <p>
                            Gestiona información de la colegiatura y de los colegiados.
                        </p>

                    </div>
                </a>

                <!-- Eventos -->
                <a
                    class="module-card"
                    href="<?= e($basePath . '/portal-admin/eventos/dashboard.php'); ?>"
                    aria-labelledby="moduleEventosTitle">
                    <div class="module-card__visual">

                        <div class="module-card__placeholder">
                            <img
                                class="module-card__image"
                                src="<?= e($basePath); ?>/assets/img/inicio-admin/Eventos.png"
                                alt="Módulo de Eventos">
                        </div>

                    </div>

                    <div class="module-card__content">

                        <div class="module-card__heading">
                            <h2 id="moduleEventosTitle">
                                Eventos
                            </h2>
                        </div>

                        <p>
                            Administra información de eventos, conferencias y actividades relacionadas.
                        </p>

                    </div>
                </a>

                <!-- Pagos -->
                <a
                    class="module-card module-card--pagos"
                    href="<?= e($basePath . '/portal-admin/pagos/dashboard.php'); ?>"
                    aria-labelledby="modulePagosTitle">
                    <div class="module-card__visual">

                        <div class="module-card__placeholder">
                            <img
                                class="module-card__image"
                                src="<?= e($basePath); ?>/assets/img/inicio-admin/Pagos.png"
                                alt="Módulo de Pagos">
                        </div>

                    </div>

                    <div class="module-card__content">

                        <div class="module-card__heading">
                            <h2 id="modulePagosTitle">
                                Pagos
                            </h2>
                        </div>

                        <p>
                            Gestiona los pagos, obligaciones y movimientos relacionados.
                        </p>
                    </div>
                </a>



            </div>

        </section>

    </main>
    <script src="<?= e($basePath); ?>/assets/js/shared/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
</body>

</html>