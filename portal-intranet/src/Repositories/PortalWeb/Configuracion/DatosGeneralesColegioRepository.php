<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\PortalWeb\Configuracion;

use PortalIntranet\Shared\Repository;

/**
 * Acceso a datos de CDL_DATOS_GENERALES -- registro único (1 sola fila,
 * el consejo departamental de este colegio). Solo toca las columnas de
 * identidad legal (cdl_ruc, cdl_razon_social_sunat, cdl_nombre,
 * cdl_registro_pj, cdl_fecha_fundacion, cdl_estado); las de
 * contacto/logos las administra Identidad visual (configuracion.php),
 * sin tocarlas aquí -- mismo criterio que ya tenía api/datos_generales_colegio.php.
 */
final class DatosGeneralesColegioRepository extends Repository
{
    private const SELECT = 'SELECT cdl_id, cdl_ruc, cdl_razon_social_sunat, cdl_nombre, cdl_registro_pj, cdl_fecha_fundacion, cdl_estado FROM CDL_DATOS_GENERALES';

    /** @return array<string,mixed>|null */
    public function obtener(): ?array
    {
        return $this->consultarUna(self::SELECT . ' ORDER BY cdl_id ASC LIMIT 1');
    }

    public function actualizar(
        int $id,
        string $ruc,
        string $razonSocial,
        string $nombre,
        string $registroPj,
        ?string $fechaFundacion,
        string $estado
    ): void {
        $this->ejecutar(
            'UPDATE CDL_DATOS_GENERALES SET
                cdl_ruc = ?, cdl_razon_social_sunat = ?, cdl_nombre = ?,
                cdl_registro_pj = ?, cdl_fecha_fundacion = ?, cdl_estado = ?
             WHERE cdl_id = ?',
            [$ruc, $razonSocial, $nombre, $registroPj, $fechaFundacion, $estado, $id]
        );
    }

    /**
     * No debería ocurrir en la práctica (ya existe 1 fila real), pero
     * cubre el caso de una instalación nueva sin fila todavía -- crea
     * solo con las columnas de este formulario, dejando las de
     * contacto/logos en su valor por defecto hasta que se completen
     * desde Identidad visual.
     */
    public function crear(
        string $ruc,
        string $razonSocial,
        string $nombre,
        string $registroPj,
        ?string $fechaFundacion,
        string $estado
    ): int {
        $this->ejecutar(
            'INSERT INTO CDL_DATOS_GENERALES (cdl_ruc, cdl_razon_social_sunat, cdl_nombre, cdl_registro_pj, cdl_fecha_fundacion, cdl_estado)
             VALUES (?, ?, ?, ?, ?, ?)',
            [$ruc, $razonSocial, $nombre, $registroPj, $fechaFundacion, $estado]
        );

        return (int) $this->conexion()->lastInsertId();
    }
}
