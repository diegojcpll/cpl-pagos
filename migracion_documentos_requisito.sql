-- =====================================================================
-- migracion_documentos_requisito.sql
-- Colegiatura: un archivo por requisito en el formulario publico, revision documento por documento en
-- el intranet (Incorporar colegiados > Documentos), foto de perfil elegida al aprobar y reenvio del
-- documento observado con un enlace seguro.
--
-- Es ADITIVA y REPETIBLE (se puede ejecutar mas de una vez sin duplicar nada) y no toca los datos
-- existentes: TRAMITE_COLEGIATURA.rutas_pdf se sigue llenando y los postulantes antiguos (sin filas en
-- la tabla nueva) se muestran como "Sin clasificar". Respaldar la BD antes. Ejecutarla ANTES de subir
-- los archivos. Los nombres de tablas usan la misma capitalizacion que el codigo (REQUISITO en
-- mayusculas; las tablas nuevas en minusculas).
-- =====================================================================

-- 1) REQUISITO: como se pide cada requisito en el formulario publico.
--    req_max_archivos : cuantos archivos admite (las fotos son hasta 4).
--    req_solo_imagen  : solo JPG/PNG (fotos).
--    req_foto_perfil  : su imagen sirve como foto de perfil del colegiado.
--    req_solo_peruanos: no se pide a quien declara otra nacionalidad (usa pasaporte / carne de extranjeria).
ALTER TABLE `REQUISITO` ADD COLUMN IF NOT EXISTS `req_max_archivos`  TINYINT UNSIGNED NOT NULL DEFAULT 1;
ALTER TABLE `REQUISITO` ADD COLUMN IF NOT EXISTS `req_solo_imagen`   TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE `REQUISITO` ADD COLUMN IF NOT EXISTS `req_foto_perfil`   TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE `REQUISITO` ADD COLUMN IF NOT EXISTS `req_solo_peruanos` TINYINT(1) NOT NULL DEFAULT 0;

-- 2) Las 4 fotografias (Estatuto Art. 13.f) se suben como imagenes, hasta 4 archivos.
UPDATE `REQUISITO`
   SET `req_max_archivos` = 4, `req_solo_imagen` = 1
 WHERE `req_abreviatura` = '5-FOTOGRAFIA';

-- 3) Fotografia digital: se activa. La que se apruebe en el intranet pasa a ser la foto de perfil del colegiado.
UPDATE `REQUISITO`
   SET `req_nombre_app`   = 'Fotografía digital de perfil',
       `req_nombre_web`   = 'Fotografía digital reciente, de frente y con fondo blanco. Será tu foto de perfil en el portal del colegiado.',
       `req_estado`       = 1,
       `req_max_archivos` = 1,
       `req_solo_imagen`  = 1,
       `req_foto_perfil`  = 1
 WHERE `req_abreviatura` = 'FOTO-DIGITAL';

-- 4) DNI y Certificado Unico Laboral son documentos peruanos: un postulante extranjero presenta
--    su pasaporte o carne de extranjeria (requisitos de transitorios, Art. 14).
UPDATE `REQUISITO`
   SET `req_solo_peruanos` = 1
 WHERE `req_abreviatura` IN ('DOC-IDEN-LEG', 'CERT-UNI-LAB');

-- 5) Un registro por archivo (o por requisito recibido en ventanilla, sin archivo).
--    tcd_estado: P = por revisar, A = aprobado, O = observado.
--    tcd_vigente: 0 cuando el postulante reenvio ese requisito (el archivo viejo queda como historial).
--    tcd_origen: W = formulario web, R = reenvio por enlace, I = adjuntado por el personal en el intranet.
CREATE TABLE IF NOT EXISTS `tramite_colegiatura_documento` (
  `tcd_id`              INT(11) NOT NULL AUTO_INCREMENT,
  `tc_id`               INT(11) NOT NULL,
  `req_id`              INT(11) NULL,
  `tcd_ruta`            VARCHAR(255) NULL,
  `tcd_nombre_original` VARCHAR(255) NULL,
  `tcd_mime`            VARCHAR(60) NULL,
  `tcd_tamano`          INT UNSIGNED NULL,
  `tcd_estado`          CHAR(1) NOT NULL DEFAULT 'P',
  `tcd_fisico`          TINYINT(1) NOT NULL DEFAULT 0,
  `tcd_observacion`     VARCHAR(500) NULL,
  `tcd_es_perfil`       TINYINT(1) NOT NULL DEFAULT 0,
  `tcd_vigente`         TINYINT(1) NOT NULL DEFAULT 1,
  `tcd_origen`          CHAR(1) NOT NULL DEFAULT 'W',
  `tcd_revisado_por`    INT(11) NULL,
  `tcd_revisado_en`     DATETIME NULL,
  `tcd_created_at`      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`tcd_id`),
  KEY `idx_tcd_tc_req` (`tc_id`, `req_id`, `tcd_vigente`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6) Enlaces de reenvio: cuando un documento queda observado, el correo al postulante lleva un enlace
--    de un solo uso para volver a subir solo ese requisito. Se guarda el hash del codigo, no el codigo.
CREATE TABLE IF NOT EXISTS `tramite_colegiatura_resubida` (
  `res_id`         INT(11) NOT NULL AUTO_INCREMENT,
  `tc_id`          INT(11) NOT NULL,
  `req_id`         INT(11) NOT NULL,
  `res_token_hash` CHAR(64) NOT NULL,
  `res_expira`     DATETIME NOT NULL,
  `res_usado_en`   DATETIME NULL,
  `res_created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`res_id`),
  UNIQUE KEY `uq_res_token` (`res_token_hash`),
  KEY `idx_res_tc_req` (`tc_id`, `req_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Verificacion rapida:
--   SELECT req_id, req_abreviatura, req_estado, req_max_archivos, req_solo_imagen, req_foto_perfil, req_solo_peruanos FROM REQUISITO;
--   SHOW TABLES LIKE 'tramite_colegiatura_%';
