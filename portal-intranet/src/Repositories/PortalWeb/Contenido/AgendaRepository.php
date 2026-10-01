<?php

namespace PortalIntranet\Repositories\PortalWeb\Contenido;

use PortalIntranet\Repositories\BaseRepository;
use PDO;
use Exception;

class AgendaRepository extends BaseRepository
{
    public function obtenerTipos(): array
    {
        try {
            $sql = "SELECT tce_id, tce_tipo, tce_nombre, tce_estado
                    FROM TIPO_CURSO_EVENTO WHERE tce_estado = 1 ORDER BY tce_nombre ASC";
            return $this->getConnection()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }

    public function obtenerMultimedia(): array
    {
        try {
            $sql = "SELECT med_id, med_nombre, med_tipo, med_mime, med_tamanio, med_ruta, med_created_at
                    FROM multimedia ORDER BY med_id DESC";
            return $this->getConnection()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }

    public function obtenerAmbientes(): array
    {
        try {
            $sql = "SELECT id, nombre, capacidad, precio_base, ruta_imagen, estado
                    FROM ambiente WHERE estado = 1 ORDER BY nombre ASC";
            return $this->getConnection()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }

    public function obtenerAdjuntos(): array
    {
        try {
            $sql = "SELECT cea_id, ce_id, cea_nombre_original, cea_ruta, cea_tipo, cea_mime, cea_size, cea_estado
                    FROM CURSO_EVENTO_ARCHIVO WHERE cea_estado = 1 ORDER BY cea_id ASC";
            return $this->getConnection()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }

    public function obtenerEventos(): array
    {
        try {
            $sql = "SELECT ce.ce_id, ce.tce_id, ce.ambiente_id, ce.ce_conc_id, ce.ce_nombre,
                           ce.ce_descripcion, ce.ce_fecha_inicio, ce.ce_fecha_fin, ce.ce_costo_colegiado,
                           ce.ce_costo_externo, ce.ce_horas, ce.ce_creditos, ce.ce_archivo, ce.ce_enlace,
                           ce.ce_estado, tce.tce_tipo, tce.tce_nombre
                    FROM CURSO_EVENTO ce
                    INNER JOIN TIPO_CURSO_EVENTO tce ON ce.tce_id = tce.tce_id
                    ORDER BY ce.ce_fecha_inicio ASC";
            return $this->getConnection()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }

    // ── Escritura (guardar / actualizar / eliminar actividades) ─────────────

    public function tipoExiste(int $tceId): bool
    {
        return $this->consultarUna('SELECT tce_id FROM TIPO_CURSO_EVENTO WHERE tce_id = ? LIMIT 1', [$tceId]) !== null;
    }

    /** @return array<string,mixed>|null */
    public function obtenerActividad(int $ceId): ?array
    {
        return $this->consultarUna('SELECT ce_id, ce_archivo FROM CURSO_EVENTO WHERE ce_id = ? LIMIT 1', [$ceId]);
    }

    /** @param array<string,mixed> $d datos ya validados por AgendaService */
    public function insertarActividad(array $d): int
    {
        $this->ejecutar(
            'INSERT INTO CURSO_EVENTO (tce_id, ambiente_id, ce_conc_id, ce_nombre, ce_descripcion,
                    ce_fecha_inicio, ce_fecha_fin, ce_costo_colegiado, ce_costo_externo, ce_horas,
                    ce_creditos, ce_archivo, ce_enlace, ce_estado)
             VALUES (?, ?, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $d['tce_id'], $d['ambiente_id'], $d['nombre'], $d['descripcion'],
                $d['fecha_inicio'], $d['fecha_fin'], $d['costo_colegiado'], $d['costo_externo'],
                $d['horas'], $d['creditos'], $d['archivo'], $d['enlace'], $d['estado'],
            ]
        );

        return (int) $this->getConnection()->lastInsertId();
    }

    /** @param array<string,mixed> $d datos ya validados por AgendaService */
    public function actualizarActividad(int $ceId, array $d): void
    {
        $this->ejecutar(
            'UPDATE CURSO_EVENTO
                SET tce_id = ?, ambiente_id = ?, ce_nombre = ?, ce_descripcion = ?,
                    ce_fecha_inicio = ?, ce_fecha_fin = ?, ce_costo_colegiado = ?, ce_costo_externo = ?,
                    ce_horas = ?, ce_creditos = ?, ce_archivo = ?, ce_enlace = ?, ce_estado = ?
              WHERE ce_id = ?',
            [
                $d['tce_id'], $d['ambiente_id'], $d['nombre'], $d['descripcion'],
                $d['fecha_inicio'], $d['fecha_fin'], $d['costo_colegiado'], $d['costo_externo'],
                $d['horas'], $d['creditos'], $d['archivo'], $d['enlace'], $d['estado'], $ceId,
            ]
        );
    }

    public function insertarAdjunto(int $ceId, string $nombre, string $ruta, string $tipo, ?string $mime, int $size): void
    {
        $this->ejecutar(
            'INSERT INTO CURSO_EVENTO_ARCHIVO (ce_id, cea_nombre_original, cea_ruta, cea_tipo, cea_mime, cea_size, cea_estado)
             VALUES (?, ?, ?, ?, ?, ?, 1)',
            [$ceId, $nombre, $ruta, $tipo, $mime, $size]
        );
    }

    /** Baja lógica (cea_estado = 0) de los adjuntos marcados en el formulario de edición. */
    public function desactivarAdjuntos(int $ceId, array $idsAdjuntos): void
    {
        foreach ($idsAdjuntos as $idAdjunto) {
            $idAdjunto = (int) $idAdjunto;

            if ($idAdjunto > 0) {
                $this->ejecutar(
                    'UPDATE CURSO_EVENTO_ARCHIVO SET cea_estado = 0 WHERE cea_id = ? AND ce_id = ?',
                    [$idAdjunto, $ceId]
                );
            }
        }
    }

    public function primerAdjuntoActivo(int $ceId): ?string
    {
        $fila = $this->consultarUna(
            'SELECT cea_ruta FROM CURSO_EVENTO_ARCHIVO WHERE ce_id = ? AND cea_estado = 1 ORDER BY cea_id ASC LIMIT 1',
            [$ceId]
        );

        return $fila['cea_ruta'] ?? null;
    }

    /** Cuántos registros impiden borrar la actividad (inscripciones y publicaciones la referencian por FK). */
    public function contarDependencias(int $ceId): array
    {
        return [
            'inscripciones' => $this->contarRelaciones('INSCRIPCION', 'ce_id', $ceId),
            'publicaciones' => $this->contarRelaciones('publicacion', 'ce_id', $ceId),
        ];
    }

    public function eliminarActividad(int $ceId): bool
    {
        return $this->ejecutar('DELETE FROM CURSO_EVENTO WHERE ce_id = ?', [$ceId])->rowCount() > 0;
    }
}
