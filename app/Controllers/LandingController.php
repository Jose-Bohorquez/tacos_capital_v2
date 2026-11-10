<?php

final class LandingController extends Controller
{
    public function tacosBogota(): void
    {
        $this->pagina('landing/tacos-bogota', '/tacos-de-billar-bogota', 'Tacos de billar en Bogotá',
            'Tacos de billar en Bogotá',
            'Guía para elegir tu taco de billar en Bogotá: qué revisar, cómo pedir por WhatsApp, formas de pago con abonos, link de pago o Addi y envíos.');
    }

    public function virolasSuelas(): void
    {
        $this->pagina('landing/virolas-suelas', '/virolas-y-suelas-de-billar', 'Virolas y suelas de billar',
            'Virolas y suelas de billar',
            'Cambio y venta de virolas y suelas de billar en Bogotá: cuándo cambiarlas, qué datos enviarnos por WhatsApp y cómo pagar con abonos, link o Addi.');
    }

    public function personalizacion(): void
    {
        $this->pagina('landing/personalizacion', '/personalizacion-de-tacos-de-billar', 'Personalización de tacos de billar',
            'Personalización de tacos',
            'Personaliza tu taco de billar en Tacos Capital, Bogotá: cuéntanos qué buscas por WhatsApp, revisamos opciones contigo y definimos precio y pago.');
    }

    private function pagina(string $vista, string $ruta, string $titulo, string $migaja, string $descripcion): void
    {
        $this->render($vista, [
            'titulo' => seo_trunc($titulo, 43),
            'descripcion' => $descripcion,
            'canonical' => abs_url($ruta),
            'categorias' => (new Category())->all(),
            'breadcrumbs' => [
                ['nombre' => 'Inicio', 'url' => abs_url('/')],
                ['nombre' => $migaja, 'url' => abs_url($ruta)],
            ],
        ]);
    }
}
