<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiado\InformacionColegiado;

use PortalIntranet\Repositories\BaseRepository;

/** Datos generales DEL COLEGIADO (registro real en COLEGIADO). Migrado desde api/gestion_colegiado/datos_generales.php. */
final class ColegiadoRepository extends BaseRepository
{
    private const SELECT_COLEGIADO = '
        c.col_id, c.per_id, c.col_nro_registro_cpp, c.col_estciv, c.col_nro_hijos_depend,
        c.col_seguro, c.aseg_id, c.col_tipo_cobertura, c.cat_id, c.esthab_id,
        c.col_fecha_vencimiento_habilidad, c.col_fecha_vigencia, c.col_fecha_registro, c.ga_id, c.sl_id,
        p.per_nro_dociden, p.per_ape_paterno, p.per_ape_materno, p.per_nombres, p.per_razon_social,
        td.tipo_dociden_abreviatura,
        cat.cat_nombre, eh.esthab_nombre, ga.ga_nombre, sl.sl_nombre, aseg.aseg_nombre
    ';

    private const FROM_COLEGIADO = '
        FROM COLEGIADO c
        LEFT JOIN PERSONA p ON p.per_id = c.per_id
        LEFT JOIN TIPO_DOC_IDENTIDAD td ON td.tipo_dociden_id = p.tipo_dociden_id
        LEFT JOIN CATEGORIA cat ON cat.cat_id = c.cat_id
        LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
        LEFT JOIN GRADO_ACADEMICO ga ON ga.ga_id = c.ga_id
        LEFT JOIN SITUACION_LABORAL sl ON sl.sl_id = c.sl_id
        LEFT JOIN ASEGURADORA aseg ON aseg.aseg_id = c.aseg_id
    ';

