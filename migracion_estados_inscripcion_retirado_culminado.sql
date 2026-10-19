-- =====================================================================
-- migracion_estados_inscripcion_retirado_culminado.sql   (migracion 13)
-- Estados de la inscripción a cursos y eventos: pasan a ser Inscrito, Retirado y Culminado (antes Inscrito y Cancelado).
--   I Inscrito  : cuenta (cobro, asistencia, certificado) y está vigente.
--   R Retirado  : ya no cuenta ni está vigente (libera el cupo). NO devuelve lo pagado; la deuda sin pagar se anula.
--   C Culminado : completó el curso o evento; sigue contando (certificado) y vigente.
-- IMPORTANTE: la letra «C» cambia de significado (antes Cancelado, ahora Culminado): las inscripciones que estaban
-- «Canceladas» pasan a «Retirado» (R) ANTES de cambiar el nombre de «C».
-- Es REPETIBLE. Respaldar la BD antes. Ejecutar DESPUÉS de migracion_estado_inscripcion.sql.
-- =====================================================================

SET NAMES utf8mb4;

-- 1) Los cancelados pasan a Retirado (solo mientras «C» siga siendo «Cancelado»: así se puede repetir sin dañar nada).
UPDATE `INSCRIPCION` i
   SET i.`ins_estado` = 'R'
 WHERE i.`ins_estado` = 'C'
   AND EXISTS (SELECT 1 FROM `estado_inscripcion` e WHERE e.`esi_codigo` = 'C' AND e.`esi_nombre` = 'Cancelado');

-- 2) Catálogo de estados
INSERT IGNORE INTO `estado_inscripcion` (`esi_codigo`, `esi_nombre`, `esi_cuenta`, `esi_vigente`, `esi_orden`, `esi_estado`) VALUES
  ('R', 'Retirado', 0, 0, 2, 1);

UPDATE `estado_inscripcion`
   SET `esi_nombre` = 'Culminado', `esi_cuenta` = 1, `esi_vigente` = 1, `esi_orden` = 3, `esi_estado` = 1
 WHERE `esi_codigo` = 'C';

-- Verificación rápida:
--   SELECT * FROM estado_inscripcion ORDER BY esi_orden;
--   SELECT ins_estado, COUNT(*) FROM INSCRIPCION GROUP BY ins_estado;
