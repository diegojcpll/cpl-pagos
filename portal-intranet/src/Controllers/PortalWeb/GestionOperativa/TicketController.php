<?php
namespace PortalIntranet\Controllers\PortalWeb\GestionOperativa;

use PortalIntranet\Support\View;

use PortalIntranet\Repositories\PortalWeb\GestionOperativa\TicketRepository;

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
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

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

    /**
     * GET/POST /api/portalweb/gestionoperativa/tickets --
     * listar/gestionar(aceptar,observar,rechazar,derivar)/eliminar.
     * Migrado desde api/tickets.php.
     */
    public function api(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        header('Content-Type: application/json; charset=utf-8');

        if (!isLoggedIn()) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'msg' => 'Sesión no iniciada o expirada.']);
            return;
        }

        $action = $_REQUEST['action'] ?? '';

        $accionesPorPermiso = [
            'view' => ['listar'],
            'delete' => ['eliminar'],
        ];

        foreach ($accionesPorPermiso as $permiso => $acciones) {
            if (in_array($action, $acciones, true) && !hasPermission('gestion_tickets', $permiso)) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.']);
                return;
            }
        }

        try {
            switch ($action) {
                case 'listar':
                    $this->apiListar();
                    break;

                case 'gestionar':
                    $this->apiGestionar();
                    break;

                case 'eliminar':
                    $this->apiEliminar();
                    break;

                default:
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida']);
            }
        } catch (\Throwable $error) {
            http_response_code(500);
            error_log('Tickets api(): ' . $error->getMessage());
            echo json_encode([
                'ok' => false,
                'msg' => 'Ocurrió un error al procesar la solicitud.',
                // TEMPORAL -- solo para diagnosticar el 500 en el servidor real sin
                // acceso a su error_log. QUITAR este campo en cuanto se identifique
                // la causa (no debe quedar en producción a largo plazo).
                'debug' => $error->getMessage() . ' en ' . basename($error->getFile()) . ':' . $error->getLine(),
            ]);
        }
    }

    private function apiListar(): void
    {
        $filas = $this->repository->listar();

        $total = count($filas);
        $stats = ['Pendiente' => 0, 'Aceptado' => 0, 'Observado' => 0, 'Derivado' => 0, 'Rechazado' => 0];

        $data = array_map(function (array $item) use (&$stats): array {
            $estado = (string) ($item['tic_estado'] ?? 'Pendiente');
            if (isset($stats[$estado])) {
                $stats[$estado]++;
            }

            return [
                'id' => (int) $item['tic_id'],
                'codigo' => $item['tic_codigo'] ?? '',
                'solicitante' => $this->nombreSolicitanteTicket($item),
                'categoria' => $item['tic_categoria'] ?: 'Sin categoría',
                'asunto' => $item['tic_asunto'] ?? '',
                'descripcion' => $item['tic_descripcion'] ?? '',
                'archivo' => $item['tic_archivo'] ?? '',
                'estado' => $estado,
                'observacion' => $item['observacion'] ?? '',
                'area_destino' => $item['area_destino'] ?? '',
                'fecha' => $item['tic_fecha'] ?? '',
            ];
        }, $filas);

        echo json_encode([
            'ok' => true,
            'data' => $data,
            'stats' => [
                'total' => $total,
                'pendientes' => $stats['Pendiente'],
                'aceptados' => $stats['Aceptado'],
                'observados' => $stats['Observado'],
                'derivados' => $stats['Derivado'],
                'rechazados' => $stats['Rechazado'],
            ],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function apiGestionar(): void
    {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

        $accion = (string) ($input['accion'] ?? '');
        $id = (int) ($input['tic_id'] ?? 0);
        $observacion = trim((string) ($input['observacion'] ?? ''));
        $areaDestino = trim((string) ($input['area_destino'] ?? ''));

        $permisoPorAccion = [
            'aceptar' => 'accept',
            'observar' => 'observe',
            'rechazar' => 'reject',
            'derivar' => 'derive',
        ];

        if (!isset($permisoPorAccion[$accion])) {
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.']);
            return;
        }

        if (!hasPermission('gestion_tickets', $permisoPorAccion[$accion])) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.']);
            return;
        }

        if (!$id) {
            echo json_encode(['ok' => false, 'msg' => 'ID requerido.']);
            return;
        }

        if ($this->repository->buscarPorId($id) === null) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => 'El ticket no fue encontrado.']);
            return;
        }

        $estadosPorAccion = [
            'aceptar' => ['estado' => 'Aceptado', 'obsPorDefecto' => 'Ticket aceptado.'],
            'observar' => ['estado' => 'Observado', 'obsPorDefecto' => 'Ticket observado.'],
            'rechazar' => ['estado' => 'Rechazado', 'obsPorDefecto' => 'Ticket rechazado.'],
            'derivar' => ['estado' => 'Derivado', 'obsPorDefecto' => null],
        ];

        $nuevoEstado = $estadosPorAccion[$accion]['estado'];

        if ($accion === 'derivar') {
            if ($areaDestino === '') {
                echo json_encode(['ok' => false, 'msg' => 'Selecciona un área destino.']);
                return;
            }
            $obs = $observacion !== '' ? $observacion : 'Ticket derivado al área de ' . $areaDestino . '.';
        } else {
            $obs = $observacion !== '' ? $observacion : $estadosPorAccion[$accion]['obsPorDefecto'];
        }

        $this->repository->actualizarEstado($id, $nuevoEstado, $obs, $areaDestino);

        echo json_encode(['ok' => true, 'estado' => $nuevoEstado, 'msg' => 'Ticket actualizado correctamente.']);
    }

    private function apiEliminar(): void
    {
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $id = (int) ($input['tic_id'] ?? 0);

        if (!$id) {
            echo json_encode(['ok' => false, 'msg' => 'ID requerido.']);
            return;
        }

        $fila = $this->repository->buscarPorId($id);

        if ($fila === null) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'msg' => 'El ticket no fue encontrado.']);
            return;
        }

        if ($this->repository->eliminar($id) !== 1) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'msg' => 'El ticket ya no existe; puede que haya sido eliminado por otra persona.']);
            return;
        }

        // No hay ningún flujo activo que suba archivos a ticket_soporte hoy
        // (tic_archivo nunca se llena desde portal-colegiado/soporte), pero
        // se deja el borrado defensivo por si el campo llega a usarse más
        // adelante -- mismo patrón de contención por realpath() que ya
        // usaba api/tickets.php.
        $archivo = trim((string) ($fila['tic_archivo'] ?? ''));
        if ($archivo !== '' && !preg_match('/^https?:\/\//i', $archivo)) {
            $carpetaPermitida = realpath(PROJECT_ROOT . '/assets/uploads');
            $rutaCompleta = realpath(PROJECT_ROOT . '/' . ltrim($archivo, '/'));

            if (
                $carpetaPermitida !== false
                && $rutaCompleta !== false
                && strncmp($rutaCompleta, $carpetaPermitida, strlen($carpetaPermitida)) === 0
                && is_file($rutaCompleta)
            ) {
                @unlink($rutaCompleta);
            }
        }

        echo json_encode(['ok' => true, 'msg' => 'Ticket eliminado correctamente.']);
    }

    private function nombreSolicitanteTicket(array $row): string
    {
        if (!empty($row['per_razon_social'])) {
            return trim((string) $row['per_razon_social']);
        }

        $nombre = trim(
            (string) ($row['per_nombres'] ?? '') . ' ' .
            (string) ($row['per_ape_paterno'] ?? '') . ' ' .
            (string) ($row['per_ape_materno'] ?? '')
        );

        return $nombre !== '' ? $nombre : 'Usuario #' . (int) ($row['usu_id'] ?? 0);
    }
}