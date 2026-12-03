<?php

/** Ventas: registrar lo pueden hacer admin y vendedor; corregir/anular y ver costos/utilidad, solo admin. */
final class AdminVentaController extends Controller
{
    public function index(): void
    {
        AuthMiddleware::handle();
        $f = [
            'desde' => $this->fecha(Request::query('desde')),
            'hasta' => $this->fecha(Request::query('hasta')),
            'canal' => Request::query('canal'),
            'producto' => (int) Request::query('producto') ?: '',
        ];
        $m = new Sale();
        $this->render('admin/ventas/index', [
            'titulo' => 'Ventas',
            'ventas' => $m->lista($f),
            'resumen' => $m->resumen($f),
            'f' => $f,
            'productos' => (new Inventory())->lista(),
            'esAdmin' => Auth::esAdmin(),
        ], layout: 'layouts/admin');
    }

    public function create(): void
    {
        AuthMiddleware::handle();
        $this->form(null);
    }

    public function edit(string $id): void
    {
        AuthMiddleware::admin();
        $venta = (new Sale())->find((int) $id) ?? $this->notFound();
        if ($venta['estado'] !== 'activa') {
            Session::flash('error', 'Una venta anulada no se puede corregir.');
            $this->redirect('/admin/ventas/' . (int) $id);
        }
        $this->form($venta);
    }

    public function show(string $id): void
    {
        AuthMiddleware::handle();
        $venta = (new Sale())->find((int) $id) ?? $this->notFound();
        $this->render('admin/ventas/show', ['titulo' => 'Venta #' . (int) $id, 'venta' => $venta, 'esAdmin' => Auth::esAdmin()], layout: 'layouts/admin');
    }

    public function store(): void
    {
        AuthMiddleware::handle();
        CsrfMiddleware::verify();
        try {
            $id = (new Sale())->crear($this->cabecera(), $this->items(), $this->opciones(), (int) Session::get('admin_id'));
        } catch (InvalidArgumentException | RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect('/admin/ventas/nueva');
        }
        Session::flash('exito', 'Venta registrada. El inventario ya se actualizó.');
        $this->redirect('/admin/ventas/' . $id);
    }

    public function update(string $id): void
    {
        AuthMiddleware::admin();
        CsrfMiddleware::verify();
        $motivo = Request::input('motivo');
        try {
            if ($motivo === '') { throw new InvalidArgumentException('Indica el motivo de la corrección.'); }
            $nuevo = (new Sale())->corregir((int) $id, $this->cabecera(), $this->items(), $this->opciones(), $motivo, (int) Session::get('admin_id'));
        } catch (InvalidArgumentException | RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect('/admin/ventas/' . (int) $id . '/editar');
        }
        Session::flash('exito', 'Venta corregida: la original quedó anulada y se registró la venta #' . $nuevo . '.');
        $this->redirect('/admin/ventas/' . $nuevo);
    }

    public function anular(string $id): void
    {
        AuthMiddleware::admin();
        CsrfMiddleware::verify();
        $motivo = Request::input('motivo');
        try {
            if ($motivo === '') { throw new InvalidArgumentException('Indica el motivo de la anulación.'); }
            (new Sale())->anular((int) $id, $motivo, (int) Session::get('admin_id'));
            Session::flash('exito', 'Venta anulada y stock reingresado.');
        } catch (InvalidArgumentException | RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        $this->redirect('/admin/ventas/' . (int) $id);
    }

    private function form(?array $venta): void
    {
        $esAdmin = Auth::esAdmin();
        $productos = (new Inventory())->lista();
        if (!$esAdmin) { foreach ($productos as &$p) { unset($p['costo']); } unset($p); } // el vendedor no ve costos
        $this->render('admin/ventas/form', [
            'titulo' => $venta ? 'Corregir venta #' . $venta['id'] : 'Registrar venta',
            'venta' => $venta,
            'productos' => $productos,
            'esAdmin' => $esAdmin,
            'promos' => (new Promotion())->vigentes(date('Y-m-d')),
        ], layout: 'layouts/admin');
    }

    private function cabecera(): array
    {
        $modo = Request::input('modo_global');
        return [
            'fecha' => $this->fecha(Request::input('fecha')) ?: date('Y-m-d'),
            'canal' => Request::input('canal'),
            'medio_pago' => Request::input('medio_pago'),
            'cliente_nombre' => mb_substr(Request::input('cliente_nombre'), 0, 120),
            'cliente_contacto' => mb_substr(Request::input('cliente_contacto'), 0, 120),
            'observaciones' => Request::input('observaciones'),
            'motivo_descuento' => mb_substr(Request::input('motivo_descuento'), 0, 255),
            'modo_global' => in_array($modo, ['valor', 'porcentaje'], true) ? $modo : 'ninguno',
            'valor_global' => (float) Request::input('valor_global'),
            'combos' => $this->combos(),
        ];
    }

    private function items(): array
    {
        $out = [];
        foreach ((array) ($_POST['items'] ?? []) as $r) {
            if (!is_array($r) || (int) ($r['producto'] ?? 0) <= 0) { continue; }
            $modo = (string) ($r['modo'] ?? 'ninguno');
            $promoId = str_starts_with($modo, 'promo:') ? (int) substr($modo, 6) : 0; // "promo:ID" = promoción preconfigurada
            $out[] = [
                'product_id' => (int) $r['producto'],
                'variant_id' => (int) ($r['variante'] ?? 0) ?: null,
                'cantidad' => (int) ($r['cantidad'] ?? 0),
                'modo' => $promoId ? 'promo' : (in_array($modo, ['valor', 'porcentaje', 'precio_final'], true) ? $modo : 'ninguno'),
                'valor' => (float) ($r['valor'] ?? 0),
                'promo_id' => $promoId,
            ];
        }
        return $out;
    }

    private function combos(): array
    {
        $out = [];
        foreach ((array) ($_POST['combos'] ?? []) as $r) {
            if (is_array($r) && (int) ($r['promo'] ?? 0) > 0) { $out[] = ['promo_id' => (int) $r['promo'], 'cantidad' => (int) ($r['cantidad'] ?? 1)]; }
        }
        return $out;
    }

    private function opciones(): array
    {
        return [
            'es_admin' => Auth::esAdmin(),
            'sin_stock' => Request::input('sin_stock') === '1',
            'bajo_costo' => Request::input('bajo_costo') === '1',
        ];
    }

    private function fecha(string $v): string
    {
        $d = DateTime::createFromFormat('Y-m-d', $v);
        return $d && $d->format('Y-m-d') === $v ? $v : '';
    }
}
