<?php

/** Libro de movimientos de stock. Todo cambio de existencias pasa por mover(). */
final class Inventory extends Model
{
    /**
     * Aplica $delta al stock del producto y registra el movimiento, en transacción con bloqueo de fila.
     * $costo (opcional) actualiza products.costo (último costo; el promedio ponderado llega con Compras).
     * Devuelve el stock resultante.
     */
    public function mover(int $productId, string $tipo, int $delta, ?string $motivo, ?int $adminId, ?float $costo = null, ?string $refTipo = null, ?int $refId = null): int
    {
        $propia = !$this->db->inTransaction();
        if ($propia) { $this->db->beginTransaction(); }
        try {
            $stmt = $this->db->prepare('SELECT stock FROM products WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $productId]);
            $actual = $stmt->fetchColumn();
            if ($actual === false) { throw new RuntimeException('Producto inexistente'); }
            $nuevo = (int) $actual + $delta;

            $this->db->prepare('UPDATE products SET stock = :s' . ($costo !== null ? ', costo = :c' : '') . ' WHERE id = :id')
                ->execute(['s' => $nuevo, 'id' => $productId] + ($costo !== null ? ['c' => $costo] : []));
            $this->db->prepare(
                'INSERT INTO stock_movements (product_id, tipo, cantidad, stock_resultante, costo_unitario, motivo, ref_tipo, ref_id, admin_id, created_at)
                 VALUES (:p, :t, :q, :r, :cu, :m, :rt, :ri, :a, NOW())'
            )->execute(['p' => $productId, 't' => $tipo, 'q' => $delta, 'r' => $nuevo, 'cu' => $costo, 'm' => $motivo, 'rt' => $refTipo, 'ri' => $refId, 'a' => $adminId]);

            if ($propia) { $this->db->commit(); }
            return $nuevo;
        } catch (Throwable $e) {
            if ($propia && $this->db->inTransaction()) { $this->db->rollBack(); }
            throw $e;
        }
    }

    /** Fija el stock a $nuevo (conteo físico) como movimiento 'ajuste'. No hace nada si no cambia. */
    public function fijarStock(int $productId, int $nuevo, string $motivo, ?int $adminId): void
    {
        $propia = !$this->db->inTransaction(); // el controlador puede envolverlo en su propia transacción
        if ($propia) { $this->db->beginTransaction(); }
        try {
            $stmt = $this->db->prepare('SELECT stock FROM products WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $productId]);
            $actual = $stmt->fetchColumn();
            if ($actual !== false && (int) $actual !== $nuevo) {
                $this->mover($productId, 'ajuste', $nuevo - (int) $actual, $motivo, $adminId);
            }
            if ($propia) { $this->db->commit(); }
        } catch (Throwable $e) {
            if ($propia && $this->db->inTransaction()) { $this->db->rollBack(); }
            throw $e;
        }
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
        $sql = 'SELECT p.id, p.nombre, p.precio, p.costo, p.stock, p.stock_minimo, p.publicado, c.nombre AS categoria
                FROM products p LEFT JOIN categories c ON c.id = p.category_id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY p.nombre';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($par);
        return $stmt->fetchAll();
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

    public function movimientos(int $limite = 100, ?int $productId = null): array
    {
        $stmt = $this->db->prepare(
            'SELECT m.*, p.nombre, a.username FROM stock_movements m
             JOIN products p ON p.id = m.product_id LEFT JOIN admins a ON a.id = m.admin_id'
            . ($productId ? ' WHERE m.product_id = :pid' : '') . ' ORDER BY m.id DESC LIMIT :l'
        );
        if ($productId) { $stmt->bindValue('pid', $productId, PDO::PARAM_INT); }
        $stmt->bindValue('l', $limite, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
