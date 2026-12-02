<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-inventario.css')) ?>">
<h1 class="adm-h1">Movimientos de inventario</h1>
<p class="adm-sub"><a href="/admin/inventario" class="underline">← Volver al inventario</a> · últimos 200</p>
<div class="ai-lista">
<?php foreach ($movs as $m): $c = (int) $m['cantidad']; ?>
    <div class="ai-fila ai-mov">
        <div class="ai-nombre"><strong><?= e($m['nombre']) ?></strong><small><?= e($m['created_at']) ?> · <?= e($m['username'] ?? 'sistema') ?><?= $m['motivo'] ? ' · ' . e($m['motivo']) : '' ?></small></div>
        <span class="ai-tipo"><?= e($m['tipo']) ?></span>
        <strong class="<?= $c >= 0 ? 'ai-pos' : 'ai-neg' ?>"><?= $c > 0 ? '+' : '' ?><?= $c ?></strong>
        <span>→ <?= (int) $m['stock_resultante'] ?></span>
    </div>
<?php endforeach; ?>
<?php if (!$movs): ?><p class="adm-sub">Sin movimientos.</p><?php endif; ?>
</div>
