<?php

/**
 * Promociones preconfiguradas que se aplican al registrar una venta.
 * Tipos: nxm (lleva N paga M, ej. 2x1), segunda_pct (cada 2.ª unidad con X %), cantidad (desde N unidades, X % a todas), combo (paquete a precio fijo).
 */
final class Promotion extends Model
{
    public const TIPOS = ['nxm' => 'Lleva N, paga M (2x1, 3x2…)', 'segunda_pct' => '2.ª unidad con descuento', 'cantidad' => 'Descuento por cantidad', 'combo' => 'Combo / paquete'];

    /** Descuento en COP de una promo de línea (no combo) sobre $cantidad unidades a $precio. Lanza si no aplica. */
    public static function descuentoLinea(array $p, float $precio, int $cantidad): float
    {
        switch ($p['tipo']) {
            case 'nxm':
                $lleva = max(2, (int) $p['lleva']);
                $paga = (int) $p['paga'];
                $grupos = intdiv($cantidad, $lleva);
                if ($grupos < 1) { throw new InvalidArgumentException('"' . $p['nombre'] . '" necesita llevar al menos ' . $lleva . ' unidades.'); }
                return round($grupos * ($lleva - $paga) * $precio, 2);
            case 'segunda_pct':
                $n = intdiv($cantidad, 2);
                if ($n < 1) { throw new InvalidArgumentException('"' . $p['nombre'] . '" necesita al menos 2 unidades.'); }
                return round($n * $precio * (float) $p['pct'] / 100, 2);
            case 'cantidad':
                if ($cantidad < (int) $p['cant_min']) { throw new InvalidArgumentException('"' . $p['nombre'] . '" aplica desde ' . (int) $p['cant_min'] . ' unidades.'); }
                return round($cantidad * $precio * (float) $p['pct'] / 100, 2);
        }
        throw new InvalidArgumentException('Tipo de promoción no válido para una línea.');
    }

    /**
     * Reparte el descuento de $n combos entre sus componentes, proporcional a su precio de catálogo.
     * $comp: [['product_id','cantidad','precio']]. Devuelve el descuento por componente (la suma es exacta).
     * Lanza si el combo cuesta más que sus partes por separado.
     */
    public static function repartirCombo(array $promo, array $comp, int $n): array
    {
        $catalogo = 0.0;
        foreach ($comp as $c) {
            if ($c['precio'] === null) { throw new InvalidArgumentException('Un producto del combo "' . $promo['nombre'] . '" no tiene precio de catálogo.'); }
            $catalogo += $c['precio'] * $c['cantidad'] * $n;
        }
        $total = round($catalogo - (float) $promo['combo_precio'] * $n, 2);
        if ($total < 0) { throw new InvalidArgumentException('El combo "' . $promo['nombre'] . '" cuesta más que sus productos por separado.'); }
        $out = [];
        $acum = 0.0;
        $ult = array_key_last($comp);
        foreach ($comp as $k => $c) {
            $parte = $k === $ult ? round($total - $acum, 2) : round($total * ($c['precio'] * $c['cantidad'] * $n) / $catalogo, 2);
            $acum += $parte;
            $out[$k] = $parte;
        }
        return $out;
    }

    /** Texto corto para listas: "2x1", "2.ª unidad -50 %", "Desde 3 unid. -15 %", "Combo $120.000". */
    public static function etiqueta(array $p): string
    {
        return match ($p['tipo']) {
            'nxm' => (int) $p['lleva'] . 'x' . (int) $p['paga'],
            'segunda_pct' => '2.ª unidad -' . (float) $p['pct'] . ' %',
            'cantidad' => 'Desde ' . (int) $p['cant_min'] . ' unid. -' . (float) $p['pct'] . ' %',
            'combo' => 'Combo $' . number_format((float) $p['combo_precio'], 0, ',', '.'),
            default => $p['tipo'],
        };
    }

    /** Vigente para $fecha (Y-m-d): activa y dentro del rango de fechas. */
    public static function vigente(array $p, string $fecha): bool
    {
        return (int) $p['activo'] === 1 && (!$p['desde'] || $p['desde'] <= $fecha) && (!$p['hasta'] || $p['hasta'] >= $fecha);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM promotions WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $p = $stmt->fetch();
        if (!$p) { return null; }
        $p['componentes'] = $p['tipo'] === 'combo' ? $this->componentes($id) : [];
        return $p;
    }

    /** Componentes de un combo con precio de catálogo actual. */
    public function componentes(int $promoId): array
    {
        $stmt = $this->db->prepare(
            'SELECT i.product_id, i.cantidad, p.nombre, p.precio FROM promotion_items i JOIN products p ON p.id = i.product_id WHERE i.promotion_id = :id ORDER BY i.id'
        );
        $stmt->execute(['id' => $promoId]);
        return array_map(fn($r) => ['product_id' => (int) $r['product_id'], 'cantidad' => (int) $r['cantidad'], 'nombre' => $r['nombre'], 'precio' => $r['precio'] === null ? null : (float) $r['precio']], $stmt->fetchAll());
    }

