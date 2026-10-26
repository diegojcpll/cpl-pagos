<?php
// ==============================================================================
// VISTA: Reportes de Pagos (gráfico + tabla). Una sola vista para los 9 reportes: el grupo
// «Reportes» del menú abre cada uno con ?r=N. De solo lectura.
// NOTA: ReporteGraficoController::index() pasa $n (el número de reporte). Los datos llegan de
// /api/pagos/reportes_graficos y los dibuja public/assets/js/pagos/reportes_graficos.js (Chart.js).
// ==============================================================================

/* número => [etiqueta del menú, ícono, título, descripción, usa periodo, gráfico circular] */
$reportes = [
    1 => ['Recaudación de caja', 'fa-cash-register', 'Recaudación de caja por periodo', 'Monto cobrado por periodo y forma de pago. Fuente: Registrar pago y Cierre de caja.', true, false],
    2 => ['Ingresos por concepto', 'fa-chart-pie', 'Ingresos por concepto de cobro', 'Qué conceptos generan los ingresos del colegio. Fuente: Concepto de cobro y Registrar pago.', true, true],
    3 => ['Devengado vs cobro', 'fa-chart-column', 'Devengado contra recaudado', 'Lo que se debía cobrar frente a lo cobrado y el porcentaje de cobranza de toda la institución. Fuente: Generación de cuotas por año y Registrar pago.', true, false],
    4 => ['Morosidad', 'fa-hourglass-half', 'Morosidad por antigüedad', 'Deuda vencida agrupada por días de atraso a una fecha de corte. Fuente: Moras y multas.', false, false],
    5 => ['Estado de habilitación', 'fa-user-shield', 'Estado de habilitación de colegiados', 'Cuántos colegiados pueden ejercer y quiénes tienen el estado desactualizado. Fuente: Recalcular habilitación.', false, true],
    6 => ['Comprobantes', 'fa-file-invoice', 'Comprobantes emitidos (registro de ventas)', 'Comprobantes por periodo con el IGV generado. Fuente: Comprobantes y Anulaciones y extornos.', true, false],
    7 => ['Cierres de caja', 'fa-scale-balanced', 'Cierres de caja y diferencias', 'Diferencia diaria entre lo declarado por el cajero y lo registrado por el sistema. Fuente: Cierre de caja.', true, false],
    8 => ['Pagos de eventos', 'fa-calendar-days', 'Pagos de cursos y eventos', 'Lo pagado y pendiente por evento según su fecha de realización. Fuente: Gestionar pagos de eventos.', true, false],
    9 => ['Moras y multas', 'fa-gavel', 'Moras y multas de los colegiados', 'Colegiados con cuotas vencidas, su nivel de mora (según la configuración vigente) y si tienen una multa por mora pendiente de pago. Fuente: Registrar pago y Recalcular habilitación.', false, true],
];

$n = isset($reportes[(int) ($n ?? 1)]) ? (int) $n : 1;
[$etiqueta, $icono, $titulo, $descripcion, $usaPeriodo, $esCircular] = $reportes[$n];

/* Filtros propios de cada reporte (los combos vacíos los llena el JS con los catálogos reales). */
$filtroCajero = static fn (int $n): string => '
                        <div class="maintenance-filter">
                            <label for="f' . $n . 'Cajero">Cajero</label>
                            <select id="f' . $n . 'Cajero" data-catalogo="cajeros"><option value="">Todos los cajeros</option></select>
                        </div>';
$filtroForma = static fn (int $n): string => '
                        <div class="maintenance-filter">
                            <label for="f' . $n . 'Forma">Forma de pago</label>
                            <select id="f' . $n . 'Forma" data-catalogo="formas"><option value="">Todas</option></select>
                        </div>';

