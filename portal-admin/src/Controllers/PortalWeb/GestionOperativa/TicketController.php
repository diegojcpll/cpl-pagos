<?php
namespace PortalAdmin\Controllers\PortalWeb\GestionOperativa;

use PortalAdmin\Support\View;

use PortalAdmin\Repositories\PortalWeb\GestionOperativa\TicketRepository;

class TicketController
{
    private TicketRepository $repository;

    public function __construct()
    {
        $this->repository = new TicketRepository();
    }

    public function index()
    {
        // 1. Dependencias Core
        require_once PROJECT_ROOT . '/api/auth.php';

        // 2. Seguridad General
        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('gestion_tickets', 'view');

        // 3. Permisos de Operación
        $canAcceptTickets = hasPermission('gestion_tickets', 'accept');
        $canObserveTickets = hasPermission('gestion_tickets', 'observe');
        $canRejectTickets = hasPermission('gestion_tickets', 'reject');
        $canDeriveTickets = hasPermission('gestion_tickets', 'derive');
        $canDeleteTickets = hasPermission('gestion_tickets', 'delete');

        // 4. Extracción de Datos
        $categoriasTickets = $this->repository->obtenerCategorias();

        // 5. Variables de Vista
        $currentSection = 'gestion_operativa';
        $currentSubsection = 'gestion_tickets';
        $pageTitle = 'Tickets';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 6. Renderizado
        $vista = VIEWS_PATH . '/portalWeb/gestionOperativa/tickets.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}