<?php
namespace App\Core;
abstract class Controller {
    protected function json(mixed $data, int $status = 200): never {
        http_response_code($status); header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE); exit;
    }
    protected function input(): array { return json_decode(file_get_contents('php://input'), true) ?: $_POST; }
}

