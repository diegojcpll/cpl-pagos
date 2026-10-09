<?php

declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\Configuracion;

use PortalIntranet\Repositories\PortalWeb\Configuracion\PaginaInicioRepository;
use PortalIntranet\Shared\ValidationException;

/**
 * Secciones de la página de inicio que se arman con publicaciones
 * (reconocimientos y convenios) y la visibilidad de cada sección (también la
 * de accesos rápidos, cuyos ítems se administran en AccesoRapidoService).
 *
 * Cada sección tiene dos modos, como en el portal público:
 *  - automático: se muestran las N publicaciones más recientes;
 *  - manual: se muestran las elegidas, en el orden elegido.
 */
final class PaginaInicioService
{
    /** Secciones con selección de publicaciones: clave de BD => nombre en singular. */
    private const SECCIONES_PUBLICACION = [
        'reconocimientos' => 'reconocimiento',
        'convenios' => 'convenio',
    ];

    /** Secciones que se pueden mostrar u ocultar en el portal. */
    private const SECCIONES_VISIBLES = ['accesos_rapidos', 'reconocimientos', 'convenios'];

    private const CANTIDAD_MINIMA = 1;
    private const CANTIDAD_MAXIMA = 10;
    private const MAXIMO_SELECCIONADOS = 50;
    private const LARGO_RESUMEN = 220;

    /** Tipos de distinción tal como los muestra el portal público. */
    private const DISTINCIONES = [
        'merito' => 'Mérito profesional',
        'trayectoria' => 'Trayectoria',
        'honorifica' => 'Honorífica',
        'huesped ilustre' => 'Huésped ilustre',
    ];

    public function __construct(private readonly PaginaInicioRepository $repositorio)
    {
    }

    /**
     * Estado de una sección. Para reconocimientos y convenios incluye además las publicaciones
     * disponibles (más reciente primero) y los ids elegidos a mano, en el orden del portal.
     *
     * @return array<string,mixed>
     */
    public function obtenerSeccion(string $seccion): array
    {
        $this->exigirSeccion($seccion, self::SECCIONES_VISIBLES);
        $config = $this->configDe($seccion);

        $respuesta = [
            'seccion' => $seccion,
            'activo' => (int) $config['hc_activo'] === 1,
            'modo' => (string) $config['hc_modo'] === 'manual' ? 'manual' : 'automatico',
            'cantidad' => max(self::CANTIDAD_MINIMA, min(self::CANTIDAD_MAXIMA, (int) $config['hc_cantidad'])),
            'maximo' => self::CANTIDAD_MAXIMA,
        ];

        if (!isset(self::SECCIONES_PUBLICACION[$seccion])) {
            return $respuesta;
        }

        $disponibles = $this->disponibles($seccion);
        $idsDisponibles = array_column($disponibles, 'id');

        // Una publicación elegida que ya no está publicada deja de contar (el portal tampoco la muestra).
        $seleccionados = array_values(array_filter(
            $this->repositorio->idsSeleccionados((int) $config['hc_id']),
            static fn (int $id): bool => in_array($id, $idsDisponibles, true)
        ));

        return $respuesta + ['disponibles' => $disponibles, 'seleccionados' => $seleccionados];
    }

    /**
     * Guarda el estado completo de una sección de publicaciones.
     *
     * @param array<string,mixed> $datos modo, cantidad, seleccionados (ids, el primero sale primero).
     *        La visibilidad de la sección se cambia aparte (cambiarVisibilidad).
     * @return array<string,mixed> el estado ya guardado (igual que obtenerSeccion)
     */
    public function guardarSeccion(string $seccion, array $datos): array
    {
        $this->exigirSeccion($seccion, array_keys(self::SECCIONES_PUBLICACION));
        $config = $this->configDe($seccion);

        $modo = ($datos['modo'] ?? '') === 'manual' ? 'manual' : 'automatico';

        $solicitados = $datos['seleccionados'] ?? [];
        if (!is_array($solicitados) || count($solicitados) > self::MAXIMO_SELECCIONADOS) {
            throw new ValidationException(['seleccionados' => 'Lista no válida.'], 'La lista de publicaciones elegidas no es válida.');
        }

        $solicitados = array_values(array_unique(array_filter(
            array_map('intval', $solicitados),
            static fn (int $id): bool => $id > 0
        )));

        $idsDisponibles = array_column($this->disponibles($seccion), 'id');
        $seleccionados = array_values(array_filter(
            $solicitados,
            static fn (int $id): bool => in_array($id, $idsDisponibles, true)
        ));

        if (count($seleccionados) !== count($solicitados)) {
            throw new ValidationException(
                ['seleccionados' => 'Publicación no disponible.'],
                'Alguna publicación elegida ya no está publicada. Recarga la pantalla para ver la lista al día.'
            );
        }

        if ($modo === 'manual') {
            $cantidad = count($seleccionados);
        } else {
            $cantidad = (int) ($datos['cantidad'] ?? $config['hc_cantidad']);

            if ($cantidad < self::CANTIDAD_MINIMA || $cantidad > self::CANTIDAD_MAXIMA) {
                throw new ValidationException(
                    ['cantidad' => 'Cantidad no válida.'],
                    'La cantidad debe estar entre ' . self::CANTIDAD_MINIMA . ' y ' . self::CANTIDAD_MAXIMA . '.'
                );
            }
        }

        $conexion = $this->repositorio->conexion();
        $conexion->beginTransaction();

        try {
            $this->repositorio->actualizarModoYCantidad($seccion, $modo, $cantidad);
            // La selección se conserva también en modo automático (el portal no la usa), así al volver
            // a "Selección manual" no se pierde lo que se había elegido.
            $this->repositorio->reemplazarSelecciones((int) $config['hc_id'], $seleccionados);
            $conexion->commit();
        } catch (\Throwable $error) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            throw $error;
        }

