<?php
require_once __DIR__ . '/../config/basePath.php';
require_once __DIR__ . '/../core/funciones.php';
require_once __DIR__ . '/../core/db.php'; // Agregado para usar PDO

portal_start_session();

// Verificar que el usuario esté autenticado
if (!isset($_SESSION['user'])) {
    header('Location: ' . BASE_PATH . '/login.php');
    exit;
}

// Obtener la conexión PDO usando la función centralizada
$pdo = get_db_connection();

$user = $_SESSION['user'];
$pageTitle = 'Dashboard';
$currentSection = 'dashboard';
$perId = (int) ($user['per_id'] ?? 0);

// --- 0. CONDICIÓN / ALERTA REALES (mismo criterio que "Mi habilidad" y "Mis pagos") ---
$nombreEstadoBD = portal_lookup_name('estado_habilitacion', $user['esthab_id'] ?? null);
$estaHabilitado = $nombreEstadoBD && strtolower(trim($nombreEstadoBD)) === 'habilitado';

$totalDeudaPendiente = 0.0;
try {
    $stmtDeuda = $pdo->prepare('SELECT COALESCE(SUM(deu_saldo), 0) FROM DEUDA WHERE per_id = ? AND deu_estado_deudor = 1');
    $stmtDeuda->execute([$perId]);
    $totalDeudaPendiente = (float) $stmtDeuda->fetchColumn();
} catch (Exception $e) {
    $totalDeudaPendiente = 0.0;
}

$ultimoIngresoAnterior = $user['usu_ultimo_acceso_anterior'] ?? null;
$ultimoIngresoTexto = $ultimoIngresoAnterior ? date('d/m/Y H:i', strtotime($ultimoIngresoAnterior)) : 'Primer ingreso';

// --- 1. LÓGICA DE AVISOS (Base de datos) ---
try {
    $sqlAvisos = "SELECT avi_titulo, avi_mensaje, avi_tipo, avi_seccion, avi_fecha
                  FROM aviso_intranet
                  WHERE avi_estado = 1 AND (per_id IS NULL OR per_id = ?)
                  ORDER BY avi_fecha DESC
                  LIMIT 5";
    $stmtAvisos = $pdo->prepare($sqlAvisos);
    $stmtAvisos->execute([$perId]);
    $avisos = $stmtAvisos->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $avisos = [];
}
$meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];


// --- 2. LÓGICA DE ACCESOS FRECUENTES (Sesión) ---
$seccionesInfo = [
    'perfil' => ['icon' => 'fa-solid fa-id-badge', 'label' => 'Ver perfil', 'url' => 'perfil/index.php'],
    'ficha' => ['icon' => 'fa-regular fa-address-card', 'label' => 'Ficha Institucional', 'url' => 'ficha-institucional/index.php'],
    'habilidad' => ['icon' => 'fa-solid fa-id-card-clip', 'label' => 'Mi habilidad', 'url' => 'habilidad/index.php'],
    'eventos' => ['icon' => 'fa-solid fa-chalkboard-user', 'label' => 'Cursos y eventos', 'url' => 'eventos/index.php'],
    'pagos' => ['icon' => 'fa-solid fa-credit-card', 'label' => 'Mis pagos', 'url' => 'pagos/index.php'],
    'tramites' => ['icon' => 'fa-solid fa-file-invoice', 'label' => 'Ir a trámites', 'url' => 'tramites/index.php'],
    'correo' => ['icon' => 'fa-regular fa-envelope-open', 'label' => 'Correo institucional', 'url' => 'correo/index.php'],
    'soporte' => ['icon' => 'fa-regular fa-circle-question', 'label' => 'Soporte y ayuda', 'url' => 'soporte/index.php']
];

