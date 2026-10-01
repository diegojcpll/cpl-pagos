-- Migración: "Reportar pago" del portal colegiado (versión repetible, MariaDB)
-- Se puede ejecutar más de una vez sin error ni duplicados.

-- 1. Enlazar un trámite con la deuda que reporta
ALTER TABLE tramite ADD COLUMN IF NOT EXISTS deu_id INT NULL AFTER tra_tipo_tramite_id;
ALTER TABLE tramite ADD INDEX IF NOT EXISTS idx_tramite_deu_id (deu_id);

-- 2. Guardar la forma de pago reportada en el trámite
ALTER TABLE tramite ADD COLUMN IF NOT EXISTS fp_codigo VARCHAR(3) NULL AFTER deu_id;

-- 3. Tipo de trámite "Reporte de pago" (grupo Pagos). El código lo busca por nombre.
INSERT INTO tipo_tramite (tit_grupo, tit_nombre, tit_numero_descargas, tit_activo)
SELECT 'Pagos', 'Reporte de pago', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM tipo_tramite WHERE tit_nombre = 'Reporte de pago');

-- 4. Avisos personales (no solo institucionales) para notificar al colegiado
ALTER TABLE aviso_intranet ADD COLUMN IF NOT EXISTS per_id INT NULL AFTER avi_seccion;
ALTER TABLE aviso_intranet ADD INDEX IF NOT EXISTS idx_aviso_per_id (per_id);
