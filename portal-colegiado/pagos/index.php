<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../core/funciones.php';
require_once __DIR__ . '/../../core/db.php';

$user = portal_require_auth();
$pdo = get_db_connection();
$pageTitle = 'Mis Pagos';
$currentSection = 'pagos';

$perId = (int) ($user['per_id'] ?? 0);

// ====== API ENDPOINT (reportar un pago) ======
// Igual que api/inscripcion.php, este flujo no puede reutilizar directamente el
// modulo de Pagos del panel admin (RegistrarPagoService exige un tra_id de
// trabajador -- solo un admin puede marcar una deuda como pagada de verdad).
// En vez de inventar una tabla nueva, se reporta como un trámite real (mismo
// mecanismo ya probado en Buzón de Trámites), enlazado a la deuda via
// tramite.deu_id, para que un admin lo revise y recién ahí registre el pago.
$action = $_REQUEST['action'] ?? '';
if ($action === 'reportar_pago' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $deuId = (int) ($_POST['deu_id'] ?? 0);
    $fpCodigo = trim($_POST['forma_pago'] ?? '');
    $archivoVoucher = $_FILES['archivo'] ?? null;

    if (!$deuId || $fpCodigo === '') {
        echo json_encode(['ok' => false, 'msg' => 'Selecciona la forma de pago.']);
        exit;
    }
    if (!$archivoVoucher || !isset($archivoVoucher['error']) || (int) $archivoVoucher['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['ok' => false, 'msg' => 'Debes adjuntar el voucher del pago.']);
        exit;
    }

    try {
        // La deuda debe ser del colegiado logueado y seguir pendiente.
        $deuda = $pdo->prepare("
            SELECT d.deu_id, d.deu_descripcion, d.deu_saldo, d.deu_estado_deudor, c.conc_nombre
            FROM DEUDA d LEFT JOIN CONCEPTO_COBRO c ON c.conc_id = d.conc_id
            WHERE d.deu_id = ? AND d.per_id = ?
        ");
        $deuda->execute([$deuId, $perId]);
        $deudaRow = $deuda->fetch(PDO::FETCH_ASSOC);

        if (!$deudaRow) {
            echo json_encode(['ok' => false, 'msg' => 'No se encontró esa deuda.']);
            exit;
        }
        if ((int) $deudaRow['deu_estado_deudor'] !== 1) {
            echo json_encode(['ok' => false, 'msg' => 'Esta deuda ya no está pendiente.']);
            exit;
        }

        // Si ya existe un reporte para esta deuda, según su estado: uno "En
        // revisión" no se toca (un admin ya lo está procesando); uno
        // "Pendiente" u "Observados" se reemplaza (edición) en vez de crear
        // un duplicado; uno ya finalizado (Aprobados/Rechazados/Derivado)
        // no bloquea un nuevo reporte.
        $reporteActivo = $pdo->prepare("
            SELECT tra_id, tra_estado, tra_archivo_path
            FROM tramite
            WHERE deu_id = ? AND tra_estado IN ('Pendiente', 'En revisión', 'Observados')
            ORDER BY tra_id DESC LIMIT 1
        ");
        $reporteActivo->execute([$deuId]);
        $reporteRow = $reporteActivo->fetch(PDO::FETCH_ASSOC);

        if ($reporteRow && $reporteRow['tra_estado'] === 'En revisión') {
            echo json_encode(['ok' => false, 'msg' => 'Tu comprobante para esta deuda ya está en revisión por un administrador; no se puede modificar hasta que lo resuelva.']);
            exit;
        }

        $ext = strtolower(pathinfo((string) $archivoVoucher['name'], PATHINFO_EXTENSION));
        $maxBytes = 50 * 1024 * 1024;
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
            echo json_encode(['ok' => false, 'msg' => 'Formato de voucher no permitido.']);
            exit;
        }
        if ((int) $archivoVoucher['size'] > $maxBytes) {
            echo json_encode(['ok' => false, 'msg' => 'El voucher supera el límite de 50 MB.']);
            exit;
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
            echo json_encode(['ok' => false, 'msg' => 'No se pudo guardar el voucher en el servidor.']);
            exit;
        }

        $tipoTramite = $pdo->query("SELECT tit_id FROM tipo_tramite WHERE tit_nombre = 'Reporte de pago' LIMIT 1")->fetchColumn();
        $formaPagoNombre = $pdo->prepare("SELECT fp_nombre FROM FORMA_DE_PAGO WHERE fp_codigo = ?");
        $formaPagoNombre->execute([$fpCodigo]);
        $formaPagoTexto = $formaPagoNombre->fetchColumn() ?: $fpCodigo;

        $concepto = $deudaRow['deu_descripcion'] ?: ($deudaRow['conc_nombre'] ?: 'Deuda pendiente');
        $descripcion = "Reporte de pago para \"{$concepto}\" por S/ " . number_format((float) $deudaRow['deu_saldo'], 2)
            . ". Forma de pago: {$formaPagoTexto}.";

        if ($reporteRow) {
            // Editar el reporte existente (Pendiente u Observados) en vez de
            // crear un duplicado: reemplaza el voucher anterior y reinicia
            // el estado/comentario para que el admin lo vuelva a evaluar.
            $rutaAnterior = (string) $reporteRow['tra_archivo_path'];
            if ($rutaAnterior !== '') {
                $rutaAnteriorFisica = __DIR__ . '/../../' . $rutaAnterior;
                if (is_file($rutaAnteriorFisica)) {
                    unlink($rutaAnteriorFisica);
                }
            }

            $pdo->prepare("
                UPDATE tramite
                SET fp_codigo = ?, tra_descripcion = ?, tra_costo = ?, tra_archivo_path = ?,
                    tra_estado = 'Pendiente', tra_comentarios = NULL, tra_fecha_actualizacion = NOW()
                WHERE tra_id = ?
            ")->execute([$fpCodigo, $descripcion, $deudaRow['deu_saldo'], $rutaBd, $reporteRow['tra_id']]);

            echo json_encode(['ok' => true, 'msg' => 'Actualizaste tu comprobante correctamente. Un administrador lo revisará y lo aplicará a tu deuda; puedes ver su avance en la pestaña "Comprobantes enviados".']);
            exit;
        }

        $pdo->prepare("
            INSERT INTO tramite (tra_usuario_id, tra_tipo_tramite_id, deu_id, fp_codigo, tra_titulo, tra_descripcion, tra_costo, tra_estado, tra_archivo_path)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'Pendiente', ?)
        ")->execute([$user['usu_id'], $tipoTramite ?: null, $deuId, $fpCodigo, 'Reporte de pago', $descripcion, $deudaRow['deu_saldo'], $rutaBd]);

        echo json_encode(['ok' => true, 'msg' => 'Reportaste tu pago correctamente. Un administrador lo revisará y lo aplicará a tu deuda; puedes ver su avance en la pestaña "Comprobantes enviados".']);
        exit;
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'msg' => 'Error: ' . $e->getMessage()]);
        exit;
    }
}
// ====== FIN API ENDPOINT ======

// Deudas del colegiado (pendientes y pagadas), con el reporte de pago activo
// (si lo hay) para no dejar mandar un segundo comprobante duplicado por la
// misma deuda mientras el primero sigue sin resolverse.
$deudas = [];
try {
    $stmt = $pdo->prepare("
        SELECT d.deu_id, d.deu_descripcion, c.conc_nombre, d.deu_monto_original, d.deu_saldo,
               d.deu_fecha_generacion, d.deu_fecha_vencimiento, d.deu_estado_deudor,
               rt.tra_id AS reporte_id, rt.tra_estado AS reporte_estado
        FROM DEUDA d
        LEFT JOIN CONCEPTO_COBRO c ON d.conc_id = c.conc_id
        LEFT JOIN tramite rt ON rt.tra_id = (
            SELECT t.tra_id FROM tramite t
            WHERE t.deu_id = d.deu_id AND t.tra_estado IN ('Pendiente', 'En revisión', 'Observados')
            ORDER BY t.tra_id DESC LIMIT 1
        )
        WHERE d.per_id = ?
        ORDER BY d.deu_estado_deudor DESC, d.deu_fecha_vencimiento ASC
    ");
    $stmt->execute([$perId]);
    $deudas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log('Error al traer deudas: ' . $e->getMessage());
}

// Historial de pagos realizados
$pagos = [];
try {
    $stmt = $pdo->prepare("
        SELECT p.pago_id, p.pago_fecha, p.pago_total_pagado, fp.fp_nombre,
               cp.cp_serie, cp.cp_numero_correlativo, tcp.tcp_nombre,
               GROUP_CONCAT(DISTINCT COALESCE(d.deu_descripcion, c.conc_nombre) SEPARATOR ', ') AS conceptos
        FROM PAGO p
        LEFT JOIN FORMA_DE_PAGO fp ON p.fp_codigo = fp.fp_codigo
        LEFT JOIN PAGO_COMPROBANTE pc ON pc.pago_id = p.pago_id
        LEFT JOIN COMPROBANTE_DE_PAGO cp ON cp.cp_id = pc.cp_id
        LEFT JOIN TIPO_COMPROBANTE_DE_PAGO tcp ON tcp.tcp_id = cp.tcp_id
        LEFT JOIN DETALLE_PAGO dp ON dp.pago_id = p.pago_id
        LEFT JOIN DEUDA d ON d.deu_id = dp.deu_id
        LEFT JOIN CONCEPTO_COBRO c ON c.conc_id = d.conc_id
        WHERE p.per_id = ?
        GROUP BY p.pago_id
        ORDER BY p.pago_fecha DESC
    ");
    $stmt->execute([$perId]);
    $pagos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log('Error al traer historial de pagos: ' . $e->getMessage());
}

// Comprobantes que reporté (voucher + forma de pago para una deuda puntual),
// en cualquier estado -- para hacer seguimiento sin tener que ir a Trámites
// (ya no aparecen ahí, ver GestionComprobantesService del lado admin).
$misComprobantes = [];
try {
    $stmt = $pdo->prepare("
        SELECT t.tra_id, t.tra_estado, t.tra_costo, t.tra_comentarios, t.fp_codigo,
               t.tra_fecha_creacion, t.tra_fecha_actualizacion,
               COALESCE(d.deu_descripcion, c.conc_nombre) AS concepto,
               fp.fp_nombre
        FROM tramite t
        LEFT JOIN DEUDA d ON d.deu_id = t.deu_id
        LEFT JOIN CONCEPTO_COBRO c ON c.conc_id = d.conc_id
        LEFT JOIN FORMA_DE_PAGO fp ON fp.fp_codigo = t.fp_codigo
        WHERE t.tra_usuario_id = ? AND t.deu_id IS NOT NULL
        ORDER BY t.tra_id DESC
    ");
    $stmt->execute([$user['usu_id']]);
    $misComprobantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log('Error al traer comprobantes: ' . $e->getMessage());
}

$totalAdeudado = 0.0;
$totalPendientes = 0;
$proximoVencimiento = null;
foreach ($deudas as $d) {
    if ((int) $d['deu_estado_deudor'] === 1) {
        $totalAdeudado += (float) $d['deu_saldo'];
        $totalPendientes++;
        if ($proximoVencimiento === null || $d['deu_fecha_vencimiento'] < $proximoVencimiento) {
            $proximoVencimiento = $d['deu_fecha_vencimiento'];
        }
    }
}

$totalPagadoHistorico = 0.0;
foreach ($pagos as $p) {
    $totalPagadoHistorico += (float) $p['pago_total_pagado'];
}

$condicion = $totalPendientes > 0 ? 'No habilitado' : 'Habilitado';

$metricCards = [
    [
        'label'     => 'Total adeudado',
        'value'     => 'S/ ' . number_format($totalAdeudado, 2),
        'icon'      => 'fa-circle-exclamation',
        'boxClass'  => 'bg-[#FEE2E2] border-[#EF4444] text-[#991B1B]',
        'iconClass' => 'text-[#EF4444]',
    ],
    [
        'label'     => 'Pendientes',
        'value'     => str_pad((string) $totalPendientes, 2, '0', STR_PAD_LEFT),
        'icon'      => 'fa-file-invoice-dollar',
        'boxClass'  => 'bg-[#FFFBEB] border-[#F59E0B] text-[#B45309]',
        'iconClass' => 'text-[#F59E0B]',
    ],
    [
        'label'     => 'Vencimiento',
        'value'     => $proximoVencimiento ? date('d/m/Y', strtotime($proximoVencimiento)) : '—',
        'icon'      => 'fa-calendar-days',
        'boxClass'  => 'bg-[#EFF6FF] border-[#3B82F6] text-[#1D4ED8]',
        'iconClass' => 'text-[#3B82F6]',
    ],
    [
        'label'     => 'Pagado en total',
        'value'     => 'S/ ' . number_format($totalPagadoHistorico, 2),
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
                        <h1 class="m-0 text-[32px] font-[700] text-slate-900">Mis pagos</h1>
                        <p class="text-[14px] text-slate-500 mt-1 font-[400]">Consulta tus deudas, cuotas y el historial de tus pagos realizados.</p>
                    </div>
                    <div class="rounded-full px-6 py-3 font-bold text-[14px] shadow-sm text-white <?php echo $condicion === 'Habilitado' ? 'bg-[#10B981]' : 'bg-[#ED1925]'; ?>">
                        Condición: <?php echo $condicion; ?>
                    </div>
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

            <!-- ESTADO DE CUENTA / HISTORIAL DE PAGOS (pestañas) -->
            <div class="bg-white rounded-[24px] p-5 shadow-react border border-slate-50">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-4">
                    <div class="flex items-center gap-6 border-b border-slate-100 w-full md:w-auto md:border-0">
                        <button type="button" id="tabBtnEstado" onclick="cambiarTabPagos('estado')"
                            class="tab-pagos-btn text-[16px] font-[800] pb-2 border-b-2 transition-colors text-slate-900 border-[#ED1925]">
                            Estado de cuenta
                        </button>
                        <button type="button" id="tabBtnHistorial" onclick="cambiarTabPagos('historial')"
                            class="tab-pagos-btn text-[16px] font-[800] pb-2 border-b-2 transition-colors text-slate-400 border-transparent">
                            Historial de pagos
                        </button>
                        <button type="button" id="tabBtnComprobantes" onclick="cambiarTabPagos('comprobantes')"
                            class="tab-pagos-btn text-[16px] font-[800] pb-2 border-b-2 transition-colors text-slate-400 border-transparent">
                            Comprobantes enviados
                        </button>
                    </div>

                    <div id="filtrosEstado" class="grid grid-cols-1 sm:grid-cols-2 gap-3 w-full md:w-auto">
                        <div class="relative">
                            <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" id="inputSearch" placeholder="Buscar por concepto..."
                                    class="w-full sm:w-[220px] h-[40px] pl-11 pr-4 rounded-xl border border-slate-200 bg-slate-50 outline-none focus:border-[#ED1925] transition-all text-[14px] font-[400]">
                        </div>
                        <select id="selectEstado" class="w-full sm:w-[180px] h-[40px] px-4 rounded-xl border border-slate-200 bg-slate-50 outline-none focus:border-[#ED1925] cursor-pointer text-[14px]">
                            <option value="">Todos los estados</option>
                            <option value="pendiente">Pendiente</option>
                            <option value="pagado">Pagado</option>
                        </select>
                    </div>

                    <div id="filtrosHistorial" class="hidden grid grid-cols-1 gap-3 w-full md:w-auto">
                        <div class="relative">
                            <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" id="inputSearchHistorial" placeholder="Buscar por concepto o forma de pago..."
                                    class="w-full sm:w-[280px] h-[40px] pl-11 pr-4 rounded-xl border border-slate-200 bg-slate-50 outline-none focus:border-[#ED1925] transition-all text-[14px] font-[400]">
                        </div>
                    </div>

                    <div id="filtrosComprobantes" class="hidden grid grid-cols-1 gap-3 w-full md:w-auto">
                        <div class="relative">
                            <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" id="inputSearchComprobantes" placeholder="Buscar por concepto..."
                                    class="w-full sm:w-[280px] h-[40px] pl-11 pr-4 rounded-xl border border-slate-200 bg-slate-50 outline-none focus:border-[#ED1925] transition-all text-[14px] font-[400]">
                        </div>
                    </div>
                </div>

                <!-- Panel: Estado de cuenta -->
                <div id="tabPanelEstado">
                    <div class="overflow-auto max-h-[380px] rounded-xl border border-slate-100 relative">
                        <table class="w-full border-collapse min-w-[760px]">
                            <thead class="sticky top-0 z-20 shadow-[0_1px_0_0_#e2e8f0]">
                                <tr class="text-left bg-slate-50">
                                    <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest">Concepto</th>
                                    <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest w-[130px]">Monto S/</th>
                                    <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest text-center w-[140px]">Vencimiento</th>
                                    <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest text-center w-[140px]">Estado</th>
                                    <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest text-center w-[160px]">Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tableBodyDeudas">
                                <?php if (empty($deudas)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-10 text-slate-400 text-sm italic">No tienes deudas ni cuotas registradas.</td>
                                    </tr>
                                <?php endif; ?>
                                <?php foreach ($deudas as $d):
                                    $esPendiente = (int) $d['deu_estado_deudor'] === 1;
                                    $concepto = $d['deu_descripcion'] ?: ($d['conc_nombre'] ?: 'Sin concepto');
                                ?>
                                    <tr class="row-deuda border-b border-slate-50 hover:bg-slate-50/50 transition-colors bg-white"
                                        data-estado="<?php echo $esPendiente ? 'pendiente' : 'pagado'; ?>">
                                        <td class="py-3 px-4 text-[14px] text-slate-900 font-[500]">
                                            <?php echo htmlspecialchars($concepto); ?>
                                            <div class="text-[12px] text-slate-400 font-[400]"><?php echo htmlspecialchars($d['conc_nombre'] ?? ''); ?></div>
                                        </td>
                                        <td class="py-3 px-4 text-[14px] font-[700] text-slate-700">
                                            <?php echo number_format((float) ($esPendiente ? $d['deu_saldo'] : $d['deu_monto_original']), 2); ?>
                                        </td>
                                        <td class="py-3 px-4 text-[14px] text-center text-slate-500">
                                            <?php echo $d['deu_fecha_vencimiento'] ? date('d/m/Y', strtotime($d['deu_fecha_vencimiento'])) : '—'; ?>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <?php if ($esPendiente): ?>
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-[800] uppercase tracking-wider bg-amber-100 text-amber-700">
                                                    <i class="fa-solid fa-clock"></i> Pendiente
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-[800] uppercase tracking-wider bg-green-100 text-green-700">
                                                    <i class="fa-solid fa-circle-check"></i> Pagado
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <?php if ($esPendiente && $d['reporte_estado'] === 'En revisión'): ?>
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-[800] uppercase tracking-wider bg-sky-100 text-sky-700" title="Un administrador ya está revisando tu comprobante">
                                                    <i class="fa-solid fa-spinner"></i> En revisión
                                                </span>
                                            <?php elseif ($esPendiente && in_array($d['reporte_estado'], ['Pendiente', 'Observados'], true)): ?>
                                                <button onclick="abrirModalComprobante(<?php echo (int) $d['deu_id']; ?>, '<?php echo htmlspecialchars($concepto, ENT_QUOTES); ?>', '<?php echo number_format((float) $d['deu_saldo'], 2); ?> Soles')"
                                                    class="btn-secundario !py-2 !px-4 text-[12px]" title="Ya enviaste un comprobante; puedes reemplazarlo mientras no esté en revisión">
                                                    <i class="fa-solid fa-pen"></i> Editar comprobante
                                                </button>
                                            <?php elseif ($esPendiente): ?>
                                                <button onclick="abrirModalComprobante(<?php echo (int) $d['deu_id']; ?>, '<?php echo htmlspecialchars($concepto, ENT_QUOTES); ?>', '<?php echo number_format((float) $d['deu_saldo'], 2); ?> Soles')"
                                                    class="btn-primario !py-2 !px-4 text-[12px]">
                                                    <i class="fa-solid fa-paper-plane"></i> Enviar comprobante
                                                </button>
                                            <?php else: ?>
                                                <span class="text-[12px] text-slate-300 italic">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Panel: Historial de pagos -->
                <div id="tabPanelHistorial" class="hidden">
                    <div class="overflow-auto max-h-[380px] rounded-xl border border-slate-100 relative">
                        <table class="w-full border-collapse min-w-[760px]">
                            <thead class="sticky top-0 z-20 shadow-[0_1px_0_0_#e2e8f0]">
                                <tr class="text-left bg-slate-50">
                                    <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest text-center w-[130px]">Fecha</th>
                                    <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest">Concepto(s)</th>
                                    <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest w-[120px]">Monto S/</th>
                                    <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest w-[150px]">Forma de pago</th>
                                    <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest text-center w-[160px]">Comprobante</th>
                                </tr>
                            </thead>
                            <tbody id="tableBodyHistorial">
                                <?php if (empty($pagos)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-10 text-slate-400 text-sm italic">Aún no registras pagos.</td>
                                    </tr>
                                <?php endif; ?>
                                <?php foreach ($pagos as $p): ?>
                                    <tr class="row-pago border-b border-slate-50 hover:bg-slate-50/50 transition-colors bg-white">
                                        <td class="py-3 px-4 text-[14px] text-center text-slate-500"><?php echo date('d/m/Y', strtotime($p['pago_fecha'])); ?></td>
                                        <td class="py-3 px-4 text-[14px] text-slate-900 font-[500]"><?php echo htmlspecialchars($p['conceptos'] ?: 'Sin detalle'); ?></td>
                                        <td class="py-3 px-4 text-[14px] font-[700] text-slate-700"><?php echo number_format((float) $p['pago_total_pagado'], 2); ?></td>
                                        <td class="py-3 px-4 text-[14px] text-slate-500"><?php echo htmlspecialchars($p['fp_nombre'] ?? '—'); ?></td>
                                        <td class="py-3 px-4 text-center">
                                            <?php if ($p['cp_numero_correlativo']): ?>
                                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-[700] bg-slate-100 text-slate-600">
                                                    <i class="fa-regular fa-file-lines"></i> <?php echo htmlspecialchars(($p['tcp_nombre'] ?? '') . ' ' . $p['cp_serie'] . '-' . $p['cp_numero_correlativo']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-[12px] text-slate-300 italic">Sin comprobante</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Panel: Comprobantes enviados -->
                <div id="tabPanelComprobantes" class="hidden">
                    <div class="overflow-auto max-h-[380px] rounded-xl border border-slate-100 relative">
                        <table class="w-full border-collapse min-w-[760px]">
                            <thead class="sticky top-0 z-20 shadow-[0_1px_0_0_#e2e8f0]">
                                <tr class="text-left bg-slate-50">
                                    <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest">Deuda reportada</th>
                                    <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest w-[110px]">Monto S/</th>
                                    <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest w-[150px]">Forma de pago</th>
                                    <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest text-center w-[140px]">Estado</th>
                                    <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest text-center w-[130px]">Fecha</th>
                                </tr>
                            </thead>
                            <tbody id="tableBodyComprobantes">
                                <?php if (empty($misComprobantes)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-10 text-slate-400 text-sm italic">Aún no has enviado ningún comprobante.</td>
                                    </tr>
                                <?php endif; ?>
                                <?php foreach ($misComprobantes as $c):
                                    $estadoComp = (string) $c['tra_estado'];
                                    $badgeComp = [
                                        'Pendiente' => 'bg-amber-100 text-amber-700',
                                        'En revisión' => 'bg-sky-100 text-sky-700',
                                        'Observados' => 'bg-orange-100 text-orange-700',
                                        'Aprobados' => 'bg-green-100 text-green-700',
                                        'Rechazados' => 'bg-red-100 text-red-700',
                                    ][$estadoComp] ?? 'bg-slate-100 text-slate-600';
                                ?>
                                    <tr class="row-comprobante border-b border-slate-50 hover:bg-slate-50/50 transition-colors bg-white">
                                        <td class="py-3 px-4 text-[14px] text-slate-900 font-[500]">
                                            <?php echo htmlspecialchars($c['concepto'] ?: 'Deuda'); ?>
                                            <?php if (in_array($estadoComp, ['Observados', 'Rechazados'], true) && !empty($c['tra_comentarios'])): ?>
                                                <div class="text-[12px] text-slate-400 font-[400]"><?php echo htmlspecialchars($c['tra_comentarios']); ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 px-4 text-[14px] font-[700] text-slate-700"><?php echo number_format((float) $c['tra_costo'], 2); ?></td>
                                        <td class="py-3 px-4 text-[14px] text-slate-500"><?php echo htmlspecialchars($c['fp_nombre'] ?? $c['fp_codigo'] ?? '—'); ?></td>
                                        <td class="py-3 px-4 text-center">
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-[800] uppercase tracking-wider <?php echo $badgeComp; ?>">
                                                <?php echo htmlspecialchars($estadoComp); ?>
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-[14px] text-center text-slate-500"><?php echo date('d/m/Y', strtotime($c['tra_fecha_creacion'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Reportar Pago / Subir comprobante -->
        <div id="modalComprobante" class="modal-overlay">
            <div class="modal-content !p-8 max-w-[560px] w-[min(100%,560px)]">
                <div class="flex justify-between items-start gap-4 mb-4 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-[24px] font-[700] text-slate-900 m-0">Enviar comprobante</h2>
                        <p id="modalComprobanteConcepto" class="text-[14px] text-slate-500 mt-1"></p>
                    </div>
                    <button onclick="toggleModal('modalComprobante', false)" class="text-slate-400 hover:text-red-500 text-2xl transition-colors leading-none shrink-0">&times;</button>
                </div>

                <form id="formComprobante" class="space-y-3">
                    <input type="hidden" name="deu_id" id="modalComprobanteDeuId">
                    <div>
                        <label class="block text-[14px] font-[700] text-slate-700 mb-1.5">Forma de pago</label>
                        <select name="forma_pago" class="w-full h-[44px] px-4 rounded-xl border border-slate-200 bg-slate-50 outline-none focus:border-[#ED1925] transition-all cursor-pointer text-[14px]" required>
                            <option value="">-- Seleccione --</option>
                            <option value="YP">Yape</option>
                            <option value="TR">Transferencia bancaria</option>
                            <option value="DEP">Depósito en cuenta</option>
                            <option value="EF">Efectivo</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[14px] font-[700] text-slate-700 mb-1.5">Voucher / Comprobante</label>
                        <div id="uploadContainer" class="relative min-h-[120px] rounded-[24px] border-2 border-dashed border-sky-400 bg-white transition-all flex flex-col items-center justify-center p-4 cursor-pointer group overflow-hidden">
                            <input type="file" id="fileInputPago" name="archivo" accept=".pdf,.jpg,.jpeg,.png" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-20">
                            <div id="stateDefaultPago" class="flex flex-col items-center text-center">
                                <div class="w-10 h-10 mb-2 flex items-center justify-center text-sky-500 group-hover:scale-110 transition-transform">
                                    <i class="fa-solid fa-file-arrow-up text-3xl"></i>
                                </div>
                                <p class="text-[14px] font-bold text-sky-500 m-0">selecciona o arrastra tu voucher</p>
                                <p class="text-[12px] text-slate-400 mt-0.5 uppercase font-black">PDF, JPG o PNG max 50mb</p>
                            </div>
                            <div id="stateSuccessPago" class="hidden w-full flex items-center justify-center gap-4">
                                <div class="w-10 h-10 rounded-full bg-white flex items-center justify-center text-green-500 shadow-sm border border-green-100">
                                    <i class="fa-solid fa-check text-lg"></i>
                                </div>
                                <div class="flex flex-col text-left">
                                    <p id="successFileNamePago" class="text-[14px] font-bold text-slate-800 m-0 truncate max-w-[280px]"></p>
                                    <p class="text-[11px] text-green-500 font-black uppercase tracking-widest">cargado correctamente</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-amber-50 border border-amber-200 rounded-xl p-3 flex items-start gap-2">
                        <i class="fa-solid fa-circle-info text-amber-500 mt-0.5"></i>
                        <p class="text-[12px] text-amber-700 m-0">Un administrador revisará tu comprobante y recién ahí quedará aplicado a tu deuda. Puedes seguir el estado en la pestaña "Comprobantes enviados".</p>
                    </div>

                    <div class="flex justify-end gap-3 pt-2 border-t border-slate-100 mt-4">
                        <button type="button" onclick="toggleModal('modalComprobante', false)" class="btn-secundario px-8">Cancelar</button>
                        <button type="submit" class="btn-primario px-8 shadow-lg shadow-red-200">Enviar comprobante</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script>
        const inputSearch = document.getElementById('inputSearch');
        const selectEstado = document.getElementById('selectEstado');
        const rowsDeuda = document.querySelectorAll('.row-deuda');

        function applyFilters() {
            const search = inputSearch.value.toLowerCase();
            const estado = selectEstado.value;

            rowsDeuda.forEach(row => {
                const text = row.innerText.toLowerCase();
                const rowEstado = row.getAttribute('data-estado');
                const matchesSearch = text.includes(search);
                const matchesEstado = estado === "" || rowEstado === estado;
                row.style.display = (matchesSearch && matchesEstado) ? 'table-row' : 'none';
            });
        }

        inputSearch.addEventListener('input', applyFilters);
        selectEstado.addEventListener('change', applyFilters);

        // Pestañas: Estado de cuenta / Historial de pagos / Comprobantes enviados
        const TABS_PAGOS = ['estado', 'historial', 'comprobantes'];
        function cambiarTabPagos(tabActivo) {
            const activo = 'text-slate-900 border-[#ED1925]';
            const inactivo = 'text-slate-400 border-transparent';

            TABS_PAGOS.forEach((tab) => {
                const sufijo = tab.charAt(0).toUpperCase() + tab.slice(1);
                const boton = document.getElementById('tabBtn' + sufijo);
                const panel = document.getElementById('tabPanel' + sufijo);
                const filtros = document.getElementById('filtros' + sufijo);
                const esActivo = tab === tabActivo;

                if (boton) boton.className = 'tab-pagos-btn text-[16px] font-[800] pb-2 border-b-2 transition-colors ' + (esActivo ? activo : inactivo);
                if (panel) panel.classList.toggle('hidden', !esActivo);
                if (filtros) filtros.classList.toggle('hidden', !esActivo);
            });
        }

        // Buscador del Historial de pagos
        const inputSearchHistorial = document.getElementById('inputSearchHistorial');
        const rowsPago = document.querySelectorAll('.row-pago');
        inputSearchHistorial.addEventListener('input', function () {
            const search = inputSearchHistorial.value.toLowerCase();
            rowsPago.forEach(row => {
                row.style.display = row.innerText.toLowerCase().includes(search) ? 'table-row' : 'none';
            });
        });

        // Buscador de Comprobantes enviados
        const inputSearchComprobantes = document.getElementById('inputSearchComprobantes');
        const rowsComprobante = document.querySelectorAll('.row-comprobante');
        inputSearchComprobantes?.addEventListener('input', function () {
            const search = inputSearchComprobantes.value.toLowerCase();
            rowsComprobante.forEach(row => {
                row.style.display = row.innerText.toLowerCase().includes(search) ? 'table-row' : 'none';
            });
        });

        function toggleModal(id, show) {
            document.getElementById(id).style.display = show ? 'grid' : 'none';
        }

        function abrirModalComprobante(deuId, concepto, monto) {
            document.getElementById('modalComprobanteConcepto').textContent = concepto + ' · ' + monto;
            document.getElementById('formComprobante').reset();
            document.getElementById('modalComprobanteDeuId').value = deuId;
            document.getElementById('stateDefaultPago').classList.remove('hidden');
            document.getElementById('stateSuccessPago').classList.add('hidden');
            document.getElementById('uploadContainer').className = 'relative min-h-[120px] rounded-[24px] border-2 border-dashed border-sky-400 bg-white transition-all flex flex-col items-center justify-center p-4 cursor-pointer group overflow-hidden';
            toggleModal('modalComprobante', true);
        }

        const fileInputPago = document.getElementById('fileInputPago');
        fileInputPago.addEventListener('change', function (e) {
            const file = e.target.files[0];
            if (!file) return;
            document.getElementById('stateDefaultPago').classList.add('hidden');
            document.getElementById('uploadContainer').className = 'relative min-h-[120px] rounded-[24px] border-2 border-dashed border-green-500 bg-green-50 flex flex-col items-center justify-center p-4';
            document.getElementById('stateSuccessPago').classList.remove('hidden');
            document.getElementById('successFileNamePago').textContent = file.name;
        });

        document.getElementById('formComprobante').addEventListener('submit', async function (e) {
            e.preventDefault();
            if (!fileInputPago.files[0]) {
                await cplAlert('Debes adjuntar el voucher del pago.', { tipo: 'warning' });
                return;
            }

            const btn = this.querySelector('button[type="submit"]');
            btn.disabled = true;

            try {
                const formData = new FormData(this);
                const res = await fetch('./?action=reportar_pago', { method: 'POST', body: formData });
                const json = await res.json();

                if (json.ok) {
                    await cplAlert(json.msg, { tipo: 'success', titulo: 'Pago reportado' });
                    toggleModal('modalComprobante', false);
                    location.reload();
                } else {
                    await cplAlert(json.msg, { tipo: 'error', titulo: 'No se pudo reportar' });
                }
            } catch (error) {
                await cplAlert('Error al enviar el pago: ' + error.message, { tipo: 'error' });
            } finally {
                btn.disabled = false;
            }
        });
    </script>
    <?php include __DIR__ . '/../partials/cpl_dialog.php'; ?>
</body>
</html>
