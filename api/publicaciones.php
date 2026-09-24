<?php

// api/publicaciones.php

// portal_cpl/api/publicaciones.php
// Acciones: listar | obtener | crear | editar | cambiar_estado | duplicar | eliminar | eliminar_multiple


require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../api/auth.php';
header('Content-Type: application/json; charset=utf-8');

$action = $_REQUEST['action'] ?? '';

// Validación de permisos para cada acción. Antes esto lanzaba una
// Exception genérica dentro del try, pero el catch de más abajo solo
// atrapa PDOException — cualquier intento sin permisos terminaba en un
// error fatal sin capturar en vez de la respuesta JSON esperada. Se
// corta aquí mismo con el mismo patrón usado en el resto de módulos.
$accionesPorPermiso = [
    'view' => ['listar', 'obtener'],
    'create' => ['crear'],
    'edit' => ['editar'],
    'change_status' => ['cambiar_estado', 'cambiar_estado_multiple'],
    'duplicate' => ['duplicar'],
    'delete' => ['eliminar', 'eliminar_multiple'],
];
// Toda acción exige sesión, salvo "vista" (contador público de lecturas).
if ($action !== 'vista') {
    requireApiPermission();
}
foreach ($accionesPorPermiso as $permiso => $acciones) {
    if (in_array($action, $acciones, true) && !hasPermission('publicaciones', $permiso)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para realizar esta acción.']);
        exit;
    }
}

