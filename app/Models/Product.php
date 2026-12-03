<?php

final class Product extends Model
{
    public function all(string $search = '', ?int $categoryId = null, int $limite = 0, int $offset = 0, bool $soloPublicados = false): array
    {
        $condiciones = $soloPublicados ? ['publicado = 1'] : [];
        $parametros = [];

        if ($search !== '') {
            $condiciones[] = 'nombre LIKE :search';
            $parametros['search'] = '%' . $search . '%';
        }

        if ($categoryId !== null) {
            $condiciones[] = 'category_id = :category_id';
            $parametros['category_id'] = $categoryId;
        }

        $where = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';
        $limitSql = $limite > 0 ? ' LIMIT :limite OFFSET :offset' : '';
        $stmt = $this->db->prepare("SELECT * FROM products {$where} ORDER BY created_at DESC{$limitSql}");
        foreach ($parametros as $clave => $valor) {
            $stmt->bindValue($clave, $valor);
        }
        if ($limite > 0) {
            $stmt->bindValue('limite', $limite, PDO::PARAM_INT);
            $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        }
        $stmt->execute();

        $productos = $stmt->fetchAll();
        foreach ($productos as &$producto) {
            $producto['imagenes'] = $this->imagenesDe((int) $producto['id']);
        }
        return $productos;
    }

    /**
     * Total de productos que coinciden con los mismos filtros de all(), sin paginar —
     * usado para calcular el número de páginas en /productos.
     */
    public function countAll(string $search = '', ?int $categoryId = null, bool $soloPublicados = false): int
    {
        $condiciones = $soloPublicados ? ['publicado = 1'] : [];
        $parametros = [];

        if ($search !== '') {
            $condiciones[] = 'nombre LIKE :search';
            $parametros['search'] = '%' . $search . '%';
        }

        if ($categoryId !== null) {
            $condiciones[] = 'category_id = :category_id';
            $parametros['category_id'] = $categoryId;
        }

        $where = $condiciones ? 'WHERE ' . implode(' AND ', $condiciones) : '';
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM products {$where}");
        $stmt->execute($parametros);
        return (int) $stmt->fetchColumn();
    }

    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM products WHERE slug = :slug LIMIT 1');
        $stmt->execute(['slug' => $slug]);
        $producto = $stmt->fetch();

        if (!$producto) {
            return null;
        }

