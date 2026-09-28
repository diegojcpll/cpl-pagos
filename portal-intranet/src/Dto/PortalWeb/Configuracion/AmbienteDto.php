<?php
/**
 * PROPOSITO: Objeto de Transferencia de Datos.
 * Encapsula, limpia y tipa los datos crudos que llegan del formulario ($_POST)
 * antes de que toquen el Service/Repository.
 *
 * El formulario de "Nuevo" envía los campos con prefijo (amb_nombre, ...) y el
 * de "Editar" sin prefijo (nombre, ...); por eso hay dos constructores con
 * nombre en vez de uno solo.
 */
declare(strict_types=1);

namespace PortalIntranet\Dto\PortalWeb\Configuracion;

final class AmbienteDto
{
    public const IMAGEN_POR_DEFECTO = '/assets/img/public/servicios/default.jpg';

    public function __construct(
        public readonly int $id,
        public readonly string $nombre,
        public readonly int $capacidad,
        public readonly float $precioBase,
        public readonly string $imagen,
        public readonly int $estado
    ) {
    }

    /** Formulario "Nuevo ambiente" (campos amb_*). */
    public static function desdeCreacion(array $datos): self
    {
        return new self(
            0,
            trim((string) ($datos['amb_nombre'] ?? '')),
            (int) ($datos['amb_capacidad'] ?? 0),
            (float) ($datos['amb_precio_base'] ?? 0),
            self::imagenOPorDefecto($datos['amb_imagen'] ?? ''),
            self::normalizarEstado($datos['amb_estado'] ?? 1)
        );
    }

    /** Formulario "Editar ambiente" (campos sin prefijo). */
    public static function desdeEdicion(array $datos): self
    {
        return new self(
            (int) ($datos['id'] ?? 0),
            trim((string) ($datos['nombre'] ?? '')),
            (int) ($datos['capacidad'] ?? 0),
            (float) ($datos['precio_base'] ?? 0),
            self::imagenOPorDefecto($datos['ruta_imagen'] ?? ''),
            self::normalizarEstado($datos['estado'] ?? 1)
        );
    }

    /** Solo 1 = Activo; cualquier otro valor = Mantenimiento (0). */
    public static function normalizarEstado(mixed $valor): int
    {
        return (int) $valor === 1 ? 1 : 0;
    }

    private static function imagenOPorDefecto(mixed $ruta): string
    {
        $ruta = trim((string) $ruta);

        return $ruta === '' ? self::IMAGEN_POR_DEFECTO : $ruta;
    }
}
