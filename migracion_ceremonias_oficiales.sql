-- Ceremonias oficiales (Reglamento Art. 22 y 23): se registran en la misma tabla asamblea con tipo 'C'.
-- Solo hay que ampliar el CHECK del tipo (Ordinaria, Extraordinaria, Ceremonia). Se puede ejecutar mas de una vez.
-- Ejecutar DESPUES de migracion_asamblea_estatuto.sql.

ALTER TABLE asamblea DROP CONSTRAINT IF EXISTS ck_asam_tipo;
ALTER TABLE asamblea ADD CONSTRAINT ck_asam_tipo CHECK ((asam_tipo IN ('O', 'E', 'C')));
