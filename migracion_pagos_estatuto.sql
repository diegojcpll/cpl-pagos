-- =====================================================================
-- migracion_pagos_estatuto.sql
-- Pagos alineado al Estatuto y al Reglamento (régimen económico, Art. 99 a 105 y Reglamento 40, 41, 48, 51, 57, 69 a 75):
--   1) parametro_economico: valores POR AÑO que el Estatuto deja variables (UIT, inflación anual que topa la cuota mensual,
--      ratificación de la cuota por la Asamblea).
--   2) concepto_regla: reglas por concepto de cobro (% de la UIT que fija el Estatuto y % que corresponde al Consejo Nacional).
--   3) cuota_extraordinaria: cuotas extraordinarias aprobadas por la Asamblea (Art. 99.d y 100.b).
--   4) Concepto «Renovación de carné» (Reglamento Art. 57) y concepto «Cuota extraordinaria» genérico.
-- Es REPETIBLE. Respaldar la BD antes. Ejecutar DESPUÉS de las migraciones anteriores.
-- =====================================================================

-- 1) Parámetros económicos por año
CREATE TABLE IF NOT EXISTS `parametro_economico` (
  `pe_anio`               SMALLINT(6)   NOT NULL,
  `pe_uit`                DECIMAL(12,2) NOT NULL COMMENT 'Valor de la UIT del año (S/)',
  `pe_inflacion`          DECIMAL(6,3)  NULL DEFAULT NULL COMMENT '% de inflación anual: tope del aumento de la cuota mensual (Reglamento Art. 40). NULL = sin tope cargado',
  `pe_cuota_ratificada`   TINYINT(1)    NOT NULL DEFAULT 0 COMMENT '1 = la Asamblea ratificó la cuota del año (Reglamento Art. 40)',
  `pe_ratificacion_fecha` DATE          NULL DEFAULT NULL,
  `pe_ratificacion_acta`  VARCHAR(80)   NULL DEFAULT NULL COMMENT 'N.° de acta o acuerdo de la Asamblea',
  `pe_nota`               VARCHAR(255)  NULL DEFAULT NULL,
  PRIMARY KEY (`pe_anio`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `parametro_economico`
  ADD COLUMN IF NOT EXISTS `pe_carne` DECIMAL(10,2) NULL DEFAULT NULL COMMENT 'Derecho de renovación del carné del año (S/), fijado por resolución aprobada por la Asamblea (Reglamento Art. 57). NULL = sin tarifa cargada' AFTER `pe_inflacion`;

INSERT IGNORE INTO `parametro_economico` (`pe_anio`, `pe_uit`, `pe_nota`) VALUES
  (2026, 5500.00, 'UIT 2026. Verificar con la norma vigente y corregir aquí si cambia.');

-- 2) Conceptos nuevos / renombrados
UPDATE `CONCEPTO_COBRO` SET `conc_nombre` = 'Cuota extraordinaria', `conc_descripcion` = 'Aprobada por la Asamblea (Estatuto Art. 99.d y 100.b)'
 WHERE `conc_codigo` = 'COL-CUO-EXTR' AND `conc_nombre` LIKE 'Cuota extraordinaria %';

INSERT INTO `CONCEPTO_COBRO` (`conc_codigo`, `conc_nombre`, `conc_descripcion`, `conc_afecto_igv`, `conc_estado`)
SELECT 'COL-DER-CARN', 'Renovación de carné', 'Renovación obligatoria cada 2 años (Estatuto Art. 99.f; Reglamento Art. 57)', 0, 1
 WHERE NOT EXISTS (SELECT 1 FROM `CONCEPTO_COBRO` WHERE `conc_codigo` = 'COL-DER-CARN');

-- 3) Reglas por concepto
CREATE TABLE IF NOT EXISTS `concepto_regla` (
  `conc_id`         INT(11)       NOT NULL,
  `rg_pct_uit`      DECIMAL(6,3)  NULL DEFAULT NULL COMMENT 'Si el Estatuto fija el monto como % de la UIT (p. ej. 10 = 10 % de la UIT)',
  `rg_pct_nacional` DECIMAL(5,2)  NULL DEFAULT NULL COMMENT '% de lo cobrado que corresponde al Consejo Directivo Nacional',
  `rg_base`         VARCHAR(160)  NULL DEFAULT NULL COMMENT 'Base legal',
  PRIMARY KEY (`conc_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `concepto_regla` (`conc_id`, `rg_pct_uit`, `rg_pct_nacional`, `rg_base`)
SELECT conc_id, NULL, 30, 'Estatuto Art. 99.a y 100.a; Reglamento Art. 41: 30 % Consejo Nacional, 70 % Departamental'
  FROM `CONCEPTO_COBRO` WHERE `conc_codigo` = 'COL-DER-INSC';
INSERT IGNORE INTO `concepto_regla` (`conc_id`, `rg_pct_uit`, `rg_pct_nacional`, `rg_base`)
SELECT conc_id, NULL, 40, 'Reglamento Art. 57: 60 % Departamental, 40 % Consejo Nacional'
  FROM `CONCEPTO_COBRO` WHERE `conc_codigo` = 'COL-DER-CARN';
INSERT IGNORE INTO `concepto_regla` (`conc_id`, `rg_pct_uit`, `rg_pct_nacional`, `rg_base`)
SELECT conc_id, NULL, 50, 'Reglamento Art. 51 y Estatuto Art. 99.l y 100.e: 50 % para cada Consejo'
  FROM `CONCEPTO_COBRO` WHERE `conc_codigo` = 'COL-DER-TRAS';
INSERT IGNORE INTO `concepto_regla` (`conc_id`, `rg_pct_uit`, `rg_pct_nacional`, `rg_base`)
SELECT conc_id, 10, 100, 'Estatuto Art. 99.e; Reglamento Art. 75: 10 % de la UIT, se deposita en las cuentas del Consejo Nacional'
  FROM `CONCEPTO_COBRO` WHERE `conc_codigo` = 'COL-DER-APEL';
INSERT IGNORE INTO `concepto_regla` (`conc_id`, `rg_pct_uit`, `rg_pct_nacional`, `rg_base`)
SELECT conc_id, 1.5, NULL, 'Reglamento Art. 70: multa de 1.5 % de la UIT para la reincorporación (más de 6 cuotas)'
  FROM `CONCEPTO_COBRO` WHERE `conc_codigo` = 'COL-DER-RE6M';
INSERT IGNORE INTO `concepto_regla` (`conc_id`, `rg_pct_uit`, `rg_pct_nacional`, `rg_base`)
SELECT conc_id, 1.5, NULL, 'Reglamento Art. 70: multa de 1.5 % de la UIT por mora'
  FROM `CONCEPTO_COBRO` WHERE `conc_codigo` = 'MULTA-MORA';

-- 4) Cuotas extraordinarias aprobadas por la Asamblea
CREATE TABLE IF NOT EXISTS `cuota_extraordinaria` (
  `cex_id`          INT(11)       NOT NULL AUTO_INCREMENT,
  `cex_nombre`      VARCHAR(120)  NOT NULL COMMENT 'Nombre de la cuota (p. ej. «Cuota extraordinaria Jul-2026»)',
  `cex_monto`       DECIMAL(12,2) NOT NULL,
  `cex_vencimiento` DATE          NOT NULL,
  `cex_acta`        VARCHAR(80)   NOT NULL COMMENT 'Acuerdo de Asamblea que la aprueba',
  `cex_fecha_acta`  DATE          NOT NULL,
  `cex_generadas`   INT(11)       NOT NULL DEFAULT 0 COMMENT 'Deudas creadas al generarla',
  `cex_usuario`     VARCHAR(100)  NULL DEFAULT NULL,
  `cex_fecha`       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`cex_id`),
  UNIQUE KEY `uq_cuota_extraordinaria_nombre` (`cex_nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Verificación rápida:
--   SELECT * FROM parametro_economico;
--   SELECT c.conc_codigo, r.* FROM concepto_regla r JOIN CONCEPTO_COBRO c ON c.conc_id = r.conc_id;
