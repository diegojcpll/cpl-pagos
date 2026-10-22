<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiatura\Traslados;

use PortalIntranet\Repositories\BaseRepository;

/**
 * Acceso a datos de TRASLADO_ADSCRIPCION (Estatuto/Reglamento Art. 49 a 52) y de las consultas que
 * alimentan la verificación del Art. 49 (cuotas, sanciones, deudas y estado del colegiado).
 */
final class TrasladoAdscripcionRepository extends BaseRepository
{
    /** Conceptos de cobro que son cuotas (Art. 49.a: «al día en sus aportes»). */
    private const CONCEPTOS_CUOTA = ['COL-CUO-ORDI', 'COL-CUO-EXTR'];

    private const COLUMNAS = '
        t.tas_id, t.tas_tipo, t.col_id,
        COALESCE(p.tipo_dociden_id, t.tas_tipo_dociden) AS tas_tipo_dociden, COALESCE(p.per_nro_dociden, t.tas_nro_dociden) AS tas_nro_dociden,
        COALESCE(p.per_ape_paterno, t.tas_ape_paterno) AS tas_ape_paterno, COALESCE(p.per_ape_materno, t.tas_ape_materno) AS tas_ape_materno,
        COALESCE(p.per_nombres, t.tas_nombres) AS tas_nombres, COALESCE(p.per_email, t.tas_email) AS tas_email,
        COALESCE(p.per_celular, t.tas_celular) AS tas_celular,
        t.tas_sede_origen, t.tas_sede_destino, t.tas_nro_registro_origen,
        t.tas_doc_expediente, t.tas_doc_constancia, t.tas_doc_diploma, t.tas_doc_dni,
        t.tas_doc_fotos, t.tas_doc_recibo, t.tas_doc_declaracion, t.tas_doc_ficha,
        t.tas_recibo_nro, t.tas_recibo_fecha, t.tas_costo, t.tas_pagos_adelantados,
        t.tas_estado, t.tas_motivo_rechazo, t.tas_fecha_solicitud, t.tas_fecha_aprobacion,
        t.tas_fecha_traslado, t.tas_fecha_aviso_nacional, t.usu_id, t.tas_creado,
        td.tipo_dociden_abreviatura
    ';