    /** Tablas que referencian COLEGIADO.col_id, con su etiqueta singular/plural explícita para el mensaje de bloqueo al eliminar. */
    public const TABLAS_RELACIONADAS = [
        'asistencia_asamblea' => ['asistencia a asamblea', 'asistencias a asamblea'],
        'consejo_directivo' => ['cargo en el consejo directivo', 'cargos en el consejo directivo'],
        'familiar' => ['familiar registrado', 'familiares registrados'],
        'formacion_profesional' => ['formación profesional', 'formaciones profesionales'],
        'galeria_decano' => ['registro en la galería de decanos', 'registros en la galería de decanos'],
        'informacion_laboral' => ['información laboral', 'informaciones laborales'],
        'publicacion_campo_valor' => ['publicación asociada', 'publicaciones asociadas'],
        'requisito_colegiado' => ['requisito de expediente', 'requisitos de expediente'],
        'sancion' => ['sanción', 'sanciones'],
        'tramite_colegiatura' => ['trámite de colegiatura', 'trámites de colegiatura'],
        'traslado_adscripcion' => ['traslado de adscripción', 'traslados de adscripción'],
    ];

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar('SELECT ' . self::SELECT_COLEGIADO . ' ' . self::FROM_COLEGIADO . ' ORDER BY p.per_ape_paterno ASC, p.per_ape_materno ASC, p.per_nombres ASC');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $colId): ?array
    {
        return $this->consultarUna('SELECT ' . self::SELECT_COLEGIADO . ' ' . self::FROM_COLEGIADO . ' WHERE c.col_id = ? LIMIT 1', [$colId]);
    }

    /** @return array<int,array<string,mixed>> */
    public function listarCategorias(): array
    {
        return $this->consultar('SELECT cat_id, cat_nombre FROM CATEGORIA WHERE cat_estado = 1 ORDER BY cat_nombre ASC');
    }

    /** @return array<int,array<string,mixed>> */
    public function listarEstadosHabilitacion(): array
    {
        return $this->consultar('SELECT esthab_id, esthab_nombre FROM ESTADO_HABILITACION ORDER BY esthab_id ASC');
    }

    /** @return array<int,array<string,mixed>> */
    public function listarGradosAcademicos(): array
    {
        return $this->consultar('SELECT ga_id, ga_nombre FROM GRADO_ACADEMICO WHERE ga_estado = 1 ORDER BY ga_nombre ASC');
    }

    /** @return array<int,array<string,mixed>> */
    public function listarSituacionesLaborales(): array
    {
        return $this->consultar('SELECT sl_id, sl_nombre FROM SITUACION_LABORAL WHERE sl_estado = 1 ORDER BY sl_nombre ASC');
    }

    /** @return array<int,array<string,mixed>> */
    public function listarAseguradoras(): array
    {
        return $this->consultar('SELECT aseg_id, aseg_nombre FROM ASEGURADORA WHERE aseg_estado = 1 ORDER BY aseg_nombre ASC');
    }

    /** Solo personas que todavía NO son colegiado -- evita crear 2 registros COLEGIADO para la misma persona. @return array<int,array<string,mixed>> */
    public function listarPersonasDisponibles(): array
    {
        return $this->consultar("
            SELECT p.per_id, p.per_nro_dociden, p.per_ape_paterno, p.per_ape_materno, p.per_nombres, p.per_razon_social,
                   td.tipo_dociden_abreviatura
            FROM PERSONA p
            LEFT JOIN TIPO_DOC_IDENTIDAD td ON td.tipo_dociden_id = p.tipo_dociden_id
            WHERE NOT EXISTS (SELECT 1 FROM COLEGIADO c WHERE c.per_id = p.per_id)
            ORDER BY p.per_ape_paterno ASC, p.per_ape_materno ASC, p.per_nombres ASC
        ");
    }

    public function existePersona(int $perId): bool
    {
        return $this->consultarUna('SELECT per_id FROM PERSONA WHERE per_id = ? LIMIT 1', [$perId]) !== null;
    }

    public function existeColegiadoPorPersona(int $perId): bool
    {
        return $this->consultarUna('SELECT col_id FROM COLEGIADO WHERE per_id = ? LIMIT 1', [$perId]) !== null;
    }

    public function existeDuplicadoNumeroRegistro(string $numRegistro, ?int $colIdActual): bool
    {
        $sql = 'SELECT col_id FROM COLEGIADO WHERE LOWER(TRIM(col_nro_registro_cpp)) = LOWER(?)' . ($colIdActual !== null ? ' AND col_id <> ?' : '') . ' LIMIT 1';
        $params = $colIdActual !== null ? [$numRegistro, $colIdActual] : [$numRegistro];

        return $this->consultarUna($sql, $params) !== null;
    }

    public function existeCategoria(int $catId): bool
    {
        return $this->consultarUna('SELECT cat_id FROM CATEGORIA WHERE cat_id = ? LIMIT 1', [$catId]) !== null;
    }

    public function existeEstadoHabilitacion(int $esthabId): bool
    {
        return $this->consultarUna('SELECT esthab_id FROM ESTADO_HABILITACION WHERE esthab_id = ? LIMIT 1', [$esthabId]) !== null;
    }

    public function existeGradoAcademico(int $gaId): bool
    {
        return $this->consultarUna('SELECT ga_id FROM GRADO_ACADEMICO WHERE ga_id = ? LIMIT 1', [$gaId]) !== null;
    }

    public function existeSituacionLaboral(int $slId): bool
    {
        return $this->consultarUna('SELECT sl_id FROM SITUACION_LABORAL WHERE sl_id = ? LIMIT 1', [$slId]) !== null;
    }

    public function existeAseguradora(int $asegId): bool
    {
        return $this->consultarUna('SELECT aseg_id FROM ASEGURADORA WHERE aseg_id = ? LIMIT 1', [$asegId]) !== null;
    }

    /** @param array<string,mixed> $datos */
    public function crear(array $datos): int
    {
        $this->ejecutar('
            INSERT INTO COLEGIADO (
                per_id, col_nro_registro_cpp, col_estciv, col_nro_hijos_depend,
                col_seguro, aseg_id, col_tipo_cobertura, cat_id, esthab_id,
                col_fecha_vencimiento_habilidad, col_fecha_vigencia, col_fecha_registro, ga_id, sl_id
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ', [
            $datos['per_id'], $datos['col_nro_registro_cpp'], $datos['col_estciv'], $datos['col_nro_hijos_depend'],
            $datos['col_seguro'], $datos['aseg_id'], $datos['col_tipo_cobertura'], $datos['cat_id'], $datos['esthab_id'],
            $datos['col_fecha_vencimiento_habilidad'], $datos['col_fecha_vigencia'], $datos['col_fecha_registro'], $datos['ga_id'], $datos['sl_id'],
        ]);

        return (int) $this->getConnection()->lastInsertId();
    }

    /** @param array<string,mixed> $datos */
    public function actualizar(int $colId, array $datos): void
    {
        $this->ejecutar('
            UPDATE COLEGIADO SET
                col_nro_registro_cpp = ?, col_estciv = ?, col_nro_hijos_depend = ?,
                col_seguro = ?, aseg_id = ?, col_tipo_cobertura = ?, cat_id = ?, esthab_id = ?,
                col_fecha_vencimiento_habilidad = ?, col_fecha_vigencia = ?, col_fecha_registro = ?, ga_id = ?, sl_id = ?
            WHERE col_id = ?
        ', [
            $datos['col_nro_registro_cpp'], $datos['col_estciv'], $datos['col_nro_hijos_depend'],
            $datos['col_seguro'], $datos['aseg_id'], $datos['col_tipo_cobertura'], $datos['cat_id'], $datos['esthab_id'],
            $datos['col_fecha_vencimiento_habilidad'], $datos['col_fecha_vigencia'], $datos['col_fecha_registro'], $datos['ga_id'], $datos['sl_id'],
            $colId,
        ]);
    }

    /** Derecho de renovación del carné del año en curso (Parámetros económicos); null si no hay tarifa cargada o la tabla no existe. */
    public function tarifaCarneDelAnio(): ?float
    {
        try {
            $fila = $this->consultarUna('SELECT pe_carne FROM parametro_economico WHERE pe_anio = ? LIMIT 1', [(int) date('Y')]);
        } catch (\Throwable) {
            return null;
        }

        return $fila !== null && $fila['pe_carne'] !== null && (float) $fila['pe_carne'] > 0 ? (float) $fila['pe_carne'] : null;
    }

    /** Genera la deuda del derecho de carné (concepto COL-DER-CARN). Devuelve su id, o null si ya existía una con esa descripción o falta el concepto. */
    public function crearDeudaCarne(int $colId, float $monto, string $descripcion): ?int
    {
        $concepto = $this->consultarUna("SELECT conc_id FROM CONCEPTO_COBRO WHERE conc_codigo = 'COL-DER-CARN' AND conc_estado = 1 LIMIT 1");
        $colegiado = $this->consultarUna('SELECT per_id FROM COLEGIADO WHERE col_id = ? LIMIT 1', [$colId]);

        if ($concepto === null || $colegiado === null) {
            return null;
        }

        $yaExiste = $this->consultarUna('SELECT 1 FROM DEUDA WHERE per_id = ? AND conc_id = ? AND deu_descripcion = ? LIMIT 1', [$colegiado['per_id'], $concepto['conc_id'], $descripcion]);
        if ($yaExiste !== null) {
            return null;
        }

        $this->ejecutar(
            'INSERT INTO DEUDA (per_id, conc_id, ins_id, deu_descripcion, deu_monto_original, deu_saldo, deu_fecha_generacion, deu_fecha_vencimiento, deu_estado_deudor)
             VALUES (?, ?, NULL, ?, ?, ?, NOW(), NOW(), 1)',
            [$colegiado['per_id'], $concepto['conc_id'], $descripcion, $monto, $monto]
        );

        return (int) $this->getConnection()->lastInsertId();
    }

    public function actualizarVigenciaCarne(int $colId, string $fecha): void
    {
        $this->ejecutar('UPDATE COLEGIADO SET col_fecha_vigencia = ? WHERE col_id = ?', [$fecha, $colId]);
    }

    /** @return array<string,int> etiqueta => cantidad, solo tablas con relaciones encontradas */
    public function contarRelacionesPorTabla(int $colId): array
    {
        $encontradas = [];

        foreach (self::TABLAS_RELACIONADAS as $tabla => [$singular, $plural]) {
            $cantidad = $this->contarRelaciones($tabla, 'col_id', $colId);

            if ($cantidad > 0) {
                $encontradas[$cantidad === 1 ? $singular : $plural] = $cantidad;
            }
        }

        return $encontradas;
    }

    public function eliminar(int $colId): void
    {
        $this->ejecutar('DELETE FROM COLEGIADO WHERE col_id = ?', [$colId]);
    }
}
