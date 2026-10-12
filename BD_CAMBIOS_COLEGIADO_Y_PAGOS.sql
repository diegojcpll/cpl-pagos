-- =============================================================================
-- CAMBIOS DE BASE DE DATOS: portal-colegiado + modulo de Pagos
-- Base de datos: rguetvhl_defaultdb (MariaDB) -- ejecutar COMPLETO en phpMyAdmin
-- (pestana SQL). Es REPETIBLE: se puede correr mas de una vez sin duplicar nada.
-- Orden: primero este SQL, despues subir los archivos.
--
--   PARTE 1  portal-colegiado: "Reportar pago" / Mis pagos / avisos personales
--   PARTE 2  Pagos avanzado (intranet): extorno, bitacora, cierre de caja,
--            mora y multas, comprobantes, permisos
-- =============================================================================

SET NAMES utf8mb4;

-- #############################################################################
-- PARTE 1 -- portal-colegiado
-- #############################################################################
-- Migración: "Reportar pago" del portal colegiado (versión repetible, MariaDB)
-- Se puede ejecutar más de una vez sin error ni duplicados.

-- 1. Enlazar un trámite con la deuda que reporta
ALTER TABLE tramite ADD COLUMN IF NOT EXISTS deu_id INT NULL AFTER tra_tipo_tramite_id;
ALTER TABLE tramite ADD INDEX IF NOT EXISTS idx_tramite_deu_id (deu_id);

-- 2. Guardar la forma de pago reportada en el trámite
ALTER TABLE tramite ADD COLUMN IF NOT EXISTS fp_codigo VARCHAR(3) NULL AFTER deu_id;

-- 3. Tipo de trámite "Reporte de pago" (grupo Pagos). El código lo busca por nombre.
INSERT INTO tipo_tramite (tit_grupo, tit_nombre, tit_numero_descargas, tit_activo)
SELECT 'Pagos', 'Reporte de pago', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM tipo_tramite WHERE tit_nombre = 'Reporte de pago');

-- 4. Avisos personales (no solo institucionales) para notificar al colegiado
ALTER TABLE aviso_intranet ADD COLUMN IF NOT EXISTS per_id INT NULL AFTER avi_seccion;
ALTER TABLE aviso_intranet ADD INDEX IF NOT EXISTS idx_aviso_per_id (per_id);


-- #############################################################################
-- PARTE 2 -- Pagos avanzado (intranet)
-- #############################################################################
-- =============================================================================
-- Migración: Pagos avanzado (extorno, bitácora, cierre de caja, mora y multas)
-- Base de datos: rguetvhl_defaultdb  (MariaDB)
--
-- Consolida y reemplaza los scripts del compañero (PAGOS_FASE1_Y_FASE2_COMPLETO,
-- PAGOS_FASE3_FINAL y los 2026_10_01_*), con estas diferencias a propósito:
--   * Sin DELIMITER ni procedimientos almacenados (el hosting los rechaza):
--     se usa ADD COLUMN IF NOT EXISTS / CREATE TABLE IF NOT EXISTS.
--   * Sin DEUDA.ins_id: esa columna YA existe en el servidor.
--   * Nombres con el mismo caso que el servidor Linux (CARGO, PAGO, ...).
--   * Sin datos de demostración.
--
-- Es IDEMPOTENTE: se puede ejecutar más de una vez sin duplicar nada.
-- Se ejecuta completo, de una vez, en phpMyAdmin (pestaña SQL).
-- =============================================================================


-- -----------------------------------------------------------------------------
-- 1) PAGO: estado, referencia y motivo de extorno
-- -----------------------------------------------------------------------------
ALTER TABLE `PAGO`
  ADD COLUMN IF NOT EXISTS `pago_estado` CHAR(1) NOT NULL DEFAULT 'A' COMMENT 'A = activo, X = extornado',
  ADD COLUMN IF NOT EXISTS `pago_referencia` VARCHAR(60) NULL COMMENT 'N. de operacion, voucher',
  ADD COLUMN IF NOT EXISTS `pago_motivo_extorno` VARCHAR(255) NULL;

