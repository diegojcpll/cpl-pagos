<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';

date_default_timezone_set('America/Lima');

requireLogin('/login_admin.php');
requirePermission('colegiado_pago', 'view');

$pageTitle = 'Gestionar pagos del colegiado';
$currentSection = 'pagos';
$currentSubsection = 'colegiado_pago';

$canCrearDeuda = hasPermission('colegiado_pago', 'create');
$canEliminarDeuda = hasPermission('colegiado_pago', 'delete');
$canRegistrarPago = hasPermission('colegiado_pago', 'register_payment');

$adminHead = __DIR__ . '/../partials/admin_head.php';
$adminTopbar = __DIR__ . '/../partials/admin_topbar.php';
$adminSidebar = __DIR__ . '/../partials/admin_sidebar.php';

if (!is_file($adminHead) || !is_file($adminTopbar) || !is_file($adminSidebar)) {
    exit('Faltan componentes administrativos.');
}

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
?>
<?php require $adminHead; ?>

<?php require $adminTopbar; ?>

<div class="admin-layout" id="adminLayout">

    <?php require $adminSidebar; ?>

    <section class="admin-content">
        <main class="admin-page page">

            <nav class="admin-breadcrumb" aria-label="Ruta de navegación">
                <a href="<?= e($basePath . '/portal-admin/dashboard'); ?>">Dashboard</a>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Pagos</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Colegiado</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Gestionar pagos del colegiado</span>
            </nav>

            <!-- VISTA 1: LISTA DE COLEGIADOS -->
            <div id="vistaColegiados">
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Gestionar pagos del colegiado</h1>
                        <p>Selecciona un colegiado para ver sus deudas y registrar sus pagos.</p>
                    </div>
                </div>

                <section class="maintenance-filter-bar">
                    <div class="maintenance-search">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input type="search" id="buscarColegiado" placeholder="Buscar por Nº de colegiatura o nombres..." autocomplete="off">
                    </div>
                    <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosColegiado">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </section>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Colegiados registrados</h2>
                            <p id="totalColegiados">Consultando registros...</p>
                        </div>

                        <div class="maintenance-list-controls">
                            <div class="maintenance-pagination" id="paginacionColegiadosSuperior" aria-label="Paginación superior de colegiados"></div>

                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaColegiados">Mostrar</label>
                                <select id="registrosPorPaginaColegiados" name="registrosPorPaginaColegiados" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--colegiados-pago">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">ID</th>
                                    <th scope="col">Nombres y apellidos</th>
                                    <th scope="col">Nº de colegiatura</th>
                                    <th scope="col">Saldo pendiente</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaColegiadosBody">
                                <tr>
                                    <td colspan="5" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando colegiados...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="resumenColegiados" class="maintenance-list-summary">Cargando registros...</span>

                        <div class="maintenance-list-controls maintenance-list-controls--bottom">
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaColegiadosInferior">Mostrar</label>
                                <select id="registrosPorPaginaColegiadosInferior" name="registrosPorPaginaColegiadosInferior" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>

                            <div class="maintenance-pagination" id="paginacionColegiadosInferior" aria-label="Paginación inferior de colegiados"></div>
                        </div>
                    </footer>
                </section>
            </div>

            <!-- VISTA 2: DEUDAS Y PAGOS DEL COLEGIADO -->
            <div id="vistaPagosColegiado" hidden>
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1 id="tituloColegiadoSeleccionado"><i class="fa-solid fa-money-check-dollar" aria-hidden="true"></i> Pagos del colegiado</h1>
                        <p id="subtituloColegiadoSeleccionado">Nº de colegiatura: -</p>
                    </div>
                    <div class="maintenance-header__actions">
                        <button type="button" class="maintenance-secondary-button" id="btnVolverColegiados">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            <span>Volver a colegiados</span>
                        </button>
                        <?php if ($canCrearDeuda): ?>
                        <button type="button" class="maintenance-primary-button" id="btnNuevaDeuda">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Nueva deuda</span>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid fa-file-invoice-dollar" aria-hidden="true"></i> Deudas</h2>
                            <p id="totalDeudas">Consultando deudas...</p>
                        </div>

                        <?php if ($canRegistrarPago): ?>
                        <div class="maintenance-list-controls">
                            <button type="button" class="maintenance-primary-button" id="btnRegistrarPagoSeleccion" disabled>
                                <i class="fa-solid fa-hand-holding-dollar" aria-hidden="true"></i>
                                <span>Registrar pago (<span id="contadorSeleccionPago">0</span>)</span>
                            </button>
                        </div>
                        <?php endif; ?>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--deudas">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">
                                        <?php if ($canRegistrarPago): ?>
                                            <label class="id-select">
                                                <input type="checkbox" id="checkTodasDeudas" aria-label="Seleccionar todas las deudas pendientes">
                                                <span>ID</span>
                                            </label>
                                        <?php else: ?>
                                            ID
                                        <?php endif; ?>
                                    </th>
                                    <th scope="col">Concepto</th>
                                    <th scope="col">Descripción</th>
                                    <th scope="col">Monto original</th>
                                    <th scope="col">Saldo</th>
                                    <th scope="col">Vencimiento</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaDeudasBody">
                                <tr>
                                    <td colspan="<?= $canRegistrarPago ? 9 : 8; ?>" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando deudas...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid fa-receipt" aria-hidden="true"></i> Pagos registrados</h2>
                            <p id="totalPagos">Consultando pagos...</p>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--pagos">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">ID</th>
                                    <th scope="col">Deuda cubierta</th>
                                    <th scope="col">Fecha</th>
                                    <th scope="col">Monto</th>
                                    <th scope="col">Forma de pago</th>
                                    <th scope="col">Registrado por</th>
                                </tr>
                            </thead>
                            <tbody id="tablaPagosBody">
                                <tr>
                                    <td colspan="6" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando pagos...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

        </main>
    </section>
