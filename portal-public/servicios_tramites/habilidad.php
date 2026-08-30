<?php
// Incluir configuración centralizada de rutas base
require_once dirname(__DIR__, 2) . '/config/basePath.php'; 
$key_cat = 'servicios';             // Nivel 1
$key_sub  = 'centro_tramites';      // Nivel 2
$key_page = 'habilidad';            // Nivel 3 
?>
<!DOCTYPE html>
<html lang="es">

<?php 
// Variables para el head
$pageTitle = 'Certificados de Habilidad';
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

        <section>
            <h1 class="text-3xl font-bold mb-4">Trámite de certificado de habilidad</h1>
            <p class="mb-8 text-gray-600">Trámite y requisitos para certificados de habilidad profesional</p>

            <div class="bg-gray-50 rounded-[20px] rounded-b-none overflow-hidden flex flex-col md:flex-row mb-12 border-[3px]">
                <!-- IMAGEN  -->
                <div class="md:col-span-4 lg:col-span-3">
                    <img 
                        src="../../assets/img/Certificado_Habilidad.jpg" 
                        alt="Certificado de habilidad" 
                        class="w-64 h-full object-cover object-[86%]"
                    />
                </div>
                <!-- CONTENIDO  -->
                <div class="flex-1 p-6 md:p-8 flex flex-col relative">
                    <h2 class="text-2xl font-bold mb-4 text-gray-800">
                        ¿Qué es el certificado de habilidad?
                    </h2>
                    <p class="text-black-500 leading-relaxed mb-6 text-justify text-base">
                        El certificado de habilidad profesional es el documento oficial y público expedido por el Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque que acredita formalmente que un miembro de la orden se encuentra apto y facultado legalmente para el ejercicio de la profesión periodística. Su función principal es dar fe ante la sociedad, las instituciones públicas y las empresas privadas de que el colegiado no sólo posee el título profesional requerido, sino que también cumple estrictamente con los deberes estatutarios, se encuentra al día en sus aportaciones económicas y no registra sanciones éticas o disciplinarias vigentes que le impidan desarrollar su labor.
                        <th></th>En el marco del Ordenamiento Jurídico Peruano, este documento adquiere una relevancia crítica, especialmente para aquellos profesionales que desean vincularse laboralmente con el Estado a través de diversas modalidades de contratación, como el régimen CAS o la locación de servicios, donde la presentación de la constancia de habilidad vigente es un requisito indispensable para la firma del contrato y el cobro de honorarios. Asimismo, el certificado actúa como un respaldo de calidad y ética para el público, garantizando que el periodista está sujeto a la vigilancia de su colegio profesional, lo cual fortalece la credibilidad de la información y los contenidos producidos bajo su firma.
                    </p>
                </div>
            </div>

            <div class="bg-[#8B0000] p-8 md:p-10 mb-8 w-full shadow-inner"> 
                <h2 class="text-center text-white text-xl md:text-2xl font-bold mb-5 uppercase tracking-wide">
                    Pasos para obtener tu certificado de habilidad
                </h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    
                    <div class="bg-[#1f1f1f] p-6 flex items-start shadow-lg">
                        <div class="flex flex-col items-center mr-4 shrink-0">
                            <span class="text-white text-[38px] leading-none font-light mb-2">1</span>
                            <div class="w-6 h-14 bg-[#FFC107]"></div>
                        </div>
                        <p class="text-gray-200 text-[23px] leading-snug pt-2">Mantener al día el pago de las cuotas ordinarias y extraordinarias</p>
                    </div>

                    <div class="bg-[#1f1f1f] p-6 flex items-start shadow-lg">
                        <div class="flex flex-col items-center mr-4 shrink-0">
                            <span class="text-white text-[38px] leading-none font-light mb-2">2</span>
                            <div class="w-6 h-14 bg-[#FFC107]"></div>
                        </div>
                        <p class="text-gray-200 text-[23px] leading-snug pt-2">Realizar el pago de S/ 20.00 por concepto de derecho de emisión de la constancia</p>
                    </div>

                    <div class="bg-[#1f1f1f] p-6 flex items-start shadow-lg">
                        <div class="flex flex-col items-center mr-4 shrink-0">
                            <span class="text-white text-[38px] leading-none font-light mb-2">3</span>
                            <div class="w-6 h-14 bg-[#FFC107]"></div>
                        </div>
                        <p class="text-gray-200 text-[23px] leading-snug pt-2">Solicitar el Certificado de Habilidad en la Secretaría del Colegio</p>
                    </div>

                    <div class="bg-[#1f1f1f] p-6 flex items-start shadow-lg">
                        <div class="flex flex-col items-center mr-4 shrink-0">
                            <span class="text-white text-[38px] leading-none font-light mb-2">4</span>
                            <div class="w-6 h-14 bg-[#FFC107]"></div>
                        </div>
                        <p class="text-gray-200 text-[23px] leading-snug pt-2">Recoger el certificado, el cual será emitido en un plazo máximo de 24 horas, previa verificación de los requisitos</p>
                    </div>

                </div>
            </div>
            
            <!-- Activar el botón de habilidad -->
            <!-- <div class="mb-12">
                                    <?php
                    $icon = $basePath . '/assets/img/click_manito.svg';
                    $slot = 'Solicita tu certificado de habilidad aquí';
                    $href = $basePath . '/login.php';
                    $bgColor = '#1A1A1A';
                    $textColor = '#F9FAFB';
                    $borderColor = '#1A1A1A';
                    $hoverBgColor = '#F9FAFB';
                    $hoverTextColor = '#1A1A1A';
                    $iconColor = '#F9FAFB';
                    $iconHoverColor = '#1A1A1A';

                    $tag = 'a';
                    $extraClass = 'w-full justify-center font-bold';

                    include dirname(__DIR__, 2) . '/includes/public/components/boton-principal.php';
                    ?>
            </div> -->

        </section>
    </main>

    <!-- ==================== FOOTER ==================== -->
    <?php include dirname(__DIR__, 2) . '/includes/public/footer.php'; ?>

</body>
</html>
