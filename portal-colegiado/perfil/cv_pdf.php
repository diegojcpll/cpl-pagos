<?php
// portal-colegiado/perfil/cv_pdf.php

require_once __DIR__ . '/../../config/basePath.php';
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../core/funciones.php';
require_once __DIR__ . '/../../core/lib/fpdf/fpdf.php';

// Requerir autenticación del colegiado
$userSession = portal_require_auth();
$per_id = $userSession['per_id'] ?? null;

if (!$per_id) {
    die("Acceso no autorizado.");
}

// Obtener datos de la base de datos de manera robusta
$pdo = get_db_connection();
$data = null;

try {
    $sql = "SELECT p.per_id, p.per_nombres, p.per_ape_paterno, p.per_ape_materno, p.per_email, 
                   p.per_celular, p.per_telefono, p.per_direccion, p.per_nro_dociden, 
                   p.per_genero, p.per_foto, p.ubigeo_id,
                   c.col_id, c.col_nro_registro_cpp, c.col_seguro, c.col_fecha_registro,
                   c.col_estciv, c.col_fecha_vencimiento_habilidad,
                   ga.ga_nombre,
                   sl.sl_nombre,
                   eh.esthab_nombre,
                   cat.cat_nombre,
                   a.aseg_nombre,
                   f.fam_apenom AS contacto_emergencia
            FROM PERSONA p
            LEFT JOIN COLEGIADO c ON p.per_id = c.per_id
            LEFT JOIN GRADO_ACADEMICO ga ON c.ga_id = ga.ga_id
            LEFT JOIN SITUACION_LABORAL sl ON c.sl_id = sl.sl_id
            LEFT JOIN ESTADO_HABILITACION eh ON c.esthab_id = eh.esthab_id
            LEFT JOIN CATEGORIA cat ON c.cat_id = cat.cat_id
            LEFT JOIN ASEGURADORA a ON c.aseg_id = a.aseg_id
            LEFT JOIN FAMILIAR f ON c.col_id = f.col_id AND f.fam_estado = 1
            WHERE p.per_id = :per_id
            LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':per_id' => $per_id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('cv_pdf error: ' . $e->getMessage());
    die("Error al consultar datos en el servidor.");
}

if (!$data) {
    die("No se encontró información del colegiado.");
}

// Helper para convertir caracteres UTF-8 a ISO-8859-1 (FPDF)
if (!function_exists('t')) {
    function t(string $s): string
    {
        return iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $s) ?: $s;
    }
}

// Mapeos de datos
$estadoCivilMap = ['S' => 'Soltero(a)', 'C' => 'Casado(a)', 'D' => 'Divorciado(a)', 'V' => 'Viudo(a)'];
$generoStr = ($data['per_genero'] ?? '') === 'F' ? 'Femenino' : (($data['per_genero'] ?? '') === 'M' ? 'Masculino' : 'No registrado');
$estadoCivilStr = $estadoCivilMap[$data['col_estciv'] ?? ''] ?? 'No registrado';
$fullName = trim(($data['per_nombres'] ?? '') . ' ' . ($data['per_ape_paterno'] ?? '') . ' ' . ($data['per_ape_materno'] ?? ''));

// Crear PDF
class CV_PDF extends FPDF {
    function Header() {
        // Logo
        $logoPath = (defined('BASE_DIR') ? BASE_DIR : __DIR__ . '/../..') . '/assets/img/logo-cpl.png';
        if (is_file($logoPath)) {
            $this->Image($logoPath, 15, 12, 18, 18, 'PNG');
        }
        
        // Cabecera institucional
        $this->SetFont('Helvetica', 'B', 12);
        $this->SetTextColor(20, 20, 20);
        $this->SetXY(36, 12);
        $this->Cell(0, 5, t('COLEGIO DE PERIODISTAS DEL PERÚ'), 0, 1, 'L');
        
        $this->SetFont('Helvetica', 'B', 9);
        $this->SetTextColor(237, 25, 37); // Rojo institucional
        $this->SetX(36);
        $this->Cell(0, 4, t('CONSEJO DEPARTAMENTAL DE LAMBAYEQUE'), 0, 1, 'L');
        
        $this->SetFont('Helvetica', 'I', 8);
        $this->SetTextColor(100, 100, 100);
        $this->SetX(36);
        $this->Cell(0, 4, t('Hoja de Vida y Ficha Curricular del Colegiado'), 0, 1, 'L');
        
        // Línea roja divisoria
        $this->SetDrawColor(237, 25, 37);
        $this->SetLineWidth(0.6);
        $this->Line(15, 33, 195, 33);
        $this->Ln(15);
    }
    
    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Helvetica', 'I', 8);
        $this->SetTextColor(150, 150, 150);
        
