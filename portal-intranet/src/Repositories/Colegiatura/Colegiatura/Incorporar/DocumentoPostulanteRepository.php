<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Colegiatura\Colegiatura\Incorporar;

use PortalIntranet\Repositories\BaseRepository;

/**
 * Documentos de un postulante de colegiatura: un registro por archivo (o por requisito recibido en
 * ventanilla, sin archivo) en tramite_colegiatura_documento, y los enlaces de reenvío de los observados.
 * Las reglas de qué requisitos aplican viven en core/lib/RequisitosPostulante.php (las usa también el
 * formulario público).
 */
final class DocumentoPostulanteRepository extends BaseRepository
{
    public function __construct()
    {
        require_once PROJECT_ROOT . '/core/lib/RequisitosPostulante.php';
    }

    /** @return array<string,mixed>|null Datos mínimos del expediente (nacionalidad, correo, si ya se incorporó). */
    public function expediente(int $tcId): ?array
    {
        return $this->consultarUna(
            'SELECT tc_id, tra_id, col_id, nac_nombre, per_email, per_nombres, per_ape_paterno, rutas_pdf
               FROM TRAMITE_COLEGIATURA WHERE tc_id = ? LIMIT 1',
            [$tcId]
        );
    }

    public function esExtranjero(?string $nacionalidad): bool
    {
        return \RequisitosPostulante::esExtranjero($this->getConnection(), $nacionalidad);
    }

    /** @return array<int,array<string,mixed>> */
    public function requisitosPara(int $catId, bool $extranjero): array
    {
        return \RequisitosPostulante::paraCategoria($this->getConnection(), $catId, $extranjero);
    }

