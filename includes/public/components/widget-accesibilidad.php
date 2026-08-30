<?php
/**
 * Componente Widget de Accesibilidad - Portal Público CPL
 * 
 * Widget flotante con opciones de accesibilidad visual, orientación y lectura.
 * Incluye atajos de configuración, almacenamiento persistente en localStorage y anti-parpadeo.
 * 
 * Uso: <?php include __DIR__ . '/../components/widget-accesibilidad.php'; ?>
 */

/**
 * ── CONFIGURACIÓN DE OPCIONES VISIBLES EN EL WIDGET (PHP FEATURE SWITCHES) ──
 * 
 * Cambia los valores booleans (true / false) para activar u ocultar cualquier opción.
 * También puedes definir o sobreescribir la variable $a11y_features antes de hacer el include.
 */
$a11y_features = array_merge([
    // SECCIÓN TEXTO
    'fontSize'       => true,  // Tamaño de fuente (slider x1 a x1.5)
    'fontFamily'     => true,  // Tipo de letra (select Arial, Legible, OpenDyslexic)
    
    // SECCIÓN ORIENTACIÓN Y LECTURA
    'highlightLinks' => true,  // Resaltar enlaces (subrayado/outline amarillo)
    'readingMask'    => true,  // Máscara de lectura (franja focal horizontal)
    'magnifier'      => false, // Lupa de lectura (lente magnificador - desactivado por defecto)
    'speech'         => true,  // Lectura por voz (lectura al pasar el mouse)
    'cursorSize'     => true,  // Tamaño de cursor (Normal, Grande, Gigante + Resaltador)

    // SECCIÓN VISUAL
    'contrast'       => true,  // Contraste (slider 50% a 200%)
    'saturation'     => true,  // Saturación (slider 50% a 200%)
    'grayscale'      => true,  // Escala de grises (switch)
    'darkMode'       => true,  // Modo oscuro (switch)
], $a11y_features ?? []);
?>

<!-- ======================================================================= -->
<!-- 1. ESTRUCTURA HTML DEL WIDGET DE ACCESIBILIDAD                           -->
<!-- ======================================================================= -->

