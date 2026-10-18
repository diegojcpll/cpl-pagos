<?php
/**
 * core/certificado_curso_pdf.php
 * ------------------------------------------------------------------
 * Dibuja y entrega (descarga) el CERTIFICADO de un curso o evento en PDF (A4 horizontal, FPDF).
 * Lo suscriben el Decano y el Director Secretario (Estatuto Art. 43.b).
 * Quien lo llama (InscripcionController) valida antes los permisos y que el certificado exista.
 * ------------------------------------------------------------------
 */

require_once __DIR__ . '/lib/fpdf/fpdf.php';

/** UTF-8 -> ISO-8859-1 (las fuentes core de FPDF usan latin1). */
function certificado_pdf_t(string $s): string
{
    return iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $s) ?: $s;
}

function certificado_pdf_fecha(?string $fecha): string
{
    $meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'setiembre', 'octubre', 'noviembre', 'diciembre'];
    $t = $fecha !== null ? strtotime($fecha) : false;

    return $t ? date('j', $t) . ' de ' . $meses[(int) date('n', $t) - 1] . ' de ' . date('Y', $t) : '';
}

/**
 * @param array{codigo:string,emision:string,persona:string,documento:?string,curso:string,tipo:?string,
 *              inicio:?string,fin:?string,horas:?int,creditos:?int,
 *              decano:?string,decano_cargo:string,secretario:?string,secretario_cargo:string} $d
 */
function certificado_curso_emitir(array $d): void
{
    $logo = dirname(__DIR__) . '/assets/img/logo-cpl.png';

    $pdf = new FPDF('L', 'mm', 'A4');
    $pdf->SetAutoPageBreak(false);
    $pdf->SetTitle(certificado_pdf_t('Certificado ' . $d['codigo']));
    $pdf->SetAuthor(certificado_pdf_t('Colegio de Periodistas del Perú - Lambayeque'));
    $pdf->AddPage();

    // Marco
    $pdf->SetDrawColor(206, 22, 33);
    $pdf->SetLineWidth(1.2);
    $pdf->Rect(8, 8, 281, 194);
    $pdf->SetDrawColor(180, 188, 198);
    $pdf->SetLineWidth(0.3);
    $pdf->Rect(11, 11, 275, 188);

    if (is_file($logo)) {
        $pdf->Image($logo, 138, 14, 22, 22, 'PNG');
    }

    $pdf->SetXY(10, 38);
    $pdf->SetFont('Helvetica', 'B', 15);
    $pdf->SetTextColor(20, 20, 20);
    $pdf->Cell(277, 7, certificado_pdf_t('COLEGIO DE PERIODISTAS DEL PERÚ'), 0, 1, 'C');
    $pdf->SetFont('Helvetica', 'B', 10.5);
    $pdf->SetTextColor(206, 22, 33);
    $pdf->Cell(277, 6, certificado_pdf_t('CONSEJO DEPARTAMENTAL DE LAMBAYEQUE'), 0, 1, 'C');

    $pdf->SetY(58);
    $pdf->SetFont('Times', 'B', 34);
    $pdf->SetTextColor(20, 20, 20);
    $pdf->Cell(277, 14, certificado_pdf_t('CERTIFICADO'), 0, 1, 'C');

    $pdf->SetFont('Times', '', 13);
    $pdf->Cell(277, 9, certificado_pdf_t('Se otorga el presente certificado a:'), 0, 1, 'C');

    $pdf->SetFont('Times', 'B', 24);
    $pdf->SetTextColor(206, 22, 33);
    $pdf->Cell(277, 14, certificado_pdf_t(mb_strtoupper($d['persona'], 'UTF-8')), 0, 1, 'C');
    if (!empty($d['documento'])) {
        $pdf->SetFont('Times', '', 11);
        $pdf->SetTextColor(70, 70, 70);
        $pdf->Cell(277, 6, certificado_pdf_t('Documento de identidad: ' . $d['documento']), 0, 1, 'C');
    }

    $tipo = $d['tipo'] !== null && $d['tipo'] !== '' ? mb_strtolower($d['tipo'], 'UTF-8') : 'curso o evento';
    $pdf->Ln(3);
    $pdf->SetTextColor(20, 20, 20);
    $pdf->SetFont('Times', '', 13);
    $pdf->SetX(30);
    $pdf->MultiCell(237, 7, certificado_pdf_t("por haber participado en el {$tipo}"), 0, 'C');
    $pdf->SetFont('Times', 'BI', 17);
    $pdf->SetX(30);
    $pdf->MultiCell(237, 8, certificado_pdf_t('«' . $d['curso'] . '»'), 0, 'C');

    $detalle = [];
    if (!empty($d['inicio'])) {
        $detalle[] = !empty($d['fin']) && substr((string) $d['fin'], 0, 10) !== substr((string) $d['inicio'], 0, 10)
            ? 'realizado del ' . certificado_pdf_fecha($d['inicio']) . ' al ' . certificado_pdf_fecha($d['fin'])
            : 'realizado el ' . certificado_pdf_fecha($d['inicio']);
    }
    if (!empty($d['horas'])) {
        $detalle[] = $d['horas'] . ' hora(s) académica(s)';
    }
    if (!empty($d['creditos'])) {
        $detalle[] = $d['creditos'] . ' crédito(s)';
    }
    if ($detalle !== []) {
        $pdf->SetFont('Times', '', 12);
        $pdf->SetX(30);
        $pdf->MultiCell(237, 7, certificado_pdf_t(implode(' · ', $detalle)), 0, 'C');
    }

    $pdf->SetY(135);
    $pdf->SetFont('Times', '', 12);
    $pdf->SetTextColor(20, 20, 20);
    $pdf->Cell(277, 7, certificado_pdf_t('Chiclayo, ' . certificado_pdf_fecha($d['emision'])), 0, 1, 'C');

    // Firmas (Estatuto Art. 43.b: el Director Secretario suscribe los certificados)
    $pdf->SetDrawColor(90, 90, 90);
    $pdf->SetLineWidth(0.3);
    foreach ([[40, $d['decano'], $d['decano_cargo']], [172, $d['secretario'], $d['secretario_cargo']]] as [$x, $nombre, $cargo]) {
        $pdf->Line($x, 170, $x + 85, 170);
        $pdf->SetXY($x, 171);
        $pdf->SetFont('Times', 'B', 11);
        $pdf->Cell(85, 5, certificado_pdf_t($nombre ?? ''), 0, 1, 'C');
        $pdf->SetX($x);
        $pdf->SetFont('Times', '', 11);
        $pdf->Cell(85, 5, certificado_pdf_t($cargo), 0, 1, 'C');
    }

    $pdf->SetXY(10, 189);
    $pdf->SetFont('Helvetica', '', 8.5);
    $pdf->SetTextColor(90, 90, 90);
    $pdf->Cell(277, 5, certificado_pdf_t('Código de certificado: ' . $d['codigo'] . '   ·   COLÓN nº. 643 - CHICLAYO   ·   TELEF.: 074-226661'), 0, 0, 'C');

    $pdf->Output('D', 'certificado_' . $d['codigo'] . '.pdf');
    exit;
}
