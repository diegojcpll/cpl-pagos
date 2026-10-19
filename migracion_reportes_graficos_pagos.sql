-- =============================================================================
-- migracion_reportes_graficos_pagos.sql   (migracion 12)
-- Reportes gráficos de Pagos (Pagos > Reportes gráficos, 8 reportes): crea el permiso «Ver» del módulo
-- reportes_graficos_pagos (la misma fila que crearía «Asignar permisos») y lo otorga a los cargos de
-- Economía/Administración/Finanzas (9 y 10). El Decano (cargo 1) ya ve todo sin esta fila.
-- No crea tablas: los reportes solo leen PAGO, DETALLE_PAGO, DEUDA, COMPROBANTE_DE_PAGO, CIERRE_CAJA,
-- CURSO_EVENTO, INSCRIPCION, etc.
-- Es REPETIBLE. Nombres con el caso real de la BD (Linux distingue mayusculas): CARGO en mayusculas;
-- permiso, cargo_permiso y permisos_version en minusculas.
-- =============================================================================

SET NAMES utf8mb4;

INSERT INTO `permiso` (`mod_key`, `perm_key`, `perm_label`)
SELECT 'reportes_graficos_pagos', 'view', 'Ver'
WHERE NOT EXISTS (SELECT 1 FROM `permiso` p WHERE p.mod_key = 'reportes_graficos_pagos' AND p.perm_key = 'view');

INSERT IGNORE INTO `cargo_permiso` (`cargo_id`, `perm_id`, `allow`)
SELECT c.cargo_id, p.perm_id, 1
FROM `permiso` p JOIN `CARGO` c ON c.cargo_id IN (9, 10)
WHERE p.mod_key = 'reportes_graficos_pagos';

UPDATE `permisos_version` SET `updated_at` = NOW() WHERE `id` = 1;

-- Verificacion rapida:
--   SELECT * FROM permiso WHERE mod_key = 'reportes_graficos_pagos';