    /** @return array<int,array<string,mixed>> Archivos y recepciones vigentes del expediente. */
    public function documentosVigentes(int $tcId): array
    {
        return $this->consultar(
            'SELECT tcd_id, tc_id, req_id, tcd_ruta, tcd_nombre_original, tcd_mime, tcd_tamano, tcd_estado, tcd_fisico,
                    tcd_observacion, tcd_es_perfil, tcd_origen, tcd_created_at
               FROM tramite_colegiatura_documento
              WHERE tc_id = ? AND tcd_vigente = 1
              ORDER BY req_id, tcd_id',
            [$tcId]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function documentosDeRequisito(int $tcId, int $reqId): array
    {
        return $this->consultar(
            'SELECT tcd_id, tcd_ruta, tcd_fisico, tcd_estado FROM tramite_colegiatura_documento
              WHERE tc_id = ? AND req_id = ? AND tcd_vigente = 1 ORDER BY tcd_id',
            [$tcId, $reqId]
        );
    }

    /** @return array<string,mixed>|null */
    public function buscarDocumento(int $tcdId): ?array
    {
        return $this->consultarUna(
            'SELECT tcd_id, tc_id, req_id, tcd_ruta, tcd_nombre_original, tcd_mime, tcd_estado, tcd_fisico, tcd_vigente
               FROM tramite_colegiatura_documento WHERE tcd_id = ? LIMIT 1',
            [$tcdId]
        );
    }

    /** @param array<string,mixed> $d */
    public function insertarDocumento(array $d): int
    {
        $this->ejecutar(
            'INSERT INTO tramite_colegiatura_documento
                (tc_id, req_id, tcd_ruta, tcd_nombre_original, tcd_mime, tcd_tamano, tcd_estado, tcd_fisico, tcd_origen, tcd_revisado_por, tcd_revisado_en)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $d['tc_id'], $d['req_id'], $d['ruta'] ?? null, $d['nombre'] ?? null, $d['mime'] ?? null, $d['tamano'] ?? null,
                $d['estado'] ?? 'P', $d['fisico'] ?? 0, $d['origen'] ?? 'I', $d['revisado_por'] ?? null,
                isset($d['revisado_por']) ? date('Y-m-d H:i:s') : null,
            ]
        );

        return (int) $this->getConnection()->lastInsertId();
    }

    /** Aprueba, observa o devuelve a «por revisar» TODOS los archivos vigentes de un requisito. */
    public function cambiarEstadoRequisito(int $tcId, int $reqId, string $estado, ?string $observacion, int $usuId): void
    {
        $this->ejecutar(
            'UPDATE tramite_colegiatura_documento
                SET tcd_estado = ?, tcd_observacion = ?, tcd_revisado_por = ?, tcd_revisado_en = NOW()
              WHERE tc_id = ? AND req_id = ? AND tcd_vigente = 1',
            [$estado, $estado === 'O' ? $observacion : null, $usuId > 0 ? $usuId : null, $tcId, $reqId]
        );
    }

    /** Quita las recepciones en ventanilla de un requisito (volver a dejarlo «sin enviar»). */
    public function borrarRecepcionesFisicas(int $tcId, int $reqId): void
    {
        $this->ejecutar('DELETE FROM tramite_colegiatura_documento WHERE tc_id = ? AND req_id = ? AND tcd_fisico = 1', [$tcId, $reqId]);
    }

    /** Deja una sola imagen como foto de perfil elegida para el expediente. */
    public function elegirPerfil(int $tcId, int $tcdId): void
    {
        $this->ejecutar('UPDATE tramite_colegiatura_documento SET tcd_es_perfil = 0 WHERE tc_id = ?', [$tcId]);
        $this->ejecutar('UPDATE tramite_colegiatura_documento SET tcd_es_perfil = 1 WHERE tc_id = ? AND tcd_id = ?', [$tcId, $tcdId]);
    }

    /** Un solo enlace de reenvío activo por requisito: el nuevo anula a los anteriores sin usar. */
    public function crearEnlaceReenvio(int $tcId, int $reqId, string $hash, string $expira): void
    {
        $this->ejecutar(
            'UPDATE tramite_colegiatura_resubida SET res_usado_en = NOW()
              WHERE tc_id = ? AND req_id = ? AND res_usado_en IS NULL',
            [$tcId, $reqId]
        );
        $this->ejecutar(
            'INSERT INTO tramite_colegiatura_resubida (tc_id, req_id, res_token_hash, res_expira) VALUES (?, ?, ?, ?)',
            [$tcId, $reqId, $hash, $expira]
        );
    }

    /** @return array<int,string> Todas las rutas registradas para el expediente (vigentes y reemplazadas). */
    public function todasLasRutas(int $tcId): array
    {
        $filas = $this->consultar('SELECT tcd_ruta FROM tramite_colegiatura_documento WHERE tc_id = ? AND tcd_ruta IS NOT NULL', [$tcId]);

        return array_map(static fn(array $f): string => (string) $f['tcd_ruta'], $filas);
    }

    /**
     * Vuelve a escribir las rutas del expediente (rutas_pdf y tra_archivo_path): los archivos vigentes más los que
     * ya estaban en rutas_pdf sin requisito asignado (solicitudes hechas antes de este cambio), que no se pierden.
     */
    public function reconstruirRutas(int $tcId): void
    {
        $filas = $this->consultar(
            'SELECT tcd_ruta FROM tramite_colegiatura_documento
              WHERE tc_id = ? AND tcd_vigente = 1 AND tcd_ruta IS NOT NULL ORDER BY req_id, tcd_id',
            [$tcId]
        );
        $vigentes = array_map(static fn(array $f): string => (string) $f['tcd_ruta'], $filas);

        $actual = (string) ($this->consultarUna('SELECT rutas_pdf FROM TRAMITE_COLEGIATURA WHERE tc_id = ?', [$tcId])['rutas_pdf'] ?? '');
        $registradas = $this->todasLasRutas($tcId);
        $antiguas = array_values(array_filter(
            array_map('trim', explode(',', $actual)),
            static fn(string $r): bool => $r !== '' && !in_array($r, $registradas, true)
        ));

        $rutas = array_merge($antiguas, $vigentes);

        $this->ejecutar('UPDATE TRAMITE_COLEGIATURA SET rutas_pdf = ? WHERE tc_id = ?', [implode(',', $rutas), $tcId]);

        $cortas = '';
        foreach ($rutas as $ruta) {
            $candidato = $cortas === '' ? $ruta : $cortas . ',' . $ruta;
            if (strlen($candidato) > 500) {
                break;
            }
            $cortas = $candidato;
        }
        $this->ejecutar(
            'UPDATE tramite SET tra_archivo_path = ?
              WHERE tra_id = (SELECT tra_id FROM TRAMITE_COLEGIATURA WHERE tc_id = ?)',
            [$cortas !== '' ? $cortas : null, $tcId]
        );
    }

    /** Marca como cumplido en el checklist del colegiado cada requisito aprobado (sin duplicar filas). */
    public function marcarRequisitoCumplido(int $colId, int $reqId): void
    {
        $existe = $this->consultarUna('SELECT rc_id FROM REQUISITO_COLEGIADO WHERE col_id = ? AND req_id = ? LIMIT 1', [$colId, $reqId]);

        if ($existe === null) {
            $this->ejecutar('INSERT INTO REQUISITO_COLEGIADO (col_id, req_id, rc_estado) VALUES (?, ?, 1)', [$colId, $reqId]);
        } else {
            $this->ejecutar('UPDATE REQUISITO_COLEGIADO SET rc_estado = 1 WHERE rc_id = ?', [(int) $existe['rc_id']]);
        }
    }

    public function asignarFotoPersona(int $perId, string $rutaRelativa): void
    {
        $this->ejecutar('UPDATE PERSONA SET per_foto = ? WHERE per_id = ?', [$rutaRelativa, $perId]);
    }

    /** @return array<string,mixed>|null */
    public function colegiadoConPersona(int $colId): ?array
    {
        return $this->consultarUna('SELECT c.col_id, c.per_id FROM COLEGIADO c WHERE c.col_id = ? LIMIT 1', [$colId]);
    }
}
