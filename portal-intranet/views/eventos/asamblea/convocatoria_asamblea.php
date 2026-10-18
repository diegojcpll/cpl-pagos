<?php
// ==============================================================================
// VISTA: Convocatoria de Asamblea General (y de Ceremonias oficiales cuando $esCeremonia)
// NOTA: Permisos ($can*), $conceptos, $conceptoMonto y $asambleaRutas los arma
//       ConvocatoriaAsambleaController::index(). Sin lógica de negocio aquí.
// ==============================================================================
// En ceremonias, dentro del contenido de la página (<main>) el texto visible habla de «ceremonia» en vez de «asamblea».
// Solo se tocan los nodos de texto y los atributos placeholder/title/aria-label: nunca ids, clases, rutas ni scripts.
// Se respeta lo que cita al Estatuto sobre la asamblea que aprueba la multa.
if ($esCeremonia) {
    ob_start(static function (string $html): string {
        $cambiar = static function (string $texto): string {
            $texto = str_replace(
                ['Ej: Asamblea General Ordinaria 2026', 'aprobación de la asamblea)'],
                ['Ej: Ceremonia de juramento 2026', 'aprobación de la asamblea__KEEP)'],
                $texto
            );
            $texto = preg_replace(
                ['/(?<![\w-])asambleas(?![\w-])/u', '/(?<![\w-])Asambleas(?![\w-])/u', '/(?<![\w-])asamblea(?![\w-])/u', '/(?<![\w-])Asamblea(?![\w-])/u'],
                ['ceremonias', 'Ceremonias', 'ceremonia', 'Ceremonia'],
                $texto
            ) ?? $texto;

            return str_replace('asamblea__KEEP', 'asamblea', $texto);
        };

        $inicio = strpos($html, '<main');
        $fin = strrpos($html, '</main>');
        if ($inicio === false || $fin === false) {
            return $html;
        }

        $partes = preg_split('/(<script\b.*?<\/script>|<style\b.*?<\/style>|<[^>]+>)/is', substr($html, $inicio, $fin - $inicio), -1, PREG_SPLIT_DELIM_CAPTURE);
        foreach ($partes as $n => $parte) {
            if ($n % 2 === 0) {
                $partes[$n] = $cambiar($parte);
            } elseif ($parte !== '' && $parte[0] === '<' && !preg_match('/^<(script|style)\b/i', $parte)) {
                $partes[$n] = preg_replace_callback(
                    '/\b(placeholder|title|aria-label)="([^"]*)"/u',
                    static fn (array $m): string => $m[1] . '="' . $cambiar($m[2]) . '"',
                    $parte
                );
            }
        }

        return substr($html, 0, $inicio) . implode('', $partes) . substr($html, $fin);
    });
}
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
                    <span>Eventos</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span><?= $esCeremonia ? 'Ceremonias oficiales' : 'Asamblea General'; ?></span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page"><?= $esCeremonia ? 'Convocatoria ceremonias' : 'Convocatoria asamblea'; ?></span>
                </nav>

                <!-- VISTA 1: LISTADO DE ASAMBLEAS -->
                <div id="vistaListaAsambleas">
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-bullhorn'); ?>" aria-hidden="true"></i> <?= $esCeremonia ? 'Convocatoria ceremonias' : 'Convocatoria asamblea'; ?></h1>
                            <p><?= $esCeremonia
                                ? 'Ceremonias oficiales del Colegio (Reglamento Art. 22 y 23): la asistencia es obligatoria y la inasistencia injustificada genera multa (DEUDA).'
                                : 'Convocatorias obligatorias para los miembros que conforman la asamblea (Art. 56.a). La inasistencia injustificada genera multa (DEUDA).'; ?></p>
                        </div>

                        <?php if ($canCreateAsamblea): ?>
                            <button type="button" class="maintenance-primary-button" id="btnNuevaAsamblea">
                                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                <span><?= $esCeremonia ? 'Nueva ceremonia' : 'Nueva asamblea'; ?></span>
                            </button>
                        <?php endif; ?>
                    </div>

                    <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de asambleas">
                        <div class="maintenance-filter maintenance-filter--busqueda">
                            <label for="buscarAsamblea">Búsqueda</label>
                            <div class="maintenance-search">
                                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                                <input type="search" id="buscarAsamblea" name="buscarAsamblea" placeholder="Buscar por título, número, lugar o fecha..." autocomplete="off" aria-label="Buscar asambleas">
                            </div>
                        </div>

                        <div class="maintenance-filter">
                            <label for="filtrarEstadoAsamblea">Estado</label>
                            <select id="filtrarEstadoAsamblea" name="filtrarEstadoAsamblea" data-cs-select>
                                <option value="">Todos los estados</option>
                                <option value="1">Activas</option>
                                <option value="0">Inactivas</option>
                            </select>
                        </div>

                        <div class="maintenance-filter"<?= $esCeremonia ? ' style="display:none"' : ''; ?>>
                            <label for="filtrarTipoAsamblea">Tipo</label>
                            <select id="filtrarTipoAsamblea" name="filtrarTipoAsamblea" data-cs-select>
                                <option value="">Todos los tipos</option>
                                <option value="O">Ordinaria</option>
                                <option value="E">Extraordinaria</option>
                            </select>
                        </div>

                        <div class="maintenance-filter">
                            <label for="filtrarRegistroAsamblea">Registro</label>
                            <select id="filtrarRegistroAsamblea" name="filtrarRegistroAsamblea" data-cs-select>
                                <option value="">Todo el registro</option>
                                <option value="C">Convocada</option>
                                <option value="E">En curso</option>
                                <option value="R">Realizada</option>
                                <option value="A">Anulada</option>
                            </select>
                        </div>

                        <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosAsamblea">
                            <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            <span>Limpiar</span>
                        </button>
                    </section>

                    <section class="maintenance-list-card">
                        <header class="maintenance-list-card__header">
                            <div>
                                <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-bullhorn'); ?>" aria-hidden="true"></i> Asambleas registradas</h2>
                                <p id="totalAsambleas">Consultando asambleas...</p>
                                <p id="resumenFrecuenciaAsambleas" class="maintenance-form__help" hidden></p>
                            </div>

                            <div class="maintenance-list-controls">
                                <div class="maintenance-pagination" id="paginacionAsambleasSuperior" aria-label="Paginación superior de asambleas"></div>

                                <div class="maintenance-page-size">
                                    <label for="registrosPorPaginaAsambleas">Mostrar</label>
                                    <select id="registrosPorPaginaAsambleas" name="registrosPorPaginaAsambleas" data-cs-select>
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="15">15</option>
                                    </select>
                                    <span class="maintenance-page-size__suffix">por página</span>
                                </div>
                            </div>
                        </header>

                        <div class="maintenance-table-wrapper">
                            <table class="maintenance-data-table maintenance-data-table--asambleas">
                                <thead>
                                    <tr>
                                        <th scope="col" class="column-id">ID</th>
                                        <th scope="col">Título</th>
                                        <th scope="col">Tipo</th>
                                        <th scope="col">Fecha</th>
                                        <th scope="col" class="column-money">Multa (S/)</th>
                                        <th scope="col">Registro</th>
                                        <th scope="col">Estado</th>
                                        <th scope="col" class="column-actions">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tablaAsambleasBody">
                                    <tr>
                                        <td colspan="8" class="maintenance-table-empty">
                                            <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                            <span>Cargando asambleas...</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <footer class="maintenance-list-card__footer">
                            <span id="resumenAsambleas" class="maintenance-list-summary">Cargando registros...</span>

                            <div class="maintenance-list-controls maintenance-list-controls--bottom">
                                <div class="maintenance-page-size">
                                    <label for="registrosPorPaginaAsambleasInferior">Mostrar</label>
                                    <select id="registrosPorPaginaAsambleasInferior" name="registrosPorPaginaAsambleasInferior" data-cs-select>
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="15">15</option>
                                    </select>
                                    <span class="maintenance-page-size__suffix">por página</span>
                                </div>

                                <div class="maintenance-pagination" id="paginacionAsambleasInferior" aria-label="Paginación inferior de asambleas"></div>
                            </div>
                        </footer>
                    </section>
                </div>

                <!-- VISTA 2: FORMULARIO NUEVA / EDITAR ASAMBLEA -->
                <div id="vistaFormularioAsamblea" hidden>
                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-bullhorn'); ?>" aria-hidden="true"></i> <span id="tituloFormularioAsamblea">Nueva asamblea</span></h1>
                            <p>Datos de la convocatoria.</p>
                        </div>

                        <div class="maintenance-header__actions">
                            <button type="button" class="maintenance-secondary-button" id="btnVolverListaAsambleas">
                                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                <span>Volver al listado</span>
                            </button>
                        </div>
                    </div>

                    <section class="maintenance-list-card asamblea-formulario">
                        <form id="formAsamblea" class="maintenance-form" novalidate>
                            <input type="hidden" id="asambleaId" name="asam_id" value="">

                            <div id="mensajeFormularioAsamblea" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                            <div class="maintenance-form-section">
                                <h3 class="maintenance-form-section__title">Datos generales</h3>

                                <div class="maintenance-form__grid maintenance-form__grid--3">
                                    <div class="maintenance-form__group asamblea-span-2">
                                        <label for="asambleaTitulo">Título <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                        <input type="text" id="asambleaTitulo" name="asam_titulo" maxlength="255" placeholder="Ej: Asamblea General Ordinaria 2026" autocomplete="off" required>
                                        <small class="maintenance-form__error" id="errorAsambleaTitulo" aria-live="polite"></small>
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="asambleaNumero">N° de convocatoria</label>
                                        <input type="text" id="asambleaNumero" name="asam_numero" placeholder="Automático" readonly>
                                    </div>

                                    <div class="maintenance-form__group"<?= $esCeremonia ? ' style="display:none"' : ''; ?>>
                                        <label for="asambleaTipo">Tipo</label>
                                        <select id="asambleaTipo" name="asam_tipo" data-cs-select>
                                            <option value="O">Ordinaria</option>
                                            <option value="E">Extraordinaria</option>
                                            <option value="C">Ceremonia</option>
                                        </select>
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="asambleaModalidad">Modalidad</label>
                                        <select id="asambleaModalidad" name="asam_modalidad" data-cs-select>
                                            <option value="P">Presencial</option>
                                            <option value="V">Virtual</option>
                                            <option value="M">Mixta</option>
                                        </select>
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="asambleaEstadoRegistro">Estado de registro</label>
                                        <select id="asambleaEstadoRegistro" name="asam_estado_registro" data-cs-select>
                                            <option value="C">Convocada</option>
                                            <option value="E">En curso</option>
                                            <option value="R">Realizada</option>
                                            <option value="A">Anulada</option>
                                        </select>
                                    </div>

                                    <div class="maintenance-form__group maintenance-form__group--full">
                                        <label for="asambleaDescripcion">Descripción</label>
                                        <textarea id="asambleaDescripcion" name="asam_descripcion" rows="3" maxlength="5000" placeholder="Motivo / acuerdos generales de la asamblea..."></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="maintenance-form-section">
                                <h3 class="maintenance-form-section__title">Fechas y lugar</h3>

                                <div class="maintenance-form__grid maintenance-form__grid--3">
                                    <div class="maintenance-form__group">
                                        <label for="asambleaFechaConvocatoriaD">Fecha de convocatoria</label>
                                        <div class="asamblea-fecha-hora">
                                            <input type="date" id="asambleaFechaConvocatoriaD" aria-label="Fecha de convocatoria">
                                            <input type="time" id="asambleaFechaConvocatoriaT" aria-label="Hora de convocatoria">
                                        </div>
                                        <small class="maintenance-form__help">Fecha en la que se enviará la convocatoria por correo.</small>
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="asambleaInicioD">Fecha y hora de inicio <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                        <div class="asamblea-fecha-hora">
                                            <input type="date" id="asambleaInicioD" aria-label="Fecha de inicio" required>
                                            <input type="time" id="asambleaInicioT" aria-label="Hora de inicio">
                                        </div>
                                        <small class="maintenance-form__error" id="errorAsambleaInicio" aria-live="polite"></small>
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="asambleaFinD">Fecha y hora de fin</label>
                                        <div class="asamblea-fecha-hora">
                                            <input type="date" id="asambleaFinD" aria-label="Fecha de fin">
                                            <input type="time" id="asambleaFinT" aria-label="Hora de fin">
                                        </div>
                                        <small class="maintenance-form__error" id="errorAsambleaFin" aria-live="polite"></small>
                                    </div>

                                    <div class="maintenance-form__group asamblea-span-2">
                                        <label for="asambleaLugar">Lugar</label>
                                        <input type="text" id="asambleaLugar" name="asam_lugar" maxlength="255" placeholder="Ej: Auditorio del CPL" autocomplete="off">
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="asambleaEnlace">Enlace (si es virtual)</label>
                                        <input type="url" id="asambleaEnlace" name="asam_enlace" maxlength="255" placeholder="https://meet..." autocomplete="off">
                                        <small class="maintenance-form__error" id="errorAsambleaEnlace" aria-live="polite"></small>
                                    </div>
                                </div>
                            </div>

                            <div class="maintenance-form-section"<?= $esCeremonia ? ' style="display:none"' : ''; ?>>
                                <h3 class="maintenance-form-section__title">Citaciones y quórum</h3>

                                <div class="maintenance-form__grid maintenance-form__grid--3">
                                    <div class="maintenance-form__group">
                                        <label for="asambleaSegundaD">Segunda citación (opcional)</label>
                                        <div class="asamblea-fecha-hora">
                                            <input type="date" id="asambleaSegundaD" aria-label="Fecha de la segunda citación">
                                            <input type="time" id="asambleaSegundaT" aria-label="Hora de la segunda citación">
                                        </div>
                                        <small class="maintenance-form__help">Si en la primera no hay quórum (Reglamento Art. 18).</small>
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="asambleaTerceraD">Tercera citación (opcional)</label>
                                        <div class="asamblea-fecha-hora">
                                            <input type="date" id="asambleaTerceraD" aria-label="Fecha de la tercera citación">
                                            <input type="time" id="asambleaTerceraT" aria-label="Hora de la tercera citación">
                                        </div>
                                        <small class="maintenance-form__help">Se sesiona con los presentes.</small>
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="asambleaCitacion">Citación en la que se realiza</label>
                                        <select id="asambleaCitacion" name="asam_citacion_realizada" data-cs-select>
                                            <option value="1">Primera citación</option>
                                            <option value="2">Segunda citación</option>
                                            <option value="3">Tercera citación</option>
                                        </select>
                                        <small class="maintenance-form__help">En la extraordinaria define el quórum: 2/3 de los hábiles, 20 % o los presentes.</small>
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="asambleaQuorum">Quórum mínimo (opcional)</label>
                                        <input type="number" id="asambleaQuorum" name="asam_quorum_minimo" min="0" step="1" placeholder="Ej: 120" autocomplete="off">
                                        <small class="maintenance-form__help">Solo para la ordinaria: el Estatuto no fija un quórum departamental.</small>
                                    </div>
                                </div>
                            </div>

                            <div class="maintenance-form-section">
                                <h3 class="maintenance-form-section__title">Agenda</h3>

                                <div class="asamblea-agenda">
                                    <table class="asamblea-agenda__tabla">
                                        <thead>
                                            <tr>
                                                <th scope="col">Hora</th>
                                                <th scope="col">Descripción</th>
                                                <th scope="col"><span class="sr-only">Quitar</span></th>
                                            </tr>
                                        </thead>
                                        <tbody id="agendaAsambleaBody"></tbody>
                                    </table>

                                    <div class="asamblea-agenda__nuevo">
                                        <div class="maintenance-form__group">
                                            <input type="time" id="agendaAsambleaHora" aria-label="Hora del ítem de agenda">
                                        </div>
                                        <div class="maintenance-form__group">
                                            <input type="text" id="agendaAsambleaDescripcion" maxlength="255" placeholder="Ej: Informe de gestión del Decano periodo 2025-2026" aria-label="Descripción del ítem de agenda" autocomplete="off">
                                        </div>
                                        <button type="button" class="maintenance-secondary-button" id="btnAgregarAgendaAsamblea">
                                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                            <span>Agregar</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="maintenance-form-section"<?= $esCeremonia ? ' style="display:none"' : ''; ?>>
                                <h3 class="maintenance-form-section__title">Acta de la asamblea</h3>

                                <div class="maintenance-form__grid maintenance-form__grid--3">
                                    <div class="maintenance-form__group">
                                        <label for="asambleaActaNumero">N° de acta</label>
                                        <input type="text" id="asambleaActaNumero" name="asam_acta_numero" maxlength="50" placeholder="Ej: Acta N.° 012-2026" autocomplete="off">
                                        <small class="maintenance-form__help">Número en el libro de actas (Estatuto Art. 43.a).</small>
                                    </div>

                                    <div class="maintenance-form__group asamblea-span-2">
                                        <label for="asambleaActaEnlace">Enlace al acta digitalizada (opcional)</label>
                                        <input type="url" id="asambleaActaEnlace" name="asam_acta_enlace" maxlength="255" placeholder="https://..." autocomplete="off">
                                    </div>
                                </div>
                            </div>

                            <div class="maintenance-form-section">
                                <h3 class="maintenance-form-section__title">Multa por inasistencia</h3>

                                <div class="maintenance-form__grid maintenance-form__grid--3">
                                    <div class="maintenance-form__group">
                                        <label for="asambleaConcepto">Concepto de cobro</label>
                                        <select id="asambleaConcepto" name="conc_id" data-cs-select>
                                            <?php foreach ($conceptos as $c): ?>
                                                <option value="<?= (int) $c['conc_id']; ?>" <?= (int) $c['conc_id'] === 14 ? 'selected' : ''; ?>><?= e($c['conc_nombre']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="asambleaMonto">Monto (S/)</label>
                                        <input type="number" id="asambleaMonto" name="asam_monto_multa" step="0.01" min="0" placeholder="Ej: 150.00" autocomplete="off">
                                        <small class="maintenance-form__help">Reglamento Art. 65: S/ 10.00 por inasistencia injustificada (reajustable por el Consejo con aprobación de la asamblea); la tardanza de hasta 30 minutos paga la mitad.</small>
                                    </div>

                                    <div class="maintenance-form__group">
                                        <label for="asambleaDias">Días hábiles para pagar</label>
                                        <input type="number" id="asambleaDias" name="asam_dias_venc_multa" min="0" placeholder="Ej: 30" autocomplete="off">
                                    </div>

                                    <div class="maintenance-form__group maintenance-form__group--switch maintenance-form__group--full">
                                        <label for="asambleaEstadoActivo">
                                            Asamblea activa
                                            <small class="maintenance-form__help">Baja lógica; al desactivarla no aparece en listados operativos.</small>
                                        </label>
                                        <label class="maintenance-switch">
                                            <input type="checkbox" id="asambleaEstadoActivo" name="asam_estado" checked>
                                            <span class="maintenance-switch__track"><span class="maintenance-switch__thumb"></span></span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <footer class="asamblea-formulario__footer">
                                <button type="button" class="maintenance-secondary-button" id="btnCancelarAsamblea" title="Cancelar">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    <span>Cancelar</span>
                                </button>
                                <button type="submit" class="maintenance-primary-button" id="btnGuardarAsamblea" title="Aceptar">
                                    <i class="fa-solid fa-check" id="iconoBtnGuardarAsamblea" aria-hidden="true"></i>
                                    <span id="textoBtnGuardarAsamblea">Aceptar</span>
                                </button>
                            </footer>
                        </form>
                    </section>
                </div>

                <!-- Modal Cambiar Estado -->
                <div class="maintenance-modal" id="modalEstadoAsamblea" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoAsamblea" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="estado-asamblea"></div>
                    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalEstadoAsamblea">Cambiar estado</h2>
                                <p>Confirma la operación seleccionada.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoAsamblea" aria-label="Cerrar confirmación" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <div class="maintenance-modal__body">
                            <div class="maintenance-confirmation-icon" id="iconoModalEstadoAsamblea" aria-hidden="true">
                                <i class="fa-solid fa-circle-exclamation"></i>
                            </div>

                            <div class="maintenance-confirmation-content">
                                <p class="maintenance-confirmation-message" id="descripcionModalEstadoAsamblea">¿Deseas cambiar el estado de esta asamblea?</p>
                                <p class="maintenance-confirmation-help">Una asamblea inactiva no aparece en los listados operativos.</p>
                            </div>

                            <div class="maintenance-form-message" id="mensajeEstadoAsamblea" role="alert" aria-live="assertive" hidden></div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoAsamblea" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoAsamblea">
                                <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                                <span id="textoBtnConfirmarEstadoAsamblea">Confirmar</span>
                            </button>
                        </footer>
                    </div>
                </div>

                <!-- Modal Eliminar -->
                <div class="maintenance-modal" id="modalEliminarAsamblea" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarAsamblea" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="eliminar-asamblea"></div>
                    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalEliminarAsamblea">Eliminar asamblea</h2>
                                <p>Confirma la eliminación permanente.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarAsamblea" aria-label="Cerrar confirmación" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <div class="maintenance-modal__body">
                            <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                                <i class="fa-solid fa-trash-can"></i>
                            </div>

                            <div class="maintenance-confirmation-content">
                                <p class="maintenance-confirmation-message" id="descripcionModalEliminarAsamblea">¿Deseas eliminar permanentemente esta asamblea?</p>
                                <p class="maintenance-confirmation-help">Se eliminará la asamblea y su asistencia registrada. No se puede deshacer. No aplica si ya generó multas.</p>
                            </div>

                            <div class="maintenance-form-message" id="mensajeEliminarAsamblea" role="alert" aria-live="assertive" hidden></div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarAsamblea" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarAsamblea">
                                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                <span id="textoBtnConfirmarEliminarAsamblea">Eliminar</span>
                            </button>
                        </footer>
                    </div>
                </div>
            </main>
        </section>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.asambleaPermissions = {
            canCreate: <?= json_encode($canCreateAsamblea ?? false); ?>,
            canEdit: <?= json_encode($canEditAsamblea ?? false); ?>,
            canChangeStatus: <?= json_encode($canChangeEstadoAsamblea ?? false); ?>,
            canDelete: <?= json_encode($canDeleteAsamblea ?? false); ?>
        };
        window.familiaConvocatoria = <?= json_encode($esCeremonia ? 'ceremonia' : 'asamblea'); ?>;
        window.asambleaRutas = <?= json_encode($asambleaRutas ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.asambleaConceptoMonto = <?= json_encode($conceptoMonto ?? new stdClass(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?>;
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/shared/maintenance-pagination.js') ?>"></script>
    <script src="<?= asset('/assets/js/eventos/asamblea/convocatoria_asamblea.js') ?>"></script>
</body>
</html>
