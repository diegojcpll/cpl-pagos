<?php
/**
 * PROPOSITO: Puente entre HTTP y el Informe económico (Pagos > Colegiado). De solo lectura: aplica el filtro de seguridad,
 * delega en el Service y responde la Vista (index) o JSON.
 */
declare(strict_types=1);

namespace PortalIntranet\Controllers\Pagos\Colegiado;

use PortalIntranet\Middlewares\Auth;
use PortalIntranet\Repositories\Pagos\Colegiado\InformeEconomicoRepository;
use PortalIntranet\Services\Pagos\Colegiado\InformeEconomicoService;
use PortalIntranet\Support\ExcelExport;
use PortalIntranet\Support\RespondeJson;
use PortalIntranet\Support\Json;
use PortalIntranet\Support\View;

final class InformeEconomicoController
{
    use RespondeJson;

    private const MODULO = 'informe_economico';

    private InformeEconomicoService $service;

    public function __construct()
    {
        $this->service = new InformeEconomicoService(new InformeEconomicoRepository());
    }

    /** GET /informe_economico -- pantalla. */
    public function index(): void
    {
        Auth::pagina(self::MODULO, 'view');

        $pageTitle = 'Informe económico';
        $currentSection = 'Pagos';
        $currentSubsection = self::MODULO;
        $informeRutas = ['base' => INTRANET_BASE . '/' . self::MODULO];

        View::render(VIEWS_PATH . '/pagos/colegiado/informe_economico.php', get_defined_vars());
    }

    /** GET /informe_economico/exportar?anio=2026&periodo=anio|s1|s2 -- el mismo informe en un libro de Excel (una hoja por bloque). */
    public function exportar(): void
    {
        Auth::json(self::MODULO, 'view');

        try {
            $i = $this->service->informe((int) ($_GET['anio'] ?? date('Y')), (string) ($_GET['periodo'] ?? 'anio'));
        } catch (\PortalIntranet\Validators\ValidationException $e) {
            Json::error($e->getMessage(), 422);
        }

        $subtitulo = "{$i['etiqueta']} ({$i['desde']} al {$i['hasta']}) · generado el " . date('d/m/Y H:i');

        ExcelExport::descargar("informe_economico_{$i['anio']}_{$i['periodo']}", [
            [
                'nombre' => 'Ingresos', 'titulo' => 'Ingresos y cuentas por cobrar', 'subtitulo' => $subtitulo,
                'encabezados' => ['Concepto', 'Generado (S/)', 'Recaudado (S/)', 'Por cobrar (S/)'],
                'filas' => array_merge(
                    array_map(static fn (array $c): array => [$c['nombre'], $c['generado'], $c['recaudado'], $c['porCobrar']], $i['conceptos']),
                    [['Total', $i['totales']['generado'], $i['totales']['recaudado'], $i['totales']['porCobrar']]]
                ),
                'dinero' => [1, 2, 3],
            ],
            [
                'nombre' => 'Reparto', 'titulo' => 'Reparto entre el Consejo Nacional y el Departamental', 'subtitulo' => $subtitulo,
                'encabezados' => ['Concepto', 'Recaudado (S/)', '% Nacional', 'Corresponde al Consejo Nacional (S/)', 'Queda en el Departamental (S/)', 'Base legal'],
                'filas' => array_merge(
                    array_map(static fn (array $r): array => [$r['concepto'], $r['recaudado'], $r['pctNacional'], $r['nacional'], $r['departamental'], $r['base']], $i['reparto']),
                    [['Total', $i['repartoTotales']['recaudado'], '', $i['repartoTotales']['nacional'], $i['repartoTotales']['departamental'], '']]
                ),
                'dinero' => [1, 3, 4],
            ],
            [
                'nombre' => 'Informe Art. 104', 'titulo' => 'Informe al Consejo Nacional (Estatuto Art. 104)', 'subtitulo' => $subtitulo,
                'encabezados' => ['Concepto', 'Pagos / cuotas', 'Monto recaudado (S/)'],
                'filas' => [
                    ['Derechos de incorporación', $i['art104']['incorporaciones']['cantidad'], $i['art104']['incorporaciones']['monto']],
                    ['Cotizaciones mensuales', $i['art104']['cotizaciones']['cantidad'], $i['art104']['cotizaciones']['monto']],
                ],
                'dinero' => [2],
            ],
            [
                'nombre' => 'Colegiados', 'titulo' => 'Colegiados por estado de habilitación', 'subtitulo' => $subtitulo,
                'encabezados' => ['Estado', 'Total'],
                'filas' => array_map(static fn (array $c): array => [$c['estado'], $c['total']], $i['colegiados']),
            ],
        ]);
    }

    /** GET /informe_economico/datos?anio=2026&periodo=anio|s1|s2 */
    public function datos(): void
    {
        Auth::json(self::MODULO, 'view');

        $this->ejecutar(fn (): array => [
            'msg' => '',
            'data' => $this->service->informe((int) ($_GET['anio'] ?? date('Y')), (string) ($_GET['periodo'] ?? 'anio')),
        ]);
    }
}
