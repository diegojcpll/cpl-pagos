<?php
// ==============================================================================
// VISTA: Parámetros económicos (Pagos > Administrar)
// NOTA: Permisos ($canCreate, $canEdit) y $parametroRutas los arma ParametroEconomicoController::index().
// ==============================================================================
?>
<!DOCTYPE html>
<html lang="es">
<?php require VIEWS_PATH . '/layout/admin_head.php'; ?>

<body>
    <style>
        /* «Nuevo año»: más grande que el modal estándar, con los campos en 2 columnas y bien espaciados */
        #modalParametro .maintenance-modal__dialog { width: min(94vw, 820px); max-height: 92vh; overflow-y: auto; }
        #modalParametro .maintenance-modal__body { display: flex; flex-direction: column; gap: 22px; padding: 26px 32px; }
        #modalParametro .maintenance-form__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 22px 32px; }
        #modalParametro input, #modalParametro textarea { min-height: 48px; }
        #modalParametro textarea { min-height: 120px; resize: vertical; }
        #modalParametro input[readonly] { opacity: .8; cursor: default; }
        @media (max-width: 620px) { #modalParametro .maintenance-form__grid { grid-template-columns: 1fr; } #modalParametro .maintenance-modal__body { padding: 20px 16px; } }
    </style>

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
                    <span>Administrar</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Parámetros económicos</span>
                </nav>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-sliders'); ?>" aria-hidden="true"></i> Parámetros económicos</h1>
                        <p>Valores económicos que cambian cada año: la UIT, el porcentaje y el derecho de reincorporación (Reglamento Art. 70), las multas por no votar y por inasistencia a asamblea, el costo del carné y el valor de la cuota.</p>
                    </div>

                    <?php if ($canCreate): ?>
                        <button type="button" class="maintenance-primary-button" id="btnNuevoParametro">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Nuevo año</span>
                        </button>
                    <?php endif; ?>
                </div>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-sliders'); ?>" aria-hidden="true"></i> Parámetros por año</h2>
                            <p id="totalParametros">Consultando parámetros...</p>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--parametros">
                            <thead>
                                <tr>
                                    <th scope="col">Año</th>
                                    <th scope="col">UIT (S/)</th>
                                    <th scope="col" title="Porcentaje de la UIT (Reglamento Art. 70)">% por reincorporación</th>
                                    <th scope="col" title="UIT × porcentaje por reincorporación">Derecho de reincorporación (S/)</th>
                                    <th scope="col">Multa por no votar (S/)</th>
                                    <th scope="col">Multa por inasistencia a asamblea (S/)</th>
                                    <th scope="col" title="Derecho de renovación del carné (Reglamento Art. 57)">Costo carné (S/)</th>
                                    <th scope="col">Valor de cuota (S/)</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaParametrosBody">
                                <tr>
                                    <td colspan="9" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando parámetros...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span class="maintenance-list-summary">El derecho de reincorporación se calcula solo: UIT × porcentaje por reincorporación. Un guion (-) indica que ese valor no se ha registrado para el año.</span>
                    </footer>
                </section>

                <!-- Modal Nuevo / Editar -->
                <div class="maintenance-modal" id="modalParametro" role="dialog" aria-modal="true" aria-labelledby="tituloModalParametro" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="parametro"></div>
                    <div class="maintenance-modal__dialog">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalParametro">Parámetros del año</h2>
                                <p>Valores económicos de este año. Los marcados con <span class="maintenance-form__required">*</span> son obligatorios.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalParametro" aria-label="Cerrar formulario" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <form id="formParametro" class="maintenance-form" novalidate>
                            <input type="hidden" id="parametroModo" value="crear">

                            <div class="maintenance-modal__body">
                                <div class="maintenance-form__message" id="mensajeFormularioParametro" role="alert" hidden></div>

                                <div class="maintenance-form__grid">
                                    <div class="maintenance-form__group">
                                        <label for="parametroAnio">Año <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                        <input type="number" id="parametroAnio" min="2000" max="2100" step="1" required>
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="parametroUit">UIT (S/) <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                        <input type="number" id="parametroUit" min="0" step="0.01" required>
                                    </div>
                                </div>

                                <div class="maintenance-form__grid">
                                    <div class="maintenance-form__group">
                                        <label for="parametroPctReincorporacion">Porcentaje por reincorporación (%) <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                        <input type="number" id="parametroPctReincorporacion" min="0" max="100" step="0.001" required>
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="parametroDerechoReincorporacion">Derecho de reincorporación (S/)</label>
                                        <input type="text" id="parametroDerechoReincorporacion" readonly tabindex="-1" aria-describedby="ayudaDerechoReincorporacion">
                                        <small class="maintenance-form__help" id="ayudaDerechoReincorporacion">Se calcula solo: UIT × porcentaje.</small>
                                    </div>
                                </div>

                                <div class="maintenance-form__grid">
                                    <div class="maintenance-form__group">
                                        <label for="parametroMultaNoVotar">Multa por no votar (S/)</label>
                                        <input type="number" id="parametroMultaNoVotar" min="0" step="0.01">
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="parametroMultaInasistencia">Multa por inasistencia a asamblea (S/)</label>
                                        <input type="number" id="parametroMultaInasistencia" min="0" step="0.01">
                                    </div>
                                </div>

                                <div class="maintenance-form__grid">
                                    <div class="maintenance-form__group">
                                        <label for="parametroCarne">Costo carné (S/)</label>
                                        <input type="number" id="parametroCarne" min="0" step="0.01">
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="parametroValorCuota">Valor de cuota (S/)</label>
                                        <input type="number" id="parametroValorCuota" min="0" step="0.01">
                                    </div>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="parametroNota">Nota</label>
                                    <textarea id="parametroNota" maxlength="255" rows="4"></textarea>
                                </div>
                            </div>

                            <footer class="maintenance-modal__footer">
                                <button type="button" class="maintenance-secondary-button" id="btnCancelarParametro" title="Cancelar">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    <span>Cancelar</span>
                                </button>
                                <button type="submit" class="maintenance-primary-button" id="btnGuardarParametro" title="Aceptar">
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
        window.parametroPermissions = {
            canCreate: <?= json_encode($canCreate ?? false); ?>,
            canEdit: <?= json_encode($canEdit ?? false); ?>
        };
        window.parametroRutas = <?= json_encode($parametroRutas ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/pagos/administrar/parametros_economicos.js') ?>"></script>
</body>
</html>
