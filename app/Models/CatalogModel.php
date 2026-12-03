<?php
namespace App\Models;
use App\Core\Database;
final class CatalogModel extends BaseModel {
    public function __construct(string $table) { if (!in_array($table,['categorias','almacenes','productos','roles','usuarios'],true)) throw new \InvalidArgumentException('Catálogo inválido'); $this->table=$table; }
    public function save(array $data, ?int $id=null): int {
        unset($data['id']); $columns=array_keys($data); $db=Database::connection();
        if ($id) { $sql='UPDATE '.$this->table.' SET '.implode(',',array_map(fn($c)=>"$c=?",$columns)).' WHERE id=?'; $db->prepare($sql)->execute([...array_values($data),$id]); return $id; }
        $sql='INSERT INTO '.$this->table.' ('.implode(',',$columns).') VALUES ('.implode(',',array_fill(0,count($columns),'?')).')'; $db->prepare($sql)->execute(array_values($data)); return (int)$db->lastInsertId();
    }
}

