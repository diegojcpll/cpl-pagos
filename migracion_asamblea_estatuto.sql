-- =====================================================================
-- migracion_asamblea_estatuto.sql
-- Ajusta la Asamblea General (Eventos) al Estatuto y al Reglamento:
-- segunda y tercera citación (Reglamento Art. 18), citación en que se realiza,
-- y el acta de la asamblea (Estatuto Art. 43.a, libro de actas).
-- Es REPETIBLE. Respaldar la BD antes.
-- =====================================================================

ALTER TABLE `asamblea` ADD COLUMN IF NOT EXISTS `asam_fecha_segunda`      DATETIME     NULL DEFAULT NULL COMMENT 'Segunda citación si no hay quórum en la primera (Reglamento Art. 18)' AFTER `asam_hora_fin`;
ALTER TABLE `asamblea` ADD COLUMN IF NOT EXISTS `asam_fecha_tercera`      DATETIME     NULL DEFAULT NULL COMMENT 'Tercera citación (Reglamento Art. 18)' AFTER `asam_fecha_segunda`;
ALTER TABLE `asamblea` ADD COLUMN IF NOT EXISTS `asam_citacion_realizada` TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '1, 2 o 3: citación en la que se realizó la asamblea' AFTER `asam_fecha_tercera`;
ALTER TABLE `asamblea` ADD COLUMN IF NOT EXISTS `asam_acta_numero`        VARCHAR(50)  NULL DEFAULT NULL COMMENT 'N° de acta en el libro de actas (Estatuto Art. 43.a)' AFTER `asam_observacion`;
ALTER TABLE `asamblea` ADD COLUMN IF NOT EXISTS `asam_acta_enlace`        VARCHAR(255) NULL DEFAULT NULL COMMENT 'Enlace al acta digitalizada (opcional)' AFTER `asam_acta_numero`;

-- Verificación rápida:
--   SHOW COLUMNS FROM asamblea;
