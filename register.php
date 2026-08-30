<?php
require_once __DIR__ . '/core/funciones.php';

portal_start_session();

$errorMessage = '';
$successMessage = '';
$documento = '';
$registroCpp = '';
$nombre = '';
$correo = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $documento = trim($_POST['documento'] ?? '');
    $registroCpp = trim($_POST['registro_cpp'] ?? '');
    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim($_POST['correo'] ?? '');

    if ($documento === '' || $registroCpp === '' || $nombre === '' || $correo === '') {
        $errorMessage = 'Por favor completa todos los campos para registrarte.';
    } elseif (!preg_match('/^\d{8}$/', $documento)) {
        $errorMessage = 'El DNI debe tener 8 dígitos numéricos.';
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errorMessage = 'Ingresa un correo válido.';
    } else {
        if (register_user($documento, $registroCpp, $nombre, $correo)) {
            $successMessage = '¡Registro exitoso! Ahora puedes iniciar sesión con tus credenciales.';
        } else {
            $errorMessage = 'Error al registrar. El documento o registro CPP ya existe.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro | CPL</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --brand-red: #ED1925;
            --brand-black: #000000;
            --brand-gray: #686868;
            --brand-yellow: #FFBE00;
            --bg-right: #f3f4f6;
            --input-border: #d8dde4;
            --text-main: #141414;
            --text-soft: #667085;
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
            color: var(--text-main);
            background: #dfe3e8;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .login-frame {
            width: min(1180px, 100%);
            border-radius: 28px;
            overflow: hidden;
            box-shadow: 0 20px 55px rgba(14, 23, 38, 0.18);
        }

        .login-shell {
            min-height: min(610px, calc(100vh - 64px));
            display: grid;
            grid-template-columns: 1.05fr 0.95fr;
        }

        .login-left {
            position: relative;
            padding: 34px 36px 24px;
            color: #fff;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background:
                radial-gradient(80% 58% at 80% 94%, rgba(237, 25, 37, 0.9) 0%, rgba(237, 25, 37, 0) 75%),
                radial-gradient(65% 42% at 98% 38%, rgba(237, 25, 37, 0.23) 0%, rgba(237, 25, 37, 0) 78%),
                linear-gradient(132deg, #1a1a1d 5%, #201E1F 52%, #242428 100%);
        }

        .login-badge {
            display: inline-flex;
            align-items: center;
            padding: 11px 16px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.14);
            background: rgba(255, 255, 255, 0.07);
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .login-title {
            margin: 24px 0 14px;
            max-width: 580px;
            font-size: clamp(1.85rem, 4.1vw, 3.5rem);
            line-height: 0.95;
            letter-spacing: -0.03em;
            font-weight: 800;
        }

        .login-title .accent {
            color: var(--brand-yellow);
        }

        .login-desc {
            max-width: 470px;
            font-size: 18px;
            font-weight: 400;
            line-height: 1.6;
            color: rgba(255, 255, 255, 0.9);
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(160px, 1fr));
            gap: 10px;
            max-width: 580px;
            margin-top: 22px;
        }

        .feature-card {
            padding: 13px 12px;
            min-height: 106px;
            border-radius: 22px;
            background: linear-gradient(160deg, rgba(255, 255, 255, 0.12), rgba(255, 255, 255, 0.03));
            border: 1px solid rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(1px);
        }

        .feature-card .eyebrow {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.22em;
            color: rgba(255, 255, 255, 0.73);
        }

        .feature-card .value {
            margin-top: 8px;
            font-size: clamp(0.95rem, 1.2vw, 1.05rem);
            font-weight: 700;
            line-height: 1.22;
        }

        .login-right {
            background: var(--bg-right);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-card {
            width: min(100%, 480px);
            min-height: 520px;
            background: #fff;
            padding: 12px 24px 26px;
            border-radius: 28px;
        }

        .login-head {
            display: flex;
            align-items: center;
            gap: 14px;
            justify-content: center;
            margin-bottom: 24px;
        }

        .logo-block {
            height: 72px;
            width: 72px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: transparent;
        }

        .logo-block img {
            height: 72px;
            width: 72px;
            object-fit: contain;
        }

        .login-head-title h1 {
            margin: 2px 0 0;
            font-size: clamp(1.8rem, 2.8vw, 2.5rem);
            line-height: 1.05;
            font-weight: 800;
            color: #101828;
        }

        .form-field {
            width: 90%;
            margin: 24px auto 0;
        }

        .form-field:first-of-type {
            margin-top: 0;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            color: #667085;
        }

        .form-input {
            width: 100%;
            height: 42px;
            padding: 0 14px;
            border-radius: 14px;
            border: 1px solid var(--input-border);
            outline: none;
            font-size: 13px;
            color: #344054;
            background: #fff;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .form-input::placeholder {
            color: #98a2b3;
        }

        .form-input:focus {
            border-color: #84c2ff;
            box-shadow: 0 0 0 3px rgba(19, 128, 235, 0.15);
        }

        .form-input.error {
            border-color: #ef4444;
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.12);
        }

        .field-help {
            display: none;
            margin-top: 4px;
            font-size: 11px;
            line-height: 1.3;
            color: #ef4444;
        }

        .field-help.show {
            display: block;
        }

        .login-button {
            margin: 20px auto 0;
            width: 90%;
            height: 44px;
            border: 0;
            border-radius: 14px;
            background: var(--brand-red);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.15s ease, background 0.2s ease;
        }

        .login-button:hover {
            background: #c81422;
        }

        .login-button:active {
            transform: translateY(1px);
        }

        .helper-note,
        .info-banner,
        .success-banner,
        .error-banner {
            margin: 20px auto 0;
            width: 90%;
            padding: 14px 16px;
            border-radius: 14px;
            font-size: 13px;
            line-height: 1.6;
            overflow-wrap: anywhere;
        }

        .helper-note {
            border: 1px solid #dde1e7;
            background: #f5f6f8;
            color: var(--text-soft);
        }

        .error-banner {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
        }

        .success-banner {
            background: #ecfdf5;
            border: 1px solid #bbf7d0;
            color: #166534;
        }

        .register-inline {
            margin: 16px auto 0;
            width: 90%;
            padding: 16px 18px;
            border-radius: 16px;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-size: 13px;
            color: #475569;
        }

        .register-link {
            color: var(--brand-red);
            font-weight: 700;
            text-decoration: none;
        }

        .register-link:hover {
            text-decoration: underline;
        }

        @media (max-width: 1080px) {
            .login-shell {
                grid-template-columns: 1fr;
            }

            .login-left {
                min-height: 45vh;
                padding: 40px 24px;
            }

            .login-card {
                min-height: 0;
            }
        }

        @media (max-width: 640px) {
            .login-card {
                padding: 28px 20px;
                border-radius: 22px;
            }

            .login-head-title h1,
            .login-title {
                font-size: 2rem;
            }

            .form-field {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="login-frame">
        <main class="login-shell">
            <section class="login-left">
                <div>
                    <div class="login-badge">COLEGIO DE PERIODISTAS DEL PERÚ CONSEJO LAMBAYEQUE</div>
                    <h2 class="login-title">Regístrate en tu <span class="accent">portal colegiado</span></h2>
                    <p class="login-desc">Completa tus datos para solicitar tu acceso de colegiado. Al terminar, recibirás la confirmación de registro.</p>
                </div>

                <div class="feature-grid" aria-hidden="true">
                    <div class="feature-card">
                        <p class="eyebrow">Accesible</p>
                        <p class="value">Diseño moderno<br>y claro</p>
                    </div>
                    <div class="feature-card">
                        <p class="eyebrow">Seguro</p>
                        <p class="value">Validación<br>en tiempo real</p>
                    </div>
                    <div class="feature-card">
                        <p class="eyebrow">Responsivo</p>
                        <p class="value">Funciona en<br>móvil y desktop</p>
                    </div>
                </div>
            </section>

            <section class="login-right">
                <div class="login-card">
                    <div class="login-head">
                        <div class="logo-block">
                            <img src="<?php echo BASE_PATH; ?>/assets/img/logo-cpl.png" alt="Logo CPL">
                        </div>
                        <div class="login-head-title">
                            <h1>Registro</h1>
                        </div>
                    </div>

                    <?php if ($errorMessage !== ''): ?>
                        <div class="error-banner"><?php echo htmlspecialchars($errorMessage); ?></div>
                    <?php elseif ($successMessage !== ''): ?>
                        <div class="success-banner"><?php echo htmlspecialchars($successMessage); ?></div>
                    <?php endif; ?>

                    <form method="post" id="registerForm" novalidate>
                        <div class="form-field">
                            <label for="documento" class="form-label">Documento de identidad <span class="required">*</span></label>
                            <input type="text" id="documento" name="documento" value="<?php echo htmlspecialchars($documento); ?>" placeholder="Ingresa tu DNI" autocomplete="username" class="form-input" required>
                        </div>

                        <div class="form-field">
                            <label for="registro_cpp" class="form-label">Número de registro CPP <span class="required">*</span></label>
                            <input type="text" id="registro_cpp" name="registro_cpp" value="<?php echo htmlspecialchars($registroCpp); ?>" placeholder="Ej. 014 - 243" autocomplete="off" class="form-input" required>
                        </div>

                        <div class="form-field">
                            <label for="nombre" class="form-label">Nombre completo <span class="required">*</span></label>
                            <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($nombre); ?>" placeholder="Tu nombre completo" autocomplete="name" class="form-input" required>
                        </div>

                        <div class="form-field">
                            <label for="correo" class="form-label">Correo electrónico <span class="required">*</span></label>
                            <input type="email" id="correo" name="correo" value="<?php echo htmlspecialchars($correo); ?>" placeholder="correo@ejemplo.com" autocomplete="email" class="form-input" required>
                        </div>

                        <button type="submit" class="login-button">Crear cuenta</button>
                    </form>

                    <div class="register-inline">
                        <span>¿Ya tienes cuenta?</span>
                        <a href="<?php echo BASE_PATH; ?>/login.php" class="register-link">Inicia sesión</a>
                    </div>

                    <div class="helper-note">En este demo, el registro se muestra como solicitud de acceso. En el producto final puede conectarse con la base de datos y generar acceso real.</div>
                </div>
            </section>
        </main>
    </div>
</body>
</html>
