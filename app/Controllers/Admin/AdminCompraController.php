<?php

final class AdminCompraController extends Controller
{
    public function index(): void
    {
        AuthMiddleware::admin();
        $f = [
            'desde' => $this->fecha(Request::query('desde')),
            'hasta' => $this->fecha(Request::query('hasta')),
            'producto' => (int) Request::query('producto') ?: '',
            'proveedor' => Request::query('proveedor'),
        ];
        $m = new Purchase();
        $this->render('admin/compras/index', [
            'titulo' => 'Compras',
            'compras' => $m->lista($f),
            'resumen' => $m->resumen($f),
            'f' => $f,
            'productos' => (new Inventory())->lista(),
            'proveedores' => $m->proveedores(),
        ], layout: 'layouts/admin');
    }

    public function create(): void
    {
        AuthMiddleware::admin();
        $this->form(null);
    }

    public function edit(string $id): void
    {
        AuthMiddleware::admin();
        $compra = (new Purchase())->find((int) $id) ?? $this->notFound();
        if ($compra['estado'] !== 'activa') {
            Session::flash('error', 'Una compra anulada no se puede corregir.');
            $this->redirect('/admin/compras/' . (int) $id);
        }
        $this->form($compra);
    }

    public function show(string $id): void
    {
        AuthMiddleware::admin();
        $compra = (new Purchase())->find((int) $id) ?? $this->notFound();
        $this->render('admin/compras/show', ['titulo' => 'Compra #' . (int) $id, 'compra' => $compra], layout: 'layouts/admin');
    }

    public function store(): void
    {
        AuthMiddleware::admin();
        CsrfMiddleware::verify();
        try {
            $id = (new Purchase())->crear($this->cabecera(), $this->items(), (int) Session::get('admin_id'));
        } catch (InvalidArgumentException | RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect('/admin/compras/nueva');
        }
        Session::flash('exito', 'Compra registrada. El inventario ya se actualizó.');
        $this->redirect('/admin/compras/' . $id);
    }

    /** Corregir = anular la original y crear una nueva enlazada. */
    public function update(string $id): void
    {
        AuthMiddleware::admin();
        CsrfMiddleware::verify();
        $motivo = Request::input('motivo');
        try {
            if ($motivo === '') { throw new InvalidArgumentException('Indica el motivo de la corrección.'); }
            $nuevo = (new Purchase())->corregir((int) $id, $this->cabecera(), $this->items(), $motivo, (int) Session::get('admin_id'));
        } catch (InvalidArgumentException | RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect('/admin/compras/' . (int) $id . '/editar');
        }
        Session::flash('exito', 'Compra corregida: la original quedó anulada y se registró la compra #' . $nuevo . '.');
        $this->redirect('/admin/compras/' . $nuevo);
    }

    public function anular(string $id): void
    {
        AuthMiddleware::admin();
        CsrfMiddleware::verify();
        $motivo = Request::input('motivo');
        try {
            if ($motivo === '') { throw new InvalidArgumentException('Indica el motivo de la anulación.'); }
            (new Purchase())->anular((int) $id, $motivo, (int) Session::get('admin_id'));
            Session::flash('exito', 'Compra anulada y stock revertido.');
        } catch (InvalidArgumentException | RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        $this->redirect('/admin/compras/' . (int) $id);
    }

    private function form(?array $compra): void
    {
        $this->render('admin/compras/form', [
            'titulo' => $compra ? 'Corregir compra #' . $compra['id'] : 'Registrar compra',
            'compra' => $compra,
            'productos' => (new Inventory())->lista(),
            'categorias' => (new Category())->all(),
            'proveedores' => (new Purchase())->proveedores(),
        ], layout: 'layouts/admin');
    }

    private function cabecera(): array
    {
        return [
            'fecha' => $this->fecha(Request::input('fecha')) ?: date('Y-m-d'),
            'proveedor' => mb_substr(Request::input('proveedor'), 0, 120),
            'observaciones' => Request::input('observaciones'),
        ];
    }

    /** Líneas del formulario: ignora filas vacías, normaliza tipos. */
    private function items(): array
    {
        $out = [];
        foreach ((array) ($_POST['items'] ?? []) as $r) {
            if (!is_array($r)) { continue; }
            $pid = ($r['producto'] ?? '') === 'nuevo' ? 0 : (int) ($r['producto'] ?? -1);
            if ($pid < 0 || (($r['producto'] ?? '') === '')) { continue; }
            $pv = trim((string) ($r['precio_venta'] ?? ''));
            $cat = (int) ($r['category_id'] ?? 0);
            $out[] = [
                'product_id' => $pid,
                'variant_id' => (int) ($r['variante'] ?? 0) ?: null,
                'nombre' => trim((string) ($r['nombre'] ?? '')),
                'category_id' => $cat ?: null,
                'cantidad' => (int) ($r['cantidad'] ?? 0),
                'costo' => (float) ($r['costo'] ?? 0),
                'precio_venta' => $pv !== '' && (float) $pv > 0 ? (float) $pv : null,
            ];
        }
        return $out;
    }

    private function fecha(string $v): string
    {
        $d = DateTime::createFromFormat('Y-m-d', $v);
        return $d && $d->format('Y-m-d') === $v ? $v : '';
    }
}
