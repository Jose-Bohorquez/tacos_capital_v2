<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-inventario.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-compras.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-ventas.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-reportes.css')) ?>">
<?php
$cop = fn($n) => '$' . number_format((float) $n, 0, ',', '.');
$delta = function ($a, $b) {
    $a = (float) $a; $b = (float) $b;
    if ($b == 0.0) { return $a > 0 ? 'nuevo' : '—'; }
    return sprintf('%+.1f %%', ($a - $b) / abs($b) * 100);
};
$clsDelta = fn($a, $b, $subeEsBueno = true) => (float) $a == (float) $b ? '' : (((float) $a > (float) $b) === $subeEsBueno ? 'ar-up' : 'ar-down');
$v = $actual['ventas']; $s = $actual['servicios']; $c = $actual['compras'];
$vp = $previo['ventas']; $sp = $previo['servicios']; $cp = $previo['compras'];
$q = http_build_query(['desde' => $d, 'hasta' => $h]);
$sinCosto = (int) $v['sin_costo'] + (int) $s['sin_costo'];
$kpi = function (string $lbl, $valor, $prev, string $icono, string $nota = '', bool $sube = true) use ($cop, $delta, $clsDelta) { ?>
    <div class="adm-card"><div><span class="lbl"><?= e($lbl) ?></span><span class="num" style="display:block"><?= $cop($valor) ?></span>
        <?php if ($prev !== null): ?><small class="<?= $clsDelta($valor, $prev, $sube) ?>">vs. período anterior: <?= $delta($valor, $prev) ?></small><?php endif; ?>
        <?php if ($nota): ?><small><?= e($nota) ?></small><?php endif; ?></div><i class="fas fa-<?= $icono ?> ico" aria-hidden="true"></i></div>
<?php };
?>
<div class="ac-head no-print">
    <div><h1 class="adm-h1">Reportes</h1><p class="adm-sub"><?= e($d) ?> → <?= e($h) ?> · comparado con <?= e($dPrev) ?> → <?= e($hPrev) ?></p></div>
    <button type="button" class="adm-btn" id="imprimir"><i class="fas fa-print" aria-hidden="true"></i> Imprimir / PDF</button>
</div>
<h1 class="ar-solo-print">Tacos Capital — Reporte <?= e($d) ?> a <?= e($h) ?></h1>

<form method="get" class="ar-periodos no-print">
    <?php foreach ($periodos as $k => $t): ?><a class="ai-chip<?= $periodo === $k ? ' on' : '' ?>" href="/admin/reportes?periodo=<?= $k ?>"><?= e($t) ?></a><?php endforeach; ?>
    <label>Desde<input type="date" name="desde" value="<?= e($d) ?>"></label>
    <label>Hasta<input type="date" name="hasta" value="<?= e($h) ?>"></label>
    <button class="adm-btn pri" type="submit">Aplicar</button>
</form>

<h2 class="adm-h2">Resultados del período</h2>
<div class="adm-cards">
    <?php $kpi('Total vendido (productos)', $v['total'], $vp['total'], 'sack-dollar', (int) $v['n'] . ' venta(s)'); ?>
    <?php $kpi('Ingresos por servicios', $s['ingresos'], $sp['ingresos'], 'screwdriver-wrench', (int) $s['n'] . ' servicio(s)'); ?>
    <?php $kpi('Inversión en mercancía (compras)', $c['total'], $cp['total'], 'cart-shopping', (int) $c['n'] . ' compra(s)', false); ?>
    <?php $kpi('Costo de la mercancía vendida', $v['costo'], $vp['costo'], 'boxes-packing', '', false); ?>
    <?php $kpi('Descuentos otorgados', (float) $v['descuentos'] + (float) $s['descuentos'], (float) $vp['descuentos'] + (float) $sp['descuentos'], 'percent', 'ventas + servicios', false); ?>
    <?php $kpi('Utilidad bruta total', $actual['utilidad_bruta'], $previo['utilidad_bruta'], 'chart-line', 'Productos ' . $cop($actual['utilidad_productos']) . ' · Servicios ' . $cop($actual['utilidad_servicios'])); ?>
</div>
<?php if ($sinCosto > 0): ?><p class="av-aviso">⚠ <?= $sinCosto ?> línea(s) vendidas sin costo registrado: la utilidad está sobrestimada. Completa los costos en Inventario.</p><?php endif; ?>

<h2 class="adm-h2">Ventas por canal</h2>
<div class="av-canales">
    <?php foreach (Sale::CANALES as $k => $t): $x = $actual['canales'][$k] ?? null; ?>
        <span class="ai-chip"><?= e($t) ?>: <strong><?= $cop($x['total'] ?? 0) ?></strong> (<?= (int) ($x['n'] ?? 0) ?> venta(s))</span>
    <?php endforeach; ?>
</div>

<h2 class="adm-h2">Inventario hoy</h2>
<div class="adm-cards">
    <?php $kpi('Valor al costo', $inventario['valor_costo'], null, 'coins', (int) $inventario['sin_costo'] . ' producto(s) sin costo (no suman)'); ?>
    <?php $kpi('Valor potencial de venta', $inventario['valor_venta'], null, 'tags'); ?>
    <?php $kpi('Utilidad potencial', (float) $inventario['venta_con_costo'] - (float) $inventario['valor_costo'], null, 'arrow-trend-up', 'solo productos con costo'); ?>
    <div class="adm-card <?= (int) $inventario['agotados'] > 0 ? 'warn' : '' ?>"><div><span class="lbl">Agotados</span><span class="num" style="display:block"><?= (int) $inventario['agotados'] ?></span><small><?= (int) $inventario['bajos'] ?> con stock bajo</small></div><i class="fas fa-box-open ico" aria-hidden="true"></i></div>
