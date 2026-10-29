-- =====================================================================
-- migracion_parametros_economicos.sql
-- Pagos > Administrar > Parámetros económicos: nuevos valores por año
-- (porcentaje de reincorporación, multas por no votar y por inasistencia a
-- asamblea, y valor de la cuota). Solo AGREGA columnas; no borra ni cambia datos.
-- Es REPETIBLE. Respaldar la BD antes.
-- =====================================================================

ALTER TABLE `parametro_economico`
  ADD COLUMN IF NOT EXISTS `pe_pct_reincorporacion` DECIMAL(6,3) NOT NULL DEFAULT 1.500 AFTER `pe_uit`,
  ADD COLUMN IF NOT EXISTS `pe_multa_no_votar` DECIMAL(10,2) NULL AFTER `pe_pct_reincorporacion`,
  ADD COLUMN IF NOT EXISTS `pe_multa_inasistencia` DECIMAL(10,2) NULL AFTER `pe_multa_no_votar`,
  ADD COLUMN IF NOT EXISTS `pe_valor_cuota` DECIMAL(10,2) NULL AFTER `pe_carne`;

-- Verificación rápida:
--   SHOW COLUMNS FROM parametro_economico;
