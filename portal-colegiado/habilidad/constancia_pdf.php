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
require_once __DIR__ . '/../../core/lib/fpdf/fpdf.php';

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

/** Convierte UTF-8 -> ISO-8859-1 (las fuentes core de FPDF usan latin1). */
function t(string $s): string
{
    return iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $s) ?: $s;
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

// Tipo de documento a emitir según el tipo de trámite.
$titNombreLower = mb_strtolower((string) $row['tit_nombre'], 'UTF-8');
if (strpos($titNombreLower, 'adeudo') !== false) {
    $docTipo = 'no_adeudo';
} elseif (strpos($titNombreLower, 'habilidad') !== false || strpos($titNombreLower, 'certificado') !== false) {
    $docTipo = 'habilidad';
} else {
    abortar(400, 'Este trámite no permite generar una constancia.');
}
$docTitulo = $docTipo === 'no_adeudo' ? 'CONSTANCIA DE NO ADEUDO' : 'CONSTANCIA DE HABILIDAD';
$docMeta   = $docTipo === 'no_adeudo' ? 'Constancia de No Adeudo' : 'Constancia de Habilidad';

// 2) Preparar los datos a imprimir ---------------------------------
$months = [
    1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
    5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
    9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
];

// Nombre completo del colegiado
$nombre = trim(
    ($row['per_nombres'] ?? '') . ' ' .
    ($row['per_ape_paterno'] ?? '') . ' ' .
    ($row['per_ape_materno'] ?? '')
);
if ($nombre === '') {
    $nombre = trim((string) ($row['per_razon_social'] ?? ''));
}
if ($nombre === '') {
    $nombre = 'Colegiado(a)';
}

$registroCpp = trim((string) ($row['col_nro_registro_cpp'] ?? '')) ?: '—';

// Fecha de emisión / generación del documento = fecha de aprobación del trámite
$emisionRaw = $row['tra_fecha_actualizacion'] ?: ($row['tra_fecha_creacion'] ?: date('Y-m-d H:i:s'));
$emisionTs  = strtotime((string) $emisionRaw) ?: time();
$emiDia     = date('d', $emisionTs);
$emiMes     = $months[(int) date('n', $emisionTs)] ?? '';
$emiAnio    = date('Y', $emisionTs);

// Fecha de vencimiento de la habilidad (vacío si no hay registro)
$vencRaw = $row['col_fecha_vencimiento_habilidad'] ?? null;
if (!empty($vencRaw) && ($vencTs = strtotime((string) $vencRaw)) !== false) {
    $vencDia  = date('d', $vencTs);
    $vencMes  = $months[(int) date('n', $vencTs)] ?? '';
    $vencAnio = date('Y', $vencTs);
} else {
    $vencDia = $vencMes = $vencAnio = '';
}

// 3) Número correlativo del año: cantidad de certificados de este tipo
//    APROBADOS durante el mismo año (hasta este trámite inclusive).
$correlativo = 1;
try {
    $stmtNum = $pdo->prepare(
        "SELECT COUNT(*) AS total
         FROM tramite t
         INNER JOIN tipo_tramite tt ON t.tra_tipo_tramite_id = tt.tit_id
         WHERE t.tra_estado = 'Aprobados'
           AND tt.tit_nombre = ?
           AND YEAR(COALESCE(t.tra_fecha_actualizacion, t.tra_fecha_creacion)) = ?
           AND t.tra_id <= ?"
    );
    $stmtNum->execute([$row['tit_nombre'], $emiAnio, $traId]);
    $correlativo = max(1, (int) ($stmtNum->fetch(PDO::FETCH_ASSOC)['total'] ?? 1));
} catch (Throwable $e) {
    $correlativo = 1;
}
$numeroStr = str_pad((string) $correlativo, 4, '0', STR_PAD_LEFT); // estilo "0007"

// Nombre del archivo de descarga
$slug = trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', $nombre), '_');
$prefijo = $docTipo === 'no_adeudo' ? 'Constancia_NoAdeudo_' : 'Constancia_Habilidad_';
$nombreArchivo = $prefijo . ($registroCpp !== '—' ? $registroCpp . '_' : '') . $slug . '_' . $emiAnio . '.pdf';

