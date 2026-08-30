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
<?php include __DIR__ . '/../partials/admin_head.php'; ?>

<body>
    <?php include __DIR__ . '/../partials/admin_topbar.php'; ?>

    <div class="admin-layout" id="adminLayout">
        <?php include __DIR__ . '/../partials/admin_sidebar.php'; ?>

        <section class="admin-content">

            <main class="admin-page">
                <!-- Breadcrumb -->
                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo BASE_PATH; ?>/portal-admin/dashboard.php">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <a href="#">Estructura</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <span class="admin-breadcrumb__current">Página de inicio</span>
                </nav>

                <div class="pi-page-header">
                    <div class="pi-page-header__left">
                        <h1 class="pi-page-header__title">Configuración de inicio</h1>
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

                                <div id="sectionConfigPanel" class="pi-section-config-panel" style="display:none;">
                                    <div id="bannerConfig" class="pi-section-config" style="display:none;">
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

                                    <div id="popupConfig" class="pi-section-config" style="display:none;">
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

                                    <div id="quickAccessConfig" class="pi-section-config" style="display:none;">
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

                                    <div id="recognitionConfig" class="pi-section-config" style="display:none;">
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

                                        <div id="recognitionAutoPanel" class="pi-form-group"
                                            style="<?php echo $recModo == 'automatico' ? 'display:block' : 'display:none'; ?>">
                                            <label>Cantidad de publicaciones a mostrar</label>
                                            <div class="pi-stepper"><button type="button"
                                                    onclick="changeRecognitionCount(-1)">−</button><span
                                                    id="recognitionCountValue"><?php echo $recCant; ?></span><button
                                                    type="button" onclick="changeRecognitionCount(1)">+</button></div>
                                            <p class="pi-help-text">Se mostrarán los reconocimientos más recientes</p>
                                        </div>

                                        <div id="recognitionManualPanel"
                                            style="<?php echo $recModo == 'manual' ? 'display:block' : 'display:none'; ?>">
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

                                    <div id="conveniosConfig" class="pi-section-config" style="display:none;">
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

                                        <div id="convenioAutoPanel" class="pi-form-group"
                                            style="<?php echo $convModo == 'automatico' ? 'display:block' : 'display:none'; ?>">
                                            <label>Cantidad de convenios a mostrar</label>
                                            <div class="pi-stepper"><button type="button"
                                                    onclick="changeConvenioCount(-1)">−</button><span
                                                    id="convenioCountValue"><?php echo $convCant; ?></span><button
                                                    type="button" onclick="changeConvenioCount(1)">+</button></div>
                                            <p class="pi-help-text">Se mostrarán los convenios más recientes</p>
                                        </div>

                                        <div id="convenioManualPanel"
                                            style="<?php echo $convModo == 'manual' ? 'display:block' : 'display:none'; ?>">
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
            document.getElementById('sectionConfigEmpty').style.display = 'none';
            document.getElementById('sectionConfigPanel').style.display = 'block';
            document.getElementById('sectionConfigTitle').textContent = `Configurar: ${section.name}`;
            document.getElementById('sectionConfigDescription').textContent = 'Ajusta los parámetros de esta sección';
            document.querySelectorAll('.pi-section-config').forEach((panel) => panel.style.display = 'none');
            const activePanel = document.getElementById(`${sectionId}Config`);
            if (activePanel) activePanel.style.display = 'flex';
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

        function removeSection(sectionId) {
            if (!confirm('¿Deseas eliminar esta sección?')) return;
            currentSections = currentSections.filter((section) => section.id !== sectionId);
            const card = document.querySelector(`.pi-home-section[data-id="${sectionId}"]`);
            if (card) card.remove();
            if (selectedSectionId === sectionId) {
                selectedSectionId = null;
                document.getElementById('sectionConfigEmpty').style.display = 'flex';
                document.getElementById('sectionConfigPanel').style.display = 'none';
            }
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
            document.getElementById('recognitionAutoPanel').style.display = value === 'automatico' ? 'block' : 'none';
            document.getElementById('recognitionManualPanel').style.display = value === 'manual' ? 'block' : 'none';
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
            document.getElementById('convenioAutoPanel').style.display = value === 'automatico' ? 'block' : 'none';
            document.getElementById('convenioManualPanel').style.display = value === 'manual' ? 'block' : 'none';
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


    <style>
        .pi-breadcrumb {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: #6b7280;
            margin-bottom: 20px
        }

        .pi-breadcrumb a {
            color: #6b7280;
            text-decoration: none
        }

        .pi-breadcrumb a:hover {
            color: #111
        }

        .pi-breadcrumb strong {
            color: #111;
            font-weight: 600
        }

        .pi-breadcrumb__sep {
            font-size: 10px;
            color: #9ca3af
        }

        .pi-page-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            margin-bottom: 28px;
            gap: 16px
        }

        .pi-page-header__title {
            font-size: 32px;
            font-weight: 700;
            color: #111;
            margin: 0 0 4px;
        }

        .pi-page-header__subtitle {
            font-size: 14px;
            color: #6b7280;
            margin: 0
        }

        .pi-btn-primary {
            width: auto;
            align-items: center;
            gap: 7px;
            padding: 7px 14px;
            background: #0088ff;
            color: white;
            border: none;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            transition: background .15s;
            height: 30px
        }

        .pi-btn-primary:hover {
            background: #0067c2
        }

        .pi-btn-secondary {
            width: auto;
            align-items: center;
            gap: 7px;
            padding: 7px 14px;
            background: #f3f4f6;
            color: #374151;
            border: 1px solid #e5e7eb;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: background .15s;
            height: 30px
        }

        .pi-btn-secondary:hover {
            background: #e5e7eb
        }

        .pi-btn-flex {
            flex: 1
        }

        .pi-btn-secondary--gray {
            background: #0088FF;
            color: white;
            border-color: #0088FF
        }

        .pi-btn-secondary--gray:hover {
            background: #73737a
        }

        .pi-two-column {
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(320px, .95fr);
            gap: 24px
        }

        .pi-column-left:only-child {
            grid-column: 1 / -1;
        }

        @media (max-width:1200px) {
            .pi-two-column {
                grid-template-columns: 1fr
            }
        }

        .pi-config-section {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 20px
        }

        .pi-config-section--sticky {
            position: sticky;
            top: 16px
        }

        .pi-config-section__header {
            margin-bottom: 20px
        }

        .pi-config-section__header h2 {
            font-size: 20px;
            font-weight: 600;
            color: #1F2937;
            margin: 0 0 4px
        }

        .pi-config-section__header p {
            font-size: 14px;
            color: #6B7280;
            margin: 0
        }

        .pi-home-sections {
            display: flex;
            flex-direction: column;
            gap: 12px
        }

        .pi-home-section {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            background: #fff;
            transition: all .15s ease
        }

        .pi-home-section.is-disabled {
            background: #f9fafb;
            opacity: .68
        }

        .pi-home-section__icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: rgba(0, 136, 255, .1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #c90000;
            flex-shrink: 0
        }

        .pi-home-section__content {
            flex: 1;
            min-width: 0
        }

        .pi-home-section__name {
            margin: 0 0 4px;
            font-weight: 600;
            color: #111
        }

        .pi-home-section__meta {
            margin: 0;
            color: #6b7280;
            font-size: 13px
        }

        .pi-home-section__actions {
            display: flex;
            gap: 8px;
            flex-shrink: 0
        }

        .pi-icon-btn {
            width: 34px;
            height: 34px;
            border: 1px solid #e5e7eb;
            background: #fff;
            border-radius: 999px;
            color: #374151;
            cursor: pointer
        }

        .pi-icon-btn:hover {
            background: #f9fafb
        }

        .pi-icon-btn--danger {
            color: #ff383c
        }

        .pi-section-config-panel {
            display: block
        }

        .pi-section-config {
            display: flex;
            flex-direction: column;
            gap: 16px
        }

        .pi-form-group {
            display: flex;
            flex-direction: column;
            gap: 10px
        }

        .pi-form-group label {
            font-size: 14px;
            font-weight: 600;
            color: #1f2937
        }

        .pi-required {
            color: #ff383c
        }

        .pi-input,
        .pi-select {
            padding: 10px 12px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 14px;
            color: #111;
            background: white;
            outline: none
        }

        /* Search Group Standardization */
        .pi-search-container {
            display: flex;
            align-items: center;
            gap: 8px;
            width: 100%;
        }

        .pi-search-wrapper {
            position: relative;
            flex: 1;
            display: flex;
            align-items: center;
        }

        .pi-search-input {
            height: 34px !important;
            padding: 12px 16px !important;
            padding-right: 40px !important;
            width: 100%;
            border: 1px solid #d1d5db;
            border-radius: 12px;
            font-size: 14px;
            outline: none;
            transition: all 0.2s;
        }

        .pi-search-input:focus {
            border-color: #C90000;
            box-shadow: 0 0 0 3px rgba(201, 0, 0, 0.12);
        }

        .pi-search-icon-inside {
            position: absolute;
            right: 12px;
            color: #9ca3af;
            font-size: 14px;
            pointer-events: none;
            transition: opacity 0.2s;
        }

        .pi-search-clear {
            position: absolute;
            right: 8px;
            width: 26px;
            height: 26px;
            display: none;
            align-items: center;
            justify-content: center;
            background: #f3f4f6;
            border: none;
            border-radius: 20px;
            color: #6b7280;
            cursor: pointer;
            transition: all 0.2s;
        }

        .pi-search-clear:hover {
            background: #e5e7eb;
            color: #111;
        }

        .pi-search-btn-primary {
            display: none;
            height: 34px;
            width: 34px;
            align-items: center;
            justify-content: center;
            background: #0088ff;
            color: white;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            flex-shrink: 0;
            transition: background 0.2s;
        }

        .pi-search-btn-primary:hover {
            background: #0067c2;
        }

        .pi-search-container.is-active .pi-search-icon-inside {
            display: none;
        }

        .pi-search-container.is-active .pi-search-clear {
            display: flex;
        }

        .pi-search-container.is-active .pi-search-btn-primary {
            display: flex;
        }

        .pi-input:focus,
        .pi-select:focus {
            border-color: #C90000;
            box-shadow: 0 0 0 3px rgba(201, 0, 0, 0.12);
        }

        .pi-radio-group {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            color: #374151
        }

        .pi-radio-group label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 500
        }

        .pi-section-actions {
            width: 100%;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 8px;
        }
        .pi-section-config input[type="radio"] {
            accent-color: #C90000;
        }

        .pi-stepper {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            height: 34px;
            padding: 6px 10px;
            border-radius: 999px;
            background: #f2f2f2;
            width: fit-content
        }

        .pi-stepper button {
            width: 24px;
            height: 24px;
            border: none;
            background: transparent;
            cursor: pointer;
            font-size: 18px;
            line-height: 1
        }

        .pi-help-text {
            font-size: 12px;
            color: #6b7280;
            margin: 0
        }

        .pi-selection-list {
            display: flex;
            flex-direction: column;
            gap: 6px;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 8px;
            background: #fff
        }

        .pi-selection-list--scroll {
            max-height: 250px;
            overflow-y: auto
        }

        .pi-selection-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 8px;
            cursor: pointer;
            transition: background .15s;
            font-size: 14px
        }

        .pi-selection-item:hover {
            background: #f9fafb
        }

        .pi-selection-item input {
            accent-color: #0088ff
        }

        .pi-empty-state {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 36px 20px;
            color: #6b7280;
            border: 1px dashed #d1d5db;
            border-radius: 12px
        }

        .pi-empty-state i {
            font-size: 42px;
            opacity: .3
        }

        .pi-empty-state p {
            margin: 0;
            text-align: center
        }

        .pi-preview-badge {
            padding: 5px 10px;
            border-radius: 999px;
            background: #f3f4f6;
            color: #374151;
            font-size: 12px;
            font-weight: 600
        }

        .pi-preview-shell {
            margin-top: 16px;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            overflow: hidden;
            background: #fff
        }

        .pi-preview-banner {
            position: relative;
            min-height: 140px;
            padding: 24px;
            background: linear-gradient(135deg, #0f172a 0%, #1d4ed8 45%, #0088ff 100%);
            color: white;
            overflow: hidden
        }

        .pi-preview-banner__shape {
            position: absolute;
            inset: auto -40px -60px auto;
            width: 180px;
            height: 180px;
            border-radius: 50%;
            background: rgba(255, 255, 255, .12)
        }

        .pi-preview-banner__content {
            position: relative;
            z-index: 1;
            max-width: 75%
        }

        .pi-preview-banner__eyebrow {
            margin: 0 0 8px;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .08em;
            opacity: .8
        }

        .pi-preview-banner h4 {
            font-size: 22px;
            margin: 0 0 8px
        }

        .pi-preview-banner p {
            margin: 0;
            color: rgba(255, 255, 255, .9);
            font-size: 14px
        }

        .pi-preview-stack {
            display: grid;
            gap: 10px;
            padding: 16px
        }

        .pi-preview-section-card {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            background: #fff
        }

        .pi-preview-section-card.is-muted {
            opacity: .45;
            background: #f9fafb
        }

        .pi-preview-section-card__icon {
            width: 38px;
            height: 38px;
            border-radius: 11px;
            background: rgba(0, 136, 255, .1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #0088ff;
            flex-shrink: 0
        }

        .pi-preview-section-card__body {
            min-width: 0;
            flex: 1
        }

        .pi-preview-section-card__top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-weight: 600;
            color: #111;
            margin-bottom: 4px
        }

        .pi-preview-section-card__body p {
            margin: 0;
            font-size: 13px;
            color: #6b7280
        }

        .pi-preview-status {
            font-size: 11px;
            color: #10b981;
            background: rgba(16, 185, 129, .1);
            padding: 4px 8px;
            border-radius: 999px;
            flex-shrink: 0
        }

        .pi-info-section {
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            padding: 16px;
            margin-top: 16px
        }

        .pi-info-section h3 {
            font-size: 14px;
            font-weight: 600;
            color: #111;
            margin: 0 0 12px
        }

        .pi-info-box {
            display: flex;
            flex-direction: column;
            gap: 10px
        }

        .pi-info-box p {
            font-size: 12px;
            color: #6b7280;
            margin: 0
        }

        .pi-info-box strong {
            color: #111
        }

        .pi-info-hint {
            padding: 10px;
            background: #fef3c7;
            border-left: 3px solid #f59e0b;
            color: #92400e !important;
            border-radius: 4px
        }

        .admin-page {

            padding: 32px;
        }

        /* =========================
   BREADCRUMB ADMIN
========================= */
        .admin-breadcrumb {
            width: fit-content;
            min-height: 36px;
            display: flex;
            align-items: center;
            justify-content: flex-start;
            gap: 8px;
            padding: 10px 10px 10px 0;
            margin: 0 0 0px 0;
            font-size: 15px;
            line-height: 1;
            color: #686868;
        }

        .admin-breadcrumb a {
            color: #686868;
            font-weight: 400;
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .admin-breadcrumb a:hover {
            color: #ED1925;
        }

        .admin-breadcrumb__separator {
            color: #686868;
            font-weight: 400;
        }

        .admin-breadcrumb__current {
            color: #000000;
            font-weight: 600;
            font-size: 15px;
        }
    </style>

    <script src="<?php echo BASE_PATH; ?>/assets/js/admin-menu.js"></script>
</body>

</html>