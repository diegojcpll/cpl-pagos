<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../core/funciones.php';

$user = portal_require_auth();
$pageTitle = 'Mi Habilidad Profesional';
$currentSection = 'habilidad';

$pdo = get_db_connection();
$perId = (int)($user['per_id'] ?? 0);
$usuId = (int)($user['usu_id'] ?? 0);

// Consultamos el estado real de la BD
$stmtEstado = $pdo->prepare("SELECT esthab_id, col_fecha_vencimiento_habilidad FROM COLEGIADO WHERE per_id = ?");
$stmtEstado->execute([$perId]);
$colegiadoActualizado = $stmtEstado->fetch();
$currentEstHabId = $colegiadoActualizado['esthab_id'] ?? $user['esthab_id'];
$fechaVencimientoHabilidad = $colegiadoActualizado['col_fecha_vencimiento_habilidad'] ?? null;

// Buscamos el nombre en la tabla maestra
$nombreEstadoBD = portal_lookup_name('estado_habilitacion', $currentEstHabId);

// LÓGICA DE TEXTO Y COLOR MEJORADA
if ($nombreEstadoBD && strtolower(trim($nombreEstadoBD)) === 'habilitado') {
    $estadoHabilitacion = "Habilitado";
    $isHabilitado = true;
    $headerGradient = 'from-[#10B981] to-[#059669]'; // Verde
} else {
    $estadoHabilitacion = "No habilitado"; // Forzamos el texto que pides
    $isHabilitado = false;
    $headerGradient = 'from-[#EF4444] to-[#B91C1C]'; // Rojo
}

$registroCpp = $user['col_nro_registro_cpp'] ?? 'N/A';

$months = [
    1 => 'enero',
    2 => 'febrero',
    3 => 'marzo',
    4 => 'abril',
    5 => 'mayo',
    6 => 'junio',
    7 => 'julio',
    8 => 'agosto',
    9 => 'septiembre',
    10 => 'octubre',
    11 => 'noviembre',
    12 => 'diciembre',
];

$formatSpanishDate = function (?string $date) use ($months): string {
    if (empty($date)) {
        return 'Sin registro';
    }
    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return 'Sin registro';
    }
    $day = date('d', $timestamp);
    $month = $months[(int)date('n', $timestamp)] ?? date('F', $timestamp);
    $year = date('Y', $timestamp);
    return $day . ' de ' . $month . ', ' . $year;
};

$formatDebtMonth = function (?string $description) use ($months): string {
    $text = trim((string)$description);
    if ($text === '') {
        return 'N/A';
    }
    if (preg_match('/(20\d{2})-(0[1-9]|1[0-2])/', $text, $matches)) {
        $year = $matches[1];
        $monthNumber = (int)$matches[2];
        $monthName = $months[$monthNumber] ?? null;
        if ($monthName !== null) {
            return ucfirst($monthName) . ' ' . $year;
        }
    }
    return $text;
};

// 1. OBTENER TODAS LAS APORTACIONES (HISTORIAL COMPLETO)
$todasLasDeudas = [];
$deudasPendientes = [];
$proximoVencimiento = null;

try {
    $stmt = $pdo->prepare(
        "SELECT deu_descripcion, deu_monto_original, deu_saldo, deu_fecha_generacion, deu_fecha_vencimiento, deu_estado_deudor
         FROM DEUDA
         WHERE per_id = ?
         ORDER BY deu_fecha_generacion DESC, deu_id DESC"
    );
    $stmt->execute([$perId]);
    $todasLasDeudas = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    
    // Filtramos solo las pendientes para la vista rápida
    foreach ($todasLasDeudas as $deuda) {
        if ((float)$deuda['deu_saldo'] > 0 || (int)$deuda['deu_estado_deudor'] === 1) {
            $deudasPendientes[] = $deuda;
        }
    }
    $proximoVencimiento = !empty($deudasPendientes) ? $deudasPendientes[0] : null;

} catch (Throwable $e) {
    $todasLasDeudas = [];
    $deudasPendientes = [];
}

