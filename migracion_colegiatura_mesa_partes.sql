-- =============================================================================
-- migracion_colegiatura_mesa_partes.sql   (migracion 10)
-- Conecta el tramite de Colegiatura (portal publico) con Mesa de Partes de la
-- intranet, habilita el historial de seguimiento del expediente y agrega el
-- estado "En revision" con su permiso.
--
-- Es IDEMPOTENTE: se puede ejecutar mas de una vez sin duplicar nada.
-- Se ejecuta completo, de una vez, en phpMyAdmin (pestana SQL). Respaldar antes.
-- Nombres de tabla con el MISMO CASO que la BD real (Linux distingue mayusculas):
--   MESA_PARTES y TRAMITE_COLEGIATURA en mayusculas;
--   tramite_colegiatura_etapa, permiso y cargo_permiso en minusculas.
-- =============================================================================

SET NAMES utf8mb4;

-- -----------------------------------------------------------------------------
-- 1) MESA_PARTES: enlace al tramite que origino la solicitud.
--    NULL = solicitud normal de mesa de partes; con valor = vino de Colegiatura.
-- -----------------------------------------------------------------------------
ALTER TABLE `MESA_PARTES`
  ADD COLUMN IF NOT EXISTS `tra_id` INT(11) NULL DEFAULT NULL
    COMMENT 'FK al tramite general (tramite.tra_id). NULL = solicitud propia de mesa de partes' AFTER `mesa_parte_id`;
ALTER TABLE `MESA_PARTES`
  ADD INDEX IF NOT EXISTS `idx_mesa_partes_tra_id` (`tra_id`);

-- -----------------------------------------------------------------------------
-- 2) tramite_colegiatura_etapa: historial procesal (seguimiento del expediente).
--    Lo usa Trazabilidad de expedientes y Mesa de Partes. Mismo esquema que ya usa el modulo
--    de Trazabilidad (etapa y estado son ENUM): si la tabla ya existe, no se toca.
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tramite_colegiatura_etapa` (
  `tce_id`           INT(11) NOT NULL AUTO_INCREMENT,
  `tc_id`            INT(11) NOT NULL,
  `tce_etapa`        ENUM('Mesa de Partes','Comisión Calificadora','Notificación','Dictamen Final','Derivación al Consejo Nacional') NOT NULL,
  `tce_estado_etapa` ENUM('Completado','Observado','En trámite') NOT NULL DEFAULT 'Completado',
  `tce_responsable`  VARCHAR(150) NOT NULL,
  `tce_accion`       TEXT NOT NULL,
  `tce_documento`    VARCHAR(255) NULL,
  `tce_archivo_url`  VARCHAR(255) NULL,
  `tce_fecha_hora`   DATETIME NOT NULL,
  `usu_id`           INT(11) NULL,
  `tce_fecha_registro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`tce_id`),
  KEY `fk_tce_usuario` (`usu_id`),
  KEY `idx_tce_tc_id` (`tc_id`),
  CONSTRAINT `fk_tce_tramite_colegiatura`
    FOREIGN KEY (`tc_id`) REFERENCES `TRAMITE_COLEGIATURA` (`tc_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_tce_usuario`
    FOREIGN KEY (`usu_id`) REFERENCES `usuario` (`usu_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- -----------------------------------------------------------------------------
-- 3) Permiso nuevo de mesa de partes: "Poner en revision". El Decano (cargo 1)
--    tiene acceso total sin filas; los demas cargos se asignan desde Asignar
--    permisos. Se replica a los cargos que ya tienen 'accept'.
-- -----------------------------------------------------------------------------
INSERT INTO `permiso` (`mod_key`, `perm_key`, `perm_label`)
SELECT 'mesa_partes', 'review', 'Poner en revision'
WHERE NOT EXISTS (
  SELECT 1 FROM `permiso` WHERE `mod_key` = 'mesa_partes' AND `perm_key` = 'review'
);

INSERT IGNORE INTO `cargo_permiso` (`cargo_id`, `perm_id`, `allow`)
SELECT cp.cargo_id, pr.perm_id, 1
FROM `cargo_permiso` cp
JOIN `permiso` pa ON pa.perm_id = cp.perm_id AND pa.mod_key = 'mesa_partes' AND pa.perm_key = 'accept'
JOIN `permiso` pr ON pr.mod_key = 'mesa_partes' AND pr.perm_key = 'review'
WHERE cp.allow = 1;

-- =============================================================================
-- Verificacion rapida:
--   SHOW COLUMNS FROM MESA_PARTES LIKE 'tra_id';
--   SHOW TABLES LIKE 'tramite_colegiatura_etapa';
--   SELECT * FROM permiso WHERE mod_key='mesa_partes' AND perm_key='review';
-- =============================================================================
