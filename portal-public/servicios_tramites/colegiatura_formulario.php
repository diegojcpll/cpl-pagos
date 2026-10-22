<?php

// /portal-public/servicios_tramites/colegiatura_formulario.php 

// 1. LOS ERRORES SE REGISTRAN EN EL SERVIDOR (no se muestran en pantalla)
error_reporting(E_ALL);
ini_set('display_errors', '0'); // los detalles técnicos van al registro del servidor, no al visitante
ini_set('log_errors', '1');

// Incluir configuración centralizada de rutas base
require_once dirname(__DIR__, 2) . '/config/basePath.php'; 
require_once dirname(__DIR__, 2) . '/core/lib/DocumentoIdentidad.php';
require_once dirname(__DIR__, 2) . '/core/lib/SubidaSegura.php';
require_once dirname(__DIR__, 2) . '/core/lib/RequisitosPostulante.php';
require_once dirname(__DIR__, 2) . '/core/lib/ColegiaturaMailer.php';
require_once dirname(__DIR__, 2) . '/core/db.php';
$pdo = DB::connect();
$key_cat = 'servicios';             // Nivel 1
$key_sub  = 'centro_tramites';      // Nivel 2
$key_page = 'colegiatura';          // Nivel 3 

// Sirve para redireccionar el home. Cuando quiera activar, hay que quitar o comentar esa linea
// header('Location: ' . BASE_PATH . '/portal-public/home/index.php');

// FORZAR A LA BASE DE DATOS A GRITAR SI HAY ERROR
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Límite de peso POR ARCHIVO (cada requisito lleva su propio archivo).
$maxBytesPorArchivo = SubidaSegura::MAX_BYTES_POR_DEFECTO;
$maxMBPorArchivo = (int) round($maxBytesPorArchivo / 1048576);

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
// El formulario se envía por fetch (cabecera X-Requested-With: fetch): así, si falta un documento o un archivo
// no sirve, el usuario ve el aviso sin perder lo que ya llenó. Sin JavaScript sigue funcionando el envío normal.
$esAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch');
$archivosMovidos = [];

