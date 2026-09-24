<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../core/funciones.php';
require_once __DIR__ . '/../../core/db.php';

$user = portal_require_auth();
$pageTitle = 'Soporte y Ayuda';
$currentSection = 'soporte';

$displayName = trim(($user['per_nombres'] ?? '') . ' ' . ($user['per_ape_paterno'] ?? ''));
$displayName = $displayName !== '' ? $displayName : 'colegiado';

$pdo = get_db_connection();
$usuId = (int)($user['usu_id'] ?? 0);

// ====== API ENDPOINTS ======
$action = isset($_GET['action']) ? trim($_GET['action']) : (isset($_POST['action']) ? trim($_POST['action']) : null);

// OBTENER DATOS DE CONTACTO INSTITUCIONAL
$datosContacto = null;
try {
    $stmtContacto = $pdo->query("SELECT cdl_email, cdl_telefono, cdl_celular, cdl_horario_atencion FROM CDL_DATOS_GENERALES WHERE cdl_estado = 1 LIMIT 1");
    $datosContacto = $stmtContacto->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $datosContacto = null;
}

// OBTENER PREGUNTAS FRECUENTES
$preguntasFrecuentes = [];
try {
    $stmtFaqs = $pdo->query("SELECT pf_nombre_pregunta, pf_nombre_respuesta FROM PREGUNTAS_FRECUENTES WHERE pf_estado = 1 ORDER BY pf_id ASC");
    $preguntasFrecuentes = $stmtFaqs->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $preguntasFrecuentes = [];
}

// OBTENER CATEGORÍAS DE TICKET DESDE BD
$categoriasTicket = [];
try {
    $stmtCats = $pdo->query("SELECT cat_tic_id, cat_tic_nombre FROM categoria_ticket WHERE cat_tic_estado = 1 ORDER BY cat_tic_id ASC");
    $categoriasTicket = $stmtCats->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $categoriasTicket = [];
}

