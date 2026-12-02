<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-inventario.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-compras.css')) ?>">
<?php $cop = fn($n) => '$' . number_format((float) $n, 0, ',', '.'); ?>
<div class="ac-head">
    <div><h1 class="adm-h1">Compras</h1><p class="adm-sub">Mercancía comprada a proveedores. Cada compra suma al inventario.</p></div>
    <a href="/admin/compras/nueva" class="adm-btn pri"><i class="fas fa-plus" aria-hidden="true"></i> Registrar compra</a>
</div>

<div class="adm-cards">
    <div class="adm-card"><div><span class="lbl">Total invertido</span><span class="num" style="display:block"><?= $cop($resumen['total']) ?></span><small><?= (int) $resumen['n'] ?> compras activas (según filtros)</small></div><i class="fas fa-cart-shopping ico" aria-hidden="true"></i></div>
</div>

<form method="get" class="ac-filtros">
    <label>Desde<input type="date" name="desde" value="<?= e($f['desde']) ?>"></label>
    <label>Hasta<input type="date" name="hasta" value="<?= e($f['hasta']) ?>"></label>
    <label>Producto
        <select name="producto"><option value="">Todos</option>
            <?php foreach ($productos as $p): ?><option value="<?= (int) $p['id'] ?>" <?= (int) $f['producto'] === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['nombre']) ?></option><?php endforeach; ?>
        </select></label>
    <label>Proveedor<input type="search" name="proveedor" value="<?= e($f['proveedor']) ?>" list="lista-prov" placeholder="Todos"></label>
    <datalist id="lista-prov"><?php foreach ($proveedores as $pv): ?><option value="<?= e($pv) ?>"><?php endforeach; ?></datalist>
    <div class="ac-acc"><button class="adm-btn pri" type="submit">Filtrar</button><a class="adm-btn" href="/admin/compras">Limpiar</a></div>
</form>

<div class="ai-lista">
<?php foreach ($compras as $c): ?>
    <a class="ai-fila ac-fila<?= $c['estado'] === 'anulada' ? ' anulada' : '' ?>" href="/admin/compras/<?= (int) $c['id'] ?>">
        <div class="ai-nombre"><strong>#<?= (int) $c['id'] ?> · <?= e($c['proveedor'] ?: 'Sin proveedor') ?></strong>
            <small><?= e($c['fecha']) ?> · <?= (int) $c['lineas'] ?> producto(s), <?= (int) $c['unidades'] ?> unid.<?= $c['reemplaza_id'] ? ' · corrige #' . (int) $c['reemplaza_id'] : '' ?></small></div>
        <strong class="ac-total"><?= $cop($c['total']) ?></strong>
        <?php if ($c['estado'] === 'anulada'): ?><span class="ac-badge">Anulada</span><?php endif; ?>
    </a>
<?php endforeach; ?>
<?php if (!$compras): ?><p class="adm-sub">No hay compras con esos filtros.</p><?php endif; ?>
</div>
