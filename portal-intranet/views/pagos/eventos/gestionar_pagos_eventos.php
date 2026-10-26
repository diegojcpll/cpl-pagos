<?php

declare(strict_types=1);


$canGenerarDeuda = hasPermission('gestionar_pagos_eventos', 'create');
$canRegistrarPago = hasPermission('gestionar_pagos_eventos', 'register_payment');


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

<div class="admin-layout" id="adminLayout">

    <?php require_once VIEWS_PATH . '/layout/admin_sidebar.php'; ?>

    <section class="admin-content">
        <main class="admin-page page">

            <nav class="admin-breadcrumb" aria-label="Ruta de navegación">
                <a href="<?= e($basePath . '/dashboard'); ?>">Dashboard</a>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Pagos</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Eventos</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Gestionar pagos de eventos</span>
            </nav>

            <!-- VISTA 1: LISTA DE EVENTOS -->
            <div id="vistaEventos">
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Gestionar pagos de eventos</h1>
                        <p>Selecciona un curso o evento para ver sus inscripciones y registrar sus pagos.</p>
                    </div>
                </div>

                <section class="maintenance-filter-bar">
                    <div class="maintenance-filter maintenance-filter--busqueda">
                        <label for="buscarEvento">Búsqueda</label>
                        <div class="maintenance-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input type="search" id="buscarEvento" placeholder="Buscar por nombre del evento..." autocomplete="off">
                        </div>
                    </div>
                    <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosEvento">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </section>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Cursos y eventos registrados</h2>
                            <p id="totalEventos">Consultando registros...</p>
                        </div>

                        <div class="maintenance-list-controls">
                            <div class="maintenance-pagination" id="paginacionEventosSuperior" aria-label="Paginación superior de eventos"></div>

                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaEventos">Mostrar</label>
                                <select id="registrosPorPaginaEventos" name="registrosPorPaginaEventos" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--eventos-pago">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">ID</th>
                                    <th scope="col">Evento</th>
                                    <th scope="col">Fecha de inicio</th>
                                    <th scope="col">Inscritos</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaEventosBody">
                                <tr>
                                    <td colspan="5" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando eventos...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="resumenEventos" class="maintenance-list-summary">Cargando registros...</span>

                        <div class="maintenance-list-controls maintenance-list-controls--bottom">
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaEventosInferior">Mostrar</label>
                                <select id="registrosPorPaginaEventosInferior" name="registrosPorPaginaEventosInferior" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>

                            <div class="maintenance-pagination" id="paginacionEventosInferior" aria-label="Paginación inferior de eventos"></div>
                        </div>
                    </footer>
                </section>
            </div>

            <!-- VISTA 2: INSCRIPCIONES DEL EVENTO -->
            <div id="vistaInscripcionesEvento" hidden>
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1 id="tituloEventoSeleccionado"><i class="fa-solid fa-receipt" aria-hidden="true"></i> Inscripciones del evento</h1>
                        <p id="subtituloEventoSeleccionado">-</p>
                    </div>
                    <div class="maintenance-header__actions">
                        <button type="button" class="maintenance-secondary-button" id="btnVolverEventos">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            <span>Volver a eventos</span>
                        </button>
                    </div>
                </div>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid fa-users" aria-hidden="true"></i> Inscripciones</h2>
                            <p id="totalInscripciones">Consultando inscripciones...</p>
                        </div>

                        <?php if ($canRegistrarPago): ?>
                        <div class="maintenance-list-controls">
                            <button type="button" class="maintenance-primary-button" id="btnRegistrarPagoSeleccionEvento" disabled>
                                <i class="fa-solid fa-hand-holding-dollar" aria-hidden="true"></i>
                                <span>Registrar pago (<span id="contadorSeleccionPagoEvento">0</span>)</span>
                            </button>
                        </div>
                        <?php endif; ?>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--inscripciones-pago">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">
                                        <?php if ($canRegistrarPago): ?>
                                            <label class="id-select">
                                                <input type="checkbox" id="checkTodasInscripciones" aria-label="Seleccionar todas las deudas pendientes">
                                                <span>ID</span>
                                            </label>
                                        <?php else: ?>
                                            ID
                                        <?php endif; ?>
                                    </th>
                                    <th scope="col">Persona</th>
                                    <th scope="col">Fecha de inscripción</th>
                                    <th scope="col" class="column-money">Costo (S/)</th>
                                    <th scope="col" class="column-money">Saldo (S/)</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaInscripcionesBody">
                                <tr>
                                    <td colspan="<?= $canRegistrarPago ? 8 : 7; ?>" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando inscripciones...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid fa-receipt" aria-hidden="true"></i> pagos registrados</h2>
                            <p id="totalPagosEvento">Consultando pagos...</p>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--pagos-evento">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">ID</th>
                                    <th scope="col">Persona</th>
                                    <th scope="col">Fecha</th>
                                    <th scope="col" class="column-money">Monto (S/)</th>
                                    <th scope="col">Forma de pago</th>
                                    <th scope="col">Registrado por</th>
                                </tr>
                            </thead>
                            <tbody id="tablaPagosEventoBody">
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

