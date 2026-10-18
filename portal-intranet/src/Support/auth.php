<?php
// portal-intranet/src/Support/auth.php
// Motor de autenticación y permisos EXCLUSIVO de portal-intranet/ -- copia
// independiente de api/auth.php (el de la raíz, que ahora es exclusivo del
// sistema viejo portal-admin/). Se separaron a pedido explícito del cliente:
// mientras ambos sistemas convivan en el mismo servidor, no deben compartir
// código de sesión/permisos -- un cambio en uno no debe poder romper al otro
// sin que nadie se entere. Ver commits anteriores (85845b1, eee785c) para el
// historial de bugs que causó tenerlo compartido.
//
// basePath.php va primero: es quien abre la sesión con la cookie endurecida
// (HttpOnly, SameSite, strict mode). Abrirla antes aquí saltaba ese endurecimiento.
require_once __DIR__ . '/../../../config/basePath.php';
require_once __DIR__ . '/../../../core/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name('ADMIN_SESSION');
    session_start();
}

date_default_timezone_set('America/Lima');


/**
 * Cargos que el usuario puede usar HOY: activos y dentro de su vigencia (uc_vigente_desde / uc_vigente_hasta;
 * NULL = siempre disponible). Cada fila trae cargo_id, cargo_nombre y vigente_hasta (fecha o NULL).
 * Si la BD aún no tiene las columnas de vigencia (migración pendiente) se usa solo el cargo activo, como antes.
 *
 * @return array<int,array<string,mixed>>
 */
