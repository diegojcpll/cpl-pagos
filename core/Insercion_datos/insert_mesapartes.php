<!-- /core/Insercion_datos/insert_mesapartes.php -->

<?php
// 1. ELIMINAR IMPRESIONES DE ERROR AL NAVEGADOR
// Es mejor manejar los errores internamente y devolverlos en el JSON.
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

header('Content-Type: application/json');

require_once dirname(__DIR__, 2) . '/config/basePath.php';
require_once dirname(__DIR__, 2) . '/core/db.php';
$pdo = DB::connect();

$DEBUG_MODE = true;

// ================================================================
// PROCESAR FORMULARIO
// ================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // --------------------------------------------------------
    // 1. RECIBIR Y LIMPIAR DATOS
    // --------------------------------------------------------

    $per_tipo_persona = $_POST['per_tipo_persona'] ?? 'natural';
    $tipo_dociden_abreviatura = $_POST['tipo_dociden_abreviatura'] ?? null;
    $num_doc = trim($_POST['per_nro_dociden'] ?? '');
    $ap_paterno = ($per_tipo_persona === 'natural') ? trim($_POST['per_ape_paterno'] ?? '') : null;
    $ap_materno = ($per_tipo_persona === 'natural') ? trim($_POST['per_ape_materno'] ?? '') : null;
    $nombres = ($per_tipo_persona === 'natural') ? trim($_POST['per_nombres'] ?? '') : null;
    $nombre_comun = ($per_tipo_persona === 'juridica') ? trim($_POST['per_ape_paterno'] ?? '') : null; // Asumiendo que ape_paterno se usa como nombre_comun en juridica según tu HTML
    $razon_social = ($per_tipo_persona === 'juridica') ? trim($_POST['per_ape_materno'] ?? '') : null; // Asumiendo que ape_materno se usa como razon_social en juridica según tu HTML
    $siglas = ($per_tipo_persona === 'juridica') ? trim($_POST['per_nombres'] ?? '') : null; // Asumiendo que nombres se usa como siglas en juridica según tu HTML
    $genero = ($per_tipo_persona === 'natural') ? ($_POST['per_genero'] ?? null) : null; // Género es null para jurídica
    $direccion = trim($_POST['per_direccion'] ?? '');
    $ubigeo = $_POST['ubigeo_id'] ?? null;
    $telefono = trim($_POST['per_telefono'] ?? '');
    $correo = trim($_POST['per_email'] ?? '');

    $asunto = trim($_POST['asunto'] ?? '');
    $mensaje = trim($_POST['mensaje'] ?? '');

    // --------------------------------------------------------
    // 2. INICIAR PROCESO DE BASE DE DATOS
    // --------------------------------------------------------

    // Inicializamos como cadena vacía para el campo text/varchar
    $rutas_pdf_final = '';

    try {

        // --------------------------------------------------------
        // INICIAR TRANSACCIÓN
        // --------------------------------------------------------
        $pdo->beginTransaction();

        // --------------------------------------------------------
        // INSERTAR EN MESA_PARTES (UNIFICADO)
        // --------------------------------------------------------
        $sql = "INSERT INTO MESA_PARTES (
            per_tipo_persona,
            tipo_dociden_abreviatura,
            per_nro_dociden,
            per_ape_paterno,
            per_ape_materno,
            per_nombres,
            per_razon_social,
            per_genero,
            per_direccion,
            ubigeo_id,
            per_telefono,
            per_email,
            asunto,
            mensaje,
            rutas_pdf, -- Insertamos vacío por ahora
            nombre_comun,
            siglas
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            $per_tipo_persona,
            $tipo_dociden_abreviatura,
            $num_doc,
            $ap_paterno,
            $ap_materno,
            $nombres,
            $razon_social,
            $genero,
            $direccion,
            $ubigeo,
            $telefono,
            $correo,
            $asunto,
            $mensaje,
            $rutas_pdf_final, // Insertamos cadena vacía,
            $nombre_comun,
            $siglas
        ]);

        // Obtenemos el ID generado
        $idMesaPartes = $pdo->lastInsertId();

        file_put_contents(__DIR__ . '/debug_files.txt', print_r($_FILES, true));

        if (empty($_FILES)) {
            if (ob_get_length()) ob_clean();
            $pdo->rollBack();
            echo json_encode([
                "status" => "error",
                "message" => "No se recibieron archivos"
            ]);
            exit;
        }

        // --------------------------------------------------------
        // 3. PROCESAR ARCHIVOS PDF (AHORA SÍ CON ID)
        // --------------------------------------------------------

        if (!empty($_FILES['archivos']['name'][0])) {

            $carpeta_destino = dirname(__DIR__, 2) . '/portal-public/mesa_partes_pdf/';

            // Crear carpeta si no existe
            if (!is_dir($carpeta_destino)) {
                mkdir($carpeta_destino, 0777, true);
            }

            // Verificar permisos
            if (!is_writable($carpeta_destino)) {
                throw new Exception("La carpeta no tiene permisos de escritura");
            }

            $archivos_subidos = [];

            foreach ($_FILES['archivos']['tmp_name'] as $key => $tmp_name) {

                // Verificar errores de subida
                if ($_FILES['archivos']['error'][$key] !== UPLOAD_ERR_OK) {
                    continue;
                }

                $nombreOriginal = basename($_FILES['archivos']['name'][$key]);

                // Validar extensión (más confiable que MIME)
                $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
                if ($extension !== 'pdf') {
                    continue;
                }

                // basename() solo quita la ruta ("../"), no limpia el nombre en
                // sí — un archivo con un nombre como "><img src=x onerror=...>.pdf"
                // pasaba tal cual a la base de datos (rutas_pdf) y al nombre real
                // del archivo en disco. El panel admin de Mesa de Partes muestra
                // ese nombre en su modal de detalle; sin esta limpieza, un
                // documento con un nombre así ejecutaba XSS en el navegador de
                // cualquier admin que lo abriera. Mismo patrón ya usado para
                // nombres de archivo en documentos.php/multimedia.php.
                $nombreLimpio = preg_replace(
                    '/[^a-zA-Z0-9_-]/',
                    '_',
                    pathinfo($nombreOriginal, PATHINFO_FILENAME)
                );

                // Nuevo nombre con ID
                $nuevo_nombre = $idMesaPartes . "_" . $nombreLimpio . "." . $extension;

                $ruta_completa_servidor = $carpeta_destino . $nuevo_nombre;

                // Mover archivo
                if (!move_uploaded_file($tmp_name, $ruta_completa_servidor)) {
                    throw new Exception("Error al mover el archivo: " . $nombreOriginal);
                }

                // Guardar ruta para BD
                $archivos_subidos[] = '/portal-public/mesa_partes_pdf/' . $nuevo_nombre;
            }

            // Guardar rutas en BD
            if (!empty($archivos_subidos)) {
                $rutas_pdf_final = implode(',', $archivos_subidos);

                $sqlUpdate = "UPDATE MESA_PARTES SET rutas_pdf = ? WHERE mesa_parte_id = ?";
                $stmtUpdate = $pdo->prepare($sqlUpdate);
                $stmtUpdate->execute([$rutas_pdf_final, $idMesaPartes]);
            }
        }

        // --------------------------------------------------------
        // CONFIRMAR TRANSACCIÓN
        // --------------------------------------------------------
        $pdo->commit();

        // Devolvemos respuesta de éxito
        if (ob_get_length()) ob_clean();
        echo json_encode([
            "status" => "ok",
            "message" => "Mesa de partes registrada correctamente con ID: " . $idMesaPartes
        ]);
        exit;

    } catch (PDOException $e) {

        // --------------------------------------------------------
        // REVERTIR TRANSACCIÓN SI HAY ERROR
        // --------------------------------------------------------
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        // ⬅MOSTRAR ERROR REAL EN DESARROLLO
        $errorMessage = $DEBUG_MODE 
            ? "Error BD: " . $e->getMessage()
            : "Por favor corroborar los datos ingresados";

        error_log("✕ PDOException en insert_mesapartes.php: " . $e->getMessage());

        if (ob_get_length()) ob_clean();
        echo json_encode([
            "status" => "error",
            "message" => $errorMessage
        ]);
        exit;
    } catch (Exception $e) {
        // ⬅CAPTURAR OTROS ERRORES
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $errorMessage = $DEBUG_MODE 
            ? "Error general: " . $e->getMessage()
            : "Por favor corroborar los datos ingresados";

        error_log("❌ Exception en insert_mesapartes.php: " . $e->getMessage());

        if (ob_get_length()) ob_clean();
        echo json_encode([
            "status" => "error",
            "message" => $errorMessage
        ]);
        exit;
    }
} else {
    // Si no es POST, devolver error
    if (ob_get_length()) ob_clean();
    echo json_encode([
        "status" => "error",
        "message" => "Método no permitido"
    ]);
}
?>