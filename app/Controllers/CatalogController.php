<?php
namespace App\Controllers;
use App\Core\Controller; use App\Models\CatalogModel; use App\Helpers\{Auth,Validator};
final class CatalogController extends Controller {
    private function model(): CatalogModel { return new CatalogModel($_GET['resource'] ?? ''); }
    public function index(): never { Auth::require('productos.ver'); $this->json(['data'=>$this->model()->all()]); }
    public function save(): never { Auth::require('catalogos.editar'); try { $d=$this->input(); $resource=$_GET['resource']??''; if($resource==='productos'){ $d['sku']=Validator::text($d['sku']??'','SKU',50,3); $d['nombre']=Validator::text($d['nombre']??'','Nombre',120,3); $d['categoria_id']=Validator::positive($d['categoria_id']??0,'Categoría'); if(!is_numeric($d['precio']??null) || $d['precio']<0 || $d['precio']>99999999) throw new \InvalidArgumentException('Precio inválido'); $d['stock_minimo']=max(0,(int)($d['stock_minimo']??0)); } else { $d['nombre']=Validator::text($d['nombre']??'','Nombre',80,3); } $id=$this->model()->save($d,isset($d['id'])?(int)$d['id']:null); $this->json(['id'=>$id],201); } catch(\Throwable $e) { $this->json(['error'=>$e->getMessage()],422); } }
    public function remove(): never { Auth::require('catalogos.editar'); $d=$this->input(); $this->json(['ok'=>$this->model()->delete((int)$d['id'])]); }
}