        return $this->obtenerSeccion($seccion);
    }

    public function cambiarVisibilidad(string $seccion, bool $activo): void
    {
        $this->exigirSeccion($seccion, self::SECCIONES_VISIBLES);
        $this->configDe($seccion);

        $this->repositorio->cambiarVisibilidad($seccion, $activo);
    }

    /** @param string[] $permitidas */
    private function exigirSeccion(string $seccion, array $permitidas): void
    {
        if (!in_array($seccion, $permitidas, true)) {
            throw new ValidationException(['seccion' => 'Sección no válida.'], 'La sección indicada no es válida.');
        }
    }

    /** @return array<string,mixed> */
    private function configDe(string $seccion): array
    {
        $config = $this->repositorio->obtenerConfigSeccion($seccion);

        if ($config === null) {
            throw new \RuntimeException("No existe configuración para la sección {$seccion} en portal_home_config.");
        }

        return $config;
    }

    /** @return array<int,array<string,mixed>> */
    private function disponibles(string $seccion): array
    {
        if ($seccion === 'reconocimientos') {
            return array_map([$this, 'mapearReconocimiento'], $this->repositorio->publicacionesReconocimiento());
        }

        return array_map([$this, 'mapearConvenio'], $this->repositorio->publicacionesConvenio());
    }

    /**
     * @param array<string,mixed> $fila
     * @return array<string,mixed>
     */
    private function mapearReconocimiento(array $fila): array
    {
        $tipo = mb_strtolower(trim((string) ($fila['tipo_distincion'] ?? '')), 'UTF-8');
        $resumen = trim((string) ($fila['pub_extracto'] ?? ''));

        if ($resumen === '') {
            $resumen = trim((string) ($fila['resena'] ?? ''));
        }

        return [
            'id' => (int) $fila['pub_id'],
            'titulo' => trim((string) ($fila['pub_titulo'] ?? '')),
            'nombre' => trim((string) ($fila['colegiado_nombre'] ?? '')),
            'distincion' => self::DISTINCIONES[$tipo] ?? trim((string) ($fila['tipo_distincion'] ?? '')),
            'resumen' => $this->recortar($resumen),
            'imagen' => $this->rutaLimpia($fila['ruta_foto'] ?? null),
            'fecha' => $fila['pub_fecha_pub'] ?? null,
        ];
    }

    /**
     * @param array<string,mixed> $fila
     * @return array<string,mixed>
     */
    private function mapearConvenio(array $fila): array
    {
        return [
            'id' => (int) $fila['pub_id'],
            'titulo' => trim((string) ($fila['pub_titulo'] ?? '')),
            'institucion' => trim((string) ($fila['institucion'] ?? '')),
            'resumen' => $this->recortar(trim((string) ($fila['pub_extracto'] ?? ''))),
            'imagen' => $this->rutaLimpia($fila['imagen'] ?? null),
            'fecha' => $fila['pub_fecha_pub'] ?? null,
        ];
    }

    private function recortar(string $texto): string
    {
        $texto = trim(preg_replace('/\s+/u', ' ', $texto) ?? $texto);

        return mb_strlen($texto, 'UTF-8') > self::LARGO_RESUMEN
            ? rtrim(mb_substr($texto, 0, self::LARGO_RESUMEN, 'UTF-8')) . '…'
            : $texto;
    }

    /** Ruta de archivo tal como se guarda, sin el prefijo antiguo /portal_cpl_1 (el portal público también lo quita). */
    private function rutaLimpia(mixed $ruta): string
    {
        $ruta = trim((string) ($ruta ?? ''));

        return $ruta === '' ? '' : (string) preg_replace('#^/?portal_cpl_1/#', '/', $ruta);
    }
}