<div id="cpl-a11y-widget" class="fixed left-5 bottom-6 z-[99999] font-sans text-gray-800 antialiased select-none">

    <!-- ── 1.1 BOTÓN FLOTANTE TRIGGER Y BADGE DE ESTADO ───────────────── -->
    <button type="button" 
            id="cpl-a11y-trigger" 
            onclick="a11yTogglePanel()"
            class="relative flex items-center justify-center w-10 h-10 rounded-full bg-[#2563eb] text-white shadow-lg hover:shadow-xl hover:bg-[#1d4ed8] focus:outline-none focus:ring-4 focus:ring-blue-300 transition-all duration-300 transform hover:scale-105 active:scale-95 group"
            title="Opciones de accesibilidad"
            aria-label="Abrir panel de accesibilidad">
        
        <!-- Anillos concéntricos decorativos -->
        <span class="absolute inset-1 rounded-full border-2 border-white/40 pointer-events-none group-hover:border-white/60 transition-colors"></span>
        
        <!-- Ícono de accesibilidad (Figura humana) -->
        <svg xmlns="http://www.w3.org/2000/svg" class="w-7 h-7 fill-current relative z-10 transition-transform" viewBox="0 0 24 24">
            <circle cx="12" cy="4" r="2.25"/>
            <path d="M19 8.25h-5v11.5a.75.75 0 0 1-1.5 0v-5.5h-1v5.5a.75.75 0 0 1-1.5 0V8.25H5a.75.75 0 0 1 0-1.5h14a.75.75 0 0 1 0 1.5z"/>
        </svg>

        <!-- Insignia (Mini-badge check) -->
        <span id="cpl-a11y-badge" class="hidden absolute -bottom-1 -left-1 flex items-center justify-center w-5 h-5 rounded-full bg-white text-[#2563eb] shadow-md border border-blue-200 text-[10px]">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 stroke-current fill-none" viewBox="0 0 24 24" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"/>
            </svg>
        </span>
    </button>

    <!-- ── 1.2 CUADRO EMERGENTE DE OPCIONES (POPUP CARD) ─────────────── -->
    <div id="cpl-a11y-panel" 
         class="hidden absolute left-0 bottom-16 w-80 sm:w-88 max-h-[85vh] bg-white rounded-2xl shadow-2xl border border-gray-100 flex-col overflow-hidden transition-all duration-300 transform origin-bottom-left animate-in fade-in zoom-in-95">
        
        <!-- Header del Modal -->
        <div class="flex items-center justify-between px-5 py-4 bg-[#2563eb] text-white">
            <div class="flex items-center gap-2.5">
                <span class="flex items-center justify-center w-8 h-8 rounded-full bg-white/20">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 fill-current" viewBox="0 0 24 24">
                        <circle cx="12" cy="4" r="2"/>
                        <path d="M19 8.25h-5v11.5a.75.75 0 0 1-1.5 0v-5.5h-1v5.5a.75.75 0 0 1-1.5 0V8.25H5a.75.75 0 0 1 0-1.5h14a.75.75 0 0 1 0 1.5z"/>
                    </svg>
                </span>
                <div>
                    <h3 class="text-base font-bold leading-tight">Accesibilidad</h3>
                    <p class="text-[11px] text-blue-100 font-normal">Ajustes visuales y de lectura</p>
                </div>
            </div>
            
            <div class="flex items-center gap-1">
                <!-- Botón Reset en Header -->
                <button type="button" 
                        onclick="a11yResetAll()" 
                        class="p-1.5 rounded-lg text-blue-100 hover:text-white hover:bg-white/10 transition-colors"
                        title="Restablecer todos los cambios"
                        aria-label="Restablecer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 stroke-current fill-none" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                        <path d="M3 3v5h5"/>
                    </svg>
                </button>
                <!-- Botón Cerrar (X) -->
                <button type="button" 
                        onclick="a11yTogglePanel()" 
                        class="p-1.5 rounded-lg text-blue-100 hover:text-white hover:bg-white/10 transition-colors"
                        title="Cerrar panel"
                        aria-label="Cerrar">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 stroke-current fill-none" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Cuerpo del Modal -->
        <div class="p-4 overflow-y-auto space-y-4 max-h-[60vh] custom-a11y-scroll">
            
            <?php if (!empty($a11y_features['fontSize']) || !empty($a11y_features['magnifier']) || !empty($a11y_features['fontFamily'])): ?>
            <!-- ── SECCIÓN 1: TEXTO (TAMAÑO FUENTE, LUPA & TIPO DE LETRA) ──── -->
            <div class="bg-gray-50/80 rounded-xl p-3.5 border border-gray-100 space-y-3">
                <span class="text-[11px] font-bold tracking-wider text-gray-400 uppercase block">Texto</span>
                
                <?php if (!empty($a11y_features['fontSize'])): ?>
                <!-- Tamaño de Fuente -->
                <div class="flex items-center justify-between gap-2">
                    <label for="a11y-font-size-range" class="text-xs font-semibold text-gray-700 flex items-center gap-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-blue-600 stroke-current fill-none" viewBox="0 0 24 24" stroke-width="2">
                            <path d="M4 7V4h16v3M9 20h6M12 4v16"/>
                        </svg>
                        <span>Tamaño de fuente</span>
                        <span id="a11y-font-size-label" class="text-[11px] font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-full border border-blue-100 min-w-[46px] text-center">x1</span>
                    </label>
                    <input type="range" 
                           id="a11y-font-size-range" 
                           min="1" 
                           max="1.5" 
                           step="0.125" 
                           value="1"
                           oninput="a11ySetFontSize(this.value)"
                           onchange="a11ySetFontSize(this.value)"
                           class="w-36 h-1.5 bg-gray-200 rounded-lg appearance-none cursor-pointer accent-blue-600">
                </div>
                <?php endif; ?>

                <?php if (!empty($a11y_features['magnifier'])): ?>
                <!-- Lupa de Lectura -->
                <div class="flex items-center justify-between pt-1 border-t border-gray-200/60">
                    <span class="text-xs font-semibold text-gray-700 flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-blue-600 stroke-current fill-none" viewBox="0 0 24 24" stroke-width="2">
                            <circle cx="11" cy="11" r="8"/>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                            <line x1="11" y1="8" x2="11" y2="14"/>
                            <line x1="8" y1="11" x2="14" y2="11"/>
                        </svg>
                        Lupa de lectura
                    </span>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" 
                               id="a11y-toggle-magnifier" 
                               onchange="a11yToggleMagnifier(this.checked)"
                               class="sr-only peer">
                        <div class="w-9 h-5 bg-gray-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-blue-600"></div>
                    </label>
                </div>
                <?php endif; ?>

                <?php if (!empty($a11y_features['fontFamily'])): ?>
                <!-- Tipo de Letra -->
                <div class="flex items-center justify-between gap-2 pt-1 border-t border-gray-200/60">
                    <label for="a11y-font-family-select" class="text-xs font-semibold text-gray-700 flex items-center gap-2">
                        <span class="text-sm font-serif font-bold text-blue-600">Aa</span>
                        Tipo de letra
                    </label>
                    <select id="a11y-font-family-select" 
                            onchange="a11ySetFontFamily(this.value)"
                            class="text-xs font-medium border border-gray-300 rounded-lg px-2.5 py-1.5 bg-white text-gray-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="default">Por defecto (Inter)</option>
                        <option value="arial">Arial</option>
                        <option value="readable">Fuente legible</option>
                        <option value="dyslexic">OpenDyslexic</option>
                    </select>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if (!empty($a11y_features['highlightLinks']) || !empty($a11y_features['readingMask']) || !empty($a11y_features['speech']) || !empty($a11y_features['cursorSize'])): ?>
            <!-- ── SECCIÓN 2: ORIENTACIÓN ───────────────────────────────── -->
            <div class="bg-gray-50/80 rounded-xl p-3.5 border border-gray-100 space-y-3">
                <span class="text-[11px] font-bold tracking-wider text-gray-400 uppercase block">Orientación</span>

                <?php if (!empty($a11y_features['highlightLinks'])): ?>
                <!-- Resaltar Enlaces -->
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-gray-700 flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-blue-600 stroke-current fill-none" viewBox="0 0 24 24" stroke-width="2">
                            <path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/>
                            <path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>
                        </svg>
                        Resaltar enlaces
                    </span>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" 
                               id="a11y-toggle-links" 
                               onchange="a11yToggleHighlightLinks(this.checked)"
                               class="sr-only peer">
                        <div class="w-9 h-5 bg-gray-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-blue-600"></div>
                    </label>
                </div>
                <?php endif; ?>

                <?php if (!empty($a11y_features['readingMask'])): ?>
                <!-- Máscara de Lectura -->
                <div class="flex items-center justify-between pt-1 border-t border-gray-200/60">
                    <span class="text-xs font-semibold text-gray-700 flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-blue-600 stroke-current fill-none" viewBox="0 0 24 24" stroke-width="2">
                            <rect x="3" y="3" width="18" height="18" rx="2"/>
                            <line x1="3" y1="12" x2="21" y2="12"/>
                        </svg>
                        Máscara de lectura
                    </span>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" 
                               id="a11y-toggle-mask" 
                               onchange="a11yToggleReadingMask(this.checked)"
                               class="sr-only peer">
                        <div class="w-9 h-5 bg-gray-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-blue-600"></div>
                    </label>
                </div>
                <?php endif; ?>

                <?php if (!empty($a11y_features['speech'])): ?>
                <!-- Lectura por Voz (Text-to-Speech al pasar el mouse) -->
                <div class="flex items-center justify-between pt-1 border-t border-gray-200/60">
                    <span class="text-xs font-semibold text-gray-700 flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-blue-600 stroke-current fill-none" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/>
                            <path d="M15.54 8.46a5 5 0 0 1 0 7.07"/>
                            <path d="M19.07 4.93a10 10 0 0 1 0 14.14"/>
                        </svg>
                        Lectura por voz
                    </span>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" 
                               id="a11y-toggle-speech" 
                               onchange="a11yToggleSpeech(this.checked)"
                               class="sr-only peer">
                        <div class="w-9 h-5 bg-gray-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-blue-600"></div>
                    </label>
                </div>
                <?php endif; ?>

                <?php if (!empty($a11y_features['cursorSize'])): ?>
                <!-- Tamaño de Cursor -->
                <div class="flex items-center justify-between gap-2 pt-1 border-t border-gray-200/60">
                    <span class="text-xs font-semibold text-gray-700 flex items-center gap-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-blue-600 fill-current" viewBox="0 0 24 24">
                            <path d="M3.5 2v17.5l4.87-4.87 3.63 8.37 3.5-1.5-3.63-8.37h6.63L3.5 2z"/>
                        </svg>
                        <span>Tamaño del cursor</span>
                        <span id="a11y-cursor-label" class="text-[11px] font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-full border border-blue-100 min-w-[28px] text-center">Normal</span>
                    </span>
                    <input type="range" 
                           id="a11y-cursor-range" 
                           min="1" 
                           max="3" 
                           step="1" 
                           value="1"
                           oninput="a11ySetCursorSize(this.value)"
                           onchange="a11ySetCursorSize(this.value)"
                           class="w-36 h-1.5 bg-gray-200 rounded-lg appearance-none cursor-pointer accent-blue-600">
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <?php if (!empty($a11y_features['contrast']) || !empty($a11y_features['saturation']) || !empty($a11y_features['grayscale']) || !empty($a11y_features['darkMode'])): ?>
            <!-- ── SECCIÓN 3: VISUAL ────────────────────────────────────── -->
            <div class="bg-gray-50/80 rounded-xl p-3.5 border border-gray-100 space-y-3">
                <span class="text-[11px] font-bold tracking-wider text-gray-400 uppercase block">Visual</span>

                <?php if (!empty($a11y_features['contrast'])): ?>
                <!-- Contraste (Slider) -->
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-gray-700 flex items-center gap-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-blue-600 fill-current" viewBox="0 0 24 24">
                            <path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm0 18a8 8 0 0 1 0-16z"/>
                        </svg>
                        <span>Contraste</span>
                        <span id="a11y-contrast-label" class="text-[11px] font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-full border border-blue-100 min-w-[36px] text-center">100%</span>
                    </span>
                    <input type="range" 
                           id="a11y-contrast-range" 
                           min="50" 
                           max="200" 
                           step="10" 
                           value="100"
                           oninput="a11ySetContrast(this.value)"
                           onchange="a11ySetContrast(this.value)"
                           class="w-36 h-1.5 bg-gray-200 rounded-lg appearance-none cursor-pointer accent-blue-600">
                </div>
                <?php endif; ?>

                <?php if (!empty($a11y_features['saturation'])): ?>
                <!-- Saturación (Slider) -->
                <div class="flex items-center justify-between gap-2 pt-1 border-t border-gray-200/60">
                    <span class="text-xs font-semibold text-gray-700 flex items-center gap-1.5">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-blue-600 fill-current" viewBox="0 0 24 24">
                            <path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>
                        </svg>
                        <span>Saturación</span>
                        <span id="a11y-saturation-label" class="text-[11px] font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-full border border-blue-100 min-w-[36px] text-center">100%</span>
                    </span>
                    <input type="range" 
                           id="a11y-saturation-range" 
                           min="50" 
                           max="200" 
                           step="10" 
                           value="100"
                           oninput="a11ySetSaturation(this.value)"
                           onchange="a11ySetSaturation(this.value)"
                           class="w-36 h-1.5 bg-gray-200 rounded-lg appearance-none cursor-pointer accent-blue-600">
                </div>
                <?php endif; ?>

                <?php if (!empty($a11y_features['grayscale'])): ?>
                <!-- Escala de Grises (Switch) -->
                <div class="flex items-center justify-between pt-1 border-t border-gray-200/60">
                    <span class="text-xs font-semibold text-gray-700 flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-blue-600 stroke-current fill-none" viewBox="0 0 24 24" stroke-width="2">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="M12 2v20"/>
                        </svg>
                        Escala grises
                    </span>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" 
                               id="a11y-toggle-grayscale" 
                               onchange="a11yToggleGrayscale(this.checked)"
                               class="sr-only peer">
                        <div class="w-9 h-5 bg-gray-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-blue-600"></div>
                    </label>
                </div>
                <?php endif; ?>

                <?php if (!empty($a11y_features['darkMode'])): ?>
                <!-- Modo Oscuro (Switch) -->
                <div class="flex items-center justify-between pt-1 border-t border-gray-200/60">
                    <span class="text-xs font-semibold text-gray-700 flex items-center gap-2">
                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-blue-600 stroke-current fill-none" viewBox="0 0 24 24" stroke-width="2">
                            <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                        </svg>
                        Modo oscuro
                    </span>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" 
                               id="a11y-toggle-darkmode" 
                               onchange="a11yToggleDarkMode(this.checked)"
                               class="sr-only peer">
                        <div class="w-9 h-5 bg-gray-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-blue-600"></div>
                    </label>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

        </div>

        <!-- Pie del Modal: Botón Restablecer Cambios -->
        <div class="p-3 bg-gray-50 border-t border-gray-100 flex items-center justify-between">
            <span class="text-xs font-medium text-gray-500">Restablecer cambios</span>
            <button type="button" 
                    onclick="a11yResetAll()"
                    class="flex items-center justify-center p-2.5 rounded-xl bg-[#f59e0b] hover:bg-[#d97706] text-white shadow-sm hover:shadow transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-amber-400"
                    title="Restablecer todas las opciones">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 stroke-current fill-none" viewBox="0 0 24 24" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                    <path d="M3 3v5h5"/>
                </svg>
            </button>
        </div>

    </div>

