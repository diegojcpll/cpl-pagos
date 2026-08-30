<?php
// Acciones: obtener | guardar

require_once __DIR__ . '/../core/db.php';
header('Content-Type: application/json; charset=utf-8');

$action = $_REQUEST['action'] ?? '';

try {
    $pdo = DB::connect();

    switch ($action) {

        // ── GET: obtener datos actuales (para cargar la vista) ──
        case 'obtener':
            // 1. Obtener Datos Generales (Contacto + Logos)
            $stmtC = $pdo->query("SELECT * FROM CDL_DATOS_GENERALES LIMIT 1");
            $contacto = $stmtC->fetch(PDO::FETCH_ASSOC) ?: null;

            // 2. Obtener Redes Sociales
            $stmtR = $pdo->query("
                SELECT crs.*, rs.rs_nombre as nombre, rs.rs_icono_ruta as icono_ruta 
                FROM CDL_REDES_SOCIALES crs
                JOIN REDES_SOCIALES rs ON crs.rs_id = rs.rs_id
                ORDER BY crs.cdlrs_orden ASC
            ");
            $redes = $stmtR->fetchAll(PDO::FETCH_ASSOC) ?: [];

            
            $stmtAll = $pdo->query("SELECT rs_id, rs_nombre AS nombre, rs_abreviatura AS abreviatura, rs_uso AS uso, rs_icono_ruta AS icono_ruta, rs_estado AS estado FROM REDES_SOCIALES ORDER BY rs_nombre ASC");
            $redesDisponibles = $stmtAll->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $stmtS = $pdo->query("SELECT * FROM SIMBOLOGIA ORDER BY sim_id ASC");
            $simbologiaRows = $stmtS->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $simbologia = [];
            $simbologiaColores = [];
            foreach ($simbologiaRows as $row) {
                if (!empty($row['sim_valor_hex']) && empty($row['sim_ruta_imagen'])) {
                    $key = 'sim_' . $row['sim_id'];
                    $simbologiaColores[$key] = [
                        'valor' => $row['sim_valor_hex'],
                        'label' => $row['sim_nombre'],
                        'description' => $row['sim_descripcion'],
                        'abreviatura' => $row['sim_abreviatura'],
                        'visible' => (int)$row['sim_estado'],
                        'sim_id' => (int)$row['sim_id']
                    ];
                } else {
                    $simbologia[] = $row;
                }
            }

            // 3. Obtener Colores
            $stmtCol = $pdo->query("SELECT * FROM CDL_COLORES");
            $coloresData = $stmtCol->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $colores = [];
            foreach ($coloresData as $row) {
                if (!isset($colores[$row['seccion']])) {
                    $colores[$row['seccion']] = [];
                }
                $colores[$row['seccion']][$row['campo']] = $row['valor_hex'];
            }

            $colores['simbologia'] = $simbologiaColores;

            // 4. Obtener Preguntas Frecuentes
            $stmtFaq = $pdo->query("SELECT * FROM PREGUNTAS_FRECUENTES ORDER BY pf_id ASC");
            $faqs = $stmtFaq->fetchAll(PDO::FETCH_ASSOC) ?: [];

            echo json_encode([
                'success' => true, 
                'data' => [
                    'contacto' => $contacto, 
                    'redes' => $redes,
                    'disponibles' => $redesDisponibles,
                    'simbologia' => $simbologia,
                    'colores' => $colores,
                    'faqs' => $faqs
                ]
            ]);
            break;

        // ── POST: guardar todo ──────────────────────
        case 'guardar':
            try {
                $pdo->beginTransaction();

                // ==========================================
                // 1. GUARDAR / ACTUALIZAR DATOS GENERALES (CONTACTO + LOGOS)
                // ==========================================
                $dir = $_POST['contacto_direccion'] ?? '';
                $email = $_POST['contacto_email'] ?? '';
                $tel = $_POST['contacto_tel'] ?? '';
                $cel = $_POST['contacto_cel'] ?? '';
                $horario = $_POST['contacto_horario'] ?? '';

                // Logos
                $uploadDir = __DIR__ . '/../assets/uploads/logos/';
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $publicLogosPath = 'assets/uploads/logos/';

                // Obtener datos actuales
                $stmtC = $pdo->query("SELECT * FROM CDL_DATOS_GENERALES LIMIT 1");
                $currentData = $stmtC->fetch(PDO::FETCH_ASSOC);

                $logoPrincipal = $_POST['logo_principal_actual'] ?? ($currentData['cdl_logo_principal'] ?? '');
                $logoOscuro = $_POST['logo_oscuro_actual'] ?? ($currentData['cdl_logo_oscuro'] ?? '');
                $favicon = $_POST['favicon_actual'] ?? ($currentData['cdl_favicon'] ?? '');

                // Limpiar la ruta para que no tenga ../../
                $logoPrincipal = str_replace('../../', '', $logoPrincipal);
                $logoOscuro = str_replace('../../', '', $logoOscuro);
                $favicon = str_replace('../../', '', $favicon);

                $logoFiles = [
                    'logo-principal' => &$logoPrincipal,
                    'logo-oscuro' => &$logoOscuro,
                    'favicon' => &$favicon
                ];

                foreach ($logoFiles as $key => &$path) {
                    if (isset($_FILES[$key]) && $_FILES[$key]['error'] === UPLOAD_ERR_OK) {
                        $ext = pathinfo($_FILES[$key]['name'], PATHINFO_EXTENSION);
                        $fileName = $key . '_' . time() . '.' . $ext;
                        if (move_uploaded_file($_FILES[$key]['tmp_name'], $uploadDir . $fileName)) {
                            $path = $publicLogosPath . $fileName;
                        }
                    }
                }

                if ($currentData) {
                    $stmtUpdateC = $pdo->prepare("
                        UPDATE CDL_DATOS_GENERALES 
                        SET cdl_direccion_fiscal = ?, cdl_email = ?, cdl_telefono = ?, cdl_celular = ?, 
                            cdl_horario_atencion = ?, cdl_logo_principal = ?, cdl_logo_oscuro = ?, cdl_favicon = ?
                        WHERE cdl_id = ?
                    ");
                    $stmtUpdateC->execute([$dir, $email, $tel, $cel, $horario, $logoPrincipal, $logoOscuro, $favicon, $currentData['cdl_id']]);
                    $cdl_id = $currentData['cdl_id'];
                } else {
                    $stmtInsertC = $pdo->prepare("
                        INSERT INTO CDL_DATOS_GENERALES (cdl_direccion_fiscal, cdl_email, cdl_telefono, cdl_celular, cdl_horario_atencion, cdl_logo_principal, cdl_logo_oscuro, cdl_favicon, cdl_estado) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
                    ");
                    $stmtInsertC->execute([$dir, $email, $tel, $cel, $horario, $logoPrincipal, $logoOscuro, $favicon]);
                    $cdl_id = $pdo->lastInsertId();
                }

                // Aseguramos tener un cdl_id válido
                if (!$cdl_id) { $cdl_id = 1; }

                // ==========================================
                // 2. GUARDAR REDES SOCIALES
                // ==========================================
                $redesRecibidas = $_POST['redes'] ?? [];

                // Obtener IDs actuales mapeados por nombre de red
                $stmtActuales = $pdo->prepare("
                    SELECT crs.cdlrs_id, rs.rs_nombre, rs.rs_id 
                    FROM CDL_REDES_SOCIALES crs
                    JOIN REDES_SOCIALES rs ON crs.rs_id = rs.rs_id
                    WHERE crs.cdl_id = ?
                ");
                $stmtActuales->execute([$cdl_id]);
                $actuales = [];
                foreach ($stmtActuales->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $actuales[strtolower(trim($row['rs_nombre']))] = [
                        'cdlrs_id' => $row['cdlrs_id'],
                        'rs_id' => $row['rs_id']
                    ];
                }

                $uploadRedesDir = __DIR__ . '/../assets/uploads/iconos/';
                if (!file_exists($uploadRedesDir)) mkdir($uploadRedesDir, 0777, true);
                $publicRedesPath = 'assets/uploads/iconos/';

                $redesGuardadas = [];
                $orden = 1;

                foreach ($redesRecibidas as $index => $red) {
                    $nombre = $red['nombre'];
                    $nombreKey = strtolower(trim($nombre));
                    $url = $red['url'];
                    $visible = (int)($red['visible'] ?? 1);
                    $iconoRuta = $red['icono_actual'] ?? '';
                    $iconoRuta = str_replace('../../', '', $iconoRuta);

                    // Procesar archivo si existe
                    $fileKey = 'redes_iconos_' . $index;
                    if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
                        $ext = pathinfo($_FILES[$fileKey]['name'], PATHINFO_EXTENSION);
                        $fileName = 'red_' . time() . '_' . $index . '.' . $ext;
                        if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $uploadRedesDir . $fileName)) {
                            $iconoRuta = $publicRedesPath . $fileName;
                        }
                    }

                    // Buscar o crear la red en REDES_SOCIALES
                    $stmtRS = $pdo->prepare("SELECT rs_id FROM REDES_SOCIALES WHERE LOWER(TRIM(rs_nombre)) = ? LIMIT 1");
                    $stmtRS->execute([$nombreKey]);
                    $rs_id = $stmtRS->fetchColumn();

                    if (!$rs_id) {
                        $stmtInsertRS = $pdo->prepare("INSERT INTO REDES_SOCIALES (rs_nombre, rs_icono_ruta, rs_estado) VALUES (?, ?, 1)");
                        $stmtInsertRS->execute([$nombre, $iconoRuta]);
                        $rs_id = $pdo->lastInsertId();
                    } else {
                        $pdo->prepare("UPDATE REDES_SOCIALES SET rs_icono_ruta = ? WHERE rs_id = ?")->execute([$iconoRuta, $rs_id]);
                    }

                    // Actualizar o insertar en CDL_REDES_SOCIALES
                    if (isset($actuales[$nombreKey])) {
                        // Actualizar registro existente manteniendo el ID
                        $cdlrs_id = $actuales[$nombreKey]['cdlrs_id'];
                        $pdo->prepare("UPDATE CDL_REDES_SOCIALES SET rs_id = ?, cdlrs_enlace = ?, cdlrs_orden = ?, cdlrs_estado = ? WHERE cdlrs_id = ?")
                            ->execute([$rs_id, $url, $orden, $visible, $cdlrs_id]);
                    } else {
                        // Insertar nuevo registro
                        $pdo->prepare("INSERT INTO CDL_REDES_SOCIALES (cdl_id, rs_id, cdlrs_enlace, cdlrs_orden, cdlrs_estado) VALUES (?, ?, ?, ?, ?)")
                            ->execute([$cdl_id, $rs_id, $url, $orden, $visible]);
                    }

                    $redesGuardadas[] = $nombreKey;
                    $orden++;
                }

                // Eliminar redes que fueron removidas del formulario
                foreach ($actuales as $nombreKey => $data) {
                    if (!in_array($nombreKey, $redesGuardadas)) {
                        $pdo->prepare("DELETE FROM CDL_REDES_SOCIALES WHERE cdlrs_id = ?")->execute([$data['cdlrs_id']]);
                    }
                }

                // ==========================================
                // 3. GUARDAR SIMBOLOGÍA
                // ==========================================
                $simbologiaRecibida = $_POST['simbologia'] ?? [];

                $stmtActualSimb = $pdo->query("SELECT sim_id, sim_ruta_imagen FROM SIMBOLOGIA");
                $actualesSimb = [];
                foreach ($stmtActualSimb->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $actualesSimb[$row['sim_id']] = $row;
                }

                $uploadSimbologiaDir = __DIR__ . '/../assets/uploads/simbologia/';
                if (!file_exists($uploadSimbologiaDir)) {
                    mkdir($uploadSimbologiaDir, 0777, true);
                }
                $publicSimbologiaPath = 'assets/uploads/simbologia/';

                $simbologiaGuardada = [];
                foreach ($simbologiaRecibida as $index => $simbolo) {
                    $sim_id = isset($simbolo['id']) ? (int)$simbolo['id'] : 0;
                    $sim_nombre = trim($simbolo['nombre'] ?? '');
                    $sim_descripcion = trim($simbolo['descripcion'] ?? '');
                    $sim_abreviatura = trim($simbolo['abreviatura'] ?? '');
                    $sim_estado = isset($simbolo['estado']) ? (int)$simbolo['estado'] : 1;
                    $sim_ruta_imagen = trim($simbolo['ruta_imagen_actual'] ?? '');
                    $sim_ruta_imagen = str_replace('../../', '', $sim_ruta_imagen);
                    $sim_valor_hex = trim($simbolo['valor_hex'] ?? '');

                    $fileKey = 'sim_ruta_imagen_' . $index;
                    if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
                        $ext = pathinfo($_FILES[$fileKey]['name'], PATHINFO_EXTENSION);
                        $fileName = 'simbologia_' . time() . '_' . $index . '.' . $ext;
                        if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $uploadSimbologiaDir . $fileName)) {
                            $sim_ruta_imagen = $publicSimbologiaPath . $fileName;
                        }
                    }

                    if (!$sim_nombre && !$sim_descripcion && !$sim_abreviatura && !$sim_ruta_imagen && !$sim_valor_hex) {
                        continue;
                    }

                    if ($sim_id && isset($actualesSimb[$sim_id])) {
                        $stmtUpdateS = $pdo->prepare("UPDATE SIMBOLOGIA SET sim_nombre = ?, sim_descripcion = ?, sim_abreviatura = ?, sim_ruta_imagen = ?, sim_estado = ?, sim_valor_hex = ? WHERE sim_id = ?");
                        $stmtUpdateS->execute([$sim_nombre, $sim_descripcion, $sim_abreviatura, $sim_ruta_imagen, $sim_estado, $sim_valor_hex, $sim_id]);
                    } else {
                        $stmtInsertS = $pdo->prepare("INSERT INTO SIMBOLOGIA (sim_nombre, sim_descripcion, sim_abreviatura, sim_ruta_imagen, sim_estado, sim_valor_hex) VALUES (?, ?, ?, ?, ?, ?)");
                        $stmtInsertS->execute([$sim_nombre, $sim_descripcion, $sim_abreviatura, $sim_ruta_imagen, $sim_estado, $sim_valor_hex]);
                        $sim_id = $pdo->lastInsertId();
                    }

                    if ($sim_id) {
                        $simbologiaGuardada[] = $sim_id;
                    }
                }

                foreach ($actualesSimb as $sim_id => $row) {
                    if (!in_array($sim_id, $simbologiaGuardada, true)) {
                        if (!empty($row['sim_ruta_imagen'])) {
                            $imagePath = __DIR__ . '/../' . $row['sim_ruta_imagen'];
                            if (file_exists($imagePath)) {
                                @unlink($imagePath);
                            }
                        }
                        $pdo->prepare("DELETE FROM SIMBOLOGIA WHERE sim_id = ?")->execute([$sim_id]);
                    }
                }

                // ==========================================
                // 4. GUARDAR COLORES
                // ==========================================
                $coloresRecibidos = $_POST['colores'] ?? [];

                // Obtener colores actuales mapeados por (seccion, campo)
                $stmtColoresActuales = $pdo->prepare("SELECT color_id, seccion, campo FROM CDL_COLORES WHERE cdl_id = ?");
                $stmtColoresActuales->execute([$cdl_id]);
                $coloresActuales = [];
                foreach ($stmtColoresActuales->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $key = $row['seccion'] . '|' . $row['campo'];
                    $coloresActuales[$key] = $row['color_id'];
                }

                // Guardar colores recibidos
                foreach ($coloresRecibidos as $seccion => $campos) {
                    if ($seccion === 'simbologia') {
                        continue;
                    }
                    foreach ($campos as $campo => $valor) {
                        $key = $seccion . '|' . $campo;

                        if (isset($coloresActuales[$key])) {
                            // Actualizar registro existente manteniendo el ID
                            $color_id = $coloresActuales[$key];
                            $pdo->prepare("UPDATE CDL_COLORES SET valor_hex = ? WHERE color_id = ?")->execute([$valor, $color_id]);
                        } else {
                            // Insertar nuevo registro
                            $pdo->prepare("INSERT INTO CDL_COLORES (cdl_id, seccion, campo, valor_hex) VALUES (?, ?, ?, ?)")->execute([$cdl_id, $seccion, $campo, $valor]);
                        }
                    }
                }

                // ==========================================
                // 5. GUARDAR PREGUNTAS FRECUENTES
                // ==========================================
                $faqsRecibidos = $_POST['faqs'] ?? [];

                // Obtener IDs actuales para saber cuáles eliminar
                $stmtActualFaqs = $pdo->query("SELECT pf_id FROM PREGUNTAS_FRECUENTES");
                $actualesFaqs = [];
                foreach ($stmtActualFaqs->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $actualesFaqs[$row['pf_id']] = true;
                }

                $faqsGuardadas = [];
                foreach ($faqsRecibidos as $faq) {
                    $pf_id = isset($faq['id']) ? (int)$faq['id'] : 0;
                    $pregunta = trim($faq['pregunta'] ?? '');
                    $respuesta = trim($faq['respuesta'] ?? '');
                    $estado = isset($faq['estado']) ? (int)$faq['estado'] : 1;

                    if (!$pregunta && !$respuesta) continue;

                    if ($pf_id && isset($actualesFaqs[$pf_id])) {
                        $stmtUpdateFaq = $pdo->prepare("UPDATE PREGUNTAS_FRECUENTES SET pf_nombre_pregunta = ?, pf_nombre_respuesta = ?, pf_estado = ? WHERE pf_id = ?");
                        $stmtUpdateFaq->execute([$pregunta, $respuesta, $estado, $pf_id]);
                        $faqsGuardadas[] = $pf_id;
                    } else {
                        $stmtInsertFaq = $pdo->prepare("INSERT INTO PREGUNTAS_FRECUENTES (pf_nombre_pregunta, pf_nombre_respuesta, pf_estado) VALUES (?, ?, ?)");
                        $stmtInsertFaq->execute([$pregunta, $respuesta, $estado]);
                        $faqsGuardadas[] = $pdo->lastInsertId();
                    }
                }

                // Eliminar faqs que fueron removidas del formulario
                foreach ($actualesFaqs as $pf_id => $val) {
                    if (!in_array($pf_id, $faqsGuardadas, true)) {
                        $pdo->prepare("DELETE FROM PREGUNTAS_FRECUENTES WHERE pf_id = ?")->execute([$pf_id]);
                    }
                }

                $pdo->commit();
                echo json_encode(['success' => true, 'message' => 'Configuración guardada correctamente']);

            } catch (Exception $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
            break;

        default:
            throw new Exception('Acción no válida');
    }

} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
