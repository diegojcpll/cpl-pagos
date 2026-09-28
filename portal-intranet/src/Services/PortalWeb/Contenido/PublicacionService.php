<?php

declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\Contenido;

use PortalIntranet\Repositories\PortalWeb\Contenido\PublicacionRepository;
use PortalIntranet\Shared\ValidationException;

/** Migrado desde api/publicaciones.php. */
final class PublicacionService
{
    private const ESTADOS_VALIDOS = ['borrador', 'publicado', 'programado'];

    public function __construct(private readonly PublicacionRepository $repositorio)
    {
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(array $filtros): array
    {
        return $this->repositorio->listar($filtros);
    }

    /** @return array<string,mixed>|null */
    public function obtener(int $id): ?array
    {
        $pub = $this->repositorio->obtenerBase($id);
        if ($pub === null) {
            return null;
        }

        $tcId = (int) $pub['pub_tc_id'];

        $pub['campos'] = $this->repositorio->obtenerCampos($id, $tcId);
        $pub['etiquetas'] = $this->repositorio->obtenerEtiquetas($id);
        $pub['multimedia'] = $this->repositorio->obtenerMultimedia($id);
        $pub['junta_miembros'] = $this->repositorio->obtenerJuntaMiembros($id);
        $pub['galeria_decanos'] = $this->repositorio->obtenerGaleriaDecanos($id);

        if ($tcId === 10 && !empty($pub['perio_id'])) {
            $pub['periodo_nombre'] = $this->repositorio->obtenerNombrePeriodo((int) $pub['perio_id']);
            $pub['perio_id_valor'] = $pub['perio_id'];
        }

        if ($tcId === 9) {
            $pub['contenido_institucional'] = $this->repositorio->obtenerContenidoInstitucional($id);
            $pub['valores_institucionales'] = $this->repositorio->obtenerValoresInstitucionales($id);
        }

        return $pub;
    }

    /** @param array<string,mixed> $input */
    public function crear(array $input): int
    {
        $datos = $this->normalizarDatosBase($input);

        if (!$datos['pub_tc_id'] || $datos['pub_titulo'] === '') {
            throw new ValidationException(['pub_titulo' => 'Tipo y título son requeridos']);
        }

        $conexion = $this->repositorio->conexion();
        $conexion->beginTransaction();

        try {
            $pubId = $this->repositorio->crear($datos);

            $this->guardarCampos($pubId, $datos['pub_tc_id'], $input['campos'] ?? []);
            $this->guardarEtiquetas($pubId, $input['etiquetas'] ?? []);
            $this->guardarJuntaMiembros($pubId, $input['junta_miembros'] ?? []);
            $this->guardarGaleriaDecanos($pubId, $input['galeria_decanos'] ?? []);

            if ($datos['pub_tc_id'] === 9) {
                $anio = !empty($input['pub_anio']) ? (int) $input['pub_anio'] : (int) date('Y');

                if ($this->repositorio->existeOtroConAnio($anio, $pubId)) {
                    $conexion->rollBack();
                    throw new ValidationException(['pub_anio' => "Ya existe una gestión institucional para el año $anio"]);
                }

                $this->repositorio->actualizarAnio($pubId, $anio);
                $this->guardarContenidoInstitucional($pubId, $input);
                $this->guardarValoresInstitucionales($pubId, $input['valores_institucionales'] ?? []);
            }

            if ($datos['pub_tc_id'] === 10 && !empty($input['perio_id'])) {
                $this->repositorio->actualizarPeriodo($pubId, (int) $input['perio_id']);
            }

            $conexion->commit();

            return $pubId;
        } catch (\Throwable $error) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            throw $error;
        }
    }

