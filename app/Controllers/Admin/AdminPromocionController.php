<?php

/** Configuración de promociones (solo admin). Se aplican al registrar ventas. */
final class AdminPromocionController extends Controller
{
    public function index(): void
    {
        AuthMiddleware::admin();
        $this->render('admin/promociones/index', ['titulo' => 'Promociones', 'promos' => (new Promotion())->lista(), 'hoy' => date('Y-m-d')], layout: 'layouts/admin');
    }

    public function create(): void
    {
        AuthMiddleware::admin();
        $this->form(null);
    }

    public function edit(string $id): void
    {
        AuthMiddleware::admin();
        $this->form((new Promotion())->find((int) $id) ?? $this->notFound());
    }

    public function store(): void
    {
        AuthMiddleware::admin();
        CsrfMiddleware::verify();
        try {
            (new Promotion())->guardar(null, $this->datos(), (int) Session::get('admin_id'));
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect('/admin/promociones/nueva');
        }
        Session::flash('exito', 'Promoción creada.');
        $this->redirect('/admin/promociones');
    }

    public function update(string $id): void
    {
        AuthMiddleware::admin();
        CsrfMiddleware::verify();
        try {
            (new Promotion())->guardar((int) $id, $this->datos(), (int) Session::get('admin_id'));
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect('/admin/promociones/' . (int) $id . '/editar');
        }
        Session::flash('exito', 'Promoción actualizada. Las ventas ya hechas no cambian.');
        $this->redirect('/admin/promociones');
    }

    public function activar(string $id): void
    {
        AuthMiddleware::admin();
        CsrfMiddleware::verify();
        (new Promotion())->activar((int) $id, Request::input('activo') === '1');
        $this->redirect('/admin/promociones');
    }

    private function form(?array $promo): void
    {
        $this->render('admin/promociones/form', [
            'titulo' => $promo ? 'Editar promoción' : 'Nueva promoción',
            'p' => $promo,
            'productos' => (new Inventory())->lista(),
        ], layout: 'layouts/admin');
    }

    private function datos(): array
    {
        $comp = [];
        foreach ((array) ($_POST['comp'] ?? []) as $c) {
            if (is_array($c) && (int) ($c['producto'] ?? 0) > 0 && (int) ($c['cantidad'] ?? 0) > 0) {
                $comp[] = ['product_id' => (int) $c['producto'], 'cantidad' => (int) $c['cantidad']];
            }
        }
        return [
            'nombre' => mb_substr(Request::input('nombre'), 0, 120),
            'tipo' => Request::input('tipo'),
            'product_id' => (int) Request::input('product_id') ?: null,
            'lleva' => (int) Request::input('lleva'), 'paga' => (int) Request::input('paga'),
            'cant_min' => (int) Request::input('cant_min'), 'pct' => (float) Request::input('pct'),
            'combo_precio' => (float) Request::input('combo_precio'),
            'desde' => $this->fecha(Request::input('desde')), 'hasta' => $this->fecha(Request::input('hasta')),
            'activo' => Request::input('activo') === '1',
            'componentes' => $comp,
        ];
    }

    private function fecha(string $v): string
    {
        $d = DateTime::createFromFormat('Y-m-d', $v);
        return $d && $d->format('Y-m-d') === $v ? $v : '';
    }
}
