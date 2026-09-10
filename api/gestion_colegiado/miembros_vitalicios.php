<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dependencias
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../../core/db.php';

/*
|--------------------------------------------------------------------------
| Configuración de la respuesta
|--------------------------------------------------------------------------
*/

header('Content-Type: application/json; charset=utf-8');

/*
|--------------------------------------------------------------------------
| Validar sesión administrativa
|--------------------------------------------------------------------------
*/

if (!isLoggedIn()) {
    http_response_code(401);

    echo json_encode(
        ['ok' => false, 'msg' => 'La sesión ha finalizado.', 'data' => []],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

$action = trim((string) ($_REQUEST['action'] ?? ''));

// La acción "exportar" valida el permiso por separado más abajo porque,
// a diferencia de las demás, no responde JSON sino un archivo CSV.
if (in_array($action, ['listar'], true) && !hasPermission('miembros_vitalicios', 'view')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para ver esta información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($action === 'actualizar' && !hasPermission('miembros_vitalicios', 'edit')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para editar el estado de los colegiados.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// ID de la categoría "Vitalicio" -- se resuelve por nombre en vez de
// asumir un id fijo, para no romper si alguna vez cambia el orden de
// inserción de CATEGORIA.
function idCategoriaVitalicio(PDO $pdo): ?int
{
    static $id = null;

    if ($id === null) {
        $stmt = $pdo->query("SELECT cat_id FROM categoria WHERE LOWER(cat_nombre) = 'vitalicio' LIMIT 1");
        $valor = $stmt->fetchColumn();
        $id = $valor !== false ? (int) $valor : 0;
    }

    return $id > 0 ? $id : null;
}

// Edad cumplida a partir de la fecha de nacimiento (null si no se conoce).
function calcularEdad(?string $fechaNacimiento): ?int
{
    if (!$fechaNacimiento) {
        return null;
    }

    try {
        $nacimiento = new DateTime($fechaNacimiento);
        $hoy = new DateTime('today');

        if ($nacimiento > $hoy) {
            return null;
        }

        return (int) $nacimiento->diff($hoy)->y;
    } catch (\Throwable $e) {
        return null;
    }
}

try {
    $pdo = DB::connect();

    switch ($action) {
        /*
        |----------------------------------------------------------------
        | GET: listar colegiados con su categoría/estado
        |----------------------------------------------------------------
        */

        case 'listar':
            $catVitalicioId = idCategoriaVitalicio($pdo);

            $sql = "
                SELECT
                    col.col_id,
                    col.per_id,
                    col.col_nro_registro_cpp,
                    col.col_fecha_registro,
                    col.cat_id,
                    cat.cat_nombre,
                    col.col_fecha_vitalicio,
                    col.col_resolucion_vitalicio,
                    p.per_nro_dociden,
                    p.per_ape_paterno,
                    p.per_ape_materno,
                    p.per_nombres,
                    p.per_email,
                    p.per_telefono,
                    p.per_celular,
                    p.per_fecha_nacimiento,
                    COALESCE(deuda_cuota.saldo, 0) AS deuda_cuota_ordinaria
                FROM colegiado col
                LEFT JOIN persona p ON p.per_id = col.per_id
                LEFT JOIN categoria cat ON cat.cat_id = col.cat_id
                LEFT JOIN (
                    SELECT d.per_id, SUM(d.deu_saldo) AS saldo
                    FROM deuda d
                    INNER JOIN concepto_cobro cc ON cc.conc_id = d.conc_id
                    WHERE cc.conc_codigo = 'COL-CUO-ORDI'
                    GROUP BY d.per_id
                ) deuda_cuota ON deuda_cuota.per_id = p.per_id
                ORDER BY p.per_ape_paterno ASC, p.per_ape_materno ASC, p.per_nombres ASC
            ";

            $filas = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

            $colegiados = [];

            foreach ($filas as $fila) {
                $nombreCompleto = trim(
                    (string) ($fila['per_nombres'] ?? '') . ' '
                    . (string) ($fila['per_ape_paterno'] ?? '') . ' '
                    . (string) ($fila['per_ape_materno'] ?? '')
                );

                $fechaNacimiento = $fila['per_fecha_nacimiento'] ?? null;
                $edad = calcularEdad($fechaNacimiento);
                $deudaCuota = (float) ($fila['deuda_cuota_ordinaria'] ?? 0);
                $alDia = $deudaCuota <= 0;
                $esVitalicio = $catVitalicioId !== null && (int) $fila['cat_id'] === $catVitalicioId;

                $colegiados[] = [
                    'id' => (int) $fila['col_id'],
                    'per_id' => (int) $fila['per_id'],
                    'dni' => trim((string) ($fila['per_nro_dociden'] ?? '')),
                    'nombre' => $nombreCompleto !== '' ? $nombreCompleto : '(Sin nombre registrado)',
                    'nro_registro_cpp' => trim((string) ($fila['col_nro_registro_cpp'] ?? '')),
                    'fecha_registro' => $fila['col_fecha_registro'] ?? null,
                    'email' => trim((string) ($fila['per_email'] ?? '')),
                    'telefono' => trim((string) ($fila['per_telefono'] ?? '')),
                    'celular' => trim((string) ($fila['per_celular'] ?? '')),
                    'fecha_nacimiento' => $fechaNacimiento,
                    'edad' => $edad,
                    'cat_id' => (int) $fila['cat_id'],
                    'categoria' => trim((string) ($fila['cat_nombre'] ?? 'Sin categoría')),
                    'es_vitalicio' => $esVitalicio,
                    'fecha_vitalicio' => $fila['col_fecha_vitalicio'] ?? null,
                    'resolucion_vitalicio' => trim((string) ($fila['col_resolucion_vitalicio'] ?? '')),
                    'deuda_cuota_ordinaria' => $deudaCuota,
                    'al_dia_cotizaciones' => $alDia,
                    // Cumple el requisito de edad del Art. 17 (70 años) --
                    // null si no se conoce la fecha de nacimiento, para que
                    // el frontend lo distinga de "no cumple".
                    'cumple_edad_vitalicio' => $edad === null ? null : $edad >= 70,
                ];
            }

            echo json_encode(
                ['ok' => true, 'msg' => 'Colegiados obtenidos correctamente.', 'data' => $colegiados, 'total' => count($colegiados)],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |----------------------------------------------------------------
        | POST: actualizar estado (categoría) de un colegiado
        |----------------------------------------------------------------
        */

        case 'actualizar':
            if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
                http_response_code(405);
                echo json_encode(['ok' => false, 'msg' => 'Método no permitido.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $inputJson = json_decode(file_get_contents('php://input'), true);
            $input = is_array($inputJson) ? $inputJson : $_POST;

            $colId = (int) ($input['col_id'] ?? 0);
            $catId = (int) ($input['cat_id'] ?? 0);
            $fechaNacimiento = trim((string) ($input['per_fecha_nacimiento'] ?? ''));
            $resolucion = trim((string) ($input['col_resolucion_vitalicio'] ?? ''));
            $fechaVitalicioInput = trim((string) ($input['col_fecha_vitalicio'] ?? ''));

            if ($colId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'El colegiado seleccionado no es válido.', 'errors' => ['col_id' => 'No se recibió un identificador válido.']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            if ($catId <= 0) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'Selecciona un estado (categoría) válido.', 'errors' => ['cat_id' => 'Selecciona una categoría.']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            // El colegiado debe existir.
            $stmtColegiado = $pdo->prepare('SELECT col_id, per_id FROM colegiado WHERE col_id = ? LIMIT 1');
            $stmtColegiado->execute([$colId]);
            $colegiado = $stmtColegiado->fetch(PDO::FETCH_ASSOC);

            if (!$colegiado) {
                http_response_code(404);
                echo json_encode(['ok' => false, 'msg' => 'El colegiado no fue encontrado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            // La categoría debe existir.
            $stmtCategoria = $pdo->prepare('SELECT cat_id, cat_nombre FROM categoria WHERE cat_id = ? LIMIT 1');
            $stmtCategoria->execute([$catId]);
            $categoria = $stmtCategoria->fetch(PDO::FETCH_ASSOC);

            if (!$categoria) {
                http_response_code(422);
                echo json_encode(['ok' => false, 'msg' => 'La categoría seleccionada no existe.', 'errors' => ['cat_id' => 'Selecciona una categoría válida.']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            // Validar formato de fecha de nacimiento, si se envió.
            $fechaNacimientoSql = null;

            if ($fechaNacimiento !== '') {
                $fecha = DateTime::createFromFormat('Y-m-d', $fechaNacimiento);

                if (!$fecha || $fecha->format('Y-m-d') !== $fechaNacimiento) {
                    http_response_code(422);
                    echo json_encode(['ok' => false, 'msg' => 'La fecha de nacimiento no es válida.', 'errors' => ['per_fecha_nacimiento' => 'Usa el formato AAAA-MM-DD.']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;
                }

                if ($fecha > new DateTime('today')) {
                    http_response_code(422);
                    echo json_encode(['ok' => false, 'msg' => 'La fecha de nacimiento no puede ser futura.', 'errors' => ['per_fecha_nacimiento' => 'Revisa la fecha ingresada.']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;
                }

                $fechaNacimientoSql = $fechaNacimiento;
            }

            $catVitalicioId = idCategoriaVitalicio($pdo);
            $seEstaAsignandoVitalicio = $catVitalicioId !== null && $catId === $catVitalicioId;

            $fechaVitalicioSql = null;
            $resolucionSql = null;

            // Art. 17 del Estatuto: 70 años + al día en cotizaciones +
            // resolución del Consejo Directivo que lo acredite.
            if ($seEstaAsignandoVitalicio) {
                $edad = calcularEdad($fechaNacimientoSql);

                if ($edad === null) {
                    http_response_code(422);
                    echo json_encode(['ok' => false, 'msg' => 'Para acreditar la condición de Miembro Vitalicio se necesita la fecha de nacimiento del colegiado (Art. 17: requiere 70 años cumplidos).', 'errors' => ['per_fecha_nacimiento' => 'Ingresa la fecha de nacimiento.']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;
                }

                if ($edad < 70) {
                    http_response_code(422);
                    echo json_encode(['ok' => false, 'msg' => "El colegiado tiene {$edad} años. El Art. 17 del Estatuto exige 70 años cumplidos para la condición de Miembro Vitalicio.", 'errors' => ['per_fecha_nacimiento' => 'No cumple el requisito de edad.']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;
                }

                $stmtDeuda = $pdo->prepare("
                    SELECT COALESCE(SUM(d.deu_saldo), 0)
                    FROM deuda d
                    INNER JOIN concepto_cobro cc ON cc.conc_id = d.conc_id
                    WHERE cc.conc_codigo = 'COL-CUO-ORDI' AND d.per_id = ?
                ");
                $stmtDeuda->execute([(int) $colegiado['per_id']]);
                $deudaCuota = (float) $stmtDeuda->fetchColumn();

                if ($deudaCuota > 0) {
                    http_response_code(422);
                    echo json_encode(['ok' => false, 'msg' => 'El colegiado tiene cuotas ordinarias pendientes. El Art. 17 exige estar al día en las cotizaciones para acceder a la condición de Miembro Vitalicio.', 'errors' => ['cat_id' => 'No está al día en sus cotizaciones.']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;
                }

                if ($resolucion === '') {
                    http_response_code(422);
                    echo json_encode(['ok' => false, 'msg' => 'Ingresa el número de la resolución del Consejo Directivo que acredita al colegiado como Miembro Vitalicio (Art. 17).', 'errors' => ['col_resolucion_vitalicio' => 'La resolución es obligatoria para acreditar la condición.']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    break;
                }

                $resolucionSql = $resolucion;
                $fechaVitalicioSql = $fechaVitalicioInput !== '' ? $fechaVitalicioInput : (new DateTime('today'))->format('Y-m-d');
            }

            // Actualizar la persona (fecha de nacimiento) y el colegiado
            // (categoría, y si corresponde, la acreditación de vitalicio)
            // en una sola transacción.
            $pdo->beginTransaction();

            try {
                if ($fechaNacimientoSql !== null) {
                    $stmtPersona = $pdo->prepare('UPDATE persona SET per_fecha_nacimiento = ? WHERE per_id = ?');
                    $stmtPersona->execute([$fechaNacimientoSql, (int) $colegiado['per_id']]);
                }

                if ($seEstaAsignandoVitalicio) {
                    $stmtColegiadoUpdate = $pdo->prepare('
                        UPDATE colegiado
                        SET cat_id = ?, col_fecha_vitalicio = ?, col_resolucion_vitalicio = ?
                        WHERE col_id = ?
                    ');
                    $stmtColegiadoUpdate->execute([$catId, $fechaVitalicioSql, $resolucionSql, $colId]);
                } else {
                    // Al cambiar a otra categoría se conserva el historial
                    // de fecha/resolución de vitalicio, si alguna vez la tuvo.
                    $stmtColegiadoUpdate = $pdo->prepare('UPDATE colegiado SET cat_id = ? WHERE col_id = ?');
                    $stmtColegiadoUpdate->execute([$catId, $colId]);
                }

                $pdo->commit();
            } catch (\Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }

            echo json_encode(
                [
                    'ok' => true,
                    'msg' => $seEstaAsignandoVitalicio
                        ? 'Colegiado acreditado como Miembro Vitalicio correctamente.'
                        : 'Estado del colegiado actualizado correctamente.',
                    'data' => ['id' => $colId, 'cat_id' => $catId, 'categoria' => $categoria['cat_nombre']],
                ],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );

            break;

        /*
        |----------------------------------------------------------------
        | GET: exportar a CSV (respeta los filtros de la vista actual)
        |----------------------------------------------------------------
        */

        case 'exportar':
            if (!hasPermission('miembros_vitalicios', 'export')) {
                http_response_code(403);
                echo json_encode(['ok' => false, 'msg' => 'No tienes permisos para exportar esta información.'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                break;
            }

            $busqueda = trim((string) ($_GET['q'] ?? ''));
            $estadoFiltro = trim((string) ($_GET['estado'] ?? ''));

            $where = ['1=1'];
            $params = [];

            if ($busqueda !== '') {
                $where[] = "(p.per_nombres LIKE ? OR p.per_ape_paterno LIKE ? OR p.per_ape_materno LIKE ? OR p.per_nro_dociden LIKE ?)";
                array_push($params, "%{$busqueda}%", "%{$busqueda}%", "%{$busqueda}%", "%{$busqueda}%");
            }

            if ($estadoFiltro !== '') {
                $where[] = 'col.cat_id = ?';
                $params[] = (int) $estadoFiltro;
            }

            $sql = '
                SELECT
                    p.per_nro_dociden,
                    p.per_nombres,
                    p.per_ape_paterno,
                    p.per_ape_materno,
                    cat.cat_nombre,
                    p.per_fecha_nacimiento,
                    p.per_email,
                    p.per_celular,
                    col.col_fecha_vitalicio,
                    col.col_resolucion_vitalicio
                FROM colegiado col
                LEFT JOIN persona p ON p.per_id = col.per_id
                LEFT JOIN categoria cat ON cat.cat_id = col.cat_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY p.per_ape_paterno ASC, p.per_ape_materno ASC, p.per_nombres ASC
            ';

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=miembros_vitalicios_' . date('dmY') . '.csv');

            $output = fopen('php://output', 'w');
            fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($output, ['DNI/Doc.', 'Nombres', 'Apellido Paterno', 'Apellido Materno', 'Estado', 'Fecha de nacimiento', 'Email', 'Celular', 'Fecha vitalicio', 'Resolución']);

            foreach ($filas as $fila) {
                fputcsv($output, [
                    $fila['per_nro_dociden'],
                    $fila['per_nombres'],
                    $fila['per_ape_paterno'],
                    $fila['per_ape_materno'],
                    $fila['cat_nombre'],
                    $fila['per_fecha_nacimiento'],
                    $fila['per_email'],
                    $fila['per_celular'],
                    $fila['col_fecha_vitalicio'],
                    $fila['col_resolucion_vitalicio'],
                ]);
            }

            fclose($output);
            exit;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
} catch (PDOException $error) {
    error_log('Error de base de datos en Miembros Vitalicios: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'No se pudo consultar la información.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (\Throwable $error) {
    error_log('Error inesperado en Miembros Vitalicios: ' . $error->getMessage());

    http_response_code(500);

    echo json_encode(['ok' => false, 'msg' => 'Ocurrió un error inesperado.', 'data' => []], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
