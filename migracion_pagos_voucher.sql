-- =====================================================================================================
-- migracion_pagos_voucher.sql
-- Registrar pago: comprobante (voucher) opcional del pago, imagen o PDF.
-- Guarda la ruta del archivo (carpeta uploads/vouchers/) en PAGO. Repetible: si la columna ya existe, no hace nada.
-- Respaldar antes de ejecutar (phpMyAdmin, base rguetvhl_defaultdb).
-- =====================================================================================================

ALTER TABLE `PAGO`
  ADD COLUMN IF NOT EXISTS `pago_voucher` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Ruta del comprobante adjunto (imagen o PDF), opcional';
