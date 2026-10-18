<?php
/**
 * PROPOSITO: Descarga de datos en un libro de Excel (.xlsx). Es la única forma de exportar del sistema (reemplaza al CSV): una o
 * varias hojas, con encabezado en rojo institucional, filtro, fila fija, columnas autoajustadas y los montos con formato.
 */
declare(strict_types=1);

namespace PortalIntranet\Support;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class ExcelExport
{
    /**
     * @param string $archivo nombre del archivo sin extensión
     * @param array<int,array{nombre:string,titulo?:string,subtitulo?:string,encabezados:array<int,string>,filas:array<int,array<int,mixed>>,dinero?:array<int,int>,totales?:bool}> $hojas
     *        dinero: índices (desde 0) de las columnas en soles, que se muestran con dos decimales
     */
    public static function descargar(string $archivo, array $hojas): never
    {
        $libro = new Spreadsheet();
        $libro->removeSheetByIndex(0);

        foreach ($hojas as $i => $datos) {
            $hoja = $libro->createSheet($i);
            $hoja->setTitle(mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/u', ' ', $datos['nombre']) ?? 'Hoja', 0, 31));

            $fila = 1;
            if (!empty($datos['titulo'])) {
                $hoja->setCellValue('A' . $fila, $datos['titulo']);
                $hoja->getStyle('A' . $fila)->getFont()->setBold(true)->setSize(14);
                $fila++;
            }
            if (!empty($datos['subtitulo'])) {
                $hoja->setCellValue('A' . $fila, $datos['subtitulo']);
                $fila++;
            }
            if ($fila > 1) {
                $fila++; // línea en blanco antes de la tabla
            }

            $columnas = count($datos['encabezados']);
            $ultima = self::letra($columnas);
            $filaEncabezado = $fila;

            foreach ($datos['encabezados'] as $c => $texto) {
                $hoja->setCellValueExplicit(self::letra($c + 1) . $fila, $texto, DataType::TYPE_STRING);
            }
            $hoja->getStyle("A{$fila}:{$ultima}{$fila}")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $hoja->getStyle("A{$fila}:{$ultima}{$fila}")->getFill()->setFillType('solid')->getStartColor()->setRGB('C90000');
            $fila++;

            $primeraDato = $fila;
            foreach ($datos['filas'] as $valores) {
                foreach (array_values($valores) as $c => $valor) {
                    self::escribir($hoja, self::letra($c + 1) . $fila, $valor);
                }
                $fila++;
            }
            $ultimaDato = $fila - 1;

            foreach ($datos['dinero'] ?? [] as $indice) {
                $letra = self::letra($indice + 1);
                $hoja->getStyle("{$letra}{$primeraDato}:{$letra}" . max($primeraDato, $ultimaDato))->getNumberFormat()->setFormatCode('#,##0.00');
            }

            for ($c = 1; $c <= $columnas; $c++) {
                $hoja->getColumnDimension(self::letra($c))->setAutoSize(true);
            }

            if ($ultimaDato >= $primeraDato) {
                $hoja->setAutoFilter("A{$filaEncabezado}:{$ultima}{$ultimaDato}");
            }
            $hoja->freezePane('A' . $primeraDato);
        }

        $libro->setActiveSheetIndex(0);

        $nombre = preg_replace('/[^A-Za-z0-9_\-]/', '_', $archivo) ?? 'exportacion';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $nombre . '.xlsx"');
        header('Cache-Control: max-age=0');

        (new Xlsx($libro))->save('php://output');
        exit;
    }

    /** Escribe un valor: números como número; el resto como texto (un texto que empiece con = + - @ nunca se interpreta como fórmula). */
    private static function escribir(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $hoja, string $celda, mixed $valor): void
    {
        if ($valor === null || $valor === '') {
            return;
        }

        if (is_int($valor) || is_float($valor)) {
            $hoja->setCellValueExplicit($celda, $valor, DataType::TYPE_NUMERIC);

            return;
        }

        $hoja->setCellValueExplicit($celda, (string) $valor, DataType::TYPE_STRING);
    }

    /** 1 => A, 27 => AA */
    private static function letra(int $numero): string
    {
        $letra = '';
        while ($numero > 0) {
            $resto = ($numero - 1) % 26;
            $letra = chr(65 + $resto) . $letra;
            $numero = intdiv($numero - 1, 26);
        }

        return $letra;
    }
}
