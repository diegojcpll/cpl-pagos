<?php
/**
 * PROPOSITO: Asistencias de las ceremonias oficiales (Reglamento Art. 22, 23 y 65). Misma pantalla y mismo flujo que
 * las Asistencias de asamblea, con su propio módulo (permisos y ruta) y limitada a las ceremonias.
 */
declare(strict_types=1);

namespace PortalIntranet\Controllers\Eventos\Asamblea;

final class AsistenciasCeremoniaController extends AsistenciasAsambleaController
{
    protected const MODULO = 'asistencias_ceremonia';
    protected const FAMILIA = 'ceremonia';
}