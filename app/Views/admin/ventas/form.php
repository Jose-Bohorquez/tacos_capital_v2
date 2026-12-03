<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-inventario.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-compras.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-ventas.css')) ?>">
<?php
$edit = $venta !== null;
$v = $venta ?? [];
$limite = Sale::LIMITE_DESCUENTO_VENDEDOR;
$cop = fn($n) => '$' . number_format((float) $n, 0, ',', '.');
// Una línea. $i = índice (o __i__ en la plantilla), $it = datos previos (al corregir).
$linea = function (string $i, ?array $it) use ($productos, $esAdmin, $cop, $promos) {
    $modo = 'ninguno'; $valor = '';
    if ($it && !empty($it['promotion_id']) && ($it['promo_tipo'] ?? '') !== 'combo') {
        $modo = 'promo:' . (int) $it['promotion_id'];
    } elseif ($it && (float) $it['descuento'] > 0) { // al corregir (y en combos) se reconstruye como precio final unitario
        $modo = 'precio_final'; $valor = round((float) $it['subtotal'] / max(1, (int) $it['cantidad']), 2);
    }
    ?>
    <div class="ai-fila av-linea" data-linea>
        <div class="ac-prod av-prodcol">
        <label>Producto
            <select name="items[<?= $i ?>][producto]" required data-producto>
                <option value="">Elegir…</option>
                <?php foreach ($productos as $p): ?>
                    <option value="<?= (int) $p['id'] ?>" data-precio="<?= $p['precio'] !== null ? (int) $p['precio'] : '' ?>" data-stock="<?= (int) $p['stock'] ?>"<?= Inventory::attrsVariantes($p) ?><?= $esAdmin ? ' data-costo="' . ($p['costo'] !== null ? (float) $p['costo'] : '') . '"' : '' ?> <?= $it && (int) $it['product_id'] === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['nombre']) ?> (stock <?= (int) $p['stock'] ?>)</option>
                <?php endforeach; ?>
            </select></label>
        <label data-var-wrap hidden><span data-var-tipo>Variante</span>
            <select name="items[<?= $i ?>][variante]" data-variante data-sel="<?= $it ? (int) ($it['variant_id'] ?? 0) : 0 ?>" disabled></select></label>
        </div>
        <label>Cantidad<input type="number" min="1" step="1" inputmode="numeric" required name="items[<?= $i ?>][cantidad]" value="<?= $it ? (int) $it['cantidad'] : 1 ?>" data-cant></label>
        <label>Precio catálogo<input type="text" readonly tabindex="-1" data-precio-txt value="<?= $it ? $cop($it['precio_original']) : '—' ?>"></label>
        <label>Descuento
            <select name="items[<?= $i ?>][modo]" data-modo>
                <option value="ninguno" <?= $modo === 'ninguno' ? 'selected' : '' ?>>Sin descuento</option>
                <option value="valor">Valor $ (de la línea)</option>
                <option value="porcentaje">Porcentaje %</option>
                <option value="precio_final" <?= $modo === 'precio_final' ? 'selected' : '' ?>>Precio final unitario</option>
                <?php $lineaPromos = array_filter($promos, fn($x) => $x['tipo'] !== 'combo'); if ($lineaPromos): ?>
                <optgroup label="Promociones">
                    <?php foreach ($lineaPromos as $pr): ?>
                    <option value="promo:<?= (int) $pr['id'] ?>" data-promo data-tipo="<?= e($pr['tipo']) ?>" data-lleva="<?= (int) $pr['lleva'] ?>" data-paga="<?= (int) $pr['paga'] ?>" data-pct="<?= (float) $pr['pct'] ?>" data-min="<?= (int) $pr['cant_min'] ?>" data-producto="<?= (int) $pr['product_id'] ?>" <?= $modo === 'promo:' . (int) $pr['id'] ? 'selected' : '' ?>><?= e($pr['nombre']) ?> (<?= e(Promotion::etiqueta($pr)) ?>)</option>
                    <?php endforeach; ?>
                </optgroup>
                <?php endif; ?>
            </select></label>
        <label>Valor<input type="number" min="0" step="any" inputmode="decimal" name="items[<?= $i ?>][valor]" value="<?= $valor ?>" data-valor></label>
        <div class="ac-sub"><span>Subtotal: <strong data-sub>$0</strong> <em class="av-alerta" data-alerta hidden></em></span><button type="button" class="adm-btn" data-quitar aria-label="Quitar línea"><i class="fas fa-trash" aria-hidden="true"></i></button></div>
    </div>
