<?php

// /portal-public/servicios_tramites/colegiatura_resubir.php
//
// Página a la que llega el postulante desde el correo de «documento observado». El enlace es de un solo uso,
// vence a los 15 días y permite volver a subir SOLO el requisito observado (no hay que repetir el trámite).
// El código del enlace no se guarda en la base: solo su hash (SHA-256).

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once dirname(__DIR__, 2) . '/config/basePath.php';
require_once dirname(__DIR__, 2) . '/core/db.php';
require_once dirname(__DIR__, 2) . '/core/lib/SubidaSegura.php';

$pdo = DB::connect();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$key_cat = 'servicios';
$key_sub = 'centro_tramites';
$key_page = 'colegiatura';

$maxBytesPorArchivo = SubidaSegura::MAX_BYTES_POR_DEFECTO;
$maxMBPorArchivo = (int) round($maxBytesPorArchivo / 1048576);
$esAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch');

/** Mensaje pensado para mostrárselo al postulante (el resto de errores se registra y se muestra uno genérico). */
final class ResubirAviso extends RuntimeException
{
}

function resubirJson(array $datos, int $codigo = 200): void
{
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/**
 * Busca el enlace y comprueba que se pueda usar. Devuelve [fila|null, mensaje de error].
 *
 * @return array{0:?array<string,mixed>,1:string}
 */
function resubirBuscarEnlace(PDO $pdo, string $token, bool $bloquear = false): array
{
    if (!preg_match('/^[0-9a-f]{64}$/', $token)) {
        return [null, 'El enlace no es válido.'];
    }

    $sql = 'SELECT r.res_id, r.tc_id, r.req_id, r.res_expira, r.res_usado_en,
                   tc.col_id, tc.tra_id, tc.per_nombres, tc.per_ape_paterno,
                   q.req_nombre_app, q.req_nombre_web, q.req_max_archivos, q.req_solo_imagen, q.req_foto_perfil
              FROM tramite_colegiatura_resubida r
              JOIN TRAMITE_COLEGIATURA tc ON tc.tc_id = r.tc_id
              JOIN REQUISITO q ON q.req_id = r.req_id
             WHERE r.res_token_hash = ? LIMIT 1' . ($bloquear ? ' FOR UPDATE' : '');
    $st = $pdo->prepare($sql);
    $st->execute([hash('sha256', $token)]);
    $fila = $st->fetch(PDO::FETCH_ASSOC);

    if (!$fila) {
        return [null, 'El enlace no es válido.'];
    }
    if ($fila['res_usado_en'] !== null) {
        return [null, 'Este enlace ya se usó o fue reemplazado por uno más reciente. Revisa tu correo: el último mensaje trae el enlace vigente.'];
    }
    if (strtotime((string) $fila['res_expira']) < time()) {
        return [null, 'Este enlace venció. Escribe al Colegio para que te envíen uno nuevo.'];
    }
    if ($fila['col_id'] !== null) {
        return [null, 'Tu solicitud ya fue procesada: no hace falta volver a subir este documento.'];
    }

    return [$fila, ''];
}

$token = (string) ($_GET['t'] ?? $_POST['t'] ?? '');
$enlace = null;
$errorEnlace = '';
$exito = false;

try {
    [$enlace, $errorEnlace] = resubirBuscarEnlace($pdo, $token);
} catch (Throwable $e) {
    error_log('[Colegiatura/reenvio] ' . $e->getMessage());
    $errorEnlace = 'El servicio se está actualizando. Inténtalo de nuevo en unos minutos.';
}

// ---------------------------------------------------------------- envío del archivo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $enlace !== null) {
    $reqId = (int) $enlace['req_id'];
    $max = max(1, (int) $enlace['req_max_archivos']);
    $archivos = SubidaSegura::listaDeArchivos('doc_' . $reqId);
    $mensajeError = '';
    $validos = [];

    if (!$archivos) {
        $mensajeError = 'Adjunta el documento.';
    } elseif (count($archivos) > $max) {
        $mensajeError = 'Adjunta como máximo ' . $max . ' archivo(s).';
    } else {
        foreach ($archivos as $a) {
            $etiqueta = SubidaSegura::nombreOriginalLimpio($a['name'], 60);
            if ($a['error'] !== UPLOAD_ERR_OK) {
                $mensajeError = $etiqueta . ': ' . SubidaSegura::mensajeError($a['error']);
                break;
            }
            $r = SubidaSegura::inspeccionar($a['tmp_name'], (int) $enlace['req_solo_imagen'] === 1, $maxBytesPorArchivo, (int) $enlace['req_foto_perfil'] === 1 ? 300 : 0);
            if (!$r['ok']) {
                $mensajeError = $etiqueta . ': ' . $r['error'];
                break;
            }
            $validos[] = ['tmp' => $a['tmp_name'], 'nombre' => $a['name']] + $r;
        }
    }

    if ($mensajeError === '') {
        $guardados = [];
        try {
            $pdo->beginTransaction();

            // Se vuelve a leer el enlace con bloqueo: si dos envíos llegan a la vez, solo uno pasa.
            [$fila, $errorUso] = resubirBuscarEnlace($pdo, $token, true);
            if ($fila === null) {
                throw new ResubirAviso($errorUso);
            }

            $tcId = (int) $fila['tc_id'];
            $carpeta = dirname(__DIR__, 2) . '/uploads/tramites';
            if (!SubidaSegura::prepararCarpeta($carpeta)) {
                throw new RuntimeException('No se pudo preparar la carpeta de documentos.');
            }

            // Lo anterior de este requisito queda como historial (vigente = 0) y lo nuevo pasa a «por revisar».
            $pdo->prepare('UPDATE tramite_colegiatura_documento SET tcd_vigente = 0 WHERE tc_id = ? AND req_id = ? AND tcd_vigente = 1')->execute([$tcId, $reqId]);

            $ins = $pdo->prepare("INSERT INTO tramite_colegiatura_documento
                (tc_id, req_id, tcd_ruta, tcd_nombre_original, tcd_mime, tcd_tamano, tcd_estado, tcd_origen)
                VALUES (?, ?, ?, ?, ?, ?, 'P', 'R')");

            foreach ($validos as $n => $v) {
                $nombre = SubidaSegura::nombreSeguro($tcId . '_' . $reqId . '_r' . ($n + 1), $v['ext']);
                if (!SubidaSegura::guardar($v['tmp'], $carpeta . '/' . $nombre)) {
                    throw new RuntimeException('No se pudo guardar el archivo.');
                }
                $guardados[] = $carpeta . '/' . $nombre;
                $ins->execute([$tcId, $reqId, 'uploads/tramites/' . $nombre, SubidaSegura::nombreOriginalLimpio($v['nombre']), $v['mime'], $v['tamano']]);
            }

            // Enlace de un solo uso.
            $pdo->prepare('UPDATE tramite_colegiatura_resubida SET res_usado_en = NOW() WHERE res_id = ?')->execute([(int) $fila['res_id']]);

            // rutas_pdf y tra_archivo_path (Trámites las lee) con los archivos vigentes.
            $rutas = $pdo->prepare('SELECT tcd_ruta FROM tramite_colegiatura_documento WHERE tc_id = ? AND tcd_vigente = 1 AND tcd_ruta IS NOT NULL ORDER BY req_id, tcd_id');
            $rutas->execute([$tcId]);
            $lista = array_map('strval', $rutas->fetchAll(PDO::FETCH_COLUMN));
            $pdo->prepare('UPDATE TRAMITE_COLEGIATURA SET rutas_pdf = ? WHERE tc_id = ?')->execute([implode(',', $lista), $tcId]);

            $cortas = '';
            foreach ($lista as $rutaRel) {
                $candidato = $cortas === '' ? $rutaRel : $cortas . ',' . $rutaRel;
                if (strlen($candidato) > 500) {
                    break;
                }
                $cortas = $candidato;
            }
            if ($fila['tra_id'] !== null) {
                $pdo->prepare('UPDATE tramite SET tra_archivo_path = ? WHERE tra_id = ?')->execute([$cortas !== '' ? $cortas : null, (int) $fila['tra_id']]);
            }

            // Queda constancia en el seguimiento del expediente.
            $pdo->prepare("INSERT INTO tramite_colegiatura_etapa (tc_id, tce_etapa, tce_estado_etapa, tce_responsable, tce_accion, tce_fecha_hora)
                VALUES (?, 'Mesa de Partes', 'En trámite', 'Portal publico', ?, NOW())")
                ->execute([$tcId, 'El postulante volvió a subir el documento observado: ' . $fila['req_nombre_app']]);

            $pdo->commit();
            $exito = true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            foreach ($guardados as $huerfano) {
                @unlink($huerfano);
            }
            error_log('[Colegiatura/reenvio] ' . $e->getMessage());
            $mensajeError = $e instanceof ResubirAviso
                ? $e->getMessage()
                : 'No se pudo guardar el documento por un problema del servidor. Inténtalo de nuevo en unos minutos.';
        }
    }

    if ($esAjax) {
        $exito ? resubirJson(['ok' => true]) : resubirJson(['ok' => false, 'error' => $mensajeError], 422);
    }
}

// Un envío con un enlace que no sirve (usado, vencido, inventado) recibe el motivo en JSON.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $enlace === null && $esAjax) {
    resubirJson(['ok' => false, 'error' => $errorEnlace !== '' ? $errorEnlace : 'El enlace no es válido.'], 422);
}

// ---------------------------------------------------------------- observación que se le muestra
$observacion = '';
if ($enlace !== null) {
    try {
        $o = $pdo->prepare("SELECT tcd_observacion FROM tramite_colegiatura_documento
            WHERE tc_id = ? AND req_id = ? AND tcd_vigente = 1 AND tcd_estado = 'O' AND tcd_observacion IS NOT NULL ORDER BY tcd_id DESC LIMIT 1");
        $o->execute([(int) $enlace['tc_id'], (int) $enlace['req_id']]);
        $observacion = (string) ($o->fetchColumn() ?: '');
    } catch (Throwable $e) {
        $observacion = '';
    }
}

$h = static fn(string $t): string => htmlspecialchars($t, ENT_QUOTES, 'UTF-8');
$aceptar = $enlace !== null && (int) $enlace['req_solo_imagen'] === 1 ? '.jpg,.jpeg,.png' : '.pdf,.jpg,.jpeg,.png';
?>
<!DOCTYPE html>
<html lang="es">

<?php
$pageTitle = 'Volver a subir un documento';
$pageDescription = 'Vuelve a subir el documento observado de tu solicitud de colegiatura.';
include dirname(__DIR__, 2) . '/includes/public/head.php';
?>

<body>
    <?php include dirname(__DIR__, 2) . '/includes/public/header.php'; ?>

    <main class="container mx-auto py-8 px-4 md:px-12 min-h-screen">
        <section class="max-w-2xl mx-auto">
            <h1 class="text-3xl font-bold mb-2">Volver a subir un documento</h1>

            <?php if ($enlace === null): ?>
                <div class="mt-6 rounded-[16px] border-2 border-amber-300 bg-amber-50 p-6 text-[14px] text-amber-900">
                    <p class="font-bold mb-1">No se puede usar este enlace</p>
                    <p><?= $h($errorEnlace) ?></p>
                </div>
            <?php elseif ($exito): ?>
                <div class="mt-6 rounded-[20px] border border-green-400 bg-[#EEF7F0] p-6 text-center">
                    <h2 class="text-green-600 font-bold text-xl mb-2">¡Documento recibido!</h2>
                    <p class="text-green-700 text-[14px]">Volvimos a registrar «<?= $h((string) $enlace['req_nombre_app']) ?>». El Colegio lo revisará y te avisará por correo.</p>
                </div>
            <?php else: ?>
                <p class="text-gray-600 mb-6">Hola <?= $h(trim($enlace['per_nombres'] . ' ' . $enlace['per_ape_paterno'])) ?>. Solo tienes que subir de nuevo el documento observado; el resto de tu solicitud no cambia.</p>

                <?php if ($observacion !== ''): ?>
                    <div class="mb-6 rounded-[12px] border-l-4 border-amber-400 bg-amber-50 p-4 text-[14px] text-amber-900">
                        <p class="font-bold mb-1">Qué debes corregir</p>
                        <p class="whitespace-pre-line"><?= $h($observacion) ?></p>
                    </div>
                <?php endif; ?>

                <div id="resubirExito" class="hidden mt-6 rounded-[20px] border border-green-400 bg-[#EEF7F0] p-6 text-center">
                    <h2 class="text-green-600 font-bold text-xl mb-2">¡Documento recibido!</h2>
                    <p class="text-green-700 text-[14px]">Volvimos a registrar «<?= $h((string) $enlace['req_nombre_app']) ?>». El Colegio lo revisará y te avisará por correo.</p>
                </div>

                <form id="formResubir" method="POST" enctype="multipart/form-data" novalidate class="bg-gray-100 border-2 border-gray-300 rounded-2xl p-6">
                    <input type="hidden" name="t" value="<?= $h($token) ?>">

                    <div class="doc-slot bg-white border border-gray-300 rounded-[14px] p-4 transition-colors"
                         data-req="<?= (int) $enlace['req_id'] ?>"
                         data-nombre="<?= $h((string) $enlace['req_nombre_app']) ?>"
                         data-max="<?= max(1, (int) $enlace['req_max_archivos']) ?>"
                         data-solo-imagen="<?= (int) $enlace['req_solo_imagen'] === 1 ? '1' : '0' ?>"
                         data-solo-peruanos="0" data-transitorio="0"
                         data-foto-perfil="<?= (int) $enlace['req_foto_perfil'] === 1 ? '1' : '0' ?>">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-[13px] font-bold text-black leading-snug"><?= $h((string) $enlace['req_nombre_app']) ?> <span class="text-red-600">*</span></p>
                                <?php if (trim((string) $enlace['req_nombre_web']) !== '' && trim((string) $enlace['req_nombre_web']) !== trim((string) $enlace['req_nombre_app'])): ?>
                                    <p class="text-[12px] text-gray-500 mt-1 leading-snug"><?= $h((string) $enlace['req_nombre_web']) ?></p>
                                <?php endif; ?>
                                <p class="text-[11px] text-gray-400 mt-1"><?= (int) $enlace['req_solo_imagen'] === 1 ? 'Solo imagen JPG o PNG' : 'PDF, JPG o PNG' ?>, de hasta <?= (int) $maxMBPorArchivo ?> MB<?= (int) $enlace['req_max_archivos'] > 1 ? ' · hasta ' . (int) $enlace['req_max_archivos'] . ' archivos' : '' ?></p>
                            </div>
                            <button type="button" class="doc-pick shrink-0 inline-flex items-center gap-1.5 rounded-[8px] border border-[#B90000] px-3 py-1.5 text-[12px] font-semibold text-[#B90000] hover:bg-[#B90000] hover:text-white transition-colors cursor-pointer">
                                <span class="doc-pick-texto">Seleccionar</span>
                            </button>
                        </div>
                        <input type="file" name="doc_<?= (int) $enlace['req_id'] ?>[]" class="doc-input hidden" accept="<?= $aceptar ?>"<?= (int) $enlace['req_max_archivos'] > 1 ? ' multiple' : '' ?>>
                        <ul class="doc-lista mt-3 space-y-2"></ul>
                        <p class="doc-error hidden mt-2 text-[12px] font-medium text-red-600" role="alert"></p>
                    </div>

                    <p id="resubirMensaje" class="hidden mt-4 text-[13px] font-medium text-red-600 whitespace-pre-line" role="alert"></p>

                    <button type="submit" id="btnResubir" class="mt-6 w-full rounded-[8px] bg-[#C90000] border border-[#C90000] py-3 text-[14px] font-bold text-white hover:bg-white hover:text-[#C90000] transition-colors cursor-pointer">
                        Enviar documento
                    </button>
                </form>
            <?php endif; ?>
        </section>
    </main>

    <?php include dirname(__DIR__, 2) . '/includes/public/footer.php'; ?>

    <?php if ($enlace !== null && !$exito): ?>
    <script src="<?= $basePath ?>/assets/js/colegiatura-documentos.js?v=<?= (int) @filemtime(dirname(__DIR__, 2) . '/assets/js/colegiatura-documentos.js') ?>"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var formulario = document.getElementById('formResubir');
            var boton = document.getElementById('btnResubir');
            var mensaje = document.getElementById('resubirMensaje');
            if (!formulario || !window.cplDocumentos) return;

            formulario.addEventListener('submit', function (e) {
                e.preventDefault();
                mensaje.classList.add('hidden');
                if (!window.cplDocumentos.validar()) return;

                window.cplDocumentos.enviar(formulario, {
                    cargando: function (si) { boton.disabled = si; boton.textContent = si ? 'Enviando…' : 'Enviar documento'; },
                    alError: function (texto) { mensaje.textContent = texto; mensaje.classList.remove('hidden'); },
                    alExito: function () {
                        formulario.classList.add('hidden');
                        var ok = document.getElementById('resubirExito');
                        if (ok) ok.classList.remove('hidden');
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                });
            });
        });
    </script>
    <?php endif; ?>
</body>
</html>
