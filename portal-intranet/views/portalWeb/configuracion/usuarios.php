<?php
/**
 * Vista: Portal web > Configuración > Usuarios.
 * Sin lógica de negocio: todo lo que usa lo arma UsuarioController::index().
 * Migrado desde portal-intranet/Sistema_Seguridad/Usuarios.php.
 */
require_once PROJECT_ROOT . '/includes/public/components/render-components.php';
?>

<!DOCTYPE html>
<html lang="es">
<?php require_once VIEWS_PATH . '/layout/admin_head.php'; ?>

<!-- Sin "font-sans": ver el comentario en Sistema_Seguridad/configuracion.php
     -- esa clase, sin tailwind.config personalizado, pisaba la tipografía
     institucional (Inter) de global.css en toda la página, topbar/sidebar
     incluidos. -->

<body class="bg-gray-50 min-h-screen text-gray-800">
    <?php require_once VIEWS_PATH . '/layout/admin_topbar.php'; ?>
    <div class="admin-layout" id="adminLayout">
        <?php require_once VIEWS_PATH . '/layout/admin_sidebar.php'; ?>
        <section class="admin-content">

            <main class="admin-page page">

                <!-- Breadcrumb -->
                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?= e($basePath ?? ''); ?>/dashboard">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <span>Portal web</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>
                    <span>Configuración</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <span class="admin-breadcrumb__current">Usuarios</span>
                </nav>

                <!-- VISTA 1: LISTADO DE USUARIOS -->
                <div id="vistaListaUsuarios">

                <!-- Encabezado: mismo patrón .maintenance-header que categorias.php -->
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-users'); ?>" aria-hidden="true"></i> Usuarios</h1>
                        <p>Administra colegiados, staff y sus permisos de acceso al sistema.</p>
                    </div>

                    <?php if ($canCreateUser): ?>
                        <button type="button" id="abrirNuevoUsuario" class="maintenance-primary-button">
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                            <span>Nuevo usuario</span>
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Tarjetas resumen: solo esta página distingue Suspendido de
                     Inactivo, por eso conserva sus propios rótulos (no forman
                     parte del patrón base de categorias.php). El estilo visual
                     viene del componente compartido .metric-card de admin.css;
                     las clases usuario-stat-* que quedan son solo semánticas. -->
                <div class="usuarios-stats admin-metrics">

                    <div class="metric-card metric-card--gray usuario-stat-card usuario-stat-total">
                        <div class="metric-card__icon">
                            <i class="fa-solid fa-users"></i>
                        </div>

                        <div class="metric-card__data">
                            <strong class="metric-card__value" id="count-total">0</strong>
                            <span class="metric-card__label">Total usuarios</span>
                        </div>
                    </div>

                    <div class="metric-card metric-card--green usuario-stat-card usuario-stat-activos">
                        <div class="metric-card__icon">
                            <i class="fa-solid fa-check"></i>
                        </div>

                        <div class="metric-card__data">
                            <strong class="metric-card__value" id="count-activos">0</strong>
                            <span class="metric-card__label">Activos</span>
                        </div>
                    </div>

                    <div class="metric-card metric-card--yellow usuario-stat-card usuario-stat-inactivos">
                        <div class="metric-card__icon">
                            <i class="fa-solid fa-pause"></i>
                        </div>

                        <div class="metric-card__data">
                            <strong class="metric-card__value" id="count-inactivos">0</strong>
                            <span class="metric-card__label">Inactivos</span>
                        </div>
                    </div>

                    <div class="metric-card metric-card--red usuario-stat-card usuario-stat-suspendidos">
                        <div class="metric-card__icon">
                            <i class="fa-solid fa-ban"></i>
                        </div>

                        <div class="metric-card__data">
                            <strong class="metric-card__value" id="count-suspendidos">0</strong>
                            <span class="metric-card__label">Suspendidos</span>
                        </div>
                    </div>

                </div>

                <!-- Barra de búsqueda y filtros -->
                <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de usuarios">
                    <div class="maintenance-filter maintenance-filter--busqueda">
                        <label for="filtro-busqueda">Búsqueda</label>
                        <div class="maintenance-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <input type="search" id="filtro-busqueda" placeholder="Buscar por nombre, correo o DNI/DOC..." autocomplete="off" aria-label="Buscar usuarios">
                        </div>
                    </div>

                    <div class="maintenance-filter">
                        <label for="filtro-rol">Rol</label>
                        <select id="filtro-rol" name="filtro-rol" data-cs-select>
                            <option value="">Todos los roles</option>
                        </select>
                    </div>

                    <div class="maintenance-filter">
                        <label for="filtro-estado">Estado</label>
                        <select id="filtro-estado" name="filtro-estado" data-cs-select>
                            <option value="">Todos los estados</option>
                            <option value="1">Activos</option>
                            <option value="0">Inactivos</option>
                            <option value="2">Suspendidos</option>
                        </select>
                    </div>

                    <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosUsuarios">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span>Limpiar</span>
                    </button>

                    <?php if ($canExportUser): ?>
                        <button type="button" class="maintenance-secondary-button" id="btnExportarUsuarios">
                            <i class="fa-solid fa-file-arrow-down" aria-hidden="true"></i>
                            <span>Exportar</span>
                        </button>
                    <?php endif; ?>
                </section>

                <!-- Listado de usuarios -->
                <section class="maintenance-list-card">

                    <header class="maintenance-list-card__header">
                        <div>
                            <h2><i class="fa-solid <?= e($moduleIcon ?? 'fa-users'); ?>" aria-hidden="true"></i> Usuarios registrados</h2>
                            <p id="text-resultados-top">Consultando usuarios...</p>
                        </div>

                        <div class="maintenance-list-controls">
                            <div class="maintenance-pagination" id="paginacionUsuariosSuperior" aria-label="Paginación superior de usuarios"></div>

                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaUsuarios">Mostrar</label>
                                <select id="registrosPorPaginaUsuarios" name="registrosPorPaginaUsuarios" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>
                        </div>
                    </header>

                    <div class="maintenance-table-wrapper">
                        <table class="maintenance-data-table maintenance-data-table--usuarios">
                            <thead>
                                <tr>
                                    <th scope="col">Usuario</th>
                                    <th scope="col">DNI/DOC</th>
                                    <th scope="col">Rol</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col">Último acceso</th>
                                    <?php if ($hasUserActions): ?>
                                        <th scope="col" class="column-actions">Acciones</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody id="tabla-usuarios-body">
                                <tr>
                                    <td colspan="<?php echo $hasUserActions ? 6 : 5; ?>" class="maintenance-table-empty">
                                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                        <span>Cargando usuarios...</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <footer class="maintenance-list-card__footer">
                        <span id="usuarios-pagination-text" class="maintenance-list-summary">Cargando registros...</span>

                        <div class="maintenance-list-controls maintenance-list-controls--bottom">
                            <div class="maintenance-page-size">
                                <label for="registrosPorPaginaUsuariosInferior">Mostrar</label>
                                <select id="registrosPorPaginaUsuariosInferior" name="registrosPorPaginaUsuariosInferior" data-cs-select>
                                    <option value="5">5</option>
                                    <option value="10">10</option>
                                    <option value="15">15</option>
                                </select>
                                <span class="maintenance-page-size__suffix">por página</span>
                            </div>

                            <div class="maintenance-pagination" id="paginacionUsuariosInferior" aria-label="Paginación inferior de usuarios"></div>
                        </div>
                    </footer>
                </section>

                </div>
                <!-- FIN VISTA 1 -->

                <?php if ($canCreateUser): ?>
                <!-- =====================================================
                    VISTA 2: AGREGAR NUEVO USUARIO, A PANTALLA COMPLETA
                    (antes era un modal ancho; con Datos personales +
                    Contacto y cuenta -- 13 campos en total -- seguía
                    necesitando scroll interno incluso apretando
                    espaciados, así que pasa a su propia pantalla, mismo
                    mecanismo de vistas usado en datos_generales.php).
                ===================================================== -->
                <div id="vistaFormularioUsuario" hidden>

                    <div class="maintenance-header">
                        <div class="maintenance-header__content">
                            <h1><i class="fa-solid <?= e($moduleIcon ?? 'fa-users'); ?>" aria-hidden="true"></i> Agregar nuevo usuario</h1>
                            <p>Completa los datos del nuevo usuario del sistema.</p>
                        </div>

                        <div class="maintenance-header__actions">
                            <button type="button" class="maintenance-secondary-button" id="btnVolverListaUsuario">
                                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                                <span>Volver al listado</span>
                            </button>
                        </div>
                    </div>

                    <section class="maintenance-list-card">
                    <div class="maintenance-modal__body">

                        <!-- DATOS PERSONALES -->
                <div class="maintenance-form-section">
                    <h3 class="maintenance-form-section__title">Datos personales</h3>

                    <div class="maintenance-form__grid maintenance-form__grid--3">
                        <div class="maintenance-form__group">
                            <label for="new-tipo-doc">Tipo de documento <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                            <?php renderSelectPrincipal([
                                'estandar' => true,
                                'name' => 'new_tipo_doc',
                                'id' => 'new-tipo-doc',
                                'selectedValue' => '',
                                'options' => [],
                                'placeholder' => 'Tipo de documento',
                                'extraClass' => 'input-validar select-principal cursor-pointer text-gray-700',
                                'textColor' => '#374151',
                            ]); ?>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="new-num-doc">Número de documento <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                            <?php renderInputPrincipal([
                                'tag' => 'input',
                                'name' => 'new_num_doc',
                                'id' => 'new-num-doc',
                                'placeholder' => 'Dígitos',
                                'extraClass' => 'input-validar',
                                'textColor' => '#374151',
                                'attributes' => ['type' => 'text', 'autocomplete' => 'off'],
                            ]); ?>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="new-nombres-completos">Nombre completo <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                            <?php renderInputPrincipal([
                                'tag' => 'input',
                                'name' => 'new_nombres_completos',
                                'id' => 'new-nombres-completos',
                                'placeholder' => 'Juan Perez Gomez',
                                'extraClass' => 'input-validar',
                                'textColor' => '#374151',
                                'attributes' => ['type' => 'text', 'autocomplete' => 'off'],
                            ]); ?>
                        </div>
                    </div>

                    <div class="maintenance-form__grid">
                        <div class="maintenance-form__group">
                            <label for="new-nacionalidad">Nacionalidad <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                            <?php renderSelectPrincipal([
                                'estandar' => true,
                                'name' => 'new_nacionalidad',
                                'id' => 'new-nacionalidad',
                                'selectedValue' => '',
                                'options' => [],
                                'placeholder' => 'Seleccionar',
                                'extraClass' => 'input-validar select-principal cursor-pointer text-gray-700',
                                'textColor' => '#374151',
                            ]); ?>
                        </div>

                        <div class="maintenance-form__group">
                            <label>Género <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                            <div class="maintenance-form__radio-row">
                                <label class="maintenance-form__radio"><input type="radio" name="new-genero" value="M" checked> Masculino</label>
                                <label class="maintenance-form__radio"><input type="radio" name="new-genero" value="F"> Femenino</label>
                                <label class="maintenance-form__radio"><input type="radio" name="new-genero" value="O"> Otro</label>
                            </div>
                        </div>
                    </div>

                    <div class="maintenance-form__group">
                        <label for="new-direccion">Dirección</label>
                        <?php renderInputPrincipal([
                            'tag' => 'input',
                            'name' => 'new_direccion',
                            'id' => 'new-direccion',
                            'placeholder' => 'Dirección de domicilio (Opcional)',
                            'extraClass' => 'input-validar',
                            'textColor' => '#374151',
                            'attributes' => ['type' => 'text', 'autocomplete' => 'off'],
                        ]); ?>
                    </div>

                    <div class="maintenance-form__grid maintenance-form__grid--3">
                        <div class="maintenance-form__group">
                            <label for="new-departamento">Departamento <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                            <?php renderSelectPrincipal([
                                'estandar' => true,
                                'name' => 'new_departamento',
                                'id' => 'new-departamento',
                                'selectedValue' => '',
                                'options' => [],
                                'placeholder' => 'Departamento',
                                'extraClass' => 'input-validar select-principal cursor-pointer text-gray-700',
                                'textColor' => '#374151',
                            ]); ?>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="new-provincia">Provincia <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                            <?php renderSelectPrincipal([
                                'estandar' => true,
                                'name' => 'new_provincia',
                                'id' => 'new-provincia',
                                'selectedValue' => '',
                                'options' => [],
                                'placeholder' => 'Provincia',
                                'extraClass' => 'input-validar select-principal cursor-pointer text-gray-700',
                                'textColor' => '#374151',
                            ]); ?>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="new-distrito">Distrito <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                            <?php renderSelectPrincipal([
                                'estandar' => true,
                                'name' => 'new_distrito',
                                'id' => 'new-distrito',
                                'selectedValue' => '',
                                'options' => [],
                                'placeholder' => 'Distrito',
                                'extraClass' => 'input-validar select-principal cursor-pointer text-gray-700',
                                'textColor' => '#374151',
                            ]); ?>
                        </div>
                    </div>
                </div>

                <!-- CONTACTO Y CUENTA -->
                <div class="maintenance-form-section">
                    <h3 class="maintenance-form-section__title">Contacto</h3>

                    <div class="maintenance-form__grid maintenance-form__grid--3">
                        <div class="maintenance-form__group">
                            <label for="new-telefono">Teléfono fijo</label>
                            <?php renderInputPrincipal([
                                'tag' => 'input',
                                'name' => 'new_telefono',
                                'id' => 'new-telefono',
                                'placeholder' => 'Opcional',
                                'extraClass' => 'input-validar',
                                'textColor' => '#374151',
                                'attributes' => ['type' => 'tel', 'autocomplete' => 'off'],
                            ]); ?>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="new-celular">Celular <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                            <?php renderInputPrincipal([
                                'tag' => 'input',
                                'name' => 'new_celular',
                                'id' => 'new-celular',
                                'placeholder' => 'Número',
                                'extraClass' => 'input-validar',
                                'textColor' => '#374151',
                                'attributes' => ['type' => 'tel', 'autocomplete' => 'off'],
                            ]); ?>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="new-correo">Email <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                            <?php renderInputPrincipal([
                                'tag' => 'input',
                                'name' => 'new_correo',
                                'id' => 'new-correo',
                                'placeholder' => 'correo@ejemplo.com',
                                'extraClass' => 'input-validar',
                                'textColor' => '#374151',
                                'attributes' => ['type' => 'email', 'autocomplete' => 'off'],
                            ]); ?>
                        </div>
                    </div>
                </div>

                <!-- CUENTA DE ACCESO -->
                <div class="maintenance-form-section">
                    <h3 class="maintenance-form-section__title">Cuenta de acceso</h3>

                    <div class="maintenance-form__group maintenance-form__group--roles">
                        <label for="btn-roles">Rol <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                        <button type="button" id="btn-roles" class="maintenance-roles-select">
                            <span id="roles-texto">Seleccionar</span>
                            <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                        </button>
                        <div id="roles-dropdown" class="maintenance-roles-dropdown" hidden></div>
                    </div>

                    <div class="vigencia-cargos" id="vigencia-nuevo" hidden></div>

                    <div class="maintenance-form__grid maintenance-form__grid--3">
                        <div class="maintenance-form__group">
                            <label for="new-username">Nombre de usuario</label>
                            <?php renderInputPrincipal([
                                'tag' => 'input',
                                'name' => 'new_username',
                                'id' => 'new-username',
                                'placeholder' => '',
                                'extraClass' => 'input-principal--readonly',
                                'textColor' => '#6B7280',
                                'attributes' => ['type' => 'text', 'readonly' => 'readonly'],
                            ]); ?>
                        </div>

                        <div class="maintenance-form__group maintenance-form__group--password">
                            <label for="new-contrasena">Contraseña <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                            <?php renderInputPrincipal([
                                'tag' => 'input',
                                'name' => 'new_contrasena',
                                'id' => 'new-contrasena',
                                'placeholder' => 'Contraseña',
                                'extraClass' => 'input-validar',
                                'textColor' => '#374151',
                                'attributes' => ['type' => 'password', 'autocomplete' => 'new-password'],
                            ]); ?>
                            <button type="button" id="btnTogglePassNew" class="maintenance-password-toggle" aria-label="Mostrar contraseña">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                            </button>
                        </div>

                        <div class="maintenance-form__group">
                            <label>Estado</label>
                            <div class="maintenance-form__radio-row">
                                <label class="maintenance-form__radio"><input type="radio" name="new-estado" value="1" checked> Activo</label>
                                <label class="maintenance-form__radio"><input type="radio" name="new-estado" value="0"> Inactivo</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

                    <footer class="maintenance-modal__footer">
                        <button type="button" class="maintenance-secondary-button" id="btnCancelarNuevoUsuario" title="Cancelar">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                            <span>Cancelar</span>
                        </button>
                        <button type="button" class="maintenance-primary-button" id="btnGuardarNuevoUsuario" title="Aceptar">
                            <i class="fa-solid fa-check" id="iconoBtnGuardarNuevoUsuario" aria-hidden="true"></i>
                            <span id="textoBtnGuardarNuevoUsuario">Aceptar</span>
                        </button>
                    </footer>
                    </section>
                </div>
                <!-- FIN VISTA 2 -->
                <?php endif; ?>

            </main>
        </section>
    </div>

    <!-- MODAL: SUSPENDER USUARIO -->
    <div class="maintenance-modal" id="modal-suspender" role="dialog" aria-modal="true" aria-labelledby="tituloModalSuspender" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="suspender"></div>

        <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
            <header class="maintenance-modal__header">
                <div>
                    <h2 id="tituloModalSuspender">Suspender usuario</h2>
                </div>
                <button type="button" id="btnCerrarModalSuspender" class="maintenance-modal__close" aria-label="Cerrar" title="Cerrar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>

            <div class="maintenance-modal__body">
                <p class="maintenance-confirmation-message">
                    Configura la duración de la suspensión para <strong id="suspension-nombre"></strong>. El usuario no podrá acceder al sistema durante este periodo.
                </p>

                <div class="maintenance-form__grid maintenance-suspension-duration">
                    <button type="button" id="btnDuracionDias" data-duracion="dias" class="btn-duracion suspension-duration-btn active">Por días</button>
                    <button type="button" id="btnDuracionSemanas" data-duracion="semanas" class="btn-duracion suspension-duration-btn">Por semanas</button>
                    <button type="button" id="btnDuracionMeses" data-duracion="meses" class="btn-duracion suspension-duration-btn">Por meses</button>
                    <button type="button" id="btnDuracionFecha" data-duracion="fecha" class="btn-duracion suspension-duration-btn">Hasta fecha</button>
                </div>

                <div class="maintenance-form__group">
                    <label id="label-cantidad" for="input-duracion">Cantidad de días <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                    <?php renderInputPrincipal([
                        'tag' => 'input',
                        'name' => 'input_duracion',
                        'id' => 'input-duracion',
                        'placeholder' => 'Ingrese la duración',
                        'extraClass' => 'input-validar',
                        'textColor' => '#374151',
                        'attributes' => [
                            'type' => 'number',
                            'value' => '7',
                            'min' => '1',
                        ],
                    ]); ?>
                </div>

                <div class="maintenance-suspension-summary">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <div>
                        <p>Resumen de suspensión</p>
                        <p id="texto-resumen">El usuario estará suspendido durante 7 días</p>
                    </div>
                </div>

                <div class="maintenance-form-message" id="mensajeSuspender" role="alert" aria-live="assertive" hidden></div>
            </div>

            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarSuspension" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btn-confirmar-suspension">
                    <i class="fa-solid fa-ban" aria-hidden="true"></i>
                    <span>Confirmar suspensión</span>
                </button>
            </footer>
        </div>
    </div>

    <!-- MODAL: EDITAR USUARIO -->
    <div class="maintenance-modal" id="modal-editar-usuario" role="dialog" aria-modal="true" aria-labelledby="tituloModalEditarUsuario" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="editar-usuario"></div>

        <div class="maintenance-modal__dialog maintenance-modal__dialog--wide">
            <header class="maintenance-modal__header">
                <div>
                    <h2 id="tituloModalEditarUsuario">Editar datos de usuario</h2>
                </div>
                <button type="button" id="btnCerrarModalEditarUsuario" class="maintenance-modal__close" aria-label="Cerrar" title="Cerrar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>

            <div class="maintenance-modal__body">
                <input type="hidden" id="edit-usu-id">

                <!-- UBICACIÓN -->
                <div class="maintenance-form-section">
                    <h3 class="maintenance-form-section__title">Ubicación</h3>

                    <div class="maintenance-form__group">
                        <label for="edit-direccion">Dirección</label>
                        <?php renderInputPrincipal([
                            'tag' => 'input',
                            'name' => 'edit_direccion',
                            'id' => 'edit-direccion',
                            'placeholder' => 'Dirección de domicilio (Opcional)',
                            'extraClass' => 'input-validar',
                            'textColor' => '#374151',
                            'attributes' => ['type' => 'text', 'autocomplete' => 'off'],
                        ]); ?>
                    </div>

                    <div class="maintenance-form__grid maintenance-form__grid--3">
                        <div class="maintenance-form__group">
                            <label for="edit-departamento">Departamento <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                            <?php renderSelectPrincipal([
                                'estandar' => true,
                                'name' => 'edit_departamento',
                                'id' => 'edit-departamento',
                                'selectedValue' => '',
                                'options' => [],
                                'placeholder' => 'Departamento',
                                'extraClass' => 'input-validar select-principal cursor-pointer text-gray-700',
                                'textColor' => '#374151',
                            ]); ?>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="edit-provincia">Provincia <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                            <?php renderSelectPrincipal([
                                'estandar' => true,
                                'name' => 'edit_provincia',
                                'id' => 'edit-provincia',
                                'selectedValue' => '',
                                'options' => [['value' => '', 'label' => 'Provincia']],
                                'placeholder' => 'Provincia',
                                'extraClass' => 'input-validar select-principal cursor-pointer text-gray-700',
                                'textColor' => '#374151',
                            ]); ?>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="edit-distrito">Distrito <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                            <?php renderSelectPrincipal([
                                'estandar' => true,
                                'name' => 'edit_distrito',
                                'id' => 'edit-distrito',
                                'selectedValue' => '',
                                'options' => [['value' => '', 'label' => 'Distrito']],
                                'placeholder' => 'Distrito',
                                'extraClass' => 'input-validar select-principal cursor-pointer text-gray-700',
                                'textColor' => '#374151',
                            ]); ?>
                        </div>
                    </div>
                </div>

                <!-- CONTACTO Y PERMISOS -->
                <div class="maintenance-form-section">
                    <h3 class="maintenance-form-section__title">Contacto y permisos</h3>

                    <div class="maintenance-form__grid maintenance-form__grid--3">
                        <div class="maintenance-form__group">
                            <label for="edit-telefono">Teléfono fijo</label>
                            <?php renderInputPrincipal([
                                'tag' => 'input',
                                'name' => 'edit_telefono',
                                'id' => 'edit-telefono',
                                'placeholder' => 'Opcional',
                                'extraClass' => 'input-validar',
                                'textColor' => '#374151',
                                'attributes' => ['type' => 'tel', 'autocomplete' => 'off'],
                            ]); ?>
                        </div>

                        <div class="maintenance-form__group">
                            <label for="edit-celular">Celular <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                            <?php renderInputPrincipal([
                                'tag' => 'input',
                                'name' => 'edit_celular',
                                'id' => 'edit-celular',
                                'placeholder' => 'Celular',
                                'extraClass' => 'input-validar',
                                'textColor' => '#374151',
                                'attributes' => ['type' => 'tel', 'autocomplete' => 'off'],
                            ]); ?>
                        </div>

                        <div class="maintenance-form__group maintenance-form__group--roles">
                            <label for="edit-btn-roles">Roles asignados <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                            <button type="button" id="edit-btn-roles" class="maintenance-roles-select">
                                <span id="edit-roles-texto">Seleccionar</span>
                                <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                            </button>
                            <div id="edit-roles-dropdown" class="maintenance-roles-dropdown" hidden></div>
                        </div>
                    </div>

                    <div class="vigencia-cargos" id="vigencia-edit" hidden></div>

                    <div class="maintenance-form__group">
                        <label for="edit-correo">Email <span class="maintenance-form__required" aria-hidden="true">*</span></label>
                        <?php renderInputPrincipal([
                            'tag' => 'input',
                            'name' => 'edit_correo',
                            'id' => 'edit-correo',
                            'placeholder' => 'correo@ejemplo.com',
                            'extraClass' => 'input-validar',
                            'textColor' => '#374151',
                            'attributes' => ['type' => 'email', 'autocomplete' => 'off'],
                        ]); ?>
                    </div>

                    <!-- Botón para revelar el campo de contraseña -->
                    <div id="edit-btn-cambiar-contrasena-container" class="maintenance-form__group">
                        <button type="button" id="btnMostrarCambiarContrasenaEdit" class="maintenance-secondary-button">
                            <i class="fa-solid fa-key" aria-hidden="true"></i>
                            <span>Cambiar contraseña</span>
                        </button>
                    </div>

                    <!-- Contenedor del input de contraseña, inicia oculto -->
                    <div class="maintenance-form__group maintenance-form__group--password" id="edit-contrasena-container" hidden>
                        <label for="edit-contrasena">Contraseña (dejar en blanco para mantener la actual)</label>
                        <?php renderInputPrincipal([
                            'tag' => 'input',
                            'name' => 'edit_contrasena',
                            'id' => 'edit-contrasena',
                            'placeholder' => 'Nueva contraseña (opcional)',
                            'extraClass' => 'input-validar',
                            'textColor' => '#374151',
                            'attributes' => ['type' => 'password', 'autocomplete' => 'new-password'],
                        ]); ?>
                        <button type="button" id="btnTogglePassEdit" class="maintenance-password-toggle" aria-label="Mostrar contraseña">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <footer class="maintenance-modal__footer">
                <button type="button" class="maintenance-secondary-button" id="btnCancelarEditarUsuario" title="Cancelar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span>Cancelar</span>
                </button>
                <button type="button" class="maintenance-primary-button" id="btnGuardarEditarUsuario" title="Aceptar">
                    <i class="fa-solid fa-check" id="iconoBtnGuardarEditarUsuario" aria-hidden="true"></i>
                    <span id="textoBtnGuardarEditarUsuario">Aceptar</span>
                </button>
            </footer>
        </div>
    </div>

    <!-- MODAL: VER DETALLES DE USUARIO -->
    <div class="maintenance-modal" id="modal-ver-usuario" role="dialog" aria-modal="true" aria-labelledby="tituloModalVerUsuario" hidden>
        <div class="maintenance-modal__backdrop" data-close-modal="ver-usuario"></div>

        <div class="maintenance-modal__dialog maintenance-modal__dialog--wide">
            <header class="maintenance-modal__header">
                <div>
                    <h2 id="tituloModalVerUsuario">Detalles del usuario</h2>
                </div>
                <button type="button" id="btnCerrarModalVerUsuario" class="maintenance-modal__close" aria-label="Cerrar" title="Cerrar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </header>

            <div class="maintenance-modal__body">
                <div class="maintenance-user-summary">
                    <div id="ver-usuario-avatar" class="maintenance-user-summary__avatar">--</div>
                    <div class="maintenance-user-summary__info">
                        <h3 id="ver-usuario-nombre">--</h3>
                        <p id="ver-usuario-correo">--</p>
                        <div id="ver-usuario-chips" class="maintenance-user-summary__chips"></div>
                    </div>
                </div>

                <div class="maintenance-detail-grid">
                    <div>
                        <dt>Tipo y número doc.</dt>
                        <dd id="ver-usuario-doc">--</dd>
                    </div>
                    <div>
                        <dt>Género</dt>
                        <dd id="ver-usuario-genero">--</dd>
                    </div>
                    <div>
                        <dt>Nacionalidad</dt>
                        <dd id="ver-usuario-nacionalidad">--</dd>
                    </div>
                    <div>
                        <dt>Nombre de usuario</dt>
                        <dd id="ver-usuario-username">--</dd>
                    </div>
                    <div>
                        <dt>Cargos / roles</dt>
                        <dd id="ver-usuario-roles-list">--</dd>
                    </div>
                    <div>
                        <dt>Último acceso</dt>
                        <dd id="ver-usuario-ultimo-acceso">--</dd>
                    </div>
                    <div>
                        <dt>Celular</dt>
                        <dd id="ver-usuario-celular">--</dd>
                    </div>
                    <div>
                        <dt>Teléfono fijo</dt>
                        <dd id="ver-usuario-telefono">--</dd>
                    </div>
                    <div>
                        <dt>Dirección</dt>
                        <dd id="ver-usuario-direccion">--</dd>
                    </div>
                    <div>
                        <dt>Ubicación (ubigeo)</dt>
                        <dd id="ver-usuario-ubigeo">--</dd>
                    </div>
                </div>
            </div>

            <footer class="maintenance-modal__footer">
                <button type="button" id="btnCerrarFooterVerUsuario" class="maintenance-secondary-button">Cerrar</button>
            </footer>
        </div>
    </div>

    <script>
        window.basePath = <?php echo json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;

        // Guardamos el ID del usuario actual en sesión.
        // (window.X, no const: este bloque vive DESPUÉS de #adminLayout a
        // propósito -- ver el comentario en View::recortarFragmento() --
        // así que se re-ejecuta en cada navegación AJAX; un "const" aquí
        // rompería con "already declared" en la segunda visita.)
        window.currentUserId = <?php echo $_SESSION['user']['id'] ?? 'null'; ?>;

        // Variables de permisos para el JavaScript
        window.userPermissions = {
            canCreate: <?php echo $canCreateUser ? 'true' : 'false'; ?>,
            canEdit: <?php echo $canEditUser ? 'true' : 'false'; ?>,
            canExport: <?php echo $canExportUser ? 'true' : 'false'; ?>,
            canDisable: <?php echo $canDisableUser ? 'true' : 'false'; ?>,
            canSuspend: <?php echo $canSuspendUser ? 'true' : 'false'; ?>,
            canDelete: <?php echo $canDeleteUser ? 'true' : 'false'; ?>,
            canAnyAction: <?php echo $hasUserActions ? 'true' : 'false'; ?>
        };
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
    <script src="<?= asset('/assets/js/shared/documento-identidad.js') ?>"></script>
    <script src="<?= asset('/assets/js/administracion/sistema_seguridad/usuario_vigencia.js') ?>"></script>
    <script src="<?= asset('/assets/js/administracion/sistema_seguridad/usuarios.js') ?>"></script>
</body>

</html>
