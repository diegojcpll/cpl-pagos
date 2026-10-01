<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../includes/public/components/render-components.php';
require_once __DIR__ . '/../../api/auth.php';

requireLogin('/login_admin.php');
requirePermission('gestion_tickets', 'view');

date_default_timezone_set('America/Lima');

$pageTitle = 'Gestión de Tickets';
$currentSection = 'gestion_operativa';
$currentSubsection = 'gestion_tickets';

$canAcceptTickets = hasPermission('gestion_tickets', 'accept');
$canObserveTickets = hasPermission('gestion_tickets', 'observe');
$canRejectTickets = hasPermission('gestion_tickets', 'reject');
$canDeriveTickets = hasPermission('gestion_tickets', 'derive');
$canDeleteTickets = hasPermission('gestion_tickets', 'delete');
$hasAnyTicketAction = $canAcceptTickets || $canObserveTickets || $canRejectTickets || $canDeriveTickets || $canDeleteTickets;

function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function db(): mysqli {
    return getConnection();
}

function estadoClassTicket(string $estado): string {
    return match (true) {
        str_contains($estado, 'Aceptado') => 'ticket-chip--aceptado',
        str_contains($estado, 'Observado') => 'ticket-chip--observado',
        str_contains($estado, 'Rechazado') => 'ticket-chip--rechazado',
        str_contains($estado, 'Derivado') => 'ticket-chip--derivado',
        default => 'ticket-chip--pendiente',
    };
}

$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $id = (int)($_POST['tic_id'] ?? 0);
    $areaDestino = trim((string)($_POST['area_destino'] ?? ''));

    if ($accion === 'eliminar') {
        if (!$canDeleteTickets) {
            http_response_code(403);
            die('No tienes permiso para eliminar tickets.');
        }

        if ($id > 0) {
            $stmtSel = $db->prepare("SELECT tic_archivo FROM ticket_soporte WHERE tic_id = ?");
            $stmtSel->bind_param('i', $id);
            $stmtSel->execute();
            $resSel = $stmtSel->get_result();

            if ($rowSel = $resSel->fetch_assoc()) {
                $archivo = trim((string)($rowSel['tic_archivo'] ?? ''));
                if ($archivo !== '') {
                    $projectRoot = dirname(__DIR__, 2);
                    $jsonFiles = json_decode($archivo, true);
                    $filesToDelete = is_array($jsonFiles) ? $jsonFiles : array_map('trim', explode(',', $archivo));

                    foreach ($filesToDelete as $f) {
                        $f = trim((string)$f);
                        if ($f === '' || preg_match('/^https?:\/\//i', $f)) continue;

                        $fullPath = $projectRoot . '/' . ltrim($f, '/');
                        if (file_exists($fullPath) && is_file($fullPath)) {
                            @unlink($fullPath);
                        }
                    }
                }
            }
            $stmtSel->close();

            $stmtDel = $db->prepare("DELETE FROM ticket_soporte WHERE tic_id = ?");
            $stmtDel->bind_param('i', $id);
            $stmtDel->execute();
            $stmtDel->close();
        }

        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }

    $nuevoEstado = match ($accion) {
        'aceptar' => 'Aceptado',
        'observar' => 'Observado',
        'rechazar' => 'Rechazado',
        'derivar' => 'Derivado',
        default => ''
    };

    if ($id > 0 && $nuevoEstado !== '') {
        $stmt = $db->prepare("UPDATE ticket_soporte SET tic_estado = ? WHERE tic_id = ?");
        $stmt->bind_param('si', $nuevoEstado, $id);
        $stmt->execute();
    }

    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

