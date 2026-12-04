<?php
use App\Core\Router; use App\Controllers\{AuthController,CatalogController,MovementController,ReportController,FtpController,AdminController,StockController};
return function(Router $r): void {
 $r->add('POST','/api/login',[AuthController::class,'login']); $r->add('POST','/api/logout',[AuthController::class,'logout']);
 $r->add('POST','/api/password/request',[AuthController::class,'resetRequest']); $r->add('POST','/api/password/reset',[AuthController::class,'resetPassword']);
 $r->add('GET','/api/catalogos',[CatalogController::class,'index']); $r->add('POST','/api/catalogos',[CatalogController::class,'save']); $r->add('DELETE','/api/catalogos',[CatalogController::class,'remove']);
 $r->add('GET','/api/movimientos',[MovementController::class,'index']); $r->add('POST','/api/movimientos',[MovementController::class,'create']);
 $r->add('GET','/api/reportes',[ReportController::class,'export']); $r->add('GET','/api/ftp',[FtpController::class,'list']); $r->add('POST','/api/ftp',[FtpController::class,'upload']); $r->add('DELETE','/api/ftp',[FtpController::class,'remove']); $r->add('POST','/api/ftp/directorios',[FtpController::class,'makeDirectory']); $r->add('DELETE','/api/ftp/directorios',[FtpController::class,'removeDirectory']);
 $r->add('GET','/api/admin/roles',[AdminController::class,'roles']); $r->add('GET','/api/admin/usuarios',[AdminController::class,'users']); $r->add('POST','/api/admin/usuarios',[AdminController::class,'saveUser']);
 $r->add('GET','/api/existencias',[StockController::class,'byProduct']);
 $r->add('GET','/api/recordarme',[AuthController::class,'remembered']);
 $r->add('GET','/api/ftp/descargar',[FtpController::class,'download']);
 $r->add('POST','/api/admin/roles',[AdminController::class,'saveRole']);
 $r->add('DELETE','/api/admin/roles',[AdminController::class,'removeRole']);
 $r->add('DELETE','/api/admin/usuarios',[AdminController::class,'removeUser']);
 $r->add('POST','/api/correo/recordar',[AuthController::class,'remindEmail']);
};

