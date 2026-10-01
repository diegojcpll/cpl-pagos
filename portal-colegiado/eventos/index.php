<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../core/funciones.php';
require_once __DIR__ . '/../../core/db.php';

$user = portal_require_auth();
$pdo = get_db_connection();
$pageTitle = 'Cursos y Eventos';
$currentSection = 'eventos';

$perId = (int) ($user['per_id'] ?? 0);

// ====== API ENDPOINT (inscripción propia) ======
// api/inscripcion.php usa la sesión ADMIN_SESSION (permisos de panel); el portal
// colegiado corre en COLEGIADO_SESSION, así que este flujo vive aquí mismo y solo
// puede inscribir a la persona logueada (nunca a otra), igual que tramites/pagos.
$action = $_REQUEST['action'] ?? '';
if ($action === 'inscribirme' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $ceId = (int) ($input['ce_id'] ?? 0);

    if (!$perId || !$ceId) {
        echo json_encode(['ok' => false, 'msg' => 'Curso o evento no válido']);
        exit;
    }

    try {
        // La participación en cursos y eventos es un beneficio del colegiado hábil
        // (Estatuto): con deudas pendientes se pierde ese beneficio hasta ponerse al día.
        $deudaPendiente = $pdo->prepare("SELECT COUNT(*) FROM DEUDA WHERE per_id = ? AND deu_estado_deudor = 1");
        $deudaPendiente->execute([$perId]);
        if ((int) $deudaPendiente->fetchColumn() > 0) {
            echo json_encode([
                'ok' => false,
                'bloqueado_por_deuda' => true,
                'msg' => 'No está habilitado: tiene deudas pendientes. Debe ponerse al día con sus pagos en "mis pagos" antes de inscribirse. Si considera que esto es un error, puede ir al buzón de trámites.',
            ]);
            exit;
        }

        $curso = $pdo->prepare("SELECT ce_id, ce_nombre, ce_costo_colegiado, ce_estado FROM CURSO_EVENTO WHERE ce_id = ?");
        $curso->execute([$ceId]);
        $cursoRow = $curso->fetch(PDO::FETCH_ASSOC);
        if (!$cursoRow || (int) $cursoRow['ce_estado'] !== 1) {
            echo json_encode(['ok' => false, 'msg' => 'Este curso o evento ya no está disponible']);
            exit;
        }

        $yaInscrito = $pdo->prepare("SELECT COUNT(*) FROM INSCRIPCION WHERE per_id = ? AND ce_id = ?");
        $yaInscrito->execute([$perId, $ceId]);
        if ((int) $yaInscrito->fetchColumn() > 0) {
            echo json_encode(['ok' => false, 'msg' => 'Ya estás inscrito en este curso o evento']);
            exit;
        }

        $costo = (float) $cursoRow['ce_costo_colegiado'];
        $fecha = date('Y-m-d H:i:s');

        $pdo->beginTransaction();
        try {
            $pdo->prepare("
                INSERT INTO INSCRIPCION (per_id, ce_id, ins_costo, ins_fecha, ins_estado)
                VALUES (?, ?, ?, ?, '1')
            ")->execute([$perId, $ceId, $costo, $fecha]);
            $insId = (int) $pdo->lastInsertId();

            if ($costo > 0) {
                $concepto = $pdo->query("SELECT conc_id FROM CONCEPTO_COBRO WHERE conc_codigo = 'ING-CUR-EVEN' LIMIT 1")->fetchColumn();
                if ($concepto) {
                    $pdo->prepare("
                        INSERT INTO DEUDA (per_id, conc_id, ins_id, deu_descripcion, deu_monto_original, deu_saldo, deu_fecha_generacion, deu_estado_deudor)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 1)
                    ")->execute([$perId, $concepto, $insId, $cursoRow['ce_nombre'], $costo, $costo, $fecha]);
                }
            }
            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }

        echo json_encode(['ok' => true, 'msg' => $costo > 0
            ? 'Inscripción registrada. Se generó una deuda de ' . number_format($costo, 2) . ' Soles visible en "mis pagos".'
            : 'Inscripción registrada correctamente.']);
        exit;
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'msg' => 'Error: ' . $e->getMessage()]);
        exit;
    }
}
// ====== FIN API ENDPOINT ======

