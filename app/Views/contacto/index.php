<section class="tc-container ct-wrap tc-text">
    <header class="ct-head">
        <span class="tc-eyebrow">Tacos Capital · Bogotá</span>
        <h1>Contáctanos</h1>
        <p>Escríbenos, llámanos o visítanos. Te respondemos por WhatsApp lo más pronto posible.</p>
    </header>

    <!-- Acciones rapidas: primero el CTA -->
    <div class="ct-quick">
        <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener" class="btn btn--wa"><i class="fab fa-whatsapp" aria-hidden="true"></i> Escribir por WhatsApp</a>
        <a href="https://www.google.com/maps/search/?api=1&amp;query=Tacos+Capital+Cra.+71g+%235-19+local+102+Bogot%C3%A1" target="_blank" rel="noopener" class="btn btn--primary"><i class="fas fa-route" aria-hidden="true"></i> Cómo llegar</a>
        <a href="tel:+<?= e(Env::get('WHATSAPP_NUMERO')) ?>" class="btn btn--outline"><i class="fas fa-phone" aria-hidden="true"></i> Llamar</a>
    </div>

    <div class="ct-grid">
        <!-- Información de contacto -->
        <div class="tc-card ct-card" data-reveal>
            <h2>Información de contacto</h2>
            <ul class="ct-list">
                <li class="ct-item">
                    <span class="ct-ico"><i class="fas fa-map-marker-alt" aria-hidden="true"></i></span>
                    <div>
                        <h3>Bodega — agenda tu visita</h3>
                        <p>Cra. 71g #5-19 local 102, Bogotá, Colombia</p>
                        <a href="https://www.google.com/maps/search/?api=1&amp;query=Tacos+Capital+Cra.+71g+%235-19+local+102+Bogot%C3%A1" target="_blank" rel="noopener" class="btn-directions"><i class="fas fa-route" aria-hidden="true"></i> Cómo llegar</a>
                    </div>
                </li>
                <li class="ct-item">
                    <span class="ct-ico"><i class="fas fa-phone" aria-hidden="true"></i></span>
                    <div>
                        <h3>Teléfono / WhatsApp</h3>
                        <p><a href="tel:+<?= e(Env::get('WHATSAPP_NUMERO')) ?>" class="tap" style="color:var(--c-brand);font-weight:600">+<?= e(Env::get('WHATSAPP_NUMERO')) ?></a></p>
                    </div>
                </li>
                <li class="ct-item">
                    <span class="ct-ico"><i class="fas fa-clock" aria-hidden="true"></i></span>
                    <div>
                        <h3>Horario de atención</h3>
                        <p>Lunes a viernes: 9:00 a. m. – 6:00 p. m.</p>
                        <p>Sábados: 9:00 a. m. – 2:00 p. m.</p>
                    </div>
                </li>
                <li class="ct-item">
                    <span class="ct-ico"><i class="fas fa-hand-holding-dollar" aria-hidden="true"></i></span>
                    <div>
                        <h3>Formas de pago</h3>
                        <p>Servicio de abonos (pago por cuotas), pago con link de pago y Addi (compra ahora, paga en cuotas).</p>
                    </div>
                </li>
            </ul>

            <div style="margin-top:1.5rem;padding-top:1.25rem;border-top:1px solid var(--c-line)">
                <h3 class="tc-h3" style="font-size:.9375rem">Síguenos en redes sociales</h3>
                <div class="ct-social">
                    <a href="https://facebook.com/tacoscapital" target="_blank" rel="noopener" class="tap-icon text-blue-600 hover:text-blue-800" aria-label="Facebook">
                        <i class="fab fa-facebook-square" aria-hidden="true"></i>
                    </a>
                    <a href="https://instagram.com/tacoscapital" target="_blank" rel="noopener" class="tap-icon text-pink-600 hover:text-pink-800" aria-label="Instagram">
                        <i class="fab fa-instagram" aria-hidden="true"></i>
                    </a>
                    <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener" class="tap-icon text-green-700 hover:text-green-800" aria-label="WhatsApp">
                        <i class="fab fa-whatsapp" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- Tarjetas de WhatsApp por tipo de consulta -->
        <div class="tc-card ct-card" data-reveal data-reveal-delay="1">
            <h2>Contáctanos por WhatsApp</h2>
            <p style="margin:-.5rem 0 1.25rem;color:var(--c-muted);font-size:.9375rem">
                Para una atención más rápida, escríbenos directamente según lo que necesites.
            </p>
            <div class="ct-wa">
                <div class="ct-wa-item">
                    <h3>Consulta sobre productos</h3>
                    <p>Preguntas sobre algún taco o accesorio.</p>
                    <a href="<?= e(whatsapp_link('Hola, tengo una consulta sobre un producto.')) ?>" target="_blank" rel="noopener" class="btn-wa btn-wa--sm">
                        <i class="fab fa-whatsapp" aria-hidden="true"></i> Consultar productos
                    </a>
                </div>
                <div class="ct-wa-item">
                    <h3>Servicio técnico</h3>
                    <p>Reparación, mantenimiento o personalización.</p>
                    <a href="<?= e(whatsapp_link('Hola, necesito servicio técnico para mi taco.')) ?>" target="_blank" rel="noopener" class="btn-wa btn-wa--sm">
                        <i class="fab fa-whatsapp" aria-hidden="true"></i> Solicitar servicio
                    </a>
                </div>
                <div class="ct-wa-item">
                    <h3>Atención general</h3>
                    <p>Cualquier otra consulta o información.</p>
                    <a href="<?= e(whatsapp_link()) ?>" target="_blank" rel="noopener" class="btn-wa btn-wa--sm">
                        <i class="fab fa-whatsapp" aria-hidden="true"></i> Contactar ahora
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Mapa -->
    <div class="tc-card ct-card ct-map" data-reveal>
        <h2>Nuestra ubicación</h2>
        <div class="map-embed">
            <iframe
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d15907.238926366845!2d-74.15636271284184!3d4.628009399999999!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x8e3f9d003fd34e39%3A0x3de784bb9fedb59e!2sTACOS%20CAPITAL!5e0!3m2!1ses!2sco!4v1794339546030!5m2!1ses!2sco"
                        style="border:0;" allowfullscreen="" loading="lazy"
                        referrerpolicy="strict-origin-when-cross-origin" title="Ubicación de Tacos Capital en Google Maps"></iframe>
        </div>
        <a href="https://www.google.com/maps/search/?api=1&amp;query=Tacos+Capital+Cra.+71g+%235-19+local+102+Bogot%C3%A1" target="_blank" rel="noopener" class="btn-directions mt-4"><i class="fas fa-route" aria-hidden="true"></i> Cómo llegar</a>
    </div>
</section>
