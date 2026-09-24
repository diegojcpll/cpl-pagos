<?php
// ==============================================================================
// VISTA: Inicio administrativo (selección de módulo)
// NOTA: Sesión y datos ($nombreUsuario, etc.) los arma HomeController.
// ==============================================================================
?>
<!DOCTYPE html>
<html lang="es">

<?php require VIEWS_PATH . '/layout/admin_head.php'; ?>

<body class="admin-module-selection-page">

    <?php require VIEWS_PATH . '/layout/admin_topbar.php'; ?>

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

                <!-- Administración / Portal Web -->
                <a
                    class="module-card"
                    href="<?= e(url('/dashboard')); ?>"
                    aria-label="Ingresar al módulo de Administración">
                    <div class="module-card__visual">
                        <div class="module-card__placeholder">
                            <img
                                class="module-card__image"
                                src="<?= e(asset('/assets/img/inicio-admin/Portal_Web.png')); ?>"
                                alt="Administración">
                        </div>
                    </div>
                    <div class="module-card__content">
                        <h2>ADMINISTRACIÓN PORTAL WEB</h2>
                        <p>Accede al portal web, contenido, configuración y ajustes del sistema.</p>
                    </div>
                </a>

                <!-- Colegiatura -->
                <a
                    class="module-card"
                    href="<?= e(url('/colegiatura_dashboard')); ?>"
                    aria-label="Ingresar al módulo de Colegiatura">
                    <div class="module-card__visual">
                        <div class="module-card__placeholder">
                            <img
                                class="module-card__image"
                                src="<?= e(asset('/assets/img/inicio-admin/Colegiatura.png')); ?>"
                                alt="Módulo de Colegiatura">
                        </div>
                    </div>
                    <div class="module-card__content">
                        <h2>COLEGIATURA</h2>
                        <p>Gestiona información de la colegiatura y de los colegiados.</p>
                    </div>
                </a>

                <!-- Eventos -->
                <a
                    class="module-card"
                    href="<?= e(url('/eventos_dashboard')); ?>"
                    aria-labelledby="moduleEventosTitle">
                    <div class="module-card__visual">
                        <div class="module-card__placeholder">
                            <img
                                class="module-card__image"
                                src="<?= e(asset('/assets/img/inicio-admin/Eventos.png')); ?>"
                                alt="Módulo de Eventos">
                        </div>
                    </div>
                    <div class="module-card__content">
                        <div class="module-card__heading">
                            <h2 id="moduleEventosTitle">Eventos</h2>
                        </div>
                        <p>Administra información de eventos, conferencias y actividades relacionadas.</p>
                    </div>
                </a>

                <!-- Pagos (aún no migrado a rutas: sigue siendo una página .php directa) -->
                <a
                    class="module-card module-card--pagos"
                    href="<?= e($basePath . '/portal-admin/pagos/dashboard.php'); ?>"
                    aria-labelledby="modulePagosTitle">
                    <div class="module-card__visual">
                        <div class="module-card__placeholder">
                            <img
                                class="module-card__image"
                                src="<?= e(asset('/assets/img/inicio-admin/Pagos.png')); ?>"
                                alt="Módulo de Pagos">
                        </div>
                    </div>
                    <div class="module-card__content">
                        <div class="module-card__heading">
                            <h2 id="modulePagosTitle">Pagos</h2>
                        </div>
                        <p>Gestiona los pagos, obligaciones y movimientos relacionados.</p>
                    </div>
                </a>

            </div>

        </section>

    </main>

    <script src="<?= e(asset('/assets/js/shared/admin-menu.js')); ?>"></script>
</body>

</html>
