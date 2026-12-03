<?php

final class AdminInventarioController extends Controller
{
    public function index(): void
    {
        AuthMiddleware::admin();
        $inv = new Inventory();
        $filtro = Request::query('f');
        $this->render('admin/inventario/index', [
            'titulo' => 'Inventario',
            'items' => $inv->lista(Request::query('q'), $filtro),
            'resumen' => $inv->resumen(),
            'filtro' => $filtro,
            'q' => Request::query('q'),
        ], layout: 'layouts/admin');
    }

    /** Guarda en bloque solo las filas que cambiaron: stock (movimiento 'ajuste'), costo, mínimo y publicado. */
    public function guardar(): void
    {
        AuthMiddleware::admin();
        CsrfMiddleware::verify();

        $filas = $_POST['fila'] ?? [];
        $motivo = Request::input('motivo') ?: 'Conteo físico';
        $adminId = (int) Session::get('admin_id');
        $db = Database::connection();
        $inv = new Inventory();
        $cambios = 0;

        $actuales = [];
        foreach ($inv->lista() as $r) { $actuales[(int) $r['id']] = $r; }

        foreach (is_array($filas) ? $filas : [] as $id => $f) {
            $id = (int) $id;
            if (!isset($actuales[$id]) || !is_array($f)) { continue; }
            $a = $actuales[$id];

            $stock = max(0, (int) ($f['stock'] ?? $a['stock']));
            $minimo = max(0, (int) ($f['stock_minimo'] ?? $a['stock_minimo']));
            $costoRaw = trim((string) ($f['costo'] ?? ''));
            $costo = $costoRaw === '' ? null : max(0.0, (float) str_replace(['.', ','], ['', '.'], $costoRaw));
            $publicado = isset($f['publicado']) ? 1 : 0;

            // Productos con variantes: el stock se edita por variante; el total es la suma.
            $tiene = !empty($a['variantes']);
            $varNuevos = [];
            $varCambio = false;
            if ($tiene) {
                $stock = (int) $a['stock'];
                foreach ($a['variantes'] as $v) {
                    $n = max(0, (int) ($f['variantes'][$v['id']] ?? $v['s']));
                    $varNuevos[$v['id']] = $n;
                    if ($n !== (int) $v['s']) { $varCambio = true; }
                }
            }

            $mismoCosto = ($costo === null && $a['costo'] === null) || ($costo !== null && $a['costo'] !== null && abs($costo - (float) $a['costo']) < 0.005);
            if (!$varCambio && $stock === (int) $a['stock'] && $minimo === (int) $a['stock_minimo'] && $mismoCosto && $publicado === (int) $a['publicado']) {
                continue;
            }

            $db->beginTransaction();
            try {
                $db->prepare('UPDATE products SET costo = :c, stock_minimo = :m, publicado = :p WHERE id = :id')
                    ->execute(['c' => $costo, 'm' => $minimo, 'p' => $publicado, 'id' => $id]);
                if ($tiene) {
                    foreach ($a['variantes'] as $v) {
                        if ($varNuevos[$v['id']] !== (int) $v['s']) { $inv->fijarStock($id, $varNuevos[$v['id']], $motivo, $adminId, (int) $v['id']); }
                    }
                    // Lo que había sin asignar a una variante (stock anterior a crear las variantes) se reparte: queda en cero.
                    $total = $db->prepare('SELECT stock FROM products WHERE id = :id');
                    $total->execute(['id' => $id]);
                    $resid = (int) $total->fetchColumn() - array_sum($varNuevos);
                    if ($resid !== 0) { $inv->mover($id, 'ajuste', -$resid, 'Stock sin asignar repartido en variantes', $adminId); }
                } else {
                    $inv->fijarStock($id, $stock, $motivo, $adminId);
                }
                $db->commit();
                $cambios++;
            } catch (Throwable $e) {
                if ($db->inTransaction()) { $db->rollBack(); }
                error_log('inventario guardar: ' . $e->getMessage());
                Session::flash('error', 'Error guardando "' . $a['nombre'] . '". Revisa y reintenta.');
                $this->redirect('/admin/inventario');
            }
        }

        Session::flash('exito', $cambios ? "Inventario actualizado: $cambios producto(s)." : 'No había cambios que guardar.');
        $this->redirect('/admin/inventario');
    }

    public function movimientos(): void
    {
        AuthMiddleware::admin();
        $f = fn(string $v) => ($x = DateTime::createFromFormat('Y-m-d', $v)) && $x->format('Y-m-d') === $v ? $v : '';
        $filtros = ['producto' => (int) Request::query('producto') ?: '', 'desde' => $f(Request::query('desde')), 'hasta' => $f(Request::query('hasta')), 'tipo' => Request::query('tipo')];
        $inv = new Inventory();
        $this->render('admin/inventario/movimientos', [
            'titulo' => 'Movimientos de inventario',
            'movs' => $inv->movimientos(300, $filtros['producto'] ?: null, $filtros['desde'], $filtros['hasta'], $filtros['tipo']),
            'f' => $filtros,
            'productos' => $inv->lista(),
        ], layout: 'layouts/admin');
    }
}
