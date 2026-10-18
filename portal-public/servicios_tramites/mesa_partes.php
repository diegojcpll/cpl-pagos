<?php

// /portal-public/servicios_tramites/colegiatura_formulario.php

// Incluir configuración centralizada de rutas base
require_once dirname(__DIR__, 2) . '/config/basePath.php';
require_once dirname(__DIR__, 2) . '/core/db.php';
$pdo = DB::connect();
$key_cat = 'servicios';         // Nivel 1
$key_sub = 'mesa_partes';     // Nivel 2
$key_page = 'index';           // Nivel 3 

// Sirve para redireccionar el home. Cuando quiera activar, hay que quitar o comentar esa linea
// header('Location: ' . BASE_PATH . '/portal-public/home/index.php');

$stmt = $pdo->query("SELECT ubigeo_id, ubigeo_dep, ubigeo_prov, ubigeo_dis FROM UBIGEO");
$ubigeos = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!function_exists('renderInputPrincipal')) {
    function renderInputPrincipal(array $config): void
    {
        extract($config, EXTR_SKIP);
        include dirname(__DIR__, 2) . '/includes/public/components/input-principal.php';
    }
}

if (!function_exists('renderSelectPrincipal')) {
    function renderSelectPrincipal(array $config): void
    {
        extract($config, EXTR_SKIP);
        include dirname(__DIR__, 2) . '/includes/public/components/select-principal.php';
    }
}

