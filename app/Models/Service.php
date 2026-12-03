<?php

/** Servicios prestados (ingreso aparte de las ventas). Pueden consumir insumos del inventario. */
final class Service extends Model
{
    /**
     * Cálculo puro. $modo: ninguno | valor | porcentaje. $insumos: cantidad, costo (?float).
     * Devuelve descuento, valor_recibido, costo de insumos, líneas sin costo, utilidad y % de descuento.
     */
    public static function calcular(float $precio, string $modo, float $valor, array $insumos): array
    {
        $valor = max(0.0, $valor);
        $desc = 0.0;
        if ($modo === 'valor') { $desc = min($valor, $precio); }
        if ($modo === 'porcentaje') {
            if ($valor > 100) { throw new InvalidArgumentException('El porcentaje no puede pasar de 100.'); }
            $desc = round($precio * $valor / 100, 2);
        }
        $recibido = round($precio - $desc, 2);
        $costo = 0.0;
        $sinCosto = 0;
        foreach ($insumos as $i) {
            if ($i['costo'] === null) { $sinCosto++; continue; }
            $costo += $i['costo'] * $i['cantidad'];
        }
        return [
            'descuento' => round($desc, 2), 'valor_recibido' => $recibido, 'costo_insumos' => round($costo, 2),
            'sin_costo' => $sinCosto, 'utilidad' => round($recibido - $costo, 2),
            'pct_descuento' => $precio > 0 ? round($desc / $precio * 100, 2) : 0.0,
        ];
    }

