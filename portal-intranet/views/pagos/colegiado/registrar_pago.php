<?php

declare(strict_types=1);

// Pagos > Colegiado > Registrar pago. El controlador ya validó login y permiso
// ("colegiado_pago" / "register_payment"); aquí solo se arma la pantalla. Los
// datos llegan por /api/pagos/colegiado/colegiados (listar_deudores, catalogos,
// listar_por_colegiado, registrar_pago).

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
                <span class="admin-breadcrumb__current" aria-current="page">Registrar pago</span>
            </nav>

            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Registrar pago</h1>
                    <p>Busca al deudor y pulsa el ícono de pago: en la ventana eliges qué deudas cubre y el importe. Acepta pagos parciales.</p>
                </div>
            </div>

            <section class="maintenance-filter-bar">
                <div class="maintenance-filter maintenance-filter--busqueda">
                    <label for="buscarDeudorPago">Búsqueda</label>
                    <div class="maintenance-search">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input type="search" id="buscarDeudorPago" placeholder="Buscar por apellidos, nombres, registro CPP, RUC o documento..." autocomplete="off">
                    </div>
                </div>
                <div class="maintenance-filter">
                    <label for="filtroTipoPago">Tipo</label>
                    <select id="filtroTipoPago" name="filtroTipoPago" data-cs-select>
                        <option value="" selected>Todos</option>
                        <option value="COL">Colegiados</option>
                        <option value="EXT">Externos</option>
                    </select>
                </div>
                <div class="maintenance-filter">
                    <label for="filtroSituacionPago">Situación</label>
                    <select id="filtroSituacionPago" name="filtroSituacionPago" data-cs-select>
                        <option value="">Todas las situaciones</option>
                        <option value="deuda">Con deuda pendiente</option>
                        <option value="vencida">Con deuda vencida</option>
                        <option value="aldia">Al día</option>
                    </select>
                </div>
                <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosPago">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>
            </section>

            <section class="maintenance-list-card">
                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid fa-users" aria-hidden="true"></i> Deudores</h2>
                        <p id="totalDeudoresPago">Consultando registros...</p>
                    </div>

                    <div class="maintenance-list-controls">
                        <div class="maintenance-pagination" id="paginacionPagoSuperior" aria-label="Paginación superior"></div>

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaPago">Mostrar</label>
                            <select id="registrosPorPaginaPago" name="registrosPorPaginaPago" data-cs-select>
                                <option value="5" selected>5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>
                    </div>
                </header>

                <div class="maintenance-table-wrapper">
                    <table class="maintenance-data-table maintenance-data-table--deudores">
                        <thead>
                            <tr>
                                <th scope="col" class="column-id">ID</th>
                                <th scope="col">Razón social / Apellidos y nombres</th>
                                <th scope="col">Identificador</th>
                                <th scope="col">Tipo</th>
                                <th scope="col" class="column-money">Saldo pendiente (S/)</th>
                                <th scope="col">Situación</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaDeudoresPagoBody">
                            <tr>
                                <td colspan="7" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando registros...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="maintenance-list-card__footer">
                    <span id="resumenDeudoresPago" class="maintenance-list-summary">Cargando registros...</span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">
                        <div class="maintenance-pagination" id="paginacionPagoInferior" aria-label="Paginación inferior"></div>
                    </div>
                </footer>
            </section>

        </main>
    </section>
</div>

<!-- Modal Estado de cuenta -->
<div class="maintenance-modal" id="modalEstadoCuenta" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoCuenta" hidden>
    <div class="maintenance-modal__backdrop" data-close-modal="estado-cuenta"></div>
    <div class="maintenance-modal__dialog maintenance-modal__dialog--wide">
        <header class="maintenance-modal__header">
            <div>
                <h2 id="tituloModalEstadoCuenta">Estado de cuenta</h2>
                <p id="subtituloModalEstadoCuenta"></p>
            </div>
            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoCuenta" aria-label="Cerrar">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>

        <div class="maintenance-modal__body">
            <style>
                /* Estado de cuenta: todas las columnas centradas */
                #modalEstadoCuenta .maintenance-data-table th,
                #modalEstadoCuenta .maintenance-data-table td { text-align: center; vertical-align: middle; }
            </style>
            <h3 class="estado-cuenta__titulo">Deudas pendientes</h3>
            <div class="maintenance-table-wrapper">
                <table class="maintenance-data-table">
                    <thead>
                        <tr>
                            <th scope="col">Concepto</th>
                            <th scope="col">Descripción</th>
                            <th scope="col">Vencimiento</th>
                            <th scope="col">Monto original (S/)</th>
                            <th scope="col">Saldo (S/)</th>
                        </tr>
                    </thead>
                    <tbody id="tablaEstadoCuentaDeudasBody"></tbody>
                </table>
            </div>

            <h3 class="estado-cuenta__titulo">Últimos pagos</h3>
            <div class="maintenance-table-wrapper">
                <table class="maintenance-data-table">
                    <thead>
                        <tr>
                            <th scope="col">Fecha</th>
                            <th scope="col">Descripción</th>
                            <th scope="col">Forma de pago</th>
                            <th scope="col">Monto (S/)</th>
                            <th scope="col">Comprobante</th>
                        </tr>
                    </thead>
                    <tbody id="tablaEstadoCuentaPagosBody"></tbody>
                </table>
            </div>
        </div>

        <footer class="maintenance-modal__footer">
            <button type="button" class="maintenance-secondary-button" id="btnCerrarEstadoCuenta2" title="Cerrar">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                <span>Cerrar</span>
            </button>
        </footer>
    </div>
