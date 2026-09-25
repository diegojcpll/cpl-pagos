<?php
require_once __DIR__ . '/core/funciones.php';

portal_start_session();

if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
    header('Location: ' . BASE_PATH . '/portal-colegiado/dashboard.php');
    exit;
}

$errorMessage = '';
$usuario = '';
$contrasena = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = trim($_POST['usuario'] ?? '');
    $contrasena = trim($_POST['contrasena'] ?? '');

    if ($usuario === '' || $contrasena === '') {
        $errorMessage = 'Por favor ingresa tu usuario y contraseña.';
    } else {
        // Utilizamos la función de autenticación de tu core
        $user = authenticate_user($usuario, $contrasena);
        if ($user) {
            $_SESSION['user'] = $user;
            header('Location: ' . BASE_PATH . '/portal-colegiado/dashboard.php');
            exit;
        } else {
            $errorMessage = 'Credenciales incorrectas. Verifica tu usuario y contraseña.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión | CPL</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --brand-red: #ED1925;
            --brand-black: #000000;
            --brand-graphite: #201E1F;
            --brand-gray: #686868;
            --brand-yellow: #FFBE00;
            --input-border: #d8dde4;
            --text-main: #111111;
            --text-soft: #5f6368;
            --shadow-main: 0 18px 42px rgba(10, 14, 22, 0.12);
            --radius-md: 8px;
            --control-height: 40px;
            --space-1: 8px;
            --space-2: 12px;
            --space-3: 16px;
            --space-4: 20px;
            --space-5: 24px;
            --space-fields: 24px;
            --space-groups: 20px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
            color: var(--text-main);
            background: #686868;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .login-container {
            width: min(480px, 100%);
        }

        .login-frame {
            background: #ffffff;
            border-radius: var(--radius-md);
            border: 2px solid #686868;
            box-shadow: 0 6px 18px rgba(16, 24, 40, 0.08);
            padding: var(--space-5) 32px;
            text-align: center;
        }

        /* Header: Logo y título */
        .login-header {
            margin-bottom: var(--space-fields);
        }

        .logo-block {
            margin-bottom: var(--space-2);
            display: flex;
            justify-content: center;
        }

        .logo-block img {
            width: 145px;
            height: 150px;
            object-fit: contain;
        }

        .header-title {
            margin: 0 0 var(--space-1);
            font-size: 28px;
            font-weight: 700;
            color: var(--text-main);
            line-height: 1.2;
        }

        .header-subtitle {
            margin: 0;
            font-size: 14px;
            font-weight: 400;
            color: var(--text-soft);
        }

        /* Formulario */
        .login-form {
            display: flex;
            flex-direction: column;
            gap: var(--space-groups);
            padding: var(--space-fields);
            border: 1px solid #d1d5db;
            border-radius: 12px;
            background: #ffffff;
            margin-bottom: var(--space-5);
        }

        .form-group {
            text-align: left;
            display: flex;
            flex-direction: column;
            gap: var(--space-1);
        }

        .form-label {
            display: block;
            font-size: 14px;
            font-weight: 500;
            color: var(--text-main);
        }

        .form-input {
            width: 100%;
            height: var(--control-height);
            padding: 12px;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            font-weight: 400;
            border: 1px solid var(--input-border);
            border-radius: var(--radius-md);
            color: var(--text-main);
            background: #ffffff;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .form-input:focus {
            outline: none;
            border-color: var(--brand-red);
            box-shadow: 0 0 0 3px rgba(237, 25, 37, 0.1);
        }

        .form-input.error {
            border-color: var(--brand-red);
            background-color: #FEF2F2;
        }

        .form-input.error:focus {
            box-shadow: 0 0 0 3px rgba(237, 25, 37, 0.2);
        }

        .form-input::placeholder {
            color: #999999;
        }

        .form-help {
            display: block;
            font-size: 12px;
            font-weight: 400;
            color: var(--text-soft);
        }

        .form-help.error {
            display: flex;
            align-items: center;
            gap: 6px;
            color: var(--brand-red);
            font-weight: 500;
        }

        .form-help.error::before {
            content: "⚠";
            font-size: 14px;
        }

        /* Mensaje de error */
        .error-banner {
            background: #FEE2E2;
            border: 1px solid #FCA5A5;
            border-radius: var(--radius-md);
            padding: 12px 16px;
            margin-bottom: var(--space-5);
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }

        .error-banner::before {
            content: "⚠";
            color: var(--brand-red);
            font-size: 18px;
            flex: 0 0 auto;
        }

        .error-text {
            font-size: 13px;
            font-weight: 500;
            color: var(--brand-red);
        }

        /* Botón */
        .form-button {
            height: var(--control-height);
            padding: 0 20px;
            background: var(--brand-red);
            color: #ffffff;
            border: none;
            border-radius: var(--radius-md);
            font-size: 14px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: background-color 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .form-button:hover {
            background-color: #D41820;
        }

        .form-button:active {
            background-color: #B91218;
        }

        /* Pie de formulario */
        .login-footer {
            border-top: 1px solid #e5e7eb;
            padding-top: var(--space-3);
            text-align: center;
        }

        .footer-text {
            margin: 0;
            font-size: 12px;
            font-weight: 400;
            color: var(--text-soft);
            line-height: 1.6;
        }

        .footer-text strong {
            font-weight: 600;
            color: var(--text-main);
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-frame">
            <!-- Header -->
            <div class="login-header">
                <div class="logo-block">
                    <a href="https://cpplambayeque.pe/">
                        <img src="https://cpplambayeque.pe/assets/img/logo-cpl.png" alt="CPL Logo">
                    </a>
                </div>
                <h1 class="header-title">Iniciar sesión</h1>
                <p class="header-subtitle">Acceso a plataforma de colegiados</p>
            </div>

            <?php if ($errorMessage !== ''): ?>
            <div class="error-banner">
                <span class="error-text"><?php echo htmlspecialchars($errorMessage); ?></span>
            </div>
            <?php endif; ?>

            <!-- Formulario -->
            <form method="POST" class="login-form">
                <!-- Campo: Usuario -->
                <div class="form-group">
                    <label class="form-label" for="usuario">Usuario <span style="color: var(--brand-red);">*</span></label>
                    <input 
                        type="text" 
                        id="usuario" 
                        name="usuario" 
                        class="form-input"
                        placeholder="Ingrese su usuario"
                        value="<?php echo htmlspecialchars($usuario); ?>"
                    >
                    <span class="form-help">Ingrese su nombre de usuario</span>
                </div>

                <!-- Campo: Contraseña -->
                <div class="form-group">
                    <label class="form-label" for="contrasena">Contraseña <span style="color: var(--brand-red);">*</span></label>
                    <input 
                        type="password" 
                        id="contrasena" 
                        name="contrasena" 
                        class="form-input"
                        placeholder="Ingrese su contraseña"
                        autocomplete="current-password"
                    >
                    <span class="form-help">Ingrese su contraseña de acceso</span>
                </div>

                <!-- Botón de envío -->
                <button type="submit" class="form-button">
                    <span>→</span>
                    <span>Ingresar</span>
                </button>
            </form>

            <!-- Pie de forma -->
            <div class="login-footer">
                <p class="footer-text">
                    <strong>Nota:</strong> Utilizamos tus datos solo para verificar tu membresía en el Colegio de Periodistas de Lambayeque
                </p>
            </div>
        </div>
    </div>
</body>
</html>