if (!function_exists('cplRespuestaJson')) {
    function cplRespuestaJson(array $datos, int $codigo = 200): void
    {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Si $_POST llega vacío, lo que se intentó subir superó post_max_size.
    if (empty($_POST)) {
        $mensajeError = 'Los datos llegaron vacíos: lo que intentas subir pesa más de lo que permite el servidor ('
            . ini_get('post_max_size') . ' en total). Reduce el tamaño de los archivos e inténtalo de nuevo.';
        if ($esAjax) {
            cplRespuestaJson(['ok' => false, 'error' => $mensajeError], 413);
        }
    } else {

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

    // El número de documento respeta el largo y los caracteres de su tipo (mantenimiento «Tipo de documento de identidad»).
    require_once dirname(__DIR__, 2) . '/core/lib/DocumentoIdentidad.php';
    $errorDocumento = DocumentoIdentidad::validar((string) $tipo_doc, $num_doc);
    if ($errorDocumento !== null) {
        $mensajeError = $errorDocumento;
    } elseif ($correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $mensajeError = 'El correo electrónico no es válido.';
    }

    // --- 2. Documentos: un archivo por requisito (todos obligatorios) ---
    // Se revisa TODO antes de guardar nada. El servidor decide qué se pide según la nacionalidad declarada
    // (un extranjero presenta pasaporte o carné de extranjería en vez de DNI y Certificado Único Laboral).
    $documentosAGuardar = [];

    if ($mensajeError === '') {
        try {
            $extranjero = RequisitosPostulante::esExtranjero($pdo, $nacionalidad);
            $requisitosPedidos = RequisitosPostulante::paraPostulante($pdo, $extranjero);
        } catch (Throwable $eReq) {
            error_log('[Colegiatura] No se pudo leer el catálogo de requisitos (¿falta la migración?): ' . $eReq->getMessage());
            $requisitosPedidos = [];
            $mensajeError = 'El formulario se está actualizando. Inténtalo de nuevo en unos minutos.';
        }
    }

    if ($mensajeError === '') {
        $faltan = [];
        $problemas = [];

        foreach ($requisitosPedidos as $req) {
            $archivos = SubidaSegura::listaDeArchivos('doc_' . $req['req_id']);

            if (!$archivos) {
                $faltan[] = $req['nombre'];
                continue;
            }
            if (count($archivos) > $req['max']) {
                $problemas[] = $req['nombre'] . ': adjunta como máximo ' . $req['max'] . ' archivo(s).';
                continue;
            }

            foreach ($archivos as $a) {
                $etiqueta = $req['nombre'] . ' (' . SubidaSegura::nombreOriginalLimpio($a['name'], 60) . ')';

                if ($a['error'] !== UPLOAD_ERR_OK) {
                    $problemas[] = $etiqueta . ': ' . SubidaSegura::mensajeError($a['error']);
                    continue;
                }

                $r = SubidaSegura::inspeccionar($a['tmp_name'], $req['solo_imagen'], $maxBytesPorArchivo, $req['foto_perfil'] ? 300 : 0);
                if (!$r['ok']) {
                    $problemas[] = $etiqueta . ': ' . $r['error'];
                    continue;
                }

                $documentosAGuardar[$req['req_id']][] = ['tmp' => $a['tmp_name'], 'nombre' => $a['name']] + $r;
            }
        }

        if ($faltan) {
            $mensajeError = 'Falta adjuntar: ' . implode(', ', $faltan) . '.';
        } elseif ($problemas) {
            $mensajeError = implode("\n", $problemas);
        }
    }

    if ($mensajeError !== '' && $esAjax) {
        cplRespuestaJson(['ok' => false, 'error' => $mensajeError], 422);
    }

    if ($mensajeError === '') try {
        $pdo->beginTransaction();

        // --------------------------------------------------------
        // PASO A: INSERTAR EN LA TABLA GENERAL `tramite`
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

        // Las rutas de los archivos se completan más abajo, cuando ya se conoce el id del expediente.
        $sqlTramiteGen = "INSERT INTO tramite (
            tra_usuario_id,
            tra_tipo_tramite_id,
            tra_titulo,
            tra_descripcion,
            tra_costo,
            tra_estado,
            tra_archivo_path,
            tra_fecha_creacion
        ) VALUES (?, ?, ?, ?, ?, 'Pendiente', NULL, NOW())";

        $stmtGen = $pdo->prepare($sqlTramiteGen);
        $stmtGen->execute([
            $usuarioId,
            $tipoTramiteId,
            $tituloGeneral,
            $descripcionGeneral,
            $costoColegiatura
        ]);

        $traIdGeneral = (int)$pdo->lastInsertId();

        // --------------------------------------------------------
        // PASO B: INSERTAR EN `TRAMITE_COLEGIATURA`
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
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL)";

            $stmtTramiteColegiatura = $pdo->prepare($sqlTramiteColegiatura);
            $stmtTramiteColegiatura->execute([
                $traIdGeneral, $tipo_doc, $num_doc, $ga_id, $aseg_id, $sl_id, $nacionalidad,
                $ap_paterno, $ap_materno, $nombres, $correo, $direccion, $ubigeo,
                $genero, $estado_civil, $num_hijos, $telefono, $celular, $fecha_nacimiento
            ]);
        } else {
            $sqlTramiteColegiatura = "INSERT INTO TRAMITE_COLEGIATURA (
                tipo_dociden_id, per_nro_dociden, ga_id, aseg_id,
                sl_id, nac_nombre, per_ape_paterno, per_ape_materno, per_nombres, per_email, per_direccion,
                per_ubigeo, per_genero, per_estciv, per_num_hijos, per_telefono, per_celular, per_fecnac, rutas_pdf
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL)";

            $stmtTramiteColegiatura = $pdo->prepare($sqlTramiteColegiatura);
            $stmtTramiteColegiatura->execute([
                $tipo_doc, $num_doc, $ga_id, $aseg_id, $sl_id, $nacionalidad,
                $ap_paterno, $ap_materno, $nombres, $correo, $direccion, $ubigeo,
                $genero, $estado_civil, $num_hijos, $telefono, $celular, $fecha_nacimiento
            ]);
        }

        // ID del expediente de colegiatura recien creado (ultimo INSERT).
        $tcId = (int) $pdo->lastInsertId();

        // --------------------------------------------------------
        // PASO C: GUARDAR LOS ARCHIVOS (uno por requisito) Y REGISTRARLOS
        // --------------------------------------------------------
        $carpetaDocs = dirname(__DIR__, 2) . '/uploads/tramites';
        if (!SubidaSegura::prepararCarpeta($carpetaDocs)) {
            throw new RuntimeException('No se pudo preparar la carpeta de documentos.');
        }

        $stmtDoc = $pdo->prepare("INSERT INTO tramite_colegiatura_documento
            (tc_id, req_id, tcd_ruta, tcd_nombre_original, tcd_mime, tcd_tamano, tcd_estado, tcd_origen)
            VALUES (?, ?, ?, ?, ?, ?, 'P', 'W')");

        $rutasGuardadas = [];
        foreach ($documentosAGuardar as $reqId => $lista) {
            foreach ($lista as $n => $doc) {
                $nombreArchivo = SubidaSegura::nombreSeguro($tcId . '_' . $reqId . '_' . ($n + 1), $doc['ext']);
                $destino = $carpetaDocs . '/' . $nombreArchivo;

                if (!SubidaSegura::guardar($doc['tmp'], $destino)) {
                    throw new RuntimeException('No se pudo guardar uno de los archivos.');
                }
                $archivosMovidos[] = $destino;

                $rutaBd = 'uploads/tramites/' . $nombreArchivo;
                $rutasGuardadas[] = $rutaBd;
                $stmtDoc->execute([$tcId, (int) $reqId, $rutaBd, SubidaSegura::nombreOriginalLimpio($doc['nombre']), $doc['mime'], $doc['tamano']]);
            }
        }

        // Compatibilidad: rutas_pdf (texto) y tra_archivo_path (500 caracteres) siguen llevando las rutas, porque
        // Trámites y su descarga de adjuntos las leen de ahí. En tra_archivo_path caben solo las que no pasen de 500.
        $pdo->prepare("UPDATE TRAMITE_COLEGIATURA SET rutas_pdf = ? WHERE tc_id = ?")
            ->execute([implode(',', $rutasGuardadas), $tcId]);

        $rutasCortas = '';
        foreach ($rutasGuardadas as $rutaRel) {
            $candidato = $rutasCortas === '' ? $rutaRel : $rutasCortas . ',' . $rutaRel;
            if (strlen($candidato) > 500) {
                break;
            }
            $rutasCortas = $candidato;
        }
        $pdo->prepare("UPDATE tramite SET tra_archivo_path = ? WHERE tra_id = ?")
            ->execute([$rutasCortas !== '' ? $rutasCortas : null, $traIdGeneral]);

        // La solicitud de colegiatura se atiende en TRAMITES (no en Mesa de partes): ya quedo registrada arriba como tramite.

        // Primera etapa del seguimiento del expediente (Trazabilidad de expedientes).
        $pdo->prepare("INSERT INTO tramite_colegiatura_etapa
            (tc_id, tce_etapa, tce_estado_etapa, tce_responsable, tce_accion, tce_fecha_hora)
            VALUES (?, 'Mesa de Partes', 'En trámite', 'Portal publico', 'Solicitud registrada por el postulante', NOW())")
            ->execute([$tcId]);

        $pdo->commit();
        $registroExitoso = true;

        // PASO D: correo de confirmacion al postulante, ya fuera de la transaccion.
        // Si el correo falla no se pierde la solicitud (Mailer registra el error).
        try {
            require_once dirname(__DIR__, 2) . '/core/lib/ColegiaturaMailer.php';
            $adjuntosCorreo = [];
            $pesoAdjuntos = 0;
            foreach ($rutasGuardadas as $rutaRel) {
                $abs = dirname(__DIR__, 2) . '/' . ltrim($rutaRel, '/');
                // Con tantos documentos el correo podría pasar el límite del servidor de correo: se adjuntan hasta 8 MB.
                if (is_file($abs) && $pesoAdjuntos + filesize($abs) <= 8 * 1024 * 1024) {
                    $adjuntosCorreo[] = $abs;
                    $pesoAdjuntos += filesize($abs);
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

        if ($esAjax) {
            cplRespuestaJson(['ok' => true, 'expediente' => ColegiaturaMailer::numeroExpediente($tcId)]);
        }

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        // Si algo falló a medias, no queda ningún archivo huérfano.
        foreach ($archivosMovidos as $huerfano) {
            @unlink($huerfano);
        }

        // El detalle técnico va al registro del servidor; al visitante no se le muestra.
        error_log('[Colegiatura] No se pudo registrar la solicitud: ' . $e->getMessage() . ' en ' . basename($e->getFile()) . ':' . $e->getLine());
        $mensajeError = 'No se pudo registrar la solicitud por un problema del servidor. Inténtalo de nuevo en unos minutos; si continúa, escribe al Colegio.';

        if ($esAjax) {
            cplRespuestaJson(['ok' => false, 'error' => $mensajeError], 500);
        }
    }

    } // fin de: si el envío trae datos
}

// Requisitos que se dibujan en el formulario (todos los activos; el navegador oculta los que no aplican
// según la nacionalidad que se elija).
try {
    $requisitosForm = RequisitosPostulante::catalogo($pdo);
    $nombrePeru = RequisitosPostulante::nombrePeru($pdo);
} catch (Throwable $eCat) {
    error_log('[Colegiatura] No se pudo leer el catálogo de requisitos (¿falta la migración?): ' . $eCat->getMessage());
    $requisitosForm = [];
    $nombrePeru = 'Perú';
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

                        <?php if (empty($requisitosForm)): ?>
                        <div class="mt-8 rounded-[12px] border border-amber-300 bg-amber-50 p-4 text-[13px] text-amber-800">
                            La sección de documentos se está actualizando. Inténtalo de nuevo en unos minutos.
                        </div>
                        <?php else: ?>
                        <section id="documentosRequeridos" class="mt-10" aria-labelledby="tituloDocumentosRequeridos">
                            <div class="flex items-center gap-2 mb-2">
                                <svg class="w-5 h-5 text-black" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path>
                                </svg>
                                <h2 id="tituloDocumentosRequeridos" class="text-[16px] font-bold text-black uppercase tracking-wide">DOCUMENTOS REQUERIDOS:</h2>
                            </div>
                            <hr class="border-t-[1.5px] border-dotted border-red-500 mb-4">
                            <p class="text-[13px] text-gray-600 mb-6">Adjunta un archivo por cada requisito (PDF, JPG o PNG, de hasta <?= (int) $maxMBPorArchivo ?> MB cada uno). Todos son obligatorios para que tu solicitud pueda revisarse.</p>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <?php foreach ($requisitosForm as $req):
                                    $reqId = (int) $req['req_id'];
                                    $aceptar = $req['solo_imagen'] ? '.jpg,.jpeg,.png' : '.pdf,.jpg,.jpeg,.png';
                                    $tiposTexto = $req['solo_imagen'] ? 'Solo imagen JPG o PNG' : 'PDF, JPG o PNG';
                                ?>
                                <div class="doc-slot bg-white border border-gray-300 rounded-[14px] p-4 transition-colors"
                                     data-req="<?= $reqId ?>"
                                     data-nombre="<?= htmlspecialchars($req['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                     data-max="<?= (int) $req['max'] ?>"
                                     data-solo-imagen="<?= $req['solo_imagen'] ? '1' : '0' ?>"
                                     data-solo-peruanos="<?= $req['solo_peruanos'] ? '1' : '0' ?>"
                                     data-transitorio="<?= $req['cat_id'] === 2 ? '1' : '0' ?>"
                                     data-foto-perfil="<?= $req['foto_perfil'] ? '1' : '0' ?>">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="text-[13px] font-bold text-black leading-snug"><?= htmlspecialchars($req['nombre'], ENT_QUOTES, 'UTF-8') ?> <span class="text-red-600">*</span></p>
                                            <?php if ($req['ayuda'] !== '' && $req['ayuda'] !== $req['nombre']): ?>
                                            <p class="text-[12px] text-gray-500 mt-1 leading-snug"><?= htmlspecialchars($req['ayuda'], ENT_QUOTES, 'UTF-8') ?></p>
                                            <?php endif; ?>
                                            <p class="text-[11px] text-gray-400 mt-1"><?= $tiposTexto ?><?= $req['max'] > 1 ? ' · hasta ' . (int) $req['max'] . ' archivos' : '' ?></p>
                                        </div>
                                        <button type="button" class="doc-pick shrink-0 inline-flex items-center gap-1.5 rounded-[8px] border border-[#B90000] px-3 py-1.5 text-[12px] font-semibold text-[#B90000] hover:bg-[#B90000] hover:text-white transition-colors cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                            <span class="doc-pick-texto"><?= $req['max'] > 1 ? 'Agregar' : 'Seleccionar' ?></span>
                                        </button>
                                    </div>
                                    <input type="file" name="doc_<?= $reqId ?>[]" class="doc-input hidden" accept="<?= $aceptar ?>"<?= $req['max'] > 1 ? ' multiple' : '' ?>>
                                    <ul class="doc-lista mt-3 space-y-2"></ul>
                                    <p class="doc-error hidden mt-2 text-[12px] font-medium text-red-600" role="alert"></p>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </section>
                        <?php endif; ?>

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
                                
                                // Largo y caracteres según el tipo (reglas de la base de datos)
                                const errorDoc = window.cplDocumento ? window.cplDocumento.validar(tipoDoc, valor) : null;
                                if (errorDoc) {
                                    errorDetectado = true;
                                    mensaje = errorDoc;
                                } else if (!window.cplDocumento && valor.length < 5) {
                                    errorDetectado = true;
                                    mensaje = "El documento ingresado es demasiado corto";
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

                    // Validar que cada requisito tenga su archivo
                    if (window.cplDocumentos && !window.cplDocumentos.validar()) {
                        formValido = false;
                    }

                    if (formValido) {
                        // El envío va por fetch: si el servidor rechaza algo, el usuario conserva lo que ya llenó.
                        if (window.cplDocumentos) {
                            window.cplDocumentos.enviar(formulario);
                        } else {
                            const loadingModal = document.getElementById('loading-modal');
                            if (loadingModal) loadingModal.classList.remove('hidden');
                            formulario.submit();
                        }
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
                // El largo y los caracteres permitidos salen de las reglas de la base de datos (cplDocumento).
                window.cplDocumento?.vincular(selectTipoDoc, inputNumDoc);

                selectTipoDoc.addEventListener('change', function() {
                    inputNumDoc.value = ''; // Limpiamos el input por seguridad
                    inputNumDoc.setAttribute('placeholder', (window.cplDocumento && window.cplDocumento.ayuda(this.value)) || 'Ingrese su documento');

                    // Apagamos cualquier error rojo previo al cambiar
                    inputNumDoc.dispatchEvent(new Event('input', { bubbles: true }));
                });
            }


        });
    </script>

    <script>window.CPL_NAC_PERU = <?= json_encode($nombrePeru, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
    <script src="<?= $basePath ?>/assets/js/colegiatura-documentos.js?v=<?= (int) @filemtime(dirname(__DIR__, 2) . '/assets/js/colegiatura-documentos.js') ?>"></script>
    <script>window.CPL_REGLAS_DOCUMENTO = <?= json_encode(array_values(DocumentoIdentidad::reglas()), JSON_UNESCAPED_UNICODE) ?>;</script>
    <script src="<?= $basePath ?>/assets/js/documento-identidad.js"></script>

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
        alert(<?= json_encode('No se pudo enviar la solicitud: ' . $mensajeError, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
    </script>
    <?php endif; ?>

</body>
</html>

</body>
</html>
