<?php
// ==============================================================================
// VISTA: Estados de inscripción (Eventos > Administrar)
// NOTA: Permisos ($canEditEstado, $canChangeEstado) y $estadoRutas los arma
//       EstadoInscripcionController::index(). Sin lógica de negocio aquí.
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
                    <span>Eventos</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Administrar</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span class="admin-breadcrumb__current" aria-current="page">Estados de inscripción</span>
                </nav>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-list-check'); ?>" aria-hidden="true"></i> Estados de inscripción</h1>
                        <p>Estados que puede tener una inscripción a un curso o evento. La lista es fija porque cada estado tiene reglas propias en el sistema: aquí solo se cambia el nombre y se activa o desactiva el que no es base.</p>
                    </div>
                </div>

                <div class="maintenance-form-message asistencia-aviso" id="avisoEstados" role="status" aria-live="polite" hidden></div>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-list-check'); ?>" aria-hidden="true"></i> Estados registrados</h2>
                            <p id="totalEstados">Consultando estados...</p>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--estado-inscripcion">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">Código</th>
                                    <th scope="col">Nombre</th>
                                    <th scope="col" title="Participa, se cobra, se le toma asistencia y puede recibir certificado">Cuenta como inscrito</th>
                                    <th scope="col" title="Bloquea inscribir dos veces a la misma persona en el mismo curso">Bloquea duplicados</th>
                                    <th scope="col">Inscripciones</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaEstadosBody">
                                <tr>
                                    <td colspan="7" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando estados...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span class="maintenance-list-summary">«Inscrito» y «Cancelado» son estados base y no se pueden desactivar. «En lista de espera» no la usa el Colegio (el Estatuto no la prevé) y por eso viene desactivada.</span>
                    </footer>
                </section>

                <!-- Modal Editar nombre -->
                <div class="maintenance-modal" id="modalEstado" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstado" hidden>
                    <div class="maintenance-modal__backdrop" data-close-modal="estado"></div>
                    <div class="maintenance-modal__dialog">
                        <header class="maintenance-modal__header">
                            <div>
                                <h2 id="tituloModalEstado">Editar estado</h2>
                                <p>Solo se puede cambiar el nombre: las reglas del estado no se editan desde aquí.</p>
                            </div>
                            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstado" aria-label="Cerrar formulario" title="Cerrar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            </button>
                        </header>

                        <form id="formEstado" class="maintenance-form" novalidate>
                            <input type="hidden" id="estadoCodigo" name="codigo" value="">

                            <div class="maintenance-modal__body">
                                <div class="maintenance-form__message" id="mensajeFormularioEstado" role="alert" hidden></div>

                                <div class="maintenance-form__group">
                                    <label for="estadoNombre">Nombre <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                    <input type="text" id="estadoNombre" name="nombre" maxlength="50" autocomplete="off" required>
                                    <small class="maintenance-form__error" id="errorEstadoNombre" aria-live="polite"></small>
                                </div>
                            </div>

                            <footer class="maintenance-modal__footer">
                                <button type="button" class="maintenance-secondary-button" id="btnCancelarEstado" title="Cancelar">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    <span>Cancelar</span>
                                </button>
                                <button type="submit" class="maintenance-primary-button" id="btnGuardarEstado" title="Aceptar">
                                    <i class="fa-solid fa-check" aria-hidden="true"></i>
                                    <span>Aceptar</span>
                                </button>
                            </footer>
                        </form>
                    </div>
                </div>
            </main>
        </section>
    </div>

    <script>
        window.basePath = <?= json_encode($basePath ?? '', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
        window.estadoPermissions = {
            canEdit: <?= json_encode($canEditEstado ?? false); ?>,
            canChangeStatus: <?= json_encode($canChangeEstado ?? false); ?>
        };
        window.estadoRutas = <?= json_encode($estadoRutas ?? [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/eventos/administrar/estado_inscripcion.js') ?>"></script>
</body>
</html>
