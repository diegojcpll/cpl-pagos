<?php
// Incluir configuración centralizada de rutas base
require_once dirname(__DIR__, 2) . '/config/basePath.php'; 
require_once dirname(__DIR__, 2) . '/core/db.php';
$pdo = DB::connect(); 
$key_cat = 'servicios';             // Nivel 1
$key_sub  = 'adicionales';          // Nivel 2
$key_page = 'alquiler';             // Nivel 3 
?>
<!DOCTYPE html>
<html lang="es">

<?php 
// Variables para el head
$pageTitle = 'Alquiler de Auditorio y Espacios';
$pageDescription = 'Información sobre alquiler de auditorio y espacios del Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque.';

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

        <section>
            <h1 class="text-3xl font-bold mb-4">Alquiler de espacios</h1>
            <p class="mb-8 text-gray-600">Ponte en contacto con nosotros y alquila tu espacio para tus eventos</p>

            <!-- AUDITORIOS -->
            <?php 
                // 1. Llamamos a la conexión de la BD
                require_once dirname(__DIR__, 2) . '/core/db.php';

                // 2. Ejecutamos la consulta para traer los ambientes
                try {
                    $stmt = $pdo->query("SELECT nombre, ruta_imagen, estado FROM Ambiente");
                    // Obtenemos los resultados como un arreglo asociativo igual al que tenías
                    $lista_espacios = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (Exception $e) {
                    // Si falla la BD, inicializamos el arreglo vacío para que la página no colapse
                    $lista_espacios = [];
                    echo "<p class='text-red-500'>Error al cargar los espacios: " . $e->getMessage() . "</p>";
                }

                // 3. TRAER DATOS GENERALES DEL COLEGIO
                $datos_colegio = [
                    'razon_social' => '',
                    'telefono' => '',
                    'celular' => '',
                    'email' => '',
                    'direccion' => ''
                ];

                try {
                    $stmt = $pdo->query("SELECT cdl_razon_social_sunat, cdl_telefono, cdl_celular, cdl_email, cdl_direccion_fiscal FROM CDL_DATOS_GENERALES LIMIT 1");
                    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($resultado) {
                        $datos_colegio = [
                            'razon_social' => $resultado['cdl_razon_social_sunat'] ?? '',
                            'telefono' => $resultado['cdl_telefono'] ?? '',
                            'celular' => $resultado['cdl_celular'] ?? '',
                            'email' => $resultado['cdl_email'] ?? '',
                            'direccion' => $resultado['cdl_direccion_fiscal'] ?? ''
                        ];
                    }
                } catch (Exception $e) {
                    echo "<p class='text-red-500'>Error al cargar datos generales: " . $e->getMessage() . "</p>";
                }

                // 4. LLAMAMOS AL COMPONENTE PASÁNDOLE LOS DATOS
                include dirname(__DIR__, 2) . '/includes/public/components/carrusel_espacios.php'; 
            ?>
            

            <div class="grid grid-cols-1 gap-12 lg:gap-10 mt-8">
                
                <!-- DATOS DE CONTACTO -->
                <div>
                    <div class="flex items-center gap-4 mb-10">
                        <div class="h-0 flex-1 border-t-[2px] border-dotted border-[#ED1925]"></div>
                        <h2 class="text-[24px] font-bold text-[#201E1F]">Datos de contacto</h2>
                        <div class="h-0 flex-1 border-t-[2px] border-dotted border-[#ED1925]"></div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-y-6 gap-x-4">
                        <!-- Soporte -->
                        <?php if (!empty($datos_colegio['razon_social'])): ?>
                        <div class="flex items-center gap-4">
                            <i class="fas fa-headset text-3xl text-[#201E1F]"></i>
                            <div>
                                <p class="text-[14px] font-bold text-[#201E1F]"><?php echo htmlspecialchars($datos_colegio['razon_social']) ?></p>
                                <p class="text-[12px] text-[#686868]">Secretaría</p>
                            </div>
                        </div>
                        <?php endif; ?>
                        <!-- Teléfono -->
                        <?php if (!empty($datos_colegio['telefono'])): ?>
                        <div class="flex items-center gap-4">
                            <i class="fas fa-phone-alt text-3xl text-[#201E1F]"></i>
                            <p class="text-[14px] font-bold text-[#201E1F]"><?php echo htmlspecialchars($datos_colegio['telefono']);?></p>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Correo -->
                        <?php if (!empty($datos_colegio['email'])): ?>
                        <a href="mailto:<?php echo htmlspecialchars($datos_colegio['email']); ?>" class="flex items-center gap-4 group transition-transform duration-300 hover:-translate-y-1 cursor-pointer">
                            <i class="fas fa-envelope text-3xl text-[#201E1F] group-hover:text-[#ED1925] transition-colors"></i>
                            <p class="text-[14px] font-bold text-[#201E1F] break-all group-hover:text-[#ED1925] transition-colors"><?php echo htmlspecialchars($datos_colegio['email']); ?></p>
                        </a>
                        <?php endif; ?>
                        
                        <!-- Whatsapp -->
                        <?php if (!empty($datos_colegio['celular'])): 
                            $celular_limpio = preg_replace('/[^0-9]/', '', $datos_colegio['celular']);
                            $url_whatsapp = "https://wa.me/{$celular_limpio}?text=Hola,%20vengo%20del%20Portal%20Web%20y%20deseo%20información%20sobre%20el%20alquiler%20de%20espacios.";
                        ?>
                        <a href="<?php echo htmlspecialchars($url_whatsapp); ?>" target="_blank" rel="noopener noreferrer" class="flex items-center gap-4 group transition-transform duration-300 hover:-translate-y-1 cursor-pointer">
                            <i class="fab fa-whatsapp text-4xl text-[#25D366] group-hover:scale-110 transition-transform"></i>
                            <p class="text-[14px] font-bold text-[#201E1F] group-hover:text-[#25D366] transition-colors">

                            <?php echo " +51 " . htmlspecialchars($datos_colegio['celular']); ?>

                            </p>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- UBÍCANOS -->
                <div>
                    <div class="flex items-center gap-4 mb-10">
                        <div class="h-0 flex-1 border-t-[2px] border-dotted border-[#ED1925]"></div>
                        <h2 class="text-[24px] font-bold text-[#201E1F]">Ubícanos</h2>
                        <div class="h-0 flex-1 border-t-[2px] border-dotted border-[#ED1925]"></div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-12 items-start">

                        <div class="flex flex-col justify-center">
                            <div class="flex items-start gap-3 mb-6">
                                <i class="fas fa-map-marker-alt text-2xl text-[#ED1925] flex-shrink-0 mt-1"></i>
                                <div>
                                    <p class="text-lg font-semibold text-[#201E1F] mb-2">Dirección</p>
                                    <p class="text-[16px] text-gray-700">
                                        <?php echo htmlspecialchars($datos_colegio['direccion']); ?>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-[20px] overflow-hidden border border-gray-200 shadow-sm h-72 relative">
                            <iframe 
                                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3961.9766619887464!2d-79.83944609999999!3d-6.772694599999999!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x904cef28402981a7%3A0xe1e78d679b4d5d64!2sColegio%20de%20Periodistas%20de%20Lambayeque!5e0!3m2!1ses!2spe!4v1776038032859!5m2!1ses!2spe" 
                                class="w-full h-full" 
                                style="border:0;" 
                                allowfullscreen="" 
                                loading="lazy"
                                referrerpolicy="no-referrer-when-downgrade">
                            </iframe>
                        </div>

                    </div>
                    
                </div>

            </div>

        </section>
    </main>

    <!-- ==================== FOOTER ==================== -->
    <?php include dirname(__DIR__, 2) . '/includes/public/footer.php'; ?>

</body>
</html>