-- -----------------------------------------------------------------------------
-- 2) Bitácora (auditoría del módulo de Pagos)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `BITACORA` (
  `bit_id` INT(11) NOT NULL AUTO_INCREMENT,
  `bit_fecha` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `usu_id` INT(11) NULL,
  `bit_modulo` VARCHAR(60) NOT NULL,
  `bit_accion` VARCHAR(60) NOT NULL,
  `bit_descripcion` VARCHAR(255) NULL,
  PRIMARY KEY (`bit_id`),
  KEY `idx_bitacora_fecha` (`bit_fecha`),
  KEY `idx_bitacora_usu` (`usu_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3) Cierre de caja
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `CIERRE_CAJA` (
  `cc_id` INT(11) NOT NULL AUTO_INCREMENT,
  `cc_fecha` DATE NOT NULL,
  `tra_id` INT(11) NULL,
  `cc_total_sistema` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `cc_total_declarado` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `cc_diferencia` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `cc_observacion` VARCHAR(255) NULL,
  `usu_id` INT(11) NULL,
  `cc_fecha_registro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`cc_id`),
  KEY `idx_cierre_caja_fecha` (`cc_fecha`),
  KEY `idx_cierre_caja_tra` (`tra_id`),
  CONSTRAINT `fk_cierre_caja_trabajador` FOREIGN KEY (`tra_id`) REFERENCES `TRABAJADOR` (`tra_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `CIERRE_CAJA_DETALLE` (
  `ccd_id` INT(11) NOT NULL AUTO_INCREMENT,
  `cc_id` INT(11) NOT NULL,
  `fp_codigo` VARCHAR(3) NOT NULL,
  `ccd_monto_sistema` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  `ccd_monto_declarado` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`ccd_id`),
  KEY `idx_ccd_cierre` (`cc_id`),
  KEY `idx_ccd_forma_pago` (`fp_codigo`),
  CONSTRAINT `fk_ccd_cierre_caja` FOREIGN KEY (`cc_id`) REFERENCES `CIERRE_CAJA` (`cc_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ccd_forma_pago` FOREIGN KEY (`fp_codigo`) REFERENCES `FORMA_DE_PAGO` (`fp_codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4) Configuración de mora y multas (antes fija en el código)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `CONFIG_MORA` (
  `cfg_clave` VARCHAR(40) NOT NULL,
  `cfg_valor` DECIMAL(10,2) NOT NULL,
  `cfg_descripcion` VARCHAR(120) NULL,
  PRIMARY KEY (`cfg_clave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `CONFIG_MORA` (`cfg_clave`, `cfg_valor`, `cfg_descripcion`) VALUES
  ('tolerancia_inhabilitacion', 3, 'Cuotas vencidas a partir de las cuales se inhabilita'),
  ('limite_suspension', 6, 'Cuotas vencidas a partir de las cuales se suspende'),
  ('monto_multa', 20, 'Monto (S/) de cada multa por mora');

-- -----------------------------------------------------------------------------
-- 5) Conceptos de cobro (no duplica: ING-CUR-EVEN ya existe en el servidor)
-- -----------------------------------------------------------------------------
INSERT INTO `CONCEPTO_COBRO` (`conc_codigo`, `conc_nombre`, `conc_descripcion`, `conc_afecto_igv`, `conc_estado`)
SELECT 'MULTA-MORA', 'Multa por atraso en colegiatura', 'Generada automáticamente por el módulo de Moras y multas.', 0, 1
WHERE NOT EXISTS (SELECT 1 FROM `CONCEPTO_COBRO` WHERE `conc_codigo` = 'MULTA-MORA');

INSERT INTO `CONCEPTO_COBRO` (`conc_codigo`, `conc_nombre`, `conc_descripcion`, `conc_afecto_igv`, `conc_estado`)
SELECT 'ING-CUR-EVEN', 'Inscripción a cursos y eventos', 'Deuda generada desde Gestionar pagos de eventos.', 0, 1
WHERE NOT EXISTS (SELECT 1 FROM `CONCEPTO_COBRO` WHERE `conc_codigo` = 'ING-CUR-EVEN');

-- -----------------------------------------------------------------------------
-- 6) Permisos nuevos y su asignación a Economía, Administración y Finanzas
--    (cargos 9 y 10). El Decano (cargo 1) tiene acceso total sin necesidad de
--    filas. Los demás cargos se asignan desde Gestión de permisos.
--    Los triggers de cargo_permiso invalidan la caché de permisos solos.
--    (Las pantallas Moras y multas, Recalcular habilitación y Cierre de caja
--    tienen cada una su módulo; en los scripts del compañero eran un solo
--    módulo 'pagos_avanzado', que la intranet ya no usa.)
-- -----------------------------------------------------------------------------
INSERT INTO `permiso` (`mod_key`, `perm_key`, `perm_label`)
SELECT v.m, v.k, v.l FROM (
  SELECT 'colegiado_pago' m, 'view' k, 'Ver' l UNION ALL
  SELECT 'colegiado_pago', 'create', 'Registrar deuda' UNION ALL
  SELECT 'colegiado_pago', 'register_payment', 'Registrar pago' UNION ALL
  SELECT 'colegiado_pago', 'delete', 'Eliminar deuda' UNION ALL
  SELECT 'colegiado_pago', 'comprobante_emit', 'Emitir comprobante' UNION ALL
  SELECT 'colegiado_pago', 'comprobante_void', 'Anular comprobante' UNION ALL
  SELECT 'colegiado_pago', 'extorno', 'Extornar pago' UNION ALL
  SELECT 'moras_multas', 'view', 'Ver' UNION ALL
  SELECT 'moras_multas', 'generate', 'Generar multa' UNION ALL
  SELECT 'moras_multas', 'configure', 'Configurar mora y multas' UNION ALL
  SELECT 'recalcular_habilitacion', 'view', 'Ver' UNION ALL
  SELECT 'recalcular_habilitacion', 'recalculate', 'Recalcular habilitación' UNION ALL
  SELECT 'cierre_caja', 'view', 'Ver' UNION ALL
  SELECT 'cierre_caja', 'register', 'Registrar cierre de caja' UNION ALL
  SELECT 'gestionar_pagos_eventos', 'view', 'Ver' UNION ALL
  SELECT 'gestionar_pagos_eventos', 'create', 'Generar deuda' UNION ALL
  SELECT 'gestionar_pagos_eventos', 'register_payment', 'Registrar pago' UNION ALL
  SELECT 'reportes_pagos_colegiado', 'view', 'Ver' UNION ALL
  SELECT 'reportes_pagos_eventos', 'view', 'Ver'
) v
WHERE NOT EXISTS (SELECT 1 FROM `permiso` p WHERE p.mod_key = v.m AND p.perm_key = v.k);

INSERT IGNORE INTO `cargo_permiso` (`cargo_id`, `perm_id`, `allow`)
SELECT c.cargo_id, p.perm_id, 1
FROM `permiso` p
JOIN `CARGO` c ON c.cargo_id IN (9, 10)
WHERE p.mod_key IN ('colegiado_pago', 'moras_multas', 'recalcular_habilitacion', 'cierre_caja',
                    'gestionar_pagos_eventos', 'reportes_pagos_colegiado', 'reportes_pagos_eventos');

-- =============================================================================
-- FIN. Para verificar:
--   DESCRIBE PAGO;                                  -- pago_estado, pago_referencia, pago_motivo_extorno
--   SHOW TABLES LIKE 'BITACORA';  SHOW TABLES LIKE 'CIERRE_CAJA%';  SHOW TABLES LIKE 'CONFIG_MORA';
--   SELECT * FROM CONFIG_MORA;                      -- 3 filas
--   SELECT conc_codigo FROM CONCEPTO_COBRO WHERE conc_codigo IN ('MULTA-MORA','ING-CUR-EVEN');
-- =============================================================================


-- #############################################################################
-- PARTE 3 -- Publicaciones: portada de las imágenes adjuntas (Convenios)
-- #############################################################################
ALTER TABLE `publicacion_multimedia`
  ADD COLUMN IF NOT EXISTS `pm_portada` TINYINT(1) NOT NULL DEFAULT 0
  COMMENT '1 = imagen de portada de la publicación';
