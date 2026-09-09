<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../api/auth.php';

requireLogin('/login_admin.php');
requirePermission('tipo_tramites', 'view');

date_default_timezone_set('America/Lima');

$pageTitle = 'Tipo de Trámites';
$currentSection = 'configuracion';
$currentSubsection = 'tipo_tramites';

$canCreateTipoTramite = hasPermission('tipo_tramites', 'create');
$canEditTipoTramite = hasPermission('tipo_tramites', 'edit');
$canDisableTipoTramite = hasPermission('tipo_tramites', 'disable');
$canDeleteTipoTramite = hasPermission('tipo_tramites', 'delete');
$hasAnyTipoTramiteAction = $canEditTipoTramite || $canDisableTipoTramite || $canDeleteTipoTramite;

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function db(): mysqli
{
    return getConnection();
}

function moneyFormat($value): string
{
    return 'S/ ' . number_format((float) $value, 2);
}

$db = db();

$mensaje = $_GET['msg'] ?? '';
$tipoMensaje = $_GET['type'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    try {
        if ($accion === 'crear' && !$canCreateTipoTramite) {
            http_response_code(403);
            die('No tienes permiso para crear tipos de trámite.');
        }

        if ($accion === 'actualizar' && !$canEditTipoTramite) {
            http_response_code(403);
            die('No tienes permiso para editar tipos de trámite.');
        }

        if ($accion === 'crear' || $accion === 'actualizar') {
            $titId = (int) ($_POST['tit_id'] ?? 0);
            $titGrupo = trim((string) ($_POST['tit_grupo'] ?? ''));
            $titNombre = trim((string) ($_POST['tit_nombre'] ?? ''));
            $titMonto = (float) ($_POST['tit_monto'] ?? 0);
            $titActivo = isset($_POST['tit_activo']) ? 1 : 0;
            $titEstado = isset($_POST['tit_estado']) ? 1 : 0;

            if ($titNombre === '') {
                throw new RuntimeException('El nombre del trámite es obligatorio.');
            }

            if ($titMonto < 0) {
                throw new RuntimeException('El monto no puede ser negativo.');
            }

            if ($accion === 'crear') {
                $stmt = $db->prepare("
                    INSERT INTO tipo_tramite (
                        tit_grupo,
                        tit_nombre,
                        tit_monto,
                        tit_activo,
                        tit_estado
                    )
                    VALUES (?, ?, ?, ?, ?)
                ");

                $stmt->bind_param('ssdii', $titGrupo, $titNombre, $titMonto, $titActivo, $titEstado);
                $stmt->execute();
                $stmt->close();

                header('Location: ' . $_SERVER['PHP_SELF'] . '?msg=' . urlencode('Tipo de trámite registrado correctamente.') . '&type=success');
                exit;
            }

            if ($accion === 'actualizar') {
                if ($titId <= 0) {
                    throw new RuntimeException('ID inválido.');
                }

                $stmt = $db->prepare("
                    UPDATE tipo_tramite
                    SET tit_grupo = ?,
                        tit_nombre = ?,
                        tit_monto = ?,
                        tit_activo = ?,
                        tit_estado = ?
                    WHERE tit_id = ?
                ");

                $stmt->bind_param('ssdiii', $titGrupo, $titNombre, $titMonto, $titActivo, $titEstado, $titId);
                $stmt->execute();
                $stmt->close();

                header('Location: ' . $_SERVER['PHP_SELF'] . '?msg=' . urlencode('Tipo de trámite actualizado correctamente.') . '&type=success');
                exit;
            }
        }

        if ($accion === 'cambiar_estado') {
            if (!$canDisableTipoTramite) {
                http_response_code(403);
                die('No tienes permiso para cambiar el estado de tipos de trámite.');
            }

            $titId = (int) ($_POST['tit_id'] ?? 0);
            $nuevoEstado = (int) ($_POST['nuevo_estado'] ?? 0);

            if ($titId <= 0) {
                throw new RuntimeException('ID inválido.');
            }

            $stmt = $db->prepare("
                UPDATE tipo_tramite
                SET tit_estado = ?,
                    tit_activo = ?
                WHERE tit_id = ?
            ");

            $stmt->bind_param('iii', $nuevoEstado, $nuevoEstado, $titId);
            $stmt->execute();
            $stmt->close();

            $msg = $nuevoEstado === 1
                ? 'Tipo de trámite activado correctamente.'
                : 'Tipo de trámite desactivado correctamente.';

            header('Location: ' . $_SERVER['PHP_SELF'] . '?msg=' . urlencode($msg) . '&type=success');
            exit;
        }

        if ($accion === 'eliminar') {
            if (!$canDeleteTipoTramite) {
                http_response_code(403);
                die('No tienes permiso para eliminar tipos de trámite.');
            }

            $titId = (int) ($_POST['tit_id'] ?? 0);

            if ($titId <= 0) {
                throw new RuntimeException('ID inválido.');
            }

            try {
                $stmt = $db->prepare("DELETE FROM tipo_tramite WHERE tit_id = ?");
                $stmt->bind_param('i', $titId);
                $stmt->execute();
                $stmt->close();

                header('Location: ' . $_SERVER['PHP_SELF'] . '?msg=' . urlencode('Tipo de trámite eliminado correctamente.') . '&type=success');
                exit;
            } catch (mysqli_sql_exception $e) {
                $stmt = $db->prepare("
                    UPDATE tipo_tramite
                    SET tit_estado = 0,
                        tit_activo = 0
                    WHERE tit_id = ?
                ");

                $stmt->bind_param('i', $titId);
                $stmt->execute();
                $stmt->close();

                header('Location: ' . $_SERVER['PHP_SELF'] . '?msg=' . urlencode('El tipo de trámite ya está en uso. Se desactivó correctamente.') . '&type=warning');
                exit;
            }
        }
    } catch (Throwable $e) {
        header('Location: ' . $_SERVER['PHP_SELF'] . '?msg=' . urlencode($e->getMessage()) . '&type=error');
        exit;
    }
}

$resultado = $db->query("
    SELECT
        tit_id,
        tit_grupo,
        tit_nombre,
        tit_monto,
        tit_activo,
        tit_estado,
        tit_fecha_creacion
    FROM tipo_tramite
    ORDER BY tit_id DESC
");

$tipos = $resultado ? $resultado->fetch_all(MYSQLI_ASSOC) : [];

$totalTipos = count($tipos);
$totalActivos = count(array_filter($tipos, fn($t) => (int) $t['tit_estado'] === 1));
$totalInactivos = $totalTipos - $totalActivos;
?>

<!DOCTYPE html>
<html lang="es">

<?php require_once __DIR__ . '/../partials/admin_head.php'; ?>

<body>

    <?php require_once __DIR__ . '/../partials/admin_topbar.php'; ?>

    <div class="admin-layout" id="adminLayout">

        <?php require_once __DIR__ . '/../partials/admin_sidebar.php'; ?>

        <section class="admin-content">
            <main class="admin-page tramites-page">

                <nav class="admin-breadcrumb">
                    <a href="<?= e($basePath) ?>/portal-admin/dashboard.php">Dashboard</a>
                    <span class="admin-breadcrumb__separator">></span>
                    <span>Gestión Operativa</span>
                    <span class="admin-breadcrumb__separator">></span>
                    <span class="admin-breadcrumb__current">Tipo de trámites</span>
                </nav>

                <header class="page__header">
                    <div>
                        <h1><i class="fa-solid <?= e($moduleIcon) ?>"></i> Tipo de Trámites</h1>
                        <p>Administra los tipos de trámite disponibles para los usuarios.</p>
                    </div>
                </header>

                <?php if ($mensaje !== ''): ?>
                    <div class="crud-alert crud-alert--<?= e($tipoMensaje) ?>">
                        <?= e($mensaje) ?>
                    </div>
                <?php endif; ?>

                <section class="tramites-stats">
                    <div class="tramite-stat-card" data-estado="Pendiente">
                        <div class="tramite-stat-card__icon">
                            <i class="fa-solid fa-folder-open"></i>
                        </div>
                        <div class="tramite-stat-card__content">
                            <strong><?= $totalTipos ?></strong>
                            <span>Total tipos</span>
                        </div>
                    </div>

                    <div class="tramite-stat-card" data-estado="Aprobados">
                        <div class="tramite-stat-card__icon">
                            <i class="fa-solid fa-check"></i>
                        </div>
                        <div class="tramite-stat-card__content">
                            <strong><?= $totalActivos ?></strong>
                            <span>Activos</span>
                        </div>
                    </div>

                    <div class="tramite-stat-card" data-estado="Observados">
                        <div class="tramite-stat-card__icon">
                            <i class="fa-solid fa-xmark"></i>
                        </div>
                        <div class="tramite-stat-card__content">
                            <strong><?= $totalInactivos ?></strong>
                            <span>Inactivos</span>
                        </div>
                    </div>
                </section>

                <section class="admin-panel tramites-filters-panel">
                    <div class="tramites-filters">
                        <div class="tramites-search">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input type="text" id="buscarTipoInput" placeholder="Buscar por grupo o nombre del trámite..." autocomplete="off">
                        </div>

                        <select id="estadoTipoFilter">
                            <option value="Todos">Todos los estados</option>
                            <option value="Activo">Activos</option>
                            <option value="Inactivo">Inactivos</option>
                        </select>

                        <button type="button" class="btn btn-secondary-outline" onclick="limpiarFiltros()">
                            <i class="fa-solid fa-rotate-left"></i>
                            Limpiar
                        </button>

                        <?php if ($canCreateTipoTramite): ?>
                            <button type="button" class="btn btn-primary" onclick="abrirModalCrear()">
                                <i class="fa-solid fa-plus"></i>
                                Nuevo tipo
                            </button>
                        <?php endif; ?>
                    </div>
                </section>

                <section class="admin-panel">
                    <div class="admin-panel__header">
                        <div>
                            <h2>Lista de tipos de trámite</h2>
                            <p><span id="tiposCount"><?= count($tipos) ?></span> registro(s) encontrado(s)</p>
                        </div>
                    </div>

                    <div class="tramites-table-wrapper">
                        <table class="tramites-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Grupo</th>
                                    <th>Nombre</th>
                                    <th>Monto</th>
                                    <th>Estado</th>
                                    <th>Fecha creación</th>
                                    <?php if ($hasAnyTipoTramiteAction): ?>
                                        <th>Acciones</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>

                            <tbody id="tipoTramitesBody">
                                <?php foreach ($tipos as $tipo): ?>
                                    <?php
                                    $id = (int) $tipo['tit_id'];
                                    $grupo = (string) ($tipo['tit_grupo'] ?? '');
                                    $nombre = (string) ($tipo['tit_nombre'] ?? '');
                                    $monto = (float) ($tipo['tit_monto'] ?? 0);
                                    $estado = (int) ($tipo['tit_estado'] ?? 0);
                                    $fechaCreacion = (string) ($tipo['tit_fecha_creacion'] ?? '');
                                    $estadoTexto = $estado === 1 ? 'Activo' : 'Inactivo';
                                    $searchText = mb_strtolower($id . ' ' . $grupo . ' ' . $nombre . ' ' . $estadoTexto);
                                    ?>

                                    <tr class="tipo-row" data-search="<?= e($searchText) ?>" data-estado="<?= e($estadoTexto) ?>">
                                        <td><?= $id ?></td>
                                        <td><?= e($grupo !== '' ? $grupo : '-') ?></td>
                                        <td><strong><?= e($nombre) ?></strong></td>
                                        <td><?= e(moneyFormat($monto)) ?></td>
                                        <td>
                                            <span class="tramite-chip <?= $estado === 1 ? 'tramite-chip--aprobado' : 'tramite-chip--rechazado' ?>">
                                                <?= e($estadoTexto) ?>
                                            </span>
                                        </td>
                                        <td><?= $fechaCreacion ? e(date('d/m/Y H:i', strtotime($fechaCreacion))) : '-' ?></td>
                                        <?php if ($hasAnyTipoTramiteAction): ?>
                                            <td>
                                                <div class="tramites-actions">
                                                    <?php if ($canEditTipoTramite): ?>
                                                        <button type="button" class="table-action" title="Editar"
                                                            onclick='abrirModalEditar(<?= json_encode($tipo, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                                            <i class="fa-regular fa-pen-to-square"></i>
                                                        </button>
                                                    <?php endif; ?>

                                                    <?php if ($canDisableTipoTramite): ?>
                                                        <form method="POST" class="inline-form">
                                                            <input type="hidden" name="accion" value="cambiar_estado">
                                                            <input type="hidden" name="tit_id" value="<?= $id ?>">
                                                            <input type="hidden" name="nuevo_estado" value="<?= $estado === 1 ? 0 : 1 ?>">
                                                            <button type="submit" class="table-action" title="<?= $estado === 1 ? 'Desactivar' : 'Activar' ?>">
                                                                <i class="fa-solid <?= $estado === 1 ? 'fa-ban' : 'fa-check' ?>"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>

                                                    <?php if ($canDeleteTipoTramite): ?>
                                                        <form method="POST" class="inline-form" onsubmit="return confirm('¿Deseas eliminar este tipo de trámite?');">
                                                            <input type="hidden" name="accion" value="eliminar">
                                                            <input type="hidden" name="tit_id" value="<?= $id ?>">
                                                            <button type="submit" class="table-action table-action--danger" title="Eliminar">
                                                                <i class="fa-regular fa-trash-can"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>

                                <?php if (empty($tipos)): ?>
                                    <tr>
                                        <td colspan="<?= $hasAnyTipoTramiteAction ? 7 : 6 ?>" class="tramites-empty">
                                            No hay tipos de trámite registrados.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

            </main>
        </section>
    </div>

    <div class="modal-backdrop" id="tipoTramiteModal" hidden>
        <div class="modal modal--compact">
            <form method="POST" id="tipoTramiteForm">
                <input type="hidden" name="accion" id="formAccion" value="crear">
                <input type="hidden" name="tit_id" id="titId">

                <div class="modal__header">
                    <div>
                        <h2 id="modalTitulo">Nuevo tipo de trámite</h2>
                        <p>Define los datos principales del tipo de trámite.</p>
                    </div>

                    <button type="button" class="modal__close" onclick="cerrarModal()">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="modal__body">
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="titGrupo">Grupo</label>
                            <input type="text" name="tit_grupo" id="titGrupo" maxlength="50" placeholder="Ej: tramites">
                        </div>

                        <div class="form-field">
                            <label for="titNombre">Nombre del trámite *</label>
                            <input type="text" name="tit_nombre" id="titNombre" maxlength="255" required>
                        </div>

                        <div class="form-field">
                            <label for="titMonto">Monto</label>
                            <input type="number" name="tit_monto" id="titMonto" min="0" step="0.01" value="0.00">
                        </div>

                        <div class="form-field check-field">
                            <label>
                                <input type="checkbox" name="tit_activo" id="titActivo" checked>
                                Disponible para usuarios
                            </label>

                            <label>
                                <input type="checkbox" name="tit_estado" id="titEstado" checked>
                                Estado activo
                            </label>
                        </div>
                    </div>
                </div>

                <div class="modal__footer">
                    <button type="button" class="btn btn-secondary-outline" onclick="cerrarModal()">Cancelar</button>
                    <button type="submit" class="btn btn-primary" id="submitBtn">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <script src="<?= e($basePath) ?>/assets/js/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/admin-menu.js'); ?>"></script>
    <script src="<?= e($basePath) ?>/assets/js/tipo_tramites.js?v=<?= assetVersion($projectRoot . '/assets/js/tipo_tramites.js') ?>"></script>

</body>

</html>