</div>

<!-- ======================================================================= -->
<!-- 2. ELEMENTOS FLOTANTES DE NIVELES SUPERIORES (CURSOR RING, MÁSCARA & LUPA) -->
<!-- ======================================================================= -->

<?php if (!empty($a11y_features['cursorSize'])): ?>
<!-- Círculo Flotante Resaltador para el Cursor -->
<div id="cpl-a11y-cursor-ring" class="hidden fixed top-0 left-0 pointer-events-none rounded-full border-2 border-blue-500 bg-blue-500/25 -translate-x-1/2 -translate-y-1/2 z-[99999999] transition-[width,height] duration-150"></div>
<?php endif; ?>

<?php if (!empty($a11y_features['readingMask'])): ?>
<!-- Máscara de Lectura (Capa superior e inferior oscurecidas con franja focal central limpia) -->
<div id="cpl-a11y-reading-mask" class="hidden fixed inset-0 pointer-events-none z-[99999998]">
    <div id="cpl-a11y-mask-top" class="absolute top-0 left-0 right-0 bg-black/60 pointer-events-none"></div>
    <div id="cpl-a11y-mask-line" class="absolute left-0 right-0 h-16 border-y-2 border-blue-500 bg-blue-500/10 pointer-events-none shadow-md"></div>
    <div id="cpl-a11y-mask-bottom" class="absolute bottom-0 left-0 right-0 bg-black/60 pointer-events-none"></div>
</div>
<?php endif; ?>

<?php if (!empty($a11y_features['magnifier'])): ?>
<!-- Lupa de Lectura (Lente flotante magnificador dinámico en tiempo real 2X) -->
<div id="cpl-a11y-magnifier-lens" class="hidden fixed top-0 left-0 w-60 h-60 rounded-full border-4 border-blue-600 bg-white shadow-2xl pointer-events-none z-[99999997] overflow-hidden -translate-x-1/2 -translate-y-1/2">
    <div id="cpl-a11y-magnifier-content" class="absolute top-0 left-0 w-full h-full pointer-events-none overflow-hidden"></div>
    <!-- Cristal y brillo de lente decorativo -->
    <div class="absolute inset-0 rounded-full border-2 border-white/60 pointer-events-none bg-gradient-to-tr from-transparent via-white/10 to-transparent"></div>
</div>
<?php endif; ?>

<!-- ======================================================================= -->
<!-- 3. ESTILOS ESPECÍFICOS DEL WIDGET (CSS)                                 -->
<!-- ======================================================================= -->
<style>
/* 3.1 AISLAMIENTO Y DIMENSIONES */
#cpl-a11y-widget {
    font-size: 14px !important;
}
#cpl-a11y-trigger {
    width: 56px !important;
    height: 56px !important;
}
#cpl-a11y-panel {
    font-size: 14px !important;
    width: 425px !important;       
    max-width: calc(100vw - 30px) !important;
}
#cpl-a11y-panel .text-xs { font-size: 12px !important; line-height: 16px !important; }
#cpl-a11y-panel .text-sm { font-size: 14px !important; line-height: 20px !important; }
#cpl-a11y-panel .text-base { font-size: 16px !important; line-height: 24px !important; }
#cpl-a11y-panel .text-\[11px\] { font-size: 11px !important; line-height: 15px !important; }
#cpl-a11y-panel .text-\[10px\] { font-size: 10px !important; line-height: 14px !important; }
#cpl-a11y-panel select { font-size: 12px !important; }
#cpl-a11y-panel input[type="range"] { height: 6px !important; }

/* 3.2 INVERSIÓN MODO OSCURO (DATA-A11Y-INVERT) */
html[data-a11y-invert="true"] #cpl-a11y-trigger,
html[data-a11y-invert="true"] #cpl-a11y-panel,
html[data-a11y-invert="true"] #cpl-a11y-cursor-ring,
html[data-a11y-invert="true"] #cpl-a11y-magnifier-lens {
    filter: invert(100%) hue-rotate(180deg) !important;
}

html[data-a11y-invert="true"] #cpl-a11y-trigger {
    box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.4) !important;
}

html[data-a11y-invert="true"] #cpl-a11y-mask-top,
html[data-a11y-invert="true"] #cpl-a11y-mask-bottom {
    background-color: rgba(255, 255, 255, 0.65) !important;
}

