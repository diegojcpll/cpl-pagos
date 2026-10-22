<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiatura\Incorporar;

use PortalIntranet\Repositories\BaseRepository;

/**
 * Convierte un postulante ya aprobado (TRAMITE_COLEGIATURA) en un
 * COLEGIADO real -- Art. 8, 19, 20 del ESTATUTO-2024. Migrado desde
 * api/gestion_colegiado/incorporar_colegiados.php.
 */
final class IncorporarColegiadoRepository extends BaseRepository
{
    /** Cargo de acceso al portal-colegiado ya sembrado en el sistema de permisos. */
    public const CARGO_COLEGIADO_ID = 21;

    /** @return array<int,array<string,mixed>> Postulantes con col_id IS NULL (pendientes de incorporar). */
    public function listarPendientes(): array
    {
        return $this->consultar('
            SELECT
                tc.tc_id, tc.tra_id, tc.tipo_dociden_id, tc.per_nro_dociden,
                tc.per_ape_paterno, tc.per_ape_materno, tc.per_nombres,
                tc.per_email, tc.per_celular,
                td.tipo_dociden_nombre, td.tipo_dociden_abreviatura,
                t.tra_estado, t.tra_fecha_creacion, t.tra_costo
            FROM TRAMITE_COLEGIATURA tc
            LEFT JOIN tramite t ON t.tra_id = tc.tra_id
            LEFT JOIN TIPO_DOC_IDENTIDAD td ON td.tipo_dociden_id = tc.tipo_dociden_id
            WHERE tc.col_id IS NULL
              AND (t.tra_estado IS NULL OR t.tra_estado <> "Rechazados")
            ORDER BY tc.tc_id DESC
        ');
    }

    /** @return array<int,array<string,mixed>> */
    public function listarCategorias(): array
    {
        return $this->consultar('SELECT cat_id, cat_nombre FROM CATEGORIA ORDER BY cat_id ASC');
    }

    /** @return array<string,mixed>|null */
    public function buscarPostulantePorId(int $tcId): ?array
    {
        return $this->consultarUna('
            SELECT
                tc.*, td.tipo_dociden_nombre, ga.ga_nombre, aseg.aseg_nombre, sl.sl_nombre,
                u.ubigeo_dep, u.ubigeo_prov, u.ubigeo_dis,
                t.tra_estado, t.tra_fecha_creacion
            FROM TRAMITE_COLEGIATURA tc
            LEFT JOIN TIPO_DOC_IDENTIDAD td ON td.tipo_dociden_id = tc.tipo_dociden_id
            LEFT JOIN GRADO_ACADEMICO ga ON ga.ga_id = tc.ga_id
            LEFT JOIN ASEGURADORA aseg ON aseg.aseg_id = tc.aseg_id
            LEFT JOIN SITUACION_LABORAL sl ON sl.sl_id = tc.sl_id
            LEFT JOIN UBIGEO u ON u.ubigeo_id = tc.per_ubigeo
            LEFT JOIN tramite t ON t.tra_id = tc.tra_id
            WHERE tc.tc_id = ?
            LIMIT 1
        ', [$tcId]);
    }

    /** Monto vigente del derecho de colegiatura según el tipo de trámite «Colegiatura» (0 si no está configurado). */
    public function montoDerechoColegiatura(): float
    {
        $fila = $this->consultarUna("SELECT tit_monto FROM tipo_tramite WHERE LOWER(tit_nombre) LIKE '%colegiatura%' AND tit_monto > 0 ORDER BY tit_id ASC LIMIT 1");

        return $fila !== null ? (float) $fila['tit_monto'] : 0.0;
    }

    public function existeNombreUsuario(string $nombre): bool
    {
        return (int) ($this->consultarUna('SELECT COUNT(*) AS total FROM usuario WHERE usu_nombre_usuario = ?', [$nombre])['total'] ?? 0) > 0;
    }

    public function existeNumeroColegiatura(string $numero): bool
    {
        return (int) ($this->consultarUna('SELECT COUNT(*) AS total FROM COLEGIADO WHERE col_nro_registro_cpp = ?', [$numero])['total'] ?? 0) > 0;
    }

    public function existePersonaConDocumento(string $tipoDociden, string $nroDociden): bool
    {
        return (int) ($this->consultarUna('SELECT COUNT(*) AS total FROM PERSONA WHERE tipo_dociden_id = ? AND per_nro_dociden = ?', [$tipoDociden, $nroDociden])['total'] ?? 0) > 0;
    }

    /**
     * Persona ya registrada con ese documento (por ejemplo, desde Pagos como deudor, o de un trámite anterior), con su condición:
     * si ya es colegiada (col_id / N.° de registro) y si ya tiene usuario de acceso (usu_id).
     *
     * @return array{per_id:int,col_id:?int,col_nro_registro_cpp:?string,usu_id:?int}|null
     */
    public function personaPorDocumento(string $tipoDociden, string $nroDociden): ?array
    {
        $f = $this->consultarUna(
            'SELECT p.per_id, c.col_id, c.col_nro_registro_cpp, u.usu_id
               FROM PERSONA p
               LEFT JOIN COLEGIADO c ON c.per_id = p.per_id
               LEFT JOIN usuario u ON u.per_id = p.per_id
              WHERE p.tipo_dociden_id = ? AND p.per_nro_dociden = ?
              ORDER BY c.col_id IS NULL, p.per_id
              LIMIT 1',
            [$tipoDociden, $nroDociden]
        );

        return $f === null ? null : [
            'per_id' => (int) $f['per_id'],
            'col_id' => $f['col_id'] !== null ? (int) $f['col_id'] : null,
            'col_nro_registro_cpp' => $f['col_nro_registro_cpp'] !== null ? (string) $f['col_nro_registro_cpp'] : null,
            'usu_id' => $f['usu_id'] !== null ? (int) $f['usu_id'] : null,
        ];
    }

    public function existeCategoria(int $catId): bool
    {
        return $this->consultarUna('SELECT cat_id FROM CATEGORIA WHERE cat_id = ? LIMIT 1', [$catId]) !== null;
    }

    public function idEstadoHabilitacionPorAbreviatura(string $abreviatura): ?int
    {
        $fila = $this->consultarUna('SELECT esthab_id FROM ESTADO_HABILITACION WHERE esthab_abreviatura = ? LIMIT 1', [$abreviatura]);

        return $fila !== null ? (int) $fila['esthab_id'] : null;
    }

    /** @param array<string,mixed> $datos */
    public function crearPersona(array $datos): int
    {
        $this->ejecutar('
            INSERT INTO PERSONA (
                tipo_dociden_id, per_nro_dociden, per_ape_paterno, per_ape_materno, per_nombres,
                nac_nombre, per_genero, per_fecha_nacimiento, per_direccion, ubigeo_id,
                per_telefono, per_celular, per_email, per_estado
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)
        ', [
            $datos['tipo_dociden_id'], $datos['per_nro_dociden'], $datos['per_ape_paterno'], $datos['per_ape_materno'], $datos['per_nombres'],
            $datos['nac_nombre'], $datos['per_genero'], $datos['per_fecha_nacimiento'], $datos['per_direccion'], $datos['ubigeo_id'],
            $datos['per_telefono'], $datos['per_celular'], $datos['per_email'],
        ]);

        return (int) $this->getConnection()->lastInsertId();
    }

    /** @param array<string,mixed> $datos */
    public function crearColegiado(array $datos): int
    {
        $this->ejecutar('
            INSERT INTO COLEGIADO (
                per_id, col_nro_registro_cpp, col_estciv, col_nro_hijos_depend,
                aseg_id, cat_id, esthab_id, col_fecha_registro, col_fecha_vigencia, ga_id, sl_id
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ', [
            $datos['per_id'], $datos['col_nro_registro_cpp'], $datos['col_estciv'], $datos['col_nro_hijos_depend'],
            $datos['aseg_id'], $datos['cat_id'], $datos['esthab_id'], $datos['col_fecha_registro'],
            $datos['col_fecha_vigencia'], $datos['ga_id'], $datos['sl_id'],
        ]);

        return (int) $this->getConnection()->lastInsertId();
    }

    /**
     * Descarta una solicitud que no llegó a incorporarse. Si tiene trámite general, el trámite queda
     * como Rechazado (con comentario) y el expediente se CONSERVA: Portal web > Trámites toma de ahí
     * el nombre y el documento del solicitante, y así queda el historial. La lista de postulantes ya
     * no lo muestra porque excluye los trámites rechazados. Solo si no hay trámite vinculado (un
     * expediente huérfano) no hay dónde dejar constancia y se elimina el expediente con sus etapas.
     */
    public function descartarPostulante(int $tcId, ?int $traId, string $comentario): void
    {
        $this->transaccion(function () use ($tcId, $traId, $comentario): void {
            if ($traId !== null && $traId > 0) {
                $this->ejecutar(
                    "UPDATE tramite SET tra_estado = 'Rechazados', tra_comentarios = ?, tra_fecha_actualizacion = NOW() WHERE tra_id = ?",
                    [$comentario, $traId]
                );

                return;
            }

            $this->ejecutar('DELETE FROM tramite_colegiatura_etapa WHERE tc_id = ?', [$tcId]);
            // Los registros de documentos y enlaces de reenvío del expediente (los archivos quedan en disco como respaldo).
            $this->ejecutar('DELETE FROM tramite_colegiatura_documento WHERE tc_id = ?', [$tcId]);
            $this->ejecutar('DELETE FROM tramite_colegiatura_resubida WHERE tc_id = ?', [$tcId]);
            $this->ejecutar('DELETE FROM TRAMITE_COLEGIATURA WHERE tc_id = ? AND col_id IS NULL', [$tcId]);
        });
    }

    public function vincularTramiteAColegiado(int $tcId, int $colId): void
    {
        $this->ejecutar('UPDATE TRAMITE_COLEGIATURA SET col_id = ? WHERE tc_id = ?', [$colId, $tcId]);
    }

    public function crearUsuario(int $perId, string $nombreUsuario, string $hashPassword): int
    {
        $this->ejecutar('INSERT INTO usuario (per_id, usu_nombre_usuario, usu_password, usu_estado) VALUES (?, ?, ?, 1)', [$perId, $nombreUsuario, $hashPassword]);

        return (int) $this->getConnection()->lastInsertId();
    }

    public function asignarCargo(int $usuId, int $cargoId): void
    {
        $this->ejecutar('INSERT IGNORE INTO usuario_cargo (usu_id, cargo_id) VALUES (?, ?)', [$usuId, $cargoId]);
    }
}