// ¿La persona tiene deudas pendientes? (bloquea nuevas inscripciones)
$tieneDeuda = false;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM DEUDA WHERE per_id = ? AND deu_estado_deudor = 1");
    $stmt->execute([$perId]);
    $tieneDeuda = (int) $stmt->fetchColumn() > 0;
} catch (Exception $e) {
    error_log('Error al verificar deudas: ' . $e->getMessage());
}

// Cursos y eventos activos, con si la persona ya está inscrita
$cursos = [];
try {
    $stmt = $pdo->prepare("
        SELECT ce.ce_id, ce.ce_nombre, ce.ce_fecha_inicio, ce.ce_fecha_fin, ce.ce_costo_colegiado,
               ce.ce_horas, tce.tce_nombre, tce.tce_tipo,
               ins.ins_id AS inscrito
        FROM CURSO_EVENTO ce
        LEFT JOIN TIPO_CURSO_EVENTO tce ON tce.tce_id = ce.tce_id
        LEFT JOIN INSCRIPCION ins ON ins.ce_id = ce.ce_id AND ins.per_id = ?
        WHERE ce.ce_estado = 1
        ORDER BY ce.ce_fecha_inicio DESC
    ");
    $stmt->execute([$perId]);
    $cursos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log('Error al traer cursos/eventos: ' . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="es">
<?php include __DIR__ . '/../partials/colegiado_head.php'; ?>
<body class="flex">
    <?php include __DIR__ . '/../partials/colegiado_sidebar.php'; ?>

    <main class="flex-1 p-6 h-screen overflow-y-auto font-[400] text-[14px]">
        <div class="flex flex-col gap-5 w-full">

            <div class="bg-white rounded-[24px] p-5 shadow-react border border-slate-50">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                    <div>
                        <h1 class="m-0 text-[32px] font-[700] text-slate-900">Cursos y eventos</h1>
                        <p class="text-[14px] text-slate-500 mt-1 font-[400]">Revisa la oferta de capacitación del colegio e inscríbete.</p>
                    </div>
                </div>
            </div>

            <?php if ($tieneDeuda): ?>
                <div class="rounded-[17px] border px-6 py-6 flex flex-col sm:flex-row sm:items-center gap-5 bg-[#FEE2E2] border-[#EF4444] text-[#991B1B]">
                    <div class="w-12 h-12 rounded-[12px] border border-current/30 flex items-center justify-center text-[20px] shrink-0 text-[#EF4444]">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <div class="flex-1 leading-relaxed">
                        <div class="text-[15px] font-[800] mb-1.5">No está habilitado</div>
                        <p class="text-[13px] font-[600] opacity-90 m-0 text-justify">Tiene deudas pendientes. Debe ponerse al día con sus pagos para poder inscribirse a cursos y eventos. Si considera que esto es un error, puede ir al buzón de trámites.</p>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-3 shrink-0">
                        <a href="<?php echo BASE_PATH; ?>/portal-colegiado/pagos/index.php" class="!py-2.5 !px-5 text-[12px] font-[700] whitespace-nowrap text-center rounded-xl bg-[#ED1925] text-white hover:opacity-90 transition-opacity">Ir a mis pagos</a>
                        <a href="<?php echo BASE_PATH; ?>/portal-colegiado/tramites/index.php" class="!py-2.5 !px-5 text-[12px] font-[700] whitespace-nowrap text-center rounded-xl bg-white border border-[#EF4444] text-[#991B1B] hover:bg-red-50 transition-colors">Ir a buzón de trámites</a>
                    </div>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-[24px] p-5 shadow-react border border-slate-50">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-4">
                    <h2 class="text-[20px] font-bold text-slate-900 m-0">Oferta disponible</h2>
                    <div class="relative w-full md:w-auto">
                        <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="text" id="inputSearchCurso" placeholder="Buscar por nombre o tipo..."
                                class="w-full md:w-[260px] h-[40px] pl-11 pr-4 rounded-xl border border-slate-200 bg-slate-50 outline-none focus:border-[#ED1925] transition-all text-[14px] font-[400]">
                    </div>
                </div>

                <div class="overflow-auto max-h-[420px] rounded-xl border border-slate-100 relative">
                    <table class="w-full border-collapse min-w-[760px]">
                        <thead class="sticky top-0 z-20 shadow-[0_1px_0_0_#e2e8f0]">
                            <tr class="text-left bg-slate-50">
                                <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest">Curso / Evento</th>
                                <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest w-[130px]">Tipo</th>
                                <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest text-center w-[120px]">Fecha</th>
                                <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest w-[110px]">Costo S/</th>
                                <th class="sticky top-0 bg-slate-50 py-3 px-4 text-[11px] font-bold text-slate-400 uppercase tracking-widest text-center w-[150px]">Acción</th>
                            </tr>
                        </thead>
                        <tbody id="tableBodyCursos">
                            <?php if (empty($cursos)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-10 text-slate-400 text-sm italic">No hay cursos ni eventos disponibles por el momento.</td>
                                </tr>
                            <?php endif; ?>
                            <?php foreach ($cursos as $c):
                                $costo = (float) $c['ce_costo_colegiado'];
                                $inscrito = (bool) $c['inscrito'];
                            ?>
                                <tr class="row-curso border-b border-slate-50 hover:bg-slate-50/50 transition-colors bg-white">
                                    <td class="py-3 px-4 text-[14px] text-slate-900 font-[500]"><?php echo htmlspecialchars($c['ce_nombre']); ?></td>
                                    <td class="py-3 px-4 text-[13px] text-slate-500"><?php echo htmlspecialchars($c['tce_nombre'] ?? 'Sin tipo'); ?></td>
                                    <td class="py-3 px-4 text-[13px] text-center text-slate-500"><?php echo $c['ce_fecha_inicio'] ? date('d/m/Y', strtotime($c['ce_fecha_inicio'])) : '—'; ?></td>
                                    <td class="py-3 px-4 text-[14px] font-[700] text-slate-700"><?php echo $costo > 0 ? number_format($costo, 2) : 'Gratuito'; ?></td>
                                    <td class="py-3 px-4 text-center">
                                        <?php if ($inscrito): ?>
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-[800] uppercase tracking-wider bg-green-100 text-green-700">
                                                <i class="fa-solid fa-circle-check"></i> Inscrito
                                            </span>
                                        <?php elseif ($tieneDeuda): ?>
                                            <span class="text-[11px] text-slate-300 italic" title="Tienes deudas pendientes">Bloqueado por deuda</span>
                                        <?php else: ?>
                                            <button onclick="inscribirme(<?php echo (int) $c['ce_id']; ?>, '<?php echo htmlspecialchars($c['ce_nombre'], ENT_QUOTES); ?>', <?php echo $costo; ?>)"
                                                class="btn-primario !py-2 !px-4 text-[12px]">
                                                <i class="fa-solid fa-user-plus"></i> Inscribirme
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <script>
        const inputSearchCurso = document.getElementById('inputSearchCurso');
        const rowsCurso = document.querySelectorAll('.row-curso');
        inputSearchCurso.addEventListener('input', function () {
            const search = inputSearchCurso.value.toLowerCase();
            rowsCurso.forEach(row => {
                row.style.display = row.innerText.toLowerCase().includes(search) ? 'table-row' : 'none';
            });
        });

        async function inscribirme(ceId, nombre, costo) {
            const mensajeCosto = costo > 0 ? `Esto generará una deuda de S/ ${costo.toFixed(2)} en "Mis pagos".` : 'Este curso/evento es gratuito.';
            const confirmado = await cplConfirm(`¿Confirma su inscripción a "${nombre}"?\n${mensajeCosto}`, { titulo: 'Confirmar inscripción' });
            if (!confirmado) return;

            try {
                const res = await fetch('./?action=inscribirme', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ ce_id: ceId })
                });
                const json = await res.json();
                if (json.ok) {
                    await cplAlert(json.msg, { tipo: 'success', titulo: 'Inscripción registrada' });
                    location.reload();
                } else if (json.bloqueado_por_deuda) {
                    const ir = await cplConfirm(json.msg + '\n\n¿Desea ir al buzón de trámites ahora?', { titulo: 'No estás habilitado', tipo: 'warning', textoAceptar: 'Ir a trámites' });
                    if (ir) {
                        window.location.href = '<?php echo BASE_PATH; ?>/portal-colegiado/tramites/index.php';
                    }
                } else {
                    await cplAlert(json.msg, { tipo: 'error', titulo: 'No se pudo inscribir' });
                }
            } catch (e) {
                await cplAlert('Error al procesar la inscripción: ' + e.message, { tipo: 'error' });
            }
        }
    </script>
    <?php include __DIR__ . '/../partials/cpl_dialog.php'; ?>
</body>
</html>
