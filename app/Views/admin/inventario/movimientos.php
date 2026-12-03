<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-inventario.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-compras.css')) ?>">
<?php $tipos = ['inicial', 'compra', 'venta', 'servicio', 'devolucion', 'ajuste', 'anulacion']; ?>
<h1 class="adm-h1">Movimientos de inventario</h1>
<p class="adm-sub"><a href="/admin/inventario" class="underline">← Volver al inventario</a> · máximo 300 resultados</p>
<form method="get" class="ac-filtros">
    <label>Desde<input type="date" name="desde" value="<?= e($f['desde']) ?>"></label>
    <label>Hasta<input type="date" name="hasta" value="<?= e($f['hasta']) ?>"></label>
    <label>Tipo<select name="tipo"><option value="">Todos</option><?php foreach ($tipos as $t): ?><option value="<?= $t ?>" <?= $f['tipo'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></label>
    <label>Producto<select name="producto"><option value="">Todos</option>
        <?php foreach ($productos as $p): ?><option value="<?= (int) $p['id'] ?>" <?= (int) $f['producto'] === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['nombre']) ?></option><?php endforeach; ?></select></label>
    <div class="ac-acc">
        <button class="adm-btn pri" type="submit">Filtrar</button><a class="adm-btn" href="/admin/inventario/movimientos">Limpiar</a>
        <a class="adm-btn" href="/admin/reportes/exportar?tipo=movimientos&<?= e(http_build_query(['desde' => $f['desde'] ?: '2000-01-01', 'hasta' => $f['hasta'] ?: date('Y-m-d'), 'producto' => $f['producto'], 'tipo_mov' => $f['tipo']])) ?>"><i class="fas fa-file-csv" aria-hidden="true"></i> Excel</a>
    </div>
</form>
<div class="ai-lista">
<?php foreach ($movs as $m): $c = (int) $m['cantidad']; ?>
    <div class="ai-fila ai-mov">
        <div class="ai-nombre"><strong><?= e($m['nombre']) ?><?= !empty($m['variante']) ? ' · ' . e($m['variante']) : '' ?></strong><small><?= e($m['created_at']) ?> · <?= e($m['username'] ?? 'sistema') ?><?= $m['motivo'] ? ' · ' . e($m['motivo']) : '' ?></small></div>
        <span class="ai-tipo"><?= e($m['tipo']) ?></span>
        <strong class="<?= $c >= 0 ? 'ai-pos' : 'ai-neg' ?>"><?= $c > 0 ? '+' : '' ?><?= $c ?></strong>
        <span>→ <?= (int) $m['stock_resultante'] ?></span>
    </div>
<?php endforeach; ?>
<?php if (!$movs): ?><p class="adm-sub">Sin movimientos con esos filtros.</p><?php endif; ?>
</div>
