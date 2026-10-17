-- =====================================================================
-- migracion_exoneracion_cuotas.sql
-- Módulo «Exoneración de cuotas» (Reglamento, Título VIII, Art. 76 a 79):
-- el colegiado que no puede ejercer (salud, ausencia del país u otra causal
-- interna) solicita no pagar las cuotas ordinarias.
-- Es REPETIBLE. Respaldar la BD antes. Nombres de tabla con la misma
-- capitalización que el código.
-- =====================================================================

-- 1) Tabla de exoneraciones
CREATE TABLE IF NOT EXISTS `exoneracion_cuota` (
  `exo_id`                 INT(11)       NOT NULL AUTO_INCREMENT,
  `col_id`                 INT(11)       NOT NULL,
  `exo_causal`             ENUM('Salud','Ausencia del país','Otra') NOT NULL COMMENT 'Art. 76: salud, ausencia de más de 6 meses u otras normas internas',
  `exo_detalle`            VARCHAR(500)  NULL DEFAULT NULL,
  `exo_ausencia_desde`     DATE          NULL DEFAULT NULL,
  `exo_ausencia_hasta`     DATE          NULL DEFAULT NULL,
  `exo_solicitante`        ENUM('Colegiado','Representante') NOT NULL DEFAULT 'Colegiado' COMMENT 'Art. 77: el colegiado o su representante acreditado',
  `exo_repr_nombre`        VARCHAR(150)  NULL DEFAULT NULL,
  `exo_repr_documento`     VARCHAR(30)   NULL DEFAULT NULL,
  `exo_medio`              ENUM('Escrito','Plataforma virtual') NOT NULL DEFAULT 'Escrito' COMMENT 'Art. 77',
  `exo_doc_sustento`       TINYINT(1)    NOT NULL DEFAULT 0 COMMENT 'Art. 78.a documentos que demuestran la veracidad',
  `exo_doc_no_adeudo`      TINYINT(1)    NOT NULL DEFAULT 0 COMMENT 'Art. 78.b constancia de no adeudos de la Dirección de Economía',
  `exo_doc_tasa`           TINYINT(1)    NOT NULL DEFAULT 0 COMMENT 'Art. 78.c recibo de pago de la tasa',
  `exo_doc_aporte`         TINYINT(1)    NOT NULL DEFAULT 0 COMMENT 'Art. 78.d recibo de la aportación mensual adelantada',
  `exo_tasa_recibo`        VARCHAR(50)   NULL DEFAULT NULL,
  `exo_aporte_recibo`      VARCHAR(50)   NULL DEFAULT NULL,
  `exo_resolucion_nro`     VARCHAR(100)  NULL DEFAULT NULL COMMENT 'Art. 79: resolución del Consejo Directivo Departamental',
  `exo_resolucion_fecha`   DATE          NULL DEFAULT NULL,
  `exo_fecha_inicio`       DATE          NULL DEFAULT NULL COMMENT 'Desde cuándo deja de generarse la cuota',
  `exo_fecha_publicacion`  DATE          NULL DEFAULT NULL COMMENT 'Art. 79: la resolución se emite y se publica',
  `exo_estado`             ENUM('Solicitada','Otorgada','Rechazada','Revocada') NOT NULL DEFAULT 'Solicitada',
  `exo_motivo_rechazo`     VARCHAR(255)  NULL DEFAULT NULL,
  `exo_motivo_revocacion`  VARCHAR(255)  NULL DEFAULT NULL COMMENT 'Art. 79: el colegiado puede pedir volver al régimen de aportes regulares',
  `exo_fecha_solicitud`    DATE          NOT NULL,
  `exo_fecha_otorgamiento` DATE          NULL DEFAULT NULL,
  `exo_fecha_revocacion`   DATE          NULL DEFAULT NULL,
  `usu_id`                 INT(11)       NULL DEFAULT NULL,
  `exo_creado`             DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `exo_actualizado`        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`exo_id`),
  KEY `idx_exoneracion_col` (`col_id`),
  KEY `idx_exoneracion_estado` (`exo_estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) Permisos del módulo (el Decano tiene acceso total; el resto se asigna en Gestión de permisos)
INSERT INTO `permiso` (`mod_key`, `perm_key`, `perm_label`)
SELECT v.m, v.k, v.l FROM (
  SELECT 'exoneraciones_cuotas' m, 'view' k, 'Ver' l UNION ALL
  SELECT 'exoneraciones_cuotas', 'create', 'Registrar solicitud de exoneración' UNION ALL
  SELECT 'exoneraciones_cuotas', 'edit', 'Editar y gestionar exoneración (otorgar, rechazar, publicar, revocar)' UNION ALL
  SELECT 'exoneraciones_cuotas', 'delete', 'Eliminar solicitud de exoneración'
) v
WHERE NOT EXISTS (SELECT 1 FROM `permiso` p WHERE p.mod_key = v.m AND p.perm_key = v.k);

-- Verificación rápida:
--   SHOW COLUMNS FROM exoneracion_cuota;
--   SELECT * FROM permiso WHERE mod_key = 'exoneraciones_cuotas';
