<?php
require_once dirname(__DIR__, 3) . '/config/basePath.php';
require_once dirname(__DIR__, 3) . '/core/db.php';

$pdo = DB::connect();

$pageTitle = 'Organigrama';
$pageDescription = 'Organigrama del Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque.';

$extraCss = ['assets/css/organigrama.css?v=' . time()];

$key_cat  = 'institucional';
$key_sub  = 'organizacion';
$key_page = 'organigrama';

/* ============================================================
   OBTENER IMAGEN DEL ORGANIGRAMA DESDE PUBLICACION
   pub_tc_id = 12 -> Organigrama
   ============================================================ */

$projectRoot = dirname(__DIR__, 3);
$organigramaImg = null;

try {
    $stmt = $pdo->prepare("
        SELECT 
            p.pub_id,
            p.pub_titulo,
            p.pub_tc_id,
            p.pub_estado,

            pm.pm_pub_id,
            pm.pm_med_id,

            m.med_id,
            m.med_nombre,
            m.med_tipo,
            m.med_mime,
            m.med_tamanio,
            m.med_ruta
        FROM publicacion p
        INNER JOIN publicacion_multimedia pm 
            ON pm.pm_pub_id = p.pub_id
        INNER JOIN multimedia m 
            ON m.med_id = pm.pm_med_id
        WHERE p.pub_tc_id = 12
          AND p.pub_estado = 'publicado'
          AND m.med_tipo = 'img'
        ORDER BY p.pub_id DESC
        LIMIT 1
    ");

    $stmt->execute();
    $imagen = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!empty($imagen['med_ruta'])) {
        $rutaBD = trim($imagen['med_ruta']);

        if (preg_match('/^https?:\/\//i', $rutaBD)) {
            $organigramaImg = $rutaBD;
        } else {
            // Remover el prefijo 'portal_cpl_1' si viene en la base de datos
            $rutaLimpia = preg_replace('/^\/?portal_cpl_1\//i', '', $rutaBD);
            $rutaLimpia = ltrim($rutaLimpia, '/');
            
            $rutaFisica = $projectRoot . '/' . $rutaLimpia;

            if (file_exists($rutaFisica)) {
                $organigramaImg = rtrim($basePath, '/') . '/' . $rutaLimpia;
            }
        }
    }

} catch (PDOException $e) {
    $organigramaImg = null;
}
?>
<!DOCTYPE html>
<html lang="es">

<?php include dirname(__DIR__, 3) . '/includes/public/head.php'; ?>

<body>

<?php include dirname(__DIR__, 3) . '/includes/public/header.php'; ?>

<main class="container mx-auto py-4 px-4 md:px-12 min-h-screen">

    <?php include dirname(__DIR__, 3) . '/includes/public/breadcrumbs.php'; ?>

    <section class="org-section reveal-on-scroll">

        <h1 class="text-3xl font-bold mb-4">Organigrama</h1>
        <p class="org-section-subtitle">
            Organización del Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque
        </p>

        <div class="org-panel">
            <div class="org-image-wrap">
                <?php if (!empty($organigramaImg)): ?>
                    <img
                        src="<?= htmlspecialchars($organigramaImg, ENT_QUOTES, 'UTF-8'); ?>"
                        alt="Organigrama estructural del Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque"
                        class="org-image">
                <?php else: ?>
                    <p class="org-empty-message" style="text-align: center; padding: 2rem; color: #666;">
                        No hay organigrama registrado actualmente.
                    </p>
                <?php endif; ?>
            </div>
        </div>

    </section>

</main>

<?php include dirname(__DIR__, 3) . '/includes/public/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const items = document.querySelectorAll('.reveal-on-scroll');

    if (!('IntersectionObserver' in window)) {
        items.forEach(item => item.classList.add('is-visible'));
    } else {
        const observer = new IntersectionObserver(entries => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                }
            });
        }, { threshold: 0.12 });

        items.forEach(item => observer.observe(item));
    }
});
</script>

</body>
</html>
