<?php
namespace App\Controllers;
use App\Core\Controller; use App\Models\MovementModel; use App\Helpers\Auth;
final class ReportController extends Controller {
    public function export(): never {
        Auth::require('reportes.exportar'); $rows=(new MovementModel)->report(); $format=$_GET['format']??'csv';
        if($format==='csv'){ header('Content-Type:text/csv'); header('Content-Disposition:attachment;filename=movimientos.csv'); $out=fopen('php://output','w'); fputcsv($out,['ID','Tipo','Producto','Cantidad','Fecha']); foreach($rows as $r)fputcsv($out,[$r['id'],$r['tipo'],$r['producto'],$r['cantidad'],$r['creado_en']]); fclose($out); exit; }
        if($format==='excel'){ header('Content-Type: application/vnd.ms-excel'); header('Content-Disposition: attachment; filename=movimientos.xls'); echo "<table><tr><th>ID</th><th>Tipo</th><th>Producto</th><th>Cantidad</th><th>Fecha</th></tr>"; foreach($rows as $r) echo '<tr><td>'.(int)$r['id'].'</td><td>'.htmlspecialchars($r['tipo']).'</td><td>'.htmlspecialchars($r['producto']).'</td><td>'.(int)$r['cantidad'].'</td><td>'.htmlspecialchars($r['creado_en']).'</td></tr>'; echo '</table>'; exit; }
        if($format==='pdf'){ $lines=['Reporte de movimientos']; foreach($rows as $r) $lines[]="#{$r['id']} | {$r['tipo']} | {$r['producto']} | {$r['cantidad']} | {$r['creado_en']}"; $this->pdf($lines); }
        $this->json(['error'=>'Formato no válido'],422);
    }
    private function pdf(array $lines): never { $text='BT /F1 11 Tf 50 780 Td '; foreach($lines as $i=>$line) { $safe=str_replace(['\\','(',')'],['\\\\','\\(', '\\)'],iconv('UTF-8','Windows-1252//TRANSLIT',$line)); $text.=($i?' 0 -16 Td ':'').'('.$safe.') Tj'; } $text.=' ET'; $objects=["<< /Type /Catalog /Pages 2 0 R >>","<< /Type /Pages /Kids [3 0 R] /Count 1 >>","<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>","<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>","<< /Length ".strlen($text)." >>\nstream\n$text\nendstream"]; $pdf="%PDF-1.4\n"; $offsets=[0]; foreach($objects as $n=>$object){$offsets[] = strlen($pdf); $pdf.=($n+1)." 0 obj\n$object\nendobj\n";} $xref=strlen($pdf); $pdf.="xref\n0 ".(count($objects)+1)."\n0000000000 65535 f \n"; foreach(array_slice($offsets,1) as $o)$pdf.=sprintf('%010d 00000 n ', $o)."\n"; $pdf.="trailer << /Size ".(count($objects)+1)." /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF"; header('Content-Type: application/pdf'); header('Content-Disposition: attachment; filename=movimientos.pdf'); echo $pdf; exit; }
}

