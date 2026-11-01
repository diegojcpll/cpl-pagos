<?php

namespace PortalIntranet\Controllers\Pagos\Colegiado;

use PortalIntranet\Support\View;

/**
 * Pagos > Colegiado > Registrar deuda: alta de una deuda para un colegiado
 * o para una persona externa (que se puede crear en la misma pantalla).
 * Migrado desde portal-admin/pagos/registrar_deuda.php. Solo es la pantalla:
 * los datos van por /api/pagos/colegiado/colegiados (acciones
 * listar_deudores, catalogos, crear_externo, crear_deuda).
 */
class RegistrarDeudaController
{
    public function index(): void
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';

        if (!function_exists('requireLogin')) {
            die('Error crítico: El motor de autenticación no está disponible.');
        }

        requireLogin('/login_admin.php');
        requirePermission('colegiado_pago', 'create');

        // El botón Eliminar de «Ver deudas» solo aparece con el permiso de eliminar deudas
        $puedeEliminarDeuda = hasPermission('colegiado_pago', 'delete');

        $pageTitle = 'Registrar deuda';
        $currentSection = 'Pagos';
        $currentSubsection = 'registrar_deuda';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        $vista = VIEWS_PATH . '/pagos/colegiado/registrar_deuda.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}
