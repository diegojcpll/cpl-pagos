-- =====================================================================
-- migracion_rutas_subidas_intranet.sql
-- Corrige las rutas de archivos subidos DESDE EL INTRANET que quedaron
-- guardadas con la ruta fisica del disco del servidor.
--
-- Sintoma: la imagen/PDF/icono subido desde intranet.cpplambayeque.pe se ve
-- roto (en Multimedia, al editar una publicacion, etc.) aunque el archivo
-- SI esta en uploads/ de la raiz.
-- Causa: core/db.php calculaba BASE_URL a partir del DOCUMENT_ROOT del host y,
-- en el subdominio del intranet, dejaba algo como
--     /home2/rguetvhl/public_html/uploads/multimedia/archivo.jpg
-- en lugar de
--     /uploads/multimedia/archivo.jpg
-- (ya corregido en core/db.php; esto repara lo que se subio ANTES del arreglo).
--
-- Es REPETIBLE: solo toca rutas que empiezan con una carpeta del sistema
-- (/home..., /var..., /usr..., /srv..., /opt..., /mnt..., /www...) y contienen
-- /uploads/. Las rutas correctas (/uploads/...), las antiguas con
-- /portal_cpl_1/... y las relativas (uploads/..., assets/...) NO se tocan.
-- =====================================================================

-- ---------------------------------------------------------------------
-- PASO A (solo lectura): cuantas filas se corregiran, por columna.
-- Si todo da 0, no hay nada que reparar.
-- ---------------------------------------------------------------------
SELECT 'multimedia.med_ruta' AS columna, COUNT(*) AS filas_a_corregir
  FROM multimedia WHERE med_ruta REGEXP '^/(home|var|usr|srv|opt|mnt|www)[^ ]*/uploads/'
UNION ALL SELECT 'documento_institucional.di_ruta_pdf', COUNT(*)
  FROM documento_institucional WHERE di_ruta_pdf REGEXP '^/(home|var|usr|srv|opt|mnt|www)[^ ]*/uploads/'
UNION ALL SELECT 'COMISION.com_icono', COUNT(*)
  FROM COMISION WHERE com_icono REGEXP '^/(home|var|usr|srv|opt|mnt|www)[^ ]*/uploads/'
UNION ALL SELECT 'galeria_decano.gd_foto_ruta', COUNT(*)
  FROM galeria_decano WHERE gd_foto_ruta REGEXP '^/(home|var|usr|srv|opt|mnt|www)[^ ]*/uploads/'
UNION ALL SELECT 'junta_directiva_miembro.jdm_foto_ruta', COUNT(*)
  FROM junta_directiva_miembro WHERE jdm_foto_ruta REGEXP '^/(home|var|usr|srv|opt|mnt|www)[^ ]*/uploads/'
UNION ALL SELECT 'VALOR_INSTITUCIONAL.vi_icono', COUNT(*)
  FROM VALOR_INSTITUCIONAL WHERE vi_icono REGEXP '^/(home|var|usr|srv|opt|mnt|www)[^ ]*/uploads/'
UNION ALL SELECT 'publicacion_campo_valor.pcv_valor', COUNT(*)
  FROM publicacion_campo_valor WHERE pcv_valor REGEXP '^/(home|var|usr|srv|opt|mnt|www)[^ ]*/uploads/';

-- ---------------------------------------------------------------------
-- PASO B: correccion. Deja la ruta desde "/uploads/" en adelante.
-- ---------------------------------------------------------------------
UPDATE multimedia
   SET med_ruta = SUBSTRING(med_ruta, LOCATE('/uploads/', med_ruta))
 WHERE med_ruta REGEXP '^/(home|var|usr|srv|opt|mnt|www)[^ ]*/uploads/';

UPDATE documento_institucional
   SET di_ruta_pdf = SUBSTRING(di_ruta_pdf, LOCATE('/uploads/', di_ruta_pdf))
 WHERE di_ruta_pdf REGEXP '^/(home|var|usr|srv|opt|mnt|www)[^ ]*/uploads/';

UPDATE COMISION
   SET com_icono = SUBSTRING(com_icono, LOCATE('/uploads/', com_icono))
 WHERE com_icono REGEXP '^/(home|var|usr|srv|opt|mnt|www)[^ ]*/uploads/';

UPDATE galeria_decano
   SET gd_foto_ruta = SUBSTRING(gd_foto_ruta, LOCATE('/uploads/', gd_foto_ruta))
 WHERE gd_foto_ruta REGEXP '^/(home|var|usr|srv|opt|mnt|www)[^ ]*/uploads/';

UPDATE junta_directiva_miembro
   SET jdm_foto_ruta = SUBSTRING(jdm_foto_ruta, LOCATE('/uploads/', jdm_foto_ruta))
 WHERE jdm_foto_ruta REGEXP '^/(home|var|usr|srv|opt|mnt|www)[^ ]*/uploads/';

UPDATE VALOR_INSTITUCIONAL
   SET vi_icono = SUBSTRING(vi_icono, LOCATE('/uploads/', vi_icono))
 WHERE vi_icono REGEXP '^/(home|var|usr|srv|opt|mnt|www)[^ ]*/uploads/';

UPDATE publicacion_campo_valor
   SET pcv_valor = SUBSTRING(pcv_valor, LOCATE('/uploads/', pcv_valor))
 WHERE pcv_valor REGEXP '^/(home|var|usr|srv|opt|mnt|www)[^ ]*/uploads/';

-- ---------------------------------------------------------------------
-- PASO C (solo lectura): verificacion. Debe dar 0 en todas las filas.
-- ---------------------------------------------------------------------
SELECT 'multimedia.med_ruta' AS columna, COUNT(*) AS filas_pendientes
  FROM multimedia WHERE med_ruta REGEXP '^/(home|var|usr|srv|opt|mnt|www)[^ ]*/uploads/'
UNION ALL SELECT 'documento_institucional.di_ruta_pdf', COUNT(*)
  FROM documento_institucional WHERE di_ruta_pdf REGEXP '^/(home|var|usr|srv|opt|mnt|www)[^ ]*/uploads/'
UNION ALL SELECT 'COMISION.com_icono', COUNT(*)
  FROM COMISION WHERE com_icono REGEXP '^/(home|var|usr|srv|opt|mnt|www)[^ ]*/uploads/';
