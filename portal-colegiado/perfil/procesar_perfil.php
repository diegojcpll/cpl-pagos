<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../core/funciones.php';

portal_start_session();

// Obtener conexión PDO
$pdo = get_db_connection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user'])) {
    $per_id = $_SESSION['user']['per_id'] ?? null;
    $col_id = $_SESSION['user']['col_id'] ?? null;

    if (!$per_id || !$col_id) {
        echo json_encode(['status' => 'error', 'message' => 'Sesión inválida']);
        exit;
    }

    // Datos recibidos del formulario
    $email = $_POST['email'] ?? '';
    $celular = $_POST['celular'] ?? '';
    $telefono = $_POST['telefono'] ?? '';
    $est_civil = $_POST['estado_civil'] ?? '';
    $direccion = $_POST['direccion'] ?? '';
    $contacto_emergencia = $_POST['contacto_emergencia'] ?? '';

    try {
        // CAMBIO AQUÍ: $pdo en lugar de $conn
        $pdo->beginTransaction();

        // 1. Actualizar tabla PERSONA
        $sqlPer = "UPDATE PERSONA SET per_email = ?, per_celular = ?, per_telefono = ?, per_direccion = ? WHERE per_id = ?";
        $stmtPer = $pdo->prepare($sqlPer);
        $stmtPer->execute([$email, $celular, $telefono, $direccion, $per_id]);

        // 2. Actualizar tabla COLEGIADO (Estado Civil)
        $sqlCol = "UPDATE COLEGIADO SET col_estciv = ? WHERE col_id = ?";
        $stmtCol = $pdo->prepare($sqlCol);
        $stmtCol->execute([$est_civil, $col_id]);

        // 3. Manejo de la FOTO
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $dir = __DIR__ . "/../../assets/img/perfiles/";
            if (!is_dir($dir)) mkdir($dir, 0777, true);
            
            $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            if(in_array($ext, ['jpg', 'jpeg', 'png'])) {
                $nombre_archivo = "perfil_" . $per_id . "_" . time() . "." . $ext;
                $ruta_db = "assets/img/perfiles/" . $nombre_archivo;
                $ruta_fisica = $dir . $nombre_archivo;

                if (move_uploaded_file($_FILES['foto']['tmp_name'], $ruta_fisica)) {
                    $pdo->prepare("UPDATE PERSONA SET per_foto = ? WHERE per_id = ?")->execute([$ruta_db, $per_id]);
                    $_SESSION['user']['per_foto'] = $ruta_db; // Actualizamos la sesión para el header
                }
            } else {
                throw new Exception("Formato de imagen no permitido. Usa JPG o PNG.");
            }
        }

        // 4. Actualizar contacto de emergencia en tabla FAMILIAR
        $stmtFam = $pdo->prepare("SELECT fam_id FROM FAMILIAR WHERE col_id = ? LIMIT 1");
        $stmtFam->execute([$col_id]);
        if ($stmtFam->rowCount() > 0) {
            $pdo->prepare("UPDATE FAMILIAR SET fam_apenom = ? WHERE col_id = ?")->execute([$contacto_emergencia, $col_id]);
        } else {
            // vf_id se deja en NULL: el formulario no captura el vínculo y un 0
            // rompería la FK fk_familiar_vf_id (VINCULO_FAMILIAR empieza en 1).
            $pdo->prepare("INSERT INTO FAMILIAR (col_id, fam_apenom, vf_id, fam_estado) VALUES (?, ?, NULL, 1)")->execute([$col_id, $contacto_emergencia]);
        }

        // 5. Actualizar los datos en sesión para que se reflejen en la vista sin reloguear
        $_SESSION['user']['per_email'] = $email;
        $_SESSION['user']['per_celular'] = $celular;
        $_SESSION['user']['per_telefono'] = $telefono;
        $_SESSION['user']['per_direccion'] = $direccion;
        $_SESSION['user']['col_estciv'] = $est_civil;
        $_SESSION['user']['contacto_emergencia'] = $contacto_emergencia;

        $pdo->commit();
        echo json_encode(['status' => 'success']);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Solicitud inválida']);
}
?>