$plantillaHabilidad = (defined('BASE_DIR') ? BASE_DIR : __DIR__ . '/../..') . '/assets/pdfs/plantillas/constancia_habilidad.pdf';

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

// ==================================================================
// 4-A) CONSTANCIA DE HABILIDAD: se rellena el PDF oficial (plantilla)
// ==================================================================
if ($docTipo === 'habilidad' && is_file($plantillaHabilidad)) {
    require_once __DIR__ . '/../../core/lib/fpdi/src/autoload.php';

    // FPDI + un método para escribir texto condensado horizontalmente (Tz),
    // útil cuando el dato es más largo que el espacio en blanco del formato.
    if (!class_exists('FpdiConstancia')) {
        class FpdiConstancia extends \setasign\Fpdi\Fpdi
        {
            /** Escribe $txt con la línea base en (x,y) escalado al $scale % horizontal. */
            public function TextScaled(float $x, float $y, string $txt, float $scale): void
            {
                if ($txt === '') {
                    return;
                }
                $s = sprintf(
                    'q %s BT %.2F Tz %.2F %.2F Td (%s) Tj ET Q',
                    $this->ColorFlag ? $this->TextColor : '',
                    $scale,
                    $x * $this->k,
                    ($this->h - $y) * $this->k,
                    $this->_escape($txt)
                );
                $this->_out($s);
            }
        }
    }

    // Campos del PDF hecho en Word. Cada espacio se marcó con un placeholder
    // [CAMPO]; aquí se tapa el placeholder y se escribe el dato encima, al
    // mismo tamaño que el texto del documento.  (coords en mm; y = línea base)
    // Cada espacio se marcó en Word con un placeholder [CAMPO]. Aquí se tapa
    // (x0..x1 = zona exacta del placeholder, con sus corchetes) y se escribe el
    // dato CENTRADO dentro de esa zona, al mismo tamaño que el texto del documento.
    // [x0, x1, línea_base, fs, x_límite, valor]   (coords en mm; y = línea base)
    $venDiaMes = ($vencDia !== '') ? ($vencDia . ' de ' . $vencMes) : '';
    $campos = [
        [173.8, 183.3,  91.9, 17.5, 190.0, $numeroStr],   // [N]
        [ 61.6, 104.8, 134.4, 10.0, 194.0, $nombre],      // [NOMBRE_COMPLETO]
        [ 57.6,  77.5, 142.8,  9.6,  78.5, $registroCpp], // [REG_CPP]  (antes de "es miembro")
        [ 84.9, 123.0, 150.3,  9.6, 122.5, $venDiaMes],   // [MES_VENCIMIENTO] = día de mes (antes de "del")
        [130.1, 169.2, 150.3,  9.6, 190.0, $vencAnio],    // [ANIO_VENCIMIENTO]
        [109.7, 127.4, 194.1, 10.0, 127.0, $emiDia],      // [DIA_EMI]  (antes de "de")
        [133.9, 153.6, 194.1, 10.0, 153.0, $emiMes],      // [MES_EMI]  (antes de "del")
        [161.0, 181.8, 194.1, 10.0, 190.0, $emiAnio],     // [ANIO_EMI]
    ];

    try {
        $pdf = new FpdiConstancia('P', 'mm', 'A4');
        $pdf->setSourceFile($plantillaHabilidad);
        $tpl = $pdf->importPage(1);
        $pdf->AddPage();
        $pdf->useTemplate($tpl, 0, 0, 210, 297);

        // 1) Tapar con blanco los placeholders [CAMPO] (con un pequeño margen
        //    para asegurar que no asomen los corchetes).
        $pdf->SetFillColor(255, 255, 255);
        foreach ($campos as $c) {
            [$x0, $x1, $by, $fs] = $c;
            // Margen izquierdo (0.8) para cubrir el "["; margen derecho mínimo
            // (0.2) para cubrir el "]" sin rozar la palabra fija siguiente ("del").
            $pdf->Rect($x0 - 0.8, $by - $fs * 0.34 - 0.5, ($x1 - $x0) + 1.0, $fs * 0.50 + 1.0, 'F');
        }

        // 2) Escribir los datos CENTRADOS dentro de cada espacio, al tamaño del
        //    documento. Si un dato no cabe antes del texto fijo siguiente, se
        //    condensa lo justo (caso del registro CPP "014 - 999").
        $pdf->SetTextColor(0, 0, 0);
        foreach ($campos as $c) {
            [$x0, $x1, $by, $fs, $xlim, $val] = $c;
            if ($val === '') {
                continue;
            }
            $pdf->SetFont('Arial', '', $fs);
            $ancho = $pdf->GetStringWidth(t($val));
            $scale = 100.0;
            $disp  = $xlim - $x0;                 // espacio hasta el texto fijo siguiente
            if ($ancho > $disp && $ancho > 0) {
                $scale = max(40.0, $disp / $ancho * 100.0);
                $ancho = $ancho * $scale / 100.0;
            }
            // Centrar dentro de la zona del placeholder [x0..x1]. Si el dato no
            // cabe en la zona pero el hueco hasta el texto fijo siguiente es
            // pequeño, se centra en ese hueco; si el hueco es grande (p.ej. el
            // nombre al final del renglón), se alinea a la izquierda.
            $regR = $x1;
            if ($ancho > ($x1 - $x0) && ($xlim - $x0) <= 30.0) {
                $regR = $xlim;
            }
            $startX = $x0 + (($regR - $x0) - $ancho) / 2;
            if ($startX < $x0) {
                $startX = $x0;
            }
            if ($scale >= 99.9) {
                $pdf->Text($startX, $by, t($val));
            } else {
                $pdf->TextScaled($startX, $by, t($val), $scale);
            }
        }

        $pdf->Output('D', $nombreArchivo);
        exit;
    } catch (Throwable $e) {
        // Si por algún motivo falla el llenado de la plantilla, caemos al
        // dibujo propio de abajo para no dejar al colegiado sin documento.
    }
}

