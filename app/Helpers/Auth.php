<?php
namespace App\Helpers;
use App\Core\Database;
final class Auth {
    public static function user(): ?array { return $_SESSION['user'] ?? null; }
    public static function require(string $permission = '*'): void {
        $user = self::user(); if (!$user) self::deny(401, 'Sesión requerida');
        $permissions = json_decode($user['permisos'], true) ?: [];
        if (!in_array('*', $permissions, true) && !in_array($permission, $permissions, true)) self::deny(403, 'Sin permiso');
    }
    public static function login(string $email, string $password): ?array {
        $stmt = Database::connection()->prepare('SELECT u.id,u.nombre,u.email,u.password_hash,r.nombre rol,r.permisos FROM usuarios u JOIN roles r ON r.id=u.rol_id WHERE u.email=? AND u.activo=1');
        $stmt->execute([$email]); $user = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$user || !password_verify($password, $user['password_hash'])) return null;
        unset($user['password_hash']); session_regenerate_id(true); $_SESSION['user'] = $user; return $user;
    }
    private static function deny(int $status, string $error): never { http_response_code($status); header('Content-Type: application/json'); echo json_encode(['error'=>$error]); exit; }
}