        $producto['imagenes'] = $this->imagenesDe((int) $producto['id']);
        $producto['variantes'] = $this->variantesDe((int) $producto['id']);
        return $producto;
    }

    public function destacados(int $limite = 8): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM products WHERE destacado = 1 AND publicado = 1 ORDER BY created_at DESC LIMIT :limite'
        );
        $stmt->bindValue('limite', $limite, PDO::PARAM_INT);
        $stmt->execute();

        $productos = $stmt->fetchAll();
        foreach ($productos as &$producto) {
            $producto['imagenes'] = $this->imagenesDe((int) $producto['id']);
        }
        return $productos;
    }

    /** Hasta $limite productos de la misma categoría, excluyendo $excluirId. */
    public function relacionados(int $categoryId, int $excluirId, int $limite = 4): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM products WHERE category_id = :category_id AND id <> :id AND publicado = 1 ORDER BY created_at DESC LIMIT :limite'
        );
        $stmt->bindValue('category_id', $categoryId, PDO::PARAM_INT);
        $stmt->bindValue('id', $excluirId, PDO::PARAM_INT);
        $stmt->bindValue('limite', $limite, PDO::PARAM_INT);
        $stmt->execute();

        $productos = $stmt->fetchAll();
        foreach ($productos as &$producto) {
            $producto['imagenes'] = $this->imagenesDe((int) $producto['id']);
        }
        return $productos;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM products WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $producto = $stmt->fetch();

        if (!$producto) {
            return null;
        }

        $producto['imagenes'] = $this->imagenesDe($id);
        $producto['variantes'] = $this->variantesDe($id);
        return $producto;
    }

    private function imagenesDe(int $productId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM product_images WHERE product_id = :id ORDER BY orden ASC'
        );
        $stmt->execute(['id' => $productId]);
        return $stmt->fetchAll();
    }

    public function create(string $nombre, string $slug, string $descripcion, ?float $precio, bool $destacado = false, ?int $categoryId = null): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO products (nombre, slug, descripcion, precio, destacado, category_id, created_at)
             VALUES (:nombre, :slug, :descripcion, :precio, :destacado, :category_id, NOW())'
        );
        $stmt->execute([
            'nombre' => $nombre,
            'slug' => $slug,
            'descripcion' => $descripcion,
            'precio' => $precio,
            'destacado' => $destacado ? 1 : 0,
            'category_id' => $categoryId,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $nombre, string $descripcion, ?float $precio, bool $destacado = false, ?int $categoryId = null): void
    {
        $stmt = $this->db->prepare(
            'UPDATE products SET nombre = :nombre, descripcion = :descripcion, precio = :precio,
             destacado = :destacado, category_id = :category_id, updated_at = NOW() WHERE id = :id'
        );
        $stmt->execute([
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'precio' => $precio,
            'destacado' => $destacado ? 1 : 0,
            'category_id' => $categoryId,
            'id' => $id,
        ]);
    }

    public function toggleDestacado(int $id): void
    {
        $stmt = $this->db->prepare(
            'UPDATE products SET destacado = NOT destacado WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function slugExists(string $slug): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM products WHERE slug = :slug');
        $stmt->execute(['slug' => $slug]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function generarSlugUnico(string $nombre): string
    {
        $base = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $nombre), '-'));
        $base = $base !== '' ? $base : 'producto';
        $slug = $base;
        $i = 1;
        while ($this->slugExists($slug)) {
            $slug = $base . '-' . (++$i);
        }
        return $slug;
    }

    public const TIPOS_VARIANTE = ['color' => 'Color', 'talla' => 'Tamaño / talla', 'otro' => 'Otro'];

    /** Variantes de un producto (vacío si no tiene). */
    public function variantesDe(int $productId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM product_variants WHERE product_id = :id ORDER BY orden, id');
        $stmt->execute(['id' => $productId]);
        return $stmt->fetchAll();
    }

    /**
     * Reemplaza las variantes de un producto. $tipo null = sin variantes (borra las existentes).
     * $filas: [['id' => int|0, 'etiqueta' => string, 'image_id' => int|null]]. Las que no vengan se borran.
     * Lanza InvalidArgumentException si hay etiquetas repetidas, vacías o ninguna fila con tipo definido.
     */
    public function guardarVariantes(int $productId, ?string $tipo, array $filas): void
    {
        if ($tipo !== null && !isset(self::TIPOS_VARIANTE[$tipo])) { throw new InvalidArgumentException('Tipo de variante inválido.'); }
        if ($tipo === null) { $filas = []; }
        $vistas = [];
        foreach ($filas as $f) {
            $et = trim((string) $f['etiqueta']);
            if ($et === '') { throw new InvalidArgumentException('Hay una variante sin nombre.'); }
            if (mb_strlen($et) > 60) { throw new InvalidArgumentException('El nombre de una variante supera 60 caracteres.'); }
            $k = mb_strtolower($et);
            if (isset($vistas[$k])) { throw new InvalidArgumentException('Variante repetida: ' . $et . '.'); }
            $vistas[$k] = true;
        }
        if ($tipo !== null && !$filas) { throw new InvalidArgumentException('Agrega al menos una variante o desmarca "Tiene variantes".'); }

        $this->enTransaccion(function () use ($productId, $tipo, $filas) {
            $this->db->prepare('UPDATE products SET variante_tipo = :t WHERE id = :id')->execute(['t' => $tipo, 'id' => $productId]);
            $conservar = [];
            foreach ($filas as $orden => $f) {
                $img = !empty($f['image_id']) ? (int) $f['image_id'] : null;
                if ($img !== null) { // la foto debe ser de este producto
                    $chk = $this->db->prepare('SELECT COUNT(*) FROM product_images WHERE id = :i AND product_id = :p');
                    $chk->execute(['i' => $img, 'p' => $productId]);
                    if (!(int) $chk->fetchColumn()) { $img = null; }
                }
                $et = trim((string) $f['etiqueta']);
                $id = (int) ($f['id'] ?? 0);
                if ($id > 0) {
                    $own = $this->db->prepare('SELECT COUNT(*) FROM product_variants WHERE id = :i AND product_id = :p');
                    $own->execute(['i' => $id, 'p' => $productId]);
                    if (!(int) $own->fetchColumn()) { $id = 0; }
                }
                if ($id > 0) {
                    // Evita el choque de UNIQUE al intercambiar nombres entre filas: se renombra en dos pasos.
                    $this->db->prepare('UPDATE product_variants SET etiqueta = CONCAT("~", id, "~"), orden = :o WHERE id = :i')->execute(['o' => $orden, 'i' => $id]);
                    $conservar[] = ['id' => $id, 'et' => $et, 'img' => $img];
                } else {
                    $this->db->prepare('INSERT INTO product_variants (product_id, etiqueta, image_id, orden, created_at) VALUES (:p, :e, :i, :o, NOW())')
                        ->execute(['p' => $productId, 'e' => '~new' . $orden . '~', 'i' => $img, 'o' => $orden]);
                    $conservar[] = ['id' => (int) $this->db->lastInsertId(), 'et' => $et, 'img' => $img];
                }
            }
            $ids = array_column($conservar, 'id');
            $q = 'SELECT v.etiqueta, v.stock, (SELECT COUNT(*) FROM stock_movements m WHERE m.variant_id = v.id) AS movs FROM product_variants v WHERE v.product_id = ?'
                . ($ids ? ' AND v.id NOT IN (' . implode(',', array_fill(0, count($ids), '?')) . ')' : '');
            $aBorrar = $this->db->prepare($q);
            $aBorrar->execute(array_merge([$productId], $ids));
            foreach ($aBorrar->fetchAll() as $b) {
                if ((int) $b['movs'] > 0 || (int) $b['stock'] !== 0) {
                    throw new InvalidArgumentException('No se puede quitar la variante "' . $b['etiqueta'] . '": tiene stock o historial de movimientos. Déjala en el producto.');
                }
            }
            $sql = 'DELETE FROM product_variants WHERE product_id = ?' . ($ids ? ' AND id NOT IN (' . implode(',', array_fill(0, count($ids), '?')) . ')' : '');
            $this->db->prepare($sql)->execute(array_merge([$productId], $ids));
            foreach ($conservar as $c) {
                $this->db->prepare('UPDATE product_variants SET etiqueta = :e, image_id = :i WHERE id = :id')->execute(['e' => $c['et'], 'i' => $c['img'], 'id' => $c['id']]);
            }
        });
    }
}
