<?php

// /portal-public/servicios_tramites/colegiatura_formulario.php 

// 1. FORZAR A PHP A MOSTRAR CUALQUIER ERROR OCULTO
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Incluir configuración centralizada de rutas base
require_once dirname(__DIR__, 2) . '/config/basePath.php'; 
require_once dirname(__DIR__, 2) . '/core/db.php';
$pdo = DB::connect();
$key_cat = 'servicios';             // Nivel 1
$key_sub  = 'centro_tramites';      // Nivel 2
$key_page = 'colegiatura';          // Nivel 3 

// Sirve para redireccionar el home. Cuando quiera activar, hay que quitar o comentar esa linea
// header('Location: ' . BASE_PATH . '/portal-public/home/index.php');

// FORZAR A LA BASE DE DATOS A GRITAR SI HAY ERROR
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Configuración del tamaño límite de subida de archivos (en Megabytes)
$maxMBSubidaColegiatura = 1024; // Cambiar este valor para aumentar/disminuir el límite cuando quieras
$maxBytesSubidaColegiatura = $maxMBSubidaColegiatura * 1024 * 1024;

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

if (!function_exists('renderBotonTerciario')) {
    function renderBotonTerciario(array $config): void
    {
        extract($config, EXTR_SKIP);
        include dirname(__DIR__, 2) . '/includes/public/components/boton-terciario.php';
    }
}

$registroExitoso = false; 
$mensajeError = "";