// ==================================================================
// 4-B) Constancia dibujada con FPDF (NO ADEUDO, y respaldo de habilidad)
// ==================================================================
class ConstanciaPDF extends FPDF
{
    /** Rectángulo con esquinas redondeadas (receta estándar de FPDF). */
    public function RoundedRect($x, $y, $w, $h, $r, $style = 'D'): void
    {
        $k  = $this->k;
        $hp = $this->h;
        $op = ($style === 'F') ? 'f' : (($style === 'FD' || $style === 'DF') ? 'B' : 'S');
        $MyArc = 4 / 3 * (sqrt(2) - 1);

        $this->_out(sprintf('%.2F %.2F m', ($x + $r) * $k, ($hp - $y) * $k));
        $xc = $x + $w - $r;
        $yc = $y + $r;
        $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - $y) * $k));
        $this->_Arc($xc + $r * $MyArc, $yc - $r, $xc + $r, $yc - $r * $MyArc, $xc + $r, $yc);
        $xc = $x + $w - $r;
        $yc = $y + $h - $r;
        $this->_out(sprintf('%.2F %.2F l', ($x + $w) * $k, ($hp - $yc) * $k));
        $this->_Arc($xc + $r, $yc + $r * $MyArc, $xc + $r * $MyArc, $yc + $r, $xc, $yc + $r);
        $xc = $x + $r;
        $yc = $y + $h - $r;
        $this->_out(sprintf('%.2F %.2F l', $xc * $k, ($hp - ($y + $h)) * $k));
        $this->_Arc($xc - $r * $MyArc, $yc + $r, $xc - $r, $yc + $r * $MyArc, $xc - $r, $yc);
        $xc = $x + $r;
        $yc = $y + $r;
        $this->_out(sprintf('%.2F %.2F l', $x * $k, ($hp - $yc) * $k));
        $this->_Arc($xc - $r, $yc - $r * $MyArc, $xc - $r * $MyArc, $yc - $r, $xc, $yc - $r);
        $this->_out($op);
    }

    protected function _Arc($x1, $y1, $x2, $y2, $x3, $y3): void
    {
        $h = $this->h;
        $this->_out(sprintf(
            '%.2F %.2F %.2F %.2F %.2F %.2F c',
            $x1 * $this->k, ($h - $y1) * $this->k,
            $x2 * $this->k, ($h - $y2) * $this->k,
            $x3 * $this->k, ($h - $y3) * $this->k
        ));
    }
}