    /**
     * $cab: tipo_id (0 = otro), nombre, descripcion, fecha, canal, medio_pago, cliente_*, observaciones, precio, modo, valor, motivo_descuento.
     * $insumos: product_id, cantidad. $o: es_admin, sin_stock, bajo_costo (cobrar menos que el costo de los insumos).
     */
    public function crear(array $cab, array $insumos, array $o, int $adminId, ?int $reemplazaId = null): int
    {
        if (!isset(Sale::CANALES[$cab['canal']])) { throw new InvalidArgumentException('Canal inválido.'); }
        if (!isset(Sale::PAGOS[$cab['medio_pago']])) { throw new InvalidArgumentException('Medio de pago inválido.'); }
        $f = DateTime::createFromFormat('Y-m-d', (string) $cab['fecha']);
        if (!$f || $f->format('Y-m-d') !== $cab['fecha']) { throw new InvalidArgumentException('Fecha inválida.'); }
        if ($cab['precio'] <= 0) { throw new InvalidArgumentException('El precio del servicio debe ser mayor que 0.'); }

        return $this->enTransaccion(function () use ($cab, $insumos, $o, $adminId, $reemplazaId) {
            $tipoId = null;
            $nombre = trim($cab['nombre']);
            if ($cab['tipo_id'] > 0) {
                $t = $this->db->prepare('SELECT id, nombre FROM service_types WHERE id = :id');
                $t->execute(['id' => $cab['tipo_id']]);
                $tipo = $t->fetch() ?: throw new InvalidArgumentException('Tipo de servicio inexistente.');
                $tipoId = (int) $tipo['id'];
                $nombre = $tipo['nombre'];
            }
            if ($nombre === '') { throw new InvalidArgumentException('Indica el nombre del servicio.'); }

            $prods = [];
            if ($insumos) {
                $ids = array_values(array_unique(array_column($insumos, 'product_id')));
                $in = implode(',', array_fill(0, count($ids), '?'));
                $stmt = $this->db->prepare("SELECT id, nombre, costo, variante_tipo FROM products WHERE id IN ($in) ORDER BY id FOR UPDATE");
                $stmt->execute($ids);
                foreach ($stmt->fetchAll() as $p) { $prods[(int) $p['id']] = $p; }
            }
            $lineas = [];
            foreach ($insumos as $k0 => $i) {
                $p = $prods[(int) $i['product_id']] ?? throw new InvalidArgumentException('Insumo inexistente.');
                if ($p['variante_tipo'] !== null && empty($i['variant_id'])) { throw new InvalidArgumentException('"' . $p['nombre'] . '" tiene variantes: elige cuál se usa.'); }
                if ($p['variante_tipo'] === null) { $insumos[$k0]['variant_id'] = null; }
                if ($i['cantidad'] < 1) { throw new InvalidArgumentException('La cantidad de "' . $p['nombre'] . '" debe ser al menos 1.'); }
                $lineas[] = ['cantidad' => $i['cantidad'], 'costo' => $p['costo'] === null ? null : (float) $p['costo']];
            }
            $c = self::calcular($cab['precio'], $cab['modo'], $cab['valor'], $lineas);

            $hayDescuento = $c['descuento'] > 0;
            if ($hayDescuento && $cab['motivo_descuento'] === '') { throw new InvalidArgumentException('Indica el motivo del descuento.'); }
            if (!$o['es_admin'] && $c['pct_descuento'] > Sale::LIMITE_DESCUENTO_VENDEDOR) {
                throw new InvalidArgumentException('Descuentos mayores al ' . Sale::LIMITE_DESCUENTO_VENDEDOR . ' % necesitan autorización de un admin (este es ' . $c['pct_descuento'] . ' %).');
            }
            if ($c['costo_insumos'] > 0 && $c['valor_recibido'] < $c['costo_insumos'] - 0.005) {
                if (!$o['es_admin']) { throw new InvalidArgumentException('El valor cobrado queda por debajo del costo de los insumos: requiere un admin.'); }
                if (!$o['bajo_costo']) { throw new InvalidArgumentException('El valor cobrado queda por debajo del costo de los insumos. Marca la casilla para confirmarlo.'); }
            }

            $this->db->prepare(
                'INSERT INTO services (service_type_id, nombre, descripcion, fecha, canal, medio_pago, cliente_nombre, cliente_contacto, observaciones,
                                       precio, descuento, motivo_descuento, autorizado_por, valor_recibido, costo_insumos, lineas_sin_costo, reemplaza_id, admin_id, created_at)
                 VALUES (:ti,:no,:de,:fe,:ca,:mp,:cn,:cc,:ob,:pr,:ds,:md,:au,:vr,:ci,:sc,:re,:ad,NOW())'
            )->execute([
                'ti' => $tipoId, 'no' => $nombre, 'de' => $cab['descripcion'] ?: null, 'fe' => $cab['fecha'], 'ca' => $cab['canal'], 'mp' => $cab['medio_pago'],
                'cn' => $cab['cliente_nombre'] ?: null, 'cc' => $cab['cliente_contacto'] ?: null, 'ob' => $cab['observaciones'] ?: null,
                'pr' => $cab['precio'], 'ds' => $c['descuento'], 'md' => $hayDescuento ? $cab['motivo_descuento'] : null,
                'au' => $hayDescuento && $o['es_admin'] ? $adminId : null, 'vr' => $c['valor_recibido'], 'ci' => $c['costo_insumos'],
                'sc' => $c['sin_costo'], 're' => $reemplazaId, 'ad' => $adminId,
            ]);
            $servicioId = (int) $this->db->lastInsertId();

            $inv = new Inventory();
            foreach ($insumos as $k => $i) {
                $vid = !empty($i['variant_id']) ? (int) $i['variant_id'] : null;
                $this->db->prepare('INSERT INTO service_supplies (service_id, product_id, variant_id, cantidad, costo_unitario) VALUES (:s,:p,:vi,:q,:c)')
                    ->execute(['s' => $servicioId, 'p' => $i['product_id'], 'vi' => $vid, 'q' => $i['cantidad'], 'c' => $lineas[$k]['costo']]);
                $inv->salidaServicio((int) $i['product_id'], (int) $i['cantidad'], $adminId, $servicioId, $o['es_admin'] && $o['sin_stock'], $vid);
            }
            return $servicioId;
        });
    }

    public function anular(int $id, string $motivo, int $adminId): void
    {
        $this->enTransaccion(function () use ($id, $motivo, $adminId) {
            $stmt = $this->db->prepare('SELECT estado FROM services WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $id]);
            $estado = $stmt->fetchColumn();
            if ($estado === false) { throw new RuntimeException('Servicio inexistente.'); }
            if ($estado !== 'activa') { throw new RuntimeException('El servicio ya está anulado.'); }
            $inv = new Inventory();
            foreach ($this->insumos($id) as $i) {
                $inv->reversaServicio((int) $i['product_id'], (int) $i['cantidad'], $adminId, $id, $i['variant_id'] !== null ? (int) $i['variant_id'] : null);
            }
            $this->db->prepare("UPDATE services SET estado = 'anulada', motivo_anulacion = :m, anulada_at = NOW(), anulada_por = :a WHERE id = :id")
                ->execute(['m' => $motivo, 'a' => $adminId, 'id' => $id]);
        });
    }

    public function corregir(int $id, array $cab, array $insumos, array $o, string $motivo, int $adminId): int
    {
        return $this->enTransaccion(function () use ($id, $cab, $insumos, $o, $motivo, $adminId) {
            $this->anular($id, 'Corregido: ' . $motivo, $adminId);
            return $this->crear($cab, $insumos, $o, $adminId, $id);
        });
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT s.*, a.username AS usuario, x.username AS anulo, au.username AS autorizo
             FROM services s LEFT JOIN admins a ON a.id = s.admin_id LEFT JOIN admins x ON x.id = s.anulada_por LEFT JOIN admins au ON au.id = s.autorizado_por
             WHERE s.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $s = $stmt->fetch();
        if (!$s) { return null; }
        $s['insumos'] = $this->insumos($id);
        return $s;
    }

    public function insumos(int $servicioId): array
    {
        $stmt = $this->db->prepare('SELECT i.*, p.nombre, v.etiqueta AS variante FROM service_supplies i JOIN products p ON p.id = i.product_id LEFT JOIN product_variants v ON v.id = i.variant_id WHERE i.service_id = :id ORDER BY i.id');
        $stmt->execute(['id' => $servicioId]);
        return $stmt->fetchAll();
    }

    /** Filtros: desde, hasta, tipo (id de service_types). */
    public function lista(array $f, int $limite = 200): array
    {
        [$where, $par] = $this->filtros($f);
        $stmt = $this->db->prepare(
            "SELECT s.id, s.nombre, s.fecha, s.canal, s.medio_pago, s.cliente_nombre, s.precio, s.descuento, s.valor_recibido, s.estado, s.reemplaza_id
             FROM services s $where ORDER BY s.fecha DESC, s.id DESC LIMIT $limite"
        );
        $stmt->execute($par);
        return $stmt->fetchAll();
    }

    /** Ingresos por servicios (solo activos) con los mismos filtros, y desglose por nombre de servicio. */
    public function resumen(array $f): array
    {
        [$where, $par] = $this->filtros($f);
        $w = ($where ? $where . ' AND' : 'WHERE') . " s.estado = 'activa'";
        $stmt = $this->db->prepare("SELECT COUNT(*) n, COALESCE(SUM(valor_recibido),0) ingresos, COALESCE(SUM(descuento),0) descuentos, COALESCE(SUM(costo_insumos),0) costo, COALESCE(SUM(lineas_sin_costo),0) sin_costo FROM services s $w");
        $stmt->execute($par);
        $r = $stmt->fetch();
        $stmt = $this->db->prepare("SELECT nombre, COUNT(*) n, SUM(valor_recibido) total FROM services s $w GROUP BY nombre ORDER BY total DESC");
        $stmt->execute($par);
        $r['por_tipo'] = $stmt->fetchAll();
        return $r;
    }

    private function filtros(array $f): array
    {
        $w = [];
        $par = [];
        if (!empty($f['desde'])) { $w[] = 's.fecha >= :desde'; $par['desde'] = $f['desde']; }
        if (!empty($f['hasta'])) { $w[] = 's.fecha <= :hasta'; $par['hasta'] = $f['hasta']; }
        if (!empty($f['tipo'])) { $w[] = 's.service_type_id = :tipo'; $par['tipo'] = (int) $f['tipo']; }
        return [$w ? 'WHERE ' . implode(' AND ', $w) : '', $par];
    }

    // --- Catálogo de tipos de servicio ---

    public function tipos(bool $soloActivos = false): array
    {
        return $this->db->query('SELECT * FROM service_types' . ($soloActivos ? ' WHERE activo = 1' : '') . ' ORDER BY nombre')->fetchAll();
    }

    public function guardarTipo(?int $id, string $nombre, string $descripcion, ?float $precio, bool $activo): void
    {
        if (trim($nombre) === '') { throw new InvalidArgumentException('El nombre del servicio es obligatorio.'); }
        if ($id) {
            $this->db->prepare('UPDATE service_types SET nombre = :n, descripcion = :d, precio = :p, activo = :a WHERE id = :id')
                ->execute(['n' => $nombre, 'd' => $descripcion ?: null, 'p' => $precio, 'a' => $activo ? 1 : 0, 'id' => $id]);
        } else {
            $this->db->prepare('INSERT INTO service_types (nombre, descripcion, precio, activo, created_at) VALUES (:n,:d,:p,:a,NOW())')
                ->execute(['n' => $nombre, 'd' => $descripcion ?: null, 'p' => $precio, 'a' => $activo ? 1 : 0]);
        }
    }
}
