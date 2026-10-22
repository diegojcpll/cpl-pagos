<?php

declare(strict_types=1);

namespace PortalIntranet\Services\Colegiatura\Colegiatura\Constancias;

use PortalIntranet\Repositories\Pagos\CatalogoRepository;
use PortalIntranet\Repositories\Pagos\DeudaRepository;
use PortalIntranet\Services\Pagos\RegistrarPagoService;
use PortalIntranet\Shared\ValidationException;
use PortalIntranet\Validators\Pagos\PagoValidator;

/**
 * Cobro de una constancia o certificado en Pagos: crea la deuda por el derecho (concepto de cobro según el tipo) y la
 * paga en el acto con la forma de pago elegida, con el mismo RegistrarPagoService que usa Pagos. Así, emitir (en oficina)
 * o aceptar (lo que el colegiado pidió por el portal) deja el cobro registrado una sola vez: en caja, en los reportes y
 * en la habilitación, sin que haya que anotarlo de nuevo.
 */
final class CobroConstanciaService
{
    public function __construct(
        private readonly DeudaRepository $deudas,
        private readonly CatalogoRepository $catalogos,
        private readonly RegistrarPagoService $pagos,
    ) {
    }

    /** Código del concepto de cobro de un tipo de trámite, o null si ese tipo no es una constancia que se cobre. */
    public static function codigoConcepto(string $titNombre): ?string
    {
        $nombre = mb_strtolower($titNombre, 'UTF-8');

        if (str_contains($nombre, 'adeudo')) {
            return 'COL-CER-NOAD';
        }

        if (str_contains($nombre, 'habilidad')) {
            return 'COL-CON-HAPR';
        }

        return null;
    }

    /** Aceptar un cobro registra un pago: se exige el mismo permiso que «Registrar pago» de Pagos. */
    public static function exigirPermisoDeCobro(): void
    {
        if (!hasPermission('colegiado_pago', 'register_payment')) {
            throw new \PortalIntranet\Validators\ValidationException('Cobrar una constancia registra un pago: necesitas también el permiso «Registrar pago» de Pagos.');
        }
    }

    /**
     * @return array{deu_id:int,pago_id:int}
     * @throws ValidationException si falta la forma de pago o el tipo no tiene concepto de cobro; nada queda a medias
     */
    public function cobrar(int $perId, string $titNombre, float $monto, string $fpCodigo, string $referencia, string $descripcion, bool $avisar = false): array
    {
        $errorForma = PagoValidator::validarFormaPago(trim($fpCodigo));

        if ($errorForma !== null) {
            throw new ValidationException(['fp_codigo' => $errorForma]);
        }

        return $this->cobrarConcepto($perId, (string) self::codigoConcepto($titNombre), $monto, $fpCodigo, $referencia, $descripcion, $titNombre, 'tit_id', $avisar);
    }

    /**
     * Cobro en el acto de cualquier concepto de cobro (por su código, p. ej. COL-DER-INSC para el derecho de incorporación).
     *
     * @return array{deu_id:int,pago_id:int}
     */
    public function cobrarConcepto(int $perId, string $codigoConcepto, float $monto, string $fpCodigo, string $referencia, string $descripcion, string $nombreParaError = 'este cobro', string $claveError = 'general', bool $avisar = true): array
    {
        $errorForma = PagoValidator::validarFormaPago(trim($fpCodigo));

        if ($errorForma !== null) {
            throw new ValidationException(['fp_codigo' => $errorForma]);
        }

        $concId = $codigoConcepto !== '' ? $this->catalogos->idConceptoPorCodigo($codigoConcepto) : null;

        if ($concId === null) {
            throw new ValidationException([$claveError => 'No hay un concepto de cobro configurado para «' . $nombreParaError . '». Revísalo en Pagos > Administrar > Conceptos de cobro.']);
        }

        $monto = round($monto, 2);
        $deuId = $this->deudas->crear($perId, $concId, $descripcion, $monto, date('Y-m-d'));

        try {
            $filas = $this->pagos->registrar(
                [['deu_id' => $deuId, 'monto' => $monto]],
                trim($fpCodigo),
                0,
                $referencia !== '' ? mb_substr($referencia, 0, 60) : null,
                $avisar
            );
        } catch (\Throwable $error) {
            // Sin pago no debe quedar una deuda suelta que luego cuente como mora.
            $this->deudas->eliminar($deuId);

            throw $error;
        }

        return ['deu_id' => $deuId, 'pago_id' => $filas[0]->id ?? 0];
    }
}