$accesosFrecuentes = [];
if (isset($_SESSION['accesos_frecuentes']) && !empty($_SESSION['accesos_frecuentes'])) {
    $conteos = $_SESSION['accesos_frecuentes'];
    arsort($conteos); // Ordenar de mayor a menor cantidad de visitas
    $topKeys = array_slice(array_keys($conteos), 0, 4); // Tomar solo los 4 primeros
    foreach ($topKeys as $key) {
        if (isset($seccionesInfo[$key])) {
            $accesosFrecuentes[] = $seccionesInfo[$key];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<?php include __DIR__ . '/partials/colegiado_head.php'; ?>
<body class="flex">
    <?php include __DIR__ . '/partials/colegiado_sidebar.php'; ?>

    <main class="flex-1 p-5 h-screen overflow-y-auto">
        <div class="flex flex-col gap-6 w-full">
            
            <div class="bg-white rounded-[30px] p-6 shadow-react">
                <div class="grid grid-cols-1 lg:grid-cols-[1.5fr_1fr_1fr] gap-5 items-center">

                    <div>
                        <div class="text-slate-500 uppercase font-bold tracking-[0.15em] text-[12px]">Portal del Colegio de Periodistas</div>
                        <h1 class="my-2 text-[34px] text-slate-900 font-[900] leading-tight">
                            ¡Hola, <?php echo htmlspecialchars($user['per_nombres']); ?>!
                        </h1>
                        <p class="m-0 text-slate-600 text-[15px]">Bienvenido a tu panel de gestión.</p>
                    </div>

                    <div class="cpl-divisor">
                        <div class="mb-2"><?php echo htmlspecialchars($user['col_nro_registro_cpp'] ?? 'N/A'); ?></span>
                        </div>
                        <div>
                            <span class="text-slate-500 text-[12px] block">Correo:</span>
                            <span class="font-bold text-slate-900"><?php echo htmlspecialchars($user['per_email'] ?? 'No registrado'); ?></span>
                            <span class="text-slate-500 text-[12px] block mt-2">Último ingreso:</span>
                            <span class="font-bold text-slate-900"><?php echo htmlspecialchars($ultimoIngresoTexto); ?></span>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3">
                        <div class="flex justify-between items-center <?php echo $estaHabilitado ? 'bg-[#10B981] border-[#059669]' : 'bg-[#ED1925] border-[#C41119]'; ?> px-6 py-3 rounded-full border text-white font-bold text-[14px] shadow-sm">
                            <span>Condición:</span><span><?php echo $estaHabilitado ? 'Habilitado' : 'No habilitado'; ?></span>
                        </div>
                        <?php if ($totalDeudaPendiente > 0): ?>
                            <a href="<?php echo BASE_PATH; ?>/portal-colegiado/pagos/index.php" class="flex justify-between items-center bg-[#ED1925] px-6 py-3 rounded-full border border-[#C41119] text-white font-bold text-[14px] shadow-sm no-underline hover:opacity-90 transition-opacity">
                                <span>Alerta:</span><span>Debe S/ <?php echo number_format($totalDeudaPendiente, 2); ?></span>
                            </a>
                        <?php else: ?>
                            <div class="flex justify-between items-center bg-[#10B981] px-6 py-3 rounded-full border border-[#059669] text-white font-bold text-[14px] shadow-sm">
                                <span>Alerta:</span><span>Al día</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-[1.2fr_0.8fr] gap-6">
                
                <!-- CAJA DE AVISOS -->
                <div class="bg-white rounded-[30px] p-6 shadow-react h-[370px] flex flex-col cpl-panel-alto">
                    <div class="flex justify-between items-center gap-3 mb-5">
                        <h2 class="text-[22px] font-bold text-slate-900">Avisos recientes</h2>
                        <div class="relative w-[200px]">
                            <i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                            <input type="text" id="searchInput" placeholder="Buscar..." 
                                   class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-[13px] outline-none focus:border-red-500 transition-all">
                        </div>
                    </div>
                    <div id="annContainer" class="overflow-y-auto flex-1 pr-2 space-y-4">
                        <?php if (empty($avisos)): ?>
                            <div class="text-center py-10 text-slate-400 text-sm italic">
                                No hay avisos recientes por el momento.
                            </div>
                        <?php else: ?>
                            <?php foreach ($avisos as $ann):
                                $ts = strtotime($ann['avi_fecha']);
                                $fechaFormat = date('d', $ts) . ' ' . $meses[(int)date('n', $ts) - 1] . '. ' . date('Y', $ts);
                                $destino = $seccionesInfo[$ann['avi_seccion']] ?? null;
                                $tag = $destino ? 'a' : 'div';
                            ?>
                            <<?php echo $tag; ?><?php echo $destino ? ' href="' . htmlspecialchars($destino['url']) . '"' : ''; ?> class="ann-card p-2 rounded-2xl border border-slate-100 bg-slate-50 transition-all-200 block no-underline text-inherit<?php echo $destino ? ' hover:bg-slate-100 hover:border-red-200 cursor-pointer' : ''; ?>">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="font-bold text-slate-900 text-[15px]"><?php echo htmlspecialchars($ann['avi_titulo']); ?></div>
                                    <?php if ($destino): ?>
                                        <i class="fa-solid fa-chevron-right text-slate-300 text-[12px] shrink-0"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="mt-1 text-slate-500 text-[12px]"><?php echo $fechaFormat; ?></div>
                            </<?php echo $tag; ?>>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        
                        <div id="noResults" class="hidden text-center py-10 text-slate-400 text-sm italic">
                            No se encontraron avisos que coincidan con la búsqueda.
                        </div>
                    </div>
                </div>

                <!-- CAJA DE ACCESOS FRECUENTES -->
                <div class="bg-white rounded-[30px] p-6 shadow-react h-[370px] flex flex-col cpl-panel-alto">
                    <h2 class="text-[22px] font-bold text-slate-900 mb-5">Accesos más frecuentes</h2>
                    <div class="overflow-y-auto flex-1 space-y-3 pr-2">
                        <?php if (empty($accesosFrecuentes)): ?>
                            <div class="text-center py-10 text-slate-400 text-sm italic">
                                Navega por el menú para registrar tus accesos frecuentes.
                            </div>
                        <?php else: ?>
                            <?php foreach ($accesosFrecuentes as $acceso): ?>
                            <a href="<?php echo $acceso['url']; ?>" class="flex items-center gap-4 p-4 border border-slate-200 rounded-2xl bg-slate-50 hover:bg-slate-100 hover:border-red-500 transition-all-200 no-underline text-slate-900 group">
                                <i class="<?php echo $acceso['icon']; ?> text-[#ED1925] text-2xl"></i>
                                <span class="font-extrabold text-[16px] group-hover:text-[#ED1925] transition-colors"><?php echo $acceso['label']; ?></span>
                            </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </div>
    </main>

    <script>
        document.getElementById('searchInput').addEventListener('input', function(e) {
            const term = e.target.value.toLowerCase();
            const cards = document.querySelectorAll('.ann-card');
            const noResults = document.getElementById('noResults');
            let hasVisible = false;

            cards.forEach(card => {
                const title = card.querySelector('div').innerText.toLowerCase();
                if(title.includes(term)) {
                    card.classList.remove('hidden');
                    hasVisible = true;
                } else {
                    card.classList.add('hidden');
                }
            });

            if(!hasVisible && term !== "") {
                noResults.classList.remove('hidden');
            } else {
                noResults.classList.add('hidden');
            }
        });
    </script>
</body>
</html>