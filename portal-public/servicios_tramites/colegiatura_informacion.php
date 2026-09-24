<?php
// Incluir configuración centralizada de rutas base
require_once dirname(__DIR__, 2) . '/config/basePath.php';
require_once dirname(__DIR__, 2) . '/core/db.php';

$key_cat = 'servicios';             // Nivel 1
$key_sub  = 'centro_tramites';      // Nivel 2
$key_page = 'colegiatura';            // Nivel 3 

// Sirve para redireccionar el home. Cuando quiera activar, hay que quitar o comentar esa linea
// header('Location: ' . BASE_PATH . '/portal-public/home/ambiente.php');

$pdo = DB::connect();
$listaImagenes = [];
try {
    $sql = "SELECT m.med_ruta
            FROM multimedia m
            INNER JOIN publicacion_multimedia pm ON pm.pm_med_id = m.med_id
            INNER JOIN publicacion p ON p.pub_id = pm.pm_pub_id
            INNER JOIN publicacion_etiqueta pe ON pe.pe_pub_id = p.pub_id
            INNER JOIN etiqueta e ON e.eti_id = pe.pe_eti_id
            WHERE LOWER(e.eti_nombre) = 'requisitos'
              AND p.pub_estado = 'publicado'
              AND m.med_tipo = 'img'
            ORDER BY p.pub_id DESC, m.med_id ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $ruta = trim($row['med_ruta']);
        if ($ruta !== '') {
            if (preg_match('/^https?:\/\//i', $ruta)) {
                $listaImagenes[] = $ruta;
            } else {
                if (str_starts_with($ruta, BASE_PATH . '/')) {
                    $listaImagenes[] = $ruta;
                } else {
                    $listaImagenes[] = BASE_PATH . '/' . ltrim($ruta, '/');
                }
            }
        }
    }
} catch (PDOException $e) {
    error_log("Error al obtener imágenes del carrusel de requisitos: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">

<?php 
// Variables para el head
$pageTitle = 'Colegiatura e Información';
$pageDescription = 'Información sobre certificados de habilidad profesional del Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque.';

include dirname(__DIR__, 2) . '/includes/public/head.php'; 
?>

<body>

    <!-- ==================== HEADER ==================== -->
    <?php include dirname(__DIR__, 2) . '/includes/public/header.php'; ?>
    
    <!-- ==================== MAIN CONTENT ==================== -->
    <main class="container mx-auto py-4 px-4 md:px-12 min-h-screen">
        <!-- ==================== BREADCRUMB ==================== -->
        <?php 
            # Estas variables deben estar acorde a lo puesto en el config/routes.php
            # según el menú y el submenú al que corresponde la página
           

            include dirname(__DIR__, 2) . '/includes/public/breadcrumbs.php';
        ?> 

        <!-- ==================== CONTENIDO ==================== -->

        <section class="mb-10">

            <h1 class="text-3xl font-bold mb-4">Requisitos para trámite de colegiatura</h1>
            <p class="text-[15px] text-black-500 mb-10 leading-relaxed w-full">
                El trámite de colegiatura es el proceso formal y administrativo mediante el cual un profesional titulado se inscribe y afilia a su respectivo Colegio Profesional. Este procedimiento es un requisito fundamental que otorga la autorización legal, el respaldo institucional y la habilitación necesaria para ejercer la profesión, garantizando a la sociedad que el colegiado cumple con los más altos estándares éticos, académicos y legales. Estos son los requsitos:
            </p>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

                <div class="lg:col-span-7 bg-[#E5E5E5] rounded-[4px] relative flex items-center justify-center p-8 min-h-[450px]">
                    <?php if (!empty($listaImagenes)): ?>
                        <?php if (count($listaImagenes) > 1): ?>
                            <button id="btnAnterior" class="absolute left-6 text-red-600 hover:text-red-800 transition-colors">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"></path></svg>
                            </button>
                        <?php endif; ?>
                        
                        <img id="imagenCarrusel" src="<?php echo htmlspecialchars($listaImagenes[0]); ?>" alt="Afiche Colegiatura" class="max-h-[380px] object-contain shadow-md bg-white">
                        
                        <?php if (count($listaImagenes) > 1): ?>
                            <button id="btnSiguiente" class="absolute right-6 text-red-600 hover:text-red-800 transition-colors">
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path></svg>
                            </button>
                        <?php endif; ?>
                    <?php else: ?>
                        <p class="text-gray-500 font-medium">No hay imágenes de requisitos disponibles.</p>
                    <?php endif; ?>
                </div>

                <div class="lg:col-span-5 flex flex-col gap-6">
                    <div class="border-[1.5px] border-[#D4AF37] rounded-xl p-[110px] flex flex-col items-center justify-center text-center bg-white shadow-sm">
                    
                    <h2 class="text-[26px] font-bold text-black mb-4 leading-tight">
                        ¿Ya tienes toda la<br>documentación para<br>colegiarte?
                    </h2>
                    
                    <p class="text-[15px] text-gray-500 mb-8 leading-relaxed">
                        A continuación da click al botón y<br>completa todo el formulario
                    </p>
                    
                    <?php
                    $icon = $basePath . '/assets/img/click_manito.svg';
                    $slot = 'Ir a colegiarme';
                    $tag = 'a';
                    $href = 'colegiatura_formulario.php';
                    $bgColor = '#D60000';
                    $textColor = '#FFFFFF';
                    $borderColor = '#D60000';
                    $hoverBgColor = '#FFFFFF';
                    $hoverTextColor = '#D60000';
                    $iconColor = '#FFFFFF';
                    $iconHoverColor = '#D60000';
                    $extraClass = 'h-[30px] px-6 py-0 text-[13px] font-medium';

                    include dirname(__DIR__, 2) . '/includes/public/components/boton-principal.php';
                    ?>

                    </div>

                    
                </div>

            </div>

        </section>
    </main>

    <script>
        document.addEventListener("DOMContentLoaded", () => {
            
            // 1. Capturamos los elementos del HTML
            const btnAnterior = document.getElementById('btnAnterior');
            const btnSiguiente = document.getElementById('btnSiguiente');
            const imagenCarrusel = document.getElementById('imagenCarrusel');

            // 2. Tu lista de imágenes obtenida dinámicamente de la base de datos
            const listaImagenes = <?php echo json_encode($listaImagenes); ?>;

            // 3. Variable para saber en qué imagen estamos
            let indiceActual = 0;

            // 4. Función que cambia la imagen en la pantalla
            function actualizarImagen() {
                if (listaImagenes.length === 0) return;
                // Esperamos un instante pequeñito y cambiamos la fuente de la imagen
                setTimeout(() => {
                    imagenCarrusel.src = listaImagenes[indiceActual];
                }, 150); 
            }

            // 5. ¿Qué pasa al hacer clic en "Siguiente"?
            if (btnSiguiente) {
                btnSiguiente.addEventListener('click', () => {
                    if (listaImagenes.length === 0) return;
                    indiceActual++; // Sumamos 1 al índice
                    
                    // Si llegamos al final de la lista, volvemos a empezar en la 0
                    if (indiceActual >= listaImagenes.length) {
                        indiceActual = 0;
                    }
                    actualizarImagen();
                });
            }

            // 6. ¿Qué pasa al hacer clic en "Anterior"?
            if (btnAnterior) {
                btnAnterior.addEventListener('click', () => {
                    if (listaImagenes.length === 0) return;
                    indiceActual--; // Restamos 1 al índice
                    
                    // Si retrocedemos más allá de la primera, vamos a la última imagen
                    if (indiceActual < 0) {
                        indiceActual = listaImagenes.length - 1;
                    }
                    actualizarImagen();
                });
            }
            
        });
    </script>

    <!-- ==================== FOOTER ==================== -->
    <?php include dirname(__DIR__, 2) . '/includes/public/footer.php'; ?>

</body>
</html>
