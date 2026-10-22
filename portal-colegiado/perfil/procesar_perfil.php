<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../core/funciones.php';
require_once __DIR__ . '/../../core/lib/SubidaSegura.php';
require_once __DIR__ . '/../../core/lib/FotoPerfil.php';
require_once __DIR__ . '/../../core/lib/CambiosPersona.php';

portal_start_session();

header('Content-Type: application/json; charset=utf-8');

// Obtener conexión PDO
$pdo = get_db_connection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user'])) {
    $per_id = $_SESSION['user']['per_id'] ?? null;
    $col_id = $_SESSION['user']['col_id'] ?? null;

    if (!$per_id || !$col_id) {
        echo json_encode(['status' => 'error', 'message' => 'Sesión inválida']);
        exit;
    }

    // Datos recibidos del formulario (sin espacios sobrantes)
    $email = trim((string) ($_POST['email'] ?? ''));
    $celular = trim((string) ($_POST['celular'] ?? ''));
    $telefono = trim((string) ($_POST['telefono'] ?? ''));
    $est_civil = trim((string) ($_POST['estado_civil'] ?? ''));
    $direccion = trim((string) preg_replace('/\s+/u', ' ', (string) ($_POST['direccion'] ?? '')));
    $contacto_emergencia = trim((string) preg_replace('/\s+/u', ' ', (string) ($_POST['contacto_emergencia'] ?? '')));

    // Validación en el servidor: el formulario del navegador no basta.
    $errores = [];
    if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150)) {
        $errores[] = 'Escribe un correo electrónico válido.';
    }
    foreach (['celular' => $celular, 'teléfono' => $telefono] as $etiqueta => $numero) {
        if ($numero !== '' && !preg_match('/^[0-9 +()\-]{6,20}$/', $numero)) {
            $errores[] = 'El ' . $etiqueta . ' solo admite números (entre 6 y 20 caracteres).';
        }
    }
    if (mb_strlen($direccion) > 255) {
        $errores[] = 'La dirección es demasiado larga (máximo 255 caracteres).';
    }
    if (mb_strlen($contacto_emergencia) > 255) {
        $errores[] = 'El contacto de emergencia es demasiado largo (máximo 255 caracteres).';
    }
    if ($est_civil !== '' && !in_array($est_civil, ['S', 'C', 'D', 'V'], true)) {
        $errores[] = 'Selecciona un estado civil válido.';
    }
    if ($errores !== []) {
        echo json_encode(['status' => 'error', 'message' => implode(' ', $errores)]);
        exit;
    }

    $fotoSubida = isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK;
    if ($fotoSubida) {
        // El tipo se decide por el contenido del archivo, no por su extensión.
        $revision = SubidaSegura::inspeccionar((string) $_FILES['foto']['tmp_name'], true, 5 * 1024 * 1024);
        if (!$revision['ok']) {
            echo json_encode(['status' => 'error', 'message' => $revision['error'] ?: 'Usa una imagen JPG o PNG.']);
            exit;
        }
    }

    try {
        // Valores actuales, para dejar constancia de lo que cambió
        $stmtAntes = $pdo->prepare(
            "SELECT p.per_email, p.per_celular, p.per_telefono, p.per_direccion, p.per_foto, c.col_estciv,
                    (SELECT f.fam_apenom FROM FAMILIAR f WHERE f.col_id = c.col_id LIMIT 1) AS contacto_emergencia
               FROM PERSONA p INNER JOIN COLEGIADO c ON c.per_id = p.per_id
              WHERE p.per_id = ? AND c.col_id = ?"
        );
        $stmtAntes->execute([$per_id, $col_id]);
        $antes = $stmtAntes->fetch(PDO::FETCH_ASSOC) ?: [];

        $pdo->beginTransaction();

        // 1. Actualizar tabla PERSONA
        $sqlPer = "UPDATE PERSONA SET per_email = ?, per_celular = ?, per_telefono = ?, per_direccion = ? WHERE per_id = ?";
        $stmtPer = $pdo->prepare($sqlPer);
        $stmtPer->execute([$email, $celular, $telefono, $direccion, $per_id]);

        // 2. Actualizar tabla COLEGIADO (Estado Civil)
        $sqlCol = "UPDATE COLEGIADO SET col_estciv = ? WHERE col_id = ?";
        $stmtCol = $pdo->prepare($sqlCol);
        $stmtCol->execute([$est_civil, $col_id]);

        // 3. Manejo de la FOTO: se reduce a 800 px y se guarda como JPG sin metadatos (EXIF)
        $nuevaFoto = null;
        if ($fotoSubida) {
            $nuevaFoto = FotoPerfil::crear((string) $_FILES['foto']['tmp_name'], dirname(__DIR__, 2), (int) $per_id);
            $pdo->prepare("UPDATE PERSONA SET per_foto = ? WHERE per_id = ?")->execute([$nuevaFoto, $per_id]);
            $_SESSION['user']['per_foto'] = $nuevaFoto; // Actualizamos la sesión para el header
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

        // La foto anterior ya no se usa: se borra para no acumular archivos (solo las que este mismo sistema guardó).
        if ($nuevaFoto !== null && !empty($antes['per_foto']) && strpos((string) $antes['per_foto'], 'assets/img/perfiles/perfil_') === 0) {
            $anterior = realpath(dirname(__DIR__, 2) . '/' . $antes['per_foto']);
            $carpeta = realpath(dirname(__DIR__, 2) . '/assets/img/perfiles');
            if ($anterior !== false && $carpeta !== false && strpos($anterior, $carpeta) === 0 && is_file($anterior)) {
                @unlink($anterior);
            }
        }

        // Constancia de quién cambió qué (la ve el personal en el expediente del colegiado)
        CambiosPersona::registrar($pdo, isset($_SESSION['user']['usu_id']) ? (int) $_SESSION['user']['usu_id'] : null, (int) $per_id, $antes, [
            'per_email' => $email, 'per_celular' => $celular, 'per_telefono' => $telefono, 'per_direccion' => $direccion,
            'col_estciv' => $est_civil, 'contacto_emergencia' => $contacto_emergencia,
            'per_foto' => $nuevaFoto ?? ($antes['per_foto'] ?? ''),
        ], 'Portal del colegiado');

        echo json_encode(['status' => 'success']);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('perfil colegiado: ' . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'No se pudieron guardar los cambios. Inténtalo de nuevo.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Solicitud inválida']);
}
?>