</div>

<!-- Modal Registrar pago -->
<div class="maintenance-modal" id="modalPago" role="dialog" aria-modal="true" aria-labelledby="tituloModalPago" hidden>
    <div class="maintenance-modal__backdrop" data-close-modal="pago"></div>
    <div class="maintenance-modal__dialog maintenance-modal__dialog--wide">
        <header class="maintenance-modal__header">
            <div>
                <h2 id="tituloModalPago">Registrar pago</h2>
                <p id="descripcionModalPago">Selecciona las deudas que cubre este pago.</p>
            </div>
            <button type="button" class="maintenance-modal__close" id="btnCerrarModalPago" aria-label="Cerrar formulario">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>

        <form id="formPago" class="maintenance-form" novalidate>
            <div class="maintenance-modal__body">
                <div id="mensajeFormularioPago" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                <div class="maintenance-form__group">
                    <label>Deudas pendientes <span class="maintenance-form__required">*</span></label>
                    <label class="maintenance-payment-list__marca">
                        <input type="checkbox" id="checkTodasDeudasPago">
                        <span>Seleccionar todas</span>
                    </label>
                    <div id="listaDeudasPago" class="maintenance-payment-list maintenance-payment-list--libre"></div>
                    <small class="maintenance-form__error" id="errorPagoAplicaciones" aria-live="polite"></small>
                </div>

                <p class="maintenance-form__help" id="pagoTotalInfo">Total a pagar: S/ 0.00</p>

                <div class="pago-campos-fila">
                    <div class="maintenance-form__group">
                        <label for="pagoFormaPago">Forma de pago <span class="maintenance-form__required">*</span></label>
                        <select id="pagoFormaPago" required data-cs-select>
                            <option value="">Selecciona la forma de pago</option>
                        </select>
                        <small class="maintenance-form__error" id="errorPagoFormaPago" aria-live="polite"></small>
                    </div>

                    <div class="maintenance-form__group">
                        <label for="pagoRegistradoPor">Registrado por</label>
                        <input type="text" id="pagoRegistradoPor" readonly tabindex="-1" title="Es el usuario con la sesión abierta" autocomplete="off">
                    </div>

                    <div class="maintenance-form__group">
                        <label for="pagoReferencia">N.° de operación / referencia</label>
                        <input type="text" id="pagoReferencia" maxlength="60" placeholder="Opcional" autocomplete="off">
                    </div>
                </div>

                <div class="pago-campos-fila pago-campos-fila--dos">
                    <div class="maintenance-form__group">
                        <label for="pagoVoucher">Comprobante del pago (voucher)</label>
                        <input type="file" id="pagoVoucher" accept="image/png,image/jpeg,application/pdf,.pdf,.png,.jpg,.jpeg">
                        <small class="maintenance-form__help">Opcional. Foto o PDF, hasta 5 MB.</small>
                        <small class="maintenance-form__error" id="errorPagoVoucher" aria-live="polite"></small>
                    </div>

                    <div class="maintenance-form__group" id="grupoPagoAdelanto" hidden>
                        <label for="pagoAdelanto">Pagar por adelantado</label>
                        <select id="pagoAdelanto">
                            <option value="0">Ningún mes</option>
                        </select>
                        <small class="maintenance-form__help">Cuotas de los meses siguientes al vigente. Al colegiado solo se le muestra deuda hasta el mes vigente.</small>
                        <small class="maintenance-form__error" id="errorPagoAdelanto" aria-live="polite"></small>
                    </div>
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
</script>

<script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
<script src="<?= asset('/assets/js/pagos/colegiado/registrar_pago.js') ?>"></script>

</body>
</html>
