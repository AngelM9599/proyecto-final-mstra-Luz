<?php
namespace App\Controllers;
use App\Core\Controller; use App\Models\CatalogModel; use App\Helpers\Auth;
final class CatalogController extends Controller {
    private function model(): CatalogModel { return new CatalogModel($_GET['resource'] ?? ''); }
    public function index(): never { Auth::require('productos.ver'); $this->json(['data'=>$this->model()->all()]); }
    public function save(): never { Auth::require('catalogos.editar'); $d=$this->input(); $id=$this->model()->save($d,isset($d['id'])?(int)$d['id']:null); $this->json(['id'=>$id],201); }
    public function remove(): never { Auth::require('catalogos.editar'); $d=$this->input(); $this->json(['ok'=>$this->model()->delete((int)$d['id'])]); }
}

