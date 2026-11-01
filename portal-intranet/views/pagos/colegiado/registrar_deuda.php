<?php

declare(strict_types=1);

// Pagos > Colegiado > Registrar deuda. El controlador ya validó login y permiso
// ("colegiado_pago" / "create"); aquí solo se arma la pantalla. Los datos llegan
// por /api/pagos/colegiado/colegiados (listar_deudores, catalogos, crear_externo,
// crear_deuda).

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
<style>
    /* «Nueva deuda»: un poco más ancha que el modal estándar (420 px), con los campos bien espaciados. */
    .maintenance-modal__dialog--medio { width: min(94vw, 640px); }
    #modalDeuda .maintenance-modal__body { display: flex; flex-direction: column; gap: 18px; }
    #modalDeuda .maintenance-form__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
    @media (max-width: 560px) { #modalDeuda .maintenance-form__grid { grid-template-columns: 1fr; } }
    /* «Ver deudas»: fechas, estados y acciones centrados */
    #modalVerDeudas .col-center, #modalVerDeudas .column-actions { text-align: center; }
</style>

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
                <span class="admin-breadcrumb__current" aria-current="page">Registrar deuda</span>
            </nav>

            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Registrar deuda</h1>
                    <p>Busca a la persona y pulsa el ícono de acciones para registrarle una deuda, o crea un deudor externo nuevo.</p>
                </div>
                <div class="maintenance-header__actions">
                    <button type="button" class="maintenance-primary-button" id="btnNuevoDeudor">
                        <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                        <span>Nuevo deudor (externo)</span>
                    </button>
                </div>
            </div>

            <section class="maintenance-filter-bar">
                <div class="maintenance-filter maintenance-filter--busqueda">
                    <label for="buscarDeudor">Búsqueda</label>
                    <div class="maintenance-search">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <input type="search" id="buscarDeudor" placeholder="Buscar por apellidos, nombres, registro CPP, RUC o documento..." autocomplete="off">
                    </div>
                </div>
                <div class="maintenance-filter">
                    <label for="filtroTipoDeuda">Tipo</label>
                    <select id="filtroTipoDeuda" name="filtroTipoDeuda" data-cs-select>
                        <option value="" selected>Todos</option>
                        <option value="COL">Colegiados</option>
                        <option value="EXT">Externos</option>
                    </select>
                </div>
                <div class="maintenance-filter">
                    <label for="filtroSituacionDeuda">Situación</label>
                    <select id="filtroSituacionDeuda" name="filtroSituacionDeuda" data-cs-select>
                        <option value="">Todas las situaciones</option>
                        <option value="deuda">Con deuda pendiente</option>
                        <option value="vencida">Con deuda vencida</option>
                        <option value="aldia">Al día</option>
                    </select>
                </div>
                <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosDeudor">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>
            </section>

            <section class="maintenance-list-card">
                <header class="maintenance-list-card__header">
                    <div>
                        <h2><i class="fa-solid fa-users" aria-hidden="true"></i> Colegiados y externos</h2>
                        <p id="totalDeudores">Consultando registros...</p>
                    </div>

                    <div class="maintenance-list-controls">
                        <div class="maintenance-pagination" id="paginacionDeudaSuperior" aria-label="Paginación superior"></div>

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaDeuda">Mostrar</label>
                            <select id="registrosPorPaginaDeuda" name="registrosPorPaginaDeuda" data-cs-select>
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
                        <tbody id="tablaDeudoresBody">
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
                    <span id="resumenDeudores" class="maintenance-list-summary">Cargando registros...</span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">
                        <div class="maintenance-pagination" id="paginacionDeudaInferior" aria-label="Paginación inferior"></div>
                    </div>
                </footer>
            </section>

        </main>
    </section>
</div>

<!-- Modal Nueva deuda -->
<div class="maintenance-modal" id="modalDeuda" role="dialog" aria-modal="true" aria-labelledby="tituloModalDeuda" hidden>
    <div class="maintenance-modal__backdrop" data-close-modal="deuda"></div>
    <div class="maintenance-modal__dialog maintenance-modal__dialog--medio">
        <header class="maintenance-modal__header">
            <div>
                <h2 id="tituloModalDeuda">Nueva deuda</h2>
                <p id="subtituloModalDeuda">Registra un concepto pendiente de cobro.</p>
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

                <div id="grupoDeudaPeriodo" hidden>
                    <div class="maintenance-form__grid">
                        <div class="maintenance-form__group">
                            <label for="deudaPeriodo">Generar desde el mes <span class="maintenance-form__required">*</span></label>
                            <select id="deudaPeriodo" data-cs-select></select>
                            <small class="maintenance-form__error" id="errorDeudaPeriodo" aria-live="polite"></small>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="deudaCantidad">Cantidad de cuotas <span class="maintenance-form__required">*</span></label>
                            <select id="deudaCantidad" data-cs-select></select>
                            <small class="maintenance-form__error" id="errorDeudaCantidad" aria-live="polite"></small>
                        </div>
                    </div>
                    <p class="maintenance-form__help" id="resumenCuotasDeuda" style="margin-top:8px"></p>
                </div>

                <div class="maintenance-form__grid">
                    <div class="maintenance-form__group">
                        <label for="deudaMonto" id="etiquetaDeudaMonto">Monto <span class="maintenance-form__required">*</span></label>
                        <input type="number" id="deudaMonto" min="0.01" step="0.01" placeholder="Ej: 50.00" required>
                        <small class="maintenance-form__error" id="errorDeudaMonto" aria-live="polite"></small>
                    </div>

                    <div class="maintenance-form__group">
                        <label for="deudaVencimiento">Fecha de vencimiento <span class="maintenance-form__required">*</span></label>
                        <input type="date" id="deudaVencimiento">
                        <small class="maintenance-form__error" id="errorDeudaVencimiento" aria-live="polite"></small>
                    </div>
                </div>

                <div class="maintenance-form__group" id="grupoDeudaDescripcion">
                    <label for="deudaDescripcion">Descripción</label>
                    <input type="text" id="deudaDescripcion" maxlength="255" placeholder="Ej: Cuota ordinaria - setiembre 2026" autocomplete="off">
                    <small class="maintenance-form__error" id="errorDeudaDescripcion" aria-live="polite"></small>
                </div>

                <!-- Solo para externos: por qué se le cobra (se guarda junto con la descripción) -->
                <div class="maintenance-form__group" id="grupoDeudaSustento" hidden>
                    <label for="deudaSustento">Sustento <span class="maintenance-form__required">*</span></label>
                    <textarea id="deudaSustento" rows="3" maxlength="500" placeholder="Ej: Alquiler del auditorio el 15/11, solicitud N.° 23 firmada por el interesado"></textarea>
                    <small class="maintenance-form__help">Esta persona no es colegiada: indica por qué se le cobra. Queda guardado en la deuda junto con quién la registró.</small>
                    <small class="maintenance-form__error" id="errorDeudaSustento" aria-live="polite"></small>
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

<!-- Modal Deudas de la persona (ver y eliminar) -->
<div class="maintenance-modal" id="modalVerDeudas" role="dialog" aria-modal="true" aria-labelledby="tituloModalVerDeudas" hidden>
    <div class="maintenance-modal__backdrop" data-close-modal="ver-deudas"></div>
    <div class="maintenance-modal__dialog maintenance-modal__dialog--wide" style="width: min(94vw, 900px);">
        <header class="maintenance-modal__header">
            <div>
                <h2 id="tituloModalVerDeudas">Deudas</h2>
                <p id="subtituloModalVerDeudas">Solo se pueden eliminar las deudas que no tienen pagos.</p>
            </div>
            <button type="button" class="maintenance-modal__close" data-close-modal="ver-deudas" aria-label="Cerrar">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>
        <div class="maintenance-modal__body">
            <div id="mensajeVerDeudas" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>
            <div class="maintenance-table-wrapper">
                <table class="maintenance-data-table">
                    <thead>
                        <tr>
                            <th scope="col">Concepto</th>
                            <th scope="col">Descripción</th>
                            <th scope="col" class="col-center">Vence</th>
                            <th scope="col" class="column-money">Monto (S/)</th>
                            <th scope="col" class="column-money">Saldo (S/)</th>
                            <th scope="col" class="col-center">Estado</th>
                            <th scope="col" class="column-actions">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tablaVerDeudasBody"></tbody>
                </table>
            </div>
        </div>
        <footer class="maintenance-modal__footer">
            <button type="button" class="maintenance-secondary-button" data-close-modal="ver-deudas">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                <span>Cerrar</span>
            </button>
        </footer>
    </div>
</div>

<!-- Modal Nuevo deudor externo -->
<div class="maintenance-modal" id="modalDeudor" role="dialog" aria-modal="true" aria-labelledby="tituloModalDeudor" hidden>
    <div class="maintenance-modal__backdrop" data-close-modal="deudor"></div>
    <div class="maintenance-modal__dialog maintenance-modal__dialog--wide">
        <header class="maintenance-modal__header">
            <div>
                <h2 id="tituloModalDeudor">Nuevo deudor externo</h2>
                <p>Persona o empresa que no es colegiada, para poder generarle deudas.</p>
            </div>
            <button type="button" class="maintenance-modal__close" id="btnCerrarModalDeudor" aria-label="Cerrar formulario">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>

        <form id="formDeudor" class="maintenance-form" novalidate>
            <div class="maintenance-modal__body">
                <div id="mensajeFormularioDeudor" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                <div class="maintenance-form__grid">
                    <div class="maintenance-form__group">
                        <label for="deudorTipoDoc">Tipo de documento <span class="maintenance-form__required">*</span></label>
                        <select id="deudorTipoDoc" required data-cs-select>
                            <option value="">Selecciona</option>
                        </select>
                        <small class="maintenance-form__error" id="errorDeudorTipoDoc" aria-live="polite"></small>
                    </div>

                    <div class="maintenance-form__group">
                        <label for="deudorNroDoc">Número de documento <span class="maintenance-form__required">*</span></label>
                        <input type="text" id="deudorNroDoc" maxlength="15" autocomplete="off" required>
                        <small class="maintenance-form__error" id="errorDeudorNroDoc" aria-live="polite"></small>
                    </div>

                    <div class="maintenance-form__group maintenance-form__group--full" id="grupoRazonSocial" hidden>
                        <label for="deudorRazonSocial">Razón social <span class="maintenance-form__required">*</span></label>
                        <input type="text" id="deudorRazonSocial" maxlength="255" autocomplete="off">
                        <small class="maintenance-form__error" id="errorDeudorRazonSocial" aria-live="polite"></small>
                    </div>

                    <div class="maintenance-form__group" id="grupoApePaterno">
                        <label for="deudorApePaterno">Apellido paterno <span class="maintenance-form__required">*</span></label>
                        <input type="text" id="deudorApePaterno" maxlength="255" autocomplete="off">
                        <small class="maintenance-form__error" id="errorDeudorApePaterno" aria-live="polite"></small>
                    </div>

                    <div class="maintenance-form__group" id="grupoApeMaterno">
                        <label for="deudorApeMaterno">Apellido materno <span class="maintenance-form__required">*</span></label>
                        <input type="text" id="deudorApeMaterno" maxlength="255" autocomplete="off">
                        <small class="maintenance-form__error" id="errorDeudorApeMaterno" aria-live="polite"></small>
                    </div>

                    <div class="maintenance-form__group" id="grupoNombres">
                        <label for="deudorNombres">Nombres <span class="maintenance-form__required">*</span></label>
                        <input type="text" id="deudorNombres" maxlength="255" autocomplete="off">
                        <small class="maintenance-form__error" id="errorDeudorNombres" aria-live="polite"></small>
                    </div>

                    <div class="maintenance-form__group" id="grupoFechaNac">
                        <label for="deudorFechaNac">Fecha de nacimiento <span class="maintenance-form__required">*</span></label>
                        <input type="date" id="deudorFechaNac" min="1900-01-01">
                        <small class="maintenance-form__error" id="errorDeudorFechaNac" aria-live="polite"></small>
                    </div>

                    <div class="maintenance-form__group">
                        <label for="deudorDireccion">Dirección</label>
                        <input type="text" id="deudorDireccion" maxlength="255" autocomplete="off">
                    </div>
                </div>
            </div>

            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarDeudor" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="submit" class="maintenance-primary-button" id="btnGuardarDeudor" title="Aceptar">
                    <i class="fa-solid fa-check" id="iconoBtnGuardarDeudor" aria-hidden="true"></i>
                    <span id="textoBtnGuardarDeudor">Aceptar</span>
                </button>
            </footer>
        </form>
    </div>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.puedeEliminarDeuda = <?= !empty($puedeEliminarDeuda) ? 'true' : 'false'; ?>;
</script>

<script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
<script src="<?= asset('/assets/js/pagos/colegiado/registrar_deuda.js') ?>"></script>

</body>
</html>
