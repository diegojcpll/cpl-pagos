-- =====================================================================
-- migracion_estado_inscripcion.sql
-- Estados de la inscripción a cursos y eventos (antes era una letra libre: solo existía «I»).
-- Tabla estado_inscripcion con sus reglas:
--   esi_cuenta  = 1: cuenta como inscrito (participa, se cobra, se le toma asistencia y puede recibir certificado).
--   esi_vigente = 1: es un registro activo (bloquea inscribir dos veces a la misma persona en el mismo curso).
-- Estados: I Inscrito y C Cancelado (la lista de espera no se usa: el Estatuto no la prevé). La lista es fija porque cada estado
-- tiene lógica en el sistema. Cancelar NO devuelve lo pagado (el Colegio ya hizo el gasto del evento).
-- Es REPETIBLE. Respaldar la BD antes. Ejecutar DESPUÉS de las migraciones anteriores.
-- =====================================================================

CREATE TABLE IF NOT EXISTS `estado_inscripcion` (
  `esi_codigo`  VARCHAR(1)   NOT NULL COMMENT 'Código de 1 carácter que se guarda en INSCRIPCION.ins_estado',
  `esi_nombre`  VARCHAR(50)  NOT NULL,
  `esi_cuenta`  TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '1 = cuenta como inscrito (cobro, asistencia, certificado)',
  `esi_vigente` TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '1 = registro activo (bloquea duplicados)',
  `esi_orden`   INT(11)      NOT NULL DEFAULT 0,
  `esi_estado`  TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '1 = disponible en el combo',
  PRIMARY KEY (`esi_codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `estado_inscripcion` (`esi_codigo`, `esi_nombre`, `esi_cuenta`, `esi_vigente`, `esi_orden`, `esi_estado`) VALUES
  ('I', 'Inscrito',   1, 1, 1, 1),
  ('C', 'Cancelado',  0, 0, 2, 1);

-- Si una versión anterior de esta migración creó «En lista de espera», se retira (solo si ninguna inscripción la usa).
DELETE FROM `estado_inscripcion` WHERE `esi_codigo` = 'L' AND NOT EXISTS (SELECT 1 FROM `INSCRIPCION` WHERE `ins_estado` = 'L');

-- Las inscripciones sin estado se consideran «Inscrito».
UPDATE `INSCRIPCION` SET `ins_estado` = 'I' WHERE `ins_estado` IS NULL OR `ins_estado` = '';

-- Verificación rápida:
--   SELECT * FROM estado_inscripcion;
--   SELECT ins_estado, COUNT(*) FROM INSCRIPCION GROUP BY ins_estado;