// 2. OBTENER TRÁMITES APROBADOS DISPONIBLES PARA DESCARGA
$certificados = [];
try {
    $stmtCerts = $pdo->prepare(
        "SELECT t.tra_id, tt.tit_nombre, tt.tit_numero_descargas, t.tra_descargas, t.tra_fecha_actualizacion, t.tra_archivo_path
         FROM tramite t
         INNER JOIN tipo_tramite tt ON t.tra_tipo_tramite_id = tt.tit_id
         WHERE t.tra_usuario_id = ?
           AND t.tra_estado = 'Aprobados'
         ORDER BY t.tra_fecha_actualizacion DESC"
    );
    $stmtCerts->execute([$usuId]);
    $rowsCerts = $stmtCerts->fetchAll(PDO::FETCH_ASSOC) ?: [];
    
    foreach ($rowsCerts as $row) {
        $titLower = mb_strtolower((string) $row['tit_nombre'], 'UTF-8');
        // Tipos para los que generamos un documento oficial en PDF
        // (constancia de habilidad y constancia de no adeudo).
        $esNoAdeudo  = strpos($titLower, 'adeudo') !== false;
        $esHabilidad = !$esNoAdeudo && (strpos($titLower, 'habilidad') !== false || strpos($titLower, 'certificado') !== false);
        $esGenerable = $esNoAdeudo || $esHabilidad;
        // Número de descargas configurado por tipo de trámite (tabla tipo_tramite)
        // y las ya realizadas para este trámite (tabla tramite).
        $maxDownloads = (int) ($row['tit_numero_descargas'] ?? ($esHabilidad ? 3 : 2));
        $usadas       = (int) ($row['tra_descargas'] ?? 0);

        if ($esGenerable) {
            // Generamos la constancia en PDF con los datos reales del
            // colegiado (no el voucher que subió al iniciar el trámite).
            $rutaArchivo = BASE_PATH . '/portal-colegiado/habilidad/constancia_pdf.php?tra_id=' . (int) $row['tra_id'];
        } else {
            $rutaArchivo = !empty($row['tra_archivo_path']) ? BASE_PATH . '/' . ltrim($row['tra_archivo_path'], '/') : '#';
        }

        $certificados[] = [
            't' => $row['tit_nombre'],
            'd' => 'Emitido el ' . date('d/m/Y', strtotime($row['tra_fecha_actualizacion'])),
            'max' => $maxDownloads,
            'usadas' => $usadas,
            'cuenta' => $esGenerable,                       // sólo los generados llevan conteo real
            'agotado' => $esGenerable && $maxDownloads > 0 && $usadas >= $maxDownloads,
            'path' => $rutaArchivo
        ];
    }
} catch (Throwable $e) {
    $certificados = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<?php include __DIR__ . '/../partials/colegiado_head.php'; ?>
<body class="flex">
    <?php include __DIR__ . '/../partials/colegiado_sidebar.php'; ?>

    <main class="flex-1 p-8 h-screen overflow-y-auto">
        <div class="flex flex-col gap-4 w-full">
            
            <!-- RECUADRO PRINCIPAL CON COLOR DINÁMICO -->
            <div class="bg-gradient-to-br <?php echo $headerGradient; ?> transition-colors duration-500 rounded-[30px] p-6 shadow-react text-white flex flex-col md:flex-row justify-between items-start md:items-center gap-5">
                <div>
                    <h1 class="m-0 text-[38px] font-[800]">Mi habilidad profesional</h1>
                    <p class="text-[18px] mt-2 opacity-90 cpl-datos-linea">
                        <span>Estado actual: <strong><?php echo htmlspecialchars($estadoHabilitacion); ?></strong></span>
                        <span class="cpl-datos-sep" aria-hidden="true">|</span>
                        <span>Registro CPP: <strong><?php echo htmlspecialchars((string)$registroCpp); ?></strong></span>
                    </p>
                </div>
                <div class="text-right cpl-lateral">
                    <div class="text-[14px] opacity-80">Habilidad vigente hasta:</div>
                    <div class="text-[22px] font-bold">
                        <?php echo $formatSpanishDate($fechaVencimientoHabilidad); ?>
                    </div>
                    <?php if (!empty($fechaVencimientoHabilidad)): ?>
                    <?php
                        $diasRestantes = (int) ceil((strtotime($fechaVencimientoHabilidad) - time()) / 86400);
                    ?>
                    <div class="text-[13px] opacity-75 mt-1">
                        <?php if ($diasRestantes > 0): ?>
                            <?php echo $diasRestantes; ?> día<?php echo $diasRestantes !== 1 ? 's' : ''; ?> restante<?php echo $diasRestantes !== 1 ? 's' : ''; ?>
                        <?php else: ?>
                            Vencida
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="bg-amber-50 p-6 rounded-[25px] border border-amber-100 flex gap-5 items-center">
                <div class="text-[40px] shrink-0">⚠️</div>
                <div>
                    <h4 class="m-0 text-[#ED1925] text-[18px] font-bold">Recordatorio de próximo pago</h4>
                    <p class="mt-1 text-[#ED1925] opacity-90">Recuerde que para mantener su condición de <strong>Habilitado</strong>, debe realizar el pago de su cuota mensual antes del 10 de cada mes.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4">
                <div class="bg-white rounded-[30px] p-8 shadow-react">
                    <h3 class="border-l-[5px] border-[#ED1925] pl-4 mb-4 text-[22px] font-bold text-slate-900">Certificados disponibles</h3>
                    
                    <div class="flex flex-col gap-3">
                        <?php if(empty($certificados)): ?>
                            <div class="p-4 text-center text-slate-500 text-[13px] bg-slate-50 rounded-[20px] border border-slate-200">
                                Aún no tiene certificados o constancias emitidas a su nombre.
                            </div>
                        <?php else: ?>
                            <?php foreach($certificados as $doc): ?>
                                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center p-5 rounded-[20px] bg-slate-50 border border-slate-200 gap-4">
                                    <div>
                                        <div class="font-[700] text-slate-900 text-[15px]"><?php echo htmlspecialchars($doc['t']); ?></div>
                                        <div class="text-[13px] text-slate-500 mt-1"><?php echo htmlspecialchars($doc['d']); ?></div>
                                    </div>
                                    <div class="flex flex-col items-end gap-1">
                                        <?php if (!empty($doc['agotado'])): ?>
                                            <span class="btn-secundario whitespace-nowrap flex items-center justify-center gap-2 opacity-50 cursor-not-allowed select-none" title="Has alcanzado el número máximo de descargas">
                                                <i class="fa-solid fa-ban text-[14px]"></i>
                                                Descargas agotadas
                                            </span>
                                        <?php else: ?>
                                            <a href="<?php echo htmlspecialchars($doc['path']); ?>" class="btn-secundario whitespace-nowrap flex items-center justify-center gap-2 no-underline" <?php echo $doc['path'] !== '#' ? 'download' : ''; ?> <?php echo $doc['cuenta'] ? 'onclick="setTimeout(function(){location.reload();}, 1800);"' : ''; ?>>
                                                <i class="fa-solid fa-download text-[14px]"></i>
                                                Descargar pdf
                                            </a>
                                        <?php endif; ?>
                                        <span class="text-[11px] text-slate-400 font-medium">
                                            <?php if ($doc['cuenta']): ?>
                                                Descargas: <?php echo $doc['usadas']; ?> de <?php echo $doc['max']; ?>
                                            <?php else: ?>
                                                Máximo de descargas: <?php echo $doc['max']; ?>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <?php /* TARJETA ÚLTIMAS APORTACIONES PENDIENTES - comentada temporalmente
                <div class="bg-white rounded-[30px] p-8 shadow-react">
                    <h3 class="border-l-[5px] border-[#ED1925] pl-4 mb-4 text-[22px] font-bold text-slate-900">Últimas aportaciones pendientes</h3>

                    <table class="w-full border-collapse table-fixed">
                        <thead>
                            <tr class="text-slate-400 text-[12px] uppercase tracking-wider">
                                <th class="pb-4 text-left w-[50%]">Concepto</th>
                                <th class="pb-4 text-center w-[20%]">Monto</th>
                                <th class="pb-4 text-center w-[30%]">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($deudasPendientes)): ?>
                                <?php foreach(array_slice($deudasPendientes, 0, 3) as $deuda): ?>
                                    <?php
                                        $descripcionFormateada = $formatDebtMonth($deuda['deu_descripcion'] ?? '');
                                    ?>
                                    <tr class="border-t border-slate-100">
                                        <td class="py-4 font-[600] text-slate-800 text-left truncate pr-2" title="<?php echo htmlspecialchars($descripcionFormateada); ?>">
                                            <?php echo htmlspecialchars($descripcionFormateada); ?>
                                        </td>
                                        <td class="py-4 text-slate-600 text-center"><?php echo 'S/ ' . number_format((float)($deuda['deu_monto_original'] ?? 0), 2); ?></td>
                                        <td class="py-4 text-center">
                                            <span class="inline-flex items-center justify-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-[800] uppercase tracking-wider bg-orange-100 text-orange-600">
                                                <i class="fa-solid fa-clock"></i> Pendiente
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr class="border-t border-slate-100">
                                    <td class="py-4 text-slate-500 text-center" colspan="3">No tienes deudas ni aportaciones pendientes de pago.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <div class="mt-5 text-center">
                        <button onclick="toggleModal('modalHistorial', true)" class="btn-primario w-full flex items-center justify-center gap-2">
                            <i class="fa-solid fa-eye text-[14px]"></i>
                            Ver historial completo
                        </button>
                    </div>
                </div>
                */ ?>
            </div>

        </div>

        <!-- MODAL DEL HISTORIAL COMPLETO -->
        <div id="modalHistorial" class="modal-overlay" style="display: none;">
            <div class="modal-content !p-8 max-w-[800px] w-[min(100%,800px)]">
                <div class="flex justify-between items-start gap-4 mb-4 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-[24px] font-[700] text-slate-900 m-0">Historial completo de aportaciones</h2>
                        <p class="text-[14px] text-slate-500 mt-1">Registro detallado de todos tus pagos y deudas.</p>
                    </div>
                    <button onclick="toggleModal('modalHistorial', false)" class="text-slate-400 hover:text-red-500 text-2xl transition-colors leading-none shrink-0">&times;</button>
                </div>

                <div class="overflow-auto max-h-[400px] rounded-xl border border-slate-100 relative">
                    <table class="w-full border-collapse table-fixed min-w-[560px]">
                        <thead class="sticky top-0 z-20 bg-slate-50 shadow-[0_1px_0_0_#e2e8f0]">
                            <tr class="text-slate-400 text-[11px] font-bold uppercase tracking-widest text-left">
                                <th class="py-3 px-4 w-[40%] bg-slate-50">Concepto</th>
                                <th class="py-3 px-4 w-[15%] text-center bg-slate-50">Monto</th>
                                <th class="py-3 px-4 w-[25%] text-center bg-slate-50">Vencimiento</th>
                                <th class="py-3 px-4 w-[20%] text-center bg-slate-50">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($todasLasDeudas)): ?>
                                <?php foreach($todasLasDeudas as $deuda): ?>
                                    <?php
                                        $isPending = ((float)($deuda['deu_saldo'] ?? 0) > 0 || (int)($deuda['deu_estado_deudor'] ?? 0) === 1);
                                        $estadoTexto = $isPending ? 'Pendiente' : 'Cancelado';
                                        $estadoClase = $isPending ? 'bg-orange-100 text-orange-600' : 'bg-green-100 text-green-700';
                                        $estadoIcono = $isPending ? 'fa-clock' : 'fa-circle-check';
                                        $descripcionFormateada = $formatDebtMonth($deuda['deu_descripcion'] ?? '');
                                    ?>
                                    <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors bg-white">
                                        <td class="py-3 px-4 font-[600] text-[13px] text-slate-800 text-left truncate pr-2" title="<?php echo htmlspecialchars($descripcionFormateada); ?>">
                                            <?php echo htmlspecialchars($descripcionFormateada); ?>
                                        </td>
                                        <td class="py-3 px-4 text-[13px] text-slate-600 text-center">
                                            <?php echo 'S/ ' . number_format((float)($deuda['deu_monto_original'] ?? 0), 2); ?>
                                        </td>
                                        <td class="py-3 px-4 text-[13px] text-slate-500 text-center">
                                            <?php echo !empty($deuda['deu_fecha_vencimiento']) ? date('d/m/Y', strtotime($deuda['deu_fecha_vencimiento'])) : 'N/A'; ?>
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <span class="inline-flex items-center justify-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-[800] uppercase tracking-wider <?php echo $estadoClase; ?>">
                                                <i class="fa-solid <?php echo $estadoIcono; ?>"></i> <?php echo $estadoTexto; ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td class="py-6 text-slate-500 text-center text-[13px]" colspan="4">No hay registros de aportaciones.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end pt-4 border-t border-slate-100 mt-4">
                    <button type="button" onclick="toggleModal('modalHistorial', false)" class="btn-secundario px-8">Cerrar</button>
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
    </script>
</body>
</html>