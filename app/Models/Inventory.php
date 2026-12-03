<?php

/** Libro de movimientos de stock. Todo cambio de existencias pasa por mover(). */
final class Inventory extends Model
{
    /**
     * Aplica $delta al stock del producto y registra el movimiento, en transacción con bloqueo de fila.
     * $costo (opcional) actualiza products.costo (último costo; el promedio ponderado llega con Compras).
     * Devuelve el stock resultante.
     */
    public function mover(int $productId, string $tipo, int $delta, ?string $motivo, ?int $adminId, ?float $costo = null, ?string $refTipo = null, ?int $refId = null, ?float $costoMov = null, ?int $variantId = null): int
    {
        $propia = !$this->db->inTransaction();
        if ($propia) { $this->db->beginTransaction(); }
        try {
            $stmt = $this->db->prepare('SELECT stock, variante_tipo, nombre FROM products WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $productId]);
            $fila = $stmt->fetch();
            if (!$fila) { throw new RuntimeException('Producto inexistente'); }
            $actual = $fila['stock'];
            $nuevo = (int) $actual + $delta;

            // Productos con variantes: compras, ventas y servicios exigen variante. Ajustes y anulaciones sin variante van al "stock sin asignar".
            if ($variantId === null && $fila['variante_tipo'] !== null && in_array($tipo, ['compra', 'venta', 'servicio'], true)) {
                throw new RuntimeException('"' . $fila['nombre'] . '" tiene variantes: elige cuál.');
            }
            if ($variantId !== null) {
                if ($fila['variante_tipo'] === null) { throw new RuntimeException('"' . $fila['nombre'] . '" no tiene variantes.'); }
                $v = $this->db->prepare('SELECT stock FROM product_variants WHERE id = :v AND product_id = :p FOR UPDATE');
                $v->execute(['v' => $variantId, 'p' => $productId]);
                $vs = $v->fetchColumn();
                if ($vs === false) { throw new RuntimeException('La variante no pertenece a "' . $fila['nombre'] . '".'); }
                $this->db->prepare('UPDATE product_variants SET stock = :s WHERE id = :v')->execute(['s' => (int) $vs + $delta, 'v' => $variantId]);
            }

            $this->db->prepare('UPDATE products SET stock = :s' . ($costo !== null ? ', costo = :c' : '') . ' WHERE id = :id')
                ->execute(['s' => $nuevo, 'id' => $productId] + ($costo !== null ? ['c' => $costo] : []));
            $this->db->prepare(
                'INSERT INTO stock_movements (product_id, variant_id, tipo, cantidad, stock_resultante, costo_unitario, motivo, ref_tipo, ref_id, admin_id, created_at)
                 VALUES (:p, :vi, :t, :q, :r, :cu, :m, :rt, :ri, :a, NOW())'
            )->execute(['p' => $productId, 'vi' => $variantId, 't' => $tipo, 'q' => $delta, 'r' => $nuevo, 'cu' => $costoMov ?? $costo, 'm' => $motivo, 'rt' => $refTipo, 'ri' => $refId, 'a' => $adminId]);

            if ($propia) { $this->db->commit(); }
            return $nuevo;
        } catch (Throwable $e) {
            if ($propia && $this->db->inTransaction()) { $this->db->rollBack(); }
            throw $e;
        }
    }

    /** Fija el stock a $nuevo (conteo físico) como movimiento 'ajuste'. No hace nada si no cambia. */
    public function fijarStock(int $productId, int $nuevo, string $motivo, ?int $adminId, ?int $variantId = null): void
    {
        $propia = !$this->db->inTransaction(); // el controlador puede envolverlo en su propia transacción
        if ($propia) { $this->db->beginTransaction(); }
        try {
            if ($variantId !== null) {
                $stmt = $this->db->prepare('SELECT stock FROM product_variants WHERE id = :v AND product_id = :p FOR UPDATE');
                $stmt->execute(['v' => $variantId, 'p' => $productId]);
            } else {
                $stmt = $this->db->prepare('SELECT stock FROM products WHERE id = :id FOR UPDATE');
                $stmt->execute(['id' => $productId]);
            }
            $actual = $stmt->fetchColumn();
            if ($actual !== false && (int) $actual !== $nuevo) {
                $this->mover($productId, 'ajuste', $nuevo - (int) $actual, $motivo, $adminId, null, null, null, null, $variantId);
            }
            if ($propia) { $this->db->commit(); }
        } catch (Throwable $e) {
            if ($propia && $this->db->inTransaction()) { $this->db->rollBack(); }
            throw $e;
        }
    }

    /**
     * Entrada por compra: suma stock y recalcula products.costo como promedio ponderado.
     * Si el producto no tenía costo (o stock <= 0) el nuevo costo es el de la compra.
     */
    public function entradaCompra(int $productId, int $cantidad, float $costoUnit, ?int $adminId, int $compraId, ?int $variantId = null): void
    {
        $this->enTransaccion(function () use ($productId, $cantidad, $costoUnit, $adminId, $compraId, $variantId) {
            [$stock, $costo] = $this->bloquear($productId);
            $nuevo = ($costo === null || $stock <= 0)
                ? $costoUnit
                : round(($stock * $costo + $cantidad * $costoUnit) / ($stock + $cantidad), 2);
            $this->mover($productId, 'compra', $cantidad, "Compra #$compraId", $adminId, $nuevo, 'compra', $compraId, $costoUnit, $variantId);
        });
    }

    /**
     * Reversa de una compra anulada: resta stock y deshace el promedio ponderado.
     * shortcut: el des-promedio es exacto solo si no hubo otras compras con otro costo entre medias; si da <= 0 se conserva el costo.
     * Lanza RuntimeException si ya se vendió parte de lo comprado (stock < cantidad).
     */
    public function reversaCompra(int $productId, int $cantidad, float $costoUnit, ?int $adminId, int $compraId, ?int $variantId = null): void
    {
        $this->enTransaccion(function () use ($productId, $cantidad, $costoUnit, $adminId, $compraId, $variantId) {
            [$stock, $costo] = $this->bloquear($productId);
            $stockLinea = $variantId !== null ? $this->stockVariante($productId, $variantId) : $stock;
            if ($stockLinea < $cantidad) {
                throw new RuntimeException('Ya se vendió o ajustó parte de esa mercancía (stock actual ' . $stockLinea . ', se necesitan ' . $cantidad . ').');
            }
            $restante = $stock - $cantidad;
            $nuevo = $costo;
            if ($costo !== null && $restante > 0) {
                $calc = round(($stock * $costo - $cantidad * $costoUnit) / $restante, 2);
                $nuevo = $calc > 0 ? $calc : $costo;
            }
            $this->mover($productId, 'anulacion', -$cantidad, "Anulación compra #$compraId", $adminId, $nuevo, 'compra', $compraId, $costoUnit, $variantId);
        });
    }

    /** Salida por venta. Sin $permitirNegativo, lanza RuntimeException si no alcanza el stock. */
    public function salidaVenta(int $productId, int $cantidad, ?int $adminId, int $ventaId, bool $permitirNegativo = false, ?int $variantId = null): void
    {
        $this->enTransaccion(function () use ($productId, $cantidad, $adminId, $ventaId, $permitirNegativo, $variantId) {
            [$stock] = $this->bloquear($productId);
            if ($variantId !== null) { $stock = $this->stockVariante($productId, $variantId); }
            if (!$permitirNegativo && $stock < $cantidad) {
                $n = $this->db->prepare('SELECT nombre FROM products WHERE id = :id');
                $n->execute(['id' => $productId]);
                throw new RuntimeException('Stock insuficiente de "' . $n->fetchColumn() . '" (hay ' . $stock . ', pides ' . $cantidad . ').');
            }
            $this->mover($productId, 'venta', -$cantidad, "Venta #$ventaId", $adminId, null, 'venta', $ventaId, null, $variantId);
        });
    }

    /** Insumo consumido por un servicio. Mismas reglas de stock que salidaVenta(). */
    public function salidaServicio(int $productId, int $cantidad, ?int $adminId, int $servicioId, bool $permitirNegativo = false, ?int $variantId = null): void
    {
        $this->enTransaccion(function () use ($productId, $cantidad, $adminId, $servicioId, $permitirNegativo, $variantId) {
            [$stock] = $this->bloquear($productId);
            if ($variantId !== null) { $stock = $this->stockVariante($productId, $variantId); }
            if (!$permitirNegativo && $stock < $cantidad) {
                $n = $this->db->prepare('SELECT nombre FROM products WHERE id = :id');
                $n->execute(['id' => $productId]);
                throw new RuntimeException('Stock insuficiente del insumo "' . $n->fetchColumn() . '" (hay ' . $stock . ', se usan ' . $cantidad . ').');
            }
            $this->mover($productId, 'servicio', -$cantidad, "Servicio #$servicioId", $adminId, null, 'servicio', $servicioId, null, $variantId);
        });
    }

    /** Reingreso de insumos de un servicio anulado. */
    public function reversaServicio(int $productId, int $cantidad, ?int $adminId, int $servicioId, ?int $variantId = null): void
    {
        $this->mover($productId, 'anulacion', $cantidad, "Anulación servicio #$servicioId", $adminId, null, 'servicio', $servicioId, null, $variantId);
    }

    /** Reingreso por venta anulada. No toca el costo del producto. */
    public function reversaVenta(int $productId, int $cantidad, ?int $adminId, int $ventaId, ?int $variantId = null): void
    {
        $this->mover($productId, 'anulacion', $cantidad, "Anulación venta #$ventaId", $adminId, null, 'venta', $ventaId, null, $variantId);
    }

    /** Stock de una variante con la fila bloqueada. Lanza si no pertenece al producto. */
    private function stockVariante(int $productId, int $variantId): int
    {
        $stmt = $this->db->prepare('SELECT stock FROM product_variants WHERE id = :v AND product_id = :p FOR UPDATE');
        $stmt->execute(['v' => $variantId, 'p' => $productId]);
        $s = $stmt->fetchColumn();
        if ($s === false) { throw new RuntimeException('La variante no pertenece al producto.'); }
        return (int) $s;
    }

    /** @return array{0:int,1:?float} stock y costo con la fila bloqueada */
    private function bloquear(int $productId): array
    {
        $stmt = $this->db->prepare('SELECT stock, costo FROM products WHERE id = :id FOR UPDATE');
        $stmt->execute(['id' => $productId]);
        $r = $stmt->fetch();
        if (!$r) { throw new RuntimeException('Producto inexistente'); }
        return [(int) $r['stock'], $r['costo'] === null ? null : (float) $r['costo']];
    }


    public function lista(string $busqueda = '', string $filtro = ''): array
    {
        $where = [];
        $par = [];
        if ($busqueda !== '') { $where[] = 'p.nombre LIKE :q'; $par['q'] = '%' . $busqueda . '%'; }
        if ($filtro === 'agotados') { $where[] = 'p.stock <= 0'; }
        if ($filtro === 'bajos') { $where[] = 'p.stock_minimo > 0 AND p.stock <= p.stock_minimo'; }
        if ($filtro === 'sin_costo') { $where[] = 'p.costo IS NULL'; }
        if ($filtro === 'ocultos') { $where[] = 'p.publicado = 0'; }
        $sql = 'SELECT p.id, p.nombre, p.precio, p.costo, p.stock, p.stock_minimo, p.publicado, p.variante_tipo, c.nombre AS categoria
                FROM products p LEFT JOIN categories c ON c.id = p.category_id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY p.nombre';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($par);
        $filas = $stmt->fetchAll();
        $porProducto = [];
        foreach ($this->db->query('SELECT id, product_id, etiqueta, stock FROM product_variants WHERE activo = 1 ORDER BY orden, id')->fetchAll() as $v) {
            $porProducto[(int) $v['product_id']][] = ['id' => (int) $v['id'], 'e' => $v['etiqueta'], 's' => (int) $v['stock']];
        }
        foreach ($filas as &$f) { $f['variantes'] = $porProducto[(int) $f['id']] ?? []; }
        return $filas;
    }

    /** Atributos data-* de un <option> de producto para el selector de variante (ver admin-variante-linea.js). */
    public static function attrsVariantes(array $p): string
    {
        if (empty($p['variantes'])) { return ''; }
        $t = ['color' => 'Color', 'talla' => 'Tamaño'][$p['variante_tipo'] ?? ''] ?? 'Opción';
        return ' data-vtipo="' . htmlspecialchars($t, ENT_QUOTES) . '" data-variantes="' . htmlspecialchars(json_encode($p['variantes'], JSON_UNESCAPED_UNICODE), ENT_QUOTES) . '"';
    }

    /** Totales: valor al costo (solo productos con costo), valor potencial de venta, conteos. */
    public function resumen(): array
    {
        return $this->db->query(
            'SELECT COUNT(*) productos, COALESCE(SUM(stock),0) unidades,
                    COALESCE(SUM(CASE WHEN costo IS NOT NULL THEN stock*costo END),0) valor_costo,
                    COALESCE(SUM(stock*precio),0) valor_venta,
                    COALESCE(SUM(CASE WHEN costo IS NOT NULL THEN stock*precio END),0) venta_con_costo,
                    SUM(stock <= 0) agotados, SUM(stock_minimo > 0 AND stock <= stock_minimo) bajos,
                    SUM(costo IS NULL) sin_costo, SUM(publicado = 0) ocultos
             FROM products'
        )->fetch();
    }

    /** Historial de movimientos, más recientes primero. Filtros opcionales: producto, rango de fechas y tipo. */
    public function movimientos(int $limite = 100, ?int $productId = null, string $desde = '', string $hasta = '', string $tipo = ''): array
    {
        $w = [];
        $par = [];
        if ($productId) { $w[] = 'm.product_id = :pid'; $par['pid'] = $productId; }
        if ($desde !== '') { $w[] = 'm.created_at >= :d'; $par['d'] = $desde . ' 00:00:00'; }
        if ($hasta !== '') { $w[] = 'm.created_at <= :h'; $par['h'] = $hasta . ' 23:59:59'; }
        if ($tipo !== '') { $w[] = 'm.tipo = :t'; $par['t'] = $tipo; }
        $stmt = $this->db->prepare(
            'SELECT m.*, p.nombre, v.etiqueta AS variante, a.username FROM stock_movements m
             JOIN products p ON p.id = m.product_id LEFT JOIN product_variants v ON v.id = m.variant_id LEFT JOIN admins a ON a.id = m.admin_id'
            . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY m.id DESC LIMIT ' . (int) $limite
        );
        $stmt->execute($par);
        return $stmt->fetchAll();
    }
}
