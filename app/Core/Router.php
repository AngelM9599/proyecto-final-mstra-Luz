<?php
namespace App\Core;
final class Router {
    private array $routes = [];
    public function add(string $method, string $path, callable|array $handler): void { $this->routes["$method $path"] = $handler; }
    public function dispatch(): void {
        $method = $_SERVER['REQUEST_METHOD']; $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
        $handler = $this->routes["$method $path"] ?? null;
        if (!$handler) { http_response_code(404); echo json_encode(['error'=>'Ruta no encontrada']); return; }
        is_array($handler) ? [(new $handler[0]), $handler[1]]() : $handler();
    }
}

