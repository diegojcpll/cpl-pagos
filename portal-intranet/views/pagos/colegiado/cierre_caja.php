<?php

declare(strict_types=1);

// Variables que entrega PagosAvanzadoController::cierreCaja():
// $canRegistrarCierre, $basePath, $moduleIcon (layout).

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

<?php require_once VIEWS_PATH . '/layout/admin_topbar.php'; ?>

<style>
    /* Solo lo propio de Cierre de caja: alineación de columnas y formulario del cierre. */
    .tabla-cierres th.col-center, .tabla-cierres td.col-center { text-align: center; }
    .tabla-cierres th.column-id, .tabla-cierres td.column-id { width: 90px; }
    .cierre-form { padding: 18px 22px; }
    .cierre-form .maintenance-form__group { margin-bottom: 16px; }
    .cierre-form .maintenance-table-wrapper { margin-bottom: 14px; }
    .cierre-form .input-declarado { width: 150px; max-width: 100%; text-align: right; }
    .cierre-totales { margin: 0 0 16px; padding: 10px 14px; border-radius: 8px; background: #f9fafb; color: #374151; font-size: 14px; }
    .cierre-totales strong { color: #111827; }
    .cierre-totales .is-diferencia { color: #991b1b; }
    .cierre-totales .is-cuadrado { color: #166534; }
    .cierre-form .maintenance-form-message { margin-bottom: 16px; }
    .cierre-form-footer { border-top: 1px solid #e5e7eb; }
</style>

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
                <span class="admin-breadcrumb__current" aria-current="page">Cierre de caja</span>
            </nav>

            <!-- VISTA 1: CIERRES REGISTRADOS -->
            <div id="vistaCierres">
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Cierre de caja</h1>
                        <p>Compara lo recaudado en el sistema contra lo declarado por el cajero, por forma de pago.</p>
                    </div>
                    <?php if ($canRegistrarCierre): ?>
                    <div class="maintenance-header__actions">
                        <button type="button" class="maintenance-primary-button" id="btnNuevoCierre">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Nuevo cierre</span>
                        </button>
                    </div>
                    <?php endif; ?>
                </div>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i> Días con cierre registrado</h2>
                            <p id="totalCierres">Consultando registros...</p>
                        </div>

                        <div class="maintenance-list-controls">
                            <div class="maintenance-pagination" id="paginacionCierresSuperior" aria-label="Paginación superior"></div>

                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaCierres">Mostrar</label>
                                <select id="registrosPorPaginaCierres" name="registrosPorPaginaCierres" data-cs-select>
                                    <option value="5" selected>5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table tabla-cierres">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">ID</th>
                                    <th scope="col">Cajero</th>
                                    <th scope="col" class="col-center">Fecha</th>
                                    <th scope="col" class="column-money">Total sistema (S/)</th>
                                    <th scope="col" class="column-money">Total declarado (S/)</th>
                                    <th scope="col" class="column-money">Diferencia (S/)</th>
                                    <th scope="col" class="col-center">Estado</th>
                                </tr>
                            </thead>
                            <tbody id="tablaCierresBody">
                                <tr>
                                    <td colspan="7" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando cierres...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="resumenCierres" class="maintenance-list-summary">Cargando registros...</span>

                        <div class="maintenance-list-controls maintenance-list-controls--bottom">
                            <div class="maintenance-pagination" id="paginacionCierresInferior" aria-label="Paginación inferior"></div>
                        </div>
                    </footer>
                </section>
            </div>

            <?php if ($canRegistrarCierre): ?>
            <!-- VISTA 2: NUEVO CIERRE (pantalla completa, sin modal) -->
            <div id="vistaNuevoCierre" hidden>
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid fa-cash-register" aria-hidden="true"></i> Nuevo cierre de caja</h1>
                        <p>Elige la fecha para cargar lo que registró el sistema y declara el monto real contado.</p>
                    </div>
                    <div class="maintenance-header__actions">
                        <button type="button" class="maintenance-secondary-button" id="btnVolverCierres">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            <span>Volver a cierres</span>
                        </button>
                    </div>
                </div>

                <section class="maintenance-list-card">
                    <form id="formCierre" class="cierre-form" novalidate>
                        <div id="mensajeFormularioCierre" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                        <div class="maintenance-form__grid">
                            <div class="maintenance-form__group">
                                <label for="cierreFecha">Fecha <span class="maintenance-form__required">*</span></label>
                                <input type="date" id="cierreFecha" required>
                                <small class="maintenance-form__error" id="errorCierreFecha" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group">
                                <label for="cierreTrabajador">Cajero</label>
                                <select id="cierreTrabajador" data-cs-select>
                                    <option value="">Sin especificar</option>
                                </select>
                            </div>
                        </div>

                        <div class="maintenance-form__group">
                            <label>Por forma de pago</label>
                            <div class="maintenance-table-wrapper">
                                <table class="maintenance-data-table tabla-cierres">
                                    <thead>
                                        <tr>
                                            <th scope="col">Forma de pago</th>
                                            <th scope="col" class="column-money">Sistema (S/)</th>
                                            <th scope="col" class="column-money">Declarado (S/)</th>
                                            <th scope="col" class="column-money">Diferencia (S/)</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tablaCierreDetalleBody">
                                        <tr>
                                            <td colspan="4" class="maintenance-table-empty"><span>Elige una fecha para cargar los totales.</span></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <small class="maintenance-form__error" id="errorCierreDetalle" aria-live="polite"></small>
                        </div>

                        <p class="cierre-totales" id="cierreTotalInfo">Total sistema: S/ 0.00 · Total declarado: S/ 0.00 · Diferencia: S/ 0.00</p>

                        <div class="maintenance-form__group">
                            <label for="cierreObservacion">Observación</label>
                            <input type="text" id="cierreObservacion" maxlength="255" placeholder="Opcional" autocomplete="off">
                        </div>
                    </form>

                    <footer class="maintenance-modal__footer cierre-form-footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarCierre" title="Cancelar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            <span>Cancelar</span>
                        </button>
                        <button type="submit" form="formCierre" class="maintenance-primary-button" id="btnGuardarCierre" title="Aceptar">
                            <i class="fa-solid fa-check" id="iconoBtnGuardarCierre" aria-hidden="true"></i>
                            <span id="textoBtnGuardarCierre">Aceptar</span>
                        </button>
                    </footer>
                </section>
            </div>
            <?php endif; ?>

        </main>
    </section>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.puedeRegistrarCierre = <?= $canRegistrarCierre ? 'true' : 'false'; ?>;
</script>

<script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
<script src="<?= asset('/assets/js/pagos/colegiado/cierre_caja.js') ?>"></script>

</body>
</html>
