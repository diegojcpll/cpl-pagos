-- =====================================================================
-- migracion_renuncia_orden.sql
-- Módulo «Renuncias a la Orden» (Estatuto Art. 24.a y 88.d): el colegiado que
-- renuncia, de forma definitiva, a la Orden Profesional y es retirado del
-- registro. Es REPETIBLE. Respaldar la BD antes. Nombres de tabla con la
-- misma capitalización que el código.
-- =====================================================================

-- 1) Tabla de renuncias
CREATE TABLE IF NOT EXISTS `renuncia_orden` (
  `ren_id`               INT(11)      NOT NULL AUTO_INCREMENT,
  `col_id`               INT(11)      NOT NULL,
  `ren_motivo`           VARCHAR(500) NULL DEFAULT NULL,
  `ren_medio`            ENUM('Escrito','Plataforma virtual') NOT NULL DEFAULT 'Escrito',
  `ren_doc_carta`        TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Art. 24.a: solicitud de parte, definitiva, firmada por el colegiado',
  `ren_carne_devuelto`   TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Devolución del carné y la credencial (Art. 9)',
  `ren_resolucion_nro`   VARCHAR(100) NULL DEFAULT NULL,
  `ren_resolucion_fecha` DATE         NULL DEFAULT NULL,
  `ren_estado`           ENUM('Solicitada','Aceptada','Rechazada') NOT NULL DEFAULT 'Solicitada',
  `ren_motivo_rechazo`   VARCHAR(255) NULL DEFAULT NULL,
  `ren_estado_anterior`  INT(11)      NULL DEFAULT NULL COMMENT 'esthab_id que tenía el colegiado al aceptarse (solo informativo)',
  `ren_fecha_solicitud`  DATE         NOT NULL,
  `ren_fecha_retiro`     DATE         NULL DEFAULT NULL COMMENT 'Art. 88.d: retiro inmediato de la inscripción del registro',
  `usu_id`               INT(11)      NULL DEFAULT NULL,
  `ren_creado`           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `ren_actualizado`      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ren_id`),
  KEY `idx_renuncia_col` (`col_id`),
  KEY `idx_renuncia_estado` (`ren_estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) Nuevo estado de habilitación «Retirado»: el colegiado que renunció ya no figura en el registro.
INSERT INTO `ESTADO_HABILITACION` (`esthab_nombre`, `esthab_abreviatura`, `esthab_estado`)
SELECT 'Retirado', 'RET', 1
 WHERE NOT EXISTS (SELECT 1 FROM `ESTADO_HABILITACION` WHERE `esthab_abreviatura` = 'RET');

-- 3) Permisos del módulo (el Decano tiene acceso total; el resto se asigna en Gestión de permisos)
INSERT INTO `permiso` (`mod_key`, `perm_key`, `perm_label`)
SELECT v.m, v.k, v.l FROM (
  SELECT 'renuncias_orden' m, 'view' k, 'Ver' l UNION ALL
  SELECT 'renuncias_orden', 'create', 'Registrar renuncia' UNION ALL
  SELECT 'renuncias_orden', 'edit', 'Editar y gestionar renuncia (aceptar, rechazar)' UNION ALL
  SELECT 'renuncias_orden', 'delete', 'Eliminar solicitud de renuncia'
) v
WHERE NOT EXISTS (SELECT 1 FROM `permiso` p WHERE p.mod_key = v.m AND p.perm_key = v.k);

-- Verificación rápida:
--   SHOW COLUMNS FROM renuncia_orden;
--   SELECT * FROM ESTADO_HABILITACION;            -- debe verse «Retirado» (RET)
--   SELECT * FROM permiso WHERE mod_key = 'renuncias_orden';