try {
    $pdo = DB::connect();

    switch ($action) {

        // ── GET: listar publicaciones ──────────────────────
        case 'listar':
            $where  = ['1=1'];
            $params = [];

            if (!empty($_GET['tipo']))   { $where[] = 'tc.tc_nombre = ?';    $params[] = $_GET['tipo']; }
            if (!empty($_GET['estado'])) { $where[] = 'p.pub_estado = ?';    $params[] = $_GET['estado']; }
            if (!empty($_GET['q']))      { $where[] = 'p.pub_titulo LIKE ?'; $params[] = '%'.$_GET['q'].'%'; }

            $orden = match($_GET['orden'] ?? 'fecha-desc') {
                'fecha-asc'   => 'p.pub_fecha_pub ASC',
                'titulo-asc'  => 'p.pub_titulo ASC',
                'titulo-desc' => 'p.pub_titulo DESC',
                'vistas-desc' => 'p.pub_vistas DESC',
                default       => 'COALESCE(p.pub_fecha_pub, p.pub_created_at) DESC',
            };

            $sql = "
                SELECT
                    p.pub_id, p.pub_titulo, p.pub_extracto, p.pub_estado,
                    p.pub_destacado, p.pub_publico, p.pub_vistas,
                    p.pub_fecha_pub, p.pub_created_at,
                    tc.tc_id AS tipo_id, tc.tc_nombre AS tipo_nombre, tc.tc_slug,
                    COALESCE(u.usu_nombre_usuario, 'Administrador') AS autor_nombre
                FROM publicacion p
                JOIN tipo_contenido tc ON tc.tc_id = p.pub_tc_id
                LEFT JOIN usuario u ON u.usu_id = p.pub_autor_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY $orden
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Etiquetas por publicación
            // Etiquetas por publicación (Solución N+1 optimizada)
            if (!empty($rows)) {
                // 1. Extraemos todos los IDs de las publicaciones obtenidas
                $pub_ids = array_column($rows, 'pub_id');
                
                // 2. Creamos los signos de interrogación necesarios (?, ?, ?)
                $placeholders = implode(',', array_fill(0, count($pub_ids), '?'));

                // 3. Hacemos UNA SOLA consulta para traer las etiquetas de todas esas publicaciones
                $stmtEtiquetas = $pdo->prepare("
                    SELECT pe.pe_pub_id, e.eti_id, e.eti_nombre
                    FROM publicacion_etiqueta pe
                    JOIN etiqueta e ON e.eti_id = pe.pe_eti_id
                    WHERE pe.pe_pub_id IN ($placeholders)
                ");
                $stmtEtiquetas->execute($pub_ids);
                $todas_etiquetas = $stmtEtiquetas->fetchAll(PDO::FETCH_ASSOC);

                // 4. Agrupamos las etiquetas por ID de publicación en memoria
                $etiquetas_por_pub = [];
                foreach ($todas_etiquetas as $eti) {
                    $etiquetas_por_pub[$eti['pe_pub_id']][] = [
                        'eti_id' => $eti['eti_id'],
                        'eti_nombre' => $eti['eti_nombre']
                    ];
                }

                // 5. Se las asignamos a nuestras filas originales
                foreach ($rows as &$row) {
                    $row['etiquetas'] = $etiquetas_por_pub[$row['pub_id']] ?? [];
                }
                unset($row);
            }
            unset($row);

            echo json_encode(['ok' => true, 'data' => $rows]);
            break;

        // ── GET: obtener una publicación completa ──────────
        case 'obtener':
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) { echo json_encode(['ok' => false, 'msg' => 'ID requerido']); break; }

            $stmt = $pdo->prepare("
                SELECT p.*,
                       tc.tc_nombre AS tipo_nombre,
                       tc.tc_id     AS tipo_id,
                       tc.tc_slug
                FROM publicacion p
                JOIN tipo_contenido tc ON tc.tc_id = p.pub_tc_id
                WHERE p.pub_id = ?
            ");
            $stmt->execute([$id]);
            $pub = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$pub) { echo json_encode(['ok' => false, 'msg' => 'Publicación no encontrada']); break; }

            // Campos personalizados con valor
            $campos = $pdo->prepare("
                SELECT tc.tcam_id, tc.tcam_nombre, tc.tcam_tipo, tc.tcam_requerido, tc.tcam_orden,
                       pcv.pcv_valor, pcv.col_id
                FROM tipo_campo tc
                LEFT JOIN publicacion_campo_valor pcv
                       ON pcv.pcv_tcam_id = tc.tcam_id AND pcv.pcv_pub_id = ?
                WHERE tc.tcam_tc_id = ?
                ORDER BY tc.tcam_orden
            ");
            $campos->execute([$id, $pub['pub_tc_id']]);
            $pub['campos'] = $campos->fetchAll(PDO::FETCH_ASSOC);

            // Etiquetas
            $eti = $pdo->prepare("
                SELECT e.eti_id, e.eti_nombre
                FROM publicacion_etiqueta pe
                JOIN etiqueta e ON e.eti_id = pe.pe_eti_id
                WHERE pe.pe_pub_id = ?
            ");
            $eti->execute([$id]);
            $pub['etiquetas'] = $eti->fetchAll(PDO::FETCH_ASSOC);

            // Multimedia
            $med = $pdo->prepare("
                SELECT m.*
                FROM publicacion_multimedia pm
                JOIN multimedia m ON m.med_id = pm.pm_med_id
                WHERE pm.pm_pub_id = ?
            ");
            $med->execute([$id]);
            $pub['multimedia'] = $med->fetchAll(PDO::FETCH_ASSOC);

            // Miembros de junta directiva
            $jdm = $pdo->prepare("
                SELECT jdm_id, col_id, cargo_id, jdm_nombre, jdm_cargo, jdm_foto_ruta, jdm_orden
                FROM junta_directiva_miembro
                WHERE jdm_pub_id = ?
                ORDER BY jdm_orden
            ");
            $jdm->execute([$id]);
            $pub['junta_miembros'] = $jdm->fetchAll(PDO::FETCH_ASSOC);

            // Decanos
            $dec = $pdo->prepare("
                SELECT gd_id, col_id, gd_nombre, gd_foto_ruta, gd_orden
                FROM galeria_decano
                WHERE gd_pub_id = ?
                ORDER BY gd_orden
            ");
            $dec->execute([$id]);
            $decanos = $dec->fetchAll(PDO::FETCH_ASSOC);

            // Periodos de cada decano
            foreach ($decanos as &$d) {
                $per = $pdo->prepare("
                    SELECT gdp_id, gdp_periodo, gdp_orden
                    FROM galeria_decano_periodo
                    WHERE gdp_gd_id = ?
                    ORDER BY gdp_orden
                ");
                $per->execute([$d['gd_id']]);
                $d['periodos'] = $per->fetchAll(PDO::FETCH_ASSOC);
            }
            unset($d);
            $pub['galeria_decanos'] = $decanos;

            if ($pub['pub_tc_id'] == 10 && $pub['perio_id']) {
                $periodoStmt = $pdo->prepare("SELECT perio_nombre FROM PERIODO WHERE perio_id = ?");
                $periodoStmt->execute([$pub['perio_id']]);
                $pub['periodo_nombre'] = $periodoStmt->fetchColumn() ?: '';
                $pub['perio_id_valor'] = $pub['perio_id'];
            }

            // Contenido institucional (tipo 9)
            if ($pub['pub_tc_id'] == 9) {
                $ci = $pdo->prepare("
                    SELECT ci.*, 
                        mm.med_ruta AS mision_foto,
                        mv.med_ruta AS vision_foto
                    FROM contenido_institucional ci
                    LEFT JOIN multimedia mm ON ci.ci_mision_med_id = mm.med_id
                    LEFT JOIN multimedia mv ON ci.ci_vision_med_id = mv.med_id
                    WHERE ci.ci_pub_id = ?
                ");
                $ci->execute([$id]);
                $pub['contenido_institucional'] = $ci->fetch(PDO::FETCH_ASSOC) ?: null;

                $vi = $pdo->prepare("
                    SELECT * FROM VALOR_INSTITUCIONAL 
                    WHERE vi_pub_id = ? AND vi_activo = 1 
                    ORDER BY vi_orden ASC
                ");
                $vi->execute([$id]);
                $pub['valores_institucionales'] = $vi->fetchAll(PDO::FETCH_ASSOC);
            }

            echo json_encode(['ok' => true, 'data' => $pub]);
            break;

        // ── POST: crear publicación ────────────────────────
        case 'crear':
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

            $tc_id     = (int)($input['pub_tc_id']    ?? 0);
            $titulo    = trim($input['pub_titulo']    ?? '');
            $extracto  = trim($input['pub_extracto']  ?? '');
            $contenido = trim($input['pub_contenido'] ?? '');
            $estado    = $input['pub_estado']         ?? 'borrador';
            $destacado = !empty($input['pub_destacado']) ? 1 : 0;
            $publico   = isset($input['pub_publico']) ? (int)$input['pub_publico'] : 1;
            $fecha_pub = !empty($input['pub_fecha_pub']) ? $input['pub_fecha_pub'] : null;
            $campos    = $input['campos']    ?? [];   
            $etiquetas = $input['etiquetas'] ?? []; 
            $multimedia = $input['multimedia'] ?? []; 
            $ce_id     = !empty($input['ce_id']) ? (int)$input['ce_id'] : null;

            if (!$tc_id || !$titulo) {
                echo json_encode(['ok' => false, 'msg' => 'Tipo y título son requeridos']);
                break;
            }

            $estados_validos = ['borrador', 'publicado', 'programado'];
            if (!in_array($estado, $estados_validos)) $estado = 'borrador';

            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO publicacion
                    (pub_tc_id, pub_titulo, pub_extracto, pub_contenido,
                     pub_estado, pub_destacado, pub_publico, pub_fecha_pub, ce_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$tc_id, $titulo, $extracto, $contenido,
                            $estado, $destacado, $publico, $fecha_pub, $ce_id]);
            $pub_id = (int)$pdo->lastInsertId();

            
            // // ── Vincular multimedia ─────────────────────
            // if (!empty($multimedia)) {
            //     $insMed = $pdo->prepare("
            //         INSERT IGNORE INTO publicacion_multimedia (pm_pub_id, pm_med_id) VALUES (?, ?)
            //     ");
            //     foreach ($multimedia as $med_id) {
            //         if ($med_id > 0) $insMed->execute([$pub_id, (int)$med_id]);
            //     }
            // }

            // // ── Actualizar multimedia ───────────────────
            // if (!empty($multimedia)) {
            //     $pdo->prepare("
            //         DELETE FROM publicacion_multimedia WHERE pm_pub_id = ?
            //     ")->execute([$pub_id]);

            //     $insMed = $pdo->prepare("
            //         INSERT IGNORE INTO publicacion_multimedia (pm_pub_id, pm_med_id)
            //         VALUES (?, ?)
            //     ");
            //     foreach ($multimedia as $med_id) {
            //         if ((int)$med_id > 0) {
            //             $insMed->execute([$pub_id, (int)$med_id]);
            //         }
            //     }
            // }

            // Campos por tcam_id o por nombre
            _guardarCampos($pdo, $pub_id, $tc_id, $campos);

            // Etiquetas
            if (!empty($etiquetas)) {
                $insEti = $pdo->prepare("
                    INSERT IGNORE INTO publicacion_etiqueta (pe_pub_id, pe_eti_id) VALUES (?, ?)
                ");
                foreach ($etiquetas as $eti_id) {
                    if ($eti_id > 0) $insEti->execute([$pub_id, (int)$eti_id]);
                }
            }

            // // Miembros de junta directiva
            // if (!empty($input['junta_miembros'])) {
            //     $insJdm = $pdo->prepare("
            //         INSERT INTO junta_directiva_miembro (jdm_pub_id, jdm_nombre, jdm_cargo, jdm_foto_ruta, jdm_orden)
            //         VALUES (?, ?, ?, ?, ?)
            //     ");
            //     foreach ($input['junta_miembros'] as $m) {
            //         $insJdm->execute([
            //             $pub_id,
            //             trim($m['nombre'] ?? ''),
            //             trim($m['cargo']  ?? ''),
            //             trim($m['foto_ruta'] ?? ''),
            //             (int)($m['orden'] ?? 1)
            //         ]);
            //     }
            // }

            // // Galería de decanos
            // if (!empty($input['galeria_decanos'])) {
            //     $insGd  = $pdo->prepare("
            //         INSERT INTO galeria_decano (gd_pub_id, gd_nombre, gd_foto_ruta, gd_orden)
            //         VALUES (?, ?, ?, ?)
            //     ");
            //     $insGdp = $pdo->prepare("
            //         INSERT INTO galeria_decano_periodo (gdp_gd_id, gdp_periodo, gdp_orden)
            //         VALUES (?, ?, ?)
            //     ");
            //     foreach ($input['galeria_decanos'] as $d) {
            //         $insGd->execute([
            //             $pub_id,
            //             trim($d['nombre']   ?? ''),
            //             trim($d['foto_ruta'] ?? ''),
            //             (int)($d['orden']   ?? 1)
            //         ]);
            //         $gd_id = (int)$pdo->lastInsertId();
            //         foreach (($d['periodos'] ?? []) as $idx => $periodo) {
            //             $insGdp->execute([$gd_id, trim($periodo), $idx + 1]);
            //         }
            //     }
            // }
            
            // ── JUNTA DIRECTIVA ────────────────────────────────
            if (!empty($input['junta_miembros'])) {
                $insJdm = $pdo->prepare("
                    INSERT INTO junta_directiva_miembro 
                        (jdm_pub_id, col_id, cargo_id, jdm_nombre, jdm_cargo, jdm_foto_ruta, jdm_orden)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                foreach ($input['junta_miembros'] as $idx => $m) {
                    $nombre = trim($m['nombre'] ?? '');
                    $cargo  = trim($m['cargo']  ?? '');
                    if (!$nombre && empty($m['col_id'])) continue; // skip vacíos
                    $insJdm->execute([
                        $pub_id,
                        !empty($m['col_id'])   ? (int)$m['col_id']   : null,
                        !empty($m['cargo_id']) ? (int)$m['cargo_id'] : null,
                        $nombre,
                        $cargo,
                        trim($m['foto_ruta'] ?? ''),
                        (int)($m['orden'] ?? ($idx + 1))
                    ]);
                }
            }

            // ── GALERÍA DE DECANOS ─────────────────────────────
            if (!empty($input['galeria_decanos'])) {
                $insGd  = $pdo->prepare("
                    INSERT INTO galeria_decano (gd_pub_id, col_id, gd_nombre, gd_foto_ruta, gd_orden)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $insGdp = $pdo->prepare("
                    INSERT INTO galeria_decano_periodo (gdp_gd_id, gdp_periodo, gdp_orden)
                    VALUES (?, ?, ?)
                ");
                foreach ($input['galeria_decanos'] as $idx => $d) {
                    $nombre = trim($d['nombre'] ?? '');
                    if (!$nombre && empty($d['col_id'])) continue; // skip vacíos
                    $insGd->execute([
                        $pub_id,
                        !empty($d['col_id']) ? (int)$d['col_id'] : null,
                        $nombre,
                        trim($d['foto_ruta'] ?? ''),
                        (int)($d['orden'] ?? ($idx + 1))
                    ]);
                    $gd_id = (int)$pdo->lastInsertId();
                    foreach (($d['periodos'] ?? []) as $pi => $periodo) {
                        $p = trim(is_array($periodo) ? ($periodo['gdp_periodo'] ?? '') : $periodo);
                        if ($p) $insGdp->execute([$gd_id, $p, $pi + 1]);
                    }
                }
            }

            if ($tc_id === 9) {
                $anio = !empty($input['pub_anio']) ? (int)$input['pub_anio'] : (int)date('Y');

                // Validar que no exista otro pub de tipo 9 con el mismo año (solo en crear)
                if ($action === 'crear') {
                    $dupCheck = $pdo->prepare("
                        SELECT pub_id FROM publicacion 
                        WHERE pub_tc_id = 9 AND pub_anio = ? AND pub_id != ?
                    ");
                    $dupCheck->execute([$anio, $pub_id]);
                    if ($dupCheck->fetch()) {
                        $pdo->rollBack();
                        echo json_encode(['ok' => false, 'msg' => "Ya existe una gestión institucional para el año $anio"]);
                        break;
                    }
                }

                $pdo->prepare("UPDATE publicacion SET pub_anio = ? WHERE pub_id = ?")->execute([$anio, $pub_id]);
                _guardarContenidoInstitucional($pdo, $pub_id, $input);
                _guardarValoresInstitucionales($pdo, $pub_id, $input['valores_institucionales'] ?? []);
            }

            if ($tc_id === 10 && !empty($input['perio_id'])) {
                $pdo->prepare("UPDATE publicacion SET perio_id = ? WHERE pub_id = ?")
                    ->execute([(int)$input['perio_id'], $pub_id]);
            }

            $pdo->commit();
            echo json_encode(['ok' => true, 'id' => $pub_id, 'msg' => 'Publicación creada correctamente']);
            break;

        // ── POST: editar publicación ───────────────────────
        case 'editar':
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

            $pub_id    = (int)($input['pub_id']       ?? 0);
            $tc_id     = (int)($input['pub_tc_id']    ?? 0);
            $titulo    = trim($input['pub_titulo']    ?? '');
            $extracto  = trim($input['pub_extracto']  ?? '');
            $contenido = trim($input['pub_contenido'] ?? '');
            $estado    = $input['pub_estado']         ?? 'borrador';
            $destacado = !empty($input['pub_destacado']) ? 1 : 0;
            $publico   = isset($input['pub_publico']) ? (int)$input['pub_publico'] : 1;
            $fecha_pub = !empty($input['pub_fecha_pub']) ? $input['pub_fecha_pub'] : null;
            $campos    = $input['campos']    ?? [];
            $etiquetas = $input['etiquetas'] ?? [];
            $ce_id     = !empty($input['ce_id']) ? (int)$input['ce_id'] : null;

            if (!$pub_id || !$tc_id || !$titulo) {
                echo json_encode(['ok' => false, 'msg' => 'Datos incompletos']);
                break;
            }

            $pdo->beginTransaction();

            $pdo->prepare("
                UPDATE publicacion SET
                    pub_tc_id = ?, pub_titulo = ?, pub_extracto = ?, pub_contenido = ?,
                    pub_estado = ?, pub_destacado = ?, pub_publico = ?, pub_fecha_pub = ?, ce_id = ?
                WHERE pub_id = ?
            ")->execute([$tc_id, $titulo, $extracto, $contenido,
                         $estado, $destacado, $publico, $fecha_pub, $ce_id, $pub_id]);

            // Reemplazar campos
            $pdo->prepare("DELETE FROM publicacion_campo_valor WHERE pcv_pub_id = ?")->execute([$pub_id]);
            _guardarCampos($pdo, $pub_id, $tc_id, $campos);


            // if (!empty($input['junta_miembros'])) {
            //     $insJdm = $pdo->prepare("
            //         INSERT INTO junta_directiva_miembro (jdm_pub_id, jdm_nombre, jdm_cargo, jdm_foto_ruta, jdm_orden)
            //         VALUES (?, ?, ?, ?, ?)
            //     ");
            //     foreach ($input['junta_miembros'] as $m) {
            //         $insJdm->execute([
            //             $pub_id,
            //             trim($m['nombre']   ?? ''),
            //             trim($m['cargo']    ?? ''),
            //             trim($m['foto_ruta'] ?? ''),
            //             (int)($m['orden']   ?? 1)
            //         ]);
            //     }
            // }

            // // Reemplazar galería de decanos
            // $pdo->prepare("DELETE FROM galeria_decano WHERE gd_pub_id = ?")->execute([$pub_id]);
            // if (!empty($input['galeria_decanos'])) {
            //     $insGd  = $pdo->prepare("
            //         INSERT INTO galeria_decano (gd_pub_id, gd_nombre, gd_foto_ruta, gd_orden)
            //         VALUES (?, ?, ?, ?)
            //     ");
            //     $insGdp = $pdo->prepare("
            //         INSERT INTO galeria_decano_periodo (gdp_gd_id, gdp_periodo, gdp_orden)
            //         VALUES (?, ?, ?)
            //     ");
            //     foreach ($input['galeria_decanos'] as $d) {
            //         $insGd->execute([
            //             $pub_id,
            //             trim($d['nombre']    ?? ''),
            //             trim($d['foto_ruta'] ?? ''),
            //             (int)($d['orden']    ?? 1)
            //         ]);
            //         $gd_id = (int)$pdo->lastInsertId();
            //         foreach (($d['periodos'] ?? []) as $idx => $periodo) {
            //             $insGdp->execute([$gd_id, trim($periodo), $idx + 1]);
            //         }
            //     }
            // }

            // Reemplazar etiquetas
            $pdo->prepare("DELETE FROM publicacion_etiqueta WHERE pe_pub_id = ?")->execute([$pub_id]);
            if (!empty($etiquetas)) {
                $insEti = $pdo->prepare("
                    INSERT IGNORE INTO publicacion_etiqueta (pe_pub_id, pe_eti_id) VALUES (?, ?)
                ");
                foreach ($etiquetas as $eti_id) {
                    if ($eti_id > 0) $insEti->execute([$pub_id, (int)$eti_id]);
                }
            }

            $pdo->prepare("DELETE FROM junta_directiva_miembro WHERE jdm_pub_id = ?")->execute([$pub_id]);
            // Miembros de junta directiva
            if (!empty($input['junta_miembros'])) {
                $insJdm = $pdo->prepare("
                    INSERT INTO junta_directiva_miembro 
                        (jdm_pub_id, col_id, cargo_id, jdm_nombre, jdm_cargo, jdm_foto_ruta, jdm_orden)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                foreach ($input['junta_miembros'] as $m) {
                    $insJdm->execute([
                        $pub_id,
                        !empty($m['col_id'])   ? (int)$m['col_id']   : null,
                        !empty($m['cargo_id']) ? (int)$m['cargo_id'] : null,
                        trim($m['nombre']    ?? ''),
                        trim($m['cargo']     ?? ''),
                        trim($m['foto_ruta'] ?? ''),
                        (int)($m['orden']    ?? 1)
                    ]);
                }
            }
            $pdo->prepare("DELETE FROM galeria_decano WHERE gd_pub_id = ?")->execute([$pub_id]);
            // Galería de decanos
            if (!empty($input['galeria_decanos'])) {
                $insGd  = $pdo->prepare("
                    INSERT INTO galeria_decano (gd_pub_id, col_id, gd_nombre, gd_foto_ruta, gd_orden)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $insGdp = $pdo->prepare("
                    INSERT INTO galeria_decano_periodo (gdp_gd_id, gdp_periodo, gdp_orden)
                    VALUES (?, ?, ?)
                ");
                foreach ($input['galeria_decanos'] as $d) {
                    $insGd->execute([
                        $pub_id,
                        !empty($d['col_id']) ? (int)$d['col_id'] : null,
                        trim($d['nombre']    ?? ''),
                        trim($d['foto_ruta'] ?? ''),
                        (int)($d['orden']    ?? 1)
                    ]);
                    $gd_id = (int)$pdo->lastInsertId();
                    foreach (($d['periodos'] ?? []) as $idx => $periodo) {
                        if (trim($periodo)) {
                            $insGdp->execute([$gd_id, trim($periodo), $idx + 1]);
                        }
                    }
                }
            }

            if ($tc_id === 9) {
                $anio = !empty($input['pub_anio']) ? (int)$input['pub_anio'] : (int)date('Y');
                $pdo->prepare("UPDATE publicacion SET pub_anio = ? WHERE pub_id = ?")->execute([$anio, $pub_id]);
                _guardarContenidoInstitucional($pdo, $pub_id, $input);
                _guardarValoresInstitucionales($pdo, $pub_id, $input['valores_institucionales'] ?? []);
            }

            $pdo->commit();
            echo json_encode(['ok' => true, 'msg' => 'Publicación actualizada correctamente']);
            break;

        // ── POST: cambiar estado ───────────────────────────
        case 'cambiar_estado':
            $input  = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $pub_id = (int)($input['pub_id'] ?? 0);
            $estado = $input['pub_estado'] ?? '';
            if (!$pub_id || !in_array($estado, ['borrador','publicado','programado'])) {
                echo json_encode(['ok' => false, 'msg' => 'Datos inválidos']); break;
            }
            $pdo->prepare("UPDATE publicacion SET pub_estado = ? WHERE pub_id = ?")->execute([$estado, $pub_id]);
            echo json_encode(['ok' => true, 'estado' => $estado, 'msg' => 'Estado actualizado']);
            break;

        // ── POST: duplicar ─────────────────────────────────
        case 'duplicar':
            $input  = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $pub_id = (int)($input['pub_id'] ?? 0);
            if (!$pub_id) { echo json_encode(['ok' => false, 'msg' => 'ID requerido']); break; }

            $pdo->beginTransaction();

            $orig = $pdo->prepare("SELECT * FROM publicacion WHERE pub_id = ?");
            $orig->execute([$pub_id]);
            $p = $orig->fetch(PDO::FETCH_ASSOC);
            if (!$p) { $pdo->rollBack(); echo json_encode(['ok' => false, 'msg' => 'No encontrado']); break; }

            $pdo->prepare("
                INSERT INTO publicacion
                    (pub_tc_id, pub_titulo, pub_extracto, pub_contenido,
                     pub_estado, pub_destacado, pub_publico, pub_fecha_pub, ce_id)
                VALUES (?, ?, ?, ?, 'borrador', ?, ?, ?, ?)
            ")->execute([
                $p['pub_tc_id'], '[Copia] ' . $p['pub_titulo'],
                $p['pub_extracto'], $p['pub_contenido'],
                $p['pub_destacado'], $p['pub_publico'], $p['pub_fecha_pub'], $p['ce_id'] ?? null
            ]);
            $nuevo_id = (int)$pdo->lastInsertId();

            // Copiar campos
            $c_orig = $pdo->prepare("SELECT * FROM publicacion_campo_valor WHERE pcv_pub_id = ?");
            $c_orig->execute([$pub_id]);
            $ins_c = $pdo->prepare("INSERT INTO publicacion_campo_valor (pcv_pub_id, pcv_tcam_id, pcv_valor) VALUES (?, ?, ?)");
            foreach ($c_orig->fetchAll(PDO::FETCH_ASSOC) as $c) {
                $ins_c->execute([$nuevo_id, $c['pcv_tcam_id'], $c['pcv_valor']]);
            }

            // Copiar etiquetas
            $e_orig = $pdo->prepare("SELECT pe_eti_id FROM publicacion_etiqueta WHERE pe_pub_id = ?");
            $e_orig->execute([$pub_id]);
            $ins_e = $pdo->prepare("INSERT IGNORE INTO publicacion_etiqueta (pe_pub_id, pe_eti_id) VALUES (?, ?)");
            foreach ($e_orig->fetchAll(PDO::FETCH_COLUMN) as $eti_id) {
                $ins_e->execute([$nuevo_id, $eti_id]);
            }

            // Copiar multimedia
            $m_orig = $pdo->prepare("SELECT pm_med_id FROM publicacion_multimedia WHERE pm_pub_id = ?");
            $m_orig->execute([$pub_id]);
            $ins_m = $pdo->prepare("INSERT IGNORE INTO publicacion_multimedia (pm_pub_id, pm_med_id) VALUES (?, ?)");
            foreach ($m_orig->fetchAll(PDO::FETCH_COLUMN) as $med_id) {
                $ins_m->execute([$nuevo_id, $med_id]);
            }

            $pdo->commit();
            echo json_encode(['ok' => true, 'id' => $nuevo_id, 'msg' => 'Publicación duplicada']);
            break;

        // ── POST: sumar vista ──────────────────────────────
        case 'vista':
            $input  = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $pub_id = (int)($input['pub_id'] ?? 0);
            if (!$pub_id) { echo json_encode(['ok' => false, 'msg' => 'ID requerido']); break; }
            $pdo->prepare("UPDATE publicacion SET pub_vistas = pub_vistas + 1 WHERE pub_id = ?")->execute([$pub_id]);
            echo json_encode(['ok' => true]);
            break;

        // ── POST: eliminar ─────────────────────────────────
        case 'eliminar':
            $input  = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $pub_id = (int)($input['pub_id'] ?? 0);
            if (!$pub_id) { echo json_encode(['ok' => false, 'msg' => 'ID requerido']); break; }

            $existe = $pdo->prepare("SELECT pub_id FROM publicacion WHERE pub_id = ?");
            $existe->execute([$pub_id]);
            if (!$existe->fetchColumn()) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'La publicación no fue encontrada.']);
                break;
            }

            $pdo->beginTransaction();
            $del = $pdo->prepare("DELETE FROM publicacion WHERE pub_id = ?");
            $del->execute([$pub_id]);

            if ($del->rowCount() !== 1) {
                $pdo->rollBack();
                http_response_code(409);
                echo json_encode(['ok' => false, 'msg' => 'La publicación ya no existe; puede que haya sido eliminada por otra persona.']);
                break;
            }

            $pdo->commit();
            echo json_encode(['ok' => true, 'msg' => 'Publicación eliminada']);
            break;

        // ── POST: eliminar múltiples ───────────────────────
        case 'eliminar_multiple':
            $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
            $ids   = array_filter(array_map('intval', $input['ids'] ?? []), fn($v) => $v > 0);
            if (empty($ids)) { echo json_encode(['ok' => false, 'msg' => 'Sin IDs']); break; }
            $ph = implode(',', array_fill(0, count($ids), '?'));
            $del = $pdo->prepare("DELETE FROM publicacion WHERE pub_id IN ($ph)");
            $del->execute(array_values($ids));
            echo json_encode(['ok' => true, 'msg' => $del->rowCount() . ' publicación(es) eliminada(s)']);
            break;

        // ── POST: cambiar estado (uno o varios) ────────────
        case 'cambiar_estado_multiple':
            $body = json_decode(file_get_contents('php://input'), true);
            $ids  = array_filter(array_map('intval', $body['ids'] ?? []));
            $est  = in_array($body['estado'] ?? '', ['publicado','borrador','programado'])
                    ? $body['estado'] : null;
            if (!$ids || !$est) { echo json_encode(['ok'=>false,'msg'=>'Datos inválidos']); break; }

            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare(
                "UPDATE publicacion SET pub_estado=?, pub_updated_at=NOW()
                WHERE pub_id IN ($placeholders)"
            );
            $stmt->execute([$est, ...$ids]);
            echo json_encode(['ok'=>true,'msg'=>$stmt->rowCount().' publicación(es) actualizadas']);
            break;

        default:
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida']);
            break;
    }

} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    error_log('api/publicaciones.php: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error al procesar la solicitud.']);
}

/* ── Helper: guardar campos personalizados ────────────────
   ──────────────────────────────────────────────────────── */
function _guardarCampos(PDO $pdo, int $pub_id, int $tc_id, array $campos): void
{
    if (empty($campos)) return;

    $tcMap = [];
    $rows  = $pdo->prepare("SELECT tcam_id, tcam_nombre FROM tipo_campo WHERE tcam_tc_id = ?");
    $rows->execute([$tc_id]);
    foreach ($rows->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $tcMap[strtolower(trim($r['tcam_nombre']))] = (int)$r['tcam_id'];
    }
    $insTC = $pdo->prepare("
        INSERT INTO tipo_campo (tcam_tc_id, tcam_nombre, tcam_tipo, tcam_requerido, tcam_orden)
        VALUES (?, ?, 'texto', 0, 99)
    ");

    $ins = $pdo->prepare("
        INSERT INTO publicacion_campo_valor (pcv_pub_id, pcv_tcam_id, pcv_valor, col_id)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE pcv_valor = VALUES(pcv_valor), col_id = VALUES(col_id)
    ");

    foreach ($campos as $c) {
        $valor = trim($c['valor'] ?? $c['pcv_valor'] ?? '');
        if ($valor === '') continue;

        if (!empty($c['tcam_id'])) {
            $tcam_id = (int)$c['tcam_id'];
        } else {
            $nombre  = strtolower(trim($c['nombre'] ?? $c['tcam_nombre'] ?? ''));
            if (!isset($tcMap[$nombre])) {
                // Crear el campo dinámicamente
                $nombreTruncado = mb_substr(ucfirst($nombre), 0, 290);
                $insTC->execute([$tc_id, $nombreTruncado]);
                $tcam_id = (int)$pdo->lastInsertId();
                $tcMap[$nombre] = $tcam_id;
            } else {
                $tcam_id = $tcMap[$nombre];
            }
        }
        if ($tcam_id > 0) {
            $colId = !empty($c['col_id']) ? (int)$c['col_id'] : null;
            $ins->execute([$pub_id, $tcam_id, $valor, $colId]);
        }
    }
}

function _guardarContenidoInstitucional(PDO $pdo, int $pub_id, array $input): void
{
    $existe = $pdo->prepare("SELECT ci_id FROM contenido_institucional WHERE ci_pub_id = ?");
    $existe->execute([$pub_id]);
    $ci = $existe->fetch(PDO::FETCH_ASSOC);

    $mision_titulo    = trim($input['mision_titulo']    ?? 'Misión');
    $mision_subtitulo = trim($input['mision_subtitulo'] ?? '');
    $mision_texto     = trim($input['mision_texto']     ?? '');
    $vision_titulo    = trim($input['vision_titulo']    ?? 'Visión');
    $vision_subtitulo = trim($input['vision_subtitulo'] ?? '');
    $vision_texto     = trim($input['vision_texto']     ?? '');
    $mision_med_id    = !empty($input['mision_med_id']) ? (int)$input['mision_med_id'] : null;
    $vision_med_id    = !empty($input['vision_med_id']) ? (int)$input['vision_med_id'] : null;
    $valores_desc = trim($input['valores_descripcion'] ?? '');

    if ($ci) {
        $pdo->prepare("
            UPDATE contenido_institucional SET
                ci_mision_titulo = ?, ci_mision_subtitulo = ?, ci_mision_texto = ?, ci_mision_med_id = ?,
                ci_vision_titulo = ?, ci_vision_subtitulo = ?, ci_vision_texto = ?, ci_vision_med_id = ?, ci_valores_descripcion = ?
            WHERE ci_pub_id = ?
        ")->execute([
            $mision_titulo, $mision_subtitulo, $mision_texto, $mision_med_id,
            $vision_titulo, $vision_subtitulo, $vision_texto, $vision_med_id,
            $valores_desc,  
            $pub_id
        ]);
    } else {
        $pdo->prepare("
            INSERT INTO contenido_institucional
                (ci_pub_id, ci_mision_titulo, ci_mision_subtitulo, ci_mision_texto, ci_mision_med_id,
                 ci_vision_titulo, ci_vision_subtitulo, ci_vision_texto, ci_vision_med_id, ci_valores_descripcion)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ")->execute([
            $pub_id,
            $mision_titulo, $mision_subtitulo, $mision_texto, $mision_med_id,
            $vision_titulo, $vision_subtitulo, $vision_texto, $vision_med_id,
            $valores_desc  // ← faltaba este
        ]);
    }
}

function _guardarValoresInstitucionales(PDO $pdo, int $pub_id, array $valores): void
{
    $pdo->prepare("DELETE FROM VALOR_INSTITUCIONAL WHERE vi_pub_id = ?")->execute([$pub_id]);

    $ins = $pdo->prepare("
        INSERT INTO VALOR_INSTITUCIONAL (vi_pub_id, vi_icono, vi_titulo, vi_texto, vi_orden, vi_activo)
        VALUES (?, ?, ?, ?, ?, 1)
    ");
    foreach ($valores as $v) {
        $titulo = trim($v['titulo'] ?? '');
        if (!$titulo) continue;
        $ins->execute([
            $pub_id,
            trim($v['imagen'] ?? ''),
            $titulo,
            trim($v['desc'] ?? ''),
            (int)($v['orden'] ?? 1)
        ]);
    }
}

