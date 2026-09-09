<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';
require_once __DIR__ . '/../../includes/public/components/render-components.php';
requireLogin('/login_admin.php');
requirePermission('pagina_inicio', 'view');
$canEditHome = hasPermission('pagina_inicio', 'edit');
$canDeleteHome = hasPermission('pagina_inicio', 'delete');

require_once __DIR__ . '/../../core/db.php';
$pdo = DB::connect();

// Asegurar $basePath disponible como variable además de constante BASE_PATH
if (!isset($basePath))
    $basePath = defined('BASE_PATH') ? BASE_PATH : '';

$pageTitle = 'Configuración de inicio';
$currentSection = 'estructura';
$currentSubsection = 'pagina_inicio';

// 1. Obtener configuración de secciones desde la BD
try {
    $stmt = $pdo->query("SELECT * FROM portal_home_config");
    $dbConfig = $stmt->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $dbConfig = [];
}

// Mapeo de IDs de la BD a los de la UI y sus iconos
$sectionDefinitions = [
    'banner' => [
        'id' => 'banner',
        'db_key' => 'banner',
        'name' => 'Carrusel noticias',
        'icon' => 'fa-solid fa-image',
    ],
    'popup' => [
        'id'      => 'popup',
        'name'    => 'Publicidad Pop-up',
        'type'    => 'popup',
        'enabled' => true,
        'icon'    => 'fa-solid fa-rectangle-ad',
    ],
    'accesos_rapidos' => [
        'id' => 'quickAccess',
        'db_key' => 'accesos_rapidos',
        'name' => 'Accesos rápidos',
        'icon' => 'fa-solid fa-layer-group',
    ],
    'reconocimientos' => [
        'id' => 'recognition',
        'db_key' => 'reconocimientos',
        'name' => 'Reconocimientos',
        'icon' => 'fa-solid fa-award',
    ],
    'convenios' => [
        'id' => 'convenios',
        'db_key' => 'convenios',
        'name' => 'Convenios',
        'icon' => 'fa-solid fa-award',
    ],
];

$sections = [];
foreach ($sectionDefinitions as $dbKey => $def) {
    $config = $dbConfig[$dbKey] ?? null;
    $sections[] = [
        'id' => $def['id'],
        'name' => $def['name'],
        'type' => $def['id'],
        'enabled' => $config ? (bool) $config['hc_activo'] : true,
        'icon' => $def['icon'],
        'modo' => $config['hc_modo'] ?? 'automatico',
        'cantidad' => $config['hc_cantidad'] ?? 3,
        'orden_rot' => $config['hc_orden_rot'] ?? 'aleatorio'
    ];
}

// 2. Obtener ítems disponibles desde la BD
$availableBanners = $pdo->query("SELECT ban_id as id, ban_nombre as name FROM portal_banner WHERE ban_tipo = 'carrusel' AND ban_estado = 1 ORDER BY ban_orden ASC")->fetchAll();
$availablePopups = $pdo->query("SELECT ban_id as id, ban_nombre as name FROM portal_banner WHERE ban_tipo = 'popup' AND ban_estado = 1 ORDER BY ban_nombre ASC")->fetchAll();
$availableQuickAccess = $pdo->query("SELECT ar_id as id, ar_nombre as name FROM portal_acceso_rapido WHERE ar_estado = 1 ORDER BY ar_orden ASC")->fetchAll();

// Reconocimientos: publicaciones donde pub_tc_id = 6
$availableRecognitions = $pdo->query("SELECT pub_id as id, pub_titulo as name FROM publicacion WHERE pub_tc_id = 6 AND pub_estado = 'publicado' ORDER BY pub_fecha_pub DESC")->fetchAll();

// Convenios: publicaciones donde pub_tc_id = 5
$availableConvenios = $pdo->query("SELECT pub_id as id, pub_titulo as name FROM publicacion WHERE pub_tc_id = 5 AND pub_estado = 'publicado' ORDER BY pub_fecha_pub DESC")->fetchAll();

// 3. Obtener ítems seleccionados actualmente
$stmt = $pdo->query("SELECT s.*, c.hc_seccion FROM portal_home_seleccion s JOIN portal_home_config c ON s.hs_hc_id = c.hc_id ORDER BY s.hs_orden ASC");
$selections = $stmt->fetchAll();

$selectedBanners = [];
$selectedAccess = ['access1' => '', 'access2' => '', 'access3' => '', 'access4' => ''];
$selectedRecognitions = [];
$selectedConvenios = [];
$selectedPopups = [];

