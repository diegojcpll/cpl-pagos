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
                mp.estado, mp.observacion
            FROM MESA_PARTES mp
            ORDER BY mp.mesa_parte_id DESC
        ');
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna('SELECT mesa_parte_id, rutas_pdf FROM MESA_PARTES WHERE mesa_parte_id = ?', [$id]);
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
