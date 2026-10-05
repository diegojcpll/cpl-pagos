<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\PortalWeb\Configuracion;

use PortalIntranet\Shared\Repository;

/**
 * Configuración de las secciones de la página de inicio del portal
 * (portal_home_config / portal_home_seleccion) más los catálogos de
 * ítems disponibles para cada sección (banners, popups, accesos
 * rápidos, reconocimientos, convenios). Migrado desde
 * portal-intranet/estructura/pagina_inicio.php + guardar_home_config.php.
 */
final class PaginaInicioRepository extends Repository
{
    /** @return array<string,array<string,mixed>> indexado por hc_seccion */
    public function obtenerConfig(): array
    {
        $filas = $this->consultar('SELECT * FROM portal_home_config');

        $config = [];
        foreach ($filas as $fila) {
            $config[$fila['hc_seccion']] = $fila;
        }

        return $config;
    }

    /** Cuántos banners activos de un tipo ('carrusel' o 'popup') se publican hoy en el portal. */
    public function contarBannersActivos(string $tipo): int
    {
        return (int) $this->ejecutar(
            'SELECT COUNT(*) FROM portal_banner WHERE ban_estado = 1 AND ban_tipo = ?',
            [$tipo]
        )->fetchColumn();
    }

    /** @return array<int,array<string,mixed>> */
    public function obtenerSelecciones(): array
    {
        return $this->consultar(
            'SELECT s.*, c.hc_seccion FROM portal_home_seleccion s
             JOIN portal_home_config c ON s.hs_hc_id = c.hc_id
             ORDER BY s.hs_orden ASC'
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function obtenerBanners(): array
    {
        return $this->consultar(
            "SELECT ban_id as id, ban_nombre as name FROM portal_banner
             WHERE ban_tipo = 'carrusel' AND ban_estado = 1 ORDER BY ban_orden ASC"
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function obtenerPopups(): array
    {
        return $this->consultar(
            "SELECT ban_id as id, ban_nombre as name FROM portal_banner
             WHERE ban_tipo = 'popup' AND ban_estado = 1 ORDER BY ban_nombre ASC"
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function obtenerAccesosRapidos(): array
    {
        return $this->consultar(
            "SELECT ar_id as id, ar_nombre as name FROM portal_acceso_rapido
             WHERE ar_estado = 1 ORDER BY ar_orden ASC"
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function obtenerReconocimientos(): array
    {
        return $this->consultar(
            "SELECT pub_id as id, pub_titulo as name FROM publicacion
             WHERE pub_tc_id = 6 AND pub_estado = 'publicado' ORDER BY pub_fecha_pub DESC"
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function obtenerConvenios(): array
    {
        return $this->consultar(
            "SELECT pub_id as id, pub_titulo as name FROM publicacion
             WHERE pub_tc_id = 5 AND pub_estado = 'publicado' ORDER BY pub_fecha_pub DESC"
        );
    }

    public function actualizarConfigSeccion(
        string $seccion,
        bool $activo,
        string $modo,
        int $cantidad,
        ?string $ordenRotacion
    ): void {
        $this->ejecutar(
            'UPDATE portal_home_config
             SET hc_activo = ?, hc_modo = ?, hc_cantidad = ?, hc_orden_rot = ?
             WHERE hc_seccion = ?',
            [$activo ? 1 : 0, $modo, $cantidad, $ordenRotacion, $seccion]
        );
    }

    public function obtenerHcId(string $seccion): ?int
    {
        $stmt = $this->ejecutar('SELECT hc_id FROM portal_home_config WHERE hc_seccion = ?', [$seccion]);
        $valor = $stmt->fetchColumn();

        return $valor === false ? null : (int) $valor;
    }

    public function limpiarSelecciones(int $hcId): void
    {
        $this->ejecutar('DELETE FROM portal_home_seleccion WHERE hs_hc_id = ?', [$hcId]);
    }

    /** @param array<int,int|string> $items */
    public function insertarSelecciones(int $hcId, string $entidad, array $items): void
    {
        foreach ($items as $indice => $id) {
            if (empty($id)) {
                continue;
            }

            $this->ejecutar(
                'INSERT INTO portal_home_seleccion (hs_hc_id, hs_entidad, hs_entidad_id, hs_orden) VALUES (?, ?, ?, ?)',
                [$hcId, $entidad, $id, $indice]
            );
        }
    }
}