$logoPath = (defined('BASE_DIR') ? BASE_DIR : __DIR__ . '/../..') . '/assets/img/logo-cpl.png';

$pdf = new ConstanciaPDF('P', 'mm', 'A4');
$pdf->SetAutoPageBreak(false);
$pdf->SetMargins(16, 12, 16);
$pdf->SetTitle(t($docMeta));
$pdf->SetAuthor(t('Colegio de Periodistas del Perú - Lambayeque'));
$pdf->AddPage();

// --- Marco decorativo exterior ---
$pdf->SetDrawColor(180, 188, 198);
$pdf->SetLineWidth(0.4);
$pdf->RoundedRect(8, 8, 194, 281, 4, 'D');

// --- Encabezado institucional ---
if (is_file($logoPath)) {
    $pdf->Image($logoPath, 16, 12, 26, 26, 'PNG');
}

$pdf->SetXY(16, 13);
$pdf->SetFont('Helvetica', 'B', 16);
$pdf->SetTextColor(20, 20, 20);
$pdf->Cell(0, 8, t('COLEGIO DE PERIODISTAS DEL PERÚ'), 0, 1, 'C');

$pdf->SetX(16);
$pdf->SetFont('Helvetica', 'B', 10.5);
$pdf->SetTextColor(206, 22, 33);
$pdf->Cell(0, 6, t('CONSEJO DIRECTIVO REGIONAL LAMBAYEQUE'), 0, 1, 'C');

$pdf->SetX(16);
$pdf->SetFont('Helvetica', '', 8.5);
$pdf->SetTextColor(60, 60, 60);
$pdf->Cell(0, 5, t('Registro de Personas Jurídicas con partida nº. 11196117'), 0, 1, 'C');
$pdf->SetX(16);
$pdf->Cell(0, 5, t('Fundado el 31 de Julio de 1982'), 0, 1, 'C');
$pdf->SetX(16);
$pdf->SetTextColor(33, 84, 173);
$pdf->Cell(0, 5, t('colegioperiodistaslambayeque@gmail.com'), 0, 1, 'C');

// --- Título ---
$pdf->SetTextColor(20, 20, 20);
$pdf->SetXY(16, 52);
$pdf->SetFont('Helvetica', 'B', 23);
$pdf->Cell(0, 12, t($docTitulo), 0, 1, 'C');

$pdf->SetFont('Helvetica', 'B', 13);
$pdf->SetXY(120, 66);
$pdf->Cell(66, 8, t('Nº. ' . $numeroStr), 0, 1, 'R');

// --- Línea del Decano ---
$pdf->SetDrawColor(150, 150, 150);
$pdf->SetLineWidth(0.3);
$pdf->RoundedRect(16, 79, 178, 11, 2, 'D');
$pdf->SetXY(18, 81.5);
$pdf->SetFont('Times', 'I', 10);
$pdf->SetTextColor(40, 40, 40);
$pdf->Cell(174, 6, t('El Decano (a) del Colegio Departamental de Periodistas de Lambayeque (CDPL), que suscribe'), 0, 1, 'C');

// --- HACE CONSTAR ---
$pdf->SetFont('Helvetica', 'B', 15);
$hcText  = 'HACE CONSTAR';
$hcWidth = $pdf->GetStringWidth(t($hcText)) + 18;
$hcX     = (210 - $hcWidth) / 2;
$pdf->RoundedRect($hcX, 95, $hcWidth, 12, 2.5, 'D');
$pdf->SetXY($hcX, 97);
$pdf->Cell($hcWidth, 8, t($hcText), 0, 1, 'C');

// --- Cuerpo de la constancia ---
$pdf->RoundedRect(16, 113, 178, 96, 3, 'D');

$pdf->SetLeftMargin(26);
$pdf->SetRightMargin(26);
$pdf->SetTextColor(25, 25, 25);

