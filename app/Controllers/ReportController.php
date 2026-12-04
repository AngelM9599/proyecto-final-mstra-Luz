<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Helpers\Auth;
use App\Models\MovementModel;

final class ReportController extends Controller {
    public function export(): never {
        Auth::require('reportes.exportar');
        $table = [['ID','Tipo','Producto','Cantidad','Fecha']];
        foreach ((new MovementModel)->report() as $row) {
            $table[] = [(int)$row['id'],$row['tipo'],$row['producto'],(int)$row['cantidad'],$row['creado_en']];
        }
        switch ($_GET['format'] ?? 'csv') {
            case 'csv':
                header('Content-Type: text/csv; charset=UTF-8');
                header('Content-Disposition: attachment; filename="movimientos.csv"');
                $out = fopen('php://output','wb');
                foreach ($table as $row) {
                    foreach ($row as &$cell) {
                        if (is_string($cell) && preg_match('/^\s*[=+@\-\t\r]/u',$cell)) $cell = "'".$cell;
                    }
                    unset($cell);
                    fputcsv($out,$row,',','"','',"\r\n");
                }
                fclose($out);
                exit;
            case 'excel':
                $this->excel($table);
            case 'pdf':
                $this->pdf($table);
            default:
                $this->json(['error'=>'Formato no válido'],422);
        }
    }

    private function excel(array $rows): never {
        $base = tempnam(sys_get_temp_dir(),'sfx');
        $path = $base.'.zip';
        try {
            $zip = new \PharData($path);
            $ns = 'http://schemas.openxmlformats.org/';
            $relation = $ns.'officeDocument/2006/relationships';
            $sheet = '<worksheet xmlns="'.$ns.'spreadsheetml/2006/main"><sheetData>';
            foreach ($rows as $row) {
                $sheet .= '<row>';
                foreach ($row as $cell) {
                    $sheet .= is_int($cell) ? '<c><v>'.$cell.'</v></c>' : '<c t="inlineStr"><is><t>'.htmlspecialchars($cell, ENT_XML1|ENT_SUBSTITUTE,'UTF-8').'</t></is></c>';
                }
                $sheet .= '</row>';
            }
            $zip['xl/worksheets/sheet1.xml'] = $sheet.'</sheetData></worksheet>';
            $zip['[Content_Types].xml'] = '<Types xmlns="'.$ns.'package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>';
            $zip['xl/workbook.xml'] = '<workbook xmlns="'.$ns.'spreadsheetml/2006/main" xmlns:r="'.$relation.'"><sheets><sheet name="Movimientos" sheetId="1" r:id="rId1"/></sheets></workbook>';
            foreach (['_rels/.rels'=>['officeDocument','xl/workbook.xml'],'xl/_rels/workbook.xml.rels'=>['worksheet','worksheets/sheet1.xml']] as $file=>[$type,$target]) {
                $zip[$file] = '<Relationships xmlns="'.$ns.'package/2006/relationships"><Relationship Id="rId1" Type="'.$relation.'/'.$type.'" Target="'.$target.'"/></Relationships>';
            }
            unset($zip);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="movimientos.xlsx"');
            readfile($path);
        } finally {
            if (is_file($path)) unlink($path);
            unlink($base);
        }
        exit;
    }

    private function pdf(array $table): never {
        $heading = implode(' | ',array_shift($table));
        $lines = [];
        foreach ($table as $row) {
            $line = iconv('UTF-8','Windows-1252//TRANSLIT',implode(' | ',$row));
            array_push($lines,...explode("\n",wordwrap($line,88,"\n",true)));
        }
        $pages = array_chunk($lines,47) ?: [[]];
        $objects = [1=>'<< /Type /Catalog /Pages 2 0 R >>',3=>'<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>'];
        $kids = [];
        foreach ($pages as $i=>$page) {
            $id = 4+$i*2;
            $kids[] = "$id 0 R";
            $stream = "BT /F1 10 Tf 14 TL 32 805 Td\n";
            foreach (["Movimientos - ".($i+1)."/".count($pages),$heading,...$page] as $line) {
                $stream .= '('.strtr($line,['\\'=>'\\\\','('=>'\\(',')'=>'\\)']).") Tj T*\n";
            }
            $stream .= 'ET';
            $objects[$id] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents '.($id+1).' 0 R >>';
            $objects[$id+1] = '<< /Length '.strlen($stream)." >>\nstream\n$stream\nendstream";
        }
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ',$kids).'] /Count '.count($kids).' >>';
        ksort($objects);
        $file = "%PDF-1.4\n";
        $xref = "0000000000 65535 f \n";
        foreach ($objects as $id=>$obj) {
            $xref .= sprintf("%010d 00000 n \n",strlen($file));
            $file .= "$id 0 obj\n$obj\nendobj\n";
        }
        $offset = strlen($file);
        $size = count($objects)+1;
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="movimientos.pdf"');
        echo $file."xref\n0 $size\n".$xref."trailer << /Root 1 0 R /Size $size >>\nstartxref\n$offset\n%%EOF";
        exit;
    }
}

