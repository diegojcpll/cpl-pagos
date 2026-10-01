<?php
// Incluir configuración centralizada de rutas base
require_once dirname(__DIR__, 2) . '/vendor/autoload.php';
require_once dirname(__DIR__, 2) . '/core/db.php';
$pdo = DB::connect();
require_once dirname(__DIR__, 2) . '/core/consulta_bd_colegiados.php';

use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$termino = isset($_GET['q']) ? trim($_GET['q']) : '';
$estado = isset($_GET['estado']) ? trim($_GET['estado']) : '';
$formato = isset($_GET['formato']) ? trim($_GET['formato']) : 'pdf';

// Obtener todos los colegiados que coinciden con los filtros (sin límite de paginación)
//
$resultados = obtener_todos_colegiados($pdo, $termino, $estado);

if ($formato === 'pdf') {
    $html = '<!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <title>Relación de Colegiados</title>
        <style>
            body { font-family: "Helvetica Neue", Helvetica, Arial, sans-serif; font-size: 12px; color: #333; }
            h1 { text-align: center; color: #222; margin-bottom: 20px; }
            table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            th, td { border: 1px solid #ddd; padding: 10px 8px; text-align: left; }
            th { background-color: #f8f9fa; font-weight: bold; }
            tr:nth-child(even) { background-color: #fbfbfb; }
            .header { text-align: center; margin-bottom: 30px; }
            .date { text-align: right; font-size: 10px; color: #666; margin-bottom: 10px; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>Relación de Colegiados</h1>
            <p>Colegio de Periodistas del Perú - Consejo Departamental de Lambayeque</p>
        </div>
        <div class="date">Fecha de reporte: ' . date('d/m/Y H:i') . '</div>
        <table>
            <thead>
                <tr>
                    <th style="width: 50%;">Apellidos y Nombres</th>
                    <th style="width: 15%; text-align: center;">Colegiatura</th>
                    <th style="width: 15%; text-align: center;">Estado</th>
                    <th style="width: 20%; text-align: center;">Vigencia</th>
                </tr>
            </thead>
            <tbody>';
            
    if (count($resultados) > 0) {
        foreach ($resultados as $row) {
            $fecha_timestamp = !empty($row['fecha_vigencia']) ? strtotime($row['fecha_vigencia']) : false;
            $es_vigente = $fecha_timestamp && $fecha_timestamp >= strtotime('today');
            $vigencia_texto = $es_vigente ? date('d/m/y', $fecha_timestamp) : '-';

            $html .= '<tr>
                <td>' . htmlspecialchars($row['apellidos_nombres'] ?? '') . '</td>
                <td style="text-align: center;">' . htmlspecialchars($row['colegiatura'] ?? '') . '</td>
                <td style="text-align: center;">' . htmlspecialchars($row['estado'] ?? '') . '</td>
                <td style="text-align: center;">' . htmlspecialchars($vigencia_texto) . '</td>
            </tr>';
        }
    } else {
        $html .= '<tr><td colspan="4" style="text-align: center;">No se encontraron resultados para los filtros seleccionados.</td></tr>';
    }

    $html .= '</tbody>
        </table>
    </body>
    </html>';

    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true);
    $options->set('defaultFont', 'Helvetica');

    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();

    // Stream the PDF to the browser for download
    $dompdf->stream("relacion_colegiados_" . date('Ymd_His') . ".pdf", array("Attachment" => true));
    exit;

} else if ($formato === 'excel') {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Colegiados');

    // Escribir cabeceras
    $sheet->setCellValue('A1', 'Apellidos y Nombres');
    $sheet->setCellValue('B1', 'Colegiatura');
    $sheet->setCellValue('C1', 'Estado');
    $sheet->setCellValue('D1', 'Vigencia');

    // Estilo para cabeceras
    $headerStyle = [
        'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
        'fill' => ['fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF4F81BD']],
        'alignment' => ['horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER]
    ];
    $sheet->getStyle('A1:D1')->applyFromArray($headerStyle);

    // Escribir datos
    $rowNum = 2;
    foreach ($resultados as $row) {
        $fecha_timestamp = !empty($row['fecha_vigencia']) ? strtotime($row['fecha_vigencia']) : false;
        $es_vigente = $fecha_timestamp && $fecha_timestamp >= strtotime('today');
        $vigencia_texto = $es_vigente ? date('d/m/Y', $fecha_timestamp) : '-';

        $sheet->setCellValue('A' . $rowNum, $row['apellidos_nombres']);
        $sheet->setCellValueExplicit('B' . $rowNum, $row['colegiatura'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
        $sheet->setCellValue('C' . $rowNum, $row['estado']);
        $sheet->setCellValue('D' . $rowNum, $vigencia_texto);
        $rowNum++;
    }

    // Autoajustar ancho de las columnas
    foreach(range('A','D') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }

    // Limpiar cualquier posible salida previa para no corromper el archivo Excel
    if (ob_get_length() > 0) {
        ob_end_clean();
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="relacion_colegiados_' . date('Ymd_His') . '.xlsx"');
    header('Cache-Control: max-age=0');
    
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
} else {
    // Si el formato no es válido, redirigir de vuelta
    header('Location: consulta.php');
    exit;
}
