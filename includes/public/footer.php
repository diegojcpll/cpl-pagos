<?php

/**
 * Footer Component - Portal Público CPL
 * Incluye: Información institucional, links, contacto, redes sociales
 * 
 * Uso: <?php include __DIR__ . '/footer.php'; ?>
 */

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../config/routes.php';
require_once __DIR__ . '/../../config/portal_config.php';

if (!isset($basePath)) {
    $basePath = defined('BASE_PATH') ? BASE_PATH : '';
}

if (!function_exists('getSocialIconClass')) {
    function getSocialIconClass($nombre) {
        $map = [
            'facebook' => 'fab fa-facebook-f',
            'twitter' => 'fab fa-twitter',
            'instagram' => 'fab fa-instagram',
            'tiktok' => 'fab fa-tiktok',
            'youtube' => 'fab fa-youtube',
            'linkedin' => 'fab fa-linkedin-in',
            'whatsapp' => 'fab fa-whatsapp',
            'telegram' => 'fab fa-telegram-plane',
            'pinterest' => 'fab fa-pinterest',
            'github' => 'fab fa-github',
            'email' => 'fas fa-envelope'
        ];
        $key = mb_strtolower(trim($nombre));
        return $map[$key] ?? '';
    }
}

$portalConfig = getPortalConfig();
$contacto = $portalConfig['contacto'] ?? [];
$footerRedes = $headerRedes ?? ($portalConfig['redes'] ?? []);
$footerLogo = !empty($contacto['cdl_logo_principal']) ? rtrim($basePath, '/') . '/' . ltrim($contacto['cdl_logo_principal'], '/') : $basePath . '/assets/img/logo-cpl.png';
$footerDireccion = $contacto['cdl_direccion_fiscal'] ?? 'Jirón Cristobal Colón, N°643 Chiclayo – Perú';
$footerEmail = $contacto['cdl_email'] ?? 'colegioperiodistaslambayeque@gmail.com';
$footerTelefono = $contacto['cdl_telefono'] ?? '074-228661';
$footerCelular = $contacto['cdl_celular'] ?? '(+51) 966 144 357';
$footerHorario = $contacto['cdl_horario_atencion'] ?? 'Lunes a viernes de 09:00 a.m. a 06:00 p.m.';
$footerPages = [
     [
        'label' => 'Galería de Decanos',
        'url' => $SITEMAP['servicios']['sub']['consejo']['pages']['buscador']['url'] ?? $basePath . '/portal-public/institucional/decanos/ambiente.php',
    ],
    [
        'label' => 'Consejo Directivo',
        'url' => $SITEMAP['servicios']['sub']['consejo']['pages']['buscador']['url'] ?? $basePath . '/portal-public/institucional/directiva/ambiente.php',
    ],
    [
        'label' => 'Comisiones',
        'url' => $SITEMAP['institucional']['sub']['comisiones']['pages']['especialidades']['url'] ?? $basePath . '/portal-public/institucional/comisiones/ambiente.php',
    ],
    [
        'label' => 'Transparencia',
        'url' => $SITEMAP['institucional']['sub']['transparencia']['pages']['estatutos']['url'] ?? $basePath . '/portal-public/institucional/transparencia/estatutos.php',
    ],
    /*[
        'label' => 'Mesa de Partes Virtual',
        'url' => $SITEMAP['servicios']['sub']['mesa_partes']['pages']['index']['url'] ?? $basePath . '/portal-public/servicios_tramites/mesa_partes.php',
    ],
    [
        'label' => 'Centro de Trámites',
        'url' => $SITEMAP['servicios']['sub']['centro_tramites']['pages']['colegiatura']['url'] ?? $basePath . '/portal-public/servicios_tramites/colegiatura_informacion.php',
    ],*/
   
    [
        'label' => 'Servicios Adicionales',
        'url' => $SITEMAP['servicios']['sub']['adicionales']['pages']['alquiler']['url'] ?? $basePath . '/portal-public/servicios_tramites/alquiler.php',
    ],
];
?>

<?php include __DIR__ . '/components/widget-accesibilidad.php'; ?>