    /**
     * Los datos de la persona (nombre, documento, correo, celular) se leen de PERSONA cuando el traslado ya está enlazado a un
     * colegiado: así no quedan desactualizados si cambian. La copia guardada en el traslado solo se usa mientras la persona
     * todavía no existe en el sistema (traslado entrante sin completar).
     *
     * @return array<int,array<string,mixed>>
     */
    public function listar(): array
    {
        return $this->consultar('
            SELECT ' . self::COLUMNAS . '
            FROM traslado_adscripcion t
            LEFT JOIN COLEGIADO c ON c.col_id = t.col_id
            LEFT JOIN PERSONA p ON p.per_id = c.per_id
            LEFT JOIN TIPO_DOC_IDENTIDAD td ON td.tipo_dociden_id = COALESCE(p.tipo_dociden_id, t.tas_tipo_dociden)
            ORDER BY t.tas_id DESC
        ');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna('
            SELECT ' . self::COLUMNAS . '
            FROM traslado_adscripcion t
            LEFT JOIN COLEGIADO c ON c.col_id = t.col_id
            LEFT JOIN PERSONA p ON p.per_id = c.per_id
            LEFT JOIN TIPO_DOC_IDENTIDAD td ON td.tipo_dociden_id = COALESCE(p.tipo_dociden_id, t.tas_tipo_dociden)
            WHERE t.tas_id = ?
            LIMIT 1
        ', [$id]);
    }

    /** @param array<string,mixed> $d */
    public function crear(array $d): int
    {
        $this->ejecutar('
            INSERT INTO traslado_adscripcion (
                tas_tipo, col_id, tas_tipo_dociden, tas_nro_dociden, tas_ape_paterno, tas_ape_materno, tas_nombres,
                tas_email, tas_celular, tas_sede_origen, tas_sede_destino, tas_nro_registro_origen,
                tas_doc_expediente, tas_doc_constancia, tas_doc_diploma, tas_doc_dni, tas_doc_fotos,
                tas_doc_recibo, tas_doc_declaracion, tas_doc_ficha, tas_recibo_nro, tas_recibo_fecha,
                tas_costo, tas_pagos_adelantados, tas_estado, tas_fecha_solicitud, usu_id
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, \'Solicitado\', ?, ?)
        ', [
            $d['tas_tipo'], $d['col_id'], $d['tas_tipo_dociden'], $d['tas_nro_dociden'], $d['tas_ape_paterno'],
            $d['tas_ape_materno'], $d['tas_nombres'], $d['tas_email'], $d['tas_celular'], $d['tas_sede_origen'],
            $d['tas_sede_destino'], $d['tas_nro_registro_origen'],
            $d['tas_doc_expediente'], $d['tas_doc_constancia'], $d['tas_doc_diploma'], $d['tas_doc_dni'], $d['tas_doc_fotos'],
            $d['tas_doc_recibo'], $d['tas_doc_declaracion'], $d['tas_doc_ficha'], $d['tas_recibo_nro'], $d['tas_recibo_fecha'],
            $d['tas_costo'], $d['tas_pagos_adelantados'], $d['tas_fecha_solicitud'], $d['usu_id'],
        ]);

        return (int) $this->getConnection()->lastInsertId();
    }

    /** @param array<string,mixed> $d */
    public function actualizar(int $id, array $d): void
    {
        $this->ejecutar('
            UPDATE traslado_adscripcion SET
                col_id = ?, tas_tipo_dociden = ?, tas_nro_dociden = ?, tas_ape_paterno = ?, tas_ape_materno = ?,
                tas_nombres = ?, tas_email = ?, tas_celular = ?, tas_sede_origen = ?, tas_sede_destino = ?,
                tas_nro_registro_origen = ?, tas_doc_expediente = ?, tas_doc_constancia = ?, tas_doc_diploma = ?,
                tas_doc_dni = ?, tas_doc_fotos = ?, tas_doc_recibo = ?, tas_doc_declaracion = ?, tas_doc_ficha = ?,
                tas_recibo_nro = ?, tas_recibo_fecha = ?, tas_costo = ?, tas_pagos_adelantados = ?
            WHERE tas_id = ?
        ', [
            $d['col_id'], $d['tas_tipo_dociden'], $d['tas_nro_dociden'], $d['tas_ape_paterno'], $d['tas_ape_materno'],
            $d['tas_nombres'], $d['tas_email'], $d['tas_celular'], $d['tas_sede_origen'], $d['tas_sede_destino'],
            $d['tas_nro_registro_origen'], $d['tas_doc_expediente'], $d['tas_doc_constancia'], $d['tas_doc_diploma'],
            $d['tas_doc_dni'], $d['tas_doc_fotos'], $d['tas_doc_recibo'], $d['tas_doc_declaracion'], $d['tas_doc_ficha'],
            $d['tas_recibo_nro'], $d['tas_recibo_fecha'], $d['tas_costo'], $d['tas_pagos_adelantados'],
            $id,
        ]);
    }

    public function aprobar(int $id, string $fecha): void
    {
        $this->ejecutar('UPDATE traslado_adscripcion SET tas_estado = \'Aprobado\', tas_fecha_aprobacion = ? WHERE tas_id = ?', [$fecha, $id]);
    }

    public function rechazar(int $id, string $motivo): void
    {
        $this->ejecutar('UPDATE traslado_adscripcion SET tas_estado = \'Rechazado\', tas_motivo_rechazo = ? WHERE tas_id = ?', [$motivo, $id]);
    }

    public function completar(int $id, string $fecha, ?int $colId): void
    {
        $this->ejecutar(
            'UPDATE traslado_adscripcion SET tas_estado = \'Completado\', tas_fecha_traslado = ?, col_id = COALESCE(?, col_id) WHERE tas_id = ?',
            [$fecha, $colId, $id]
        );
    }

    public function registrarAvisoNacional(int $id, string $fecha): void
    {
        $this->ejecutar('UPDATE traslado_adscripcion SET tas_fecha_aviso_nacional = ? WHERE tas_id = ?', [$fecha, $id]);
    }

    public function eliminar(int $id): void
    {
        $this->ejecutar('DELETE FROM traslado_adscripcion WHERE tas_id = ?', [$id]);
    }

    // ------------------------------------------------------------------ colegiado (saliente)