if ($action) {
    header('Content-Type: application/json');
    
    // CREAR TICKET
    if ($action === 'crear_ticket' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $categoria = trim($_POST['categoria'] ?? '');
        $asunto = trim($_POST['asunto'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        
        if (!$categoria || !$asunto || !$descripcion) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Por favor completa todos los campos obligatorios.']);
            exit;
        }
        
        try {
            // Generar un código único simple para el ticket (Ej: TCK-A1B2C)
            $codigo = 'TCK-' . strtoupper(substr(md5(uniqid()), 0, 5));
            
            $stmt = $pdo->prepare("
                INSERT INTO ticket_soporte (usu_id, tic_codigo, tic_categoria, tic_asunto, tic_descripcion, tic_estado, tic_fecha)
                VALUES (?, ?, ?, ?, ?, 'Pendiente', NOW())
            ");
            
            $stmt->execute([
                $usuId,
                $codigo,
                $categoria,
                $asunto,
                $descripcion
            ]);
            
            echo json_encode(['success' => true, 'message' => 'Ticket enviado exitosamente']);
            exit;
        } catch (Exception $e) {
            http_response_code(500);
            $errorMsg = strpos($e->getMessage(), 'Table') !== false 
                ? 'Error: Asegúrate de crear la tabla ticket_soporte en tu base de datos.' 
                : $e->getMessage();
            echo json_encode(['success' => false, 'error' => $errorMsg]);
            exit;
        }
    }
    
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Acción no válida']);
    exit;
}
// ====== FIN API ENDPOINTS ======

// OBTENER TICKETS DESDE LA BASE DE DATOS
$historialTickets = [];
$ticketsPendientes = [];

try {
    $stmtTickets = $pdo->prepare("
        SELECT tic_codigo as id, tic_asunto as asunto, tic_estado as estado, tic_fecha as fecha 
        FROM ticket_soporte 
        WHERE usu_id = ? 
        ORDER BY tic_fecha DESC
    ");
    $stmtTickets->execute([$usuId]);
    $rawTickets = $stmtTickets->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($rawTickets as $rt) {
        $ticket = [
            'id' => $rt['id'],
            'asunto' => $rt['asunto'],
            'estado' => $rt['estado'],
            'fecha' => date('d/m/Y', strtotime($rt['fecha']))
        ];
        
        $historialTickets[] = $ticket; // Guardamos todos aquí
        
        // Separamos solo los pendientes
        if (strtolower($rt['estado']) === 'pendiente') {
            $ticketsPendientes[] = $ticket;
        }
    }
} catch (Exception $e) {
    // Si la tabla no existe aún, se quedan vacíos
    $historialTickets = [];
    $ticketsPendientes = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<?php include __DIR__ . '/../partials/colegiado_head.php'; ?>
<body class="flex">
    <?php include __DIR__ . '/../partials/colegiado_sidebar.php'; ?>

    <main class="flex-1 p-8 h-screen overflow-y-auto relative">
        <div class="flex flex-col gap-6 w-full">
            
            <div class="bg-white rounded-3xl p-6 shadow-react flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                <div class="md:w-[70%]">
                    <div class="uppercase tracking-widest text-[#ED1925] font-bold text-[12px]">Soporte y Ayuda</div>
                    <h1 class="my-1 text-[30px] font-[800] text-slate-900 leading-tight">Tenemos todo listo para ayudarte</h1>
                    <p class="text-[14px] text-slate-600 leading-relaxed max-w-[570px] m-0">
                        Hola, <?php echo htmlspecialchars($displayName); ?>. Resuelve tus dudas, revisa preguntas frecuentes y contacta al equipo de soporte del Colegio de Periodistas.
                    </p>
                </div>
                <div class="cpl-acciones">
                    <button onclick="toggleModal('modalTicket', true)" class="bg-[#ED1925] text-white px-4 py-2 rounded-xl font-semibold text-[14px] border-none hover:bg-red-700 transition-colors cursor-pointer">Enviar ticket</button>
                    <button onclick = "window.open('<?php echo BASE_PATH; ?>/assets/videos/manual-usuario-portal-colegiado.mp4')" class="bg-white text-slate-700 px-4 py-2 rounded-xl font-semibold text-[14px] border border-slate-300 hover:bg-slate-50 transition-colors cursor-pointer">Ver guía rápida</button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-[2fr_1fr] gap-4">
                
                <div class="flex flex-col gap-4">
                    <div class="bg-white rounded-3xl p-6 shadow-react">
                        <h2 class="text-[20px] font-bold text-slate-900 m-0">Canales de atención</h2>
                        <p class="text-[14px] text-slate-500 mt-1 mb-3">Elige cómo prefieres contactarnos según la urgencia de tu consulta.</p>
                        
                        <div class="grid grid-cols-1 gap-3">
                            <div class="rounded-2xl border border-rose-100 bg-rose-50/60 px-4 py-3 flex items-center gap-3">
                                <span class="w-10 h-10 rounded-xl bg-white border border-rose-200 flex items-center justify-center text-rose-600 shrink-0">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M4 4h16v16H4z"></path>
                                        <path d="m22 6-10 7L2 6"></path>
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="m-0 text-[11px] font-bold uppercase tracking-[0.08em] text-rose-500">Correo institucional</p>
                                    <p class="m-0 text-[14px] font-semibold text-rose-700 break-all">
                                        <?php echo htmlspecialchars($datosContacto['cdl_email'] ?? '—'); ?>
                                    </p>
                                </div>
                            </div>

                            <div class="rounded-2xl border border-emerald-100 bg-emerald-50/60 px-4 py-3 flex items-center gap-3">
                                <span class="w-10 h-10 rounded-xl bg-white border border-emerald-200 flex items-center justify-center text-emerald-600 shrink-0">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.86 19.86 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.86 19.86 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="m-0 text-[11px] font-bold uppercase tracking-[0.08em] text-emerald-500">Atención telefónica</p>
                                    <p class="m-0 text-[14px] font-semibold text-emerald-700">
                                        <?php
                                            $tel = trim($datosContacto['cdl_telefono'] ?? '');
                                            $cel = trim($datosContacto['cdl_celular'] ?? '');
                                            $partes = array_filter([$tel, $cel]);
                                            echo htmlspecialchars($partes ? implode(' / ', $partes) : '—');
                                        ?>
                                    </p>
                                </div>
                            </div>

                            <div class="rounded-2xl border border-amber-100 bg-amber-50/60 px-4 py-3 flex items-center gap-3">
                                <span class="w-10 h-10 rounded-xl bg-white border border-amber-200 flex items-center justify-center text-amber-600 shrink-0">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="12" cy="12" r="10"></circle>
                                        <polyline points="12 6 12 12 16 14"></polyline>
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <p class="m-0 text-[11px] font-bold uppercase tracking-[0.08em] text-amber-500">Horas de atención</p>
                                    <p class="m-0 text-[14px] font-semibold text-amber-700">
                                        <?php echo htmlspecialchars($datosContacto['cdl_horario_atencion'] ?? '—'); ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-3xl p-6 shadow-react">
                        <h2 class="text-[20px] font-bold text-slate-900 mb-4">Preguntas frecuentes</h2>
                        <div class="flex flex-col gap-2">
                            <?php if (!empty($preguntasFrecuentes)): ?>
                                <?php foreach ($preguntasFrecuentes as $faq): ?>
                                    <div class="faq-item border border-slate-200 rounded-xl overflow-hidden">
                                        <button
                                            type="button"
                                            class="faq-btn w-full flex items-center justify-between gap-3 bg-slate-50 hover:bg-slate-100 px-4 py-3 text-left transition-colors cursor-pointer"
                                            onclick="toggleFaq(this)"
                                        >
                                            <span class="font-semibold text-slate-900 text-[14px]">
                                                <?php echo htmlspecialchars($faq['pf_nombre_pregunta']); ?>
                                            </span>
                                            <svg class="faq-chevron w-4 h-4 text-slate-400 shrink-0 transition-transform duration-200" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                            </svg>
                                        </button>
                                        <div class="faq-answer hidden px-4 py-3 text-slate-600 text-[13px] leading-relaxed border-t border-slate-200 bg-white">
                                            <?php echo nl2br(htmlspecialchars($faq['pf_nombre_respuesta'])); ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-slate-500 text-[13px] text-center italic py-2">No hay preguntas frecuentes registradas aún.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col gap-4">
                    <div class="bg-white rounded-3xl p-6 shadow-react">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="text-[18px] font-bold text-slate-900 m-0">Tickets Solicitados</h2>
                            <!-- Mostrar solo cantidad de pendientes -->
                            <span class="w-6 h-6 bg-red-100 text-[#ED1925] rounded-full flex items-center justify-center text-[12px] font-bold"><?php echo count($ticketsPendientes); ?></span>
                        </div>
                        
                        <div class="flex flex-col gap-3">
                            <?php if (empty($ticketsPendientes)): ?>
                                <div class="text-center py-6 text-slate-400 text-[13px] bg-slate-50 rounded-xl border border-slate-200">
                                    No tienes tickets pendientes.
                                </div>
                            <?php else: ?>
                                <!-- Solo mostramos un máximo de 3 pendientes en esta vista rápida -->
                                <?php foreach (array_slice($ticketsPendientes, 0, 3) as $ticket): ?>
                                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200 flex flex-col gap-1.5 transition-colors hover:bg-slate-100">
                                        <div class="flex justify-between items-start gap-2">
                                            <div class="font-bold text-slate-900 text-[13px] leading-tight truncate"><?php echo htmlspecialchars($ticket['asunto']); ?></div>
                                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap bg-amber-100 text-amber-700">
                                                <?php echo htmlspecialchars($ticket['estado']); ?>
                                            </span>
                                        </div>
                                        <div class="flex items-center justify-between mt-1">
                                            <span class="text-[11px] font-mono text-slate-400"><?php echo htmlspecialchars($ticket['id']); ?></span>
                                            <span class="text-[11px] text-slate-500"><i class="fa-regular fa-calendar mr-1"></i><?php echo htmlspecialchars($ticket['fecha']); ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <!-- Botón modificado para ver el historial completo de tickets -->
                        <button onclick="toggleModal('modalHistorialTickets', true)" class="bg-[#ED1925] text-white w-full p-2.5 rounded-xl font-semibold text-[13px] mt-4 border-none hover:bg-red-700 transition-colors cursor-pointer flex items-center justify-center gap-2">
                            <i class="fa-solid fa-clock-rotate-left"></i> Historial de tickets
                        </button>
                    </div>

                    <div class="bg-rose-50 text-rose-700 p-5 rounded-3xl border border-rose-100">
                        <div class="uppercase text-rose-700 font-bold text-[10px] mb-2">Consejo útil</div>
                        <p class="text-[13px] leading-relaxed m-0">
                            Describe tu problema con detalle y adjunta capturas cuando sea posible. Esto acelera la atención y reduce la necesidad de aclaraciones.
                        </p>
                    </div>
                </div>
            </div>

        </div>

        <!-- MODAL FORMULARIO NUEVO TICKET -->
        <div id="modalTicket" class="modal-overlay" style="display: none;">
            <div class="modal-content !p-6 max-w-[600px] w-[min(100%,600px)]">
                <div class="flex justify-between items-start gap-3 mb-3 border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-[22px] font-[700] text-slate-900 m-0">Nuevo ticket de soporte</h2>
                        <p class="text-[13px] text-slate-500 mt-1">Describe tu problema o consulta para que podamos ayudarte.</p>
                    </div>
                    <button onclick="toggleModal('modalTicket', false)" class="text-slate-400 hover:text-red-500 text-2xl transition-colors leading-none cursor-pointer shrink-0">&times;</button>
                </div>
                
                <form id="formTicket" class="space-y-3">
                    <div>
                        <label class="block text-[13px] font-[700] text-slate-700 mb-1">Categoría de la consulta</label>
                        <select name="categoria" required class="w-full h-[38px] px-3 rounded-lg border border-slate-200 bg-slate-50 outline-none focus:border-[#ED1925] transition-all cursor-pointer text-[13px]">
                            <option value="">-- Selecciona el tipo de problema --</option>
                            <?php foreach ($categoriasTicket as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat['cat_tic_nombre']); ?>">
                                    <?php echo htmlspecialchars($cat['cat_tic_nombre']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[13px] font-[700] text-slate-700 mb-1">Asunto</label>
                        <input name="asunto" type="text" required placeholder="Ej. No puedo descargar mi certificado" class="w-full h-[38px] px-3 rounded-lg border border-slate-200 bg-slate-50 outline-none focus:border-[#ED1925] transition-all text-[13px]">
                    </div>

                    <div>
                        <label class="block text-[13px] font-[700] text-slate-700 mb-1">Descripción detallada</label>
                        <textarea name="descripcion" required rows="3" placeholder="Explica tu problema con el mayor detalle posible..." class="w-full p-3 rounded-lg border border-slate-200 bg-slate-50 outline-none focus:border-[#ED1925] transition-all text-[13px] resize-none"></textarea>
                    </div>

                    <div>
                        <label class="block text-[13px] font-[700] text-slate-700 mb-1">Archivo adjunto o captura (Opcional)</label>
                        <div id="uploadContainer" class="relative min-h-[80px] rounded-[16px] border-2 border-dashed border-sky-400 bg-white transition-all flex flex-col items-center justify-center p-3 cursor-pointer group overflow-hidden">
                            <input type="file" id="fileInput" name="archivo" accept=".pdf,.jpg,.jpeg,.png" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-20">
                            
                            <div id="stateDefault" class="flex flex-col items-center text-center">
                                <div class="w-8 h-8 mb-1 flex items-center justify-center text-sky-500 group-hover:scale-110 transition-transform">
                                    <i class="fa-solid fa-file-arrow-up text-2xl"></i>
                                </div>
                                <p class="text-[13px] font-bold text-sky-500 m-0">selecciona o arrastra tu archivo</p>
                                <p class="text-[11px] text-slate-400 uppercase font-black mt-0.5">PDF, JPG o PNG max 50mb</p>
                            </div>

                            <div id="stateLoading" class="hidden w-full flex items-center justify-center gap-4 px-6">
                                <i class="fa-solid fa-spinner fa-spin text-sky-500 text-xl"></i>
                                <div class="flex flex-col text-left">
                                    <p id="loadingFileName" class="text-[13px] font-bold text-slate-700 m-0 truncate max-w-[180px]"></p>
                                    <p class="text-[10px] text-sky-500 font-black uppercase tracking-widest">cargando...</p>
                                </div>
                            </div>

                            <div id="stateSuccess" class="hidden w-full flex items-center justify-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-white flex items-center justify-center text-green-500 shadow-sm border border-green-100">
                                    <i class="fa-solid fa-check text-base"></i>
                                </div>
                                <div class="flex flex-col text-left">
                                    <p id="successFileName" class="text-[13px] font-bold text-slate-800 m-0 truncate max-w-[200px]"></p>
                                    <p class="text-[10px] text-green-500 font-black uppercase tracking-widest">cargado correctamente</p>
                                </div>
                            </div>

                            <div id="stateError" class="hidden w-full flex items-center justify-center gap-3">
                                <i class="fa-solid fa-triangle-exclamation text-red-500 text-2xl"></i>
                                <div class="flex flex-col text-left">
                                    <p class="text-[13px] font-bold text-red-500 m-0">error al cargar el archivo</p>
                                    <p id="errorReason" class="text-[10px] text-red-400 font-black uppercase tracking-widest"></p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-3 border-t border-slate-100 mt-3">
                        <button type="button" onclick="toggleModal('modalTicket', false)" class="btn-secundario px-6 py-2 !h-auto">Cancelar</button>
                        <button type="submit" class="btn-primario px-6 py-2 !h-auto shadow-lg shadow-red-200">Enviar ticket</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL HISTORIAL DE TICKETS -->
        <div id="modalHistorialTickets" class="modal-overlay" style="display: none;">
            <div class="modal-content !p-6 max-w-[750px] w-[min(100%,750px)]">
                <div class="flex justify-between items-start gap-3 mb-3 border-b border-slate-100 pb-3">
                    <div>
                        <h2 class="text-[22px] font-[700] text-slate-900 m-0">Historial de tickets</h2>
                        <p class="text-[13px] text-slate-500 mt-1">Registro de todas tus consultas y solicitudes de soporte enviadas.</p>
                    </div>
                    <button onclick="toggleModal('modalHistorialTickets', false)" class="text-slate-400 hover:text-red-500 text-2xl transition-colors leading-none cursor-pointer shrink-0">&times;</button>
                </div>

                <div class="overflow-auto max-h-[350px] rounded-xl border border-slate-100 relative">
                    <table class="w-full border-collapse table-fixed min-w-[520px]">
                        <thead class="sticky top-0 z-20 bg-slate-50 shadow-[0_1px_0_0_#e2e8f0]">
                            <tr class="text-slate-400 text-[11px] font-bold uppercase tracking-widest text-left">
                                <th class="py-3 px-4 w-[20%] bg-slate-50">Código</th>
                                <th class="py-3 px-4 w-[40%] bg-slate-50">Asunto</th>
                                <th class="py-3 px-4 w-[20%] text-center bg-slate-50">Fecha</th>
                                <th class="py-3 px-4 w-[20%] text-center bg-slate-50">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($historialTickets)): ?>
                                <tr>
                                    <td colspan="4" class="py-6 text-slate-500 text-center text-[13px]">No hay tickets registrados en el historial.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($historialTickets as $ticket): ?>
                                    <?php 
                                        $isResolved = strtolower($ticket['estado']) === 'resuelto';
                                        $badgeBg = $isResolved ? 'bg-green-100' : 'bg-amber-100';
                                        $badgeText = $isResolved ? 'text-green-700' : 'text-amber-700';
                                    ?>
                                    <tr class="border-b border-slate-50 hover:bg-slate-50/50 bg-white transition-colors">
                                        <td class="py-3 px-4 text-[13px] font-mono text-slate-500 truncate"><?php echo $ticket['id']; ?></td>
                                        <td class="py-3 px-4 text-[13px] font-[600] text-slate-800 truncate" title="<?php echo htmlspecialchars($ticket['asunto']); ?>">
                                            <?php echo htmlspecialchars($ticket['asunto']); ?>
                                        </td>
                                        <td class="py-3 px-4 text-[13px] text-slate-500 text-center"><?php echo $ticket['fecha']; ?></td>
                                        <td class="py-3 px-4 text-center">
                                            <span class="inline-block px-2 py-1 rounded-full text-[10px] font-bold <?php echo $badgeBg . ' ' . $badgeText; ?>">
                                                <?php echo htmlspecialchars($ticket['estado']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end pt-3 border-t border-slate-100 mt-4">
                    <button type="button" onclick="toggleModal('modalHistorialTickets', false)" class="btn-secundario px-6 py-2 !h-auto">Cerrar</button>
                </div>
            </div>
        </div>

    </main>

    <script>
        function toggleModal(id, show) {
            const modal = document.getElementById(id);
            if (modal) {
                modal.style.display = show ? 'grid' : 'none';
            }
        }

        // Lógica de carga visual del archivo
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

            uploadContainer.className = "relative min-h-[80px] rounded-[16px] border-2 border-dashed border-sky-500 bg-sky-50 flex flex-col items-center justify-center p-3";
            states.loading.classList.remove('hidden');
            document.getElementById('loadingFileName').textContent = file.name;

            setTimeout(() => {
                states.loading.classList.add('hidden');
                uploadContainer.className = "relative min-h-[80px] rounded-[16px] border-2 border-dashed border-green-500 bg-green-50 flex flex-col items-center justify-center p-3";
                states.success.classList.remove('hidden');
                document.getElementById('successFileName').textContent = file.name;
            }, 1000);
        });

        function showError(reason) {
            uploadContainer.className = "relative min-h-[80px] rounded-[16px] border-2 border-dashed border-red-500 bg-red-50 flex flex-col items-center justify-center p-3";
            states.default.classList.add('hidden');
            states.error.classList.remove('hidden');
            document.getElementById('errorReason').textContent = reason;

            setTimeout(() => {
                states.error.classList.add('hidden');
                states.default.classList.remove('hidden');
                uploadContainer.className = "relative min-h-[80px] rounded-[16px] border-2 border-dashed border-sky-400 bg-white transition-all flex flex-col items-center justify-center p-3 cursor-pointer group overflow-hidden";
                fileInput.value = ""; 
            }, 3000);
        }

        // Lógica de conexión a Base de Datos
        const formTicket = document.getElementById('formTicket');
        if (formTicket) {
            formTicket.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                formData.append('action', 'crear_ticket');
                
                try {
                    const response = await fetch('./?action=crear_ticket', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        alert('¡Ticket enviado exitosamente! Nuestro equipo te responderá a la brevedad.');
                        
                        this.reset();
                        Object.values(states).forEach(s => s.classList.add('hidden'));
                        states.default.classList.remove('hidden');
                        uploadContainer.className = "relative min-h-[80px] rounded-[16px] border-2 border-dashed border-sky-400 bg-white transition-all flex flex-col items-center justify-center p-3 cursor-pointer group overflow-hidden";
                        
                        toggleModal('modalTicket', false);
                        
                        // Recargamos para ver el nuevo ticket en la lista
                        setTimeout(() => location.reload(), 500);
                    } else {
                        alert(result.error);
                    }
                } catch (error) {
                    console.error('Error:', error);
                    alert('Hubo un error al enviar el ticket. Revisa tu conexión.');
                }
            });
        }

        function toggleFaq(btn) {
            const answer = btn.nextElementSibling;
            const chevron = btn.querySelector('.faq-chevron');
            const isOpen = !answer.classList.contains('hidden');
            answer.classList.toggle('hidden', isOpen);
            chevron.style.transform = isOpen ? '' : 'rotate(180deg)';
        }
    </script>
</body>
</html>