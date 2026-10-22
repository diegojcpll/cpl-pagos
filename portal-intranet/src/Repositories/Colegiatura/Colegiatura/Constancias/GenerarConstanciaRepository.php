<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiatura\Constancias;

use PortalIntranet\Repositories\BaseRepository;

/** Migrado desde api/gestion_colegiado/generar_constancias.php. */
final class GenerarConstanciaRepository extends BaseRepository
{
    /** Mismo filtro que config_constancias.php -- replica el enrutamiento por nombre de constancia_pdf.php. */
    private const FILTRO_TIPOS_CONSTANCIA = "
        LOWER(tit_nombre) LIKE '%habilidad%'
        OR LOWER(tit_nombre) LIKE '%certificado%'
        OR LOWER(tit_nombre) LIKE '%adeudo%'
    ";

    /** @return array<int,array<string,mixed>> Colegiados con su acceso al portal y habilitación. */
    public function listarColegiados(): array
    {
        return $this->consultar('
            SELECT
                c.col_id, c.col_nro_registro_cpp,
                p.per_ape_paterno, p.per_ape_materno, p.per_nombres,
                eh.esthab_nombre,
                u.usu_id
            FROM COLEGIADO c
            INNER JOIN PERSONA p ON c.per_id = p.per_id
            LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
            LEFT JOIN usuario u ON u.per_id = c.per_id
            ORDER BY c.col_nro_registro_cpp ASC, p.per_ape_paterno ASC
        ');
    }

    /** @return array<int,array<string,mixed>> */
    public function listarTiposConstancia(): array
    {
        return $this->consultar('
            SELECT tit_id, tit_nombre, tit_monto
            FROM tipo_tramite
            WHERE (' . self::FILTRO_TIPOS_CONSTANCIA . ') AND tit_estado = 1
            ORDER BY tit_nombre ASC
        ');
    }

    /** @return array<string,mixed>|null */
    public function buscarColegiadoParaGenerar(int $colId): ?array
    {
        return $this->consultarUna('
            SELECT c.col_id, c.per_id, c.esthab_id, eh.esthab_abreviatura, u.usu_id,
                   p.per_nombres, p.per_ape_paterno, p.per_ape_materno
            FROM COLEGIADO c
            INNER JOIN PERSONA p ON c.per_id = p.per_id
            LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
            LEFT JOIN usuario u ON u.per_id = c.per_id
            WHERE c.col_id = ?
            LIMIT 1
        ', [$colId]);
    }

    /** Cuotas/deudas con saldo y fecha de vencimiento ya pasada (Estatuto Art. 45: sin deuda alguna). */
    public function contarDeudasVencidas(int $colId): int
    {
        $fila = $this->consultarUna('
            SELECT COUNT(*) AS total
            FROM DEUDA d
            INNER JOIN COLEGIADO c ON c.per_id = d.per_id
            WHERE c.col_id = ? AND d.deu_saldo > 0 AND d.deu_fecha_vencimiento < CURDATE()
        ', [$colId]);

        return (int) ($fila['total'] ?? 0);
    }

    /**
     * Reglamento Art. 48: ¿pagó el colegiado todas las cuotas mensuales del año calendario? Cuenta si las 12 cuotas del año
     * existen y ninguna tiene saldo (año completo pagado por adelantado).
     */
    public function pagoElAnioCompleto(int $colId, int $anio): bool
    {
        $fila = $this->consultarUna(
            "SELECT COUNT(*) AS cuotas, COALESCE(SUM(d.deu_saldo > 0), 0) AS con_saldo
               FROM DEUDA d
               INNER JOIN COLEGIADO c ON c.per_id = d.per_id
               INNER JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
              WHERE c.col_id = ? AND cc.conc_codigo = 'COL-CUO-ORDI' AND YEAR(d.deu_fecha_generacion) = ?",
            [$colId, $anio]
        );

        return (int) ($fila['cuotas'] ?? 0) >= 12 && (int) ($fila['con_saldo'] ?? 0) === 0;
    }

    /** ¿Ya se entregó a este colegiado la constancia gratuita del Art. 48 en el año? (queda marcada en el comentario del trámite) */
    public function constanciaGratuitaYaEntregada(int $colId, int $anio): bool
    {
        return $this->consultarUna(
            'SELECT 1 FROM tramite WHERE tra_comentarios LIKE ? LIMIT 1',
            ['%[ART48 col=' . $colId . ' anio=' . $anio . ']%']
        ) !== null;
    }

    /** Anota en el trámite el cobro hecho en Pagos (deuda, forma de pago y monto). */
    public function vincularCobro(int $traId, int $deuId, string $fpCodigo, float $monto, string $nota): void
    {
        $this->ejecutar(
            'UPDATE tramite SET deu_id = ?, fp_codigo = ?, tra_costo = ?, tra_comentarios = CONCAT(COALESCE(tra_comentarios, \'\'), ?) WHERE tra_id = ?',
            [$deuId, $fpCodigo, $monto, ' ' . $nota, $traId]
        );
    }

    /** Deshace un trámite recién creado cuando no se pudo registrar su cobro. */
    public function eliminarTramite(int $traId): void
    {
        $this->ejecutar('DELETE FROM tramite WHERE tra_id = ?', [$traId]);
    }

    /** @return array<string,mixed>|null */
    public function buscarTipoConstancia(int $titId): ?array
    {
        return $this->consultarUna('
            SELECT tit_id, tit_nombre, tit_monto FROM tipo_tramite
            WHERE tit_id = ? AND (' . self::FILTRO_TIPOS_CONSTANCIA . ') AND tit_estado = 1
            LIMIT 1
        ', [$titId]);
    }

    /** @param array<string,mixed> $datos */
    public function crearTramiteAprobado(array $datos): int
    {
        $this->ejecutar("
            INSERT INTO tramite (
                tra_usuario_id, tra_tipo_tramite_id, tra_titulo, tra_descripcion,
                tra_costo, tra_estado, tra_comentarios, tra_fecha_creacion, tra_fecha_actualizacion
            ) VALUES (?, ?, ?, ?, ?, 'Aprobados', ?, NOW(), NOW())
        ", [
            $datos['usu_id'], $datos['tit_id'], $datos['titulo'], $datos['descripcion'],
            $datos['monto'], $datos['comentario'],
        ]);

        return (int) $this->getConnection()->lastInsertId();
    }
}
