<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\PortalWeb\GestionOperativa;

use PortalIntranet\Repositories\BaseRepository;

/** Acceso a datos de tramite + TRAMITE_COLEGIATURA. Migrado desde api/tramites.php. */
final class TramiteRepository extends BaseRepository
{
    /** Auto-observación tras 10 días sin moverse de Pendiente/En revisión. */
    public function autoObservarVencidos(): void
    {
        $this->ejecutar("
            UPDATE tramite
            SET tra_estado = 'Observados',
                tra_comentarios = 'Trámite observado automáticamente por superar el plazo máximo de 10 días.',
                tra_fecha_actualizacion = NOW()
            WHERE tra_estado IN ('Pendiente', 'En revisión')
              AND tra_fecha_creacion < DATE_SUB(NOW(), INTERVAL 10 DAY)
        ");
    }

    /** @return array<int,array<string,mixed>> */
    public function listar(): array
    {
        return $this->consultar("
            SELECT
                t.tra_id, t.tra_usuario_id, t.tra_tipo_tramite_id, t.tra_titulo,
                t.tra_descripcion AS asunto, t.tra_estado, t.tra_costo,
                t.tra_archivo_path, t.tra_comentarios, t.tra_fecha_creacion,
                t.tra_fecha_actualizacion, t.deu_id,
                dd.deu_descripcion AS deuda_descripcion, dd.deu_saldo AS deuda_saldo, fpg.fp_nombre AS forma_pago,
                DATE_ADD(t.tra_fecha_creacion, INTERVAL 7 DAY) AS fecha_limite,
                COALESCE(
                    NULLIF(TRIM(CONCAT(COALESCE(tc.per_nombres,''), ' ', COALESCE(tc.per_ape_paterno,''), ' ', COALESCE(tc.per_ape_materno,''))), ''),
                    NULLIF(TRIM(CONCAT(COALESCE(p.per_nombres,''), ' ', COALESCE(p.per_ape_paterno,''), ' ', COALESCE(p.per_ape_materno,''))), ''),
                    c.cli_razon_social,
                    IF(t.tra_usuario_id IS NOT NULL AND t.tra_usuario_id > 0, CONCAT('Cliente #', t.tra_usuario_id), 'Postulante Público')
                ) AS solicitante,
                COALESCE(tc.per_nro_dociden, p.per_nro_dociden, c.cli_nro_dociden, '-') AS documento_identidad,
                COALESCE(tc.per_direccion, p.per_direccion, c.cli_direccion, '-') AS direccion,
                COALESCE(tt.tit_nombre, CONCAT('Tipo #', t.tra_tipo_tramite_id)) AS tipo_tramite,
                tt.tit_grupo, tt.tit_monto,
                tc.tc_id
            FROM tramite t
            LEFT JOIN usuario u ON u.usu_id = t.tra_usuario_id
            LEFT JOIN PERSONA p ON p.per_id = u.per_id
            LEFT JOIN CLIENTE c ON c.cli_id = t.tra_usuario_id
            LEFT JOIN TRAMITE_COLEGIATURA tc ON tc.tra_id = t.tra_id
            LEFT JOIN tipo_tramite tt ON tt.tit_id = t.tra_tipo_tramite_id
            LEFT JOIN DEUDA dd ON dd.deu_id = t.deu_id
            LEFT JOIN FORMA_DE_PAGO fpg ON fpg.fp_codigo = t.fp_codigo
            ORDER BY t.tra_fecha_creacion DESC
        ");
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        return $this->consultarUna("
            SELECT
                t.tra_id, t.tra_usuario_id, t.tra_tipo_tramite_id, t.tra_titulo,
                t.tra_descripcion AS asunto, t.tra_estado, t.tra_costo,
                t.tra_archivo_path, t.tra_comentarios, t.tra_fecha_creacion,
                t.tra_fecha_actualizacion, t.deu_id, t.fp_codigo,
                DATE_ADD(t.tra_fecha_creacion, INTERVAL 7 DAY) AS fecha_limite,
                COALESCE(tt.tit_nombre, CONCAT('Tipo #', t.tra_tipo_tramite_id)) AS tipo_tramite,
                tt.tit_grupo, tt.tit_monto
            FROM tramite t
            LEFT JOIN tipo_tramite tt ON tt.tit_id = t.tra_tipo_tramite_id
            WHERE t.tra_id = ?
            LIMIT 1
        ", [$id]);
    }

    /** @return array<string,mixed>|null */
    public function buscarColegiaturaPorTramite(int $traId, string $archivoPathGeneral): ?array
    {
        return $this->consultarUna("
            SELECT
                tc.tc_id, tc.tipo_dociden_id, tc.per_nro_dociden, tc.per_nombres,
                tc.per_ape_paterno, tc.per_ape_materno, tc.per_email, tc.per_telefono,
                tc.per_celular, tc.per_direccion, tc.per_genero, tc.per_estciv,
                tc.per_num_hijos, tc.per_fecnac, tc.nac_nombre, tc.rutas_pdf,
                COALESCE(ga.ga_nombre, tc.ga_id) AS grado_academico,
                COALESCE(aseg.aseg_nombre, tc.aseg_id) AS aseguradora,
                COALESCE(sl.sl_nombre, tc.sl_id) AS situacion_laboral,
                NULLIF(TRIM(CONCAT(COALESCE(u.ubigeo_dep,''), ' - ', COALESCE(u.ubigeo_prov,''), ' - ', COALESCE(u.ubigeo_dis,''))), ' -  - ') AS ubicacion
            FROM TRAMITE_COLEGIATURA tc
            LEFT JOIN GRADO_ACADEMICO ga ON ga.ga_id = tc.ga_id
            LEFT JOIN ASEGURADORA aseg ON aseg.aseg_id = tc.aseg_id
            LEFT JOIN SITUACION_LABORAL sl ON sl.sl_id = tc.sl_id
            LEFT JOIN UBIGEO u ON u.ubigeo_id = tc.per_ubigeo
            WHERE tc.tra_id = ? OR (tc.rutas_pdf IS NOT NULL AND tc.rutas_pdf != '' AND tc.rutas_pdf = ?)
            ORDER BY tc.tc_id DESC
            LIMIT 1
        ", [$traId, $archivoPathGeneral]);
    }

    /** @return array<string,mixed>|null */
    public function buscarColegiadoPorUsuario(int $usuarioId): ?array
    {
        return $this->consultarUna("
            SELECT
                u.usu_id, p.per_nro_dociden,
                CONCAT(COALESCE(p.per_nombres,''), ' ', COALESCE(p.per_ape_paterno,''), ' ', COALESCE(p.per_ape_materno,'')) AS solicitante,
                p.per_email, p.per_celular, p.per_telefono, p.per_direccion,
                NULLIF(TRIM(CONCAT(COALESCE(ub.ubigeo_dep,''), ' - ', COALESCE(ub.ubigeo_prov,''), ' - ', COALESCE(ub.ubigeo_dis,''))), ' -  - ') AS ubicacion
            FROM usuario u
            INNER JOIN PERSONA p ON p.per_id = u.per_id
            LEFT JOIN UBIGEO ub ON ub.ubigeo_id = p.ubigeo_id
            WHERE u.usu_id = ?
            LIMIT 1
        ", [$usuarioId]);
    }

    /** @return array<string,mixed>|null */
    public function buscarClientePorId(int $clienteId): ?array
    {
        return $this->consultarUna("
            SELECT
                c.cli_id, c.cli_nro_dociden, c.cli_razon_social AS solicitante,
                c.cli_direccion,
                NULLIF(TRIM(CONCAT(COALESCE(ub.ubigeo_dep,''), ' - ', COALESCE(ub.ubigeo_prov,''), ' - ', COALESCE(ub.ubigeo_dis,''))), ' -  - ') AS ubicacion
            FROM CLIENTE c
            LEFT JOIN UBIGEO ub ON ub.ubigeo_id = c.ubigeo_id
            WHERE c.cli_id = ?
            LIMIT 1
        ", [$clienteId]);
    }

    /** Persona (per_id) dueña de una cuenta de usuario, o null si la cuenta no existe. */
    public function perIdDeUsuario(int $usuarioId): ?int
    {
        $fila = $this->consultarUna('SELECT per_id FROM usuario WHERE usu_id = ? LIMIT 1', [$usuarioId]);

        return $fila !== null && $fila['per_id'] !== null ? (int) $fila['per_id'] : null;
    }

    /** Monto vigente de un tipo de constancia buscado por palabra clave («habilidad», «adeudo»), para tipos creados sin monto. */
    public function montoDeReferencia(string $clave): float
    {
        $fila = $this->consultarUna(
            'SELECT tit_monto FROM tipo_tramite WHERE LOWER(tit_nombre) LIKE ? AND tit_monto > 0 ORDER BY tit_id ASC LIMIT 1',
            ['%' . mb_strtolower($clave, 'UTF-8') . '%']
        );

        return $fila !== null ? (float) $fila['tit_monto'] : 0.0;
    }

    /** Enlaza el trámite con el cobro registrado en Pagos (deuda, forma de pago y monto cobrado). */
    public function vincularCobro(int $id, int $deuId, string $fpCodigo, float $monto): void
    {
        $this->ejecutar('UPDATE tramite SET deu_id = ?, fp_codigo = ?, tra_costo = ? WHERE tra_id = ?', [$deuId, $fpCodigo, $monto, $id]);
    }

    public function actualizarEstado(int $id, string $estado, string $comentario): void
    {
        $this->ejecutar('UPDATE tramite SET tra_estado = ?, tra_comentarios = ?, tra_fecha_actualizacion = NOW() WHERE tra_id = ?', [$estado, $comentario, $id]);
    }

    /** @return array<int,string> rutas_pdf de todos los registros hijos (puede haber más de uno). */
    public function listarRutasColegiaturaPorTramite(int $id): array
    {
        $filas = $this->consultar('SELECT rutas_pdf FROM TRAMITE_COLEGIATURA WHERE tra_id = ?', [$id]);

        $rutas = [];
        foreach ($filas as $fila) {
            $rutasStr = trim((string) ($fila['rutas_pdf'] ?? ''));
            if ($rutasStr !== '') {
                $rutas = array_merge($rutas, array_map('trim', explode(',', $rutasStr)));
            }
        }

        return $rutas;
    }

    public function eliminarColegiaturaPorTramite(int $id): void
    {
        $this->ejecutar('DELETE FROM TRAMITE_COLEGIATURA WHERE tra_id = ?', [$id]);
    }

    public function eliminar(int $id): int
    {
        return $this->ejecutar('DELETE FROM tramite WHERE tra_id = ?', [$id])->rowCount();
    }
}
