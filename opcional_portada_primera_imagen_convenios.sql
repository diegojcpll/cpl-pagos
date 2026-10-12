-- =============================================================================
-- OPCIONAL: marcar como portada la primera imagen de los CONVENIOS ya publicados
-- Base de datos: rguetvhl_defaultdb (MariaDB). Repetible. Correr DESPUÉS de
-- migracion_portada_publicaciones.sql (o de BD_CAMBIOS_COLEGIADO_Y_PAGOS.sql).
--
-- Desde ahora la imagen de un convenio en el portal público es SOLO la que se
-- marca con la estrellita; sin portada se muestra el logo del CPL. Los convenios
-- que ya existían tienen sus imágenes pero ninguna marcada, así que mostrarían
-- el logo. Este script marca como portada la primera imagen de cada convenio
-- que no tenga ninguna, para que sigan viéndose como hasta ahora. No toca los
-- convenios que ya tengan una portada elegida.
-- =============================================================================

UPDATE `publicacion_multimedia` pm
JOIN (
    SELECT x.pm_pub_id, MIN(x.pm_med_id) AS med_id
    FROM `publicacion_multimedia` x
    JOIN `multimedia` m ON m.med_id = x.pm_med_id AND m.med_tipo = 'img'
    JOIN `publicacion` p ON p.pub_id = x.pm_pub_id AND p.pub_tc_id = 5
    GROUP BY x.pm_pub_id
) primera ON primera.pm_pub_id = pm.pm_pub_id AND primera.med_id = pm.pm_med_id
SET pm.pm_portada = 1
WHERE NOT EXISTS (
    SELECT 1 FROM (SELECT pm_pub_id FROM `publicacion_multimedia` WHERE pm_portada = 1) ya
    WHERE ya.pm_pub_id = pm.pm_pub_id
);
