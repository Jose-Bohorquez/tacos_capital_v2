<?php

/** Compras a proveedores. Cada compra activa suma stock; anular la reversa. Nada se borra. */
final class Purchase extends Model
{
    /**
     * $cab: fecha (Y-m-d), proveedor, observaciones.
     * $items: product_id (0 = producto nuevo), nombre, category_id, cantidad, costo, precio_venta (opcional).
     * Los productos nuevos nacen sin publicar en la web (publicado = 0). Devuelve el id de la compra.
     */
    public function crear(array $cab, array $items, int $adminId, ?int $reemplazaId = null): int
    {
        if (!$items) { throw new InvalidArgumentException('Agrega al menos un producto.'); }
        $fecha = DateTime::createFromFormat('Y-m-d', (string) $cab['fecha']);
        if (!$fecha || $fecha->format('Y-m-d') !== $cab['fecha']) { throw new InvalidArgumentException('Fecha inválida.'); }

        return $this->enTransaccion(function () use ($cab, $items, $adminId, $reemplazaId) {
            $total = 0.0;
            foreach ($items as $it) { $total += $it['cantidad'] * $it['costo']; }

            $this->db->prepare(
                'INSERT INTO purchases (fecha, proveedor, observaciones, total, reemplaza_id, admin_id, created_at)
                 VALUES (:f, :p, :o, :t, :r, :a, NOW())'
            )->execute([
                'f' => $cab['fecha'], 'p' => $cab['proveedor'] ?: null, 'o' => $cab['observaciones'] ?: null,
                't' => $total, 'r' => $reemplazaId, 'a' => $adminId,
            ]);
            $compraId = (int) $this->db->lastInsertId();

            $inv = new Inventory();
            $productos = new Product();
            foreach ($items as $it) {
                if ($it['cantidad'] < 1 || $it['costo'] <= 0) { throw new InvalidArgumentException('Cantidad y costo deben ser mayores que 0.'); }
                $pid = (int) $it['product_id'];
                $vid = !empty($it['variant_id']) ? (int) $it['variant_id'] : null;
                if ($pid !== 0) {
                    $tv = $this->db->prepare('SELECT variante_tipo, nombre FROM products WHERE id = :id');
                    $tv->execute(['id' => $pid]);
                    $pv = $tv->fetch();
                    if ($pv && $pv['variante_tipo'] !== null && $vid === null) { throw new InvalidArgumentException('"' . $pv['nombre'] . '" tiene variantes: elige cuál compras.'); }
                    if ($pv && $pv['variante_tipo'] === null) { $vid = null; }
                }
                if ($pid === 0) {
                    $vid = null;
                    if ($it['nombre'] === '') { throw new InvalidArgumentException('Falta el nombre del producto nuevo.'); }
                    $pid = $productos->create($it['nombre'], $productos->generarSlugUnico($it['nombre']), '', $it['precio_venta'], false, $it['category_id']);
                    $this->db->prepare('UPDATE products SET publicado = 0 WHERE id = :id')->execute(['id' => $pid]);
                } elseif ($it['precio_venta'] !== null) {
                    $this->db->prepare('UPDATE products SET precio = :p, updated_at = NOW() WHERE id = :id')->execute(['p' => $it['precio_venta'], 'id' => $pid]);
                }

                $this->db->prepare(
                    'INSERT INTO purchase_items (purchase_id, product_id, variant_id, cantidad, costo_unitario, precio_venta, subtotal)
                     VALUES (:c, :p, :vi, :q, :u, :v, :s)'
                )->execute(['c' => $compraId, 'p' => $pid, 'vi' => $vid, 'q' => $it['cantidad'], 'u' => $it['costo'], 'v' => $it['precio_venta'], 's' => $it['cantidad'] * $it['costo']]);

                $inv->entradaCompra($pid, $it['cantidad'], $it['costo'], $adminId, $compraId, $vid);
            }
            return $compraId;
        });
    }