    /** Todas, con producto y uso (veces aplicada y dinero descontado en ventas activas). */
    public function lista(): array
    {
        return $this->db->query(
            "SELECT pr.*, p.nombre AS producto,
                    (SELECT COUNT(DISTINCT i.sale_id) FROM sale_items i JOIN sales s ON s.id = i.sale_id WHERE i.promotion_id = pr.id AND s.estado = 'activa') AS usos,
                    (SELECT COALESCE(SUM(i.descuento),0) FROM sale_items i JOIN sales s ON s.id = i.sale_id WHERE i.promotion_id = pr.id AND s.estado = 'activa') AS descontado
             FROM promotions pr LEFT JOIN products p ON p.id = pr.product_id ORDER BY pr.activo DESC, pr.created_at DESC"
        )->fetchAll();
    }

    /** Promociones disponibles al registrar una venta del día $fecha, con componentes si son combos. */
    public function vigentes(string $fecha): array
    {
        $stmt = $this->db->prepare('SELECT * FROM promotions WHERE activo = 1 AND (desde IS NULL OR desde <= :f1) AND (hasta IS NULL OR hasta >= :f2) ORDER BY nombre');
        $stmt->execute(['f1' => $fecha, 'f2' => $fecha]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) { $r['componentes'] = $r['tipo'] === 'combo' ? $this->componentes((int) $r['id']) : []; }
        return $rows;
    }

    /** Crea o actualiza. $d: nombre, tipo, product_id, lleva, paga, cant_min, pct, combo_precio, desde, hasta, activo, componentes[[product_id,cantidad]]. */
    public function guardar(?int $id, array $d, int $adminId): int
    {
        $this->validar($d);
        return $this->enTransaccion(function () use ($id, $d, $adminId) {
            $esCombo = $d['tipo'] === 'combo';
            $par = [
                'n' => $d['nombre'], 't' => $d['tipo'], 'p' => $esCombo ? null : $d['product_id'],
                'l' => $d['tipo'] === 'nxm' ? $d['lleva'] : null, 'pa' => $d['tipo'] === 'nxm' ? $d['paga'] : null,
                'cm' => $d['tipo'] === 'cantidad' ? $d['cant_min'] : null, 'pc' => in_array($d['tipo'], ['segunda_pct', 'cantidad'], true) ? $d['pct'] : null,
                'cp' => $esCombo ? $d['combo_precio'] : null, 'de' => $d['desde'] ?: null, 'ha' => $d['hasta'] ?: null, 'ac' => $d['activo'] ? 1 : 0,
            ];
            if ($id) {
                $this->db->prepare('UPDATE promotions SET nombre=:n, tipo=:t, product_id=:p, lleva=:l, paga=:pa, cant_min=:cm, pct=:pc, combo_precio=:cp, desde=:de, hasta=:ha, activo=:ac WHERE id=:id')
                    ->execute($par + ['id' => $id]);
                $this->db->prepare('DELETE FROM promotion_items WHERE promotion_id = :id')->execute(['id' => $id]);
            } else {
                $this->db->prepare('INSERT INTO promotions (nombre, tipo, product_id, lleva, paga, cant_min, pct, combo_precio, desde, hasta, activo, admin_id, created_at)
                                    VALUES (:n,:t,:p,:l,:pa,:cm,:pc,:cp,:de,:ha,:ac,:ad,NOW())')->execute($par + ['ad' => $adminId]);
                $id = (int) $this->db->lastInsertId();
            }
            if ($esCombo) {
                foreach ($d['componentes'] as $c) {
                    $this->db->prepare('INSERT INTO promotion_items (promotion_id, product_id, cantidad) VALUES (:p,:pr,:c)')->execute(['p' => $id, 'pr' => $c['product_id'], 'c' => $c['cantidad']]);
                }
            }
            return $id;
        });
    }

    public function activar(int $id, bool $activo): void
    {
        $this->db->prepare('UPDATE promotions SET activo = :a WHERE id = :id')->execute(['a' => $activo ? 1 : 0, 'id' => $id]);
    }

    private function validar(array $d): void
    {
        if (trim($d['nombre']) === '') { throw new InvalidArgumentException('El nombre de la promoción es obligatorio.'); }
        if (!isset(self::TIPOS[$d['tipo']])) { throw new InvalidArgumentException('Tipo de promoción inválido.'); }
        if ($d['desde'] && $d['hasta'] && $d['desde'] > $d['hasta']) { throw new InvalidArgumentException('La fecha "desde" no puede ser posterior a "hasta".'); }
        switch ($d['tipo']) {
            case 'nxm':
                if ($d['lleva'] < 2 || $d['paga'] < 1 || $d['paga'] >= $d['lleva']) { throw new InvalidArgumentException('En "lleva N, paga M": N debe ser al menos 2 y M menor que N (ej. 2x1).'); }
                break;
            case 'segunda_pct':
                if ($d['pct'] <= 0 || $d['pct'] > 100) { throw new InvalidArgumentException('El porcentaje debe estar entre 0 y 100.'); }
                break;
            case 'cantidad':
                if ($d['cant_min'] < 2) { throw new InvalidArgumentException('La cantidad mínima debe ser al menos 2.'); }
                if ($d['pct'] <= 0 || $d['pct'] > 100) { throw new InvalidArgumentException('El porcentaje debe estar entre 0 y 100.'); }
                break;
            case 'combo':
                if ($d['combo_precio'] <= 0) { throw new InvalidArgumentException('El precio del combo debe ser mayor que 0.'); }
                if (count($d['componentes']) < 2) { throw new InvalidArgumentException('Un combo necesita al menos 2 productos.'); }
                break;
        }
    }
}