$categoriasResult = $db->query("
    SELECT cat_tic_id, cat_tic_nombre
    FROM categoria_ticket
    WHERE cat_tic_estado = 1
    ORDER BY cat_tic_nombre ASC
");

$categorias = $categoriasResult ? $categoriasResult->fetch_all(MYSQLI_ASSOC) : [];

$resultado = $db->query("
    SELECT
        t.tic_id,
        t.usu_id,
        t.tic_codigo,
        t.tic_categoria,
        t.tic_asunto,
        t.tic_descripcion,
        t.tic_archivo,
        t.tic_estado,
        t.tic_fecha,
        c.cat_tic_nombre
    FROM ticket_soporte t
    LEFT JOIN categoria_ticket c ON c.cat_tic_id = t.tic_categoria
    ORDER BY t.tic_id DESC
");

$tickets = $resultado ? $resultado->fetch_all(MYSQLI_ASSOC) : [];

$totalTickets = count($tickets);
$totalPendientes = 0;
$totalAceptados = 0;
$totalObservados = 0;
$totalDerivados = 0;
$totalRechazados = 0;

foreach ($tickets as $ticket) {
    $estado = (string)($ticket['tic_estado'] ?? 'Pendiente');

    if ($estado === 'Pendiente') $totalPendientes++;
    if ($estado === 'Aceptado') $totalAceptados++;
    if ($estado === 'Observado') $totalObservados++;
    if ($estado === 'Derivado') $totalDerivados++;
    if ($estado === 'Rechazado') $totalRechazados++;
}
?>

<!DOCTYPE html>
<html lang="es">

<?php include __DIR__ . '/../partials/admin_head.php'; ?>

<link rel="stylesheet" href="<?= e($basePath) ?>/assets/css/tickets.css?v=<?= time() ?>">

<body>

<?php include __DIR__ . '/../partials/admin_topbar.php'; ?>

<div class="admin-layout" id="adminLayout">

    <?php include __DIR__ . '/../partials/admin_sidebar.php'; ?>

    <section class="admin-content">
        <main class="admin-page tickets-page">

            <nav class="admin-breadcrumb" aria-label="Breadcrumb">
                <a href="<?= e($basePath) ?>/portal-admin/dashboard.php">Dashboard</a>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <a href="#">Gestión Operativa</a>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current">Tickets</span>
            </nav>

            <header class="page__header">
                <div>
                    <h1>Administración de Tickets</h1>
                    <p>Gestiona las solicitudes de soporte técnico registradas en el sistema.</p>
                </div>
            </header>

            <section class="tickets-stats">
                <button type="button" class="ticket-stat-card is-active" data-estado="Todos">
                    <div class="ticket-stat-card__icon ticket-stat-card__icon--total">
                        <i class="fa-solid fa-ticket"></i>
                    </div>
                    <div>
                        <strong><?= $totalTickets ?></strong>
                        <span>Total tickets</span>
                    </div>
                </button>

                <button type="button" class="ticket-stat-card" data-estado="Pendiente">
                    <div class="ticket-stat-card__icon ticket-stat-card__icon--pendiente">
                        <i class="fa-solid fa-clock"></i>
                    </div>
                    <div>
                        <strong><?= $totalPendientes ?></strong>
                        <span>Pendientes</span>
                    </div>
                </button>

                <button type="button" class="ticket-stat-card" data-estado="Aceptado">
                    <div class="ticket-stat-card__icon ticket-stat-card__icon--aceptado">
                        <i class="fa-solid fa-check"></i>
                    </div>
                    <div>
                        <strong><?= $totalAceptados ?></strong>
                        <span>Aceptados</span>
                    </div>
                </button>

                <button type="button" class="ticket-stat-card" data-estado="Observado">
                    <div class="ticket-stat-card__icon ticket-stat-card__icon--observado">
                        <i class="fa-solid fa-comment-dots"></i>
                    </div>
                    <div>
                        <strong><?= $totalObservados ?></strong>
                        <span>Observados</span>
                    </div>
                </button>
                <!-- 
                <button type="button" class="ticket-stat-card" data-estado="Derivado">
                    <div class="ticket-stat-card__icon ticket-stat-card__icon--derivado">
                        <i class="fa-solid fa-share"></i>
                    </div>
                    <div>
                        <strong><?= $totalDerivados ?></strong>
                        <span>Derivados</span>
                    </div>
                </button>

                <button type="button" class="ticket-stat-card" data-estado="Rechazado">
                    <div class="ticket-stat-card__icon ticket-stat-card__icon--rechazado">
                        <i class="fa-solid fa-ban"></i>
                    </div>
                    <div>
                        <strong><?= $totalRechazados ?></strong>
                        <span>Rechazados</span>
                    </div>
                </button>
                 -->
            </section>

            <section class="admin-panel tickets-filters-panel">
                <div class="tickets-filters">
                    <div class="tickets-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" id="ticketsSearchInput"
                               placeholder="Buscar por código, usuario, categoría, asunto o estado..."
                               autocomplete="off">
                    </div>

                    <select id="estadoFilter">
                        <option value="Todos">Todos los estados</option>
                        <option value="Pendiente">Pendiente</option>
                        <option value="Aceptado">Aceptado</option>
                        <option value="Observado">Observado</option>
                        <option value="Derivado">Derivado</option>
                        <option value="Rechazado">Rechazado</option>
                    </select>

                    <select id="categoriaFilter">
                        <option value="Todas">Todas las categorías</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?= e($cat['cat_tic_nombre']) ?>">
                                <?= e($cat['cat_tic_nombre']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="button" class="btn btn-secondary-outline tickets-clear-btn" id="limpiarFiltrosBtn">
                        <i class="fa-solid fa-rotate-left"></i>
                        <span>Limpiar</span>
                    </button>
                </div>
            </section>

            <section class="admin-panel">
                <div class="admin-panel__header">
                    <div>
                        <h2>Lista de Tickets</h2>
                        <p><span id="ticketsCount"><?= $totalTickets ?></span> ticket(s) encontrado(s)</p>
                    </div>
                </div>

                <div class="tickets-table-wrapper">
                    <table class="tickets-table">
                        <thead>
                        <tr>
                            <th>ID</th>
                            <th>Código</th>
                            <th>Usuario</th>
                            <th>Categoría</th>
                            <th>Asunto</th>
                            <th>Estado</th>
                            <th>Fecha</th>
                            <th>Archivo</th>
                            <th>Acciones</th>
                        </tr>
                        </thead>

                        <tbody>
                        <?php foreach ($tickets as $ticket): ?>
                            <?php
                            $id = (int)$ticket['tic_id'];
                            $codigo = (string)$ticket['tic_codigo'];
                            $usuario = (string)$ticket['usu_id'];
                            $categoria = (string)($ticket['cat_tic_nombre'] ?? 'Sin categoría');
                            $asunto = (string)$ticket['tic_asunto'];
                            $descripcion = (string)$ticket['tic_descripcion'];
                            $estado = (string)($ticket['tic_estado'] ?? 'Pendiente');
                            $archivo = (string)($ticket['tic_archivo'] ?? '');
                            $fecha = (string)($ticket['tic_fecha'] ?? '');

                            $searchText = mb_strtolower(
                                $id . ' ' . $codigo . ' ' . $usuario . ' ' . $categoria . ' ' . $asunto . ' ' . $descripcion . ' ' . $estado
                            );
                            ?>

                            <tr class="ticket-row"
                                data-id="<?= $id ?>"
                                data-estado="<?= e($estado) ?>"
                                data-categoria="<?= e($categoria) ?>"
                                data-search="<?= e($searchText) ?>">

                                <td><?= $id ?></td>

                                <td>
                                    <strong><?= e($codigo) ?></strong>
                                </td>

                                <td>
                                    <span>Usuario #<?= e($usuario) ?></span>
                                </td>

                                <td>
                                    <span class="ticket-chip ticket-chip--categoria">
                                        <?= e($categoria) ?>
                                    </span>
                                </td>

                                <td class="ticket-asunto"><?= e($asunto) ?></td>

                                <td>
                                    <span class="ticket-chip <?= e(estadoClassTicket($estado)) ?>">
                                        <?= e($estado) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= $fecha !== '' ? e(date('d/m/Y H:i', strtotime($fecha))) : '-' ?>
                                </td>

                                <td>
                                    <?php if ($archivo !== ''): ?>
                                        <a class="ticket-file" href="<?= e($basePath . '/' . $archivo) ?>" target="_blank">
                                            <i class="fa-solid fa-paperclip"></i>
                                            Ver
                                        </a>
                                    <?php else: ?>
                                        <span>-</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <div class="tickets-actions">
                                        <button type="button" class="table-action" title="Ver detalle"
                                                onclick="abrirModalDetalle(<?= $id ?>)">
                                            <i class="fa-regular fa-eye"></i>
                                        </button>

                                        <?php if ($hasAnyTicketAction): ?>
                                        <div class="actions-menu">
                                            <button type="button" class="table-action actions-menu__btn"
                                                    onclick="toggleTicketMenu(event, <?= $id ?>)">
                                                <i class="fa-solid fa-ellipsis"></i>
                                            </button>

                                            <div class="actions-menu__dropdown" id="ticketMenu<?= $id ?>">
                                                <?php if ($canAcceptTickets): ?>
                                                <button type="button" onclick="abrirModalAccion('aceptar', <?= $id ?>)">
                                                    <i class="fa-solid fa-check"></i>
                                                    Aceptar
                                                </button>
                                                <?php endif; ?>

                                                <?php if ($canObserveTickets): ?>
                                                <button type="button" onclick="abrirModalAccion('observar', <?= $id ?>)">
                                                    <i class="fa-solid fa-comment-dots"></i>
                                                    Observar
                                                </button>
                                                <?php endif; ?>

                                                <?php if ($canRejectTickets): ?>
                                                <button type="button" onclick="abrirModalAccion('rechazar', <?= $id ?>)">
                                                    <i class="fa-solid fa-ban"></i>
                                                    Rechazar
                                                </button>
                                                <?php endif; ?>

                                                <?php if ($canDeriveTickets): ?>
                                                <button type="button" onclick="abrirModalAccion('derivar', <?= $id ?>)">
                                                    <i class="fa-solid fa-share"></i>
                                                    Derivar
                                                </button>
                                                <?php endif; ?>

                                                <?php if ($canDeleteTickets): ?>
                                                <button type="button" style="color: #dc2626;"
                                                    data-id="<?= $id ?>"
                                                    data-codigo="<?= e($codigo) ?>"
                                                    onclick="confirmarEliminarTicketBtn(this)">
                                                    <i class="fa-solid fa-trash-can" style="color: #dc2626;"></i>
                                                    Eliminar
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($tickets)): ?>
                            <tr>
                                <td colspan="9" class="tickets-empty">No hay tickets registrados.</td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

        </main>
    </section>
</div>

<div class="modal-backdrop" id="detalleTicketModal" hidden>
    <div class="modal modal--compact">
        <div class="modal__header">
            <div>
                <h2>Detalle del Ticket</h2>
                <p>Información completa del ticket seleccionado.</p>
            </div>

            <button type="button" class="modal__close" onclick="cerrarModalDetalle()">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="modal__body">
            <div class="ticket-resumen-card">
                <div class="ticket-detail-grid">
                    <div><span>ID</span><strong id="detalleId">-</strong></div>
                    <div><span>Código</span><strong id="detalleCodigo">-</strong></div>
                    <div><span>Usuario</span><strong id="detalleUsuario">-</strong></div>
                    <div><span>Categoría</span><strong id="detalleCategoria">-</strong></div>
                    <div><span>Asunto</span><strong id="detalleAsunto">-</strong></div>
                    <div><span>Estado</span><strong id="detalleEstado">-</strong></div>
                    <div><span>Fecha</span><strong id="detalleFecha">-</strong></div>
                    <div><span>Archivo</span><strong id="detalleArchivo">-</strong></div>
                </div>
            </div>

            <div class="ticket-detail-section">
                <h3>Descripción</h3>
                <p id="detalleDescripcion">Sin descripción.</p>
            </div>
        </div>

        <div class="modal__footer">
            <button type="button" class="btn btn-secondary-outline" onclick="cerrarModalDetalle()">
                Cerrar
            </button>
        </div>
    </div>
</div>

<div class="modal-backdrop" id="accionTicketModal" hidden>
    <div class="modal modal--compact">
        <form method="POST">
            <input type="hidden" name="tic_id" id="accionTicketId">
            <input type="hidden" name="accion" id="accionTicketTipo">

            <div class="modal__header">
                <div>
                    <h2 id="accionTicketTitulo">Gestionar ticket</h2>
                    <p id="accionTicketSubtitulo">Confirma la acción seleccionada.</p>
                </div>

                <button type="button" class="modal__close" onclick="cerrarModalAccion()">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="modal__body">
                <div class="form-field" id="campoAreaDestino" style="display:none;">
                    <label for="areaDestino">Área destino</label>
                    <select name="area_destino" id="areaDestino">
                        <option value="">Seleccione un área</option>
                        <option value="Soporte Técnico">Soporte Técnico</option>
                        <option value="Administración">Administración</option>
                        <option value="Sistemas">Sistemas</option>
                        <option value="Mesa de Partes">Mesa de Partes</option>
                        <option value="Secretaría">Secretaría</option>
                    </select>
                </div>

                <div class="form-field">
                    <label for="accionObservacion">Observación / comentario</label>
                    <textarea name="observacion" id="accionObservacion" rows="4"
                              placeholder="Escriba un comentario interno..."></textarea>
                </div>
            </div>

            <div class="modal__footer">
                <button type="button" class="btn btn-secondary-outline" onclick="cerrarModalAccion()">
                    Cancelar
                </button>

                <button type="submit" class="btn btn-primary" id="accionTicketSubmit">
                    Confirmar
                </button>
            </div>
        </form>
    </div>
</div>

<div class="modal-backdrop" id="eliminarTicketModal" hidden>
    <div class="modal modal--compact">
        <form method="POST" id="eliminarTicketForm">
            <input type="hidden" name="tic_id" id="eliminarTicId">
            <input type="hidden" name="accion" value="eliminar">

            <div class="modal__header">
                <div>
                    <h2 style="color: #dc2626;">Eliminar Ticket</h2>
                    <p>Confirma la eliminación permanente de este ticket.</p>
                </div>
                <button type="button" class="modal__close" onclick="cerrarModalEliminarTicket()">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="modal__body">
                <div style="background-color: #fef2f2; border: 1px solid #fca5a5; border-radius: 12px; padding: 16px; display: flex; gap: 12px; align-items: flex-start;">
                    <i class="fa-solid fa-triangle-exclamation" style="color: #dc2626; font-size: 20px; margin-top: 2px;"></i>
                    <div style="font-size: 14px; color: #374151; line-height: 1.5;">
                        ¿Estás seguro de que deseas eliminar el ticket <strong id="eliminarCodigoTicket"></strong>?
                        <br><br>
                        <span style="color: #dc2626; font-weight: 600; font-size: 13px;">Esta acción eliminará permanentemente el registro del ticket y cualquier archivo adjunto del servidor.</span>
                    </div>
                </div>
            </div>

            <div class="modal__footer">
                <button type="button" class="btn btn-secondary-outline" onclick="cerrarModalEliminarTicket()">
                    Cancelar
                </button>
                <button type="submit" class="btn btn-danger" style="background-color: #dc2626; color: #ffffff; border-color: #dc2626;">
                    <i class="fa-solid fa-trash-can"></i> Sí, eliminar
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    window.ticketsData = <?= json_encode(
        array_map(function (array $ticket): array {
            return [
                'id' => (int)$ticket['tic_id'],
                'codigo' => $ticket['tic_codigo'] ?? '',
                'usuario' => $ticket['usu_id'] ?? '',
                'categoria' => $ticket['cat_tic_nombre'] ?? 'Sin categoría',
                'asunto' => $ticket['tic_asunto'] ?? '',
                'descripcion' => $ticket['tic_descripcion'] ?? '',
                'archivo' => $ticket['tic_archivo'] ?? '',
                'estado' => $ticket['tic_estado'] ?? 'Pendiente',
                'fecha' => !empty($ticket['tic_fecha']) ? date('d/m/Y H:i', strtotime((string)$ticket['tic_fecha'])) : '',
            ];
        }, $tickets),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    ) ?>;
</script>

<script src="<?= e($basePath) ?>/assets/js/tickets.js?v=<?= time() ?>"></script>
<script src="<?= e($basePath) ?>/assets/js/admin-menu.js?v=<?= time() ?>"></script>

</body>
</html>