<!-- Modal Registrar pago -->
<div class="maintenance-modal" id="modalPagoInscripcion" role="dialog" aria-modal="true" aria-labelledby="tituloModalPagoInscripcion" hidden>
    <div class="maintenance-modal__backdrop" data-close-modal="pago-inscripcion"></div>
    <div class="maintenance-modal__dialog">
        <header class="maintenance-modal__header">
            <div>
                <h2 id="tituloModalPagoInscripcion">Registrar pago</h2>
                <p id="descripcionModalPagoInscripcion">Confirma el pago de esta inscripción.</p>
            </div>
            <button type="button" class="maintenance-modal__close" id="btnCerrarModalPagoInscripcion" aria-label="Cerrar formulario">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>

        <form id="formPagoInscripcion" class="maintenance-form" novalidate>
            <div class="maintenance-modal__body">
                <div id="mensajeFormularioPagoInscripcion" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                <div class="maintenance-form__group">
                    <label>Inscripciones a cubrir</label>
                    <div id="listaAplicacionesPagoEvento" class="maintenance-payment-list"></div>
                    <small class="maintenance-form__error" id="errorPagoInscripcionAplicaciones" aria-live="polite"></small>
                </div>

                <p class="maintenance-form__help" id="pagoInscripcionTotalInfo"></p>

                <div class="maintenance-form__group">
                    <label for="pagoInscripcionFormaPago">Forma de pago <span class="maintenance-form__required">*</span></label>
                    <select id="pagoInscripcionFormaPago" required data-cs-select>
                        <option value="">Selecciona la forma de pago</option>
                    </select>
                    <small class="maintenance-form__error" id="errorPagoInscripcionFormaPago" aria-live="polite"></small>
                </div>

                <div class="maintenance-form__group">
                    <label for="pagoInscripcionTrabajador">Registrado por</label>
                    <select id="pagoInscripcionTrabajador" data-cs-select>
                        <option value="">Sin especificar</option>
                    </select>
                </div>
            </div>

            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarPagoInscripcion" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="submit" class="maintenance-primary-button" id="btnGuardarPagoInscripcion" title="Aceptar">
                    <i class="fa-solid fa-check" id="iconoBtnGuardarPagoInscripcion" aria-hidden="true"></i>
                    <span id="textoBtnGuardarPagoInscripcion">Aceptar</span>
                </button>
            </footer>
        </form>
    </div>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.puedeGenerarDeudaEvento = <?= $canGenerarDeuda ? 'true' : 'false'; ?>;
    window.puedeRegistrarPagoEvento = <?= $canRegistrarPago ? 'true' : 'false'; ?>;
</script>

<script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
<script src="<?= asset('/assets/js/pagos/eventos/gestionar_pagos_eventos.js') ?>"></script>

</body>
</html>