        // Paginación centrado
        $this->Cell(0, 10, t('Página ') . $this->PageNo() . '/{nb}', 0, 0, 'C');
        
        // Fecha de generación a la derecha
        $this->SetX(15);
        $this->Cell(0, 10, t('Generado el ' . date('d/m/Y H:i:s')), 0, 0, 'R');
    }
}

$pdf = new CV_PDF('P', 'mm', 'A4');
$pdf->AliasNbPages();
$pdf->SetMargins(15, 15, 15);
$pdf->AddPage();

// Título del documento
$pdf->SetFont('Helvetica', 'B', 16);
$pdf->SetTextColor(20, 20, 20);
$pdf->Cell(0, 10, t('CURRÍCULUM VITAE INSTITUCIONAL'), 0, 1, 'C');
$pdf->Ln(5);

// Verificar fotografía
$fotoDb = $data['per_foto'] ?? '';
$fotoPath = !empty($fotoDb) ? (defined('BASE_DIR') ? BASE_DIR : __DIR__ . '/../..') . '/' . $fotoDb : '';
$hasPhoto = (!empty($fotoPath) && is_file($fotoPath));

// Guardar Y inicial para columnas
$yStart = $pdf->GetY();

// Sección 1: Información Personal (Si hay foto, se reduce el ancho a 135mm)
$infoWidth = $hasPhoto ? 135 : 180;

$pdf->SetFont('Helvetica', 'B', 11);
$pdf->SetTextColor(237, 25, 37); // Rojo
$pdf->Cell($infoWidth, 6, t('1. DATOS PERSONALES'), 0, 1, 'L');
$pdf->SetDrawColor(220, 220, 220);
$pdf->Line(15, $pdf->GetY(), 15 + $infoWidth, $pdf->GetY());
$pdf->Ln(2);

// Campos de Datos Personales
if (!function_exists('printField')) {
    function printField($pdf, $label, $value, $w = 180) {
        $pdf->SetFont('Helvetica', 'B', 9.5);
        $pdf->SetTextColor(80, 80, 80);
        $pdf->Cell(40, 6, t($label), 0, 0);
        
        $pdf->SetFont('Helvetica', '', 9.5);
        $pdf->SetTextColor(20, 20, 20);
        $pdf->Cell($w - 40, 6, t($value), 0, 1);
    }
}

printField($pdf, 'Nombres:', $data['per_nombres'] ?? 'N/A', $infoWidth);
printField($pdf, 'Apellidos:', trim(($data['per_ape_paterno'] ?? '') . ' ' . ($data['per_ape_materno'] ?? '')), $infoWidth);
printField($pdf, 'Número DNI:', $data['per_nro_dociden'] ?? 'N/A', $infoWidth);
printField($pdf, 'Género:', $generoStr, $infoWidth);
printField($pdf, 'Estado Civil:', $estadoCivilStr, $infoWidth);

// Si hay foto, dibujarla a la derecha
if ($hasPhoto) {
    // Foto colocada a X=160, Y=$yStart
    // Dimensiones estándar: 35mm x 45mm (proporción tipo pasaporte)
    $pdf->Image($fotoPath, 160, $yStart + 2, 35, 45);
    // Dibujar borde a la foto
    $pdf->SetDrawColor(200, 200, 200);
    $pdf->SetLineWidth(0.3);
    $pdf->Rect(160, $yStart + 2, 35, 45, 'D');
}

