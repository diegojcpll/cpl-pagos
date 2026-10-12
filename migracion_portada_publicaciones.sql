-- =============================================================================
-- Migración: portada de las imágenes adjuntas de una publicación (Convenios)
-- Base de datos: rguetvhl_defaultdb (MariaDB). REPETIBLE: se puede correr más de
-- una vez sin duplicar nada. Correrla ANTES de subir los archivos.
--
-- Cada imagen adjunta puede marcarse con la estrellita como PORTADA; la que quede
-- marcada es la que se muestra en el portal público. 0 = no es portada.
-- =============================================================================

ALTER TABLE `publicacion_multimedia`
  ADD COLUMN IF NOT EXISTS `pm_portada` TINYINT(1) NOT NULL DEFAULT 0
  COMMENT '1 = imagen de portada de la publicación';
