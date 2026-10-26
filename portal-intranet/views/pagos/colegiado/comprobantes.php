<?php

declare(strict_types=1);

// Pagos > Colegiado > Comprobantes. El controlador ya validó login y el permiso
// "colegiado_pago" / "view", y define $canEmitir y $canAnular. El permiso de
// extornar el pago se consulta aquí. Los datos llegan por
// /api/pagos/colegiado/colegiados (listar_comprobantes, pagos_sin_comprobante,
// catalogos, emitir_comprobante, anular_comprobante, extornar_pago).

$canEmitir = (bool) ($canEmitir ?? false);
$canAnular = (bool) ($canAnular ?? false);
$canExtornar = hasPermission('colegiado_pago', 'extorno');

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

<!-- CSS propio de esta pantalla (el mapa de admin_head.php solo carga colegiado_pago.css). -->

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
                <span class="admin-breadcrumb__current" aria-current="page">Comprobantes</span>
            </nav>

            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Comprobantes de pago</h1>
                    <p>Emite el comprobante de un pago ya registrado, anúlalo o extorna el pago.</p>
                </div>
            </div>

            <section class="maintenance-list-card">
                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid fa-hourglass-half" aria-hidden="true"></i> Pagos pendientes de comprobante</h2>
                        <p id="totalPendientesComp">Consultando registros...</p>
                    </div>
                    <div class="maintenance-list-controls">
                        <div class="maintenance-pagination" id="paginacionPendientesSuperior" aria-label="Paginación superior de pagos pendientes"></div>

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaPendientes">Mostrar</label>
                            <select id="registrosPorPaginaPendientes" name="registrosPorPaginaPendientes" data-cs-select data-paginacion="pend">
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>
                    </div>
                </header>

                <div class="maintenance-table-wrapper">
                    <table class="maintenance-data-table maintenance-data-table--pendientes-comp">
                        <thead>
                            <tr>
                                <th scope="col" class="column-id">ID</th>
                                <th scope="col">Persona</th>
                                <th scope="col">Fecha</th>
                                <th scope="col" class="column-money">Total pagado (S/)</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaPendientesCompBody">
                            <tr>
                                <td colspan="5" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando pagos...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="maintenance-list-card__footer">
                    <span id="resumenPendientes" class="maintenance-list-summary">Cargando registros...</span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">
                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaPendientesInferior">Mostrar</label>
                            <select id="registrosPorPaginaPendientesInferior" name="registrosPorPaginaPendientesInferior" data-cs-select data-paginacion="pend">
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>

                        <div class="maintenance-pagination" id="paginacionPendientesInferior" aria-label="Paginación inferior"></div>
                    </div>
                </footer>
            </section>

            <section class="maintenance-list-card">
                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid fa-file-invoice" aria-hidden="true"></i> Comprobantes emitidos</h2>
                        <p id="totalComprobantes">Consultando registros...</p>
                    </div>
                    <div class="maintenance-list-controls">
                        <div class="maintenance-pagination" id="paginacionComprobantesSuperior" aria-label="Paginación superior de comprobantes"></div>

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaComprobantes">Mostrar</label>
                            <select id="registrosPorPaginaComprobantes" name="registrosPorPaginaComprobantes" data-cs-select data-paginacion="comp">
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>
                    </div>
                </header>

                <div class="maintenance-table-wrapper">
                    <table class="maintenance-data-table maintenance-data-table--comprobantes">
                        <thead>
                            <tr>
                                <th scope="col" class="column-id">ID</th>
                                <th scope="col">N.° de comprobante</th>
                                <th scope="col">Persona</th>
                                <th scope="col">Tipo</th>
                                <th scope="col">Fecha de emisión</th>
                                <th scope="col" class="column-money">Total (S/)</th>
                                <th scope="col">Estado</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaComprobantesBody">
                            <tr>
                                <td colspan="8" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando comprobantes...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="maintenance-list-card__footer">
                    <span id="resumenComprobantes" class="maintenance-list-summary">Cargando registros...</span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">
                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaComprobantesInferior">Mostrar</label>
                            <select id="registrosPorPaginaComprobantesInferior" name="registrosPorPaginaComprobantesInferior" data-cs-select data-paginacion="comp">
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>

                        <div class="maintenance-pagination" id="paginacionComprobantesInferior" aria-label="Paginación inferior"></div>
                    </div>
                </footer>
            </section>

        </main>
    </section>
</div>

<!-- Modal Emitir comprobante -->
<div class="maintenance-modal" id="modalEmision" role="dialog" aria-modal="true" aria-labelledby="tituloModalEmision" hidden>
    <div class="maintenance-modal__backdrop" data-close-modal="emision"></div>
    <div class="maintenance-modal__dialog">
        <header class="maintenance-modal__header">
            <div>
                <h2 id="tituloModalEmision">Emitir comprobante</h2>
                <p>Las líneas se arman con las deudas que cubrió el pago.</p>
            </div>
            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEmision" aria-label="Cerrar formulario">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>

        <form id="formEmision" class="maintenance-form" novalidate>
            <div class="maintenance-modal__body">
                <div id="mensajeFormularioEmision" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>
                <input type="hidden" id="emisionPagoId" value="">

                <div class="maintenance-form__grid">
                    <div class="maintenance-form__group">
                        <label for="emisionTipo">Tipo de comprobante <span class="maintenance-form__required">*</span></label>
                        <select id="emisionTipo" required data-cs-select>
                            <option value="">Selecciona</option>
                        </select>
                        <small class="maintenance-form__error" id="errorEmisionTipo" aria-live="polite"></small>
                    </div>

                    <div class="maintenance-form__group">
                        <label for="emisionSerie">Serie</label>
                        <input type="text" id="emisionSerie" maxlength="10" placeholder="B001" value="B001" autocomplete="off">
                        <small class="maintenance-form__error" id="errorEmisionSerie" aria-live="polite"></small>
                    </div>
                </div>

                <div class="maintenance-form__group">
                    <label for="emisionObservacion">Observación</label>
                    <input type="text" id="emisionObservacion" maxlength="255" placeholder="Opcional" autocomplete="off">
                </div>
            </div>

            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarEmision" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="submit" class="maintenance-primary-button" id="btnGuardarEmision" title="Aceptar">
                    <i class="fa-solid fa-check" id="iconoBtnGuardarEmision" aria-hidden="true"></i>
                    <span id="textoBtnGuardarEmision">Aceptar</span>
                </button>
            </footer>
        </form>
    </div>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.puedeEmitirComprobante = <?= $canEmitir ? 'true' : 'false'; ?>;
    window.puedeAnularComprobante = <?= $canAnular ? 'true' : 'false'; ?>;
    window.puedeExtornarPago = <?= $canExtornar ? 'true' : 'false'; ?>;
</script>

<script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
<script src="<?= asset('/assets/js/pagos/colegiado/comprobante_pago.js') ?>"></script>

</body>
</html>
