<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiatura\ExpedienteColegiado;

use PortalIntranet\Repositories\BaseRepository;

/**
 * No es un módulo con tabla propia: consolida en una sola ficha de solo
 * lectura lo que ya vive repartido en varios módulos (Datos generales,
 * Formación profesional, Información laboral, Familiares, Sanciones,
 * Requisitos). Migrado desde api/gestion_colegiado/expediente.php.
 */
final class ExpedienteRepository extends BaseRepository
{
    /** @return array<int,array<string,mixed>> */
    public function listarColegiados(): array
    {
        return $this->consultar('
            SELECT c.col_id, c.col_nro_registro_cpp, p.per_ape_paterno, p.per_ape_materno, p.per_nombres, p.per_razon_social
            FROM COLEGIADO c
            INNER JOIN PERSONA p ON c.per_id = p.per_id
            ORDER BY c.col_nro_registro_cpp ASC, p.per_ape_paterno ASC
        ');
    }

    /** @return array<string,mixed>|null */
    public function buscarCabecera(int $colId): ?array
    {
        return $this->consultarUna('
            SELECT
                c.col_id, c.per_id, c.col_nro_registro_cpp, c.col_fecha_registro, c.col_fecha_vigencia,
                c.col_fecha_vencimiento_habilidad,
                cat.cat_nombre, eh.esthab_nombre,
                p.per_nombres, p.per_ape_paterno, p.per_ape_materno, p.per_razon_social,
                p.tipo_dociden_id, p.per_nro_dociden, p.per_genero, p.per_fecha_nacimiento,
                p.per_direccion, p.per_telefono, p.per_celular, p.per_email,
                p.nac_nombre,
                u.ubigeo_dep, u.ubigeo_prov, u.ubigeo_dis
            FROM COLEGIADO c
            INNER JOIN PERSONA p ON c.per_id = p.per_id
            LEFT JOIN CATEGORIA cat ON cat.cat_id = c.cat_id
            LEFT JOIN ESTADO_HABILITACION eh ON eh.esthab_id = c.esthab_id
            LEFT JOIN UBIGEO u ON u.ubigeo_id = p.ubigeo_id
            WHERE c.col_id = ?
            LIMIT 1
        ', [$colId]);
    }

    /** Cambios de datos personales (correo, celular, dirección, foto...) y quién los hizo. @return array<int,array<string,string>> */
    public function listarCambiosDatos(int $perId): array
    {
        require_once PROJECT_ROOT . '/core/lib/CambiosPersona.php';

        return \CambiosPersona::historial($this->getConnection(), $perId);
    }

    /** @return array<int,array<string,mixed>> */
    public function listarFormaciones(int $colId): array
    {
        return $this->consultar('
            SELECT fp.fp_facultad, fp.fp_especialidad, fp.fp_fecha_reg_titulo, ceu.ceu_nombre, ga.ga_nombre
            FROM FORMACION_PROFESIONAL fp
            LEFT JOIN CENTRO_EST_UNIV ceu ON ceu.ceu_id = fp.ceu_id
            LEFT JOIN GRADO_ACADEMICO ga ON ga.ga_id = fp.ga_id
            WHERE fp.col_id = ?
            ORDER BY fp.fp_fecha_reg_titulo DESC
        ', [$colId]);
    }

    /** @return array<int,array<string,mixed>> */
    public function listarExperienciaLaboral(int $colId): array
    {
        return $this->consultar('
            SELECT il.il_cargo, il.il_fecha_inicio, il.il_fecha_fin, il.il_centro_laboral_actual, cl.cl_nombre
            FROM INFORMACION_LABORAL il
            LEFT JOIN CENTRO_LABORAL cl ON cl.cl_id = il.cl_id
            WHERE il.col_id = ?
            ORDER BY il.il_fecha_inicio DESC
        ', [$colId]);
    }

    /** @return array<int,array<string,mixed>> */
    public function listarFamiliares(int $colId): array
    {
        return $this->consultar('
            SELECT fam.fam_apenom, fam.fam_nro_dociden, fam.fam_telefono, fam.fam_celular, fam.fam_email, fam.fam_estado, vf.vf_nombre
            FROM FAMILIAR fam
            LEFT JOIN VINCULO_FAMILIAR vf ON vf.vf_id = fam.vf_id
            WHERE fam.col_id = ?
            ORDER BY fam.fam_apenom ASC
        ', [$colId]);
    }

    /** @return array<int,array<string,mixed>> */
    public function listarSanciones(int $colId): array
    {
        return $this->consultar('
            SELECT sanc_tipo, sanc_motivo, sanc_organo, sanc_fecha_inicio, sanc_fecha_fin, sanc_estado
            FROM SANCION
            WHERE col_id = ?
            ORDER BY sanc_fecha_inicio DESC
        ', [$colId]);
    }

    /** Mismo criterio de visibilidad que establecer_requisitos.php / ver_requisitos.php. @return array<int,array<string,mixed>> */
    public function listarRequisitos(int $colId): array
    {
        // Honorarios (cat. 3, Estatuto Art. 15): no presentan expediente de incorporación.
        if ($this->consultarUna('SELECT col_id FROM COLEGIADO WHERE col_id = ? AND cat_id = 3 LIMIT 1', [$colId]) !== null) {
            return [];
        }

        return $this->consultar('
            SELECT r.req_nombre_app, COALESCE(rc.rc_estado, 0) AS rc_estado
            FROM REQUISITO r
            LEFT JOIN REQUISITO_COLEGIADO rc ON rc.req_id = r.req_id AND rc.col_id = ?
            WHERE (r.req_estado = 1 AND (r.req_cat_id IS NULL
                      OR r.req_cat_id = (SELECT c0.cat_id FROM COLEGIADO c0 WHERE c0.col_id = ?)))
               OR rc.rc_id IS NOT NULL
            ORDER BY r.req_nombre_app ASC
        ', [$colId, $colId]);
    }
}
