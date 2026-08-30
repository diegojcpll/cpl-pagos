<?php
require_once __DIR__ . '/../core/db.php';

/**
 * Obtiene la configuración centralizada del portal:
 * - Datos generales (logos, contacto)
 * - Redes sociales activas
 * - Colores configurables por sección
 */
require_once __DIR__ . '/../core/db.php';

function getPortalConfig() {
    static $config = null;
    if ($config !== null) return $config;

    try {
        $pdo = DB::connect();
        
        // 1. Datos Generales (Logos + Contacto)
        $stmtC = $pdo->query("SELECT * FROM CDL_DATOS_GENERALES LIMIT 1");
        $contacto = $stmtC->fetch(PDO::FETCH_ASSOC) ?: [];

        // 2. Redes Sociales
        $stmtR = $pdo->query("
            SELECT crs.*, rs.rs_nombre as nombre, rs.rs_icono_ruta as icono_ruta 
            FROM CDL_REDES_SOCIALES crs
            JOIN REDES_SOCIALES rs ON crs.rs_id = rs.rs_id
            WHERE crs.cdlrs_estado = 1
            ORDER BY crs.cdlrs_orden ASC
        ");
        $redes = $stmtR->fetchAll(PDO::FETCH_ASSOC) ?: [];

        // 3. Colores
        $stmtColores = $pdo->query("SELECT * FROM CDL_COLORES");
        $coloresData = $stmtColores->fetchAll(PDO::FETCH_ASSOC) ?: [];
        
        $colores = [];
        foreach ($coloresData as $row) {
            if (!isset($colores[$row['seccion']])) {
                $colores[$row['seccion']] = [];
            }
            $colores[$row['seccion']][$row['campo']] = $row['valor_hex'];
        }

        $config = [
            'contacto' => $contacto,
            'redes' => $redes,
            'colores' => $colores
        ];

        return $config;
    } catch (Exception $e) {
        return [
            'contacto' => [],
            'redes' => [],
            'colores' => []
        ];
    }
}

function getSimbologiaConfig() {
    static $config = null;
    if ($config !== null) return $config;

    try {
        $pdo = DB::connect();
        $stmt = $pdo->query("SELECT * FROM SIMBOLOGIA WHERE sim_estado = 1 ORDER BY sim_id ASC");
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $imageItems = [];
        $colors = [];
        foreach ($items as $item) {
            if (!empty($item['sim_ruta_imagen'])) {
                $imageItems[] = $item;
            } elseif (!empty($item['sim_valor_hex'])) {
                $colors[] = $item;
            }
        }

        $config = [
            'items' => $items,
            'imageItems' => $imageItems,
            'colors' => $colors,
        ];

        return $config;
    } catch (Exception $e) {
        return [
            'items' => [],
            'imageItems' => [],
            'colors' => []
        ];
    }
}
