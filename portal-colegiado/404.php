<?php
require_once __DIR__ . '/../config/basePath.php';
require_once __DIR__ . '/../core/funciones.php';

portal_start_session();

// Determinar a dónde redirigir de regreso
$backUrl = BASE_PATH . '/login.php';
if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
    $backUrl = BASE_PATH . '/portal-colegiado/dashboard.php';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Página no encontrada | Intranet CPL</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --brand-red: #ED1925;
            --brand-graphite: #201E1F;
            --text-main: #111111;
            --text-soft: #5f6368;
            --radius-lg: 16px;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: #f8fafc;
            color: var(--text-main);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 24px;
        }

        .error-card {
            background-color: #ffffff;
            border-radius: var(--radius-lg);
            box-shadow: 0 20px 25px -5px rgb(0 0 0 / 0.1), 0 8px 10px -6px rgb(0 0 0 / 0.1);
            max-width: 460px;
            width: 100%;
            padding: 40px 32px;
            text-align: center;
            border-top: 4px solid var(--brand-red);
        }

        .icon-wrap {
            width: 80px;
            height: 80px;
            background-color: #fef2f2;
            color: var(--brand-red);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 24px;
        }

        .icon-wrap svg {
            width: 40px;
            height: 40px;
        }

        .error-code {
            font-size: 72px;
            font-weight: 800;
            color: var(--brand-graphite);
            line-height: 1;
            margin-bottom: 8px;
            letter-spacing: -2px;
        }

        .error-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--brand-graphite);
            margin-bottom: 12px;
        }

        .error-desc {
            font-size: 14px;
            color: var(--text-soft);
            margin-bottom: 30px;
            line-height: 1.6;
        }

        .back-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background-color: var(--brand-red);
            color: #ffffff;
            text-decoration: none;
            padding: 12px 24px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            transition: background-color 0.2s ease, transform 0.1s ease;
            box-shadow: 0 4px 6px -1px rgb(237 25 37 / 0.2);
        }

        .back-btn:hover {
            background-color: #d1121c;
        }

        .back-btn:active {
            transform: scale(0.98);
        }
    </style>
</head>
<body>
    <div class="error-card">
        <div class="icon-wrap">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
        </div>
        <div class="error-code">404</div>
        <h1 class="error-title">Página no encontrada</h1>
        <p class="error-desc">
            La página que estás intentando buscar no existe o ha sido movida como parte de la reestructuración de la Intranet.
        </p>
        <a href="<?php echo htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8'); ?>" class="back-btn">
            <span>Volver al inicio</span>
        </a>
    </div>
</body>
</html>
