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
                        <p>Valores por año que el Estatuto deja variables: la UIT (multa de 1.5 % y derecho de apelación de 10 %), la inflación anual que topa la cuota mensual y la ratificación de esa cuota por la Asamblea (Reglamento Art. 40, 70 y 75).</p>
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
                                    <th scope="col" title="1.5 % de la UIT (Reglamento Art. 70)">Multa por mora (S/)</th>
                                    <th scope="col" title="10 % de la UIT (Reglamento Art. 75)">Apelación (S/)</th>
                                    <th scope="col" title="Derecho de renovación del carné, fijado por la Asamblea (Reglamento Art. 57)">Carné (S/)</th>
                                    <th scope="col" title="Tope del aumento de la cuota mensual (Reglamento Art. 40)">Inflación anual</th>
                                    <th scope="col">Cuota ratificada por la Asamblea</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaParametrosBody">
                                <tr>
                                    <td colspan="8" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando parámetros...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span class="maintenance-list-summary">La multa por mora y la multa de reincorporación (1.5 % de la UIT) y el derecho de apelación (10 % de la UIT) se calculan con la UIT del año en curso. Sin inflación cargada, la cuota mensual no se compara con el año anterior.</span>
                    </footer>
                </section>

                <!-- Modal Nuevo / Editar -->
                <div class="maintenance-modal" id="modalParametro" role="dialog" aria-modal="true" aria-labelledby="tituloModalParametro" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="parametro"></div>
                    <div class="maintenance-modal__dialog">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalParametro">Parámetros del año</h2>
                                <p>Valores que usa el sistema para calcular multas, derechos y el tope de la cuota mensual.</p>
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
                                        <label for="parametroInflacion">Inflación anual (%)</label>
                                        <input type="number" id="parametroInflacion" min="0" max="100" step="0.001" placeholder="Opcional (tope de cuotas)">
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="parametroCarne">Derecho de carné (S/)</label>
                                        <input type="number" id="parametroCarne" min="0" step="0.01" placeholder="Renovación cada 2 años">
                                    </div>
                                </div>

                                <div class="maintenance-form__group maintenance-form__group--switch">
                                    <label for="parametroRatificada">
                                        Cuota ratificada por la Asamblea
                                        <small class="maintenance-form__help">La Asamblea ratificó la cuota mensual de este año (Reglamento Art. 40).</small>
                                    </label>
                                    <label class="maintenance-switch">
                                        <input type="checkbox" id="parametroRatificada">
                                        <span class="maintenance-switch__track"><span class="maintenance-switch__thumb"></span></span>
                                    </label>
                                </div>

                                <div class="maintenance-form__grid" id="bloqueRatificacion">
                                    <div class="maintenance-form__group">
                                        <label for="parametroFecha">Fecha del acuerdo</label>
                                        <input type="date" id="parametroFecha">
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="parametroActa">N.° de acta o acuerdo</label>
                                        <input type="text" id="parametroActa" maxlength="80" autocomplete="off">
                                    </div>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="parametroNota">Nota</label>
                                    <input type="text" id="parametroNota" maxlength="255" autocomplete="off">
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
