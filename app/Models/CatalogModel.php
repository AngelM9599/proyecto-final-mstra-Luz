<?php
namespace App\Models;
use App\Core\Database;
final class CatalogModel extends BaseModel {
    private const FIELDS=['categorias'=>['nombre','descripcion'],'almacenes'=>['nombre','ubicacion'],'productos'=>['sku','nombre','categoria_id','precio','stock_minimo']];
    public function __construct(string $table) { if (!isset(self::FIELDS[$table])) throw new \InvalidArgumentException('Catálogo inválido'); $this->table=$table; }
    public function save(array $data, ?int $id=null): int {
        $id=$id ?: null; $data=array_intersect_key($data,array_flip(self::FIELDS[$this->table])); $columns=array_keys($data); if(!$columns) throw new \InvalidArgumentException('Datos de catálogo inválidos'); $db=Database::connection();
        if ($id) { $sql='UPDATE '.$this->table.' SET '.implode(',',array_map(fn($c)=>"$c=?",$columns)).' WHERE id=?'; $db->prepare($sql)->execute([...array_values($data),$id]); return $id; }
        $sql='INSERT INTO '.$this->table.' ('.implode(',',$columns).') VALUES ('.implode(',',array_fill(0,count($columns),'?')).')'; $db->prepare($sql)->execute(array_values($data)); return (int)$db->lastInsertId();
    }
}

