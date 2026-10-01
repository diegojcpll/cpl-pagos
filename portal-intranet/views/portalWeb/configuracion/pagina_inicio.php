<?php
// ==============================================================================
// VISTA: Página de Inicio (secciones del home del portal)
// NOTA: Configuración, permisos y carga de datos manejados por PaginaInicioController.
// ==============================================================================
require_once PROJECT_ROOT . '/includes/public/components/render-components.php';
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
                <!-- Breadcrumb -->
                <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                    <a href="<?php echo INTRANET_BASE; ?>/dashboard">Dashboard</a>
                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <span>Portal web</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <span>Configuración</span>
                    <span class="admin-breadcrumb__separator">&gt;</span>

                    <span class="admin-breadcrumb__current">Página de Inicio</span>
                </nav>

                <!-- Encabezado -->
                <div class="maintenance-header">
                    <div class="maintenance-header__content">
                        <h1><i class="fa-solid <?php echo htmlspecialchars($moduleIcon); ?>" aria-hidden="true"></i> Página de Inicio</h1>
                        <p>Personaliza las secciones y el contenido que se muestra en la página de inicio del portal.</p>
                    </div>
                    <?php if ($canEditHome): ?>
                        <button type="button" class="maintenance-primary-button" id="btnGuardarHome">
                            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                            <span>Guardar</span>
                        </button>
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
                                                <button class="pi-icon-btn" type="button" data-action="select-section"><i
                                                        class="fa-solid fa-gear"></i></button>
                                                <button class="pi-icon-btn" type="button" data-action="toggle-section"><i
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
                                                        placeholder="Buscar banner...">
                                                    <i class="fa-solid fa-magnifying-glass pi-search-icon-inside"></i>
                                                    <button class="pi-search-clear" id="btnClearBannerFilter">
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
                                                        <input type="checkbox" class="toggle-banner-selection"
                                                            value="<?php echo htmlspecialchars($banner['id']); ?>" <?php echo in_array($banner['id'], $selectedBanners) ? 'checked' : ''; ?>>
                                                        <span><?php echo htmlspecialchars($banner['name']); ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>

                                        <div class="pi-form-group">
                                            <label>Orden de rotación <span class="pi-required">*</span></label>
                                            <div class="pi-radio-group">
                                                <label><input type="radio" name="rotationOrder" value="aleatorio" <?php echo $rotOrder == 'aleatorio' ? 'checked' : ''; ?>
                                                        class="rotation-order-radio"> Aleatorio</label>
                                                <label><input type="radio" name="rotationOrder" value="fijo" <?php echo $rotOrder == 'fijo' ? 'checked' : ''; ?>
                                                        class="rotation-order-radio"> Fijo</label>
                                                <label><input type="radio" name="rotationOrder" value="secuencial" <?php echo $rotOrder == 'secuencial' ? 'checked' : ''; ?>
                                                        class="rotation-order-radio"> Secuencial</label>
                                            </div>
                                        </div>

                                        <div class="pi-section-actions">
                                            <?php renderBotonTerciario([
                                                'id' => 'btnLimpiarBanner',
                                                'tag' => 'button',
                                                'type' => 'button',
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
                                                        placeholder="Buscar publicidad...">
                                                    <i class="fa-solid fa-magnifying-glass pi-search-icon-inside"></i>
                                                    <button class="pi-search-clear" id="btnClearPopupFilter">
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
                                                        <input type="checkbox" class="toggle-popup-selection"
                                                            value="<?php echo htmlspecialchars($popup['id']); ?>" <?php echo in_array($popup['id'], $selectedPopups) ? 'checked' : ''; ?>>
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
                                        <div class="pi-form-group"><label>Acceso 1</label><select class="pi-select access-select"
                                                id="access1">
                                                <option value="">Seleccionar acceso</option>
                                                <?php foreach ($availableQuickAccess as $access): ?>
                                                    <option value="<?php echo htmlspecialchars($access['id']); ?>" <?php echo $selectedAccess['access1'] == $access['id'] ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($access['name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select></div>
                                        <div class="pi-form-group"><label>Acceso 2</label><select class="pi-select access-select"
                                                id="access2">
                                                <option value="">Seleccionar acceso</option>
                                                <?php foreach ($availableQuickAccess as $access): ?>
                                                    <option value="<?php echo htmlspecialchars($access['id']); ?>" <?php echo $selectedAccess['access2'] == $access['id'] ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($access['name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select></div>
                                        <div class="pi-form-group"><label>Acceso 3</label><select class="pi-select access-select"
                                                id="access3">
                                                <option value="">Seleccionar acceso</option>
                                                <?php foreach ($availableQuickAccess as $access): ?>
                                                    <option value="<?php echo htmlspecialchars($access['id']); ?>" <?php echo $selectedAccess['access3'] == $access['id'] ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($access['name']); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select></div>
                                        <div class="pi-form-group"><label>Acceso 4</label><select class="pi-select access-select"
                                                id="access4">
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
                                                <label><input type="radio" name="recognitionSource" value="automatico" <?php echo $recModo == 'automatico' ? 'checked' : ''; ?>
                                                        class="recognition-source-radio"> Automático</label>
                                                <label><input type="radio" name="recognitionSource" value="manual" <?php echo $recModo == 'manual' ? 'checked' : ''; ?>
                                                        class="recognition-source-radio"> Selección
                                                    manual</label>
                                            </div>
                                        </div>

                                        <div id="recognitionAutoPanel"
                                            class="pi-form-group<?php echo $recModo == 'automatico' ? '' : ' pi-hidden'; ?>">
                                            <label>Cantidad de publicaciones a mostrar</label>
                                            <div class="pi-stepper"><button type="button"
                                                    id="btnRecognitionCountMinus">−</button><span
                                                    id="recognitionCountValue"><?php echo (int) $recCant; ?></span><button
                                                    type="button" id="btnRecognitionCountPlus">+</button></div>
                                            <p class="pi-help-text">Se mostrarán los reconocimientos más recientes</p>
                                        </div>

                                        <div id="recognitionManualPanel"
                                            class="<?php echo $recModo == 'manual' ? '' : 'pi-hidden'; ?>">
                                            <div class="pi-form-group">
                                                <label>Seleccionar reconocimientos</label>
                                                <div class="pi-search-container" id="recognitionSearchContainer">
                                                    <div class="pi-search-wrapper">
                                                        <input type="text" class="pi-search-input" id="recognitionFilter"
                                                            placeholder="Buscar reconocimiento...">
                                                        <i class="fa-solid fa-magnifying-glass pi-search-icon-inside"></i>
                                                        <button class="pi-search-clear"
                                                            id="btnClearRecognitionFilter">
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
                                                            <input type="checkbox" class="toggle-recognition-selection"
                                                                value="<?php echo htmlspecialchars($recognition['id']); ?>"
                                                                <?php echo in_array($recognition['id'], $selectedRecognitions) ? 'checked' : ''; ?>>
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
                                                <label><input type="radio" name="convenioSource" value="automatico" <?php echo $convModo == 'automatico' ? 'checked' : ''; ?>
                                                        class="convenio-source-radio"> Automático</label>
                                                <label><input type="radio" name="convenioSource" value="manual" <?php echo $convModo == 'manual' ? 'checked' : ''; ?>
                                                        class="convenio-source-radio"> Selección manual</label>
                                            </div>
                                        </div>

                                        <div id="convenioAutoPanel"
                                            class="pi-form-group<?php echo $convModo == 'automatico' ? '' : ' pi-hidden'; ?>">
                                            <label>Cantidad de convenios a mostrar</label>
                                            <div class="pi-stepper"><button type="button"
                                                    id="btnConvenioCountMinus">−</button><span
                                                    id="convenioCountValue"><?php echo (int) $convCant; ?></span><button
                                                    type="button" id="btnConvenioCountPlus">+</button></div>
                                            <p class="pi-help-text">Se mostrarán los convenios más recientes</p>
                                        </div>

                                        <div id="convenioManualPanel"
                                            class="<?php echo $convModo == 'manual' ? '' : 'pi-hidden'; ?>">
                                            <div class="pi-form-group">
                                                <label>Seleccionar convenios</label>
                                                <div class="pi-search-container" id="convenioSearchContainer">
                                                    <div class="pi-search-wrapper">
                                                        <input type="text" class="pi-search-input" id="convenioFilter"
                                                            placeholder="Buscar convenio...">
                                                        <i class="fa-solid fa-magnifying-glass pi-search-icon-inside"></i>
                                                        <button class="pi-search-clear"
                                                            id="btnClearConvenioFilter">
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
                                                            <input type="checkbox" class="toggle-convenio-selection"
                                                                value="<?php echo htmlspecialchars($convenio['id']); ?>" <?php echo in_array($convenio['id'], $selectedConvenios) ? 'checked' : ''; ?>>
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
        (function () {
        'use strict';
        const sections = <?php echo json_encode($sections, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
        let currentSections = sections.map((section) => ({
            ...section
        }));
        let selectedSectionId = null;
        let selectedBanners = <?php echo json_encode($selectedBanners); ?>;
        let selectedPopups = <?php echo json_encode($selectedPopups); ?>;
        let rotationOrder = <?php echo json_encode((string) $rotOrder); ?>;
        let selectedAccess = <?php echo json_encode($selectedAccess); ?>;
        let recognitionSource = <?php echo json_encode((string) $recModo); ?>;
        let recognitionCount = <?php echo (int) $recCant; ?>;
        let selectedRecognitions = <?php echo json_encode($selectedRecognitions); ?>;
        let convenioSource = <?php echo json_encode((string) $convModo); ?>;
        let convenioCount = <?php echo (int) $convCant; ?>;
        let selectedConvenios = <?php echo json_encode($selectedConvenios); ?>;
        const PAGINA_INICIO_API = `${window.basePath}/api/portalweb/configuracion/pagina_inicio`;

        async function saveHomeConfig() {
            const btn = document.getElementById('btnGuardarHome');
            const originalContent = btn.innerHTML;

            try {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Guardando...';

                const response = await fetch(PAGINA_INICIO_API, {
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

        // UI ESTÁTICA (antes onclick/onchange/oninput/'onclick'=>config
        // inline) -- se conecta acá con addEventListener/delegación de
        // eventos para que siga funcionando ahora que el script se
        // re-ejecuta en cada navegación AJAX.
        function bindUIEstaticaPaginaInicio() {
            document.getElementById('btnGuardarHome')?.addEventListener('click', saveHomeConfig);

            // Botones de sección (uno por cada $sections -- delegados en
            // el contenedor porque se generan en un foreach de PHP, no
            // tienen un id individual).
            document.querySelector('.pi-home-sections')?.addEventListener('click', (evento) => {
                const boton = evento.target.closest('[data-action]');
                if (!boton) return;
                const sectionId = boton.closest('.pi-home-section')?.dataset.id;
                if (!sectionId) return;
                if (boton.dataset.action === 'select-section') selectSection(sectionId);
                if (boton.dataset.action === 'toggle-section') toggleSection(sectionId);
            });

            document.getElementById('bannerFilter')?.addEventListener('input', function () { filterBanners(this.value); });
            document.getElementById('btnClearBannerFilter')?.addEventListener('click', () => clearSearch('bannerFilter'));
            document.getElementById('bannerList')?.addEventListener('click', (evento) => {
                if (evento.target.matches('.toggle-banner-selection')) toggleBannerSelection(evento.target.value);
            });
            document.querySelectorAll('input[name="rotationOrder"]').forEach((radio) => {
                radio.addEventListener('change', function () { setRotationOrder(this.value); });
            });
            document.getElementById('btnLimpiarBanner')?.addEventListener('click', clearBannerSelection);

            document.getElementById('popupFilter')?.addEventListener('input', function () { filterPopups(this.value); });
            document.getElementById('btnClearPopupFilter')?.addEventListener('click', () => clearSearch('popupFilter'));
            document.getElementById('popupList')?.addEventListener('click', (evento) => {
                if (evento.target.matches('.toggle-popup-selection')) togglePopupSelection(evento.target.value);
            });
            document.getElementById('btnNuevoPopup')?.addEventListener('click', clearPopupSelection);

            document.querySelectorAll('.access-select').forEach((select) => {
                select.addEventListener('change', function () { handleAccessChange(this.id, this.value); });
            });
            document.getElementById('btnNuevoAccess')?.addEventListener('click', clearAccessSelection);

            document.querySelectorAll('input[name="recognitionSource"]').forEach((radio) => {
                radio.addEventListener('change', function () { setRecognitionSource(this.value); });
            });
            document.getElementById('btnRecognitionCountMinus')?.addEventListener('click', () => changeRecognitionCount(-1));
            document.getElementById('btnRecognitionCountPlus')?.addEventListener('click', () => changeRecognitionCount(1));
            document.getElementById('recognitionFilter')?.addEventListener('input', function () { filterRecognitions(this.value); });
            document.getElementById('btnClearRecognitionFilter')?.addEventListener('click', () => clearSearch('recognitionFilter'));
            document.getElementById('recognitionList')?.addEventListener('click', (evento) => {
                if (evento.target.matches('.toggle-recognition-selection')) toggleRecognitionSelection(evento.target.value);
            });
            document.getElementById('btnNuevoRecognition')?.addEventListener('click', clearRecognitionSelection);

            document.querySelectorAll('input[name="convenioSource"]').forEach((radio) => {
                radio.addEventListener('change', function () { setConvenioSource(this.value); });
            });
            document.getElementById('btnConvenioCountMinus')?.addEventListener('click', () => changeConvenioCount(-1));
            document.getElementById('btnConvenioCountPlus')?.addEventListener('click', () => changeConvenioCount(1));
            document.getElementById('convenioFilter')?.addEventListener('input', function () { filterConvenios(this.value); });
            document.getElementById('btnClearConvenioFilter')?.addEventListener('click', () => clearSearch('convenioFilter'));
            document.getElementById('convenioList')?.addEventListener('click', (evento) => {
                if (evento.target.matches('.toggle-convenio-selection')) toggleConvenioSelection(evento.target.value);
            });
            document.getElementById('btnNuevoConvenio')?.addEventListener('click', clearConvenioSelection);
        }

        function iniciarPaginaInicio() {
            updateActiveCount();
            if (currentSections[0]) selectSection(currentSections[0].id);
            // Inicializar visibilidad de opciones en selects de acceso
            handleAccessChange('access1', selectedAccess.access1);
            bindUIEstaticaPaginaInicio();
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', iniciarPaginaInicio);
        } else {
            iniciarPaginaInicio();
        }
        })();
    </script>
    <script src="<?= asset('/assets/js/shared/admin-menu.js') ?>"></script>
</body>

</html>
