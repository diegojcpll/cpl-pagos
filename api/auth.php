<?php
// /api/auth.php
if (session_status() === PHP_SESSION_NONE) {
    session_name('ADMIN_SESSION');
    session_start();
}
require_once __DIR__ . '/../config/basePath.php';
require_once __DIR__ . '/../core/db.php';

date_default_timezone_set('America/Lima');


function authLogin(string $username, string $password): array|bool
{
    $pdo = DB::connect();

    // Obtenemos los datos del usuario usando el nombre de usuario
    $stmt = $pdo->prepare(
        "SELECT u.usu_id, u.usu_nombre_usuario, u.usu_password, u.usu_estado, u.usu_suspension_fin,
                p.per_nombres, p.per_ape_paterno, p.per_ape_materno, p.per_email
         FROM usuario u
         JOIN PERSONA p ON p.per_id = u.per_id
         WHERE u.usu_nombre_usuario = ?
         LIMIT 1"
    );
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // 1. Si no existe el usuario, retorna false
    if (!$user) {
        return false;
    }

    // 2. Si el usuario no está activo (1) ni suspendido (2), bloqueamos el acceso (ej. inactivo 0 o eliminado -1)
    if ($user['usu_estado'] != 1 && $user['usu_estado'] != 2) {
        return false;
    }

    // 3. Lógica para usuarios SUSPENDIDOS (usu_estado = 2)
    if ($user['usu_estado'] == 2) {
        $fechaActual = date('Y-m-d'); // Fecha de hoy (solo fecha, sin hora)

        // Si hay una fecha de fin de suspensión y ya pasó (o es hoy)
        if (!empty($user['usu_suspension_fin']) && $fechaActual >= $user['usu_suspension_fin']) {
            // Su suspensión ya terminó. Lo reactivamos en la BD.
            $pdo->query("UPDATE usuario SET usu_estado = 1, usu_suspension_fin = NULL WHERE usu_id = " . $user['usu_id']);
            $user['usu_estado'] = 1; // Lo actualizamos en la variable para que pase la validación
        } else {
            // Aún sigue suspendido
            return false;
        }
    }

    // 4. Verificamos la contraseña (soportamos contraseñas hasheadas y entradas antiguas en texto plano)
    $storedPassword = $user['usu_password'] ?? '';
    $passwordIsValid = false;

    if ($storedPassword !== '') {
        if (password_verify($password, $storedPassword)) {
            $passwordIsValid = true;
        } elseif (hash('sha256', $password) === $storedPassword) {
            // Compatibilidad con hashes SHA256 usados anteriormente
            $passwordIsValid = true;
        } elseif ($password === $storedPassword) {
            // Compatibilidad con contraseñas almacenadas en texto plano (no recomendado)
            $passwordIsValid = true;
        }
    }

    if (!$passwordIsValid) {
        return false;
    }

    // Calculamos la hora exacta en PHP según la zona horaria configurada
    $fechaHoraActual = date('Y-m-d H:i:s');

    // Actualizamos el último acceso
    $stmtUpdate = $pdo->prepare("UPDATE usuario SET usu_ultimo_acceso = ? WHERE usu_id = ?");
    $stmtUpdate->execute([$fechaHoraActual, $user['usu_id']]);

    $roles = [];
    $stmtRoles = $pdo->prepare(
        "SELECT c.cargo_id, c.cargo_nombre
         FROM CARGO c
         INNER JOIN usuario_cargo uc ON uc.cargo_id = c.cargo_id
         WHERE uc.usu_id = ? AND c.cargo_estado = 1"
    );
    $stmtRoles->execute([$user['usu_id']]);
    $roles = $stmtRoles->fetchAll(PDO::FETCH_ASSOC);

    if (empty($roles)) {
        return false;
    }

    // Preparamos los datos temporales del usuario
    $tempUserData = [
        'id' => (int) $user['usu_id'],
        'username' => $user['usu_nombre_usuario'],
        'nombres' => $user['per_nombres'],
        'apellido' => trim($user['per_ape_paterno'] . ' ' . $user['per_ape_materno']),
        'email' => $user['per_email'],
        'roles' => $roles,
        'logged_at' => date('Y-m-d H:i:s'),
    ];

    if (count($roles) === 1) {
        // Si tiene un único rol, loguear automáticamente
        return authCompleteLogin($tempUserData, (int)$roles[0]['cargo_id']);
    } else {
        // Multi-rol: Guardamos la data temporal en sesión para solicitar selección
        if (session_status() === PHP_SESSION_NONE) {
            session_name('ADMIN_SESSION');
            session_start();
        }
        $_SESSION['temp_login'] = $tempUserData;
        return [
            'status' => 'select_role',
            'roles' => $roles
        ];
    }
}

