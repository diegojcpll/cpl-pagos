<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Eventos\Eventos;

use PortalIntranet\Repositories\BaseRepository;

/** Acceso a datos de INSCRIPCION. Migrado desde api/inscripcion.php. */
final class InscripcionRepository extends BaseRepository
{
    private const SELECT = '
        SELECT
            ins.ins_id, ins.per_id, ins.ce_id, ins.ins_costo, ins.ins_fecha, ins.ins_estado, ins.ins_asistio,
            p.per_nombres, p.per_ape_paterno, p.per_ape_materno, p.per_nro_dociden,
            COALESCE(ce.ce_nombre, \'\') AS ce_nombre,
            cer.cer_codigo, esi.esi_nombre
        FROM INSCRIPCION ins
        LEFT JOIN PERSONA p ON p.per_id = ins.per_id
        LEFT JOIN CURSO_EVENTO ce ON ce.ce_id = ins.ce_id
        LEFT JOIN certificado_curso cer ON cer.ins_id = ins.ins_id
        LEFT JOIN estado_inscripcion esi ON esi.esi_codigo = ins.ins_estado
    ';

    /** @return array<int,array<string,mixed>> */
    public function listar(int $ceId = 0): array
    {
        if ($ceId > 0) {
            return $this->consultar(self::SELECT . ' WHERE ins.ce_id = ? ORDER BY ins.ins_id DESC', [$ceId]);
        }

        return $this->consultar(self::SELECT . ' ORDER BY ins.ins_id DESC');
    }

    /** @return array<int,array<string,mixed>> todos los cursos y eventos con su número de inscritos (vista maestra) */
    public function eventosConInscritos(): array
    {
        return $this->consultar(
            'SELECT ce.ce_id, ce.ce_nombre, ce.ce_fecha_inicio, ce.ce_fecha_fin, ce.ce_costo_colegiado, ce.ce_costo_externo,
                    ce.ce_estado, COALESCE(tce.tce_nombre, \'\') AS tipo, COUNT(i.ins_id) AS inscritos
               FROM CURSO_EVENTO ce
               LEFT JOIN TIPO_CURSO_EVENTO tce ON tce.tce_id = ce.tce_id
               LEFT JOIN INSCRIPCION i ON i.ce_id = ce.ce_id AND i.ins_estado IN (SELECT esi_codigo FROM estado_inscripcion WHERE esi_cuenta = 1)
              GROUP BY ce.ce_id, ce.ce_nombre, ce.ce_fecha_inicio, ce.ce_fecha_fin, ce.ce_costo_colegiado, ce.ce_costo_externo, ce.ce_estado, tce.tce_nombre
              ORDER BY (CASE WHEN COALESCE(ce.ce_fecha_fin, ce.ce_fecha_inicio) >= NOW() THEN 0 ELSE 1 END) ASC,
                      (CASE WHEN COALESCE(ce.ce_fecha_fin, ce.ce_fecha_inicio) >= NOW() THEN ce.ce_fecha_inicio END) ASC,
                      ce.ce_id DESC'
        );
    }

    /** @return array<int,array<string,mixed>> Personas disponibles para el <select> del formulario. */
    public function listarPersonas(): array
    {
        return $this->consultar('
            SELECT per_id, per_nombres, per_ape_paterno, per_ape_materno
            FROM PERSONA
            ORDER BY per_ape_paterno ASC, per_ape_materno ASC, per_nombres ASC
        ');
    }

    /** @return array<int,array<string,mixed>> Cursos/eventos disponibles para el <select> del formulario. */
    public function listarCursos(): array
    {
        return $this->consultar('SELECT ce_id, ce_nombre FROM CURSO_EVENTO ORDER BY ce_nombre ASC');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna('SELECT ins_id, per_id, ce_id, ins_costo, ins_fecha, ins_estado FROM INSCRIPCION WHERE ins_id = ? LIMIT 1', [$id]);
    }

    /** @return array<string,mixed>|null estado y tarifas del curso o evento */
    public function cursoParaInscripcion(int $ceId): ?array
    {
        return $this->consultarUna(
            'SELECT ce_id, ce_nombre, ce_estado, ce_fecha_inicio, ce_fecha_fin, ce_costo_colegiado, ce_costo_externo FROM CURSO_EVENTO WHERE ce_id = ? LIMIT 1',
            [$ceId]
        );
    }

    /**
     * Condición de la persona como colegiada (categoría y estado de habilitación); null si no es colegiada.
     *
     * @return array<string,mixed>|null
     */
    public function condicionDeColegiado(int $perId): ?array
    {
        return $this->consultarUna(
            'SELECT c.cat_id, eh.esthab_abreviatura
               FROM COLEGIADO c
               LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
              WHERE c.per_id = ?
              ORDER BY c.col_id ASC
              LIMIT 1',
            [$perId]
        );
    }

    /** @return array<int,array<string,mixed>> cursos y eventos con inscritos y su avance de asistencia y certificados */
    public function cursosConResumen(): array
    {
        return $this->consultar(
            'SELECT ce.ce_id, ce.ce_nombre, ce.ce_fecha_inicio, ce.ce_fecha_fin,
                    COUNT(i.ins_id) AS inscritos,
                    COALESCE(SUM(i.ins_asistio), 0) AS asistieron,
                    COUNT(cer.cer_id) AS certificados
               FROM CURSO_EVENTO ce
               INNER JOIN INSCRIPCION i ON i.ce_id = ce.ce_id AND i.ins_estado IN (SELECT esi_codigo FROM estado_inscripcion WHERE esi_cuenta = 1)
               LEFT JOIN certificado_curso cer ON cer.ins_id = i.ins_id
              GROUP BY ce.ce_id, ce.ce_nombre, ce.ce_fecha_inicio, ce.ce_fecha_fin
              ORDER BY ce.ce_fecha_inicio DESC, ce.ce_id DESC'
        );
    }

    /** @return array<int,array<string,mixed>> inscritos del curso con asistencia, certificado y estado de pago */
    public function inscritosDeCurso(int $ceId): array
    {
        return $this->consultar(
            'SELECT i.ins_id, i.ins_costo, i.ins_asistio, cer.cer_codigo,
                    p.per_nombres, p.per_ape_paterno, p.per_ape_materno, p.per_nro_dociden,
                    (SELECT COUNT(*) FROM DEUDA d WHERE d.ins_id = i.ins_id) AS deudas,
                    (SELECT COUNT(*) FROM DEUDA d WHERE d.ins_id = i.ins_id AND d.deu_saldo > 0) AS pendientes
               FROM INSCRIPCION i
               LEFT JOIN PERSONA p ON p.per_id = i.per_id
               LEFT JOIN certificado_curso cer ON cer.ins_id = i.ins_id
              WHERE i.ce_id = ? AND i.ins_estado IN (SELECT esi_codigo FROM estado_inscripcion WHERE esi_cuenta = 1)
              ORDER BY p.per_ape_paterno ASC, p.per_ape_materno ASC, p.per_nombres ASC',
            [$ceId]
        );
    }

    /**
     * Marca o quita la asistencia de los inscritos del curso que aún no tienen certificado.
     *
     * @param array<int,int> $ids si se indican, solo esas inscripciones
     */
    public function marcarAsistenciaCurso(int $ceId, bool $asistio, array $ids = []): int
    {
        $sql = 'UPDATE INSCRIPCION i
                LEFT JOIN certificado_curso cer ON cer.ins_id = i.ins_id
                   SET i.ins_asistio = ?
                 WHERE i.ce_id = ? AND cer.cer_id IS NULL AND i.ins_asistio <> ? AND i.ins_estado IN (SELECT esi_codigo FROM estado_inscripcion WHERE esi_cuenta = 1)';
        $params = [$asistio ? 1 : 0, $ceId, $asistio ? 1 : 0];

        if ($ids !== []) {
            $sql .= ' AND i.ins_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
            array_push($params, ...$ids);
        }

        return $this->ejecutar($sql, $params)->rowCount();
    }

    /** @return array<int,array<string,mixed>> estados disponibles para el combo */
    public function estados(): array
    {
        return $this->consultar('SELECT esi_codigo, esi_nombre, esi_cuenta, esi_vigente, esi_estado FROM estado_inscripcion ORDER BY esi_orden ASC, esi_codigo ASC');
    }

    /** @return array<string,mixed>|null */
    public function estadoPorCodigo(string $codigo): ?array
    {
        return $this->consultarUna('SELECT esi_codigo, esi_nombre, esi_cuenta, esi_vigente, esi_estado FROM estado_inscripcion WHERE esi_codigo = ? LIMIT 1', [$codigo]);
    }

    public function marcarAsistencia(int $id, bool $asistio): void
    {
        $this->ejecutar('UPDATE INSCRIPCION SET ins_asistio = ? WHERE ins_id = ?', [$asistio ? 1 : 0, $id]);
    }

    /** @return array<string,mixed>|null certificado ya emitido para la inscripción */
    public function certificadoDe(int $insId): ?array
    {
        return $this->consultarUna('SELECT cer_id, ins_id, cer_codigo, cer_fecha_emision FROM certificado_curso WHERE ins_id = ? LIMIT 1', [$insId]);
    }

    /** @return array<string,mixed>|null inscripción con persona y curso, para validar y dibujar el certificado */
    public function datosParaCertificado(int $insId): ?array
    {
        return $this->consultarUna(
            'SELECT i.ins_id, i.ins_costo, i.ins_asistio, i.ins_estado, COALESCE(esi.esi_cuenta, 1) AS esi_cuenta,
                    p.per_nombres, p.per_ape_paterno, p.per_ape_materno, p.per_nro_dociden,
                    ce.ce_nombre, ce.ce_fecha_inicio, ce.ce_fecha_fin, ce.ce_horas, ce.ce_creditos,
                    tce.tce_nombre
               FROM INSCRIPCION i
               LEFT JOIN PERSONA p ON p.per_id = i.per_id
               LEFT JOIN CURSO_EVENTO ce ON ce.ce_id = i.ce_id
               LEFT JOIN TIPO_CURSO_EVENTO tce ON tce.tce_id = ce.tce_id
               LEFT JOIN estado_inscripcion esi ON esi.esi_codigo = i.ins_estado
              WHERE i.ins_id = ?
              LIMIT 1',
            [$insId]
        );
    }

    /** Deudas de la inscripción: cuántas hay y cuántas siguen con saldo. @return array{total:int,pendientes:int} */
    public function resumenPago(int $insId): array
    {
        $f = $this->consultarUna(
            'SELECT COUNT(*) AS total, COALESCE(SUM(CASE WHEN deu_saldo > 0 THEN 1 ELSE 0 END), 0) AS pendientes FROM DEUDA WHERE ins_id = ?',
            [$insId]
        );

        return ['total' => (int) ($f['total'] ?? 0), 'pendientes' => (int) ($f['pendientes'] ?? 0)];
    }

    /** @return array<int,array<string,mixed>> deudas de la inscripción con el número de pagos aplicados a cada una */
    public function deudasDeInscripcion(int $insId): array
    {
        return $this->consultar(
            'SELECT d.deu_id, d.deu_monto_original, d.deu_saldo,
                    (SELECT COUNT(*) FROM DETALLE_PAGO dp WHERE dp.deu_id = d.deu_id) AS pagos
               FROM DEUDA d
              WHERE d.ins_id = ?',
            [$insId]
        );
    }

    /**
     * Cancelación con pago parcial: se conserva lo pagado y se anula el saldo pendiente. La deuda queda por el monto
     * efectivamente pagado (saldo 0) y con una nota, para que los pagos sigan cuadrando.
     */
    public function ajustarDeudaPorCancelacion(int $deuId, float $montoPagado): void
    {
        $this->ejecutar(
            "UPDATE DEUDA
                SET deu_monto_original = ?, deu_saldo = 0, deu_estado_deudor = 0,
                    deu_descripcion = LEFT(CONCAT(COALESCE(deu_descripcion, ''), ' (saldo anulado por cancelación de la inscripción)'), 255)
              WHERE deu_id = ?",
            [$montoPagado, $deuId]
        );
    }

    public function eliminarDeuda(int $deuId): void
    {
        $this->ejecutar('DELETE FROM DEUDA WHERE deu_id = ?', [$deuId]);
    }

    /** Firmantes vigentes del Consejo (Decano/a y Director/a Secretario/a, Estatuto Art. 43.b). @return array<int,string> cargo_id => nombre */
    public function firmantes(): array
    {
        $filas = $this->consultar(
            'SELECT cd.cargo_id, p.per_nombres, p.per_ape_paterno, p.per_ape_materno
               FROM consejo_directivo cd
               INNER JOIN periodo pe ON pe.perio_id = cd.perio_id
               INNER JOIN COLEGIADO c ON c.col_id = cd.col_id
               INNER JOIN PERSONA p ON p.per_id = c.per_id
              WHERE cd.cargo_id IN (1, 2, 7, 8) AND CURDATE() BETWEEN DATE(pe.perio_fecha_inicio) AND DATE(pe.perio_fecha_final)
              ORDER BY cd.cons_id DESC'
        );
        $nombres = [];
        foreach ($filas as $f) {
            $nombres[(int) $f['cargo_id']] ??= trim(preg_replace('/\s+/', ' ', $f['per_nombres'] . ' ' . $f['per_ape_paterno'] . ' ' . $f['per_ape_materno']) ?? '');
        }

        return $nombres;
    }

    /** Inserta el certificado con el siguiente correlativo del año; devuelve el código. */
    public function emitirCertificado(int $insId, ?string $usuario): string
    {
        $anio = date('Y');

        for ($intento = 0; $intento < 3; $intento++) {
            $f = $this->consultarUna('SELECT COUNT(*) AS n FROM certificado_curso WHERE cer_codigo LIKE ?', ["CPL-CE-{$anio}-%"]);
            $codigo = sprintf('CPL-CE-%s-%05d', $anio, (int) ($f['n'] ?? 0) + 1 + $intento);

            try {
                $this->ejecutar(
                    'INSERT INTO certificado_curso (ins_id, cer_codigo, cer_fecha_emision, cer_emitido_por) VALUES (?, ?, NOW(), ?)',
                    [$insId, $codigo, $usuario]
                );

                return $codigo;
            } catch (\PDOException $e) {
                if ($intento === 2 || !str_contains($e->getMessage(), 'Duplicate')) {
                    throw $e;
                }
            }
        }

        throw new \RuntimeException('No se pudo generar el código del certificado.');
    }

    public function existeInscripcion(int $perId, int $ceId, int $excluirId = 0): bool
    {
        return $this->consultarUna(
            'SELECT 1 FROM INSCRIPCION i LEFT JOIN estado_inscripcion esi ON esi.esi_codigo = i.ins_estado
              WHERE i.per_id = ? AND i.ce_id = ? AND i.ins_id <> ? AND COALESCE(esi.esi_vigente, 1) = 1 LIMIT 1',
            [$perId, $ceId, $excluirId]
        ) !== null;
    }

    /**
     * Genera la deuda de la inscripción con el concepto «Curso - Evento» y el costo de la inscripción, para que Pagos la
     * cobre sin que la secretaria tenga que generarla a mano. No repite si la inscripción ya tiene una deuda.
     *
     * @return int|null id de la deuda creada; null si no correspondía crearla o falta el concepto
     */
    public function generarDeudaDeInscripcion(int $insId, int $perId, int $ceId, float $costo): ?int
    {
        if ($costo <= 0 || $this->consultarUna('SELECT deu_id FROM DEUDA WHERE ins_id = ? LIMIT 1', [$insId]) !== null) {
            return null;
        }

        $concepto = $this->consultarUna("SELECT conc_id FROM CONCEPTO_COBRO WHERE conc_codigo = 'ING-CUR-EVEN' LIMIT 1");

        if ($concepto === null) {
            return null;
        }

        $curso = $this->consultarUna('SELECT ce_nombre FROM CURSO_EVENTO WHERE ce_id = ? LIMIT 1', [$ceId]);
        $descripcion = trim((string) ($curso['ce_nombre'] ?? '')) ?: 'Inscripción a evento';

        $this->ejecutar(
            'INSERT INTO DEUDA (per_id, conc_id, ins_id, deu_descripcion, deu_monto_original, deu_saldo, deu_fecha_generacion, deu_fecha_vencimiento, deu_estado_deudor)
             VALUES (?, ?, ?, ?, ?, ?, NOW(), NULL, 1)',
            [$perId, (int) $concepto['conc_id'], $insId, $descripcion, $costo, $costo]
        );

        return (int) $this->getConnection()->lastInsertId();
    }

    public function crear(int $perId, int $ceId, float $costo, string $fecha, string $estado): int
    {
        $this->ejecutar(
            'INSERT INTO INSCRIPCION (per_id, ce_id, ins_costo, ins_fecha, ins_estado) VALUES (?, ?, ?, ?, ?)',
            [$perId, $ceId, $costo, $fecha, $estado]
        );

        return (int) $this->getConnection()->lastInsertId();
    }

    public function actualizar(int $id, int $perId, int $ceId, float $costo, string $fecha, string $estado): void
    {
        $this->ejecutar(
            'UPDATE INSCRIPCION SET per_id = ?, ce_id = ?, ins_costo = ?, ins_fecha = ?, ins_estado = ? WHERE ins_id = ?',
            [$perId, $ceId, $costo, $fecha, $estado, $id]
        );
    }

    public function eliminar(int $id): int
    {
        return $this->ejecutar('DELETE FROM INSCRIPCION WHERE ins_id = ?', [$id])->rowCount();
    }
}
