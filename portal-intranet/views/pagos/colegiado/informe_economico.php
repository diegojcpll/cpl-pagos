<?php
// ==============================================================================
// VISTA: Informe económico (Pagos > Colegiado). De solo lectura.
// NOTA: $informeRutas lo arma InformeEconomicoController::index(). Sin lógica de negocio aquí.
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
                    <span class="admin-breadcrumb__current" aria-current="page">Informe económico</span>
                </nav>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-scale-balanced'); ?>" aria-hidden="true"></i> Informe económico</h1>
                        <p>Ingresos y cuentas por cobrar por concepto, reparto entre el Consejo Nacional y el Departamental, e informe al Consejo Nacional (Estatuto Art. 44.d, 99, 100, 104 y 105; Reglamento Art. 41, 51 y 57). El sistema no registra egresos: es un informe de ingresos.</p>
                    </div>

                    <div class="maintenance-header__actions">
                        <button type="button" class="maintenance-secondary-button" id="btnExportarInforme" disabled>
                            <i class="fa-solid fa-file-excel" aria-hidden="true"></i>
                            <span>Exportar Excel</span>
                        </button>
                    </div>
                </div>

                <section class="maintenance-filter-bar" aria-label="Período del informe">
                    <div class="maintenance-filter">
                        <label for="informeAnio">Año</label>
                        <input type="number" id="informeAnio" min="2000" max="2100" step="1">
                    </div>

                    <div class="maintenance-filter">
                        <label for="informePeriodo">Período</label>
                        <select id="informePeriodo" data-cs-select>
                            <option value="anio">Año completo (balance general, Art. 105)</option>
                            <option value="s1">1.er semestre (Art. 44.d)</option>
                            <option value="s2">2.º semestre (Art. 44.d)</option>
                            <optgroup label="Un mes">
                                <?php foreach (['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Setiembre', 'Octubre', 'Noviembre', 'Diciembre'] as $i => $nombreMes): ?>
                                    <option value="m<?= sprintf('%02d', $i + 1) ?>"><?= $nombreMes ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        </select>
                    </div>
                </section>

                <div class="maintenance-form-message" id="mensajeInforme" role="alert" hidden></div>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid fa-coins" aria-hidden="true"></i> Ingresos y cuentas por cobrar</h2>
                            <p id="subtituloIngresos">Cargando...</p>
                        </div>
                    </header>
                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--informe">
                            <thead>
                                <tr>
                                    <th scope="col">Concepto</th>
                                    <th scope="col" title="Deudas generadas en el período">Generado (S/)</th>
                                    <th scope="col" title="Pagos aplicados en el período">Recaudado (S/)</th>
                                    <th scope="col" title="Saldo actual de lo generado en el período">Por cobrar (S/)</th>
                                </tr>
                            </thead>
                            <tbody id="tablaIngresos"></tbody>
                        </table>
                    </div>
                </section>

                <section class="maintenance-list-card informe-bloque">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid fa-code-branch" aria-hidden="true"></i> Reparto entre Consejos</h2>
                            <p>Lo recaudado en los conceptos que el Estatuto reparte (incorporación 30 %, carné 40 %, traslado 50 %, apelación 100 % para el Consejo Nacional).</p>
                        </div>
                    </header>
                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--informe">
                            <thead>
                                <tr>
                                    <th scope="col">Concepto</th>
                                    <th scope="col">Recaudado (S/)</th>
                                    <th scope="col" class="informe-centrado">% Nacional</th>
                                    <th scope="col">Corresponde al Consejo Nacional (S/)</th>
                                    <th scope="col">Queda en el Departamental (S/)</th>
                                </tr>
                            </thead>
                            <tbody id="tablaReparto"></tbody>
                        </table>
                    </div>
                </section>

                <section class="maintenance-list-card informe-bloque">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Informe al Consejo Nacional (Art. 104)</h2>
                            <p>Montos de los derechos de incorporación y de las cotizaciones mensuales, y registro de colegiados habilitados e inhabilitados.</p>
                        </div>
                    </header>
                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--informe">
                            <thead>
                                <tr>
                                    <th scope="col">Concepto</th>
                                    <th scope="col" class="informe-centrado">Pagos / cuotas</th>
                                    <th scope="col">Monto recaudado (S/)</th>
                                </tr>
                            </thead>
                            <tbody id="tablaArt104"></tbody>
                        </table>
                    </div>
                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--informe">
                            <thead>
                                <tr>
                                    <th scope="col">Colegiados por estado de habilitación</th>
                                    <th scope="col" class="informe-centrado">Total</th>
                                </tr>
                            </thead>
                            <tbody id="tablaColegiados"></tbody>
                        </table>
                    </div>
                </section>
            </main>
        </section>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.informeRutas = <?= json_encode($informeRutas ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/pagos/colegiado/informe_economico.js') ?>"></script>
</body>
</html>