function authRolesVigentes(PDO $pdo, int $usuId): array
{
    try {
        $stmt = $pdo->prepare(
            "SELECT c.cargo_id, c.cargo_nombre, uc.uc_vigente_hasta AS vigente_hasta
             FROM CARGO c
             INNER JOIN usuario_cargo uc ON uc.cargo_id = c.cargo_id
             WHERE uc.usu_id = ? AND c.cargo_estado = 1
               AND (uc.uc_vigente_desde IS NULL OR uc.uc_vigente_desde <= CURDATE())
               AND (uc.uc_vigente_hasta IS NULL OR uc.uc_vigente_hasta >= CURDATE())"
        );
        $stmt->execute([$usuId]);
    } catch (PDOException $e) {
        $stmt = $pdo->prepare(
            "SELECT c.cargo_id, c.cargo_nombre, NULL AS vigente_hasta
             FROM CARGO c
             INNER JOIN usuario_cargo uc ON uc.cargo_id = c.cargo_id
             WHERE uc.usu_id = ? AND c.cargo_estado = 1"
        );
        $stmt->execute([$usuId]);
    }

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function authLogin(string $username, string $password): array|bool
{
    $pdo = DB::connect();

    // Obtenemos los datos del usuario usando el nombre de usuario
    $stmt = $pdo->prepare(
        "SELECT u.usu_id, u.usu_nombre_usuario, u.usu_password, u.usu_estado, u.usu_suspension_fin,
                p.per_nombres, p.per_ape_paterno, p.per_ape_materno, p.per_email, p.per_foto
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

    // 2 y 3. Estado de la cuenta (activo 1, suspendido 2; inactivo 0 o eliminado -1 no entran). Aquí solo se calcula;
    // el aviso se da después de comprobar la contraseña, para no revelar qué usuarios existen.
    $mensajeCuenta = null;
    $reactivar = false;

    if ($user['usu_estado'] != 1 && $user['usu_estado'] != 2) {
        $mensajeCuenta = 'Tu cuenta está inactiva. Comunícate con el administrador del sistema.';
    } elseif ($user['usu_estado'] == 2) {
        if (!empty($user['usu_suspension_fin']) && date('Y-m-d') >= $user['usu_suspension_fin']) {
            $reactivar = true; // su suspensión ya terminó
        } else {
            $mensajeCuenta = 'Tu cuenta está suspendida'
                . (!empty($user['usu_suspension_fin']) ? ' hasta el ' . date('d/m/Y', strtotime((string) $user['usu_suspension_fin'])) : '')
                . '. Comunícate con el administrador del sistema.';
        }
    }

    // 4. Verificamos la contraseña (soportamos contraseñas hasheadas y entradas antiguas en texto plano)
    $storedPassword = $user['usu_password'] ?? '';
    $passwordIsValid = false;

    $needsRehash = false;

    if ($storedPassword !== '') {
        if (password_verify($password, $storedPassword)) {
            $passwordIsValid = true;
            $needsRehash = password_needs_rehash($storedPassword, PASSWORD_DEFAULT);
        } elseif (hash_equals($storedPassword, hash('sha256', $password))) {
            // Compatibilidad con hashes SHA256 usados anteriormente
            $passwordIsValid = true;
            $needsRehash = true;
        } elseif (hash_equals($storedPassword, $password)) {
            // Compatibilidad con contraseñas almacenadas en texto plano (no recomendado)
            $passwordIsValid = true;
            $needsRehash = true;
        }
    }

    if (!$passwordIsValid) {
        return false;
    }

    // La contraseña es correcta: ahora sí se informa si la cuenta no puede ingresar.
    if ($mensajeCuenta !== null) {
        return ['status' => 'error', 'message' => $mensajeCuenta];
    }

    if ($reactivar) {
        $pdo->prepare('UPDATE usuario SET usu_estado = 1, usu_suspension_fin = NULL WHERE usu_id = ?')
            ->execute([$user['usu_id']]);
    }

    // Una contraseña que estaba en texto plano o en SHA256 se guarda ahora con
    // el hash seguro de PHP (bcrypt), de modo que esas formas antiguas dejan
    // de existir en la base a medida que cada usuario ingresa.
    if ($needsRehash) {
        $pdo->prepare('UPDATE usuario SET usu_password = ? WHERE usu_id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $user['usu_id']]);
    }

    // Calculamos la hora exacta en PHP según la zona horaria configurada
    $fechaHoraActual = date('Y-m-d H:i:s');

    // Actualizamos el último acceso
    $stmtUpdate = $pdo->prepare("UPDATE usuario SET usu_ultimo_acceso = ? WHERE usu_id = ?");
    $stmtUpdate->execute([$fechaHoraActual, $user['usu_id']]);

    $roles = authRolesVigentes($pdo, (int) $user['usu_id']);

    if (empty($roles)) {
        return ['status' => 'error', 'message' => 'Tu usuario no tiene un cargo vigente asignado. Comunícate con el administrador del sistema.'];
    }

    // Preparamos los datos temporales del usuario
    $tempUserData = [
        'id' => (int) $user['usu_id'],
        'username' => $user['usu_nombre_usuario'],
        'nombres' => $user['per_nombres'],
        'apellido' => trim($user['per_ape_paterno'] . ' ' . $user['per_ape_materno']),
        'email' => $user['per_email'],
        'foto' => $user['per_foto'] ?? null,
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

    // Un id de sesión nuevo al autenticarse impide la "fijación de sesión":
    // un id que el atacante conociera antes del login deja de servir.
    session_regenerate_id(true);

    // Establecer sesión autenticada definitiva
    $_SESSION['user'] = [
        'id' => $tempUserData['id'],
        'username' => $tempUserData['username'],
        'nombres' => $tempUserData['nombres'],
        'apellido' => $tempUserData['apellido'],
        'email' => $tempUserData['email'],
        'foto' => $tempUserData['foto'] ?? null,
        'roles' => $tempUserData['roles'], // Conservamos todos los roles como referencia
        'active_role' => $chosenRole,       // Rol activo con el que ingresa
        'permisos' => $permissions,        // Permisos del rol activo
        'logged_at' => $tempUserData['logged_at'],
        'pv' => currentPermisosVersion(),   // versión de accesos con la que se cargaron
    ];

    unset($_SESSION['temp_login']);

    return ['status' => 'success'];
}

/**
 * Cambia el rol activo de una sesión ya iniciada, sin pedir la contraseña otra vez.
 * Solo permite roles que el usuario ya tiene (los de la sesión) y aplica las mismas reglas
 * de authCompleteLogin: carga los permisos de ese rol y rechaza uno sin permisos.
 *
 * @return array{status:string, message?:string}
 */
function authSwitchRole(int $roleId): array
{
    $u = $_SESSION['user'] ?? null;

    if (!$u || empty($u['roles'])) {
        return ['status' => 'error', 'message' => 'No hay una sesión activa.'];
    }

    if ($roleId === (int) ($u['active_role']['cargo_id'] ?? 0)) {
        return ['status' => 'success'];
    }

    return authCompleteLogin([
        'id' => $u['id'],
        'username' => $u['username'],
        'nombres' => $u['nombres'],
        'apellido' => $u['apellido'],
        'email' => $u['email'],
        'foto' => $u['foto'] ?? null,
        'roles' => $u['roles'],
        'logged_at' => $u['logged_at'],
    ], $roleId);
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

    // Si cambiaron permisos, cargos o el estado del usuario desde que se cargó
    // esta sesión, se recargan ahora (o se cierra la sesión si ya no puede
    // ingresar): una revocación de acceso surte efecto en la siguiente petición.
    syncSessionPermissions();

    // Un cargo con vigencia por fechas deja de servir el día siguiente a su fecha final, aunque la sesión siga abierta:
    // se recargan los cargos y, si el activo ya no es vigente, se cierra la sesión.
    $vigenteHasta = $_SESSION['user']['active_role']['vigente_hasta'] ?? null;
    if (!empty($vigenteHasta) && $vigenteHasta < date('Y-m-d')) {
        refreshUserRolesAndPermissions();
    }

    return !empty($_SESSION['user']['id']) && !empty($_SESSION['user']['active_role']);
}

/**
 * Versión de accesos vigente en la base (ver extra_sql/adicional15). Sube por
 * trigger ante cualquier cambio de permisos, cargos o estado de usuarios.
 * Devuelve -1 si no se pudo leer (no se refresca, para no romper el servicio).
 */
function currentPermisosVersion(): int
{
    static $version = null;

    if ($version !== null) {
        return $version;
    }

    try {
        $valor = DB::connect()->query('SELECT pv_version FROM permisos_version WHERE id = 1')->fetchColumn();
        $version = $valor === false ? -1 : (int) $valor;
    } catch (Throwable $e) {
        error_log('permisos_version: ' . $e->getMessage());
        $version = -1;
    }

    return $version;
}

function syncSessionPermissions(): void
{
    $actual = currentPermisosVersion();

    if ($actual < 0 || (int) ($_SESSION['user']['pv'] ?? -1) === $actual) {
        return;
    }

    refreshUserRolesAndPermissions();

    if (!empty($_SESSION['user']['id'])) {
        $_SESSION['user']['pv'] = $actual;
    }
}

function requireLogin(string $redirect = '/login_admin.php'): void
{
    if (!isLoggedIn()) {
        header('Location: ' . INTRANET_BASE . $redirect);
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

    require_once __DIR__ . '/../../../core/db.php';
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

    // El usuario debe seguir pudiendo ingresar (mismas reglas que authLogin):
    // habilitado, o suspendido con la suspensión ya vencida.
    $stmtUsuario = $pdo->prepare('SELECT usu_estado, usu_suspension_fin FROM usuario WHERE usu_id = ?');
    $stmtUsuario->execute([$userId]);
    $usuario = $stmtUsuario->fetch(PDO::FETCH_ASSOC);

    $puedeIngresar = $usuario && (
        (int) $usuario['usu_estado'] === 1
        || ((int) $usuario['usu_estado'] === 2
            && !empty($usuario['usu_suspension_fin'])
            && date('Y-m-d') >= $usuario['usu_suspension_fin'])
    );

    if (!$puedeIngresar) {
        authLogout();
        return;
    }

    $roles = authRolesVigentes($pdo, (int) $userId);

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
 * - 'groups': submenú de "grupo con nombre" -> ítems (colegiado/
 *   Colegiatura/eventos/Pagos), donde cada grupo puede o no tener label.
 */
function buscarPrimeraUrlAccesible(array $item): ?string
{
    // Entrada que se muestra con cualquiera de varios permisos (ej. Página de inicio).
    if (!empty($item['permission_any']) && is_array($item['permission_any']) && hasAnyPermission($item['permission_any'])) {
        return $item['url'] ?? null;
    }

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

    $basePath = INTRANET_BASE;
    require_once __DIR__ . '/../../views/layout/admin_menu.php';

    if (!isset($adminMenu) || !is_array($adminMenu)) {
        return INTRANET_BASE . '/dashboard';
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
                header('Location: ' . INTRANET_BASE . '/login_admin.php?error=no_permissions');
                exit;
            }
            $redirect = $targetRoute;
        } else {
            $redirect = INTRANET_BASE . $redirect;
        }

        header('Location: ' . $redirect);
        exit;
    }
}

/**
 * Guardián de los endpoints JSON sueltos (portal-intranet/routes/api.php).
 * Se llama al inicio, antes de leer o escribir cualquier dato:
 *  - 401 si no hay sesión iniciada,
 *  - 405 si $soloPost y el método no es POST (para acciones que modifican datos:
 *    un GET que borra se puede disparar desde otro sitio con solo un enlace),
 *  - 403 si se piden permisos y el usuario no tiene ninguno de ellos,
 *  - 403 si es una escritura que no viene de este mismo sitio (anti-CSRF).
 *
 * @param array<int,array{mod:string,perm:string}> $permisos alcanza con uno; vacío = solo sesión
 */
function requireApiPermission(array $permisos = [], bool $soloPost = false): void
{
    header('Content-Type: application/json; charset=utf-8');

    $rechazar = static function (int $codigo, string $mensaje): never {
        http_response_code($codigo);
        echo json_encode([
            'ok' => false,
            'msg' => $mensaje,
            'success' => false,
            'message' => $mensaje,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    };

    $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if (!isLoggedIn()) {
        $rechazar(401, 'Sesión no iniciada o expirada.');
    }

    if ($soloPost && $metodo !== 'POST') {
        header('Allow: POST');
        $rechazar(405, 'Método no permitido.');
    }

    if ($permisos !== [] && !hasAnyPermission($permisos)) {
        $rechazar(403, 'No tienes permisos para realizar esta acción.');
    }

    if (!in_array($metodo, ['GET', 'HEAD', 'OPTIONS'], true)) {
        $origen = $_SERVER['HTTP_ORIGIN'] ?? '';

        if ($origen !== '') {
            $hostOrigen = strtolower((string) parse_url($origen, PHP_URL_HOST));
            $hostActual = strtolower(explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0]);
            $mismo = $hostOrigen !== '' && $hostOrigen === $hostActual;
        } else {
            $sitio = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
            $mismo = $sitio === '' || in_array($sitio, ['same-origin', 'none'], true);
        }

        if (!$mismo) {
            $rechazar(403, 'Solicitud no permitida.');
        }
    }
}

/**
 * Guardián de las APIs del área Colegiatura (portal-intranet/routes/api.php).
 *  - Escrituras: exigen el permiso del módulo dueño de la API según la acción
 *    (crear, editar, cambiar estado, eliminar).
 *  - Lecturas (listar, obtener, catálogos): basta con poder ver alguna pantalla
 *    del área, porque los combos de una API los comparten varias pantallas.
 *
 * Además de la sesión, requireApiPermission() valida el origen de las escrituras.
 */
function requireApiColegiatura(string $modulo): void
{
    $accion = trim((string) ($_REQUEST['action'] ?? ''));

    $permisosDeEscritura = [
        'crear' => ['create'],
        'guardar' => ['create', 'edit'],
        'actualizar' => ['edit'],
        'editar' => ['edit'],
        'renovar_carne' => ['edit'],
        // Traslados de adscripción: cada paso del flujo es una escritura (permiso edit).
        'aprobar_traslado' => ['edit'],
        'rechazar_traslado' => ['edit'],
        'completar_traslado' => ['edit'],
        'registrar_aviso_traslado' => ['edit'],
        // Exoneración de cuotas: cada paso del flujo es una escritura (permiso edit).
        'otorgar_exoneracion' => ['edit'],
        'rechazar_exoneracion' => ['edit'],
        'registrar_publicacion_exoneracion' => ['edit'],
        'revocar_exoneracion' => ['edit'],
        // Renuncias a la Orden: cada paso del flujo es una escritura (permiso edit).
        'aceptar_renuncia' => ['edit'],
        'rechazar_renuncia' => ['edit'],
        'cambiar_estado' => ['change_status', 'edit'],
        'eliminar' => ['delete'],
    ];

    if (isset($permisosDeEscritura[$accion])) {
        requireApiPermission(array_map(
            static fn(string $permiso): array => ['mod' => $modulo, 'perm' => $permiso],
            $permisosDeEscritura[$accion]
        ));

        return;
    }

    $modulosDelArea = [
        'colegiatura_dashboard',
        'categorias',
        'config_constancias',
        'estados_habilitacion',
        'nacionalidades',
        'requisitos',
        'establecer_requisitos',
        'ver_requisitos',
        'generar_constancias',
        'expediente_colegiado',
        'incorporar_colegiados',
        'reportes_colegiatura',
        'reportes_colegiado',
        'colegiados',
        'centros_estudio',
        'familiar',
        'formaciones_profesionales',
        'informacion_laboral',
        'miembros_vitalicios',
        'sanciones',
        'aseguradora',
        'centro_laboral',
        'estado_civil',
        'tipo_grado_academico',
        'situaciones_laborales',
        'ubigeo',
        'vinculo_familiar',
        'redes_sociales',
        $modulo,
    ];

    requireApiPermission(array_map(
        static fn(string $clave): array => ['mod' => $clave, 'perm' => 'view'],
        array_values(array_unique($modulosDelArea))
    ));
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
    header('Location: ' . INTRANET_BASE . '/login_admin.php');
    exit;
}