    /** @return array<string,mixed>|null */
    public function buscarColegiado(int $colId): ?array
    {
        return $this->consultarUna('
            SELECT c.col_id, c.per_id, c.cat_id, c.col_nro_registro_cpp, c.esthab_id, eh.esthab_abreviatura, eh.esthab_nombre,
                   p.tipo_dociden_id, p.per_nro_dociden, p.per_ape_paterno, p.per_ape_materno, p.per_nombres,
                   p.per_email, p.per_celular
            FROM COLEGIADO c
            INNER JOIN PERSONA p ON p.per_id = c.per_id
            LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
            WHERE c.col_id = ?
            LIMIT 1
        ', [$colId]);
    }

    /**
     * Colegiados que pueden pedir traslado: se excluyen los honorarios (no tienen registro, Art. 15) y los
     * que ya figuran como trasladados.
     *
     * @return array<int,array<string,mixed>>
     */
    public function listarColegiadosElegibles(): array
    {
        return $this->consultar('
            SELECT c.col_id, c.col_nro_registro_cpp, p.per_nro_dociden, p.per_ape_paterno, p.per_ape_materno, p.per_nombres
            FROM COLEGIADO c
            INNER JOIN PERSONA p ON p.per_id = c.per_id
            LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
            WHERE COALESCE(c.cat_id, 0) <> 3
              AND (eh.esthab_abreviatura IS NULL OR eh.esthab_abreviatura NOT IN (\'TRL\', \'RET\'))
            ORDER BY p.per_ape_paterno ASC, p.per_ape_materno ASC, p.per_nombres ASC
        ');
    }

    /** Traslado en curso (Solicitado o Aprobado) del colegiado, distinto de $excluirId. */
    public function existeTrasladoEnCurso(int $colId, int $excluirId = 0): bool
    {
        return $this->consultarUna(
            'SELECT tas_id FROM traslado_adscripcion WHERE col_id = ? AND tas_estado IN (\'Solicitado\', \'Aprobado\') AND tas_id <> ? LIMIT 1',
            [$colId, $excluirId]
        ) !== null;
    }

    // ------------------------------------------------------------------ Art. 49: verificaciones

    /** Cuotas ordinarias/extraordinarias vencidas sin pagar (Art. 49.a). */
    public function contarCuotasVencidas(int $colId): int
    {
        $marcas = implode(',', array_fill(0, count(self::CONCEPTOS_CUOTA), '?'));
        $fila = $this->consultarUna(
            'SELECT COUNT(*) AS total
               FROM DEUDA d
               INNER JOIN COLEGIADO c ON c.per_id = d.per_id
               INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
              WHERE c.col_id = ? AND d.deu_saldo > 0 AND d.deu_fecha_vencimiento < CURDATE()
                AND cc.conc_codigo IN (' . $marcas . ')',
            array_merge([$colId], self::CONCEPTOS_CUOTA)
        );

        return (int) ($fila['total'] ?? 0);
    }

    /** Multas y otros pagos pendientes, distintos de las cuotas (Art. 49.c). */
    public function contarOtrasDeudas(int $colId): int
    {
        $marcas = implode(',', array_fill(0, count(self::CONCEPTOS_CUOTA), '?'));
        $fila = $this->consultarUna(
            'SELECT COUNT(*) AS total
               FROM DEUDA d
               INNER JOIN COLEGIADO c ON c.per_id = d.per_id
               INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
              WHERE c.col_id = ? AND d.deu_saldo > 0
                AND cc.conc_codigo NOT IN (' . $marcas . ')',
            array_merge([$colId], self::CONCEPTOS_CUOTA)
        );

        return (int) ($fila['total'] ?? 0);
    }

    /**
     * Pagos adelantados (Art. 52): lo ya pagado de cuotas cuyo vencimiento es posterior a hoy.
     *
     * @return array{monto:float,cuotas:int}
     */
    public function pagosAdelantados(int $colId): array
    {
        $marcas = implode(',', array_fill(0, count(self::CONCEPTOS_CUOTA), '?'));
        $fila = $this->consultarUna(
            'SELECT COUNT(*) AS cuotas, COALESCE(SUM(d.deu_monto_original - d.deu_saldo), 0) AS monto
               FROM DEUDA d
               INNER JOIN COLEGIADO c ON c.per_id = d.per_id
               INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
              WHERE c.col_id = ? AND d.deu_fecha_vencimiento > CURDATE()
                AND d.deu_monto_original > d.deu_saldo
                AND cc.conc_codigo IN (' . $marcas . ')',
            array_merge([$colId], self::CONCEPTOS_CUOTA)
        );

        return ['monto' => round((float) ($fila['monto'] ?? 0), 2), 'cuotas' => (int) ($fila['cuotas'] ?? 0)];
    }

    /** Sanciones del Tribunal de Honor registradas al colegiado, de cualquier fecha (Art. 49.b). */
    public function contarSanciones(int $colId): int
    {
        $fila = $this->consultarUna('SELECT COUNT(*) AS total FROM SANCION WHERE col_id = ?', [$colId]);

        return (int) ($fila['total'] ?? 0);
    }

    // ------------------------------------------------------------------ catálogos y entrante

    /** @return array<int,string> departamentos del Perú (sedes de los Consejos Departamentales) */
    public function listarSedes(): array
    {
        $filas = $this->consultar('SELECT DISTINCT ubigeo_dep FROM UBIGEO WHERE ubigeo_dep IS NOT NULL AND ubigeo_dep <> \'\' ORDER BY ubigeo_dep ASC');

        return array_map(static fn (array $f): string => (string) $f['ubigeo_dep'], $filas);
    }

    /** @return array<int,array<string,mixed>> */
    public function listarTiposDocumento(): array
    {
        return $this->consultar('SELECT tipo_dociden_id, tipo_dociden_abreviatura FROM TIPO_DOC_IDENTIDAD ORDER BY tipo_dociden_abreviatura ASC');
    }

    public function idEstadoHabilitacionPorAbreviatura(string $abreviatura): ?int
    {
        $fila = $this->consultarUna('SELECT esthab_id FROM ESTADO_HABILITACION WHERE esthab_abreviatura = ? LIMIT 1', [$abreviatura]);

        return $fila !== null ? (int) $fila['esthab_id'] : null;
    }

    public function actualizarEstadoColegiado(int $colId, int $esthabId): void
    {
        \PortalIntranet\Services\Colegiatura\HabilitacionColegiado::cambiar($this->getConnection(), $colId, $esthabId, 'Traslado completado');
    }

    public function existePersonaConDocumento(string $tipoDociden, string $nroDociden): bool
    {
        return $this->consultarUna('SELECT per_id FROM PERSONA WHERE tipo_dociden_id = ? AND per_nro_dociden = ? LIMIT 1', [$tipoDociden, $nroDociden]) !== null;
    }

    /**
     * Persona ya registrada con ese documento (por ejemplo desde Pagos, como deudor), y si ya es colegiada.
     *
     * @return array{per_id:int,col_id:?int,col_nro_registro_cpp:?string}|null
     */
    public function personaPorDocumento(string $tipoDociden, string $nroDociden): ?array
    {
        $f = $this->consultarUna(
            'SELECT p.per_id, c.col_id, c.col_nro_registro_cpp
               FROM PERSONA p
               LEFT JOIN COLEGIADO c ON c.per_id = p.per_id
              WHERE p.tipo_dociden_id = ? AND p.per_nro_dociden = ?
              ORDER BY c.col_id IS NULL, p.per_id
              LIMIT 1',
            [$tipoDociden, $nroDociden]
        );

        return $f === null ? null : [
            'per_id' => (int) $f['per_id'],
            'col_id' => $f['col_id'] !== null ? (int) $f['col_id'] : null,
            'col_nro_registro_cpp' => $f['col_nro_registro_cpp'] !== null ? (string) $f['col_nro_registro_cpp'] : null,
        ];
    }

    public function existeNumeroRegistro(string $numero): bool
    {
        return $this->consultarUna('SELECT col_id FROM COLEGIADO WHERE col_nro_registro_cpp = ? LIMIT 1', [$numero]) !== null;
    }

    /** @param array<string,mixed> $d */
    public function crearPersonaEntrante(array $d): int
    {
        $this->ejecutar('
            INSERT INTO PERSONA (tipo_dociden_id, per_nro_dociden, per_ape_paterno, per_ape_materno, per_nombres,
                                 nac_nombre, per_celular, per_email, per_estado)
            VALUES (?, ?, ?, ?, ?, \'Perú\', ?, ?, 1)
        ', [$d['tipo'], $d['nro'], $d['ape_paterno'], $d['ape_materno'], $d['nombres'], $d['celular'], $d['email']]);

        return (int) $this->getConnection()->lastInsertId();
    }

    public function crearColegiadoEntrante(int $perId, string $nroRegistro, int $esthabId, string $fecha): int
    {
        $this->ejecutar('
            INSERT INTO COLEGIADO (per_id, col_nro_registro_cpp, cat_id, esthab_id, col_fecha_registro, aseg_id, ga_id, sl_id)
            VALUES (?, ?, 1, ?, ?, NULL, NULL, NULL)
        ', [$perId, $nroRegistro, $esthabId, $fecha]);

        return (int) $this->getConnection()->lastInsertId();
    }
}
