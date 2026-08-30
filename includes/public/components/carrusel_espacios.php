<?php
/**
 * Componente: Carrusel de Espacios
 * Espera recibir una variable $lista_espacios (Array)
 */

// Si no le pasan datos, inicializa un array vacío para que no falle
if (!isset($lista_espacios)) {
    $lista_espacios = [];
}
?>

<div class="bg-gray-100 rounded-3xl p-6 md:p-10 mb-16">
    <!-- <h2 class="text-[24px] font-bold text-[#201E1F] mb-6">Alquiler de auditorio y espacios</h2> -->

    <div class="flex items-center gap-2 md:gap-4 carrusel-wrapper">
        
        <button class="btn-prev text-[#ED1925] hover:text-red-800 transition text-2xl flex-shrink-0 p-2">
            <i class="fas fa-chevron-left"></i>
        </button>

        <div class="overflow-hidden w-full py-2">
            <div class="carousel-track flex transition-transform duration-500 ease-out -mx-3">
                
                <?php foreach ($lista_espacios as $espacio): ?>
                    <div class="w-full md:w-1/3 flex-shrink-0 px-3">
                        <div class="bg-white rounded-[20px] border border-gray-200 overflow-hidden flex flex-col shadow-sm hover:shadow-md transition duration-300 h-full">
                            
                            <img src="<?php echo $basePath . $espacio['ruta_imagen']; ?>" 
                                 alt="<?php echo $espacio['nombre']; ?>" 
                                 class="w-full h-48 object-cover <?php echo !$espacio['estado'] ? 'opacity-60 grayscale' : ''; ?>">
                            
                            <div class="p-4 flex-1 flex flex-col justify-between gap-[10px]">
                                <h3 class="text-[14px] font-bold text-[#201E1F] leading-snug">
                                    <?php echo $espacio['nombre']; ?>
                                </h3>
                                
                                <!-- <div class="flex justify-end mt-2">
                                    <?php if ($espacio['estado']): ?>
                                        <a href="#" class="bg-[#ED1925] text-white text-[13px] font-normal px-4 py-2 rounded-lg hover:bg-red-700 transition flex items-center gap-2">
                                            <i class="far fa-hand-pointer"></i> Reservar ahora
                                        </a>
                                    <?php else: ?>
                                        <span class="bg-gray-300 text-gray-600 text-[13px] font-normal px-4 py-2 rounded-lg flex items-center gap-2 cursor-not-allowed">
                                            <i class="fas fa-lock"></i> No disponible
                                        </span>
                                    <?php endif; ?>
                                </div> -->
                            </div>

                        </div>
                    </div>
                <?php endforeach; ?>

            </div>
        </div>

        <button class="btn-next text-[#ED1925] hover:text-red-800 transition text-2xl flex-shrink-0 p-2">
            <i class="fas fa-chevron-right"></i>
        </button>
        
    </div>
</div>
<script src="<?php echo $basePath; ?>/assets/js/jquery-4.0.0.min.js"></script>
<script>
    $(document).ready(function() {
        // Usamos clases en lugar de IDs por si decides poner 2 carruseles en la misma página
        $('.carrusel-wrapper').each(function() {
            const $wrapper = $(this);
            const $track = $wrapper.find('.carousel-track');
            const itemsCount = $track.children().length; 
            let index = 0;

            function updateCarousel() {
                const isMobile = $(window).width() < 768;
                const visibleItems = isMobile ? 1 : 3;
                const maxIndex = Math.max(0, itemsCount - visibleItems);

                if (index > maxIndex) index = maxIndex;

                const itemWidth = isMobile ? 100 : 33.3333;
                $track.css('transform', `translateX(-${index * itemWidth}%)`);
            }

            $wrapper.find('.btn-next').on('click', function() {
                const isMobile = $(window).width() < 768;
                const visibleItems = isMobile ? 1 : 3;
                const maxIndex = Math.max(0, itemsCount - visibleItems);

                if (index >= maxIndex) {
                    index = 0; 
                } else {
                    index++;
                }
                updateCarousel();
            });

            $wrapper.find('.btn-prev').on('click', function() {
                const isMobile = $(window).width() < 768;
                const visibleItems = isMobile ? 1 : 3;
                const maxIndex = Math.max(0, itemsCount - visibleItems);

                if (index <= 0) {
                    index = maxIndex; 
                } else {
                    index--;
                }
                updateCarousel();
            });

            $(window).on('resize', updateCarousel);
        });
    });
</script>