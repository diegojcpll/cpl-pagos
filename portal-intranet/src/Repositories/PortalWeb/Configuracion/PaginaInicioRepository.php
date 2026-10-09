<?php

declare(strict_types=1);

namespace PortalIntranet\Repositories\PortalWeb\Configuracion;

use PortalIntranet\Shared\Repository;

/**
 * Configuración de las secciones de la página de inicio del portal que se
 * arman con publicaciones (reconocimientos y convenios) y la visibilidad de
 * cada sección (portal_home_config / portal_home_seleccion).
 *
 * Los banners y los accesos rápidos se administran en
 * BannerRepository / AccesoRapidoRepository.
 *
 * Las consultas de publicaciones espejan las de portal-public/home/index.php
 * (mismos campos, mismo filtro y mismo orden) para que la vista previa del
 * panel muestre exactamente lo que verá el público.
 */
final class PaginaInicioRepository extends Repository
{
    /** @return array<string,mixed>|null */
    public function obtenerConfigSeccion(string $seccion): ?array
    {
        return $this->consultarUna(
            'SELECT hc_id, hc_seccion, hc_activo, hc_modo, hc_cantidad
             FROM portal_home_config WHERE hc_seccion = ? LIMIT 1',
            [$seccion]
        );
    }

    /** Modo (automático/manual) y cantidad; no toca si la sección está visible u oculta. */
    public function actualizarModoYCantidad(string $seccion, string $modo, int $cantidad): void
    {
        $this->ejecutar(
            'UPDATE portal_home_config SET hc_modo = ?, hc_cantidad = ? WHERE hc_seccion = ?',
            [$modo, $cantidad, $seccion]
        );
    }

    public function cambiarVisibilidad(string $seccion, bool $activo): void
    {
        $this->ejecutar(
            'UPDATE portal_home_config SET hc_activo = ? WHERE hc_seccion = ?',
            [$activo ? 1 : 0, $seccion]
        );
    }

    /**
     * Ids de las publicaciones elegidas a mano, en el orden en que salen en el portal
     * (el portal público las lee con hs_orden ASC).
     *
     * @return int[]
     */
    public function idsSeleccionados(int $hcId): array
    {
        $filas = $this->consultar(
            "SELECT hs_entidad_id FROM portal_home_seleccion
             WHERE hs_hc_id = ? AND hs_entidad = 'publicacion'
             ORDER BY hs_orden ASC, hs_id ASC",
            [$hcId]
        );

        return array_map(static fn (array $fila): int => (int) $fila['hs_entidad_id'], $filas);
    }

    /**
     * Reemplaza la selección de una sección: el primer id de la lista es el que sale primero
     * en el portal (hs_orden 0).
     *
     * @param int[] $ids
     */
    public function reemplazarSelecciones(int $hcId, array $ids): void
    {
        $this->ejecutar("DELETE FROM portal_home_seleccion WHERE hs_hc_id = ? AND hs_entidad = 'publicacion'", [$hcId]);

        foreach (array_values($ids) as $orden => $id) {
            $this->ejecutar(
                "INSERT INTO portal_home_seleccion (hs_hc_id, hs_entidad, hs_entidad_id, hs_orden) VALUES (?, 'publicacion', ?, ?)",
                [$hcId, $id, $orden]
            );
        }
    }

    /**
     * Reconocimientos publicados (tipo de contenido 7), del más reciente al más antiguo.
     *
     * @return array<int,array<string,mixed>>
     */
    public function publicacionesReconocimiento(): array
    {
        return $this->consultar(
            "SELECT
                p.pub_id,
                p.pub_titulo,
                p.pub_extracto,
                p.pub_fecha_pub,
                MAX(CASE WHEN tc.tcam_nombre = 'Nombre completo'      THEN pcv.pcv_valor END) AS colegiado_nombre,
                MAX(CASE WHEN tc.tcam_nombre = 'Tipo de distincion'   THEN pcv.pcv_valor END) AS tipo_distincion,
                MAX(CASE WHEN tc.tcam_nombre = 'Descripcion / Resena' THEN pcv.pcv_valor END) AS resena,
                MAX(CASE WHEN tc.tcam_nombre = 'Foto del colegiado'   THEN pcv.pcv_valor END) AS ruta_foto
             FROM publicacion p
             LEFT JOIN publicacion_campo_valor pcv ON p.pub_id = pcv.pcv_pub_id
             LEFT JOIN tipo_campo tc ON pcv.pcv_tcam_id = tc.tcam_id
             WHERE p.pub_tc_id = 7
               AND p.pub_estado = 'publicado'
             GROUP BY p.pub_id, p.pub_titulo, p.pub_extracto, p.pub_fecha_pub
             ORDER BY p.pub_fecha_pub DESC"
        );
    }

    /**
     * Convenios publicados (tipo de contenido 5), del más reciente al más antiguo.
     *
     * @return array<int,array<string,mixed>>
     */
    public function publicacionesConvenio(): array
    {
        return $this->consultar(
            "SELECT
                p.pub_id,
                p.pub_titulo,
                p.pub_extracto,
                p.pub_fecha_pub,
                MAX(CASE WHEN LOWER(TRIM(tc.tcam_nombre)) = 'institucion' THEN pcv.pcv_valor END) AS institucion,
                MAX(CASE WHEN m.med_tipo = 'img' THEN m.med_ruta END) AS imagen
             FROM publicacion p
             LEFT JOIN publicacion_campo_valor pcv ON p.pub_id = pcv.pcv_pub_id
             LEFT JOIN tipo_campo tc ON pcv.pcv_tcam_id = tc.tcam_id
             LEFT JOIN publicacion_multimedia pm ON p.pub_id = pm.pm_pub_id
             LEFT JOIN multimedia m ON pm.pm_med_id = m.med_id
             WHERE p.pub_tc_id = 5
               AND p.pub_estado = 'publicado'
             GROUP BY p.pub_id, p.pub_titulo, p.pub_extracto, p.pub_fecha_pub
             ORDER BY p.pub_fecha_pub DESC"
        );
    }
}
