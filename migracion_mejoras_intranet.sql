-- =============================================================================
-- migracion_mejoras_intranet.sql   (migracion 11)
-- Mejoras de la lista de pendientes del intranet:
--   1) TIPO_DOC_IDENTIDAD: largo minimo/maximo y "solo numeros" por tipo de documento
--      (una sola regla para todos los formularios: DNI 8, RUC 11, CE, pasaporte...).
--   2) usuario_cargo: vigencia por fechas (delegacion de roles). NULL en ambas = siempre disponible.
--   3) correo_cola: registro y reintento de los correos que envia el sistema.
-- Es REPETIBLE. Respaldar la BD antes. Ejecutar DESPUES de las migraciones anteriores.
-- Nombres de tabla con el MISMO CASO que la BD real (Linux distingue mayusculas):
--   TIPO_DOC_IDENTIDAD y CARGO en mayusculas; usuario_cargo y correo_cola en minusculas.
-- =============================================================================

SET NAMES utf8mb4;

-- -----------------------------------------------------------------------------
-- 1) Largo por tipo de documento
-- -----------------------------------------------------------------------------
ALTER TABLE `TIPO_DOC_IDENTIDAD`
  ADD COLUMN IF NOT EXISTS `tipo_dociden_long_min` TINYINT UNSIGNED NOT NULL DEFAULT 1
    COMMENT 'Cantidad minima de caracteres del numero de documento';
ALTER TABLE `TIPO_DOC_IDENTIDAD`
  ADD COLUMN IF NOT EXISTS `tipo_dociden_long_max` TINYINT UNSIGNED NOT NULL DEFAULT 20
    COMMENT 'Cantidad maxima de caracteres del numero de documento';
ALTER TABLE `TIPO_DOC_IDENTIDAD`
  ADD COLUMN IF NOT EXISTS `tipo_dociden_solo_numeros` TINYINT(1) NOT NULL DEFAULT 0
    COMMENT '1 = el numero solo admite digitos; 0 = admite letras y numeros';

-- Valores iniciales (solo si aun estan los de fabrica: 1 a 20, letras y numeros). Si ya se ajustaron desde el
-- mantenimiento «Tipos de documento», esta migracion no los pisa.
UPDATE `TIPO_DOC_IDENTIDAD` SET `tipo_dociden_long_min` = 8,  `tipo_dociden_long_max` = 8,  `tipo_dociden_solo_numeros` = 1
 WHERE `tipo_dociden_abreviatura` = 'DNI' AND `tipo_dociden_long_min` = 1 AND `tipo_dociden_long_max` = 20;
UPDATE `TIPO_DOC_IDENTIDAD` SET `tipo_dociden_long_min` = 9,  `tipo_dociden_long_max` = 12, `tipo_dociden_solo_numeros` = 0
 WHERE `tipo_dociden_abreviatura` = 'CE'  AND `tipo_dociden_long_min` = 1 AND `tipo_dociden_long_max` = 20;
UPDATE `TIPO_DOC_IDENTIDAD` SET `tipo_dociden_long_min` = 11, `tipo_dociden_long_max` = 11, `tipo_dociden_solo_numeros` = 1
 WHERE `tipo_dociden_abreviatura` = 'RUC' AND `tipo_dociden_long_min` = 1 AND `tipo_dociden_long_max` = 20;
UPDATE `TIPO_DOC_IDENTIDAD` SET `tipo_dociden_long_min` = 6,  `tipo_dociden_long_max` = 12, `tipo_dociden_solo_numeros` = 0
 WHERE `tipo_dociden_abreviatura` = 'PAS' AND `tipo_dociden_long_min` = 1 AND `tipo_dociden_long_max` = 20;
UPDATE `TIPO_DOC_IDENTIDAD` SET `tipo_dociden_long_min` = 9,  `tipo_dociden_long_max` = 15, `tipo_dociden_solo_numeros` = 0
 WHERE `tipo_dociden_abreviatura` IN ('TAM', 'PTP') AND `tipo_dociden_long_min` = 1 AND `tipo_dociden_long_max` = 20;

-- -----------------------------------------------------------------------------
-- 2) Vigencia de los cargos de un usuario (delegacion). NULL/NULL = siempre disponible.
-- -----------------------------------------------------------------------------
ALTER TABLE `usuario_cargo`
  ADD COLUMN IF NOT EXISTS `uc_vigente_desde` DATE NULL DEFAULT NULL
    COMMENT 'Desde cuando puede usar este cargo (NULL = desde siempre)';
ALTER TABLE `usuario_cargo`
  ADD COLUMN IF NOT EXISTS `uc_vigente_hasta` DATE NULL DEFAULT NULL
    COMMENT 'Hasta cuando puede usar este cargo, inclusive (NULL = sin limite)';
ALTER TABLE `usuario_cargo`
  ADD COLUMN IF NOT EXISTS `uc_motivo` VARCHAR(160) NULL DEFAULT NULL
    COMMENT 'Motivo de la delegacion (p. ej. «Encargo del Decano»)';

-- -----------------------------------------------------------------------------
-- 3) Cola de correos
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `correo_cola` (
  `cor_id`             INT(11)      NOT NULL AUTO_INCREMENT,
  `cor_para`           VARCHAR(190) NOT NULL,
  `cor_asunto`         VARCHAR(250) NOT NULL,
  `cor_referencia`     VARCHAR(60)  NULL DEFAULT NULL,
  `cor_estado`         ENUM('Enviado','Sin configurar','Fallido') NOT NULL,
  `cor_intentos`       TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `cor_error`          VARCHAR(250) NULL DEFAULT NULL,
  `cor_contenido`      MEDIUMTEXT   NULL DEFAULT NULL COMMENT 'Solo mientras esta Fallido: cuerpo y adjuntos para reintentar',
  `cor_fecha`          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `cor_ultimo_intento` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`cor_id`),
  KEY `idx_cor_estado` (`cor_estado`, `cor_intentos`),
  KEY `idx_cor_fecha` (`cor_fecha`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Verificacion rapida:
--   SELECT tipo_dociden_abreviatura, tipo_dociden_long_min, tipo_dociden_long_max, tipo_dociden_solo_numeros FROM TIPO_DOC_IDENTIDAD;
--   SHOW COLUMNS FROM usuario_cargo;
--   SHOW TABLES LIKE 'correo_cola';
-- =============================================================================
