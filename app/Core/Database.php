<?php
namespace App\Core;
use App\Config\Env;
use PDO;
final class Database {
    private static ?PDO $connection = null;
    public static function connection(): PDO {
        if (!self::$connection) {
            $dsn = 'mysql:host='.Env::get('DB_HOST','127.0.0.1').';dbname='.Env::get('DB_NAME','inventario').';charset=utf8mb4';
            self::$connection = new PDO($dsn, Env::get('DB_USER','root'), Env::get('DB_PASS',''), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        }
        return self::$connection;
    }
}

