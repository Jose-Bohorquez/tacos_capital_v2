<?php
/**
 * Cierre común de las landings: formas de pago, enlaces al catálogo y CTA.
 * Requiere: $categorias (lista de categories), $waMensaje (texto del mensaje de WhatsApp).
 */
?>
<section class="lp-sec" data-reveal>
<h2>Formas de pago</h2>
<p>Coordinamos el pago por WhatsApp según lo que te quede cómodo: puedes pagar por <strong>abonos</strong>, con un <strong>link de pago</strong> o financiar con <strong>Addi</strong> (sujeto a la aprobación de Addi). Confirma con nosotros las condiciones vigentes antes de pagar.</p>
</section>

<section class="lp-sec" data-reveal>
<h2>Mira el catálogo</h2>
<p>Revisa los productos disponibles en el <a class="lp-link" href="/productos">catálogo completo</a> o entra directo a una categoría:</p>
<?php if (!empty($categorias)): ?>
<ul class="lp-cats">
    <?php foreach ($categorias as $cat): ?>
    <li><a href="/productos?categoria=<?= e(rawurlencode($cat['slug'])) ?>"><?= e($cat['nombre']) ?></a></li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>
</section>

<div class="lp-box" data-reveal>
    <p><strong>¿Dudas? Escríbenos.</strong> Cuéntanos qué buscas y te orientamos sin compromiso.</p>
    <a class="lp-cta" href="<?= e(whatsapp_link($waMensaje)) ?>" target="_blank" rel="noopener"><i class="fab fa-whatsapp" aria-hidden="true"></i> Escribir por WhatsApp</a>
</div>
