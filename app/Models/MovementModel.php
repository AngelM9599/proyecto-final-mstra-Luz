<?php
namespace App\Models;
use App\Core\Database;
final class MovementModel {
    public function create(array $m, int $userId): int {
        $db=Database::connection(); $db->beginTransaction();
        try {
            $qty=(int)$m['cantidad']; if ($qty <= 0) throw new \DomainException('Cantidad inválida');
            $tipo=$m['tipo']; if(!in_array($tipo,['entrada','salida','transferencia'],true)) throw new \DomainException('Tipo de movimiento inválido'); $product=(int)$m['producto_id']; $origin=($m['almacen_origen_id'] ?? null) ? (int)$m['almacen_origen_id'] : null; $dest=($m['almacen_destino_id'] ?? null) ? (int)$m['almacen_destino_id'] : null;
            if($tipo==='salida' && !$origin){$pick=$db->prepare('SELECT almacen_id FROM existencias WHERE producto_id=? AND cantidad>=? ORDER BY cantidad DESC LIMIT 1');$pick->execute([$product,$qty]);$origin=$pick->fetchColumn() ?: null;}
            if ($tipo !== 'entrada' && (!$origin || !$this->adjust($product,$origin,-$qty))) throw new \DomainException('Existencias insuficientes');
            if ($tipo !== 'salida') $this->adjust($product,$dest,$qty);
            $s=$db->prepare('INSERT INTO movimientos(tipo,producto_id,almacen_origen_id,almacen_destino_id,cantidad,usuario_id) VALUES(?,?,?,?,?,?)'); $s->execute([$tipo,$product,$origin,$dest,$qty,$userId]);
            $db->commit(); return (int)$db->lastInsertId();
        } catch (\Throwable $e) { $db->rollBack(); throw $e; }
    }
    private function adjust(int $product, ?int $warehouse, int $delta): bool {
        if (!$warehouse) throw new \DomainException('Almacén requerido'); $db=Database::connection();
        $s=$db->prepare('INSERT INTO existencias(producto_id,almacen_id,cantidad) VALUES(?,?,GREATEST(0,?)) ON DUPLICATE KEY UPDATE cantidad=cantidad+VALUES(cantidad)');
        if ($delta < 0) { $check=$db->prepare('SELECT cantidad FROM existencias WHERE producto_id=? AND almacen_id=? FOR UPDATE'); $check->execute([$product,$warehouse]); if ((int)$check->fetchColumn() < abs($delta)) return false; }
        $s->execute([$product,$warehouse,$delta]); return true;
    }
    public function report(): array { return Database::connection()->query('SELECT m.*,p.nombre producto FROM movimientos m JOIN productos p ON p.id=m.producto_id ORDER BY m.creado_en DESC')->fetchAll(\PDO::FETCH_ASSOC); }
}

