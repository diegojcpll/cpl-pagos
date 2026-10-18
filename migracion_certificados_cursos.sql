-- =====================================================================
-- migracion_certificados_cursos.sql
-- Certificados de cursos y eventos (Estatuto Art. 43.b: el Director Secretario suscribe los diplomas y
-- certificados que expide el Colegio; Art. 95.a y 99.h: los cursos y eventos son un servicio y una renta).
--   1) INSCRIPCION.ins_asistio: marca de asistencia de la persona al curso o evento.
--   2) certificado_curso: un certificado por inscripción, con código único.
-- Es REPETIBLE. Respaldar la BD antes. Ejecutar DESPUÉS de las migraciones anteriores.
-- Nombres de tabla con la misma capitalización que el código (INSCRIPCION en mayúscula).
-- =====================================================================

ALTER TABLE `INSCRIPCION`
  ADD COLUMN IF NOT EXISTS `ins_asistio` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = asistió al curso o evento (requisito para el certificado)' AFTER `ins_estado`;

CREATE TABLE IF NOT EXISTS `certificado_curso` (
  `cer_id`            INT(11)      NOT NULL AUTO_INCREMENT,
  `ins_id`            INT(11)      NOT NULL COMMENT 'Inscripción certificada (una sola vez)',
  `cer_codigo`        VARCHAR(30)  NOT NULL COMMENT 'Código único: CPL-CE-AAAA-NNNNN',
  `cer_fecha_emision` DATETIME     NOT NULL,
  `cer_emitido_por`   VARCHAR(100) NULL DEFAULT NULL COMMENT 'Usuario que lo emitió',
  PRIMARY KEY (`cer_id`),
  UNIQUE KEY `uq_certificado_curso_ins` (`ins_id`),
  UNIQUE KEY `uq_certificado_curso_codigo` (`cer_codigo`),
  CONSTRAINT `fk_certificado_curso_ins` FOREIGN KEY (`ins_id`) REFERENCES `INSCRIPCION` (`ins_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Verificación rápida:
--   SHOW COLUMNS FROM INSCRIPCION LIKE 'ins_asistio';
--   SELECT * FROM certificado_curso;
