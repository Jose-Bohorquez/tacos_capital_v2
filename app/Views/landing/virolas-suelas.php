<?php
/** Landing /virolas-y-suelas-de-billar. Requiere: $categorias, $breadcrumbs (los entrega LandingController). */
$waMensaje = 'Hola, quiero cambiar la virola o la suela de mi taco de billar. ¿Me ayudan?';
?>
<link rel="stylesheet" href="<?= e(asset('/assets/css/landing.css')) ?>">
<?php require __DIR__ . '/../partials/jsonld-breadcrumb.php'; ?>
<article class="lp-wrap">
    <nav class="lp-crumbs" aria-label="Ruta"><a href="/">Inicio</a> / Virolas y suelas de billar</nav>
    <h1>Virolas y suelas de billar en Bogotá</h1>
    <p class="lp-lead">La virola y la suela son las piezas de tu taco que más trabajan y más se desgastan. Mantenerlas en buen estado mejora el control del golpe y protege el resto del taco. En Tacos Capital, en Bogotá, manejamos virolas, suelas y accesorios, y hacemos el cambio en tu taco.</p>

    <section class="lp-sec" data-reveal>
    <h2>Cuándo conviene cambiarlas</h2>
    <ul>
        <li><strong>Suela:</strong> cuando está muy gastada, dura, brillante o se ha deformado, y el taco resbala o ya no te da el mismo agarre sobre la bola.</li>
        <li><strong>Virola:</strong> cuando está rajada, floja, golpeada o descolorida, o si se ha movido de su sitio en la punta del taco.</li>
        <li><strong>Después de un golpe o caída:</strong> revisa la punta; un daño pequeño puede empeorar si se sigue jugando con él.</li>
    </ul>
    </section>
    <section class="lp-sec" data-reveal>
    <h2>Qué datos enviarnos para cotizar</h2>
    <p>Para orientarte bien necesitamos algunos datos. Mándanos por WhatsApp:</p>
    <ul>
        <li>Una o dos fotos claras de la punta del taco, de frente y de lado.</li>
        <li>Qué quieres cambiar: solo la suela, solo la virola o ambas.</li>
        <li>El tipo de juego (pool, carambola o tres bandas) y, si lo sabes, el diámetro de la punta.</li>
        <li>Si el taco es tuyo o te lo regalaron, y si tiene alguna marca que quieras conservar.</li>
    </ul>
    <p>Con eso te confirmamos si la pieza que necesitas está disponible, el precio y el tiempo estimado. No damos cifras aquí porque varían según el taco y el material; te las damos por chat antes de empezar.</p>
    </section>
    <aside class="lp-mid" data-reveal>
        <p><strong>¿Prefieres que te orientemos?</strong> Cuéntanos qué necesitas por WhatsApp.</p>
        <a class="lp-cta" href="<?= e(whatsapp_link($waMensaje)) ?>" target="_blank" rel="noopener"><i class="fab fa-whatsapp" aria-hidden="true"></i> Escribir por WhatsApp</a>
    </aside>
    <section class="lp-sec" data-reveal>
    <h2>Compra las piezas o pide el cambio</h2>
    <p>Puedes mirar las piezas en el <a class="lp-link" href="/productos">catálogo</a> y pedirlas por WhatsApp, o llevarnos tu taco para que hagamos el cambio. Si estás pensando en cambiar de taco completo, revisa nuestra guía de <a class="lp-link" href="/tacos-de-billar-bogota">tacos de billar en Bogotá</a>.</p>
    </section>

    <?php require __DIR__ . '/_pie.php'; ?>
</article>