function authCompleteLogin(array $tempUserData, int $roleId): array
{
    $pdo = DB::connect();

    // Buscar los detalles del rol elegido
    $chosenRole = null;
    foreach ($tempUserData['roles'] as $r) {
        if ((int)$r['cargo_id'] === $roleId) {
            $chosenRole = $r;
            break;
        }
    }

    if (!$chosenRole) {
        return ['status' => 'error', 'message' => 'Rol seleccionado no válido.'];
    }

    // Cargar permisos SOLO para este rol específico
    $permissions = [];
    $stmtPerms = $pdo->prepare(
        "SELECT p.mod_key, p.perm_key, p.perm_label
         FROM cargo_permiso cp
         INNER JOIN permiso p ON p.perm_id = cp.perm_id
         WHERE cp.cargo_id = ? AND cp.allow = 1"
    );
    $stmtPerms->execute([$roleId]);
    $rows = $stmtPerms->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $row) {
        $permissions[$row['mod_key']][$row['perm_key']] = $row['perm_label'];
    }

    // Si el rol seleccionado NO TIENE PERMISOS de ningún tipo, denegamos el ingreso
    if (empty($permissions)) {
        $roleName = htmlspecialchars($chosenRole['cargo_nombre']);
        return [
            'status' => 'error',
            'message' => "El rol '{$roleName}' no cuenta con permisos para acceder al panel de administración."
        ];
    }

    if (session_status() === PHP_SESSION_NONE) {
        session_name('ADMIN_SESSION');
        session_start();
    }

    // Establecer sesión autenticada definitiva
    $_SESSION['user'] = [
        'id' => $tempUserData['id'],
        'username' => $tempUserData['username'],
        'nombres' => $tempUserData['nombres'],
        'apellido' => $tempUserData['apellido'],
        'email' => $tempUserData['email'],
        'roles' => $tempUserData['roles'], // Conservamos todos los roles como referencia
        'active_role' => $chosenRole,       // Rol activo con el que ingresa
        'permisos' => $permissions,        // Permisos del rol activo
        'logged_at' => $tempUserData['logged_at'],
    ];

    unset($_SESSION['temp_login']);

    return ['status' => 'success'];
}

function authLogout(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('ADMIN_SESSION');
        session_start();
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function isLoggedIn(): bool
{
    // Solo verifica si existe sesión de usuario activa y tiene un active_role configurado.
    if (empty($_SESSION['user']['id']) || empty($_SESSION['user']['active_role'])) {
        return false;
    }

    return true;
}

function requireLogin(string $redirect = '/login_admin.php'): void
{
    if (!isLoggedIn()) {
        header('Location: ' . BASE_PATH . $redirect);
        exit;
    }
}

function getSessionRemainingTime(): int
{
    if (empty($_SESSION['user']['id'])) {
        return 0;
    }

    return 2000000;
}

/**
 * Retorna información de la sesión actual (para JavaScript)
 */
function getSessionInfo(): array
{
    if (!isLoggedIn()) {
        return [
            'logged_in' => false,
            'remaining_time' => 0,
        ];
    }

    return [
        'logged_in' => true,
        'remaining_time' => getSessionRemainingTime(),
        'timeout' => 2000000,
        'username' => $_SESSION['user']['username'] ?? '',
    ];
}

function getUserRoles(): array
{
    return $_SESSION['user']['roles'] ?? [];
}

function getUserPermissions(): array
{
    return $_SESSION['user']['permisos'] ?? [];
}

function getUserCargoIds(): array
{
    $roles = getUserRoles();
    return array_column($roles, 'cargo_id');
}

function loadPermissionsForCargoIds(array $cargoIds): array
{
    if (empty($cargoIds)) {
        return [];
    }

    require_once __DIR__ . '/../core/db.php';
    $pdo = DB::connect();
    $placeholders = implode(',', array_fill(0, count($cargoIds), '?'));
    $stmt = $pdo->prepare(
        "SELECT p.mod_key, p.perm_key, p.perm_label
         FROM cargo_permiso cp
         INNER JOIN permiso p ON p.perm_id = cp.perm_id
         WHERE cp.cargo_id IN ($placeholders) AND cp.allow = 1"
    );
    $stmt->execute($cargoIds);

    $permissions = [];
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $row) {
        $permissions[$row['mod_key']][$row['perm_key']] = $row['perm_label'];
    }

    return $permissions;
}

function refreshUserPermissions(): void
{
    refreshUserRolesAndPermissions();
}

