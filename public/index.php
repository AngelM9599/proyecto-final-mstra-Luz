<?php
declare(strict_types=1);
session_start();
spl_autoload_register(function(string $class): void { if(str_starts_with($class,'App\\')) { $path=dirname(__DIR__).'/app/'.str_replace(['App\\','\\'],['','/'],$class).'.php'; if(is_file($path)) require $path; } });
App\Config\Env::load(dirname(__DIR__).'/.env');
$router=new App\Core\Router; (require dirname(__DIR__).'/routes/api.php')($router);
if(str_starts_with($_SERVER['REQUEST_URI'],'/api/')) $router->dispatch();
else { http_response_code(404); echo 'Frontend no instalado en esta rama.'; }

