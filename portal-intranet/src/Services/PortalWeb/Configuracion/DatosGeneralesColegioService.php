<?php

declare(strict_types=1);

namespace PortalIntranet\Services\PortalWeb\Configuracion;

use PortalIntranet\Dto\PortalWeb\Configuracion\DatosGeneralesColegioDto;
use PortalIntranet\Repositories\PortalWeb\Configuracion\DatosGeneralesColegioRepository;
use PortalIntranet\Validators\PortalWeb\Configuracion\DatosGeneralesColegioValidator;
use PortalIntranet\Shared\ValidationException;

/** Orquesta validar -> repositorio -> DTO para el registro único de Datos generales del colegio. */
final class DatosGeneralesColegioService
{
    public function __construct(private readonly DatosGeneralesColegioRepository $repositorio)
    {
    }

    public function obtener(): ?DatosGeneralesColegioDto
    {
        $fila = $this->repositorio->obtener();

        return $fila === null ? null : DatosGeneralesColegioDto::desdeFila($fila);
    }

    public function guardar(
        string $ruc,
        string $razonSocial,
        string $nombre,
        string $registroPj,
        ?string $fechaFundacion,
        bool $activo
    ): DatosGeneralesColegioDto {
        $ruc = trim($ruc);
        $razonSocial = preg_replace('/\s+/u', ' ', trim($razonSocial)) ?? trim($razonSocial);
        $nombre = preg_replace('/\s+/u', ' ', trim($nombre)) ?? trim($nombre);
        $registroPj = preg_replace('/\s+/u', ' ', trim($registroPj)) ?? trim($registroPj);
        $estado = $activo ? '1' : '0';

        $errores = DatosGeneralesColegioValidator::validar($nombre, $ruc, $razonSocial, $registroPj);

        if ($errores !== []) {
            throw new ValidationException($errores, 'Revisa los campos señalados.');
        }

        $actual = $this->repositorio->obtener();

        if ($actual !== null) {
            $id = (int) $actual['cdl_id'];
            $this->repositorio->actualizar($id, $ruc, $razonSocial, $nombre, $registroPj, $fechaFundacion, $estado);
        } else {
            $id = $this->repositorio->crear($ruc, $razonSocial, $nombre, $registroPj, $fechaFundacion, $estado);
        }

        return DatosGeneralesColegioDto::desdeFila([
            'cdl_id' => $id,
            'cdl_ruc' => $ruc,
            'cdl_razon_social_sunat' => $razonSocial,
            'cdl_nombre' => $nombre,
            'cdl_registro_pj' => $registroPj,
            'cdl_fecha_fundacion' => $fechaFundacion,
            'cdl_estado' => $estado,
        ]);
    }
}
