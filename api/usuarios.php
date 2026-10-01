<?php
// portal-admin/api/usuarios.php
// Acciones: listar | obtener | crear | editar | cambiar_estado | eliminar

require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/auth.php';
header('Content-Type: application/json; charset=utf-8');

$action = $_REQUEST['action'] ?? '';

// ── CONTROL DE ACCESO Y SEGURIDAD ──
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Sesión no iniciada o expirada.']);
    exit;
}

// Validación centralizada de permisos para la API de Usuarios
if (in_array($action, ['listar', 'obtener'], true) && !hasPermission('gestion_usuarios', 'view')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No tienes permisos para ver usuarios']);
    exit;
}
if ($action === 'crear' && !hasPermission('gestion_usuarios', 'create')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No tienes permisos para crear usuarios']);
    exit;
}
if ($action === 'editar' && !hasPermission('gestion_usuarios', 'edit')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No tienes permisos para editar usuarios']);
    exit;
}
if ($action === 'suspender' && !hasPermission('gestion_usuarios', 'suspend')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No tienes permisos para suspender usuarios']);
    exit;
}
if ($action === 'cambiar_estado' && !hasPermission('gestion_usuarios', 'disable')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No tienes permisos para cambiar el estado de usuarios']);
    exit;
}
if ($action === 'eliminar' && !hasPermission('gestion_usuarios', 'delete')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No tienes permisos para eliminar usuarios']);
    exit;
}
if (in_array($action, ['opciones', 'provincias', 'distritos'], true) && 
    !hasPermission('gestion_usuarios', 'view') && 
    !hasPermission('gestion_usuarios', 'create') && 
    !hasPermission('gestion_usuarios', 'edit')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Acceso no autorizado']);
    exit;
}

