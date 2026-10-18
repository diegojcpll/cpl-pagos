<?php

declare(strict_types=1);

// Variables que entrega CuotaAnualController: $canGenerar, $basePath, $moduleIcon (del layout).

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
                <span class="admin-breadcrumb__current" aria-current="page">Generación de cuotas por año</span>
            </nav>

            <!-- VISTA 1: PERIODOS DEL AÑO -->
            <div id="vistaPeriodos">
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Generación de cuotas por año</h1>
                        <p>Elige el periodo anual y genera la cuota de los meses que necesites. Solo se crean las que faltan, nunca se duplican.</p>
                    </div>

                    <?php if ($canGenerar): ?>
                    <div class="maintenance-header__actions">
                        <button type="button" class="maintenance-primary-button" id="btnGenerarCuotas">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Generar cuotas</span>
                        </button>
                    </div>
                    <?php endif; ?>
                </div>

                <div id="alertaHuecos" class="cuotas-alerta-huecos" role="alert" hidden></div>

                <!-- Periodo anual: línea de tiempo Ene a Dic -->
                <section class="maintenance-list-card cuotas-anual-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid fa-calendar-check" aria-hidden="true"></i> <span id="tituloPeriodoAnual">Periodo anual</span></h2>
                            <p>Pulsa un mes para ver su detalle o, si aún no tiene cuotas, para generarlo.</p>
                        </div>

                        <div class="maintenance-list-controls">
                            <div class="maintenance-page-size">
                                <label for="selectAnioCuotas">Periodo anual</label>
                                <select id="selectAnioCuotas" name="selectAnioCuotas" data-cs-select>
                                    <option value="<?= e(date('Y')); ?>"><?= e(date('Y')); ?></option>
                                </select>
                            </div>
                        </div>
                    </header>

                    <div class="cuotas-anual-card__body">
                        <div class="linea-anual" id="lineaAnual" aria-label="Meses del año">
                            <div class="cuotas-cargando"><i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i> Cargando periodos...</div>
                        </div>

                        <div class="linea-anual__pie">
                            <div class="linea-anual__leyenda">
                                <span><span class="linea-anual__marca is-gen"></span>Generado</span>
                                <span><span class="linea-anual__marca is-parc"></span>Incompleto</span>
                                <span><span class="linea-anual__marca is-pend"></span>Sin generar</span>
                                <span><span class="linea-anual__marca is-fut"></span>Por venir</span>
                            </div>
                            <div class="linea-anual__resumen" id="resumenLineaAnual">&nbsp;</div>
                        </div>
                    </div>
                </section>

                <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de periodos">
                    <div class="maintenance-filter maintenance-filter--busqueda">
                        <label for="buscarPeriodo">Búsqueda</label>
                        <div class="maintenance-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input type="search" id="buscarPeriodo" name="buscarPeriodo" placeholder="Buscar por mes..." autocomplete="off" aria-label="Buscar periodos">
                        </div>
                    </div>

                    <div class="maintenance-filter">
                        <label for="filtrarEstadoPeriodo">Estado</label>
                        <select id="filtrarEstadoPeriodo" name="filtrarEstadoPeriodo" data-cs-select>
                            <option value="">Todos los estados</option>
                            <option value="gen">Generados (completos)</option>
                            <option value="parc">Incompletos (faltan colegiados)</option>
                            <option value="sin">Sin generar</option>
                            <option value="pagos">Con pagos (no se pueden eliminar)</option>
                        </select>
                    </div>

                    <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosPeriodo">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </section>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid fa-list" aria-hidden="true"></i> <span id="tituloPeriodos">Periodos</span></h2>
                            <p id="totalPeriodos">Consultando periodos...</p>
                        </div>

                        <div class="maintenance-list-controls">
                            <div class="maintenance-pagination" id="paginacionPeriodosSuperior" aria-label="Paginación superior de periodos"></div>

                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaPeriodos">Mostrar</label>
                                <select id="registrosPorPaginaPeriodos" name="registrosPorPaginaPeriodos" data-cs-select>
                                    <option value="5" selected>5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--cuotas-anio">
                            <thead>
                                <tr>
                                    <th scope="col">Periodo</th>
                                    <th scope="col" class="col-center">Cuotas</th>
                                    <th scope="col" class="column-money">Valor cuota S/</th>
                                    <th scope="col" class="column-money">Devengado S/</th>
                                    <th scope="col" class="column-money">Cobrado S/</th>
                                    <th scope="col" class="col-center">Avance</th>
                                    <th scope="col" class="col-center">Estado</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaPeriodosBody">
                                <tr>
                                    <td colspan="8" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando periodos...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="resumenPeriodos" class="maintenance-list-summary">Cargando registros...</span>

                        <div class="maintenance-list-controls maintenance-list-controls--bottom">
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaPeriodosInferior">Mostrar</label>
                                <select id="registrosPorPaginaPeriodosInferior" name="registrosPorPaginaPeriodosInferior" data-cs-select>
                                    <option value="5" selected>5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>

                            <div class="maintenance-pagination" id="paginacionPeriodosInferior" aria-label="Paginación inferior de periodos"></div>
                        </div>
                    </footer>
                </section>
            </div>

            <!-- VISTA 2: GENERAR / ACTUALIZAR CUOTAS (pantalla completa, sin botón X) -->
            <?php if ($canGenerar): ?>
            <div id="vistaGenerarCuotas" hidden>
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1 id="tituloVistaCuotas"><i class="fa-solid fa-bolt" aria-hidden="true"></i> Generar cuotas</h1>
                        <p id="descripcionVistaCuotas">&nbsp;</p>
                    </div>
                    <div class="maintenance-header__actions">
                        <button type="button" class="maintenance-secondary-button" id="btnVolverDesdeGenerar">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            <span>Volver a periodos</span>
                        </button>
                    </div>
                </div>

                <form id="formCuotas" class="maintenance-list-card cuotas-form-card" novalidate>
                    <div class="cuotas-form-card__body">
                        <div id="mensajeFormularioCuotas" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                        <div class="maintenance-form__grid maintenance-form__grid--3">
                            <div class="maintenance-form__group">
                                <label for="gcAnio">Año <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                <input type="text" id="gcAnio" name="gcAnio" class="cuotas-input-anio" inputmode="numeric" maxlength="4" autocomplete="off">
                                <small class="maintenance-form__error" id="gcAnioError" aria-live="polite"></small>
                                <small class="cuotas-hint" id="gcAnioHint"></small>
                            </div>

                            <div class="maintenance-form__group">
                                <label for="gcMonto">Valor de la cuota S/ <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                <input type="number" id="gcMonto" name="gcMonto" class="cuotas-input-monto" step="0.10" min="0" autocomplete="off">
                                <small class="maintenance-form__help" id="gcMontoEstatuto"></small>
                                <small class="maintenance-form__error" id="gcMontoError" aria-live="polite"></small>
                            </div>

                            <div class="maintenance-form__group">
                                <label for="gcVence">Vencimiento</label>
                                <input type="text" id="gcVence" name="gcVence" disabled>
                            </div>
                        </div>

                        <div class="meses-barra">
                            <h3 class="cuotas-seccion">Meses <span id="gcContador" class="meses-barra__contador"></span></h3>
                            <div class="meses-barra__acciones">
                                <button type="button" class="cuotas-btn-link" id="gcMarcarTodos">Marcar pendientes</button>
                                <button type="button" class="cuotas-btn-link" id="gcDesmarcar">Desmarcar</button>
                            </div>
                        </div>

                        <div id="gcMeses" class="meses-grid"></div>
                        <div id="gcResumen"></div>
                        <div id="gcPrev"></div>
                    </div>

                    <footer class="cuotas-form-card__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarCuotas" title="Cancelar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            <span>Cancelar</span>
                        </button>
                        <button type="submit" class="maintenance-primary-button" id="gcBoton" title="Aceptar">
                            <i class="fa-solid fa-check" id="gcBotonIcono" aria-hidden="true"></i>
                            <span id="gcBotonTexto">Aceptar</span>
                        </button>
                    </footer>
                </form>
            </div>
            <?php endif; ?>

            <!-- VISTA 3: DETALLE DEL PERIODO (pantalla completa, sin botón X) -->
            <div id="vistaDetallePeriodo" hidden>
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1 id="tituloDetallePeriodo"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Cuotas del periodo</h1>
                        <p>Lo devengado en el periodo y lo que falta cobrar.</p>
                    </div>
                    <div class="maintenance-header__actions">
                        <button type="button" class="maintenance-secondary-button" id="btnVolverDesdeDetalle">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            <span>Volver a periodos</span>
                        </button>
                        <?php if ($canGenerar): ?>
                        <button type="button" class="maintenance-primary-button" id="btnActualizarDesdeDetalle">
                            <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>
                            <span>Actualizar cuotas</span>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>

                <section class="maintenance-list-card">
                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--cuotas-detalle">
                            <thead>
                                <tr>
                                    <th scope="col">Concepto</th>
                                    <th scope="col" class="col-center">Cuotas</th>
                                    <th scope="col" class="column-money">Devengado S/</th>
                                    <th scope="col" class="column-money">Cobrado S/</th>
                                    <th scope="col" class="column-money">Por cobrar S/</th>
                                    <th scope="col" class="col-center">Aún deben</th>
                                </tr>
                            </thead>
                            <tbody id="tablaDetallePeriodoBody"></tbody>
                        </table>
                    </div>
                </section>
            </div>

        </main>
    </section>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.puedeGenerarCuotas = <?= $canGenerar ? 'true' : 'false'; ?>;
</script>

<script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
<script src="<?= asset('/assets/js/shared/maintenance-pagination.js') ?>"></script>
<script src="<?= asset('/assets/js/pagos/colegiado/cuotas_anio.js') ?>"></script>

</body>
</html>
