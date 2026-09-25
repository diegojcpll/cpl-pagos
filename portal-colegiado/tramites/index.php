<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../core/funciones.php';
require_once __DIR__ . '/../../core/db.php';

$user = portal_require_auth();

// Conexión PDO central
$pdo = get_db_connection();
$pageTitle = 'Buzón de Trámites';
$currentSection = 'tramites';

// ====== API ENDPOINTS ======
$action = isset($_GET['action']) ? trim($_GET['action']) : (isset($_POST['action']) ? trim($_POST['action']) : null);

if ($action) {
    header('Content-Type: application/json');
    
    // DETALLAR TRÁMITE
    if ($action === 'detallar' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $tramiteId = isset($_GET['id']) ? trim($_GET['id']) : null;
        
        if (!$tramiteId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'ID de trámite requerido']);
            exit;
        }
        
        try {
            $stmt = $pdo->prepare("
                SELECT t.tra_id, t.tra_titulo, t.tra_descripcion, t.tra_estado, t.tra_costo,
                        t.tra_fecha_creacion, t.tra_archivo_path, tt.tit_id, tt.tit_nombre, tt.tit_grupo, tt.tit_monto
                FROM tramite t
                LEFT JOIN tipo_tramite tt ON t.tra_tipo_tramite_id = tt.tit_id
                WHERE t.tra_id = ? AND t.tra_usuario_id = ?
            ");
            
            $stmt->execute([$tramiteId, $user['usu_id']]);
            $tramite = $stmt->fetch();
            
            if (!$tramite) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Trámite no encontrado']);
                exit;
            }
            
            echo json_encode([
                'success' => true,
                'data' => [
                    'id' => $tramite['tra_id'],
                    'titulo' => $tramite['tra_titulo'],
                    'descripcion' => $tramite['tra_descripcion'],
                    'estado' => $tramite['tra_estado'],
                    'costo' => 'S/ ' . number_format($tramite['tra_costo'], 2),
                    'fecha' => date('d/m/Y H:i', strtotime($tramite['tra_fecha_creacion'])),
                    'tipo_nombre' => $tramite['tit_nombre'],
                    'grupo' => ucfirst(str_replace('_', ' ', $tramite['tit_grupo'])),
                    'archivo' => $tramite['tra_archivo_path'] ? (BASE_PATH . '/' . $tramite['tra_archivo_path']) : null
                ]
            ]);
            exit;
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit;
        }
    }
    
    // EDITAR TRÁMITE
    if ($action === 'editar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $tramiteId = isset($_POST['id']) ? trim($_POST['id']) : null;
        $descripcion = isset($_POST['descripcion']) ? trim($_POST['descripcion']) : null;
        $estado = isset($_POST['estado']) ? trim($_POST['estado']) : null;
        
        if (!$tramiteId || !$descripcion) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Parámetros requeridos']);
            exit;
        }
        
        try {
            $checkStmt = $pdo->prepare("SELECT tra_id, tra_estado, tra_archivo_path FROM tramite WHERE tra_id = ? AND tra_usuario_id = ?");
            $checkStmt->execute([$tramiteId, $user['usu_id']]);
            $tramiteActual = $checkStmt->fetch();

            if (!$tramiteActual) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'No tienes permiso para modificar este trámite']);
                exit;
            }

            if (strtolower($tramiteActual['tra_estado']) !== 'pendiente') {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Solo puedes modificar un trámite mientras está Pendiente']);
                exit;
            }

            $updateFields = ['tra_descripcion = ?'];
            $params = [$descripcion];

            if (!empty($estado)) {
                $updateFields[] = 'tra_estado = ?';
                $params[] = $estado;
            }

            // Reemplazo opcional del voucher (mismas reglas que al crear el trámite)
            $rutaBdNueva = null;
            $rutaFisicaAnterior = null;
            $archivoNuevo = $_FILES['archivo'] ?? null;
            if ($archivoNuevo && isset($archivoNuevo['error']) && (int) $archivoNuevo['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo((string) $archivoNuevo['name'], PATHINFO_EXTENSION));
                $maxBytes = 50 * 1024 * 1024;

                if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'Formato de voucher no permitido']);
                    exit;
                }
                if ((int) $archivoNuevo['size'] > $maxBytes) {
                    http_response_code(400);
                    echo json_encode(['success' => false, 'error' => 'El voucher supera el límite de 50 MB']);
                    exit;
                }

                $directorioDestino = __DIR__ . '/../../uploads/tramites_colegiado/';
                if (!is_dir($directorioDestino)) {
                    mkdir($directorioDestino, 0755, true);
                }

                $nombreBase = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo((string) $archivoNuevo['name'], PATHINFO_FILENAME));
                $nombreArchivo = date('Ymd_His') . '_' . $nombreBase . '.' . $ext;
                $rutaFisica = $directorioDestino . $nombreArchivo;
                $rutaBdNueva = 'uploads/tramites_colegiado/' . $nombreArchivo;

                if (!move_uploaded_file((string) $archivoNuevo['tmp_name'], $rutaFisica)) {
                    http_response_code(500);
                    echo json_encode(['success' => false, 'error' => 'No se pudo guardar el nuevo voucher en el servidor']);
                    exit;
                }

                if (!empty($tramiteActual['tra_archivo_path'])) {
                    $rutaFisicaAnterior = __DIR__ . '/../../' . $tramiteActual['tra_archivo_path'];
                }

                $updateFields[] = 'tra_archivo_path = ?';
                $params[] = $rutaBdNueva;
            }

            $params[] = $tramiteId;
            $params[] = $user['usu_id'];

            $updateStmt = $pdo->prepare("
                UPDATE tramite
                SET " . implode(', ', $updateFields) . "
                WHERE tra_id = ? AND tra_usuario_id = ?
            ");

            $updateStmt->execute($params);

            // Solo se borra el voucher anterior una vez que el nuevo quedó guardado en la BD
            if ($rutaFisicaAnterior && is_file($rutaFisicaAnterior)) {
                @unlink($rutaFisicaAnterior);
            }

            echo json_encode(['success' => true, 'message' => 'Trámite actualizado exitosamente']);
            exit;
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit;
        }
    }
    
    // ELIMINAR TRÁMITE
    if ($action === 'eliminar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $tramiteId = isset($_POST['id']) ? trim($_POST['id']) : null;
        
        if (!$tramiteId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'ID de trámite requerido']);
            exit;
        }
        
        try {
            $checkStmt = $pdo->prepare("SELECT tra_estado FROM tramite WHERE tra_id = ? AND tra_usuario_id = ?");
            $checkStmt->execute([$tramiteId, $user['usu_id']]);
            $tramite = $checkStmt->fetch();
            
            if (!$tramite) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'No tienes permiso para eliminar este trámite']);
                exit;
            }
            
            if (strtolower($tramite['tra_estado']) !== 'pendiente') {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Solo puedes eliminar un trámite mientras está Pendiente']);
                exit;
            }
            
            $deleteStmt = $pdo->prepare("DELETE FROM tramite WHERE tra_id = ? AND tra_usuario_id = ?");
            $deleteStmt->execute([$tramiteId, $user['usu_id']]);
            
            echo json_encode(['success' => true, 'message' => 'Trámite eliminado exitosamente']);
            exit;
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit;
        }
    }
    
    // GUARDAR TRÁMITE
    if ($action === 'guardar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $tipo_tramite = isset($_POST['tipo_tramite']) ? trim($_POST['tipo_tramite']) : null;
        $descripcion  = isset($_POST['descripcion'])  ? trim($_POST['descripcion'])  : null;
        $archivoVoucher = $_FILES['archivo'] ?? null;

        $tiposPermitidos = ['Certificado de habilidad', 'Constancia de adeudo'];

        if (!$tipo_tramite || !$descripcion) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Todos los campos son requeridos']);
            exit;
        }

        if (!$archivoVoucher || !isset($archivoVoucher['error']) || (int) $archivoVoucher['error'] !== UPLOAD_ERR_OK) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Debes adjuntar un voucher válido']);
            exit;
        }

        if (!in_array($tipo_tramite, $tiposPermitidos, true)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Tipo de trámite no válido']);
            exit;
        }

        try {
            $ext = strtolower(pathinfo((string) $archivoVoucher['name'], PATHINFO_EXTENSION));
            $maxBytes = 50 * 1024 * 1024;

            if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Formato de voucher no permitido']);
                exit;
            }

            if ((int) $archivoVoucher['size'] > $maxBytes) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'El voucher supera el límite de 50 MB']);
                exit;
            }

            // Buscar el ID del tipo de trámite por nombre
            $stmtTipo = $pdo->prepare("SELECT tit_id FROM tipo_tramite WHERE tit_nombre = ? LIMIT 1");
            $stmtTipo->execute([$tipo_tramite]);
            $tipoRow = $stmtTipo->fetch();

            if ($tipoRow) {
                $tipoId = $tipoRow['tit_id'];
            } else {
                // Si no existe, lo crea
                $pdo->prepare("INSERT INTO tipo_tramite (tit_nombre) VALUES (?)")->execute([$tipo_tramite]);
                $tipoId = $pdo->lastInsertId();
            }

            $directorioDestino = __DIR__ . '/../../uploads/tramites_colegiado/';
        
            if (!is_dir($directorioDestino)) {
                mkdir($directorioDestino, 0755, true);
            }
        
            $nombreBase = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo((string) $archivoVoucher['name'], PATHINFO_FILENAME));
            $nombreArchivo = date('Ymd_His') . '_' . $nombreBase . '.' . $ext;
            $rutaFisica = $directorioDestino . $nombreArchivo;
            $rutaBd = 'uploads/tramites_colegiado/' . $nombreArchivo;
        
            if (!move_uploaded_file((string) $archivoVoucher['tmp_name'], $rutaFisica)) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'No se pudo guardar el voucher en el servidor']);
                exit;
            }

            $stmtInsert = $pdo->prepare("
                INSERT INTO tramite (tra_usuario_id, tra_tipo_tramite_id, tra_titulo, tra_descripcion, tra_costo, tra_estado, tra_archivo_path)
                VALUES (?, ?, ?, ?, 0, 'Pendiente', ?)
            ");
            $stmtInsert->execute([$user['usu_id'], $tipoId, $tipo_tramite, $descripcion, $rutaBd]);
            $tramiteId = $pdo->lastInsertId();

            echo json_encode([
                'success' => true,
                'message' => 'Trámite registrado exitosamente',
                'tra_id'  => $tramiteId
            ]);
            exit;
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit;
        }
    }
    
    // GET TIPOS Y GRUPOS
    if ($action === 'getTipos' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        try {
            // Traer grupos
            if (isset($_GET['grupos'])) {
                $stmt = $pdo->prepare("
                    SELECT DISTINCT tit_grupo
                    FROM tipo_tramite
                    ORDER BY tit_grupo
                ");
                $stmt->execute();
                $rows = $stmt->fetchAll();
                
                $grupos = [];
                foreach ($rows as $row) {
                    $grupos[] = [
                        'value' => $row['tit_grupo'],
                        'label' => ucfirst(str_replace('_', ' ', $row['tit_grupo']))
                    ];
                }
                
                echo json_encode(['success' => true, 'data' => $grupos]);
                exit;
            }
            
            // Traer tipos por grupo
            if (isset($_GET['grupo'])) {
                $grupo = trim($_GET['grupo']);
                $stmt = $pdo->prepare("
                    SELECT tit_id, tit_nombre, tit_monto
                    FROM tipo_tramite
                    WHERE tit_grupo = ?
                    ORDER BY tit_nombre
                ");
                $stmt->execute([$grupo]);
                $rows = $stmt->fetchAll();
                
                $tipos = [];
                foreach ($rows as $row) {
                    $tipos[] = [
                        'id' => $row['tit_id'],
                        'nombre' => $row['tit_nombre'],
                        'monto' => (float)$row['tit_monto'],
                        'montoFormato' => 'S/ ' . number_format($row['tit_monto'], 2)
                    ];
                }
                
                echo json_encode(['success' => true, 'data' => $tipos]);
                exit;
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit;
        }
    }
    
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Acción no válida']);
    exit;
}
// ====== FIN API ENDPOINTS ======

// Traer trámites del usuario desde la BD
$tramites = [];
try {
    $stmt = $pdo->prepare("
        SELECT t.tra_id, t.tra_titulo, tt.tit_nombre, tt.tit_grupo, t.tra_estado, t.tra_costo, tt.tit_monto, t.tra_fecha_creacion
        FROM tramite t
        LEFT JOIN tipo_tramite tt ON t.tra_tipo_tramite_id = tt.tit_id
        WHERE t.tra_usuario_id = ?
        ORDER BY t.tra_fecha_creacion DESC
    ");

    $stmt->execute([$user['usu_id']]);
    $rows = $stmt->fetchAll();

    foreach ($rows as $row) {
        // Costo del trámite: usamos el costo del trámite y, si no tiene,
        // el monto del tipo de trámite. Si no hay ninguno, "Sin costo".
        $costoVal = (float) ($row['tra_costo'] ?? 0);
        if ($costoVal <= 0) {
            $costoVal = (float) ($row['tit_monto'] ?? 0);
        }

        $tramites[] = [
            'id' => str_pad($row['tra_id'], 3, '0', STR_PAD_LEFT),
            'titulo' => $row['tra_titulo'],
            'tipo' => ucfirst(str_replace('_', ' ', $row['tit_grupo'] ?? 'sin asignar')),
            'estado' => $row['tra_estado'],
            'fecha' => date('d/m/Y', strtotime($row['tra_fecha_creacion'])),
            'costo' => $costoVal > 0 ? 'S/ ' . number_format($costoVal, 2) : 'Sin costo',
            'anio' => date('Y', strtotime($row['tra_fecha_creacion']))
        ];
    }
} catch (Exception $e) {
    error_log('Error al traer trámites: ' . $e->getMessage());
    $tramites = [];
}

$totalPendiente  = count(array_filter($tramites, static fn($t) => strtolower($t['estado']) === 'pendiente'));
$totalEnRevision = count(array_filter($tramites, static fn($t) => strtolower($t['estado']) === 'en revisión'));
$totalObservados = count(array_filter($tramites, static fn($t) => strtolower($t['estado']) === 'observados'));
$totalAprobados  = count(array_filter($tramites, static fn($t) => strtolower($t['estado']) === 'aprobados'));

$metricCards = [
    [
        'label'     => 'Pendiente',
        'value'     => str_pad((string)$totalPendiente, 2, '0', STR_PAD_LEFT),
        'icon'      => 'fa-clock',
        'boxClass'  => 'bg-[#FFFBEB] border-[#F59E0B] text-[#B45309]',
        'iconClass' => 'text-[#F59E0B]',
    ],
    [
        'label'     => 'En revisión',
        'value'     => str_pad((string)$totalEnRevision, 2, '0', STR_PAD_LEFT),
        'icon'      => 'fa-magnifying-glass',
        'boxClass'  => 'bg-[#EFF6FF] border-[#3B82F6] text-[#1D4ED8]',
        'iconClass' => 'text-[#3B82F6]',
    ],
    [
        'label'     => 'Observados',
        'value'     => str_pad((string)$totalObservados, 2, '0', STR_PAD_LEFT),
        'icon'      => 'fa-circle-exclamation',
        'boxClass'  => 'bg-[#FEE2E2] border-[#EF4444] text-[#991B1B]',
        'iconClass' => 'text-[#EF4444]',
    ],
    [
        'label'     => 'Aprobados',
        'value'     => str_pad((string)$totalAprobados, 2, '0', STR_PAD_LEFT),
        'icon'      => 'fa-circle-check',
        'boxClass'  => 'bg-[#ECFDF5] border-[#22C55E] text-[#15803D]',
        'iconClass' => 'text-[#22C55E]',
    ],
];
?>
<!DOCTYPE html>
<html lang="es">
<?php include __DIR__ . '/../partials/colegiado_head.php'; ?>
<body class="flex">
    <?php include __DIR__ . '/../partials/colegiado_sidebar.php'; ?>
    
    <main class="flex-1 p-6 h-screen overflow-y-auto font-[400] text-[14px]">
        <div class="flex flex-col gap-3 w-full">

            <div class="bg-white rounded-[24px] p-5 shadow-react border border-slate-50">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <div>
                        <h1 class="m-0 text-[32px] font-[700] text-slate-900">Buzón de trámites</h1>
                        <p class="text-[14px] text-slate-500 mt-1 font-[400]">Gestione y haga seguimiento a sus solicitudes administrativas.</p>
                    </div>
                    <button onclick="toggleModal('modalNuevoTramite', true)" class="btn-primario flex items-center justify-center gap-2 text-center">
                        <i class="fa-solid fa-file-circle-plus"></i> Iniciar nuevo trámite
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <?php foreach ($metricCards as $card): ?>
                    <div class="rounded-[17px] border px-5 py-4 flex items-center gap-3.5 <?php echo $card['boxClass']; ?>">
                        <div class="w-11 h-11 rounded-[11px] border border-current/30 flex items-center justify-center text-[19px] shrink-0 <?php echo $card['iconClass']; ?>">
                            <i class="fa-solid <?php echo $card['icon']; ?>"></i>
                        </div>
                        <div class="leading-snug min-w-0">
                            <div class="text-[20px] font-[800] tracking-tight whitespace-nowrap"><?php echo $card['value']; ?></div>
                            <div class="text-[12.5px] font-[700] opacity-90 whitespace-nowrap"><?php echo $card['label']; ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="bg-white rounded-[24px] p-5 shadow-react border border-slate-50">
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-12 gap-3 items-end">
                    
                    <div class="sm:col-span-2 md:col-span-5">
                        <label class="block text-[14px] font-[700] text-slate-700 mb-1">Búsqueda rápida</label>
                        <div class="relative">
                            <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" id="inputSearch" placeholder="Buscar por título o ID..."
                                    class="w-full h-[40px] pl-11 pr-4 rounded-xl border border-slate-200 bg-slate-50 outline-none focus:border-[#ED1925] transition-all text-[14px] font-[400]">
                        </div>
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-[14px] font-[700] text-slate-700 mb-1">Filtrar por estado</label>
                        <select id="selectEstado" class="w-full h-[40px] px-4 rounded-xl border border-slate-200 bg-slate-50 outline-none focus:border-[#ED1925] cursor-pointer text-[14px]">
                            <option value="">Todos los estados</option>
                            <option value="Pendiente">Pendiente</option>
                            <option value="En revisión">En revisión</option>
                            <option value="Observados">Observados</option>
                            <option value="Aprobados">Aprobados</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-[14px] font-[700] text-slate-700 mb-1">Año</label>
                        <select id="selectAnio" class="w-full h-[40px] px-4 rounded-xl border border-slate-200 bg-slate-50 outline-none focus:border-[#ED1925] cursor-pointer text-[14px]">
                            <option value="">Todos</option>
                            <option value="2026">2026</option>
                            <option value="2025">2025</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <button onclick="resetFilters()" class="btn-secundario w-full h-[40px] flex items-center justify-center gap-2 text-[13px] font-[400] !px-2">
                            <i class="fa-solid fa-filter-circle-xmark"></i> Limpiar
                        </button>
                    </div>
                </div>

                <div class="mt-4 overflow-auto max-h-[350px] rounded-xl border border-slate-100 relative">
                    <table class="w-full border-collapse min-w-[820px]">
                        <thead class="sticky top-0 z-20 shadow-[0_1px_0_0_#e2e8f0]">
                            <tr class="text-left bg-slate-50">
                                <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest">ID</th>
                                <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest">Tipo de trámite</th>
                                <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest w-[140px]">Tipo</th>
                                <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest text-center w-[140px]">Estado</th>
                                <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest w-[140px]">Fecha</th>
                                <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest text-center w-[140px]">Costo</th>
                                <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                            <?php foreach ($tramites as $t): ?>
                                <tr class="row-tramite border-b border-slate-50 hover:bg-slate-50/50 transition-colors bg-white"
                                     data-estado="<?php echo $t['estado']; ?>"
                                     data-anio="<?php echo $t['anio']; ?>">
                                    <td class="py-3 px-4 text-[14px] text-slate-400 font-[400]">#<?php echo $t['id']; ?></td>
                                    <td class="py-3 px-4 text-[14px] text-slate-900 font-[400]"><?php echo $t['titulo']; ?></td>
                                    
                                    <td class="py-3 px-4 w-[140px]">
                                        <?php
                                            $tipoColor = 'bg-slate-100 text-slate-600';
                                            $tipoIcon = 'fa-file-lines';
                                            $tTipo = strtolower($t['tipo']);
                                            
                                            if($tTipo == 'noticia') {
                                                $tipoColor = 'bg-purple-100 text-purple-700';
                                                $tipoIcon = 'fa-bullhorn';
                                            }
                                            if($tTipo == 'evento') {
                                                $tipoColor = 'bg-pink-100 text-pink-600';
                                                $tipoIcon = 'fa-users';
                                            }
                                            if($tTipo == 'boletín' || $tTipo == 'boletin') {
                                                $tipoColor = 'bg-sky-100 text-sky-600';
                                                $tipoIcon = 'fa-newspaper';
                                            }
                                        ?>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-[11px] font-bold <?php echo $tipoColor; ?>">
                                            <i class="fa-solid <?php echo $tipoIcon; ?>"></i> <?php echo $t['tipo']; ?>
                                        </span>
                                    </td>
                                    
                                    <td class="py-3 px-4 text-center w-[140px]">
                                        <?php
                                            $eColor = 'bg-slate-100 text-slate-500';
                                            $eIcon = 'fa-circle-info';
                                            $tEst = strtolower($t['estado']);
                                            if ($tEst === 'pendiente') {
                                                $eColor = 'bg-amber-100 text-amber-700';
                                                $eIcon = 'fa-clock';
                                            } elseif ($tEst === 'en revisión') {
                                                $eColor = 'bg-blue-100 text-blue-700';
                                                $eIcon = 'fa-magnifying-glass';
                                            } elseif ($tEst === 'observados') {
                                                $eColor = 'bg-red-100 text-red-700';
                                                $eIcon = 'fa-circle-exclamation';
                                            } elseif ($tEst === 'aprobados') {
                                                $eColor = 'bg-green-100 text-green-700';
                                                $eIcon = 'fa-circle-check';
                                            }
                                        ?>
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-[800] uppercase tracking-wider <?php echo $eColor; ?>">
                                            <i class="fa-solid <?php echo $eIcon; ?>"></i> <?php echo $t['estado']; ?>
                                        </span>
                                    </td>
                                    
                                    <td class="py-3 px-4 text-[14px] text-slate-500 w-[140px]"><?php echo $t['fecha']; ?></td>
                                    <td class="py-3 px-4 text-[14px] text-center w-[140px] <?php echo $t['costo'] === 'Sin costo' ? 'text-slate-400 italic' : 'text-slate-700 font-[600]'; ?>"><?php echo $t['costo']; ?></td>
                                    <td class="py-3 px-4 text-center">
                                        <div class="relative inline-block">
                                            <button class="btn-acciones w-10 h-10 rounded-full bg-slate-200 hover:bg-slate-300 flex items-center justify-center text-slate-600 transition-colors" data-tramite-id="<?php echo $t['id']; ?>">
                                                <i class="fa-solid fa-ellipsis text-lg"></i>
                                            </button>
                                            <?php $esPendiente = strtolower($t['estado']) === 'pendiente'; ?>
                                            <div class="dropdown-acciones hidden fixed w-44 rounded-xl bg-white shadow-lg border border-slate-200 z-[9999]">
                                                <button class="btnVistaPreviaTrami w-full px-4 py-2.5 text-left text-[13px] text-slate-700 hover:bg-slate-50 flex items-center gap-2 rounded-t-xl<?php echo $esPendiente ? '' : ' rounded-b-xl'; ?>" data-tramite-id="<?php echo $t['id']; ?>">
                                                    <i class="fa-solid fa-eye text-slate-400"></i> Vista previa
                                                </button>
                                                <?php if ($esPendiente): ?>
                                                <button class="btnModificarTramite w-full px-4 py-2.5 text-left text-[13px] text-slate-700 hover:bg-slate-50 flex items-center gap-2 border-t border-slate-100" data-tramite-id="<?php echo $t['id']; ?>">
                                                    <i class="fa-solid fa-pencil-square text-slate-400"></i> Modificar
                                                </button>
                                                <button class="btnEliminarTramite w-full px-4 py-2.5 text-left text-[13px] text-red-600 hover:bg-red-50 flex items-center gap-2 border-t border-slate-100 rounded-b-xl" data-tramite-id="<?php echo $t['id']; ?>">
                                                    <i class="fa-solid fa-trash text-red-400"></i> Eliminar
                                                </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-4 flex justify-between items-center gap-3 px-2">
                    <span class="text-[12px] text-slate-400">Mostrando <strong><?php echo count($tramites); ?></strong> registros</span>
                    <div class="flex gap-2">
                        <button class="w-8 h-8 rounded-lg border border-slate-200 flex items-center justify-center text-slate-400 hover:bg-slate-50 transition-colors"><i class="fa-solid fa-chevron-left text-[12px]"></i></button>
                        <button class="w-8 h-8 rounded-lg bg-[#ED1925] flex items-center justify-center text-white font-bold text-[13px]">1</button>
                        <button class="w-8 h-8 rounded-lg border border-slate-200 flex items-center justify-center text-slate-400 hover:bg-slate-50 transition-colors"><i class="fa-solid fa-chevron-right text-[12px]"></i></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Iniciar Nuevo Trámite -->
        <div id="modalNuevoTramite" class="modal-overlay">
            <div class="modal-content !p-8 max-w-[760px] w-[min(100%,760px)]">
                <div class="flex justify-between items-start gap-4 mb-4 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-[24px] font-[700] text-slate-900 m-0">Iniciar nuevo trámite</h2>
                        <p class="text-[14px] text-slate-500 mt-1">Registra una solicitud con la misma estructura que usa el buzón de trámites.</p>
                    </div>
                    <button onclick="toggleModal('modalNuevoTramite', false)" class="text-slate-400 hover:text-red-500 text-2xl transition-colors leading-none shrink-0">&times;</button>
                </div>
                
                <form id="formNuevoTramite" class="space-y-3">
                    <div>
                        <label class="block text-[14px] font-[700] text-slate-700 mb-1.5">Tipo de trámite</label>
                        <select id="selectTramiteTipo" name="tipo_tramite" class="w-full h-[44px] px-4 rounded-xl border border-slate-200 bg-slate-50 outline-none focus:border-[#ED1925] transition-all cursor-pointer text-[14px]" required>
                            <option value="">-- Seleccione un tipo de trámite --</option>
                            <option value="Certificado de habilidad">Certificado de habilidad</option>
                            <option value="Constancia de adeudo">Constancia de adeudo</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[14px] font-[700] text-slate-700 mb-1.5">Asunto de trámite</label>
                        <textarea id="descripcionTramite" name="descripcion" rows="4" placeholder="Describe brevemente el asunto de tu trámite."
                                  class="w-full p-3 rounded-xl border border-slate-200 bg-slate-50 outline-none focus:border-[#ED1925] transition-all text-[14px] resize-y min-h-[104px]" required></textarea>
                    </div>

                    <div>
                        <label class="block text-[14px] font-[700] text-slate-700 mb-1.5">Voucher de pago</label>
                        <div id="uploadContainer" class="relative min-h-[120px] rounded-[24px] border-2 border-dashed border-sky-400 bg-white transition-all flex flex-col items-center justify-center p-4 cursor-pointer group overflow-hidden">
                            <input type="file" id="fileInput" accept=".pdf,.jpg,.jpeg,.png" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-20" required>
                            
                            <div id="stateDefault" class="flex flex-col items-center text-center">
                                <div class="w-10 h-10 mb-2 flex items-center justify-center text-sky-500 group-hover:scale-110 transition-transform">
                                    <i class="fa-solid fa-file-arrow-up text-3xl"></i>
                                </div>
                                <p class="text-[14px] font-bold text-sky-500 m-0">selecciona o arrastra tu archivo</p>
                                <p class="text-[12px] text-slate-400 mt-0.5 uppercase font-black">PDF, JPG o PNG max 50mb</p>
                            </div>

                            <div id="stateLoading" class="hidden w-full flex items-center justify-center gap-5 px-10">
                                <i class="fa-solid fa-spinner fa-spin text-sky-500 text-2xl"></i>
                                <div class="flex flex-col text-left">
                                    <p id="loadingFileName" class="text-[14px] font-bold text-slate-700 m-0 truncate max-w-[200px]"></p>
                                    <p class="text-[11px] text-sky-500 font-black uppercase tracking-widest">cargando...</p>
                                </div>
                            </div>

                            <div id="stateSuccess" class="hidden w-full flex items-center justify-center gap-4">
                                <div class="w-10 h-10 rounded-full bg-white flex items-center justify-center text-green-500 shadow-sm border border-green-100">
                                    <i class="fa-solid fa-check text-lg"></i>
                                </div>
                                <div class="flex flex-col text-left">
                                    <p id="successFileName" class="text-[14px] font-bold text-slate-800 m-0 truncate max-w-[250px]"></p>
                                    <p class="text-[11px] text-green-500 font-black uppercase tracking-widest">cargado correctamente</p>
                                </div>
                            </div>

                            <div id="stateError" class="hidden w-full flex items-center justify-center gap-4">
                                <i class="fa-solid fa-triangle-exclamation text-red-500 text-3xl"></i>
                                <div class="flex flex-col text-left">
                                    <p class="text-[14px] font-bold text-red-500 m-0">error al cargar el archivo</p>
                                    <p id="errorReason" class="text-[11px] text-red-400 font-black uppercase tracking-widest"></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-2 border-t border-slate-100 mt-4">
                        <button type="button" onclick="toggleModal('modalNuevoTramite', false)" class="btn-secundario px-8">Cancelar</button>
                        <button type="submit" class="btn-primario px-8 shadow-lg shadow-red-200">Guardar trámite</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Vista Previa -->
        <div id="modalVistaPreviaTrami" class="modal-overlay">
            <div class="modal-content !p-6 max-w-[600px] w-[min(100%,600px)]">
                <div class="flex justify-between items-start gap-4 mb-4 border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-[22px] font-[700] text-slate-900 m-0">Detalles del trámite</h2>
                        <p class="text-[13px] text-slate-500 mt-1">Información completa del trámite solicitado.</p>
                    </div>
                    <button onclick="toggleModal('modalVistaPreviaTrami', false)" class="text-slate-400 hover:text-red-500 text-2xl transition-colors leading-none shrink-0">&times;</button>
                </div>
                <div class="space-y-3">
                    <!-- Contenido dinamico -->
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100 mt-4">
                    <button type="button" onclick="toggleModal('modalVistaPreviaTrami', false)" class="btn-secundario px-8">Cerrar</button>
                </div>
            </div>
        </div>

        <!-- Modal Editar Trámite -->
        <div id="modalEditarTrami" class="modal-overlay">
            <div class="modal-content !p-8 max-w-[600px] w-[min(100%,600px)]">
                <div class="flex justify-between items-start gap-4 mb-6 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-[24px] font-[700] text-slate-900 m-0">Editar trámite</h2>
                        <p class="text-[14px] text-slate-500 mt-1">Modifica los detalles de tu solicitud.</p>
                    </div>
                    <button onclick="toggleModal('modalEditarTrami', false)" class="text-slate-400 hover:text-red-500 text-2xl transition-colors leading-none shrink-0">&times;</button>
                </div>
                <div class="space-y-4">
                    <!-- Contenido dinamico -->
                </div>
            </div>
        </div>

    </main>

    <script>
        const inputSearch = document.getElementById('inputSearch');
        const selectEstado = document.getElementById('selectEstado');
        const selectAnio = document.getElementById('selectAnio');
        const rows = document.querySelectorAll('.row-tramite');
        

        function applyFilters() {
            const search = inputSearch.value.toLowerCase();
            const estado = selectEstado.value;
            const anio = selectAnio.value;

            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                const rowEstado = row.getAttribute('data-estado');
                const rowAnio = row.getAttribute('data-anio');

                const matchesSearch = text.includes(search);
                const matchesEstado = estado === "" || rowEstado === estado;
                const matchesAnio = anio === "" || rowAnio === anio;

                if (matchesSearch && matchesEstado && matchesAnio) {
                    row.style.display = 'table-row';
                } else {
                    row.style.display = 'none';
                }
            });
        }

        function resetFilters() {
            inputSearch.value = "";
            selectEstado.value = "";
            selectAnio.value = "";
            applyFilters();
        }

        inputSearch.addEventListener('input', applyFilters);
        selectEstado.addEventListener('change', applyFilters);
        selectAnio.addEventListener('change', applyFilters);

        function toggleModal(id, show) {
            const modal = document.getElementById(id);
            modal.style.display = show ? 'grid' : 'none';
        }

        // Funcionalidad de carga de archivo
        const fileInput = document.getElementById('fileInput');
        const uploadContainer = document.getElementById('uploadContainer');
        
        const states = {
            default: document.getElementById('stateDefault'),
            loading: document.getElementById('stateLoading'),
            success: document.getElementById('stateSuccess'),
            error: document.getElementById('stateError')
        };

        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;

            Object.values(states).forEach(s => s.classList.add('hidden'));

            const isValidType = ['application/pdf', 'image/png', 'image/jpeg', 'image/jpg'].includes(file.type);
            const isValidSize = file.size <= 50 * 1024 * 1024;

            if (!isValidType || !isValidSize) {
                showError(!isValidType ? "Formato no permitido" : "Excede los 50MB");
                return;
            }

            uploadContainer.className = "relative min-h-[120px] rounded-[24px] border-2 border-dashed border-sky-500 bg-sky-50 flex flex-col items-center justify-center p-4";
            states.loading.classList.remove('hidden');
            document.getElementById('loadingFileName').textContent = file.name;

            setTimeout(() => {
                states.loading.classList.add('hidden');
                uploadContainer.className = "relative min-h-[120px] rounded-[24px] border-2 border-dashed border-green-500 bg-green-50 flex flex-col items-center justify-center p-4";
                states.success.classList.remove('hidden');
                document.getElementById('successFileName').textContent = file.name;
            }, 1000);
        });

        function showError(reason) {
            uploadContainer.className = "relative min-h-[120px] rounded-[24px] border-2 border-dashed border-red-500 bg-red-50 flex flex-col items-center justify-center p-4";
            states.default.classList.add('hidden');
            states.error.classList.remove('hidden');
            document.getElementById('errorReason').textContent = reason;

            setTimeout(() => {
                states.error.classList.add('hidden');
                states.default.classList.remove('hidden');
                uploadContainer.className = "relative min-h-[120px] rounded-[24px] border-2 border-dashed border-sky-400 bg-white transition-all flex flex-col items-center justify-center p-4 cursor-pointer group";
                fileInput.value = ""; 
            }, 3000);
        }

        // Guardar trámite
        const formNuevoTramite = document.getElementById('formNuevoTramite');
        if (formNuevoTramite) {
            formNuevoTramite.addEventListener('submit', async function(e) {
                e.preventDefault();

                const tipo_tramite = document.getElementById('selectTramiteTipo').value;
                const descripcion  = document.getElementById('descripcionTramite').value;

                if (!tipo_tramite || !descripcion) {
                    await cplAlert('Por favor completa todos los campos', { tipo: 'warning' });
                    return;
                }

                try {
                    const formData = new FormData();
                    formData.append('action', 'guardar');
                    formData.append('tipo_tramite', tipo_tramite);
                    formData.append('descripcion', descripcion);

                    const voucherFile = fileInput.files[0];
                    if (!voucherFile) {
                        await cplAlert('Por favor adjunta un voucher antes de guardar', { tipo: 'warning' });
                        return;
                    }

                    formData.append('archivo', voucherFile);

                    const response = await fetch('./?action=guardar', {
                        method: 'POST',
                        body: formData
                    });

                    const result = await response.json();

                    if (result.success) {
                        await cplAlert('Trámite registrado exitosamente', { tipo: 'success' });
                        toggleModal('modalNuevoTramite', false);
                        setTimeout(() => location.reload(), 500);
                    } else {
                        await cplAlert('Error: ' + result.error, { tipo: 'error' });
                    }
                } catch (error) {
                    console.error('Error:', error);
                    await cplAlert('Error al guardar trámite: ' + error.message, { tipo: 'error' });
                }
            });
        }

        // Dropdown de acciones posicionado con fixed para escapar del overflow
        document.querySelectorAll('.btn-acciones').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.stopPropagation();
                const dropdown = this.nextElementSibling;
                const allDropdowns = document.querySelectorAll('.dropdown-acciones');

                allDropdowns.forEach(d => { if (d !== dropdown) d.classList.add('hidden'); });

                if (dropdown.classList.contains('hidden')) {
                    const rect = this.getBoundingClientRect();
                    const anchoMenu = 176; // w-44
                    // dropdown.offsetHeight da 0 mientras tiene la clase "hidden" (display:none);
                    // se calcula por cantidad de botones reales en vez de un alto fijo pensado para 3.
                    const altoMenu  = dropdown.children.length * 42;

                    // Lo mantenemos siempre dentro de la pantalla (clave en móvil):
                    // si no hay espacio abajo, se abre hacia arriba.
                    const hayEspacioAbajo = (rect.bottom + altoMenu + 8) < window.innerHeight;
                    const top  = hayEspacioAbajo ? (rect.bottom + 4) : Math.max(8, rect.top - altoMenu - 4);
                    const left = Math.min(
                        Math.max(8, rect.right - anchoMenu),
                        window.innerWidth - anchoMenu - 8
                    );

                    dropdown.style.top  = top + 'px';
                    dropdown.style.left = left + 'px';
                    dropdown.classList.remove('hidden');
                } else {
                    dropdown.classList.add('hidden');
                }
            });
        });

        document.addEventListener('click', function() {
            document.querySelectorAll('.dropdown-acciones').forEach(d => d.classList.add('hidden'));
        });

        // Vista previa de trámite
        document.querySelectorAll('.btnVistaPreviaTrami').forEach(btn => {
            btn.addEventListener('click', async function(e) {
                e.preventDefault();
                const tramiteId = this.dataset.tramiteId;
                
                try {
                    const response = await fetch(`?action=detallar&id=${tramiteId}`);
                    const result = await response.json();
                    
                    if (result.success) {
                        const data = result.data;
                        
                        // Determinar color del estado
                        let estadoBox = 'bg-slate-50 border-slate-300 text-slate-700';
                        let estadoIconTxt = 'text-slate-500';
                        let estadoIcon = 'fa-circle-info';
                        const est = data.estado.toLowerCase();
                        if (est === 'pendiente') {
                            estadoBox = 'bg-amber-50 border-amber-400 text-amber-700';
                            estadoIconTxt = 'text-amber-600';
                            estadoIcon = 'fa-clock';
                        } else if (est === 'en revisión') {
                            estadoBox = 'bg-blue-50 border-blue-400 text-blue-700';
                            estadoIconTxt = 'text-blue-600';
                            estadoIcon = 'fa-magnifying-glass';
                        } else if (est === 'observados') {
                            estadoBox = 'bg-red-50 border-red-400 text-red-700';
                            estadoIconTxt = 'text-red-600';
                            estadoIcon = 'fa-circle-exclamation';
                        } else if (est === 'aprobados') {
                            estadoBox = 'bg-green-50 border-green-400 text-green-700';
                            estadoIconTxt = 'text-green-600';
                            estadoIcon = 'fa-circle-check';
                        }

                        const tarjeta = (icono, iconoClase, cajaClase, valor, etiqueta) => `
                            <div class="rounded-[15px] border px-4 py-3 flex items-center gap-3 ${cajaClase}">
                                <div class="w-10 h-10 rounded-[10px] border border-current/30 flex items-center justify-center text-[17px] shrink-0 ${iconoClase}">
                                    <i class="fa-solid ${icono}"></i>
                                </div>
                                <div class="leading-snug min-w-0">
                                    <div class="text-[15px] font-[800] tracking-tight truncate">${valor}</div>
                                    <div class="text-[12px] font-[700] opacity-90 whitespace-nowrap">${etiqueta}</div>
                                </div>
                            </div>
                        `;

                        let html = `
                            <div class="space-y-3">
                                <!-- Header con ID y Estado -->
                                <div class="grid grid-cols-2 gap-3">
                                    ${tarjeta('fa-hashtag', 'text-slate-500', 'bg-slate-50 border-slate-300 text-slate-700', 'Tram-' + String(data.id).padStart(3, '0'), 'ID del trámite')}
                                    ${tarjeta(estadoIcon, estadoIconTxt, estadoBox, data.estado, 'Estado')}
                                </div>

                                <!-- Tipo y Fecha -->
                                <div class="grid grid-cols-2 gap-3">
                                    ${tarjeta('fa-file-invoice', 'text-blue-600', 'bg-blue-50 border-blue-400 text-blue-700', data.titulo, 'Tipo de trámite')}
                                    ${tarjeta('fa-calendar-days', 'text-teal-600', 'bg-teal-50 border-teal-400 text-teal-700', data.fecha, 'Fecha de solicitud')}
                                </div>

                                <!-- Asunto -->
                                <div class="bg-slate-50 rounded-xl p-3 border border-slate-200">
                                    <p class="text-[11px] font-[700] text-slate-600 uppercase tracking-wide mb-2">Asunto del Trámite</p>
                                    <p class="text-[13px] text-slate-700 leading-relaxed whitespace-pre-wrap">${data.descripcion}</p>
                                </div>

                                <!-- Comprobante -->
                                <div class="bg-slate-50 rounded-xl p-3 border border-slate-200">
                                    <p class="text-[11px] font-[700] text-slate-600 uppercase tracking-wide mb-2">Comprobante adjunto</p>
                                    ${data.archivo
                                        ? `<a href="${data.archivo}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 text-[13px] font-[700] text-[#ED1925] hover:underline">
                                               <i class="fa-solid fa-file-arrow-down"></i> Ver / descargar voucher
                                           </a>`
                                        : `<p class="text-[12px] text-slate-400 italic">No se adjuntó ningún comprobante.</p>`
                                    }
                                </div>
                            </div>
                        `;
                        
                        const modalContent = document.querySelector('#modalVistaPreviaTrami .space-y-3');
                        if (modalContent) {
                            modalContent.innerHTML = html;
                            toggleModal('modalVistaPreviaTrami', true);
                        } else {
                            await cplAlert('Error: No se encontró el modal', { tipo: 'error' });
                        }
                    } else {
                        await cplAlert('Error: ' + result.error, { tipo: 'error' });
                    }
                } catch (error) {
                    console.error('Error:', error);
                    await cplAlert('Error al cargar detalles: ' + error.message, { tipo: 'error' });
                }
            });
        });

        // Modificar trámite
        document.querySelectorAll('.btnModificarTramite').forEach(btn => {
            btn.addEventListener('click', async function(e) {
                e.preventDefault();
                const tramiteId = this.dataset.tramiteId;
                
                try {
                    const response = await fetch(`?action=detallar&id=${tramiteId}`);
                    const result = await response.json();
                    
                    if (result.success) {
                        const data = result.data;

                        let html = `
                            <form id="formEditarTramite" class="space-y-4">
                                <div class="grid grid-cols-[96px_1fr] gap-3">
                                    <div>
                                        <label class="block text-[14px] font-[700] text-slate-700 mb-1.5">ID</label>
                                        <input type="text" disabled value="${data.id}" class="w-full h-[44px] px-3 rounded-xl border border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed text-center text-[14px]">
                                        <input type="hidden" name="id" value="${data.id}">
                                    </div>
                                    <div>
                                        <label class="block text-[14px] font-[700] text-slate-700 mb-1.5">Tipo</label>
                                        <input type="text" disabled value="${data.tipo_nombre}" class="w-full h-[44px] px-4 rounded-xl border border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed text-[14px]">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[14px] font-[700] text-slate-700 mb-1.5">Descripción</label>
                                    <textarea name="descripcion" rows="4" class="w-full p-3 rounded-xl border border-slate-200 bg-slate-50 outline-none focus:border-[#ED1925] transition-all text-[14px] resize-y min-h-[104px]" required>${data.descripcion}</textarea>
                                </div>
                                <div>
                                    <label class="block text-[14px] font-[700] text-slate-700 mb-1.5">Voucher de pago</label>
                                    ${data.archivo ? `<a href="${data.archivo}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 text-[13px] font-[600] text-[#ED1925] hover:underline mb-2"><i class="fa-solid fa-file-arrow-down"></i> Ver voucher actual</a>` : ''}
                                    <div id="uploadContainerEditar" class="relative min-h-[100px] rounded-xl border-2 border-dashed border-sky-400 bg-white transition-all flex flex-col items-center justify-center p-3 cursor-pointer group overflow-hidden">
                                        <input type="file" id="fileInputEditar" name="archivo" accept=".pdf,.jpg,.jpeg,.png" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-20">
                                        <div id="stateDefaultEditar" class="flex flex-col items-center text-center">
                                            <i class="fa-solid fa-file-arrow-up text-sky-500 text-2xl mb-1"></i>
                                            <p class="text-[13px] font-bold text-sky-500 m-0">${data.archivo ? 'reemplazar voucher (opcional)' : 'selecciona o arrastra tu voucher'}</p>
                                            <p class="text-[11px] text-slate-400 mt-0.5 uppercase font-black">PDF, JPG o PNG max 50mb</p>
                                        </div>
                                        <div id="stateSuccessEditar" class="hidden w-full flex items-center justify-center gap-3">
                                            <i class="fa-solid fa-check text-green-500"></i>
                                            <p id="successFileNameEditar" class="text-[13px] font-bold text-slate-800 m-0 truncate max-w-[240px]"></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex gap-2 pt-1">
                                    <button type="button" onclick="toggleModal('modalEditarTrami', false)" class="flex-1 h-[44px] rounded-xl border border-slate-200 text-slate-700 font-[600] text-[14px] hover:bg-slate-50 transition-colors">Cancelar</button>
                                    <button type="submit" class="flex-1 h-[44px] rounded-xl bg-[#ED1925] text-white font-[600] text-[14px] hover:bg-red-600 transition-colors">Guardar cambios</button>
                                </div>
                            </form>
                        `;
                        
                        const modalContent = document.querySelector('#modalEditarTrami .space-y-4');
                        if (modalContent) {
                            modalContent.innerHTML = html;

                            // Feedback visual del voucher seleccionado (opcional)
                            const fileInputEditar = document.getElementById('fileInputEditar');
                            if (fileInputEditar) {
                                fileInputEditar.addEventListener('change', function (e) {
                                    const file = e.target.files[0];
                                    if (!file) return;
                                    document.getElementById('stateDefaultEditar').classList.add('hidden');
                                    document.getElementById('uploadContainerEditar').className = 'relative min-h-[100px] rounded-2xl border-2 border-dashed border-green-500 bg-green-50 flex flex-col items-center justify-center p-3';
                                    document.getElementById('stateSuccessEditar').classList.remove('hidden');
                                    document.getElementById('successFileNameEditar').textContent = file.name;
                                });
                            }

                            // Event listener para el formulario
                            const formEditar = document.getElementById('formEditarTramite');
                            if (formEditar) {
                                formEditar.addEventListener('submit', async function(e) {
                                    e.preventDefault();
                                    
                                    const formData = new FormData(this);
                                    formData.append('action', 'editar');
                                    
                                    const responseEdit = await fetch('./?action=editar', {
                                        method: 'POST',
                                        body: formData
                                    });
                                    
                                    const resultEdit = await responseEdit.json();
                                    
                                    if (resultEdit.success) {
                                        await cplAlert('Trámite actualizado exitosamente', { tipo: 'success' });
                                        toggleModal('modalEditarTrami', false);
                                        setTimeout(() => location.reload(), 500);
                                    } else {
                                        await cplAlert('Error: ' + resultEdit.error, { tipo: 'error' });
                                    }
                                });
                            }

                            toggleModal('modalEditarTrami', true);
                        } else {
                            await cplAlert('Error: No se encontró el modal', { tipo: 'error' });
                        }
                    } else {
                        await cplAlert('Error: ' + result.error, { tipo: 'error' });
                    }
                } catch (error) {
                    console.error('Error:', error);
                    await cplAlert('Error al cargar trámite: ' + error.message, { tipo: 'error' });
                }
            });
        });

        // Eliminar trámite
        document.querySelectorAll('.btnEliminarTramite').forEach(btn => {
            btn.addEventListener('click', async function(e) {
                e.preventDefault();
                const tramiteId = this.dataset.tramiteId;

                const confirmado = await cplConfirm('¿Estás seguro de que deseas eliminar este trámite? Esta acción no se puede deshacer.', { titulo: 'Eliminar trámite', tipo: 'error', textoAceptar: 'Eliminar' });
                if (!confirmado) {
                    return;
                }

                try {
                    const formData = new FormData();
                    formData.append('action', 'eliminar');
                    formData.append('id', tramiteId);

                    const response = await fetch('./?action=eliminar', {
                        method: 'POST',
                        body: formData
                    });

                    const result = await response.json();

                    if (result.success) {
                        await cplAlert('Trámite eliminado exitosamente', { tipo: 'success' });
                        setTimeout(() => location.reload(), 500);
                    } else {
                        await cplAlert('Error: ' + result.error, { tipo: 'error' });
                    }
                } catch (error) {
                    console.error('Error:', error);
                    await cplAlert('Error al eliminar trámite: ' + error.message, { tipo: 'error' });
                }
            });
        });
    </script>
    <?php include __DIR__ . '/../partials/cpl_dialog.php'; ?>
</body>
</html>