<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-inventario.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-compras.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-ventas.css')) ?>">
<?php $cop = fn($n) => '$' . number_format((float) $n, 0, ',', '.'); ?>
<div class="ac-head">
    <div><h1 class="adm-h1">Servicios</h1><p class="adm-sub">Reparaciones, cambios y personalizaciones. Ingreso aparte de las ventas.</p></div>
    <div class="ac-acc">
        <?php if ($esAdmin): ?><a href="/admin/servicios/tipos" class="adm-btn"><i class="fas fa-list" aria-hidden="true"></i> Tipos y precios</a><?php endif; ?>
        <a href="/admin/servicios/nuevo" class="adm-btn pri"><i class="fas fa-plus" aria-hidden="true"></i> Registrar servicio</a>
    </div>
</div>

<div class="adm-cards">
    <div class="adm-card"><div><span class="lbl">Ingresos por servicios</span><span class="num" style="display:block"><?= $cop($resumen['ingresos']) ?></span><small><?= (int) $resumen['n'] ?> servicios activos (según filtros)</small></div><i class="fas fa-screwdriver-wrench ico" aria-hidden="true"></i></div>
    <div class="adm-card"><div><span class="lbl">Descuentos otorgados</span><span class="num" style="display:block"><?= $cop($resumen['descuentos']) ?></span></div><i class="fas fa-percent ico" aria-hidden="true"></i></div>
    <?php if ($esAdmin): ?>
    <div class="adm-card"><div><span class="lbl">Utilidad por servicios</span><span class="num" style="display:block"><?= $cop($resumen['ingresos'] - $resumen['costo']) ?></span><small><?= (int) $resumen['sin_costo'] ? (int) $resumen['sin_costo'] . ' insumos sin costo (sobrestima)' : 'Ingresos − costo de insumos' ?></small></div><i class="fas fa-chart-line ico" aria-hidden="true"></i></div>
    <?php endif; ?>
</div>
<?php if ($resumen['por_tipo']): ?>
<div class="av-canales">
    <?php foreach ($resumen['por_tipo'] as $t): ?><span class="ai-chip"><?= e($t['nombre']) ?>: <strong><?= $cop($t['total']) ?></strong> (<?= (int) $t['n'] ?>)</span><?php endforeach; ?>
</div>
<?php endif; ?>

<form method="get" class="ac-filtros">
    <label>Desde<input type="date" name="desde" value="<?= e($f['desde']) ?>"></label>
    <label>Hasta<input type="date" name="hasta" value="<?= e($f['hasta']) ?>"></label>
    <label>Tipo de servicio<select name="tipo"><option value="">Todos</option>
        <?php foreach ($tipos as $t): ?><option value="<?= (int) $t['id'] ?>" <?= (int) $f['tipo'] === (int) $t['id'] ? 'selected' : '' ?>><?= e($t['nombre']) ?></option><?php endforeach; ?></select></label>
    <div class="ac-acc"><button class="adm-btn pri" type="submit">Filtrar</button><a class="adm-btn" href="/admin/servicios">Limpiar</a></div>
</form>

<div class="ai-lista">
<?php foreach ($servicios as $x): ?>
    <a class="ai-fila ac-fila<?= $x['estado'] === 'anulada' ? ' anulada' : '' ?>" href="/admin/servicios/<?= (int) $x['id'] ?>">
        <div class="ai-nombre"><strong>#<?= (int) $x['id'] ?> · <?= e($x['nombre']) ?></strong>
            <small><?= e($x['fecha']) ?> · <?= e(Sale::CANALES[$x['canal']]) ?> · <?= e(Sale::PAGOS[$x['medio_pago']]) ?><?= $x['cliente_nombre'] ? ' · ' . e($x['cliente_nombre']) : '' ?><?= (float) $x['descuento'] > 0 ? ' · desc. ' . $cop($x['descuento']) : '' ?><?= $x['reemplaza_id'] ? ' · corrige #' . (int) $x['reemplaza_id'] : '' ?></small></div>
        <strong class="ac-total"><?= $cop($x['valor_recibido']) ?></strong>
        <?php if ($x['estado'] === 'anulada'): ?><span class="ac-badge">Anulado</span><?php endif; ?>
    </a>
<?php endforeach; ?>
<?php if (!$servicios): ?><p class="adm-sub">No hay servicios con esos filtros.</p><?php endif; ?>
</div>
