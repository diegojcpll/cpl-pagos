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

        if ($username === '' || $password === '') {
            $errorMessage = 'Debe ingresar usuario y contraseña.';
        } else {
            $res = authLogin($username, $password);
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
                $errorMessage = 'Usuario o contraseña incorrecta, o su cuenta está inactiva.';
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
    <style>
        body {
            background: #F3F4F6;
            color: #111827;
            font-family: 'Inter', sans-serif;
        }

        .login-page {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            background: #FFFFFF;
            border-radius: 24px;
            box-shadow: 0 20px 60px rgba(15, 23, 42, 0.12);
            border: 1px solid #E5E7EB;
            padding: 32px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: 600;
            color: #334155;
        }

        .form-group input {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #CBD5E1;
            border-radius: 12px;
            font-size: 15px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #2563EB;
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.12);
        }

        .btn-submit {
            width: 100%;
            padding: 14px;
            background: #D60000;
            border: 1px solid #D60000;
            color: #FFFFFF;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            box-sizing: border-box;
            margin-top: 10px;
        }

        .btn-submit:hover {
            background: #FFFFFF;
            color: #D60000;
            border-color: #D60000;
        }

        .alert {
            margin-bottom: 18px;
            padding: 14px 16px;
            border-radius: 12px;
            background: #FEE2E2;
            color: #991B1B;
            border: 1px solid #FECACA;
        }

        .login-footer {
            margin-top: 24px;
            font-size: 13px;
            color: #64748B;
            text-align: center;
        }
    </style>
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

                <script>
                    function highlightRoleOption(element) {
                        document.querySelectorAll('.role-option').forEach(el => {
                            el.style.borderColor = '#E5E7EB';
                            el.style.background = '#FFFFFF';
                        });
                        element.style.borderColor = '#D60000';
                        element.style.background = '#FFF5F5';
                        const radio = element.querySelector('input[type="radio"]');
                        if (radio) radio.checked = true;
                    }
                    document.addEventListener('DOMContentLoaded', () => {
                        const checkedRadio = document.querySelector('input[name="selected_role_id"]:checked');
                        if (checkedRadio) {
                            highlightRoleOption(checkedRadio.closest('.role-option'));
                        }
                    });
                </script>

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
                        <input id="username" name="username" type="text" placeholder="Ingrese su usuario" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" autofocus>
                    </div>

                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <input id="password" name="password" type="password" placeholder="Ingrese su contraseña">
                    </div>

                    <button type="submit" class="btn-submit">Ingresar</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>

</html>