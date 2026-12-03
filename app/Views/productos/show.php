<?php /** @var array $producto */ ?>
<?php require __DIR__ . '/../partials/jsonld-product.php'; require __DIR__ . '/../partials/jsonld-breadcrumb.php'; ?>
<?php
$tienePrecio = !empty($producto['precio']);
$urlProducto = $canonical ?? (Env::get('APP_URL') . '/producto/' . $producto['slug']);
$precioTxt = $tienePrecio ? ' ($' . number_format((float) $producto['precio'], 0, ',', '.') . ')' : '';
$waProducto = whatsapp_link('Hola, quiero información sobre: ' . $titulo . $precioTxt . ' ' . $urlProducto);
$waCompartir = 'https://wa.me/?text=' . rawurlencode('Mira este taco de billar en Tacos Capital: ' . $titulo . ' ' . $urlProducto);
?>
<section class="pc-wrap pc-wrap--ficha ficha">
    <nav aria-label="Ruta de navegación" class="pc-crumbs">
        <ol>
            <li><a href="/">Inicio</a></li>
            <li><a href="/productos">Catálogo</a></li>
            <li aria-current="page"><?= e($titulo) ?></li>
        </ol>
    </nav>

    <div class="pc-ficha">
        <div data-reveal>
            <?php if (!empty($producto['imagenes'])): ?>
                <?php $totalImg = count($producto['imagenes']); ?>
                <div id="galeria" class="pc-gal" role="group" aria-roledescription="carrusel" aria-label="Fotos del producto">
                    <?php foreach ($producto['imagenes'] as $indice => $img): ?>
                        <img src="/<?= e($img['url']) ?>" alt="<?= e($titulo) ?> - taco de billar en Bogotá" width="800" height="800" <?= $indice === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> decoding="async"
                             data-galeria-imagen data-indice="<?= $indice ?>" class="<?= $indice === 0 ? 'is-active' : '' ?>">
                    <?php endforeach; ?>

                    <?php if ($totalImg > 1): ?>
                        <button type="button" data-galeria-prev aria-label="Foto anterior" class="pc-gal__nav pc-gal__nav--prev">
                            <i class="fas fa-chevron-left" aria-hidden="true"></i>
                        </button>
                        <button type="button" data-galeria-next aria-label="Foto siguiente" class="pc-gal__nav pc-gal__nav--next">
                            <i class="fas fa-chevron-right" aria-hidden="true"></i>
                        </button>
                        <span class="pc-gal__count" aria-live="polite"><span data-galeria-actual>1</span>/<?= $totalImg ?></span>
                    <?php endif; ?>
                </div>

                <?php if ($totalImg > 1): ?>
                <div class="pc-thumbs">
                    <?php foreach ($producto['imagenes'] as $indice => $img): ?>
                        <button type="button" data-galeria-thumb data-indice="<?= $indice ?>" aria-label="Ver foto <?= $indice + 1 ?> de <?= $totalImg ?>"
                                class="pc-thumb<?= $indice === 0 ? ' is-active' : '' ?>">
                            <img src="/<?= e($img['url_thumb'] ?? $img['url']) ?>" alt="" width="200" height="200" loading="lazy">
                        </button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="pc-gal pc-gal--empty"><i class="fas fa-image" aria-hidden="true"></i></div>
            <?php endif; ?>
        </div>

        <div class="pc-info" data-reveal data-reveal-delay="1">
            <h1 class="pc-h1"><?= e($titulo) ?></h1>
            <div class="pc-buy">
                <?php if ($tienePrecio): ?>
                    <p class="pc-price">$<?= number_format((float) $producto['precio'], 0, ',', '.') ?></p>
                <?php else: ?>
                    <p class="pc-price pc-price--ask">Consulta precio por WhatsApp</p>
                <?php endif; ?>
                <?php if (!empty($producto['variantes']) && !empty($producto['variante_tipo'])):
                    $tipoTxt = ['color' => 'Color', 'talla' => 'Tamaño', 'otro' => 'Opción'][$producto['variante_tipo']] ?? 'Opción';
                    $indicePorImg = [];
                    foreach ($producto['imagenes'] as $ix => $im) { $indicePorImg[(int) $im['id']] = $ix; } ?>
                <div class="pc-var" data-variantes data-tipo="<?= e($tipoTxt) ?>">
                    <p class="pc-var__t" id="var-titulo"><?= e($tipoTxt) ?>: <strong data-var-actual>elige una opción</strong></p>
                    <div class="pc-var__ops" role="radiogroup" aria-labelledby="var-titulo">
                        <?php foreach ($producto['variantes'] as $v): if (!(int) $v['activo']) { continue; }
                            $ix = isset($v['image_id'], $indicePorImg[(int) $v['image_id']]) ? $indicePorImg[(int) $v['image_id']] : -1; ?>
                            <button type="button" role="radio" aria-checked="false" class="pc-var__op<?= (int) $v['stock'] <= 0 ? ' is-agotado' : '' ?>" data-var="<?= e($v['etiqueta']) ?>" data-imagen="<?= $ix ?>"><?= e($v['etiqueta']) ?><?= (int) $v['stock'] <= 0 ? ' <small>agotado</small>' : '' ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                <a href="<?= e($waProducto) ?>" target="_blank" rel="noopener" class="btn-wa wa-inline pc-btn-wa" data-wa-var>
                    <i class="fab fa-whatsapp text-xl" aria-hidden="true"></i> Preguntar por este producto
                </a>
            </div>
            <p class="pc-desc"><?= e($producto['descripcion']) ?></p>

            <div class="pc-pay">
                <h2><i class="fas fa-hand-holding-dollar" aria-hidden="true"></i> Formas de pago</h2>
                <ul class="pay-methods" aria-label="Métodos de pago disponibles">
                    <li class="pay-chip pay-chip--addi"><img src="/assets/img/addi.svg" alt="Addi" width="52" height="20" class="pay-addi-img"> Paga en cuotas</li>
                    <li class="pay-chip"><i class="fas fa-calendar-check" aria-hidden="true"></i> Abonos</li>
                    <li class="pay-chip"><i class="fas fa-link" aria-hidden="true"></i> Link de pago</li>
                </ul>
            </div>

            <a href="<?= e($waCompartir) ?>" target="_blank" rel="noopener" class="pc-share">
                <i class="fas fa-share-nodes" aria-hidden="true"></i> Compartir por WhatsApp
            </a>
        </div>
    </div>

<?php if (!empty($relacionados)): ?>
    <section class="pc-rel" aria-labelledby="relacionados-titulo" data-reveal>
        <h2 id="relacionados-titulo">Productos relacionados</h2>
        <div class="pc-rail">
            <?php foreach ($relacionados as $producto): ?>
                <?php include __DIR__ . '/_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
</section>

<div class="wa-bar">
    <a href="<?= e($waProducto) ?>" target="_blank" rel="noopener" class="btn-wa w-full" data-wa-var>
        <i class="fab fa-whatsapp text-xl" aria-hidden="true"></i> Preguntar por este producto
    </a>
</div>