html[data-a11y-invert="true"] #cpl-a11y-mask-line {
    background-color: transparent !important;
    border-color: #3b82f6 !important;
}

/* 3.2.1 RESCALADO DINÁMICO DE FUENTES */
html[data-a11y-font-size-active="true"] [data-a11y-font-size-target="true"] {
    font-size: var(--cpl-a11y-scaled-font-size) !important;
}

/* 3.3 RESALTE VISUAL PARA LECTURA POR VOZ */
.cpl-a11y-reading-highlight {
    outline: 3px solid #2563eb !important;
    outline-offset: 2px !important;
    background-color: rgba(37, 99, 235, 0.15) !important;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.25) !important;
    border-radius: 4px !important;
}

/* 3.4 RESALTAR ENLACES */
html[data-a11y-highlight-links="true"] body a[href],
html[data-a11y-highlight-links="true"] body [href] {
    outline: 3px solid #f59e0b !important;
    outline-offset: 2px !important;
    background-color: rgba(245, 158, 11, 0.15) !important;
    text-decoration: underline !important;
    text-decoration-thickness: 2px !important;
}

/* 3.5 REGLAS DE CURSORES PERSONALIZADOS (GRANDE Y GIGANTE) */

/* Nivel 2: Grande - Flecha Estándar (36px) */
html[data-a11y-cursor="2"],
html[data-a11y-cursor="2"] body,
html[data-a11y-cursor="2"] body * {
    cursor: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="%23000000" stroke="%23ffffff" stroke-width="1.5"><path d="M3 2v18l5-5 4 8 3-1.5-4-8h7L3 2z"/></svg>') 0 0, auto !important;
}

/* Nivel 2: Grande - Mano Clickeable para Enlaces y Botones (36px) */
html[data-a11y-cursor="2"] a,
html[data-a11y-cursor="2"] a *,
html[data-a11y-cursor="2"] button,
html[data-a11y-cursor="2"] button *,
html[data-a11y-cursor="2"] select,
html[data-a11y-cursor="2"] select *,
html[data-a11y-cursor="2"] label,
html[data-a11y-cursor="2"] label *,
html[data-a11y-cursor="2"] [role="button"],
html[data-a11y-cursor="2"] [role="button"] *,
html[data-a11y-cursor="2"] input[type="submit"],
html[data-a11y-cursor="2"] input[type="button"],
html[data-a11y-cursor="2"] input[type="checkbox"],
html[data-a11y-cursor="2"] input[type="radio"],
html[data-a11y-cursor="2"] input[type="range"] {
    cursor: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 24 24" fill="%23000000" stroke="%23ffffff" stroke-width="1.5"><path d="M9 11.25V5.5a1.75 1.75 0 0 1 3.5 0v5.75M12.5 10.75V3.5a1.75 1.75 0 0 1 3.5 0v7.25M16 10.75V5.5a1.75 1.75 0 0 1 3.5 0v9.25a7.25 7.25 0 0 1-7.25 7.25h-1A6.75 6.75 0 0 1 4.5 15.25V11a1.75 1.75 0 0 1 3.5 0v.25"/></svg>') 10 2, pointer !important;
}

/* Nivel 3: Gigante - Flecha Estándar (52px) */
html[data-a11y-cursor="3"],
html[data-a11y-cursor="3"] body,
html[data-a11y-cursor="3"] body * {
    cursor: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="52" height="52" viewBox="0 0 24 24" fill="%23000000" stroke="%23ffffff" stroke-width="1.5"><path d="M3 2v18l5-5 4 8 3-1.5-4-8h7L3 2z"/></svg>') 0 0, auto !important;
}

/* Nivel 3: Gigante - Mano Clickeable para Enlaces y Botones (52px) */
html[data-a11y-cursor="3"] a,
html[data-a11y-cursor="3"] a *,
html[data-a11y-cursor="3"] button,
html[data-a11y-cursor="3"] button *,
html[data-a11y-cursor="3"] select,
html[data-a11y-cursor="3"] select *,
html[data-a11y-cursor="3"] label,
html[data-a11y-cursor="3"] label *,
html[data-a11y-cursor="3"] [role="button"],
html[data-a11y-cursor="3"] [role="button"] *,
html[data-a11y-cursor="3"] input[type="submit"],
html[data-a11y-cursor="3"] input[type="button"],
html[data-a11y-cursor="3"] input[type="checkbox"],
html[data-a11y-cursor="3"] input[type="radio"],
html[data-a11y-cursor="3"] input[type="range"] {
    cursor: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="52" height="52" viewBox="0 0 24 24" fill="%23000000" stroke="%23ffffff" stroke-width="1.5"><path d="M9 11.25V5.5a1.75 1.75 0 0 1 3.5 0v5.75M12.5 10.75V3.5a1.75 1.75 0 0 1 3.5 0v7.25M16 10.75V5.5a1.75 1.75 0 0 1 3.5 0v9.25a7.25 7.25 0 0 1-7.25 7.25h-1A6.75 6.75 0 0 1 4.5 15.25V11a1.75 1.75 0 0 1 3.5 0v.25"/></svg>') 14 2, pointer !important;
}

/* 3.6 SCROLLBAR PERSONALIZADO */
.custom-a11y-scroll::-webkit-scrollbar {
    width: 5px;
}
.custom-a11y-scroll::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
}
.custom-a11y-scroll::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 10px;
}
.custom-a11y-scroll::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}
</style>

<!-- ======================================================================= -->
<!-- 4. LÓGICA JAVASCRIPT (SISTEMA DE MÓDULOS DE ACCESIBILIDAD)              -->
<!-- ======================================================================= -->
<script>
/* ── 4.0 CONFIGURACIÓN GLOBAL & ESTADO DEL MOUSE ─────────────────────── */
// Cambiar a 'false' si deseas desactivar los ratones SVG gigantes y usar únicamente el círculo resaltador.
const A11Y_USE_LARGE_SVG_CURSORS = true;

// Posición continua del mouse para centrado instantáneo
let a11yMouseX = typeof window !== 'undefined' ? window.innerWidth / 2 : 0;
let a11yMouseY = typeof window !== 'undefined' ? window.innerHeight / 2 : 0;


/* ── 4.1 NÚCLEO (CORE HELPERS, PERSISTENCIA & BADGE) ──────────────────── */

/**
 * Abrir / Cerrar el panel emergente
 */
function a11yTogglePanel() {
    const panel = document.getElementById('cpl-a11y-panel');
    if (!panel) return;
    panel.classList.toggle('hidden');
    panel.classList.toggle('flex');
}

/**
 * Obtener configuración guardada desde localStorage
 */
function a11yGetSettings() {
    try {
        return JSON.parse(localStorage.getItem('cpl_a11y_settings')) || {};
    } catch(e) {
        return {};
    }
}

/**
 * Guardar actualización parcial de configuración en localStorage
 */
function a11ySaveSettings(newPartial) {
    try {
        const current = a11yGetSettings();
        const updated = Object.assign({}, current, newPartial);
        localStorage.setItem('cpl_a11y_settings', JSON.stringify(updated));
        a11yUpdateBadgeState();
    } catch(e) {}
}

/**
 * Actualiza la visibilidad de la insignia (mini-badge check) en el botón flotante
 */
