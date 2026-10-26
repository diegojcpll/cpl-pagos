-- =====================================================================
-- migracion_pagos_correcciones.sql
-- Correcciones del módulo de Pagos (revisión del 24/10/2026):
--   1) PERSONA.per_fecha_nacimiento: el formulario de «Datos generales de
--      personas» la usa y la exige, pero ninguna migración la creaba; en una
--      base sin esa columna la pantalla respondía con error 500.
--   2) Solicitudes de deuda a externos con sustento y aprobación.
--   3) Consultas para ubicar datos incoherentes que el sistema aceptaba
--      antes de esta corrección (solo SELECT: revísalos y corrígelos a mano).
-- Es REPETIBLE. Respaldar la BD antes. Nombres de tabla con la misma
-- capitalización que el código.
-- =====================================================================

-- 1) Fecha de nacimiento de la persona natural / colegiado
ALTER TABLE `PERSONA`
  ADD COLUMN IF NOT EXISTS `per_fecha_nacimiento` DATE NULL AFTER `per_genero`;

-- 2) Solicitudes de deuda a externos (sustento obligatorio + aprobación)
-- Una deuda manual a una persona que NO es colegiada no se crea directo: queda
-- como solicitud con su sustento y solo se convierte en DEUDA cuando la aprueba
-- un usuario distinto al que la pidió. Mientras está pendiente no aparece en
-- ningún reporte (no existe en DEUDA).
CREATE TABLE IF NOT EXISTS `deuda_solicitud` (
  `ds_id`                 INT(11)       NOT NULL AUTO_INCREMENT,
  `per_id`                INT(11)       NOT NULL,
  `conc_id`               INT(11)       NOT NULL,
  `ds_monto`              DECIMAL(12,2) NOT NULL,
  `ds_fecha_vencimiento`  DATE          NOT NULL,
  `ds_descripcion`        VARCHAR(255)  NULL,
  `ds_sustento`           VARCHAR(500)  NOT NULL COMMENT 'Por qué se le cobra (servicio, solicitud, documento de respaldo)',
  `ds_estado`             CHAR(1)       NOT NULL DEFAULT 'P' COMMENT 'P pendiente, A aprobada, R rechazada',
  `ds_usu_solicita`       INT(11)       NULL,
  `ds_fecha_solicitud`    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ds_usu_resuelve`       INT(11)       NULL,
  `ds_fecha_resolucion`   DATETIME      NULL,
  `ds_motivo_rechazo`     VARCHAR(255)  NULL,
  `deu_id`                INT(11)       NULL COMMENT 'Deuda creada al aprobar',
  PRIMARY KEY (`ds_id`),
  KEY `idx_deuda_solicitud_estado` (`ds_estado`),
  KEY `idx_deuda_solicitud_per` (`per_id`),
  CONSTRAINT `fk_deuda_solicitud_per` FOREIGN KEY (`per_id`) REFERENCES `PERSONA` (`per_id`),
  CONSTRAINT `fk_deuda_solicitud_conc` FOREIGN KEY (`conc_id`) REFERENCES `CONCEPTO_COBRO` (`conc_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Permiso para aprobar o rechazar (el Decano tiene acceso total). Se da a los cargos
-- de Economía, Administración y Finanzas (9 y 10); el resto se asigna en Gestión de permisos.
INSERT INTO `permiso` (`mod_key`, `perm_key`, `perm_label`)
SELECT 'colegiado_pago', 'deuda_aprobar', 'Aprobar o rechazar deudas a externos'
WHERE NOT EXISTS (SELECT 1 FROM `permiso` WHERE `mod_key` = 'colegiado_pago' AND `perm_key` = 'deuda_aprobar');

INSERT IGNORE INTO `cargo_permiso` (`cargo_id`, `perm_id`, `allow`)
SELECT c.cargo_id, p.perm_id, 1
  FROM `cargo` c
  JOIN `permiso` p ON p.mod_key = 'colegiado_pago' AND p.perm_key = 'deuda_aprobar'
 WHERE c.cargo_id IN (9, 10);

-- 3) Datos que conviene revisar
-- Deudas sin vencimiento o con fecha inválida (nunca entran en mora)
SELECT deu_id, per_id, conc_id, deu_monto_original, deu_fecha_vencimiento
  FROM `DEUDA`
 WHERE deu_saldo > 0 AND (deu_fecha_vencimiento IS NULL OR deu_fecha_vencimiento = '0000-00-00');

-- Cierres de caja con fecha inválida, futura o con monto declarado negativo
SELECT cc_id, cc_fecha, cc_total_declarado
  FROM `CIERRE_CAJA`
 WHERE cc_fecha = '0000-00-00' OR cc_fecha > CURDATE() OR cc_total_declarado < 0;

-- Personas naturales/colegiados con razón social guardada (solo la jurídica la tiene)
SELECT per_id, per_tipo_persona, per_nro_dociden, per_razon_social
  FROM `PERSONA`
 WHERE per_tipo_persona <> 'E' AND per_razon_social IS NOT NULL AND per_razon_social <> '';

-- Pagos cobrados con una forma de pago que hoy está desactivada
SELECT p.pago_id, p.pago_fecha, p.fp_codigo, p.pago_total_pagado
  FROM `PAGO` p
  JOIN `FORMA_DE_PAGO` f ON f.fp_codigo = p.fp_codigo
 WHERE p.pago_estado = 'A' AND f.fp_estado = 0;
