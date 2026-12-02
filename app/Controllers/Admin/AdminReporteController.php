<?php

/** Indicadores, reportes por período y exportación (CSV para Excel; PDF vía imprimir). Solo admin: son datos financieros. */
final class AdminReporteController extends Controller
{
    private const PERIODOS = ['hoy' => 'Hoy', 'semana' => 'Esta semana', 'mes' => 'Este mes', 'mes_anterior' => 'Mes anterior', 'anio' => 'Este año'];

    public function index(): void
    {
        AuthMiddleware::admin();
        [$d, $h, $periodo] = $this->periodo();
        $dias = (int) (new DateTime($d))->diff(new DateTime($h))->days + 1;
        // Período anterior de igual duración, inmediatamente antes: base de la comparación.
        $hPrev = (new DateTime($d))->modify('-1 day')->format('Y-m-d');
        $dPrev = (new DateTime($hPrev))->modify('-' . ($dias - 1) . ' days')->format('Y-m-d');
        $grupo = Request::query('grupo');
        if (!isset(Report::GRUPOS[$grupo])) { $grupo = $dias <= 31 ? 'dia' : ($dias <= 120 ? 'semana' : 'mes'); }

        $r = new Report();
        $inv = new Inventory();
        $this->render('admin/reportes/index', [
            'titulo' => 'Reportes',
            'periodos' => self::PERIODOS, 'periodo' => $periodo, 'd' => $d, 'h' => $h, 'dPrev' => $dPrev, 'hPrev' => $hPrev, 'grupo' => $grupo,
            'actual' => $r->resumen($d, $h),
            'previo' => $r->resumen($dPrev, $hPrev),
            'serie' => $r->serie($d, $h, $grupo),
            'masVendidos' => $r->productos($d, $h, 'unidades'),
            'masRentables' => $r->productos($d, $h, 'utilidad'),
            'bajaRotacion' => $r->bajaRotacion($d, $h),
            'stockBajo' => array_slice($inv->lista('', 'bajos'), 0, 15),
            'inventario' => $inv->resumen(),
        ], layout: 'layouts/admin');
    }

    public function exportar(): void
    {
        AuthMiddleware::admin();
        [$d, $h] = $this->periodo();
        $tipo = Request::query('tipo');
        $res = (new Report())->exportar($tipo, $d, $h, ['producto' => (int) Request::query('producto') ?: null, 'tipo' => Request::query('tipo_mov')]);
        if ($res === null) { $this->notFound(); }
        [$cab, $filas] = $res;

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="tacoscapital_' . $tipo . '_' . $d . '_' . $h . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // BOM: Excel abre UTF-8 con tildes
        fputcsv($out, $cab, ';');
        foreach ($filas as $f) { fputcsv($out, array_map([$this, 'celda'], $f), ';'); }
        fclose($out);
        exit;
    }

    /** Números con coma decimal (Excel en español) y texto a salvo de inyección de fórmulas (=, +, -, @). */
    private function celda(mixed $v): string
    {
        if ($v === null) { return ''; }
        if (is_numeric($v) && !is_string($v)) { return $this->num((float) $v); }
        $s = (string) $v;
        if (is_numeric($s) && !preg_match('/^0\d/', $s)) { return $this->num((float) $s); }
        return $s !== '' && strpbrk($s[0], "=+-@\t\r") !== false ? "'" . $s : $s;
    }

    private function num(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, ',', ''), '0'), ',');
    }

    /** @return array{0:string,1:string,2:string} desde, hasta, clave del período */
    private function periodo(): array
    {
        $hoy = date('Y-m-d');
        $p = Request::query('periodo', 'mes');
        $f = fn(string $v) => ($x = DateTime::createFromFormat('Y-m-d', $v)) && $x->format('Y-m-d') === $v ? $v : '';
        $desde = $f(Request::query('desde'));
        $hasta = $f(Request::query('hasta'));
        if ($desde !== '' && $hasta !== '') {
            if ($desde > $hasta) { [$desde, $hasta] = [$hasta, $desde]; }
            return [$desde, min($hasta, '9999-12-31'), 'personalizado'];
        }
        return match ($p) {
            'hoy' => [$hoy, $hoy, 'hoy'],
            'semana' => [(new DateTime($hoy))->modify('monday this week')->format('Y-m-d'), $hoy, 'semana'],
            'mes_anterior' => [(new DateTime($hoy))->modify('first day of last month')->format('Y-m-d'), (new DateTime($hoy))->modify('last day of last month')->format('Y-m-d'), 'mes_anterior'],
            'anio' => [date('Y-01-01'), $hoy, 'anio'],
            default => [date('Y-m-01'), $hoy, 'mes'],
        };
    }
}