<!-- Footer -->
<footer class="footer" id="footer">
    <div class="footer__main">
        <div class="container">
            <div class="footer__grid">

                <!-- Logo Section -->
                <div class="footer__logo-section" id="footerLogoSection">
                    <img src="<?php echo htmlspecialchars($footerLogo); ?>" alt="Logo CPL Lambayeque" class="footer__logo">
                </div>

                <!-- Páginas más visitadas -->
                <div class="footer__col" id="footerPages">
                    <h4 class="footer__col-title">Páginas más visitadas</h4>
                    <?php foreach ($footerPages as $footerPage): ?>
                        <a href="<?php echo htmlspecialchars($footerPage['url'], ENT_QUOTES, 'UTF-8'); ?>" class="footer__link"><?php echo htmlspecialchars($footerPage['label'], ENT_QUOTES, 'UTF-8'); ?></a>
                    <?php endforeach; ?>
                </div>

                <!-- Ubicación y Contacto -->
                <div class="footer__col" id="footerContact">
                    <h4 class="footer__col-title">Ubícanos</h4>
                    <div class="footer__contact-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <span><?php echo htmlspecialchars($footerDireccion); ?></span>
                    </div>

                    <h4 class="footer__col-title footer__col-title--contact">Contacto</h4>
                    <div class="footer__contact-item">
                        <i class="fas fa-envelope"></i>
                        <span><?php echo htmlspecialchars($footerEmail); ?></span>
                    </div>
                    <div class="footer__contact-item">
                        <i class="fas fa-phone-alt"></i>
                        <span><?php echo htmlspecialchars($footerTelefono); ?></span>
                    </div>
                    <div class="footer__contact-item">
                        <i class="fas fa-mobile-alt"></i>
                        <span><?php echo htmlspecialchars($footerCelular); ?></span>
                    </div>
                </div>

                <!-- Redes y Horario -->
                <div class="footer__col" id="footerSocial">
                    <h4 class="footer__col-title">Síguenos en</h4>
                    <div class="footer__social">
                        <?php if (!empty($footerRedes)): ?>
                            <?php foreach ($footerRedes as $red): ?>
                                <?php
                                    $iconPath = !empty($red['icono_ruta']) ? rtrim($basePath, '/') . '/' . ltrim($red['icono_ruta'], '/') : '';
                                    $iconClass = getSocialIconClass($red['nombre'] ?? '');
                                ?>
                                <a href="<?php echo htmlspecialchars($red['cdlrs_enlace'] ?? '#'); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo htmlspecialchars($red['nombre'] ?? 'Red social'); ?>" title="<?php echo htmlspecialchars($red['nombre'] ?? ''); ?>">
                                    <?php if (!empty($iconPath)): ?>
                                        <img src="<?php echo htmlspecialchars($iconPath); ?>" alt="<?php echo htmlspecialchars($red['nombre'] ?? 'Icono'); ?>" class="h-6 w-6 object-contain">
                                    <?php elseif (!empty($iconClass)): ?>
                                        <i class="<?php echo htmlspecialchars($iconClass); ?> text-[18px]"></i>
                                    <?php else: ?>
                                        <span class="text-[14px] font-semibold"><?php echo htmlspecialchars($red['nombre'] ?? 'Red'); ?></span>
                                    <?php endif; ?>
                                </a>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                            <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                            <a href="#" aria-label="TikTok"><i class="fab fa-tiktok"></i></a>
                        <?php endif; ?>
                    </div>

                    <h4 class="footer__col-title">Horario de Atención</h4>
                    <div class="footer__schedule">
                        <i class="far fa-clock"></i>
                        <span><?php echo htmlspecialchars($footerHorario); ?></span>
                    </div>
                    
                    <!--
                    <div class="footer__reclamaciones">
                        <a href="#" id="libroReclamaciones">
                            <img src="<?php echo $basePath; ?>/assets/img/libro-reclamaciones.png" alt="Libro de Reclamaciones Digital">
                        </a>
                    </div>-->
                </div>

            </div>
        </div>
    </div>

    <!-- Bottom bar -->
    <div class="footer__bottom">
        <div class="container">
            <!--
            <a target="_blank" href="/manuales_de_usuario/manual_de_usuario_portal_public.mp4" id="footerPoliticas">Guía rápida de uso del portal</a>
            -->
            <span>&copy; <?php echo date('Y'); ?> Todos los derechos reservados</span>
            <span>Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque</span>
        </div>
    </div>
</footer>
