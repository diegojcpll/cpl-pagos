<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\PortalWeb\GestionOperativa;

use PortalIntranet\Repositories\BaseRepository;

/** Acceso a datos de tipo_tramite. Migrado desde api/tipo_tramites.php. */
final class TipoTramiteRepository extends BaseRepository
{
    private const SELECT = 'SELECT tit_id, tit_grupo, tit_nombre, tit_monto, tit_activo, tit_estado, tit_fecha_creacion FROM tipo_tramite';

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar(self::SELECT . ' ORDER BY tit_id DESC');
    }

    /** Inflación anual cargada para el año en curso en Parámetros económicos; null si no hay (o la tabla no existe). */
    public function inflacionDelAnio(): ?float
    {
        try {
            $fila = $this->consultarUna('SELECT pe_inflacion FROM parametro_economico WHERE pe_anio = ? LIMIT 1', [(int) date('Y')]);
        } catch (\Throwable) {
            return null;
        }

        return $fila !== null && $fila['pe_inflacion'] !== null ? (float) $fila['pe_inflacion'] : null;
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna(self::SELECT . ' WHERE tit_id = ? LIMIT 1', [$id]);
    }

    public function crear(string $grupo, string $nombre, float $monto): int
    {
        $this->ejecutar(
            'INSERT INTO tipo_tramite (tit_grupo, tit_nombre, tit_monto, tit_activo, tit_estado) VALUES (?, ?, ?, 1, 1)',
            [$grupo, $nombre, $monto]
        );

        return (int) $this->getConnection()->lastInsertId();
    }

    public function actualizar(int $id, string $grupo, string $nombre, float $monto): void
    {
        $this->ejecutar('UPDATE tipo_tramite SET tit_grupo = ?, tit_nombre = ?, tit_monto = ? WHERE tit_id = ?', [$grupo, $nombre, $monto, $id]);
    }

    public function cambiarEstado(int $id, int $estado): void
    {
        // tit_activo se mantiene sincronizado con tit_estado: en este
        // esquema no existe una distinción real entre ambos (ver nota
        // de cabecera de api/tipo_tramites.php).
        $this->ejecutar('UPDATE tipo_tramite SET tit_estado = ?, tit_activo = ? WHERE tit_id = ?', [$estado, $estado, $id]);
    }

    public function eliminar(int $id): int
    {
        return $this->ejecutar('DELETE FROM tipo_tramite WHERE tit_id = ?', [$id])->rowCount();
    }

    /** tramite.tra_tipo_tramite_id referencia esta tabla. */
    public function contarTramitesAsociados(int $id): int
    {
        return $this->contarRelaciones('tramite', 'tra_tipo_tramite_id', $id);
    }
}
