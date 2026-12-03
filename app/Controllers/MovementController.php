<?php
namespace App\Controllers;
use App\Core\Controller; use App\Models\MovementModel; use App\Helpers\Auth;
final class MovementController extends Controller {
    public function index(): never { Auth::require('movimientos.ver'); $this->json(['data'=>(new MovementModel)->report()]); }
    public function create(): never { Auth::require('movimientos.crear'); try { $id=(new MovementModel)->create($this->input(),(int)Auth::user()['id']); $this->json(['id'=>$id],201); } catch(\Throwable $e) { $this->json(['error'=>$e->getMessage()],422); } }
}

