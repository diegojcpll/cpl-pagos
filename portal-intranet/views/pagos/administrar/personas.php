<?php

declare(strict_types=1);


$canCreatePersona = hasPermission('persona', 'create');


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
                <span>Administrar</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Datos generales de personas</span>
            </nav>

            <!-- VISTA 1: LISTADO DE PERSONAS -->
            <div id="vistaListaPersonas">

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Datos generales de personas</h1>
                        <p>Administra el registro maestro de personas naturales y jurídicas usado en Pagos.</p>
                    </div>

                    <?php if ($canCreatePersona): ?>
                        <button type="button" class="maintenance-primary-button" id="btnNuevaPersona">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Nueva persona</span>
                        </button>
                    <?php endif; ?>
                </div>

                <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de personas">
                    <div class="maintenance-filter maintenance-filter--busqueda">
                        <label for="buscarPersona">Búsqueda</label>
                        <div class="maintenance-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input type="search" id="buscarPersona" name="buscarPersona" placeholder="Buscar por documento, nombres o razón social..." autocomplete="off" aria-label="Buscar personas">
                        </div>
                    </div>

                    <div class="maintenance-filter">
                        <label for="filtrarEstadoPersona">Estado</label>
                        <select id="filtrarEstadoPersona" name="filtrarEstadoPersona" data-cs-select>
                            <option value="">Todos los estados</option>
                            <option value="1">Activo</option>
                            <option value="0">Inactivo</option>
                        </select>
                    </div>

                    <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosPersona">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>
                </section>

                <section class="maintenance-list-card">
                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Personas registradas</h2>
                            <p id="totalPersonas">Consultando personas...</p>
                        </div>

                        <div class="maintenance-list-controls">
                            <div class="maintenance-pagination" id="paginacionPersonasSuperior" aria-label="Paginación superior de personas"></div>

                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaPersonas">Mostrar</label>
                                <select id="registrosPorPaginaPersonas" name="registrosPorPaginaPersonas" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--personas">
                            <thead>
                                <tr>
                                    <th scope="col" class="column-id">ID</th>
                                    <th scope="col">Apellidos y nombres / Razón social</th>
                                    <th scope="col">Documento</th>
                                    <th scope="col">Tipo</th>
                                    <th scope="col">Celular</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col" class="column-actions">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tablaPersonasBody">
                                <tr>
                                    <td colspan="7" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando personas...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="resumenPersonas" class="maintenance-list-summary">Cargando registros...</span>

                        <div class="maintenance-list-controls maintenance-list-controls--bottom">
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaPersonasInferior">Mostrar</label>
                                <select id="registrosPorPaginaPersonasInferior" name="registrosPorPaginaPersonasInferior" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>

                            <div class="maintenance-pagination" id="paginacionPersonasInferior" aria-label="Paginación inferior de personas"></div>
                        </div>
                    </footer>
                </section>

            </div>
            <!-- FIN VISTA 1 -->

            <!-- VISTA 2: FORMULARIO DE PERSONA A PANTALLA COMPLETA
                 (antes modal; con 14 campos (identificación + contacto)
                 el modal --wide de 3 columnas seguía sobrando ~260px de
                 scroll interno incluso tras achicar el espaciado global
                 -- mismo mecanismo de vistas usado en Información
                 laboral / Sanciones / Incorporar colegiados.) -->
            <div id="vistaFormularioPersona" hidden>

                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> <span id="tituloVistaFormularioPersona">Nueva persona</span></h1>
                        <p id="descripcionModalPersona">Completa los datos de la persona.</p>
                    </div>

                    <div class="maintenance-header__actions">
                        <button type="button" class="maintenance-secondary-button" id="btnVolverListaPersonas">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            <span>Volver al listado</span>
                        </button>
                    </div>
                </div>

                <section class="maintenance-list-card">
                    <form id="formPersona" class="maintenance-form" novalidate>
                        <input type="hidden" id="personaId" name="per_id" value="">

                        <div class="maintenance-modal__body">
                            <div id="mensajeFormularioPersona" class="maintenance-form-message" role="alert" aria-live="assertive" hidden></div>

                            <div class="maintenance-form__grid maintenance-form__grid--3">

                                <div class="maintenance-form__group">
                                    <label for="personaTipoPersona">Tipo de persona <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                    <select id="personaTipoPersona" data-cs-select required>
                                        <option value="N">Natural</option>
                                        <option value="C">Colegiado</option>
                                        <option value="E">Empresa / Jurídica</option>
                                    </select>
                                    <small class="maintenance-form__error" id="errorPersonaTipoPersona" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="personaTipoDocumento">Tipo de documento <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                    <select id="personaTipoDocumento" data-cs-select required>
                                        <option value="">Selecciona el tipo</option>
                                    </select>
                                    <small class="maintenance-form__error" id="errorPersonaTipoDocumento" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="personaNroDocumento">N.° de documento <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                    <input type="text" id="personaNroDocumento" maxlength="15" placeholder="Ej: 41927436" autocomplete="off" required>
                                    <small class="maintenance-form__error" id="errorPersonaNroDocumento" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="personaApePaterno">Apellido paterno</label>
                                    <input type="text" id="personaApePaterno" maxlength="255" placeholder="Ej: Acevedo" autocomplete="off">
                                    <small class="maintenance-form__error" id="errorPersonaApePaterno" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="personaApeMaterno">Apellido materno</label>
                                    <input type="text" id="personaApeMaterno" maxlength="255" placeholder="Ej: Vílchez" autocomplete="off">
                                    <small class="maintenance-form__error" id="errorPersonaApeMaterno" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="personaNombres">Nombres</label>
                                    <input type="text" id="personaNombres" maxlength="255" placeholder="Ej: Víctor Manuel" autocomplete="off">
                                    <small class="maintenance-form__error" id="errorPersonaNombres" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group maintenance-form__group--span2">
                                    <label for="personaRazonSocial">Razón social</label>
                                    <input type="text" id="personaRazonSocial" maxlength="255" placeholder="Ej: Comunicaciones Norte S.A.C." autocomplete="off">
                                    <small class="maintenance-form__help">Obligatoria solo si el tipo de persona es "Empresa / Jurídica".</small>
                                    <small class="maintenance-form__error" id="errorPersonaRazonSocial" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="personaGenero">Género</label>
                                    <select id="personaGenero" data-cs-select>
                                        <option value="">Sin especificar</option>
                                        <option value="M">Masculino</option>
                                        <option value="F">Femenino</option>
                                    </select>
                                    <small class="maintenance-form__error" id="errorPersonaGenero" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="personaFechaNacimiento">Fecha de nacimiento <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                                    <input type="date" id="personaFechaNacimiento" min="1900-01-01">
                                    <small class="maintenance-form__error" id="errorPersonaFechaNacimiento" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="personaNacionalidad">Nacionalidad</label>
                                    <select id="personaNacionalidad" data-cs-select>
                                        <option value="">Sin especificar</option>
                                    </select>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="personaTelefono">Teléfono</label>
                                    <input type="text" id="personaTelefono" maxlength="20" placeholder="Ej: 074 205544" autocomplete="off">
                                    <small class="maintenance-form__error" id="errorPersonaTelefono" aria-live="polite"></small>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="personaCelular">Celular</label>
                                    <input type="text" id="personaCelular" maxlength="15" placeholder="Ej: 979 000 000" autocomplete="off">
                                    <small class="maintenance-form__error" id="errorPersonaCelular" aria-live="polite"></small>
                                </div>

                            </div>

                            <input type="hidden" id="personaUbigeoId" name="ubigeo_id" value="">

                            <!-- Ubicación en cascada Departamento -> Provincia ->
                                 Distrito (antes un solo <select> con las 3
                                 concatenadas y sin forma de filtrar); Provincia y
                                 Distrito se habilitan recién al elegir el nivel
                                 anterior, mismo patrón que centro_laboral.php /
                                 informacion_laboral.php. Va en su propia grilla
                                 de 3 columnas para que el trío quede siempre
                                 junto en una sola fila, sin mezclarse con el
                                 resto de campos. -->
                            <div class="maintenance-form__grid maintenance-form__grid--3">

                                <div class="maintenance-form__group">
                                    <label for="personaDepartamento">Departamento</label>
                                    <select id="personaDepartamento" data-cs-select>
                                        <option value="">Selecciona un departamento</option>
                                    </select>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="personaProvincia">Provincia</label>
                                    <select id="personaProvincia" data-cs-select disabled>
                                        <option value="">Selecciona una provincia</option>
                                    </select>
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="personaDistrito">Distrito</label>
                                    <select id="personaDistrito" data-cs-select disabled>
                                        <option value="">Selecciona un distrito</option>
                                    </select>
                                </div>

                            </div>

                            <div class="maintenance-form__grid maintenance-form__grid--3">

                                <div class="maintenance-form__group">
                                    <label for="personaDireccion">Dirección</label>
                                    <input type="text" id="personaDireccion" maxlength="255" placeholder="Ej: Calle Elías Aguirre N.° 326" autocomplete="off">
                                </div>

                                <div class="maintenance-form__group">
                                    <label for="personaEmail">Correo electrónico</label>
                                    <input type="email" id="personaEmail" maxlength="255" placeholder="correo@ejemplo.com" autocomplete="off">
                                    <small class="maintenance-form__error" id="errorPersonaEmail" aria-live="polite"></small>
                                </div>

                            </div>
                        </div>

                        <footer class="maintenance-modal__footer">
                            <button type="button" class="maintenance-secondary-button" id="btnCancelarPersona" title="Cancelar">
                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                <span>Cancelar</span>
                            </button>
                            <button type="submit" class="maintenance-primary-button" id="btnGuardarPersona" title="Aceptar">
                                <i class="fa-solid fa-check" id="iconoBtnGuardarPersona" aria-hidden="true"></i>
                                <span id="textoBtnGuardarPersona">Aceptar</span>
                            </button>
                        </footer>
                    </form>
                </section>

            </div>
            <!-- FIN VISTA 2 -->

            <!-- Modal cambiar estado -->
            <div class="maintenance-modal" id="modalEstadoPersona" role="dialog" aria-modal="true" aria-labelledby="tituloModalEstadoPersona" aria-describedby="descripcionModalEstadoPersona" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="estado-persona"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEstadoPersona">Cambiar estado</h2>
                            <p>Confirma la operación seleccionada.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEstadoPersona" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon" id="iconoModalEstadoPersona" aria-hidden="true">
                            <i class="fa-solid fa-circle-exclamation"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEstadoPersona">¿Deseas cambiar el estado de esta persona?</p>
                            <p class="maintenance-confirmation-help">La persona conservará sus relaciones existentes.</p>
                        </div>

                        <input type="hidden" id="personaEstadoId" value="">
                        <div class="maintenance-form-message" id="mensajeEstadoPersona" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEstadoPersona" title="Cancelar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            <span>Cancelar</span>
                        </button>
                        <button type="button" class="maintenance-primary-button" id="btnConfirmarEstadoPersona">
                            <i class="fa-solid fa-power-off" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEstadoPersona">Confirmar</span>
                        </button>
                    </footer>
                </div>
            </div>

            <!-- Modal eliminar -->
            <div class="maintenance-modal" id="modalEliminarPersona" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarPersona" aria-describedby="descripcionModalEliminarPersona" hidden>
                <div class="maintenance-modal__backdrop" data-close-modal="eliminar-persona"></div>

                <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
                    <header class="maintenance-modal__header">
                        <div>
                            <h2 id="tituloModalEliminarPersona">Eliminar persona</h2>
                            <p>Confirma la eliminación permanente.</p>
                        </div>

                        <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarPersona" aria-label="Cerrar confirmación" title="Cerrar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </header>

                    <div class="maintenance-modal__body">
                        <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete" aria-hidden="true">
                            <i class="fa-solid fa-trash-can"></i>
                        </div>

                        <div class="maintenance-confirmation-content">
                            <p class="maintenance-confirmation-message" id="descripcionModalEliminarPersona">¿Deseas eliminar permanentemente esta persona?</p>
                            <p class="maintenance-confirmation-help">La operación solo se realizará si no está vinculada a un colegiado, pago, comprobante, deuda o inscripción. Esta acción no se puede deshacer.</p>
                        </div>

                        <input type="hidden" id="personaEliminarId" value="">
                        <div class="maintenance-form-message" id="mensajeEliminarPersona" role="alert" aria-live="assertive" hidden></div>
                    </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarPersona" title="Cancelar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            <span>Cancelar</span>
                        </button>
                        <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarPersona">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                            <span id="textoBtnConfirmarEliminarPersona">Eliminar</span>
                        </button>
                    </footer>
                </div>
            </div>

        </main>
    </section>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
</script>

<script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
<script src="<?= asset('/assets/js/shared/documento-identidad.js') ?>"></script>
<script src="<?= asset('/assets/js/pagos/administrar/persona.js') ?>"></script>

</body>
</html>
