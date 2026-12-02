<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-inventario.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-compras.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-ventas.css')) ?>">
<?php
$edit = $p !== null;
$v = $p ?? ['tipo' => 'nxm', 'activo' => 1, 'lleva' => 2, 'paga' => 1];
$sel = fn($a, $b) => (string) $a === (string) $b ? 'selected' : '';
$num = fn($k) => isset($v[$k]) && $v[$k] !== null && (float) $v[$k] != 0 ? (string) (float) $v[$k] : '';
$linea = function (string $i, ?array $c) use ($productos) { ?>
    <div class="ai-fila av-insumo" data-linea>
        <label class="ac-prod">Producto del combo
            <select name="comp[<?= $i ?>][producto]"><option value="">Elegir…</option>
                <?php foreach ($productos as $pr): ?><option value="<?= (int) $pr['id'] ?>" <?= $c && (int) $c['product_id'] === (int) $pr['id'] ? 'selected' : '' ?>><?= e($pr['nombre']) ?><?= $pr['precio'] !== null ? ' — $' . number_format((float) $pr['precio'], 0, ',', '.') : ' (sin precio)' ?></option><?php endforeach; ?>
            </select></label>
        <label>Cantidad<input type="number" min="1" step="1" name="comp[<?= $i ?>][cantidad]" value="<?= $c ? (int) $c['cantidad'] : 1 ?>"></label>
        <div class="ac-sub"><button type="button" class="adm-btn" data-quitar aria-label="Quitar producto"><i class="fas fa-trash" aria-hidden="true"></i></button></div>
    </div>
<?php };
?>
<p class="adm-sub"><a href="/admin/promociones" class="underline">← Promociones</a></p>
<h1 class="adm-h1"><?= e($titulo) ?></h1>
<form method="post" action="<?= $edit ? '/admin/promociones/' . (int) $p['id'] : '/admin/promociones' ?>" class="ac-form" id="form-promo">
    <?= csrf_field() ?>
    <div class="ai-fila ac-cab av-cab">
        <label class="ac-obs">Nombre<input type="text" name="nombre" required maxlength="120" value="<?= e($v['nombre'] ?? '') ?>" placeholder="Ej. 2x1 en virolas de diciembre"></label>
        <label class="ac-obs">Tipo
            <select name="tipo" id="tipo-promo"><?php foreach (Promotion::TIPOS as $k => $t): ?><option value="<?= $k ?>" <?= $sel($v['tipo'], $k) ?>><?= e($t) ?></option><?php endforeach; ?></select></label>

        <label class="ac-obs" data-para="nxm segunda_pct cantidad">Aplica a
            <select name="product_id"><option value="">Cualquier producto</option>
                <?php foreach ($productos as $pr): ?><option value="<?= (int) $pr['id'] ?>" <?= $sel($v['product_id'] ?? '', $pr['id']) ?>><?= e($pr['nombre']) ?></option><?php endforeach; ?></select></label>

        <label data-para="nxm">Lleva (N)<input type="number" min="2" step="1" name="lleva" value="<?= e($num('lleva')) ?>"></label>
        <label data-para="nxm">Paga (M)<input type="number" min="1" step="1" name="paga" value="<?= e($num('paga')) ?>"></label>
        <label data-para="cantidad">Desde (unidades)<input type="number" min="2" step="1" name="cant_min" value="<?= e($num('cant_min')) ?>"></label>
        <label data-para="segunda_pct cantidad">Descuento (%)<input type="number" min="1" max="100" step="any" name="pct" value="<?= e($num('pct')) ?>"></label>
        <label data-para="combo">Precio del combo ($)<input type="number" min="1" step="1" name="combo_precio" value="<?= e($num('combo_precio')) ?>"></label>

        <label>Vigente desde (opc.)<input type="date" name="desde" value="<?= e($v['desde'] ?? '') ?>"></label>
        <label>Vigente hasta (opc.)<input type="date" name="hasta" value="<?= e($v['hasta'] ?? '') ?>"></label>
        <label class="av-chk ac-obs"><input type="checkbox" name="activo" value="1" <?= !empty($v['activo']) ? 'checked' : '' ?>> Activa</label>
    </div>

    <div data-para="combo">
        <h2 class="adm-h2">Productos del combo</h2>
        <p class="adm-sub">El descuento del combo se reparte entre sus productos según su precio de catálogo.</p>
        <div class="ai-lista" id="lineas"><?php if ($edit && $v['tipo'] === 'combo') { foreach ($v['componentes'] as $n => $c) { $linea((string) $n, $c); } } else { $linea('0', null); $linea('1', null); } ?></div>
        <template id="tpl-linea"><?php $linea('__i__', null); ?></template>
        <button type="button" class="adm-btn" id="agregar-linea"><i class="fas fa-plus" aria-hidden="true"></i> Agregar producto</button>
    </div>

    <div class="ai-barra"><button type="submit" class="adm-btn pri"><i class="fas fa-floppy-disk" aria-hidden="true"></i> Guardar</button></div>
</form>
<script src="<?= e(asset('/assets/js/admin-promociones.js')) ?>"></script>
