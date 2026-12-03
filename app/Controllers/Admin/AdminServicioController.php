<?php

/** Servicios: registrar y consultar lo hacen admin y vendedor; corregir/anular, costos y catálogo de tipos, solo admin. */
final class AdminServicioController extends Controller
{
    public function index(): void
    {
        AuthMiddleware::handle();
        $f = [
            'desde' => $this->fecha(Request::query('desde')),
            'hasta' => $this->fecha(Request::query('hasta')),
            'tipo' => (int) Request::query('tipo') ?: '',
        ];
        $m = new Service();
        $this->render('admin/servicios/index', [
            'titulo' => 'Servicios',
            'servicios' => $m->lista($f),
            'resumen' => $m->resumen($f),
            'f' => $f,
            'tipos' => $m->tipos(),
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
        $s = (new Service())->find((int) $id) ?? $this->notFound();
        if ($s['estado'] !== 'activa') {
            Session::flash('error', 'Un servicio anulado no se puede corregir.');
            $this->redirect('/admin/servicios/' . (int) $id);
        }
        $this->form($s);
    }

    public function show(string $id): void
    {
        AuthMiddleware::handle();
        $s = (new Service())->find((int) $id) ?? $this->notFound();
        $this->render('admin/servicios/show', ['titulo' => 'Servicio #' . (int) $id, 's' => $s, 'esAdmin' => Auth::esAdmin()], layout: 'layouts/admin');
    }

    public function store(): void
    {
        AuthMiddleware::handle();
        CsrfMiddleware::verify();
        try {
            $id = (new Service())->crear($this->cabecera(), $this->insumos(), $this->opciones(), (int) Session::get('admin_id'));
        } catch (InvalidArgumentException | RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect('/admin/servicios/nuevo');
        }
        Session::flash('exito', 'Servicio registrado.');
        $this->redirect('/admin/servicios/' . $id);
    }

    public function update(string $id): void
    {
        AuthMiddleware::admin();
        CsrfMiddleware::verify();
        $motivo = Request::input('motivo');
        try {
            if ($motivo === '') { throw new InvalidArgumentException('Indica el motivo de la corrección.'); }
            $nuevo = (new Service())->corregir((int) $id, $this->cabecera(), $this->insumos(), $this->opciones(), $motivo, (int) Session::get('admin_id'));
        } catch (InvalidArgumentException | RuntimeException $e) {
            Session::flash('error', $e->getMessage());
            $this->redirect('/admin/servicios/' . (int) $id . '/editar');
        }
        Session::flash('exito', 'Servicio corregido: el original quedó anulado y se registró el servicio #' . $nuevo . '.');
        $this->redirect('/admin/servicios/' . $nuevo);
    }

    public function anular(string $id): void
    {
        AuthMiddleware::admin();
        CsrfMiddleware::verify();
        $motivo = Request::input('motivo');
        try {
            if ($motivo === '') { throw new InvalidArgumentException('Indica el motivo de la anulación.'); }
            (new Service())->anular((int) $id, $motivo, (int) Session::get('admin_id'));
            Session::flash('exito', 'Servicio anulado e insumos reingresados.');
        } catch (InvalidArgumentException | RuntimeException $e) {
            Session::flash('error', $e->getMessage());
        }
        $this->redirect('/admin/servicios/' . (int) $id);
    }

    // --- Catálogo de tipos (admin) ---

    public function tipos(): void
    {
        AuthMiddleware::admin();
        $this->render('admin/servicios/tipos', ['titulo' => 'Tipos de servicio', 'tipos' => (new Service())->tipos()], layout: 'layouts/admin');
    }

    public function guardarTipos(): void
    {
        AuthMiddleware::admin();
        CsrfMiddleware::verify();
        $m = new Service();
        try {
            foreach ((array) ($_POST['tipo'] ?? []) as $id => $t) {
                if (!is_array($t)) { continue; }
                $m->guardarTipo((int) $id, trim((string) ($t['nombre'] ?? '')), trim((string) ($t['descripcion'] ?? '')), $this->precio($t['precio'] ?? ''), isset($t['activo']));
            }
            $n = trim((string) ($_POST['nuevo']['nombre'] ?? ''));
            if ($n !== '') {
                $m->guardarTipo(null, $n, trim((string) ($_POST['nuevo']['descripcion'] ?? '')), $this->precio($_POST['nuevo']['precio'] ?? ''), true);
            }
            Session::flash('exito', 'Tipos de servicio guardados.');
        } catch (InvalidArgumentException $e) {
            Session::flash('error', $e->getMessage());
        }
        $this->redirect('/admin/servicios/tipos');
    }

    private function form(?array $s): void
    {
        $esAdmin = Auth::esAdmin();
        $productos = (new Inventory())->lista();
        if (!$esAdmin) { foreach ($productos as &$p) { unset($p['costo']); } unset($p); }
        $this->render('admin/servicios/form', [
            'titulo' => $s ? 'Corregir servicio #' . $s['id'] : 'Registrar servicio',
            's' => $s,
            'tipos' => (new Service())->tipos(true),
            'productos' => $productos,
            'esAdmin' => $esAdmin,
        ], layout: 'layouts/admin');
    }

    private function cabecera(): array
    {
        $modo = Request::input('modo');
        $tipo = Request::input('tipo_id');
        return [
            'tipo_id' => ctype_digit($tipo) ? (int) $tipo : 0,
            'nombre' => mb_substr(Request::input('nombre'), 0, 120),
            'descripcion' => Request::input('descripcion'),
            'fecha' => $this->fecha(Request::input('fecha')) ?: date('Y-m-d'),
            'canal' => Request::input('canal'),
            'medio_pago' => Request::input('medio_pago'),
            'cliente_nombre' => mb_substr(Request::input('cliente_nombre'), 0, 120),
            'cliente_contacto' => mb_substr(Request::input('cliente_contacto'), 0, 120),
            'observaciones' => Request::input('observaciones'),
            'precio' => (float) Request::input('precio'),
            'modo' => in_array($modo, ['valor', 'porcentaje'], true) ? $modo : 'ninguno',
            'valor' => (float) Request::input('valor'),
            'motivo_descuento' => mb_substr(Request::input('motivo_descuento'), 0, 255),
        ];
    }

    private function insumos(): array
    {
        $out = [];
        foreach ((array) ($_POST['insumos'] ?? []) as $r) {
            if (!is_array($r) || (int) ($r['producto'] ?? 0) <= 0) { continue; }
            $out[] = ['product_id' => (int) $r['producto'], 'variant_id' => (int) ($r['variante'] ?? 0) ?: null, 'cantidad' => (int) ($r['cantidad'] ?? 0)];
        }
        return $out;
    }

    private function opciones(): array
    {
        return ['es_admin' => Auth::esAdmin(), 'sin_stock' => Request::input('sin_stock') === '1', 'bajo_costo' => Request::input('bajo_costo') === '1'];
    }

    private function precio(mixed $v): ?float
    {
        $v = trim((string) $v);
        return $v !== '' && (float) $v > 0 ? (float) $v : null;
    }

    private function fecha(string $v): string
    {
        $d = DateTime::createFromFormat('Y-m-d', $v);
        return $d && $d->format('Y-m-d') === $v ? $v : '';
    }
}
