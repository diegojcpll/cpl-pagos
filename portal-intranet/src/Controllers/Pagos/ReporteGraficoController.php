<?php
/**
 * PROPOSITO: Puente entre HTTP y los «Reportes gráficos» de Pagos (8 reportes de solo lectura: gráfico + tabla).
 * La pantalla (?r=1..8), la API JSON que la alimenta y la exportación a Excel de lo que se ve en la tabla.
 */
declare(strict_types=1);

namespace PortalIntranet\Controllers\Pagos;

use PortalIntranet\Middlewares\Auth;
use PortalIntranet\Repositories\Pagos\BitacoraRepository;
use PortalIntranet\Repositories\Pagos\CatalogoRepository;
use PortalIntranet\Repositories\Pagos\Colegiado\ColegiadoPagoRepository;
use PortalIntranet\Repositories\Pagos\DeudaRepository;
use PortalIntranet\Repositories\Pagos\ReporteGraficoRepository;
use PortalIntranet\Services\Pagos\MoraService;
use PortalIntranet\Services\Pagos\ReporteGraficoService;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Support\ExcelExport;
use PortalIntranet\Support\Json;
use PortalIntranet\Support\View;

final class ReporteGraficoController
{
    private const MODULO = 'reportes_graficos_pagos';

    /** GET /reportes_graficos?r=1..8 -- pantalla. */
    public function index(): void
    {
        Auth::pagina(self::MODULO, 'view');

        $n = (int) ($_GET['r'] ?? 1);
        $n = ($n >= 1 && $n <= 8) ? $n : 1;

        $pageTitle = 'Reportes gráficos';
        $currentSection = 'Pagos';
        $currentSubsection = 'reportes_graficos_' . $n;

        View::render(VIEWS_PATH . '/pagos/reportes_graficos.php', get_defined_vars());
    }

    /** GET /api/pagos/reportes_graficos?action=catalogos|datos&reporte=N&anio=AAAA[&corte=AAAA-MM-DD] */
    public function api(): void
    {
        Auth::json(self::MODULO, 'view');

        header('Content-Type: application/json; charset=utf-8');
        date_default_timezone_set('America/Lima');

        $accion = trim((string) ($_GET['action'] ?? ''));

        try {
            $servicio = $this->servicio();

            switch ($accion) {
                case 'catalogos':
                    echo json_encode(['ok' => true, 'data' => $servicio->catalogos()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                case 'datos':
                    $datos = $servicio->datos(
                        (int) ($_GET['reporte'] ?? 0),
                        (int) ($_GET['anio'] ?? date('Y')),
                        trim((string) ($_GET['corte'] ?? date('Y-m-d')))
                    );
                    echo json_encode(['ok' => true, 'data' => $datos, 'total' => count($datos)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;

                default:
                    http_response_code(400);
                    echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE);
            }
        } catch (ValidationException $error) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'msg' => count($error->errores) === 1 ? (string) array_values($error->errores)[0] : $error->getMessage(), 'errors' => $error->errores], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $error) {
            error_log('Reportes gráficos de Pagos [' . get_class($error) . ']: ' . $error->getMessage());
            http_response_code(500);
            echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * POST /reportes_graficos/exportar {reporte, titulo, filtros, filas} -- Excel (.xlsx) con la tabla tal como se ve en pantalla
     * (la primera fila son los encabezados). Las columnas cuyos valores son todos montos en soles se guardan como números.
     */
    public function exportar(): void
    {
        Auth::json(self::MODULO, 'view');

        $in = Json::cuerpo();
        $filas = is_array($in['filas'] ?? null) ? $in['filas'] : [];

        if (count($filas) < 1 || count($filas) > 20000) {
            Json::error('No hay datos para exportar.', 422);
        }

        $encabezados = array_map(static fn ($c): string => (string) $c, (array) array_shift($filas));
        $columnas = count($encabezados);
        $cuerpo = [];

        foreach ($filas as $f) {
            $f = array_values((array) $f);
            $fila = [];
            for ($i = 0; $i < $columnas; $i++) {
                $fila[] = (string) ($f[$i] ?? '');
            }
            $cuerpo[] = $fila;
        }

        // Columnas de montos («S/ 1,234.50»): se convierten a número para poder sumarlas en Excel.
        $dinero = [];
        for ($i = 0; $i < $columnas; $i++) {
            $valores = array_filter(array_column($cuerpo, $i), static fn (string $v): bool => $v !== '' && $v !== '-' && $v !== '—');
            if ($valores === [] || count(array_filter($valores, static fn (string $v): bool => preg_match('/^-?\s*S\/\s*-?[\d,]+(\.\d+)?$/', $v) === 1)) !== count($valores)) {
                continue;
            }
            $dinero[] = $i;
            foreach ($cuerpo as $k => $fila) {
                $cuerpo[$k][$i] = preg_match('/S\/\s*(-?[\d,]+(\.\d+)?)/', $fila[$i], $m) === 1 ? (float) str_replace(',', '', $m[1]) : '';
            }
        }

        $titulo = mb_substr(trim((string) ($in['titulo'] ?? 'Reporte')), 0, 120) ?: 'Reporte';
        $filtros = mb_substr(trim((string) ($in['filtros'] ?? '')), 0, 300);
        $reporte = max(1, min(8, (int) ($in['reporte'] ?? 1)));

        ExcelExport::descargar('reporte_' . $reporte . '_pagos_cpl', [[
            'nombre' => mb_substr($titulo, 0, 31),
            'titulo' => $titulo,
            'subtitulo' => ($filtros !== '' ? $filtros . ' · ' : '') . 'generado el ' . date('d/m/Y H:i'),
            'encabezados' => $encabezados,
            'filas' => $cuerpo,
            'dinero' => $dinero,
        ]]);
    }

    private function servicio(): ReporteGraficoService
    {
        $pdo = \DB::connect();

        return new ReporteGraficoService(
            new ReporteGraficoRepository($pdo),
            new MoraService(
                new ColegiadoPagoRepository($pdo),
                new DeudaRepository($pdo),
                new CatalogoRepository($pdo),
                new BitacoraRepository($pdo)
            )
        );
    }
}