function a11yUpdateBadgeState() {
    const s = a11yGetSettings();
    const badge = document.getElementById('cpl-a11y-badge');
    if (!badge) return;

    const isActive = (s.cursorSize && parseInt(s.cursorSize, 10) > 1) ||
                     (s.fontSize && parseFloat(s.fontSize) > 1) ||
                     (s.fontFamily && s.fontFamily !== 'default') ||
                     s.highlightLinks ||
                     s.readingMask ||
                     s.magnifier ||
                     s.speech ||
                     (s.contrast && parseInt(s.contrast, 10) !== 100) ||
                     (s.saturation && parseInt(s.saturation, 10) !== 100) ||
                     s.grayscale ||
                     s.darkMode;

    if (isActive) {
        badge.classList.remove('hidden');
    } else {
        badge.classList.add('hidden');
    }
}


/* ── 4.2 MÓDULO: TEXTO ───────────────────────────────────────────────── */

const A11Y_FONT_SIZE_STEPS = [1, 1.125, 1.25, 1.375, 1.5];
const A11Y_FONT_SIZE_SELECTOR = [
    'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
    'p', 'a', 'span', 'li', 'dt', 'dd',
    'label', 'button', 'input', 'select', 'textarea',
    'legend', 'summary', 'figcaption', 'blockquote',
    'cite', 'small', 'strong', 'em', 'b', 'td', 'th',
    'time', 'address'
].join(',');
let a11yFontSizeObserver = null;
let a11yFontSizeObserverTimer = null;
let a11yFontFamilyObserver = null;
let a11yFontFamilyObserverTimer = null;

const A11Y_FONT_FAMILY_MAP = {
    default: '',
    arial: 'Arial, Helvetica, sans-serif',
    readable: '"Verdana", "Trebuchet MS", sans-serif',
    dyslexic: '"OpenDyslexic", "Comic Sans MS", cursive, sans-serif'
};

function a11yNormalizeScale(val) {
    const parsed = parseFloat(val);
    if (!Number.isFinite(parsed)) return 1;

    let closest = A11Y_FONT_SIZE_STEPS[0];
    let minDiff = Math.abs(parsed - closest);

    for (let i = 1; i < A11Y_FONT_SIZE_STEPS.length; i++) {
        const diff = Math.abs(parsed - A11Y_FONT_SIZE_STEPS[i]);
        if (diff < minDiff) {
            minDiff = diff;
            closest = A11Y_FONT_SIZE_STEPS[i];
        }
    }

    return closest;
}

function a11yFormatScaleLabel(scale) {
    return 'x' + scale.toString();
}

