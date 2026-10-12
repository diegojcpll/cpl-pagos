<?php

declare(strict_types=1);

// Variables que entrega AnulacionController: $canAnular, $canExtornar, $basePath, $moduleIcon (del layout).

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

/**
 * Tarjeta de listado con paginación arriba y abajo. Los ids siguen la
 * convención de MaintenancePagination: paginacion{Id}Superior/Inferior,
 * registrosPorPagina{Id}[Inferior], resumen{Id}, total{Id}, tabla{Id}Body.
 *
 * @param list<array{0:string,1?:string}> $columnas [texto, clases del th]
 */
if (!function_exists('tarjetaListadoAnulaciones')) {
    function tarjetaListadoAnulaciones(string $id, string $icono, string $titulo, array $columnas): void
    {
        $selectorTamano = static function (string $sufijo) use ($id): void { ?>
            <div class="maintenance-page-size">
                <label for="registrosPorPagina<?= e($id . $sufijo); ?>">Mostrar</label>
                <select id="registrosPorPagina<?= e($id . $sufijo); ?>" name="registrosPorPagina<?= e($id . $sufijo); ?>" data-cs-select>
                    <option value="5">5</option>
                    <option value="10">10</option>
                    <option value="15">15</option>
                </select>
                <span class="maintenance-page-size__suffix">por página</span>
            </div>
        <?php };
        ?>
        <section class="maintenance-list-card anulaciones-card">
            <header class="maintenance-list-card__header">
                <div>
                    <h2><i class="<?= e($icono); ?>" aria-hidden="true"></i> <?= e($titulo); ?></h2>
                    <p id="total<?= e($id); ?>">Consultando registros...</p>
                </div>

                <div class="maintenance-list-controls">
                    <div class="maintenance-pagination" id="paginacion<?= e($id); ?>Superior" aria-label="Paginación superior de <?= e(mb_strtolower($titulo)); ?>"></div>
                    <?php $selectorTamano(''); ?>
                </div>
            </header>

            <div class="maintenance-table-wrapper">
                <table class="maintenance-data-table anulaciones-tabla">
                    <thead>
                        <tr>
                            <?php foreach ($columnas as $columna): ?>
                                <th scope="col" class="<?= e($columna[1] ?? ''); ?>"><?= e($columna[0]); ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody id="tabla<?= e($id); ?>Body">
                        <tr>
                            <td colspan="<?= count($columnas); ?>" class="maintenance-table-empty">
                                <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                <span>Cargando registros...</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <footer class="maintenance-list-card__footer">
                <span id="resumen<?= e($id); ?>" class="maintenance-list-summary">Cargando registros...</span>

                <div class="maintenance-list-controls maintenance-list-controls--bottom">
                    <?php $selectorTamano('Inferior'); ?>
                    <div class="maintenance-pagination" id="paginacion<?= e($id); ?>Inferior" aria-label="Paginación inferior de <?= e(mb_strtolower($titulo)); ?>"></div>
                </div>
            </footer>
        </section>
        <?php
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<?php require_once VIEWS_PATH . '/layout/admin_head.php'; ?>

<?php
// Esta pantalla no figura en $cssSectionMap (admin_head.php), así que enlaza aquí
// sus hojas: mantenimientos.css (también la necesitan los cuadros cplConfirmar/cplAvisar)
// y la propia. Si se agrega la entrada al mapa, estos <link> sobran.
?>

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
                <span>Colegiado</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Anulaciones y extornos</span>
            </nav>

            <!-- VISTA 1: LISTADOS -->
            <div id="vistaAnulaciones">
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Anulaciones y extornos</h1>
                        <p>Anular un comprobante no borra el pago; extornar un pago devuelve su importe al saldo de las deudas.</p>
                    </div>
                </div>

                <!-- Comprobantes vigentes -->
                <section class="maintenance-filter-bar" aria-label="Búsqueda de comprobantes">
                    <div class="maintenance-filter maintenance-filter--busqueda">
                        <label for="buscarComprobante">Búsqueda</label>
                        <div class="maintenance-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input type="search" id="buscarComprobante" placeholder="Buscar comprobante por documento o receptor..." autocomplete="off" aria-label="Buscar comprobantes">
                        </div>
                    </div>
                </section>

                <?php tarjetaListadoAnulaciones('Comprobantes', 'fa-solid fa-file-invoice', 'Comprobantes vigentes', [
                    ['ID', 'column-id'], ['Documento'], ['Fecha', 'col-fecha col-center'], ['Receptor'],
                    ['Total S/', 'column-money'], ['Acciones', 'column-actions'],
                ]); ?>

                <!-- Pagos vigentes -->
                <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de pagos">
                    <div class="maintenance-filter maintenance-filter--busqueda">
                        <label for="buscarPago">Búsqueda</label>
                        <div class="maintenance-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input type="search" id="buscarPago" placeholder="Buscar pago por deudor o número..." autocomplete="off" aria-label="Buscar pagos">
                        </div>
                    </div>

                    <div class="maintenance-filter">
                        <label for="filtrarSituacionPago">Situación</label>
                        <select id="filtrarSituacionPago" name="filtrarSituacionPago" data-cs-select>
                            <option value="">Todas las situaciones</option>
                            <option value="con">Con comprobante</option>
                            <option value="sin">Sin comprobante</option>
                        </select>
                    </div>
                </section>

                <?php tarjetaListadoAnulaciones('Pagos', 'fa-solid fa-money-bill-transfer', 'Pagos vigentes', [
                    ['ID', 'column-id'], ['Deudor'], ['Fecha', 'col-fecha col-center'], ['Importe S/', 'column-money'],
                    ['Situación', 'col-situacion col-center'], ['Acciones', 'column-actions'],
                ]); ?>

                <!-- Historial -->
                <?php tarjetaListadoAnulaciones('Anulados', 'fa-solid fa-ban', 'Comprobantes anulados', [
                    ['ID', 'column-id'], ['Documento'], ['Fecha', 'col-fecha col-center'], ['Receptor'],
                    ['Total S/', 'column-money'], ['Motivo', 'col-motivo'], ['Acciones', 'column-actions'],
                ]); ?>

                <?php tarjetaListadoAnulaciones('Extornados', 'fa-solid fa-rotate-left', 'Pagos extornados', [
                    ['ID', 'column-id'], ['Deudor'], ['Fecha', 'col-fecha col-center'], ['Importe S/', 'column-money'],
                    ['Motivo', 'col-motivo'], ['Acciones', 'column-actions'],
                ]); ?>
            </div>

            <!-- VISTA 2: DETALLE (pantalla completa, sin botón X) -->
            <div id="vistaDetalleAnulacion" hidden>
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1 id="tituloDetalleAnulacion"><i class="fa-solid fa-file-invoice" aria-hidden="true"></i> Detalle</h1>
                        <p id="subtituloDetalleAnulacion">&nbsp;</p>
                    </div>
                    <div class="maintenance-header__actions">
                        <button type="button" class="maintenance-secondary-button" id="btnVolverAnulaciones">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            <span>Volver a anulaciones y extornos</span>
                        </button>
                    </div>
                </div>

                <section class="maintenance-list-card anulaciones-detalle-card">
                    <div id="cuerpoDetalleAnulacion" class="anulaciones-detalle"></div>
                </section>
            </div>

        </main>
    </section>
</div>

<!-- Modal anular comprobante / extornar pago (motivo obligatorio) -->
<div class="maintenance-modal" id="modalReversion" role="dialog" aria-modal="true" aria-labelledby="tituloModalReversion" hidden>
    <div class="maintenance-modal__backdrop" data-close-modal="reversion"></div>

    <div class="maintenance-modal__dialog anulaciones-modal">
        <header class="maintenance-modal__header">
            <div>
                <h2 id="tituloModalReversion">Anular comprobante</h2>
                <p id="descripcionModalReversion">&nbsp;</p>
            </div>
            <button type="button" class="maintenance-modal__close" id="btnCerrarModalReversion" aria-label="Cerrar formulario">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>

        <form id="formReversion" class="maintenance-form" novalidate>
            <div class="maintenance-modal__body">
                <div id="mensajeReversion" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>
                <div id="datosReversion"></div>

                <div class="maintenance-form__group">
                    <label for="motivoReversion">Motivo <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                    <textarea id="motivoReversion" rows="2" maxlength="255" placeholder="Ej: error de digitación, pago duplicado..."></textarea>
                    <small class="maintenance-form__error" id="errorMotivoReversion" aria-live="polite"></small>
                </div>
            </div>

            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarReversion" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="submit" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarReversion" title="Aceptar">
                    <i class="fa-solid fa-check" id="iconoBtnReversion" aria-hidden="true"></i>
                    <span id="textoBtnReversion">Aceptar</span>
                </button>
            </footer>
        </form>
    </div>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.puedeAnular = <?= $canAnular ? 'true' : 'false'; ?>;
    window.puedeExtornar = <?= $canExtornar ? 'true' : 'false'; ?>;
</script>

<script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
<script src="<?= asset('/assets/js/shared/maintenance-pagination.js') ?>"></script>
<script src="<?= asset('/assets/js/pagos/colegiado/anulaciones.js') ?>"></script>

</body>
</html>