$accessIdx = 1;
foreach ($selections as $sel) {
    switch ($sel['hc_seccion']) {
        case 'banner':
            $selectedBanners[] = (string) $sel['hs_entidad_id'];
            break;
        case 'popup':
            $selectedPopups[] = (string) $sel['hs_entidad_id'];
            break;
        case 'accesos_rapidos':
            if ($accessIdx <= 4) {
                $selectedAccess['access' . $accessIdx] = (string) $sel['hs_entidad_id'];
                $accessIdx++;
            }
            break;
        case 'reconocimientos':
            $selectedRecognitions[] = (string) $sel['hs_entidad_id'];
            break;
        case 'convenios':
            $selectedConvenios[] = (string) $sel['hs_entidad_id'];
            break;
    }
}

?>
<!DOCTYPE html>
<html lang="es">
<?php require_once __DIR__ . '/../partials/admin_head.php'; ?>

<body>
    <?php require_once __DIR__ . '/../partials/admin_topbar.php'; ?>

    <div class="admin-layout" id="adminLayout">
        <?php require_once __DIR__ . '/../partials/admin_sidebar.php'; ?>

        <section class="admin-content">

            <main class="admin-page">
                <!-- Breadcrumb -->
                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo BASE_PATH; ?>/portal-admin/dashboard.php">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <span>Estructura</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <span class="admin-breadcrumb__current">Página de inicio</span>
                </nav>

                <div class="pi-page-header">
                    <div class="pi-page-header__left">
                        <h1 class="pi-page-header__title"><i class="fa-solid <?php echo htmlspecialchars($moduleIcon); ?>"></i> Configuración de inicio</h1>
                        <p class="pi-page-header__subtitle">Personaliza las secciones y el contenido que se muestra en
                            la página de inicio del portal.</p>
                    </div>
                        <?php if ($canEditHome): ?>
                            <?php renderBotonPrincipal([
                                'id' => 'btnGuardarHome',
                                'tag' => 'button',
                                'type' => 'button',
                                'onclick' => 'saveHomeConfig()',
                                'icon' => $basePath . '/assets/img/save_app.svg',
                                'slot' => 'Guardar',
                                'bgColor' => '#C90000',
                                'textColor' => '#FFFFFF',
                                'borderColor' => '#C90000',
                                'hoverBgColor' => '#FFFFFF',
                                'hoverTextColor' => '#C90000',
                                'iconColor' => '#FFFFFF',
                                'iconHoverColor' => '#C90000',
                                'extraClass' => 'h-11 min-h-11 px-4 py-0 rounded-lg text-sm font-semibold shrink-0',
                            ]); ?>
                        <?php endif; ?>
                </div>

                <div class="pi-two-column">
                    <div class="pi-column-left">
                        <article class="pi-config-section">
                            <div class="pi-config-section__header">
                                <h2>Secciones del home</h2>
                                <p>Organiza y configura las secciones de la página de inicio</p>
                            </div>

                            <div class="pi-home-sections">
                                <?php foreach ($sections as $section): ?>
                                    <div class="pi-home-section<?php echo $section['enabled'] ? '' : ' is-disabled'; ?>"
                                        data-id="<?php echo htmlspecialchars($section['id']); ?>">
                                        <div class="pi-home-section__icon">
                                            <i class="<?php echo htmlspecialchars($section['icon']); ?>"></i>
                                        </div>
                                        <div class="pi-home-section__content">
                                            <p class="pi-home-section__name">
                                                <?php echo htmlspecialchars($section['name']); ?>
                                            </p>
                                            <p class="pi-home-section__meta">
                                                <?php echo $section['enabled'] ? 'Visible en el portal' : 'Oculto'; ?>
                                            </p>
                                        </div>
                                        <div class="pi-home-section__actions">
                                            <?php if ($canEditHome): ?>
                                                <button class="pi-icon-btn" type="button"
                                                    onclick="selectSection('<?php echo htmlspecialchars($section['id']); ?>')"><i
                                                        class="fa-solid fa-gear"></i></button>
                                                <button class="pi-icon-btn" type="button"
                                                    onclick="toggleSection('<?php echo htmlspecialchars($section['id']); ?>')"><i
                                                        class="fa-solid <?php echo $section['enabled'] ? 'fa-eye' : 'fa-eye-slash'; ?>"></i></button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </article>
                    </div>

                    <?php if ($canEditHome): ?>
                        <div class="pi-column-right">
                            <article class="pi-config-section pi-config-section--sticky">
                                <div class="pi-config-section__header">
                                    <h2 id="sectionConfigTitle">Configuración</h2>
                                    <p id="sectionConfigDescription">Selecciona una sección para configurarla</p>
                                </div>

                                <div id="sectionConfigEmpty" class="pi-empty-state">
                                    <i class="fa-solid fa-gear"></i>
                                    <p>Haz clic en el icono de configuración de una sección para ver sus opciones</p>
                                </div>

                                <div id="sectionConfigPanel" class="pi-section-config-panel pi-hidden">
                                    <div id="bannerConfig" class="pi-section-config pi-hidden">
                                        <div class="pi-form-group">
                                            <label>Seleccionar banners</label>
                                            <div class="pi-search-container" id="bannerSearchContainer">
                                                <div class="pi-search-wrapper">
                                                    <input type="text" class="pi-search-input" id="bannerFilter"
                                                        placeholder="Buscar banner..." oninput="filterBanners(this.value)">
                                                    <i class="fa-solid fa-magnifying-glass pi-search-icon-inside"></i>
                                                    <button class="pi-search-clear" onclick="clearSearch('bannerFilter')">
                                                        <i class="fa-solid fa-xmark"></i>
                                                    </button>
                                                </div>
                                                <button class="pi-search-btn-primary">
                                                    <i class="fa-solid fa-magnifying-glass"></i>
                                                </button>
                                            </div>
                                            <div class="pi-selection-list pi-selection-list--scroll" id="bannerList">
                                                <?php foreach ($availableBanners as $banner): ?>
                                                    <label class="pi-selection-item banner-item"
                                                        data-name="<?php echo htmlspecialchars(mb_strtolower($banner['name'], 'UTF-8')); ?>">
                                                        <input type="checkbox"
                                                            value="<?php echo htmlspecialchars($banner['id']); ?>" <?php echo in_array($banner['id'], $selectedBanners) ? 'checked' : ''; ?>
                                                            onclick="toggleBannerSelection('<?php echo htmlspecialchars($banner['id']); ?>')">
                                                        <span><?php echo htmlspecialchars($banner['name']); ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>

                                        <div class="pi-form-group">
                                            <label>Orden de rotación <span class="pi-required">*</span></label>
                                            <div class="pi-radio-group">
                                                <?php
                                                $rotOrder = $dbConfig['banner']['hc_orden_rot'] ?? 'aleatorio';
                                                ?>
                                                <label><input type="radio" name="rotationOrder" value="aleatorio" <?php echo $rotOrder == 'aleatorio' ? 'checked' : ''; ?>
                                                        onchange="setRotationOrder(this.value)"> Aleatorio</label>
                                                <label><input type="radio" name="rotationOrder" value="fijo" <?php echo $rotOrder == 'fijo' ? 'checked' : ''; ?>
                                                        onchange="setRotationOrder(this.value)"> Fijo</label>
                                                <label><input type="radio" name="rotationOrder" value="secuencial" <?php echo $rotOrder == 'secuencial' ? 'checked' : ''; ?>
                                                        onchange="setRotationOrder(this.value)"> Secuencial</label>
                                            </div>
                                        </div>

                                        <div class="pi-section-actions">
                                            <?php renderBotonTerciario([
                                                'id' => 'btnLimpiarBanner',
                                                'tag' => 'button',
                                                'type' => 'button',
                                                'onclick' => 'clearBannerSelection()',
                                                'slot' => 'Limpiar',
                                                'bgColor' => '#8E8E93',
                                                'textColor' => '#FFFFFF',
                                                'borderColor' => '#8E8E93',
                                                'hoverBgColor' => '#FFFFFF',
                                                'hoverTextColor' => '#8E8E93',
                                                'iconColor' => '#FFFFFF',
                                                'iconHoverColor' => '#8E8E93',
                                                'extraClass' => 'rounded-lg text-sm font-semibold ',
                                            ]); ?>
                                        </div>
                                    </div>

                                    <div id="popupConfig" class="pi-section-config pi-hidden">
                                        <div class="pi-form-group">
                                            <label>Seleccionar publicidad</label>
                                            <div class="pi-search-container" id="popupSearchContainer">
                                                <div class="pi-search-wrapper">
                                                    <input type="text" class="pi-search-input" id="popupFilter"
                                                        placeholder="Buscar publicidad..." oninput="filterPopups(this.value)">
                                                    <i class="fa-solid fa-magnifying-glass pi-search-icon-inside"></i>
                                                    <button class="pi-search-clear" onclick="clearSearch('popupFilter')">
                                                        <i class="fa-solid fa-xmark"></i>
                                                    </button>
                                                </div>
                                                <button class="pi-search-btn-primary">
                                                    <i class="fa-solid fa-magnifying-glass"></i>
                                                </button>
                                            </div>
                                            <div class="pi-selection-list pi-selection-list--scroll" id="popupList">
                                                <?php foreach ($availablePopups as $popup): ?>
                                                    <label class="pi-selection-item popup-item"
                                                        data-name="<?php echo htmlspecialchars(mb_strtolower($popup['name'], 'UTF-8')); ?>">
                                                        <input type="checkbox"
                                                            value="<?php echo htmlspecialchars($popup['id']); ?>" <?php echo in_array($popup['id'], $selectedPopups) ? 'checked' : ''; ?>
                                                            onclick="togglePopupSelection('<?php echo htmlspecialchars($popup['id']); ?>')">
                                                        <span><?php echo htmlspecialchars($popup['name']); ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>

                                        <div class="pi-section-actions">
                                            <?php renderBotonTerciario([
                                                'id' => 'btnNuevoPopup',
                                                'tag' => 'button',
                                                'type' => 'button',
                                                'onclick' => 'clearPopupSelection()',
                                                'slot' => 'Limpiar',
                                                'bgColor' => '#8E8E93',
                                                'textColor' => '#FFFFFF',
                                                'borderColor' => '#8E8E93',
                                                'hoverBgColor' => '#FFFFFF',
                                                'hoverTextColor' => '#8E8E93',
                                                'iconColor' => '#FFFFFF',
                                                'iconHoverColor' => '#8E8E93',
                                                'extraClass' => 'rounded-lg text-sm font-semibold ',
                                            ]); ?>
                                        </div>
                                    </div>

                                    <div id="quickAccessConfig" class="pi-section-config pi-hidden">
                                        <div class="pi-form-group"><label>Acceso 1</label><select class="pi-select"
                                                id="access1" onchange="handleAccessChange('access1', this.value)">
                                                <option value="">Seleccionar acceso</option>
                                                <?php foreach ($availableQuickAccess as $access): ?>
                                                    <option value="<?php echo htmlspecialchars($access['id']); ?>" <?php echo $selectedAccess['access1'] == $access['id'] ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($access['name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select></div>
                                        <div class="pi-form-group"><label>Acceso 2</label><select class="pi-select"
                                                id="access2" onchange="handleAccessChange('access2', this.value)">
                                                <option value="">Seleccionar acceso</option>
                                                <?php foreach ($availableQuickAccess as $access): ?>
                                                    <option value="<?php echo htmlspecialchars($access['id']); ?>" <?php echo $selectedAccess['access2'] == $access['id'] ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($access['name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select></div>
                                        <div class="pi-form-group"><label>Acceso 3</label><select class="pi-select"
                                                id="access3" onchange="handleAccessChange('access3', this.value)">
                                                <option value="">Seleccionar acceso</option>
                                                <?php foreach ($availableQuickAccess as $access): ?>
                                                    <option value="<?php echo htmlspecialchars($access['id']); ?>" <?php echo $selectedAccess['access3'] == $access['id'] ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($access['name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select></div>
                                        <div class="pi-form-group"><label>Acceso 4</label><select class="pi-select"
                                                id="access4" onchange="handleAccessChange('access4', this.value)">
                                                <option value="">Seleccionar acceso</option>
                                                <?php foreach ($availableQuickAccess as $access): ?>
                                                    <option value="<?php echo htmlspecialchars($access['id']); ?>" <?php echo $selectedAccess['access4'] == $access['id'] ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($access['name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select></div>
                                        <div class="pi-section-actions">
                                            <?php renderBotonTerciario([
                                                'id' => 'btnNuevoAccess',
                                                'tag' => 'button',
                                                'type' => 'button',
                                                'onclick' => 'clearAccessSelection()',
                                                'slot' => 'Limpiar',
                                                'bgColor' => '#8E8E93',
                                                'textColor' => '#FFFFFF',
                                                'borderColor' => '#8E8E93',
                                                'hoverBgColor' => '#FFFFFF',
                                                'hoverTextColor' => '#8E8E93',
                                                'iconColor' => '#FFFFFF',
                                                'iconHoverColor' => '#8E8E93',
                                                'extraClass' => 'rounded-lg text-sm font-semibold ',
                                            ]); ?>
                                        </div>
                                    </div>

                                    <div id="recognitionConfig" class="pi-section-config pi-hidden">
                                        <div class="pi-form-group">
                                            <label>Fuente de reconocimientos <span class="pi-required">*</span></label>
                                            <div class="pi-radio-group">
                                                <?php
                                                $recModo = $dbConfig['reconocimientos']['hc_modo'] ?? 'automatico';
                                                $recCant = $dbConfig['reconocimientos']['hc_cantidad'] ?? 3;
                                                ?>
                                                <label><input type="radio" name="recognitionSource" value="automatico" <?php echo $recModo == 'automatico' ? 'checked' : ''; ?>
                                                        onchange="setRecognitionSource(this.value)"> Automático</label>
                                                <label><input type="radio" name="recognitionSource" value="manual" <?php echo $recModo == 'manual' ? 'checked' : ''; ?>
                                                        onchange="setRecognitionSource(this.value)"> Selección
                                                    manual</label>
                                            </div>
                                        </div>

                                        <div id="recognitionAutoPanel"
                                            class="pi-form-group<?php echo $recModo == 'automatico' ? '' : ' pi-hidden'; ?>">
                                            <label>Cantidad de publicaciones a mostrar</label>
                                            <div class="pi-stepper"><button type="button"
                                                    onclick="changeRecognitionCount(-1)">−</button><span
                                                    id="recognitionCountValue"><?php echo $recCant; ?></span><button
                                                    type="button" onclick="changeRecognitionCount(1)">+</button></div>
                                            <p class="pi-help-text">Se mostrarán los reconocimientos más recientes</p>
                                        </div>

                                        <div id="recognitionManualPanel"
                                            class="<?php echo $recModo == 'manual' ? '' : 'pi-hidden'; ?>">
                                            <div class="pi-form-group">
                                                <label>Seleccionar reconocimientos</label>
                                                <div class="pi-search-container" id="recognitionSearchContainer">
                                                    <div class="pi-search-wrapper">
                                                        <input type="text" class="pi-search-input" id="recognitionFilter"
                                                            placeholder="Buscar reconocimiento..."
                                                            oninput="filterRecognitions(this.value)">
                                                        <i class="fa-solid fa-magnifying-glass pi-search-icon-inside"></i>
                                                        <button class="pi-search-clear"
                                                            onclick="clearSearch('recognitionFilter')">
                                                            <i class="fa-solid fa-xmark"></i>
                                                        </button>
                                                    </div>
                                                    <button class="pi-search-btn-primary">
                                                        <i class="fa-solid fa-magnifying-glass"></i>
                                                    </button>
                                                </div>
                                                <div class="pi-selection-list pi-selection-list--scroll"
                                                    id="recognitionList">
                                                    <?php foreach ($availableRecognitions as $recognition): ?>
                                                        <label class="pi-selection-item recognition-item"
                                                            data-name="<?php echo htmlspecialchars(mb_strtolower($recognition['name'], 'UTF-8')); ?>">
                                                            <input type="checkbox"
                                                                value="<?php echo htmlspecialchars($recognition['id']); ?>"
                                                                <?php echo in_array($recognition['id'], $selectedRecognitions) ? 'checked' : ''; ?>
                                                                onclick="toggleRecognitionSelection('<?php echo htmlspecialchars($recognition['id']); ?>')">
                                                            <span><?php echo htmlspecialchars($recognition['name']); ?></span>
                                                        </label>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="pi-section-actions">
                                            <?php renderBotonTerciario([
                                                'id' => 'btnNuevoRecognition',
                                                'tag' => 'button',
                                                'type' => 'button',
                                                'onclick' => 'clearRecognitionSelection()',
                                                'slot' => 'Limpiar',
                                                'bgColor' => '#8E8E93',
                                                'textColor' => '#FFFFFF',
                                                'borderColor' => '#8E8E93',
                                                'hoverBgColor' => '#FFFFFF',
                                                'hoverTextColor' => '#8E8E93',
                                                'iconColor' => '#FFFFFF',
                                                'iconHoverColor' => '#8E8E93',
                                                'extraClass' => 'rounded-lg text-sm font-semibold ',
                                            ]); ?>
                                        </div>
                                    </div>

                                    <div id="conveniosConfig" class="pi-section-config pi-hidden">
                                        <div class="pi-form-group">
                                            <label>Fuente de convenios <span class="pi-required">*</span></label>
                                            <div class="pi-radio-group">
                                                <?php
                                                $convModo = $dbConfig['convenios']['hc_modo'] ?? 'automatico';
                                                $convCant = $dbConfig['convenios']['hc_cantidad'] ?? 3;
                                                ?>
                                                <label><input type="radio" name="convenioSource" value="automatico" <?php echo $convModo == 'automatico' ? 'checked' : ''; ?>
                                                        onchange="setConvenioSource(this.value)"> Automático</label>
                                                <label><input type="radio" name="convenioSource" value="manual" <?php echo $convModo == 'manual' ? 'checked' : ''; ?>
                                                        onchange="setConvenioSource(this.value)"> Selección manual</label>
                                            </div>
                                        </div>

                                        <div id="convenioAutoPanel"
                                            class="pi-form-group<?php echo $convModo == 'automatico' ? '' : ' pi-hidden'; ?>">
                                            <label>Cantidad de convenios a mostrar</label>
                                            <div class="pi-stepper"><button type="button"
                                                    onclick="changeConvenioCount(-1)">−</button><span
                                                    id="convenioCountValue"><?php echo $convCant; ?></span><button
                                                    type="button" onclick="changeConvenioCount(1)">+</button></div>
                                            <p class="pi-help-text">Se mostrarán los convenios más recientes</p>
                                        </div>

                                        <div id="convenioManualPanel"
                                            class="<?php echo $convModo == 'manual' ? '' : 'pi-hidden'; ?>">
                                            <div class="pi-form-group">
                                                <label>Seleccionar convenios</label>
                                                <div class="pi-search-container" id="convenioSearchContainer">
                                                    <div class="pi-search-wrapper">
                                                        <input type="text" class="pi-search-input" id="convenioFilter"
                                                            placeholder="Buscar convenio..."
                                                            oninput="filterConvenios(this.value)">
                                                        <i class="fa-solid fa-magnifying-glass pi-search-icon-inside"></i>
                                                        <button class="pi-search-clear"
                                                            onclick="clearSearch('convenioFilter')">
                                                            <i class="fa-solid fa-xmark"></i>
                                                        </button>
                                                    </div>
                                                    <button class="pi-search-btn-primary">
                                                        <i class="fa-solid fa-magnifying-glass"></i>
                                                    </button>
                                                </div>
                                                <div class="pi-selection-list pi-selection-list--scroll" id="convenioList">
                                                    <?php foreach ($availableConvenios as $convenio): ?>
                                                        <label class="pi-selection-item convenio-item"
                                                            data-name="<?php echo htmlspecialchars(mb_strtolower($convenio['name'], 'UTF-8')); ?>">
                                                            <input type="checkbox"
                                                                value="<?php echo htmlspecialchars($convenio['id']); ?>" <?php echo in_array($convenio['id'], $selectedConvenios) ? 'checked' : ''; ?>
                                                                onclick="toggleConvenioSelection('<?php echo htmlspecialchars($convenio['id']); ?>')">
                                                            <span><?php echo htmlspecialchars($convenio['name']); ?></span>
                                                        </label>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="pi-section-actions">
                                            <?php renderBotonTerciario([
                                                'id' => 'btnNuevoConvenio',
                                                'tag' => 'button',
                                                'type' => 'button',
                                                'onclick' => 'clearConvenioSelection()',
                                                'slot' => 'Limpiar',
                                                'bgColor' => '#8E8E93',
                                                'textColor' => '#FFFFFF',
                                                'borderColor' => '#8E8E93',
                                                'hoverBgColor' => '#FFFFFF',
                                                'hoverTextColor' => '#8E8E93',
                                                'iconColor' => '#FFFFFF',
                                                'iconHoverColor' => '#8E8E93',
                                                'extraClass' => 'rounded-lg text-sm font-semibold ',
                                            ]); ?>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endif; ?>
                </div>
            </main>
        </section>
    </div>

    <script>
        const sections = <?php echo json_encode($sections, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        let currentSections = sections.map((section) => ({
            ...section
        }));
        let selectedSectionId = null;
        let selectedBanners = <?php echo json_encode($selectedBanners); ?>;
        let selectedPopups = <?php echo json_encode($selectedPopups); ?>;
        let rotationOrder = '<?php echo $rotOrder; ?>';
        let selectedAccess = <?php echo json_encode($selectedAccess); ?>;
        let recognitionSource = '<?php echo $recModo; ?>';
        let recognitionCount = <?php echo $recCant; ?>;
        let selectedRecognitions = <?php echo json_encode($selectedRecognitions); ?>;
        let convenioSource = '<?php echo $convModo; ?>';
        let convenioCount = <?php echo $convCant; ?>;
        let selectedConvenios = <?php echo json_encode($selectedConvenios); ?>;

        async function saveHomeConfig() {
            const btn = document.getElementById('btnGuardarHome');
            const originalContent = btn.innerHTML;

            try {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Guardando...';

                const response = await fetch('guardar_home_config.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        currentSections,
                        selectedBanners,
                        selectedPopups,
                        rotationOrder,
                        selectedAccess,
                        recognitionSource,
                        recognitionCount,
                        selectedRecognitions,
                        convenioSource,
                        convenioCount,
                        selectedConvenios
                    })
                });

                const result = await response.json();

                if (result.success) {
                    alert('Configuración guardada correctamente.');
                } else {
                    throw new Error(result.message || 'Error al guardar la configuración');
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Hubo un error al guardar: ' + error.message);
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalContent;
            }
        }

        function selectSection(sectionId) {
            selectedSectionId = sectionId;
            const section = currentSections.find((item) => item.id === sectionId);
            if (!section) return;
            document.getElementById('sectionConfigEmpty').classList.add('pi-hidden');
            document.getElementById('sectionConfigPanel').classList.remove('pi-hidden');
            document.getElementById('sectionConfigTitle').textContent = `Configurar: ${section.name}`;
            document.getElementById('sectionConfigDescription').textContent = 'Ajusta los parámetros de esta sección';
            document.querySelectorAll('.pi-section-config').forEach((panel) => panel.classList.add('pi-hidden'));
            const activePanel = document.getElementById(`${sectionId}Config`);
            if (activePanel) activePanel.classList.remove('pi-hidden');
        }

        function updateActiveCount() {
            const activeCount = currentSections.filter((section) => section.enabled).length;
            const infoBox = document.querySelector('.pi-info-box');
            const paragraphs = infoBox ? infoBox.querySelectorAll('p') : [];
            if (paragraphs.length >= 2) paragraphs[1].innerHTML = `<strong>Ítems activos:</strong> ${activeCount}`;
        }

        function toggleSection(sectionId) {
            currentSections = currentSections.map((section) => {
                if (section.id !== sectionId) return section;
                const enabled = !section.enabled;
                const card = document.querySelector(`.pi-home-section[data-id="${sectionId}"]`);
                if (card) {
                    card.classList.toggle('is-disabled', !enabled);
                    const meta = card.querySelector('.pi-home-section__meta');
                    if (meta) meta.textContent = enabled ? 'Visible en el portal' : 'Oculto';
                    const icon = card.querySelector('.pi-home-section__actions .pi-icon-btn:nth-child(2) i');
                    if (icon) icon.className = enabled ? 'fa-solid fa-eye' : 'fa-solid fa-eye-slash';
                }
                return {
                    ...section,
                    enabled
                };
            });
            updateActiveCount();
        }

        function toggleBannerSelection(bannerId) {
            bannerId = String(bannerId);
            selectedBanners = selectedBanners.includes(bannerId) ? selectedBanners.filter((id) => id !== bannerId) : [...selectedBanners, bannerId];
        }

        function togglePopupSelection(popupId) {
            popupId = String(popupId);
            selectedPopups = selectedPopups.includes(popupId) ? selectedPopups.filter((id) => id !== popupId) : [...selectedPopups, popupId];
        }

        function setRotationOrder(value) {
            rotationOrder = value;
        }

        function clearBannerSelection() {
            selectedBanners = [];
            rotationOrder = 'aleatorio';
            document.querySelectorAll('input[name="rotationOrder"]').forEach((radio) => {
                radio.checked = radio.value === 'aleatorio';
            });
            document.querySelectorAll('#bannerConfig input[type="checkbox"]').forEach((checkbox) => {
                checkbox.checked = false;
            });
        }

        function clearPopupSelection() {
            selectedPopups = [];
            document.querySelectorAll('#popupList input[type="checkbox"]').forEach((checkbox) => {
                checkbox.checked = false;
            });
            document.getElementById('popupFilter').value = '';
            filterPopups('');
        }

        function handleAccessChange(id, value) {
            selectedAccess[id] = value;

            const accessKeys = ['access1', 'access2', 'access3', 'access4'];
            const allSelectedValues = accessKeys.map(key => document.getElementById(key).value).filter(val => val !== '');

            accessKeys.forEach(key => {
                const select = document.getElementById(key);
                const currentValue = select.value;

                Array.from(select.options).forEach(option => {
                    if (option.value === '') return;
                    const isSelectedElsewhere = allSelectedValues.includes(option.value) && option.value !== currentValue;
                    option.hidden = isSelectedElsewhere;
                    option.style.display = isSelectedElsewhere ? 'none' : 'block';
                });
            });
        }

        function clearAccessSelection() {
            selectedAccess = {
                access1: '',
                access2: '',
                access3: '',
                access4: ''
            };
            ['access1', 'access2', 'access3', 'access4'].forEach((key) => {
                document.getElementById(key).value = '';
                handleAccessChange(key, '');
            });
        }

        function setRecognitionSource(value) {
            recognitionSource = value;
            document.getElementById('recognitionAutoPanel').classList.toggle('pi-hidden', value !== 'automatico');
            document.getElementById('recognitionManualPanel').classList.toggle('pi-hidden', value !== 'manual');
        }

        function changeRecognitionCount(delta) {
            recognitionCount = Math.min(10, Math.max(1, recognitionCount + delta));
            document.getElementById('recognitionCountValue').textContent = recognitionCount;
        }

        function toggleRecognitionSelection(recognitionId) {
            recognitionId = String(recognitionId);
            selectedRecognitions = selectedRecognitions.includes(recognitionId) ? selectedRecognitions.filter((id) => id !== recognitionId) : [...selectedRecognitions, recognitionId];
        }

        function filterRecognitions(value) {
            const container = document.getElementById('recognitionSearchContainer');
            if (container) {
                container.classList.toggle('is-active', value.length > 0);
            }
            const query = value.toLowerCase();
            document.querySelectorAll('#recognitionList .recognition-item').forEach((item) => {
                const name = item.getAttribute('data-name') || '';
                item.style.display = name.includes(query) ? 'flex' : 'none';
            });
        }

        function filterBanners(value) {
            const container = document.getElementById('bannerSearchContainer');
            if (container) {
                container.classList.toggle('is-active', value.length > 0);
            }
            const query = value.toLowerCase();
            document.querySelectorAll('#bannerList .banner-item').forEach((item) => {
                const name = item.getAttribute('data-name') || '';
                item.style.display = name.includes(query) ? 'flex' : 'none';
            });
        }

        function filterPopups(value) {
            const container = document.getElementById('popupSearchContainer');
            if (container) {
                container.classList.toggle('is-active', value.length > 0);
            }
            const query = value.toLowerCase();
            document.querySelectorAll('#popupList .popup-item').forEach((item) => {
                const name = item.getAttribute('data-name') || '';
                item.style.display = name.includes(query) ? 'flex' : 'none';
            });
        }

        function clearSearch(inputId) {
            const input = document.getElementById(inputId);
            if (input) {
                input.value = '';
                input.dispatchEvent(new Event('input'));
                input.focus();
            }
        }

        function clearRecognitionSelection() {
            recognitionSource = 'automatico';
            recognitionCount = 3;
            selectedRecognitions = [];
            document.querySelector('input[name="recognitionSource"][value="automatico"]').checked = true;
            document.getElementById('recognitionCountValue').textContent = '3';
            document.getElementById('recognitionFilter').value = '';
            setRecognitionSource('automatico');
            document.querySelectorAll('#recognitionList input[type="checkbox"]').forEach((checkbox) => {
                checkbox.checked = false;
            });
            filterRecognitions('');
        }

        function setConvenioSource(value) {
            convenioSource = value;
            document.getElementById('convenioAutoPanel').classList.toggle('pi-hidden', value !== 'automatico');
            document.getElementById('convenioManualPanel').classList.toggle('pi-hidden', value !== 'manual');
        }

        function changeConvenioCount(delta) {
            convenioCount = Math.min(10, Math.max(1, convenioCount + delta));
            document.getElementById('convenioCountValue').textContent = convenioCount;
        }

        function toggleConvenioSelection(convenioId) {
            convenioId = String(convenioId);
            selectedConvenios = selectedConvenios.includes(convenioId) ? selectedConvenios.filter((id) => id !== convenioId) : [...selectedConvenios, convenioId];
        }

        function filterConvenios(value) {
            const container = document.getElementById('convenioSearchContainer');
            if (container) {
                container.classList.toggle('is-active', value.length > 0);
            }
            const query = value.toLowerCase();
            document.querySelectorAll('#convenioList .convenio-item').forEach((item) => {
                const name = item.getAttribute('data-name') || '';
                item.style.display = name.includes(query) ? 'flex' : 'none';
            });
        }

        function clearConvenioSelection() {
            convenioSource = 'automatico';
            convenioCount = 3;
            selectedConvenios = [];
            document.querySelector('input[name="convenioSource"][value="automatico"]').checked = true;
            document.getElementById('convenioCountValue').textContent = '3';
            document.getElementById('convenioFilter').value = '';
            setConvenioSource('automatico');
            document.querySelectorAll('#convenioList input[type="checkbox"]').forEach((checkbox) => {
                checkbox.checked = false;
            });
            filterConvenios('');
        }

        document.addEventListener('DOMContentLoaded', () => {
            updateActiveCount();
            if (currentSections[0]) selectSection(currentSections[0].id);
            // Inicializar visibilidad de opciones en selects de acceso
            handleAccessChange('access1', selectedAccess.access1);
        });
    </script>
    <script src="<?php echo BASE_PATH; ?>/assets/js/admin-menu.js?v=<?php echo assetVersion($projectRoot . '/assets/js/admin-menu.js'); ?>"></script>
</body>

</html>