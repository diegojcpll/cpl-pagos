-- =====================================================================
-- migracion_config_mora_suspension.sql
-- Configuración de moras y multas: la suspensión es con MÁS DE 6 cuotas
-- vencidas (Reglamento Art. 70), o sea desde la 7.ª. Antes estaba en 6.
-- Solo cambia ese valor. Es REPETIBLE. Respaldar la BD antes.
-- =====================================================================

SET NAMES utf8mb4;

UPDATE `config_mora`
   SET `cfg_valor` = 7,
       `cfg_descripcion` = 'Cuotas vencidas a partir de las cuales se suspende (más de 6, Reglamento Art. 70)'
 WHERE `cfg_clave` = 'limite_suspension';

-- Verificación rápida:
--   SELECT cfg_clave, cfg_valor FROM config_mora WHERE cfg_clave = 'limite_suspension';
