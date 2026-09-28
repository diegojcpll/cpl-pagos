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
                    FROM Ambiente WHERE estado = 1 ORDER BY nombre ASC";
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
}
