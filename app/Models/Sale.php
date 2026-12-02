<?php

/** Ventas de todos los canales. Descuentan stock; anular o corregir lo reingresa. Nada se borra. */
final class Sale extends Model
{
    public const CANALES = ['web' => 'Página web', 'fisico' => 'Punto físico', 'redes' => 'Redes sociales'];
    public const PAGOS = ['efectivo' => 'Efectivo', 'transferencia' => 'Transferencia', 'nequi' => 'Nequi', 'daviplata' => 'Daviplata', 'tarjeta' => 'Tarjeta', 'addi' => 'Addi', 'otro' => 'Otro'];
    /** Descuento máximo (% sobre el precio de catálogo) que un vendedor puede aplicar sin un admin. */
    public const LIMITE_DESCUENTO_VENDEDOR = 10.0;

    /**
     * Cálculo puro (sin BD). $lineas: precio (?float catálogo), cantidad, costo (?float), modo, valor.
     * modo de línea: ninguno | valor (COP, total de la línea) | porcentaje | precio_final (unitario).
     * modo global: ninguno | valor | porcentaje, sobre la suma de líneas.
     */
    public static function calcular(array $lineas, string $modoGlobal = 'ninguno', float $valorGlobal = 0.0): array
    {
        $out = [];
        $bruto = $subtotal = 0.0;
        foreach ($lineas as $i => $l) {
            $cant = (int) $l['cantidad'];
            $valor = max(0.0, (float) $l['valor']);
            $modo = $l['modo'];
            if ($l['precio'] === null && $modo !== 'precio_final') {
                throw new InvalidArgumentException('El producto no tiene precio: indica el precio final de la línea ' . ($i + 1) . '.');
            }
            $original = $l['precio'] ?? $valor;
            $gross = $original * $cant;
            $desc = 0.0;
            $sub = $gross;
            if ($modo === 'valor') {
                $desc = min($valor, $gross);
                $sub = $gross - $desc;
            } elseif ($modo === 'porcentaje') {
                if ($valor > 100) { throw new InvalidArgumentException('El porcentaje no puede pasar de 100.'); }
                $desc = round($gross * $valor / 100, 2);
                $sub = $gross - $desc;
            } elseif ($modo === 'precio_final') {
                $sub = $valor * $cant;
                $desc = max(0.0, $gross - $sub);
            }
            $out[$i] = ['original' => round($original, 2), 'cantidad' => $cant, 'descuento' => round($desc, 2), 'subtotal' => round($sub, 2), 'costo' => $l['costo']];
            $bruto += $gross;
            $subtotal += $sub;
        }

        $dg = 0.0;
        if ($modoGlobal === 'valor') { $dg = min(max(0.0, $valorGlobal), $subtotal); }
        if ($modoGlobal === 'porcentaje') {
            if ($valorGlobal > 100) { throw new InvalidArgumentException('El porcentaje no puede pasar de 100.'); }
            $dg = round($subtotal * max(0.0, $valorGlobal) / 100, 2);
        }
        $total = round($subtotal - $dg, 2);

        $costo = 0.0;
        $sinCosto = 0;
        $bajoCosto = [];
        foreach ($out as $i => $l) {
            if ($l['costo'] === null) { $sinCosto++; continue; }
            $costoLinea = $l['costo'] * $l['cantidad'];
            $costo += $costoLinea;
            $neto = $l['subtotal'] - ($subtotal > 0 ? $dg * $l['subtotal'] / $subtotal : 0.0);
            if ($neto < $costoLinea - 0.005) { $bajoCosto[] = $i; }
        }
        return [
            'lineas' => $out, 'bruto' => round($bruto, 2), 'subtotal' => round($subtotal, 2), 'descuento_global' => round($dg, 2),
            'total' => $total, 'costo_total' => round($costo, 2), 'sin_costo' => $sinCosto, 'bajo_costo' => $bajoCosto,
            'utilidad' => round($total - $costo, 2),
            'pct_descuento' => $bruto > 0 ? max(0.0, round(($bruto - $total) / $bruto * 100, 2)) : 0.0,
        ];
    }

