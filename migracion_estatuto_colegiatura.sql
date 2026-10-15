-- =====================================================================
-- migracion_estatuto_colegiatura.sql
-- Ajusta datos y estructura de Colegiatura al Estatuto/Reglamento 2024.
-- Es REPETIBLE (se puede ejecutar mas de una vez sin duplicar nada).
-- Respaldar la BD antes. Los nombres de tabla usan la misma capitalizacion
-- que el codigo (REQUISITO, SANCION, CONFIG_MORA).
-- =====================================================================

-- 1) REQUISITO: aplica a una categoria concreta (NULL = a todas).
--    Art. 13 (ordinarios) y Art. 14 (transitorios) tienen requisitos distintos.
ALTER TABLE `REQUISITO` ADD COLUMN IF NOT EXISTS `req_cat_id` INT(11) NULL DEFAULT NULL AFTER `req_estado`;

-- 2) Fotografias: el Estatuto (Art. 13.f, 14.g) y el Reglamento (Art. 38) piden CUATRO.
UPDATE `REQUISITO`
   SET `req_nombre_app` = '4 fotos',
       `req_nombre_web` = 'Cuatro (4) fotografías a color tamaño pasaporte, con fondo blanco y vestimenta formal en alta resolución.'
 WHERE `req_abreviatura` = '5-FOTOGRAFIA';

-- 3) Requisitos del Reglamento Art. 38 que estaban inactivos: ficha de inscripcion y firma digital.
UPDATE `REQUISITO`
   SET `req_nombre_app` = 'Ficha de inscripción',
       `req_nombre_web` = 'Ficha de inscripción emitida por la institución.',
       `req_estado` = 1
 WHERE `req_abreviatura` = 'FICHA-DATOS';
UPDATE `REQUISITO` SET `req_estado` = 1 WHERE `req_abreviatura` = 'FORM-FIRMAS';

-- 4) Declaracion jurada (Estatuto Art. 13.b / Reglamento Art. 38): aplica a todas las categorias.
INSERT INTO `REQUISITO` (`req_nombre_app`, `req_nombre_web`, `req_abreviatura`, `req_estado`)
SELECT 'Declaración jurada',
       'Declaración jurada de no tener antecedentes penales ni judiciales y de conocimiento y compromiso de cumplimiento del Estatuto y del Código de Ética del CPP.',
       'DECL-JURADA', 1
 WHERE NOT EXISTS (SELECT 1 FROM `REQUISITO` WHERE `req_abreviatura` = 'DECL-JURADA');

-- 5) Requisitos propios de los miembros TRANSITORIOS (Art. 14), categoria 2.
INSERT INTO `REQUISITO` (`req_nombre_app`, `req_nombre_web`, `req_abreviatura`, `req_estado`, `req_cat_id`)
SELECT 'Pasaporte o carné de extranjería',
       'Pasaporte vigente o Carné de Extranjería (Art. 14.c).',
       'PASAP-CEXT', 1, 2
 WHERE NOT EXISTS (SELECT 1 FROM `REQUISITO` WHERE `req_abreviatura` = 'PASAP-CEXT');
INSERT INTO `REQUISITO` (`req_nombre_app`, `req_nombre_web`, `req_abreviatura`, `req_estado`, `req_cat_id`)
SELECT 'Expediente original y 2 copias legalizadas',
       'Entrega del expediente en original y dos copias legalizadas (Art. 14.f).',
       'EXPED-2COP', 1, 2
 WHERE NOT EXISTS (SELECT 1 FROM `REQUISITO` WHERE `req_abreviatura` = 'EXPED-2COP');
UPDATE `REQUISITO`
   SET `req_estado` = 1, `req_cat_id` = 2
 WHERE `req_abreviatura` = 'CERT-ANT-POL';

-- 6) SANCION: fecha de los hechos, para aplicar la prescripcion de 2 anos (Art. 89).
ALTER TABLE `SANCION` ADD COLUMN IF NOT EXISTS `sanc_fecha_hecho` DATE NULL DEFAULT NULL AFTER `sanc_fecha_inicio`;

-- 7) CONFIG_MORA: multa de reincorporacion = 1.5 % de la UIT (Reglamento Art. 70;
--    UIT 2026 = S/ 5,500 -> S/ 82.50) y suspension con "mas de seis" cuotas (se
--    cumple desde la septima). Solo se tocan los valores que seguian en el default
--    anterior; si el colegio ya los ajusto, se respetan.
UPDATE `CONFIG_MORA` SET `cfg_valor` = 82.50 WHERE `cfg_clave` = 'monto_multa' AND `cfg_valor` = 20.00;
UPDATE `CONFIG_MORA` SET `cfg_valor` = 7.00  WHERE `cfg_clave` = 'limite_suspension' AND `cfg_valor` = 6.00;
INSERT IGNORE INTO `CONFIG_MORA` (`cfg_clave`, `cfg_valor`, `cfg_descripcion`) VALUES
  ('limite_perdida_condicion', 24.00, 'Cuotas vencidas (2 años sin cotizar, Art. 24.b) que implican perder la condición de miembro habilitado');

-- Verificacion rapida:
--   SELECT req_id, req_nombre_app, req_abreviatura, req_estado, req_cat_id FROM REQUISITO;
--   SELECT * FROM CONFIG_MORA;
--   SHOW COLUMNS FROM SANCION LIKE 'sanc_fecha_hecho';