$filtros = [
    1 => $filtroCajero(1) . $filtroForma(1),
    2 => $filtroCajero(2) . $filtroForma(2) . '
                        <div class="maintenance-filter">
                            <label for="f2Grafico">Tipo de gráfico</label>
                            <select id="f2Grafico">
                                <option value="doughnut">Circular</option>
                                <option value="bar">Barras</option>
                            </select>
                        </div>',
    3 => '',
    4 => '
                        <div class="maintenance-filter">
                            <label for="f4Corte">Fecha de corte</label>
                            <input type="date" id="f4Corte">
                        </div>
                        <div class="maintenance-filter">
                            <label for="f4Nivel">Nivel de mora</label>
                            <select id="f4Nivel">
                                <option value="">Todos los niveles</option>
                                <option>Leve</option>
                                <option>Inhabilitación</option>
                                <option>Suspensión</option>
                            </select>
                        </div>
                        <div class="maintenance-filter rg-buscar">
                            <label for="f4Buscar">Buscar colegiado</label>
                            <input type="search" id="f4Buscar" placeholder="Nombre o N.° de colegiatura" autocomplete="off">
                        </div>',
    5 => '
                        <div class="maintenance-filter">
                            <label for="f5Estado">Estado actual</label>
                            <select id="f5Estado" data-catalogo="estados_habilitacion"><option value="">Todos los estados</option></select>
                        </div>
                        <div class="maintenance-filter rg-buscar">
                            <label for="f5Buscar">Buscar colegiado</label>
                            <input type="search" id="f5Buscar" placeholder="Nombre o N.° de colegiatura" autocomplete="off">
                        </div>
                        <label class="rg-check"><input type="checkbox" id="f5Desact"> Solo desactualizados</label>',
    6 => $filtroCajero(6) . $filtroForma(6) . '
                        <div class="maintenance-filter">
                            <label for="f6Tipo">Tipo</label>
                            <select id="f6Tipo" data-catalogo="tipos_comprobante"><option value="">Todos los tipos</option></select>
                        </div>
                        <div class="maintenance-filter">
                            <label for="f6Estado">Estado</label>
                            <select id="f6Estado">
                                <option value="">Vigentes y anulados</option>
                                <option>Vigente</option>
                                <option>Anulado</option>
                            </select>
                        </div>',
    7 => $filtroCajero(7) . $filtroForma(7) . '
                        <div class="maintenance-filter">
                            <label for="f7Estado">Estado del cierre</label>
                            <select id="f7Estado">
                                <option value="">Todos</option>
                                <option>Cuadrado</option>
                                <option>Sobrante</option>
                                <option>Faltante</option>
                            </select>
                        </div>',
    8 => '
                        <div class="maintenance-filter">
                            <label for="f8Situacion">Situación de pago</label>
                            <select id="f8Situacion">
                                <option value="">Todos los eventos</option>
                                <option value="pendiente">Con saldo pendiente</option>
                                <option value="pagado">Pagados por completo</option>
                            </select>
                        </div>
                        <div class="maintenance-filter rg-buscar">
                            <label for="f8Buscar">Buscar evento</label>
                            <input type="search" id="f8Buscar" placeholder="Nombre del curso o evento" autocomplete="off">
                        </div>',
    9 => '
                        <div class="maintenance-filter">
                            <label for="f9Nivel">Nivel de mora</label>
                            <select id="f9Nivel">
                                <option value="">Todos los niveles</option>
                                <option value="OK">Leve (con cuotas vencidas)</option>
                                <option value="INH">Inhabilitación</option>
                                <option value="SUS">Suspensión</option>
                            </select>
                        </div>
                        <div class="maintenance-filter rg-buscar">
                            <label for="f9Buscar">Buscar colegiado</label>
                            <input type="search" id="f9Buscar" placeholder="Nombre o N.° de colegiatura" autocomplete="off">
                        </div>
                        <label class="rg-check"><input type="checkbox" id="f9Multa"> Solo con multa pendiente</label>',
];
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
                <a href="<?= e(($basePath ?? '') . '/pagos_dashboard'); ?>">Dashboard</a>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Pagos</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Reportes</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page"><?= e($etiqueta); ?></span>
            </nav>

            <section class="maintenance-list-card rg-card" id="r<?= $n; ?>">
                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid <?= e($icono); ?>" aria-hidden="true"></i> <?= e($titulo); ?></h2>
                        <p><?= e($descripcion); ?></p>
                    </div>
                    <div class="rg-header-derecha">
                        <span class="rg-total" id="t<?= $n; ?>"></span>
                    </div>
                </header>
                <div class="rg-toolbar">
                    <div class="rg-fila">
                        <?php if ($usaPeriodo): ?>
                        <div class="rg-periodo" id="p<?= $n; ?>"></div>
                        <?php endif; ?>
<?= $filtros[$n]; ?>

                        <button type="button" class="maintenance-secondary-button rg-btn-restablecer" id="btnRestablecer<?= $n; ?>" title="Volver a los valores iniciales">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i><span>Restablecer</span>
                        </button>
                        <div class="rg-botones">
                            <button type="button" class="rg-btn-icono" data-exportar="<?= $n; ?>" title="Exportar a Excel" aria-label="Exportar a Excel"><i class="fa-solid fa-file-excel" aria-hidden="true"></i></button>
                            <button type="button" class="rg-btn-icono rg-btn-icono--imprimir" onclick="window.print()" title="Imprimir" aria-label="Imprimir"><i class="fa-solid fa-print" aria-hidden="true"></i></button>
                        </div>
                    </div>
                    <div class="rg-fila">
                        <fieldset class="rg-vistas" aria-label="Qué mostrar">
                            <legend>Mostrar</legend>
                            <label><input type="checkbox" id="v<?= $n; ?>Grafico" checked> Gráfico</label>
                            <label><input type="checkbox" id="v<?= $n; ?>Detalle" checked> Detalle</label>
                        </fieldset>
                    </div>
                    <p class="rg-error" id="p<?= $n; ?>Error" role="alert" hidden></p>
                </div>
                <div class="rg-body" id="body<?= $n; ?>">
                    <div class="rg-chart<?= $esCircular ? ' rg-chart--pie' : ''; ?>" id="graf<?= $n; ?>"><canvas id="c<?= $n; ?>"></canvas></div>
                    <div class="rg-tabla-col" id="det<?= $n; ?>">
                        <div class="maintenance-table-wrapper rg-table" id="wrap<?= $n; ?>"><table class="maintenance-data-table" id="tb<?= $n; ?>"></table></div>
                        <p class="rg-hint" id="hint<?= $n; ?>" hidden><i class="fa-solid fa-arrows-up-down" aria-hidden="true"></i> <span></span></p>
                    </div>
                </div>
            </section>

        </main>
    </section>
</div>

<script>
    window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
</script>

<script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
<script src="<?= asset('/assets/js/vendor/chart.umd.min.js') ?>"></script>
<script src="<?= asset('/assets/js/pagos/reportes_graficos.js') ?>"></script>

</body>
</html>
