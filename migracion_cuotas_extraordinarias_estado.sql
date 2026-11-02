-- =====================================================================
-- migracion_cuotas_extraordinarias_estado.sql
-- Pagos > Colegiado > Cuotas extraordinarias: estado activa / inactiva.
-- Inactiva = cobro suspendido (sus deudas pendientes sin pagos se quitan y
-- vuelven a generarse al activarla). Solo AGREGA una columna; no cambia datos
-- (todas las cuotas existentes quedan activas).
-- Es REPETIBLE. Respaldar la BD antes.
-- =====================================================================

ALTER TABLE `cuota_extraordinaria`
  ADD COLUMN IF NOT EXISTS `cex_estado` TINYINT(1) NOT NULL DEFAULT 1
  COMMENT '1 activa (se cobra), 0 inactiva (cobro suspendido)' AFTER `cex_generadas`;

-- Verificación rápida:
--   SHOW COLUMNS FROM cuota_extraordinaria LIKE 'cex_estado';
