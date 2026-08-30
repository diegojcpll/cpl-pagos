<?php
require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../core/db.php'; // Agregamos la conexión PDO
require_once __DIR__ . '/../../core/funciones.php';

$userSession = portal_require_auth();

// Obtener conexión PDO centralizada
$pdo = get_db_connection();
$pageTitle = 'Ficha Institucional';
$currentSection = 'ficha';

$per_id = $userSession['per_id'] ?? null;
$data = [];

// Extracción de datos reales desde la Base de Datos
if ($per_id) {
    try {
        $sql = "SELECT c.col_id, c.col_nro_registro_cpp, c.col_seguro, c.col_fecha_registro,
                       p.per_email, p.per_nro_dociden,
                       ga.ga_nombre,
                       sl.sl_nombre,
                       eh.esthab_nombre,
                       cat.cat_nombre,
                       a.aseg_nombre
                FROM PERSONA p
                LEFT JOIN COLEGIADO c ON p.per_id = c.per_id
                LEFT JOIN GRADO_ACADEMICO ga ON c.ga_id = ga.ga_id
                LEFT JOIN SITUACION_LABORAL sl ON c.sl_id = sl.sl_id
                LEFT JOIN ESTADO_HABILITACION eh ON c.esthab_id = eh.esthab_id
                LEFT JOIN CATEGORIA cat ON c.cat_id = cat.cat_id
                LEFT JOIN ASEGURADORA a ON c.aseg_id = a.aseg_id
                WHERE p.per_id = :per_id LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':per_id' => $per_id]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log('ficha-institucional error: ' . $e->getMessage());
    }
}

if (!$data) {
    $data = [];
}

// Datos institucionales reales (COLEGIADO + lookups)
$emailInstitucional = $data['per_email'] ?? '';
if ($emailInstitucional === '') {
    $dni = preg_replace('/\D+/', '', (string)($data['per_nro_dociden'] ?? ''));
    $emailInstitucional = $dni !== '' ? ($dni . '@cpl.org.pe') : 'No registrado';
}

// Se agregaron los datos institucionales extraídos de la BD
$fichaRows = [
    ['campo' => 'ID interno', 'valor' => isset($data['col_id']) ? ('#' . htmlspecialchars((string)$data['col_id'])) : 'N/A'],
    ['campo' => 'Registro CPP', 'valor' => htmlspecialchars((string)($data['col_nro_registro_cpp'] ?? 'N/A'))],
    ['campo' => 'Correo institucional', 'valor' => htmlspecialchars((string)$emailInstitucional)],
    ['campo' => 'Categoría', 'valor' => htmlspecialchars((string)($data['cat_nombre'] ?? 'No registrado'))],
    ['campo' => 'Grado académico', 'valor' => htmlspecialchars((string)($data['ga_nombre'] ?? 'No registrado'))],
    ['campo' => 'Situación laboral', 'valor' => htmlspecialchars((string)($data['sl_nombre'] ?? 'No registrado'))],
    ['campo' => 'Seguro', 'valor' => htmlspecialchars((string)($data['col_seguro'] ?? 'No registrado'))],
    ['campo' => 'Aseguradora', 'valor' => htmlspecialchars((string)($data['aseg_nombre'] ?? 'No registrado'))],
    ['campo' => 'Fecha de colegiatura', 'valor' => !empty($data['col_fecha_registro']) ? htmlspecialchars(date('d/m/Y', strtotime((string)$data['col_fecha_registro']))) : 'No registrado'],
    ['campo' => 'Estado de habilidad', 'valor' => htmlspecialchars((string)($data['esthab_nombre'] ?? 'No registrado'))],
];
?>
<!DOCTYPE html>
<html lang="es">
<?php include __DIR__ . '/../partials/colegiado_head.php'; ?>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<body class="flex">
    <?php include __DIR__ . '/../partials/colegiado_sidebar.php'; ?>

    <main class="flex-1 p-8 h-screen overflow-y-auto">
        <div class="flex flex-col gap-6 w-full">
            
            <div class="bg-gradient-to-r from-white to-slate-50 rounded-[24px] p-8 shadow-react">
                <h1 class="m-0 text-[32px] text-black font-bold">Ficha institucional</h1>
                <p class="mt-2 text-[14px] text-slate-500">
                    Información institucional del colegiado.
                </p>
            </div>

            <div class="bg-white rounded-[24px] p-8 shadow-react">
                <h3 class="border-l-4 border-[#ED1925] pl-3 mb-6 text-[20px] font-semibold text-slate-900">
                    Datos institucionales
                </h3>
                <div class="tabla-responsive">
                    <!-- SE REDUJO EL border-spacing-y DE 3 A 1.5 -->
                    <table class="w-full border-separate border-spacing-y-1.5 min-w-[460px]">
                        <thead>
                            <tr>
                                <th class="text-left text-[13px] font-bold text-slate-500 uppercase tracking-wide px-4 pb-2">Campo</th>
                                <th class="text-left text-[13px] font-bold text-slate-500 uppercase tracking-wide px-4 pb-2">Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($fichaRows as $row): ?>
                                <tr>
                                    <!-- SE REDUJO EL py DE 4 A 2.5 -->
                                    <td class="bg-slate-50 text-[14px] text-slate-700 font-semibold px-4 py-2.5 rounded-l-xl border border-slate-100 border-r-0">
                                        <?php echo $row['campo']; ?>
                                    </td>
                                    <td class="bg-white text-[14px] text-slate-900 font-medium px-4 py-2.5 rounded-r-xl border border-slate-200">
                                        <?php echo $row['valor']; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>
</body>
</html>