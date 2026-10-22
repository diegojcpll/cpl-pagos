<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\PortalWeb\GestionOperativa;

use PortalIntranet\Repositories\BaseRepository;

/** Acceso a datos de MESA_PARTES. Migrado desde api/mesa_partes.php. */
final class MesaPartesRepository extends BaseRepository
{
    /** @return array<int,array<string,mixed>> Filas sin fecha_limite todavía (backfill). */
    public function listarPendientesDeFechaLimite(): array
    {
        return $this->consultar('SELECT mesa_parte_id, fecha_registro FROM MESA_PARTES WHERE fecha_limite IS NULL');
    }

    public function establecerFechaLimite(int $id, string $fechaLimite): void
    {
        $this->ejecutar('UPDATE MESA_PARTES SET fecha_limite = ? WHERE mesa_parte_id = ?', [$fechaLimite, $id]);
    }

    /** Cierre automático por vencimiento de los 10 días hábiles de plazo. */
    public function cerrarPorVencimiento(): void
    {
        $this->ejecutar("
            UPDATE MESA_PARTES
            SET estado = 'Cerrado',
                observacion = 'Solicitud cerrada automáticamente por superar los 10 días hábiles establecidos.'
            WHERE estado IN ('Registrado', 'Observado', 'Derivado')
              AND fecha_limite < CURDATE()
        ");
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar('
            SELECT
                mp.mesa_parte_id, mp.per_tipo_persona, mp.tipo_dociden_abreviatura,
                mp.per_nro_dociden, mp.per_ape_paterno, mp.per_ape_materno,
                mp.per_nombres, mp.per_razon_social, mp.per_direccion,
                mp.per_telefono, mp.per_email, mp.asunto, mp.mensaje,
                mp.rutas_pdf, mp.fecha_registro, mp.fecha_limite,
                mp.estado, mp.observacion,
                cm.col_nro_registro_cpp AS colegiado_nro, eh.esthab_nombre AS colegiado_estado
            FROM MESA_PARTES mp
            LEFT JOIN (
                SELECT p.per_nro_dociden, td.tipo_dociden_abreviatura AS abrev, MIN(c.col_id) AS col_id
                  FROM PERSONA p
                  INNER JOIN TIPO_DOC_IDENTIDAD td ON td.tipo_dociden_id = p.tipo_dociden_id
                  INNER JOIN COLEGIADO c ON c.per_id = p.per_id
                 GROUP BY p.per_nro_dociden, td.tipo_dociden_abreviatura
            ) m ON m.per_nro_dociden = mp.per_nro_dociden AND m.abrev = mp.tipo_dociden_abreviatura
            LEFT JOIN COLEGIADO cm ON cm.col_id = m.col_id
            LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = cm.esthab_id
            ORDER BY mp.mesa_parte_id DESC
        ');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna('SELECT mesa_parte_id, rutas_pdf FROM MESA_PARTES WHERE mesa_parte_id = ?', [$id]);
    }

    /**
     * Fila con los datos necesarios para notificar por correo y enlazar con el
     * tramite de colegiatura (cuando la solicitud vino de ese formulario).
     *
     * @return array<string,mixed>|null
     */
    public function buscarCompleto(int $id): ?array
    {
        return $this->consultarUna(
            'SELECT mesa_parte_id, tra_id, per_email, per_nombres, per_ape_paterno, per_ape_materno,
                    per_razon_social, asunto, estado, rutas_pdf
             FROM MESA_PARTES WHERE mesa_parte_id = ?',
            [$id]
        );
    }

    /**
     * Devuelve el tc_id (expediente de colegiatura) asociado a un tra_id, o null.
     */
    public function obtenerTcIdPorTramite(int $traId): ?int
    {
        $fila = $this->consultarUna('SELECT tc_id FROM TRAMITE_COLEGIATURA WHERE tra_id = ? LIMIT 1', [$traId]);
        return $fila !== null ? (int) $fila['tc_id'] : null;
    }

    /** Registra una etapa de trazabilidad del expediente de colegiatura. */
    public function registrarEtapa(int $tcId, string $etapa, string $estado, string $responsable, string $accion, ?int $usuId): void
    {
        $this->ejecutar(
            'INSERT INTO tramite_colegiatura_etapa
                (tc_id, tce_etapa, tce_estado_etapa, tce_responsable, tce_accion, tce_fecha_hora, usu_id)
             VALUES (?, ?, ?, ?, ?, NOW(), ?)',
            [$tcId, $etapa, $estado, $responsable, $accion, $usuId]
        );
    }

    public function actualizarEstado(int $id, string $estado, string $observacion): void
    {
        $this->ejecutar('UPDATE MESA_PARTES SET estado = ?, observacion = ? WHERE mesa_parte_id = ?', [$estado, $observacion, $id]);
    }

    public function eliminar(int $id): int
    {
        return $this->ejecutar('DELETE FROM MESA_PARTES WHERE mesa_parte_id = ?', [$id])->rowCount();
    }
}
