<?php

require_once __DIR__ . '/../config/basePath.php';
require_once __DIR__ . '/db.php';

function portal_start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('COLEGIADO_SESSION');
        session_start();
    }
}

function get_db_connection() {
    // global $pdo;
    // return $pdo;
    // Antes se esperaba una variable global `$pdo` pero `core/db.php`
    // expone la clase `DB` con el método estático `connect()`.
    // Usamos esa clase para obtener la instancia de PDO.
    return DB::connect();
}

function authenticate_user(string $username, string $password): ?array {
    $pdo = get_db_connection();

    $stmt = $pdo->prepare("
        SELECT u.*, p.*, c.*
        FROM usuario u
        INNER JOIN PERSONA p ON u.per_id = p.per_id
        LEFT JOIN COLEGIADO c ON p.per_id = c.per_id
        WHERE u.usu_nombre_usuario = ? AND u.usu_estado = 1 AND p.per_estado = 1
        LIMIT 1
    ");

    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        return null;
    }

    $storedPassword = $user['usu_password'] ?? '';
    $passwordIsValid = false;

    if ($storedPassword !== '') {
        if (password_verify($password, $storedPassword)) {
            $passwordIsValid = true;
        } elseif (hash('sha256', $password) === $storedPassword) {
            $passwordIsValid = true;
        } elseif ($password === $storedPassword) {
            $passwordIsValid = true;
        }
    }

    if (!$passwordIsValid) {
        return null;
    }

    // "Último ingreso" del dashboard: guardamos el valor previo (el del
    // login anterior, que es lo que tiene sentido mostrarle al colegiado)
    // antes de pisarlo con la fecha de este login.
    $user['usu_ultimo_acceso_anterior'] = $user['usu_ultimo_acceso'] ?? null;
    $pdo->prepare('UPDATE usuario SET usu_ultimo_acceso = NOW() WHERE usu_id = ?')->execute([$user['usu_id']]);

    return $user;
}

function portal_require_auth(): array
{
    portal_start_session();

    if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
        header('Location: ' . BASE_PATH . '/login.php');
        exit;
    }

    return $_SESSION['user'];
}

function portal_lookup_name(string $entity, $id): ?string
{
    if ($id === null || $id === '' || $id === 0 || $id === '0') {
        return null;
    }

    $pdo = get_db_connection();

    switch ($entity) {
        case 'grado_academico': {
            $stmt = $pdo->prepare("SELECT ga_nombre AS nombre FROM GRADO_ACADEMICO WHERE ga_id = ? LIMIT 1");
            break;
        }
        case 'situacion_laboral': {
            $stmt = $pdo->prepare("SELECT sl_nombre AS nombre FROM SITUACION_LABORAL WHERE sl_id = ? LIMIT 1");
            break;
        }
        case 'estado_habilitacion': {
            $stmt = $pdo->prepare("SELECT esthab_nombre AS nombre FROM ESTADO_HABILITACION WHERE esthab_id = ? LIMIT 1");
            break;
        }
        case 'categoria': {
            $stmt = $pdo->prepare("SELECT cat_nombre AS nombre FROM CATEGORIA WHERE cat_id = ? LIMIT 1");
            break;
        }
        case 'aseguradora': {
            $stmt = $pdo->prepare("SELECT aseg_nombre AS nombre FROM ASEGURADORA WHERE aseg_id = ? LIMIT 1");
            break;
        }
        case 'ubigeo': {
            $stmt = $pdo->prepare("SELECT CONCAT_WS(' - ', ubigeo_dep, ubigeo_prov, ubigeo_dis) AS nombre FROM UBIGEO WHERE ubigeo_id = ? LIMIT 1");
            break;
        }
        default: {
            return null;
        }
    }

    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row['nombre'] ?? null;
}

function register_user(string $documento, string $registro_cpp, string $nombre, string $correo): bool {
    $pdo = get_db_connection();
    
    try {
        // Insertar en PERSONA
        $stmt = $pdo->prepare("
            INSERT INTO PERSONA (per_tipo_persona, tipo_dociden_id, per_nro_dociden, per_nombres, per_email, per_estado)
            VALUES ('N', '1', ?, ?, ?, 1)
        ");
        $stmt->execute([$documento, $nombre, $correo]);
        $per_id = $pdo->lastInsertId();
        
        // Insertar en COLEGIADO
        $stmt = $pdo->prepare("
            INSERT INTO COLEGIADO (per_id, col_nro_registro_cpp, col_fecha_registro)
            VALUES (?, ?, NOW())
        ");
        $stmt->execute([$per_id, $registro_cpp]);
        
        return true;
    } catch (Exception $e) {
        return false;
    }
}
