<?php
namespace PortalAdmin\Controllers\Colegiatura\Colegiatura\Constancias;

use PortalAdmin\Support\View;

class GenerarConstanciasController
{
    public function index()
    {
        // 1. Cargar dependencias core y seguridad
        require_once PROJECT_ROOT . '/api/auth.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('generar_constancias', 'view');

        // 2. Permisos Granulares
        $canCreateConstancia = hasPermission('generar_constancias', 'create');

        // 3. Variables de Vista
        $pageTitle = 'Generar constancias';
        $currentSection = 'colegiatura';
        $currentSubsection = 'generar_constancias';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // 4. Renderizado
        $vista = VIEWS_PATH . '/colegiatura/colegiatura/constancias/generar_constancias.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }

    /**
     * GET /api/colegiatura/colegiatura/constancias/generar_constancias/descargar
     * -- descarga el PDF de una constancia ya generada (lado administrador).
     * Migrado desde api/gestion_colegiado/descargar_constancia.php.
     *
     * El portal del colegiado tiene su propio endpoint
     * (portal-colegiado/habilidad/constancia_pdf.php, con estampado de
     * coordenadas sobre una plantilla -- pieza delicada que NO se toca
     * aquí); este es el del lado administrador, donde el trámite puede
     * no tener cuenta de usuario asociada.
     *
     * Uso: ?tra_id=123&col_id=45
     */
    public function descargar(): void
    {
        require_once PROJECT_ROOT . '/api/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';
        require_once PROJECT_ROOT . '/core/constancia_pdf_render.php';

        requireApiPermission([
            ['mod' => 'generar_constancias', 'perm' => 'create'],
            ['mod' => 'generar_constancias', 'perm' => 'view'],
        ]);

        $traId = (int) ($_GET['tra_id'] ?? 0);
        $colId = (int) ($_GET['col_id'] ?? 0);

        if ($traId <= 0 || $colId <= 0) {
            constancia_pdf_abortar(400, 'Faltan datos para descargar la constancia.');
        }

        try {
            $pdo = \DB::connect();

            $stmt = $pdo->prepare(
                'SELECT t.tra_estado, t.tra_usuario_id, t.tra_fecha_creacion, t.tra_fecha_actualizacion,
                        tt.tit_nombre,
                        p.per_nombres, p.per_ape_paterno, p.per_ape_materno, p.per_razon_social,
                        c.col_nro_registro_cpp, c.col_fecha_vencimiento_habilidad,
                        u.usu_id
                 FROM tramite t
                 INNER JOIN tipo_tramite tt ON tt.tit_id = t.tra_tipo_tramite_id
                 INNER JOIN COLEGIADO c ON c.col_id = ?
                 INNER JOIN PERSONA p ON p.per_id = c.per_id
                 LEFT JOIN usuario u ON u.per_id = c.per_id
                 WHERE t.tra_id = ?
                 LIMIT 1'
            );
            $stmt->execute([$colId, $traId]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        } catch (\Throwable $error) {
            error_log('descargar_constancia: ' . $error->getMessage());
            constancia_pdf_abortar(500, 'No se pudo generar la constancia.');
        }

        if (!$row) {
            constancia_pdf_abortar(404, 'Constancia no encontrada.');
        }

        if (strcasecmp((string) $row['tra_estado'], 'Aprobados') !== 0) {
            constancia_pdf_abortar(403, 'La constancia solo está disponible para trámites aprobados.');
        }

        // El trámite debe ser de ESTE colegiado: o pertenece a su cuenta, o
        // (si se generó sin cuenta) no tiene ninguna. Evita mezclar datos
        // de otra persona.
        if ($row['tra_usuario_id'] !== null && (int) $row['tra_usuario_id'] !== (int) ($row['usu_id'] ?? 0)) {
            constancia_pdf_abortar(403, 'Este trámite no corresponde al colegiado indicado.');
        }

        $emision = (string) ($row['tra_fecha_actualizacion'] ?: ($row['tra_fecha_creacion'] ?: date('Y-m-d H:i:s')));

        constancia_pdf_emitir([
            'tit_nombre' => (string) $row['tit_nombre'],
            'per_nombres' => $row['per_nombres'],
            'per_ape_paterno' => $row['per_ape_paterno'],
            'per_ape_materno' => $row['per_ape_materno'],
            'per_razon_social' => $row['per_razon_social'],
            'col_nro_registro_cpp' => $row['col_nro_registro_cpp'],
            'col_fecha_vencimiento_habilidad' => $row['col_fecha_vencimiento_habilidad'],
            'emision' => $emision,
            'correlativo' => constancia_pdf_correlativo($pdo, (string) $row['tit_nombre'], $emision, $traId),
        ]);
    }
}