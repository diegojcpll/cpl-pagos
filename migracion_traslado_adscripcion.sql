-- =====================================================================
-- migracion_traslado_adscripcion.sql
-- Módulo «Traslados de adscripción» (Estatuto/Reglamento Art. 49 a 52):
-- el colegiado que cambia su registro de un Consejo Departamental a otro.
-- Es REPETIBLE (se puede ejecutar más de una vez sin duplicar nada).
-- Respaldar la BD antes. Nombres de tabla con la misma capitalización que el código.
-- =====================================================================

-- 1) Tabla de traslados (saliente = un colegiado de Lambayeque pide irse; entrante = llega desde otra sede)
CREATE TABLE IF NOT EXISTS `traslado_adscripcion` (
  `tas_id`                   INT(11)       NOT NULL AUTO_INCREMENT,
  `tas_tipo`                 ENUM('Saliente','Entrante') NOT NULL,
  `col_id`                   INT(11)       NULL DEFAULT NULL COMMENT 'Saliente: el colegiado. Entrante: se llena al completar.',
  `tas_tipo_dociden`         VARCHAR(1)    NULL DEFAULT NULL,
  `tas_nro_dociden`          VARCHAR(30)   NULL DEFAULT NULL,
  `tas_ape_paterno`          VARCHAR(100)  NULL DEFAULT NULL,
  `tas_ape_materno`          VARCHAR(100)  NULL DEFAULT NULL,
  `tas_nombres`              VARCHAR(150)  NULL DEFAULT NULL,
  `tas_email`                VARCHAR(150)  NULL DEFAULT NULL,
  `tas_celular`              VARCHAR(30)   NULL DEFAULT NULL,
  `tas_sede_origen`          VARCHAR(120)  NOT NULL,
  `tas_sede_destino`         VARCHAR(120)  NOT NULL,
  `tas_nro_registro_origen`  VARCHAR(50)   NULL DEFAULT NULL COMMENT 'N° de registro CPP (el registro se traslada, Art. 49)',
  `tas_doc_expediente`       TINYINT(1)    NOT NULL DEFAULT 0 COMMENT 'Art. 50.a copia legalizada del expediente de incorporación',
  `tas_doc_constancia`       TINYINT(1)    NOT NULL DEFAULT 0 COMMENT 'Art. 50.b constancia de estar al día en los aportes',
  `tas_doc_diploma`          TINYINT(1)    NOT NULL DEFAULT 0 COMMENT 'Art. 50.c copia del diploma de colegiatura',
  `tas_doc_dni`              TINYINT(1)    NOT NULL DEFAULT 0 COMMENT 'Art. 50.d copia del DNI',
  `tas_doc_fotos`            TINYINT(1)    NOT NULL DEFAULT 0 COMMENT 'Art. 50.e dos fotografías',
  `tas_doc_recibo`           TINYINT(1)    NOT NULL DEFAULT 0 COMMENT 'Art. 50.f recibo del derecho de traslado',
  `tas_doc_declaracion`      TINYINT(1)    NOT NULL DEFAULT 0 COMMENT 'Art. 50.g declaración jurada: sin sanción del Tribunal de Honor ni sentencia por delito doloso',
  `tas_doc_ficha`            TINYINT(1)    NOT NULL DEFAULT 0 COMMENT 'Art. 50.h ficha de datos personales actualizada',
  `tas_recibo_nro`           VARCHAR(50)   NULL DEFAULT NULL,
  `tas_recibo_fecha`         DATE          NULL DEFAULT NULL,
  `tas_costo`                DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Derecho de traslado (resolución anual, Art. 50.f). Se reparte 50 % / 50 % (Art. 51)',
  `tas_pagos_adelantados`    DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Pagos adelantados que pasan a la nueva sede (Art. 52)',
  `tas_estado`               ENUM('Solicitado','Aprobado','Rechazado','Completado') NOT NULL DEFAULT 'Solicitado',
  `tas_motivo_rechazo`       VARCHAR(255)  NULL DEFAULT NULL,
  `tas_fecha_solicitud`      DATE          NOT NULL,
  `tas_fecha_aprobacion`     DATE          NULL DEFAULT NULL,
  `tas_fecha_traslado`       DATE          NULL DEFAULT NULL,
  `tas_fecha_aviso_nacional` DATE          NULL DEFAULT NULL COMMENT 'Art. 52: la sede de destino informa al Consejo Directivo Nacional en 2 días hábiles',
  `usu_id`                   INT(11)       NULL DEFAULT NULL,
  `tas_creado`               DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tas_actualizado`          DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`tas_id`),
  KEY `idx_traslado_col` (`col_id`),
  KEY `idx_traslado_estado` (`tas_estado`),
  KEY `idx_traslado_tipo` (`tas_tipo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) Nuevo estado de habilitación «Trasladado»: el colegiado que ya cambió de sede deja de ser de este Consejo.
INSERT INTO `ESTADO_HABILITACION` (`esthab_nombre`, `esthab_abreviatura`, `esthab_estado`)
SELECT 'Trasladado', 'TRL', 1
 WHERE NOT EXISTS (SELECT 1 FROM `ESTADO_HABILITACION` WHERE `esthab_abreviatura` = 'TRL');

-- 3) Permisos del módulo (el Decano tiene acceso total; el resto se asigna en Gestión de permisos)
INSERT INTO `permiso` (`mod_key`, `perm_key`, `perm_label`)
SELECT v.m, v.k, v.l FROM (
  SELECT 'traslados_adscripcion' m, 'view' k, 'Ver' l UNION ALL
  SELECT 'traslados_adscripcion', 'create', 'Registrar traslado' UNION ALL
  SELECT 'traslados_adscripcion', 'edit', 'Editar y gestionar traslado (aprobar, rechazar, completar)' UNION ALL
  SELECT 'traslados_adscripcion', 'delete', 'Eliminar traslado'
) v
WHERE NOT EXISTS (SELECT 1 FROM `permiso` p WHERE p.mod_key = v.m AND p.perm_key = v.k);

-- Verificación rápida:
--   SHOW COLUMNS FROM traslado_adscripcion;
--   SELECT * FROM ESTADO_HABILITACION;            -- debe verse «Trasladado» (TRL)
--   SELECT * FROM permiso WHERE mod_key = 'traslados_adscripcion';
