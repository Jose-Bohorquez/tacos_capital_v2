<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-inventario.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-compras.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-ventas.css')) ?>">
<?php $cop = fn($n) => '$' . number_format((float) $n, 0, ',', '.'); ?>
<div class="ac-head">
    <div><h1 class="adm-h1">Ventas</h1><p class="adm-sub">Todas las ventas, por cualquier canal. Cada venta descuenta del inventario.</p></div>
    <a href="/admin/ventas/nueva" class="adm-btn pri"><i class="fas fa-plus" aria-hidden="true"></i> Registrar venta</a>
</div>

<div class="adm-cards">
    <div class="adm-card"><div><span class="lbl">Total vendido</span><span class="num" style="display:block"><?= $cop($resumen['total']) ?></span><small><?= (int) $resumen['n'] ?> ventas activas (según filtros)</small></div><i class="fas fa-sack-dollar ico" aria-hidden="true"></i></div>
    <div class="adm-card"><div><span class="lbl">Descuentos otorgados</span><span class="num" style="display:block"><?= $cop($resumen['descuentos']) ?></span><small>De ellos <?= $cop($resumen['por_promos']) ?> por promociones</small></div><i class="fas fa-percent ico" aria-hidden="true"></i></div>
    <?php if ($esAdmin): ?>
    <div class="adm-card"><div><span class="lbl">Utilidad bruta</span><span class="num" style="display:block"><?= $cop($resumen['total'] - $resumen['costo']) ?></span><small><?= (int) $resumen['sin_costo'] ? (int) $resumen['sin_costo'] . ' líneas sin costo (sobrestima)' : 'Total − costo de lo vendido' ?></small></div><i class="fas fa-chart-line ico" aria-hidden="true"></i></div>
    <?php endif; ?>
</div>
<div class="av-canales">
    <?php foreach (Sale::CANALES as $k => $t): $c = $resumen['canales'][$k] ?? null; ?>
        <span class="ai-chip"><?= e($t) ?>: <strong><?= $cop($c['total'] ?? 0) ?></strong> (<?= (int) ($c['n'] ?? 0) ?>)</span>
    <?php endforeach; ?>
</div>

<form method="get" class="ac-filtros">
    <label>Desde<input type="date" name="desde" value="<?= e($f['desde']) ?>"></label>
    <label>Hasta<input type="date" name="hasta" value="<?= e($f['hasta']) ?>"></label>
    <label>Canal<select name="canal"><option value="">Todos</option><?php foreach (Sale::CANALES as $k => $t): ?><option value="<?= $k ?>" <?= $f['canal'] === $k ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></label>
    <label>Producto<select name="producto"><option value="">Todos</option>
        <?php foreach ($productos as $p): ?><option value="<?= (int) $p['id'] ?>" <?= (int) $f['producto'] === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['nombre']) ?></option><?php endforeach; ?></select></label>
    <div class="ac-acc"><button class="adm-btn pri" type="submit">Filtrar</button><a class="adm-btn" href="/admin/ventas">Limpiar</a></div>
</form>

<div class="ai-lista">
<?php foreach ($ventas as $s): ?>
    <a class="ai-fila ac-fila<?= $s['estado'] === 'anulada' ? ' anulada' : '' ?>" href="/admin/ventas/<?= (int) $s['id'] ?>">
        <div class="ai-nombre"><strong>#<?= (int) $s['id'] ?> · <?= e(Sale::CANALES[$s['canal']]) ?> · <?= e(Sale::PAGOS[$s['medio_pago']]) ?></strong>
            <small><?= e($s['fecha']) ?> · <?= (int) $s['unidades'] ?> unid.<?= $s['cliente_nombre'] ? ' · ' . e($s['cliente_nombre']) : '' ?><?= (float) $s['descuento'] > 0 ? ' · desc. ' . $cop($s['descuento']) : '' ?><?= $s['reemplaza_id'] ? ' · corrige #' . (int) $s['reemplaza_id'] : '' ?></small></div>
        <strong class="ac-total"><?= $cop($s['total']) ?></strong>
        <?php if ($s['estado'] === 'anulada'): ?><span class="ac-badge">Anulada</span><?php endif; ?>
    </a>
<?php endforeach; ?>
<?php if (!$ventas): ?><p class="adm-sub">No hay ventas con esos filtros.</p><?php endif; ?>
</div>
