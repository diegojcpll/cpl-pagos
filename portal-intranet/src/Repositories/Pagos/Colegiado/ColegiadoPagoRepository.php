<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos\Colegiado;

use PortalIntranet\Shared\Repository;

/**
 * Vista de solo lectura de COLEGIADO para "Gestionar pagos del
 * colegiado" -- DEUDA y PAGO cuelgan de PERSONA.per_id, no de
 * COLEGIADO.col_id directamente, así que aquí solo se resuelve
 * COLEGIADO -> PERSONA y se agrega el resumen de deuda.
 */
final class ColegiadoPagoRepository extends Repository
{
    /** @return array<int,array<string,mixed>> */
    public function listarConResumenDeuda(): array
    {
        return $this->consultar('
            SELECT
                c.col_id, c.col_nro_registro_cpp, c.per_id,
                p.per_ape_paterno, p.per_ape_materno, p.per_nombres,
                COUNT(DISTINCT CASE WHEN d.deu_saldo > 0 THEN d.deu_id END) AS deudas_pendientes,
                COALESCE(SUM(CASE WHEN d.deu_saldo > 0 THEN d.deu_saldo END), 0) AS saldo_pendiente
            FROM COLEGIADO c
            INNER JOIN PERSONA p ON p.per_id = c.per_id
            LEFT JOIN DEUDA d ON d.per_id = c.per_id
            GROUP BY c.col_id, c.col_nro_registro_cpp, c.per_id, p.per_ape_paterno, p.per_ape_materno, p.per_nombres
            ORDER BY c.col_nro_registro_cpp ASC, p.per_ape_paterno ASC
        ');
    }

    /**
     * Para "Recalcular habilitación" y "Moras y multas": cuotas vencidas sin pagar por colegiado.
     * Reglamento Art. 69: la mora se cuenta solo con las CUOTAS ORDINARIAS (multas, constancias, cursos y demás
     * deudas no inhabilitan). El saldo vencido sí suma todo lo que debe y ya venció.
     */
    public function listarConMorosidad(): array
    {
        return $this->consultar("
            SELECT
                c.col_id, c.col_nro_registro_cpp, c.per_id, c.esthab_id, eh.esthab_nombre,
                p.per_ape_paterno, p.per_ape_materno, p.per_nombres,
                COUNT(DISTINCT CASE WHEN cc.conc_codigo = 'COL-CUO-ORDI' AND d.deu_saldo > 0 AND d.deu_fecha_vencimiento < CURDATE() THEN d.deu_id END) AS cuotas_vencidas,
                COALESCE(SUM(CASE WHEN d.deu_saldo > 0 AND d.deu_fecha_vencimiento < CURDATE() THEN d.deu_saldo END), 0) AS saldo_vencido,
                COALESCE(MAX(cc.conc_codigo = 'MULTA-MORA' AND d.deu_saldo > 0), 0) AS multa_pendiente
            FROM COLEGIADO c
            INNER JOIN PERSONA p ON p.per_id = c.per_id
            LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
            LEFT JOIN DEUDA d ON d.per_id = c.per_id
            LEFT JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
            WHERE c.col_id = (SELECT MIN(c2.col_id) FROM COLEGIADO c2 WHERE c2.per_id = c.per_id)
              AND COALESCE(c.cat_id, 0) <> 3
              AND COALESCE(c.esthab_id, 0) NOT IN (SELECT esthab_id FROM ESTADO_HABILITACION WHERE esthab_abreviatura IN ('TRL', 'RET'))
            GROUP BY c.col_id, c.col_nro_registro_cpp, c.per_id, c.esthab_id, eh.esthab_nombre,
                     p.per_ape_paterno, p.per_ape_materno, p.per_nombres
            ORDER BY cuotas_vencidas DESC, p.per_ape_paterno ASC
        ");
    }

    /** Deudas con saldo y fecha de vencimiento ya pasada, de la más antigua a la más reciente. */
    public function deudasVencidas(int $perId): array
    {
        return $this->consultar(
            'SELECT d.deu_id, d.deu_descripcion, d.deu_monto_original, d.deu_saldo,
                    DATE(d.deu_fecha_vencimiento) AS vencimiento,
                    DATEDIFF(CURDATE(), d.deu_fecha_vencimiento) AS dias_atraso,
                    cc.conc_codigo, cc.conc_nombre
               FROM DEUDA d
               LEFT JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
              WHERE d.per_id = ? AND d.deu_saldo > 0 AND d.deu_fecha_vencimiento < CURDATE()
              ORDER BY d.deu_fecha_vencimiento ASC, d.deu_id ASC',
            [$perId]
        );
    }

    /**
     * col_id con una sanción vigente que inhabilita (Suspensión o Expulsión,
     * ver api/gestion_colegiado/sanciones.php). Ese estado lo decide el
     * módulo de sanciones: la mora no debe pisarlo. Si la tabla SANCION
     * no existe en esta base, devuelve [] en vez de fallar.
     *
     * @return array<int,true>
     */
    public function colegiadosConSancionVigente(): array
    {
        $existe = $this->consultarUna(
            "SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND LOWER(TABLE_NAME) = 'sancion' LIMIT 1"
        );
        if ($existe === null) {
            return [];
        }

        $ids = [];
        foreach ($this->consultar("SELECT DISTINCT col_id FROM SANCION WHERE sanc_estado = 1 AND sanc_tipo IN ('Suspensión', 'Expulsión')") as $f) {
            $ids[(int) $f['col_id']] = true;
        }

        return $ids;
    }

    /** @return array<int,string> esthab_id => nombre */
    public function nombresEstadoHabilitacion(): array
    {
        $nombres = [];
        foreach ($this->consultar('SELECT esthab_id, esthab_nombre FROM ESTADO_HABILITACION') as $f) {
            $nombres[(int) $f['esthab_id']] = trim((string) $f['esthab_nombre']);
        }

        return $nombres;
    }

    public function actualizarHabilitacion(int $colId, int $esthabId): void
    {
        // La mora deja su propio registro en la bitácora (MoraService), por eso aquí no se duplica.
        \PortalIntranet\Services\Colegiatura\HabilitacionColegiado::cambiar($this->pdo, $colId, $esthabId, 'Mora', '', false);
    }

    /** Cuántas multas por mora (CONCEPTO_COBRO.conc_codigo = 'MULTA-MORA') ya tiene generadas este colegiado. */
    public function contarMultasGeneradas(int $perId): int
    {
        $fila = $this->consultarUna(
            "SELECT COUNT(*) AS n FROM DEUDA d
               JOIN CONCEPTO_COBRO cc ON cc.conc_id = d.conc_id
              WHERE d.per_id = ? AND cc.conc_codigo = 'MULTA-MORA'",
            [$perId]
        );

        return (int) ($fila['n'] ?? 0);
    }
}
