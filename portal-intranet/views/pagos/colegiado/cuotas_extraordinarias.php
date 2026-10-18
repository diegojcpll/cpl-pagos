<?php
// ==============================================================================
// VISTA: Cuotas extraordinarias (Pagos > Colegiado)
// NOTA: $canCreate y $cuotaRutas los arma CuotaExtraordinariaController::index(). Sin lógica de negocio aquí.
// ==============================================================================
?>
<!DOCTYPE html>
<html lang="es">
<?php require VIEWS_PATH . '/layout/admin_head.php'; ?>

<body>
    <?php require VIEWS_PATH . '/layout/admin_topbar.php'; ?>

    <div class="admin-layout" id="adminLayout">
        <?php require VIEWS_PATH . '/layout/admin_sidebar.php'; ?>

        <section class="admin-content">
            <main class="admin-page page">
                <nav class="admin-breadcrumb" aria-label="Ruta de navegación">
                    <a href="<?= e($basePath ?? '') . '/dashboard'; ?>">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Pagos</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Colegiado</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Cuotas extraordinarias</span>
                </nav>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-hand-holding-dollar'); ?>" aria-hidden="true"></i> Cuotas extraordinarias</h1>
                        <p>Cuotas extraordinarias de los afiliados (Estatuto Art. 99.d y 100.b). Se generan para todos los colegiados que cotizan y exigen el acuerdo de la Asamblea que las aprueba.</p>
                    </div>

                    <?php if ($canCreate): ?>
                        <button type="button" class="maintenance-primary-button" id="btnNuevaCuota">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Nueva cuota extraordinaria</span>
                        </button>
                    <?php endif; ?>
                </div>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-hand-holding-dollar'); ?>" aria-hidden="true"></i> Cuotas generadas</h2>
                            <p id="totalCuotas">Consultando cuotas...</p>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--cuotas-extra">
                            <thead>
                                <tr>
                                    <th scope="col">Cuota</th>
                                    <th scope="col">Monto (S/)</th>
                                    <th scope="col">Vencimiento</th>
                                    <th scope="col">Acuerdo de la Asamblea</th>
                                    <th scope="col">Colegiados</th>
                                    <th scope="col">Pendientes</th>
                                    <th scope="col">Recaudado (S/)</th>
                                </tr>
                            </thead>
                            <tbody id="tablaCuotasBody">
                                <tr>
                                    <td colspan="7" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando cuotas...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Modal Nueva -->
                <div class="maintenance-modal" id="modalCuota" role="dialog" aria-modal="true" aria-labelledby="tituloModalCuota" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="cuota"></div>
                    <div class="maintenance-modal__dialog">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalCuota">Nueva cuota extraordinaria</h2>
                                <p id="descripcionModalCuota">Se generará una deuda por cada colegiado que cotiza.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalCuota" aria-label="Cerrar formulario" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <form id="formCuota" class="maintenance-form" novalidate>
                            <div class="maintenance-modal__body">
                                <div class="maintenance-form__message" id="mensajeFormularioCuota" role="alert" hidden></div>

                                <div class="maintenance-form__group">
                                    <label for="cuotaNombre">Nombre de la cuota <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                    <input type="text" id="cuotaNombre" maxlength="120" placeholder="Ej: Cuota extraordinaria Jul-2026" autocomplete="off" required>
                                </div>

                                <div class="maintenance-form__grid">
                                    <div class="maintenance-form__group">
                                        <label for="cuotaMonto">Monto por colegiado (S/) <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                        <input type="number" id="cuotaMonto" min="0" step="0.01" required>
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="cuotaVencimiento">Vencimiento <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                        <input type="date" id="cuotaVencimiento" required>
                                    </div>
                                </div>

                                <div class="maintenance-form__grid">
                                    <div class="maintenance-form__group">
                                        <label for="cuotaActa">N.° de acta o acuerdo <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                        <input type="text" id="cuotaActa" maxlength="80" autocomplete="off" required>
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="cuotaFechaActa">Fecha del acuerdo <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                        <input type="date" id="cuotaFechaActa" required>
                                    </div>
                                </div>

                                <p class="maintenance-form__help" id="resumenCuota"></p>
                            </div>

                            <footer class="maintenance-modal__footer">
                                <button type="button" class="maintenance-secondary-button" id="btnCancelarCuota" title="Cancelar">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    <span>Cancelar</span>
                                </button>
                                <button type="submit" class="maintenance-primary-button" id="btnGuardarCuota" title="Aceptar">
                                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                                    <span>Aceptar</span>
                                </button>
                            </footer>
                        </form>
                    </div>
                </div>
            </main>
        </section>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.cuotaRutas = <?= json_encode($cuotaRutas ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/pagos/colegiado/cuotas_extraordinarias.js') ?>"></script>
</body>
</html>
