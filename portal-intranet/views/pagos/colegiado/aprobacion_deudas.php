<?php

declare(strict_types=1);

// Pagos > Colegiado > Aprobación de deudas. El controlador ya validó login y permiso
// ("colegiado_pago" / "view"); $puedeResolver indica si además puede aprobar o
// rechazar ("deuda_aprobar"). Los datos llegan por /api/pagos/colegiado/colegiados
// (listar_solicitudes, aprobar_solicitud, rechazar_solicitud).

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<?php require_once VIEWS_PATH . '/layout/admin_head.php'; ?>

<body>

<style>
    .solicitud-sustento { max-width: 320px; white-space: normal; line-height: 1.35; }
    .solicitud-detalle { display: block; font-size: .82em; opacity: .75; margin-top: 2px; }
    #modalRechazo textarea { width: 100%; min-height: 90px; resize: vertical; }
</style>

<?php require_once VIEWS_PATH . '/layout/admin_topbar.php'; ?>

<div class="admin-layout" id="adminLayout">

    <?php require_once VIEWS_PATH . '/layout/admin_sidebar.php'; ?>

    <section class="admin-content">
        <main class="admin-page page">

            <nav class="admin-breadcrumb" aria-label="Ruta de navegación">
                <a href="<?= e($basePath . '/dashboard'); ?>">Dashboard</a>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Pagos</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Colegiado</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Aprobación de deudas</span>
            </nav>

            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Aprobación de deudas</h1>
                    <p>Las deudas registradas a personas que no son colegiadas quedan pendientes con su sustento. Solo se crean cuando otro usuario las aprueba; mientras tanto no figuran en saldos ni reportes.</p>
                </div>
            </div>

            <section class="maintenance-filter-bar">
                <div class="maintenance-filter">
                    <label for="filtroEstadoSolicitud">Estado</label>
                    <select id="filtroEstadoSolicitud" data-cs-select>
                        <option value="P" selected>Pendientes</option>
                        <option value="A">Aprobadas</option>
                        <option value="R">Rechazadas</option>
                        <option value="">Todas</option>
                    </select>
                </div>
            </section>

            <section class="maintenance-list-card">
                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid fa-list-check" aria-hidden="true"></i> Solicitudes de deuda a externos</h2>
                        <p id="totalSolicitudes">Consultando registros...</p>
                    </div>
                </header>

                <div class="maintenance-table-wrapper">
                    <table class="maintenance-data-table">
                        <thead>
                            <tr>
                                <th scope="col" class="column-id">N.°</th>
                                <th scope="col">Persona</th>
                                <th scope="col">Concepto</th>
                                <th scope="col" class="column-money">Monto (S/)</th>
                                <th scope="col">Vence</th>
                                <th scope="col">Sustento</th>
                                <th scope="col">Solicitado por</th>
                                <th scope="col">Estado</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaSolicitudesBody">
                            <tr>
                                <td colspan="9" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando registros...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

        </main>
    </section>
</div>

<!-- Modal Rechazar solicitud -->
<div class="maintenance-modal" id="modalRechazo" role="dialog" aria-modal="true" aria-labelledby="tituloModalRechazo" hidden>
    <div class="maintenance-modal__backdrop" data-close-modal="rechazo"></div>
    <div class="maintenance-modal__dialog">
        <header class="maintenance-modal__header">
            <div>
                <h2 id="tituloModalRechazo">Rechazar solicitud</h2>
                <p id="subtituloModalRechazo">La deuda no se creará.</p>
            </div>
            <button type="button" class="maintenance-modal__close" data-close-modal="rechazo" aria-label="Cerrar">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>

        <form id="formRechazo" class="maintenance-form" novalidate>
            <div class="maintenance-modal__body">
                <div id="mensajeRechazo" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>
                <div class="maintenance-form__group">
                    <label for="motivoRechazo">Motivo del rechazo <span class="maintenance-form__required">*</span></label>
                    <textarea id="motivoRechazo" maxlength="255" placeholder="Ej: la persona no tiene ningún servicio con el colegio"></textarea>
                    <small class="maintenance-form__error" id="errorMotivoRechazo" aria-live="polite"></small>
                </div>
            </div>

            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" data-close-modal="rechazo">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="submit" class="maintenance-primary-button" id="btnConfirmarRechazo">
                    <i class="fa-solid fa-ban" aria-hidden="true"></i>
                    <span>Rechazar</span>
                </button>
            </footer>
        </form>
    </div>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.puedeResolverSolicitudes = <?= $puedeResolver ? 'true' : 'false'; ?>;
</script>

<script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
<script src="<?= asset('/assets/js/pagos/colegiado/aprobacion_deudas.js') ?>"></script>

</body>
</html>