    /**
     * $cab: fecha, canal, medio_pago, cliente_nombre, cliente_contacto, observaciones, motivo_descuento, modo_global, valor_global.
     * $items: product_id, cantidad, modo, valor. $o: es_admin, sin_stock (admin autoriza stock negativo), bajo_costo (admin confirma).
     * Devuelve el id de la venta. Todo o nada: cualquier fallo revierte stock y registros.
     */
    public function crear(array $cab, array $items, array $o, int $adminId, ?int $reemplazaId = null): int
    {
        if (!$items) { throw new InvalidArgumentException('Agrega al menos un producto.'); }
        if (!isset(self::CANALES[$cab['canal']])) { throw new InvalidArgumentException('Canal de venta inválido.'); }
        if (!isset(self::PAGOS[$cab['medio_pago']])) { throw new InvalidArgumentException('Medio de pago inválido.'); }
        $f = DateTime::createFromFormat('Y-m-d', (string) $cab['fecha']);
        if (!$f || $f->format('Y-m-d') !== $cab['fecha']) { throw new InvalidArgumentException('Fecha inválida.'); }

        return $this->enTransaccion(function () use ($cab, $items, $o, $adminId, $reemplazaId) {
            $ids = array_values(array_unique(array_column($items, 'product_id')));
            $in = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $this->db->prepare("SELECT id, nombre, precio, costo FROM products WHERE id IN ($in) ORDER BY id FOR UPDATE");
            $stmt->execute($ids);
            $prods = [];
            foreach ($stmt->fetchAll() as $p) { $prods[(int) $p['id']] = $p; }

            $lineas = [];
            foreach ($items as $it) {
                $p = $prods[(int) $it['product_id']] ?? throw new InvalidArgumentException('Producto inexistente.');
                if ($it['cantidad'] < 1) { throw new InvalidArgumentException('La cantidad de "' . $p['nombre'] . '" debe ser al menos 1.'); }
                $lineas[] = [
                    'precio' => $p['precio'] === null ? null : (float) $p['precio'], 'cantidad' => $it['cantidad'],
                    'costo' => $p['costo'] === null ? null : (float) $p['costo'], 'modo' => $it['modo'], 'valor' => $it['valor'],
                ];
            }
            $c = self::calcular($lineas, $cab['modo_global'], $cab['valor_global']);

            $hayDescuento = $c['pct_descuento'] > 0;
            if ($hayDescuento && $cab['motivo_descuento'] === '') {
                throw new InvalidArgumentException('Indica el motivo del descuento.');
            }
            if (!$o['es_admin'] && $c['pct_descuento'] > self::LIMITE_DESCUENTO_VENDEDOR) {
                throw new InvalidArgumentException('Descuentos mayores al ' . self::LIMITE_DESCUENTO_VENDEDOR . ' % necesitan autorización de un admin (este es ' . $c['pct_descuento'] . ' %).');
            }
            if ($c['bajo_costo']) {
                $nombres = implode(', ', array_map(fn($i) => '"' . $prods[(int) $items[$i]['product_id']]['nombre'] . '"', $c['bajo_costo']));
                if (!$o['es_admin']) { throw new InvalidArgumentException("Venta por debajo del costo ($nombres): requiere un admin."); }
                if (!$o['bajo_costo']) { throw new InvalidArgumentException("Venta por debajo del costo ($nombres). Marca la casilla para confirmarla."); }
            }

            $this->db->prepare(
                'INSERT INTO sales (fecha, canal, medio_pago, cliente_nombre, cliente_contacto, observaciones, bruto, descuento_global, motivo_descuento,
                                    autorizado_por, total, costo_total, lineas_sin_costo, reemplaza_id, admin_id, created_at)
                 VALUES (:f,:ca,:mp,:cn,:cc,:ob,:br,:dg,:md,:au,:to,:ct,:sc,:re,:ad,NOW())'
            )->execute([
                'f' => $cab['fecha'], 'ca' => $cab['canal'], 'mp' => $cab['medio_pago'],
                'cn' => $cab['cliente_nombre'] ?: null, 'cc' => $cab['cliente_contacto'] ?: null, 'ob' => $cab['observaciones'] ?: null,
                'br' => $c['bruto'], 'dg' => $c['descuento_global'], 'md' => $hayDescuento ? $cab['motivo_descuento'] : null,
                'au' => $hayDescuento && $o['es_admin'] ? $adminId : null, 'to' => $c['total'], 'ct' => $c['costo_total'],
                'sc' => $c['sin_costo'], 're' => $reemplazaId, 'ad' => $adminId,
            ]);
            $ventaId = (int) $this->db->lastInsertId();

            $inv = new Inventory();
            foreach ($items as $i => $it) {
                $l = $c['lineas'][$i];
                $this->db->prepare(
                    'INSERT INTO sale_items (sale_id, product_id, cantidad, precio_original, descuento, subtotal, costo_unitario)
                     VALUES (:s,:p,:q,:po,:d,:st,:cu)'
                )->execute(['s' => $ventaId, 'p' => $it['product_id'], 'q' => $it['cantidad'], 'po' => $l['original'], 'd' => $l['descuento'], 'st' => $l['subtotal'], 'cu' => $l['costo']]);
                $inv->salidaVenta((int) $it['product_id'], (int) $it['cantidad'], $adminId, $ventaId, $o['es_admin'] && $o['sin_stock']);
            }
            return $ventaId;
        });
    }

    /** Anula y reingresa el stock de cada línea. */
    public function anular(int $id, string $motivo, int $adminId): void
    {
        $this->enTransaccion(function () use ($id, $motivo, $adminId) {
            $stmt = $this->db->prepare('SELECT estado FROM sales WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $estado = $stmt->fetchColumn();
            if ($estado === false) { throw new RuntimeException('Venta inexistente.'); }
            if ($estado !== 'activa') { throw new RuntimeException('La venta ya está anulada.'); }

            $inv = new Inventory();
            foreach ($this->items($id) as $it) {
                $inv->reversaVenta((int) $it['product_id'], (int) $it['cantidad'], $adminId, $id);
            }
            $this->db->prepare("UPDATE sales SET estado = 'anulada', motivo_anulacion = :m, anulada_at = NOW(), anulada_por = :a WHERE id = :id")
                ->execute(['m' => $motivo, 'a' => $adminId, 'id' => $id]);
        });
    }

    /** Corrección = anular la original y registrar una nueva enlazada. */
    public function corregir(int $id, array $cab, array $items, array $o, string $motivo, int $adminId): int
    {
        return $this->enTransaccion(function () use ($id, $cab, $items, $o, $motivo, $adminId) {
            $this->anular($id, 'Corregida: ' . $motivo, $adminId);
            return $this->crear($cab, $items, $o, $adminId, $id);
        });
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT s.*, a.username AS usuario, x.username AS anulo, au.username AS autorizo
             FROM sales s LEFT JOIN admins a ON a.id = s.admin_id LEFT JOIN admins x ON x.id = s.anulada_por LEFT JOIN admins au ON au.id = s.autorizado_por
             WHERE s.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $v = $stmt->fetch();
        if (!$v) { return null; }
        $v['items'] = $this->items($id);
        return $v;
    }

    public function items(int $ventaId): array
    {
        $stmt = $this->db->prepare('SELECT i.*, p.nombre FROM sale_items i JOIN products p ON p.id = i.product_id WHERE i.sale_id = :id ORDER BY i.id');
        $stmt->execute(['id' => $ventaId]);
        return $stmt->fetchAll();
    }

    /** Filtros: desde, hasta, canal, producto. */
    public function lista(array $f, int $limite = 200): array
    {
        [$where, $par] = $this->filtros($f);
        $stmt = $this->db->prepare(
            "SELECT s.id, s.fecha, s.canal, s.medio_pago, s.cliente_nombre, s.total, s.bruto, s.costo_total, s.lineas_sin_costo, s.estado, s.reemplaza_id,
                    GREATEST(s.bruto - s.total, 0) AS descuento,
                    (SELECT COALESCE(SUM(i.cantidad),0) FROM sale_items i WHERE i.sale_id = s.id) AS unidades
             FROM sales s $where ORDER BY s.fecha DESC, s.id DESC LIMIT $limite"
        );
        $stmt->execute($par);
        return $stmt->fetchAll();
    }

    /** Totales de ventas activas con los mismos filtros, y desglose por canal. */
    public function resumen(array $f): array
    {
        [$where, $par] = $this->filtros($f);
        $w = ($where ? $where . ' AND' : 'WHERE') . " s.estado = 'activa'";
        $stmt = $this->db->prepare("SELECT COUNT(*) n, COALESCE(SUM(total),0) total, COALESCE(SUM(GREATEST(bruto - total,0)),0) descuentos, COALESCE(SUM(costo_total),0) costo, COALESCE(SUM(lineas_sin_costo),0) sin_costo FROM sales s $w");
        $stmt->execute($par);
        $r = $stmt->fetch();
        $stmt = $this->db->prepare("SELECT canal, COUNT(*) n, SUM(total) total FROM sales s $w GROUP BY canal");
        $stmt->execute($par);
        $r['canales'] = array_column($stmt->fetchAll(), null, 'canal');
        return $r;
    }

    private function filtros(array $f): array
    {
        $w = [];
        $par = [];
        if (!empty($f['desde'])) { $w[] = 's.fecha >= :desde'; $par['desde'] = $f['desde']; }
        if (!empty($f['hasta'])) { $w[] = 's.fecha <= :hasta'; $par['hasta'] = $f['hasta']; }
        if (!empty($f['canal']) && isset(self::CANALES[$f['canal']])) { $w[] = 's.canal = :canal'; $par['canal'] = $f['canal']; }
        if (!empty($f['producto'])) { $w[] = 'EXISTS (SELECT 1 FROM sale_items i WHERE i.sale_id = s.id AND i.product_id = :prod)'; $par['prod'] = (int) $f['producto']; }
        return [$w ? 'WHERE ' . implode(' AND ', $w) : '', $par];
    }

    private function enTransaccion(callable $fn): mixed
    {
        $propia = !$this->db->inTransaction();
        if ($propia) { $this->db->beginTransaction(); }
        try {
            $r = $fn();
            if ($propia) { $this->db->commit(); }
            return $r;
        } catch (Throwable $e) {
            if ($propia && $this->db->inTransaction()) { $this->db->rollBack(); }
            throw $e;
        }
    }
}
