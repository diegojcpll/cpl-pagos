<?php
namespace PortalIntranet\Controllers\PortalWeb\Contenido;

use PortalIntranet\Middlewares\Auth;
use PortalIntranet\Services\PortalWeb\Contenido\AgendaService;
use PortalIntranet\Support\View;
use PortalIntranet\Validators\ValidationException;

use PortalIntranet\Repositories\PortalWeb\Contenido\AgendaRepository;
use DateTime;
use DateTimeZone;
use Throwable;

class AgendaController
{
    private AgendaRepository $repository;

    public function __construct()
    {
        $this->repository = new AgendaRepository();
    }

    public function index()
    {
        // 1. Cargar dependencias legacy necesarias para la vista (Permisos y Componentes UI)
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/includes/public/components/render-components.php';

        // 2. Control de Acceso Estricto
        if (!function_exists('requireLogin')) die("Error: auth.php no cargado correctamente.");
        requireLogin('/login_admin.php');
        // Sin agenda:view no se carga ni se envía ningún dato de la agenda.
        requirePermission('agenda', 'view');

        $canViewAgenda = hasPermission('agenda', 'view');
        $canCreateAgenda = $canViewAgenda ? hasPermission('agenda', 'create') : false;
        $canEditAgenda = $canViewAgenda ? hasPermission('agenda', 'edit') : false;
        $canDeleteAgenda = $canViewAgenda ? hasPermission('agenda', 'delete') : false;

        // 3. Obtener datos crudos
        $rawTipos = $this->repository->obtenerTipos();
        $rawMultimedia = $this->repository->obtenerMultimedia();
        $rawAmbientes = $this->repository->obtenerAmbientes();
        $rawAdjuntos = $this->repository->obtenerAdjuntos();
        $rawEventos = $this->repository->obtenerEventos();

        // 4. Formatear Datos (Reglas de Negocio)
        $tiposAgenda = array_map(fn($t) => [
            'id' => (int)$t['tce_id'], 'codigo' => $t['tce_tipo'], 'nombre' => $t['tce_nombre'],
            'estado' => (int)$t['tce_estado'], 'tipo_vista' => $this->tipoVista($t['tce_tipo'], $t['tce_nombre'])
        ], $rawTipos);

        $multimediaAgenda = array_map(function($m) {
            $nombre = $m['med_nombre'] ?? basename($m['med_ruta'] ?? '');
            $size = (int)($m['med_tamanio'] ?? 0);
            $tipo = strtolower(trim($m['med_tipo'] ?? ''));
            if (!in_array($tipo, ['img', 'vid', 'doc', 'pdf'])) $tipo = $this->tipoMediaAgenda($nombre, $m['med_mime'] ?? '');
            return [
                'id' => (int)$m['med_id'], 'nombre' => $nombre, 'ruta' => $m['med_ruta'] ?? '',
                'tipo' => $tipo, 'size' => $size, 'size_label' => $this->formatBytes($size)
            ];
        }, $rawMultimedia);

        $ambientesAgenda = array_map(function($a) {
            $nombre = trim($a['nombre'] ?? '');
            $capacidad = (int)($a['capacidad'] ?? 0);
            $caracteristicas = [];
            if ($capacidad > 0) $caracteristicas[] = "Aforo $capacidad personas";
            if (stripos($nombre, 'auditorio') !== false) array_push($caracteristicas, 'Escenario', 'Iluminación profesional', 'Sistema de sonido avanzado');
            elseif (stripos($nombre, 'jardín') !== false || stripos($nombre, 'jardin') !== false) $caracteristicas[] = 'Espacio exterior';
            elseif (stripos($nombre, 'sala') !== false) $caracteristicas[] = 'Espacio de reuniones';

            return [
                'id' => (int)$a['id'], 'nombre' => $nombre, 'capacidad' => $capacidad,
                'precio_base' => (float)($a['precio_base'] ?? 0), 'ruta_imagen' => trim($a['ruta_imagen'] ?? ''),
                'estado' => (int)$a['estado'], 'estado_texto' => ((int)$a['estado'] === 1) ? 'disponible' : 'inactivo',
                'descripcion' => 'Ambiente disponible para cursos y eventos.', 'caracteristicas' => $caracteristicas,
                'mapa_url' => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($nombre . ' colegio de periodistas lambayeque')
            ];
        }, $rawAmbientes);

        $adjuntosPorEvento = [];
        foreach ($rawAdjuntos as $adj) {
            $adjuntosPorEvento[(int)$adj['ce_id']][] = [
                'id' => (int)$adj['cea_id'], 'cea_id' => (int)$adj['cea_id'], 'ce_id' => (int)$adj['ce_id'],
                'nombre' => $adj['cea_nombre_original'], 'ruta' => $adj['cea_ruta'], 'tipo' => $adj['cea_tipo'],
                'mime' => $adj['cea_mime'], 'size' => (int)$adj['cea_size'], 'size_label' => $this->formatBytes((int)$adj['cea_size'])
            ];
        }

        $totalCursos = $totalEventos = $totalInactivos = 0;
        $eventos = [];
        foreach ($rawEventos as $row) {
            $tipoVista = $this->tipoVista($row['tce_tipo'], $row['tce_nombre']);
            if (mb_strtolower($tipoVista, 'UTF-8') === 'curso') $totalCursos++;
            if (mb_strtolower($tipoVista, 'UTF-8') === 'evento') $totalEventos++;
            if ((int)$row['ce_estado'] === 0) $totalInactivos++;

            $eventos[] = [
                'id' => (int)$row['ce_id'], 'ce_id' => (int)$row['ce_id'], 'tce_id' => (int)$row['tce_id'],
                'ambiente_id' => (int)($row['ambiente_id'] ?? 0), 'tipo' => $tipoVista, 'tipo_nombre' => $row['tce_nombre'],
                'tipo_codigo' => $row['tce_tipo'], 'titulo' => $row['ce_nombre'], 'descripcion' => $row['ce_descripcion'],
                'fecha' => !empty($row['ce_fecha_inicio']) ? date('Y-m-d', strtotime($row['ce_fecha_inicio'])) : '',
                'fecha_inicio' => !empty($row['ce_fecha_inicio']) ? date('Y-m-d', strtotime($row['ce_fecha_inicio'])) : '',
                'fecha_fin' => !empty($row['ce_fecha_fin']) ? date('Y-m-d', strtotime($row['ce_fecha_fin'])) : '',
                'hora_inicio' => !empty($row['ce_fecha_inicio']) ? date('H:i', strtotime($row['ce_fecha_inicio'])) : '',
                'hora_fin' => !empty($row['ce_fecha_fin']) ? date('H:i', strtotime($row['ce_fecha_fin'])) : '',
                'costo_colegiado' => (float)$row['ce_costo_colegiado'], 'costo_externo' => (float)$row['ce_costo_externo'],
                'horas' => (int)$row['ce_horas'], 'creditos' => (int)$row['ce_creditos'], 'archivo' => $row['ce_archivo'] ?? '',
                'enlace' => $row['ce_enlace'] ?? '', 'ce_archivo' => $row['ce_archivo'] ?? '', 'ce_enlace' => $row['ce_enlace'] ?? '',
                'adjuntos' => $adjuntosPorEvento[(int)$row['ce_id']] ?? [],
                'estado' => ((int)$row['ce_estado'] === 1) ? 'Activo' : 'Inactivo', 'estado_id' => (int)$row['ce_estado']
            ];
        }

        // 5. Variables de Interfaz
        $pageTitle = 'Agenda';
        $currentSection = 'contenido';
        $currentSubsection = 'agenda';
        $hoy = (new DateTime('now', new DateTimeZone('America/Lima')))->format('Y-m-d');
        $totalActividades = count($eventos);
        $errorAgenda = empty($rawTipos) ? 'No se pudo cargar la base de datos completa.' : '';

        // Definir la función "e" para la vista si no existe
        if (!function_exists('e')) {
            function e($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
        }

        // 6. Cargar la Vista
        $vista = VIEWS_PATH . '/portalWeb/contenido/agenda.php';
        if (!file_exists($vista)) die("Error: Vista no encontrada en $vista");
        View::render($vista, get_defined_vars());
    }

    // --- Escritura (POST) --- mismo contrato JSON {success, message} que usa agenda.js ---

    /** POST /agenda/guardar */
    public function guardar(): void
    {
        Auth::json('agenda', 'create');

        $this->responder(function () {
            $id = $this->servicio()->crear($_POST, $_FILES);

            return ['Curso/evento guardado correctamente.', ['ce_id' => $id]];
        });
    }

    /** POST /agenda/actualizar */
    public function actualizar(): void
    {
        Auth::json('agenda', 'edit');

        $this->responder(function () {
            $this->servicio()->actualizar($_POST, $_FILES);

            return ['Actividad actualizada correctamente.', []];
        });
    }

    /** POST /agenda/eliminar */
    public function eliminar(): void
    {
        Auth::json('agenda', 'delete');

        $this->responder(function () {
            $this->servicio()->eliminar((int) ($_POST['ce_id'] ?? $_POST['id'] ?? 0));

            return ['Actividad eliminada correctamente.', []];
        });
    }

    private function servicio(): AgendaService
    {
        // Los archivos subidos van a uploads/agenda/ de la raíz compartida del proyecto.
        return new AgendaService($this->repository, PROJECT_ROOT . '/uploads/agenda');
    }

    private function responder(callable $accion): void
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            [$mensaje, $extra] = $accion();
            $this->json(true, $mensaje, $extra);
        } catch (ValidationException $e) {
            $this->json(false, $e->getMessage());
        } catch (Throwable $e) {
            error_log('AgendaController: ' . $e->getMessage());
            $this->json(false, 'Error inesperado: ' . $e->getMessage());
        }
    }

    private function json(bool $success, string $message, array $extra = []): never
    {
        echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra), JSON_UNESCAPED_UNICODE);
        exit;
    }

    // --- Métodos Privados Auxiliares ---
    private function tipoVista(string $codigo, string $nombre): string {
        $codigo = strtoupper(trim($codigo));
        $nombreNormalizado = mb_strtolower(trim($nombre), 'UTF-8');
        if ($codigo === 'C' || $nombreNormalizado === 'curso') return 'Curso';
        if ($codigo === 'E' || $nombreNormalizado === 'evento') return 'Evento';
        return $nombre;
    }

    private function tipoMediaAgenda(string $nombreArchivo, string $mime = ''): string {
        $extension = strtolower(pathinfo($nombreArchivo, PATHINFO_EXTENSION));
        $mime = strtolower(trim($mime));
        if (str_starts_with($mime, 'image/') || in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) return 'img';
        if (str_starts_with($mime, 'video/') || in_array($extension, ['mp4', 'webm', 'mov'])) return 'vid';
        if ($extension === 'pdf' || $mime === 'application/pdf') return 'pdf';
        return 'doc';
    }

    private function formatBytes(int $size): string {
        if ($size <= 0) return '—';
        return ($size >= 1048576) ? number_format($size / 1048576, 1) . ' MB' : max(1, round($size / 1024)) . ' KB';
    }
}