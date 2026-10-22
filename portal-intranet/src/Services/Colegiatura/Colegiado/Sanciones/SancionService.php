<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiado\Sanciones;

use PortalIntranet\Repositories\Colegiatura\Colegiado\Sanciones\SancionRepository;
use PortalIntranet\Validators\RegistroNoEncontradoException;
use PortalIntranet\Validators\ValidationException;

/**
 * Catálogos fijos (Art. 88 y 74 del Estatuto) -- no se modelan como tablas
 * de catálogo aparte porque el documento de arquitectura no las lista como
 * ítems de menú propios. Se excluyen del Art. 88 la "Renuncia" (la inicia
 * el propio colegiado, no es una sanción impuesta) y la "Vacancia" (aplica
 * a directivos por omisión de funciones, es otro concepto/tabla).
 * Migrado desde api/gestion_colegiado/sanciones.php.
 */
final class SancionService
{
    private const SANCION_TIPOS = [
        'Amonestación pública',
        'Amonestación privada',
        'Suspensión',
        'Separación del registro',
        'Expulsión',
    ];

    private const SANCION_ORGANOS = ['Tribunal de Honor Departamental', 'Tribunal de Honor Nacional'];

    public function __construct(private readonly SancionRepository $repositorio)
    {
    }

    /** @return array<int,array<string,mixed>> */
    public function listarColegiados(): array
    {
        $filas = $this->repositorio->listarColegiadosConTotal();

        $data = [];
        foreach ($filas as $f) {
            $nombreCompleto = trim(($f['per_ape_paterno'] ?? '') . ' ' . ($f['per_ape_materno'] ?? '') . ', ' . ($f['per_nombres'] ?? ''));

            if ($nombreCompleto === ',') {
                $nombreCompleto = 'colegiado #' . $f['col_id'];
            }

            $data[] = [
                'col_id' => (int) $f['col_id'],
                'num_colegiatura' => trim((string) ($f['col_nro_registro_cpp'] ?? (string) $f['col_id'])),
                'nombre_colegiado' => $nombreCompleto,
                'esthab_nombre' => trim((string) ($f['esthab_nombre'] ?? 'Sin estado')),
                'cat_id' => $f['cat_id'] !== null ? (int) $f['cat_id'] : null,
                'total_sanciones' => (int) $f['total_sanciones'],
                'sanciones_vigentes' => (int) $f['sanciones_vigentes'],
            ];
        }

        return $data;
    }

    /** @return array<int,array<string,mixed>> */
    public function listarPorColegiado(int $colId): array
    {
        if ($colId <= 0) {
            throw new ValidationException('Identificador de colegiado no válido.');
        }

        $filas = $this->repositorio->listarPorColegiado($colId);

        $data = [];
        foreach ($filas as $f) {
            $data[] = [
                'sanc_id' => (int) $f['sanc_id'],
                'col_id' => (int) $f['col_id'],
                'sanc_tipo' => (string) $f['sanc_tipo'],
                'sanc_motivo' => (string) $f['sanc_motivo'],
                'sanc_organo' => (string) $f['sanc_organo'],
                'sanc_resolucion' => trim((string) ($f['sanc_resolucion'] ?? '')),
                'sanc_fecha_inicio' => $this->formatearFecha($f['sanc_fecha_inicio']) ?: '-',
                'sanc_fecha_fin' => $this->formatearFecha($f['sanc_fecha_fin']) ?: '-',
                'sanc_estado' => (int) $f['sanc_estado'],
                'estado_texto' => ((int) $f['sanc_estado'] === 1) ? 'Vigente' : 'Revocada',
            ];
        }

        return $data;
    }

    /** @return array{tipos:array<int,string>,organos:array<int,string>} */
    public function catalogos(): array
    {
        return ['tipos' => self::SANCION_TIPOS, 'organos' => self::SANCION_ORGANOS];
    }

