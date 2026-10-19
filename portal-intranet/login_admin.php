<!-- /portal-intranet/login_admin.php -->

<?php
require_once __DIR__ . '/../config/basePath.php';
require_once __DIR__ . '/src/Support/auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name('ADMIN_SESSION');
    session_start();
}

// 1. Manejo del botón Cancelar en selector de roles
if (isset($_GET['cancel'])) {
    unset($_SESSION['temp_login']);
    header('Location: ' . INTRANET_BASE . '/login_admin.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| Página inicial posterior al acceso
|--------------------------------------------------------------------------
*/

$adminStartRoute =
    INTRANET_BASE . '/';

$errorMessage = '';

if (isset($_GET['error']) && $_GET['error'] === 'no_permissions') {
    $errorMessage = 'Su rol actual no cuenta con permisos para acceder al panel de administración.';
}

if (isLoggedIn()) {
    $targetRoute = getFirstAccessibleAdminRoute();
    if ($targetRoute !== null) {
        header('Location: ' . $adminStartRoute);
        exit;
    } else {
        authLogout();
        $errorMessage = 'Tu sesión actual no cuenta con permisos para acceder al panel de administración.';
    }
}

$showRoleSelector = false;
if (!empty($_SESSION['temp_login'])) {
    $showRoleSelector = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'select_role') {
        // Completar login con el rol seleccionado
        $selectedRoleId = (int)($_POST['selected_role_id'] ?? 0);
        if (!empty($_SESSION['temp_login']) && $selectedRoleId > 0) {
            $res = authCompleteLogin($_SESSION['temp_login'], $selectedRoleId);
            if (is_array($res) && $res['status'] === 'success') {
                $targetRoute = getFirstAccessibleAdminRoute();
                if ($targetRoute !== null) {
                    header('Location: ' . $adminStartRoute);
                    exit;
                } else {
                    authLogout();
                    $errorMessage = 'El rol seleccionado no cuenta con permisos para acceder al panel de administración.';
                }
            } else {
                $errorMessage = is_array($res) ? ($res['message'] ?? 'Error al completar inicio de sesión.') : 'Error al completar inicio de sesión.';
                $showRoleSelector = true; // Se mantiene en el selector de roles para que elija otro rol
            }
        } else {
            $errorMessage = 'Sesión de ingreso expirada. Por favor intente de nuevo.';
            unset($_SESSION['temp_login']);
            $showRoleSelector = false;
        }
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        require_once __DIR__ . '/src/Support/mbstring_fallback.php';
        require_once __DIR__ . '/src/Support/LoginThrottle.php';
        $espera = \PortalIntranet\Support\LoginThrottle::segundosDeEspera($username);

        if ($username === '' || $password === '') {
            $errorMessage = 'Debe ingresar usuario y contraseña.';
        } elseif ($espera > 0) {
            $minutos = (int) ceil($espera / 60);
            $errorMessage = 'Demasiados intentos fallidos. Intenta de nuevo en ' . $minutos . ($minutos === 1 ? ' minuto.' : ' minutos.');
        } else {
            $res = authLogin($username, $password);
            if ($res !== false) {
                \PortalIntranet\Support\LoginThrottle::exito($username);
            }
            if ($res === true || (is_array($res) && $res['status'] === 'success')) {
                $targetRoute = getFirstAccessibleAdminRoute();
                if ($targetRoute !== null) {
                    header('Location: ' . $adminStartRoute);
                    exit;
                } else {
                    authLogout();
                    $errorMessage = 'Su cuenta no cuenta con permisos para acceder al panel de administración.';
                }
            } elseif (is_array($res) && $res['status'] === 'select_role') {
                $showRoleSelector = true;
            } elseif (is_array($res) && $res['status'] === 'error') {
                $errorMessage = $res['message'] ?? 'Acceso denegado.';
            } else {
                $restantes = \PortalIntranet\Support\LoginThrottle::fallo($username);
                $errorMessage = 'Usuario o contraseña incorrectos.';
                if ($restantes === 0) {
                    $errorMessage .= ' Por seguridad, espera 5 minutos para volver a intentar.';
                } elseif ($restantes <= 2) {
                    $errorMessage .= ' Te ' . ($restantes === 1 ? 'queda 1 intento' : 'quedan ' . $restantes . ' intentos') . ' antes de un bloqueo temporal.';
                }
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión - CPL</title>
    <link rel="stylesheet" href="<?php echo INTRANET_BASE; ?>/public/assets/css/global.css">
    <link rel="stylesheet" href="<?php echo INTRANET_BASE; ?>/public/assets/css/shared/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?php echo INTRANET_BASE; ?>/public/assets/css/login.css">
</head>

<body>
    <div class="login-page">
        <div class="login-card">
            <?php if ($showRoleSelector): ?>
                <!-- Formulario de Selección de Rol -->
                <div style="margin-bottom: 0px; text-align: center; color: #475569;">
                    <div style="flex flex-row content-center items-center; margin-bottom: 6px;">
                        <img src="<?php echo INTRANET_BASE; ?>/public/assets/img/logo-cpl.png" alt="Logo CPL" style="height: 70px; display: block; margin: 0 auto;">
                        <h1 style="margin-top: 10px; font-size: 22px; font-weight: 800; color: #111827;">Seleccionar Rol</h1>
                    </div>
                    <div style="gap:0; margin-bottom: 15px; font-size: 14px; line-height: 1.5;">
                        <p>Hola, <strong style="color:#111827;"><?php echo htmlspecialchars($_SESSION['temp_login']['nombres']); ?></strong>.</p>
                        <p>Tu cuenta tiene más de un rol asignado. Selecciona con cuál deseas ingresar al portal:</p>
                    </div>
                </div>

                <?php if ($errorMessage): ?>
                    <div class="alert"><?php echo htmlspecialchars($errorMessage); ?></div>
                <?php endif; ?>

                <form method="post" action="<?php echo INTRANET_BASE; ?>/login_admin.php">
                    <input type="hidden" name="action" value="select_role">
                    <div class="form-group" style="margin-top: 20px;">
                        <?php foreach ($_SESSION['temp_login']['roles'] as $index => $rol): ?>
                            <label class="role-option" style="display: flex; align-items: center; gap: 12px; padding: 14px 16px; border: 2px solid #E5E7EB; border-radius: 12px; margin-bottom: 12px; cursor: pointer; transition: all 0.2s;" onclick="highlightRoleOption(this)">
                                <input type="radio" name="selected_role_id" value="<?php echo $rol['cargo_id']; ?>" <?php echo $index === 0 ? 'checked' : ''; ?> style="width: auto; margin: 0; cursor: pointer;">
                                <div style="text-align: left;">
                                    <div style="font-weight: 700; color: #1E293B; font-size: 14px; text-transform: uppercase;"><?php echo htmlspecialchars($rol['cargo_nombre']); ?></div>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <button type="submit" class="btn-submit">Ingresar al Portal</button>
                    <a href="<?php echo INTRANET_BASE; ?>/login_admin.php?cancel=1" style="display: block; text-align: center; margin-top: 20px; font-size: 13px; font-weight: 600; color: #64748B; text-decoration: none;">Cancelar e iniciar con otra cuenta</a>
                </form>


            <?php else: ?>
                <!-- Formulario de Credenciales Estándar -->
                <div style="margin-bottom: 0px; text-align: center; color: #475569;">
                    <div style="flex flex-row content-center items-center; margin-bottom: 6px;">
                        <a href="https://cpplambayeque.pe/">
                            <img src="<?php echo INTRANET_BASE; ?>/public/assets/img/logo-cpl.png" alt="Logo CPL" style="height: 70px; display: block; margin: 0 auto;">
                        </a>
                        <h1 style="margin-top: 10px; font-size: 22px; font-weight: 800; color: #111827;">Iniciar sesión</h1>
                    </div>
                    <div style="gap:0; margin-bottom: 15px;">
                        <p>Colegio de Periodistas del Perú </p>
                        <p>Consejo Departamental de Lambayeque</p>
                    </div>
                </div>

                <?php if ($errorMessage): ?>
                    <div class="alert"><?php echo htmlspecialchars($errorMessage); ?></div>
                <?php endif; ?>

                <form method="post" action="<?php echo INTRANET_BASE; ?>/login_admin.php">
                    <div class="form-group">
                        <label for="username">Usuario</label>
                        <input id="username" name="username" type="text" placeholder="Ingrese su usuario" autocomplete="username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" autofocus>
                    </div>

                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <div class="password-field">
                            <input id="password" name="password" type="password" placeholder="Ingrese su contraseña" autocomplete="current-password">
                            <button type="button" class="password-toggle" data-toggle-password="password" aria-label="Mostrar contraseña" aria-pressed="false"><i class="fa-regular fa-eye" aria-hidden="true"></i></button>
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">Ingresar</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
    <script src="<?php echo INTRANET_BASE; ?>/public/assets/js/login.js"></script>
</body>

</html>