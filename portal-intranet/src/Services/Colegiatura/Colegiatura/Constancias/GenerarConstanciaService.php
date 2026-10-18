<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiatura\Constancias;

use PortalIntranet\Repositories\Colegiatura\Colegiatura\Constancias\GenerarConstanciaRepository;
use PortalIntranet\Validators\ValidationException;

/**
 * El admin crea el TRAMITE directo en estado 'Aprobados' (salta la cola de
 * revisión, porque el propio admin lo está autorizando ahí mismo); el
 * colegiado lo descarga después con su cuenta del portal.
 * Migrado desde api/gestion_colegiado/generar_constancias.php.
 */
final class GenerarConstanciaService
{
    public function __construct(private readonly GenerarConstanciaRepository $repositorio)
    {
    }

    /** @return array<int,array<string,mixed>> */
    public function listarColegiados(): array
    {
        $filas = $this->repositorio->listarColegiados();

        $data = [];
        foreach ($filas as $fila) {
            $nombreCompleto = trim(($fila['per_ape_paterno'] ?? '') . ' ' . ($fila['per_ape_materno'] ?? '') . ', ' . ($fila['per_nombres'] ?? ''));

            if ($nombreCompleto === ',') {
                $nombreCompleto = 'colegiado #' . $fila['col_id'];
            }

            $data[] = [
                'col_id' => (int) $fila['col_id'],
                'num_colegiatura' => trim((string) ($fila['col_nro_registro_cpp'] ?? (string) $fila['col_id'])),
                'nombre_colegiado' => $nombreCompleto,
                'esthab_nombre' => trim((string) ($fila['esthab_nombre'] ?? '')) ?: 'Sin estado',
                'tiene_usuario' => $fila['usu_id'] !== null,
            ];
        }

        return $data;
    }

    /** @return array<int,array<string,mixed>> */
    public function listarTiposConstancia(): array
    {
        return $this->repositorio->listarTiposConstancia();
    }

    /**
     * @param array<string,mixed> $input
     * @return array{tra_id:int,tipo:string,gratis:bool}
     */
    public function generar(array $input): array
    {
        $colId = (int) ($input['col_id'] ?? 0);
        $titId = (int) ($input['tit_id'] ?? 0);
        $observacion = trim((string) ($input['observacion'] ?? ''));

        $errores = [];

        $colegiado = $this->repositorio->buscarColegiadoParaGenerar($colId);

        if ($colId <= 0 || $colegiado === null) {
            $errores['col_id'] = 'Selecciona un colegiado válido.';
        }

        /*
         * TEMPORAL (a pedido de Junior): antes se exigía que el colegiado
         * tuviera cuenta de acceso (usu_id) y aquí se rechazaba. Por ahora
         * se permite emitir sin cuenta (tra_usuario_id acepta NULL); el
         * colegiado solo podrá descargarla cuando tenga una.
         */

        $tipo = $this->repositorio->buscarTipoConstancia($titId);

        if ($titId <= 0 || $tipo === null) {
            $errores['tit_id'] = 'Selecciona un tipo de constancia válido.';
        } elseif (!isset($errores['col_id'])) {
            // Art. 94 del Estatuto: la habilitación se pierde por sanción/deuda
            // -- no tendría sentido emitir un "Certificado de habilidad" a
            // alguien que no está habilitado, sería un documento falso.
            $esHabilidad = str_contains(mb_strtolower((string) $tipo['tit_nombre'], 'UTF-8'), 'habilidad')
                || str_contains(mb_strtolower((string) $tipo['tit_nombre'], 'UTF-8'), 'certificado');
            $esNoAdeudo = str_contains(mb_strtolower((string) $tipo['tit_nombre'], 'UTF-8'), 'adeudo');

            if ($esNoAdeudo) {
                $esHabilidad = false;
            }

            if ($esHabilidad && (string) ($colegiado['esthab_abreviatura'] ?? '') !== 'HAB') {
                $errores['tit_id'] = 'Este colegiado no está habilitado; no se le puede emitir un Certificado de habilidad.';
            } elseif ($esHabilidad && $this->repositorio->contarDeudasVencidas($colId) > 0) {
                // Art. 45: la constancia solo se entrega a quien no tiene deuda alguna ni sanción.
                $errores['tit_id'] = 'Este colegiado tiene cuotas vencidas sin pagar; el Art. 45 del Estatuto exige no tener deuda alguna para emitir el Certificado de habilidad.';
            }
        }

        if ($errores !== []) {
            throw new ValidationException('Revisa los campos señalados.', $errores);
        }

        $nombreCompleto = trim(($colegiado['per_nombres'] ?? '') . ' ' . ($colegiado['per_ape_paterno'] ?? '') . ' ' . ($colegiado['per_ape_materno'] ?? ''));

        $comentario = 'Generado directamente en oficina por el administrador.';

        // Reglamento Art. 48: quien paga las cotizaciones mensuales del año calendario recibe gratis la certificación de habilidad
        // de los primeros tres meses. Se entrega una constancia gratuita por colegiado y por año.
        $monto = $tipo['tit_monto'];
        $gratis = false;
        $anio = (int) date('Y');
        if ($esHabilidad && $this->repositorio->pagoElAnioCompleto($colId, $anio) && !$this->repositorio->constanciaGratuitaYaEntregada($colId, $anio)) {
            $gratis = true;
            $monto = 0;
            $comentario .= " Sin costo por pago anual adelantado (Reglamento Art. 48). [ART48 col={$colId} anio={$anio}]";
        }

        if ($observacion !== '') {
            $comentario .= ' Observación: ' . $observacion;
        }

        $traId = $this->repositorio->crearTramiteAprobado([
            'usu_id' => $colegiado['usu_id'],
            'tit_id' => $titId,
            'titulo' => $tipo['tit_nombre'] . ' - ' . $nombreCompleto,
            'descripcion' => '[' . $tipo['tit_nombre'] . ']',
            'monto' => $monto,
            'comentario' => $comentario,
        ]);

        return ['tra_id' => $traId, 'tipo' => $tipo['tit_nombre'], 'gratis' => $gratis];
    }
}