function a11yGetFontSizeTargets() {
    return Array.from(document.querySelectorAll(A11Y_FONT_SIZE_SELECTOR)).filter(function(el) {
        if (!(el instanceof HTMLElement)) return false;
        if (el.closest('#cpl-a11y-widget, #cpl-a11y-cursor-ring, #cpl-a11y-reading-mask, #cpl-a11y-magnifier-lens')) return false;

        const tag = el.tagName.toLowerCase();
        if (['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'li', 'dt', 'dd', 'figcaption', 'blockquote', 'cite', 'time', 'address', 'td', 'th'].includes(tag)) {
            return true;
        }

        const hasTextDirectly = Array.from(el.childNodes).some(function(node) {
            return node.nodeType === Node.TEXT_NODE && node.textContent.trim().length > 0;
        });

        return hasTextDirectly || el.children.length === 0;
    });
}

function a11yGetFontFamilyTargets() {
    return Array.from(document.querySelectorAll(A11Y_FONT_SIZE_SELECTOR)).filter(function(el) {
        if (!(el instanceof HTMLElement)) return false;
        if (el.closest('#cpl-a11y-widget, #cpl-a11y-cursor-ring, #cpl-a11y-reading-mask, #cpl-a11y-magnifier-lens')) return false;
        return true;
    });
}

function a11yEnsureFontSizeObserver() {
    if (a11yFontSizeObserver || typeof MutationObserver === 'undefined' || !document.body) return;

    a11yFontSizeObserver = new MutationObserver(function() {
        const settings = a11yGetSettings();
        const scale = a11yNormalizeScale(settings.fontSize || 1);
        if (scale === 1) return;

        if (a11yFontSizeObserverTimer) clearTimeout(a11yFontSizeObserverTimer);
        a11yFontSizeObserverTimer = setTimeout(function() {
            a11ySetFontSize(scale);
        }, 80);
    });

    a11yFontSizeObserver.observe(document.body, { childList: true, subtree: true });
}

function a11ySetFontSize(val) {
    const scale = a11yNormalizeScale(val);
    const label = document.getElementById('a11y-font-size-label');
    const range = document.getElementById('a11y-font-size-range');

    if (label) label.textContent = a11yFormatScaleLabel(scale);
    if (range) range.value = String(scale);

    if (scale === 1) {
        document.documentElement.removeAttribute('data-a11y-font-size-active');

        document.querySelectorAll('[data-a11y-base-font-size]').forEach(function(el) {
            if (!(el instanceof HTMLElement)) return;

            if (el.getAttribute('data-a11y-had-inline-font-size') === 'true') {
                el.style.fontSize = el.getAttribute('data-a11y-original-inline-font-size') || '';
            } else {
                el.style.removeProperty('font-size');
            }

            el.style.removeProperty('--cpl-a11y-scaled-font-size');
            el.removeAttribute('data-a11y-font-size-target');
            el.removeAttribute('data-a11y-base-font-size');
            el.removeAttribute('data-a11y-had-inline-font-size');
            el.removeAttribute('data-a11y-original-inline-font-size');
        });

        if (a11yFontSizeObserver) {
            a11yFontSizeObserver.disconnect();
            a11yFontSizeObserver = null;
        }

        if (a11yFontSizeObserverTimer) {
            clearTimeout(a11yFontSizeObserverTimer);
            a11yFontSizeObserverTimer = null;
        }

        a11ySaveSettings({ fontSize: 1 });
        return;
    }

    const targets = a11yGetFontSizeTargets();

    targets.forEach(function(el) {
        if (!el.hasAttribute('data-a11y-base-font-size')) {
            const computedFontSize = parseFloat(window.getComputedStyle(el).fontSize);
            if (!Number.isFinite(computedFontSize)) return;

            el.setAttribute('data-a11y-base-font-size', String(computedFontSize));
            el.setAttribute('data-a11y-had-inline-font-size', el.style.fontSize ? 'true' : 'false');
            el.setAttribute('data-a11y-original-inline-font-size', el.style.fontSize || '');
        }
    });

    targets.forEach(function(el) {
        const baseFontSize = parseFloat(el.getAttribute('data-a11y-base-font-size'));
        if (!Number.isFinite(baseFontSize)) return;

        const scaledPx = (baseFontSize * scale).toFixed(2) + 'px';
        el.style.setProperty('--cpl-a11y-scaled-font-size', scaledPx);
        el.style.setProperty('font-size', scaledPx, 'important');
        el.setAttribute('data-a11y-font-size-target', 'true');
    });

    document.documentElement.setAttribute('data-a11y-font-size-active', 'true');
    a11yEnsureFontSizeObserver();
    a11ySaveSettings({ fontSize: scale });
}

function a11ySetFontFamily(val) {
    const selected = Object.prototype.hasOwnProperty.call(A11Y_FONT_FAMILY_MAP, val) ? val : 'default';
    const select = document.getElementById('a11y-font-family-select');
    const fontStack = A11Y_FONT_FAMILY_MAP[selected];

    if (select) select.value = selected;

    if (selected === 'default') {
        document.documentElement.removeAttribute('data-a11y-font-family-active');

        document.querySelectorAll('[data-a11y-had-inline-font-family]').forEach(function(el) {
            if (!(el instanceof HTMLElement)) return;

            if (el.getAttribute('data-a11y-had-inline-font-family') === 'true') {
                el.style.fontFamily = el.getAttribute('data-a11y-original-inline-font-family') || '';
            } else {
                el.style.removeProperty('font-family');
            }

            el.removeAttribute('data-a11y-font-family-target');
            el.removeAttribute('data-a11y-had-inline-font-family');
            el.removeAttribute('data-a11y-original-inline-font-family');
        });

        if (a11yFontFamilyObserver) {
            a11yFontFamilyObserver.disconnect();
            a11yFontFamilyObserver = null;
        }

        if (a11yFontFamilyObserverTimer) {
            clearTimeout(a11yFontFamilyObserverTimer);
            a11yFontFamilyObserverTimer = null;
        }

        a11ySaveSettings({ fontFamily: 'default' });
        return;
    }

    a11yGetFontFamilyTargets().forEach(function(el) {
        if (!el.hasAttribute('data-a11y-had-inline-font-family')) {
            el.setAttribute('data-a11y-had-inline-font-family', el.style.fontFamily ? 'true' : 'false');
            el.setAttribute('data-a11y-original-inline-font-family', el.style.fontFamily || '');
        }

        el.style.fontFamily = fontStack;
        el.setAttribute('data-a11y-font-family-target', 'true');
    });

    document.documentElement.setAttribute('data-a11y-font-family-active', 'true');
    a11yEnsureFontFamilyObserver();
    a11ySaveSettings({ fontFamily: selected });
}

let a11yMagnifierCurrentEl = null;

/**
 * Actualiza la posición y encuadre magnificado dinámico en tiempo real (Live Dynamic Magnifier)
 */
function a11yUpdateMagnifierPosition(e) {
    const lens = document.getElementById('cpl-a11y-magnifier-lens');
    if (!lens || lens.classList.contains('hidden')) return;

    const content = document.getElementById('cpl-a11y-magnifier-content');
    if (!content) return;

    const clientX = e ? e.clientX : a11yMouseX;
    const clientY = e ? e.clientY : a11yMouseY;

    // Posicionar el lente circular centrado sobre la punta del cursor
    lens.style.left = clientX + 'px';
    lens.style.top = clientY + 'px';

    // Obtener el elemento real bajo la punta del cursor en tiempo real
    const target = document.elementFromPoint(clientX, clientY);
    if (!target || !(target instanceof HTMLElement)) return;

    // Ignorar si el cursor está sobre el propio widget de accesibilidad o flotantes
    if (target.closest('#cpl-a11y-widget, #cpl-a11y-reading-mask, #cpl-a11y-magnifier-lens, #cpl-a11y-cursor-ring')) {
        return;
    }

    // Buscar el contenedor focal dinámico más relevante
    let elToMagnify = target.closest('h1, h2, h3, h4, h5, h6, p, a, button, img, li, label, dt, dd, figcaption, blockquote, input, select');
    if (!elToMagnify) {
        elToMagnify = target.closest('div, span, td, th, strong');
    }
    if (!elToMagnify) elToMagnify = target;

    // Evitar contenedores gigantescos como body o main
    if (elToMagnify.offsetWidth > 700 && elToMagnify.offsetHeight > 500) {
        elToMagnify = target;
    }

    const rect = elToMagnify.getBoundingClientRect();
    const offsetX = clientX - rect.left;
    const offsetY = clientY - rect.top;
    const scale = 1.85; // Aumento dinámico 1.85x
    const lensRadius = 120; // Radio del lente (240px / 2 = 120px)

    // Si cambió el elemento focal objetivo, clonar su estructura en vivo
    if (a11yMagnifierCurrentEl !== elToMagnify) {
        a11yMagnifierCurrentEl = elToMagnify;
        content.innerHTML = '';

        const clone = elToMagnify.cloneNode(true);
        clone.removeAttribute('id');
        clone.querySelectorAll('[id]').forEach(function(child) { child.removeAttribute('id'); });

        clone.style.position = 'absolute';
        clone.style.pointerEvents = 'none';
        clone.style.margin = '0';
        clone.style.width = rect.width + 'px';
        clone.style.height = rect.height + 'px';
        clone.style.transform = `scale(${scale})`;
        clone.style.transformOrigin = '0 0';
        clone.style.opacity = '1';
        clone.style.visibility = 'visible';

        content.appendChild(clone);
    }

    // Desplazar píxel a píxel el clon magnificado según la posición exacta del mouse
    const childClone = content.firstElementChild;
    if (childClone) {
        childClone.style.left = (lensRadius - offsetX * scale) + 'px';
        childClone.style.top = (lensRadius - offsetY * scale) + 'px';
    }
}

/**
 * Enciende / apaga la Lupa de Lectura (Magnificador Dinámico en Tiempo Real)
 */
function a11yToggleMagnifier(enabled) {
    const isEnabled = Boolean(enabled);
    const lens = document.getElementById('cpl-a11y-magnifier-lens');
    const content = document.getElementById('cpl-a11y-magnifier-content');
    const checkbox = document.getElementById('a11y-toggle-magnifier');

    if (checkbox) checkbox.checked = isEnabled;

    if (lens && content) {
        if (isEnabled) {
            a11yMagnifierCurrentEl = null;
            content.innerHTML = '';
            lens.classList.remove('hidden');
            a11yUpdateMagnifierPosition();
        } else {
            lens.classList.add('hidden');
            content.innerHTML = '';
            a11yMagnifierCurrentEl = null;
        }
    }

    a11ySaveSettings({ magnifier: isEnabled });
}

function a11yEnsureFontFamilyObserver() {
    if (a11yFontFamilyObserver || typeof MutationObserver === 'undefined' || !document.body) return;

    a11yFontFamilyObserver = new MutationObserver(function() {
        const settings = a11yGetSettings();
        const selected = settings.fontFamily || 'default';
        if (selected === 'default') return;

        if (a11yFontFamilyObserverTimer) clearTimeout(a11yFontFamilyObserverTimer);
        a11yFontFamilyObserverTimer = setTimeout(function() {
            a11ySetFontFamily(selected);
        }, 80);
    });

    a11yFontFamilyObserver.observe(document.body, { childList: true, subtree: true });
}


/* ── 4.3 MÓDULO: ORIENTACIÓN (ENLACES, MÁSCARA & CURSOR) ─────────────── */

function a11yToggleHighlightLinks(enabled) {
    const isEnabled = Boolean(enabled);
    const checkbox = document.getElementById('a11y-toggle-links');

    if (checkbox) checkbox.checked = isEnabled;

    if (isEnabled) {
        document.documentElement.setAttribute('data-a11y-highlight-links', 'true');
    } else {
        document.documentElement.removeAttribute('data-a11y-highlight-links');
    }

    a11ySaveSettings({ highlightLinks: isEnabled });
}

/**
 * Actualiza la posición vertical de la Máscara de Lectura
 */
function a11yUpdateReadingMaskPosition(targetY) {
    const mask = document.getElementById('cpl-a11y-reading-mask');
    if (!mask || mask.classList.contains('hidden')) return;

    const maskTop = document.getElementById('cpl-a11y-mask-top');
    const maskLine = document.getElementById('cpl-a11y-mask-line');
    const maskBottom = document.getElementById('cpl-a11y-mask-bottom');

    const lineH = 64; // Altura de la franja de lectura en px
    const yPos = (typeof targetY === 'number' && !isNaN(targetY)) ? targetY : a11yMouseY;
    const lineTop = Math.max(0, yPos - lineH / 2);
    const lineBottom = lineTop + lineH;

    if (maskTop) maskTop.style.height = lineTop + 'px';
    if (maskLine) maskLine.style.top = lineTop + 'px';
    if (maskBottom) {
        maskBottom.style.top = lineBottom + 'px';
        maskBottom.style.height = Math.max(0, window.innerHeight - lineBottom) + 'px';
    }
}

/**
 * Enciende / apaga la Máscara de Lectura
 */
function a11yToggleReadingMask(enabled) {
    const isEnabled = Boolean(enabled);
    const mask = document.getElementById('cpl-a11y-reading-mask');
    const checkbox = document.getElementById('a11y-toggle-mask');

    if (checkbox) checkbox.checked = isEnabled;

    if (mask) {
        if (isEnabled) {
            mask.classList.remove('hidden');
            a11yUpdateReadingMaskPosition(a11yMouseY);
        } else {
            mask.classList.add('hidden');
        }
    }

    a11ySaveSettings({ readingMask: isEnabled });
}

/* ── MÓDULO: LECTURA POR VOZ (TEXT-TO-SPEECH AL PASAR EL MOUSE) ────────── */

let a11ySpeechEnabled = false;
let a11ySpeechCurrentTarget = null;
let a11ySpeechDebounceTimer = null;

function a11yClearSpeechHighlight() {
    document.querySelectorAll('.cpl-a11y-reading-highlight').forEach(function(el) {
        el.classList.remove('cpl-a11y-reading-highlight');
        el.removeAttribute('data-a11y-speech-active');
    });
    a11ySpeechCurrentTarget = null;
}

/**
 * Encuentra el contenedor de texto legible más cercano (manejando íconos SVG, divs y spans)
 */
function a11yFindReadableTarget(target) {
    if (!target || !(target instanceof Element)) return null;

    // Ignorar elementos dentro del propio widget de accesibilidad y flotantes
    if (target.closest('#cpl-a11y-widget, #cpl-a11y-reading-mask, #cpl-a11y-magnifier-lens, #cpl-a11y-cursor-ring')) {
        return null;
    }

    // Si el objetivo es un ícono (SVG, PATH, I, IMG, USE), subir al elemento contenedor HTML
    let current = target;
    if (current.tagName === 'SVG' || current.tagName === 'path' || current.tagName === 'I' || current.tagName === 'IMG' || current.tagName === 'use') {
        current = current.parentElement;
    }

    if (!current || !(current instanceof HTMLElement)) return null;

    // 1. Elemento semántico formal (títulos, párrafos, enlaces, botones, listas)
    const semanticEl = current.closest('h1, h2, h3, h4, h5, h6, p, a, button, li, label, dt, dd, figcaption, blockquote, [role="button"], input[type="submit"], input[type="button"]');
    if (semanticEl) return semanticEl;

    // 2. Contenedor div / span / strong (útil para datos de contacto, ítems de footer y tarjetas)
    const textContainer = current.closest('div, span, address, td, th, strong, small');
    if (textContainer && textContainer instanceof HTMLElement) {
        const text = (textContainer.innerText || textContainer.textContent || '').trim();
        // Verificar que contenga texto útil y no sea un contenedor padre gigante
        if (text.length > 0 && text.length < 350) {
            return textContainer;
        }
    }

    return null;
}

function a11ySpeakText(text, targetEl) {
    if (typeof window === 'undefined' || !('speechSynthesis' in window)) return;

    // Limpieza global instantánea de cualquier marco previo
    a11yClearSpeechHighlight();
    window.speechSynthesis.cancel();

    const cleanText = (text || '').trim();
    if (cleanText.length === 0) return;

    // Resaltar inmediatamente el elemento objetivo
    if (targetEl && targetEl instanceof HTMLElement) {
        a11ySpeechCurrentTarget = targetEl;
        targetEl.classList.add('cpl-a11y-reading-highlight');
        targetEl.setAttribute('data-a11y-speech-active', 'true');
    }

    const utterance = new SpeechSynthesisUtterance(cleanText);
    utterance.lang = 'es-ES';
    utterance.rate = 1.0;

    // Buscar voz en español nativa disponible en el navegador
    const voices = window.speechSynthesis.getVoices();
    const esVoice = voices.find(function(v) { return v.lang && v.lang.toLowerCase().startsWith('es'); });
    if (esVoice) utterance.voice = esVoice;

    utterance.onend = function() { a11yClearSpeechHighlight(); };
    utterance.onerror = function() { a11yClearSpeechHighlight(); };

    // Ejecución segura para evitar que Chrome cancele la voz al cambiar rápido
    setTimeout(function() {
        if (a11ySpeechEnabled && a11ySpeechCurrentTarget === targetEl) {
            window.speechSynthesis.speak(utterance);
        }
    }, 20);
}

function a11yToggleSpeech(enabled) {
    const isEnabled = Boolean(enabled);
    a11ySpeechEnabled = isEnabled;

    const checkbox = document.getElementById('a11y-toggle-speech');
    if (checkbox) checkbox.checked = isEnabled;

    if (!isEnabled && typeof window !== 'undefined' && 'speechSynthesis' in window) {
        window.speechSynthesis.cancel();
        a11yClearSpeechHighlight();
    }

    a11ySaveSettings({ speech: isEnabled });
}

/**
 * Control del Tamaño de Cursor (1: Normal, 2: Grande, 3: Gigante + Resaltador)
 */
function a11ySetCursorSize(val) {
    const numVal = parseInt(val, 10) || 1;
    const label = document.getElementById('a11y-cursor-label');
    const ring = document.getElementById('cpl-a11y-cursor-ring');

    const size_cursor_2 = '68px';
    const size_cursor_3 = '100px';

    const labelMap = { 1: 'Normal', 2: 'Grande', 3: 'Gigante' };
    if (label) label.textContent = labelMap[numVal] || 'Normal';

    // A. Control del Círculo Resaltador (Aparece desde Nivel 2)
    if (ring) {
        if (numVal === 1) {
            ring.classList.add('hidden');
        } else {
            ring.classList.remove('hidden');
            if (numVal === 2) {
                ring.style.width = size_cursor_2;
                ring.style.height = size_cursor_2;
            } else if (numVal === 3) {
                ring.style.width = size_cursor_3;
                ring.style.height = size_cursor_3;
            }
        }
    }

    // B. Control de Cursores SVG Gigantes (según la variable A11Y_USE_LARGE_SVG_CURSORS)
    if (A11Y_USE_LARGE_SVG_CURSORS && numVal > 1) {
        document.documentElement.setAttribute('data-a11y-cursor', numVal);
    } else {
        document.documentElement.removeAttribute('data-a11y-cursor');
    }

    a11ySaveSettings({ cursorSize: numVal });
}


/* ── 4.4 MÓDULO: VISUALES (CONTRASTE, SATURACIÓN, GRISES & MODO OSCURO) ── */

/**
 * Aplica de forma combinada todos los filtros CSS visuales a la raíz <html>
 */
function a11yApplyVisualFilters() {
    const s = a11yGetSettings();
    const filters = [];

    // 1. Modo Oscuro
    if (s.darkMode) {
        filters.push('invert(92%) hue-rotate(180deg)');
    }

    // 2. Contraste (porcentaje de 50% a 200%)
    if (s.contrast && parseInt(s.contrast, 10) !== 100) {
        filters.push(`contrast(${s.contrast}%)`);
    }

    // 3. Saturación (porcentaje de 50% a 200%)
    if (s.saturation && parseInt(s.saturation, 10) !== 100) {
        filters.push(`saturate(${s.saturation}%)`);
    }

    // 4. Escala de Grises
    if (s.grayscale) {
        filters.push('grayscale(100%)');
    }

    const htmlEl = document.documentElement;
    if (filters.length > 0) {
        htmlEl.style.filter = filters.join(' ');
    } else {
        htmlEl.style.filter = '';
    }

    if (s.darkMode) {
        htmlEl.setAttribute('data-a11y-invert', 'true');
    } else {
        htmlEl.removeAttribute('data-a11y-invert');
    }
}

/**
 * Control deslizante de Contraste
 */
function a11ySetContrast(val) {
    const numVal = parseInt(val, 10) || 100;
    const label = document.getElementById('a11y-contrast-label');
    const range = document.getElementById('a11y-contrast-range');

    if (label) label.textContent = numVal + '%';
    if (range) range.value = numVal;

    a11ySaveSettings({ contrast: numVal });
    a11yApplyVisualFilters();
}

/**
 * Control deslizante de Saturación
 */
function a11ySetSaturation(val) {
    const numVal = parseInt(val, 10) || 100;
    const label = document.getElementById('a11y-saturation-label');
    const range = document.getElementById('a11y-saturation-range');

    if (label) label.textContent = numVal + '%';
    if (range) range.value = numVal;

    a11ySaveSettings({ saturation: numVal });
    a11yApplyVisualFilters();
}

/**
 * Control switch de Escala de Grises
 */
function a11yToggleGrayscale(enabled) {
    const isEnabled = Boolean(enabled);
    const checkbox = document.getElementById('a11y-toggle-grayscale');
    if (checkbox) checkbox.checked = isEnabled;

    a11ySaveSettings({ grayscale: isEnabled });
    a11yApplyVisualFilters();
}

/**
 * Control switch de Modo Oscuro
 */
function a11yToggleDarkMode(enabled) {
    const isEnabled = Boolean(enabled);
    const checkbox = document.getElementById('a11y-toggle-darkmode');
    if (checkbox) checkbox.checked = isEnabled;

    a11ySaveSettings({ darkMode: isEnabled });
    a11yApplyVisualFilters();
}


/* ── 4.5 RESTABLECER TODOS LOS VALORES ────────────────────────────────── */

function a11yResetAll() {
    // 1. Restablecer Cursor
    a11ySetCursorSize(1);
    const cursorRange = document.getElementById('a11y-cursor-range');
    if (cursorRange) cursorRange.value = 1;

    // 2. Restablecer Máscara de Lectura, Lupa y Lectura por Voz
    a11yToggleReadingMask(false);
    a11yToggleMagnifier(false);
    a11yToggleSpeech(false);
    a11yToggleHighlightLinks(false);

    // 3. Restablecer Módulo Visual
    a11ySetContrast(100);
    a11ySetSaturation(100);
    a11yToggleGrayscale(false);
    a11yToggleDarkMode(false);

    // 4. Restablecer Controles de Texto
    const fontRange = document.getElementById('a11y-font-size-range');
    const fontSelect = document.getElementById('a11y-font-family-select');
    const toggleLinks = document.getElementById('a11y-toggle-links');
    const toggleSpeech = document.getElementById('a11y-toggle-speech');
    const toggleMagnifier = document.getElementById('a11y-toggle-magnifier');

    a11ySetFontSize(1);
    a11ySetFontFamily('default');
    if (fontRange) fontRange.value = 1;
    if (fontSelect) fontSelect.value = 'default';
    if (toggleLinks) toggleLinks.checked = false;
    if (toggleSpeech) toggleSpeech.checked = false;
    if (toggleMagnifier) toggleMagnifier.checked = false;

    // 5. Limpiar localStorage y actualizar interfaz
    try { localStorage.removeItem('cpl_a11y_settings'); } catch(e) {}

    a11yApplyVisualFilters();
    a11yUpdateBadgeState();
    console.log('[A11Y] Todos los valores restablecidos exitosamente.');
}


/* ── 4.6 EVENT LISTENERS GLOBALES (MOUSE, LOAD, CLICK OUTSIDE) ───────── */

// Movimiento del mouse para anillo flotante, máscara de lectura y lupa
document.addEventListener('mousemove', function(e) {
    a11yMouseX = e.clientX;
    a11yMouseY = e.clientY;

    const ring = document.getElementById('cpl-a11y-cursor-ring');
    if (ring && !ring.classList.contains('hidden')) {
        ring.style.left = e.clientX + 'px';
        ring.style.top = e.clientY + 'px';
    }

    a11yUpdateReadingMaskPosition(e.clientY);
    a11yUpdateMagnifierPosition(e);
});

// Lectura por voz al pasar el cursor (Hover-to-Speech)
document.addEventListener('mouseover', function(e) {
    if (!a11ySpeechEnabled) return;
    
    const readableEl = a11yFindReadableTarget(e.target);
    if (!readableEl || readableEl === a11ySpeechCurrentTarget) return;

    clearTimeout(a11ySpeechDebounceTimer);
    a11ySpeechDebounceTimer = setTimeout(function() {
        const text = readableEl.innerText || readableEl.textContent;
        if (text && text.trim().length > 0) {
            a11ySpeakText(text, readableEl);
        }
    }, 120);
});

// Inicialización de preferencias al cargar la página
document.addEventListener('DOMContentLoaded', function() {
    const settings = a11yGetSettings();
    
    if (settings.cursorSize) {
        const cursorRange = document.getElementById('a11y-cursor-range');
        if (cursorRange) cursorRange.value = settings.cursorSize;
        a11ySetCursorSize(settings.cursorSize);
    }
    if (settings.fontSize) {
        a11ySetFontSize(settings.fontSize);
    }
    if (settings.fontFamily) {
        a11ySetFontFamily(settings.fontFamily);
    }
    if (settings.readingMask) {
        a11yToggleReadingMask(true);
    }
    if (settings.magnifier) {
        a11yToggleMagnifier(true);
    }
    if (settings.speech) {
        a11yToggleSpeech(true);
    }
    if (settings.highlightLinks) {
        a11yToggleHighlightLinks(true);
    }
    if (settings.contrast) {
        a11ySetContrast(settings.contrast);
    }
    if (settings.saturation) {
        a11ySetSaturation(settings.saturation);
    }
    if (settings.grayscale) {
        a11yToggleGrayscale(true);
    }
    if (settings.darkMode) {
        a11yToggleDarkMode(true);
    }

    a11yApplyVisualFilters();
    a11yUpdateBadgeState();
});

// Cerrar panel al hacer clic fuera del widget
document.addEventListener('click', function(e) {
    const widget = document.getElementById('cpl-a11y-widget');
    const panel = document.getElementById('cpl-a11y-panel');
    if (widget && panel && !widget.contains(e.target) && !panel.classList.contains('hidden')) {
        panel.classList.add('hidden');
        panel.classList.remove('flex');
    }
});
</script>