// Mover el cursor Y debajo de la sección de datos personales y foto
$yAfterPhoto = $yStart + 52; // altura de la foto es 45mm + 7mm margen
$pdf->SetY(max($pdf->GetY(), $yAfterPhoto));
$pdf->Ln(5);

// Sección 2: Datos de Contacto
$pdf->SetFont('Helvetica', 'B', 11);
$pdf->SetTextColor(237, 25, 37);
$pdf->Cell(0, 6, t('2. INFORMACIÓN DE CONTACTO'), 0, 1, 'L');
$pdf->SetDrawColor(220, 220, 220);
$pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
$pdf->Ln(2);

// Email institucional alternativo
$dni = preg_replace('/\D+/', '', (string)($data['per_nro_dociden'] ?? ''));
$emailInstitucional = $dni !== '' ? ($dni . '@cpl.org.pe') : 'No registrado';

printField($pdf, 'Email Personal:', $data['per_email'] ?? 'No registrado', 180);
printField($pdf, 'Email Institucional:', $emailInstitucional, 180);
printField($pdf, 'Celular:', $data['per_celular'] ?? 'No registrado', 180);
printField($pdf, 'Teléfono Fijo:', $data['per_telefono'] ?? 'No registrado', 180);
printField($pdf, 'Dirección Actual:', $data['per_direccion'] ?? 'No registrado', 180);

$ubigeoStr = portal_lookup_name('ubigeo', $data['ubigeo_id'] ?? null) ?? 'No registrado';
printField($pdf, 'Ubigeo:', $ubigeoStr, 180);
printField($pdf, 'Contacto Emergencia:', $data['contacto_emergencia'] ?? 'No registrado', 180);
$pdf->Ln(5);

// Sección 3: Datos de Habilitación y Colegiatura
$pdf->SetFont('Helvetica', 'B', 11);
$pdf->SetTextColor(237, 25, 37);
$pdf->Cell(0, 6, t('3. DETALLES DE COLEGIADO E INSTITUCIÓN'), 0, 1, 'L');
$pdf->SetDrawColor(220, 220, 220);
$pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
$pdf->Ln(2);

$fechaColegiatura = !empty($data['col_fecha_registro']) ? date('d/m/Y', strtotime((string)$data['col_fecha_registro'])) : 'No registrado';
$fechaVencimiento = !empty($data['col_fecha_vencimiento_habilidad']) ? date('d/m/Y', strtotime((string)$data['col_fecha_vencimiento_habilidad'])) : 'No registrado';

printField($pdf, 'Registro CPP:', $data['col_nro_registro_cpp'] ?? 'N/A', 180);
printField($pdf, 'Categoría:', $data['cat_nombre'] ?? 'No registrado', 180);
printField($pdf, 'Grado Académico:', $data['ga_nombre'] ?? 'No registrado', 180);
printField($pdf, 'Situación Laboral:', $data['sl_nombre'] ?? 'No registrado', 180);
printField($pdf, 'Estado de Habilidad:', $data['esthab_nombre'] ?? 'No registrado', 180);
printField($pdf, 'Fecha Colegiatura:', $fechaColegiatura, 180);
printField($pdf, 'Vence Habilidad:', $fechaVencimiento, 180);
printField($pdf, 'Seguro Médico:', $data['col_seguro'] ?? 'No registrado', 180);
if (!empty($data['col_seguro']) && strtolower($data['col_seguro']) !== 'no') {
    printField($pdf, 'Aseguradora:', $data['aseg_nombre'] ?? 'No registrado', 180);
}

// Descargar archivo
$pdfSlug = trim((string) preg_replace('/[^A-Za-z0-9]+/', '_', $fullName), '_');
$pdfFileName = 'CV_' . ($data['col_nro_registro_cpp'] ?? 'CPP') . '_' . $pdfSlug . '.pdf';

$pdf->Output('D', $pdfFileName);
