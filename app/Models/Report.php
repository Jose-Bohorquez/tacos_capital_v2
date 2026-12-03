<?php

/** Consultas de reportes e indicadores. Solo lectura. Todo por rango de fechas (Y-m-d, ambos inclusive) sobre registros activos. */
final class Report extends Model
{
    public const GRUPOS = ['dia' => 'Día', 'semana' => 'Semana', 'mes' => 'Mes', 'anio' => 'Año'];

    /** Indicadores del período: compras, ventas (total y por canal), descuentos, costo vendido, utilidad y servicios. */
    public function resumen(string $d, string $h): array
    {
        $q = fn(string $sql) => $this->fila($sql, [$d, $h]);
        $v = $q("SELECT COUNT(*) n, COALESCE(SUM(total),0) total, COALESCE(SUM(GREATEST(bruto-total,0)),0) descuentos, COALESCE(SUM(costo_total),0) costo, COALESCE(SUM(lineas_sin_costo),0) sin_costo FROM sales WHERE estado='activa' AND fecha BETWEEN ? AND ?");
        $c = $q("SELECT COUNT(*) n, COALESCE(SUM(total),0) total FROM purchases WHERE estado='activa' AND fecha BETWEEN ? AND ?");
        $s = $q("SELECT COUNT(*) n, COALESCE(SUM(valor_recibido),0) ingresos, COALESCE(SUM(descuento),0) descuentos, COALESCE(SUM(costo_insumos),0) costo, COALESCE(SUM(lineas_sin_costo),0) sin_costo FROM services WHERE estado='activa' AND fecha BETWEEN ? AND ?");
        $stmt = $this->db->prepare("SELECT canal, COUNT(*) n, SUM(total) total FROM sales WHERE estado='activa' AND fecha BETWEEN ? AND ? GROUP BY canal");
        $stmt->execute([$d, $h]);
        $canales = array_column($stmt->fetchAll(), null, 'canal');

        $utilProductos = (float) $v['total'] - (float) $v['costo'];
        $utilServicios = (float) $s['ingresos'] - (float) $s['costo'];
        return [
            'compras' => $c, 'ventas' => $v, 'servicios' => $s, 'canales' => $canales,
            'utilidad_productos' => $utilProductos, 'utilidad_servicios' => $utilServicios,
            'utilidad_bruta' => $utilProductos + $utilServicios,
            'ingresos_total' => (float) $v['total'] + (float) $s['ingresos'],
        ];
    }

    /** Ventas, compras y servicios agrupados por día / semana (lunes) / mes / año. */
    public function serie(string $d, string $h, string $grupo): array
    {
        $clave = fn(string $col) => match ($grupo) {
            'semana' => "DATE_SUB($col, INTERVAL WEEKDAY($col) DAY)",
            'mes' => "DATE_FORMAT($col, '%Y-%m')",
            'anio' => "YEAR($col)",
            default => $col,
        };
        $out = [];
        foreach ([['ventas', 'sales', 'total'], ['compras', 'purchases', 'total'], ['servicios', 'services', 'valor_recibido']] as [$k, $tabla, $col]) {
            $stmt = $this->db->prepare("SELECT {$clave('fecha')} AS k, COUNT(*) n, SUM($col) total FROM $tabla WHERE estado='activa' AND fecha BETWEEN ? AND ? GROUP BY k");
            $stmt->execute([$d, $h]);
            foreach ($stmt->fetchAll() as $r) {
                $out[$r['k']] ??= ['k' => (string) $r['k'], 'ventas' => 0.0, 'n_ventas' => 0, 'compras' => 0.0, 'servicios' => 0.0];
                $out[$r['k']][$k] = (float) $r['total'];
                if ($k === 'ventas') { $out[$r['k']]['n_ventas'] = (int) $r['n']; }
            }
        }
        ksort($out);
        return array_values($out);
    }

