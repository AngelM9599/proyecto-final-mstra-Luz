<?php
namespace App\Models;
use App\Core\Database;
abstract class BaseModel {
    protected string $table;
    public function all(): array { return Database::connection()->query("SELECT * FROM {$this->table} ORDER BY id DESC")->fetchAll(\PDO::FETCH_ASSOC); }
    public function find(int $id): ?array { $s=Database::connection()->prepare("SELECT * FROM {$this->table} WHERE id=?"); $s->execute([$id]); return $s->fetch(\PDO::FETCH_ASSOC) ?: null; }
    public function delete(int $id): bool { $s=Database::connection()->prepare("DELETE FROM {$this->table} WHERE id=?"); return $s->execute([$id]); }
}

