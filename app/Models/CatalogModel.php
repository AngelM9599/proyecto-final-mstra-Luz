<?php
namespace App\Models;
use App\Core\Database;
final class CatalogModel extends BaseModel {
    private const FIELDS=['categorias'=>['nombre','descripcion'],'almacenes'=>['nombre','ubicacion'],'productos'=>['nombre','categoria_id','precio','stock_minimo']];
    public function __construct(string $table) { if (!isset(self::FIELDS[$table])) throw new \InvalidArgumentException('Catálogo inválido'); $this->table=$table; }
    public function matchingProducts(string $name, ?int $exclude=null): array {
        $sql = 'SELECT p.id,p.nombre,p.precio,c.nombre AS categoria,a.id AS almacen_id,
                       a.nombre AS almacen,e.cantidad
                FROM productos p JOIN categorias c ON c.id=p.categoria_id
                LEFT JOIN existencias e ON e.producto_id=p.id
                LEFT JOIN almacenes a ON a.id=e.almacen_id
                WHERE TRIM(p.nombre)=TRIM(?) AND p.id<>? ORDER BY p.id,a.nombre';
        $s = Database::connection()->prepare($sql);
        $s->execute([$name,$exclude ?? 0]);
        $matches = [];
        foreach ($s->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $id = $row['id'];
            $matches[$id] ??= ['id'=>$id,'nombre'=>$row['nombre'],'precio'=>$row['precio'],
                                'categoria'=>$row['categoria'],'almacenes'=>[]];
            if ($row['almacen_id'] !== null) {
                $matches[$id]['almacenes'][] = ['id'=>$row['almacen_id'],'nombre'=>$row['almacen'],'cantidad'=>$row['cantidad']];
            }
        }
        return array_values($matches);
    }
    public function all(): array { if($this->table==='productos') return Database::connection()->query("SELECT p.*,c.nombre categoria,COALESCE(SUM(e.cantidad),0) stock_actual,COALESCE(GROUP_CONCAT(CONCAT(a.nombre, ': ', e.cantidad) ORDER BY a.nombre SEPARATOR ' | '),'Sin existencias') stock_por_almacen FROM productos p JOIN categorias c ON c.id=p.categoria_id LEFT JOIN existencias e ON e.producto_id=p.id LEFT JOIN almacenes a ON a.id=e.almacen_id GROUP BY p.id,c.nombre ORDER BY p.id DESC")->fetchAll(\PDO::FETCH_ASSOC); return parent::all(); }
    public function save(array $data, ?int $id=null): int {
        $id=$id ?: null; $data=array_intersect_key($data,array_flip(self::FIELDS[$this->table])); $columns=array_keys($data); if(!$columns) throw new \InvalidArgumentException('Datos de catálogo inválidos'); $db=Database::connection();
        if ($id) { $sql='UPDATE '.$this->table.' SET '.implode(',',array_map(fn($c)=>"$c=?",$columns)).' WHERE id=?'; $db->prepare($sql)->execute([...array_values($data),$id]); return $id; }
        $sql='INSERT INTO '.$this->table.' ('.implode(',',$columns).') VALUES ('.implode(',',array_fill(0,count($columns),'?')).')'; $db->prepare($sql)->execute(array_values($data)); return (int)$db->lastInsertId();
    }
}