    /** Productos vendidos en el período. $orden: unidades | utilidad. Utilidad solo con líneas de costo conocido (antes del descuento global). */
    public function productos(string $d, string $h, string $orden = 'unidades', int $limite = 10): array
    {
        $orderBy = $orden === 'utilidad' ? 'utilidad DESC, unidades DESC' : 'unidades DESC, ingresos DESC';
        $stmt = $this->db->prepare(
            "SELECT p.id, p.nombre, SUM(i.cantidad) unidades, SUM(i.subtotal) ingresos,
                    SUM(CASE WHEN i.costo_unitario IS NOT NULL THEN i.subtotal - i.costo_unitario * i.cantidad END) utilidad,
                    SUM(CASE WHEN i.costo_unitario IS NOT NULL THEN i.subtotal END) ingresos_con_costo,
                    SUM(i.costo_unitario IS NULL) sin_costo
             FROM sale_items i JOIN sales s ON s.id = i.sale_id JOIN products p ON p.id = i.product_id
             WHERE s.estado = 'activa' AND s.fecha BETWEEN ? AND ?
             GROUP BY p.id, p.nombre ORDER BY $orderBy LIMIT $limite"
        );
        $stmt->execute([$d, $h]);
        return $stmt->fetchAll();
    }

    /** Productos con stock que menos se vendieron en el período (0 ventas primero). */
    public function bajaRotacion(string $d, string $h, int $limite = 10): array
    {
        $stmt = $this->db->prepare(
            "SELECT p.id, p.nombre, p.stock, COALESCE(v.unidades, 0) unidades
             FROM products p LEFT JOIN (
                 SELECT i.product_id, SUM(i.cantidad) unidades FROM sale_items i JOIN sales s ON s.id = i.sale_id
                 WHERE s.estado = 'activa' AND s.fecha BETWEEN ? AND ? GROUP BY i.product_id
             ) v ON v.product_id = p.id
             WHERE p.stock > 0 ORDER BY unidades ASC, p.stock DESC LIMIT $limite"
        );
        $stmt->execute([$d, $h]);
        return $stmt->fetchAll();
    }

    // --- Exportaciones: [encabezados, filas] ---

