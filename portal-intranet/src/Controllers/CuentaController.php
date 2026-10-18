<?php
/**
 * PROPOSITO: Acciones de la cuenta de quien tiene la sesión abierta (menú del usuario de la barra superior).
 * Hoy: cambiar de rol sin cerrar sesión, para quien tiene más de un cargo asignado.
 */
declare(strict_types=1);

namespace PortalIntranet\Controllers;

use PortalIntranet\Middlewares\Auth;
use PortalIntranet\Support\Json;

final class CuentaController
{
    /** POST /cuenta/cambiar_rol  {cargo_id} -- responde JSON; la pantalla recarga el panel con los permisos del nuevo rol. */
    public function cambiarRol(): void
    {
        Auth::sesion();

        $cargoId = (int) (Json::cuerpo()['cargo_id'] ?? 0);

        if ($cargoId <= 0) {
            Json::error('Indica el rol al que quieres cambiar.');
        }

        $resultado = authSwitchRole($cargoId);

        if (($resultado['status'] ?? '') !== 'success') {
            Json::error($resultado['message'] ?? 'No se pudo cambiar de rol.');
        }

        Json::ok('Rol cambiado correctamente.');
    }
}
