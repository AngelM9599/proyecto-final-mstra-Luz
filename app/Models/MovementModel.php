<?php
namespace App\Models;
use App\Core\Database;
final class MovementModel {
    public function create(array $m, int $userId): int {
        $type = $m['tipo'] ?? '';
        if (!in_array($type, ['entrada','salida','transferencia'], true)) {
            throw new \DomainException('Tipo de movimiento inválido');
        }
        $positive = static function (string $field) use ($m): int {
            $value = filter_var($m[$field] ?? null, FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
            if ($value === false) throw new \DomainException("Valor inválido para $field");
            return $value;
        };
        $qty = $positive('cantidad');
        $product = $positive('producto_id');
        $origin = $type === 'entrada' ? null : $positive('almacen_origen_id');
        $destination = $type === 'salida' ? null : $positive('almacen_destino_id');
        if ($origin !== null && $origin === $destination) {
            throw new \DomainException('Elige almacenes diferentes para la transferencia');
        }

        $db = Database::connection();
        $db->beginTransaction();
        try {
            if ($origin !== null) {
                $debit = $db->prepare('UPDATE existencias SET cantidad=cantidad-?
                    WHERE producto_id=? AND almacen_id=? AND cantidad>=?');
                $debit->execute([$qty, $product, $origin, $qty]);
                if ($debit->rowCount() !== 1) throw new \DomainException('Existencias insuficientes en el almacén de origen');
            }
            if ($destination !== null) {
                $credit = $db->prepare('INSERT INTO existencias(producto_id,almacen_id,cantidad)
                    VALUES(?,?,?) ON DUPLICATE KEY UPDATE cantidad=cantidad+?');
                $credit->execute([$product, $destination, $qty, $qty]);
            }
            $insert = $db->prepare('INSERT INTO movimientos(tipo,producto_id,almacen_origen_id,almacen_destino_id,cantidad,usuario_id)
                VALUES(?,?,?,?,?,?)');
            $insert->execute([$type, $product, $origin, $destination, $qty, $userId]);
            $id = (int)$db->lastInsertId();
            $db->commit();
            return $id;
        } catch (\Throwable $e) {
            $db->rollBack();
            throw $e;
        }
    }
    public function report(): array { return Database::connection()->query('SELECT m.*,p.nombre producto FROM movimientos m JOIN productos p ON p.id=m.producto_id ORDER BY m.creado_en DESC')->fetchAll(\PDO::FETCH_ASSOC); }
}

