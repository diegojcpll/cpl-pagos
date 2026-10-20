<?php
/**
 * constancia_pdf.php
 * ------------------------------------------------------------------
 * Genera y descarga la constancia en PDF de un trámite APROBADO.
 *
 *  - "Certificado de habilidad"  -> CONSTANCIA DE HABILIDAD.
 *       Se usa el PDF oficial (assets/pdfs/plantillas/constancia_habilidad.pdf)
 *       como plantilla y se estampan ENCIMA, en los espacios en blanco,
 *       los datos reales del colegiado (sin alterar el formato).
 *  - "Constancia de adeudo"      -> CONSTANCIA DE NO ADEUDO (dibujada con FPDF).
 *
 * Datos del colegiado en la constancia de habilidad:
 *   - Nombre completo            (línea "Que el (la) Lic. (a) ...")
 *   - Registro CPP               (línea "Con Registro nº. ...")
 *   - Día/mes y año de vencimiento de la habilidad ("... hasta el ... del ...")
 *   - Fecha de emisión/generación ("Chiclayo, ... de ... del ...")
 *   - Nº = cantidad de certificados de ese tipo emitidos en el año (en "nº. 0....")
 *
 * Uso: constancia_pdf.php?tra_id=123
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../core/funciones.php';
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../core/constancia_pdf_render.php';

$user  = portal_require_auth();
$pdo   = get_db_connection();
$usuId = (int) ($user['usu_id'] ?? 0);
$traId = (int) ($_GET['tra_id'] ?? 0);

/** Aborta con un mensaje plano (no se ha enviado ningún byte de PDF todavía). */
function abortar(int $code, string $msg): void
{
    http_response_code($code);
    header('Content-Type: text/plain; charset=utf-8');
    echo $msg;
    exit;
}

if ($traId <= 0) {
    abortar(400, 'Trámite no especificado.');
}

// 1) Traer el trámite + datos del colegiado. Sólo el dueño del trámite y
//    sólo si está Aprobado puede descargar su constancia.
try {
    $stmt = $pdo->prepare(
        "SELECT  t.tra_id,
                 t.tra_estado,
                 t.tra_descargas,
                 t.tra_fecha_creacion,
                 t.tra_fecha_actualizacion,
                 tt.tit_nombre,
                 tt.tit_numero_descargas,
                 p.per_nombres,
                 p.per_ape_paterno,
                 p.per_ape_materno,
                 p.per_razon_social,
                 c.col_id,
                 c.col_nro_registro_cpp,
                 c.col_fecha_vencimiento_habilidad
         FROM tramite t
         INNER JOIN tipo_tramite tt ON t.tra_tipo_tramite_id = tt.tit_id
         INNER JOIN usuario u        ON t.tra_usuario_id = u.usu_id
         INNER JOIN PERSONA p        ON u.per_id = p.per_id
         LEFT  JOIN COLEGIADO c      ON p.per_id = c.per_id
         WHERE t.tra_id = ? AND t.tra_usuario_id = ?
         LIMIT 1"
    );
    $stmt->execute([$traId, $usuId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    abortar(500, 'No se pudo generar la constancia.');
}

if (!$row) {
    abortar(404, 'Trámite no encontrado.');
}
if (strcasecmp((string) $row['tra_estado'], 'Aprobados') !== 0) {
    abortar(403, 'La constancia sólo está disponible para trámites aprobados.');
}

// Tipo de trámite que sí genera constancia (antes de contar la descarga).
if (constancia_pdf_tipo((string) $row['tit_nombre']) === null) {
    abortar(400, 'Este trámite no permite generar una constancia.');
}

$emision = (string) ($row['tra_fecha_actualizacion'] ?: ($row['tra_fecha_creacion'] ?: date('Y-m-d H:i:s')));
$correlativo = constancia_pdf_correlativo($pdo, (string) $row['tit_nombre'], $emision, $traId);

// Control de descargas: el máximo se configura por tipo (tipo_tramite.tit_numero_descargas)
// y se lleva la cuenta por trámite (tramite.tra_descargas). Si ya se agotó, no se entrega.
$maxDescargas = (int) ($row['tit_numero_descargas'] ?? 0);
$descargasUsadas = (int) ($row['tra_descargas'] ?? 0);
if ($maxDescargas > 0 && $descargasUsadas >= $maxDescargas) {
    abortar(403, 'Has alcanzado el número máximo de descargas permitidas para este documento (' . $maxDescargas . ').');
}
try {
    // Se preserva tra_fecha_actualizacion (tiene ON UPDATE CURRENT_TIMESTAMP) para
    // no alterar la fecha de emisión de la constancia al contar la descarga.
    $pdo->prepare(
        "UPDATE tramite
            SET tra_descargas = tra_descargas + 1,
                tra_fecha_actualizacion = tra_fecha_actualizacion
          WHERE tra_id = ?"
    )->execute([$traId]);
} catch (Throwable $e) {
    // Si el conteo falla, no impedimos la descarga al colegiado.
}

constancia_pdf_actualizar_habilidad($pdo, (int) ($row['col_id'] ?? 0), (string) $row['tit_nombre'], $emision);

constancia_pdf_emitir([
    'tit_nombre' => (string) $row['tit_nombre'],
    'per_nombres' => $row['per_nombres'],
    'per_ape_paterno' => $row['per_ape_paterno'],
    'per_ape_materno' => $row['per_ape_materno'],
    'per_razon_social' => $row['per_razon_social'],
    'col_nro_registro_cpp' => $row['col_nro_registro_cpp'],
    'col_fecha_vencimiento_habilidad' => $row['col_fecha_vencimiento_habilidad'],
    'emision' => $emision,
    'correlativo' => $correlativo,
]);