</div>

<!-- Modal Nueva deuda -->
<div class="maintenance-modal" id="modalDeuda" role="dialog" aria-modal="true" aria-labelledby="tituloModalDeuda" hidden>
    <div class="maintenance-modal__backdrop" data-close-modal="deuda"></div>
    <div class="maintenance-modal__dialog">
        <header class="maintenance-modal__header">
            <div>
                <h2 id="tituloModalDeuda">Nueva deuda</h2>
                <p>Registra un concepto pendiente de cobro para este colegiado.</p>
            </div>
            <button type="button" class="maintenance-modal__close" id="btnCerrarModalDeuda" aria-label="Cerrar formulario">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>

        <form id="formDeuda" class="maintenance-form" novalidate>
            <div class="maintenance-modal__body">
                <div id="mensajeFormularioDeuda" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                <div class="maintenance-form__group">
                    <label for="deudaConcepto">Concepto de cobro <span class="maintenance-form__required">*</span></label>
                    <select id="deudaConcepto" required data-cs-select>
                        <option value="">Selecciona el concepto</option>
                    </select>
                    <small class="maintenance-form__error" id="errorDeudaConcepto" aria-live="polite"></small>
                </div>

                <div class="maintenance-form__group">
                    <label for="deudaMonto">Monto <span class="maintenance-form__required">*</span></label>
                    <input type="number" id="deudaMonto" min="0.01" step="0.01" placeholder="Ej: 50.00" required>
                    <small class="maintenance-form__error" id="errorDeudaMonto" aria-live="polite"></small>
                </div>

                <div class="maintenance-form__group">
                    <label for="deudaVencimiento">Fecha de vencimiento</label>
                    <input type="date" id="deudaVencimiento">
                </div>

                <div class="maintenance-form__group">
                    <label for="deudaDescripcion">Descripción</label>
                    <input type="text" id="deudaDescripcion" maxlength="255" placeholder="Ej: Cuota ordinaria - setiembre 2026" autocomplete="off">
                    <small class="maintenance-form__error" id="errorDeudaDescripcion" aria-live="polite"></small>
                </div>
            </div>

            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarDeuda" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="submit" class="maintenance-primary-button" id="btnGuardarDeuda" title="Aceptar">
                    <i class="fa-solid fa-check" id="iconoBtnGuardarDeuda" aria-hidden="true"></i>
                    <span id="textoBtnGuardarDeuda">Aceptar</span>
                </button>
            </footer>
        </form>
    </div>