    /** @return array<string,mixed> */
    public function obtener(int $sancId): array
    {
        if ($sancId <= 0) {
            throw new ValidationException('Identificador no válido.');
        }

        $fila = $this->repositorio->buscarPorId($sancId);

        if ($fila === null) {
            throw new RegistroNoEncontradoException('Registro no encontrado.');
        }

        return [
            'sanc_id' => (int) $fila['sanc_id'],
            'col_id' => (int) $fila['col_id'],
            'sanc_tipo' => (string) $fila['sanc_tipo'],
            'sanc_motivo' => (string) $fila['sanc_motivo'],
            'sanc_organo' => (string) $fila['sanc_organo'],
            'sanc_resolucion' => trim((string) ($fila['sanc_resolucion'] ?? '')),
            'sanc_fecha_inicio' => $this->fechaIso($fila['sanc_fecha_inicio'] ?? null),
            'sanc_fecha_hecho' => $this->fechaIso($fila['sanc_fecha_hecho'] ?? null),
            'sanc_fecha_fin' => $this->fechaIso($fila['sanc_fecha_fin'] ?? null),
            'sanc_estado' => (int) $fila['sanc_estado'],
        ];
    }

    /** @param array<string,mixed> $input */
    public function guardar(string $accion, array $input): string
    {
        $sancId = (int) ($input['sanc_id'] ?? 0);
        $colId = (int) ($input['col_id'] ?? 0);
        $tipo = trim((string) ($input['sanc_tipo'] ?? ''));
        $motivo = trim((string) ($input['sanc_motivo'] ?? ''));
        $motivo = preg_replace('/\s+/u', ' ', $motivo) ?? $motivo;
        $organo = trim((string) ($input['sanc_organo'] ?? ''));
        $resolucion = trim((string) ($input['sanc_resolucion'] ?? ''));
        $fechaInicio = trim((string) ($input['sanc_fecha_inicio'] ?? ''));
        $fechaHecho = trim((string) ($input['sanc_fecha_hecho'] ?? ''));
        $fechaFin = trim((string) ($input['sanc_fecha_fin'] ?? ''));

        if ($accion === 'actualizar' && $sancId <= 0) {
            throw new ValidationException('Registro no válido.');
        }

        $errores = [];

        if ($colId <= 0 || !$this->repositorio->existeColegiado($colId)) {
            $errores['col_id'] = 'El colegiado seleccionado no es válido.';
        }

        if (!in_array($tipo, self::SANCION_TIPOS, true)) {
            $errores['sanc_tipo'] = 'Selecciona un tipo de sanción válido.';
        }

        if ($motivo === '') {
            $errores['sanc_motivo'] = 'Ingresa el motivo (falta cometida).';
        }

        if (!in_array($organo, self::SANCION_ORGANOS, true)) {
            $errores['sanc_organo'] = 'Selecciona el órgano que impone la sanción.';
        }

        if ($resolucion !== '' && mb_strlen($resolucion, 'UTF-8') > 100) {
            $errores['sanc_resolucion'] = 'La resolución admite como máximo 100 caracteres.';
        }

        if ($fechaInicio === '' || !$this->fechaSqlValida($fechaInicio)) {
            $errores['sanc_fecha_inicio'] = 'Ingresa una fecha de inicio válida.';
        }

        // Honorario (Art. 15 y 54): su distinción no confiere derechos, así que no hay nada que suspender.
        // Sí admite amonestación y el retiro de la distinción (separación / expulsión).
        if ($tipo === 'Suspensión' && $colId > 0 && empty($errores['col_id']) && $this->repositorio->esHonorario($colId)) {
            $errores['sanc_tipo'] = 'Un miembro honorario no puede ser suspendido: su distinción no confiere derechos que suspender (Art. 15 y 54). Usa amonestación o el retiro de la distinción (separación o expulsión).';
        }

        // Art. 89: no se puede iniciar investigación ni aplicar sanción por hechos con
        // más de dos años desde su comisión. La fecha de los hechos es obligatoria al
        // registrar; al editar una sanción antigua (sin ese dato) se permite dejarla vacía.
        if ($fechaHecho === '') {
            if ($accion !== 'actualizar') {
                $errores['sanc_fecha_hecho'] = 'Ingresa la fecha en que ocurrieron los hechos.';
            }
        } elseif (!$this->fechaSqlValida($fechaHecho)) {
            $errores['sanc_fecha_hecho'] = 'Ingresa una fecha de los hechos válida.';
        } elseif (empty($errores['sanc_fecha_inicio'])) {
            if ($fechaHecho > $fechaInicio) {
                $errores['sanc_fecha_hecho'] = 'La fecha de los hechos no puede ser posterior al inicio de la sanción.';
            } elseif ($fechaInicio > date('Y-m-d', strtotime($fechaHecho . ' +2 years'))) {
                $errores['sanc_fecha_hecho'] = 'Art. 89 del Estatuto: la falta prescribió (pasaron más de 2 años desde los hechos); no se puede aplicar la sanción.';
            }
        }

        // Art. 88.b: la Suspensión es temporal y exige un periodo; las demás
        // sanciones de esta lista son permanentes -- se ignora cualquier
        // fecha_fin enviada para ellas en vez de rechazar la petición.
        if ($tipo === 'Suspensión') {
            if ($fechaFin === '' || !$this->fechaSqlValida($fechaFin)) {
                $errores['sanc_fecha_fin'] = 'La suspensión requiere una fecha de fin.';
            } elseif (empty($errores['sanc_fecha_inicio']) && $fechaFin <= $fechaInicio) {
                $errores['sanc_fecha_fin'] = 'La fecha de fin debe ser posterior a la de inicio.';
            } elseif (empty($errores['sanc_fecha_inicio']) && $colId > 0) {
                // Art. 88.b: mínimo 6 meses y máximo 2 años; 4 años en caso de reincidencia.
                $reincidente = $this->repositorio->contarSuspensionesPrevias($colId, $sancId) > 0;
                $anios = $reincidente ? 4 : 2;

                if ($fechaFin < date('Y-m-d', strtotime($fechaInicio . ' +6 months'))) {
                    $errores['sanc_fecha_fin'] = 'La suspensión debe durar como mínimo 6 meses (Art. 88.b).';
                } elseif ($fechaFin > date('Y-m-d', strtotime($fechaInicio . ' +' . $anios . ' years'))) {
                    $errores['sanc_fecha_fin'] = $reincidente
                        ? 'Por reincidencia la suspensión puede durar como máximo 4 años (Art. 88.b).'
                        : 'La suspensión puede durar como máximo 2 años (Art. 88.b); 4 años solo en caso de reincidencia.';
                }
            }
        } else {
            $fechaFin = '';
        }

        if ($errores !== []) {
            throw new ValidationException('Revisa los campos señalados.', $errores);
        }

        $datos = [
            'col_id' => $colId,
            'sanc_tipo' => $tipo,
            'sanc_motivo' => $motivo,
            'sanc_organo' => $organo,
            'sanc_resolucion' => $resolucion !== '' ? $resolucion : null,
            'sanc_fecha_inicio' => $fechaInicio,
            'sanc_fecha_hecho' => $fechaHecho !== '' ? $fechaHecho : null,
            'sanc_fecha_fin' => $fechaFin !== '' ? $fechaFin : null,
        ];

        return $this->repositorio->transaccion(function () use ($accion, $sancId, $colId, $datos) {
            if ($accion === 'actualizar') {
                $registroPrevio = $this->repositorio->buscarPorId($sancId);

                if ($registroPrevio === null) {
                    throw new RegistroNoEncontradoException('La sanción no fue encontrada.');
                }

                $this->repositorio->actualizar($sancId, $datos);

                // Si se reasignó a otro colegiado, recalcular también la
                // habilitación del colegiado anterior.
                $colIdAnterior = (int) $registroPrevio['col_id'];

                if ($colIdAnterior !== $colId) {
                    $this->recalcularHabilitacion($colIdAnterior);
                }

                $msg = 'Sanción actualizada correctamente.';
            } else {
                $this->repositorio->crear($datos);

                $msg = 'Sanción registrada correctamente.';
            }

            $this->recalcularHabilitacion($colId);

            return $msg;
        });
    }

