<?php
/**
 * PROPOSITO: Convocatoria de las ceremonias oficiales (Reglamento Art. 22 y 23). Es la misma pantalla y el mismo
 * flujo que la Convocatoria de asambleas, pero con su propio módulo (permisos y ruta) y limitada a las ceremonias
 * (tipo «C» de la tabla asamblea).
 */
declare(strict_types=1);

namespace PortalIntranet\Controllers\Eventos\Asamblea;

final class ConvocatoriaCeremoniaController extends ConvocatoriaAsambleaController
{
    protected const MODULO = 'convocatoria_ceremonia';
    protected const FAMILIA = 'ceremonia';
}