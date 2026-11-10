<section class="hero">
    <img src="/assets/img/banner_tacos_capital.png" alt="Tacos de billar profesionales"
         width="1920" height="1080" fetchpriority="high" class="hero-bg-img" data-parallax>
    <div class="hero-scrim"></div>
    <div class="tc-container hero-inner">
        <span class="tc-eyebrow hero-in" style="--i:0">Bogotá · Venta, reparación y personalización</span>
        <h1 class="hero-in" style="--i:1">Tacos de billar en Bogotá para todos los niveles</h1>
        <p class="hero-lead hero-in" style="--i:2">
            Venta de tacos profesionales y para principiantes, reparación, cambio de virolas y
            suelas, y personalización. Envíos a toda Colombia.
        </p>
        <div class="btn-row hero-in" style="--i:3">
            <a href="/productos" class="btn btn--primary">Ver catálogo <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
            <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener" class="btn btn--light">
                <i class="fab fa-whatsapp" aria-hidden="true"></i> Hablar por WhatsApp
            </a>
        </div>
        <ul class="hero-points hero-in" style="--i:4">
            <li><i class="fas fa-truck" aria-hidden="true"></i> Envíos a toda Colombia</li>
            <li><i class="fas fa-calendar-check" aria-hidden="true"></i> Abonos, link de pago y Addi</li>
            <li><i class="fas fa-tools" aria-hidden="true"></i> Reparación y personalización</li>
        </ul>
    </div>
</section>

<section class="tc-section tc-section--white">
    <div class="tc-container">
        <div class="tc-head">
            <div>
                <span class="tc-eyebrow">Catálogo</span>
                <h2 class="tc-title">Productos destacados</h2>
                <p class="tc-sub">Una selección para empezar a mirar. Escríbenos si buscas algo en particular.</p>
            </div>
            <a href="/productos" class="tc-link">Ver todos <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
        </div>
        <div class="tc-products">
            <?php foreach ($productosDestacados as $i => $producto): ?>
                <div data-reveal data-reveal-delay="<?= (int) ($i % 4) ?>">
                    <?php include __DIR__ . '/../productos/_card.php'; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="tc-section tc-section--alt">
    <div class="tc-container">
        <div class="tc-head">
            <div>
                <span class="tc-eyebrow">Por qué Tacos Capital</span>
                <h2 class="tc-title">Todo para tu taco en un solo lugar</h2>
            </div>
        </div>
        <div class="tc-features">
            <div class="tc-card tc-feature tc-lift" data-reveal data-reveal-delay="0">
                <span class="tc-ico"><i class="fas fa-medal" aria-hidden="true"></i></span>
                <h3 class="tc-h3">Calidad premium</h3>
                <p>Los mejores materiales para durabilidad y rendimiento.</p>
            </div>
            <div class="tc-card tc-feature tc-lift" data-reveal data-reveal-delay="1">
                <span class="tc-ico"><i class="fas fa-tools" aria-hidden="true"></i></span>
                <h3 class="tc-h3">Servicio técnico</h3>
                <p>Reparación y mantenimiento profesional.</p>
            </div>
            <div class="tc-card tc-feature tc-lift" data-reveal data-reveal-delay="2">
                <span class="tc-ico"><i class="fas fa-paint-brush" aria-hidden="true"></i></span>
                <h3 class="tc-h3">Personalización</h3>
                <p>Tacos a medida según tu estilo de juego.</p>
            </div>
            <div class="tc-card tc-feature tc-lift" data-reveal data-reveal-delay="3">
                <span class="tc-ico"><i class="fas fa-hand-holding-dollar" aria-hidden="true"></i></span>
                <h3 class="tc-h3">Facilidades de pago</h3>
                <p>Abonos, link de pago y <strong>Addi</strong> (compra ahora, paga en cuotas).</p>
            </div>
        </div>
    </div>
</section>