</div>

<!-- Modal Eliminar deuda -->
<div class="maintenance-modal" id="modalEliminarDeuda" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarDeuda" hidden>
    <div class="maintenance-modal__backdrop" data-close-modal="eliminar-deuda"></div>
    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
        <header class="maintenance-modal__header">
            <h2 id="tituloModalEliminarDeuda">Eliminar deuda</h2>
            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarDeuda" aria-label="Cerrar confirmación">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>
        <div class="maintenance-modal__body">
            <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            </div>
            <div class="maintenance-confirmation-content">
                <p class="maintenance-confirmation-message" id="descripcionModalEliminarDeuda">¿Deseas eliminar esta deuda?</p>
                <p class="maintenance-confirmation-help">Solo se puede eliminar si no tiene pagos aplicados. Esta acción no se puede deshacer.</p>
            </div>
            <input type="hidden" id="deudaEliminarId" value="">
            <div class="maintenance-form-message" id="mensajeEliminarDeuda" role="alert" aria-live="assertive" hidden></div>
        </div>
        <footer class="maintenance-modal__footer">
            <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarDeuda">Cancelar</button>
            <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarDeuda">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                <span id="textoBtnConfirmarEliminarDeuda">Eliminar</span>
            </button>
        </footer>
    </div>
</div>

<!-- Modal Registrar pago -->
<div class="maintenance-modal" id="modalPago" role="dialog" aria-modal="true" aria-labelledby="tituloModalPago" hidden>
    <div class="maintenance-modal__backdrop" data-close-modal="pago"></div>
    <div class="maintenance-modal__dialog">
        <header class="maintenance-modal__header">
            <div>
                <h2 id="tituloModalPago">Registrar pago</h2>
                <p id="descripcionModalPago">Aplica un pago sobre la deuda seleccionada.</p>
            </div>
            <button type="button" class="maintenance-modal__close" id="btnCerrarModalPago" aria-label="Cerrar formulario">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>

        <form id="formPago" class="maintenance-form" novalidate>
            <div class="maintenance-modal__body">
                <div id="mensajeFormularioPago" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                <div class="maintenance-form__group">
                    <label>Deudas a cubrir</label>
                    <div id="listaAplicacionesPago" class="maintenance-payment-list"></div>
                    <small class="maintenance-form__error" id="errorPagoAplicaciones" aria-live="polite"></small>
                </div>

                <p class="maintenance-form__help" id="pagoTotalInfo"></p>

                <div class="maintenance-form__group">
                    <label for="pagoFormaPago">Forma de pago <span class="maintenance-form__required">*</span></label>
                    <select id="pagoFormaPago" required data-cs-select>
                        <option value="">Selecciona la forma de pago</option>
                    </select>
                    <small class="maintenance-form__error" id="errorPagoFormaPago" aria-live="polite"></small>
                </div>

                <div class="maintenance-form__group">
                    <label for="pagoTrabajador">Registrado por</label>
                    <select id="pagoTrabajador" data-cs-select>
                        <option value="">Sin especificar</option>
                    </select>
                </div>
            </div>

            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarPago" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="submit" class="maintenance-primary-button" id="btnGuardarPago" title="Aceptar">
                    <i class="fa-solid fa-check" id="iconoBtnGuardarPago" aria-hidden="true"></i>
                    <span id="textoBtnGuardarPago">Aceptar</span>
                </button>
            </footer>
        </form>
    </div>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.puedeCrearDeuda = <?= $canCrearDeuda ? 'true' : 'false'; ?>;
    window.puedeEliminarDeuda = <?= $canEliminarDeuda ? 'true' : 'false'; ?>;
    window.puedeRegistrarPago = <?= $canRegistrarPago ? 'true' : 'false'; ?>;
</script>

<script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
<script src="<?= asset('/assets/js/pagos/colegiado_pago.js') ?>"></script>

</body>
</html>
