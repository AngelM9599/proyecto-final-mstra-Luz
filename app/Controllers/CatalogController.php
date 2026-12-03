<?php
namespace App\Controllers;
use App\Core\Controller; use App\Models\CatalogModel; use App\Helpers\{Auth,Validator};
final class CatalogController extends Controller {
    private function model(): CatalogModel { return new CatalogModel($_GET['resource'] ?? ''); }
    public function index(): never { Auth::require('productos.ver'); $this->json(['data'=>$this->model()->all()]); }
    public function save(): never { Auth::require('catalogos.editar'); try { $d=$this->input(); $resource=$_GET['resource']??''; if($resource==='productos'){ $d['nombre']=Validator::text($d['nombre']??'','Nombre',120,3); $d['categoria_id']=Validator::positive($d['categoria_id']??0,'Categoría'); if(!is_numeric($d['precio']??null) || $d['precio']<0 || $d['precio']>99999999) throw new \InvalidArgumentException('Precio inválido'); $d['stock_minimo']=max(0,(int)($d['stock_minimo']??0)); $cantidad=max(0,(int)($d['cantidad_inicial']??0)); $almacen=Validator::positive($d['almacen_id']??0,'Almacén'); } else { $d['nombre']=Validator::text($d['nombre']??'','Nombre',80,3); } $id=$this->model()->save($d,isset($d['id'])?(int)$d['id']:null); if($resource==='productos' && $cantidad>0){$s=\App\Core\Database::connection()->prepare('INSERT INTO existencias(producto_id,almacen_id,cantidad) VALUES(?,?,?) ON DUPLICATE KEY UPDATE cantidad=cantidad+VALUES(cantidad)');$s->execute([$id,$almacen,$cantidad]);} $this->json(['id'=>$id],201); } catch(\Throwable $e) { $this->json(['error'=>$e->getMessage()],422); } }
    public function remove(): never { Auth::require('catalogos.editar'); $d=$this->input(); $this->json(['ok'=>$this->model()->delete((int)$d['id'])]); }
}