    /** @return array{sanc_id:int,sanc_estado:int,mensaje:string} */
    public function cambiarEstado(int $sancId): array
    {
        $registro = $this->repositorio->buscarPorId($sancId);

        if ($registro === null) {
            throw new RegistroNoEncontradoException('La sanción no fue encontrada.');
        }

        $nuevoEstado = ((int) $registro['sanc_estado'] === 1) ? 0 : 1;

        return $this->repositorio->transaccion(function () use ($sancId, $registro, $nuevoEstado) {
            $this->repositorio->actualizarEstado($sancId, $nuevoEstado);
            $this->recalcularHabilitacion((int) $registro['col_id']);

            return [
                'sanc_id' => $sancId,
                'sanc_estado' => $nuevoEstado,
                'mensaje' => $nuevoEstado === 1 ? 'Sanción marcada como vigente.' : 'Sanción revocada correctamente.',
            ];
        });
    }

    public function eliminar(int $sancId): void
    {
        $registro = $this->repositorio->buscarPorId($sancId);

        if ($registro === null) {
            throw new RegistroNoEncontradoException('Registro no encontrado.');
        }

        $this->repositorio->transaccion(function () use ($sancId, $registro) {
            $this->repositorio->eliminar($sancId);
            $this->recalcularHabilitacion((int) $registro['col_id']);

            return null;
        });
    }