try {
    $pdo = DB::connect();

    switch ($action) {

        // ── GET: listar usuarios ──────────────────────
        case 'listar':

            $pdo->exec("UPDATE usuario SET usu_estado = 1, usu_suspension_fin = NULL WHERE usu_estado = 2 AND usu_suspension_fin <= CURDATE()");

            $where = ['u.usu_estado != -1'];
            $params = [];
            $having = "";

            // Filtro por estado
            if (isset($_GET['estado']) && $_GET['estado'] !== '') {
                $where[] = 'u.usu_estado = ?';
                $params[] = $_GET['estado'];
            }

            // Filtro por búsqueda (Buscamos en Nombres, Correo o DNI)
            if (!empty($_GET['q'])) {
                $where[] = '(p.per_nombres LIKE ? OR p.per_ape_paterno LIKE ? OR p.per_ape_materno LIKE ? OR p.per_email LIKE ? OR p.per_nro_dociden LIKE ?)';
                $params = array_merge($params, array_fill(0, 5, '%' . $_GET['q'] . '%'));
            }

            // Filtro por Rol (Usamos HAVING ya que el rol se agrupa con GROUP_CONCAT)
            if (!empty($_GET['rol'])) {
                $having = " HAVING rol LIKE ?";
                $params[] = '%' . $_GET['rol'] . '%';
            }

            $sql = "
                SELECT
                    u.usu_id, u.usu_nombre_usuario, u.usu_estado, u.usu_ultimo_acceso, u.usu_suspension_fin,
                    p.per_id, p.per_nombres, p.per_ape_paterno, p.per_ape_materno, p.per_email, p.per_celular, p.per_nro_dociden,
                    GROUP_CONCAT(c.cargo_nombre SEPARATOR ', ') AS rol
                FROM usuario u
                JOIN PERSONA p ON p.per_id = u.per_id
                LEFT JOIN usuario_cargo uc ON uc.usu_id = u.usu_id
                LEFT JOIN CARGO c ON c.cargo_id = uc.cargo_id
                WHERE " . implode(' AND ', $where) . "
                GROUP BY u.usu_id, p.per_id
                " . $having . "
                ORDER BY u.usu_id DESC
            ";

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['success' => true, 'data' => $rows]);
            break;

        case 'exportar':
            requirePermission('gestion_usuarios', 'export');
            $where = ['1=1'];
            $params = [];
            $having = "";

            if (isset($_GET['estado']) && $_GET['estado'] !== '') {
                $where[] = 'u.usu_estado = ?';
                $params[] = $_GET['estado'];
            }
            if (!empty($_GET['q'])) {
                $where[] = '(p.per_nombres LIKE ? OR p.per_ape_paterno LIKE ? OR p.per_email LIKE ? OR p.per_nro_dociden LIKE ?)';
                $params = array_merge($params, array_fill(0, 4, '%' . $_GET['q'] . '%'));
            }

            if (!empty($_GET['rol'])) {
                $having = " HAVING GROUP_CONCAT(c.cargo_nombre) LIKE ?";
                $params[] = '%' . $_GET['rol'] . '%';
            }

            $sql = "SELECT p.per_nro_dociden, p.per_nombres, p.per_ape_paterno, p.per_ape_materno, p.per_email, p.per_celular, p.per_direccion, 
            u.usu_nombre_usuario, GROUP_CONCAT(c.cargo_nombre) as roles
            FROM usuario u 
            JOIN PERSONA p ON p.per_id = u.per_id
            LEFT JOIN usuario_cargo uc ON uc.usu_id = u.usu_id
            LEFT JOIN CARGO c ON c.cargo_id = uc.cargo_id
            WHERE " .
                implode(' AND ', $where) . " GROUP BY u.usu_id" . $having;

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Configuramos cabeceras para descarga de archivo
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=lista_usuarios_' . date('dmY') . '.csv');

            $output = fopen('php://output', 'w');
            fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($output, ['DNI/DOC', 'Nombres', 'Apellido Paterno', 'Apellido Materno', 'Email', 'Celular', 'Dirección', 'Usuario', 'Roles']);

            foreach ($usuarios as $u) {
                fputcsv($output, $u);
            }
            fclose($output);
            exit;

        // ── POST: eliminar ──────────────────────
        case 'eliminar':
            $data = json_decode(file_get_contents('php://input'), true);
            if (empty($data['id']))
                throw new Exception('ID requerido para eliminar');

            if ($data['id'] == $_SESSION['user']['id']) {
                throw new Exception('Acción denegada. No puedes auto-eliminarte del sistema.');
            }

            try {
                $pdo->beginTransaction();

                // 1. Primero, obtenemos el per_id asociado a este usuario
                $stmt = $pdo->prepare("SELECT per_id FROM usuario WHERE usu_id = ?");
                $stmt->execute([$data['id']]);
                $per_id = $stmt->fetchColumn();

                if ($per_id) {
                    // 2. Eliminamos los roles del usuario (Tabla intermedia)
                    $stmtRoles = $pdo->prepare("DELETE FROM usuario_cargo WHERE usu_id = ?");
                    $stmtRoles->execute([$data['id']]);

                    // 3. Intentamos eliminar el acceso al sistema (Tabla usuario)
                    $usuarioEliminado = false;
                    try {
                        $stmtUsu = $pdo->prepare("DELETE FROM usuario WHERE usu_id = ?");
                        $stmtUsu->execute([$data['id']]);
                        $usuarioEliminado = true;
                    } catch (PDOException $ex) {
                        if ($ex->getCode() == '23000') {
                            // Si tiene trámites u otros registros vinculados a la cuenta,
                            // realizamos un borrado lógico (usu_estado = -1) y deshabilitamos accesos
                            $stmtSoft = $pdo->prepare("
                                UPDATE usuario 
                                SET usu_estado = -1, usu_password = 'DELETED_ACCOUNT' 
                                WHERE usu_id = ?
                            ");
                            $stmtSoft->execute([$data['id']]);
                        } else {
                            throw $ex;
                        }
                    }

                    // 4. Intentamos eliminar los datos personales de PERSONA si pudimos eliminar el usuario
                    if ($usuarioEliminado) {
                        try {
                            $stmtPer = $pdo->prepare("DELETE FROM PERSONA WHERE per_id = ?");
                            $stmtPer->execute([$per_id]);
                        } catch (PDOException $ex) {
                            if ($ex->getCode() != '23000') {
                                throw $ex;
                            }
                            // Si está en COLEGIADO u otras tablas asociadas, se queda la persona (sin lanzar excepción)
                        }
                    }
                } else {
                    throw new Exception('No se encontraron los datos del usuario a eliminar.');
                }

                $pdo->commit();
                echo json_encode(['success' => true, 'message' => 'Usuario eliminado correctamente']);

            } catch (Exception $e) {
                $pdo->rollBack(); // Si algo falla, deshacemos todos los cambios
                throw $e;
            }
            break;

        // ── POST: crear usuario ──────────────────────
        case 'crear':
            $data = json_decode(file_get_contents('php://input'), true);

            if (empty($data['tipo_doc']) || empty($data['num_doc']) || empty($data['nombres']) || empty($data['email']) || empty($data['username']) || empty($data['password']) || empty($data['cargos']) || empty($data['nacionalidad']) || empty($data['ubigeo_id']) || empty($data['celular'])) {
                throw new Exception('Campos obligatorios faltantes');
            }

            try {
                $pdo->beginTransaction();

                // Insertar en PERSONA con TODAS las columnas (Nacionalidad, Ubigeo, Telefono Fijo)
                $stmt = $pdo->prepare("
                    INSERT INTO PERSONA (
                        tipo_dociden_id, per_nro_dociden, per_ape_paterno, per_ape_materno, per_nombres, 
                        nac_nombre, per_genero, per_direccion, ubigeo_id, per_telefono, per_celular, per_email, per_estado
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $data['tipo_doc'],
                    $data['num_doc'],
                    $data['ape_paterno'],
                    $data['ape_materno'],
                    $data['nombres'],
                    $data['nacionalidad'] ?: null,
                    $data['genero'] ?: null,
                    $data['direccion'] ?: null,
                    $data['ubigeo_id'] ?: null,
                    $data['telefono'] ?: null,
                    $data['celular'] ?: null,
                    $data['email'],
                    $data['estado'] ?? 1
                ]);
                $per_id = $pdo->lastInsertId();

                // Insertar en USUARIO
                // Hashear la contraseña para nuevos usuarios (no se modifica a los usuarios ya existentes)
                $password_hash = password_hash($data['password'], PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    INSERT INTO usuario (per_id, usu_nombre_usuario, usu_password, usu_estado)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$per_id, $data['username'], $password_hash, $data['estado'] ?? 1]);
                $usu_id = $pdo->lastInsertId();

                // Insertar Cargos Múltiples
                $stmt_uc = $pdo->prepare("INSERT INTO usuario_cargo (usu_id, cargo_id) VALUES (?, ?)");
                foreach ($data['cargos'] as $cargo_id) {
                    $stmt_uc->execute([$usu_id, $cargo_id]);
                }

                $pdo->commit();
                echo json_encode(['success' => true, 'message' => 'Usuario creado correctamente']);

            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
            break;

        // ── GET: obtener usuario ──────────────────────
        case 'obtener':
            if (empty($_GET['id']))
                throw new Exception('ID requerido');

            // Obtener datos básicos y de persona
            $stmt = $pdo->prepare("
                SELECT u.usu_id, u.usu_nombre_usuario, u.usu_estado, u.usu_ultimo_acceso, u.usu_suspension_fin,
                       p.per_id, p.per_nombres, p.per_ape_paterno, p.per_ape_materno, p.per_nro_dociden,
                       p.per_direccion, p.ubigeo_id, p.per_telefono, p.per_celular, p.per_email, p.per_genero, p.nac_nombre,
                       ub.ubigeo_dep, ub.ubigeo_prov, ub.ubigeo_dis,
                       td.tipo_dociden_nombre, td.tipo_dociden_abreviatura
                FROM usuario u
                JOIN PERSONA p ON p.per_id = u.per_id
                LEFT JOIN UBIGEO ub ON ub.ubigeo_id = p.ubigeo_id
                LEFT JOIN TIPO_DOC_IDENTIDAD td ON td.tipo_dociden_id = p.tipo_dociden_id
                WHERE u.usu_id = ?
            ");
            $stmt->execute([$_GET['id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user)
                throw new Exception('Usuario no encontrado');

            // Obtener array de IDs y nombres de los cargos que tiene asignados
            $stmtRoles = $pdo->prepare("
                SELECT c.cargo_id, c.cargo_nombre 
                FROM usuario_cargo uc 
                JOIN CARGO c ON c.cargo_id = uc.cargo_id 
                WHERE uc.usu_id = ?
            ");
            $stmtRoles->execute([$_GET['id']]);
            $user['cargos_detalles'] = $stmtRoles->fetchAll(PDO::FETCH_ASSOC);
            $user['cargos'] = array_column($user['cargos_detalles'], 'cargo_id');

            echo json_encode(['success' => true, 'data' => $user]);
            break;

        // ── POST: suspender usuario ──────────────────────
        case 'suspender':
            $data = json_decode(file_get_contents('php://input'), true);
            if (empty($data['id']) || empty($data['tipo']) || empty($data['valor'])) {
                throw new Exception('Faltan datos para la suspensión');
            }

            if ($data['id'] == $_SESSION['user']['id']) {
                throw new Exception('No puedes suspender tu propia cuenta por seguridad.');
            }

            $id = $data['id'];
            $tipo = $data['tipo'];
            $valor = $data['valor'];
            $fecha_fin = null;

            // Calcular fecha de fin
            if ($tipo === 'fecha') {
                $fecha_fin = $valor;
            } else {
                $date = new DateTime();
                if ($tipo === 'dias')
                    $date->modify("+$valor days");
                if ($tipo === 'semanas')
                    $date->modify("+$valor weeks");
                if ($tipo === 'meses')
                    $date->modify("+$valor months");
                $fecha_fin = $date->format('Y-m-d');
            }

            // Actualizar estado a 2 (Suspendido) y guardar la fecha límite
            $stmt = $pdo->prepare("UPDATE usuario SET usu_estado = 2, usu_suspension_fin = ? WHERE usu_id = ?");
            $stmt->execute([$fecha_fin, $id]);

            echo json_encode(['success' => true, 'message' => 'Usuario suspendido exitosamente', 'fecha_fin' => $fecha_fin]);
            break;

        // ── POST: editar usuario ──────────────────────
        case 'editar':
            $data = json_decode(file_get_contents('php://input'), true);

            if (empty($data['email']) || empty($data['cargos']) || empty($data['ubigeo_id']) || empty($data['celular'])) {
                throw new Exception('Campos obligatorios faltantes');
            }

            try {
                $pdo->beginTransaction();

                // 1. Actualizar tabla PERSONA
                $stmt = $pdo->prepare("
                    UPDATE PERSONA SET 
                        per_direccion = ?, ubigeo_id = ?, per_telefono = ?, per_celular = ?, per_email = ?
                    WHERE per_id = (SELECT per_id FROM usuario WHERE usu_id = ?)
                ");
                $stmt->execute([
                    $data['direccion'] ?: null,
                    $data['ubigeo_id'] ?: null,
                    $data['telefono'] ?: null,
                    $data['celular'] ?: null,
                    $data['email'],
                    $data['usu_id']
                ]);

                // 2. Actualizar roles (Eliminar los anteriores y registrar los nuevos)
                $stmtDel = $pdo->prepare("DELETE FROM usuario_cargo WHERE usu_id = ?");
                $stmtDel->execute([$data['usu_id']]);

                $stmtInsertRole = $pdo->prepare("INSERT INTO usuario_cargo (usu_id, cargo_id) VALUES (?, ?)");
                foreach ($data['cargos'] as $cargo_id) {
                    $stmtInsertRole->execute([$data['usu_id'], $cargo_id]);
                }

                // 3. Actualizar contraseña (si se ha proporcionado una nueva)
                if (!empty($data['password'])) {
                    $password_hash = password_hash($data['password'], PASSWORD_DEFAULT);
                    $stmtPass = $pdo->prepare("UPDATE usuario SET usu_password = ? WHERE usu_id = ?");
                    $stmtPass->execute([$password_hash, $data['usu_id']]);
                }

                $pdo->commit();
                echo json_encode(['success' => true, 'message' => 'Datos actualizados correctamente']);
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
            break;

        // ── POST: cambiar estado ──────────────────────
        case 'cambiar_estado':
            $data = json_decode(file_get_contents('php://input'), true);
            if (empty($data['id']) || !isset($data['estado']))
                throw new Exception('ID y estado requeridos');

            if ($data['id'] == $_SESSION['user']['id']) {
                throw new Exception('No puedes cambiar el estado de tu propia cuenta.');
            }

            // Preparamos la consulta
            $sql = "UPDATE usuario SET usu_estado = ?";
            $params = [$data['estado']];

            // Si el estado a cambiar NO es "Suspendido" (2), limpiamos la fecha de suspensión
            if ($data['estado'] != 2) {
                $sql .= ", usu_suspension_fin = NULL";
            }

            $sql .= " WHERE usu_id = ?";
            $params[] = $data['id'];

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            echo json_encode(['success' => true, 'message' => 'Estado actualizado']);
            break;

        // ── GET: obtener opciones para selects ──────────────────────
        case 'opciones':
            $tipo_docs = $pdo->query("SELECT tipo_dociden_id, tipo_dociden_nombre, tipo_dociden_abreviatura FROM TIPO_DOC_IDENTIDAD WHERE tipo_dociden_estado = 1")->fetchAll();
            $nacionalidades = $pdo->query("SELECT nac_nombre FROM NACIONALIDAD WHERE nac_estado = 1")->fetchAll();
            $cargos = $pdo->query("SELECT cargo_id, cargo_nombre FROM CARGO WHERE cargo_estado = 1")->fetchAll();
            $departamentos = $pdo->query("SELECT DISTINCT ubigeo_dep FROM UBIGEO ORDER BY ubigeo_dep")->fetchAll();

            echo json_encode([
                'success' => true,
                'tipo_docs' => $tipo_docs,
                'nacionalidades' => $nacionalidades,
                'cargos' => $cargos,
                'departamentos' => $departamentos
            ]);
            break;

        // ── GET: obtener provincias por departamento ──────────────────────
        case 'provincias':
            if (empty($_GET['dep']))
                throw new Exception('Departamento requerido');

            $stmt = $pdo->prepare("SELECT DISTINCT ubigeo_prov FROM UBIGEO WHERE ubigeo_dep = ? ORDER BY ubigeo_prov");
            $stmt->execute([$_GET['dep']]);
            $provincias = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['success' => true, 'data' => $provincias]);
            break;

        // ── GET: obtener distritos por provincia ──────────────────────
        case 'distritos':
            if (empty($_GET['dep']) || empty($_GET['prov']))
                throw new Exception('Departamento y provincia requeridos');

            $stmt = $pdo->prepare("SELECT ubigeo_id, ubigeo_dis FROM UBIGEO WHERE ubigeo_dep = ? AND ubigeo_prov = ? ORDER BY ubigeo_dis");
            $stmt->execute([$_GET['dep'], $_GET['prov']]);
            $distritos = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['success' => true, 'data' => $distritos]);
            break;

        default:
            throw new Exception('Acción no válida');
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>