if (!function_exists('renderBotonPrincipal')) {
    function renderBotonPrincipal(array $config): void
    {
        extract($config, EXTR_SKIP);
        include dirname(__DIR__, 2) . '/includes/public/components/boton-principal.php';
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<?php
// Variables para el head
$pageTitle = 'Mesa de Partes Virtual';
$pageDescription = 'Mesa de Partes Virtual del Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque. Presentación de documentos en línea.';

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
            <h1 class="text-3xl font-bold mb-4">Mesa de partes virtual</h1>
            <p class="mb-8 text-gray-600">Estimados usuarios, ponemos a su disposición este formulario, que le permitirá
                el envío de documentos a nuestra institución, de acuerdo al numeral 134.3 del artículo 134° del Téxto
                Único Ordenado de Ley del Procedimiento Administrativo General, aprobado por Decreto Supremo N°
                004-2019-JUS</p>
            <div class="bg-gray-100 py-10 border-2 border-gray-300 rounded-2xl p-6 md:p-10 shadow-md">
                <div class="w-full">
                    <form id="formMesaPartes" action="<?= $basePath; ?>/core/Insercion_datos/insert_mesapartes.php"
                        method="POST" enctype="multipart/form-data">
                        <div class="flex items-center gap-2 font-bold text-black">
                            <i class="far fa-user text-xl"></i>
                            <span>TIPO DE PERSONA:</span>
                        </div>

                        <div class="border-t border-dotted border-red-500 my-2"></div>

                        <div class="flex items-center gap-12 h-16">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <?php renderInputPrincipal([
                                    'type' => 'radio',
                                    'name' => 'per_tipo_persona',
                                    'inputValue' => 'natural',
                                    'checked' => true,
                                    'extraClass' => 'w-4 h-4 accent-blue-600',
                                ]); ?>
                                <span class="text-[14px] text-black">Natural</span>
                            </label>

                            <label class="flex items-center gap-2 cursor-pointer">
                                <?php renderInputPrincipal([
                                    'type' => 'radio',
                                    'name' => 'per_tipo_persona',
                                    'inputValue' => 'juridica',
                                    'extraClass' => 'w-4 h-4 accent-blue-600',
                                ]); ?>
                                <span class="text-[14px] text-black">Jurídica</span>
                            </label>
                        </div>

                        <div class="flex items-center gap-2 mb-2">
                            <svg class="w-6 h-6 text-black" fill="none" stroke="currentColor" stroke-width="2.2"
                                viewBox="0 0 24 24">
                                <rect x="3" y="5" width="18" height="14" rx="2" stroke-linecap="round"
                                    stroke-linejoin="round" />
                                <path d="M7 15a3 3 0 116 0M10 12a2 2 0 110-4 2 2 0 010 4zM15 9h2m-2 4h2"
                                    stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <h2 class="text-[16px] font-bold text-black uppercase tracking-wide">DATOS PERSONALES:</h2>
                        </div>
                        <hr class="border-t-[1.5px] border-dotted border-red-500 mb-8">

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-6">

                            <div>
                                <label class="block text-[13px] font-bold text-black mb-1.5">Tipo documento <span
                                        class="text-red-600">*</span></label>
                                <?php renderSelectPrincipal([
                                    'name' => 'tipo_dociden_abreviatura',
                                    'id' => 'tipo_documento',
                                    'selectedValue' => 'DNI',
                                    'options' => [
                                        ['value' => 'DNI', 'label' => 'Documento Nacional de Identidad'],
                                        ['value' => 'CE', 'label' => 'Carnet de extranjeria'],
                                        ['value' => 'RUC', 'label' => 'Registro unico de contribuyentes'],
                                        ['value' => 'PAS', 'label' => 'Pasaporte'],
                                        ['value' => 'TAM', 'label' => 'Tarjeta andina de migracion'],
                                        ['value' => 'PTP', 'label' => 'Permiso temporal de permanencia'],
                                    ],
                                    'placeholder' => 'Seleccionar',
                                    'extraClass' => 'text-gray-700 cursor-pointer',
                                    'textColor' => '#374151',
                                ]); ?>
                            </div>

                            <div class="relative">
                                <label class="block text-[13px] font-bold text-black mb-1.5">Número documento <span
                                        class="text-red-600">*</span></label>
                                <?php renderInputPrincipal([
                                    'name' => 'per_nro_dociden',
                                    'id' => 'documento',
                                    'placeholder' => '00000000',
                                    'type' => "text",
                                    'pattern' => "[0-9]*",
                                    'inputmode' => 'numeric',
                                    'extraClass' => 'input-validar text-gray-700',
                                    'textColor' => '#374151',
                                ]); ?>
                                <div
                                    class="error-msg hidden mt-3 p-4 rounded-[16px] bg-red-100 border border-red-300 flex items-center gap-3">

                                    <!-- ÍCONO -->
                                    <svg class="w-6 h-6 text-red-600 flex-shrink-0" fill="none" stroke="currentColor"
                                        stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 9v2m0 4h.01M10.29 3.86l-7.1 12.3A2 2 0 005.1 19h13.8a2 2 0 001.91-2.84l-7.1-12.3a2 2 0 00-3.42 0z" />
                                    </svg>

                                    <!-- TEXTO -->
                                    <span class="text-red-600 text-[15px] font-semibold">
                                        Este campo es obligatorio
                                    </span>
                                </div>
                            </div>

                            <script>
                                const inputDoc = document.getElementById('documento');
                                const tipoDoc = document.getElementById('tipo_documento');

                                // Largo y caracteres por tipo: salen de la base de datos (mantenimiento «Tipo de documento de identidad»).
                                <?php
                                require_once dirname(__DIR__, 2) . '/core/lib/DocumentoIdentidad.php';
                                $reglasDoc = [];
                                foreach (DocumentoIdentidad::reglas() as $r) {
                                    $reglasDoc[$r['abreviatura']] = ['min' => $r['min'], 'max' => $r['max'], 'soloNumeros' => $r['soloNumeros']];
                                }
                                ?>
                                const reglasDoc = <?= json_encode($reglasDoc, JSON_UNESCAPED_UNICODE) ?>;
                                const longitudes = Object.fromEntries(Object.entries(reglasDoc).map(([k, v]) => [k, v.max]));

                                // 🔥 CONTROL ÚNICO
                                inputDoc.addEventListener('input', function () {

                                    const tipo = tipoDoc.value;

                                    // 👉 Solo números o letras y números, según la regla del tipo
                                    const soloNumeros = reglasDoc[tipo] ? reglasDoc[tipo].soloNumeros : tipo !== 'TAM';
                                    this.value = soloNumeros ? this.value.replace(/\D/g, '') : this.value.replace(/[^A-Za-z0-9]/g, '').toUpperCase();

                                    // 👉 Limitar longitud
                                    const maxLength = longitudes[tipo];
                                    if (maxLength) {
                                        this.value = this.value.slice(0, maxLength);
                                    }
                                });

                                // 🔥 CUANDO CAMBIA EL TIPO
                                tipoDoc.addEventListener('change', function () {

                                    const tipo = this.value;
                                    const maxLength = longitudes[tipo];

                                    inputDoc.value = '';

                                    if (maxLength) {
                                        inputDoc.placeholder = '0'.repeat(maxLength);
                                        inputDoc.maxLength = maxLength;
                                    } else {
                                        inputDoc.placeholder = 'Ingrese documento';
                                        inputDoc.removeAttribute('maxLength');
                                    }
                                });
                            </script>

                            <script>
                                function actualizarLabels(tipo) {

                                    const labelPaterno = document.getElementById('label-apellido-paterno');
                                    const labelMaterno = document.getElementById('label-apellido-materno');
                                    const labelNombres = document.getElementById('label-nombres');

                                    if (tipo === 'juridica') {
                                        labelPaterno.innerHTML = 'Nombre común <span class="text-red-600">*</span>';
                                        labelMaterno.innerHTML = 'Razón social <span class="text-red-600">*</span>';
                                        labelNombres.innerHTML = 'Siglas <span class="text-red-600">*</span>';
                                    } else {
                                        labelPaterno.innerHTML = 'Apellido Paterno <span class="text-red-600">*</span>';
                                        labelMaterno.innerHTML = 'Apellido Materno <span class="text-red-600">*</span>';
                                        labelNombres.innerHTML = 'Nombres <span class="text-red-600">*</span>';
                                    }
                                }

                            </script>

                            <script>
                                const tipoPersonaRadios = document.querySelectorAll('input[name="per_tipo_persona"]');
                                const selectDocumento = document.getElementById('tipo_documento');

                                // Opciones por tipo de persona
                                const opciones = {
                                    natural: [
                                        { value: 'DNI', text: 'Documento Nacional de Identidad' },
                                        { value: 'CE', text: 'Carnet de extranjería' },
                                        { value: 'RUC', text: 'Registro único de contribuyentes' },
                                        { value: 'PAS', text: 'Pasaporte' },
                                        { value: 'TAM', text: 'Tarjeta andina de migración' },
                                        { value: 'PTP', text: 'Permiso temporal de permanencia' }
                                    ],
                                    juridica: [
                                        { value: 'RUC', text: 'Registro único de contribuyentes' }
                                    ]
                                };

                                // Función para actualizar el select
                                function actualizarTipoDocumento(tipo) {

                                    selectDocumento.innerHTML = ''; // limpiar opciones

                                    opciones[tipo].forEach(op => {

                                        const option = document.createElement('option');

                                        option.value = op.value;
                                        option.textContent = op.text;

                                        selectDocumento.appendChild(option);
                                    });

                                    // ========================================
                                    // PERSONA JURÍDICA
                                    // ========================================

                                    if (tipo === 'juridica') {

                                        // Fijar RUC
                                        selectDocumento.value = 'RUC';

                                        // 🔒 Bloquear desplegable
                                        selectDocumento.style.pointerEvents = 'none';

                                        // 🎨 Estilo visual
                                        selectDocumento.style.backgroundColor = '#f3f4f6';
                                        selectDocumento.style.cursor = 'not-allowed';

                                    }

                                    // ========================================
                                    // PERSONA NATURAL
                                    // ========================================

                                    else {

                                        // ✅ Habilitar nuevamente
                                        selectDocumento.style.pointerEvents = 'auto';

                                        // 🎨 Restaurar estilos
                                        selectDocumento.style.backgroundColor = '';
                                        selectDocumento.style.cursor = 'pointer';
                                    }

                                    // Actualizar validaciones
                                    selectDocumento.dispatchEvent(new Event('change'));
                                }

                                // Detectar cambio en radio buttons
                                tipoPersonaRadios.forEach(radio => {
                                    radio.addEventListener('change', function () {
                                        if (this.checked) {
                                            actualizarTipoDocumento(this.value);
                                            actualizarLabels(this.value);
                                            toggleGenero(this.value);
                                        }
                                    });
                                });

                                // Inicializar según el seleccionado por defecto
                                const seleccionado = document.querySelector('input[name="per_tipo_persona"]:checked').value;
                                actualizarTipoDocumento(seleccionado);
                                actualizarLabels(seleccionado);
                                toggleGenero(seleccionado);
                            </script>

                            <div class="relative">
                                <label id="label-apellido-paterno"
                                    class="block text-[13px] font-bold text-black mb-1.5">Apellido Paterno <span
                                        class="text-red-600">*</span></label>
                                <?php renderInputPrincipal([
                                    'name' => 'per_ape_paterno',
                                    'placeholder' => 'Ingrese los datos...',
                                    'extraClass' => 'input-validar',
                                ]); ?>
                                <div
                                    class="error-msg hidden mt-3 p-4 rounded-[16px] bg-red-100 border border-red-300 flex items-center gap-3">

                                    <!-- ÍCONO -->
                                    <svg class="w-6 h-6 text-red-600 flex-shrink-0" fill="none" stroke="currentColor"
                                        stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 9v2m0 4h.01M10.29 3.86l-7.1 12.3A2 2 0 005.1 19h13.8a2 2 0 001.91-2.84l-7.1-12.3a2 2 0 00-3.42 0z" />
                                    </svg>

                                    <!-- TEXTO -->
                                    <span class="text-red-600 text-[15px] font-semibold">
                                        Este campo es obligatorio
                                    </span>
                                </div>
                            </div>

                            <div class="relative">
                                <label id="label-apellido-materno"
                                    class="block text-[13px] font-bold text-black mb-1.5">Apellido Materno <span
                                        class="text-red-600">*</span></label>
                                <?php renderInputPrincipal([
                                    'name' => 'per_ape_materno',
                                    'placeholder' => 'Ingrese los datos...',
                                    'extraClass' => 'input-validar',
                                ]); ?>
                                <div
                                    class="error-msg hidden mt-3 p-4 rounded-[16px] bg-red-100 border border-red-300 flex items-center gap-3">

                                    <!-- ÍCONO -->
                                    <svg class="w-6 h-6 text-red-600 flex-shrink-0" fill="none" stroke="currentColor"
                                        stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 9v2m0 4h.01M10.29 3.86l-7.1 12.3A2 2 0 005.1 19h13.8a2 2 0 001.91-2.84l-7.1-12.3a2 2 0 00-3.42 0z" />
                                    </svg>

                                    <!-- TEXTO -->
                                    <span class="text-red-600 text-[15px] font-semibold">
                                        Este campo es obligatorio
                                    </span>
                                </div>
                            </div>

                            <div class="relative">
                                <label id="label-nombres" class="block text-[13px] font-bold text-black mb-1.5">Nombres
                                    <span class="text-red-600">*</span></label>
                                <?php renderInputPrincipal([
                                    'name' => 'per_nombres',
                                    'placeholder' => 'Ingrese los datos...',
                                    'extraClass' => 'input-validar',
                                ]); ?>
                                <div
                                    class="error-msg hidden mt-3 p-4 rounded-[16px] bg-red-100 border border-red-300 flex items-center gap-3">

                                    <!-- ÍCONO -->
                                    <svg class="w-6 h-6 text-red-600 flex-shrink-0" fill="none" stroke="currentColor"
                                        stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 9v2m0 4h.01M10.29 3.86l-7.1 12.3A2 2 0 005.1 19h13.8a2 2 0 001.91-2.84l-7.1-12.3a2 2 0 00-3.42 0z" />
                                    </svg>

                                    <!-- TEXTO -->
                                    <span class="text-red-600 text-[15px] font-semibold">
                                        Este campo es obligatorio
                                    </span>
                                </div>
                            </div>

                            <div class="relative">
                                <label class="block text-[13px] font-bold text-black mb-1.5">Correo electrónico <span
                                        class="text-red-600">*</span></label>
                                <?php renderInputPrincipal([
                                    'type' => 'email',
                                    'name' => 'per_email',
                                    'placeholder' => 'tucorreo@gmail.com',
                                    'extraClass' => 'input-validar',
                                ]); ?>
                                <div
                                    class="error-msg hidden mt-3 p-4 rounded-[16px] bg-red-100 border border-red-300 flex items-center gap-3">

                                    <!-- ÍCONO -->
                                    <svg class="w-6 h-6 text-red-600 flex-shrink-0" fill="none" stroke="currentColor"
                                        stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 9v2m0 4h.01M10.29 3.86l-7.1 12.3A2 2 0 005.1 19h13.8a2 2 0 001.91-2.84l-7.1-12.3a2 2 0 00-3.42 0z" />
                                    </svg>

                                    <!-- TEXTO -->
                                    <span class="text-red-600 text-[15px] font-semibold">
                                        Este campo es obligatorio
                                    </span>
                                </div>
                            </div>

                            <div id="container-genero" class="relative">
                                <label class="block text-[13px] font-bold text-black mb-1.5">
                                    Género <span class="text-red-600">*</span>
                                </label>
                                <?php renderSelectPrincipal([
                                    'name' => 'per_genero',
                                    'placeholder' => 'Seleccione un género',
                                    'options' => [
                                        ['value' => 'M', 'label' => 'Masculino'],
                                        ['value' => 'F', 'label' => 'Femenino'],
                                    ],
                                    'extraClass' => 'input-validar cursor-pointer',
                                ]); ?>
                            </div>

                            <script>
                                function toggleGenero(tipo) {
                                    const generoContainer = document.getElementById('container-genero');

                                    if (tipo === 'juridica') {
                                        generoContainer.classList.add('hidden');
                                    } else {
                                        generoContainer.classList.remove('hidden');
                                    }
                                }
                            </script>

                            <div class="relative">
                                <label class="block text-[13px] font-bold text-black mb-1.5">Número de contacto <span
                                        class="text-red-600">*</span></label>
                                <?php renderInputPrincipal([
                                    'name' => 'per_telefono',
                                    'id' => 'telefono',
                                    'placeholder' => '+51984635123',
                                    'type' => 'text',
                                    'inputmode' => 'tel',
                                    'extraClass' => 'input-validar',
                                ]); ?>
                                <div
                                    class="error-msg hidden mt-3 p-4 rounded-[16px] bg-red-100 border border-red-300 flex items-center gap-3">

                                    <!-- ÍCONO -->
                                    <svg class="w-6 h-6 text-red-600 flex-shrink-0" fill="none" stroke="currentColor"
                                        stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 9v2m0 4h.01M10.29 3.86l-7.1 12.3A2 2 0 005.1 19h13.8a2 2 0 001.91-2.84l-7.1-12.3a2 2 0 00-3.42 0z" />
                                    </svg>

                                    <!-- TEXTO -->
                                    <span class="text-red-600 text-[15px] font-semibold">
                                        Este campo es obligatorio
                                    </span>
                                </div>
                            </div>

                            <script>
                                const inputTelefono = document.getElementById('telefono');

                                inputTelefono.addEventListener('input', function () {

                                    // Permitir solo números y +
                                    this.value = this.value.replace(/[^0-9+]/g, '');

                                    // Evitar más de un +
                                    const plusCount = (this.value.match(/\+/g) || []).length;

                                    if (plusCount > 1) {
                                        this.value = this.value.replace(/\+/g, '');
                                        this.value = '+' + this.value;
                                    }

                                    // El + solo puede ir al inicio
                                    if (this.value.includes('+') && this.value[0] !== '+') {
                                        this.value = this.value.replace(/\+/g, '');
                                        this.value = '+' + this.value;
                                    }
                                });
                            </script>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-x-8 gap-y-6">

                                <div>
                                    <label class="block text-[13px] font-bold text-black mb-1.5">
                                        Departamento <span class="text-red-600">*</span>
                                    </label>

                                    <?php renderSelectPrincipal([
                                        'name' => 'departamento',
                                        'id' => 'departamento',
                                        'placeholder' => 'Seleccione un departamento',
                                        'options' => [
                                            ['value' => 'amazonas', 'label' => 'AMAZONAS'],
                                            ['value' => 'ancash', 'label' => 'ANCASH'],
                                            ['value' => 'apurimac', 'label' => 'APURIMAC'],
                                            ['value' => 'arequipa', 'label' => 'AREQUIPA'],
                                            ['value' => 'ayacucho', 'label' => 'AYACUCHO'],
                                            ['value' => 'cajamarca', 'label' => 'CAJAMARCA'],
                                            ['value' => 'cusco', 'label' => 'CUSCO'],
                                            ['value' => 'huancavelica', 'label' => 'HUANCAVELICA'],
                                            ['value' => 'huanuco', 'label' => 'HUANUCO'],
                                            ['value' => 'ica', 'label' => 'ICA'],
                                            ['value' => 'junin', 'label' => 'JUNIN'],
                                            ['value' => 'la libertad', 'label' => 'LA LIBERTAD'],
                                            ['value' => 'lambayeque', 'label' => 'LAMBAYEQUE'],
                                            ['value' => 'lima', 'label' => 'LIMA'],
                                            ['value' => 'loreto', 'label' => 'LORETO'],
                                            ['value' => 'madre de dios', 'label' => 'MADRE DE DIOS'],
                                            ['value' => 'moquegua', 'label' => 'MOQUEGUA'],
                                            ['value' => 'pasco', 'label' => 'PASCO'],
                                            ['value' => 'piura', 'label' => 'PIURA'],
                                            ['value' => 'puno', 'label' => 'PUNO'],
                                            ['value' => 'san martin', 'label' => 'SAN MARTIN'],
                                            ['value' => 'tacna', 'label' => 'TACNA'],
                                            ['value' => 'tumbes', 'label' => 'TUMBES'],
                                            ['value' => 'ucayali', 'label' => 'UCAYALI'],
                                        ],
                                        'extraClass' => 'input-validar',
                                    ]); ?>
                                </div>

                                <div class="relative">
                                    <label class="block text-[13px] font-bold text-black mb-1.5">
                                        Provincia <span class="text-red-600">*</span>
                                    </label>
                                    <?php renderSelectPrincipal([
                                        'name' => 'provincia',
                                        'id' => 'provincia',
                                        'placeholder' => 'Seleccione una provincia',
                                        'extraClass' => 'input-validar',
                                    ]); ?>
                                </div>

                                <div class="relative">
                                    <label class="block text-[13px] font-bold text-black mb-1.5">
                                        Distrito <span class="text-red-600">*</span>
                                    </label>
                                    <?php renderSelectPrincipal([
                                        'name' => 'ubigeo_id',
                                        'id' => 'distrito',
                                        'placeholder' => 'Seleccione un distrito',
                                        'extraClass' => 'input-validar',
                                    ]); ?>
                                </div>
                            </div>

                            <script>
                                const ubigeos = <?php echo json_encode($ubigeos); ?>;
                            </script>

                            <script>

                                const departamentoSelect = document.getElementById('departamento');
                                const provinciaSelect = document.getElementById('provincia');
                                const distritoSelect = document.getElementById('distrito');


                                // ========================================
                                // CARGAR DEPARTAMENTOS
                                // ========================================

                                const departamentos = [...new Set(
                                    ubigeos.map(u => u.ubigeo_dep)
                                )];

                                departamentos.forEach(dep => {

                                    const option = document.createElement('option');

                                    option.value = dep;
                                    option.textContent = dep;

                                    departamentoSelect.appendChild(option);
                                });


                                // ========================================
                                // CUANDO CAMBIA DEPARTAMENTO
                                // ========================================

                                departamentoSelect.addEventListener('change', function () {

                                    const departamento = this.value;

                                    provinciaSelect.innerHTML =
                                        '<option disabled selected>Seleccione una provincia</option>';

                                    distritoSelect.innerHTML =
                                        '<option disabled selected>Seleccione un distrito</option>';

                                    const provincias = [...new Set(
                                        ubigeos
                                            .filter(u =>
                                                u.ubigeo_dep.toLowerCase() === departamento.toLowerCase()
                                            )
                                            .map(u => u.ubigeo_prov)
                                    )];

                                    provincias.forEach(prov => {

                                        const option = document.createElement('option');

                                        option.value = prov;
                                        option.textContent = prov;

                                        provinciaSelect.appendChild(option);
                                    });

                                });


                                // ========================================
                                // CUANDO CAMBIA PROVINCIA
                                // ========================================

                                provinciaSelect.addEventListener('change', function () {

                                    const provincia = this.value;
                                    const departamento = departamentoSelect.value;

                                    distritoSelect.innerHTML =
                                        '<option disabled selected>Seleccione un distrito</option>';

                                    const filtrados = ubigeos.filter(u =>
                                        u.ubigeo_dep.toLowerCase() === departamento.toLowerCase() &&
                                        u.ubigeo_prov.toLowerCase() === provincia.toLowerCase()
                                    );

                                    filtrados.forEach(u => {

                                        const option = document.createElement('option');

                                        option.value = u.ubigeo_id;
                                        option.textContent = u.ubigeo_dis;

                                        distritoSelect.appendChild(option);
                                    });

                                });

                            </script>

                            <div class="relative">
                                <label id="label-direccion"
                                    class="block text-[13px] font-bold text-black mb-1.5">Direccion <span
                                        class="text-red-600">*</span></label>
                                <?php renderInputPrincipal([
                                    'name' => 'per_direccion',
                                    'id' => 'direccion',
                                    'placeholder' => 'Calle...',
                                    'extraClass' => 'input-validar',
                                ]); ?>
                                <div
                                    class="error-msg hidden mt-3 p-4 rounded-[16px] bg-red-100 border border-red-300 flex items-center gap-3">

                                    <!-- ÍCONO -->
                                    <svg class="w-6 h-6 text-red-600 flex-shrink-0" fill="none" stroke="currentColor"
                                        stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 9v2m0 4h.01M10.29 3.86l-7.1 12.3A2 2 0 005.1 19h13.8a2 2 0 001.91-2.84l-7.1-12.3a2 2 0 00-3.42 0z" />
                                    </svg>

                                    <!-- TEXTO -->
                                    <span class="text-red-600 text-[15px] font-semibold">
                                        Este campo es obligatorio
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="mt-8">
                            <div class="flex items-center gap-2 font-bold text-black mb-2">
                                <i class="far fa-envelope text-lg"></i>
                                <h2 class="text-[16px] uppercase tracking-wide">MENSAJE:</h2>
                            </div>
                            <hr class="border-t-[1.5px] border-dotted border-red-500 mb-6">

                            <div class="space-y-4">
                                <div class="relative">
                                    <label class="block text-[13px] font-bold text-black mb-1.5">
                                        Asunto <span class="text-red-600">*</span>
                                    </label>
                                    <?php renderInputPrincipal([
                                        'name' => 'asunto',
                                        'placeholder' => 'Sobre qué trata tu consulta...',
                                        'extraClass' => 'input-validar',
                                    ]); ?>
                                    <div
                                        class="error-msg hidden mt-3 p-4 rounded-[16px] bg-red-100 border border-red-300 flex items-center gap-3">

                                        <!-- ÍCONO -->
                                        <svg class="w-6 h-6 text-red-600 flex-shrink-0" fill="none"
                                            stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M12 9v2m0 4h.01M10.29 3.86l-7.1 12.3A2 2 0 005.1 19h13.8a2 2 0 001.91-2.84l-7.1-12.3a2 2 0 00-3.42 0z" />
                                        </svg>

                                        <!-- TEXTO -->
                                        <span class="text-red-600 text-[15px] font-semibold">
                                            Este campo es obligatorio
                                        </span>
                                    </div>
                                </div>

                                <div class="relative">
                                    <label class="block text-[13px] font-bold text-black mb-1.5">
                                        Mensaje <span class="text-red-600">*</span>
                                    </label>

                                    <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-stretch">

                                        <div class="md:col-span-7">
                                            <?php renderInputPrincipal([
                                                'tag' => 'textarea',
                                                'name' => 'mensaje',
                                                'placeholder' => 'Escribe tu mensaje aquí...',
                                                'rows' => 10,
                                                'extraClass' => 'input-validar min-h-[280px] rounded-[20px] p-4 resize-none',
                                            ]); ?>
                                            <div
                                                class="error-msg hidden mt-3 p-4 rounded-[16px] bg-red-100 border border-red-300 flex items-center gap-3">

                                                <!-- ÍCONO -->
                                                <svg class="w-6 h-6 text-red-600 flex-shrink-0" fill="none"
                                                    stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M12 9v2m0 4h.01M10.29 3.86l-7.1 12.3A2 2 0 005.1 19h13.8a2 2 0 001.91-2.84l-7.1-12.3a2 2 0 00-3.42 0z" />
                                                </svg>

                                                <!-- TEXTO -->
                                                <span class="text-red-600 text-[15px] font-semibold">
                                                    Este campo es obligatorio
                                                </span>
                                            </div>
                                        </div>

                                        <script>
                                            document.addEventListener('DOMContentLoaded', function () {

                                                document.getElementById('btnEnviar').addEventListener('click', function () {

                                                    const form = document.getElementById('formMesaPartes');

                                                    let valido = true;

                                                    const campos = form.querySelectorAll('.input-validar');

                                                    campos.forEach(input => {

                                                        if (input.closest('.hidden')) return;

                                                        let valorValido = true;

                                                        // ========================================
                                                        // VALIDAR SELECTS
                                                        // ========================================

                                                        if (input.tagName === 'SELECT') {

                                                            valorValido =
                                                                input.selectedIndex !== 0 &&
                                                                input.value.trim() !== '';
                                                        }

                                                        // ========================================
                                                        // VALIDAR INPUTS/TEXTAREA
                                                        // ========================================

                                                        else {

                                                            const valor = (input.value || '').trim();

                                                            valorValido = valor !== '';
                                                        }

                                                        // ========================================
                                                        // MOSTRAR ERROR
                                                        // ========================================

                                                        if (!valorValido) {

                                                            valido = false;

                                                            input.classList.add('campo-invalido');

                                                            crearAvisoFlotante(input);

                                                        }

                                                        // ========================================
                                                        // TODO OK
                                                        // ========================================

                                                        else {

                                                            input.classList.remove('campo-invalido');

                                                            eliminarAvisoCampo(input);
                                                        }

                                                    });

                                                    if (!valido) return;

                                                    const formData = new FormData();

                                                    // 🔥 AGREGAR TODOS LOS CAMPOS MANUALMENTE
                                                    const inputs = form.querySelectorAll('input, select, textarea');

                                                    inputs.forEach(input => {

                                                        if (!input.name) return;

                                                        // 🔥 MANEJO ESPECIAL PARA RADIO
                                                        if (input.type === 'radio') {

                                                            if (input.checked) {
                                                                formData.append(input.name, input.value);
                                                            }

                                                            return;
                                                        }

                                                        // 🔥 IGNORAR FILE
                                                        if (input.type === 'file') return;

                                                        formData.append(input.name, input.value);

                                                    });

                                                    // 🔥 AGREGAR ARCHIVOS
                                                    archivosGlobales.forEach(file => {
                                                        formData.append('archivos[]', file);
                                                    });

                                                    // 🔥 LOADING
                                                    mostrarLoading();

                                                    fetch(form.action, { method: 'POST', body: formData })
                                                        .then(async res => {
                                                            const text = await res.text();
                                                            // console.log("RESPUESTA CRUDA:", text); // 👈 ¡Aquí está la verdadera respuesta!
                                                            try {
                                                                return JSON.parse(text);
                                                            } catch (e) {
                                                                throw new Error("Respuesta no es JSON válido"); // Esto rompe la promesa
                                                            }
                                                        })
                                                        .then(data => {

                                                            // console.log("DATA:", data);

                                                            ocultarLoading();

                                                            if (data.status === "ok") {

                                                                mostrarModalExito();

                                                                // limpiar formulario
                                                                form.reset();

                                                                // limpiar archivos
                                                                archivosGlobales = [];

                                                                totalSizeAccumulated = 0;

                                                                fileListContainer.innerHTML = "";

                                                                viewUpload.classList.remove('hidden');
                                                                viewList.classList.add('hidden');

                                                            }

                                                            else {

                                                                mostrarModalError(data.message);
                                                            }

                                                        })

                                                        .catch(err => {
                                                            ocultarLoading();
                                                            // console.error("ERROR FETCH:", err);
                                                            mostrarModalError("Por favor corroborar los datos ingresados"); // 👈 Este es el culpable
                                                        });

                                                });

                                            });
                                        </script>

                                        <script>
                                            document.querySelectorAll('.input-validar').forEach(campo => {

                                                const validarCampo = function () {

                                                    const valor = (campo.value || '').trim();

                                                    if (valor !== '') {
                                                        campo.classList.remove('campo-invalido');
                                                        eliminarAvisoCampo(campo);
                                                    }
                                                };

                                                campo.addEventListener('input', validarCampo);
                                                campo.addEventListener('change', validarCampo);
                                                campo.addEventListener('blur', validarCampo);

                                            });
                                        </script>

                                        <div class="md:col-span-5 flex flex-col justify-between h-[280px]">
                                            <div id="drop-zone"
                                                class="flex-1 w-full border-[2px] border-dashed border-[#2196F3] bg-white rounded-[20px] py-4 px-6 flex flex-col shadow-sm transition-all overflow-hidden mb-4">

                                                <input type="file" name="archivos[]" id="file-input" accept=".pdf"
                                                    multiple class="hidden" />

                                                <div id="view-upload"
                                                    class="flex flex-col items-center justify-center h-full cursor-pointer">
                                                    <div class="mb-2 text-[#2196F3]">
                                                        <span aria-hidden="true" class="block w-8 h-8 bg-[#2196F3]"
                                                            style="mask: url('<?= $basePath; ?>/assets/img/pointer.arrow.rays.svg') no-repeat center;
                                                                   -webkit-mask: url('<?= $basePath; ?>/assets/img/pointer.arrow.rays.svg') no-repeat center;
                                                                   mask-size: 88% 88%;
                                                                   -webkit-mask-size: 88% 88%;"></span>
                                                    </div>
                                                    <p
                                                        class="text-[#2196F3] font-bold text-[14px] leading-tight text-center">
                                                        <span
                                                            class="underline decoration-[#2196F3] underline-offset-4">Selecciona</span>
                                                        <br>o arrastra tu(s) archivo(s) PDF
                                                    </p>
                                                    
                                                </div>

                                                <div id="view-list" class="hidden flex flex-col h-full">
                                                    <div class="flex justify-between items-center mb-2">
                                                        <h3 class="font-bold text-black text-[13px]">Archivos</h3>
                                                        <?php renderBotonPrincipal([
                                                            'id' => 'btn-add-more',
                                                            'tag' => 'button',
                                                            'type' => 'button',
                                                            'slot' => '+',
                                                            'bgColor' => '#B00000',
                                                            'textColor' => '#FFFFFF',
                                                            'borderColor' => '#B00000',
                                                            'hoverBgColor' => '#FFFFFF',
                                                            'hoverTextColor' => '#B00000',
                                                            'extraClass' => 'w-8 h-8 min-w-8 justify-center p-0 text-[20px] font-bold leading-none',
                                                        ]); ?>
                                                    </div>
                                                    <div id="file-list-container"
                                                        class="space-y-2 overflow-y-auto max-h-[160px] pr-1"></div>
                                                </div>
                                            </div>

                                            <script>
                                                const dropZone = document.getElementById('drop-zone');
                                                const fileInput = document.getElementById('file-input');
                                                let archivosGlobales = [];
                                                const viewUpload = document.getElementById('view-upload');
                                                const viewList = document.getElementById('view-list');
                                                const fileListContainer = document.getElementById('file-list-container');
                                                const btnAddMore = document.getElementById('btn-add-more');

                                                let selectedFiles = [];

                                                // Función para abrir el selector de archivos
                                                const openExplorer = () => fileInput.click();

                                                // Eventos para abrir el explorador
                                                viewUpload.addEventListener('click', openExplorer);
                                                btnAddMore.addEventListener('click', (e) => {
                                                    e.stopPropagation(); // Evita conflictos
                                                    openExplorer();
                                                });

                                                // Procesar archivos cuando cambie el input
                                                fileInput.addEventListener('change', function () {
                                                    if (this.files.length > 0) {
                                                        handleFiles(this.files);
                                                        this.value = ''; // Reset para permitir re-subir el mismo archivo
                                                    }
                                                });

                                                let totalSizeAccumulated = 0;
                                                const MAX_TOTAL_SIZE_MB = 1000;
                                                const MAX_TOTAL_SIZE_BYTES = MAX_TOTAL_SIZE_MB * 1024 * 1024;

                                                function handleFiles(files) {
                                                    Array.from(files).forEach(file => {

                                                        // 🔥 VALIDAR NOMBRES DUPLICADOS
                                                        const yaExiste = archivosGlobales.some(
                                                            archivo => archivo.name.toLowerCase() === file.name.toLowerCase()
                                                        );

                                                        if (yaExiste) {
                                                            mostrarModalError(`Ya existe un archivo llamado "${file.name}".`);
                                                            return;
                                                        }

                                                        if (file.type !== "application/pdf") {
                                                            mostrarModalError(`El archivo "${file.name}" no es un PDF.`);
                                                            return;
                                                        }

                                                        if (totalSizeAccumulated + file.size > MAX_TOTAL_SIZE_BYTES) {
                                                            const disponible = ((MAX_TOTAL_SIZE_BYTES - totalSizeAccumulated) / (1024 * 1024)).toFixed(2);
                                                            mostrarModalError(`No hay espacio suficiente para "${file.name}". Espacio restante: ${disponible} MB.`);
                                                            return;
                                                        }

                                                        totalSizeAccumulated += file.size;

                                                        // ✅ GUARDAR EN ARRAY GLOBAL
                                                        archivosGlobales.push(file);

                                                        viewUpload.classList.add('hidden');
                                                        viewList.classList.remove('hidden');

                                                        const fileSizeStr = (file.size / (1024 * 1024)).toFixed(2) + ' MB';
                                                        const item = document.createElement('div');

                                                        // 🔥 IMPORTANTE: guardar nombre y tamaño
                                                        item.dataset.size = file.size;
                                                        item.dataset.name = file.name;

                                                        item.className = "file-item flex items-center justify-between bg-gray-100 p-3 rounded-xl border border-gray-200 mb-2";

                                                        item.innerHTML = `
                                                            <div class="flex items-center gap-3 overflow-hidden">
                                                                <i class="fas fa-file-pdf text-red-500"></i>
                                                                <span class="text-[13px] text-gray-800 font-medium truncate">${file.name}</span>
                                                            </div>
                                                            <div class="flex items-center gap-3">
                                                                <span class="text-[11px] text-gray-500 font-bold">${fileSizeStr}</span>
                                                                <button type="button" onclick="confirmarEliminacion(this)" class="text-gray-400 hover:text-red-600 transition-colors">
                                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                                                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                                    </svg>
                                                                </button>
                                                            </div>
                                                        `;

                                                        fileListContainer.appendChild(item);
                                                    });

                                                    // 🔥 ESTO ES CLAVE
                                                    actualizarInputFiles();
                                                }

                                                function actualizarInputFiles() {
                                                    const dataTransfer = new DataTransfer();

                                                    archivosGlobales.forEach(file => {
                                                        dataTransfer.items.add(file);
                                                    });

                                                    fileInput.files = dataTransfer.files;
                                                }

                                                function removeFile(btn) {
                                                    const item = btn.closest('.file-item');
                                                    const size = parseInt(item.dataset.size);
                                                    const name = item.dataset.name;

                                                    totalSizeAccumulated -= size;

                                                    // 🔥 ELIMINAR DEL ARRAY GLOBAL
                                                    archivosGlobales = archivosGlobales.filter(f => f.name !== name);

                                                    item.remove();

                                                    if (fileListContainer.children.length === 0) {
                                                        viewUpload.classList.remove('hidden');
                                                        viewList.classList.add('hidden');
                                                        totalSizeAccumulated = 0;
                                                    }

                                                    // 🔥 MUY IMPORTANTE
                                                    actualizarInputFiles();
                                                }

                                                // Drag and Drop
                                                dropZone.addEventListener('dragover', (e) => {
                                                    e.preventDefault();
                                                    dropZone.classList.add('bg-blue-50');
                                                });

                                                dropZone.addEventListener('dragleave', () => {
                                                    dropZone.classList.remove('bg-blue-50');
                                                });

                                                dropZone.addEventListener('drop', (e) => {
                                                    e.preventDefault();
                                                    dropZone.classList.remove('bg-blue-50');
                                                    if (e.dataTransfer.files.length > 0) {
                                                        handleFiles(e.dataTransfer.files);
                                                    }
                                                });
                                            </script>

                                            <?php renderBotonPrincipal([
                                                'icon' => $basePath . '/assets/img/paperplane.svg',
                                                'id' => 'btnEnviar',
                                                'slot' => 'Enviar',
                                                'bgColor' => '#C90000',
                                                'textColor' => '#F9FAFB',
                                                'borderColor' => '#C90000',
                                                'hoverBgColor' => '#F9FAFB',
                                                'hoverTextColor' => '#C90000',
                                                'iconColor' => '#F9FAFB',
                                                'iconHoverColor' => '#C90000',
                                                'tag' => 'button',
                                                'type' => 'button',
                                                'extraClass' => 'w-full justify-center font-bold',
                                            ]); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

        </section>
    </main>

    <!-- ==================== FOOTER ==================== -->
    <?php include dirname(__DIR__, 2) . '/includes/public/footer.php'; ?>

    <div id="floating-error" class="hidden fixed z-[9999] pointer-events-none 
           bg-[#F7E9E9] border border-[#F1CACA] 
           rounded-xl shadow-md px-4 
           opacity-0 transition-all duration-200 ease-out">

        <div class="h-full flex items-center gap-3">
            <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M12 9v4m0 4h.01M10.29 3.86l-7.5 13A2 2 0 004.5 20h15a2 2 0 001.71-3.14l-7.5-13a2 2 0 00-3.42 0z" />
            </svg>

            <span id="floating-error-text" class="text-red-600 text-sm font-medium whitespace-nowrap">
            </span>
        </div>
    </div>

    <script>
        function mostrarAvisoDebajo(campo, mensaje = 'Este campo es obligatorio') {
            const aviso = document.getElementById('floating-error');
            const texto = document.getElementById('floating-error-text');

            const rect = campo.getBoundingClientRect();

            const top = rect.bottom + window.scrollY + 8;
            const left = rect.left + window.scrollX;

            texto.textContent = mensaje;

            aviso.classList.remove('hidden');

            // POSICIÓN
            aviso.style.position = 'absolute';
            aviso.style.top = top + 'px';
            aviso.style.left = left + 'px';
            aviso.style.width = rect.width + 'px';

            // FORZAR VISIBILIDAD
            aviso.style.opacity = '1';
            aviso.style.zIndex = '9999';
        }
    </script>

    <script>
        function crearAvisoFlotante(campo, mensaje = 'Este campo es obligatorio') {

            const contenedor = campo.closest('.relative');
            if (!contenedor) return;

            // 🔥 LIMPIEZA PREVIA
            eliminarAvisoCampo(campo);

            const aviso = document.createElement('div');

            aviso.className = `
        aviso-flotante
        absolute z-[9999]
        bg-[#F7E9E9] border border-[#F1CACA]
        rounded-xl shadow-md px-4 py-2
        flex items-center gap-2
    `;

            aviso.style.top = (campo.offsetTop + campo.offsetHeight + 8) + 'px';
            aviso.style.left = campo.offsetLeft + 'px';
            aviso.style.width = campo.offsetWidth + 'px';

            aviso.innerHTML = `
                <svg class="w-5 h-5 text-red-500" fill="none" stroke="currentColor"
                    stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round"
                        d="M12 9v4m0 4h.01M10.29 3.86l-7.5 13A2 2 0 004.5 20h15a2 2 0 001.71-3.14l-7.5-13a2 2 0 00-3.42 0z" />
                </svg>
                <span class="text-red-600 text-sm font-medium">
                    ${mensaje}
                </span>
            `;

            contenedor.appendChild(aviso);

            campo._aviso = aviso;
        }
    </script>

    <script>
        function eliminarAvisoCampo(campo) {

            if (campo._aviso) {
                campo._aviso.remove();
                campo._aviso = null;
            }
        }
    </script>

    <script>
        function limpiarAvisos() {
            document.querySelectorAll('.aviso-flotante').forEach(el => el.remove());
        }
    </script>

    <div id="error-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50">
        <div class="bg-[#FFF0F0] p-6 rounded-[20px] shadow-lg max-w-sm w-full mx-4 text-center border border-red-200">

            <div class="text-red-500 mb-4 flex justify-center">
                <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z">
                    </path>
                </svg>
            </div>

            <h2 class="text-red-600 font-bold text-lg mb-2">¡Cuidado!</h2>

            <p id="error-message" class="text-gray-700 text-[14px] mb-6">
            </p>

            <?php renderBotonPrincipal([
                'id' => 'btn-close-modal',
                'tag' => 'button',
                'type' => 'button',
                'slot' => 'Entendido',
                'bgColor' => '#EF4444',
                'textColor' => '#FFFFFF',
                'borderColor' => '#EF4444',
                'hoverBgColor' => '#FFFFFF',
                'hoverTextColor' => '#EF4444',
                'extraClass' => 'w-full justify-center font-bold',
            ]); ?>
        </div>
    </div>

    <!-- MODAL ELIMINAR PDF DE LA LISTA -->
    <div id="confirm-delete-modal"
        class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50">
        <div class="bg-[#FFF0F0] p-6 rounded-[20px] shadow-lg max-w-sm w-full mx-4 text-center border border-red-300">

            <div class="text-red-500 mb-4 flex justify-center">
                <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A2 2 0 004.5 20h15a2 2 0 001.71-3.14l-7.5-13a2 2 0 00-3.42 0z" />
                </svg>
            </div>

            <h2 class="text-red-600 font-bold text-lg mb-2">¡Cuidado!</h2>
            <p class="text-red-500 text-[14px] mb-6">
                Este elemento se eliminará de forma definitiva.
            </p>

            <div class="flex justify-center gap-4">
                <?php renderBotonPrincipal([
                    'id' => 'btn-cancel-delete',
                    'tag' => 'button',
                    'type' => 'button',
                    'slot' => 'Cancelar',
                    'bgColor' => '#9CA3AF',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#9CA3AF',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#6B7280',
                    'extraClass' => 'justify-center font-semibold px-5',
                ]); ?>

                <?php renderBotonPrincipal([
                    'id' => 'btn-confirm-delete',
                    'tag' => 'button',
                    'type' => 'button',
                    'slot' => 'Eliminar',
                    'bgColor' => '#EF4444',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#EF4444',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#EF4444',
                    'extraClass' => 'justify-center font-semibold px-5',
                ]); ?>
            </div>

        </div>
    </div>

    <!-- MODAL CARGANDO -->
    <div id="loading-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50">

        <div class="bg-white w-[90%] max-w-sm rounded-2xl shadow-2xl p-6 text-center">

            <!-- Spinner -->
            <div class="flex justify-center mb-4">
                <div class="w-16 h-16 border-4 border-red-200 border-t-red-600 rounded-full animate-spin"></div>
            </div>

            <h2 class="text-xl font-bold text-gray-800 mb-2">
                Procesando solicitud
            </h2>

            <p class="text-gray-500 text-sm">
                Espere un momento mientras se registran los datos...
            </p>

        </div>
    </div>

    <script>
        let fileToDelete = null;

        const confirmModal = document.getElementById('confirm-delete-modal');
        const btnConfirmDelete = document.getElementById('btn-confirm-delete');
        const btnCancelDelete = document.getElementById('btn-cancel-delete');

        // Abrir modal
        function confirmarEliminacion(btn) {
            fileToDelete = btn;
            confirmModal.classList.remove('hidden');
        }

        // Cancelar
        btnCancelDelete.addEventListener('click', () => {
            confirmModal.classList.add('hidden');
            fileToDelete = null;
        });

        // Confirmar eliminación
        btnConfirmDelete.addEventListener('click', () => {
            if (fileToDelete) {
                removeFile(fileToDelete);
            }
            confirmModal.classList.add('hidden');
            fileToDelete = null;
        });
    </script>

    <script>
        const modal = document.getElementById('error-modal');
        const modalText = document.getElementById('error-message');
        const btnCloseModal = document.getElementById('btn-close-modal');

        // Mostrar modal
        function mostrarModalError(mensaje) {
            modalText.textContent = mensaje;
            modal.classList.remove('hidden');
        }

        // Cerrar modal
        btnCloseModal.addEventListener('click', () => {
            modal.classList.add('hidden');
        });

        // (opcional) cerrar haciendo click fuera
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                modal.classList.add('hidden');
            }
        });
    </script>

    <div id="success-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50">
        <div class="bg-[#EEF7F0] p-6 rounded-[20px] shadow-lg max-w-sm w-full mx-4 text-center border border-green-400">

            <div class="text-green-500 mb-4 flex justify-center">
                <svg class="w-14 h-14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4M12 22C6.477 22 2 17.523 2 12S6.477 2 12 2s10 4.477 10 10-4.477 10-10 10z" />
                </svg>
            </div>

            <h2 class="text-green-600 font-bold text-xl mb-2">¡Éxito!</h2>

            <p class="text-green-600 text-[14px] mb-6">
                Tu cambio se ha guardado de manera exitosa.
            </p>

            <?php renderBotonPrincipal([
                'id' => 'btn-success',
                'tag' => 'button',
                'type' => 'button',
                'slot' => 'Aceptar',
                'bgColor' => '#22C55E',
                'textColor' => '#FFFFFF',
                'borderColor' => '#22C55E',
                'hoverBgColor' => '#FFFFFF',
                'hoverTextColor' => '#16A34A',
                'extraClass' => 'justify-center font-semibold px-6',
            ]); ?>

        </div>
    </div>

    <script>
        const successModal = document.getElementById('success-modal');
        const btnSuccess = document.getElementById('btn-success');

        function mostrarLoading() {
            document.getElementById('loading-modal').classList.remove('hidden');
        }

        function ocultarLoading() {
            document.getElementById('loading-modal').classList.add('hidden');
        }

        function mostrarModalExito() {
            successModal.classList.remove('hidden');
        }

        btnSuccess.addEventListener('click', () => {

            successModal.classList.add('hidden');

            const form = document.getElementById('formMesaPartes'); // ✅
            form.reset(); // ✅ limpia todos los campos

            // limpiar estilos de error
            document.querySelectorAll('.campo-invalido').forEach(el => {
                el.classList.remove('campo-invalido');
            });

            limpiarAvisos();

            // resetear selects dinámicos
            const seleccionado = document.querySelector('input[name="per_tipo_persona"]:checked').value;
            actualizarTipoDocumento(seleccionado);

            // limpiar archivos
            fileListContainer.innerHTML = '';
            viewUpload.classList.remove('hidden');
            viewList.classList.add('hidden');
            totalSizeAccumulated = 0;

        });
    </script>

</body>

</html>