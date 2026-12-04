<?php
namespace App\Controllers;
use App\Core\Controller; use App\Models\CatalogModel; use App\Helpers\{Auth,Validator};
final class CatalogController extends Controller {
    private function model(): CatalogModel { return new CatalogModel($_GET['resource'] ?? ''); }
    public function index(): never {
        Auth::require('productos.ver');
        $model = $this->model();
        if (($_GET['resource'] ?? '')==='productos' && isset($_GET['nombre'])) {
            $this->json(['data'=>$model->matchingProducts((string)$_GET['nombre'])]);
        }
        $this->json(['data'=>$model->all()]);
    }
    public function save(): never {
        Auth::require('catalogos.editar');
        $db = \App\Core\Database::connection();
        $locked = false;
        try {
            $d = $this->input();
            $product = ($_GET['resource'] ?? '') === 'productos';
            $id = isset($d['id']) ? Validator::positive($d['id'], 'ID') : null;
            $d['nombre'] = Validator::text($d['nombre'] ?? '', 'Nombre', $product ? 120 : 80, 3);
            $initial = 0;
            if ($product) {
                // Older databases can already contain homonyms. Serialize name checks
                // and writes without merging their independent stock or history.
                $lock = "CONCAT('sf:productos:', LEFT(SHA2(DATABASE(),256),40))";
                $locked = (int)$db->query("SELECT GET_LOCK($lock,5)")->fetchColumn() === 1;
                if (!$locked) throw new \DomainException('Catálogo ocupado. Intenta nuevamente.');
                $matches = $this->model()->matchingProducts($d['nombre'], $id);
                if ($matches) {
                    $db->query("SELECT RELEASE_LOCK($lock)");
                    $this->json(['error'=>'Ya existe un producto con ese nombre','productos'=>$matches],409);
                }
                $d['categoria_id'] = Validator::positive($d['categoria_id'] ?? null, 'Categoría');
                if (!is_numeric($d['precio'] ?? null) || $d['precio'] < 0 || $d['precio'] > 99999999) {
                    throw new \DomainException('Precio inválido');
                }
                foreach (['stock_minimo', 'cantidad_inicial'] as $field) {
                    $d[$field] = filter_var($d[$field] ?? 0, FILTER_VALIDATE_INT,
                        ['options'=>['min_range'=>0, 'max_range'=>2147483647]]);
                    if ($d[$field] === false) throw new \DomainException("Valor inválido para $field");
                }
                $initial = $d['cantidad_inicial'];
                if ($id && $initial) throw new \DomainException('Registra las entradas posteriores en Movimientos');
                if ($initial) $warehouse = Validator::positive($d['almacen_id'] ?? null, 'Almacén');
            }
            $db->beginTransaction();
            $id = $this->model()->save($d, $id);
            if ($initial) {
                $db->prepare('INSERT INTO existencias(producto_id,almacen_id,cantidad) VALUES(?,?,?)')
                   ->execute([$id,$warehouse,$initial]);
                $db->prepare("INSERT INTO movimientos(tipo,producto_id,almacen_destino_id,cantidad,usuario_id) VALUES('entrada',?,?,?,?)")
                   ->execute([$id,$warehouse,$initial,Auth::user()['id']]);
            }
            $db->commit();
            if ($locked) $db->query("SELECT RELEASE_LOCK($lock)");
            $this->json(['id'=>$id],201);
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            if ($locked) $db->query("SELECT RELEASE_LOCK($lock)");
            $this->json(['error'=>$e instanceof \PDOException ? 'Revisa la categoría, el almacén y los datos del catálogo' : $e->getMessage()],422);
        }
    }
    public function remove(): never { Auth::require('catalogos.editar'); $d=$this->input(); $this->json(['ok'=>$this->model()->delete((int)$d['id'])]); }
}

