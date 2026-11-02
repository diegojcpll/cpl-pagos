-- =====================================================================
-- migracion_config_mora_estado.sql
-- Pagos > Administrar > Configuración de moras y multas: estado activo /
-- inactivo de cada ajuste de config_mora. Un ajuste inactivo se ignora y el
-- sistema usa el valor por defecto del Reglamento (3 cuotas inhabilitan,
-- más de 6 suspenden, multa 1.5 % de la UIT). Solo AGREGA una columna; no
-- cambia datos (todos los ajustes quedan activos).
-- Es REPETIBLE. Respaldar la BD antes.
-- =====================================================================

ALTER TABLE `config_mora`
  ADD COLUMN IF NOT EXISTS `cfg_estado` TINYINT(1) NOT NULL DEFAULT 1
  COMMENT '1 activo, 0 inactivo (el sistema usa el valor por defecto del Reglamento)' AFTER `cfg_descripcion`;

-- Verificación rápida:
--   SELECT cfg_clave, cfg_valor, cfg_estado FROM config_mora;