</div>

<h2 class="adm-h2">Evolución</h2>
<div class="ar-barra no-print">
    <?php foreach (Report::GRUPOS as $k => $t): ?><a class="ai-chip<?= $grupo === $k ? ' on' : '' ?>" href="/admin/reportes?<?= $q ?>&periodo=<?= e($periodo) ?>&grupo=<?= $k ?>">Por <?= e(mb_strtolower($t)) ?></a><?php endforeach; ?>
</div>
<div class="ar-tabla"><table>
    <thead><tr><th><?= e(Report::GRUPOS[$grupo]) ?></th><th>Ventas</th><th># ventas</th><th>Servicios</th><th>Compras</th></tr></thead>
    <tbody>
    <?php foreach ($serie as $r): ?><tr><td><?= e($grupo === 'semana' ? 'Sem. ' . $r['k'] : $r['k']) ?></td><td><?= $cop($r['ventas']) ?></td><td><?= (int) $r['n_ventas'] ?></td><td><?= $cop($r['servicios']) ?></td><td><?= $cop($r['compras']) ?></td></tr><?php endforeach; ?>
    <?php if (!$serie): ?><tr><td colspan="5">Sin movimientos en el período.</td></tr><?php endif; ?>
    </tbody>
</table></div>

<h2 class="adm-h2">Productos más vendidos</h2>
<div class="ar-tabla"><table>
    <thead><tr><th>Producto</th><th>Unid.</th><th>Ingresos</th></tr></thead>
    <tbody><?php foreach ($masVendidos as $r): ?><tr><td><?= e($r['nombre']) ?></td><td><?= (int) $r['unidades'] ?></td><td><?= $cop($r['ingresos']) ?></td></tr><?php endforeach; ?>
    <?php if (!$masVendidos): ?><tr><td colspan="3">Sin ventas en el período.</td></tr><?php endif; ?></tbody>
</table></div>

<h2 class="adm-h2">Productos con mayor rentabilidad</h2>
<div class="ar-tabla"><table>
    <thead><tr><th>Producto</th><th>Utilidad</th><th>Margen</th><th>Unid.</th></tr></thead>
    <tbody><?php foreach ($masRentables as $r): $m = (float) $r['ingresos_con_costo'] > 0 ? (float) $r['utilidad'] / (float) $r['ingresos_con_costo'] * 100 : null; ?>
        <tr><td><?= e($r['nombre']) ?></td><td><?= $r['utilidad'] !== null ? $cop($r['utilidad']) : 'sin costo' ?></td><td><?= $m !== null ? number_format($m, 1, ',', '.') . ' %' : '—' ?></td><td><?= (int) $r['unidades'] ?></td></tr><?php endforeach; ?>
    <?php if (!$masRentables): ?><tr><td colspan="4">Sin ventas en el período.</td></tr><?php endif; ?></tbody>
</table></div>
<p class="adm-sub">Utilidad = ingresos de la línea − costo (solo líneas con costo conocido; no incluye el descuento sobre el total).</p>

<h2 class="adm-h2">Menor rotación (con stock)</h2>
<div class="ar-tabla"><table>
    <thead><tr><th>Producto</th><th>Stock</th><th>Vendidas en el período</th></tr></thead>
    <tbody><?php foreach ($bajaRotacion as $r): ?><tr><td><?= e($r['nombre']) ?></td><td><?= (int) $r['stock'] ?></td><td><?= (int) $r['unidades'] ?></td></tr><?php endforeach; ?>
    <?php if (!$bajaRotacion): ?><tr><td colspan="3">No hay productos con stock.</td></tr><?php endif; ?></tbody>
</table></div>

<h2 class="adm-h2">Stock bajo <small class="adm-sub">(según el mínimo de cada producto)</small></h2>
<div class="ar-tabla"><table>
    <thead><tr><th>Producto</th><th>Stock</th><th>Mínimo</th></tr></thead>
    <tbody><?php foreach ($stockBajo as $r): ?><tr><td><?= e($r['nombre']) ?></td><td><?= (int) $r['stock'] ?></td><td><?= (int) $r['stock_minimo'] ?></td></tr><?php endforeach; ?>
    <?php if (!$stockBajo): ?><tr><td colspan="3">Ningún producto bajo su mínimo (o no hay mínimos definidos).</td></tr><?php endif; ?></tbody>
</table></div>

<section class="ar-export no-print">
    <h2 class="adm-h2">Exportar a Excel (CSV)</h2>
    <p class="adm-sub">Usa el período de arriba. Se abre directo en Excel.</p>
    <div class="ac-acc" style="flex-wrap:wrap">
        <?php foreach (['ventas' => 'Ventas', 'compras' => 'Compras', 'servicios' => 'Servicios', 'rentabilidad' => 'Rentabilidad por producto', 'movimientos' => 'Movimientos de inventario', 'inventario' => 'Inventario actual'] as $k => $t): ?>
            <a class="adm-btn" href="/admin/reportes/exportar?tipo=<?= $k ?>&<?= $q ?>"><i class="fas fa-file-csv" aria-hidden="true"></i> <?= e($t) ?></a>
        <?php endforeach; ?>
    </div>
</section>
<script src="<?= e(asset('/assets/js/admin-reportes.js')) ?>"></script>