<?php };
$sel = fn($a, $b) => $a === $b ? 'selected' : '';
$productosPorId = array_column($productos, null, 'id');
?>
<p class="adm-sub"><a href="<?= $edit ? '/admin/ventas/' . (int) $venta['id'] : '/admin/ventas' ?>" class="underline">← Volver</a></p>
<h1 class="adm-h1"><?= e($titulo) ?></h1>
<?php if ($edit): ?><p class="adm-sub">Al guardar, la venta original queda anulada (su stock se reingresa) y se registra una nueva con estos datos.</p><?php endif; ?>

<form method="post" action="<?= $edit ? '/admin/ventas/' . (int) $venta['id'] : '/admin/ventas' ?>" class="ac-form" id="form-venta" data-limite="<?= $limite ?>" data-admin="<?= $esAdmin ? '1' : '0' ?>">
    <?= csrf_field() ?>
    <div class="ai-fila ac-cab av-cab">
        <label>Fecha<input type="date" name="fecha" required value="<?= e($v['fecha'] ?? date('Y-m-d')) ?>" max="<?= date('Y-m-d') ?>"></label>
        <label>Canal
            <select name="canal" required><?php foreach (Sale::CANALES as $k => $t): ?><option value="<?= $k ?>" <?= $sel($v['canal'] ?? 'fisico', $k) ?>><?= e($t) ?></option><?php endforeach; ?></select></label>
        <label>Medio de pago
            <select name="medio_pago" required><?php foreach (Sale::PAGOS as $k => $t): ?><option value="<?= $k ?>" <?= $sel($v['medio_pago'] ?? 'efectivo', $k) ?>><?= e($t) ?></option><?php endforeach; ?></select></label>
        <label>Cliente (opcional)<input type="text" name="cliente_nombre" maxlength="120" value="<?= e($v['cliente_nombre'] ?? '') ?>"></label>
        <label>Contacto (opcional)<input type="text" name="cliente_contacto" maxlength="120" value="<?= e($v['cliente_contacto'] ?? '') ?>"></label>
        <label class="ac-obs">Observaciones<input type="text" name="observaciones" maxlength="500" value="<?= e($v['observaciones'] ?? '') ?>"></label>
        <?php if ($edit): ?><label class="ac-obs">Motivo de la corrección<input type="text" name="motivo" required maxlength="200"></label><?php endif; ?>
    </div>

    <div class="ai-lista" id="lineas">
        <?php if ($edit) { foreach ($venta['items'] as $n => $it) { $linea((string) $n, $it); } } else { $linea('0', null); } ?>
    </div>
    <template id="tpl-linea"><?php $linea('__i__', null); ?></template>

    <?php $combosVig = array_values(array_filter($promos, fn($x) => $x['tipo'] === 'combo')); if ($combosVig): ?>
    <h2 class="adm-h2">Combos</h2>
    <div class="ai-lista" id="combos"></div>
    <template id="tpl-combo">
        <div class="ai-fila av-insumo" data-combo>
            <label class="ac-prod">Combo
                <select name="combos[__j__][promo]" data-combo-sel>
                    <?php foreach ($combosVig as $cb):
                        $cat = 0.0; $cos = 0.0; $cosOk = true;
                        foreach ($cb['componentes'] as $c) { $cat += (float) $c['precio'] * $c['cantidad']; $cos += 0; }
                        if ($esAdmin) { foreach ($cb['componentes'] as $c) { $cr = $productosPorId[$c['product_id']]['costo'] ?? null; if ($cr === null) { $cosOk = false; } else { $cos += (float) $cr * $c['cantidad']; } } }
                        ?>
                        <option value="<?= (int) $cb['id'] ?>" data-precio="<?= (float) $cb['combo_precio'] ?>" data-catalogo="<?= $cat ?>"<?= $esAdmin && $cosOk ? ' data-costo="' . $cos . '"' : '' ?>><?= e($cb['nombre']) ?> — <?= e(Promotion::etiqueta($cb)) ?> (<?= e(implode(' + ', array_map(fn($c) => $c['cantidad'] . '× ' . $c['nombre'], $cb['componentes']))) ?>)</option>
                    <?php endforeach; ?>
                </select></label>
            <label>Cantidad<input type="number" min="1" step="1" inputmode="numeric" name="combos[__j__][cantidad]" value="1" data-combo-cant></label>
            <div class="ac-sub"><button type="button" class="adm-btn" data-quitar-combo aria-label="Quitar combo"><i class="fas fa-trash" aria-hidden="true"></i></button></div>
        </div>
    </template>
    <button type="button" class="adm-btn" id="agregar-combo"><i class="fas fa-plus" aria-hidden="true"></i> Agregar combo</button>
    <?php endif; ?>

    <div class="ai-fila av-global">
        <label>Descuento sobre el total
            <select name="modo_global" id="modo-global">
                <option value="ninguno" <?= $sel(!empty($v['descuento_global']) ? 'valor' : 'ninguno', 'ninguno') ?>>Sin descuento</option>
                <option value="valor" <?= $sel(!empty($v['descuento_global']) ? 'valor' : '', 'valor') ?>>Valor $</option>
                <option value="porcentaje">Porcentaje %</option>
            </select></label>
        <label>Valor<input type="number" min="0" step="any" inputmode="decimal" name="valor_global" id="valor-global" value="<?= !empty($v['descuento_global']) ? (float) $v['descuento_global'] : '' ?>"></label>
        <label class="ac-obs">Motivo del descuento (obligatorio si hay descuento)<input type="text" name="motivo_descuento" id="motivo-desc" maxlength="255" value="<?= e($v['motivo_descuento'] ?? '') ?>"></label>
        <?php if (!$esAdmin): ?><p class="av-nota ac-obs">Como vendedor puedes dar hasta <?= $limite ?> % de descuento. Más requiere un admin.</p><?php endif; ?>
    </div>

    <div class="av-resumen" id="resumen" role="status" aria-live="polite">
        <div><span>Precio catálogo</span><strong id="r-bruto">$0</strong></div>
        <div><span>Descuento</span><strong id="r-desc">$0</strong></div>
        <div class="av-total"><span>Total a pagar</span><strong id="r-total">$0</strong></div>
        <?php if ($esAdmin): ?><div><span>Utilidad estimada</span><strong id="r-util">—</strong></div><?php endif; ?>
    </div>
    <p class="av-aviso" id="aviso" hidden></p>
    <?php if ($esAdmin): ?>
    <label class="av-chk" id="chk-bajo" hidden><input type="checkbox" name="bajo_costo" value="1"> Confirmo vender por debajo del costo</label>
    <label class="av-chk" id="chk-stock" hidden><input type="checkbox" name="sin_stock" value="1"> Autorizo vender más de lo que hay en stock</label>
    <?php endif; ?>

    <div class="ai-barra">
        <button type="button" class="adm-btn" id="agregar-linea"><i class="fas fa-plus" aria-hidden="true"></i> Otro producto</button>
        <button type="submit" class="adm-btn pri"><i class="fas fa-floppy-disk" aria-hidden="true"></i> <?= $edit ? 'Guardar corrección' : 'Registrar venta' ?></button>
    </div>
</form>
<script src="<?= e(asset('/assets/js/admin-variante-linea.js')) ?>"></script>
<script src="<?= e(asset('/assets/js/admin-ventas.js')) ?>"></script>