// "Que el (la) Lic. (a) NOMBRE"
$pdf->SetXY(26, 123);
$pdf->SetFont('Times', '', 13);
$pdf->Write(8, t('Que el (la) Lic. (a)  '));
$pdf->SetFont('Times', 'B', 13);
$pdf->Write(8, t(mb_strtoupper($nombre, 'UTF-8')));

// Cuerpo según el tipo de documento
$pdf->SetXY(26, 142);
$pdf->SetFont('Times', '', 13);

if ($docTipo === 'no_adeudo') {
    // CONSTANCIA DE NO ADEUDO
    $pdf->Write(8, t('Con Registro nº. '));
    $pdf->SetFont('Times', 'B', 13);
    $pdf->Write(8, t($registroCpp));
    $pdf->SetFont('Times', '', 13);
    $pdf->Write(8, t(', miembro de la Orden, '));
    $pdf->SetFont('Times', 'B', 13);
    $pdf->Write(8, t('NO REGISTRA DEUDA'));
    $pdf->SetFont('Times', '', 13);
    $pdf->Write(8, t(' pendiente con el Colegio de Periodistas del Perú - Consejo Directivo Regional Lambayeque, a la fecha de expedición de la presente.'));
} else {
    // CONSTANCIA DE HABILIDAD (respaldo si faltara la plantilla)
    $pdf->Write(8, t('Con Registro nº. '));
    $pdf->SetFont('Times', 'B', 13);
    $pdf->Write(8, t($registroCpp));
    $pdf->SetFont('Times', '', 13);
    $pdf->Write(8, t(' es miembro activo de la Orden y se encuentra '));
    $pdf->SetFont('Times', 'B', 13);
    $pdf->Write(8, t('HÁBIL'));
    $pdf->SetFont('Times', '', 13);
    $pdf->Write(8, t(' para el ejercicio de la profesión, hasta el '));
    $pdf->SetFont('Times', 'B', 13);
    $pdf->Write(8, t(($vencDia !== '' ? $vencDia . ' de ' . $vencMes . ' del ' . $vencAnio : '________________')));
    $pdf->SetFont('Times', '', 13);
    $pdf->Write(8, t('.'));
}

// Texto de cierre
$pdf->SetXY(26, 178);
$pdf->SetFont('Times', '', 13);
$pdf->Write(8, t('Se expide la presente, a solicitud de la parte interesada para los fines pertinentes.'));

// Lugar y fecha de emisión
$pdf->SetXY(26, 195);
$pdf->SetFont('Times', '', 13);
$pdf->Cell(0, 8, t('Chiclayo, ' . $emiDia . ' de ' . $emiMes . ' del ' . $emiAnio), 0, 1, 'R');

// Restauramos márgenes
$pdf->SetLeftMargin(16);
$pdf->SetRightMargin(16);

// --- Sello y firma ---
if (is_file($logoPath)) {
    $pdf->Image($logoPath, 66, 222, 22, 22, 'PNG');
}
$pdf->SetDrawColor(90, 90, 90);
$pdf->SetLineWidth(0.3);
$pdf->Line(112, 244, 188, 244);
$pdf->SetXY(112, 245);
$pdf->SetFont('Times', 'B', 11);
$pdf->SetTextColor(20, 20, 20);
$pdf->Cell(76, 5, t('Víctor Larceri Díaz Suárez'), 0, 1, 'C');
$pdf->SetX(112);
$pdf->SetFont('Times', '', 11);
$pdf->Cell(76, 5, t('Decano'), 0, 1, 'C');

$pdf->SetXY(20, 248);
$pdf->SetFont('Helvetica', 'B', 9);
$pdf->Cell(60, 5, t('R.U.C. 20103472891'), 0, 0, 'L');

// --- Pie de página institucional ---
$pdf->SetXY(16, 274);
$pdf->SetFont('Helvetica', 'B', 10);
$pdf->SetTextColor(20, 20, 20);
$pdf->Cell(0, 5, t('COLÓN nº. 643 - CHICLAYO'), 0, 1, 'C');
$pdf->SetX(16);
$pdf->Cell(0, 5, t('TELEF.: 074-226661 - 996144357'), 0, 1, 'C');

$pdf->Output('D', $nombreArchivo);
exit;