    /** @param array<string,mixed> $input */
    public function editar(array $input): void
    {
        $pubId = (int) ($input['pub_id'] ?? 0);
        $datos = $this->normalizarDatosBase($input);
        $datos['pub_id'] = $pubId;

        if (!$pubId || !$datos['pub_tc_id'] || $datos['pub_titulo'] === '') {
            throw new ValidationException(['pub_id' => 'Datos incompletos']);
        }

        $conexion = $this->repositorio->conexion();
        $conexion->beginTransaction();

        try {
            $this->repositorio->actualizar($datos);

            $this->repositorio->borrarCamposValor($pubId);
            $this->guardarCampos($pubId, $datos['pub_tc_id'], $input['campos'] ?? []);

            $this->repositorio->borrarEtiquetas($pubId);
            $this->guardarEtiquetas($pubId, $input['etiquetas'] ?? []);

            $this->repositorio->borrarJuntaMiembros($pubId);
            $this->guardarJuntaMiembros($pubId, $input['junta_miembros'] ?? []);

            $this->repositorio->borrarGaleriaDecanos($pubId);
            $this->guardarGaleriaDecanos($pubId, $input['galeria_decanos'] ?? []);

            if ($datos['pub_tc_id'] === 9) {
                $anio = !empty($input['pub_anio']) ? (int) $input['pub_anio'] : (int) date('Y');
                $this->repositorio->actualizarAnio($pubId, $anio);
                $this->guardarContenidoInstitucional($pubId, $input);
                $this->guardarValoresInstitucionales($pubId, $input['valores_institucionales'] ?? []);
            }

            $conexion->commit();
        } catch (\Throwable $error) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            throw $error;
        }
    }

    public function cambiarEstado(int $pubId, string $estado): void
    {
        if (!$pubId || !in_array($estado, self::ESTADOS_VALIDOS, true)) {
            throw new ValidationException(['pub_estado' => 'Datos inválidos']);
        }

        $this->repositorio->cambiarEstado($pubId, $estado);
    }

    /** @param array<int,int> $ids */
    public function cambiarEstadoMultiple(array $ids, string $estado): int
    {
        if ($ids === [] || !in_array($estado, self::ESTADOS_VALIDOS, true)) {
            throw new ValidationException(['ids' => 'Datos inválidos']);
        }

        return $this->repositorio->cambiarEstadoMultiple($ids, $estado);
    }

    public function duplicar(int $pubId): int
    {
        if (!$pubId) {
            throw new ValidationException(['pub_id' => 'ID requerido']);
        }

        $conexion = $this->repositorio->conexion();
        $conexion->beginTransaction();

        try {
            $original = $this->repositorio->obtenerFila($pubId);
            if ($original === null) {
                $conexion->rollBack();
                throw new ValidationException(['pub_id' => 'No encontrado']);
            }

            $nuevoId = $this->repositorio->crearCopia([
                'pub_tc_id' => $original['pub_tc_id'],
                'pub_titulo' => $original['pub_titulo'],
                'pub_extracto' => $original['pub_extracto'],
                'pub_contenido' => $original['pub_contenido'],
                'pub_destacado' => $original['pub_destacado'],
                'pub_publico' => $original['pub_publico'],
                'pub_fecha_pub' => $original['pub_fecha_pub'],
                'ce_id' => $original['ce_id'] ?? null,
            ]);

            foreach ($this->repositorio->obtenerCamposValor($pubId) as $campo) {
                $this->repositorio->copiarCampoValor($nuevoId, (int) $campo['pcv_tcam_id'], $campo['pcv_valor']);
            }

            foreach ($this->repositorio->obtenerEtiquetaIds($pubId) as $etiId) {
                $this->repositorio->vincularEtiqueta($nuevoId, $etiId);
            }

            foreach ($this->repositorio->obtenerMultimediaIds($pubId) as $medId) {
                $this->repositorio->vincularMultimediaIgnorar($nuevoId, $medId);
            }

            $conexion->commit();

            return $nuevoId;
        } catch (\Throwable $error) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            throw $error;
        }
    }

    public function sumarVista(int $pubId): void
    {
        if (!$pubId) {
            throw new ValidationException(['pub_id' => 'ID requerido']);
        }

        $this->repositorio->sumarVista($pubId);
    }

    public function eliminar(int $pubId): void
    {
        if (!$pubId) {
            throw new ValidationException(['pub_id' => 'ID requerido']);
        }

        if (!$this->repositorio->existe($pubId)) {
            throw new \PortalIntranet\Shared\RegistroNoEncontradoException('La publicación no fue encontrada.');
        }

        if ($this->repositorio->eliminar($pubId) !== 1) {
            throw new \PortalIntranet\Shared\RegistroEnUsoException('La publicación ya no existe; puede que haya sido eliminada por otra persona.', 0);
        }
    }

    /** @param array<int,int> $ids */
    public function eliminarMultiple(array $ids): int
    {
        if ($ids === []) {
            throw new ValidationException(['ids' => 'Sin IDs']);
        }

        return $this->repositorio->eliminarMultiple($ids);
    }

    /** @return array{pub_tc_id:int,pub_titulo:string,pub_extracto:string,pub_contenido:string,pub_estado:string,pub_destacado:int,pub_publico:int,pub_fecha_pub:?string,ce_id:?int} */
    private function normalizarDatosBase(array $input): array
    {
        $estado = $input['pub_estado'] ?? 'borrador';
        if (!in_array($estado, self::ESTADOS_VALIDOS, true)) {
            $estado = 'borrador';
        }

        return [
            'pub_tc_id' => (int) ($input['pub_tc_id'] ?? 0),
            'pub_titulo' => trim((string) ($input['pub_titulo'] ?? '')),
            'pub_extracto' => trim((string) ($input['pub_extracto'] ?? '')),
            'pub_contenido' => trim((string) ($input['pub_contenido'] ?? '')),
            'pub_estado' => $estado,
            'pub_destacado' => !empty($input['pub_destacado']) ? 1 : 0,
            'pub_publico' => isset($input['pub_publico']) ? (int) $input['pub_publico'] : 1,
            'pub_fecha_pub' => !empty($input['pub_fecha_pub']) ? $input['pub_fecha_pub'] : null,
            'ce_id' => !empty($input['ce_id']) ? (int) $input['ce_id'] : null,
        ];
    }

    /** @param array<int,array<string,mixed>> $campos */
    private function guardarCampos(int $pubId, int $tcId, array $campos): void
    {
        if ($campos === []) {
            return;
        }

        $mapa = $this->repositorio->mapaCamposPorNombre($tcId);

        foreach ($campos as $campo) {
            $valor = trim((string) ($campo['valor'] ?? $campo['pcv_valor'] ?? ''));
            if ($valor === '') {
                continue;
            }

            if (!empty($campo['tcam_id'])) {
                $tcamId = (int) $campo['tcam_id'];
            } else {
                $nombre = strtolower(trim((string) ($campo['nombre'] ?? $campo['tcam_nombre'] ?? '')));
                if (!isset($mapa[$nombre])) {
                    $nombreTruncado = mb_substr(ucfirst($nombre), 0, 290);
                    $tcamId = $this->repositorio->crearCampoDinamico($tcId, $nombreTruncado);
                    $mapa[$nombre] = $tcamId;
                } else {
                    $tcamId = $mapa[$nombre];
                }
            }

            if ($tcamId > 0) {
                $colId = !empty($campo['col_id']) ? (int) $campo['col_id'] : null;
                $this->repositorio->guardarCampoValor($pubId, $tcamId, $valor, $colId);
            }
        }
    }

    /** @param array<int,int|string> $etiquetas */
    private function guardarEtiquetas(int $pubId, array $etiquetas): void
    {
        foreach ($etiquetas as $etiId) {
            if ((int) $etiId > 0) {
                $this->repositorio->vincularEtiqueta($pubId, (int) $etiId);
            }
        }
    }

    /** @param array<int,array<string,mixed>> $miembros */
    private function guardarJuntaMiembros(int $pubId, array $miembros): void
    {
        foreach ($miembros as $indice => $miembro) {
            $nombre = trim((string) ($miembro['nombre'] ?? ''));
            if ($nombre === '' && empty($miembro['col_id'])) {
                continue;
            }

            $this->repositorio->crearJuntaMiembro(
                $pubId,
                !empty($miembro['col_id']) ? (int) $miembro['col_id'] : null,
                !empty($miembro['cargo_id']) ? (int) $miembro['cargo_id'] : null,
                $nombre,
                trim((string) ($miembro['cargo'] ?? '')),
                trim((string) ($miembro['foto_ruta'] ?? '')),
                (int) ($miembro['orden'] ?? ($indice + 1))
            );
        }
    }

    /** @param array<int,array<string,mixed>> $decanos */
    private function guardarGaleriaDecanos(int $pubId, array $decanos): void
    {
        foreach ($decanos as $indice => $decano) {
            $nombre = trim((string) ($decano['nombre'] ?? ''));
            if ($nombre === '' && empty($decano['col_id'])) {
                continue;
            }

            $gdId = $this->repositorio->crearDecano(
                $pubId,
                !empty($decano['col_id']) ? (int) $decano['col_id'] : null,
                $nombre,
                trim((string) ($decano['foto_ruta'] ?? '')),
                (int) ($decano['orden'] ?? ($indice + 1))
            );

            foreach (($decano['periodos'] ?? []) as $indicePeriodo => $periodo) {
                $texto = trim((string) (is_array($periodo) ? ($periodo['gdp_periodo'] ?? '') : $periodo));
                if ($texto !== '') {
                    $this->repositorio->crearDecanoPeriodo($gdId, $texto, $indicePeriodo + 1);
                }
            }
        }
    }

    /** @param array<string,mixed> $input */
    private function guardarContenidoInstitucional(int $pubId, array $input): void
    {
        $datos = [
            'mision_titulo' => trim((string) ($input['mision_titulo'] ?? 'Misión')),
            'mision_subtitulo' => trim((string) ($input['mision_subtitulo'] ?? '')),
            'mision_texto' => trim((string) ($input['mision_texto'] ?? '')),
            'mision_med_id' => !empty($input['mision_med_id']) ? (int) $input['mision_med_id'] : null,
            'vision_titulo' => trim((string) ($input['vision_titulo'] ?? 'Visión')),
            'vision_subtitulo' => trim((string) ($input['vision_subtitulo'] ?? '')),
            'vision_texto' => trim((string) ($input['vision_texto'] ?? '')),
            'vision_med_id' => !empty($input['vision_med_id']) ? (int) $input['vision_med_id'] : null,
            'valores_descripcion' => trim((string) ($input['valores_descripcion'] ?? '')),
        ];

        if ($this->repositorio->obtenerContenidoInstitucionalCrudo($pubId) !== null) {
            $this->repositorio->actualizarContenidoInstitucional($pubId, $datos);
        } else {
            $this->repositorio->crearContenidoInstitucional($pubId, $datos);
        }
    }

    /** @param array<int,array<string,mixed>> $valores */
    private function guardarValoresInstitucionales(int $pubId, array $valores): void
    {
        $this->repositorio->borrarValoresInstitucionales($pubId);

        foreach ($valores as $indice => $valor) {
            $titulo = trim((string) ($valor['titulo'] ?? ''));
            if ($titulo === '') {
                continue;
            }

            $this->repositorio->crearValorInstitucional(
                $pubId,
                trim((string) ($valor['imagen'] ?? '')),
                $titulo,
                trim((string) ($valor['desc'] ?? '')),
                (int) ($valor['orden'] ?? ($indice + 1))
            );
        }
    }
}
