<?php

namespace PortalIntranet\Controllers\Pagos;

use PortalIntranet\Repositories\Pagos\PagoDashboardRepository;
use PortalIntranet\Services\Pagos\PagoDashboardService;
use PortalIntranet\Support\View;

/**
 * Punto de entrada del área Pagos: métricas + 3 gráficos Chart.js +
 * últimos pagos + mayores deudas + accesos rápidos. Sin AJAX -- todo
 * se calcula en el servidor y se vuelca a window.DASHBOARD_PAGOS para
 * los gráficos. Migrado desde portal-intranet/pagos/dashboard.php.
 */
class DashboardController
{
    public function index()
    {
        require_once PROJECT_ROOT . '/portal-intranet/src/Support/auth.php';
        require_once PROJECT_ROOT . '/core/db.php';

        if (!function_exists('requireLogin')) {
            die("Error crítico: El motor de autenticación no está disponible.");
        }

        requireLogin('/login_admin.php');
        requirePermission('pagos_dashboard', 'view');

        $pageTitle = 'Dashboard';
        // Ítem plano de nivel superior (ver admin_menu.php), no anidado
        // dentro de "Pagos" -- currentSection debe ser el mismo 'key'
        // de ese ítem para que el sidebar lo resalte como activo.
        $currentSection = 'pagos_dashboard';
        $currentSubsection = 'pagos_dashboard';

        if (!function_exists('e')) {
            function e(mixed $value): string {
                return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            }
        }

        // Nota: a diferencia de e() (ya global desde helpers.php, el guard
        // function_exists nunca dispara), estos 3 helpers son nuevos --
        // declararlos aquí adentro quedarían namespaced a
        // PortalIntranet\Controllers\Pagos\... (no serían visibles desde la
        // vista, que corre en namespace global). Se exponen como métodos
        // de $servicio en su lugar, que sí viaja con get_defined_vars().
        $servicio = new PagoDashboardService(new PagoDashboardRepository(\DB::connect()));

        $metricas = $servicio->metricas();
        $tendenciaRecaudacion = $servicio->tendenciaRecaudacion();
        $porConcepto = $servicio->porConcepto();
        $porFormaPago = $servicio->porFormaPago();
        $ultimosPagos = $servicio->ultimosPagos();
        $deudasPendientes = $servicio->deudasPendientes();

        $accionesRapidas = [
            ['titulo' => 'Pagos del colegiado', 'href' => INTRANET_BASE . '/colegiado_pago', 'icono' => 'fa-solid fa-address-card'],
            ['titulo' => 'Pagos de eventos', 'href' => INTRANET_BASE . '/gestionar_pagos_eventos', 'icono' => 'fa-solid fa-calendar-days'],
            ['titulo' => 'Concepto de cobro', 'href' => INTRANET_BASE . '/conceptos_cobro', 'icono' => 'fa-solid fa-file-invoice-dollar'],
            ['titulo' => 'Formas de pago', 'href' => INTRANET_BASE . '/formas_pago', 'icono' => 'fa-solid fa-credit-card'],
        ];

        $vista = VIEWS_PATH . '/pagos/dashboard.php';

        if (!file_exists($vista)) {
            die("Error crítico: No se encuentra la vista en $vista");
        }

        View::render($vista, get_defined_vars());
    }
}
