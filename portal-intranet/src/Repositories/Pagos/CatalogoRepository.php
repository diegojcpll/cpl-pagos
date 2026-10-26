<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\Pagos;

use PortalIntranet\Shared\Repository;

/**
 * Catálogos de referencia reutilizados por varios formularios de Pagos
 * (Persona, Deuda, Pago...). Solo lecturas de listas activas para
 * poblar <select>; cada catálogo real (Tipo de documento, Concepto de
 * cobro, Forma de pago, Trabajador) sigue teniendo su propio módulo
 * con CRUD completo en otro lado -- esto es solo la vista de solo
 * lectura que necesitan los formularios de otras entidades.
 */
final class CatalogoRepository extends Repository
{
    /** @return array<int,array{tipo_dociden_id:string,tipo_dociden_nombre:string,tipo_dociden_abreviatura:string}> */
    public function tiposDocumentoActivos(): array
    {
        return $this->consultar(
            'SELECT tipo_dociden_id, tipo_dociden_nombre, tipo_dociden_abreviatura
             FROM TIPO_DOC_IDENTIDAD WHERE tipo_dociden_estado = 1 ORDER BY tipo_dociden_nombre ASC'
        );
    }

    /** @return array<int,array{nac_nombre:string}> */
    public function nacionalidades(): array
    {
        return $this->consultar(
            "SELECT DISTINCT nac_nombre FROM NACIONALIDAD WHERE nac_nombre IS NOT NULL AND nac_nombre <> '' ORDER BY nac_nombre ASC"
        );
    }

    /** @return array<int,array{ubigeo_id:string,ubigeo_dep:string,ubigeo_prov:string,ubigeo_dis:string}> */
    public function ubigeos(): array
    {
        return $this->consultar(
            'SELECT ubigeo_id, ubigeo_dep, ubigeo_prov, ubigeo_dis FROM UBIGEO ORDER BY ubigeo_dep ASC, ubigeo_prov ASC, ubigeo_dis ASC'
        );
    }

    /** @return array<int,array{conc_id:int,conc_nombre:string,rg_pct_uit:?string}> rg_pct_uit: % de la UIT si el Estatuto fija el monto */
    public function conceptosCobroActivos(): array
    {
        return $this->consultar(
            'SELECT c.conc_id, c.conc_codigo, c.conc_nombre, r.rg_pct_uit
               FROM CONCEPTO_COBRO c
               LEFT JOIN concepto_regla r ON r.conc_id = c.conc_id
              WHERE c.conc_estado = 1
              ORDER BY c.conc_nombre ASC'
        );
    }

    /** UIT del año en curso según «Parámetros económicos»; null si no está cargada. */
    public function uitDelAnio(): ?float
    {
        $fila = $this->consultarUna('SELECT pe_uit FROM parametro_economico WHERE pe_anio = ? LIMIT 1', [(int) date('Y')]);

        return $fila !== null && (float) $fila['pe_uit'] > 0 ? (float) $fila['pe_uit'] : null;
    }

    /** % de la UIT que el Estatuto fija como monto del concepto; null si el monto es libre. */
    public function porcentajeUitDelConcepto(int $concId): ?float
    {
        $fila = $this->consultarUna('SELECT rg_pct_uit FROM concepto_regla WHERE conc_id = ? LIMIT 1', [$concId]);

        return $fila !== null && $fila['rg_pct_uit'] !== null ? (float) $fila['rg_pct_uit'] : null;
    }

    /**
     * Resuelve el conc_id de un concepto de cobro por su código fijo
     * (ej. 'ING-CUR-EVEN', el concepto contra el que se generan las
     * deudas de inscripción a cursos/eventos -- ver
     * GestionPagosEventosService::asegurarDeudaDeInscripcion()).
     */
    public function idConceptoPorCodigo(string $codigo): ?int
    {
        $fila = $this->consultarUna('SELECT conc_id FROM CONCEPTO_COBRO WHERE conc_codigo = ? LIMIT 1', [$codigo]);

        return $fila !== null ? (int) $fila['conc_id'] : null;
    }

    public function personaActiva(int $perId): bool
    {
        return $this->consultarUna('SELECT 1 FROM PERSONA WHERE per_id = ? AND per_estado = 1 LIMIT 1', [$perId]) !== null;
    }

    public function esColegiado(int $perId): bool
    {
        return $this->consultarUna('SELECT 1 FROM COLEGIADO WHERE per_id = ? LIMIT 1', [$perId]) !== null;
    }

    public function conceptoActivo(int $concId): bool
    {
        return $this->consultarUna('SELECT 1 FROM CONCEPTO_COBRO WHERE conc_id = ? AND conc_estado = 1 LIMIT 1', [$concId]) !== null;
    }

    /** @return array<int,array{fp_codigo:string,fp_nombre:string}> */
    public function formasPagoActivas(): array
    {
        return $this->consultar(
            'SELECT fp_codigo, fp_nombre FROM FORMA_DE_PAGO WHERE fp_estado = 1 ORDER BY fp_nombre ASC'
        );
    }

    /** @return array<int,array{tra_id:int,tra_apellidos_nombres:string}> */
    public function trabajadoresActivos(): array
    {
        return $this->consultar(
            'SELECT tra_id, tra_apellidos_nombres FROM TRABAJADOR WHERE tra_estado = 1 ORDER BY tra_apellidos_nombres ASC'
        );
    }

    /** @return array<int,array{tcp_id:string,tcp_nombre:string,tcp_abreviatura:string}> */
    public function tiposComprobanteActivos(): array
    {
        return $this->consultar(
            'SELECT tcp_id, tcp_nombre, tcp_abreviatura FROM TIPO_COMPROBANTE_DE_PAGO WHERE tcp_estado = 1 ORDER BY tcp_id ASC'
        );
    }
}
