<?php
namespace App\Controllers;
use App\Core\Controller; use App\Models\MovementModel; use App\Helpers\Auth;
final class ReportController extends Controller {
    public function export(): never { Auth::require('reportes.exportar'); $rows=(new MovementModel)->report(); $format=$_GET['format']??'csv'; if($format==='csv'){ header('Content-Type:text/csv'); header('Content-Disposition:attachment;filename=movimientos.csv'); $out=fopen('php://output','w'); fputcsv($out,['ID','Tipo','Producto','Cantidad','Fecha']); foreach($rows as $r)fputcsv($out,[$r['id'],$r['tipo'],$r['producto'],$r['cantidad'],$r['creado_en']]); fclose($out); exit; } $this->json(['error'=>'Formatos Excel y PDF se habilitan con PhpSpreadsheet/Dompdf en producción'],501); }
}

