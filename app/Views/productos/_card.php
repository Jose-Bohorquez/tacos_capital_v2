<?php /** @var array $producto */ ?>
<?php $nombreTitulo = mb_convert_case($producto['nombre'], MB_CASE_TITLE, 'UTF-8'); ?>
<a href="/producto/<?= e($producto['slug']) ?>" class="pc-card" data-reveal<?= isset($indiceCard) ? ' data-reveal-delay="' . min(6, (int) $indiceCard) . '"' : '' ?>>
    <div class="pc-card__media">
        <?php if (!empty($producto['imagenes'])): ?>
            <img src="/<?= e($producto['imagenes'][0]['url_thumb'] ?? $producto['imagenes'][0]['url']) ?>"
                 alt="<?= e($nombreTitulo) ?> - taco de billar"
                 loading="lazy" decoding="async" width="400" height="400">
        <?php else: ?>
            <div class="pc-card__ph"><i class="fas fa-image" aria-hidden="true"></i></div>
        <?php endif; ?>
    </div>
    <div class="pc-card__body">
        <h3 class="pc-card__name"><?= e($nombreTitulo) ?></h3>
        <?php if (!empty($producto['precio'])): ?>
            <p class="pc-card__price">$<?= number_format((float) $producto['precio'], 0, ',', '.') ?></p>
        <?php else: ?>
            <p class="pc-card__price pc-card__price--ask">Consulta precio</p>
        <?php endif; ?>
        <span class="pc-card__cta">Ver detalle <i class="fas fa-arrow-right" aria-hidden="true"></i></span>
    </div>
</a>