// ================================================================
// LÓGICA DE INSERCIÓN 
// ================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // LA TRAMPA: Si $_POST está vacío, el archivo era muy pesado
    if (empty($_POST)) {
        die("<div style='background: #333; color: #fff; padding: 30px; font-family: sans-serif;'>
                <h2 style='color: #ff4444;'>🚨 ERROR SILENCIOSO DETECTADO</h2>
                <p>El formulario se envió, pero los datos llegaron vacíos al servidor.</p>
                <p><strong>Causa probable:</strong> Los archivos que intentaste subir pesan más de lo que permite tu archivo <code>php.ini</code>.</p>
                </div>");
    }

    // --- 1. Recibir y limpiar datos ---
    $tipo_doc         = !empty($_POST['tipo_documento']) ? $_POST['tipo_documento'] : null;
    $num_doc          = trim($_POST['numero_documento'] ?? '');
    $ap_paterno       = trim($_POST['apellido_paterno'] ?? '');
    $ap_materno       = trim($_POST['apellido_materno'] ?? '');
    $nombres          = trim($_POST['nombres'] ?? '');
    $nacionalidad     = !empty($_POST['nacionalidad']) ? trim($_POST['nacionalidad']) : null; 
    $correo           = trim($_POST['correo'] ?? '');
    $direccion        = trim($_POST['direccion'] ?? '');
    $ubigeo           = !empty($_POST['distrito']) ? trim($_POST['distrito']) : null; 
    $genero           = !empty($_POST['genero']) ? $_POST['genero'] : null;
    $telefono         = trim($_POST['telefono'] ?? '');
    $celular          = trim($_POST['celular'] ?? '');
    $fecha_nacimiento = !empty($_POST['fecha_nacimiento']) ? $_POST['fecha_nacimiento'] : null;
    $estado_civil     = !empty($_POST['col_estciv']) ? $_POST['col_estciv'] : null;
    $num_hijos = (isset($_POST['col_nro_hijos']) && $_POST['col_nro_hijos'] !== '') 
                ? intval($_POST['col_nro_hijos']) 
                : 0;
    
    $ga_id            = !empty($_POST['ga_id']) ? $_POST['ga_id'] : null;
    $aseg_id          = !empty($_POST['aseg_id']) ? $_POST['aseg_id'] : null;
    $sl_id            = !empty($_POST['sl_id']) ? $_POST['sl_id'] : null;

    try {
        $pdo->beginTransaction();

        // --------------------------------------------------------
        // PASO A: PROCESAR ARCHIVOS SUBIDOS (DropZone)
        // --------------------------------------------------------
        $rutasGuardadas = [];
        $prefijoUnico = time() . '_' . rand(100, 999);

        if (isset($_FILES['archivo_colegiatura']) && !empty($_FILES['archivo_colegiatura']['name'][0])) {
            $directorioDestino = dirname(__DIR__, 2) . '/uploads/tramites/';
            
            if (!is_dir($directorioDestino)) {
                mkdir($directorioDestino, 0755, true);
            }

            $cantidadArchivos = count($_FILES['archivo_colegiatura']['name']);
            
            for ($i = 0; $i < $cantidadArchivos; $i++) {
                $nombreOriginal = $_FILES['archivo_colegiatura']['name'][$i];
                $tmpName = $_FILES['archivo_colegiatura']['tmp_name'][$i];
                $error = $_FILES['archivo_colegiatura']['error'][$i];

                if ($error === UPLOAD_ERR_OK) {
                    if ($_FILES['archivo_colegiatura']['size'][$i] > $maxBytesSubidaColegiatura) {
                        continue;
                    }

                    $nombreLimpio = str_replace(' ', '_', basename($nombreOriginal));
                    $nuevoNombre = $prefijoUnico . "_" . $nombreLimpio;
                    
                    $rutaFisica = $directorioDestino . $nuevoNombre;
                    $rutaParaBD = 'uploads/tramites/' . $nuevoNombre;

                    if (move_uploaded_file($tmpName, $rutaFisica)) {
                        $rutasGuardadas[] = $rutaParaBD;
                    }
                }
            }
        }

        $rutasText = !empty($rutasGuardadas) ? implode(',', $rutasGuardadas) : null;

        // --------------------------------------------------------
        // PASO B: INSERTAR EN LA TABLA GENERAL `tramite`
        // --------------------------------------------------------
        // Obtener ID del tipo de trámite Colegiatura
        $tipoTramiteId = 1;
        try {
            $stmtTT = $pdo->query("SELECT tit_id FROM tipo_tramite WHERE LOWER(tit_nombre) LIKE '%colegiatura%' LIMIT 1");
            if ($rowTT = $stmtTT->fetch(PDO::FETCH_ASSOC)) {
                $tipoTramiteId = (int)$rowTT['tit_id'];
            }
        } catch (Exception $eTT) {
            $tipoTramiteId = 1;
        }

        // Obtener ID del usuario si está en sesión; para postulantes públicos es null
        $usuarioId = !empty($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;

        // Costo por defecto de la colegiatura (variable configurable)
        $costoColegiatura = 1000.00;

        $tituloGeneral = 'Solicitud de Colegiatura - ' . trim($nombres . ' ' . $ap_paterno);
        $descripcionGeneral = '[Colegiatura]';

        $sqlTramiteGen = "INSERT INTO tramite (
            tra_usuario_id,
            tra_tipo_tramite_id,
            tra_titulo,
            tra_descripcion,
            tra_costo,
            tra_estado,
            tra_archivo_path,
            tra_fecha_creacion
        ) VALUES (?, ?, ?, ?, ?, 'Pendiente', ?, NOW())";

        $stmtGen = $pdo->prepare($sqlTramiteGen);
        $stmtGen->execute([
            $usuarioId,
            $tipoTramiteId,
            $tituloGeneral,
            $descripcionGeneral,
            $costoColegiatura,
            $rutasText
        ]);

        $traIdGeneral = (int)$pdo->lastInsertId();

        // --------------------------------------------------------
        // PASO C: INSERTAR EN `TRAMITE_COLEGIATURA`
        // --------------------------------------------------------
        // Verificar si la columna tra_id existe en TRAMITE_COLEGIATURA
        $hasTraIdCol = false;
        try {
            $colCheck = $pdo->query("SHOW COLUMNS FROM TRAMITE_COLEGIATURA LIKE 'tra_id'");
            $hasTraIdCol = ($colCheck && $colCheck->rowCount() > 0);
        } catch (Exception $eCol) {
            $hasTraIdCol = false;
        }

        if ($hasTraIdCol) {
            $sqlTramiteColegiatura = "INSERT INTO TRAMITE_COLEGIATURA (
                tra_id, tipo_dociden_id, per_nro_dociden, ga_id, aseg_id, 
                sl_id, nac_nombre, per_ape_paterno, per_ape_materno, per_nombres, per_email, per_direccion, 
                per_ubigeo, per_genero, per_estciv, per_num_hijos, per_telefono, per_celular, per_fecnac, rutas_pdf
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmtTramiteColegiatura = $pdo->prepare($sqlTramiteColegiatura);
            $stmtTramiteColegiatura->execute([
                $traIdGeneral, $tipo_doc, $num_doc, $ga_id, $aseg_id, $sl_id, $nacionalidad, 
                $ap_paterno, $ap_materno, $nombres, $correo, $direccion, $ubigeo, 
                $genero, $estado_civil, $num_hijos, $telefono, $celular, $fecha_nacimiento, $rutasText
            ]);
        } else {
            $sqlTramiteColegiatura = "INSERT INTO TRAMITE_COLEGIATURA (
                tipo_dociden_id, per_nro_dociden, ga_id, aseg_id, 
                sl_id, nac_nombre, per_ape_paterno, per_ape_materno, per_nombres, per_email, per_direccion, 
                per_ubigeo, per_genero, per_estciv, per_num_hijos, per_telefono, per_celular, per_fecnac, rutas_pdf
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmtTramiteColegiatura = $pdo->prepare($sqlTramiteColegiatura);
            $stmtTramiteColegiatura->execute([
                $tipo_doc, $num_doc, $ga_id, $aseg_id, $sl_id, $nacionalidad, 
                $ap_paterno, $ap_materno, $nombres, $correo, $direccion, $ubigeo, 
                $genero, $estado_civil, $num_hijos, $telefono, $celular, $fecha_nacimiento, $rutasText
            ]);
        }

        // ID del expediente de colegiatura recien creado (ultimo INSERT).
        $tcId = (int) $pdo->lastInsertId();

        // PASO D: la solicitud tambien queda en Mesa de Partes de la intranet, enlazada por tra_id.
        // La abreviatura del tipo de documento es FK de MESA_PARTES; si no se resuelve, queda NULL.
        $docAbrev = null;
        if ($tipo_doc !== null) {
            try {
                $stmtAbrev = $pdo->prepare("SELECT tipo_dociden_abreviatura FROM TIPO_DOC_IDENTIDAD WHERE tipo_dociden_id = ? LIMIT 1");
                $stmtAbrev->execute([$tipo_doc]);
                $docAbrev = $stmtAbrev->fetchColumn() ?: null;
            } catch (Exception $eAbrev) {
                $docAbrev = null;
            }
        }

        $stmtMesa = $pdo->prepare("INSERT INTO MESA_PARTES (
            tra_id, per_tipo_persona, tipo_dociden_abreviatura, per_nro_dociden,
            per_ape_paterno, per_ape_materno, per_nombres, per_genero, per_direccion,
            ubigeo_id, per_telefono, per_email, asunto, mensaje, rutas_pdf, estado
        ) VALUES (?, 'Natural', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Registrado')");
        $stmtMesa->execute([
            $traIdGeneral, $docAbrev, $num_doc,
            $ap_paterno, $ap_materno, $nombres, $genero, $direccion,
            $ubigeo, $telefono, $correo,
            'Solicitud de Colegiatura - ' . trim($nombres . ' ' . $ap_paterno . ' ' . $ap_materno),
            'Solicitud de incorporacion al CPL enviada desde el portal publico.',
            $rutasText
        ]);

        // PASO E: primera etapa del seguimiento del expediente.
        $pdo->prepare("INSERT INTO tramite_colegiatura_etapa
            (tc_id, tce_etapa, tce_estado_etapa, tce_responsable, tce_accion, tce_fecha_hora)
            VALUES (?, 'Mesa de Partes', 'En trámite', 'Portal publico', 'Solicitud registrada por el postulante', NOW())")
            ->execute([$tcId]);

        $pdo->commit();
        $registroExitoso = true;

        // PASO F: correo de confirmacion al postulante, ya fuera de la transaccion.
        // Si el correo falla no se pierde la solicitud (Mailer registra el error).
        try {
            require_once dirname(__DIR__, 2) . '/core/lib/ColegiaturaMailer.php';
            $adjuntosCorreo = [];
            foreach ($rutasGuardadas as $rutaRel) {
                $abs = dirname(__DIR__, 2) . '/' . ltrim($rutaRel, '/');
                if (is_file($abs)) {
                    $adjuntosCorreo[] = $abs;
                }
            }
            ColegiaturaMailer::notificar([
                'evento' => 'confirmacion',
                'para' => $correo,
                'nombre' => trim($nombres . ' ' . $ap_paterno),
                'expediente' => ColegiaturaMailer::numeroExpediente($tcId),
                'adjuntos' => $adjuntosCorreo,
            ]);
        } catch (Throwable $eMail) {
            error_log('[Colegiatura] No se pudo enviar el correo de confirmacion: ' . $eMail->getMessage());
        }

    } catch (Exception $e) {
        $pdo->rollBack();
        
        // 🔴 EL CHIVATO: Esto detendrá la página y te mostrará el error en la cara si algo falla en SQL
        die("<div style='background: #ffe6e6; padding: 20px; border: 2px solid red; font-family: sans-serif; border-radius: 8px;'>
                <h3>🚨 ERROR FATAL DE BASE DE DATOS:</h3>
                <p><strong>El error exacto:</strong> " . $e->getMessage() . "</p>
                <hr>
                <p><strong>¿Dónde falló?:</strong> Línea " . $e->getLine() . " en el archivo " . basename($e->getFile()) . "</p>
             </div>");
    }
}

// ------------------------------------------------
// Consultas para llenar los select del formulario
// ------------------------------------------------

$sql = "SELECT tipo_dociden_id, tipo_dociden_nombre FROM TIPO_DOC_IDENTIDAD"; 
$resultado = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$sqlCategoria = "SELECT cat_id, cat_nombre FROM CATEGORIA"; 
$resultadoCategoria = $pdo->query($sqlCategoria)->fetchAll(PDO::FETCH_ASSOC);

$sqlGrado = "SELECT ga_id, ga_nombre FROM GRADO_ACADEMICO"; 
$resultadoGrado = $pdo->query($sqlGrado)->fetchAll(PDO::FETCH_ASSOC);

$sqlAseguradora = "SELECT aseg_id, aseg_nombre FROM ASEGURADORA";
$resultadoAseguradora = $pdo->query($sqlAseguradora)->fetchAll(PDO::FETCH_ASSOC);

$sqlSituacionLaboral = "SELECT sl_id, sl_nombre FROM SITUACION_LABORAL";
$resultadoSituacionLaboral = $pdo->query($sqlSituacionLaboral)->fetchAll(PDO::FETCH_ASSOC);

$sqlNacionalidad = "SELECT nac_id, nac_nombre FROM NACIONALIDAD";
$resultadoNacionalidad = $pdo->query($sqlNacionalidad)->fetchAll(PDO::FETCH_ASSOC);

// ------------------------------------------------
// Consulta ÚNICA de Ubigeo para los selects anidados
// ------------------------------------------------

$sqlUbigeo = "SELECT ubigeo_id, ubigeo_dep, ubigeo_prov, ubigeo_dis FROM UBIGEO ORDER BY ubigeo_dep, ubigeo_prov, ubigeo_dis";
$listaTodosUbigeos = $pdo->query($sqlUbigeo)->fetchAll(PDO::FETCH_ASSOC);

// Extraer solo los Departamentos únicos para el primer Select
$resultadoDepartamento = [];
$depsVistos = [];
foreach ($listaTodosUbigeos as $u) {
    if (!in_array($u['ubigeo_dep'], $depsVistos)) {
        $depsVistos[] = $u['ubigeo_dep'];
        // Usamos el nombre del dep tanto para el Label como para el Value
        $resultadoDepartamento[] = ['nombre_dep' => $u['ubigeo_dep']]; 
    }
}

// Provincias y Distritos inician vacíos (se llenan con JS)
$resultadoProvincia = [];
$resultadoDistrito = [];

?>
<!DOCTYPE html>
<html lang="es">

<?php 
// Variables para el head
$pageTitle = 'Colegiatura - Requisitos';
$pageDescription = 'Requisitos y proceso de colegiatura del Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque.';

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
            <h1 class="text-3xl font-bold mb-4">Trámite de colegiatura</h1>
            <div class="mb-8 flex flex-col md:flex-row md:items-end gap-6">
                <p class="text-gray-600 flex-1">Para poder realizar de manera exitosa el trámite de colegiatura, se necesitan los datos solicitados y subir los siguientes archivos: Título profesional legalizado (original y copia) con su constancia de inscripción en SUNEDU, DNI (copia), Certificado Único Laboral, Solicitud dirigida al decano, Ficha de inscripción, cuatro (4) fotografías tamaño pasaporte con fondo blanco, Declaración jurada, Formato de firma digital y comprobante de pago por derecho de colegiación (Estatuto Art. 13 y Reglamento Art. 38).</p>
                <?php renderBotonTerciario([
                    'icon' => $basePath . '/assets/img/eye.svg',
                    'slot' => 'Ver requisitos',
                    'tag' => 'a',
                    'href' => $basePath . '/portal-public/servicios_tramites/colegiatura_informacion.php',
                    'bgColor' => '#D60000',
                    'textColor' => '#FFFFFF',
                    'borderColor' => '#D60000',
                    'hoverBgColor' => '#FFFFFF',
                    'hoverTextColor' => '#D60000',
                    'iconColor' => '#FFFFFF',
                    'iconHoverColor' => '#D60000',
                    'extraClass' => 'px-[14px] shrink-0',
                    'attributes' => [
                        'style' => 'height: 40px; min-height: 40px;',
                    ],
                ]); ?>
            </div>

            <div class="bg-gray-100 border-2 border-gray-300 rounded-2xl overflow-hidden mt-8 w-full">
                
                <div class="w-full p-6 md:p-10">
                    
                    <div class="flex items-center gap-2 mb-2">
                        <svg class="w-5 h-5 text-black" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"></path>
                        </svg>
                        <h2 class="text-[16px] font-bold text-black uppercase tracking-wide">DATOS PERSONALES:</h2>
                    </div>
                    <hr class="border-t-[1.5px] border-dotted border-red-500 mb-8">

                    <form id="form" action="" method="POST" enctype="multipart/form-data" novalidate>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-8 gap-y-6">
                            
                            <div class="input-group relative">
                                <label class="block text-[13px] font-bold text-black mb-1.5">Tipo de documento <span class="text-red-600">*</span></label>
                                <?php renderSelectPrincipal([
                                    'name' => 'tipo_documento',
                                    'placeholder' => 'Seleccione un tipo',
                                    'options' => $resultado,
                                    'optionValueKey' => 'tipo_dociden_id',
                                    'optionLabelKey' => 'tipo_dociden_nombre',
                                    'extraClass' => 'input-validar cursor-pointer text-gray-700',
                                    'textColor' => '#374151',
                                ]); ?>
                                
                                <div class="msg-error hidden absolute top-full mt-2 left-0 w-full z-10 bg-red-50 border border-red-200 rounded-[8px] px-3 py-2.5 flex items-center gap-2 shadow-md">
                                    <div class="absolute -top-1.5 left-5 w-3 h-3 bg-red-50 border-t border-l border-red-200 rotate-45"></div>
                                    <svg class="relative z-10 w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                    <span class="relative z-10 text-red-600 text-[13px] font-medium tracking-wide">Seleccione una opción</span>
                                </div>
                            </div>

                            <div class="input-group relative">
                                <label class="block text-[13px] font-bold text-black mb-1.5">Número de documento <span class="text-red-600">*</span></label>
                                
                                <?php renderInputPrincipal([
                                    'name' => 'numero_documento',
                                    'placeholder' => '88888888',
                                    'extraClass' => 'input-validar',
                                    'type' => 'text',
                                    'oninput' => "this.value = this.value.replace(/[^0-9]/g, '');" 
                                ]); ?>
                                
                                <div class="msg-error hidden absolute top-full mt-2 left-0 w-full z-10 bg-red-50 border border-red-200 rounded-[8px] px-3 py-2.5 flex items-center gap-2 shadow-md">
                                    
                                    <div class="absolute -top-1.5 left-5 w-3 h-3 bg-red-50 border-t border-l border-red-200 rotate-45"></div>
                                    
                                    <svg class="relative z-10 w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                                    </svg>
                                    <span class="relative z-10 text-red-600 text-[13px] font-medium tracking-wide">Este campo es obligatorio</span>
                                </div>
                            </div>
                            <div class="input-group relative">
                                <div class="w-full h-full rounded-lg border-2 box-border px-[12px] py-[12px] text-[14px] text-black italic bg-[#EAEAEA] flex items-center justify-center text-center"><strong class="font-bold"> Recuerda completar correctamente los datos en cada uno de los campos requeridos<span class="text-red-600">*</span></strong></div>
                                
                            </div>
                            
                            <div class="input-group relative">
                                <label class="block text-[13px] font-bold text-black mb-1.5">Apellido paterno <span class="text-red-600">*</span></label>
                                <?php renderInputPrincipal([
                                    'name' => 'apellido_paterno',
                                    'placeholder' => 'Juárez',
                                    'extraClass' => 'input-validar',
                                    'maxLength' => 60,
                                ]); ?>
                                
                                <div class="msg-error hidden absolute top-full mt-2 left-0 w-full z-10 bg-red-50 border border-red-200 rounded-[8px] px-3 py-2.5 flex items-center gap-2 shadow-md">
                                    <div class="absolute -top-1.5 left-5 w-3 h-3 bg-red-50 border-t border-l border-red-200 rotate-45"></div>
                                    <svg class="relative z-10 w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                    <span class="relative z-10 text-red-600 text-[13px] font-medium tracking-wide">Este campo es obligatorio</span>
                                </div>
                            </div>

                            <div class="input-group relative">
                                <label class="block text-[13px] font-bold text-black mb-1.5">Apellido materno <span class="text-red-600">*</span></label>
                                <?php renderInputPrincipal([
                                    'name' => 'apellido_materno',
                                    'placeholder' => 'Llatas',
                                    'extraClass' => 'input-validar',
                                    'maxLength' => 60,
                                ]); ?>
                                
                                <div class="msg-error hidden absolute top-full mt-2 left-0 w-full z-10 bg-red-50 border border-red-200 rounded-[8px] px-3 py-2.5 flex items-center gap-2 shadow-md">
                                    <div class="absolute -top-1.5 left-5 w-3 h-3 bg-red-50 border-t border-l border-red-200 rotate-45"></div>
                                    <svg class="relative z-10 w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                    <span class="relative z-10 text-red-600 text-[13px] font-medium tracking-wide">Este campo es obligatorio</span>
                                </div>
                            </div>
                            
                            <div class="input-group relative">
                                <label class="block text-[13px] font-bold text-black mb-1.5">Nombres <span class="text-red-600">*</span></label>
                                <?php renderInputPrincipal([
                                    'name' => 'nombres',
                                    'placeholder' => 'Nelson André Junior',
                                    'extraClass' => 'input-validar',
                                ]); ?>
                                
                                <div class="msg-error hidden absolute top-full mt-2 left-0 w-full z-10 bg-red-50 border border-red-200 rounded-[8px] px-3 py-2.5 flex items-center gap-2 shadow-md">
                                    <div class="absolute -top-1.5 left-5 w-3 h-3 bg-red-50 border-t border-l border-red-200 rotate-45"></div>
                                    <svg class="relative z-10 w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                    <span class="relative z-10 text-red-600 text-[13px] font-medium tracking-wide">Este campo es obligatorio</span>
                                </div>
                            </div>
                            
                            <div class="input-group relative">
                                <label class="block text-[13px] font-bold text-black mb-1.5">Nacionalidad <span class="text-red-600">*</span></label>
                                <?php renderSelectPrincipal([
                                    'name' => 'nacionalidad',
                                    'placeholder' => 'Seleccione',
                                    'options' => $resultadoNacionalidad,
                                    'optionValueKey' => 'nac_nombre',
                                    'optionLabelKey' => 'nac_nombre',
                                    'extraClass' => 'input-validar cursor-pointer text-gray-700',
                                    'textColor' => '#374151',
                                ]); ?>
                                
                                <div class="msg-error hidden absolute top-full mt-2 left-0 w-full z-10 bg-red-50 border border-red-200 rounded-[8px] px-3 py-2.5 flex items-center gap-2 shadow-md">
                                    <div class="absolute -top-1.5 left-5 w-3 h-3 bg-red-50 border-t border-l border-red-200 rotate-45"></div>
                                    <svg class="relative z-10 w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                    <span class="relative z-10 text-red-600 text-[13px] font-medium tracking-wide">Seleccione una opción</span>
                                </div>
                            </div>

                            <div class="input-group relative" id="datePickerContainer">
                                <label class="block text-[13px] font-bold text-black mb-1.5">Fecha de nacimiento <span class="text-red-600">*</span></label>
                                
                                <?php renderInputPrincipal([
                                    'type' => 'text',
                                    'name' => 'fecha_nacimiento_display',
                                    'id' => 'customDateInput',
                                    'inputValue' => '--/--/----',
                                    'readonly' => true,
                                    'extraClass' => 'text-gray-500 cursor-pointer',
                                    'textColor' => '#6B7280',
                                ]); ?>

                                <input type="hidden" name="fecha_nacimiento" id="realDateInput" class="input-validar">

                                <div class="msg-error hidden absolute top-[70px] left-0 w-full z-10 bg-red-50 border border-red-200 rounded-[8px] px-3 py-2.5 flex items-center gap-2 shadow-md">
                                    <div class="absolute -top-1.5 left-5 w-3 h-3 bg-red-50 border-t border-l border-red-200 rotate-45"></div>
                                    <svg class="relative z-10 w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                    <span class="relative z-10 text-red-600 text-[13px] font-medium tracking-wide">Seleccione una fecha</span>
                                </div>

                                <div id="calendarDropdown" class="hidden absolute top-[70px] left-0 w-[300px] bg-white border border-gray-100 rounded-[16px] shadow-[0_4px_20px_rgba(0,0,0,0.08)] z-50 p-5">
                                    <div class="flex justify-between items-center mb-5">
                                        <div id="titleToggle" class="font-bold text-[15px] text-black flex items-center gap-1 cursor-pointer hover:text-gray-700">
                                            <span id="monthYearDisplay">Mes Año</span>
                                            <svg id="titleIcon" class="w-4 h-4 text-red-500 transition-transform duration-200" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path></svg>
                                        </div>
                                        <div class="flex gap-5">
                                            <button type="button" id="prevMonth" class="text-red-500 hover:text-red-700 transition-colors"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"></path></svg></button>
                                            <button type="button" id="nextMonth" class="text-red-500 hover:text-red-700 transition-colors"><svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path></svg></button>
                                        </div>
                                    </div>
                                    
                                    <div id="daysHeader" class="grid grid-cols-7 gap-1 text-center mb-3">
                                        <div class="text-[11px] font-bold text-gray-400">DOM</div><div class="text-[11px] font-bold text-gray-400">LUN</div><div class="text-[11px] font-bold text-gray-400">MAR</div><div class="text-[11px] font-bold text-gray-400">MIE</div><div class="text-[11px] font-bold text-gray-400">JUE</div><div class="text-[11px] font-bold text-gray-400">VIE</div><div class="text-[11px] font-bold text-gray-400">SAB</div>
                                    </div>
                                    
                                    <div id="datesGrid" class="grid grid-cols-7 gap-y-2 gap-x-1 text-center"></div>

                                    <div id="monthsGrid" class="hidden grid-cols-3 gap-3 text-center"></div>
                                    <div id="yearsGrid" class="hidden grid-cols-4 gap-2 text-center"></div>
                                </div>
                            </div>

                            <div class="input-group relative">
                                <label class="block text-[13px] font-bold text-black mb-1.5">Género <span class="text-red-600">*</span></label>
                                <?php renderSelectPrincipal([
                                    'name' => 'genero',
                                    'placeholder' => 'Seleccione',
                                    'options' => [
                                        ['value' => 'M', 'label' => 'Masculino'],
                                        ['value' => 'F', 'label' => 'Femenino'],
                                    ],
                                    'extraClass' => 'input-validar cursor-pointer text-gray-700',
                                    'textColor' => '#374151',
                                ]); ?>
                                
                                <div class="msg-error hidden absolute top-full mt-2 left-0 w-full z-10 bg-red-50 border border-red-200 rounded-[8px] px-3 py-2.5 flex items-center gap-2 shadow-md">
                                    <div class="absolute -top-1.5 left-5 w-3 h-3 bg-red-50 border-t border-l border-red-200 rotate-45"></div>
                                    <svg class="relative z-10 w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                    <span class="relative z-10 text-red-600 text-[13px] font-medium tracking-wide">Seleccione una opción</span>
                                </div>
                            </div>

                            <div class="input-group relative">
                                <label class="block text-[13px] font-bold text-black mb-1.5">Estado civil <span class="text-red-600">*</span></label>
                                <?php renderSelectPrincipal([
                                    'name' => 'col_estciv',
                                    'placeholder' => 'Seleccione',
                                    'options' => [
                                        ['value' => 'S', 'label' => 'Soltero(a)'],
                                        ['value' => 'C', 'label' => 'Casado(a)'],
                                        ['value' => 'D', 'label' => 'Divorciado(a)'],
                                        ['value' => 'V', 'label' => 'Viudo(a)'],
                                    ],
                                    'extraClass' => 'input-validar cursor-pointer text-gray-700',
                                    'textColor' => '#374151',
                                ]); ?>
                                
                                <div class="msg-error hidden absolute top-full mt-2 left-0 w-full z-10 bg-red-50 border border-red-200 rounded-[8px] px-3 py-2.5 flex items-center gap-2 shadow-md">
                                    <div class="absolute -top-1.5 left-5 w-3 h-3 bg-red-50 border-t border-l border-red-200 rotate-45"></div>
                                    <svg class="relative z-10 w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                    <span class="relative z-10 text-red-600 text-[13px] font-medium tracking-wide">Seleccione una opción</span>
                                </div>
                            </div>

                            <div class="input-group relative lg:col-span-2">
                                <label class="block text-[13px] font-bold text-black mb-1.5">Dirección <span class="text-red-600">*</span></label>
                                <?php renderInputPrincipal([
                                    'name' => 'direccion',
                                    'placeholder' => 'Ingrese su dirección',
                                    'extraClass' => 'input-validar',
                                ]); ?>
                                
                                <div class="msg-error hidden absolute top-full mt-2 left-0 w-full z-10 bg-red-50 border border-red-200 rounded-[8px] px-3 py-2.5 flex items-center gap-2 shadow-md">
                                    <div class="absolute -top-1.5 left-5 w-3 h-3 bg-red-50 border-t border-l border-red-200 rotate-45"></div>
                                    <svg class="relative z-10 w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                    <span class="relative z-10 text-red-600 text-[13px] font-medium tracking-wide">Ingrese una dirección válida</span>
                                </div>
                            </div>
                            
                            <div class="input-group relative">
                                <label class="block text-[13px] font-bold text-black mb-1.5">Departamento <span class="text-red-600">*</span></label>
                                <?php renderSelectPrincipal([
                                    'name' => 'departamento',
                                    'placeholder' => 'Seleccione',
                                    'options' => $resultadoDepartamento,
                                    'optionValueKey' => 'nombre_dep',
                                    'optionLabelKey' => 'nombre_dep',
                                    'extraClass' => 'input-validar cursor-pointer text-gray-700',
                                    'textColor' => '#374151',
                                ]); ?>
                                
                                <div class="msg-error hidden absolute top-full mt-2 left-0 w-full z-10 bg-red-50 border border-red-200 rounded-[8px] px-3 py-2.5 flex items-center gap-2 shadow-md">
                                    <div class="absolute -top-1.5 left-5 w-3 h-3 bg-red-50 border-t border-l border-red-200 rotate-45"></div>
                                    <svg class="relative z-10 w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                    <span class="relative z-10 text-red-600 text-[13px] font-medium tracking-wide">Seleccione una opción</span>
                                </div>
                            </div>

                            <div class="input-group relative">
                                <label class="block text-[13px] font-bold text-black mb-1.5">Provincia <span class="text-red-600">*</span></label>
                                <?php renderSelectPrincipal([
                                    'name' => 'provincia',
                                    'placeholder' => 'Seleccione',
                                    'options' => $resultadoProvincia,
                                    'optionValueKey' => 'nombre_prov',
                                    'optionLabelKey' => 'nombre_prov',
                                    'extraClass' => 'input-validar cursor-pointer text-gray-700',
                                    'textColor' => '#374151',
                                ]); ?>
                                
                                <div class="msg-error hidden absolute top-full mt-2 left-0 w-full z-10 bg-red-50 border border-red-200 rounded-[8px] px-3 py-2.5 flex items-center gap-2 shadow-md">
                                    <div class="absolute -top-1.5 left-5 w-3 h-3 bg-red-50 border-t border-l border-red-200 rotate-45"></div>
                                    <svg class="relative z-10 w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                    <span class="relative z-10 text-red-600 text-[13px] font-medium tracking-wide">Seleccione una opción</span>
                                </div>
                            </div>

                            <div class="input-group relative">
                                <label class="block text-[13px] font-bold text-black mb-1.5">Distrito <span class="text-red-600">*</span></label>
                                <?php renderSelectPrincipal([
                                    'name' => 'distrito',
                                    'placeholder' => 'Seleccione',
                                    'options' => $resultadoDistrito,
                                    'optionValueKey' => 'ubigeo_id',
                                    'optionLabelKey' => 'ubigeo_dis',
                                    'extraClass' => 'input-validar cursor-pointer text-gray-700',
                                    'textColor' => '#374151',
                                ]); ?>
                                
                                <div class="msg-error hidden absolute top-full mt-2 left-0 w-full z-10 bg-red-50 border border-red-200 rounded-[8px] px-3 py-2.5 flex items-center gap-2 shadow-md">
                                    <div class="absolute -top-1.5 left-5 w-3 h-3 bg-red-50 border-t border-l border-red-200 rotate-45"></div>
                                    <svg class="relative z-10 w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                    <span class="relative z-10 text-red-600 text-[13px] font-medium tracking-wide">Seleccione una opción</span>
                                </div>
                            </div>

                            <div class="input-group relative">
                                <label class="block text-[13px] font-bold text-black mb-1.5">Número de teléfono fijo</label>
                                <?php renderInputPrincipal([
                                    'name' => 'telefono',
                                    'placeholder' => '+51 (01) 635-2589',
                                    'extraClass' => 'input-validar',
                                    'type' => 'text',
                                    'maxLength' => 9,
                                    'oninput' => "this.value = this.value.replace(/[^0-9]/g, '').slice(0, 9);"
                                ]); ?>
                                
                                <div class="msg-error hidden absolute top-full mt-2 left-0 w-full z-10 bg-red-50 border border-red-200 rounded-[8px] px-3 py-2.5 flex items-center gap-2 shadow-md">
                                    <div class="absolute -top-1.5 left-5 w-3 h-3 bg-red-50 border-t border-l border-red-200 rotate-45"></div>
                                    <svg class="relative z-10 w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                    <span class="relative z-10 text-red-600 text-[13px] font-medium tracking-wide">Este campo es obligatorio</span>
                                </div>
                            </div>
                            
                            <div class="input-group relative">
                                <label class="block text-[13px] font-bold text-black mb-1.5">Número de celular <span class="text-red-600">*</span></label>
                                <?php renderInputPrincipal([
                                    'name' => 'celular',
                                    'placeholder' => '+51 984635123',
                                    'extraClass' => 'input-validar',
                                    'type' => 'text',
                                    'maxLength' => 9,
                                    'oninput' => "this.value = this.value.replace(/[^0-9]/g, '').slice(0, 9);"
                                ]); ?>
                                
                                <div class="msg-error hidden absolute top-full mt-2 left-0 w-full z-10 bg-red-50 border border-red-200 rounded-[8px] px-3 py-2.5 flex items-center gap-2 shadow-md">
                                    <div class="absolute -top-1.5 left-5 w-3 h-3 bg-red-50 border-t border-l border-red-200 rotate-45"></div>
                                    <svg class="relative z-10 w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                    <span class="relative z-10 text-red-600 text-[13px] font-medium tracking-wide">Este campo es obligatorio</span>
                                </div>
                            </div>

                            <div class="input-group relative">
                                <label class="block text-[13px] font-bold text-black mb-1.5">Correo electrónico <span class="text-red-600">*</span></label>
                                <?php renderInputPrincipal([
                                    'type' => 'email',
                                    'name' => 'correo',
                                    'placeholder' => 'tucorreo@gmail.com',
                                    'extraClass' => 'input-validar',
                                ]); ?>
                                
                                <div class="msg-error hidden absolute top-full mt-2 left-0 w-full z-10 bg-red-50 border border-red-200 rounded-[8px] px-3 py-2.5 flex items-center gap-2 shadow-md">
                                    <div class="absolute -top-1.5 left-5 w-3 h-3 bg-red-50 border-t border-l border-red-200 rotate-45"></div>
                                    <svg class="relative z-10 w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                    <span class="relative z-10 text-red-600 text-[13px] font-medium tracking-wide">Ingrese un correo válido</span>
                                </div>
                            </div>

                            <div class="input-group relative">
                                <label class="block text-[13px] font-bold text-black mb-1.5">Número de hijos <span class="text-red-600">*</span></label>
                                <?php renderInputPrincipal([
                                    'name' => 'col_nro_hijos',
                                    'placeholder' => '4',
                                    'extraClass' => 'input-validar',
                                    'type' => 'number',
                                    'min' => 0,
                                    'oninput' => "this.value = this.value.replace(/[^0-9]/g, '');"
                                ]); ?>
                                
                                <div class="msg-error hidden absolute top-full mt-2 left-0 w-full z-10 bg-red-50 border border-red-200 rounded-[8px] px-3 py-2.5 flex items-center gap-2 shadow-md">
                                    <div class="absolute -top-1.5 left-5 w-3 h-3 bg-red-50 border-t border-l border-red-200 rotate-45"></div>
                                    <svg class="relative z-10 w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                    <span class="relative z-10 text-red-600 text-[13px] font-medium tracking-wide">Este campo es obligatorio</span>
                                </div>
                            </div>
                            
                            <div class="input-group relative">
                                <label class="block text-[13px] font-bold text-black mb-1.5">Aseguradora <span class="text-red-600">*</span></label>
                                <?php renderSelectPrincipal([
                                    'name' => 'aseg_id',
                                    'placeholder' => 'Seleccione',
                                    'options' => $resultadoAseguradora,
                                    'optionValueKey' => 'aseg_id',
                                    'optionLabelKey' => 'aseg_nombre',
                                    'extraClass' => 'input-validar cursor-pointer text-gray-700',
                                    'textColor' => '#374151',
                                ]); ?>
                                
                                <div class="msg-error hidden absolute top-full mt-2 left-0 w-full z-10 bg-red-50 border border-red-200 rounded-[8px] px-3 py-2.5 flex items-center gap-2 shadow-md">
                                    <div class="absolute -top-1.5 left-5 w-3 h-3 bg-red-50 border-t border-l border-red-200 rotate-45"></div>
                                    <svg class="relative z-10 w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                    <span class="relative z-10 text-red-600 text-[13px] font-medium tracking-wide">Seleccione una opción</span>
                                </div>
                            </div>

                            <div class="input-group relative">
                                <label class="block text-[13px] font-bold text-black mb-1.5">Grado académico <span class="text-red-600">*</span></label>
                                <?php renderSelectPrincipal([
                                    'name' => 'ga_id',
                                    'placeholder' => 'Seleccione',
                                    'options' => $resultadoGrado,
                                    'optionValueKey' => 'ga_id',
                                    'optionLabelKey' => 'ga_nombre',
                                    'extraClass' => 'input-validar cursor-pointer text-gray-700',
                                    'textColor' => '#374151',
                                ]); ?>
                                
                                <div class="msg-error hidden absolute top-full mt-2 left-0 w-full z-10 bg-red-50 border border-red-200 rounded-[8px] px-3 py-2.5 flex items-center gap-2 shadow-md">
                                    <div class="absolute -top-1.5 left-5 w-3 h-3 bg-red-50 border-t border-l border-red-200 rotate-45"></div>
                                    <svg class="relative z-10 w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                    <span class="relative z-10 text-red-600 text-[13px] font-medium tracking-wide">Seleccione una opción</span>
                                </div>
                            </div>
                            
                            <div class="input-group relative">
                                <label class="block text-[13px] font-bold text-black mb-1.5">Situación laboral <span class="text-red-600">*</span></label>
                                <?php renderSelectPrincipal([
                                    'name' => 'sl_id',
                                    'placeholder' => 'Seleccione',
                                    'options' => $resultadoSituacionLaboral,
                                    'optionValueKey' => 'sl_id',
                                    'optionLabelKey' => 'sl_nombre',
                                    'extraClass' => 'input-validar cursor-pointer text-gray-700',
                                    'textColor' => '#374151',
                                ]); ?>
                                
                                <div class="msg-error hidden absolute top-full mt-2 left-0 w-full z-10 bg-red-50 border border-red-200 rounded-[8px] px-3 py-2.5 flex items-center gap-2 shadow-md">
                                    <div class="absolute -top-1.5 left-5 w-3 h-3 bg-red-50 border-t border-l border-red-200 rotate-45"></div>
                                    <svg class="relative z-10 w-5 h-5 text-red-600 shrink-0" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                    <span class="relative z-10 text-red-600 text-[13px] font-medium tracking-wide">Seleccione una opción</span>
                                </div>
                            </div>

                        </div>

                        <div id="dropZone" class="relative mt-8 border-[1.5px] border-dashed border-[#2196F3] bg-white transition-colors rounded-[16px] p-6 flex flex-col justify-center min-h-[200px]">
                            
                            <div id="uploadState" class="flex flex-col items-center justify-center cursor-pointer w-full h-full" onclick="document.getElementById('fileUpload').click()">
                                <div class="flex items-center gap-1 mb-3 pointer-events-none">
                                    <span aria-hidden="true" class="block w-8 h-8 bg-[#2196F3]"
                                                            style="mask: url('<?= $basePath; ?>/assets/img/arrow.forward.folder.svg') no-repeat center;
                                                                   -webkit-mask: url('<?= $basePath; ?>/assets/img/arrow.forward.folder.svg') no-repeat center;
                                                                   mask-size: 88% 88%;
                                                                   -webkit-mask-size: 88% 88%;"></span>
                                    <span aria-hidden="true" class="block w-8 h-8 bg-[#2196F3]"
                                                            style="mask: url('<?= $basePath; ?>/assets/img/pointer.arrow.rays.svg') no-repeat center;
                                                                   -webkit-mask: url('<?= $basePath; ?>/assets/img/pointer.arrow.rays.svg') no-repeat center;
                                                                   mask-size: 88% 88%;
                                                                   -webkit-mask-size: 88% 88%;"></span>
                                                                   
                                                                   </div>
                                <p class="text-[#2196F3] font-medium text-[13px] leading-tight decoration-[#2196F3] underline-offset-2 pointer-events-none"><span class="underline">Selecciona</span> o arrastra<br>tu archivo</p>
                                <p class="text-[11px] text-gray-800 mt-3 font-medium pointer-events-none">PDF, JPG o PNG </p>
                            </div>

                            
                            <?php renderBotonPrincipal([
                                'id' => 'btnAgregarArchivo',
                                'tag' => 'button',
                                'type' => 'button',
                                'onclick' => "document.getElementById('fileUpload').click()",
                                'slot' => '+',
                                'bgColor' => '#B90000',
                                'textColor' => '#FFFFFF',
                                'borderColor' => '#B90000',
                                'hoverBgColor' => '#FFFFFF',
                                'hoverTextColor' => '#B90000',
                                'extraClass' => 'hidden absolute top-4 right-4 w-11 h-10 justify-center p-0 text-[26px] font-light shadow-sm z-20 cursor-pointer',
                            ]); ?>

                            <?php renderBotonPrincipal([
                                'id' => 'btnEliminarSeleccion',
                                'tag' => 'button',
                                'type' => 'button',
                                'onclick' => 'eliminarSeleccionados()',
                                'slot' => '×',
                                'bgColor' => '#B90000',
                                'textColor' => '#FFFFFF',
                                'borderColor' => '#B90000',
                                'hoverBgColor' => '#FFFFFF',
                                'hoverTextColor' => '#B90000',
                                'extraClass' => 'hidden absolute top-4 right-4 w-11 h-10 justify-center p-0 text-[26px] font-light shadow-sm z-20 cursor-pointer',
                            ]); ?>
                            
                            <div id="fileListState" class="hidden flex-wrap items-start gap-4 w-full pt">
                                <div id="cardsContainer" class="flex flex-wrap gap-4"></div>
                            </div>

                            <?php renderInputPrincipal([
                                'type' => 'file',
                                'name' => 'archivo_colegiatura[]',
                                'id' => 'fileUpload',
                                'accept' => '.pdf, .jpg, .jpeg, .png',
                                'multiple' => true,
                                'extraClass' => 'hidden',
                            ]); ?>
                        </div>

                        <?php renderBotonPrincipal([
                            'icon' => $basePath . '/assets/img/paperplane.svg',
                            'slot' => 'Enviar',
                            'bgColor' => '#C90000',
                            'textColor' => '#F9FAFB',
                            'borderColor' => '#C90000',
                            'hoverBgColor' => '#F9FAFB',
                            'hoverTextColor' => '#C90000',
                            'iconColor' => '#F9FAFB',
                            'iconHoverColor' => '#C90000',
                            'tag' => 'button',
                            'type' => 'submit',
                            'extraClass' => 'w-full justify-center font-bold mt-6',
                        ]); ?>
                    </form>

                </div>

            </div>

            <div id="modalRenombrar" class="hidden fixed inset-0 bg-black/40 z-[100] flex items-center justify-center backdrop-blur-[2px]">
                <div class="bg-white rounded-[16px] p-6 w-[90%] max-w-[400px] shadow-2xl">
                    <h3 class="text-[16px] font-bold text-black mb-4">Cambiar nombre del archivo</h3>
                    
                    <div class="mb-5">
                        <?php renderInputPrincipal([
                            'tag' => 'input',
                            'type' => 'text',
                            'name' => 'nuevo_nombre_archivo',
                            'id' => 'inputNuevoNombre',
                            'extraClass' => 'text-[14px] text-black bg-white border border-gray-300 rounded-[8px]',
                            'bgColor' => '#FFFFFF',
                            'textColor' => '#111111',
                            'borderColor' => '#D1D5DB',
                            'focusBorderColor' => '#D35454',
                        ]); ?>
                        <?php renderInputPrincipal([
                            'type' => 'hidden',
                            'name' => 'indice_renombrar',
                            'id' => 'indiceRenombrar',
                        ]); ?>
                    </div>

                    <div class="flex justify-end gap-3">
                        <?php renderBotonPrincipal([
                            'tag' => 'button',
                            'type' => 'button',
                            'onclick' => 'cerrarModal()',
                            'slot' => 'Cancelar',
                            'bgColor' => '#FFFFFF',
                            'textColor' => '#4B5563',
                            'borderColor' => '#FFFFFF',
                            'hoverBgColor' => '#F3F4F6',
                            'hoverTextColor' => '#4B5563',
                            'extraClass' => 'h-[38px] px-5 py-0 text-[13px] font-medium',
                        ]); ?>
                        <?php renderBotonPrincipal([
                            'tag' => 'button',
                            'type' => 'button',
                            'onclick' => 'guardarNombre()',
                            'slot' => 'Guardar',
                            'bgColor' => '#D35454',
                            'textColor' => '#FFFFFF',
                            'borderColor' => '#D35454',
                            'hoverBgColor' => '#FFFFFF',
                            'hoverTextColor' => '#D35454',
                            'extraClass' => 'h-[38px] px-5 py-0 text-[13px] font-medium shadow-sm',
                        ]); ?>
                    </div>
                </div>
            </div>

            <div id="modalLimiteTamano" class="hidden fixed inset-0 bg-black/40 z-[100] flex items-center justify-center backdrop-blur-[2px]">
    
                <div class="bg-[#FFF5F5] border-[2px] border-[#FF383C] rounded-[24px] p-6 w-[90%] max-w-[380px] text-center transform transition-all">
                    
                    <svg class="h-16 w-16 text-[#FF3B30] mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>

                    <h3 id="tituloModalLimite" class="text-[22px] font-medium text-[#FF3B30] mb-2 tracking-wide">¡Cuidado!</h3>
                    
                    <p id="textoModalLimite" class="text-[14px] text-[#FF3B30] mb-6 font-light leading-relaxed">
                        Este elemento superará el límite de forma definitiva.
                    </p>
                    
                    <div class="flex justify-center">
                        <?php renderBotonPrincipal([
                            'tag' => 'button',
                            'type' => 'button',
                            'onclick' => 'cerrarModalLimite()',
                            'slot' => 'Entendido',
                            'bgColor' => '#FF3B30',
                            'textColor' => '#FFFFFF',
                            'borderColor' => '#FF3B30',
                            'hoverBgColor' => '#FFFFFF',
                            'hoverTextColor' => '#FF3B30',
                            'extraClass' => 'h-[42px] px-8 py-0 text-[14px] font-medium shadow-sm',
                        ]); ?>
                    </div>
                    
                </div>

                
            </div>
            
            <!-- 1. MODAL DE PROCESANDO (SPINNER) -->
            <div id="loading-modal" class="hidden fixed inset-0 z-[100] flex items-center justify-center bg-black bg-opacity-50 backdrop-blur-[2px]">
                <div class="bg-white w-[90%] max-w-sm rounded-2xl shadow-2xl p-8 text-center">
                    <div class="flex justify-center mb-4">
                        <div class="w-16 h-16 border-4 border-red-200 border-t-red-600 rounded-full animate-spin"></div>
                    </div>
                    <h2 class="text-xl font-bold text-gray-800 mb-2">Procesando solicitud</h2>
                    <p class="text-gray-500 text-sm">Espere un momento mientras se registran los datos...</p>
                </div>
            </div>

            <!-- 2. MODAL DE ÉXITO (EL QUE ME PASASTE) -->
            <div id="success-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50 backdrop-blur-[2px]">
                <div class="bg-[#EEF7F0] p-6 rounded-[20px] shadow-lg max-w-sm w-full mx-4 text-center border border-green-400">
                    <div class="text-green-500 mb-4 flex justify-center">
                        <svg class="w-14 h-14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4M12 22C6.477 22 2 17.523 2 12S6.477 2 12 2s10 4.477 10 10-4.477 10-10 10z" />
                        </svg>
                    </div>
                    <h2 class="text-green-600 font-bold text-xl mb-2">¡Éxito!</h2>
                    <p class="text-green-600 text-[14px] mb-6">Tu cambio se ha guardado de manera exitosa.</p>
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

        </section>
    </main>

    <!-- ==================== FOOTER ==================== -->
    <?php include dirname(__DIR__, 2) . '/includes/public/footer.php'; ?>

    <script>
        document.addEventListener("DOMContentLoaded", () => {
            
            /* =================================================================
            1. LÓGICA DEL DROPZONE DE ARCHIVOS
            ================================================================= */
            
            const zonaSoltar = document.getElementById('dropZone');
            const entradaArchivo = document.getElementById('fileUpload');
            const estadoSubida = document.getElementById('uploadState');
            const estadoListaArchivos = document.getElementById('fileListState');
            const contenedorTarjetas = document.getElementById('cardsContainer');
            let archivosSeleccionados = [];

            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(nombreEvento => {
                if(zonaSoltar) zonaSoltar.addEventListener(nombreEvento, prevenirPorDefecto, false);
            });

            function prevenirPorDefecto(e) {
                e.preventDefault();
                e.stopPropagation();
            }

            ['dragenter', 'dragover'].forEach(nombreEvento => {
                if(zonaSoltar) zonaSoltar.addEventListener(nombreEvento, () => zonaSoltar.classList.add('bg-blue-50'));
            });
            ['dragleave', 'drop'].forEach(nombreEvento => {
                if(zonaSoltar) zonaSoltar.addEventListener(nombreEvento, () => zonaSoltar.classList.remove('bg-blue-50'));
            });

            if(zonaSoltar) zonaSoltar.addEventListener('drop', (e) => manejarArchivos(e.dataTransfer.files));
            if(entradaArchivo) entradaArchivo.addEventListener('change', function() { manejarArchivos(this.files); });

            const MAX_MB_LIMIT = <?php echo (int) $maxMBSubidaColegiatura; ?>;

            function manejarArchivos(archivos) {
                if (archivos.length === 0) return;

                const MAX_TOTAL_BYTES = MAX_MB_LIMIT * 1024 * 1024;
                let pesoTotalActual = archivosSeleccionados.reduce((acumulador, archivo) => acumulador + archivo.size, 0);
                let archivosRechazados = [];

                Array.from(archivos).forEach(archivo => {
                    if (pesoTotalActual + archivo.size > MAX_TOTAL_BYTES) {
                        archivosRechazados.push(archivo.name);
                    } else {
                        if (!archivosSeleccionados.find(a => a.name === archivo.name)) {
                            archivosSeleccionados.push(archivo);
                            pesoTotalActual += archivo.size; 
                        }
                    }
                });

                if (archivosRechazados.length > 0) {
                    abrirModalLimite(archivosRechazados);
                }

                // Quitar el color rojo de error si ya hay archivos válidos
                const dropZone = document.getElementById('dropZone');
                if (dropZone && archivosSeleccionados.length > 0) {
                    dropZone.classList.remove('border-red-500', 'bg-red-50/30');
                    dropZone.classList.add('border-[#2196F3]');
                }

                actualizarTransferenciaDatos();
                dibujarTarjetas();
            }

            window.abrirModalLimite = function(archivosRechazados) {
                const titulo = document.getElementById('tituloModalLimite');
                const texto = document.getElementById('textoModalLimite');
                titulo.textContent = "¡Cuidado!";

                if (archivosRechazados.length === 1) {
                    texto.innerHTML = `El archivo <span class="font-bold">"${archivosRechazados[0]}"</span> no se puede agregar porque superaría el límite total de ${MAX_MB_LIMIT} MB.`;
                } else {
                    texto.innerHTML = `No se pudieron agregar <span class="font-bold">${archivosRechazados.length} archivos</span> porque superarían el límite total de ${MAX_MB_LIMIT} MB.`;
                }
                document.getElementById('modalLimiteTamano').classList.remove('hidden');
            };

            window.cerrarModalLimite = function() {
                document.getElementById('modalLimiteTamano').classList.add('hidden');
            };

            function actualizarTransferenciaDatos() {
                const transferencia = new DataTransfer();
                archivosSeleccionados.forEach(archivo => transferencia.items.add(archivo));
                entradaArchivo.files = transferencia.files;
            }

            function dibujarTarjetas() {
                const botonMas = document.getElementById('btnAgregarArchivo');

                if (archivosSeleccionados.length === 0) {
                    estadoSubida.classList.remove('hidden');
                    estadoListaArchivos.classList.add('hidden');
                    estadoListaArchivos.classList.remove('flex');
                    contenedorTarjetas.innerHTML = '';
                    if (botonMas) botonMas.classList.add('hidden');
                    return;
                }

                estadoSubida.classList.add('hidden');
                estadoListaArchivos.classList.remove('hidden');
                estadoListaArchivos.classList.add('flex', 'items-start'); 
                if (botonMas) botonMas.classList.remove('hidden');
                contenedorTarjetas.innerHTML = ''; 

                archivosSeleccionados.forEach((archivo, indice) => {
                    let peso = (archivo.size / 1024).toFixed(0) + ' KB';
                    if (archivo.size > 1024 * 1024) {
                        peso = (archivo.size / (1024 * 1024)).toFixed(1) + ' MB';
                    }

                    let ext = archivo.name.split('.').pop().toUpperCase();
                    if (ext.length > 4) ext = 'FILE';

                    const tarjetaHTML = `
                        <div class="w-[160px] bg-white border border-gray-200 rounded-[12px] p-3 flex flex-col items-center relative shadow-sm transition-all hover:border-gray-300">
                            <div class="relative flex justify-between items-start w-full mb-3">
                                <button type="button" onclick="toggleMenu(event, ${indice})" class="text-black font-bold text-xl leading-none -mt-3 tracking-widest cursor-pointer hover:text-gray-500 px-1 pb-2">...</button>
                                <div id="menu-${indice}" class="hidden absolute top-4 left-0 w-[130px] bg-white border border-gray-200 rounded-[8px] shadow-lg z-30 overflow-hidden text-left">
                                    <button type="button" onclick="renombrarArchivo(${indice})" class="w-full text-left whitespace-nowrap px-4 py-2 text-[12px] font-medium text-gray-700 hover:bg-gray-100 transition-colors">Cambiar Nombre</button>
                                    <div class="w-full h-[1px] bg-gray-200"></div>
                                    <button type="button" onclick="eliminarArchivo(${indice})" class="w-full text-left px-4 py-2 text-[12px] font-medium text-red-600 hover:bg-red-50 transition-colors">Eliminar</button>
                                </div>
                                <input type="checkbox" onchange="evaluarSeleccion()" onclick="event.stopPropagation()" class="file-checkbox accent-[#D35454] cursor-pointer w-4 h-4" />
                            </div>
                            <svg class="w-12 h-12 text-black mb-3" viewBox="0 0 24 24" fill="currentColor">
                                <path d="M19 3H5C3.89543 3 3 3.89543 3 5V19C3 20.1046 3.89543 21 5 21H19C20.1046 21 21 20.1046 21 19V5C21 3.89543 20.1046 3 19 3ZM5 19V17.5858L8.29289 14.2929C8.68342 13.9024 9.31658 13.9024 9.70711 14.2929L13.4142 18H5ZM19 19H16.2426L11.1213 13.8787C10.7308 13.4882 10.0976 13.4882 9.70711 13.8787L7.41421 16.1716V5H19V19ZM14 9C14 10.1046 13.1046 11 12 11C10.8954 11 10 10.1046 10 9C10 7.89543 10.8954 7 12 7C13.1046 7 14 7.89543 14 9Z"></path>
                            </svg>
                            <div class="w-full h-[1px] bg-gray-200 mb-3"></div>
                            <p class="text-[12px] font-medium text-black truncate w-full text-left mb-3" title="${archivo.name}">${archivo.name}</p>
                            <div class="flex justify-between items-center w-full mt-auto">
                                <span class="text-[11px] font-medium text-black">${peso}</span>
                                <span class="text-[10px] bg-[#DCE36F] text-black px-3 py-1 rounded-[6px] font-bold tracking-wide">${ext}</span>
                            </div>
                        </div>
                    `;
                    contenedorTarjetas.insertAdjacentHTML('beforeend', tarjetaHTML);
                });
            }

            window.eliminarArchivo = function(indice) {
                archivosSeleccionados.splice(indice, 1);
                actualizarTransferenciaDatos();
                dibujarTarjetas();
            };

            window.toggleMenu = function(evento, indice) {
                evento.stopPropagation();
                document.querySelectorAll('[id^="menu-"]').forEach(menu => {
                    if (menu.id !== `menu-${indice}`) menu.classList.add('hidden');
                });
                const menuActual = document.getElementById(`menu-${indice}`);
                if (menuActual) menuActual.classList.toggle('hidden');
            };

            document.addEventListener('click', () => {
                document.querySelectorAll('[id^="menu-"]').forEach(menu => {
                    menu.classList.add('hidden');
                });
            });

            window.evaluarSeleccion = function() {
                const checkboxes = document.querySelectorAll('.file-checkbox');
                const btnAgregar = document.getElementById('btnAgregarArchivo');
                const btnEliminar = document.getElementById('btnEliminarSeleccion');
                
                let haySeleccionados = false;
                checkboxes.forEach(cb => { if(cb.checked) haySeleccionados = true; });

                if(haySeleccionados) {
                    btnAgregar.classList.add('hidden');
                    btnEliminar.classList.remove('hidden');
                } else {
                    btnEliminar.classList.add('hidden');
                    btnAgregar.classList.remove('hidden');
                }
            };

            window.eliminarSeleccionados = function() {
                const checkboxes = document.querySelectorAll('.file-checkbox');
                for (let i = checkboxes.length - 1; i >= 0; i--) {
                    if (checkboxes[i].checked) {
                        archivosSeleccionados.splice(i, 1);
                    }
                }
                actualizarTransferenciaDatos();
                dibujarTarjetas();
                evaluarSeleccion();
            };

            window.renombrarArchivo = function(indice) {
                const archivoOriginal = archivosSeleccionados[indice];
                const ultimoPunto = archivoOriginal.name.lastIndexOf('.');
                const nombreActualSinExt = ultimoPunto !== -1 ? archivoOriginal.name.substring(0, ultimoPunto) : archivoOriginal.name;
                
                document.getElementById(`menu-${indice}`).classList.add('hidden');
                document.getElementById('inputNuevoNombre').value = nombreActualSinExt;
                document.getElementById('indiceRenombrar').value = indice;
                document.getElementById('modalRenombrar').classList.remove('hidden');
                document.getElementById('inputNuevoNombre').focus();
            };

            window.cerrarModal = function() {
                document.getElementById('modalRenombrar').classList.add('hidden');
            };

            window.guardarNombre = function() {
                const indice = document.getElementById('indiceRenombrar').value;
                const nuevoNombreInput = document.getElementById('inputNuevoNombre').value.trim();
                
                if (nuevoNombreInput !== "") {
                    const archivoOriginal = archivosSeleccionados[indice];
                    const ultimoPunto = archivoOriginal.name.lastIndexOf('.');
                    const extension = ultimoPunto !== -1 ? archivoOriginal.name.substring(ultimoPunto) : '';
                    
                    const nuevoArchivo = new File([archivoOriginal], nuevoNombreInput + extension, {
                        type: archivoOriginal.type,
                        lastModified: archivoOriginal.lastModified
                    });
                    
                    archivosSeleccionados[indice] = nuevoArchivo;
                    actualizarTransferenciaDatos();
                    dibujarTarjetas();
                }
                cerrarModal();
            };

            /* =================================================================
            2. LÓGICA DEL CALENDARIO PERSONALIZADO (DATEPICKER)
            ================================================================= */
            
            const inputFecha = document.getElementById('customDateInput');
            const menuCalendario = document.getElementById('calendarDropdown');
            const textoFechaVisible = inputFecha;
            const inputFechaReal = document.getElementById('realDateInput');
            
            const datePickerContainer = document.getElementById('datePickerContainer');
            const mensajeErrorFecha = datePickerContainer ? datePickerContainer.querySelector('.msg-error') : null; 
            
            const textoMesAno = document.getElementById('monthYearDisplay');
            const botonTitulo = document.getElementById('titleToggle');
            const iconoTitulo = document.getElementById('titleIcon');
            const btnAnterior = document.getElementById('prevMonth');
            const btnSiguiente = document.getElementById('nextMonth');
            
            const cabeceraDias = document.getElementById('daysHeader');
            const cuadriculaDias = document.getElementById('datesGrid');
            const cuadriculaMeses = document.getElementById('monthsGrid');
            const cuadriculaAnos = document.getElementById('yearsGrid');

            const hoy = new Date();
            hoy.setHours(0, 0, 0, 0); 
            
            const limiteMaximo = new Date(hoy);
            limiteMaximo.setFullYear(hoy.getFullYear() - 18);
            
            const limiteMinimo = new Date(hoy);
            limiteMinimo.setFullYear(hoy.getFullYear() - 110);
            
            let fechaActual = new Date(limiteMaximo); 
            let fechaSeleccionada = null;
            let vistaActual = 'dias'; 
            let inicioRangoAnos = fechaActual.getFullYear() - 4; 

            const nombresMeses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
            const mesesCortos = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

            function limpiarErrorFecha() {
                if(mensajeErrorFecha) mensajeErrorFecha.classList.add('hidden');
                if(inputFecha) inputFecha.classList.replace('border-red-500', 'border-gray-300');
            }

            function renderizarVista() {
                if (vistaActual === 'dias') dibujarDias();
                else if (vistaActual === 'meses') dibujarMeses();
                else if (vistaActual === 'anos') dibujarAnos();
            }

            function dibujarDias() {
                if(!cabeceraDias) return;
                cabeceraDias.style.display = 'grid';
                cuadriculaDias.style.display = 'grid';
                cuadriculaMeses.style.display = 'none';
                cuadriculaAnos.style.display = 'none';
                iconoTitulo.style.transform = 'rotate(0deg)';

                const ano = fechaActual.getFullYear();
                const mes = fechaActual.getMonth();
                textoMesAno.textContent = `${nombresMeses[mes]} ${ano}`;

                cuadriculaDias.innerHTML = '';
                const primerDia = new Date(ano, mes, 1).getDay();
                const diasEnMes = new Date(ano, mes + 1, 0).getDate();

                for (let i = 0; i < primerDia; i++) {
                    cuadriculaDias.innerHTML += `<div></div>`;
                }

                for (let i = 1; i <= diasEnMes; i++) {
                    const fechaIteracion = new Date(ano, mes, i);
                    const estaFueraDeRango = fechaIteracion > limiteMaximo || fechaIteracion < limiteMinimo;
                    const esSeleccionado = fechaSeleccionada && fechaSeleccionada.getDate() === i && fechaSeleccionada.getMonth() === mes && fechaSeleccionada.getFullYear() === ano;
                    
                    const cajaDia = document.createElement('div');
                    cajaDia.textContent = i;
                    
                    if (estaFueraDeRango) {
                        cajaDia.className = `w-8 h-8 mx-auto flex items-center justify-center rounded-full text-[13px] text-gray-300 cursor-not-allowed`;
                    } else {
                        cajaDia.className = `w-8 h-8 mx-auto flex items-center justify-center rounded-full text-[13px] cursor-pointer transition-colors ${esSeleccionado ? 'bg-red-500 text-white font-bold' : 'text-gray-700 hover:bg-red-50 hover:text-red-500'}`;
                        
                        cajaDia.addEventListener('click', () => {
                            fechaSeleccionada = new Date(ano, mes, i);
                            textoFechaVisible.value = `${String(i).padStart(2, '0')}/${String(mes + 1).padStart(2, '0')}/${ano}`;
                            textoFechaVisible.classList.replace('text-gray-500', 'text-black');
                            inputFechaReal.value = `${ano}-${String(mes + 1).padStart(2, '0')}-${String(i).padStart(2, '0')}`;
                            
                            limpiarErrorFecha(); 
                            // También disparamos un evento change manual para que la validación general se entere
                            inputFechaReal.dispatchEvent(new Event('change', { bubbles: true }));
                            menuCalendario.classList.add('hidden');
                        });
                    }
                    cuadriculaDias.appendChild(cajaDia);
                }
            }

            function dibujarMeses() {
                cabeceraDias.style.display = 'none';
                cuadriculaDias.style.display = 'none';
                cuadriculaMeses.style.display = 'grid';
                cuadriculaAnos.style.display = 'none';
                iconoTitulo.style.transform = 'rotate(90deg)';

                const ano = fechaActual.getFullYear();
                textoMesAno.textContent = `${ano}`;
                cuadriculaMeses.innerHTML = '';

                mesesCortos.forEach((mes, indice) => {
                    const esFuturo = ano > limiteMaximo.getFullYear() || (ano === limiteMaximo.getFullYear() && indice > limiteMaximo.getMonth());
                    const esPasado = ano < limiteMinimo.getFullYear() || (ano === limiteMinimo.getFullYear() && indice < limiteMinimo.getMonth());
                    const estaFueraDeRango = esFuturo || esPasado;

                    const esSeleccionado = fechaSeleccionada && fechaSeleccionada.getMonth() === indice && fechaSeleccionada.getFullYear() === ano;
                    
                    const cajaMes = document.createElement('div');
                    cajaMes.textContent = mes;

                    if (estaFueraDeRango) {
                        cajaMes.className = `py-2 rounded-[8px] text-[13px] font-medium text-gray-300 cursor-not-allowed text-center`;
                    } else {
                        cajaMes.className = `py-2 rounded-[8px] text-[13px] font-medium cursor-pointer transition-colors text-center ${esSeleccionado ? 'bg-red-500 text-white' : 'text-gray-700 hover:bg-red-50 hover:text-red-500'}`;
                        cajaMes.addEventListener('click', () => {
                            fechaActual.setMonth(indice);
                            vistaActual = 'dias';
                            renderizarVista();
                        });
                    }
                    cuadriculaMeses.appendChild(cajaMes);
                });
            }

            function dibujarAnos() {
                cabeceraDias.style.display = 'none';
                cuadriculaDias.style.display = 'none';
                cuadriculaMeses.style.display = 'none';
                cuadriculaAnos.style.display = 'grid';
                iconoTitulo.style.transform = 'rotate(90deg)';

                const finAno = inicioRangoAnos + 11;
                textoMesAno.textContent = `${inicioRangoAnos} - ${finAno}`;
                cuadriculaAnos.innerHTML = '';

                for (let i = inicioRangoAnos; i <= finAno; i++) {
                    const estaFueraDeRango = i > limiteMaximo.getFullYear() || i < limiteMinimo.getFullYear(); 
                    const esSeleccionado = fechaSeleccionada && fechaSeleccionada.getFullYear() === i;
                    
                    const cajaAno = document.createElement('div');
                    cajaAno.textContent = i;

                    if (estaFueraDeRango) {
                        cajaAno.className = `py-2 rounded-[8px] text-[13px] font-medium text-gray-300 cursor-not-allowed text-center`;
                    } else {
                        cajaAno.className = `py-2 rounded-[8px] text-[13px] font-medium cursor-pointer transition-colors text-center ${esSeleccionado ? 'bg-red-500 text-white' : 'text-gray-700 hover:bg-red-50 hover:text-red-500'}`;
                        cajaAno.addEventListener('click', () => {
                            fechaActual.setFullYear(i);
                            vistaActual = 'meses';
                            renderizarVista();
                        });
                    }
                    cuadriculaAnos.appendChild(cajaAno);
                }
            }

            if(inputFecha) {
                inputFecha.addEventListener('click', () => {
                    menuCalendario.classList.toggle('hidden');
                    if (!menuCalendario.classList.contains('hidden')) {
                        vistaActual = 'dias';
                        fechaActual = fechaSeleccionada ? new Date(fechaSeleccionada) : new Date(limiteMaximo);
                        renderizarVista();
                    }
                });
            }

            if(botonTitulo) {
                botonTitulo.addEventListener('click', () => {
                    if (vistaActual === 'dias') {
                        vistaActual = 'anos';
                        inicioRangoAnos = fechaActual.getFullYear() - 4; 
                        renderizarVista();
                    }
                });
            }

            if(btnAnterior) {
                btnAnterior.addEventListener('click', (evento) => {
                    evento.stopPropagation();
                    if (vistaActual === 'dias') {
                        if (fechaActual.getFullYear() > limiteMinimo.getFullYear() || (fechaActual.getFullYear() === limiteMinimo.getFullYear() && fechaActual.getMonth() > limiteMinimo.getMonth())) {
                            fechaActual.setMonth(fechaActual.getMonth() - 1);
                        }
                    }
                    else if (vistaActual === 'anos') {
                        if (inicioRangoAnos > limiteMinimo.getFullYear() - 12) {
                            inicioRangoAnos -= 12;
                        }
                    }
                    renderizarVista();
                });
            }

            if(btnSiguiente) {
                btnSiguiente.addEventListener('click', (evento) => {
                    evento.stopPropagation();
                    if (vistaActual === 'dias') {
                        if (fechaActual.getFullYear() < limiteMaximo.getFullYear() || (fechaActual.getFullYear() === limiteMaximo.getFullYear() && fechaActual.getMonth() < limiteMaximo.getMonth())) {
                            fechaActual.setMonth(fechaActual.getMonth() + 1);
                        }
                    }
                    else if (vistaActual === 'anos') {
                        if (inicioRangoAnos + 12 <= limiteMaximo.getFullYear()) {
                            inicioRangoAnos += 12;
                        }
                    }
                    renderizarVista();
                });
            }

            document.addEventListener('click', (evento) => {
                if (inputFecha && menuCalendario && !inputFecha.contains(evento.target) && !menuCalendario.contains(evento.target)) {
                    menuCalendario.classList.add('hidden');
                }
            });


            /* =================================================================
            3. LÓGICA DE VALIDACIÓN DE FORMULARIO Y ENVÍO MEJORADA
            ================================================================= */
            const formulario = document.getElementById('form');

            if(formulario) {
                formulario.addEventListener('submit', function(e) {
                    e.preventDefault(); 
                    
                    let formValido = true;
                    const grupos = document.querySelectorAll('.input-group');

                    grupos.forEach(grupo => {
                        const input = grupo.querySelector('.input-validar');
                        const contenedorError = grupo.querySelector('.msg-error');
                        const textoError = grupo.querySelector('.msg-error span'); 
                        
                        if (input && contenedorError && textoError) {
                            const valor = input.value.trim();
                            let elementoVisual = input;
                            let errorDetectado = false;
                            let mensaje = "";

                            if (input.id === 'realDateInput') {
                                elementoVisual = document.getElementById('customDateInput');
                            }

                            // --- REGLAS DE VALIDACIÓN ---
                            if (valor === '') {
                                // Si está vacío, solo marcamos error si NO es el teléfono
                                if (input.name !== 'telefono') {
                                    errorDetectado = true;
                                    mensaje = "Este campo es obligatorio";
                                }
                            } 
                            else if (input.type === 'email' || input.name === 'correo') {
                                const regexEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                                if (!regexEmail.test(valor)) {
                                    errorDetectado = true;
                                    mensaje = "Ingrese un correo válido";
                                }
                            }
                            else if (input.name === 'telefono' || input.name === 'celular') {
                                // Esta validación solo saltará si el usuario decidió escribir algo en el teléfono (porque ya pasó el bloque de arriba)
                                if (valor.length !== 9) {
                                    errorDetectado = true;
                                    mensaje = "Debe tener exactamente 9 dígitos";
                                }
                            }
                            // 4. Validar Documento según el Tipo
                            else if (input.name === 'numero_documento') {
                                const selectDoc = document.getElementsByName('tipo_documento')[0];
                                const tipoDoc = selectDoc ? selectDoc.value : null; // Asumimos: 1=DNI, 2=CE, 3=Pasaporte
                                
                                // Regla para DNI
                                if (tipoDoc == "1") { 
                                    const regexDNI = /^[0-9]{8}$/;
                                    if (!regexDNI.test(valor)) {
                                        errorDetectado = true;
                                        mensaje = "El DNI debe tener exactamente 8 números";
                                    }
                                } 
                                // Regla para Carné de Extranjería (CE)
                                else if (tipoDoc == "2") { 
                                    const regexCE = /^[0-9A-Za-z]{9}$/;
                                    if (!regexCE.test(valor)) {
                                        errorDetectado = true;
                                        mensaje = "El CE debe tener exactamente 9 caracteres";
                                    }
                                } 
                                // Regla para Pasaporte
                                else if (tipoDoc == "3") { 
                                    if (valor.length < 8 || valor.length > 12) {
                                        errorDetectado = true;
                                        mensaje = "El Pasaporte debe tener entre 8 y 12 caracteres";
                                    }
                                }
                                // Regla general (por si hay otro tipo de documento o no seleccionó ninguno aún)
                                else {
                                    if (valor.length < 5) {
                                        errorDetectado = true;
                                        mensaje = "El documento ingresado es demasiado corto";
                                    }
                                }
                            }
                            // 5. Validar Número de Hijos (No negativos)
                            else if (input.name === 'col_nro_hijos') {
                                if (parseInt(valor) < 0) {
                                    errorDetectado = true;
                                    mensaje = "El número no puede ser negativo";
                                }
                            }

                            // --- APLICAR ESTADOS VISUALES ---
                            if (errorDetectado) {
                                textoError.textContent = mensaje; 
                                elementoVisual.classList.remove('border-gray-300');
                                elementoVisual.classList.add('border-red-500', 'bg-red-50/30');
                                contenedorError.classList.remove('hidden');
                                formValido = false;
                            } else {
                                elementoVisual.classList.add('border-gray-300');
                                elementoVisual.classList.remove('border-red-500', 'bg-red-50/30');
                                contenedorError.classList.add('hidden');
                            }
                        }
                    });

                    // Validar DropZone
                    const dropZone = document.getElementById('dropZone');
                    if (typeof archivosSeleccionados !== 'undefined' && archivosSeleccionados.length === 0) {
                        if (dropZone) {
                            dropZone.classList.remove('border-[#2196F3]');
                            dropZone.classList.add('border-red-500', 'bg-red-50/30');
                        }
                        formValido = false;
                    }

                    if (formValido) {
                        // Mostramos el modal de carga (spinner) antes de que la página se vaya al servidor
                        const loadingModal = document.getElementById('loading-modal');
                        if (loadingModal) loadingModal.classList.remove('hidden');
                        
                        // Enviamos el formulario
                        formulario.submit();
                    } else {
                        const primerError = document.querySelector('.border-red-500');
                        if (primerError) primerError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                });

                // --- LIMPIAR ERRORES DINÁMICAMENTE AL ESCRIBIR/SELECCIONAR ---
                ['input', 'change'].forEach(nombreEvento => {
                    formulario.addEventListener(nombreEvento, function(e) {
                        const grupo = e.target.closest('.input-group');
                        if (grupo) {
                            let elementoVisual = e.target;
                            const msgError = grupo.querySelector('.msg-error');

                            if (e.target.id === 'realDateInput') {
                                elementoVisual = document.getElementById('customDateInput');
                            }

                            if (elementoVisual.classList.contains('input-validar') || elementoVisual.id === 'customDateInput') {
                                elementoVisual.classList.add('border-gray-300');
                                elementoVisual.classList.remove('border-red-500', 'bg-red-50/30');
                            }
                            
                            if (msgError) {
                                msgError.classList.add('hidden');
                            }
                        }
                    });
                });
            }

            /* =================================================================
            4. LÓGICA DE SELECTS ANIDADOS (UBIGEO)
            ================================================================= */
            const dataUbigeo = <?php echo json_encode($listaTodosUbigeos, JSON_UNESCAPED_UNICODE); ?> || [];

            const selectDep = document.querySelector('select[name="departamento"]');
            const selectProv = document.querySelector('select[name="provincia"]');
            const selectDist = document.querySelector('select[name="distrito"]'); 

            if (selectDep && selectProv && selectDist) {
                selectDep.addEventListener('change', function() {
                    const depSeleccionado = this.value;
                    selectProv.innerHTML = '<option value="">Seleccione</option>';
                    selectDist.innerHTML = '<option value="">Seleccione</option>';

                    if (depSeleccionado) {
                        const provinciasFiltradas = dataUbigeo.filter(u => u.ubigeo_dep === depSeleccionado);
                        const provinciasUnicas = [...new Set(provinciasFiltradas.map(u => u.ubigeo_prov))];

                        provinciasUnicas.forEach(prov => {
                            const option = document.createElement('option');
                            option.value = prov;
                            option.textContent = prov;
                            selectProv.appendChild(option);
                        });
                    }
                });

                selectProv.addEventListener('change', function() {
                    const depSeleccionado = selectDep.value;
                    const provSeleccionada = this.value;
                    
                    selectDist.innerHTML = '<option value="">Seleccione</option>';

                    if (depSeleccionado && provSeleccionada) {
                        const distritos = dataUbigeo.filter(u => u.ubigeo_dep === depSeleccionado && u.ubigeo_prov === provSeleccionada);
                        distritos.forEach(dist => {
                            const option = document.createElement('option');
                            option.value = dist.ubigeo_id; 
                            option.textContent = dist.ubigeo_dis;
                            selectDist.appendChild(option);
                        });
                    }
                });
            }

            /* =================================================================
            5. LÓGICA DINÁMICA DE TIPO DE DOCUMENTO
            ================================================================= */
            const selectTipoDoc = document.querySelector('select[name="tipo_documento"]');
            const inputNumDoc = document.querySelector('input[name="numero_documento"]');

            if (selectTipoDoc && inputNumDoc) {
                // Evento 1: Cuando el usuario cambia el tipo de documento en el desplegable
                selectTipoDoc.addEventListener('change', function() {
                    inputNumDoc.value = ''; // Limpiamos el input por seguridad
                    
                    // Asumimos que ID 1 es DNI y 2 es Carné de Extranjería
                    if (this.value == "1") { 
                        inputNumDoc.setAttribute('maxlength', '8');
                        inputNumDoc.setAttribute('placeholder', 'Ej: 76543210');
                    } else if (this.value == "2") { 
                        inputNumDoc.setAttribute('maxlength', '9');
                        inputNumDoc.setAttribute('placeholder', 'Ej: 001234567');
                    } else {
                        inputNumDoc.setAttribute('maxlength', '12');
                        inputNumDoc.setAttribute('placeholder', 'Ingrese su documento');
                    }
                    
                    // Apagamos cualquier error rojo previo al cambiar
                    inputNumDoc.dispatchEvent(new Event('input', { bubbles: true }));
                });

                // Evento 2: Restringir teclas MIENTRAS el usuario escribe
                inputNumDoc.addEventListener('input', function() {
                    // Bloqueamos absolutamente todo lo que no sea un número (0 al 9) 
                    // sin importar el tipo de documento seleccionado
                    this.value = this.value.replace(/[^0-9]/g, '');
                });
            }


        });
    </script>

    <?php if ($registroExitoso): ?>
    <script>
        document.addEventListener("DOMContentLoaded", () => {
            // Mostramos el nuevo modal de éxito
            const modalExito = document.getElementById('success-modal');
            if (modalExito) modalExito.classList.remove('hidden');

            // Configuramos el botón "Aceptar" del modal de éxito
            const btnSuccess = document.getElementById('btn-success');
            if (btnSuccess) {
                btnSuccess.addEventListener('click', function() {
                    // Ocultamos el modal sin recargar
                    modalExito.classList.add('hidden');
                    
                    // Limpiamos el estado POST del navegador de forma invisible.
                    // Así, si presionan F5, no se duplican los datos en la base de datos.
                    if (window.history.replaceState) {
                        window.history.replaceState(null, null, window.location.pathname);
                    }
                });
            }
        });
    </script>
    <?php endif; ?>

    <?php if ($mensajeError !== ""): ?>
    <script>
        // Si quieres, un alert simple si la base de datos falla
        alert("Ocurrió un error al guardar en la base de datos: <?= addslashes($mensajeError) ?>");
    </script>
    <?php endif; ?>

</body>
</html>

</body>
</html>
