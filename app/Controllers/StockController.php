<?php
namespace App\Controllers;
use App\Core\{Controller,Database}; use App\Helpers\{Auth,Validator};
final class StockController extends Controller {
    public function byProduct(): never { Auth::require('productos.ver'); try { $id=Validator::positive($_GET['producto_id']??0,'Producto'); $s=Database::connection()->prepare('SELECT a.id,a.nombre,e.cantidad FROM existencias e JOIN almacenes a ON a.id=e.almacen_id WHERE e.producto_id=? AND e.cantidad>0 ORDER BY e.cantidad DESC'); $s->execute([$id]); $this->json(['data'=>$s->fetchAll(\PDO::FETCH_ASSOC)]); } catch(\Throwable $e) { $this->json(['error'=>$e->getMessage()],422); } }
}