function refreshUserRolesAndPermissions(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('ADMIN_SESSION');
        session_start();
    }

    $userId = $_SESSION['user']['id'] ?? null;
    $activeRoleId = $_SESSION['user']['active_role']['cargo_id'] ?? null;
    if (!$userId || !$activeRoleId) {
        return;
    }

    $pdo = DB::connect();
    $stmt = $pdo->prepare(
        "SELECT c.cargo_id, c.cargo_nombre
         FROM CARGO c
         INNER JOIN usuario_cargo uc ON uc.cargo_id = c.cargo_id
         WHERE uc.usu_id = ? AND c.cargo_estado = 1"
    );
    $stmt->execute([$userId]);
    $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $_SESSION['user']['roles'] = $roles;

    // Verificar si el rol activo sigue asignado al usuario
    $hasActiveRole = false;
    foreach ($roles as $r) {
        if ((int)$r['cargo_id'] === (int)$activeRoleId) {
            $hasActiveRole = true;
            $_SESSION['user']['active_role'] = $r; // Actualizar datos de rol activo
            break;
        }
    }

    if (!$hasActiveRole) {
        authLogout();
        return;
    }

    $_SESSION['user']['permisos'] = loadPermissionsForCargoIds([$activeRoleId]);
}

function hasPermission(string $modKey, string $permKey): bool
{
    $activeRole = $_SESSION['user']['active_role'] ?? [];
    if (!empty($activeRole['cargo_id']) && (int)$activeRole['cargo_id'] === 1) {
        return true;
    }
    $permisos = getUserPermissions();
    return isset($permisos[$modKey][$permKey]);
}

function hasAnyPermission(array $permissions): bool
{
    foreach ($permissions as $permission) {
        if (!empty($permission['mod']) && !empty($permission['perm']) && hasPermission($permission['mod'], $permission['perm'])) {
            return true;
        }
    }
    return false;
}

/**
 * Busca, en un ítem del menú (o en sus hijos/grupos anidados), la primera
 * url a la que el usuario tenga permiso de acceder.
 *
 * Recorre los 2 formatos de submenú que usa admin_menu.php:
 * - 'children': submenú plano de 1 nivel (Contenido/Gestión operativa/
 *   Configuración dentro de Portal web).
 * - 'groups': submenú de "grupo con nombre" -> ítems (Colegiado/
 *   Colegiatura/Eventos/Pagos), donde cada grupo puede o no tener label.
 *
 * Antes esta función solo miraba el nivel superior de $adminMenu y
 * 'children' de 1 nivel -- cualquier permiso que solo existiera dentro de
 * un 'groups' (p. ej. "miembros_vitalicios", o ahora "dashboard" al pasar
 * a vivir dentro de "Portal web") nunca se encontraba, y un usuario cuyo
 * único permiso cayera ahí veía "Su cuenta no cuenta con permisos..." al
 * iniciar sesión aunque sí tuviera acceso a algo.
 */
function buscarPrimeraUrlAccesible(array $item): ?string
{
    if (!empty($item['permission']) && is_array($item['permission'])) {
        if (!empty($item['permission']['mod']) && !empty($item['permission']['perm']) && hasPermission($item['permission']['mod'], $item['permission']['perm'])) {
            return $item['url'] ?? null;
        }
    }

    if (!empty($item['children']) && is_array($item['children'])) {
        foreach ($item['children'] as $child) {
            $url = buscarPrimeraUrlAccesible($child);
            if ($url !== null) {
                return $url;
            }
        }
    }

    if (!empty($item['groups']) && is_array($item['groups'])) {
        foreach ($item['groups'] as $group) {
            foreach (($group['items'] ?? []) as $groupItem) {
                $url = buscarPrimeraUrlAccesible($groupItem);
                if ($url !== null) {
                    return $url;
                }
            }
        }
    }

    return null;
}

function getFirstAccessibleAdminRoute(): ?string
{
    $permissions = getUserPermissions();
    if (empty($permissions)) {
        return null;
    }

    $basePath = BASE_PATH;
    require_once __DIR__ . '/../portal-admin/partials/admin_menu.php';

    if (!isset($adminMenu) || !is_array($adminMenu)) {
        return BASE_PATH . '/portal-admin/dashboard.php';
    }

    foreach ($adminMenu as $item) {
        $url = buscarPrimeraUrlAccesible($item);
        if ($url !== null) {
            return $url;
        }
    }

    return null;
}

function requirePermission(string $modKey, string $permKey, ?string $redirect = null): void
{
    if (!hasPermission($modKey, $permKey)) {
        if ($redirect === null) {
            $targetRoute = getFirstAccessibleAdminRoute();
            if ($targetRoute === null) {
                // Previene bucle infinito (ERR_TOO_MANY_REDIRECTS) borrando la sesión
                authLogout();
                header('Location: ' . BASE_PATH . '/login_admin.php?error=no_permissions');
                exit;
            }
            $redirect = $targetRoute;
        } else {
            $redirect = BASE_PATH . $redirect;
        }

        header('Location: ' . $redirect);
        exit;
    }
}

function userFullName(): string
{
    $user = currentUser();
    if (!$user) {
        return '';
    }
    return trim($user['nombres'] . ' ' . $user['apellido']);
}

// Handler para peticiones de logout vía GET
if (isset($_GET['logout'])) {
    authLogout();
    header('Location: ' . BASE_PATH . '/login_admin.php');
    exit;
}