<section class="tc-section tc-section--white">
    <div class="tc-container">
        <div class="tc-pay" data-reveal>
            <div>
                <h2 class="tc-title" style="font-size:var(--fs-h3)">
                    <i class="fas fa-hand-holding-dollar" style="color:var(--c-brand);margin-right:.5rem" aria-hidden="true"></i>Formas de pago flexibles
                </h2>
                <p style="margin-top:.5rem">
                    Manejamos <strong>servicio de abonos</strong> (compra tu taco por cuotas),
                    <strong>pago con link de pago</strong> y ahora también <strong>Addi</strong>.
                    Escríbenos por WhatsApp y te contamos cómo funciona para el producto que te interesa.
                </p>
                <ul class="pay-methods" aria-label="Métodos de pago disponibles">
                    <li class="pay-chip pay-chip--addi"><img src="/assets/img/addi.svg" alt="Addi" width="52" height="20" class="pay-addi-img"> Paga en cuotas</li>
                    <li class="pay-chip"><i class="fas fa-calendar-check" aria-hidden="true"></i> Abonos</li>
                    <li class="pay-chip"><i class="fas fa-link" aria-hidden="true"></i> Link de pago</li>
                </ul>
            </div>
            <a href="<?= e(whatsapp_link('Hola, quiero información sobre formas de pago (abonos / link de pago / Addi).')) ?>"
               target="_blank" rel="noopener" class="btn btn--wa">
                <i class="fab fa-whatsapp" aria-hidden="true"></i> Consultar formas de pago
            </a>
        </div>
    </div>
</section>

<section class="tc-section tc-section--alt">
    <div class="tc-container tc-split tc-text">
        <div data-reveal>
            <h2 class="tc-title" style="font-size:var(--fs-h3);margin-bottom:1rem">Venta de tacos de billar en Bogotá</h2>
            <p>
                En Tacos Capital vendemos <a href="/productos">tacos de billar profesionales y para principiantes</a>,
                con distintos materiales, punteras y pesos para adaptarse a tu estilo de juego. Hacemos
                envíos a Bogotá y a toda Colombia.
            </p>
            <p>
                También manejamos <a href="/productos">virolas, suelas y accesorios</a> de
                repuesto para mantener tu taco en las mejores condiciones.
            </p>
        </div>
        <div data-reveal data-reveal-delay="1">
            <h2 class="tc-title" style="font-size:var(--fs-h3);margin-bottom:1rem">Reparación y personalización de tacos</h2>
            <p>
                Ofrecemos <strong>reparación de tacos de billar en Bogotá</strong>: cambio de virolas,
                cambio de suelas y ajuste de rosca. También personalizamos tacos a medida según el
                estilo de juego de cada jugador.
            </p>
            <p>
                ¿Tienes un taco que necesita mantenimiento o quieres uno personalizado?
                <a href="<?= e(whatsapp_link('Hola, quiero información sobre reparación/personalización de un taco.')) ?>"
                   target="_blank" rel="noopener">Escríbenos por WhatsApp</a>
                o visita nuestra <a href="/contacto">página de contacto</a>.
            </p>
        </div>
    </div>
</section>

<section class="tc-section tc-section--dark tc-cta-band">
    <div class="tc-container" data-reveal>
        <span class="tc-eyebrow">Tacos Capital · Bogotá</span>
        <h2 class="tc-title">¿Buscas tu próximo taco?</h2>
        <p class="tc-sub">Cuéntanos tu nivel y tu tipo de juego y te orientamos por WhatsApp, o pasa por el local.</p>
        <div class="btn-row">
            <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener" class="btn btn--wa">
                <i class="fab fa-whatsapp" aria-hidden="true"></i> Escribir por WhatsApp
            </a>
            <a href="/contacto" class="btn btn--ghost"><i class="fas fa-route" aria-hidden="true"></i> Cómo llegar</a>
        </div>
    </div>
</section>