    /** Anula: reversa el stock de cada línea y marca la compra. Falla (sin cambios) si la mercancía ya salió. */
    public function anular(int $id, string $motivo, int $adminId): void
    {
        $this->enTransaccion(function () use ($id, $motivo, $adminId) {
            $stmt = $this->db->prepare('SELECT estado FROM purchases WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $estado = $stmt->fetchColumn();
            if ($estado === false) { throw new RuntimeException('Compra inexistente.'); }
            if ($estado !== 'activa') { throw new RuntimeException('La compra ya está anulada.'); }

            $inv = new Inventory();
            foreach ($this->items($id) as $it) {
                $inv->reversaCompra((int) $it['product_id'], (int) $it['cantidad'], (float) $it['costo_unitario'], $adminId, $id, $it['variant_id'] !== null ? (int) $it['variant_id'] : null);
            }
            $this->db->prepare(
                "UPDATE purchases SET estado = 'anulada', motivo_anulacion = :m, anulada_at = NOW(), anulada_por = :a WHERE id = :id"
            )->execute(['m' => $motivo, 'a' => $adminId, 'id' => $id]);
        });
    }

    /** Corrección = anular la original y registrar una nueva enlazada (trazabilidad completa). */
    public function corregir(int $id, array $cab, array $items, string $motivo, int $adminId): int
    {
        return $this->enTransaccion(function () use ($id, $cab, $items, $motivo, $adminId) {
            $this->anular($id, 'Corregida: ' . $motivo, $adminId);
            return $this->crear($cab, $items, $adminId, $id);
        });
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, a.username AS usuario, x.username AS anulo
             FROM purchases p LEFT JOIN admins a ON a.id = p.admin_id LEFT JOIN admins x ON x.id = p.anulada_por WHERE p.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $c = $stmt->fetch();
        if (!$c) { return null; }
        $c['items'] = $this->items($id);
        return $c;
    }

    public function items(int $compraId): array
    {
        $stmt = $this->db->prepare(
            'SELECT i.*, pr.nombre, v.etiqueta AS variante FROM purchase_items i JOIN products pr ON pr.id = i.product_id LEFT JOIN product_variants v ON v.id = i.variant_id WHERE i.purchase_id = :id ORDER BY i.id'
        );
        $stmt->execute(['id' => $compraId]);
        return $stmt->fetchAll();
    }

    /** Filtros: desde, hasta (Y-m-d), producto (id), proveedor (texto). Incluye anuladas, marcadas por estado. */
    public function lista(array $f, int $limite = 200): array
    {
        [$where, $par] = $this->filtros($f);
        $stmt = $this->db->prepare(
            "SELECT p.id, p.fecha, p.proveedor, p.total, p.estado, p.reemplaza_id,
                    (SELECT COUNT(*) FROM purchase_items i WHERE i.purchase_id = p.id) AS lineas,
                    (SELECT COALESCE(SUM(i.cantidad),0) FROM purchase_items i WHERE i.purchase_id = p.id) AS unidades
             FROM purchases p $where ORDER BY p.fecha DESC, p.id DESC LIMIT $limite"
        );
        $stmt->execute($par);
        return $stmt->fetchAll();
    }

    /** Total invertido y número de compras activas con los mismos filtros. */
    public function resumen(array $f): array
    {
        [$where, $par] = $this->filtros($f);
        $stmt = $this->db->prepare("SELECT COUNT(*) n, COALESCE(SUM(p.total),0) total FROM purchases p $where" . ($where ? ' AND' : ' WHERE') . " p.estado = 'activa'");
        $stmt->execute($par);
        return $stmt->fetch();
    }

    public function proveedores(): array
    {
        return $this->db->query("SELECT DISTINCT proveedor FROM purchases WHERE proveedor IS NOT NULL AND proveedor <> '' ORDER BY proveedor")->fetchAll(PDO::FETCH_COLUMN);
    }

    private function filtros(array $f): array
    {
        $w = [];
        $par = [];
        if (!empty($f['desde'])) { $w[] = 'p.fecha >= :desde'; $par['desde'] = $f['desde']; }
        if (!empty($f['hasta'])) { $w[] = 'p.fecha <= :hasta'; $par['hasta'] = $f['hasta']; }
        if (!empty($f['proveedor'])) { $w[] = 'p.proveedor LIKE :prov'; $par['prov'] = '%' . $f['proveedor'] . '%'; }
        if (!empty($f['producto'])) { $w[] = 'EXISTS (SELECT 1 FROM purchase_items i WHERE i.purchase_id = p.id AND i.product_id = :prod)'; $par['prod'] = (int) $f['producto']; }
        return [$w ? 'WHERE ' . implode(' AND ', $w) : '', $par];
    }

}
