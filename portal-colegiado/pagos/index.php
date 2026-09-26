<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../core/funciones.php';
require_once __DIR__ . '/../../core/db.php';

$user = portal_require_auth();
$pdo = get_db_connection();
$pageTitle = 'Mis Pagos';
$currentSection = 'Pagos';

$perId = (int) ($user['per_id'] ?? 0);

// Deudas del colegiado (pendientes y pagadas)
$deudas = [];
try {
    $stmt = $pdo->prepare("
        SELECT d.deu_id, d.deu_descripcion, c.conc_nombre, d.deu_monto_original, d.deu_saldo,
               d.deu_fecha_generacion, d.deu_fecha_vencimiento, d.deu_estado_deudor
        FROM deuda d
        LEFT JOIN concepto_cobro c ON d.conc_id = c.conc_id
        WHERE d.per_id = ?
        ORDER BY d.deu_estado_deudor DESC, d.deu_fecha_vencimiento ASC
    ");
    $stmt->execute([$perId]);
    $deudas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log('Error al traer deudas: ' . $e->getMessage());
}

// Historial de Pagos realizados
$pagos = [];
try {
    $stmt = $pdo->prepare("
        SELECT p.pago_id, p.pago_fecha, p.pago_total_pagado, fp.fp_nombre,
               cp.cp_serie, cp.cp_numero_correlativo, tcp.tcp_nombre,
               GROUP_CONCAT(DISTINCT COALESCE(d.deu_descripcion, c.conc_nombre) SEPARATOR ', ') AS conceptos
        FROM pago p
        LEFT JOIN forma_de_pago fp ON p.fp_codigo = fp.fp_codigo
        LEFT JOIN pago_comprobante pc ON pc.pago_id = p.pago_id
        LEFT JOIN comprobante_de_pago cp ON cp.cp_id = pc.cp_id
        LEFT JOIN tipo_comprobante_de_pago tcp ON tcp.tcp_id = cp.tcp_id
        LEFT JOIN detalle_pago dp ON dp.pago_id = p.pago_id
        LEFT JOIN deuda d ON d.deu_id = dp.deu_id
        LEFT JOIN concepto_cobro c ON c.conc_id = d.conc_id
        WHERE p.per_id = ?
        GROUP BY p.pago_id
        ORDER BY p.pago_fecha DESC
    ");
    $stmt->execute([$perId]);
    $pagos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log('Error al traer historial de Pagos: ' . $e->getMessage());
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
                                            <?php if ($esPendiente): ?>
                                                <button onclick="abrirModalComprobante('<?php echo htmlspecialchars($concepto, ENT_QUOTES); ?>', '<?php echo number_format((float) $d['deu_saldo'], 2); ?> Soles')"
                                                    class="btn-primario !py-2 !px-4 text-[12px]">
                                                    <i class="fa-solid fa-paper-plane"></i> Enviar pago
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
            </div>
        </div>

        <!-- Modal Reportar Pago / Subir comprobante -->
        <div id="modalComprobante" class="modal-overlay">
            <div class="modal-content !p-8 max-w-[560px] w-[min(100%,560px)]">
                <div class="flex justify-between items-start gap-4 mb-4 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-[24px] font-[700] text-slate-900 m-0">Enviar pago</h2>
                        <p id="modalComprobanteConcepto" class="text-[14px] text-slate-500 mt-1"></p>
                    </div>
                    <button onclick="toggleModal('modalComprobante', false)" class="text-slate-400 hover:text-red-500 text-2xl transition-colors leading-none shrink-0">&times;</button>
                </div>

                <form id="formComprobante" class="space-y-3">
                    <div>
                        <label class="block text-[14px] font-[700] text-slate-700 mb-1.5">Forma de pago</label>
                        <select class="w-full h-[44px] px-4 rounded-xl border border-slate-200 bg-slate-50 outline-none focus:border-[#ED1925] transition-all cursor-pointer text-[14px]" required>
                            <option value="">-- Seleccione --</option>
                            <option>Yape</option>
                            <option>Transferencia bancaria</option>
                            <option>Depósito en cuenta</option>
                            <option>Efectivo</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[14px] font-[700] text-slate-700 mb-1.5">Voucher / Comprobante</label>
                        <div id="uploadContainer" class="relative min-h-[120px] rounded-[24px] border-2 border-dashed border-sky-400 bg-white transition-all flex flex-col items-center justify-center p-4 cursor-pointer group overflow-hidden">
                            <input type="file" id="fileInputPago" accept=".pdf,.jpg,.jpeg,.png" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-20">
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
                        <p class="text-[12px] text-amber-700 m-0">Esta pantalla es una vista previa del módulo de pagos. El envío y la verificación del comprobante se habilitarán próximamente.</p>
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

        // Pestañas: Estado de cuenta / Historial de pagos
        function cambiarTabPagos(tab) {
            const btnEstado = document.getElementById('tabBtnEstado');
            const btnHistorial = document.getElementById('tabBtnHistorial');
            const panelEstado = document.getElementById('tabPanelEstado');
            const panelHistorial = document.getElementById('tabPanelHistorial');
            const filtrosEstado = document.getElementById('filtrosEstado');
            const filtrosHistorial = document.getElementById('filtrosHistorial');

            const activo = 'text-slate-900 border-[#ED1925]';
            const inactivo = 'text-slate-400 border-transparent';

            if (tab === 'historial') {
                btnHistorial.className = 'tab-pagos-btn text-[16px] font-[800] pb-2 border-b-2 transition-colors ' + activo;
                btnEstado.className = 'tab-pagos-btn text-[16px] font-[800] pb-2 border-b-2 transition-colors ' + inactivo;
                panelHistorial.classList.remove('hidden');
                panelEstado.classList.add('hidden');
                filtrosHistorial.classList.remove('hidden');
                filtrosEstado.classList.add('hidden');
            } else {
                btnEstado.className = 'tab-pagos-btn text-[16px] font-[800] pb-2 border-b-2 transition-colors ' + activo;
                btnHistorial.className = 'tab-pagos-btn text-[16px] font-[800] pb-2 border-b-2 transition-colors ' + inactivo;
                panelEstado.classList.remove('hidden');
                panelHistorial.classList.add('hidden');
                filtrosEstado.classList.remove('hidden');
                filtrosHistorial.classList.add('hidden');
            }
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

        function toggleModal(id, show) {
            document.getElementById(id).style.display = show ? 'grid' : 'none';
        }

        function abrirModalComprobante(concepto, monto) {
            document.getElementById('modalComprobanteConcepto').textContent = concepto + ' · ' + monto;
            document.getElementById('formComprobante').reset();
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
            await cplAlert('Esta función estará disponible próximamente. Por ahora esta pantalla es solo una vista previa del módulo de pagos.', { titulo: 'Próximamente' });
            toggleModal('modalComprobante', false);
        });
    </script>
    <?php include __DIR__ . '/../partials/cpl_dialog.php'; ?>
</body>
</html>
