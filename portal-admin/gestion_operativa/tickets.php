<?php

declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../api/auth.php';

requireLogin('/login_admin.php');
requirePermission('gestion_tickets', 'view');

$canAcceptTickets = hasPermission('gestion_tickets', 'accept');
$canObserveTickets = hasPermission('gestion_tickets', 'observe');
$canRejectTickets = hasPermission('gestion_tickets', 'reject');
$canDeriveTickets = hasPermission('gestion_tickets', 'derive');
$canDeleteTickets = hasPermission('gestion_tickets', 'delete');

$currentSection = 'gestion_operativa';
$currentSubsection = 'gestion_tickets';

$pageTitle = 'Tickets';
$adminHead = __DIR__ . '/../partials/admin_head.php';
$adminTopbar = __DIR__ . '/../partials/admin_topbar.php';
$adminSidebar = __DIR__ . '/../partials/admin_sidebar.php';

if (!is_file($adminHead) || !is_file($adminTopbar) || !is_file($adminSidebar)) {
    exit('Faltan componentes administrativos.');
}

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

// Solo para poblar el <select> de categoría — el listado real de tickets
// se consulta por AJAX en api/tickets.php (action=listar).
$categoriasTickets = [];
$resCategorias = getConnection()->query("
    SELECT cat_tic_nombre
    FROM categoria_ticket
    WHERE cat_tic_estado = 1
    ORDER BY cat_tic_nombre ASC
");
if ($resCategorias) {
    $categoriasTickets = $resCategorias->fetch_all(MYSQLI_ASSOC);
}
?>
<?php require $adminHead; ?>

<?php require $adminTopbar; ?>

<div class="admin-layout" id="adminLayout">

    <?php require $adminSidebar; ?>

    <section class="admin-content">
        <main class="admin-page page">

            <nav class="admin-breadcrumb" aria-label="Ruta de navegación">
                <a href="<?= e($basePath . '/portal-admin/dashboard.php'); ?>">Dashboard</a>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Portal web</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span>Gestión operativa</span>
                <span class="admin-breadcrumb__separator">&gt;</span>
                <span class="admin-breadcrumb__current" aria-current="page">Tickets</span>
            </nav>

            <div class="maintenance-header">
                <div class="maintenance-header__content">
                    <h1><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Tickets</h1>
                    <p>Gestiona las solicitudes de soporte técnico registradas en el sistema.</p>
                </div>
            </div>

            <!-- Indicadores: estilo visual desde el componente compartido
                 admin.css (.admin-metrics/.metric-card). ticket-stat-card*
                 se conserva porque assets/js/tickets.js lo usa como
                 selector y para leer data-estado al filtrar la tabla. -->
            <section class="tickets-stats admin-metrics" aria-label="Indicadores de tickets">
                <button type="button" class="metric-card metric-card--gray metric-card--clickable ticket-stat-card is-active" data-estado="">
                    <div class="metric-card__icon ticket-stat-card__icon ticket-stat-card__icon--total">
                        <i class="fa-solid fa-ticket" aria-hidden="true"></i>
                    </div>
                    <div class="metric-card__data ticket-stat-card__content">
                        <strong class="metric-card__value" id="ticketsStatTotal">0</strong>
                        <span class="metric-card__label">Total tickets</span>
                    </div>
                </button>

                <button type="button" class="metric-card metric-card--orange metric-card--clickable ticket-stat-card" data-estado="Pendiente">
                    <div class="metric-card__icon ticket-stat-card__icon ticket-stat-card__icon--pendiente">
                        <i class="fa-solid fa-clock" aria-hidden="true"></i>
                    </div>
                    <div class="metric-card__data ticket-stat-card__content">
                        <strong class="metric-card__value" id="ticketsStatPendientes">0</strong>
                        <span class="metric-card__label">Pendientes</span>
                    </div>
                </button>

                <button type="button" class="metric-card metric-card--green metric-card--clickable ticket-stat-card" data-estado="Aceptado">
                    <div class="metric-card__icon ticket-stat-card__icon ticket-stat-card__icon--aceptado">
                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                    </div>
                    <div class="metric-card__data ticket-stat-card__content">
                        <strong class="metric-card__value" id="ticketsStatAceptados">0</strong>
                        <span class="metric-card__label">Aceptados</span>
                    </div>
                </button>

                <button type="button" class="metric-card metric-card--blue metric-card--clickable ticket-stat-card" data-estado="Observado">
                    <div class="metric-card__icon ticket-stat-card__icon ticket-stat-card__icon--observado">
                        <i class="fa-solid fa-comment-dots" aria-hidden="true"></i>
                    </div>
                    <div class="metric-card__data ticket-stat-card__content">
                        <strong class="metric-card__value" id="ticketsStatObservados">0</strong>
                        <span class="metric-card__label">Observados</span>
                    </div>
                </button>

                <button type="button" class="metric-card metric-card--purple metric-card--clickable ticket-stat-card" data-estado="Derivado">
                    <div class="metric-card__icon ticket-stat-card__icon ticket-stat-card__icon--derivado">
                        <i class="fa-solid fa-share" aria-hidden="true"></i>
                    </div>
                    <div class="metric-card__data ticket-stat-card__content">
                        <strong class="metric-card__value" id="ticketsStatDerivados">0</strong>
                        <span class="metric-card__label">Derivados</span>
                    </div>
                </button>

                <button type="button" class="metric-card metric-card--red metric-card--clickable ticket-stat-card" data-estado="Rechazado">
                    <div class="metric-card__icon ticket-stat-card__icon ticket-stat-card__icon--rechazado">
                        <i class="fa-solid fa-ban" aria-hidden="true"></i>
                    </div>
                    <div class="metric-card__data ticket-stat-card__content">
                        <strong class="metric-card__value" id="ticketsStatRechazados">0</strong>
                        <span class="metric-card__label">Rechazados</span>
                    </div>
                </button>
            </section>

            <!-- Filtros -->
            <section class="maintenance-filter-bar" aria-label="Búsqueda y filtros de tickets">
                <div class="maintenance-search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" id="ticketsSearch" placeholder="Buscar por código, solicitante, categoría o asunto..." autocomplete="off" aria-label="Buscar tickets">
                </div>

                <div class="maintenance-filter">
                    <label for="ticketsFiltroEstado">Estado</label>
                    <select id="ticketsFiltroEstado" name="ticketsFiltroEstado" data-cs-select>
                        <option value="">Todos los estados</option>
                        <option value="Pendiente">Pendiente</option>
                        <option value="Aceptado">Aceptado</option>
                        <option value="Observado">Observado</option>
                        <option value="Derivado">Derivado</option>
                        <option value="Rechazado">Rechazado</option>
                    </select>
                </div>

                <div class="maintenance-filter">
                    <label for="ticketsFiltroCategoria">Categoría</label>
                    <select id="ticketsFiltroCategoria" name="ticketsFiltroCategoria" data-cs-select>
                        <option value="">Todas las categorías</option>
                        <?php foreach ($categoriasTickets as $cat): ?>
                            <option value="<?= e($cat['cat_tic_nombre']); ?>"><?= e($cat['cat_tic_nombre']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="button" class="maintenance-secondary-button" id="btnLimpiarFiltrosTickets">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span>Limpiar</span>
                </button>
            </section>

            <!-- Listado -->
            <section class="maintenance-list-card">
                <header class="maintenance-list-card__header">

                    <div>
                        <h2><i class="fa-solid <?= e($moduleIcon); ?>" aria-hidden="true"></i> Tickets registrados</h2>
                        <p id="totalTickets">Consultando tickets...</p>
                    </div>

                    <div class="maintenance-list-controls">

                        <div
                            class="maintenance-pagination"
                            id="paginacionTicketsSuperior"
                            aria-label="Paginación superior de tickets">
                        </div>

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaTickets">Mostrar</label>
                            <select id="registrosPorPaginaTickets" name="registrosPorPaginaTickets" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>

                    </div>

                </header>

                <div class="maintenance-table-wrapper">
                    <table class="maintenance-data-table maintenance-data-table--tickets">
                        <thead>
                            <tr>
                                <th scope="col">ID</th>
                                <th scope="col">Código</th>
                                <th scope="col">Solicitante</th>
                                <th scope="col">Categoría</th>
                                <th scope="col">Asunto</th>
                                <th scope="col">Estado</th>
                                <th scope="col">Fecha</th>
                                <th scope="col" class="column-actions">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tablaTicketsBody">
                            <tr>
                                <td colspan="8" class="maintenance-table-empty">
                                    <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                    <span>Cargando tickets...</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <footer class="maintenance-list-card__footer">

                    <span id="resumenTickets" class="maintenance-list-summary">Cargando registros...</span>

                    <div class="maintenance-list-controls maintenance-list-controls--bottom">

                        <div class="maintenance-page-size">
                            <label for="registrosPorPaginaTicketsInferior">Mostrar</label>
                            <select id="registrosPorPaginaTicketsInferior" name="registrosPorPaginaTicketsInferior" data-cs-select>
                                <option value="5">5</option>
                                <option value="10">10</option>
                                <option value="15">15</option>
                            </select>
                            <span class="maintenance-page-size__suffix">por página</span>
                        </div>

                        <div
                            class="maintenance-pagination"
                            id="paginacionTicketsInferior"
                            aria-label="Paginación inferior de tickets">
                        </div>

                    </div>

                </footer>
            </section>

        </main>
    </section>
</div>

<!-- Modal Ver Detalle -->
<div class="maintenance-modal" id="modalVerTicket" role="dialog" aria-modal="true" aria-labelledby="tituloModalVerTicket" hidden>
    <div class="maintenance-modal__backdrop" data-close-modal="ver-ticket"></div>
    <div class="maintenance-modal__dialog maintenance-modal__dialog--wide">
        <header class="maintenance-modal__header">
            <div>
                <h2 id="tituloModalVerTicket">Detalle del Ticket</h2>
                <p>Información completa del ticket seleccionado.</p>
            </div>
            <button type="button" class="maintenance-modal__close" id="btnCerrarModalVerTicket" aria-label="Cerrar">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>
        <div class="maintenance-modal__body">

            <div class="maintenance-detail-grid">
                <div class="maintenance-detail-field">
                    <p>ID</p>
                    <p id="verTicketId">-</p>
                </div>
                <div class="maintenance-detail-field">
                    <p>Código</p>
                    <p id="verTicketCodigo">-</p>
                </div>
                <div class="maintenance-detail-field">
                    <p>Solicitante</p>
                    <p id="verTicketSolicitante">-</p>
                </div>
                <div class="maintenance-detail-field">
                    <p>Categoría</p>
                    <p id="verTicketCategoria">-</p>
                </div>
                <div class="maintenance-detail-field">
                    <p>Asunto</p>
                    <p id="verTicketAsunto">-</p>
                </div>
                <div class="maintenance-detail-field">
                    <p>Estado</p>
                    <p id="verTicketEstado">-</p>
                </div>
                <div class="maintenance-detail-field">
                    <p>Fecha</p>
                    <p id="verTicketFecha">-</p>
                </div>
                <div class="maintenance-detail-field">
                    <p>Área destino</p>
                    <p id="verTicketAreaDestino">-</p>
                </div>
                <div class="maintenance-detail-field">
                    <p>Observación</p>
                    <p id="verTicketObservacion">-</p>
                </div>
            </div>

            <div>
                <p class="maintenance-detail-label">Descripción</p>
                <p id="verTicketDescripcion">Sin descripción.</p>
            </div>

            <p class="maintenance-detail-label" id="verTicketArchivoFila" hidden>
                Archivo adjunto:
                <a id="verTicketArchivo" href="#" target="_blank" rel="noopener">
                    <i class="fa-solid fa-paperclip" aria-hidden="true"></i> Ver archivo
                </a>
            </p>

        </div>
        <footer class="maintenance-modal__footer">
            <button type="button" class="maintenance-secondary-button" id="btnCerrarVerTicket">Cerrar</button>
        </footer>
    </div>
</div>

<!-- Modal Gestionar (aceptar / observar / rechazar / derivar) -->
<div class="maintenance-modal" id="modalGestionarTicket" role="dialog" aria-modal="true" aria-labelledby="tituloModalGestionarTicket" hidden>
    <div class="maintenance-modal__backdrop" data-close-modal="gestionar-ticket"></div>
    <div class="maintenance-modal__dialog">
        <header class="maintenance-modal__header">
            <h2 id="tituloModalGestionarTicket">Gestionar ticket</h2>
            <button type="button" class="maintenance-modal__close" id="btnCerrarModalGestionarTicket" aria-label="Cerrar">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>
        <div class="maintenance-modal__body">
            <p class="maintenance-confirmation-message" id="descripcionModalGestionarTicket">Confirma la acción seleccionada.</p>

            <div class="maintenance-form__group" id="campoAreaDestinoTicket" hidden>
                <label for="gestionarTicketAreaDestino">Área destino</label>
                <select id="gestionarTicketAreaDestino" data-cs-select>
                    <option value="">Seleccione un área</option>
                    <option value="Soporte Técnico">Soporte Técnico</option>
                    <option value="Administración">Administración</option>
                    <option value="Sistemas">Sistemas</option>
                    <option value="Mesa de Partes">Mesa de Partes</option>
                    <option value="Secretaría">Secretaría</option>
                </select>
            </div>

            <div class="maintenance-form__group">
                <label for="gestionarTicketObservacion">Observación / comentario</label>
                <textarea id="gestionarTicketObservacion" rows="4" placeholder="Escriba un comentario interno..."></textarea>
            </div>

            <div class="maintenance-form-message" id="mensajeGestionarTicket" role="alert" aria-live="assertive" hidden></div>
        </div>
        <footer class="maintenance-modal__footer">
            <button type="button" class="maintenance-secondary-button" id="btnCancelarGestionarTicket">Cancelar</button>
            <button type="button" class="maintenance-primary-button" id="btnConfirmarGestionarTicket">
                <span id="textoBtnConfirmarGestionarTicket">Confirmar</span>
            </button>
        </footer>
    </div>
</div>

<!-- Modal Eliminar -->
<div class="maintenance-modal" id="modalEliminarTicket" role="dialog" aria-modal="true" aria-labelledby="tituloModalEliminarTicket" hidden>
    <div class="maintenance-modal__backdrop" data-close-modal="eliminar-ticket"></div>
    <div class="maintenance-modal__dialog maintenance-modal__dialog--confirmation">
        <header class="maintenance-modal__header">
            <h2 id="tituloModalEliminarTicket">Eliminar ticket</h2>
            <button type="button" class="maintenance-modal__close" id="btnCerrarModalEliminarTicket" aria-label="Cerrar confirmación">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </header>
        <div class="maintenance-modal__body">
            <div class="maintenance-confirmation-icon maintenance-confirmation-icon--delete">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
            </div>
            <div class="maintenance-confirmation-content">
                <p class="maintenance-confirmation-message" id="descripcionModalEliminarTicket">¿Deseas eliminar este ticket?</p>
                <p class="maintenance-confirmation-help">Esta acción eliminará permanentemente el registro y cualquier archivo adjunto del servidor.</p>
            </div>
            <div class="maintenance-form-message" id="mensajeEliminarTicket" role="alert" aria-live="assertive" hidden></div>
        </div>
        <footer class="maintenance-modal__footer">
            <button type="button" class="maintenance-secondary-button" id="btnCancelarEliminarTicket">Cancelar</button>
            <button type="button" class="maintenance-primary-button maintenance-primary-button--delete" id="btnConfirmarEliminarTicket">
                <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                Eliminar
            </button>
        </footer>
    </div>
</div>

<script>
    window.basePath = <?= json_encode($basePath, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    window.__PERMISOS_TICKETS = {
        view: true,
        accept: <?= json_encode($canAcceptTickets); ?>,
        observe: <?= json_encode($canObserveTickets); ?>,
        reject: <?= json_encode($canRejectTickets); ?>,
        derive: <?= json_encode($canDeriveTickets); ?>,
        delete: <?= json_encode($canDeleteTickets); ?>
    };
</script>
<script src="<?= e($basePath); ?>/assets/js/shared/admin-menu.js?v=<?= assetVersion($projectRoot . '/assets/js/shared/admin-menu.js'); ?>"></script>
<script src="<?= e($basePath); ?>/assets/js/administracion/gestion_operativa/tickets.js?v=<?= assetVersion(dirname(__DIR__, 2) . '/assets/js/administracion/gestion_operativa/tickets.js'); ?>"></script>

</body>

</html>