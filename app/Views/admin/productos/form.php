<?php /** @var array|null $producto */ ?>
<link rel="stylesheet" href="<?= e(asset('/assets/css/admin-productos.css')) ?>">
<div class="mb-4">
    <a href="/admin/productos" class="ap-back"><i class="fas fa-arrow-left" aria-hidden="true">&nbsp;</i> Volver a productos</a>
    <h1 class="text-xl sm:text-2xl font-bold"><?= $producto ? 'Editar producto' : 'Agregar producto' ?></h1>
</div>

<?php if ($producto && !empty($producto['imagenes'])): ?>
<div class="ap-card-box">
    <h2 class="font-semibold mb-1">Imágenes actuales (<?= count($producto['imagenes']) ?>)</h2>
    <p class="ap-hint" style="margin-bottom:.75rem">La imagen "Principal" es la que se muestra primero en el catálogo y al compartir el producto.</p>
    <div class="ap-imgs">
        <?php foreach ($producto['imagenes'] as $img): ?>
            <?php $esWebp = str_ends_with($img['url'], '.webp'); ?>
            <div class="ap-img">
                <div class="ap-img-box">
                    <img src="/<?= e($img['url_thumb'] ?? $img['url']) ?>" alt="Imagen del producto" loading="lazy">
                    <?php if (!empty($img['es_principal'])): ?>
                        <span class="ap-badge">Principal</span>
                    <?php endif; ?>
                    <?php if (!$esWebp): ?>
                        <span class="ap-badge fmt" title="Formato original, no optimizado">
                            <?= strtoupper(pathinfo($img['url'], PATHINFO_EXTENSION)) ?>
                        </span>
                    <?php endif; ?>
                    <form method="post"
                          action="/admin/productos/<?= (int) $producto['id'] ?>/imagenes/<?= (int) $img['id'] ?>/eliminar"
                          class="ap-img-del js-confirm-delete-imagen">
                        <?= csrf_field() ?>
                        <button type="submit" aria-label="Eliminar imagen">
                            <i class="fas fa-xmark" aria-hidden="true"></i>
                        </button>
                    </form>
                </div>
                <div class="ap-img-actions">
                    <?php if (empty($img['es_principal'])): ?>
                        <form method="post" action="/admin/productos/<?= (int) $producto['id'] ?>/imagenes/<?= (int) $img['id'] ?>/principal" >
                            <?= csrf_field() ?>
                            <button type="submit" title="Hacer imagen principal">
                                <i class="fas fa-star" aria-hidden="true"></i> Principal
                            </button>
                        </form>
                    <?php else: ?>
                        <span style="color:#6b7280">
                            <i class="fas fa-star" aria-hidden="true"></i> Principal
                        </span>
                    <?php endif; ?>
                    <?php if (!$esWebp): ?>
                        <form method="post" action="/admin/productos/<?= (int) $producto['id'] ?>/imagenes/<?= (int) $img['id'] ?>/optimizar" >
                            <?= csrf_field() ?>
                            <button type="submit" title="Convertir a WebP (más rápido y liviano)">
                                <i class="fas fa-bolt" aria-hidden="true"></i> WebP
                            </button>
                        </form>
                    <?php else: ?>
                        <span title="Ya optimizada">
                            <i class="fas fa-check" aria-hidden="true"></i> WebP
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<form method="post" novalidate
      action="<?= $producto ? '/admin/productos/' . (int) $producto['id'] : '/admin/productos' ?>"
      enctype="multipart/form-data" class="ap-form">
    <?= csrf_field() ?>

    <div class="ap-field">
        <label for="nombre">Nombre <span class="ap-req" aria-hidden="true">*</span></label>
        <input type="text" id="nombre" name="nombre" required maxlength="255" autocomplete="off" aria-describedby="err-nombre"
               value="<?= e($producto['nombre'] ?? '') ?>">
        <p class="ap-error" id="err-nombre">Escribe el nombre del producto.</p>
    </div>

    <div class="ap-field">
        <label for="precio">Precio (COP)</label>
        <input type="number" id="precio" step="1" min="0" inputmode="numeric" pattern="[0-9]*" name="precio" placeholder="Ej: 150000"
               value="<?= e((string) ($producto['precio'] ?? '')) ?>">
        <p class="ap-hint">Solo números, sin puntos ni signo $.</p>
    </div>

    <div class="ap-field">
        <label for="category_id">Categoría</label>
        <select id="category_id" name="category_id">
            <option value="">Sin categoría</option>
            <?php foreach ($categorias as $categoria): ?>
                <option value="<?= (int) $categoria['id'] ?>" <?= (int) ($producto['category_id'] ?? 0) === (int) $categoria['id'] ? 'selected' : '' ?>>
                    <?= e($categoria['nombre']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <label for="destacado" class="ap-check">
        <input type="checkbox" id="destacado" name="destacado" value="1" <?= !empty($producto['destacado']) ? 'checked' : '' ?>>
        <span class="text-sm font-medium">
            <i class="fas fa-star text-yellow-600 mr-1" aria-hidden="true"></i>
            Mostrar en "Productos destacados" del inicio
        </span>
    </label>

    <div class="ap-field">
        <label for="descripcion">Descripción</label>
        <textarea id="descripcion" name="descripcion" rows="5"><?= e($producto['descripcion'] ?? '') ?></textarea>
    </div>

    <?php
    $variantes = $producto['variantes'] ?? [];
    $tipoVar = $producto['variante_tipo'] ?? '';
    $imgsProd = $producto['imagenes'] ?? [];
    $filaVar = function (string $i, array $v) use ($imgsProd): void { ?>
        <div class="ap-var-fila">
            <input type="hidden" name="variantes[<?= e($i) ?>][id]" value="<?= (int) ($v['id'] ?? 0) ?>">
            <label>Nombre
                <input type="text" name="variantes[<?= e($i) ?>][etiqueta]" maxlength="60" autocomplete="off" placeholder="Ej: AZUL" value="<?= e($v['etiqueta'] ?? '') ?>">
            </label>
            <?php if ($imgsProd): ?>
            <label>Foto existente
                <select name="variantes[<?= e($i) ?>][image_id]">
                    <option value="">Sin foto</option>
                    <?php foreach ($imgsProd as $n => $img): ?>
                        <option value="<?= (int) $img['id'] ?>" <?= (int) ($v['image_id'] ?? 0) === (int) $img['id'] ? 'selected' : '' ?>>Foto <?= $n + 1 ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php endif; ?>
            <label>Subir foto nueva
                <input type="file" name="variante_foto[<?= e($i) ?>]" accept="image/jpeg,image/png,image/webp,image/gif">
            </label>
            <button type="button" class="ap-var-del" data-var-del aria-label="Quitar variante"><i class="fas fa-trash" aria-hidden="true"></i> Quitar</button>
        </div>
    <?php }; ?>
    <fieldset class="ap-var" id="variantes-box">
        <legend>Variantes</legend>
        <label for="tiene_variantes" class="ap-check">
            <input type="checkbox" id="tiene_variantes" name="tiene_variantes" value="1" <?= $tipoVar !== '' ? 'checked' : '' ?>>
            <span class="text-sm font-medium">Este producto tiene variantes (colores, tamaños…)</span>
        </label>
        <div id="variantes-campos" <?= $tipoVar === '' ? 'hidden' : '' ?>>
            <div class="ap-field">
                <label for="variante_tipo">¿Qué cambia entre variantes?</label>
                <select id="variante_tipo" name="variante_tipo">
                    <?php foreach (Product::TIPOS_VARIANTE as $k => $t): ?>
                        <option value="<?= $k ?>" <?= $tipoVar === $k ? 'selected' : '' ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="ap-hint">En la tienda el cliente elige una; si la variante tiene foto, la galería cambia a esa foto.</p>
            </div>
            <div id="variantes-lista">
                <?php foreach ($variantes as $n => $v) { $filaVar((string) $n, $v); } ?>
            </div>
            <button type="button" class="ap-btn" id="variante-add"><i class="fas fa-plus" aria-hidden="true"></i> Agregar variante</button>
            <template id="variante-tpl"><?php $filaVar('__I__', []); ?></template>
        </div>
    </fieldset>

    <div class="ap-field">
        <label for="imagenes">
            <?= $producto && !empty($producto['imagenes']) ? 'Agregar más imágenes' : 'Imágenes' ?>
        </label>
        <input type="file" id="imagenes" name="imagenes[]" multiple accept="image/jpeg,image/png,image/webp,image/gif">
        <p class="ap-hint">JPG, PNG, WEBP o GIF. Se optimizan automáticamente a WebP.</p>
        <div class="ap-previews" id="previews" aria-live="polite"></div>
    </div>

    <div class="ap-bar">
        <a href="/admin/productos" class="ap-btn ap-cancel">Cancelar</a>
        <button type="submit" class="ap-btn ap-btn-primary"><i class="fas fa-check" aria-hidden="true"></i> Guardar</button>
    </div>
</form>
<script src="<?= e(asset('/assets/js/admin-productos.js')) ?>"></script>
<script src="<?= e(asset('/assets/js/admin-variantes.js')) ?>"></script>