    public function exportar(string $tipo, string $d, string $h, array $extra = []): ?array
    {
        switch ($tipo) {
            case 'ventas':
                $stmt = $this->db->prepare(
                    "SELECT s.id, s.fecha, s.canal, s.medio_pago, s.cliente_nombre, s.cliente_contacto,
                            (SELECT GROUP_CONCAT(CONCAT(i.cantidad, 'x ', p.nombre, IFNULL(CONCAT(' (', pv.etiqueta, ')'), '')) SEPARATOR ' + ') FROM sale_items i JOIN products p ON p.id = i.product_id LEFT JOIN product_variants pv ON pv.id = i.variant_id WHERE i.sale_id = s.id) AS productos,
                            s.bruto, GREATEST(s.bruto - s.total, 0) AS descuento, s.motivo_descuento, s.total, s.costo_total, s.lineas_sin_costo,
                            s.total - s.costo_total AS utilidad, s.estado, a.username AS usuario
                     FROM sales s LEFT JOIN admins a ON a.id = s.admin_id WHERE s.fecha BETWEEN ? AND ? ORDER BY s.fecha, s.id"
                );
                return [['Venta', 'Fecha', 'Canal', 'Medio de pago', 'Cliente', 'Contacto', 'Productos', 'Precio catálogo', 'Descuento', 'Motivo descuento', 'Total pagado', 'Costo', 'Líneas sin costo', 'Utilidad', 'Estado', 'Usuario'], $this->todos($stmt, [$d, $h])];
            case 'compras':
                $stmt = $this->db->prepare(
                    "SELECT p.id, p.fecha, p.proveedor,
                            (SELECT GROUP_CONCAT(CONCAT(i.cantidad, 'x ', pr.nombre, IFNULL(CONCAT(' (', pv.etiqueta, ')'), ''), ' @', i.costo_unitario) SEPARATOR ' + ') FROM purchase_items i JOIN products pr ON pr.id = i.product_id LEFT JOIN product_variants pv ON pv.id = i.variant_id WHERE i.purchase_id = p.id) AS productos,
                            p.total, p.estado, a.username AS usuario, p.observaciones
                     FROM purchases p LEFT JOIN admins a ON a.id = p.admin_id WHERE p.fecha BETWEEN ? AND ? ORDER BY p.fecha, p.id"
                );
                return [['Compra', 'Fecha', 'Proveedor', 'Productos (cant x nombre @costo)', 'Total', 'Estado', 'Usuario', 'Observaciones'], $this->todos($stmt, [$d, $h])];
            case 'servicios':
                $stmt = $this->db->prepare(
                    "SELECT s.id, s.fecha, s.nombre, s.canal, s.medio_pago, s.cliente_nombre, s.precio, s.descuento, s.motivo_descuento, s.valor_recibido, s.costo_insumos,
                            s.valor_recibido - s.costo_insumos AS utilidad, s.estado, a.username AS usuario
                     FROM services s LEFT JOIN admins a ON a.id = s.admin_id WHERE s.fecha BETWEEN ? AND ? ORDER BY s.fecha, s.id"
                );
                return [['Servicio #', 'Fecha', 'Servicio', 'Canal', 'Medio de pago', 'Cliente', 'Precio', 'Descuento', 'Motivo descuento', 'Valor recibido', 'Costo insumos', 'Utilidad', 'Estado', 'Usuario'], $this->todos($stmt, [$d, $h])];
            case 'rentabilidad':
                $filas = [];
                foreach ($this->productos($d, $h, 'utilidad', 10000) as $r) {
                    $margen = (float) $r['ingresos_con_costo'] > 0 ? round((float) $r['utilidad'] / (float) $r['ingresos_con_costo'] * 100, 1) : null;
                    $filas[] = [$r['nombre'], $r['unidades'], $r['ingresos'], $r['utilidad'], $margen, $r['sin_costo']];
                }
                return [['Producto', 'Unidades vendidas', 'Ingresos (tras descuento de línea)', 'Utilidad (líneas con costo)', 'Margen %', 'Líneas sin costo'], $filas];
            case 'inventario':
                $stmt = $this->db->query(
                    "SELECT p.nombre, c.nombre AS categoria, p.stock, p.stock_minimo, p.costo, p.precio, p.stock * p.costo AS valor_costo, p.stock * p.precio AS valor_venta, IF(p.publicado, 'Sí', 'No') AS publicado,
                            (SELECT GROUP_CONCAT(CONCAT(v.etiqueta, ': ', v.stock) ORDER BY v.orden, v.id SEPARATOR ' | ') FROM product_variants v WHERE v.product_id = p.id AND v.activo = 1) AS variantes
                     FROM products p LEFT JOIN categories c ON c.id = p.category_id ORDER BY p.nombre"
                );
                return [['Producto', 'Categoría', 'Stock', 'Mínimo', 'Costo unitario', 'Precio venta', 'Valor al costo', 'Valor de venta', 'Publicado en web', 'Variantes (stock)'], array_map('array_values', $stmt->fetchAll())];
            case 'movimientos':
                $m = (new Inventory())->movimientos(100000, $extra['producto'] ?? null, $d, $h, $extra['tipo'] ?? '');
                return [['Fecha', 'Producto', 'Variante', 'Tipo', 'Cantidad', 'Stock resultante', 'Costo unitario', 'Usuario', 'Motivo'],
                    array_map(fn($r) => [$r['created_at'], $r['nombre'], $r['variante'] ?? '', $r['tipo'], $r['cantidad'], $r['stock_resultante'], $r['costo_unitario'], $r['username'] ?? 'sistema', $r['motivo']], $m)];
        }
        return null;
    }

    private function fila(string $sql, array $par): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($par);
        return $stmt->fetch();
    }

    private function todos(PDOStatement $stmt, array $par): array
    {
        $stmt->execute($par);
        return array_map('array_values', $stmt->fetchAll());
    }
}
