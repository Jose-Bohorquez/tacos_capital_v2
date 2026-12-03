<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-inventario.css')) ?>">
<?php
$cop = fn($n) => '$' . number_format((float) $n, 0, ',', '.');
$filtros = ['' => 'Todos', 'agotados' => 'Agotados', 'bajos' => 'Stock bajo', 'sin_costo' => 'Sin costo', 'ocultos' => 'Ocultos en web'];
?>
<h1 class="adm-h1">Inventario</h1>
<p class="adm-sub">Corrige aquí lo que realmente hay. Cada cambio de cantidad queda en el historial.</p>

<div class="adm-cards">
    <div class="adm-card"><div><span class="lbl">Unidades en stock</span><span class="num" style="display:block"><?= (int) $resumen['unidades'] ?></span><small><?= (int) $resumen['productos'] ?> productos</small></div><i class="fas fa-boxes-stacked ico" aria-hidden="true"></i></div>
    <div class="adm-card"><div><span class="lbl">Valor al costo</span><span class="num" style="display:block"><?= $cop($resumen['valor_costo']) ?></span><small><?= (int) $resumen['sin_costo'] ?> sin costo (no suman)</small></div><i class="fas fa-coins ico" aria-hidden="true"></i></div>
    <div class="adm-card"><div><span class="lbl">Valor potencial de venta</span><span class="num" style="display:block"><?= $cop($resumen['valor_venta']) ?></span><small>Utilidad potencial: <?= $cop($resumen['venta_con_costo'] - $resumen['valor_costo']) ?> (solo productos con costo)</small></div><i class="fas fa-tags ico" aria-hidden="true"></i></div>
</div>

<form method="get" class="ai-filtros">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Buscar producto…" aria-label="Buscar producto">
    <?php foreach ($filtros as $k => $txt): ?>
        <button type="submit" name="f" value="<?= e($k) ?>" class="ai-chip<?= $filtro === $k ? ' on' : '' ?>"><?= e($txt) ?><?php if ($k === 'agotados'): ?> (<?= (int) $resumen['agotados'] ?>)<?php elseif ($k === 'bajos'): ?> (<?= (int) $resumen['bajos'] ?>)<?php elseif ($k === 'ocultos'): ?> (<?= (int) $resumen['ocultos'] ?>)<?php endif; ?></button>
    <?php endforeach; ?>
</form>

<form method="post" action="/admin/inventario" class="ai-form">
    <?= csrf_field() ?>
    <div class="ai-lista">
        <?php foreach ($items as $it): $id = (int) $it['id']; ?>
        <div class="ai-fila<?= (int) $it['stock'] <= 0 ? ' agotado' : '' ?>">
            <div class="ai-nombre">
                <strong><?= e($it['nombre']) ?></strong>
                <small><?= e($it['categoria'] ?? 'Sin categoría') ?> · Venta <?= $it['precio'] !== null ? $cop($it['precio']) : '—' ?> · <a href="/admin/inventario/movimientos?producto=<?= $id ?>">historial</a></small>
            </div>
            <?php if ($it['variantes']): $suma = array_sum(array_column($it['variantes'], 's')); $sinAsignar = (int) $it['stock'] - $suma; ?>
            <div class="ai-stockvar">
                <span>Stock total: <strong><?= (int) $it['stock'] ?></strong> (suma de variantes)</span>
                <?php if ($sinAsignar !== 0): ?><small class="ai-sinasig">Sin asignar a una variante: <?= $sinAsignar ?>. Al guardar las variantes queda en 0.</small><?php endif; ?>
            </div>
            <?php else: ?>
            <label>Stock<input type="number" min="0" inputmode="numeric" name="fila[<?= $id ?>][stock]" value="<?= (int) $it['stock'] ?>"></label>
            <?php endif; ?>
            <label>Mínimo<input type="number" min="0" inputmode="numeric" name="fila[<?= $id ?>][stock_minimo]" value="<?= (int) $it['stock_minimo'] ?>"></label>
            <label>Costo<input type="text" inputmode="numeric" name="fila[<?= $id ?>][costo]" value="<?= $it['costo'] !== null ? (int) $it['costo'] : '' ?>" placeholder="sin costo"></label>
            <label class="ai-pub"><input type="checkbox" name="fila[<?= $id ?>][publicado]" value="1" <?= $it['publicado'] ? 'checked' : '' ?>> En la web</label>
            <?php if ($it['variantes']): ?>
            <div class="ai-vars" role="group" aria-label="Stock por variante de <?= e($it['nombre']) ?>">
                <?php foreach ($it['variantes'] as $v): ?>
                <label class="ai-var<?= $v['s'] <= 0 ? ' agotado' : '' ?>"><span><?= e($v['e']) ?></span><input type="number" min="0" inputmode="numeric" name="fila[<?= $id ?>][variantes][<?= (int) $v['id'] ?>]" value="<?= (int) $v['s'] ?>"></label>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php if (!$items): ?><p class="adm-sub">Sin resultados.</p><?php endif; ?>
    </div>
    <div class="ai-barra">
        <input type="text" name="motivo" maxlength="200" placeholder="Motivo (ej. conteo físico 2 dic)" aria-label="Motivo del ajuste">
        <button type="submit" class="adm-btn pri"><i class="fas fa-floppy-disk" aria-hidden="true"></i> Guardar cambios</button>
        <a href="/admin/inventario/movimientos" class="adm-btn">Historial</a>
    </div>
</form>