    /**
     * Recalcula ESTADO_HABILITACION del colegiado a partir de sus sanciones
     * vigentes (Art. 94). Prioridad: Expulsión > Suspensión > Habilitado.
     * Solo se consideran sanciones con sanc_estado = 1 (vigente). Si el
     * colegiado no tiene ninguna sanción vigente que inhabilite, solo se
     * restituye a "Habilitado" cuando su estado actual era justamente
     * Suspendido o Expulsado -- si está en otro estado no relacionado a
     * sanciones (p. ej. "Licencia"), no se toca.
     */
    private function recalcularHabilitacion(int $colId): void
    {
        $idHab = $this->repositorio->idEstadoHabilitacionPorAbreviatura('HAB');
        $idSus = $this->repositorio->idEstadoHabilitacionPorAbreviatura('SUS');
        $idExp = $this->repositorio->idEstadoHabilitacionPorAbreviatura('EXP');

        $tiposVigentes = $this->repositorio->tiposVigentesPorColegiado($colId);
        $esthabActual = $this->repositorio->obtenerEsthabActual($colId);
        $esHonorario = $this->repositorio->esHonorario($colId);

        if ($idExp !== null && in_array('Expulsión', $tiposVigentes, true)) {
            // También para un honorario: la expulsión equivale al retiro de su distinción y queda como «Expulsado».
            $nuevoEsthab = $idExp;
        } elseif (!$esHonorario && $idSus !== null && in_array('Suspensión', $tiposVigentes, true)) {
            $nuevoEsthab = $idSus;
        } elseif ($esHonorario && in_array($esthabActual, array_filter([$idSus, $idExp]), true)) {
            // Sin sanción que lo sostenga, un honorario vuelve a no tener estado (nunca «Habilitado»: no está habilitado).
            $nuevoEsthab = null;
        } elseif (!$esHonorario && $idHab !== null && in_array($esthabActual, array_filter([$idSus, $idExp]), true)) {
            $nuevoEsthab = $idHab;
        } else {
            return;
        }

        // Al levantar una sanción no se vuelve a «Habilitado» a ciegas: si debe cuotas, la mora decide el estado que le corresponde.
        if ($nuevoEsthab !== null && $nuevoEsthab === $idHab && $esthabActual === $idSus) {
            \PortalIntranet\Services\Pagos\HabilitacionAutomatica::porColegiado($this->repositorio->conexion(), $colId);

            return;
        }

        if ($nuevoEsthab !== $esthabActual) {
            $this->repositorio->actualizarEsthab($colId, $nuevoEsthab);

            // Expulsado ya no cotiza: las cuotas sin pagos de los meses siguientes no son deuda.
            if ($idExp !== null && $nuevoEsthab === $idExp) {
                \PortalIntranet\Services\Pagos\LiberarCuotas::desdeColegiado($this->repositorio->conexion(), $colId, date('Y-m-d'), 'expulsión');
            }

            // Expulsado no lo toca la mora: tras levantar la expulsión se pasa por «Habilitado» y de ahí se alinea con sus pagos.
            if ($nuevoEsthab !== null && $nuevoEsthab === $idHab) {
                \PortalIntranet\Services\Pagos\HabilitacionAutomatica::porColegiado($this->repositorio->conexion(), $colId);
            }
        }
    }

    private function formatearFecha(?string $fecha): string
    {
        if (empty($fecha)) {
            return '';
        }

        $timestamp = strtotime($fecha);

        return $timestamp !== false ? date('d/m/Y', $timestamp) : '';
    }

    private function fechaIso(?string $fecha): string
    {
        if (empty($fecha)) {
            return '';
        }

        $t = strtotime($fecha);

        return $t !== false ? date('Y-m-d', $t) : '';
    }

    private function fechaSqlValida(string $fecha): bool
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fecha, $partes)) {
            return false;
        }

        return checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1]);
    }
}
